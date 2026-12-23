# Action

## `acf/add_meta_boxes`

Fires after metaboxes have been added.

* @date    13/12/18
* @since ACF 5.8.0.8.0
* @param   string $post_type The post type.
* @param WP_Post $post The post being edited.
* @param array $field_groups The field groups added.

Defined in: `forms/form-post.php`

Fires after metaboxes have been added.

* @date    13/12/18
* @since ACF 5.8.0
* @param string   $post_type    The post type.
* @param \WP_Post $post         The post being edited.
* @param array    $field_groups The field groups added.

Defined in: `forms/WC_Order.php`

## `acf/admin_enqueue_scripts`

Fires during "admin_enqueue_scripts" when ACF scripts are enqueued.

* @since   ACF 5.6.9

Defined in: `assets.php`

## `acf/admin_footer`

Fires during "admin_footer" when ACF scripts are enqueued.

* @since   ACF 5.6.9

Defined in: `assets.php`

## `acf/admin_head`

Fires during "admin_head" when ACF scripts are enqueued.

* @since   ACF 5.6.9

Defined in: `assets.php`

## `acf/admin_print_footer_scripts`

Defined in: `assets.php`

## `acf/admin_print_scripts`

Defined in: `assets.php`

## `acf/admin_print_uploader_scripts`

Fires when printing uploader scripts.

* @since   ACF 5.6.9

Defined in: `assets.php`

## `acf/ajax/query_users/init`

Fires when a request is made.

* @date    21/5/19
* @since ACF 5.8.1
* @param   array $request The query request.
* @param ACF_Ajax_Query $query The query object.

Defined in: `ajax/class-acf-ajax-query-users.php`

## `acf/blocks/post_block_template_render`

Defined in: `blocks.php`

## `acf/blocks/pre_block_template_render`

Defined in: `blocks.php`

## `acf/delete_field`

Fires immediately after a field has been deleted.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

## `acf/delete_value`

Fires before a value is deleted.

* @date    28/09/13
* @since ACF 5.0.0
* @param   string $post_id The post ID for this value.
* @param mixed $name The meta name.
* @param array $field The field array.

Defined in: `acf-value-functions.php`

## `acf/enqueue_scripts`

Defined in: `assets.php`

## `acf/enqueue_uploader`

Fires when enqueuing the uploader.

* @since   ACF 5.6.9

Defined in: `assets.php`

## `acf/field_group/admin_enqueue_scripts`

Defined in: `admin/post-types/admin-field-group.php`

## `acf/field_group/admin_footer`

Defined in: `admin/post-types/admin-field-group.php`

## `acf/field_group/admin_head`

Defined in: `admin/post-types/admin-field-group.php`

## `acf/field_group/form_data`

Defined in: `admin/post-types/admin-field-group.php`

## `acf/field_group/render_additional_group_settings`

Defined in: `admin/views/acf-field-group/options.php`

## `acf/field_group/render_additional_location_settings`

Defined in: `admin/views/acf-field-group/options.php`

## `acf/field_group/render_additional_presentation_settings`

Defined in: `admin/views/acf-field-group/options.php`

## `acf/form_data`

Fires within the #acf-form-data element to add extra HTML.

* @date    15/10/13
* @since ACF 5.0.0
* @param   array $data The form data.

Defined in: `acf-form-functions.php`

## `acf/get_invalid_field_value`

Defined in: `acf-value-functions.php`

## `acf/import_field`

This action is documented in includes/acf-field-group-functions.php

Defined in: `post-types/class-scf-field-manager.php`

## `acf/in_admin_header`

Defined in: `admin/admin.php`

## `acf/include_admin_tools`

Defined in: `admin/admin-tools.php`

## `acf/input/admin_enqueue_scripts`

Fires during "admin_enqueue_scripts" when ACF scripts are enqueued.

* @since   ACF 5.6.9

Defined in: `assets.php`

## `acf/input/admin_footer`

Fires during "admin_footer" when ACF scripts are enqueued.

* @since ACF 5.6.9

Defined in: `assets.php`

## `acf/input/admin_head`

Fires during "admin_head" when ACF scripts are enqueued.

* @since   ACF 5.6.9

Defined in: `assets.php`

## `acf/input/admin_print_footer_scripts`

Defined in: `assets.php`

## `acf/input/admin_print_scripts`

Defined in: `assets.php`

## `acf/input/form_data`

Defined in: `acf-form-functions.php`

## `acf/internal_post_type/current_screen`

Defined in: `admin/admin-internal-post-type.php`

## `acf/internal_post_type_list/current_screen`

Defined in: `admin/admin-internal-post-type-list.php`

## `acf/options_page/save`

Fires after publishing a save on an options page.

* @since ACF 6.1.7
* @param string|int  $post_id   The current id.
* @param string      $menu_slug The current options page menu slug.

Defined in: `admin/class-acf-admin-options-page.php`

## `acf/options_page/submitbox_before_major_actions`

