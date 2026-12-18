/**
 * Builds assets/css/icons.css: one outline icon set for the whole plugin.
 *
 * Each icon is a 24×24 stroke drawing used as a CSS mask, so `.fieldengine-i.fieldengine-i--name` takes the text
 * colour of wherever it sits and works the same in PHP-rendered screens and the Vue builder.
 *
 *   node tools/build-icons.js
 */
const fs = require('fs');
const path = require('path');

const I = {
	// --- interface
	plus: '<path d="M12 5v14M5 12h14"/>',
	x: '<path d="M18 6 6 18M6 6l12 12"/>',
	minus: '<path d="M5 12h14"/>',
	check: '<path d="m5 12 5 5L20 7"/>',
	trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/>',
	'chevron-down': '<path d="m6 9 6 6 6-6"/>',
	'chevron-up': '<path d="m6 15 6-6 6 6"/>',
	'chevron-right': '<path d="m9 6 6 6-6 6"/>',
	'chevron-left': '<path d="m15 6-6 6 6 6"/>',
	'arrow-up': '<path d="M12 19V5M5 12l7-7 7 7"/>',
	'arrow-down': '<path d="M12 5v14M5 12l7 7 7-7"/>',
	grip: '<circle cx="9" cy="6" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="18" r="1"/>',
	alert: '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4M12 17h.01"/>',
	help: '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17h.01"/>',
	info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
	settings: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
	sliders: '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
	layers: '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
	list: '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
	key: '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M17 6l3 3M14 9l2 2"/>',
	pin: '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
	tools: '<path d="M14.7 6.3a4 4 0 0 0-5.3 5.3L3 18l3 3 6.4-6.4a4 4 0 0 0 5.3-5.3l-2.6 2.6-2.4-.6-.6-2.4 2.6-2.6Z"/>',
	download: '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
	upload: '<path d="M12 20V9M7 14l5-5 5 5M5 4h14"/>',
	sync: '<path d="M20 11a8 8 0 0 0-14.3-4.9L4 8M4 4v4h4M4 13a8 8 0 0 0 14.3 4.9L20 16M20 20v-4h-4"/>',
	external: '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
	edit: '<path d="M4 20h4L19 9l-4-4L4 16v4ZM14 6l4 4"/>',
	search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
	folder: '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>',
	window: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M7 6.5h.01M10 6.5h.01"/>',
	globe: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
	shield: '<path d="M12 3 5 6v6c0 4.4 3 7.6 7 9 4-1.4 7-4.6 7-9V6l-7-3Z"/>',
	box: '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/>',
	blocks: '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="8" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/><rect x="13" y="13" width="8" height="8" rx="1.5"/>',
	menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
	comment: '<path d="M4 5h16v11H9l-5 4V5Z"/>',
	page: '<path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4"/>',

	// --- field types
	'type-text': '<path d="M5 6V4h14v2M12 4v16M9 20h6"/>',
	'type-textarea': '<path d="M4 6h16M4 10h16M4 14h16M4 18h10"/>',
	'type-rich': '<path d="M7 5h6a3.5 3.5 0 0 1 0 7H7V5ZM7 12h7a3.5 3.5 0 0 1 0 7H7v-7Z"/>',
	'type-range': '<path d="M4 12h16"/><circle cx="14" cy="12" r="3"/><path d="M4 8v8M20 8v8"/>',
	'type-hidden': '<path d="M3 3l18 18M10.6 6.1A9.6 9.6 0 0 1 12 6c5 0 9 6 9 6a17 17 0 0 1-2.7 3.3M6.3 7.3C4.2 8.8 3 12 3 12s4 6 9 6c1.4 0 2.7-.4 3.8-1"/><path d="M9.9 10a3 3 0 0 0 4.1 4.1"/>',
	'type-code': '<path d="m9 8-5 4 5 4M15 8l5 4-5 4M13.5 5l-3 14"/>',
	'type-separator': '<path d="M4 12h16M8 7h8M8 17h8"/>',
	'type-checkbox': '<rect x="4" y="4" width="16" height="16" rx="3"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
	'type-toggle': '<rect x="2" y="7" width="20" height="10" rx="5"/><circle cx="16" cy="12" r="3"/>',
	'type-buttons': '<rect x="2" y="7" width="20" height="10" rx="2"/><path d="M9 7v10M15 7v10"/>',
	'type-radio': '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/>',
	'type-select': '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="m14 11 2 2 2-2"/>',
	'type-multiselect': '<path d="M10 6h10M10 12h10M10 18h10"/><path d="m3.5 6 1.5 1.5L7.5 5M3.5 12l1.5 1.5L7.5 11"/><circle cx="5.5" cy="18" r="1.5"/>',
	'type-set': '<rect x="3" y="4" width="7" height="7" rx="1.5"/><rect x="3" y="13" width="7" height="7" rx="1.5"/><path d="M14 7.5h7M14 16.5h7M5 7.5l1.2 1.2L8.5 6.5"/>',
	'type-image': '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
	'type-radio-image': '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="m21 16-5-5-9 9"/><circle cx="8.5" cy="9.5" r="2.5"/><circle cx="8.5" cy="9.5" r=".5"/>',
	'type-file': '<path d="M14 3H6v18h12V7l-4-4Z"/><path d="M14 3v4h4M9 13h6M9 17h4"/>',
	'type-gallery': '<rect x="7" y="3" width="14" height="14" rx="2"/><path d="M3 7v12a2 2 0 0 0 2 2h12"/><path d="m21 13-4-4-6 6"/>',
	'type-link': '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
	'type-embed': '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9 5 3-5 3V9Z"/>',
	'type-date': '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
	'type-time': '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
	'type-datetime': '<path d="M11 21H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4M3 10h18M8 3v4M16 3v4"/><circle cx="17" cy="17" r="4"/><path d="M17 15.5V17l1 1"/>',
	'type-color': '<path d="M12 21a9 9 0 1 1 9-9c0 2-1.5 3-3 3h-2a2 2 0 0 0-1.6 3.2c.7 1 .3 2.8-2.4 2.8Z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10" cy="7" r="1"/><circle cx="15" cy="7.5" r="1"/>',
	'type-map': '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2ZM9 4v14M15 6v14"/>',
	'type-post': '<path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
	'type-pagelink': '<path d="M6 3h8l4 4v6M6 3v18h6"/><path d="M14 3v4h4"/><path d="M15 21a2.5 2.5 0 0 1 0-5h1M19 16a2.5 2.5 0 0 1 0 5h-1M16 18.5h2"/>',
	'type-user': '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
	'type-taxonomy': '<path d="M3 12V4h8l10 10-8 8L3 12Z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
	'type-relationship': '<circle cx="6" cy="6" r="3"/><circle cx="18" cy="18" r="3"/><circle cx="18" cy="6" r="3"/><path d="M9 6h6M6 9v3a6 6 0 0 0 6 6h3"/>',
	'type-sidebar': '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M15 4v16"/>',
	'type-repeater': '<path d="M17 2l3 3-3 3"/><path d="M4 11V9a4 4 0 0 1 4-4h12M7 22l-3-3 3-3"/><path d="M20 13v2a4 4 0 0 1-4 4H4"/>',
	'type-group': '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/>',
	'type-clone': '<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>',
	'type-tab': '<path d="M3 9V6a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9Z"/><path d="M3 9h18"/>'
};

