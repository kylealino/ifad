<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Sidebar menu, in display order. The header renders only the items the
 * signed-in user may open, so adding a module = add one entry here.
 *
 * Item keys:
 *   label  - menu text
 *   icon   - Tabler icon class
 *   route  - first URI segment (also used to highlight the active item)
 *   query  - query string appended to the link ('' for none)
 *   access - null (everyone) or one/several AccessCodes; any one grants it
 *   badge  - optional element id for a live counter
 *   hidden - true: not shown in the sidebar, but still known for page titles,
 *            the access-restricted page and the permissions order (the old
 *            approval pages: approving now happens on each entry page, which
 *            also opens with the module's approval View code)
 */
class Navigation extends BaseConfig
{
    public array $groups = [
        [
            'label' => 'Home',
            'items' => [
                ['label' => 'Dashboard', 'icon' => 'ti-layout-dashboard', 'route' => 'mydashboard', 'query' => '', 'access' => null],            ],
        ],
        [
            'label' => 'Budget',
            'items' => [
                ['label' => 'Budget Allotment', 'icon' => 'ti-wallet', 'route' => 'mybudgetallotment', 'query' => 'meaction=MAIN', 'access' => [AccessCodes::BUDGET_VIEW, AccessCodes::BUDGETAPPROVAL_VIEW]],
                ['label' => 'Budget Approval', 'icon' => 'ti-checklist', 'route' => 'mybudgetapproval', 'query' => '', 'access' => AccessCodes::BUDGETAPPROVAL_VIEW, 'hidden' => true],
            ],
        ],
        [
            'label' => 'Obligations',
            'items' => [
                // One page for both forms; the ORS and BURS rights stay separate
                ['label' => 'ORS / BURS', 'icon' => 'ti-file-invoice', 'route' => 'myobligation', 'query' => 'meaction=MAIN', 'access' => [AccessCodes::ORS_VIEW, AccessCodes::ORSAPPROVAL_VIEW, AccessCodes::BURS_VIEW, AccessCodes::BURSAPPROVAL_VIEW]],
                ['label' => 'ORS Entry', 'icon' => 'ti-file-invoice', 'route' => 'myors', 'query' => 'meaction=MAIN', 'access' => [AccessCodes::ORS_VIEW, AccessCodes::ORSAPPROVAL_VIEW], 'hidden' => true],
                ['label' => 'ORS Approval', 'icon' => 'ti-file-check', 'route' => 'myorsapproval', 'query' => '', 'access' => AccessCodes::ORSAPPROVAL_VIEW, 'hidden' => true],
                ['label' => 'BURS Entry', 'icon' => 'ti-receipt', 'route' => 'myburs', 'query' => 'meaction=MAIN', 'access' => [AccessCodes::BURS_VIEW, AccessCodes::BURSAPPROVAL_VIEW], 'hidden' => true],
                ['label' => 'BURS Approval', 'icon' => 'ti-receipt-2', 'route' => 'mybursapproval', 'query' => '', 'access' => AccessCodes::BURSAPPROVAL_VIEW, 'hidden' => true],
            ],
        ],
        [
            'label' => 'Reports',
            'items' => [
                ['label' => 'SAOB', 'icon' => 'ti-report-analytics', 'route' => 'mysaobrpt', 'query' => 'meaction=MAIN', 'access' => AccessCodes::SAOB_VIEW],
            ],
        ],
        [
            'label' => 'Procurement',
            'items' => [
                ['label' => 'PPMP', 'icon' => 'ti-calendar-stats', 'route' => 'myppmp', 'query' => 'meaction=MAIN', 'access' => [AccessCodes::PPMP_VIEW, AccessCodes::PPMPAPPROVAL_VIEW]],
                ['label' => 'PPMP Approval', 'icon' => 'ti-clipboard-check', 'route' => 'myppmp', 'query' => 'meaction=MAIN', 'access' => AccessCodes::PPMPAPPROVAL_VIEW, 'hidden' => true],
                ['label' => 'Purchase Request', 'icon' => 'ti-shopping-cart', 'route' => 'mypr', 'query' => 'meaction=PR-MAIN', 'access' => [AccessCodes::PR_VIEW, AccessCodes::PRAPPROVAL_VIEW]],
                ['label' => 'PR Approval', 'icon' => 'ti-clipboard-check', 'route' => 'myprapproval', 'query' => '', 'access' => AccessCodes::PRAPPROVAL_VIEW, 'hidden' => true],
                ['label' => 'Purchase Order', 'icon' => 'ti-receipt', 'route' => 'mypo', 'query' => 'meaction=MAIN', 'access' => [AccessCodes::PO_VIEW, AccessCodes::POAPPROVAL_VIEW]],
                ['label' => 'PO Approval', 'icon' => 'ti-file-check', 'route' => 'mypoapproval', 'query' => '', 'access' => AccessCodes::POAPPROVAL_VIEW, 'hidden' => true],
                ['label' => 'Abstract', 'icon' => 'ti-scale', 'route' => 'myabstract', 'query' => 'meaction=MAIN', 'access' => AccessCodes::ABSTRACT_VIEW],
            ],
        ],
        [
            'label' => 'Accounting',
            'items' => [
                ['label' => 'Disbursement', 'icon' => 'ti-file-dollar', 'route' => 'mydisbursement', 'query' => 'meaction=MAIN', 'access' => [AccessCodes::DISBURSEMENT_VIEW, AccessCodes::DISBURSEMENTAPPROVAL_VIEW]],
                ['label' => 'Disbursement Approval', 'icon' => 'ti-file-check', 'route' => 'mydisbursementapproval', 'query' => '', 'access' => AccessCodes::DISBURSEMENTAPPROVAL_VIEW, 'hidden' => true],
            ],
        ],
        [
            'label' => 'Cashier',
            'items' => [
                ['label' => 'LDDAP-ADA', 'icon' => 'ti-building-bank', 'route' => 'mylddapada', 'query' => 'meaction=MAIN', 'access' => [AccessCodes::LDDAPADA_VIEW, AccessCodes::LDDAPADAAPPROVAL_VIEW]],
                ['label' => 'LDDAP-ADA Approval', 'icon' => 'ti-file-certificate', 'route' => 'mylddapadaapproval', 'query' => '', 'access' => AccessCodes::LDDAPADAAPPROVAL_VIEW, 'hidden' => true],
                ['label' => 'ADA', 'icon' => 'ti-credit-card', 'route' => 'myada', 'query' => 'meaction=MAIN', 'access' => [AccessCodes::ADA_VIEW, AccessCodes::ADAAPPROVAL_VIEW]],
                ['label' => 'ADA Approval', 'icon' => 'ti-checks', 'route' => 'myadaapproval', 'query' => '', 'access' => AccessCodes::ADAAPPROVAL_VIEW, 'hidden' => true],
                ['label' => 'RCI', 'icon' => 'ti-receipt-2', 'route' => 'myrci', 'query' => 'meaction=MAIN', 'access' => AccessCodes::RCI_VIEW],
            ],
        ],
        [
            'label' => 'Library',
            'items' => [
                ['label' => 'Payee', 'icon' => 'ti-user-check', 'route' => 'mypayee', 'query' => 'meaction=MAIN', 'access' => AccessCodes::PAYEE_VIEW],
                ['label' => 'Supplies', 'icon' => 'ti-package', 'route' => 'myproducts', 'query' => 'meaction=MAIN', 'access' => AccessCodes::SUPPLIES_VIEW],
                ['label' => 'Projects', 'icon' => 'ti-folders', 'route' => 'myproject', 'query' => 'meaction=MAIN', 'access' => AccessCodes::PROJECT_VIEW],
                ['label' => 'UACS', 'icon' => 'ti-list-numbers', 'route' => 'myuacs', 'query' => 'meaction=MAIN', 'access' => AccessCodes::UACS_VIEW],
                ['label' => 'User Management', 'icon' => 'ti-users', 'route' => 'myua', 'query' => 'meaction=MAIN', 'access' => AccessCodes::USERMGMT_VIEW],
                ['label' => 'Approver Mapping', 'icon' => 'ti-signature', 'route' => 'myapprovermap', 'query' => 'meaction=MAIN', 'access' => AccessCodes::APPROVERMAP_VIEW],
            ],
        ],
    ];

    /**
     * Sidebar of the Document Request System (SORF, IFAD Portal system 2).
     * Item keys:
     *   path  - the page under sorf/ (with its query)
     *   key   - the page's own menu key (each SORF view passes 'nav')
     *   perm  - the SORF permission that shows it (Config\Sorf\Permissions)
     *   count - 'approvals': requests waiting for your "Noted by" signature
     */
    public array $sorf = [
        [
            'label' => 'HR Desk',
            'items' => [
                ['label' => 'All Requests', 'icon' => 'ti-inbox', 'path' => 'myhrrequest', 'key' => 'hr', 'perm' => 'hr.view'],
            ],
        ],
        [
            'label' => 'Requests',
            'items' => [
                ['label' => 'My Requests', 'icon' => 'ti-files', 'path' => 'myrequest', 'key' => 'list', 'perm' => 'request.file'],
                ['label' => 'New Request', 'icon' => 'ti-file-plus', 'path' => 'myrequest?meaction=FORM', 'key' => 'form', 'perm' => 'request.file'],
                ['label' => 'For My Approval', 'icon' => 'ti-writing-sign', 'path' => 'myapproval', 'key' => 'approval', 'perm' => 'request.approve', 'count' => 'approvals'],
            ],
        ],
        [
            'label' => 'Administration',
            'items' => [
                ['label' => 'Roles & Permissions', 'icon' => 'ti-shield-lock', 'path' => 'myroles', 'key' => 'admin', 'perm' => 'admin.roles'],
            ],
        ],
    ];

    /**
     * Sidebar of VRP (Vehicle Request Portal and Job Order / Repair Request
     * System, IFAD Portal system 3), read by ifad_nav('vrp'). Same item keys
     * as $groups (route, query, access: null = everyone signed in), plus
     *   route - the page under vrp/ ('vrp/myrequest')
     *   count - which waiting count to show as a badge (Vrp\MyRequestModel::counts())
     */
    public array $vrp = [
        [
            'label' => 'Requests',
            'items' => [
                // the whole flow on one page: everyone's own requests, staff see all; the
                // badge counts what waits for this user (approve, schedule, close, correct, rate)
                ['label' => 'Requests', 'icon' => 'ti-car', 'route' => 'vrp/myrequest', 'query' => 'meaction=MAIN', 'access' => null, 'count' => 'requests'],
            ],
        ],
        [
            'label' => 'Records',
            'items' => [
                // every vehicle on the road now, on one map (no GPS: positions estimated from the schedule)
                ['label' => 'Live Tracking', 'icon' => 'ti-map-pin', 'route' => 'vrp/mytracking', 'query' => 'meaction=MAIN', 'access' => [AccessCodes::VRPAPPROVAL_VIEW, AccessCodes::VRPSCHEDULE_VIEW, AccessCodes::VRPSERVICE_VIEW, AccessCodes::VRPVEHICLE_VIEW, AccessCodes::VRPDRIVER_VIEW, AccessCodes::VRPFACILITY_VIEW, AccessCodes::VRPMAINT_VIEW]],
                ['label' => 'Maintenance Records', 'icon' => 'ti-tool', 'route' => 'vrp/mymaintenance', 'query' => 'meaction=MAIN', 'access' => AccessCodes::VRPMAINT_VIEW],
            ],
        ],
        [
            // the lists scheduling and job orders pick from, one module each
            'label' => 'Library',
            'items' => [
                ['label' => 'Vehicles', 'icon' => 'ti-car', 'route' => 'vrp/myvehicles', 'query' => 'meaction=MAIN', 'access' => AccessCodes::VRPVEHICLE_VIEW],
                ['label' => 'Drivers', 'icon' => 'ti-steering-wheel', 'route' => 'vrp/mydrivers', 'query' => 'meaction=MAIN', 'access' => AccessCodes::VRPDRIVER_VIEW],
                ['label' => 'Facilities & Equipment', 'icon' => 'ti-building', 'route' => 'vrp/myfacilities', 'query' => 'meaction=MAIN', 'access' => AccessCodes::VRPFACILITY_VIEW],
            ],
        ],
    ];

    /**
     * Sidebar of QMIS (Quality Management Information System, IFAD Portal
     * system 4), read by ifad_nav('qmis'). Same keys as $vrp; a manual page is
     * matched by its ?type= too (one engine, qmis/mymanual, for every manual).
     *   soon - a module still to come: listed (muted, "Soon"), not linked
     * Its groups are the office QMIS's menus (QM, IQA) and fold like them
     * ('collapsible', 'key'): only the group of the current page starts open.
     */
    public array $qmis = [
        [
            'label' => 'QM · Quality Management',
            'key' => 'qm',
            'collapsible' => true,
            'items' => [
                ['label' => 'Quality Manual', 'icon' => 'ti-book-2', 'route' => 'qmis/mymanual', 'query' => 'meaction=MAIN&type=qm', 'access' => null],
                ['label' => 'Procedures Manual', 'icon' => 'ti-list-check', 'route' => 'qmis/mymanual', 'query' => 'meaction=MAIN&type=pm', 'access' => null],
                ['label' => 'Work Instructions Manual', 'icon' => 'ti-clipboard-text', 'route' => 'qmis/mymanual', 'query' => 'meaction=MAIN&type=wi', 'access' => null],
                ['label' => 'Forms Manual', 'icon' => 'ti-forms', 'route' => 'qmis/mymanual', 'query' => 'meaction=MAIN&type=fm', 'access' => null],
                ['label' => 'Functional Objectives', 'icon' => 'ti-target', 'route' => 'qmis/mymanual', 'query' => 'meaction=MAIN&type=fo', 'access' => null],
                ['label' => 'Quality Policy', 'icon' => 'ti-shield-check', 'route' => 'qmis/mymanual', 'query' => 'meaction=MAIN&type=qp', 'access' => null],
                ['label' => 'Mandate', 'icon' => 'ti-flag', 'route' => 'qmis/mymanual', 'query' => 'meaction=MAIN&type=md', 'access' => null],
                ['label' => 'Quality Objectives', 'icon' => 'ti-chart-arrows', 'route' => 'qmis/mymanual', 'query' => 'meaction=MAIN&type=qo', 'access' => null],
                ['label' => 'Master List', 'icon' => 'ti-list-details', 'route' => 'qmis/mymanual', 'query' => 'meaction=MAIN&type=ml', 'access' => null],
                ['label' => 'Document Change Requests', 'icon' => 'ti-file-pencil', 'route' => 'qmis/mydcr', 'query' => 'meaction=MAIN', 'access' => null, 'count' => 'badge'],
            ],
        ],
        [
            'label' => 'IQA · Internal Quality Audit',
            'key' => 'iqa',
            'collapsible' => true,
            'items' => [
                ['label' => 'Audit Plans', 'icon' => 'ti-calendar-stats', 'access' => null, 'soon' => true],
                ['label' => 'Basic Help for Auditors', 'icon' => 'ti-help', 'access' => null, 'soon' => true],
                ['label' => 'NCARs', 'icon' => 'ti-alert-octagon', 'access' => null, 'soon' => true],
                ['label' => 'OFIs', 'icon' => 'ti-bulb', 'access' => null, 'soon' => true],
                ['label' => 'Positive Findings', 'icon' => 'ti-thumb-up', 'access' => null, 'soon' => true],
                ['label' => 'Checklists', 'icon' => 'ti-checklist', 'access' => null, 'soon' => true],
                ['label' => 'Audit Programs', 'icon' => 'ti-report-search', 'access' => null, 'soon' => true],
                ['label' => 'Audit Program DCR', 'icon' => 'ti-file-diff', 'access' => null, 'soon' => true],
                ['label' => 'Checklist Questions', 'icon' => 'ti-question-mark', 'access' => null, 'soon' => true],
            ],
        ],
    ];
}
