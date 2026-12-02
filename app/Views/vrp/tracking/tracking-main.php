<?php
// VRP - Live Tracking: every vehicle trip around now on one OpenStreetMap map
// (Vrp\MyTracking). No GPS: positions are estimated on each trip's saved road
// route from its scheduled window (vrp-track.js); mytracking.js redraws every
// 30 seconds and reloads the trips every minute.
echo view('templates/myheader.php', ['pageTitle' => 'Live Tracking']);
$json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<head>
<?= view('vrp/templates/vrp-styles') ?>
<style>
.trk-card { background:#fff; border:1px solid var(--fods-border); border-radius:16px; padding:1rem 1.1rem; }
.trk-card.is-big { position:fixed; inset:0; z-index:1080; border-radius:0; overflow:auto; }
.trk-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.6rem; margin-bottom:.75rem; }
.trk-title { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; font-weight:800; letter-spacing:.02em; color:var(--fods-text); }
.trk-count { background:var(--fods-teal); color:#fff; border-radius:999px; padding:.15rem .6rem; font-size:.74rem; font-weight:700; }
.trk-live { font-size:.74rem; color:var(--fods-muted); font-weight:500; }
.trk-live b { color:#dc2626; font-weight:800; }
.trk-live b::before { content:""; display:inline-block; width:8px; height:8px; border-radius:50%; background:#dc2626; margin-right:.3rem; animation:trkPulse 1.6s infinite; }
@keyframes trkPulse { 50% { opacity:.25; } }
@media (prefers-reduced-motion: reduce) { .trk-live b::before { animation:none; } }
.trk-summary { background:#f6f9fa; border:1px solid var(--fods-border); border-radius:12px; padding:.6rem .85rem; font-size:.88rem; margin-bottom:.75rem; }
.trk-pills { display:flex; flex-wrap:wrap; gap:.4rem; margin-bottom:.75rem; }
.trk-pills button { border:1px solid var(--fods-border); background:#fff; border-radius:999px; padding:.35rem .8rem; font-size:.8rem; font-weight:600; color:var(--fods-text); display:inline-flex; align-items:center; gap:.35rem; }
.trk-pills button.active { background:var(--fods-teal); border-color:var(--fods-teal); color:#fff; }
.trk-pills button:disabled { opacity:.45; }
.trk-body { display:grid; grid-template-columns:360px minmax(0, 1fr); gap:.85rem; }
@media (max-width: 991.98px) { .trk-body { grid-template-columns:minmax(0, 1fr); } }
.trk-list { border:1px solid var(--fods-border); border-radius:12px; display:flex; flex-direction:column; min-height:0; }
.trk-list-head { padding:.6rem; border-bottom:1px solid var(--fods-border); }
.trk-list-meta { display:flex; justify-content:space-between; font-size:.74rem; color:var(--fods-muted); padding:.4rem .7rem; border-bottom:1px solid var(--fods-border); }
.trk-list-meta a { color:var(--fods-teal); font-weight:600; text-decoration:none; cursor:pointer; }
.trk-items { overflow-y:auto; flex:1 1 auto; }
.trk-item { display:flex; gap:.55rem; padding:.7rem .7rem .6rem; border-bottom:1px solid #eef1f5; border-left:4px solid transparent; cursor:pointer; }
.trk-item:hover { background:#f9fbfb; }
.trk-item.is-off { opacity:.5; }
.trk-item.is-focus { background:#eef6f6; }
.trk-item input { margin-top:.2rem; }
.trk-ico { flex:0 0 30px; height:30px; border-radius:50%; display:grid; place-items:center; color:#fff; font-size:.95rem; }
.trk-main { flex:1; min-width:0; }
.trk-plate { font-weight:800; color:var(--fods-text); display:flex; justify-content:space-between; gap:.4rem; }
.trk-only { border:1px solid var(--fods-border); background:#fff; border-radius:8px; font-size:.68rem; padding:.05rem .45rem; color:var(--fods-muted); font-weight:600; }
.trk-state { font-size:.82rem; font-weight:700; color:var(--fods-text); }
.trk-sub, .trk-who { font-size:.74rem; color:var(--fods-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.trk-bar { display:flex; align-items:center; gap:.5rem; margin-top:.35rem; font-size:.68rem; color:var(--fods-muted); }
.trk-bar span { flex:1; height:5px; border-radius:3px; background:#eef2f6; overflow:hidden; }
.trk-bar span i { display:block; height:100%; border-radius:3px; }
.trk-maparea { position:relative; }
.trk-showing { position:absolute; top:10px; right:10px; z-index:500; background:#fff; border-radius:999px; box-shadow:0 2px 8px rgba(0,0,0,.2); padding:.3rem .5rem .3rem .8rem; font-size:.8rem; display:flex; align-items:center; gap:.4rem; }
.trk-showing button { border:0; background:none; color:var(--fods-muted); }
.trk-pop table { font-size:.78rem; width:100%; margin-top:.35rem; }
.trk-pop td { padding:.12rem 0; vertical-align:top; }
.trk-pop td:first-child { color:var(--fods-muted); padding-right:.6rem; white-space:nowrap; }
.trk-pop .trk-pop-head { color:#fff; font-weight:800; border-radius:8px; padding:.3rem .6rem; margin-bottom:.35rem; }
.trk-empty { padding:2rem 1rem; text-align:center; color:var(--fods-muted); font-size:.85rem; }
.trk-note { font-size:.74rem; color:var(--fods-muted); margin-top:.5rem; }
</style>
</head>
<div class="container-fluid">
    <input type="hidden" id="__siteurl" data-mesiteurl="<?=site_url();?>" />

    <div class="fods-page-head">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?=site_url('portal');?>"><i class="ti ti-home"></i></a></li>
                    <li class="breadcrumb-item"><a href="#">VRP</a></li>
                    <li class="breadcrumb-item"><a href="#">Records</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Live Tracking</li>
                </ol>
            </nav>
            <h1 class="fods-page-title">Live Tracking</h1>
            <p class="fods-page-sub">Every vehicle trip around now on the map: on the way, at the destination, going back, or about to leave.</p>
        </div>
    </div>

    <div class="trk-card" id="trkCard">
        <div class="trk-head">
            <div class="trk-title">
                <i class="ti ti-map-pin"></i> LIVE VEHICLE TRACKING
                <span class="trk-count" id="trkCount">0 on the road</span>
                <span class="trk-live"><b>LIVE</b> · updated <span id="trkUpdated">—</span></span>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-fods-ghost" id="trkFit"><i class="ti ti-maximize me-1"></i>Show all</button>
                <button type="button" class="btn btn-sm btn-fods-ghost" id="trkRefresh"><i class="ti ti-refresh me-1"></i>Refresh</button>
                <button type="button" class="btn btn-sm btn-fods" id="trkBig"><i class="ti ti-arrows-maximize me-1"></i><span>Big screen</span></button>
            </div>
        </div>

        <div class="trk-summary" id="trkSummary"></div>

        <div class="trk-pills" id="trkPills">
            <button type="button" class="active" data-state="all"><i class="ti ti-car"></i>All vehicles <b data-n="all">0</b></button>
            <button type="button" data-state="on_way"><i class="ti ti-player-play"></i>On the way <b data-n="on_way">0</b></button>
            <button type="button" data-state="at_stop"><i class="ti ti-flag"></i>At the destination <b data-n="at_stop">0</b></button>
            <button type="button" data-state="waiting"><i class="ti ti-hourglass"></i>Waiting to leave <b data-n="waiting">0</b></button>
            <button type="button" data-state="going_back"><i class="ti ti-arrow-back-up"></i>Going back <b data-n="going_back">0</b></button>
            <button type="button" data-state="back"><i class="ti ti-building"></i>Back, to close <b data-n="back">0</b></button>
        </div>

        <div class="trk-body">
            <div class="trk-list" id="trkListBox">
                <div class="trk-list-head">
                    <div class="fods-search w-100">
                        <i class="ti ti-search"></i>
                        <input type="search" class="form-control form-control-sm" id="trkSearch" placeholder="Find a vehicle: plate, driver, destination...">
                    </div>
                </div>
                <div class="trk-list-meta"><span id="trkShown">0 shown</span><span><a id="trkShowAll">Show all</a> · <a id="trkHideAll">Hide all</a></span></div>
                <div class="trk-items" id="trkItems"></div>
            </div>
            <div class="trk-maparea">
                <div id="trkMap" class="vrp-map"></div>
                <div class="trk-showing d-none" id="trkShowing"><span class="trk-showing-dot"></span><span id="trkShowingText"></span><button type="button" id="trkShowingClear" aria-label="Show every vehicle"><i class="ti ti-x"></i></button></div>
                <div class="vrp-legend"><b>How to read:</b><span><i class="l-solid"></i>Road still to drive</span><span><i class="l-dot"></i>Already driven</span><span><i class="ti ti-building"></i> Office</span><span><i class="ti ti-flag"></i> Destination</span></div>
                <div class="trk-note"><i class="ti ti-info-circle me-1"></i>Click a vehicle in the list to follow it, or <b>Only</b> to see just its route. Positions are <b>estimated</b> on each trip's road route from its scheduled time (there is no GPS). The map updates by itself every 30 seconds.</div>
            </div>
        </div>
    </div>
</div>

<script>
    var __vrp_trips = <?= json_encode($trips, $json) ?>;
    var __vrp_now = <?= json_encode($now) ?>;
    var __vrp_office = <?= json_encode($office, $json) ?>;
</script>
<?= view('vrp/templates/vrp-map') ?>
<script src="<?=base_url('assets/vrp/js/mytracking.js?v=2');?>"></script>
<?php echo view('templates/myfooter.php'); ?>
