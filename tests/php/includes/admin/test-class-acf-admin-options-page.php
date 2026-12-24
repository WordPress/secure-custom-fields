<?php
/**
 * Tests for includes/admin/class-acf-admin-options-page.php.
 *
 * Covers field-group discovery and the top-level field allowlist used when an
 * Options Page submission is validated and saved.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

// phpcs:disable Generic.Files.OneObjectStructurePerFile.MultipleFound -- Test subclass exposes protected helpers.

acf_include( 'includes/admin/class-acf-admin-options-page.php' );

/**
 * Exposes the Options Page save-scope helpers for unit testing.
 */
class Testable_ACF_Admin_Options_Page extends acf_admin_options_page {

	/**
	 * Whether to act as on multisite. WorDBless defines MULTISITE as false.
	 *
	 * @var bool
	 */
	public $multisite = false;

	/**
	 * Overrides the environment check only.
	 *
	 * @return bool
	 */
	protected function should_check_stored_user(): bool {
		return $this->multisite;
	}

	/**
	 * Exposes get_options_page_field_groups().
	 *
	 * @return array
	 */
	public function get_test_field_groups() {
		return $this->get_options_page_field_groups();
	}

	/**
	 * Exposes get_options_page_allowed_field_keys().
	 *
	 * @return array
	 */
	public function get_test_allowed_field_keys() {
		return $this->get_options_page_allowed_field_keys();
	}

	/**
	 * Exposes filter_options_page_field_values().
	 *
	 * @param array $values Submitted ACF values.
	 * @return array
	 */
	public function filter_test_field_values( array $values ): array {
		return $this->filter_options_page_field_values( $values );
	}

	/**
	 * Saves test values through the Options Page handler.
	 *
	 * @param array $values Submitted ACF values.
	 * @return bool
	 */
	public function save_test_values( array $values ): bool {
		$_POST['acf'] = $this->filter_options_page_field_values( $values );

		return $this->save_options_page_values();
	}

	/**
	 * Returns whether the last save blocked any submitted values.
	 *
	 * @return bool
	 */
	public function last_save_blocked_values(): bool {
		return $this->blocked_option_values;
	}
}

/**
 * Tests for the administrative Options Page save scope.
 */
class Test_ACF_Admin_Options_Page extends BaseTestCase {

	/**
	 * Menu slug for the lower-capability test page.
	 *
	 * @var string
	 */
	private const LOW_PAGE_SLUG = 'scf-test-low-options';

	/**
	 * Menu slug for the protected test page.
	 *
	 * @var string
	 */
	private const PROTECTED_PAGE_SLUG = 'scf-test-protected-options';

	/**
	 * Options Page instance under test.
	 *
	 * @var Testable_ACF_Admin_Options_Page
	 */
	private $options_page;

	/**
	 * Test filters that must be removed during cleanup.
	 *
	 * @var array
	 */
	private $test_filters = array();

	/**
	 * Sets up isolated local field groups and the required field-type hooks.
	 */
	public function set_up() {
		parent::set_up();

		acf_reset_local();
		acf_enable_local();
		acf_enable_filter( 'clone' );
		acf_reset_validation_errors();

		foreach ( array( 'local-empty', 'fields', 'field-groups', 'values' ) as $store_name ) {
			$store = acf_get_store( $store_name );
			if ( $store ) {
				$store->reset();
			}
		}

		$this->ensure_field_types();
		$this->ensure_options_page_location();

		if ( ! has_filter( 'acf/load_field_groups', '_acf_apply_get_local_internal_posts' ) ) {
			add_filter( 'acf/load_field_groups', '_acf_apply_get_local_internal_posts', 20, 2 );
		}

		$this->options_page       = new Testable_ACF_Admin_Options_Page();
		$this->options_page->page = $this->make_page( self::LOW_PAGE_SLUG );

		wp_set_current_user( 0 );

		$_POST    = array();
		$_REQUEST = array();
	}

	/**
	 * Removes local fields, request data, filters, and validation state.
	 */
	public function tear_down() {
		foreach ( $this->test_filters as $filter ) {
			remove_filter( $filter['hook'], $filter['callback'], $filter['priority'] );
		}

		$this->test_filters = array();

		acf_reset_validation_errors();
		acf_reset_local();
		acf_enable_local();
		acf_enable_filter( 'clone' );

		foreach ( array( 'local-empty', 'fields', 'field-groups', 'values' ) as $store_name ) {
			$store = acf_get_store( $store_name );
			if ( $store ) {
				$store->reset();
			}
		}

		$_POST    = array();
		$_REQUEST = array();
		wp_set_current_user( 0 );

		parent::tear_down();
	}

	/**
	 * Foreign required fields are removed before validation, while an allowed
	 * required field continues to produce its normal validation error.
	 */
	public function test_filtered_values_validate_only_required_fields_on_current_page() {
		$this->add_page_group(
			'group_low_required',
			self::LOW_PAGE_SLUG,
			array( $this->make_text_field( 'field_low_required', array( 'required' => 1 ) ) )
		);
		$this->add_page_group(
			'group_protected_required',
			self::PROTECTED_PAGE_SLUG,
			array( $this->make_text_field( 'field_protected_required', array( 'required' => 1 ) ) )
		);

		$_POST['acf'] = $this->options_page->filter_test_field_values(
			array(
				'field_low_required'       => 'low-updated',
				'field_protected_required' => '',
			)
		);

		$this->assertTrue( acf_validate_save_post() );
		$this->assertFalse( acf_get_validation_error( 'acf[field_protected_required]' ) );

		acf_reset_validation_errors();
		$_POST['acf'] = $this->options_page->filter_test_field_values(
			array(
				'field_low_required'       => '',
				'field_protected_required' => 'protected-original',
			)
		);

		$this->assertFalse( acf_validate_save_post() );
		$this->assertIsArray( acf_get_validation_error( 'acf[field_low_required]' ) );
		$this->assertFalse( acf_get_validation_error( 'acf[field_protected_required]' ) );
	}

