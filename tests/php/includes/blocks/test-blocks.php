<?php
/**
 * Tests for block type registration and helpers in includes/blocks.php.
 *
 * Covers acf_register_block_type() validation/normalization, the block-types
 * store helpers, default attributes, block.json registration handling
 * (acf_handle_json_block_registration / acf_add_block_namespace), inline
 * field definitions, block ID generation, attribute serialization and the
 * save-time data-to-meta conversion.
 *
 * @package wordpress/secure-custom-fields
 *
 * phpcs:disable WordPress.WP.AlternativeFunctions -- direct filesystem calls manage throwaway temp block.json fixtures.
 */

use WorDBless\BaseTestCase;

/**
 * Test block type registration and helpers.
 */
class Test_Blocks extends BaseTestCase {

	/**
	 * Block type names registered during a test.
	 *
	 * @var array
	 */
	private $block_names = array();

	/**
	 * Local field group keys registered during a test.
	 *
	 * @var array
	 */
	private $group_keys = array();

	/**
	 * Local field keys registered during a test.
	 *
	 * @var array
	 */
	private $field_keys = array();

	/**
	 * Temp paths (files or directories) created during a test.
	 *
	 * @var array
	 */
	private $temp_paths = array();

	/**
	 * Set up test fixtures.
	 */
	public function set_up() {
		parent::set_up();

		acf_init();

		$this->ensure_local_meta_filters();

		// _doing_it_wrong() calls would otherwise be converted into test errors.
		add_filter( 'doing_it_wrong_trigger_error', '__return_false' );

		acf_get_store( 'block-cache' )->reset();
		acf_get_store( 'values' )->reset();
	}

	/**
	 * The ACF_Local_Meta instance is created lazily, so its constructor
	 * filters may have been added after the WorDBless hooks snapshot was
	 * taken and stripped after a previous test. Without them, get_field()
	 * cannot read block data out of local meta.
	 */
	private function ensure_local_meta_filters() {
		$local_meta = acf_get_instance( 'ACF_Local_Meta' );

		if ( ! has_filter( 'acf/pre_load_meta', array( $local_meta, 'pre_load_meta' ) ) ) {
			add_filter( 'acf/pre_load_post_id', array( $local_meta, 'pre_load_post_id' ), 1, 2 );
			add_filter( 'acf/pre_load_meta', array( $local_meta, 'pre_load_meta' ), 1, 2 );
			add_filter( 'acf/pre_load_metadata', array( $local_meta, 'pre_load_metadata' ), 1, 4 );
		}
	}

	/**
	 * Clean up everything registered by the test.
	 */
	public function tear_down() {
		$registry = WP_Block_Type_Registry::get_instance();
		foreach ( $this->block_names as $name ) {
			acf_remove_block_type( $name );
			if ( $registry->is_registered( $name ) ) {
				unregister_block_type( $name );
			}
		}
		$this->block_names = array();

		foreach ( $this->group_keys as $key ) {
			acf_remove_local_field_group( $key );
		}
		$this->group_keys = array();

		foreach ( $this->field_keys as $key ) {
			acf_remove_local_field( $key );
		}
		$this->field_keys = array();

		foreach ( $this->temp_paths as $path ) {
			if ( is_dir( $path ) ) {
				array_map( 'unlink', glob( rtrim( $path, '/' ) . '/*' ) );
				rmdir( $path );
			} elseif ( file_exists( $path ) ) {
				unlink( $path );
			}
		}
		$this->temp_paths = array();

		acf_get_store( 'block-cache' )->reset();
		acf_get_store( 'block-meta-values' )->reset();
		acf_get_store( 'values' )->reset();

		parent::tear_down();
	}

	/**
	 * Registers an SCF block type and tracks it for clean-up.
	 *
	 * @param array $args The block settings.
	 * @return array|false
	 */
	private function register_block( $args ) {
		$block = acf_register_block_type( $args );
		if ( is_array( $block ) && ! empty( $block['name'] ) ) {
			$this->block_names[] = $block['name'];
		}
		return $block;
	}

	/**
	 * Tracks a local field group (and optionally its field keys) for clean-up.
	 *
	 * @param string $group_key  The field group key.
	 * @param array  $field_keys The field keys belonging to the group.
	 */
	private function track_group( $group_key, $field_keys = array() ) {
		$this->group_keys = array_merge( $this->group_keys, array( $group_key ) );
		$this->field_keys = array_merge( $this->field_keys, $field_keys );
	}

	/**
	 * Test that acf_validate_block_type() fills defaults and prefixes the name.
	 */
	public function test_validate_block_type_defaults_and_name_prefix() {
		$block = acf_validate_block_type(
			array(
				'name'  => 'My Test_Block',
				'title' => 'My Test Block',
			)
		);

		$this->assertSame( 'acf/my-test-block', $block['name'] );
		$this->assertSame( 'common', $block['category'] );
		$this->assertSame( 'preview', $block['mode'] );
		$this->assertFalse( $block['render_template'] );
		$this->assertFalse( $block['render_callback'] );
		$this->assertSame(
			array(
				'align' => true,
				'html'  => false,
				'mode'  => true,
			),
			$block['supports']
		);
		$this->assertContains( 'postId', $block['uses_context'] );
		$this->assertContains( 'postType', $block['uses_context'] );
	}

	/**
	 * Test parent setting normalization in acf_validate_block_type().
	 */
	public function test_validate_block_type_parent_normalization() {
		$null_parent = acf_validate_block_type(
			array(
				'name'   => 'parent-null',
				'parent' => null,
			)
		);
		$this->assertArrayNotHasKey( 'parent', $null_parent );

		$string_parent = acf_validate_block_type(
			array(
				'name'   => 'parent-string',
				'parent' => 'core/group',
			)
		);
		$this->assertSame( array( 'core/group' ), $string_parent['parent'] );

		$array_parent = acf_validate_block_type(
			array(
				'name'   => 'parent-array',
				'parent' => array( 'core/group', 'core/cover' ),
			)
		);
		$this->assertSame( array( 'core/group', 'core/cover' ), $array_parent['parent'] );
	}

	/**
	 * Test that the deprecated __experimental_jsx support flag maps to jsx.
	 */
	public function test_validate_block_type_experimental_jsx() {
		$block = acf_validate_block_type(
			array(
				'name'     => 'jsx-block',
				'supports' => array( '__experimental_jsx' => true ),
			)
		);

		$this->assertTrue( $block['supports']['jsx'] );
	}

	/**
	 * Test the InnerBlocks default_block and direct_insert settings in acf_validate_block_type().
	 */
	public function test_validate_block_type_inner_blocks_settings() {
		$defaults = acf_validate_block_type( array( 'name' => 'inner-defaults' ) );
		$this->assertSame( array(), $defaults['default_block'] );
		$this->assertFalse( $defaults['direct_insert'] );

		// A block name string is normalized to the array InnerBlocks expects.
		$string_default = acf_validate_block_type(
			array(
				'name'          => 'inner-string',
				'default_block' => 'core/heading',
				'direct_insert' => true,
			)
		);
		$this->assertSame( array( 'name' => 'core/heading' ), $string_default['default_block'] );
		$this->assertTrue( $string_default['direct_insert'] );

		// Arrays are left as they are.
		$array_default = acf_validate_block_type(
			array(
				'name'          => 'inner-array',
				'default_block' => array(
					'name'       => 'core/paragraph',
					'attributes' => array( 'content' => 'Hi' ),
				),
			)
		);
		$this->assertSame(
			array(
				'name'       => 'core/paragraph',
				'attributes' => array( 'content' => 'Hi' ),
			),
			$array_default['default_block']
		);

		// An empty string is not turned into a block name.
		$empty_default = acf_validate_block_type(
			array(
				'name'          => 'inner-empty',
				'default_block' => '',
			)
		);
		$this->assertSame( '', $empty_default['default_block'] );
	}

