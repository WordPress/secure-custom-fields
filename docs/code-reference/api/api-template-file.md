# API Template Global Functions

## `get_field()`

This function will return a custom field value for a specific field name/key + post_id.
There is a 3rd parameter to turn on/off formatting. This means that an image field will not use
its 'return option' to format the value but return only what was saved in the database

* @since   ACF 3.6
* @param string  $selector     The field name or key.
* @param mixed   $post_id      The post_id of which the value is saved against.
* @param boolean $format_value Whether or not to format the value as described above.
* @param boolean $escape_html  If we're formatting the value, make sure it's also HTML safe.
* @return mixed

## `the_field()`

This function is the same as echo get_field(), but will escape the value for safe HTML output regardless of parameters.

* @since   ACF 1.0.3
* @param string  $selector     The field name or key.
* @param mixed   $post_id      The post_id of which the value is saved against.
* @param boolean $format_value Enable formatting of value. Default true.
* @return void

## `_acf_log_escaped_html()`

Logs instances of ACF successfully escaping unsafe HTML.

* @since ACF 6.2.5
* @param string $function The function that resulted in HTML being escaped.
* @param string $selector The selector (field key, name, etc.) passed to that function.
* @param array  $field    The field being queried when HTML was escaped.
* @param mixed  $post_id  The post ID the function was called on.
* @return void

## `_acf_get_escaped_html_log()`

Returns an array of instances where HTML was altered due to escaping in the_field or a shortcode.

* @since ACF 6.2.5
* @return array

## `_acf_update_escaped_html_log()`

Updates the array of instances where HTML was altered due to escaping in the_field or a shortcode.

* @since ACF 6.2.5
* @param array $escaped The array of instances.
* @return boolean True on success, or false on failure.

## `_acf_delete_escaped_html_log()`

Deletes the array of instances where HTML was altered due to escaping in the_field or a shortcode.
Since ACF 6.2.7, also clears the legacy `acf_will_escape_html_log` option to clean up.

* @since ACF 6.2.5
* @return boolean True on success, or false on failure.

## `get_field_object()`

This function will return an array containing all the field data for a given field_name.

* @since ACF 3.6
* @param string  $selector     The field name or key.
* @param mixed   $post_id      The post_id of which the value is saved against.
* @param boolean $format_value Whether to format the field value.
* @param boolean $load_value   Whether to load the field value.
* @param boolean $escape_html  Should the field return a HTML safe formatted value if $format_value is true.
* @return array|false $field

## `acf_maybe_get_field()`

This function will return a field for the given selector.
It will also review the field_reference to ensure the correct field is returned which makes it useful for the template API

* @since   ACF 5.2.3
* @param   $selector (mixed) identifier of field. Can be an ID, key, name or post object
* @param $post_id (mixed) the post_id of which the value is saved against
* @param $strict (boolean) if true, return a field only when a field key is found.
* @return  $field (array)

## `acf_maybe_get_sub_field()`

This function will attempt to find a sub field

* @since   ACF 5.4.0
* @param   $post_id (int)
* @return $post_id (int)

## `get_fields()`

This function will return an array containing all the custom field values for a specific post_id.
The function is not very elegant and wastes a lot of PHP memory / SQL queries if you are not using all the values.

* @since   ACF 3.6
* @param mixed   $post_id      The post_id of which the value is saved against.
* @param boolean $format_value Whether or not to format the field value.
* @param boolean $escape_html  Should the field return a HTML safe formatted value if $format_value is true.
* @return array|false Associative array where field name => field value, or false on failure.

## `get_field_objects()`

This function will return an array containing all the custom field objects for a specific post_id.
The function is not very elegant and wastes a lot of PHP memory / SQL queries if you are not using all the fields / values.

* @since ACF 3.6
* @param mixed   $post_id      The post_id of which the value is saved against.
* @param boolean $format_value Whether or not to format the field value.
* @param boolean $load_value   Whether or not to load the field value.
* @param boolean $escape_html  Should the field return a HTML safe formatted value if $format_value is true.
* @return array|false Associative array where field name => field, or false on failure.

## `have_rows()`

Checks if a field (such as Repeater or Flexible Content) has any rows of data to loop over.
This function is intended to be used in conjunction with the_row() to step through available values.

* @since   ACF 4.3.0
* @param   string $selector The field name or field key.
* @param mixed  $post_id  The post ID where the value is saved. Defaults to the current post.
* @return boolean

