<?php
/**
 * Tests for the Select field type.
 *
 * @package wordpress/secure-custom-fields
 * @group fields
 */

/**
 * Tests for acf_field_select.
 */
class Test_ACF_Field_Select extends Abstract_ACF_Field_Test {
	/**
	 * Get the field type name.
	 *
	 * @return string
	 */
	protected function get_field_type() {
		return 'select';
	}

	/**
	 * Get a base select field configuration.
	 *
	 * @param array $overrides Optional overrides.
	 * @return array
	 */
	protected function get_field( $overrides = array() ) {
		return array_merge(
			array(
				'key'           => 'field_select_test',
				'name'          => 'test_select',
				'type'          => 'select',
				'label'         => 'Test Select',
				'required'      => 0,
				'multiple'      => 0,
				'allow_null'    => 0,
				'return_format' => 'value',
				'choices'       => array(
					'red'   => 'Red',
					'green' => 'Green',
					'blue'  => 'Blue',
				),
			),
			$overrides
		);
	}


	/**
	 * Test format_value with value return format.
	 */
	public function test_format_value_value_format() {
		$field = $this->get_field( array( 'return_format' => 'value' ) );

		$result = $this->field_instance->format_value( 'red', $this->post_id, $field );

		$this->assertEquals( 'red', $result );
	}

	/**
	 * Test format_value with label return format.
	 */
	public function test_format_value_label_format() {
		$field = $this->get_field( array( 'return_format' => 'label' ) );

		$result = $this->field_instance->format_value( 'red', $this->post_id, $field );

		$this->assertEquals( 'Red', $result );
	}

