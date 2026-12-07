/**
 * Shared helpers for scroll-linked blocks: one scroll listener and one animation frame for all of them.
 * Blocks read the scroll position and write unitless CSS variables; CSS turns them into sizes and colours.
 */

export const reduceMotion = () => window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

export const clamp = ( v, min = 0, max = 1 ) => Math.max( min, Math.min( max, v ) );

/**
 * The browser runs scroll-linked CSS animations itself (animation-timeline): then CSS moves the simple effects in
 * the same frame as the scroll, and a phone never sees them a frame late. The scripts then only set the final
 * state for reduced motion. The same test as @supports in the CSS.
 */
export const scrollDriven = typeof CSS !== 'undefined' && CSS.supports( 'animation-timeline: view()' ) && CSS.supports( 'animation-range: entry 0% entry 10vh' );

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

/**
 * Whether an element is on the screen or within one screen of it, kept by an IntersectionObserver. A block far
 * away skips its work on scroll, so it neither reads sizes (which makes the browser lay the page out again) nor
 * writes styles while the visitor scrolls another block.
 *
 * @param {Element} el The block.
 * @return {Function} Returns true while the block is near.
 */
export const nearScreen = ( el ) => {
	let near = true;
	new IntersectionObserver( ( entries ) => {
		const was = near;
		near = entries[ entries.length - 1 ].isIntersecting;
		// A jump (a link to the block, a fast flick) can land before the observer knows: draw it now.
		if ( near && ! was ) {
			queue();
		}
	}, { rootMargin: '100% 0px' } ).observe( el );
	return () => near;
};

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
