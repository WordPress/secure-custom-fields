/**
 * E2E tests for saving field values through the datastore.
 */
const { test, expect } = require( './fixtures' );
const { PLUGIN_SLUG, waitForMetaBoxes } = require( './field-helpers' );

const TEST_PLUGIN_SLUG = 'scf-test-plugin-datastore';

test.describe( 'Datastore', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await requestUtils.activatePlugin( PLUGIN_SLUG );
		await requestUtils.activatePlugin( TEST_PLUGIN_SLUG );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deactivatePlugin( TEST_PLUGIN_SLUG );
		await requestUtils.deactivatePlugin( PLUGIN_SLUG );
		await requestUtils.deleteAllPosts();
	} );

	test( 'saves a typed field value from the block editor', async ( {
		page,
		admin,
		editor,
		requestUtils,
	} ) => {
		const post = await requestUtils.createPost( {
			title: 'Datastore Test Post',
			status: 'draft',
		} );

		await admin.editPost( post.id );
		await waitForMetaBoxes( page );

		const input = page.locator(
			'.acf-field[data-name="datastore_text"] input[type="text"]'
		);
		await input.fill( 'Saved through the datastore' );
		await input.blur();
		await editor.saveDraft();

		await page.reload();
		await waitForMetaBoxes( page );
		await expect( input ).toHaveValue( 'Saved through the datastore' );
	} );
} );
