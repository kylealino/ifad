// QMIS (Quality Management Information System): what every QMIS page shares.
// Dates ("Apr 04, 2024", "2 years ago"), file sizes, DataTables defaults, the filter
// pills + cards, small form helpers, the save post (the model answers with a toastr
// <script> that goes into .me-outp-msg), and confirm(): every yes / no question in
// the portal's own dialog (FodsDecision, mode 'confirm'), never the browser's.
var QmisCommon = (function () {
	var siteEl = document.getElementById('__siteurl');
	var mesiteurl = siteEl ? siteEl.getAttribute('data-mesiteurl') : '';

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function parse(d) {
		if (!d || String(d).indexOf('0000') === 0) { return null; }
		var dt = new Date(String(d).replace(' ', 'T'));
		return isNaN(dt) ? null : dt;
	}

	function fmtDate(d) {
		var dt = parse(d);
		return dt ? dt.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }) : '—';
	}

	function fmtDT(d) {
		var dt = parse(d);
		return dt ? fmtDate(d) + ' ' + dt.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }) : '—';
	}

	// "3 days ago", "2 years ago", "in 5 days"
	function ago(d) {
		var dt = parse(d);
		if (!dt) { return ''; }
		var s = (Date.now() - dt.getTime()) / 1000, past = s >= 0;
		s = Math.abs(s);
		var steps = [[60, 'second'], [3600, 'minute'], [86400, 'hour'], [2592000, 'day'], [31536000, 'month'], [Infinity, 'year']];
		var div = [1, 60, 3600, 86400, 2592000, 31536000];
		for (var i = 0; i < steps.length; i++) {
			if (s < steps[i][0]) {
				var n = Math.max(1, Math.floor(s / div[i]));
				if (i === 0) { return past ? 'just now' : 'in a moment'; }
				var w = n + ' ' + steps[i][1] + (n === 1 ? '' : 's');
				return past ? w + ' ago' : 'in ' + w;
			}
		}
		return '';
	}

	// "YYYY-MM-DDTHH:MM" for <input type="datetime-local">
	function toInput(d) {
		var dt = parse(d);
		if (!dt) { return ''; }
		var p = function (n) { return String(n).padStart(2, '0'); };
		return dt.getFullYear() + '-' + p(dt.getMonth() + 1) + '-' + p(dt.getDate()) + 'T' + p(dt.getHours()) + ':' + p(dt.getMinutes());
	}

	function size(n) {
		n = +n || 0;
		return n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB';
	}

	// an icon for a file by its type
	function fileIcon(mime, name) {
		var m = String(mime || ''), ext = String(name || '').split('.').pop().toLowerCase();
		if (m === 'application/pdf' || ext === 'pdf') { return 'ti-file-description'; }
		if (m.indexOf('image/') === 0) { return 'ti-photo'; }
		if (/^(doc|docx)$/.test(ext)) { return 'ti-file-text'; }
		if (/^(xls|xlsx)$/.test(ext)) { return 'ti-file-spreadsheet'; }
		if (/^(ppt|pptx)$/.test(ext)) { return 'ti-presentation'; }
		return 'ti-file';
	}

	function dtLanguage(empty) {
		return {
			info: 'Showing _START_–_END_ of _TOTAL_',
			infoEmpty: 'No records',
			infoFiltered: '',
			zeroRecords: empty || '<div class="text-center text-muted py-4"><i class="ti ti-inbox fs-6 d-block mb-1"></i>Nothing found</div>',
			paginate: { previous: '<i class="ti ti-chevron-left"></i>', next: '<i class="ti ti-chevron-right"></i>' }
		};
	}

	// Filter pills + stat cards for one table: data-filter on both; returns setFilter(key)
	function filters(tableId, onChange) {
		var $ = window.jQuery;
		function set(key) {
			$('#' + tableId + 'Filter button').removeClass('active').filter('[data-filter="' + key + '"]').addClass('active');
			$('.fods-stat[data-table="' + tableId + '"]').removeClass('is-active').filter('[data-filter="' + key + '"]').addClass('is-active');
			onChange(key);
		}
		$(document).on('click', '#' + tableId + 'Filter button', function () { set($(this).data('filter')); });
		$(document).on('click', '.fods-stat[data-table="' + tableId + '"]', function () { set($(this).data('filter')); });
		return set;
	}

	// fill a <select>: list = ['a', ...] | [[value, label], ...]; blank = [value, label]
	function options(id, list, blank) {
		var items = (list || []).map(function (x) { return Array.isArray(x) ? x : [x, x]; });
		document.getElementById(id).innerHTML = (blank ? '<option value="' + esc(blank[0]) + '">' + esc(blank[1]) + '</option>' : '')
			+ items.map(function (x) { return '<option value="' + esc(x[0]) + '">' + esc(x[1]) + '</option>'; }).join('');
	}

	// a form this user can't save is read-only (set both ways: the window is reused)
	function lockForm(formId, locked) {
		document.querySelectorAll('#' + formId + ' input, #' + formId + ' select, #' + formId + ' textarea').forEach(function (el) {
			if (el.type !== 'hidden' && !el.hasAttribute('data-always-locked')) { el.disabled = !!locked; }
		});
	}

	// POST a save; data may be a FormData (files): sent as multipart as it is
	function post(route, data, btn, label) {
		var $ = window.jQuery;
		var $btn = btn ? $(btn) : null, html = $btn ? $btn.html() : '';
		if ($btn) { $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>' + (label || 'Saving...')); }
		$.ajax({
			type: 'POST', url: mesiteurl + route, data: data,
			processData: !(data instanceof FormData),
			contentType: data instanceof FormData ? false : 'application/x-www-form-urlencoded; charset=UTF-8',
			global: false, cache: false,
			success: function (out) { $('.me-outp-msg').html(out); },
			error: function (xhr, status, error) { toastr.error('Could not save. ' + (error || ''), 'Oops!', { closeButton: true }); },
			complete: function () { if ($btn) { setTimeout(function () { $btn.prop('disabled', false).html(html); }, 1500); } }
		});
	}

	// A yes / no question in the portal's own dialog, over the window it is asked from.
	// o: {host, title, subtitle, message, verb, icon, tone, busyLabel}; yes(done)
	function confirm(o, yes) {
		window.FodsDecision.open({
			mode: 'confirm', host: o.host || document.body, title: o.title, subtitle: o.subtitle || '', message: o.message || '',
			facts: o.facts || [], verb: o.verb || 'Confirm', icon: o.icon || 'ti-alert-triangle', tone: o.tone || 'danger', busyLabel: o.busyLabel,
			submit: function (_, done) { yes(function () { window.FodsDecision.close(); done(); }); }
		});
	}

	return {
		url: mesiteurl, esc: esc, parse: parse, fmtDate: fmtDate, fmtDT: fmtDT, ago: ago, toInput: toInput, size: size, fileIcon: fileIcon,
		dtLanguage: dtLanguage, filters: filters, options: options, lockForm: lockForm, post: post, confirm: confirm
	};
})();
