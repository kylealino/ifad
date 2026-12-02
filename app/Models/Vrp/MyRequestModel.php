<?php
namespace App\Models\Vrp;
use CodeIgniter\Model;
use App\Models\MyHistoryModel;

/**
 * VRP (Vehicle Request Portal and Job Order / Repair Request System, IFAD
 * Portal system 3): the request itself. Requests is the one page of the whole
 * flow (Vrp\MyRequest): the record window shows each step's action to whoever
 * may take it (MyApprovalModel, MyScheduleModel, MyServiceModel hold the rules).
 *   - statusOf(): where a request is (pending -> approved -> scheduled ->
 *     in_progress -> completed; or disapproved / cancelled)
 *   - the list and one-record loads (with the vehicle, driver and asset names)
 *   - what the requester does: submit, correct and resubmit, cancel, feedback
 *   - counts(): what waits for this user (the Requests badge and the bell)
 * Saves echo a toastr <script> and exit, like the FODS modules.
 */
class MyRequestModel extends Model
{
	protected $db;

	// Choices on the request form
	const JOB_CATEGORIES = ['Repair', 'Preventive Maintenance', 'Electrical', 'Plumbing', 'Carpentry', 'Air-conditioning', 'IT / Network', 'Vehicle Repair', 'Janitorial', 'Others'];
	const PRIORITIES = ['Low', 'Normal', 'High', 'Urgent'];
	const VEHICLE_TYPES = ['Any', 'Sedan', 'SUV', 'Van', 'Pickup', 'Bus / Coaster', 'Truck', 'Motorcycle'];

