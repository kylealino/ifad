<?php
echo view('templates/myheader.php', ['pageTitle' => 'Facilities & Equipment']);
$json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<head>
<?= view('vrp/templates/vrp-styles') ?>
</head>
<div class="container-fluid">
    <input type="hidden" id="__siteurl" data-mesiteurl="<?=site_url();?>" />
    <div class="row me-outp-msg mx-0"></div>

    <div class="fods-page-head">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?=site_url('portal');?>"><i class="ti ti-home"></i></a></li>
                    <li class="breadcrumb-item"><a href="#">VRP</a></li>
                    <li class="breadcrumb-item"><a href="#">Library</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Facilities &amp; Equipment</li>
                </ol>
            </nav>
            <h1 class="fods-page-title">Facilities &amp; Equipment</h1>
            <p class="fods-page-sub">The buildings, rooms and equipment that job orders and repair requests are filed on.</p>
        </div>
        <?php if ($perms['add']): ?>
        <div class="fods-page-actions d-flex">
            <button type="button" class="btn btn-fods btn-sm px-3 py-2" id="facAddBtn"><i class="ti ti-plus me-1"></i> Add facility / equipment</button>
        </div>
        <?php endif; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="facTable" data-filter="active">
                <div class="fods-stat-icon tone-green"><i class="ti ti-building"></i></div>
                <div><div class="fods-stat-value" data-card-value="active">0</div><div class="fods-stat-label">In use</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="facTable" data-filter="openjobs">
                <div class="fods-stat-icon tone-amber"><i class="ti ti-tool"></i></div>
                <div><div class="fods-stat-value" data-card-value="openjobs">0</div><div class="fods-stat-label">With open job orders</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="facTable" data-filter="inactive">
                <div class="fods-stat-icon tone-slate"><i class="ti ti-archive"></i></div>
                <div><div class="fods-stat-value" data-card-value="inactive">0</div><div class="fods-stat-label">Not in use</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="facTable" data-filter="all">
                <div class="fods-stat-icon tone-teal"><i class="ti ti-cash"></i></div>
                <div><div class="fods-stat-value" data-card-value="cost">₱0.00</div><div class="fods-stat-label">Maintenance cost (all time)</div></div>
            </button>
        </div>
    </div>

    <div class="fods-card">
        <div class="fods-card-head">
            <div class="fods-filter" id="facTableFilter">
                <button type="button" class="active" data-filter="all">All</button>
                <button type="button" data-filter="active">In use</button>
                <button type="button" data-filter="openjobs">Open job orders</button>
                <button type="button" data-filter="inactive">Not in use</button>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <select class="form-select form-select-sm" id="facCategory" style="width:auto" aria-label="Category"></select>
                <div class="fods-search">
                    <i class="ti ti-search"></i>
                    <input type="search" class="form-control form-control-sm" id="facTableSearch" placeholder="Search name, property no., location...">
                </div>
            </div>
        </div>
        <div class="fods-card-body fods-dt">
            <table id="facTable" class="table fods-table fods-table-stack w-100">
                <thead>
                    <tr>
                        <th>Facility / equipment</th>
                        <th>Location</th>
                        <th class="d-none d-md-table-cell">Job orders</th>
                        <th class="d-none d-lg-table-cell">Maintenance</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div class="modal fade fods-modal fods-flat" id="facModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <form id="facForm" novalidate>
                <div class="modal-header">
                    <div class="d-flex align-items-center" style="min-width:0">
                        <div class="fods-modal-icon tone-amber"><i class="ti ti-building"></i></div>
                        <div style="min-width:0">
                            <h5 class="modal-title text-truncate" id="facTitle">New facility / equipment</h5>
                            <div class="fods-modal-sub" id="facSub">Only those in use can be picked on a job order.</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto ps-3">
                        <button type="button" class="btn btn-sm btn-fods-ghost d-none" id="facHistoryBtn" data-history-module="vrpasset" data-history-recid=""><i class="ti ti-history me-1"></i>History</button>
                        <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="recid" value="">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label" for="asset_code">Property / asset no.</label><input type="text" class="form-control" id="asset_code" maxlength="50"></div>
                        <div class="col-md-8"><label class="form-label req" for="asset_name">Name</label><input type="text" class="form-control" id="asset_name" maxlength="150" placeholder="e.g. Split-type aircon, Conference Room A"></div>
                        <div class="col-md-6"><label class="form-label req" for="category">Category</label><select class="form-select" id="category"></select></div>
                        <div class="col-md-6"><label class="form-label" for="location">Location</label><input type="text" class="form-control" id="location" maxlength="150" placeholder="Building, floor, room"></div>
                        <div class="col-12"><label class="form-label" for="remarks">Remarks</label><input type="text" class="form-control" id="remarks" maxlength="250"></div>
                        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="is_active" checked><label class="form-check-label" for="is_active">In use (job orders can be filed on it)</label></div></div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <div><?php if ($perms['delete']): ?><button type="button" class="btn btn-sm btn-outline-danger d-none" id="facDeleteBtn"><i class="ti ti-trash me-1"></i>Delete</button><?php endif; ?></div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-fods-ghost px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-fods px-4" id="facSaveBtn">Save</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    var __vrp_rows = <?= json_encode($rows, $json) ?>;
    var __vrp_lookups = <?= json_encode($lookups, $json) ?>;
    var __vrp_perms = <?= json_encode($perms) ?>;
</script>
<script src="<?=base_url('assets/vrp/js/vrp-common.js?v=11');?>"></script>
<script src="<?=base_url('assets/vrp/js/myfacilities.js?v=2');?>"></script>
<?php echo view('templates/myfooter.php'); ?>
