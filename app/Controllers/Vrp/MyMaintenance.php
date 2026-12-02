<?php

namespace App\Controllers\Vrp;

use App\Controllers\BaseController;

// VRP Maintenance Records (family 54). ?for=v<id> / a<id> opens one vehicle's
// or facility's records (the Records button on Vehicles / Facilities).
class MyMaintenance extends BaseController
{
    public function __construct()
	{
		$this->request = \Config\Services::request();
        $this->mymaintenance = model('App\Models\Vrp\MyMaintenanceModel');
        $this->session = session();
        $this->db = \Config\Database::connect();
        $this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

    public function index() {

        $meaction = $this->request->getPostGet('meaction');

        switch ($meaction) {
            case 'MAIN':
                if (fods_has_access(\Config\AccessCodes::VRPMAINT_VIEW)) {
                    return view('vrp/maintenance/maintenance-main', [
                        'rows' => $this->mymaintenance->maintenance_list(),
                        'lookups' => $this->mymaintenance->lookups(),
                        'perms' => [
                            'add' => fods_has_access(\Config\AccessCodes::VRPMAINT_ADD),
                            'edit' => fods_has_access(\Config\AccessCodes::VRPMAINT_UPDATE),
                            'delete' => fods_has_access(\Config\AccessCodes::VRPMAINT_DELETE),
                        ],
                        'for' => preg_match('/^[va]\d+$/', (string) $this->request->getGet('for')) ? (string) $this->request->getGet('for') : '',
                    ]);
                } else {
                    return view('errors/html/access-restricted');
                }

            case 'MAIN-SAVE':
                $this->mymaintenance->maintenance_save();
                return redirect()->to(site_url('vrp/mymaintenance?meaction=MAIN'));

            case 'MAIN-DELETE':
                $this->mymaintenance->maintenance_delete();
                return redirect()->to(site_url('vrp/mymaintenance?meaction=MAIN'));

            default:
                return redirect()->to(site_url('vrp/mymaintenance?meaction=MAIN'));
        }
    }
}
