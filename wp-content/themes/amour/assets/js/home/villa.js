/**
 * Rooms → villa on the home page (board Main-v2 "rm" and Main-v2-b "vh2"; HANDOFF, section 6.7).
 *
 * 1. Rooms: the grid holds (sticky until 950 px of scroll have passed). From 250 px on, over 700 px, the grid
 *    fades, the villa card flies from its place to the middle of the screen at its own size, and "Room for" /
 *    "everyone" slide in on both sides (phone: above and below the card), with two labels under them.
 * 2. Villa: starts exactly there (it overlaps the end of the rooms block by one screen), pinned for 1100 px:
 *    the background turns from limestone to foam, the words part and fade, the arch opens to the whole screen
 *    (its top flattens), then the line, the button and the facts come up over a flat shade.
 *    Where it can, the browser runs this part with the scroll (home.css, animation-timeline: --vbg, --vg, --vt);
 *    the script gives it the card's size once per screen size. Elsewhere the script writes the three numbers.
 *    (Kostiantyn, 11.12: it came in jerks; the photo also starts loading while the rooms are still on screen,
 *    so no empty arch shows.)
 *
 * The arch only ever grows: grid card → middle → full screen, so both parts use the same card size.
 * Not pinned on short screens (under 480 px) and with reduced motion: the villa stands open.
 */

import { onScroll, clamp, smooth, reduceMotion, nearScreen, scrollDriven } from '@amour/motion';

const rooms = document.querySelector( '[data-rooms]' );
const villa = document.querySelector( '[data-home-villa]' );

