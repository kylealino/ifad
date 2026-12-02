<?php
namespace App\Models\Vrp;
use CodeIgniter\Model;
use App\Models\MyHistoryModel;
use App\Models\Vrp\MyRequestModel as Vrp;

/**
 * VRP Review & Approval (family 48): one step, like LDDAP-ADA / ADA / PPMP.
 * Anyone whose role has VRP Approval - Approve decides a request that is
 * waiting; remarks are required to disapprove. A disapproved request goes
 * back to the requester, who corrects it and resubmits (MyRequestModel).
 */
class MyApprovalModel extends Model
{
	protected $db;

	public function __construct(){
		parent::__construct();
		$this->session = session();
		$this->request = \Config\Services::request();
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

	public static function can_decide(array $r) {
		return Vrp::statusOf($r) === 'pending' && fods_has_access(\Config\AccessCodes::VRPAPPROVAL_APPROVE);
	}

	public function request_approve() { $this->decide(true); }
	public function request_disapprove() { $this->decide(false); }

	private function decide($approve) {
		$recid = (int) $this->request->getPost('recid');
		$remarks = trim((string) $this->request->getPost('remarks'));

		fods_require_access(\Config\AccessCodes::VRPAPPROVAL_APPROVE, $approve ? 'Approve' : 'Disapprove');

		$hd = $this->db->query("SELECT * FROM tbl_vrp_request WHERE `recid` = ?", [$recid])->getRowArray();
		if (empty($hd) || !self::can_decide($hd)) {
			Vrp::say('error', 'This request is not waiting for approval.');
		}
		if (!$approve && $remarks === '') {
			Vrp::say('error', 'Remarks are required when disapproving.');
		}

		$user = fods_current_user();
		$query = $this->db->query("
			UPDATE tbl_vrp_request
			SET
				`is_pending` = 0,
				`is_approved` = ?,
				`is_disapproved` = ?,
				`approver` = ?,
				`approver_name` = ?,
				`approved_at` = NOW(),
				`remarks` = ?,
				`updated_at` = NOW()
			WHERE `recid` = ?
		", [$approve ? 1 : 0, $approve ? 0 : 1, $this->cuser, $user['full_name'], mb_substr($remarks, 0, 250), $recid]);

		if ($query) {
			MyHistoryModel::log('vrp', $recid, $approve ? 'APPROVED' : 'DISAPPROVED', $remarks, null, $hd['request_no']);
			Vrp::say($approve ? 'success' : 'warning', $approve ? "Request {$hd['request_no']} approved" : "Request {$hd['request_no']} disapproved", 'vrp/myrequest?meaction=MAIN&recid=' . $recid);
		}
		Vrp::say('error', 'The decision could not be saved. Nothing was changed.');
	}
}
