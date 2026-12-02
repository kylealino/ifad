<?php
namespace App\Models\Vrp;
use CodeIgniter\Model;

/**
 * VRP routes for live tracking, from OpenStreetMap's free services, always
 * called from the server (cached, with a proper user agent):
 *   - place search: Nominatim (Philippines only; at most one call a second,
 *     as its usage policy asks)
 *   - road route: OSRM (the public demo server), asked once when a trip is
 *     scheduled; the route is then saved with the request, so the maps never
 *     ask again
 * There is no GPS: where a vehicle is on its route is estimated in the browser
 * from its scheduled window (vrp-track.js).
 */
class MyRouteModel extends Model
{
	// The origin (and the end, for a round trip) of every vehicle trip
	const OFFICE = ['name' => 'FNRI Office (DOST Compound, Bicutan, Taguig)', 'lat' => 14.4899635, 'lng' => 121.0531473];

	const NOMINATIM = 'https://nominatim.openstreetmap.org/search';
	const OSRM = 'https://router.project-osrm.org/route/v1/driving/';
	const USER_AGENT = 'IFAD-Portal-VRP/1.0 (FNRI vehicle requests)';
	const MAX_STOPS = 5;   // places on one trip, the destination included
	// Search prefers places in Luzon (most trips from the office), without ruling out the rest:
	// "Calamba Laguna" alone finds a Calamba in Cebu City first (Nominatim viewbox, not bounded)
	const SEARCH_VIEWBOX = '119.5,16.8,122.6,12.8';

	// "Is this a point in the Philippines?" (keeps typos and bad input out of the router)
	public static function in_ph($lat, $lng): bool {
		return is_numeric($lat) && is_numeric($lng) && $lat >= 4 && $lat <= 22 && $lng >= 115 && $lng <= 128;
	}