	/**
	 * Test format_value with array return format.
	 */
	public function test_format_value_array_format() {
		$field = $this->get_field( array( 'return_format' => 'array' ) );

		$result = $this->field_instance->format_value( 'red', $this->post_id, $field );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'value', $result );
		$this->assertArrayHasKey( 'label', $result );
		$this->assertEquals( 'red', $result['value'] );
		$this->assertEquals( 'Red', $result['label'] );
	}

	/**
	 * Test format_value with multiple selections.
	 */
	public function test_format_value_multiple() {
		$field = $this->get_field(
			array(
				'multiple'      => 1,
				'return_format' => 'value',
			)
		);

		$result = $this->field_instance->format_value( array( 'red', 'blue' ), $this->post_id, $field );

		$this->assertIsArray( $result );
		$this->assertCount( 2, $result );
		$this->assertContains( 'red', $result );
		$this->assertContains( 'blue', $result );
	}

	/**
	 * Test format_value with multiple array format.
	 */
	public function test_format_value_multiple_array_format() {
		$field = $this->get_field(
			array(
				'multiple'      => 1,
				'return_format' => 'array',
			)
		);

		$result = $this->field_instance->format_value( array( 'red', 'blue' ), $this->post_id, $field );

		$this->assertIsArray( $result );
		$this->assertCount( 2, $result );
		$this->assertEquals( 'red', $result[0]['value'] );
		$this->assertEquals( 'blue', $result[1]['value'] );
	}

	/**
	 * Test format_value returns empty string for empty single.
	 */
	public function test_format_value_empty_single() {
		$field = $this->get_field( array( 'multiple' => 0 ) );

		$result = $this->field_instance->format_value( '', $this->post_id, $field );

		$this->assertSame( '', $result );
	}

	/**
	 * Test format_value returns empty array for empty multiple.
	 */
	public function test_format_value_empty_multiple() {
		$field = $this->get_field( array( 'multiple' => 1 ) );

		$result = $this->field_instance->format_value( array(), $this->post_id, $field );

		$this->assertIsArray( $result );
		$this->assertEmpty( $result );
	}

	/**
	 * Test format_value_for_rest returns the raw value.
	 *
	 * Note: Select doesn't override format_value_for_rest, so it inherits
	 * the base class behavior which returns the raw value unchanged.
	 * The return_format setting only affects format_value, not REST output.
	 */
	public function test_format_value_for_rest() {
		$field = $this->get_field( array( 'return_format' => 'value' ) );

		$rest_result = $this->field_instance->format_value_for_rest( 'red', $this->post_id, $field );

		// REST returns raw value, not formatted value.
		$this->assertEquals( 'red', $rest_result );
	}

	/**
	 * Test update_value with single value.
	 */
	public function test_update_value_single() {
		$field = $this->get_field();

		$result = $this->field_instance->update_value( 'red', $this->post_id, $field );

		$this->assertEquals( 'red', $result );
	}

	/**
	 * Test update_value with multiple values.
	 */
	public function test_update_value_multiple() {
		$field = $this->get_field( array( 'multiple' => 1 ) );

		$result = $this->field_instance->update_value( array( 'red', 'blue' ), $this->post_id, $field );

		$this->assertIsArray( $result );
		$this->assertCount( 2, $result );
	}

	/**
	 * Test update_value converts values to strings in multiple.
	 *
	 * Note: update_value uses array_map('strval', $value) which converts
	 * all values to strings but does not filter out empty strings.
	 */
	public function test_update_value_converts_to_strings() {
		$field = $this->get_field( array( 'multiple' => 1 ) );

		$result = $this->field_instance->update_value( array( 'red', '', 'blue' ), $this->post_id, $field );

		$this->assertIsArray( $result );
		$this->assertCount( 3, $result );
		$this->assertContains( 'red', $result );
		$this->assertContains( '', $result );
		$this->assertContains( 'blue', $result );
	}

	/**
	 * Test update_value handles a nested-array value without emitting
	 * an "Array to string conversion" warning.
	 *
	 * A crafted POST such as acf[field_key][0][]=x produces a value where an
	 * element is itself an array. update_value stringifies submitted values, and
	 * array_map( 'strval', ... ) on such input triggers a PHP warning. The field
	 * should handle this gracefully rather than emit the diagnostic.
	 *
	 * PHPUnit is configured with convertWarningsToExceptions, so an
	 * "Array to string conversion" warning would surface as a test failure.
	 */
	public function test_update_value_nested_array() {
		$field = $this->get_field( array( 'multiple' => 1 ) );

		$result = $this->field_instance->update_value( array( array( 'x' ) ), $this->post_id, $field );

		$this->assertIsArray( $result );

		// Every stored value must be a scalar string; nested arrays must not leak through.
		foreach ( $result as $stored ) {
			$this->assertIsString( $stored );
		}
	}

	/**
	 * Test get_rest_schema returns valid schema.
	 */
	public function test_get_rest_schema() {
		$field = $this->get_field();

		$schema = $this->field_instance->get_rest_schema( $field );

		$this->assertIsArray( $schema );
	}

	/**
	 * Test get_rest_schema for multiple select.
	 */
	public function test_get_rest_schema_multiple() {
		$field = $this->get_field( array( 'multiple' => 1 ) );

		$schema = $this->field_instance->get_rest_schema( $field );

		$this->assertIsArray( $schema );
		$this->assertContains( 'array', $schema['type'] );
	}

	/**
	 * Test load_value returns stored value.
	 */
	public function test_load_value() {
		$field = $this->get_field();

		$result = $this->field_instance->load_value( 'blue', $this->post_id, $field );

		$this->assertEquals( 'blue', $result );
	}

	/**
	 * Test with optgroup choices.
	 */
	public function test_optgroup_choices() {
		$field = $this->get_field(
			array(
				'choices' => array(
					'Primary Colors'   => array(
						'red'    => 'Red',
						'blue'   => 'Blue',
						'yellow' => 'Yellow',
					),
					'Secondary Colors' => array(
						'orange' => 'Orange',
						'green'  => 'Green',
						'purple' => 'Purple',
					),
				),
			)
		);

		$this->assertIsArray( $field['choices'] );
		$this->assertArrayHasKey( 'Primary Colors', $field['choices'] );
	}

	/**
	 * Test allow_null option.
	 */
	public function test_allow_null() {
		$field = $this->get_field( array( 'allow_null' => 1 ) );

		$result = $this->field_instance->format_value( '', $this->post_id, $field );

		$this->assertSame( '', $result );
	}

	/**
	 * Test created options print their stored value once encoded.
	 */
	public function test_render_field_created_options_keep_their_value() {
		$field = $this->get_field(
			array(
				'id'             => 'acf-field_select_test',
				'class'          => '',
				'name'           => 'acf[field_select_test]',
				'ui'             => 1,
				'multiple'       => 1,
				'create_options' => 1,
				'value'          => array( 'Fish & Chips' ),
			)
		);

		ob_start();
		$this->field_instance->render_field( $field );
		$html = ob_get_clean();

		$this->assertStringContainsString( '<option value="Fish &amp; Chips" selected="selected"', $html );
	}

	/**
	 * Clean up after each test.
	 */
	public function tear_down() {
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	/**
	 * Logs in an administrator, who has the SCF capability.
	 *
	 * @return void
	 */
	private function set_admin_user() {
		wp_set_current_user(
			wp_insert_user(
				array(
					'user_login' => 'select-admin-' . wp_generate_password( 6, false ),
					'user_pass'  => 'password',
					'role'       => 'administrator',
				)
			)
		);
	}

	/**
	 * Get a persisted select field for append_user_choices_to_field tests.
	 *
	 * @param array $overrides Optional field configuration overrides.
	 * @return array The field array with a real acf-field post ID.
	 */
	protected function get_persisted_field( $overrides = array() ) {
		$field       = $this->get_field( $overrides );
		$field['ID'] = wp_insert_post(
			array(
				'post_title'  => $field['label'],
				'post_name'   => $field['key'],
				'post_type'   => 'acf-field',
				'post_status' => 'publish',
			)
		);

		return $field;
	}

	/**
	 * Capture the field passed to acf_update_field via the acf/update_field filter.
	 *
	 * @param array|null $captured Set by reference to the saved field array.
	 * @return void
	 */
	protected function capture_updated_field( &$captured ) {
		add_filter(
			'acf/update_field',
			function ( $field ) use ( &$captured ) {
				$captured = $field;
				return $field;
			}
		);
	}

	/**
	 * Test append_user_choices_to_field appends new sanitized choices and saves the field.
	 */
	public function test_append_user_choices_appends_and_saves() {
		$this->set_admin_user();
		$field    = $this->get_persisted_field();
		$captured = null;
		$this->capture_updated_field( $captured );

		$this->field_instance->append_user_choices_to_field( array( 'purple', '<script>alert(1)</script>orange' ), $this->post_id, $field );

		$this->assertIsArray( $captured, 'acf_update_field should be called when a choice is appended' );
		$this->assertArrayHasKey( 'purple', $captured['choices'] );
		$this->assertArrayHasKey( 'orange', $captured['choices'], 'Appended choices should be sanitized with sanitize_text_field' );
		$this->assertArrayNotHasKey( '<script>alert(1)</script>orange', $captured['choices'] );
	}

	/**
	 * Test only users with the SCF capability append choices by default.
	 */
	public function test_append_user_choices_requires_capability_by_default() {
		wp_set_current_user( 0 );
		$field    = $this->get_persisted_field();
		$captured = null;
		$this->capture_updated_field( $captured );

		$this->field_instance->append_user_choices_to_field( array( 'purple' ), $this->post_id, $field );
		$this->assertNull( $captured, 'Choices are not appended for users without the SCF capability' );

		add_filter( 'acf/fields/allow_append_choices', '__return_true' );
		$this->field_instance->append_user_choices_to_field( array( 'purple' ), $this->post_id, $field );
		remove_filter( 'acf/fields/allow_append_choices', '__return_true' );

		$this->assertIsArray( $captured, 'The acf/fields/allow_append_choices filter can allow other users' );
		$this->assertArrayHasKey( 'purple', $captured['choices'] );
	}

	/**
	 * Test append_user_choices_to_field does not save when all values are duplicates or empty.
	 */
	public function test_append_user_choices_skips_duplicates_and_empty() {
		$field    = $this->get_persisted_field();
		$captured = null;
		$this->capture_updated_field( $captured );

		$this->field_instance->append_user_choices_to_field( array( 'red', '', '<b></b>' ), $this->post_id, $field );

		$this->assertNull( $captured, 'acf_update_field should not be called when nothing new is appended' );
	}

	/**
	 * Test the acf/fields/max_appended_choices cap stops appending new choices.
	 */
	public function test_append_user_choices_respects_max_appended_choices() {
		// The base field already has 3 choices; cap at 4 so only one more fits.
		add_filter(
			'acf/fields/max_appended_choices',
			function () {
				return 4;
			}
		);

		$this->set_admin_user();
		$field    = $this->get_persisted_field();
		$captured = null;
		$this->capture_updated_field( $captured );

		$this->field_instance->append_user_choices_to_field( array( 'purple', 'orange' ), $this->post_id, $field );

		$this->assertIsArray( $captured );
		$this->assertArrayHasKey( 'purple', $captured['choices'] );
		$this->assertArrayNotHasKey( 'orange', $captured['choices'], 'Choices beyond the max_appended_choices cap should not be appended' );
		$this->assertCount( 4, $captured['choices'] );
	}

	/**
	 * Test no choices are appended when the field is already at the cap.
	 */
	public function test_append_user_choices_at_cap_does_not_save() {
		add_filter(
			'acf/fields/max_appended_choices',
			function () {
				return 3;
			}
		);

		$field    = $this->get_persisted_field();
		$captured = null;
		$this->capture_updated_field( $captured );

		$this->field_instance->append_user_choices_to_field( array( 'purple' ), $this->post_id, $field );

		$this->assertNull( $captured, 'acf_update_field should not be called when the cap is already reached' );
	}

	/**
	 * Test get_values_not_yet_stored skips values already stored on the object, also as the
	 * browser re-submits them from the rendered form (line breaks dropped, attribute decoded).
	 */
	public function test_get_values_not_yet_stored_skips_stored_values() {
		$field = $this->get_field( array( 'multiple' => 1 ) );
		update_post_meta( $this->post_id, $field['name'], array( 'planted', "new\nline", 'a &amp; b' ) );

		$result = $this->field_instance->get_values_not_yet_stored( array( 'planted', 'newline', 'a & b', 'a &amp; b', 'purple' ), $this->post_id, $field );

		$this->assertSame( array( 'purple' ), array_values( $result ) );
	}

	/**
	 * Test get_values_not_yet_stored returns every value when nothing is stored yet.
	 */
	public function test_get_values_not_yet_stored_without_stored_value() {
		$field = $this->get_field( array( 'multiple' => 1 ) );

		$result = $this->field_instance->get_values_not_yet_stored( array( 'purple', 'orange' ), $this->post_id, $field );

		$this->assertSame( array( 'purple', 'orange' ), array_values( $result ) );
	}

	/**
	 * Test get_values_not_yet_stored skips a value stored in another Repeater row, also after a row
	 * inserted above it was saved first and shifted the value into a row that is saved later.
	 */
	public function test_get_values_not_yet_stored_skips_values_moved_between_rows() {
		$user_id = wp_insert_user(
			array(
				'user_login' => 'select_moved_rows_user',
				'user_pass'  => 'password',
				'user_email' => 'select_moved_rows@example.com',
			)
		);
		$field   = $this->get_field(
			array(
				'multiple'     => 1,
				'save_options' => 1,
			)
		);
		$row     = static function ( $i ) use ( $field ) {
			return array_merge( $field, array( 'name' => "rows_{$i}_{$field['name']}" ) );
		};

		foreach ( array( array( 'planted' ), array( 'other' ) ) as $i => $stored ) {
			update_user_meta( $user_id, "rows_{$i}_{$field['name']}", $stored );
			update_user_meta( $user_id, "_rows_{$i}_{$field['name']}", $field['key'] );
		}

		// The test datastore can't list all of an object's meta, so list the rows' meta for acf_get_meta().
		$load_meta = static function ( $meta ) use ( $user_id, $field ) {
			$meta = array();
			foreach ( array( 0, 1 ) as $i ) {
				$meta[ "rows_{$i}_{$field['name']}" ]  = get_user_meta( $user_id, "rows_{$i}_{$field['name']}", true );
				$meta[ "_rows_{$i}_{$field['name']}" ] = $field['key'];
			}
			return $meta;
		};
		add_filter( 'acf/pre_load_meta', $load_meta );

		// A new first row is saved without being compared (its value is an existing choice), then the
		// row that held the first row's value before is compared.
		$result = _acf_save_submitted_values(
			function () use ( $row, $field, $user_id ) {
				apply_filters( 'acf/pre_update_value', null, array( 'red' ), "user_{$user_id}", $row( 0 ) );
				update_user_meta( $user_id, "rows_0_{$field['name']}", array( 'red' ) );
				return $this->field_instance->get_values_not_yet_stored( array( 'planted', 'purple' ), "user_{$user_id}", $row( 1 ) );
			}
		);

		remove_filter( 'acf/pre_load_meta', $load_meta );
		wp_delete_user( $user_id );

		$this->assertSame( array( 'purple' ), array_values( $result ), 'A value stored in another row should not count as new' );
	}

	/**
	 * Test update_value with save_options only persists values added by the current user,
	 * not values already stored on the object which the edit form re-submits.
	 */
	public function test_update_value_save_options_skips_stored_values() {
		$admin_id = wp_insert_user(
			array(
				'user_login' => 'select_admin_user',
				'user_pass'  => 'password',
				'user_email' => 'select_admin@example.com',
				'role'       => 'administrator',
			)
		);
		wp_set_current_user( $admin_id );

		$field = $this->get_persisted_field(
			array(
				'multiple'       => 1,
				'create_options' => 1,
				'save_options'   => 1,
			)
		);
		// update_value reloads the raw field by ID; serve it from the store, as WorDBless stores post_content slashed.
		acf_get_store( 'fields' )->set( $field['key'], $field )->alias( $field['key'], $field['ID'], $field['name'] );
		update_post_meta( $this->post_id, $field['name'], array( 'red', 'planted' ) );

		$captured = null;
		$this->capture_updated_field( $captured );

		$result = $this->field_instance->update_value( array( 'red', 'planted', 'purple' ), $this->post_id, $field );

		wp_set_current_user( 0 );

		$this->assertSame( array( 'red', 'planted', 'purple' ), $result, 'The submitted value should still be saved as-is' );
		$this->assertIsArray( $captured, 'A value added by the current user should be appended' );
		$this->assertArrayHasKey( 'purple', $captured['choices'] );
		$this->assertArrayNotHasKey( 'planted', $captured['choices'], 'A value already stored on the object should not be appended' );
	}
}
