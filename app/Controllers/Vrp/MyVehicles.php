<?php

namespace App\Controllers\Vrp;

use App\Controllers\BaseController;
use App\Models\Vrp\MyVehiclesModel;

// VRP Library - Vehicles (family 51)
class MyVehicles extends BaseController
{
    public function __construct()
	{
		$this->request = \Config\Services::request();
        $this->myvehicles = model('App\Models\Vrp\MyVehiclesModel');
        $this->session = session();
        $this->db = \Config\Database::connect();
        $this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

    public function index() {

        $meaction = $this->request->getPostGet('meaction');

        switch ($meaction) {
            case 'MAIN':
                if (fods_has_access(\Config\AccessCodes::VRPVEHICLE_VIEW)) {
                    return view('vrp/vehicles/vehicles-main', [
                        'rows' => $this->myvehicles->vehicle_list(),
                        'lookups' => [
                            'types' => MyVehiclesModel::TYPES,
                            'fuel_types' => MyVehiclesModel::FUEL_TYPES,
                            'status' => MyVehiclesModel::STATUS,
                        ],
                        'perms' => [
                            'add' => fods_has_access(\Config\AccessCodes::VRPVEHICLE_ADD),
                            'edit' => fods_has_access(\Config\AccessCodes::VRPVEHICLE_UPDATE),
                            'delete' => fods_has_access(\Config\AccessCodes::VRPVEHICLE_DELETE),
                            'maintenance' => fods_has_access(\Config\AccessCodes::VRPMAINT_VIEW),   // the Records link
                        ],
                    ]);
                } else {
                    return view('errors/html/access-restricted');
                }

            // this vehicle's recorded trips (the Trips tab), as JSON
            case 'TRIPS':
                if (!fods_has_access(\Config\AccessCodes::VRPVEHICLE_VIEW)) {
                    return $this->response->setStatusCode(403)->setJSON(['error' => 'Access denied']);
                }
                return $this->response->setJSON(model('App\Models\Vrp\MyRequestModel')->trips_for('vehicle', (int) $this->request->getGet('recid')));

            // papers / stickers (with where they stand) and costs, as JSON
            case 'DOCS':
            case 'COSTS':
                if (!fods_has_access(\Config\AccessCodes::VRPVEHICLE_VIEW)) {
                    return $this->response->setStatusCode(403)->setJSON(['error' => 'Access denied']);
                }
                $id = (int) $this->request->getGet('recid');
                return $this->response->setJSON($meaction === 'DOCS' ? $this->myvehicles->docs_for($id) : $this->myvehicles->costs_for($id, (int) $this->request->getGet('year')));

            // add / remove a paper or sticker: at once, no Save (Vehicles Update), JSON
            case 'DOC-UPLOAD':
            case 'DOC-REMOVE':
                $out = $meaction === 'DOC-UPLOAD' ? $this->myvehicles->doc_upload() : $this->myvehicles->doc_remove();
                return $this->response->setStatusCode($out['code'])->setJSON($out['body']);

            // one file (inline: the preview; &dl=1 downloads), behind the Vehicles View code
            case 'DOC-FILE':
                $file = fods_has_access(\Config\AccessCodes::VRPVEHICLE_VIEW) ? $this->myvehicles->doc_file($this->request->getGet('id')) : null;
                if ($file === null) {
                    return $this->response->setStatusCode(404)->setBody('Document not found.');
                }
                $ascii = preg_replace('/[^\x20-\x7E]|["\\]/', '_', $file['orig_name']);
                return $this->response
                    ->setHeader('Content-Type', $file['mime_type'])
                    ->setHeader('Content-Disposition', ($this->request->getGet('dl') ? 'attachment' : 'inline') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($file['orig_name']))
                    ->setHeader('X-Content-Type-Options', 'nosniff')
                    ->setHeader('Cache-Control', 'private, max-age=86400')
                    ->setBody(file_get_contents($file['path']));

            case 'MAIN-SAVE':
                $this->myvehicles->vehicle_save();
                return redirect()->to(site_url('vrp/myvehicles?meaction=MAIN'));

            case 'MAIN-DELETE':
                $this->myvehicles->vehicle_delete();
                return redirect()->to(site_url('vrp/myvehicles?meaction=MAIN'));

            default:
                return redirect()->to(site_url('vrp/myvehicles?meaction=MAIN'));
        }
    }
}