	private static function http_get(string $url): ?array {
		$ch = curl_init($url);
		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT => 12,
			CURLOPT_CONNECTTIMEOUT => 6,
			CURLOPT_USERAGENT => self::USER_AGENT,
			CURLOPT_HTTPHEADER => ['Accept: application/json', 'Accept-Language: en'],
		]);
		$body = curl_exec($ch);
		$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);
		if ($body === false || $code !== 200) {
			log_message('error', "VRP route service: HTTP {$code} for " . preg_replace('/\?.*/', '', $url));
			return null;
		}
		$json = json_decode($body, true);
		return is_array($json) ? $json : null;
	}

	//PLACE SEARCH: up to 6 places in the Philippines matching the text: [{name, lat, lng}]
	public function search(string $q): array {
		$q = trim(mb_substr($q, 0, 120));
		if (mb_strlen($q) < 3) {
			return [];
		}
		$key = 'vrp_geo2_' . md5(mb_strtolower($q));
		$hit = cache($key);
		if (is_array($hit)) {
			return $hit;
		}
		// at most one call a second to Nominatim, across all users
		$last = (float) (cache('vrp_geo_last') ?? 0);
		$wait = 1.1 - (microtime(true) - $last);
		if ($wait > 0) {
			usleep((int) ($wait * 1000000));
		}
		cache()->save('vrp_geo_last', microtime(true), 60);
		$json = self::http_get(self::NOMINATIM . '?' . http_build_query(['q' => $q, 'format' => 'jsonv2', 'countrycodes' => 'ph', 'limit' => 6, 'addressdetails' => 0, 'viewbox' => self::SEARCH_VIEWBOX, 'bounded' => 0]));
		if ($json === null) {
			return [];
		}
		$out = [];
		foreach ($json as $r) {
			if (!self::in_ph($r['lat'] ?? null, $r['lon'] ?? null)) {
				continue;
			}
			$out[] = ['name' => (string) ($r['display_name'] ?? $q), 'lat' => round((float) $r['lat'], 6), 'lng' => round((float) $r['lon'], 6)];
		}
		cache()->save($key, $out, 2592000);   // 30 days
		return $out;
	}

	//AUTOCOMPLETE while the scheduler types (Schedule panel route picker):
	//   recent - places used on earlier trips (tbl_vrp_request.route_points), matching the text,
	//            the most used first; with no text, the most used ones
	//   places - Photon (photon.komoot.io, OpenStreetMap data made for search-as-you-type,
	//            which Nominatim's policy forbids), Philippines only, nearer the office first,
	//            cached 7 days; Nominatim when Photon can't be reached
	// Each: {name (as saved on the route: "Place, street, city, province"), title, sub, kind, lat, lng}
	const PHOTON = 'https://photon.komoot.io/api/';
	const PH_BBOX = '116,4.5,127,21.5';

	public function suggest(string $q): array {
		$q = trim(mb_substr($q, 0, 120));
		$out = ['recent' => $this->recent_places($q), 'places' => []];
		if (mb_strlen($q) < 3) {
			return $out;
		}
		$key = 'vrp_sug_' . md5(mb_strtolower($q));
		$hit = cache($key);
		if (is_array($hit)) {
			$out['places'] = $hit;
			return $out;
		}
		$json = self::http_get(self::PHOTON . '?' . http_build_query(['q' => $q, 'limit' => 8, 'lang' => 'en', 'lat' => self::OFFICE['lat'], 'lon' => self::OFFICE['lng'], 'bbox' => self::PH_BBOX]));
		$places = [];
		if ($json !== null && isset($json['features'])) {
			$seen = [];
			foreach ($json['features'] as $f) {
				$p = $f['properties'] ?? [];
				$lng = $f['geometry']['coordinates'][0] ?? null;
				$lat = $f['geometry']['coordinates'][1] ?? null;
				if (($p['countrycode'] ?? 'PH') !== 'PH' || !self::in_ph($lat, $lng)) {
					continue;
				}
				$title = trim((string) ($p['name'] ?? '')) ?: trim(($p['housenumber'] ?? '') . ' ' . ($p['street'] ?? ''));
				if ($title === '') {
					continue;
				}
				$parts = [];
				foreach (['street', 'locality', 'city', 'state'] as $k) {
					$v = trim((string) ($p[$k] ?? ''));
					if ($v !== '' && strcasecmp($v, $title) !== 0 && !in_array($v, $parts, true)) {
						$parts[] = $v;
					}
				}
				$sub = implode(', ', $parts);
				$dupe = mb_strtolower($title . '|' . $sub);
				if (isset($seen[$dupe])) {
					continue;
				}
				$seen[$dupe] = true;
				$places[] = ['name' => $title . ($sub !== '' ? ', ' . $sub : ''), 'title' => $title, 'sub' => $sub, 'kind' => (string) ($p['osm_value'] ?? ''), 'lat' => round((float) $lat, 6), 'lng' => round((float) $lng, 6)];
			}
			cache()->save($key, $places, 604800);   // 7 days
		} else {
			// Photon down: the (slower, rate-limited) Nominatim search instead, not cached here
			foreach ($this->search($q) as $r) {
				$bits = array_map('trim', explode(',', $r['name']));
				$title = array_shift($bits);
				$places[] = ['name' => $r['name'], 'title' => $title, 'sub' => implode(', ', array_slice($bits, 0, 4)), 'kind' => '', 'lat' => $r['lat'], 'lng' => $r['lng']];
			}
		}
		$out['places'] = $places;
		return $out;
	}

	// Places on earlier trips' routes, by how often they were used (at most 6)
	private function recent_places(string $q): array {
		$rows = $this->db->query("SELECT `route_points` FROM tbl_vrp_request WHERE `route_points` IS NOT NULL AND `route_points` <> '' AND `is_cancelled` = 0 ORDER BY `recid` DESC LIMIT 300")->getResultArray();
		// every typed word must be in the name ("landbank tagu" finds "Landbank, ..., Taguig")
		$words = array_filter(preg_split('/\s+/', mb_strtolower($q)));
		$found = [];
		foreach ($rows as $row) {
			foreach ((array) json_decode((string) $row['route_points'], true) as $p) {
				if (!is_array($p) || !self::in_ph($p['lat'] ?? null, $p['lng'] ?? null)) {
					continue;
				}
				$name = trim((string) ($p['name'] ?? ''));
				if ($name === '' || preg_match('/^Pinned place\b/i', $name)) {
					continue;   // a nameless map click: nothing to suggest
				}
				foreach ($words as $w) {
					if (mb_strpos(mb_strtolower($name), $w) === false) {
						continue 2;
					}
				}
				$k = mb_strtolower($name);
				if (!isset($found[$k])) {
					$bits = array_map('trim', explode(',', $name));
					$title = array_shift($bits);
					// the address without postcodes, "Philippines" or district names, at most 3 parts
					$bits = array_values(array_filter($bits, fn ($b) => $b !== '' && !preg_match('/^\d+$|^Philippines$|District/i', $b)));
					$found[$k] = ['name' => $name, 'title' => $title, 'sub' => implode(', ', array_slice($bits, 0, 3)), 'kind' => 'recent', 'lat' => round((float) $p['lat'], 6), 'lng' => round((float) $p['lng'], 6), 'uses' => 0];
				}
				$found[$k]['uses']++;
			}
		}
		usort($found, fn ($a, $b) => $b['uses'] <=> $a['uses']);
		return array_slice(array_values($found), 0, 6);
	}

	//ROAD ROUTE through the points in order: ['geometry' (encoded polyline), 'km', 'minutes',
	// 'legs' => [['km', 'min']]], or null when the router can't be reached
	public function route(array $points): ?array {
		if (count($points) < 2) {
			return null;
		}
		$coords = implode(';', array_map(fn ($p) => round((float) $p['lng'], 6) . ',' . round((float) $p['lat'], 6), $points));
		$key = 'vrp_route_' . md5($coords);
		$hit = cache($key);
		if (is_array($hit)) {
			return $hit;
		}
		$json = self::http_get(self::OSRM . $coords . '?overview=full&geometries=polyline&steps=false');
		if ($json === null || ($json['code'] ?? '') !== 'Ok' || empty($json['routes'][0])) {
			return null;
		}
		$r = $json['routes'][0];
		$out = [
			'geometry' => (string) $r['geometry'],
			'km' => round(($r['distance'] ?? 0) / 1000, 2),
			'minutes' => (int) round(($r['duration'] ?? 0) / 60),
			'legs' => array_map(fn ($l) => ['km' => round(($l['distance'] ?? 0) / 1000, 2), 'min' => (int) round(($l['duration'] ?? 0) / 60)], $r['legs'] ?? []),
		];
		cache()->save($key, $out, 2592000);   // 30 days: roads rarely change
		return $out;
	}

	// The places a scheduler posted (JSON [{name, lat, lng}]), checked: a list of 1..MAX_STOPS
	// points in the Philippines, or null when there is none / it is not valid
	public static function clean_points($json): ?array {
		$in = json_decode((string) $json, true);
		if (!is_array($in) || !$in) {
			return null;
		}
		$out = [];
		foreach (array_slice($in, 0, self::MAX_STOPS) as $p) {
			if (!is_array($p) || !self::in_ph($p['lat'] ?? null, $p['lng'] ?? null)) {
				return null;
			}
			$out[] = ['name' => mb_substr(trim((string) ($p['name'] ?? '')), 0, 200) ?: 'Pinned place', 'lat' => round((float) $p['lat'], 6), 'lng' => round((float) $p['lng'], 6)];
		}
		return $out;
	}

	// The whole trip: the office, the places, and the office again for a round trip
	public static function full_path(array $points, bool $return): array {
		$office = ['name' => self::OFFICE['name'], 'lat' => self::OFFICE['lat'], 'lng' => self::OFFICE['lng']];
		return array_merge([$office], $points, $return ? [$office] : []);
	}
}
