# Filter

## `acf/acf_get_posts/args`

Filters the args used in `acf_get_posts()` that are passed to `get_posts()`.

* @since ACF 6.1.7
* @param array $args The args passed to `get_posts()`.

Defined in: `api/api-helpers.php`

## `acf/acf_get_posts/results`

Filters the results found in the `acf_get_posts()` function.

* @since ACF 6.1.7
* @param array $posts The results from the `get_posts()` call.

Defined in: `api/api-helpers.php`

## `acf/admin/prevent_escaped_html_notice`

Defined in: `admin/admin.php`

Defined in: `api/api-template.php`

## `acf/admin/toolbar`

Filters the admin navigation more items.

* @since   ACF 5.9.0
* @param   array $more_items The array of navigation tabs.

Defined in: `admin/views/global/navigation.php`

## `acf/ajax/check_screen/response`

Filters the check_screen response, allowing extensions to attach
extra data tied to the screen.

* @since ACF 6.8.1
* @param array $response     The response array.
* @param array $field_groups The field groups returned for this screen.
* @param array $args         The check_screen request args.

Defined in: `ajax/class-acf-ajax-check-screen.php`

## `acf/ajax/query_users/args`

Filters the query args.

* @since ACF 5.8.1
* @param array          $args    The query args.
* @param array          $request The query request.
* @param ACF_Ajax_Query $query   The query object.

Defined in: `ajax/class-acf-ajax-query-users.php`

## `acf/ajax/query_users/result`

Filters the result item.

* @date    21/5/19
* @since ACF 5.8.1
* @param   array $item The choice id and text.
* @param ACF_User $user The user object.
* @param ACF_Ajax_Query $query The query object.

Defined in: `ajax/class-acf-ajax-query-users.php`

## `acf/ajax/query_users/results`

Filters the query results.

* @date    21/5/19
* @since ACF 5.8.1
* @param   array $results The query results.
* @param array $args The query args.
* @param ACF_Ajax_Query $query The query object.

Defined in: `ajax/class-acf-ajax-query-users.php`

## `acf/ajax/query_users/search_columns`

Filters the column names to be searched.

* @since ACF 5.8.1
* @param array          $columns       An array of column names to be searched.
* @param string         $search        The search term.
* @param WP_User_Query  $WP_User_Query The WP_User_Query instance.
* @param ACF_Ajax_Query $query         The query object.

Defined in: `ajax/class-acf-ajax-query-users.php`

## `acf/ajax/shortcode_capability`

Defined in: `api/api-template.php`

## `acf/allow_unfiltered_html`

Filters whether the current user is allowed to save unfiltered HTML.

* @date    9/1/19
* @since ACF 5.7.10
* @param   bool $allow_unfiltered_html Can the current user save unfiltered HTML.

Defined in: `acf-user-functions.php`

## `acf/bidirectional/can_update_target`

Filters whether a bidirectional update may add or remove a reference on a target.

* @since ACF 6.8.11
* @param boolean        $can_update Whether the target may be updated.
* @param integer|string $target_id  The ACF encoded target post, user or term ID.
* @param integer|string $post_id    The ACF encoded origin post, user or term ID.
* @param array          $field      The field being updated on the origin.
* @param string         $action     Either 'add' or 'remove'.

Defined in: `acf-bidirectional-functions.php`

## `acf/bidirectional/supported_field_types_for_post`

Defined in: `acf-bidirectional-functions.php`

## `acf/bidirectional/supported_target_field_types`

Defined in: `acf-bidirectional-functions.php`

## `acf/bindings/allow_user_data`

Filters whether the [acf] shortcode and ACF block bindings may output full User field data.

* By default, User field values are reduced to user IDs, so personal data such as
email addresses isn't displayed to visitors. Returning true skips that reduction.
Only values that can be output as text are displayed, so a single User field
returning an array outputs its data as a comma separated list, but multiple users
returned as arrays or objects still output nothing.
* @since ACF 6.8.11
* @param boolean        $allow   Whether to output full User field data. Default false.
* @param array          $field   The field array.
* @param integer|string $post_id The ACF post ID the value is loaded from.
* @param string         $context Where the value is output. Either 'shortcode' or 'bindings'.

Defined in: `api/api-template.php`

## `acf/bindings/field_not_allowed_message`

Defined in: `Blocks/Bindings.php`

## `acf/bindings/field_not_supported_message`

Defined in: `Blocks/Bindings.php`

## `acf/blocks/allow_dangerous_preview_scripts`

Filters whether inline `<script>` tags in block preview HTML may run in the block editor, for all ACF blocks.
Block types that set `allow_dangerous_preview_scripts` run their preview scripts regardless.

* Only enable this if no block template prints unescaped field values inside `<script>` tags, as anyone who can
edit a block's fields could otherwise run JavaScript in the browser of other users who view the block in the
editor.
* @since SCF 6.9.10
* @param boolean $allowed Whether inline preview scripts may run. Default false.

Defined in: `blocks.php`

## `acf/blocks/auto_inline_editing/field_return_type_supports_auto_inline_editing`

Filters whether a field supports auto inline editing.

