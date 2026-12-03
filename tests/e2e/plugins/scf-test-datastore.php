<?php
/**
 * Plugin Name: SCF Test Plugin, Datastore
 * Plugin URI: https://github.com/WordPress/secure-custom-fields
 * Author: SCF Team
 *
 * @package scf-test-plugins
 */

add_filter( 'acf/settings/enable_datastore', '__return_true' );

add_action(
	'acf/init',
	function () {
		acf_add_local_field_group(
			array(
				'key'      => 'group_scf_test_datastore',
				'title'    => 'Datastore Test',
				'fields'   => array(
					array(
						'key'   => 'field_scf_test_datastore_text',
						'name'  => 'datastore_text',
						'label' => 'Datastore text',
						'type'  => 'text',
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
);
