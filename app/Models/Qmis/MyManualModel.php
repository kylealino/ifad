<?php
namespace App\Models\Qmis;
use CodeIgniter\Model;
use App\Models\MyHistoryModel;

/**
 * QMIS - the manuals (one engine for every manual; the Quality Manual first).
 * A document is one controlled document of a manual (code = TYPE-OFFICE[-UNIT] SS-NN[-SERIES],
 * e.g. QM-FNRI 01-01, PM-FAD-MS 07-01; a form is UNIT[-SECTION]-NO, e.g. DC-001). Each version of it is a revision with its own files; a new
 * revision becomes the current one and the earlier ones stay, so every past
 * version and its files can still be opened (the Revisions tab).
 *   reading     - everyone signed in (opening a document records "Seen by")
 *   controlling - the manual's access codes: add, update (edit, add files,
 *                 new revision, remove a file of the current revision), delete
 * Saves echo a toastr <script> and exit (say()), like the FODS / VRP models;
 * history goes to tbl_record_history, module 'qmsdoc'.
 */
class MyManualModel extends Model
{
	protected $db;

	// key => [code on the document, label, icon, live, [add, update, delete] codes]
	const TYPES = [
		'qm' => ['QM', 'Quality Manual', 'ti-book-2', true, [\Config\AccessCodes::QMSMANUAL_ADD, \Config\AccessCodes::QMSMANUAL_UPDATE, \Config\AccessCodes::QMSMANUAL_DELETE]],
		'pm' => ['PM', 'Procedures Manual', 'ti-list-check', true, [\Config\AccessCodes::QMSPROC_ADD, \Config\AccessCodes::QMSPROC_UPDATE, \Config\AccessCodes::QMSPROC_DELETE]],
		'wi' => ['WI', 'Work Instructions Manual', 'ti-clipboard-text', true, [\Config\AccessCodes::QMSWI_ADD, \Config\AccessCodes::QMSWI_UPDATE, \Config\AccessCodes::QMSWI_DELETE]],
		'fm' => ['FM', 'Forms Manual', 'ti-forms', true, [\Config\AccessCodes::QMSFORM_ADD, \Config\AccessCodes::QMSFORM_UPDATE, \Config\AccessCodes::QMSFORM_DELETE]],
		'fo' => ['FO', 'Functional Objectives', 'ti-target', true, [\Config\AccessCodes::QMSFO_ADD, \Config\AccessCodes::QMSFO_UPDATE, \Config\AccessCodes::QMSFO_DELETE]],
		'qp' => ['QP', 'Quality Policy', 'ti-shield-check', true, [\Config\AccessCodes::QMSQP_ADD, \Config\AccessCodes::QMSQP_UPDATE, \Config\AccessCodes::QMSQP_DELETE]],
		'md' => ['M', 'Mandate', 'ti-flag', true, [\Config\AccessCodes::QMSMANDATE_ADD, \Config\AccessCodes::QMSMANDATE_UPDATE, \Config\AccessCodes::QMSMANDATE_DELETE]],
		'qo' => ['QO', 'Quality Objectives', 'ti-chart-arrows', true, [\Config\AccessCodes::QMSQO_ADD, \Config\AccessCodes::QMSQO_UPDATE, \Config\AccessCodes::QMSQO_DELETE]],
		'ml' => ['ML', 'Master List', 'ti-list-details', true, [\Config\AccessCodes::QMSML_ADD, \Config\AccessCodes::QMSML_UPDATE, \Config\AccessCodes::QMSML_DELETE]],
	];
	const OFFICES = ['FNRI', 'ISO9001:2015'];
	// Each manual's document header, as in the office QMIS: what it calls the parts of the
	// code (office / section no. / subject no. are the columns), whether it has a functional
	// unit and a series no., how the code is built (code()), and which fields are required
	// (subject / title always is).
	//   manual - TYPE-OFFICE[-UNIT] SS-NN[-SERIES]   QM-FNRI 01-01, PM-FAD-MS 07-01, FO-FAD-AS, QP-ISO9001:2015, M-ISO9001:2015
	//            (the numbers left out when blank: functional objectives have none)
	//   form   - UNIT[-SECTION NO.]-NO.              DC-001, OD-MISU-002 (no type, no division)
	//   free   - typed in (quality objectives are filed under the Quality Manual's code,
	//            QM-FNRI 06-02; master lists under the document control unit's, ML-DC-001);
	//            left blank, it is built as for manual
	const FORMS = [
		'qm' => ['office' => 'Office', 'section_no' => 'Section no.', 'subject_no' => 'Subject no.', 'unit' => false, 'series' => false, 'pattern' => 'manual', 'need' => ['office', 'section_no', 'subject_no', 'section']],
		'pm' => ['office' => 'Division', 'section_no' => 'Clause no.', 'subject_no' => 'Sub-clause no.', 'unit' => true, 'series' => true, 'pattern' => 'manual', 'need' => ['office', 'section_no', 'subject_no', 'section']],
		'wi' => ['office' => 'Division', 'section_no' => 'Clause no.', 'subject_no' => 'Sub-clause no.', 'unit' => true, 'series' => true, 'pattern' => 'manual', 'need' => ['office', 'section_no', 'subject_no', 'section']],
		'fm' => ['office' => 'Division', 'section_no' => 'Section no.', 'subject_no' => 'Subject no.', 'unit' => true, 'series' => false, 'pattern' => 'form', 'need' => ['unit', 'subject_no']],
		'fo' => ['office' => 'Division', 'section_no' => 'Section no.', 'subject_no' => 'Subject no.', 'unit' => true, 'series' => false, 'pattern' => 'manual', 'need' => ['office', 'unit']],
		'qp' => ['office' => 'Division', 'section_no' => 'Section no.', 'subject_no' => 'Subject no.', 'unit' => true, 'series' => false, 'pattern' => 'manual', 'need' => ['office']],
		'md' => ['office' => 'Division', 'section_no' => 'Section no.', 'subject_no' => 'Subject no.', 'unit' => true, 'series' => false, 'pattern' => 'manual', 'need' => ['office']],
		'qo' => ['office' => 'Division', 'section_no' => 'Section no.', 'subject_no' => 'Subject no.', 'unit' => true, 'series' => false, 'pattern' => 'free', 'need' => ['office']],
		'ml' => ['office' => 'Division', 'section_no' => 'Section no.', 'subject_no' => 'Subject no.', 'unit' => true, 'series' => false, 'pattern' => 'free', 'need' => ['office']],
	];
	const FILE_MAX_BYTES = 20971520;   // 20 MB a file
	const FILE_MAX_TOTAL = 39845888;   // 38 MB an upload (PHP post_max_size is 40 MB)
	const FILE_MAX_COUNT = 10;
	const FILE_TYPES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];   // plus images

	public function __construct(){
		parent::__construct();
		$this->session = session();
		$this->request = \Config\Services::request();
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

	// A live manual type, or null
	public static function type(?string $key): ?array {
		$t = self::TYPES[(string) $key] ?? null;
		return $t && $t[3] ? $t : null;
	}

	// May the signed-in user add / update / delete documents of this manual?
	public static function can(string $type, string $what): bool {
		$codes = self::TYPES[$type][4] ?? [];
		$i = ['add' => 0, 'update' => 1, 'delete' => 2][$what] ?? -1;
		return isset($codes[$i]) && fods_has_access($codes[$i]);
	}

	public static function perms(string $type): array {
		return ['add' => self::can($type, 'add'), 'edit' => self::can($type, 'update'), 'delete' => self::can($type, 'delete')];
	}

	public static function form(string $type): array {
		return self::FORMS[$type] ?? self::FORMS['qm'];
	}

	// "QM-FNRI 01-01", "PM-FAD-MS 07-01" (functional unit), "... 07-01-02" (series no.);
	// a form: "DC-001" (functional unit and subject no.), "DC-01-001" with a section no.
	public static function code(string $type, string $office, string $section_no, string $subject_no, string $unit = '', string $series_no = ''): string {
		if (self::form($type)['pattern'] === 'form') {
			return $unit . ($section_no !== '' ? '-' . $section_no : '') . '-' . $subject_no;
		}
		$nos = implode('-', array_filter([$section_no, $subject_no], fn ($v) => $v !== ''));
		return self::TYPES[$type][0] . '-' . $office . ($unit !== '' ? '-' . $unit : '') . ($nos !== '' ? ' ' . $nos : '') . ($series_no !== '' ? '-' . $series_no : '');
	}

	// Toast (and redirect) for the AJAX saves: the JS puts this into .me-outp-msg
	public static function say($color, $message, $redirect = null) {
		$title = $color === 'error' ? 'Oops!' : 'Well Done!';
		if ($redirect !== null) {
			$redirect = site_url($redirect);
		}
		echo "
		<script>
		toastr.{$color}(" . json_encode($message, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ", '{$title}', {
				progressBar: true,
				closeButton: true,
				timeOut:" . ($color === 'error' ? 3000 : 2000) . ",
			});
		" . ($redirect !== null ? "setTimeout(function () { window.location.href = " . json_encode($redirect) . "; }, 1000);" : "") . "
		</script>
		";
		exit;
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

	//LIST - every document of a manual with its current revision, its files, how many
	// revisions, who has seen it (and whether the signed-in user has)
	public function doc_list(string $type): array {
		$rows = $this->db->query("
			SELECT d.`recid`, d.`office`, d.`unit`, d.`section_no`, d.`subject_no`, d.`series_no`, d.`doc_code`, d.`section`, d.`subject`, d.`current_rev_id`, d.`added_at`,
				COALESCE(d.`updated_at`, d.`added_at`) AS updated_at,
				r.`revision_no`, r.`effectivity_date`, r.`request_status`, r.`revision_status`, r.`page_count`,
				r.`prepared_by`, r.`prepared_at`, r.`approved_by`, r.`approved_at`,
				COALESCE(n.revisions, 0) AS revisions,
				COALESCE(s.seen, 0) AS seen_count
			FROM tbl_qms_document d
			LEFT JOIN tbl_qms_document_rev r ON r.`recid` = d.`current_rev_id`
			LEFT JOIN (SELECT `document_id`, COUNT(*) revisions FROM tbl_qms_document_rev GROUP BY `document_id`) n ON n.document_id = d.recid
			LEFT JOIN (SELECT `document_id`, COUNT(*) seen FROM tbl_qms_document_seen GROUP BY `document_id`) s ON s.document_id = d.recid
			WHERE d.`doc_type` = ?
			ORDER BY d.`section_no`, d.`subject_no`, d.`series_no`, d.`office`, d.`unit`
		", [self::TYPES[$type][0]])->getResultArray();
		$files = [];
		$revs = array_values(array_filter(array_map(fn ($r) => (int) $r['current_rev_id'], $rows)));
		if ($revs) {
			foreach ($this->db->query("SELECT `recid`, `rev_id`, `orig_name`, `mime_type`, `file_size` FROM tbl_qms_document_file WHERE `rev_id` IN (" . implode(',', array_fill(0, count($revs), '?')) . ") ORDER BY `recid`", $revs)->getResultArray() as $f) {
				$files[$f['rev_id']][] = $f;
			}
		}
		foreach ($rows as &$row) {
			$row['files'] = $files[$row['current_rev_id']] ?? [];
		}
		return $rows;
	}

	// What the editor picks from: offices, sections used so far, and the people
	// (prepared / approved by, with their division and position)
	public function lookups(string $type): array {
		$offices = array_column($this->db->query("SELECT DISTINCT `office` FROM tbl_qms_document WHERE `office` <> '' ORDER BY `office`")->getResultArray(), 'office');
		return [
			'offices' => array_values(array_unique(array_merge(self::OFFICES, $offices))),
			'units' => array_column($this->db->query("SELECT DISTINCT `unit` FROM tbl_qms_document WHERE `doc_type` = ? AND `unit` <> '' ORDER BY `unit`", [self::TYPES[$type][0]])->getResultArray(), 'unit'),
			'form' => self::form($type),
			'sections' => $this->db->query("SELECT `section`, MIN(`section_no`) AS section_no FROM tbl_qms_document WHERE `doc_type` = ? AND `section` <> '' GROUP BY `section` ORDER BY MIN(`section_no`)", [self::TYPES[$type][0]])->getResultArray(),
			'people' => $this->db->query("SELECT `full_name`, `division`, `position` FROM myua_user WHERE `is_active` = 1 AND `full_name` <> '' ORDER BY `full_name`")->getResultArray(),
			'code' => self::TYPES[$type][0],
		];
	}

	// The document, or null when it is not of this manual
	private function doc(string $type, int $recid): ?array {
		$doc = $this->db->query("SELECT * FROM tbl_qms_document WHERE `recid` = ? AND `doc_type` = ?", [$recid, self::TYPES[$type][0]])->getRowArray();
		return $doc ?: null;
	}

	//LOAD - one document: its current revision, every revision (newest first) with its
	// files, and who has seen it. Opening it records that the signed-in user saw it.
	public function doc_load(string $type, int $recid): ?array {
		$doc = $this->doc($type, $recid);
		if ($doc === null) {
			return null;
		}
		$this->seen($recid);
		$revs = $this->db->query("SELECT * FROM tbl_qms_document_rev WHERE `document_id` = ? ORDER BY `revision_no` DESC, `recid` DESC", [$recid])->getResultArray();
		$files = [];
		foreach ($this->db->query("SELECT `recid`, `rev_id`, `orig_name`, `mime_type`, `file_size`, `added_by`, `added_at` FROM tbl_qms_document_file WHERE `document_id` = ? ORDER BY `recid`", [$recid])->getResultArray() as $f) {
			$files[$f['rev_id']][] = $f;
		}
		foreach ($revs as &$rev) {
			$rev['files'] = $files[$rev['recid']] ?? [];
		}
		unset($rev);
		$current = array_values(array_filter($revs, fn ($r) => (int) $r['recid'] === (int) $doc['current_rev_id']))[0] ?? ($revs[0] ?? null);
		$doc['current'] = $current;
		$doc['revisions'] = $revs;
		$doc['seen'] = $this->db->query("
			SELECT s.`username`, COALESCE(u.`full_name`, s.`username`) AS full_name, s.`first_seen`, s.`last_seen`, s.`times`
			FROM tbl_qms_document_seen s LEFT JOIN myua_user u ON u.`username` = s.`username`
			WHERE s.`document_id` = ? ORDER BY s.`first_seen`
		", [$recid])->getResultArray();
		return $doc;
	}

	// The signed-in user opened the document (or one of its files)
	private function seen(int $recid): void {
		try {
			$this->db->query("
				INSERT INTO tbl_qms_document_seen (`document_id`, `username`, `first_seen`, `last_seen`, `times`) VALUES (?, ?, NOW(), NOW(), 1)
				ON DUPLICATE KEY UPDATE `last_seen` = NOW(), `times` = `times` + 1
			", [$recid, $this->cuser]);
		} catch (\Throwable $e) {
			log_message('error', 'QMIS seen: ' . $e->getMessage());   // never keeps a reader out
		}
	}

	// The posted revision fields, checked ($what: 'new' | 'edit' | 'revise')
	private function rev_fields(string $what): array {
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
			'approved_by' => mb_substr($p('approved_by'), 0, 150),
			'approved_division' => mb_substr($p('approved_division'), 0, 150),
			'approved_designation' => mb_substr($p('approved_designation'), 0, 150),
			'approved_at' => self::dt($this->request->getPost('approved_at')),
		];
		if ($f['effectivity_date'] === null) { self::say('error', 'Set the effectivity date!'); }
		if ($f['reason'] === '') { self::say('error', 'Give the reason for the ' . ($what === 'revise' ? 'revision' : 'request') . '!'); }
		if ($f['page_count'] < 1) { self::say('error', 'Enter the page count!'); }
		if ($f['prepared_by'] === '') { self::say('error', 'Name who prepared it!'); }
		if ($f['approved_by'] === '') { self::say('error', 'Name who approved it!'); }
		if ($f['prepared_at'] !== null && $f['approved_at'] !== null && $f['approved_at'] < $f['prepared_at']) {
			self::say('error', 'It cannot be approved before it was prepared.');
		}
		return $f;
	}

	// The files posted in attachments[], checked (types, sizes); [] when none
	private function posted_files(): array {
		[$files, $error] = model('App\Models\MyUploadsModel')->upload_files(false, self::FILE_MAX_BYTES, self::FILE_MAX_TOTAL, self::FILE_MAX_COUNT);
		if ($error !== '') {
			self::say('error', $error);
		}
		foreach ($files as $up) {
			if (!$up['is_image'] && !in_array($up['ext'], self::FILE_TYPES, true)) {
				self::say('error', $up['file']->getClientName() . ' cannot be kept here. Allowed: PDF, Word, Excel, PowerPoint and images.');
			}
		}
		return $files;
	}

	// Moves the files into place (before the transaction); removed again by unstore() if it fails
	private function store(array $files): array {
		$uploads = model('App\Models\MyUploadsModel');
		return array_map(fn ($up) => $uploads->upload_store('qmis', $up), $files);
	}

	private function unstore(array $stored): void {
		foreach ($stored as $row) {
			@unlink(WRITEPATH . 'uploads/qmis/' . $row['file_name']);
		}
	}

	private function insert_files(int $document_id, int $rev_id, array $stored): void {
		foreach ($stored as $row) {
			$this->db->query("
				INSERT INTO tbl_qms_document_file (`document_id`, `rev_id`, `file_name`, `orig_name`, `mime_type`, `file_size`, `added_by`, `added_at`)
				VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
			", [$document_id, $rev_id, $row['file_name'], $row['orig_name'], $row['mime_type'], $row['file_size'], $this->cuser]);
		}
	}

	private function insert_rev(int $document_id, array $f, string $request_status): int {
		$this->db->query("
			INSERT INTO tbl_qms_document_rev (`document_id`, `revision_no`, `effectivity_date`, `request_status`, `entry_type`, `revision_status`, `reason`, `details`, `page_count`, `remarks`,
				`prepared_by`, `prepared_division`, `prepared_designation`, `prepared_at`, `approved_by`, `approved_division`, `approved_designation`, `approved_at`, `is_current`, `added_by`, `added_at`)
			VALUES (?, ?, ?, ?, 'Manual Entry', 'Approved', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, NOW())
		", [$document_id, $f['revision_no'], $f['effectivity_date'], $request_status, $f['reason'], $f['details'], $f['page_count'], $f['remarks'],
			$f['prepared_by'], $f['prepared_division'], $f['prepared_designation'], $f['prepared_at'], $f['approved_by'], $f['approved_division'], $f['approved_designation'], $f['approved_at'], $this->cuser]);
		return (int) $this->db->insertID();
	}

	// The posted document header, checked: office, section no., subject no., section, subject, code.
	// $custom: a code typed with "Custom document code" (Document Change Requests), used as it
	// is for any type; null = this type's own rule. Public: MyDcrModel checks requests with it.
	public function head_fields(string $type, int $recid, ?string $custom = null): array {
		$form = self::form($type);
		$h = [
			'office' => mb_substr(trim((string) $this->request->getPost('office')), 0, 50),
			'unit' => $form['unit'] ? mb_strtoupper(mb_substr(trim((string) $this->request->getPost('unit')), 0, 30)) : '',
			'section_no' => mb_substr(trim((string) $this->request->getPost('section_no')), 0, 10),
			'subject_no' => mb_substr(trim((string) $this->request->getPost('subject_no')), 0, 10),
			'series_no' => $form['series'] ? mb_substr(trim((string) $this->request->getPost('series_no')), 0, 10) : '',
			'section' => mb_strtoupper(mb_substr(trim((string) $this->request->getPost('section')), 0, 150)),
			'subject' => mb_substr(trim((string) $this->request->getPost('subject')), 0, 250),
		];
		$labels = ['office' => $form['office'], 'unit' => 'Functional unit', 'section_no' => $form['section_no'], 'subject_no' => $form['subject_no'], 'section' => 'Section'];
		foreach ($form['need'] as $k) {
			if ($h[$k] === '') { self::say('error', $labels[$k] . ' is required!'); }
		}
		foreach (['section_no', 'subject_no', 'series_no'] as $k) {
			if ($h[$k] !== '' && !preg_match('/^[0-9A-Za-z.]+$/', $h[$k])) { self::say('error', ($labels[$k] ?? 'Series no.') . ' takes numbers (and letters) only.'); }
		}
		if ($h['unit'] !== '' && !preg_match('/^[0-9A-Z.&]+(-[0-9A-Z.&]+)*$/', $h['unit'])) { self::say('error', 'Functional unit takes its short code only, e.g. MS, ROM or OD-MISU.'); }
		if ($h['subject'] === '') { self::say('error', 'Subject / title is required!'); }
		$typed = $custom !== null || $form['pattern'] === 'free' ? preg_replace('/\s+/', ' ', mb_strtoupper(mb_substr(trim((string) ($custom ?? $this->request->getPost('doc_code'))), 0, 100))) : '';
		if ($custom !== null && $typed === '') { self::say('error', 'Type the custom document code, or untick Custom document code.'); }
		if ($typed !== '' && !preg_match('/^[0-9A-Z.:&\/ -]+$/', $typed)) { self::say('error', 'Document code takes letters, numbers, spaces and - . : / only.'); }
		$h['doc_code'] = $typed !== '' ? $typed : self::code($type, $h['office'], $h['section_no'], $h['subject_no'], $h['unit'], $h['series_no']);
		if ($this->db->query("SELECT 1 FROM tbl_qms_document WHERE `doc_type` = ? AND `doc_code` = ? AND `recid` <> ?", [self::TYPES[$type][0], $h['doc_code'], $recid])->getRowArray()) {
			self::say('error', "{$h['doc_code']} is already in the " . self::TYPES[$type][1] . '.');
		}
		return $h;
	}

	//SAVE - a new document (with its first revision and files), or a change to a document
	// and its current revision, with files added to that revision (multipart)
	public function doc_save(string $type) {
		$recid = (int) $this->request->getPost('recid');
		if (!self::can($type, $recid === 0 ? 'add' : 'update')) {
			self::say('error', 'You may not ' . ($recid === 0 ? 'add documents to' : 'change documents of') . ' the ' . self::TYPES[$type][1] . '.');
		}
		$before = $recid ? $this->doc($type, $recid) : null;
		if ($recid && $before === null) { self::say('error', 'Document not found.'); }
		$h = $this->head_fields($type, $recid);
		$f = $this->rev_fields($recid ? 'edit' : 'new');
		$files = $this->posted_files();
		if (!$recid && !$files) { self::say('error', 'Attach the document file (PDF, Word, ...).'); }
		$back = 'qmis/mymanual?meaction=MAIN&type=' . $type;

		$stored = $this->store($files);
		$this->db->transStart();
		if (!$recid) {
			$this->db->query("
				INSERT INTO tbl_qms_document (`doc_type`, `office`, `unit`, `section_no`, `subject_no`, `series_no`, `doc_code`, `section`, `subject`, `added_by`, `added_at`, `updated_at`)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
			", [self::TYPES[$type][0], $h['office'], $h['unit'], $h['section_no'], $h['subject_no'], $h['series_no'], $h['doc_code'], $h['section'], $h['subject'], $this->cuser]);
			$recid = (int) $this->db->insertID();
			$rev_id = $this->insert_rev($recid, $f, 'New');
			$this->db->query("UPDATE tbl_qms_document SET `current_rev_id` = ? WHERE `recid` = ?", [$rev_id, $recid]);
			$this->insert_files($recid, $rev_id, $stored);
			$this->db->transComplete();
			if ($this->db->transStatus() === false) { $this->unstore($stored); self::say('error', 'The document was not saved. Try again.'); }
			MyHistoryModel::log('qmsdoc', $recid, 'CREATED', $h['subject'] . ' · Revision ' . $f['revision_no'] . ', effective ' . date('M j, Y', strtotime($f['effectivity_date'])) . ' · ' . count($stored) . ' file' . (count($stored) === 1 ? '' : 's'), null, $h['doc_code']);
			self::say('success', "{$h['doc_code']} added!", $back . '&recid=' . $recid);
		}

		$rev_id = (int) $before['current_rev_id'];
		$beforeRev = MyHistoryModel::row('tbl_qms_document_rev', $rev_id);
		// the revision no. stays above the earlier revisions'
		$prevMax = (int) ($this->db->query("SELECT MAX(`revision_no`) m FROM tbl_qms_document_rev WHERE `document_id` = ? AND `recid` <> ?", [$recid, $rev_id])->getRowArray()['m'] ?? -1);
		if ($this->db->query("SELECT COUNT(*) c FROM tbl_qms_document_rev WHERE `document_id` = ?", [$recid])->getRowArray()['c'] > 1 && $f['revision_no'] <= $prevMax) {
			$this->unstore($stored);
			self::say('error', "The revision no. must be above the earlier revisions' ({$prevMax}).");
		}
		$this->db->query("
			UPDATE tbl_qms_document SET `office` = ?, `unit` = ?, `section_no` = ?, `subject_no` = ?, `series_no` = ?, `doc_code` = ?, `section` = ?, `subject` = ?, `updated_at` = NOW() WHERE `recid` = ?
		", [$h['office'], $h['unit'], $h['section_no'], $h['subject_no'], $h['series_no'], $h['doc_code'], $h['section'], $h['subject'], $recid]);
		$this->db->query("
			UPDATE tbl_qms_document_rev SET `revision_no` = ?, `effectivity_date` = ?, `reason` = ?, `details` = ?, `page_count` = ?, `remarks` = ?,
				`prepared_by` = ?, `prepared_division` = ?, `prepared_designation` = ?, `prepared_at` = ?, `approved_by` = ?, `approved_division` = ?, `approved_designation` = ?, `approved_at` = ?
			WHERE `recid` = ?
		", [$f['revision_no'], $f['effectivity_date'], $f['reason'], $f['details'], $f['page_count'], $f['remarks'],
			$f['prepared_by'], $f['prepared_division'], $f['prepared_designation'], $f['prepared_at'], $f['approved_by'], $f['approved_division'], $f['approved_designation'], $f['approved_at'], $rev_id]);
		$this->insert_files($recid, $rev_id, $stored);
		$this->db->transComplete();
		if ($this->db->transStatus() === false) { $this->unstore($stored); self::say('error', 'The changes were not saved. Try again.'); }
		$changes = array_merge(MyHistoryModel::diff($before, MyHistoryModel::row('tbl_qms_document', $recid)) ?? [], MyHistoryModel::diff($beforeRev, MyHistoryModel::row('tbl_qms_document_rev', $rev_id)) ?? []);
		$changes = array_values(array_filter($changes, fn ($c) => !in_array($c['field'] ?? '', ['current_rev_id'], true)));
		if ($changes || $stored) {
			MyHistoryModel::log('qmsdoc', $recid, 'UPDATED', $stored ? 'Added to revision ' . $f['revision_no'] . ': ' . implode(', ', array_column($stored, 'orig_name')) : '', $changes ?: null, $h['doc_code']);
		}
		self::say('success', "{$h['doc_code']} updated!", $back . '&recid=' . $recid);
	}

	//REVISE - a new revision of a document (its own files); it becomes the current one and
	// the earlier revision stays with its files (multipart)
	public function doc_revise(string $type) {
		$recid = (int) $this->request->getPost('recid');
		if (!self::can($type, 'update')) { self::say('error', 'You may not revise documents of the ' . self::TYPES[$type][1] . '.'); }
		$doc = $this->doc($type, $recid);
		if ($doc === null) { self::say('error', 'Document not found.'); }
		$f = $this->rev_fields('revise');
		$cur = $this->db->query("SELECT * FROM tbl_qms_document_rev WHERE `recid` = ?", [(int) $doc['current_rev_id']])->getRowArray();
		$max = (int) ($this->db->query("SELECT MAX(`revision_no`) m FROM tbl_qms_document_rev WHERE `document_id` = ?", [$recid])->getRowArray()['m'] ?? 0);
		if ($f['revision_no'] <= $max) { self::say('error', "The new revision no. must be above {$max}."); }
		if ($cur && $cur['effectivity_date'] && $f['effectivity_date'] < $cur['effectivity_date']) {
			self::say('error', 'A new revision cannot take effect before the current one (' . date('M j, Y', strtotime($cur['effectivity_date'])) . ').');
		}
		$files = $this->posted_files();
		if (!$files) { self::say('error', 'Attach the revised document file.'); }

		$stored = $this->store($files);
		$this->db->transStart();
		$this->db->query("UPDATE tbl_qms_document_rev SET `is_current` = 0 WHERE `document_id` = ?", [$recid]);
		$rev_id = $this->insert_rev($recid, $f, 'Revision');
		$this->db->query("UPDATE tbl_qms_document SET `current_rev_id` = ?, `updated_at` = NOW() WHERE `recid` = ?", [$rev_id, $recid]);
		$this->insert_files($recid, $rev_id, $stored);
		$this->db->transComplete();
		if ($this->db->transStatus() === false) { $this->unstore($stored); self::say('error', 'The revision was not saved. Try again.'); }
		MyHistoryModel::log('qmsdoc', $recid, 'REVISED', 'Revision ' . ($cur ? $cur['revision_no'] : '?') . ' → ' . $f['revision_no'] . ', effective ' . date('M j, Y', strtotime($f['effectivity_date'])) . '. ' . $f['reason'], null, $doc['doc_code']);
		self::say('success', "{$doc['doc_code']} is now at revision {$f['revision_no']}. The earlier revision is kept.", 'qmis/mymanual?meaction=MAIN&type=' . $type . '&recid=' . $recid);
	}

	//FILE - one file to open (anyone signed in; it counts as seeing the document), or null
	public function file(string $type, $id): ?array {
		$f = $this->db->query("
			SELECT f.* FROM tbl_qms_document_file f JOIN tbl_qms_document d ON d.`recid` = f.`document_id`
			WHERE f.`recid` = ? AND d.`doc_type` = ?
		", [(int) $id, self::TYPES[$type][0]])->getRowArray();
		if (empty($f)) {
			return null;
		}
		$path = model('App\Models\MyUploadsModel')->upload_path('qmis', $f['file_name']);
		if ($path === null) {
			return null;
		}
		$this->seen((int) $f['document_id']);
		return $f + ['path' => $path];
	}

	//FILE - REMOVE one file of the current revision (a wrong upload); a revision keeps at
	// least one file, and earlier revisions are never changed (JSON answer)
	public function file_remove(string $type): array {
		if (!self::can($type, 'update')) {
			return ['code' => 403, 'body' => ['error' => 'You may not change documents of the ' . self::TYPES[$type][1] . '.']];
		}
		$f = $this->db->query("
			SELECT f.*, d.`doc_code`, d.`current_rev_id` FROM tbl_qms_document_file f JOIN tbl_qms_document d ON d.`recid` = f.`document_id`
			WHERE f.`recid` = ? AND d.`doc_type` = ?
		", [(int) $this->request->getPost('id'), self::TYPES[$type][0]])->getRowArray();
		if (empty($f)) {
			return ['code' => 404, 'body' => ['error' => 'File not found.']];
		}
		if ((int) $f['rev_id'] !== (int) $f['current_rev_id']) {
			return ['code' => 422, 'body' => ['error' => 'Files of earlier revisions are kept as they were.']];
		}
		if ((int) $this->db->query("SELECT COUNT(*) c FROM tbl_qms_document_file WHERE `rev_id` = ?", [$f['rev_id']])->getRowArray()['c'] <= 1) {
			return ['code' => 422, 'body' => ['error' => 'A revision keeps at least one file. Add the right file first, then remove this one.']];
		}
		$this->db->query("DELETE FROM tbl_qms_document_file WHERE `recid` = ?", [$f['recid']]);
		$path = model('App\Models\MyUploadsModel')->upload_path('qmis', $f['file_name']);
		if ($path !== null) { @unlink($path); }
		$this->db->query("UPDATE tbl_qms_document SET `updated_at` = NOW() WHERE `recid` = ?", [$f['document_id']]);
		MyHistoryModel::log('qmsdoc', (int) $f['document_id'], 'DOCUMENT_REMOVED', $f['orig_name'], null, $f['doc_code']);
		return ['code' => 200, 'body' => ['ok' => true, 'message' => $f['orig_name'] . ' removed.']];
	}

	//DELETE - a document with every revision and file (a wrong entry)
	public function doc_delete(string $type) {
		$recid = (int) $this->request->getPost('recid');
		if (!self::can($type, 'delete')) { self::say('error', 'You may not delete documents of the ' . self::TYPES[$type][1] . '.'); }
		$doc = $this->doc($type, $recid);
		if ($doc === null) { self::say('error', 'Document not found.'); }
		$uploads = model('App\Models\MyUploadsModel');
		$paths = array_filter(array_map(fn ($f) => $uploads->upload_path('qmis', $f['file_name']), $this->db->query("SELECT `file_name` FROM tbl_qms_document_file WHERE `document_id` = ?", [$recid])->getResultArray()));
		$this->db->transStart();
		foreach (['tbl_qms_document_file', 'tbl_qms_document_rev', 'tbl_qms_document_seen'] as $t) {
			$this->db->query("DELETE FROM {$t} WHERE `document_id` = ?", [$recid]);
		}
		$this->db->query("DELETE FROM tbl_qms_document WHERE `recid` = ?", [$recid]);
		$this->db->transComplete();
		if ($this->db->transStatus() === false) { self::say('error', 'The document was not deleted. Try again.'); }
		foreach ($paths as $p) { @unlink($p); }
		MyHistoryModel::log('qmsdoc', $recid, 'DELETED', $doc['subject'], null, $doc['doc_code']);
		self::say('warning', "{$doc['doc_code']} deleted.", 'qmis/mymanual?meaction=MAIN&type=' . $type);
	}
}
