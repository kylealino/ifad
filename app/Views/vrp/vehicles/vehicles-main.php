<?php
echo view('templates/myheader.php', ['pageTitle' => 'Vehicles']);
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
                    <li class="breadcrumb-item active" aria-current="page">Vehicles</li>
                </ol>
            </nav>
            <h1 class="fods-page-title">Vehicles</h1>
            <p class="fods-page-sub">The service vehicles that trips are scheduled on: plate, type, seats, odometer and status.</p>
        </div>
        <?php if ($perms['add']): ?>
        <div class="fods-page-actions d-flex">
            <button type="button" class="btn btn-fods btn-sm px-3 py-2" id="vehAddBtn"><i class="ti ti-plus me-1"></i> Add vehicle</button>
        </div>
        <?php endif; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="vehTable" data-filter="available">
                <div class="fods-stat-icon tone-green"><i class="ti ti-car"></i></div>
                <div><div class="fods-stat-value" data-card-value="available">0</div><div class="fods-stat-label" data-card-label="available">Available</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="vehTable" data-filter="maintenance">
                <div class="fods-stat-icon tone-amber"><i class="ti ti-tool"></i></div>
                <div><div class="fods-stat-value" data-card-value="maintenance">0</div><div class="fods-stat-label">Under maintenance</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="vehTable" data-filter="ontrip">
                <div class="fods-stat-icon tone-indigo"><i class="ti ti-route"></i></div>
                <div><div class="fods-stat-value" data-card-value="ontrip">0</div><div class="fods-stat-label">On a trip now</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="vehTable" data-filter="due">
                <div class="fods-stat-icon tone-red"><i class="ti ti-calendar-due"></i></div>
                <div><div class="fods-stat-value" data-card-value="due">0</div><div class="fods-stat-label">Maintenance due (30 days)</div></div>
            </button>
        </div>
    </div>

    <div class="fods-card">
        <div class="fods-card-head">
            <div class="fods-filter" id="vehTableFilter">
                <button type="button" class="active" data-filter="all">All</button>
                <button type="button" data-filter="available">Available</button>
                <button type="button" data-filter="maintenance">Under maintenance</button>
                <button type="button" data-filter="papers">Papers to check</button>
                <button type="button" data-filter="retired">Retired</button>
            </div>
            <div class="fods-search">
                <i class="ti ti-search"></i>
                <input type="search" class="form-control form-control-sm" id="vehTableSearch" placeholder="Search plate, make, type...">
            </div>
        </div>
        <div class="fods-card-body fods-dt">
            <table id="vehTable" class="table fods-table fods-table-stack w-100">
                <thead>
                    <tr>
                        <th>Vehicle</th>
                        <th>Status</th>
                        <th class="d-none d-md-table-cell">Odometer</th>
                        <th class="d-none d-md-table-cell">Papers</th>
                        <th class="d-none d-lg-table-cell">Trips</th>
                        <th class="d-none d-lg-table-cell">Maintenance</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div class="modal fade fods-modal fods-flat" id="vehModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <form id="vehForm" novalidate>
                <div class="modal-header">
                    <div class="d-flex align-items-center" style="min-width:0">
                        <div class="fods-modal-icon tone-teal"><i class="ti ti-car"></i></div>
                        <div style="min-width:0">
                            <h5 class="modal-title text-truncate" id="vehTitle">New vehicle</h5>
                            <div class="fods-modal-sub" id="vehSub">Only available vehicles can be booked for trips.</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto ps-3">
                        <button type="button" class="btn btn-sm btn-fods-ghost d-none" id="vehHistoryBtn" data-history-module="vrpvehicle" data-history-recid=""><i class="ti ti-history me-1"></i>History</button>
                        <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <!-- Details: the record; Trips: its recorded trips (a saved record only) -->
                <ul class="nav fods-tabs" role="tablist">
                    <li class="nav-item"><button class="nav-link active" type="button" data-bs-toggle="tab" data-bs-target="#vehPaneDetails" id="vehTabDetails"><i class="ti ti-file-description"></i>Details</button></li>
                    <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#vehPaneDocs" id="vehTabDocs"><i class="ti ti-file-certificate"></i>Documents<span class="ppmp-tab-amt" id="vehDocCount"></span></button></li>
                    <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#vehPaneCosts" id="vehTabCosts"><i class="ti ti-receipt"></i>Costs</button></li>
                    <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#vehPaneTrips" id="vehTabTrips"><i class="ti ti-route"></i>Trips<span class="ppmp-tab-amt" id="vehTripCount"></span></button></li>
                </ul>
                <div class="modal-body">
                    <input type="hidden" id="recid" value="">
                    <div class="tab-content">
                    <div class="tab-pane fade show active" id="vehPaneDetails">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label req" for="plate_no">Plate no.</label><input type="text" class="form-control text-uppercase" id="plate_no" maxlength="20"></div>
                        <div class="col-md-8"><label class="form-label req" for="vehicle_name">Make / model</label><input type="text" class="form-control" id="vehicle_name" maxlength="100" placeholder="e.g. Toyota Hiace Commuter 2022"></div>
                        <div class="col-md-4"><label class="form-label req" for="vehicle_type">Type</label><select class="form-select" id="vehicle_type"></select></div>
                        <div class="col-6 col-md-4"><label class="form-label" for="seats">Seats</label><input type="number" class="form-control" id="seats" min="0"></div>
                        <div class="col-6 col-md-4"><label class="form-label" for="fuel_type">Fuel</label><select class="form-select" id="fuel_type"></select></div>
                        <div class="col-md-4"><label class="form-label" for="km_per_liter">Fuel efficiency (km per liter)</label><input type="number" class="form-control" id="km_per_liter" min="0" max="99" step="0.1" placeholder="e.g. 9.5"><div class="form-text">Used to estimate the fuel of each trip.</div></div>
                        <div class="col-md-4"><label class="form-label" for="odometer">Odometer (km)</label><input type="number" class="form-control" id="odometer" min="0"></div>
                        <div class="col-md-4"><label class="form-label" for="status">Status</label><select class="form-select" id="status"></select></div>
                        <div class="col-12"><label class="form-label" for="remarks">Remarks</label><input type="text" class="form-control" id="remarks" maxlength="250"></div>
                    </div>
                    </div>
                    <!-- Documents: the papers (CR, OR, insurance, ...) and the stickers / passes that apply,
                         where the required papers stand, the upload (Vehicles Update), the files -->
                    <div class="tab-pane fade" id="vehPaneDocs">
                        <div class="vrp-comply" id="vehComply"></div>
                        <?php if ($perms['edit']): ?>
                        <div class="vrp-docup">
                            <div class="vrp-docup-title"><i class="ti ti-upload"></i>Add a document or sticker</div>
                            <div class="row g-2 align-items-end">
                                <div class="col-md-5"><label class="form-label req" for="vdoc_type">Document or sticker</label><select class="form-select form-select-sm" id="vdoc_type"></select></div>
                                <div class="col-md-4"><label class="form-label" for="vdoc_no" id="vdocNoLabel">Document no.</label><input type="text" class="form-control form-control-sm" id="vdoc_no" maxlength="80"></div>
                                <div class="col-md-3"><label class="form-label" for="vdoc_amount">Amount paid (&#8369;)</label><input type="number" class="form-control form-control-sm" id="vdoc_amount" min="0" step="0.01" placeholder="0.00"></div>
                                <div class="col-6 col-md-3"><label class="form-label" for="vdoc_issued">Issued / paid on</label><input type="date" class="form-control form-control-sm" id="vdoc_issued"></div>
                                <div class="col-6 col-md-3" id="vdocExpBox"><label class="form-label req" for="vdoc_expires">Expires</label><input type="date" class="form-control form-control-sm" id="vdoc_expires"></div>
                                <div class="col-md-6"><label class="form-label" for="vdoc_file" id="vdocFileLabel">File</label><input type="file" class="form-control form-control-sm" id="vdoc_file" accept="image/*,application/pdf"></div>
                                <div class="col-12"><label class="form-label" for="vdoc_remarks">Remarks</label><input type="text" class="form-control form-control-sm" id="vdoc_remarks" maxlength="250" placeholder="e.g. insurer and coverage, where the sticker is placed"></div>
                            </div>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                                <span class="small text-muted" id="vdocHint">A photo or a PDF, up to 10 MB. It is kept at once (no Save needed). The amount paid counts in Costs.</span>
                                <button type="button" class="btn btn-sm btn-fods px-3" id="vdocUploadBtn"><i class="ti ti-upload me-1"></i>Add</button>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div id="vehDocs"></div>
                    </div>
                    <!-- Costs: fuel (closed trips), maintenance records and renewal fees, by year -->
                    <div class="tab-pane fade" id="vehPaneCosts"><div id="vehCosts"></div></div>
                    <div class="tab-pane fade" id="vehPaneTrips"><div id="vehTrips"></div></div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <div><?php if ($perms['delete']): ?><button type="button" class="btn btn-sm btn-outline-danger d-none" id="vehDeleteBtn"><i class="ti ti-trash me-1"></i>Delete</button><?php endif; ?></div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-fods-ghost px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-fods px-4" id="vehSaveBtn">Save</button>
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
<script src="<?=base_url('assets/vrp/js/myvehicles.js?v=5');?>"></script>
<?php echo view('templates/myfooter.php'); ?>
