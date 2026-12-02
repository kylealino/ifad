<?php
namespace App\Models\Vrp;
use CodeIgniter\Model;
use App\Models\MyHistoryModel;
use App\Models\Vrp\MyRequestModel as Vrp;

/**
 * VRP Library - Vehicles (family 51): the fleet that trips are scheduled on.
 * Status: available (can be booked), maintenance (a job order on it is under
 * way, or set by hand), retired. A vehicle used by a trip, a job order or a
 * maintenance record can't be deleted: retire it instead.
 */
class MyVehiclesModel extends Model
{
	protected $db;

	const STATUS = ['available' => 'Available', 'maintenance' => 'Under maintenance', 'retired' => 'Retired'];
	const TYPES = ['Sedan', 'SUV', 'Van', 'Pickup', 'Bus / Coaster', 'Truck', 'Motorcycle'];
	const FUEL_TYPES = ['Diesel', 'Gasoline', 'Electric', 'Hybrid'];

	public function __construct(){
		parent::__construct();
		$this->session = session();
		$this->request = \Config\Services::request();
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

	//VEHICLES - LIST (with use, maintenance and what is due)
	public function vehicle_list() {
		$rows = $this->db->query("
			SELECT v.*,
				COALESCE(t.trips, 0) AS trips,
				COALESCE(t.km, 0) AS km,
				COALESCE(m.services, 0) AS services,
				COALESCE(m.cost, 0) AS maintenance_cost,
				m.last_service,
				n.next_due,
				o.on_trip,
				u.next_trip
			FROM tbl_vrp_vehicle v
			LEFT JOIN (SELECT `vehicle_id`, COUNT(*) trips, SUM(GREATEST(`odometer_end` - `odometer_start`, 0)) km FROM tbl_vrp_request WHERE `request_type` = 'vehicle' AND `is_completed` = 1 GROUP BY `vehicle_id`) t ON t.vehicle_id = v.recid
			LEFT JOIN (SELECT `vehicle_id`, COUNT(*) services, SUM(`cost`) cost, MAX(`service_date`) last_service FROM tbl_vrp_maintenance WHERE `vehicle_id` > 0 GROUP BY `vehicle_id`) m ON m.vehicle_id = v.recid
			LEFT JOIN (
				-- what the latest service says is due next
				SELECT a.`vehicle_id`, MIN(a.`next_due_date`) AS next_due
				FROM tbl_vrp_maintenance a
				JOIN (SELECT `vehicle_id`, MAX(`service_date`) d FROM tbl_vrp_maintenance WHERE `vehicle_id` > 0 GROUP BY `vehicle_id`) b ON b.vehicle_id = a.vehicle_id AND b.d = a.service_date
				WHERE a.`next_due_date` IS NOT NULL
				GROUP BY a.`vehicle_id`
			) n ON n.vehicle_id = v.recid
			LEFT JOIN (SELECT `vehicle_id`, MAX(`request_no`) on_trip FROM tbl_vrp_request WHERE `request_type` = 'vehicle' AND `is_scheduled` = 1 AND `is_completed` = 0 AND `is_cancelled` = 0 AND (`is_started` = 1 OR NOW() BETWEEN `schedule_start` AND `schedule_end`) GROUP BY `vehicle_id`) o ON o.vehicle_id = v.recid
			LEFT JOIN (SELECT `vehicle_id`, MIN(`schedule_start`) next_trip FROM tbl_vrp_request WHERE `request_type` = 'vehicle' AND `is_scheduled` = 1 AND `is_completed` = 0 AND `is_cancelled` = 0 AND `schedule_start` >= NOW() GROUP BY `vehicle_id`) u ON u.vehicle_id = v.recid
			ORDER BY v.`plate_no`
		")->getResultArray();
		// where each vehicle's papers stand, and this year's fuel + service + renewal fees
		$docs = [];
		foreach ($this->db->query("SELECT `vehicle_id`, `doc_type`, `expires_on` FROM tbl_vrp_vehicle_doc")->getResultArray() as $d) {
			$docs[$d['vehicle_id']][] = $d;
		}
		$cost = [];
		foreach ($this->db->query("
			SELECT `vehicle_id`, SUM(c) c FROM (
				SELECT `vehicle_id`, `fuel_cost` c FROM tbl_vrp_request WHERE `request_type` = 'vehicle' AND `is_completed` = 1 AND YEAR(COALESCE(`actual_end`, `schedule_end`)) = YEAR(CURDATE())
				UNION ALL SELECT `vehicle_id`, `cost` FROM tbl_vrp_maintenance WHERE `vehicle_id` > 0 AND YEAR(`service_date`) = YEAR(CURDATE())
				UNION ALL SELECT `vehicle_id`, `amount` FROM tbl_vrp_vehicle_doc WHERE YEAR(COALESCE(`issued_on`, `added_at`)) = YEAR(CURDATE())
			) x GROUP BY `vehicle_id`
		")->getResultArray() as $c) {
			$cost[$c['vehicle_id']] = (float) $c['c'];
		}
		foreach ($rows as &$row) {
			$row['docs'] = self::compliance($docs[$row['recid']] ?? []);
			$row['cost_year'] = $cost[$row['recid']] ?? 0;
		}
		return $rows;
	}

	// Papers and stickers kept per vehicle: [label, group (doc | sticker), required, has an expiry,
	// file required]. A vehicle's papers are "complete" when each required one is on file and not
	// expired. Stickers are recorded only where they apply (no file needed: a photo is optional).
	const DOC_TYPES = [
		'cr'            => ['Certificate of Registration (CR)', 'doc', true, false, true],
		'or'            => ['Official Receipt of registration (OR, LTO)', 'doc', true, true, true],
		'insurance'     => ['Insurance policy (CTPL / comprehensive)', 'doc', true, true, true],
		'emission'      => ['Emission test certificate', 'doc', false, true, true],
		'other_doc'     => ['Other document', 'doc', false, false, true],
		'rfid_easytrip' => ['Easytrip RFID sticker (NLEX, SCTEX, CAVITEX, C5 Link)', 'sticker', false, false, false],
		'rfid_autosweep'=> ['Autosweep RFID sticker (SLEX, Skyway, STAR, TPLEX, MCX)', 'sticker', false, false, false],
		'lto_sticker'   => ['LTO registration sticker', 'sticker', false, true, false],
		'gate_pass'     => ['Gate or parking pass sticker', 'sticker', false, true, false],
		'official_use'  => ['"For Official Use Only" marking', 'sticker', false, false, false],
		'other_sticker' => ['Other sticker or pass', 'sticker', false, false, false],
	];
	const DOC_MAX_BYTES = 10485760;   // 10 MB, one file each
	const DOC_WARN_DAYS = 60;         // "expiring" within this many days

	// Where a vehicle's papers stand (each required type: ok | expiring | expired | missing; the
	// worst as complete | expiring | expired | missing) and how many stickers / files it has
	public static function compliance(array $docs): array {
		$today = date('Y-m-d');
		$soon = date('Y-m-d', strtotime('+' . self::DOC_WARN_DAYS . ' days'));
		$rank = ['ok' => 0, 'expiring' => 1, 'expired' => 2, 'missing' => 3];
		$types = [];
		$worst = 'ok';
		foreach (self::DOC_TYPES as $key => [$label, $group, $required, $expires]) {
			if (!$required) { continue; }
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
		$stickers = count(array_filter($docs, fn ($d) => (self::DOC_TYPES[$d['doc_type']][1] ?? '') === 'sticker'));
		return ['status' => $worst === 'ok' ? 'complete' : $worst, 'types' => $types, 'count' => count($docs) - $stickers, 'stickers' => $stickers];
	}

	//DOCUMENTS - a vehicle's papers and stickers, newest first
	public function docs_for(int $vehicle_id): array {
		$rows = $this->db->query("
			SELECT `recid`, `doc_type`, `doc_no`, `issued_on`, `expires_on`, `amount`, `remarks`, `file_name` <> '' AS has_file, `orig_name`, `mime_type`, `file_size`, `is_image`, `added_by`, `added_at`
			FROM tbl_vrp_vehicle_doc WHERE `vehicle_id` = ? ORDER BY `added_at` DESC, `recid` DESC
		", [$vehicle_id])->getResultArray();
		return ['docs' => $rows, 'compliance' => self::compliance($rows), 'types' => self::DOC_TYPES];
	}

	private static function fail(string $msg, int $code = 422): array {
		return ['code' => $code, 'body' => ['error' => $msg]];
	}

	//DOCUMENTS - ADD a paper or a sticker (multipart: vehicle_id, doc_type, doc_no, issued_on,
	// expires_on, amount (fee paid), remarks, attachments[] = the file; optional for stickers).
	// At once, JSON (Vehicles Update).
	public function doc_upload(): array {
		if (!fods_has_access(\Config\AccessCodes::VRPVEHICLE_UPDATE)) {
			return self::fail('You may not add vehicle documents.', 403);
		}
		$vehicle_id = (int) $this->request->getPost('vehicle_id');
		$vehicle = $this->db->query("SELECT * FROM tbl_vrp_vehicle WHERE `recid` = ?", [$vehicle_id])->getRowArray();
		if (empty($vehicle)) {
			return self::fail('Save the vehicle first.');
		}
		$type = (string) $this->request->getPost('doc_type');
		if (!isset(self::DOC_TYPES[$type])) {
			return self::fail('Pick the document or sticker.');
		}
		[$label, $group, , $hasExpiry, $fileRequired] = self::DOC_TYPES[$type];
		$doc_no = mb_substr(trim((string) $this->request->getPost('doc_no')), 0, 80);
		$issued = Vrp::d($this->request->getPost('issued_on'));
		$expires = $hasExpiry ? Vrp::d($this->request->getPost('expires_on')) : null;
		$amount = round((float) str_replace(',', '', (string) $this->request->getPost('amount')), 2);
		$remarks = mb_substr(trim((string) $this->request->getPost('remarks')), 0, 250);
		if ($hasExpiry && $expires === null) {
			return self::fail('Set when the ' . ($group === 'sticker' ? 'sticker' : 'document') . ' expires.');
		}
		if ($issued !== null && $expires !== null && $expires < $issued) {
			return self::fail('It cannot expire before it was issued.');
		}
		if ($amount < 0) {
			return self::fail('The amount paid cannot be negative.');
		}
		if ($group === 'sticker' && $doc_no === '' && in_array($type, ['rfid_easytrip', 'rfid_autosweep'], true)) {
			return self::fail('Enter the RFID account or sticker no.');
		}
		[$files, $error] = model('App\Models\MyUploadsModel')->upload_files(false, self::DOC_MAX_BYTES, 0, 1);
		if ($error !== '') {
			return self::fail($error);
		}
		if (!$files && $fileRequired) {
			return self::fail('Attach the scanned document or a photo of it.');
		}
		if ($files && !$files[0]['is_image'] && $files[0]['ext'] !== 'pdf') {
			return self::fail('Attach a photo (JPG, PNG) or a PDF.');
		}
		$row = $files ? model('App\Models\MyUploadsModel')->upload_store('vrp', $files[0]) : ['file_name' => '', 'orig_name' => '', 'mime_type' => '', 'file_size' => 0, 'is_image' => 0];
		$ok = $this->db->query("
			INSERT INTO tbl_vrp_vehicle_doc (`vehicle_id`, `doc_type`, `doc_no`, `issued_on`, `expires_on`, `amount`, `remarks`, `file_name`, `orig_name`, `mime_type`, `file_size`, `is_image`, `added_by`, `added_at`)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
		", [$vehicle_id, $type, $doc_no, $issued, $expires, $amount, $remarks, $row['file_name'], $row['orig_name'], $row['mime_type'], $row['file_size'], $row['is_image'], $this->cuser]);
		if (!$ok) {
			if ($row['file_name'] !== '') { @unlink(WRITEPATH . 'uploads/vrp/' . $row['file_name']); }
			return self::fail('It was not saved. Try again.', 500);
		}
		MyHistoryModel::log('vrpvehicle', $vehicle_id, 'DOCUMENT_ADDED', $label . ($doc_no !== '' ? ' no. ' . $doc_no : '') . ($expires ? ', expires ' . date('M j, Y', strtotime($expires)) : '') . ($amount > 0 ? ', paid ' . number_format($amount, 2) : '') . ($row['orig_name'] !== '' ? ' (' . $row['orig_name'] . ')' : ''), null, $vehicle['plate_no']);
		return ['code' => 200, 'body' => ['ok' => true, 'message' => $label . ' added.'] + $this->docs_for($vehicle_id)];
	}

	//DOCUMENTS - REMOVE one (its file too)
	public function doc_remove(): array {
		if (!fods_has_access(\Config\AccessCodes::VRPVEHICLE_UPDATE)) {
			return self::fail('You may not remove vehicle documents.', 403);
		}
		$doc = $this->db->query("SELECT d.*, v.`plate_no` FROM tbl_vrp_vehicle_doc d LEFT JOIN tbl_vrp_vehicle v ON v.`recid` = d.`vehicle_id` WHERE d.`recid` = ?", [(int) $this->request->getPost('id')])->getRowArray();
		if (empty($doc)) {
			return self::fail('Not found.', 404);
		}
		$this->db->query("DELETE FROM tbl_vrp_vehicle_doc WHERE `recid` = ?", [$doc['recid']]);
		if ($doc['file_name'] !== '') {
			$path = model('App\Models\MyUploadsModel')->upload_path('vrp', $doc['file_name']);
			if ($path !== null) { @unlink($path); }
		}
		$label = self::DOC_TYPES[$doc['doc_type']][0] ?? 'Document';
		MyHistoryModel::log('vrpvehicle', (int) $doc['vehicle_id'], 'DOCUMENT_REMOVED', $label . ($doc['doc_no'] !== '' ? ' no. ' . $doc['doc_no'] : '') . ($doc['orig_name'] !== '' ? ' (' . $doc['orig_name'] . ')' : ''), null, $doc['plate_no']);
		return ['code' => 200, 'body' => ['ok' => true, 'message' => $label . ' removed.'] + $this->docs_for((int) $doc['vehicle_id'])];
	}

	//DOCUMENTS - one file (Vehicles View is checked by the controller), or null
	public function doc_file($id): ?array {
		$doc = $this->db->query("SELECT * FROM tbl_vrp_vehicle_doc WHERE `recid` = ? AND `file_name` <> ''", [(int) $id])->getRowArray();
		if (empty($doc)) {
			return null;
		}
		$path = model('App\Models\MyUploadsModel')->upload_path('vrp', $doc['file_name']);
		return $path === null ? null : $doc + ['path' => $path];
	}

	//COSTS - what the vehicle has cost, from what is already recorded (nothing typed twice):
	//   fuel     - the fuel cost of its closed trips (with their receipts), by the time in
	//   service  - its maintenance records (repairs, PMS, ...), by the service date
	//   renewals - the fees on its papers and stickers (registration, insurance, RFID load ...),
	//              by the date issued (else the date added)
	// For one year (0 = all years): totals, per month, per kind, cost per km, and every entry.
	public function costs_for(int $vehicle_id, int $year): array {
		$entries = [];
		foreach ($this->db->query("
			SELECT `recid`, `request_no`, `destination`, COALESCE(`actual_end`, `schedule_end`) AS d, `fuel_cost`, `fuel_liters`, GREATEST(`odometer_end` - `odometer_start`, 0) AS km
			FROM tbl_vrp_request WHERE `vehicle_id` = ? AND `request_type` = 'vehicle' AND `is_completed` = 1
		", [$vehicle_id])->getResultArray() as $t) {
			$entries[] = ['kind' => 'fuel', 'date' => substr((string) $t['d'], 0, 10), 'ref' => $t['request_no'], 'link' => 'vrp/myrequest?meaction=MAIN&recid=' . $t['recid'], 'what' => 'Fuel · ' . $t['destination'] . ' (' . (float) $t['fuel_liters'] . ' L)', 'amount' => (float) $t['fuel_cost'], 'km' => (int) $t['km'], 'liters' => (float) $t['fuel_liters']];
		}
		foreach ($this->db->query("
			SELECT `recid`, `service_date`, `service_type`, `description`, `cost`, `performed_by` FROM tbl_vrp_maintenance WHERE `vehicle_id` = ?
		", [$vehicle_id])->getResultArray() as $m) {
			$entries[] = ['kind' => 'service', 'date' => (string) $m['service_date'], 'ref' => $m['service_type'], 'link' => 'vrp/mymaintenance?meaction=MAIN&for=v' . $vehicle_id, 'what' => trim($m['service_type'] . ' · ' . mb_substr((string) $m['description'], 0, 80) . ($m['performed_by'] ? ' (' . $m['performed_by'] . ')' : '')), 'amount' => (float) $m['cost'], 'km' => 0, 'liters' => 0];
		}
		foreach ($this->db->query("
			SELECT `doc_type`, `doc_no`, COALESCE(`issued_on`, DATE(`added_at`)) AS d, `amount` FROM tbl_vrp_vehicle_doc WHERE `vehicle_id` = ? AND `amount` > 0
		", [$vehicle_id])->getResultArray() as $d) {
			$entries[] = ['kind' => 'renewal', 'date' => (string) $d['d'], 'ref' => $d['doc_no'], 'link' => '', 'what' => (self::DOC_TYPES[$d['doc_type']][0] ?? 'Document') . ($d['doc_no'] !== '' ? ' no. ' . $d['doc_no'] : ''), 'amount' => (float) $d['amount'], 'km' => 0, 'liters' => 0];
		}
		$years = array_values(array_unique(array_filter(array_map(fn ($e) => (int) substr($e['date'], 0, 4), $entries))));
		rsort($years);
		if ($year > 0) {
			$entries = array_values(array_filter($entries, fn ($e) => (int) substr($e['date'], 0, 4) === $year));
		}
		usort($entries, fn ($a, $b) => strcmp($b['date'], $a['date']));
		$sum = fn ($kind, $field = 'amount') => round(array_sum(array_map(fn ($e) => $kind === null || $e['kind'] === $kind ? $e[$field] : 0, $entries)), 2);
		$months = array_fill(1, 12, ['fuel' => 0, 'service' => 0, 'renewal' => 0]);
		foreach ($entries as $e) {
			if ($year > 0 && $e['date'] !== '') { $months[(int) substr($e['date'], 5, 2)][$e['kind']] += $e['amount']; }
		}
		$km = $sum('fuel', 'km');
		$total = $sum(null);
		return [
			'year' => $year, 'years' => $years,
			'totals' => ['fuel' => $sum('fuel'), 'service' => $sum('service'), 'renewal' => $sum('renewal'), 'all' => $total, 'km' => $km, 'liters' => $sum('fuel', 'liters'), 'per_km' => $km > 0 ? round($total / $km, 2) : null],
			'months' => $year > 0 ? array_values($months) : [],
			'entries' => array_slice($entries, 0, 200),
		];
	}

	//VEHICLES - SAVE (add or update)
	public function vehicle_save() {
		$recid = (int) $this->request->getPost('recid');
		fods_require_access($recid === 0 ? \Config\AccessCodes::VRPVEHICLE_ADD : \Config\AccessCodes::VRPVEHICLE_UPDATE, $recid === 0 ? 'Saving' : 'Updating');

		$plate_no = strtoupper(trim((string) $this->request->getPost('plate_no')));
		$vehicle_name = trim((string) $this->request->getPost('vehicle_name'));
		$vehicle_type = trim((string) $this->request->getPost('vehicle_type'));
		$seats = max(0, (int) $this->request->getPost('seats'));
		$fuel_type = trim((string) $this->request->getPost('fuel_type'));
		// fuel efficiency: a closed trip's fuel used = km travelled / this (0 = not set)
		$km_per_liter = round(min(99, max(0, (float) $this->request->getPost('km_per_liter'))), 2);
		$odometer = max(0, (int) $this->request->getPost('odometer'));
		$status = isset(self::STATUS[$this->request->getPost('status')]) ? $this->request->getPost('status') : 'available';
		$remarks = mb_substr(trim((string) $this->request->getPost('remarks')), 0, 250);

		if ($plate_no === '') { Vrp::say('error', 'Plate no. is required!'); }
		if ($vehicle_name === '') { Vrp::say('error', 'Make / model is required!'); }
		if ($vehicle_type === '') { Vrp::say('error', 'Type is required!'); }
		if ($this->db->query("SELECT `recid` FROM tbl_vrp_vehicle WHERE `plate_no` = ? AND `recid` <> ?", [$plate_no, $recid])->getRowArray()) {
			Vrp::say('error', "Plate no. {$plate_no} is already in the fleet.");
		}
		// a vehicle out on a trip stays available until it is back
		if ($recid > 0 && $status !== 'available' && $this->db->query("SELECT 1 FROM tbl_vrp_request WHERE `vehicle_id` = ? AND `is_scheduled` = 1 AND `is_completed` = 0 AND `is_cancelled` = 0 AND (`is_started` = 1 OR NOW() BETWEEN `schedule_start` AND `schedule_end`)", [$recid])->getRowArray()) {
			Vrp::say('error', 'This vehicle is on a trip now. Close the trip first.');
		}

		$values = [mb_substr($plate_no, 0, 20), mb_substr($vehicle_name, 0, 100), mb_substr($vehicle_type, 0, 50), $seats, mb_substr($fuel_type, 0, 20), $km_per_liter, $odometer, $status, $remarks];
		if ($recid === 0) {
			$this->db->query("
				INSERT INTO tbl_vrp_vehicle (`plate_no`, `vehicle_name`, `vehicle_type`, `seats`, `fuel_type`, `km_per_liter`, `odometer`, `status`, `remarks`, `added_by`)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
			", array_merge($values, [$this->cuser]));
			MyHistoryModel::log('vrpvehicle', $this->db->insertID(), 'CREATED', '', null, $plate_no);
			Vrp::say('success', "Vehicle {$plate_no} added!", 'vrp/myvehicles?meaction=MAIN');
		}

		$before = MyHistoryModel::row('tbl_vrp_vehicle', $recid);
		if (empty($before)) { Vrp::say('error', 'Vehicle not found.'); }
		$this->db->query("
			UPDATE tbl_vrp_vehicle SET `plate_no` = ?, `vehicle_name` = ?, `vehicle_type` = ?, `seats` = ?, `fuel_type` = ?, `km_per_liter` = ?, `odometer` = ?, `status` = ?, `remarks` = ?
			WHERE `recid` = ?
		", array_merge($values, [$recid]));
		MyHistoryModel::log('vrpvehicle', $recid, 'UPDATED', '', MyHistoryModel::diff($before, MyHistoryModel::row('tbl_vrp_vehicle', $recid)), $plate_no);
		Vrp::say('success', "Vehicle {$plate_no} updated!", 'vrp/myvehicles?meaction=MAIN');
	}

	//VEHICLES - DELETE (only one nothing uses)
	public function vehicle_delete() {
		$recid = (int) $this->request->getPost('recid');
		fods_require_access(\Config\AccessCodes::VRPVEHICLE_DELETE, 'Deleting');
		$before = MyHistoryModel::row('tbl_vrp_vehicle', $recid);
		if (empty($before)) { Vrp::say('error', 'Vehicle not found.'); }
		if ($this->db->query("SELECT 1 FROM tbl_vrp_request WHERE `vehicle_id` = ? OR `job_vehicle_id` = ? LIMIT 1", [$recid, $recid])->getRowArray()
			|| $this->db->query("SELECT 1 FROM tbl_vrp_maintenance WHERE `vehicle_id` = ? LIMIT 1", [$recid])->getRowArray()) {
			Vrp::say('error', 'This vehicle has trips, job orders or maintenance records. Set it to Retired instead.');
		}
		// its papers / stickers on file go with it (rows and files)
		$uploads = model('App\Models\MyUploadsModel');
		foreach ($this->db->query("SELECT `file_name` FROM tbl_vrp_vehicle_doc WHERE `vehicle_id` = ? AND `file_name` <> ''", [$recid])->getResultArray() as $doc) {
			$path = $uploads->upload_path('vrp', $doc['file_name']);
			if ($path !== null) { @unlink($path); }
		}
		$this->db->query("DELETE FROM tbl_vrp_vehicle_doc WHERE `vehicle_id` = ?", [$recid]);
		$this->db->query("DELETE FROM tbl_vrp_vehicle WHERE `recid` = ?", [$recid]);
		MyHistoryModel::log('vrpvehicle', $recid, 'DELETED', '', null, $before['plate_no']);
		Vrp::say('warning', "Vehicle {$before['plate_no']} deleted.", 'vrp/myvehicles?meaction=MAIN');
	}
}
