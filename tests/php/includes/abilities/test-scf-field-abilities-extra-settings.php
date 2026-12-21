<?php
/**
 * Tests field ability schemas with settings added by other plugins
 *
 * Plugins can add their own settings to any field through
 * `acf/render_field_settings`, and those settings are saved with the field.
 * The output schemas of the field abilities must accept them, while the input
 * schemas keep rejecting unknown properties.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

// Load mock Abilities API functions before loading the class.
require_once __DIR__ . '/abilities-api-mocks.php';

// Load SCF_Field_Manager adapter class.
require_once dirname( __DIR__, 4 ) . '/includes/post-types/class-scf-field-manager.php';

// Load abilities class for testing.
require_once dirname( __DIR__, 4 ) . '/includes/abilities/class-scf-field-abilities.php';

/**
 * Tests field ability schemas with settings added by other plugins
 */
class Test_SCF_Field_Abilities_Extra_Settings extends BaseTestCase {

	use SCF_Abilities_API_Test;

	/**
	 * A setting another plugin adds to every field (WPML's, from #621).
	 */
	const EXTRA_SETTING = 'wpml_cf_preferences';

	/**
	 * Abilities whose output is a single field with internal properties.
	 */
	const SINGLE_FIELD_OUTPUT_ABILITIES = array(
		'scf/get-field',
		'scf/create-field',
		'scf/update-field',
		'scf/duplicate-field',
		'scf/import-field',
	);

	/**
	 * Instance of SCF_Field_Abilities for testing
	 *
	 * @var SCF_Field_Abilities
	 */
	private $abilities;

	/**
	 * Database-backed text field in its runtime shape
	 *
	 * @var array
	 */
	private $text_field;

	/**
	 * IDs of posts created during the test, deleted in tearDown
	 *
	 * @var array
	 */
	private $cleanup_post_ids = array();

	/**
	 * Setup test fixtures
	 */
	public function setUp(): void {
		parent::setUp();

		acf_get_store( 'fields' )->reset();
		acf_get_store( 'field-groups' )->reset();

		$this->abilities = new SCF_Field_Abilities();

		$suffix      = uniqid();
		$field_group = acf_update_field_group(
			array(
				'key'    => 'group_extra_settings_' . $suffix,
				'title'  => 'Extra Settings Group',
				'active' => true,
			)
		);

		$field = acf_update_field(
			array(
				'key'    => 'field_extra_settings_' . $suffix,
				'label'  => 'Text Field',
				'name'   => 'extra_settings_text_' . $suffix,
				'type'   => 'text',
				'parent' => $field_group['ID'],
			)
		);

		$this->cleanup_post_ids[] = $field_group['ID'];
		$this->cleanup_post_ids[] = $field['ID'];

		acf_get_store( 'fields' )->reset();
		$this->text_field = acf_get_field( $field['ID'] );

		// WorDBless does not round-trip serialized post_content, which leaves a
		// `0 => false` entry that real WordPress never produces.
		unset( $this->text_field[0] );
	}

	/**
	 * Teardown test fixtures
	 */
	public function tearDown(): void {
		foreach ( $this->cleanup_post_ids as $post_id ) {
			wp_delete_post( $post_id, true );
		}
		$this->cleanup_post_ids = array();

		acf_get_store( 'fields' )->reset();
		acf_get_store( 'field-groups' )->reset();

		parent::tearDown();
	}

	/**
	 * Gets the registered field abilities.
	 *
	 * @return array Ability definitions keyed by ability name.
	 */
	private function get_registered_abilities() {
		global $mock_registered_abilities;
		$mock_registered_abilities = array();

		$this->abilities->register_abilities();

		return $mock_registered_abilities;
	}

	/**
	 * Validates data against a schema with the same JSON Schema library the
	 * in-repo validator (SCF_JSON_Schema_Validator) uses.
	 *
	 * @param mixed $data   The data to validate.
	 * @param array $schema The schema (associative array form).
	 * @return JsonSchema\Validator The validator after running validation.
	 */
	private function validate_against_schema( $data, array $schema ) {
		$validator = new JsonSchema\Validator();
		$validator->validate(
			json_decode( wp_json_encode( $data ) ),
			json_decode( wp_json_encode( $schema ) )
		);
		return $validator;
	}

	/**
	 * Asserts that the data is valid against the schema.
	 *
	 * @param mixed  $data    The data to validate.
	 * @param array  $schema  The schema.
	 * @param string $message The failure message.
	 */
	private function assertValidAgainstSchema( $data, array $schema, $message ) {
		$validator = $this->validate_against_schema( $data, $schema );
		$this->assertTrue(
			$validator->isValid(),
			$message . ' Errors: ' . wp_json_encode( $validator->getErrors() )
		);
	}

