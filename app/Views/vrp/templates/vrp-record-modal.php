<?php
// VRP record window, the same on every VRP page (VrpCommon.fill fills it):
// progress stepper, details, timeline. Each page passes its own action
// 'panel' (forms in the body) and 'footer' (buttons beside Close).
// 'history' => true shows the History drawer button (VRP staff pages).
?>
<div class="modal fade fods-modal" id="vrpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down vrp-dialog">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <div class="d-flex align-items-center" style="min-width:0">
                    <div class="fods-modal-icon tone-teal" id="vrpModalIcon"><i class="ti ti-car"></i></div>
                    <div style="min-width:0">
                        <h5 class="modal-title text-truncate" id="vrpTitle">Request</h5>
                        <div class="fods-modal-sub" id="vrpSub"></div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 ms-auto ps-3 flex-shrink-0 text-nowrap">
                    <button type="button" class="btn btn-sm btn-fods-ghost" id="vrpPrintBtn"><i class="ti ti-printer me-1"></i>Print</button>
                    <?php if (!empty($history)): ?>
                        <button type="button" class="btn btn-sm btn-fods-ghost" id="vrpHistoryBtn" data-history-module="vrp" data-history-recid=""><i class="ti ti-history me-1"></i>History</button>
                    <?php endif; ?>
                    <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <div class="modal-body" style="background:var(--fods-bg);">
                <div id="vrpBanner" class="alert d-none mb-3"></div>
                <div id="vrpStepper"></div>
                <!-- status timeline, folded: the latest entry on one line; the button opens the
                     whole timeline in place (VrpCommon.fill), so the forms below get the full width -->
                <div class="vrp-tl-bar">
                    <div class="vrp-tl-latest" id="vrpTlLatest"></div>
                    <button type="button" class="btn btn-sm btn-fods-ghost flex-shrink-0" id="vrpTlToggle" aria-expanded="false" aria-controls="vrpTlWrap"></button>
                    <div class="vrp-tl-wrap d-none" id="vrpTlWrap"><div id="vrpTimeline"></div></div>
                </div>
                <?= $panel ?? '' ?>
                <div id="vrpDetail"></div>
            </div>

            <div class="modal-footer justify-content-between">
                <span class="small text-muted" id="vrpFootNote"></span>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-fods-ghost px-3" data-bs-dismiss="modal">Close</button>
                    <?= $footer ?? '' ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Print preview: the request form / trip ticket (myvrprequest?meaction=PRINT) -->
<div class="modal fade fods-modal" id="vrpPrintModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Print preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="vrpPrintFrame" src="about:blank" style="width:100%; height:80vh; border:0;"></iframe>
            </div>
        </div>
    </div>
</div>