	/**
	 * All groups assigned to the current page contribute roots to the allowlist.
	 */
	public function test_get_field_groups_and_allowed_keys_include_multiple_current_page_groups() {
		$this->add_page_group(
			'group_low_first',
			self::LOW_PAGE_SLUG,
			array( $this->make_text_field( 'field_low_first' ) ),
			'Low First'
		);
		$this->add_page_group(
			'group_low_second',
			self::LOW_PAGE_SLUG,
			array( $this->make_text_field( 'field_low_second' ) ),
			'Low Second'
		);
		$this->add_page_group(
			'group_protected_multiple',
			self::PROTECTED_PAGE_SLUG,
			array( $this->make_text_field( 'field_protected_multiple' ) )
		);

		$group_keys = wp_list_pluck( $this->options_page->get_test_field_groups(), 'key' );
		$allowed    = $this->options_page->get_test_allowed_field_keys();

		$this->assertSame( array( 'group_low_first', 'group_low_second' ), array_values( $group_keys ) );
		$this->assertSame( array( 'field_low_first', 'field_low_second' ), $allowed );
	}

	/**
	 * Group, repeater, and flexible-content payloads remain intact below their
	 * allowed top-level roots.
	 */
	public function test_filter_field_values_preserves_nested_field_payloads() {
		$this->add_page_group(
			'group_low_nested',
			self::LOW_PAGE_SLUG,
			array(
				array(
					'key'        => 'field_low_group',
					'name'       => 'low_group',
					'label'      => 'Low Group',
					'type'       => 'group',
					'sub_fields' => array(
						$this->make_text_field( 'field_low_group_text' ),
					),
				),
				array(
					'key'           => 'field_low_repeater',
					'name'          => 'low_repeater',
					'label'         => 'Low Repeater',
					'type'          => 'repeater',
					'pagination'    => 1,
					'rows_per_page' => 2,
					'sub_fields'    => array(
						$this->make_text_field( 'field_low_repeater_text' ),
					),
				),
				array(
					'key'     => 'field_low_flexible',
					'name'    => 'low_flexible',
					'label'   => 'Low Flexible',
					'type'    => 'flexible_content',
					'layouts' => array(
						array(
							'key'        => 'layout_low_text',
							'name'       => 'low_text',
							'label'      => 'Low Text',
							'display'    => 'block',
							'sub_fields' => array(
								$this->make_text_field( 'field_low_flexible_text' ),
							),
						),
					),
				),
			)
		);
		$this->add_page_group(
			'group_protected_nested',
			self::PROTECTED_PAGE_SLUG,
			array( $this->make_text_field( 'field_protected_nested' ) )
		);

		$allowed_values = array(
			'field_low_group'    => array(
				'field_low_group_text' => 'group-value',
			),
			'field_low_repeater' => array(
				'row-4' => array(
					'field_low_repeater_text' => 'repeater-value',
				),
				'row-5' => array(
					'field_low_repeater_text' => 'repeater-second-value',
				),
			),
			'field_low_flexible' => array(
				'row-0' => array(
					'acf_fc_layout'           => 'low_text',
					'field_low_flexible_text' => 'flexible-value',
				),
			),
		);

		$this->assertSame(
			$allowed_values,
			$this->options_page->filter_test_field_values(
				$allowed_values + array( 'field_protected_nested' => 'attempted-overwrite' )
			)
		);
	}

	/**
	 * Group clones use their field key as the root, while seamless clones use
	 * the clone key extracted from each expanded field's input prefix.
	 */
	public function test_allowed_keys_discover_group_and_seamless_clone_roots() {
		$this->add_page_group(
			'group_clone_sources',
			self::PROTECTED_PAGE_SLUG,
			array(
				$this->make_text_field( 'field_clone_group_source' ),
				$this->make_text_field( 'field_clone_seamless_source' ),
			)
		);
		$this->add_page_group(
			'group_low_clones',
			self::LOW_PAGE_SLUG,
			array(
				array(
					'key'          => 'field_low_clone_group',
					'name'         => 'low_clone_group',
					'label'        => 'Low Clone Group',
					'type'         => 'clone',
					'display'      => 'group',
					'clone'        => array( 'field_clone_group_source' ),
					'prefix_label' => 0,
					'prefix_name'  => 0,
				),
				array(
					'key'          => 'field_low_clone_seamless',
					'name'         => 'low_clone_seamless',
					'label'        => 'Low Clone Seamless',
					'type'         => 'clone',
					'display'      => 'seamless',
					'clone'        => array( 'field_clone_seamless_source' ),
					'prefix_label' => 0,
					'prefix_name'  => 0,
				),
			)
		);

		$allowed = $this->options_page->get_test_allowed_field_keys();

		$this->assertContains( 'field_low_clone_group', $allowed );
		$this->assertContains( 'field_low_clone_seamless', $allowed );
		$this->assertNotContains( 'field_clone_seamless_source', $allowed );
		$this->assertNotContains( 'field_low_clone_seamless_field_clone_seamless_source', $allowed );

		$clone_values = array(
			'field_low_clone_group'    => array(
				'field_clone_group_source' => 'group-clone-value',
			),
			'field_low_clone_seamless' => array(
				'field_clone_seamless_source' => 'seamless-clone-value',
			),
		);

		$this->assertSame(
			$clone_values,
			$this->options_page->filter_test_field_values(
				$clone_values + array( 'field_clone_seamless_source' => 'unscoped-root' )
			)
		);
	}

	/**
	 * A seamless clone of a seamless clone flattens into subfields with a
	 * single-segment input prefix naming the outer clone, which is the
	 * submitted top-level root.
	 */
	public function test_allowed_keys_discover_nested_seamless_clone_root() {
		$this->add_page_group(
			'group_nested_clone_source',
			self::PROTECTED_PAGE_SLUG,
			array( $this->make_text_field( 'field_nested_clone_text' ) )
		);
		$this->add_page_group(
			'group_nested_clone_inner',
			self::PROTECTED_PAGE_SLUG,
			array(
				array(
					'key'          => 'field_nested_inner_clone',
					'name'         => 'nested_inner_clone',
					'label'        => 'Nested Inner Clone',
					'type'         => 'clone',
					'display'      => 'seamless',
					'clone'        => array( 'field_nested_clone_text' ),
					'prefix_label' => 0,
					'prefix_name'  => 0,
				),
			)
		);
		$this->add_page_group(
			'group_low_nested_outer',
			self::LOW_PAGE_SLUG,
			array(
				array(
					'key'          => 'field_low_nested_outer_clone',
					'name'         => 'low_nested_outer_clone',
					'label'        => 'Low Nested Outer Clone',
					'type'         => 'clone',
					'display'      => 'seamless',
					'clone'        => array( 'field_nested_inner_clone' ),
					'prefix_label' => 0,
					'prefix_name'  => 0,
				),
			)
		);

		$this->assertSame(
			array( 'field_low_nested_outer_clone' ),
			$this->options_page->get_test_allowed_field_keys()
		);
	}

