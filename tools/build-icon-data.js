/**
 * Builds the icon data the Icon Picker uses. Development only: tools/ is not part of the release.
 *
 *   node tools/build-icon-data.js <path to @fortawesome/fontawesome-free> <path to wp-includes/css/dashicons.min.css>
 *
 * Writes:
 *   assets/data/icons-fontawesome.json   [name, label, styles ("s" solid, "r" regular, "b" brands), search terms]
 *   assets/data/icons-dashicons.json     [slug, label]
 *   assets/vendor/fontawesome/           the stylesheet, the three web fonts the free set uses, and its licence
 */
const fs = require('fs');
const path = require('path');

const [faDir, dashCss] = process.argv.slice(2);
if (!faDir || !dashCss) {
	console.error('usage: node tools/build-icon-data.js <fontawesome-free dir> <dashicons.min.css>');
	process.exit(1);
}
const root = path.join(__dirname, '..');
const out = (...p) => path.join(root, ...p);
fs.mkdirSync(out('assets', 'data'), { recursive: true });

// ---- Font Awesome Free: which icons exist in which style (the svgs folders are the free set) ----
const styles = { s: 'solid', r: 'regular', b: 'brands' };
const flags = {};
for (const [flag, style] of Object.entries(styles)) {
	for (const file of fs.readdirSync(path.join(faDir, 'svgs', style))) {
		if (!file.endsWith('.svg')) continue;
		const name = file.slice(0, -4);
		flags[name] = (flags[name] || '') + flag;
	}
}

// ---- Labels and search terms from the metadata (plain YAML, read without a parser) ----
const unquote = (v) => {
	v = v.trim();
	if (v.startsWith("'") && v.endsWith("'")) return v.slice(1, -1).replace(/''/g, "'");
	if (v.startsWith('"') && v.endsWith('"')) return v.slice(1, -1);
	return v;
};
const meta = {};
let current = null;
let inTerms = false;
for (const line of fs.readFileSync(path.join(faDir, 'metadata', 'icons.yml'), 'utf8').split(/\r?\n/)) {
	const top = /^(?:'([^']+)'|"([^"]+)"|([^\s:'"-][^:]*)):\s*$/.exec(line);
	if (top) {
		current = top[1] || top[2] || top[3];
		meta[current] = { label: current, terms: [] };
		inTerms = false;
		continue;
	}
	if (!current) continue;
	let m;
	if ((m = /^ {2}label:\s*(.*)$/.exec(line))) {
		meta[current].label = unquote(m[1]);
		inTerms = false;
	} else if (/^ {4}terms:\s*$/.test(line)) {
		inTerms = true;
	} else if (inTerms && (m = /^ {6}-\s*(.*)$/.exec(line))) {
		meta[current].terms.push(unquote(m[1]));
	} else if (/^ {2}\S/.test(line) || /^ {4}\S/.test(line)) {
		inTerms = inTerms && /^ {6}-/.test(line);
	}
}

const fa = Object.keys(flags).sort().map((name) => {
	const info = meta[name] || { label: name, terms: [] };
	const have = (name + ' ' + info.label).toLowerCase();
	const terms = Array.from(new Set(info.terms.map((t) => String(t).toLowerCase()))).filter((t) => !have.includes(t));
	return [name, info.label, flags[name], terms.join(' ')];
});
fs.writeFileSync(out('assets', 'data', 'icons-fontawesome.json'), JSON.stringify(fa));

// ---- Dashicons: every class the stylesheet defines ----
const css = fs.readFileSync(dashCss, 'utf8');
const slugs = Array.from(new Set(Array.from(css.matchAll(/\.dashicons-([a-z0-9-]+):before/g), (m) => m[1]))).filter((s) => s !== 'before').sort();
const label = (s) => s.split('-').map((w) => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
fs.writeFileSync(out('assets', 'data', 'icons-dashicons.json'), JSON.stringify(slugs.map((s) => [s, label(s)])));

// ---- Font Awesome files the picker loads ----
const dest = out('assets', 'vendor', 'fontawesome');
fs.mkdirSync(path.join(dest, 'css'), { recursive: true });
fs.mkdirSync(path.join(dest, 'webfonts'), { recursive: true });
fs.copyFileSync(path.join(faDir, 'css', 'all.min.css'), path.join(dest, 'css', 'all.min.css'));
for (const f of ['fa-solid-900.woff2', 'fa-regular-400.woff2', 'fa-brands-400.woff2', 'fa-v4compatibility.woff2']) {
	fs.copyFileSync(path.join(faDir, 'webfonts', f), path.join(dest, 'webfonts', f));
}
fs.copyFileSync(path.join(faDir, 'LICENSE.txt'), path.join(dest, 'LICENSE.txt'));

console.log('Font Awesome icons:', fa.length, '| with search terms:', fa.filter((r) => r[3]).length, '| missing metadata:', fa.filter((r) => !meta[r[0]]).length);
console.log('Dashicons:', slugs.length);
