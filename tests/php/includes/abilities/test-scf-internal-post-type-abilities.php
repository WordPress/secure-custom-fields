<?php
/**
 * Tests for SCF_Internal_Post_Type_Abilities base class
 *
 * Tests the abstract base class behavior using SCF_Taxonomy_Abilities as the
 * concrete implementation. Full integration tests are covered by E2E tests.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

// Load mock Abilities API functions before loading the class.
require_once __DIR__ . '/abilities-api-mocks.php';

// Load ACF_Taxonomy class required by SCF_Taxonomy_Abilities.
require_once dirname( __DIR__, 4 ) . '/includes/post-types/class-acf-taxonomy.php';

// Load abilities classes for testing.
require_once dirname( __DIR__, 4 ) . '/includes/abilities/class-scf-internal-post-type-abilities.php';
require_once dirname( __DIR__, 4 ) . '/includes/abilities/class-scf-taxonomy-abilities.php';

/**
 * Tests for SCF_Internal_Post_Type_Abilities base class
 *
 * Uses SCF_Taxonomy_Abilities as concrete implementation to test
 * the shared base class behavior.
 */
class Test_SCF_Internal_Post_Type_Abilities extends BaseTestCase {

	use SCF_Abilities_API_Test;

	/**
	 * Instance of SCF_Taxonomy_Abilities for testing
	 *
	 * @var SCF_Taxonomy_Abilities
	 */
	private $abilities;

	/**
	 * Test taxonomy data for create/import operations
	 *
	 * @var array
	 */
	private $test_taxonomy = array(
		'key'      => 'taxonomy_phpunit_test',
		'title'    => 'PHPUnit Test Taxonomy',
		'taxonomy' => 'phpunit_test',
	);

	/**
	 * Reusable mock entity for mocked callback tests
	 *
	 * @var array
	 */
	private $mock_entity = array(
		'ID'    => 123,
		'key'   => 'test_key',
		'title' => 'Test Taxonomy',
	);

	/**
	 * Setup test fixtures
	 */
	public function setUp(): void {
		parent::setUp();

		$this->ensure_taxonomy_instance_registered();
		$this->abilities = acf_get_instance( 'SCF_Taxonomy_Abilities' );
		$this->reset_cached_instance();
	}

	/**
	 * Clean up singleton state changed by mocked callback tests.
	 */
	public function tearDown(): void {
		$this->ensure_taxonomy_instance_registered();
		$this->reset_cached_instance();
		wp_set_current_user( 0 );

		parent::tearDown();
	}

	/**
	 * Ensures the taxonomy internal post type can be resolved after tests that
	 * temporarily remove it from the global store.
	 */
	private function ensure_taxonomy_instance_registered() {
		$store = acf_get_store( 'internal-post-types' );

		if ( ! $store ) {
			$store = acf_register_store( 'internal-post-types' );
		}

		$store->set( 'acf-taxonomy', ACF_Taxonomy::class );
	}

	/**
	 * Resets the cached internal post type instance on the singleton abilities
	 * object so one test's mock cannot leak into another test.
	 */
	private function reset_cached_instance() {
		$reflection = new ReflectionClass( SCF_Internal_Post_Type_Abilities::class );
		$property   = $reflection->getProperty( 'instance' );
		$property->setAccessible( true );
		$property->setValue( $this->abilities, null );
	}

	/**
	 * Helper to inject a mock instance into the abilities object.
	 *
	 * @param array $method_returns Map of method names to return values.
	 * @return \PHPUnit\Framework\MockObject\MockObject The mock instance.
	 */
	private function inject_mock_instance( array $method_returns ) {
		$mock_instance                   = $this->createMock( ACF_Taxonomy::class );
		$mock_instance->hook_name        = 'taxonomy';
		$mock_instance->hook_name_plural = 'taxonomies';

		foreach ( $method_returns as $method => $return_value ) {
			$mock_instance->method( $method )->willReturn( $return_value );
		}

		$reflection = new ReflectionClass( SCF_Internal_Post_Type_Abilities::class );
		$property   = $reflection->getProperty( 'instance' );
		$property->setAccessible( true );
		$property->setValue( $this->abilities, $mock_instance );

		return $mock_instance;
	}

	/**
	 * Helper to assert a callback returns a specific WP_Error code.
	 *
	 * @param array    $mock_returns   Mock method return values.
	 * @param callable $callback       The callback to invoke.
	 * @param array    $input          Input for the callback.
	 * @param string   $expected_code  Expected error code.
	 */
	private function assert_callback_error( array $mock_returns, callable $callback, array $input, string $expected_code ) {
		$this->inject_mock_instance( $mock_returns );
		$result = $callback( $input );
		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertEquals( $expected_code, $result->get_error_code() );
	}

	// Constructor tests.

