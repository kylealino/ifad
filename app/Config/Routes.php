<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

$routes->get('/', 'Home::index');
$routes->add('mylogin-auth', 'MyLogIn::auth');
$routes->add('mylogout', 'MyLogIn::logout');
$routes->get('mydashboard', 'Fods\MyDashboard::index',['filter' => 'myauthuser']);
$routes->get('dashboard/saob-session-data', 'Fods\MyDashboard::getSaobSessionData',['filter' => 'myauthuser']);
$routes->get('mydashboarddev', 'Fods\MyDashboardDev::index',['filter' => 'myauthuser']);

//User Management - User module
$routes->get('myua', 'Fods\MyUserManagement::index',['filter' => 'myauthuser']);
$routes->post('myua', 'Fods\MyUserManagement::index',['filter' => 'myauthuser']);

//My Account (profile dropdown): own details, password, profile picture
$routes->get('myaccount', 'MyAccount::index',['filter' => 'myauthuser']);
$routes->post('myaccount', 'MyAccount::index',['filter' => 'myauthuser']);

//Data-entity - Autocomplete data hovers
$routes->post('mydata-entity', 'Fods\MyDataEntity::index',['filter' => 'myauthuser']);
$routes->get('mydata-entity', 'Fods\MyDataEntity::index',['filter' => 'myauthuser']);

//Maintenance - Payee module
$routes->get('mypayee', 'Fods\MyPayee::index',['filter' => 'myauthuser']);
$routes->post('mypayee', 'Fods\MyPayee::index',['filter' => 'myauthuser']);

//Maintenance - Projects module
$routes->get('myproject', 'Fods\MyProject::index',['filter' => 'myauthuser']);
$routes->post('myproject', 'Fods\MyProject::index',['filter' => 'myauthuser']);

//Maintenance - UACS module
$routes->get('myuacs', 'Fods\MyUACS::index',['filter' => 'myauthuser']);
$routes->post('myuacs', 'Fods\MyUACS::index',['filter' => 'myauthuser']);

//Record history (the History window on each module)
$routes->get('myhistory', 'MyHistory::index',['filter' => 'myauthuser']);

//Administration - Approver Mapping module
$routes->get('myapprovermap', 'Fods\MyApproverMap::index',['filter' => 'myauthuser']);
$routes->post('myapprovermap', 'Fods\MyApproverMap::index',['filter' => 'myauthuser']);

//Budget - Budget Allotment module
$routes->get('mybudgetallotment', 'Fods\MyBudgetAllotment::index',['filter' => 'myauthuser']);
$routes->post('mybudgetallotment', 'Fods\MyBudgetAllotment::index',['filter' => 'myauthuser']);

$routes->get('mybudgetapproval', 'Fods\MyBudgetApproval::index',['filter' => 'myauthuser']);
$routes->post('mybudgetapproval', 'Fods\MyBudgetApproval::index',['filter' => 'myauthuser']);

//File uploading
$routes->post('uploadFile', 'Fods\Upload::index',['filter' => 'myauthuser']);

//OBLIGATIONS - one ORS / BURS page (loads, saves, certifies and prints through myors / myburs)
$routes->get('myobligation', 'Fods\MyObligation::index',['filter' => 'myauthuser']);
$routes->post('myobligation', 'Fods\MyObligation::index',['filter' => 'myauthuser']);

//ORS - ORS module (MAIN redirects to myobligation)
$routes->get('myors', 'Fods\MyOrs::index',['filter' => 'myauthuser']);
$routes->post('myors', 'Fods\MyOrs::index',['filter' => 'myauthuser']);

//ORS - ORS APPROVAL module
$routes->get('myorsapproval', 'Fods\MyOrsApproval::index',['filter' => 'myauthuser']);
$routes->post('myorsapproval', 'Fods\MyOrsApproval::index',['filter' => 'myauthuser']);

//BURS - BURS module
$routes->get('myburs', 'Fods\MyBurs::index',['filter' => 'myauthuser']);
$routes->post('myburs', 'Fods\MyBurs::index',['filter' => 'myauthuser']);

//BURS APPROVAL - BURS certification (Box A / Box B)
$routes->get('mybursapproval', 'Fods\MyBursApproval::index',['filter' => 'myauthuser']);
$routes->post('mybursapproval', 'Fods\MyBursApproval::index',['filter' => 'myauthuser']);

