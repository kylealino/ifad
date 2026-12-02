// VRP live tracking on OpenStreetMap (Leaflet). There is no GPS: where a vehicle is
// gets ESTIMATED on its saved road route (OSRM, encoded polyline) from its scheduled
// window. The legs are driven in order from the scheduled start (each taking its
// OSRM driving time), the spare time is spent at the destination, and the trip back
// to the office ends at the scheduled end. When the window is shorter than the
// driving time, every leg is shortened in proportion. A trip without a road route
// is drawn as straight lines between its places.
//   VrpTrack.plan(trip, office)      -> the trip's path, line and timeline
//   VrpTrack.estimate(plan, nowMs)   -> where it is now: state, label, position, ...
//   VrpTrack.draw(map, plan, est, color, opts) -> a Leaflet layer group
// Once departures / arrivals are recorded by hand (trip.trip_logs, MyTripLogModel), the
// position follows the latest entry instead of the schedule: at a place since it arrived, or
// on the leg it left on, moved along at the leg's driving time (held short of the next place
// until its arrival is recorded).
var VrpTrack = (function () {
	var COLORS = ['#2563eb', '#c026d3', '#16a34a', '#ea580c', '#7c3aed', '#0891b2', '#dc2626', '#ca8a04', '#0d9488', '#9333ea'];

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	// "Landbank, Taguig, Metro Manila, ..." -> "Landbank"
	function short(name) { return String(name || '').split(',')[0].trim() || 'the destination'; }

	function ms(d) { var t = Date.parse(String(d || '').replace(' ', 'T')); return isNaN(t) ? null : t; }

	// Google / OSRM encoded polyline (precision 5) -> [[lat, lng], ...]
	function decode(str) {
		var pts = [], i = 0, lat = 0, lng = 0;
		while (str && i < str.length) {
			var b, shift = 0, result = 0;
			do { b = str.charCodeAt(i++) - 63; result |= (b & 0x1f) << shift; shift += 5; } while (b >= 0x20);
			lat += (result & 1) ? ~(result >> 1) : (result >> 1);
			shift = 0; result = 0;
			do { b = str.charCodeAt(i++) - 63; result |= (b & 0x1f) << shift; shift += 5; } while (b >= 0x20);
			lng += (result & 1) ? ~(result >> 1) : (result >> 1);
			pts.push([lat / 1e5, lng / 1e5]);
		}
		return pts;
	}

	function km(a, b) {
		var R = 6371, toR = Math.PI / 180;
		var dLat = (b[0] - a[0]) * toR, dLng = (b[1] - a[1]) * toR;
		var x = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(a[0] * toR) * Math.cos(b[0] * toR) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
		return 2 * R * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x));
	}

	function parse(j, fallback) { if (Array.isArray(j)) { return j; } try { var v = JSON.parse(j || ''); return Array.isArray(v) ? v : fallback; } catch (e) { return fallback; } }

	//PLAN: path (office -> places -> office?), the line, where each leg starts on it, its timeline
	function plan(trip, office) {
		var points = parse(trip.route_points, []);
		if (!points.length) { return null; }
		var back = String(trip.route_return) !== '0';
		var o = { name: office.name, lat: +office.lat, lng: +office.lng };
		var path = [o].concat(points.map(function (p) { return { name: p.name, lat: +p.lat, lng: +p.lng }; }), back ? [o] : []);
		var legs = parse(trip.route_legs, []);
		var line = trip.route_geometry ? decode(trip.route_geometry) : [];
		var road = line.length > 1;
		if (!road) { line = path.map(function (p) { return [p.lat, p.lng]; }); }

		// distance along the line at each vertex
		var cum = [0];
		for (var i = 1; i < line.length; i++) { cum.push(cum[i - 1] + km(line[i - 1], line[i])); }
		var total = cum[cum.length - 1] || 0.0001;

		// each leg's share of the line and its driving minutes (no road route: straight km at 40 km/h)
		var n = path.length - 1, legKm = [], legMin = [];
		for (var k = 0; k < n; k++) {
			var straight = km([path[k].lat, path[k].lng], [path[k + 1].lat, path[k + 1].lng]);
			legKm.push(road && legs[k] ? +legs[k].km : straight);
			legMin.push(road && legs[k] ? Math.max(1, +legs[k].min) : Math.max(5, Math.round(straight / 40 * 60)));
		}
		var sumKm = legKm.reduce(function (a, b) { return a + b; }, 0) || 0.0001;
		var legStart = [0];
		for (k = 0; k < n; k++) { legStart.push(legStart[k] + legKm[k] / sumKm * total); }

		// timeline: outbound legs from the start, spare time at the destination, the trip back ending at the end
		var S = ms(trip.schedule_start), E = ms(trip.schedule_end);
		var drive = legMin.reduce(function (a, b) { return a + b; }, 0) * 60000;
		var win = Math.max(1, (E || 0) - (S || 0));
		var f = drive > win ? win / drive : 1;
		var slack = Math.max(0, win - drive * f);
		var t = S, segs = [];
		var outLegs = back ? n - 1 : n;
		for (k = 0; k < outLegs; k++) { segs.push({ type: 'leg', leg: k, from: t, to: t + legMin[k] * 60000 * f }); t = segs[segs.length - 1].to; }
		segs.push({ type: 'dwell', at: outLegs, from: t, to: t + slack }); t += slack;
		if (back) { segs.push({ type: 'leg', leg: n - 1, from: t, to: E, back: true }); }

		return {
			trip: trip, path: path, line: line, cum: cum, total: total, legStart: legStart, legKm: legKm, legMin: legMin,
			segs: segs, S: S, E: E, back: back, road: road, km: road ? +trip.route_km : sumKm, minutes: road ? +trip.route_minutes : Math.round(drive / 60000)
		};
	}

	// the point at distance d along the line, and the vertex index just before it
	function at(p, d) {
		d = Math.max(0, Math.min(p.total, d));
		for (var i = 1; i < p.line.length; i++) {
			if (p.cum[i] >= d) {
				var seg = p.cum[i] - p.cum[i - 1] || 1, f = (d - p.cum[i - 1]) / seg;
				var a = p.line[i - 1], b = p.line[i];
				return { pos: [a[0] + (b[0] - a[0]) * f, a[1] + (b[1] - a[1]) * f], i: i };
			}
		}
		return { pos: p.line[p.line.length - 1], i: p.line.length - 1 };
	}

	// A trip's stops without a road route: the office, its destination, the office again
	function pathOf(trip, office) {
		var points = parse(trip.route_points, []);
		var o = { name: office.name, lat: +office.lat, lng: +office.lng };
		var mid = points.length ? points : [{ name: trip.destination || 'the destination' }];
		return [o].concat(mid, String(trip.route_return) !== '0' ? [o] : []);
	}

	// Where the latest recorded entry puts the trip (null: nothing recorded yet).
	// legMin: each leg's driving minutes, when known (for 'arrives about')
	function logState(trip, path, legMin, now) {
		var logs = trip.trip_logs;
		if (!Array.isArray(logs) || !logs.length) { return null; }
		var last = logs[logs.length - 1], k = +last.stop_no, t = ms(last.event_at), lastStop = path.length - 1;
		var back = String(trip.route_return) !== '0';
		var r = { logged: true, at: t, state: '', label: '', sub: '', next: null, eta: null };
		if (last.event === 'depart') {
			var dur = legMin && legMin[k] ? legMin[k] * 60000 : 0;
			r.leg = k; r.f = dur ? Math.max(0, Math.min(0.95, (now - t) / dur)) : 0.5;
			r.next = path[k + 1]; r.eta = dur ? t + dur : null;
			r.state = back && k + 1 === lastStop ? 'going_back' : 'on_way';
			r.label = r.state === 'going_back' ? 'Going back to the office' : 'On the way to ' + short(path[k + 1].name);
			r.sub = 'Left ' + short(path[k].name) + ' at ' + fmtTime(t) + (r.eta ? (now > r.eta ? ' · arrival not recorded yet' : ' · arrives about ' + fmtTime(r.eta)) : '');
		} else {
			r.stop = k;
			if (k >= lastStop) { r.state = 'back'; r.label = back ? 'Back at the office' : 'At ' + short(path[k].name); r.sub = 'Arrived ' + fmtTime(t) + ' · to close'; }
			else { r.state = 'at_stop'; r.label = 'At ' + short(path[k].name); r.sub = 'Arrived ' + fmtTime(t); r.next = path[k + 1]; }
		}
		r.progress = Math.min(1, logs.length / Math.max(1, 2 * lastStop));
		return r;
	}

	//ESTIMATE: where the vehicle is at nowMs
	function estimate(p, now) {
		var dest = p.path[p.back ? p.path.length - 2 : p.path.length - 1];
		var r = { state: '', label: '', sub: '', pos: null, dist: 0, progress: 0, next: null, eta: null };
		var ls = logState(p.trip, p.path, p.legMin, now);
		if (ls) {
			// recorded by hand: the latest entry wins over the schedule
			r = ls;
			r.dist = ls.leg != null ? p.legStart[ls.leg] + ls.f * (p.legStart[ls.leg + 1] - p.legStart[ls.leg]) : p.legStart[ls.stop];
		} else if (now < p.S) {
			r.state = 'waiting'; r.label = 'Waiting to leave'; r.sub = 'Leaves at ' + fmtTime(p.S) + ' · first stop: ' + short(p.path[1].name);
			r.dist = 0; r.next = p.path[1]; r.eta = p.segs[0].to;
		} else if (now > p.E) {
			r.state = 'back'; r.dist = p.total; r.progress = 1;
			r.label = p.back ? 'Back at the office' : 'At ' + short(dest.name);
			r.sub = 'Trip window ended at ' + fmtTime(p.E) + ' · to close';
		} else {
			for (var i = 0; i < p.segs.length; i++) {
				var s = p.segs[i];
				if (now > s.to && i < p.segs.length - 1) { continue; }
				if (s.type === 'leg') {
					var f = s.to > s.from ? (now - s.from) / (s.to - s.from) : 1;
					r.dist = p.legStart[s.leg] + Math.max(0, Math.min(1, f)) * (p.legStart[s.leg + 1] - p.legStart[s.leg]);
					r.next = p.path[s.leg + 1]; r.eta = s.to;
					if (s.back) { r.state = 'going_back'; r.label = 'Going back to the office'; r.sub = 'Arrives about ' + fmtTime(s.to); }
					else { r.state = 'on_way'; r.label = 'On the way to ' + short(r.next.name); r.sub = 'Arrives about ' + fmtTime(s.to); }
				} else {
					r.state = 'at_stop'; r.dist = p.legStart[s.at]; r.next = p.back ? p.path[p.path.length - 1] : null;
					r.label = 'At ' + short(p.path[s.at].name);
					r.sub = p.back ? 'Since ' + fmtTime(s.from) + ' · leaves about ' + fmtTime(s.to) : 'Since ' + fmtTime(s.from);
				}
				break;
			}
			r.progress = Math.max(0, Math.min(1, (now - p.S) / Math.max(1, p.E - p.S)));
		}
		// on a trip whose times are recorded by hand, say when its departure is still missing
		if (!ls && Array.isArray(p.trip.trip_logs) && now >= p.S && now <= p.E) { r.sub = (r.sub ? r.sub + ' · ' : '') + 'departure not recorded yet (estimated)'; }
		var spot = at(p, r.dist);
		r.pos = spot.pos;
		r.cut = spot.i;
		r.leftKm = Math.max(0, (p.total - r.dist) / p.total * p.km);
		return r;
	}

	function fmtTime(t) { return t ? new Date(t).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }) : '—'; }

	//LEAFLET
	function map(el, office) {
		var m = L.map(el, { zoomControl: true, attributionControl: true, scrollWheelZoom: true }).setView([+office.lat, +office.lng], 11);
		L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
			maxZoom: 19,
			// OpenStreetMap refuses tiles asked without a referrer ("Access blocked"); the site sends
			// none cross-origin (Referrer-Policy: same-origin), so the tiles alone send its origin
			referrerPolicy: 'strict-origin-when-cross-origin',
			crossOrigin: false,
			attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
		}).addTo(m);
		return m;
	}

	function truckIcon(color, label, sub) {
		return L.divIcon({
			className: 'vrp-truck',
			iconSize: [34, 34], iconAnchor: [17, 17],
			html: '<span class="vrp-truck-dot" style="background:' + color + '"><i class="ti ti-car"></i></span>'
				+ (label ? '<span class="vrp-truck-tag"><b style="background:' + color + '">' + esc(label) + '</b>' + (sub ? '<em>' + esc(sub) + '</em>' : '') + '</span>' : '')
		});
	}

	function placeIcon(kind, n, color) {
		var html = kind === 'office' ? '<i class="ti ti-building"></i>' : (kind === 'dest' ? '<i class="ti ti-flag"></i>' : String(n));
		return L.divIcon({ className: 'vrp-place vrp-place-' + kind, iconSize: [26, 26], iconAnchor: [13, 13], html: '<span style="border-color:' + color + ';color:' + color + '">' + html + '</span>' });
	}

	// the route (solid: still to drive; dotted: already driven), its places, and the vehicle
	function draw(m, p, est, color, opts) {
		opts = opts || {};
		var g = L.layerGroup();
		var cut = est ? est.cut : 0;
		var driven = p.line.slice(0, cut).concat(est ? [est.pos] : []);
		var ahead = (est ? [est.pos] : []).concat(p.line.slice(cut));
		if (driven.length > 1) { L.polyline(driven, { color: color, weight: 4, opacity: 0.55, dashArray: '2 8', lineCap: 'round' }).addTo(g); }
		if (ahead.length > 1) { L.polyline(ahead, { color: color, weight: 5, opacity: 0.9 }).addTo(g); }
		var dests = p.back ? p.path.length - 2 : p.path.length - 1;
		p.path.forEach(function (pt, i) {
			if (opts.places === false) { return; }   // the caller draws its own (the route picker's draggable pins)
			if (i === p.path.length - 1 && p.back) { return; }   // the office again
			var kind = i === 0 ? 'office' : (i === dests ? 'dest' : 'stop');
			L.marker([pt.lat, pt.lng], { icon: placeIcon(kind, i, color), keyboard: false })
				.bindTooltip(esc(kind === 'office' ? 'Office (start' + (p.back ? ' and end' : '') + ')' : (kind === 'dest' ? 'Destination: ' : 'Stop ' + i + ': ') + short(pt.name)), { direction: 'top', offset: [0, -10] })
				.addTo(g);
		});
		if (est && opts.truck !== false) {
			var mk = L.marker(est.pos, { icon: truckIcon(color, opts.label, opts.tag ? est.label : ''), zIndexOffset: 1000, keyboard: false }).addTo(g);
			if (opts.popup) { mk.bindPopup(opts.popup, { maxWidth: 340, minWidth: 260 }); }
			g.truck = mk;
		}
		g.addTo(m);
		return g;
	}

	function bounds(p) { return L.latLngBounds(p.line.concat(p.path.map(function (x) { return [x.lat, x.lng]; }))); }

	return { COLORS: COLORS, decode: decode, plan: plan, estimate: estimate, logState: logState, pathOf: pathOf, map: map, draw: draw, bounds: bounds, short: short, fmtTime: fmtTime, esc: esc, ms: ms };
})();
