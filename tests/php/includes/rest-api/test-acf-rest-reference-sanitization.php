<?php
/**
 * Tests that REST responses only expand references the current user can read.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

/**
 * Tests the REST reference sanitizer.
 *
 * @group rest-api
 * @group security
 */
class Test_ACF_REST_Reference_Sanitization extends BaseTestCase {

	/**
	 * A published post.
	 *
	 * @var int
	 */
	private $public_id;

	/**
	 * A draft post.
	 *
	 * @var int
	 */
	private $draft_id;

	/**
	 * A private post.
	 *
	 * @var int
	 */
	private $private_id;

	/**
	 * Test filters that must be removed during cleanup.
	 *
	 * @var array
	 */
	private $test_filters = array();

	/**
	 * Create posts with different statuses, as a logged-out visitor.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->public_id  = $this->create_post( 'publish' );
		$this->draft_id   = $this->create_post( 'draft' );
		$this->private_id = $this->create_post( 'private' );

		wp_set_current_user( 0 );
	}

	/**
	 * Remove filters and posts.
	 */
	public function tear_down(): void {
		acf_get_store( 'values' )->reset();

		foreach ( $this->test_filters as $filter ) {
			remove_filter( $filter['hook'], $filter['callback'], $filter['priority'] );
		}
		$this->test_filters = array();

		foreach ( array( $this->public_id, $this->draft_id, $this->private_id ) as $post_id ) {
			wp_delete_post( $post_id, true );
		}

		wp_set_current_user( 0 );

		parent::tear_down();
	}

	// =========================================================================
	// acf_rest_reference_is_exposable()
	// =========================================================================

	/**
	 * Logged-out visitors can only see published targets.
	 */
	public function test_is_exposable_follows_rest_read_permission() {
		$field = $this->field( 'post_object' );

		$this->assertTrue( acf_rest_reference_is_exposable( $this->public_id, $field ) );
		$this->assertFalse( acf_rest_reference_is_exposable( $this->draft_id, $field ) );
		$this->assertFalse( acf_rest_reference_is_exposable( $this->private_id, $field ) );
		$this->assertFalse( acf_rest_reference_is_exposable( 999999, $field ) );
	}

	/**
	 * Users who can edit the targets can see them.
	 */
	public function test_is_exposable_for_editor() {
		$this->set_role( 'editor' );
		$field = $this->field( 'post_object' );

		$this->assertTrue( acf_rest_reference_is_exposable( $this->draft_id, $field ) );
		$this->assertTrue( acf_rest_reference_is_exposable( $this->private_id, $field ) );
	}

	/**
	 * Password-protected posts are only exposable to users who can edit them.
	 */
	public function test_is_exposable_hides_password_protected_posts() {
		$field        = $this->field( 'post_object' );
		$protected_id = $this->create_protected_post();

		$this->assertFalse( acf_rest_reference_is_exposable( $protected_id, $field ), 'Anonymous readers' );

		$this->set_role( 'author' );
		$this->assertFalse( acf_rest_reference_is_exposable( $protected_id, $field ), 'Authors who cannot edit the post' );

		$this->set_role( 'editor' );
		$this->assertTrue( acf_rest_reference_is_exposable( $protected_id, $field ), 'Editors' );

		wp_set_current_user( 0 );
		$this->add_test_filter( 'post_password_required', '__return_false' );
		$this->assertTrue( acf_rest_reference_is_exposable( $protected_id, $field ), 'Visitors who entered the password' );

		wp_delete_post( $protected_id, true );
	}

	/**
	 * Password-protected references are reduced to IDs.
	 */
	public function test_password_protected_reference_is_reduced() {
		$protected_id = $this->create_protected_post();
		$protected    = get_post( $protected_id );

		$this->assertSame( $protected_id, acf_rest_sanitize_reference_data( $protected, $protected_id, $this->field( 'post_object' ) ) );

		$mixed = array( get_post( $this->public_id ), $protected );
		$this->assertSame(
			array( $this->public_id, $protected_id ),
			acf_rest_sanitize_reference_data( $mixed, array( $this->public_id, $protected_id ), $this->field( 'relationship' ) )
		);

		wp_delete_post( $protected_id, true );
	}

	/**
	 * The filter can expose a target the default check would reduce.
	 */
	public function test_is_exposable_filter() {
		$this->add_test_filter( 'acf/rest/expose_reference_target', '__return_true' );

		$this->assertTrue( acf_rest_reference_is_exposable( $this->draft_id, $this->field( 'post_object' ) ) );
	}