if ( rooms && villa ) {
	const pin = rooms.querySelector( '[data-rooms-pin]' );
	const grid = pin.querySelector( '.am-rooms__in' );
	const fly = pin.querySelector( '[data-rooms-fly]' );
	const flyImg = fly?.querySelector( 'img' );
	const card = rooms.querySelector( '.am-unit--villa .am-unit__pic' );
	const vpin = villa.querySelector( '[data-villa-pin]' );
	const arch = villa.querySelector( '[data-villa-arch]' );
	const archImg = arch.querySelector( 'img' );
	const lerp = ( a, b, k ) => a + ( b - a ) * k;
	const px = ( v ) => `${ v.toFixed( 1 ) }px`;
	const words = ( root ) => ( {
		l: root.querySelector( '[data-vword="l"]' ),
		r: root.querySelector( '[data-vword="r"]' ),
		cl: root.querySelector( '[data-vcap="l"]' ),
		cr: root.querySelector( '[data-vcap="r"]' ),
	} );
	const roomWords = words( pin );
	const villaWords = words( vpin );

	const villaText = vpin.querySelector( '[data-villa-text]' );

	const clearStyles = () => {
		[ pin, grid, fly, flyImg, card, villa, vpin, villaText, arch, archImg, ...Object.values( roomWords ), ...Object.values( villaWords ) ]
			.filter( Boolean )
			.forEach( ( el ) => el.removeAttribute( 'style' ) );
		vpin.dataset.tone = 'dark'; // the open photo is under the header
		// The villa stands open: its numbers at 1 here, whatever the scroll timeline says.
		[ '--vbg', '--vg', '--vt' ].forEach( ( name ) => vpin.style.setProperty( name, '1' ) );
		lastSizes = '';
		shown = null;
		tone = null;
		textOn = null;
	};

	let pinned = null;
	let lastPinTop = '';
	let lastSizes = '';
	let loading = false;
	let shown = null;
	let tone = null;
	let textOn = null;
	const nearRooms = nearScreen( rooms );
	const nearVilla = nearScreen( villa );

	onScroll( ( { vh, vw } ) => {
		const want = ! reduceMotion() && vh >= 480;
		if ( want !== pinned ) {
			pinned = want;
			rooms.classList.toggle( 'is-pinned', pinned );
			villa.classList.toggle( 'is-pinned', pinned );
			if ( ! pinned ) {
				clearStyles();
				return;
			}
			[ '--vbg', '--vg', '--vt' ].forEach( ( name ) => vpin.style.removeProperty( name ) );
		}
		if ( ! pinned || ( ! nearRooms() && ! nearVilla() ) ) {
			return;
		}
		// The villa photo is lazy: once the rooms are near, load it, so the flying card and the arch are never empty.
		if ( ! loading ) {
			loading = true;
			[ flyImg, archImg ].filter( Boolean ).forEach( ( img ) => {
				// "auto" sizes (WordPress, for lazy images) take the width on screen, and the flying card has none
				// yet: the browser would size the photo to nothing. The written sizes go instead.
				img.sizes = img.sizes.replace( /^auto,\s*/, '' );
				img.loading = 'eager';
			} );
		}

		// Every size is read first, then the styles are written: a read after a write would make the browser
		// lay the page out again, several times a frame.
		const docW = document.documentElement.clientWidth;
		const Hin = pin.offsetHeight;
		const pinTop = `${ Math.round( vh - Hin ) }px`;
		if ( pinTop !== lastPinTop ) {
			lastPinTop = pinTop; // changes only with the screen size
			pin.style.setProperty( '--pin-top', pinTop );
		}
		const roomsTop = rooms.getBoundingClientRect().top;
		const inTop = pin.getBoundingClientRect().top;
		const st = card ? card.getBoundingClientRect() : null;
		const vTop = villa.getBoundingClientRect().top;

		// The villa card's size in the grid (both parts use it).
		const gut = clamp( vw * 0.04, 16, 56 );
		const phone = docW < 760;
		const cardW = phone ? docW - 2 * gut : ( Math.min( docW - 2 * gut, 1240 ) - 24 ) / 2;
		const cardH = phone ? ( cardW * 5 ) / 4 : vh < 760 ? cardW : ( cardW * 7 ) / 6;
		const wfs = phone ? Math.min( 44, docW * 0.11 ) : Math.max( 28, Math.min( 84, vh * 0.09, ( ( docW - cardW ) / 2 - gut - 32 ) / 6.6 ) );
		const capW = ( docW - cardW ) / 2 - gut - 28;
		const wordShift = phone ? cardH / 2 + wfs * 0.9 : 0;
		const capShift = wfs * 0.62 + 18;

		/* 1. Rooms */
		const rk = clamp( ( -roomsTop - ( Hin - vh ) - 250 ) / 700 );
		const fe = smooth( rk );
		grid.style.opacity = ( 1 - smooth( clamp( rk / 0.4 ) ) ).toFixed( 3 );

		if ( fly && card ) {
			card.style.opacity = rk > 0 ? '0' : '';
			fly.style.opacity = rk > 0 ? '1' : '0';
			if ( rk > 0 ) {
				fly.style.left = px( lerp( st.left, ( docW - cardW ) / 2, fe ) );
				fly.style.top = px( lerp( st.top, ( vh - cardH ) / 2, fe ) - inTop );
				fly.style.width = px( lerp( st.width, cardW, fe ) );
				fly.style.height = px( lerp( st.height, cardH, fe ) );
				flyImg.style.transform = `scale(${ ( 1 + 0.12 * fe ).toFixed( 4 ) })`;
			}
		}

		const wo = smooth( clamp( ( rk - 0.6 ) / 0.4 ) );
		const slide = 80 * ( 1 - wo );
		const placeRoomWord = ( el, top, x ) => {
			el.style.top = px( top );
			el.style.fontSize = px( wfs );
			el.style.opacity = wo.toFixed( 3 );
			el.style.transform = `translate(${ x.toFixed( 0 ) }px, -50%)`;
		};
		placeRoomWord( roomWords.l, vh / 2 - inTop - wordShift, -slide );
		placeRoomWord( roomWords.r, vh / 2 - inTop + wordShift, slide );
		[ [ roomWords.cl, -slide ], [ roomWords.cr, slide ] ].forEach( ( [ el, x ] ) => {
			el.style.top = px( vh / 2 - inTop + capShift );
			el.style.maxWidth = px( capW );
			el.style.opacity = wo.toFixed( 3 );
			el.style.transform = `translateX(${ x.toFixed( 0 ) }px)`;
		} );

		/* 2. Villa. Its look comes from CSS (home.css, "Villa"): the sizes here, once per screen size, ... */
		const sizes = [ cardW, cardH, wfs, wordShift, capShift, capW ].map( ( v ) => v.toFixed( 1 ) ).join( '|' );
		if ( sizes !== lastSizes ) {
			lastSizes = sizes;
			const set = ( name, value ) => vpin.style.setProperty( name, value );
			set( '--card-w', px( cardW ) );
			set( '--card-h', px( cardH ) );
			set( '--arch-k', ( cardW / 1998 ).toFixed( 4 ) ); // the card's 999 px arch, as the browser fits it
			set( '--wfs', px( wfs ) );
			set( '--word-shift', px( wordShift ) );
			set( '--cap-shift', px( capShift ) );
			set( '--cap-w', px( capW ) );
		}
		// ... and the three numbers, where the browser cannot run them with the scroll.
		const vk = clamp( -vTop / 1100 );
		const vg = smooth( clamp( ( vk - 0.12 ) / 0.55 ) );
		const vt = smooth( clamp( ( vk - 0.72 ) / 0.2 ) );
		if ( ! scrollDriven ) {
			villa.style.setProperty( '--vbg', smooth( clamp( vk / 0.3 ) ).toFixed( 4 ) );
			villa.style.setProperty( '--vg', vg.toFixed( 4 ) );
			villa.style.setProperty( '--vt', vt.toFixed( 4 ) );
		}

		// Written only when they change: the villa shows once it covers the rooms, the header turns light over the
		// photo, and the button takes clicks once it is there.
		if ( shown !== vTop <= 1 ) {
			shown = vTop <= 1;
			vpin.style.visibility = shown ? 'visible' : 'hidden';
		}
		if ( tone !== vg > 0.6 ) {
			tone = vg > 0.6;
			vpin.dataset.tone = tone ? 'dark' : 'light';
		}
		if ( textOn !== vt > 0.5 ) {
			textOn = vt > 0.5;
			villaText.style.pointerEvents = textOn ? 'auto' : 'none';
		}
	} );
}
