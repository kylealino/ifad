<?php
// QMIS - a manual (the Quality Manual first): the document register and the document
// window (Details / Revisions / Seen by), mymanual.js. $type, $def (MyManualModel::TYPES),
// $rows, $lookups, $perms, $open (a recid to open, e.g. after a save).
echo view('templates/myheader.php', ['pageTitle' => $def[1]]);
$json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$controller = $perms['add'] || $perms['edit'] || $perms['delete'];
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
                    <li class="breadcrumb-item active" aria-current="page"><?= esc($def[1]) ?></li>
                </ol>
            </nav>
            <h1 class="fods-page-title"><?= esc($def[1]) ?></h1>
            <p class="fods-page-sub">The controlled documents of the <?= esc($def[1]) ?>, at their current revision. Open one to read it and every earlier revision.</p>
        </div>
        <?php if ($perms['add']): ?>
        <div class="fods-page-actions d-flex">
            <button type="button" class="btn btn-fods btn-sm px-3 py-2" id="qmAddBtn"><i class="ti ti-plus me-1"></i> Add document</button>
        </div>
        <?php endif; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <button type="button" class="fods-stat" data-table="qmTable" data-filter="all">
                <div class="fods-stat-icon tone-teal"><i class="ti <?= esc($def[2]) ?>"></i></div>
                <div><div class="fods-stat-value" data-card-value="all">0</div><div class="fods-stat-label" data-card-label="all">Documents</div></div>
            </button>
        </div>
        <div class="col-6 col-md-4">
            <button type="button" class="fods-stat" data-table="qmTable" data-filter="approved">
                <div class="fods-stat-icon tone-green"><i class="ti ti-circle-check"></i></div>
                <div><div class="fods-stat-value" data-card-value="approved">0</div><div class="fods-stat-label">Approved</div></div>
            </button>
        </div>
        <div class="col-6 col-md-4">
            <button type="button" class="fods-stat" data-table="qmTable" data-filter="thisyear">
                <div class="fods-stat-icon tone-indigo"><i class="ti ti-calendar-time"></i></div>
                <div><div class="fods-stat-value" data-card-value="thisyear">0</div><div class="fods-stat-label">Effective <?= date('Y') ?></div></div>
            </button>
        </div>
    </div>

    <div class="fods-card">
        <div class="fods-card-head">
            <div class="fods-filter" id="qmTableFilter">
                <button type="button" class="active" data-filter="all">All documents</button>
                <button type="button" data-filter="approved">Approved</button>
                <button type="button" data-filter="thisyear">Effective <?= date('Y') ?></button>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <select class="form-select form-select-sm" id="qmYear" style="width:auto" aria-label="Year (effectivity)"></select>
                <select class="form-select form-select-sm" id="qmQuarter" style="width:auto" aria-label="Quarter (effectivity)">
                    <option value="">Every quarter</option><option value="1">Q1 (Jan-Mar)</option><option value="2">Q2 (Apr-Jun)</option><option value="3">Q3 (Jul-Sep)</option><option value="4">Q4 (Oct-Dec)</option>
                </select>
                <select class="form-select form-select-sm" id="qmSection" style="width:auto;max-width:220px" aria-label="Section"></select>
                <div class="fods-search">
                    <i class="ti ti-search"></i>
                    <input type="search" class="form-control form-control-sm" id="qmTableSearch" placeholder="Search code, subject, section, file...">
                </div>
            </div>
        </div>
        <div class="fods-card-body fods-dt">
            <table id="qmTable" class="table fods-table fods-table-stack w-100">
                <thead>
                    <tr>
                        <th>Document</th>
                        <th class="d-none d-md-table-cell">Effectivity</th>
                        <th>Rev.</th>
                        <th class="d-none d-lg-table-cell">Files</th>
                        <th class="d-none d-xl-table-cell">Prepared / approved by</th>
                        <th class="d-none d-md-table-cell">Updated</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- The document window: Details (the form; read-only to readers), Revisions (every
     version with its files), Seen by. Modes: new | view/edit | revise (a new revision). -->
