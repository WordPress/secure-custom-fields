<?php
/**
 * Tests that SCF fields can't change the post meta WordPress uses to find attachment files.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

acf_include( 'includes/forms/form-attachment.php' );

/**
 * Class Test_Protected_Post_Meta
 *
 * @group meta
 * @group security
 *
 * @covers ::scf_is_protected_post_meta_key
 * @covers \SCF\Meta\Post
 */
class Test_Protected_Post_Meta extends BaseTestCase {

	private const GROUP_KEY = 'group_scf_protected_post_meta';

	/**
	 * Attachment owned by the author.
	 *
	 * @var integer
	 */
	private $attachment_id;

	/**
	 * The attachment's own file.
	 *
	 * @var string
	 */
	private $own_file;

	/**
	 * A file outside the uploads directory that must survive.
	 *
	 * @var string
	 */
	private $canary;

	/**
	 * Creates an author, their attachment with a real file, and a file outside uploads.
	 */
	public function set_up(): void {
		parent::set_up();

		if ( ! class_exists( 'ACF_Location_Attachment' ) ) {
			acf_include( 'includes/locations/class-acf-location-attachment.php' );
		}
		if ( ! class_exists( 'acf_field_text' ) ) {
			acf_include( 'includes/fields/class-acf-field-text.php' );
		} elseif ( ! has_filter( 'acf/update_value/type=text' ) ) {
			acf_register_field_type( 'acf_field_text' );
		}

		$author_id = wp_insert_user(
			array(
				'user_login' => 'ppm_author_' . uniqid(),
				'user_pass'  => 'password',
				'user_email' => 'ppm_' . uniqid() . '@example.com',
				'role'       => 'author',
			)
		);

		$relative       = '2026/11/carrier-' . uniqid() . '.txt';
		$this->own_file = wp_get_upload_dir()['basedir'] . '/' . $relative;
		if ( ! is_dir( dirname( $this->own_file ) ) ) {
			mkdir( dirname( $this->own_file ), 0777, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- wp_mkdir_p() rejects the `..` in the test uploads path.
		}
		file_put_contents( $this->own_file, 'own file' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

		$this->attachment_id = wp_insert_attachment(
			array(
				'post_title'     => 'carrier',
				'post_mime_type' => 'text/plain',
				'post_status'    => 'inherit',
				'post_author'    => $author_id,
			),
			$relative
		);
		wp_update_attachment_metadata( $this->attachment_id, array( 'file' => $relative ) );

		$this->canary = sys_get_temp_dir() . '/scf-ppm-canary-' . uniqid() . '.txt';
		file_put_contents( $this->canary, 'canary' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

		wp_set_current_user( $author_id );
	}

	/**
	 * Restores global state.
	 */
	public function tear_down(): void {
		acf_remove_local_field_group( self::GROUP_KEY );
		wp_set_current_user( 0 );
		$_POST = array();
		foreach ( array( $this->canary, $this->own_file ) as $file ) {
			if ( file_exists( $file ) ) {
				wp_delete_file( $file );
			}
		}

		parent::tear_down();
	}

	/**
	 * Saves the attachment edit form with one Text field per submitted name, as an author.
	 *
	 * @param array $values Submitted values, keyed by field name.
	 */
	private function save_attachment_form( array $values ): void {
		$fields = array();
		$acf    = array();
		foreach ( $values as $name => $value ) {
			$key         = 'field_ppm_' . md5( $name );
			$fields[]    = array(
				'key'  => $key,
				'name' => $name,
				'type' => 'text',
			);
			$acf[ $key ] = $value;
		}

		acf_add_local_field_group(
			array(
				'key'      => self::GROUP_KEY,
				'title'    => 'Attachment processing',
				'fields'   => $fields,
				'location' => array(
					array(
						array(
							'param'    => 'attachment',
							'operator' => '==',
							'value'    => 'all',
						),
					),
				),
			)
		);

		$_POST = array(
			'_acf_screen'  => 'attachment',
			'_acf_post_id' => $this->attachment_id,
			'_acf_nonce'   => wp_create_nonce( 'attachment' ),
			'acf'          => $acf,
		);

		( new acf_form_attachment() )->save_attachment( array( 'ID' => $this->attachment_id ), array() );
	}

	/**
	 * An author can't repoint their attachment at another file, so deleting it only deletes its own file.
	 */
	public function test_author_cannot_repoint_attachment_file(): void {
		$metadata = wp_get_attachment_metadata( $this->attachment_id );

		$this->save_attachment_form(
			array(
				'_wp_attached_file'       => $this->canary,
				'_wp_attachment_metadata' => array( 'thumb' => basename( $this->canary ) ),
			)
		);

		$this->assertSame( $this->own_file, get_attached_file( $this->attachment_id ) );
		$this->assertSame( $metadata, wp_get_attachment_metadata( $this->attachment_id ) );

		wp_delete_attachment( $this->attachment_id, true );

		$this->assertFileExists( $this->canary, 'No file outside uploads is deleted.' );
		$this->assertFileDoesNotExist( $this->own_file, 'The attachment file is deleted.' );
	}

	/**
	 * Ordinary fields, their references, and fields named after other core post meta still save.
	 */
	public function test_other_fields_still_save(): void {
		$this->save_attachment_form(
			array(
				'credit'            => 'Photo by me',
				'_thumbnail_id'     => '12',
				'_wp_page_template' => 'full-width.php',
			)
		);

		$this->assertSame( 'Photo by me', get_post_meta( $this->attachment_id, 'credit', true ) );
		$this->assertSame( 'field_ppm_' . md5( 'credit' ), get_post_meta( $this->attachment_id, '_credit', true ) );
		$this->assertSame( '12', get_post_meta( $this->attachment_id, '_thumbnail_id', true ) );
		$this->assertSame( 'full-width.php', get_post_meta( $this->attachment_id, '_wp_page_template', true ) );
	}

	/**
	 * Other spellings, references, copied meta, deletes and the legacy helpers can't change the protected keys either,
	 * but can read them.
	 */
	public function test_other_write_paths_refuse_protected_keys(): void {
		$instance = acf_get_meta_instance( 'post' );
		$relative = get_post_meta( $this->attachment_id, '_wp_attached_file', true );
		$metadata = get_post_meta( $this->attachment_id, '_wp_attachment_metadata', true );

		// WorDBless stores keys case-sensitively, so this only shows the write is refused, not a database match.
		$this->assertFalse( $instance->update_value( $this->attachment_id, array( 'name' => '_WP_Attached_File' ), $this->canary ) );

		// A field named without the underscore stores its reference under the protected key.
		$this->assertFalse( $instance->update_reference( $this->attachment_id, 'wp_attached_file', 'field_x' ) );
		$this->assertFalse( $instance->delete_reference( $this->attachment_id, 'wp_attachment_metadata' ) );
		$this->assertFalse( $instance->delete_value( $this->attachment_id, array( 'name' => '_wp_attachment_metadata' ) ) );
		$instance->update_meta( $this->attachment_id, array( '_wp_attachment_backup_sizes' => array( array( 'file' => 'x' ) ) ) );

		$this->assertFalse( acf_update_metadata( $this->attachment_id, '_wp\\_attached_file', $this->canary ) );
		$this->assertFalse( acf_update_metadata( $this->attachment_id, 'wp_attached_file', 'field_x', true ) );
		$this->assertFalse( acf_delete_metadata( $this->attachment_id, '_wp_attachment_metadata' ) );

		$this->assertSame( $relative, get_post_meta( $this->attachment_id, '_wp_attached_file', true ) );
		$this->assertSame( $metadata, get_post_meta( $this->attachment_id, '_wp_attachment_metadata', true ) );
		$this->assertSame( '', get_post_meta( $this->attachment_id, '_wp_attachment_backup_sizes', true ) );
		$this->assertSame( $relative, acf_get_metadata( $this->attachment_id, '_wp_attached_file' ), 'Reads are not blocked.' );
	}

	/**
	 * Writes refuse keys the database matches to a protected row, and posts other than attachments skip that lookup.
	 *
	 * WorDBless has no collation, so the row lookup's answer is stubbed.
	 */
	public function test_writes_check_the_rows_they_would_change(): void {
		global $wpdb;

		$post_id = wp_insert_post(
			array(
				'post_title'  => 'Not an attachment',
				'post_status' => 'publish',
			)
		);

		// The stub below can't load posts, so load them first.
		get_post( $post_id );
		get_post( $this->attachment_id );

		$original = $wpdb;
		$wpdb     = new class( $original ) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Test stub.
			/**
			 * Keys the row lookup returns.
			 *
			 * @var array
			 */
			public $rows = array();

			/**
			 * The wrapped database.
			 *
			 * @var object
			 */
			private $db;

			/**
			 * Wraps the test database.
			 *
			 * @param object $db The test database.
			 */
			public function __construct( $db ) {
				$this->db = $db;
			}

			/**
			 * Reads properties of the wrapped database.
			 *
			 * @param string $name Property name.
			 * @return mixed
			 */
			public function __get( $name ) {
				return $this->db->$name;
			}

			/**
			 * Checks properties of the wrapped database.
			 *
			 * @param string $name Property name.
			 * @return boolean
			 */
			public function __isset( $name ) {
				return isset( $this->db->$name );
			}

			/**
			 * Keeps the query as is.
			 *
			 * @param string $query Query.
			 * @return string
			 */
			public function prepare( $query ) {
				return $query;
			}

			/**
			 * Returns the row lookup result.
			 *
			 * @return array
			 */
			public function get_col() {
				return $this->rows;
			}
		};

		try {
			// For example, utf8mb4_lithuanian_ci treats `y` as `i`.
			$wpdb->rows = array( '_wp_attached_file' );
			$this->assertTrue( scf_is_protected_post_meta_key( '_wp_attached_fyle', $this->attachment_id ) );
			$this->assertFalse( scf_is_protected_post_meta_key( '_wp_attached_fyle', $post_id ), 'Posts other than attachments skip the lookup.' );
		} finally {
			$wpdb = $original; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Test stub.
		}
	}
}
