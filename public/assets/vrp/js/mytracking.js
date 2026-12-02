var __mysys_vrp_tracking_ent = new __mysys_vrp_tracking_ent();
function __mysys_vrp_tracking_ent() {
	const T = VrpTrack;
	const site = document.getElementById('__siteurl').getAttribute('data-mesiteurl');
	const office = window.__vrp_office;

	let trips = window.__vrp_trips || [];
	// the server's clock, so a PC with a wrong time still places the vehicles right
	let offset = (T.ms(window.__vrp_now) || Date.now()) - Date.now();
	let map = null, layers = {}, plans = {}, items = [];
	let state = 'all', search = '', only = null, follow = null, fitted = false;
	const hidden = {};

	const STATE_ICON = { waiting: 'ti-hourglass', on_way: 'ti-player-play', at_stop: 'ti-flag', going_back: 'ti-arrow-back-up', back: 'ti-building', none: 'ti-map-pin' };

	function now() { return Date.now() + offset; }

	function colorOf(i) { return T.COLORS[i % T.COLORS.length]; }

	// a trip without a route is still listed, by its schedule only (not on the map)
	function estimateOf(t) {
		var key = t.recid + '|' + t.schedule_start + '|' + t.schedule_end + '|' + (t.route_geometry || '').length + '|' + (t.route_points || '') + '|' + JSON.stringify(t.trip_logs || []);
		if (!plans[t.recid] || plans[t.recid].key !== key) { plans[t.recid] = { key: key, plan: T.plan(t, office) }; }
		var p = plans[t.recid].plan;
		if (p) { return { plan: p, est: T.estimate(p, now()) }; }
		var S = T.ms(t.schedule_start), E = T.ms(t.schedule_end), n = now();
		// no route on the map, but departures / arrivals recorded: say where it is from those
		var ls = T.logState(t, T.pathOf(t, office), null, n);
		if (ls) { ls.noRoute = true; return { plan: null, est: ls }; }
		var est = n < S ? { state: 'waiting', label: 'Waiting to leave', sub: 'Leaves at ' + T.fmtTime(S) }
			: (n > E ? { state: 'back', label: 'Trip window ended', sub: 'Ended ' + T.fmtTime(E) + ' · to close' }
				: { state: 'on_way', label: 'On the trip to ' + T.short(t.destination), sub: 'Back by ' + T.fmtTime(E) });
		est.progress = Math.max(0, Math.min(1, (n - S) / Math.max(1, E - S)));
		est.noRoute = true;
		return { plan: null, est: est };
	}

	function matches(it) {
		if (state !== 'all' && it.est.state !== state) { return false; }
		if (!search) { return true; }
		var t = it.trip;
		return [t.plate_no, t.vehicle_name, t.driver_name, t.requester_name, t.division, t.destination, t.request_no].join(' ').toLowerCase().indexOf(search) !== -1;
	}

	function popup(it) {
		var t = it.trip, e = it.est, p = it.plan;
		var row = function (k, v) { return v ? '<tr><td>' + k + '</td><td>' + v + '</td></tr>' : ''; };
		return '<div class="trk-pop"><div class="trk-pop-head" style="background:' + it.color + '"><i class="ti ti-car me-1"></i>' + T.esc(t.plate_no || 'No vehicle') + '</div>'
			+ '<div class="fw-bold">' + T.esc(e.label) + '</div><div class="small text-muted">' + T.esc(e.sub || '') + '</div><table>'
			+ row('Request', T.esc(t.request_no))
			+ row('Destination', T.esc(t.destination))
			+ row('Requested by', T.esc(t.requester_name) + (t.division ? ' · ' + T.esc(t.division) : ''))
			+ row('Driver', T.esc(t.driver_name || '—') + (t.driver_contact ? ' · ' + T.esc(t.driver_contact) : ''))
			+ row('Vehicle', T.esc(t.vehicle_name || ''))
			+ row('Passengers', +t.passenger_count ? String(t.passenger_count) : '')
			+ row('Schedule', T.esc(T.fmtTime(T.ms(t.schedule_start)) + ' – ' + T.fmtTime(T.ms(t.schedule_end))))
			+ (p ? row('Route', (p.road ? Number(p.km).toFixed(1) + ' km · about ' + Math.floor(p.minutes / 60) + ' h ' + (p.minutes % 60) + ' min driving' : 'Straight lines (no road route)') + (p.back ? ' · round trip' : ''))
				+ row('Distance left', e.state === 'back' ? '' : Number(e.leftKm).toFixed(1) + ' km') : '')
			+ row('Trip progress', Math.round((e.progress || 0) * 100) + '% of the trip window')
			+ '</table><a class="small fw-semibold" href="' + site + 'vrp/myrequest?meaction=MAIN&recid=' + encodeURIComponent(t.recid) + '" target="_blank" rel="noopener"><i class="ti ti-external-link me-1"></i>Open in Requests</a></div>';
	}

	//LIST + MAP
	function render() {
		items = trips.map(function (t, i) { var x = estimateOf(t); return { trip: t, plan: x.plan, est: x.est, color: colorOf(i) }; });

		// counts, summary
		var n = function (s) { return items.filter(function (it) { return it.est.state === s; }).length; };
		var road = n('on_way') + n('at_stop') + n('going_back');
		document.getElementById('trkCount').textContent = road + ' on the road';
		document.getElementById('trkUpdated').textContent = new Date(now()).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
		document.querySelectorAll('#trkPills [data-n]').forEach(function (b) {
			var k = b.getAttribute('data-n'), c = k === 'all' ? items.length : n(k);
			b.textContent = c;
			b.parentNode.disabled = k !== 'all' && c === 0 && state !== k;
		});
		var parts = [];
		if (n('on_way')) { parts.push('<b>' + n('on_way') + '</b> on the way'); }
		if (n('at_stop')) { parts.push('<b>' + n('at_stop') + '</b> at the destination'); }
		if (n('going_back')) { parts.push('<b>' + n('going_back') + '</b> going back'); }
		if (n('waiting')) { parts.push('<b>' + n('waiting') + '</b> waiting to leave'); }
		var noRoute = items.filter(function (it) { return it.est.noRoute; }).length;
		document.getElementById('trkSummary').innerHTML = items.length
			? '<i class="ti ti-car me-1"></i><b>' + road + ' vehicle' + (road === 1 ? '' : 's') + '</b> out right now' + (parts.length ? ': ' + parts.join(', ') : '') + '.'
				+ (n('back') ? ' <span class="text-warning fw-semibold">' + n('back') + ' back and still to close.</span>' : '')
				+ (noRoute ? ' <span class="text-muted">' + noRoute + ' without a route on the map (set it when scheduling).</span>' : '')
			: '<i class="ti ti-moon me-1"></i>No vehicle trips around now. Trips show here from 18 hours before they leave until they are closed.';

		// list
		var shown = items.filter(matches);
		document.getElementById('trkShown').textContent = shown.length + ' of ' + items.length + ' shown';
		document.getElementById('trkItems').innerHTML = shown.length ? shown.map(function (it) {
			var t = it.trip, id = t.recid, off = hidden[id] || (only && only !== id);
			return '<div class="trk-item' + (off ? ' is-off' : '') + (follow === id ? ' is-focus' : '') + '" data-recid="' + id + '" style="border-left-color:' + it.color + '">'
				+ '<input type="checkbox" class="form-check-input" data-toggle="' + id + '"' + (off ? '' : ' checked') + ' aria-label="Show ' + T.esc(t.plate_no) + ' on the map">'
				+ '<span class="trk-ico" style="background:' + it.color + '"><i class="ti ti-car"></i></span>'
				+ '<div class="trk-main"><div class="trk-plate">' + T.esc(t.plate_no || 'No vehicle') + '<button type="button" class="trk-only" data-only="' + id + '"><i class="ti ti-eye"></i> Only</button></div>'
				+ '<div class="trk-state"><i class="ti ' + (STATE_ICON[it.est.state] || 'ti-map-pin') + ' me-1" style="color:' + it.color + '"></i>' + T.esc(it.est.label) + '</div>'
				+ '<div class="trk-sub">' + T.esc(it.est.sub || '') + (it.est.noRoute ? ' · no route on the map' : '') + '</div>'
				+ '<div class="trk-who"><i class="ti ti-user"></i> ' + T.esc(t.driver_name || 'No driver') + ' · ' + T.esc(t.requester_name || '') + (t.division ? ' (' + T.esc(t.division) + ')' : '') + '</div>'
				+ '<div class="trk-bar"><span><i style="width:' + Math.round((it.est.progress || 0) * 100) + '%;background:' + it.color + '"></i></span>' + Math.round((it.est.progress || 0) * 100) + '% done</div></div></div>';
		}).join('') : '<div class="trk-empty">' + (items.length ? 'No vehicle matches.' : 'No vehicle trips around now.') + '</div>';

		// map
		Object.keys(layers).forEach(function (k) { map.removeLayer(layers[k]); });
		layers = {};
		shown.forEach(function (it) {
			var id = it.trip.recid;
			if (!it.plan || hidden[id] || (only && only !== id)) { return; }
			layers[id] = T.draw(map, it.plan, it.est, it.color, { label: it.trip.plate_no || 'Vehicle', tag: true, popup: popup(it) });
		});
		if (only && layers[only]) {
			var o = items.filter(function (it) { return it.trip.recid === only; })[0];
			document.getElementById('trkShowing').classList.remove('d-none');
			document.getElementById('trkShowingText').innerHTML = 'Showing <b>' + T.esc(o.trip.plate_no || 'vehicle') + '</b> route';
		} else {
			document.getElementById('trkShowing').classList.add('d-none');
		}
		if (follow && layers[follow] && layers[follow].truck) { map.panTo(layers[follow].truck.getLatLng(), { animate: true }); }
		if (!fitted) { fit(); fitted = true; }
	}

	// zoom to every route on the map (or the office when there is none)
	function fit() {
		var b = null;
		items.forEach(function (it) {
			var id = it.trip.recid;
			if (!it.plan || !layers[id]) { return; }
			var tb = T.bounds(it.plan);
			b = b ? b.extend(tb) : tb;
		});
		if (b) { map.fitBounds(b, { padding: [40, 40], maxZoom: 13 }); }
		else { map.setView([+office.lat, +office.lng], 11); }
	}

	function reload() {
		window.jQuery.getJSON(site + 'vrp/mytracking', { meaction: 'TRACK-DATA' }).done(function (d) {
			trips = d.trips || [];
			offset = (T.ms(d.now) || Date.now()) - Date.now();
			render();
		});
	}

	function sizeMap() {
		var big = document.getElementById('trkCard').classList.contains('is-big');
		var h = big ? Math.max(420, window.innerHeight - 240) : Math.max(460, Math.min(680, window.innerHeight - 330));
		document.getElementById('trkMap').style.height = h + 'px';
		document.getElementById('trkListBox').style.height = (h + 46) + 'px';
		if (map) { map.invalidateSize(); }
	}

	this.__init = function () {
		var $ = window.jQuery;
		sizeMap();
		map = T.map('trkMap', office);
		render();

		$('#trkPills').on('click', 'button', function () {
			state = $(this).data('state');
			$(this).addClass('active').siblings().removeClass('active');
			render();
		});
		$('#trkSearch').on('input', function () { search = this.value.trim().toLowerCase(); render(); });
		$('#trkItems').on('change', '[data-toggle]', function (e) {
			var id = String($(this).data('toggle'));
			hidden[id] = !this.checked;
			if (only === id && !this.checked) { only = null; }
			render();
			e.stopPropagation();
		});
		$('#trkItems').on('click', '[data-only]', function (e) {
			var id = String($(this).data('only'));
			only = only === id ? null : id;
			hidden[id] = false;
			render();
			var it = items.filter(function (x) { return String(x.trip.recid) === id; })[0];
			if (only && it && it.plan) { map.fitBounds(T.bounds(it.plan), { padding: [50, 50], maxZoom: 14 }); }
			e.stopPropagation();
		});
		// click a vehicle: follow it on the map and open its details
		$('#trkItems').on('click', '.trk-item', function (e) {
			if ($(e.target).is('input, button, i')) { return; }
			var id = String($(this).data('recid'));
			follow = follow === id ? null : id;
			hidden[id] = false;
			render();
			if (follow && layers[id] && layers[id].truck) {
				map.setView(layers[id].truck.getLatLng(), Math.max(map.getZoom(), 12));
				layers[id].truck.openPopup();
			} else if (follow) {
				toastr.info('This trip has no route on the map. Set it in the Schedule panel of the request.', 'No route', { closeButton: true });
			}
		});
		$('#trkShowAll').on('click', function () { Object.keys(hidden).forEach(function (k) { hidden[k] = false; }); only = null; render(); fit(); });
		$('#trkHideAll').on('click', function () { trips.forEach(function (t) { hidden[t.recid] = true; }); only = null; follow = null; render(); });
		$('#trkShowingClear').on('click', function () { only = null; render(); fit(); });
		$('#trkFit').on('click', function () { follow = null; fit(); });
		$('#trkRefresh').on('click', function () { reload(); toastr.info('Vehicle positions updated.', '', { timeOut: 1200 }); });
		$('#trkBig').on('click', function () {
			var card = document.getElementById('trkCard');
			card.classList.toggle('is-big');
			this.querySelector('span').textContent = card.classList.contains('is-big') ? 'Exit big screen' : 'Big screen';
			sizeMap();
			fit();
		});
		$(document).on('keydown', function (e) { if (e.key === 'Escape' && document.getElementById('trkCard').classList.contains('is-big')) { $('#trkBig').trigger('click'); } });
		$(window).on('resize', sizeMap);

		// redraw every 30 s (positions move with the clock); reload the trips every minute
		setInterval(render, 30000);
		setInterval(function () { if (!document.hidden) { reload(); } }, 60000);
	};
}

// Leaflet, jQuery and Bootstrap are loaded by then
document.addEventListener('DOMContentLoaded', function () { __mysys_vrp_tracking_ent.__init(); });