//SAOB - SAOB module
$routes->get('mysaobrpt', 'Fods\MySaobReport::index',['filter' => 'myauthuser']);
$routes->post('mysaobrpt', 'Fods\MySaobReport::index',['filter' => 'myauthuser']);

//PR - PR module
$routes->get('mypr', 'Fods\MyPR::index',['filter' => 'myauthuser']);
$routes->post('mypr', 'Fods\MyPR::index',['filter' => 'myauthuser']);

//PR APPROVAL - Box A requesting office / Box B approval
$routes->get('myprapproval', 'Fods\MyPRApproval::index',['filter' => 'myauthuser']);
$routes->post('myprapproval', 'Fods\MyPRApproval::index',['filter' => 'myauthuser']);

//PO - Purchase Order module (prepared from a PR)
$routes->get('mypo', 'Fods\MyPO::index',['filter' => 'myauthuser']);
$routes->post('mypo', 'Fods\MyPO::index',['filter' => 'myauthuser']);

//PO APPROVAL - Box A accounting / Box B approval
$routes->get('mypoapproval', 'Fods\MyPOApproval::index',['filter' => 'myauthuser']);
$routes->post('mypoapproval', 'Fods\MyPOApproval::index',['filter' => 'myauthuser']);

//PRODUCTS - PRODUCTS module
$routes->get('myproducts', 'Fods\MyProducts::index',['filter' => 'myauthuser']);
$routes->post('myproducts', 'Fods\MyProducts::index',['filter' => 'myauthuser']);

//ABSTRACT - ABSTRACT module
$routes->get('myabstract', 'Fods\MyAbstract::index',['filter' => 'myauthuser']);
$routes->post('myabstract', 'Fods\MyAbstract::index',['filter' => 'myauthuser']);

//PPMP - PPMP module
$routes->get('myppmp', 'Fods\MyPPMP::index',['filter' => 'myauthuser']);
$routes->post('myppmp', 'Fods\MyPPMP::index',['filter' => 'myauthuser']);

//REPORTS
$routes->get('export-csv', 'Fods\MySaobReport::exportCsv',['filter' => 'myauthuser']);
$routes->get('monthly-export-csv', 'Fods\MySaobReport::monthlyExportCsv',['filter' => 'myauthuser']);
$routes->get('saob-export-csv', 'Fods\MySaobReport::saobExportCsv',['filter' => 'myauthuser']);

//ACCOUNTING
//DISBURSEMENT - DISBURSEMENT module
$routes->get('mydisbursement', 'Fods\MyDisbursement::index',['filter' => 'myauthuser']);
$routes->post('mydisbursement', 'Fods\MyDisbursement::index',['filter' => 'myauthuser']);

//DISBURSEMENT APPROVAL - DV certification (Box A / accounting)
$routes->get('mydisbursementapproval', 'Fods\MyDisbursementApproval::index',['filter' => 'myauthuser']);
$routes->post('mydisbursementapproval', 'Fods\MyDisbursementApproval::index',['filter' => 'myauthuser']);

//Cashier
//LDDAP-ADA - LDDAP-ADA module
$routes->get('mylddapada', 'Fods\MyLDDAPADA::index',['filter' => 'myauthuser']);
$routes->post('mylddapada', 'Fods\MyLDDAPADA::index',['filter' => 'myauthuser']);

//LDDAP-ADA APPROVAL
$routes->get('mylddapadaapproval', 'Fods\MyLDDAPADAApproval::index',['filter' => 'myauthuser']);
$routes->post('mylddapadaapproval', 'Fods\MyLDDAPADAApproval::index',['filter' => 'myauthuser']);

//RCI - RCI module
$routes->get('myrci', 'Fods\MyRCI::index',['filter' => 'myauthuser']);
$routes->post('myrci', 'Fods\MyRCI::index',['filter' => 'myauthuser']);

//MESSAGES - chats between users (topbar messages icon)
$routes->get('mymessages', 'MyMessages::index',['filter' => 'myauthuser']);
$routes->post('mymessages', 'MyMessages::index',['filter' => 'myauthuser']);

//ASSISTANT - FODS Assistant: AI chat over FODS data (read-only, follows the user's access)
$routes->get('myassistant', 'Fods\MyAssistant::index',['filter' => 'myauthuser']);
$routes->post('myassistant', 'Fods\MyAssistant::index',['filter' => 'myauthuser']);

