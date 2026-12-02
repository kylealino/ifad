<?php
echo view('templates/myheader.php', ['pageTitle' => 'Maintenance Records']);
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
                    <li class="breadcrumb-item"><a href="#">Records</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Maintenance Records</li>
                </ol>
            </nav>
            <h1 class="fods-page-title">Maintenance Records</h1>
            <p class="fods-page-sub">Every service done on a vehicle or a facility / equipment, and what is due next. Completed job orders add theirs here.</p>
        </div>
        <div class="fods-page-actions d-flex">
            <select class="form-select form-select-sm fods-year" id="mntYear" aria-label="Year"></select>
            <?php if ($perms['add']): ?>
                <button type="button" class="btn btn-fods btn-sm px-3 py-2" id="mntAddBtn"><i class="ti ti-plus me-1"></i> Add record</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="mntTable" data-filter="all">
                <div class="fods-stat-icon tone-teal"><i class="ti ti-tool"></i></div>
                <div><div class="fods-stat-value" data-card-value="all">0</div><div class="fods-stat-label" data-card-label="all">Services</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="mntTable" data-filter="due">
                <div class="fods-stat-icon tone-red"><i class="ti ti-calendar-due"></i></div>
                <div><div class="fods-stat-value" data-card-value="due">0</div><div class="fods-stat-label" data-card-label="due">Due in 30 days</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="mntTable" data-filter="vehicle">
                <div class="fods-stat-icon tone-indigo"><i class="ti ti-car"></i></div>
                <div><div class="fods-stat-value" data-card-value="vehicle">0</div><div class="fods-stat-label" data-card-label="vehicle">Vehicle services</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="mntTable" data-filter="asset">
                <div class="fods-stat-icon tone-amber"><i class="ti ti-building"></i></div>
                <div><div class="fods-stat-value" data-card-value="asset">0</div><div class="fods-stat-label" data-card-label="asset">Facility / equipment services</div></div>
            </button>
        </div>
    </div>

    <div class="fods-card">
        <div class="fods-card-head">
            <div class="fods-filter" id="mntTableFilter">
                <button type="button" class="active" data-filter="all">All</button>
                <button type="button" data-filter="due">Due in 30 days</button>
                <button type="button" data-filter="vehicle">Vehicles</button>
                <button type="button" data-filter="asset">Facilities &amp; equipment</button>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <select class="form-select form-select-sm" id="mntFor" style="width:auto; max-width:260px" aria-label="Vehicle or facility"></select>
                <div class="fods-search">
                    <i class="ti ti-search"></i>
                    <input type="search" class="form-control form-control-sm" id="mntTableSearch" placeholder="Search service, plate, work done...">
                </div>
            </div>
        </div>
        <div class="fods-card-body fods-dt">
            <table id="mntTable" class="table fods-table fods-table-stack w-100">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Vehicle / facility</th>
                        <th class="d-none d-md-table-cell text-end">Cost</th>
                        <th class="d-none d-lg-table-cell">Next due</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div class="modal fade fods-modal fods-flat" id="mntModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <form id="mntForm" novalidate>
                <div class="modal-header">
                    <div class="d-flex align-items-center" style="min-width:0">
                        <div class="fods-modal-icon tone-green"><i class="ti ti-tool"></i></div>
                        <div style="min-width:0">
                            <h5 class="modal-title text-truncate" id="mntTitle">New maintenance record</h5>
                            <div class="fods-modal-sub" id="mntSub">On a vehicle or on a facility / equipment.</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="recid" value="">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="vehicle_id">Vehicle</label><select class="form-select" id="vehicle_id"></select></div>
                        <div class="col-md-6"><label class="form-label" for="asset_id">Or facility / equipment</label><select class="form-select" id="asset_id"></select></div>
                        <div class="col-md-4"><label class="form-label req" for="service_date">Service date</label><input type="date" class="form-control" id="service_date"></div>
                        <div class="col-md-4"><label class="form-label req" for="service_type">Type of service</label><select class="form-select" id="service_type"></select></div>
                        <div class="col-md-4"><label class="form-label" for="cost">Cost</label><input type="number" class="form-control" id="cost" min="0" step="0.01"></div>
                        <div class="col-12"><label class="form-label" for="description">What was done</label><textarea class="form-control" id="description" rows="3"></textarea></div>
                        <div class="col-md-4"><label class="form-label" for="odometer">Odometer (km)</label><input type="number" class="form-control" id="odometer" min="0"></div>
                        <div class="col-md-8"><label class="form-label" for="performed_by">Done by</label><input type="text" class="form-control" id="performed_by" maxlength="150" placeholder="Shop, technician or contractor"></div>
                        <div class="col-md-6"><label class="form-label" for="next_due_date">Next service due</label><input type="date" class="form-control" id="next_due_date"></div>
                        <div class="col-md-6"><label class="form-label" for="next_due_odometer">Or at odometer (km)</label><input type="number" class="form-control" id="next_due_odometer" min="0"></div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <div><?php if ($perms['delete']): ?><button type="button" class="btn btn-sm btn-outline-danger d-none" id="mntDeleteBtn"><i class="ti ti-trash me-1"></i>Delete</button><?php endif; ?></div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-fods-ghost px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-fods px-4" id="mntSaveBtn">Save</button>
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
    var __vrp_for = <?= json_encode($for, $json) ?>;
</script>
<script src="<?=base_url('assets/vrp/js/vrp-common.js?v=11');?>"></script>
<script src="<?=base_url('assets/vrp/js/mymaintenance.js?v=2');?>"></script>
<?php echo view('templates/myfooter.php'); ?>
