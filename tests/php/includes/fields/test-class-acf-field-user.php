<?php
/**
 * Tests for the User field type.
 *
 * @package wordpress/secure-custom-fields
 * @group fields
 */

/**
 * Tests for acf_field_user.
 */
class Test_ACF_Field_User extends Abstract_ACF_Field_Test {
	/**
	 * Get the field type name.
	 *
	 * @return string
	 */
	protected function get_field_type() {
		return 'user';
	}

	/**
	 * Get a base user field configuration.
	 *
	 * @param array $overrides Optional overrides.
	 * @return array
	 */
	protected function get_field( $overrides = array() ) {
		return array_merge(
			array(
				'key'           => 'field_user_test',
				'name'          => 'test_user',
				'type'          => 'user',
				'label'         => 'Test User',
				'required'      => 0,
				'multiple'      => 0,
				'return_format' => 'array',
				'role'          => array(),
				'allow_null'    => 0,
			),
			$overrides
		);
	}

	/**
	 * Test format_value returns false for empty multiple.
	 */
	public function test_format_value_empty_multiple() {
		$field = $this->get_field( array( 'multiple' => 1 ) );

		$result = $this->field_instance->format_value( array(), $this->post_id, $field );

		$this->assertFalse( $result );
	}

	/**
	 * Test format_value handles null input.
	 */
	public function test_format_value_handles_null() {
		$field = $this->get_field( array( 'multiple' => 0 ) );

		$result = $this->field_instance->format_value( null, $this->post_id, $field );

		$this->assertFalse( $result );
	}

	/**
	 * Test format_value handles empty string.
	 */
	public function test_format_value_handles_empty_string() {
		$field = $this->get_field( array( 'multiple' => 0 ) );

		$result = $this->field_instance->format_value( '', $this->post_id, $field );

		$this->assertFalse( $result );
	}

	/**
	 * Test update_value with single user ID.
	 */
	public function test_update_value_single() {
		$field   = $this->get_field( array( 'multiple' => 0 ) );
		$user_id = 42;

		$result = $this->field_instance->update_value( $user_id, $this->post_id, $field );

		$this->assertEquals( $user_id, $result );
	}

	/**
	 * Test update_value with multiple user IDs.
	 */
	public function test_update_value_multiple() {
		$field    = $this->get_field( array( 'multiple' => 1 ) );
		$user_ids = array( 1, 2, 3 );

		$result = $this->field_instance->update_value( $user_ids, $this->post_id, $field );

		$this->assertIsArray( $result );
		$this->assertCount( 3, $result );
	}

	/**
	 * Test update_value returns empty string for empty input.
	 */
	public function test_update_value_empty() {
		$field = $this->get_field( array( 'multiple' => 0 ) );

		$result = $this->field_instance->update_value( '', $this->post_id, $field );

		$this->assertEquals( '', $result );
	}

	/**
	 * Test get_rest_schema for single user.
	 */
	public function test_get_rest_schema_single() {
		$field = $this->get_field( array( 'multiple' => 0 ) );

		$schema = $this->field_instance->get_rest_schema( $field );

		$this->assertIsArray( $schema );
	}

	/**
	 * Test get_rest_schema for multiple users.
	 */
	public function test_get_rest_schema_multiple() {
		$field = $this->get_field( array( 'multiple' => 1 ) );

		$schema = $this->field_instance->get_rest_schema( $field );

		$this->assertIsArray( $schema );
		$this->assertContains( 'array', $schema['type'] );
	}

	/**
	 * Test get_rest_schema includes null type for allow_null.
	 */
	public function test_get_rest_schema_allow_null() {
		$field = $this->get_field(
			array(
				'multiple'   => 0,
				'allow_null' => 1,
			)
		);

		$schema = $this->field_instance->get_rest_schema( $field );

		$this->assertIsArray( $schema );
		$this->assertContains( 'null', $schema['type'] );
	}