	// =========================================================================
	// Reduction
	// =========================================================================

	/**
	 * Readable single references stay expanded; unreadable ones become an ID.
	 */
	public function test_single_reference() {
		$field = $this->field( 'post_object' );

		$public = get_post( $this->public_id );
		$draft  = get_post( $this->draft_id );

		$this->assertEquals( $public, acf_rest_sanitize_reference_data( $public, $this->public_id, $field ) );
		$this->assertSame( $this->draft_id, acf_rest_sanitize_reference_data( $draft, $this->draft_id, $field ) );
	}

	/**
	 * One unreadable target reduces the whole multi-value field to IDs.
	 */
	public function test_multiple_references_are_all_or_nothing() {
		$field = $this->field( 'relationship' );

		$readable = array( get_post( $this->public_id ) );
		$this->assertEquals( $readable, acf_rest_sanitize_reference_data( $readable, array( $this->public_id ), $field ) );

		$mixed = array( get_post( $this->public_id ), get_post( $this->private_id ) );
		$this->assertSame(
			array( $this->public_id, $this->private_id ),
			acf_rest_sanitize_reference_data( $mixed, array( $this->public_id, $this->private_id ), $field )
		);
	}

	/**
	 * IDs are taken from the formatted value when the raw value is unusable.
	 */
	public function test_ids_fall_back_to_formatted_value() {
		$field = $this->field( 'image' );

		$this->assertSame(
			$this->draft_id,
			acf_rest_sanitize_reference_data( array( 'ID' => $this->draft_id ), null, $field )
		);
	}

	/**
	 * Media library icons are reduced; other icon types are left alone.
	 */
	public function test_icon_picker() {
		$field = $this->field( 'icon_picker' );

		$expanded = array(
			'type'  => 'media_library',
			'value' => array( 'ID' => $this->draft_id ),
		);
		$this->assertSame(
			array(
				'type'  => 'media_library',
				'value' => $this->draft_id,
			),
			acf_rest_sanitize_reference_data(
				$expanded,
				array(
					'type'  => 'media_library',
					'value' => $this->draft_id,
				),
				$field
			)
		);

		$dashicon = array(
			'type'  => 'dashicons',
			'value' => 'dashicons-admin-post',
		);
		$this->assertSame( $dashicon, acf_rest_sanitize_reference_data( $dashicon, $dashicon, $field ) );
	}

	/**
	 * Media library icons using the string return format are reduced when the attachment can't be read.
	 */
	public function test_icon_picker_string_return_format() {
		$field = $this->field( 'icon_picker' );

		$hidden_raw = array(
			'type'  => 'media_library',
			'value' => (string) $this->draft_id,
		);
		$this->assertSame(
			array(
				'type'  => 'media_library',
				'value' => $this->draft_id,
			),
			acf_rest_reduce_icon_picker_reference( 'https://example.org/wp-content/uploads/private.png', $hidden_raw, $field )
		);

		// The field resolves the stored ID with intval(), so a value that only starts with the ID names the same attachment.
		$loose_raw = array(
			'type'  => 'media_library',
			'value' => $this->draft_id . 'x',
		);
		$this->assertSame(
			array(
				'type'  => 'media_library',
				'value' => $this->draft_id,
			),
			acf_rest_reduce_icon_picker_reference( 'https://example.org/wp-content/uploads/private.png', $loose_raw, $field )
		);

		$public_raw = array(
			'type'  => 'media_library',
			'value' => $this->public_id,
		);
		$this->assertSame(
			'https://example.org/wp-content/uploads/public.png',
			acf_rest_reduce_icon_picker_reference( 'https://example.org/wp-content/uploads/public.png', $public_raw, $field )
		);

		$dashicon = array(
			'type'  => 'dashicons',
			'value' => 'dashicons-admin-post',
		);
		$this->assertSame( 'dashicons-admin-post', acf_rest_reduce_icon_picker_reference( 'dashicons-admin-post', $dashicon, $field ) );

		$this->assertSame( 'https://example.org/icon.svg', acf_rest_reduce_icon_picker_reference( 'https://example.org/icon.svg', 'https://example.org/icon.svg', $field ) );
	}

