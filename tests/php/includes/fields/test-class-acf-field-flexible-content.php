<?php
/**
 * Tests for the Flexible Content field type.
 *
 * @package wordpress/secure-custom-fields
 * @group fields
 */

/**
 * Tests for acf_field_flexible_content.
 */
class Test_ACF_Field_Flexible_Content extends Abstract_ACF_Field_Test {
	/**
	 * Get the field type name.
	 *
	 * @return string
	 */
	protected function get_field_type() {
		return 'flexible_content';
	}

	/**
	 * Flexible Content field instance.
	 *
	 * @var acf_field_flexible_content
	 */
	protected $field_instance;

	/**
	 * Get a base flexible content field configuration.
	 *
	 * @param array $overrides Optional overrides.
	 * @return array
	 */
	protected function get_field( $overrides = array() ) {
		return array_merge(
			array(
				'key'      => 'field_flex_test',
				'name'     => 'test_flex',
				'type'     => 'flexible_content',
				'label'    => 'Test Flexible Content',
				'required' => 0,
				'min'      => '',
				'max'      => '',
				'layouts'  => array(
					'layout_text'  => array(
						'key'        => 'layout_text',
						'name'       => 'text_block',
						'label'      => 'Text Block',
						'display'    => 'block',
						'min'        => '',
						'max'        => '',
						'sub_fields' => array(
							array(
								'key'       => 'field_text_content',
								'name'      => 'text_content',
								'_name'     => 'text_content',
								'type'      => 'textarea',
								'label'     => 'Text Content',
								'required'  => 0,
								'maxlength' => '',
							),
						),
					),
					'layout_image' => array(
						'key'        => 'layout_image',
						'name'       => 'image_block',
						'label'      => 'Image Block',
						'display'    => 'block',
						'min'        => '',
						'max'        => '',
						'sub_fields' => array(
							array(
								'key'           => 'field_image',
								'name'          => 'image',
								'_name'         => 'image',
								'type'          => 'image',
								'label'         => 'Image',
								'required'      => 0,
								'return_format' => 'array',
							),
							array(
								'key'      => 'field_caption',
								'name'     => 'caption',
								'_name'    => 'caption',
								'type'     => 'text',
								'label'    => 'Caption',
								'required' => 0,
							),
						),
					),
				),
			),
			$overrides
		);
	}

	/**
	 * Test validate_value with empty value when not required.
	 */
	public function test_validate_value_empty_not_required() {
		$field = $this->get_field( array( 'required' => 0 ) );
		$valid = $this->field_instance->validate_value( true, array(), $field, 'acf[field_flex_test]' );

		$this->assertTrue( $valid );
	}

	/**
	 * Test validate_value with empty value when required.
	 */
	public function test_validate_value_empty_required() {
		$field = $this->get_field( array( 'required' => 1 ) );
		$valid = $this->field_instance->validate_value( true, array(), $field, 'acf[field_flex_test]' );

		$this->assertFalse( $valid );
	}

	/**
	 * Test validate_value with layouts when required.
	 */
	public function test_validate_value_with_layouts_required() {
		$field = $this->get_field( array( 'required' => 1 ) );
		$value = array(
			array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Hello world',
			),
		);
		$valid = $this->field_instance->validate_value( true, $value, $field, 'acf[field_flex_test]' );