	/**
	 * Each page accepts only its own fields when both pages use the same
	 * custom post_id.
	 */
	public function test_shared_custom_post_id_scopes_each_page_to_its_own_fields() {
		$shared_post_id = 'shared-options-protected-save';

		$this->add_page_group(
			'group_low_protected_save',
			self::LOW_PAGE_SLUG,
			array( $this->make_text_field( 'field_low_protected_save' ) )
		);
		$this->add_page_group(
			'group_protected_save',
			self::PROTECTED_PAGE_SLUG,
			array( $this->make_text_field( 'field_protected_save' ) )
		);

		$this->options_page->page = $this->make_page( self::LOW_PAGE_SLUG, $shared_post_id );

		$this->assertSame(
			array( 'field_low_protected_save' => 'low-updated' ),
			$this->options_page->filter_test_field_values(
				array(
					'field_low_protected_save' => 'low-updated',
					'field_protected_save'     => 'attempted-overwrite',
				)
			)
		);

		$this->options_page->page = $this->make_page( self::PROTECTED_PAGE_SLUG, $shared_post_id );

		$this->assertSame(
			array( 'field_protected_save' => 'protected-updated' ),
			$this->options_page->filter_test_field_values(
				array(
					'field_low_protected_save' => 'attempted-overwrite',
					'field_protected_save'     => 'protected-updated',
				)
			)
		);
	}

	/**
	 * An Author cannot overwrite unowned options with array or nested scalar values.
	 */
	public function test_low_capability_user_cannot_adopt_or_overwrite_unowned_options() {
		global $wp_roles;

		$missing                   = new stdClass();
		$roles_option              = 'wp_user_roles';
		$roles_reference           = '_' . $roles_option;
		$nested_parent_option      = 'wp_user_nested';
		$nested_parent_reference   = '_' . $nested_parent_option;
		$nested_canary_option      = 'wp_user_nested_canary';
		$nested_canary_reference   = '_' . $nested_canary_option;
		$original_roles            = get_option( $roles_option, $missing );
		$original_roles_reference  = get_option( $roles_reference, $missing );
		$original_nested_parent    = get_option( $nested_parent_option, $missing );
		$original_parent_reference = get_option( $nested_parent_reference, $missing );
		$original_canary           = get_option( $nested_canary_option, $missing );
		$original_canary_reference = get_option( $nested_canary_reference, $missing );

		try {
			$wp_roles->for_site();
			$role_definitions = $wp_roles->roles;
			$crafted_roles    = array(
				'author' => array(
					'name'         => 'Author',
					'capabilities' => array(
						'read'             => 1,
						'edit_posts'       => 1,
						'publish_posts'    => 1,
						'upload_files'     => 1,
						'manage_options'   => 1,
						'activate_plugins' => 1,
					),
				),
			);

			update_option( $roles_option, $role_definitions );
			delete_option( $roles_reference );
			update_option( $nested_canary_option, 'foreign-scalar-original' );
			delete_option( $nested_canary_reference );

			$author_id = wp_insert_user(
				array(
					'user_login' => 'scf_options_collision_author',
					'user_pass'  => 'password',
					'user_email' => 'scf-options-collision-author@example.com',
					'role'       => 'author',
				)
			);

			$this->assertIsInt( $author_id );
			wp_set_current_user( $author_id );
			$this->assertFalse( current_user_can( 'manage_options' ) );
			$this->assertFalse( current_user_can( 'activate_plugins' ) );

			$this->add_page_group(
				'group_options_collision',
				self::LOW_PAGE_SLUG,
				array(
					$this->make_text_field(
						'field_options_collision_roles',
						array( 'name' => 'roles' )
					),
					array(
						'key'        => 'field_options_collision_nested',
						'name'       => 'nested',
						'label'      => 'Nested',
						'type'       => 'group',
						'sub_fields' => array(
							$this->make_text_field(
								'field_options_collision_canary',
								array( 'name' => 'canary' )
							),
						),
					),
				)
			);
			$this->options_page->page = $this->make_page( self::LOW_PAGE_SLUG, 'wp_user' );

			$this->assertTrue(
				$this->options_page->save_test_values(
					array(
						'field_options_collision_roles'  => $crafted_roles,
						'field_options_collision_nested' => array(
							'field_options_collision_canary' => 'attacker-scalar',
						),
					)
				)
			);

			$this->assertTrue( $this->options_page->last_save_blocked_values() );
			$this->assertSame( $role_definitions, get_option( $roles_option ) );
			$this->assertSame( 'foreign-scalar-original', get_option( $nested_canary_option ) );
			$this->assertSame( $missing, get_option( $roles_reference, $missing ) );
			$this->assertSame( $missing, get_option( $nested_canary_reference, $missing ) );

			$wp_roles->for_site();
			wp_set_current_user( 0 );
			wp_set_current_user( $author_id );
			$this->assertFalse( current_user_can( 'manage_options' ) );
			$this->assertFalse( current_user_can( 'activate_plugins' ) );
		} finally {
			wp_set_current_user( 0 );
			$this->restore_test_option( $roles_option, $original_roles, $missing );
			$this->restore_test_option( $roles_reference, $original_roles_reference, $missing );
			$this->restore_test_option( $nested_parent_option, $original_nested_parent, $missing );
			$this->restore_test_option( $nested_parent_reference, $original_parent_reference, $missing );
			$this->restore_test_option( $nested_canary_option, $original_canary, $missing );
			$this->restore_test_option( $nested_canary_reference, $original_canary_reference, $missing );
			$wp_roles->for_site();
		}
	}

