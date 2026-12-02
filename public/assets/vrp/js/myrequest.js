var __mysys_vrp_request_ent = new __mysys_vrp_request_ent();
function __mysys_vrp_request_ent() {
	const V = VrpCommon;
	const rows = window.__vrp_rows || [];
	const staff = !!window.__vrp_staff;
	const lk = window.__vrp_lookups || {};
	const bookings = window.__vrp_bookings || [];
	const me = window.__vrp_me || {};
	const perms = window.__vrp_perms || {};

	let table = null;
	let stage = 'all';         // card / stage pill
	let type = '';             // Vehicles / Job orders pill
	let year = 'all';
	let kind = 'vehicle';      // request form: vehicle | job
	let rating = 0;            // feedback panel

	//REQUESTS - FILTERS
	// "Ongoing" = scheduled (on the trip / work under way during its window) or started;
	// "To rate" = the user's own completed requests not rated yet
	function matches(r, key) {
		switch (key) {
			case 'all': return true;
			case 'ongoing': return r.status === 'scheduled' || r.status === 'in_progress';
			case 'rate': return r.is_mine && r.status === 'completed' && +r.rating === 0;
			case 'mine': return !!r.is_mine;
		}
		return r.status === key;
	}

	function inYear(r) { return year === 'all' || V.yearOf(r) === year; }

	// within its scheduled window right now
	function liveNow(r) {
		if (r.status !== 'scheduled') { return false; }
		var s = V.parse(r.schedule_start), e = V.parse(r.schedule_end), n = new Date();
		return s && e && s <= n && n <= e;
	}

	function chip(r) {
		if (liveNow(r)) { return '<span class="fods-chip tone-teal"><span class="fods-dot"></span>' + (r.request_type === 'vehicle' ? 'On the trip' : 'Work under way') + '</span>'; }
		if (r.status === 'scheduled' && V.parse(r.schedule_end) < new Date()) { return '<span class="fods-chip tone-amber"><span class="fods-dot"></span>To close</span>'; }
		return V.chip(r.status);
	}

	//REQUESTS - STAT CARDS (the ones this user acts on say so)
	function renderCards() {
		var list = rows.filter(inYear).filter(function (r) { return !type || r.request_type === type; });
		var n = function (k) { return list.filter(function (r) { return matches(r, k); }).length; };
		['pending', 'approved', 'ongoing', 'completed'].forEach(function (k) {
			document.querySelector('[data-card-value="' + k + '"]').textContent = n(k).toLocaleString();
		});
		var toClose = list.filter(function (r) { return r.status === 'scheduled' && V.parse(r.schedule_start) <= new Date(); }).length;
		var returned = n('disapproved'), toRate = n('rate');
		document.querySelector('[data-card-label="pending"]').textContent = 'For approval' + (returned ? ' · ' + returned + ' returned' : '');
		document.querySelector('[data-card-label="ongoing"]').textContent = 'Ongoing' + (perms.close && toClose ? ' · ' + toClose + ' to close' : '');
		document.querySelector('[data-card-label="completed"]').textContent = 'Completed' + (toRate ? ' · ' + toRate + ' to rate' : '');
	}

	function assignment(r) {
		if (+r.is_scheduled !== 1) {
			return '<span class="text-muted small">' + ({ pending: 'Waiting for approval', approved: 'Waiting to be scheduled', disapproved: 'Returned to the requester' }[r.status] || '—') + '</span>';
		}
		var who = r.request_type === 'vehicle' ? (r.plate_no || '') + (r.driver_name ? ' · ' + r.driver_name : '') : r.assigned_to;
		return '<div class="small"><div class="fw-semibold text-dark">' + V.esc(who || '—') + '</div><div class="text-muted">' + V.esc(V.fmtRange(r.schedule_start, r.schedule_end)) + '</div></div>';
	}

	// the row's button: the step this user takes on it, else View
	function actionFor(r) {
		if (r.status === 'pending' && perms.approve) { return ['ti-file-search', 'Review']; }
		if (r.status === 'approved' && perms.schedule) { return ['ti-calendar-event', 'Schedule']; }
		if ((r.status === 'scheduled' || r.status === 'in_progress') && perms.close && V.parse(r.schedule_start) <= new Date()) { return ['ti-circle-check', 'Close']; }
		if (r.is_mine && r.status === 'disapproved') { return ['ti-pencil', 'Correct']; }
		if (matches(r, 'rate')) { return ['ti-star', 'Rate']; }
		return null;
	}

	//REQUESTS - LIST
	this.__table = function () {
		var $ = window.jQuery;
		$.fn.dataTable.ext.search.push(function (settings, data, idx) {
			if (settings.nTable.id !== 'reqTable') { return true; }
			var r = settings.aoData[idx]._aData;
			return inYear(r) && (!type || r.request_type === type) && matches(r, stage);
		});
		var cols = [
			{ data: 'request_no', className: 'cell-primary', render: function (v, t, r) { return t === 'display' ? V.primaryCell(r) : V.searchText(r); } }
		];
		if (staff) {
			cols.push({
				data: 'requester_name', className: 'd-none d-md-table-cell',
				render: function (v, t, r) { return t === 'display' ? '<div class="small"><div class="fw-semibold text-dark">' + V.esc(v) + (r.is_mine ? ' <span class="text-muted">(you)</span>' : '') + '</div><div class="text-muted">' + V.esc([r.division, r.section].filter(function (x) { return x && x !== '-'; }).join(' · ')) + '</div></div>' : (v || ''); }
			});
		}
		cols.push(
			{ data: 'status', className: 'cell-right', render: function (v, t, r) { return t === 'display' ? chip(r) + (v === 'completed' && +r.rating > 0 ? '<div class="mt-1">' + V.stars(r.rating) + '</div>' : '') : V.STATUS[v][1]; } },
			{ data: 'schedule_start', className: 'd-none d-lg-table-cell', orderable: false, render: function (v, t, r) { return t === 'display' ? assignment(r) : (v || ''); } },
			{ data: 'added_at', className: 'd-none d-xl-table-cell text-muted small', render: function (v, t) { return t === 'display' ? V.fmtDT(v) : (v || ''); } },
			{
				data: null, orderable: false, searchable: false, className: 'cell-actions text-end',
				render: function (v, t, r) {
					var a = actionFor(r);
					var main = a ? '<button type="button" class="btn btn-sm btn-fods req-open" data-recid="' + r.recid + '"><i class="ti ' + a[0] + ' me-1"></i>' + a[1] + '</button>'
						: '<button type="button" class="fods-icon-btn is-teal req-open" data-recid="' + r.recid + '" title="Open"><i class="ti ti-eye"></i></button>';
					return '<div class="d-flex justify-content-end align-items-center gap-1">' + main
						+ '<button type="button" class="fods-icon-btn req-print" data-recid="' + r.recid + '" title="Print"><i class="ti ti-printer"></i></button></div>';
				}
			}
		);
		table = $('#reqTable').DataTable({
			data: rows,
			deferRender: true,
			pageLength: 10,
			lengthChange: false,
			autoWidth: false,
			order: [[cols.length - 2, 'desc']],
			dom: 't<"d-flex flex-wrap justify-content-between align-items-center"ip>',
			language: V.dtLanguage(),
			columns: cols
		});
		$('#reqTableSearch').on('input', function () { table.search(this.value).draw(); });

		// stage (cards + stage pills) and type (Vehicles / Job orders) filter together; All clears both
		function paint() {
			$('#reqTableFilter button').removeClass('active');
			if (stage === 'all' && !type) { $('#reqTableFilter [data-filter="all"]').addClass('active'); }
			if (stage !== 'all') { $('#reqTableFilter [data-filter="' + stage + '"]').addClass('active'); }
			if (type) { $('#reqTableFilter [data-type="' + type + '"]').addClass('active'); }
			$('.fods-stat[data-table="reqTable"]').removeClass('is-active').filter('[data-filter="' + stage + '"]').addClass('is-active');
			renderCards();
			table.draw();
		}
		this.setStage = function (key) { stage = key || 'all'; paint(); };
		$(document).on('click', '#reqTableFilter [data-filter]', function () {
			var key = $(this).data('filter');
			if (key === 'all') { stage = 'all'; type = ''; } else { stage = stage === key ? 'all' : key; }
			paint();
		});
		$(document).on('click', '#reqTableFilter [data-type]', function () { var t = $(this).data('type'); type = type === t ? '' : t; paint(); });
		$(document).on('click', '.fods-stat[data-table="reqTable"]', function () {
			var key = $(this).data('filter'); stage = stage === key ? 'all' : key; paint();
			// a card filters the list: from the Calendar tab, go back to it
			var listTab = document.querySelector('[data-bs-target="#reqPaneList"]');
			if (listTab && !listTab.classList.contains('active') && window.bootstrap) { bootstrap.Tab.getOrCreateInstance(listTab).show(); }
		});

		year = V.yearPicker('reqYear', 'fods.year.vrprequest', rows, function (y) { year = y; paint(); });
		paint();

		$(document).on('click', '#reqTable .req-open', function () { __mysys_vrp_request_ent.__open($(this).data('recid')); });
		$(document).on('click', '#reqTable .req-print', function () { V.print($(this).data('recid')); });
	};

	//REQUESTS - CALENDAR: month / week / day / list. Scheduled, ongoing and completed
	//requests at their times, and requests not yet scheduled at the date asked for
	//(dashed: a forecast, not a booking). Filters: type, vehicle, not yet scheduled.
	this.__calendar = function () {
		var box = document.getElementById('reqCalendar');
		var sel = document.getElementById('calVehicle');
		var typeSel = document.getElementById('calType');
		var asked = document.getElementById('calAsked');
		var done = document.getElementById('calDone');
		var VIEWS = ['month', 'week', 'day', 'list'];
		var DOW = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
		var LIST_DAYS = 30;
		var view = 'month';
		try { view = localStorage.getItem('fods.vrp.calview') || 'month'; } catch (e) { /* storage off */ }
		if (VIEWS.indexOf(view) < 0) { view = 'month'; }
		var anchor = dayOf(new Date());

		sel.innerHTML = '<option value="">All vehicles</option>' + (lk.vehicles || []).map(function (v) { return '<option value="' + v.recid + '">' + V.esc(v.plate_no + ' · ' + v.vehicle_name) + '</option>'; }).join('');

		function pad(n) { return String(n).padStart(2, '0'); }
		function dayOf(d) { var x = new Date(d); x.setHours(0, 0, 0, 0); return x; }
		function addDays(d, n) { var x = new Date(d); x.setDate(x.getDate() + n); return x; }
		function keyOf(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
		function fromKey(k) { var p = k.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
		function hm(d) { var h = d.getHours(), m = d.getMinutes(); return (h % 12 || 12) + (m ? ':' + pad(m) : '') + (h < 12 ? ' AM' : ' PM'); }
		function fmt(d, o) { return d.toLocaleDateString('en-US', o); }

		// one event per request
		function ev(r, s, e, kind, status) {
			var job = r.request_type === 'job';
			var plate = r.plate_no || r.job_plate_no || '';
			return {
				id: r.recid, no: r.request_no, type: r.request_type, s: s.getTime(), e: e.getTime(), kind: kind, status: status,
				vid: String((job ? r.job_vehicle_id : r.vehicle_id) || ''),
				title: job ? (r.job_category || 'Job order') + (r.location ? ' · ' + r.location : '') : (r.destination || 'Vehicle trip'),
				who: kind === 'asked'
					? (r.requester_name || '') + (status === 'pending' ? ' · for approval' : ' · approved, to schedule')
					: (job ? [r.assigned_to, plate] : [plate, r.driver_name]).filter(Boolean).join(' · '),
				res: kind === 'done' ? result(r) : ''
			};
		}
		// what an accomplished request came to: distance and fuel, or the job's cost; its rating
		function result(r) {
			var out = [];
			if (r.request_type === 'vehicle') {
				var km = V.num(r.odometer_end) - V.num(r.odometer_start);
				if (km > 0) { out.push(km.toLocaleString() + ' km'); }
				if (V.num(r.fuel_cost) > 0) { out.push('fuel ' + V.money(r.fuel_cost)); }
			} else if (V.num(r.service_cost) > 0) { out.push('cost ' + V.money(r.service_cost)); }
			if (+r.rating > 0) { out.push(r.rating + '/5 rating'); }
			return out.join(' · ');
		}
		var events = (function () {
			var out = [], seen = {};
			rows.forEach(function (r) {
				var s, e, kind;
				if (r.status === 'cancelled' || r.status === 'disapproved') { return; }
				if (r.status === 'scheduled' || r.status === 'in_progress') {
					s = V.parse(r.schedule_start); e = V.parse(r.schedule_end); kind = r.status === 'in_progress' ? 'live' : 'booked';
				} else if (r.status === 'completed') {
					s = V.parse(r.actual_start) || V.parse(r.schedule_start); e = V.parse(r.actual_end) || V.parse(r.schedule_end); kind = 'done';
				} else if (r.request_type === 'vehicle') {
					s = V.parse(r.trip_from); e = V.parse(r.trip_to); kind = 'asked';
				} else {
					// a job order asks for a day: shown over office hours
					s = r.preferred_date ? V.parse(String(r.preferred_date).slice(0, 10) + ' 08:00:00') : null;
					e = s ? new Date(s.getTime() + 9 * 3600000) : null; kind = 'asked';
				}
				if (!s) { return; }
				if (!e || e <= s) { e = new Date(s.getTime() + 3600000); }
				seen[r.recid] = 1;
				out.push(ev(r, s, e, kind, r.status));
			});
			// other people's bookings (a requester's list has only their own requests)
			bookings.forEach(function (b) {
				var s = V.parse(b.schedule_start), e = V.parse(b.schedule_end);
				if (seen[b.recid] || !s || !e) { return; }
				out.push(ev(b, s, e, +b.is_started ? 'live' : 'booked', +b.is_started ? 'in_progress' : 'scheduled'));
			});
			return out.sort(function (a, b) { return a.s - b.s || a.e - b.e; });
		})();

		function visible() {
			return events.filter(function (x) {
				return (asked.checked || x.kind !== 'asked') && (done.checked || x.kind !== 'done') && (!typeSel.value || x.type === typeSel.value) && (!sel.value || x.vid === sel.value);
			});
		}
		// events on a day (a booking spanning days shows on each of them)
		function on(list, day) {
			var a = day.getTime(), b = addDays(day, 1).getTime();
			return list.filter(function (x) { return x.s < b && x.e > a; });
		}
		function statusLabel(x) { return x.kind === 'asked' ? 'Requested date, not yet scheduled' : x.kind === 'done' ? 'Accomplished' + (x.res ? ' · ' + x.res : '') : (V.STATUS[x.status] || ['', ''])[1]; }
		function mark(x) { return x.kind === 'done' ? '<i class="ti ti-circle-check vrp-cal-ok"></i>' : ''; }
		function tip(x) { return x.no + ' · ' + x.title + '\n' + span(x) + '\n' + (x.who ? x.who + '\n' : '') + statusLabel(x); }
		function span(x) {
			var s = new Date(x.s), e = new Date(x.e), o = { weekday: 'short', month: 'short', day: 'numeric' };
			return fmt(s, o) + ' ' + hm(s) + ' – ' + (keyOf(s) === keyOf(e) ? '' : fmt(e, o) + ' ') + hm(e);
		}
		function cls(x) { return 'vrp-cal-ev t-' + x.type + ' k-' + x.kind; }

		// the period on screen: [from, to), its title
		function period() {
			if (view === 'month') {
				var first = new Date(anchor.getFullYear(), anchor.getMonth(), 1);
				return { from: first, to: new Date(anchor.getFullYear(), anchor.getMonth() + 1, 1), title: fmt(first, { month: 'long', year: 'numeric' }) };
			}
			if (view === 'week') {
				var s = addDays(anchor, -anchor.getDay()), e = addDays(s, 6);
				return { from: s, to: addDays(s, 7), title: fmt(s, { month: 'short', day: 'numeric' }) + ' – ' + (s.getMonth() === e.getMonth() ? e.getDate() + ', ' + e.getFullYear() : fmt(e, { month: 'short', day: 'numeric', year: 'numeric' })) };
			}
			if (view === 'day') {
				return { from: anchor, to: addDays(anchor, 1), title: fmt(anchor, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) };
			}
			var last = addDays(anchor, LIST_DAYS - 1);
			return { from: anchor, to: addDays(anchor, LIST_DAYS), title: fmt(anchor, { month: 'short', day: 'numeric' }) + ' – ' + fmt(last, { month: 'short', day: 'numeric', year: 'numeric' }) };
		}

		// what the period holds: the forecast in one line
		function summary(list, p) {
			var inP = list.filter(function (x) { return x.s < p.to.getTime() && x.e > p.from.getTime(); });
			var n = function (f) { return inP.filter(f).length; };
			var trips = n(function (x) { return x.type === 'vehicle' && (x.kind === 'booked' || x.kind === 'live'); });
			var jobs = n(function (x) { return x.type === 'job' && (x.kind === 'booked' || x.kind === 'live'); });
			var doneN = n(function (x) { return x.kind === 'done'; });
			var wait = n(function (x) { return x.kind === 'asked'; });
			var busiest = null;
			if (view !== 'day') {
				for (var d = new Date(p.from); d < p.to; d = addDays(d, 1)) {
					var c = on(inP, d).length;
					if (c && (!busiest || c > busiest.c)) { busiest = { d: new Date(d), c: c }; }
				}
			}
			var part = function (v, one, many) { return '<span><b>' + v + '</b> ' + (v === 1 ? one : many) + '</span>'; };
			document.getElementById('calSum').innerHTML = inP.length
				? part(trips, 'scheduled vehicle trip', 'scheduled vehicle trips') + part(jobs, 'scheduled job order', 'scheduled job orders')
					+ (done.checked ? '<span class="is-done"><i class="ti ti-circle-check"></i><b>' + doneN + '</b> accomplished</span>' : '')
					+ (asked.checked ? part(wait, 'request not yet scheduled', 'requests not yet scheduled') : '')
					+ (busiest && busiest.c > 1 ? '<span class="is-busy"><i class="ti ti-flame"></i>Busiest: <b>' + fmt(busiest.d, { weekday: 'short', month: 'short', day: 'numeric' }) + '</b> (' + busiest.c + ')</span>' : '')
				: '<span>Nothing in this period.</span>';
		}

		function month(list) {
			var first = new Date(anchor.getFullYear(), anchor.getMonth(), 1);
			var start = addDays(first, -first.getDay());
			var days = new Date(anchor.getFullYear(), anchor.getMonth() + 1, 0).getDate();
			var cells = Math.ceil((first.getDay() + days) / 7) * 7;
			var today = keyOf(new Date());
			var h = '<div class="vrp-cal-month"><div class="vrp-cal-dow">' + DOW.map(function (d) { return '<div>' + d + '</div>'; }).join('') + '</div><div class="vrp-cal-grid">';
			for (var i = 0; i < cells; i++) {
				var d = addDays(start, i), k = keyOf(d), evs = on(list, d);
				var c = 'vrp-cal-cell' + (d.getMonth() !== first.getMonth() ? ' is-out' : '') + (k === today ? ' is-today' : '') + (d.getDay() === 0 || d.getDay() === 6 ? ' is-weekend' : '');
				h += '<div class="' + c + '"><div class="vrp-cal-dhead"><button type="button" class="vrp-cal-dnum" data-goday="' + k + '" title="Open this day">' + d.getDate() + '</button>'
					+ (evs.length ? '<span class="vrp-cal-count">' + evs.length + '</span>' : '') + '</div>';
				evs.slice(0, 3).forEach(function (x) {
					var cont = x.s < d.getTime();
					h += '<div class="' + cls(x) + '" data-recid="' + x.id + '" title="' + V.esc(tip(x)) + '">' + mark(x) + '<span class="vrp-cal-t">' + (cont ? 'Cont.' : hm(new Date(x.s))) + '</span><span class="vrp-cal-n">' + V.esc(x.no) + ' · ' + V.esc(x.title) + '</span></div>';
				});
				if (evs.length > 3) { h += '<button type="button" class="vrp-cal-more" data-goday="' + k + '">+' + (evs.length - 3) + ' more</button>'; }
				h += '</div>';
			}
			return h + '</div></div>';
		}

		// overlapping events share the column side by side
		function lanes(segs) {
			segs.sort(function (p, q) { return p.a - q.a || q.b - p.b; });
			var group = [], end = 0;
			function close() {
				var laneEnd = [];
				group.forEach(function (s) { var i = 0; while (i < laneEnd.length && laneEnd[i] > s.a) { i++; } laneEnd[i] = s.b; s.lane = i; });
				var all = group.slice();
				group.forEach(function (s) { s.n = laneEnd.length; s.group = all; });
				group = []; end = 0;
			}
			segs.forEach(function (s) { if (group.length && s.a >= end) { close(); } group.push(s); end = Math.max(end, s.b); });
			close();
			return segs;
		}

		function timeGrid(list, days) {
			// px per hour, and the least height of an event so its lines can be read: a short
			// event takes that much room, and events whose room overlaps go side by side
			var one = days.length === 1, HOUR = one ? 56 : 44, MIN = one ? 74 : 50;
			var minMs = MIN / HOUR * 3600000;
			function segs(d) {
				var a = d.getTime(), b = addDays(d, 1).getTime();
				return on(list, d).map(function (x) {
					var sa = Math.max(x.s, a), sb = Math.min(x.e, b);
					return { x: x, a: sa, b: Math.max(sb, sa + minMs) };
				});
			}
			var h0 = 6, h1 = 20; // 6 AM to 8 PM, widened to fit what is on screen
			days.forEach(function (d) {
				var a = d.getTime();
				segs(d).forEach(function (s) {
					h0 = Math.min(h0, Math.floor(Math.max(0, (s.a - a) / 3600000)));
					h1 = Math.max(h1, Math.ceil(Math.min(24, (s.b - a) / 3600000)));
				});
			});
			var now = new Date(), today = keyOf(now), height = (h1 - h0) * HOUR;
			var h = '<div class="vrp-cal-time' + (days.length === 1 ? ' is-day' : '') + '"><div class="vrp-cal-thead"><div></div>';
			days.forEach(function (d) {
				h += '<button type="button" class="vrp-cal-tday' + (keyOf(d) === today ? ' is-today' : '') + '" data-goday="' + keyOf(d) + '"><small>' + DOW[d.getDay()] + '</small><b>' + d.getDate() + '</b></button>';
			});
			h += '</div><div class="vrp-cal-tbody" style="height:' + height + 'px"><div class="vrp-cal-hours">';
			for (var t = h0; t < h1; t++) { h += '<div style="height:' + HOUR + 'px"><span>' + (t === 0 ? '12 AM' : hm(new Date(2000, 0, 1, t))) + '</span></div>'; }
			h += '</div>';
			days.forEach(function (d) {
				var a = d.getTime(), b = addDays(d, 1).getTime();
				h += '<div class="vrp-cal-col' + (keyOf(d) === today ? ' is-today' : '') + '">';
				for (var t = h0; t < h1; t++) { h += '<div class="vrp-cal-slot" style="top:' + (t - h0) * HOUR + 'px;height:' + HOUR + 'px"></div>'; }
				lanes(segs(d)).forEach(function (s) {
					// a week column is too narrow for more than 2 side by side: such a cluster
					// shows as one block listing its requests, which opens the day
					if (!one && s.n > 2) {
						if (s.group[0] !== s) { return; }
						var ga = Math.min.apply(null, s.group.map(function (g) { return g.a; }));
						var gb = Math.max.apply(null, s.group.map(function (g) { return g.b; }));
						var gs = Math.min.apply(null, s.group.map(function (g) { return g.x.s; }));
						var ge = Math.max.apply(null, s.group.map(function (g) { return g.x.e; }));
						var gTop = Math.max(0, ((ga - a) / 3600000 - h0) * HOUR);
						var gBottom = Math.min(height, ((gb - a) / 3600000 - h0) * HOUR);
						var allDone = s.group.every(function (g) { return g.x.kind === 'done'; });
						var items = s.group.slice().sort(function (p, q) { return p.x.s - q.x.s; });
						h += '<div class="vrp-cal-ev is-block is-group' + (allDone ? ' k-done' : '') + '" data-goday="' + keyOf(d) + '" title="Open this day" style="top:' + gTop + 'px;height:' + (Math.max(MIN, gBottom - gTop) - 2) + 'px;left:2px;width:calc(100% - 4px)">'
							+ '<span class="vrp-cal-t">' + (allDone ? '<i class="ti ti-circle-check vrp-cal-ok"></i>' : '') + s.group.length + ' requests</span>'
							+ '<span class="vrp-cal-w">' + hm(new Date(gs)) + ' – ' + hm(new Date(ge)) + '</span>'
							+ items.map(function (g) { return '<span class="vrp-cal-gi t-' + g.x.type + ' k-' + g.x.kind + '"><b>' + V.esc(hm(new Date(g.x.s))) + '</b> ' + V.esc(g.x.no) + '</span>'; }).join('')
							+ '</div>';
						return;
					}
					var top = Math.max(0, ((s.a - a) / 3600000 - h0) * HOUR);
					var bottom = Math.min(height, ((s.b - a) / 3600000 - h0) * HOUR);
					var x = s.x, w = 100 / s.n;
					h += '<div class="' + cls(x) + ' is-block" data-recid="' + x.id + '" title="' + V.esc(tip(x)) + '" style="top:' + top + 'px;height:' + (Math.max(MIN, bottom - top) - 2) + 'px;left:calc(' + (s.lane * w) + '% + 2px);width:calc(' + w + '% - 4px)">'
						+ '<span class="vrp-cal-t">' + mark(x) + (x.s < a ? 'Cont. ' : '') + hm(new Date(x.s)) + ' – ' + hm(new Date(x.e)) + '</span>'
						+ '<span class="vrp-cal-n"><b>' + V.esc(x.no) + '</b> · ' + V.esc(x.title) + '</span>'
						+ (x.who ? '<span class="vrp-cal-w">' + V.esc(x.who) + '</span>' : '')
						+ (x.res && days.length > 1 ? '<span class="vrp-cal-w">' + V.esc(x.res) + '</span>' : '')
						+ (days.length === 1 ? '<span class="vrp-cal-w">' + V.esc(statusLabel(x)) + '</span>' : '') + '</div>';
				});
				if (keyOf(d) === today) {
					var nowTop = ((now - a) / 3600000 - h0) * HOUR;
					if (nowTop >= 0 && nowTop <= height) { h += '<div class="vrp-cal-now" style="top:' + nowTop + 'px"></div>'; }
				}
				h += '</div>';
			});
			return h + '</div></div>';
		}

		function agenda(list, p) {
			var h = '';
			for (var d = new Date(p.from); d < p.to; d = addDays(d, 1)) {
				var evs = on(list, d);
				if (!evs.length) { continue; }
				h += '<div class="vrp-board-day"><h6>' + fmt(d, { weekday: 'long', month: 'short', day: 'numeric' }) + '</h6>' + evs.map(function (x) {
					var t = V.TYPE[x.type];
					return '<div class="vrp-board-item' + (x.kind === 'asked' ? ' is-asked' : '') + '" data-recid="' + x.id + '"><span class="vrp-row-icon ' + t[0] + '"><i class="ti ' + t[2] + '"></i></span>'
						+ '<div class="vrp-board-time">' + V.esc(hm(new Date(x.s))) + ' – ' + V.esc(hm(new Date(x.e))) + '</div>'
						+ '<div class="vrp-board-main"><b>' + V.esc(x.no) + '</b> · ' + V.esc(x.title) + '<small>' + V.esc(x.who) + '</small></div>'
						+ '<span class="vrp-cal-st k-' + x.kind + '">' + V.esc(statusLabel(x)) + '</span></div>';
				}).join('') + '</div>';
			}
			return h || '<div class="text-center text-muted py-4"><i class="ti ti-calendar fs-6 d-block mb-1"></i>Nothing in the next ' + LIST_DAYS + ' days</div>';
		}

		function draw() {
			var list = visible(), p = period();
			document.getElementById('calTitle').textContent = p.title;
			document.querySelectorAll('#calViews [data-view]').forEach(function (b) { b.classList.toggle('active', b.getAttribute('data-view') === view); });
			summary(list, p);
			if (view === 'month') { box.innerHTML = month(list); }
			else if (view === 'week') { box.innerHTML = timeGrid(list, [0, 1, 2, 3, 4, 5, 6].map(function (i) { return addDays(p.from, i); })); }
			else if (view === 'day') { box.innerHTML = timeGrid(list, [anchor]); }
			else { box.innerHTML = agenda(list, p); }
		}
		function move(step) {
			if (view === 'month') { anchor = new Date(anchor.getFullYear(), anchor.getMonth() + step, 1); }
			else { anchor = addDays(anchor, step * (view === 'week' ? 7 : view === 'day' ? 1 : LIST_DAYS)); }
			draw();
		}
		function setView(v) {
			view = v;
			try { localStorage.setItem('fods.vrp.calview', v); } catch (e) { /* storage off */ }
			draw();
		}

		document.getElementById('calPrev').addEventListener('click', function () { move(-1); });
		document.getElementById('calNext').addEventListener('click', function () { move(1); });
		document.getElementById('calToday').addEventListener('click', function () { anchor = dayOf(new Date()); draw(); });
		document.getElementById('calViews').addEventListener('click', function (e) { var b = e.target.closest('[data-view]'); if (b) { setView(b.getAttribute('data-view')); } });
		[sel, typeSel, asked, done].forEach(function (el) { el.addEventListener('change', draw); });
		box.addEventListener('click', function (e) {
			var day = e.target.closest('[data-goday]');
			if (day) { anchor = fromKey(day.getAttribute('data-goday')); setView('day'); return; }
			var item = e.target.closest('[data-recid]');
			if (item) { __mysys_vrp_request_ent.__open(item.getAttribute('data-recid')); }
		});
		draw();
	};

	//REQUESTS - FORM (new, or the requester correcting theirs)
	function options(sel, list, blank, label, value) {
		document.getElementById(sel).innerHTML = (blank !== null ? '<option value="' + (blank === '' ? '' : '0') + '">' + V.esc(blank || '—') + '</option>' : '')
			+ list.map(function (x) {
				var val = value ? value(x) : x, text = label ? label(x) : x;
				return '<option value="' + V.esc(val) + '">' + V.esc(text) + '</option>';
			}).join('');
	}

	function setKind(k) {
		kind = k;
		document.querySelectorAll('.vrp-kind button').forEach(function (b) {
			var on = b.getAttribute('data-kind') === k;
			b.classList.toggle('active', on);
			b.setAttribute('aria-checked', on ? 'true' : 'false');
		});
		document.querySelectorAll('#reqForm [data-for]').forEach(function (s) { s.classList.toggle('d-none', s.getAttribute('data-for') !== k); });
		document.getElementById('purposeHead').textContent = k === 'vehicle' ? 'Purpose of the trip' : 'Describe the work or the problem';
		document.getElementById('purpose').placeholder = k === 'vehicle' ? 'e.g. Data gathering for the nutrition survey in Region IV-A' : 'What needs fixing or doing, and what you have noticed';
		var t = V.TYPE[k];
		document.getElementById('reqModalIcon').className = 'fods-modal-icon ' + t[0];
		document.getElementById('reqModalIcon').innerHTML = '<i class="ti ' + t[2] + '"></i>';
	}

	function fillForm(r) {
		var set = function (id, v) { document.getElementById(id).value = v == null ? '' : v; };
		set('req_recid', r ? r.recid : '');
		set('req_name', r ? r.requester_name : me.full_name);
		set('req_office', [r ? r.division : me.division, r ? r.section : me.section].filter(function (x) { return x && x !== '-'; }).join(' · '));
		set('contact_no', r ? r.contact_no : me.contact_no);
		set('destination', r ? r.destination : '');
		set('trip_from', r ? V.toInput(r.trip_from) : '');
		set('trip_to', r ? V.toInput(r.trip_to) : '');
		set('passenger_count', r ? (r.passenger_count || 1) : 1);
		set('passengers', r ? r.passengers : '');
		set('vehicle_type_pref', r && r.vehicle_type_pref ? r.vehicle_type_pref : 'Any');
		set('job_category', r ? r.job_category : '');
		set('priority', r && r.priority ? r.priority : 'Normal');
		set('preferred_date', r && r.preferred_date ? String(r.preferred_date).slice(0, 10) : '');
		set('location', r ? r.location : '');
		set('asset_id', r ? (r.asset_id || 0) : 0);
		set('job_vehicle_id', r ? (r.job_vehicle_id || 0) : 0);
		set('purpose', r ? r.purpose : '');

		var banner = document.getElementById('reqBanner');
		banner.classList.toggle('d-none', !(r && r.status === 'disapproved'));
		banner.innerHTML = r && r.status === 'disapproved' ? '<b>Returned:</b> ' + V.esc(r.remarks || '') + '<br><small>Correct it, then submit: it goes back for approval.</small>' : '';
		document.getElementById('reqModalTitle').textContent = r ? 'Correct ' + r.request_no : 'New request';
		document.getElementById('reqModalSub').textContent = r ? 'Change what is needed, then submit again.' : 'It goes to the approver as soon as you submit it.';
		document.getElementById('reqSubmitBtn').innerHTML = '<i class="ti ti-send me-1"></i>' + (r && r.status === 'disapproved' ? 'Resubmit' : (r ? 'Save changes' : 'Submit request'));
		// the kind can only be picked for a new request
		document.querySelectorAll('.vrp-kind button').forEach(function (b) { b.disabled = !!r; });
		setKind(r ? r.request_type : kind);
	}

	this.__new = function (k) {
		kind = k === 'job' ? 'job' : 'vehicle';
		fillForm(null);
		bootstrap.Modal.getOrCreateInstance(document.getElementById('reqModal')).show();
		setTimeout(function () { document.getElementById(kind === 'vehicle' ? 'destination' : 'job_category').focus(); }, 300);
	};

	this.__edit = function (recid) {
		window.jQuery.getJSON(V.url + 'vrp/myrequest', { meaction: 'MAIN-LOAD', recid: recid }).done(function (r) {
			if (!r.can_edit) { toastr.warning('This request can no longer be changed.', 'Locked', { closeButton: true }); return; }
			bootstrap.Modal.getOrCreateInstance(document.getElementById('vrpModal')).hide();
			fillForm(r);
			bootstrap.Modal.getOrCreateInstance(document.getElementById('reqModal')).show();
		});
	};

	this.__form = function () {
		options('vehicle_type_pref', lk.vehicle_types || [], null);
		options('job_category', lk.job_categories || [], '');
		document.querySelector('#job_category option[value=""]').textContent = 'Pick the kind of work';
		options('priority', lk.priorities || [], null);
		options('asset_id', lk.assets || [], 'None', function (a) { return (a.asset_code ? a.asset_code + ' · ' : '') + a.asset_name + (a.location ? ' (' + a.location + ')' : ''); }, function (a) { return a.recid; });
		options('job_vehicle_id', lk.vehicles || [], 'None', function (v) { return v.plate_no + ' · ' + v.vehicle_name; }, function (v) { return v.recid; });

		document.querySelectorAll('.vrp-kind button').forEach(function (b) { b.addEventListener('click', function () { setKind(b.getAttribute('data-kind')); }); });
		document.querySelectorAll('[data-new-request]').forEach(function (b) { b.addEventListener('click', function () { __mysys_vrp_request_ent.__new(b.getAttribute('data-new-request')); }); });
		// picking a facility fills its location
		document.getElementById('asset_id').addEventListener('change', function () {
			var a = (lk.assets || []).filter(function (x) { return String(x.recid) === this.value; }, this)[0];
			if (a && a.location && !document.getElementById('location').value.trim()) { document.getElementById('location').value = a.location; }
		});

		document.getElementById('reqForm').addEventListener('submit', function (e) {
			e.preventDefault();
			var val = function (id) { return document.getElementById(id).value; };
			if (kind === 'vehicle' && val('trip_from') && val('trip_to') && val('trip_to') <= val('trip_from')) {
				toastr.warning('The trip must end after it starts.', 'Check the dates', { closeButton: true });
				return;
			}
			V.post('vrp/myrequest', {
				recid: val('req_recid'),
				request_type: kind,
				contact_no: val('contact_no'),
				purpose: val('purpose'),
				destination: val('destination'),
				trip_from: val('trip_from'),
				trip_to: val('trip_to'),
				passenger_count: val('passenger_count'),
				passengers: val('passengers'),
				vehicle_type_pref: val('vehicle_type_pref'),
				job_category: val('job_category'),
				location: val('location'),
				asset_id: val('asset_id'),
				job_vehicle_id: val('job_vehicle_id'),
				priority: val('priority'),
				preferred_date: val('preferred_date'),
				meaction: 'MAIN-SAVE'
			}, document.getElementById('reqSubmitBtn'), 'Submitting...');
		});
	};

	//REQUESTS - SCHEDULE PANEL (approved / scheduled; 49003)
	function overlaps(r, vid, did, start, end) {
		return bookings.filter(function (b) {
			if (String(b.recid) === String(r.recid) || !(b.schedule_start < end && b.schedule_end > start)) { return false; }
			var bv = b.request_type === 'job' ? b.job_vehicle_id : b.vehicle_id;
			return (vid && String(bv) === String(vid)) || (did && b.request_type === 'vehicle' && String(b.driver_id) === String(did));
		});
	}

	// clashes and capacity, as the server checks them (the server has the last word)
	function checkSchedule() {
		var r = V.record;
		if (!r || !r.can_schedule) { return; }
		var start = (document.getElementById('sch_start').value || '').replace('T', ' ') + ':00';
		var end = (document.getElementById('sch_end').value || '').replace('T', ' ') + ':00';
		var ok = start.length > 5 && end.length > 5;
		var out = [];
		if (ok && end <= start) { out.push(['is-bad', 'The schedule must end after it starts.']); }
		var vid = r.request_type === 'vehicle' ? document.getElementById('sch_vehicle').value : (+r.job_vehicle_id || '');
		var did = r.request_type === 'vehicle' ? document.getElementById('sch_driver').value : '';
		var v = (lk.vehicles || []).filter(function (x) { return String(x.recid) === String(vid); })[0];
		if (r.request_type === 'vehicle' && v && v.status !== 'available') { out.push(['is-bad', v.plate_no + ' is under maintenance and can\'t be booked.']); }
		if (r.request_type === 'vehicle' && v && +v.seats > 0 && +r.passenger_count > +v.seats) { out.push(['', v.plate_no + ' seats ' + v.seats + '; the request has ' + r.passenger_count + ' passengers.']); }
		if (ok) {
			overlaps(r, vid, did, start, end).forEach(function (b) {
				var who = String(b.request_type === 'job' ? b.job_vehicle_id : b.vehicle_id) === String(vid) ? (v ? v.plate_no : 'The vehicle') + ' is ' + (b.request_type === 'job' ? 'in for job order ' : 'booked for ') : 'The driver is on ';
				out.push(['is-bad', who + b.request_no + ' (' + V.fmtRange(b.schedule_start, b.schedule_end) + ').']);
			});
		}
		document.getElementById('schWarn').innerHTML = out.map(function (w) { return '<div class="vrp-warn ' + w[0] + '"><i class="ti ti-alert-triangle me-1"></i>' + V.esc(w[1]) + '</div>'; }).join('');
	}

	function fillSchedule(r) {
		var veh = r.request_type === 'vehicle';
		var panel = document.getElementById('schPanel');
		panel.querySelectorAll('[data-for]').forEach(function (el) { el.classList.toggle('d-none', el.getAttribute('data-for') !== r.request_type); });
		document.getElementById('schPanelTitle').textContent = r.status === 'approved' ? (veh ? 'Assign a vehicle and driver' : 'Assign the work') : 'Change the schedule';
		// vehicles: the preferred type first; each shows seats and status
		var pref = r.vehicle_type_pref && r.vehicle_type_pref !== 'Any' ? r.vehicle_type_pref : '';
		var vehicles = (lk.vehicles || []).slice().sort(function (a, b) { return (b.vehicle_type === pref) - (a.vehicle_type === pref); });
		document.getElementById('sch_vehicle').innerHTML = '<option value="">Pick a vehicle</option>' + vehicles.map(function (v) {
			return '<option value="' + v.recid + '"' + (v.status !== 'available' ? ' disabled' : '') + '>' + V.esc(v.plate_no + ' · ' + v.vehicle_name + ' (' + (v.vehicle_type || '—') + (+v.seats ? ', ' + v.seats + ' seats' : '') + ')' + (v.status !== 'available' ? ' · under maintenance' : '')) + '</option>';
		}).join('');
		document.getElementById('sch_driver').innerHTML = '<option value="">Pick a driver</option>' + (lk.drivers || []).map(function (d) {
			return '<option value="' + d.recid + '">' + V.esc(d.full_name + (d.contact_no ? ' · ' + d.contact_no : '')) + '</option>';
		}).join('');
		// an empty Library: say so and link to it instead of an empty list
		var missing = [];
		if (veh && !(lk.vehicles || []).some(function (v) { return v.status === 'available'; })) { missing.push(['myvehicles', (lk.vehicles || []).length ? 'No vehicle is available (all under maintenance).' : 'No vehicles in the library yet.', 'Vehicles']); }
		if (veh && !(lk.drivers || []).length) { missing.push(['mydrivers', 'No active drivers in the library yet.', 'Drivers']); }
		document.getElementById('schLibHint').innerHTML = missing.map(function (m) {
			return '<div class="vrp-warn"><i class="ti ti-info-circle me-1"></i>' + V.esc(m[1]) + ' '
				+ (perms[m[0].slice(2)] ? '<a href="' + V.url + 'vrp/' + m[0] + '?meaction=MAIN" target="_blank" rel="noopener">Add them in Library › ' + m[2] + '</a>, then reload this page.'
					: 'Ask whoever keeps the VRP Library (' + m[2] + ') to add them.') + '</div>';
		}).join('');
		document.getElementById('sch_vehicle').value = +r.vehicle_id ? r.vehicle_id : '';
		document.getElementById('sch_driver').value = +r.driver_id ? r.driver_id : '';
		document.getElementById('sch_assigned').value = r.assigned_to || '';
		// default window: the trip asked for, or the day the job is needed (8 AM - 5 PM)
		var day = r.preferred_date ? String(r.preferred_date).slice(0, 10) : '';
		document.getElementById('sch_start').value = r.schedule_start ? V.toInput(r.schedule_start) : (veh ? V.toInput(r.trip_from) : (day ? day + 'T08:00' : ''));
		document.getElementById('sch_end').value = r.schedule_end ? V.toInput(r.schedule_end) : (veh ? V.toInput(r.trip_to) : (day ? day + 'T17:00' : ''));
		document.getElementById('sch_notes').value = r.schedule_notes || '';
		avType = 'all';
		checkSchedule();
		if (veh) { availability(); routeFill(r); }
	}

	//REQUESTS - AVAILABILITY (Schedule panel, vehicle requests): every vehicle and driver as a
	// tile with what it is doing during the window set above, free ones first. Busy and
	// unusable ones can't be picked (the server refuses them anyway); a click picks a tile.
	let avType = 'all';
	const AV_ORDER = { free: 0, tight: 1, busy: 2, off: 3 };
	const AV_NEXT_HOURS = 24;   // "Next: ..." on a free tile when its next booking starts within this

	function windowOf() {
		var s = (document.getElementById('sch_start').value || '').replace('T', ' ') + ':00';
		var e = (document.getElementById('sch_end').value || '').replace('T', ' ') + ':00';
		return s.length > 5 && e.length > 5 && e > s ? { start: s, end: e } : null;
	}

	function vehIcon(type) {
		var t = String(type || '').toLowerCase();
		return t === 'van' || t === 'bus' ? 'ti-bus' : (t === 'pickup' || t === 'truck' ? 'ti-truck' : 'ti-car');
	}

	function initials(name) {
		var p = String(name || '').replace(/\b(jr|sr|ii|iii)\.?$/i, '').split(/\s+/).filter(function (w) { return /^[A-Za-z]/.test(w) && !/\.$/.test(w); });
		return ((p[0] || '?')[0] + (p.length > 1 ? p[p.length - 1][0] : '')).toUpperCase();
	}

	// what a vehicle (kind 'v') or driver ('d') is doing in the window: {state, text, next}
	function availOf(kind, x, win, r) {
		var mine = function (b) {
			if (String(b.recid) === String(r.recid)) { return false; }
			return kind === 'v' ? String(b.request_type === 'job' ? b.job_vehicle_id : b.vehicle_id) === String(x.recid)
				: b.request_type === 'vehicle' && String(b.driver_id) === String(x.recid);
		};
		if (kind === 'v' && x.status !== 'available') { return { state: 'off', text: x.status === 'maintenance' ? 'Under maintenance' : 'Not in service' }; }
		if (kind === 'd' && x.license_expiry && win && String(x.license_expiry).slice(0, 10) < win.end.slice(0, 10)) {
			return { state: 'off', text: 'License expired ' + V.fmtDate(x.license_expiry) };
		}
		if (!win) { return { state: 'free', text: 'Set the schedule to check' , unknown: true }; }
		var own = bookings.filter(mine);
		var clash = own.filter(function (b) { return b.schedule_start < win.end && b.schedule_end > win.start; })[0];
		if (clash) {
			var what = kind === 'v' && clash.request_type === 'job' ? 'In for job order ' : (kind === 'v' ? 'Booked for ' : 'Driving for ');
			return { state: 'busy', text: what + clash.request_no, sub: V.fmtRange(clash.schedule_start, clash.schedule_end) };
		}
		// the next booking soon after this window: worth knowing when picking
		var limit = new Date(V.parse(win.end).getTime() + AV_NEXT_HOURS * 3600000);
		var next = own.filter(function (b) { return b.schedule_start >= win.end && V.parse(b.schedule_start) <= limit; })[0];
		var out = { state: 'free', text: 'Available', sub: next ? 'Next: ' + next.request_no + ', ' + V.fmtDT(next.schedule_start) : '' };
		if (kind === 'v' && +x.seats > 0 && +r.passenger_count > +x.seats) {
			out = { state: 'tight', text: x.seats + ' seats for ' + r.passenger_count + ' passengers', sub: out.sub };
		} else if (kind === 'd' && x.license_expiry && (V.parse(x.license_expiry) - V.parse(win.end)) < 60 * 86400000) {
			out = { state: 'tight', text: 'Available', sub: 'License expires ' + V.fmtDate(x.license_expiry) };
		}
		return out;
	}

	function availability() {
		var r = V.record;
		if (!r || r.request_type !== 'vehicle' || !r.can_schedule) { return; }
		var win = windowOf();
		var pref = r.vehicle_type_pref && r.vehicle_type_pref !== 'Any' ? r.vehicle_type_pref : '';
		var vSel = document.getElementById('sch_vehicle').value, dSel = document.getElementById('sch_driver').value;
		var sortBy = function (a, b) { return AV_ORDER[a.av.state] - AV_ORDER[b.av.state] || (b.pref - a.pref) || a.label.localeCompare(b.label); };
		var veh = (lk.vehicles || []).map(function (v) { return { x: v, av: availOf('v', v, win, r), pref: v.vehicle_type === pref ? 1 : 0, label: v.plate_no }; }).sort(sortBy);
		var drv = (lk.drivers || []).map(function (d) { return { x: d, av: availOf('d', d, win, r), pref: 0, label: d.full_name }; }).sort(sortBy);
		var freeV = veh.filter(function (t) { return t.av.state === 'free' || t.av.state === 'tight'; }).length;
		var freeD = drv.filter(function (t) { return t.av.state === 'free' || t.av.state === 'tight'; }).length;

		document.getElementById('avSummary').innerHTML = win
			? '<i class="ti ti-calendar-time"></i><span>For <b>' + V.esc(V.fmtRange(win.start, win.end)) + '</b>:</span>'
				+ '<span class="vrp-avail-count"><i class="ti ti-car"></i><b>' + freeV + '</b> of ' + veh.length + ' vehicles free</span>'
				+ '<span class="vrp-avail-count"><i class="ti ti-steering-wheel"></i><b>' + freeD + '</b> of ' + drv.length + ' drivers free</span>'
			: '<i class="ti ti-info-circle"></i><span>Set when the trip starts and ends to see which vehicles and drivers are free.</span>';

		// vehicle type filter: the types in the library, the requested one marked
		var types = [];
		veh.forEach(function (t) { var k = t.x.vehicle_type || 'Other'; if (types.indexOf(k) < 0) { types.push(k); } });
		types.sort(function (a, b) { return (b === pref) - (a === pref) || a.localeCompare(b); });
		if (avType !== 'all' && types.indexOf(avType) < 0) { avType = 'all'; }
		var freeOf = function (k) { return veh.filter(function (t) { return (k === 'all' || (t.x.vehicle_type || 'Other') === k) && (t.av.state === 'free' || t.av.state === 'tight'); }).length; };
		document.getElementById('avTypes').innerHTML = ['all'].concat(types).map(function (k) {
			return '<button type="button" class="' + (avType === k ? 'is-on' : '') + '" data-av-type="' + V.esc(k) + '" aria-pressed="' + (avType === k) + '">'
				+ (k === 'all' ? 'All' : V.esc(k)) + (k === pref ? ' <small>(requested)</small>' : '') + ' <span>' + freeOf(k) + '</span></button>';
		}).join('');

		var tile = function (kind, t, picked) {
			var x = t.x, av = t.av, can = av.state === 'free' || av.state === 'tight' || picked;
			var icon = kind === 'v' ? '<span class="vrp-pick-icon"><i class="ti ' + vehIcon(x.vehicle_type) + '"></i></span>' : '<span class="vrp-pick-icon is-person">' + V.esc(initials(x.full_name)) + '</span>';
			var title = kind === 'v' ? x.plate_no : x.full_name;
			var line = kind === 'v' ? x.vehicle_name : (x.contact_no || '');
			var meta = kind === 'v' ? [x.vehicle_type || '', +x.seats ? x.seats + ' seats' : ''].filter(Boolean).join(' · ') : '';
			return '<button type="button" role="radio" class="vrp-pick is-' + av.state + (picked ? ' is-picked' : '') + (av.unknown ? ' is-unknown' : '') + '"'
				+ ' data-av-kind="' + kind + '" data-av-id="' + x.recid + '" aria-checked="' + (picked ? 'true' : 'false') + '"' + (can ? '' : ' disabled') + '>'
				+ icon + '<span class="vrp-pick-body"><b>' + V.esc(title) + (t.pref ? ' <em>Requested type</em>' : '') + '</b>'
				+ '<small>' + V.esc(line) + (meta ? ' · ' + V.esc(meta) : '') + '</small>'
				+ '<span class="vrp-pick-state"><i></i>' + V.esc(av.text) + '</span>'
				+ (av.sub ? '<small class="vrp-pick-sub">' + V.esc(av.sub) + '</small>' : '') + '</span>'
				+ (picked ? '<span class="vrp-pick-check"><i class="ti ti-check"></i></span>' : '') + '</button>';
		};
		var shownV = veh.filter(function (t) { return avType === 'all' || (t.x.vehicle_type || 'Other') === avType || String(t.x.recid) === vSel; });
		document.getElementById('avVehicles').innerHTML = shownV.length ? shownV.map(function (t) { return tile('v', t, String(t.x.recid) === vSel); }).join('')
			: '<div class="vrp-pick-none">No vehicles of this type.</div>';
		document.getElementById('avDrivers').innerHTML = drv.length ? drv.map(function (t) { return tile('d', t, String(t.x.recid) === dSel); }).join('')
			: '<div class="vrp-pick-none">No active drivers.</div>';
	}

	//REQUESTS - ROUTE PICKER (Schedule panel, vehicle requests): the office, the places picked
	// (search or click the map; drag a pin to adjust; names can be edited), back to the office.
	// The road route is previewed from OSRM through the server and fetched again on save.
	const T = window.VrpTrack;
	const OFFICE = window.__vrp_office || { name: 'Office', lat: 14.49, lng: 121.05 };
	let rtGuess = false, rtPoints = [], rtMap = null, rtLayer = null, rtPins = null, rtPreview = null, rtTimer = null, rtSeq = 0;

	function straightKm(a, b) {
		var R = 6371, r = Math.PI / 180, dLat = (b.lat - a.lat) * r, dLng = (b.lng - a.lng) * r;
		var x = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(a.lat * r) * Math.cos(b.lat * r) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
		return 2 * R * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x));
	}

	function rtEnsureMap() {
		if (rtMap || !T || !window.L) { return; }
		rtMap = T.map('rtMap', OFFICE);
		rtPins = L.layerGroup().addTo(rtMap);
		// a click on the map adds a place there
		rtMap.on('click', function (e) {
			if (rtPoints.length >= 5) { toastr.warning('Up to 5 places on one trip.', 'Route', { closeButton: true }); return; }
			rtPoints.push({ name: 'Pinned place ' + (rtPoints.length + 1), lat: +e.latlng.lat.toFixed(6), lng: +e.latlng.lng.toFixed(6) });
			rtChanged();
		});
	}

	// "Landbank, Gen. Paulino Santos Ave, Taguig" -> ['Landbank', 'Gen. Paulino Santos Ave, Taguig']
	function rtSplit(name) {
		var bits = String(name || '').split(',');
		return [bits.shift().trim() || 'Pinned place', bits.map(function (b) { return b.trim(); }).filter(Boolean).slice(0, 3).join(', ')];
	}

	function rtMins(m) { m = Math.round(+m || 0); return m < 60 ? m + ' min' : Math.floor(m / 60) + ' h' + (m % 60 ? ' ' + (m % 60) + ' min' : ''); }

	// the stops as a vertical route: office, places (name editable, move up, remove), office again,
	// with each leg's road distance and time between them once the route is known
	function rtList() {
		var back = document.getElementById('rtReturn').checked;
		var legs = rtPreview && rtPreview.geometry && rtPreview.legs ? rtPreview.legs : [];
		var leg = function (i) { var l = legs[i]; return l ? '<li class="vrp-route-leg"><i class="ti ti-arrow-down"></i>' + Number(l.km).toFixed(1) + ' km · ' + rtMins(l.min) + '</li>' : ''; };
		var office = function (label) {
			return '<li class="vrp-route-stop is-office"><span class="n"><i class="ti ti-building"></i></span><div class="t"><b>' + V.esc(T.short(OFFICE.name)) + '</b><small>' + label + '</small></div></li>';
		};
		var html = office('Start');
		rtPoints.forEach(function (p, i) {
			var last = i === rtPoints.length - 1, s = rtSplit(p.name);
			html += leg(i) + '<li class="vrp-route-stop' + (last ? ' is-dest' : '') + '"><span class="n">' + (last ? '<i class="ti ti-flag"></i>' : i + 1) + '</span>'
				+ '<div class="t"><input type="text" value="' + V.esc(s[0]) + '" data-rt-name="' + i + '" title="Click to rename" aria-label="Name of place ' + (i + 1) + '">'
				+ '<small>' + (last ? 'Destination' : 'Stop ' + (i + 1)) + (s[1] ? ' · ' + V.esc(s[1]) : '') + '</small></div>'
				+ '<span class="a"><button type="button" data-rt-up="' + i + '" title="Move up"' + (i === 0 ? ' disabled' : '') + '><i class="ti ti-arrow-up"></i></button>'
				+ '<button type="button" class="is-del" data-rt-del="' + i + '" title="Remove"><i class="ti ti-trash"></i></button></span></li>';
		});
		if (!rtPoints.length) {
			html += '<li class="vrp-route-empty"><i class="ti ti-map-pin"></i>No destination yet. Search it above, or click it on the map.</li>';
		} else if (back) {
			html += leg(rtPoints.length) + office('Back to the office');
		}
		document.getElementById('rtList').innerHTML = html;
	}

	// pins (draggable) and the previewed route
	function rtDraw() {
		if (!rtMap) { return; }
		rtPins.clearLayers();
		if (rtLayer) { rtMap.removeLayer(rtLayer); rtLayer = null; }
		var back = document.getElementById('rtReturn').checked;
		if (rtPreview && rtPoints.length) {
			var p = T.plan({ route_points: rtPoints, route_return: back ? 1 : 0, route_geometry: rtPreview.geometry || '', route_legs: rtPreview.legs || [], route_km: rtPreview.km || 0, route_minutes: rtPreview.minutes || 0,
				schedule_start: (document.getElementById('sch_start').value || '').replace('T', ' ') + ':00', schedule_end: (document.getElementById('sch_end').value || '').replace('T', ' ') + ':00' }, OFFICE);
			if (p) { rtLayer = T.draw(rtMap, p, null, '#0f766e', { truck: false, places: false }); }
		}
		L.marker([OFFICE.lat, OFFICE.lng], { icon: L.divIcon({ className: 'vrp-place vrp-place-office', iconSize: [26, 26], iconAnchor: [13, 13], html: '<span style="border-color:#0f766e;color:#0f766e"><i class="ti ti-building"></i></span>' }) }).addTo(rtPins);
		rtPoints.forEach(function (pt, i) {
			var last = i === rtPoints.length - 1;
			var mk = L.marker([pt.lat, pt.lng], { draggable: true, icon: L.divIcon({ className: 'vrp-place vrp-place-' + (last ? 'dest' : 'stop'), iconSize: [26, 26], iconAnchor: [13, 13], html: '<span style="border-color:#0f766e;color:#0f766e">' + (last ? '<i class="ti ti-flag"></i>' : i + 1) + '</span>' }) })
				.bindTooltip(V.esc(T.short(pt.name)) + ' · drag to adjust', { direction: 'top', offset: [0, -10] }).addTo(rtPins);
			mk.on('dragend', function () { var ll = mk.getLatLng(); pt.lat = +ll.lat.toFixed(6); pt.lng = +ll.lng.toFixed(6); rtChanged(); });
		});
	}

	function rtFit() {
		if (!rtMap) { return; }
		var pts = [[OFFICE.lat, OFFICE.lng]].concat(rtPoints.map(function (p) { return [p.lat, p.lng]; }));
		if (rtLayer && rtPreview && rtPreview.geometry) { pts = pts.concat(T.decode(rtPreview.geometry)); }
		if (pts.length > 1) { rtMap.fitBounds(L.latLngBounds(pts), { padding: [30, 30], maxZoom: 14 }); } else { rtMap.setView([OFFICE.lat, OFFICE.lng], 11); }
	}

	// summary + warnings (the window shorter than the driving time)
	function rtSummary() {
		var sum = document.getElementById('rtSummary'), warn = document.getElementById('rtWarn');
		warn.innerHTML = '';
		var stat = function (icon, text) { return '<span><i class="ti ' + icon + '"></i>' + text + '</span>'; };
		if (!rtPoints.length) { sum.innerHTML = ''; return; }
		// the destination guessed from the requester's text, until the scheduler changes the places
		if (rtGuess) { warn.insertAdjacentHTML('beforeend', '<div class="vrp-warn"><i class="ti ti-info-circle me-1"></i>The destination was found from what the requester typed. Check the pin: drag it, or remove it and search again if it is not right.</div>'); }
		// a place very far from the office is most likely the wrong one of the same name
		var far = rtPoints.filter(function (p) { return straightKm(OFFICE, p) > 350; });
		if (far.length) {
			warn.insertAdjacentHTML('beforeend', '<div class="vrp-warn is-bad"><i class="ti ti-alert-triangle me-1"></i>' + far.map(function (p) { return V.esc(T.short(p.name)); }).join(', ')
				+ ' is more than 350 km from the office. Check the pin: a place of the same name elsewhere may have been picked.</div>');
		}
		if (!rtPreview) { sum.innerHTML = '<span class="is-busy"><span class="spinner-border spinner-border-sm"></span>Working out the road route...</span>'; return; }
		if (!rtPreview.geometry) {
			sum.innerHTML = stat('ti-alert-triangle', 'Road route not available');
			warn.insertAdjacentHTML('beforeend', '<div class="vrp-warn"><i class="ti ti-alert-triangle me-1"></i>The route service could not be reached. The trip can still be saved: its map will draw straight lines between the places.</div>');
			return;
		}
		var m = +rtPreview.minutes, back = document.getElementById('rtReturn').checked;
		sum.innerHTML = stat('ti-road', Number(rtPreview.km).toFixed(1) + ' km') + stat('ti-clock-hour-4', 'about ' + rtMins(m) + ' driving')
			+ stat('ti-map-pin', rtPoints.length + (rtPoints.length === 1 ? ' place' : ' places') + (back ? ' · round trip' : ' · one way'));
		var S = T.ms((document.getElementById('sch_start').value || '').replace('T', ' ') + ':00'), E = T.ms((document.getElementById('sch_end').value || '').replace('T', ' ') + ':00');
		if (S && E && E > S && (E - S) / 60000 < m) {
			warn.insertAdjacentHTML('beforeend', '<div class="vrp-warn"><i class="ti ti-alert-triangle me-1"></i>The schedule (' + Math.round((E - S) / 60000) + ' min) is shorter than the driving time (' + m + ' min). Give the trip more time, or the tracking will run faster than the road allows.</div>');
		}
	}

	// ask the server for the road route (debounced; only the latest answer counts)
	function rtChanged(keepGuess) {
		if (keepGuess !== true) { rtGuess = false; }
		rtList();
		rtPreview = null;
		rtDraw();
		rtSummary();
		clearTimeout(rtTimer);
		if (!rtPoints.length) { return; }
		var seq = ++rtSeq;
		rtTimer = setTimeout(function () {
			window.jQuery.ajax({
				type: 'POST', url: V.url + 'vrp/myrequest', dataType: 'json', global: false,
				data: { meaction: 'ROUTE-PREVIEW', route_points: JSON.stringify(rtPoints), route_return: document.getElementById('rtReturn').checked ? 1 : 0 }
			}).done(function (d) {
				if (seq !== rtSeq) { return; }
				rtPreview = d.route || { geometry: '' };
				rtList(); rtDraw(); rtSummary(); rtFit();
			}).fail(function () { if (seq === rtSeq) { rtPreview = { geometry: '' }; rtDraw(); rtSummary(); } });
		}, 500);
	}

	function routeFill(r) {
		rtEnsureMap();
		rtPreview = null;
		rtGuess = false;
		var saved = [];
		try { saved = JSON.parse(r.route_points || '[]') || []; } catch (e) { saved = []; }
		rtPoints = saved.map(function (p) { return { name: p.name, lat: +p.lat, lng: +p.lng }; });
		document.getElementById('rtReturn').checked = String(r.route_return) !== '0';
		document.getElementById('rtSearch').value = '';
		document.getElementById('rtResults').classList.add('d-none');
		if (rtPoints.length) {
			if (r.route_geometry) { rtPreview = { geometry: r.route_geometry, legs: JSON.parse(r.route_legs || '[]'), km: r.route_km, minutes: r.route_minutes }; }
			rtList(); rtDraw(); rtSummary();
			if (!rtPreview) { rtChanged(); }
		} else {
			rtList(); rtDraw(); rtSummary();
			// a first guess from the destination the requester typed: the scheduler checks the pin
			if (r.destination) {
				// a place used before with that name first, else the map result nearest the office
				window.jQuery.getJSON(V.url + 'vrp/myrequest', { meaction: 'GEO-SUGGEST', q: String(r.destination).slice(0, 120) }).done(function (d) {
					var first = d && ((d.recent || [])[0] || (d.places || [])[0]);
					if (!first || rtPoints.length || !V.record || V.record.recid !== r.recid) { return; }
					rtPoints.push({ name: first.name, lat: first.lat, lng: first.lng });
					rtGuess = true;
					rtChanged(true);
				});
			}
		}
	}

	this.__route = function () {
		var $ = window.jQuery, timer = null, seq = 0, items = [], active = -1, cache = {};
		var input = document.getElementById('rtSearch'), box = document.getElementById('rtResults');
		// an icon per kind of place (Photon's osm_value)
		var KIND = { recent: 'ti-history', ask: 'ti-user', bank: 'ti-building-bank', atm: 'ti-building-bank', hospital: 'ti-building-hospital', clinic: 'ti-building-hospital',
			school: 'ti-school', university: 'ti-school', college: 'ti-school', townhall: 'ti-building', government: 'ti-building', public_building: 'ti-building',
			mall: 'ti-building-store', supermarket: 'ti-building-store', marketplace: 'ti-building-store', place_of_worship: 'ti-building-church', fuel: 'ti-gas-station',
			retail: 'ti-building-store', bus_stop: 'ti-bus', bus_station: 'ti-bus', restaurant: 'ti-tools-kitchen-2', fast_food: 'ti-tools-kitchen-2', cafe: 'ti-tools-kitchen-2', city: 'ti-map-2', town: 'ti-map-2', village: 'ti-map-2',
			suburb: 'ti-map-2', municipality: 'ti-map-2', province: 'ti-map-2', residential: 'ti-road', primary: 'ti-road', secondary: 'ti-road', tertiary: 'ti-road', trunk: 'ti-road' };

		// the typed words in bold
		function mark(text, q) {
			var safe = V.esc(text);
			var words = q.split(/\s+/).filter(function (w) { return w.length > 1; }).map(function (w) { return V.esc(w).replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); });
			return words.length ? safe.replace(new RegExp('(' + words.join('|') + ')', 'gi'), '<mark>$1</mark>') : safe;
		}

		function show(open) {
			box.classList.toggle('d-none', !open);
			input.setAttribute('aria-expanded', open ? 'true' : 'false');
		}

		function setActive(i) {
			active = i;
			box.querySelectorAll('[data-rt-pick]').forEach(function (b) { var on = +b.getAttribute('data-rt-pick') === i; b.classList.toggle('is-active', on); b.setAttribute('aria-selected', on); if (on) { b.scrollIntoView({ block: 'nearest' }); } });
		}

		// groups: the requester's destination (to search it), places used before, map results
		function render(q, data, loading) {
			items = [];
			var group = function (title, list) {
				if (!list.length) { return ''; }
				return '<div class="vrp-rs-group">' + title + '</div>' + list.map(function (p) {
					items.push(p);
					var i = items.length - 1;
					return '<button type="button" role="option" data-rt-pick="' + i + '"><span class="ic"><i class="ti ' + (KIND[p.kind] || 'ti-map-pin') + '"></i></span>'
						+ '<span class="tx"><b>' + mark(p.title, q) + '</b>' + (p.sub ? '<small>' + mark(p.sub, q) + '</small>' : '') + '</span>'
						+ (p.kind === 'recent' && p.uses ? '<span class="uses">' + p.uses + 'x</span>' : '') + '</button>';
				}).join('');
			};
			var r = V.record, ask = [];
			if (!q && r && r.destination) { ask.push({ title: r.destination, sub: 'What the requester typed: search it', kind: 'ask', ask: true }); }
			var html = group('Requested destination', ask) + group(q ? 'Used on earlier trips' : 'Places used on earlier trips', data.recent || []) + group('On the map', data.places || []);
			if (loading) { html += '<div class="muted"><span class="spinner-border spinner-border-sm me-2"></span>Searching the map...</div>'; }
			else if (q.length >= 3 && !(data.places || []).length && !(data.recent || []).length) { html += '<div class="muted"><i class="ti ti-map-search me-1"></i>No place found. Try fewer words or another name, or click the place on the map.</div>'; }
			else if (q && q.length < 3 && !(data.recent || []).length) { html += '<div class="muted">Keep typing...</div>'; }
			box.innerHTML = html;
			show(!!html);
			setActive(items.length ? 0 : -1);
		}

		function lookup(q) {
			clearTimeout(timer);
			var my = ++seq;
			if (cache[q]) { render(q, cache[q], false); return; }
			render(q, { recent: [], places: [] }, q.length >= 3);
			// a short pause in typing, then one request (the server caches each text for 7 days)
			timer = setTimeout(function () {
				$.getJSON(V.url + 'vrp/myrequest', { meaction: 'GEO-SUGGEST', q: q }).done(function (d) {
					cache[q] = d || {};
					if (my === seq) { render(q, cache[q], false); }
				}).fail(function () {
					if (my !== seq) { return; }
					box.innerHTML = '<div class="muted"><i class="ti ti-wifi-off me-1"></i>The place search is not available right now. Click the place on the map instead.</div>';
					show(true);
				});
			}, q ? 250 : 0);
		}

		function pick(i) {
			var p = items[i];
			if (!p) { return; }
			if (p.ask) { input.value = p.title; lookup(p.title.trim()); return; }
			if (rtPoints.length >= 5) { toastr.warning('Up to 5 places on one trip.', 'Route', { closeButton: true }); return; }
			rtPoints.push({ name: p.name, lat: +p.lat, lng: +p.lng });
			input.value = '';
			show(false);
			rtChanged();
		}

		input.addEventListener('input', function () { lookup(this.value.trim()); });
		input.addEventListener('focus', function () { lookup(this.value.trim()); });
		input.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				if (box.classList.contains('d-none')) { lookup(this.value.trim()); return; }
				e.preventDefault();
				if (items.length) { setActive((active + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length); }
			} else if (e.key === 'Enter') {
				e.preventDefault();
				if (active >= 0) { pick(active); }
			} else if (e.key === 'Escape' && !box.classList.contains('d-none')) {
				e.preventDefault(); e.stopPropagation();   // close the list, not the window
				show(false);
			}
		});
		box.addEventListener('mousedown', function (e) { e.preventDefault(); });   // keep the focus in the box
		box.addEventListener('click', function (e) { var b = e.target.closest('[data-rt-pick]'); if (b) { pick(+b.getAttribute('data-rt-pick')); } });
		input.addEventListener('blur', function () { setTimeout(function () { show(false); }, 120); });
		document.getElementById('rtFitBtn').addEventListener('click', rtFit);
		$('#rtList').on('change', '[data-rt-name]', function () {
			var p = rtPoints[+$(this).data('rt-name')];
			if (!p) { return; }
			var s = rtSplit(p.name), t = this.value.trim().replace(/,/g, ' ');
			p.name = (t || s[0]) + (s[1] ? ', ' + s[1] : '');
			rtList(); rtDraw();
		});
		$('#rtList').on('click', '[data-rt-del]', function () { rtPoints.splice(+$(this).data('rt-del'), 1); rtChanged(); });
		$('#rtList').on('click', '[data-rt-up]', function () { var i = +$(this).data('rt-up'); if (i > 0) { var x = rtPoints[i]; rtPoints[i] = rtPoints[i - 1]; rtPoints[i - 1] = x; rtChanged(); } });
		$('#rtReturn').on('change', function () { rtChanged(true); });
		$('#sch_start, #sch_end').on('change', rtSummary);
	};

	//REQUESTS - TRIP LOG (vehicle trips): every checkpoint of the route in order, the recorded
	// ones with their time and who recorded them, the next one with the form to record it
	// (time, default now; optional note), the latest one with Undo (MyTripLogModel)
	function tripLogFill(r) {
		var box = document.getElementById('tripLog');
		var list = r.trip_log || [], logs = r.trip_logs || [];
		var show = list.length && (r.can_log || logs.length);
		box.classList.toggle('d-none', !show);
		if (!show) { return; }
		var next = logs.length, lastDone = logs.length - 1;
		var verb = function (c) { return c.event === 'depart' ? 'Departure from ' + c.place : 'Arrival at ' + c.place; };
		document.getElementById('tlList').innerHTML = list.map(function (c, i) {
			var icon = '<span class="tl-ic"><i class="ti ' + (c.event === 'depart' ? 'ti-arrow-up-right' : 'ti-map-pin') + '"></i></span>';
			if (c.log) {
				return '<li class="is-done">' + icon + '<div class="tl-main"><div class="tl-row"><b>' + V.esc(c.event === 'depart' ? 'Left ' + c.place : 'Arrived at ' + c.place) + '</b>'
					+ '<span class="tl-time">' + V.esc(V.fmtDT(c.log.event_at)) + '</span></div>'
					+ '<small>Recorded by ' + V.esc(c.log.added_by_name || c.log.added_by) + (c.log.remarks ? ' · ' + V.esc(c.log.remarks) : '') + '</small>'
					+ (r.can_log && i === lastDone ? '<button type="button" class="tl-undo" data-tl-undo><i class="ti ti-arrow-back-up me-1"></i>Undo</button>' : '') + '</div></li>';
			}
			if (i === next && r.can_log) {
				var hint = i === 0 ? 'Scheduled to leave ' + V.fmtDT(r.schedule_start) : 'When the driver reports it';
				return '<li class="is-next">' + icon + '<div class="tl-main"><div class="tl-row"><b>' + V.esc(verb(c)) + '</b><span class="tl-time">' + V.esc(hint) + '</span></div>'
					+ '<div class="tl-form"><div class="tl-when"><input type="datetime-local" class="form-control form-control-sm" id="tl_time" aria-label="Time of the ' + (c.event === 'depart' ? 'departure' : 'arrival') + '">'
					+ '<button type="button" class="btn btn-sm btn-fods-ghost" data-tl-now title="Set to the time now">Now</button></div>'
					+ '<input type="text" class="form-control form-control-sm" id="tl_note" maxlength="250" placeholder="Note (optional), e.g. heavy traffic on SLEX" aria-label="Note">'
					+ '<button type="button" class="btn btn-sm btn-fods" data-tl-save="' + i + '"><i class="ti ' + (c.event === 'depart' ? 'ti-arrow-up-right' : 'ti-map-pin') + ' me-1"></i>Record ' + (c.event === 'depart' ? 'departure' : 'arrival') + '</button></div></div></li>';
			}
			return '<li class="is-todo">' + icon + '<div class="tl-main"><div class="tl-row"><span>' + V.esc(verb(c)) + '</span><span class="tl-time">Not recorded</span></div></div></li>';
		}).join('');
		var t = document.getElementById('tl_time');
		if (t) { t.value = V.toInput(V.now()); }
	}

	function tripLogPost(data, btn, after) {
		var r = V.record;
		if (!r) { return; }
		btn.disabled = true;
		window.jQuery.ajax({ type: 'POST', url: V.url + 'vrp/myrequest', dataType: 'json', data: Object.assign({ recid: r.recid }, data) })
			.done(function (d) {
				if (after) { after(); }
				toastr.success(d.message || 'Recorded.', 'Trip log', { timeOut: 2000 });
				__mysys_vrp_request_ent.__open(r.recid);
			})
			.fail(function (x) {
				if (after) { after(); }
				btn.disabled = false;
				toastr.error((x.responseJSON && x.responseJSON.error) || 'Not saved. Try again.', 'Trip log', { closeButton: true, timeOut: 3500 });
				if (x.status === 409) { __mysys_vrp_request_ent.__open(r.recid); }
			});
	}

	//REQUESTS - TRACKING CARD (a scheduled vehicle trip with a route): the estimated position now
	let trackMap = null, trackLayer = null, trackTimer = null;

	function trackDraw(fit) {
		var r = V.record;
		if (!r || !trackMap) { return; }
		var p = T.plan(r, OFFICE);
		if (!p) { return; }
		var done = +r.is_completed === 1 || +r.is_cancelled === 1;
		var est = done ? null : T.estimate(p, Date.now());
		if (trackLayer) { trackMap.removeLayer(trackLayer); }
		trackLayer = T.draw(trackMap, p, est, '#2563eb', { label: r.plate_no || 'Vehicle', tag: false });
		document.getElementById('trackState').textContent = done ? (+r.is_completed === 1 ? 'Trip completed' : 'Trip cancelled') : est.label;
		document.getElementById('trackSub').textContent = done ? '' : (est.sub || '') + (est.state === 'back' || est.state === 'waiting' ? '' : ' · ' + Number(est.leftKm).toFixed(1) + ' km left');
		document.getElementById('trackRoute').textContent = (p.road ? Number(p.km).toFixed(1) + ' km · about ' + Math.floor(p.minutes / 60) + ' h ' + (p.minutes % 60) + ' min driving' : 'Straight lines (no road route)') + (p.back ? ' · round trip' : '');
		if (fit) { trackMap.fitBounds(T.bounds(p), { padding: [25, 25], maxZoom: 14 }); }
	}

	function trackFill(r) {
		var box = document.getElementById('trackBox');
		var show = !!(T && window.L && r.request_type === 'vehicle' && +r.is_scheduled === 1 && r.route_points && r.route_points !== '[]');
		box.classList.toggle('d-none', !show);
		clearInterval(trackTimer);
		if (!show) { return; }
		if (!trackMap) { trackMap = T.map('trackMap', OFFICE); }
		trackDraw(true);
		trackTimer = setInterval(function () { if (!document.hidden) { trackDraw(false); } }, 30000);
	}

	this.__refit = function () {
		if (rtMap && !document.getElementById('schPanel').classList.contains('d-none')) { rtFit(); }
		if (trackMap && !document.getElementById('trackBox').classList.contains('d-none')) { trackDraw(true); }
	};
	this.__stopTrack = function () { clearInterval(trackTimer); };
	this.__maps = function () { return [rtMap, trackMap]; };

	//REQUESTS - CLOSE PANEL (from the filled-in trip ticket / job order; 50003)
	// km travelled, and the fuel used it gives: km / the vehicle's km per liter (the server
	// works it out the same way on save; it is never typed in)
	function kmHint() {
		var r = V.record || {};
		var a = +document.getElementById('cl_odometer_start').value, b = +document.getElementById('cl_odometer_end').value;
		var el = document.getElementById('clKm'), fuel = document.getElementById('cl_fuel_liters'), hint = document.getElementById('clFuelHint');
		var kmpl = +r.km_per_liter || 0, km = a && b && b >= a ? b - a : 0;
		el.textContent = !a || !b ? '' : (b < a ? 'Odometer in is lower than odometer out.' : km.toLocaleString() + ' km travelled');
		el.classList.toggle('text-danger', !!(a && b && b < a));
		fuel.value = kmpl && km ? (Math.round(km / kmpl * 100) / 100).toLocaleString() : '0';
		hint.innerHTML = kmpl
			? '<i class="ti ti-gas-station me-1"></i>Fuel used is estimated: ' + (km ? km.toLocaleString() + ' km' : 'km travelled') + ' ÷ ' + kmpl + ' km per liter (' + V.esc(r.plate_no || 'the vehicle') + ').'
			: '<i class="ti ti-alert-triangle me-1"></i>' + V.esc(r.plate_no || 'This vehicle') + ' has no fuel efficiency set, so fuel used stays 0. Set its km per liter in Library › Vehicles.';
		hint.classList.toggle('text-warning', !kmpl);
	}

	// the receipt is required once a fuel cost is typed in
	function receiptRule() {
		var need = +document.getElementById('cl_fuel_cost').value > 0;
		var label = document.getElementById('clReceiptLabel');
		label.classList.toggle('req', need);
		label.textContent = need ? 'Fuel receipt' : 'Fuel receipt (needed with a fuel cost)';
	}

	function fillClose(r) {
		var veh = r.request_type === 'vehicle';
		var panel = document.getElementById('closePanel');
		panel.querySelectorAll('[data-for]').forEach(function (el) { el.classList.toggle('d-none', el.getAttribute('data-for') !== r.request_type); });
		document.getElementById('closeTitle').textContent = veh ? 'Close the trip (from the trip ticket)' : 'Close the job order';
		document.getElementById('clStartLabel').textContent = veh ? 'Time out' : 'Started';
		document.getElementById('clEndLabel').textContent = veh ? 'Time in' : 'Finished';
		document.getElementById('closeBtn').innerHTML = '<i class="ti ti-circle-check me-1"></i>' + (veh ? 'Close trip' : 'Close job order');
		// the schedule as the starting guess; whatever the ticket says wins
		document.getElementById('cl_actual_start').value = V.toInput(r.actual_start || r.schedule_start);
		var end = V.parse(r.schedule_end), now = new Date();
		// the arrival back recorded in the trip log, else the scheduled end once past, else now
		document.getElementById('cl_actual_end').value = V.toInput(r.actual_end || (end && end < now ? r.schedule_end : V.now()));
		document.getElementById('cl_odometer_start').value = +r.odometer_start || +r.vehicle_odometer || '';
		document.getElementById('cl_odometer_end').value = '';
		['cl_fuel_liters', 'cl_fuel_cost', 'cl_service_cost'].forEach(function (id) { document.getElementById(id).value = 0; });
		document.getElementById('cl_receipts').value = '';
		receiptRule();
		['cl_work_done', 'cl_materials', 'cl_notes'].forEach(function (id) { document.getElementById(id).value = ''; });
		kmHint();
		document.getElementById('closeHint').textContent = veh ? 'The vehicle\'s odometer moves up to the reading in.'
			: (+r.asset_id || +r.job_vehicle_id ? 'This adds a maintenance record to ' + (r.asset_name || r.job_plate_no || 'the asset') + '.' : '');
	}

	//REQUESTS - RECORD WINDOW: the stepper, timeline, and this step's action for whoever may take it
	function panels(show) {
		['cancelPanel', 'feedbackPanel'].forEach(function (id) { document.getElementById(id).classList.toggle('d-none', id !== show); });
		if (show) { document.getElementById(show).scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
	}

	//REQUESTS - RATING: 5 stars with a label, then the reasons for that rating
	// (1-3 stars: what went wrong; 4-5: what went well), per request type
	const FB = window.__vrp_feedback || { labels: {}, tags: {}, other: '' };
	const GROUP_ICONS = { Driver: 'ti-user', Driving: 'ti-steering-wheel', Vehicle: 'ti-car', Schedule: 'ti-clock', Personnel: 'ti-users', Work: 'ti-tool', Other: 'ti-dots' };
	let picked = [];

	// the stars up to n lit; the picked tile outlined (hover previews without picking)
	function paintStars(n) {
		document.querySelectorAll('#rateStars .vrp-star-tile').forEach(function (b) {
			var i = +b.getAttribute('data-rate');
			b.classList.toggle('is-on', i <= n);
			b.classList.toggle('is-picked', i === rating);
		});
		document.getElementById('rateStars').classList.toggle('is-low', n > 0 && n <= 2);
		var label = document.getElementById('rateLabel');
		label.textContent = n ? n + ' of 5 · ' + (FB.labels[n] || '') : 'Tap a star';
		label.className = 'vrp-rate-label' + (n ? (n <= 2 ? ' is-low' : n === 3 ? ' is-mid' : ' is-high') : '');
	}

	// 1-3 stars: the issues experienced; 4-5: what went well; grouped under headings
	function renderTags() {
		var r = V.record, wrap = document.getElementById('rateTagsWrap');
		if (!r || !rating) { wrap.classList.add('d-none'); return; }
		var low = rating <= 3;
		var groups = ((FB.tags[r.request_type === 'job' ? 'job' : 'vehicle'] || {})[low ? 'low' : 'high']) || {};
		var all = [].concat.apply([], Object.keys(groups).map(function (g) { return groups[g]; }));
		picked = picked.filter(function (t) { return all.indexOf(t) !== -1; });
		document.getElementById('rateTagsTitle').textContent = low ? 'Select the issues you experienced' : 'What went well?';
		var box = document.getElementById('rateTags');
		box.classList.toggle('is-low', low);
		box.innerHTML = Object.keys(groups).map(function (g) {
			return '<div class="vrp-fb-group"><i class="ti ' + (GROUP_ICONS[g] || 'ti-point') + '"></i>' + V.esc(g) + '</div><div class="vrp-issues-grid">'
				+ groups[g].map(function (t) {
					var on = picked.indexOf(t) !== -1;
					return '<button type="button" class="vrp-issue' + (on ? ' is-on' : '') + '" role="checkbox" aria-checked="' + on + '" data-tag="' + V.esc(t) + '"><span class="vrp-check"><i class="ti ti-check"></i></span>' + V.esc(t) + '</button>';
				}).join('') + '</div>';
		}).join('');
		wrap.classList.remove('d-none');
		var needs = (rating <= 2 && !picked.length) || picked.indexOf(FB.other) !== -1;
		document.getElementById('feedbackLabel').textContent = 'Your comment' + (needs ? ' (required)' : '');
	}

	function setRating(n) {
		rating = n;
		document.querySelectorAll('#rateStars button').forEach(function (b) { b.setAttribute('aria-checked', +b.getAttribute('data-rate') === n ? 'true' : 'false'); });
		paintStars(n);
		renderTags();
	}

	function footNote(r) {
		var veh = r.request_type === 'vehicle';
		if (r.can_decide) { return 'Check the details, then approve or disapprove.'; }
		if (r.can_schedule) { return r.status === 'approved' ? 'Set the schedule, then save. The trip ticket can be printed after.' : 'Scheduled: print the trip ticket. The schedule can change until it starts.'; }
		if (r.can_close) { return 'Enter what the ' + (veh ? 'trip ticket' : 'job order') + ' says, then close it.'; }
		return {
			pending: 'Waiting for the approver.',
			disapproved: r.is_mine ? 'Returned: correct it and resubmit.' : 'Returned to the requester.',
			approved: 'Approved: it will be scheduled next.',
			scheduled: liveNow(r) ? (veh ? 'On the trip now.' : 'The work is under way.') : 'Scheduled: see the assignment below.',
			in_progress: veh ? 'The trip is under way.' : 'The work is under way.',
			completed: r.can_feedback ? 'Done: tell us how it went.' : 'Done.',
			cancelled: 'Cancelled.'
		}[r.status] || '';
	}

	this.__open = function (recid) {
		V.open('vrp/myrequest', recid, function (r) {
			panels(null);
			document.getElementById('cancelReason').value = '';
			document.getElementById('feedbackText').value = '';
			picked = [];
			setRating(0);
			document.getElementById('recApproveBtn').classList.toggle('d-none', !r.can_decide);
			document.getElementById('recDisapproveBtn').classList.toggle('d-none', !r.can_decide);
			document.getElementById('recEditBtn').classList.toggle('d-none', !r.can_edit);
			document.getElementById('recCancelBtn').classList.toggle('d-none', !r.can_cancel);
			document.getElementById('recRateBtn').classList.toggle('d-none', !r.can_feedback);
			document.getElementById('schPanel').classList.toggle('d-none', !r.can_schedule);
			document.getElementById('closePanel').classList.toggle('d-none', !r.can_close);
			document.getElementById('vrpPrintBtn').innerHTML = '<i class="ti ti-printer me-1"></i>' + (r.request_type === 'vehicle' && +r.is_scheduled === 1 ? 'Print trip ticket' : 'Print');
			if (r.can_schedule) { fillSchedule(r); }
			if (r.can_close) { fillClose(r); }
			trackFill(r);
			tripLogFill(r);
			document.getElementById('vrpFootNote').textContent = footNote(r);
		});
	};

	this.__actions = function () {
		var $ = window.jQuery;
		// requester
		document.getElementById('recEditBtn').addEventListener('click', function () { if (V.record) { __mysys_vrp_request_ent.__edit(V.record.recid); } });
		document.getElementById('recCancelBtn').addEventListener('click', function () { panels('cancelPanel'); document.getElementById('cancelReason').focus(); });
		document.getElementById('recRateBtn').addEventListener('click', function () { panels('feedbackPanel'); });
		document.querySelectorAll('[data-panel-close]').forEach(function (b) { b.addEventListener('click', function () { panels(null); }); });
		document.querySelectorAll('#rateStars button').forEach(function (b) {
			b.addEventListener('click', function () { setRating(+b.getAttribute('data-rate')); });
			// hovering previews the stars and their label
			b.addEventListener('mouseenter', function () { paintStars(+b.getAttribute('data-rate')); });
			b.addEventListener('focus', function () { paintStars(+b.getAttribute('data-rate')); });
		});
		document.getElementById('rateStars').addEventListener('mouseleave', function () { paintStars(rating); });
		document.getElementById('rateTags').addEventListener('click', function (e) {
			var b = e.target.closest('button[data-tag]');
			if (!b) { return; }
			var t = b.getAttribute('data-tag'), i = picked.indexOf(t);
			if (i === -1) { picked.push(t); } else { picked.splice(i, 1); }
			renderTags();
		});
		document.getElementById('cancelYes').addEventListener('click', function () {
			var reason = document.getElementById('cancelReason');
			if (!reason.value.trim()) { reason.classList.add('is-invalid'); reason.focus(); return; }
			reason.classList.remove('is-invalid');
			V.post('vrp/myrequest', { recid: V.record.recid, remarks: reason.value, meaction: 'MAIN-CANCEL' }, this, 'Cancelling...');
		});
		document.getElementById('feedbackYes').addEventListener('click', function () {
			if (!rating) { toastr.warning('Pick 1 to 5 stars.', 'Rating', { closeButton: true }); return; }
			var text = document.getElementById('feedbackText');
			if (rating <= 2 && !picked.length && !text.value.trim()) {
				text.classList.add('is-invalid');
				text.focus();
				toastr.warning('Tell us what went wrong: tick an issue or add a comment.', 'Rating', { closeButton: true });
				return;
			}
			if (picked.indexOf(FB.other) !== -1 && !text.value.trim()) {
				text.classList.add('is-invalid');
				text.focus();
				toastr.warning('Describe the other issue in your comment.', 'Rating', { closeButton: true });
				return;
			}
			text.classList.remove('is-invalid');
			V.post('vrp/myrequest', { recid: V.record.recid, rating: rating, tags: picked.slice(), feedback: text.value, meaction: 'MAIN-FEEDBACK' }, this, 'Sending...');
		});

		// approval: the shared FODS decision dialog (remarks required to disapprove)
		function decide(mode) {
			var r = V.record;
			if (!r || !r.can_decide) { return; }
			var approve = mode === 'approve';
			FodsDecision.open({
				host: document.getElementById('vrpModal'),
				mode: mode,
				title: (approve ? 'Approve ' : 'Disapprove ') + (r.request_type === 'vehicle' ? 'vehicle request' : 'job order'),
				subtitle: r.request_no + ' · ' + (r.requester_name || ''),
				facts: r.request_type === 'vehicle'
					? [['Destination', r.destination, true], ['When', V.fmtRange(r.trip_from, r.trip_to)], ['Passengers', String(r.passenger_count)], ['After this', approve ? 'Goes to scheduling' : 'Returned to the requester']]
					: [['Work', r.job_category, true], ['Location', r.location], ['Priority', r.priority], ['After this', approve ? 'Goes to scheduling' : 'Returned to the requester']],
				maxlength: 250,
				submit: function (remarks, done) {
					$.ajax({
						type: 'POST',
						url: V.url + 'vrp/myrequest',
						data: { recid: r.recid, remarks: remarks, meaction: approve ? 'MAIN-APPROVE' : 'MAIN-DISAPPROVE' },
						global: false,
						cache: false,
						success: function (data) { $('.me-outp-msg').html(data); FodsDecision.close(); },
						error: function (xhr, status, error) { toastr.error('The decision could not be saved. ' + (error || ''), 'Oops!', { closeButton: true }); },
						complete: done
					});
				}
			});
		}
		document.getElementById('recApproveBtn').addEventListener('click', function () { decide('approve'); });
		document.getElementById('recDisapproveBtn').addEventListener('click', function () { decide('disapprove'); });

		// trip log
		document.getElementById('tripLog').addEventListener('click', function (e) {
			if (e.target.closest('[data-tl-now]')) { document.getElementById('tl_time').value = V.toInput(V.now()); return; }
			var save = e.target.closest('[data-tl-save]');
			if (save) {
				tripLogPost({ meaction: 'TRIPLOG-SAVE', checkpoint: save.getAttribute('data-tl-save'), event_at: document.getElementById('tl_time').value, remarks: document.getElementById('tl_note').value }, save);
				return;
			}
			var undo = e.target.closest('[data-tl-undo]');
			if (undo) {
				var last = undo.closest('li');
				V.confirm({
					host: document.getElementById('vrpModal'), title: 'Undo the latest entry?',
					subtitle: last ? last.querySelector('.tl-row b').textContent + ' · ' + last.querySelector('.tl-time').textContent : '',
					message: 'It is removed from the trip log so it can be recorded again. The removal is kept in the history.',
					verb: 'Undo', icon: 'ti-arrow-back-up', tone: 'warning', busyLabel: 'Removing...'
				}, function (done) { tripLogPost({ meaction: 'TRIPLOG-UNDO' }, undo, done); });
			}
		});
		document.getElementById('tripLog').addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && e.target.id === 'tl_note') { e.preventDefault(); var b = document.querySelector('#tripLog [data-tl-save]'); if (b) { b.click(); } }
		});

		// schedule
		['sch_vehicle', 'sch_driver', 'sch_start', 'sch_end'].forEach(function (id) { document.getElementById(id).addEventListener('change', checkSchedule); });
		// availability tiles: the window changes what is free; a tile click picks it
		['sch_start', 'sch_end'].forEach(function (id) { document.getElementById(id).addEventListener('change', availability); });
		document.getElementById('schPanel').addEventListener('click', function (e) {
			var type = e.target.closest('[data-av-type]');
			if (type) { avType = type.getAttribute('data-av-type'); availability(); return; }
			var t = e.target.closest('.vrp-pick');
			if (!t || t.disabled) { return; }
			var sel = document.getElementById(t.getAttribute('data-av-kind') === 'v' ? 'sch_vehicle' : 'sch_driver');
			sel.value = sel.value === t.getAttribute('data-av-id') ? '' : t.getAttribute('data-av-id');
			sel.dispatchEvent(new Event('change'));
			availability();
			// keep the keyboard on the tile just picked (the tiles were drawn again)
			var again = document.querySelector('.vrp-pick[data-av-kind="' + t.getAttribute('data-av-kind') + '"][data-av-id="' + t.getAttribute('data-av-id') + '"]');
			if (again) { again.focus(); }
		});
		document.getElementById('schSaveBtn').addEventListener('click', function () {
			var r = V.record;
			if (!r) { return; }
			V.post('vrp/myrequest', {
				recid: r.recid,
				vehicle_id: document.getElementById('sch_vehicle').value,
				driver_id: document.getElementById('sch_driver').value,
				assigned_to: document.getElementById('sch_assigned').value,
				schedule_start: document.getElementById('sch_start').value,
				schedule_end: document.getElementById('sch_end').value,
				schedule_notes: document.getElementById('sch_notes').value,
				// the route for live tracking (vehicle requests); the server fetches the road route
				route_points: r.request_type === 'vehicle' ? JSON.stringify(rtPoints) : '',
				route_return: document.getElementById('rtReturn').checked ? 1 : 0,
				meaction: 'SCHEDULE-SAVE'
			}, this);
		});

		// close
		['cl_odometer_start', 'cl_odometer_end'].forEach(function (id) { document.getElementById(id).addEventListener('input', kmHint); });
		document.getElementById('cl_fuel_cost').addEventListener('input', receiptRule);
		document.getElementById('closeBtn').addEventListener('click', function () {
			var r = V.record;
			if (!r) { return; }
			var val = function (id) { return document.getElementById(id).value; };
			var files = r.request_type === 'vehicle' ? document.getElementById('cl_receipts').files : [];
			// the times, as the server checks them: in after out, and not later than now
			var veh = r.request_type === 'vehicle', tIn = V.parse(val('cl_actual_end')), tOut = V.parse(val('cl_actual_start'));
			if (!tOut || !tIn) { toastr.warning(veh ? 'Set the time out and the time in.' : 'Set when the work started and finished.', 'Check the times', { closeButton: true }); return; }
			if (tIn <= tOut) { toastr.warning(veh ? 'Time in must be after time out.' : 'It must finish after it started.', 'Check the times', { closeButton: true }); document.getElementById('cl_actual_end').focus(); return; }
			if (tIn.getTime() > Date.now() + 15 * 60000) {
				toastr.warning((veh ? 'Time in (' : 'Finished (') + V.fmtDT(val('cl_actual_end')) + ') is later than now (' + V.fmtTime(V.now()) + '). Enter the time it actually ' + (veh ? 'came back' : 'finished') + '.', 'Check the times', { closeButton: true, timeOut: 6000 });
				document.getElementById('cl_actual_end').focus();
				return;
			}
			if (r.request_type === 'vehicle' && +val('cl_fuel_cost') > 0 && !files.length) {
				toastr.warning('Attach the fuel receipt (photo or PDF) for the fuel cost.', 'Fuel receipt', { closeButton: true });
				document.getElementById('cl_receipts').focus();
				return;
			}
			// sent as multipart so the receipt goes with it (fuel used is worked out on the server)
			var fd = new FormData();
			var fields = {
				recid: r.recid,
				actual_start: val('cl_actual_start'),
				actual_end: val('cl_actual_end'),
				odometer_start: val('cl_odometer_start'),
				odometer_end: val('cl_odometer_end'),
				fuel_cost: val('cl_fuel_cost'),
				work_done: val('cl_work_done'),
				materials: val('cl_materials'),
				service_cost: val('cl_service_cost'),
				service_notes: val('cl_notes'),
				meaction: 'MAIN-CLOSE'
			};
			Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
			for (var i = 0; i < files.length; i++) { fd.append('attachments[]', files[i]); }
			V.post('vrp/myrequest', fd, this, 'Closing...');
		});
	};
}

// jQuery, DataTables and Bootstrap load in the footer, after this file
document.addEventListener('DOMContentLoaded', function () {
	__mysys_vrp_request_ent.__form();
	__mysys_vrp_request_ent.__actions();
	__mysys_vrp_request_ent.__table();
	__mysys_vrp_request_ent.__calendar();
	__mysys_vrp_request_ent.__route();
	// maps drawn while the window was hidden need their size again once it shows
	document.getElementById('vrpModal').addEventListener('shown.bs.modal', function () {
		__mysys_vrp_request_ent.__maps().forEach(function (m) { if (m) { m.invalidateSize(); } });
		__mysys_vrp_request_ent.__refit();
	});
	document.getElementById('vrpModal').addEventListener('hidden.bs.modal', function () { __mysys_vrp_request_ent.__stopTrack(); });
	if (window.__vrp_stage) { __mysys_vrp_request_ent.setStage(window.__vrp_stage); }
	if (window.__vrp_open) { __mysys_vrp_request_ent.__open(window.__vrp_open); }
	else if (window.__vrp_new) { __mysys_vrp_request_ent.__new(window.__vrp_new); }
});
