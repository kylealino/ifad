<?php

namespace App\Controllers\Vrp;

use App\Controllers\BaseController;
use App\Models\Vrp\MyFacilitiesModel;

// VRP Library - Facilities & Equipment (family 53)
class MyFacilities extends BaseController
{
    public function __construct()
	{
		$this->request = \Config\Services::request();
        $this->myfacilities = model('App\Models\Vrp\MyFacilitiesModel');
        $this->session = session();
        $this->db = \Config\Database::connect();
        $this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

    public function index() {

        $meaction = $this->request->getPostGet('meaction');

        switch ($meaction) {
            case 'MAIN':
                if (fods_has_access(\Config\AccessCodes::VRPFACILITY_VIEW)) {
                    return view('vrp/facilities/facilities-main', [
                        'rows' => $this->myfacilities->facility_list(),
                        'lookups' => ['categories' => MyFacilitiesModel::CATEGORIES],
                        'perms' => [
                            'add' => fods_has_access(\Config\AccessCodes::VRPFACILITY_ADD),
                            'edit' => fods_has_access(\Config\AccessCodes::VRPFACILITY_UPDATE),
                            'delete' => fods_has_access(\Config\AccessCodes::VRPFACILITY_DELETE),
                            'maintenance' => fods_has_access(\Config\AccessCodes::VRPMAINT_VIEW),   // the Records link
                        ],
                    ]);
                } else {
                    return view('errors/html/access-restricted');
                }

            case 'MAIN-SAVE':
                $this->myfacilities->facility_save();
                return redirect()->to(site_url('vrp/myfacilities?meaction=MAIN'));

            case 'MAIN-DELETE':
                $this->myfacilities->facility_delete();
                return redirect()->to(site_url('vrp/myfacilities?meaction=MAIN'));

            default:
                return redirect()->to(site_url('vrp/myfacilities?meaction=MAIN'));
        }
    }
}