	/**
	 * Test the block.json mappings for the placeholder, InnerBlocks and preview script settings.
	 */
	public function test_handle_json_block_registration_maps_new_settings() {
		$this->block_names[] = 'acf/json-new-settings';

		$settings = acf_handle_json_block_registration(
			array(),
			array(
				'name'  => 'acf/json-new-settings',
				'title' => 'JSON New Settings',
				'file'  => '/tmp/scf-test-json-new/block.json',
				'acf'   => array(
					'renderTemplate'               => 'template.php',
					'placeholderButtonText'        => 'Set up',
					'defaultBlock'                 => array( 'name' => 'core/heading' ),
					'directInsert'                 => true,
					'allowDangerousPreviewScripts' => true,
				),
			)
		);

		$this->assertSame( 'Set up', $settings['placeholder_button_text'] );
		$this->assertSame( array( 'name' => 'core/heading' ), $settings['default_block'] );
		$this->assertTrue( $settings['direct_insert'] );
		$this->assertTrue( $settings['allow_dangerous_preview_scripts'] );
	}

	/**
	 * Test that block attributes can never turn on preview scripts in acf_prepare_block().
	 */
	public function test_prepare_block_protects_allow_dangerous_preview_scripts() {
		$this->register_block(
			array(
				'name'            => 'preview-scripts-off',
				'title'           => 'Preview Scripts Off',
				'render_template' => 'template.php',
			)
		);
		$this->register_block(
			array(
				'name'                            => 'preview-scripts-on',
				'title'                           => 'Preview Scripts On',
				'render_template'                 => 'template.php',
				'allow_dangerous_preview_scripts' => true,
			)
		);

		$prepared_off = acf_prepare_block(
			array(
				'name'                            => 'acf/preview-scripts-off',
				'id'                              => 'scripts-off',
				'allow_dangerous_preview_scripts' => true,
			)
		);
		$this->assertArrayNotHasKey( 'allow_dangerous_preview_scripts', $prepared_off );

		$prepared_on = acf_prepare_block(
			array(
				'name'                            => 'acf/preview-scripts-on',
				'id'                              => 'scripts-on',
				'allow_dangerous_preview_scripts' => false,
			)
		);
		$this->assertTrue( $prepared_on['allow_dangerous_preview_scripts'] );
	}

	/**
	 * Test that block attributes can't turn on auto inline editing or change the block version in acf_prepare_block().
	 */
	public function test_prepare_block_protects_inline_editing_settings() {
		$this->register_block(
			array(
				'name'              => 'inline-editing-off',
				'title'             => 'Inline Editing Off',
				'render_template'   => 'template.php',
				'acf_block_version' => 2,
			)
		);

		$prepared = acf_prepare_block(
			array(
				'name'                => 'acf/inline-editing-off',
				'id'                  => 'inline-editing-off',
				'auto_inline_editing' => true,
				'acf_block_version'   => 3,
			)
		);

		$this->assertEmpty( $prepared['auto_inline_editing'] ?? false );
		$this->assertSame( 2, $prepared['acf_block_version'] );
	}

	/**
	 * Test the acf/blocks/allow_dangerous_preview_scripts filter.
	 */
	public function test_blocks_allow_dangerous_preview_scripts_filter() {
		$this->assertFalse( acf_blocks_allow_dangerous_preview_scripts() );

		add_filter( 'acf/blocks/allow_dangerous_preview_scripts', '__return_true' );
		$this->assertTrue( acf_blocks_allow_dangerous_preview_scripts() );
		remove_filter( 'acf/blocks/allow_dangerous_preview_scripts', '__return_true' );

		// Truthy non-boolean values are cast.
		$return_one = static function () {
			return 1;
		};
		add_filter( 'acf/blocks/allow_dangerous_preview_scripts', $return_one );
		$this->assertTrue( acf_blocks_allow_dangerous_preview_scripts() );
		remove_filter( 'acf/blocks/allow_dangerous_preview_scripts', $return_one );
	}

	/**
	 * Test the block type data acf_enqueue_block_assets() localizes for the editor.
	 */
	public function test_enqueue_block_assets_localizes_block_settings() {
		$this->register_block(
			array(
				'name'                            => 'enqueue-custom-text',
				'title'                           => 'Enqueue Custom Text',
				'render_template'                 => 'template.php',
				'placeholder_button_text'         => '<b>Set up</b> & go',
				'expanded_editor_button_text'     => '<img src=x onerror=alert(1)>Open & edit',
				'allow_dangerous_preview_scripts' => '0',
			)
		);
		$this->register_block(
			array(
				'name'                            => 'enqueue-default-text',
				'title'                           => 'Enqueue Default Text',
				'render_template'                 => 'template.php',
				'allow_dangerous_preview_scripts' => true,
			)
		);

		$filter_placeholder = static function () {
			return '<em>Configure</em>';
		};
		add_filter( 'acf/blocks/default_placeholder_button_text', $filter_placeholder );

		$assets        = acf_get_instance( 'ACF_Assets' );
		$original_data = $assets->data;

		acf_enqueue_block_assets();
		$data = $assets->data;

		$assets->data = $original_data;
		remove_filter( 'acf/blocks/default_placeholder_button_text', $filter_placeholder );

		$this->assertFalse( $data['allowDangerousPreviewScriptsInBlocks'] );

		$block_types = array_column( $data['blockTypes'], null, 'name' );
		$custom      = $block_types['acf/enqueue-custom-text'];
		$default     = $block_types['acf/enqueue-default-text'];

		// Button labels are stripped of tags and escaped; the block setting beats the filter.
		$this->assertSame( 'Set up &amp; go', $custom['placeholder_button_text'] );
		$this->assertSame( 'Open &amp; edit', $custom['expanded_editor_button_text'] );
		$this->assertSame( 'Configure', $default['placeholder_button_text'] );
		$this->assertSame( '', $default['expanded_editor_button_text'] );

		// The preview scripts flag is cast to a boolean.
		$this->assertFalse( $custom['allow_dangerous_preview_scripts'] );
		$this->assertTrue( $default['allow_dangerous_preview_scripts'] );
	}

	/**
	 * Test that acf_enqueue_block_assets() localizes the site-wide preview scripts filter.
	 */
	public function test_enqueue_block_assets_localizes_global_preview_scripts_flag() {
		add_filter( 'acf/blocks/allow_dangerous_preview_scripts', '__return_true' );

		$assets        = acf_get_instance( 'ACF_Assets' );
		$original_data = $assets->data;

		acf_enqueue_block_assets();
		$data = $assets->data;

		$assets->data = $original_data;
		remove_filter( 'acf/blocks/allow_dangerous_preview_scripts', '__return_true' );

		$this->assertTrue( $data['allowDangerousPreviewScriptsInBlocks'] );
	}

	/**
	 * Test that registering a block without a name fails.
	 */
	public function test_register_block_type_requires_name() {
		$this->assertFalse( acf_register_block_type( array( 'title' => 'No Name' ) ) );
	}

