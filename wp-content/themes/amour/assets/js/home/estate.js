/**
 * The estate (board Main-v2, renderVals: r = smooth((vh - top) / vh)): the photo grows to the full width,
 * its rounded top flattens and the heading rises 40 px. With reduced motion it stands at full width.
 */

import { onScroll, clamp, smooth, reduceMotion, scrollDriven } from '@amour/motion';

const block = document.querySelector( '[data-estate]' );

// The browser runs it in step with the scroll where it can (home.css); then only reduced motion is left here.
if ( block && ( ! scrollDriven || reduceMotion() ) ) {
	onScroll( ( { vh } ) => {
		const r = reduceMotion() ? 1 : smooth( clamp( ( vh - block.getBoundingClientRect().top ) / vh ) );
		block.style.setProperty( '--r', r.toFixed( 4 ) );
	} );
}
