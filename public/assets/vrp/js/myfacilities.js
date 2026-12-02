var __mysys_vrp_facilities_ent = new __mysys_vrp_facilities_ent();
function __mysys_vrp_facilities_ent() {
	const V = VrpCommon;
	const rows = window.__vrp_rows || [];
	const lk = window.__vrp_lookups || {};
	const perms = window.__vrp_perms || {};
	const FIELDS = ['asset_code', 'asset_name', 'category', 'location', 'remarks', 'is_active'];

	let table = null;
	let filter = 'all';
	let category = '';
	let editing = null;

	function matches(r, key) {
		switch (key) {
			case 'active': return +r.is_active === 1;
			case 'inactive': return +r.is_active !== 1;
			case 'openjobs': return +r.open_jobs > 0;
		}
		return true;
	}

	function renderCards() {
		['active', 'openjobs', 'inactive'].forEach(function (k) {
			document.querySelector('[data-card-value="' + k + '"]').textContent = rows.filter(function (r) { return matches(r, k); }).length;
		});
		document.querySelector('[data-card-value="cost"]').textContent = V.money(rows.reduce(function (t, r) { return t + V.num(r.maintenance_cost); }, 0));
	}

	this.__table = function () {
		var $ = window.jQuery;
		$.fn.dataTable.ext.search.push(function (settings, data, idx) {
			if (settings.nTable.id !== 'facTable') { return true; }
			var r = settings.aoData[idx]._aData;
			return (!category || r.category === category) && matches(r, filter);
		});
		table = $('#facTable').DataTable({
			data: rows,
			pageLength: 10,
			lengthChange: false,
			autoWidth: false,
			order: [[0, 'asc']],
			dom: 't<"d-flex flex-wrap justify-content-between align-items-center"ip>',
			language: $.extend(V.dtLanguage(), { zeroRecords: '<div class="text-center text-muted py-4"><i class="ti ti-building fs-6 d-block mb-1"></i>No facilities or equipment yet' + (perms.add ? ': click Add' : '') + '</div>' }),
			columns: [
				{
					data: 'asset_name', className: 'cell-primary',
					render: function (v, type, r) {
						if (type !== 'display') { return [r.asset_name, r.asset_code, r.category, r.location].join(' '); }
						return '<div class="fw-semibold text-dark">' + V.esc(r.asset_name) + (+r.is_active === 1 ? '' : ' <span class="fods-chip tone-slate">Not in use</span>') + '</div>'
							+ '<div class="small text-muted">' + V.esc((r.asset_code ? r.asset_code + ' · ' : '') + (r.category || '')) + '</div>';
					}
				},
				{ data: 'location', className: 'small', render: function (v, type) { return type === 'display' ? V.esc(v || '—') : (v || ''); } },
				{
					data: 'jobs', className: 'd-none d-md-table-cell small',
					render: function (v, type, r) { return type === 'display' ? r.jobs + ' job order' + (+r.jobs === 1 ? '' : 's') + (+r.open_jobs ? '<div class="text-warning fw-semibold">' + r.open_jobs + ' open</div>' : '') : +v; }
				},
				{
					data: 'maintenance_cost', className: 'd-none d-lg-table-cell small',
					render: function (v, type, r) { return type === 'display' ? V.money(v) + '<div class="text-muted">' + (r.last_service ? 'Last ' + V.fmtDate(r.last_service) : 'No records yet') + '</div>' : +v; }
				},
				{
					data: null, orderable: false, searchable: false, className: 'cell-actions text-end',
					render: function (v, type, r) {
						return '<div class="d-flex justify-content-end align-items-center gap-1">'
							+ (perms.maintenance ? '<a class="fods-icon-btn" href="' + V.url + 'vrp/mymaintenance?meaction=MAIN&for=a' + r.recid + '" title="Maintenance records"><i class="ti ti-list-details"></i></a>' : '')
							+ '<button type="button" class="fods-icon-btn is-teal fac-edit" data-recid="' + r.recid + '" title="' + (perms.edit ? 'Edit' : 'View') + '"><i class="ti ' + (perms.edit ? 'ti-pencil' : 'ti-eye') + '"></i></button></div>';
					}
				}
			]
		});
		$('#facTableSearch').on('input', function () { table.search(this.value).draw(); });
		V.options('facCategory', lk.categories, ['', 'Every category']);
		$('#facCategory').on('change', function () { category = this.value; table.draw(); });
		var setFilter = V.filters('facTable', function (key) { filter = key; table.draw(); });
		renderCards();
		setFilter('all');
		$(document).on('click', '#facTable .fac-edit', function () {
			var id = String($(this).data('recid'));
			__mysys_vrp_facilities_ent.__edit(rows.filter(function (r) { return String(r.recid) === id; })[0] || null);
		});
	};

	this.__edit = function (r) {
		editing = r;
		document.getElementById('recid').value = r ? r.recid : '';
		V.setFields(FIELDS, r, { is_active: 1 });
		document.getElementById('facTitle').textContent = r ? r.asset_name : 'New facility / equipment';
		document.getElementById('facSub').textContent = r ? (r.category || '') + (r.location ? ' · ' + r.location : '') : 'Only those in use can be picked on a job order.';
		var canSave = r ? perms.edit : perms.add;
		V.lockForm('facForm', !canSave);
		document.getElementById('facSaveBtn').classList.toggle('d-none', !canSave);
		var del = document.getElementById('facDeleteBtn');
		if (del) { del.classList.toggle('d-none', !r); }
		var hist = document.getElementById('facHistoryBtn');
		hist.classList.toggle('d-none', !r);
		hist.setAttribute('data-history-recid', r ? r.recid : '');
		bootstrap.Modal.getOrCreateInstance(document.getElementById('facModal')).show();
		if (!r) { setTimeout(function () { document.getElementById('asset_name').focus(); }, 300); }
	};

	this.__form = function () {
		V.options('category', lk.categories, ['', 'Pick a category']);
		var add = document.getElementById('facAddBtn');
		if (add) { add.addEventListener('click', function () { __mysys_vrp_facilities_ent.__edit(null); }); }
		document.getElementById('facForm').addEventListener('submit', function (e) {
			e.preventDefault();
			var data = V.getFields(FIELDS);
			data.recid = document.getElementById('recid').value;
			data.meaction = 'MAIN-SAVE';
			V.post('vrp/myfacilities', data, document.getElementById('facSaveBtn'));
		});
		var del = document.getElementById('facDeleteBtn');
		if (del) {
			del.addEventListener('click', function () {
				if (!editing) { return; }
				V.confirm({
					host: document.getElementById('facModal'), title: 'Delete ' + editing.asset_name + '?', subtitle: editing.location || '',
					message: 'It is removed from the library for good. This cannot be undone.', verb: 'Delete', icon: 'ti-trash', busyLabel: 'Deleting...'
				}, function (done) { done(); V.post('vrp/myfacilities', { recid: editing.recid, meaction: 'MAIN-DELETE' }, del, 'Deleting...'); });
			});
		}
	};
}

document.addEventListener('DOMContentLoaded', function () {
	__mysys_vrp_facilities_ent.__form();
	__mysys_vrp_facilities_ent.__table();
});
