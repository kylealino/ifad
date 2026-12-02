<?php
namespace App\Models\Vrp;
use CodeIgniter\Model;
use App\Models\MyHistoryModel;
use App\Models\Vrp\MyRequestModel as Vrp;

/**
 * VRP Scheduling & Assignment (family 49). An approved request is scheduled:
 *   vehicle request - a vehicle and a driver for a time window. A vehicle or a
 *                     driver can't be booked twice for overlapping times, and
 *                     only an available vehicle (not under maintenance or
 *                     retired) can be booked.
 *   job order       - the personnel who will do the work and when.
 * It can be rescheduled / reassigned until the trip or work starts.
 */
class MyScheduleModel extends Model
{
	protected $db;

	public function __construct(){
		parent::__construct();
		$this->session = session();
		$this->request = \Config\Services::request();
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

	// an approved request, or a scheduled one until its scheduled start (then it is closed instead)
	public static function can_schedule(array $r) {
		$status = Vrp::statusOf($r);
		$open = $status === 'approved' || ($status === 'scheduled' && strtotime((string) $r['schedule_start']) > time());
		return $open && fods_has_access(\Config\AccessCodes::VRPSCHEDULE_UPDATE);
	}

	// Vehicles and drivers to pick from
	public function lookups() {
		return [
			'vehicles' => $this->db->query("SELECT `recid`, `plate_no`, `vehicle_name`, `vehicle_type`, `seats`, `status` FROM tbl_vrp_vehicle WHERE `status` <> 'retired' ORDER BY `plate_no`")->getResultArray(),
			'drivers' => $this->db->query("SELECT `recid`, `full_name`, `contact_no`, `license_expiry` FROM tbl_vrp_driver WHERE `is_active` = 1 ORDER BY `full_name`")->getResultArray(),
		];
	}

	// Trips already booked and not finished: the conflict hints in the editor and the schedule board
	public function bookings() {
		return $this->db->query("
			SELECT r.`recid`, r.`request_no`, r.`request_type`, r.`vehicle_id`, r.`job_vehicle_id`, r.`driver_id`, r.`assigned_to`, r.`schedule_start`, r.`schedule_end`, r.`destination`, r.`location`, r.`job_category`, r.`is_started`,
				v.`plate_no`, d.`full_name` AS driver_name
			FROM tbl_vrp_request r
			LEFT JOIN tbl_vrp_vehicle v ON v.`recid` = IF(r.`request_type` = 'job', r.`job_vehicle_id`, r.`vehicle_id`)
			LEFT JOIN tbl_vrp_driver d ON d.`recid` = r.`driver_id`
			WHERE r.`is_scheduled` = 1 AND r.`is_completed` = 0 AND r.`is_cancelled` = 0
			ORDER BY r.`schedule_start`
		")->getResultArray();
	}

	// Another unfinished booking of this vehicle / driver that overlaps [start, end)
	// (a vehicle: its trips and the job orders filed on it; a driver: their trips)
	private function conflict($column, $id, $start, $end, $recid) {
		$where = $column === 'vehicle_id'
			? "(`vehicle_id` = ? OR (`request_type` = 'job' AND `job_vehicle_id` = ?))"
			: "`driver_id` = ?";
		$params = $column === 'vehicle_id' ? [$id, $id] : [$id];
		return $this->db->query("
			SELECT `request_no`, `request_type`, `schedule_start`, `schedule_end`
			FROM tbl_vrp_request
			WHERE {$where} AND `recid` <> ?
				AND `is_scheduled` = 1 AND `is_completed` = 0 AND `is_cancelled` = 0
				AND `schedule_start` < ? AND `schedule_end` > ?
			LIMIT 1
		", array_merge($params, [$recid, $end, $start]))->getRowArray();
	}

	//SCHEDULING - SAVE (schedule, or reschedule / reassign before it starts)
	public function schedule_save() {
		$recid = (int) $this->request->getPost('recid');
		$start = Vrp::dt($this->request->getPost('schedule_start'));
		$end = Vrp::dt($this->request->getPost('schedule_end'));
		$notes = trim((string) $this->request->getPost('schedule_notes'));

		fods_require_access(\Config\AccessCodes::VRPSCHEDULE_UPDATE, 'Updating');

		$hd = $this->db->query("SELECT * FROM tbl_vrp_request WHERE `recid` = ?", [$recid])->getRowArray();
		if (empty($hd) || !self::can_schedule($hd)) {
			Vrp::say('error', 'Only an approved request, or a scheduled one before its start, can be scheduled.');
		}
		if ($start === null || $end === null) {
			Vrp::say('error', 'Set when it starts and ends!');
		}
		if ($end <= $start) {
			Vrp::say('error', 'The schedule must end after it starts!');
		}

		$vehicle_id = 0;
		$driver_id = 0;
		$assigned_to = '';
		if ($hd['request_type'] === 'vehicle') {
			$vehicle_id = (int) $this->request->getPost('vehicle_id');
			$driver_id = (int) $this->request->getPost('driver_id');
			$vehicle = $this->db->query("SELECT `plate_no`, `status` FROM tbl_vrp_vehicle WHERE `recid` = ?", [$vehicle_id])->getRowArray();
			$driver = $this->db->query("SELECT `full_name`, `is_active`, `license_expiry` FROM tbl_vrp_driver WHERE `recid` = ?", [$driver_id])->getRowArray();
			if (empty($vehicle)) { Vrp::say('error', 'Pick a vehicle!'); }
			if (empty($driver) || $driver['is_active'] != 1) { Vrp::say('error', 'Pick an active driver!'); }
			// a license that lapses before the trip ends (the availability tiles show it as not usable)
			if (!empty($driver['license_expiry']) && substr((string) $driver['license_expiry'], 0, 10) < substr($end, 0, 10)) {
				Vrp::say('error', "The license of {$driver['full_name']} expires " . date('M j, Y', strtotime($driver['license_expiry'])) . ', before the trip ends.');
			}
			if ($vehicle['status'] !== 'available') {
				Vrp::say('error', "{$vehicle['plate_no']} is " . ($vehicle['status'] === 'maintenance' ? 'under maintenance' : 'retired') . ' and cannot be booked.');
			}
			if ($c = $this->conflict('vehicle_id', $vehicle_id, $start, $end, $recid)) {
				Vrp::say('error', "{$vehicle['plate_no']} is already " . ($c['request_type'] === 'job' ? 'in for a job order' : 'booked') . " for {$c['request_no']} (" . date('M j g:i A', strtotime($c['schedule_start'])) . ' - ' . date('M j g:i A', strtotime($c['schedule_end'])) . ').');
			}
			if ($c = $this->conflict('driver_id', $driver_id, $start, $end, $recid)) {
				Vrp::say('error', "{$driver['full_name']} is already driving for {$c['request_no']} (" . date('M j g:i A', strtotime($c['schedule_start'])) . ' - ' . date('M j g:i A', strtotime($c['schedule_end'])) . ').');
			}
			$assigned_to = $driver['full_name'];
		} else {
			$assigned_to = trim((string) $this->request->getPost('assigned_to'));
			if ($assigned_to === '') { Vrp::say('error', 'Name who will do the work!'); }
			if ((int) $hd['job_vehicle_id'] > 0 && ($c = $this->conflict('vehicle_id', (int) $hd['job_vehicle_id'], $start, $end, $recid))) {
				Vrp::say('error', 'That vehicle is booked for ' . $c['request_no'] . ' (' . date('M j g:i A', strtotime($c['schedule_start'])) . ' - ' . date('M j g:i A', strtotime($c['schedule_end'])) . '). Pick another time.');
			}
		}

		// Route for live tracking (vehicle requests): the places picked on the map, the road
		// route asked once from OSRM and kept with the request. No places = no route (the
		// trip is still scheduled); the router down = the places are kept, drawn straight.
		$route_points = null;
		$route_return = 1;
		$route = null;
		if ($hd['request_type'] === 'vehicle') {
			$posted = trim((string) $this->request->getPost('route_points'));
			$route_points = $posted === '' ? null : MyRouteModel::clean_points($posted);
			if ($posted !== '' && $posted !== '[]' && $route_points === null) {
				Vrp::say('error', 'The route has a place outside the Philippines or not on the map. Pick it again.');
			}
			$route_return = $this->request->getPost('route_return') == '0' ? 0 : 1;
			if ($route_points) {
				$route = model('App\Models\Vrp\MyRouteModel')->route(MyRouteModel::full_path($route_points, (bool) $route_return));
			}
		}

		$reschedule = Vrp::statusOf($hd) === 'scheduled';
		$before = MyHistoryModel::row('tbl_vrp_request', $recid);
		$query = $this->db->query("
			UPDATE tbl_vrp_request SET
				`is_scheduled` = 1,
				`vehicle_id` = ?,
				`driver_id` = ?,
				`assigned_to` = ?,
				`schedule_start` = ?,
				`schedule_end` = ?,
				`schedule_notes` = ?,
				`route_points` = ?,
				`route_return` = ?,
				`route_geometry` = ?,
				`route_legs` = ?,
				`route_km` = ?,
				`route_minutes` = ?,
				`scheduled_by` = ?,
				`scheduled_at` = NOW(),
				`updated_at` = NOW()
			WHERE `recid` = ?
		", [$vehicle_id, $driver_id, mb_substr($assigned_to, 0, 150), $start, $end, mb_substr($notes, 0, 250),
			$route_points ? json_encode($route_points, JSON_UNESCAPED_UNICODE) : null, $route_return,
			$route['geometry'] ?? null, $route ? json_encode($route['legs']) : null, $route['km'] ?? 0, $route['minutes'] ?? 0,
			$this->cuser, $recid]);

		if ($query) {
			$what = $hd['request_type'] === 'vehicle' ? 'Vehicle ' . ($vehicle['plate_no'] ?? '') . ', driver ' . $assigned_to : 'Assigned to ' . $assigned_to;
			if ($route_points) {
				$what .= ' · Route: ' . implode(' → ', array_map(fn ($p) => explode(',', $p['name'])[0], $route_points)) . ($route_return ? ' → back to the office' : '')
					. ($route ? ' (' . number_format($route['km'], 1) . ' km, about ' . intdiv($route['minutes'], 60) . ' h ' . ($route['minutes'] % 60) . ' min driving)' : ' (road route not available; drawn straight)');
			}
			$when = date('M j, Y g:i A', strtotime($start)) . ' - ' . date('M j, Y g:i A', strtotime($end));
			MyHistoryModel::log('vrp', $recid, $reschedule ? 'RESCHEDULED' : 'SCHEDULED', $what . ' · ' . $when . ($notes !== '' ? ' · ' . $notes : ''),
				$reschedule ? MyHistoryModel::diff($before, MyHistoryModel::row('tbl_vrp_request', $recid)) : null, $hd['request_no']);
			Vrp::say('success', $reschedule ? "Schedule of {$hd['request_no']} changed" : "{$hd['request_no']} scheduled", 'vrp/myrequest?meaction=MAIN&recid=' . $recid);
		}
		Vrp::say('error', 'The schedule could not be saved. Nothing was changed.');
	}
}
