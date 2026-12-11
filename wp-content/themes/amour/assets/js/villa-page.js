/**
 * The villa page, on top of the room page (gen_villa.py: extraIn, the #events reveal).
 *
 * 1. Five bedrooms: the heading and the cards come up one after another once in view. Where the row scrolls
 *    sideways (tablets, phones), the keyboard can reach it and scroll it with the arrows.
 * 2. Weddings and gatherings: once in view the heading rises line by line, the text fades up,
 *    the arch opens from the bottom.
 * With reduced motion everything stands.
 */

import { reduceMotion } from '@amour/motion';

const once = ( el, margin ) => {
	if ( ! el || reduceMotion() ) {
		return;
	}
	el.classList.add( 'is-ready' );
	const seen = new IntersectionObserver(
		( [ entry ] ) => {
			if ( entry.isIntersecting ) {
				el.classList.add( 'is-in' );
				seen.disconnect();
			}
		},
		{ rootMargin: `0px 0px ${ margin } 0px` }
	);
	seen.observe( el );
};

once( document.querySelector( '[data-villa-beds]' ), '-20%' );

const beds = document.querySelector( '[data-villa-beds-list]' );
if ( beds ) {
	const reach = () => {
		if ( beds.scrollWidth > beds.clientWidth + 1 ) {
			beds.tabIndex = 0;
		} else {
			beds.removeAttribute( 'tabindex' );
		}
	};
	reach();
	window.addEventListener( 'resize', reach );
}
once( document.querySelector( '[data-villa-events]' ), '-30%' );
