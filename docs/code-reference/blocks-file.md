# Blocks Global Functions

## `acf_add_block_namespace()`

Prefix block names for SCF blocks registered through block.json

* @since ACF 6.0.0
* @param array $metadata The block metadata array.
* @return array The original array with a prefixed block name if it's an ACF block.

## `acf_handle_json_block_registration()`

Handle an SCF block registered through block.json

* @since ACF 6.0.0
* @param array $settings The compiled block settings.
* @param array $metadata The raw json metadata.
* @return array Block registration settings with ACF required additions.

## `acf_is_acf_block_json()`

Check if a block.json block is an SCF block.

* @since ACF 6.0.0
* @param array $metadata The raw block metadata array.
* @return boolean

## `acf_block_json_process_fields()`

Recursively ensures every field in a set of block-inlined fields has a key,
generating `field_{block_slug}_{parent_path}_{name}` for any that don't.

* @since ACF 6.8.1
* @param array  $fields      The fields to process.
* @param string $block_slug  The sanitized block slug used to build keys.
* @param string $block_name  The original block name (used for error messages).
* @param string $parent_path Internal. Underscore-joined ancestor names for the current nesting level.
* @return array The processed fields, with keys filled in and invalid entries removed.

## `acf_register_block_field_group_from_fields()`

Registers a local field group for a block from an inline fields array,
as used by `acf.fields` in block.json and `fields` in acf_register_block_type().

* @since ACF 6.8.1
* @param string $block_name        The full block name (e.g. 'acf/my-block').
* @param string $block_title       The block's display title, used in the default group title.
* @param array  $fields            The fields defined inline on the block.
* @param string $field_group_title Optional. Overrides the auto-generated "Block: {title}" group title.
* @return boolean True if the field group was registered, false otherwise.

## `acf_register_block_type()`

Registers a block type.

* @date    18/2/19
* @since ACF 5.8.0
* @param   array $block The block settings.
* @return (array|false)

## `acf_register_block()`

See acf_register_block_type().

* @date    18/2/19
* @since ACF 5.7.12
* @param   array $block The block settings.
* @return (array|false)

## `acf_has_block_type()`

Returns true if a block type exists for the given name.

* @since   ACF 5.7.12
* @param   string $name The block type name.
* @return boolean

## `acf_get_block_types()`

Returns an array of all registered block types.

* @since   ACF 5.7.12
* @return  array

## `acf_get_block_type()`

Returns a block type for the given name.

* @since   ACF 5.7.12
* @param   string $name The block type name.
* @return (array|null)

## `acf_blocks_allow_dangerous_preview_scripts()`

Returns true if inline `<script>` tags in block preview HTML may run in the block editor for all ACF blocks.

* Preview HTML can contain field values entered by other, possibly lower-privileged, users, so inline scripts are
disabled by default. Individual block types can opt in with `allow_dangerous_preview_scripts` in
acf_register_block_type(), or `allowDangerousPreviewScripts` under the `acf` key in block.json. Enqueueing scripts
with the block and using the `render_block_preview` JS action is the recommended alternative.
* @since SCF 6.9.10
* @return boolean

## `acf_remove_block_type()`

Removes a block type for the given name.

* @since   ACF 5.7.12
* @param   string $name The block type name.
* @return void

## `acf_get_legacy_version_block_types()`

Returns registered block types that are still explicitly on a legacy
version (block version 2 or earlier), keyed by block name.

* On WP 7.1+, blocks without an explicit version default to V3, so any
registered block still reporting a version of 2 or lower has been
deliberately pinned to a legacy version (via block.json `blockVersion`,
`acf_register_block_type()`, or the `acf/blocks/default_block_version`
filter).
* @since SCF 6.9.6
* @return array An array of block titles keyed by block name.

## `acf_get_legacy_block_version_notice_option()`

Returns the site-wide dismissal option name for a legacy block notice context.

* @since SCF 6.9.6
* @param string $context The notice context: 'pre_upgrade' or 'post_upgrade'.
* @return string The option name used to store the dismissal.

## `acf_maybe_show_legacy_block_version_notice()`

Displays an admin notice on SCF admin screens when the site still has
blocks explicitly registered as a legacy version (V2 or earlier).

* Two variants are shown depending on the WordPress version:
* On WP 7.1+ ("post_upgrade"): the editor is now always iframed, so the
legacy V2 in-canvas edit form is already gone and fields appear in the
sidebar. This has already happened.
* On WP < 7.1 ("pre_upgrade"): a heads-up that updating to 7.1 will move
those fields to the sidebar, so the blocks should be migrated first.