	/**
	 * On multisite, the administrator of one site cannot overwrite the site's roles.
	 */
	public function test_site_administrator_cannot_overwrite_roles_on_multisite() {
		// WorDBless defines MULTISITE as false, so map the capability as WordPress does on multisite.
		$this->add_test_filter(
			'map_meta_cap',
			static function ( $caps, $cap ) {
				return 'setup_network' === $cap ? array( 'manage_network_options' ) : $caps;
			},
			10,
			2
		);

		$user_id = wp_insert_user(
			array(
				'user_login' => 'scf_site_administrator',
				'user_pass'  => 'password',
				'role'       => 'administrator',
			)
		);
		wp_set_current_user( $user_id );
		$this->assertTrue( current_user_can( 'manage_options' ) );

		$this->add_page_group(
			'group_multisite_roles',
			self::LOW_PAGE_SLUG,
			array( $this->make_text_field( 'field_multisite_roles', array( 'name' => 'roles' ) ) )
		);
		$this->options_page->page = $this->make_page( self::LOW_PAGE_SLUG, 'wp_user' );

		$missing = new stdClass();
		$roles   = get_option( 'wp_user_roles', $missing );

		try {
			$this->options_page->save_test_values(
				array(
					'field_multisite_roles' => array(
						'administrator' => array( 'capabilities' => array( 'manage_network_users' => 1 ) ),
					),
				)
			);

			$this->assertTrue( $this->options_page->last_save_blocked_values() );
			$this->assertEquals( $roles, get_option( 'wp_user_roles', $missing ) );
		} finally {
			$this->restore_test_option( 'wp_user_roles', $roles, $missing );
			delete_option( '_wp_user_roles' );
		}
	}

	/**
	 * A malformed Group value cannot delete an unowned child option.
	 */
	public function test_group_value_cannot_delete_unowned_child_option() {
		$missing              = new stdClass();
		$option_name          = 'scf_delete_storage_child';
		$reference_name       = '_' . $option_name;
		$parent_option        = 'scf_delete_storage';
		$parent_reference     = '_' . $parent_option;
		$field_key            = 'field_options_collision_delete_group';
		$original_value       = get_option( $option_name, $missing );
		$original_reference   = get_option( $reference_name, $missing );
		$original_parent      = get_option( $parent_option, $missing );
		$original_parent_meta = get_option( $parent_reference, $missing );

		try {
			update_option( $option_name, 'foreign-original' );
			delete_option( $reference_name );
			delete_option( $parent_option );
			delete_option( $parent_reference );

			$this->add_page_group(
				'group_options_collision_delete',
				self::LOW_PAGE_SLUG,
				array(
					array(
						'key'        => $field_key,
						'name'       => 'storage',
						'label'      => 'Delete Group',
						'type'       => 'group',
						'sub_fields' => array(
							$this->make_text_field(
								'field_options_collision_delete_child',
								array( 'name' => 'child' )
							),
						),
					),
				)
			);
			$this->options_page->page = $this->make_page( self::LOW_PAGE_SLUG, 'scf_delete' );

			$this->assertTrue(
				$this->options_page->save_test_values(
					array( $field_key => 'crafted-scalar-causes-group-delete' )
				)
			);
			$this->assertSame( 'foreign-original', get_option( $option_name ) );
			$this->assertSame( $missing, get_option( $reference_name, $missing ) );
		} finally {
			$this->restore_test_option( $option_name, $original_value, $missing );
			$this->restore_test_option( $reference_name, $original_reference, $missing );
			$this->restore_test_option( $parent_option, $original_parent, $missing );
			$this->restore_test_option( $parent_reference, $original_parent_meta, $missing );
		}
	}

	/**
	 * Flexible Content cannot overwrite unowned layout metadata.
	 */
	public function test_flexible_content_cannot_overwrite_unowned_layout_metadata() {
		$missing               = new stdClass();
		$parent_option         = 'scf_flex_storage_content';
		$parent_reference      = '_' . $parent_option;
		$layout_meta_option    = 'scf_flex_storage__content_layout_meta';
		$layout_meta_reference = '_' . $layout_meta_option;
		$original_parent       = get_option( $parent_option, $missing );
		$original_reference    = get_option( $parent_reference, $missing );
		$original_layout_meta  = get_option( $layout_meta_option, $missing );
		$original_layout_ref   = get_option( $layout_meta_reference, $missing );

		try {
			delete_option( $parent_option );
			delete_option( $parent_reference );
			update_option( $layout_meta_option, 'foreign-flex-metadata' );
			delete_option( $layout_meta_reference );

			$this->add_page_group(
				'group_options_collision_flexible',
				self::LOW_PAGE_SLUG,
				array(
					array(
						'key'     => 'field_options_collision_flexible',
						'name'    => 'content',
						'label'   => 'Flexible Content',
						'type'    => 'flexible_content',
						'layouts' => array(),
					),
				)
			);
			$this->options_page->page = $this->make_page( self::LOW_PAGE_SLUG, 'scf_flex_storage' );

			$this->assertTrue(
				$this->options_page->save_test_values(
					array( 'field_options_collision_flexible' => array() )
				)
			);
			$this->assertSame( 'foreign-flex-metadata', get_option( $layout_meta_option ) );
			$this->assertSame( $missing, get_option( $layout_meta_reference, $missing ) );
			$this->assertSame( $missing, get_option( $parent_option, $missing ) );
			$this->assertSame( $missing, get_option( $parent_reference, $missing ) );
		} finally {
			$this->restore_test_option( $parent_option, $original_parent, $missing );
			$this->restore_test_option( $parent_reference, $original_reference, $missing );
			$this->restore_test_option( $layout_meta_option, $original_layout_meta, $missing );
			$this->restore_test_option( $layout_meta_reference, $original_layout_ref, $missing );
		}
	}