const head = `/*
 * The Field Engine icon set (generated by tools/build-icons.js; edit that file, not this one).
 * Usage: <span class="fieldengine-i fieldengine-i--plus" aria-hidden="true"></span>. The icon takes the text colour.
 */
.fieldengine-i {
	display: inline-block;
	flex: none;
	width: 20px;
	height: 20px;
	background-color: currentColor;
	vertical-align: middle;
	-webkit-mask: var(--fieldengine-i) center / contain no-repeat;
	mask: var(--fieldengine-i) center / contain no-repeat;
}
.fieldengine-i--sm { width: 16px; height: 16px; }
.fieldengine-i--lg { width: 24px; height: 24px; }
`;

let css = head;
for (const [name, body] of Object.entries(I)) {
	const svg = `<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'>${body.replace(/"/g, "'")}</svg>`;
	const uri = 'data:image/svg+xml,' + encodeURIComponent(svg).replace(/%20/g, ' ').replace(/%3D/g, '=').replace(/%3A/g, ':').replace(/%2F/g, '/').replace(/%2C/g, ',').replace(/'/g, '%27');
	css += `.fieldengine-i--${name} { --fieldengine-i: url("${uri}"); }\n`;
}
fs.writeFileSync(path.join(__dirname, '..', 'assets', 'css', 'icons.css'), css);
console.log(Object.keys(I).length + ' icons written');
