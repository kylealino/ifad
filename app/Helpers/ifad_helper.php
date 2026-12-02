<?php

/**
 * IFAD Portal: which systems the signed-in user may open, which one a page
 * belongs to, and that system's sidebar. Systems are listed in Config\Systems.
 * Autoloaded app-wide via Config\Autoload::$helpers.
 */

if (!function_exists('ifad_systems')) {
    /**
     * Every portal system (Config\Systems), in diagram order.
     */
    function ifad_systems(): array
    {
        return config(\Config\Systems::class)->systems;
    }
}

if (!function_exists('ifad_can_open')) {
    /**
     * Whether the signed-in user may open a system:
     *   fods - any FODS access right (their FODS role grants at least one module)
     *   sorf - a SORF role (set in User Management) that opens at least one SORF page
     *   vrp  - everyone signed in (anyone may book a vehicle or file a job order;
     *          the VRP access codes open its staff pages)
     * Systems still coming soon open for nobody.
     */
    function ifad_can_open(string $system): bool
    {
        static $cache = [];
        if (isset($cache[$system])) {
            return $cache[$system];
        }
        if (!session('__xsys_myuserzicas_is_logged__')) {
            return false;
        }
        $open = false;
        try {
            if ($system === 'fods') {
                // VRP codes alone do not open FODS
                $open = count(array_filter(array_keys(fods_user_access_codes()), fn ($c) => !in_array(substr((string) $c, 0, 2), array_merge(\Config\AccessCodes::VRP_FAMILIES, \Config\AccessCodes::QMIS_FAMILIES), true))) > 0;
            } elseif ($system === 'sorf') {
                $open = drf_current_user()['username'] !== '' && drf_home_path() !== null;
            } elseif ($system === 'vrp' || $system === 'qmis') {
                // everyone signed in: VRP (anyone may book a vehicle or file a job order) and
                // QMIS (everyone reads the QMS documents); their access codes open the staff pages
                $open = (string) session('__xsys_myuserzicas__') !== '';
            }
        } catch (\Throwable $e) {
            // a system whose database is down simply does not open
            log_message('error', "IFAD portal ({$system}): " . $e->getMessage());
        }
        return $cache[$system] = $open;
    }
}

if (!function_exists('ifad_open_systems')) {
    /**
     * Keys of the systems the signed-in user may open.
     */
    function ifad_open_systems(): array
    {
        return array_values(array_filter(array_keys(ifad_systems()), 'ifad_can_open'));
    }
}

if (!function_exists('ifad_home')) {
    /**
     * A system's start page for the signed-in user (a path for site_url()).
     */
    function ifad_home(string $system): string
    {
        if ($system === 'fods') {
            return 'mydashboard';
        }
        if ($system === 'sorf') {
            return drf_home_path() ?? 'portal';
        }
        if ($system === 'vrp') {
            return 'vrp/myrequest?meaction=MAIN';
        }
        if ($system === 'qmis') {
            return 'qmis/mymanual?meaction=MAIN&type=qm';
        }
        return 'portal';
    }
}

if (!function_exists('ifad_current_system')) {
    /**
     * The system the current page belongs to: 'sorf' for sorf/..., 'portal'
     * for the portal page, 'fods' for the FODS modules. Shared pages
     * (Messages, Helpdesk, My Account) keep the system the user came from.
     */
    function ifad_current_system(): string
    {
        $first = explode('/', uri_string())[0];
        if ($first === 'sorf') {
            $system = 'sorf';
        } elseif ($first === 'vrp' || $first === 'qmis') {
            $system = $first;
        } elseif ($first === 'portal' || $first === '') {
            return 'portal';
        } elseif (in_array($first, config(\Config\Systems::class)->shared, true)) {
            $last = (string) session('ifad_system');
            return $last !== '' && ifad_can_open($last) ? $last : 'portal';
        } else {
            $system = 'fods';
        }
        // remembered for the shared pages
        if (session('ifad_system') !== $system) {
            session()->set('ifad_system', $system);
        }
        return $system;
    }
}

if (!function_exists('ifad_stage')) {
    /**
     * A system's stage and the words for it, the same on every page:
     *   live        - "Live"
     *   development - "In development": being built here
     *   integration - "Integration in progress": an existing system the
     *                 portal is connecting to (e.g. through its API)
     * Returns ['key', 'label', 'verb' (for sentences: "being built" /
     * "being connected"), 'class' (CSS modifier: is-live / is-dev / is-int)].
     */
    function ifad_stage(array $system): array
    {
        if (($system['status'] ?? '') === 'live') {
            return ['key' => 'live', 'label' => 'Live', 'verb' => 'live', 'class' => 'is-live'];
        }
        if (($system['stage'] ?? '') === 'integration') {
            return ['key' => 'integration', 'label' => 'Integration in progress', 'verb' => 'being connected', 'class' => 'is-int'];
        }
        return ['key' => 'development', 'label' => 'In development', 'verb' => 'being built', 'class' => 'is-dev'];
    }
}

