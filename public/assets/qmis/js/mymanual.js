// QMIS - a manual (the Quality Manual first): the register and the document window.
// Window modes: 'new' (add a document with its first revision), 'edit' (a document
// controller: change it or its current revision, add files), 'view' (everyone else,
// read-only), 'revise' (a new revision with its own files; the earlier one is kept).
var __mysys_qmis_manual_ent = new __mysys_qmis_manual_ent();
function __mysys_qmis_manual_ent() {
	const Q = QmisCommon;
	const TYPE = window.__qm_type || 'qm';
	const DEF = window.__qm_def || { code: 'QM', label: 'Quality Manual' };
	const rows = window.__qm_rows || [];
	const lk = window.__qm_lookups || {};
	const perms = window.__qm_perms || {};
	const me = window.__qm_me || {};
	const ROUTE = 'qmis/mymanual';
	// this manual's header (MyManualModel::FORMS): labels, functional unit / series no., code
	// pattern, required fields
	const FORM = lk.form || { office: 'Office', section_no: 'Section no.', subject_no: 'Subject no.', unit: false, series: false, pattern: 'manual', need: ['office', 'section_no', 'subject_no', 'section'] };
	const HEAD = ['office', 'section_no', 'subject_no', 'section', 'subject'].concat(FORM.unit ? ['unit'] : [], FORM.series ? ['series_no'] : [], FORM.pattern === 'free' ? ['doc_code'] : []);
	const REV = ['revision_no', 'effectivity_date', 'page_count', 'remarks', 'reason', 'details',
		'prepared_by', 'prepared_division', 'prepared_designation', 'prepared_at', 'approved_by', 'approved_division', 'approved_designation', 'approved_at'];

	let table = null, filter = 'all', year = '', quarter = '', section = '';
	let doc = null, mode = 'new';
	// file id => {f: the file, code, rev, current}: what the preview shows about it
	const fileIndex = {};

	function el(id) { return document.getElementById(id); }
	function fileUrl(id, dl) { return Q.url + ROUTE + '?meaction=FILE&type=' + TYPE + '&id=' + id + (dl ? '&dl=1' : ''); }
	function today() { var d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }

	// approved = its current revision is approved (every manual entry is; requests for
	// approval come with Document Change Requests)
	function matches(r, key) {
		if (key === 'approved') { return r.revision_status === 'Approved'; }
		// its current revision took effect this year
		if (key === 'thisyear') { return String(r.effectivity_date || '').slice(0, 4) === String(new Date().getFullYear()); }
		return true;
	}

	function inPeriod(r) {
		var d = String(r.effectivity_date || '');
		if (year && d.slice(0, 4) !== year) { return false; }
		if (quarter && Math.ceil((+d.slice(5, 7) || 0) / 3) !== +quarter) { return false; }
		return !section || r.section === section;
	}

	function renderCards() {
		['all', 'approved', 'thisyear'].forEach(function (k) {
			document.querySelector('[data-card-value="' + k + '"]').textContent = rows.filter(function (r) { return matches(r, k); }).length;
		});
		var sections = {};
		rows.forEach(function (r) { if (r.section) { sections[r.section] = 1; } });
		document.querySelector('[data-card-label="all"]').textContent = 'Documents in ' + Object.keys(sections).length + ' section' + (Object.keys(sections).length === 1 ? '' : 's');

	}

	function fileChips(files, r) {
		return (files || []).map(function (f) {
			fileIndex[f.recid] = { f: f, code: r.doc_code, rev: r.revision_no, current: true };
			return '<button type="button" class="qm-chip" data-file-view="' + f.recid + '" title="View ' + Q.esc(f.orig_name) + '"><i class="ti ' + Q.fileIcon(f.mime_type, f.orig_name) + '"></i>' + Q.esc(f.orig_name) + '</button>';
		}).join('') || '<span class="text-muted small">No file</span>';
	}

	// PDFs and images open in the preview window (as in the other systems); other files download
	function canPreview(f) { return f.mime_type === 'application/pdf' || String(f.mime_type || '').indexOf('image/') === 0; }

	function preview(id) {
		var x = fileIndex[id];
		if (!x) { return; }
		var f = x.f, url = fileUrl(f.recid);
		if (!canPreview(f)) { window.location.href = fileUrl(f.recid, true); return; }
		el('qmDocTitle').textContent = f.orig_name;
		el('qmDocSub').textContent = [x.code, x.rev != null ? 'Revision ' + x.rev + (x.current ? ' (current)' : ' (superseded)') : '', Q.size(f.file_size)].filter(Boolean).join(' · ');
		el('qmDocIcon').className = 'fods-modal-icon ' + (x.current ? 'tone-red' : 'tone-slate');
		el('qmDocIcon').innerHTML = '<i class="ti ' + Q.fileIcon(f.mime_type, f.orig_name) + '"></i>';
		el('qmDocTab').setAttribute('href', url);
		el('qmDocDownload').setAttribute('href', fileUrl(f.recid, true));
		el('qmDocView').innerHTML = String(f.mime_type).indexOf('image/') === 0
			? '<img src="' + Q.esc(url) + '" alt="' + Q.esc(f.orig_name) + '">'
			: '<iframe src="' + Q.esc(url) + '" title="' + Q.esc(f.orig_name) + '"></iframe>';
		bootstrap.Modal.getOrCreateInstance(el('qmDocModal')).show();
	}

	//REGISTER
	this.__table = function () {
		var $ = window.jQuery;
		$.fn.dataTable.ext.search.push(function (settings, data, idx) {
			if (settings.nTable.id !== 'qmTable') { return true; }
			var r = settings.aoData[idx]._aData;
			return matches(r, filter) && inPeriod(r);
		});
		table = $('#qmTable').DataTable({
			data: rows,
			pageLength: 15,
			lengthChange: false,
			autoWidth: false,
			order: [],
			dom: 't<"d-flex flex-wrap justify-content-between align-items-center"ip>',
			language: Q.dtLanguage('<div class="text-center text-muted py-4"><i class="ti ti-book-2 fs-6 d-block mb-1"></i>No documents' + (perms.add && !rows.length ? ' yet: click Add document' : ' found') + '</div>'),
			columns: [
				{
					data: 'doc_code', className: 'cell-primary',
					render: function (v, type, r) {
						if (type !== 'display') { return [r.doc_code, r.subject, r.section, (r.files || []).map(function (f) { return f.orig_name; }).join(' ')].join(' '); }
						return '<a href="#" class="qm-open text-decoration-none" data-recid="' + r.recid + '"><span class="qm-code">' + Q.esc(r.doc_code) + '</span></a>'
							+ '<div class="qm-subject">' + Q.esc(r.subject) + '</div><div class="qm-section">' + Q.esc(r.section) + '</div>';
					}
				},
				{
					data: 'effectivity_date', className: 'd-none d-md-table-cell small text-nowrap',
					render: function (v, type) { return type === 'display' ? Q.fmtDate(v) + '<div class="text-muted">' + Q.ago(v) + '</div>' : (v || ''); }
				},
				{
					data: 'revision_no',
					render: function (v, type, r) { return type === 'display' ? '<span class="qm-rev" title="Revision ' + v + '">' + (v == null ? '—' : Q.esc(v)) + '</span>' + (+r.revisions > 1 ? '<div class="small text-muted mt-1">' + r.revisions + ' revisions</div>' : '') : +v; }
				},
				{ data: 'files', orderable: false, className: 'd-none d-lg-table-cell', render: function (v, type, r) { return type === 'display' ? fileChips(v, r) : ''; } },
				{
					data: 'prepared_by', className: 'd-none d-xl-table-cell',
					render: function (v, type, r) {
						if (type !== 'display') { return [r.prepared_by, r.approved_by].join(' '); }
						return '<div class="qm-who">' + Q.esc(r.prepared_by || '—') + (r.prepared_at ? ' <small>' + Q.fmtDate(r.prepared_at) + '</small>' : '') + '</div>'
							+ '<div class="qm-who"><small>Approved:</small> ' + Q.esc(r.approved_by || '—') + (r.approved_at ? ' <small>' + Q.fmtDate(r.approved_at) + '</small>' : '') + '</div>';
					}
				},
				{ data: 'updated_at', className: 'd-none d-md-table-cell small text-nowrap', render: function (v, type) { return type === 'display' ? Q.ago(v) + '<div class="text-muted">' + Q.fmtDate(v) + '</div>' : (v || ''); } },
				{
					data: null, orderable: false, searchable: false, className: 'cell-actions text-end',
					render: function (v, type, r) {
						return '<button type="button" class="fods-icon-btn is-teal qm-open" data-recid="' + r.recid + '" title="' + (perms.edit ? 'Open / edit' : 'Open') + '"><i class="ti ' + (perms.edit ? 'ti-pencil' : 'ti-eye') + '"></i></button>';
					}
				}
			]
		});
		$('#qmTableSearch').on('input', function () { table.search(this.value).draw(); });
		// year and quarter of the effectivity date; the sections in use
		var years = {};
		rows.forEach(function (r) { if (r.effectivity_date) { years[String(r.effectivity_date).slice(0, 4)] = 1; } });
		Q.options('qmYear', Object.keys(years).sort().reverse(), ['', 'All years']);
		Q.options('qmSection', (lk.sections || []).map(function (s) { return [s.section, (s.section_no ? s.section_no + ' · ' : '') + s.section]; }), ['', 'Every section']);
		$('#qmYear').on('change', function () { year = this.value; table.draw(); });
		$('#qmQuarter').on('change', function () { quarter = this.value; table.draw(); });
		$('#qmSection').on('change', function () { section = this.value; table.draw(); });
		var setFilter = Q.filters('qmTable', function (key) { filter = key; table.draw(); });
		renderCards();
		setFilter('all');
		$(document).on('click', '#qmTable .qm-open', function (e) { e.preventDefault(); __mysys_qmis_manual_ent.__open($(this).data('recid')); });
	};

	//THE WINDOW
	function setVal(id, v) { var e = el(id); if (!e) { return; } if (e.type === 'date') { e.value = v ? String(v).slice(0, 10) : ''; } else if (e.type === 'datetime-local') { e.value = v ? Q.toInput(v) : ''; } else { e.value = v == null ? '' : v; } }

	function code() {
		// the same rule as MyManualModel::code(); a typed code (free pattern) is kept
		if (FORM.pattern === 'free' && el('doc_code').dataset.typed === '1') { return; }
		var o = el('office').value.trim(), s = el('section_no').value.trim(), n = el('subject_no').value.trim();
		var u = FORM.unit ? el('unit').value.trim().toUpperCase() : '', x = FORM.series ? el('series_no').value.trim() : '';
		if (FORM.pattern === 'form') {
			el('doc_code').value = u && n ? u + (s ? '-' + s : '') + '-' + n : '';
			return;
		}
		// every required part filled in, then TYPE-OFFICE[-UNIT][ SS-NN][-SERIES]
		var have = { office: o, unit: u, section_no: s, subject_no: n, section: '1' };
		var ready = FORM.need.every(function (k) { return !!have[k]; });
		var nos = [s, n].filter(Boolean).join('-');
		el('doc_code').value = ready ? DEF.code + '-' + o + (u ? '-' + u : '') + (nos ? ' ' + nos : '') + (x ? '-' + x : '') : '';
	}

	// rev: {no, current} of the revision the files belong to (for the preview)
	function filesHtml(files, canRemove, rev) {
		if (!files || !files.length) { return '<div class="qm-none">No file on this revision.</div>'; }
		return files.map(function (f) {
			fileIndex[f.recid] = { f: f, code: doc ? doc.doc_code : '', rev: rev ? rev.no : null, current: !rev || rev.current };
			return '<div class="qm-file"><i class="ti ' + Q.fileIcon(f.mime_type, f.orig_name) + '"></i><div class="qm-file-body"><b class="qm-file-name" data-file-view="' + f.recid + '" title="View ' + Q.esc(f.orig_name) + '">' + Q.esc(f.orig_name) + '</b>'
				+ '<small>' + Q.size(f.file_size) + (f.added_at ? ' · added ' + Q.fmtDT(f.added_at) + (f.added_by ? ' by ' + Q.esc(f.added_by) : '') : '') + '</small></div>'
				+ '<div class="qm-file-act"><button type="button" class="fods-icon-btn is-teal" data-file-view="' + f.recid + '" title="' + (canPreview(f) ? 'View' : 'Download (no preview for this type)') + '"><i class="ti ' + (canPreview(f) ? 'ti-eye' : 'ti-download') + '"></i></button>'
				+ '<a class="fods-icon-btn" href="' + fileUrl(f.recid, true) + '" title="Download"><i class="ti ti-download"></i></a>'
				+ (canRemove ? '<button type="button" class="fods-icon-btn is-danger" data-file-del="' + f.recid + '" data-file-name="' + Q.esc(f.orig_name) + '" title="Remove"><i class="ti ti-trash"></i></button>' : '') + '</div></div>';
		}).join('');
	}

	function revsHtml(d) {
		var revs = d.revisions || [];
		el('qmRevCount').textContent = revs.length || '';
		if (!revs.length) { return '<div class="qm-none">No revisions.</div>'; }
		return '<div class="small text-muted mb-3">Every version of this document, newest first. Earlier revisions keep their own files, so they can still be opened.</div><ol class="qm-revs">' + revs.map(function (r) {
			var cur = String(r.recid) === String(d.current_rev_id);
			var meta = function (l, v) { return v ? '<div><span class="lbl">' + l + '</span>' + v + '</div>' : ''; };
			return '<li class="' + (cur ? 'is-current' : '') + '"><span class="qm-rev-dot">' + Q.esc(r.revision_no) + '</span><div class="qm-rev-card">'
				+ '<div class="qm-rev-head"><b>Revision ' + Q.esc(r.revision_no) + '</b><div class="d-flex flex-wrap gap-1">'
				+ (cur ? '<span class="fods-chip tone-green"><span class="fods-dot"></span>Current</span>' : '<span class="fods-chip tone-slate"><span class="fods-dot"></span>Superseded</span>')
				+ '<span class="fods-chip tone-teal">' + Q.esc(r.request_status || 'New') + '</span></div></div>'
				+ '<div class="qm-rev-meta">' + meta('Effectivity date', Q.fmtDate(r.effectivity_date)) + meta('Page count', Q.esc(r.page_count))
				+ meta('Prepared by', Q.esc(r.prepared_by) + (r.prepared_at ? ' <span class="text-muted">· ' + Q.fmtDT(r.prepared_at) + '</span>' : ''))
				+ meta('Approved by', Q.esc(r.approved_by) + (r.approved_at ? ' <span class="text-muted">· ' + Q.fmtDT(r.approved_at) + '</span>' : '')) + '</div>'
				+ (r.reason ? '<div class="qm-rev-text"><span class="text-muted">Reason:</span> ' + Q.esc(r.reason) + '</div>' : '')
				+ (r.details ? '<div class="qm-rev-text"><span class="text-muted">Details:</span> ' + Q.esc(r.details) + '</div>' : '')
				+ (r.remarks ? '<div class="qm-rev-text"><span class="text-muted">Remarks:</span> ' + Q.esc(r.remarks) + '</div>' : '')
				+ '<div class="qm-files mb-0">' + filesHtml(r.files, false, { no: r.revision_no, current: cur }) + '</div></div></li>';
		}).join('') + '</ol>';
	}

	function seenHtml(d) {
		var seen = d.seen || [];
		el('qmSeenCount').textContent = seen.length || '';
		if (!seen.length) { return '<div class="qm-none">Nobody has opened this document yet.</div>'; }
		var initials = function (n) { var p = String(n || '?').replace(/[^A-Za-z ]/g, ' ').trim().split(/\s+/); return ((p[0] || '?')[0] + (p.length > 1 ? p[p.length - 1][0] : '')).toUpperCase(); };
		return '<div class="qm-seen-sum">Opened by ' + seen.length + ' ' + (seen.length === 1 ? 'person' : 'people') + ', first time shown.</div><div class="qm-seen">' + seen.map(function (s) {
			return '<div class="qm-seen-item"><span class="fods-avatar tone-teal">' + Q.esc(initials(s.full_name)) + '</span><div><b>' + Q.esc(s.full_name) + '</b>'
				+ '<small>First ' + Q.fmtDT(s.first_seen) + (+s.times > 1 ? ' · last ' + Q.fmtDT(s.last_seen) + ' · ' + s.times + ' times' : '') + '</small></div></div>';
		}).join('') + '</div>';
	}

	// what the window shows and allows, by mode
	function applyMode() {
		var canSave = mode === 'new' || mode === 'edit' || mode === 'revise';
		Q.lockForm('qmForm', !canSave);
		// a revision changes only the revision, its files and who signed it
		if (mode === 'revise') { HEAD.forEach(function (id) { el(id).disabled = true; }); }
		el('qmSaveBtn').classList.toggle('d-none', !canSave);
		el('qmSaveBtn').innerHTML = mode === 'revise' ? '<i class="ti ti-versions me-1"></i>Save revision' : (mode === 'new' ? 'Add document' : 'Save');
		el('qmCancelRevBtn').style.display = mode === 'revise' ? '' : 'none';
		var rev = el('qmReviseBtn');
		if (rev) { rev.classList.toggle('d-none', !(doc && mode === 'edit')); }
		// anyone can ask for a revision through a Document Change Request
		var chg = el('qmChangeBtn');
		chg.classList.toggle('d-none', !doc || mode === 'revise');
		chg.setAttribute('href', doc ? Q.url + 'qmis/mydcr?meaction=MAIN&type=' + encodeURIComponent(TYPE) + '&revise=' + doc.recid : '#');
		var hist = el('qmHistoryBtn');
		if (hist) { hist.classList.toggle('d-none', !doc); hist.setAttribute('data-history-recid', doc ? doc.recid : ''); }
		var del = el('qmDeleteBtn');
		if (del) { del.classList.toggle('d-none', !(doc && mode !== 'revise')); }
		el('qmUpload').classList.toggle('d-none', !canSave);
		el('qmFilesLabel').textContent = mode === 'edit' ? 'Add files to revision ' + (doc && doc.current ? doc.current.revision_no : '') : (mode === 'revise' ? 'Files of the new revision' : 'Document files');
		el('qmFilesLabel').classList.toggle('req', mode !== 'edit');
		el('qmReasonLabel').textContent = mode === 'revise' ? 'Reason for the revision' : 'Reason for request';
		['qmTabRevs', 'qmTabSeen'].forEach(function (id) { el(id).parentNode.classList.toggle('d-none', !doc || mode === 'revise'); });
	}

	function fill(d) {
		doc = d;
		var r = d ? (d.current || {}) : {};
		HEAD.forEach(function (id) { setVal(id, d ? d[id] : ''); });
		REV.forEach(function (id) { setVal(id, d ? r[id] : ''); });
		setVal('request_status', d ? r.request_status : 'New');
		setVal('entry_type', d ? r.entry_type : 'Manual Entry');
		setVal('revision_status', d ? r.revision_status : 'Approved');
		if (!d) {
			// a new document: its first revision, prepared by the one encoding it
			setVal('office', 'FNRI');
			setVal('revision_no', 0);
			setVal('effectivity_date', today());
			setVal('prepared_by', me.full_name || '');
			setVal('prepared_division', me.division || '');
			setVal('prepared_designation', me.position || '');
		}
		// a saved code of the free pattern is the one typed
		el('doc_code').dataset.typed = FORM.pattern === 'free' && d ? '1' : '';
		code();
		el('qm_files').value = '';
		el('qmTitle').textContent = d ? d.doc_code : 'New document · ' + DEF.label;
		el('qmSub').textContent = d ? d.subject : 'It goes in at revision 0, already approved (manual entry). Later versions are added as new revisions.';
		el('qmRevHead').textContent = d ? 'Revision ' + (r.revision_no == null ? '' : r.revision_no) + ' (current)' : 'First revision';
		el('qmFiles').innerHTML = d ? filesHtml(r.files, mode === 'edit' && perms.edit, { no: r.revision_no, current: true }) : '';
		el('qmFiles').classList.toggle('d-none', !d);
		el('qmBanner').classList.add('d-none');
		el('qmRevs').innerHTML = d ? revsHtml(d) : '';
		el('qmSeen').innerHTML = d ? seenHtml(d) : '';
		applyMode();
	}

	this.__new = function () {
		mode = 'new';
		fill(null);
		bootstrap.Tab.getOrCreateInstance(el('qmTabDetails')).show();
		bootstrap.Modal.getOrCreateInstance(el('qmModal')).show();
		setTimeout(function () { el('section_no').focus(); }, 300);
	};

	this.__open = function (recid, tab) {
		window.jQuery.getJSON(Q.url + ROUTE, { meaction: 'MAIN-LOAD', type: TYPE, recid: recid }).done(function (d) {
			mode = perms.edit ? 'edit' : 'view';
			fill(d);
			bootstrap.Tab.getOrCreateInstance(el(tab === 'revs' ? 'qmTabRevs' : 'qmTabDetails')).show();
			bootstrap.Modal.getOrCreateInstance(el('qmModal')).show();
		}).fail(function () { toastr.error('The document could not be opened.', 'Oops!', { closeButton: true }); });
	};


	// a new revision of the open document: its revision fields start over, the
	// current revision and its files stay (Revisions tab)
	function startRevision() {
		if (!doc) { return; }
		var cur = doc.current || {};
		var max = Math.max.apply(null, (doc.revisions || []).map(function (r) { return +r.revision_no || 0; }).concat([0]));
		mode = 'revise';
		applyMode();
		setVal('revision_no', max + 1);
		setVal('request_status', 'Revision');
		setVal('entry_type', 'Manual Entry');
		setVal('revision_status', 'Approved');
		setVal('effectivity_date', today());
		['reason', 'details', 'remarks', 'approved_by', 'approved_division', 'approved_designation', 'approved_at'].forEach(function (id) { setVal(id, ''); });
		setVal('page_count', cur.page_count || '');
		setVal('prepared_by', me.full_name || '');
		setVal('prepared_division', me.division || '');
		setVal('prepared_designation', me.position || '');
		setVal('prepared_at', '');
		el('qmRevHead').textContent = 'New revision ' + (max + 1);
		el('qmFiles').classList.add('d-none');
		var b = el('qmBanner');
		b.className = 'qm-banner';
		b.innerHTML = '<i class="ti ti-versions"></i><div><b>New revision ' + (max + 1) + ' of ' + Q.esc(doc.doc_code) + '.</b> It becomes the current revision when saved. Revision ' + Q.esc(cur.revision_no)
			+ (cur.effectivity_date ? ' (effective ' + Q.fmtDate(cur.effectivity_date) + ')' : '') + ' and its files are kept under Revisions.</div>';
		bootstrap.Tab.getOrCreateInstance(el('qmTabDetails')).show();
		setTimeout(function () { el('effectivity_date').focus(); }, 100);
	}

	// a name picked from the people fills their division and position
	function personFill(prefix) {
		var name = el(prefix + '_by').value.trim().toLowerCase();
		var p = (lk.people || []).filter(function (x) { return String(x.full_name).toLowerCase() === name; })[0];
		if (!p) { return; }
		if (p.division && p.division !== '-') { setVal(prefix + '_division', p.division); }
		if (p.position && p.position !== '-') { setVal(prefix + '_designation', p.position); }
	}

	this.__form = function () {
		// any file, in the list, the window or a revision: the preview
		document.addEventListener('click', function (e) {
			var v = e.target.closest('[data-file-view]');
			if (v) { e.preventDefault(); preview(v.getAttribute('data-file-view')); }
		});
		// the preview stops loading when it closes
		el('qmDocModal').addEventListener('hidden.bs.modal', function () { el('qmDocView').innerHTML = ''; });
		var add = el('qmAddBtn');
		if (add) { add.addEventListener('click', function () { __mysys_qmis_manual_ent.__new(); }); }
		['office', 'section_no', 'subject_no', 'unit', 'series_no'].forEach(function (id) { if (el(id)) { el(id).addEventListener('input', code); } });
		if (FORM.pattern === 'free') {
			// typing a code keeps it; clearing it builds it from the fields again
			el('doc_code').addEventListener('input', function () { this.dataset.typed = this.value.trim() ? '1' : ''; if (!this.value.trim()) { code(); } });
		}
		el('prepared_by').addEventListener('change', function () { personFill('prepared'); });
		el('approved_by').addEventListener('change', function () { personFill('approved'); });
		var rev = el('qmReviseBtn');
		if (rev) { rev.addEventListener('click', startRevision); }
		el('qmCancelRevBtn').addEventListener('click', function () { if (doc) { __mysys_qmis_manual_ent.__open(doc.recid); } });

		el('qmForm').addEventListener('submit', function (e) {
			e.preventDefault();
			if (mode === 'view') { return; }
			var files = el('qm_files').files;
			var need = function (id, what) { if (!String(el(id).value).trim()) { toastr.warning(what + ' is required.', 'Check the form', { closeButton: true }); bootstrap.Tab.getOrCreateInstance(el('qmTabDetails')).show(); el(id).focus(); return false; } return true; };
			var labels = { office: FORM.office, unit: 'Functional unit', section_no: FORM.section_no, subject_no: FORM.subject_no, section: 'Section' };
			if (!FORM.need.every(function (k) { return need(k, labels[k]); }) || !need('subject', 'Subject / title')
				|| !need('effectivity_date', 'Effectivity date') || !need('page_count', 'Page count') || !need('reason', mode === 'revise' ? 'The reason for the revision' : 'The reason for the request')
				|| !need('prepared_by', 'Prepared by') || !need('approved_by', 'Approved by')) { return; }
			if (mode !== 'edit' && !files.length) { toastr.warning('Attach the ' + (mode === 'revise' ? 'revised ' : '') + 'document file.', 'Check the form', { closeButton: true }); el('qm_files').focus(); return; }
			var fd = new FormData();
			fd.append('meaction', mode === 'revise' ? 'MAIN-REVISE' : 'MAIN-SAVE');
			fd.append('type', TYPE);
			fd.append('recid', doc ? doc.recid : '');
			HEAD.concat(REV).forEach(function (id) { fd.append(id, el(id).value); });
			for (var i = 0; i < files.length; i++) { fd.append('attachments[]', files[i]); }
			Q.post(ROUTE, fd, el('qmSaveBtn'), mode === 'revise' ? 'Saving revision...' : 'Saving...');
		});

		// remove a wrong file of the current revision (at once)
		el('qmFiles').addEventListener('click', function (e) {
			var b = e.target.closest('[data-file-del]');
			if (!b || !doc) { return; }
			Q.confirm({
				host: el('qmModal'), title: 'Remove this file?', subtitle: b.getAttribute('data-file-name'),
				message: 'It is deleted from revision ' + (doc.current ? doc.current.revision_no : '') + ' (the removal is kept in the history). Earlier revisions are not changed.', verb: 'Remove', icon: 'ti-trash', busyLabel: 'Removing...'
			}, function (done) {
				window.jQuery.ajax({ type: 'POST', url: Q.url + ROUTE, dataType: 'json', data: { meaction: 'FILE-REMOVE', type: TYPE, id: b.getAttribute('data-file-del') } })
					.done(function (d) { toastr.warning(d.message, DEF.label, { timeOut: 2000 }); __mysys_qmis_manual_ent.__open(doc.recid); })
					.fail(function (x) { toastr.error((x.responseJSON && x.responseJSON.error) || 'Not removed. Try again.', DEF.label, { closeButton: true, timeOut: 4000 }); })
					.always(done);
			});
		});

		var del = el('qmDeleteBtn');
		if (del) {
			del.addEventListener('click', function () {
				if (!doc) { return; }
				Q.confirm({
					host: el('qmModal'), title: 'Delete ' + doc.doc_code + '?', subtitle: doc.subject,
					message: 'The document, all ' + (doc.revisions || []).length + ' revision(s) and their files are removed for good. This cannot be undone. Use it only for a wrong entry; a document that changed gets a new revision instead.',
					verb: 'Delete', icon: 'ti-trash', busyLabel: 'Deleting...'
				}, function (done) { done(); Q.post(ROUTE, { meaction: 'MAIN-DELETE', type: TYPE, recid: doc.recid }, del, 'Deleting...'); });
			});
		}
	};
}

document.addEventListener('DOMContentLoaded', function () {
	__mysys_qmis_manual_ent.__form();
	__mysys_qmis_manual_ent.__table();
	// opened from a link or right after a save (?recid=)
	if (window.__qm_open) { __mysys_qmis_manual_ent.__open(window.__qm_open); }
});