//HELPDESK - support tickets (topbar helpdesk icon, beside messages)
$routes->get('myhelpdesk', 'MyHelpdesk::index',['filter' => 'myauthuser']);
$routes->post('myhelpdesk', 'MyHelpdesk::index',['filter' => 'myauthuser']);
$routes->get('mynotifications', 'MyNotifications::index',['filter' => 'myauthuser']);

// SUPPORT - Support Chat System (old, replaced by mymessages)
$routes->get('support', 'Fods\Support::index', ['filter' => 'myauthuser']);
$routes->post('support', 'Fods\Support::index', ['filter' => 'myauthuser']);

//Cashier
//ADA - ADA module
$routes->get('myada', 'Fods\MyADA::index',['filter' => 'myauthuser']);
$routes->post('myada', 'Fods\MyADA::index',['filter' => 'myauthuser']);

//ADA APPROVAL
$routes->get('myadaapproval', 'Fods\MyADAApproval::index',['filter' => 'myauthuser']);
$routes->post('myadaapproval', 'Fods\MyADAApproval::index',['filter' => 'myauthuser']);
//IFAD PORTAL - SYSTEM 3: VRP (Vehicle Request Portal and Job Order / Repair Request System).
// Its pages live under vrp/ (App\Controllers\Vrp), one GET + POST route each. Every
// signed-in user may open VRP (Requests: the whole flow on one page); the Library
// and Records pages check their own access codes.
$routes->group('vrp', ['namespace' => 'App\Controllers\Vrp', 'filter' => 'myauthuser'], static function ($routes) {
    $routes->get('/', static fn () => redirect()->to(site_url('vrp/myrequest?meaction=MAIN')));
    foreach (['myrequest' => 'MyRequest', 'mytracking' => 'MyTracking', 'myvehicles' => 'MyVehicles', 'mydrivers' => 'MyDrivers', 'myfacilities' => 'MyFacilities', 'mymaintenance' => 'MyMaintenance'] as $path => $controller) {
        $routes->get($path, $controller . '::index');
        $routes->post($path, $controller . '::index');
    }
    // the flow's former pages: old links open Requests on the matching card
    foreach (['myapproval' => 'pending', 'myschedule' => 'approved', 'myservice' => 'ongoing'] as $path => $stage) {
        $routes->get($path, 'MyRequest::moved/' . $stage);
    }
});

//IFAD PORTAL - SYSTEM 4: QMIS (Quality Management Information System). Its pages live
// under qmis/ (App\Controllers\Qmis). Every signed-in user reads the QMS documents;
// the QMIS access codes control them. One manual engine (mymanual?type=qm|...).
$routes->group('qmis', ['namespace' => 'App\Controllers\Qmis', 'filter' => 'myauthuser'], static function ($routes) {
    $routes->get('/', static fn () => redirect()->to(site_url('qmis/mymanual?meaction=MAIN&type=qm')));
    $routes->get('mymanual', 'MyManual::index');
    $routes->post('mymanual', 'MyManual::index');
    $routes->get('mydcr', 'MyDcr::index');
    $routes->post('mydcr', 'MyDcr::index');
});

//IFAD PORTAL - the systems a user may open (FODS, SORF, VRP, more to come)
$routes->get('portal', 'Portal::index',['filter' => 'myauthuser']);
$routes->get('portal/(:segment)', 'Portal::soon/$1',['filter' => 'myauthuser']);

//IFAD PORTAL - SYSTEM 2: DOCUMENT REQUEST SYSTEM (SORF). Its pages live under
// sorf/, need a SORF role (sorfaccess) and are CSRF-protected (Config\Filters)
$routes->group('sorf', ['namespace' => 'App\Controllers\Sorf', 'filter' => ['myauthuser', 'sorfaccess']], static function ($routes) {
    $routes->get('/', 'SorfHome::index');
    foreach (['myrequest' => 'MyRequest', 'myapproval' => 'MyApproval', 'myhrrequest' => 'MyHRRequest', 'myhrdoc' => 'MyHRDocument', 'myroles' => 'MyRoles'] as $path => $controller) {
        $routes->get($path, $controller . '::index');
        $routes->post($path, $controller . '::index');
    }
});