	// Feedback: the words for each star, and the reasons the requester can tick with
	// the rating (1-3 stars: what went wrong; 4-5: what went well), per request type
	const RATING_LABELS = [1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very good', 5 => 'Excellent'];
	// Grouped under headings for the rating panel; OTHER_TAG needs a comment.
	const OTHER_TAG = 'Other (please describe)';
	const FEEDBACK_TAGS = [
		'vehicle' => [
			'low' => [
				'Driver' => ['Driver was rude or disrespectful', 'Driver used foul or offensive language', 'Driver made inappropriate remarks or advances', 'Driver asked for money or tips', 'Driver smoked in or near the vehicle', 'Driver seemed sleepy or unfit to drive'],
				'Driving' => ['Reckless driving or overspeeding', 'Used the phone while driving', 'Ignored traffic rules or signals', 'Sudden braking or rough driving', 'Unnecessary stops or side trips', 'Did not know the route'],
				'Vehicle' => ['Vehicle was not clean', 'Air-conditioning not working', 'Vehicle broke down or had problems'],
				'Schedule' => ['Late pick-up', 'Late return'],
				'Other' => [self::OTHER_TAG],
			],
			'high' => [
				'Driver' => ['Courteous and respectful driver', 'Helpful with passengers and baggage'],
				'Driving' => ['Safe and smooth driving', 'Knew the route well'],
				'Vehicle' => ['Clean vehicle', 'Comfortable ride'],
				'Schedule' => ['On time'],
			],
		],
		'job' => [
			'low' => [
				'Personnel' => ['Personnel were rude or disrespectful', 'Personnel asked for money or tips'],
				'Work' => ['Work not finished', 'Problem came back', 'Poor quality of work', 'Area left messy'],
				'Schedule' => ['Slow response', 'Not told about delays'],
				'Other' => [self::OTHER_TAG],
			],
			'high' => [
				'Personnel' => ['Courteous personnel', 'Kept me informed'],
				'Work' => ['Problem fixed', 'Good quality of work', 'Area left clean'],
				'Schedule' => ['Quick response'],
			],
		],
	];

	// one list of the reasons offered for a request type and rating
	public static function feedback_options(string $type, int $rating): array {
		return array_merge(...array_values(self::FEEDBACK_TAGS[$type === 'job' ? 'job' : 'vehicle'][$rating <= 3 ? 'low' : 'high']));
	}

	// Every VRP staff page's View code: any one of them shows every request
	const STAFF_VIEW = [
		\Config\AccessCodes::VRPAPPROVAL_VIEW,
		\Config\AccessCodes::VRPSCHEDULE_VIEW,
		\Config\AccessCodes::VRPSERVICE_VIEW,
		\Config\AccessCodes::VRPVEHICLE_VIEW,
		\Config\AccessCodes::VRPDRIVER_VIEW,
		\Config\AccessCodes::VRPFACILITY_VIEW,
		\Config\AccessCodes::VRPMAINT_VIEW,
	];

	public function __construct(){
		parent::__construct();
		$this->session = session();
		$this->request = \Config\Services::request();
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

	// cancelled / completed / in_progress / scheduled / disapproved (returned) / approved (to schedule) / pending (for approval)
	public static function statusOf(array $r) {
		if (($r['is_cancelled'] ?? '0') == '1') { return 'cancelled'; }
		if (($r['is_completed'] ?? '0') == '1') { return 'completed'; }
		if (($r['is_started'] ?? '0') == '1') { return 'in_progress'; }
		if (($r['is_scheduled'] ?? '0') == '1') { return 'scheduled'; }
		if (($r['is_disapproved'] ?? '0') == '1') { return 'disapproved'; }
		if (($r['is_approved'] ?? '0') == '1') { return 'approved'; }
		return 'pending';
	}

	public static function is_staff() {
		return fods_has_any_access(self::STAFF_VIEW);
	}

	// The requester sees their own requests; VRP staff see all of them
	public static function can_view(array $r) {
		return (string) $r['requested_by'] === (string) session('__xsys_myuserzicas__') || self::is_staff();
	}

	private static function is_owner(array $r) {
		return (string) $r['requested_by'] === (string) session('__xsys_myuserzicas__');
	}

	// The requester corrects a request still waiting for approval, or one that came back
	public static function can_edit(array $r) {
		return self::is_owner($r) && in_array(self::statusOf($r), ['pending', 'disapproved'], true);
	}

	// ... and may cancel it until it starts (a scheduled one: until its scheduled start)
	public static function can_cancel(array $r) {
		$status = self::statusOf($r);
		if ($status === 'scheduled') {
			return self::is_owner($r) && strtotime((string) $r['schedule_start']) > time();
		}
		return self::is_owner($r) && in_array($status, ['pending', 'disapproved', 'approved'], true);
	}

	public static function can_feedback(array $r) {
		return self::is_owner($r) && self::statusOf($r) === 'completed' && (int) $r['rating'] === 0;
	}

	// Toast (and reload) for the AJAX saves: the JS puts this into .me-outp-msg
	public static function say($color, $message, $redirect = null) {
		$title = $color === 'error' ? 'Oops!' : 'Well Done!';
		// 'vrp/myrequest?meaction=MAIN' -> full URL (the pages sit under vrp/)
		if ($redirect !== null && !preg_match('#^https?://#', $redirect)) {
			$redirect = site_url($redirect);
		}
		echo "
		<script>
		toastr.{$color}(" . json_encode($message, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ", '{$title}', {
				progressBar: true,
				closeButton: true,
				timeOut:" . ($color === 'error' ? 3000 : 2000) . ",
			});
		" . ($redirect !== null ? "setTimeout(function() { window.location.href = " . json_encode($redirect) . "; }, 1000); // fods-flash.js carries the toast over" : "") . "
		</script>
		";
		exit;
	}

	// "2026-11-26T08:30" (datetime-local) -> "2026-11-26 08:30:00", or null
	public static function dt($value) {
		$value = trim((string) $value);
		if ($value === '') { return null; }
		$t = strtotime(str_replace('T', ' ', $value));
		return $t === false ? null : date('Y-m-d H:i:s', $t);
	}

	public static function d($value) {
		$value = trim((string) $value);
		if ($value === '') { return null; }
		$t = strtotime($value);
		return $t === false ? null : date('Y-m-d', $t);
	}

	//VRP - LIST (every page reads requests the same way). $where is a fixed SQL condition.
	public function list_rows($where = '1=1', array $params = []) {
		$rows = $this->db->query("
			SELECT
				r.`recid`,
				r.`request_no`,
				r.`request_type`,
				r.`requested_by`,
				r.`requester_name`,
				r.`division`,
				r.`section`,
				r.`purpose`,
				r.`destination`,
				r.`trip_from`,
				r.`trip_to`,
				r.`passenger_count`,
				r.`job_category`,
				r.`location`,
				r.`priority`,
				r.`preferred_date`,
				r.`is_pending`,
				r.`is_approved`,
				r.`is_disapproved`,
				r.`is_scheduled`,
				r.`is_started`,
				r.`is_completed`,
				r.`is_cancelled`,
				r.`approver_name`,
				r.`approved_at`,
				r.`remarks`,
				r.`vehicle_id`,
				r.`job_vehicle_id`,
				r.`driver_id`,
				r.`assigned_to`,
				r.`schedule_start`,
				r.`schedule_end`,
				r.`actual_start`,
				r.`actual_end`,
				r.`completed_at`,
				r.`service_cost`,
				r.`fuel_cost`,
				r.`odometer_start`,
				r.`odometer_end`,
				r.`rating`,
				r.`added_at`,
				v.`plate_no`,
				v.`vehicle_name`,
				d.`full_name` AS driver_name,
				a.`asset_name`,
				jv.`plate_no` AS job_plate_no
			FROM tbl_vrp_request r
			LEFT JOIN tbl_vrp_vehicle v ON v.`recid` = r.`vehicle_id`
			LEFT JOIN tbl_vrp_driver d ON d.`recid` = r.`driver_id`
			LEFT JOIN tbl_vrp_asset a ON a.`recid` = r.`asset_id`
			LEFT JOIN tbl_vrp_vehicle jv ON jv.`recid` = r.`job_vehicle_id`
			WHERE {$where}
			ORDER BY r.`recid` DESC
		", $params)->getResultArray();
		foreach ($rows as &$row) {
			$row['status'] = self::statusOf($row);
			$row['is_mine'] = (string) $row['requested_by'] === (string) $this->cuser;
			$row['subject'] = $row['request_type'] === 'vehicle' ? $row['destination'] : trim($row['job_category'] . ' · ' . $row['location'], ' ·');
		}
		unset($row);
		return $rows;
	}

	//VRP - ONE REQUEST (its window on every page), or null when it is not there / not theirs
	public function request_load($recid) {
		$r = $this->db->query("
			SELECT
				r.*,
				v.`plate_no`,
				v.`vehicle_name`,
				v.`vehicle_type`,
				v.`seats`,
				v.`odometer` AS vehicle_odometer,
				v.`km_per_liter`,
				d.`full_name` AS driver_name,
				d.`contact_no` AS driver_contact,
				a.`asset_code`,
				a.`asset_name`,
				a.`location` AS asset_location,
				jv.`plate_no` AS job_plate_no,
				jv.`vehicle_name` AS job_vehicle_name
			FROM tbl_vrp_request r
			LEFT JOIN tbl_vrp_vehicle v ON v.`recid` = r.`vehicle_id`
			LEFT JOIN tbl_vrp_driver d ON d.`recid` = r.`driver_id`
			LEFT JOIN tbl_vrp_asset a ON a.`recid` = r.`asset_id`
			LEFT JOIN tbl_vrp_vehicle jv ON jv.`recid` = r.`job_vehicle_id`
			WHERE r.`recid` = ?
		", [(int) $recid])->getRowArray();
		if (empty($r) || !self::can_view($r)) {
			return null;
		}
		$r['status'] = self::statusOf($r);
		$r['can_edit'] = self::can_edit($r);
		$r['can_cancel'] = self::can_cancel($r);
		$r['can_feedback'] = self::can_feedback($r);
		// the step's action in the record window, for whoever may take it
		$r['can_decide'] = MyApprovalModel::can_decide($r);
		$r['can_schedule'] = MyScheduleModel::can_schedule($r);
		$r['can_close'] = MyServiceModel::can_close($r);
		$r['is_mine'] = self::is_owner($r);
		// the status timeline, newest first (the same entries as the History window)
		$r['history'] = (new MyHistoryModel())->for_record('vrp', $r['recid']);
		// the route for its tracking map (the office is the origin)
		$r['office'] = MyRouteModel::OFFICE;
		// files kept with it (the fuel receipts of a closed trip)
		// departures and arrivals recorded by hand (no GPS yet), and who may record the next one
		if ($r['request_type'] === 'vehicle' && in_array($r['status'], ['scheduled', 'in_progress', 'completed'], true)) {
			$tl = model('App\Models\Vrp\MyTripLogModel');
			$r['trip_log'] = $tl->for_window($r);
			$r['trip_logs'] = array_values(array_filter(array_map(fn ($c) => $c['log'], $r['trip_log'])));
			$r['can_log'] = MyTripLogModel::can_log($r);
		}
		$r['receipts'] = $this->db->query("
			SELECT `recid`, `kind`, `orig_name`, `mime_type`, `file_size`, `is_image`, `added_at`
			FROM tbl_vrp_attachment WHERE `request_id` = ? ORDER BY `recid`
		", [(int) $r['recid']])->getResultArray();
		return $r;
	}

	// One file kept with a request, for someone who may see that request (or null)
	public function receipt_file($id) {
		$doc = $this->db->query("SELECT * FROM tbl_vrp_attachment WHERE `recid` = ?", [(int) $id])->getRowArray();
		if (empty($doc)) {
			return null;
		}
		$req = $this->db->query("SELECT `recid`, `requested_by` FROM tbl_vrp_request WHERE `recid` = ?", [(int) $doc['request_id']])->getRowArray();
		if (empty($req) || !self::can_view($req)) {
			return null;
		}
		$path = model('App\Models\MyUploadsModel')->upload_path('vrp', $doc['file_name']);
		return $path === null ? null : $doc + ['path' => $path];
	}

	//VRP - WHAT WAITS FOR THIS USER (the Requests badge and the bell)
	//  staff steps, only for those who take them: approval (waiting), schedule (approved),
	//  service (scheduled and its window has begun: to close from the trip ticket)
	//  their own requests: returned (to correct), rate (completed, not rated),
	//  upcoming (scheduled within the next 7 days; for the bell, not the badge)
	public function counts() {
		$row = $this->db->query("
			SELECT
				SUM(`is_cancelled` = 0 AND `is_approved` = 0 AND `is_disapproved` = 0) AS approval,
				SUM(`is_cancelled` = 0 AND `is_approved` = 1 AND `is_scheduled` = 0) AS schedule,
				SUM(`is_cancelled` = 0 AND `is_scheduled` = 1 AND `is_completed` = 0 AND `schedule_start` <= NOW()) AS service,
				SUM(`requested_by` = ? AND `is_cancelled` = 0 AND `is_disapproved` = 1) AS returned,
				SUM(`requested_by` = ? AND `is_completed` = 1 AND `rating` = 0) AS rate,
				SUM(`requested_by` = ? AND `is_cancelled` = 0 AND `is_scheduled` = 1 AND `is_completed` = 0 AND `schedule_start` BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)) AS upcoming
			FROM tbl_vrp_request
		", [$this->cuser, $this->cuser, $this->cuser])->getRowArray();
		$c = [
			'approval' => fods_has_access(\Config\AccessCodes::VRPAPPROVAL_APPROVE) ? (int) $row['approval'] : 0,
			'schedule' => fods_has_access(\Config\AccessCodes::VRPSCHEDULE_UPDATE) ? (int) $row['schedule'] : 0,
			'service' => fods_has_access(\Config\AccessCodes::VRPSERVICE_UPDATE) ? (int) $row['service'] : 0,
			'returned' => (int) $row['returned'],
			'rate' => (int) $row['rate'],
			'upcoming' => (int) $row['upcoming'],
		];
		$c['requests'] = $c['approval'] + $c['schedule'] + $c['service'] + $c['returned'] + $c['rate'];
		return $c;
	}

	// The Requests list: VRP staff see every request, everyone else their own
	public function request_list() {
		return self::is_staff() ? $this->list_rows() : $this->list_rows('r.`requested_by` = ?', [$this->cuser]);
	}

	//VRP - LIVE TRACKING: the vehicle trips around now, not closed or cancelled: leaving within
	// the next 18 hours, on the road, or back within the last 12 hours and still to close.
	// Where each one is gets worked out in the browser from its window and route (vrp-track.js).
	public function tracking_rows() {
		$rows = $this->db->query("
			SELECT
				r.`recid`, r.`request_no`, r.`requester_name`, r.`division`, r.`destination`, r.`purpose`, r.`passenger_count`,
				r.`schedule_start`, r.`schedule_end`, r.`schedule_notes`, r.`is_started`,
				r.`route_points`, r.`route_return`, r.`route_geometry`, r.`route_legs`, r.`route_km`, r.`route_minutes`,
				v.`plate_no`, v.`vehicle_name`, v.`vehicle_type`, v.`seats`,
				d.`full_name` AS driver_name, d.`contact_no` AS driver_contact
			FROM tbl_vrp_request r
			LEFT JOIN tbl_vrp_vehicle v ON v.`recid` = r.`vehicle_id`
			LEFT JOIN tbl_vrp_driver d ON d.`recid` = r.`driver_id`
			WHERE r.`request_type` = 'vehicle' AND r.`is_scheduled` = 1 AND r.`is_completed` = 0 AND r.`is_cancelled` = 0
				AND r.`schedule_start` <= DATE_ADD(NOW(), INTERVAL 18 HOUR)
				AND r.`schedule_end` >= DATE_SUB(NOW(), INTERVAL 12 HOUR)
			ORDER BY r.`schedule_start`
		")->getResultArray();
		// the departures / arrivals recorded so far: the tracking follows them (vrp-track.js)
		$logs = model('App\Models\Vrp\MyTripLogModel')->logs_for(array_column($rows, 'recid'));
		foreach ($rows as &$row) {
			$row['trip_logs'] = $logs[$row['recid']] ?? [];
		}
		return $rows;
	}

	//VRP - A VEHICLE'S OR A DRIVER'S TRIPS (the Trips tab on Library > Vehicles / Drivers):
	// every scheduled vehicle request on it that was not cancelled, newest first, with its
	// use (km, fuel) and where it stands: upcoming, ongoing, to close, completed
	public function trips_for(string $by, int $id) {
		$column = $by === 'driver' ? 'driver_id' : 'vehicle_id';
		$rows = $this->db->query("
			SELECT
				r.`recid`, r.`request_no`, r.`requester_name`, r.`division`, r.`destination`, r.`purpose`, r.`passenger_count`,
				r.`schedule_start`, r.`schedule_end`, r.`actual_start`, r.`actual_end`,
				r.`odometer_start`, r.`odometer_end`, r.`fuel_liters`, r.`fuel_cost`, r.`rating`, r.`feedback_tags`,
				r.`is_started`, r.`is_completed`,
				v.`plate_no`, v.`vehicle_name`, d.`full_name` AS driver_name
			FROM tbl_vrp_request r
			LEFT JOIN tbl_vrp_vehicle v ON v.`recid` = r.`vehicle_id`
			LEFT JOIN tbl_vrp_driver d ON d.`recid` = r.`driver_id`
			WHERE r.`request_type` = 'vehicle' AND r.`is_scheduled` = 1 AND r.`is_cancelled` = 0 AND r.`{$column}` = ?
			ORDER BY COALESCE(r.`actual_start`, r.`schedule_start`) DESC, r.`recid` DESC
			LIMIT 500
		", [$id])->getResultArray();
		$now = date('Y-m-d H:i:s');
		foreach ($rows as &$row) {
			if ($row['is_completed'] == 1) {
				$row['trip_status'] = 'completed';
			} elseif ($row['is_started'] == 1 || ($row['schedule_start'] <= $now && $row['schedule_end'] >= $now)) {
				$row['trip_status'] = 'ongoing';
			} elseif ($row['schedule_end'] < $now) {
				$row['trip_status'] = 'to_close';
			} else {
				$row['trip_status'] = 'upcoming';
			}
			$row['km'] = $row['is_completed'] == 1 ? max(0, (int) $row['odometer_end'] - (int) $row['odometer_start']) : 0;
		}
		unset($row);
		return $rows;
	}

	// Next request no. for the year: VR-2026-0001 (vehicle) / JO-2026-0001 (job order)
	private function next_no($type) {
		$prefix = ($type === 'vehicle' ? 'VR' : 'JO') . '-' . date('Y') . '-';
		$row = $this->db->query("
			SELECT MAX(CAST(SUBSTRING(`request_no`, ?) AS UNSIGNED)) AS n
			FROM tbl_vrp_request
			WHERE `request_no` LIKE ?
		", [strlen($prefix) + 1, $prefix . '%'])->getRowArray();
		return $prefix . str_pad((string) ((int) ($row['n'] ?? 0) + 1), 4, '0', STR_PAD_LEFT);
	}

	// Lookups for the request form: vehicles / assets a job order can be filed on
	public function form_lookups() {
		return [
			'assets' => $this->db->query("SELECT `recid`, `asset_code`, `asset_name`, `category`, `location` FROM tbl_vrp_asset WHERE `is_active` = 1 ORDER BY `asset_name`")->getResultArray(),
			'vehicles' => $this->db->query("SELECT `recid`, `plate_no`, `vehicle_name` FROM tbl_vrp_vehicle WHERE `status` <> 'retired' ORDER BY `plate_no`")->getResultArray(),
			'job_categories' => self::JOB_CATEGORIES,
			'priorities' => self::PRIORITIES,
			'vehicle_types' => self::VEHICLE_TYPES,
		];
	}

	//VRP - SUBMIT / CORRECT A REQUEST (the requester's own)
	public function request_save() {
		$recid = (int) $this->request->getPost('recid');
		$type = $this->request->getPost('request_type') === 'job' ? 'job' : 'vehicle';
		$purpose = trim((string) $this->request->getPost('purpose'));
		$contact_no = trim((string) $this->request->getPost('contact_no'));
		$user = fods_current_user();

		$f = [
			'destination' => '', 'trip_from' => null, 'trip_to' => null, 'passenger_count' => 0, 'passengers' => '', 'vehicle_type_pref' => '',
			'job_category' => '', 'location' => '', 'asset_id' => 0, 'job_vehicle_id' => 0, 'priority' => 'Normal', 'preferred_date' => null,
		];

		if ($purpose === '') {
			self::say('error', $type === 'vehicle' ? 'Purpose of the trip is required!' : 'Describe the work or the problem!');
		}

		if ($type === 'vehicle') {
			$f['destination'] = trim((string) $this->request->getPost('destination'));
			$f['trip_from'] = self::dt($this->request->getPost('trip_from'));
			$f['trip_to'] = self::dt($this->request->getPost('trip_to'));
			$f['passenger_count'] = max(0, (int) $this->request->getPost('passenger_count'));
			$f['passengers'] = trim((string) $this->request->getPost('passengers'));
			$f['vehicle_type_pref'] = in_array($this->request->getPost('vehicle_type_pref'), self::VEHICLE_TYPES, true) ? $this->request->getPost('vehicle_type_pref') : 'Any';
			if ($f['destination'] === '') { self::say('error', 'Destination is required!'); }
			if ($f['trip_from'] === null || $f['trip_to'] === null) { self::say('error', 'Set when the trip starts and ends!'); }
			if ($f['trip_to'] <= $f['trip_from']) { self::say('error', 'The trip must end after it starts!'); }
			if ($f['passenger_count'] < 1) { self::say('error', 'Number of passengers is required!'); }
		} else {
			$f['job_category'] = in_array($this->request->getPost('job_category'), self::JOB_CATEGORIES, true) ? $this->request->getPost('job_category') : '';
			$f['location'] = trim((string) $this->request->getPost('location'));
			$f['asset_id'] = (int) $this->request->getPost('asset_id');
			$f['job_vehicle_id'] = (int) $this->request->getPost('job_vehicle_id');
			$f['priority'] = in_array($this->request->getPost('priority'), self::PRIORITIES, true) ? $this->request->getPost('priority') : 'Normal';
			$f['preferred_date'] = self::d($this->request->getPost('preferred_date'));
			if ($f['job_category'] === '') { self::say('error', 'Pick the kind of work!'); }
			if ($f['location'] === '') { self::say('error', 'Location is required!'); }
		}

		$params = [
			$type, mb_substr($contact_no, 0, 50), $purpose,
			mb_substr($f['destination'], 0, 250), $f['trip_from'], $f['trip_to'], $f['passenger_count'], $f['passengers'], $f['vehicle_type_pref'],
			$f['job_category'], mb_substr($f['location'], 0, 250), $f['asset_id'], $f['job_vehicle_id'], $f['priority'], $f['preferred_date'],
		];

		if ($recid === 0) {
			$request_no = $this->next_no($type);
			$this->db->query("
				INSERT INTO tbl_vrp_request (
					`request_type`, `contact_no`, `purpose`,
					`destination`, `trip_from`, `trip_to`, `passenger_count`, `passengers`, `vehicle_type_pref`,
					`job_category`, `location`, `asset_id`, `job_vehicle_id`, `priority`, `preferred_date`,
					`request_no`, `requested_by`, `requester_name`, `division`, `section`, `added_by`
				) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
			", array_merge($params, [$request_no, $this->cuser, $user['full_name'], $user['division'], $user['section'], $this->cuser]));
			$newid = $this->db->insertID();
			MyHistoryModel::log('vrp', $newid, 'SUBMITTED', '', null, $request_no);
			self::say('success', "Request {$request_no} submitted!", 'vrp/myrequest?meaction=MAIN&recid=' . $newid);
		}

		$hd = $this->db->query("SELECT * FROM tbl_vrp_request WHERE `recid` = ?", [$recid])->getRowArray();
		if (empty($hd) || !self::can_edit($hd)) {
			self::say('error', 'This request can no longer be changed.');
		}
		$resubmit = self::statusOf($hd) === 'disapproved';
		$before = MyHistoryModel::row('tbl_vrp_request', $recid);
		// a returned request goes back for approval once corrected
		$this->db->query("
			UPDATE tbl_vrp_request SET
				`request_type` = ?, `contact_no` = ?, `purpose` = ?,
				`destination` = ?, `trip_from` = ?, `trip_to` = ?, `passenger_count` = ?, `passengers` = ?, `vehicle_type_pref` = ?,
				`job_category` = ?, `location` = ?, `asset_id` = ?, `job_vehicle_id` = ?, `priority` = ?, `preferred_date` = ?,
				`is_pending` = 1, `is_disapproved` = 0,
				`updated_at` = NOW()
			WHERE `recid` = ?
		", array_merge($params, [$recid]));
		MyHistoryModel::log('vrp', $recid, $resubmit ? 'RESUBMITTED' : 'UPDATED', $resubmit ? 'Corrected and resubmitted for approval' : '', MyHistoryModel::diff($before, MyHistoryModel::row('tbl_vrp_request', $recid)), $hd['request_no']);
		self::say('success', $resubmit ? 'Request corrected and sent back for approval!' : 'Request updated!', 'vrp/myrequest?meaction=MAIN&recid=' . $recid);
	}

	//VRP - CANCEL (the requester, until the trip / work has started)
	public function request_cancel() {
		$recid = (int) $this->request->getPost('recid');
		$reason = trim((string) $this->request->getPost('remarks'));
		$hd = $this->db->query("SELECT * FROM tbl_vrp_request WHERE `recid` = ?", [$recid])->getRowArray();
		if (empty($hd) || !self::can_cancel($hd)) {
			self::say('error', 'This request can no longer be cancelled.');
		}
		if ($reason === '') {
			self::say('error', 'Give a reason for cancelling.');
		}
		$this->db->query("
			UPDATE tbl_vrp_request SET `is_cancelled` = 1, `is_pending` = 0, `cancelled_at` = NOW(), `cancel_reason` = ?, `updated_at` = NOW()
			WHERE `recid` = ?
		", [mb_substr($reason, 0, 250), $recid]);
		MyHistoryModel::log('vrp', $recid, 'CANCELLED', $reason, null, $hd['request_no']);
		self::say('warning', "Request {$hd['request_no']} cancelled.", 'vrp/myrequest?meaction=MAIN&recid=' . $recid);
	}

	//VRP - FEEDBACK (the requester rates a completed request once)
	public function request_feedback() {
		$recid = (int) $this->request->getPost('recid');
		$rating = (int) $this->request->getPost('rating');
		$feedback = trim((string) $this->request->getPost('feedback'));
		$hd = $this->db->query("SELECT * FROM tbl_vrp_request WHERE `recid` = ?", [$recid])->getRowArray();
		if (empty($hd) || !self::can_feedback($hd)) {
			self::say('error', 'Feedback can only be given once, on a completed request of yours.');
		}
		if ($rating < 1 || $rating > 5) {
			self::say('error', 'Pick a rating from 1 to 5 stars.');
		}
		// only the reasons offered for this kind of request and this rating, each once, in their order
		$offered = self::feedback_options((string) $hd['request_type'], $rating);
		$picked = array_map('strval', (array) $this->request->getPost('tags'));
		$tags = array_values(array_filter($offered, fn ($t) => in_array($t, $picked, true)));
		// a low rating needs a reason: a ticked one or a comment
		if ($rating <= 2 && !$tags && $feedback === '') {
			self::say('error', 'Tell us what went wrong: tick a reason or add a comment.');
		}
		if (in_array(self::OTHER_TAG, $tags, true) && $feedback === '') {
			self::say('error', 'Describe the other issue in your comment.');
		}
		$this->db->query("
			UPDATE tbl_vrp_request SET `rating` = ?, `feedback_tags` = ?, `feedback` = ?, `feedback_at` = NOW(), `updated_at` = NOW() WHERE `recid` = ?
		", [$rating, mb_substr(implode('; ', $tags), 0, 500), mb_substr($feedback, 0, 2000), $recid]);
		MyHistoryModel::log('vrp', $recid, 'FEEDBACK', $rating . ' / 5 (' . self::RATING_LABELS[$rating] . ')' . ($tags ? ' · ' . implode('; ', $tags) : '') . ($feedback !== '' ? ' · ' . $feedback : ''), null, $hd['request_no']);
		self::say('success', 'Thank you for your feedback!', 'vrp/myrequest?meaction=MAIN&recid=' . $recid);
	}
}
