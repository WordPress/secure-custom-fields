<?php
/**
 * Test ACF_Form_Attachment class.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

// Load the acf_form_attachment class.
acf_include( 'includes/forms/form-attachment.php' );

/**
 * Class Test_Form_Attachment
 */
class Test_Form_Attachment extends BaseTestCase {

	/**
	 * The removable field groups filter used by tests.
	 *
	 * @var callable|null
	 */
	private $field_groups_filter = null;

	/**
	 * Clean up global state changed by attachment form tests.
	 */
	public function tearDown(): void {
		if ( $this->field_groups_filter ) {
			remove_filter( 'acf/load_field_groups', $this->field_groups_filter );
			$this->field_groups_filter = null;
		}

		global $current_screen, $typenow, $taxnow;
		$current_screen = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Resetting globals in test tearDown.
		$typenow        = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Resetting globals in test tearDown.
		$taxnow         = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Resetting globals in test tearDown.

		parent::tearDown();
	}

	/**
	 * Adds a field group filter that can be removed in tearDown().
	 */
	private function add_empty_field_groups_filter() {
		$this->field_groups_filter = function () {
			return array();
		};

		add_filter( 'acf/load_field_groups', $this->field_groups_filter );
	}

	/**
	 * Test if the acf_form_attachment class exists.
	 */
	public function test_form_attachment_class_exists() {
		$this->assertTrue( class_exists( 'acf_form_attachment' ), 'acf_form_attachment class should exist' );
	}

	/**
	 * Test if the acf_form_attachment class is properly initialized.
	 */
	public function test_form_attachment_initialization() {
		$form_attachment = new acf_form_attachment();

		$this->assertInstanceOf( 'acf_form_attachment', $form_attachment, 'acf_form_attachment should be properly initialized' );
	}

	/**
	 * Test constructor registers correct actions.
	 */
	public function test_constructor_registers_actions() {
		$form_attachment = new acf_form_attachment();

		$this->assertNotFalse(
			has_action( 'admin_enqueue_scripts', array( $form_attachment, 'admin_enqueue_scripts' ) ),
			'Should register admin_enqueue_scripts action'
		);

		$this->assertNotFalse(
			has_filter( 'attachment_fields_to_edit', array( $form_attachment, 'edit_attachment' ) ),
			'Should register edit_attachment filter'
		);

		$this->assertNotFalse(
			has_filter( 'attachment_fields_to_save', array( $form_attachment, 'save_attachment' ) ),
			'Should register save_attachment filter'
		);
	}

	/**
	 * Test edit_attachment returns form_fields unchanged when no field groups.
	 */
	public function test_edit_attachment_returns_form_fields_when_no_field_groups() {
		$form_attachment = new acf_form_attachment();

		// Create a mock post object.
		$post              = new stdClass();
		$post->ID          = 1;
		$post->post_type   = 'attachment';
		$post->post_status = 'inherit';

		$form_fields = array(
			'existing_field' => array(
				'label' => 'Existing',
				'input' => 'text',
			),
		);

		// Ensure no field groups match.
		$this->add_empty_field_groups_filter();

		$result = $form_attachment->edit_attachment( $form_fields, $post );

		$this->assertEquals( $form_fields, $result, 'Should return form_fields unchanged when no field groups match' );
	}

	/**
	 * Test edit_attachment only renders the fields, and their stored values, for users who can edit the attachment.
	 */
	public function test_edit_attachment_requires_edit_post_capability() {
		acf_include( 'includes/fields/class-acf-field-text.php' );
		if ( ! acf_get_field_type( 'text' ) || ! has_action( 'acf/render_field/type=text' ) ) {
			// Hooks are reset between tests, so re-register the field type if an earlier test lost its hooks.
			acf_register_field_type( 'acf_field_text' );
		}

		acf_include( 'includes/locations/class-acf-location-attachment.php' );
		if ( ! acf_get_location_type( 'attachment' ) ) {
			acf_register_location_type( 'ACF_Location_Attachment' );
		}

		acf_add_local_field_group(
			array(
				'key'      => 'group_test_form_attachment_cap',
				'title'    => 'Attachment Cap',
				'fields'   => array(
					array(
						'key'   => 'field_test_form_attachment_cap',
						'name'  => 'test_form_attachment_cap',
						'label' => 'Licence note',
						'type'  => 'text',
					),
				),
				'location' => array(
					array(
						array(
							'param'    => 'attachment',
							'operator' => '==',
							'value'    => 'all',
						),
					),
				),
			)
		);

		$admin_id  = wp_insert_user(
			array(
				'user_login' => 'form_attachment_admin_' . uniqid(),
				'user_pass'  => 'password',
				'user_email' => 'form-attachment-admin-' . uniqid() . '@example.com',
				'role'       => 'administrator',
			)
		);
		$author_id = wp_insert_user(
			array(
				'user_login' => 'form_attachment_author_' . uniqid(),
				'user_pass'  => 'password',
				'user_email' => 'form-attachment-author-' . uniqid() . '@example.com',
				'role'       => 'author',
			)
		);

		$attachment_id = wp_insert_attachment(
			array(
				'post_title'     => 'Attachment Cap',
				'post_status'    => 'inherit',
				'post_mime_type' => 'image/jpeg',
				'post_author'    => $admin_id,
			),
			'/tmp/test-form-attachment-cap.jpg'
		);
		update_post_meta( $attachment_id, 'test_form_attachment_cap', 'secret licence note' );
		update_post_meta( $attachment_id, '_test_form_attachment_cap', 'field_test_form_attachment_cap' );

		$post            = get_post( $attachment_id );
		$form_attachment = new acf_form_attachment();
		$form_fields     = array(
			'existing_field' => array(
				'label' => 'Existing',
				'input' => 'text',
			),
		);

		wp_set_current_user( $author_id );
		$denied = $form_attachment->edit_attachment( $form_fields, $post );

		wp_set_current_user( $admin_id );
		$allowed = $form_attachment->edit_attachment( $form_fields, $post );

		wp_set_current_user( 0 );
		acf_remove_local_field_group( 'group_test_form_attachment_cap' );
		wp_delete_attachment( $attachment_id, true );
		wp_delete_user( $author_id );
		wp_delete_user( $admin_id );

		$this->assertSame( $form_fields, $denied, 'Should not render fields for users who cannot edit the attachment' );
		$this->assertArrayHasKey( 'acf-form-data', $allowed, 'Should render fields for users who can edit the attachment' );
		$this->assertStringContainsString( 'secret licence note', $allowed['acf-form-data']['html'], 'Should render the stored value for users who can edit the attachment' );
	}