	/**
	 * Test a full block type registration.
	 */
	public function test_register_block_type_registers_block() {
		$wp_version            = $GLOBALS['wp_version'];
		$GLOBALS['wp_version'] = '7.0'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The defaults change on WordPress 7.1.

		try {
			$block = $this->register_block(
				array(
					'name'  => 'basic-block',
					'title' => 'Basic Block',
				)
			);
		} finally {
			$GLOBALS['wp_version'] = $wp_version; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restores the real version.
		}

		$this->assertIsArray( $block );
		$this->assertSame( 'acf/basic-block', $block['name'] );

		// Defaults for blocks registered via PHP.
		$this->assertSame( 1, $block['acf_block_version'] );
		$this->assertSame( 2, $block['api_version'] );

		// ACF's required attributes are added.
		foreach ( array( 'name', 'data', 'align', 'mode' ) as $attribute ) {
			$this->assertArrayHasKey( $attribute, $block['attributes'] );
		}

		// The block is stored in the SCF block-types store.
		$this->assertTrue( acf_has_block_type( 'acf/basic-block' ) );
		$stored = acf_get_block_type( 'acf/basic-block' );
		$this->assertSame( 'Basic Block', $stored['title'] );
		$this->assertArrayHasKey( 'acf/basic-block', acf_get_block_types() );

		// The block is registered with WordPress using the SCF render callback.
		$wp_block_type = WP_Block_Type_Registry::get_instance()->get_registered( 'acf/basic-block' );
		$this->assertInstanceOf( WP_Block_Type::class, $wp_block_type );
		$this->assertSame( 'acf_render_block_callback', $wp_block_type->render_callback );
		$this->assertSame( 'acf_render_block_callback', $block['render_callback'] );
	}

	/**
	 * Test that PHP-registered blocks default to version 3 on WordPress 7.1+,
	 * and that an explicit version is kept.
	 */
	public function test_register_block_type_defaults_to_v3_on_wp_7_1() {
		$wp_version            = $GLOBALS['wp_version'];
		$GLOBALS['wp_version'] = '7.1'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Simulates WordPress 7.1.

		try {
			$default  = $this->register_block( array( 'name' => 'wp71-default' ) );
			$explicit = $this->register_block(
				array(
					'name'              => 'wp71-explicit',
					'acf_block_version' => 2,
				)
			);
		} finally {
			$GLOBALS['wp_version'] = $wp_version; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restores the real version.
		}

		$this->assertSame( 3, $default['acf_block_version'] );
		$this->assertSame( 2, $explicit['acf_block_version'] );
	}

	/**
	 * Test that the default block version filter receives the registration source.
	 */
	public function test_default_block_version_filter_receives_source() {
		$sources  = array();
		$callback = function ( $version, $settings, $source ) use ( &$sources ) {
			$sources[] = $source;
			return $version;
		};
		add_filter( 'acf/blocks/default_block_version', $callback, 10, 3 );

		$this->register_block( array( 'name' => 'source-php' ) );
		$this->block_names[] = 'acf/source-json';
		acf_handle_json_block_registration(
			array(),
			array(
				'name' => 'acf/source-json',
				'file' => '/tmp/scf-test-json/block.json',
				'acf'  => array( 'mode' => 'preview' ),
			)
		);

		remove_filter( 'acf/blocks/default_block_version', $callback, 10 );

		$this->assertSame( array( 'php', 'json' ), $sources );
	}

	/**
	 * Test that block.json blocks default to version 3 on WordPress 7.1+,
	 * and that renderPreview is mapped to render_preview.
	 */
	public function test_handle_json_block_registration_wp_7_1_default_and_render_preview() {
		$this->block_names[] = 'acf/json-wp71';

		$wp_version            = $GLOBALS['wp_version'];
		$GLOBALS['wp_version'] = '7.1'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Simulates WordPress 7.1.

		try {
			$settings = acf_handle_json_block_registration(
				array(),
				array(
					'name' => 'acf/json-wp71',
					'file' => '/tmp/scf-test-json/block.json',
					'acf'  => array( 'renderPreview' => false ),
				)
			);
		} finally {
			$GLOBALS['wp_version'] = $wp_version; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restores the real version.
		}

		$this->assertSame( 3, $settings['acf_block_version'] );
		$this->assertFalse( $settings['render_preview'] );
		$this->assertArrayNotHasKey( 'renderPreview', $settings );
	}

	/**
	 * Test that registering a duplicate block type name fails.
	 */
	public function test_register_block_type_duplicate_returns_false() {
		$this->register_block(
			array(
				'name'  => 'duped-block',
				'title' => 'Duped Block',
			)
		);

		$this->assertFalse(
			acf_register_block_type(
				array(
					'name'  => 'duped-block',
					'title' => 'Duped Block Again',
				)
			)
		);
	}

	/**
	 * Test v3 block registration defaults.
	 */
	public function test_register_block_type_v3_defaults() {
		$block = $this->register_block(
			array(
				'name'              => 'v3-block',
				'title'             => 'V3 Block',
				'acf_block_version' => 3,
			)
		);

		$this->assertSame( 3, $block['api_version'] );
		$this->assertTrue( $block['expanded_editor_buttons'] );

		// The acf_block_version is exposed on the WP block type object,
		// which is how acf_rendered_block() dispatches to the v3 renderer.
		$wp_block_type = WP_Block_Type_Registry::get_instance()->get_registered( 'acf/v3-block' );
		$this->assertSame( 3, $wp_block_type->acf_block_version );
	}

	/**
	 * Test that inline fields on acf_register_block_type() register a local field group.
	 */
	public function test_register_block_type_inline_fields_registers_field_group() {
		$this->register_block(
			array(
				'name'   => 'inline-fields-block',
				'title'  => 'Inline Fields Block',
				'fields' => array(
					array(
						'name'  => 'inline_text',
						'label' => 'Inline Text',
						'type'  => 'text',
					),
				),
			)
		);
		$this->track_group( 'group_acf_inline_fields_block', array( 'field_acf_inline_fields_block_inline_text' ) );

		$group = acf_get_field_group( 'group_acf_inline_fields_block' );
		$this->assertIsArray( $group );
		$this->assertSame( 'Block: Inline Fields Block', $group['title'] );
		$this->assertSame( 'block', $group['location'][0][0]['param'] );
		$this->assertSame( 'acf/inline-fields-block', $group['location'][0][0]['value'] );

		$field = acf_get_field( 'field_acf_inline_fields_block_inline_text' );
		$this->assertIsArray( $field );
		$this->assertSame( 'inline_text', $field['name'] );
	}

	/**
	 * Test the block-types store helpers.
	 */
	public function test_block_type_store_helpers() {
		$this->assertFalse( acf_has_block_type( 'acf/store-block' ) );
		$this->assertNull( acf_get_block_type( 'acf/store-block' ) );

		$this->register_block(
			array(
				'name'  => 'store-block',
				'title' => 'Store Block',
			)
		);

		$this->assertTrue( acf_has_block_type( 'acf/store-block' ) );

		acf_remove_block_type( 'acf/store-block' );
		$this->assertFalse( acf_has_block_type( 'acf/store-block' ) );
	}