* The notice lists the affected blocks, is only shown to administrators, and
each variant can be dismissed permanently for the whole site independently.
* @since SCF 6.9.6
* @return void

## `acf_dismiss_legacy_block_version_notice()`

Permanently dismisses a legacy block version notice for the entire site.

* @since SCF 6.9.6
* @return void

## `acf_get_block_type_default_attributes()`

Returns an array of default attribute settings for a block type.

* @date    19/11/18
* @since ACF 5.8.0
* @param array $block_type A block configuration array.
* @return array

## `acf_validate_block_type()`

Validates a block type ensuring all settings exist.

* @since   ACF 5.8.0
* @param   array $block The block settings.
* @return array

## `acf_prepare_block()`

Prepares a block for use in render_callback by merging in all settings and attributes.

* @since   ACF 5.8.0
* @param   array $block The block props.
* @return array|boolean

## `acf_add_back_compat_attributes()`

Add backwards compatible attribute values.

* @since ACF 6.0.0
* @param array $block The original block.
* @return array Modified block array with backwards compatibility attributes.

## `acf_get_block_back_compat_attribute_key_array()`

Get back compat new values and old values.

* @since ACF 6.0.0
* @return array back compat key array.

## `acf_render_block_callback()`

The render callback for all ACF blocks.

* @date    28/10/20
* @since ACF 5.9.2
* @param   array    $attributes The block attributes.
* @param string   $content    The block content.
* @param WP_Block $wp_block   The block instance (since WP 5.5).
* @return string The block HTML.

## `acf_rendered_block()`

Returns the rendered block HTML.

* @date    28/2/19
* @since ACF 5.7.13
* @param   array    $attributes     The block attributes.
* @param string   $content        The block content.
* @param boolean  $is_preview     Whether or not the block is being rendered for editing preview.
* @param integer  $post_id        The current post being edited or viewed.
* @param WP_Block $wp_block       The block instance (since WP 5.5).
* @param array    $context        The block context array.
* @param boolean  $is_ajax_render Whether or not this is an ACF AJAX render.
* @return string   The block HTML.

## `acf_rendered_block_v3()`

Returns the rendered block HTML for v3 blocks.

* @date    21/1/26
* @since ACF 6.8
* @param   array    $attributes The block attributes.
* @param string   $content    The block content.
* @param boolean  $is_preview Whether or not the block is being rendered for editing preview.
* @param integer  $post_id    The current post being edited or viewed.
* @param WP_Block $wp_block   The block instance (since WP 5.5).
* @param array    $context    The block context array.
* @return string   The block HTML.

## `acf_replace_inner_blocks_in_block_content()`

Replaces InnerBlocks strings in a block with the inner block content.

* @since ACF 6.8
* @param string $content The block content.
* @param string $html    The block html.
* @return string

## `acf_render_block()`

Renders the block HTML.

* @since   ACF 5.7.12
* @param   array    $attributes The block attributes.
* @param string   $content    The block content.
* @param boolean  $is_preview Whether or not the block is being rendered for editing preview.
* @param integer  $post_id    The current post being edited or viewed.
* @param WP_Block $wp_block   The block instance (since WP 5.5).
* @param array    $context    The block context array.
* @return void|string

## `_scf_set_block_field_references()`

Points the values of a block to the block's own fields.

* Block data comes from the post content, so its `_name` references may not match the block's fields.
* @since SCF 6.9.14.1
@internal
* @param array $meta  The block's values and references.
* @param array $block The block.
* @return array

## `_acf_get_block_reader()`

The internal ACF function to return the user whose read access is checked for an ACF Block's
relational field values while it renders.

* Editing previews and previews of posts can show data the current user has just entered, so they're
checked against the current user.
* Otherwise, blocks saved in a post or synced pattern were saved by someone who can edit it, so they're
checked against its author, wherever its content is shown, such as on the front end or in the REST API.
Posts the author picked show to every visitor, and posts they couldn't have picked are left out, even if
an editor published the post without noticing them. Posts that an editor picked for another user's post,
and that the author can't read, are left out too.
* Blocks rendered by a synced pattern are saved in the pattern, and other blocks rendered by `the_content`
are saved in the current post. Posts whose content is shown inside a synced pattern, such as by a Query
Loop in the pattern, are treated as part of the pattern.
* Blocks that aren't saved in a post or synced pattern are checked against the current user if they're
rendered in the admin, by AJAX or by a REST API endpoint, such as the block renderer, which can render
any data. On the front end, they're in places like template parts and widgets, which only users who can
edit the theme can change, so they aren't checked.
* @since ACF 6.8.11
* @param boolean $is_preview Whether the block is being rendered for an editing preview.
* @return WP_User|false The user, or false if the block's values aren't checked.