if (!function_exists('ifad_nav')) {
    /**
     * Sidebar groups for a system, in the shape fods_nav() returns:
     * [['label', 'items' => [['label', 'icon', 'url', 'active', 'count'?]]]].
     * $sorfNav is the SORF page's own menu key (its views pass 'nav').
     */
    function ifad_nav(string $system, string $sorfNav = ''): array
    {
        if ($system === 'fods') {
            return fods_nav();
        }

        if ($system === 'sorf') {
            $groups = [];
            foreach (config(\Config\Navigation::class)->sorf as $group) {
                $items = [];
                foreach ($group['items'] as $item) {
                    if (!drf_can($item['perm'])) {
                        continue;
                    }
                    $item['url'] = sorf_url($item['path']);
                    $item['active'] = $item['key'] === $sorfNav;
                    if (($item['count'] ?? '') === 'approvals') {
                        $item['count'] = drf_approval_count();
                    }
                    $items[] = $item;
                }
                if ($items) {
                    $groups[] = ['label' => $group['label'], 'items' => $items];
                }
            }
            return $groups;
        }

        if ($system === 'vrp' || $system === 'qmis') {
            // the page: 'vrp/myrequest' (first two segments); a QMIS manual page also by its ?type=
            $current = implode('/', array_slice(explode('/', uri_string()), 0, 2));
            $counts = null;
            $groups = [];
            $type = (string) service('request')->getGet('type');
            foreach (config(\Config\Navigation::class)->{$system} as $group) {
                $items = [];
                foreach ($group['items'] as $item) {
                    if ($item['access'] !== null && !fods_has_any_access((array) $item['access'])) {
                        continue;
                    }
                    // a module still to come: listed, not linked
                    if (!empty($item['soon'])) {
                        $item['url'] = '';
                        $item['active'] = false;
                        $items[] = $item;
                        continue;
                    }
                    $item['url'] = site_url($item['route']) . ($item['query'] !== '' ? '?' . $item['query'] : '');
                    parse_str($item['query'], $q);
                    $item['active'] = $item['route'] === $current && (!isset($q['type']) || $q['type'] === $type);
                    if (!empty($item['count'])) {
                        try {
                            $counts = $counts ?? model($system === 'vrp' ? 'App\Models\Vrp\MyRequestModel' : 'App\Models\Qmis\MyDcrModel')->counts();
                            $item['count'] = $counts[$item['count']] ?? 0;
                        } catch (\Throwable $e) {
                            log_message('error', strtoupper($system) . ' sidebar badge: ' . $e->getMessage());
                            $item['count'] = 0;
                        }
                    }
                    $items[] = $item;
                }
                if ($items) {
                    // a folding group (QMIS) starts open when it holds the current page
                    $groups[] = ['label' => $group['label'], 'items' => $items, 'key' => $group['key'] ?? '', 'collapsible' => !empty($group['collapsible']),
                        'open' => (bool) array_filter($items, fn ($i) => !empty($i['active']))];
                }
            }
            return $groups;
        }

        // the portal (and shared pages reached from it) has no sidebar
        return [];
    }
}

if (!function_exists('ifad_qmis_role')) {
    /**
     * What the signed-in user does in QMIS, for the header's role line:
     * 'Document Controller' with any Quality Manual code, else 'Reader'.
     */
    function ifad_qmis_role(): string
    {
        return fods_has_any_access([\Config\AccessCodes::QMSMANUAL_ADD, \Config\AccessCodes::QMSMANUAL_UPDATE, \Config\AccessCodes::QMSMANUAL_DELETE, \Config\AccessCodes::QMSPROC_ADD, \Config\AccessCodes::QMSPROC_UPDATE, \Config\AccessCodes::QMSPROC_DELETE, \Config\AccessCodes::QMSWI_ADD, \Config\AccessCodes::QMSWI_UPDATE, \Config\AccessCodes::QMSWI_DELETE, \Config\AccessCodes::QMSFORM_ADD, \Config\AccessCodes::QMSFORM_UPDATE, \Config\AccessCodes::QMSFORM_DELETE, \Config\AccessCodes::QMSFO_ADD, \Config\AccessCodes::QMSFO_UPDATE, \Config\AccessCodes::QMSFO_DELETE, \Config\AccessCodes::QMSQP_ADD, \Config\AccessCodes::QMSQP_UPDATE, \Config\AccessCodes::QMSQP_DELETE, \Config\AccessCodes::QMSMANDATE_ADD, \Config\AccessCodes::QMSMANDATE_UPDATE, \Config\AccessCodes::QMSMANDATE_DELETE, \Config\AccessCodes::QMSQO_ADD, \Config\AccessCodes::QMSQO_UPDATE, \Config\AccessCodes::QMSQO_DELETE, \Config\AccessCodes::QMSML_ADD, \Config\AccessCodes::QMSML_UPDATE, \Config\AccessCodes::QMSML_DELETE, \Config\AccessCodes::QMSDCR_APPROVE]) ? 'Document Controller' : 'Reader';
    }
}

if (!function_exists('ifad_vrp_role')) {
    /**
     * What the signed-in user does in VRP, for the header's role line:
     * the staff pages they can open (Approver, Scheduler, Service, Library),
     * or 'Requester' for everyone else.
     */
    function ifad_vrp_role(): string
    {
        $roles = array_keys(array_filter([
            'Approver' => fods_has_access(\Config\AccessCodes::VRPAPPROVAL_VIEW),
            'Scheduler' => fods_has_access(\Config\AccessCodes::VRPSCHEDULE_VIEW),
            'Service' => fods_has_access(\Config\AccessCodes::VRPSERVICE_VIEW),
            'Library' => fods_has_any_access([\Config\AccessCodes::VRPVEHICLE_VIEW, \Config\AccessCodes::VRPDRIVER_VIEW, \Config\AccessCodes::VRPFACILITY_VIEW, \Config\AccessCodes::VRPMAINT_VIEW]),
        ]));
        return $roles ? implode(', ', $roles) : 'Requester';
    }
}
