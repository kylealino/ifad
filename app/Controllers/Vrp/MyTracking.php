<?php

namespace App\Controllers\Vrp;

use App\Controllers\BaseController;
use App\Models\Vrp\MyRequestModel;
use App\Models\Vrp\MyRouteModel;

// VRP - Live Tracking: every vehicle trip around now on one OpenStreetMap map, for
// VRP staff (any staff View code). No GPS: each vehicle's position is estimated on
// its saved road route from its scheduled window (vrp-track.js).
class MyTracking extends BaseController
{
    public function __construct()
	{
		$this->request = \Config\Services::request();
        $this->myvrp = model('App\Models\Vrp\MyRequestModel');
        $this->session = session();
        $this->db = \Config\Database::connect();
        $this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

    public function index() {

        $meaction = $this->request->getPostGet('meaction');

        switch ($meaction) {
            // the trips, as JSON (the page refreshes them every minute)
            case 'TRACK-DATA':
                if (!MyRequestModel::is_staff()) {
                    return $this->response->setStatusCode(403)->setJSON(['error' => 'Access denied']);
                }
                return $this->response->setJSON(['now' => date('Y-m-d H:i:s'), 'trips' => $this->myvrp->tracking_rows()]);

            case 'MAIN':
            default:
                if (!MyRequestModel::is_staff()) {
                    return view('errors/html/access-restricted');
                }
                return view('vrp/tracking/tracking-main', [
                    'trips' => $this->myvrp->tracking_rows(),
                    'now' => date('Y-m-d H:i:s'),
                    'office' => MyRouteModel::OFFICE,
                ]);
        }
    }
}