	/**
	 * Gets the text field with a setting added by another plugin.
	 *
	 * @return array
	 */
	private function get_text_field_with_extra_setting() {
		$field                        = $this->text_field;
		$field[ self::EXTRA_SETTING ] = 1;
		return $field;
	}

	/**
	 * A field with a setting from another plugin does not invalidate the
	 * whole scf/list-fields output.
	 */
	public function test_list_output_accepts_a_setting_added_by_another_plugin() {
		$abilities = $this->get_registered_abilities();
		$output    = array( $this->text_field, $this->get_text_field_with_extra_setting() );

		$this->assertValidAgainstSchema(
			$output,
			$abilities['scf/list-fields']['output_schema'],
			'The list output should accept a field with a setting added by another plugin.'
		);
	}

	/**
	 * Abilities that return one field accept a setting from another plugin.
	 */
	public function test_single_field_outputs_accept_a_setting_added_by_another_plugin() {
		$abilities = $this->get_registered_abilities();
		$field     = $this->get_text_field_with_extra_setting();

		foreach ( self::SINGLE_FIELD_OUTPUT_ABILITIES as $ability_name ) {
			$this->assertArrayHasKey( $ability_name, $abilities );
			$this->assertValidAgainstSchema(
				$field,
				$abilities[ $ability_name ]['output_schema'],
				"The {$ability_name} output should accept a setting added by another plugin."
			);
		}
	}

	/**
	 * The Abilities API checks every output with core's schema validator,
	 * which raises a notice for each property without a valid `type`.
	 */
	public function test_outputs_pass_core_schema_validation_without_notices() {
		$abilities = $this->get_registered_abilities();
		$notices   = array();

		add_filter( 'doing_it_wrong_trigger_error', '__return_false' );
		add_action(
			'doing_it_wrong_run',
			function ( $function_name, $message ) use ( &$notices ) {
				$notices[] = $message;
			},
			10,
			2
		);

		$this->assertTrue(
			rest_validate_value_from_schema( array( $this->text_field ), $abilities['scf/list-fields']['output_schema'], 'output' )
		);
		foreach ( self::SINGLE_FIELD_OUTPUT_ABILITIES as $ability_name ) {
			$this->assertTrue(
				rest_validate_value_from_schema( $this->text_field, $abilities[ $ability_name ]['output_schema'], 'output' ),
				$ability_name
			);
		}

		$this->assertSame( array(), $notices );
	}

	/**
	 * The scf/export-field output keeps a setting from another plugin.
	 */
	public function test_export_output_accepts_a_setting_added_by_another_plugin() {
		$abilities = $this->get_registered_abilities();
		$manager   = new SCF_Field_Manager();
		$export    = $manager->prepare_post_for_export( $this->get_text_field_with_extra_setting() );

		$this->assertArrayHasKey( self::EXTRA_SETTING, $export, 'Export should keep the setting.' );
		$this->assertValidAgainstSchema(
			$export,
			$abilities['scf/export-field']['output_schema'],
			'The export output should accept a setting added by another plugin.'
		);
	}

	/**
	 * Known settings are still validated in the output schemas.
	 */
	public function test_output_still_validates_known_settings() {
		$abilities      = $this->get_registered_abilities();
		$field          = $this->get_text_field_with_extra_setting();
		$field['label'] = '';

		$validator = $this->validate_against_schema(
			array( $field ),
			$abilities['scf/list-fields']['output_schema']
		);

		$this->assertFalse(
			$validator->isValid(),
			'An empty label should still fail the list output schema.'
		);
	}

	/**
	 * The input schemas keep rejecting unknown settings, so typos in input
	 * are still reported.
	 */
	public function test_input_schemas_still_reject_unknown_settings() {
		$abilities = $this->get_registered_abilities();
		$input     = array(
			'key'    => 'field_extra_settings_input',
			'label'  => 'Text Field',
			'name'   => 'extra_settings_input',
			'type'   => 'text',
			'parent' => 'group_extra_settings_input',
		);

		foreach ( array( 'scf/create-field', 'scf/import-field' ) as $ability_name ) {
			$schema = $abilities[ $ability_name ]['input_schema'];

			$this->assertValidAgainstSchema(
				$input,
				$schema,
				"The {$ability_name} input should accept a valid field."
			);

			$input_with_extra                        = $input;
			$input_with_extra[ self::EXTRA_SETTING ] = 1;

			$this->assertFalse(
				$this->validate_against_schema( $input_with_extra, $schema )->isValid(),
				"The {$ability_name} input should still reject an unknown setting."
			);
		}
	}
}