## `the_row()`

This function will progress the global repeater or flexible content value 1 row

* @since   ACF 4.3.0
* @param   N/A
* @return (array) the current row data

## `get_row_sub_field()`

This function is used inside a 'has_sub_field' while loop to return a sub field object

* @since   ACF 5.3.8
* @param   $selector (string)
* @return (array)

## `get_row_sub_value()`

This function is used inside a 'has_sub_field' while loop to return a sub field value

* @since   ACF 5.3.8
* @param   $selector (string)
* @return (mixed)

## `reset_rows()`

This function will find the current loop and unset it from the global array.
To be used when loop finishes or a break is used

* @since   ACF 5.0.0
* @param   $hard_reset (boolean) completely wipe the global variable, or just unset the active row
* @return (boolean)

## `has_sub_field()`

This function is used inside a while loop to return either true or false (loop again or stop).
When using a repeater or flexible content field, it will loop through the rows until
there are none left or a break is detected

* @since   ACF 1.0.3
* @param   $field_name (string) the field name
* @param $post_id (mixed) the post_id of which the value is saved against
* @return (boolean)

## `has_sub_fields()`

Alias of has_sub_field

## `get_sub_field()`

This function is used inside a 'has_sub_field' while loop to return a sub field value

* @since ACF 1.0.3
* @param string  $selector     The field name or key.
* @param boolean $format_value Whether or not to format the value as described above.
* @param boolean $escape_html  If we're formatting the value, make sure it's also HTML safe.
* @return mixed

## `the_sub_field()`

This function is the same as echo get_sub_field(), but will escape the value for safe HTML output.

* @since   ACF 1.0.3
* @param string  $field_name   The field name.
* @param boolean $format_value Enable formatting of value. When false, the field value will be escaped at this level with `acf_esc_html`. Default true.
* @return void

## `get_sub_field_object()`

This function is used inside a 'has_sub_field' while loop to return a sub field object

* @since ACF 3.5.8.1
* @param string  $selector     The field name or key.
* @param boolean $format_value Whether to format the field value.
* @param boolean $load_value   Whether to load the field value.
* @param boolean $escape_html  Should the field return a HTML safe formatted value.
* @return mixed

## `get_row_layout()`

This function will return a string representation of the current row layout within a 'have_rows' loop

* @since   ACF 3.0.6
* @return mixed

## `acf_shortcode()`

This function is used to add basic shortcode support for the ACF plugin
eg. [acf field="heading" post_id="123" format_value="1"]

* @since ACF 1.1.1
* @param array $atts The shortcode attributes.
* @return string|void

## `scf_shortcode_can_read_object()`

Checks whether the shortcode may read fields from a non-post object.

* @since SCF 6.9.12
* @param array       $decoded_post_id The decoded post ID (`type` and `id`).
* @param array|false $field           The field array, or false if not found.
* @return boolean

## `scf_escape_shortcode_in_untrusted_block()`

Stops the [acf] shortcode from running in block output that was not written by the post author.

* Core renders blocks before it runs do_shortcode() on post content and block widgets, so text that a
block prints on behalf of visitors or remote feeds is searched for shortcodes as if the author wrote it.
* @since SCF 6.9.11
* @param string $block_content The block output.
* @param array  $block         The parsed block.
* @return string

## `scf_get_legacy_widget_settings()`

Returns the settings of the widget that a Legacy Widget block renders.

* @since SCF 6.9.14.1
* @param array $attrs The block attributes.
* @return mixed The settings, serialized if the block stores them itself.

## `scf_escape_shortcodes_from_outside_block()`

Escapes the [acf] shortcodes in a block's output, except the ones its author wrote in the block.

* @since SCF 6.9.14
* @param string $html The block output.
* @param array  $own  What the author wrote: the parsed block, or its attributes and inner content.
* @return string

## `scf_escape_shortcodes_in_embed()`

Shows the shortcodes in the title or HTML of an embed as text.

* @since SCF 6.9.14.1
* @param string|false $html The embed.
* @return string|false

## `acf_bindings_should_reduce_user_data()`

Checks whether a User field's value should be reduced to user IDs before it is
output by the [acf] shortcode or an ACF block binding.

