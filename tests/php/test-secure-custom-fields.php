<?php
/**
 * Test Secure Custom Fields main functionality
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

/**
 * Class Test_Secure_Custom_Fields
 */
class Test_Secure_Custom_Fields extends BaseTestCase {

	/**
	 * Test if ACF class exists and is loaded
	 */
	public function test_acf_class_exists() {
		$this->assertTrue( class_exists( 'ACF' ), 'ACF class should exist' );
	}

	/**
	 * Test if ACF instance is available
	 */
	public function test_acf_instance_available() {
		$acf = acf();
		$this->assertInstanceOf( 'ACF', $acf, 'ACF instance should be available via acf() function' );
	}

	/**
	 * Test if ACF version is defined
	 */
	public function test_acf_version_defined() {
		$acf = acf();
		$this->assertNotEmpty( $acf->version, 'ACF version should be defined' );
	}

	/**
	 * Plugins that require "advanced-custom-fields" should be satisfied by SCF.
	 */
	public function test_map_plugin_dependency_slug() {
		$this->assertSame(
			'secure-custom-fields',
			scf_map_plugin_dependency_slug( 'advanced-custom-fields' )
		);

		$this->assertSame(
			'some-other-plugin',
			scf_map_plugin_dependency_slug( 'some-other-plugin' )
		);

		$this->assertNotFalse(
			has_filter( 'wp_plugin_dependencies_slug', 'scf_map_plugin_dependency_slug' )
		);
	}

	/**
	 * WorDBless fires init before the plugin is loaded, so register the status the way init would.
	 */
	private function register_inactive_post_status() {
		if ( ! get_post_status_object( 'acf-disabled' ) ) {
			acf()->register_post_status();
		}
	}

	/**
	 * The "Inactive" post status applies to every post type, so it must not be public:
	 * a public status would let users without publish_posts make their posts visible.
	 */
	public function test_inactive_post_status_is_not_public() {
		$this->register_inactive_post_status();
		$status = get_post_status_object( 'acf-disabled' );

		$this->assertNotNull( $status, 'acf-disabled post status should be registered' );
		$this->assertFalse( $status->public, 'acf-disabled post status must not be public' );
		$this->assertFalse( $status->publicly_queryable, 'acf-disabled post status must not be publicly queryable' );
		$this->assertTrue( $status->protected, 'acf-disabled post status should be protected, like draft and pending' );
		$this->assertTrue( $status->show_in_admin_all_list, 'Inactive items should still show in the admin "All" list' );
		$this->assertNotContains( 'acf-disabled', get_post_stati( array( 'public' => true ) ) );
	}

	/**
	 * A regular post carrying the "Inactive" status must not be publicly viewable.
	 */
	public function test_inactive_post_status_is_not_publicly_viewable() {
		$this->register_inactive_post_status();
		$post_id = wp_insert_post(
			array(
				'post_type'    => 'post',
				'post_title'   => 'Inactive status post',
				'post_content' => 'Should not be public',
				'post_status'  => 'acf-disabled',
			)
		);

		$this->assertIsInt( $post_id );
		$this->assertSame( 'acf-disabled', get_post_status( $post_id ) );
		$this->assertFalse( is_post_publicly_viewable( $post_id ), 'An acf-disabled post must not be publicly viewable' );

		wp_delete_post( $post_id, true );
	}
}