	/**
	 * Test default attributes, including extra supports-driven attributes.
	 */
	public function test_get_block_type_default_attributes() {
		$attributes = acf_get_block_type_default_attributes( array() );
		$this->assertSame( array( 'name', 'data', 'align', 'mode' ), array_keys( $attributes ) );
		$this->assertSame( 'object', $attributes['data']['type'] );

		$attributes = acf_get_block_type_default_attributes(
			array(
				'supports' => array(
					'alignText'    => true,
					'alignContent' => true,
					'fullHeight'   => true,
				),
			)
		);
		$this->assertArrayHasKey( 'alignText', $attributes );
		$this->assertArrayHasKey( 'alignContent', $attributes );
		$this->assertArrayHasKey( 'fullHeight', $attributes );

		// Old snake_case support keys are migrated.
		$attributes = acf_get_block_type_default_attributes(
			array(
				'supports' => array( 'align_text' => true ),
			)
		);
		$this->assertArrayHasKey( 'alignText', $attributes );

		// User-defined defaults for ACF attributes are respected.
		$attributes = acf_get_block_type_default_attributes(
			array(
				'attributes' => array(
					'mode' => array( 'default' => 'edit' ),
				),
			)
		);
		$this->assertSame( 'edit', $attributes['mode']['default'] );
	}

	/**
	 * Test backwards compatible attribute mapping.
	 */
	public function test_add_back_compat_attributes() {
		$block = acf_add_back_compat_attributes(
			array(
				'fullHeight'   => true,
				'alignText'    => 'center',
				'alignContent' => 'top',
			)
		);

		$this->assertTrue( $block['full_height'] );
		$this->assertSame( 'center', $block['align_text'] );
		$this->assertSame( 'top', $block['align_content'] );

		$this->assertSame(
			array(
				'fullHeight'   => 'full_height',
				'alignText'    => 'align_text',
				'alignContent' => 'align_content',
			),
			acf_get_block_back_compat_attribute_key_array()
		);
	}

	/**
	 * Test acf_prepare_block() behavior.
	 */
	public function test_prepare_block() {
		// No name.
		$this->assertFalse( acf_prepare_block( array( 'id' => 'abc123' ) ) );

		// Unknown block type.
		$this->assertFalse(
			acf_prepare_block(
				array(
					'name' => 'acf/unknown-block-type',
					'id'   => 'abc123',
				)
			)
		);

		$this->register_block(
			array(
				'name'            => 'prepare-block',
				'title'           => 'Prepare Block',
				'render_template' => 'real-template.php',
				'path'            => '/trusted/block/path',
			)
		);

		$prepared = acf_prepare_block(
			array(
				'name'            => 'acf/prepare-block',
				'id'              => 'abc123',
				'render_template' => 'evil-template.php',
				'path'            => 'phar:///tmp/attacker.phar',
				'align'           => 'wide',
			)
		);

		// Block ID is prefixed.
		$this->assertSame( 'block_abc123', $prepared['id'] );

		// Protected attributes cannot be overridden by block attributes.
		$this->assertSame( 'real-template.php', $prepared['render_template'] );
		$this->assertSame( '/trusted/block/path', $prepared['path'] );

		// Attribute defaults are merged in, with provided values winning.
		$this->assertSame( 'wide', $prepared['align'] );
		$this->assertSame( array(), $prepared['data'] );
		$this->assertSame( 'Prepare Block', $prepared['title'] );

		$this->register_block(
			array(
				'name'            => 'prepare-block-without-path',
				'title'           => 'Prepare Block Without Path',
				'render_template' => 'theme-template.php',
			)
		);

		$prepared_without_path = acf_prepare_block(
			array(
				'name' => 'acf/prepare-block-without-path',
				'id'   => 'without-path',
				'path' => 'phar:///tmp/attacker.phar',
			)
		);

		$this->assertArrayNotHasKey( 'path', $prepared_without_path );
	}

	/**
	 * Test block ID prefixing.
	 */
	public function test_ensure_block_id_prefix() {
		$this->assertSame( 'block_abc', acf_ensure_block_id_prefix( 'abc' ) );
		$this->assertSame( 'block_abc', acf_ensure_block_id_prefix( 'block_abc' ) );
	}

	/**
	 * Test block ID generation.
	 */
	public function test_get_block_id() {
		// An existing ID is returned untouched.
		$this->assertSame( 'existing', acf_get_block_id( array( 'id' => 'existing' ) ) );

		$attributes = array(
			'name' => 'acf/hash-block',
			'data' => array( 'field_x' => 'y' ),
		);

		// Generation is deterministic.
		$first  = acf_get_block_id( $attributes );
		$second = acf_get_block_id( $attributes );
		$this->assertSame( $first, $second );
		$this->assertSame( 32, strlen( $first ) );

		// Different data produces a different ID.
		$different = acf_get_block_id(
			array(
				'name' => 'acf/hash-block',
				'data' => array( 'field_x' => 'z' ),
			)
		);
		$this->assertNotSame( $first, $different );

		// Context changes the ID.
		$with_context = acf_get_block_id( $attributes, array( 'postId' => 5 ) );
		$this->assertNotSame( $first, $with_context );

		// Empty-string attributes are ignored, matching the JS hash building.
		$with_empty = acf_get_block_id( array_merge( $attributes, array( 'align' => '' ) ) );
		$this->assertSame( $first, $with_empty );

		// Empty data is ignored too.
		$no_data         = acf_get_block_id( array( 'name' => 'acf/hash-block' ) );
		$with_empty_data = acf_get_block_id(
			array(
				'name' => 'acf/hash-block',
				'data' => array(),
			)
		);
		$this->assertSame( $no_data, $with_empty_data );

		// A forced regeneration ignores the existing ID.
		$forced = acf_get_block_id( array_merge( $attributes, array( 'id' => 'existing' ) ), array(), true );
		$this->assertSame( $first, $forced );
	}

	/**
	 * Test Gutenberg-compatible attribute serialization.
	 */
	public function test_serialize_block_attributes() {
		$serialized = acf_serialize_block_attributes(
			array(
				'text'  => 'a -- b < c > d & e',
				'quote' => 'say "hi"',
			)
		);

		$this->assertStringNotContainsString( '--', $serialized );
		$this->assertStringNotContainsString( '<', $serialized );
		$this->assertStringNotContainsString( '>', $serialized );
		$this->assertStringNotContainsString( '&', $serialized );
		$this->assertStringContainsString( '\\u002d\\u002d', $serialized );
		$this->assertStringContainsString( '\\u003c', $serialized );
		$this->assertStringContainsString( '\\u003e', $serialized );
		$this->assertStringContainsString( '\\u0026', $serialized );
		$this->assertStringContainsString( '\\u0022', $serialized );
	}

	/**
	 * Test detection of SCF blocks in block.json metadata.
	 */
	public function test_is_acf_block_json() {
		$this->assertTrue( acf_is_acf_block_json( array( 'acf' => array( 'mode' => 'preview' ) ) ) );
		$this->assertFalse( acf_is_acf_block_json( array( 'name' => 'core/paragraph' ) ) );
		$this->assertFalse( acf_is_acf_block_json( array( 'acf' => false ) ) );
	}

	/**
	 * Test block.json name prefixing.
	 */
	public function test_add_block_namespace() {
		// SCF blocks without a namespace get the acf/ prefix and a slugified name.
		$metadata = acf_add_block_namespace(
			array(
				'name' => 'My Block_name',
				'acf'  => array( 'mode' => 'preview' ),
			)
		);
		$this->assertSame( 'acf/my-block-name', $metadata['name'] );

		// Existing namespaces are kept.
		$metadata = acf_add_block_namespace(
			array(
				'name' => 'custom/my-block',
				'acf'  => array( 'mode' => 'preview' ),
			)
		);
		$this->assertSame( 'custom/my-block', $metadata['name'] );

		// Non-SCF blocks are untouched.
		$metadata = acf_add_block_namespace( array( 'name' => 'my-block' ) );
		$this->assertSame( 'my-block', $metadata['name'] );
	}

