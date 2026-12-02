<?php
namespace App\Models\Qmis;
use CodeIgniter\Model;
use App\Models\MyHistoryModel;

/**
 * QMIS - Document Change Requests (DCR). A request to add a document to one of the QMS
 * registers (New) or to revise one of its documents (Revision), with the document file.
 *   filing      - everyone signed in; the requester corrects or withdraws it until it is
 *                 approved (a returned one goes back for approval when saved)
 *   reading     - the requester; everyone with DCR View / Approve (64001 / 64005)
 *   deciding    - DCR Approve (64005), one step; remarks required to disapprove
 * On approval the request is written into its register (MyManualModel's tables): a New
 * request becomes the document at its first revision, a Revision request its new current
 * revision; the files are copied over and the entry says "Document Change Request".
 * History: module 'qmsdcr' (the register keeps its own 'qmsdoc' entries).
 */
class MyDcrModel extends Model
{
	protected $db;

	const ENTRY = 'Document Change Request';

	public function __construct(){
		parent::__construct();
		$this->session = session();
		$this->request = \Config\Services::request();
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

	// Sees every request (others see their own)
	public static function is_staff(): bool {
		return fods_has_any_access([\Config\AccessCodes::QMSDCR_VIEW, \Config\AccessCodes::QMSDCR_APPROVE]);
	}

	public static function can_approve(): bool {
		return fods_has_access(\Config\AccessCodes::QMSDCR_APPROVE);
	}

	// pending (for approval) | approved | disapproved (returned); mirrored in mydcr.js
	public static function statusOf(array $r): string {
		if ((int) $r['is_approved'] === 1) { return 'approved'; }
		if ((int) $r['is_disapproved'] === 1) { return 'disapproved'; }
		return 'pending';
	}

	public static function say($color, $message, $redirect = null) {
		MyManualModel::say($color, $message, $redirect);
	}

	// The registers a request can go to: key => [code, label, icon], live ones only
	public static function types(): array {
		$out = [];
		foreach (MyManualModel::TYPES as $k => $t) {
			if ($t[3]) { $out[$k] = ['code' => $t[0], 'label' => $t[1], 'icon' => $t[2], 'form' => MyManualModel::form($k)]; }
		}
		return $out;
	}

	private static function d($value) {
		$value = trim((string) $value);
		if ($value === '') { return null; }
		$t = strtotime($value);
		return $t === false ? null : date('Y-m-d', $t);
	}

	private static function dt($value) {
		$value = trim((string) $value);
		if ($value === '') { return null; }
		$t = strtotime(str_replace('T', ' ', $value));
		return $t === false ? null : date('Y-m-d H:i:s', $t);
	}

	// What waits for this user: requests to decide (approvers), their own returned ones
	public function counts(): array {
		$out = ['dcr' => 0, 'returned' => 0];
		try {
			if (self::can_approve()) {
				$out['dcr'] = (int) $this->db->query("SELECT COUNT(*) c FROM tbl_qms_dcr WHERE `is_pending` = 1 AND `is_approved` = 0 AND `is_disapproved` = 0")->getRowArray()['c'];
			}
			$out['returned'] = (int) $this->db->query("SELECT COUNT(*) c FROM tbl_qms_dcr WHERE `is_disapproved` = 1 AND `requested_by` = ?", [$this->cuser])->getRowArray()['c'];
		} catch (\Throwable $e) {
			log_message('error', 'QMIS DCR counts: ' . $e->getMessage());
		}
		$out['badge'] = $out['dcr'] + $out['returned'];
		return $out;
	}

	//LIST - every request (staff) or the user's own, newest first, with its files
	public function dcr_list(): array {
		$where = self::is_staff() ? '1 = 1' : 'r.`requested_by` = ?';
		$rows = $this->db->query("
			SELECT r.`recid`, r.`dcr_no`, r.`type_key`, r.`doc_type`, r.`request_type`, r.`document_id`, r.`doc_code`, r.`office`, r.`unit`, r.`section`, r.`subject`,
				r.`effectivity_date`, r.`revision_no`, r.`page_count`, r.`prepared_by`, r.`prepared_at`, r.`is_pending`, r.`is_approved`, r.`is_disapproved`,
				r.`approver_name`, r.`decided_at`, r.`decision_remarks`, r.`requested_by`, r.`added_at`, COALESCE(r.`updated_at`, r.`added_at`) AS updated_at,
				COALESCE(c.n, 0) AS comments
			FROM tbl_qms_dcr r
			LEFT JOIN (SELECT `dcr_id`, COUNT(*) n FROM tbl_qms_dcr_comment GROUP BY `dcr_id`) c ON c.`dcr_id` = r.`recid`
			WHERE {$where}
			ORDER BY r.`added_at` DESC, r.`recid` DESC
		", self::is_staff() ? [] : [$this->cuser])->getResultArray();
		$files = [];
		$ids = array_column($rows, 'recid');
		if ($ids) {
			foreach ($this->db->query("SELECT `recid`, `dcr_id`, `orig_name`, `mime_type`, `file_size` FROM tbl_qms_dcr_file WHERE `dcr_id` IN (" . implode(',', array_fill(0, count($ids), '?')) . ") ORDER BY `recid`", $ids)->getResultArray() as $f) {
				$files[$f['dcr_id']][] = $f;
			}
		}
		$types = self::types();
		foreach ($rows as &$r) {
			$r['status'] = self::statusOf($r);
			$r['type_label'] = $types[$r['type_key']]['label'] ?? $r['doc_type'];
			$r['is_mine'] = $r['requested_by'] === $this->cuser;
			$r['files'] = $files[$r['recid']] ?? [];
		}
		return $rows;
	}

	// What the form picks from: offices, functional units and sections used so far, people
	public function lookups(): array {
		return [
			'types' => self::types(),
			'offices' => array_values(array_unique(array_merge(MyManualModel::OFFICES, array_column($this->db->query("SELECT DISTINCT `office` FROM tbl_qms_document WHERE `office` <> '' ORDER BY `office`")->getResultArray(), 'office')))),
			'units' => array_column($this->db->query("SELECT DISTINCT `unit` FROM tbl_qms_document WHERE `unit` <> '' ORDER BY `unit`")->getResultArray(), 'unit'),
			'sections' => array_column($this->db->query("SELECT DISTINCT `section` FROM tbl_qms_document WHERE `section` <> '' ORDER BY `section`")->getResultArray(), 'section'),
			'people' => $this->db->query("SELECT `full_name`, `division`, `position` FROM myua_user WHERE `is_active` = 1 AND `full_name` <> '' ORDER BY `full_name`")->getResultArray(),
		];
	}

	// A register document to request a revision of: its header, current revision and the
	// next revision no. (null when it is not of that register)
	public function doc_for_revision(string $type, int $recid): ?array {
		$t = MyManualModel::type($type);
		if (!$t) { return null; }
		$doc = $this->db->query("SELECT * FROM tbl_qms_document WHERE `recid` = ? AND `doc_type` = ?", [$recid, $t[0]])->getRowArray();
		if (!$doc) { return null; }
		$doc['current'] = $this->db->query("SELECT * FROM tbl_qms_document_rev WHERE `recid` = ?", [(int) $doc['current_rev_id']])->getRowArray();
		$doc['next_revision'] = 1 + (int) ($this->db->query("SELECT MAX(`revision_no`) m FROM tbl_qms_document_rev WHERE `document_id` = ?", [$recid])->getRowArray()['m'] ?? 0);
		$doc['type_key'] = $type;
		return $doc;
	}

	// A request this user may open, or null
	private function dcr(int $recid): ?array {
		$r = $this->db->query("SELECT * FROM tbl_qms_dcr WHERE `recid` = ?", [$recid])->getRowArray();
		if (!$r || (!self::is_staff() && $r['requested_by'] !== $this->cuser)) { return null; }
		return $r;
	}

	// May the user correct (or withdraw) it: the requester, until it is approved
	private function can_edit(array $r): bool {
		return $r['requested_by'] === $this->cuser && (int) $r['is_approved'] === 0;
	}

	//LOAD - one request: its files, comments, who opened it, what this user may do
	public function dcr_load(int $recid): ?array {
		$r = $this->dcr($recid);
		if (!$r) { return null; }
		$this->seen($recid);
		$r['status'] = self::statusOf($r);
		$types = self::types();
		$r['type_label'] = $types[$r['type_key']]['label'] ?? $r['doc_type'];
		$r['files'] = $this->db->query("SELECT `recid`, `orig_name`, `mime_type`, `file_size`, `added_by`, `added_at` FROM tbl_qms_dcr_file WHERE `dcr_id` = ? ORDER BY `recid`", [$recid])->getResultArray();
		$r['comments'] = $this->db->query("
			SELECT c.`recid`, c.`username`, c.`full_name`, c.`body`, c.`added_at` FROM tbl_qms_dcr_comment c WHERE c.`dcr_id` = ? ORDER BY c.`recid`
		", [$recid])->getResultArray();
		$r['seen'] = $this->db->query("
			SELECT s.`username`, COALESCE(u.`full_name`, s.`username`) AS full_name, s.`first_seen`, s.`last_seen`, s.`times`
			FROM tbl_qms_dcr_seen s LEFT JOIN myua_user u ON u.`username` = s.`username`
			WHERE s.`dcr_id` = ? ORDER BY s.`first_seen`
		", [$recid])->getResultArray();
		$r['requester_name'] = (string) ($this->db->query("SELECT `full_name` FROM myua_user WHERE `username` = ?", [$r['requested_by']])->getRowArray()['full_name'] ?? $r['requested_by']);
		$r['can_edit'] = $this->can_edit($r);
		$r['can_decide'] = self::can_approve() && $r['status'] === 'pending';
		// a revision: what the register has now
		$r['register'] = null;
		if ((int) $r['document_id'] > 0) {
			$doc = $this->db->query("SELECT d.`recid`, d.`doc_code`, d.`subject`, v.`revision_no`, v.`effectivity_date` FROM tbl_qms_document d LEFT JOIN tbl_qms_document_rev v ON v.`recid` = d.`current_rev_id` WHERE d.`recid` = ?", [(int) $r['document_id']])->getRowArray();
			$r['register'] = $doc ?: null;
		}
		return $r;
	}

	private function seen(int $recid): void {
		try {
			$this->db->query("
				INSERT INTO tbl_qms_dcr_seen (`dcr_id`, `username`, `first_seen`, `last_seen`, `times`) VALUES (?, ?, NOW(), NOW(), 1)
				ON DUPLICATE KEY UPDATE `last_seen` = NOW(), `times` = `times` + 1
			", [$recid, $this->cuser]);
		} catch (\Throwable $e) {
			log_message('error', 'QMIS DCR seen: ' . $e->getMessage());
		}
	}

	// The posted request fields, checked (the header of a New request goes through the
	// register's own check, MyManualModel::head_fields)
	private function rev_fields(): array {
		$p = fn ($k) => trim((string) $this->request->getPost($k));
		$f = [
			'revision_no' => max(0, (int) $this->request->getPost('revision_no')),
			'effectivity_date' => self::d($this->request->getPost('effectivity_date')),
			'reason' => mb_substr($p('reason'), 0, 2000),
			'details' => mb_substr($p('details'), 0, 4000),
			'page_count' => max(0, (int) $this->request->getPost('page_count')),
			'remarks' => mb_substr($p('remarks'), 0, 250),
			'prepared_by' => mb_substr($p('prepared_by'), 0, 150),
			'prepared_division' => mb_substr($p('prepared_division'), 0, 150),
			'prepared_designation' => mb_substr($p('prepared_designation'), 0, 150),
			'prepared_at' => self::dt($this->request->getPost('prepared_at')),
		];
		if ($f['effectivity_date'] === null) { self::say('error', 'Set the effectivity date!'); }
		if ($f['reason'] === '') { self::say('error', 'Give the reason for the request!'); }
		if ($f['details'] === '') { self::say('error', 'Give the details of the change!'); }
		if ($f['page_count'] < 1) { self::say('error', 'Enter the page count!'); }
		if ($f['prepared_by'] === '') { self::say('error', 'Name who prepared it!'); }
		return $f;
	}

	// A Revision request against the register as it is now: the revision no. above every
	// earlier one, the effectivity not before the current revision's
	private function check_revision(array $doc, int $revision_no, ?string $effectivity): void {
		$max = (int) ($this->db->query("SELECT MAX(`revision_no`) m FROM tbl_qms_document_rev WHERE `document_id` = ?", [(int) $doc['recid']])->getRowArray()['m'] ?? 0);
		if ($revision_no <= $max) { self::say('error', "{$doc['doc_code']} is at revision {$max}: the new revision no. must be above it."); }
		$cur = $this->db->query("SELECT `effectivity_date` FROM tbl_qms_document_rev WHERE `recid` = ?", [(int) $doc['current_rev_id']])->getRowArray();
		if ($cur && $cur['effectivity_date'] && $effectivity < $cur['effectivity_date']) {
			self::say('error', 'The revision cannot take effect before the current one (' . date('M j, Y', strtotime($cur['effectivity_date'])) . ').');
		}
	}

	private function posted_files(): array {
		[$files, $error] = model('App\Models\MyUploadsModel')->upload_files(false, MyManualModel::FILE_MAX_BYTES, MyManualModel::FILE_MAX_TOTAL, MyManualModel::FILE_MAX_COUNT);
		if ($error !== '') { self::say('error', $error); }
		foreach ($files as $up) {
			if (!$up['is_image'] && !in_array($up['ext'], MyManualModel::FILE_TYPES, true)) {
				self::say('error', $up['file']->getClientName() . ' cannot be kept here. Allowed: PDF, Word, Excel, PowerPoint and images.');
			}
		}
		return $files;
	}

	private function next_no(): string {
		$y = date('Y');
		$last = $this->db->query("SELECT `dcr_no` FROM tbl_qms_dcr WHERE `dcr_no` LIKE ? ORDER BY `dcr_no` DESC LIMIT 1", ["DCR-{$y}-%"])->getRowArray();
		$n = $last ? (int) substr($last['dcr_no'], -4) + 1 : 1;
		return sprintf('DCR-%s-%04d', $y, $n);
	}

	//SAVE - a new request (New: a document for a register; Revision: of a register
	// document), or the requester correcting theirs (a returned one goes back for approval)
	public function dcr_save() {
		$recid = (int) $this->request->getPost('recid');
		$before = $recid ? $this->db->query("SELECT * FROM tbl_qms_dcr WHERE `recid` = ?", [$recid])->getRowArray() : null;
		if ($recid && (!$before || !$this->can_edit($before))) { self::say('error', 'Only the requester can change a request, until it is approved.'); }

		$type = $before ? $before['type_key'] : strtolower((string) $this->request->getPost('type'));
		$t = MyManualModel::type($type);
		if (!$t) { self::say('error', 'Pick the register the document goes to.'); }
		$request_type = $before ? $before['request_type'] : ($this->request->getPost('request_type') === 'Revision' ? 'Revision' : 'New');
		$f = $this->rev_fields();

		if ($request_type === 'Revision') {
			// the document's header stays as the register has it
			$doc_id = $before ? (int) $before['document_id'] : (int) $this->request->getPost('document_id');
			$doc = $this->db->query("SELECT * FROM tbl_qms_document WHERE `recid` = ? AND `doc_type` = ?", [$doc_id, $t[0]])->getRowArray();
			if (!$doc) { self::say('error', 'The document to revise is no longer in the ' . $t[1] . '.'); }
			$this->check_revision($doc, $f['revision_no'], $f['effectivity_date']);
			$h = ['office' => $doc['office'], 'unit' => $doc['unit'], 'section_no' => $doc['section_no'], 'subject_no' => $doc['subject_no'], 'series_no' => $doc['series_no'],
				'doc_code' => $doc['doc_code'], 'section' => $doc['section'], 'subject' => $doc['subject']];
			$custom = 0;
		} else {
			$doc_id = 0;
			$custom = $this->request->getPost('custom_code') ? 1 : 0;
			$h = model('App\Models\Qmis\MyManualModel')->head_fields($type, 0, $custom ? (string) $this->request->getPost('doc_code') : null);
			// another open request for the same code
			$dup = $this->db->query("SELECT `dcr_no` FROM tbl_qms_dcr WHERE `type_key` = ? AND `request_type` = 'New' AND `doc_code` = ? AND `is_approved` = 0 AND `recid` <> ?", [$type, $h['doc_code'], $recid])->getRowArray();
			if ($dup) { self::say('error', "{$h['doc_code']} is already requested in {$dup['dcr_no']}."); }
		}

		$files = $this->posted_files();
		if (!$recid && !$files) { self::say('error', 'Attach the ' . ($request_type === 'Revision' ? 'revised ' : '') . 'document file (PDF, Word, ...).'); }
		$uploads = model('App\Models\MyUploadsModel');
		$stored = array_map(fn ($up) => $uploads->upload_store('qmis', $up), $files);

		$cols = ['office', 'unit', 'section_no', 'subject_no', 'series_no', 'doc_code', 'section', 'subject'];
		$vals = array_merge(array_map(fn ($c) => $h[$c] ?? '', $cols), array_values($f));
		$set = implode(', ', array_map(fn ($c) => "`{$c}` = ?", array_merge($cols, array_keys($f))));

		$this->db->transStart();
		if (!$recid) {
			$no = $this->next_no();
			$this->db->query("
				INSERT INTO tbl_qms_dcr SET `dcr_no` = ?, `type_key` = ?, `doc_type` = ?, `request_type` = ?, `document_id` = ?, `custom_code` = ?, {$set},
					`is_pending` = 1, `requested_by` = ?, `added_by` = ?, `added_at` = NOW(), `updated_at` = NOW()
			", array_merge([$no, $type, $t[0], $request_type, $doc_id, $custom], $vals, [$this->cuser, $this->cuser]));
			$recid = (int) $this->db->insertID();
		} else {
			$no = $before['dcr_no'];
			$returned = (int) $before['is_disapproved'] === 1;
			$this->db->query("
				UPDATE tbl_qms_dcr SET `custom_code` = ?, {$set}, `updated_at` = NOW()" . ($returned ? ", `is_pending` = 1, `is_disapproved` = 0" : '') . " WHERE `recid` = ?
			", array_merge([$custom], $vals, [$recid]));
		}
		foreach ($stored as $row) {
			$this->db->query("INSERT INTO tbl_qms_dcr_file (`dcr_id`, `file_name`, `orig_name`, `mime_type`, `file_size`, `added_by`, `added_at`) VALUES (?, ?, ?, ?, ?, ?, NOW())",
				[$recid, $row['file_name'], $row['orig_name'], $row['mime_type'], $row['file_size'], $this->cuser]);
		}
		$this->db->transComplete();
		if ($this->db->transStatus() === false) {
			foreach ($stored as $row) { @unlink(WRITEPATH . 'uploads/qmis/' . $row['file_name']); }
			self::say('error', 'The request was not saved. Try again.');
		}

		$what = $request_type . ' · ' . $t[1] . ' · ' . $h['doc_code'] . ' revision ' . $f['revision_no'];
		if (!$before) {
			MyHistoryModel::log('qmsdcr', $recid, 'SUBMITTED', $what . ($stored ? ' · ' . count($stored) . ' file' . (count($stored) === 1 ? '' : 's') : ''), null, $no);
			self::say('success', "{$no} filed. It now waits for approval.", 'qmis/mydcr?meaction=MAIN&recid=' . $recid);
		}
		$changes = MyHistoryModel::diff($before, MyHistoryModel::row('tbl_qms_dcr', $recid));
		$changes = $changes ? array_values(array_filter($changes, fn ($c) => !in_array($c['field'] ?? '', ['updated_at', 'is_pending', 'is_disapproved'], true))) : [];
		$resubmitted = (int) $before['is_disapproved'] === 1;
		MyHistoryModel::log('qmsdcr', $recid, $resubmitted ? 'RESUBMITTED' : 'UPDATED', $stored ? 'Added: ' . implode(', ', array_column($stored, 'orig_name')) : '', $changes ?: null, $no);
		self::say('success', $resubmitted ? "{$no} corrected and sent back for approval." : "{$no} updated!", 'qmis/mydcr?meaction=MAIN&recid=' . $recid);
	}

	//DECIDE - approve (written into the register) or disapprove (returned, remarks required)
	public function dcr_decide(bool $approve) {
		$recid = (int) $this->request->getPost('recid');
		$remarks = mb_substr(trim((string) $this->request->getPost('remarks')), 0, 250);
		fods_require_access(\Config\AccessCodes::QMSDCR_APPROVE, 'Approve');
		$r = $this->db->query("SELECT * FROM tbl_qms_dcr WHERE `recid` = ?", [$recid])->getRowArray();
		if (!$r || self::statusOf($r) !== 'pending') { self::say('error', 'This request is not waiting for approval.'); }
		$me = fods_current_user();
		$who = [(string) $this->cuser, (string) ($me['full_name'] ?? $this->cuser), (string) ($me['division'] ?? ''), (string) ($me['position'] ?? '')];
		$back = 'qmis/mydcr?meaction=MAIN&recid=' . $recid;

		if (!$approve) {
			if ($remarks === '') { self::say('error', 'Give the reason for returning it.'); }
			$this->db->query("
				UPDATE tbl_qms_dcr SET `is_pending` = 0, `is_disapproved` = 1, `approver` = ?, `approver_name` = ?, `approver_division` = ?, `approver_designation` = ?,
					`decided_at` = NOW(), `decision_remarks` = ?, `updated_at` = NOW() WHERE `recid` = ?
			", array_merge($who, [$remarks, $recid]));
			MyHistoryModel::log('qmsdcr', $recid, 'DISAPPROVED', $remarks, null, $r['dcr_no']);
			self::say('warning', "{$r['dcr_no']} returned to the requester.", $back);
		}

		$t = MyManualModel::type($r['type_key']);
		if (!$t) { self::say('error', 'Its register is not open any more.'); }
		$doc = null;
		if ($r['request_type'] === 'Revision') {
			$doc = $this->db->query("SELECT * FROM tbl_qms_document WHERE `recid` = ? AND `doc_type` = ?", [(int) $r['document_id'], $t[0]])->getRowArray();
			if (!$doc) { self::say('error', 'The document to revise is no longer in the ' . $t[1] . '. Return the request.'); }
			$this->check_revision($doc, (int) $r['revision_no'], $r['effectivity_date']);
		} elseif ($this->db->query("SELECT 1 FROM tbl_qms_document WHERE `doc_type` = ? AND `doc_code` = ?", [$t[0], $r['doc_code']])->getRowArray()) {
			self::say('error', "{$r['doc_code']} is already in the {$t[1]}. Return the request (it may need a revision request instead).");
		}

		// the files go into the register as copies (the request keeps its own)
		$uploads = model('App\Models\MyUploadsModel');
		$copies = [];
		foreach ($this->db->query("SELECT * FROM tbl_qms_dcr_file WHERE `dcr_id` = ? ORDER BY `recid`", [$recid])->getResultArray() as $f) {
			$src = $uploads->upload_path('qmis', $f['file_name']);
			$dir = WRITEPATH . 'uploads/qmis/' . date('Y');
			if (!is_dir($dir)) { mkdir($dir, 0755, true); }
			$name = date('Y') . '/' . bin2hex(random_bytes(16)) . '.' . strtolower(pathinfo($f['file_name'], PATHINFO_EXTENSION));
			if ($src === null || !@copy($src, WRITEPATH . 'uploads/qmis/' . $name)) {
				foreach ($copies as $c) { @unlink(WRITEPATH . 'uploads/qmis/' . $c['file_name']); }
				self::say('error', $f['orig_name'] . ' could not be copied into the register. Try again.');
			}
			$copies[] = ['file_name' => $name] + $f;
		}
		if (!$copies) { self::say('error', 'The request has no document file.'); }

		$this->db->transStart();
		if (!$doc) {
			$this->db->query("
				INSERT INTO tbl_qms_document (`doc_type`, `office`, `unit`, `section_no`, `subject_no`, `series_no`, `doc_code`, `section`, `subject`, `added_by`, `added_at`, `updated_at`)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
			", [$t[0], $r['office'], $r['unit'], $r['section_no'], $r['subject_no'], $r['series_no'], $r['doc_code'], $r['section'], $r['subject'], $r['requested_by']]);
			$doc_id = (int) $this->db->insertID();
		} else {
			$doc_id = (int) $doc['recid'];
			$this->db->query("UPDATE tbl_qms_document_rev SET `is_current` = 0 WHERE `document_id` = ?", [$doc_id]);
		}
		$this->db->query("
			INSERT INTO tbl_qms_document_rev (`document_id`, `revision_no`, `effectivity_date`, `request_status`, `entry_type`, `revision_status`, `reason`, `details`, `page_count`, `remarks`,
				`prepared_by`, `prepared_division`, `prepared_designation`, `prepared_at`, `approved_by`, `approved_division`, `approved_designation`, `approved_at`, `is_current`, `added_by`, `added_at`)
			VALUES (?, ?, ?, ?, ?, 'Approved', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1, ?, NOW())
		", [$doc_id, (int) $r['revision_no'], $r['effectivity_date'], $r['request_type'], self::ENTRY, $r['reason'], $r['details'], (int) $r['page_count'], $r['remarks'],
			$r['prepared_by'], $r['prepared_division'], $r['prepared_designation'], $r['prepared_at'], $who[1], $who[2], $who[3], $this->cuser]);
		$rev_id = (int) $this->db->insertID();
		$this->db->query("UPDATE tbl_qms_document SET `current_rev_id` = ?, `updated_at` = NOW() WHERE `recid` = ?", [$rev_id, $doc_id]);
		foreach ($copies as $c) {
			$this->db->query("INSERT INTO tbl_qms_document_file (`document_id`, `rev_id`, `file_name`, `orig_name`, `mime_type`, `file_size`, `added_by`, `added_at`) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
				[$doc_id, $rev_id, $c['file_name'], $c['orig_name'], $c['mime_type'], $c['file_size'], $this->cuser]);
		}
		$this->db->query("
			UPDATE tbl_qms_dcr SET `is_pending` = 0, `is_approved` = 1, `approver` = ?, `approver_name` = ?, `approver_division` = ?, `approver_designation` = ?,
				`decided_at` = NOW(), `decision_remarks` = ?, `document_id` = ?, `rev_id` = ?, `updated_at` = NOW() WHERE `recid` = ?
		", array_merge($who, [$remarks, $doc_id, $rev_id, $recid]));
		$this->db->transComplete();
		if ($this->db->transStatus() === false) {
			foreach ($copies as $c) { @unlink(WRITEPATH . 'uploads/qmis/' . $c['file_name']); }
			self::say('error', 'The request was not approved. Try again.');
		}

		MyHistoryModel::log('qmsdcr', $recid, 'APPROVED', ($remarks !== '' ? $remarks . ' · ' : '') . 'Written into the ' . $t[1] . ': ' . $r['doc_code'] . ' revision ' . $r['revision_no'], null, $r['dcr_no']);
		MyHistoryModel::log('qmsdoc', $doc_id, $doc ? 'REVISED' : 'CREATED', ($doc ? 'Revision ' . $r['revision_no'] : $r['subject'] . ' · Revision ' . $r['revision_no']) . ', effective ' . date('M j, Y', strtotime($r['effectivity_date'])) . ' · from ' . $r['dcr_no'] . ', approved by ' . $who[1], null, $r['doc_code']);
		self::say('success', "{$r['dcr_no']} approved. {$r['doc_code']} " . ($doc ? 'is now at revision ' . $r['revision_no'] : 'is added to the ' . $t[1]) . '.', $back);
	}

	//WITHDRAW - the requester removes a request (and its files) until it is approved
	public function dcr_delete() {
		$recid = (int) $this->request->getPost('recid');
		$r = $this->db->query("SELECT * FROM tbl_qms_dcr WHERE `recid` = ?", [$recid])->getRowArray();
		if (!$r || !$this->can_edit($r)) { self::say('error', 'Only the requester can withdraw a request, until it is approved.'); }
		$uploads = model('App\Models\MyUploadsModel');
		$paths = array_filter(array_map(fn ($f) => $uploads->upload_path('qmis', $f['file_name']), $this->db->query("SELECT `file_name` FROM tbl_qms_dcr_file WHERE `dcr_id` = ?", [$recid])->getResultArray()));
		$this->db->transStart();
		foreach (['tbl_qms_dcr_file', 'tbl_qms_dcr_comment', 'tbl_qms_dcr_seen'] as $tb) {
			$this->db->query("DELETE FROM {$tb} WHERE `dcr_id` = ?", [$recid]);
		}
		$this->db->query("DELETE FROM tbl_qms_dcr WHERE `recid` = ?", [$recid]);
		$this->db->transComplete();
		if ($this->db->transStatus() === false) { self::say('error', 'The request was not withdrawn. Try again.'); }
		foreach ($paths as $p) { @unlink($p); }
		MyHistoryModel::log('qmsdcr', $recid, 'DELETED', 'Withdrawn by the requester · ' . $r['doc_code'], null, $r['dcr_no']);
		self::say('warning', "{$r['dcr_no']} withdrawn.", 'qmis/mydcr?meaction=MAIN');
	}

	//FILE - one file of a request this user may open, or null
	public function file($id): ?array {
		$f = $this->db->query("SELECT * FROM tbl_qms_dcr_file WHERE `recid` = ?", [(int) $id])->getRowArray();
		if (!$f || !$this->dcr((int) $f['dcr_id'])) { return null; }
		$path = model('App\Models\MyUploadsModel')->upload_path('qmis', $f['file_name']);
		return $path === null ? null : $f + ['path' => $path];
	}

	//FILE - REMOVE a wrong file (the requester, until approved; at least one stays). JSON.
	public function file_remove(): array {
		$f = $this->db->query("SELECT f.*, r.`dcr_no`, r.`requested_by`, r.`is_approved` FROM tbl_qms_dcr_file f JOIN tbl_qms_dcr r ON r.`recid` = f.`dcr_id` WHERE f.`recid` = ?", [(int) $this->request->getPost('id')])->getRowArray();
		if (!$f) { return ['code' => 404, 'body' => ['error' => 'File not found.']]; }
		if (!$this->can_edit($f)) { return ['code' => 403, 'body' => ['error' => 'Only the requester can change the files, until the request is approved.']]; }
		if ((int) $this->db->query("SELECT COUNT(*) c FROM tbl_qms_dcr_file WHERE `dcr_id` = ?", [$f['dcr_id']])->getRowArray()['c'] <= 1) {
			return ['code' => 422, 'body' => ['error' => 'A request keeps at least one file. Add the right file first, then remove this one.']];
		}
		$this->db->query("DELETE FROM tbl_qms_dcr_file WHERE `recid` = ?", [$f['recid']]);
		$path = model('App\Models\MyUploadsModel')->upload_path('qmis', $f['file_name']);
		if ($path !== null) { @unlink($path); }
		$this->db->query("UPDATE tbl_qms_dcr SET `updated_at` = NOW() WHERE `recid` = ?", [$f['dcr_id']]);
		MyHistoryModel::log('qmsdcr', (int) $f['dcr_id'], 'DOCUMENT_REMOVED', $f['orig_name'], null, $f['dcr_no']);
		return ['code' => 200, 'body' => ['ok' => true, 'message' => $f['orig_name'] . ' removed.']];
	}

	//COMMENT - anyone who may open the request adds one (JSON: the comment)
	public function comment_add(): array {
		$recid = (int) $this->request->getPost('recid');
		$body = trim((string) $this->request->getPost('body'));
		if (!$this->dcr($recid)) { return ['code' => 404, 'body' => ['error' => 'Request not found.']]; }
		if ($body === '') { return ['code' => 422, 'body' => ['error' => 'Write the comment first.']]; }
		$body = mb_substr($body, 0, 2000);
		$me = fods_current_user();
		$name = (string) ($me['full_name'] ?? $this->cuser);
		$this->db->query("INSERT INTO tbl_qms_dcr_comment (`dcr_id`, `username`, `full_name`, `body`, `added_at`) VALUES (?, ?, ?, ?, NOW())", [$recid, $this->cuser, $name, $body]);
		$id = (int) $this->db->insertID();
		$this->db->query("UPDATE tbl_qms_dcr SET `updated_at` = NOW() WHERE `recid` = ?", [$recid]);
		return ['code' => 200, 'body' => ['ok' => true, 'comment' => ['recid' => $id, 'username' => $this->cuser, 'full_name' => $name, 'body' => $body, 'added_at' => date('Y-m-d H:i:s')]]];
	}
}