## `_acf_start_rest_block_render()`

The internal ACF function to record that a REST API endpoint has started handling a request, so blocks
it renders that aren't saved in a post are checked against the current user.

* @since ACF 6.8.11
* @param mixed $response The response, or an error.
* @return mixed The unchanged response.

## `_acf_end_rest_block_render()`

The internal ACF function to record that a REST API endpoint has finished handling a request.

* @since ACF 6.8.11
* @param mixed $response The response, or an error.
* @return mixed The unchanged response.

## `_acf_track_synced_pattern()`

The internal ACF function to record that blocks rendered by a synced pattern are saved in the pattern,
by wrapping the render callback of the `core/block` block type.

* A synced pattern renders its blocks by rendering its own block instance again, so the `render_block`
filter runs twice for it and can't be used to find where the pattern ends.
* @since ACF 6.8.11
* @param array  $args       The block type's arguments.
* @param string $block_type The block type's name.
* @return array The block type's arguments.

## `scf_path_has_stream_wrapper()`

Checks if a path uses a PHP stream wrapper, such as `phar://` or `php://`.

* @since 6.9.3
* @param string $path The path to check.
* @return boolean True if the path begins with a stream wrapper.

## `acf_block_render_template()`

Locate and include an ACF block's template.

* @since   ACF 6.0.4
* @param   array   $block      The block props.
* @param string  $content    The block content.
* @param boolean $is_preview Whether this is a preview render.
* @param int     $post_id    The post ID this block is saved to.
* @param object  $wp_block   The block instance object.
* @param array   $context    The block context array.

## `acf_get_block_fields()`

Returns an array of all fields for the given block.

* @date    24/10/18
* @since ACF 5.8.0
* @param   array $block The block props.
* @return array

## `acf_enqueue_block_assets()`

Enqueues and localizes block scripts and styles.

* @since   ACF 5.7.13
* @return  void

## `acf_enqueue_in_iframe_styles()`

Enqueues scripts and styles to load inside the block editor iframe.
This allows us to do things like style contenteditable, and other inline editing elements.

* @since ACF 6.7

## `acf_enqueue_block_type_assets()`

Enqueues scripts and styles for a specific block type.

* @since   ACF 5.7.13
* @param   array $block_type The block type settings.
* @return void

## `acf_ajax_fetch_block()`

Handles the ajax request for block data.

* @since   ACF 5.7.13
* @return  void

## `acf_get_empty_block_form_html()`

Render the empty block form for when a block has no fields assigned.

* @since   ACF 6.0.0
* @param   string $block_name The block name current being rendered.
* @return string The html that makes up a block form with no fields.

## `acf_parse_save_blocks()`

Parse content that may contain HTML block comments and saves ACF block meta.

* @since   ACF 5.7.13
* @param   string $text Content that may contain HTML block comments.
* @return string

## `acf_parse_save_blocks_callback()`

Callback used in preg_replace to modify ACF Block comment.

* @since   ACF 5.7.13
* @param   array $matches The preg matches.
* @return string

## `acf_pre_kses_normalize_block_data()`

Encodes bare ampersands in SCF block data before kses filters block attributes.

* Runs before core's wp_pre_kses_block_attributes(), as WordPress 7.2's kses saves "&section=" as "&sect;ion=".
* @since 6.9.13
* @param string $content Content to be run through kses.
* @return string

## `acf_pre_kses_normalize_block_data_callback()`

Callback used in preg_replace to encode bare ampersands in an SCF block comment's data.

* @since 6.9.13
* @param array $matches The preg matches.
* @return string

## `acf_get_block_id()`

Return or generate a block ID.

* @since ACF 6.0.0
* @param array   $attributes A block attributes array.
* @param array   $context    The block context array, defaults to an empty array.
* @param boolean $force      If we should generate a new block ID even if one exists.
* @return string A block ID.

## `acf_ensure_block_id_prefix()`

Ensure a block ID always has a block_ prefix for post meta internals.

* @since ACF 6.0.0
* @param string $block_id A possibly non-prefixed block ID.
* @return string A prefixed block ID.

## `_scf_clear_block_values()`

Removes the cached field values of a block.

* @since SCF 6.9.14.1
@internal
* @param string $block_id The block ID, with its prefix.
* @return void

## `acf_serialize_block_attributes()`

This directly copied from the WordPress core `serialize_block_attributes()` function.

