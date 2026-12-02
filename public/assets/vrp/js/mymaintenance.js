var __mysys_vrp_maintenance_ent = new __mysys_vrp_maintenance_ent();
function __mysys_vrp_maintenance_ent() {
	const V = VrpCommon;
	const rows = window.__vrp_rows || [];
	const lk = window.__vrp_lookups || { vehicles: [], assets: [], service_types: [] };
	const perms = window.__vrp_perms || {};
	const FIELDS = ['vehicle_id', 'asset_id', 'service_date', 'service_type', 'cost', 'description', 'odometer', 'performed_by', 'next_due_date', 'next_due_odometer'];

	let table = null;
	let filter = 'all';
	let year = 'all';
	let forKey = window.__vrp_for || '';   // 'v<id>' / 'a<id>': one vehicle's or facility's records
	let editing = null;

	function keyOf(r) { return +r.vehicle_id ? 'v' + r.vehicle_id : 'a' + r.asset_id; }

	// the latest record per vehicle / facility decides what is next due
	const latest = {};
	rows.forEach(function (r) {
		var k = keyOf(r);
		if (!latest[k] || String(r.service_date) > String(latest[k].service_date)) { latest[k] = r; }
	});
	function isDue(r) {
		if (latest[keyOf(r)] !== r || !r.next_due_date) { return false; }
		var n = V.daysTo(r.next_due_date);
		return n !== null && n <= 30;
	}

	function inYear(r) { return year === 'all' || String(r.service_date || '').slice(0, 4) === year; }

	function matches(r, key) {
		switch (key) {
			case 'due': return isDue(r);
			case 'vehicle': return +r.vehicle_id > 0;
			case 'asset': return +r.asset_id > 0;
		}
		return true;
	}

	function renderCards() {
		var list = rows.filter(inYear).filter(function (r) { return !forKey || keyOf(r) === forKey; });
		var cost = function (l) { return l.reduce(function (t, r) { return t + V.num(r.cost); }, 0); };
		var veh = list.filter(function (r) { return matches(r, 'vehicle'); }), ast = list.filter(function (r) { return matches(r, 'asset'); });
		document.querySelector('[data-card-value="all"]').textContent = list.length;
		document.querySelector('[data-card-label="all"]').textContent = 'Services · ' + V.money(cost(list));
		document.querySelector('[data-card-value="vehicle"]').textContent = veh.length;
		document.querySelector('[data-card-label="vehicle"]').textContent = 'Vehicle services · ' + V.money(cost(veh));
		document.querySelector('[data-card-value="asset"]').textContent = ast.length;
		document.querySelector('[data-card-label="asset"]').textContent = 'Facility / equipment · ' + V.money(cost(ast));
		// what is due does not depend on the year
		var due = rows.filter(isDue).filter(function (r) { return !forKey || keyOf(r) === forKey; });
		var overdue = due.filter(function (r) { return V.daysTo(r.next_due_date) < 0; }).length;
		document.querySelector('[data-card-value="due"]').textContent = due.length;
		document.querySelector('[data-card-label="due"]').textContent = 'Due in 30 days' + (overdue ? ' · ' + overdue + ' overdue' : '');
	}

	function subject(r) {
		return +r.vehicle_id ? '<i class="ti ti-car me-1"></i>' + V.esc((r.plate_no || '') + ' · ' + (r.vehicle_name || ''))
			: '<i class="ti ti-building me-1"></i>' + V.esc((r.asset_code ? r.asset_code + ' · ' : '') + (r.asset_name || '—'));
	}

	this.__table = function () {
		var $ = window.jQuery;
		$.fn.dataTable.ext.search.push(function (settings, data, idx) {
			if (settings.nTable.id !== 'mntTable') { return true; }
			var r = settings.aoData[idx]._aData;
			// a due record shows whatever year it was done
			return (filter === 'due' || inYear(r)) && (!forKey || keyOf(r) === forKey) && matches(r, filter);
		});
		table = $('#mntTable').DataTable({
			data: rows,
			pageLength: 10,
			lengthChange: false,
			autoWidth: false,
			order: [[0, 'desc']],
			dom: 't<"d-flex flex-wrap justify-content-between align-items-center"ip>',
			language: $.extend(V.dtLanguage(), { zeroRecords: '<div class="text-center text-muted py-4"><i class="ti ti-tool fs-6 d-block mb-1"></i>No maintenance records</div>' }),
			columns: [
				{
					data: 'service_date', className: 'cell-primary',
					render: function (v, type, r) {
						if (type === 'sort') { return (v || '') + String(r.recid).padStart(8, '0'); }
						if (type !== 'display') { return [r.service_type, r.description, r.plate_no, r.vehicle_name, r.asset_name, r.request_no, r.performed_by].join(' '); }
						return '<div class="fw-semibold text-dark">' + V.esc(r.service_type) + '</div><div class="small text-muted">' + V.fmtDate(v) + (r.request_no ? ' · from job order ' + V.esc(r.request_no) : '') + (r.performed_by ? ' · ' + V.esc(r.performed_by) : '') + '</div>'
							+ (r.description ? '<div class="small text-dark" style="white-space:pre-wrap; overflow-wrap:anywhere">' + V.esc(String(r.description).slice(0, 180)) + '</div>' : '');
					}
				},
				{ data: 'plate_no', className: 'small', render: function (v, type, r) { return type === 'display' ? subject(r) : (r.plate_no || r.asset_name || ''); } },
				{ data: 'cost', className: 'd-none d-md-table-cell text-end', render: function (v, type) { return type === 'display' ? '<span class="fw-semibold text-nowrap">' + V.money(v) + '</span>' : V.num(v); } },
				{
					data: 'next_due_date', className: 'd-none d-lg-table-cell small',
					render: function (v, type, r) {
						if (type !== 'display') { return v || ''; }
						if (!v && !+r.next_due_odometer) { return '<span class="text-muted">—</span>'; }
						var n = V.daysTo(v), due = isDue(r);
						return (v ? '<div class="' + (due ? (n < 0 ? 'text-danger fw-semibold' : 'text-warning fw-semibold') : '') + '">' + V.fmtDate(v) + (due && n < 0 ? ' (overdue)' : '') + '</div>' : '')
							+ (+r.next_due_odometer ? '<div class="text-muted">or at ' + Number(r.next_due_odometer).toLocaleString() + ' km</div>' : '');
					}
				},
				{
					data: null, orderable: false, searchable: false, className: 'cell-actions text-end',
					render: function (v, type, r) {
						return '<button type="button" class="fods-icon-btn is-teal mnt-edit" data-recid="' + r.recid + '" title="' + (perms.edit ? 'Edit' : 'View') + '"><i class="ti ' + (perms.edit ? 'ti-pencil' : 'ti-eye') + '"></i></button>';
					}
				}
			]
		});
		$('#mntTableSearch').on('input', function () { table.search(this.value).draw(); });

		// one vehicle / facility (the Records button on Vehicles and Facilities lands here)
		var sel = document.getElementById('mntFor');
		sel.innerHTML = '<option value="">Every vehicle and facility</option>'
			+ (lk.vehicles.length ? '<optgroup label="Vehicles">' + lk.vehicles.map(function (v) { return '<option value="v' + v.recid + '">' + V.esc(v.plate_no + ' · ' + v.vehicle_name) + '</option>'; }).join('') + '</optgroup>' : '')
			+ (lk.assets.length ? '<optgroup label="Facilities & equipment">' + lk.assets.map(function (a) { return '<option value="a' + a.recid + '">' + V.esc(a.asset_name) + '</option>'; }).join('') + '</optgroup>' : '');
		sel.value = forKey;
		if (sel.value !== forKey) { forKey = ''; }
		sel.addEventListener('change', function () { forKey = this.value; renderCards(); table.draw(); });

		// the year: when the service was done
		var y = document.getElementById('mntYear'), years = {};
		years[String(new Date().getFullYear())] = true;
		rows.forEach(function (r) { var x = String(r.service_date || '').slice(0, 4); if (+x >= 2000) { years[x] = true; } });
		y.innerHTML = '<option value="all">All years</option>' + Object.keys(years).sort().reverse().map(function (x) { return '<option value="' + x + '">' + x + '</option>'; }).join('');
		y.value = 'all';
		y.addEventListener('change', function () { year = this.value; renderCards(); table.draw(); });

		var setFilter = V.filters('mntTable', function (key) { filter = key; table.draw(); });
		renderCards();
		setFilter('all');
		$(document).on('click', '#mntTable .mnt-edit', function () {
			var id = String($(this).data('recid'));
			__mysys_vrp_maintenance_ent.__edit(rows.filter(function (r) { return String(r.recid) === id; })[0] || null);
		});
	};

	this.__edit = function (r) {
		editing = r;
		document.getElementById('recid').value = r ? r.recid : '';
		var d = new Date(), today = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
		// adding while one vehicle / facility is picked: that one
		V.setFields(FIELDS, r, {
			vehicle_id: forKey.charAt(0) === 'v' ? forKey.slice(1) : 0,
			asset_id: forKey.charAt(0) === 'a' ? forKey.slice(1) : 0,
			service_date: today,
			service_type: 'Preventive Maintenance'
		});
		document.getElementById('mntTitle').textContent = r ? r.service_type + ' · ' + V.fmtDate(r.service_date) : 'New maintenance record';
		document.getElementById('mntSub').innerHTML = r ? subject(r) + (r.request_no ? ' · from job order ' + V.esc(r.request_no) : '') : 'On a vehicle or on a facility / equipment.';
		var canSave = r ? perms.edit : perms.add;
		V.lockForm('mntForm', !canSave);
		document.getElementById('mntSaveBtn').classList.toggle('d-none', !canSave);
		var del = document.getElementById('mntDeleteBtn');
		if (del) { del.classList.toggle('d-none', !r); }
		bootstrap.Modal.getOrCreateInstance(document.getElementById('mntModal')).show();
	};

	this.__form = function () {
		V.options('vehicle_id', lk.vehicles.map(function (v) { return [v.recid, v.plate_no + ' · ' + v.vehicle_name]; }), [0, 'None']);
		V.options('asset_id', lk.assets.map(function (a) { return [a.recid, (a.asset_code ? a.asset_code + ' · ' : '') + a.asset_name]; }), [0, 'None']);
		V.options('service_type', lk.service_types);
		// one or the other; a vehicle fills in its odometer
		document.getElementById('vehicle_id').addEventListener('change', function () {
			if (!+this.value) { return; }
			document.getElementById('asset_id').value = 0;
			var v = lk.vehicles.filter(function (x) { return String(x.recid) === this.value; }, this)[0];
			if (v && !document.getElementById('odometer').value) { document.getElementById('odometer').value = v.odometer; }
		});
		document.getElementById('asset_id').addEventListener('change', function () { if (+this.value) { document.getElementById('vehicle_id').value = 0; } });

		var add = document.getElementById('mntAddBtn');
		if (add) { add.addEventListener('click', function () { __mysys_vrp_maintenance_ent.__edit(null); }); }
		document.getElementById('mntForm').addEventListener('submit', function (e) {
			e.preventDefault();
			var data = V.getFields(FIELDS);
			data.recid = document.getElementById('recid').value;
			data.meaction = 'MAIN-SAVE';
			V.post('vrp/mymaintenance', data, document.getElementById('mntSaveBtn'));
		});
		var del = document.getElementById('mntDeleteBtn');
		if (del) {
			del.addEventListener('click', function () {
				if (!editing) { return; }
				V.confirm({
					host: document.getElementById('mntModal'), title: 'Delete this maintenance record?', subtitle: '',
					message: 'It is removed from the records for good. This cannot be undone.', verb: 'Delete', icon: 'ti-trash', busyLabel: 'Deleting...'
				}, function (done) { done(); V.post('vrp/mymaintenance', { recid: editing.recid, meaction: 'MAIN-DELETE' }, del, 'Deleting...'); });
			});
		}
	};
}

document.addEventListener('DOMContentLoaded', function () {
	__mysys_vrp_maintenance_ent.__form();
	__mysys_vrp_maintenance_ent.__table();
});