	/**
	 * An Author can create and then update an option in custom storage.
	 */
	public function test_low_capability_user_can_create_and_update_custom_storage_option() {
		$option_name    = 'scf_custom_storage_legitimate_value';
		$reference_name = '_' . $option_name;
		$field_key      = 'field_custom_storage';

		delete_option( $option_name );
		delete_option( $reference_name );

		$author_id = wp_insert_user(
			array(
				'user_login' => 'scf_custom_storage_author',
				'user_pass'  => 'password',
				'user_email' => 'scf-custom-storage-author@example.com',
				'role'       => 'author',
			)
		);

		$this->assertIsInt( $author_id );
		wp_set_current_user( $author_id );
		$this->assertFalse( current_user_can( 'manage_options' ) );

		$this->add_page_group(
			'group_custom_storage',
			self::LOW_PAGE_SLUG,
			array(
				$this->make_text_field(
					$field_key,
					array( 'name' => 'legitimate_value' )
				),
			)
		);
		$this->options_page->page = $this->make_page( self::LOW_PAGE_SLUG, 'scf_custom_storage' );

		try {
			$this->assertTrue(
				$this->options_page->save_test_values(
					array( $field_key => 'created-value' )
				)
			);
			$this->assertFalse( $this->options_page->last_save_blocked_values() );
			$this->assertSame( 'created-value', get_option( $option_name ) );
			$this->assertSame( $field_key, get_option( $reference_name ) );

			$this->assertTrue(
				$this->options_page->save_test_values(
					array( $field_key => 'updated-value' )
				)
			);
			$this->assertSame( 'updated-value', get_option( $option_name ) );
			$this->assertSame( $field_key, get_option( $reference_name ) );
		} finally {
			delete_option( $option_name );
			delete_option( $reference_name );
		}
	}

	/**
	 * An administrator can update an existing option without an ACF owner.
	 */
	public function test_administrator_can_update_unowned_option() {
		$option_name    = 'scf_admin_storage_foreign_value';
		$reference_name = '_' . $option_name;
		$field_key      = 'field_admin_custom_storage';

		update_option( $option_name, 'foreign-original' );
		delete_option( $reference_name );

		$admin_id = wp_insert_user(
			array(
				'user_login' => 'scf_storage_administrator',
				'user_pass'  => 'password',
				'user_email' => 'scf-storage-administrator@example.com',
				'role'       => 'administrator',
			)
		);

		$this->assertIsInt( $admin_id );
		wp_set_current_user( $admin_id );
		$this->assertTrue( current_user_can( 'manage_options' ) );

		$this->add_page_group(
			'group_admin_custom_storage',
			self::LOW_PAGE_SLUG,
			array(
				$this->make_text_field(
					$field_key,
					array( 'name' => 'foreign_value' )
				),
			)
		);
		$this->options_page->page = $this->make_page( self::LOW_PAGE_SLUG, 'scf_admin_storage' );

		try {
			$this->assertTrue(
				$this->options_page->save_test_values(
					array( $field_key => 'administrator-update' )
				)
			);
			$this->assertSame( 'administrator-update', get_option( $option_name ) );
			$this->assertSame( $field_key, get_option( $reference_name ) );
		} finally {
			delete_option( $option_name );
			delete_option( $reference_name );
		}
	}

	/**
	 * Default storage only produces option names that start with "options_",
	 * so an Author can update a value there that code stored without a reference.
	 */
	public function test_low_capability_user_can_update_unreferenced_option_in_default_storage() {
		$option_name    = 'options_scf_default_storage_value';
		$reference_name = '_' . $option_name;
		$field_key      = 'field_default_storage_value';

		update_option( $option_name, 'stored-by-code' );
		delete_option( $reference_name );

		$author_id = wp_insert_user(
			array(
				'user_login' => 'scf_default_storage_author',
				'user_pass'  => 'password',
				'user_email' => 'scf-default-storage-author@example.com',
				'role'       => 'author',
			)
		);

		$this->assertIsInt( $author_id );
		wp_set_current_user( $author_id );
		$this->assertFalse( current_user_can( 'manage_options' ) );

		$this->add_page_group(
			'group_default_storage_value',
			self::LOW_PAGE_SLUG,
			array(
				$this->make_text_field(
					$field_key,
					array( 'name' => 'scf_default_storage_value' )
				),
			)
		);

		try {
			$this->assertTrue(
				$this->options_page->save_test_values(
					array( $field_key => 'updated-value' )
				)
			);
			$this->assertFalse( $this->options_page->last_save_blocked_values() );
			$this->assertSame( 'updated-value', get_option( $option_name ) );
			$this->assertSame( $field_key, get_option( $reference_name ) );
		} finally {
			delete_option( $option_name );
			delete_option( $reference_name );
		}
	}

	/**
	 * In custom storage, an option that already carries a field reference is
	 * field storage. An Author can update it when the reference holds another
	 * field's key, or is empty because code saved the value by field name.
	 */
	public function test_low_capability_user_can_update_custom_storage_option_with_field_reference() {
		$other_key_option = 'scf_referenced_storage_other_key';
		$by_name_option   = 'scf_referenced_storage_by_name';
		$other_key_field  = 'field_referenced_storage_other_key';
		$by_name_field    = 'field_referenced_storage_by_name';
		$option_names     = array(
			$other_key_option,
			'_' . $other_key_option,
			$by_name_option,
			'_' . $by_name_option,
		);

		update_option( $other_key_option, 'stored-by-earlier-field' );
		update_option( '_' . $other_key_option, 'field_referenced_storage_earlier' );
		update_option( $by_name_option, 'stored-by-name' );
		update_option( '_' . $by_name_option, '' );

		$author_id = wp_insert_user(
			array(
				'user_login' => 'scf_referenced_storage_author',
				'user_pass'  => 'password',
				'user_email' => 'scf-referenced-storage-author@example.com',
				'role'       => 'author',
			)
		);

		$this->assertIsInt( $author_id );
		wp_set_current_user( $author_id );
		$this->assertFalse( current_user_can( 'manage_options' ) );

		$this->add_page_group(
			'group_referenced_storage',
			self::LOW_PAGE_SLUG,
			array(
				$this->make_text_field(
					$other_key_field,
					array( 'name' => 'other_key' )
				),
				$this->make_text_field(
					$by_name_field,
					array( 'name' => 'by_name' )
				),
			)
		);
		$this->options_page->page = $this->make_page( self::LOW_PAGE_SLUG, 'scf_referenced_storage' );

		try {
			$this->assertTrue(
				$this->options_page->save_test_values(
					array(
						$other_key_field => 'updated-other-key',
						$by_name_field   => 'updated-by-name',
					)
				)
			);
			$this->assertFalse( $this->options_page->last_save_blocked_values() );
			$this->assertSame( 'updated-other-key', get_option( $other_key_option ) );
			$this->assertSame( $other_key_field, get_option( '_' . $other_key_option ) );
			$this->assertSame( 'updated-by-name', get_option( $by_name_option ) );
			$this->assertSame( $by_name_field, get_option( '_' . $by_name_option ) );
		} finally {
			array_map( 'delete_option', $option_names );
		}
	}

