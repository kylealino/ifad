<?php
namespace App\Models\Vrp;
use CodeIgniter\Model;
use App\Models\MyHistoryModel;
use App\Models\Vrp\MyRequestModel as Vrp;

/**
 * VRP Library - Facilities & Equipment (family 53): the buildings, rooms and
 * equipment job orders / repair requests are filed on (tbl_vrp_asset). Only
 * those in use can be picked on a job order. One that has job orders or
 * maintenance records can't be deleted: mark it not in use instead.
 */
class MyFacilitiesModel extends Model
{
	protected $db;

	const CATEGORIES = ['Building / Facility', 'Office Equipment', 'IT Equipment', 'Laboratory Equipment', 'Air-conditioner', 'Electrical', 'Plumbing', 'Furniture', 'Others'];

	public function __construct(){
		parent::__construct();
		$this->session = session();
		$this->request = \Config\Services::request();
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

	//FACILITIES - LIST (job orders filed on each, maintenance done)
	public function facility_list() {
		return $this->db->query("
			SELECT a.*,
				COALESCE(j.jobs, 0) AS jobs,
				COALESCE(j.open_jobs, 0) AS open_jobs,
				COALESCE(m.services, 0) AS services,
				COALESCE(m.cost, 0) AS maintenance_cost,
				m.last_service
			FROM tbl_vrp_asset a
			LEFT JOIN (SELECT `asset_id`, COUNT(*) jobs, SUM(`is_completed` = 0) open_jobs FROM tbl_vrp_request WHERE `request_type` = 'job' AND `is_cancelled` = 0 AND `is_disapproved` = 0 GROUP BY `asset_id`) j ON j.asset_id = a.recid
			LEFT JOIN (SELECT `asset_id`, COUNT(*) services, SUM(`cost`) cost, MAX(`service_date`) last_service FROM tbl_vrp_maintenance WHERE `asset_id` > 0 GROUP BY `asset_id`) m ON m.asset_id = a.recid
			ORDER BY a.`asset_name`
		")->getResultArray();
	}

	//FACILITIES - SAVE (add or update)
	public function facility_save() {
		$recid = (int) $this->request->getPost('recid');
		fods_require_access($recid === 0 ? \Config\AccessCodes::VRPFACILITY_ADD : \Config\AccessCodes::VRPFACILITY_UPDATE, $recid === 0 ? 'Saving' : 'Updating');

		$asset_code = mb_substr(trim((string) $this->request->getPost('asset_code')), 0, 50);
		$asset_name = trim((string) $this->request->getPost('asset_name'));
		$category = trim((string) $this->request->getPost('category'));
		$location = mb_substr(trim((string) $this->request->getPost('location')), 0, 150);
		$is_active = $this->request->getPost('is_active') == 1 ? 1 : 0;
		$remarks = mb_substr(trim((string) $this->request->getPost('remarks')), 0, 250);

		if ($asset_name === '') { Vrp::say('error', 'Name is required!'); }
		if ($category === '') { Vrp::say('error', 'Category is required!'); }
		if ($asset_code !== '' && $this->db->query("SELECT `recid` FROM tbl_vrp_asset WHERE `asset_code` = ? AND `recid` <> ?", [$asset_code, $recid])->getRowArray()) {
			Vrp::say('error', "Property no. {$asset_code} is already in the list.");
		}

		$values = [$asset_code, mb_substr($asset_name, 0, 150), mb_substr($category, 0, 50), $location, $is_active, $remarks];
		if ($recid === 0) {
			$this->db->query("
				INSERT INTO tbl_vrp_asset (`asset_code`, `asset_name`, `category`, `location`, `is_active`, `remarks`, `added_by`) VALUES (?, ?, ?, ?, ?, ?, ?)
			", array_merge($values, [$this->cuser]));
			MyHistoryModel::log('vrpasset', $this->db->insertID(), 'CREATED', '', null, $asset_name);
			Vrp::say('success', "{$asset_name} added!", 'vrp/myfacilities?meaction=MAIN');
		}

		$before = MyHistoryModel::row('tbl_vrp_asset', $recid);
		if (empty($before)) { Vrp::say('error', 'Facility / equipment not found.'); }
		$this->db->query("
			UPDATE tbl_vrp_asset SET `asset_code` = ?, `asset_name` = ?, `category` = ?, `location` = ?, `is_active` = ?, `remarks` = ? WHERE `recid` = ?
		", array_merge($values, [$recid]));
		MyHistoryModel::log('vrpasset', $recid, 'UPDATED', '', MyHistoryModel::diff($before, MyHistoryModel::row('tbl_vrp_asset', $recid)), $asset_name);
		Vrp::say('success', "{$asset_name} updated!", 'vrp/myfacilities?meaction=MAIN');
	}

	//FACILITIES - DELETE (only one nothing uses)
	public function facility_delete() {
		$recid = (int) $this->request->getPost('recid');
		fods_require_access(\Config\AccessCodes::VRPFACILITY_DELETE, 'Deleting');
		$before = MyHistoryModel::row('tbl_vrp_asset', $recid);
		if (empty($before)) { Vrp::say('error', 'Facility / equipment not found.'); }
		if ($this->db->query("SELECT 1 FROM tbl_vrp_request WHERE `asset_id` = ? LIMIT 1", [$recid])->getRowArray()
			|| $this->db->query("SELECT 1 FROM tbl_vrp_maintenance WHERE `asset_id` = ? LIMIT 1", [$recid])->getRowArray()) {
			Vrp::say('error', 'This has job orders or maintenance records. Mark it not in use instead.');
		}
		$this->db->query("DELETE FROM tbl_vrp_asset WHERE `recid` = ?", [$recid]);
		MyHistoryModel::log('vrpasset', $recid, 'DELETED', '', null, $before['asset_name']);
		Vrp::say('warning', "{$before['asset_name']} deleted.", 'vrp/myfacilities?meaction=MAIN');
	}
}
