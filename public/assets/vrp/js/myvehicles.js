var __mysys_vrp_vehicles_ent = new __mysys_vrp_vehicles_ent();
function __mysys_vrp_vehicles_ent() {
	const V = VrpCommon;
	const rows = window.__vrp_rows || [];
	const lk = window.__vrp_lookups || {};
	const perms = window.__vrp_perms || {};
	const FIELDS = ['plate_no', 'vehicle_name', 'vehicle_type', 'seats', 'fuel_type', 'km_per_liter', 'odometer', 'status', 'remarks'];

	let table = null;
	let filter = 'all';
	let editing = null;

	function due(r) { var n = V.daysTo(r.next_due); return n !== null && n <= 30 && r.status !== 'retired'; }

	function matches(r, key) {
		if (key === 'all') { return true; }
		if (key === 'ontrip') { return !!r.on_trip; }
		if (key === 'due') { return due(r); }
		if (key === 'papers') { return papersToCheck(r); }
		return r.status === key;
	}

	function renderCards() {
		var inUse = rows.filter(function (r) { return r.status !== 'retired'; });
		var n = function (k) { return rows.filter(function (r) { return matches(r, k); }).length; };
		document.querySelector('[data-card-value="available"]').textContent = n('available') + ' / ' + inUse.length;
		document.querySelector('[data-card-label="available"]').textContent = 'Available of ' + inUse.length + ' in the fleet';
		document.querySelector('[data-card-value="maintenance"]').textContent = n('maintenance');
		document.querySelector('[data-card-value="ontrip"]').textContent = n('ontrip');
		document.querySelector('[data-card-value="due"]').textContent = n('due');
	}

	function statusChip(r) {
		var t = { available: ['tone-green', 'Available'], maintenance: ['tone-amber', 'Under maintenance'], retired: ['tone-slate', 'Retired'] }[r.status] || ['tone-slate', r.status];
		return '<span class="fods-chip ' + t[0] + '"><span class="fods-dot"></span>' + t[1] + '</span>'
			+ (r.on_trip ? '<div class="small text-muted mt-1">On trip ' + V.esc(r.on_trip) + '</div>' : (r.next_trip ? '<div class="small text-muted mt-1">Next trip ' + V.fmtDT(r.next_trip) + '</div>' : ''));
	}

	this.__table = function () {
		var $ = window.jQuery;
		$.fn.dataTable.ext.search.push(function (settings, data, idx) {
			return settings.nTable.id !== 'vehTable' || matches(settings.aoData[idx]._aData, filter);
		});
		table = $('#vehTable').DataTable({
			data: rows,
			pageLength: 10,
			lengthChange: false,
			autoWidth: false,
			order: [[0, 'asc']],
			dom: 't<"d-flex flex-wrap justify-content-between align-items-center"ip>',
			language: $.extend(V.dtLanguage(), { zeroRecords: '<div class="text-center text-muted py-4"><i class="ti ti-car fs-6 d-block mb-1"></i>No vehicles yet' + (perms.add ? ': click Add vehicle' : '') + '</div>' }),
			columns: [
				{
					data: 'plate_no', className: 'cell-primary',
					render: function (v, type, r) {
						if (type !== 'display') { return [r.plate_no, r.vehicle_name, r.vehicle_type].join(' '); }
						return '<div class="fw-semibold text-dark">' + V.esc(r.plate_no) + '</div><div class="small text-muted">' + V.esc(r.vehicle_name) + ' · ' + V.esc(r.vehicle_type || '—')
							+ (+r.seats ? ' · ' + r.seats + ' seats' : '') + (r.fuel_type ? ' · ' + V.esc(r.fuel_type) : '') + (+r.km_per_liter ? ' · ' + V.num(r.km_per_liter) + ' km/L' : '') + '</div>';
					}
				},
				{ data: 'status', className: 'cell-right', render: function (v, type, r) { return type === 'display' ? statusChip(r) : v; } },
				{ data: 'odometer', className: 'd-none d-md-table-cell', render: function (v, type) { return type === 'display' ? Number(v || 0).toLocaleString() + ' km' : +v; } },
				{
					data: 'docs', className: 'd-none d-md-table-cell small',
					render: function (v, type, r) {
						var st = v ? v.status : 'missing';
						if (type !== 'display') { return { complete: 0, expiring: 1, expired: 2, missing: 3 }[st]; }
						var bad = v ? Object.keys(v.types).filter(function (k) { return v.types[k].state !== 'ok'; }).map(function (k) { return v.types[k].label.replace(/ \(.*\)$/, '') + ': ' + DOC_STATE[v.types[k].state][1].toLowerCase(); }) : [];
						return docChip(st) + '<div class="text-muted mt-1" title="' + V.esc(bad.join('\n')) + '">' + (bad.length ? V.esc(bad[0]) + (bad.length > 1 ? ' +' + (bad.length - 1) + ' more' : '') : 'All papers valid')
							+ (v && +v.stickers ? ' · ' + v.stickers + ' sticker' + (+v.stickers === 1 ? '' : 's') : '') + '</div>';
					}
				},
				{ data: 'trips', className: 'd-none d-lg-table-cell small', render: function (v, type, r) { return type === 'display' ? r.trips + ' trip' + (+r.trips === 1 ? '' : 's') + '<div class="text-muted">' + Number(r.km || 0).toLocaleString() + ' km</div>' : +v; } },
				{
					data: 'maintenance_cost', className: 'd-none d-lg-table-cell small',
					render: function (v, type, r) {
						if (type !== 'display') { return +v; }
						var n = V.daysTo(r.next_due);
						return V.money(v) + '<div class="text-muted">' + (r.last_service ? 'Last ' + V.fmtDate(r.last_service) : 'No records yet') + '</div>'
							+ (+r.cost_year > 0 ? '<div class="text-muted">' + V.money(r.cost_year) + ' spent this year</div>' : '')
							+ (due(r) ? '<div class="fw-semibold ' + (n < 0 ? 'text-danger' : 'text-warning') + '">' + (n < 0 ? 'Overdue since ' : 'Due ') + V.fmtDate(r.next_due) + '</div>' : '');
					}
				},
				{
					data: null, orderable: false, searchable: false, className: 'cell-actions text-end',
					render: function (v, type, r) {
						return '<div class="d-flex justify-content-end align-items-center gap-1">'
							+ (perms.maintenance ? '<a class="fods-icon-btn" href="' + V.url + 'vrp/mymaintenance?meaction=MAIN&for=v' + r.recid + '" title="Maintenance records"><i class="ti ti-list-details"></i></a>' : '')
							+ '<button type="button" class="fods-icon-btn veh-tab" data-tab="docs" data-recid="' + r.recid + '" title="Documents and stickers"><i class="ti ti-file-certificate"></i></button>'
							+ '<button type="button" class="fods-icon-btn veh-tab" data-tab="costs" data-recid="' + r.recid + '" title="Costs"><i class="ti ti-receipt"></i></button>'
							+ '<button type="button" class="fods-icon-btn veh-trips" data-recid="' + r.recid + '" title="Trips"><i class="ti ti-route"></i></button>'
							+ '<button type="button" class="fods-icon-btn is-teal veh-edit" data-recid="' + r.recid + '" title="' + (perms.edit ? 'Edit' : 'View') + '"><i class="ti ' + (perms.edit ? 'ti-pencil' : 'ti-eye') + '"></i></button></div>';
					}
				}
			]
		});
		$('#vehTableSearch').on('input', function () { table.search(this.value).draw(); });
		var setFilter = V.filters('vehTable', function (key) { filter = key; table.draw(); });
		renderCards();
		setFilter('all');
		$(document).on('click', '#vehTable .veh-trips', function () {
			var id = String($(this).data('recid'));
			__mysys_vrp_vehicles_ent.__edit(rows.filter(function (r) { return String(r.recid) === id; })[0] || null, 'trips');
		});
		$(document).on('click', '#vehTable .veh-tab', function () {
			var id = String($(this).data('recid'));
			__mysys_vrp_vehicles_ent.__edit(rows.filter(function (r) { return String(r.recid) === id; })[0] || null, $(this).data('tab'));
		});
		$(document).on('click', '#vehTable .veh-edit', function () {
			var id = String($(this).data('recid'));
			__mysys_vrp_vehicles_ent.__edit(rows.filter(function (r) { return String(r.recid) === id; })[0] || null);
		});
	};

	// tab: 'trips' opens on the Trips tab (a saved vehicle)
	this.__edit = function (r, tab) {
		editing = r;
		document.getElementById('recid').value = r ? r.recid : '';
		V.setFields(FIELDS, r, { status: 'available', fuel_type: 'Diesel', vehicle_type: 'Van' });
		document.getElementById('vehTitle').textContent = r ? r.plate_no : 'New vehicle';
		document.getElementById('vehSub').textContent = r ? r.vehicle_name : 'Only available vehicles can be booked for trips.';
		var canSave = r ? perms.edit : perms.add;
		V.lockForm('vehForm', !canSave);
		document.getElementById('vehSaveBtn').classList.toggle('d-none', !canSave);
		var del = document.getElementById('vehDeleteBtn');
		if (del) { del.classList.toggle('d-none', !r); }
		var hist = document.getElementById('vehHistoryBtn');
		hist.classList.toggle('d-none', !r);
		hist.setAttribute('data-history-recid', r ? r.recid : '');
		// Trips: a saved vehicle's recorded trips, loaded each time it opens
		document.getElementById('vehTabTrips').parentNode.classList.toggle('d-none', !r);
		// Documents and Costs: a saved vehicle only, loaded each time it opens (Costs: this year)
		['vehTabDocs', 'vehTabCosts'].forEach(function (id) { document.getElementById(id).parentNode.classList.toggle('d-none', !r); });
		if (r) { costYear = new Date().getFullYear(); loadDocs(r.recid); loadCosts(r.recid); }
		var tabs = { trips: 'vehTabTrips', docs: 'vehTabDocs', costs: 'vehTabCosts' };
		bootstrap.Tab.getOrCreateInstance(document.getElementById(r && tabs[tab] ? tabs[tab] : 'vehTabDetails')).show();
		if (r) { V.tripList({ route: 'vrp/myvehicles', by: 'vehicle', recid: r.recid, el: 'vehTrips', countEl: 'vehTripCount' }); }
		bootstrap.Modal.getOrCreateInstance(document.getElementById('vehModal')).show();
		if (!r) { setTimeout(function () { document.getElementById('plate_no').focus(); }, 300); }
	};

	//DOCUMENTS TAB: the papers (required ones and where they stand) and the stickers that apply
	let docTypes = {};
	const DOC_STATE = {
		complete: ['tone-green', 'Complete'], ok: ['tone-green', 'Valid'], expiring: ['tone-amber', 'Expiring soon'],
		expired: ['tone-red', 'Expired'], missing: ['tone-red', 'Missing']
	};
	function docChip(state, text) { var s = DOC_STATE[state] || DOC_STATE.missing; return '<span class="fods-chip ' + s[0] + '"><span class="fods-dot"></span>' + V.esc(text || s[1]) + '</span>'; }
	function papersToCheck(r) { return r.status !== 'retired' && r.docs && r.docs.status !== 'complete'; }
	function docUrl(id, dl) { return V.url + 'vrp/myvehicles?meaction=DOC-FILE&id=' + id + (dl ? '&dl=1' : ''); }

	function docItem(x) {
		var t = docTypes[x.doc_type] || ['Document', 'doc'];
		var days = V.daysTo(x.expires_on), state = !x.expires_on ? 'ok' : (days < 0 ? 'expired' : (days <= 60 ? 'expiring' : 'ok'));
		var thumb = +x.has_file ? (+x.is_image ? '<img src="' + docUrl(x.recid) + '" alt="" loading="lazy">' : '<i class="ti ti-file-text"></i>') : '<i class="ti ' + (t[1] === 'sticker' ? 'ti-sticker' : 'ti-file') + '"></i>';
		var open = +x.has_file ? '<a class="vrp-doc-thumb" href="' + docUrl(x.recid) + '" target="_blank" rel="noopener" title="Open ' + V.esc(x.orig_name) + '">' + thumb + '</a>' : '<span class="vrp-doc-thumb" title="No file">' + thumb + '</span>';
		return '<div class="vrp-doc">' + open
			+ '<div class="vrp-doc-body"><div class="d-flex flex-wrap align-items-center gap-2"><b>' + V.esc(t[0]) + '</b>'
			+ (x.expires_on ? docChip(state, state === 'expired' ? 'Expired ' + V.fmtDate(x.expires_on) : 'Until ' + V.fmtDate(x.expires_on)) : '') + '</div>'
			+ '<small>' + [x.doc_no ? 'No. ' + V.esc(x.doc_no) : '', x.issued_on ? 'Issued ' + V.fmtDate(x.issued_on) : '', +x.amount > 0 ? 'Paid ' + V.money(x.amount) : '', x.remarks ? V.esc(x.remarks) : ''].filter(Boolean).join(' · ') + '</small>'
			+ '<small class="text-muted">' + (+x.has_file ? V.esc(x.orig_name) + ' · ' : 'No file · ') + 'added ' + V.fmtDT(x.added_at) + ' by ' + V.esc(x.added_by) + '</small></div>'
			+ '<div class="vrp-doc-act">' + (+x.has_file ? '<a class="fods-icon-btn" href="' + docUrl(x.recid) + '" target="_blank" rel="noopener" title="View"><i class="ti ti-eye"></i></a><a class="fods-icon-btn" href="' + docUrl(x.recid, true) + '" title="Download"><i class="ti ti-download"></i></a>' : '')
			+ (perms.edit ? '<button type="button" class="fods-icon-btn is-danger" data-vdoc-del="' + x.recid + '" title="Remove"><i class="ti ti-trash"></i></button>' : '') + '</div></div>';
	}

	function drawDocs(d) {
		docTypes = d.types || {};
		var c = d.compliance || { status: 'missing', types: {} };
		document.getElementById('vehDocCount').textContent = d.docs.length ? d.docs.length : '';
		document.getElementById('vehComply').innerHTML = '<div class="vrp-comply-head"><div><b>Papers for audit</b><small>Required: ' + Object.keys(c.types).map(function (k) { return V.esc(c.types[k].label); }).join(', ') + '</small></div>'
			+ docChip(c.status, c.status === 'complete' ? 'Complete' : (c.status === 'expiring' ? 'Expiring soon' : 'Incomplete')) + '</div>'
			+ '<div class="vrp-comply-grid">' + Object.keys(c.types).map(function (k) {
				var t = c.types[k], days = V.daysTo(t.expires_on);
				var note = t.state === 'missing' ? 'Not on file' : (t.expires_on ? (days < 0 ? 'Expired ' + V.fmtDate(t.expires_on) : 'Valid until ' + V.fmtDate(t.expires_on) + (t.state === 'expiring' ? ' (' + days + ' day' + (days === 1 ? '' : 's') + ')' : '')) : 'On file');
				return '<div class="vrp-comply-item is-' + t.state + '"><i class="ti ' + (t.state === 'ok' ? 'ti-circle-check' : 'ti-alert-triangle') + '"></i><div><b>' + V.esc(t.label) + '</b><small>' + V.esc(note) + '</small></div></div>';
			}).join('') + '</div>';
		var sel = document.getElementById('vdoc_type');
		if (sel && !sel.options.length) {
			var group = function (g, title) {
				return '<optgroup label="' + title + '">' + Object.keys(docTypes).filter(function (k) { return docTypes[k][1] === g; })
					.map(function (k) { return '<option value="' + k + '">' + V.esc(docTypes[k][0]) + (docTypes[k][2] ? ' (required)' : '') + '</option>'; }).join('') + '</optgroup>';
			};
			sel.innerHTML = group('doc', 'Papers') + group('sticker', 'Stickers and passes (only those that apply)');
			docTypeChanged();
		}
		var papers = d.docs.filter(function (x) { return (docTypes[x.doc_type] || [])[1] !== 'sticker'; });
		var stickers = d.docs.filter(function (x) { return (docTypes[x.doc_type] || [])[1] === 'sticker'; });
		document.getElementById('vehDocs').innerHTML = '<div class="vrp-rate-cap"><i class="ti ti-file-certificate"></i>Papers on file</div>'
			+ (papers.length ? '<div class="vrp-doc-list mb-3">' + papers.map(docItem).join('') + '</div>' : '<div class="vrp-doc-none mb-3">No papers on file yet' + (perms.edit ? ': add the CR, the OR and the insurance policy above.' : '.') + '</div>')
			+ '<div class="vrp-rate-cap"><i class="ti ti-sticker"></i>Stickers and passes</div>'
			+ (stickers.length ? '<div class="vrp-doc-list">' + stickers.map(docItem).join('') + '</div>' : '<div class="vrp-doc-none">None recorded. Add the RFID, LTO, gate pass or other stickers this vehicle has, if any.</div>');
	}

	function loadDocs(id) {
		document.getElementById('vehDocs').innerHTML = '<div class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading documents...</div>';
		document.getElementById('vehComply').innerHTML = '';
		document.getElementById('vehDocCount').textContent = '';
		window.jQuery.getJSON(V.url + 'vrp/myvehicles', { meaction: 'DOCS', recid: id }).done(function (d) {
			if (editing && String(editing.recid) === String(id)) { drawDocs(d); }
		}).fail(function () { document.getElementById('vehDocs').innerHTML = '<div class="text-danger small">The documents could not be loaded.</div>'; });
	}

	// the fields fit what is picked: expiry only where it has one, a file optional for stickers
	function docTypeChanged() {
		var sel = document.getElementById('vdoc_type');
		if (!sel) { return; }
		var t = docTypes[sel.value] || ['', 'doc', false, false, true];
		var rfid = sel.value.indexOf('rfid_') === 0;
		document.getElementById('vdocExpBox').classList.toggle('d-none', !t[3]);
		document.getElementById('vdocNoLabel').textContent = rfid ? 'RFID account / sticker no.' : (t[1] === 'sticker' ? 'Sticker no.' : (sel.value === 'insurance' ? 'Policy no.' : (sel.value === 'cr' || sel.value === 'or' ? sel.value.toUpperCase() + ' no.' : 'Document no.')));
		document.getElementById('vdocNoLabel').classList.toggle('req', rfid);
		document.getElementById('vdocFileLabel').textContent = t[4] ? 'File' : 'Photo (optional)';
		document.getElementById('vdocFileLabel').classList.toggle('req', !!t[4]);
	}

	function syncRow(d) {
		if (!editing) { return; }
		editing.docs = d.compliance;
		if (table) { table.rows().invalidate().draw(false); }
		renderCards();
	}

	//COSTS TAB: fuel (closed trips), maintenance records and renewal fees for a year, from what is recorded
	let costYear = new Date().getFullYear();
	function loadCosts(id) {
		var el = document.getElementById('vehCosts');
		el.innerHTML = '<div class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading costs...</div>';
		window.jQuery.getJSON(V.url + 'vrp/myvehicles', { meaction: 'COSTS', recid: id, year: costYear }).done(function (d) {
			if (!editing || String(editing.recid) !== String(id)) { return; }
			var t = d.totals, years = d.years.slice();
			if (years.indexOf(costYear) < 0 && costYear) { years.unshift(costYear); years.sort(function (a, b) { return b - a; }); }
			var KIND = { fuel: ['Fuel', 'ti-gas-station', 'k-fuel'], service: ['Maintenance and repairs', 'ti-tool', 'k-service'], renewal: ['Registration, insurance and fees', 'ti-file-certificate', 'k-renewal'] };
			var tile = function (lbl, val, sub) { return '<div class="vrp-trip-tile"><div class="lbl">' + lbl + '</div><div class="val">' + val + '</div>' + (sub ? '<small class="text-muted">' + sub + '</small>' : '') + '</div>'; };
			var max = Math.max.apply(null, (d.months || []).map(function (m) { return m.fuel + m.service + m.renewal; }).concat([1]));
			var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
			el.innerHTML = '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div class="small text-muted">From what is already recorded: the fuel cost of its closed trips, its maintenance records, and the amounts paid on its papers and stickers.</div>'
				+ '<select class="form-select form-select-sm w-auto" id="vehCostYear" aria-label="Year">' + years.map(function (y) { return '<option value="' + y + '"' + (y === costYear ? ' selected' : '') + '>' + y + '</option>'; }).join('') + '<option value="0"' + (costYear === 0 ? ' selected' : '') + '>All years</option></select></div>'
				+ '<div class="vrp-trip-tiles">' + tile('Total', V.money(t.all), t.per_km !== null ? V.money(t.per_km) + ' per km' : 'No km recorded')
				+ tile('Fuel', V.money(t.fuel), Number(t.liters).toFixed(2) + ' L · ' + Number(t.km).toLocaleString() + ' km')
				+ tile('Maintenance and repairs', V.money(t.service), '') + tile('Registration, insurance and fees', V.money(t.renewal), '') + '</div>'
				+ (d.months && d.months.length && t.all > 0 ? '<div class="vrp-cost-months">' + d.months.map(function (m, i) {
					var sum = m.fuel + m.service + m.renewal;
					return '<div class="mo" title="' + MON[i] + ': ' + V.money(sum) + '"><div class="col">' + ['renewal', 'service', 'fuel'].map(function (k) { return m[k] > 0 ? '<i class="' + KIND[k][2] + '" style="height:' + (m[k] / max * 100) + '%"></i>' : ''; }).join('') + '</div><span>' + MON[i] + '</span></div>';
				}).join('') + '</div><div class="vrp-legend mb-3"><span><i class="k-fuel"></i>Fuel</span><span><i class="k-service"></i>Maintenance and repairs</span><span><i class="k-renewal"></i>Registration, insurance and fees</span></div>' : '')
				+ (d.entries.length ? '<div class="table-responsive"><table class="table table-sm vrp-cost-table mb-0"><thead><tr><th>Date</th><th>Cost</th><th class="text-end">Amount</th></tr></thead><tbody>' + d.entries.map(function (e) {
					return '<tr><td class="text-nowrap">' + V.fmtDate(e.date) + '</td><td><i class="ti ' + KIND[e.kind][1] + ' me-1 text-muted"></i>' + (e.link ? '<a href="' + V.url + e.link + '" target="_blank" rel="noopener">' + V.esc(e.ref) + '</a> · ' : '') + V.esc(e.what) + '</td><td class="text-end text-nowrap">' + (e.amount > 0 ? V.money(e.amount) : '<span class="text-muted">—</span>') + '</td></tr>';
				}).join('') + '</tbody></table></div>' : '<div class="text-center text-muted py-4"><i class="ti ti-receipt fs-6 d-block mb-1"></i>No costs recorded for ' + (costYear ? costYear : 'this vehicle') + '.</div>');
		}).fail(function () { el.innerHTML = '<div class="text-danger small">The costs could not be loaded.</div>'; });
	}

	function docEvents() {
		var up = document.getElementById('vdocUploadBtn');
		if (up) {
			document.getElementById('vdoc_type').addEventListener('change', docTypeChanged);
			up.addEventListener('click', function () {
				if (!editing) { return; }
				var t = docTypes[document.getElementById('vdoc_type').value] || [];
				var file = document.getElementById('vdoc_file').files[0];
				if (!file && t[4]) { toastr.warning('Choose the file: a photo or a PDF of the document.', 'Documents', { closeButton: true }); return; }
				var fd = new FormData();
				var put = { meaction: 'DOC-UPLOAD', vehicle_id: editing.recid, doc_type: document.getElementById('vdoc_type').value, doc_no: document.getElementById('vdoc_no').value,
					issued_on: document.getElementById('vdoc_issued').value, expires_on: document.getElementById('vdoc_expires').value, amount: document.getElementById('vdoc_amount').value, remarks: document.getElementById('vdoc_remarks').value };
				Object.keys(put).forEach(function (k) { fd.append(k, put[k]); });
				if (file) { fd.append('attachments[]', file); }
				var html = up.innerHTML;
				up.disabled = true;
				up.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
				window.jQuery.ajax({ type: 'POST', url: V.url + 'vrp/myvehicles', data: fd, processData: false, contentType: false, dataType: 'json' })
					.done(function (d) {
						toastr.success(d.message, 'Documents', { timeOut: 2000 });
						['vdoc_no', 'vdoc_issued', 'vdoc_expires', 'vdoc_amount', 'vdoc_remarks', 'vdoc_file'].forEach(function (id) { document.getElementById(id).value = ''; });
						drawDocs(d);
						syncRow(d);
						loadCosts(editing.recid);
					})
					.fail(function (x) { toastr.error((x.responseJSON && x.responseJSON.error) || 'Not saved. Try again.', 'Documents', { closeButton: true, timeOut: 4000 }); })
					.always(function () { up.disabled = false; up.innerHTML = html; });
			});
		}
		document.getElementById('vehDocs').addEventListener('click', function (e) {
			var b = e.target.closest('[data-vdoc-del]');
			if (!b) { return; }
			var item = b.closest('.vrp-doc');
			V.confirm({
				host: document.getElementById('vehModal'), title: 'Remove this ' + (item && item.querySelector('.ti-sticker') ? 'sticker' : 'document') + '?',
				subtitle: item ? item.querySelector('.vrp-doc-body b').textContent : '',
				message: 'Its file is deleted, its amount leaves Costs, and the removal is kept in the vehicle history.', verb: 'Remove', icon: 'ti-trash', busyLabel: 'Removing...'
			}, function (done) {
				window.jQuery.ajax({ type: 'POST', url: V.url + 'vrp/myvehicles', dataType: 'json', data: { meaction: 'DOC-REMOVE', id: b.getAttribute('data-vdoc-del') } })
					.done(function (d) { toastr.warning(d.message, 'Documents', { timeOut: 2000 }); drawDocs(d); syncRow(d); loadCosts(editing.recid); })
					.fail(function (x) { toastr.error((x.responseJSON && x.responseJSON.error) || 'Not removed. Try again.', 'Documents', { closeButton: true }); })
					.always(done);
			});
		});
		document.getElementById('vehCosts').addEventListener('change', function (e) {
			if (e.target.id === 'vehCostYear' && editing) { costYear = +e.target.value; loadCosts(editing.recid); }
		});
		// Enter in the upload fields must not save the vehicle form
		document.getElementById('vehPaneDocs').addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); } });
	}

	this.__form = function () {
		docEvents();
		V.options('vehicle_type', lk.types);
		V.options('fuel_type', lk.fuel_types);
		V.options('status', lk.status);
		var add = document.getElementById('vehAddBtn');
		if (add) { add.addEventListener('click', function () { __mysys_vrp_vehicles_ent.__edit(null); }); }
		document.getElementById('vehForm').addEventListener('submit', function (e) {
			e.preventDefault();
			var data = V.getFields(FIELDS);
			data.recid = document.getElementById('recid').value;
			data.meaction = 'MAIN-SAVE';
			V.post('vrp/myvehicles', data, document.getElementById('vehSaveBtn'));
		});
		var del = document.getElementById('vehDeleteBtn');
		if (del) {
			del.addEventListener('click', function () {
				if (!editing) { return; }
				V.confirm({
					host: document.getElementById('vehModal'), title: 'Delete vehicle ' + editing.plate_no + '?', subtitle: editing.vehicle_name || '',
					message: 'It is removed from the library for good. This cannot be undone.', verb: 'Delete', icon: 'ti-trash', busyLabel: 'Deleting...'
				}, function (done) { done(); V.post('vrp/myvehicles', { recid: editing.recid, meaction: 'MAIN-DELETE' }, del, 'Deleting...'); });
			});
		}
	};
}

document.addEventListener('DOMContentLoaded', function () {
	__mysys_vrp_vehicles_ent.__form();
	__mysys_vrp_vehicles_ent.__table();
});
