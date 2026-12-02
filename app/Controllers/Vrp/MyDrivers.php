<?php

namespace App\Controllers\Vrp;

use App\Controllers\BaseController;

// VRP Library - Drivers (family 52)
class MyDrivers extends BaseController
{
    public function __construct()
	{
		$this->request = \Config\Services::request();
        $this->mydrivers = model('App\Models\Vrp\MyDriversModel');
        $this->session = session();
        $this->db = \Config\Database::connect();
        $this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

    public function index() {

        $meaction = $this->request->getPostGet('meaction');

        switch ($meaction) {
            case 'MAIN':
                if (fods_has_access(\Config\AccessCodes::VRPDRIVER_VIEW)) {
                    return view('vrp/drivers/drivers-main', [
                        'rows' => $this->mydrivers->driver_list(),
                        'perms' => [
                            'add' => fods_has_access(\Config\AccessCodes::VRPDRIVER_ADD),
                            'edit' => fods_has_access(\Config\AccessCodes::VRPDRIVER_UPDATE),
                            'delete' => fods_has_access(\Config\AccessCodes::VRPDRIVER_DELETE),
                        ],
                    ]);
                } else {
                    return view('errors/html/access-restricted');
                }

            // this driver's recorded trips (the Trips tab), as JSON
            case 'TRIPS':
                if (!fods_has_access(\Config\AccessCodes::VRPDRIVER_VIEW)) {
                    return $this->response->setStatusCode(403)->setJSON(['error' => 'Access denied']);
                }
                return $this->response->setJSON(model('App\Models\Vrp\MyRequestModel')->trips_for('driver', (int) $this->request->getGet('recid')));

            // audit: the driver's documents (with where they stand) and their rating, as JSON
            case 'DOCS':
            case 'RATING':
                if (!fods_has_access(\Config\AccessCodes::VRPDRIVER_VIEW)) {
                    return $this->response->setStatusCode(403)->setJSON(['error' => 'Access denied']);
                }
                $id = (int) $this->request->getGet('recid');
                return $this->response->setJSON($meaction === 'DOCS' ? $this->mydrivers->docs_for($id) : $this->mydrivers->rating_for($id));

            // add / remove a document: at once, no Save (Drivers Update), JSON
            case 'DOC-UPLOAD':
            case 'DOC-REMOVE':
                $out = $meaction === 'DOC-UPLOAD' ? $this->mydrivers->doc_upload() : $this->mydrivers->doc_remove();
                return $this->response->setStatusCode($out['code'])->setJSON($out['body']);

            // one document's file (inline: the preview), behind the Drivers View code
            case 'DOC-FILE':
                $file = fods_has_access(\Config\AccessCodes::VRPDRIVER_VIEW) ? $this->mydrivers->doc_file($this->request->getGet('id')) : null;
                if ($file === null) {
                    return $this->response->setStatusCode(404)->setBody('Document not found.');
                }
                $ascii = preg_replace('/[^\x20-\x7E]|["\\\\]/', '_', $file['orig_name']);
                return $this->response
                    ->setHeader('Content-Type', $file['mime_type'])
                    ->setHeader('Content-Disposition', ($this->request->getGet('dl') ? 'attachment' : 'inline') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($file['orig_name']))
                    ->setHeader('X-Content-Type-Options', 'nosniff')
                    ->setHeader('Cache-Control', 'private, max-age=86400')
                    ->setBody(file_get_contents($file['path']));

            case 'MAIN-SAVE':
                $this->mydrivers->driver_save();
                return redirect()->to(site_url('vrp/mydrivers?meaction=MAIN'));

            case 'MAIN-DELETE':
                $this->mydrivers->driver_delete();
                return redirect()->to(site_url('vrp/mydrivers?meaction=MAIN'));

            default:
                return redirect()->to(site_url('vrp/mydrivers?meaction=MAIN'));
        }
    }
}
