<?php
/**
 * Tests for which attachments File, Image, Gallery and Icon Picker fields save, render and format for users
 * who can't read them.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

/**
 * Covers File, Image and Gallery fields that reference attachments of posts the user can't read.
 *
 * @group fields
 * @group security
 */
class Test_ACF_Attachment_Field_Readability extends BaseTestCase {

	/**
	 * Post IDs, including attachments.
	 *
	 * @var array
	 */
	private $posts = array();

	/** Set up fields, posts and attachments, as a logged-out visitor. */
	public function set_up(): void {
		parent::set_up();

		$field_types = array(
			'file'        => array( 'acf_field_file', 'includes/fields/class-acf-field-file.php' ),
			'image'       => array( 'acf_field_image', 'includes/fields/class-acf-field-image.php' ),
			'gallery'     => array( 'acf_field_gallery', 'includes/fields/class-acf-field-gallery.php' ),
			'icon_picker' => array( 'acf_field_icon_picker', 'includes/fields/class-acf-field-icon_picker.php' ),
			'repeater'    => array( 'acf_field_repeater', 'includes/fields/class-acf-field-repeater.php' ),
		);
		if ( ! class_exists( 'acf_repeater_table' ) ) {
			acf_include( 'includes/fields/class-acf-repeater-table.php' );
		}
		foreach ( $field_types as $type => list( $class, $file ) ) {
			if ( ! class_exists( $class ) ) {
				acf_include( $file );
			} elseif ( ! has_filter( "acf/update_value/type={$type}" ) ) {
				acf_register_field_type( $class );
			}
		}

		foreach ( array( 'file', 'image', 'gallery', 'icon_picker' ) as $type ) {
			acf_add_local_field(
				array(
					'key'           => "field_attachment_{$type}",
					'name'          => "attachment_{$type}",
					'type'          => $type,
					'return_format' => 'array',
					'preview_size'  => 'thumbnail',
					'library'       => 'all',
					'mime_types'    => '',
				)
			);
		}

		$this->posts['host'] = wp_insert_post(
			array(
				'post_title'  => 'Host',
				'post_status' => 'publish',
			)
		);
		foreach ( array( 'publish', 'private', 'draft' ) as $status ) {
			$parent_id              = wp_insert_post(
				array(
					'post_title'  => "Parent {$status}",
					'post_status' => $status,
				)
			);
			$this->posts[ $status ] = $this->create_attachment( $status, $parent_id );
			$this->posts[]          = $parent_id;
		}
		$this->posts['unattached'] = $this->create_attachment( 'unattached', 0 );

		add_filter( 'posts_pre_query', array( $this, 'filter_attachment_query' ), 10, 2 );
		wp_set_current_user( 0 );
	}

	/** Remove fixtures. */
	public function tear_down(): void {
		remove_filter( 'posts_pre_query', array( $this, 'filter_attachment_query' ), 10 );

		foreach ( array( 'file', 'image', 'gallery', 'icon_picker' ) as $type ) {
			acf_remove_local_field( "field_attachment_{$type}" );
		}
		foreach ( $this->posts as $post_id ) {
			wp_delete_post( $post_id, true );
		}

		acf_set_data( 'acf_stored_post_ids_snapshots', array() );
		acf_get_store( 'values' )->reset();
		acf_reset_validation_errors();
		unset( $_POST['_acf_post_id'] );
		wp_set_current_user( 0 );

		parent::tear_down();
	}

	/** A visitor submitting a form can't save media of private or draft posts, but can save readable media. */
	public function test_submitted_save_drops_new_unreadable_attachments() {
		foreach ( array( 'file', 'image' ) as $type ) {
			$this->assertSame( '', $this->save_submitted( $type, $this->posts['private'] ), $type );
			$this->assertSame( '', $this->save_submitted( $type, $this->posts['draft'] ), $type );
			$this->assertSame( (string) $this->posts['publish'], $this->save_submitted( $type, $this->posts['publish'] ), $type );
			$this->assertSame( (string) $this->posts['unattached'], $this->save_submitted( $type, $this->posts['unattached'] ), $type );
		}

		$this->assertSame(
			array( (string) $this->posts['publish'], (string) $this->posts['unattached'] ),
			$this->save_submitted( 'gallery', array( $this->posts['private'], $this->posts['publish'], $this->posts['draft'], $this->posts['unattached'] ) )
		);
	}

