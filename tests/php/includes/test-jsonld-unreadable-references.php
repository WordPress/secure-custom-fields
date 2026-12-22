<?php
/**
 * Tests that JSON-LD output leaves out media and posts the visitor can't read.
 *
 * @package wordpress/secure-custom-fields
 */

use SCF\AI\GEO\GEO;
use WorDBless\BaseTestCase;

/**
 * Covers the JSON-LD formatters of fields that reference media or posts.
 *
 * @group fields
 * @group security
 */
class Test_Jsonld_Unreadable_References extends BaseTestCase {

	/**
	 * Post IDs by name, including attachments.
	 *
	 * @var array
	 */
	private $posts = array();

	/** Create posts and attachments, as a logged-out visitor. */
	public function set_up(): void {
		parent::set_up();

		$field_types = array(
			'image'        => array( 'acf_field_image', 'includes/fields/class-acf-field-image.php' ),
			'file'         => array( 'acf_field_file', 'includes/fields/class-acf-field-file.php' ),
			'gallery'      => array( 'acf_field_gallery', 'includes/fields/class-acf-field-gallery.php' ),
			'link'         => array( 'acf_field_link', 'includes/fields/class-acf-field-link.php' ),
			'post_object'  => array( 'acf_field_post_object', 'includes/fields/class-acf-field-post_object.php' ),
			'relationship' => array( 'acf_field_relationship', 'includes/fields/class-acf-field-relationship.php' ),
			'page_link'    => array( 'acf_field_page_link', 'includes/fields/class-acf-field-page_link.php' ),
			'group'        => array( 'acf_field__group', 'includes/fields/class-acf-field-group.php' ),
		);
		foreach ( $field_types as $type => list( $class, $file ) ) {
			if ( ! class_exists( $class ) ) {
				acf_include( $file );
			} elseif ( ! acf_get_field_type( $type ) ) {
				acf_register_field_type( $class );
			}
		}

		foreach ( array( 'publish', 'private', 'draft' ) as $status ) {
			$this->posts[ $status ]           = wp_insert_post(
				array(
					'post_title'   => "Post {$status}",
					'post_status'  => $status,
					'post_content' => "Body {$status}",
				)
			);
			$this->posts[ "image_{$status}" ] = $this->create_attachment( "image_{$status}", 'image/jpeg', $this->posts[ $status ] );
			$this->posts[ "file_{$status}" ]  = $this->create_attachment( "file_{$status}", 'application/pdf', $this->posts[ $status ] );
		}

		wp_set_current_user( 0 );
	}

	/** Remove fixtures. */
	public function tear_down(): void {
		foreach ( $this->posts as $post_id ) {
			wp_delete_post( $post_id, true );
		}
		wp_set_current_user( 0 );

		parent::tear_down();
	}

	/** Image JSON-LD leaves out media of private and draft posts, and keeps readable media as before. */
	public function test_image_leaves_out_unreadable_media() {
		foreach ( array( 'ImageObject', 'URL' ) as $format ) {
			$field = $this->field( 'image', array( 'schema_output_format' => $format ) );

			$this->assertNull( GEO::format_field_value_for_jsonld( $this->posts['image_private'], $field ), $format );
			$this->assertNull( GEO::format_field_value_for_jsonld( $this->posts['image_draft'], $field ), $format );
		}

		$url = wp_get_attachment_url( $this->posts['image_publish'] );
		$this->assertSame( $url, GEO::format_field_value_for_jsonld( $this->posts['image_publish'], $this->field( 'image', array( 'schema_output_format' => 'URL' ) ) ) );
		$this->assertSame(
			array(
				'@type'   => 'ImageObject',
				'url'     => $url,
				'width'   => 1200,
				'height'  => 800,
				'caption' => 'Alt image_publish',
				'name'    => 'Title image_publish',
			),
			GEO::format_field_value_for_jsonld( $this->posts['image_publish'], $this->field( 'image', array( 'schema_output_format' => 'ImageObject' ) ) )
		);
	}