	/**
	 * Test constructor registers WordPress action hooks
	 *
	 * Creates a fresh instance to ensure the add_action lines
	 * in the constructor are covered by code coverage tools.
	 */
	public function test_constructor_registers_action_hooks() {
		// Create a fresh instance - this executes the constructor including add_action lines.
		$fresh_instance = new SCF_Taxonomy_Abilities();

		// Verify the hooks were registered for this specific instance.
		$this->assertNotFalse(
			has_action( 'wp_abilities_api_categories_init', array( $fresh_instance, 'register_categories' ) ),
			'Should register wp_abilities_api_categories_init action'
		);
		$this->assertNotFalse(
			has_action( 'wp_abilities_api_init', array( $fresh_instance, 'register_abilities' ) ),
			'Should register wp_abilities_api_init action'
		);
	}

	/**
	 * Test categories are registered when wp_abilities_api_categories_init fires
	 */
	public function test_categories_registered_on_action() {
		global $mock_registered_ability_categories;
		$mock_registered_ability_categories = array();

		// Trigger the action that constructor hooked into.
		do_action( 'wp_abilities_api_categories_init' );

		$this->assertArrayHasKey(
			'scf-taxonomies',
			$mock_registered_ability_categories,
			'Category should be registered when action fires'
		);
	}

	/**
	 * Test abilities are registered when wp_abilities_api_init fires
	 */
	public function test_abilities_registered_on_action() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		// Trigger the action that constructor hooked into.
		do_action( 'wp_abilities_api_init' );