	/**
	 * References nested in Group, Repeater and Flexible Content fields are reduced.
	 */
	public function test_nested_references() {
		$post_object = $this->field( 'post_object' );
		$text        = $this->field( 'text' );

		$group = array(
			'key'        => 'field_group',
			'type'       => 'group',
			'sub_fields' => array( $post_object, $text ),
		);
		$this->assertSame(
			array(
				'test_post_object' => $this->draft_id,
				'test_text'        => 'kept',
			),
			acf_rest_sanitize_reference_data(
				array(
					'test_post_object' => get_post( $this->draft_id ),
					'test_text'        => 'kept',
				),
				array(
					'field_test_post_object' => $this->draft_id,
					'field_test_text'        => 'kept',
				),
				$group
			)
		);

		$repeater = array(
			'key'        => 'field_repeater',
			'type'       => 'repeater',
			'sub_fields' => array( $post_object ),
		);
		$this->assertEquals(
			array(
				array( 'test_post_object' => get_post( $this->public_id ) ),
				array( 'test_post_object' => $this->private_id ),
			),
			acf_rest_sanitize_reference_data(
				array(
					array( 'test_post_object' => get_post( $this->public_id ) ),
					array( 'test_post_object' => get_post( $this->private_id ) ),
				),
				array(
					array( 'field_test_post_object' => $this->public_id ),
					array( 'field_test_post_object' => $this->private_id ),
				),
				$repeater
			)
		);

		$flexible = array(
			'key'     => 'field_flexible',
			'type'    => 'flexible_content',
			'layouts' => array(
				array(
					'name'       => 'layout',
					'sub_fields' => array( $post_object ),
				),
			),
		);
		$this->assertSame(
			array(
				array(
					'acf_fc_layout'    => 'layout',
					'test_post_object' => $this->draft_id,
				),
			),
			acf_rest_sanitize_reference_data(
				array(
					array(
						'acf_fc_layout'    => 'layout',
						'test_post_object' => get_post( $this->draft_id ),
					),
				),
				array(
					array(
						'acf_fc_layout'          => 'layout',
						'field_test_post_object' => $this->draft_id,
					),
				),
				$flexible
			)
		);
	}

	/**
	 * Flexible Content rows are reduced by the layout they were saved with: the last one when layouts share a name.
	 */
	public function test_flexible_content_rows_use_their_stored_layout() {
		$image       = $this->field( 'image' );
		$post_object = $this->field( 'post_object' );
		$text        = $this->field( 'text' );

		$flexible = array(
			'key'     => 'field_flexible',
			'name'    => 'test_flexible',
			'_name'   => 'test_flexible',
			'type'    => 'flexible_content',
			'layouts' => array(
				array(
					'name'       => 'layout',
					'sub_fields' => array( $text ),
				),
				array(
					'name'       => 'layout',
					'sub_fields' => array( $image ),
				),
			),
		);
		$expanded = array(
			array(
				'acf_fc_layout' => 'layout',
				'test_image'    => array( 'ID' => $this->draft_id ),
			),
		);
		$raw      = array(
			array(
				'acf_fc_layout'    => 'layout',
				'field_test_image' => $this->draft_id,
			),
		);
		$reduced  = array(
			array(
				'acf_fc_layout' => 'layout',
				'test_image'    => $this->draft_id,
			),
		);

		$this->assertSame( $reduced, acf_rest_sanitize_reference_data( $expanded, $raw, $flexible ), 'Layouts sharing a name' );

		$group = array(
			'key'        => 'field_group',
			'type'       => 'group',
			'sub_fields' => array( $flexible ),
		);
		$this->assertSame(
			array( 'test_flexible' => $reduced ),
			acf_rest_sanitize_reference_data( array( 'test_flexible' => $expanded ), array( 'field_flexible' => $raw ), $group ),
			'Layouts sharing a name inside a Group'
		);

		$readable = array(
			array(
				'acf_fc_layout' => 'layout',
				'test_image'    => array( 'ID' => $this->public_id ),
			),
		);
		$this->assertSame(
			$readable,
			acf_rest_sanitize_reference_data(
				$readable,
				array(
					array(
						'acf_fc_layout'    => 'layout',
						'field_test_image' => $this->public_id,
					),
				),
				$flexible
			),
			'Readable references stay expanded'
		);

		$flexible['layouts'] = array(
			array(
				'name'       => 'layout',
				'sub_fields' => array(
					array_merge(
						$text,
						array(
							'name'  => 'acf_fc_layout',
							'_name' => 'acf_fc_layout',
						)
					),
					$post_object,
				),
			),
		);
		$this->assertSame(
			array(
				array(
					'acf_fc_layout'    => 'not a layout',
					'test_post_object' => $this->private_id,
				),
			),
			acf_rest_sanitize_reference_data(
				array(
					array(
						'acf_fc_layout'    => 'not a layout',
						'test_post_object' => get_post( $this->private_id ),
					),
				),
				array(
					array(
						'acf_fc_layout'          => 'layout',
						'field_test_text'        => 'not a layout',
						'field_test_post_object' => $this->private_id,
					),
				),
				$flexible
			),
			'Subfield named like the layout key'
		);
	}

