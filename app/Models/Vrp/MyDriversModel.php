<?php
namespace App\Models\Vrp;
use CodeIgniter\Model;
use App\Models\MyHistoryModel;
use App\Models\Vrp\MyRequestModel as Vrp;

/**
 * VRP Library - Drivers (family 52): who can be assigned to trips. Only active
 * drivers can be picked when scheduling. A driver who has trips can't be
 * deleted: switch them off instead.
 */
class MyDriversModel extends Model
{
	protected $db;

	public function __construct(){
		parent::__construct();
		$this->session = session();
		$this->request = \Config\Services::request();
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

	// Documents kept for audit: [label, required, has an expiry]. A driver is "complete" when
	// each required type has a file that has not expired.
	const DOC_TYPES = [
		'license'   => ['Driver\'s license', true, true],
		'clearance' => ['NBI or police clearance', true, true],
		'medical'   => ['Medical certificate (fit to drive)', true, true],
		'drug_test' => ['Drug test result', false, true],
		'training'  => ['Training or defensive driving certificate', false, false],
		'other'     => ['Other document', false, false],
	];
	const DOC_MAX_BYTES = 10485760;   // 10 MB, one file per document
	const DOC_WARN_DAYS = 60;         // "expiring" within this many days

	//DRIVERS - LIST (trips driven, the trip they are on, the next one, rating, documents)
	public function driver_list() {
		$rows = $this->db->query("
			SELECT d.*,
				COALESCE(t.trips, 0) AS trips,
				COALESCE(t.km, 0) AS km,
				o.on_trip,
				u.next_trip,
				COALESCE(f.rated, 0) AS rated,
				f.rating_avg,
				COALESCE(f.low, 0) AS rating_low
			FROM tbl_vrp_driver d
			LEFT JOIN (SELECT `driver_id`, COUNT(*) trips, SUM(GREATEST(`odometer_end` - `odometer_start`, 0)) km FROM tbl_vrp_request WHERE `is_completed` = 1 GROUP BY `driver_id`) t ON t.driver_id = d.recid
			LEFT JOIN (SELECT `driver_id`, MAX(`request_no`) on_trip FROM tbl_vrp_request WHERE `is_scheduled` = 1 AND `is_completed` = 0 AND `is_cancelled` = 0 AND (`is_started` = 1 OR NOW() BETWEEN `schedule_start` AND `schedule_end`) GROUP BY `driver_id`) o ON o.driver_id = d.recid
			LEFT JOIN (SELECT `driver_id`, MIN(`schedule_start`) next_trip FROM tbl_vrp_request WHERE `is_scheduled` = 1 AND `is_completed` = 0 AND `is_cancelled` = 0 AND `schedule_start` >= NOW() GROUP BY `driver_id`) u ON u.driver_id = d.recid
			LEFT JOIN (SELECT `driver_id`, COUNT(*) rated, ROUND(AVG(`rating`), 2) rating_avg, SUM(`rating` <= 2) low FROM tbl_vrp_request WHERE `request_type` = 'vehicle' AND `rating` > 0 GROUP BY `driver_id`) f ON f.driver_id = d.recid
			ORDER BY d.`full_name`
		")->getResultArray();
		$docs = [];
		foreach ($this->db->query("SELECT `driver_id`, `doc_type`, `expires_on` FROM tbl_vrp_driver_doc")->getResultArray() as $doc) {
			$docs[$doc['driver_id']][] = $doc;
		}
		foreach ($rows as &$row) {
			$row['docs'] = self::compliance($docs[$row['recid']] ?? []);
		}
		return $rows;
	}

	// Where a driver's documents stand for audit, from their documents (doc_type, expires_on):
	// 'status' complete | expiring | expired | missing (the worst of the required types), and
	// per required type: ok | expiring | expired | missing; 'count' = files kept
	public static function compliance(array $docs): array {
		$today = date('Y-m-d');
		$soon = date('Y-m-d', strtotime('+' . self::DOC_WARN_DAYS . ' days'));
		$types = [];
		$rank = ['ok' => 0, 'expiring' => 1, 'expired' => 2, 'missing' => 3];
		$worst = 'ok';
		foreach (self::DOC_TYPES as $key => [$label, $required, $expires]) {
			if (!$required) { continue; }
			// the best file of that type: no expiry, or the latest expiry
			$best = null;
			foreach ($docs as $d) {
				if ($d['doc_type'] !== $key) { continue; }
				$e = (string) ($d['expires_on'] ?? '');
				if ($best === null || $e === '' || ($best !== '' && $e > $best)) { $best = $e; }
			}
			$state = $best === null ? 'missing' : ($best === '' || !$expires ? 'ok' : ($best < $today ? 'expired' : ($best <= $soon ? 'expiring' : 'ok')));
			$types[$key] = ['label' => $label, 'state' => $state, 'expires_on' => $best ?: null];
			if ($rank[$state] > $rank[$worst]) { $worst = $state; }
		}
		return ['status' => $worst === 'ok' ? 'complete' : $worst, 'types' => $types, 'count' => count($docs)];
	}

	//DOCUMENTS - a driver's files, newest first per type
	public function docs_for(int $driver_id): array {
		$rows = $this->db->query("
			SELECT `recid`, `doc_type`, `doc_no`, `issued_on`, `expires_on`, `remarks`, `orig_name`, `mime_type`, `file_size`, `is_image`, `added_by`, `added_at`
			FROM tbl_vrp_driver_doc WHERE `driver_id` = ? ORDER BY `added_at` DESC, `recid` DESC
		", [$driver_id])->getResultArray();
		return ['docs' => $rows, 'compliance' => self::compliance($rows), 'types' => self::DOC_TYPES];
	}

	private static function fail(string $msg, int $code = 422): array {
		return ['code' => $code, 'body' => ['error' => $msg]];
	}

	//DOCUMENTS - UPLOAD one (multipart: driver_id, doc_type, doc_no, issued_on, expires_on,
	// remarks, attachments[] = the file). A license with its number / expiry also updates the
	// driver's license fields. Takes effect at once (JSON answer).
	public function doc_upload(): array {
		if (!fods_has_access(\Config\AccessCodes::VRPDRIVER_UPDATE)) {
			return self::fail('You may not add driver documents.', 403);
		}
		$driver_id = (int) $this->request->getPost('driver_id');
		$driver = $this->db->query("SELECT * FROM tbl_vrp_driver WHERE `recid` = ?", [$driver_id])->getRowArray();
		if (empty($driver)) {
			return self::fail('Save the driver first.');
		}
		$type = (string) $this->request->getPost('doc_type');
		if (!isset(self::DOC_TYPES[$type])) {
			return self::fail('Pick the kind of document.');
		}
		$doc_no = mb_substr(trim((string) $this->request->getPost('doc_no')), 0, 80);
		$issued = Vrp::d($this->request->getPost('issued_on'));
		$expires = self::DOC_TYPES[$type][2] ? Vrp::d($this->request->getPost('expires_on')) : null;
		$remarks = mb_substr(trim((string) $this->request->getPost('remarks')), 0, 250);
		if (self::DOC_TYPES[$type][2] && $expires === null) {
			return self::fail('Set when the ' . mb_strtolower(self::DOC_TYPES[$type][0]) . ' expires.');
		}
		if ($issued !== null && $expires !== null && $expires < $issued) {
			return self::fail('It cannot expire before it was issued.');
		}
		[$files, $error] = model('App\Models\MyUploadsModel')->upload_files(false, self::DOC_MAX_BYTES, 0, 1);
		if ($error !== '') {
			return self::fail($error);
		}
		if (!$files) {
			return self::fail('Attach the scanned document or a photo of it.');
		}
		if (!$files[0]['is_image'] && $files[0]['ext'] !== 'pdf') {
			return self::fail('Attach a photo (JPG, PNG) or a PDF.');
		}
		$row = model('App\Models\MyUploadsModel')->upload_store('vrp', $files[0]);
		$ok = $this->db->query("
			INSERT INTO tbl_vrp_driver_doc (`driver_id`, `doc_type`, `doc_no`, `issued_on`, `expires_on`, `remarks`, `file_name`, `orig_name`, `mime_type`, `file_size`, `is_image`, `added_by`, `added_at`)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
		", [$driver_id, $type, $doc_no, $issued, $expires, $remarks, $row['file_name'], $row['orig_name'], $row['mime_type'], $row['file_size'], $row['is_image'], $this->cuser]);
		if (!$ok) {
			@unlink(WRITEPATH . 'uploads/vrp/' . $row['file_name']);
			return self::fail('The document was not saved. Try again.', 500);
		}
		$label = self::DOC_TYPES[$type][0];
		MyHistoryModel::log('vrpdriver', $driver_id, 'DOCUMENT_ADDED', $label . ($doc_no !== '' ? ' no. ' . $doc_no : '') . ($expires ? ', expires ' . date('M j, Y', strtotime($expires)) : '') . ' (' . $row['orig_name'] . ')', null, $driver['full_name']);

		// the license on file keeps the driver's license no. / expiry up to date (used when scheduling)
		if ($type === 'license' && ($doc_no !== '' || $expires !== null) && (($expires ?? '') >= (string) $driver['license_expiry'])) {
			$before = MyHistoryModel::row('tbl_vrp_driver', $driver_id);
			$this->db->query("UPDATE tbl_vrp_driver SET `license_no` = IF(? = '', `license_no`, ?), `license_expiry` = COALESCE(?, `license_expiry`) WHERE `recid` = ?", [$doc_no, $doc_no, $expires, $driver_id]);
			$changes = MyHistoryModel::diff($before, MyHistoryModel::row('tbl_vrp_driver', $driver_id));
			if ($changes) {
				MyHistoryModel::log('vrpdriver', $driver_id, 'UPDATED', 'From the license uploaded', $changes, $driver['full_name']);
			}
		}
		return ['code' => 200, 'body' => ['ok' => true, 'message' => $label . ' added.'] + $this->docs_for($driver_id) + ['driver' => $this->db->query("SELECT `license_no`, `license_expiry` FROM tbl_vrp_driver WHERE `recid` = ?", [$driver_id])->getRowArray()]];
	}

	//DOCUMENTS - REMOVE one (the file goes too)
	public function doc_remove(): array {
		if (!fods_has_access(\Config\AccessCodes::VRPDRIVER_UPDATE)) {
			return self::fail('You may not remove driver documents.', 403);
		}
		$doc = $this->db->query("SELECT d.*, r.`full_name` FROM tbl_vrp_driver_doc d LEFT JOIN tbl_vrp_driver r ON r.`recid` = d.`driver_id` WHERE d.`recid` = ?", [(int) $this->request->getPost('id')])->getRowArray();
		if (empty($doc)) {
			return self::fail('Document not found.', 404);
		}
		$this->db->query("DELETE FROM tbl_vrp_driver_doc WHERE `recid` = ?", [$doc['recid']]);
		$path = model('App\Models\MyUploadsModel')->upload_path('vrp', $doc['file_name']);
		if ($path !== null) { @unlink($path); }
		$label = self::DOC_TYPES[$doc['doc_type']][0] ?? 'Document';
		MyHistoryModel::log('vrpdriver', (int) $doc['driver_id'], 'DOCUMENT_REMOVED', $label . ($doc['doc_no'] !== '' ? ' no. ' . $doc['doc_no'] : '') . ' (' . $doc['orig_name'] . ')', null, $doc['full_name']);
		return ['code' => 200, 'body' => ['ok' => true, 'message' => $label . ' removed.'] + $this->docs_for((int) $doc['driver_id'])];
	}

	//DOCUMENTS - one file to view (Drivers View code is checked by the controller), or null
	public function doc_file($id): ?array {
		$doc = $this->db->query("SELECT * FROM tbl_vrp_driver_doc WHERE `recid` = ?", [(int) $id])->getRowArray();
		if (empty($doc)) {
			return null;
		}
		$path = model('App\Models\MyUploadsModel')->upload_path('vrp', $doc['file_name']);
		return $path === null ? null : $doc + ['path' => $path];
	}

	//RATING - how the requesters rated this driver's trips: average, how many, each star,
	// the issues they ticked (driver and driving ones apart), and the latest rated trips
	public function rating_for(int $driver_id): array {
		$rows = $this->db->query("
			SELECT `recid`, `request_no`, `destination`, `schedule_start`, `rating`, `feedback_tags`, `feedback`, `feedback_at`, `requester_name`
			FROM tbl_vrp_request
			WHERE `driver_id` = ? AND `request_type` = 'vehicle' AND `rating` > 0
			ORDER BY COALESCE(`feedback_at`, `schedule_start`) DESC
		", [$driver_id])->getResultArray();
		$groups = Vrp::FEEDBACK_TAGS['vehicle'];
		$groupOf = [];
		foreach (['low', 'high'] as $tone) {
			foreach ($groups[$tone] as $group => $tags) {
				foreach ($tags as $tag) { $groupOf[$tag] = [$group, $tone]; }
			}
		}
		$stars = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
		$tags = [];
		$sum = 0;
		foreach ($rows as $r) {
			$stars[(int) $r['rating']] = ($stars[(int) $r['rating']] ?? 0) + 1;
			$sum += (int) $r['rating'];
			foreach (array_filter(array_map('trim', explode(';', (string) $r['feedback_tags']))) as $tag) {
				[$group, $tone] = $groupOf[$tag] ?? ['Other', 'low'];
				$k = $tone . '|' . $tag;
				$tags[$k] = $tags[$k] ?? ['tag' => $tag, 'group' => $group, 'tone' => $tone, 'count' => 0];
				$tags[$k]['count']++;
			}
		}
		usort($tags, fn ($a, $b) => $b['count'] <=> $a['count']);
		return [
			'count' => count($rows),
			'avg' => $rows ? round($sum / count($rows), 2) : 0,
			'stars' => $stars,
			'issues' => array_values(array_filter($tags, fn ($t) => $t['tone'] === 'low')),
			'praise' => array_values(array_filter($tags, fn ($t) => $t['tone'] === 'high')),
			'recent' => array_slice($rows, 0, 30),
		];
	}

	//DRIVERS - SAVE (add or update)
	public function driver_save() {
		$recid = (int) $this->request->getPost('recid');
		fods_require_access($recid === 0 ? \Config\AccessCodes::VRPDRIVER_ADD : \Config\AccessCodes::VRPDRIVER_UPDATE, $recid === 0 ? 'Saving' : 'Updating');

		$full_name = trim((string) $this->request->getPost('full_name'));
		$contact_no = mb_substr(trim((string) $this->request->getPost('contact_no')), 0, 50);
		$license_no = mb_substr(trim((string) $this->request->getPost('license_no')), 0, 50);
		$license_expiry = Vrp::d($this->request->getPost('license_expiry'));
		$is_active = $this->request->getPost('is_active') == 1 ? 1 : 0;

		if ($full_name === '') { Vrp::say('error', 'Name is required!'); }
		if ($this->db->query("SELECT `recid` FROM tbl_vrp_driver WHERE `full_name` = ? AND `recid` <> ?", [$full_name, $recid])->getRowArray()) {
			Vrp::say('error', "{$full_name} is already in the list.");
		}
		// someone driving right now stays active until the trip is back
		if ($recid > 0 && !$is_active && $this->db->query("SELECT 1 FROM tbl_vrp_request WHERE `driver_id` = ? AND `is_scheduled` = 1 AND `is_completed` = 0 AND `is_cancelled` = 0 AND (`is_started` = 1 OR NOW() BETWEEN `schedule_start` AND `schedule_end`)", [$recid])->getRowArray()) {
			Vrp::say('error', 'This driver is on a trip now. Close the trip first.');
		}

		$values = [mb_substr($full_name, 0, 150), $contact_no, $license_no, $license_expiry, $is_active];
		if ($recid === 0) {
			$this->db->query("
				INSERT INTO tbl_vrp_driver (`full_name`, `contact_no`, `license_no`, `license_expiry`, `is_active`, `added_by`) VALUES (?, ?, ?, ?, ?, ?)
			", array_merge($values, [$this->cuser]));
			MyHistoryModel::log('vrpdriver', $this->db->insertID(), 'CREATED', '', null, $full_name);
			Vrp::say('success', "Driver {$full_name} added!", 'vrp/mydrivers?meaction=MAIN');
		}

		$before = MyHistoryModel::row('tbl_vrp_driver', $recid);
		if (empty($before)) { Vrp::say('error', 'Driver not found.'); }
		$this->db->query("
			UPDATE tbl_vrp_driver SET `full_name` = ?, `contact_no` = ?, `license_no` = ?, `license_expiry` = ?, `is_active` = ? WHERE `recid` = ?
		", array_merge($values, [$recid]));
		MyHistoryModel::log('vrpdriver', $recid, 'UPDATED', '', MyHistoryModel::diff($before, MyHistoryModel::row('tbl_vrp_driver', $recid)), $full_name);
		Vrp::say('success', "Driver {$full_name} updated!", 'vrp/mydrivers?meaction=MAIN');
	}

	//DRIVERS - DELETE (only one with no trips)
	public function driver_delete() {
		$recid = (int) $this->request->getPost('recid');
		fods_require_access(\Config\AccessCodes::VRPDRIVER_DELETE, 'Deleting');
		$before = MyHistoryModel::row('tbl_vrp_driver', $recid);
		if (empty($before)) { Vrp::say('error', 'Driver not found.'); }
		if ($this->db->query("SELECT 1 FROM tbl_vrp_request WHERE `driver_id` = ? LIMIT 1", [$recid])->getRowArray()) {
			Vrp::say('error', 'This driver has trips. Switch them off (inactive) instead.');
		}
		// their documents on file go with them (rows and files)
		$uploads = model('App\Models\MyUploadsModel');
		foreach ($this->db->query("SELECT `file_name` FROM tbl_vrp_driver_doc WHERE `driver_id` = ?", [$recid])->getResultArray() as $doc) {
			$path = $uploads->upload_path('vrp', $doc['file_name']);
			if ($path !== null) { @unlink($path); }
		}
		$this->db->query("DELETE FROM tbl_vrp_driver_doc WHERE `driver_id` = ?", [$recid]);
		$this->db->query("DELETE FROM tbl_vrp_driver WHERE `recid` = ?", [$recid]);
		MyHistoryModel::log('vrpdriver', $recid, 'DELETED', '', null, $before['full_name']);
		Vrp::say('warning', "Driver {$before['full_name']} deleted.", 'vrp/mydrivers?meaction=MAIN');
	}
}
