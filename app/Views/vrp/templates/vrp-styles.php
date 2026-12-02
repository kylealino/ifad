<style>
/* VRP pages: shared look (record window, stepper, timeline, chips) */
.rev-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(190px, 1fr)); gap:.9rem 1.5rem; }
.rev-field.is-wide { grid-column:1 / -1; }
.rev-field .lbl { font-size:.7rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:var(--fods-muted); margin-bottom:.15rem; }
.rev-field .val { color:var(--fods-text); font-size:.88rem; overflow-wrap:anywhere; white-space:pre-wrap; }
@media (min-width: 1200px) { .vrp-dialog { max-width:min(1200px, calc(100vw - 4rem)); } }

.vrp-type { display:inline-flex; align-items:center; gap:.3rem; padding:.15rem .55rem; border-radius:999px; font-size:.74rem; font-weight:600; white-space:nowrap; }
.vrp-row-icon { flex:0 0 32px; width:32px; height:32px; border-radius:9px; display:grid; place-items:center; font-size:1.05rem; margin-top:.1rem; }

/* Progress: Submitted -> Approved -> Scheduled -> In progress -> Completed -> Feedback */
.vrp-steps { list-style:none; display:flex; margin:0 0 1rem; padding:.85rem 1rem; gap:0; background:#fff; border:1px solid var(--fods-border); border-radius:12px; overflow-x:auto; }
.vrp-steps li { position:relative; flex:1 1 0; min-width:92px; display:flex; flex-direction:column; align-items:center; gap:.35rem; text-align:center; color:var(--fods-muted); font-size:.74rem; }
.vrp-steps li + li::before { content:""; position:absolute; top:15px; right:50%; width:100%; height:2px; background:#e5eaf0; z-index:0; }
.vrp-steps li span { position:relative; z-index:1; width:32px; height:32px; border-radius:50%; display:grid; place-items:center; background:#eef2f6; color:#94a3b8; font-size:1rem; border:2px solid #fff; box-shadow:0 0 0 1px #e5eaf0; }
.vrp-steps li b { font-weight:600; }
.vrp-steps li.is-done span { background:var(--fods-teal); color:#fff; box-shadow:none; }
.vrp-steps li.is-done + li::before, .vrp-steps li.is-done + li.is-done::before { background:var(--fods-teal); }
.vrp-steps li.is-done b { color:var(--fods-text); }
.vrp-steps li.is-now span { background:#fef4e2; color:#b45309; box-shadow:0 0 0 2px #f59e0b; }
.vrp-steps li.is-now b { color:#b45309; }
.vrp-steps li.is-bad span { background:#fdecec; color:#b91c1c; box-shadow:0 0 0 2px #ef4444; }
.vrp-steps li.is-bad b { color:#b91c1c; }
.vrp-steps.is-stopped li:not(.is-done):not(.is-bad) { opacity:.5; }

/* Timeline (newest first) */
.vrp-timeline { list-style:none; margin:0; padding:0; }
.vrp-timeline li { position:relative; display:flex; gap:.7rem; padding-bottom:1rem; }
.vrp-timeline li:not(:last-child)::before { content:""; position:absolute; left:14px; top:30px; bottom:0; width:2px; background:#eef1f5; }
.vrp-tl-dot { flex:0 0 30px; height:30px; border-radius:50%; display:grid; place-items:center; font-size:.9rem; }
/* folded timeline strip under the stepper (vrp-record-modal.php, VrpCommon tlBar) */
.vrp-tl-bar { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem .75rem; background:#fff; border:1px solid var(--fods-border); border-radius:12px; padding:.5rem .75rem; margin:-.25rem 0 1rem; }
.vrp-tl-latest { flex:1; min-width:0; display:flex; align-items:center; gap:.6rem; font-size:.8rem; color:var(--fods-muted); }
.vrp-tl-latest .vrp-tl-dot { flex-basis:26px; height:26px; font-size:.8rem; }
.vrp-tl-line { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.vrp-tl-line small { text-transform:uppercase; letter-spacing:.05em; font-weight:700; font-size:.66rem; }
.vrp-tl-line b { color:var(--fods-text); }
.vrp-tl-wrap { flex:0 0 100%; border-top:1px solid var(--fods-border); padding-top:.85rem; margin-top:.25rem; max-height:320px; overflow-y:auto; }
.vrp-tl-body { min-width:0; flex:1; }
.vrp-tl-head { display:flex; justify-content:space-between; gap:.5rem; font-size:.82rem; }
.vrp-tl-head small { color:var(--fods-muted); white-space:nowrap; font-size:.7rem; }
.vrp-tl-by { font-size:.74rem; color:var(--fods-muted); }
.vrp-tl-text { font-size:.8rem; color:var(--fods-text); margin-top:.2rem; overflow-wrap:anywhere; white-space:pre-wrap; }

/* Action panel at the foot of the record window */
.vrp-panel { border:1px solid var(--fods-border); border-radius:12px; background:#fff; padding:1rem 1.1rem; margin-bottom:1rem; }
.vrp-panel h6 { font-weight:700; margin-bottom:.75rem; display:flex; align-items:center; gap:.4rem; }
/* Rating panel (Share your feedback): five star tiles, a label, issue rows
   with check circles grouped under headings, and the comment */
.vrp-fb .vrp-fb-title { font-weight:700; font-size:1rem; color:var(--fods-text); }
.vrp-fb .vrp-fb-sub { font-size:.8rem; color:var(--fods-muted); margin-bottom:.75rem; }
.vrp-star-pick { display:grid; grid-template-columns:repeat(5, minmax(0, 64px)); gap:.5rem; }
.vrp-star-tile { aspect-ratio:1; border:1.5px solid var(--fods-border); border-radius:14px; background:#fff; display:grid; place-items:center; padding:0; cursor:pointer; transition:transform .12s ease, border-color .12s ease, box-shadow .12s ease; }
.vrp-star-tile svg { width:58%; height:58%; fill:#e2e8f0; stroke:#cbd5e1; stroke-width:1; stroke-linejoin:round; transition:fill .12s ease, stroke .12s ease; }
.vrp-star-tile:hover { transform:translateY(-2px); }
.vrp-star-tile.is-on svg { fill:#f59e0b; stroke:#d97706; }
.vrp-star-pick.is-low .vrp-star-tile.is-on svg { fill:#ef4444; stroke:#dc2626; }
.vrp-star-tile.is-picked { border-color:var(--fods-teal); box-shadow:0 0 0 3px var(--fods-teal-soft); }
.vrp-star-tile:focus-visible { outline:none; box-shadow:0 0 0 3px rgba(15,111,111,.35); }
.vrp-rate-label { font-weight:700; font-size:.92rem; color:var(--fods-muted); margin:.5rem 0 .25rem; min-height:1.4em; }
.vrp-rate-label.is-low { color:#b91c1c; }
.vrp-rate-label.is-mid { color:#b45309; }
.vrp-rate-label.is-high { color:#15803d; }
.vrp-fb-caption { font-size:.7rem; font-weight:700; letter-spacing:.07em; text-transform:uppercase; color:var(--fods-muted); margin:.75rem 0 .35rem; }
.vrp-fb-group { font-size:.74rem; font-weight:700; color:var(--fods-text); margin:.6rem 0 .3rem; display:flex; align-items:center; gap:.35rem; }
.vrp-fb-group .ti { color:var(--fods-muted); }
.vrp-issue { display:flex; align-items:center; gap:.7rem; width:100%; text-align:left; border:1px solid var(--fods-border); background:#fff; border-radius:12px; padding:.6rem .8rem; margin-bottom:.4rem; font-size:.85rem; color:var(--fods-text); cursor:pointer; transition:border-color .12s ease, background .12s ease; }
.vrp-issue:hover { border-color:#c7d0db; }
.vrp-issue .vrp-check { flex:0 0 20px; height:20px; border-radius:50%; border:1.5px solid #94a3b8; display:grid; place-items:center; color:#fff; font-size:.75rem; }
.vrp-issue.is-on { border-color:var(--fods-teal); background:var(--fods-teal-soft); }
.vrp-issue.is-on .vrp-check { background:var(--fods-teal); border-color:var(--fods-teal); }
#rateTags.is-low .vrp-issue.is-on { border-color:#ef4444; background:#fef2f2; }
#rateTags.is-low .vrp-issue.is-on .vrp-check { background:#ef4444; border-color:#ef4444; }
.vrp-issues-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:0 .5rem; }
@media (max-width: 767.98px) { .vrp-issues-grid { grid-template-columns:minmax(0, 1fr); } }
.vrp-fb-label { display:block; font-weight:600; font-size:.85rem; margin:.75rem 0 .35rem; color:var(--fods-text); }
/* stars and reasons shown on a rated request */
.vrp-stars { display:inline-flex; gap:.1rem; vertical-align:middle; }
.vrp-stars svg { width:15px; height:15px; fill:#e2e8f0; }
.vrp-stars svg.is-on { fill:#f59e0b; }
.vrp-tag-list { display:flex; flex-wrap:wrap; gap:.3rem; }
.vrp-tag-list span { border-radius:999px; padding:.15rem .6rem; font-size:.74rem; font-weight:600; background:var(--fods-teal-soft); color:var(--fods-teal); }
.vrp-tag-list.is-low span { background:#fdecec; color:#b91c1c; }
.vrp-rate button:focus-visible { outline:2px solid var(--fods-teal); border-radius:6px; }
.vrp-warn { font-size:.8rem; color:#b45309; background:#fef4e2; border-radius:10px; padding:.5rem .75rem; margin-top:.5rem; }
.vrp-warn.is-bad { color:#b91c1c; background:#fdecec; }

/* Type picker on the request form */
.vrp-kind { display:grid; grid-template-columns:1fr 1fr; gap:.75rem; }
.vrp-kind button { display:flex; align-items:center; gap:.75rem; text-align:left; border:1.5px solid var(--fods-border); background:#fff; border-radius:12px; padding:.85rem 1rem; color:var(--fods-text); }
.vrp-kind button .ti { font-size:1.6rem; }
.vrp-kind button small { display:block; color:var(--fods-muted); font-size:.75rem; }
.vrp-kind button.active { border-color:var(--fods-teal); background:var(--fods-teal-soft); box-shadow:0 0 0 1px var(--fods-teal) inset; }
@media (max-width: 575.98px) { .vrp-kind { grid-template-columns:1fr; } }

/* Schedule board */
.vrp-board-day { margin-bottom:1rem; }
.vrp-board-day h6 { font-size:.74rem; text-transform:uppercase; letter-spacing:.06em; color:var(--fods-muted); font-weight:700; margin:0 0 .5rem; }
.vrp-board-item { display:flex; gap:.75rem; align-items:center; padding:.6rem .8rem; border:1px solid var(--fods-border); border-radius:10px; background:#fff; margin-bottom:.4rem; cursor:pointer; }
.vrp-board-item:hover { border-color:#c7d0db; }
.vrp-board-time { flex:0 0 120px; font-size:.78rem; font-weight:600; color:var(--fods-text); font-variant-numeric:tabular-nums; }
.vrp-board-main { min-width:0; flex:1; font-size:.82rem; }
.vrp-board-main small { color:var(--fods-muted); display:block; }
/* calendar (Requests > Calendar): month / week / day / list */
.vrp-cal-bar { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:.6rem; margin-bottom:.6rem; }
.vrp-cal-nav { display:flex; align-items:center; gap:.3rem; min-width:0; }
.vrp-cal-nav h5 { margin:0 0 0 .5rem; font-size:1.1rem; font-weight:700; color:var(--fods-text); white-space:nowrap; }
.vrp-cal-tools .fods-segment .nav-link { padding:.3rem .8rem; font-size:.8rem; }
.vrp-cal-filters { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem 1rem; margin-bottom:.6rem; font-size:.82rem; }
.vrp-cal-filters .form-select { width:auto; max-width:100%; }
.vrp-cal-sum { display:flex; flex-wrap:wrap; gap:.35rem 1.1rem; font-size:.8rem; color:var(--fods-muted); background:#f7f9fb; border-radius:10px; padding:.45rem .75rem; margin-bottom:.75rem; }
.vrp-cal-sum b { color:var(--fods-text); }
.vrp-cal-sum .is-busy { color:#b45309; } .vrp-cal-sum .is-busy .ti { margin-right:.2rem; }
/* event colours: type, then state */
.vrp-cal-ev, .vrp-cal-key { --c-fg:var(--fods-teal); --c-bg:var(--fods-teal-soft); }
.t-job.vrp-cal-ev, .vrp-cal-key.t-job { --c-fg:#4f46e5; --c-bg:#eef0ff; }
.k-live.vrp-cal-ev, .vrp-cal-key.k-live { --c-fg:#b45309; --c-bg:#fef4e2; }
.k-done.vrp-cal-ev, .vrp-cal-key.k-done { --c-fg:#15803d; --c-bg:#e8f6ee; }
.vrp-cal-ev { display:flex; gap:.3rem; align-items:baseline; font-size:.7rem; line-height:1.35; padding:.1rem .35rem; margin-top:2px; border-radius:5px; background:var(--c-bg); color:var(--c-fg); border-left:3px solid var(--c-fg); cursor:pointer; overflow:hidden; white-space:nowrap; }
.vrp-cal-ev:hover { filter:brightness(.96); }
.vrp-cal-ev.k-asked { background:#fff; border:1px dashed var(--c-fg); border-left:3px dashed var(--c-fg); }
.vrp-cal-ok { color:#15803d; flex-shrink:0; font-size:.8rem; margin-right:.1rem; vertical-align:-1px; }
.vrp-cal-sum .is-done { color:#15803d; } .vrp-cal-sum .is-done .ti { margin-right:.2rem; } .vrp-cal-sum .is-done b { color:#15803d; }
.vrp-cal-t { font-weight:700; flex-shrink:0; font-variant-numeric:tabular-nums; }
.vrp-cal-n { overflow:hidden; text-overflow:ellipsis; color:var(--fods-text); }
.vrp-cal-key { display:inline-block; width:14px; height:10px; border-radius:3px; background:var(--c-bg); border-left:3px solid var(--c-fg); margin-right:.35rem; vertical-align:-1px; }
.vrp-cal-key.k-asked { background:#fff; border:1px dashed var(--c-fg); }
.vrp-cal-legend { display:flex; flex-wrap:wrap; gap:.3rem 1.1rem; margin-top:.75rem; font-size:.74rem; color:var(--fods-muted); }
/* month */
.vrp-cal-month { border:1px solid var(--fods-border); border-radius:12px; overflow:hidden; }
.vrp-cal-dow, .vrp-cal-grid { display:grid; grid-template-columns:repeat(7, minmax(0, 1fr)); }
.vrp-cal-dow div { font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--fods-muted); padding:.4rem .5rem; background:#f7f9fb; border-bottom:1px solid var(--fods-border); }
.vrp-cal-cell { min-height:112px; padding:.3rem .35rem .4rem; border-right:1px solid #edf1f5; border-bottom:1px solid #edf1f5; background:#fff; min-width:0; }
.vrp-cal-cell:nth-child(7n) { border-right:0; }
.vrp-cal-cell.is-weekend { background:#fbfcfd; }
.vrp-cal-cell.is-out { background:#f8fafc; } .vrp-cal-cell.is-out .vrp-cal-dnum { color:#b6c0cc; } .vrp-cal-cell.is-out .vrp-cal-ev { opacity:.6; }
.vrp-cal-dhead { display:flex; align-items:center; justify-content:space-between; }
.vrp-cal-dnum { border:0; background:none; padding:0; width:26px; height:26px; border-radius:50%; font-size:.8rem; font-weight:700; color:var(--fods-text); }
.vrp-cal-dnum:hover { background:var(--fods-teal-soft); color:var(--fods-teal); }
.vrp-cal-cell.is-today .vrp-cal-dnum { background:var(--fods-teal); color:#fff; }
.vrp-cal-count { font-size:.64rem; font-weight:700; color:var(--fods-muted); background:#eef1f5; border-radius:999px; padding:0 .4rem; }
.vrp-cal-more { border:0; background:none; padding:.1rem .2rem; margin-top:2px; font-size:.7rem; font-weight:700; color:var(--fods-teal); }
.vrp-cal-more:hover { text-decoration:underline; }
/* week / day */
.vrp-cal-time { border:1px solid var(--fods-border); border-radius:12px; overflow-x:auto; overflow-y:hidden; }
.vrp-cal-thead, .vrp-cal-tbody { display:grid; grid-template-columns:62px repeat(7, minmax(92px, 1fr)); min-width:720px; }
.vrp-cal-time.is-day .vrp-cal-thead, .vrp-cal-time.is-day .vrp-cal-tbody { grid-template-columns:62px minmax(0, 1fr); min-width:0; }
.vrp-cal-thead { background:#f7f9fb; border-bottom:1px solid var(--fods-border); }
.vrp-cal-tday { border:0; background:none; padding:.35rem 0; display:flex; flex-direction:column; align-items:center; line-height:1.15; color:var(--fods-text); }
.vrp-cal-tday small { font-size:.64rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--fods-muted); }
.vrp-cal-tday b { font-size:1rem; width:30px; height:30px; display:grid; place-items:center; border-radius:50%; }
.vrp-cal-tday:hover b { background:var(--fods-teal-soft); color:var(--fods-teal); }
.vrp-cal-tday.is-today b { background:var(--fods-teal); color:#fff; }
.vrp-cal-hours div { position:relative; border-top:1px solid transparent; }
.vrp-cal-hours span { position:absolute; top:-.55rem; right:.45rem; font-size:.64rem; color:var(--fods-muted); white-space:nowrap; }
.vrp-cal-hours div:first-child span { top:.15rem; }
.vrp-cal-col { position:relative; border-left:1px solid #edf1f5; }
.vrp-cal-col.is-today { background:#fbfefe; }
.vrp-cal-slot { position:absolute; left:0; right:0; border-top:1px solid #edf1f5; }
.vrp-cal-ev.is-block { position:absolute; flex-direction:column; align-items:stretch; gap:0; margin:0; padding:.2rem .4rem; white-space:normal; z-index:1; box-shadow:0 1px 2px rgba(16,24,40,.06); }
.vrp-cal-ev.is-block > span { display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; line-height:1.3; }
.vrp-cal-ev.is-group { cursor:pointer; }
.vrp-cal-gi { display:block; font-size:.66rem; color:var(--fods-text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; padding-left:.45rem; position:relative; }
.vrp-cal-gi::before { content:""; position:absolute; left:0; top:.45em; width:5px; height:5px; border-radius:50%; background:var(--fods-teal); }
.vrp-cal-gi.t-job::before { background:#4f46e5; } .vrp-cal-gi.k-live::before { background:#b45309; } .vrp-cal-gi.k-done::before { background:#15803d; } .vrp-cal-gi.k-asked::before { background:#fff; border:1px dashed #64748b; }
.vrp-cal-ev.is-block:hover { z-index:3; box-shadow:0 4px 12px rgba(16,24,40,.14); }
.vrp-cal-w { font-size:.66rem; color:var(--fods-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.vrp-cal-time.is-day .vrp-cal-ev.is-block { font-size:.76rem; }
.vrp-cal-now { position:absolute; left:0; right:0; height:2px; background:#dc2626; z-index:2; pointer-events:none; }
.vrp-cal-now::before { content:""; position:absolute; left:-4px; top:-3px; width:8px; height:8px; border-radius:50%; background:#dc2626; }
/* list */
.vrp-board-item.is-asked { border-style:dashed; }
.vrp-cal-st { flex-shrink:0; font-size:.68rem; font-weight:700; padding:.1rem .5rem; border-radius:999px; background:var(--fods-teal-soft); color:var(--fods-teal); }
.vrp-cal-st.k-live { background:#fef4e2; color:#b45309; } .vrp-cal-st.k-done { background:#e8f6ee; color:#15803d; } .vrp-cal-st.k-asked { background:#fff; color:#b45309; border:1px dashed #e8b46b; }
@media (max-width: 575.98px) {
  .vrp-cal-cell { min-height:64px; padding:.2rem; }
  .vrp-cal-ev:not(.is-block) { height:6px; padding:0; margin-top:3px; border-left-width:0; }
  .vrp-cal-ev:not(.is-block) span { display:none; }
  .vrp-cal-more { font-size:.62rem; }
  .vrp-cal-st { display:none; }
}

.vrp-auto { background:#f1f6f6 !important; color:var(--fods-teal) !important; font-weight:700; border-color:transparent !important; }
.vrp-receipts { display:flex; flex-wrap:wrap; gap:.4rem; }
.vrp-receipts a { display:inline-flex; align-items:center; gap:.35rem; padding:.25rem .6rem; border:1px solid var(--fods-border); border-radius:999px; font-size:.78rem; color:var(--fods-text); text-decoration:none; background:#fff; }
.vrp-receipts a:hover { border-color:var(--fods-teal); color:var(--fods-teal); }

/* Trips tab (Library > Vehicles / Drivers): summary tiles, pills, the trip table */
.vrp-trip-tiles { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:.6rem; margin-bottom:.9rem; }
@media (max-width: 767.98px) { .vrp-trip-tiles { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
.vrp-trip-tile { border:1px solid var(--fods-border); border-radius:12px; padding:.6rem .8rem; background:#fff; }
.vrp-trip-tile .lbl { font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--fods-muted); }
.vrp-trip-tile .val { font-size:1.15rem; font-weight:700; color:var(--fods-text); font-variant-numeric:tabular-nums; }
.vrp-trip-tile .sub { font-size:.74rem; color:var(--fods-muted); }
.vrp-trips-wrap { border:1px solid var(--fods-border); border-radius:12px; overflow:auto; max-height:52vh; }
.vrp-trips { width:100%; border-collapse:separate; border-spacing:0; font-size:.84rem; }
.vrp-trips th { position:sticky; top:0; z-index:1; background:#f8fafc; color:var(--fods-muted); font-size:.68rem; font-weight:600; text-transform:uppercase; letter-spacing:.04em; padding:.55rem .75rem; border-bottom:1px solid var(--fods-border); text-align:left; white-space:nowrap; }
.vrp-trips th.text-end { text-align:right; }
.vrp-trips td { padding:.55rem .75rem; border-bottom:1px solid #f1f4f8; vertical-align:top; background:#fff; }
.vrp-trips tbody tr { cursor:pointer; }
.vrp-trips tbody tr:hover td { background:#f8fbfb; }
.vrp-trips tbody tr:last-child td { border-bottom:0; }

/* Maps (Leaflet / OpenStreetMap): the vehicle, its tag, the places of a route */
.vrp-map { width:100%; border-radius:12px; border:1px solid var(--fods-border); overflow:hidden; background:#e8eef2; z-index:0; }
.vrp-truck { background:none; border:0; }
.vrp-truck-dot { position:absolute; left:0; top:0; width:34px; height:34px; border-radius:50%; display:grid; place-items:center; color:#fff; font-size:1.05rem; border:3px solid #fff; box-shadow:0 2px 8px rgba(0,0,0,.35); }
.vrp-truck-tag { position:absolute; left:50%; top:38px; transform:translateX(-50%); white-space:nowrap; background:#fff; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,.25); overflow:hidden; font-size:.7rem; line-height:1.25; text-align:center; pointer-events:none; }
.vrp-truck-tag b { display:block; color:#fff; padding:.15rem .5rem; font-size:.72rem; }
.vrp-truck-tag em { display:block; font-style:normal; color:var(--fods-text); padding:.15rem .5rem; font-weight:600; }
.vrp-place { background:none; border:0; }
.vrp-place span { width:26px; height:26px; border-radius:50%; background:#fff; border:2.5px solid; display:grid; place-items:center; font-size:.75rem; font-weight:800; box-shadow:0 1px 4px rgba(0,0,0,.25); }
.vrp-place-office span { border-radius:8px; }
.vrp-legend { display:flex; flex-wrap:wrap; gap:.25rem 1rem; font-size:.74rem; color:var(--fods-muted); margin-top:.4rem; }
.vrp-legend i.l-solid { display:inline-block; width:22px; height:4px; border-radius:2px; background:var(--fods-teal); vertical-align:middle; margin-right:.3rem; }
.vrp-legend i.l-dot { display:inline-block; width:22px; height:0; border-top:3px dotted var(--fods-teal); vertical-align:middle; margin-right:.3rem; }
.leaflet-container { font-family:inherit; }

/* Route picker (Schedule panel) */
/* trip log (record window): checkpoints in order, done / next (with the form) / still to come */
.vrp-tlog { list-style:none; margin:0; padding:0; }
.vrp-tlog li { position:relative; display:flex; gap:.7rem; padding-bottom:.85rem; }
.vrp-tlog li:not(:last-child)::before { content:""; position:absolute; left:14px; top:30px; bottom:2px; width:2px; background:#e5ecef; }
.vrp-tlog li.is-done:not(:last-child)::before { background:var(--fods-teal); opacity:.45; }
.vrp-tlog .tl-ic { position:relative; z-index:1; flex:0 0 30px; height:30px; border-radius:50%; display:grid; place-items:center; font-size:.9rem; background:#f1f4f6; color:#9aa5b1; border:2px solid #fff; }
.vrp-tlog li.is-done .tl-ic { background:var(--fods-teal); color:#fff; }
.vrp-tlog li.is-next .tl-ic { background:#fff; color:var(--fods-teal); border-color:var(--fods-teal); box-shadow:0 0 0 4px var(--fods-teal-soft); }
.vrp-tlog .tl-main { flex:1; min-width:0; padding-top:.3rem; }
.vrp-tlog .tl-row { display:flex; flex-wrap:wrap; justify-content:space-between; gap:.15rem .75rem; font-size:.84rem; color:var(--fods-text); }
.vrp-tlog li.is-todo .tl-row { color:var(--fods-muted); }
.vrp-tlog .tl-time { font-size:.76rem; color:var(--fods-muted); font-variant-numeric:tabular-nums; }
.vrp-tlog li.is-done .tl-time { color:var(--fods-text); font-weight:600; }
.vrp-tlog small { display:block; font-size:.72rem; color:var(--fods-muted); }
.vrp-tlog .tl-undo { border:0; background:none; padding:0; margin-top:.2rem; font-size:.72rem; font-weight:600; color:#b45309; }
.vrp-tlog .tl-undo:hover { text-decoration:underline; }
.vrp-tlog li.is-next .tl-main { background:var(--fods-teal-soft); border-radius:10px; padding:.5rem .65rem .6rem; margin-top:-.1rem; }
.vrp-tlog .tl-form { display:grid; grid-template-columns:auto minmax(0, 1fr) auto; gap:.45rem; margin-top:.45rem; align-items:center; }
.vrp-tlog .tl-when { display:flex; gap:.3rem; }
.vrp-tlog .tl-form .form-control { background:#fff; }
@media (max-width: 767.98px) { .vrp-tlog .tl-form { grid-template-columns:minmax(0, 1fr); } }
/* route picker (Schedule panel): search with autocomplete, the stops as a vertical route, the map */
.vrp-route { border:1px solid var(--fods-border); border-radius:12px; padding:.85rem; background:#fbfdfd; }
.vrp-route-top { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:.5rem 1rem; margin-bottom:.7rem; }
.vrp-route-title { display:flex; align-items:center; gap:.4rem; font-weight:700; font-size:.88rem; color:var(--fods-text); }
.vrp-route-title .ti { color:var(--fods-teal); font-size:1.05rem; }
.vrp-route-help { font-size:.74rem; color:var(--fods-muted); margin-top:.1rem; }
.vrp-route-stats { display:flex; flex-wrap:wrap; gap:.35rem; }
.vrp-route-stats > span { display:inline-flex; align-items:center; gap:.3rem; border-radius:999px; background:var(--fods-teal-soft); color:var(--fods-teal); font-size:.74rem; font-weight:700; padding:.2rem .6rem; }
.vrp-route-stats > span.is-busy { background:#f1f4f6; color:var(--fods-muted); font-weight:600; }
.vrp-route-stats .spinner-border { width:.75rem; height:.75rem; border-width:.12em; }
.vrp-route-grid { display:grid; grid-template-columns:minmax(0, 340px) minmax(0, 1fr); gap:.85rem; }
@media (max-width: 767.98px) { .vrp-route-grid { grid-template-columns:minmax(0, 1fr); } }
.vrp-route-search { position:relative; margin-bottom:.7rem; }
.vrp-route-search > .ti { position:absolute; left:.7rem; top:50%; transform:translateY(-50%); color:var(--fods-muted); pointer-events:none; }
.vrp-route-search input { padding-left:2.1rem; font-size:.84rem; border-radius:10px; }
.vrp-route-results { position:absolute; left:0; right:0; top:calc(100% + 4px); z-index:1060; background:#fff; border:1px solid var(--fods-border); border-radius:12px; box-shadow:0 12px 32px rgba(15,23,42,.16); max-height:320px; overflow:auto; padding:.25rem 0; }
.vrp-rs-group { font-size:.64rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--fods-muted); padding:.5rem .75rem .2rem; }
.vrp-route-results button { display:flex; align-items:center; gap:.6rem; width:100%; text-align:left; border:0; background:none; padding:.4rem .75rem; }
.vrp-route-results button:hover, .vrp-route-results button.is-active { background:var(--fods-teal-soft); }
.vrp-route-results .ic { flex:0 0 28px; height:28px; border-radius:8px; display:grid; place-items:center; background:#eef4f5; color:var(--fods-teal); font-size:.95rem; }
.vrp-route-results .tx { flex:1; min-width:0; display:flex; flex-direction:column; }
.vrp-route-results .tx b { font-size:.82rem; font-weight:600; color:var(--fods-text); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.vrp-route-results .tx small { font-size:.72rem; color:var(--fods-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.vrp-route-results mark { background:none; padding:0; color:var(--fods-teal); font-weight:800; }
.vrp-route-results .uses { font-size:.68rem; color:var(--fods-muted); }
.vrp-route-results .muted { padding:.55rem .75rem; font-size:.78rem; color:var(--fods-muted); }
.vrp-route-list { list-style:none; margin:0 0 .4rem; padding:0; position:relative; }
.vrp-route-stop { position:relative; display:flex; align-items:center; gap:.6rem; padding:.3rem 0; }
.vrp-route-stop .n { position:relative; z-index:1; flex:0 0 28px; height:28px; border-radius:50%; display:grid; place-items:center; font-size:.74rem; font-weight:800; background:#fff; border:2px solid var(--fods-teal); color:var(--fods-teal); }
.vrp-route-stop.is-office .n { border-radius:8px; border-color:#94a3b8; color:#475569; }
.vrp-route-stop.is-dest .n { background:var(--fods-teal); color:#fff; }
.vrp-route-stop .t { flex:1; min-width:0; display:flex; flex-direction:column; }
.vrp-route-stop .t b { font-size:.82rem; color:var(--fods-text); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.vrp-route-stop .t small { font-size:.7rem; color:var(--fods-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.vrp-route-stop .t input { border:1px solid transparent; border-radius:6px; background:transparent; padding:0 .3rem; margin-left:-.3rem; font-size:.82rem; font-weight:700; color:var(--fods-text); min-width:0; }
.vrp-route-stop .t input:hover { border-color:var(--fods-border); background:#fff; }
.vrp-route-stop .t input:focus { border-color:var(--fods-teal); background:#fff; outline:none; }
.vrp-route-stop .a { display:flex; gap:.1rem; opacity:.55; transition:opacity .12s ease; }
.vrp-route-stop:hover .a, .vrp-route-stop:focus-within .a { opacity:1; }
.vrp-route-stop .a button { border:0; background:none; width:26px; height:26px; border-radius:6px; color:var(--fods-muted); display:grid; place-items:center; }
.vrp-route-stop .a button:hover:not(:disabled) { background:#eef2f5; color:var(--fods-text); }
.vrp-route-stop .a button.is-del:hover { background:#fdecec; color:#dc2626; }
.vrp-route-stop .a button:disabled { opacity:.35; }
.vrp-route-leg { display:flex; align-items:center; gap:.35rem; margin-left:13px; padding:.1rem 0 .1rem 1.15rem; border-left:2px dashed #b9d3d6; font-size:.7rem; font-weight:600; color:var(--fods-muted); }
.vrp-route-leg .ti { font-size:.75rem; }
.vrp-route-empty { display:flex; align-items:center; gap:.45rem; font-size:.78rem; color:var(--fods-muted); background:#fff; border:1px dashed var(--fods-border); border-radius:10px; padding:.55rem .7rem; margin-top:.35rem; }
.vrp-route-mapbox { position:relative; }
.vrp-route-mapbox .vrp-map { height:360px; }
.vrp-route-fit { position:absolute; top:10px; right:10px; z-index:500; width:34px; height:34px; border-radius:8px; border:1px solid rgba(0,0,0,.2); background:#fff; color:var(--fods-text); display:grid; place-items:center; box-shadow:0 1px 4px rgba(0,0,0,.12); }
.vrp-route-fit:hover { color:var(--fods-teal); }
.vrp-route-maphint { position:absolute; left:50%; bottom:26px; transform:translateX(-50%); z-index:500; display:inline-flex; align-items:center; gap:.3rem; background:rgba(15,23,42,.72); color:#fff; font-size:.72rem; padding:.2rem .6rem; border-radius:999px; pointer-events:none; white-space:nowrap; }
/* availability tiles (Schedule panel): every vehicle / driver and what it is doing in the window */
.vrp-avail-sum { display:flex; flex-wrap:wrap; align-items:center; gap:.4rem .9rem; font-size:.8rem; color:var(--fods-text); background:#f6f9fa; border:1px solid var(--fods-border); border-radius:10px; padding:.5rem .75rem; margin-bottom:.75rem; }
.vrp-avail-sum > .ti { color:var(--fods-teal); font-size:1rem; }
.vrp-avail-count { display:inline-flex; align-items:center; gap:.3rem; color:var(--fods-muted); }
.vrp-avail-count b { color:#15803d; font-size:.9rem; }
.vrp-pick-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.5rem; margin-bottom:.45rem; }
.vrp-pick-types { display:flex; flex-wrap:wrap; gap:.3rem; }
.vrp-pick-types button { border:1px solid var(--fods-border); background:#fff; border-radius:999px; padding:.15rem .6rem; font-size:.74rem; font-weight:600; color:var(--fods-muted); }
.vrp-pick-types button small { font-weight:500; }
.vrp-pick-types button span { display:inline-block; min-width:1.2em; margin-left:.15rem; padding:0 .3rem; border-radius:999px; background:#e7f6ec; color:#15803d; font-size:.68rem; }
.vrp-pick-types button.is-on { border-color:var(--fods-teal); background:var(--fods-teal-soft); color:var(--fods-teal); }
.vrp-pick-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(205px, 1fr)); gap:.5rem; max-height:340px; overflow-y:auto; padding:2px; }
.vrp-pick { position:relative; display:flex; gap:.6rem; align-items:flex-start; text-align:left; width:100%; border:1.5px solid var(--fods-border); border-left-width:4px; border-radius:12px; background:#fff; padding:.55rem .65rem; color:var(--fods-text); cursor:pointer; transition:border-color .12s ease, box-shadow .12s ease, background .12s ease; }
.vrp-pick:hover:not(:disabled) { border-color:var(--fods-teal); }
.vrp-pick:focus-visible { outline:2px solid var(--fods-teal); outline-offset:1px; }
.vrp-pick.is-free { border-left-color:#16a34a; }
.vrp-pick.is-tight { border-left-color:#d97706; }
.vrp-pick.is-busy { border-left-color:#dc2626; }
.vrp-pick.is-off { border-left-color:#9ca3af; }
.vrp-pick.is-unknown { border-left-color:var(--fods-border); }
.vrp-pick:disabled { cursor:not-allowed; background:#f8fafb; opacity:.72; }
.vrp-pick.is-picked { border-color:var(--fods-teal); background:var(--fods-teal-soft); box-shadow:0 0 0 2px var(--fods-teal-soft); opacity:1; }
.vrp-pick-icon { flex:0 0 36px; height:36px; border-radius:10px; display:grid; place-items:center; font-size:1.15rem; background:#eef4f5; color:var(--fods-teal); }
.vrp-pick-icon.is-person { border-radius:50%; font-size:.76rem; font-weight:800; letter-spacing:.02em; }
.vrp-pick.is-busy .vrp-pick-icon, .vrp-pick.is-off .vrp-pick-icon { background:#f1f2f4; color:#9ca3af; }
.vrp-pick-body { flex:1; min-width:0; display:flex; flex-direction:column; gap:.05rem; }
.vrp-pick-body b { font-size:.84rem; line-height:1.25; }
.vrp-pick-body b em { font-style:normal; font-size:.64rem; font-weight:700; color:var(--fods-teal); background:var(--fods-teal-soft); border-radius:999px; padding:.05rem .4rem; margin-left:.2rem; vertical-align:1px; }
.vrp-pick-body small { font-size:.72rem; color:var(--fods-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.vrp-pick-state { display:inline-flex; align-items:center; gap:.3rem; font-size:.74rem; font-weight:700; margin-top:.15rem; }
.vrp-pick-state i { width:7px; height:7px; border-radius:50%; flex:0 0 7px; background:currentColor; }
.vrp-pick.is-free .vrp-pick-state { color:#15803d; }
.vrp-pick.is-tight .vrp-pick-state { color:#b45309; }
.vrp-pick.is-busy .vrp-pick-state { color:#b91c1c; }
.vrp-pick.is-off .vrp-pick-state, .vrp-pick.is-unknown .vrp-pick-state { color:var(--fods-muted); }
.vrp-pick-body .vrp-pick-sub { white-space:normal; }
.vrp-pick-check { position:absolute; top:.4rem; right:.45rem; width:20px; height:20px; border-radius:50%; background:var(--fods-teal); color:#fff; display:grid; place-items:center; font-size:.75rem; }
.vrp-pick.is-picked .vrp-pick-body b { padding-right:1.3rem; }
.vrp-pick-none { grid-column:1 / -1; font-size:.8rem; color:var(--fods-muted); padding:.5rem 0; }
/* Drivers > Documents: required documents and where they stand, the upload, the files */
.vrp-comply { margin-bottom:1rem; }
.vrp-comply-head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:.5rem; margin-bottom:.6rem; }
.vrp-comply-head b { display:block; font-size:.9rem; color:var(--fods-text); }
.vrp-comply-head small { font-size:.74rem; color:var(--fods-muted); }
.vrp-comply-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:.5rem; }
.vrp-comply-item { display:flex; gap:.55rem; align-items:flex-start; border:1px solid var(--fods-border); border-left-width:4px; border-radius:10px; padding:.55rem .7rem; background:#fff; }
.vrp-comply-item .ti { font-size:1.1rem; margin-top:.05rem; }
.vrp-comply-item b { display:block; font-size:.8rem; color:var(--fods-text); }
.vrp-comply-item small { font-size:.72rem; color:var(--fods-muted); }
.vrp-comply-item.is-ok { border-left-color:#16a34a; } .vrp-comply-item.is-ok .ti { color:#16a34a; }
.vrp-comply-item.is-expiring { border-left-color:#d97706; } .vrp-comply-item.is-expiring .ti { color:#d97706; }
.vrp-comply-item.is-expired, .vrp-comply-item.is-missing { border-left-color:#dc2626; background:#fffafa; }
.vrp-comply-item.is-expired .ti, .vrp-comply-item.is-missing .ti { color:#dc2626; }
.vrp-docup { border:1px dashed #c9d6dc; border-radius:12px; padding:.75rem .85rem; background:#fbfdfd; margin-bottom:1rem; }
.vrp-docup-title { display:flex; align-items:center; gap:.4rem; font-weight:700; font-size:.84rem; color:var(--fods-text); margin-bottom:.5rem; }
.vrp-docup-title .ti { color:var(--fods-teal); }
.vrp-doc-list { display:flex; flex-direction:column; gap:.5rem; }
.vrp-doc { display:flex; gap:.75rem; align-items:center; border:1px solid var(--fods-border); border-radius:12px; padding:.55rem .65rem; background:#fff; }
.vrp-doc-thumb { flex:0 0 64px; height:48px; border-radius:8px; overflow:hidden; display:grid; place-items:center; background:#eef4f5; color:var(--fods-teal); font-size:1.4rem; text-decoration:none; }
.vrp-doc-thumb img { width:100%; height:100%; object-fit:cover; }
.vrp-doc-body { flex:1; min-width:0; display:flex; flex-direction:column; gap:.1rem; }
.vrp-doc-body b { font-size:.84rem; color:var(--fods-text); }
.vrp-doc-body small { font-size:.74rem; color:var(--fods-text); overflow:hidden; text-overflow:ellipsis; }
.vrp-doc-body small.text-muted { font-size:.7rem; }
.vrp-doc-act { display:flex; gap:.25rem; }
/* Drivers > Rating */
.vrp-rate-sum { display:grid; grid-template-columns:170px minmax(0, 1fr); gap:1.25rem; align-items:center; border:1px solid var(--fods-border); border-radius:12px; padding:.9rem 1rem; background:#fff; margin-bottom:1rem; }
@media (max-width: 575.98px) { .vrp-rate-sum { grid-template-columns:minmax(0, 1fr); } }
.vrp-rate-big { text-align:center; }
.vrp-rate-big .num { font-size:2.4rem; font-weight:800; line-height:1; color:var(--fods-text); font-variant-numeric:tabular-nums; }
.vrp-rate-big .num.is-low { color:#dc2626; }
.vrp-rate-big .vrp-stars svg { width:20px; height:20px; }
.vrp-rate-big small { display:block; font-size:.74rem; color:var(--fods-muted); margin-top:.2rem; }
.vrp-rate-bars .bar-row { display:grid; grid-template-columns:34px minmax(0, 1fr) 28px; gap:.5rem; align-items:center; font-size:.76rem; color:var(--fods-muted); margin-bottom:.25rem; }
.vrp-rate-bars .bar-row .ti { font-size:.7rem; }
.vrp-rate-bars .bar { height:8px; border-radius:999px; background:#eef1f5; overflow:hidden; }
.vrp-rate-bars .bar i { display:block; height:100%; border-radius:999px; background:#f59e0b; }
.vrp-rate-bars .bar i.s1, .vrp-rate-bars .bar i.s2 { background:#ef4444; }
.vrp-rate-bars .bar-row b { text-align:right; color:var(--fods-text); }
.vrp-rate-cap { display:flex; align-items:center; gap:.35rem; font-size:.7rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--fods-muted); margin-bottom:.4rem; }
.vrp-rate-tags { list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:.3rem; }
.vrp-rate-tags li { display:flex; justify-content:space-between; align-items:center; gap:.5rem; border-radius:10px; padding:.4rem .6rem; font-size:.8rem; }
.vrp-rate-tags li small { display:block; font-size:.68rem; opacity:.75; }
.vrp-rate-tags li.is-bad { background:#fdecec; color:#991b1b; }
.vrp-rate-tags li.is-good { background:#e7f6ec; color:#166534; }
.vrp-rate-tags li.is-none { color:var(--fods-muted); background:#f6f8fa; }
.vrp-rate-list { display:flex; flex-direction:column; gap:.45rem; }
.vrp-rate-item { border:1px solid var(--fods-border); border-radius:10px; padding:.55rem .7rem; background:#fff; font-size:.8rem; }
.vrp-rate-item.is-low { border-left:4px solid #ef4444; }
.vrp-rate-item a { color:var(--fods-teal); text-decoration:none; }
.vrp-rate-text { margin-top:.3rem; color:var(--fods-text); white-space:pre-wrap; overflow-wrap:anywhere; }
/* Vehicles > Documents (empty sections) and Costs (months, entries) */
.vrp-doc-none { font-size:.8rem; color:var(--fods-muted); background:#fff; border:1px dashed var(--fods-border); border-radius:10px; padding:.6rem .75rem; }
.vrp-cost-months { display:grid; grid-template-columns:repeat(12, minmax(0, 1fr)); gap:.35rem; align-items:end; height:130px; border:1px solid var(--fods-border); border-radius:12px; background:#fff; padding:.6rem .7rem .4rem; }
.vrp-cost-months .mo { display:flex; flex-direction:column; align-items:center; gap:.25rem; height:100%; }
.vrp-cost-months .col { flex:1; width:100%; max-width:26px; display:flex; flex-direction:column; justify-content:flex-end; border-radius:4px 4px 0 0; overflow:hidden; background:#f4f6f8; }
.vrp-cost-months .col i { display:block; width:100%; }
.vrp-cost-months span { font-size:.64rem; color:var(--fods-muted); }
.k-fuel { background:#0f766e; } .k-service { background:#d97706; } .k-renewal { background:#6366f1; }
.vrp-legend i.k-fuel, .vrp-legend i.k-service, .vrp-legend i.k-renewal { display:inline-block; width:10px; height:10px; border-radius:3px; vertical-align:middle; margin-right:.3rem; }
.vrp-cost-table { font-size:.8rem; }
.vrp-cost-table th { font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; color:var(--fods-muted); font-weight:700; }
.vrp-cost-table a { color:var(--fods-teal); text-decoration:none; font-weight:600; }
</style>
