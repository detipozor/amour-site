/**
 * Shared helpers for scroll-linked blocks: one scroll listener and one animation frame for all of them.
 * Blocks read the scroll position and write unitless CSS variables; CSS turns them into sizes and colours.
 */

export const reduceMotion = () => window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

export const clamp = ( v, min = 0, max = 1 ) => Math.max( min, Math.min( max, v ) );

/** The boards' soft curve: slow start, slow finish. */
export const smooth = ( v ) => v * v * ( 3 - 2 * v );

const listeners = new Set();
let queued = false;

/*
 * The screen height the blocks work with is the one CSS calls 100vh. On a phone the browser bar slides away while
 * the page scrolls: window.innerHeight changes then, 100vh does not. Pinned blocks are 100vh high in CSS, so their
 * scripts read the same height (measured on a hidden 100vh element after each resize), and nothing jumps when the
 * bar comes and goes.
 */
let probe = null;
let screen = { vw: 0, vh: 0 };
const measureScreen = () => {
	if ( ! probe ) {
		probe = document.createElement( 'div' );
		probe.setAttribute( 'aria-hidden', 'true' );
		probe.style.cssText = 'position:fixed;top:0;left:0;width:1px;height:100vh;visibility:hidden;pointer-events:none';
		document.body.appendChild( probe );
	}
	screen = { vw: window.innerWidth, vh: probe.offsetHeight || window.innerHeight };
};

let resized = true;

const run = () => {
	queued = false;
	if ( resized ) {
		resized = false;
		measureScreen();
	}
	const state = { y: window.scrollY, vh: screen.vh, vw: screen.vw };
	listeners.forEach( ( listener ) => listener( state ) );
};

const queue = () => {
	if ( ! queued ) {
		queued = true;
		requestAnimationFrame( run );
	}
};

window.addEventListener( 'scroll', queue, { passive: true } );
window.addEventListener( 'resize', () => {
	resized = true;
	queue();
} );

/** The screen as the blocks see it: { vw, vh } with vh as in CSS 100vh (see above). */
export const screenSize = () => {
	if ( ! screen.vh ) {
		measureScreen();
	}
	return screen;
};

/**
 * Call a function on every frame in which the page scrolled or resized (and once now).
 *
 * @param {Function} listener Receives { y, vh, vw }.
 * @return {Function} Stops listening.
 */
export const onScroll = ( listener ) => {
	listeners.add( listener );
	queue();
	return () => listeners.delete( listener );
};
