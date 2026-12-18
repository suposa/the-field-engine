/**
 * The Field Engine — field group editor.
 *
 * A Vue 3 app (global build, runtime templates) mounted into #fieldengine-app on the field group edit
 * screen. The whole group is one reactive state object; on submit it is serialised into the
 * hidden #fieldengine-config input and sanitised again on the server.
 */
(function () {
	'use strict';

	if (!window.Vue || !window.FIELDENGINE) {
		return;
	}

	var Vue = window.Vue;
	var createApp = Vue.createApp;
	var reactive = Vue.reactive;
	var nextTick = Vue.nextTick;

	var D = window.FIELDENGINE;
	var TYPES = D.types;
	// Entries of the field type window that make a Text field with its input type preset (Email, URL, Number, Password).
	var SHORTCUTS = D.shortcuts || {};
	var PARAMS = D.params;
	var CONTAINERS = D.containers;

	var NAME_RE = /^[a-z0-9][a-z0-9_-]*$/;
	var WP_RESERVED = ['edit_lock', 'edit_last', 'thumbnail_id', 'wp_page_template', 'wp_trash_meta_status', 'wp_trash_meta_time', 'wp_old_slug', 'pingme', 'encloseme', 'wp_attached_file', 'wp_attachment_metadata', 'wp_desired_post_slug'];
	var OPERATORS = [
		['=', 'is equal to'],
		['!=', 'is not equal to'],
		['>', 'is greater than'],
		['>=', 'is greater than or equal to'],
		['<', 'is less than'],
		['<=', 'is less than or equal to'],
		['IN', 'is any of (comma separated)'],
		['NOT IN', 'is none of (comma separated)'],
		['INCLUDES', 'contains'],
		['EXCLUDES', 'does not contain']
	];

	/* ------------------------------------------------------------------ helpers */

	var uidCounter = 0;
	function uid() {
		uidCounter += 1;
		return 'u' + uidCounter + Math.random().toString(36).slice(2, 6);
	}
	function isObj(v) {
		return v !== null && typeof v === 'object' && !Array.isArray(v);
	}
	function asObj(v) {
		return isObj(v) ? v : {};
	}
	function asArr(v) {
		return Array.isArray(v) ? v : isObj(v) ? Object.keys(v).map(function (k) { return v[k]; }) : [];
	}
	function clone(v) {
		return JSON.parse(JSON.stringify(v));
	}
	function slugify(s) {
		return String(s).toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
	}
	function cleanName(s) {
		return String(s).toLowerCase().replace(/\s+/g, '_').replace(/[^a-z0-9_-]/g, '');
	}
	function isEmpty(v) {
		return v === undefined || v === null || String(v).trim() === '';
	}

	/* ------------------------------------------------------------------ model */

	function defaultValueFor(kind) {
		if (kind === 'bool') return false;
		if (kind === 'choices') return [];
		return '';
	}

	function defaultSettings(type) {
		var s = {};
		(TYPES[type].settings || []).forEach(function (def) {
			if (def.type === 'checkbox') {
				s[def.key] = !!def.default;
			} else if (def.type === 'choices') {
				s[def.key] = def.image ? [] : [
					{ value: 'option_1', label: 'Option 1', _auto: false },
					{ value: 'option_2', label: 'Option 2', _auto: false }
				];
			} else if (def.type === 'checks') {
				s[def.key] = def.default ? def.default.slice() : [];
			} else {
				s[def.key] = def.default !== undefined ? def.default : '';
			}
		});
		return s;
	}

	function newGroup(name, label) {
		return { id: uid(), name: name || 'row', label: label || 'Row', header_template: '', fields: [], _open: true, _nameTouched: false };
	}

	function newField(type) {
		if (SHORTCUTS[type]) {
			var made = newField(SHORTCUTS[type].base);
			Object.assign(made.settings, SHORTCUTS[type].preset);
			return made;
		}
		var t = TYPES[type];
		var f = {
			id: uid(),
			type: type,
			label: type === 'tab' ? 'New tab' : '',
			name: '',
			help_text: '',
			required: false,
			width: 0,
			classes: '',
			default_value: defaultValueFor(t.default),
			rest: false,
			conditional: { enabled: false, relation: 'AND', rules: [] },
			settings: defaultSettings(type),
			groups: [],
			_open: true,
			_tab: 'general',
			_nameTouched: false,
			_origName: null,
			_focus: true
		};
		if (t.groups) {
			f.groups = [t.single ? newGroup('fields', 'Fields') : newGroup('row', 'Row')];
		}
		return f;
	}

	function hydrateGroup(raw) {
		return {
			id: uid(),
			name: raw.name || '',
			label: raw.label || '',
			header_template: raw.header_template || '',
			fields: asArr(raw.fields).map(hydrateField),
			_open: false,
			_nameTouched: true
		};
	}

	function hydrateField(raw) {
		var type = TYPES[raw.type] ? raw.type : 'text';
		var f = newField(type);
		var cond = asObj(raw.conditional);

		f.label = raw.label || '';
		f.name = raw.name || '';
		f.help_text = raw.help_text || '';
		f.required = !!raw.required;
		f.width = Number(raw.width) || 0;
		f.classes = raw.classes || '';
		f.rest = !!raw.rest;
		f.default_value = coerceDefault(TYPES[type].default, raw.default_value);
		f.conditional = {
			enabled: !!cond.enabled,
			relation: cond.relation === 'OR' ? 'OR' : 'AND',
			rules: asArr(cond.rules).map(function (r) {
				return { id: uid(), field: r.field || '', compare: r.compare || '=', value: r.value === undefined || r.value === null ? '' : String(r.value) };
			})
		};

		var settings = asObj(raw.settings);
		f.settings = defaultSettings(type);
		Object.keys(f.settings).forEach(function (k) {
			if (k in settings) {
				f.settings[k] = settings[k];
			}
		});
		(TYPES[type].settings || []).forEach(function (def) {
			if (def.type === 'choices') {
				f.settings[def.key] = asArr(f.settings[def.key]).map(function (r) {
					return { value: String(r.value), label: String(r.label), _auto: false };
				});
			}
			if (def.type === 'checks') {
				f.settings[def.key] = asArr(f.settings[def.key]);
			}
		});

		f.groups = TYPES[type].groups ? asArr(raw.groups).map(hydrateGroup) : [];
		f._open = false;
		f._focus = false;
		f._nameTouched = true;
		f._origName = f.name;
		return f;
	}

	function coerceDefault(kind, value) {
		if (kind === 'bool') return value === true || value === 'true' || value === 1 || value === '1';
		if (kind === 'choices') return Array.isArray(value) ? value.slice() : [];
		if (kind === 'none') return '';
		return value === undefined || value === null || typeof value === 'object' ? '' : String(value);
	}

	function cloneField(f, siblings) {
		var copy = clone(f);
		(function reid(node) {
			node.id = uid();
			node._open = true;
			node._focus = false;
			asArr(node.groups).forEach(function (g) {
				g.id = uid();
				asArr(g.fields).forEach(reid);
			});
			asArr(node.conditional && node.conditional.rules).forEach(function (r) { r.id = uid(); });
		})(copy);
		copy._origName = null;
		copy._nameTouched = true;
		if (copy.label) copy.label = copy.label + ' (copy)';
		if (TYPES[copy.type].name !== false && copy.name) {
			var base = copy.name.replace(/_copy(_\d+)?$/, '') + '_copy';
			var candidate = base;
			var n = 1;
			var taken = function (c) { return siblings.some(function (s) { return s.name === c; }); };
			while (taken(candidate)) {
				n += 1;
				candidate = base + '_' + n;
			}
			copy.name = candidate;
		}
		return copy;
	}

	// Rule groups of every location type, flattened: each one carries its own container.
	function buildSets(c) {
		var sets = [];
		function addTarget(container, location) {
			container = CONTAINERS[container] ? container : 'post_meta';
			var list = asArr(location);
			if (!list.length) {
				sets.push({ id: uid(), container: container, rules: [] });
				return;
			}
			list.forEach(function (set) {
				sets.push({
					id: uid(),
					container: container,
					rules: asArr(set).map(function (r) {
						return { id: uid(), param: r.param, operator: r.operator || '=', value: r.value === undefined || r.value === null ? '' : String(r.value) };
					})
				});
			});
		}
		addTarget(c.container, c.location);
		asArr(c.extra_targets).forEach(function (t) { addTarget(t.container, t.location); });
		return sets;
	}

	function buildState(c) {
		return reactive({
			active: c.active !== false,
			description: c.description || '',
			// The primary location type is simply that of the first rule group.
			get container() { return this.location.length ? this.location[0].container : 'post_meta'; },
			location: buildSets(c),
			block: Object.assign({ description: '', category: 'common', icon: 'block-default', mode: 'both' }, asObj(c.block)),
			options_page: Object.assign({ slug: '', menu_title: '', parent: '', custom_parent: '', icon: 'dashicons-admin-generic', position: '', capability: 'manage_options' }, asObj(c.options_page)),
			context: c.context || 'normal',
			priority: c.priority || 'high',
			tab_layout: c.tab_layout || 'horizontal',
			menu_order: Number(c.menu_order) || 0,
			hide_on_screen: asArr(c.hide_on_screen),
			fields: asArr(c.fields).map(hydrateField)
		});
	}

	function serializeField(f) {
		var settings = clone(f.settings);
		Object.keys(settings).forEach(function (k) {
			if (Array.isArray(settings[k]) && settings[k].length && isObj(settings[k][0])) {
				settings[k] = settings[k].map(function (r) { return { value: r.value, label: r.label }; });
			}
		});
		return {
			type: f.type,
			label: String(f.label).trim(),
			name: f.name,
			help_text: f.help_text,
			required: !!f.required,
			width: Number(f.width) || 0,
			classes: f.classes,
			default_value: f.default_value,
			rest: !!f.rest,
			conditional: {
				enabled: !!f.conditional.enabled,
				relation: f.conditional.relation,
				rules: f.conditional.rules.map(function (r) { return { field: r.field, compare: r.compare, value: r.value }; })
			},
			settings: settings,
			groups: f.groups.map(function (g) {
				return { name: g.name, label: g.label, header_template: g.header_template, fields: g.fields.map(serializeField) };
			})
		};
	}

	// Rule groups -> one target per location type: { container, location: OR-sets }.
	function serializeTargets(state) {
		var order = [];
		var by = {};
		state.location.forEach(function (set) {
			var c = set.container;
			if (!by[c]) {
				by[c] = { container: c, location: [], all: false };
				order.push(c);
			}
			if (set.rules.length) {
				by[c].location.push(set.rules.map(function (r) { return { param: r.param, operator: r.operator, value: r.value }; }));
			} else if (!CONTAINERS[c].rules_required) {
				by[c].all = true; // an empty rule group means "everywhere" for this location type
			}
		});
		var targets = order.map(function (c) { return { container: c, location: by[c].all ? [] : by[c].location }; });
		return targets.length ? targets : [{ container: 'post_meta', location: [] }];
	}

	function serialize(state) {
		var targets = serializeTargets(state);
		return {
			active: !!state.active,
			description: state.description,
			container: targets[0].container,
			location: targets[0].location,
			extra_targets: targets.slice(1),
			block: clone(state.block),
			options_page: clone(state.options_page),
			context: state.context,
			priority: state.priority,
			tab_layout: state.tab_layout,
			menu_order: Number(state.menu_order) || 0,
			hide_on_screen: state.hide_on_screen.slice(),
			fields: state.fields.map(serializeField)
		};
	}

	function countFields(list) {
		var n = 0;
		list.forEach(function (f) {
			if (f.type !== 'tab') n += 1;
			f.groups.forEach(function (g) { n += countFields(g.fields); });
		});
		return n;
	}

	/* ------------------------------------------------------------------ validation */

	function nameError(f, siblings, depth) {
		if (TYPES[f.type].name === false) return '';
		if (isEmpty(f.name)) return 'A field name is required.';
		if (!NAME_RE.test(f.name)) return 'Use lowercase letters, numbers, "-" and "_" only, starting with a letter or number.';
		if (siblings.some(function (s) { return s !== f && s.type !== 'tab' && s.name === f.name; })) {
			return 'Another field on this level already uses this name.';
		}
		if (depth > 0 && D.reserved.indexOf(f.name) !== -1) return '"' + f.name + '" is reserved inside repeaters.';
		if (depth === 0 && WP_RESERVED.indexOf(f.name) !== -1) return '"' + f.name + '" collides with a WordPress internal meta key.';
		return '';
	}

	function choiceList(f) {
		var def = (TYPES[f.type].settings || []).filter(function (d) { return d.type === 'choices'; })[0];
		return def ? asArr(f.settings[def.key]).filter(function (r) { return !isEmpty(r.value); }) : null;
	}

	function fieldErrors(f, siblings, depth) {
		var out = [];
		var t = TYPES[f.type];
		var ne = nameError(f, siblings, depth);

		if (isEmpty(f.label)) out.push('Label is required.');
		if (ne) out.push(ne);

		var choices = choiceList(f);
		if (choices !== null && !choices.length) out.push('Add at least one choice.');

		if (t.groups) {
			if (!f.groups.length) out.push('Add at least one layout.');
			f.groups.forEach(function (g) {
				var gname = g.label || g.name || 'layout';
				if (isEmpty(g.name) || !NAME_RE.test(g.name)) out.push('Layout "' + gname + '" needs a valid name (lowercase letters, numbers, - and _).');
				if (f.groups.some(function (o) { return o !== g && o.name === g.name; })) out.push('Layout name "' + g.name + '" is used twice.');
				if (!g.fields.length) out.push('Layout "' + gname + '" has no fields yet.');
			});
		}

		if (t.conditional !== false && f.conditional.enabled) {
			var names = siblings.filter(function (s) { return s !== f && TYPES[s.type].stores && !isEmpty(s.name); }).map(function (s) { return s.name; });
			if (!f.conditional.rules.length) out.push('Conditional logic is on but has no conditions.');
			f.conditional.rules.forEach(function (r) {
				if (isEmpty(r.field) || names.indexOf(r.field) === -1) out.push('A condition refers to a field that no longer exists on this level.');
			});
		}
		return out;
	}

	/** Walk the tree collecting { field, message, path, open[] } for every problem. */
	function collectErrors(list, depth, ancestors, path) {
		var found = [];
		list.forEach(function (f) {
			var here = path.concat(f.label || f.name || '(untitled)');
			f._validated = true;
			fieldErrors(f, list, depth).forEach(function (m) {
				found.push({ message: m, field: f, path: here.join(' › '), open: ancestors.concat([f]) });
			});
			f.groups.forEach(function (g) {
				found = found.concat(collectErrors(g.fields, depth + 1, ancestors.concat([f, g]), here.concat(g.label || g.name)));
			});
		});
		return found;
	}

	function pickImage(cb) {
		if (!window.wp || !window.wp.media) return;
		var frame = window.wp.media({ title: 'Select image', multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			cb(a.url);
		});
		frame.open();
	}

	/* ------------------------------------------------------------------ components */

	var TypePicker = {
		props: ['show', 'rootLevel'],
		emits: ['pick', 'close'],
		data: function () { return { q: '' }; },
		computed: {
			// Lower is better: exact label, label prefix, label word prefix, anywhere in label, description only.
			scores: function () {
				var q = this.q.trim().toLowerCase();
				var root = this.rootLevel;
				var scores = {};
				Object.keys(TYPES).concat(Object.keys(SHORTCUTS)).forEach(function (k) {
					var t = TYPES[k] || SHORTCUTS[k];
					if (t.rootOnly && !root) return;
					var label = t.label.toLowerCase();
					var s;
					if (!q) s = 5;
					else if (label === q) s = 0;
					else if (label.indexOf(q) === 0) s = 1;
					else if (label.indexOf(' ' + q) !== -1) s = 2;
					else if (label.indexOf(q) !== -1 || k.indexOf(q) !== -1) s = 3;
					else if ((t.desc || '').toLowerCase().indexOf(q) !== -1) s = 4;
					else return;
					scores[k] = s;
				});
				return scores;
			},
			// The type Enter will pick, only meaningful while searching.
			best: function () {
				var scores = this.scores;
				var keys = Object.keys(scores);
				if (!this.q.trim() || !keys.length) return '';
				keys.sort(function (a, b) { return scores[a] - scores[b]; });
				return keys[0];
			},
			groups: function () {
				var scores = this.scores;
				var out = [];
				Object.keys(D.categories).forEach(function (cat) {
					var types = Object.keys(scores).filter(function (k) {
						return (TYPES[k] || SHORTCUTS[k]).category === cat;
					}).sort(function (a, b) { return scores[a] - scores[b]; })
						.map(function (k) { return Object.assign({ key: k }, TYPES[k] || SHORTCUTS[k]); });
					if (types.length) out.push({ key: cat, label: D.categories[cat], types: types });
				});
				return out;
			}
		},
		watch: {
			show: function (v) {
				var self = this;
				if (v) {
					this.q = '';
					nextTick(function () { if (self.$refs.q) self.$refs.q.focus(); });
				}
			}
		},
		template: '\
<teleport to="body">\
  <div v-if="show" class="fieldengine-modal" @keydown.esc="$emit(\'close\')" @mousedown.self="$emit(\'close\')">\
    <div class="fieldengine-modal__dialog" role="dialog" aria-modal="true" aria-label="Choose a field type">\
      <div class="fieldengine-modal__head">\
        <h2>Choose a field type</h2>\
        <input ref="q" type="search" v-model="q" placeholder="Search field types…" @keydown.enter.prevent="best && $emit(\'pick\', best)" />\
        <button type="button" class="fieldengine-icon-btn" title="Close" @click="$emit(\'close\')"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--x"></span></button>\
      </div>\
      <div class="fieldengine-modal__body">\
        <p v-if="!groups.length" class="fieldengine-muted">No field type matches “{{ q }}”.</p>\
        <section v-for="g in groups" :key="g.key" class="fieldengine-typegroup">\
          <h3>{{ g.label }}</h3>\
          <div class="fieldengine-typegrid">\
            <button v-for="t in g.types" :key="t.key" type="button" class="fieldengine-typecard" :class="{ \'is-best\': t.key === best }" @click="$emit(\'pick\', t.key)">\
              <span class="fieldengine-typecard__icon"><span class="fieldengine-i" :class="\'fieldengine-i--\' + t.icon"></span></span>\
              <strong>{{ t.label }}</strong>\
              <small>{{ t.desc }}</small>\
            </button>\
          </div>\
        </section>\
      </div>\
    </div>\
  </div>\
</teleport>'
	};

	var ChoicesEditor = {
		props: ['rows', 'image'],
		data: function () { return { bulk: false, bulkText: '' }; },
		methods: {
			add: function () {
				this.rows.push({ value: '', label: '', _auto: true });
				var self = this;
				nextTick(function () {
					var inputs = self.$el.querySelectorAll('.fieldengine-choice:last-of-type input');
					if (inputs.length) inputs[0].focus();
				});
			},
			remove: function (i) { this.rows.splice(i, 1); },
			onLabel: function (r) {
				if (r._auto && !this.image) r.value = slugify(r.label);
			},
			onValue: function (r) { r._auto = false; },
			pick: function (r) { pickImage(function (url) { r.label = url; }); },
			toggleBulk: function () {
				if (this.bulk) {
					this.applyBulk();
				} else {
					this.bulkText = this.rows.map(function (r) { return r.value === r.label || !r.label ? r.value : r.value + ' : ' + r.label; }).join('\n');
				}
				this.bulk = !this.bulk;
			},
			applyBulk: function () {
				var seen = {};
				var parsed = [];
				this.bulkText.split(/\r?\n/).forEach(function (line) {
					line = line.trim();
					if (!line) return;
					var idx = line.indexOf(' : ');
					var value = (idx === -1 ? line : line.slice(0, idx)).trim();
					var label = idx === -1 ? value : line.slice(idx + 3).trim();
					if (!value || seen[value]) return;
					seen[value] = true;
					parsed.push({ value: value, label: label || value, _auto: false });
				});
				this.rows.splice(0, this.rows.length, ...parsed);
			}
		},
		template: '\
<div class="fieldengine-choices">\
  <textarea v-if="bulk" rows="8" class="code" v-model="bulkText" @blur="applyBulk" placeholder="red : Red&#10;green : Green"></textarea>\
  <template v-else>\
    <div v-if="rows.length" class="fieldengine-choices__head"><span>Value</span><span>{{ image ? \'Image URL\' : \'Label\' }}</span><span></span></div>\
    <div v-for="(r, i) in rows" :key="i" class="fieldengine-choice">\
      <input type="text" class="code" v-model="r.value" placeholder="value" @input="onValue(r)" />\
      <input type="text" v-model="r.label" :placeholder="image ? \'https://…\' : \'Label\'" @input="onLabel(r)" />\
      <span class="fieldengine-choice__tools">\
        <button v-if="image" type="button" class="button button-small" @click="pick(r)">Select</button>\
        <button type="button" class="fieldengine-icon-btn fieldengine-icon-btn--danger" title="Remove choice" @click="remove(i)"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--x"></span></button>\
      </span>\
    </div>\
  </template>\
  <div class="fieldengine-choices__foot">\
    <button v-if="!bulk" type="button" class="button button-small" @click="add">+ Add choice</button>\
    <button type="button" class="button-link" @click="toggleBulk">{{ bulk ? \'Done editing in bulk\' : \'Bulk edit\' }}</button>\
  </div>\
  <p v-if="bulk" class="fieldengine-help">One choice per line: <code>value : Label</code>. A line with only a value uses it as the label too.</p>\
</div>'
	};

	var SettingControl = {
		props: ['def', 'settings'],
		computed: {
			checkOptions: function () {
				return { taxonomies: D.taxonomies, post_statuses: D.postStatuses, user_roles: D.userRoles }[this.def.options] || D.postTypes;
			},
			// Other field groups, for the Clone field (a group cannot clone itself).
			groupOptions: function () {
				var own = D.config && D.config.key;
				var out = {};
				Object.keys(D.groups || {}).forEach(function (k) { if (k !== own) out[k] = D.groups[k]; });
				return out;
			}
		},
		template: '\
<div class="fieldengine-setting">\
  <label v-if="def.type === \'checkbox\'" class="fieldengine-switch"><input type="checkbox" v-model="settings[def.key]" /><span class="fieldengine-switch__track"></span><span class="fieldengine-switch__text">{{ def.label }}</span></label>\
  <template v-else>\
    <label class="fieldengine-label">{{ def.label }}</label>\
    <input v-if="def.type === \'text\'" type="text" v-model="settings[def.key]" />\
    <input v-else-if="def.type === \'number\'" type="number" step="any" v-model.number="settings[def.key]" />\
    <textarea v-else-if="def.type === \'textarea\'" rows="6" class="code" v-model="settings[def.key]"></textarea>\
    <select v-else-if="def.type === \'groupref\'" v-model="settings[def.key]">\
      <option value="">Choose a field group…</option>\
      <option v-for="(label, val) in groupOptions" :key="val" :value="val">{{ label }}</option>\
    </select>\
    <select v-else-if="def.type === \'select\'" v-model="settings[def.key]">\
      <option v-for="(label, val) in def.options" :key="val" :value="val">{{ label }}</option>\
    </select>\
    <div v-else-if="def.type === \'checks\'" class="fieldengine-checks">\
      <label v-for="(label, val) in checkOptions" :key="val" class="fieldengine-check"><input type="checkbox" :value="val" v-model="settings[def.key]" /> {{ label }}</label>\
      <span v-if="!Object.keys(checkOptions).length" class="fieldengine-muted">Nothing available.</span>\
    </div>\
    <choices-editor v-else-if="def.type === \'choices\'" :rows="settings[def.key]" :image="!!def.image" />\
    <p v-if="def.help" class="fieldengine-help">{{ def.help }}</p>\
  </template>\
</div>'
	};

	var ConditionalLogic = {
		props: ['field', 'siblings'],
		data: function () { return { operators: OPERATORS }; },
		computed: {
			cond: function () { return this.field.conditional; },
			candidates: function () {
				var self = this;
				return this.siblings.filter(function (s) {
					return s !== self.field && TYPES[s.type].stores && !isEmpty(s.name);
				});
			}
		},
		methods: {
			target: function (rule) {
				return this.candidates.filter(function (c) { return c.name === rule.field; })[0] || null;
			},
			targetChoices: function (rule) {
				var t = this.target(rule);
				if (!t) return null;
				if (t.type === 'checkbox') return [{ value: 'true', label: 'ticked' }, { value: 'false', label: 'not ticked' }];
				var list = choiceList(t);
				return list && list.length ? list.map(function (c) { return { value: c.value, label: c.label && c.label !== c.value ? c.label + ' (' + c.value + ')' : c.value }; }) : null;
			},
			onToggle: function () {
				if (this.cond.enabled && !this.cond.rules.length && this.candidates.length) this.addRule();
			},
			addRule: function () {
				var first = this.candidates[0];
				this.cond.rules.push({ id: uid(), field: first ? first.name : '', compare: '=', value: '' });
			},
			removeRule: function (i) { this.cond.rules.splice(i, 1); }
		},
		template: '\
<div class="fieldengine-pane fieldengine-pane--stack">\
  <div class="fieldengine-section">\
    <label class="fieldengine-switch"><input type="checkbox" v-model="cond.enabled" @change="onToggle" /><span class="fieldengine-switch__track"></span><span class="fieldengine-switch__text">Conditional Logic</span></label>\
  </div>\
  <div v-if="cond.enabled" class="fieldengine-section fieldengine-logic">\
    <p v-if="!candidates.length" class="fieldengine-warn">There are no other named fields on this level to base a condition on. Add one first.</p>\
    <label class="fieldengine-label">Show this field if</label>\
    <p v-if="cond.rules.length > 1" class="fieldengine-logic__relation">Show when <select v-model="cond.relation"><option value="AND">all</option><option value="OR">any</option></select> of these match:</p>\
    <div v-for="(r, i) in cond.rules" :key="r.id" class="fieldengine-logic__rule">\
      <select v-model="r.field" @change="r.value = \'\'">\
        <option value="">Choose a field…</option>\
        <option v-for="c in candidates" :key="c.id" :value="c.name">{{ c.label || c.name }} ({{ c.name }})</option>\
      </select>\
      <select v-model="r.compare"><option v-for="op in operators" :key="op[0]" :value="op[0]">{{ op[1] }}</option></select>\
      <select v-if="targetChoices(r) && (r.compare === \'=\' || r.compare === \'!=\' || r.compare === \'INCLUDES\' || r.compare === \'EXCLUDES\')" v-model="r.value">\
        <option value="">Choose a value…</option>\
        <option v-for="c in targetChoices(r)" :key="c.value" :value="c.value">{{ c.label }}</option>\
      </select>\
      <input v-else type="text" v-model="r.value" placeholder="value" />\
      <button type="button" class="button button-small" :disabled="!candidates.length" @click="addRule">and</button>\
      <button type="button" class="fieldengine-icon-btn fieldengine-icon-btn--danger" title="Remove condition" @click="removeRule(i)"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--x"></span></button>\
    </div>\
  </div>\
</div>'
	};

	var FieldItem = {
		name: 'field-item',
		props: ['field', 'siblings', 'depth'],
		emits: ['remove', 'duplicate', 'move'],
		inject: ['fieldengineState'],
		data: function () { return { confirming: false, confirmTimer: null, copiedKey: '' }; },
		computed: {
			meta: function () { return TYPES[this.field.type]; },
			isTab: function () { return this.field.type === 'tab'; },
			errors: function () { return fieldErrors(this.field, this.siblings, this.depth); },
			// A brand-new field stays calm until the user has touched its name or tried to save.
			showErrors: function () { return !!(this.field._validated || this.field._nameTouched); },
			shownErrors: function () { return this.showErrors ? this.errors : []; },
			nameErr: function () { return this.showErrors ? nameError(this.field, this.siblings, this.depth) : ''; },
			renamed: function () { return !!this.field._origName && this.field._origName !== this.field.name; },
			choices: function () { return choiceList(this.field) || []; },
			visibleSettings: function () {
				var s = this.field.settings;
				return (this.meta.settings || []).filter(function (def) {
					if (!def.show_if) return true;
					var cur = s[def.show_if.key];
					if (def.show_if.in) return def.show_if.in.indexOf(cur) !== -1;
					if (def.show_if.not_in) return def.show_if.not_in.indexOf(cur) === -1;
					return true;
				});
			},
			// Limits (character limit, min, max) live under Validation; everything else type-specific stays under Options.
			validationSettings: function () {
				return this.visibleSettings.filter(function (d) { return ['maxlength', 'min', 'max'].indexOf(d.key) !== -1; });
			},
			presentationSettings: function () {
				return this.visibleSettings.filter(function (d) { return ['input_type', 'placeholder', 'readonly'].indexOf(d.key) !== -1; });
			},
			optionSettings: function () {
				return this.visibleSettings.filter(function (d) { return ['maxlength', 'min', 'max', 'placeholder', 'input_type', 'readonly'].indexOf(d.key) === -1; });
			},
			tabs: function () {
				var list = [{ id: 'general', label: 'General' }];
				if (this.meta.required || this.validationSettings.length) list.push({ id: 'validation', label: 'Validation' });
				if (this.optionSettings.length) list.push({ id: 'options', label: 'Options' });
				if (this.meta.width || this.meta.help || this.presentationSettings.length) list.push({ id: 'appearance', label: 'Presentation' });
				if (this.meta.conditional) list.push({ id: 'logic', label: 'Conditional Logic' });
				if (this.usage) list.push({ id: 'info', label: 'Info' });
				return list;
			},
			typeGroups: function () {
				var self = this;
				var out = [];
				Object.keys(D.categories).forEach(function (cat) {
					var types = Object.keys(TYPES).filter(function (k) {
						return TYPES[k].category === cat && (!TYPES[k].rootOnly || self.depth === 0 || k === self.field.type);
					}).map(function (k) { return { key: k, label: TYPES[k].label }; });
					if (types.length) out.push({ label: D.categories[cat], types: types });
				});
				return out;
			},
			summary: function () {
				var f = this.field;
				if (this.field.type === 'clone') {
					var g = f.settings.group;
					return g ? 'clones ' + ((D.groups || {})[g] || g) : '';
				}
				if (!this.meta.groups) return '';
				// Group and a one-layout repeater count sub fields; flexible content counts layouts.
				var n = this.meta.single || f.groups.length === 1 ? (f.groups[0] ? f.groups[0].fields.length : 0) : f.groups.length;
				if (this.meta.single || f.groups.length === 1) return n + (n === 1 ? ' sub field' : ' sub fields');
				return n + (n === 1 ? ' layout' : ' layouts');
			},
			usage: function () {
				if (this.depth > 0 || this.isTab || !this.meta.stores || !this.field.name || this.fieldengineState.container === 'block') return '';
				return "fieldengine_get( '" + this.field.name + "' )";
			},
			// How to read this field in a theme: shown in the Info tab.
			snippets: function () {
				if (!this.usage) return [];
				var n = this.field.name;
				var out = [
					{ key: 'get', label: 'Get the value', code: this.usage },
					{ key: 'the', label: 'Print the value', code: "fieldengine_the_field( '" + n + "' )" },
					{ key: 'short', label: 'Shortcode', code: '[fieldengine_field name="' + n + '"]' }
				];
				if (this.usageLong) out.push({ key: 'native', label: 'Native function', code: this.usageLong });
				return out;
			},
			usageLong: function () {
				var n = this.field.name;
				var map = {
					post_meta: "carbon_get_post_meta( get_the_ID(), '" + n + "' )",
					term_meta: "carbon_get_term_meta( $term_id, '" + n + "' )",
					user_meta: "carbon_get_user_meta( $user_id, '" + n + "' )",
					comment_meta: "carbon_get_comment_meta( $comment_id, '" + n + "' )",
					nav_menu_item: "carbon_get_nav_menu_item_meta( $item_id, '" + n + "' )",
					theme_options: "carbon_get_theme_option( '" + n + "' )"
				};
				return map[this.fieldengineState.container] || '';
			}
		},
		methods: {
			toggle: function () { this.field._open = !this.field._open; },
			autoName: function () {
				var f = this.field;
				if (f._nameTouched || this.meta.name === false) return;
				var base = slugify(f.label);
				var candidate = base;
				var n = 1;
				var siblings = this.siblings;
				while (candidate && siblings.some(function (s) { return s !== f && s.name === candidate; })) {
					n += 1;
					candidate = base + '_' + n;
				}
				f.name = candidate;
			},
			onName: function () {
				this.field._nameTouched = true;
				this.field.name = cleanName(this.field.name);
			},
			changeType: function (ev) {
				var f = this.field;
				var nt = ev.target.value;
				if (nt === f.type) return;
				var hasKids = f.groups.some(function (g) { return g.fields.length; });
				if (this.meta.groups && !TYPES[nt].groups && hasKids && !window.confirm('Changing the type removes this field\'s layouts and sub fields. Continue?')) {
					ev.target.value = f.type;
					return;
				}
				var t = TYPES[nt];
				var old = f.settings;
				var fresh = defaultSettings(nt);
				Object.keys(fresh).forEach(function (k) {
					if (k in old && typeof old[k] === typeof fresh[k] && Array.isArray(old[k]) === Array.isArray(fresh[k])) fresh[k] = old[k];
				});
				f.type = nt;
				f.settings = fresh;
				f.default_value = coerceDefault(t.default, f.default_value);
				f.groups = t.groups ? (f.groups.length ? f.groups : [t.single ? newGroup('fields', 'Fields') : newGroup('row', 'Row')]) : [];
				if (t.single && f.groups.length > 1) f.groups = f.groups.slice(0, 1);
				if (!t.required) f.required = false;
				if (t.conditional === false) f.conditional.enabled = false;
				f._tab = 'general';
			},
			askDelete: function () {
				var self = this;
				if (this.confirming) {
					clearTimeout(this.confirmTimer);
					this.$emit('remove');
					return;
				}
				this.confirming = true;
				this.confirmTimer = setTimeout(function () { self.confirming = false; }, 2500);
			},
			addLayout: function () {
				var n = this.field.groups.length + 1;
				var g = newGroup('layout_' + n, 'Layout ' + n);
				this.field.groups.push(g);
			},
			duplicateLayout: function (i) {
				var copy = clone(this.field.groups[i]);
				(function reid(node) {
					node.id = uid();
					asArr(node.groups).forEach(reid);
					asArr(node.fields).forEach(function (child) {
						child.id = uid();
						child._open = false;
						asArr(child.groups).forEach(reid);
						asArr(child.conditional && child.conditional.rules).forEach(function (r) { r.id = uid(); });
					});
				})(copy);
				var taken = this.field.groups.map(function (g) { return g.name; });
				var base = (copy.name || 'layout').replace(/_copy(_\d+)?$/, '') + '_copy';
				var name = base;
				var n = 1;
				while (taken.indexOf(name) !== -1) { n += 1; name = base + '_' + n; }
				copy.name = name;
				copy.label = (copy.label || 'Layout') + ' (copy)';
				copy._open = true;
				copy._nameTouched = true;
				this.field.groups.splice(i + 1, 0, copy);
			},
			removeLayout: function (i) {
				var g = this.field.groups[i];
				if (g.fields.length && !window.confirm('Delete layout "' + (g.label || g.name) + '" and its ' + g.fields.length + ' field(s)?')) return;
				this.field.groups.splice(i, 1);
			},
			onLayoutLabel: function (g) {
				if (!g._nameTouched) g.name = slugify(g.label) || g.name;
			},
			onLayoutName: function (g) {
				g._nameTouched = true;
				g.name = cleanName(g.name);
			},
			setWidth: function (w) { this.field.width = w; },
			// Smooth open/close: animate the panel height (skipped when the user prefers reduced motion).
			onPanelEnter: function (el, done) {
				if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { done(); return; }
				var h = el.scrollHeight;
				el.style.overflow = 'hidden';
				el.style.height = '0px';
				el.style.opacity = '0';
				void el.offsetHeight;
				el.style.transition = 'height .38s cubic-bezier(.22, 1, .36, 1), opacity .3s ease';
				el.style.height = h + 'px';
				el.style.opacity = '1';
				setTimeout(function () {
					el.style.transition = el.style.height = el.style.overflow = el.style.opacity = '';
					done();
				}, 390);
			},
			onPanelLeave: function (el, done) {
				if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { done(); return; }
				el.style.height = el.scrollHeight + 'px';
				el.style.overflow = 'hidden';
				void el.offsetHeight;
				el.style.transition = 'height .32s cubic-bezier(.4, 0, .2, 1), opacity .25s ease';
				el.style.height = '0px';
				el.style.opacity = '0';
				setTimeout(done, 330);
			},
			copySnippet: function (snip) {
					var self = this;
					var done = function () {
						self.copiedKey = snip.key;
						setTimeout(function () { self.copiedKey = ''; }, 1500);
					};
					if (navigator.clipboard && navigator.clipboard.writeText) {
						navigator.clipboard.writeText(snip.code).then(done, function () {});
					}
				}
		},
		mounted: function () {
			var self = this;
			if (this.field._focus) {
				this.field._focus = false;
				nextTick(function () {
					self.$el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
					var input = self.$el.querySelector('input[type="text"]');
					if (input) input.focus();
				});
			}
		},
		template: '\
<div class="fieldengine-field" :class="{ \'is-open\': field._open, \'is-invalid\': shownErrors.length && field._open, \'is-tab\': isTab }">\
  <div class="fieldengine-field__bar" @click="toggle">\
    <span class="fieldengine-handle" title="Drag to reorder" @click.stop><span class="fieldengine-i fieldengine-i--sm fieldengine-i--grip"></span></span>\
    <span class="fieldengine-field__num"></span>\
    <span class="fieldengine-field__main">\
      <span class="fieldengine-caret fieldengine-i fieldengine-i--sm" :class="field._open ? \'fieldengine-i--chevron-up\' : \'fieldengine-i--chevron-down\'"></span>\
      <span class="fieldengine-field__labelcol">\
        <span class="fieldengine-field__labelline">\
          <span class="fieldengine-field__label">{{ field.label || \'(no label)\' }}</span>\
          <span v-if="summary" class="fieldengine-chip fieldengine-chip--soft">{{ summary }}</span>\
          <span v-if="field.required" class="fieldengine-chip fieldengine-chip--req">required</span>\
          <span v-if="field.conditional.enabled" class="fieldengine-chip fieldengine-chip--logic">conditional</span>\
          <span v-if="shownErrors.length" class="fieldengine-field__warn fieldengine-i fieldengine-i--sm fieldengine-i--alert" :title="shownErrors.join(\' \')"></span>\
        </span>\
        <span class="fieldengine-field__rowactions" @click.stop>\
          <a href="#" @click.prevent="toggle">{{ field._open ? \'Close\' : \'Edit\' }}</a>\
          <a href="#" @click.prevent="$emit(\'duplicate\')">Duplicate</a>\
          <a href="#" class="is-danger" :class="{ \'is-armed\': confirming }" @click.prevent="askDelete">{{ confirming ? \'Click again to delete\' : \'Delete\' }}</a>\
        </span>\
      </span>\
    </span>\
    <span class="fieldengine-field__namecell"><code v-if="!isTab && field.name" class="fieldengine-field__name">{{ field.name }}</code></span>\
    <span class="fieldengine-field__type"><span class="fieldengine-field__badge"><span class="fieldengine-i fieldengine-i--sm" :class="\'fieldengine-i--\' + meta.icon"></span></span>{{ meta.label }}</span>\
    <span class="fieldengine-field__actions" @click.stop>\
      <button type="button" class="fieldengine-icon-btn" title="Move up" @click="$emit(\'move\', -1)"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--chevron-up"></span></button>\
      <button type="button" class="fieldengine-icon-btn" title="Move down" @click="$emit(\'move\', 1)"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--chevron-down"></span></button>\
    </span>\
  </div>\
\
  <transition :css="false" @enter="onPanelEnter" @leave="onPanelLeave">\
  <div v-if="field._open" class="fieldengine-field__panel">\
    <div class="fieldengine-tabs" role="tablist">\
      <button v-for="t in tabs" :key="t.id" type="button" role="tab" :class="{ active: field._tab === t.id }" @click="field._tab = t.id">{{ t.label }}<span v-if="t.id === \'logic\' && field.conditional.enabled" class="fieldengine-tabdot"></span></button>\
    </div>\
\
    <div v-show="field._tab === \'general\'" class="fieldengine-pane fieldengine-pane--stack">\
      <div class="fieldengine-section">\
        <div class="fieldengine-row">\
          <label class="fieldengine-label">Field Type</label>\
          <select :value="field.type" @change="changeType">\
            <optgroup v-for="cat in typeGroups" :key="cat.label" :label="cat.label">\
              <option v-for="t in cat.types" :key="t.key" :value="t.key">{{ t.label }}</option>\
            </optgroup>\
          </select>\
        </div>\
      </div>\
      <div class="fieldengine-section">\
        <div class="fieldengine-row">\
          <label class="fieldengine-label">{{ isTab ? \'Tab Label\' : \'Field Label\' }}</label>\
          <input type="text" v-model="field.label" @input="autoName" :placeholder="isTab ? \'e.g. Details\' : \'e.g. Event date\'" />\
          <p class="fieldengine-help">This is the name which will appear on the EDIT page</p>\
        </div>\
        <div v-if="meta.name !== false" class="fieldengine-row">\
          <label class="fieldengine-label">Field Name</label>\
          <input type="text" class="code" spellcheck="false" v-model="field.name" @input="onName" :class="{ \'has-error\': nameErr }" placeholder="event_date" />\
          <p v-if="nameErr" class="fieldengine-error">{{ nameErr }}</p>\
          <p v-else-if="renamed" class="fieldengine-warn">Renaming a saved field detaches the data already stored under “{{ field._origName }}”.</p>\
          <p v-else class="fieldengine-help">Single word, no spaces. Underscores and dashes allowed</p>\
        </div>\
        <div v-if="meta.default !== \'none\'" class="fieldengine-row">\
          <label class="fieldengine-label">Default Value</label>\
          <label v-if="meta.default === \'bool\'" class="fieldengine-switch"><input type="checkbox" v-model="field.default_value" /><span class="fieldengine-switch__track"></span><span class="fieldengine-switch__text">Ticked by default</span></label>\
          <input v-else-if="meta.default === \'text\'" type="text" v-model="field.default_value" />\
          <textarea v-else-if="meta.default === \'textarea\'" rows="2" v-model="field.default_value"></textarea>\
          <select v-else-if="meta.default === \'choice\'" v-model="field.default_value">\
            <option value="">— none —</option>\
            <option v-for="c in choices" :key="c.value" :value="c.value">{{ c.value }}</option>\
          </select>\
          <div v-else-if="meta.default === \'choices\'" class="fieldengine-checks">\
            <label v-for="c in choices" :key="c.value" class="fieldengine-check"><input type="checkbox" :value="c.value" v-model="field.default_value" /> {{ c.value }}</label>\
            <span v-if="!choices.length" class="fieldengine-muted">Add choices first.</span>\
          </div>\
          <p class="fieldengine-help">Appears when creating a new post</p>\
        </div>\
      </div>\
    </div>\
\
    <div v-show="field._tab === \'validation\'" class="fieldengine-pane fieldengine-pane--stack">\
      <div class="fieldengine-section">\
        <div v-if="meta.required" class="fieldengine-row">\
          <label class="fieldengine-switch"><input type="checkbox" v-model="field.required" /><span class="fieldengine-switch__track"></span><span class="fieldengine-switch__text">Required</span></label>\
        </div>\
        <div v-for="def in validationSettings" :key="def.key" class="fieldengine-row">\
          <setting-control :def="def" :settings="field.settings" />\
        </div>\
      </div>\
    </div>\
\
    <div v-show="field._tab === \'options\'" class="fieldengine-pane">\
      <p v-if="!optionSettings.length" class="fieldengine-muted">This field type has no extra options.</p>\
      <div class="fieldengine-optgrid">\
        <setting-control v-for="def in optionSettings" :key="def.key" :def="def" :settings="field.settings" :class="{ \'is-wide\': def.type === \'choices\' || def.type === \'textarea\' || def.type === \'checks\' }" />\
      </div>\
    </div>\
\
    <div v-show="field._tab === \'appearance\'" class="fieldengine-pane fieldengine-pane--stack">\
      <div v-if="meta.help || presentationSettings.length" class="fieldengine-section">\
        <div v-if="meta.help" class="fieldengine-row">\
          <label class="fieldengine-label">Instructions</label>\
          <textarea rows="3" v-model="field.help_text"></textarea>\
          <p class="fieldengine-help">Instructions for authors. Shown when submitting data</p>\
        </div>\
        <div v-for="def in presentationSettings" :key="def.key" class="fieldengine-row">\
          <setting-control :def="def" :settings="field.settings" />\
        </div>\
      </div>\
      <div v-if="meta.width || meta.stores" class="fieldengine-section">\
        <div v-if="meta.width" class="fieldengine-row fieldengine-row--wide">\
          <label class="fieldengine-label">Wrapper Attributes</label>\
          <div class="fieldengine-igroup">\
            <span class="fieldengine-ig"><span class="fieldengine-ig__pre">width</span><input type="number" min="0" max="99" v-model.number="field.width" /><span class="fieldengine-ig__suf">%</span></span>\
            <span class="fieldengine-ig"><span class="fieldengine-ig__pre">class</span><input type="text" v-model="field.classes" /></span>\
          </div>\
          <p class="fieldengine-help">Width 0 means full width. Fields with a width sit side by side when they fit on one row.</p>\
        </div>\
        <div v-if="meta.stores" class="fieldengine-row">\
          <label class="fieldengine-switch"><input type="checkbox" v-model="field.rest" /><span class="fieldengine-switch__track"></span><span class="fieldengine-switch__text">Expose in the REST API</span></label>\
        </div>\
      </div>\
    </div>\
\
    <conditional-logic v-if="field._tab === \'logic\'" :field="field" :siblings="siblings" />\
\
    <div v-if="meta.groups && field.groups.length" v-show="field._tab === \'general\'" class="fieldengine-subfields">\
      <template v-if="meta.single || field.groups.length === 1">\
        <div class="fieldengine-subfields__head">\
          <label class="fieldengine-label">Sub Fields</label>\
          <span class="fieldengine-help">{{ meta.single ? \'fieldengine_get() returns them together as one array.\' : \'Each row repeats these fields. fieldengine_get() returns a list of rows.\' }}</span>\
        </div>\
        <field-list :fields="field.groups[0].fields" :depth="depth + 1" />\
        <div v-if="!meta.single" class="fieldengine-subfields__extra">\
          <div class="fieldengine-subfields__row">\
            <label class="fieldengine-label" :for="\'fieldengine-rt-\' + field.id">Row title</label>\
            <input :id="\'fieldengine-rt-\' + field.id" type="text" class="code" v-model="field.groups[0].header_template" placeholder="&lt;%- title %&gt;" />\
            <p class="fieldengine-help">Shown on collapsed rows. Use <code>&lt;%- sub_field_name %&gt;</code> to insert a sub field value.</p>\
          </div>\
          <button type="button" class="fieldengine-linkbtn" @click="addLayout"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--plus"></span>Add another layout (flexible content)</button>\
        </div>\
      </template>\
      <template v-else>\
        <div class="fieldengine-subfields__head">\
          <label class="fieldengine-label">Layouts</label>\
          <span class="fieldengine-help">Editors pick one of these layouts for each row. fieldengine_get() returns the rows with a <code>_type</code> key.</span>\
        </div>\
        <div v-for="(g, gi) in field.groups" :key="g.id" class="fieldengine-layout" :class="{ \'is-open\': g._open }">\
          <div class="fieldengine-layout__bar">\
            <button type="button" class="fieldengine-layout__toggle" :title="g._open ? \'Collapse layout\' : \'Expand layout\'" @click="g._open = !g._open"><span class="fieldengine-i fieldengine-i--sm" :class="g._open ? \'fieldengine-i--chevron-down\' : \'fieldengine-i--chevron-right\'"></span></button>\
            <span class="fieldengine-layout__tag">Layout {{ gi + 1 }}</span>\
            <label class="fieldengine-layout__input"><span>Label</span><input type="text" v-model="g.label" @input="onLayoutLabel(g)" placeholder="e.g. Hero" /></label>\
            <label class="fieldengine-layout__input"><span>Name</span><input type="text" class="code" v-model="g.name" @input="onLayoutName(g)" placeholder="hero" /></label>\
            <span class="fieldengine-chip fieldengine-chip--soft">{{ g.fields.length }} {{ g.fields.length === 1 ? \'field\' : \'fields\' }}</span>\
            <span class="fieldengine-layout__actions">\
              <button type="button" class="fieldengine-icon-btn" title="Duplicate layout" @click="duplicateLayout(gi)"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--type-clone"></span></button>\
              <button type="button" class="fieldengine-icon-btn fieldengine-icon-btn--danger" title="Delete layout" @click="removeLayout(gi)"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--trash"></span></button>\
            </span>\
          </div>\
          <div v-if="g._open" class="fieldengine-layout__body">\
            <field-list :fields="g.fields" :depth="depth + 1" />\
            <div class="fieldengine-subfields__row">\
              <label class="fieldengine-label" :for="\'fieldengine-rt-\' + g.id">Row title</label>\
              <input :id="\'fieldengine-rt-\' + g.id" type="text" class="code" v-model="g.header_template" placeholder="&lt;%- title %&gt;" />\
              <p class="fieldengine-help">Shown on collapsed rows. Use <code>&lt;%- sub_field_name %&gt;</code> to insert a sub field value.</p>\
            </div>\
          </div>\
        </div>\
        <button type="button" class="fieldengine-ct-btn fieldengine-ct-btn--sm" @click="addLayout"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--plus"></span>Add Layout</button>\
      </template>\
    </div>\
\
    <div v-show="field._tab === \'info\'" v-if="usage" class="fieldengine-pane fieldengine-pane--stack">\
      <div class="fieldengine-section">\
        <p class="fieldengine-help fieldengine-help--lead">Use this field in your theme templates.</p>\
        <div v-for="snip in snippets" :key="snip.key" class="fieldengine-row">\
          <label class="fieldengine-label">{{ snip.label }}</label>\
          <div class="fieldengine-snippet"><code>{{ snip.code }}</code><button type="button" class="button-link" @click="copySnippet(snip)">{{ copiedKey === snip.key ? \'Copied!\' : \'Copy\' }}</button></div>\
        </div>\
      </div>\
    </div>\
\
    <div class="fieldengine-field__foot"><button type="button" class="button" @click="field._open = false">Close Field</button></div>\
  </div>\
  </transition>\
</div>'
	};

	var FieldList = {
		name: 'field-list',
		props: ['fields', 'depth'],
		data: function () { return { picker: false, sortable: null }; },
		methods: {
			onPick: function (type) {
				var f = newField(type);
				this.fields.push(f);
				this.picker = false;
			},
			removeAt: function (i) { this.fields.splice(i, 1); },
			duplicateAt: function (i) {
				var copy = cloneField(this.fields[i], this.fields);
				this.fields.splice(i + 1, 0, copy);
			},
			move: function (i, dir) {
				var j = i + dir;
				if (j < 0 || j >= this.fields.length) return;
				var item = this.fields.splice(i, 1)[0];
				this.fields.splice(j, 0, item);
			},
			onEnd: function (evt) {
				var from = evt.from;
				var to = evt.to;
				var item = evt.item;
				if (evt.oldIndex === undefined || evt.newIndex === undefined) return;
				if (from === to && evt.oldIndex === evt.newIndex) return;

				// Put the DOM back where it was and let Vue re-render from the data.
				if (item.parentNode) item.parentNode.removeChild(item);
				from.insertBefore(item, from.children[evt.oldIndex] || null);

				var source = from.__fieldengineList();
				var target = to.__fieldengineList();
				var moved = source.splice(evt.oldIndex, 1)[0];
				target.splice(evt.newIndex, 0, moved);
			}
		},
		mounted: function () {
			var self = this;
			var el = this.$refs.el;
			if (this.depth === 0) {
				this.onAddEvent = function () { self.picker = true; };
				window.addEventListener('fieldengine:add-field', this.onAddEvent);
			}
			el.__fieldengineList = function () { return self.fields; };
			this.sortable = window.Sortable.create(el, {
				group: {
					name: 'fieldengine',
					pull: true,
					put: function (to, from, dragEl) {
						var t = TYPES[dragEl.getAttribute('data-type')];
						return !(t && t.rootOnly && to.el.getAttribute('data-root') !== '1');
					}
				},
				draggable: '.fieldengine-field',
				handle: '.fieldengine-handle',
				animation: 150,
				ghostClass: 'fieldengine-ghost',
				chosenClass: 'fieldengine-chosen',
				swapThreshold: 0.6,
				fallbackOnBody: true,
				onMove: function (evt) { return !evt.dragged.contains(evt.to); },
				onEnd: this.onEnd
			});
		},
		beforeUnmount: function () {
			if (this.onAddEvent) window.removeEventListener('fieldengine:add-field', this.onAddEvent);
			if (this.sortable) this.sortable.destroy();
		},
		template: '\
<div class="fieldengine-list" :class="{ \'is-empty\': !fields.length, \'fieldengine-list--root\': depth === 0, \'fieldengine-list--nested\': depth > 0 }">\
  <div class="fieldengine-thead"><span></span><span>#</span><span>Label</span><span>Name</span><span>Type</span><span></span></div>\
  <div ref="el" class="fieldengine-sortable" :data-root="depth === 0 ? \'1\' : \'0\'" :data-empty="depth === 0 ? \'No fields yet — add your first one below.\' : \'No fields in here yet.\'">\
    <field-item v-for="(f, i) in fields" :key="f.id" :field="f" :siblings="fields" :depth="depth" :data-type="f.type"\
      @remove="removeAt(i)" @duplicate="duplicateAt(i)" @move="move(i, $event)" />\
  </div>\
  <div v-if="depth === 0" class="fieldengine-list__foot"><button type="button" class="button button-primary" @click="picker = true"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--plus"></span> Add Field</button></div>\
  <div v-else class="fieldengine-list__foot fieldengine-list__foot--nested"><button type="button" class="fieldengine-ct-btn fieldengine-ct-btn--sm" @click="picker = true"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--plus"></span>Add Field</button></div>\
  <type-picker :show="picker" :root-level="depth === 0" @pick="onPick" @close="picker = false" />\
</div>'
	};

	// Every rule group ("set") belongs to one location type, so a single field group can be shown on e.g. posts AND an options page.
	// One flat, grouped dropdown : every rule type is listed, and picking one that belongs to another
	// location type switches that rule group over. "Forms" entries switch the location type itself.
	var PARAM_GROUPS = [
		['Post', ['post_type', 'post_template', 'post_status', 'post_format', 'post_category', 'post_term', 'post_id']],
		['Page', ['page_template', 'page_type', 'post_parent_id', 'post_ancestor_id', 'post_level', 'page_id']],
		['User', ['current_user_id', 'current_user_role', 'user_role', 'user_id']],
		['Term', ['term_taxonomy', 'term_level']],
		['Options Page', ['options_page']]
	];
	var FORM_ENTRIES = [
		['container:term_meta', 'Taxonomy Term'],
		['form:attachment', 'Attachment'],
		['container:comment_meta', 'Comment'],
		['container:nav_menu_item', 'Menu Item'],
		['block', 'Block']
	];

	var LocationEditor = {
		props: ['state'],
		data: function () { return { parentMenus: D.parentMenus }; },
		computed: {
			containers: function () { return CONTAINERS; },
			paramGroups: function () {
				var out = PARAM_GROUPS.map(function (g) {
					var items = g[1].filter(function (k) { return PARAMS[k]; }).map(function (k) { return { key: k, label: PARAMS[k].label }; });
					if (g[0] === 'User') items.splice(2, 0, { key: 'container:user_meta', label: 'User Form' });
					return { label: g[0], params: items };
				}).filter(function (g) { return g.params.length; });
				out.push({ label: 'Forms', params: FORM_ENTRIES.map(function (e) { return { key: e[0], label: e[1] }; }) });
				return out;
			},
			isOptions: function () { return this.state.location.some(function (s) { return s.container === 'theme_options'; }); }
		},
		methods: {
			paramListFor: function (container) {
				return CONTAINERS[container].params.filter(function (k) { return PARAMS[k]; }).map(function (k) { return Object.assign({ key: k }, PARAMS[k]); });
			},
			hintFor: function (set) {
				var c = CONTAINERS[set.container];
				if (set.container === 'block') return 'Becomes a block in the block editor named after the group title. Set its category, icon and mode under Presentation.';
				if (c.rules_required) return 'Without a rule this group is not shown anywhere. Add at least one.';
				return 'No rules: the fields appear on every ' + c.short.toLowerCase() + ' screen. Add rules to narrow that down.';
			},
			firstValue: function (param) {
				var p = PARAMS[param];
				if (p && p.kind === 'select') {
					var keys = Object.keys(p.options);
					return keys.length ? keys[0] : '';
				}
				return '';
			},
			newRule: function (param, container) {
				param = param || this.paramListFor(container)[0].key;
				return { id: uid(), param: param, operator: '=', value: this.firstValue(param) };
			},
			newSet: function (container) {
				var rules = [];
				if (container === 'post_meta') rules.push(this.newRule('post_type', container));
				if (container === 'term_meta') rules.push(this.newRule('term_taxonomy', container));
				if (container === 'block') rules.push(this.newRule('block', container));
				if (container === 'theme_options') rules.push(this.newRule('options_page', container));
				return { id: uid(), container: container, rules: rules };
			},
			addSet: function () {
				var last = this.state.location[this.state.location.length - 1];
				this.state.location.push(this.newSet(last ? last.container : 'post_meta'));
			},
			addRule: function (set) { set.rules.push(this.newRule(null, set.container)); },
			removeRule: function (set, i) {
				set.rules.splice(i, 1);
				if (!set.rules.length && this.state.location.length > 1 && CONTAINERS[set.container].rules_required) this.removeSet(set);
			},
			removeSet: function (set) {
				if (this.state.location.length > 1) this.state.location.splice(this.state.location.indexOf(set), 1);
			},
			// A "container:xxx" entry in the first dropdown switches that group's location type; anything else is a normal rule type.
			setSetContainer: function (set, c) {
				if (c === set.container) return;
				set.container = c;
				set.rules = this.newSet(c).rules;
			},
			// Handles any pick from the dropdown. "r" is the rule being edited, or null for the empty row of a rule group.
			choose: function (set, r, v) {
				if (v.indexOf('container:') === 0) {
					this.setSetContainer(set, v.slice(10));
					return;
				}
				if (v === 'form:attachment') {
					set.container = 'post_meta';
					set.rules = [{ id: uid(), param: 'post_type', operator: '=', value: 'attachment' }];
					return;
				}
				if (CONTAINERS[set.container].params.indexOf(v) === -1) {
					var home = Object.keys(CONTAINERS).filter(function (k) { return CONTAINERS[k].params.indexOf(v) !== -1; })[0];
					if (!home) return;
					this.setSetContainer(set, home);
					set.rules = [];
				}
				if (r && set.rules.indexOf(r) !== -1) {
					r.param = v;
					this.onParam(r);
				} else {
					set.rules.push(this.newRule(v, set.container));
				}
			},
			pickParam: function (set, r, ev) {
				var v = ev.target.value;
				ev.target.value = r.param;
				this.choose(set, r, v);
			},
			pickEmpty: function (set, ev) {
				var v = ev.target.value;
				ev.target.value = 'container:' + set.container;
				this.choose(set, null, v);
			},
			onParam: function (r) {
				r.operator = '=';
				r.value = this.firstValue(r.param);
			},
			ops: function (r) { return PARAMS[r.param] ? PARAMS[r.param].operators : ['=']; },
			opLabel: function (op) {
				return { '=': 'is equal to', '!=': 'is not equal to', '>': 'is greater than', '>=': 'is at least', '<': 'is less than', '<=': 'is at most' }[op] || op;
			},
			param: function (r) { return PARAMS[r.param] || { kind: 'text' }; }
		},
		template: '\
<div class="fieldengine-card__body">\
  <h3 class="fieldengine-sub fieldengine-sub--rules">Rules <span class="fieldengine-i fieldengine-i--sm fieldengine-i--help" title="The group is shown wherever any rule group matches. Choose an entry under Forms to pick a different location type, and add a rule group to show the same fields on another one."></span></h3>\
  <div v-for="(set, si) in state.location" :key="set.id" class="fieldengine-ruleset">\
    <div class="fieldengine-ruleset__label">{{ si === 0 ? \'Show this field group if\' : \'or\' }}</div>\
    <div class="fieldengine-ruleset__rules">\
      <div v-if="!set.rules.length" class="fieldengine-rule fieldengine-rule--empty">\
        <select :value="\'container:\' + set.container" @change="pickEmpty(set, $event)">\
          <optgroup v-for="g in paramGroups" :key="g.label" :label="g.label"><option v-for="p in g.params" :key="p.key" :value="p.key">{{ p.label }}</option></optgroup>\
        </select>\
        <span class="fieldengine-muted" :class="{ \'fieldengine-warn\': containers[set.container].rules_required }">{{ hintFor(set) }}</span>\
        <button v-if="state.location.length > 1" type="button" class="fieldengine-icon-btn fieldengine-icon-btn--danger" title="Remove rule group" @click="removeSet(set)"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--x"></span></button>\
      </div>\
      <div v-for="(r, ri) in set.rules" :key="r.id" class="fieldengine-rule">\
        <select :value="r.param" @change="pickParam(set, r, $event)">\
          <optgroup v-for="g in paramGroups" :key="g.label" :label="g.label"><option v-for="p in g.params" :key="p.key" :value="p.key">{{ p.label }}</option></optgroup>\
        </select>\
        <select v-model="r.operator"><option v-for="op in ops(r)" :key="op" :value="op">{{ opLabel(op) }}</option></select>\
        <select v-if="param(r).kind === \'select\'" v-model="r.value"><option v-for="(label, val) in param(r).options" :key="val" :value="val">{{ label }}</option></select>\
        <template v-else-if="param(r).kind === \'number\'"><input type="number" min="0" v-model="r.value" placeholder="ID / number" /></template>\
        <template v-else>\
          <input type="text" v-model="r.value" :placeholder="param(r).hint || \'value\'" :list="\'fieldengine-dl-\' + r.id" />\
          <datalist v-if="param(r).suggest" :id="\'fieldengine-dl-\' + r.id"><option v-for="s in param(r).suggest" :key="s" :value="s"></option></datalist>\
        </template>\
        <button type="button" class="button button-small" @click="addRule(set)">and</button>\
        <button type="button" class="fieldengine-icon-btn fieldengine-icon-btn--danger" title="Remove rule" @click="removeRule(set, ri)"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--x"></span></button>\
      </div>\
    </div>\
  </div>\
  <div class="fieldengine-ruleset__label">or</div>\
  <button type="button" class="button" @click="addSet()">Add rule group</button>\
</div>'
	};

	var GroupSettings = {
		props: ['state', 'part'],
		data: function () {
			return {
				parentMenus: D.parentMenus,
				positions: [['carbon_fields_after_title', 'High (after title)'], ['normal', 'Normal (after content)'], ['advanced', 'Advanced (below Normal)'], ['side', 'Side']],
				priorities: [['high', 'High'], ['core', 'Core'], ['default', 'Default'], ['low', 'Low']],
				tabLayouts: [['horizontal', 'Tabs across the top'], ['vertical', 'Tabs down the side']],
				blockModes: [['both', 'Preview and edit'], ['preview', 'Preview'], ['edit', 'Edit']],
				blockCategories: [['common', 'Common'], ['formatting', 'Formatting'], ['layout', 'Layout'], ['widgets', 'Widgets'], ['embed', 'Embeds']],
				hideOptions: D.hideOptions || {}
			};
		},
		computed: {
			hasTabs: function () { return this.state.fields.some(function (f) { return f.type === 'tab'; }); },
			usesPosts: function () { return this.state.location.some(function (s) { return s.container === 'post_meta'; }); },
			isBlock: function () { return this.state.location.some(function (s) { return s.container === 'block'; }); },
			hasPresentation: function () { return true; }
		},
		template: '\
<div class="fieldengine-card__body">\
  <template v-if="part === \'group\'">\
  <label class="fieldengine-switch"><input type="checkbox" v-model="state.active" /><span class="fieldengine-switch__track"></span><span class="fieldengine-switch__text">Active</span></label>\
  <p class="fieldengine-help">Inactive groups are kept but their fields are not registered, so they disappear from edit screens. Stored data is never deleted.</p>\
  <div class="fieldengine-row">\
    <label class="fieldengine-label">Description</label>\
    <textarea rows="2" v-model="state.description" placeholder="Internal note for other developers. Not shown to editors."></textarea>\
  </div>\
  </template>\
  <template v-else>\
  <p v-if="!hasPresentation" class="fieldengine-muted">There are no presentation options for this location yet.</p>\
  <div v-if="usesPosts" class="fieldengine-row">\
    <label class="fieldengine-label">Position</label>\
    <div class="fieldengine-seg"><button v-for="o in positions" :key="o[0]" type="button" :class="{ active: state.context === o[0] }" @click="state.context = o[0]">{{ o[1] }}</button></div>\
    <p class="fieldengine-help">Where the box sits on the post edit screen. “High” is not supported in the Block Editor.</p>\
  </div>\
  <div v-if="usesPosts" class="fieldengine-row">\
    <label class="fieldengine-label">Priority</label>\
    <div class="fieldengine-seg"><button v-for="o in priorities" :key="o[0]" type="button" :class="{ active: state.priority === o[0] }" @click="state.priority = o[0]">{{ o[1] }}</button></div>\
  </div>\
  <div class="fieldengine-row">\
    <label class="fieldengine-label">Order No.</label>\
    <input type="number" class="fieldengine-input--short" v-model.number="state.menu_order" />\
    <p class="fieldengine-help">Field groups with a lower order appear first on a screen.</p>\
  </div>\
  <div v-if="usesPosts" class="fieldengine-row">\
    <label class="fieldengine-label">Hide on screen</label>\
    <div class="fieldengine-checks fieldengine-checks--cols">\
      <label v-for="(label, key) in hideOptions" :key="key" class="fieldengine-check"><input type="checkbox" :value="key" v-model="state.hide_on_screen" /> {{ label }}</label>\
    </div>\
    <p class="fieldengine-help">Removes these items from the edit screens of the post types in the rules (Post Type is equal to …). Hiding the content editor also switches those screens to the classic editor.</p>\
  </div>\
  <div v-if="hasTabs" class="fieldengine-row">\
    <label class="fieldengine-label">Tab layout</label>\
    <div class="fieldengine-seg"><button v-for="o in tabLayouts" :key="o[0]" type="button" :class="{ active: state.tab_layout === o[0] }" @click="state.tab_layout = o[0]">{{ o[1] }}</button></div>\
  </div>\
  <div v-if="isBlock" class="fieldengine-optionspage">\
    <h3 class="fieldengine-sub">Gutenberg block</h3>\
    <div class="fieldengine-grid2">\
      <div class="fieldengine-row"><label class="fieldengine-label">Category</label><select v-model="state.block.category"><option v-for="o in blockCategories" :key="o[0]" :value="o[0]">{{ o[1] }}</option></select></div>\
      <div class="fieldengine-row"><label class="fieldengine-label">Icon</label><input type="text" class="code" v-model="state.block.icon" placeholder="block-default" /><p class="fieldengine-help">A Dashicons name without the prefix, e.g. <code>megaphone</code>.</p></div>\
    </div>\
    <div class="fieldengine-row"><label class="fieldengine-label">Description</label><input type="text" v-model="state.block.description" placeholder="Shown in the block inserter" /></div>\
    <div class="fieldengine-row"><label class="fieldengine-label">Mode</label><div class="fieldengine-seg"><button v-for="o in blockModes" :key="o[0]" type="button" :class="{ active: state.block.mode === o[0] }" @click="state.block.mode = o[0]">{{ o[1] }}</button></div></div>\
    <p class="fieldengine-help">Output: each block uses <code>blocks/block-name.php</code> from your theme if it exists (slug of the name in the “Block is equal to” rule; it receives <code>$fields</code>, <code>$attributes</code>, <code>$content</code>, <code>$post_id</code>, <code>$block</code>), otherwise it prints a simple list of the field values.</p>\
  </div>\
  </template>\
</div>'
	};

	/* ------------------------------------------------------------------ root */

	var Root = {
		props: ['state'],
data: function () { return { errors: [], tab: 'location' }; },
		computed: {
			total: function () { return countFields(this.state.fields); },
			settingsTabs: function () { return [['location', 'Location Rules'], ['presentation', 'Presentation'], ['group', 'Group Settings']]; }
		},
		methods: {
			setAll: function (open) {
				var walk = function (list) {
					list.forEach(function (f) {
						f._open = open;
						f.groups.forEach(function (g) { g._open = open; walk(g.fields); });
					});
				};
				walk(this.state.fields);
			},
			validate: function () {
				var errs = collectErrors(this.state.fields, 0, [], []);
				this.state.location.forEach(function (set) {
					set.rules.forEach(function (r) {
						if (isEmpty(r.value) && r.param !== 'block') errs.push({ message: 'A location rule has no value.', field: null, path: 'Location', open: [] });
					});
				});
				this.errors = errs;
				if (errs.some(function (e) { return e.path === 'Location'; })) this.tab = 'location';
				if (errs.length) {
					errs[0].open.forEach(function (n) { n._open = true; });
					nextTick(function () {
						var bad = document.querySelector('.fieldengine-field.is-invalid, .fieldengine-banner');
						if (bad) bad.scrollIntoView({ block: 'center', behavior: 'smooth' });
					});
				}
				return errs.length === 0;
			},
			blockEnter: function (e) {
				if (e.key === 'Enter' && e.target && e.target.tagName === 'INPUT' && e.target.type !== 'submit' && e.target.type !== 'button') {
					e.preventDefault();
				}
			}
		},
		template: '\
<div class="fieldengine-root" @keydown="blockEnter">\
  <div v-if="errors.length" class="fieldengine-banner" role="alert">\
    <strong>Fix {{ errors.length === 1 ? \'this problem\' : \'these \' + errors.length + \' problems\' }} before saving:</strong>\
    <ul><li v-for="(e, i) in errors.slice(0, 6)" :key="i"><b>{{ e.path }}</b> — {{ e.message }}</li></ul>\
    <p v-if="errors.length > 6">…and {{ errors.length - 6 }} more.</p>\
  </div>\
\
  <section class="fieldengine-card fieldengine-card--table">\
    <header class="fieldengine-card__head">\
      <h2><span class="fieldengine-i fieldengine-i--sm fieldengine-i--layers"></span>Fields <span class="fieldengine-count">{{ total }}</span></h2>\
      <span class="fieldengine-card__tools">\
        <button type="button" class="button-link" @click="setAll(true)">Expand all</button>\
        <button type="button" class="button-link" @click="setAll(false)">Collapse all</button>\
      </span>\
    </header>\
    <field-list :fields="state.fields" :depth="0" />\
  </section>\
\
  <section class="fieldengine-card">\
    <header class="fieldengine-card__head"><h2><span class="fieldengine-i fieldengine-i--sm fieldengine-i--settings"></span>Settings</h2></header>\
    <div class="fieldengine-settabs" role="tablist">\
      <button v-for="t in settingsTabs" :key="t[0]" type="button" role="tab" :class="{ active: tab === t[0] }" @click="tab = t[0]">{{ t[1] }}</button>\
    </div>\
    <location-editor v-show="tab === \'location\'" :state="state" />\
    <group-settings v-show="tab === \'presentation\'" :state="state" part="presentation" />\
    <group-settings v-show="tab === \'group\'" :state="state" part="group" />\
  </section>\
</div>'
	};

	/* ------------------------------------------------------------------ boot */

	/** Moves the title input into the white edit bar and wires its buttons. */
	function wireEditBar() {
		var bar = document.querySelector('.fieldengine-editbar');
		var title = document.getElementById('titlediv');
		if (!bar) return;
		var slot = bar.querySelector('.fieldengine-editbar__title');
		if (slot && title) slot.appendChild(title);
		var add = bar.querySelector('[data-fieldengine="add-field"]');
		if (add) add.addEventListener('click', function () { window.dispatchEvent(new Event('fieldengine:add-field')); });
		var save = bar.querySelector('[data-fieldengine="save"]');
		var publish = document.getElementById('publish');
		if (save && publish) save.addEventListener('click', function () { publish.click(); });
	}

	function boot() {
		var mount = document.getElementById('fieldengine-app');
		var input = document.getElementById('fieldengine-config');
		if (!mount || !input) return;

		var state = buildState(D.config);
		var app = createApp(Root, { state: state });
		app.provide('fieldengineState', state);
		app.component('type-picker', TypePicker);
		app.component('choices-editor', ChoicesEditor);
		app.component('setting-control', SettingControl);
		app.component('conditional-logic', ConditionalLogic);
		app.component('field-item', FieldItem);
		app.component('field-list', FieldList);
		app.component('location-editor', LocationEditor);
		app.component('group-settings', GroupSettings);

		var root = app.mount(mount);
		wireEditBar();
		window.FIELDENGINE_APP = { state: state, root: root, serialize: function () { return serialize(state); } };

		var form = document.getElementById('post');
		if (!form) return;

		// Capture phase so we can veto the submit before WordPress' own handlers run.
		form.addEventListener('submit', function (e) {
			if (!root.validate()) {
				e.preventDefault();
				e.stopImmediatePropagation();
				// WordPress greys out the publish button on click; undo that.
				setTimeout(function () {
					var jq = window.jQuery;
					if (jq) {
						jq('#publish, #save-post').removeClass('disabled button-disabled');
						jq('#publishing-action .spinner, #save-action .spinner').removeClass('is-active');
					}
				}, 0);
				return;
			}
			input.value = JSON.stringify(serialize(state));
		}, true);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
