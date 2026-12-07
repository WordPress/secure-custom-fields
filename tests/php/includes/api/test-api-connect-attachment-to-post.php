<?php
/**
 * Tests that saving a File or Image field only re-parents attachments the user may edit.
 *
 * @package wordpress/secure-custom-fields
 *
 * phpcs:disable WordPress.WP.AlternativeFunctions -- Tests use throwaway file fixtures.
 */

use WorDBless\BaseTestCase;

/**
 * Tests the capability check applied when a field value connects an attachment to a post.
 *
 * @group api
 * @group media
 * @group security
 *
 * @covers ::acf_connect_attachment_to_post
 * @covers ::acf_upload_files
 */
class Test_API_Connect_Attachment_To_Post extends BaseTestCase {

	/** Test field key. */
	private const FIELD_KEY = 'field_scf_connect_file';

	/**
	 * Post IDs created by the current test.
	 *
	 * @var int[]
	 */
	private $post_ids = array();

	/**
	 * Path to the temporary upload fixture.
	 *
	 * @var string
	 */
	private $temp_file = '';

	/**
	 * Upload overrides callback.
	 *
	 * @var callable
	 */
	private $upload_overrides;

	/**
	 * Set up the field and isolated request state.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		$_FILES   = array();
		$_POST    = array();
		$_REQUEST = array();

		$this->post_ids = array();

		// Hooks are restored between tests, so a field type instantiated earlier has lost its filters.
		if ( ! class_exists( 'acf_field_file' ) ) {
			acf_include( 'includes/fields/class-acf-field-file.php' );
		} elseif ( ! has_filter( 'acf/update_value/type=file' ) ) {
			acf_register_field_type( 'acf_field_file' );
		}

		acf_add_local_field(
			array(
				'key'  => self::FIELD_KEY,
				'name' => 'scf_connect_file',
				'type' => 'file',
			)
		);

		$this->upload_overrides = function ( $overrides ) {
			$overrides['upload_error_handler'] = array( $this, 'mock_upload_error_as_success' );
			return $overrides;
		};
		add_filter( 'wp_handle_upload_overrides', $this->upload_overrides );
	}

	/**
	 * Clean up request state and test data.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		remove_filter( 'wp_handle_upload_overrides', $this->upload_overrides );
		acf_remove_local_field( self::FIELD_KEY );
		acf_set_data( 'acf_uploaded_attachments', array() );
		wp_set_current_user( 0 );

		foreach ( $this->post_ids as $post_id ) {
			wp_delete_post( $post_id, true );
		}

		if ( $this->temp_file && file_exists( $this->temp_file ) ) {
			unlink( $this->temp_file );
		}

		$_FILES   = array();
		$_POST    = array();
		$_REQUEST = array();

		parent::tear_down();
	}

	/**
	 * A submitted value naming another user's unattached attachment does not re-parent it.
	 *
	 * @return void
	 */
	public function test_submitted_value_does_not_connect_attachment_user_cannot_edit(): void {
		$attachment_id = $this->create_attachment( 1 );
		$contributor   = $this->create_user( 'contributor' );
		$draft_id      = $this->create_post( $contributor, 'draft' );

		wp_set_current_user( $contributor );
		$this->save_submitted_value( $draft_id, $attachment_id );

		$this->assertSame( $attachment_id, (int) get_field( self::FIELD_KEY, $draft_id, false ), 'The field value itself is still saved.' );
		$this->assertSame( 0, get_post( $attachment_id )->post_parent, 'The attachment must stay unattached.' );
	}

	/**
	 * A submitted value naming an attachment the user can edit still connects it.
	 *
	 * @return void
	 */
	public function test_submitted_value_connects_attachment_user_can_edit(): void {
		$attachment_id = $this->create_attachment( 1 );
		$editor        = $this->create_user( 'editor' );
		$post_id       = $this->create_post( $editor, 'draft' );

		wp_set_current_user( $editor );
		$this->save_submitted_value( $post_id, $attachment_id );

		$this->assertSame( $post_id, get_post( $attachment_id )->post_parent );
	}

	/**
	 * A file uploaded through the basic uploader in the same request is connected.
	 *
	 * @return void
	 */
	public function test_upload_in_same_request_is_connected_for_uploader_without_edit_cap(): void {
		$contributor = $this->create_user( 'contributor' );
		$draft_id    = $this->create_post( $contributor, 'draft' );

		wp_set_current_user( $contributor );
		$this->prepare_upload_request( 'hello', 'hello.txt', $draft_id );
		acf_save_post( $draft_id );

		$attachment_id    = (int) get_field( self::FIELD_KEY, $draft_id, false );
		$this->post_ids[] = $attachment_id;

		$this->assertGreaterThan( 0, $attachment_id, 'The upload is saved as the field value.' );
		$this->assertSame( $draft_id, get_post( $attachment_id )->post_parent, 'The upload is attached to the post being saved.' );
	}

	/**
	 * A subscriber given upload_files, who cannot edit posts, still connects a file they uploaded
	 * earlier through the media modal, but not another user's file.
	 *
	 * @return void
	 */
	public function test_submitted_value_connects_own_upload_for_user_without_edit_posts(): void {
		$subscriber = $this->create_user( 'subscriber' );
		get_user_by( 'id', $subscriber )->add_cap( 'upload_files' );
		$own_id   = $this->create_attachment( $subscriber );
		$other_id = $this->create_attachment( 1 );
		$post_id  = $this->create_post( 1, 'draft' );

		wp_set_current_user( $subscriber );
		$this->save_submitted_value( $post_id, $own_id );
		$this->save_submitted_value( $post_id, $other_id );

		$this->assertSame( $post_id, get_post( $own_id )->post_parent, 'Their own upload is attached.' );
		$this->assertSame( 0, get_post( $other_id )->post_parent, 'Another user\'s file stays unattached.' );
	}