	/**
	 * Test block.json registration handling of SCF settings.
	 */
	public function test_handle_json_block_registration_defaults_and_mappings() {
		$this->block_names[] = 'acf/json-mapped';

		$settings = acf_handle_json_block_registration(
			array(),
			array(
				'name'  => 'acf/json-mapped',
				'title' => 'JSON Mapped',
				'file'  => '/tmp/scf-test-json/block.json',
				'acf'   => array(
					'mode'           => 'edit',
					'renderTemplate' => 'template.php',
					'blockVersion'   => 3,
					'postTypes'      => array( 'post' ),
				),
			)
		);

		// Non-SCF metadata passes through untouched.
		$this->assertSame(
			array( 'foo' => 'bar' ),
			acf_handle_json_block_registration( array( 'foo' => 'bar' ), array( 'name' => 'core/group' ) )
		);

		// camelCase acf settings are mapped to snake_case.
		$this->assertSame( 'edit', $settings['mode'] );
		$this->assertSame( 'template.php', $settings['render_template'] );
		$this->assertSame( 3, $settings['acf_block_version'] );
		$this->assertSame( array( 'post' ), $settings['post_types'] );

		// Block version 3 implies api_version 3 on WP 6.3+.
		$this->assertSame( 3, $settings['api_version'] );

		// Defaults.
		$this->assertTrue( $settings['validate'] );
		$this->assertTrue( $settings['validate_on_load'] );
		$this->assertFalse( $settings['use_post_meta'] );
		$this->assertTrue( $settings['expanded_editor_buttons'] );
		$this->assertTrue( $settings['supports']['jsx'] );
		$this->assertContains( 'postId', $settings['uses_context'] );
		$this->assertContains( 'postType', $settings['uses_context'] );
		$this->assertArrayHasKey( 'data', $settings['attributes'] );

		// Name and path are derived from the metadata.
		$this->assertSame( 'acf/json-mapped', $settings['name'] );
		$this->assertSame( '/tmp/scf-test-json', $settings['path'] );

		// SCF takes over the render callback and stores the block type.
		$this->assertSame( 'acf_render_block_callback', $settings['render_callback'] );
		$this->assertTrue( acf_has_block_type( 'acf/json-mapped' ) );
	}

	/**
	 * Test block.json registration of blocks saving to post meta.
	 */
	public function test_handle_json_block_registration_use_post_meta() {
		$this->block_names[] = 'acf/json-postmeta';

		$settings = acf_handle_json_block_registration(
			array(),
			array(
				'name'  => 'acf/json-postmeta',
				'title' => 'JSON Post Meta',
				'file'  => '/tmp/scf-test-json/block.json',
				'acf'   => array(
					'mode'        => 'preview',
					'usePostMeta' => true,
				),
			)
		);

		$this->assertTrue( $settings['use_post_meta'] );
		$this->assertSame( array( 'core/post-content' ), $settings['parent'] );
		$this->assertFalse( $settings['supports']['multiple'] );
	}

	/**
	 * Test key generation for fields defined in block.json.
	 */
	public function test_block_json_process_fields() {
		$fields = acf_block_json_process_fields(
			array(
				array(
					'name' => 'plain',
					'type' => 'text',
				),
				array(
					'name' => 'keyed',
					'key'  => 'field_custom_key',
					'type' => 'text',
				),
				'not-an-array',
				array(
					'name'       => 'parent',
					'type'       => 'repeater',
					'sub_fields' => array(
						array(
							'name' => 'child',
							'type' => 'text',
						),
					),
				),
				array(
					'name'    => 'flex',
					'type'    => 'flexible_content',
					'layouts' => array(
						array(
							'name'       => 'layout_one',
							'sub_fields' => array(
								array(
									'name' => 'deep',
									'type' => 'text',
								),
							),
						),
					),
				),
			),
			'acf_my_block',
			'acf/my-block'
		);

		$this->assertCount( 4, $fields );
		$this->assertSame( 'field_acf_my_block_plain', $fields[0]['key'] );
		$this->assertSame( 'field_custom_key', $fields[1]['key'] );
		$this->assertSame( 'field_acf_my_block_parent', $fields[2]['key'] );
		$this->assertSame( 'field_acf_my_block_parent_child', $fields[2]['sub_fields'][0]['key'] );
		$this->assertSame( 'field_acf_my_block_flex_layout_one_deep', $fields[3]['layouts'][0]['sub_fields'][0]['key'] );
	}

	/**
	 * Test that fields without a name are skipped with a _doing_it_wrong().
	 */
	public function test_block_json_process_fields_skips_missing_name() {
		$wrong_calls = array();
		add_action(
			'doing_it_wrong_run',
			function ( $function_name ) use ( &$wrong_calls ) {
				$wrong_calls[] = $function_name;
			}
		);

		$fields = acf_block_json_process_fields(
			array(
				array( 'type' => 'text' ),
				array(
					'name' => 'valid',
					'type' => 'text',
				),
			),
			'acf_my_block',
			'acf/my-block'
		);

		$this->assertCount( 1, $fields );
		$this->assertSame( 'valid', $fields[0]['name'] );
		$this->assertContains( 'acf_block_json_process_fields', $wrong_calls );
	}

	/**
	 * Test registering a field group from inline block fields.
	 */
	public function test_register_block_field_group_from_fields() {
		// Invalid input.
		$this->assertFalse( acf_register_block_field_group_from_fields( '', 'Title', array( array( 'name' => 'a' ) ) ) );
		$this->assertFalse( acf_register_block_field_group_from_fields( 'acf/some-block', 'Title', array() ) );

		$result = acf_register_block_field_group_from_fields(
			'acf/group-from-fields',
			'Group From Fields',
			array(
				array(
					'name'  => 'gff_text',
					'label' => 'Text',
					'type'  => 'text',
				),
			),
			'Custom Group Title'
		);
		$this->track_group( 'group_acf_group_from_fields', array( 'field_acf_group_from_fields_gff_text' ) );

		$this->assertTrue( $result );

		$group = acf_get_field_group( 'group_acf_group_from_fields' );
		$this->assertSame( 'Custom Group Title', $group['title'] );
		$this->assertSame(
			array(
				'param'    => 'block',
				'operator' => '==',
				'value'    => 'acf/group-from-fields',
			),
			$group['location'][0][0]
		);
	}

	/**
	 * Test that acf_get_block_fields() returns fields located to the block.
	 */
	public function test_get_block_fields() {
		$this->assertSame( array(), acf_get_block_fields( array() ) );

		acf_add_local_field_group(
			array(
				'key'      => 'group_blocks_fields_test',
				'title'    => 'Block Fields Test',
				'fields'   => array(
					array(
						'key'   => 'field_blocks_fields_test_text',
						'name'  => 'bft_text',
						'label' => 'Text',
						'type'  => 'text',
					),
				),
				'location' => array(
					array(
						array(
							'param'    => 'block',
							'operator' => '==',
							'value'    => 'acf/fields-test-block',
						),
					),
				),
			)
		);
		$this->track_group( 'group_blocks_fields_test', array( 'field_blocks_fields_test_text' ) );

		$fields = acf_get_block_fields( array( 'name' => 'acf/fields-test-block' ) );
		$this->assertCount( 1, $fields );
		$this->assertSame( 'bft_text', $fields[0]['name'] );

		// A different block gets no fields.
		$this->assertSame( array(), acf_get_block_fields( array( 'name' => 'acf/other-block' ) ) );
	}