	// =========================================================================
	// Wiring
	// =========================================================================

	/**
	 * Standard REST formatting reduces unreadable references, and the sanitizer
	 * is hooked to the REST format filter.
	 */
	public function test_standard_rest_formatting_reduces_unreadable_references() {
		$field = $this->field( 'file' );

		// Stand in for the File field expanding its stored ID.
		$this->add_test_filter(
			'acf/format_value/type=file',
			function ( $value ) {
				return array(
					'ID'  => (int) $value,
					'url' => 'https://example.test/file-' . (int) $value,
				);
			}
		);

		$this->assertSame( 10, has_filter( 'acf/rest/format_value_for_rest', 'acf_rest_apply_reference_sanitizer' ) );
		$this->assertSame( $this->draft_id, acf_format_value_for_rest( $this->draft_id, $this->public_id, $field, 'standard' ) );
		acf_get_store( 'values' )->reset();
		$this->assertSame(
			array(
				'ID'  => $this->public_id,
				'url' => 'https://example.test/file-' . $this->public_id,
			),
			acf_format_value_for_rest( $this->public_id, $this->public_id, $field, 'standard' )
		);
	}

	/**
	 * The standard value used for the `_source` REST output reduces unreadable
	 * references too, without going through the REST format filter.
	 */
	public function test_source_value_reduces_unreadable_references() {
		$field = $this->field( 'file' );

		$this->add_test_filter(
			'acf/format_value/type=file',
			function ( $value ) {
				return array(
					'ID'  => (int) $value,
					'url' => 'https://example.test/file-' . (int) $value,
				);
			}
		);
		remove_filter( 'acf/rest/format_value_for_rest', 'acf_rest_apply_reference_sanitizer', 10 );

		$draft = scf_rest_format_standard_value( $this->draft_id, $this->public_id, $field );
		acf_get_store( 'values' )->reset();
		$public = scf_rest_format_standard_value( $this->public_id, $this->public_id, $field );

		add_filter( 'acf/rest/format_value_for_rest', 'acf_rest_apply_reference_sanitizer', 10, 5 );

		$this->assertSame( $this->draft_id, $draft );
		$this->assertSame(
			array(
				'ID'  => $this->public_id,
				'url' => 'https://example.test/file-' . $this->public_id,
			),
			$public
		);
	}

	/**
	 * Light formatting is left alone for fields other than Image and File.
	 */
	public function test_light_format_is_not_changed() {
		foreach ( array( 'relationship', 'post_object', 'gallery', 'icon_picker', 'link', 'group', 'repeater', 'flexible_content' ) as $type ) {
			$this->assertSame( 'light value', acf_rest_apply_reference_sanitizer( 'light value', $this->public_id, $this->field( $type ), $this->draft_id, 'light' ), $type );
		}
	}

	/**
	 * Light formatting keeps media the visitor can read whose post type isn't shown in the REST API.
	 */
	public function test_light_format_keeps_readable_media_of_post_types_hidden_from_rest() {
		register_post_type(
			'scf_no_rest',
			array(
				'public'       => true,
				'show_in_rest' => false,
			)
		);
		$parent_id     = wp_insert_post(
			array(
				'post_title'  => 'Published, not in REST',
				'post_status' => 'publish',
				'post_type'   => 'scf_no_rest',
			)
		);
		$attachment_id = wp_insert_attachment(
			array(
				'post_title'     => 'Media',
				'post_mime_type' => 'image/jpeg',
				'post_status'    => 'inherit',
			),
			'media.jpg',
			$parent_id
		);
		$expanded      = array(
			'ID'  => $attachment_id,
			'url' => 'https://example.test/media.jpg',
		);

		$value = acf_rest_apply_reference_sanitizer( $expanded, $this->public_id, $this->field( 'image' ), $attachment_id, 'light' );

		wp_delete_post( $attachment_id, true );
		wp_delete_post( $parent_id, true );
		unregister_post_type( 'scf_no_rest' );

		$this->assertSame( $expanded, $value );
	}

	// =========================================================================
	// Link fields
	// =========================================================================