	/**
	 * Test format_value_for_rest returns user ID.
	 */
	public function test_format_value_for_rest_returns_id() {
		$field   = $this->get_field( array( 'multiple' => 0 ) );
		$user_id = 42;

		$result = $this->field_instance->format_value_for_rest( $user_id, $this->post_id, $field );

		$this->assertEquals( $user_id, $result );
	}

	/**
	 * Test format_value_for_rest returns array of IDs for multiple.
	 */
	public function test_format_value_for_rest_multiple() {
		$field    = $this->get_field( array( 'multiple' => 1 ) );
		$user_ids = array( 1, 2, 3 );

		$result = $this->field_instance->format_value_for_rest( $user_ids, $this->post_id, $field );

		$this->assertEquals( $user_ids, $result );
	}

	/**
	 * Inserts a user with the given role and returns its ID.
	 *
	 * @param string $role The role.
	 * @return integer
	 */
	private function insert_user( $role ) {
		$login = $role . '_' . uniqid();
		return wp_insert_user(
			array(
				'user_login' => $login,
				'user_pass'  => 'password',
				'user_email' => $login . '@example.com',
				'role'       => $role,
			)
		);
	}

	/**
	 * Renders the field as a user with the given role.
	 *
	 * WP_User_Query runs no real SQL under WorDBless, so the lookup is answered through 'users_pre_query'
	 * with the stored users, honouring its 'include' and 'role__in' query vars as the database would.
	 *
	 * @param string $role  The role of the current user.
	 * @param array  $field The field settings.
	 * @return string The rendered HTML.
	 */
	private function render_as( $role, $field ) {
		wp_set_current_user( $this->insert_user( $role ) );

		$lookup = function ( $results, $query ) {
			$users = array();
			foreach ( (array) $query->query_vars['include'] as $id ) {
				$user = get_userdata( $id );
				if ( $user && ( empty( $query->query_vars['role__in'] ) || array_intersect( $user->roles, $query->query_vars['role__in'] ) ) ) {
					// WP_User_Query turns the IDs into users itself.
					$users[] = $user->ID;
				}
			}
			return $users;
		};
		add_filter( 'users_pre_query', $lookup, 10, 2 );

		ob_start();
		$this->field_instance->render_field( $field );
		$html = ob_get_clean();

		remove_filter( 'users_pre_query', $lookup, 10 );
		wp_set_current_user( 0 );

		return $html;
	}

	/**
	 * Test render_field keeps a stored user outside the field's roles as an option, so the next save keeps the value.
	 */
	public function test_render_field_keeps_stored_user_outside_roles() {
		$editor_id = $this->insert_user( 'editor' );
		$field     = $this->get_field(
			array(
				'role'  => array( 'author' ),
				'value' => array( $editor_id ),
			)
		);

		$this->assertStringContainsString( 'value="' . $editor_id . '"', $this->render_as( 'subscriber', $field ) );
	}

	/**
	 * Test render_field does not show the login or name of a stored user outside the field's roles to users who cannot list users.
	 */
	public function test_render_field_hides_details_of_user_outside_roles() {
		$editor_id = $this->insert_user( 'editor' );
		$editor    = get_userdata( $editor_id );
		$field     = $this->get_field(
			array(
				'role'  => array( 'author' ),
				'value' => array( $editor_id ),
			)
		);

		$html = $this->render_as( 'subscriber', $field );
		$this->assertStringNotContainsString( $editor->user_login, $html );
		$this->assertStringContainsString( acf_get_restricted_post_title(), $html );

		$this->assertStringContainsString( $editor->user_login, $this->render_as( 'administrator', $field ) );
	}

	/**
	 * Test render_field shows a stored user with one of the field's roles as usual.
	 */
	public function test_render_field_shows_user_within_roles() {
		$author_id = $this->insert_user( 'author' );
		$field     = $this->get_field(
			array(
				'role'  => array( 'author' ),
				'value' => array( $author_id ),
			)
		);

		$this->assertStringContainsString( get_userdata( $author_id )->user_login, $this->render_as( 'subscriber', $field ) );
	}
}
