<?php
// QMIS - Document Change Requests: the list (everyone's for DCR staff, else the user's own)
// and the request window (Details / Comments / Seen by), mydcr.js. $rows, $lookups (the
// registers with their forms, offices, units, sections, people), $staff, $approver,
// $open (a request to open), $revise (a register document to request a revision of).
echo view('templates/myheader.php', ['pageTitle' => 'Document Change Requests']);
$json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<head>
<?= view('qmis/templates/qmis-styles') ?>
</head>
<div class="container-fluid">
    <input type="hidden" id="__siteurl" data-mesiteurl="<?=site_url();?>" />
    <div class="row me-outp-msg mx-0"></div>

    <div class="fods-page-head">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?=site_url('portal');?>"><i class="ti ti-home"></i></a></li>
                    <li class="breadcrumb-item"><a href="#">QMIS</a></li>
                    <li class="breadcrumb-item"><a href="#">QM</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Document Change Requests</li>
                </ol>
            </nav>
            <h1 class="fods-page-title">Document Change Requests</h1>
            <p class="fods-page-sub">Request a new controlled document or a revision of one. Once approved, it is written into its register with its file.</p>
        </div>
        <div class="fods-page-actions d-flex">
            <div class="dropdown">
                <button type="button" class="btn btn-fods btn-sm px-3 py-2 dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" id="dcrAddBtn"><i class="ti ti-plus me-1"></i> Add document</button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="dcrAddBtn">
                    <?php foreach ($lookups['types'] as $k => $t): ?>
                    <li><a class="dropdown-item" href="#" data-dcr-new="<?= esc($k, 'attr') ?>"><i class="ti <?= esc($t['icon'], 'attr') ?> me-2 text-muted"></i><?= esc($t['label']) ?></a></li>
                    <?php endforeach; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><span class="dropdown-item-text small text-muted" style="max-width:260px;white-space:normal">To revise a document, open it in its register and click <b>Request change</b>.</span></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="dcrTable" data-filter="pending">
                <div class="fods-stat-icon tone-amber"><i class="ti ti-hourglass"></i></div>
                <div><div class="fods-stat-value" data-card-value="pending">0</div><div class="fods-stat-label">For approval</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="dcrTable" data-filter="disapproved">
                <div class="fods-stat-icon tone-red"><i class="ti ti-arrow-back-up"></i></div>
                <div><div class="fods-stat-value" data-card-value="disapproved">0</div><div class="fods-stat-label">Returned</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="dcrTable" data-filter="approved">
                <div class="fods-stat-icon tone-green"><i class="ti ti-circle-check"></i></div>
                <div><div class="fods-stat-value" data-card-value="approved">0</div><div class="fods-stat-label">Approved</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="dcrTable" data-filter="all">
                <div class="fods-stat-icon tone-teal"><i class="ti ti-file-pencil"></i></div>
                <div><div class="fods-stat-value" data-card-value="all">0</div><div class="fods-stat-label" data-card-label="all">Requests</div></div>
            </button>
        </div>
    </div>

    <div class="fods-card">
        <div class="fods-card-head">
            <div class="fods-filter" id="dcrTableFilter">
                <button type="button" class="active" data-filter="all">All requests</button>
                <button type="button" data-filter="pending">For approval</button>
                <button type="button" data-filter="disapproved">Returned</button>
                <button type="button" data-filter="approved">Approved</button>
                <button type="button" data-filter="new">New</button>
                <button type="button" data-filter="revision">Revision</button>
                <?php if ($staff): ?><button type="button" data-filter="mine">Mine</button><?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <select class="form-select form-select-sm" id="dcrType" style="width:auto;max-width:230px" aria-label="Register"></select>
                <div class="fods-search">
                    <i class="ti ti-search"></i>
                    <input type="search" class="form-control form-control-sm" id="dcrTableSearch" placeholder="Search DCR no., code, subject, file...">
                </div>
            </div>
        </div>
        <div class="fods-card-body fods-dt">
            <table id="dcrTable" class="table fods-table fods-table-stack w-100">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Status</th>
                        <th>Document</th>
                        <th class="d-none d-md-table-cell">Effectivity</th>
                        <th>Rev.</th>
                        <th class="d-none d-lg-table-cell">Document file</th>
                        <th class="d-none d-xl-table-cell">Prepared by</th>
                        <th class="d-none d-md-table-cell">Updated</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- The request window. Modes: new (a new document), revise (a revision of a register
     document), edit (the requester, until approved), view. -->