	/**
	 * A legacy Link post ID the visitor can't read is reduced to the ID in standard REST formatting,
	 * and in the `_source` output.
	 */
	public function test_link_reduces_unreadable_legacy_post_id() {
		$field = $this->link_field();

		foreach ( array( $this->private_id, $this->draft_id ) as $post_id ) {
			$this->assertSame( $post_id, acf_format_value_for_rest( (string) $post_id, $this->public_id, $field, 'standard' ) );
			acf_get_store( 'values' )->reset();
			$this->assertSame( $post_id, scf_rest_format_standard_value( (string) $post_id, $this->public_id, $field ) );
			acf_get_store( 'values' )->reset();
		}
	}

	/**
	 * Links the visitor can read, and links typed in with a URL, keep their standard format.
	 */
	public function test_link_keeps_readable_and_typed_in_links() {
		$field = $this->link_field();

		$expanded = array(
			'title'  => 'Reference publish',
			'url'    => get_permalink( $this->public_id ),
			'target' => '',
		);
		$this->assertSame( $expanded, acf_format_value_for_rest( (string) $this->public_id, $this->public_id, $field, 'standard' ) );
		acf_get_store( 'values' )->reset();
		$this->assertSame( $expanded, scf_rest_format_standard_value( (string) $this->public_id, $this->public_id, $field ) );
		acf_get_store( 'values' )->reset();

		// A title that looks like a post ID isn't one.
		$link = array(
			'title'  => (string) $this->private_id,
			'url'    => 'https://example.com/',
			'target' => '_blank',
		);
		$this->assertSame( $link, acf_format_value_for_rest( $link, $this->public_id, $field, 'standard' ) );
		acf_get_store( 'values' )->reset();
		$this->assertSame( $link, scf_rest_format_standard_value( $link, $this->public_id, $field ) );
	}

	/**
	 * Users who can read the post a legacy Link ID names keep the expanded link.
	 */
	public function test_link_keeps_legacy_post_id_for_users_who_can_read_it() {
		$this->set_role( 'editor' );

		$this->assertSame(
			array(
				'title'  => 'Private: Reference private',
				'url'    => get_permalink( $this->private_id ),
				'target' => '',
			),
			scf_rest_format_standard_value( (string) $this->private_id, $this->public_id, $this->link_field() )
		);
	}

	// =========================================================================
	// Page Link fields
	// =========================================================================

	/**
	 * A Page Link to a post the visitor can't read is reduced to the ID in standard REST formatting,
	 * and in the `_source` output.
	 */
	public function test_page_link_reduces_unreadable_post() {
		$field = $this->page_link_field();

		foreach ( array( $this->private_id, $this->draft_id ) as $post_id ) {
			$this->assertSame( $post_id, acf_format_value_for_rest( (string) $post_id, $this->public_id, $field, 'standard' ) );
			acf_get_store( 'values' )->reset();
			$this->assertSame( $post_id, scf_rest_format_standard_value( (string) $post_id, $this->public_id, $field ) );
			acf_get_store( 'values' )->reset();
		}
	}

	/**
	 * A multiple Page Link with a post the visitor can't read is reduced to the IDs and archive URLs
	 * `acf_format=light` returns.
	 */
	public function test_page_link_multiple_values_are_all_or_nothing() {
		$field   = $this->page_link_field( array( 'multiple' => 1 ) );
		$archive = 'https://example.org/archive/';
		$value   = array( $archive, (string) $this->private_id, (string) $this->public_id );

		$this->assertSame( array( $archive, $this->private_id, $this->public_id ), acf_format_value_for_rest( $value, $this->public_id, $field, 'standard' ) );
		acf_get_store( 'values' )->reset();
		$this->assertSame( array( $archive, $this->private_id, $this->public_id ), scf_rest_format_standard_value( $value, $this->public_id, $field ) );
	}

	/**
	 * Page Links to posts the visitor can read, and archive URLs, keep their standard format.
	 */
	public function test_page_link_keeps_readable_posts_and_archive_urls() {
		$field   = $this->page_link_field( array( 'multiple' => 1 ) );
		$archive = 'https://example.org/archive/';

		$this->assertSame(
			array( $archive, get_permalink( $this->public_id ) ),
			acf_format_value_for_rest( array( $archive, (string) $this->public_id ), $this->public_id, $field, 'standard' )
		);
		acf_get_store( 'values' )->reset();
		$this->assertSame(
			get_permalink( $this->public_id ),
			scf_rest_format_standard_value( (string) $this->public_id, $this->public_id, $this->page_link_field() )
		);
		acf_get_store( 'values' )->reset();
		$this->assertSame( $archive, scf_rest_format_standard_value( $archive, $this->public_id, $this->page_link_field() ) );
	}