	/**
	 * Test full block.json file registration through register_block_type().
	 */
	public function test_block_json_file_registration_and_render() {
		$dir = sys_get_temp_dir() . '/scf-block-json-' . uniqid();
		mkdir( $dir );
		$this->temp_paths[] = $dir;

		file_put_contents(
			$dir . '/block.json',
			wp_json_encode(
				array(
					'name'  => 'jsonfile-block',
					'title' => 'JSON File Block',
					'acf'   => array(
						'mode'           => 'preview',
						'renderTemplate' => 'render.php',
						'fields'         => array(
							array(
								'name'  => 'jsonfile_text',
								'label' => 'Text',
								'type'  => 'text',
							),
						),
					),
				)
			)
		);
		file_put_contents( $dir . '/render.php', '<?php echo "VAL[" . get_field( "jsonfile_text" ) . "]"; ?>' );

		$attacker_dir = sys_get_temp_dir() . '/scf-block-json-attacker-' . uniqid();
		mkdir( $attacker_dir );
		$this->temp_paths[] = $attacker_dir;
		file_put_contents( $attacker_dir . '/render.php', '<?php echo "ATTACKER_TEMPLATE"; ?>' );

		$wp_block_type       = register_block_type( $dir );
		$this->block_names[] = 'acf/jsonfile-block';
		$this->track_group( 'group_acf_jsonfile_block', array( 'field_acf_jsonfile_block_jsonfile_text' ) );

		// The name was namespaced and SCF took over rendering.
		$this->assertSame( 'acf/jsonfile-block', $wp_block_type->name );
		$this->assertSame( 'acf_render_block_callback', $wp_block_type->render_callback );

		// Stored in the SCF block-types store with the block.json path.
		$stored = acf_get_block_type( 'acf/jsonfile-block' );
		$this->assertSame( 'render.php', $stored['render_template'] );
		// WordPress resolves the block.json path via realpath(), so on macOS
		// /var/... becomes /private/var/... for temp directories.
		$this->assertSame( realpath( $dir ), realpath( $stored['path'] ) );

		// The inline fields were registered as a local field group.
		$this->assertTrue( acf_is_local_field_group( 'group_acf_jsonfile_block' ) );

		// Render the block through the real WordPress pipeline.
		$attributes = array(
			'name' => 'acf/jsonfile-block',
			'path' => $attacker_dir,
			'data' => array(
				'jsonfile_text'  => 'FromJson',
				'_jsonfile_text' => 'field_acf_jsonfile_block_jsonfile_text',
			),
		);
		$html       = do_blocks( sprintf( '<!-- wp:acf/jsonfile-block %s /-->', wp_json_encode( $attributes ) ) );
		$this->assertStringContainsString( 'VAL[FromJson]', $html );
		$this->assertStringNotContainsString( 'ATTACKER_TEMPLATE', $html );
	}

	/**
	 * Test that the template path is resolved from the registered block type
	 * and never from the passed block array.
	 */
	public function test_block_render_template_ignores_path_in_block_array() {
		$trusted_dir = sys_get_temp_dir() . '/scf-block-trusted-' . uniqid();
		mkdir( $trusted_dir );
		$this->temp_paths[] = $trusted_dir;
		file_put_contents( $trusted_dir . '/render.php', '<?php echo "TRUSTED_TEMPLATE"; ?>' );

		$attacker_dir = sys_get_temp_dir() . '/scf-block-attacker-' . uniqid();
		mkdir( $attacker_dir );
		$this->temp_paths[] = $attacker_dir;
		file_put_contents( $attacker_dir . '/render.php', '<?php echo "ATTACKER_TEMPLATE"; ?>' );

		$this->register_block(
			array(
				'name'            => 'render-template-block',
				'title'           => 'Render Template Block',
				'render_template' => 'render.php',
				'path'            => $trusted_dir,
			)
		);

		ob_start();
		acf_block_render_template(
			array(
				'name'            => 'acf/render-template-block',
				'render_template' => 'render.php',
				'path'            => $attacker_dir,
			),
			'',
			false,
			0,
			null,
			array()
		);
		$html = ob_get_clean();

		$this->assertStringContainsString( 'TRUSTED_TEMPLATE', $html );
		$this->assertStringNotContainsString( 'ATTACKER_TEMPLATE', $html );
	}

	/**
	 * Test that a render template using a stream wrapper is never included.
	 */
	public function test_block_render_template_rejects_stream_wrappers() {
		$attacker_dir = sys_get_temp_dir() . '/scf-block-wrapper-' . uniqid();
		mkdir( $attacker_dir );
		$this->temp_paths[] = $attacker_dir;
		file_put_contents( $attacker_dir . '/render.php', '<?php echo "ATTACKER_TEMPLATE"; ?>' );

		$this->register_block(
			array(
				'name'            => 'wrapper-template-block',
				'title'           => 'Wrapper Template Block',
				'render_template' => 'render.php',
			)
		);

		// The file:// wrapper resolves to a real, includable file, so this would
		// render if the stream wrapper check was missing.
		ob_start();
		acf_block_render_template(
			array(
				'name'            => 'acf/wrapper-template-block',
				'render_template' => 'file://' . $attacker_dir . '/render.php',
			),
			'',
			false,
			0,
			null,
			array()
		);
		$html = ob_get_clean();

		$this->assertStringNotContainsString( 'ATTACKER_TEMPLATE', $html );
	}

	/**
	 * Test stream wrapper detection.
	 */
	public function test_path_has_stream_wrapper() {
		$this->assertTrue( scf_path_has_stream_wrapper( 'phar:///tmp/attacker.phar' ) );
		$this->assertTrue( scf_path_has_stream_wrapper( 'php://input' ) );
		$this->assertTrue( scf_path_has_stream_wrapper( 'data://text/plain;base64,AAAA' ) );
		$this->assertTrue( scf_path_has_stream_wrapper( 'compress.zlib://file.gz' ) );
		$this->assertTrue( scf_path_has_stream_wrapper( 'HTTPS://example.com/x.php' ) );

		$this->assertFalse( scf_path_has_stream_wrapper( '/var/www/theme/render.php' ) );
		$this->assertFalse( scf_path_has_stream_wrapper( 'render.php' ) );
		$this->assertFalse( scf_path_has_stream_wrapper( 'blocks/testimonial/render.php' ) );
		$this->assertFalse( scf_path_has_stream_wrapper( '' ) );
		// A wrapper that is not at the start of the path is just a directory name.
		$this->assertFalse( scf_path_has_stream_wrapper( '/var/www/phar://render.php' ) );
	}

	/**
	 * Test that saving content converts block data to the meta format.
	 */
	public function test_parse_save_blocks_converts_data_to_meta_format() {
		$this->register_block(
			array(
				'name'  => 'save-block',
				'title' => 'Save Block',
			)
		);
		acf_add_local_field_group(
			array(
				'key'      => 'group_blocks_save_test',
				'title'    => 'Save Test',
				'fields'   => array(
					array(
						'key'   => 'field_blocks_save_text',
						'name'  => 'save_text',
						'label' => 'Text',
						'type'  => 'text',
					),
				),
				'location' => array(
					array(
						array(
							'param'    => 'block',
							'operator' => '==',
							'value'    => 'acf/save-block',
						),
					),
				),
			)
		);
		$this->track_group( 'group_blocks_save_test', array( 'field_blocks_save_text' ) );

		$content = '<!-- wp:acf/save-block {"id":"block_savetest","name":"acf/save-block","data":{"field_blocks_save_text":"Saved"}} /-->';
		$parsed  = stripslashes( acf_parse_save_blocks( addslashes( $content ) ) );
		acf_reset_meta( 'block_savetest' );

		// Field-key format is converted to name/_name meta format.
		$this->assertStringContainsString( '"save_text":"Saved"', $parsed );
		$this->assertStringContainsString( '"_save_text":"field_blocks_save_text"', $parsed );
		$this->assertStringNotContainsString( '"field_blocks_save_text":"Saved"', $parsed );
		$this->assertStringStartsWith( '<!-- wp:acf/save-block ', $parsed );
		$this->assertStringEndsWith( ' /-->', $parsed );

		// Non-SCF blocks are untouched.
		$core = '<!-- wp:core/paragraph {"align":"wide"} -->';
		$this->assertSame( $core, stripslashes( acf_parse_save_blocks( addslashes( $core ) ) ) );
	}

