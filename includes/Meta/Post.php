<?php
/**
 * Adds support for saving/retrieving values from post meta.
 *
 * @package    SCF
 * @subpackage Meta
 * @since      SCF 6.5
 */

namespace SCF\Meta;

/**
 * A class to add support for saving to standard post meta.
 */
class Post extends MetaLocation {

	/**
	 * The unique slug/name of the meta location.
	 *
	 * @var string
	 */
	public string $location_type = 'post';

	/**
	 * Updates an object's metadata, skipping protected post meta keys.
	 *
	 * @since SCF 6.9.11
	 *
	 * @param integer|string $object_id The ID of the object the metadata is for.
	 * @param array          $meta      The metadata to save to the object.
	 * @return void
	 */
	public function update_meta( $object_id = 0, array $meta = array() ) {
		$meta = array_filter(
			$meta,
			static function ( $name ) use ( $object_id ) {
				return ! scf_is_protected_post_meta_key( $name, (int) $object_id );
			},
			ARRAY_FILTER_USE_KEY
		);

		parent::update_meta( $object_id, $meta );
	}

	/**
	 * Updates a field value, unless the field name is a protected post meta key.
	 *
	 * @since SCF 6.9.11
	 *
	 * @param integer|string $object_id The ID of the object the metadata is for.
	 * @param array          $field     The field array.
	 * @param mixed          $value     The metadata value.
	 * @return integer|boolean
	 */
	public function update_value( $object_id = 0, array $field = array(), $value = '' ) {
		if ( scf_is_protected_post_meta_key( $field['name'] ?? '', (int) $object_id ) ) {
			return false;
		}

		return parent::update_value( $object_id, $field, $value );
	}

	/**
	 * Deletes a field value, unless the field name is a protected post meta key.
	 *
	 * @since SCF 6.9.11
	 *
	 * @param integer|string $object_id The ID of the object the metadata is for.
	 * @param array          $field     The field array.
	 * @return boolean
	 */
	public function delete_value( $object_id = 0, array $field = array() ): bool {
		if ( scf_is_protected_post_meta_key( $field['name'] ?? '', (int) $object_id ) ) {
			return false;
		}

		return parent::delete_value( $object_id, $field );
	}

	/**
	 * Updates a reference key, unless the key is a protected post meta key.
	 *
	 * @since SCF 6.9.11
	 *
	 * @param integer|string $object_id  The ID of the object the metadata is for.
	 * @param string         $field_name The name of the field to update the reference for.
	 * @param string         $value      The value of the reference key.
	 * @return integer|boolean
	 */
	public function update_reference( $object_id = 0, string $field_name = '', string $value = '' ) {
		if ( scf_is_protected_post_meta_key( $this->reference_prefix . $field_name, (int) $object_id ) ) {
			return false;
		}

		return parent::update_reference( $object_id, $field_name, $value );
	}

	/**
	 * Deletes a reference key, unless the key is a protected post meta key.
	 *
	 * @since SCF 6.9.11
	 *
	 * @param integer|string $object_id  The ID of the object the metadata is for.
	 * @param string         $field_name The name of the field to delete the reference from.
	 * @return boolean
	 */
	public function delete_reference( $object_id = 0, string $field_name = '' ): bool {
		if ( scf_is_protected_post_meta_key( $this->reference_prefix . $field_name, (int) $object_id ) ) {
			return false;
		}

		return parent::delete_reference( $object_id, $field_name );
	}
}
