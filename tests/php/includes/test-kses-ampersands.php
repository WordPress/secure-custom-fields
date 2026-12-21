<?php
/**
 * Tests that kses keeps bare ampersands in field values on every WordPress version.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

/**
 * WordPress 7.2's kses turns "&section=" in text into "&sect;ion=". These values must
 * come out as older versions save them, with the ampersand encoded.
 *
 * @covers ::acf_normalize_kses_ampersands
 * @covers ::acf_kses_post_deep
 * @covers ::acf_esc_html
 * @covers ::acf_sanitize_request_args
 * @covers ::acf_save_post
 */
class Test_Kses_Ampersands extends BaseTestCase {

	private const URL = 'https://example.com/?page=x&section=y&copy=z&region=eu';

	private const SAVED = 'https://example.com/?page=x&amp;section=y&amp;copy=z&amp;region=eu';

	/**
	 * Log out after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	/**
	 * Only bare ampersands are encoded.
	 *
	 * @return void
	 */
	public function test_normalize_encodes_bare_ampersands() {
		$this->assertSame( self::SAVED, acf_normalize_kses_ampersands( self::URL ) );
		$this->assertSame( 'a &amp; b &copy; &#169;', acf_normalize_kses_ampersands( 'a &amp; b &copy; &#169;' ) );
		$this->assertSame( 5, acf_normalize_kses_ampersands( 5 ) );
	}

	/**
	 * The kses helpers keep query args in text.
	 *
	 * @return void
	 */
	public function test_kses_helpers_keep_ampersands() {
		$this->assertSame( self::SAVED, acf_esc_html( self::URL ) );
		$this->assertSame( self::SAVED, acf_sanitize_request_args( self::URL ) );
		$this->assertSame( array( 'a' => array( self::SAVED ) ), acf_kses_post_deep( array( 'a' => array( self::URL ) ) ) );
	}

	/**
	 * A user without unfiltered_html can save a URL in a text field.
	 *
	 * @return void
	 */
	public function test_save_post_keeps_ampersands() {
		acf_add_local_field(
			array(
				'key'  => 'field_scf_amp',
				'name' => 'scf_amp',
				'type' => 'text',
			)
		);

		$user_id = wp_insert_user(
			array(
				'user_login' => 'scf_amp_author',
				'user_pass'  => 'password',
				'role'       => 'author',
			)
		);
		wp_set_current_user( $user_id );
		$post_id = wp_insert_post( array( 'post_title' => 'Ampersands' ) );

		acf_save_post( $post_id, array( 'field_scf_amp' => self::URL ) );

		$this->assertSame( self::SAVED, get_post_meta( $post_id, 'scf_amp', true ) );

		acf_remove_local_field( 'field_scf_amp' );
		wp_delete_post( $post_id, true );
	}
}
