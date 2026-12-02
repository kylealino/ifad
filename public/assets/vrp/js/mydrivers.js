var __mysys_vrp_drivers_ent = new __mysys_vrp_drivers_ent();
function __mysys_vrp_drivers_ent() {
	const V = VrpCommon;
	const rows = window.__vrp_rows || [];
	const perms = window.__vrp_perms || {};
	const FIELDS = ['full_name', 'contact_no', 'license_no', 'license_expiry', 'is_active'];

	let table = null;
	let filter = 'all';
	let editing = null;

	function expiring(r) { var n = V.daysTo(r.license_expiry); return +r.is_active === 1 && n !== null && n <= 60; }
	function docsToCheck(r) { return +r.is_active === 1 && r.docs && r.docs.status !== 'complete'; }
	function lowRating(r) { return +r.rated > 0 && +r.rating_avg < 3; }

	// where the documents stand: chip tone and wording
	const DOC_STATE = {
		complete: ['tone-green', 'Complete'], ok: ['tone-green', 'Valid'], expiring: ['tone-amber', 'Expiring soon'],
		expired: ['tone-red', 'Expired'], missing: ['tone-red', 'Missing']
	};
	function docChip(state, text) { var s = DOC_STATE[state] || DOC_STATE.missing; return '<span class="fods-chip ' + s[0] + '"><span class="fods-dot"></span>' + V.esc(text || s[1]) + '</span>'; }
	function ratingText(avg) { return Number(avg || 0).toFixed(1); }

	function matches(r, key) {
		switch (key) {
			case 'active': return +r.is_active === 1;
			case 'inactive': return +r.is_active !== 1;
			case 'expiring': return expiring(r);
			case 'ontrip': return !!r.on_trip;
			case 'docs': return docsToCheck(r);
			case 'lowrating': return lowRating(r);
		}
		return true;
	}

	function renderCards() {
		['active', 'expiring', 'docs', 'lowrating'].forEach(function (k) {
			document.querySelector('[data-card-value="' + k + '"]').textContent = rows.filter(function (r) { return matches(r, k); }).length;
		});
		var expired = rows.filter(function (r) { return +r.is_active === 1 && V.daysTo(r.license_expiry) !== null && V.daysTo(r.license_expiry) < 0; }).length;
		document.querySelector('[data-card-label="expiring"]').textContent = 'License expiring (60 days)' + (expired ? ' · ' + expired + ' expired' : '');
	}

	this.__table = function () {
		var $ = window.jQuery;
		$.fn.dataTable.ext.search.push(function (settings, data, idx) {
			return settings.nTable.id !== 'drvTable' || filter === 'all' || matches(settings.aoData[idx]._aData, filter);
		});
		table = $('#drvTable').DataTable({
			data: rows,
			pageLength: 10,
			lengthChange: false,
			autoWidth: false,
			order: [[0, 'asc']],
			dom: 't<"d-flex flex-wrap justify-content-between align-items-center"ip>',
			language: $.extend(V.dtLanguage(), { zeroRecords: '<div class="text-center text-muted py-4"><i class="ti ti-steering-wheel fs-6 d-block mb-1"></i>No drivers yet' + (perms.add ? ': click Add driver' : '') + '</div>' }),
			columns: [
				{
					data: 'full_name', className: 'cell-primary',
					render: function (v, type, r) {
						if (type !== 'display') { return [r.full_name, r.contact_no, r.license_no].join(' '); }
						return '<div class="fw-semibold text-dark">' + V.esc(r.full_name) + '</div><div class="small text-muted">' + V.esc(r.contact_no || 'No contact no.') + '</div>';
					}
				},
				{
					data: 'is_active', className: 'cell-right',
					render: function (v, type, r) {
						if (type !== 'display') { return +v; }
						return (+v === 1 ? '<span class="fods-chip tone-green"><span class="fods-dot"></span>Active</span>' : '<span class="fods-chip tone-slate"><span class="fods-dot"></span>Inactive</span>')
							+ (r.on_trip ? '<div class="small text-muted mt-1">On trip ' + V.esc(r.on_trip) + '</div>' : (r.next_trip ? '<div class="small text-muted mt-1">Next trip ' + V.fmtDT(r.next_trip) + '</div>' : ''));
					}
				},
				{
					data: 'license_expiry', className: 'd-none d-md-table-cell small',
					render: function (v, type, r) {
						if (type !== 'display') { return v || ''; }
						var n = V.daysTo(v);
						return V.esc(r.license_no || '—') + (v ? '<div class="' + (n !== null && n < 0 ? 'text-danger fw-semibold' : expiring(r) ? 'text-warning fw-semibold' : 'text-muted') + '">' + (n !== null && n < 0 ? 'Expired ' : 'Expires ') + V.fmtDate(v) + '</div>' : '');
					}
				},
				{
					data: 'docs', className: 'd-none d-md-table-cell small',
					render: function (v, type, r) {
						var st = v ? v.status : 'missing';
						if (type !== 'display') { return { complete: 0, expiring: 1, expired: 2, missing: 3 }[st]; }
						var bad = v ? Object.keys(v.types).filter(function (k) { return v.types[k].state !== 'ok'; }).map(function (k) { return v.types[k].label.replace(/ \(.*\)$/, '') + ': ' + DOC_STATE[v.types[k].state][1].toLowerCase(); }) : [];
						return docChip(st) + '<div class="text-muted mt-1" title="' + V.esc(bad.join('\n')) + '">' + (bad.length ? V.esc(bad[0]) + (bad.length > 1 ? ' +' + (bad.length - 1) + ' more' : '') : (v ? v.count : 0) + ' file' + (v && +v.count === 1 ? '' : 's') + ' on file') + '</div>';
					}
				},
				{
					data: 'rating_avg', className: 'd-none d-lg-table-cell small',
					render: function (v, type, r) {
						if (type !== 'display') { return +r.rated ? +v : -1; }
						if (!+r.rated) { return '<span class="text-muted">Not rated yet</span>'; }
						return '<div class="d-flex align-items-center gap-1">' + V.stars(Math.round(+v)) + '<b class="' + (+v < 3 ? 'text-danger' : '') + '">' + ratingText(v) + '</b></div>'
							+ '<div class="text-muted">' + r.rated + ' rated trip' + (+r.rated === 1 ? '' : 's') + (+r.rating_low ? ' · <span class="text-danger">' + r.rating_low + ' low</span>' : '') + '</div>';
					}
				},
				{ data: 'trips', className: 'd-none d-lg-table-cell small', render: function (v, type, r) { return type === 'display' ? r.trips + ' trip' + (+r.trips === 1 ? '' : 's') + '<div class="text-muted">' + Number(r.km || 0).toLocaleString() + ' km</div>' : +v; } },
				{
					data: null, orderable: false, searchable: false, className: 'cell-actions text-end',
					render: function (v, type, r) {
						return '<div class="d-flex justify-content-end align-items-center gap-1"><button type="button" class="fods-icon-btn drv-tab" data-tab="docs" data-recid="' + r.recid + '" title="Documents"><i class="ti ti-file-certificate"></i></button>'
							+ '<button type="button" class="fods-icon-btn drv-tab" data-tab="rating" data-recid="' + r.recid + '" title="Rating"><i class="ti ti-star"></i></button>'
							+ '<button type="button" class="fods-icon-btn drv-trips" data-recid="' + r.recid + '" title="Trips"><i class="ti ti-route"></i></button>'
							+ '<button type="button" class="fods-icon-btn is-teal drv-edit" data-recid="' + r.recid + '" title="' + (perms.edit ? 'Edit' : 'View') + '"><i class="ti ' + (perms.edit ? 'ti-pencil' : 'ti-eye') + '"></i></button></div>';
					}
				}
			]
		});
		$('#drvTableSearch').on('input', function () { table.search(this.value).draw(); });
		var setFilter = V.filters('drvTable', function (key) { filter = key; table.draw(); });
		renderCards();
		setFilter('all');
		$(document).on('click', '#drvTable .drv-trips', function () {
			var id = String($(this).data('recid'));
			__mysys_vrp_drivers_ent.__edit(rows.filter(function (r) { return String(r.recid) === id; })[0] || null, 'trips');
		});
		$(document).on('click', '#drvTable .drv-tab', function () {
			var id = String($(this).data('recid'));
			__mysys_vrp_drivers_ent.__edit(rows.filter(function (r) { return String(r.recid) === id; })[0] || null, $(this).data('tab'));
		});
		$(document).on('click', '#drvTable .drv-edit', function () {
			var id = String($(this).data('recid'));
			__mysys_vrp_drivers_ent.__edit(rows.filter(function (r) { return String(r.recid) === id; })[0] || null);
		});
	};

	// tab: 'trips' opens on the Trips tab (a saved driver)
	this.__edit = function (r, tab) {
		editing = r;
		document.getElementById('recid').value = r ? r.recid : '';
		V.setFields(FIELDS, r, { is_active: 1 });
		document.getElementById('drvTitle').textContent = r ? r.full_name : 'New driver';
		document.getElementById('drvSub').textContent = r ? (r.trips + ' trip' + (+r.trips === 1 ? '' : 's') + ' driven') : 'Only active drivers can be assigned to trips.';
		var canSave = r ? perms.edit : perms.add;
		V.lockForm('drvForm', !canSave);
		document.getElementById('drvSaveBtn').classList.toggle('d-none', !canSave);
		var del = document.getElementById('drvDeleteBtn');
		if (del) { del.classList.toggle('d-none', !r); }
		var hist = document.getElementById('drvHistoryBtn');
		hist.classList.toggle('d-none', !r);
		hist.setAttribute('data-history-recid', r ? r.recid : '');
		// Trips: a saved driver's recorded trips, loaded each time it opens
		document.getElementById('drvTabTrips').parentNode.classList.toggle('d-none', !r);
		// Documents and Rating: a saved driver only, loaded each time it opens
		['drvTabDocs', 'drvTabRating'].forEach(function (id) { document.getElementById(id).parentNode.classList.toggle('d-none', !r); });
		if (r) { loadDocs(r.recid); loadRating(r.recid); }
		var tabs = { trips: 'drvTabTrips', docs: 'drvTabDocs', rating: 'drvTabRating' };
		bootstrap.Tab.getOrCreateInstance(document.getElementById(r && tabs[tab] ? tabs[tab] : 'drvTabDetails')).show();
		if (r) { V.tripList({ route: 'vrp/mydrivers', by: 'driver', recid: r.recid, el: 'drvTrips', countEl: 'drvTripCount' }); }
		bootstrap.Modal.getOrCreateInstance(document.getElementById('drvModal')).show();
		if (!r) { setTimeout(function () { document.getElementById('full_name').focus(); }, 300); }
	};

	//DOCUMENTS TAB: the required documents and where they stand, then every file kept
	let docTypes = {};
	function docUrl(id, dl) { return V.url + 'vrp/mydrivers?meaction=DOC-FILE&id=' + id + (dl ? '&dl=1' : ''); }

	function drawDocs(d) {
		docTypes = d.types || {};
		var c = d.compliance || { status: 'missing', types: {} };
		document.getElementById('drvDocCount').textContent = d.docs.length ? d.docs.length : '';
		document.getElementById('drvComply').innerHTML = '<div class="vrp-comply-head"><div><b>Documents for audit</b><small>Required: ' + Object.keys(c.types).map(function (k) { return V.esc(c.types[k].label); }).join(', ') + '</small></div>'
			+ docChip(c.status, c.status === 'complete' ? 'Complete' : (c.status === 'expiring' ? 'Expiring soon' : 'Incomplete')) + '</div>'
			+ '<div class="vrp-comply-grid">' + Object.keys(c.types).map(function (k) {
				var t = c.types[k], days = V.daysTo(t.expires_on);
				var note = t.state === 'missing' ? 'Not on file' : (t.expires_on ? (days < 0 ? 'Expired ' + V.fmtDate(t.expires_on) : 'Valid until ' + V.fmtDate(t.expires_on) + (t.state === 'expiring' ? ' (' + days + ' day' + (days === 1 ? '' : 's') + ')' : '')) : 'On file');
				return '<div class="vrp-comply-item is-' + t.state + '"><i class="ti ' + (t.state === 'ok' ? 'ti-circle-check' : 'ti-alert-triangle') + '"></i><div><b>' + V.esc(t.label) + '</b><small>' + V.esc(note) + '</small></div></div>';
			}).join('') + '</div>';
		var sel = document.getElementById('doc_type');
		if (sel && !sel.options.length) {
			sel.innerHTML = Object.keys(docTypes).map(function (k) { return '<option value="' + k + '">' + V.esc(docTypes[k][0]) + (docTypes[k][1] ? ' (required)' : '') + '</option>'; }).join('');
			docTypeChanged();
		}
		document.getElementById('drvDocs').innerHTML = d.docs.length ? '<div class="vrp-doc-list">' + d.docs.map(function (x) {
			var days = V.daysTo(x.expires_on), state = !x.expires_on ? 'ok' : (days < 0 ? 'expired' : (days <= 60 ? 'expiring' : 'ok'));
			var thumb = +x.is_image ? '<img src="' + docUrl(x.recid) + '" alt="" loading="lazy">' : '<i class="ti ti-file-text"></i>';
			return '<div class="vrp-doc"><a class="vrp-doc-thumb" href="' + docUrl(x.recid) + '" target="_blank" rel="noopener" title="Open ' + V.esc(x.orig_name) + '">' + thumb + '</a>'
				+ '<div class="vrp-doc-body"><div class="d-flex flex-wrap align-items-center gap-2"><b>' + V.esc((docTypes[x.doc_type] || ['Document'])[0]) + '</b>'
				+ (x.expires_on ? docChip(state, state === 'expired' ? 'Expired ' + V.fmtDate(x.expires_on) : 'Until ' + V.fmtDate(x.expires_on)) : '') + '</div>'
				+ '<small>' + [x.doc_no ? 'No. ' + V.esc(x.doc_no) : '', x.issued_on ? 'Issued ' + V.fmtDate(x.issued_on) : '', x.remarks ? V.esc(x.remarks) : ''].filter(Boolean).join(' · ') + '</small>'
				+ '<small class="text-muted">' + V.esc(x.orig_name) + ' · added ' + V.fmtDT(x.added_at) + ' by ' + V.esc(x.added_by) + '</small></div>'
				+ '<div class="vrp-doc-act"><a class="fods-icon-btn" href="' + docUrl(x.recid) + '" target="_blank" rel="noopener" title="View"><i class="ti ti-eye"></i></a>'
				+ '<a class="fods-icon-btn" href="' + docUrl(x.recid, true) + '" title="Download"><i class="ti ti-download"></i></a>'
				+ (perms.edit ? '<button type="button" class="fods-icon-btn is-danger" data-doc-del="' + x.recid + '" title="Remove"><i class="ti ti-trash"></i></button>' : '') + '</div></div>';
		}).join('') + '</div>'
			: '<div class="text-center text-muted py-4"><i class="ti ti-file-certificate fs-6 d-block mb-1"></i>No documents on file yet' + (perms.edit ? ': add the license, clearance and medical certificate above.' : '.') + '</div>';
	}

	function loadDocs(id) {
		document.getElementById('drvDocs').innerHTML = '<div class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading documents...</div>';
		document.getElementById('drvComply').innerHTML = '';
		document.getElementById('drvDocCount').textContent = '';
		window.jQuery.getJSON(V.url + 'vrp/mydrivers', { meaction: 'DOCS', recid: id }).done(function (d) {
			if (editing && String(editing.recid) === String(id)) { drawDocs(d); }
		}).fail(function () { document.getElementById('drvDocs').innerHTML = '<div class="text-danger small">The documents could not be loaded.</div>'; });
	}

	// the number and expiry fields fit the kind of document
	function docTypeChanged() {
		var sel = document.getElementById('doc_type');
		if (!sel) { return; }
		var t = docTypes[sel.value] || ['', false, false];
		document.getElementById('docExpBox').classList.toggle('d-none', !t[2]);
		document.getElementById('docNoLabel').textContent = sel.value === 'license' ? 'License no.' : 'Document no.';
	}

	// after an upload / removal: the list row (documents, license) follows
	function syncRow(d) {
		if (!editing) { return; }
		editing.docs = d.compliance;
		if (d.driver) {
			editing.license_no = d.driver.license_no;
			editing.license_expiry = d.driver.license_expiry;
			document.getElementById('license_no').value = d.driver.license_no || '';
			document.getElementById('license_expiry').value = d.driver.license_expiry || '';
		}
		if (table) { table.rows().invalidate().draw(false); }
		renderCards();
	}

	//RATING TAB: the average, each star, the issues ticked, and the latest rated trips
	function loadRating(id) {
		var el = document.getElementById('drvRating');
		el.innerHTML = '<div class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading ratings...</div>';
		document.getElementById('drvRateCount').textContent = '';
		window.jQuery.getJSON(V.url + 'vrp/mydrivers', { meaction: 'RATING', recid: id }).done(function (d) {
			if (!editing || String(editing.recid) !== String(id)) { return; }
			document.getElementById('drvRateCount').textContent = d.count ? ratingText(d.avg) : '';
			if (!d.count) { el.innerHTML = '<div class="text-center text-muted py-4"><i class="ti ti-star fs-6 d-block mb-1"></i>No rated trips yet. Requesters rate a trip after it is closed.</div>'; return; }
			var max = Math.max.apply(null, Object.keys(d.stars).map(function (k) { return d.stars[k]; })) || 1;
			var tagList = function (list, tone) {
				return list.length ? list.map(function (t) { return '<li class="is-' + tone + '"><span>' + V.esc(t.tag) + '<small>' + V.esc(t.group) + '</small></span><b>' + t.count + 'x</b></li>'; }).join('') : '<li class="is-none">None</li>';
			};
			el.innerHTML = '<div class="vrp-rate-sum"><div class="vrp-rate-big"><div class="num' + (d.avg < 3 ? ' is-low' : '') + '">' + ratingText(d.avg) + '</div>' + V.stars(Math.round(d.avg))
				+ '<small>' + d.count + ' rated trip' + (d.count === 1 ? '' : 's') + '</small></div>'
				+ '<div class="vrp-rate-bars">' + [5, 4, 3, 2, 1].map(function (s) {
					var n = d.stars[s] || 0;
					return '<div class="bar-row"><span>' + s + ' <i class="ti ti-star"></i></span><div class="bar"><i class="s' + s + '" style="width:' + Math.round(n / max * 100) + '%"></i></div><b>' + n + '</b></div>';
				}).join('') + '</div></div>'
				+ '<div class="row g-3 mb-3"><div class="col-md-6"><div class="vrp-rate-cap"><i class="ti ti-alert-triangle"></i>Issues reported</div><ul class="vrp-rate-tags">' + tagList(d.issues, 'bad') + '</ul></div>'
				+ '<div class="col-md-6"><div class="vrp-rate-cap"><i class="ti ti-thumb-up"></i>Praised for</div><ul class="vrp-rate-tags">' + tagList(d.praise, 'good') + '</ul></div></div>'
				+ '<div class="vrp-rate-cap"><i class="ti ti-message-circle"></i>Feedback, latest first</div><div class="vrp-rate-list">' + d.recent.map(function (t) {
					var tags = String(t.feedback_tags || '').split(';').map(function (x) { return x.trim(); }).filter(Boolean);
					return '<div class="vrp-rate-item' + (+t.rating <= 2 ? ' is-low' : '') + '"><div class="d-flex flex-wrap justify-content-between gap-2"><div class="d-flex flex-wrap align-items-center gap-2">' + V.stars(+t.rating)
						+ '<a href="' + V.url + 'vrp/myrequest?meaction=MAIN&recid=' + t.recid + '" target="_blank" rel="noopener"><b>' + V.esc(t.request_no) + '</b></a><span class="text-muted">' + V.esc(t.destination || '') + '</span></div>'
						+ '<small class="text-muted">' + V.esc(t.requester_name || '') + ' · ' + V.fmtDate(t.feedback_at || t.schedule_start) + '</small></div>'
						+ (tags.length ? '<div class="vrp-tag-list mt-1">' + tags.map(function (x) { return '<span>' + V.esc(x) + '</span>'; }).join('') + '</div>' : '')
						+ (t.feedback ? '<div class="vrp-rate-text">' + V.esc(t.feedback) + '</div>' : '') + '</div>';
				}).join('') + '</div>';
		}).fail(function () { el.innerHTML = '<div class="text-danger small">The ratings could not be loaded.</div>'; });
	}

	// documents: upload / remove take effect at once (JSON), then the tab and the list follow
	function docEvents() {
		var up = document.getElementById('docUploadBtn');
		if (up) {
			document.getElementById('doc_type').addEventListener('change', docTypeChanged);
			up.addEventListener('click', function () {
				if (!editing) { return; }
				var file = document.getElementById('doc_file').files[0];
				if (!file) { toastr.warning('Choose the file: a photo or a PDF of the document.', 'Documents', { closeButton: true }); return; }
				var fd = new FormData();
				var put = { meaction: 'DOC-UPLOAD', driver_id: editing.recid, doc_type: document.getElementById('doc_type').value, doc_no: document.getElementById('doc_no').value,
					issued_on: document.getElementById('doc_issued').value, expires_on: document.getElementById('doc_expires').value, remarks: document.getElementById('doc_remarks').value };
				Object.keys(put).forEach(function (k) { fd.append(k, put[k]); });
				fd.append('attachments[]', file);
				var html = up.innerHTML;
				up.disabled = true;
				up.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Uploading...';
				window.jQuery.ajax({ type: 'POST', url: V.url + 'vrp/mydrivers', data: fd, processData: false, contentType: false, dataType: 'json' })
					.done(function (d) {
						toastr.success(d.message, 'Documents', { timeOut: 2000 });
						['doc_no', 'doc_issued', 'doc_expires', 'doc_remarks', 'doc_file'].forEach(function (id) { document.getElementById(id).value = ''; });
						drawDocs(d);
						syncRow(d);
					})
					.fail(function (x) { toastr.error((x.responseJSON && x.responseJSON.error) || 'Not uploaded. Try again.', 'Documents', { closeButton: true, timeOut: 4000 }); })
					.always(function () { up.disabled = false; up.innerHTML = html; });
			});
		}
		document.getElementById('drvDocs').addEventListener('click', function (e) {
			var b = e.target.closest('[data-doc-del]');
			if (!b) { return; }
			var item = b.closest('.vrp-doc');
			V.confirm({
				host: document.getElementById('drvModal'), title: 'Remove this document?',
				subtitle: item ? item.querySelector('.vrp-doc-body b').textContent : '',
				message: 'The file is deleted and the removal is kept in the driver history.', verb: 'Remove', icon: 'ti-trash', busyLabel: 'Removing...'
			}, function (done) {
				window.jQuery.ajax({ type: 'POST', url: V.url + 'vrp/mydrivers', dataType: 'json', data: { meaction: 'DOC-REMOVE', id: b.getAttribute('data-doc-del') } })
					.done(function (d) { toastr.warning(d.message, 'Documents', { timeOut: 2000 }); drawDocs(d); syncRow(d); })
					.fail(function (x) { toastr.error((x.responseJSON && x.responseJSON.error) || 'Not removed. Try again.', 'Documents', { closeButton: true }); })
					.always(done);
			});
		});
		// Enter in the upload fields must not save the driver form
		document.getElementById('drvPaneDocs').addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); } });
	}

	this.__form = function () {
		docEvents();
		var add = document.getElementById('drvAddBtn');
		if (add) { add.addEventListener('click', function () { __mysys_vrp_drivers_ent.__edit(null); }); }
		document.getElementById('drvForm').addEventListener('submit', function (e) {
			e.preventDefault();
			var data = V.getFields(FIELDS);
			data.recid = document.getElementById('recid').value;
			data.meaction = 'MAIN-SAVE';
			V.post('vrp/mydrivers', data, document.getElementById('drvSaveBtn'));
		});
		var del = document.getElementById('drvDeleteBtn');
		if (del) {
			del.addEventListener('click', function () {
				if (!editing) { return; }
				V.confirm({
					host: document.getElementById('drvModal'), title: 'Delete driver ' + editing.full_name + '?', subtitle: editing.contact_no || '',
					message: 'The driver and their documents on file are removed for good. This cannot be undone. To keep the record, switch them to inactive instead.', verb: 'Delete', icon: 'ti-trash', busyLabel: 'Deleting...'
				}, function (done) { done(); V.post('vrp/mydrivers', { recid: editing.recid, meaction: 'MAIN-DELETE' }, del, 'Deleting...'); });
			});
		}
	};
}

document.addEventListener('DOMContentLoaded', function () {
	__mysys_vrp_drivers_ent.__form();
	__mysys_vrp_drivers_ent.__table();
});
