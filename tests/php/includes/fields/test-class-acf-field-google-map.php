<?php
/**
 * Tests for the Google Map field type.
 *
 * @package wordpress/secure-custom-fields
 * @group fields
 */

/**
 * Tests for acf_field_google_map.
 */
class Test_ACF_Field_Google_Map extends Abstract_ACF_Field_Test {
	/**
	 * Get the field type name.
	 *
	 * @return string
	 */
	protected function get_field_type() {
		return 'google_map';
	}

	/**
	 * Google Map field instance.
	 *
	 * @var acf_field_google_map
	 */
	protected $field_instance;

	/**
	 * Get a base google map field configuration.
	 *
	 * @param array $overrides Optional overrides.
	 * @return array
	 */
	protected function get_field( $overrides = array() ) {
		return array_merge(
			array(
				'key'        => 'field_google_map_test',
				'name'       => 'test_google_map',
				'type'       => 'google_map',
				'label'      => 'Test Google Map',
				'required'   => 0,
				'center_lat' => '',
				'center_lng' => '',
				'zoom'       => '',
				'height'     => '',
			),
			$overrides
		);
	}

	/**
	 * Get sample location data.
	 *
	 * @return array
	 */
	protected function get_sample_location() {
		return array(
			'address'       => '123 Main Street, New York, NY',
			'lat'           => 40.7128,
			'lng'           => -74.0060,
			'zoom'          => 14,
			'place_id'      => 'ChIJOwg_06VPwokRYv534QaPC8g',
			'street_name'   => 'Main Street',
			'city'          => 'New York',
			'state'         => 'New York',
			'country'       => 'United States',
			'country_short' => 'US',
		);
	}

	/**
	 * Test format_value_for_rest returns location data.
	 */
	public function test_format_value_for_rest() {
		$field    = $this->get_field();
		$location = $this->get_sample_location();

		$result = $this->field_instance->format_value_for_rest( $location, $this->post_id, $field );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'lat', $result );
		$this->assertArrayHasKey( 'lng', $result );
	}

	/**
	 * Test update_value stores location.
	 */
	public function test_update_value() {
		$field    = $this->get_field();
		$location = $this->get_sample_location();

		$result = $this->field_instance->update_value( $location, $this->post_id, $field );

		$this->assertIsArray( $result );
		$this->assertEquals( 40.7128, $result['lat'] );
	}

	/**
	 * Test update_value with empty returns empty.
	 */
	public function test_update_value_empty() {
		$field = $this->get_field();

		$result = $this->field_instance->update_value( '', $this->post_id, $field );

		$this->assertEquals( '', $result );
	}

	/**
	 * Test update_value filters markup hidden behind JSON escapes, and keeps the number types.
	 */
	public function test_update_value_filters_decoded_markup() {
		wp_set_current_user( 0 );
		$location = array_merge( $this->get_sample_location(), array( 'city' => '<img src="x" onerror="alert(1)">' ) );
		$json     = wp_json_encode( $location, JSON_HEX_TAG );

		$result = $this->field_instance->update_value( wp_slash( $json ), $this->post_id, $this->get_field() );

		$this->assertStringNotContainsString( '<', $json );
		$this->assertSame( '<img src="x">', $result['city'] );
		$this->assertSame( 40.7128, $result['lat'] );
		$this->assertSame( 14, $result['zoom'] );
	}

	/**
	 * Test update_value filters decoded markup when the current user can save unfiltered HTML, as they may
	 * be viewing or saving a block that someone else wrote.
	 */
	public function test_update_value_filters_decoded_markup_for_users_with_unfiltered_html() {
		add_filter( 'acf/allow_unfiltered_html', '__return_true' );
		$location = array_merge( $this->get_sample_location(), array( 'city' => '<img src="x" onerror="alert(1)">' ) );
		$json     = wp_json_encode( $location, JSON_HEX_TAG );

		$result = $this->field_instance->update_value( wp_slash( $json ), $this->post_id, $this->get_field() );
		remove_filter( 'acf/allow_unfiltered_html', '__return_true' );

		$this->assertSame( '<img src="x">', $result['city'] );
	}

	/**
	 * Test update_value keeps a location without markup exactly as sent.
	 *
	 * @dataProvider data_unfiltered_html
	 *
	 * @param bool $unfiltered_html Whether the user can save unfiltered HTML.
	 */
	public function test_update_value_keeps_plain_text( $unfiltered_html ) {
		$callback = $unfiltered_html ? '__return_true' : '__return_false';
		add_filter( 'acf/allow_unfiltered_html', $callback );
		$location = array(
			'address'   => 'C/ "Peña" & O\'Brien 3, Köln',
			'lat'       => 40.7128,
			'lng'       => -74,
			'zoom'      => 14,
			'post_code' => '08001',
			'state'     => '',
		);

		$result = $this->field_instance->update_value( wp_slash( wp_json_encode( $location ) ), $this->post_id, $this->get_field() );
		remove_filter( 'acf/allow_unfiltered_html', $callback );

		$this->assertSame( $location, $result );
	}

	/**
	 * Data provider for test_update_value_keeps_plain_text.
	 *
	 * @return array
	 */
	public function data_unfiltered_html() {
		return array(
			'with unfiltered_html'    => array( true ),
			'without unfiltered_html' => array( false ),
		);
	}

	/**
	 * Test get_rest_schema returns valid schema.
	 *
	 * Note: Google Map schema type may be an array containing multiple types
	 * (e.g., ['object', 'null']) to allow null values.
	 */
	public function test_get_rest_schema() {
		$field = $this->get_field();

		$schema = $this->field_instance->get_rest_schema( $field );

		$this->assertIsArray( $schema );
		// Schema type may be 'object' or an array containing 'object'.
		if ( is_array( $schema['type'] ) ) {
			$this->assertContains( 'object', $schema['type'] );
		} else {
			$this->assertEquals( 'object', $schema['type'] );
		}
	}

	/**
	 * Test load_value returns stored value.
	 */
	public function test_load_value() {
		$field    = $this->get_field();
		$location = $this->get_sample_location();

		$result = $this->field_instance->load_value( $location, $this->post_id, $field );

		$this->assertIsArray( $result );
	}

	/**
	 * Test load_value doesn't URL-decode a string, which block data can hold, into markup.
	 */
	public function test_load_value_ignores_strings() {
		$value = 'city=' . rawurlencode( '<img src="x" onerror="alert(1)">' );

		$this->assertFalse( $this->field_instance->load_value( $value, $this->post_id, $this->get_field() ) );
	}

	/**
	 * Test center_lat and center_lng options.
	 */
	public function test_center_options() {
		$field = $this->get_field(
			array(
				'center_lat' => '51.5074',
				'center_lng' => '-0.1278',
			)
		);

		$this->assertEquals( '51.5074', $field['center_lat'] );
		$this->assertEquals( '-0.1278', $field['center_lng'] );
	}

	/**
	 * Test zoom option.
	 */
	public function test_zoom_option() {
		$field = $this->get_field( array( 'zoom' => 15 ) );

		$this->assertEquals( 15, $field['zoom'] );
	}

	/**
	 * Test height option.
	 */
	public function test_height_option() {
		$field = $this->get_field( array( 'height' => 400 ) );

		$this->assertEquals( 400, $field['height'] );
	}
}
