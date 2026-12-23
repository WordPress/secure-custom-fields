<?php
/**
 * Tests for the panels of the settings tabs.
 *
 * @package wordpress/secure-custom-fields
 */

use WorDBless\BaseTestCase;

/**
 * The tab scripts only show and hide panels that have the scf-field attribute.
 */
class Test_Settings_Tab_Panels extends BaseTestCase {

	/**
	 * The globals the views read, and the internal post type each one holds.
	 */
	const VIEW_GLOBALS = array(
		'acf_post_type'       => 'acf-post-type',
		'acf_taxonomy'        => 'acf-taxonomy',
		'acf_ui_options_page' => 'acf-ui-options-page',
		'field_group'         => 'acf-field-group',
	);

	/**
	 * Set up test fixtures.
	 */
	public function setUp(): void {
		parent::setUp();

		if ( ! acf_get_internal_post_type_instance( 'acf-taxonomy' ) ) {
			do_action( 'plugins_loaded' );
			do_action( 'init' );
		}

		foreach ( self::VIEW_GLOBALS as $name => $post_type ) {
			$GLOBALS[ $name ] = acf_get_internal_post_type_instance( $post_type )->get_valid_post();
		}
	}

	/**
	 * Clean up test data.
	 */
	public function tearDown(): void {
		foreach ( array_keys( self::VIEW_GLOBALS ) as $name ) {
			unset( $GLOBALS[ $name ] );
		}

		parent::tearDown();
	}

	/**
	 * Every panel has the scf-field attribute.
	 *
	 * @dataProvider data_panels
	 *
	 * @param string $panel_class The class of the panels.
	 * @param string $view        The view that renders them. The icon picker has none.
	 */
	public function test_panels_have_scf_field_attribute( $panel_class, $view = '' ) {
		$i     = 0;
		$field = acf_get_valid_field(
			array(
				'ID'     => 1,
				'key'    => 'field_panels',
				'type'   => 'icon_picker',
				'parent' => 0,
				'tabs'   => array( 'dashicons', 'url' ),
			)
		);

		ob_start();
		if ( $view ) {
			acf_get_view( $view, compact( 'field', 'i' ) );
		} else {
			acf_get_field_type( 'icon_picker' )->render_field( $field );
		}
		$processor = new WP_HTML_Tag_Processor( ob_get_clean() );

		$panels = 0;
		while ( $processor->next_tag( array( 'class_name' => $panel_class ) ) ) {
			$this->assertNotNull( $processor->get_attribute( 'scf-field' ), $processor->get_attribute( 'class' ) );
			++$panels;
		}
		$this->assertGreaterThan( 1, $panels );
	}

	/**
	 * Data provider for the panels of each set of tabs.
	 *
	 * @return array[]
	 */
	public function data_panels() {
		return array(
			'post type'     => array( 'acf-post-type-advanced-settings', 'acf-post-type/advanced-settings' ),
			'taxonomy'      => array( 'acf-taxonomy-advanced-settings', 'acf-taxonomy/advanced-settings' ),
			'options page'  => array( 'acf-ui-options-page-advanced-settings', 'acf-ui-options-page/advanced-settings' ),
			'field group'   => array( 'field-group-settings-tab', 'acf-field-group/options' ),
			'field'         => array( 'acf-field-settings-main', 'acf-field-group/field' ),
			'browse fields' => array( 'acf-field-types-tab', 'browse-fields-modal' ),
			'icon picker'   => array( 'acf-icon-picker-tabs' ),
		);
	}
}