	/**
	 * A seamless Clone saved without a field name stores nothing itself, so an
	 * Author can still save the fields it clones.
	 */
	public function test_low_capability_user_can_save_nameless_seamless_clone() {
		$option_name    = 'scf_nameless_clone_storage_cloned_value';
		$reference_name = '_' . $option_name;
		$source_key     = 'field_nameless_clone_source';
		$clone_key      = 'field_nameless_clone';

		delete_option( $option_name );
		delete_option( $reference_name );

		$author_id = wp_insert_user(
			array(
				'user_login' => 'scf_nameless_clone_author',
				'user_pass'  => 'password',
				'user_email' => 'scf-nameless-clone-author@example.com',
				'role'       => 'author',
			)
		);

		$this->assertIsInt( $author_id );
		wp_set_current_user( $author_id );
		$this->assertFalse( current_user_can( 'manage_options' ) );

		$this->add_page_group(
			'group_nameless_clone_source',
			self::PROTECTED_PAGE_SLUG,
			array(
				$this->make_text_field(
					$source_key,
					array( 'name' => 'cloned_value' )
				),
			)
		);
		$this->add_page_group(
			'group_nameless_clone',
			self::LOW_PAGE_SLUG,
			array(
				array(
					'key'          => $clone_key,
					'name'         => '',
					'label'        => '',
					'type'         => 'clone',
					'display'      => 'seamless',
					'clone'        => array( $source_key ),
					'prefix_label' => 0,
					'prefix_name'  => 0,
				),
			)
		);
		$this->options_page->page = $this->make_page( self::LOW_PAGE_SLUG, 'scf_nameless_clone_storage' );

		try {
			$this->assertTrue(
				$this->options_page->save_test_values(
					array(
						$clone_key => array(
							$clone_key . '_' . $source_key => 'cloned-value',
						),
					)
				)
			);
			$this->assertFalse( $this->options_page->last_save_blocked_values() );
			$this->assertSame( 'cloned-value', get_option( $option_name ) );
			$this->assertSame( $source_key, get_option( $reference_name ) );
		} finally {
			delete_option( $option_name );
			delete_option( $reference_name );
		}
	}

	/**
	 * Values that an acf/save_post callback saves with update_field() are not
	 * submitted values, so the ownership check leaves them alone.
	 */
	public function test_values_saved_by_code_during_the_save_are_not_checked() {
		$submitted_option = 'scf_code_save_storage_submitted';
		$existing_option  = 'scf_code_save_storage_existing';
		$created_option   = 'scf_code_save_storage_created';
		$field_key        = 'field_code_save_submitted';
		$option_names     = array(
			$submitted_option,
			'_' . $submitted_option,
			$existing_option,
			'_' . $existing_option,
			$created_option,
			'_' . $created_option,
		);

		array_map( 'delete_option', $option_names );
		update_option( $existing_option, 'original' );

		$author_id = wp_insert_user(
			array(
				'user_login' => 'scf_code_save_author',
				'user_pass'  => 'password',
				'user_email' => 'scf-code-save-author@example.com',
				'role'       => 'author',
			)
		);

		$this->assertIsInt( $author_id );
		wp_set_current_user( $author_id );
		$this->assertFalse( current_user_can( 'manage_options' ) );

		$this->add_page_group(
			'group_code_save',
			self::LOW_PAGE_SLUG,
			array(
				$this->make_text_field(
					$field_key,
					array( 'name' => 'submitted' )
				),
			)
		);
		$this->options_page->page = $this->make_page( self::LOW_PAGE_SLUG, 'scf_code_save_storage' );

		$this->add_test_filter(
			'acf/save_post',
			static function ( $post_id ) {
				update_field( 'existing', 'updated-by-code', $post_id );
				update_field( 'created', 'created-by-code', $post_id );
			},
			20
		);

		try {
			$this->assertTrue(
				$this->options_page->save_test_values(
					array( $field_key => 'submitted-value' )
				)
			);
			$this->assertFalse( $this->options_page->last_save_blocked_values() );
			$this->assertSame( 'submitted-value', get_option( $submitted_option ) );
			$this->assertSame( 'updated-by-code', get_option( $existing_option ) );
			$this->assertSame( 'created-by-code', get_option( $created_option ) );
		} finally {
			array_map( 'delete_option', $option_names );
		}
	}

	/**
	 * Fields added by the standard acf/load_fields loader participate in the
	 * allowlist for the matching page group.
	 */
	public function test_allowed_keys_include_fields_added_by_acf_load_fields() {
		$this->add_page_group(
			'group_low_load_fields',
			self::LOW_PAGE_SLUG,
			array( $this->make_text_field( 'field_low_load_fields' ) )
		);
		acf_add_local_field(
			array(
				'key'    => 'field_low_loader_injected',
				'name'   => 'low_loader_injected',
				'label'  => 'Low Loader Injected',
				'type'   => 'text',
				'parent' => 'group_loader_source',
			)
		);

		$this->add_test_filter(
			'acf/load_fields',
			static function ( $fields, $field_group ) {
				if ( 'group_low_load_fields' === $field_group['key'] ) {
					$fields[] = acf_get_field( 'field_low_loader_injected' );
				}

				return $fields;
			},
			10,
			2
		);

		$this->assertIsArray( acf_get_field( 'field_low_loader_injected' ) );
		$this->assertSame(
			array( 'field_low_load_fields', 'field_low_loader_injected' ),
			$this->options_page->get_test_allowed_field_keys()
		);
		$this->assertSame(
			array( 'field_low_loader_injected' => 'injected-value' ),
			$this->options_page->filter_test_field_values(
				array( 'field_low_loader_injected' => 'injected-value' )
			)
		);
	}