<div class="modal fade fods-modal fods-flat" id="qmModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <form id="qmForm" novalidate>
                <div class="modal-header">
                    <div class="d-flex align-items-center" style="min-width:0">
                        <div class="fods-modal-icon tone-teal"><i class="ti <?= esc($def[2]) ?>"></i></div>
                        <div style="min-width:0">
                            <h5 class="modal-title text-truncate" id="qmTitle">New document</h5>
                            <div class="fods-modal-sub text-truncate" id="qmSub"></div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto ps-3 flex-shrink-0">
                        <a class="btn btn-sm btn-fods-ghost d-none" id="qmChangeBtn" href="#" title="File a Document Change Request for a revision of this document"><i class="ti ti-file-pencil me-1"></i>Request change</a>
                        <?php if ($perms['edit']): ?>
                        <button type="button" class="btn btn-sm btn-fods-ghost d-none" id="qmReviseBtn"><i class="ti ti-versions me-1"></i>New revision</button>
                        <?php endif; ?>
                        <?php if ($controller): ?>
                        <button type="button" class="btn btn-sm btn-fods-ghost d-none" id="qmHistoryBtn" data-history-module="qmsdoc" data-history-recid=""><i class="ti ti-history me-1"></i>History</button>
                        <?php endif; ?>
                        <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <ul class="nav fods-tabs" role="tablist">
                    <li class="nav-item"><button class="nav-link active" type="button" data-bs-toggle="tab" data-bs-target="#qmPaneDetails" id="qmTabDetails"><i class="ti ti-file-description"></i>Details</button></li>
                    <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#qmPaneRevs" id="qmTabRevs"><i class="ti ti-versions"></i>Revisions<span class="ppmp-tab-amt" id="qmRevCount"></span></button></li>
                    <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#qmPaneSeen" id="qmTabSeen"><i class="ti ti-eye-check"></i>Seen by<span class="ppmp-tab-amt" id="qmSeenCount"></span></button></li>
                </ul>
                <div class="modal-body">
                    <input type="hidden" id="recid" value="">
                    <div class="tab-content">
                    <div class="tab-pane fade show active" id="qmPaneDetails">
                        <div class="qm-banner d-none" id="qmBanner"></div>

                        <section class="fods-fsec">
                            <div class="fods-fsec-head"><h6>Document</h6></div>
                            <div class="row g-3">
                                <?php
                                $form = $lookups['form'];
                                $req = fn ($k) => in_array($k, $form['need'], true) ? ' req' : '';
                                $wide = $form['unit'] || $form['series'];   // more parts: narrower fields
                                ?>
                                <div class="col-6 col-md-2"><label class="form-label" for="qm_type">Type</label><input type="text" class="form-control qm-auto" id="qm_type" value="<?= esc($def[0], 'attr') ?>" disabled data-always-locked></div>
                                <div class="col-6 col-md-<?= $wide ? 2 : 4 ?>"><label class="form-label<?= $req('office') ?>" for="office"><?= esc($form['office']) ?></label><input type="text" class="form-control" id="office" list="qmOffices" maxlength="50" autocomplete="off"></div>
                                <?php if ($form['unit']): ?>
                                <div class="col-6 col-md-2"><label class="form-label<?= $req('unit') ?>" for="unit">Functional unit</label><input type="text" class="form-control" id="unit" list="qmUnits" maxlength="30" placeholder="e.g. <?= $form['pattern'] === 'form' ? 'DC' : 'MS' ?>" autocomplete="off"></div>
                                <?php endif; ?>
                                <div class="col-6 col-md-<?= $wide ? 2 : 3 ?>"><label class="form-label<?= $req('section_no') ?>" for="section_no"><?= esc($form['section_no']) ?></label><input type="text" class="form-control" id="section_no" maxlength="10" placeholder="<?= $form['pattern'] === 'form' ? '' : '01' ?>" autocomplete="off"></div>
                                <div class="col-6 col-md-<?= $wide ? 2 : 3 ?>"><label class="form-label<?= $req('subject_no') ?>" for="subject_no"><?= esc($form['subject_no']) ?></label><input type="text" class="form-control" id="subject_no" maxlength="10" placeholder="<?= $form['pattern'] === 'form' ? '001' : '01' ?>" autocomplete="off"></div>
                                <?php if ($form['series']): ?>
                                <div class="col-6 col-md-2"><label class="form-label" for="series_no">Series no.</label><input type="text" class="form-control" id="series_no" maxlength="10" autocomplete="off"></div>
                                <?php endif; ?>
                                <?php if ($form['pattern'] === 'free'): ?>
                                <div class="col-md-5"><label class="form-label" for="doc_code">Document code</label><input type="text" class="form-control" id="doc_code" maxlength="100" placeholder="e.g. <?= $type === 'ml' ? 'ML-DC-001' : 'QM-FNRI 06-02' ?> (blank: built from the fields)" autocomplete="off"></div>
                                <?php else: ?>
                                <div class="col-md-5"><label class="form-label" for="doc_code">Document code</label><input type="text" class="form-control qm-auto" id="doc_code" disabled data-always-locked></div>
                                <?php endif; ?>
                                <div class="col-md-7"><label class="form-label<?= $req('section') ?>" for="section">Section</label><input type="text" class="form-control" id="section" list="qmSections" maxlength="150" placeholder="e.g. USER'S GUIDE" autocomplete="off"></div>
                                <div class="col-12"><label class="form-label req" for="subject">Subject / title</label><input type="text" class="form-control" id="subject" maxlength="250"></div>
                            </div>
                        </section>

                        <section class="fods-fsec">
                            <div class="fods-fsec-head"><h6 id="qmRevHead">Revision</h6></div>
                            <div class="row g-3">
                                <div class="col-6 col-md-3"><label class="form-label" for="request_status">Request status</label><input type="text" class="form-control qm-auto" id="request_status" disabled data-always-locked></div>
                                <div class="col-6 col-md-3"><label class="form-label" for="entry_type">Last revision status</label><input type="text" class="form-control qm-auto" id="entry_type" disabled data-always-locked></div>
                                <div class="col-6 col-md-3"><label class="form-label" for="revision_status">Revision status</label><input type="text" class="form-control qm-auto" id="revision_status" disabled data-always-locked></div>
                                <div class="col-6 col-md-3"><label class="form-label" for="revision_no">Revision no.</label><input type="number" class="form-control" id="revision_no" min="0" step="1"></div>
                                <div class="col-6 col-md-3"><label class="form-label req" for="effectivity_date">Effectivity date</label><input type="date" class="form-control" id="effectivity_date"></div>
                                <div class="col-6 col-md-3"><label class="form-label req" for="page_count">Page count</label><input type="number" class="form-control" id="page_count" min="1" step="1"></div>
                                <div class="col-md-6"><label class="form-label" for="remarks">Remarks</label><input type="text" class="form-control" id="remarks" maxlength="250"></div>
                                <div class="col-12"><label class="form-label req" for="reason" id="qmReasonLabel">Reason for request</label><textarea class="form-control" id="reason" rows="2" maxlength="2000"></textarea></div>
                                <div class="col-12"><label class="form-label" for="details">Details</label><textarea class="form-control" id="details" rows="2" maxlength="4000"></textarea></div>
                            </div>
                        </section>

                        <section class="fods-fsec">
                            <div class="fods-fsec-head"><h6>Document files</h6></div>
                            <div>
                                <div class="qm-files" id="qmFiles"></div>
                                <div class="qm-upload" id="qmUpload">
                                    <label class="form-label" for="qm_files" id="qmFilesLabel">Add files</label>
                                    <input type="file" class="form-control" id="qm_files" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,image/*">
                                    <div class="form-text">PDF, Word, Excel, PowerPoint or images; up to 20 MB each, 10 at a time.</div>
                                </div>
                            </div>
                        </section>

                        <section class="fods-fsec">
                            <div class="fods-fsec-head"><h6>Prepared by</h6></div>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label req" for="prepared_by">Name</label><input type="text" class="form-control" id="prepared_by" list="qmPeople" maxlength="150" autocomplete="off"></div>
                                <div class="col-md-3"><label class="form-label" for="prepared_division">Division / office</label><input type="text" class="form-control" id="prepared_division" maxlength="150"></div>
                                <div class="col-md-3"><label class="form-label" for="prepared_designation">Designation</label><input type="text" class="form-control" id="prepared_designation" maxlength="150"></div>
                                <div class="col-md-2"><label class="form-label" for="prepared_at">Date prepared</label><input type="datetime-local" class="form-control" id="prepared_at"></div>
                            </div>
                        </section>

                        <section class="fods-fsec">
                            <div class="fods-fsec-head"><h6>Approved by</h6></div>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label req" for="approved_by">Name</label><input type="text" class="form-control" id="approved_by" list="qmPeople" maxlength="150" autocomplete="off"></div>
                                <div class="col-md-3"><label class="form-label" for="approved_division">Division / office</label><input type="text" class="form-control" id="approved_division" maxlength="150"></div>
                                <div class="col-md-3"><label class="form-label" for="approved_designation">Designation</label><input type="text" class="form-control" id="approved_designation" maxlength="150"></div>
                                <div class="col-md-2"><label class="form-label" for="approved_at">Date approved</label><input type="datetime-local" class="form-control" id="approved_at"></div>
                            </div>
                        </section>
                    </div>
                    <div class="tab-pane fade" id="qmPaneRevs"><div id="qmRevs"></div></div>
                    <div class="tab-pane fade" id="qmPaneSeen"><div id="qmSeen"></div></div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <div><?php if ($perms['delete']): ?><button type="button" class="btn btn-sm btn-outline-danger d-none" id="qmDeleteBtn"><i class="ti ti-trash me-1"></i>Delete</button><?php endif; ?></div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-fods-ghost px-3" id="qmCancelRevBtn" style="display:none">Cancel revision</button>
                        <button type="button" class="btn btn-sm btn-fods-ghost px-3" data-bs-dismiss="modal" id="qmCloseBtn">Close</button>
                        <button type="submit" class="btn btn-sm btn-fods px-4 d-none" id="qmSaveBtn">Save</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- File preview, as in the other systems (PPMP documents): PDFs and images open here,
     over the page or the document window; other files download (mymanual.js preview) -->
<div class="modal fade fods-modal" id="qmDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center" style="min-width:0">
                    <div class="fods-modal-icon tone-red" id="qmDocIcon"><i class="ti ti-file-description"></i></div>
                    <div style="min-width:0">
                        <h5 class="modal-title text-truncate" id="qmDocTitle">Document</h5>
                        <div class="fods-modal-sub text-truncate" id="qmDocSub"></div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 ms-auto ps-3 flex-shrink-0">
                    <a class="btn btn-sm btn-fods-ghost" id="qmDocTab" href="#" target="_blank" rel="noopener"><i class="ti ti-external-link me-1"></i>New tab</a>
                    <a class="btn btn-sm btn-fods-ghost" id="qmDocDownload" href="#"><i class="ti ti-download me-1"></i>Download</a>
                    <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-0 qm-doc-view" id="qmDocView"></div>
        </div>
    </div>
</div>

<datalist id="qmUnits"><?php foreach ($lookups['units'] as $u): ?><option value="<?= esc($u, 'attr') ?>"></option><?php endforeach; ?></datalist>
<datalist id="qmOffices"><?php foreach ($lookups['offices'] as $o): ?><option value="<?= esc($o, 'attr') ?>"></option><?php endforeach; ?></datalist>
<datalist id="qmSections"><?php foreach ($lookups['sections'] as $s): ?><option value="<?= esc($s['section'], 'attr') ?>"></option><?php endforeach; ?></datalist>
<datalist id="qmPeople"><?php foreach ($lookups['people'] as $p): ?><option value="<?= esc($p['full_name'], 'attr') ?>"></option><?php endforeach; ?></datalist>

<script>
    var __qm_type = <?= json_encode($type) ?>;
    var __qm_def = <?= json_encode(['code' => $def[0], 'label' => $def[1]], $json) ?>;
    var __qm_rows = <?= json_encode($rows, $json) ?>;
    var __qm_lookups = <?= json_encode($lookups, $json) ?>;
    var __qm_perms = <?= json_encode($perms) ?>;
    var __qm_open = <?= (int) $open ?>;
    var __qm_me = <?= json_encode(['full_name' => fods_current_user()['full_name'], 'division' => fods_current_user()['division'], 'position' => fods_current_user()['position']], $json) ?>;
</script>
<script src="<?=base_url('assets/qmis/js/qmis-common.js?v=1');?>"></script>
<script src="<?=base_url('assets/qmis/js/mymanual.js?v=10');?>"></script>
<?php echo view('templates/myfooter.php'); ?>