		$this->assertArrayHasKey(
			'scf/list-taxonomies',
			$mock_registered_abilities,
			'Abilities should be registered when action fires'
		);
	}

	/**
	 * Test constructor does not register hooks when schema validation fails
	 */
	public function test_constructor_skips_hooks_when_schemas_invalid() {
		global $acf_instances;

		// Store original validator.
		$has_original_validator = array_key_exists( 'SCF_JSON_Schema_Validator', $acf_instances );
		$original_validator     = $has_original_validator ? $acf_instances['SCF_JSON_Schema_Validator'] : null;

		// Create mock validator that returns false.
		$mock_validator                             = new class() {
			/**
			 * Mock validation that always fails.
			 *
			 * @return bool Always returns false.
			 */
			public function validate_required_schemas() {
				return false;
			}
		};
		$acf_instances['SCF_JSON_Schema_Validator'] = $mock_validator;

		try {
			// Create a fresh instance (bypassing acf_get_instance cache for this class).
			$test_instance = new SCF_Taxonomy_Abilities();

			// Verify NO hooks were registered for this instance.
			$this->assertFalse(
				has_action( 'wp_abilities_api_categories_init', array( $test_instance, 'register_categories' ) ),
				'Should NOT register hooks when schema validation fails'
			);
		} finally {
			if ( $has_original_validator ) {
				$acf_instances['SCF_JSON_Schema_Validator'] = $original_validator;
			} else {
				unset( $acf_instances['SCF_JSON_Schema_Validator'] );
			}
		}
	}

	/**
	 * Test constructor triggers _doing_it_wrong when internal_post_type is empty
	 *
	 * @expectedIncorrectUsage SCF_Internal_Post_Type_Abilities::__construct
	 */
	public function test_constructor_doing_it_wrong_when_internal_post_type_empty() {
		// Create anonymous class that doesn't set internal_post_type.
		$test_instance = new class() extends SCF_Internal_Post_Type_Abilities {
			// Intentionally not setting $internal_post_type to trigger _doing_it_wrong.
		};

		// Verify NO hooks were registered since constructor returned early.
		$this->assertFalse(
			has_action( 'wp_abilities_api_categories_init', array( $test_instance, 'register_categories' ) ),
			'Should NOT register hooks when internal_post_type is empty'
		);
		$this->assertFalse(
			has_action( 'wp_abilities_api_init', array( $test_instance, 'register_abilities' ) ),
			'Should NOT register abilities hook when internal_post_type is empty'
		);
	}

	// Registration tests.

	/**
	 * Test register_categories registers the scf-taxonomies category
	 */
	public function test_register_categories_registers_scf_taxonomies() {
		global $mock_registered_ability_categories;
		$mock_registered_ability_categories = array();

		$this->abilities->register_categories();

		$this->assertArrayHasKey( 'scf-taxonomies', $mock_registered_ability_categories );
		$this->assertArrayHasKey( 'label', $mock_registered_ability_categories['scf-taxonomies'] );
	}

	/**
	 * Test register_abilities registers all expected abilities
	 */
	public function test_register_abilities_registers_all_abilities() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		$expected_abilities = array(
			'scf/list-taxonomies',
			'scf/get-taxonomy',
			'scf/create-taxonomy',
			'scf/update-taxonomy',
			'scf/delete-taxonomy',
			'scf/duplicate-taxonomy',
			'scf/export-taxonomy',
			'scf/import-taxonomy',
			'scf/trash-taxonomy',
			'scf/untrash-taxonomy',
		);

		foreach ( $expected_abilities as $ability_name ) {
			$this->assertArrayHasKey( $ability_name, $mock_registered_abilities, "Missing ability: $ability_name" );
		}
	}

	/**
	 * Test registered abilities have correct category
	 */
	public function test_registered_abilities_have_correct_category() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		foreach ( $mock_registered_abilities as $name => $args ) {
			$this->assertEquals(
				'scf-taxonomies',
				$args['category'],
				"Ability $name has wrong category"
			);
		}
	}

	/**
	 * Test registered abilities have execute callbacks
	 */
	public function test_registered_abilities_have_execute_callbacks() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		foreach ( $mock_registered_abilities as $name => $args ) {
			$this->assertArrayHasKey( 'execute_callback', $args, "Ability $name missing execute_callback" );
			$this->assertIsCallable( $args['execute_callback'], "Ability $name execute_callback is not callable" );
		}
	}

	/**
	 * Test registered abilities have input schemas
	 */
	public function test_registered_abilities_have_input_schemas() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		foreach ( $mock_registered_abilities as $name => $args ) {
			$this->assertArrayHasKey( 'input_schema', $args, "Ability $name missing input_schema" );
		}
	}

	/**
	 * Test delete ability is marked as destructive
	 */
	public function test_delete_ability_is_destructive() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		$this->assertArrayHasKey( 'scf/delete-taxonomy', $mock_registered_abilities );
		$ability     = $mock_registered_abilities['scf/delete-taxonomy'];
		$meta        = $ability['meta'] ?? array();
		$annotations = $meta['annotations'] ?? array();
		$this->assertTrue( $annotations['destructive'] ?? false, 'Delete ability should be marked destructive' );
	}

	/**
	 * Test export ability is marked as readonly
	 */
	public function test_export_ability_is_readonly() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		$this->assertArrayHasKey( 'scf/export-taxonomy', $mock_registered_abilities );
		$ability     = $mock_registered_abilities['scf/export-taxonomy'];
		$meta        = $ability['meta'] ?? array();
		$annotations = $meta['annotations'] ?? array();
		$this->assertTrue( $annotations['readonly'] ?? false, 'Export ability should be marked readonly' );
	}

	/**
	 * Test list ability is marked as readonly
	 */
	public function test_list_ability_is_readonly() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		$this->assertArrayHasKey( 'scf/list-taxonomies', $mock_registered_abilities );
		$ability     = $mock_registered_abilities['scf/list-taxonomies'];
		$meta        = $ability['meta'] ?? array();
		$annotations = $meta['annotations'] ?? array();
		$this->assertTrue( $annotations['readonly'] ?? false, 'List ability should be marked readonly' );
	}

	/**
	 * Test get ability is marked as readonly
	 */
	public function test_get_ability_is_readonly() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		$this->assertArrayHasKey( 'scf/get-taxonomy', $mock_registered_abilities );
		$ability     = $mock_registered_abilities['scf/get-taxonomy'];
		$meta        = $ability['meta'] ?? array();
		$annotations = $meta['annotations'] ?? array();
		$this->assertTrue( $annotations['readonly'] ?? false, 'Get ability should be marked readonly' );
	}

	/**
	 * Test trash ability is marked as idempotent but not destructive
	 */
	public function test_trash_ability_is_idempotent() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		$this->assertArrayHasKey( 'scf/trash-taxonomy', $mock_registered_abilities );
		$ability     = $mock_registered_abilities['scf/trash-taxonomy'];
		$meta        = $ability['meta'] ?? array();
		$annotations = $meta['annotations'] ?? array();
		$this->assertTrue( $annotations['idempotent'] ?? false, 'Trash ability should be marked idempotent' );
		$this->assertFalse( $annotations['destructive'] ?? true, 'Trash ability should not be marked destructive' );
		$this->assertFalse( $annotations['readonly'] ?? true, 'Trash ability should not be marked readonly' );
	}

	/**
	 * Test untrash ability is marked as idempotent but not destructive
	 */
	public function test_untrash_ability_is_idempotent() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		$this->assertArrayHasKey( 'scf/untrash-taxonomy', $mock_registered_abilities );
		$ability     = $mock_registered_abilities['scf/untrash-taxonomy'];
		$meta        = $ability['meta'] ?? array();
		$annotations = $meta['annotations'] ?? array();
		$this->assertTrue( $annotations['idempotent'] ?? false, 'Untrash ability should be marked idempotent' );
		$this->assertFalse( $annotations['destructive'] ?? true, 'Untrash ability should not be marked destructive' );
		$this->assertFalse( $annotations['readonly'] ?? true, 'Untrash ability should not be marked readonly' );
	}

	/**
	 * Test trash ability has boolean output schema
	 */
	public function test_trash_ability_has_boolean_output_schema() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		$this->assertArrayHasKey( 'scf/trash-taxonomy', $mock_registered_abilities );
		$ability = $mock_registered_abilities['scf/trash-taxonomy'];
		$this->assertArrayHasKey( 'output_schema', $ability );
		$this->assertEquals( 'boolean', $ability['output_schema']['type'] );
	}

	/**
	 * Test untrash ability has boolean output schema
	 */
	public function test_untrash_ability_has_boolean_output_schema() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		$this->assertArrayHasKey( 'scf/untrash-taxonomy', $mock_registered_abilities );
		$ability = $mock_registered_abilities['scf/untrash-taxonomy'];
		$this->assertArrayHasKey( 'output_schema', $ability );
		$this->assertEquals( 'boolean', $ability['output_schema']['type'] );
	}

	/**
	 * Test abilities that return data have output_schema
	 */
	public function test_data_returning_abilities_have_output_schema() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		$abilities_with_output = array(
			'scf/list-taxonomies',
			'scf/get-taxonomy',
			'scf/create-taxonomy',
			'scf/update-taxonomy',
			'scf/duplicate-taxonomy',
			'scf/export-taxonomy',
			'scf/import-taxonomy',
		);

		foreach ( $abilities_with_output as $ability_name ) {
			$this->assertArrayHasKey( $ability_name, $mock_registered_abilities );
			$this->assertArrayHasKey(
				'output_schema',
				$mock_registered_abilities[ $ability_name ],
				"Ability $ability_name should have output_schema"
			);
		}
	}

	/**
	 * Test delete ability returns boolean success schema
	 */
	public function test_delete_ability_has_boolean_output_schema() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		$this->assertArrayHasKey( 'scf/delete-taxonomy', $mock_registered_abilities );
		$ability = $mock_registered_abilities['scf/delete-taxonomy'];
		$this->assertArrayHasKey( 'output_schema', $ability );
		// Delete returns boolean true on success.
		$this->assertEquals( 'boolean', $ability['output_schema']['type'] );
	}

	// Callback tests.

	/**
	 * Test list_callback returns array
	 *
	 * Note: Full CRUD flow tests require WordPress post persistence
	 * which WorDBless doesn't fully support. These are tested in E2E.
	 */
	public function test_list_taxonomies_callback_returns_array() {
		$result = $this->abilities->list_callback( array() );

		$this->assertIsArray( $result );
	}

	/**
	 * Test list_callback with filter parameter
	 */
	public function test_list_taxonomies_callback_with_filter() {
		$result = $this->abilities->list_callback(
			array( 'filter' => array( 'active' => true ) )
		);

		$this->assertIsArray( $result );
	}

	/**
	 * Test create_callback slashes incoming data before saving so backslashes survive.
	 */
	public function test_create_callback_preserves_backslashes_in_settings() {
		$input = array(
			'key'    => 'post_type_phpunit_test',
			'title'  => 'My\\Post Type',
			'labels' => array( 'name' => 'A\\B' ),
		);

		$mock     = $this->inject_mock_instance( array( 'get_post' => false ) );
		$captured = null;
		$mock->expects( $this->once() )
			->method( 'update_post' )
			->willReturnCallback(
				function ( $entity ) use ( &$captured ) {
					$captured = $entity;
					return $entity;
				}
			);

		$this->abilities->create_callback( $input );

		$this->assertSame( $input, wp_unslash( $captured ) );
	}

	/**
	 * Test get_callback returns WP_Error with not_found code and 404 status for non-existent entity
	 */
	public function test_get_taxonomy_callback_not_found() {
		$result = $this->abilities->get_callback(
			array( 'identifier' => 'nonexistent_taxonomy' )
		);

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertEquals( 'not_found', $result->get_error_code() );
		$this->assertEquals( 404, $result->get_error_data()['status'] );
	}

	/**
	 * Test create_callback returns array with expected fields
	 */
	public function test_create_taxonomy_callback_returns_expected_fields() {
		$result = $this->abilities->create_callback( $this->test_taxonomy );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'key', $result );
		$this->assertEquals( $this->test_taxonomy['key'], $result['key'] );
		$this->assertArrayHasKey( 'title', $result );
		$this->assertEquals( $this->test_taxonomy['title'], $result['title'] );
	}

	/**
	 * Test update_callback returns WP_Error for non-existent ID
	 */
	public function test_update_taxonomy_callback_not_found_returns_error() {
		$result = $this->abilities->update_callback(
			array(
				'ID'    => 999999,
				'title' => 'Should Fail',
			)
		);

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertEquals( 'not_found', $result->get_error_code() );
	}

	/**
	 * Test delete_callback returns WP_Error with not_found code and 404 status for non-existent entity
	 */
	public function test_delete_taxonomy_callback_not_found() {
		$result = $this->abilities->delete_callback(
			array( 'identifier' => 'nonexistent_delete_target' )
		);

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertEquals( 'not_found', $result->get_error_code() );
		$this->assertEquals( 404, $result->get_error_data()['status'] );
	}

	/**
	 * Test duplicate_callback returns WP_Error for non-existent ID
	 */
	public function test_duplicate_taxonomy_callback_not_found_returns_error() {
		$result = $this->abilities->duplicate_callback(
			array( 'identifier' => 999999 )
		);

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertEquals( 'not_found', $result->get_error_code() );
	}

	/**
	 * Test export_callback returns WP_Error for non-existent ID
	 */
	public function test_export_taxonomy_callback_not_found_returns_error() {
		$result = $this->abilities->export_callback(
			array( 'identifier' => 999999 )
		);

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertEquals( 'not_found', $result->get_error_code() );
	}

	/**
	 * Test import_callback returns array with expected fields
	 */
	public function test_import_taxonomy_callback_returns_expected_fields() {
		$result = $this->abilities->import_callback( $this->test_taxonomy );

		$this->assertIsArray( $result );
		$this->assertEquals( $this->test_taxonomy['taxonomy'], $result['taxonomy'] );
		$this->assertEquals( $this->test_taxonomy['title'], $result['title'] );
	}

	// Schema method tests.

	/**
	 * Test get_entity_schema returns valid schema with required fields
	 */
	public function test_get_entity_schema() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'get_entity_schema' );
		$method->setAccessible( true );

		$schema = $method->invoke( $this->abilities );

		$this->assertIsArray( $schema );
		$this->assertArrayHasKey( 'type', $schema );
		$this->assertEquals( 'object', $schema['type'] );
		$this->assertArrayHasKey( 'required', $schema );
		$this->assertContains( 'key', $schema['required'] );
		$this->assertContains( 'title', $schema['required'] );
		$this->assertContains( 'taxonomy', $schema['required'] );
	}

	/**
	 * Test get_entity_schema resolves relative file refs from common.schema.json.
	 *
	 * This ensures that refs like "$ref": "common.schema.json#/definitions/title"
	 * are properly resolved before being passed to WordPress Abilities API.
	 */
	public function test_get_entity_schema_resolves_relative_file_refs() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'get_entity_schema' );
		$method->setAccessible( true );

		$schema = $method->invoke( $this->abilities );

		// Title property should be resolved from common.schema.json (not a $ref).
		$this->assertArrayHasKey( 'title', $schema['properties'] );
		$this->assertArrayNotHasKey( '$ref', $schema['properties']['title'], 'Title should be resolved, not a $ref' );
		$this->assertEquals( 'string', $schema['properties']['title']['type'] );

		// Active property should also be resolved.
		$this->assertArrayHasKey( 'active', $schema['properties'] );
		$this->assertArrayNotHasKey( '$ref', $schema['properties']['active'], 'Active should be resolved, not a $ref' );
		$this->assertEquals( 'boolean', $schema['properties']['active']['type'] );
	}

	/**
	 * Test get_entity_schema resolves wordpressReservedTerms constraint.
	 *
	 * The taxonomy.schema.json uses "not": { "$ref": "common.schema.json#/definitions/wordpressReservedTerms" }
	 * to prevent reserved terms. This should be resolved to include the actual enum values.
	 */
	public function test_get_entity_schema_resolves_reserved_terms_constraint() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'get_entity_schema' );
		$method->setAccessible( true );

		$schema = $method->invoke( $this->abilities );

		// The taxonomy property should have a "not" constraint with resolved enum.
		$this->assertArrayHasKey( 'taxonomy', $schema['properties'] );
		$taxonomy_schema = $schema['properties']['taxonomy'];

		$this->assertArrayHasKey( 'not', $taxonomy_schema, 'Taxonomy should have "not" constraint' );
		$this->assertArrayNotHasKey( '$ref', $taxonomy_schema['not'], 'Reserved terms should be resolved, not a $ref' );
		$this->assertArrayHasKey( 'enum', $taxonomy_schema['not'], 'Reserved terms should be an enum' );

		// Verify some known reserved terms are present.
		$reserved_terms = $taxonomy_schema['not']['enum'];
		$this->assertContains( 'post', $reserved_terms, 'Reserved terms should include "post"' );
		$this->assertContains( 'page', $reserved_terms, 'Reserved terms should include "page"' );
		$this->assertContains( 'attachment', $reserved_terms, 'Reserved terms should include "attachment"' );
		$this->assertContains( 'category', $reserved_terms, 'Reserved terms should include "category"' );
	}

	/**
	 * Test get_scf_identifier_schema returns valid schema
	 */
	public function test_get_scf_identifier_schema_returns_array() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'get_scf_identifier_schema' );
		$method->setAccessible( true );

		$schema = $method->invoke( $this->abilities );

		$this->assertIsArray( $schema );
		// Should have description and allow integer or string.
		$this->assertArrayHasKey( 'description', $schema );
	}

	/**
	 * Test get_internal_fields_schema returns valid schema with ID property
	 */
	public function test_get_internal_fields_schema() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'get_internal_fields_schema' );
		$method->setAccessible( true );

		$schema = $method->invoke( $this->abilities );

		$this->assertIsArray( $schema );
		$this->assertArrayHasKey( 'properties', $schema );
		$this->assertArrayHasKey( 'ID', $schema['properties'] );
	}

	/**
	 * Test get_entity_with_internal_fields_schema returns merged schema with both entity and internal fields
	 */
	public function test_get_entity_with_internal_fields_schema() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'get_entity_with_internal_fields_schema' );
		$method->setAccessible( true );

		$schema = $method->invoke( $this->abilities );

		$this->assertIsArray( $schema );
		$this->assertArrayHasKey( 'properties', $schema );
		// Should have entity-specific field (taxonomy has 'taxonomy' field).
		$this->assertArrayHasKey( 'taxonomy', $schema['properties'], 'Should have entity-specific taxonomy field' );
		// Should have internal field (ID).
		$this->assertArrayHasKey( 'ID', $schema['properties'], 'Should have internal ID field' );
	}

	// Private method tests.

	/**
	 * Test not_found_error returns WP_Error with correct code and 404 status
	 */
	public function test_not_found_error() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'not_found_error' );
		$method->setAccessible( true );

		$error = $method->invoke( $this->abilities );

		$this->assertInstanceOf( WP_Error::class, $error );
		$this->assertEquals( 'not_found', $error->get_error_code() );
		$this->assertEquals( 404, $error->get_error_data()['status'] );
	}

	/**
	 * Test entity_name returns correct value for taxonomy
	 */
	public function test_entity_name_returns_taxonomy() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'entity_name' );
		$method->setAccessible( true );

		$this->assertEquals( 'taxonomy', $method->invoke( $this->abilities ) );
	}

	/**
	 * Test entity_name_plural returns correct value for taxonomy
	 */
	public function test_entity_name_plural_returns_taxonomies() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'entity_name_plural' );
		$method->setAccessible( true );

		$this->assertEquals( 'taxonomies', $method->invoke( $this->abilities ) );
	}

	/**
	 * Test schema_name returns correct schema file name
	 */
	public function test_schema_name_returns_taxonomy() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'schema_name' );
		$method->setAccessible( true );

		$this->assertEquals( 'taxonomy', $method->invoke( $this->abilities ) );
	}

	/**
	 * Test ability_category returns correct category
	 */
	public function test_ability_category_returns_scf_taxonomies() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'ability_category' );
		$method->setAccessible( true );

		$this->assertEquals( 'scf-taxonomies', $method->invoke( $this->abilities ) );
	}

	/**
	 * Test ability_name uses plural for list action
	 */
	public function test_ability_name_uses_plural_for_list() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'ability_name' );
		$method->setAccessible( true );

		$this->assertEquals( 'scf/list-taxonomies', $method->invoke( $this->abilities, 'list' ) );
	}

	/**
	 * Test ability_name uses singular for non-list actions
	 */
	public function test_ability_name_uses_singular_for_get() {
		$reflection = new ReflectionClass( $this->abilities );
		$method     = $reflection->getMethod( 'ability_name' );
		$method->setAccessible( true );

		$this->assertEquals( 'scf/get-taxonomy', $method->invoke( $this->abilities, 'get' ) );
	}

	/**
	 * Test registration skips cleanly when the internal post type instance is unavailable.
	 *
	 * Reproduces the issue's crash path: when the internal post type instance lookup
	 * resolves to false (e.g. the post type is not registered yet), the abilities and
	 * categories registration must not attempt to dereference the missing instance.
	 * Asserts that nothing is registered and that no warning, notice, deprecation, or
	 * fatal TypeError is emitted (the suite promotes such emissions to test failures).
	 */
	public function test_registration_skips_cleanly_when_instance_unavailable() {
		global $mock_registered_abilities, $mock_registered_ability_categories;
		$mock_registered_abilities          = array();
		$mock_registered_ability_categories = array();

		$store             = acf_get_store( 'internal-post-types' );
		$original_instance = $store ? $store->get( 'acf-taxonomy' ) : null;

		$reflection = new ReflectionClass( SCF_Internal_Post_Type_Abilities::class );
		$property   = $reflection->getProperty( 'instance' );
		$property->setAccessible( true );
		$property->setValue( $this->abilities, null );

		if ( $store ) {
			$store->remove( 'acf-taxonomy' );
		}

		try {
			$this->abilities->register_categories();
			$this->abilities->register_abilities();

			$this->assertEmpty(
				$mock_registered_ability_categories,
				'No categories should be registered when the instance is unavailable'
			);
			$this->assertEmpty(
				$mock_registered_abilities,
				'No abilities should be registered when the instance is unavailable'
			);
			$this->assertNull(
				$property->getValue( $this->abilities ),
				'Unavailable instances should not be cached so later registration attempts can retry'
			);
		} finally {
			if ( $store ) {
				$store->set( 'acf-taxonomy', $original_instance ? $original_instance : ACF_Taxonomy::class );
			}
			$property->setValue( $this->abilities, null );
		}
	}

	/**
	 * Test instance() method caches result
	 */
	public function test_instance_caches_result() {
		$reflection = new ReflectionClass( SCF_Internal_Post_Type_Abilities::class );

		// Access the private $instance property from base class.
		$property = $reflection->getProperty( 'instance' );
		$property->setAccessible( true );

		// Reset instance to null for this test.
		$property->setValue( $this->abilities, null );

		// Initially should be null after reset.
		$this->assertNull( $property->getValue( $this->abilities ), 'Instance should be null after reset' );

		// Call instance() method.
		$method = $reflection->getMethod( 'instance' );
		$method->setAccessible( true );
		$first_call = $method->invoke( $this->abilities );

		// Should now be cached.
		$cached = $property->getValue( $this->abilities );
		$this->assertNotNull( $cached, 'Instance should be cached after first call' );
		$this->assertSame( $first_call, $cached, 'Cached value should match first call result' );

		// Second call should return same cached instance.
		$second_call = $method->invoke( $this->abilities );
		$this->assertSame( $first_call, $second_call, 'Second call should return cached instance' );
	}

	// Mocked callback tests.

	/**
	 * Test create_callback returns error for duplicate key
	 */
	public function test_create_callback_returns_error_for_duplicate_key() {
		$this->assert_callback_error(
			array( 'get_post' => $this->mock_entity ),
			array( $this->abilities, 'create_callback' ),
			array( 'key' => $this->mock_entity['key'] ),
			'already_exists'
		);
	}

	/**
	 * Test create_callback succeeds when no duplicate
	 */
	public function test_create_callback_success() {
		$created_entity = array(
			'ID'    => 456,
			'key'   => 'new_key',
			'title' => 'New Taxonomy',
		);

		$this->inject_mock_instance(
			array(
				'get_post'    => null,
				'update_post' => $created_entity,
			)
		);

		$result = $this->abilities->create_callback(
			array(
				'key'   => 'new_key',
				'title' => 'New Taxonomy',
			)
		);

		$this->assertIsArray( $result );
		$this->assertEquals( 456, $result['ID'] );
		$this->assertEquals( 'new_key', $result['key'] );
	}

	/**
	 * Test update_callback succeeds with valid entity
	 */
	public function test_update_callback_success() {
		$updated_entity = array_merge( $this->mock_entity, array( 'title' => 'New Title' ) );

		$this->inject_mock_instance(
			array(
				'get_post'    => $this->mock_entity,
				'update_post' => $updated_entity,
			)
		);

		$result = $this->abilities->update_callback(
			array(
				'ID'    => $this->mock_entity['ID'],
				'title' => 'New Title',
			)
		);

		$this->assertIsArray( $result );
		$this->assertEquals( $this->mock_entity['ID'], $result['ID'] );
		$this->assertEquals( 'New Title', $result['title'] );
	}

	/**
	 * Test delete_callback succeeds when entity exists
	 */
	public function test_delete_callback_success() {
		$this->inject_mock_instance(
			array(
				'get_post'    => $this->mock_entity,
				'delete_post' => true,
			)
		);

		$result = $this->abilities->delete_callback( array( 'identifier' => $this->mock_entity['ID'] ) );

		$this->assertTrue( $result );
	}

	/**
	 * Test duplicate_callback succeeds when entity exists
	 */
	public function test_duplicate_callback_success() {
		$duplicated_entity = array(
			'ID'  => 456,
			'key' => $this->mock_entity['key'] . '_copy',
		);

		$this->inject_mock_instance(
			array(
				'get_post'       => $this->mock_entity,
				'duplicate_post' => $duplicated_entity,
			)
		);

		$result = $this->abilities->duplicate_callback( array( 'identifier' => $this->mock_entity['ID'] ) );

		$this->assertIsArray( $result );
		$this->assertEquals( 456, $result['ID'] );
	}

	/**
	 * Test duplicate_callback returns error when duplication fails
	 */
	public function test_duplicate_callback_returns_error_on_failure() {
		$this->assert_callback_error(
			array(
				'get_post'       => $this->mock_entity,
				'duplicate_post' => false,
			),
			array( $this->abilities, 'duplicate_callback' ),
			array( 'identifier' => $this->mock_entity['ID'] ),
			'duplicate_failed'
		);
	}

	/**
	 * Test duplicate_callback returns error when new_post_id is provided but doesn't exist
	 */
	public function test_duplicate_callback_returns_error_for_invalid_new_post_id() {
		$this->inject_mock_instance( array( 'get_post' => $this->mock_entity ) );

		$result = $this->abilities->duplicate_callback(
			array(
				'identifier'  => $this->mock_entity['ID'],
				'new_post_id' => 99999, // Non-existent WordPress post.
			)
		);

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertEquals( 'invalid_new_post_id', $result->get_error_code() );
		$this->assertEquals( 400, $result->get_error_data()['status'] );
	}

	/**
	 * Test export_callback succeeds when entity exists
	 */
	public function test_export_callback_success() {
		$exported_data = array(
			'key'   => $this->mock_entity['key'],
			'title' => $this->mock_entity['title'],
		);

		$this->inject_mock_instance(
			array(
				'get_post'                => $this->mock_entity,
				'prepare_post_for_export' => $exported_data,
			)
		);

		$result = $this->abilities->export_callback( array( 'identifier' => $this->mock_entity['ID'] ) );

		$this->assertIsArray( $result );
		$this->assertEquals( $this->mock_entity['key'], $result['key'] );
	}

	/**
	 * Test export_callback returns error when export fails
	 */
	public function test_export_callback_returns_error_on_failure() {
		$this->assert_callback_error(
			array(
				'get_post'                => $this->mock_entity,
				'prepare_post_for_export' => false,
			),
			array( $this->abilities, 'export_callback' ),
			array( 'identifier' => $this->mock_entity['ID'] ),
			'export_failed'
		);
	}

	/**
	 * Test create_callback returns error when creation fails
	 */
	public function test_create_callback_returns_error_on_failure() {
		$this->assert_callback_error(
			array(
				'get_post'    => null,
				'update_post' => false,
			),
			array( $this->abilities, 'create_callback' ),
			array( 'key' => 'new_key' ),
			'create_failed'
		);
	}

	/**
	 * Test update_callback returns error when update fails
	 */
	public function test_update_callback_returns_error_on_failure() {
		$this->assert_callback_error(
			array(
				'get_post'    => $this->mock_entity,
				'update_post' => false,
			),
			array( $this->abilities, 'update_callback' ),
			array(
				'ID'    => $this->mock_entity['ID'],
				'title' => 'New Title',
			),
			'update_failed'
		);
	}

	/**
	 * Test delete_callback returns error when deletion fails
	 */
	public function test_delete_callback_returns_error_on_failure() {
		$this->assert_callback_error(
			array(
				'get_post'    => $this->mock_entity,
				'delete_post' => false,
			),
			array( $this->abilities, 'delete_callback' ),
			array( 'identifier' => $this->mock_entity['ID'] ),
			'delete_failed'
		);
	}

	/**
	 * Test import_callback returns error when import fails
	 */
	public function test_import_callback_returns_error_on_failure() {
		$this->assert_callback_error(
			array( 'import_post' => false ),
			array( $this->abilities, 'import_callback' ),
			array( 'key' => 'test_key' ),
			'import_failed'
		);
	}

	/**
	 * Test trash_callback returns WP_Error for non-existent entity
	 */
	public function test_trash_callback_not_found_returns_error() {
		$this->assert_callback_error(
			array( 'get_post' => null ),
			array( $this->abilities, 'trash_callback' ),
			array( 'identifier' => 999999 ),
			'not_found'
		);
	}

	/**
	 * Test trash_callback succeeds when entity exists
	 */
	public function test_trash_callback_success() {
		$this->inject_mock_instance(
			array(
				'get_post'   => $this->mock_entity,
				'trash_post' => true,
			)
		);

		$result = $this->abilities->trash_callback( array( 'identifier' => $this->mock_entity['ID'] ) );

		$this->assertTrue( $result );
	}

	/**
	 * Test trash_callback returns error when trashing fails
	 */
	public function test_trash_callback_returns_error_on_failure() {
		$this->assert_callback_error(
			array(
				'get_post'   => $this->mock_entity,
				'trash_post' => false,
			),
			array( $this->abilities, 'trash_callback' ),
			array( 'identifier' => $this->mock_entity['ID'] ),
			'trash_failed'
		);
	}

	/**
	 * Test untrash_callback returns WP_Error for non-existent entity
	 */
	public function test_untrash_callback_not_found_returns_error() {
		$this->assert_callback_error(
			array( 'get_post' => null ),
			array( $this->abilities, 'untrash_callback' ),
			array( 'identifier' => 999999 ),
			'not_found'
		);
	}

	/**
	 * Test untrash_callback succeeds when entity exists
	 */
	public function test_untrash_callback_success() {
		$this->inject_mock_instance(
			array(
				'get_post'     => $this->mock_entity,
				'untrash_post' => true,
			)
		);

		$result = $this->abilities->untrash_callback( array( 'identifier' => $this->mock_entity['ID'] ) );

		$this->assertTrue( $result );
	}

	/**
	 * Test untrash_callback returns error when restoring fails
	 */
	public function test_untrash_callback_returns_error_on_failure() {
		$this->assert_callback_error(
			array(
				'get_post'     => $this->mock_entity,
				'untrash_post' => false,
			),
			array( $this->abilities, 'untrash_callback' ),
			array( 'identifier' => $this->mock_entity['ID'] ),
			'untrash_failed'
		);
	}

	/**
	 * Test get_callback returns entity when found
	 */
	public function test_get_callback_success() {
		$this->inject_mock_instance( array( 'get_post' => $this->mock_entity ) );

		$result = $this->abilities->get_callback( array( 'identifier' => $this->mock_entity['ID'] ) );

		$this->assertIsArray( $result );
		$this->assertEquals( $this->mock_entity['ID'], $result['ID'] );
		$this->assertEquals( $this->mock_entity['key'], $result['key'] );
	}

	/**
	 * Test list_callback returns filtered entities
	 */
	public function test_list_callback_success() {
		$entities = array(
			array(
				'ID'  => 1,
				'key' => 'tax_1',
			),
			array(
				'ID'  => 2,
				'key' => 'tax_2',
			),
		);

		$this->inject_mock_instance(
			array(
				'get_posts'    => $entities,
				'filter_posts' => $entities,
			)
		);

		$result = $this->abilities->list_callback( array() );

		$this->assertIsArray( $result );
		$this->assertCount( 2, $result );
	}
}
