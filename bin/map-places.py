#!/usr/bin/env python3
"""Places on the relief map of Crete, from their real coordinates (Kostiantyn, 11.12: "every point exactly where
Google Maps has it"). Writes x, y and the road from the hotel into wp-content/plugins/amour-core/data/home-map.json;
the seed (wp amour seed) takes them from there for the home page, the room and villa pages and the Crete guide.

The map (assets/maps/crete-relief.svg, 2400 × 1029, board Main-v2-b) spans lon 23.40–26.40 and lat 34.75–35.80,
straight lines both ways: x = (lon − 23.40) × 800, y = (35.80 − lat) × 980.

Coordinates: the place pin on Google Maps (the !3d…!4d… part of its address), checked 11.12.2026.
Roads: the driving route from the hotel on OpenStreetMap (the public OSRM router), fetched once when this script
runs; the site itself calls nothing. Run it again after moving a place:
    python3 bin/map-places.py            (then npm run wp:reset, or wp amour seed on a fresh copy)
"""

import json
import math
import pathlib
import subprocess

ROOT = pathlib.Path(__file__).resolve().parent.parent
DATA = ROOT / 'wp-content/plugins/amour-core/data/home-map.json'

# name in home-map.json → (lat, lon, what Google Maps calls it)
PLACES = {
	'Amour Relax Hotel': (35.4481567, 24.1904413, 'Amour Relax Hotel (the link in Hotel settings → Google Maps)'),
	'Villa Eudora': (35.4469828, 24.1996608, 'Eudora Luxury Stone villa Close to the beach'),
	'Almyrida beach': (35.4493532, 24.2008014, 'Paralia Almirida'),
	'Chania airport': (35.5398097, 24.1404043, 'Chania International Airport Ioannis Daskalogiannis'),
	'Georgioupoli beach': (35.3639226, 24.2618681, 'Paralia Georgioupolis'),
	'Heraklion airport': (35.3395461, 25.1760645, 'Heraklion International Airport Nikos Kazantzakis'),
	'Seitan Limania': (35.5518383, 24.1934281, 'Seitan Limania'),
	'Chania old harbour': (35.5171655, 24.0175654, 'Venetian Harbour, Chania'),
	'Samaria Gorge': (35.3082106, 23.9181712, 'Parking Samaria Gorge (Xyloskalo, the start of the walk)'),
	'Lake Kournas': (35.3303832, 24.2761982, 'Lake Kournas'),
	'Rethymno old town': (35.3695613, 24.472755, 'Old Town, Rethymno'),
	'Arkadi Monastery': (35.3098879, 24.6290416, 'Arkadi Monastery'),
}

W, H = 2400, 1029


def xy( lat, lon ):
	return ( lon - 23.40 ) * 800, ( 35.80 - lat ) * 980


def simplify( points, tolerance ):
	"""Ramer–Douglas–Peucker: drops the points that move the line by less than the tolerance (in map pixels)."""
	if len( points ) < 3:
		return points
	( ax, ay ), ( bx, by ) = points[0], points[-1]
	dx, dy = bx - ax, by - ay
	length = math.hypot( dx, dy ) or 1e-9
	far, index = 0.0, 0
	for i, ( px, py ) in enumerate( points[1:-1], 1 ):
		d = abs( dy * px - dx * py + bx * ay - by * ax ) / length
		if d > far:
			far, index = d, i
	if far <= tolerance:
		return [ points[0], points[-1] ]
	return simplify( points[: index + 1 ], tolerance )[:-1] + simplify( points[index:], tolerance )


def road( start, end ):
	url = 'https://router.project-osrm.org/route/v1/driving/{:.6f},{:.6f};{:.6f},{:.6f}?overview=full&geometries=geojson'.format(
		start[1], start[0], end[1], end[0]
	)
	# curl, not urllib: the Python that comes with the Mac cannot talk to the router's TLS.
	answer = json.loads( subprocess.run( [ 'curl', '-sS', '--max-time', '30', '-A', 'amour-site-map-build', url ], check=True, capture_output=True, text=True ).stdout )
	if answer.get( 'code' ) != 'Ok':
		raise SystemExit( f'No road to {end}: {answer.get( "code" )}' )
	route = answer['routes'][0]
	points = [ xy( lat, lon ) for lon, lat in route['geometry']['coordinates'] ]
	points = simplify( points, 0.3 )
	path = 'M' + ' L'.join( f'{x:.1f} {y:.1f}' for x, y in points )
	return path, route['distance'] / 1000, route['duration'] / 60, len( points )


def main():
	data = json.loads( DATA.read_text( encoding='utf-8' ) )
	hotel = PLACES['Amour Relax Hotel']
	for place in data['places'] + data['special']:
		lat, lon, _ = PLACES[place['name']]
		x, y = xy( lat, lon )
		place['x'], place['y'] = round( x / W * 100, 3 ), round( y / H * 100, 3 )
		if place.get( 'route' ):
			place['route'], km, minutes, count = road( hotel, ( lat, lon ) )
			print( f"{place['name']}: {km:.1f} km, {minutes:.0f} min by the router, {count} points; the card says {place.get( 'meta', '' )}" )
		else:
			print( f"{place['name']}: {place['x']}%, {place['y']}%" )
	DATA.write_text( json.dumps( data, ensure_ascii=False, indent=1 ) + '\n', encoding='utf-8' )


if __name__ == '__main__':
	main()
