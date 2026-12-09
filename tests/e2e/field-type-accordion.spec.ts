/**
 * E2E tests for the Accordion field type.
 *
 * Tests the Accordion field, a layout field that stores no value and
 * groups the fields after it into a collapsible section on the edit screen.
 */
const { test, expect } = require( './fixtures' );
const {
	PLUGIN_SLUG,
	deleteFieldGroups,
	waitForMetaBoxes,
	toggleFieldSetting,
} = require( './field-helpers' );

const TEST_PLUGIN_SLUG = 'scf-test-plugin-all-field-types';

/**
 * Set the label and type of the last field in the field group editor.
 *
 * @param {import('@playwright/test').Page} page  Playwright page object.
 * @param {string}                          label Field label.
 * @param {string}                          type  Field type.
 */
async function setLastField( page, label, type ) {
	await page
		.locator( 'input[id^="acf_fields-field_"][id$="-label"]' )
		.last()
		.fill( label );
	await page
		.locator( 'select[id^="acf_fields-field_"][id$="-type"]' )
		.last()
		.selectOption( type );
}

/**
 * Add a new top-level field to the field group being edited.
 *
 * @param {import('@playwright/test').Page} page  Playwright page object.
 * @param {string}                          label Field label.
 * @param {string}                          type  Field type.
 */
async function addField( page, label, type ) {
	const fieldCount = await page.locator( '.acf-field-object' ).count();
	await page
		.locator( '#acf-field-group-fields a.acf-btn-secondary.add-field' )
		.click();
	await expect( page.locator( '.acf-field-object' ) ).toHaveCount(
		fieldCount + 1
	);
	await setLastField( page, label, type );
}

/**
 * Start a new field group and open the field group editor.
 *
 * @param {import('@playwright/test').Page} page       Playwright page object.
 * @param {Object}                          admin      Admin utilities.
 * @param {string}                          groupTitle Field group title.
 */
async function startFieldGroup( page, admin, groupTitle ) {
	await admin.visitAdminPage( 'edit.php', 'post_type=acf-field-group' );
	await page.locator( 'a.acf-btn:has-text("Add New")' ).click();

	await page.waitForSelector( '#title' );
	await page.fill( '#title', groupTitle );
}

/**
 * Publish the field group being edited.
 *
 * @param {import('@playwright/test').Page} page Playwright page object.
 */
async function publishFieldGroup( page ) {
	await page.locator( 'button.acf-btn.acf-publish[type="submit"]' ).click();
	await expect( page.locator( '.updated.notice' ) ).toBeVisible();
}

/**
 * Get the title (toggle button) of an accordion on the post edit screen.
 *
 * @param {import('@playwright/test').Page} page Playwright page object.
 * @param {string}                          name Accordion field name.
 * @return {import('@playwright/test').Locator} The accordion title.
 */
function accordionTitle( page, name ) {
	return page.locator(
		`.acf-field-accordion[data-name="${ name }"] .acf-accordion-title`
	);
}

test.describe( 'Field Type > Accordion', () => {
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

	test( 'should be closed by default and toggle when its title is clicked', async ( {
		page,
		admin,
		requestUtils,
	} ) => {
		await startFieldGroup( page, admin, 'Accordion Field Test' );
		await setLastField( page, 'More Details', 'accordion' );
		await addField( page, 'Accordion Text', 'text' );
		await publishFieldGroup( page );

		const post = await requestUtils.createPost( {
			title: 'Accordion Test Post',
			status: 'draft',
		} );

		await admin.editPost( post.id );
		await waitForMetaBoxes( page );

		const title = accordionTitle( page, 'more_details' );
		const innerField = page.locator(
			'.acf-field[data-name="accordion_text"]'
		);

		await expect( title ).toBeVisible();
		await expect( title ).toContainText( 'More Details' );
		await expect( title ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( innerField ).toBeHidden();

		await title.click();
		await expect( title ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( innerField ).toBeVisible();

		await title.click();
		await expect( title ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( innerField ).toBeHidden();
	} );

	test( 'should start open when the Open setting is enabled', async ( {
		page,
		admin,
		requestUtils,
	} ) => {
		await startFieldGroup( page, admin, 'Accordion Open Test' );
		await setLastField( page, 'Open Section', 'accordion' );
		await toggleFieldSetting( page, '.acf-field-setting-open', true );
		await addField( page, 'Open Section Text', 'text' );
		await publishFieldGroup( page );

		const post = await requestUtils.createPost( {
			title: 'Accordion Open Post',
			status: 'draft',
		} );

		await admin.editPost( post.id );
		await waitForMetaBoxes( page );

		await expect( accordionTitle( page, 'open_section' ) ).toHaveAttribute(
			'aria-expanded',
			'true'
		);
		await expect(
			page.locator( '.acf-field[data-name="open_section_text"]' )
		).toBeVisible();
	} );

	test( 'should close the other accordion when one is opened', async ( {
		page,
		admin,
		requestUtils,
	} ) => {
		await startFieldGroup( page, admin, 'Accordion Siblings Test' );
		await setLastField( page, 'First Section', 'accordion' );
		await addField( page, 'First Section Text', 'text' );
		await addField( page, 'Second Section', 'accordion' );
		await addField( page, 'Second Section Text', 'text' );
		await publishFieldGroup( page );

		const post = await requestUtils.createPost( {
			title: 'Accordion Siblings Post',
			status: 'draft',
		} );

		await admin.editPost( post.id );
		await waitForMetaBoxes( page );

		const firstTitle = accordionTitle( page, 'first_section' );
		const secondTitle = accordionTitle( page, 'second_section' );
		const firstField = page.locator(
			'.acf-field[data-name="first_section_text"]'
		);
		const secondField = page.locator(
			'.acf-field[data-name="second_section_text"]'
		);

		await firstTitle.click();
		await expect( firstField ).toBeVisible();
		await expect( secondField ).toBeHidden();

		await secondTitle.click();
		await expect( secondField ).toBeVisible();
		await expect( firstTitle ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( firstField ).toBeHidden();
	} );

	test( 'should save and render a field inside an accordion', async ( {
		page,
		admin,
		editor,
		requestUtils,
	} ) => {
		await startFieldGroup( page, admin, 'Accordion Save Test' );
		await setLastField( page, 'Saved Section', 'accordion' );
		await addField( page, 'Saved Section Text', 'text' );
		await publishFieldGroup( page );

		const post = await requestUtils.createPost( {
			title: 'Accordion Save Post',
			status: 'draft',
		} );

		await admin.editPost( post.id );
		await waitForMetaBoxes( page );

		await accordionTitle( page, 'saved_section' ).click();
		await page
			.locator(
				'.acf-field[data-name="saved_section_text"] input[type="text"]'
			)
			.fill( 'Value inside the accordion' );

		const previewPage = await editor.openPreviewPage();

		await expect(
			previewPage.locator( '#scf-test-saved_section_text' )
		).toContainText( 'Value inside the accordion' );

		// Accordion fields are layout only and store no value.
		await expect(
			previewPage.locator(
				'.scf-test-field[data-field-type="accordion"]'
			)
		).toHaveCount( 0 );

		await previewPage.close();
	} );
} );
