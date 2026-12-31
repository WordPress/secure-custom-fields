<?php
/**
 * Tests that registration only validates the fields the register form accepts.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

acf_include( 'includes/forms/form-user.php' );

/**
 * Class Test_Form_User_Registration_Validation
 *
 * @group forms
 * @group security
 */
class Test_Form_User_Registration_Validation extends BaseTestCase {

	/**
	 * ID of a required field stored in the database, outside the register form.
	 *
	 * @var integer
	 */
	private $foreign_id;

	/**
	 * Sets up a register form group, and required fields outside it.
	 */
	public function set_up() {
		parent::set_up();

		acf_reset_local();
		acf_enable_local();
		$this->reset_state();
		$this->ensure_types();

		$this->add_group( 'group_foreign', 'edit', array( $this->get_text_field( 'field_foreign' ) ) );
		$this->add_group(
			'group_register',
			'register',
			array(
				$this->get_text_field( 'field_register' ),
				array(
					'key'        => 'field_group',
					'name'       => 'group',
					'label'      => 'field_group',
					'type'       => 'group',
					'sub_fields' => array( $this->get_text_field( 'field_group_sub' ) ),
				),
				array(
					'key'        => 'field_repeater',
					'name'       => 'repeater',
					'label'      => 'field_repeater',
					'type'       => 'repeater',
					'sub_fields' => array( $this->get_text_field( 'field_repeater_sub' ) ),
				),
				array(
					'key'     => 'field_clone',
					'name'    => 'clone',
					'label'   => 'field_clone',
					'type'    => 'clone',
					'display' => 'seamless',
					'clone'   => array( 'field_foreign' ),
				),
			)
		);

		// WorDBless stores the slashed data it receives, which can't be unserialized.
		add_filter( 'wp_insert_post_data', 'wp_unslash', 9 );
		$stored           = acf_update_field( $this->get_text_field( 'field_stored' ) );
		$this->foreign_id = $stored['ID'];
		remove_filter( 'wp_insert_post_data', 'wp_unslash', 9 );
	}

	/**
	 * Removes local fields, request data and filters.
	 */
	public function tear_down() {
		remove_all_filters( 'acf/form/user/allowed_field_keys' );
		wp_delete_post( $this->foreign_id, true );
		acf_reset_local();
		acf_enable_local();
		$this->reset_state();
		wp_set_current_user( 0 );

		parent::tear_down();
	}

	/**
	 * A field outside the register form isn't validated, whether it is sent by key, name or ID.
	 *
	 * @dataProvider data_foreign_identifiers
	 *
	 * @param string $type The kind of identifier.
	 */
	public function test_registration_ignores_fields_outside_the_form( $type ) {
		$identifiers = array(
			'key'  => 'field_foreign',
			'name' => 'foreign',
			'ID'   => $this->foreign_id,
		);
		$identifier  = $identifiers[ $type ];

		// The identifier resolves to a required field, so an empty value would be an error.
		$this->assertSame( 1, acf_get_field( $identifier )['required'] );

		$this->assertSame( array(), $this->register( array( $identifier => '' ) ) );
	}

	/**
	 * Returns the identifiers acf_get_field() accepts.
	 *
	 * @return array
	 */
	public function data_foreign_identifiers() {
		return array(
			'key'  => array( 'key' ),
			'name' => array( 'name' ),
			'ID'   => array( 'ID' ),
		);
	}

	/**
	 * The register form's own fields and their sub fields still stop the registration.
	 *
	 * @dataProvider data_register_fields
	 *
	 * @param array  $values The submitted values.
	 * @param string $code   The expected error code.
	 */
	public function test_registration_validates_its_own_fields( $values, $code ) {
		$this->assertSame( array( $code ), $this->register( $values ) );
	}

	/**
	 * Returns invalid values for the register form's fields.
	 *
	 * @return array
	 */
	public function data_register_fields() {
		return array(
			'required field'     => array( array( 'field_register' => '' ), 'acf-field_register' ),
			'group sub field'    => array( array( 'field_group' => array( 'field_group_sub' => '' ) ), 'acf-field_group-field_group_sub' ),
			'repeater sub field' => array( array( 'field_repeater' => array( 'row-0' => array( 'field_repeater_sub' => '' ) ) ), 'acf-field_repeater-row-0-field_repeater_sub' ),
			'cloned field'       => array( array( 'field_clone' => array( 'field_clone_field_foreign' => '' ) ), 'acf-field_clone-field_clone_field_foreign' ),
		);
	}