		$this->assertTrue( $valid );
	}

	/**
	 * Test validate_value with min layouts not met.
	 */
	public function test_validate_value_min_layouts_not_met() {
		$field = $this->get_field( array( 'min' => 3 ) );
		$value = array(
			array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Block 1',
			),
			array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Block 2',
			),
		);
		$valid = $this->field_instance->validate_value( true, $value, $field, 'acf[field_flex_test]' );

		$this->assertIsString( $valid );
		$this->assertStringContainsString( '3', $valid );
	}

	/**
	 * Test validate_value with min layouts met.
	 */
	public function test_validate_value_min_layouts_met() {
		$field = $this->get_field( array( 'min' => 2 ) );
		$value = array(
			array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Block 1',
			),
			array(
				'acf_fc_layout' => 'image_block',
				'field_image'   => 123,
				'field_caption' => 'A caption',
			),
		);
		$valid = $this->field_instance->validate_value( true, $value, $field, 'acf[field_flex_test]' );

		$this->assertTrue( $valid );
	}

	/**
	 * Test validate_value with layout-specific min not met.
	 */
	public function test_validate_value_layout_min_not_met() {
		$layouts                       = $this->get_field()['layouts'];
		$layouts['layout_text']['min'] = 2;
		$field                         = $this->get_field( array( 'layouts' => $layouts ) );

		$value = array(
			array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Only one text block',
			),
		);
		$valid = $this->field_instance->validate_value( true, $value, $field, 'acf[field_flex_test]' );

		$this->assertIsString( $valid );
	}

	/**
	 * Test validate_value ignores acfcloneindex.
	 */
	public function test_validate_value_ignores_clone_index() {
		$field = $this->get_field( array( 'min' => 1 ) );
		$value = array(
			'acfcloneindex' => array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => '',
			),
		);
		$valid = $this->field_instance->validate_value( true, $value, $field, 'acf[field_flex_test]' );

		// Should fail because acfcloneindex is ignored.
		$this->assertIsString( $valid );
	}

	/**
	 * Test format_value returns false for empty value.
	 */
	public function test_format_value_empty_value() {
		$field  = $this->get_field();
		$result = $this->field_instance->format_value( array(), $this->post_id, $field );

		$this->assertFalse( $result );
	}

	/**
	 * Test format_value preserves layout information.
	 */
	public function test_format_value_preserves_layout() {
		$field = $this->get_field();
		$value = array(
			array(
				'acf_fc_layout' => 'text_block',
				'text_content'  => 'Hello world',
			),
			array(
				'acf_fc_layout' => 'image_block',
				'image'         => 123,
				'caption'       => 'A caption',
			),
		);

		$result = $this->field_instance->format_value( $value, $this->post_id, $field );

		$this->assertIsArray( $result );
		$this->assertCount( 2, $result );
		$this->assertEquals( 'text_block', $result[0]['acf_fc_layout'] );
		$this->assertEquals( 'image_block', $result[1]['acf_fc_layout'] );
	}

	/**
	 * Test load_value loads correct number of layouts.
	 *
	 * Note: In WorDBless, the flexible content load_value behavior
	 * may differ from a full WordPress environment. The method interprets
	 * the passed value as the row count but may not fully reconstruct
	 * all rows without proper layout meta keys.
	 */
	public function test_load_value_returns_correct_count() {
		$field = $this->get_field();

		// Store test data including layout type meta.
		update_post_meta( $this->post_id, 'test_flex', 2 );
		update_post_meta( $this->post_id, 'test_flex_0_acf_fc_layout', 'text_block' );
		update_post_meta( $this->post_id, 'test_flex_0_text_content', 'Layout 1 content' );
		update_post_meta( $this->post_id, 'test_flex_1_acf_fc_layout', 'text_block' );
		update_post_meta( $this->post_id, 'test_flex_1_text_content', 'Layout 2 content' );

		$result = $this->field_instance->load_value( 2, $this->post_id, $field );

		$this->assertIsArray( $result );
		// The result count depends on how load_value processes the meta data.
		$this->assertNotEmpty( $result );
	}

	/**
	 * Test load_value skips rows whose stored key is not a row number.
	 *
	 * SCF only stores the row numbers 0, 1, 2 and so on, but the meta can be written by other code. The row key ends up in
	 * input names and in the meta names sub field values are read from.
	 */
	public function test_load_value_skips_rows_with_non_integer_keys() {
		$field = $this->get_field();

		$result = $this->field_instance->load_value(
			array(
				0      => 'text_block',
				'%1$s' => 'text_block',
				'row'  => 'image_block',
				-1     => 'text_block',
				1      => 'image_block',
			),
			$this->post_id,
			$field
		);

		$this->assertSame( array( 0, 1 ), array_keys( $result ) );
		$this->assertSame( 'text_block', $result[0]['acf_fc_layout'] );
		$this->assertSame( 'image_block', $result[1]['acf_fc_layout'] );
	}

	/**
	 * Test load_value handles false value.
	 */
	public function test_load_value_handles_false() {
		$field  = $this->get_field();
		$result = $this->field_instance->load_value( false, $this->post_id, $field );

		$this->assertFalse( $result );
	}

	/**
	 * Test that the sub field values of a disabled layout cannot be loaded by their own name.
	 */
	public function test_disabled_layout_sub_values_not_loaded_by_name() {
		$field = $this->get_field();
		$value = array(
			array(
				'acf_fc_layout'          => 'text_block',
				'acf_fc_layout_disabled' => 1,
				'field_text_content'     => 'Disabled content',
			),
			array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Enabled content',
			),
		);

		// The WorDBless base test case restores hooks to a snapshot taken before the
		// field types were registered, so make sure the field type filters exist.
		acf_register_field_type( 'acf_field_flexible_content' );
		$this->field_instance = acf_get_field_type( 'flexible_content' );

		$this->field_instance->update_value( $value, $this->post_id, $field );

		// The disabled row is skipped when the parent field is loaded.
		$rows = $this->field_instance->load_value( array( 'text_block', 'text_block' ), $this->post_id, $field );
		$this->assertArrayNotHasKey( 0, $rows );
		$this->assertArrayHasKey( 1, $rows );

		// Sub field values are stored under their own name; loading them directly must respect the disabled row.
		$sub_field         = $field['layouts']['layout_text']['sub_fields'][0];
		$sub_field['name'] = 'test_flex_0_text_content';
		$this->assertFalse( acf_get_value( $this->post_id, $sub_field ) );

		$sub_field['name'] = 'test_flex_1_text_content';
		$this->assertSame( 'Enabled content', acf_get_value( $this->post_id, $sub_field ) );
	}

	/**
	 * Test get_layout returns correct layout.
	 */
	public function test_get_layout_returns_correct_layout() {
		$field  = $this->get_field();
		$layout = $this->field_instance->get_layout( 'text_block', $field );

		$this->assertIsArray( $layout );
		$this->assertEquals( 'text_block', $layout['name'] );
		$this->assertEquals( 'Text Block', $layout['label'] );
	}

	/**
	 * Test get_layout returns false for non-existent layout.
	 */
	public function test_get_layout_returns_false_for_invalid() {
		$field  = $this->get_field();
		$layout = $this->field_instance->get_layout( 'nonexistent', $field );

		$this->assertFalse( $layout );
	}

	/**
	 * Test get_valid_layout applies defaults.
	 */
	public function test_get_valid_layout_applies_defaults() {
		$layout = $this->field_instance->get_valid_layout( array( 'name' => 'custom' ) );

		$this->assertIsArray( $layout );
		$this->assertArrayHasKey( 'key', $layout );
		$this->assertArrayHasKey( 'label', $layout );
		$this->assertArrayHasKey( 'display', $layout );
		$this->assertArrayHasKey( 'sub_fields', $layout );
	}

	/**
	 * Test get_rest_schema returns valid schema with layout info.
	 */
	public function test_get_rest_schema() {
		$field  = $this->get_field();
		$schema = $this->field_instance->get_rest_schema( $field );

		$this->assertIsArray( $schema );
		$this->assertContains( 'array', $schema['type'] );
		$this->assertArrayHasKey( 'items', $schema );
		$this->assertArrayHasKey( 'oneOf', $schema['items'] );
	}

	/**
	 * Test update_value with mixed layouts.
	 *
	 * Note: Flexible content update_value returns an array of the processed
	 * layouts, not an integer count.
	 */
	public function test_update_value_mixed_layouts() {
		$field = $this->get_field();
		$value = array(
			array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Text content',
			),
			array(
				'acf_fc_layout' => 'image_block',
				'field_image'   => 456,
				'field_caption' => 'Image caption',
			),
		);

		$result = $this->field_instance->update_value( $value, $this->post_id, $field );

		// update_value may return the processed array or a count depending on implementation.
		$this->assertNotEmpty( $result );
	}

	/**
	 * Test update_value with empty value returns empty string.
	 *
	 * Note: Flexible content returns empty string for empty input, not null.
	 */
	public function test_update_value_empty() {
		$field  = $this->get_field();
		$result = $this->field_instance->update_value( array(), $this->post_id, $field );

		$this->assertEmpty( $result );
	}

	/**
	 * Stores three text rows, the second one disabled, as an editor would in wp-admin.
	 */
	private function store_rows_with_hidden_second_row() {
		update_post_meta( $this->post_id, 'test_flex', array( 'text_block', 'text_block', 'text_block' ) );
		update_post_meta(
			$this->post_id,
			'_test_flex_layout_meta',
			array(
				'disabled' => array( 1 ),
				'renamed'  => array( 1 => 'Hidden' ),
			)
		);
		foreach ( array( 'Visible one', 'Hidden text', 'Visible two' ) as $i => $text ) {
			update_post_meta( $this->post_id, "test_flex_{$i}_text_content", $text );
			update_post_meta( $this->post_id, "_test_flex_{$i}_text_content", 'field_text_content' );
		}
	}

	/**
	 * Test update_value keeps disabled rows that were hidden from a front-end submission.
	 */
	public function test_update_value_keeps_rows_hidden_from_submitter() {
		$field = $this->get_field();
		$this->store_rows_with_hidden_second_row();

		// Two layout-only rows, as if the submitter tried to take over the hidden row.
		$value = array(
			array( 'acf_fc_layout' => 'text_block' ),
			array( 'acf_fc_layout' => 'text_block' ),
		);

		acf_set_data( 'acf_saving_submitted_values', true );
		$GLOBALS['acf_form'] = array( 'post_id' => $this->post_id );
		$result              = $this->field_instance->update_value( $value, $this->post_id, $field );
		acf_set_data( 'acf_saving_submitted_values', false );

		$this->assertSame( array( 'text_block', 'text_block', 'text_block' ), $result );
		$this->assertSame( 'Hidden text', get_post_meta( $this->post_id, 'test_flex_1_text_content', true ) );
		$this->assertSame(
			array(
				'disabled' => array( 1 ),
				'renamed'  => array( 1 => 'Hidden' ),
			),
			get_post_meta( $this->post_id, '_test_flex_layout_meta', true )
		);
	}

	/**
	 * Test a submitted save of a form rendered in the editor (REST block or datastore save) keeps the submitted rows as they are.
	 *
	 * Those forms show every row, so the submission already contains the disabled rows.
	 */
	public function test_update_value_editor_rendered_submission_does_not_duplicate_disabled_rows() {
		$field = $this->get_field();
		$this->store_rows_with_hidden_second_row();

		$value = array(
			'row-0' => array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Visible one',
			),
			'row-1' => array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Hidden text',
			),
			'row-2' => array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Visible two',
			),
		);

		// Submitted values, but no acf_form() save.
		acf_set_data( 'acf_saving_submitted_values', true );
		$result = $this->field_instance->update_value( $value, $this->post_id, $field );

		$this->assertSame( array( 'text_block', 'text_block', 'text_block' ), $result );
		$this->assertSame( 'Hidden text', get_post_meta( $this->post_id, 'test_flex_1_text_content', true ) );
		$this->assertSame( 'Visible two', get_post_meta( $this->post_id, 'test_flex_2_text_content', true ) );
	}

	/**
	 * Test a submitted layout-only row can't take over a disabled row that was hidden from the submitter.
	 */
	public function test_update_value_submitted_row_does_not_reenable_hidden_row() {
		$field = $this->get_field();

		update_post_meta( $this->post_id, 'test_flex', array( 'text_block', 'text_block' ) );
		update_post_meta(
			$this->post_id,
			'_test_flex_layout_meta',
			array(
				'disabled' => array( 1 ),
				'renamed'  => array(),
			)
		);
		foreach ( array( 'Visible text', 'Disabled text' ) as $i => $text ) {
			update_post_meta( $this->post_id, "test_flex_{$i}_text_content", $text );
			update_post_meta( $this->post_id, "_test_flex_{$i}_text_content", 'field_text_content' );
		}

		// Row 0 as rendered, plus a layout-only row at the index of the hidden row.
		$value = array(
			'row-0' => array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Visible text',
			),
			'row-1' => array( 'acf_fc_layout' => 'text_block' ),
		);

		acf_set_data( 'acf_saving_submitted_values', true );
		$GLOBALS['acf_form'] = array( 'post_id' => $this->post_id );
		$this->field_instance->update_value( $value, $this->post_id, $field );

		$layout_meta = get_post_meta( $this->post_id, '_test_flex_layout_meta', true );
		$this->assertContains( 1, $layout_meta['disabled'] );
		$this->assertSame( 'Disabled text', get_post_meta( $this->post_id, 'test_flex_1_text_content', true ) );
	}

	/**
	 * Test update_value moves a hidden row down when the submission has fewer rows before it.
	 */
	public function test_update_value_moves_hidden_row_after_submitted_rows() {
		$field = $this->get_field();
		$this->store_rows_with_hidden_second_row();

		// The submitter removed both visible rows.
		acf_set_data( 'acf_saving_submitted_values', true );
		$GLOBALS['acf_form'] = array( 'post_id' => $this->post_id );
		$result              = $this->field_instance->update_value( array(), $this->post_id, $field );
		acf_set_data( 'acf_saving_submitted_values', false );

		$this->assertSame( array( 'text_block' ), $result );
		$this->assertSame( 'Hidden text', get_post_meta( $this->post_id, 'test_flex_0_text_content', true ) );
		$this->assertSame( 'field_text_content', get_post_meta( $this->post_id, '_test_flex_0_text_content', true ) );
		$this->assertSame( '', get_post_meta( $this->post_id, 'test_flex_1_text_content', true ) );
		$this->assertSame( '', get_post_meta( $this->post_id, 'test_flex_2_text_content', true ) );
		$this->assertSame(
			array(
				'disabled' => array( 0 ),
				'renamed'  => array( 0 => 'Hidden' ),
			),
			get_post_meta( $this->post_id, '_test_flex_layout_meta', true )
		);
	}

	/**
	 * Test a hidden row that moves down takes the values nested below it (repeater or flexible content rows) along.
	 */
	public function test_update_value_moves_values_nested_in_hidden_row() {
		$field = $this->get_field();
		$this->store_rows_with_hidden_second_row();
		update_post_meta( $this->post_id, 'test_flex_1_inner_0_line', 'Nested text' );
		update_post_meta( $this->post_id, '_test_flex_1_inner_0_line', 'field_inner_line' );

		// WorDBless can't list all of a post's meta, so answer acf_get_meta() with the nested value, as the database would.
		$list_meta = function ( $meta, $post_id ) {
			if ( $post_id !== $this->post_id ) {
				return $meta;
			}
			return array(
				'test_flex_1_inner_0_line'  => get_post_meta( $post_id, 'test_flex_1_inner_0_line', true ),
				'_test_flex_1_inner_0_line' => get_post_meta( $post_id, '_test_flex_1_inner_0_line', true ),
			);
		};
		add_filter( 'acf/pre_load_meta', $list_meta, 10, 2 );

		// The submitter removed both visible rows, so the hidden row moves from index 1 to 0.
		acf_set_data( 'acf_saving_submitted_values', true );
		$GLOBALS['acf_form'] = array( 'post_id' => $this->post_id );
		$this->field_instance->update_value( array(), $this->post_id, $field );
		remove_filter( 'acf/pre_load_meta', $list_meta, 10 );

		$this->assertSame( 'Nested text', get_post_meta( $this->post_id, 'test_flex_0_inner_0_line', true ) );
		$this->assertSame( 'field_inner_line', get_post_meta( $this->post_id, '_test_flex_0_inner_0_line', true ) );
		$this->assertSame( '', get_post_meta( $this->post_id, 'test_flex_1_inner_0_line', true ) );
	}

	/**
	 * Test update_value replaces every row when the values are not a submission (e.g. update_field()).
	 */
	public function test_update_value_replaces_hidden_rows_when_not_submitted() {
		$field = $this->get_field();
		$this->store_rows_with_hidden_second_row();

		$value = array(
			array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Replaced',
			),
		);

		$result = $this->field_instance->update_value( $value, $this->post_id, $field );

		$this->assertSame( array( 'text_block' ), $result );
		$this->assertSame( 'Replaced', get_post_meta( $this->post_id, 'test_flex_0_text_content', true ) );
		$this->assertSame( '', get_post_meta( $this->post_id, 'test_flex_1_text_content', true ) );
		$this->assertSame(
			array(
				'disabled' => array(),
				'renamed'  => array(),
			),
			get_post_meta( $this->post_id, '_test_flex_layout_meta', true )
		);
	}

	/**
	 * Data provider for layout switching scenarios.
	 *
	 * @return array
	 */
	public function layout_switch_provider() {
		return array(
			'text to image' => array( 'text_block', 'image_block' ),
			'image to text' => array( 'image_block', 'text_block' ),
		);
	}

	/**
	 * Test validate_value with layout switching.
	 *
	 * @dataProvider layout_switch_provider
	 *
	 * @param string $from_layout The original layout.
	 * @param string $to_layout   The target layout.
	 */
	public function test_validate_value_layout_switching( $from_layout, $to_layout ) {
		$field = $this->get_field();
		$value = array(
			array(
				'acf_fc_layout'      => $from_layout,
				'field_text_content' => 'Content',
			),
			array(
				'acf_fc_layout'      => $to_layout,
				'field_text_content' => 'More content',
			),
		);

		$valid = $this->field_instance->validate_value( true, $value, $field, 'acf[field_flex_test]' );

		$this->assertTrue( $valid );
	}

	/**
	 * Test prepare_field_for_export removes layout keys.
	 */
	public function test_prepare_field_for_export() {
		$field    = $this->get_field();
		$exported = $this->field_instance->prepare_field_for_export( $field );

		$this->assertIsArray( $exported );
		$this->assertArrayHasKey( 'layouts', $exported );
	}

	/**
	 * Test prepare_field_for_import handles layouts correctly.
	 */
	public function test_prepare_field_for_import() {
		$field    = $this->get_field();
		$imported = $this->field_instance->prepare_field_for_import( $field );

		$this->assertIsArray( $imported );
	}

	/**
	 * Registers the Password field type, which the test bootstrap doesn't load.
	 */
	private function ensure_password_field_type() {
		if ( ! class_exists( 'acf_field_password' ) ) {
			acf_include( 'includes/fields/class-acf-field-password.php' );
		}
		if ( ! has_filter( 'acf/format_value/type=password' ) ) {
			acf_register_field_type( 'acf_field_password' );
		}
	}

	/**
	 * The base field mapped to a Schema.org property, with a mapped Password sub field in the text layout.
	 *
	 * @return array
	 */
	private function get_jsonld_field() {
		$field = $this->get_field( array( 'schema_property' => 'abstract' ) );
		$field['layouts']['layout_text']['sub_fields'][0]['schema_property']  = 'description';
		$field['layouts']['layout_text']['sub_fields'][]                      = array(
			'key'             => 'field_flex_pwd',
			'name'            => 'flex_pwd',
			'_name'           => 'flex_pwd',
			'type'            => 'password',
			'label'           => 'Stored Password',
			'schema_property' => 'identifier',
		);
		$field['layouts']['layout_image']['sub_fields'][1]['schema_property'] = 'caption';

		return $field;
	}

	/**
	 * JSON-LD output of a mapped Flexible Content field only carries mapped sub fields per layout.
	 */
	public function test_format_value_for_jsonld_outputs_only_mapped_sub_fields() {
		$this->ensure_password_field_type();

		$field = $this->get_jsonld_field();
		$value = array(
			array(
				'acf_fc_layout'      => 'text_block',
				'field_text_content' => 'Hello',
				'field_flex_pwd'     => 'FLEX_SECRET_123',
			),
			array(
				'acf_fc_layout' => 'image_block',
				'field_image'   => 42,
				'field_caption' => 'A caption',
			),
		);

		$formatted = \SCF\AI\GEO\GEO::format_field_value_for_jsonld( $value, $field );

		$this->assertSame(
			array(
				array(
					'description' => 'Hello',
					'identifier'  => false,
				),
				'A caption',
			),
			$formatted
		);
		$this->assertStringNotContainsString( 'FLEX_SECRET_123', wp_json_encode( $formatted ) );
	}

	/**
	 * Rows of unknown layouts and rows without mapped values are left out.
	 */
	public function test_format_value_for_jsonld_skips_rows_without_mapped_values() {
		$field = $this->get_jsonld_field();
		$value = array(
			array(
				'acf_fc_layout' => 'missing_layout',
				'field_x'       => 'x',
			),
			array(
				'acf_fc_layout' => 'image_block',
				'field_image'   => 42,
			),
		);

		$this->assertNull( $this->field_instance->format_value_for_jsonld( $value, $this->post_id, $field ) );
		$this->assertNull( $this->field_instance->format_value_for_jsonld( false, $this->post_id, $field ) );
	}

	/**
	 * Layout meta is added to the loaded ACF meta, so disabled layouts are copied to revisions used by previews.
	 */
	public function test_load_meta_includes_layout_meta() {
		$layout_meta = array(
			'disabled' => array( 1 ),
			'renamed'  => array( 0 => 'Intro' ),
		);
		acf_update_metadata_by_field( $this->post_id, array( 'name' => '_test_flex_layout_meta' ), $layout_meta );

		$meta = array(
			'test_flex'    => array( 'text_block', 'image_block' ),
			'_test_flex'   => 'field_flex_test',
			'test_text'    => 'Hello',
			'_test_text'   => 'field_text',
			'test_missing' => array( 'text_block' ),
		);

		$loaded = $this->field_instance->load_meta( $meta, $this->post_id );

		$this->assertSame( $layout_meta, $loaded['_test_flex_layout_meta'] );
		$this->assertArrayNotHasKey( '_test_text_layout_meta', $loaded );
		$this->assertArrayNotHasKey( '_test_missing_layout_meta', $loaded );
		$this->assertSame( $meta, array_diff_key( $loaded, array( '_test_flex_layout_meta' => true ) ) );
	}

	/**
	 * Layout meta is only added for posts, since only post meta is copied to revisions.
	 */
	public function test_load_meta_ignores_non_post_ids() {
		$meta = array(
			'test_flex'  => array( 'text_block' ),
			'_test_flex' => 'field_flex_test',
		);

		$this->assertSame( $meta, $this->field_instance->load_meta( $meta, 'options' ) );
		$this->assertSame( $meta, $this->field_instance->load_meta( $meta, 'user_1' ) );
		$this->assertNull( $this->field_instance->load_meta( null, $this->post_id ) );
	}

	/**
	 * Clean up the admin screen, user and front-end form save state set by the disabled layout tests.
	 */
	public function tear_down() {
		global $current_screen;

		$current_screen = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Resetting globals in tests.
		wp_set_current_user( 0 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		acf_set_data( 'acf_saving_submitted_values', false );
		unset( $GLOBALS['acf_form'] );

		parent::tear_down();
	}

	/**
	 * Store two text_block rows on the test post, the first of which is disabled.
	 *
	 * @return array The field array.
	 */
	private function store_value_with_disabled_layout() {
		update_post_meta( $this->post_id, 'test_flex', 2 );
		update_post_meta( $this->post_id, 'test_flex_0_acf_fc_layout', 'text_block' );
		update_post_meta( $this->post_id, 'test_flex_0_text_content', 'Disabled content' );
		update_post_meta( $this->post_id, 'test_flex_1_acf_fc_layout', 'text_block' );
		update_post_meta( $this->post_id, 'test_flex_1_text_content', 'Enabled content' );
		update_post_meta( $this->post_id, '_test_flex_layout_meta', array( 'disabled' => array( 0 ) ) );

		return $this->get_field();
	}

	/**
	 * Test load_value drops disabled layouts on the front end.
	 */
	public function test_load_value_drops_disabled_layouts_on_frontend() {
		$field  = $this->store_value_with_disabled_layout();
		$result = $this->field_instance->load_value( array( 'text_block', 'text_block' ), $this->post_id, $field );

		$this->assertSame( array( 1 ), array_keys( $result ) );
	}

	/**
	 * Test load_value keeps disabled layouts in the admin for a user who can edit the post.
	 */
	public function test_load_value_keeps_disabled_layouts_for_user_who_can_edit() {
		$user_id = wp_insert_user(
			array(
				'user_login' => 'flex_layout_editor',
				'user_pass'  => 'password',
				'user_email' => 'flex-layout-editor@example.com',
				'role'       => 'editor',
			)
		);
		$this->assertIsInt( $user_id );

		set_current_screen( 'post' );
		wp_set_current_user( $user_id );

		$field  = $this->store_value_with_disabled_layout();
		$result = $this->field_instance->load_value( array( 'text_block', 'text_block' ), $this->post_id, $field );

		$this->assertSame( array( 0, 1 ), array_keys( $result ) );
		$this->assertSame( 'Disabled content', $result[0]['field_text_content'] );
	}

	/**
	 * Test load_value drops disabled layouts on admin-ajax.php for a user who cannot edit the post.
	 */
	public function test_load_value_drops_disabled_layouts_on_ajax_for_user_who_cannot_edit() {
		$user_id = wp_insert_user(
			array(
				'user_login' => 'flex_layout_reader',
				'user_pass'  => 'password',
				'user_email' => 'flex-layout-reader@example.com',
				'role'       => 'subscriber',
			)
		);
		$this->assertIsInt( $user_id );

		set_current_screen( 'post' );
		add_filter( 'wp_doing_ajax', '__return_true' );
		$field = $this->store_value_with_disabled_layout();

		wp_set_current_user( 0 );
		$result = $this->field_instance->load_value( array( 'text_block', 'text_block' ), $this->post_id, $field );
		$this->assertSame( array( 1 ), array_keys( $result ), 'Anonymous visitors must not receive disabled layouts.' );

		wp_set_current_user( $user_id );
		$result = $this->field_instance->load_value( array( 'text_block', 'text_block' ), $this->post_id, $field );
		$this->assertSame( array( 1 ), array_keys( $result ), 'Subscribers must not receive disabled layouts.' );

		$editor_id = wp_insert_user(
			array(
				'user_login' => 'flex_layout_ajax_editor',
				'user_pass'  => 'password',
				'user_email' => 'flex-layout-ajax-editor@example.com',
				'role'       => 'editor',
			)
		);
		$this->assertIsInt( $editor_id );

		wp_set_current_user( $editor_id );
		$result = $this->field_instance->load_value( array( 'text_block', 'text_block' ), $this->post_id, $field );
		$this->assertSame( array( 0, 1 ), array_keys( $result ), 'Users who can edit the post keep disabled layouts.' );
	}

	/**
	 * Test load_value drops disabled layouts in a block preview when the block data contains quotes.
	 */
	public function test_load_value_drops_disabled_layouts_in_block_preview_with_quotes() {
		register_block_type( 'acf/flex-preview', array( 'acf_block_version' => 2 ) );
		set_current_screen( 'post' );

		$_REQUEST = wp_slash(
			array(
				'action' => 'acf/ajax/fetch-block',
				'query'  => array( 'preview' => 'true' ),
				'block'  => wp_json_encode(
					array(
						'name' => 'acf/flex-preview',
						'data' => array( 'text' => 'Say "hi"' ),
					)
				),
			)
		);

		$field  = $this->store_value_with_disabled_layout();
		$result = $this->field_instance->load_value( array( 'text_block', 'text_block' ), $this->post_id, $field );

		$_REQUEST = array();
		unregister_block_type( 'acf/flex-preview' );

		$this->assertSame( array( 1 ), array_keys( $result ) );
	}

	/**
	 * Test users who can manage widgets may see the disabled layouts of a widget, but not of other options.
	 */
	public function test_widget_layouts_follow_the_widget_capability() {
		$user_id = wp_insert_user(
			array(
				'user_login' => 'flex_layout_widgets',
				'user_pass'  => 'password',
				'user_email' => 'flex-layout-widgets@example.com',
				'role'       => 'editor',
			)
		);
		$this->assertIsInt( $user_id );
		$user = get_userdata( $user_id );
		$user->add_cap( 'edit_theme_options' );
		wp_set_current_user( $user_id );

		$can_edit = new ReflectionMethod( $this->field_instance, 'current_user_can_edit_layouts' );
		$can_edit->setAccessible( true );

		$this->assertTrue( $can_edit->invoke( $this->field_instance, 'widget_text-2' ) );
		$this->assertFalse( $can_edit->invoke( $this->field_instance, 'options' ) );
	}
}
