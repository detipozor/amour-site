/**
 * About: the philosophy lights up word by word as it rises through the screen (board About: q from 85% of the
 * screen over 70% of it; each word from 16% to full). CSS turns --q into each word's opacity.
 * With reduced motion, and on a screen taller than 1600 px (the whole phrase is in view at once), it is lit.
 */

import { onScroll, clamp, reduceMotion, scrollDriven, screenSize } from '@amour/motion';

const phrase = document.querySelector( '[data-ab-phrase]' );

// The browser runs it in step with the scroll where it can (pages.css); then only the lit cases are left here.
const lit = () => reduceMotion() || screenSize().vh > 1600;
if ( phrase && scrollDriven && lit() ) {
	phrase.style.setProperty( '--q', '1' );
} else if ( phrase && ! scrollDriven ) {
	onScroll( ( { vh } ) => {
		const q = reduceMotion() || vh > 1600 ? 1 : clamp( ( vh * 0.85 - phrase.getBoundingClientRect().top ) / ( vh * 0.7 ) );
		phrase.style.setProperty( '--q', q.toFixed( 4 ) );
	} );
}