	/**
	 * Valid values for the form's own fields reach the save unchanged.
	 */
	public function test_registration_keeps_valid_values() {
		$values = array(
			'field_register' => 'phone',
			'field_group'    => array( 'field_group_sub' => 'sub' ),
			'field_clone'    => array( 'field_clone_field_foreign' => 'cloned' ),
		);

		$this->assertSame( array(), $this->register( $values ) );
		$this->assertSame( $values, $_POST['acf'] ); // phpcs:ignore WordPress.Security -- Test reads the request it built.
	}

	/**
	 * A field added to the form by hand is validated once the filter allows it.
	 */
	public function test_registration_validates_fields_allowed_by_the_filter() {
		$received = null;
		add_filter(
			'acf/form/user/allowed_field_keys',
			function ( $keys, $user_id ) use ( &$received ) {
				$received = $user_id;
				$keys[]   = 'field_foreign';
				return $keys;
			},
			10,
			2
		);

		$this->assertSame( array( 'acf-field_foreign' ), $this->register( array( 'field_foreign' => '' ) ) );
		$this->assertSame( 0, $received );
	}

	/**
	 * Submits the register form without a nonce, as anyone can.
	 *
	 * @param array $values The submitted values.
	 * @return array The error codes.
	 */
	private function register( $values ) {
		$_POST['acf'] = $values;

		return ( new ACF_Form_User() )->filter_registration_errors( new WP_Error(), 'visitor', 'visitor@example.com' )->get_error_codes();
	}

	/**
	 * Returns a required text field.
	 *
	 * @param string $key The field key.
	 * @return array
	 */
	private function get_text_field( $key ) {
		return array(
			'key'      => $key,
			'name'     => substr( $key, 6 ),
			'label'    => $key,
			'type'     => 'text',
			'required' => 1,
		);
	}

	/**
	 * Registers a local field group for a user form.
	 *
	 * @param string $key       The field group key.
	 * @param string $user_form The user form.
	 * @param array  $fields    The fields.
	 */
	private function add_group( $key, $user_form, $fields ) {
		acf_add_local_field_group(
			array(
				'key'      => $key,
				'title'    => $key,
				'fields'   => $fields,
				'location' => array(
					array(
						array(
							'param'    => 'user_form',
							'operator' => '==',
							'value'    => $user_form,
						),
					),
				),
			)
		);
	}

	/**
	 * Registers the field types, location and filter the fixtures need, as WorDBless can drop their hooks.
	 */
	private function ensure_types() {
		$field_types = array(
			'text'     => 'acf_field_text',
			'group'    => 'acf_field__group',
			'repeater' => 'acf_field_repeater',
			'clone'    => 'acf_field_clone',
		);

		acf_include( 'includes/fields/class-acf-field-text.php' );
		acf_include( 'includes/fields/class-acf-field-group.php' );
		acf_include( 'includes/fields/class-acf-repeater-table.php' );
		acf_include( 'includes/fields/class-acf-field-repeater.php' );
		acf_include( 'includes/fields/class-acf-field-clone.php' );

		foreach ( $field_types as $type => $class_name ) {
			$instance = acf_get_field_type( $type );

			if ( ! $instance || ! has_filter( "acf/validate_value/type={$type}", array( $instance, 'validate_value' ) ) ) {
				acf_register_field_type( $class_name );
			}
		}

		acf_include( 'includes/locations/class-acf-location-user-form.php' );
		if ( ! acf_get_location_type( 'user_form' ) ) {
			acf_register_location_type( 'ACF_Location_User_Form' );
		}

		if ( ! has_filter( 'acf/load_field_groups', '_acf_apply_get_local_internal_posts' ) ) {
			add_filter( 'acf/load_field_groups', '_acf_apply_get_local_internal_posts', 20, 2 );
		}

		if ( ! has_action( 'acf/validate_save_post', array( acf()->validation, 'acf_validate_save_post' ) ) ) {
			add_action( 'acf/validate_save_post', array( acf()->validation, 'acf_validate_save_post' ), 5 );
		}
	}

	/**
	 * Resets the request, the validation errors and the stores.
	 */
	private function reset_state() {
		$_POST    = array();
		$_FILES   = array();
		$_REQUEST = array();

		acf_reset_validation_errors();
		foreach ( array( 'local-empty', 'fields', 'field-groups', 'values', 'form' ) as $store_name ) {
			acf_get_store( $store_name )->reset();
		}
	}
}
