import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const VILLA = '/villa-eudora/';
const axe = async ( page ) => {
	const results = await new AxeBuilder( { page } ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] ).analyze();
	return results.violations.filter( ( v ) => [ 'serious', 'critical' ].includes( v.impact ) ).map( ( v ) => `${ v.id }: ${ v.help } (${ v.nodes.length })` );
};

test.describe( 'villa page (HANDOFF, section 6 "Вилла"; boards Villa-v2, Villa-v2-b)', () => {
	test( 'the room page in the villa colours: Eudora, seven photos, the house with its own stay rules', async ( { page } ) => {
		await page.goto( VILLA );
		await expect( page.locator( 'html' ) ).toHaveAttribute( 'data-theme', 'eudora' );
		await expect( page.locator( 'h1' ) ).toHaveText( 'Eudora' );
		await expect( page.locator( '.am-room__kicker' ) ).toHaveText( 'Villa · Almyrida' );
		await expect( page.locator( '.am-room__meta' ) ).toHaveText( '5 bedrooms · up to 11 guests · private pool · 256 m²' );
		await expect( page.locator( '[data-room-fig]' ) ).toHaveCount( 7 );
		expect( await page.locator( '[data-room-stage]' ).evaluate( ( el ) => getComputedStyle( el ).backgroundColor ) ).toMatch( /^(rgb\(31, 58, 71\)|color\(srgb 0\.121\d* 0\.227\d* 0\.278\d*\))$/ );

		await expect( page.getByRole( 'heading', { level: 2, name: 'The house', exact: true } ) ).toBeVisible();
		await expect( page.locator( '.am-room__row--facts dt' ) ).toHaveText( [ 'House size', 'Guests', 'Bedrooms', 'View', 'Kitchen', 'Outside' ] );
		const more = page.locator( '[data-room-more]' );
		await expect( more ).toHaveText( /All details · 15/ );
		await more.click();
		const all = page.locator( '#am-room-all' );
		await expect( all.locator( '.am-room__fact', { hasText: 'Minimum stay' } ) ).toBeVisible();
		await expect( all.locator( '.am-room__fact', { hasText: 'Check-in' } ).locator( 'dd' ) ).toHaveText( 'From 14:00' ); // the villa's own field
		await expect( page.locator( '.am-dock__price' ) ).toHaveText( 'From €477 a night for the whole villa' );
	} );

	test( 'Five bedrooms, then straight to the gatherings: no "How the house works" (Kostiantyn, 11.12)', async ( { page } ) => {
		await page.goto( VILLA );
		await expect( page.getByRole( 'heading', { level: 2, name: 'Five bedrooms' } ) ).toBeVisible();
		await expect( page.locator( '.am-villa-bed h3' ) ).toHaveText( [ 'Bedroom 1', 'Bedroom 2', 'Bedroom 3', 'Bedroom 4', 'Bedroom 5' ] );
		await expect( page.getByRole( 'heading', { name: 'How the house works' } ) ).toHaveCount( 0 );
		await expect( page.locator( '[data-villa-floors]' ) ).toHaveCount( 0 );
		expect( await page.locator( '[data-villa-beds]' ).evaluate( ( el ) => el.nextElementSibling?.id ) ).toBe( 'gatherings' );
	} );

	test( 'Weddings and gatherings at #gatherings: the heading comes up in view, four figures, Ask about your date, WhatsApp', async ( { page } ) => {
		await page.goto( VILLA );
		const events = page.locator( '#gatherings' );
		await expect( events ).toHaveClass( /is-ready/ );
		await expect( events.getByRole( 'heading', { level: 2 } ) ).toHaveText( /Long tables,\s*long evenings/ );
		await expect( events.locator( 'dt' ) ).toHaveText( [ 'At the table', 'Sleeps', 'To the sea', 'Hotel by car' ] );
		await expect( events.locator( '.am-ap__price' ) ).toHaveText( 'Stay from €477 a night for the whole villa' ); // the stay, not the event
		await expect( events.locator( 'dd' ) ).toHaveText( [ '[..]', '11', '≈250 m', '4 min' ] );
		await expect( events.locator( '.am-ap__arch img' ) ).toHaveAttribute( 'src', /a-long-table-at-the-villa-at/ );
		await expect( events.getByRole( 'link', { name: 'Ask about your date' } ) ).toHaveAttribute( 'href', /\/contacts\/$/ );
		await expect( events.locator( '.am-villa-events__wa' ) ).toHaveText( 'Write on WhatsApp' );
		await expect( events.locator( '.am-villa-events__wa' ) ).toHaveAttribute( 'href', /^https:\/\/wa\.me\/306973338667/ );
		await events.scrollIntoViewIfNeeded();
		await expect( events ).toHaveClass( /is-in/ );
	} );

	test( 'the map: the villa is the main place, the hotel 4 min away; the card lists what is near the villa', async ( { page } ) => {
		await page.goto( VILLA );
		await expect( page.locator( '.am-loc__spot.is-main .am-loc__long' ) ).toHaveText( 'Villa Eudora' );
		await expect( page.locator( '.am-loc__spot .am-loc__long', { hasText: 'Amour Relax Hotel · 4 min' } ) ).toHaveCount( 1 );
		await expect( page.locator( '.am-loc__spot .am-loc__long', { hasText: 'Almyrida beach' } ) ).toHaveCount( 0 );
		const card = page.locator( '[data-loc-card]' );
		await expect( card.locator( 'dt' ).first() ).toHaveText( 'Amour Relax Hotel' );
		await expect( card.locator( 'dd' ).first() ).toHaveText( '4 min by car' );
		await expect( page.getByRole( 'img', { name: /the villa and the hotel above Almyrida bay/ } ) ).toBeAttached();
	} );

	test( 'Or stay at the hotel: the three rooms, and a link to all of them', async ( { page } ) => {
		await page.goto( VILLA );
		const others = page.locator( '[data-others]' );
		await expect( others.getByRole( 'heading', { level: 2 } ) ).toHaveText( 'Or stay at the hotel' );
		await expect( others.locator( '.am-other__name' ) ).toHaveText( [ 'Standard', 'Deluxe', 'Superior' ] );
		await expect( others.getByRole( 'link', { name: /All rooms at the hotel/ } ) ).toHaveAttribute( 'href', /\/rooms\/$/ );
	} );

	test( 'phone: the bedrooms scroll sideways with a finger, the gatherings in one column, the arch on top', async ( { page } ) => {
		await page.setViewportSize( { width: 390, height: 844 } );
		await page.goto( VILLA );
		const list = page.locator( '.am-villa-beds__list' );
		expect( await list.evaluate( ( el ) => el.scrollWidth > el.clientWidth ) ).toBe( true );
		await expect( list ).toHaveAttribute( 'tabindex', '0' ); // the keyboard reaches it
		await expect( list ).toHaveAccessibleName( 'Bedrooms' );
		expect( await page.evaluate( () => document.documentElement.scrollWidth - document.documentElement.clientWidth ) ).toBeLessThanOrEqual( 0 );
		await page.locator( '#gatherings' ).scrollIntoViewIfNeeded();
		await page.waitForTimeout( 400 );
		const text = await page.locator( '.am-villa-events__text' ).boundingBox();
		const fig = await page.locator( '#gatherings .am-ap__fig' ).boundingBox();
		const panel = await page.locator( '#gatherings .am-ap__panel' ).boundingBox();
		expect( fig.y + fig.height ).toBeLessThan( text.y + 1 );
		expect( fig.y ).toBeLessThan( panel.y ); // over the panel's edge
		expect( fig.width ).toBeLessThanOrEqual( 300 ); // the button is not pushed a screen down
	} );

	test( 'axe: the bedrooms, the gatherings', async ( { page } ) => {
		await page.goto( VILLA );
		await page.locator( '[data-villa-beds]' ).scrollIntoViewIfNeeded();
		await page.waitForTimeout( 900 );
		expect( await axe( page ) ).toEqual( [] );
		await page.locator( '#gatherings' ).scrollIntoViewIfNeeded();
		await page.waitForTimeout( 2000 );
		expect( await axe( page ) ).toEqual( [] );
	} );

	test( 'reduced motion: the bedrooms and the gatherings simply stand', async ( { page } ) => {
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await page.goto( VILLA );
		await expect( page.locator( '#gatherings' ) ).not.toHaveClass( /is-ready/ );
		await expect( page.locator( '[data-villa-beds]' ) ).not.toHaveClass( /is-ready/ );
		expect( await page.locator( '.am-villa-events__arch' ).evaluate( ( el ) => getComputedStyle( el ).clipPath ) ).toBe( 'none' );
		expect( await page.locator( '#gatherings .am-ap__fig' ).evaluate( ( el ) => getComputedStyle( el ).animationName ) ).toBe( 'none' );
	} );
} );