	/**
	 * IDs of posts that no longer exist don't reduce a Page Link, as there's nothing to hide.
	 */
	public function test_page_link_skips_deleted_posts() {
		$deleted = $this->create_post( 'publish' );
		wp_delete_post( $deleted, true );

		$this->assertSame(
			array( get_permalink( $this->public_id ) ),
			scf_rest_format_standard_value( array( (string) $this->public_id, (string) $deleted ), $this->public_id, $this->page_link_field( array( 'multiple' => 1 ) ) )
		);
	}

	/**
	 * Users who can read the linked post keep its permalink.
	 */
	public function test_page_link_keeps_post_for_users_who_can_read_it() {
		$this->set_role( 'editor' );

		$this->assertSame(
			get_permalink( $this->private_id ),
			scf_rest_format_standard_value( (string) $this->private_id, $this->public_id, $this->page_link_field() )
		);
	}

	// =========================================================================
	// Helpers
	// =========================================================================

	/**
	 * Builds a field array of the given type.
	 *
	 * @param string $type The field type.
	 * @return array
	 */
	private function field( $type ) {
		return array(
			'key'   => 'field_test_' . $type,
			'name'  => 'test_' . $type,
			'_name' => 'test_' . $type,
			'type'  => $type,
		);
	}

	/**
	 * Builds a Link field array, registering the Link field type if needed.
	 *
	 * @return array
	 */
	private function link_field() {
		if ( ! class_exists( 'acf_field_link' ) ) {
			acf_include( 'includes/fields/class-acf-field-link.php' );
		} elseif ( ! has_filter( 'acf/format_value/type=link' ) ) {
			acf_register_field_type( 'acf_field_link' );
		}

		return array_merge( $this->field( 'link' ), array( 'return_format' => 'array' ) );
	}

	/**
	 * Builds a Page Link field array that allows archives, registering the Page Link field type if needed.
	 *
	 * @param array $settings Extra field settings.
	 * @return array
	 */
	private function page_link_field( $settings = array() ) {
		if ( ! class_exists( 'acf_field_page_link' ) ) {
			acf_include( 'includes/fields/class-acf-field-page_link.php' );
		} elseif ( ! has_filter( 'acf/format_value/type=page_link' ) ) {
			acf_register_field_type( 'acf_field_page_link' );
		}

		// WorDBless doesn't run queries, so load the posts the field asks for directly.
		$this->add_test_filter(
			'posts_pre_query',
			function ( $posts, $query ) {
				$ids = $query->get( 'post__in' );

				return $ids ? array_values( array_filter( array_map( 'get_post', $ids ) ) ) : $posts;
			},
			10,
			2
		);

		return array_merge(
			$this->field( 'page_link' ),
			array(
				'post_type'      => array(),
				'allow_archives' => 1,
				'multiple'       => 0,
			),
			$settings
		);
	}

	/**
	 * Creates a post with the given status.
	 *
	 * @param string $status The post status.
	 * @return int
	 */
	private function create_post( $status ) {
		return wp_insert_post(
			array(
				'post_title'  => 'Reference ' . $status,
				'post_status' => $status,
				'post_type'   => 'post',
			)
		);
	}

	/**
	 * Creates a published, password-protected post.
	 *
	 * @return int
	 */
	private function create_protected_post() {
		return wp_insert_post(
			array(
				'post_title'    => 'Reference protected',
				'post_status'   => 'publish',
				'post_type'     => 'post',
				'post_content'  => 'Protected body',
				'post_password' => 'secret',
			)
		);
	}

	/**
	 * Logs in a new user with the given role.
	 *
	 * @param string $role The role.
	 */
	private function set_role( $role ) {
		wp_set_current_user(
			wp_insert_user(
				array(
					'user_login' => $role . '_' . uniqid(),
					'user_pass'  => 'password',
					'role'       => $role,
				)
			)
		);
	}

	/**
	 * Adds and tracks a test-specific filter.
	 *
	 * @param string   $hook          Filter name.
	 * @param callable $callback      Filter callback.
	 * @param int      $priority      Filter priority.
	 * @param int      $accepted_args Accepted argument count.
	 */
	private function add_test_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		add_filter( $hook, $callback, $priority, $accepted_args );

		$this->test_filters[] = array(
			'hook'     => $hook,
			'callback' => $callback,
			'priority' => $priority,
		);
	}
}