	/**
	 * Test that unclosed block comments don't stop block parsing or empty the content.
	 */
	public function test_parse_save_blocks_with_unclosed_block_comments() {
		$this->register_block(
			array(
				'name'  => 'save-block',
				'title' => 'Save Block',
			)
		);

		$content = addslashes( '<!-- wp:acf/save-block {"name":"acf/other"} /-->' . str_repeat( '<!-- wp:a {"' . str_repeat( 'x', 80 ) . '"} ', 200 ) . '<p></p>' );
		$limit   = ini_get( 'pcre.backtrack_limit' );

		// phpcs:disable WordPress.PHP.IniSet.Risky -- Lowers the PCRE backtrack limit for this test only.
		try {
			ini_set( 'pcre.backtrack_limit', '5000' );
			$parsed = acf_parse_save_blocks( $content );

			ini_set( 'pcre.backtrack_limit', '1' );
			$failed = acf_parse_save_blocks( $content );
		} finally {
			ini_set( 'pcre.backtrack_limit', $limit );
		}
		// phpcs:enable

		$this->assertSame( str_replace( 'acf/other', 'acf/save-block', $content ), $parsed );
		$this->assertSame( $content, $failed );
	}

	/**
	 * Test that kses keeps bare ampersands in block data.
	 */
	public function test_kses_keeps_ampersands_in_block_data() {
		$this->register_block(
			array(
				'name'  => 'kses-block',
				'title' => 'Kses Block',
			)
		);

		$content = '<!-- wp:acf/kses-block {"name":"acf/kses-block","data":{"url":"https://example.com/?a=1\u0026section=y"}} /-->';

		$this->assertSame(
			'<!-- wp:acf/kses-block {"name":"acf/kses-block","data":{"url":"https://example.com/?a=1\u0026amp;section=y"}} /-->',
			wp_kses_post( $content )
		);
	}

	/**
	 * Test that unclosed block comments don't stop kses from keeping ampersands.
	 */
	public function test_kses_keeps_ampersands_with_unclosed_block_comments() {
		$this->register_block(
			array(
				'name'  => 'kses-block',
				'title' => 'Kses Block',
			)
		);

		$block    = '<!-- wp:acf/kses-block {"name":"acf/kses-block","data":{"url":"https://example.com/?a=1\u0026section=y"}} /-->';
		$unclosed = str_repeat( '<!-- wp:a {"' . str_repeat( 'x', 80 ) . '"} ', 200 ) . '<p></p>';
		$limit    = ini_get( 'pcre.backtrack_limit' );

		// phpcs:disable WordPress.PHP.IniSet.Risky -- Lowers the PCRE backtrack limit for this test only.
		try {
			ini_set( 'pcre.backtrack_limit', '5000' );
			$normalized = acf_pre_kses_normalize_block_data( $block . $unclosed );
		} finally {
			ini_set( 'pcre.backtrack_limit', $limit );
		}
		// phpcs:enable

		$this->assertSame( str_replace( '\u0026section', '\u0026amp;section', $block ) . $unclosed, $normalized );
	}

	/**
	 * Test save handling and meta value collection for use_post_meta blocks.
	 */
	public function test_parse_save_blocks_use_post_meta_collects_values() {
		$this->register_block(
			array(
				'name'          => 'meta-block',
				'title'         => 'Meta Block',
				'use_post_meta' => true,
			)
		);

		acf_add_local_field_group(
			array(
				'key'      => 'group_meta_block',
				'title'    => 'Meta Block fields',
				'fields'   => array(
					array(
						'key'  => 'field_meta_text',
						'name' => 'meta_text',
						'type' => 'text',
					),
				),
				'location' => array(
					array(
						array(
							'param'    => 'block',
							'operator' => '==',
							'value'    => 'acf/meta-block',
						),
					),
				),
			)
		);

		$this->assertTrue( acf_block_uses_post_meta( array( 'name' => 'acf/meta-block' ) ) );
		$this->assertFalse( acf_block_uses_post_meta( array( 'name' => 'acf/unknown' ) ) );

		$content = '<!-- wp:acf/meta-block {"id":"block_metatest","name":"acf/meta-block","data":{"field_meta_text":"MetaVal"}} /-->';
		$parsed  = stripslashes( acf_parse_save_blocks( addslashes( $content ) ) );

		// Data is stripped from post content and cached for the save_post hook.
		$this->assertStringNotContainsString( 'MetaVal', $parsed );
		$this->assertStringContainsString( '"id":"block_metatest"', $parsed );
		$this->assertTrue( acf_get_store( 'block-meta-values' )->has( 'block_metatest' ) );

		// The values are collected for saving and removed from the cache.
		$values = acf_get_block_meta_values_to_save( $parsed );
		$this->assertSame( array( 'field_meta_text' => 'MetaVal' ), $values );
		$this->assertFalse( acf_get_store( 'block-meta-values' )->has( 'block_metatest' ) );

		// Empty/non-block content short-circuits.
		$this->assertSame( array(), acf_get_block_meta_values_to_save( '' ) );
		$this->assertSame( array(), acf_get_block_meta_values_to_save( 'plain text' ) );

		acf_remove_local_field_group( 'group_meta_block' );
	}

	/**
	 * Registers a block that saves its fields to post meta, with one text field located on it.
	 */
	private function register_saved_meta_block() {
		$this->register_block(
			array(
				'name'          => 'saved-meta-block',
				'title'         => 'Saved Meta Block',
				'use_post_meta' => true,
			)
		);
		acf_add_local_field_group(
			array(
				'key'      => 'group_saved_meta_block',
				'title'    => 'Saved Meta Block fields',
				'fields'   => array(
					array(
						'key'  => 'field_saved_meta_text',
						'name' => 'saved_meta_text',
						'type' => 'text',
					),
				),
				'location' => array(
					array(
						array(
							'param'    => 'block',
							'operator' => '==',
							'value'    => 'acf/saved-meta-block',
						),
					),
				),
			)
		);
		$this->track_group( 'group_saved_meta_block', array( 'field_saved_meta_text' ) );
	}

	/**
	 * Inserts or updates a post with a saved-meta-block whose data sets the text field.
	 *
	 * @param array $postarr The post data, without the content.
	 * @return integer The post ID.
	 */
	private function save_post_with_saved_meta_block( $postarr ) {
		// WorDBless stores the slashed post data, which acf_save_block_meta_values() can't parse.
		add_filter( 'wp_insert_post_data', 'wp_unslash', 9 );

		try {
			$postarr['post_content'] = '<!-- wp:acf/saved-meta-block {"id":"block_saved_meta","name":"acf/saved-meta-block","data":{"saved_meta_text":"Saved value"}} /-->';

			return wp_insert_post( wp_slash( $postarr ) );
		} finally {
			remove_filter( 'wp_insert_post_data', 'wp_unslash', 9 );
		}
	}