	/**
	 * The allowed-keys filter can allow fields injected into the page, and
	 * receives the current page settings.
	 */
	public function test_allowed_keys_filter_adds_keys() {
		$this->add_page_group(
			'group_low_filtered',
			self::LOW_PAGE_SLUG,
			array( $this->make_text_field( 'field_low_filtered' ) )
		);

		$received_page = null;
		$this->add_test_filter(
			'acf/options_page/allowed_field_keys',
			static function ( $keys, $page ) use ( &$received_page ) {
				$received_page = $page;
				$keys[]        = 'field_low_injected';
				return $keys;
			},
			10,
			2
		);

		$this->assertSame(
			array(
				'field_low_filtered' => 'kept',
				'field_low_injected' => 'kept',
			),
			$this->options_page->filter_test_field_values(
				array(
					'field_low_filtered' => 'kept',
					'field_low_injected' => 'kept',
					'field_low_foreign'  => 'dropped',
				)
			)
		);
		$this->assertSame( self::LOW_PAGE_SLUG, $received_page['menu_slug'] );
	}

	/**
	 * Invalid values returned by the allowed-keys filter are discarded.
	 */
	public function test_allowed_keys_filter_result_is_normalized() {
		$this->add_page_group(
			'group_low_normalized',
			self::LOW_PAGE_SLUG,
			array( $this->make_text_field( 'field_low_normalized' ) )
		);

		$this->add_test_filter(
			'acf/options_page/allowed_field_keys',
			static function ( $keys ) {
				return array_merge( $keys, array( array( 'nested' ), null, '', 'field_low_normalized' ) );
			}
		);

		$this->assertSame( array( 'field_low_normalized' ), $this->options_page->get_test_allowed_field_keys() );
	}

	/**
	 * Discovering saveable keys does not invoke render-time field filters.
	 */
	public function test_allowed_keys_do_not_run_pre_render_fields() {
		$this->add_page_group(
			'group_low_without_pre_render',
			self::LOW_PAGE_SLUG,
			array( $this->make_text_field( 'field_low_without_pre_render' ) )
		);

		$pre_render_calls = 0;
		$this->add_test_filter(
			'acf/pre_render_fields',
			static function ( $fields ) use ( &$pre_render_calls ) {
				++$pre_render_calls;
				return $fields;
			}
		);

		$this->assertSame(
			array( 'field_low_without_pre_render' ),
			$this->options_page->get_test_allowed_field_keys()
		);
		$this->assertSame( 0, $pre_render_calls );
	}

	/**
	 * Loading a page whose capability the user lacks is refused, even when the
	 * page hook was registered by a lower-capability redirecting parent.
	 */
	public function test_admin_load_denies_user_without_page_capability() {
		global $plugin_page;

		$pages_backup             = acf_options_page()->pages;
		acf_options_page()->pages = array();
		acf_add_options_page(
			array(
				'menu_slug'  => self::PROTECTED_PAGE_SLUG,
				'capability' => 'manage_options',
			)
		);

		$user_id = wp_insert_user(
			array(
				'user_login' => 'options_contributor_' . uniqid(),
				'user_pass'  => 'password',
				'role'       => 'contributor',
			)
		);
		wp_set_current_user( $user_id );
		$plugin_page = self::PROTECTED_PAGE_SLUG; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.

		$this->add_test_filter(
			'wp_die_handler',
			static function () {
				return static function () {
					throw new RuntimeException( 'wp_die' );
				};
			}
		);

		$died = false;
		try {
			$this->options_page->admin_load();
		} catch ( RuntimeException $e ) {
			$died = 'wp_die' === $e->getMessage();
		} finally {
			$plugin_page              = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Resetting globals in tests.
			acf_options_page()->pages = $pages_backup;
			wp_set_current_user( 0 );
		}

		$this->assertTrue( $died, 'admin_load() should not load a page the user cannot access.' );
	}

	/**
	 * On multisite, a page stored in user meta only loads for users who can edit that user.
	 */
	public function test_admin_load_checks_the_stored_user_on_multisite() {
		$user_id = wp_insert_user(
			array(
				'user_login' => 'options_editor_' . uniqid(),
				'user_pass'  => 'password',
				'role'       => 'editor',
			)
		);
		wp_set_current_user( $user_id );

		$this->assertTrue( $this->can_load_page_stored_in( 'user_' . ( $user_id + 1 ) ), 'A single site does not check the stored user.' );

		$this->options_page->multisite = true;
		$this->assertTrue( $this->can_load_page_stored_in( 'user_' . $user_id ) );
		$this->assertTrue( $this->can_load_page_stored_in( 'my_options' ) );
		$this->assertFalse( $this->can_load_page_stored_in( 'user_' . ( $user_id + 1 ) ) );
	}

	/**
	 * Loads an options page and returns whether it was allowed.
	 *
	 * @param string $post_id Page storage identifier.
	 * @return bool
	 */
	private function can_load_page_stored_in( $post_id ) {
		global $plugin_page;

		$pages_backup = acf_options_page()->pages;
		$plugin_page  = 'scf-test-storage'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
		$die_handler  = static function () {
			return static function () {
				throw new RuntimeException( 'wp_die' );
			};
		};

		acf_options_page()->pages = array();
		acf_add_options_page(
			array(
				'menu_slug'  => $plugin_page,
				'capability' => 'edit_posts',
				'post_id'    => $post_id,
			)
		);
		add_filter( 'wp_die_handler', $die_handler );

		try {
			$this->options_page->admin_load();
			return true;
		} catch ( RuntimeException $e ) {
			return false;
		} finally {
			remove_filter( 'wp_die_handler', $die_handler );
			$plugin_page              = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Resetting globals in tests.
			acf_options_page()->pages = $pages_backup;
		}
	}