Fires before the major-publishing-actions div.

* @date    24/9/18
* @since ACF 5.7.7
* @param array $page The current options page.

Defined in: `admin/class-acf-admin-options-page.php`

## `acf/options_page/submitbox_major_actions`

Fires before the major-publishing-actions div.

* @date    24/9/18
* @since ACF 5.7.7
* @param array $page The current options page.

Defined in: `admin/class-acf-admin-options-page.php`

## `acf/post_type/admin_enqueue_scripts`

Defined in: `admin/post-types/admin-post-type.php`

## `acf/post_type/admin_footer`

Defined in: `admin/post-types/admin-post-type.php`

## `acf/post_type/admin_head`

Defined in: `admin/post-types/admin-post-type.php`

## `acf/post_type/basic_settings`

Defined in: `admin/views/acf-ui-options-page/basic-settings.php`

Defined in: `admin/views/acf-post-type/basic-settings.php`

## `acf/post_type/form_data`

Defined in: `admin/post-types/admin-post-type.php`

## `acf/register_scripts`

Fires after core scripts and styles have been registered.

* @since   ACF 5.6.9
* @param   string $version The ACF version.
* @param string $suffix The potential ".min" filename suffix.

Defined in: `assets.php`

## `acf/registered_location_type`

Fires after a location type is registered.

* @date    8/4/20
* @since ACF 5.9.0
* @param   string $name The location type name.
* @param ACF_Location $location_type The location type instance.

Defined in: `locations.php`

## `acf/removed_unsafe_html`

Defined in: `api/api-template.php`

Defined in: `api/api-template.php`

Defined in: `api/api-template.php`

## `acf/render_field_group_settings`

Defined in: `admin/views/acf-field-group/options.php`

## `acf/render_field_settings`

Defined in: `admin/views/acf-field-group/field.php`

## `acf/render_field`

Fires when rendering a field.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

## `acf/render_fields`

Fires after fields have been rendered.

* @date    12/02/2014
* @since ACF 5.0.0
* @param    array $fields An array of fields.
* @param (int|string) $post_id The post ID to load values from.

Defined in: `acf-field-functions.php`

## `acf/save_post`

Defined in: `acf-form-functions.php`

## `acf/submit_form`

Defined in: `forms/form-front.php`

## `acf/taxonomy/admin_enqueue_scripts`

Defined in: `admin/post-types/admin-taxonomy.php`

## `acf/taxonomy/admin_footer`

Defined in: `admin/post-types/admin-taxonomy.php`

## `acf/taxonomy/admin_head`

Defined in: `admin/post-types/admin-taxonomy.php`

## `acf/taxonomy/basic_settings`

Defined in: `admin/views/acf-taxonomy/basic-settings.php`

## `acf/taxonomy/form_data`

Defined in: `admin/post-types/admin-taxonomy.php`

## `acf/trash_field`

Fires immediately after a field has been trashed.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

## `acf/ui_options_page/admin_enqueue_scripts`

Defined in: `admin/post-types/class-acf-admin-ui-options-page.php`

## `acf/ui_options_page/admin_footer`

Defined in: `admin/post-types/class-acf-admin-ui-options-page.php`

## `acf/ui_options_page/admin_head`

Defined in: `admin/post-types/class-acf-admin-ui-options-page.php`

## `acf/ui_options_page/form_data`

Defined in: `admin/post-types/class-acf-admin-ui-options-page.php`

## `acf/untrash_field`

Fires immediately after a field has been trashed.

* @date    12/02/2014
* @since ACF 5.0.0
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

## `acf/update_500_field`

Defined in: `upgrades.php`

## `acf/update_field_group`

Defined in: `admin/post-types/admin-field-group.php`

Defined in: `admin/post-types/admin-field-group.php`

## `acf/updated_field`

Fires after a field has been updated, and the field cache has been cleaned.

* @date    24/1/19
* @since ACF 5.7.10
* @param   array $field The field array.

Defined in: `acf-field-functions.php`

## `acf/upgrade_500_field_group`

Defined in: `upgrades.php`

## `acf/upgrade_500`

Defined in: `upgrades.php`

## `acf/upgrade_550_taxonomy_term`

Defined in: `upgrades.php`

## `acf/upgrade_550_taxonomy`

Defined in: `upgrades.php`

## `acf/upgrade_550_termmeta`

Defined in: `upgrades.php`

## `acf/upgrade_550`

Defined in: `upgrades.php`

## `acf/validate_save_post`

Defined in: `validation.php`

## `acf/verify_ajax`

Defined in: `api/api-helpers.php`

## `acf_block_render_template`

Defined in: `blocks.php`

## `media_buttons`

Defined in: `fields/class-acf-field-wysiwyg.php`

## `scf/include_admin_beta_features`

Defined in: `admin/beta-features.php`

## `wp_create_file_in_uploads`

This action is documented in wp-admin/custom-header.php

Defined in: `api/api-helpers.php`
