<?php
/**
 * Tests for the paginated Repeater AJAX nonce.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

/**
 * Checks that a paginated Repeater's nonce only loads rows for the object it was rendered for.
 *
 * @group fields
 * @group ajax
 * @group security
 */
class Test_ACF_Field_Repeater_Ajax_Nonce extends BaseTestCase {

	/**
	 * The post the field is rendered for.
	 *
	 * @var int
	 */
	private $post_a;

	/**
	 * Another post the user can edit.
	 *
	 * @var int
	 */
	private $post_b;

	/** Set up an editor, two posts with rows, and a paginated Repeater. */
	public function set_up(): void {
		parent::set_up();

		// WorDBless restores the hooks after each test, so register the field type again once it's loaded.
		acf_include( 'includes/fields/class-acf-repeater-table.php' );
		if ( class_exists( 'acf_field_repeater' ) ) {
			acf_register_field_type( 'acf_field_repeater' );
		} else {
			acf_include( 'includes/fields/class-acf-field-repeater.php' );
		}

		$editor = wp_insert_user(
			array(
				'user_login' => 'repeater_nonce_editor',
				'user_pass'  => 'password',
				'user_email' => 'repeater_nonce_editor@example.com',
				'role'       => 'editor',
			)
		);
		wp_set_current_user( $editor );

		// Paginated Repeaters only render in the admin.
		set_current_screen( 'edit-post' );

		acf_add_local_field(
			array(
				'key'           => 'field_nonce_repeater',
				'name'          => 'nonce_repeater',
				'type'          => 'repeater',
				'parent'        => 'group_nonce_repeater',
				'pagination'    => 1,
				'rows_per_page' => 1,
				'sub_fields'    => array(
					array(
						'key'  => 'field_nonce_repeater_text',
						'name' => 'text',
						'type' => 'text',
					),
				),
			)
		);

		$this->post_a = $this->create_post_with_row( 'row on A' );
		$this->post_b = $this->create_post_with_row( 'row on B' );

		$_GET     = array();
		$_POST    = array();
		$_REQUEST = array();
	}

	/** Reset request and form state. */
	public function tear_down(): void {
		$_GET     = array();
		$_POST    = array();
		$_REQUEST = array();
		acf_set_form_data( 'post_id', 0 );
		acf_remove_local_field( 'field_nonce_repeater' );
		acf_get_store( 'values' )->reset();
		acf_get_store( 'fields' )->reset();
		$GLOBALS['current_screen'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Resetting globals in tests.
		parent::tear_down();
	}

	/** The nonce loads rows for the object the field was rendered for. */
	public function test_nonce_loads_rows_for_rendered_object() {
		$nonce = $this->render_nonce( $this->post_a );

		$response = $this->query_rows( $nonce, $this->post_a );

		$this->assertTrue( $response['success'] );
		$this->assertCount( 1, $response['data']['rows'] );
	}

	/** The nonce does not load rows for another object the user can edit. */
	public function test_nonce_rejected_for_other_object() {
		$nonce = $this->render_nonce( $this->post_a );

		$response = $this->query_rows( $nonce, $this->post_b );

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid nonce.', $response['data']['error'] );
	}

	/** A nonce minted without an object is rejected. */
	public function test_unbound_nonce_rejected() {
		$nonce = wp_create_nonce( 'acf_field_repeater_field_nonce_repeater' );

		$response = $this->query_rows( $nonce, $this->post_a );

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid nonce.', $response['data']['error'] );
	}

	/**
	 * Creates a post with one Repeater row.
	 *
	 * @param string $text The row text.
	 * @return int
	 */
	private function create_post_with_row( $text ) {
		$post_id = wp_insert_post(
			array(
				'post_title'  => $text,
				'post_status' => 'publish',
				'post_author' => 1,
			)
		);

		update_post_meta( $post_id, 'nonce_repeater', 1 );
		update_post_meta( $post_id, '_nonce_repeater', 'field_nonce_repeater' );
		update_post_meta( $post_id, 'nonce_repeater_0_text', $text );
		update_post_meta( $post_id, '_nonce_repeater_0_text', 'field_nonce_repeater_text' );

		return $post_id;
	}

	/**
	 * Renders the Repeater for a post and returns its nonce.
	 *
	 * @param int $post_id The post ID.
	 * @return string
	 */
	private function render_nonce( $post_id ) {
		acf_set_form_data( 'post_id', $post_id );

		ob_start();
		acf_render_fields( array( acf_get_field( 'field_nonce_repeater' ) ), $post_id );
		$html = (string) ob_get_clean();

		$this->assertSame( 1, preg_match( '/data-nonce="([^"]+)"/', $html, $matches ) );

		return $matches[1];
	}

	/**
	 * Calls the rows handler and returns its JSON response.
	 *
	 * @param string $nonce   The nonce.
	 * @param int    $post_id The post ID sent with the request.
	 * @return array
	 * @throws RuntimeException If the handler raises an unrelated exception.
	 */
	private function query_rows( $nonce, $post_id ) {
		$request  = array(
			'field_key'     => 'field_nonce_repeater',
			'field_name'    => 'nonce_repeater',
			'field_prefix'  => 'acf',
			'post_id'       => (string) $post_id,
			'rows_per_page' => '1',
			'paged'         => '1',
			'nonce'         => $nonce,
		);
		$_POST    = $request;
		$_REQUEST = $request;

		$halt_marker = 'repeater_nonce_ajax_halt';
		$force_ajax  = static function () {
			return true;
		};
		$halt_ajax   = static function () use ( $halt_marker ) {
			return static function () use ( $halt_marker ) {
				throw new RuntimeException( esc_html( $halt_marker ) );
			};
		};

		add_filter( 'wp_doing_ajax', $force_ajax );
		add_filter( 'wp_die_ajax_handler', $halt_ajax, 100 );

		ob_start();
		try {
			acf_get_field_type( 'repeater' )->ajax_get_rows();
		} catch ( RuntimeException $exception ) {
			if ( $halt_marker !== $exception->getMessage() ) {
				throw $exception;
			}
		} finally {
			$output = (string) ob_get_clean();
			remove_filter( 'wp_die_ajax_handler', $halt_ajax, 100 );
			remove_filter( 'wp_doing_ajax', $force_ajax );
		}

		$response = json_decode( $output, true );
		$this->assertIsArray( $response );

		return $response;
	}
}