	/** File JSON-LD leaves out media of private and draft posts, and keeps readable media as before. */
	public function test_file_leaves_out_unreadable_media() {
		$field = $this->field( 'file', array( 'schema_output_format' => 'MediaObject' ) );

		$this->assertNull( GEO::format_field_value_for_jsonld( $this->posts['file_private'], $field ) );
		$this->assertNull( GEO::format_field_value_for_jsonld( $this->posts['file_draft'], $field ) );
		$this->assertSame(
			array(
				'@type'          => 'MediaObject',
				'contentUrl'     => wp_get_attachment_url( $this->posts['file_publish'] ),
				'name'           => 'Title file_publish',
				'description'    => 'Description file_publish',
				'encodingFormat' => 'application/pdf',
			),
			GEO::format_field_value_for_jsonld( $this->posts['file_publish'], $field )
		);
	}

	/** Gallery JSON-LD keeps only the images the visitor can read. */
	public function test_gallery_keeps_only_readable_media() {
		$field = $this->field( 'gallery', array( 'schema_output_format' => 'URL' ) );

		$this->assertSame(
			array( wp_get_attachment_url( $this->posts['image_publish'] ) ),
			GEO::format_field_value_for_jsonld( array( $this->posts['image_private'], $this->posts['image_publish'], $this->posts['image_draft'] ), $field )
		);
		$this->assertNull( GEO::format_field_value_for_jsonld( array( $this->posts['image_private'] ), $field ) );
	}

	/** A legacy Link post ID is expanded only when the visitor can read the post; typed-in links are kept. */
	public function test_link_leaves_out_unreadable_legacy_post_id() {
		$field = $this->field( 'link', array( 'schema_output_format' => 'WebPage' ) );

		$this->assertNull( GEO::format_field_value_for_jsonld( (string) $this->posts['private'], $field ) );
		$this->assertNull( GEO::format_field_value_for_jsonld( (string) $this->posts['draft'], $field ) );
		$this->assertSame(
			array(
				'@type' => 'WebPage',
				'url'   => get_permalink( $this->posts['publish'] ),
				'name'  => 'Post publish',
			),
			GEO::format_field_value_for_jsonld( (string) $this->posts['publish'], $field )
		);

		// A title that looks like a post ID isn't one.
		$link = array(
			'title'  => (string) $this->posts['private'],
			'url'    => 'https://example.com/',
			'target' => '',
		);
		$this->assertSame(
			array(
				'@type' => 'WebPage',
				'url'   => 'https://example.com/',
				'name'  => (string) $this->posts['private'],
			),
			GEO::format_field_value_for_jsonld( $link, $field )
		);
	}

	/** Post Object, Relationship and Page Link JSON-LD keep only the posts the visitor can read. */
	public function test_relational_fields_keep_only_readable_posts() {
		$public = get_permalink( $this->posts['publish'] );

		foreach ( array( 'post_object', 'relationship', 'page_link' ) as $type ) {
			$field = $this->field( $type );

			$this->assertSame(
				array( $public ),
				GEO::format_field_value_for_jsonld( array( $this->posts['private'], $this->posts['publish'], $this->posts['draft'] ), $field ),
				$type
			);
			$this->assertNull( GEO::format_field_value_for_jsonld( (string) $this->posts['private'], $field ), $type );
			$this->assertSame( $public, GEO::format_field_value_for_jsonld( (string) $this->posts['publish'], $field ), $type );
		}
	}

