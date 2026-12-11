import { test, expect } from '@playwright/test';

// Decision 11.12 (HANDOFF, section 19): a picture made with AI from our photo shows a mark in its corner
// and says so at the end of its description (EU AI Act, article 50). Our own photos carry no mark.
const ESTATE = '/court-and-pool/';
const next = ( locator ) => locator.locator( 'xpath=following-sibling::*[1]' );

test.describe( 'pictures made with AI are marked', () => {
	test( 'the hotel pool after dark: the mark in its corner and at the end of its description', async ( { page } ) => {
		await page.goto( ESTATE );
		const pool = page.locator( '.am-es-pool__img--2' );
		await expect( pool ).toHaveAttribute( 'src', /the-pool-at-dusk-by-the-limestone/ );
		await expect( pool ).toHaveAttribute( 'alt', /^The hotel pool from above at dusk.* \(AI-modified photo\)$/ );
		await expect( next( pool ) ).toHaveClass( 'am-ai-mark' );
		await expect( next( pool ) ).toHaveAttribute( 'data-label', 'AI-modified photo' );
		expect( await next( pool ).evaluate( ( m ) => getComputedStyle( m, '::before' ).content ) ).toBe( '"AI-modified photo"' );
		await expect( next( pool ) ).toHaveAttribute( 'aria-hidden', 'true' );
	} );

	test( 'our own photo from the drone carries no mark', async ( { page } ) => {
		await page.goto( ESTATE );
		const drone = page.locator( '.am-es-pool__img--0' );
		await expect( drone ).not.toHaveAttribute( 'alt', /AI-modified/ );
		await expect( next( drone ) ).not.toHaveClass( 'am-ai-mark' );
	} );

	test( 'the mark shows only with the photo in view, and sits inside it', async ( { page } ) => {
		// Without motion the pool steps follow the pointer, as in estate.spec.js
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await page.goto( ESTATE );
		await page.locator( '.am-es-point' ).nth( 2 ).hover();
		await expect( page.locator( '[data-es-pool-pin]' ) ).toHaveAttribute( 'data-step', '2' );
		await expect( next( page.locator( '.am-es-pool__img--2' ) ) ).toHaveCSS( 'opacity', '1' );
		await expect( next( page.locator( '.am-es-pool__img--1' ) ) ).toHaveCSS( 'opacity', '0' );
		const photo = await page.locator( '.am-es-pool__photo' ).boundingBox();
		const mark = await next( page.locator( '.am-es-pool__img--2' ) ).boundingBox();
		expect( mark.x + mark.width ).toBeLessThanOrEqual( photo.x + photo.width );
		expect( mark.y + mark.height ).toBeLessThanOrEqual( photo.y + photo.height );
	} );

	for ( const path of [ '/about-us/', '/book/', '/rooms/', '/rooms/superior-queen-room/', '/villa-eudora/' ] ) {
		test( `${ path }: every mark sits in the corner of its own photo`, async ( { page } ) => {
			await page.goto( path );
			const loose = await page.locator( '.am-ai-mark' ).evaluateAll( ( marks ) =>
				marks.filter( ( m ) => m.offsetParent && m.offsetParent !== m.parentElement ).map( ( m ) => m.parentElement.className )
			);
			expect( loose ).toEqual( [] );
		} );
	}

	test( 'German and Polish pages translate the mark', async ( { page } ) => {
		await page.goto( '/de/tennisplatz-und-pool/' );
		await expect( next( page.locator( '.am-es-pool__img--2' ) ) ).toHaveAttribute( 'data-label', 'Mit KI verändertes Foto' );
		await expect( page.locator( '.am-es-pool__img--2' ) ).toHaveAttribute( 'alt', /^Der Hotelpool.* \(Mit KI verändertes Foto\)$/ );
		await page.goto( '/pl/' );
		await expect( page.locator( '.am-ai-mark' ).first() ).toHaveAttribute( 'data-label', 'Zdjęcie zmienione przez AI' );
	} );
} );