	/** A visitor can't save a Media Library icon they can't read, unless the field already stores it. */
	public function test_submitted_save_drops_new_unreadable_icon() {
		$icon  = static function ( $type, $attachment_id ) {
			return array(
				'type'  => $type,
				'value' => (string) $attachment_id,
			);
		};
		$empty = $icon( '', '' );

		$this->assertSame( $empty, $this->save_submitted( 'icon_picker', $icon( 'media_library', $this->posts['private'] ) ) );
		$this->assertSame( $empty, $this->save_submitted( 'icon_picker', $icon( 'media_library', $this->posts['draft'] ) ) );

		$readable = $icon( 'media_library', $this->posts['publish'] );
		$this->assertSame( $readable, $this->save_submitted( 'icon_picker', $readable ) );

		// Saving the ID as a URL icon first doesn't count as a stored attachment.
		$url = $icon( 'url', $this->posts['private'] );
		$this->assertSame( $url, $this->save_submitted( 'icon_picker', $url ) );
		$this->assertSame( $empty, $this->save_submitted( 'icon_picker', $icon( 'media_library', $this->posts['private'] ) ) );

		$stored = $icon( 'media_library', $this->posts['private'] );
		acf_update_value( $stored, $this->posts['host'], acf_get_field( 'field_attachment_icon_picker' ) );
		$this->assertSame( $stored, $this->save_submitted( 'icon_picker', $stored ) );
	}

	/** Media the visitor can't read is kept when it's already stored in the field, even if its Repeater row moves. */
	public function test_submitted_save_keeps_stored_attachment_in_moved_repeater_row() {
		acf_add_local_field(
			array(
				'key'        => 'field_attachment_repeater',
				'name'       => 'attachment_repeater',
				'type'       => 'repeater',
				'sub_fields' => array(
					array(
						'key'           => 'field_attachment_repeater_image',
						'name'          => 'image',
						'type'          => 'image',
						'return_format' => 'id',
					),
				),
			)
		);
		$field   = acf_get_field( 'field_attachment_repeater' );
		$host_id = $this->posts['host'];
		$row     = static function ( $attachment_id ) {
			return array( 'field_attachment_repeater_image' => $attachment_id );
		};

		acf_update_value( array( $row( $this->posts['publish'] ), $row( $this->posts['private'] ) ), $host_id, $field );
		acf_get_store( 'values' )->reset();

		// The test datastore can't list all of a post's meta, so supply what's stored as acf_get_meta() would return it.
		$meta = array();
		foreach ( array( 'attachment_repeater', 'attachment_repeater_0_image', 'attachment_repeater_1_image' ) as $name ) {
			$meta[ $name ]       = get_post_meta( $host_id, $name, true );
			$meta[ '_' . $name ] = get_post_meta( $host_id, '_' . $name, true );
		}
		$load_meta = static function () use ( $meta ) {
			return $meta;
		};
		add_filter( 'acf/pre_load_meta', $load_meta );

		// The rows are swapped, so the private attachment is saved to a row that stored the public one.
		$submitted = array( $row( $this->posts['private'] ), $row( $this->posts['publish'] ), $row( $this->posts['draft'] ) );
		_acf_save_submitted_values(
			static function () use ( $submitted, $host_id, $field ) {
				acf_update_value( $submitted, $host_id, $field );
			}
		);
		remove_filter( 'acf/pre_load_meta', $load_meta );
		acf_remove_local_field( 'field_attachment_repeater_image' );
		acf_remove_local_field( 'field_attachment_repeater' );

		$this->assertSame( (string) $this->posts['private'], $this->stored( 'attachment_repeater_0_image' ) );
		$this->assertSame( (string) $this->posts['publish'], $this->stored( 'attachment_repeater_1_image' ) );
		$this->assertSame( '', $this->stored( 'attachment_repeater_2_image' ) );
	}

	/** A user who can edit a post can use media someone else uploaded to it. */
	public function test_media_uploaded_by_someone_else_to_the_users_post_is_readable() {
		$users = array();
		foreach ( array( 'author', 'editor' ) as $role ) {
			$users[ $role ] = wp_insert_user(
				array(
					'user_login' => "attachment_{$role}",
					'user_pass'  => 'password',
					'role'       => $role,
				)
			);
		}
		$draft_id = wp_insert_post(
			array(
				'post_title'  => 'Author draft',
				'post_status' => 'draft',
				'post_author' => $users['author'],
			)
		);
		wp_set_current_user( $users['editor'] );
		$attachment_id = $this->create_attachment( 'shared', $draft_id );
		$this->posts[] = $draft_id;
		$this->posts[] = $attachment_id;

		wp_set_current_user( $users['author'] );

		$this->assertStringNotContainsString( acf_get_restricted_post_title(), $this->render( 'file', $attachment_id ) );
		$this->assertSame( (string) $attachment_id, $this->save_submitted( 'image', $attachment_id ) );
	}