* Return true to allow a field to be tracked for inline editing, false to skip it.
* @since SCF 6.9.10
* @param bool  $supports_auto_inline_editing Whether the field supports auto inline editing.
* @param array $field                        The field array.

Defined in: `blocks-auto-inline-editing.php`

## `acf/blocks/binding_value`

Defined in: `Blocks/Bindings.php`

## `acf/blocks/default_block_version`

Defined in: `blocks.php`

Defined in: `blocks.php`

## `acf/blocks/default_expanded_editor_button_text`

Filters the default expanded editor button text for blocks.

* This filter provides a global default for the "Open Expanded Editor" button text.
The block.json `expandedEditorButtonText` setting takes precedence over this filter.
* @since 6.8.0
* @param string $button_text The default button text. Empty string uses "Open Expanded Editor" translation.
* @param array  $block       The block configuration array.
* @return string The filtered default button text.

Defined in: `blocks.php`

## `acf/blocks/default_placeholder_button_text`

Filters the default placeholder button text for blocks.

* This filter provides a global default for the "Edit Block" button shown in the
placeholder of blocks that don't render a preview.
The block.json `placeholderButtonText` setting takes precedence over this filter.
* @since SCF 6.9.10
* @param string $button_text The default button text. Empty string uses "Edit Block" translation.
* @param array  $block       The block configuration array.
* @return string The filtered default button text.

Defined in: `blocks.php`

## `acf/blocks/fields_needing_wide_popover`

Filters the field types that require a wider popover for inline editing.

* @since ACF 6.7.0
* @param array $field_types An array of field type names.
* @return array

Defined in: `blocks.php`

## `acf/blocks/fields_to_open_in_expanded_editor`

Filters the field types that should open in the expanded editor by default.

* @since ACF 6.7.0
* @param array $field_types An array of field type names.
* @return array

Defined in: `blocks.php`

## `acf/blocks/no_fields_assigned_message`

Defined in: `blocks.php`

## `acf/blocks/prevent_edit_forms_on_rest_endpoints`

Defined in: `blocks.php`

## `acf/blocks/render_capability`

Defined in: `blocks.php`

## `acf/blocks/show_legacy_block_version_notice`

Filters whether the legacy block version admin notice should be shown.

* @since SCF 6.9.6
* @param boolean $show Whether to show the notice. Default true.
* @return boolean

Defined in: `blocks.php`

## `acf/blocks/template_not_found_message`

Defined in: `blocks.php`

## `acf/blocks/top_toolbar_fields`

Defined in: `blocks.php`

Defined in: `blocks.php`

Defined in: `blocks.php`

## `acf/blocks/wrap_frontend_innerblocks`

Defined in: `blocks.php`

Defined in: `blocks.php`

## `acf/clone_field`

Filters the $field array when it is being cloned.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.
* @param array $clone_field The clone field array.

Defined in: `acf-field-functions.php`

## `acf/conditional_logic/choices`

Filters the choices available for a conditional logic rule.

* @since ACF 6.3.0
* @param array $choices The available choices.
* @param array $conditional_field The field object for the conditional field.
* @param mixed $value The value of the rule.

Defined in: `admin/views/acf-field-group/conditional-logic.php`

## `acf/connect_attachment_to_post`

Filters whether or not to connect the attachment.

* @since   ACF 5.8.0
* @param   bool $bool Returning false will prevent the connection. Default true.
* @param int $attachment_id The attachment ID.
* @param int $post_id The post ID.

Defined in: `api/api-helpers.php`

## `acf/current_user_can_edit_in_context`

Defined in: `api/api-helpers.php`

## `acf/current_user_can_edit_post`

Defined in: `api/api-helpers.php`

## `acf/decode_post_id`

Filters the decoded post_id information.

* @date    25/1/19
* @since ACF 5.7.11
* @param   array $props An array containing "type" and "id" information.
* @param (int|string) $post_id The post id.

Defined in: `acf-wp-functions.php`

## `acf/duplicate_field`

Filters the $field array after it has been duplicated.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

## `acf/field_group/additional_field_settings_tabs`

Defined in: `fields.php`

## `acf/field_group/additional_group_settings_tabs`

Defined in: `acf-field-group-functions.php`

## `acf/field_group/admin_l10n`

Defined in: `admin/post-types/admin-field-group.php`

## `acf/field_group/auto_add_first_field`

Filter for determining if a new field group should render with a text field automatically

* @since   ACF 6.2
* @param bool $bool If an empty field group should render with a new field auto appended.

Defined in: `admin/views/acf-field-group/fields.php`

## `acf/field_group/disable_field_settings_tabs`

Defined in: `class-acf-site-health.php`

Defined in: `admin/post-types/admin-field-group.php`

## `acf/field_group/enable_field_browser`

Defined in: `class-acf-site-health.php`

Defined in: `admin/views/acf-field-group/field.php`

## `acf/field_group/enable_field_type_select2`

Defined in: `admin/views/acf-field-group/field.php`

## `acf/field_group/list_table_classes`

Defined in: `admin/post-types/admin-field-groups.php`

## `acf/field_group/prefill_title`

