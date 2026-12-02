<?php
namespace App\Models\Vrp;
use CodeIgniter\Model;
use App\Models\MyHistoryModel;
use App\Models\Vrp\MyRequestModel as Vrp;

/**
 * VRP Maintenance Records (family 54): every service done on a vehicle or a
 * facility / equipment, entered here or written by a completed job order
 * (MyServiceModel::service_complete, request_id set). A record has one of
 * vehicle_id / asset_id. The latest record of each sets when it is next due.
 */
class MyMaintenanceModel extends Model
{
	protected $db;

	const SERVICE_TYPES = ['Preventive Maintenance', 'Change Oil', 'Tire Replacement', 'Battery', 'Repair', 'Vehicle Repair', 'Inspection', 'Registration / Insurance', 'Cleaning', 'Calibration', 'Others'];

	public function __construct(){
		parent::__construct();
		$this->session = session();
		$this->request = \Config\Services::request();
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

	//MAINTENANCE - LIST
	public function maintenance_list() {
		return $this->db->query("
			SELECT m.*, v.`plate_no`, v.`vehicle_name`, a.`asset_code`, a.`asset_name`, r.`request_no`
			FROM tbl_vrp_maintenance m
			LEFT JOIN tbl_vrp_vehicle v ON v.`recid` = m.`vehicle_id`
			LEFT JOIN tbl_vrp_asset a ON a.`recid` = m.`asset_id`
			LEFT JOIN tbl_vrp_request r ON r.`recid` = m.`request_id`
			ORDER BY m.`service_date` DESC, m.`recid` DESC
		")->getResultArray();
	}

	// What a record can be filed on
	public function lookups() {
		return [
			'vehicles' => $this->db->query("SELECT `recid`, `plate_no`, `vehicle_name`, `odometer` FROM tbl_vrp_vehicle ORDER BY `plate_no`")->getResultArray(),
			'assets' => $this->db->query("SELECT `recid`, `asset_code`, `asset_name` FROM tbl_vrp_asset ORDER BY `asset_name`")->getResultArray(),
			'service_types' => self::SERVICE_TYPES,
		];
	}

	//MAINTENANCE - SAVE (add or update)
	public function maintenance_save() {
		$recid = (int) $this->request->getPost('recid');
		fods_require_access($recid === 0 ? \Config\AccessCodes::VRPMAINT_ADD : \Config\AccessCodes::VRPMAINT_UPDATE, $recid === 0 ? 'Saving' : 'Updating');

		$vehicle_id = max(0, (int) $this->request->getPost('vehicle_id'));
		$asset_id = max(0, (int) $this->request->getPost('asset_id'));
		$service_date = Vrp::d($this->request->getPost('service_date'));
		$service_type = mb_substr(trim((string) $this->request->getPost('service_type')), 0, 50);
		$description = trim((string) $this->request->getPost('description'));
		$odometer = max(0, (int) $this->request->getPost('odometer'));
		$cost = round(max(0, (float) $this->request->getPost('cost')), 2);
		$performed_by = mb_substr(trim((string) $this->request->getPost('performed_by')), 0, 150);
		$next_due_date = Vrp::d($this->request->getPost('next_due_date'));
		$next_due_odometer = max(0, (int) $this->request->getPost('next_due_odometer'));

		if (($vehicle_id > 0) === ($asset_id > 0)) { Vrp::say('error', 'Pick either a vehicle or a facility / equipment.'); }
		if ($service_date === null) { Vrp::say('error', 'Service date is required!'); }
		if ($service_type === '') { Vrp::say('error', 'Type of service is required!'); }
		if ($next_due_date !== null && $next_due_date <= $service_date) { Vrp::say('error', 'The next service must be due after this one.'); }

		$values = [$vehicle_id, $asset_id, $service_date, $service_type, $description, $odometer, $cost, $performed_by, $next_due_date, $next_due_odometer];
		if ($recid === 0) {
			$this->db->query("
				INSERT INTO tbl_vrp_maintenance (`vehicle_id`, `asset_id`, `service_date`, `service_type`, `description`, `odometer`, `cost`, `performed_by`, `next_due_date`, `next_due_odometer`, `added_by`)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
			", array_merge($values, [$this->cuser]));
			// a vehicle's odometer follows the latest reading
			if ($vehicle_id > 0 && $odometer > 0) {
				$this->db->query("UPDATE tbl_vrp_vehicle SET `odometer` = GREATEST(`odometer`, ?) WHERE `recid` = ?", [$odometer, $vehicle_id]);
			}
			Vrp::say('success', 'Maintenance record saved!', 'vrp/mymaintenance?meaction=MAIN');
		}

		if (!$this->db->query("SELECT 1 FROM tbl_vrp_maintenance WHERE `recid` = ?", [$recid])->getRowArray()) {
			Vrp::say('error', 'Maintenance record not found.');
		}
		$this->db->query("
			UPDATE tbl_vrp_maintenance SET `vehicle_id` = ?, `asset_id` = ?, `service_date` = ?, `service_type` = ?, `description` = ?, `odometer` = ?, `cost` = ?, `performed_by` = ?, `next_due_date` = ?, `next_due_odometer` = ?
			WHERE `recid` = ?
		", array_merge($values, [$recid]));
		Vrp::say('success', 'Maintenance record updated!', 'vrp/mymaintenance?meaction=MAIN');
	}

	//MAINTENANCE - DELETE
	public function maintenance_delete() {
		$recid = (int) $this->request->getPost('recid');
		fods_require_access(\Config\AccessCodes::VRPMAINT_DELETE, 'Deleting');
		$row = $this->db->query("SELECT `request_id` FROM tbl_vrp_maintenance WHERE `recid` = ?", [$recid])->getRowArray();
		if (empty($row)) { Vrp::say('error', 'Maintenance record not found.'); }
		$this->db->query("DELETE FROM tbl_vrp_maintenance WHERE `recid` = ?", [$recid]);
		Vrp::say('warning', 'Maintenance record deleted.', 'vrp/mymaintenance?meaction=MAIN');
	}
}
