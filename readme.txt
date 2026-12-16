=== Secure Custom Fields ===
Contributors: wordpressdotorg
Tags: fields, custom fields, meta, scf
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 6.9.11
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Secure Custom Fields boosts content management with custom fields and options. It deactivates Advanced Custom Fields to prevent duplicate code errors.

== Description ==

Secure Custom Fields (SCF) extends WordPress’s capabilities, transforming it into a flexible content management tool. With SCF, managing custom data becomes straightforward and efficient.

**Easily create fields on demand.**
The SCF builder makes it easy to add fields to WordPress edit screens, whether you’re adding a new “ingredients” field to a recipe or designing complex metadata for a specialized site.

**Flexibility in placement.**
Fields can be applied throughout WordPress—posts, pages, users, taxonomy terms, media, comments, and even custom options pages—organizing your data how you want.

**Display seamlessly.**
Using SCF functions, you can display custom field data in your templates, making content integration easy for all levels of developers.

**A comprehensive content management solution.**
Beyond custom fields, SCF allows you to register new post types and taxonomies directly from the SCF interface, providing more control without needing additional plugins or custom code.

**Accessible and user-friendly design.**
The field interface aligns with WordPress’s native design, creating an experience that’s both accessible and easy for content creators to use.

Installing this plugin will deactivate plugins with matching function names/functionality, specifically Advanced Custom Fields, Advanced Custom Fields Pro, and the legacy Secure Custom Fields plugins, to avoid code errors (this is the same behavior as ACF Pro).

