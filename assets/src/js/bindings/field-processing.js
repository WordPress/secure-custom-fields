/**
 * Field processing utilities for block bindings
 *
 * @since 6.5.0
 */

/**
 * External dependencies
 */
import DOMPurify from 'dompurify';

/**
 * WordPress dependencies
 */
import { escapeHTML } from '@wordpress/escape-html';

/**
 * Bindable block attributes that the editor sets as plain DOM attributes
 * (core/image, core/button, core/post-date, core/navigation-link). Every
 * other bound attribute (content, text, caption) is rendered as rich text,
 * i.e. as HTML.
 *
 * @since SCF 6.9.11
 */
const PLAIN_ATTRIBUTES = [
	'id',
	'url',
	'alt',
	'title',
	'rel',
	'linkTarget',
	'datetime',
];

/**
 * Sanitizes a field value that the editor will render as HTML.
 *
 * The server-side binding outputs the same value through acf_esc_html() and
 * wp_kses_post(); stored values may have been written by users without
 * unfiltered_html, so the editor must not render them as raw HTML either.
 * Removes scripts, frames, event handlers and javascript: URLs, but keeps
 * what the front end keeps and rich text can set, such as link targets and
 * inline colors. With the datastore on, edits to the bound text are saved
 * back to the field, so anything removed here would be lost.
 *
 * @since SCF 6.9.11
 *
 * @param {string} attribute The attribute being bound.
 * @param {*}      value     The resolved field value.
 * @return {*} The value, safe to render in the editor.
 */
export function sanitizeBindingValue( attribute, value ) {
	if ( 'string' !== typeof value || PLAIN_ATTRIBUTES.includes( attribute ) ) {
		return value;
	}

	if ( ! DOMPurify.isSupported ) {
		return escapeHTML( value );
	}

	return DOMPurify.sanitize( value, {
		USE_PROFILES: { html: true },
		ADD_ATTR: [ 'target' ],
		FORBID_TAGS: [ 'style', 'form' ],
	} );
}

/**
 * Gets the SCF fields from the post entity.
 *
 * @since 6.5.0
 *
 * @param {Object} post The post entity object.
 * @return {Object} The SCF fields object with source data.
 */
export function getSCFFields( post ) {
	if ( ! post?.acf ) {
		return {};
	}

	// Extract only the _source fields which contain the formatted data
	const sourceFields = {};
	Object.entries( post.acf ).forEach( ( [ key, value ] ) => {
		if ( key.endsWith( '_source' ) ) {
			// Remove the _source suffix to get the field name
			const fieldName = key.replace( '_source', '' );
			sourceFields[ fieldName ] = value;
		}
	} );

	return sourceFields;
}

/**
 * Resolves image attribute values from an image object.
 *
 * @since 6.5.0
 *
 * @param {Object} imageObj  The image object from SCF field data.
 * @param {string} attribute The attribute to resolve (url, alt, title, id).
 * @return {string|number} The resolved attribute value.
 */
export function resolveImageAttribute( imageObj, attribute ) {
	if ( ! imageObj ) {
		return '';
	}

	switch ( attribute ) {
		case 'url':
			return imageObj.url || '';
		case 'alt':
			return imageObj.alt || '';
		case 'title':
			return imageObj.title || '';
		case 'id':
			return imageObj.id || imageObj.ID || '';
		default:
			return '';
	}
}

/**
 * Processes a single field binding and returns its resolved value.
 *
 * @since 6.7.0
 *
 * @param {string} attribute The attribute being bound.
 * @param {Object} args      The binding arguments.
 * @param {Object} scfFields The SCF fields object.
 * @return {string|number} The resolved field value, sanitized for the attribute.
 */
export function processFieldBinding( attribute, args, scfFields ) {
	return sanitizeBindingValue(
		attribute,
		resolveFieldBinding( attribute, args, scfFields )
	);
}

/**
 * Resolves the raw value of a single field binding.
 *
 * @since SCF 6.9.11
 *
 * @param {string} attribute The attribute being bound.
 * @param {Object} args      The binding arguments.
 * @param {Object} scfFields The SCF fields object.
 * @return {string|number} The resolved field value.
 */
function resolveFieldBinding( attribute, args, scfFields ) {
	const fieldName = args?.key;
	const fieldConfig = scfFields[ fieldName ];

	if ( ! fieldConfig ) {
		return '';
	}

	const fieldType = fieldConfig.type;
	const fieldValue = fieldConfig.formatted_value;

	// Blocks build REST paths from `id`, so only an image field's positive
	// integer attachment ID may be bound to it.
	if ( 'id' === attribute ) {
		const id =
			'image' === fieldType
				? String( resolveImageAttribute( fieldValue, attribute ) )
				: '';
		return /^[1-9]\d*$/.test( id ) ? Number( id ) : '';
	}

	switch ( fieldType ) {
		case 'image':
			return resolveImageAttribute( fieldValue, attribute );

		case 'checkbox':
			// For checkbox fields, join array values or return as string
			if ( Array.isArray( fieldValue ) ) {
				return fieldValue.join( ', ' );
			}
			return fieldValue ? String( fieldValue ) : '';

		case 'number':
		case 'range':
			return fieldValue ? String( fieldValue ) : '';

		case 'date_picker':
		case 'text':
		case 'textarea':
		case 'url':
		case 'email':
		case 'select':
		default:
			return fieldValue ? String( fieldValue ) : '';
	}
}

/**
 * Formats a field key into a human-readable label.
 *
 * @since 6.7.0
 *
 * @param {string} fieldKey The field key (e.g., 'my_field_name').
 * @return {string} Formatted label (e.g., 'My Field Name').
 */
export function formatFieldLabel( fieldKey ) {
	if ( ! fieldKey ) {
		return '';
	}

	return fieldKey
		.split( '_' )
		.map( ( word ) => word.charAt( 0 ).toUpperCase() + word.slice( 1 ) )
		.join( ' ' );
}

/**
 * Gets the field label from metadata or formats the field key.
 *
 * @since 6.7.0
 * @param {string} fieldKey        The field key.
 * @param {Object} fieldMetadata   Optional field metadata object.
 * @param {string} defaultLabel    Optional default label to use.
 * @return {string} The field label.
 */
export function getFieldLabel(
	fieldKey,
	fieldMetadata = null,
	defaultLabel = ''
) {
	if ( ! fieldKey ) {
		return defaultLabel;
	}

	// Try to get the label from the provided metadata
	if ( fieldMetadata && fieldMetadata[ fieldKey ]?.label ) {
		return fieldMetadata[ fieldKey ].label;
	}

	// Fallback: format field key as a label
	return formatFieldLabel( fieldKey );
}
