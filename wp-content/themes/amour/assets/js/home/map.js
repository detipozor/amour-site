/**
 * The map on the home page (board Main-v2-b, renderVals: "Home map", gi, gPins, gc, gTabs).
 * Pinned for 2300 px (gp from 0 to 1):
 *   20–440 px  the opening (--mi from 0 to 1): the photos of places fold into the island, the paper over the map
 *              thins away and the camera draws back onto the whole island (Kostiantyn, 11.12: smoother and longer
 *              than the board's 250 px, no clouds). Where it can, the browser runs it with the scroll (home.css,
 *              animation-timeline); elsewhere this script writes --mi.
 *   gp < 0.30  view 0, the whole island;  < 0.52  view 1, the hotel;  < 0.72  view 2, the villa;  else  view 3, day trips.
 * The camera glides between views with a CSS transition.
 * Day trips: pointing at, focusing or tapping a place draws the road there and tells about it in the card.
 * Phone: closer views and short labels; tablets: short labels, the places fitted beside the card. Not pinned with reduced motion or on short screens: the tabs switch views.
 */

import { onScroll, clamp, smooth, reduceMotion, screenSize, nearScreen, scrollDriven } from '@amour/motion';

const map = document.querySelector( '[data-map]' );

if ( map ) {
	const data = JSON.parse( map.querySelector( '[data-map-data]' ).textContent );
	const frame = map.querySelector( '[data-map-frame]' );
	const canvas = map.querySelector( '[data-map-canvas]' );
	const intro = map.querySelector( '[data-map-intro]' );
	const figs = [ ...intro.querySelectorAll( '[data-fig]' ) ];
	const card = map.querySelector( '[data-map-card]' );
	const cardBody = card.querySelector( '[data-card-body]' );
	const cardField = ( name ) => card.querySelector( `[data-card="${ name }"]` );
	const cardPics = [ ...card.querySelectorAll( '[data-card-pics] img' ) ];
	const tabs = [ ...map.querySelectorAll( '.am-map__tab' ) ];
	const pins = [ ...map.querySelectorAll( '.am-pin' ) ];
	const villa = pins.find( ( pin ) => pin.dataset.kind === 'villa' );
	const roads = [ ...map.querySelectorAll( '.am-road-on' ) ];

	// Camera views: focus point (% of the map) and zoom. The hotel and the villa views look at their own pins,
	// wherever the admin puts them (the places are where Google Maps has them: bin/map-places.py); a phone looks
	// closer and a little off the pin, so the label and the card both fit.
	const spot = ( pin, or ) => ( pin ? { x: parseFloat( pin.style.left ), y: parseFloat( pin.style.top ) } : or );
	const hotelAt = spot( pins.find( ( pin ) => pin.dataset.kind === 'hotel' ), { x: 26.35, y: 33.51 } );
	const villaAt = spot( villa, hotelAt );
	const VIEWS = [ { fx: 44, fy: 52, z: 1.18 }, { fx: hotelAt.x, fy: hotelAt.y, z: 7 }, { fx: villaAt.x, fy: villaAt.y, z: 7 }, { fx: 35, fy: 36, z: 2.1 } ];
	const VIEWS_PHONE = [ { fx: 33, fy: 38, z: 2.1 }, { fx: hotelAt.x + 0.07, fy: hotelAt.y - 0.22, z: 16 }, { fx: villaAt.x - 0.05, fy: villaAt.y + 0.15, z: 16 }, { fx: 29, fy: 36, z: 3.3 } ];
	// The opening runs between these two points of the pinned scroll, in px.
	const INTRO = [ 20, 440 ];
	// Opening photos: left, top, width, shape (board Main-v2-b).
	const FIGS = [
		[ '16%', '32%', 'min(19vw, 280px)', '4 / 5' ],
		[ '85%', '27%', 'min(15vw, 220px)', '3 / 4' ],
		[ '84%', '77%', 'min(16vw, 240px)', '4 / 5' ],
		[ '18%', '78%', 'min(18vw, 260px)', '4 / 3' ],
		[ '62%', '89%', 'min(11vw, 160px)', '1 / 1' ],
		[ '38%', '13%', 'min(10vw, 150px)', '1 / 1' ],
	];
	const FIGS_PHONE = [
		[ '27%', '22%', '42vw', '4 / 5' ],
		[ '73%', '24%', '38vw', '3 / 4' ],
		[ '27%', '78%', '40vw', '4 / 5' ],
		[ '73%', '76%', '42vw', '4 / 5' ],
	];
	const TAB_AT = [ 0, 880, 1380, 1880 ]; // where each view opens, in px of the pinned scroll
	const RANGE = [ [ 0.3, 0.52 ], [ 0.52, 0.72 ], [ 0.72, 1 ] ];

	let pinned = null;
	let phone = false;
	let compact = false; // phones and tablets: short labels for day trips

	/*
	 * Tablets (760–1100 px) are not on the boards. There the camera fits the places of views 1–3 into the part
	 * of the screen the card leaves free: above the card on a tall screen, left of it on a wide one.
	 * Label widths are estimated from their length (13 px type), so nothing is measured while scrolling.
	 */
	const fits = new Map();
	const spotsOf = ( k ) =>
		pins
			.filter( ( pin ) => pin.dataset.kind === 'hotel' || ( k === 3 ? pin.dataset.trip !== undefined : pin === villa ) )
			.map( ( pin ) => {
				const hotel = pin.dataset.kind === 'hotel';
				const text = hotel || pin === villa ? pin.dataset.label : pin.dataset.short;
				return {
					x: parseFloat( pin.style.left ),
					y: parseFloat( pin.style.top ),
					w: text.length * 7 + 36,
					row: hotel ? k === 3 : pin === villa || pin.dataset.dirPhone === 'row',
				};
			} );
	const fitView = ( k, fw, fh ) => {
		const key = `${ k }:${ fw }:${ fh }`;
		if ( ! fits.has( key ) ) {
			const gut = clamp( fw * 0.04, 16, 56 );
			const box = fh > fw
				? { l: gut, r: fw - gut, t: 96, b: fh - 140 - Math.min( 196, fh * 0.21 ) - 310 }
				: { l: gut, r: fw - gut - Math.min( 368, fw * 0.36 ) - 24, t: 96, b: fh - 130 };
			const spots = spotsOf( k );
			const extent = ( z ) => {
				const kx = ( fw * z ) / 100;
				const ky = ( ( fw * 1029 ) / 2400 ) * z / 100;
				const e = { kx, ky, l: Infinity, r: -Infinity, t: Infinity, b: -Infinity };
				spots.forEach( ( s ) => {
					e.l = Math.min( e.l, s.x * kx - ( s.row ? 12 : s.w ) );
					e.r = Math.max( e.r, s.x * kx + ( s.row ? s.w : 12 ) );
					e.t = Math.min( e.t, s.y * ky - 20 );
					e.b = Math.max( e.b, s.y * ky + 20 );
				} );
				return e;
			};
			let z = k === 3 ? 4 : VIEWS[ k ].z;
			let e = extent( z );
			while ( k === 3 && z > 1 && ( e.r - e.l > box.r - box.l || e.b - e.t > box.b - box.t ) ) {
				z -= 0.05;
				e = extent( z );
			}
			fits.set( key, {
				fx: ( fw / 2 + ( e.l + e.r ) / 2 - ( box.l + box.r ) / 2 ) / e.kx,
				fy: ( fh / 2 + ( e.t + e.b ) / 2 - ( box.t + box.b ) / 2 ) / e.ky,
				z: Number( z.toFixed( 2 ) ),
			} );
		}
		return fits.get( key );
	};
	let manualStep = 0;
	let step = 0;
	let trip = -1;
	let gp = 0;
	let cardKey = null;

	const setCard = () => {
		const key = `${ step }:${ step === 3 ? trip : -1 }:${ phone }`;
		if ( key === cardKey ) {
			return;
		}
		cardKey = key;
		const view = data.views[ step ];
		let c = { ...view, text: phone && view.textPhone ? view.textPhone : view.text, wantsPhoto: !! view.photo };
		if ( step === 3 && trip >= 0 && data.trips[ trip ] ) {
			const t = data.trips[ trip ];
			c = { eyebrow: data.strings.trip, title: t.title, meta: t.meta, text: t.text, photo: t.photo, link: data.strings.tripLink, href: data.strings.tripHref, wantsPhoto: true };
		}
		cardField( 'eyebrow' ).textContent = c.eyebrow;
		cardField( 'title' ).textContent = c.title;
		cardField( 'meta' ).textContent = c.meta;
		cardField( 'text' ).textContent = c.text;
		const link = cardField( 'link' );
		link.textContent = c.link;
		link.href = c.href;
		link.hidden = ! c.link;
		cardPics.forEach( ( img ) => img.classList.toggle( 'is-on', Number( img.dataset.photo ) === c.photo ) );
		card.classList.toggle( 'has-photo', !! c.wantsPhoto );
		card.classList.toggle( 'no-photo', !! c.wantsPhoto && ! c.photo );
		cardBody.classList.remove( 'is-new' );
		void cardBody.offsetWidth; // restart the fade
		cardBody.classList.add( 'is-new' );
	};

	const setPins = () => {
		pins.forEach( ( pin ) => {
			const kind = pin.dataset.kind;
			const i = pin.dataset.trip === undefined ? -1 : Number( pin.dataset.trip );
			const shown = kind === 'hotel' || ( kind === 'villa' ? step === 1 || step === 2 : step === 3 );
			const on = kind === 'hotel' ? step !== 2 && ! ( step === 3 && trip >= 0 ) : kind === 'villa' ? step === 2 : step === 3 && trip === i;
			let side = compact ? pin.dataset.dirPhone : pin.dataset.dir;
			if ( kind === 'villa' ) {
				side = 'row';
			} else if ( kind === 'hotel' ) {
				side = step === 1 || step === 2 ? 'row-reverse' : 'row';
			}
			let label = compact && kind === 'trip' ? pin.dataset.short : pin.dataset.label;
			if ( kind === 'hotel' && step === 0 && villa ) {
				// Both names on one label; on a phone in two lines, so it stays on the screen.
				label = `${ pin.dataset.label }${ phone ? '\n' : ' · ' }${ villa.dataset.label }`;
			}
			pin.dataset.side = side;
			const text = pin.querySelector( '.am-pin__label' );
			if ( text.textContent !== label ) {
				text.textContent = label;
			}
			pin.classList.toggle( 'is-shown', shown );
			pin.classList.toggle( 'is-on', on );
			if ( kind === 'trip' ) {
				pin.tabIndex = shown ? 0 : -1;
			}
			pin.setAttribute( 'aria-hidden', shown ? 'false' : 'true' );
		} );
		roads.forEach( ( road ) => road.classList.toggle( 'is-on', step === 3 && Number( road.dataset.road ) === trip ) );
	};

	let placedTable = null;
	/*
	 * The opening. The photos are placed once per layout (phone or not) with the way to the middle of the screen
	 * (--gx, --gy); CSS moves them, thins the paper and draws the camera back, all from --mi.
	 */
	const setIntro = ( mi, isIntro ) => {
		map.classList.toggle( 'is-intro', isIntro );
		const table = phone ? FIGS_PHONE : FIGS;
		if ( table !== placedTable ) {
			placedTable = table;
			figs.forEach( ( fig, i ) => {
				const q = table[ i ];
				fig.style.display = q ? '' : 'none';
				if ( q ) {
					fig.style.left = q[ 0 ];
					fig.style.top = q[ 1 ];
					fig.style.width = q[ 2 ];
					fig.firstElementChild.style.aspectRatio = q[ 3 ];
					fig.style.setProperty( '--gx', ( 50 - parseFloat( q[ 0 ] ) ).toFixed( 1 ) );
					fig.style.setProperty( '--gy', ( 50 - parseFloat( q[ 1 ] ) ).toFixed( 1 ) );
				}
			} );
		}
		if ( ! scrollDriven ) {
			map.style.setProperty( '--mi', mi.toFixed( 4 ) );
		}
	};

	const update = ( { vh, vw } ) => {
		const want = ! reduceMotion() && vh >= 480;
		if ( want !== pinned ) {
			pinned = want;
			map.classList.toggle( 'is-pinned', pinned );
		}
		phone = vw <= 760; // as the CSS: max-width 760px
		compact = vw < 1100;

		let gk = 1;
		let mi = 1;
		let isIntro = false;
		if ( pinned ) {
			const top = map.getBoundingClientRect().top;
			gk = smooth( clamp( ( vh - top ) / vh ) );
			gp = clamp( -top / 2300 );
			step = gp < 0.3 ? 0 : gp < 0.52 ? 1 : gp < 0.72 ? 2 : 3;
			isIntro = -top < INTRO[ 1 ];
			mi = smooth( clamp( ( -top - INTRO[ 0 ] ) / ( INTRO[ 1 ] - INTRO[ 0 ] ) ) );
		} else {
			step = manualStep;
		}

		frame.style.setProperty( '--gk', gk.toFixed( 4 ) );
		const view = compact && ! phone && step > 0 ? fitView( step, vw, vh ) : ( phone ? VIEWS_PHONE : VIEWS )[ step ];
		canvas.style.setProperty( '--fx', view.fx );
		canvas.style.setProperty( '--fy', view.fy );
		canvas.style.setProperty( '--z', view.z );
		canvas.style.setProperty( '--far-o', step === 0 || step === 3 ? '1' : '0' );

		map.classList.toggle( 'is-trips', step === 3 );
		map.classList.toggle( 'is-hint', pinned && step === 0 && ! isIntro && ! phone );
		setIntro( mi, isIntro );

		setPins();
		setCard();
		tabs.forEach( ( tab, j ) => {
			const k = j + 1;
			tab.setAttribute( 'aria-selected', String( step === k ) );
			tab.tabIndex = step === k || ( step === 0 && j === 0 ) ? 0 : -1;
			const fill = pinned ? clamp( ( gp - RANGE[ j ][ 0 ] ) / ( RANGE[ j ][ 1 ] - RANGE[ j ][ 0 ] ) ) : step === k ? 1 : 0;
			tab.style.setProperty( '--fill', fill.toFixed( 3 ) );
		} );
	};

	let last = screenSize();
	// Far from the screen the map waits: no sizes read, no styles written while another block scrolls.
	const near = nearScreen( map );
	let drawn = false;
	onScroll( ( state ) => {
		last = state;
		if ( near() || ! drawn ) {
			drawn = true;
			update( state );
		}
	} );

	/* Day trips: the place under the pointer, in focus or tapped */
	pins.filter( ( pin ) => pin.dataset.trip !== undefined ).forEach( ( pin ) => {
		const choose = () => {
			trip = Number( pin.dataset.trip );
			update( last );
		};
		[ 'mouseenter', 'focus', 'click' ].forEach( ( type ) => pin.addEventListener( type, choose ) );
	} );

	/* Tabs: scroll to where the view opens (pinned) or switch the view (not pinned); arrows move between tabs */
	const go = ( k ) => {
		if ( pinned ) {
			const top = map.getBoundingClientRect().top + window.scrollY + TAB_AT[ k ] + 30;
			window.scrollTo( { top, behavior: reduceMotion() ? 'auto' : 'smooth' } );
		} else {
			manualStep = k;
			update( last );
		}
	};
	tabs.forEach( ( tab, j ) => {
		tab.addEventListener( 'click', () => go( j + 1 ) );
		tab.addEventListener( 'keydown', ( event ) => {
			const move = { ArrowRight: 1, ArrowLeft: -1 }[ event.key ];
			if ( move ) {
				event.preventDefault();
				const next = tabs[ ( j + move + tabs.length ) % tabs.length ];
				next.focus();
				next.click();
			}
		} );
	} );
}