	/**
	 * Ensures field types needed by these fixtures have active hooks.
	 */
	private function ensure_field_types() {
		$field_types = array(
			'text'             => 'acf_field_text',
			'group'            => 'acf_field__group',
			'repeater'         => 'acf_field_repeater',
			'flexible_content' => 'acf_field_flexible_content',
			'clone'            => 'acf_field_clone',
		);

		acf_include( 'includes/fields/class-acf-field-text.php' );
		acf_include( 'includes/fields/class-acf-field-group.php' );
		acf_include( 'includes/fields/class-acf-repeater-table.php' );
		acf_include( 'includes/fields/class-acf-field-repeater.php' );
		acf_include( 'includes/fields/class-acf-field-flexible-content.php' );
		acf_include( 'includes/fields/class-acf-field-clone.php' );

		foreach ( $field_types as $type => $class_name ) {
			$instance = acf_get_field_type( $type );

			if (
				! $instance ||
				! has_filter( "acf/load_field/type={$type}", array( $instance, 'load_field' ) ) ||
				( 'clone' === $type && ! has_filter( 'acf/get_fields', array( $instance, 'acf_get_fields' ) ) )
			) {
				acf_register_field_type( $class_name );
			}
		}
	}

	/**
	 * Ensures the Options Page location type can evaluate local group rules.
	 */
	private function ensure_options_page_location() {
		acf_include( 'includes/locations/class-acf-location-options-page.php' );

		if ( ! acf_get_location_type( 'options_page' ) ) {
			acf_register_location_type( 'ACF_Location_Options_Page' );
		}
	}

	/**
	 * Builds canonical page data for the class under test.
	 *
	 * @param string $menu_slug Page menu slug.
	 * @param string $post_id   Page storage identifier.
	 * @return array
	 */
	private function make_page( $menu_slug, $post_id = 'options' ) {
		return array(
			'menu_slug'  => $menu_slug,
			'post_id'    => $post_id,
			'capability' => self::PROTECTED_PAGE_SLUG === $menu_slug ? 'manage_options' : 'edit_posts',
		);
	}

	/**
	 * Registers a local group assigned to a specific Options Page.
	 *
	 * @param string $group_key Group key.
	 * @param string $menu_slug Options Page menu slug.
	 * @param array  $fields    Group fields.
	 * @param string $title     Optional group title.
	 */
	private function add_page_group( $group_key, $menu_slug, array $fields, $title = '' ) {
		acf_add_local_field_group(
			array(
				'key'      => $group_key,
				'title'    => $title ? $title : ucwords( str_replace( '_', ' ', $group_key ) ),
				'fields'   => $fields,
				'active'   => true,
				'location' => array(
					array(
						array(
							'param'    => 'options_page',
							'operator' => '==',
							'value'    => $menu_slug,
						),
					),
				),
			)
		);
	}

	/**
	 * Builds a text field definition.
	 *
	 * @param string $key       Field key.
	 * @param array  $overrides Optional field overrides.
	 * @return array
	 */
	private function make_text_field( $key, array $overrides = array() ) {
		$name = preg_replace( '/^field_/', '', $key );

		return array_merge(
			array(
				'key'   => $key,
				'name'  => $name,
				'label' => ucwords( str_replace( '_', ' ', $name ) ),
				'type'  => 'text',
			),
			$overrides
		);
	}

	/**
	 * Child options pages appear in their ACF parent's menu in Menu Position order, while children of other
	 * menus keep their position among that menu's items.
	 */
	public function test_admin_menu_orders_children_by_position() {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$globals = array( 'menu', 'submenu', '_wp_last_utility_menu', '_registered_pages', '_parent_pages', 'admin_page_hooks', '_wp_real_parent_file', '_wp_submenu_nopriv', '_wp_menu_nopriv' );
		$backup  = array();
		foreach ( $globals as $name ) {
			$backup[ $name ] = $GLOBALS[ $name ] ?? null;
		}
		$pages_backup = acf_options_page()->pages;

		// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
		$GLOBALS['menu']                  = array();
		$GLOBALS['_wp_last_utility_menu'] = 80;
		$GLOBALS['submenu']               = array(
			'options-general.php' => array(
				array( 'General', 'manage_options', 'options-general.php' ),
				array( 'Writing', 'manage_options', 'options-writing.php' ),
				array( 'Reading', 'manage_options', 'options-reading.php' ),
			),
		);
		// phpcs:enable WordPress.WP.GlobalVariablesOverride.Prohibited
		acf_options_page()->pages = array();

		$this->add_test_filter(
			'user_has_cap',
			static function ( $allcaps ) {
				$allcaps['manage_options'] = true;
				$allcaps['edit_posts']     = true;
				return $allcaps;
			}
		);

		acf_add_options_page(
			array(
				'page_title' => 'Site Settings',
				'menu_slug'  => 'site-settings',
			)
		);
		foreach ( array( 'site-a', 'site-b', 'site-c' ) as $slug ) {
			acf_add_options_sub_page(
				array(
					'page_title'  => $slug,
					'menu_slug'   => $slug,
					'parent_slug' => 'site-settings',
					'position'    => 1,
				)
			);
		}
		acf_add_options_sub_page(
			array(
				'page_title'  => 'Site Z',
				'menu_slug'   => 'site-z',
				'parent_slug' => 'site-settings',
				'position'    => 0,
			)
		);
		acf_add_options_sub_page(
			array(
				'page_title'  => 'Settings Child',
				'menu_slug'   => 'settings-child',
				'parent_slug' => 'options-general.php',
				'position'    => 1,
			)
		);

		$admin = new acf_admin_options_page();
		remove_action( 'admin_menu', array( $admin, 'admin_menu' ), 99 );
		$admin->admin_menu();

		$site_children     = wp_list_pluck( $GLOBALS['submenu']['site-z'] ?? array(), 2 );
		$settings_children = wp_list_pluck( $GLOBALS['submenu']['options-general.php'], 2 );

		acf_options_page()->pages = $pages_backup;
		foreach ( $backup as $name => $value ) {
			$GLOBALS[ $name ] = $value; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring the snapshot.
		}

		$this->assertSame( array( 'site-z', 'site-a', 'site-b', 'site-c' ), $site_children );
		$this->assertSame( array( 'options-general.php', 'settings-child', 'options-writing.php', 'options-reading.php' ), $settings_children );
	}

	/**
	 * Restores an option after a test.
	 *
	 * @param string $name    Option name.
	 * @param mixed  $value   Original value, or the sentinel when the option was missing.
	 * @param object $missing Missing-value sentinel.
	 */
	private function restore_test_option( $name, $value, $missing ) {
		if ( $missing === $value ) {
			delete_option( $name );
		} else {
			update_option( $name, $value );
		}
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
