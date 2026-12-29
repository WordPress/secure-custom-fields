<?php
/**
 * Tests for ACF_Rest_Api class.
 *
 * Tests field loading, updating, schema generation, and permissions enforcement
 * for the REST API integration.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

// Load the REST API classes.
acf_include( 'includes/rest-api/class-acf-rest-api.php' );
acf_include( 'includes/rest-api/class-acf-rest-request.php' );
acf_include( 'includes/rest-api/class-acf-rest-embed-links.php' );
acf_include( 'includes/rest-api/acf-rest-api-functions.php' );

/**
 * Class Test_ACF_Rest_Api
 *
 * Tests for the main ACF REST API class.
 *
 * @group rest-api
 * @group p0-critical
 */
class Test_ACF_Rest_Api extends BaseTestCase {

	/**
	 * The REST API instance.
	 *
	 * @var ACF_Rest_Api
	 */
	protected $rest_api;

	/**
	 * Reflection for accessing private methods.
	 *
	 * @var ReflectionClass
	 */
	protected $reflection;

	/**
	 * Test field group data.
	 *
	 * @var array
	 */
	protected $test_field_group;

	/**
	 * Test post ID.
	 *
	 * @var int
	 */
	protected $test_post_id;

	/**
	 * Original REST API enabled setting.
	 *
	 * @var bool
	 */
	protected $original_rest_api_enabled;

	/**
	 * Original REST API format setting.
	 *
	 * @var string
	 */
	protected $original_rest_api_format;

	/**
	 * Original REST API embed links setting.
	 *
	 * @var bool
	 */
	protected $original_rest_api_embed_links;

	/**
	 * Original bidirection setting.
	 *
	 * @var bool
	 */
	protected $original_bidirection_setting;

