<?php
/**
 * SCF Block Bindings
 *
 * @since ACF 6.2.8
 * @package wordpress/secure-custom-fields
 */

namespace SCF\Blocks;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * The core SCF Blocks binding class.
 */
class Bindings {
	/**
	 * Block Bindings constructor.
	 */
	public function __construct() {
		// Final check we're on WP 6.5 or newer.
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}

		add_action( 'acf/init', array( $this, 'register_binding_sources' ) );
	}

	/**
	 * Hooked to acf/init, register our binding sources.
	 */
	public function register_binding_sources() {
		if ( acf_get_setting( 'enable_block_bindings' ) ) {
			register_block_bindings_source(
				'acf/field',
				array(
					'label'              => _x( 'Custom Fields', 'The core SCF block binding source name for fields on the current page', 'secure-custom-fields' ),
					'get_value_callback' => array( $this, 'get_value' ),
					'uses_context'       => array( 'postId', 'postType' ),
				)
			);
		}
	}

	/**
	 * Handle returning the block binding value for an ACF meta value.
	 *
	 * @since ACF 6.2.8
	 *
	 * @param array     $source_attrs   An array of the source attributes requested.
	 * @param \WP_Block $block_instance The block instance.
	 * @param string    $attribute_name The block's bound attribute name.
	 * @return string|null The block binding value or an empty string on failure.
	 */
	public function get_value( array $source_attrs, \WP_Block $block_instance, string $attribute_name ) {
		if ( ! isset( $source_attrs['key'] ) || ! is_string( $source_attrs['key'] ) ) {
			$value = '';
		} else {
			$post_id = acf_get_valid_post_id( false );

			// Don't output fields of a password-protected post until the password has been entered.
			if ( acf_post_password_required( $post_id ) ) {
				return '';
			}

			// Check the field before formatting its value, which runs the shortcodes in a WYSIWYG value.
			$field = acf_maybe_get_field( $source_attrs['key'], $post_id );

			// Don't output another field's value through a field of the same name selected by key.
			if ( ! $field || ! scf_field_owns_stored_value( $field, $post_id ) ) {
				return '';
			}

			if ( ! acf_field_type_supports( $field['type'], 'bindings', true ) ) {
				if ( is_preview() ) {
					return apply_filters( 'acf/bindings/field_not_supported_message', '[' . esc_html__( 'The requested SCF field type does not support output in Block Bindings or the SCF shortcode.', 'secure-custom-fields' ) . ']' );
				} else {
					return '';
				}
			}

			if ( isset( $field['allow_in_bindings'] ) && ! $field['allow_in_bindings'] ) {
				if ( is_preview() ) {
					return apply_filters( 'acf/bindings/field_not_allowed_message', '[' . esc_html__( 'The requested SCF field is not available through Block Bindings or the SCF shortcode. Enable "Allow Access to Value in Editor UI" for this field or set allow_in_bindings to true in the field definition.', 'secure-custom-fields' ) . ']' );
				} else {
					return '';
				}
			}

			// Formatting would expand a linked post the visitor can't read.
			if ( scf_bindings_links_unreadable_post( $field, $post_id ) ) {
				return '';
			}

			$field = get_field_object( $source_attrs['key'], $post_id, true, true, true );
			$value = $field ? $field['value'] : '';

			// Reduce User data to IDs. The escaped value is rebuilt from the reduced value, as escaping turns user objects into false.
			if ( acf_bindings_should_reduce_user_data( $field, $post_id, 'bindings' ) ) {
				$value = acf_bindings_reduce_user_value( acf_format_value( acf_get_value( $post_id, $field ), $post_id, $field ), $field );
				$value = map_deep( $value, 'acf_esc_html' );
			}

			switch ( $attribute_name ) {
				case 'id':
				case 'alt':
				case 'title':
					// The value is in the field of the same name.
					$value = is_array( $value ) ? acf_bindings_flatten_value( $value[ $attribute_name ] ?? '' ) : '';
					break;
				case 'url':
					// The URL is in the array returned by media-like fields. Scalar URL-like fields use the field value directly.
					$value = acf_bindings_flatten_value( is_array( $value ) ? $value['url'] ?? '' : $value );
					break;
				case 'rel':
					// Handle checkbox field for rel attribute by joining array values.
					$value = is_array( $value ) ? implode( ' ', array_filter( $value, 'is_scalar' ) ) : acf_bindings_flatten_value( $value );
					break;
				default:
					// Anything we can't output as a string would throw an error, so it's returned as null for safety.
					$flat_value = acf_bindings_flatten_value( $value );
					$value      = is_array( $value ) && null !== $flat_value ? wp_json_encode( $value ) : $flat_value;
			}
		}

		return apply_filters( 'acf/blocks/binding_value', $value, $source_attrs, $block_instance, $attribute_name );
	}
}