	/**
	 * Test save_attachment returns post when nonce fails.
	 */
	public function test_save_attachment_returns_post_when_nonce_fails() {
		$form_attachment = new acf_form_attachment();

		$post       = array( 'ID' => 123 );
		$attachment = array();

		// Clear any nonce.
		unset( $_POST['_acf_nonce'] );

		$result = $form_attachment->save_attachment( $post, $attachment );

		$this->assertEquals( $post, $result, 'Should return post when nonce verification fails' );
	}

	/**
	 * Test save_attachment processes AJAX save request.
	 */
	public function test_save_attachment_handles_ajax_request() {
		$form_attachment = new acf_form_attachment();

		$post       = array( 'ID' => 456 );
		$attachment = array();

		// Set up valid nonce.
		$_POST['_acf_screen'] = 'attachment';
		$_POST['_acf_nonce']  = wp_create_nonce( 'attachment' );

		// Track if acf_save_post was conceptually called.
		$saved_post_id = null;
		add_action(
			'acf/save_post',
			function ( $post_id ) use ( &$saved_post_id ) {
				$saved_post_id = $post_id;
			}
		);

		// The function should return the post array.
		$result = $form_attachment->save_attachment( $post, $attachment );

		$this->assertEquals( $post, $result, 'Should return post after processing' );

		// Cleanup.
		unset( $_POST['_acf_screen'] );
		unset( $_POST['_acf_nonce'] );
	}

	/**
	 * Test admin_footer outputs JavaScript.
	 */
	public function test_admin_footer_outputs_script() {
		$form_attachment = new acf_form_attachment();

		ob_start();
		$form_attachment->admin_footer();
		$output = ob_get_clean();

		$this->assertStringContainsString( '<script type="text/javascript">', $output, 'Should output script tag' );
		$this->assertStringContainsString( 'acf.unload.active = 0', $output, 'Should disable unload warning' );
	}

	/**
	 * Test admin_enqueue_scripts bails early on non-attachment screens.
	 */
	public function test_admin_enqueue_scripts_bails_on_wrong_screen() {
		$form_attachment = new acf_form_attachment();

		// Mock a non-attachment screen.
		set_current_screen( 'edit-post' );

		// Call the method.
		$form_attachment->admin_enqueue_scripts();

		// On wrong screen, admin_footer action should NOT be added.
		$this->assertFalse(
			has_action( 'admin_footer', array( $form_attachment, 'admin_footer' ) ),
			'admin_footer action should not be added on non-attachment screens'
		);
	}

	/**
	 * Data provider for attachment save scenarios.
	 *
	 * @return array
	 */
	public function save_scenarios_provider() {
		return array(
			'no_nonce'      => array(
				'nonce'    => '',
				'expected' => false,
			),
			'invalid_nonce' => array(
				'nonce'    => 'invalid_nonce_value',
				'expected' => false,
			),
		);
	}

	/**
	 * Test save_attachment with various nonce scenarios.
	 *
	 * @dataProvider save_scenarios_provider
	 *
	 * @param string $nonce    The nonce value to test.
	 * @param bool   $expected Whether save should proceed.
	 */
	public function test_save_attachment_nonce_scenarios( $nonce, $expected ) {
		$form_attachment = new acf_form_attachment();

		$post       = array( 'ID' => 789 );
		$attachment = array();

		if ( $nonce ) {
			$_POST['_acf_screen'] = 'attachment';
			$_POST['_acf_nonce']  = $nonce;
		}

		$result = $form_attachment->save_attachment( $post, $attachment );

		// Should always return the post array.
		$this->assertEquals( $post, $result );

		// Cleanup.
		unset( $_POST['_acf_screen'] );
		unset( $_POST['_acf_nonce'] );
	}
}
