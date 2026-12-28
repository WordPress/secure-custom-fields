<?php

if ( ! class_exists( 'acf_field_select' ) ) :

	class acf_field_select extends acf_field {



		/**
		 * This function will setup the field type data
		 *
		 * @type    function
		 * @date    5/03/2014
		 * @since   ACF 5.0.0
		 *
		 * @param   n/a
		 * @return  n/a
		 */
		function initialize() {

			// vars
			$this->name          = 'select';
			$this->label         = _x( 'Select', 'noun', 'secure-custom-fields' );
			$this->category      = 'choice';
			$this->description   = __( 'A dropdown list with a selection of choices that you specify.', 'secure-custom-fields' );
			$this->preview_image = acf_get_url() . '/assets/images/field-type-previews/field-preview-select.png';
			$this->doc_url       = 'https://developer.wordpress.org/secure-custom-fields/features/fields/select/';
			$this->tutorial_url  = 'https://developer.wordpress.org/secure-custom-fields/features/fields/select/select-tutorial/';
			$this->defaults      = array(
				'multiple'       => 0,
				'allow_null'     => 0,
				'choices'        => array(),
				'default_value'  => '',
				'ui'             => 0,
				'ajax'           => 0,
				'placeholder'    => '',
				'return_format'  => 'value',
				'create_options' => 0,
				'save_options'   => 0,
			);

			// ajax
			add_action( 'wp_ajax_acf/fields/select/query', array( $this, 'ajax_query' ) );
			add_action( 'wp_ajax_nopriv_acf/fields/select/query', array( $this, 'ajax_query' ) );

			add_filter( 'acf/pre_update_value', array( $this, 'snapshot_stored_choice_values' ), 1, 4 );
		}


		/**
		 * Enqueues admin scripts for the Select field.
		 *
		 * @since ACF 5.3.2
		 *
		 * @return void
		 */
		public function input_admin_enqueue_scripts() {
			// Bail early if not enqueuing select2.
			if ( ! acf_get_setting( 'enqueue_select2' ) ) {
				return;
			}

			global $wp_scripts;

			$min   = defined( 'SCF_DEVELOPMENT_MODE' ) && SCF_DEVELOPMENT_MODE ? '' : '.min';
			$major = acf_get_setting( 'select2_version' );

			// attempt to find 3rd party Select2 version
			// - avoid including v3 CSS when v4 JS is already enqueued.
			if ( isset( $wp_scripts->registered['select2'] ) ) {
				$major = (int) $wp_scripts->registered['select2']->ver;
			}

			if ( $major === 3 ) {
				// Use v3 if necessary.
				$version = '3.5.2';
				$script  = acf_get_url( "assets/inc/select2/3/select2{$min}.js" );
				$style   = acf_get_url( 'assets/inc/select2/3/select2.css' );
			} else {
				// Default to v4.
				$version = '4.0.13';
				$script  = acf_get_url( "assets/inc/select2/4/select2.full{$min}.js" );
				$style   = acf_get_url( "assets/inc/select2/4/select2{$min}.css" );
			}

			wp_enqueue_script( 'select2', $script, array( 'jquery' ), $version );
			wp_enqueue_style( 'select2', $style, '', $version );

			acf_localize_data(
				array(
					'select2L10n' => array(
						'matches_1'            => _x( 'One result is available, press enter to select it.', 'Select2 JS matches_1', 'secure-custom-fields' ),
						/* translators: %d - number of results available in select field */
						'matches_n'            => _x( '%d results are available, use up and down arrow keys to navigate.', 'Select2 JS matches_n', 'secure-custom-fields' ),
						'matches_0'            => _x( 'No matches found', 'Select2 JS matches_0', 'secure-custom-fields' ),
						'input_too_short_1'    => _x( 'Please enter 1 or more characters', 'Select2 JS input_too_short_1', 'secure-custom-fields' ),
						/* translators: %d - number of characters to enter into select field input */
						'input_too_short_n'    => _x( 'Please enter %d or more characters', 'Select2 JS input_too_short_n', 'secure-custom-fields' ),
						'input_too_long_1'     => _x( 'Please delete 1 character', 'Select2 JS input_too_long_1', 'secure-custom-fields' ),
						/* translators: %d - number of characters that should be removed from select field */
						'input_too_long_n'     => _x( 'Please delete %d characters', 'Select2 JS input_too_long_n', 'secure-custom-fields' ),
						'selection_too_long_1' => _x( 'You can only select 1 item', 'Select2 JS selection_too_long_1', 'secure-custom-fields' ),
						/* translators: %d - maximum number of items that can be selected in the select field */
						'selection_too_long_n' => _x( 'You can only select %d items', 'Select2 JS selection_too_long_n', 'secure-custom-fields' ),
						'load_more'            => _x( 'Loading more results&hellip;', 'Select2 JS load_more', 'secure-custom-fields' ),
						'searching'            => _x( 'Searching&hellip;', 'Select2 JS searching', 'secure-custom-fields' ),
						'load_fail'            => _x( 'Loading failed', 'Select2 JS load_fail', 'secure-custom-fields' ),
					),
				)
			);
		}

		/**
		 * AJAX handler for getting Select field choices.
		 *
		 * @since ACF 5.0.0
		 *
		 * @return void
		 */
		public function ajax_query() {
			$nonce = acf_request_arg( 'nonce', '' );
			$key   = acf_request_arg( 'field_key', '' );

			$is_field_key = acf_is_field_key( $key );

			// Back-compat for field settings.
			if ( ! $is_field_key ) {
				if ( ! acf_current_user_can_admin() ) {
					die();
				}

				$nonce = '';
				$key   = '';
			}

			if ( ! acf_verify_ajax( $nonce, $key, $is_field_key, 'select' ) ) {
				die();
			}

			// Query the field the nonce was checked for.
			$options = array_merge( $_POST, array( 'field_key' => acf_request_arg( 'field_key', '' ) ) );

			acf_send_ajax_results( $this->get_ajax_query( $options ) );
		}

		/**
		 * This function will return an array of data formatted for use in a select2 AJAX response
		 *
		 * @since   ACF 5.0.9
		 *
		 * @param array $options An array of options.
		 * @return array A select2 compatible array of options.
		 */
		public function get_ajax_query( $options = array() ) {
			$options = acf_parse_args(
				$options,
				array(
					'post_id'   => 0,
					's'         => '',
					'field_key' => '',
					'paged'     => 1,
				)
			);

			$shortcut = apply_filters( 'acf/fields/select/query', array(), $options );
			$shortcut = apply_filters( 'acf/fields/select/query/key=' . $options['field_key'], $shortcut, $options );
			if ( ! empty( $shortcut ) ) {
				return $shortcut;
			}

			// load field.
			$field = acf_get_field( $options['field_key'] );
			if ( ! $field ) {
				return false;
			}

			// get choices.
			$choices = acf_get_array( $field['choices'] );
			if ( empty( $field['choices'] ) ) {
				return false;
			}

			$results = array();
			$s       = null;

			// search.
			if ( isset( $options['s'] ) && '' !== $options['s'] ) {

				// strip slashes (search may be integer)
				$s = strval( $options['s'] );
				$s = wp_unslash( $s );
			}

			foreach ( $field['choices'] as $k => $v ) {

				// ensure $v is a string.
				$v = strval( $v );

				// if searching, but doesn't exist.
				if ( is_string( $s ) && stripos( $v, $s ) === false ) {
					continue;
				}

				// append results.
				$results[] = array(
					'id'   => $k,
					'text' => $v,
				);
			}

			$response = array(
				'results' => $results,
			);

			return $response;
		}


		/**
		 * Creates the HTML interface for the field.
		 *
		 * @param array $field An array holding all the field's data.
		 * @return  void
		 *
		 * @since   ACF 3.6
		 */
		function render_field( $field ) {

			$value   = acf_get_array( $field['value'] );
			$choices = acf_get_array( $field['choices'] );

			if ( empty( $field['placeholder'] ) ) {
				$field['placeholder'] = _x( 'Select', 'verb', 'secure-custom-fields' );
			}

			// Add empty value (allows '' to be selected).
			if ( empty( $value ) ) {
				$value = array( '' );
			}

			// Prepend empty choice
			// - only for single selects
			// - have tried array_merge but this causes keys to re-index if is numeric (post ID's)
			if ( isset( $field['allow_null'] ) && $field['allow_null'] && isset( $field['multiple'] ) && ! $field['multiple'] ) {
				$choices = array( '' => "- {$field['placeholder']} -" ) + $choices;
			}

			// Clean up choices if using ajax.
			if ( isset( $field['ui'] ) && $field['ui'] && isset( $field['ajax'] ) && $field['ajax'] ) {
				$minimal = array();
				foreach ( $value as $key ) {
					if ( isset( $choices[ $key ] ) ) {
						$minimal[ $key ] = $choices[ $key ];
					}
				}
				$choices = $minimal;
			}

			$select = array(
				'id'               => acf_maybe_get( $field, 'id', '' ),
				'class'            => acf_maybe_get( $field, 'class', '' ),
				'name'             => acf_maybe_get( $field, 'name', '' ),
				'data-ui'          => acf_maybe_get( $field, 'ui', '' ),
				'data-ajax'        => acf_maybe_get( $field, 'ajax', '' ),
				'data-multiple'    => acf_maybe_get( $field, 'multiple', '' ),
				'data-placeholder' => acf_maybe_get( $field, 'placeholder', '' ),
				'data-allow_null'  => acf_maybe_get( $field, 'allow_null', '' ),
			);

			if ( ! empty( $field['aria-label'] ) ) {
				$select['aria-label'] = $field['aria-label'];
			}

			if ( isset( $field['multiple'] ) && $field['multiple'] ) {
				$select['multiple'] = 'multiple';
				$select['size']     = 5;
				$select['name']    .= '[]';

				// Reduce size to single line if UI.
				if ( isset( $field['ui'] ) && $field['ui'] ) {
					$select['size'] = 1;
				}
			}

			if ( ! empty( $field['create_options'] ) && $field['ui'] ) {
				$select['data-create_options'] = true;
			}

			// special atts
			if ( ! empty( $field['readonly'] ) ) {
				$select['readonly'] = 'readonly';
			}
			if ( ! empty( $field['disabled'] ) ) {
				$select['disabled'] = 'disabled';
			}
			if ( ! empty( $field['ajax_action'] ) ) {
				$select['data-ajax_action'] = $field['ajax_action'];
			}
			if ( ! empty( $field['nonce'] ) ) {
				$select['data-nonce'] = $field['nonce'];
			}
			if ( isset( $field['ajax'] ) && $field['ajax'] && empty( $field['nonce'] ) && isset( $field['key'] ) && acf_is_field_key( $field['key'] ) ) {
				$select['data-nonce'] = wp_create_nonce( 'acf_field_' . $this->name . '_' . $field['key'] );
			}
			if ( ! empty( $field['hide_search'] ) ) {
				$select['data-minimum-results-for-search'] = '-1';
			}

			// hidden input is needed to allow validation to see <select> element with no selected value
			if ( ( isset( $field['multiple'] ) && $field['multiple'] ) || ( isset( $field['ui'] ) && $field['ui'] ) ) {
				acf_hidden_input(
					array(
						'id'   => $field['id'] . '-input',
						'name' => $field['name'],
					)
				);
			}

			// append
			$select['value']   = $value;
			$select['choices'] = $choices;

			if ( ! empty( $field['create_options'] ) && $field['ui'] && is_array( $field['value'] ) ) {
				foreach ( $field['value'] as $value ) {
					// Already exists in choices.
					if ( isset( $field['choices'][ $value ] ) ) {
						continue;
					}

					$option = (string) $value;

					$select['choices'][ $option ] = $option;
				}
			}

			// render
			acf_select_input( $select );
		}


		/**
		 * Renders the field settings used in the "General" tab.
		 *
		 * @since ACF 3.6
		 *
		 * @param array $field An array holding all the field's data.
		 * @return void
		 */
		public function render_field_settings( $field ) {

			// encode choices (convert from array)
			$field['choices']       = acf_encode_choices( $field['choices'] );
			$field['default_value'] = acf_encode_choices( $field['default_value'], false );

			// choices
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Choices', 'secure-custom-fields' ),
					'instructions' => __( 'Enter each choice on a new line.', 'secure-custom-fields' ) . '<br />' . __( 'For more control, you may specify both a value and label like this:', 'secure-custom-fields' ) . '<br /><span class="acf-field-setting-example">' . __( 'red : Red', 'secure-custom-fields' ) . '</span>',
					'name'         => 'choices',
					'type'         => 'textarea',
				)
			);

			// default_value
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Default Value', 'secure-custom-fields' ),
					'instructions' => __( 'Enter each default value on a new line', 'secure-custom-fields' ),
					'name'         => 'default_value',
					'type'         => 'textarea',
				)
			);

			// return_format
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Return Format', 'secure-custom-fields' ),
					'instructions' => __( 'Specify the value returned', 'secure-custom-fields' ),
					'type'         => 'radio',
					'name'         => 'return_format',
					'layout'       => 'horizontal',
					'choices'      => array(
						'value' => __( 'Value', 'secure-custom-fields' ),
						'label' => __( 'Label', 'secure-custom-fields' ),
						'array' => __( 'Both (Array)', 'secure-custom-fields' ),
					),
				)
			);

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Select Multiple', 'secure-custom-fields' ),
					'instructions' => __( 'Allow content editors to select multiple values', 'secure-custom-fields' ),
					'name'         => 'multiple',
					'type'         => 'true_false',
					'ui'           => 1,
				)
			);
		}

		/**
		 * Renders the field settings used in the "Validation" tab.
		 *
		 * @since ACF 6.0
		 *
		 * @param array $field The field settings array.
		 * @return void
		 */
		public function render_field_validation_settings( $field ) {
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Allow Null', 'secure-custom-fields' ),
					'instructions' => '',
					'name'         => 'allow_null',
					'type'         => 'true_false',
					'ui'           => 1,
				)
			);
		}

		/**
		 * Renders the field settings used in the "Presentation" tab.
		 *
		 * @since ACF 6.0
		 *
		 * @param array $field The field settings array.
		 * @return void
		 */
		public function render_field_presentation_settings( $field ) {
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Stylized UI', 'secure-custom-fields' ),
					'instructions' => __( 'Use a stylized checkbox using select2', 'secure-custom-fields' ),
					'name'         => 'ui',
					'type'         => 'true_false',
					'ui'           => 1,
				)
			);

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Use AJAX to lazy load choices?', 'secure-custom-fields' ),
					'instructions' => '',
					'name'         => 'ajax',
					'type'         => 'true_false',
					'ui'           => 1,
					'conditions'   => array(
						'field'    => 'ui',
						'operator' => '==',
						'value'    => 1,
					),
				)
			);

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Create Options', 'secure-custom-fields' ),
					'instructions' => __( 'Allow content editors to create new options by typing in the Select input. Multiple options can be created from a comma separated string.', 'secure-custom-fields' ),
					'name'         => 'create_options',
					'type'         => 'true_false',
					'ui'           => 1,
					'conditions'   => array(
						array(
							'field'    => 'ui',
							'operator' => '==',
							'value'    => 1,
						),
						array(
							'field'    => 'multiple',
							'operator' => '==',
							'value'    => 1,
						),
					),
				)
			);

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Save Options', 'secure-custom-fields' ),
					'instructions' => __( 'Save created options back to the "Choices" setting in the field definition.', 'secure-custom-fields' ),
					'name'         => 'save_options',
					'type'         => 'true_false',
					'ui'           => 1,
					'conditions'   => array(
						array(
							'field'    => 'ui',
							'operator' => '==',
							'value'    => 1,
						),
						array(
							'field'    => 'multiple',
							'operator' => '==',
							'value'    => 1,
						),
						array(
							'field'    => 'create_options',
							'operator' => '==',
							'value'    => 1,
						),
					),
				)
			);
		}

		/**
		 * Filters the $value after it is loaded from the db.
		 *
		 * @since ACF 3.6
		 *
		 * @param mixed          $value   The value found in the database.
		 * @param integer|string $post_id The post_id from which the value was loaded.
		 * @param array          $field   The field array holding all the field options.
		 * @return mixed
		 */
		public function load_value( $value, $post_id, $field ) {

			// Return an array when field is set for multiple.
			if ( $field['multiple'] ) {
				if ( acf_is_empty( $value ) ) {
					return array();
				}
				return acf_array( $value );
			}

			// Otherwise, return a single value.
			return acf_unarray( $value );
		}


		/**
		 * Filters the $field before it is saved to the database.
		 *
		 * @since ACF 3.6
		 *
		 * @param array $field The field array holding all the field options.
		 * @return array
		 */
		public function update_field( $field ) {

			// Decode choices (convert to array).
			$field['choices']       = acf_decode_choices( $field['choices'] );
			$field['default_value'] = acf_decode_choices( $field['default_value'], true );

			// Convert back to string for single selects.
			if ( ! $field['multiple'] ) {
				$field['default_value'] = acf_unarray( $field['default_value'] );
			}

			return $field;
		}


		/**
		 * Filters the $value before it is updated in the db.
		 *
		 * @since ACF 3.6
		 *
		 * @param mixed          $value   The value which will be saved in the database.
		 * @param integer|string $post_id The post_id of which the value will be saved.
		 * @param array          $field   The field array holding all the field options.
		 *
		 * @return mixed
		 */
		public function update_value( $value, $post_id, $field ) {

			// Bail early if no value.
			if ( empty( $value ) ) {
				return $value;
			}

			// Format array of values.
			// - Parse each value as string for SQL LIKE queries.
			// - Guard against nested arrays (e.g. crafted POST input) by stringifying scalars only.
			if ( is_array( $value ) ) {
				$value = array_map(
					static function ( $v ) {
						return is_scalar( $v ) ? strval( $v ) : '';
					},
					$value
				);
			}

			// Save custom options back to the field definition if configured.
			if ( ! empty( $field['save_options'] ) && is_array( $value ) ) {
				// Only persist values added by this save. Edit forms re-submit the stored
				// value, which may have been entered by a user without the capability.
				$new_values = $this->get_values_not_yet_stored( $value, $post_id, $field );

				// Get the raw field, using the ID if present or the key otherwise (i.e. when using JSON).
				$selector = $field['ID'] ? $field['ID'] : $field['key'];
				$field    = acf_get_field( $selector );

				// Bail if we don't have a valid field or field ID (JSON only).
				if ( empty( $field['ID'] ) ) {
					return $value;
				}

				$this->append_user_choices_to_field( $new_values, $post_id, $field );
			}
			return $value;
		}

		/**
		 * Returns the submitted values which are not already stored on the object being
		 * saved, i.e. the ones entered by the current user.
		 *
		 * Edit forms render the stored value back into the form, so a save re-submits
		 * values which may have been entered by a user who is not allowed to change the
		 * field's choices. Only values which are new to the object may be persisted to
		 * the field definition on the strength of the current user's capability.
		 *
		 * The comparison is lenient: both sides are sanitized the way appended choices
		 * are, whitespace is ignored (browsers drop line breaks from text inputs) and
		 * the stored value is also compared as a browser decodes it from the rendered
		 * `value` attribute (`esc_attr()` does not double-encode character references).
		 *
		 * @internal Helper for SCF's choice field types; not intended for
		 *           external callers. Signature may change without notice.
		 *
		 * @since SCF 6.9.11
		 *
		 * @param mixed          $value   Submitted value or values.
		 * @param integer|string $post_id The post_id of which the value will be saved.
		 * @param array          $field   The field being saved (not the raw field, so
		 *                                that sub field names resolve to their meta).
		 * @return array The submitted values which are not stored yet.
		 */
		public function get_values_not_yet_stored( $value, $post_id, $field ) {
			$normalize = static function ( $v ) {
				if ( ! is_scalar( $v ) ) {
					return '';
				}
				return (string) preg_replace( '/[\s\p{C}]+/u', '', sanitize_text_field( (string) $v ) );
			};

			$stored_post_id = _acf_get_stored_values_post_id( $post_id );
			$stored_values  = array_merge(
				acf_get_array( acf_get_metadata_by_field( $stored_post_id, $field ) ),
				$this->get_stored_choice_values_snapshot( $post_id, $field )
			);

			$stored = array();
			foreach ( $stored_values as $v ) {
				if ( is_scalar( $v ) ) {
					$stored[] = $normalize( $v );
					$stored[] = $normalize( html_entity_decode( esc_attr( (string) $v ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				}
			}

			return array_filter(
				acf_get_array( $value ),
				static function ( $v ) use ( $stored, $normalize ) {
					return ! in_array( $normalize( wp_unslash( $v ) ), $stored, true );
				}
			);
		}

		/**
		 * Returns every value stored under a field's key on an object, in all Repeater and Flexible
		 * Content rows, as it was when the current submitted save first updated that field. Rows can
		 * move, and each is saved before the next one is compared, so a row's own value isn't enough.
		 *
		 * @internal Helper for SCF's choice field types.
		 *
		 * @since SCF 6.9.11
		 *
		 * @param integer|string $post_id The post_id being saved.
		 * @param array          $field   The field being saved.
		 * @return array
		 */
		public function get_stored_choice_values_snapshot( $post_id, $field ) {
			if ( ! _acf_is_checking_submitted_post_ids() || empty( $field['key'] ) ) {
				return array();
			}

			$post_id   = _acf_get_stored_values_post_id( $post_id );
			$snapshots = (array) acf_get_data( 'acf_stored_choice_values' );

			if ( ! isset( $snapshots[ $post_id ][ $field['key'] ] ) ) {
				$meta   = (array) acf_get_meta( $post_id );
				$values = array();

				foreach ( $meta as $name => $meta_value ) {
					if ( isset( $meta[ '_' . $name ] ) && $field['key'] === $meta[ '_' . $name ] ) {
						$values = array_merge( $values, acf_get_array( acf_maybe_unserialize( $meta_value ) ) );
					}
				}

				$snapshots[ $post_id ][ $field['key'] ] = $values;
				acf_set_data( 'acf_stored_choice_values', $snapshots );
			}

			return $snapshots[ $post_id ][ $field['key'] ];
		}

		/**
		 * Records the stored values of a field that can add choices, before the submitted save writes
		 * any of its rows. Field types can skip the comparison for some rows, but every row is updated.
		 *
		 * @internal
		 *
		 * @since SCF 6.9.11
		 *
		 * @param mixed          $check   The short-circuit value, returned unchanged.
		 * @param mixed          $value   The value being updated.
		 * @param integer|string $post_id The post_id being saved.
		 * @param array          $field   The field being updated.
		 * @return mixed
		 */
		public function snapshot_stored_choice_values( $check, $value, $post_id, $field ) {
			$adds_choices = array(
				'checkbox' => 'save_custom',
				'radio'    => 'save_other_choice',
				'select'   => 'save_options',
			);

			if ( is_array( $field ) && isset( $adds_choices[ $field['type'] ?? '' ] ) && ! empty( $field[ $adds_choices[ $field['type'] ] ] ) ) {
				$this->get_stored_choice_values_snapshot( $post_id, $field );
			}

			return $check;
		}

		/**
		 * Appends submitter-contributed values to a persisted field's `choices`
		 * array, subject to the `acf/fields/max_appended_choices` cap. Used by
		 * checkbox `save_custom` and select `save_options`. Callers must have
		 * already verified that the setting is enabled and that the field has
		 * an ID (i.e. it's not local/JSON-only).
		 *
		 * @internal Helper for SCF's choice field types; not intended for
		 *           external callers. Signature may change without notice.
		 *
		 * @since ACF 6.8.5
		 *
		 * @param array          $value   Submitted values.
		 * @param integer|string $post_id The post_id of which the value will be saved.
		 * @param array          $field   The persisted field array. Must have an ID.
		 * @return void
		 */
		public function append_user_choices_to_field( $value, $post_id, $field ) {
			/**
			 * Filters whether submitted values may be appended to a field's choices
			 * via the checkbox `save_custom`, radio `save_other_choice`, and select
			 * `save_options` settings. When false, the field definition is left
			 * unchanged. The submitter's own field value still saves to their post.
			 *
			 * For example, to only allow users who can edit posts to add choices:
			 *
			 *     add_filter( 'acf/fields/allow_append_choices', function () {
			 *         return current_user_can( 'edit_posts' );
			 *     } );
			 *
			 * @since ACF 6.8.11
			 *
			 * @param boolean        $allow   Whether to append submitted values. Default true.
			 * @param array          $field   The field array holding all the field options.
			 * @param integer|string $post_id The post_id of which the value will be saved.
			 */
			if ( ! apply_filters( 'acf/fields/allow_append_choices', true, $field, $post_id ) ) {
				return;
			}

			/**
			 * Filters the maximum number of choices that may be stored on a field
			 * via the checkbox `save_custom`, radio `save_other_choice`, and select
			 * `save_options` settings. Once reached, additional submitter-contributed
			 * values are not appended to the field definition. The submitter's own
			 * field value still saves to their post.
			 *
			 * @since ACF 6.8.5
			 *
			 * @param int            $max     Maximum number of choices. Default 1000.
			 * @param array          $field   The field array holding all the field options.
			 * @param integer|string $post_id The post_id of which the value will be saved.
			 */
			$max = (int) apply_filters( 'acf/fields/max_appended_choices', 1000, $field, $post_id );

			$appended = false;

			foreach ( $value as $v ) {
				// Skip if the raw submitted value matches an existing key,
				// preserving back-compat for fields whose choices contain
				// un-normalized keys (e.g. developer-registered with HTML).
				if ( isset( $field['choices'][ $v ] ) ) {
					continue;
				}

				// Unslash (fixes serialize single quote issue) and sanitize.
				$v = wp_unslash( $v );
				$v = sanitize_text_field( $v );

				// Skip if the normalized value is empty or already exists.
				if ( '' === $v || isset( $field['choices'][ $v ] ) ) {
					continue;
				}

				// Stop appending once the cap is reached.
				if ( count( $field['choices'] ) >= $max ) {
					break;
				}

				// Append to the field choices.
				$field['choices'][ $v ] = $v;
				$appended               = true;
			}

			// Save only if we actually appended a new choice.
			// The field is already unslashed, and acf_update_field() unslashes values
			// (but not keys) again, so slash it first to keep choice keys and values identical.
			// The other settings are already stored and the new choices are sanitized above,
			// so skip sanitization to leave the field's existing HTML alone.
			if ( $appended ) {
				acf_skip_internal_post_sanitization( 'acf_update_field', wp_slash( $field ) );
			}
		}


		/**
		 * Translates the field settings.
		 *
		 * @since ACF 5.3.2
		 *
		 * @param array $field The main field array.
		 * @return array
		 */
		public function translate_field( $field ) {

			$field['choices'] = acf_translate( $field['choices'] );
			return $field;
		}


		/**
		 * Filters the $value after it is loaded from the db, and before it is returned to the template.
		 *
		 * @since ACF 3.6
		 *
		 * @param mixed          $value   The value which was loaded from the database.
		 * @param integer|string $post_id The post_id from which the value was loaded.
		 * @param array          $field   The field array holding all the field options.
		 *
		 * @return mixed
		 */
		public function format_value( $value, $post_id, $field ) {
			if ( is_array( $value ) ) {
				foreach ( $value as $i => $val ) {
					$value[ $i ] = $this->format_value_single( $val, $post_id, $field );
				}
			} else {
				$value = $this->format_value_single( $value, $post_id, $field );
			}
			return $value;
		}

		/**
		 * Formats the value when the select is not a multi-select.
		 *
		 * @since 3.6
		 *
		 * @param mixed          $value   The value to format.
		 * @param integer|string $post_id The post_id from which the value was loaded.
		 * @param array          $field   The field array holding all the field options.
		 * @return mixed
		 */
		public function format_value_single( $value, $post_id, $field ) {
			// Bail early if is empty.
			if ( acf_is_empty( $value ) ) {
				return $value;
			}

			$label = acf_maybe_get( $field['choices'], $value, $value );

			if ( 'label' === $field['return_format'] ) {
				$value = $label;
			} elseif ( 'array' === $field['return_format'] ) {
				$value = array(
					'value' => $value,
					'label' => $label,
				);
			}

			return $value;
		}

		/**
		 * Validates select fields updated via the REST API.
		 *
		 * @param  boolean $valid The current validity boolean.
		 * @param  integer $value The value of the field.
		 * @param  array   $field The field array.
		 * @return boolean|WP_Error
		 */
		public function validate_rest_value( $valid, $value, $field ) {
			// rest_validate_request_arg() handles the other types, we just worry about strings.
			if ( is_null( $value ) || is_array( $value ) ) {
				return $valid;
			}

			if ( ! acf_maybe_get( $field, 'choices' ) ) {
				return $valid;
			}

			$option_keys = array_diff(
				array_keys( $field['choices'] ),
				array_values( $field['choices'] )
			);

			$allowed = empty( $option_keys ) ? $field['choices'] : $option_keys;

			if ( ! in_array( $value, $allowed ) ) {
				$prefix = isset( $field['prefix'] ) ? $field['prefix'] : '';
				$name   = isset( $field['name'] ) ? $field['name'] : '';
				$param  = sprintf( '%s[%s]', $prefix, $name );
				$data   = array(
					'param' => $param,
					'value' => $value,
				);
				$error  = sprintf(
					/* translators: 1: parameter, 2: allowed values */
					__( '%1$s is not one of %2$s', 'secure-custom-fields' ),
					$param,
					implode( ', ', $allowed )
				);

				return new WP_Error( 'rest_invalid_param', $error, $data );
			}

			return $valid;
		}

		/**
		 * Formats the choices available for the REST API.
		 *
		 * @since ACF 6.2
		 *
		 * @param array $choices The choices for the field.
		 * @return array
		 */
		public function format_rest_choices( $choices ) {
			$keys        = array_keys( $choices );
			$values      = array_values( $choices );
			$int_choices = array();

			if ( array_diff( $keys, $values ) ) {
				// User has specified custom keys.
				$choices = $keys;
			} else {
				// Default keys, same as value.
				$choices = $values;
			}

			// Assume everything is a string by default.
			$choices = array_map( 'strval', $choices );

			// Also allow integers if is_numeric().
			foreach ( $choices as $choice ) {
				if ( is_numeric( $choice ) ) {
					$int_choices[] = (int) $choice;
				}
			}

			return array_merge( $choices, $int_choices );
		}

		/**
		 * Return the schema array for the REST API.
		 *
		 * @param array $field The main field array.
		 * @return array
		 */
		public function get_rest_schema( array $field ) {
			$schema = array(
				'type'     => array( 'string', 'array', 'int', 'null' ),
				'required' => ! empty( $field['required'] ),
				'items'    => array(
					'type' => array( 'string', 'int' ),
					'enum' => $this->format_rest_choices( $field['choices'] ),
				),
			);

			if ( empty( $field['allow_null'] ) ) {
				$schema['minItems'] = 1;
			}

			if ( empty( $field['multiple'] ) ) {
				$schema['maxItems'] = 1;
			}

			if ( isset( $field['default_value'] ) && '' !== $field['default_value'] ) {
				$schema['default'] = $field['default_value'];
			}

			return $schema;
		}

		/**
		 * Returns an array of JSON-LD Property output types that are supported by this field type.
		 *
		 * @since 6.8
		 *
		 * @return string[]
		 */
		public function get_jsonld_output_types(): array {
			return array( 'Text' );
		}
	}


	// initialize
	acf_register_field_type( 'acf_field_select' );
endif; // class_exists check
