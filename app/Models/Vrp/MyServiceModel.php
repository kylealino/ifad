<?php
namespace App\Models\Vrp;
use CodeIgniter\Model;
use App\Models\MyHistoryModel;
use App\Models\Vrp\MyRequestModel as Vrp;

/**
 * VRP Service & Utilization (family 50): closing a scheduled request in one
 * step, from the trip ticket / job order the driver or technician filled in.
 *   Vehicle: time out and in, odometer out and in; the fuel used is worked out
 *            here (km travelled / the vehicle's km per liter), the fuel cost is
 *            typed in and needs its receipt (tbl_vrp_attachment); the vehicle's odometer
 *            moves up to the reading.
 *   Job order: started and finished, work done, materials, cost; a job on a
 *            vehicle or a facility / equipment adds its maintenance record.
 * A vehicle counts as on a trip during its scheduled window (no Start step;
 * requests started under the old two-step flow close the same way).
 * The requester can then rate it. One transaction.
 */
class MyServiceModel extends Model
{
	protected $db;

	public function __construct(){
		parent::__construct();
		$this->session = session();
		$this->request = \Config\Services::request();
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

	// once its scheduled start has come (before that, the schedule can still change)
	public static function can_close(array $r) {
		$status = Vrp::statusOf($r);
		$open = $status === 'in_progress' || ($status === 'scheduled' && strtotime((string) $r['schedule_start']) <= time());
		return $open && fods_has_access(\Config\AccessCodes::VRPSERVICE_UPDATE);
	}

	//SERVICE - CLOSE (trip back / work done), from the filled-in trip ticket or job order
	public function service_close() {
		$recid = (int) $this->request->getPost('recid');
		fods_require_access(\Config\AccessCodes::VRPSERVICE_UPDATE, 'Updating');

		$hd = $this->db->query("SELECT * FROM tbl_vrp_request WHERE `recid` = ?", [$recid])->getRowArray();
		if (empty($hd) || !self::can_close($hd)) {
			Vrp::say('error', 'Only a scheduled request whose scheduled time has come can be closed.');
		}
		$isVehicle = $hd['request_type'] === 'vehicle';
		$actual_start = Vrp::dt($this->request->getPost('actual_start'));
		$actual_end = Vrp::dt($this->request->getPost('actual_end'));
		if ($actual_start === null || $actual_end === null) {
			Vrp::say('error', $isVehicle ? 'Time out and time in are required!' : 'When the work started and finished is required!');
		}
		if ($actual_end <= $actual_start) {
			Vrp::say('error', $isVehicle ? 'Time in must be after time out.' : 'It must finish after it started.');
		}
		// a trip or job is closed after it is done: the finish can't be later than now (15 min allowed for clocks)
		if ($actual_end > date('Y-m-d H:i:s', time() + 900)) {
			$when = date('M j, g:i A', strtotime($actual_end));
			Vrp::say('error', ($isVehicle ? "Time in ({$when}) is later than now (" : "Finished ({$when}) is later than now (") . date('g:i A') . '). Enter the time it actually ' . ($isVehicle ? 'came back' : 'finished') . ', or close it after that time.');
		}
		$notes = mb_substr(trim((string) $this->request->getPost('service_notes')), 0, 250);

		$odometer_start = 0;
		$odometer_end = 0;
		$fuel_liters = 0;
		$fuel_cost = 0;
		$receipts = [];
		$work_done = '';
		$materials = '';
		$service_cost = 0;
		if ($isVehicle) {
			$odometer_start = (int) $this->request->getPost('odometer_start');
			$odometer_end = (int) $this->request->getPost('odometer_end');
			$fuel_cost = round((float) $this->request->getPost('fuel_cost'), 2);
			if ($odometer_start <= 0 || $odometer_end <= 0) {
				Vrp::say('error', 'Odometer out and in are required!');
			}
			if ($odometer_end < $odometer_start) {
				Vrp::say('error', 'Odometer in can\'t be lower than odometer out.');
			}
			if ($fuel_cost < 0) {
				Vrp::say('error', 'Fuel cost can\'t be negative.');
			}
			// liters: from the distance and the vehicle's fuel efficiency (never typed in)
			$kmpl = (float) ($this->db->query("SELECT `km_per_liter` FROM tbl_vrp_vehicle WHERE `recid` = ?", [(int) $hd['vehicle_id']])->getRowArray()['km_per_liter'] ?? 0);
			$fuel_liters = self::liters($odometer_end - $odometer_start, $kmpl);
			// the receipt(s): images or PDF, required when there is a fuel cost
			[$receipts, $error] = self::receipt_files();
			if ($error !== '') {
				Vrp::say('error', $error);
			}
			if ($fuel_cost > 0 && !$receipts) {
				Vrp::say('error', 'Attach the fuel receipt (photo or PDF) for the fuel cost.');
			}
		} else {
			$work_done = trim((string) $this->request->getPost('work_done'));
			$materials = trim((string) $this->request->getPost('materials'));
			$service_cost = round((float) $this->request->getPost('service_cost'), 2);
			if ($work_done === '') {
				Vrp::say('error', 'Describe the work done!');
			}
			if ($service_cost < 0) {
				Vrp::say('error', 'Cost can\'t be negative.');
			}
		}

		// receipts are moved into place first; if the save fails they are removed again
		$stored = [];
		if ($isVehicle) {
			$uploads = model('App\Models\MyUploadsModel');
			foreach ($receipts as $up) {
				$stored[] = $uploads->upload_store('vrp', $up);
			}
		}

		$this->db->transStart();
		foreach ($stored as $row) {
			$this->db->query("
				INSERT INTO tbl_vrp_attachment (`request_id`, `kind`, `file_name`, `orig_name`, `mime_type`, `file_size`, `is_image`, `added_by`)
				VALUES (?, 'fuel_receipt', ?, ?, ?, ?, ?, ?)
			", [$recid, $row['file_name'], $row['orig_name'], $row['mime_type'], $row['file_size'], $row['is_image'], $this->cuser]);
		}
		$this->db->query("
			UPDATE tbl_vrp_request SET
				`is_started` = 1,
				`is_completed` = 1,
				`actual_start` = ?,
				`actual_end` = ?,
				`odometer_start` = ?,
				`odometer_end` = ?,
				`fuel_liters` = ?,
				`fuel_cost` = ?,
				`work_done` = ?,
				`materials` = ?,
				`service_cost` = ?,
				`service_notes` = ?,
				`completed_by` = ?,
				`completed_at` = NOW(),
				`updated_at` = NOW()
			WHERE `recid` = ?
		", [$actual_start, $actual_end, $odometer_start, $odometer_end, $fuel_liters, $fuel_cost, $work_done, $materials, $service_cost, $notes, $this->cuser, $recid]);

		if ($isVehicle) {
			// the vehicle's odometer follows its latest reading
			$this->db->query("UPDATE tbl_vrp_vehicle SET `odometer` = GREATEST(`odometer`, ?) WHERE `recid` = ?", [$odometer_end, (int) $hd['vehicle_id']]);
		} else {
			$vehicle_id = (int) $hd['job_vehicle_id'];
			$asset_id = (int) $hd['asset_id'];
			if ($vehicle_id > 0 || $asset_id > 0) {
				$odometer = 0;
				if ($vehicle_id > 0) {
					$odometer = (int) ($this->db->query("SELECT `odometer` FROM tbl_vrp_vehicle WHERE `recid` = ?", [$vehicle_id])->getRowArray()['odometer'] ?? 0);
				}
				$this->db->query("
					INSERT INTO tbl_vrp_maintenance (`vehicle_id`, `asset_id`, `request_id`, `service_date`, `service_type`, `description`, `odometer`, `cost`, `performed_by`, `added_by`)
					VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
				", [$vehicle_id, $asset_id, $recid, date('Y-m-d', strtotime($actual_end)), $hd['job_category'], $work_done . ($materials !== '' ? "\nMaterials: " . $materials : ''), $odometer, $service_cost, $hd['assigned_to'], $this->cuser]);
			}
		}
		$this->db->transComplete();

		if ($this->db->transStatus()) {
			$summary = $isVehicle
				? 'Odometer ' . number_format($odometer_start) . ' -> ' . number_format($odometer_end) . ' km (' . number_format($odometer_end - $odometer_start) . ' km travelled)'
					. ($fuel_liters > 0 ? ' · Fuel: ' . $fuel_liters . ' L (estimated)' : '')
					. ($fuel_cost > 0 ? ' · Fuel cost: ' . number_format($fuel_cost, 2) . ' (' . count($stored) . ' receipt' . (count($stored) === 1 ? '' : 's') . ')' : '')
				: $work_done;
			MyHistoryModel::log('vrp', $recid, 'COMPLETED', $summary . ($notes !== '' ? ' · ' . $notes : ''), null, $hd['request_no']);
			Vrp::say('success', ($isVehicle ? 'Trip ' : 'Job order ') . "{$hd['request_no']} closed", 'vrp/myrequest?meaction=MAIN&recid=' . $recid);
		}
		foreach ($stored as $row) {
			$path = model('App\Models\MyUploadsModel')->upload_path('vrp', $row['file_name']);
			if ($path !== null) {
				@unlink($path);
			}
		}
		Vrp::say('error', 'Could not close it. Nothing was changed.');
	}

	// Fuel used for a distance: km / km per liter, to 2 decimals (0 when the vehicle has no efficiency set)
	public static function liters(int $km, float $kmpl): float {
		return $kmpl > 0 && $km > 0 ? round($km / $kmpl, 2) : 0.0;
	}

	const RECEIPT_MAX_BYTES = 10485760;   // 10 MB a file
	const RECEIPT_MAX_FILES = 5;

	// The receipt files posted as attachments[]: photos (JPG, PNG, GIF, WEBP) or PDF only
	private static function receipt_files(): array {
		[$files, $error] = model('App\Models\MyUploadsModel')->upload_files(false, self::RECEIPT_MAX_BYTES, 0, self::RECEIPT_MAX_FILES);
		if ($error !== '') {
			return [[], $error];
		}
		foreach ($files as $up) {
			if (!$up['is_image'] && $up['ext'] !== 'pdf') {
				return [[], $up['file']->getClientName() . ' is not a photo or a PDF.'];
			}
		}
		return [$files, ''];
	}
}
