<?php
/**
 * Tests which objects the Taxonomy field's save_terms setting writes term relationships to.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

require_once dirname( __DIR__ ) . '/forms/wc-order-test-functions.php';

/**
 * Class Test_ACF_Field_Taxonomy_Save_Terms
 */
class Test_ACF_Field_Taxonomy_Save_Terms extends BaseTestCase {

	/**
	 * Term relationships written during the test, as object ID and taxonomy pairs.
	 *
	 * @var array
	 */
	private $writes = array();

	/**
	 * The Taxonomy field type.
	 *
	 * @var acf_field_taxonomy
	 */
	private $field_type;

	/**
	 * Registers the taxonomies and starts recording term relationship writes.
	 */
	public function set_up() {
		parent::set_up();

		register_taxonomy( 'scf_post_tax', array( 'post', 'page' ) );
		register_taxonomy( 'scf_user_tax', 'user' );
		register_taxonomy( 'scf_comment_tax', 'comment' );
		register_taxonomy( 'scf_order_tax', 'shop_order' );
		register_taxonomy( 'scf_shared_tax', array( 'post', 'comment', 'user' ) );
		register_taxonomy( 'scf_comment_user_tax', array( 'comment', 'user' ) );
		register_taxonomy( 'scf_page_tax', 'page' );
		register_taxonomy( 'scf_attachment_tax', 'attachment:image' );
		register_taxonomy(
			'scf_admin_tax',
			'post',
			array( 'capabilities' => array( 'assign_terms' => 'manage_options' ) )
		);

		acf_include( 'includes/fields/class-acf-field-taxonomy.php' );
		$this->field_type = acf_get_field_type( 'taxonomy' );

		$this->writes = array();
		add_action( 'set_object_terms', array( $this, 'record_write' ), 10, 4 );
	}

	/**
	 * Stops recording and removes the taxonomies.
	 */
	public function tear_down() {
		remove_action( 'set_object_terms', array( $this, 'record_write' ), 10 );
		foreach ( array( 'scf_post_tax', 'scf_user_tax', 'scf_comment_tax', 'scf_order_tax', 'scf_admin_tax', 'scf_shared_tax', 'scf_comment_user_tax', 'scf_page_tax', 'scf_attachment_tax' ) as $taxonomy ) {
			unregister_taxonomy( $taxonomy );
		}
		wp_set_current_user( 0 );
		unset( $GLOBALS['acf_form'] );

		parent::tear_down();
	}

	/**
	 * Records a term relationship write.
	 *
	 * @param integer $object_id The object the terms were written to.
	 * @param array   $terms     The terms.
	 * @param array   $tt_ids    The term taxonomy IDs.
	 * @param string  $taxonomy  The taxonomy.
	 */
	public function record_write( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( in_array( $taxonomy, array( 'scf_post_tax', 'scf_user_tax', 'scf_comment_tax', 'scf_order_tax', 'scf_admin_tax', 'scf_shared_tax', 'scf_comment_user_tax', 'scf_page_tax', 'scf_attachment_tax' ), true ) ) {
			$this->writes[] = array( (int) $object_id, $taxonomy );
		}
	}

	/**
	 * Saves a term to an ACF post ID through a Taxonomy field with save_terms enabled.
	 *
	 * @param string         $taxonomy The field's taxonomy.
	 * @param integer|string $post_id  The ACF post ID being saved.
	 * @return mixed The value the field saves.
	 */
	private function save_terms( $taxonomy, $post_id ) {
		$value = $this->field_type->update_value( array( 3 ), $post_id, $this->get_field( $taxonomy ) );
		$this->field_type->save_post( $post_id );

		return $value;
	}

	/**
	 * Saves a term as a value submitted through a form or the REST API.
	 *
	 * @param string         $taxonomy The field's taxonomy.
	 * @param integer|string $post_id  The ACF post ID being saved.
	 * @return mixed The value the field saves.
	 */
	private function save_submitted_terms( $taxonomy, $post_id ) {
		return _acf_save_submitted_values(
			function () use ( $taxonomy, $post_id ) {
				return $this->save_terms( $taxonomy, $post_id );
			}
		);
	}

	/**
	 * Returns a Taxonomy field with save_terms enabled.
	 *
	 * @param string $taxonomy The field's taxonomy.
	 * @return array
	 */
	private function get_field( $taxonomy ) {
		return array(
			'key'                  => 'field_save_terms_' . $taxonomy,
			'name'                 => 'save_terms_' . $taxonomy,
			'type'                 => 'taxonomy',
			'taxonomy'             => $taxonomy,
			'save_terms'           => 1,
			'bidirectional'        => 0,
			'bidirectional_target' => array(),
		);
	}