	/** Fields nested in a Group are checked too, and readable ones keep their output. */
	public function test_nested_fields_leave_out_unreadable_references() {
		$field = $this->field(
			'group',
			array(
				'schema_output_format' => 'Thing',
				'sub_fields'           => array(
					$this->field(
						'image',
						array(
							'key'                  => 'field_nested_image',
							'name'                 => 'nested_image',
							'_name'                => 'nested_image',
							'schema_property'      => 'image',
							'schema_output_format' => 'URL',
						)
					),
					$this->field(
						'relationship',
						array(
							'key'             => 'field_nested_relationship',
							'name'            => 'nested_relationship',
							'_name'           => 'nested_relationship',
							'schema_property' => 'about',
						)
					),
				),
			)
		);

		$this->assertSame(
			array(
				'@type' => 'Thing',
				'about' => array( get_permalink( $this->posts['publish'] ) ),
			),
			GEO::format_field_value_for_jsonld(
				array(
					'field_nested_image'        => $this->posts['image_private'],
					'field_nested_relationship' => array( $this->posts['private'], $this->posts['publish'] ),
				),
				$field
			)
		);
		$this->assertSame(
			array(
				'@type' => 'Thing',
				'image' => wp_get_attachment_url( $this->posts['image_publish'] ),
				'about' => array( get_permalink( $this->posts['publish'] ) ),
			),
			GEO::format_field_value_for_jsonld(
				array(
					'field_nested_image'        => $this->posts['image_publish'],
					'field_nested_relationship' => array( $this->posts['publish'] ),
				),
				$field
			)
		);
	}

	/** Users who can read the referenced media and posts keep the full output. */
	public function test_users_who_can_read_keep_everything() {
		wp_set_current_user(
			wp_insert_user(
				array(
					'user_login' => 'jsonld_editor',
					'user_pass'  => 'password',
					'role'       => 'editor',
				)
			)
		);

		$this->assertSame(
			wp_get_attachment_url( $this->posts['image_private'] ),
			GEO::format_field_value_for_jsonld( $this->posts['image_private'], $this->field( 'image', array( 'schema_output_format' => 'URL' ) ) )
		);
		$this->assertSame(
			wp_get_attachment_url( $this->posts['file_draft'] ),
			GEO::format_field_value_for_jsonld( $this->posts['file_draft'], $this->field( 'file', array( 'schema_output_format' => 'URL' ) ) )
		);
		$this->assertSame(
			get_permalink( $this->posts['private'] ),
			GEO::format_field_value_for_jsonld( (string) $this->posts['private'], $this->field( 'link', array( 'schema_output_format' => 'URL' ) ) )
		);
		$this->assertSame(
			array( get_permalink( $this->posts['private'] ), get_permalink( $this->posts['draft'] ) ),
			GEO::format_field_value_for_jsonld( array( $this->posts['private'], $this->posts['draft'] ), $this->field( 'relationship' ) )
		);
	}

	/**
	 * Builds a field mapped to a Schema.org property.
	 *
	 * @param string $type     The field type.
	 * @param array  $settings Extra field settings.
	 * @return array
	 */
	private function field( $type, $settings = array() ) {
		return array_merge(
			array(
				'key'             => "field_jsonld_{$type}",
				'name'            => "jsonld_{$type}",
				'type'            => $type,
				'post_type'       => array(),
				'schema_property' => 'about',
			),
			$settings
		);
	}

	/**
	 * Creates an attachment of a post.
	 *
	 * @param string  $name      A name for its title, alt text and description.
	 * @param string  $mime_type The MIME type.
	 * @param integer $parent_id The post it's attached to.
	 * @return integer
	 */
	private function create_attachment( $name, $mime_type, $parent_id ) {
		$attachment_id = wp_insert_attachment(
			array(
				'post_title'     => "Title {$name}",
				'post_content'   => "Description {$name}",
				'post_mime_type' => $mime_type,
				'post_status'    => 'inherit',
			),
			"secret-{$name}",
			$parent_id
		);
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', "Alt {$name}" );
		wp_update_attachment_metadata(
			$attachment_id,
			array(
				'width'  => 1200,
				'height' => 800,
				'file'   => "secret-{$name}",
				'sizes'  => array(),
			)
		);

		return $attachment_id;
	}
}