Sets a default title to be prefilled (e.g. "Movies Fields") for a post type or taxonomy.

* @since ACF 6.1.5
* @param string $acf_prefilled_title A string to define the prefilled title for a post type or taxonomy.

Defined in: `admin/views/global/form-top.php`

## `acf/field_wrapper_attributes`

Filters the $wrapper array before rendering.

* @date    21/1/19
* @since ACF 5.7.10
* @param   array $wrapper The wrapper attributes array.
* @param array $field The field array.

Defined in: `acf-field-functions.php`

## `acf/fields/allow_append_choices`

Filters whether submitted values may be appended to a field's choices
via the checkbox `save_custom`, radio `save_other_choice`, and select
`save_options` settings. When false, the field definition is left
unchanged. The submitter's own field value still saves to their post.

* For example, to only allow users who can edit posts to add choices:
*     add_filter( 'acf/fields/allow_append_choices', function () {

return current_user_can( 'edit_posts' );
} );

* @since ACF 6.8.11
* @param boolean        $allow   Whether to append submitted values. Default true.
* @param array          $field   The field array holding all the field options.
* @param integer|string $post_id The post_id of which the value will be saved.

Defined in: `fields/class-acf-field-select.php`

This filter is documented in includes/fields/class-acf-field-select.php

Defined in: `fields/class-acf-field-radio.php`

## `acf/fields/flexible_content/layout_default_expanded`

Defined in: `fields/class-acf-field-flexible-content.php`

## `acf/fields/flexible_content/layout_title`

Defined in: `fields/FlexibleContent/Layout.php`

## `acf/fields/flexible_content/no_value_message`

Defined in: `fields/FlexibleContent/Render.php`

## `acf/fields/google_map/api`

Defined in: `fields/class-acf-field-google-map.php`

## `acf/fields/icon_picker/dashicons`

Defined in: `fields/class-acf-field-icon_picker.php`

## `acf/fields/icon_picker/tabs`

Allows filtering the tabs used by the icon picker.

* @since ACF 6.3
* @param array $tabs An associative array of tabs in key => label format.
* @return array

Defined in: `fields/class-acf-field-icon_picker.php`

## `acf/fields/max_appended_choices`

Filters the maximum number of choices that may be stored on a field
via the checkbox `save_custom`, radio `save_other_choice`, and select
`save_options` settings. Once reached, additional submitter-contributed
values are not appended to the field definition. The submitter's own
field value still saves to their post.

* @since ACF 6.8.5
* @param int            $max     Maximum number of choices. Default 1000.
* @param array          $field   The field array holding all the field options.
* @param integer|string $post_id The post_id of which the value will be saved.

Defined in: `fields/class-acf-field-select.php`

This filter is documented in includes/fields/class-acf-field-select.php

Defined in: `fields/class-acf-field-radio.php`

## `acf/fields/oembed/allow_discovery`

Filters whether URL discovery is permitted on the AJAX oEmbed preview path.

* Discovery is restricted by default to users with the edit_posts capability,
limiting unauthenticated and subscriber-tier callers to WordPress's
registered oEmbed provider allowlist. Saved values and admin save-time
rendering are unaffected.
* @since SCF 6.8.6
* @param bool  $allow_discovery Whether discovery is permitted.
* @param array $field           The oEmbed field array.

Defined in: `fields/class-acf-field-oembed.php`

## `acf/fields/page_link/query`

Defined in: `fields/class-acf-field-page_link.php`

## `acf/fields/page_link/result`

Defined in: `fields/class-acf-field-page_link.php`

## `acf/fields/post_object/query`

Defined in: `fields/class-acf-field-post_object.php`

## `acf/fields/post_object/result`

Defined in: `fields/class-acf-field-post_object.php`

## `acf/fields/relational/hide_unreadable_posts`

Filters whether a relational field's formatted value leaves out posts that can't be read.

* True by default for values formatted while rendering an ACF Block, such as by get_field() in a block
template, except for blocks on the front end that aren't saved in a post or synced pattern. Return
true to also leave them out elsewhere, such as from get_field() in theme templates, or false to show
them in blocks again. Values other than those of blocks are checked against the current user.
Visitors who aren't logged in can only read published posts and posts with a public status.
* @since ACF 6.8.11
* @param boolean        $hide    Whether to leave out posts that can't be read.
* @param integer|string $post_id The ACF post ID the value is formatted for.
* @param array          $field   The field array.

Defined in: `api/api-helpers.php`

## `acf/fields/relational/unreadable_post_statuses`

Filters the statuses of other users' posts that relational field searches hide from the current user.

* Posts with a status removed here are included in the search query, and each is then checked with
`acf_current_user_can_read_post()`, so posts the user can't read are still left out. Use this when
access to individual posts is granted, such as through the `acf/user_can_read_post` filter
or a `map_meta_cap` callback. Pages of results may then contain fewer posts, or none, and the next
page being loaded can show that the search matched posts the user can't read.
* @since ACF 6.8.11
* @param string[] $statuses  The statuses hidden from the current user.
* @param string   $post_type The post type.

