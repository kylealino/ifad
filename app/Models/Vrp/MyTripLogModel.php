<?php
namespace App\Models\Vrp;
use CodeIgniter\Model;
use App\Models\MyHistoryModel;
use App\Models\Vrp\MyRequestModel as Vrp;

/**
 * VRP trip log: departures and arrivals recorded by hand (there is no GPS yet), as the
 * driver reports them, by VRP Service (50003) or VRP Scheduling (49003) staff.
 * A trip's checkpoints follow its route, in order:
 *   depart office -> arrive place 1 -> depart place 1 -> ... -> arrive last place
 *   (-> depart it -> arrive back at the office, for a round trip)
 * A trip without a route has one place: its destination as the requester typed it.
 * Each entry is the next checkpoint only; the last one can be undone. The first departure
 * starts the trip (is_started, actual_start: it is then on the road and can no longer be
 * rescheduled or cancelled); the last arrival fills actual_end for the Close panel.
 * Live tracking (vrp-track.js) follows the log once it has an entry.
 */
class MyTripLogModel extends Model
{
	protected $db;

	// how early before the scheduled start a departure can be recorded
	const EARLY_HOURS = 3;

	public function __construct(){
		parent::__construct();
		$this->session = session();
		$this->request = \Config\Services::request();
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

	// The trip's stops: the office, its places (or its destination), the office again
	public static function path(array $r): array {
		$office = preg_replace('/\s*\(.*\)$/', '', MyRouteModel::OFFICE['name']);   // "FNRI Office"
		$points = json_decode((string) ($r['route_points'] ?? ''), true);
		$names = [];
		if (is_array($points)) {
			foreach ($points as $p) {
				if (is_array($p)) { $names[] = trim(explode(',', (string) ($p['name'] ?? ''))[0]) ?: 'Pinned place'; }
			}
		}
		if (!$names) {
			$names[] = trim((string) ($r['destination'] ?? '')) ?: 'Destination';
		}
		return array_merge([$office], $names, ((string) ($r['route_return'] ?? '1')) !== '0' ? [$office] : []);
	}

	// [['checkpoint', 'event' depart|arrive, 'stop_no', 'place']] in order
	public static function checkpoints(array $r): array {
		$path = self::path($r);
		$out = [];
		for ($s = 0; $s < count($path) - 1; $s++) {
			$out[] = ['checkpoint' => count($out), 'event' => 'depart', 'stop_no' => $s, 'place' => $path[$s]];
			$out[] = ['checkpoint' => count($out), 'event' => 'arrive', 'stop_no' => $s + 1, 'place' => $path[$s + 1]];
		}
		return $out;
	}

	public function logs(int $recid): array {
		return $this->db->query("
			SELECT l.`checkpoint`, l.`event`, l.`stop_no`, l.`place_name`, l.`event_at`, l.`remarks`, l.`added_by`, l.`added_at`, COALESCE(u.`full_name`, l.`added_by`) AS added_by_name
			FROM tbl_vrp_trip_log l
			LEFT JOIN myua_user u ON u.`username` = l.`added_by`
			WHERE l.`request_id` = ? ORDER BY l.`checkpoint`
		", [$recid])->getResultArray();
	}

	// Logs of several trips at once (Live Tracking): [request_id => [...]]
	public function logs_for(array $ids): array {
		$ids = array_values(array_filter(array_map('intval', $ids)));
		if (!$ids) {
			return [];
		}
		$rows = $this->db->query("
			SELECT `request_id`, `checkpoint`, `event`, `stop_no`, `place_name`, `event_at`
			FROM tbl_vrp_trip_log WHERE `request_id` IN (" . implode(',', array_fill(0, count($ids), '?')) . ") ORDER BY `request_id`, `checkpoint`
		", $ids)->getResultArray();
		$out = [];
		foreach ($rows as $row) {
			$out[$row['request_id']][] = $row;
		}
		return $out;
	}

	public static function can_log(array $r): bool {
		if (($r['request_type'] ?? '') !== 'vehicle') {
			return false;
		}
		$status = Vrp::statusOf($r);
		$open = $status === 'in_progress' || ($status === 'scheduled' && strtotime((string) $r['schedule_start']) - self::EARLY_HOURS * 3600 <= time());
		return $open && (fods_has_access(\Config\AccessCodes::VRPSERVICE_UPDATE) || fods_has_access(\Config\AccessCodes::VRPSCHEDULE_UPDATE));
	}

	// What the record window shows: every checkpoint, with its entry once recorded
	public function for_window(array $r): array {
		$logs = [];
		foreach ($this->logs((int) $r['recid']) as $l) {
			$logs[(int) $l['checkpoint']] = $l;
		}
		return array_map(fn ($c) => $c + ['log' => $logs[$c['checkpoint']] ?? null], self::checkpoints($r));
	}

	private static function fail(string $msg, int $code = 422) {
		return ['code' => $code, 'body' => ['error' => $msg]];
	}

	//TRIP LOG - RECORD the next departure / arrival (JSON answer)
	public function record(): array {
		$recid = (int) $this->request->getPost('recid');
		$checkpoint = (int) $this->request->getPost('checkpoint');
		$at = Vrp::dt($this->request->getPost('event_at'));
		$remarks = mb_substr(trim((string) $this->request->getPost('remarks')), 0, 250);

		if (!fods_has_access(\Config\AccessCodes::VRPSERVICE_UPDATE) && !fods_has_access(\Config\AccessCodes::VRPSCHEDULE_UPDATE)) {
			return self::fail('You may not record trip times.', 403);
		}
		$hd = $this->db->query("SELECT * FROM tbl_vrp_request WHERE `recid` = ?", [$recid])->getRowArray();
		if (empty($hd) || !self::can_log($hd)) {
			return self::fail('Departures and arrivals can be recorded only on a scheduled trip, from ' . self::EARLY_HOURS . ' hours before it starts until it is closed.');
		}
		$points = self::checkpoints($hd);
		$done = $this->logs($recid);
		// only the next checkpoint (a second click, or another person recording it first, is refused)
		if ($checkpoint !== count($done) || !isset($points[$checkpoint])) {
			return self::fail(count($done) >= count($points) ? 'Every departure and arrival of this trip is already recorded.' : 'This was already recorded. The window shows the latest now.', 409);
		}
		if ($at === null) {
			return self::fail('Set the time.');
		}
		if (strtotime($at) > time() + 300) {
			return self::fail('The time cannot be in the future.');
		}
		if (strtotime($at) < strtotime((string) $hd['schedule_start']) - 86400) {
			return self::fail('The time is more than a day before the scheduled start. Check the date.');
		}
		$prev = end($done);
		if ($prev && $at < $prev['event_at']) {
			return self::fail('The time is earlier than the entry before it (' . date('M j, g:i A', strtotime($prev['event_at'])) . ').');
		}

		$c = $points[$checkpoint];
		$last = $checkpoint === count($points) - 1;
		$this->db->transStart();
		$this->db->query("
			INSERT INTO tbl_vrp_trip_log (`request_id`, `checkpoint`, `event`, `stop_no`, `place_name`, `event_at`, `remarks`, `added_by`, `added_at`)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
		", [$recid, $checkpoint, $c['event'], $c['stop_no'], mb_substr($c['place'], 0, 200), $at, $remarks, $this->cuser]);
		if ($checkpoint === 0) {
			// the trip has left: it is on the road now
			$this->db->query("UPDATE tbl_vrp_request SET `is_started` = 1, `actual_start` = ? WHERE `recid` = ?", [$at, $recid]);
		}
		if ($last) {
			$this->db->query("UPDATE tbl_vrp_request SET `actual_end` = ? WHERE `recid` = ?", [$at, $recid]);
		}
		$this->db->transComplete();
		if ($this->db->transStatus() === false) {
			return self::fail('The entry was not saved. Try again.', 500);
		}

		$what = ($c['event'] === 'depart' ? 'Left ' : 'Arrived at ') . $c['place'] . ' at ' . date('g:i A', strtotime($at)) . ($remarks !== '' ? '. ' . $remarks : '');
		MyHistoryModel::log('vrp', $recid, $c['event'] === 'depart' ? 'DEPARTED' : 'ARRIVED', $what, null, $hd['request_no']);
		return ['code' => 200, 'body' => ['ok' => true, 'message' => $what]];
	}

	//TRIP LOG - UNDO the latest entry (a wrong time or a click too many), while the trip is open
	public function undo(): array {
		$recid = (int) $this->request->getPost('recid');
		if (!fods_has_access(\Config\AccessCodes::VRPSERVICE_UPDATE) && !fods_has_access(\Config\AccessCodes::VRPSCHEDULE_UPDATE)) {
			return self::fail('You may not change trip times.', 403);
		}
		$hd = $this->db->query("SELECT * FROM tbl_vrp_request WHERE `recid` = ?", [$recid])->getRowArray();
		if (empty($hd) || !self::can_log($hd)) {
			return self::fail('The trip log can no longer be changed.');
		}
		$done = $this->logs($recid);
		$prev = end($done);
		if (!$prev) {
			return self::fail('There is nothing to undo.');
		}
		$checkpoint = (int) $prev['checkpoint'];
		$this->db->transStart();
		$this->db->query("DELETE FROM tbl_vrp_trip_log WHERE `request_id` = ? AND `checkpoint` = ?", [$recid, $checkpoint]);
		if ($checkpoint === 0) {
			// not left after all: scheduled again (can be rescheduled / cancelled until it starts)
			$this->db->query("UPDATE tbl_vrp_request SET `is_started` = 0, `actual_start` = NULL WHERE `recid` = ?", [$recid]);
		}
		if ($checkpoint === count(self::checkpoints($hd)) - 1) {
			$this->db->query("UPDATE tbl_vrp_request SET `actual_end` = NULL WHERE `recid` = ?", [$recid]);
		}
		$this->db->transComplete();
		if ($this->db->transStatus() === false) {
			return self::fail('Nothing was changed. Try again.', 500);
		}
		$what = 'Removed: ' . ($prev['event'] === 'depart' ? 'left ' : 'arrived at ') . $prev['place_name'] . ' at ' . date('g:i A', strtotime($prev['event_at']));
		MyHistoryModel::log('vrp', $recid, 'TRIPLOG_UNDONE', $what, null, $hd['request_no']);
		return ['code' => 200, 'body' => ['ok' => true, 'message' => $what]];
	}
}