* Both render into pages that anyone can view, so unlike the REST API this isn't
gated on a capability. Only User fields are handled: field types that can contain
a User field, such as Group and Clone, can't be output through bindings, and
acf_bindings_flatten_value() outputs nothing for the nested arrays they'd produce.
* @since ACF 6.8.11
* @param array|false    $field   The field array.
* @param integer|string $post_id The ACF post ID the value is loaded from.
* @param string         $context Where the value is output. Either 'shortcode' or 'bindings'.
* @return boolean

## `scf_bindings_links_unreadable_post()`

Checks whether a Link or Page Link field links to a post the current user can't read.

* The [acf] shortcode and ACF block bindings output nothing for such a field. Its formatted value
only leaves those posts out inside ACF Blocks, and a post ID stored by the Link field's old format
expands to the post's title.
* @since SCF 6.9.13
* @param array|false    $field   The field array.
* @param integer|string $post_id The ACF post ID the value is loaded from.
* @return boolean

## `acf_bindings_reduce_user_value()`

Reduces a formatted User field value to user IDs.

* User arrays and objects become integer IDs. Scalar values, such as IDs or text that
a format_value filter has already produced, are left as they are, so numeric-looking
text such as '007' isn't cast to an integer.
* @since ACF 6.8.11
* @param mixed $value The formatted User field value.
* @param array $field The field array.
* @return mixed

## `acf_bindings_flatten_value()`

Flattens a field value for output by the [acf] shortcode or an ACF block binding.

* Arrays are joined into a comma separated list when every item is scalar. Anything
that can't be converted to a string, such as post or user objects, returns null.
* @since ACF 6.8.11
* @param mixed $value The field value.
* @return string|integer|float|boolean|null

## `_acf_update_api_value()`

The internal ACF function to save a value passed to an API function, such as update_field().

* Values passed by code weren't submitted by a user, even when the code runs during a user-submitted
save, such as from an `acf/update_value` callback, so they aren't checked like submitted values.
* @since ACF 6.8.11
* @param mixed          $value   The value to save.
* @param integer|string $post_id The ACF post ID to save the value to.
* @param array          $field   The field array.
* @return boolean

## `update_field()`

This function will update a value in the database

* @since   ACF 3.1.9
* @param string $selector The field name or key.
* @param mixed  $value    The value to save in the database.
* @param mixed  $post_id  The post_id of which the value is saved against.
* @return boolean

## `update_sub_field()`

This function will update a value of a sub field in the database

* @since   ACF 5.0.0
* @param   $selector (mixed) the sub field name or key, or an array of ancestors
* @param $value (mixed) the value to save in the database
* @param $post_id (mixed) the post_id of which the value is saved against
* @return  boolean

## `delete_field()`

This function will remove a value from the database

* @since   ACF 3.1.9
* @param   $selector (string) the field name or key
* @param $post_id (mixed) the post_id of which the value is saved against
* @return  boolean

## `delete_sub_field()`

This function will delete a value of a sub field in the database

* @since   ACF 5.0.0
* @param   $selector (mixed) the sub field name or key, or an array of ancestors
* @param $value (mixed) the value to save in the database
* @param $post_id (mixed) the post_id of which the value is saved against
* @return (boolean)

## `add_row()`

This function will add a row of data to a field

* @since   ACF 5.2.3
* @param   $selector (string)
* @param $row (array)
* @param $post_id (mixed)
* @return (boolean)

## `add_sub_row()`

This function will add a row of data to a field

* @since   ACF 5.2.3
* @param   $selector (string)
* @param $row (array)
* @param $post_id (mixed)
* @return (boolean)

## `update_row()`

This function will update a row of data to a field

* @since   ACF 5.2.3
* @param   $selector (string)
* @param $i (int)
* @param $row (array)
* @param $post_id (mixed)
* @return (boolean)

## `update_sub_row()`

This function will add a row of data to a field

* @since   ACF 5.2.3
* @param   $selector (string)
* @param $row (array)
* @param $post_id (mixed)
* @return (boolean)

## `delete_row()`

This function will delete a row of data from a field

* @since   ACF 5.2.3
* @param   $selector (string)
* @param $i (int)
* @param $post_id (mixed)
* @return (boolean)

## `delete_sub_row()`

This function will add a row of data to a field

* @since   ACF 5.2.3
* @param   $selector (string)
* @param $row (array)
* @param $post_id (mixed)
* @return (boolean)

## `create_field()`

Deprecated Functions

* These functions are outdated
* @since   ACF 1.0.0
* @param   n/a
* @return n/a

---