Defined in: `api/api-helpers.php`

## `acf/fields/relationship/query`

Defined in: `fields/class-acf-field-relationship.php`

## `acf/fields/relationship/result`

Defined in: `fields/class-acf-field-relationship.php`

## `acf/fields/select/query`

Defined in: `fields/class-acf-field-select.php`

## `acf/fields/taxonomy/query`

Defined in: `fields/class-acf-field-taxonomy.php`

## `acf/fields/taxonomy/result`

Filters the term title.

* @date    1/11/2013
* @since ACF 5.0.0
* @param   string $title The term title.
* @param WP_Term $term The term object.
* @param array $field The field settings.
* @param (int|string) $post_id The post_id being edited.

Defined in: `fields/class-acf-field-taxonomy.php`

## `acf/fields/taxonomy/wp_list_categories`

Defined in: `fields/class-acf-field-taxonomy.php`

## `acf/fields/user/query`

Filters the query args.

* @date    21/5/19
* @since ACF 5.8.1
* @param   array $args The query args.
* @param array $field The ACF field related to this query.
* @param (int|string) $post_id The post_id being edited.

Defined in: `fields/class-acf-field-user.php`

## `acf/fields/user/result`

Filters the result text.

* @date    21/5/19
* @since ACF 5.8.1
* @param   string  $item['text'] The user text.
* @param WP_User $user The user object.
* @param array $field The ACF field related to this query.
* @param (int|string) $post_id The post_id being edited.

Defined in: `fields/class-acf-field-user.php`

Filters the result text.

* @date    21/5/19
* @since ACF 5.8.1
* @param   string $item['text'] The result text.
* @param WP_User $user The user object.
* @param array $field The ACF field related to this query.
* @param (int|string) $post_id The post_id being edited.

Defined in: `fields/class-acf-field-user.php`

## `acf/fields/user/search_columns`

Filters the column names to be searched.

* @date    21/5/19
* @since ACF 5.8.1
* @param   array $columns An array of column names to be searched.
* @param string $search The search term.
* @param WP_User_Query $WP_User_Query The WP_User_Query instance.
* @param array $field The ACF field related to this query.

Defined in: `fields/class-acf-field-user.php`

## `acf/fields/wysiwyg/toolbars`

Defined in: `fields/class-acf-field-wysiwyg.php`

## `acf/filesize`

Allows shortcutting our ACF's `filesize` call to prevent us making filesystem calls.
Mostly useful for third party plugins which may offload media to other services, and filesize calls will induce a remote download.

* @since ACF 6.2.2
* @param int|null $shortcut_filesize The default filesize.
* @param WP_Post $attachment The attachment post object we're looking for the filesize for.

Defined in: `api/api-helpers.php`

## `acf/form-post/skip_save`

Filters whether ACF_Form_Post::save_post() should bail without
verifying the nonce or running acf_save_post(). Allows extensions
to short-circuit the save when another handler is responsible for
persisting field values for the current request.

* @since ACF 6.8.1
* @param boolean $skip    Whether to skip the save.
* @param integer $post_id The post ID being saved.
* @param WP_Post $post    The post being saved.

Defined in: `forms/form-post.php`

## `acf/form/allowed_field_keys`

Filters the list of $_POST['acf'] keys a front-end form submission is allowed to save.

* Add keys here for fields injected while the form renders. The result is
signed into the form's grant, so keys added here are accepted on save.
This filter does not run again during submission.
* @since SCF 6.8.5
* @param array $keys The allowed top-level $_POST['acf'] keys.
* @param array $form The validated form configuration.

Defined in: `forms/form-front.php`

## `acf/form/meta_ttl`

Filters how long a `_acf_form_meta[]` payload remains valid after the page that
emitted it was rendered.

* @since SCF 6.8.8
* @param int $ttl Allowed age of a meta payload, in seconds.

Defined in: `forms/form-front.php`

## `acf/format_value`

Filters the $value for use in a template function.

* @since   ACF 5.0.0
* @param mixed   $value       The value to preview.
* @param string  $post_id     The post ID for this value.
* @param array   $field       The field array.
* @param boolean $escape_html Ask the field for a HTML safe version of it's output.

Defined in: `acf-value-functions.php`

## `acf/get_cache_key`

Filters the cache key.

* @date    25/1/19
* @since ACF 5.7.11
* @param   string $key The cache key.
* @param string $original_key The original cache key.

Defined in: `acf-helper-functions.php`

## `acf/get_field_count`

Filters the counted number of fields.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   int $count The number of fields.
* @param array $parent The field group or field array.

Defined in: `acf-field-functions.php`

## `acf/get_field_group_style`

Filters the generated CSS styles.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   string $style The CSS styles.
* @param array $field_group The field group array.

Defined in: `acf-field-group-functions.php`

## `acf/get_field_group_title`

Defined in: `acf-field-group-functions.php`

## `acf/get_field_label`

Filters the field's label HTML.

* @date    21/1/19
* @since ACF 5.7.10
* @param   string $label The label HTML.
* @param array $field The field array.
* @param string $context The output context (admin).

Defined in: `acf-field-functions.php`