	/**
	 * Post meta blocks save their values when post content is saved from a trusted context, such as cron with no user.
	 */
	public function test_save_block_meta_values_from_a_trusted_context() {
		$this->register_saved_meta_block();

		wp_set_current_user( 0 );
		add_filter( 'wp_doing_cron', '__return_true' );

		try {
			$post_id = $this->save_post_with_saved_meta_block(
				array(
					'post_title'  => 'Block meta post',
					'post_status' => 'publish',
				)
			);

			$this->assertSame( 'Saved value', get_post_meta( $post_id, 'saved_meta_text', true ) );
		} finally {
			remove_filter( 'wp_doing_cron', '__return_true' );
		}
	}

	/**
	 * Provides saves after which the user who made them can no longer edit the post.
	 *
	 * @return array
	 */
	public function block_meta_save_losing_permission_provider() {
		return array(
			'publishing an own draft'    => array( true ),
			'inserting a published post' => array( false ),
		);
	}

	/**
	 * Post meta blocks save their values when the save itself takes away the user's permission to
	 * edit the post, as for a role that can publish but not edit published posts.
	 *
	 * @dataProvider block_meta_save_losing_permission_provider
	 *
	 * @param boolean $update Whether the user publishes an existing draft or inserts a published post.
	 */
	public function test_save_block_meta_values_when_the_save_removes_edit_permission( $update ) {
		$this->register_saved_meta_block();

		add_role(
			'block_meta_publisher',
			'Block Meta Publisher',
			array(
				'read'          => true,
				'edit_posts'    => true,
				'publish_posts' => true,
			)
		);

		$user_id = wp_insert_user(
			array(
				'user_login' => 'block-meta-publisher-' . ( $update ? 'update' : 'insert' ),
				'user_pass'  => 'password',
				'role'       => 'block_meta_publisher',
			)
		);
		wp_set_current_user( $user_id );

		try {
			$postarr = array(
				'post_title'  => 'Published by a publisher',
				'post_status' => 'publish',
				'post_author' => $user_id,
			);

			if ( $update ) {
				$postarr['ID'] = wp_insert_post(
					array(
						'post_title'  => 'Draft by a publisher',
						'post_status' => 'draft',
						'post_author' => $user_id,
					)
				);
				$this->assertTrue( current_user_can( 'edit_post', $postarr['ID'] ) );
			}

			$post_id = $this->save_post_with_saved_meta_block( $postarr );

			$this->assertFalse( current_user_can( 'edit_post', $post_id ) );
			$this->assertSame( 'Saved value', get_post_meta( $post_id, 'saved_meta_text', true ) );
		} finally {
			wp_set_current_user( 0 );
			remove_role( 'block_meta_publisher' );
		}
	}

	/**
	 * Test that use_post_meta blocks load their data from post meta.
	 */
	public function test_add_block_meta_values_loads_from_post_meta() {
		$this->register_block(
			array(
				'name'          => 'meta-load-block',
				'title'         => 'Meta Load Block',
				'use_post_meta' => true,
			)
		);
		acf_add_local_field_group(
			array(
				'key'      => 'group_blocks_meta_load',
				'title'    => 'Meta Load',
				'fields'   => array(
					array(
						'key'   => 'field_blocks_meta_load_text',
						'name'  => 'meta_load_text',
						'label' => 'Text',
						'type'  => 'text',
					),
				),
				'location' => array(
					array(
						array(
							'param'    => 'block',
							'operator' => '==',
							'value'    => 'acf/meta-load-block',
						),
					),
				),
			)
		);
		$this->track_group( 'group_blocks_meta_load', array( 'field_blocks_meta_load_text' ) );

		$post_id = wp_insert_post(
			array(
				'post_type'   => 'post',
				'post_title'  => 'Meta Load Test',
				'post_status' => 'publish',
			)
		);
		update_post_meta( $post_id, 'meta_load_text', 'Stored Value' );
		update_post_meta( $post_id, '_meta_load_text', 'field_blocks_meta_load_text' );

		$block = array(
			'id'            => 'block_metaload',
			'name'          => 'acf/meta-load-block',
			'data'          => array(),
			'use_post_meta' => true,
		);

		$block = acf_add_block_meta_values( $block, $post_id );

		$this->assertSame( 'Stored Value', $block['data']['meta_load_text'] );
		$this->assertSame( 'field_blocks_meta_load_text', $block['data']['_meta_load_text'] );
		$this->assertTrue( (bool) acf_get_data( 'block_metaload_loaded_meta_values' ) );

		// A block that already has data is returned untouched.
		$existing = array(
			'id'            => 'block_other',
			'name'          => 'acf/meta-load-block',
			'data'          => array( 'meta_load_text' => 'Existing' ),
			'use_post_meta' => true,
		);
		$this->assertSame( $existing, acf_add_block_meta_values( $existing, $post_id ) );
	}

	/**
	 * Test that use_post_meta blocks do not load the values of a password-protected
	 * post for a visitor who hasn't entered the password but still do for an editor.
	 */
	public function test_add_block_meta_values_hides_password_protected_post_meta() {
		$this->register_block(
			array(
				'name'          => 'meta-protected-block',
				'title'         => 'Meta Protected Block',
				'use_post_meta' => true,
			)
		);
		acf_add_local_field_group(
			array(
				'key'      => 'group_blocks_meta_protected',
				'title'    => 'Meta Protected',
				'fields'   => array(
					array(
						'key'   => 'field_blocks_meta_protected_text',
						'name'  => 'meta_protected_text',
						'label' => 'Text',
						'type'  => 'text',
					),
				),
				'location' => array(
					array(
						array(
							'param'    => 'block',
							'operator' => '==',
							'value'    => 'acf/meta-protected-block',
						),
					),
				),
			)
		);
		$this->track_group( 'group_blocks_meta_protected', array( 'field_blocks_meta_protected_text' ) );

		$post_id = wp_insert_post(
			array(
				'post_type'     => 'post',
				'post_title'    => 'Meta Protected Test',
				'post_status'   => 'publish',
				'post_password' => 'block-secret',
			)
		);
		update_post_meta( $post_id, 'meta_protected_text', 'Locked Value' );
		update_post_meta( $post_id, '_meta_protected_text', 'field_blocks_meta_protected_text' );

		$block = array(
			'id'            => 'block_metaprotected',
			'name'          => 'acf/meta-protected-block',
			'data'          => array(),
			'use_post_meta' => true,
		);

		// A logged-out visitor who hasn't entered the password gets no values.
		wp_set_current_user( 0 );
		$this->assertSame( $block, acf_add_block_meta_values( $block, $post_id ) );
		$this->assertFalse( (bool) acf_get_data( 'block_metaprotected_loaded_meta_values' ) );

		// Once the password has been entered the values load as usual.
		add_filter( 'post_password_required', '__return_false' );
		$unlocked = acf_add_block_meta_values( $block, $post_id );
		remove_filter( 'post_password_required', '__return_false' );
		$this->assertSame( 'Locked Value', $unlocked['data']['meta_protected_text'] );

		// A user who can edit the post (i.e. in the block editor) gets the values too.
		acf_get_store( 'values' )->reset();
		$editor_id = wp_insert_user(
			array(
				'user_login' => 'meta_protected_editor',
				'user_pass'  => wp_generate_password(),
				'role'       => 'editor',
			)
		);
		wp_set_current_user( $editor_id );
		$for_editor = acf_add_block_meta_values( $block, $post_id );
		wp_set_current_user( 0 );
		$this->assertSame( 'Locked Value', $for_editor['data']['meta_protected_text'] );
	}
}
