<?php
/**
 * Tests that front-end field output respects password-protected posts.
 *
 * @package wordpress/secure-custom-fields
 */

use SCF\AI\GEO\Outputs\Posts;
use WorDBless\BaseTestCase;

/**
 * Tests the shortcode and JSON-LD output for protected content.
 *
 * @group security
 */
class Test_Protected_Content_Output extends BaseTestCase {

	/**
	 * A published post.
	 *
	 * @var int
	 */
	private $public_id;

	/**
	 * A password-protected post.
	 *
	 * @var int
	 */
	private $protected_id;

	/**
	 * Original enable_shortcode setting.
	 *
	 * @var bool
	 */
	private $original_shortcode_setting;

	/**
	 * Create posts and a field, as a logged-out visitor.
	 */
	public function set_up() {
		parent::set_up();

		if ( ! class_exists( 'acf_field_user' ) ) {
			acf_include( 'includes/fields/class-acf-field-user.php' );
		}
		if ( ! has_filter( 'acf/format_value/type=user' ) ) {
			acf_register_field_type( 'acf_field_user' );
		}

		$this->public_id    = wp_insert_post(
			array(
				'post_title'  => 'Public post',
				'post_status' => 'publish',
			)
		);
		$this->protected_id = wp_insert_post(
			array(
				'post_title'    => 'Protected post',
				'post_status'   => 'publish',
				'post_password' => 'output-secret',
			)
		);

		acf_add_local_field_group(
			array(
				'key'      => 'group_protected_output',
				'title'    => 'Protected Output',
				'fields'   => array(
					array(
						'key'               => 'field_protected_output_text',
						'name'              => 'protected_output_text',
						'label'             => 'Text',
						'type'              => 'text',
						'allow_in_bindings' => true,
					),
					array(
						'key'               => 'field_protected_output_hidden',
						'name'              => 'protected_output_hidden',
						'label'             => 'Hidden',
						'type'              => 'text',
						'allow_in_bindings' => false,
					),
					array(
						'key'               => 'field_protected_output_link',
						'name'              => 'protected_output_link',
						'label'             => 'Link',
						'type'              => 'link',
						'allow_in_bindings' => true,
						'return_format'     => 'url',
					),
					array(
						'key'               => 'field_protected_output_page_link',
						'name'              => 'protected_output_page_link',
						'label'             => 'Page Link',
						'type'              => 'page_link',
						'allow_in_bindings' => true,
						'post_type'         => array(),
						'allow_archives'    => 1,
						'multiple'          => 0,
					),
					array(
						'key'               => 'field_protected_output_user',
						'name'              => 'protected_output_user',
						'label'             => 'User',
						'type'              => 'user',
						'allow_in_bindings' => true,
						'return_format'     => 'array',
						'multiple'          => 0,
						'role'              => array(),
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
		update_field( 'protected_output_text', 'Locked value', $this->protected_id );
		acf_get_store( 'values' )->reset();

		$this->original_shortcode_setting = acf_get_setting( 'enable_shortcode' );
		acf_update_setting( 'enable_shortcode', true );

		wp_set_current_user( 0 );
	}

	/**
	 * Remove test data.
	 */
	public function tear_down() {
		acf_update_setting( 'enable_shortcode', $this->original_shortcode_setting );
		acf_remove_local_field_group( 'group_protected_output' );
		acf_remove_local_field( 'field_protected_output_text' );
		acf_remove_local_field( 'field_protected_output_user' );
		acf_remove_local_field( 'field_protected_output_hidden' );
		acf_remove_local_field( 'field_protected_output_link' );
		acf_remove_local_field( 'field_protected_output_page_link' );
		acf_get_store( 'values' )->reset();
		unset( $GLOBALS['post'] );
		$GLOBALS['wp_query'] = $GLOBALS['wp_the_query']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		parent::tear_down();
	}

	/**
	 * The shortcode does not show fields of a password-protected post until the password is entered.
	 */
	public function test_shortcode_hides_password_protected_post_fields() {
		$GLOBALS['post'] = get_post( $this->public_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$atts            = array(
			'field'   => 'protected_output_text',
			'post_id' => $this->protected_id,
		);

		$this->assertEmpty( acf_shortcode( $atts ) );

		add_filter( 'post_password_required', '__return_false' );
		$unlocked = acf_shortcode( $atts );
		remove_filter( 'post_password_required', '__return_false' );

		$this->assertSame( 'Locked value', $unlocked );
	}

	/**
	 * The shortcode outputs nothing for Link and Page Link fields that link to a post the visitor
	 * can't read, and keeps links to posts they can read.
	 */
	public function test_shortcode_hides_links_to_unreadable_posts() {
		foreach ( array( 'link', 'page_link' ) as $type ) {
			if ( ! has_filter( "acf/format_value/type={$type}" ) ) {
				acf_register_field_type( get_class( acf_get_field_type( $type ) ) );
			}
		}
		add_filter(
			'posts_pre_query',
			static function ( $posts, $query ) {
				$ids = $query->get( 'post__in' );

				return $ids ? array_values( array_filter( array_map( 'get_post', $ids ) ) ) : $posts;
			},
			10,
			2
		);
		$private = wp_insert_post(
			array(
				'post_title'  => 'Private target',
				'post_status' => 'private',
			)
		);
		$draft   = wp_insert_post(
			array(
				'post_title'  => 'Draft target',
				'post_status' => 'draft',
			)
		);

		$GLOBALS['post'] = get_post( $this->public_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$targets         = array(
			$private         => '',
			$draft           => '',
			$this->public_id => get_permalink( $this->public_id ),
		);
		foreach ( array( 'protected_output_link', 'protected_output_page_link' ) as $name ) {
			foreach ( $targets as $target => $expected ) {
				// A Link field stored a bare post ID in its old format.
				update_post_meta( $this->public_id, $name, (string) $target );
				update_post_meta( $this->public_id, "_{$name}", "field_{$name}" );
				acf_get_store( 'values' )->reset();

				$this->assertSame( $expected, (string) acf_shortcode( array( 'field' => $name ) ), "{$name} {$target}" );
			}
		}

		// Unformatted output, which sites allowing unsafe HTML get, is the stored ID, as before.
		update_post_meta( $this->public_id, 'protected_output_page_link', (string) $private );
		add_filter( 'acf/shortcode/allow_unsafe_html', '__return_true' );
		acf_get_store( 'values' )->reset();
		$unformatted = acf_shortcode(
			array(
				'field'        => 'protected_output_page_link',
				'format_value' => false,
			)
		);
		remove_filter( 'acf/shortcode/allow_unsafe_html', '__return_true' );
		$this->assertSame( (string) $private, (string) $unformatted );

		// Users who can read the post keep its link.
		update_post_meta( $this->public_id, 'protected_output_page_link', (string) $private );
		wp_set_current_user(
			wp_insert_user(
				array(
					'user_login' => uniqid( 'shortcode_editor_', false ),
					'user_pass'  => 'password',
					'role'       => 'editor',
				)
			)
		);
		acf_get_store( 'values' )->reset();
		$this->assertSame( get_permalink( $private ), (string) acf_shortcode( array( 'field' => 'protected_output_page_link' ) ) );
	}

	/**
	 * The shortcode outputs User fields as IDs rather than account details.
	 */
	public function test_shortcode_reduces_user_fields_to_ids() {
		$user_login = uniqid( 'shortcode_user_', false );
		$user_email = "{$user_login}@example.invalid";
		$user_id    = wp_insert_user(
			array(
				'user_login' => $user_login,
				'user_pass'  => 'password',
				'user_email' => $user_email,
			)
		);
		update_field( 'protected_output_user', $user_id, $this->public_id );
		acf_get_store( 'values' )->reset();

		// The test datastore has no users table for WP_User_Query to read.
		$shim_user_query = static function ( $results, $query ) {
			$user_ids           = array_map( 'intval', (array) ( $query->query_vars['include'] ?? array() ) );
			$query->total_users = count( $user_ids );
			return $user_ids;
		};
		add_filter( 'users_pre_query', $shim_user_query, 10, 2 );

		$GLOBALS['post'] = get_post( $this->public_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$output          = acf_shortcode( array( 'field' => 'protected_output_user' ) );

		remove_filter( 'users_pre_query', $shim_user_query, 10 );

		$this->assertStringNotContainsString( $user_email, (string) $output );
		$this->assertStringNotContainsString( $user_login, (string) $output );
		$this->assertSame( (string) $user_id, (string) $output );
	}

	/**
	 * The shortcode doesn't output a field selected by key when the post_id stores the value of another field of the same name.
	 */
	public function test_shortcode_by_key_skips_value_of_another_field_with_the_same_name() {
		$GLOBALS['post'] = get_post( $this->public_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$atts            = array(
			'field'   => 'field_protected_output_text',
			'post_id' => $this->public_id,
		);

		// Meta saved by another field of the same name.
		update_post_meta( $this->public_id, 'protected_output_text', 'Private value' );
		update_post_meta( $this->public_id, '_protected_output_text', 'field_other_field_named_alike' );
		acf_get_store( 'values' )->reset();
		$this->assertEmpty( acf_shortcode( $atts ) );

		// Meta saved by the selected field.
		update_field( 'field_protected_output_text', 'Own value', $this->public_id );
		acf_get_store( 'values' )->reset();
		$this->assertSame( 'Own value', acf_shortcode( $atts ) );
	}

	/**
	 * The shortcode outputs a field selected by key when the value was saved through a seamless clone of it.
	 */
	public function test_shortcode_by_key_outputs_value_saved_through_a_seamless_clone() {
		$GLOBALS['post'] = get_post( $this->public_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		// A seamless clone references its own key followed by the key of the field it clones.
		update_post_meta( $this->public_id, 'protected_output_text', 'Cloned value' );
		update_post_meta( $this->public_id, '_protected_output_text', 'field_seamless_clone_field_protected_output_text' );
		acf_get_store( 'values' )->reset();

		$output = acf_shortcode(
			array(
				'field'   => 'field_protected_output_text',
				'post_id' => $this->public_id,
			)
		);

		$this->assertSame( 'Cloned value', $output );
	}

	/**
	 * The shortcode does not show fields of the current post while it is locked.
	 */
	public function test_shortcode_hides_current_password_protected_post_fields() {
		$GLOBALS['post'] = get_post( $this->protected_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$this->assertEmpty( acf_shortcode( array( 'field' => 'protected_output_text' ) ) );
	}

	/**
	 * The shortcode does not run in comment text that a block prints into post content.
	 */
	public function test_shortcode_does_not_run_in_untrusted_block_output() {
		update_field( 'protected_output_text', 'Public value', $this->public_id );
		acf_get_store( 'values' )->reset();

		$GLOBALS['post'] = get_post( $this->public_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$shortcode       = '[acf field="protected_output_text" post_id="' . $this->public_id . '"]';

		$this->assertSame( 'Public value', do_shortcode( $shortcode ) );

		foreach ( array( 'core/latest-comments', 'core/comments', 'core/comment-template', 'core/post-comments', 'core/rss', 'core/breadcrumbs', 'core/latest-posts', 'core/post-title', 'core/post-excerpt', 'core/post-featured-image', 'core/post-navigation-link', 'core/read-more' ) as $block_name ) {
			$block_content = $this->render_block_output( $block_name, '<p>' . $shortcode . '</p>' );
			$this->assertStringNotContainsString( 'Public value', do_shortcode( $block_content ), $block_name );
		}

		$recent_comments = $this->render_block_output( 'core/legacy-widget', '<p>' . $shortcode . '</p>', array( 'idBase' => 'recent-comments' ) );
		$this->assertStringNotContainsString( 'Public value', do_shortcode( $recent_comments ), 'core/legacy-widget recent-comments' );

		$custom_html = $this->render_block_output( 'core/legacy-widget', '<p>' . $shortcode . '</p>', array( 'idBase' => 'custom_html' ) );
		$this->assertSame( '<p>Public value</p>', do_shortcode( $custom_html ) );

		$paragraph = $this->render_block_output( 'core/paragraph', '<p>' . $shortcode . '</p>', array(), '<p>' . $shortcode . '</p>' );
		$this->assertSame( '<p>Public value</p>', do_shortcode( $paragraph ) );

		$pattern = $this->render_block_output( 'core/block', '<p>' . $shortcode . '</p>', array( 'ref' => 1 ) );
		$this->assertSame( '<p>Public value</p>', do_shortcode( $pattern ) );

		// The author's own shortcode in a block attribute still runs, but not one printed next to it.
		$read_more = $this->render_block_output( 'core/read-more', '<a>' . $shortcode . '<span>[acf field="protected_output_text"]</span></a>', array( 'content' => $shortcode ) );
		$this->assertSame( '<a>Public value<span>&#091;acf field="protected_output_text"]</span></a>', do_shortcode( $read_more ) );
	}

	/**
	 * The shortcode does not run in field values that a bound block prints, only in the block's own content.
	 */
	public function test_shortcode_does_not_run_in_bound_block_output() {
		update_field( 'protected_output_text', 'Public value', $this->public_id );
		acf_get_store( 'values' )->reset();

		$GLOBALS['post'] = get_post( $this->public_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$html            = '<p>[acf field="protected_output_text" post_id="' . $this->public_id . '"]</p>';
		$bound_to        = static function ( $source ) {
			return array( 'metadata' => array( 'bindings' => array( 'content' => array( 'source' => $source ) ) ) );
		};

		foreach ( array( 'acf/field', 'core/post-meta' ) as $source ) {
			$bound = $this->render_block_output( 'core/paragraph', $html, $bound_to( $source ), '<p></p>' );
			$this->assertStringNotContainsString( 'Public value', do_shortcode( $bound ), $source );
		}

		// Other spellings that WordPress also runs: a tag inside an unclosed one, and one with a slash after its name.
		foreach ( array( '<p>[acf ' . $html, str_replace( '[acf ', '[acf/ ', $html ) ) as $variant ) {
			$this->assertStringContainsString( 'Public value', do_shortcode( $variant ) );
			$bound = $this->render_block_output( 'core/paragraph', $variant, $bound_to( 'acf/field' ), '<p></p>' );
			$this->assertStringNotContainsString( 'Public value', do_shortcode( $bound ), $variant );
		}

		$fallback = $this->render_block_output( 'core/paragraph', $html, $bound_to( 'acf/field' ), $html );
		$this->assertSame( '<p>Public value</p>', do_shortcode( $fallback ) );

		$override = $this->render_block_output( 'core/paragraph', $html, $bound_to( 'core/pattern-overrides' ), '<p></p>' );
		$this->assertSame( '<p>Public value</p>', do_shortcode( $override ) );
	}

	/**
	 * A field that isn't allowed in the shortcode isn't formatted, so shortcodes in its value don't run.
	 */
	public function test_shortcode_does_not_format_a_disallowed_field() {
		update_field( 'protected_output_hidden', 'Hidden value', $this->public_id );
		acf_get_store( 'values' )->reset();

		$formatted = 0;
		$count     = static function ( $value ) use ( &$formatted ) {
			++$formatted;
			return $value;
		};
		add_filter( 'acf/format_value/key=field_protected_output_hidden', $count );

		$GLOBALS['post'] = get_post( $this->public_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$output          = do_shortcode( '[acf field="protected_output_hidden" post_id="' . $this->public_id . '"]' );

		remove_filter( 'acf/format_value/key=field_protected_output_hidden', $count );

		$this->assertStringNotContainsString( 'Hidden value', (string) $output );
		$this->assertSame( 0, $formatted );
	}

	/**
	 * A field whose value shows itself through the shortcode is output once, not until PHP runs out of memory.
	 */
	public function test_shortcode_stops_a_field_that_shows_itself() {
		$shortcode = '[acf field="protected_output_text" post_id="' . $this->public_id . '"]';
		update_field( 'protected_output_text', 'Loop ' . $shortcode, $this->public_id );
		acf_get_store( 'values' )->reset();

		$depth = 0;
		$guard = static function ( $value ) use ( &$depth ) {
			if ( ++$depth > 5 ) {
				return '';
			}
			return do_shortcode( $value );
		};
		add_filter( 'acf/format_value/key=field_protected_output_text', $guard );

		$GLOBALS['post'] = get_post( $this->public_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$output          = do_shortcode( $shortcode );

		remove_filter( 'acf/format_value/key=field_protected_output_text', $guard );

		$this->assertSame( 1, $depth );
		$this->assertStringContainsString( 'Loop', (string) $output );
	}

	/**
	 * The shortcode does not run in the search term that the Query Title block prints.
	 */
	public function test_shortcode_does_not_run_in_query_title_search_term() {
		global $wp_query;

		update_field( 'protected_output_text', 'Public value', $this->public_id );
		acf_get_store( 'values' )->reset();

		$GLOBALS['post']     = get_post( $this->public_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$wp_query->is_search = true;
		set_query_var( 's', '[acf field=protected_output_text post_id=' . $this->public_id . ']' );

		$output = do_shortcode( do_blocks( '<!-- wp:query-title {"type":"search","showSearchTerm":true} /-->' ) );

		$wp_query->is_search = false;
		set_query_var( 's', '' );

		$this->assertStringContainsString( 'protected_output_text', $output );
		$this->assertStringNotContainsString( 'Public value', $output );
	}

	/**
	 * Applies the render_block filters to the output of a block.
	 *
	 * @param string $block_name    The block name.
	 * @param string $block_content The block output.
	 * @param array  $attrs         The block attributes.
	 * @param string $inner_html    The HTML saved in the block.
	 * @return string
	 */
	private function render_block_output( $block_name, $block_content, $attrs = array(), $inner_html = '' ) {
		$parsed_block = array(
			'blockName'    => $block_name,
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => $inner_html,
			'innerContent' => array( $inner_html ),
		);

		return apply_filters( 'render_block', $block_content, $parsed_block, new WP_Block( $parsed_block ) );
	}

	/**
	 * JSON-LD for a password-protected post does not include its field values.
	 */
	public function test_post_jsonld_hides_password_protected_post_fields() {
		$this->assertStringNotContainsString( 'Locked value', $this->render_post_jsonld( $this->protected_id ) );

		add_filter( 'post_password_required', '__return_false' );
		$unlocked = $this->render_post_jsonld( $this->protected_id );
		remove_filter( 'post_password_required', '__return_false' );

		$this->assertStringContainsString( 'Locked value', $unlocked );
	}

	/**
	 * Renders the JSON-LD a singular post view would print.
	 *
	 * @param int $post_id The post ID.
	 * @return string
	 */
	private function render_post_jsonld( $post_id ) {
		$GLOBALS['post']                  = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_query']              = new WP_Query(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_query']->is_singular = true;
		$GLOBALS['wp_query']->is_single   = true;

		$enable = static function () {
			return array( 'post' );
		};
		$fields = static function () {
			return array(
				'protected_output_text' => array(
					'type'            => 'text',
					'name'            => 'protected_output_text',
					'value'           => get_field( 'protected_output_text', false, false ),
					'schema_property' => 'description',
				),
			);
		};
		add_filter( 'acf/schema/enabled_post_types', $enable );
		add_filter( 'acf/schema/post_field_objects', $fields );

		ob_start();
		( new Posts() )->output_jsonld_data();
		$output = ob_get_clean();

		remove_filter( 'acf/schema/enabled_post_types', $enable );
		remove_filter( 'acf/schema/post_field_objects', $fields );

		return $output;
	}
}