## `acf/get_field_types`

Defined in: `fields.php`

## `acf/get_image_mime_types`

Filters the image MIME types allowed for image and gallery fields.

* @since SCF 6.9.6
* @param array $image_mimes The allowed image MIME types keyed by extension.

Defined in: `api/api-helpers.php`

## `acf/get_image_sizes`

Defined in: `api/api-helpers.php`

## `acf/get_locale`

Filters the determined local.

* @date    8/1/19
* @since ACF 5.7.10
* @param   string $locale The local.

Defined in: `l10n.php`

## `acf/get_object_type`

Filters the object type.

* @date    6/4/20
* @since ACF 5.9.0
* @param   object $object The object props.
* @param string $object_type The object type (post, term, user, etc).
* @param string $object_subtype Optional object subtype (post type, taxonomy).

Defined in: `acf-wp-functions.php`

## `acf/get_options_page`

Defined in: `class-acf-options-page.php`

## `acf/get_options_pages`

Defined in: `class-acf-options-page.php`

## `acf/get_post_id_info`

Defined in: `api/api-helpers.php`

## `acf/get_post_stati`

Defined in: `api/api-helpers.php`

## `acf/get_post_types`

Defined in: `api/api-helpers.php`

## `acf/get_sub_field`

Filters the $sub_field found.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   (array|false) $sub_field The found sub field array.
* @param string $id The selector used to search.
* @param array $field The parent field array.

Defined in: `acf-field-functions.php`

## `acf/get_taxonomies`

Defined in: `api/api-term.php`

## `acf/input/admin_l10n`

Filters an empty array for compat l10n data.

* @since   ACF 5.0.0
* @param   array $data An array of data to append to.

Defined in: `assets.php`

## `acf/input/meta_box_priority`

Filters the metabox priority.

* @date    23/06/12
* @since ACF 3.1.8.1.8
* @param   string $priority The metabox priority (high, core, default, low).
* @param array $field_group The field group array.

Defined in: `forms/form-post.php`

Filters the metabox priority.

* @since 6.5
* @param string $priority    The metabox priority (high, core, default, low).
* @param array  $field_group The field group array.

Defined in: `forms/WC_Order.php`

Defined in: `admin/class-acf-admin-options-page.php`

## `acf/internal_post_type/admin_body_classes`

Defined in: `admin/admin-internal-post-type.php`

## `acf/internal_post_type_list/admin_body_classes`

Defined in: `admin/admin-internal-post-type-list.php`

## `acf/is_field_key`

Filters whether the $id is a field key.

* @date    23/1/19
* @since ACF 5.7.10
* @param   bool $bool The result.
* @param string $id The identifier.

Defined in: `acf-field-functions.php`

## `acf/is_image_field`

Filters whether the supplied field should be treated as an image field.

* @since SCF 6.9.6
* @param bool  $is_image_field Whether the field only accepts image uploads.
* @param array $field          The field array.

Defined in: `api/api-helpers.php`

Defined in: `api/api-helpers.php`

## `acf/is_trusted_save_context`

Filters whether ACF is saving from a trusted context. Values saved from a trusted context
aren't permission checked, for example when bidirectional fields update the other side.

* @since ACF 6.8.11
* @param boolean $trusted True for WP-CLI and cron.

Defined in: `acf-form-functions.php`

## `acf/json/eof_newline`

Defined in: `local-json.php`

## `acf/json/load_paths`

Filters the path(s) used to load JSON from.

* @since ACF 6.2
* @param array $paths An array of potential paths to load JSON from.
* @return array

Defined in: `local-json.php`

## `acf/json/save_file_name`

Filters the filename used when saving JSON.

* @since ACF 6.2
* @param string $filename  The default filename.
* @param array  $post      The main post array for the item being saved.
* @param string $load_path The path that the item was loaded from.

Defined in: `local-json.php`

## `acf/json/save_paths`

Filters the paths used to save JSON.

* @since ACF 6.2
* @param array $paths An array of the potential paths to save JSON to.
* @param array $post  The ACF field group, post type, or taxonomy array.
* @return array

Defined in: `local-json.php`

## `acf/load_attachment`

Filters the attachment $response after it has been loaded.

* @since   ACF 5.9.0
* @param   array $response Array of loaded attachment data.
* @param WP_Post $attachment Attachment object.
* @param array|false $meta Array of attachment meta data, or false if there is none.

Defined in: `api/api-helpers.php`

## `acf/load_field`

Filters the $field array after it has been loaded.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

## `acf/load_fields`

Filters the $fields array.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $fields The array of fields.
* @param array $parent The field group or field settings.

Defined in: `acf-field-functions.php`

## `acf/load_meta`

Filters the $meta array after it has been loaded.

* @date    25/1/19
* @since ACF 5.7.11
* @param array  $meta    The array of loaded meta.
* @param string $post_id The $post_id for this meta.

Defined in: `acf-meta-functions.php`

## `acf/load_reference`

Filters the reference value.

* @date    25/1/19
* @since ACF 5.7.11
* @param   string $reference The reference value.
* @param string $field_name The field name.
* @param (int|string) $post_id The post ID where meta is stored.