	/**
	 * Inserts a user with the given role and makes them the current user.
	 *
	 * @param string $role The role.
	 */
	private function log_in_as( $role ) {
		wp_set_current_user(
			wp_insert_user(
				array(
					'user_login' => $role . '_' . uniqid(),
					'user_pass'  => 'password',
					'role'       => $role,
				)
			)
		);
	}

	/**
	 * Saving a post writes the terms to that post.
	 */
	public function test_post_save_writes_terms_to_the_post() {
		$post_id = wp_insert_post( array( 'post_title' => 'Target' ) );

		$this->save_terms( 'scf_post_tax', $post_id );

		$this->assertSame( array( array( $post_id, 'scf_post_tax' ) ), $this->writes );
	}

	/**
	 * Saving a user doesn't write a post taxonomy's terms to the post with the same ID.
	 */
	public function test_user_save_does_not_write_terms_to_a_post_with_the_same_id() {
		$post_id = wp_insert_post( array( 'post_title' => 'Target' ) );

		$this->save_terms( 'scf_post_tax', "user_{$post_id}" );

		$this->assertSame( array(), $this->writes );
	}

	/**
	 * Saving a comment doesn't write a post taxonomy's terms to the post with the same ID.
	 */
	public function test_comment_save_does_not_write_terms_to_a_post_with_the_same_id() {
		$post_id = wp_insert_post( array( 'post_title' => 'Target' ) );

		$this->save_terms( 'scf_post_tax', "comment_{$post_id}" );

		$this->assertSame( array(), $this->writes );
	}

	/**
	 * Saving a term doesn't write terms to the post with the same ID.
	 */
	public function test_term_save_does_not_write_terms_to_a_post_with_the_same_id() {
		$post_id = wp_insert_post( array( 'post_title' => 'Target' ) );

		$this->save_terms( 'scf_post_tax', "term_{$post_id}" );

		$this->assertSame( array(), $this->writes );
	}

	/**
	 * Taxonomies registered for users or comments still save terms for them.
	 */
	public function test_user_and_comment_taxonomies_still_save_terms() {
		$this->save_terms( 'scf_user_tax', 'user_7' );
		$this->save_terms( 'scf_comment_tax', 'comment_8' );

		$this->assertSame(
			array(
				array( 7, 'scf_user_tax' ),
				array( 8, 'scf_comment_tax' ),
			),
			$this->writes
		);
	}

	/**
	 * WooCommerce orders only keep terms in taxonomies registered for their order type.
	 */
	public function test_orders_only_save_terms_in_taxonomies_for_their_type() {
		$this->save_terms( 'scf_order_tax', 'woo_order_9' );
		$this->save_terms( 'scf_post_tax', 'woo_order_9' );

		$this->assertSame( array( array( 9, 'scf_order_tax' ) ), $this->writes );
	}

	/**
	 * Submitted terms aren't assigned when the user can't assign terms in the taxonomy.
	 */
	public function test_submitted_terms_need_permission_to_assign_terms() {
		$post_id = wp_insert_post( array( 'post_title' => 'Target' ) );
		$this->log_in_as( 'author' );

		$this->save_submitted_terms( 'scf_admin_tax', $post_id );

		$this->assertSame( array(), $this->writes );
	}

	/**
	 * Submitted terms keep the stored value when the user can't assign terms in the taxonomy.
	 */
	public function test_submitted_terms_keep_the_stored_value_without_permission() {
		$post_id = wp_insert_post( array( 'post_title' => 'Target' ) );
		update_post_meta( $post_id, 'save_terms_scf_admin_tax', array( '5' ) );
		$this->log_in_as( 'author' );

		$value = $this->save_submitted_terms( 'scf_admin_tax', $post_id );

		$this->assertSame( array( '5' ), $value );
	}

	/**
	 * Submitted terms are assigned when the user can assign terms in the taxonomy.
	 */
	public function test_submitted_terms_save_for_users_who_can_assign_terms() {
		$post_id = wp_insert_post( array( 'post_title' => 'Target' ) );
		$this->log_in_as( 'administrator' );

		$value = $this->save_submitted_terms( 'scf_admin_tax', $post_id );

		$this->assertSame( array( 3 ), $value );
		$this->assertSame( array( array( $post_id, 'scf_admin_tax' ) ), $this->writes );
	}

	/**
	 * Terms saved by code aren't checked against the current user.
	 */
	public function test_terms_saved_by_code_are_not_checked() {
		$post_id = wp_insert_post( array( 'post_title' => 'Target' ) );
		$this->log_in_as( 'author' );

		$this->save_terms( 'scf_admin_tax', $post_id );

		$this->assertSame( array( array( $post_id, 'scf_admin_tax' ) ), $this->writes );
	}

