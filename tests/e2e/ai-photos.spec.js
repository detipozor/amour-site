import { test, expect } from '@playwright/test';

// Decision 11.12 (HANDOFF, section 19): a picture made with AI from our photo shows no mark on the picture
// (Kostiantyn asked to take it off everywhere); its description ends with the note for screen readers.
// Our own photos carry no note.
const ESTATE = '/court-and-pool/';

test.describe( 'pictures made with AI', () => {
	test( 'the hotel pool after dark: no mark on the picture, the note at the end of its description', async ( { page } ) => {
		await page.goto( ESTATE );
		const pool = page.locator( '.am-es-pool__img--2' );
		await expect( pool ).toHaveAttribute( 'src', /the-pool-at-dusk-by-the-limestone/ );
		await expect( pool ).toHaveAttribute( 'alt', /^The hotel pool from above at dusk.* \(AI-modified photo\)$/ );
		await expect( page.locator( '.am-ai-mark' ) ).toHaveCount( 0 );
		await expect( page.locator( 'main' ) ).not.toContainText( 'AI-modified photo' );
	} );

	test( 'our own photo from the drone carries no note', async ( { page } ) => {
		await page.goto( ESTATE );
		await expect( page.locator( '.am-es-pool__img--0' ) ).not.toHaveAttribute( 'alt', /AI-modified/ );
	} );

	for ( const path of [ '/', '/villa-eudora/', '/rooms/', '/rooms/superior-queen-room/', '/about-us/', '/book/' ] ) {
		test( `${ path }: no mark on any picture`, async ( { page } ) => {
			await page.goto( path );
			await expect( page.locator( '.am-ai-mark' ) ).toHaveCount( 0 );
			await expect( page.locator( 'body' ) ).not.toContainText( 'AI-modified photo' );
		} );
	}

	test( 'German and Polish descriptions translate the note', async ( { page } ) => {
		await page.goto( '/de/tennisplatz-und-pool/' );
		await expect( page.locator( '.am-es-pool__img--2' ) ).toHaveAttribute( 'alt', /^Der Hotelpool.* \(Mit KI verändertes Foto\)$/ );
		await page.goto( '/pl/' );
		await expect( page.locator( 'img[alt$="(Zdjęcie zmienione przez AI)"]' ).first() ).toBeAttached();
	} );
} );