Defined in: `acf-value-functions.php`

## `acf/load_value`

Filters the $value after it has been loaded.

* @date    28/09/13
* @since ACF 5.0.0
* @param   mixed $value The value to preview.
* @param string $post_id The post ID for this value.
* @param array $field The field array.

Defined in: `acf-value-functions.php`

## `acf/localized_field_categories`

Defined in: `fields.php`

## `acf/location/match_rule`

Defined in: `locations.php`

## `acf/location/rule_match`

Defined in: `locations.php`

## `acf/location/rule_operators`

Defined in: `locations.php`

## `acf/location/rule_types`

Filters the location rule types.

* @date    8/4/20
* @since ACF 5.9.0
* @param   array $types The location rule types.

Defined in: `locations.php`

## `acf/location/rule_values`

Defined in: `locations.php`

## `acf/location/screen`

Filters the result.

* @date    30/5/17
* @since ACF 5.6.0
* @param   array $screen The screen args.
* @param array $deprecated The field group array.

Defined in: `locations.php`

## `acf/location/validate_rule`

Defined in: `locations.php`

## `acf/options_page/allowed_field_keys`

Filters the list of $_POST['acf'] keys an options page save is allowed to save.

* Use this to permit additional field keys when a developer dynamically injects fields
into an options page via JavaScript that aren't part of any field group assigned to
the page.
* @since ACF 6.8.7
* @param array $keys The allowed top-level $_POST['acf'] keys.
* @param array $page The current options page configuration.

Defined in: `admin/class-acf-admin-options-page.php`

This filter is documented in get_options_page_allowed_field_keys().

Defined in: `admin/class-acf-admin-options-page.php`

## `acf/options_page_modal/prefill_title`

Defined in: `admin/views/acf-ui-options-page/create-options-page-modal.php`

## `acf/post_type/additional_settings_tabs`

Defined in: `acf-internal-post-type-functions.php`

## `acf/post_type/admin_l10n`

Defined in: `admin/post-types/admin-post-type.php`

## `acf/post_type/available_supports`

Defined in: `admin/views/acf-post-type/advanced-settings.php`

## `acf/post_type/prevent_access_to_wp_functions_in_meta_box_cb`

Defined in: `post-types/class-acf-post-type.php`

## `acf/post_type/registration_args`

Defined in: `post-types/class-acf-post-type.php`

## `acf/pre_delete_metadata`

Defined in: `acf-meta-functions.php`

Defined in: `acf-meta-functions.php`

## `acf/pre_format_value`

Defined in: `acf-value-functions.php`

## `acf/pre_load_attachment`

Defined in: `api/api-helpers.php`

## `acf/pre_load_meta`

Defined in: `acf-meta-functions.php`

## `acf/pre_load_metadata`

Defined in: `acf-meta-functions.php`

Defined in: `acf-meta-functions.php`

Defined in: `acf-value-functions.php`

## `acf/pre_load_post_id`

Defined in: `api/api-helpers.php`

## `acf/pre_load_reference`

Defined in: `acf-value-functions.php`

## `acf/pre_load_value`

Defined in: `acf-value-functions.php`

## `acf/pre_render_field`

Defined in: `acf-field-functions.php`

## `acf/pre_render_fields`

Filters the $fields array before they are rendered.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $fields An array of fields.
* @param (int|string) $post_id The post ID to load values from.

Defined in: `acf-field-functions.php`

## `acf/pre_save_block`

Filters the block attributes before saving.

* @since ACF 5.7.14
* @param array $attrs The block attributes.

Defined in: `blocks.php`

## `acf/pre_save_json_file`

Filters the ACF post before saving it to the file.

* @since ACF 6.1
* @param array $post The main ACF post array

Defined in: `local-json.php`

## `acf/pre_save_post`

Defined in: `forms/form-front.php`

## `acf/pre_submit_form`

Defined in: `forms/form-front.php`

## `acf/pre_update_metadata`

Defined in: `acf-meta-functions.php`

Defined in: `acf-meta-functions.php`

## `acf/pre_update_value`

Defined in: `acf-value-functions.php`

## `acf/prepare_field_for_export`

Filters the $field array before being returned to the export tool.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

This filter is documented in includes/acf-field-group-functions.php

Defined in: `post-types/class-scf-field-manager.php`

## `acf/prepare_field_for_import`

Filters the $field array before being returned to the import tool.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

## `acf/prepare_field`

Filters the $field array.

* Allows developers to modify field settings or return false to remove field.
* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

Defined in: `Datastore/Localization.php`

Defined in: `Datastore/Localization.php`

Defined in: `Datastore/Localization.php`

Defined in: `Datastore/Localization.php`

Defined in: `Datastore/Localization.php`

Defined in: `Datastore/Localization.php`

## `acf/prepare_fields_for_import`

Filters the $fields array before being returned to the import tool.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $fields The array of fields.

Defined in: `acf-field-functions.php`

## `acf/prevent_access_to_unknown_fields`

Defined in: `api/api-template.php`

Defined in: `acf-value-functions.php`

## `acf/preview_value`

