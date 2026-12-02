// QMIS - Document Change Requests: the list and the request window.
// Window modes: 'new' (a new document for a register), 'revise' (a revision of a register
// document: its header comes from the register and stays), 'edit' (the requester, until
// it is approved), 'view'. The header fields follow the register's form
// (MyManualModel::FORMS, lookups.types[key].form), as in the registers themselves.
var __mysys_qmis_dcr_ent = new __mysys_qmis_dcr_ent();
function __mysys_qmis_dcr_ent() {
	const Q = QmisCommon;
	const rows = window.__dcr_rows || [];
	const lk = window.__dcr_lookups || {};
	const TYPES = lk.types || {};
	const perms = window.__dcr_perms || {};
	const me = window.__dcr_me || {};
	const ROUTE = 'qmis/mydcr';
	const HEAD = ['office', 'unit', 'section_no', 'subject_no', 'series_no', 'doc_code', 'section', 'subject'];
	const REV = ['effectivity_date', 'revision_no', 'reason', 'details', 'page_count', 'remarks', 'prepared_by', 'prepared_division', 'prepared_designation', 'prepared_at'];
	// status => [tone, label, icon]
	const STATUS = {
		pending: ['tone-amber', 'For approval', 'ti-hourglass'],
		disapproved: ['tone-red', 'Returned', 'ti-arrow-back-up'],
		approved: ['tone-green', 'Approved', 'ti-circle-check']
	};

	let table = null, filter = 'all', typeFilter = '';
	let dcr = null, mode = 'new', typeKey = '', target = null;
	const fileIndex = {};

	function el(id) { return document.getElementById(id); }
	function fileUrl(id, dl) { return Q.url + ROUTE + '?meaction=FILE&id=' + id + (dl ? '&dl=1' : ''); }
	function today() { var d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
	function setVal(id, v) { var e = el(id); if (!e) { return; } if (e.type === 'date') { e.value = v ? String(v).slice(0, 10) : ''; } else if (e.type === 'datetime-local') { e.value = v ? Q.toInput(v) : ''; } else { e.value = v == null ? '' : v; } }
	function chip(status) { var s = STATUS[status] || STATUS.pending; return '<span class="fods-chip ' + s[0] + '"><span class="fods-dot"></span>' + s[1] + '</span>'; }
	function form() { return (TYPES[typeKey] || {}).form || { office: 'Office', section_no: 'Section no.', subject_no: 'Subject no.', unit: false, series: false, pattern: 'manual', need: ['office', 'section_no', 'subject_no', 'section'] }; }

	function matches(r, key) {
		switch (key) {
			case 'pending': case 'approved': case 'disapproved': return r.status === key;
			case 'new': return r.request_type === 'New';
			case 'revision': return r.request_type === 'Revision';
			case 'mine': return !!r.is_mine;
		}
		return true;
	}

	function renderCards() {
		['pending', 'disapproved', 'approved', 'all'].forEach(function (k) {
			document.querySelector('[data-card-value="' + k + '"]').textContent = rows.filter(function (r) { return matches(r, k); }).length;
		});
		var y = String(new Date().getFullYear());
		var thisYear = rows.filter(function (r) { return String(r.added_at || '').slice(0, 4) === y; }).length;
		document.querySelector('[data-card-label="all"]').textContent = 'Requests · ' + thisYear + ' filed in ' + y;
	}

	function fileChips(files, r) {
		return (files || []).map(function (f) {
			fileIndex[f.recid] = { f: f, code: r.dcr_no + ' · ' + r.doc_code };
			return '<button type="button" class="qm-chip" data-file-view="' + f.recid + '" title="View ' + Q.esc(f.orig_name) + '"><i class="ti ' + Q.fileIcon(f.mime_type, f.orig_name) + '"></i>' + Q.esc(f.orig_name) + '</button>';
		}).join('') || '<span class="text-muted small">No file</span>';
	}

	function canPreview(f) { return f.mime_type === 'application/pdf' || String(f.mime_type || '').indexOf('image/') === 0; }

	function preview(id) {
		var x = fileIndex[id];
		if (!x) { return; }
		var f = x.f, url = fileUrl(f.recid);
		if (!canPreview(f)) { window.location.href = fileUrl(f.recid, true); return; }
		el('dcrDocTitle').textContent = f.orig_name;
		el('dcrDocSub').textContent = [x.code, Q.size(f.file_size)].filter(Boolean).join(' · ');
		el('dcrDocTab').setAttribute('href', url);
		el('dcrDocDownload').setAttribute('href', fileUrl(f.recid, true));
		el('dcrDocView').innerHTML = String(f.mime_type).indexOf('image/') === 0
			? '<img src="' + Q.esc(url) + '" alt="' + Q.esc(f.orig_name) + '">'
			: '<iframe src="' + Q.esc(url) + '" title="' + Q.esc(f.orig_name) + '"></iframe>';
		bootstrap.Modal.getOrCreateInstance(el('dcrDocModal')).show();
	}

	//LIST
	this.__table = function () {
		var $ = window.jQuery;
		$.fn.dataTable.ext.search.push(function (settings, data, idx) {
			if (settings.nTable.id !== 'dcrTable') { return true; }
			var r = settings.aoData[idx]._aData;
			return matches(r, filter) && (!typeFilter || r.type_key === typeFilter);
		});
		table = $('#dcrTable').DataTable({
			data: rows,
			pageLength: 15,
			lengthChange: false,
			autoWidth: false,
			order: [],
			dom: 't<"d-flex flex-wrap justify-content-between align-items-center"ip>',
			language: Q.dtLanguage('<div class="text-center text-muted py-4"><i class="ti ti-file-pencil fs-6 d-block mb-1"></i>No requests' + (!rows.length ? ' yet: click Add document' : ' found') + '</div>'),
			columns: [
				{
					data: 'dcr_no', className: 'cell-primary',
					render: function (v, type, r) {
						if (type !== 'display') { return [r.dcr_no, r.type_label, r.request_type].join(' '); }
						return '<a href="#" class="dcr-open text-decoration-none" data-recid="' + r.recid + '"><span class="qm-code">' + Q.esc(r.dcr_no) + '</span></a>'
							+ '<div class="qm-section">' + Q.esc(r.type_label) + '</div>'
							+ '<span class="fods-chip ' + (r.request_type === 'New' ? 'tone-teal' : 'tone-indigo') + ' mt-1">' + Q.esc(r.request_type) + '</span>'
							+ (+r.comments ? ' <span class="small text-muted"><i class="ti ti-messages"></i> ' + r.comments + '</span>' : '');
					}
				},
				{
					data: 'status',
					render: function (v, type, r) {
						if (type !== 'display') { return v + ' ' + (r.approver_name || ''); }
						return chip(v) + (r.approver_name && v !== 'pending'
							? '<div class="qm-who mt-1">' + (v === 'approved' ? '<i class="ti ti-circle-check text-success"></i> ' : '<i class="ti ti-arrow-back-up text-danger"></i> ') + Q.esc(r.approver_name) + '<br><small>' + Q.fmtDT(r.decided_at) + '</small></div>' : '');
					}
				},
				{
					data: 'doc_code',
					render: function (v, type, r) {
						if (type !== 'display') { return [r.doc_code, r.subject, r.section].join(' '); }
						return '<span class="qm-code">' + Q.esc(r.doc_code) + '</span><div class="qm-subject">' + Q.esc(r.subject) + '</div><div class="qm-section">' + Q.esc(r.section) + '</div>';
					}
				},
				{ data: 'effectivity_date', className: 'd-none d-md-table-cell small text-nowrap', render: function (v, type) { return type === 'display' ? Q.fmtDate(v) : (v || ''); } },
				{ data: 'revision_no', render: function (v, type) { return type === 'display' ? '<span class="qm-rev">' + Q.esc(v) + '</span>' : +v; } },
				{ data: 'files', orderable: false, className: 'd-none d-lg-table-cell', render: function (v, type, r) { return type === 'display' ? fileChips(v, r) : (v || []).map(function (f) { return f.orig_name; }).join(' '); } },
				{
					data: 'prepared_by', className: 'd-none d-xl-table-cell',
					render: function (v, type, r) { return type === 'display' ? '<div class="qm-who">' + Q.esc(v || '—') + (r.prepared_at ? '<br><small>' + Q.fmtDate(r.prepared_at) + '</small>' : '') + '</div>' : (v || ''); }
				},
				{ data: 'updated_at', className: 'd-none d-md-table-cell small text-nowrap', render: function (v, type, r) { return type === 'display' ? Q.ago(v) + '<div class="text-muted">Filed ' + Q.fmtDate(r.added_at) + '</div>' : (v || ''); } },
				{
					data: null, orderable: false, searchable: false, className: 'cell-actions text-end',
					render: function (v, type, r) {
						var decide = perms.approver && r.status === 'pending';
						return '<button type="button" class="fods-icon-btn is-teal dcr-open" data-recid="' + r.recid + '" title="' + (decide ? 'Review' : 'Open') + '"><i class="ti ' + (decide ? 'ti-checklist' : 'ti-eye') + '"></i></button>';
					}
				}
			]
		});
		$('#dcrTableSearch').on('input', function () { table.search(this.value).draw(); });
		Q.options('dcrType', Object.keys(TYPES).map(function (k) { return [k, TYPES[k].label]; }), ['', 'Every register']);
		$('#dcrType').on('change', function () { typeFilter = this.value; table.draw(); });
		var setFilter = Q.filters('dcrTable', function (key) { filter = key; table.draw(); });
		renderCards();
		// the bell opens the page on a card (?stage=)
		var stage = new URLSearchParams(window.location.search).get('stage');
		setFilter(STATUS[stage] ? stage : 'all');
		$(document).on('click', '#dcrTable .dcr-open', function (e) { e.preventDefault(); __mysys_qmis_dcr_ent.__open($(this).data('recid')); });
	};

	//THE WINDOW - the header fields of the register picked
	function applyType() {
		var f = form();
		var labels = { office: f.office, unit: 'Functional unit', section_no: f.section_no, subject_no: f.subject_no, section: 'Section' };
		Object.keys(labels).forEach(function (k) {
			var lab = document.querySelector('#dcrForm [data-label="' + k + '"]');
			if (lab) { lab.textContent = labels[k]; lab.classList.toggle('req', f.need.indexOf(k) >= 0); }
		});
		document.querySelector('[data-part="unit"]').classList.toggle('d-none', !f.unit);
		document.querySelector('[data-part="series_no"]').classList.toggle('d-none', !f.series);
		setVal('dcr_type', (TYPES[typeKey] || {}).code || '');
	}

	// the code by the register's rule (MyManualModel::code), unless a custom one is typed
	function code() {
		if (mode === 'revise' || (dcr && dcr.request_type === 'Revision')) { return; }
		if (el('custom_code').checked) { return; }
		var f = form(), T = TYPES[typeKey] || {};
		var o = el('office').value.trim(), s = el('section_no').value.trim(), n = el('subject_no').value.trim();
		var u = f.unit ? el('unit').value.trim().toUpperCase() : '', x = f.series ? el('series_no').value.trim() : '';
		if (f.pattern === 'form') { el('doc_code').value = u && n ? u + (s ? '-' + s : '') + '-' + n : ''; return; }
		var have = { office: o, unit: u, section_no: s, subject_no: n, section: '1' };
		var ready = f.need.every(function (k) { return !!have[k]; });
		var nos = [s, n].filter(Boolean).join('-');
		el('doc_code').value = ready ? T.code + '-' + o + (u ? '-' + u : '') + (nos ? ' ' + nos : '') + (x ? '-' + x : '') : '';
	}

	function customToggle() {
		var on = el('custom_code').checked, open = mode === 'new' || (mode === 'edit' && dcr && dcr.request_type === 'New');
		el('doc_code').disabled = !(open && on);
		el('doc_code').placeholder = on ? 'Type the document code' : 'Built from the fields';
		if (!on) { code(); }
	}

	function filesHtml(files, canRemove) {
		if (!files || !files.length) { return ''; }
		return files.map(function (f) {
			fileIndex[f.recid] = { f: f, code: dcr ? dcr.dcr_no + ' · ' + dcr.doc_code : '' };
			return '<div class="qm-file"><i class="ti ' + Q.fileIcon(f.mime_type, f.orig_name) + '"></i><div class="qm-file-body"><b class="qm-file-name" data-file-view="' + f.recid + '">' + Q.esc(f.orig_name) + '</b>'
				+ '<small>' + Q.size(f.file_size) + (f.added_at ? ' · added ' + Q.fmtDT(f.added_at) : '') + '</small></div>'
				+ '<div class="qm-file-act"><button type="button" class="fods-icon-btn is-teal" data-file-view="' + f.recid + '" title="' + (canPreview(f) ? 'View' : 'Download') + '"><i class="ti ' + (canPreview(f) ? 'ti-eye' : 'ti-download') + '"></i></button>'
				+ '<a class="fods-icon-btn" href="' + fileUrl(f.recid, true) + '" title="Download"><i class="ti ti-download"></i></a>'
				+ (canRemove ? '<button type="button" class="fods-icon-btn is-danger" data-file-del="' + f.recid + '" data-file-name="' + Q.esc(f.orig_name) + '" title="Remove"><i class="ti ti-trash"></i></button>' : '') + '</div></div>';
		}).join('');
	}

	function initials(n) { var p = String(n || '?').replace(/[^A-Za-z ]/g, ' ').trim().split(/\s+/); return ((p[0] || '?')[0] + (p.length > 1 ? p[p.length - 1][0] : '')).toUpperCase(); }

	function commentsHtml(list) {
		el('dcrCommentCount').textContent = list.length || '';
		if (!list.length) { return '<div class="qm-none">No comments yet.</div>'; }
		return list.map(function (c) {
			var mine = c.username === me.username;
			return '<div class="qm-comment' + (mine ? ' is-mine' : '') + '"><span class="fods-avatar tone-teal">' + Q.esc(initials(c.full_name)) + '</span><div class="qm-comment-body">'
				+ '<div class="qm-comment-head"><b>' + Q.esc(c.full_name || c.username) + '</b><small>' + Q.fmtDT(c.added_at) + '</small></div>'
				+ '<div class="qm-comment-text">' + Q.esc(c.body) + '</div></div></div>';
		}).join('');
	}

	function seenHtml(list) {
		el('dcrSeenCount').textContent = list.length || '';
		if (!list.length) { return '<div class="qm-none">Nobody has opened this request yet.</div>'; }
		return '<div class="qm-seen-sum">Opened by ' + list.length + ' ' + (list.length === 1 ? 'person' : 'people') + '.</div><div class="qm-seen">' + list.map(function (s) {
			return '<div class="qm-seen-item"><span class="fods-avatar tone-teal">' + Q.esc(initials(s.full_name)) + '</span><div><b>' + Q.esc(s.full_name) + '</b>'
				+ '<small>First ' + Q.fmtDT(s.first_seen) + (+s.times > 1 ? ' · last ' + Q.fmtDT(s.last_seen) + ' · ' + s.times + ' times' : '') + '</small></div></div>';
		}).join('') + '</div>';
	}

	function banner(html, tone) {
		var b = el('dcrBanner');
		if (!html) { b.className = 'qm-banner d-none'; return; }
		b.className = 'qm-banner' + (tone ? ' ' + tone : '');
		b.innerHTML = html;
	}

	function applyMode() {
		var canSave = mode === 'new' || mode === 'revise' || mode === 'edit';
		var revision = mode === 'revise' || (dcr && dcr.request_type === 'Revision');
		Q.lockForm('dcrForm', !canSave);
		// a revision keeps the register's header; an edit keeps the register picked
		if (revision) { HEAD.forEach(function (id) { el(id).disabled = true; }); }
		el('dcrCustomWrap').classList.toggle('d-none', revision);
		el('custom_code').disabled = !canSave || revision;
		customToggle();
		el('dcrSaveBtn').classList.toggle('d-none', !canSave);
		el('dcrSaveBtn').textContent = !dcr ? 'File request' : (dcr.status === 'disapproved' ? 'Save and resubmit' : 'Save request');
		el('dcrUpload').classList.toggle('d-none', !canSave);
		el('dcrFilesLabel').classList.toggle('req', !dcr);
		el('dcrFilesLabel').textContent = dcr ? 'Add files' : 'Document file';
		var decide = !!(dcr && dcr.can_decide);
		['dcrApproveBtn', 'dcrDisapproveBtn'].forEach(function (id) { var b = el(id); if (b) { b.classList.toggle('d-none', !decide); } });
		var hist = el('dcrHistoryBtn');
		if (hist) { hist.classList.toggle('d-none', !dcr); hist.setAttribute('data-history-recid', dcr ? dcr.recid : ''); }
		el('dcrDeleteBtn').classList.toggle('d-none', !(dcr && dcr.can_edit));
		['dcrTabComments', 'dcrTabSeen'].forEach(function (id) { el(id).parentNode.classList.toggle('d-none', !dcr); });
	}

	function fill(d) {
		dcr = d;
		HEAD.concat(REV).forEach(function (id) { setVal(id, d ? d[id] : ''); });
		el('custom_code').checked = !!(d && +d.custom_code);
		el('dcr_files').value = '';
		if (d) {
			typeKey = d.type_key;
			applyType();
			setVal('request_type', d.request_type);
			setVal('last_status', d.request_type === 'Revision' && d.register ? 'Revision ' + d.register.revision_no + ' (in effect)' : 'N/A');
			el('dcrTitle').textContent = d.dcr_no + ' · ' + d.doc_code;
			el('dcrSub').textContent = d.request_type + ' · ' + d.type_label + ' · filed by ' + (d.requester_name || d.requested_by) + ' ' + Q.fmtDT(d.added_at);
			el('dcrFiles').innerHTML = filesHtml(d.files, d.can_edit);
			el('dcrComments').innerHTML = commentsHtml(d.comments || []);
			el('dcrSeen').innerHTML = seenHtml(d.seen || []);
			// where it stands
			if (d.status === 'approved') {
				banner('<i class="ti ti-circle-check"></i><div><b>Approved by ' + Q.esc(d.approver_name) + '</b> on ' + Q.fmtDT(d.decided_at) + '. ' + Q.esc(d.doc_code) + ' revision ' + Q.esc(d.revision_no) + ' is in the ' + Q.esc(d.type_label)
					+ ' (<a href="' + Q.url + 'qmis/mymanual?meaction=MAIN&type=' + encodeURIComponent(d.type_key) + '&recid=' + d.document_id + '">open it</a>).' + (d.decision_remarks ? ' Remarks: ' + Q.esc(d.decision_remarks) : '') + '</div>');
			} else if (d.status === 'disapproved') {
				banner('<i class="ti ti-arrow-back-up"></i><div><b>Returned by ' + Q.esc(d.approver_name) + '</b> on ' + Q.fmtDT(d.decided_at) + ': ' + Q.esc(d.decision_remarks) + (d.can_edit ? ' Correct it and save to send it back for approval.' : '') + '</div>', 'is-old');
			} else {
				banner('<i class="ti ti-hourglass"></i><div><b>For approval.</b> ' + (d.request_type === 'Revision' && d.register ? 'Once approved, it becomes revision ' + Q.esc(d.revision_no) + ' of ' + Q.esc(d.register.doc_code) + ' (now at revision ' + Q.esc(d.register.revision_no) + ').' : 'Once approved, ' + Q.esc(d.doc_code) + ' is added to the ' + Q.esc(d.type_label) + '.') + '</div>');
			}
			el('dcrSignSec').classList.toggle('d-none', d.status === 'pending');
			el('dcrSignHead').textContent = d.status === 'approved' ? 'Approved by' : 'Returned by';
			el('dcrSign').innerHTML = d.status === 'pending' ? '' : '<div class="qm-who"><b>' + Q.esc(d.approver_name) + '</b>' + (d.approver_designation ? ' · ' + Q.esc(d.approver_designation) : '') + (d.approver_division ? ' · ' + Q.esc(d.approver_division) : '') + '<br><small>' + Q.fmtDT(d.decided_at) + '</small></div>';
		} else {
			el('dcrFiles').innerHTML = '';
			el('dcrSignSec').classList.add('d-none');
		}
		applyMode();
	}

	function show() {
		bootstrap.Tab.getOrCreateInstance(el('dcrTabDetails')).show();
		bootstrap.Modal.getOrCreateInstance(el('dcrModal')).show();
	}

	// a new document for a register
	this.__new = function (key) {
		typeKey = key;
		target = null;
		mode = 'new';
		fill(null);
		applyType();
		var f = form();
		setVal('office', f.need.indexOf('office') >= 0 ? 'FNRI' : '');
		setVal('request_type', 'New');
		setVal('last_status', 'N/A');
		setVal('revision_no', 0);
		setVal('effectivity_date', today());
		setVal('page_count', 1);
		setVal('prepared_by', me.full_name || '');
		setVal('prepared_division', me.division || '');
		setVal('prepared_designation', me.position || '');
		// registers whose codes are not built from the fields start with a custom code
		el('custom_code').checked = f.pattern === 'free';
		el('dcrTitle').textContent = 'New document · ' + TYPES[key].label;
		el('dcrSub').textContent = 'A request to add a document to the ' + TYPES[key].label + '. Once approved, it goes into the register with its file.';
		banner('');
		applyMode();
		code();
		show();
	};

	// a revision of a register document (from its "Request change")
	this.__revise = function (key, recid) {
		window.jQuery.getJSON(Q.url + ROUTE, { meaction: 'DOC-LOAD', type: key, recid: recid }).done(function (d) {
			typeKey = key;
			target = d;
			mode = 'revise';
			fill(null);
			applyType();
			HEAD.forEach(function (id) { setVal(id, d[id]); });
			var c = d.current || {};
			setVal('request_type', 'Revision');
			setVal('last_status', 'Revision ' + (c.revision_no == null ? '—' : c.revision_no) + ' (in effect)');
			setVal('revision_no', d.next_revision);
			setVal('effectivity_date', today());
			setVal('page_count', c.page_count || 1);
			setVal('prepared_by', me.full_name || '');
			setVal('prepared_division', me.division || '');
			setVal('prepared_designation', me.position || '');
			el('dcrTitle').textContent = 'Revision of ' + d.doc_code;
			el('dcrSub').textContent = d.subject;
			banner('<i class="ti ti-versions"></i><div><b>Revision ' + d.next_revision + ' of ' + Q.esc(d.doc_code) + '.</b> It is now at revision ' + Q.esc(c.revision_no) + (c.effectivity_date ? ', effective ' + Q.fmtDate(c.effectivity_date) : '') + '. Once approved, the new file becomes the current revision and the earlier one is kept.</div>');
			applyMode();
			show();
			setTimeout(function () { el('reason').focus(); }, 300);
		}).fail(function () { toastr.error('The document could not be opened.', 'Oops!', { closeButton: true }); });
	};

	this.__open = function (recid, tab) {
		window.jQuery.getJSON(Q.url + ROUTE, { meaction: 'MAIN-LOAD', recid: recid }).done(function (d) {
			target = null;
			mode = d.can_edit ? 'edit' : 'view';
			fill(d);
			bootstrap.Tab.getOrCreateInstance(el(tab === 'comments' ? 'dcrTabComments' : 'dcrTabDetails')).show();
			bootstrap.Modal.getOrCreateInstance(el('dcrModal')).show();
		}).fail(function () { toastr.error('The request could not be opened.', 'Oops!', { closeButton: true }); });
	};

	function personFill() {
		var name = el('prepared_by').value.trim().toLowerCase();
		var p = (lk.people || []).filter(function (x) { return String(x.full_name).toLowerCase() === name; })[0];
		if (!p) { return; }
		if (p.division && p.division !== '-') { setVal('prepared_division', p.division); }
		if (p.position && p.position !== '-') { setVal('prepared_designation', p.position); }
	}

	function decide(approve) {
		if (!dcr) { return; }
		window.FodsDecision.open({
			host: el('dcrModal'),
			mode: approve ? 'approve' : 'disapprove',
			title: (approve ? 'Approve ' : 'Disapprove ') + dcr.dcr_no,
			subtitle: dcr.doc_code + ' · ' + dcr.subject,
			facts: [['Request', dcr.request_type + ' · ' + dcr.type_label, true], ['Revision', String(dcr.revision_no) + ', effective ' + Q.fmtDate(dcr.effectivity_date)],
				['Prepared by', dcr.prepared_by || '—'],
				['After this', approve ? (dcr.request_type === 'Revision' ? 'Becomes the current revision of ' + dcr.doc_code : dcr.doc_code + ' is added to the ' + dcr.type_label) : 'Returned to the requester']],
			maxlength: 250,
			submit: function (remarks, done) {
				window.jQuery.ajax({
					type: 'POST', url: Q.url + ROUTE, global: false, cache: false,
					data: { recid: dcr.recid, remarks: remarks, meaction: approve ? 'MAIN-APPROVE' : 'MAIN-DISAPPROVE' },
					success: function (out) { window.jQuery('.me-outp-msg').html(out); window.FodsDecision.close(); },
					error: function () { toastr.error('Not saved. Try again.', 'Oops!', { closeButton: true }); },
					complete: done
				});
			}
		});
	}

	function postComment() {
		var body = el('dcrCommentBody').value.trim();
		if (!dcr || !body) { el('dcrCommentBody').focus(); return; }
		var btn = el('dcrCommentBtn');
		btn.disabled = true;
		window.jQuery.ajax({ type: 'POST', url: Q.url + ROUTE, dataType: 'json', data: { meaction: 'COMMENT-ADD', recid: dcr.recid, body: body } })
			.done(function (d) {
				dcr.comments = (dcr.comments || []).concat([d.comment]);
				el('dcrComments').innerHTML = commentsHtml(dcr.comments);
				el('dcrCommentBody').value = '';
				var row = rows.filter(function (r) { return String(r.recid) === String(dcr.recid); })[0];
				if (row) { row.comments = dcr.comments.length; if (table) { table.rows().invalidate().draw(false); } }
			})
			.fail(function (x) { toastr.error((x.responseJSON && x.responseJSON.error) || 'Not posted. Try again.', 'Comments', { closeButton: true }); })
			.always(function () { btn.disabled = false; });
	}

	this.__form = function () {
		document.addEventListener('click', function (e) {
			var v = e.target.closest('[data-file-view]');
			if (v) { e.preventDefault(); preview(v.getAttribute('data-file-view')); return; }
			var n = e.target.closest('[data-dcr-new]');
			if (n) { e.preventDefault(); __mysys_qmis_dcr_ent.__new(n.getAttribute('data-dcr-new')); }
		});
		el('dcrDocModal').addEventListener('hidden.bs.modal', function () { el('dcrDocView').innerHTML = ''; });
		['office', 'unit', 'section_no', 'subject_no', 'series_no'].forEach(function (id) { el(id).addEventListener('input', code); });
		el('custom_code').addEventListener('change', customToggle);
		el('prepared_by').addEventListener('change', personFill);
		var a = el('dcrApproveBtn'), r = el('dcrDisapproveBtn');
		if (a) { a.addEventListener('click', function () { decide(true); }); }
		if (r) { r.addEventListener('click', function () { decide(false); }); }
		el('dcrCommentBtn').addEventListener('click', postComment);
		el('dcrCommentBody').addEventListener('keydown', function (e) { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); postComment(); } });

		el('dcrForm').addEventListener('submit', function (e) {
			e.preventDefault();
			if (mode === 'view') { return; }
			var f = form(), revision = mode === 'revise' || (dcr && dcr.request_type === 'Revision');
			var files = el('dcr_files').files;
			var need = function (id, what) { if (!String(el(id).value).trim()) { toastr.warning(what + ' is required.', 'Check the form', { closeButton: true }); bootstrap.Tab.getOrCreateInstance(el('dcrTabDetails')).show(); el(id).focus(); return false; } return true; };
			var labels = { office: f.office, unit: 'Functional unit', section_no: f.section_no, subject_no: f.subject_no, section: 'Section' };
			if (!revision && (!f.need.every(function (k) { return need(k, labels[k]); }) || !need('subject', 'Subject / title') || (el('custom_code').checked && !need('doc_code', 'The custom document code')))) { return; }
			if (!need('effectivity_date', 'Effectivity date') || !need('reason', 'The reason for the request') || !need('details', 'Details') || !need('page_count', 'Page count') || !need('prepared_by', 'Prepared by')) { return; }
			if (!dcr && !files.length) { toastr.warning('Attach the ' + (revision ? 'revised ' : '') + 'document file.', 'Check the form', { closeButton: true }); el('dcr_files').focus(); return; }
			var fd = new FormData();
			fd.append('meaction', 'MAIN-SAVE');
			fd.append('recid', dcr ? dcr.recid : '');
			fd.append('type', typeKey);
			fd.append('request_type', revision ? 'Revision' : 'New');
			fd.append('document_id', target ? target.recid : (dcr ? dcr.document_id : ''));
			fd.append('custom_code', el('custom_code').checked ? '1' : '');
			HEAD.concat(REV).forEach(function (id) { fd.append(id, el(id).value); });
			for (var i = 0; i < files.length; i++) { fd.append('attachments[]', files[i]); }
			Q.post(ROUTE, fd, el('dcrSaveBtn'), 'Saving...');
		});

		el('dcrFiles').addEventListener('click', function (e) {
			var b = e.target.closest('[data-file-del]');
			if (!b || !dcr) { return; }
			Q.confirm({
				host: el('dcrModal'), title: 'Remove this file?', subtitle: b.getAttribute('data-file-name'),
				message: 'It is deleted from ' + dcr.dcr_no + ' (the removal is kept in the history).', verb: 'Remove', icon: 'ti-trash', busyLabel: 'Removing...'
			}, function (done) {
				window.jQuery.ajax({ type: 'POST', url: Q.url + ROUTE, dataType: 'json', data: { meaction: 'FILE-REMOVE', id: b.getAttribute('data-file-del') } })
					.done(function (d) { toastr.warning(d.message, 'Document change request', { timeOut: 2000 }); __mysys_qmis_dcr_ent.__open(dcr.recid); })
					.fail(function (x) { toastr.error((x.responseJSON && x.responseJSON.error) || 'Not removed. Try again.', 'Document change request', { closeButton: true, timeOut: 4000 }); })
					.always(done);
			});
		});

		el('dcrDeleteBtn').addEventListener('click', function () {
			if (!dcr) { return; }
			Q.confirm({
				host: el('dcrModal'), title: 'Withdraw ' + dcr.dcr_no + '?', subtitle: dcr.doc_code + ' · ' + dcr.subject,
				message: 'The request, its files and comments are removed. The register is not changed.', verb: 'Withdraw', icon: 'ti-trash', busyLabel: 'Withdrawing...'
			}, function (done) { done(); Q.post(ROUTE, { meaction: 'MAIN-DELETE', recid: dcr.recid }, el('dcrDeleteBtn'), 'Withdrawing...'); });
		});
	};
}

document.addEventListener('DOMContentLoaded', function () {
	__mysys_qmis_dcr_ent.__form();
	__mysys_qmis_dcr_ent.__table();
	// opened from a link, the bell or right after a save (?recid=), or "Request change"
	// from a register document (?type=&revise=)
	var rv = window.__dcr_revise || {};
	if (window.__dcr_open) { __mysys_qmis_dcr_ent.__open(window.__dcr_open); }
	else if (rv.type && +rv.recid) { __mysys_qmis_dcr_ent.__revise(rv.type, rv.recid); }
});
