<?php
namespace App\Models\Fods;

use App\Models\MyHistoryModel;
use CodeIgniter\Model;

class MyBudgetAllotmentModel extends Model
{

    protected $db;

    public function __construct(){
        parent::__construct();
        $this->session = session();
        $this->request = \Config\Services::request();
		$this->mylibzsys = model('App\Models\Fods\MyLibzSysModel');
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
        
    }

	public function budget_save() { 
		$trxno = $this->request->getPostGet('trxno');
		$recid = $this->request->getPostGet('recid');
		$project_title = $this->request->getPostGet('project_title');
		$responsibility_code = $this->request->getPostGet('responsibility_code');
		$fund_cluster_code = $this->request->getPostGet('fund_cluster_code');
		$division_name = $this->request->getPostGet('division_name');
		$project_leader = $this->request->getPostGet('project_leader');
		$budgetdtdata = $this->request->getPostGet('budgetdtdata');
		//newly added fields
		$program_title = $this->request->getPostGet('program_title');
		$total_duration = $this->request->getPostGet('total_duration');
		$project_duration = $this->request->getPostGet('project_duration');
		$duration_from = $this->request->getPostGet('duration_from');
		$duration_to = $this->request->getPostGet('duration_to');
		$program_leader = $this->request->getPostGet('program_leader');
		$monitoring_agency = $this->request->getPostGet('monitoring_agency');
		$collaborating_agencies = $this->request->getPostGet('collaborating_agencies');
		$implementing_agency = $this->request->getPostGet('implementing_agency');
		$funding_agency = $this->request->getPostGet('funding_agency');
		$tagging = $this->request->getPostGet('tagging');

		//MOOE DATA
		$budgetmooedtdata = $this->request->getPostGet('budgetmooedtdata');
		$budgetcodtdata = $this->request->getPostGet('budgetcodtdata');

		//PS INDIRECT DATA
		$budgetdtindirectdata = $this->request->getPostGet('budgetdtindirectdata');
		$budgetmooeindirectdtdata = $this->request->getPostGet('budgetmooeindirectdtdata');
		$budgetindirectcodtdata = $this->request->getPostGet('budgetindirectcodtdata');

		//realign checkboxes
		$is_realign1 = $this->request->getPostGet('is_realign1');
		$is_realign2 = $this->request->getPostGet('is_realign2');
		$is_realign3 = $this->request->getPostGet('is_realign3');

		$total_proposed_combined = $this->request->getPostGet('total_proposed_combined');
		$total_approved_combined = $this->request->getPostGet('total_approved_combined');

		$with_extension = $this->request->getPostGet('with_extension');
		$extended_from = $this->request->getPostGet('extended_from');
		$extended_to = $this->request->getPostGet('extended_to');
		$lddap_refno = $this->request->getPostGet('lddap_refno');

		$budgetacdtdata = $this->request->getPostGet('budgetacdtdata');

		// var_dump('TTTTTTTTTTTTTTTTTTTTT');
		// var_dump($budgetdtindirectdata);
		// die();

		// var_dump($is_realign1,$is_realign2,$is_realign3);
		// die();

		$cseqn =  $this->get_ctr_budget('LIB','fods','CTRL_NO01');//TRANSACTION NO
		$trx = empty($trxno) ? $cseqn : $trxno;

		if (empty($project_title)) {
			echo "
			<script>
			toastr.error('Project title is required!', 'Oops!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			</script>
			";
			die();
		}
		// if (empty($program_title)) {
		// 	echo "
		// 	<script>
		// 	toastr.error('Program title is required!', 'Oops!', {
		// 			progressBar: true,
		// 			closeButton: true,
		// 			timeOut:2000,
		// 		});
		// 	</script>
		// 	";
		// 	die();
		// }
		if (empty($duration_from)) {
			echo "
			<script>
			toastr.error('Duration from is required!', 'Oops!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			</script>
			";
			die();
		}
		if (empty($duration_to)) {
			echo "
			<script>
			toastr.error('Duration to is required!', 'Oops!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			</script>
			";
			die();
		}
		if (empty($program_leader)) {
			echo "
			<script>
			toastr.error('Program leader is required!', 'Oops!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			</script>
			";
			die();
		}
		if (empty($monitoring_agency)) {
			echo "
			<script>
			toastr.error('Monitoring agency is required!', 'Oops!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			</script>
			";
			die();
		}
		if (empty($collaborating_agencies)) {
			echo "
			<script>
			toastr.error('Collaborating agencies is required!', 'Oops!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			</script>
			";
			die();
		}
		if (empty($implementing_agency)) {
			echo "
			<script>
			toastr.error('Implementing agency is required!', 'Oops!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			</script>
			";
			die();
		}
		if (empty($lddap_refno)) {
			echo "
			<script>
			toastr.error('LDDAP-ADA Reference No. is required!', 'Oops!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			</script>
			";
			die();
		}
		if (empty($funding_agency)) {
			echo "
			<script>
			toastr.error('Funding agency is required!', 'Oops!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			</script>
			";
			die();
		}
		if (empty($budgetdtdata) && empty($budgetmooedtdata) && empty($budgetcodtdata) && empty($budgetindirectdtdata) && empty($budgetindirectmooedtdata) && empty($budgetindirectcodtdata)) {
			echo "
			<script>
			toastr.error('No particulars found!', 'Oops!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			</script>
			";
			die();
		}
		if ($total_approved_combined !== $total_proposed_combined) {
			echo "
			<script>
			toastr.error('Approved budget must be equal to Proposed Realignment!', 'Oops!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			</script>
			";
			die();
		}
		if (empty($recid)) {
			fods_require_access(\Config\AccessCodes::BUDGET_ADD, 'Saving');

			//INSERTING HD DATA
			$query = $this->db->query("
				INSERT INTO tbl_budget_hd (
					trxno,
					project_title,
					responsibility_code,
					fund_cluster_code,
					division_name,
					project_duration,
					project_leader,
					added_at,
					added_by,
					program_title,
					duration_from,
					duration_to,
					program_leader,
					monitoring_agency,
					collaborating_agencies,
					implementing_agency,
					funding_agency,
					tagging,
					with_extension,
					extended_from,
					extended_to,
					lddap_refno
				) VALUES (
					?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
				)
			", [
				$trx,
				$project_title,
				$responsibility_code,
				$fund_cluster_code,
				$division_name,
				$project_duration,
				$project_leader,
				$this->cuser,               // current user
				$program_title,
				$duration_from,
				$duration_to,
				$program_leader,
				$monitoring_agency,
				$collaborating_agencies,
				$implementing_agency,
				$funding_agency,
				$tagging,
				$with_extension,
				$extended_from,
				$extended_to,
				$lddap_refno
			]);


			//PROJECT ID FETCHING
			$query = $this->db->query("
			SELECT `recid` FROM tbl_budget_hd WHERE `trxno` = '$trx'
			");
			$rw = $query->getRowArray();
			$project_id = $rw['recid'];

			//INSERTING PS DT DATA
			if (!empty($budgetdtdata)) {
				for($aa = 0; $aa < count($budgetdtdata); $aa++){
					$medata = explode("x|x",$budgetdtdata[$aa]);
					$expense_item = $medata[0]; 
					$particulars = $medata[1]; 
					$code = $medata[2]; 
					$approved_budget = $medata[3]; 
					$dtid = $medata[4];
					$r1_approved_budget = $medata[5];  
					$r2_approved_budget = $medata[6]; 
					$r3_approved_budget = $medata[7]; 
					$proposed_realignment = $medata[8]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_direct_ps_dt` (
							`expense_item`,
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`r1_approved_budget`,
							`r2_approved_budget`,
							`r3_approved_budget`,
							`proposed_realignment`,
							`added_at`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
					", [
						$expense_item,
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$r1_approved_budget,
						$r2_approved_budget,
						$r3_approved_budget,
						$proposed_realignment,
						$this->cuser
					]);

					
				}
			}

			//INSERTING PS DT INDIRECT DATA
			if (!empty($budgetdtindirectdata)) {
				for($aa = 0; $aa < count($budgetdtindirectdata); $aa++){
					$medata = explode("x|x",$budgetdtindirectdata[$aa]);
					$expense_item = $medata[0]; 
					$particulars = $medata[1]; 
					$code = $medata[2]; 
					$approved_budget = $medata[3]; 
					$dtid = $medata[4];
					$r1_approved_budget = $medata[5];  
					$r2_approved_budget = $medata[6]; 
					$r3_approved_budget = $medata[7]; 
					$proposed_realignment = $medata[8]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_indirect_ps_dt` (
							`expense_item`,
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`r1_approved_budget`,
							`r2_approved_budget`,
							`r3_approved_budget`,
							`proposed_realignment`,
							`added_at`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
					", [
						$expense_item,
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$r1_approved_budget,
						$r2_approved_budget,
						$r3_approved_budget,
						$proposed_realignment,
						$this->cuser
					]);
				}
			}
	
			//INSERTING MOOE DT DATA
			if (!empty($budgetmooedtdata)) {

				//this is for normal saving and updating
				for($aa = 0; $aa < count($budgetmooedtdata); $aa++){
					$medata = explode("x|x",$budgetmooedtdata[$aa]);
					$expense_item = $medata[0]; 
					$particulars = $medata[1]; 
					$code = $medata[2]; 
					$approved_budget = $medata[3]; 
					$dtid = $medata[4];
					$r1_approved_budget = $medata[5];  
					$r2_approved_budget = $medata[6]; 
					$r3_approved_budget = $medata[7]; 
					$proposed_realignment = $medata[8]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_direct_mooe_dt` (
							`expense_item`,
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`r1_approved_budget`,
							`r2_approved_budget`,
							`r3_approved_budget`,
							`proposed_realignment`,
							`added_at`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
					", [
						$expense_item,
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$r1_approved_budget,
						$r2_approved_budget,
						$r3_approved_budget,
						$proposed_realignment,
						$this->cuser
					]);
					
				}
			}

			//INSERTING MOOE DT DATA INDIRECT ---
			if (!empty($budgetmooeindirectdtdata)) {

				//this is for normal saving and updating
				for($aa = 0; $aa < count($budgetmooeindirectdtdata); $aa++){
					$medata = explode("x|x",$budgetmooeindirectdtdata[$aa]);
					$expense_item = $medata[0]; 
					$particulars = $medata[1]; 
					$code = $medata[2]; 
					$approved_budget = $medata[3]; 
					$dtid = $medata[4];
					$r1_approved_budget = $medata[5];  
					$r2_approved_budget = $medata[6]; 
					$r3_approved_budget = $medata[7]; 
					$proposed_realignment = $medata[8]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_indirect_mooe_dt` (
							`expense_item`,
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`r1_approved_budget`,
							`r2_approved_budget`,
							`r3_approved_budget`,
							`proposed_realignment`,
							`added_at`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
					", [
						$expense_item,
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$r1_approved_budget,
						$r2_approved_budget,
						$r3_approved_budget,
						$proposed_realignment,
						$this->cuser
					]);
				}
			}

			//INSERTING CO DT DATA
			if (!empty($budgetcodtdata)) {

				//this is for normal saving and updating
				for($aa = 0; $aa < count($budgetcodtdata); $aa++){
					$medata = explode("x|x",$budgetcodtdata[$aa]);
					$particulars = $medata[0]; 
					$code = $medata[1]; 
					$approved_budget = $medata[2]; 
					$dtid = $medata[3]; 
					$r1_approved_budget = $medata[4];  
					$r2_approved_budget = $medata[5]; 
					$r3_approved_budget = $medata[6]; 
					$proposed_realignment = $medata[7]; 


					$query = $this->db->query("
						INSERT INTO `tbl_budget_direct_co_dt` (
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`r1_approved_budget`,
							`r2_approved_budget`,
							`r3_approved_budget`,
							`proposed_realignment`,
							`added_at`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
					", [
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$r1_approved_budget,
						$r2_approved_budget,
						$r3_approved_budget,
						$proposed_realignment,
						$this->cuser
					]);
					

				}
			}

			//INSERTING CO DT DATA INDIRECT --
			if (!empty($budgetindirectcodtdata)) {

				//this is for normal saving and updating
				for($aa = 0; $aa < count($budgetindirectcodtdata); $aa++){
					$medata = explode("x|x",$budgetindirectcodtdata[$aa]);
					$particulars = $medata[0]; 
					$code = $medata[1]; 
					$approved_budget = $medata[2]; 
					$dtid = $medata[3]; 
					$r1_approved_budget = $medata[4];  
					$r2_approved_budget = $medata[5]; 
					$r3_approved_budget = $medata[6]; 
					$proposed_realignment = $medata[7]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_indirect_co_dt` (
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`r1_approved_budget`,
							`r2_approved_budget`,
							`r3_approved_budget`,
							`proposed_realignment`,
							`added_at`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
					", [
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$r1_approved_budget,
						$r2_approved_budget,
						$r3_approved_budget,
						$proposed_realignment,
						$this->cuser
					]);

					
				}
			}

			if (!empty($budgetacdtdata)) {
				//this is for normal saving and updating
				for($aa = 0; $aa < count($budgetacdtdata); $aa++){
					$medata = explode("x|x",$budgetacdtdata[$aa]);
					$particulars = $medata[0]; 
					$code = $medata[1]; 
					$approved_budget = $medata[2]; 
					$dtid = $medata[3]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_savings_dt` (
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?)
					", [
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$this->cuser
					]);
					

				}
			}

			$status = "Project Budget Allotment Saved Successfully!";
			$color = "success";
		}else{
			fods_require_access(\Config\AccessCodes::BUDGET_UPDATE, 'Updating');
			$before = MyHistoryModel::row('tbl_budget_hd', $recid);
			$query = $this->db->query("
				UPDATE tbl_budget_hd
				SET
					project_title = ?,
					responsibility_code = ?,
					fund_cluster_code = ?,
					division_name = ?,
					project_duration = ?,
					project_leader = ?,
					program_title = ?,
					duration_from = ?,
					duration_to = ?,
					program_leader = ?,
					monitoring_agency = ?,
					collaborating_agencies = ?,
					implementing_agency = ?,
					funding_agency = ?,
					tagging = ?,
					is_realign1 = ?,
					is_realign2 = ?,
					is_realign3 = ?,
					with_extension = ?,
					extended_from = ?,
					extended_to = ?,
					lddap_refno = ?
				WHERE recid = ?
			", [
				$project_title,
				$responsibility_code,
				$fund_cluster_code,
				$division_name,
				$project_duration,
				$project_leader,
				$program_title,
				$duration_from,
				$duration_to,
				$program_leader,
				$monitoring_agency,
				$collaborating_agencies,
				$implementing_agency,
				$funding_agency,
				$tagging,
				$is_realign1,
				$is_realign2,
				$is_realign3,
				$with_extension,
				$extended_from,
				$extended_to,
				$lddap_refno,
				$recid // WHERE clause
			]);

			// A returned (disapproved) allotment goes back for approval once corrected
			$resubmitted = $query && ($before['is_disapproved'] ?? '0') == '1';
			if ($resubmitted) {
				$this->db->query("UPDATE tbl_budget_hd SET `is_pending` = '1', `is_approved` = '0', `is_disapproved` = '0' WHERE `recid` = ?", [$recid]);
			}


			//PROJECT ID FETCHING
			$query = $this->db->query("
			SELECT `recid` FROM tbl_budget_hd WHERE `trxno` = '$trx'
			");
			$rw = $query->getRowArray();
			$project_id = $rw['recid'];

			//UPDATE OR INSERT OF NEW ROW DATA
			if (!empty($budgetdtdata)) {
				$query = $this->db->query("DELETE FROM tbl_budget_direct_ps_dt WHERE `project_id` = '$project_id'");
				for($aa = 0; $aa < count($budgetdtdata); $aa++){
					$medata = explode("x|x",$budgetdtdata[$aa]);
					$expense_item = $medata[0]; 
					$particulars = $medata[1]; 
					$code = $medata[2]; 
					$approved_budget = $medata[3]; 
					$dtid = $medata[4];
					$r1_approved_budget = $medata[5];  
					$r2_approved_budget = $medata[6]; 
					$r3_approved_budget = $medata[7]; 
					$proposed_realignment = $medata[8]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_direct_ps_dt` (
							`expense_item`,
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`r1_approved_budget`,
							`r2_approved_budget`,
							`r3_approved_budget`,
							`proposed_realignment`,
							`added_at`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
					", [
						$expense_item,
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$r1_approved_budget,
						$r2_approved_budget,
						$r3_approved_budget,
						$proposed_realignment,
						$this->cuser
					]);

				}
			}else{
				$query = $this->db->query("DELETE FROM tbl_budget_direct_ps_dt WHERE `project_id` = '$project_id'");
			}

			//INSERTING PS DT INDIRECT DATA
			if (!empty($budgetdtindirectdata)) {
				$query = $this->db->query("DELETE FROM tbl_budget_indirect_ps_dt WHERE `project_id` = '$project_id'");
				for($aa = 0; $aa < count($budgetdtindirectdata); $aa++){
					$medata = explode("x|x",$budgetdtindirectdata[$aa]);
					$expense_item = $medata[0]; 
					$particulars = $medata[1]; 
					$code = $medata[2]; 
					$approved_budget = $medata[3]; 
					$dtid = $medata[4];
					$r1_approved_budget = $medata[5];  
					$r2_approved_budget = $medata[6]; 
					$r3_approved_budget = $medata[7]; 
					$proposed_realignment = $medata[8]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_indirect_ps_dt` (
							`expense_item`,
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`r1_approved_budget`,
							`r2_approved_budget`,
							`r3_approved_budget`,
							`proposed_realignment`,
							`added_at`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
					", [
						$expense_item,
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$r1_approved_budget,
						$r2_approved_budget,
						$r3_approved_budget,
						$proposed_realignment,
						$this->cuser
					]);

				}
			}else{
				$query = $this->db->query("DELETE FROM tbl_budget_indirect_ps_dt WHERE `project_id` = '$project_id'");
			}
			//INSERTING MOOE DT DATA
			if (!empty($budgetmooedtdata)) {
				$query = $this->db->query("DELETE FROM tbl_budget_direct_mooe_dt WHERE `project_id` = '$project_id'");
				//this is for normal saving and updating
				for($aa = 0; $aa < count($budgetmooedtdata); $aa++){
					$medata = explode("x|x",$budgetmooedtdata[$aa]);
					$expense_item = $medata[0]; 
					$particulars = $medata[1]; 
					$code = $medata[2]; 
					$approved_budget = $medata[3]; 
					$dtid = $medata[4];
					$r1_approved_budget = $medata[5];  
					$r2_approved_budget = $medata[6]; 
					$r3_approved_budget = $medata[7]; 
					$proposed_realignment = $medata[8]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_direct_mooe_dt` (
							`expense_item`,
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`r1_approved_budget`,
							`r2_approved_budget`,
							`r3_approved_budget`,
							`proposed_realignment`,
							`added_at`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
					", [
						$expense_item,
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$r1_approved_budget,
						$r2_approved_budget,
						$r3_approved_budget,
						$proposed_realignment,
						$this->cuser
					]);
				}
			}else{
				$query = $this->db->query("DELETE FROM tbl_budget_direct_mooe_dt WHERE `project_id` = '$project_id'");
			}

			//INSERTING MOOE DT DATA INDIRECT ---
			if (!empty($budgetmooeindirectdtdata)) {
				$query = $this->db->query("DELETE FROM tbl_budget_indirect_mooe_dt WHERE `project_id` = '$project_id'");
				//this is for normal saving and updating
				for($aa = 0; $aa < count($budgetmooeindirectdtdata); $aa++){
					$medata = explode("x|x",$budgetmooeindirectdtdata[$aa]);
					$expense_item = $medata[0]; 
					$particulars = $medata[1]; 
					$code = $medata[2]; 
					$approved_budget = $medata[3]; 
					$dtid = $medata[4];
					$r1_approved_budget = $medata[5];  
					$r2_approved_budget = $medata[6]; 
					$r3_approved_budget = $medata[7]; 
					$proposed_realignment = $medata[8]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_indirect_mooe_dt` (
							`expense_item`,
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`r1_approved_budget`,
							`r2_approved_budget`,
							`r3_approved_budget`,
							`proposed_realignment`,
							`added_at`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
					", [
						$expense_item,
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$r1_approved_budget,
						$r2_approved_budget,
						$r3_approved_budget,
						$proposed_realignment,
						$this->cuser
					]);
				}
			}else{
				$query = $this->db->query("DELETE FROM tbl_budget_indirect_mooe_dt WHERE `project_id` = '$project_id'");
			}

			//INSERTING CO DT DATA
			if (!empty($budgetcodtdata)) {
				$query = $this->db->query("DELETE FROM tbl_budget_direct_co_dt WHERE `project_id` = '$project_id'");
				//this is for normal saving and updating
				for($aa = 0; $aa < count($budgetcodtdata); $aa++){
					$medata = explode("x|x",$budgetcodtdata[$aa]);
					$particulars = $medata[0]; 
					$code = $medata[1]; 
					$approved_budget = $medata[2]; 
					$dtid = $medata[3]; 
					$r1_approved_budget = $medata[4];  
					$r2_approved_budget = $medata[5]; 
					$r3_approved_budget = $medata[6]; 
					$proposed_realignment = $medata[7]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_direct_co_dt` (
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`r1_approved_budget`,
							`r2_approved_budget`,
							`r3_approved_budget`,
							`proposed_realignment`,
							`added_at`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
					", [
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$r1_approved_budget,
						$r2_approved_budget,
						$r3_approved_budget,
						$proposed_realignment,
						$this->cuser
					]);

				}
			}else{
				$query = $this->db->query("DELETE FROM tbl_budget_direct_co_dt WHERE `project_id` = '$project_id'");
			}

			//INSERTING CO DT DATA INDIRECT --
			if (!empty($budgetindirectcodtdata)) {
				$query = $this->db->query("DELETE FROM tbl_budget_indirect_co_dt WHERE `project_id` = '$project_id'");
				//this is for normal saving and updating
				for($aa = 0; $aa < count($budgetindirectcodtdata); $aa++){
					$medata = explode("x|x",$budgetindirectcodtdata[$aa]);
					$particulars = $medata[0]; 
					$code = $medata[1]; 
					$approved_budget = $medata[2]; 
					$dtid = $medata[3]; 
					$r1_approved_budget = $medata[4];  
					$r2_approved_budget = $medata[5]; 
					$r3_approved_budget = $medata[6]; 
					$proposed_realignment = $medata[7]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_indirect_co_dt` (
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`r1_approved_budget`,
							`r2_approved_budget`,
							`r3_approved_budget`,
							`proposed_realignment`,
							`added_at`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
					", [
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$r1_approved_budget,
						$r2_approved_budget,
						$r3_approved_budget,
						$proposed_realignment,
						$this->cuser
					]);
				}
			}else{
				$query = $this->db->query("DELETE FROM tbl_budget_indirect_co_dt WHERE `project_id` = '$project_id'");
			}

			//INSERTING AC DT DATA
			if (!empty($budgetacdtdata)) {
				$query = $this->db->query("DELETE FROM tbl_budget_savings_dt WHERE `project_id` = '$project_id'");
				//this is for normal saving and updating
				for($aa = 0; $aa < count($budgetacdtdata); $aa++){
					$medata = explode("x|x",$budgetacdtdata[$aa]);
					$particulars = $medata[0]; 
					$code = $medata[1]; 
					$approved_budget = $medata[2]; 
					$dtid = $medata[3]; 

					$query = $this->db->query("
						INSERT INTO `tbl_budget_savings_dt` (
							`project_id`,
							`particulars`,
							`code`,
							`approved_budget`,
							`added_by`
						)
						VALUES (?, ?, ?, ?, ?)
					", [
						$project_id,
						$particulars,
						$code,
						$approved_budget,
						$this->cuser
					]);

				}
			}else{
				$query = $this->db->query("DELETE FROM tbl_budget_savings_dt WHERE `project_id` = '$project_id'");
			}

			$status = "Project Budget Allotment Updated Successfully!";
			$color = "info";
		}

		//HISTORY (a draft sent for approval is logged as submitted)
		if ($query) {
			if (empty($recid)) {
				MyHistoryModel::log('budget', $project_id, $tagging === 'For Approval' ? 'SUBMITTED' : 'CREATED', '', null, $trx);
			} else {
				$after = MyHistoryModel::row('tbl_budget_hd', $recid);
				$submitted = ($before['tagging'] ?? '') !== 'For Approval' && ($after['tagging'] ?? '') === 'For Approval';
				MyHistoryModel::log('budget', $recid, !empty($resubmitted) ? 'RESUBMITTED' : ($submitted ? 'SUBMITTED' : 'UPDATED'), '', MyHistoryModel::diff($before, $after), $after['trxno'] ?? $trx);
			}
		}

		if ($query) {
			// Echo JavaScript to show the toast and then redirect
			echo "
			<script>
				document.getElementById('submitBtn').disabled = true;
				toastr.$color('{$status}!', 'Well Done!', {
						progressBar: true,
						closeButton: true,
						timeOut:2000,
					});
				setTimeout(function() {
						window.location.href = 'mybudgetallotment?meaction=MAIN'; // Redirect to MAIN view
					}, 1000); // reload after 1 s; the toast still runs its 2.5 s (fods-flash.js carries it over)
			</script>
			";
			exit; // Stop further PHP execution after the toast
		} else {
			// If there's an error, show an alert message
			echo "<script type='text/javascript'>
					alert('An error occurred while executing the query.');
				  </script>";
			exit;
		}
		
	}
	
	public function budget_approve() { $this->budget_decide(true); }
	public function budget_disapprove() { $this->budget_decide(false); }

	// Approve / disapprove an allotment that is waiting for approval. A decision only
	// applies while it is pending (a second approver on a stale page is refused), and
	// disapproving needs the reason for returning it.
	private function budget_decide($approve) {
		$recid = $this->request->getPostGet('recid');
		$approver = $this->cuser;
		$remarks = trim((string) $this->request->getPostGet('remarks'));

		fods_require_access(\Config\AccessCodes::BUDGETAPPROVAL_APPROVE, $approve ? 'Approve' : 'Disapprove');

		$fail = function ($msg) {
			echo "<script>toastr.error('{$msg}', 'Oops!', { progressBar: true, closeButton: true, timeOut:2500 });</script>";
			exit;
		};
		if (!$approve && $remarks === '') {
			$fail('Remarks are required when disapproving');
		}

		$query = $this->db->query("
			UPDATE tbl_budget_hd
			SET `is_pending` = '0', `is_approved` = ?, `is_disapproved` = ?, `approver` = ?, `remarks` = ?
			WHERE `recid` = ? AND `is_pending` = '1' AND `is_approved` = '0' AND `is_disapproved` = '0' AND `tagging` = 'For Approval'
		", [$approve ? '1' : '0', $approve ? '0' : '1', $approver, $remarks, $recid]);
		if (!$query) {
			echo "<script type='text/javascript'>alert('An error occurred while executing the query.');</script>";
			exit;
		}
		if ($this->db->affectedRows() < 1) {
			$fail('This budget allotment is not pending approval');
		}

		$ref = MyHistoryModel::row('tbl_budget_hd', $recid);
		MyHistoryModel::log('budget', $recid, $approve ? 'APPROVED' : 'DISAPPROVED', $remarks, null, $ref['trxno'] ?? '');

		$status = $approve ? 'Project budget approved' : 'Project budget disapproved';
		$tone = $approve ? 'success' : 'warning';
		$back = $this->request->getPostGet('return_to') === 'approval' ? 'mybudgetapproval' : 'mybudgetallotment?meaction=MAIN';
		echo "
		<script>
			toastr.{$tone}('{$status}!', 'Well Done!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			setTimeout(function() {
					window.location.href = '{$back}'; // Redirect to MAIN view
				}, 1000); // reload after 1 s; the toast still runs its 2 s (fods-flash.js carries it over)
		</script>
		";
		exit; // Stop further PHP execution after the toast
	}

	/**
	 * One allotment with all its line items and attachments, for the editor
	 * (read-only; saving still goes through budget_save()).
	 */
	public function budget_load($recid) {
		$hd = $this->db->query("
			SELECT `recid`, `trxno`, `project_title`, `responsibility_code`, `fund_cluster_code`, `division_name`,
			       `program_title`, `duration_from`, `duration_to`, `program_leader`, `project_leader`,
			       `monitoring_agency`, `collaborating_agencies`, `implementing_agency`, `funding_agency`,
			       `tagging`, `is_pending`, `is_approved`, `is_disapproved`, `approver`, `remarks`,
			       `is_realign1`, `is_realign2`, `is_realign3`,
			       `with_extension`, `extended_from`, `extended_to`, `lddap_refno`, `added_at`, `added_by`
			FROM `tbl_budget_hd`
			WHERE `recid` = ?
		", [$recid])->getRowArray();

		if (empty($hd)) {
			return null;
		}

		$withItem = "SELECT `recid`, `expense_item`, `particulars`, `code`, `approved_budget`,
		                    `r1_approved_budget`, `r2_approved_budget`, `r3_approved_budget`, `proposed_realignment`
		             FROM `%s` WHERE `project_id` = ? ORDER BY `recid`";
		$coRows = "SELECT `recid`, `particulars`, `code`, `approved_budget`,
		                  `r1_approved_budget`, `r2_approved_budget`, `r3_approved_budget`, `proposed_realignment`
		           FROM `%s` WHERE `project_id` = ? ORDER BY `recid`";

		$grids = [
			'ps_direct'     => sprintf($withItem, 'tbl_budget_direct_ps_dt'),
			'ps_indirect'   => sprintf($withItem, 'tbl_budget_indirect_ps_dt'),
			'mooe_direct'   => sprintf($withItem, 'tbl_budget_direct_mooe_dt'),
			'mooe_indirect' => sprintf($withItem, 'tbl_budget_indirect_mooe_dt'),
			'co_direct'     => sprintf($coRows, 'tbl_budget_direct_co_dt'),
			'co_indirect'   => sprintf($coRows, 'tbl_budget_indirect_co_dt'),
			'ac'            => "SELECT `recid`, `particulars`, `code`, `approved_budget` FROM `tbl_budget_savings_dt` WHERE `project_id` = ? ORDER BY `recid`",
		];
		foreach ($grids as $key => $sql) {
			$hd['grids'][$key] = $this->db->query($sql, [$recid])->getResultArray();
		}

		$hd['attachments'] = $this->db->query("
			SELECT `recid`, `file_name` FROM `tbl_budget_attachments` WHERE `trxno` = ? ORDER BY `recid`
		", [$hd['trxno']])->getResultArray();

		return $hd;
	}

	public function budget_attachment_upload() { 
		$file = $this->request->getFile('userfile');
        $trxno = $this->request->getPostGet('hd_trxno');

        $query = $this->db->query("SELECT `recid` FROM tbl_budget_hd WHERE `trxno` = '$trxno' ");
        if ($query->getNumRows() > 0) {
            $rw = $query->getRowArray();
            $recid = $rw['recid'];
        } 

        if (!$file || !$file->isValid()) {
            return redirect()->to('mybudgetallotment?meaction=MAIN')
                            ->with('error', 'No file selected or invalid file.');
        }

        $uploadPath = FCPATH . 'uploads/';

        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        $originalName = pathinfo($file->getName(), PATHINFO_FILENAME);

        $newFileName = $originalName . '_' . $file->getRandomName();
        $file->move($uploadPath, $newFileName);

        $query = $this->db->query("
        INSERT INTO `tbl_budget_attachments`(
            `trxno`,
            `file_name`,
            `added_by`
        )
        VALUES(
            '$trxno',
            '$newFileName',
            '{$this->cuser}'
        )
        ");

        $status = 'File uploaded successfully';
        $redirectUrl = 'mybudgetallotment?meaction=MAIN&recid=' . $recid;
        
		if ($query) {
			// Echo JavaScript to show the toast and then redirect
			echo "
			<script>
				toastr.success('{$status}!', 'Well Done!', {
						progressBar: true,
						closeButton: true,
						timeOut:2000,
					});
				setTimeout(function() {
						window.location.href = 'mybudgetallotment?meaction=MAIN&recid=$recid'; 
					}, 1000); // reload after 1 s; the toast still runs its 2.5 s (fods-flash.js carries it over)
			</script>
			";
			exit; // Stop further PHP execution after the toast
		} else {
			// If there's an error, show an alert message
			echo "<script type='text/javascript'>
					alert('An error occurred while executing the query.');
				  </script>";
			exit;
		}
	}

	public function get_ctr_budget($class,$supp,$dbname,$mfld='') { 
		$accessquery = $this->db->query("
		CREATE TABLE if not exists `myctr_budget` (
		  `CTR_YEAR` varchar(4) DEFAULT '0000',
		  `CTR_MONTH` varchar(2) DEFAULT '00',
		  `CTR_DAY` varchar(2) DEFAULT '00',
		  `CTRL_NO01` varchar(15) DEFAULT '00000000',
		  `CTRL_NO02` varchar(15) DEFAULT '00000000',
		  `CTRL_NO03` varchar(15) DEFAULT '00000000',
		  `CTRL_NO04` varchar(15) DEFAULT '00000000',
		  `CTRL_NO05` varchar(15) DEFAULT '00000000',
		  `CTRL_NO06` varchar(15) DEFAULT '00000000',
		  `CTRL_NO07` varchar(15) DEFAULT '00000000',
		  `CTRL_NO08` varchar(15) DEFAULT '00000000',
		  `CTRL_NO09` varchar(15) DEFAULT '00000000',
		  `CTRL_NO10` varchar(15) DEFAULT '00000000',
		  `CTRL_NO11` varchar(15) DEFAULT '00000000',
		  `SS_CTR` varchar(15) DEFAULT '000000',
		  UNIQUE KEY `ctr01` (`CTR_YEAR`,`CTR_MONTH`,`CTR_DAY`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8;
		");

		$xfield = (empty($mfld) ? 'CTRL_NO01' : $mfld);
		
		$q = $this->db->query("select date(now()) XSYSDATE");
		$rdate = $q->getRowArray();
		$xsysdate = $rdate['XSYSDATE'];
		$xsysdate_exp = explode('-', $xsysdate);
		$xsysyear =  $xsysdate_exp[0];
		$xsysmonth = $xsysdate_exp[1];
		$xsysday = $xsysdate_exp[2];
		
		$qctr = $this->db->query("select {$xfield} from myctr_budget WHERE CTR_YEAR = '$xsysyear' AND CTR_MONTH = '$xsysmonth' AND CTR_DAY = '$xsysday'  limit 1");
		if($qctr->getNumRows() == 0) {
			$xnumb = '00001';
			$query = $this->db->query( "insert into myctr_budget (CTR_YEAR,CTR_MONTH,CTR_DAY,{$xfield}) values('$xsysyear','$xsysmonth','$xsysday','$xnumb')");
			$qctr->freeResult();
		} else {
			$qctr->freeResult();
			$qctr = $this->db->query( "select {$xfield} MYFIELD from myctr_budget WHERE CTR_YEAR = '$xsysyear' AND CTR_MONTH = '$xsysmonth' AND CTR_DAY = '$xsysday' limit 1");
			$rctr = $qctr->getRowArray();
			if(trim($rctr['MYFIELD'],' ') == '') { 
				$xnumb = '00001';
			} else {
				$xnumb = $rctr['MYFIELD'];
				$qctr = $this->db->query("select ('{$xnumb}' + 1) XNUMB");
				$rctr = $qctr->getRowArray();
				$xnumb = trim($rctr['XNUMB'],' ');
				$xnumb = str_pad($xnumb + 0,5,"0",STR_PAD_LEFT);
				$query = $this->db->query("update myctr_budget set {$xfield} = '{$xnumb}'");
			}
		}
		return  $class . '-' . $xnumb . '-' . $xsysmonth . $xsysday;//.$supp
	} 

	
} //end main class
?>