<div class="modal fade fods-modal fods-flat" id="dcrModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <form id="dcrForm" novalidate>
                <div class="modal-header">
                    <div class="d-flex align-items-center" style="min-width:0">
                        <div class="fods-modal-icon tone-teal" id="dcrIcon"><i class="ti ti-file-pencil"></i></div>
                        <div style="min-width:0">
                            <h5 class="modal-title text-truncate" id="dcrTitle">Document change request</h5>
                            <div class="fods-modal-sub text-truncate" id="dcrSub"></div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto ps-3 flex-shrink-0">
                        <?php if ($approver): ?>
                        <button type="button" class="btn btn-sm btn-outline-danger d-none" id="dcrDisapproveBtn"><i class="ti ti-arrow-back-up me-1"></i>Disapprove</button>
                        <button type="button" class="btn btn-sm btn-fods d-none" id="dcrApproveBtn"><i class="ti ti-check me-1"></i>Approve</button>
                        <?php endif; ?>
                        <?php if ($staff): ?>
                        <button type="button" class="btn btn-sm btn-fods-ghost d-none" id="dcrHistoryBtn" data-history-module="qmsdcr" data-history-recid=""><i class="ti ti-history me-1"></i>History</button>
                        <?php endif; ?>
                        <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <ul class="nav fods-tabs" role="tablist">
                    <li class="nav-item"><button class="nav-link active" type="button" data-bs-toggle="tab" data-bs-target="#dcrPaneDetails" id="dcrTabDetails"><i class="ti ti-file-description"></i>Details</button></li>
                    <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#dcrPaneComments" id="dcrTabComments"><i class="ti ti-messages"></i>Comments<span class="ppmp-tab-amt" id="dcrCommentCount"></span></button></li>
                    <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#dcrPaneSeen" id="dcrTabSeen"><i class="ti ti-eye-check"></i>Seen by<span class="ppmp-tab-amt" id="dcrSeenCount"></span></button></li>
                </ul>
                <div class="modal-body">
                    <div class="tab-content">
                    <div class="tab-pane fade show active" id="dcrPaneDetails">
                        <div class="qm-banner d-none" id="dcrBanner"></div>

                        <section class="fods-fsec">
                            <div class="fods-fsec-head"><h6>Document</h6></div>
                            <div class="row g-3">
                                <div class="col-6 col-md-2"><label class="form-label" for="dcr_type">Type</label><input type="text" class="form-control qm-auto" id="dcr_type" disabled data-always-locked></div>
                                <div class="col-6 col-md-2" data-part="office"><label class="form-label" for="office" data-label="office">Division</label><input type="text" class="form-control" id="office" list="dcrOffices" maxlength="50" autocomplete="off"></div>
                                <div class="col-6 col-md-2" data-part="unit"><label class="form-label" for="unit" data-label="unit">Functional unit</label><input type="text" class="form-control" id="unit" list="dcrUnits" maxlength="30" autocomplete="off"></div>
                                <div class="col-6 col-md-2" data-part="section_no"><label class="form-label" for="section_no" data-label="section_no">Section no.</label><input type="text" class="form-control" id="section_no" maxlength="10" autocomplete="off"></div>
                                <div class="col-6 col-md-2" data-part="subject_no"><label class="form-label" for="subject_no" data-label="subject_no">Subject no.</label><input type="text" class="form-control" id="subject_no" maxlength="10" autocomplete="off"></div>
                                <div class="col-6 col-md-2" data-part="series_no"><label class="form-label" for="series_no">Series no.</label><input type="text" class="form-control" id="series_no" maxlength="10" autocomplete="off"></div>
                                <div class="col-md-5">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <label class="form-label" for="doc_code">Document code</label>
                                        <div class="form-check form-switch m-0 small" id="dcrCustomWrap">
                                            <input class="form-check-input" type="checkbox" id="custom_code">
                                            <label class="form-check-label" for="custom_code">Custom document code</label>
                                        </div>
                                    </div>
                                    <input type="text" class="form-control" id="doc_code" maxlength="100" autocomplete="off">
                                </div>
                                <div class="col-md-7"><label class="form-label" for="section" data-label="section">Section</label><input type="text" class="form-control" id="section" list="dcrSections" maxlength="150" autocomplete="off"></div>
                                <div class="col-12"><label class="form-label req" for="subject">Subject / title</label><input type="text" class="form-control" id="subject" maxlength="250"></div>
                            </div>
                        </section>

                        <section class="fods-fsec">
                            <div class="fods-fsec-head"><h6>Revision</h6></div>
                            <div class="row g-3">
                                <div class="col-6 col-md-3"><label class="form-label" for="request_type">Request status</label><input type="text" class="form-control qm-auto" id="request_type" disabled data-always-locked></div>
                                <div class="col-6 col-md-3"><label class="form-label req" for="effectivity_date">Effectivity date</label><input type="date" class="form-control" id="effectivity_date"></div>
                                <div class="col-6 col-md-2"><label class="form-label" for="revision_no">Revision no.</label><input type="number" class="form-control" id="revision_no" min="0" step="1"></div>
                                <div class="col-6 col-md-2"><label class="form-label" for="last_status">Last revision status</label><input type="text" class="form-control qm-auto" id="last_status" disabled data-always-locked></div>
                                <div class="col-6 col-md-2"><label class="form-label" for="cur_status">Current revision status</label><input type="text" class="form-control qm-auto" id="cur_status" value="Document Change Request" disabled data-always-locked></div>
                                <div class="col-12"><label class="form-label req" for="reason">Reason for request</label><textarea class="form-control" id="reason" rows="2" maxlength="2000"></textarea></div>
                                <div class="col-12"><label class="form-label req" for="details">Details</label><textarea class="form-control" id="details" rows="3" maxlength="4000" placeholder="What changes, and where"></textarea></div>
                            </div>
                        </section>

                        <section class="fods-fsec">
                            <div class="fods-fsec-head"><h6>Documents</h6></div>
                            <div class="row g-3">
                                <div class="col-6 col-md-3"><label class="form-label req" for="page_count">Page count</label><input type="number" class="form-control" id="page_count" min="1" step="1"></div>
                                <div class="col-md-9"><label class="form-label" for="remarks">Remarks</label><input type="text" class="form-control" id="remarks" maxlength="250"></div>
                                <div class="col-12">
                                    <div class="qm-files" id="dcrFiles"></div>
                                    <div id="dcrUpload">
                                        <label class="form-label req" for="dcr_files" id="dcrFilesLabel">Document file</label>
                                        <input type="file" class="form-control" id="dcr_files" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,image/*">
                                        <div class="form-text">The new or revised document: PDF, Word, Excel, PowerPoint or images; up to 20 MB each, 10 at a time.</div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="fods-fsec">
                            <div class="fods-fsec-head"><h6>Prepared by</h6></div>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label req" for="prepared_by">Name</label><input type="text" class="form-control" id="prepared_by" list="dcrPeople" maxlength="150" autocomplete="off"></div>
                                <div class="col-md-3"><label class="form-label" for="prepared_division">Division / office</label><input type="text" class="form-control" id="prepared_division" maxlength="150"></div>
                                <div class="col-md-3"><label class="form-label" for="prepared_designation">Designation</label><input type="text" class="form-control" id="prepared_designation" maxlength="150"></div>
                                <div class="col-md-2"><label class="form-label" for="prepared_at">Date prepared</label><input type="datetime-local" class="form-control" id="prepared_at"></div>
                            </div>
                        </section>

                        <section class="fods-fsec d-none" id="dcrSignSec">
                            <div class="fods-fsec-head"><h6 id="dcrSignHead">Approved by</h6></div>
                            <div id="dcrSign"></div>
                        </section>
                    </div>

                    <div class="tab-pane fade" id="dcrPaneComments">
                        <div class="qm-comments" id="dcrComments"></div>
                        <div class="qm-comment-new">
                            <textarea class="form-control" id="dcrCommentBody" rows="2" maxlength="2000" placeholder="Write a comment (Ctrl+Enter posts it)" data-always-locked></textarea>
                            <div class="text-end mt-2"><button type="button" class="btn btn-sm btn-fods px-3" id="dcrCommentBtn"><i class="ti ti-send me-1"></i>Post comment</button></div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="dcrPaneSeen"><div id="dcrSeen"></div></div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <div><button type="button" class="btn btn-sm btn-outline-danger d-none" id="dcrDeleteBtn"><i class="ti ti-trash me-1"></i>Withdraw request</button></div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-fods-ghost px-3" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-sm btn-fods px-4 d-none" id="dcrSaveBtn">Save request</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- File preview (as in the registers): PDFs and images open here; other files download -->
<div class="modal fade fods-modal" id="dcrDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center" style="min-width:0">
                    <div class="fods-modal-icon tone-red"><i class="ti ti-file-description"></i></div>
                    <div style="min-width:0">
                        <h5 class="modal-title text-truncate" id="dcrDocTitle">Document</h5>
                        <div class="fods-modal-sub text-truncate" id="dcrDocSub"></div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 ms-auto ps-3 flex-shrink-0">
                    <a class="btn btn-sm btn-fods-ghost" id="dcrDocTab" href="#" target="_blank" rel="noopener"><i class="ti ti-external-link me-1"></i>New tab</a>
                    <a class="btn btn-sm btn-fods-ghost" id="dcrDocDownload" href="#"><i class="ti ti-download me-1"></i>Download</a>
                    <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-0 qm-doc-view" id="dcrDocView"></div>
        </div>
    </div>
</div>

<datalist id="dcrOffices"><?php foreach ($lookups['offices'] as $o): ?><option value="<?= esc($o, 'attr') ?>"></option><?php endforeach; ?></datalist>
<datalist id="dcrUnits"><?php foreach ($lookups['units'] as $u): ?><option value="<?= esc($u, 'attr') ?>"></option><?php endforeach; ?></datalist>
<datalist id="dcrSections"><?php foreach ($lookups['sections'] as $s): ?><option value="<?= esc($s, 'attr') ?>"></option><?php endforeach; ?></datalist>
<datalist id="dcrPeople"><?php foreach ($lookups['people'] as $p): ?><option value="<?= esc($p['full_name'], 'attr') ?>"></option><?php endforeach; ?></datalist>

<script>
    var __dcr_rows = <?= json_encode($rows, $json) ?>;
    var __dcr_lookups = <?= json_encode($lookups, $json) ?>;
    var __dcr_perms = <?= json_encode(['staff' => $staff, 'approver' => $approver]) ?>;
    var __dcr_open = <?= (int) $open ?>;
    var __dcr_revise = <?= json_encode($revise, $json) ?>;
    var __dcr_me = <?= json_encode(['username' => (string) session('__xsys_myuserzicas__'), 'full_name' => fods_current_user()['full_name'], 'division' => fods_current_user()['division'], 'position' => fods_current_user()['position']], $json) ?>;
</script>
<script src="<?=base_url('assets/qmis/js/qmis-common.js?v=1');?>"></script>
<script src="<?=base_url('assets/qmis/js/mydcr.js?v=1');?>"></script>
<?php echo view('templates/myfooter.php'); ?>