* We need this in order to make sure that block attributes are stored in a way that is
consistent with how Gutenberg sends them over from JS, and so that things like wp_kses()
work as expected. Copied from core to get around a bug that was fixed in 5.8.1 or on the off chance
that folks are still using WP 5.3 or below.
* TODO: Remove this when we refactor `acf_parse_save_blocks_callback()` to use `serialize_block()`,
or when we're confident that folks aren't using WP versions prior to 5.8.
* @since ACF 5.12
* @param array $block_attributes Attributes object.
* @return string Serialized attributes.

## `acf_get_block_validation_state()`

Handle validating a block's fields and return the validity, and any errors.

* This function can use values loaded into Local Meta, which means they have to be
converted back to the data format before they can be validated.
* @since ACF 6.3
* @param array   $block          An array of the block's data attribute.
* @param boolean $using_defaults True if the block is currently being generated with default values. Default false.
* @param boolean $use_post_data  True if we should validate the POSTed data rather than local meta values. Default false.
* @param boolean $on_load        True if we're validating as part of a render. This is essentially the same as a first load. Default false.
* @return array An array containing a valid boolean, and an errors array.

## `acf_validate_block_from_post_data()`

Handle the specific validation for a block from POSTed values.

* @since ACF 6.3.1
* @param array $block The block object containing the POSTed values and other block data.
* @return array|boolean An array containing the validation errors, or false if there are no errors.

## `acf_validate_block_from_local_meta()`

Handle the specific validation for a block from local meta.

* This function uses the values loaded into Local Meta, which means they have to be
converted back to the data format because they can be validated.
* @since ACF 6.3.1
* @param string  $block_id       The block ID.
* @param array   $field_objects  The field objects in local meta to be validated.
* @param boolean $using_defaults True if this is the first load of the block, when special validation may apply.
* @return array|boolean An array containing the validation errors, or false if there are no errors.

## `acf_set_after_rest_media_enqueue_reset_flag()`

Set ACF data before a rest call if media scripts have not been enqueued yet for after REST reset.

* @date    07/06/22
* @since ACF 6.0
* @param   WP_REST_Response|WP_HTTP_Response|WP_Error|mixed $response The WordPress response object.
* @return mixed

## `acf_reset_media_enqueue_after_rest()`

Reset wp_enqueue_media action count after REST call so it can happen inside the main execution if required.

* @date    07/06/22
* @since ACF 6.0
* @param   WP_REST_Response|WP_HTTP_Response|WP_Error|mixed $response The WordPress response object.
* @return mixed

## `acf_block_uses_post_meta()`

Checks if the provided block is configured to save/load post meta.

* @since ACF 6.3
* @param array $block The block to check.
* @return boolean

## `acf_add_block_meta_values()`

Loads ACF field values from the post meta if the block is configured to do so.

* @since ACF 6.3
* @param array   $block   The block to get values for.
* @param integer $post_id The ID of the post to retrieve meta from.
* @return array

## `_acf_record_block_meta_edit_permission()`

Records whether the current user can edit a post before an update is written, while block meta
values are waiting to be saved.

* Saving can take away the permission to edit the post, for example when a role that can publish
but not edit published posts publishes its own draft. Core checked the permission before the
write, so acf_save_block_meta_values() accepts it too.
* @since SCF 6.9.11
@access private
* @param integer $post_id The ID of the post being updated.
* @return void

## `acf_save_block_meta_values()`

Stores ACF field values in post meta for any blocks configured to do so.

* @since ACF 6.3
* @since SCF 6.9.11 Only saves for users who could write the post, or from a trusted context.
* @param integer $post_id The ID of the post being saved.
* @param WP_Post $post    The post object.
* @param boolean $update  Whether this is an update of an existing post.
* @return void

## `acf_get_block_meta_values_to_save()`

Iterates over blocks in post content and retrieves values
that need to be saved to post meta.

* @since ACF 6.3
* @since ACF 6.8.11 Restricts each block's values to its own fields, keyed by field key.
* @param string         $content The content saved for the post.
* @param integer|string $post_id The post being saved.
* @return array An array containing the field values that need to be saved.

## `acf_filter_block_meta_values()`

Restricts a post meta block's values to the fields of the field groups located on the block.

* Block meta values come from post content, which anyone who can edit the post controls, rather
than from a rendered form, so they are matched by location only. Values arrive keyed by field
key or, as loaded by acf_add_block_meta_values(), by field name with `_{name}` key references.
Names are mapped to the block's own fields so they can't resolve to a field with the same name
elsewhere. Values for seamless clone sub fields are nested under the clone's key, as the clone
field saves them (as in $_POST['acf']).
* @since ACF 6.8.11
* @param string         $block_name The block type name.
* @param mixed          $values     The block's values.
* @param integer|string $post_id    The post being saved.
* @return array The allowed values, keyed by top-level field key.

