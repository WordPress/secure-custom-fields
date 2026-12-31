=== Secure Custom Fields ===
Contributors: wordpressdotorg
Tags: fields, custom fields, meta, scf
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 6.9.14.1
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
= 6.9.14.1 =
*Release Date 28th December 2026*

*Security*

- User fields limited to some roles only save new users with one of those roles, unless the person saving can list users. Users already saved in the field are kept.
- User fields limited to some roles leave out users without those roles when a block shows them, including users who lost the role after they were picked.
- Blocks always use the settings of their own fields and sub fields to show their values. Cloned fields in blocks that save to post meta, and cloned sub fields that a template reads by their full name, are now formatted too.
- Blocks with the same ID no longer share their field values.
- Shortcodes in WYSIWYG fields and in the title and post content of `acf_form()` are saved as plain text when the person saving can't edit posts, and new blocks are saved as HTML. Shortcodes and blocks that were already in the saved text are kept if they don't change. Values saved with `update_field()`, WP-CLI or cron don't change.
- Shortcodes in the title or HTML of an embed are shown as text.
- The `[acf]` shortcode no longer runs in text that a Legacy Widget block takes from somewhere else. Shortcodes written in the widget's settings still run.
- Hardened the WYSIWYG field's editor. More values open only in the Text editor.
- Hardened how Icon Picker fields save Media Library icons.
- Hardened the search requests of Page Link, Post Object, Relationship, Taxonomy, Select and oEmbed fields.

= 6.9.14 =
*Release Date 24th December 2026*

*Security*

- The registration form only validates the fields it accepts. Fields added to it by hand need the `acf/form/user/allowed_field_keys` filter to be validated, as they already do to be saved.
- Hardened how Taxonomy fields save and load terms for posts. If a taxonomy is registered only for users or comments, a field on a post still saves its value, but no longer assigns the terms to the post or loads them from it. Use a taxonomy registered for a post type instead.
- Hardened how Google Map fields save and load their value. HTML in a map value is now filtered for every user, including administrators.
- Hardened the editor preview of blocks that use inline editing.
- Icon Picker fields only save a new Media Library icon if the user can read it, as File and Image fields do.
- The `[acf]` shortcode no longer runs in text that a block takes from somewhere else, such as a post title, or a field value shown by an SCF block or a block binding. Shortcodes written in the content, in the fields of an SCF block or in a synced pattern still run.
- Hardened how options pages with custom storage save on multisite. If a page would overwrite an option that SCF doesn't manage, a network administrator has to save it first. Site administrators can still save all other values.
- Hardened options pages stored in user meta on multisite. Only users who can edit that user can open the page.
- Hardened how SCF's scripts load their translated texts.

*Fixes*

- The settings tabs in the admin screens and in the Icon Picker field work again. Since 6.9.13, the settings of every tab showed at once.
- Links and images in posts, front-end forms and comments keep their attributes on WordPress 7.2 when the user can't save unfiltered HTML.
- Tabs in version 3 blocks keep the first click. Before, a click right after the fields opened could be lost.
- Pages no longer break when an Icon Picker field holds a value in an unexpected format.

= 6.9.13 =
*Release Date 22nd December 2026*

*Security*

- Schema.org JSON-LD output leaves out media and posts the visitor can't read in Image, File, Gallery, Link, Post Object, Relationship and Page Link fields. In REST API responses, Page Link fields, and Link fields that still hold a post ID from their old format, return only post IDs when the user can't read a linked post. The `[acf]` shortcode and block bindings output nothing for those fields in that case.
- Saving a post with many block comments that never close no longer takes seconds. Before, a very long one could also be saved with empty content.
- Taxonomy fields with Save Terms on only assign terms to a comment or user when the taxonomy isn't registered for any other object type. Posts, comments and users can have the same ID, so a front-end form for a comment could change the terms of the post with that ID. If a taxonomy is shared, for example by posts and users, the field still saves its value, but the terms assigned to comments and users are no longer updated, so lists of users by term can become outdated. Register a separate taxonomy for them instead.
- Taxonomy fields with Load Terms on only read the assigned terms of objects that Save Terms can assign them to. Other objects, such as terms, options pages and blocks, load the field's stored value.
- Hardened how field scripts find fields.
- Hardened renaming Flexible Content layouts.

*Fixes*

- Tabs in version 3 blocks open with the first tab selected, instead of showing the fields of every tab.
- Site Health counts the field groups registered with PHP. Before, it always showed 0.
- An HTML tag left open in a field's instructions no longer breaks the fields after it. Before, the tabs of a Flexible Content layout could split into separate groups, and collapsing a layout could fail.
- On WordPress 7.2, field values, field instructions and block data keep their ampersands. Before, a URL like `?page=x&section=y` became `?page=x§ion=y` when it was saved by a user who can't save unfiltered HTML.
- On WordPress 6.9 and later, the field and field group abilities no longer log PHP warnings about settings without a type. The field group abilities now also reject field settings of the wrong type, as the field abilities already do.
- Renaming a Flexible Content layout again no longer turns characters like `&` in its name into `&amp;`.

= 6.9.12.1 =
*Release Date 18th December 2026*

*Security*

- Hardened the WYSIWYG field's editor.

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

= Earlier versions =
For 6.9.8 and earlier, see [changelog.txt](https://github.com/WordPress/secure-custom-fields/blob/trunk/changelog.txt).

== Upgrade Notice ==

= 6.9.14.1 =
Security: hardens User, WYSIWYG, Icon Picker and relational fields, blocks, embeds, front-end forms, and the `[acf]` shortcode in Legacy Widget blocks.

= 6.9.14 =
Security: hardens several fields, the `[acf]` shortcode, the block editor preview, the registration form and options pages on multisite. It also fixes the settings tabs in the admin screens.

= 6.9.13 =
Security: Schema.org JSON-LD output leaves out media and posts the visitor can't read, and Taxonomy fields only update the terms of comments and users in taxonomies not shared with other object types.

= 6.9.12.1 =
Security: hardens the WYSIWYG field's editor.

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
