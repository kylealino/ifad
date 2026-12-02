<?php

namespace App\Controllers\Vrp;

use App\Controllers\BaseController;
use App\Models\Vrp\MyRequestModel;

// VRP - Requests: the one page of the whole flow. Everyone books a vehicle or
// files a job order / repair request here and follows it; VRP staff see every
// request. Opening a request shows the action for the step it is at, to whoever
// may take it: approve / disapprove (48005), schedule (49003), close from the
// trip ticket (50003); the requester corrects a returned one, cancels, rates.
class MyRequest extends BaseController
{
    public function __construct()
	{
		$this->request = \Config\Services::request();
        $this->myvrp = model('App\Models\Vrp\MyRequestModel');
        $this->myapproval = model('App\Models\Vrp\MyApprovalModel');
        $this->myschedule = model('App\Models\Vrp\MyScheduleModel');
        $this->myservice = model('App\Models\Vrp\MyServiceModel');
        $this->session = session();
        $this->db = \Config\Database::connect();
        $this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

    public function index() {

        $meaction = $this->request->getPostGet('meaction');

        switch ($meaction) {
            case 'MAIN':
                return $this->loadMainView();

            // One request with its timeline and the actions this user may take
            case 'MAIN-LOAD':
                $record = $this->myvrp->request_load($this->request->getGet('recid'));
                if ($record === null) {
                    return $this->response->setStatusCode(404)->setJSON(['error' => 'Request not found']);
                }
                return $this->response->setJSON($record);

            // the requester
            case 'MAIN-SAVE':
                $this->myvrp->request_save();
                return redirect()->to(site_url('vrp/myrequest?meaction=MAIN'));

            case 'MAIN-CANCEL':
                $this->myvrp->request_cancel();
                return redirect()->to(site_url('vrp/myrequest?meaction=MAIN'));

            case 'MAIN-FEEDBACK':
                $this->myvrp->request_feedback();
                return redirect()->to(site_url('vrp/myrequest?meaction=MAIN'));

            // review and approval (48005)
            case 'MAIN-APPROVE':
                $this->myapproval->request_approve();
                return redirect()->to(site_url('vrp/myrequest?meaction=MAIN'));

            case 'MAIN-DISAPPROVE':
                $this->myapproval->request_disapprove();
                return redirect()->to(site_url('vrp/myrequest?meaction=MAIN'));

            // scheduling and assignment (49003)
            case 'SCHEDULE-SAVE':
                $this->myschedule->schedule_save();
                return redirect()->to(site_url('vrp/myrequest?meaction=MAIN'));

            // utilization / service: close from the trip ticket or job order (50003)
            case 'MAIN-CLOSE':
                $this->myservice->service_close();
                return redirect()->to(site_url('vrp/myrequest?meaction=MAIN'));

            // Route picker in the Schedule panel (schedulers only, so the free OpenStreetMap
            // services are not called by everyone): find a place, preview the road route
            case 'GEO-SEARCH':
                if (!fods_has_access(\Config\AccessCodes::VRPSCHEDULE_UPDATE)) {
                    return $this->response->setStatusCode(403)->setJSON(['error' => 'Access denied']);
                }
                return $this->response->setJSON(model('App\Models\Vrp\MyRouteModel')->search((string) $this->request->getGet('q')));

            case 'TRIPLOG-SAVE':
            case 'TRIPLOG-UNDO':
                // a departure / arrival recorded by hand, or the latest one undone (MyTripLogModel)
                $tl = model('App\Models\Vrp\MyTripLogModel');
                $out = $meaction === 'TRIPLOG-SAVE' ? $tl->record() : $tl->undo();
                return $this->response->setStatusCode($out['code'])->setJSON($out['body']);

            case 'GEO-SUGGEST':
                // autocomplete in the route picker (recent places + Photon), see MyRouteModel::suggest
                if (!fods_has_access(\Config\AccessCodes::VRPSCHEDULE_UPDATE)) {
                    return $this->response->setStatusCode(403)->setJSON(['error' => 'Access denied']);
                }
                return $this->response->setJSON(model('App\Models\Vrp\MyRouteModel')->suggest((string) $this->request->getGet('q')));

            case 'ROUTE-PREVIEW':
                if (!fods_has_access(\Config\AccessCodes::VRPSCHEDULE_UPDATE)) {
                    return $this->response->setStatusCode(403)->setJSON(['error' => 'Access denied']);
                }
                $points = \App\Models\Vrp\MyRouteModel::clean_points($this->request->getPost('route_points'));
                if ($points === null) {
                    return $this->response->setStatusCode(422)->setJSON(['error' => 'Pick at least the destination on the map.']);
                }
                $path = \App\Models\Vrp\MyRouteModel::full_path($points, $this->request->getPost('route_return') != '0');
                $route = model('App\Models\Vrp\MyRouteModel')->route($path);
                return $this->response->setJSON(['path' => $path, 'route' => $route]);

            // A fuel receipt kept with a request (photos and PDFs open in the browser)
            case 'RECEIPT-FILE':
                $file = $this->myvrp->receipt_file($this->request->getGet('id'));
                if ($file === null) {
                    return $this->response->setStatusCode(404)->setBody('Receipt not found.');
                }
                // plain-ASCII name for old browsers, the real (UTF-8) name for the rest
                $ascii = preg_replace('/[^\x20-\x7E]|["\\\\]/', '_', $file['orig_name']);
                return $this->response
                    ->setHeader('Content-Type', $file['mime_type'])
                    ->setHeader('Content-Disposition', 'inline; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($file['orig_name']))
                    ->setHeader('X-Content-Type-Options', 'nosniff')
                    ->setHeader('Cache-Control', 'private, max-age=86400')
                    ->setBody(file_get_contents($file['path']));

            // Vehicle request / trip ticket, or job order form (FPDF)
            case 'PRINT':
                $record = $this->myvrp->request_load($this->request->getGet('recid'));
                if ($record === null) {
                    return view('errors/html/access-restricted');
                }
                return view('vrp/request/request-pdf', ['r' => $record]);

            default:
                return redirect()->to(site_url('vrp/myrequest?meaction=MAIN'));
        }
    }

    // vrp/myapproval, myschedule, myservice, mytracking: the pages the flow had
    // before it became one page. Old links and bookmarks land on Requests, on the
    // same record (?recid=) and the matching card.
    public function moved(string $stage = '') {
        $query = ['meaction' => 'MAIN'];
        if ($stage !== '') {
            $query['stage'] = $stage;
        }
        $recid = (string) $this->request->getGet('recid');
        if ($recid !== '') {
            $query['recid'] = $recid;
        }
        return redirect()->to(site_url('vrp/myrequest?' . http_build_query($query)));
    }

    private function loadMainView() {
        $user = fods_current_user();
        $staff = MyRequestModel::is_staff();
        $stage = (string) $this->request->getGet('stage');
        return view('vrp/request/request-main', [
            'rows' => $this->myvrp->request_list(),
            'staff' => $staff,
            // the schedule's vehicle rows (with type, seats, status) also serve the job order form
            'lookups' => $this->myschedule->lookups() + $this->myvrp->form_lookups(),
            'bookings' => $this->myschedule->bookings(),
            'me' => [
                'username' => (string) $this->cuser,
                'full_name' => $user['full_name'],
                'division' => $user['division'],
                'section' => $user['section'],
                'contact_no' => (string) ($user['contact_no'] ?? ''),
            ],
            'perms' => [
                'approve' => fods_has_access(\Config\AccessCodes::VRPAPPROVAL_APPROVE),
                'schedule' => fods_has_access(\Config\AccessCodes::VRPSCHEDULE_UPDATE),
                'close' => fods_has_access(\Config\AccessCodes::VRPSERVICE_UPDATE),
                'history' => $staff,
                // links to Library > Vehicles / Drivers when a list is empty
                'vehicles' => fods_has_access(\Config\AccessCodes::VRPVEHICLE_VIEW),
                'drivers' => fods_has_access(\Config\AccessCodes::VRPDRIVER_VIEW),
            ],
            'open' => (string) $this->request->getGet('recid'),    // ?recid= opens that request
            'new' => (string) $this->request->getGet('new'),       // ?new=vehicle|job opens the form
            'feedback' => ['labels' => MyRequestModel::RATING_LABELS, 'tags' => MyRequestModel::FEEDBACK_TAGS, 'other' => MyRequestModel::OTHER_TAG],
            'office' => \App\Models\Vrp\MyRouteModel::OFFICE,   // where every trip starts (maps)
            'stage' => in_array($stage, ['pending', 'approved', 'ongoing', 'completed', 'disapproved', 'rate'], true) ? $stage : '',
        ]);
    }
}
