/**
 * E2E tests for the Tab field type.
 *
 * Tests the Tab field, a layout field that stores no value and
 * groups the fields after it into tabs on the edit screen.
 */
const { test, expect } = require( './fixtures' );
const {
	PLUGIN_SLUG,
	addField,
	createFieldGroup,
	deleteFieldGroups,
	waitForMetaBoxes,
} = require( './field-helpers' );

const TEST_PLUGIN_SLUG = 'scf-test-plugin-all-field-types';

/**
 * Create a field group with two tabs, each holding one text field.
 *
 * @param {import('@playwright/test').Page} page       Playwright page object.
 * @param {Object}                          admin      Admin utilities.
 * @param {string}                          groupTitle Field group title.
 */
async function createTabbedFieldGroup( page, admin, groupTitle ) {
	await createFieldGroup( page, admin, {
		groupTitle,
		fieldLabel: 'General Tab',
		fieldType: 'tab',
		configure: async () => {
			await addField( page, 'General Text', 'text' );
			await addField( page, 'Details Tab', 'tab' );
			await addField( page, 'Details Text', 'text' );
		},
	} );
}

test.describe( 'Field Type > Tab', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await requestUtils.activatePlugin( PLUGIN_SLUG );
		await requestUtils.activatePlugin( TEST_PLUGIN_SLUG );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deactivatePlugin( TEST_PLUGIN_SLUG );
		await requestUtils.deactivatePlugin( PLUGIN_SLUG );
		await requestUtils.deleteAllPosts();
	} );

	test.beforeEach( async ( { page, admin } ) => {
		await deleteFieldGroups( page, admin );
	} );

	test( 'should show only the fields of the active tab', async ( {
		page,
		admin,
		requestUtils,
	} ) => {
		await createTabbedFieldGroup( page, admin, 'Tab Field Test' );

		const post = await requestUtils.createPost( {
			title: 'Tab Test Post',
			status: 'draft',
		} );

		await admin.editPost( post.id );
		await waitForMetaBoxes( page );

		const generalTab = page.locator( '.acf-tab-wrap a.acf-tab-button', {
			hasText: 'General Tab',
		} );
		const detailsTab = page.locator( '.acf-tab-wrap a.acf-tab-button', {
			hasText: 'Details Tab',
		} );
		const generalField = page.locator(
			'.acf-field[data-name="general_text"]'
		);
		const detailsField = page.locator(
			'.acf-field[data-name="details_text"]'
		);

		// The first tab is active when the screen loads.
		await expect( generalTab ).toBeVisible();
		await expect( detailsTab ).toBeVisible();
		await expect( generalTab.locator( '..' ) ).toHaveClass( /active/ );
		await expect( generalField ).toBeVisible();
		await expect( detailsField ).toBeHidden();

		// Switching tabs swaps the visible fields.
		await detailsTab.click();
		await expect( detailsTab.locator( '..' ) ).toHaveClass( /active/ );
		await expect( generalTab.locator( '..' ) ).not.toHaveClass( /active/ );
		await expect( detailsField ).toBeVisible();
		await expect( generalField ).toBeHidden();

		await generalTab.click();
		await expect( generalField ).toBeVisible();
		await expect( detailsField ).toBeHidden();
	} );

	test( 'should save and render fields from every tab', async ( {
		page,
		admin,
		editor,
		requestUtils,
	} ) => {
		await createTabbedFieldGroup( page, admin, 'Tab Save Test' );

		const post = await requestUtils.createPost( {
			title: 'Tab Save Post',
			status: 'draft',
		} );

		await admin.editPost( post.id );
		await waitForMetaBoxes( page );

		await page
			.locator(
				'.acf-field[data-name="general_text"] input[type="text"]'
			)
			.fill( 'Value from the general tab' );

		await page
			.locator( '.acf-tab-wrap a.acf-tab-button', {
				hasText: 'Details Tab',
			} )
			.click();
		await page
			.locator(
				'.acf-field[data-name="details_text"] input[type="text"]'
			)
			.fill( 'Value from the details tab' );

		const previewPage = await editor.openPreviewPage();

		await expect(
			previewPage.locator( '#scf-test-general_text' )
		).toContainText( 'Value from the general tab' );
		await expect(
			previewPage.locator( '#scf-test-details_text' )
		).toContainText( 'Value from the details tab' );

		// Tab fields are layout only and store no value.
		await expect(
			previewPage.locator( '.scf-test-field[data-field-type="tab"]' )
		).toHaveCount( 0 );

		await previewPage.close();
	} );
} );