## `_acf_set_block_meta_value()`

Adds a block field's value to the values to save, under the field's top-level key.

* Seamless clone sub field values are nested under the clone's key, as the clone field saves them.
* @since ACF 6.8.11
@access private
* @param array $keyed_values The values to save, keyed by top-level field key.
* @param array $field        The field array.
* @param mixed $value        The field's value.
* @return void

## `_acf_get_seamless_clone_path()`

Returns the sub field keys from a seamless clone down to one of its (possibly nested) sub fields.

* The acf_get_fields() function flattens seamless clones of seamless clones to their innermost fields; this finds the
intermediate clones between the outer clone and such a field.
* @since ACF 6.8.11
@access private
* @param array  $clone_field The clone field.
* @param string $key         The sub field's key.
* @return array The keys from the clone's direct sub field to the field, or an empty array if not found.

## `acf_inline_toolbar_editing_attrs()`

Helper function that returns the HTML attributes required for toolbar inline editing as a string or array.

* Required. A list of the fields, each of which will be displayed in the popup toolbar.
Each field can be passed as one of the following.
* A string (e.g. `'my_field_name'`)
An associative array with specific keys:
* @type string  $field_name  The name of the field to display in the toolbar.
* @type string  $field_icon  An html tag, can be an svg, to be used as the toolbar icon. If not passed, the icon of the first field will be used.
* @type string  $field_label A string to use as the label for the button in the toolbar.
* @type boolean $use_expanded_editor Default is false, which opens the field in the popover. Set to true to open in the expanded editor.
* @type string  $popover_min_width Enter the CSS width value to use for the popover. Default is "300px".
* @param array $fields List of fields.
* @param array $args   Additional options controlling toolbar display and behavior.
* @type string  $toolbar_icon  Optional. An html tag, can be an svg, to be used as the toolbar icon. If not passed, the icon of the first field will be used.
* @type string  $toolbar_title Optional. A string to be used as the toolbar title. If not passed, the name of the first field will be used.
* @type string  $uid           Optional. A unique identifier that isn't used by any other inline fields in this block. Pass if you have 2 elements that conflict.
* @type boolean $return_array  Optional. If true, returns an array of attributes suitable for wp_get_attachment_image(). Default false.
* @return string|array When $args['return_array'] is false (default): Returns a string of escaped HTML attributes ready for output.
When $args['return_array'] is true: Returns an associative array of attribute names and escaped values.
When using the array return value with wp_get_attachment_image(), no element will be rendered if
the image field is empty. If users need an inline editing target for selecting an image, render a fallback element
with the attributes returned by this function.

## `acf_inline_text_editing_attrs()`

Helper function that returns the HTML attributes required for inline text editing as a string, escaped and ready for output.

* @param string $field_name A string which is the name of the field to update when the user types into the HTML element.
* @param array  $args       Array {
Optional. An array of additional args which can control how the popover identifier is displayed.
* @type string $toolbar_icon  Optional. An html tag, can be an svg, to be used as the toolbar icon. If not passed, the icon of the first field will be used.
* @type string $toolbar_title Optional. A string to be used as the toolbar title. If not passed, the name of the first field will be used.
* @type string $placeholder   Optional. Optional. A string which will be used as the placeholder in the typable text area.
}
* @return string A string containing the attributes.

## `acf_process_block_toolbar_fields()`

This function prepares a fields array for being localized and used on the frontend as block toolbar fields.

* Required. A list of the fields, each of which will be displayed in the popup toolbar.
Each field can be passed as one of the following.
* A string (e.g. `'my_field_name'`)
An associative array with specific keys:
* @type string $field_name  The name of the field to display in the toolbar.
* @type string $field_icon  An html tag, can be an svg, to be used as the toolbar icon. If not passed, the icon of the first field will be used.
* @type string $field_label A string to use as the label for the button in the toolbar.
* @param array $fields List of fields.
* @return array The array of fields, prepared for JS localization.

## `acf_inline_editing_field_is_empty()`

Helper function for block render templates to check if an acf field has a value.
This is relevant when autoInlineEditing is enabled for a block, because empty fields
will have acf_auto_inline_editing_field_name_ + field_name as their value if they are empty.

* @param string $field_name Field name.
* @return boolean True if the field is empty, false if it has a value.

---