Filters the $value before used in HTML.

* @date    24/10/16
* @since ACF 5.5.0
* @param   mixed $value The value to preview.
* @param string $post_id The post ID for this value.
* @param array $field The field array.

Defined in: `acf-value-functions.php`

## `acf/register_block_type_args`

Filters the arguments for registering a block type.

* @since   ACF 5.8.9
* @param   array $block The array of arguments for registering a block type.

Defined in: `blocks.php`

## `acf/rest/expose_reference_target`

Filters whether an expanded reference target should be exposed to the
current caller when `?acf_format=standard` is in play. Return true to
re-expose a target the default cap check would reduce.

* @since SCF 6.9.6
* @param boolean $exposable Whether the target's full expansion should be exposed.
* @param integer $target_id The referenced resource ID.
* @param array   $field     The ACF field array.

Defined in: `rest-api/acf-rest-api-functions.php`

## `acf/rest/format_value_for_rest`

Filter the formatted value for a given field.

* @param mixed      $value_formatted The formatted value.
* @param string|int $post_id The post ID of the current object.
* @param array      $field The field array.
* @param mixed      $value The raw/unformatted value.
* @param string     $format The format applied to the field value.

Defined in: `rest-api/acf-rest-api-functions.php`

## `acf/rest/get_field_links`

Filter the REST API links for a given field.

* @param array      $links
* @param string|int $post_id
* @param array      $field
* @param mixed      $value

Defined in: `rest-api/acf-rest-api-functions.php`

## `acf/rest/get_field_schema`

Filter the REST API schema for a given field.

* @param array $schema The field schema array.
* @param array $field The field array.

Defined in: `rest-api/acf-rest-api-functions.php`

## `acf/rest/get_fields`

Filter the fields available to the REST API.

* @param array  $fields The ACF fields for this field group.
* @param array  $resource Contextual information about the current resource request.
* @param string $http_method The HTTP method of the current request (GET, POST, PUT, PATCH, DELETE, OPTION, HEAD).

Defined in: `rest-api/class-acf-rest-api.php`

## `acf/revisions/skip_legacy_metabox_handling`

Defined in: `revisions.php`

Defined in: `revisions.php`

## `acf/settings/allowed_db_settings`

Filters the settings that can be saved in the database from the settings page.

* Each entry is keyed by the setting name and needs a callable 'sanitize_callback', which runs on save.
'autoload' is optional and defaults to true.
* @since SCF 6.9.10
* @param array $db_settings The settings allowed in the database.

Defined in: `api/api-helpers.php`

## `acf/shortcode/allow_in_block_themes_outside_content`

Defined in: `api/api-template.php`

## `acf/shortcode/allow_unsafe_html`

Defined in: `api/api-template.php`

## `acf/shortcode/disabled_message`

Defined in: `api/api-template.php`

## `acf/shortcode/display_admin_errors`

Defined in: `api/api-template.php`

## `acf/shortcode/field_not_allowed_message`

Defined in: `api/api-template.php`

## `acf/shortcode/field_not_supported_message`

Defined in: `api/api-template.php`

## `acf/shortcode/post_not_public_message`

Defined in: `api/api-template.php`

## `acf/shortcode/prevent_access_to_fields_on_non_public_posts`

Defined in: `api/api-template.php`

## `acf/shortcode/prevent_access`

Defined in: `api/api-template.php`

## `acf/shortcode/preview_capability_message`

Defined in: `api/api-template.php`

## `acf/shortcode/preview_capability`

Defined in: `api/api-template.php`

## `acf/slugify`

Filters the slug created by acf_slugify().

* @since ACF 5.11.4
* @param string $slug The newly created slug.
* @param string $raw  The original string.
* @param string $glue The separator used to join the string into a slug.

Defined in: `acf-helper-functions.php`

## `acf/taxonomy/additional_settings_tabs`

Defined in: `acf-internal-post-type-functions.php`

## `acf/taxonomy/admin_l10n`

Defined in: `admin/post-types/admin-taxonomy.php`

## `acf/taxonomy/prevent_access_to_wp_functions_in_meta_box_cb`

Defined in: `post-types/class-acf-taxonomy.php`

## `acf/taxonomy/registration_args`

Defined in: `post-types/class-acf-taxonomy.php`

## `acf/the_field/allow_unsafe_html`

Defined in: `api/api-template.php`

Defined in: `api/api-template.php`

## `acf/translate_field`

Filters the $field array to translate strings.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

## `acf/ui_options_page/additional_settings_tabs`

Defined in: `acf-internal-post-type-functions.php`

## `acf/ui_options_page/admin_l10n`

Defined in: `admin/post-types/class-acf-admin-ui-options-page.php`

## `acf/ui_options_page/registration_args`

Defined in: `post-types/class-acf-ui-options-page.php`

## `acf/update_field`

Filters the $field array before it is updated.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

## `acf/update_value`

Filters the $value before it is updated.

* @date    28/09/13
* @since ACF 5.0.0
* @param   mixed $value The value to update.
* @param string $post_id The post ID for this value.
* @param array $field The field array.
* @param mixed $original The original value before modification.

