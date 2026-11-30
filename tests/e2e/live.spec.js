import { test, expect } from '@playwright/test';
import { PAGES, PAGES_DE, PAGES_PL } from './pages.js';

/*
 * The site as guests will see it on the live site: a second local copy with WP_ENVIRONMENT_TYPE production
 * (npm run wp:live, port 8889; WP_LIVE_URL for another copy). An empty field shows nothing there (decision 19.11,
 * HANDOFF section 19), so no sentence may break around it.
 */
const LIVE = process.env.WP_LIVE_URL || 'http://localhost:8889';
const ALL = [ ...PAGES, ...PAGES_DE, ...PAGES_PL ];
const THANKS = [ '/thank-you/', '/de/danke/', '/pl/dziekujemy/' ];

// What is left of a sentence when the value in it is empty: "and , your hosts", "within .", "Last updated:".
const BROKEN = /\s[,.;:!?](\s|$)|\b(and|und|i)\s*,|:\s*$|\(\s*\)/u;
// Placeholders the templates write for an empty field; the live site never shows them.
const TEMPLATE_MARKS = [ '[Name]', '[date]', '[photo]', '[price]', '[24 hours]', '[dates · nights]', 'Draft:', '[A real review' ];

test.use( { baseURL: LIVE } );

test.beforeAll( async ( { request } ) => {
	const up = await request.get( LIVE + '/', { timeout: 5000 } ).then( ( r ) => r.ok(), () => false );
	test.skip( ! up && ! process.env.CI, 'Start the live copy first: npm run wp:live' );
} );

const lines = async ( page ) => ( await page.locator( 'body' ).innerText() ).split( '\n' ).map( ( l ) => l.trim() ).filter( Boolean );

test.describe( 'the live site (WP_ENVIRONMENT_TYPE production)', () => {
	for ( const path of ALL ) {
		test( `${ path }: open to search engines (but a thank-you page), no test marks, no broken sentences`, async ( { page } ) => {
			await page.goto( path );
			const robots = page.locator( 'meta[name="robots"]' );
			if ( THANKS.includes( path ) ) {
				await expect( robots ).toHaveAttribute( 'content', /noindex/ );
			} else if ( await robots.count() ) {
				await expect( robots ).not.toHaveAttribute( 'content', /noindex/ );
			}
			const broken = ( await lines( page ) ).filter( ( line ) => BROKEN.test( line ) || TEMPLATE_MARKS.some( ( mark ) => line.includes( mark ) ) );
			expect( broken ).toEqual( [] );
		} );
	}

	test( 'the thank-you page without a name says a plain thank you', async ( { page } ) => {
		for ( const [ path, title ] of [ [ '/thank-you/', 'Thank you' ], [ '/de/danke/', 'Vielen Dank' ], [ '/pl/dziekujemy/', 'Dziękujemy' ] ] ) {
			await page.goto( path );
			await expect( page.locator( 'h1' ), path ).toHaveText( title );
		}
	} );

	test( 'without an engine the booking shows what fits, without prices, and Select leads to the contact page', async ( { page } ) => {
		await page.goto( '/book/' );
		await expect( page.locator( '[data-bk-test]' ) ).toHaveCount( 0 );
		await page.getByRole( 'button', { name: /Arrive/ } ).click();
		const shown = page.locator( '[data-bk-month-name]' );
		for ( let i = 0; i < 36 && ( await shown.textContent() ) !== 'May 2027'; i++ ) {
			await page.getByRole( 'button', { name: 'Next month' } ).click();
		}
		await page.locator( `[data-day="${ Date.UTC( 2027, 4, 15 ) }"]` ).click();
		await page.locator( `[data-day="${ Date.UTC( 2027, 4, 22 ) }"]` ).click();
		const units = page.locator( '[data-bk-unit]:visible' );
		await expect( units.locator( 'h2' ) ).toHaveText( [ 'Standard Queen Room', 'Deluxe Queen Room', 'Superior Queen Room', 'Villa Eudora' ] );
		for ( const line of await lines( page ) ) {
			expect( line ).not.toMatch( BROKEN );
			expect( line ).not.toContain( '[price]' );
		}
		await units.first().getByRole( 'button', { name: 'Select' } ).click();
		await expect( page ).toHaveURL( /\/contacts\/$/ );
	} );
} );

// Before the launch (HANDOFF, section 17, week 8): every placeholder in square brackets is filled in the admin.
// It fails until the questionnaire is answered, so it runs only when asked: LAUNCH=1 npx playwright test live
test( 'before the launch: no placeholder in square brackets is left', async ( { page } ) => {
	test.skip( ! process.env.LAUNCH, 'Runs before the launch: LAUNCH=1 npx playwright test live' );
	test.setTimeout( 180_000 ); // every page in three languages, so the list comes in one piece
	const left = [];
	for ( const path of ALL ) {
		await page.goto( path );
		const text = await page.locator( 'body' ).innerText();
		for ( const [ mark ] of text.matchAll( /\[[^\]\n]{1,80}\]/g ) ) {
			left.push( `${ path }: ${ mark }` );
		}
	}
	expect( [ ...new Set( left ) ] ).toEqual( [] );
} );
