/**
 * E2E tests for the Icon Picker field type.
 *
 * Tests the Icon Picker field, which lets editors choose an icon
 * from the Dashicons list, the media library, or a URL.
 *
 * The field is registered in PHP by the scf-test-icon-picker plugin.
 */
const { test, expect } = require( './fixtures' );
const {
	PLUGIN_SLUG,
	deleteFieldGroups,
	waitForMetaBoxes,
} = require( './field-helpers' );

const TEST_PLUGIN_SLUG = 'scf-test-plugin-all-field-types';
const ICON_PICKER_PLUGIN_SLUG = 'scf-test-plugin-icon-picker';
const ICON_URL = 'https://example.com/icon.svg';

test.describe( 'Field Type > Icon Picker', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await requestUtils.activatePlugin( PLUGIN_SLUG );
		await requestUtils.activatePlugin( TEST_PLUGIN_SLUG );
		await requestUtils.activatePlugin( ICON_PICKER_PLUGIN_SLUG );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deactivatePlugin( ICON_PICKER_PLUGIN_SLUG );
		await requestUtils.deactivatePlugin( TEST_PLUGIN_SLUG );
		await requestUtils.deactivatePlugin( PLUGIN_SLUG );
		await requestUtils.deleteAllPosts();
	} );

	test.beforeEach( async ( { admin, page, requestUtils } ) => {
		await deleteFieldGroups( page, admin );

		const post = await requestUtils.createPost( {
			title: 'Icon Picker Test Post',
			status: 'draft',
		} );

		await admin.editPost( post.id );
		await waitForMetaBoxes( page );
	} );

	test( 'should select a dashicon and render its value', async ( {
		page,
		editor,
	} ) => {
		const field = page.locator( '.acf-field[data-name="test_icon"]' );
		const heartIcon = field.locator(
			'.acf-icon-picker-list-icon[data-icon="dashicons-heart"]'
		);

		await heartIcon.click();
		await expect( heartIcon ).toHaveClass( /active/ );
		await expect(
			field.locator( 'input[data-hidden-type="type"]' )
		).toHaveValue( 'dashicons' );
		await expect(
			field.locator( 'input[data-hidden-type="value"]' )
		).toHaveValue( 'dashicons-heart' );

		const previewPage = await editor.openPreviewPage();

		await expect(
			previewPage.locator( '#scf-test-test_icon' )
		).toContainText( 'dashicons-heart' );

		await previewPage.close();
	} );

	test( 'should filter the dashicons list by search term', async ( {
		page,
	} ) => {
		const dashiconsTab = page.locator(
			'.acf-field[data-name="test_icon"] .acf-icon-picker-dashicons-tabs'
		);
		const searchInput = dashiconsTab.locator(
			'.acf-icon-list-search-input'
		);
		const icons = dashiconsTab.locator( '.acf-icon-picker-list-icon' );

		await expect( icons.first() ).toBeVisible();
		const totalIcons = await icons.count();

		await searchInput.fill( 'heart' );
		await expect(
			icons.and( page.locator( '[data-icon="dashicons-heart"]' ) )
		).toHaveCount( 1 );
		expect( await icons.count() ).toBeLessThan( totalIcons );

		// A search with no matches shows the empty state.
		await searchInput.fill( 'no-icon-matches-this' );
		await expect(
			dashiconsTab.locator( '.acf-icon-list-empty' )
		).toBeVisible();
		await expect( dashiconsTab.locator( '.acf-icon-list' ) ).toBeHidden();
	} );

	test( 'should save an icon URL from the URL tab', async ( {
		page,
		editor,
	} ) => {
		const field = page.locator( '.acf-field[data-name="test_icon"]' );

		await field
			.locator( '.acf-tab-wrap a.acf-tab-button', { hasText: 'URL' } )
			.click();

		const urlInput = field.locator( 'input.acf-icon_url' );
		await expect( urlInput ).toBeVisible();
		await urlInput.fill( ICON_URL );

		await expect(
			field.locator( 'input[data-hidden-type="type"]' )
		).toHaveValue( 'url' );
		await expect(
			field.locator( 'input[data-hidden-type="value"]' )
		).toHaveValue( ICON_URL );

		const previewPage = await editor.openPreviewPage();

		await expect(
			previewPage.locator( '#scf-test-test_icon' )
		).toContainText( ICON_URL );

		await previewPage.close();
	} );
} );
