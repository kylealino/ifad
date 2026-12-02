<?php

namespace App\Controllers\Fods;

use App\Controllers\BaseController;

class MyDashboard extends BaseController
{
    public function __construct(){
		$this->request = \Config\Services::request();
        $this->mydashboard = model('App\Models\Fods\MyDashboardModel');
        $this->db = \Config\Database::connect();
        $this->session = session();
        $this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

    public function index(){
        if (!session('__xsys_myuserzicas_is_logged__')) {
            return view('MyLogin');
        }
        // FODS figures are for people with a FODS role (IFAD Portal: someone
        // with only another system goes back to the portal)
        if (!ifad_can_open('fods')) {
            session()->setFlashdata('ifad_notice', 'You do not have access to FODS. Ask the administrator for a FODS role.');
            return redirect()->to(site_url('portal'));
        }

        $meaction = $this->request->getPostGet('meaction');

        switch ($meaction) {
            // Drill-down for one payee (loaded into the side panel)
            case 'PAYEE-FLOW':
                $payee = (string) $this->request->getGet('payee');
                return $this->response->setJSON([
                    'payee' => $payee,
                    'obligations' => $payee === '' ? [] : $this->mydashboard->payeeFlow($payee),
                ]);

            // Find a record (the search card at the top): ?q=&type=all|ors|burs|dv|lddapada|rci
            case 'SEARCH':
                $q = trim(mb_substr((string) $this->request->getGet('q'), 0, 100));
                $allowed = \App\Models\Fods\MyDashboardModel::searchTypes();
                $type = (string) $this->request->getGet('type');
                $types = in_array($type, $allowed, true) ? [$type] : $allowed;
                if (mb_strlen($q) < 2 || !$types) {
                    return $this->response->setJSON(['q' => $q, 'results' => new \stdClass()]);
                }
                return $this->response->setJSON([
                    'q' => $q,
                    'results' => $this->mydashboard->search($q, $types, count($types) === 1 ? 25 : 5),
                ]);

            default:
                return $this->loadMainView();
        }
    }

    private function loadMainView() {
        $years = $this->mydashboard->years();
        $year = (int) $this->request->getGet('year');
        $year = in_array($year, $years, true) ? $year : null;

        return view('fods/dashboard/dashboard-main', [
            'years' => $years,
            'year' => $year,
            'summary' => $this->mydashboard->summary($year),
            'monthly' => $this->mydashboard->monthly($year),
            'payees' => $this->mydashboard->payees($year),
            'recent' => $this->mydashboard->recent(8),
            'searchTypes' => \App\Models\Fods\MyDashboardModel::searchTypes(),
        ]);
    }

    public function getSaobSessionData() {
        $session = session();

        $data = [
            'grandtotal_total_project_budget' => $session->get('grandtotal_total_project_budget') ?? 0,
            'grandtotal_todate_grand_total' => $session->get('grandtotal_todate_grand_total') ?? 0,
            'grandtotal_grand_unobligated' => $session->get('grandtotal_grand_unobligated') ?? 0,
            'grandtotal_grand_percentage_minus' => $session->get('grandtotal_grand_percentage_minus') ?? 0,
        ];

        return $this->response->setJSON($data);
    }

}