Read more about Secure Custom Fields at [developer.wordpress.org/secure-custom-fields](https://developer.wordpress.org/secure-custom-fields/).

= Features =
* Clear and easy-to-use setup
* Robust functions for content management
* Over 30 Field Types

== Screenshots ==

1. Add groups of custom fields.
2. Easy to add custom content while writing.
3. Need a new post type? Just add it!
4. Navigate the various field types with ease.

= Acknowledgement =

This plugin builds upon and is a fork of the previous work done by the contributors of Advanced Custom Fields. Please see the plugin's license.txt for the full license and acknowledgements.


== Changelog ==
= 6.9.12 =
*Release Date 16th December 2026*

*Security*

- The default return URL of `acf_form()` uses the site's own host, not the one in the request's `Host` header, so a cached form can't send visitors to another site. On multisite, the signed list of a form's fields only works on the site that rendered it.
- AJAX searches for the User, Relationship and other fields return at most 100 results per page and start at page 1. Before, a subscriber could load every user on the site in one request. The Relationship field also ignores post types in the request that aren't text, which crashed the request, and repeated ones.
- The Gallery field's AJAX requests need a logged-in user who can upload files or edit the attachment, and sorting only returns the order of attachments the user can read. Before, a visitor could sort the attachments of private posts and learn their order by title or date.
- Hidden inputs and select options print a field's value so the browser sends back the exact stored text. Before, text like `&lt;iframe&gt;` came back as `<iframe>`, so saving a post a contributor wrote, without changing anything, could turn their text into markup.
- The paginated Repeater and the block datastore always send their requests to the site's `admin-ajax.php`, not to a URL that markup on the page can replace.
- Field values are cached under keys that can't collide, so a field whose name ends in `:escaped` or `:formatted` can't stand in for another field's escaped or formatted value.
- WYSIWYG fields whose value holds the Visual editor's internal placeholders open in the Text editor only, so saving them can't turn the placeholders into markup.
- Field validators for values sent to the REST API run after the request's permission check, so visitors who can't save the object can't read field choices or other settings from validation errors.
- Block attributes saved in post content can't turn on auto inline editing or change the block version; both come from the block type.
- The REST API doesn't return the URL of a private attachment from an Icon Picker value with extra characters after the attachment ID.
- Link fields that still store a post ID from the old format only show the title and URL of a post the current user can read, as Post Object, Relationship and Page Link fields already do.
- AJAX field validation only runs the validators of fields the visitor can edit, or of fields on a form they were shown. Before, anyone with the shared nonce could validate any field and learn about its settings.
- User forms (register, profile, edit and add user) only show submitted field values again when the request has the form's nonce, and filter them the way a save does.
- The `[acf]` shortcode doesn't output field values of WooCommerce orders, or of terms in taxonomies that aren't public, such as navigation menus. On comments and sites it only outputs fields that have "Allow Access to Value in Editor UI" turned on, not older fields saved without the setting.
- AJAX validation of menu item and widget fields requires permission to edit menus and widgets, and validating post type, taxonomy and options page settings requires the SCF capability.
- Password fields never output their value through the `[acf]` shortcode or Block Bindings, and the "Allow Access to Value in Editor UI" setting is hidden for them. Fields created through the field group ability default to not allowing access, like new fields in the field group editor.
- The `[acf]` shortcode and Block Bindings check whether a field can be output before formatting its value, so shortcodes in the value of a field that can't be output no longer run.
- A field whose value shows itself through the `[acf]` shortcode is output once, instead of running until PHP runs out of memory.
- The `[acf]` shortcode no longer runs in the search term that the Breadcrumbs block prints, or in legacy widgets that list posts, comments, terms or feed items, such as Recent Comments and RSS.

*Security*

- The default return URL of `acf_form()` uses the site's own host, not the one in the request's `Host` header, so a cached form can't send visitors to another site. On multisite, the signed list of a form's fields only works on the site that rendered it.
- AJAX searches for the User, Relationship and other fields return at most 100 results per page and start at page 1. Before, a subscriber could load every user on the site in one request. The Relationship field also ignores post types in the request that aren't text, which crashed the request, and repeated ones.
- The Gallery field's AJAX requests need a logged-in user who can upload files or edit the attachment, and sorting only returns the order of attachments the user can read. Before, a visitor could sort the attachments of private posts and learn their order by title or date.
- Hidden inputs and select options print a field's value so the browser sends back the exact stored text. Before, text like `&lt;iframe&gt;` came back as `<iframe>`, so saving a post a contributor wrote, without changing anything, could turn their text into markup.
- The paginated Repeater and the block datastore always send their requests to the site's `admin-ajax.php`, not to a URL that markup on the page can replace.
- Field values are cached under keys that can't collide, so a field whose name ends in `:escaped` or `:formatted` can't stand in for another field's escaped or formatted value.
- WYSIWYG fields whose value holds the Visual editor's internal placeholders open in the Text editor only, so saving them can't turn the placeholders into markup.
- Field validators for values sent to the REST API run after the request's permission check, so visitors who can't save the object can't read field choices or other settings from validation errors.
- Block attributes saved in post content can't turn on auto inline editing or change the block version; both come from the block type.
- The REST API doesn't return the URL of a private attachment from an Icon Picker value with extra characters after the attachment ID.
- Link fields that still store a post ID from the old format only show the title and URL of a post the current user can read, as Post Object, Relationship and Page Link fields already do.
- AJAX field validation only runs the validators of fields the visitor can edit, or of fields on a form they were shown. Before, anyone with the shared nonce could validate any field and learn about its settings.
- User forms (register, profile, edit and add user) only show submitted field values again when the request has the form's nonce, and filter them the way a save does.
- The `[acf]` shortcode doesn't output field values of WooCommerce orders, or of terms in taxonomies that aren't public, such as navigation menus. On comments and sites it only outputs fields that have "Allow Access to Value in Editor UI" turned on, not older fields saved without the setting.
- AJAX validation of menu item and widget fields requires permission to edit menus and widgets, and validating post type, taxonomy and options page settings requires the SCF capability.
- Password fields never output their value through the `[acf]` shortcode or Block Bindings, and the "Allow Access to Value in Editor UI" setting is hidden for them. Fields created through the field group ability default to not allowing access, like new fields in the field group editor.
- The `[acf]` shortcode and Block Bindings check whether a field can be output before formatting its value, so shortcodes in the value of a field that can't be output no longer run.
- A field whose value shows itself through the `[acf]` shortcode is output once, instead of running until PHP runs out of memory.
- The `[acf]` shortcode no longer runs in the search term that the Breadcrumbs block prints, or in legacy widgets that list posts, comments, terms or feed items, such as Recent Comments and RSS.

*Fixes*

- A field list with more than one seamless Clone field now expands all of them. Before, the values of the second and later seamless clones were returned nested under the clone's name, for example in a Flexible Content layout.
- The block editor no longer shows a blank screen when an Icon Picker field's value is text. This happened after a Text field was changed to an Icon Picker, or when the field group was saved before the Icon Picker settings finished loading.

= 6.9.11 =
*Release Date 7th December 2026*

*Security*

- REST responses reduce posts and attachments the current user can't read to IDs in every Flexible Content row.
- In the default REST format, Image and File fields that return an array or URL return only the attachment ID when the current user can't read the attachment, including inside Group, Repeater and Flexible Content fields. Attachments the user can read keep the field's return format.
- File, Image and Gallery fields don't save newly selected media the current user cannot read, such as media attached to a private or draft post, and show a validation error for it in forms that validate before saving. Media the user cannot read shows as "(Restricted item)" instead of its title, filename and URL. Existing selections are kept when saving.
- The Inactive post status that SCF uses for disabled field groups, post types, taxonomies and options pages is no longer public, so users who cannot publish can no longer use it to make their posts visible on the site.
- WYSIWYG field values that are stored as an array instead of text are escaped when output with `the_field()`, `the_sub_field()`, the `[acf]` shortcode or Block Bindings.
- The WYSIWYG field script no longer renames an editor whose ID contains characters other than letters, digits, underscores and hyphens, so markup that only looks like an SCF field cannot be rewritten into active HTML.
- The Tab, Accordion, Flexible Content, Checkbox, Taxonomy, Repeater, Relationship, Gallery and Icon Picker field scripts escape values read from the page before building HTML with them, so markup that only looks like an SCF field cannot inject scripts.
- The block inline editing toolbar removes scripts, event handlers and frames from toolbar and field icons read from the block preview before showing them.
- Block previews in the editor only decode JSON attribute values on `<InnerBlocks>`. On other elements the value stays the text the server rendered, so a field value such as a link address cannot change meaning in the editor.
- User fields with a role filter show stored users without one of those roles as "(Restricted item)" to users who can't list users, instead of their name and login. The stored value is kept.
- The media modal and the legacy media screens show an attachment's fields and their values only to users who can edit that attachment.
- In the block editor, a block's `id` attribute can only be bound to an Image field, and only receives a numeric attachment ID.
- In the block editor, field values bound to rich text block attributes (such as a paragraph's content) are sanitized before they are shown, as they already were on the front end.
- Disabled Flexible Content rows are only returned on admin-ajax.php and admin-post.php requests to users who can edit the content they belong to.
- Submitted File and Image field values attach an existing media item to the post being saved only if the user uploaded it or can edit it. Files uploaded with the form are still attached.
- Users who can't edit meta box callbacks now keep the stored callbacks however a post type or taxonomy is saved, including through the WordPress post editor, quick edit, XML-RPC and imports, not only through the SCF settings screen.
- The shortcode and the field binding don't output a field selected by key when the value stored under its name belongs to another field of the same name.
- User field query filters, such as acf/fields/user/query, also apply when a User field's users are listed through the generic user query AJAX action.
- Repeater, Flexible Content, Group and Clone sub-field values submitted by name instead of key are validated, as they were already saved.
- Blocks that load their fields from post meta don't show the values of a password-protected post until the password is entered, unless the user can edit the post.
- An options page checks the user's capability for that page before it loads or saves, including a sub-page whose parent redirects to its first child.
- Validation errors are only skipped for the block editor's metabox save on post.php, not for any form posted with a meta-box-loader query argument.
- Sub field values of disabled Flexible Content rows are no longer returned when loaded by their full name, for example through Block Bindings, the `[acf]` shortcode or `get_field()`, outside the editor.
- Saving a Flexible Content field from a front-end form keeps the disabled rows that the form doesn't show, with their content and disabled state, instead of overwriting or re-enabling them.
- File type and size limits on uploads from the basic uploader are checked against the field whose nonce was verified, not a field named in the request.
- Fields can no longer change or delete the post meta WordPress uses to find and delete an attachment's files (`_wp_attached_file`, `_wp_attachment_metadata` and `_wp_attachment_backup_sizes`), so deleting an attachment only deletes its own files.
- Blocks that save their fields to post meta only save those values when the post is saved by a user who can edit it (before or after the save) or who creates it and can create posts of its type, or when it is saved from WP-CLI or cron. Front-end forms that accept post content no longer write block fields for visitors and other users without that permission. Code that inserts posts with such blocks for visitors can return true from the `acf/is_trusted_save_context` filter only around its own insert, since the filter also turns off other permission checks.
- Field values saved through the REST API are validated against the field they are saved to.
- The `[acf]` shortcode no longer runs in text that comment, Query Title and RSS blocks print into post content or block widgets.
- Checkbox, Radio Button and Select fields that save custom values to their choices only add the values that are new in the current save, not values already stored on the object, which may have been entered by a user who can't change the field's choices.
- Post Object, Relationship and Page Link fields check post IDs sent to the REST API as numeric strings, such as "28", against the field's post type and taxonomy filters, as they already did for numbers.

*Fixes*

- Loading the next page of a paginated Repeater on an Options Page works again, instead of failing with "Sorry, you do not have permission to do that."
- With the datastore enabled, field values changed in the block editor are saved instead of keeping the old values.

= 6.9.10 =
*Release Date 20th November 2026*

*Security*

- `script` tags in block preview HTML no longer run in the block editor unless the block opts in with `allowDangerousPreviewScripts` in block.json (`allow_dangerous_preview_scripts` in `acf_register_block_type()`), or the site opts in with the new `acf/blocks/allow_dangerous_preview_scripts` filter.
- The `[acf]` shortcode no longer shows fields from draft or private posts referenced by a prefixed ID such as `post_123` inside a block, or outside the loop.
- Icon Picker fields set to return an icon string no longer reveal the URLs of private Media Library images in the REST API.
- Fields registered in code, including field groups loaded from Local JSON, no longer expose their values through the `[acf]` shortcode or Block Bindings unless "Allow Access to Value in Editor UI" (`allow_in_bindings`) is enabled. Fields stored only in the database keep their previous behavior. When a field group exists both in Local JSON and in the database, the Local JSON copy takes precedence. To restore access, set `allow_in_bindings` to `true` in the field definition or JSON file, or turn the setting on for each affected field and save the field group.
- Meta box callbacks for custom post types and taxonomies can only be set or changed by super admins on multisite, or administrators on single sites. Other users keep the stored values when saving or importing. The new `enable_meta_box_cb_edit` setting turns editing off for everyone.
- Options Page saves and front-end forms only write options that belong to their own fields. The Options Page shows a notice when a save skips submitted values.
- REST responses reduce User objects returned as the whole field value, including User fields in Flexible Content rows.
- User profile saves check permission to edit the user before using the form nonce. Comment and term edits require permission to edit the comment or term before fields are saved.
- Block Bindings: the placeholder an `acf/field` binding shows in the site editor is escaped as text.
- Form serialization ignores input names that would write to the JavaScript object prototype, and the Link field no longer renders stored keys with brackets or prototype names as inputs.
- The WYSIWYG field no longer uses its rendered textarea markup as a format string.
- Flexible Content fields skip stored rows whose key is not a row number.
- The bundled timepicker reads inline settings as JSON instead of evaluating them. DOMPurify is updated to 3.4.18.

*Features*

- New Settings page (SCF > Settings) with a Features tab to turn SCF features on and off without code. Settings set in code show as "Managed via code" and can't be changed there.
- Developers can add tabs, sections and fields to the Settings page with the `acf/settings_page/tabs`, `acf/settings_page/general/sections` and `acf/settings_page/general/{$section}/fields` filters, and register settings that can be saved with `acf/settings/allowed_db_settings`. The Features tab can be hidden with the `acf/settings/show_settings` filter.
- Abilities are enabled by default for field groups, post types and taxonomies on WordPress 6.9 and later. They can be turned off for each object, or for the whole site on the Settings page. The `enable_acf_ai` setting is renamed to `enable_abilities`, and existing `allow_ai_access` values are not carried over.
- The Beta Features page is removed. Beta features will move to the Settings page.

*Enhancements*

- Breaking change: generated post type and taxonomy ability names include the object type, so they no longer collide. For example, `acf/create-book` is now `acf/create-book-post` and `acf/books` is now `acf/list-book-posts`.
- Abilities publish valid JSON Schema, so MCP clients can discover and use them. Schemas describe conditional logic, Repeater and Group sub fields, and Flexible Content layouts. The `acf/field-groups` ability includes the fields of each field group.
- The "Edit Block" button on version 3 blocks that don't render a preview can be changed with `placeholderButtonText` in block.json or the new `acf/blocks/default_placeholder_button_text` filter.
- Blocks registered with `acf_register_block_type()` can set the InnerBlocks `default_block` and `direct_insert` options.
- New `acf/blocks/auto_inline_editing/field_return_type_supports_auto_inline_editing` filter.
- Child options pages appear in their parent's menu in Menu Position order. A parent page that redirects to its first child opens the child with the lowest Menu Position.
- Google Map fields find the city for more addresses, such as those that only have a neighborhood or sublocality.
- The Date Picker's bundled jQuery UI stylesheet is updated to 1.14.2.

*Fixes*

- Version 3 blocks save default field values when a block is inserted and left unedited.
- Auto inline editing works with values that contain `&`, saves inline edits as plain text, and no longer replaces empty array or object values with a placeholder.
- Passing a post object to `wp_insert_post()` no longer causes a fatal error.
- Saving relational fields no longer causes a fatal error when another plugin stores an array in meta whose name starts with `_`.
- Reading a field before the main query is set up no longer triggers an `is_preview()` notice.
- Image fields no longer fail validation on hosts that use stream-wrapped file systems, and Image and Gallery fields respect the `acf/is_image_field` filter when validating values.
- Disabled Flexible Content layouts no longer appear in post previews.
- Number and Range validation messages show decimal minimum and maximum values correctly.
- The media modal keeps showing new uploads after a search returns no results.
- Field group metaboxes that appear without a page reload can be collapsed and expanded.
- True/False fields using the stylized UI show the switch correctly in right-to-left languages.
- Field group settings no longer show an incorrect top border on small screens.
- The Icon Picker field no longer loads an attachment preview when the selected icon is not from the Media Library.
- Options pages no longer trigger a "Using null as an array offset" deprecation notice on PHP 8.5.
- Field groups, post types and taxonomies no longer trigger PHP warnings when an `acf/load_{$post_type}` filter returns an invalid value.
- The field export ability accepts fields that have `allow_in_bindings` set.

= 6.9.9 =
*Release Date 11th November 2026*

*Security*

- Taxonomy fields save terms only to objects that use the taxonomy.
- Submitted Taxonomy field values that save terms require permission to assign terms in that taxonomy.
- Saving fields on a profile update requires permission to edit the user.
- The Gallery field renders attachment edit fields only for users who can edit the attachment.
- SCF never reads or writes the user metadata WordPress uses for roles, capabilities or sign-in, whatever a field is named.

*Fixes*

- Block JSON-LD output honours the `enable_schema` setting, as the post output already did.
- Clone and Flexible Content fields mapped to a Schema.org property output only the sub fields mapped to a property, each formatted by its own field type.

= 6.9.8 =
*Release Date 3rd November 2026*

*Security*

- Saves only keep submitted values for fields rendered for the content being saved, or from field groups whose location rules match it. This now applies to posts, terms, attachments, menu items, widgets, the Customizer, WooCommerce orders, options pages, comments, users and the block editor. Fields added with JavaScript can be allowed with the `acf/form/{context}/allowed_field_keys` filters. Registration forms no longer save fields from field groups set to "User Form is Add / Edit".
- Field, field group, post type, taxonomy and options page settings are sanitized when saved by users without the `unfiltered_html` capability. For those users, a field's wrapper settings are limited to width, class and id. Event handler (`on*`) attributes in a field's wrapper setting are never output.
- Custom values submitted to Checkbox, Radio and Select fields can no longer change the field's other settings. The new `acf/fields/allow_append_choices` filter controls who can add choices, which by default is still only users with the SCF capability.
- WordPress's Custom Fields meta box, its AJAX handler and XML-RPC can no longer change meta that belongs to SCF fields.
- Basic uploader nonces are tied to the content being edited.
- The request that loads field groups while editing a post only returns field groups for that post.
- Relationship, Post Object and Page Link fields don't show the titles or statuses of posts the current user cannot read, and don't save newly selected posts the user cannot read. Existing selections the user cannot read are shown as "(Restricted item)" and are kept when saving.
- Relationship, Post Object and Page Link values rendered in blocks leave out posts the post's author cannot read. New filter: `acf/fields/relational/hide_unreadable_posts`.
- Bidirectional fields only add references to posts the current user can edit, terms they can assign, and users they can edit or set as a post's author. Saves made with `update_field()`, WP-CLI or cron are not checked. New filters: `acf/bidirectional/can_update_target` and `acf/is_trusted_save_context`.
- Block bindings and the shortcode output only user IDs for User fields. New filter: `acf/bindings/allow_user_data`.

*Fixes*

- Block bindings and the shortcode output nothing for values they can't show as text, such as post objects, instead of causing a fatal error on PHP 8.
- Relationship field searches keep loading results when a page of results is left out.
- Saving a custom choice no longer removes backslashes from the field's other settings.

*Deprecations*

- `scf_post_password_required()` is deprecated in favor of `acf_post_password_required()`, and `scf_restrict_uploaded_field_keys()` in favor of `acf_restrict_uploaded_field_keys()`.
- The `scf/upload/generate_previews` filter is deprecated in favor of `acf/upload/generate_previews`, and `scf/bidirectional/allow_target` in favor of `acf/bidirectional/can_update_target`.

= 6.9.7 =
*Release Date 21st October 2026*

*Security*

- Submitted relationship values only link back to objects that are valid choices for the field, or that the submitting user can edit. Values saved by code while no user is logged in, such as WP-CLI or cron imports, are not affected. Revisions never link back. New filter: `scf/bidirectional/allow_target`.
- Preview images for files uploaded through front-end File fields, including PDF previews and audio or video cover art, are only generated for users who can upload to the media library. New filter: `scf/upload/generate_previews`.
- Password-protected posts referenced by a Post Object or Relationship field are only expanded for users who entered the password or can edit them.
- Field values shown through block bindings only expand referenced content and user details the viewer can read, and the shortcode outputs User fields as IDs.
- Field values of password-protected posts stay hidden in the shortcode, block bindings, JSON-LD and REST API output until the password is entered.

= 6.9.6 =
*Release Date 16th October 2026*

*Security*

- Field values from a post's latest revision are only loaded in a real preview, for users who can edit the post.
- Submitted field values are always validated.
- Comment and user saves only keep values and uploaded files for fields from field groups that apply to the comment or user. New filters: `acf/form/comment/allowed_field_keys`, `acf/form/user/allowed_field_keys`, and `acf/options_page/allowed_field_keys` for the existing options page restriction.
- Image and Gallery fields only accept image files. SVG uploads are still accepted when the site allows them.
- REST responses with `acf_format=standard`, and the `_source` values in every REST response, return IDs instead of full objects for referenced posts and attachments the requester cannot read.
- REST OPTIONS responses only list the fields of a specific object to requesters who can read it.
- User field searches require a nonce created for a User field.

*Enhancements*

- On WordPress 7.1+, blocks registered without a version default to block version 3. The `acf/blocks/default_block_version` filter receives the registration source (`php` or `json`).
- Version 3 blocks support `"renderPreview": false` to show a placeholder in the editor instead of rendering the template.
- SCF admin screens list blocks still pinned to block version 2 or earlier, with a dismissible notice.
- `acf_encrypt()` and `acf_decrypt()` accept an optional `$context`.

*Fixes*

- Inline editable fields in version 3 blocks open on the first click.
- Radio buttons in SCF admin screens draw a centered dot.
- Translated block.json settings are applied correctly.
- Including `pro/blocks-auto-inline-editing.php` directly no longer causes a fatal error.
= 6.9.5 =
*Release Date 7th August 2026*

*Security*

- REST updates now reject bidirectional field writes when the current user cannot edit an inverse target.
- Gallery AJAX responses no longer render attachments the current user cannot read, and empty responses now close the attachment sidebar.
- PDF files uploaded through File and Image fields must start with a valid PDF header. Rejected files are removed from the uploads directory.
- The internal `acf_encrypt()` and `acf_decrypt()` helpers now authenticate encrypted values with an HMAC and require the OpenSSL extension instead of falling back to unauthenticated base64 encoding. Anonymous inline `acf_form()` submissions now require OpenSSL on the server.

= 6.9.4 =
*Release Date 3rd August 2026*

*Security*

- Front-end `acf_form()` submissions are now limited to the save target, form settings, and fields that the rendered form exposed. Submissions carrying missing, altered, or expired form data are rejected before validation or saving.
- The `acf/form/allowed_field_keys` filter now applies while a form renders rather than on submit. Keys added through it are still accepted on save, so forms extended at runtime keep working.

= 6.9.3 =
*Release Date 28th July 2026*

*Hardening*

- Restricted Local JSON writes for multisite users who are not super admins to save paths inside the current site's uploads directory.
- Limited Options Page saves to values for fields assigned to the current page.
- Excluded posts the current user cannot read from Post Object, Page Link, and Relationship field queries.
- Block render templates are now always resolved from the registered block path, and template paths using stream wrappers are rejected.
- Reduced User field values in REST API responses to user IDs, including within Group, Clone, Repeater, and Flexible Content fields.

= 6.9.2 =
*Release Date 21st July 2026*

*Fixes*

- Fixed Google Maps field values being double-encoded when saved inside a block.
- Inserting a Link field value in the Classic Editor no longer triggers validation for other required fields before the post is saved.
- Auto Inline Editing blocks no longer return truthy placeholder strings for empty field values fetched from a different post inside the block render template.
- V2 and V3 blocks no longer crash when rendering an oEmbed field whose title begins with `[` or `{`.
- Field group location rules without a location value no longer cause PHP warnings on page load.
- Improved the appearance of the URL, Number, and Select fields on WordPress 7.0+.
- Fields now save on WooCommerce orders when using HPOS in compatibility mode.

= 6.9.1 =
*Release Date 2nd July 2026*

*Security*

- Capped the number of user-contributed choices that can be persisted to checkbox, radio, and select field definitions at 1000 by default, with a new `acf/fields/max_appended_choices` filter for customization.
- The WooCommerce order fields save handler is now only registered on order edit screens.

*Fixes*

- Fixed PHP 8.5 deprecation notices when numeric post ID values contain floats that cannot be represented as integers.

= 6.9.0 =
*Release Date 23rd June 2026*

*Hardening*

- Improved input validation when duplicating field groups, post types, and taxonomies, including ownership and type checks on the target.
- Restricted persistence of custom choices on checkbox, radio, and select fields to authorized users.
- Constrained the field update ability input schema to known properties.
- Sanitized flexible content layout labels and cleaned up orphaned row meta on layout removal.
- Hardened REST type field-group metadata exposure and oEmbed source formatting.
- Normalized non-scalar block binding attribute values.
- Required authentication and nonce verification before saving fields on WooCommerce orders.
- Preserved localization wrappers in PHP exports and corrected nav menu field ID output.

= 6.8.9 =
*Release Date 15th June 2026*

*Security*

- Hardened the escaping of wp_options LIKE queries used when loading option-page meta and during taxonomy term cleanup, switching to esc_like() so option-name prefixes are always matched as literals rather than as patterns.

*Fixes*

- The URL, text, textarea, and select-style fields no longer raise PHP errors when a non-scalar value (such as an array) is submitted; such input is now treated as invalid.

= 6.8.8 =
*Release Date 11th June 2026*

*Security*

- AJAX field handlers now validate that the request nonce was created for the expected field type, so a nonce minted for one field type can no longer be replayed against another field type's AJAX handler. The gallery field was also aligned with the typed nonce scheme used by all other AJAX fields.
- `acf_decrypt()` now treats malformed payloads as a decrypt failure and returns `false` instead of emitting PHP 8 warnings.

*Enhancements*

- `acf_inline_toolbar_editing_attrs()` now accepts a `return_array` argument that returns the attributes as an escaped array suitable for use with `wp_get_attachment_image()`.

*Fixes*

- `acf_form()` with `'post_id' => 'new_post'` and a `fields` list of field names no longer fatal errors when `acf_form_head()` runs before WordPress's main query is built.
- Multiple `acf_form()` calls wrapped inside a single outer form tag with one submit button no longer silently drop field values, `post_title`, or `post_content` from the non-last forms. A new `acf/form/meta_ttl` filter controls how long per-form metadata remains valid.
- Duplicating a V3 block with identical attributes no longer displays corrupted preview content in the duplicate.
- Switching between tabs containing WYSIWYG fields no longer leaves the admin menu pinned against a shorter page, which could lock page scroll.

= 6.8.7 =
*Release Date 8th June 2026*

*Fixes*

- SCF's Abilities API integration for its internal post types no longer triggers PHP warnings, notices, or a fatal error (500) on block editor and REST API requests when another active plugin builds the WordPress abilities registry earlier in the request; registration is skipped cleanly in that case and normal abilities behavior is otherwise unchanged.

= 6.8.6 =
*Release Date 27th May 2026*

*Security*

- Hardened the oEmbed field's AJAX preview handling by restricting provider discovery for visitors and users without content-authoring capability while preserving previews from WordPress's registered oEmbed providers.
- Hardened front-end `acf_form()` submission processing so the `post_title` and `post_content` form options are respected on save, and the save pipeline only accepts values for fields the rendered form exposed. A new `acf/form/allowed_field_keys` filter is available for sites that legitimately extend a form at runtime.

= 6.8.5 =
*Release Date 19th May 2026*

*Features*

Backports 6.8.1 feature work into SCF.
= 6.8.4 =
*Release Date 30th April 2026*

*Features*

- Backports 6.8.0 and 6.8.0.1 feature work into SCF.
- AI integration: SCF now integrates with the WordPress Abilities API, allowing external consumers, including AI tools, to manage field groups, post types, and taxonomies when explicitly enabled via the `enable_acf_ai` feature flag.
- Structured data: SCF can now generate JSON-LD structured data fields when explicitly enabled via the `enable_schema` feature flag.
- WP-CLI: Added `wp scf json` and backward-compatible `wp acf json` commands for importing, exporting, syncing, and checking the status of SCF JSON files.
- Post types: SCF custom post types now support the WordPress 6.9+ Notes editor feature via a new Notes checkbox in the Supports settings.
- JSON Schemas: Added v1 schemas for supported field types and updated field group, post type, and taxonomy schemas.

*Enhancements*

- Blocks V3: The Open in Expanded Editor button text can now be customized via a new `acf.expandedEditorButtonText` block.json property.
- Blocks V3: Added an `acf/blocks/default_expanded_editor_button_text` PHP filter to customize the default Open in Expanded Editor button text.
- Blocks V3: The edit and Open in Expanded Editor buttons can now be hidden via a new `acf.expandedEditorButtons` block.json property.
- Blocks V3: Added a `blocks/expanded_editor_overlay_class` JavaScript filter for customizing the Expanded Editor modal overlay class.
- Blocks V3: The block form HTML is now preloaded alongside the preview, eliminating an extra AJAX call on mount.
- Blocks V3: Expanded Editor buttons are now hidden for V3 blocks that have no fields assigned.
- SCF inline script tags now use `wp_print_inline_script_tag()` for Content Security Policy (CSP) compliance and nonce support.

*Fixes*

- V3 blocks with WYSIWYG fields no longer enqueue TinyMCE editor assets on the frontend.
- V3 blocks with identical attributes and different InnerBlocks content no longer return cached output from the first block on the frontend.
- Flexible Content fields now properly clean up nested postmeta when a parent layout containing nested Flexible Content fields is deleted.
- The Expanded Editor Done button now stays disabled until the AJAX save completes, preventing data loss.
- Pressing Escape while the Expanded Editor is saving will no longer close the modal, preventing data loss.
- InnerBlocks content containing backslashes or dollar signs now renders correctly.
- Auto Inline Editing now only applies to SCF Blocks V3, resolving incorrect hover/focus borders appearing on V2 blocks.
- Auto Inline Editing blocks now receive block context variables in render templates.
- Auto Inline Editing now works with blocks using `renderCallback`.
- Validation errors in the V3 Expanded Editor no longer cause a dead-end state.
- Icon Picker selections in Repeater fields no longer disappear.
- Range field number input now syncs to the slider and correctly updates V3 block previews.
- Message field Name and Instructions settings are no longer shown in the field group editor.
- Image field no longer crashes in WordPress 7.0 release candidates.
- V3 blocks registered via PHP now correctly show the Open in Expanded Editor button.
- Flexible Content disabled layouts now work correctly in Blocks V3.

= 6.8.3 =
*Release Date 22th April 2026*

*Fixes*

- Fix command palette type error on wp-admin.
- Plugins requiring ACF are also validated for SCF.
- REST API calls now honor the user's `unfiltered_html` capability.
- Block Preview rendering now verifies the user can edit the target post.
- Paginated Repeater fields now verify the user can edit the target post.
- Flexible Content layout title AJAX requests now validate a security nonce.
- Clone field AJAX endpoints now enforce SCF admin permissions on field group listings.

= 6.8.2 =
*Release Date 24th March 2026*

*Fixes*

- AJAX Handlers: Prefix field-specific nonces to resolve an issue where third-party nonces could be treated as valid for AJAX calls.
- Block Preview: Verify that user has access to post specified via block context.
- Repeater Field: Verify that user has access to specified post.
- REST API: Apply KSES sanitization to field content saved by users without `unfiltered_html` capabilities.
- REST API: Respect `show_in_rest` setting for field groups in `/types` endpoint.

= 6.8.1 =
*Release Date 11th March 2026*

*Backports from 6.7.1*

- Security - User field AJAX queries now enforce field-configured role restrictions and validate search permissions.
- Security - Post Object, Relationship, and Page Link field AJAX queries now enforce field-configured restrictions for post status, post type, and taxonomy.
- Site Health - Track blocks using auto inline editing.

= 6.8.0 =
*Release Date 30 Dec 2025*

*Features*

- Abilities integration: addded field abilities for Field Groups.
- Abilities integration: added trash/untrash abilities for internal post types.
- All backports up to 6.7.0.2.
- JSON Schemas: Added several fields schemas.
- WooCommerce HPOS: Added support for custom fields on any WooCommerce Order Types.
- Added PHPUnit tests.

*Fixes*

- Hide duplicated Command Palette Commands on WP 6.9+.
- Fix field schema validation for WP Rest API.
- Fix checkbox toggle functionality.


= 6.7.0 =

= 6.7.1 =
*Release Date 10 Dec 2025*

*Features*

- JSON Schemas: Added Options Pages schema.

*Fixes*

- Fixed too-early validation of schemas causing a fatal error.
- Fix block validation on WordPress 6.2.

= 6.7.0 =
*Release Date 3 Dec 2025*

*Features*

- Tested compatibility up to WordPress 6.9.
- Abilities support. Taxonomy abilities.
- JSON schemas. Taxonomy schema.


= 6.6.0 =
*Release Date 19 Nov 2025*

*Features*

- Backported features up to 6.6.0.
- Abilities API integration. Post Type abilities.
- JSON schemas validation infrastructure.

*Fixes*

- Fixed Function in network.php
- SCF label in "More" menu.
- Get the formatted_value from the original field value.
- Blocks V3: Fix flexible content not working in sidebar - modal.
- Use specific entity prefixes for key generation when duplicating entities.


= 6.5.7 =
*Release Date 28 Aug 2025*

*Features*

- Flexible Content layouts can now be renamed in the post editor, giving content editors better clarity when managing layouts.
- Flexible Content layouts can now be disabled, preventing them from rendering on the frontend without needing to delete their data.
- Flexible Content layouts can now be collapsed and expanded in bulk for faster content editing.
- Editing a Flexible Content layout now highlights the layout being edited, making it easier to identify.
- The Date and Date Time Picker fields can now be configured to default to the current date.
- Custom Icon Picker tabs now work correctly when used inside an ACF Block.
- Duplicating a Field Group no longer causes a fatal error when using Russian translations.
- ACF classes no longer use dynamic class properties, improving compatibility with PHP 8.2+.
- Field group metabox collapse and expand buttons are no longer misaligned in the post editor.
- HTML is now escaped from field validation errors and tooltips.
- Added a new source parameter to the /wp/v2/types REST API endpoint that allows filtering post types by their origin: core (WordPress built-in), scf (for SCF managed types), or other for the rest of CPTs.

*Security*

– Unsafe HTML in field group labels is now correctly escaped for conditionally loaded field groups, resolving a JS execution vulnerability in the classic editor.
– HTML is now escaped from field group labels when output in the ACF admin.
– Bidirectional and Conditional Logic Select2 elements no longer render HTML in field labels or post titles.
– The acf.escHtml function now uses the third party DOMPurify library to ensure all unsafe HTML is removed. A new esc_html_dompurify_config JS filter can be used to modify the default behaviour.
– Post titles are now correctly escaped whenever they are output by ACF code. Thanks to Shogo Kumamaru of LAC Co., Ltd. for the responsible disclosure.
– An admin notice is now displayed when version 3 of the Select2 library is used, as it has now been deprecated in favor of version 4.

= 6.5.6 =

Release discarded due to SVN errors.

= 6.5.5 =
*Release Date 31 Jul 2025*

*Features*

- Connect block attributes with custom fields via UI.
- Remove the word 'New' from default `add-new*` label values.

*Bug Fixes*

- Bug fix: Prevent fatal if class does not exist on Beta Features.


= 6.5.4 =
*Release Date 30 Jul 2025*

Revert from 6.5.2.


= 6.5.2 =
*Release Date 30 Jul 2025*

*Features*

- Connect block attributes with custom fields via UI.
- Remove the word 'New' from default `add-new*` label values.


= 6.5.1 =
*Release Date 2 Jul 2025*

*Bug Fixes*

- Command Palette: Use `@wordpress\icons` instead of Dashicons.


= 6.5.0 =
*Release Date 23 Jun 2025*

*Enhancements & Features*

- Added Command Palette support.
- Added editor preview to acf-field source.
- Added an endpoint to retrieve the custom fields of a post type.
- Added nav menu as field type.
- Added compatibility with Woo HPOS for order fields and subscriptions. ( Ported from ACF )
- Create new options when editing a fields value on Selector. ( Ported from ACF )
- The “Escaped HTML” warning notice is now disabled by default. ( Ported from ACF )
- Added new `acf/fields/icon_picker/{tab_name}/icons` filter ( Ported from ACF )

*Bug Fixes*

- Update initialization of the acfL10n object to ensure it's available globally.
- SCF Blocks are now forced into preview mode when editing a synced pattern. ( Ported from ACF )
- SCF no longer causes an infinite loop in bbPress when editing replies. ( Ported from ACF )
- Changing a field type no longer enables the “Allow Access to Value in Editor UI” setting. ( Ported from ACF )
- Blocks registered via acf_register_block_type() with a `parent` value of `null` no longer fail to register. ( Ported from ACF )
- Fix AJAX repeater pagination. ( Ported from ACF )
- Paginated Repeater fields no longer save duplicate values when saving to a WooCommerce Order with HPOS disabled ( Ported from ACF )

*Testing*

- Added an initial batch of e2e tests.

= 6.4.2 =
*Release Date 14 Apr 2025*

* Resolved issue with shortcode translation not parsing correctly.
* Improve validation for an URL on field admin.

= 6.4.1 =
*Release Date 7 Mar 2025*

* Forked from Advanced Custom Fields®
* Various updates to coding standards.
* Updated to rely on the WordPress.org translation packs for all strings.

= 6.3.9 =
*Release Date 22nd October 2024*

* Version update release

= 6.3.6.3 =
*Release Date 15th October 2024*

* Security - Editing a Field in the Field Group editor can no longer execute a stored XSS vulnerability. Thanks to Duc Luong Tran (janlele91) from Viettel Cyber Security for the responsible disclosure
* Security - Post Type and Taxonomy metabox callbacks no longer have access to any superglobal values, hardening the original fix from 6.3.6.2 even further
* Fix - SCF Fields now correctly validate when used in the block editor and attached to the sidebar

= 6.3.6.2 =
*Release Date 12th October 2024*

* Security - Harden fix in 6.3.6.1 to cover $_REQUEST as well.
* Fork - Change name of plugin to Secure Custom Fields.

= 6.3.6.1 =
*Release Date 7th October 2024*

* Security - SCF defined Post Type and Taxonomy metabox callbacks no longer have access to $_POST data. (Thanks to the Automattic Security Team for the disclosure)

== Upgrade Notice ==

= 6.9.12 =
Security: the `[acf]` shortcode, Block Bindings, AJAX validation and the Gallery field's AJAX requests check more carefully what the current user can see and change.

= 6.9.11 =
Security: File, Image and Gallery fields hide and reject media the user can't read, and blocks only save their fields to post meta for users who can edit the post.

= 6.9.10 =
Security: fields registered in code or loaded from Local JSON must enable "Allow Access to Value in Editor UI" (`allow_in_bindings`) to be used with the `[acf]` shortcode or Block Bindings. Abilities are now on by default, and generated ability names include the object type.

= 6.9.9 =
Security: Taxonomy, profile and Gallery saves check the user's permissions, and SCF never reads or writes the user metadata WordPress uses for roles, capabilities or sign-in.

= 6.9.8 =
Security: Saves only keep values for fields that belong to the content being saved, and field settings are sanitized for users without unfiltered_html.

= 6.9.7 =
Security: Front-end File field uploads only get preview images for users who can upload files, and submitted relationship values only link back to valid targets.

= 6.9.6 =
Security: Image and Gallery fields now reject non-image files. On WordPress 7.1+, blocks without a version use block version 3.

= 6.9.5 =
Security: Anonymous inline forms now require OpenSSL.

= 6.9.4 =
Security: front-end form submissions are now bound to the rendered form. Purge page caches after updating so visitors are served freshly rendered forms.

= 6.4.2 =
Security: improves validation of an URL in an admin field.
