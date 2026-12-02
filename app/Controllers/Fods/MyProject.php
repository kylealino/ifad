<?php

namespace App\Controllers\Fods;

use App\Controllers\BaseController;

use CodeIgniter\Controller;

class MyProject extends BaseController
{
    public function __construct()
	{
		$this->request = \Config\Services::request();
        $this->myproject = model('App\Models\Fods\MyProjectModel');
        $this->session = session();
        $this->db = \Config\Database::connect();
        $this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

    public function index() {
        
        $meaction = $this->request->getPostGet('meaction');
    
        switch ($meaction) {
            case 'MAIN': 
                if (fods_has_access(\Config\AccessCodes::PROJECT_VIEW)) {
                    return $this->loadMainView();
                    break;
                }else {
                    return view('errors/html/access-restricted');
                }
    
            case 'MAIN-SAVE': 
                $this->myproject->project_save();
                return redirect()->to('myproject?meaction=MAIN');
                break;

            // case 'MAIN-DELETE': 
            //     $this->myproject->projects_delete();
            //     return redirect()->to('myproject?meaction=MAIN');
            //     break;
        }
    }
    

    private function loadMainView() {

        //reference/project title lookup
        $projectquery = $this->db->query("
        SELECT
            a.`recid`,
            a.`fundcluster_id`,
            b.`fund_cluster_code`,
            a.`division_id`,
            c.`division_name`,
            a.`responsibility_code`,
            a.`project_leader`,
            a.`mfopaps_code`,
            a.`project_title`
        FROM
            `tbl_reference_project` a
        JOIN
            `tbl_fundcluster`b
        ON 
            a.fundcluster_id = b.`recid`
        JOIN
            `tbl_division` c
        ON
            a.`division_id` = c.recid
        ORDER BY a.`recid` DESC
        ");
        $projectdata = $projectquery->getResultArray();

        //division data lookup
        $divisionquery = $this->db->query("
        SELECT
            `recid` AS `division_id`,
            `division_name`
        FROM
            `tbl_division` 
        ");
        $divisiondata = $divisionquery->getResultArray();

        //fundcluster data lookup
        $fundclusterquery = $this->db->query("
        SELECT
            `recid` AS `fundcluster_id`,
            `fund_cluster_code`
        FROM
            `tbl_fundcluster` 
        ");
        $fundclusterdata = $fundclusterquery->getResultArray();

        $mfopapsquery = $this->db->query("
        SELECT
            `mfopaps_code`
        FROM
            `tbl_mfopaps` 
        ");
        $mfopapsdata = $mfopapsquery->getResultArray();
    
        $byCluster = [];
        foreach ($projectdata as $row) {
            $byCluster[$row['fund_cluster_code']] = ($byCluster[$row['fund_cluster_code']] ?? 0) + 1;
        }
        ksort($byCluster);

        return view('fods/project/project-main', [
            'projectdata' => $projectdata,
            'divisiondata' => $divisiondata,
            'fundclusterdata' => $fundclusterdata,
            'mfopapsdata' => $mfopapsdata,
            'byCluster' => $byCluster,
            'perms' => [
                'add' => fods_has_access(\Config\AccessCodes::PROJECT_ADD),
                'edit' => fods_has_access(\Config\AccessCodes::PROJECT_UPDATE),
                'del' => false,
            ],
        ]);
    }
    
    
}
