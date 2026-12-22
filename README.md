# TFE – The Field Engine

A **visual field builder** for WordPress, powered by [Carbon Fields](https://github.com/htmlburger/carbon-fields).
Create field groups from the admin with a drag-and-drop interface — no PHP required. Behind the scenes every
group is registered as a real Carbon Fields container, so you get Carbon Fields' editing UI, storage and
`carbon_get_*()` functions. There are 38 field types, all free.

[Install from WordPress.org](https://wordpress.org/plugins/tfe-the-field-engine/) · [Documentation](https://www.suposatech.com/plugins/tfe-the-field-engine)

## Requirements

* WordPress 5.8+
* PHP 7.4+ (tested on PHP 8.3 / WordPress 7.1)

## Install

1. Copy the `tfe-the-field-engine` folder into `wp-content/plugins/` (it already contains `vendor/` with Carbon Fields 3.6).
2. Activate **TFE – The Field Engine**.
3. A new **The Field Engine** menu appears in the admin.

If you cloned without `vendor/`, run `composer install --no-dev` inside the plugin folder.

## Building a field group

**The Field Engine → Add New Field Group**

1. Give the group a title.
2. **Fields** — click **+ Add field**, pick a type (searchable; press Enter to take the highlighted one). Each field has:
   * *General*: label, name (auto-generated from the label), type, default value, instructions, required
   * *Options*: everything type-specific (choices, formats, min/max, allowed file types…)
   * *Appearance*: width %, CSS classes, REST API visibility
   * *Conditional logic*: show the field only when sibling fields match
3. Drag fields by the handle to reorder — also **into and out of** repeaters. Duplicate / delete / move up-down buttons are on each row.
4. **Location** — choose what the group attaches to, then add rules (`rule AND rule` inside a group, `— or —` between groups).
5. **Settings** — active toggle, box position/priority (posts), tab layout.
6. **Publish**. The fields are live immediately.

### Field types

| Basic | Choice | Content | Date & Time | Advanced | Relational | Layout |
|---|---|---|---|---|---|---|
| Text (email, URL, number…) | Checkbox | Image | Date | Color | Post Object | Repeater / Layouts |
| Text Area | True / False | File | Time | Google Map | Page Link | Group |
| Rich Text | Button Group | Media Gallery | Date & Time | Sidebar | User | Clone |
| Range | Radio | Link | | | Taxonomy | Tab |
| Hidden | Select | oEmbed | | | Relationship | |
| HTML Block | Multi Select | | | | | |
| Message | Checkbox Set | | | | | |
| Separator | Radio Image | | | | | |
| Accordion | Icon Picker | | | | | |

*Prepend* and *Append* on a Text field show a label before or after the input in the editor (for example `$` or `kg`); it is not saved with the value.

*Email*, *URL*, *Number* and *Password* are shortcuts in the "Choose a field type" window: each adds an ordinary Text
field with that input type already set (a saved field is still a Text field).

*Repeater / Layouts* maps to Carbon Fields' `complex` field: one layout behaves like a repeater, several layouts
give you flexible content. They nest as deep as you like. *Tab* fields split the box (or options page) into tabs.

### Where groups can appear

Posts / pages / custom post types (rules: post type, page template, post format, taxonomy term, post ID, parent,
ancestor, depth, logged-in role) · taxonomy terms · users · comments · menu items · **options pages**
(menu title, slug, parent menu or top-level, icon, position, capability).

## Using the values

```php
// Current post / term / user — or an options page, auto-detected from where the field lives
$subtitle = fieldengine_get( 'subtitle' );

fieldengine_get( 'subtitle', 42 );        // post 42
fieldengine_get( 'footer_text', 'option' ); // options page
fieldengine_get( 'color', 'term_7' );     // term 7   (also user_3, comment_9, menu_item_5)

fieldengine_the( 'subtitle' );            // echo, escaped according to the field type

// Repeaters come back as arrays:
foreach ( (array) fieldengine_get( 'speakers' ) as $row ) {
	echo esc_html( $row['speaker_name'] );
}
```

Shortcode: `[fieldengine_field name="subtitle" source="option"]`

### Elementor dynamic tags

With Elementor 3.5+ active, a **The Field Engine** group appears in every dynamic tag menu. Pick a field, then choose where
to read it: the current page, an options page, or a specific post ID.

| Tag | For controls that take | Field types offered |
|---|---|---|
| Text | text, headings, editors, the HTML widget, post-meta controls | text, textarea, HTML |
| URL | link and URL controls | text, link, page link, file, image, oEmbed, post object, taxonomy, user |
| Number | number and post-meta controls | text, range, hidden, select, radio |
| Color | color controls | color, text |
| Image | image controls | image |
| File | media controls (audio, video) | file |
| Gallery | gallery controls | media gallery |
| Date Time | date-time controls (a countdown's due date) | date, time, date & time |

- Fields are listed under their field group. Inside a taxonomy loop, a field that lives on terms is read from the term being looped over.
- The Text tag prints a Text, Textarea or HTML field. A textarea keeps its line breaks and an HTML field has scripts removed.
- In the URL tag an Email-type text field becomes a `mailto:` link, a Phone-type one a `tel:` link,
  and a post object, taxonomy or user becomes the address of that post, term or author page.
- Date Time gives `Y-m-d H:i:s` in the site timezone. A date alone is midnight; a time alone is today.
- Text, URL and Number use Elementor's own **Fallback** (Advanced tab). Image, File, Color and Date Time have a Fallback control of their own.
- A text field set to the **Password** input type is never offered to a tag and never read by one, so a page built in Elementor cannot print it.

Values are read with `fieldengine_get()`, so what you see matches the template functions. A specific post is only read when
a visitor could already read it, as with the shortcode.

### What each field returns

`fieldengine_get()` returns the stored value, shaped by the field type; `fieldengine_the()` / `fieldengine_format()` return a string
that is safe to print. Text, textarea, select, radio, color and range fields return a plain string. Fields whose
value is not a plain string include:

| Field | `fieldengine_get()` returns | `fieldengine_the()` prints |
|---|---|---|
| True / False | `true` / `false` | Yes / No |
| Date / Time / Date & Time | string as stored — `2026-10-25`, or `20261025` when a Date's **Stored as** is Ymd; `15:45:00`; `2026-10-25 15:45:00` | the stored value, or the field's **Print format** (PHP date format, e.g. `F j, Y`) in the site timezone |
| Message | nothing: it only shows a note in the editor | nothing |
| oEmbed | the pasted **URL** | the embed HTML, at the field's **Embed width / height** if set (or call `wp_oembed_get()` yourself) |
| Relationship | list of `{ value, type, subtype, id }`; `type` is `post`/`term`/`user`/`comment`; `id` is a string | nothing |
| Google Map | `{ lat, lng, zoom, address, value }`; `lat` / `lng` are floats, `zoom` an integer, `value` the string `lat,lng` | nothing |
| Image / File | the attachment ID (or URL, per **Store as**); with **Return format: Array**, `{ id, url, filename, title, alt, caption, description, mime_type, width, height, sizes }` — `null` when empty | the image, or a link for a file |
| Icon Picker | the icon's class(es): `dashicons-admin-home` or `fa-solid fa-house` (load the matching stylesheet if you print it yourself) | the icon, as `<span class="…" aria-hidden="true"></span>`, with its stylesheet loaded on that page |
| Link | `{ url, title, target }`, or just the URL (field setting) | a link |
| Post object / Page link / User / Taxonomy | ID, object, or list (field settings); Page link returns the URL | a link or name |
| Repeater / Flexible content / Group | list of rows (a group is one row); flexible rows carry `_type` | nothing |

```php
foreach ( (array) fieldengine_get( 'related' ) as $item ) {
	echo esc_html( get_the_title( (int) $item['id'] ) );   // cast: ids come back as strings
}

$map = fieldengine_get( 'office' );
$lat = $map ? $map['lat'] : 0;
```

Everything Carbon Fields offers also works: `carbon_get_post_meta( $id, 'name' )`,
`carbon_get_theme_option( 'name' )`, `carbon_get_term_meta()`, `carbon_get_user_meta()` …
Each field panel shows the exact snippet to copy.

## Tools & Settings

**The Field Engine → Tools & Settings**

* **Export** field groups as JSON, or as PHP that registers them from code.
* **Import** a JSON file. A group whose key already exists is skipped unless you choose to replace it.
* **Local JSON:** every saved group is also written to `wp-content/uploads/tfe-the-field-engine/json`; sync those files from the same screen.
* **Google Maps API key** for the Map field.

Also in **The Field Engine** menu:

* **Options Pages:** create pages for site-wide settings.
* **Post Types** and **Taxonomies:** register your own without code.

To copy a group, use **Duplicate** in the field group list.

## Notes & limits

* Changing a field's **name** after data has been saved detaches that data (the builder warns you). Deactivating
  or deleting a group never deletes stored values.
* Field names must be unique per level and cannot start with `_` or `-`; inside repeaters `value` and `_type` are reserved by Carbon Fields.
* A *post* group with no location rule is shown nowhere.
* If another plugin or your theme already loads Carbon Fields, that copy is used.
* Stored configuration is data only — nothing a user types in the builder is ever executed as PHP.

## Structure

```
tfe-the-field-engine.php             bootstrap
includes/
  class-fieldengine-field-types.php      single schema driving the UI, sanitizer and mapping
  class-fieldengine-location.php         container types & location rules
  class-fieldengine-sanitizer.php        validates every config (builder + import)
  class-fieldengine-registry.php         storage (post meta JSON) + compiled option cache
  class-fieldengine-registrar.php        config -> Carbon Fields containers/fields
  class-fieldengine-admin.php            post type, edit screen, list table, duplicate
  class-fieldengine-tools.php            settings, export, import
  functions.php                  fieldengine_get() & friends, shortcode
assets/js/app.js                 the builder (Vue 3 + SortableJS, bundled — no CDN)
assets/css/admin.css
```

### Adding a field type

Add an entry to `FIELDENGINE_Field_Types::all()` (label, category, settings schema — the UI form is generated from it) and a
`case` in `FIELDENGINE_Registrar::build_field()` mapping it to Carbon Fields calls.

## Licences

Plugin: GPL-2.0-or-later (see `license.txt`). Bundled, each with its licence notice kept in place:

* Carbon Fields 3.6.11: GPL v2 or later per its licence notice (package metadata says GPL-2.0-only); compatible either way.
* Vue 3.5.13: MIT, `assets/js/vendor/vue.LICENSE.txt`.
* SortableJS 1.15.7: MIT, `assets/js/vendor/Sortable.LICENSE.txt`.

Full credits are in `readme.txt`. The Field Engine is not affiliated with the Carbon Fields project.