	/** Submitting media the visitor can't read shows a validation error, unless it's already stored in the field. */
	public function test_validation_rejects_new_unreadable_attachments() {
		$this->log_in_as_host_author();
		$_POST['_acf_post_id'] = (string) $this->posts['host'];
		update_field( 'field_attachment_file', $this->posts['draft'], $this->posts['host'] );

		$this->assertFalse( $this->validate( 'file', (string) $this->posts['private'] ) );
		$this->assertSame(
			'You do not have permission to use the selected media.',
			acf_get_validation_error( 'acf[field_attachment_file]' )['message']
		);
		$this->assertFalse( $this->validate( 'image', (string) $this->posts['draft'] ) );
		$this->assertFalse( $this->validate( 'gallery', array( (string) $this->posts['publish'], (string) $this->posts['private'] ) ) );

		$this->assertTrue( $this->validate( 'file', (string) $this->posts['draft'] ), 'Stored media' );
		$this->assertTrue( $this->validate( 'image', (string) $this->posts['publish'] ), 'Readable media' );
		$this->assertTrue( $this->validate( 'gallery', array( (string) $this->posts['publish'], (string) $this->posts['unattached'] ) ), 'Readable media' );

		// The stored IDs are recorded once for the whole validation, and discarded when it finishes.
		$this->assertArrayHasKey( (string) $this->posts['host'], acf_get_data( 'acf_stored_post_ids_snapshots' ) );
		$this->assertSame( PHP_INT_MAX, has_action( 'acf/validate_save_post', 'scf_clear_validated_post_ids_snapshot' ) );
		scf_clear_validated_post_ids_snapshot();
		$this->assertArrayNotHasKey( (string) $this->posts['host'], acf_get_data( 'acf_stored_post_ids_snapshots' ) );
	}

	/** In a Repeater row, media already stored in the sub field passes validation and new media the visitor can't read doesn't. */
	public function test_validation_matches_stored_media_in_repeater_rows() {
		acf_add_local_field(
			array(
				'key'        => 'field_attachment_repeater',
				'name'       => 'attachment_repeater',
				'type'       => 'repeater',
				'sub_fields' => array(
					array(
						'key'           => 'field_attachment_repeater_image',
						'name'          => 'image',
						'type'          => 'image',
						'return_format' => 'id',
					),
				),
			)
		);
		acf_update_value(
			array( array( 'field_attachment_repeater_image' => $this->posts['private'] ) ),
			$this->posts['host'],
			acf_get_field( 'field_attachment_repeater' )
		);

		// The test datastore can't list all of a post's meta, so supply what's stored as acf_get_meta() would return it.
		$meta = array();
		foreach ( array( 'attachment_repeater', 'attachment_repeater_0_image' ) as $name ) {
			$meta[ $name ]       = get_post_meta( $this->posts['host'], $name, true );
			$meta[ '_' . $name ] = get_post_meta( $this->posts['host'], '_' . $name, true );
		}
		$load_meta = static function () use ( $meta ) {
			return $meta;
		};
		add_filter( 'acf/pre_load_meta', $load_meta );

		$this->log_in_as_host_author();
		$_POST['_acf_post_id'] = (string) $this->posts['host'];
		$sub_field             = acf_get_field( 'field_attachment_repeater_image' );
		$input                 = 'acf[field_attachment_repeater][row-0][field_attachment_repeater_image]';
		$stored                = acf_validate_value( (string) $this->posts['private'], $sub_field, $input );
		$new                   = acf_validate_value( (string) $this->posts['draft'], $sub_field, $input );

		remove_filter( 'acf/pre_load_meta', $load_meta );
		acf_remove_local_field( 'field_attachment_repeater_image' );
		acf_remove_local_field( 'field_attachment_repeater' );

		$this->assertTrue( $stored );
		$this->assertFalse( $new );
	}

	/** Media isn't checked when the save target is unknown or the user can't edit it, or the save is trusted. */
	public function test_validation_skips_unknown_targets_and_trusted_saves() {
		$this->assertTrue( $this->validate( 'file', (string) $this->posts['private'] ), 'No _acf_post_id' );

		// Otherwise the result would tell a visitor whether media is stored in a post they can't edit.
		$_POST['_acf_post_id'] = (string) $this->posts['host'];
		$this->assertTrue( $this->validate( 'file', (string) $this->posts['private'] ), 'Target the user cannot edit' );

		// Nav menu items save each value to the item, not to the menu in _acf_post_id.
		$this->log_in_as_host_author();
		$this->assertTrue( $this->validate( 'file', (string) $this->posts['private'], 'menu-item-acf[1][field_attachment_file]' ), 'Nav menu item' );

		add_filter( 'acf/is_trusted_save_context', '__return_true' );
		$trusted = $this->validate( 'file', (string) $this->posts['private'] );
		remove_filter( 'acf/is_trusted_save_context', '__return_true' );
		$this->assertTrue( $trusted, 'Trusted save' );
	}

