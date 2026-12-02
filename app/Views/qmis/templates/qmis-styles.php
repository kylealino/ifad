<style>
/* QMIS pages (manual register and document window). Layout and UI kit are fods.css. */
.qm-auto { background:#f1f6f6 !important; color:var(--fods-teal) !important; font-weight:700; border-color:transparent !important; }
.qm-banner { display:flex; gap:.6rem; align-items:flex-start; border-radius:12px; padding:.7rem .9rem; margin-bottom:1rem; font-size:.84rem; background:var(--fods-teal-soft); color:var(--fods-text); }
.qm-banner .ti { color:var(--fods-teal); font-size:1.15rem; margin-top:.05rem; }
.qm-banner.is-old { background:#fef4e2; } .qm-banner.is-old .ti { color:#b45309; }
/* list */
.qm-code { font-weight:700; color:var(--fods-text); }
.qm-subject { font-size:.8rem; color:var(--fods-text); margin-top:.1rem; }
.qm-section { font-size:.7rem; color:var(--fods-muted); text-transform:uppercase; letter-spacing:.03em; }
.qm-rev { display:inline-grid; place-items:center; min-width:26px; height:22px; padding:0 .4rem; border-radius:6px; background:var(--fods-teal-soft); color:var(--fods-teal); font-weight:800; font-size:.78rem; }
.qm-chip { display:inline-flex; align-items:center; gap:.3rem; max-width:240px; padding:.2rem .55rem; margin:.1rem .25rem .1rem 0; border:1px solid var(--fods-border); border-radius:8px; background:#fff; font-size:.74rem; color:var(--fods-text); text-decoration:none; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.qm-chip:hover { border-color:var(--fods-teal); color:var(--fods-teal); }
.qm-chip .ti { color:#dc2626; flex-shrink:0; }
.qm-who { font-size:.78rem; line-height:1.3; }
.qm-who small { color:var(--fods-muted); }
/* files in the window */
.qm-files { display:flex; flex-direction:column; gap:.4rem; margin-bottom:.6rem; }
.qm-file { display:flex; align-items:center; gap:.65rem; border:1px solid var(--fods-border); border-radius:10px; padding:.45rem .6rem; background:#fff; }
.qm-file > .ti { font-size:1.4rem; color:#dc2626; }
.qm-file-body { flex:1; min-width:0; }
.qm-file-body b { display:block; font-size:.82rem; color:var(--fods-text); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.qm-file-body small { font-size:.7rem; color:var(--fods-muted); }
.qm-file-act { display:flex; gap:.25rem; }
.qm-none { font-size:.8rem; color:var(--fods-muted); background:#fff; border:1px dashed var(--fods-border); border-radius:10px; padding:.6rem .75rem; }
/* revisions */
.qm-revs { list-style:none; margin:0; padding:0; }
.qm-revs > li { position:relative; padding:0 0 1rem 2.1rem; }
.qm-revs > li::before { content:""; position:absolute; left:11px; top:26px; bottom:0; width:2px; background:#e5ecef; }
.qm-revs > li:last-child::before { display:none; }
.qm-rev-dot { position:absolute; left:0; top:2px; width:24px; height:24px; border-radius:50%; display:grid; place-items:center; font-size:.7rem; font-weight:800; background:#eef1f5; color:#64748b; border:2px solid #fff; }
.qm-revs > li.is-current .qm-rev-dot { background:var(--fods-teal); color:#fff; }
.qm-rev-card { border:1px solid var(--fods-border); border-radius:12px; background:#fff; padding:.7rem .85rem; }
.qm-revs > li.is-current .qm-rev-card { border-color:var(--fods-teal); box-shadow:0 0 0 2px var(--fods-teal-soft); }
.qm-rev-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.4rem .75rem; }
.qm-rev-head b { font-size:.9rem; color:var(--fods-text); }
.qm-rev-meta { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:.4rem .9rem; margin:.5rem 0; font-size:.78rem; }
.qm-rev-meta .lbl { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--fods-muted); }
.qm-rev-text { font-size:.8rem; color:var(--fods-text); white-space:pre-wrap; overflow-wrap:anywhere; margin-bottom:.4rem; }
/* file preview (as the PPMP documents preview) */
.qm-doc-view { background:#525659; min-height:60vh; display:flex; align-items:center; justify-content:center; }
.qm-doc-view iframe { width:100%; height:80vh; border:0; background:#fff; }
.qm-doc-view img { max-width:100%; max-height:80vh; display:block; }
#qmDocModal { z-index:1065; }
button.qm-chip { cursor:pointer; }
.qm-file-name { cursor:pointer; } .qm-file-name:hover { color:var(--fods-teal) !important; text-decoration:underline; }
/* seen by */
.qm-seen-sum { font-size:.82rem; color:var(--fods-muted); margin-bottom:.6rem; }
.qm-seen { display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:.4rem; }
.qm-seen-item { display:flex; gap:.6rem; align-items:center; border:1px solid var(--fods-border); border-radius:10px; padding:.45rem .6rem; background:#fff; font-size:.8rem; }
.qm-seen-item .fods-avatar { width:30px; height:30px; font-size:.7rem; flex-shrink:0; }
.qm-seen-item small { display:block; font-size:.7rem; color:var(--fods-muted); }
/* document change requests: comments */
.qm-comments { display:flex; flex-direction:column; gap:.6rem; margin-bottom:1rem; }
.qm-comment { display:flex; gap:.6rem; align-items:flex-start; }
.qm-comment .fods-avatar { width:30px; height:30px; font-size:.7rem; flex-shrink:0; }
.qm-comment-body { background:#f5f8fa; border:1px solid var(--fods-border); border-radius:12px; padding:.5rem .75rem; max-width:85%; }
.qm-comment.is-mine { flex-direction:row-reverse; }
.qm-comment.is-mine .qm-comment-body { background:var(--fods-teal-soft); border-color:transparent; }
.qm-comment-head { display:flex; gap:.6rem; align-items:baseline; font-size:.78rem; }
.qm-comment-head small { color:var(--fods-muted); font-size:.68rem; }
.qm-comment-text { font-size:.82rem; color:var(--fods-text); white-space:pre-wrap; overflow-wrap:anywhere; }
</style>
