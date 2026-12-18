# TFE – The Field Engine — Features & Progress

Author: Abhijit Goswami · Version 1.0.0 · Last updated: 2026-10-26

A visual field builder for WordPress, powered by Carbon Fields 3.6 (bundled via Composer).
Field groups are stored as JSON and registered at runtime as real Carbon Fields containers.

## Status summary

| Area | Status |
|---|---|
| Core plugin (storage, registrar, sanitizer) | Done, tested |
| Drag-and-drop builder UI | Done, tested |
| Location rules & container types | Done, tested (post/page, options page); others registered OK |
| Front-end helper functions | Done, renamed to `*_sfield` (renamed code not re-run in browser) |
| Import / Export / Duplicate | Done, tested |
| Admin chrome (top bar, logo, white title strip) | Done, list + edit screens checked |
| Empty-state card, Tools & Settings restyle | Built, not visually re-checked |

## Features

### Builder UI
- Searchable field-type picker (Enter takes the best match; exact label ranks first)
- Drag-and-drop reorder, including into/out of repeaters; move up/down, duplicate, two-step delete
- Per-field tabs: General · Options · Appearance (width, CSS classes, REST) · Conditional logic
- Auto-generated field names, rename warning for saved fields, reserved-name checks
- Bulk choice editor (`value : Label`), image choices with media picker
- Inline validation, save blocked with a summary banner, errors hidden on pristine fields
- Copy-ready usage snippet on each field

### Field types (24 + Tab)
Text (email/URL/number…), Text Area, Rich Text, Hidden, HTML Block, Separator, Checkbox, Radio, Select,
Multi Select, Checkbox Set, Radio Image, Image, File, Media Gallery, oEmbed, Date, Time, Date & Time,
Color, Google Map, Relationship, Sidebar, Repeater/Layouts (nestable, one layout = repeater, many = flexible), Tab.

### Location / containers
Posts/pages/CPTs (post type, template, format, term, ID, parent, ancestor, depth, user role) ·
taxonomy terms · users · comments · menu items · options pages (title, slug, parent, icon, position, capability).
Rules: AND within a set, OR between sets.

### Front-end API
`fieldengine_get()`, `fieldengine_the_field()`, `fieldengine_format_field()`, `fieldengine_resolve_source()` (each guarded by `function_exists`),
shortcode `[fieldengine_field name="" source=""]`. Sources: current object (auto), post ID, `option`, `term_N`, `user_N`, `comment_N`, `menu_item_N`.
Carbon Fields' own `carbon_get_*()` also works.

### Tools
Google Maps API key setting · JSON export/import · duplicate group · list table with location summary, field count, status.

### Security
All configs sanitized on save and import (whitelisted types/keys, kses on HTML). Callable-string risks in Carbon Fields
neutralised (closures for templates/HTML; callable-shaped option arrays rejected). Nothing stored is executed. Admin-only (`manage_options`).

## Fixes made during testing
- Carbon Fields asset 404s when plugin is symlinked → asset URL pinned from plugin URL
- Type picker ranking ("image" picked Radio Image) → scored search
- Header bar overflow on narrow cards → container-query layout
- Premature red errors on new fields → shown only after interaction/save attempt
- Admin layout: full-bleed bar, white title strip, button alignment

## Verified (WordPress 7.1, PHP 8.3, SQLite test site)
Build group via UI → fields on post editor → values saved → read back incl. repeater rows; conditional logic live;
options page with tabs; kitchen-sink group with every type renders; hostile import sanitized; duplicate/export/import; no plugin errors in debug log.

## Not tested / known gaps
- MySQL, PHP 7.4, WordPress < 7.1
- Google Map field (needs API key), media picker, real radio-image URLs
- Visual check of term/user/comment/menu-item screens (registration verified only)
- Tools & Settings page and empty-state card after restyle
- Two active groups using the same field name on the same object share data (no warning yet)
- Code prefix is `fieldengine_` / `FIELDENGINE_`; stored names use it too (post type `fieldengine_group`); `includes/migrate.php` moves data saved by 1.0.1
- Not a git repository; nothing committed

## Ideas / next
Duplicate-name warning across groups · PHP-code export · field-group ordering · more rule types · translations.

## Files
`tfe-the-field-engine.php`, `includes/` (field types, location, sanitizer, registry, registrar, admin, tools, functions),
`assets/js/app.js` (Vue 3 + SortableJS), `assets/css/admin.css`, `assets/img/logo.png`, `uninstall.php`, `README.md`, this file.

## 2026-10-27: Additions (built, lint-checked, builder UI checked; not saved end-to-end)
- **Field types:** Range, True / False (toggle), Button Group, Link, Group (one set of sub fields), Post Object, Page Link, User,
  Taxonomy (new "Relational" category), Clone (reuses another group's fields, optional name prefix). Built on Carbon types
  (`carbon` key in the type schema); `fieldengine_get()` normalises them (bool, link array/URL, group row, IDs/objects/URLs).
  Toggle and button-group looks come from `assets/css/fields.css`.
- **Group settings:** Order No. (`menu_order`, sorts registration) and Hide on screen (post editor supports / meta boxes
  for post types named in "Post Type is equal to" rules), see `class-fieldengine-screen.php`.
- **Options pages:** The Field Engine → Options Pages creates pages under one "Theme Options" menu; groups attach with the
  rule "Options Page is equal to …"; groups sharing a page are merged into tabs (`class-fieldengine-options-pages.php`).
- **Local JSON:** a `fieldengine-json` folder in the theme receives `{key}.json` on save; Tools lists newer/new files to sync
  (`class-fieldengine-local-json.php`).
- **PHP export:** Tools → Export as PHP writes `fieldengine_add_local_group()` calls; the API registers groups from code.
- **Post Types & Taxonomies:** The Field Engine → Post Types / Taxonomies register custom post types and taxonomies without
  code (labels generated from singular/plural, supports, archive, REST, menu icon/position, URL slug, active switch).
  Stored in the `fieldengine_post_types` / `fieldengine_taxonomies` options, registered on `init` (priority 5), rewrite rules flushed once
  after a change (`class-fieldengine-content-types.php`). Tested: create → registered with menu, admin column and location-rule
  option → delete.