	/** Fields show stored media the visitor can't read as restricted, without its title, filename or URL, and keep its ID. */
	public function test_render_hides_unreadable_attachments() {
		foreach ( array( 'file', 'image', 'gallery' ) as $type ) {
			foreach ( array( 'private', 'draft' ) as $status ) {
				$html = $this->render( $type, $this->posts[ $status ] );

				$this->assertStringNotContainsString( "Secret {$status} title", $html, "{$type}, {$status}" );
				$this->assertStringNotContainsString( "secret-{$status}.jpg", $html, "{$type}, {$status}" );
				$this->assertStringContainsString( acf_get_restricted_post_title(), $html, "{$type}, {$status}" );
				$this->assertStringContainsString( 'value="' . $this->posts[ $status ] . '"', $html, "{$type}, {$status}" );
				$this->assertStringNotContainsString( 'src=""', $html, "{$type}, {$status}" );
			}

			$html = $this->render( $type, $this->posts['publish'] );
			$this->assertStringContainsString( 'secret-publish', $html, $type );
			$this->assertStringNotContainsString( acf_get_restricted_post_title(), $html, $type );
		}
	}

	/**
	 * Answers attachment queries, as WorDBless has no database.
	 *
	 * @param array|null $posts The posts to return instead of querying.
	 * @param WP_Query   $query The query.
	 * @return array|null
	 */
	public function filter_attachment_query( $posts, $query ) {
		$ids = $query->get( 'post__in' );

		return $ids ? array_values( array_filter( array_map( 'get_post', $ids ) ) ) : $posts;
	}

	/**
	 * Saves a value as ACF does for a submitted form, and returns what was stored.
	 *
	 * @param string $type  The field type.
	 * @param mixed  $value The submitted value.
	 * @return mixed
	 */
	private function save_submitted( $type, $value ) {
		$field   = acf_get_field( "field_attachment_{$type}" );
		$host_id = $this->posts['host'];

		_acf_save_submitted_values(
			static function () use ( $value, $host_id, $field ) {
				acf_update_value( $value, $host_id, $field );
			}
		);
		_acf_clear_stored_post_ids_snapshot( $host_id );
		acf_get_store( 'values' )->reset();

		return $this->stored( $field['name'] );
	}

	/**
	 * Returns a stored value with its IDs as strings, as the database returns them.
	 *
	 * @param string $name The meta name.
	 * @return mixed
	 */
	private function stored( $name ) {
		$value = get_post_meta( $this->posts['host'], $name, true );

		return is_array( $value ) ? array_map( 'strval', $value ) : (string) $value;
	}

	/**
	 * Logs in as an author who owns the host post, so they can edit it but can't read other users' private
	 * or draft posts.
	 *
	 * @return void
	 */
	private function log_in_as_host_author() {
		$author_id = wp_insert_user(
			array(
				'user_login' => 'attachment_host_author',
				'user_pass'  => 'password',
				'role'       => 'author',
			)
		);
		wp_update_post(
			array(
				'ID'          => $this->posts['host'],
				'post_author' => $author_id,
			)
		);
		wp_set_current_user( $author_id );
	}

	/**
	 * Validates a submitted value as ACF does before saving a form.
	 *
	 * @param string $type  The field type.
	 * @param mixed  $value The submitted value.
	 * @param string $input The input name. Defaults to the field's input in an `acf[...]` form.
	 * @return boolean
	 */
	private function validate( $type, $value, $input = '' ) {
		acf_reset_validation_errors();

		return acf_validate_value( $value, acf_get_field( "field_attachment_{$type}" ), $input ? $input : "acf[field_attachment_{$type}]" );
	}

	/**
	 * Renders a field with the given attachment.
	 *
	 * @param string $type          The field type.
	 * @param int    $attachment_id The attachment ID.
	 * @return string
	 */
	private function render( $type, $attachment_id ) {
		$field          = acf_get_field( "field_attachment_{$type}" );
		$field['value'] = 'gallery' === $type ? array( $attachment_id ) : $attachment_id;
		$field['name']  = 'acf[' . $field['key'] . ']';
		$field['id']    = 'acf-' . $field['key'];
		$field['class'] = '';

		ob_start();
		acf_get_field_type( $type )->render_field( $field );
		return ob_get_clean();
	}

	/**
	 * Creates an image attachment.
	 *
	 * @param string $name      Name used in the title and filename.
	 * @param int    $parent_id The post it's attached to, or 0.
	 * @return int
	 */
	private function create_attachment( $name, $parent_id ) {
		$attachment_id = wp_insert_attachment(
			array(
				'post_title'     => "Secret {$name} title",
				'post_mime_type' => 'image/jpeg',
				'post_status'    => 'inherit',
			),
			"secret-{$name}.jpg",
			$parent_id
		);
		wp_update_attachment_metadata(
			$attachment_id,
			array(
				'width'  => 100,
				'height' => 100,
				'file'   => "secret-{$name}.jpg",
				'sizes'  => array(),
			)
		);

		return $attachment_id;
	}
}
