<?php
/**
 * Plugin Name: SCF Test Plugin, Icon Picker
 * Plugin URI: https://github.com/WordPress/secure-custom-fields
 * Description: Test helper that registers an Icon Picker field for E2E tests
 * Author: SCF Team
 *
 * @package scf-test-plugins
 */

/**
 * Register a field group with a single Icon Picker field.
 */
function scf_test_register_icon_picker_group() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	acf_add_local_field_group(
		array(
			'key'      => 'group_test_icon_picker',
			'title'    => 'Icon Picker Test Group',
			'fields'   => array(
				array(
					'key'           => 'field_test_icon_picker',
					'label'         => 'Test Icon',
					'name'          => 'test_icon',
					'type'          => 'icon_picker',
					'return_format' => 'string',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'post',
					),
				),
			),
		)
	);
}
add_action( 'acf/init', 'scf_test_register_icon_picker_group' );
