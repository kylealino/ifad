<?php
echo view('templates/myheader.php', ['pageTitle' => 'Drivers']);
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
                    <li class="breadcrumb-item active" aria-current="page">Drivers</li>
                </ol>
            </nav>
            <h1 class="fods-page-title">Drivers</h1>
            <p class="fods-page-sub">The drivers who can be assigned to trips: their documents on file, how requesters rated them, and the trips they have driven.</p>
        </div>
        <?php if ($perms['add']): ?>
        <div class="fods-page-actions d-flex">
            <button type="button" class="btn btn-fods btn-sm px-3 py-2" id="drvAddBtn"><i class="ti ti-plus me-1"></i> Add driver</button>
        </div>
        <?php endif; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="drvTable" data-filter="active">
                <div class="fods-stat-icon tone-green"><i class="ti ti-steering-wheel"></i></div>
                <div><div class="fods-stat-value" data-card-value="active">0</div><div class="fods-stat-label">Active drivers</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="drvTable" data-filter="expiring">
                <div class="fods-stat-icon tone-red"><i class="ti ti-id"></i></div>
                <div><div class="fods-stat-value" data-card-value="expiring">0</div><div class="fods-stat-label" data-card-label="expiring">License expiring (60 days)</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="drvTable" data-filter="docs">
                <div class="fods-stat-icon tone-amber"><i class="ti ti-file-certificate"></i></div>
                <div><div class="fods-stat-value" data-card-value="docs">0</div><div class="fods-stat-label">Documents to check</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="drvTable" data-filter="lowrating">
                <div class="fods-stat-icon tone-red"><i class="ti ti-star"></i></div>
                <div><div class="fods-stat-value" data-card-value="lowrating">0</div><div class="fods-stat-label">Rated below 3 stars</div></div>
            </button>
        </div>
    </div>

    <div class="fods-card">
        <div class="fods-card-head">
            <div class="fods-filter" id="drvTableFilter">
                <button type="button" class="active" data-filter="all">All</button>
                <button type="button" data-filter="active">Active</button>
                <button type="button" data-filter="ontrip">On a trip</button>
                <button type="button" data-filter="expiring">License expiring</button>
                <button type="button" data-filter="docs">Documents to check</button>
                <button type="button" data-filter="lowrating">Low rating</button>
                <button type="button" data-filter="inactive">Inactive</button>
            </div>
            <div class="fods-search">
                <i class="ti ti-search"></i>
                <input type="search" class="form-control form-control-sm" id="drvTableSearch" placeholder="Search name, contact, license...">
            </div>
        </div>
        <div class="fods-card-body fods-dt">
            <table id="drvTable" class="table fods-table fods-table-stack w-100">
                <thead>
                    <tr>
                        <th>Driver</th>
                        <th>Status</th>
                        <th class="d-none d-md-table-cell">License</th>
                        <th class="d-none d-md-table-cell">Documents</th>
                        <th class="d-none d-lg-table-cell">Rating</th>
                        <th class="d-none d-lg-table-cell">Trips</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div class="modal fade fods-modal fods-flat" id="drvModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <form id="drvForm" novalidate>
                <div class="modal-header">
                    <div class="d-flex align-items-center" style="min-width:0">
                        <div class="fods-modal-icon tone-indigo"><i class="ti ti-steering-wheel"></i></div>
                        <div style="min-width:0">
                            <h5 class="modal-title text-truncate" id="drvTitle">New driver</h5>
                            <div class="fods-modal-sub" id="drvSub">Only active drivers can be assigned to trips.</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto ps-3">
                        <button type="button" class="btn btn-sm btn-fods-ghost d-none" id="drvHistoryBtn" data-history-module="vrpdriver" data-history-recid=""><i class="ti ti-history me-1"></i>History</button>
                        <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <!-- Details: the record; Trips: its recorded trips (a saved record only) -->
                <ul class="nav fods-tabs" role="tablist">
                    <li class="nav-item"><button class="nav-link active" type="button" data-bs-toggle="tab" data-bs-target="#drvPaneDetails" id="drvTabDetails"><i class="ti ti-file-description"></i>Details</button></li>
                    <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#drvPaneDocs" id="drvTabDocs"><i class="ti ti-file-certificate"></i>Documents<span class="ppmp-tab-amt" id="drvDocCount"></span></button></li>
                    <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#drvPaneRating" id="drvTabRating"><i class="ti ti-star"></i>Rating<span class="ppmp-tab-amt" id="drvRateCount"></span></button></li>
                    <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#drvPaneTrips" id="drvTabTrips"><i class="ti ti-route"></i>Trips<span class="ppmp-tab-amt" id="drvTripCount"></span></button></li>
                </ul>
                <div class="modal-body">
                    <input type="hidden" id="recid" value="">
                    <div class="tab-content">
                    <div class="tab-pane fade show active" id="drvPaneDetails">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label req" for="full_name">Name</label><input type="text" class="form-control" id="full_name" maxlength="150"></div>
                        <div class="col-md-6"><label class="form-label" for="contact_no">Contact no.</label><input type="text" class="form-control" id="contact_no" maxlength="50"></div>
                        <div class="col-md-6"><label class="form-label" for="license_no">License no.</label><input type="text" class="form-control" id="license_no" maxlength="50"></div>
                        <div class="col-md-6"><label class="form-label" for="license_expiry">License expires</label><input type="date" class="form-control" id="license_expiry"></div>
                        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="is_active" checked><label class="form-check-label" for="is_active">Active (can be assigned to trips)</label></div></div>
                    </div>
                    </div>
                    <!-- Documents (audit): where the required ones stand, the upload (Drivers Update), the files -->
                    <div class="tab-pane fade" id="drvPaneDocs">
                        <div class="vrp-comply" id="drvComply"></div>
                        <?php if ($perms['edit']): ?>
                        <div class="vrp-docup" id="drvDocUp">
                            <div class="vrp-docup-title"><i class="ti ti-upload"></i>Add a document</div>
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4"><label class="form-label req" for="doc_type">Document</label><select class="form-select form-select-sm" id="doc_type"></select></div>
                                <div class="col-md-3"><label class="form-label" for="doc_no" id="docNoLabel">Document no.</label><input type="text" class="form-control form-control-sm" id="doc_no" maxlength="80"></div>
                                <div class="col-6 col-md-2"><label class="form-label" for="doc_issued">Issued</label><input type="date" class="form-control form-control-sm" id="doc_issued"></div>
                                <div class="col-6 col-md-3" id="docExpBox"><label class="form-label req" for="doc_expires">Expires</label><input type="date" class="form-control form-control-sm" id="doc_expires"></div>
                                <div class="col-md-7"><label class="form-label req" for="doc_file">File</label><input type="file" class="form-control form-control-sm" id="doc_file" accept="image/*,application/pdf"></div>
                                <div class="col-md-5"><label class="form-label" for="doc_remarks">Remarks</label><input type="text" class="form-control form-control-sm" id="doc_remarks" maxlength="250" placeholder="e.g. Professional, restriction codes 1, 2"></div>
                            </div>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                                <span class="small text-muted">A photo or a PDF, up to 10 MB. It is kept at once (no Save needed). A license also updates the license no. and expiry on Details.</span>
                                <button type="button" class="btn btn-sm btn-fods px-3" id="docUploadBtn"><i class="ti ti-upload me-1"></i>Upload</button>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div id="drvDocs"></div>
                    </div>
                    <!-- Rating: how requesters rated this driver trips (from the trip feedback) -->
                    <div class="tab-pane fade" id="drvPaneRating"><div id="drvRating"></div></div>
                    <div class="tab-pane fade" id="drvPaneTrips"><div id="drvTrips"></div></div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <div><?php if ($perms['delete']): ?><button type="button" class="btn btn-sm btn-outline-danger d-none" id="drvDeleteBtn"><i class="ti ti-trash me-1"></i>Delete</button><?php endif; ?></div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-fods-ghost px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-fods px-4" id="drvSaveBtn">Save</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    var __vrp_rows = <?= json_encode($rows, $json) ?>;
    var __vrp_perms = <?= json_encode($perms) ?>;
</script>
<script src="<?=base_url('assets/vrp/js/vrp-common.js?v=11');?>"></script>
<script src="<?=base_url('assets/vrp/js/mydrivers.js?v=4');?>"></script>
<?php echo view('templates/myfooter.php'); ?>
