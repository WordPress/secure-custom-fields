<?php
/**
 * Runs abilities tests against core's Abilities API on WordPress 6.9+
 *
 * @package wordpress/secure-custom-fields
 */

/**
 * Runs each test against core's Abilities API on WordPress 6.9+, where abilities-api-mocks.php can't replace it.
 *
 * Each test starts with no SCF abilities or categories registered. It can register them outside the init actions
 * and without registering their category first, and what it registers is recorded in the same globals as the mocks.
 */
trait SCF_Abilities_API_Test {

	/**
	 * Prepares core's Abilities API for the test.
	 *
	 * @before
	 */
	public function start_abilities_api() {
		global $wp_current_filter;

		if ( ! function_exists( 'wp_get_abilities' ) ) {
			return;
		}

		self::unregister_scf_abilities();

		array_push( $wp_current_filter, 'wp_abilities_api_categories_init', 'wp_abilities_api_init' );

		add_filter( 'wp_register_ability_category_args', array( self::class, 'record_ability_category' ), 10, 2 );
		add_filter( 'wp_register_ability_args', array( self::class, 'record_ability' ), 10, 2 );
	}

	/**
	 * Undoes start_abilities_api().
	 *
	 * @after
	 */
	public function stop_abilities_api() {
		global $wp_current_filter;

		if ( ! function_exists( 'wp_get_abilities' ) ) {
			return;
		}

		remove_filter( 'wp_register_ability_category_args', array( self::class, 'record_ability_category' ) );
		remove_filter( 'wp_register_ability_args', array( self::class, 'record_ability' ) );

		$wp_current_filter = array_values( array_diff( $wp_current_filter, array( 'wp_abilities_api_categories_init', 'wp_abilities_api_init' ) ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Removes the actions start_abilities_api() added.

		self::unregister_scf_abilities();
	}

	/**
	 * Records an ability category registered with core.
	 *
	 * @param array  $args Category arguments.
	 * @param string $slug Category slug.
	 * @return array
	 */
	public static function record_ability_category( $args, $slug ) {
		global $mock_registered_ability_categories;
		$mock_registered_ability_categories[ $slug ] = $args;
		return $args;
	}

	/**
	 * Records an ability registered with core, and registers its category if needed.
	 *
	 * @param array  $args Ability arguments.
	 * @param string $name Ability name.
	 * @return array
	 */
	public static function record_ability( $args, $name ) {
		global $mock_registered_abilities;
		$mock_registered_abilities[ $name ] = $args;

		if ( isset( $args['category'] ) && is_string( $args['category'] ) && ! wp_has_ability_category( $args['category'] ) ) {
			remove_filter( 'wp_register_ability_category_args', array( self::class, 'record_ability_category' ) );
			wp_register_ability_category(
				$args['category'],
				array(
					'label'       => $args['category'],
					'description' => $args['category'],
				)
			);
			add_filter( 'wp_register_ability_category_args', array( self::class, 'record_ability_category' ), 10, 2 );
		}

		return $args;
	}

	/**
	 * Unregisters SCF's abilities and categories from core.
	 *
	 * @return void
	 */
	private static function unregister_scf_abilities() {
		foreach ( wp_get_abilities() as $ability ) {
			if ( in_array( substr( $ability->get_name(), 0, 4 ), array( 'scf/', 'acf/' ), true ) ) {
				wp_unregister_ability( $ability->get_name() );
			}
		}

		foreach ( wp_get_ability_categories() as $category ) {
			if ( in_array( substr( $category->get_slug(), 0, 4 ), array( 'scf-', 'acf-' ), true ) ) {
				wp_unregister_ability_category( $category->get_slug() );
			}
		}
	}
}
