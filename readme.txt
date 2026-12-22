=== TFE – The Field Engine ===
Contributors: abhigt, suposa
Tags: custom fields, field builder, options page, custom post types, repeater
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build custom fields, options pages, post types and taxonomies visually from the WordPress admin. Powered by Carbon Fields.

== Description ==

The Field Engine lets you create field groups with a drag-and-drop builder, without writing PHP. Every group is registered as a real Carbon Fields container, so editors get a fast, familiar editing screen and developers can read values with simple template functions.

Everything is free: repeaters, flexible content, options pages and all 38 field types. There is no paid version.

**Powered by Carbon Fields.** The editing interface, storage and validation on posts, terms, users, comments, menu items, options pages and blocks come from the open source [Carbon Fields](https://carbonfields.net/) library by htmlburger, which is bundled with the plugin. The Field Engine is an independent project and is not affiliated with or endorsed by htmlburger or the Carbon Fields project.

= Features =

* 38 field types: text, textarea, rich text, range, true / false, button group, select, checkbox, radio, image, file, gallery, link, oEmbed, date, time, colour, Google Map, post object, page link, user, taxonomy, relationship, repeater, flexible content, group, clone, tabs and more.
* Location rules for post types, page templates, categories, terms, users, comments, menu items, options pages and Gutenberg blocks, with AND / OR rule groups.
* Conditional logic, validation, field width and CSS classes. Text fields can show a prepend and append label (such as $ or kg) in the editor.
* Options pages under one "Theme Options" menu.
* Register custom post types and taxonomies without code.
* Hide items on the post edit screen and set the order of field groups.
* Local JSON sync, JSON import / export and PHP export.
* Template API: `fieldengine_get()`, `fieldengine_the()` and the `[fieldengine_field]` shortcode.
* Elementor dynamic tags for text, URLs, numbers, colours, images, files, galleries and dates.

= Reading values =

    <?php echo esc_html( fieldengine_get( 'subtitle' ) ); ?>
    <?php fieldengine_the( 'footer_text', 'option' ); ?>

= What each field returns =

The function `fieldengine_get()` gives you the stored value, shaped by the field type. `fieldengine_the()` and `fieldengine_format()` instead give you a string that is safe to print. Text, textarea, select, radio, colour and range fields return a plain string. Fields whose value is not a plain string include:

* **True / False:** `true` or `false`.
* **Date, Time and Date & Time:** a string, saved as `2026-10-25`, `15:45:00` and `2026-10-25 15:45:00`. A Date field's "Stored as" setting can save `20261025` instead. `fieldengine_the()` prints the value as stored, or in the field's **Print format** (a PHP date format such as `F j, Y`) if you set one. The **Display format** is how the field looks in the editor: pick a preset, or choose Custom and type a format of your own.
* **Message:** shows a note to editors and stores nothing, so there is no value to read.
* **oEmbed:** the URL you pasted, not the embed code. `fieldengine_the()` prints the embed HTML at the field's **Embed width** and **Embed height** if you set them, or use `wp_oembed_get( fieldengine_get( 'video' ) )`.
* **Relationship:** a list of rows, each with `type` (`post`, `term`, `user` or `comment`), `subtype` (the post type or taxonomy), `id` and `value`. The `id` is a string, so cast it: `(int) $row['id']`. `fieldengine_the()` prints nothing for this field.
* **Google Map:** an array with `lat`, `lng`, `zoom` and `address`, plus `value`, the pair joined as `lat,lng` (a string). `lat` and `lng` are numbers with decimals and `zoom` is a whole number. `fieldengine_the()` prints nothing for this field.
* **Image and File:** the attachment ID, or the URL when the field is set to store a URL. Set **Return format** to Array to get `id`, `url`, `filename`, `title`, `alt`, `caption`, `description`, `mime_type`, `width`, `height` and `sizes` (the URL of every image size, such as `sizes['medium']`). With no file chosen it returns `null`. `fieldengine_the()` prints the image, or a link for a file, either way.
* **Icon Picker:** the icon's CSS class(es) as a string, such as `dashicons-admin-home` or `fa-solid fa-house`. `fieldengine_the()` and the `[fieldengine_field]` shortcode print the icon itself, as `<span class="fa-solid fa-house" aria-hidden="true"></span>`, and load the stylesheet that draws it (Dashicons from WordPress, or the Font Awesome Free copy in the plugin's `assets/vendor/fontawesome/` folder) on that page. If you print the class yourself from `fieldengine_get()`, load the stylesheet too, for example `wp_enqueue_style( 'dashicons' )`.
* **Link:** an array with `url`, `title` and `target`, or only the URL when the field is set to return the URL.
* **Post object, page link, user, taxonomy:** the ID (or an object, depending on the field's return setting). Page link returns the URL. With "multiple" on, you get a list.
* **Repeater, flexible content, group:** a list of rows (a group is a single row). Flexible content rows carry a `_type` key.

Example with a relationship field and a map field:

    foreach ( (array) fieldengine_get( 'related' ) as $item ) {
        echo esc_html( get_the_title( (int) $item['id'] ) );
    }

    $map = fieldengine_get( 'office' );
    $lat = $map ? $map['lat'] : 0;

Documentation and custom development: [suposatech.com/plugins/tfe-the-field-engine](https://www.suposatech.com/plugins/tfe-the-field-engine)

== External services ==

This plugin does not contact any external service by itself. The one exception is the optional **Google Map** field, provided by the bundled Carbon Fields library.

* **What it is:** the Google Maps JavaScript API (https://maps.googleapis.com), used to show the map and search for places.
* **When it loads:** only on an admin screen that displays a Google Map field. If you never add a Google Map field to a group, nothing is loaded from Google. The field needs your own Google Maps API key, which you enter under Tools & Settings; without one, Google shows an error instead of a map.
* **What is sent:** the browser of the person editing connects directly to Google's servers, so Google receives the usual request data (such as IP address and browser details), your API key if you have entered one, and any place searches made in the field. Nothing is sent from your server.
* **Terms and privacy:** [Google Maps Platform Terms of Service](https://cloud.google.com/maps-platform/terms) and [Google Privacy Policy](https://policies.google.com/privacy).

== Installation ==

1. Upload the `tfe-the-field-engine` folder to `/wp-content/plugins/`, or install the zip from Plugins → Add New.
2. Activate **TFE – The Field Engine** on the Plugins screen.
3. Open **The Field Engine → Add New Field Group** to build your first group.

== Frequently Asked Questions ==

= Is it free? =

Yes. Every feature is free, including repeaters, flexible content, options pages and all 38 field types. There is no paid version.

= Do I need to code? =

Not to build fields. You create field groups, options pages, post types and taxonomies from the WordPress admin. To show the values on your site, use an Elementor dynamic tag, the `[fieldengine_field]` shortcode or a template function.

= Does it work with Elementor? =

Yes, with Elementor 3.5 or later. A "The Field Engine" group in the dynamic tag menu offers Text, URL, Number, Color, Image, File, Gallery and Date Time tags. Each reads a field from the current page, an options page or a specific post.

= Do I need to install Carbon Fields separately? =

No. Carbon Fields 3.6 is bundled. If another plugin or your theme already loads Carbon Fields, that copy is used.

= What happens to my data if I deactivate the plugin? =

Values stay in the database as normal post, term, user and option meta. Deleting a field group never deletes stored values.

== Screenshots ==

1. The field group builder: drag fields into order, with tabs, required fields and repeaters at a glance.
2. Every field opens in place, with General, Validation, Options, Presentation and Conditional Logic settings.
3. Pick from 38 field types, grouped and searchable.
4. Fields on the post edit screen, arranged in tabs and side-by-side columns.
5. An options page for site-wide settings, built from a field group.
6. All field groups with their location rules and field counts.
7. Register custom post types and taxonomies without code.
8. Export field groups as JSON or PHP, import them on another site, and keep them in sync with Local JSON.

== Upgrade Notice ==

= 2.1.0 =
Two template functions were renamed: fieldengine_the_field() is now fieldengine_the(), and fieldengine_format_field() is now fieldengine_format(). The old names no longer work, so update your theme before upgrading.

= 2.0.2 =
Readme formatting fix only.

= 2.0.1 =
Readme formatting fix only.

= 2.0.0 =
Breaking change: old tfeng function, hook, shortcode and CSS names are gone. Update your theme first and back up the database.

== Changelog ==

= 2.1.0 =
* New: Elementor dynamic tags (Elementor 3.5 or later). A "The Field Engine" group adds Text, URL, Number, Color, Image, File, Gallery and Date Time tags. Pick a field from a list grouped by field group, then read it from the current page, an options page or a specific post.
* New: inside a taxonomy loop, a field that lives on terms is read from the term being looped over.
* Text fields set to the Password input type are never offered to Elementor and never printed by it.
* Breaking change: fieldengine_the_field() is now fieldengine_the(), and fieldengine_format_field() is now fieldengine_format(). The old names no longer work.
* New: a one-time notice asks for a review on WordPress.org seven days after the plugin is first used. It shows only to administrators, on the plugin's own screens, the Dashboard and the Plugins page. "Leave a review" or "Dismiss" ends it for good.
* Fixed: Carbon Fields logged "Could not find DOM element for container" in the Elementor editor.

= 2.0.2 =
* Readme: fixed the code examples so they display correctly.

= 2.0.1 =
* Readme: code examples now display as formatted code, and the documentation link is clickable.

= 2.0.0 =
* Major release: every name, file and CSS class now uses the fieldengine prefix.
* HTML Block is now a box where editors type HTML, printed as HTML on your site. Blocks that already had fixed content keep showing it.
* Template functions, hooks and the shortcode now use the fieldengine_ prefix, and the field getter is now fieldengine_get().
* Breaking change: the old function, hook and shortcode names no longer work. Update theme code before upgrading. Saved field groups and settings are moved to the new names automatically.
* Range fields have a number box beside the slider.
* Hidden fields can have a default value.

= 1.0.1 =
* Removed the plugin details override and development files to meet WordPress.org guidelines.
* Tested up to WordPress 7.2.

= 1.0.0 =
* First release.

== Credits and licences ==

The Field Engine is free software released under the GNU General Public License version 2 or (at your option) any later version. The full licence text is in `license.txt`.

It bundles the following third-party libraries. Their licence notices are kept in the bundled files.

* **Carbon Fields** 3.6.11 by htmlburger: https://github.com/htmlburger/carbon-fields. Licence: GNU GPL version 2 or later, as stated in its licence notice (`vendor/htmlburger/carbon-fields/license.txt`); its package metadata lists GPL-2.0-only. Either way it is compatible with this plugin's GPL-2.0-or-later licence, and the plugin as distributed can always be used under GPL version 2.
* **Vue** 3.5.13. Copyright (c) 2018-present, Yuxi (Evan) You and Vue contributors. https://vuejs.org. Licence: MIT (`assets/js/vendor/vue.LICENSE.txt`).
* **SortableJS** 1.15.7. Copyright (c) 2019 All contributors to Sortable. https://github.com/SortableJS/Sortable. Licence: MIT (`assets/js/vendor/Sortable.LICENSE.txt`).
* **Font Awesome Free** 6.7.2 by Fonticons, Inc. https://fontawesome.com. Used for the Icon Picker. Licences: icons CC BY 4.0, fonts SIL OFL 1.1, code MIT (`assets/vendor/fontawesome/LICENSE.txt`). Font Awesome states that its Free licence is GPL friendly. Only the stylesheet and the three web fonts the free set uses are included.

The MIT licence is compatible with the GPL.

= Upstream source repositories =

The bundled JavaScript in `assets/js/vendor/`, the Carbon Fields assets and the Font Awesome files in `assets/vendor/fontawesome/` are built files. The icon lists in `assets/data/` are generated from Font Awesome's icon metadata and WordPress's Dashicons stylesheet. Their human-readable source is available here:

* Vue: https://github.com/vuejs/core
* SortableJS: https://github.com/SortableJS/Sortable
* Carbon Fields: https://github.com/htmlburger/carbon-fields
* Font Awesome: https://github.com/FortAwesome/Font-Awesome
