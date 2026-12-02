// VRP (Vehicle Request Portal and Job Order / Repair Request System): what every
// VRP page shares. Status chips (same rule as MyRequestModel::statusOf), date
// and money formats, the year picker, DataTables defaults, and the record window
// (views/vrp/vrp-record-modal.php): progress stepper, details, timeline, print.
// Saves post here and the response (a toastr <script>) goes into .me-outp-msg.
var VrpCommon = (function () {
	var siteEl = document.getElementById('__siteurl');
	var mesiteurl = siteEl ? siteEl.getAttribute('data-mesiteurl') : '';

	// status => [tone, label, icon]
	var STATUS = {
		pending: ['tone-amber', 'For approval', 'ti-hourglass'],
		disapproved: ['tone-red', 'Returned', 'ti-arrow-back-up'],
		approved: ['tone-indigo', 'Approved · to schedule', 'ti-check'],
		scheduled: ['tone-teal', 'Scheduled', 'ti-calendar-event'],
		in_progress: ['tone-amber', 'In progress', 'ti-player-play'],
		completed: ['tone-green', 'Completed', 'ti-circle-check'],
		cancelled: ['tone-slate', 'Cancelled', 'ti-ban']
	};
	var TYPE = {
		vehicle: ['tone-teal', 'Vehicle', 'ti-car'],
		job: ['tone-indigo', 'Job order', 'ti-tool']
	};
	// history action_type => [label, tone, icon] (the same words as fods-history.js)
	var ACTIONS = {
		CREATED: ['Created', 'teal', 'ti-plus'],
		SUBMITTED: ['Submitted', 'indigo', 'ti-send'],
		UPDATED: ['Updated', 'amber', 'ti-pencil'],
		RESUBMITTED: ['Corrected and resubmitted', 'indigo', 'ti-send'],
		APPROVED: ['Approved', 'green', 'ti-check'],
		DISAPPROVED: ['Disapproved and returned', 'red', 'ti-arrow-back-up'],
		SCHEDULED: ['Scheduled and assigned', 'indigo', 'ti-calendar-event'],
		RESCHEDULED: ['Schedule changed', 'amber', 'ti-calendar-repeat'],
		STARTED: ['Started', 'teal', 'ti-player-play'],
		COMPLETED: ['Completed', 'green', 'ti-circle-check'],
		DEPARTED: ['Departed', 'teal', 'ti-arrow-up-right'],
		ARRIVED: ['Arrived', 'green', 'ti-map-pin'],
		TRIPLOG_UNDONE: ['Trip log entry removed', 'slate', 'ti-arrow-back-up'],
		FEEDBACK: ['Feedback given', 'teal', 'ti-star'],
		CANCELLED: ['Cancelled', 'slate', 'ti-ban']
	};

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function num(v) { return parseFloat(v) || 0; }

	function money(n) {
		return '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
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

	function fmtTime(d) {
		var dt = parse(d);
		return dt ? dt.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }) : '';
	}

	function fmtDT(d) {
		var dt = parse(d);
		return dt ? fmtDate(d) + ' ' + fmtTime(d) : '—';
	}

	// "Nov 26, 2026 8:00 AM – 5:00 PM", or both dates when it spans days
	function fmtRange(a, b) {
		var x = parse(a), y = parse(b);
		if (!x) { return '—'; }
		if (!y) { return fmtDT(a); }
		return x.toDateString() === y.toDateString() ? fmtDT(a) + ' – ' + fmtTime(b) : fmtDT(a) + ' – ' + fmtDT(b);
	}

	// a datetime for <input type="datetime-local">
	function toInput(d) {
		var dt = parse(d) || null;
		if (!dt) { return ''; }
		var p = function (n) { return String(n).padStart(2, '0'); };
		return dt.getFullYear() + '-' + p(dt.getMonth() + 1) + '-' + p(dt.getDate()) + 'T' + p(dt.getHours()) + ':' + p(dt.getMinutes());
	}

	// now, as "YYYY-MM-DD HH:MM:00" (local time)
	function fmtNow() {
		var d = new Date(), p = function (n) { return String(n).padStart(2, '0'); };
		return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes()) + ':00';
	}

	function chip(status) {
		var s = STATUS[status] || STATUS.pending;
		return '<span class="fods-chip ' + s[0] + '"><span class="fods-dot"></span>' + s[1] + '</span>';
	}

	function typeChip(type) {
		var t = TYPE[type] || TYPE.vehicle;
		return '<span class="vrp-type ' + t[0] + '"><i class="ti ' + t[2] + '"></i>' + t[1] + '</span>';
	}

	// drawn as SVG: the icon font has no filled star
	var STAR = '<path d="M12 2.6l2.9 5.9 6.5.95-4.7 4.6 1.1 6.5L12 17.5l-5.8 3.05 1.1-6.5-4.7-4.6 6.5-.95z"/>';
	function stars(n) {
		n = +n || 0;
		var out = '';
		for (var i = 1; i <= 5; i++) { out += '<svg viewBox="0 0 24 24" aria-hidden="true"' + (i <= n ? ' class="is-on"' : '') + '>' + STAR + '</svg>'; }
		return '<span class="vrp-stars" role="img" aria-label="' + n + ' of 5 stars" title="' + n + ' of 5">' + out + '</span>';
	}

	// The cell every list shows first: request no., type, and what it is about
	function primaryCell(r) {
		var icon = (TYPE[r.request_type] || TYPE.vehicle);
		var when = r.request_type === 'vehicle' ? fmtRange(r.trip_from, r.trip_to) : (r.priority ? r.priority + ' priority' : '') + (r.preferred_date ? ' · by ' + fmtDate(r.preferred_date) : '');
		return '<div class="d-flex align-items-start gap-2" style="min-width:0"><span class="vrp-row-icon ' + icon[0] + '"><i class="ti ' + icon[2] + '"></i></span>'
			+ '<div style="min-width:0"><div class="fw-semibold text-dark">' + esc(r.request_no) + '</div>'
			+ '<div class="small text-dark" style="overflow-wrap:anywhere">' + esc(r.subject || '—') + '</div>'
			+ '<div class="small text-muted">' + esc(when) + '</div></div></div>';
	}

	function searchText(r) {
		return [r.request_no, r.subject, r.requester_name, r.division, r.purpose, r.plate_no, r.driver_name, r.assigned_to, r.asset_name].join(' ');
	}

	// A request's year: its trip / preferred date, else when it was filed
	function yearOf(r) {
		var y = String((r.request_type === 'vehicle' ? r.trip_from : r.preferred_date) || '').slice(0, 4);
		return +y >= 2000 ? y : String(r.added_at || '').slice(0, 4);
	}

	// Year select in the page head, remembered per page; calls onChange(year)
	function yearPicker(selId, key, rows, onChange) {
		var sel = document.getElementById(selId);
		var year = String(new Date().getFullYear());
		try { year = localStorage.getItem(key) || year; } catch (e) { /* storage blocked */ }
		var years = {};
		years[String(new Date().getFullYear())] = true;
		rows.forEach(function (r) { var y = yearOf(r); if (+y >= 2000) { years[y] = true; } });
		var list = Object.keys(years).sort().reverse();
		if (year !== 'all' && list.indexOf(year) === -1) { year = list[0]; }
		sel.innerHTML = list.map(function (y) { return '<option value="' + y + '">' + y + '</option>'; }).join('') + '<option value="all">All years</option>';
		sel.value = year;
		sel.addEventListener('change', function () {
			try { localStorage.setItem(key, this.value); } catch (e) { /* storage blocked */ }
			onChange(this.value);
		});
		return year;
	}

	function dtLanguage() {
		return {
			info: 'Showing _START_–_END_ of _TOTAL_',
			infoEmpty: 'No records',
			infoFiltered: '',
			zeroRecords: '<div class="text-center text-muted py-4"><i class="ti ti-inbox fs-6 d-block mb-1"></i>No requests found</div>',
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

	//RECORD WINDOW
	function field(label, value, wide, raw) {
		var v = raw ? value : esc(value);
		return '<div class="rev-field' + (wide ? ' is-wide' : '') + '"><div class="lbl">' + label + '</div><div class="val">' + (value !== '' && value != null ? v : '<span class="text-muted">—</span>') + '</div></div>';
	}

	function section(title, icon, body) {
		return '<div class="fods-card mb-3"><div class="fods-card-body pt-3"><div class="fods-section mt-0"><i class="ti ' + icon + ' me-1"></i>' + title + '</div><div class="rev-grid">' + body + '</div></div></div>';
	}

	// Submitted -> Approved -> Scheduled -> In progress -> Completed -> Feedback
	function stepper(r) {
		var order = ['pending', 'approved', 'scheduled', 'in_progress', 'completed'];
		var at = order.indexOf(r.status);
		var steps = [
			['Submitted', 'ti-send'], ['Approved', 'ti-checklist'], ['Scheduled', 'ti-calendar-event'],
			[r.request_type === 'vehicle' ? 'On the trip' : 'Work in progress', 'ti-player-play'], ['Completed', 'ti-circle-check'], ['Feedback', 'ti-star']
		];
		var stopped = at === -1;   // returned or cancelled
		return '<ol class="vrp-steps' + (stopped ? ' is-stopped' : '') + '">' + steps.map(function (s, i) {
			var cls = '';
			if (stopped) {
				// it went no further than being filed; a returned one stops at approval
				cls = i === 0 ? 'is-done' : (i === 1 && r.status === 'disapproved' ? 'is-bad' : '');
			} else if (i === 5) {
				cls = +r.rating > 0 ? 'is-done' : (r.status === 'completed' ? 'is-now' : '');
			} else {
				cls = i <= at ? 'is-done' : (i === at + 1 ? 'is-now' : '');
			}
			return '<li class="' + cls + '"><span><i class="ti ' + s[1] + '"></i></span><b>' + s[0] + '</b></li>';
		}).join('') + '</ol>';
	}

	function detail(r) {
		var v = r.request_type === 'vehicle';
		var html = '';
		html += section('Request', 'ti-file-description',
			field('Request no.', r.request_no)
			+ field('Type', typeChip(r.request_type), false, true)
			+ field('Requested by', r.requester_name)
			+ field('Office', [r.division, r.section].filter(function (x) { return x && x !== '-'; }).join(' · '))
			+ field('Contact no.', r.contact_no)
			+ field('Filed', fmtDT(r.added_at))
			+ field(v ? 'Purpose of the trip' : 'Work requested / problem', r.purpose, true));
		if (v) {
			html += section('Trip', 'ti-map-pin',
				field('Destination', r.destination, true)
				+ field('When', fmtRange(r.trip_from, r.trip_to), true)
				+ field('Passengers', r.passenger_count ? String(r.passenger_count) : '')
				+ field('Preferred vehicle', r.vehicle_type_pref)
				+ field('Names of passengers', r.passengers, true));
		} else {
			html += section('Job order', 'ti-tool',
				field('Kind of work', r.job_category)
				+ field('Priority', r.priority)
				+ field('Preferred date', r.preferred_date ? fmtDate(r.preferred_date) : '')
				+ field('Location', r.location, true)
				+ field('Facility / equipment', r.asset_name ? (r.asset_code ? r.asset_code + ' · ' : '') + r.asset_name : '')
				+ field('Vehicle', r.job_plate_no ? r.job_plate_no + ' · ' + (r.job_vehicle_name || '') : ''));
		}
		if (+r.is_approved === 1 || +r.is_disapproved === 1) {
			html += section(+r.is_approved === 1 ? 'Approval' : 'Returned', +r.is_approved === 1 ? 'ti-checklist' : 'ti-arrow-back-up',
				field(+r.is_approved === 1 ? 'Approved by' : 'Disapproved by', r.approver_name || r.approver)
				+ field('On', fmtDT(r.approved_at))
				+ field('Remarks', r.remarks, true));
		}
		if (+r.is_scheduled === 1) {
			html += section('Schedule and assignment', 'ti-calendar-event',
				(v ? field('Vehicle', r.plate_no ? r.plate_no + ' · ' + (r.vehicle_name || '') : '') + field('Driver', (r.driver_name || '') + (r.driver_contact ? ' · ' + r.driver_contact : ''))
					: field('Assigned to', r.assigned_to))
				+ field('Schedule', fmtRange(r.schedule_start, r.schedule_end), true)
				+ field('Notes', r.schedule_notes, true));
		}
		if (+r.is_started === 1) {
			var km = +r.odometer_end > 0 ? (+r.odometer_end - +r.odometer_start) : 0;
			html += section(v ? 'Utilization' : 'Service implementation', v ? 'ti-gauge' : 'ti-hammer',
				field(v ? 'Departed' : 'Started', fmtDT(r.actual_start))
				+ field(v ? 'Returned' : 'Finished', +r.is_completed === 1 ? fmtDT(r.actual_end) : '')
				+ (v ? field('Odometer out', +r.odometer_start ? Number(r.odometer_start).toLocaleString() + ' km' : '')
					+ field('Odometer in', +r.odometer_end ? Number(r.odometer_end).toLocaleString() + ' km' : '')
					+ field('Distance', km > 0 ? km.toLocaleString() + ' km' : '')
					+ field('Fuel used', +r.fuel_liters ? num(r.fuel_liters) + ' L (estimated' + (km > 0 && +r.km_per_liter ? ' from ' + km.toLocaleString() + ' km at ' + num(r.km_per_liter) + ' km/L' : '') + ')' : '')
					+ field('Fuel cost', +r.fuel_cost ? money(r.fuel_cost) : '')
					+ (r.receipts && r.receipts.length ? field('Fuel receipt', '<div class="vrp-receipts">' + r.receipts.map(function (f) {
						return '<a href="' + mesiteurl + 'vrp/myrequest?meaction=RECEIPT-FILE&id=' + f.recid + '" target="_blank" rel="noopener"><i class="ti ' + (+f.is_image ? 'ti-photo' : 'ti-file') + '"></i>' + esc(f.orig_name) + '</a>';
					}).join('') + '</div>', true, true) : '')
					: field('Work done', r.work_done, true) + field('Materials / parts', r.materials, true) + field('Cost', +r.service_cost ? money(r.service_cost) : ''))
				+ field('Notes', r.service_notes, true));
		}
		if (+r.rating > 0) {
			var words = { 1: 'Poor', 2: 'Fair', 3: 'Good', 4: 'Very good', 5: 'Excellent' }[+r.rating] || '';
			var tags = String(r.feedback_tags || '').split(';').map(function (t) { return t.trim(); }).filter(Boolean);
			html += section('Feedback', 'ti-star',
				field('Rating', stars(r.rating) + ' <b class="ms-1">' + esc(words) + '</b>', false, true)
				+ field('On', fmtDT(r.feedback_at))
				+ (tags.length ? field(+r.rating <= 3 ? 'What went wrong' : 'What went well', '<div class="vrp-tag-list' + (+r.rating <= 3 ? ' is-low' : '') + '">' + tags.map(function (t) { return '<span>' + esc(t) + '</span>'; }).join('') + '</div>', true, true) : '')
				+ field('Comments', r.feedback, true));
		}
		if (+r.is_cancelled === 1) {
			html += section('Cancelled', 'ti-ban', field('On', fmtDT(r.cancelled_at)) + field('Reason', r.cancel_reason, true));
		}
		return html;
	}

	function timeline(history) {
		if (!history || !history.length) { return '<div class="text-muted small">No activity yet.</div>'; }
		return '<ol class="vrp-timeline">' + history.map(function (h) {
			var a = ACTIONS[String(h.action_type || '').toUpperCase()] || [String(h.action_type || '').toLowerCase().replace(/_/g, ' '), 'slate', 'ti-point'];
			return '<li><span class="vrp-tl-dot tone-' + a[1] + '"><i class="ti ' + a[2] + '"></i></span><div class="vrp-tl-body">'
				+ '<div class="vrp-tl-head"><b>' + esc(a[0]) + '</b><small>' + (h.added_at ? fmtDT(h.added_at) : 'Date not recorded') + '</small></div>'
				+ '<div class="vrp-tl-by">' + esc(h.action_by_name || h.action_by || '') + '</div>'
				+ (h.remarks ? '<div class="vrp-tl-text">' + esc(h.remarks) + '</div>' : '') + '</div></li>';
		}).join('') + '</ol>';
	}

	// The folded timeline strip: the latest entry, and a button that opens / closes the whole list
	// (closed again for each record opened)
	function tlBar(history) {
		var latest = document.getElementById('vrpTlLatest'), btn = document.getElementById('vrpTlToggle'), wrap = document.getElementById('vrpTlWrap');
		if (!latest) { return; }
		var h = history[0];
		var a = h ? (ACTIONS[String(h.action_type || '').toUpperCase()] || [String(h.action_type || '').toLowerCase().replace(/_/g, ' '), 'slate', 'ti-point']) : null;
		latest.innerHTML = h
			? '<span class="vrp-tl-dot tone-' + a[1] + '"><i class="ti ' + a[2] + '"></i></span><span class="vrp-tl-line"><small>Latest</small> <b>' + esc(a[0]) + '</b>'
				+ ' · ' + esc(h.action_by_name || h.action_by || '') + ' · ' + (h.added_at ? fmtDT(h.added_at) : 'Date not recorded') + '</span>'
			: '<span class="text-muted small">No activity yet.</span>';
		var label = function (open) { return '<i class="ti ti-route me-1"></i>' + (open ? 'Hide timeline' : 'Status timeline (' + history.length + ')') + '<i class="ti ti-chevron-' + (open ? 'up' : 'down') + ' ms-1"></i>'; };
		wrap.classList.add('d-none');
		btn.setAttribute('aria-expanded', 'false');
		btn.classList.toggle('d-none', !history.length);
		btn.innerHTML = label(false);
		btn.onclick = function () {
			var open = wrap.classList.toggle('d-none') === false;
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			btn.innerHTML = label(open);
		};
	}

	function banner(r) {
		var el = document.getElementById('vrpBanner');
		var text = '', cls = '';
		if (r.status === 'disapproved') { cls = 'alert-danger'; text = '<b>Returned</b> by ' + esc(r.approver_name || r.approver) + (r.remarks ? ': ' + esc(r.remarks) : '') + '. The requester can correct it and send it back.'; }
		else if (r.status === 'cancelled') { cls = 'alert-secondary'; text = '<b>Cancelled</b> by the requester' + (r.cancel_reason ? ': ' + esc(r.cancel_reason) : '') + '.'; }
		else if (r.status === 'completed' && +r.rating === 0) { cls = 'alert-success'; text = '<b>Completed</b> ' + fmtDT(r.completed_at) + '. Waiting for the requester\'s feedback.'; }
		el.className = text ? 'alert mb-3 ' + cls : 'alert d-none mb-3';
		el.innerHTML = text;
	}

	// Fill the record window (title, chips, stepper, details, timeline); the page adds its own actions
	function fill(r) {
		document.getElementById('vrpTitle').textContent = (r.request_type === 'vehicle' ? 'Vehicle request ' : 'Job order ') + r.request_no;
		document.getElementById('vrpSub').innerHTML = esc(r.requester_name) + ' &nbsp;' + chip(r.status);
		document.getElementById('vrpModalIcon').className = 'fods-modal-icon ' + (TYPE[r.request_type] || TYPE.vehicle)[0];
		document.getElementById('vrpModalIcon').innerHTML = '<i class="ti ' + (TYPE[r.request_type] || TYPE.vehicle)[2] + '"></i>';
		document.getElementById('vrpStepper').innerHTML = stepper(r);
		document.getElementById('vrpDetail').innerHTML = detail(r);
		document.getElementById('vrpTimeline').innerHTML = timeline(r.history);
		tlBar(r.history || []);
		var hist = document.getElementById('vrpHistoryBtn');
		if (hist) { hist.setAttribute('data-history-recid', r.recid); }
		banner(r);
		VrpCommon.record = r;
	}

	// GET <page>?meaction=MAIN-LOAD&recid= then fill and show; done(r) adds the page's actions
	function open(route, recid, done) {
		window.jQuery.getJSON(mesiteurl + route, { meaction: 'MAIN-LOAD', recid: recid })
			.done(function (r) {
				fill(r);
				if (done) { done(r); }
				bootstrap.Modal.getOrCreateInstance(document.getElementById('vrpModal')).show();
			})
			.fail(function (xhr) {
				toastr.error((xhr.responseJSON && xhr.responseJSON.error) || 'Could not load this request.', 'Oops!', { closeButton: true });
			});
	}

	function print(recid) {
		document.getElementById('vrpPrintFrame').src = mesiteurl + 'vrp/myrequest?meaction=PRINT&recid=' + encodeURIComponent(recid);
		bootstrap.Modal.getOrCreateInstance(document.getElementById('vrpPrintModal')).show();
	}

	// POST a save; the model answers with a toastr <script> (and a reload when it worked).
	// data may be a FormData (files, e.g. a fuel receipt): sent as multipart as it is
	function post(route, data, btn, label) {
		var $ = window.jQuery;
		var $btn = btn ? $(btn) : null, html = $btn ? $btn.html() : '';
		if ($btn) { $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>' + (label || 'Saving...')); }
		$.ajax({
			type: 'POST',
			url: mesiteurl + route,
			data: data,
			processData: !(data instanceof FormData),
			contentType: data instanceof FormData ? false : 'application/x-www-form-urlencoded; charset=UTF-8',
			global: false,
			cache: false,
			success: function (out) { $('.me-outp-msg').html(out); },
			error: function (xhr, status, error) { toastr.error('Could not save. ' + (error || ''), 'Oops!', { closeButton: true }); },
			complete: function () { if ($btn) { setTimeout(function () { $btn.prop('disabled', false).html(html); }, 1500); } }
		});
	}

	//LIBRARY PAGES (Vehicles, Drivers, Facilities, Maintenance): small form helpers

	// whole days from today to a date (negative = past), or null
	function daysTo(date) {
		var d = parse(String(date || '').slice(0, 10) + ' 00:00:00');
		if (!d) { return null; }
		var t = new Date(); t.setHours(0, 0, 0, 0);
		return Math.round((d - t) / 86400000);
	}

	// fill a <select>: list = ['a', ...] | {value: label} | [[value, label], ...]; blank = [value, label]
	function options(id, list, blank) {
		var items = list && !Array.isArray(list) ? Object.keys(list).map(function (k) { return [k, list[k]]; })
			: (list || []).map(function (x) { return Array.isArray(x) ? x : [x, x]; });
		document.getElementById(id).innerHTML = (blank ? '<option value="' + esc(blank[0]) + '">' + esc(blank[1]) + '</option>' : '')
			+ items.map(function (x) { return '<option value="' + esc(x[0]) + '">' + esc(x[1]) + '</option>'; }).join('');
	}

	// set fields by id from a record (checkboxes: 1/0; dates: first 10 characters)
	function setFields(ids, r, defaults) {
		ids.forEach(function (id) {
			var el = document.getElementById(id);
			var v = r ? r[id] : (defaults && id in defaults ? defaults[id] : '');
			if (el.type === 'checkbox') { el.checked = r ? +v === 1 : (defaults && id in defaults ? !!defaults[id] : true); }
			else if (el.type === 'date') { el.value = v ? String(v).slice(0, 10) : ''; }
			else { el.value = v == null ? '' : v; }
		});
	}

	function getFields(ids) {
		var out = {};
		ids.forEach(function (id) { var el = document.getElementById(id); out[id] = el.type === 'checkbox' ? (el.checked ? 1 : 0) : el.value; });
		return out;
	}

	// a form that can't be saved by this user is read-only
	function lockForm(formId, locked) {
		document.querySelectorAll('#' + formId + ' input, #' + formId + ' select, #' + formId + ' textarea').forEach(function (el) {
			if (el.type !== 'hidden') { el.disabled = !!locked; }
		});
	}

	//TRIPS TAB (Library > Vehicles / Drivers): a vehicle's or driver's recorded trips.
	// opts: { route: 'vrp/myvehicles' | 'vrp/mydrivers', by: 'vehicle' | 'driver', recid, el, countEl }
	var TRIP_STATUS = {
		upcoming: ['tone-indigo', 'Upcoming'],
		ongoing: ['tone-teal', 'On the trip'],
		to_close: ['tone-amber', 'To close'],
		completed: ['tone-green', 'Completed']
	};

	function tripList(opts) {
		var el = document.getElementById(opts.el), count = document.getElementById(opts.countEl);
		var filter = 'all', trips = [];
		el.innerHTML = '<div class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading trips...</div>';
		if (count) { count.textContent = ''; }

		function draw() {
			var done = trips.filter(function (t) { return t.trip_status === 'completed'; });
			var km = done.reduce(function (s, t) { return s + (+t.km || 0); }, 0);
			var liters = done.reduce(function (s, t) { return s + num(t.fuel_liters); }, 0);
			var cost = done.reduce(function (s, t) { return s + num(t.fuel_cost); }, 0);
			var rated = done.filter(function (t) { return +t.rating > 0; });
			var avg = rated.length ? rated.reduce(function (s, t) { return s + +t.rating; }, 0) / rated.length : 0;
			var n = function (k) { return trips.filter(function (t) { return t.trip_status === k; }).length; };
			var shown = trips.filter(function (t) { return filter === 'all' || t.trip_status === filter; });
			var tile = function (label, value, sub) { return '<div class="vrp-trip-tile"><div class="lbl">' + label + '</div><div class="val">' + value + '</div>' + (sub ? '<div class="sub">' + sub + '</div>' : '') + '</div>'; };

			el.innerHTML = '<div class="vrp-trip-tiles">'
				+ tile('Trips completed', done.length.toLocaleString(), n('upcoming') ? n('upcoming') + ' upcoming' : '')
				+ tile('Distance', km.toLocaleString() + ' km', done.length ? Math.round(km / done.length).toLocaleString() + ' km per trip' : '')
				+ tile('Fuel', (Math.round(liters * 100) / 100).toLocaleString() + ' L', money(cost))
				+ tile('Rating', rated.length ? '<span class="d-inline-flex align-items-center gap-1">' + stars(Math.round(avg)) + ' ' + avg.toFixed(1) + '</span>' : '—', rated.length ? rated.length + ' rated' : 'No ratings yet')
				+ '</div>'
				+ '<div class="fods-filter mb-2" data-trip-filter>' + [['all', 'All', trips.length], ['upcoming', 'Upcoming', n('upcoming')], ['ongoing', 'On the trip', n('ongoing')], ['to_close', 'To close', n('to_close')], ['completed', 'Completed', done.length]]
					.map(function (p) { return '<button type="button" class="' + (filter === p[0] ? 'active' : '') + '" data-filter="' + p[0] + '">' + p[1] + ' <span class="text-muted">' + p[2] + '</span></button>'; }).join('') + '</div>'
				+ (shown.length ? '<div class="vrp-trips-wrap"><table class="vrp-trips"><thead><tr><th>When</th><th>Trip</th><th class="d-none d-md-table-cell">' + (opts.by === 'vehicle' ? 'Driver' : 'Vehicle') + '</th><th class="text-end">Use</th><th>Status</th></tr></thead><tbody>'
					+ shown.map(function (t) {
						var when = t.trip_status === 'completed' && t.actual_start ? fmtRange(t.actual_start, t.actual_end) : fmtRange(t.schedule_start, t.schedule_end);
						var other = opts.by === 'vehicle' ? (t.driver_name || '—') : ((t.plate_no || '—') + (t.vehicle_name ? '<div class="small text-muted">' + esc(t.vehicle_name) + '</div>' : ''));
						var s = TRIP_STATUS[t.trip_status] || TRIP_STATUS.upcoming;
						var use = t.trip_status === 'completed' ? '<b>' + Number(t.km).toLocaleString() + ' km</b><div class="small text-muted">' + (num(t.fuel_liters) ? num(t.fuel_liters) + ' L · ' + money(t.fuel_cost) : 'No fuel') + '</div>' : '<span class="text-muted">—</span>';
						return '<tr data-recid="' + t.recid + '" title="Open ' + esc(t.request_no) + ' on Requests">'
							+ '<td class="small">' + esc(when) + '</td>'
							+ '<td><div class="fw-semibold text-dark">' + esc(t.request_no) + ' · ' + esc(t.destination || '—') + '</div><div class="small text-muted">' + esc(t.requester_name || '') + (t.division ? ' · ' + esc(t.division) : '') + (+t.passenger_count ? ' · ' + t.passenger_count + ' pax' : '') + '</div></td>'
							+ '<td class="d-none d-md-table-cell small">' + (opts.by === 'vehicle' ? esc(other) : other) + '</td>'
							+ '<td class="text-end small">' + use + '</td>'
							+ '<td><span class="fods-chip ' + s[0] + '"><span class="fods-dot"></span>' + s[1] + '</span>' + (+t.rating > 0 ? '<div class="mt-1">' + stars(t.rating) + '</div>' : '') + '</td></tr>';
					}).join('') + '</tbody></table></div>'
					: '<div class="text-center text-muted py-4"><i class="ti ti-route fs-6 d-block mb-1"></i>' + (trips.length ? 'No trips here' : 'No trips recorded yet') + '</div>');
		}

		el.onclick = function (e) {
			var pill = e.target.closest('[data-trip-filter] button');
			if (pill) { filter = pill.getAttribute('data-filter'); draw(); return; }
			var row = e.target.closest('tr[data-recid]');
			if (row) { window.open(mesiteurl + 'vrp/myrequest?meaction=MAIN&recid=' + encodeURIComponent(row.getAttribute('data-recid')), '_blank'); }
		};

		window.jQuery.getJSON(mesiteurl + opts.route, { meaction: 'TRIPS', recid: opts.recid })
			.done(function (rows) {
				trips = rows || [];
				if (count) { count.textContent = trips.length ? String(trips.length) : ''; }
				draw();
			})
			.fail(function () { el.innerHTML = '<div class="alert alert-danger mb-0">Could not load the trips.</div>'; });
	}

	document.addEventListener('DOMContentLoaded', function () {
		var p = document.getElementById('vrpPrintBtn');
		if (p) { p.addEventListener('click', function () { if (VrpCommon.record) { print(VrpCommon.record.recid); } }); }
	});

	// A yes / no question in the portal's own dialog (never the browser's confirm()): over the
	// window it is asked from (host), the action button red by default. o: {host, title,
	// subtitle, message, facts, verb, icon, tone, busyLabel}; yes(done) runs on confirm and
	// calls done() when its request is over (the dialog closes then).
	function confirm(o, yes) {
		window.FodsDecision.open({
			mode: 'confirm', host: o.host || document.body, title: o.title, subtitle: o.subtitle || '', message: o.message || '',
			facts: o.facts || [], verb: o.verb || 'Confirm', icon: o.icon || 'ti-alert-triangle', tone: o.tone || 'danger', busyLabel: o.busyLabel,
			submit: function (_, done) { yes(function () { window.FodsDecision.close(); done(); }); }
		});
	}

	return {
		confirm: confirm,
		url: mesiteurl, STATUS: STATUS, TYPE: TYPE, record: null,
		esc: esc, num: num, money: money, parse: parse, fmtDate: fmtDate, fmtTime: fmtTime, fmtDT: fmtDT, fmtRange: fmtRange,
		toInput: toInput, now: fmtNow, chip: chip, typeChip: typeChip, stars: stars, primaryCell: primaryCell, searchText: searchText,
		yearOf: yearOf, yearPicker: yearPicker, dtLanguage: dtLanguage, filters: filters, open: open, fill: fill, print: print, post: post,
		daysTo: daysTo, options: options, setFields: setFields, getFields: getFields, lockForm: lockForm, tripList: tripList
	};
})();