	/**
	 * A logged-out acf_form() visitor's upload is connected to the post the form creates.
	 *
	 * @return void
	 */
	public function test_upload_by_visitor_is_connected(): void {
		$post_id = $this->create_post( 0, 'draft' );

		wp_set_current_user( 0 );
		$this->prepare_upload_request( 'hello', 'hello.txt', $post_id );
		acf_save_post( $post_id );

		$attachment_id    = (int) get_field( self::FIELD_KEY, $post_id, false );
		$this->post_ids[] = $attachment_id;

		$this->assertGreaterThan( 0, $attachment_id );
		$this->assertSame( $post_id, get_post( $attachment_id )->post_parent );
	}

	/**
	 * A logged-out acf_form() visitor naming a library attachment does not re-parent it.
	 *
	 * @return void
	 */
	public function test_submitted_value_by_visitor_does_not_connect_attachment(): void {
		$attachment_id = $this->create_attachment( 1 );
		$post_id       = $this->create_post( 0, 'draft' );

		wp_set_current_user( 0 );
		$this->save_submitted_value( $post_id, $attachment_id );

		$this->assertSame( 0, get_post( $attachment_id )->post_parent );
	}

	/**
	 * Values written by code with no user, such as WP-CLI or cron, connect attachments as before.
	 *
	 * @return void
	 */
	public function test_programmatic_update_without_user_connects_attachment(): void {
		$attachment_id = $this->create_attachment( 1 );
		$post_id       = $this->create_post( 1, 'publish' );

		wp_set_current_user( 0 );
		update_field( self::FIELD_KEY, $attachment_id, $post_id );

		$this->assertSame( $post_id, get_post( $attachment_id )->post_parent );
	}

	/**
	 * Saves the field through acf_save_post() the way a submitted form does.
	 *
	 * @param int $post_id       The post being saved.
	 * @param int $attachment_id The submitted attachment ID.
	 * @return void
	 */
	private function save_submitted_value( int $post_id, int $attachment_id ): void {
		$_POST['acf'] = array( self::FIELD_KEY => (string) $attachment_id );
		acf_save_post( $post_id );
	}

	/**
	 * Creates an unattached attachment owned by the given user.
	 *
	 * @param int $author_id The attachment author.
	 * @return int
	 */
	private function create_attachment( int $author_id ): int {
		$attachment_id = wp_insert_post(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_title'     => 'Press kit',
				'post_author'    => $author_id,
				'post_mime_type' => 'text/plain',
			)
		);
		$this->assertIsInt( $attachment_id );
		$this->post_ids[] = $attachment_id;

		return $attachment_id;
	}

	/**
	 * Creates a post owned by the given user.
	 *
	 * @param int    $author_id The post author.
	 * @param string $status    The post status.
	 * @return int
	 */
	private function create_post( int $author_id, string $status ): int {
		$post_id = wp_insert_post(
			array(
				'post_title'  => 'Connect attachment test',
				'post_status' => $status,
				'post_author' => $author_id,
			)
		);
		$this->assertIsInt( $post_id );
		$this->post_ids[] = $post_id;

		return $post_id;
	}

	/**
	 * Creates a user with the given role.
	 *
	 * @param string $role Role name.
	 * @return int
	 */
	private function create_user( string $role ): int {
		$user_id = wp_insert_user(
			array(
				'user_login' => $role . '_' . uniqid(),
				'user_pass'  => 'password',
				'role'       => $role,
			)
		);
		$this->assertIsInt( $user_id );

		return $user_id;
	}

	/**
	 * Treats the mocked upload as a success, bypassing the move that wp_handle_upload() cannot do here.
	 *
	 * @param array  $file    Uploaded file data.
	 * @param string $message Upload validation error message.
	 * @return array
	 */
	public function mock_upload_error_as_success( &$file, $message ) {
		unset( $message );

		return array(
			'file' => $file['tmp_name'],
			'url'  => 'https://example.test/' . basename( $file['tmp_name'] ),
			'type' => 'text/plain',
		);
	}

	/**
	 * Populate a valid nonce and an upload fixture with the given bytes.
	 *
	 * @param string $contents The file bytes.
	 * @param string $name     The uploaded file name.
	 * @param int    $post_id  The post the uploader was rendered for.
	 * @return void
	 */
	private function prepare_upload_request( string $contents, string $name, int $post_id ): void {
		$this->temp_file = tempnam( sys_get_temp_dir(), 'scf-upload-' );
		$this->assertIsString( $this->temp_file );
		$this->assertNotFalse( file_put_contents( $this->temp_file, $contents ) );

		$nonce_name = self::FIELD_KEY . '_file_nonce';
		$nonce      = wp_create_nonce( acf_get_file_uploader_nonce_action( (string) $post_id, self::FIELD_KEY ) );

		$_FILES['acf']   = array(
			'name'     => array( self::FIELD_KEY => $name ),
			'type'     => array( self::FIELD_KEY => 'text/plain' ),
			'tmp_name' => array( self::FIELD_KEY => $this->temp_file ),
			'error'    => array( self::FIELD_KEY => UPLOAD_ERR_OK ),
			'size'     => array( self::FIELD_KEY => filesize( $this->temp_file ) ),
		);
		$_POST['acf']    = array(
			self::FIELD_KEY => '',
			$nonce_name     => $nonce,
		);
		$_REQUEST['acf'] = array( $nonce_name => $nonce );
	}
}