	/**
	 * Terms submitted through a front-end form are saved for visitors who aren't logged in.
	 */
	public function test_front_end_form_terms_are_not_checked() {
		$post_id             = wp_insert_post( array( 'post_title' => 'Target' ) );
		$GLOBALS['acf_form'] = array( 'post_id' => $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Simulates a front-end form submission.

		$this->save_submitted_terms( 'scf_admin_tax', $post_id );

		$this->assertSame( array( array( $post_id, 'scf_admin_tax' ) ), $this->writes );
	}

	/**
	 * A front-end form for a comment doesn't write a taxonomy shared with posts to the post with the same ID.
	 */
	public function test_front_end_comment_form_does_not_write_shared_taxonomy_terms_to_a_post() {
		$post_id             = wp_insert_post( array( 'post_title' => 'Target' ) );
		$GLOBALS['acf_form'] = array( 'post_id' => "comment_{$post_id}" ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Simulates a front-end form submission.

		$this->save_submitted_terms( 'scf_shared_tax', "comment_{$post_id}" );

		$this->assertSame( array(), $this->writes );
	}

	/**
	 * A front-end form for a user doesn't write a taxonomy shared with posts to the post with the same ID.
	 */
	public function test_front_end_user_form_does_not_write_shared_taxonomy_terms_to_a_post() {
		$post_id             = wp_insert_post( array( 'post_title' => 'Target' ) );
		$GLOBALS['acf_form'] = array( 'post_id' => "user_{$post_id}" ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Simulates a front-end form submission.

		$this->save_submitted_terms( 'scf_shared_tax', "user_{$post_id}" );

		$this->assertSame( array(), $this->writes );
	}

	/**
	 * A taxonomy shared with posts still saves terms for posts.
	 */
	public function test_shared_taxonomy_still_saves_terms_for_posts() {
		$post_id = wp_insert_post( array( 'post_title' => 'Target' ) );

		$this->save_terms( 'scf_shared_tax', $post_id );

		$this->assertSame( array( array( $post_id, 'scf_shared_tax' ) ), $this->writes );
	}

	/**
	 * Comments and users don't write terms in a taxonomy they share, since they can have the same ID.
	 */
	public function test_taxonomy_shared_by_comments_and_users_does_not_save_terms() {
		$this->save_terms( 'scf_comment_user_tax', 'comment_7' );
		$this->save_terms( 'scf_comment_user_tax', 'user_7' );

		$this->assertSame( array(), $this->writes );
	}

	/**
	 * Posts don't write terms in taxonomies registered only for users or comments, which can have the same ID.
	 *
	 * @dataProvider data_user_and_comment_taxonomies
	 *
	 * @param string $taxonomy The field's taxonomy.
	 */
	public function test_post_save_does_not_write_terms_to_a_user_or_comment_with_the_same_id( $taxonomy ) {
		$post_id = wp_insert_post( array( 'post_title' => 'Target' ) );

		$this->save_terms( $taxonomy, $post_id );
		$this->save_terms( $taxonomy, "attachment_{$post_id}" );

		$this->assertSame( array(), $this->writes );
	}

	/**
	 * Taxonomies that aren't registered for any post type.
	 *
	 * @return array
	 */
	public function data_user_and_comment_taxonomies() {
		return array(
			'users'              => array( 'scf_user_tax' ),
			'comments'           => array( 'scf_comment_tax' ),
			'comments and users' => array( 'scf_comment_user_tax' ),
		);
	}

	/**
	 * Posts still save terms in taxonomies of another post type, and attachments in taxonomies of a MIME type.
	 */
	public function test_posts_still_save_terms_in_taxonomies_of_other_post_types() {
		$post_id = wp_insert_post( array( 'post_title' => 'Target' ) );

		$this->save_terms( 'scf_page_tax', $post_id );
		$this->save_terms( 'scf_attachment_tax', "attachment_{$post_id}" );

		$this->assertSame(
			array(
				array( $post_id, 'scf_page_tax' ),
				array( $post_id, 'scf_attachment_tax' ),
			),
			$this->writes
		);
	}

	/**
	 * A front-end form that creates a post only writes terms in taxonomies registered for a post type.
	 *
	 * @dataProvider data_new_post_form
	 *
	 * @param string  $taxonomy The field's taxonomy.
	 * @param boolean $writes   Whether the new post gets the terms.
	 */
	public function test_front_end_form_that_creates_a_post_with_the_id_of_a_user( $taxonomy, $writes ) {
		$field   = array_merge( $this->get_field( $taxonomy ), array( 'field_type' => 'checkbox' ) );
		$user_id = wp_insert_user(
			array(
				'user_login' => 'same_id_' . uniqid(),
				'user_pass'  => 'password',
			)
		);
		$post_id = 0;
		$record  = function ( $form, $saved_id ) use ( &$post_id ) {
			$post_id = $saved_id;
		};

		// WorDBless drops the field type's hooks between tests if this file is the first to load it.
		if ( ! has_action( 'acf/save_post', array( $this->field_type, 'save_post' ) ) ) {
			acf_register_field_type( 'acf_field_taxonomy' );
		}

		acf_add_local_field( $field );
		add_action( 'acf/submit_form', $record, 10, 2 );
		$_POST['acf'] = array( $field['key'] => array( '3' ) );

		// Give the new post the user's ID. In a database, posts and users have separate ID counters.
		$counter                 = \WorDBless\InsertId::$id;
		\WorDBless\InsertId::$id = $user_id - 1;

		$form_front = acf_get_instance( 'acf_form_front' );
		$form_front->submit_form(
			$form_front->validate_form(
				array(
					'post_id'  => 'new_post',
					'new_post' => array(
						'post_title' => 'Submission',
					),
					'fields'   => array( $field['key'] ),
					'return'   => '',
				)
			)
		);

		\WorDBless\InsertId::$id = $counter;
		unset( $_POST['acf'] );
		remove_action( 'acf/submit_form', $record, 10 );
		acf_remove_local_field( $field['key'] );

		$this->assertSame( $user_id, $post_id );
		$this->assertSame( array( '3' ), get_post_meta( $post_id, $field['name'], true ) );
		$this->assertSame( $writes ? array( array( $post_id, $taxonomy ) ) : array(), $this->writes );
	}

	/**
	 * Data for test_front_end_form_that_creates_a_post_with_the_id_of_a_user().
	 *
	 * @return array
	 */
	public function data_new_post_form() {
		return array(
			'registered for users'           => array( 'scf_user_tax', false ),
			'registered for posts'           => array( 'scf_post_tax', true ),
			'registered for posts and users' => array( 'scf_shared_tax', true ),
		);
	}

	/**
	 * Fields that load terms only read them for objects that keep terms of the taxonomy.
	 *
	 * @dataProvider data_load_terms
	 *
	 * @param string $taxonomy The field's taxonomy.
	 * @param string $post_id  The ACF post ID being loaded.
	 * @param array  $expected The expected value.
	 */
	public function test_load_terms_only_reads_terms_the_object_keeps( $taxonomy, $post_id, $expected ) {
		$field               = $this->get_field( $taxonomy );
		$field['load_terms'] = 1;
		$field['field_type'] = 'checkbox';
		$related_terms       = function () {
			return array( 9 );
		};

		add_filter( 'wp_get_object_terms', $related_terms );
		$value = $this->field_type->load_value( array( '3' ), $post_id, $field );
		remove_filter( 'wp_get_object_terms', $related_terms );

		$this->assertSame( $expected, $value );
	}

	/**
	 * Data for test_load_terms_only_reads_terms_the_object_keeps(). The stored value is 3 and the related term is 9.
	 *
	 * @return array
	 */
	public function data_load_terms() {
		return array(
			'post'                            => array( 'scf_shared_tax', 7, array( 9 ) ),
			'comment, own taxonomy'           => array( 'scf_comment_tax', 'comment_7', array( 9 ) ),
			'user, own taxonomy'              => array( 'scf_user_tax', 'user_7', array( 9 ) ),
			'comment, shared with posts'      => array( 'scf_shared_tax', 'comment_7', array( 3 ) ),
			'user, shared with posts'         => array( 'scf_shared_tax', 'user_7', array( 3 ) ),
			'comment, shared with users only' => array( 'scf_comment_user_tax', 'comment_7', array( 3 ) ),
			'term'                            => array( 'scf_post_tax', 'term_7', array( 3 ) ),
			'post, own taxonomy'              => array( 'scf_post_tax', 7, array( 9 ) ),
			'post, other post type'           => array( 'scf_page_tax', 7, array( 9 ) ),
			'attachment, own taxonomy'        => array( 'scf_attachment_tax', 'attachment_7', array( 9 ) ),
			'post, users only'                => array( 'scf_user_tax', 7, array( 3 ) ),
			'post, comments only'             => array( 'scf_comment_tax', 7, array( 3 ) ),
			'post, comments and users'        => array( 'scf_comment_user_tax', 7, array( 3 ) ),
		);
	}
}