	/**
	 * Set up test fixtures.
	 */
	public function set_up(): void {
		parent::set_up();

		// Ensure location types are loaded for location matching tests.
		if ( ! class_exists( 'ACF_Location_Post_Type' ) ) {
			acf_include( 'includes/locations/class-acf-location-post-type.php' );
		}
		if ( ! class_exists( 'ACF_Location_Post_Status' ) ) {
			acf_include( 'includes/locations/class-acf-location-post-status.php' );
		}
		if ( ! class_exists( 'ACF_Location_User_Form' ) ) {
			acf_include( 'includes/locations/class-acf-location-user-form.php' );
		}
		if ( ! class_exists( 'ACF_Location_Comment' ) ) {
			acf_include( 'includes/locations/class-acf-location-comment.php' );
		}
		if ( ! class_exists( 'ACF_Location_Taxonomy' ) ) {
			acf_include( 'includes/locations/class-acf-location-taxonomy.php' );
		}
		$field_types = array(
			'relationship'     => array( 'acf_field_relationship', 'includes/fields/class-acf-field-relationship.php' ),
			'text'             => array( 'acf_field_text', 'includes/fields/class-acf-field-text.php' ),
			'group'            => array( 'acf_field__group', 'includes/fields/class-acf-field-group.php' ),
			'repeater'         => array( 'acf_field_repeater', 'includes/fields/class-acf-field-repeater.php' ),
			'flexible_content' => array( 'acf_field_flexible_content', 'includes/fields/class-acf-field-flexible-content.php' ),
			'clone'            => array( 'acf_field_clone', 'includes/fields/class-acf-field-clone.php' ),
			'file'             => array( 'acf_field_file', 'includes/fields/class-acf-field-file.php' ),
			'image'            => array( 'acf_field_image', 'includes/fields/class-acf-field-image.php' ),
			'gallery'          => array( 'acf_field_gallery', 'includes/fields/class-acf-field-gallery.php' ),
		);
		if ( ! class_exists( 'acf_repeater_table' ) ) {
			acf_include( 'includes/fields/class-acf-repeater-table.php' );
		}
		foreach ( $field_types as $type => list( $class, $file ) ) {
			if ( ! class_exists( $class ) ) {
				acf_include( $file );
			} elseif ( ! has_filter( "acf/update_value/type={$type}" ) ) {
				acf_register_field_type( $class );
			}
		}
		if ( ! class_exists( 'acf_field_user' ) ) {
			acf_include( 'includes/fields/class-acf-field-user.php' );
		}
		if ( ! has_filter( 'acf/format_value/type=user' ) ) {
			acf_register_field_type( 'acf_field_user' );
		}
		if ( ! has_filter( 'acf/format_value/type=group' ) ) {
			acf_register_field_type( 'acf_field__group' );
		}

		// Store original settings.
		$this->original_rest_api_enabled     = acf_get_setting( 'rest_api_enabled' );
		$this->original_rest_api_format      = acf_get_setting( 'rest_api_format' );
		$this->original_rest_api_embed_links = acf_get_setting( 'rest_api_embed_links' );
		$this->original_bidirection_setting  = acf_get_setting( 'enable_bidirection' );

		// Enable REST API.
		acf_update_setting( 'rest_api_enabled', true );
		acf_update_setting( 'rest_api_format', 'light' );
		acf_update_setting( 'rest_api_embed_links', false );
		acf_update_setting( 'enable_bidirection', true );

		// Create the REST API instance.
		$this->rest_api   = new ACF_Rest_Api();
		$this->reflection = new ReflectionClass( $this->rest_api );

		// Create a test post.
		$this->test_post_id = wp_insert_post(
			array(
				'post_title'  => 'Test Post',
				'post_status' => 'publish',
				'post_type'   => 'post',
			)
		);

		// Create a test field group.
		$this->test_field_group = array(
			'key'          => 'group_test_rest_api',
			'title'        => 'Test REST API Field Group',
			'fields'       => array(),
			'location'     => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'post',
					),
				),
			),
			'show_in_rest' => true,
			'active'       => true,
		);
	}

	/**
	 * Tear down test fixtures.
	 */
	public function tear_down(): void {
		// Restore original settings.
		acf_update_setting( 'rest_api_enabled', $this->original_rest_api_enabled );
		acf_update_setting( 'rest_api_format', $this->original_rest_api_format );
		acf_update_setting( 'rest_api_embed_links', $this->original_rest_api_embed_links );
		acf_update_setting( 'enable_bidirection', $this->original_bidirection_setting );
		remove_filter( 'acf/settings/enable_datastore', '__return_true' );
		unregister_meta_key( 'post', '_acf' );
		acf_set_data( 'acf_doing_bidirectional_update', false );
		wp_set_current_user( 0 );
		foreach ( acf_get_local_field_groups() as $field_group ) {
			if ( strpos( $field_group['key'], 'group_test_rest_security_' ) === 0 ) {
				acf_remove_local_field_group( $field_group['key'] );
			}
		}

		// Clean up test post.
		if ( $this->test_post_id ) {
			wp_delete_post( $this->test_post_id, true );
		}

		// Clean up field groups.
		$field_groups = acf_get_field_groups();
		foreach ( $field_groups as $field_group ) {
			if ( strpos( $field_group['key'], 'group_test_' ) === 0 ) {
				acf_delete_field_group( $field_group['ID'] );
			}
		}

		parent::tear_down();
	}

	// =========================================================================
	// Class Structure and Hook Tests
	// =========================================================================

	/**
	 * Test constructor hooks are registered.
	 */
	public function test_constructor_registers_hooks() {
		$new_instance = new ACF_Rest_Api();

		// Check that the filter is registered.
		$this->assertNotFalse(
			has_filter( 'rest_pre_dispatch', array( $new_instance, 'initialize' ) ),
			'rest_pre_dispatch filter should be registered'
		);

		// Check that the action is registered.
		$this->assertNotFalse(
			has_action( 'rest_api_init', array( $new_instance, 'register_field' ) ),
			'rest_api_init action should be registered'
		);
	}

	// =========================================================================
	// REST API Enabled/Disabled Tests
	// =========================================================================

	/**
	 * Test initialize returns early when REST API is disabled.
	 */
	public function test_initialize_returns_when_disabled() {
		acf_update_setting( 'rest_api_enabled', false );

		$result = $this->rest_api->initialize( null, null, new WP_REST_Request() );

		$this->assertNull( $result, 'initialize should return null when REST API is disabled' );
	}

	/**
	 * Test register_field returns early when REST API is disabled.
	 */
	public function test_register_field_returns_when_disabled() {
		acf_update_setting( 'rest_api_enabled', false );

		// Should not throw any errors.
		$this->rest_api->register_field();

		$this->assertTrue( true, 'register_field should return gracefully when REST API is disabled' );
	}

	// =========================================================================
	// Make Identifier Tests
	// =========================================================================

	/**
	 * Test make_identifier for different object types.
	 *
	 * @dataProvider make_identifier_provider
	 *
	 * @param int    $object_id   The object ID.
	 * @param string $object_type The object type.
	 * @param mixed  $expected    The expected identifier.
	 */
	public function test_make_identifier( $object_id, $object_type, $expected ) {
		$method = $this->reflection->getMethod( 'make_identifier' );
		$method->setAccessible( true );

		$result = $method->invoke( $this->rest_api, $object_id, $object_type );

		$this->assertEquals( $expected, $result, "make_identifier should return correct format for {$object_type}" );
	}

	/**
	 * Data provider for make_identifier tests.
	 *
	 * @return array
	 */
	public function make_identifier_provider() {
		return array(
			'user object'    => array( 123, 'user', 'user_123' ),
			'term object'    => array( 456, 'term', 'term_456' ),
			'comment object' => array( 789, 'comment', 'comment_789' ),
			'post object'    => array( 100, 'post', 100 ),
			'unknown type'   => array( 200, 'unknown', 200 ),
		);
	}

	// =========================================================================
	// Schema Generation Tests
	// =========================================================================

	/**
	 * Test get_schema returns base structure.
	 */
	public function test_get_schema_base_structure() {
		// Initialize with a mock REST request first.
		$wp_request = new WP_REST_Request( 'GET', '/wp/v2/posts/' . $this->test_post_id );
		$this->rest_api->initialize( null, null, $wp_request );

		$method = $this->reflection->getMethod( 'get_schema' );
		$method->setAccessible( true );

		$schema = $method->invoke( $this->rest_api );

		$this->assertIsArray( $schema );
		$this->assertEquals( 'ACF field data', $schema['description'] );
		$this->assertEquals( 'object', $schema['type'] );
		$this->assertArrayHasKey( 'properties', $schema );
		$this->assertArrayHasKey( 'arg_options', $schema );
		$this->assertArrayHasKey( 'validate_callback', $schema['arg_options'] );
	}

	// =========================================================================
	// Validate REST Arg Tests
	// =========================================================================

	/**
	 * Test validate_rest_arg with valid data.
	 */
	public function test_validate_rest_arg_with_valid_data() {
		$request = new WP_REST_Request();
		$request->set_attributes(
			array(
				'args' => array(
					'acf' => array(
						'type' => 'object',
					),
				),
			)
		);

		$result = $this->rest_api->validate_rest_arg( array(), $request, 'acf' );

		$this->assertTrue( $result, 'Empty array should be valid' );
	}

	/**
	 * Test validate_rest_arg with unknown field continues gracefully.
	 */
	public function test_validate_rest_arg_with_unknown_field() {
		$request = new WP_REST_Request();
		$request->set_attributes(
			array(
				'args' => array(
					'acf' => array(
						'type' => 'object',
					),
				),
			)
		);

		$value = array(
			'nonexistent_field' => 'some_value',
		);

		$result = $this->rest_api->validate_rest_arg( $value, $request, 'acf' );

		$this->assertTrue( $result, 'Unknown fields should be skipped and return true' );
	}

	// =========================================================================
	// Load Fields Tests
	// =========================================================================

	/**
	 * Test load_fields returns empty array when object ID is missing.
	 */
	public function test_load_fields_returns_empty_without_object_id() {
		// Set up the request property to prevent null access errors.
		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );

		$mock_request                  = new stdClass();
		$mock_request->object_type     = 'post';
		$mock_request->object_sub_type = 'post';
		$request_prop->setValue( $this->rest_api, $mock_request );

		$object  = array(); // Empty object, no ID.
		$request = new WP_REST_Request();

		$result = $this->rest_api->load_fields( $object, 'acf', $request, 'post' );

		$this->assertIsArray( $result );
		$this->assertEmpty( $result, 'Should return empty array when object ID cannot be determined' );
	}

	/**
	 * Test load_fields returns empty array when no field groups exist.
	 */
	public function test_load_fields_returns_empty_without_field_groups() {
		// Initialize the REST API with a mock request first.
		$mock_request = $this->createMock( WP_REST_Request::class );
		$mock_request->method( 'get_route' )->willReturn( '/wp/v2/posts/' . $this->test_post_id );

		$this->rest_api->initialize( null, null, $mock_request );

		$object = array( 'id' => $this->test_post_id );

		$result = $this->rest_api->load_fields( $object, 'acf', new WP_REST_Request(), 'post' );

		$this->assertIsArray( $result );
	}

	/**
	 * Builds a stand-in for the parsed ACF REST request of a post.
	 *
	 * @return object
	 */
	private function get_mock_post_request() {
		return new class() {
			/**
			 * The REST object type.
			 *
			 * @var string
			 */
			public $object_type = 'post';

			/**
			 * The REST object subtype.
			 *
			 * @var string
			 */
			public $object_sub_type = 'post';

			/**
			 * The REST request method.
			 *
			 * @var string
			 */
			public $http_method = 'GET';

			/**
			 * Get a URL parameter value.
			 *
			 * @param string $param The URL parameter name.
			 * @return null
			 */
			public function get_url_param( $param ) {
				return null;
			}
		};
	}

	/**
	 * Field values of a password-protected post are only returned once the post is unlocked.
	 */
	public function test_load_fields_hides_password_protected_post_values() {
		wp_set_current_user( 0 );

		$protected_id = wp_insert_post(
			array(
				'post_title'    => 'Protected Post',
				'post_status'   => 'publish',
				'post_type'     => 'post',
				'post_password' => 'rest-secret',
			)
		);

		acf_add_local_field_group(
			array_merge(
				$this->test_field_group,
				array(
					'key'    => 'group_test_rest_protected',
					'title'  => 'Test REST Protected',
					'fields' => array(
						array(
							'key'   => 'field_test_rest_protected_text',
							'label' => 'Protected Text',
							'name'  => 'test_rest_protected_text',
							'type'  => 'text',
						),
					),
				)
			)
		);
		update_field( 'field_test_rest_protected_text', 'Locked value', $protected_id );
		acf_get_store( 'fields' )->reset();
		acf_get_store( 'values' )->reset();

		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );
		$request_prop->setValue( $this->rest_api, $this->get_mock_post_request() );

		$object  = array( 'id' => $protected_id );
		$request = new WP_REST_Request( 'GET', '/wp/v2/posts/' . $protected_id );

		$this->assertSame( array(), $this->rest_api->load_fields( $object, 'acf', $request, 'post' ), 'Anonymous readers' );

		$wrong_password = new WP_REST_Request( 'GET', '/wp/v2/posts/' . $protected_id );
		$wrong_password->set_param( 'password', 'not-the-password' );
		$this->assertSame( array(), $this->rest_api->load_fields( $object, 'acf', $wrong_password, 'post' ), 'Wrong password' );

		$right_password = new WP_REST_Request( 'GET', '/wp/v2/posts/' . $protected_id );
		$right_password->set_param( 'password', 'rest-secret' );
		$this->assertSame( 'Locked value', $this->rest_api->load_fields( $object, 'acf', $right_password, 'post' )['test_rest_protected_text'], 'Right password' );

		$editor = wp_insert_user(
			array(
				'user_login' => 'rest-protected-editor',
				'user_pass'  => 'password',
				'role'       => 'editor',
			)
		);
		wp_set_current_user( $editor );
		$this->assertSame( 'Locked value', $this->rest_api->load_fields( $object, 'acf', $request, 'post' )['test_rest_protected_text'], 'Editors' );
		wp_set_current_user( 0 );

		acf_remove_local_field_group( 'group_test_rest_protected' );
		acf_remove_local_field( 'field_test_rest_protected_text' );
		wp_delete_post( $protected_id, true );
	}

	/**
	 * Test load_fields uses REST-safe formatted values for User fields.
	 */
	public function test_load_fields_uses_rest_safe_user_formatted_values() {
		wp_set_current_user( 0 );

		$user_login = uniqid( 'rest_loaded_user_', false );
		$user_email = "{$user_login}@example.invalid";

		$user_id = wp_insert_user(
			array(
				'user_login' => $user_login,
				'user_pass'  => 'password',
				'user_email' => $user_email,
			)
		);

		$second_user_login = uniqid( 'rest_loaded_second_user_', false );
		$second_user_email = "{$second_user_login}@example.invalid";
		$second_user_id    = wp_insert_user(
			array(
				'user_login' => $second_user_login,
				'user_pass'  => 'password',
				'user_email' => $second_user_email,
			)
		);

		global $wpdb;
		$activation_key        = "{$user_login}-activation-key";
		$second_activation_key = "{$second_user_login}-activation-key";
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Test fixture needs a controlled activation key marker.
		$wpdb->update(
			$wpdb->users,
			array( 'user_activation_key' => $activation_key ),
			array( 'ID' => $user_id )
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Test fixture needs a controlled activation key marker.
		$wpdb->update(
			$wpdb->users,
			array( 'user_activation_key' => $second_activation_key ),
			array( 'ID' => $second_user_id )
		);
		clean_user_cache( $user_id );
		clean_user_cache( $second_user_id );

		acf_add_local_field_group(
			array_merge(
				$this->test_field_group,
				array(
					'key'    => 'group_test_rest_user_source_values',
					'title'  => 'Test REST User Source Values',
					'fields' => array(
						array(
							'key'           => 'field_test_rest_user_array',
							'label'         => 'Test REST User Array',
							'name'          => 'test_rest_user_array',
							'type'          => 'user',
							'required'      => 0,
							'multiple'      => 0,
							'return_format' => 'array',
							'role'          => array(),
							'allow_null'    => 0,
						),
						array(
							'key'           => 'field_test_rest_user_object',
							'label'         => 'Test REST User Object',
							'name'          => 'test_rest_user_object',
							'type'          => 'user',
							'required'      => 0,
							'multiple'      => 0,
							'return_format' => 'object',
							'role'          => array(),
							'allow_null'    => 0,
						),
						array(
							'key'        => 'field_test_rest_user_group',
							'label'      => 'Test REST User Group',
							'name'       => 'test_rest_user_group',
							'type'       => 'group',
							'sub_fields' => array(
								array(
									'key'           => 'field_test_rest_nested_user_array',
									'label'         => 'Test REST Nested User Array',
									'name'          => 'nested_user_array',
									'type'          => 'user',
									'required'      => 0,
									'multiple'      => 1,
									'return_format' => 'array',
									'role'          => array(),
									'allow_null'    => 0,
								),
								array(
									'key'           => 'field_test_rest_nested_user_object',
									'label'         => 'Test REST Nested User Object',
									'name'          => 'nested_user_object',
									'type'          => 'user',
									'required'      => 0,
									'multiple'      => 1,
									'return_format' => 'object',
									'role'          => array(),
									'allow_null'    => 0,
								),
							),
						),
					),
				)
			)
		);

		update_field( 'field_test_rest_user_array', $user_id, $this->test_post_id );
		update_field( 'field_test_rest_user_object', $user_id, $this->test_post_id );
		update_field(
			'field_test_rest_user_group',
			array(
				'field_test_rest_nested_user_array'  => array( $user_id, $second_user_id ),
				'field_test_rest_nested_user_object' => array( $user_id, $second_user_id ),
			),
			$this->test_post_id
		);
		acf_get_store( 'fields' )->reset();

		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );

		$mock_request = new class() {
			/**
			 * The REST object type.
			 *
			 * @var string
			 */
			public $object_type = 'post';

			/**
			 * The REST object subtype.
			 *
			 * @var string
			 */
			public $object_sub_type = 'post';

			/**
			 * The REST request method.
			 *
			 * @var string
			 */
			public $http_method = 'GET';

			/**
			 * Get a URL parameter value.
			 *
			 * @param string $param The URL parameter name.
			 * @return null
			 */
			public function get_url_param( $param ) {
				return null;
			}
		};
		$request_prop->setValue( $this->rest_api, $mock_request );

		$shim_user_query = static function ( $results, $query ) {
			$user_ids           = array_map( 'intval', (array) ( $query->query_vars['include'] ?? array() ) );
			$query->total_users = count( $user_ids );
			return $user_ids;
		};
		add_filter( 'users_pre_query', $shim_user_query, 10, 2 );

		$remove_user_avatar = static function ( $formatted_value ) {
			if ( is_array( $formatted_value ) && isset( $formatted_value['ID'] ) ) {
				unset( $formatted_value['user_avatar'] );
				return $formatted_value;
			}

			if ( is_array( $formatted_value ) ) {
				foreach ( $formatted_value as &$user ) {
					if ( is_array( $user ) ) {
						unset( $user['user_avatar'] );
					}
				}
			}

			return $formatted_value;
		};
		add_filter( 'acf/format_value/type=user', $remove_user_avatar, 20 );

		$rest_filter_calls = 0;
		$count_rest_filter = static function ( $formatted_value, $post_id, $field ) use ( &$rest_filter_calls ) {
			if ( ! in_array( $field['name'], array( 'test_rest_user_array', 'test_rest_user_object' ), true ) ) {
				return $formatted_value;
			}

			++$rest_filter_calls;
			return "rest-filtered-{$formatted_value}";
		};
		add_filter( 'acf/rest/format_value_for_rest', $count_rest_filter, 10, 3 );

		$request = new WP_REST_Request( 'GET', '/wp/v2/posts/' . $this->test_post_id );

		$result               = $this->rest_api->load_fields( array( 'id' => $this->test_post_id ), 'acf', $request, 'post' );
		$default_filter_calls = $rest_filter_calls;

		$standard_request = new WP_REST_Request( 'GET', '/wp/v2/posts/' . $this->test_post_id );
		$standard_request->set_param( 'acf_format', 'standard' );

		$standard_result = $this->rest_api->load_fields( array( 'id' => $this->test_post_id ), 'acf', $standard_request, 'post' );
		remove_filter( 'acf/rest/format_value_for_rest', $count_rest_filter, 10 );
		remove_filter( 'acf/format_value/type=user', $remove_user_avatar, 20 );
		remove_filter( 'users_pre_query', $shim_user_query, 10 );

		$this->assertSame( 2, $default_filter_calls );
		$this->assertSame( 4, $rest_filter_calls );
		$this->assertSame( "rest-filtered-{$user_id}", $result['test_rest_user_array'] );
		$this->assertSame( "rest-filtered-{$user_id}", $result['test_rest_user_object'] );
		$this->assertSame( $user_id, $result['test_rest_user_array_source']['formatted_value'] );
		$this->assertSame( $user_id, $result['test_rest_user_object_source']['formatted_value'] );
		$this->assertSame(
			array( $user_id, $second_user_id ),
			$result['test_rest_user_group']['nested_user_array']
		);
		$this->assertSame(
			array( $user_id, $second_user_id ),
			$result['test_rest_user_group']['nested_user_object']
		);
		$this->assertSame(
			array( $user_id, $second_user_id ),
			$result['test_rest_user_group_source']['formatted_value']['nested_user_array']
		);
		$this->assertSame(
			array( $user_id, $second_user_id ),
			$result['test_rest_user_group_source']['formatted_value']['nested_user_object']
		);
		$this->assertRestUserResponseDoesNotExposePrivateData( $result, $user_email, $activation_key );
		$this->assertRestUserResponseDoesNotExposePrivateData( $result, $second_user_email, $second_activation_key );

		$this->assertSame( "rest-filtered-{$user_id}", $standard_result['test_rest_user_array'] );
		$this->assertSame( "rest-filtered-{$user_id}", $standard_result['test_rest_user_object'] );
		$this->assertSame( $user_id, $standard_result['test_rest_user_array_source']['formatted_value'] );
		$this->assertSame( $user_id, $standard_result['test_rest_user_object_source']['formatted_value'] );
		$this->assertSame(
			array( $user_id, $second_user_id ),
			$standard_result['test_rest_user_group']['nested_user_array']
		);
		$this->assertSame(
			array( $user_id, $second_user_id ),
			$standard_result['test_rest_user_group']['nested_user_object']
		);
		$this->assertSame(
			array( $user_id, $second_user_id ),
			$standard_result['test_rest_user_group_source']['formatted_value']['nested_user_array']
		);
		$this->assertSame(
			array( $user_id, $second_user_id ),
			$standard_result['test_rest_user_group_source']['formatted_value']['nested_user_object']
		);
		$this->assertRestUserResponseDoesNotExposePrivateData( $standard_result, $user_email, $activation_key );
		$this->assertRestUserResponseDoesNotExposePrivateData(
			$standard_result,
			$second_user_email,
			$second_activation_key
		);

		wp_delete_user( $user_id );
		wp_delete_user( $second_user_id );
		acf_remove_local_field_group( 'group_test_rest_user_source_values' );
		acf_remove_local_field( 'field_test_rest_user_array' );
		acf_remove_local_field( 'field_test_rest_user_object' );
		acf_remove_local_field( 'field_test_rest_user_group' );
		acf_remove_local_field( 'field_test_rest_nested_user_array' );
		acf_remove_local_field( 'field_test_rest_nested_user_object' );
	}

	/**
	 * Assert REST User field output does not expose private user data.
	 *
	 * @param array  $response       The REST field response.
	 * @param string $user_email     The private user email marker.
	 * @param string $activation_key The private user activation key marker.
	 */
	protected function assertRestUserResponseDoesNotExposePrivateData( $response, $user_email, $activation_key ) {
		$json = wp_json_encode( $response );

		$this->assertStringNotContainsString( $user_email, $json );
		$this->assertStringNotContainsString( 'user_pass', $json );
		$this->assertStringNotContainsString( $activation_key, $json );
		$this->assertStringNotContainsString( 'user_activation_key', $json );
	}

	/**
	 * Saves Flexible Content rows and loads them back through REST in the light and standard formats.
	 *
	 * @param array   $layout           The layout the rows are saved with.
	 * @param array   $rows             The rows to save.
	 * @param boolean $duplicate_layout Whether an earlier layout takes the same name once the rows are saved.
	 * @param boolean $in_repeater      Whether the Flexible Content field sits inside a Repeater.
	 * @return array The rows of the REST value and of its source, in that order, for each format.
	 */
	private function load_flexible_content_rows_for_rest( $layout, $rows, $duplicate_layout, $in_repeater ) {
		$text_layout = array(
			'key'        => 'layout_test_rest_flexible_text',
			'name'       => $layout['name'],
			'sub_fields' => array(
				array(
					'key'  => 'field_test_rest_flexible_other',
					'name' => 'other',
					'type' => 'text',
				),
			),
		);
		$field_keys  = array_merge(
			array( 'field_test_rest_flexible', 'field_test_rest_flexible_repeater', 'field_test_rest_flexible_other' ),
			array_column( $layout['sub_fields'], 'key' )
		);

		$register = function ( $layouts ) use ( $in_repeater, $field_keys ) {
			acf_remove_local_field_group( 'group_test_rest_security_flexible' );
			array_map( 'acf_remove_local_field', $field_keys );
			acf_get_store( 'fields' )->reset();

			$field = array(
				'key'     => 'field_test_rest_flexible',
				'name'    => 'test_rest_flexible',
				'type'    => 'flexible_content',
				'layouts' => $layouts,
			);
			if ( $in_repeater ) {
				$field = array(
					'key'        => 'field_test_rest_flexible_repeater',
					'name'       => 'test_rest_flexible_repeater',
					'type'       => 'repeater',
					'sub_fields' => array( $field ),
				);
			}

			acf_add_local_field_group(
				array_merge(
					$this->test_field_group,
					array(
						'key'    => 'group_test_rest_security_flexible',
						'fields' => array( $field ),
					)
				)
			);

			return $field;
		};

		// The rows are saved while their layout name is still unique.
		$field = $register( array( $layout ) );
		update_field(
			$field['key'],
			$in_repeater ? array( array( 'field_test_rest_flexible' => $rows ) ) : $rows,
			$this->test_post_id
		);
		if ( $duplicate_layout ) {
			$register( array( $text_layout, $layout ) );
		}

		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );
		$request_prop->setValue( $this->rest_api, $this->get_mock_post_request() );

		$loaded = array();
		foreach ( array( 'light', 'standard' ) as $format ) {
			$request = new WP_REST_Request( 'GET', '/wp/v2/posts/' . $this->test_post_id );
			$request->set_param( 'acf_format', $format );
			$result = $this->rest_api->load_fields( array( 'id' => $this->test_post_id ), 'acf', $request, 'post' );

			foreach ( array( $result[ $field['name'] ], $result[ $field['name'] . '_source' ]['formatted_value'] ) as $value ) {
				$loaded[ $format ][] = $in_repeater ? $value[0]['test_rest_flexible'] : $value;
			}
		}

		acf_remove_local_field_group( 'group_test_rest_security_flexible' );
		array_map( 'acf_remove_local_field', $field_keys );

		return $loaded;
	}

	/**
	 * User subfields in Flexible Content rows are reduced to IDs in the REST value and its source.
	 *
	 * @dataProvider flexible_content_layout_provider
	 *
	 * @param string  $text_name        Name of the Text subfield next to the User subfields.
	 * @param boolean $duplicate_layout Whether an earlier layout takes the same name once the row is saved.
	 * @param boolean $in_repeater      Whether the Flexible Content field sits inside a Repeater.
	 */
	public function test_load_fields_reduces_user_in_flexible_content( $text_name, $duplicate_layout, $in_repeater ) {
		$user_id = wp_insert_user(
			array(
				'user_login' => uniqid( 'rest_flexible_user_', false ),
				'user_pass'  => 'password',
			)
		);

		$user_layout = array(
			'key'        => 'layout_test_rest_flexible_user',
			'name'       => 'user_layout',
			'sub_fields' => array(
				array(
					'key'  => 'field_test_rest_flexible_text',
					'name' => $text_name,
					'type' => 'text',
				),
				array(
					'key'           => 'field_test_rest_flexible_user_object',
					'name'          => 'user_object',
					'type'          => 'user',
					'return_format' => 'object',
				),
				array(
					'key'           => 'field_test_rest_flexible_user_array',
					'name'          => 'user_array',
					'type'          => 'user',
					'return_format' => 'array',
				),
			),
		);
		$rows        = array(
			array(
				'acf_fc_layout'                        => 'user_layout',
				'field_test_rest_flexible_text'        => 'not_a_layout',
				'field_test_rest_flexible_user_object' => $user_id,
				'field_test_rest_flexible_user_array'  => $user_id,
			),
		);

		// The test environment has no users table to query.
		$shim_user_query = static function ( $results, $query ) {
			$query->total_users = 1;
			return $query->query_vars['include'];
		};
		add_filter( 'users_pre_query', $shim_user_query, 10, 2 );

		$loaded = $this->load_flexible_content_rows_for_rest( $user_layout, $rows, $duplicate_layout, $in_repeater );

		remove_filter( 'users_pre_query', $shim_user_query, 10 );
		wp_delete_user( $user_id );

		foreach ( $loaded as $format => $values ) {
			foreach ( $values as $rows ) {
				$this->assertSame( 'not_a_layout', $rows[0][ $text_name ], "Failed in {$format} format." );
				$this->assertSame( $user_id, $rows[0]['user_object'], "Failed in {$format} format." );
				$this->assertSame( $user_id, $rows[0]['user_array'], "Failed in {$format} format." );
			}
		}
	}

	/**
	 * Relationship subfields in Flexible Content rows are reduced to IDs when the visitor can't read the post they point to.
	 *
	 * @dataProvider flexible_content_layout_provider
	 *
	 * @param string  $text_name        Name of the Text subfield next to the Relationship subfield.
	 * @param boolean $duplicate_layout Whether an earlier layout takes the same name once the rows are saved.
	 * @param boolean $in_repeater      Whether the Flexible Content field sits inside a Repeater.
	 */
	public function test_load_fields_reduces_unreadable_references_in_flexible_content( $text_name, $duplicate_layout, $in_repeater ) {
		wp_set_current_user( 0 );

		$unreadable = array(
			'draft'     => array( 'post_status' => 'draft' ),
			'private'   => array( 'post_status' => 'private' ),
			'scheduled' => array(
				'post_status' => 'future',
				'post_date'   => '2099-01-01 00:00:00',
			),
			'protected' => array(
				'post_status'   => 'publish',
				'post_password' => 'secret',
			),
		);
		$post_ids   = array();
		foreach ( array_merge( $unreadable, array( 'published' => array( 'post_status' => 'publish' ) ) ) as $name => $postarr ) {
			$post_ids[ $name ] = wp_insert_post( array_merge( array( 'post_title' => "Reference {$name}" ), $postarr ) );
		}
		$published = get_post( $post_ids['published'] );

		$reference_layout = array(
			'key'        => 'layout_test_rest_flexible_reference',
			'name'       => 'reference_layout',
			'sub_fields' => array(
				array(
					'key'  => 'field_test_rest_flexible_text',
					'name' => $text_name,
					'type' => 'text',
				),
				array(
					'key'           => 'field_test_rest_flexible_related',
					'name'          => 'related',
					'type'          => 'relationship',
					'return_format' => 'object',
				),
			),
		);
		$rows             = array();
		foreach ( $post_ids as $post_id ) {
			$rows[] = array(
				'acf_fc_layout'                    => 'reference_layout',
				'field_test_rest_flexible_text'    => 'not_a_layout',
				'field_test_rest_flexible_related' => array( $post_id ),
			);
		}

		// The test environment has no posts table to query.
		$shim_post_query = static function ( $posts, $query ) {
			return $query->get( 'post__in' ) ? array_map( 'get_post', $query->get( 'post__in' ) ) : $posts;
		};
		add_filter( 'posts_pre_query', $shim_post_query, 10, 2 );

		$loaded = $this->load_flexible_content_rows_for_rest( $reference_layout, $rows, $duplicate_layout, $in_repeater );

		remove_filter( 'posts_pre_query', $shim_post_query, 10 );
		array_map( 'wp_delete_post', $post_ids, array_fill( 0, count( $post_ids ), true ) );

		foreach ( $loaded as $format => $values ) {
			foreach ( $values as $rows ) {
				foreach ( array_keys( $unreadable ) as $index => $name ) {
					$this->assertSame( array( $post_ids[ $name ] ), $rows[ $index ]['related'], "Failed for the {$name} post in {$format} format." );
				}
			}
		}

		// A post the visitor can read stays expanded wherever the standard format applies.
		$this->assertSame( array( $post_ids['published'] ), $loaded['light'][0][4]['related'] );
		foreach ( array( $loaded['light'][1], $loaded['standard'][0], $loaded['standard'][1] ) as $rows ) {
			$this->assertEquals( array( $published ), $rows[4]['related'] );
		}
	}

	/**
	 * Data provider for the ways a Flexible Content row can end up matched to the wrong layout.
	 *
	 * @return array
	 */
	public function flexible_content_layout_provider() {
		return array(
			'regular layout'                          => array( 'note', false, false ),
			'subfield named like the layout key'      => array( 'acf_fc_layout', false, false ),
			'earlier layout with the same name'       => array( 'note', true, false ),
			'subfield named like the key in repeater' => array( 'acf_fc_layout', false, true ),
		);
	}

	/**
	 * Image and File fields that return an array or URL only expose attachments the visitor can read, at the top
	 * level and inside Group, Repeater and Flexible Content fields. Gallery fields return IDs in the default format.
	 */
	public function test_load_fields_reduces_unreadable_attachments() {
		$sub_fields = static function ( $prefix ) {
			$fields = array();
			foreach ( array( 'image_array', 'image_url', 'file_array', 'file_url' ) as $name ) {
				list( $type, $return_format ) = explode( '_', $name );
				$fields[]                     = array(
					'key'           => "field_test_rest_media_{$prefix}_{$name}",
					'name'          => $name,
					'type'          => $type,
					'return_format' => $return_format,
				);
			}
			return $fields;
		};
		$fields     = array(
			array(
				'key'        => 'field_test_rest_media_group',
				'name'       => 'media_group',
				'type'       => 'group',
				'sub_fields' => $sub_fields( 'group' ),
			),
			array(
				'key'        => 'field_test_rest_media_repeater',
				'name'       => 'media_repeater',
				'type'       => 'repeater',
				'sub_fields' => $sub_fields( 'repeater' ),
			),
			array(
				'key'     => 'field_test_rest_media_flexible',
				'name'    => 'media_flexible',
				'type'    => 'flexible_content',
				'layouts' => array(
					array(
						'key'        => 'layout_test_rest_media',
						'name'       => 'media',
						'sub_fields' => $sub_fields( 'flexible' ),
					),
				),
			),
			array(
				'key'           => 'field_test_rest_media_gallery',
				'name'          => 'gallery',
				'type'          => 'gallery',
				'return_format' => 'array',
			),
		);
		$fields     = array_merge( $sub_fields( 'top' ), $fields );
		acf_add_local_field_group(
			array_merge(
				$this->test_field_group,
				array(
					'key'    => 'group_test_rest_security_media',
					'fields' => $fields,
				)
			)
		);

		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );
		$request_prop->setValue( $this->rest_api, $this->get_mock_post_request() );

		wp_set_current_user( 0 );

		foreach ( array( 'private', 'draft', 'publish' ) as $status ) {
			$parent_id     = wp_insert_post(
				array(
					'post_title'  => "Media parent {$status}",
					'post_status' => $status,
				)
			);
			$attachment_id = wp_insert_attachment(
				array(
					'post_title'     => "SECRET_TITLE_{$status}",
					'post_content'   => "SECRET_DESCRIPTION_{$status}",
					'post_mime_type' => 'image/jpeg',
					'post_status'    => 'inherit',
				),
				"/tmp/secret-file-{$status}.jpg",
				$parent_id
			);

			$row = static function ( $prefix ) use ( $sub_fields, $attachment_id ) {
				return array_fill_keys( array_column( $sub_fields( $prefix ), 'key' ), $attachment_id );
			};
			foreach ( $row( 'top' ) as $key => $value ) {
				update_field( $key, $value, $this->test_post_id );
			}
			update_field( 'field_test_rest_media_group', $row( 'group' ), $this->test_post_id );
			update_field( 'field_test_rest_media_repeater', array( $row( 'repeater' ) ), $this->test_post_id );
			update_field( 'field_test_rest_media_flexible', array( array( 'acf_fc_layout' => 'media' ) + $row( 'flexible' ) ), $this->test_post_id );
			update_field( 'field_test_rest_media_gallery', array( $attachment_id ), $this->test_post_id );

			foreach ( array( 'default', 'standard' ) as $format ) {
				acf_get_store( 'values' )->reset();
				$request = new WP_REST_Request( 'GET', '/wp/v2/posts/' . $this->test_post_id );
				if ( 'standard' === $format ) {
					$request->set_param( 'acf_format', $format );
				}
				$result = $this->rest_api->load_fields( array( 'id' => $this->test_post_id ), 'acf', $request, 'post' );
				$label  = "Failed for the {$status} attachment in the {$format} format";

				$leaves = array(
					'top level'        => $result,
					'group'            => $result['media_group'],
					'repeater'         => $result['media_repeater'][0],
					'flexible content' => $result['media_flexible'][0],
				);
				foreach ( $leaves as $where => $leaf ) {
					foreach ( array( 'image', 'file' ) as $type ) {
						if ( 'publish' === $status ) {
							$this->assertSame( $attachment_id, $leaf[ "{$type}_array" ]['ID'], "{$label} ({$where})." );
							$this->assertStringContainsString( 'secret-file-publish.jpg', $leaf[ "{$type}_url" ], "{$label} ({$where})." );
						} else {
							$this->assertSame( $attachment_id, $leaf[ "{$type}_array" ], "{$label} ({$where})." );
							$this->assertSame( $attachment_id, $leaf[ "{$type}_url" ], "{$label} ({$where})." );
						}
					}
				}

				if ( 'default' === $format ) {
					$this->assertSame( array( $attachment_id ), $result['gallery'], "{$label}." );
				}

				// Covers every value, including the `_source` ones.
				if ( 'publish' !== $status ) {
					$json = wp_json_encode( $result );
					foreach ( array( "SECRET_TITLE_{$status}", "SECRET_DESCRIPTION_{$status}", "secret-file-{$status}" ) as $secret ) {
						$this->assertStringNotContainsString( $secret, $json, "{$label}." );
					}
				}
			}

			wp_delete_attachment( $attachment_id, true );
			wp_delete_post( $parent_id, true );
		}

		acf_remove_local_field_group( 'group_test_rest_security_media' );
		foreach ( array( 'top', 'group', 'repeater', 'flexible' ) as $prefix ) {
			array_map( 'acf_remove_local_field', array_column( $sub_fields( $prefix ), 'key' ) );
		}
		array_map( 'acf_remove_local_field', array_column( $fields, 'key' ) );
	}

	// =========================================================================
	// Update Fields Tests
	// =========================================================================

	/**
	 * Test update_fields returns true with empty data.
	 */
	public function test_update_fields_returns_true_with_empty_data() {
		$post   = get_post( $this->test_post_id );
		$result = $this->rest_api->update_fields( array(), $post, 'acf', new WP_REST_Request(), 'post' );

		$this->assertTrue( $result, 'Empty data should return true without errors' );
	}

	/**
	 * Test update_fields validates values against the field they are saved to, including mapped keys and seamless clones.
	 */
	public function test_update_fields_validates_the_resolved_field() {
		acf_add_local_field_group(
			array(
				'key'    => 'group_test_rest_security_clone_source',
				'title'  => 'REST clone source',
				'fields' => array(
					array(
						'key'  => 'field_test_rest_security_shared_text',
						'name' => 'shared_text',
						'type' => 'text',
					),
				),
				'active' => true,
			)
		);
		acf_add_local_field_group(
			array(
				'key'          => 'group_test_rest_security_clone',
				'title'        => 'REST clone',
				'fields'       => array(
					array(
						'key'         => 'field_test_rest_security_badge',
						'name'        => 'badge',
						'type'        => 'clone',
						'clone'       => array( 'field_test_rest_security_shared_text' ),
						'display'     => 'seamless',
						'prefix_name' => 1,
					),
				),
				'location'     => $this->test_field_group['location'],
				'show_in_rest' => true,
				'active'       => true,
			)
		);

		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );
		$request_prop->setValue( $this->rest_api, $this->get_mock_post_request() );

		$writes        = array();
		$record_writes = static function ( $check, $value ) use ( &$writes ) {
			$writes[] = $value;
			return true;
		};
		$reject        = static function ( $valid, $value ) {
			return 'rejected' === $value ? new WP_Error( 'rest_invalid_param', 'Rejected.' ) : $valid;
		};
		add_filter( 'acf/pre_update_value', $record_writes, 10, 2 );
		add_filter( 'acf/validate_rest_value/type=text', $reject, 10, 2 );

		$post    = get_post( $this->test_post_id );
		$by_name = $this->rest_api->update_fields( array( 'badge_shared_text' => 'rejected' ), $post, 'acf', new WP_REST_Request(), 'post' );
		$mapped  = $this->rest_api->update_fields(
			array(
				'_acf_field_key_map' => array( 'alias' => 'field_test_rest_security_badge_field_test_rest_security_shared_text' ),
				'alias'              => 'rejected',
			),
			$post,
			'acf',
			new WP_REST_Request(),
			'post'
		);
		$valid   = $this->rest_api->update_fields( array( 'badge_shared_text' => 'accepted' ), $post, 'acf', new WP_REST_Request(), 'post' );

		remove_filter( 'acf/validate_rest_value/type=text', $reject, 10 );
		remove_filter( 'acf/pre_update_value', $record_writes, 10 );

		$this->assertInstanceOf( WP_Error::class, $by_name );
		$this->assertInstanceOf( WP_Error::class, $mapped );
		$this->assertSame( 400, $mapped->get_error_data()['status'] );
		$this->assertTrue( $valid );
		$this->assertSame( array( 'accepted' ), $writes );
	}

	/**
	 * Test update_fields checks values sent under a mapped field key against the field's schema.
	 */
	public function test_update_fields_checks_mapped_values_against_the_field_schema() {
		foreach ( array( 'select', 'radio', 'number' ) as $type ) {
			if ( ! class_exists( 'acf_field_' . $type ) ) {
				acf_include( 'includes/fields/class-acf-field-' . $type . '.php' );
			} elseif ( ! acf_get_field_type( $type ) ) {
				acf_register_field_type( 'acf_field_' . $type );
			}
		}

		acf_add_local_field_group(
			array_merge(
				$this->test_field_group,
				array(
					'key'    => 'group_test_rest_security_mapped_schema',
					'fields' => array(
						array(
							'key'     => 'field_test_rest_mapped_radio',
							'name'    => 'mapped_radio',
							'type'    => 'radio',
							'choices' => array(
								'red'  => 'Red',
								'blue' => 'Blue',
							),
						),
						array(
							'key'  => 'field_test_rest_mapped_number',
							'name' => 'mapped_number',
							'type' => 'number',
							'min'  => 1,
							'max'  => 10,
						),
					),
				)
			)
		);

		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );
		$request_prop->setValue( $this->rest_api, $this->get_mock_post_request() );

		$writes        = array();
		$record_writes = static function ( $check, $value ) use ( &$writes ) {
			$writes[] = $value;
			return true;
		};
		add_filter( 'acf/pre_update_value', $record_writes, 10, 2 );

		$post   = get_post( $this->test_post_id );
		$update = function ( $field_key, $value ) use ( $post ) {
			return $this->rest_api->update_fields(
				array(
					'_acf_field_key_map' => array( 'alias' => $field_key ),
					'alias'              => $value,
				),
				$post,
				'acf',
				new WP_REST_Request(),
				'post'
			);
		};

		$bad_choice = $update( 'field_test_rest_mapped_radio', 'green' );
		$too_big    = $update( 'field_test_rest_mapped_number', 50 );
		$valid      = $update( 'field_test_rest_mapped_number', 5 );

		remove_filter( 'acf/pre_update_value', $record_writes, 10 );

		$this->assertInstanceOf( WP_Error::class, $bad_choice );
		$this->assertSame( 400, $bad_choice->get_error_data()['status'] );
		$this->assertInstanceOf( WP_Error::class, $too_big );
		$this->assertTrue( $valid );
		$this->assertEquals( array( 5 ), $writes );
	}

	/**
	 * Test update_fields returns true with null data.
	 */
	public function test_update_fields_returns_true_with_null_data() {
		$post   = get_post( $this->test_post_id );
		$result = $this->rest_api->update_fields( null, $post, 'acf', new WP_REST_Request(), 'post' );

		$this->assertTrue( $result, 'Null data should return true' );
	}

	/**
	 * Creates a REST bidirectional fixture.
	 *
	 * @param string  $suffix       Unique field suffix.
	 * @param boolean $authorized   Whether the contributor owns the target.
	 * @param string  $location     Field group post type location.
	 * @param boolean $show_in_rest Whether the group is exposed through `acf`.
	 * @param string  $post_status  Optional field group post status location.
	 * @return array
	 */
	private function create_bidirectional_rest_fixture( $suffix, $authorized = false, $location = 'post', $show_in_rest = true, $post_status = '' ) {
		$administrator  = wp_insert_user(
			array(
				'user_login' => "rest_security_admin_{$suffix}",
				'user_pass'  => 'password',
				'user_email' => "admin_{$suffix}@example.com",
				'role'       => 'administrator',
			)
		);
		$contributor    = wp_insert_user(
			array(
				'user_login' => "rest_security_contributor_{$suffix}",
				'user_pass'  => 'password',
				'user_email' => "contributor_{$suffix}@example.com",
				'role'       => 'contributor',
			)
		);
		$source_field   = array(
			'key'                  => "field_test_rest_security_source_{$suffix}",
			'name'                 => "test_rest_security_source_{$suffix}",
			'label'                => 'Security source',
			'type'                 => 'relationship',
			'post_type'            => array(),
			'taxonomy'             => array(),
			'bidirectional'        => true,
			'bidirectional_target' => array( "field_test_rest_security_target_{$suffix}" ),
		);
		$target_field   = array(
			'key'       => "field_test_rest_security_target_{$suffix}",
			'name'      => "test_rest_security_target_{$suffix}",
			'label'     => 'Security target',
			'type'      => 'relationship',
			'post_type' => array(),
			'taxonomy'  => array(),
		);
		$location_rules = array(
			array(
				'param'    => 'post_type',
				'operator' => '==',
				'value'    => $location,
			),
		);
		if ( $post_status ) {
			$location_rules[] = array(
				'param'    => 'post_status',
				'operator' => '==',
				'value'    => $post_status,
			);
		}

		acf_add_local_field_group(
			array(
				'key'          => "group_test_rest_security_{$suffix}",
				'title'        => 'REST security fixture',
				'fields'       => array( $source_field, $target_field ),
				'location'     => array( $location_rules ),
				'show_in_rest' => $show_in_rest,
				'active'       => true,
			)
		);

		$source = wp_insert_post(
			array(
				'post_title'  => 'Security source before',
				'post_status' => 'draft',
				'post_author' => $contributor,
			)
		);
		$target = wp_insert_post(
			array(
				'post_title'  => 'Security target',
				'post_status' => $authorized ? 'draft' : 'private',
				'post_author' => $authorized ? $contributor : $administrator,
			)
		);

		wp_set_current_user( $contributor );
		return compact( 'contributor', 'source', 'target', 'source_field', 'target_field' );
	}

	/**
	 * Creates a nested REST bidirectional fixture.
	 *
	 * @param string  $suffix         Unique field suffix.
	 * @param string  $container_type Container field type.
	 * @param boolean $authorized     Whether the contributor owns the target.
	 * @param boolean $pagination     Whether repeater pagination is enabled.
	 * @return array
	 */
	private function create_nested_bidirectional_rest_fixture( $suffix, $container_type, $authorized = false, $pagination = false ) {
		$administrator = wp_insert_user(
			array(
				'user_login' => "rest_nested_admin_{$suffix}",
				'user_pass'  => 'password',
				'user_email' => "nested_admin_{$suffix}@example.com",
				'role'       => 'administrator',
			)
		);
		$contributor   = wp_insert_user(
			array(
				'user_login' => "rest_nested_contributor_{$suffix}",
				'user_pass'  => 'password',
				'user_email' => "nested_contributor_{$suffix}@example.com",
				'role'       => 'contributor',
			)
		);
		$source_field  = array(
			'key'                  => "field_test_rest_security_nested_source_{$suffix}",
			'name'                 => "test_rest_security_nested_source_{$suffix}",
			'label'                => 'Nested security source',
			'type'                 => 'relationship',
			'post_type'            => array(),
			'taxonomy'             => array(),
			'bidirectional'        => true,
			'bidirectional_target' => array( "field_test_rest_security_nested_target_{$suffix}" ),
		);
		$target_field  = array(
			'key'       => "field_test_rest_security_nested_target_{$suffix}",
			'name'      => "test_rest_security_nested_target_{$suffix}",
			'label'     => 'Nested security target',
			'type'      => 'relationship',
			'post_type' => array(),
			'taxonomy'  => array(),
		);
		$root_field    = array(
			'key'   => "field_test_rest_security_nested_root_{$suffix}",
			'name'  => "test_rest_security_nested_root_{$suffix}",
			'label' => 'Nested security root',
			'type'  => $container_type,
		);

		if ( 'flexible_content' === $container_type ) {
			$root_field['layouts'] = array(
				array(
					'key'        => "layout_test_rest_security_{$suffix}",
					'name'       => 'security_layout',
					'label'      => 'Security layout',
					'display'    => 'block',
					'sub_fields' => array( $source_field ),
				),
			);
		} elseif ( 'clone' === $container_type ) {
			$root_field += array(
				'clone'        => array( $source_field['key'] ),
				'display'      => 'group',
				'prefix_label' => 0,
				'prefix_name'  => 0,
			);
			acf_add_local_field_group(
				array(
					'key'          => "group_test_rest_security_nested_clone_source_{$suffix}",
					'title'        => 'Nested clone source',
					'fields'       => array( $source_field ),
					'location'     => array(
						array(
							array(
								'param'    => 'post_type',
								'operator' => '==',
								'value'    => 'page',
							),
						),
					),
					'show_in_rest' => false,
					'active'       => true,
				)
			);
		} else {
			$root_field['sub_fields'] = array( $source_field );
			if ( 'repeater' === $container_type ) {
				$root_field['pagination'] = $pagination;
			}
		}

		acf_add_local_field_group(
			array(
				'key'          => "group_test_rest_security_nested_{$suffix}",
				'title'        => 'Nested REST security fixture',
				'fields'       => array( $root_field, $target_field ),
				'location'     => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'post',
						),
					),
				),
				'show_in_rest' => true,
				'active'       => true,
			)
		);

		$source = wp_insert_post(
			array(
				'post_title'  => 'Nested security source before',
				'post_status' => 'draft',
				'post_author' => $contributor,
			)
		);
		$target = wp_insert_post(
			array(
				'post_title'  => 'Nested security target',
				'post_status' => $authorized ? 'draft' : 'private',
				'post_author' => $authorized ? $contributor : $administrator,
			)
		);

		wp_set_current_user( $contributor );
		return compact( 'administrator', 'contributor', 'source', 'target', 'source_field', 'target_field', 'root_field', 'container_type' );
	}

	/**
	 * Builds a nested value for a REST transport.
	 *
	 * @param array   $fixture  Nested fixture.
	 * @param boolean $datastore Whether field keys are required.
	 * @return array
	 */
	private function prepare_nested_rest_value( $fixture, $datastore ) {
		$selector = $datastore ? $fixture['source_field']['key'] : $fixture['source_field']['name'];
		$row      = array( $selector => array( $fixture['target'] ) );
		if ( 'repeater' === $fixture['container_type'] ) {
			return array( $row );
		}
		if ( 'flexible_content' === $fixture['container_type'] ) {
			$row['acf_fc_layout'] = 'security_layout';
			return array( $row );
		}
		return $row;
	}

	/**
	 * Field validators run after the permission check, from rest_dispatch_request, not in the argument's
	 * validate_callback, which WordPress runs first. So a visitor can't read a Select's choices from the error.
	 */
	public function test_rest_field_validators_run_after_permission_check() {
		if ( ! acf_get_field_type( 'select' ) ) {
			acf_include( 'includes/fields/class-acf-field-select.php' );
			acf_register_field_type( 'acf_field_select' );
		}
		acf_add_local_field(
			array(
				'key'     => 'field_rest_validate_order',
				'name'    => 'rest_validate_order',
				'label'   => 'Client',
				'type'    => 'select',
				'choices' => array( 'secret_choice' => 'Secret choice' ),
			)
		);
		$request = new WP_REST_Request( 'POST', '/wp/v2/posts' );
		$arg     = array(
			'type'              => 'object',
			'validate_callback' => array( $this->rest_api, 'validate_rest_arg' ),
		);
		$request->set_attributes( array( 'args' => array( 'acf' => $arg ) ) );
		$request->set_param( 'acf', array( 'rest_validate_order' => 'guess' ) );

		$this->assertTrue( $this->rest_api->validate_rest_arg( $request['acf'], $request, 'acf' ) );

		$result = $this->rest_api->validate_rest_fields( null, $request );
		acf_remove_local_field( 'field_rest_validate_order' );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 400, $result->get_error_data()['status'] );
		$this->assertStringContainsString( 'secret_choice', $result->get_error_data()['params']['acf'] );
	}

	/**
	 * Dispatches a post update through the REST server.
	 *
	 * @param integer $post_id Post ID.
	 * @param array   $body    Request body.
	 * @return WP_REST_Response
	 */
	private function dispatch_post_update( $post_id, $body ) {
		unset( $GLOBALS['wp_rest_additional_fields']['post']['acf'] );
		$route   = $post_id ? "/wp/v2/posts/{$post_id}" : '/wp/v2/posts';
		$request = new WP_REST_Request( 'POST', $route );
		$request->set_body_params( $body );
		return rest_get_server()->dispatch( $request );
	}

	/**
	 * Enables datastore REST handling for the current test.
	 *
	 * @return \SCF\Datastore\REST_Save
	 */
	private function enable_datastore_rest() {
		add_filter( 'acf/settings/enable_datastore', '__return_true' );
		( new \SCF\Datastore\Revisions() )->register_meta();
		$rest_save = new \SCF\Datastore\REST_Save();
		$rest_save->maybe_register_rest_save_hooks();
		return $rest_save;
	}

	/**
	 * Datastore creates keep fields conditioned on the requested page template.
	 */
	public function test_datastore_create_keeps_template_conditioned_field() {
		// Core registers these locations on init; load them for the test harness.
		foreach ( array( 'post-template', 'page-template' ) as $location ) {
			if ( ! class_exists( 'ACF_Location_' . str_replace( '-', '_', ucwords( $location, '-' ) ) ) ) {
				acf_include( "includes/locations/class-acf-location-{$location}.php" );
			}
		}
		add_filter(
			'theme_page_templates',
			static function ( $templates ) {
				$templates['custom-template.php'] = 'Custom Template';
				return $templates;
			}
		);
		// The template list is cached; reset it so the filter above is honoured.
		acf_set_data( 'post_templates', null );
		acf_add_local_field_group(
			array(
				'key'          => 'group_template_conditioned',
				'title'        => 'Template conditioned',
				'fields'       => array(
					array(
						'key'   => 'field_template_text',
						'name'  => 'template_text',
						'label' => 'Template text',
						'type'  => 'text',
					),
				),
				'location'     => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'page',
						),
						array(
							'param'    => 'page_template',
							'operator' => '==',
							'value'    => 'custom-template.php',
						),
					),
				),
				'show_in_rest' => false,
				'active'       => true,
			)
		);
		$rest_save = $this->enable_datastore_rest();

		$request = new WP_REST_Request( 'POST', '/wp/v2/pages' );
		$request->set_body_params(
			array(
				'title'    => 'Templated page',
				'template' => 'custom-template.php',
				'meta'     => array( '_acf' => wp_json_encode( array( 'field_template_text' => 'kept' ) ) ),
			)
		);
		apply_filters(
			'rest_dispatch_request',
			null,
			$request,
			$request->get_route(),
			array( 'callback' => array( new WP_REST_Posts_Controller( 'page' ), 'create_item' ) )
		);

		$meta = $request->get_param( 'meta' );
		$this->assertArrayHasKey( '_acf', $meta, 'Template-conditioned field must survive the create preflight' );
		$this->assertSame( array( 'field_template_text' => 'kept' ), json_decode( $meta['_acf'], true ) );
	}

	/**
	 * Backslashes are kept when saving through either REST transport.
	 *
	 * @dataProvider backslash_transport_provider
	 *
	 * @param string $transport The REST transport, 'acf' or 'datastore'.
	 * @param string $role      The role of the user saving the post.
	 */
	public function test_rest_save_keeps_backslashes( $transport, $role ) {
		$suffix = "backslashes_{$transport}_{$role}";
		acf_add_local_field_group(
			array(
				'key'          => "group_test_rest_security_{$suffix}",
				'title'        => 'Backslashes',
				'fields'       => array(
					array(
						'key'   => "field_{$suffix}_text",
						'name'  => "{$suffix}_text",
						'label' => 'Text',
						'type'  => 'text',
					),
					array(
						'key'        => "field_{$suffix}_rows",
						'name'       => "{$suffix}_rows",
						'label'      => 'Rows',
						'type'       => 'repeater',
						'sub_fields' => array(
							array(
								'key'   => "field_{$suffix}_path",
								'name'  => 'path',
								'label' => 'Path',
								'type'  => 'text',
							),
						),
					),
				),
				'location'     => $this->test_field_group['location'],
				'show_in_rest' => true,
				'active'       => true,
			)
		);
		$user = wp_insert_user(
			array(
				'user_login' => $suffix,
				'user_pass'  => 'password',
				'user_email' => "{$suffix}@example.com",
				'role'       => $role,
			)
		);
		wp_set_current_user( $user );
		$post  = wp_insert_post(
			array(
				'post_title'  => 'Backslashes',
				'post_status' => 'draft',
				'post_author' => $user,
			)
		);
		$value = 'C:\new\folder "quoted" \d+';

		// WorDBless removes slashes twice when it adds metadata, but only once when it updates it.
		foreach ( array( '_acf', "{$suffix}_text", "{$suffix}_rows", "{$suffix}_rows_0_path" ) as $meta_key ) {
			add_post_meta( $post, $meta_key, 'before' );
		}

		if ( 'datastore' === $transport ) {
			$this->enable_datastore_rest();
			$values = array(
				"field_{$suffix}_text" => $value,
				"field_{$suffix}_rows" => array( array( "field_{$suffix}_path" => $value ) ),
			);
			$body   = array( 'meta' => array( '_acf' => wp_json_encode( $values ) ) );
		} else {
			$body = array(
				'acf' => array(
					"{$suffix}_text" => $value,
					"{$suffix}_rows" => array( array( 'path' => $value ) ),
				),
			);
		}
		$response = $this->dispatch_post_update( $post, $body );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( $value, get_post_meta( $post, "{$suffix}_text", true ) );
		$this->assertSame( $value, get_post_meta( $post, "{$suffix}_rows_0_path", true ) );
	}

	/**
	 * Provides the REST transports, for users with and without the unfiltered_html capability.
	 *
	 * @return array
	 */
	public function backslash_transport_provider() {
		return array(
			'acf property, administrator' => array( 'acf', 'administrator' ),
			'acf property, contributor'   => array( 'acf', 'contributor' ),
			'datastore, administrator'    => array( 'datastore', 'administrator' ),
			'datastore, contributor'      => array( 'datastore', 'contributor' ),
		);
	}

	/**
	 * Bidirectional targets the user can't edit are not linked through either REST transport.
	 */
	public function test_unauthorized_bidirectional_targets_are_not_linked_through_both_transports() {
		$fixture = $this->create_bidirectional_rest_fixture( 'unauthorized' );
		$normal  = $this->dispatch_post_update(
			$fixture['source'],
			array( 'acf' => array( $fixture['source_field']['name'] => array( $fixture['target'] ) ) )
		);

		$this->assertSame( 200, $normal->get_status() );
		$this->assertSame( '', get_post_meta( $fixture['target'], $fixture['target_field']['name'], true ) );

		$datastore_source = wp_insert_post(
			array(
				'post_title'  => 'Datastore unauthorized source',
				'post_status' => 'draft',
				'post_author' => $fixture['contributor'],
			)
		);
		$this->enable_datastore_rest();
		$datastore = $this->dispatch_post_update(
			$datastore_source,
			array( 'meta' => array( '_acf' => wp_json_encode( array( $fixture['source_field']['key'] => array( $fixture['target'] ) ) ) ) )
		);

		$this->assertSame( 200, $datastore->get_status() );
		$this->assertSame( '', get_post_meta( $fixture['target'], $fixture['target_field']['name'], true ) );
	}

	/**
	 * Authorized bidirectional updates succeed through both REST transports.
	 */
	public function test_authorized_bidirectional_updates_succeed_through_both_transports() {
		$fixture = $this->create_bidirectional_rest_fixture( 'authorized', true );
		$normal  = $this->dispatch_post_update(
			$fixture['source'],
			array( 'acf' => array( $fixture['source_field']['name'] => array( $fixture['target'] ) ) )
		);

		$this->assertSame( 200, $normal->get_status() );
		$this->assertSame( array( (string) $fixture['target'] ), get_field( $fixture['source_field']['key'], $fixture['source'], false ) );
		$this->assertSame( array( (string) $fixture['source'] ), get_post_meta( $fixture['target'], $fixture['target_field']['name'], true ) );

		$datastore_source = wp_insert_post(
			array(
				'post_title'  => 'Datastore authorized source',
				'post_status' => 'draft',
				'post_author' => $fixture['contributor'],
			)
		);
		$datastore_target = wp_insert_post(
			array(
				'post_title'  => 'Datastore authorized target',
				'post_status' => 'draft',
				'post_author' => $fixture['contributor'],
			)
		);
		$this->enable_datastore_rest();
		$datastore = $this->dispatch_post_update(
			$datastore_source,
			array( 'meta' => array( '_acf' => wp_json_encode( array( $fixture['source_field']['key'] => array( $datastore_target ) ) ) ) )
		);

		$this->assertSame( 200, $datastore->get_status() );
		$this->assertSame( array( (string) $datastore_target ), get_field( $fixture['source_field']['key'], $datastore_source, false ) );
		$this->assertSame( array( (string) $datastore_source ), get_post_meta( $datastore_target, $fixture['target_field']['name'], true ) );
	}

	/**
	 * Nested bidirectional fields only link targets the user can edit, in every core container.
	 *
	 * @dataProvider nested_container_provider
	 *
	 * @param string $container_type Container field type.
	 */
	public function test_nested_bidirectional_fields_only_link_editable_targets_in_both_rest_transports( $container_type ) {
		foreach ( array( 'acf', 'datastore' ) as $transport ) {
			$datastore = 'datastore' === $transport;
			if ( $datastore ) {
				$this->enable_datastore_rest();
			}

			foreach ( array( false, true ) as $authorized ) {
				$label   = $authorized ? 'allowed' : 'forbidden';
				$fixture = $this->create_nested_bidirectional_rest_fixture( "{$container_type}_{$transport}_{$label}", $container_type, $authorized );
				$value   = $this->prepare_nested_rest_value( $fixture, $datastore );
				$body    = $datastore
					? array( 'meta' => array( '_acf' => wp_json_encode( array( $fixture['root_field']['key'] => $value ) ) ) )
					: array( 'acf' => array( $fixture['root_field']['name'] => $value ) );
				$result  = $this->dispatch_post_update( $fixture['source'], $body );

				$this->assertSame( 200, $result->get_status(), "{$container_type} via {$transport} should be saved" );
				$this->assertSame(
					$authorized ? array( (string) $fixture['source'] ) : '',
					get_post_meta( $fixture['target'], $fixture['target_field']['name'], true ),
					"{$container_type} via {$transport} should only link a {$label} target when the user can edit it"
				);
			}
		}
	}

	/**
	 * Core nested container types.
	 *
	 * @return array
	 */
	public function nested_container_provider() {
		return array(
			'group'            => array( 'group' ),
			'clone group'      => array( 'clone' ),
			'repeater'         => array( 'repeater' ),
			'flexible content' => array( 'flexible_content' ),
		);
	}

	// =========================================================================
	// Object Type Has Field Group Tests
	// =========================================================================

	/**
	 * Test object_type_has_field_group with valid post type location.
	 */
	public function test_object_type_has_field_group_with_valid_location() {
		$method = $this->reflection->getMethod( 'object_type_has_field_group' );
		$method->setAccessible( true );

		// Set up the request property.
		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );

		$mock_request                  = new stdClass();
		$mock_request->object_sub_type = 'post';
		$request_prop->setValue( $this->rest_api, $mock_request );

		$field_group = array(
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'post',
					),
				),
			),
		);

		$result = $method->invoke( $this->rest_api, 'post', $field_group );

		$this->assertTrue( $result, 'Should return true for matching post type location' );
	}

	/**
	 * Test object_type_has_field_group with non-matching post type.
	 */
	public function test_object_type_has_field_group_with_non_matching_location() {
		$method = $this->reflection->getMethod( 'object_type_has_field_group' );
		$method->setAccessible( true );

		// Set up the request property.
		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );

		$mock_request                  = new stdClass();
		$mock_request->object_sub_type = 'post';
		$request_prop->setValue( $this->rest_api, $mock_request );

		$field_group = array(
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'page',
					),
				),
			),
		);

		$result = $method->invoke( $this->rest_api, 'post', $field_group );

		$this->assertFalse( $result, 'Should return false for non-matching post type location' );
	}

	/**
	 * Test object_type_has_field_group with invalid location array.
	 */
	public function test_object_type_has_field_group_with_invalid_location() {
		$method = $this->reflection->getMethod( 'object_type_has_field_group' );
		$method->setAccessible( true );

		$field_group = array(
			'location' => 'invalid',
		);

		$result = $method->invoke( $this->rest_api, 'post', $field_group );

		$this->assertFalse( $result, 'Should return false for invalid location' );
	}

	/**
	 * Test object_type_has_field_group with missing location.
	 */
	public function test_object_type_has_field_group_with_missing_location() {
		$method = $this->reflection->getMethod( 'object_type_has_field_group' );
		$method->setAccessible( true );

		$field_group = array();

		$result = $method->invoke( $this->rest_api, 'post', $field_group );

		$this->assertFalse( $result, 'Should return false for missing location' );
	}

	/**
	 * Test object_type_has_field_group with != operator.
	 */
	public function test_object_type_has_field_group_with_not_equals_operator() {
		$method = $this->reflection->getMethod( 'object_type_has_field_group' );
		$method->setAccessible( true );

		// Set up the request property.
		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );

		$mock_request                  = new stdClass();
		$mock_request->object_sub_type = 'post';
		$request_prop->setValue( $this->rest_api, $mock_request );

		$field_group = array(
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '!=',
						'value'    => 'page',
					),
				),
			),
		);

		$result = $method->invoke( $this->rest_api, 'post', $field_group );

		$this->assertTrue( $result, 'Should return true when != operator excludes different post type' );
	}

	/**
	 * Test object_type_has_field_group for user type.
	 */
	public function test_object_type_has_field_group_for_user() {
		$method = $this->reflection->getMethod( 'object_type_has_field_group' );
		$method->setAccessible( true );

		$field_group = array(
			'location' => array(
				array(
					array(
						'param'    => 'user_form',
						'operator' => '==',
						'value'    => 'all',
					),
				),
			),
		);

		$result = $method->invoke( $this->rest_api, 'user', $field_group );

		$this->assertTrue( $result, 'Should return true for user type with user_form location' );
	}

	/**
	 * Test object_type_has_field_group for comment type.
	 */
	public function test_object_type_has_field_group_for_comment() {
		$method = $this->reflection->getMethod( 'object_type_has_field_group' );
		$method->setAccessible( true );

		$field_group = array(
			'location' => array(
				array(
					array(
						'param'    => 'comment',
						'operator' => '==',
						'value'    => 'post',
					),
				),
			),
		);

		$result = $method->invoke( $this->rest_api, 'comment', $field_group );

		$this->assertTrue( $result, 'Should return true for comment type with comment location' );
	}

	/**
	 * Test object_type_has_field_group for term/taxonomy type.
	 */
	public function test_object_type_has_field_group_for_term() {
		$method = $this->reflection->getMethod( 'object_type_has_field_group' );
		$method->setAccessible( true );

		// Set up the request property.
		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );

		$mock_request                  = new stdClass();
		$mock_request->object_sub_type = 'category';
		$request_prop->setValue( $this->rest_api, $mock_request );

		$field_group = array(
			'location' => array(
				array(
					array(
						'param'    => 'taxonomy',
						'operator' => '==',
						'value'    => 'category',
					),
				),
			),
		);

		$result = $method->invoke( $this->rest_api, 'term', $field_group );

		$this->assertTrue( $result, 'Should return true for term type with matching taxonomy' );
	}

	// =========================================================================
	// Get Field Groups Tests
	// =========================================================================

	/**
	 * Test get_field_groups_by_object_type filters out REST-disabled groups.
	 *
	 * This test verifies the filtering logic for show_in_rest. The method also
	 * filters by location matching, which requires a full WordPress environment.
	 * We test the show_in_rest filtering by checking the method's direct behavior.
	 */
	public function test_get_field_groups_by_object_type_filters_rest_disabled() {
		$method = $this->reflection->getMethod( 'get_field_groups_by_object_type' );
		$method->setAccessible( true );

		// Set up the request property.
		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );

		$mock_request                  = new stdClass();
		$mock_request->object_sub_type = 'post';
		$request_prop->setValue( $this->rest_api, $mock_request );

		// Create field groups - one REST enabled, one disabled.
		acf_import_field_group(
			array_merge(
				$this->test_field_group,
				array(
					'key'          => 'group_test_rest_enabled',
					'show_in_rest' => true,
				)
			)
		);

		acf_import_field_group(
			array_merge(
				$this->test_field_group,
				array(
					'key'          => 'group_test_rest_disabled',
					'show_in_rest' => false,
				)
			)
		);

		$result = $method->invoke( $this->rest_api, 'post' );

		// The key assertion: REST-disabled groups should NEVER be included.
		$rest_disabled_found = false;

		foreach ( $result as $group ) {
			if ( 'group_test_rest_disabled' === $group['key'] ) {
				$rest_disabled_found = true;
			}
		}

		$this->assertFalse( $rest_disabled_found, 'REST-disabled group should be excluded' );

		// Note: We cannot reliably assert the REST-enabled group is found because
		// that depends on location type matching, which has complex requirements
		// in the test environment. The critical behavior is that disabled groups
		// are filtered out.
	}

	// =========================================================================
	// Get Fields Tests
	// =========================================================================

	/**
	 * Test get_fields applies the acf/rest/get_fields filter.
	 */
	public function test_get_fields_applies_filter() {
		$method = $this->reflection->getMethod( 'get_fields' );
		$method->setAccessible( true );

		// Set up the request property.
		$request_prop = $this->reflection->getProperty( 'request' );
		$request_prop->setAccessible( true );

		$mock_request                  = new stdClass();
		$mock_request->object_type     = 'post';
		$mock_request->object_sub_type = 'post';
		$mock_request->http_method     = 'GET';
		$request_prop->setValue( $this->rest_api, $mock_request );

		$filter_called = false;

		add_filter(
			'acf/rest/get_fields',
			function ( $fields, $resource_data, $http_method ) use ( &$filter_called ) {
				$filter_called = true;
				$this->assertIsArray( $resource_data );
				$this->assertArrayHasKey( 'type', $resource_data );
				$this->assertArrayHasKey( 'sub_type', $resource_data );
				$this->assertEquals( 'GET', $http_method );
				return $fields;
			},
			10,
			3
		);

		// Create a proper field group with ID for this test.
		$field_group = acf_import_field_group(
			array(
				'key'          => 'group_test_get_fields',
				'title'        => 'Test Get Fields',
				'fields'       => array(),
				'location'     => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'post',
						),
					),
				),
				'show_in_rest' => true,
				'active'       => true,
			)
		);

		$method->invoke( $this->rest_api, $field_group, $this->test_post_id );

		$this->assertTrue( $filter_called, 'acf/rest/get_fields filter should be called' );

		remove_all_filters( 'acf/rest/get_fields' );
	}

	// =========================================================================
	// Is Admin Mode Tests
	// =========================================================================

	/**
	 * Test is_admin_mode returns true when flag is set.
	 */
	public function test_is_admin_mode_returns_true_when_set() {
		$method = $this->reflection->getMethod( 'is_admin_mode' );
		$method->setAccessible( true );

		$data = array( '_acf_admin_mode' => true );

		$result = $method->invoke( $this->rest_api, $data );

		$this->assertTrue( $result, 'Should return true when _acf_admin_mode is set' );
	}

	/**
	 * Test is_admin_mode returns false when flag is not set.
	 */
	public function test_is_admin_mode_returns_false_when_not_set() {
		$method = $this->reflection->getMethod( 'is_admin_mode' );
		$method->setAccessible( true );

		$data = array();

		$result = $method->invoke( $this->rest_api, $data );

		$this->assertFalse( $result, 'Should return false when _acf_admin_mode is not set' );
	}

	/**
	 * Test is_admin_mode returns false when flag is false.
	 */
	public function test_is_admin_mode_returns_false_when_false() {
		$method = $this->reflection->getMethod( 'is_admin_mode' );
		$method->setAccessible( true );

		$data = array( '_acf_admin_mode' => false );

		$result = $method->invoke( $this->rest_api, $data );

		$this->assertFalse( $result, 'Should return false when _acf_admin_mode is false' );
	}

	// =========================================================================
	// REST API Format Setting Tests
	// =========================================================================

	/**
	 * Test that 'light' format is the default.
	 */
	public function test_default_rest_format_is_light() {
		$format = acf_get_setting( 'rest_api_format' );
		$this->assertEquals( 'light', $format, 'Default REST API format should be light' );
	}

	/**
	 * Test format can be changed to 'standard'.
	 */
	public function test_rest_format_can_be_standard() {
		acf_update_setting( 'rest_api_format', 'standard' );
		$format = acf_get_setting( 'rest_api_format' );

		$this->assertEquals( 'standard', $format, 'REST API format should be changeable to standard' );
	}

	// =========================================================================
	// Integration Tests with Field Groups
	// =========================================================================

	/**
	 * Test field group with show_in_rest true is accessible.
	 */
	public function test_field_group_with_show_in_rest_is_accessible() {
		// Create a field group with REST enabled.
		$field_group = acf_import_field_group(
			array(
				'key'          => 'group_test_accessible',
				'title'        => 'Accessible Field Group',
				'fields'       => array(
					array(
						'key'   => 'field_test_text',
						'label' => 'Test Text',
						'name'  => 'test_text',
						'type'  => 'text',
					),
				),
				'location'     => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'post',
						),
					),
				),
				'show_in_rest' => true,
				'active'       => true,
			)
		);

		$this->assertNotEmpty( $field_group, 'Field group should be created' );
		$this->assertIsArray( $field_group, 'Field group should be an array' );
		$this->assertArrayHasKey( 'show_in_rest', $field_group );
		$this->assertTrue( $field_group['show_in_rest'], 'Field group should have show_in_rest enabled' );
	}

	/**
	 * Test multiple field groups with mixed REST settings.
	 */
	public function test_multiple_field_groups_mixed_rest_settings() {
		// Create two groups.
		$group1 = acf_import_field_group(
			array(
				'key'          => 'group_test_mixed_1',
				'title'        => 'Mixed 1',
				'fields'       => array(),
				'location'     => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'post',
						),
					),
				),
				'show_in_rest' => true,
				'active'       => true,
			)
		);

		$group2 = acf_import_field_group(
			array(
				'key'          => 'group_test_mixed_2',
				'title'        => 'Mixed 2',
				'fields'       => array(),
				'location'     => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'post',
						),
					),
				),
				'show_in_rest' => false,
				'active'       => true,
			)
		);

		$this->assertIsArray( $group1, 'First group should be created' );
		$this->assertIsArray( $group2, 'Second group should be created' );
		$this->assertTrue( $group1['show_in_rest'], 'First group should have REST enabled' );
		$this->assertFalse( $group2['show_in_rest'], 'Second group should have REST disabled' );
	}

	// =========================================================================
	// OPTIONS schema
	// =========================================================================

	/**
	 * Logged-out visitors get the post type's schema, not the schema of a draft
	 * they cannot read.
	 */
	public function test_options_schema_for_unreadable_post_is_type_level() {
		$fixture = $this->create_options_schema_fixture();

		$this->assertSame(
			array( 'options_all', 'options_draft', 'options_published' ),
			$this->get_options_acf_properties( $fixture['draft'] )
		);
	}

	/**
	 * Users who can read the post get the schema for that post.
	 */
	public function test_options_schema_for_readable_post_is_per_object() {
		$fixture = $this->create_options_schema_fixture();

		$this->assertSame(
			array( 'options_all', 'options_published' ),
			$this->get_options_acf_properties( $fixture['published'] ),
			'Published posts are readable by anyone.'
		);

		wp_set_current_user(
			wp_insert_user(
				array(
					'user_login' => 'options_editor_' . uniqid(),
					'user_pass'  => 'password',
					'role'       => 'editor',
				)
			)
		);

		$this->assertSame(
			array( 'options_all', 'options_draft' ),
			$this->get_options_acf_properties( $fixture['draft'] ),
			'Editors can read drafts.'
		);
	}

	/**
	 * The REST pre-dispatch filter passes earlier results through.
	 */
	public function test_initialize_returns_the_dispatch_result() {
		$response = new WP_REST_Response( 'short-circuit' );

		$this->assertSame( $response, $this->rest_api->initialize( $response, null, new WP_REST_Request( 'GET', '/wp/v2/posts' ) ) );

		acf_update_setting( 'rest_api_enabled', false );
		$this->assertSame( $response, $this->rest_api->initialize( $response, null, new WP_REST_Request( 'GET', '/wp/v2/posts' ) ) );
	}

	/**
	 * Creates a published post, a draft, and three field groups: one for all
	 * posts and one for each of the two posts.
	 *
	 * @return array
	 */
	private function create_options_schema_fixture() {
		if ( ! class_exists( 'ACF_Location_Post' ) ) {
			acf_include( 'includes/locations/class-acf-location-post.php' );
		}
		if ( ! acf_get_location_type( 'post' ) ) {
			acf_register_location_type( 'ACF_Location_Post' );
		}
		if ( ! acf_get_location_type( 'post_type' ) ) {
			acf_register_location_type( 'ACF_Location_Post_Type' );
		}

		$published = wp_insert_post(
			array(
				'post_title'  => 'Options Published',
				'post_status' => 'publish',
				'post_type'   => 'post',
			)
		);
		$draft     = wp_insert_post(
			array(
				'post_title'  => 'Options Draft',
				'post_status' => 'draft',
				'post_type'   => 'post',
			)
		);

		// All groups are for the post type; the per-post groups also require one post.
		$groups = array(
			'all'       => null,
			'published' => (string) $published,
			'draft'     => (string) $draft,
		);
		// Unique keys, so groups registered by an earlier test are not reused.
		$suffix = uniqid();
		foreach ( $groups as $name => $post_rule ) {
			$rules = array(
				array(
					'param'    => 'post_type',
					'operator' => '==',
					'value'    => 'post',
				),
			);
			if ( $post_rule ) {
				$rules[] = array(
					'param'    => 'post',
					'operator' => '==',
					'value'    => $post_rule,
				);
			}

			acf_add_local_field_group(
				array(
					'key'          => 'group_options_' . $name . '_' . $suffix,
					'title'        => 'Options ' . $name,
					'fields'       => array(
						array(
							'key'  => 'field_options_' . $name . '_' . $suffix,
							'name' => 'options_' . $name,
							'type' => 'text',
						),
					),
					'location'     => array( $rules ),
					'show_in_rest' => true,
					'active'       => true,
				)
			);
		}

		return array(
			'published' => $published,
			'draft'     => $draft,
		);
	}

	/**
	 * Dispatches an OPTIONS request for a post and returns the `acf` field names
	 * from the schema, checking that the endpoint args list the same ones.
	 *
	 * @param int $post_id The post ID.
	 * @return string[]
	 */
	private function get_options_acf_properties( $post_id ) {
		unset( $GLOBALS['wp_rest_additional_fields']['post']['acf'] );

		// WordPress answers OPTIONS requests through this default filter, which the
		// test hook reset can remove.
		if ( ! has_filter( 'rest_pre_dispatch', 'rest_handle_options_request' ) ) {
			add_filter( 'rest_pre_dispatch', 'rest_handle_options_request', 10, 3 );
		}

		$response = rest_get_server()->dispatch( new WP_REST_Request( 'OPTIONS', "/wp/v2/posts/{$post_id}" ) );
		$data     = $response->get_data();

		$schema_properties = array_keys( $data['schema']['properties']['acf']['properties'] ?? array() );
		sort( $schema_properties );

		foreach ( $data['endpoints'] as $endpoint ) {
			if ( isset( $endpoint['args']['acf']['properties'] ) ) {
				$arg_properties = array_keys( $endpoint['args']['acf']['properties'] );
				sort( $arg_properties );
				$this->assertSame( $schema_properties, $arg_properties, 'Endpoint args should match the schema.' );
			}
		}

		return $schema_properties;
	}
}