Defined in: `acf-value-functions.php`

## `acf/upload/generate_previews`

Filters whether a file uploaded through a basic uploader gets preview images.

* Applies to File, Image and Gallery fields using the basic uploader, such as in
front-end forms. When false, WordPress won't render PDF previews or save cover
art embedded in audio and video files while generating the attachment metadata.
* @since ACF 6.8.11
* @param boolean $generate_previews Whether to generate preview images. Default true only for users who can upload files.
* @param string  $file              Path to the uploaded file.
* @param integer $id                Attachment ID.

Defined in: `api/api-helpers.php`

## `acf/upload_prefilter`

Defined in: `media.php`

## `acf/user_can_read_post`

Filters whether a user can read a post referenced by a relational field.

* The user is usually the current user. While an ACF Block saved in a post or synced pattern renders,
other than in a preview, it's the author of that post, so check `$user` rather than the current user.
* Relational field searches leave out other users' posts the user can't read before this filter runs,
so returning true doesn't add them to search results. Use the
`acf/fields/relational/unreadable_post_statuses` filter to include them.
* @since ACF 6.8.11
* @param boolean      $can_read Whether the user can read the post.
* @param WP_Post|null $post     The post object, or null if the post doesn't exist.
* @param array        $field    The field referencing the post, if any.
* @param WP_User      $user     The user.

Defined in: `api/api-helpers.php`

## `acf/validate_attachment`

Defined in: `api/api-helpers.php`

## `acf/validate_field`

Filters the $field array to validate settings.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

## `acf/validate_form`

Defined in: `forms/form-front.php`

## `acf/validate_is_image_attachment/error_message`

Filters the error message used when an attachment is not a valid image.

* @since SCF 6.9.6
* @param string $error_message The default error message.
* @param array  $field         The field array.
* @param string $context       The current context (uploading, preparing, basic_upload).
* @param array  $file          An array of data for a single file.
* @param array  $attachment    An array of attachment data which differs based on the context.

Defined in: `api/api-helpers.php`

## `acf/validate_is_image_attachment/vector_mime_types`

Filters the list of image MIME types that cannot be validated by
wp_get_image_mime(), which reads a binary magic number and only
recognizes raster formats. Vector / XML image types (e.g. SVG)
always fail that check by design and must be excluded from it.

* @since SCF 6.9.6
* @param array $vector_mime_types MIME types to skip the binary magic-number check for.

Defined in: `api/api-helpers.php`

## `acf/validate_is_image_attachment`

Defined in: `api/api-helpers.php`

## `acf/validate_options_page`

Filters the $page array after it has been validated.

* @since   ACF 5.5.8
* @param array $page The Options Page settings array.

Defined in: `class-acf-options-page.php`

## `acf/validate_post_id`

Defined in: `api/api-helpers.php`

## `acf/validate_setting`

Defined in: `api/api-helpers.php`

## `acf/validate_value`

Defined in: `validation.php`

## `acf_the_content`

Defined in: `fields/class-acf-field-wysiwyg.php`

## `acf_the_editor_content`

Defined in: `fields/class-acf-field-wysiwyg.php`

## `attachment_fields_to_save`

This filter is documented in wp-admin/includes/media.php

Defined in: `fields/class-acf-field-gallery.php`

## `default_page_template_title`

Defined in: `locations/class-acf-location-post-template.php`

Defined in: `locations/class-acf-location-page-template.php`

## `determine_locale`

Filters the locale for the current request.

* @since ACF 5.0.0
* @param string $locale The locale.

Defined in: `l10n.php`

## `enter_title_here`

Defined in: `admin/views/global/form-top.php`

## `mce_buttons_2`

Defined in: `fields/class-acf-field-wysiwyg.php`

## `mce_buttons_3`

Defined in: `fields/class-acf-field-wysiwyg.php`

## `mce_buttons_4`

Defined in: `fields/class-acf-field-wysiwyg.php`

## `mce_buttons`

Defined in: `fields/class-acf-field-wysiwyg.php`

## `plugin_locale`

Filters a plugin's locale.

* @date    8/1/19
* @since ACF 5.7.10
* @param   string $locale The plugin's current locale.
* @param string $domain Text domain. Unique identifier for retrieving translated strings.

Defined in: `l10n.php`

## `pre_determine_locale`

Filters the locale for the current request prior to the default determination process.

* Using this filter allows to override the default logic, effectively short-circuiting the function.
* @since ACF 5.0.0
* @param string|null $determined_locale The locale to return and short-circuit, or null as default.

Defined in: `l10n.php`

## `scf_field_parent_exists`

Filters the result of the parent existence check.

* @since 6.8.0
* @param bool|null  $exists    The existence result. Null to use default logic.
* @param int|string $parent_id The parent ID or key being checked.

Defined in: `abilities/class-scf-field-abilities.php`

## `teeny_mce_buttons`

Defined in: `fields/class-acf-field-wysiwyg.php`

## `wp_delete_file`

Defined in: `local-json.php`

## `wp_nav_menu_container_allowed_tags`

Defined in: `fields/class-acf-field-nav-menu.php`
