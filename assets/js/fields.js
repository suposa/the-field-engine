/**
 * The Field Engine: small runtime touches for fields on edit screens.
 * Range fields get a live value readout next to the slider. Carbon renders fields with React and
 * can add them later (repeater rows, blocks), so new sliders are picked up as they appear.
 */
(function () {
	'use strict';

	function enhance(input) {
		if (input.dataset.fieldengineRange) return;
		input.dataset.fieldengineRange = '1';
		// An editable number box that mirrors the slider: typing moves the slider, dragging updates the box.
		var out = document.createElement('input');
		out.type = 'number';
		out.className = 'fieldengine-range-value';
		out.setAttribute('aria-label', 'Value');
		['min', 'max', 'step'].forEach(function (a) { if (input.hasAttribute(a)) out.setAttribute(a, input.getAttribute(a)); });
		out.value = input.value;
		out.addEventListener('input', function () {
			if (out.value === '' || isNaN(parseFloat(out.value))) return;
			var lo = parseFloat(input.min || 0), hi = parseFloat(input.max || 100), v = parseFloat(out.value);
			if (v < lo || v > hi) return; // wait until it is in range (blur clamps it)
			// Carbon's field is a React input: set the value natively so its onChange runs.
			var setter = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set;
			setter.call(input, String(v));
			input.dispatchEvent(new Event('input', { bubbles: true }));
		});
		out.addEventListener('blur', function () {
			var lo = parseFloat(input.min || 0), hi = parseFloat(input.max || 100), v = parseFloat(out.value);
			if (isNaN(v)) v = parseFloat(input.value);
			v = Math.min(hi, Math.max(lo, v));
			var setter = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set;
			setter.call(input, String(v));
			input.dispatchEvent(new Event('input', { bubbles: true }));
			out.value = String(v);
		});
		input.insertAdjacentElement('afterend', out);
	}

	// A Group always holds exactly one set of sub fields, so open it instead of showing an empty state.
	function openGroup(field) {
		var add = field.querySelector(':scope > .cf-field__body > .cf-complex__placeholder .cf-complex__inserter-button');
		if (add) add.click();
	}

	// ---- Icon Picker -------------------------------------------------------------------------------------------------
	// The field is a Carbon text field holding an icon's class(es). It is hidden and replaced by a button that shows the
	// chosen icon and opens a searchable grid of icons. The icon lists (Dashicons, Font Awesome Free) are fetched once,
	// the first time a picker is opened, and Font Awesome's stylesheet is added to the page only when it is needed.
	var iconCfg = window.fieldengineIcons || {};
	var iconText = iconCfg.text || {};
	var iconLists = {};
	var iconItems = {};
	var faCssAdded = false;
	var openPicker = null;
	var ICON_CHUNK = 150;
	var FA_STYLES = { s: 'solid', r: 'regular', b: 'brands' };

	function addFaCss() {
		if (faCssAdded || !iconCfg.faCss) return;
		faCssAdded = true;
		var link = document.createElement('link');
		link.rel = 'stylesheet';
		link.href = iconCfg.faCss;
		document.head.appendChild(link);
	}

	// Every icon of a library as { value, cls, label, text } where value is what gets saved and cls draws it.
	function loadIconList(lib) {
		if (!iconLists[lib]) {
			if (lib === 'fontawesome') addFaCss();
			iconLists[lib] = fetch(iconCfg[lib], { credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (rows) {
					var out = [];
					rows.forEach(function (row) {
						if (lib === 'dashicons') {
							out.push({ value: 'dashicons-' + row[0], cls: 'dashicons dashicons-' + row[0], label: row[1], text: (row[0] + ' ' + row[1]).toLowerCase(), lib: lib });
							return;
						}
						var text = (row[0] + ' ' + row[1] + ' ' + row[3]).toLowerCase();
						row[2].split('').forEach(function (flag) {
							var style = FA_STYLES[flag];
							var cls = 'fa-' + style + ' fa-' + row[0];
							out.push({ value: cls, cls: cls, label: row[1] + (style === 'solid' ? '' : ' (' + style + ')'), text: text, lib: lib });
						});
					});
					if (lib === 'fontawesome') {
						// Without a search, lead with the everyday solid icons; number-named icons and brand logos come last.
						var rank = function (it) {
							var name = it.cls.replace(/^fa-\w+ fa-/, '');
							return (it.cls.indexOf('fa-solid') === 0 ? 0 : it.cls.indexOf('fa-regular') === 0 ? 1 : 2) * 2 + (/^\d/.test(name) ? 1 : 0);
						};
						out = out.map(function (it, i) { return [rank(it), i, it]; })
							.sort(function (a, b) { return a[0] - b[0] || a[1] - b[1]; })
							.map(function (x) { return x[2]; });
					}
					iconItems[lib] = out;
					return out;
				});
		}
		return iconLists[lib];
	}

	// The classes that draw a saved value, and a readable name for it.
	function iconClass(value) {
		return value.indexOf('dashicons-') === 0 ? 'dashicons ' + value : value;
	}
	function iconName(value) {
		var slug = value.indexOf('dashicons-') === 0 ? value.slice(10) : value.replace(/^fa-(solid|regular|brands) fa-/, '');
		return slug.split('-').map(function (w) { return w.charAt(0).toUpperCase() + w.slice(1); }).join(' ');
	}

	function setInputValue(input, value) {
		// React tracks the value itself, so go through the native setter and let the event reach its handler.
		Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set.call(input, value);
		input.dispatchEvent(new Event('input', { bubbles: true }));
		input.dispatchEvent(new Event('change', { bubbles: true }));
	}

	function makeEl(tag, cls, text) {
		var el = document.createElement(tag);
		if (cls) el.className = cls;
		if (text) el.textContent = text;
		return el;
	}

	// Puts a popup that is absolutely positioned inside `host` where there is room for it: below `anchor` when it fits,
	// otherwise above it (the class `upClass` flips the CSS). `shrink`, if given, is a scrolling element inside the popup
	// that is cut down when neither side has full room. Sideways the popup starts at the host's left edge and slides left
	// if it would run past the right edge of the visible area. That area is the nearest scrolling container (the block
	// editor's meta box area, a modal) or the window.
	function fitPopup(popup, host, anchor, upClass, shrink) {
		popup.classList.remove(upClass);
		popup.style.left = '';
		popup.style.maxWidth = '';
		if (shrink) shrink.style.maxHeight = '';
		var gap = 4;
		var margin = 8;
		var area = { top: 0, bottom: window.innerHeight, left: 0, right: window.innerWidth };
		for (var n = host.parentElement; n && n !== document.body; n = n.parentElement) {
			if (/(auto|scroll)/.test(getComputedStyle(n).overflowY)) {
				var r = n.getBoundingClientRect();
				area = { top: Math.max(0, r.top), bottom: Math.min(window.innerHeight, r.bottom), left: Math.max(0, r.left), right: Math.min(window.innerWidth, r.right) };
				break;
			}
		}
		var b = anchor.getBoundingClientRect();
		var below = area.bottom - b.bottom - gap - margin;
		var above = b.top - area.top - gap - margin;
		var need = popup.offsetHeight;
		// Above only if there is room for all of it there (or it can shrink to the larger side). Overflow past the top of a
		// scrolling area cannot be scrolled to, while overflow below can, so a popup that fits nowhere goes below.
		var up = need > below && (above >= need || (!!shrink && above > below));
		var room = up ? above : below;
		if (shrink && need > room) shrink.style.maxHeight = Math.max(96, room - (need - shrink.offsetHeight)) + 'px';
		popup.classList.toggle(upClass, up);

		popup.style.maxWidth = Math.max(240, area.right - area.left - 2 * margin) + 'px';
		var u = host.getBoundingClientRect();
		var want = Math.min(Math.max(u.left, area.left + margin), area.right - margin - popup.offsetWidth);
		popup.style.left = Math.round(want - u.left) + 'px';
		return popup.offsetHeight <= room;
	}

	function initIconPicker(input) {
		var box = input.closest('.fieldengine-icon-picker');
		if (!box || input.dataset.fieldengineIcon) return;
		input.dataset.fieldengineIcon = '1';

		var libs = ['fontawesome', 'dashicons'].filter(function (l) { return box.classList.contains('fieldengine-icons-' + l); });
		if (!libs.length) libs = ['fontawesome', 'dashicons'];
		var tab = 'all';
		var query = '';
		var list = [];
		var shown = 0;
		var timer = null;
		var isOpen = false;

		var ui = makeEl('div', 'fieldengine-ip');
		var bar = makeEl('div', 'fieldengine-ip__bar');
		var button = makeEl('button', 'fieldengine-ip__button');
		button.type = 'button';
		button.setAttribute('aria-haspopup', 'dialog');
		button.setAttribute('aria-expanded', 'false');
		var preview = makeEl('span', 'fieldengine-ip__preview');
		preview.setAttribute('aria-hidden', 'true');
		var name = makeEl('span', 'fieldengine-ip__name');
		var caret = makeEl('span', 'fieldengine-ip__caret');
		caret.setAttribute('aria-hidden', 'true');
		button.append(preview, name, caret);
		var clear = makeEl('button', 'fieldengine-ip__clear', '×');
		clear.type = 'button';
		clear.setAttribute('aria-label', iconText.clear || 'Clear icon');
		clear.title = iconText.clear || 'Clear icon';
		bar.append(button, clear);

		var panel = makeEl('div', 'fieldengine-ip__panel');
		panel.hidden = true;
		panel.setAttribute('role', 'dialog');
		panel.setAttribute('aria-label', iconText.choose || 'Choose an icon');
		var search = makeEl('input', 'fieldengine-ip__search');
		search.type = 'search';
		search.placeholder = iconText.search || 'Search icons';
		search.setAttribute('aria-label', iconText.search || 'Search icons');
		search.autocomplete = 'off';
		panel.appendChild(search);
		var tabs = makeEl('div', 'fieldengine-ip__tabs');
		var tabButtons = {};
		if (libs.length > 1) {
			[['all', iconText.all || 'All'], ['fontawesome', iconText.fa || 'Font Awesome'], ['dashicons', iconText.dash || 'Dashicons']].forEach(function (t) {
				var b = makeEl('button', 'fieldengine-ip__tab', t[1]);
				b.type = 'button';
				b.dataset.tab = t[0];
				tabButtons[t[0]] = b;
				tabs.appendChild(b);
			});
			panel.appendChild(tabs);
		}
		var grid = makeEl('div', 'fieldengine-ip__grid');
		grid.setAttribute('role', 'listbox');
		panel.appendChild(grid);
		ui.append(bar, panel);

		input.hidden = true;
		input.insertAdjacentElement('afterend', ui);

		// Shows the saved value on the button.
		function refresh() {
			var value = input.value || '';
			preview.className = 'fieldengine-ip__preview' + (value ? ' ' + iconClass(value) : '');
			name.textContent = value ? iconName(value) : (iconText.choose || 'Choose an icon');
			name.classList.toggle('is-empty', !value);
			clear.hidden = !value;
			button.title = value;
			if (value && value.indexOf('fa-') === 0) addFaCss();
		}

		function cell(item) {
			var b = makeEl('button', 'fieldengine-ip__cell');
			b.type = 'button';
			b.dataset.value = item.value;
			b.title = item.label;
			b.setAttribute('role', 'option');
			b.setAttribute('aria-label', item.label);
			b.setAttribute('aria-selected', item.value === input.value ? 'true' : 'false');
			b.tabIndex = -1;
			var i = makeEl('span', item.cls);
			i.setAttribute('aria-hidden', 'true');
			b.appendChild(i);
			return b;
		}

		function draw(more) {
			if (!more) {
				grid.textContent = '';
				shown = 0;
				grid.scrollTop = 0;
			}
			var next = list.slice(shown, shown + ICON_CHUNK);
			var frag = document.createDocumentFragment();
			next.forEach(function (item) { frag.appendChild(cell(item)); });
			grid.appendChild(frag);
			shown += next.length;
			if (!list.length) grid.appendChild(makeEl('p', 'fieldengine-ip__empty', iconText.none || 'No icons found'));
			// Exactly one cell is a tab stop: the chosen icon, or the first.
			var stop = grid.querySelector('[aria-selected="true"]') || grid.querySelector('.fieldengine-ip__cell');
			if (stop) stop.tabIndex = 0;
		}

		function filter() {
			var words = query.toLowerCase().split(/\s+/).filter(Boolean);
			var hadFocus = grid.contains(document.activeElement);
			list = [];
			libs.forEach(function (lib) {
				if (tab !== 'all' && tab !== lib) return;
				(iconItems[lib] || []).forEach(function (item) {
					for (var i = 0; i < words.length; i++) if (item.text.indexOf(words[i]) === -1) return;
					list.push(item);
				});
			});
			if (words.length) {
				// Icons whose name is the search come first, then names starting with it, then names containing it, then keyword matches.
				var q = words[0];
				var score = function (item) {
					var n = item.value.replace(/^(dashicons-|fa-\w+ fa-)/, '');
					return n === q ? 0 : n.indexOf(q) === 0 ? 1 : n.indexOf(q) > -1 ? 2 : 3;
				};
				list = list.map(function (item, i) { return [score(item), i, item]; })
					.sort(function (a, b) { return a[0] - b[0] || a[1] - b[1]; })
					.map(function (x) { return x[2]; });
			}
			draw(false);
			// Redrawing the grid drops a focused icon; hand focus back to the search box instead of losing it.
			if (hadFocus) search.focus();
		}

		function markTabs() {
			Object.keys(tabButtons).forEach(function (k) {
				tabButtons[k].setAttribute('aria-pressed', k === tab ? 'true' : 'false');
			});
		}

		function close(focusButton) {
			if (!isOpen) return;
			isOpen = false;
			panel.hidden = true;
			button.setAttribute('aria-expanded', 'false');
			if (openPicker === close) openPicker = null;
			if (focusButton) button.focus();
		}

		function place() {
			fitPopup(panel, ui, bar, 'fieldengine-ip__panel--up', grid);
		}

		function open() {
			if (openPicker && openPicker !== close) openPicker(false);
			openPicker = close;
			isOpen = true;
			search.value = '';
			query = '';
			button.setAttribute('aria-expanded', 'true');
			markTabs();
			// The panel appears once the icon lists are in, so it is drawn and placed in one go.
			Promise.all(libs.map(loadIconList)).then(function () {
				if (!isOpen) return;
				panel.hidden = false;
				filter();
				place();
				search.focus({ preventScroll: true });
				var chosen = grid.querySelector('[aria-selected="true"]');
				if (chosen) chosen.scrollIntoView({ block: 'nearest' });
				// If neither side has full room (a short scrolling area), bring the panel into view.
				panel.scrollIntoView({ block: 'nearest' });
			});
		}

		function choose(value) {
			setInputValue(input, value);
			close(true);
		}

		button.addEventListener('click', function () { if (isOpen) close(false); else open(); });
		clear.addEventListener('click', function () { setInputValue(input, ''); button.focus(); });
		search.addEventListener('input', function () {
			clearTimeout(timer);
			timer = setTimeout(function () { query = search.value; filter(); }, 80);
		});
		tabs.addEventListener('click', function (e) {
			var b = e.target.closest('.fieldengine-ip__tab');
			if (!b) return;
			tab = b.dataset.tab;
			markTabs();
			filter();
		});
		grid.addEventListener('click', function (e) {
			var c = e.target.closest('.fieldengine-ip__cell');
			if (c) choose(c.dataset.value);
		});
		grid.addEventListener('scroll', function () {
			if (shown < list.length && grid.scrollTop + grid.clientHeight >= grid.scrollHeight - 60) draw(true);
		});
		// Keyboard: arrows move over the grid (up and down by a row), Escape closes, Enter in the search box never submits the post form.
		panel.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				e.preventDefault();
				e.stopPropagation();
				close(true);
				return;
			}
			if (e.target === search && e.key === 'Enter') {
				e.preventDefault();
				return;
			}
			var cells = Array.prototype.slice.call(grid.querySelectorAll('.fieldengine-ip__cell'));
			var at = cells.indexOf(document.activeElement);
			var move = { ArrowRight: 1, ArrowLeft: -1, Home: -Infinity, End: Infinity }[e.key];
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				if (e.target === search && e.key === 'ArrowDown' && cells.length) { e.preventDefault(); cells[0].tabIndex = 0; cells[0].focus(); return; }
				if (at < 0) return;
				var cols = cells.filter(function (c) { return c.offsetTop === cells[0].offsetTop; }).length || 1;
				move = e.key === 'ArrowDown' ? cols : -cols;
			}
			if (move === undefined || at < 0) return;
			e.preventDefault();
			var to = move === Infinity ? cells.length - 1 : move === -Infinity ? 0 : Math.max(0, Math.min(cells.length - 1, at + move));
			if (to >= cells.length - 1 && shown < list.length) { draw(true); cells = Array.prototype.slice.call(grid.querySelectorAll('.fieldengine-ip__cell')); }
			cells[at].tabIndex = -1;
			cells[to].tabIndex = 0;
			cells[to].focus();
		});
		document.addEventListener('mousedown', function (e) {
			if (isOpen && !ui.contains(e.target)) close(false);
		});
		window.addEventListener('resize', function () { if (isOpen && !panel.hidden) place(); });
		// The value can also change from outside (Carbon re-rendering a row), so keep the button in step.
		input.addEventListener('input', refresh);
		refresh();
	}

	// ---- Date, time and date-time fields -----------------------------------------------------------------------------
	// Carbon draws these with Flatpickr. They get a clear button, and the calendar opens where there is room for it
	// (above the field near the bottom of a scrolling area) instead of always dropping over the fields below.
	function initDateField(field, tries) {
		var wrap = field.querySelector('.flatpickr-wrapper');
		if (!wrap || wrap.querySelector('.fieldengine-dp-clear')) return;
		// Flatpickr keeps its instance on the element Carbon marked as the wrapper (data-wrap).
		var source = wrap.querySelector('.cf-datetime__inner');
		var shown = wrap.querySelector('input.cf-datetime__input[type="text"]');
		var picker = source && source._flatpickr;
		if (!picker || !shown) {
			// Flatpickr is set up just after the field is drawn.
			if ((tries || 0) < 10) setTimeout(function () { initDateField(field, (tries || 0) + 1); }, 150);
			return;
		}
		var clear = makeEl('button', 'fieldengine-dp-clear', '×');
		clear.type = 'button';
		clear.setAttribute('aria-label', iconText.clearDate || 'Clear');
		clear.title = iconText.clearDate || 'Clear';
		var toggle = wrap.querySelector('.cf-datetime__button');
		(toggle || shown).insertAdjacentElement('afterend', clear);

		function sync() { clear.hidden = !shown.value; }
		clear.addEventListener('click', function () { picker.clear(); });
		picker.config.onChange.push(sync);
		picker.config.onValueUpdate.push(sync);
		picker.config.onOpen.push(function () {
			var fits = fitPopup(picker.calendarContainer, wrap, wrap, 'fieldengine-dp-up', null);
			// In a scrolling area too short for the whole calendar, line its top edge up so the month header is visible.
			picker.calendarContainer.scrollIntoView({ block: fits ? 'nearest' : 'start' });
		});
		sync();
	}

	// ---- Colour fields -----------------------------------------------------------------------------------------------
	// Carbon's button always says "Select a color". Show the chosen value on it instead, hand the swatch its colour as a
	// CSS variable so transparency shows over a checkerboard, and hide the clear button while nothing is chosen. The
	// picker itself is untouched.
	function initColorField(field) {
		var inner = field.querySelector('.cf-color__inner');
		if (!inner || inner.dataset.fieldengineColor) return;
		var input = inner.querySelector('input[type="hidden"]');
		var preview = inner.querySelector('.cf-color__preview');
		var text = inner.querySelector('.cf-color__toggle-text');
		var reset = inner.querySelector('.cf-color__reset');
		if (!input || !preview || !text || !reset) return;
		inner.dataset.fieldengineColor = '1';
		var placeholder = text.textContent;

		function sync() {
			var value = input.value || '';
			var css = value || 'transparent';
			if (preview.style.getPropertyValue('--fieldengine-c') !== css) preview.style.setProperty('--fieldengine-c', css);
			if (text.textContent !== (value || placeholder)) text.textContent = value || placeholder;
			text.classList.toggle('is-empty', !value);
			reset.hidden = !value;
		}
		// Carbon updates the swatch's inline colour whenever the value changes, so that is the cue to catch up.
		new MutationObserver(sync).observe(preview, { attributes: true, attributeFilter: ['style'] });
		sync();
	}

	// ---- Google Map ---------------------------------------------------------------------------------------------------
	// Without an API key Google replaces the map with an error box. Say why above the field, and where the key goes.
	function initMapNotice(field) {
		// wp_localize_script turns false into "" and true into "1", so "no key" is exactly the empty string.
		if (iconCfg.hasMapKey !== '' || field.querySelector(':scope > .fieldengine-map-notice')) return;
		var body = field.querySelector(':scope > .cf-field__body');
		if (!body) return;
		var notice = makeEl('p', 'fieldengine-map-notice', (iconText.mapNoKey || 'Google Maps needs an API key before it can show the map.') + ' ');
		var add = iconText.mapAddKey || 'Add your key under Tools & Settings.';
		if (iconCfg.toolsUrl) {
			var link = makeEl('a', '', add);
			link.href = iconCfg.toolsUrl;
			notice.appendChild(link);
		} else {
			notice.appendChild(document.createTextNode(add));
		}
		field.insertBefore(notice, body);
	}

	// ---- Repeater shown as a table ----------------------------------------------------------------------------------
	// A repeater whose display is "Table" is laid out by the stylesheet: each row becomes a line of cells. What CSS cannot
	// do is the heading line, so it is built here from the sub field labels of the first row, and the column count is
	// handed to the stylesheet as a variable. Rows come and go as Carbon redraws, so this runs on every change.
	function syncTable(field) {
		var body = field.querySelector(':scope > .cf-field__body');
		var groups = body && body.querySelector(':scope > .cf-complex__groups');
		var head = body && body.querySelector(':scope > .fieldengine-tbl-head');
		var first = groups && groups.querySelector(':scope > .cf-complex__group');
		if (!first) {
			if (head) head.remove();
			return;
		}
		var cells = first.querySelectorAll(':scope > .cf-complex__group-body > .cf-field');
		var labels = Array.prototype.map.call(cells, function (cell) {
			var label = cell.querySelector('.cf-field__label');
			return label ? label.textContent : '';
		});
		field.style.setProperty('--fieldengine-cols', String(Math.max(1, labels.length)));
		var signature = labels.join('\u0001');
		if (head && head.dataset.signature === signature) return;
		if (!head) {
			head = makeEl('div', 'fieldengine-tbl-head');
			// The labels stay in every row for screen readers, so the heading line is only for the eye.
			head.setAttribute('aria-hidden', 'true');
			body.insertBefore(head, groups);
		}
		head.dataset.signature = signature;
		head.textContent = '';
		head.appendChild(makeEl('span', 'fieldengine-tbl-head__spacer'));
		labels.forEach(function (text) { head.appendChild(makeEl('span', 'fieldengine-tbl-head__cell', text)); });
		head.appendChild(makeEl('span', 'fieldengine-tbl-head__spacer'));
	}

	// A table needs about this much room per column, plus the number and action columns. Narrower than that (a phone, a
	// narrow editor) it falls back to stacked rows instead of running off the side.
	var TABLE_COLUMN = 120;
	var TABLE_EDGES = 128;

	function initRepeaterTable(field) {
		if (field.dataset.fieldengineTable) return;
		field.dataset.fieldengineTable = '1';
		var body = field.querySelector(':scope > .cf-field__body');
		if (!body) return;
		function fit() {
			var cols = parseInt(field.style.getPropertyValue('--fieldengine-cols'), 10) || 1;
			field.classList.toggle('fieldengine-tbl-narrow', body.clientWidth > 0 && body.clientWidth < cols * TABLE_COLUMN + TABLE_EDGES);
		}
		new MutationObserver(function () { syncTable(field); fit(); }).observe(body, { childList: true, subtree: true });
		if (window.ResizeObserver) new ResizeObserver(fit).observe(body);
		syncTable(field);
		fit();
	}

	// The layout menu of a flexible content field opens below its button, or above it when there is no room there.
	document.addEventListener('click', function (e) {
		var button = e.target.closest && e.target.closest('.cf-complex__inserter-button');
		var host = button && button.closest('.cf-complex__inserter');
		if (!host) return;
		// Carbon shows the menu as part of handling this click, so look for it once that has been drawn.
		requestAnimationFrame(function () {
			var menu = host.querySelector('.cf-complex__inserter-menu');
			if (!menu || menu.hidden) return;
			var fits = fitPopup(menu, host, button, 'fieldengine-menu-up', null);
			menu.scrollIntoView({ block: fits ? 'nearest' : 'start' });
		});
	});

	// An accordion heading opens and closes the fields after it, up to the next accordion heading. The fields belong to
	// Carbon (React), so the state is kept on the heading and mirrored onto its siblings as a data attribute.
	function applyAccordions(parent) {
		var closed = false;
		Array.prototype.forEach.call(parent.children, function (el) {
			if (el.classList.contains('fieldengine-accordion')) {
				if (!el.dataset.fieldengineAccInit) {
					el.dataset.fieldengineAccInit = '1';
					el.dataset.fieldengineAccOpen = el.classList.contains('fieldengine-accordion--open') ? '1' : '0';
					el.setAttribute('role', 'button');
					el.setAttribute('tabindex', '0');
				}
				closed = el.dataset.fieldengineAccOpen !== '1';
				el.setAttribute('aria-expanded', closed ? 'false' : 'true');
			} else if (closed) {
				el.setAttribute('data-fieldengine-acc-closed', '1');
			} else {
				el.removeAttribute('data-fieldengine-acc-closed');
			}
		});
	}

	function toggleAccordion(el) {
		el.dataset.fieldengineAccOpen = el.dataset.fieldengineAccOpen === '1' ? '0' : '1';
		applyAccordions(el.parentElement);
	}

	document.addEventListener('click', function (e) {
		var head = e.target.closest && e.target.closest('.cf-field.fieldengine-accordion');
		if (head) toggleAccordion(head);
	});
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Enter' && e.key !== ' ') return;
		var head = e.target.classList && e.target.classList.contains('fieldengine-accordion') ? e.target : null;
		if (!head) return;
		e.preventDefault();
		toggleAccordion(head);
	});

	// Text prepend / append: the text is hex in a class (fieldengine-pre-… / fieldengine-app-…), shown as a label beside the input.
	function initAffixes(field) {
		var input = field.querySelector('.cf-field__body > input, .cf-text__input');
		if (!input || !input.parentNode || field.dataset.fieldengineAffix) return;
		field.dataset.fieldengineAffix = '1';
		[['pre', 'fieldengine-affix--pre', true], ['app', 'fieldengine-affix--app', false]].forEach(function (a) {
			var cls = Array.prototype.find.call(field.classList, function (c) { return c.indexOf('fieldengine-' + a[0] + '-') === 0; });
			if (!cls) return;
			var hex = cls.slice(('fieldengine-' + a[0] + '-').length), bytes = [];
			for (var i = 0; i + 1 < hex.length; i += 2) bytes.push(parseInt(hex.substr(i, 2), 16));
			var span = document.createElement('span');
			span.className = 'fieldengine-affix ' + a[1];
			try { span.textContent = new TextDecoder().decode(new Uint8Array(bytes)); } catch (e) { return; }
			input.parentNode.insertBefore(span, a[2] ? input : input.nextSibling);
		});
		input.parentNode.classList.add('fieldengine-has-affix');
	}

	function scan(root) {
		var scope = root.querySelectorAll ? root : document;
		scope.querySelectorAll('.cf-field.cf-text[class*="fieldengine-pre-"], .cf-field.cf-text[class*="fieldengine-app-"]').forEach(initAffixes);
		scope.querySelectorAll('.fieldengine-ui-range input[type="range"]').forEach(enhance);
		scope.querySelectorAll('.fieldengine-icon-picker input[type="text"]').forEach(initIconPicker);
		scope.querySelectorAll('.cf-field.cf-date, .cf-field.cf-time, .cf-field.cf-date-time').forEach(function (f) { initDateField(f); });
		scope.querySelectorAll('.cf-field.cf-color').forEach(initColorField);
		scope.querySelectorAll('.cf-field.cf-map').forEach(initMapNotice);
		scope.querySelectorAll('.cf-field.cf-complex.fieldengine-repeater-table').forEach(initRepeaterTable);
		new Set(Array.prototype.map.call(scope.querySelectorAll('.cf-field.fieldengine-accordion'), function (el) { return el.parentElement; })).forEach(applyAccordions);
		scope.querySelectorAll('.cf-field.fieldengine-ui-group').forEach(openGroup);
		if (root.matches && root.matches('.cf-field.fieldengine-ui-group')) openGroup(root);
	}

	document.addEventListener('input', function (e) {
		var t = e.target;
		if (t && t.dataset && t.dataset.fieldengineRange) {
			var out = t.nextElementSibling;
			if (out && out.classList.contains('fieldengine-range-value') && out.value !== t.value) out.value = t.value;
		}
	});


	// Carbon closes the colour picker on any mousedown outside the field's own element, but WordPress renders the
	// picker popover elsewhere, so every click inside it closed it before a colour was chosen. While a mousedown is
	// inside the popover, Carbon's document-level handler is told the click came from the field's toggle button, and
	// the real target is restored one step later (the root element sits after document in the capture order).
	var colorToggle = null;
	window.addEventListener('mousedown', function (e) {
		var t = e.target;
		if (!t || !t.closest) return;
		var toggle = t.closest('.cf-color__toggle');
		if (toggle) colorToggle = toggle;
		if (colorToggle && t.closest('.cf-color__picker')) {
			Object.defineProperty(e, 'target', { value: colorToggle, configurable: true });
		}
	}, true);
	document.documentElement.addEventListener('mousedown', function (e) {
		if (Object.prototype.hasOwnProperty.call(e, 'target')) delete e.target;
	}, true);

	// Escape closes the colour picker, as it does the other pickers. Carbon only closes it on a click outside its field, so
	// Escape is turned into one, and focus goes back to the field's button.
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape' || !document.querySelector('.cf-color__picker')) return;
		e.preventDefault();
		document.body.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
		if (colorToggle) colorToggle.focus();
	});


	// The block editor saves meta boxes in the background; when that finishes, show anything the server refused to save.
	function watchMetaBoxSave() {
		if (!window.wp || !wp.data || !window.ajaxurl || !document.body.classList.contains('block-editor-page')) return;
		// The editor registers its stores after this script runs, so wait for them.
		if (!wp.data.select('core/edit-post') || !wp.data.select('core/notices')) {
			setTimeout(watchMetaBoxSave, 500);
			return;
		}
		var saving = false;
		function pull() {
			fetch(window.ajaxurl + '?action=fieldengine_validation_notice', { credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (!res || !res.success || !res.data.errors.length) return;
					wp.data.dispatch('core/notices').createErrorNotice(res.data.title + ' ' + res.data.errors.join(' '), { isDismissible: true });
				})
				.catch(function () {});
		}
		pull();
		wp.data.subscribe(function () {
			var now = !!wp.data.select('core/edit-post').isSavingMetaBoxes();
			if (saving && !now) pull();
			saving = now;
		});
	}

	function start() {
		scan(document);
		watchMetaBoxSave();
		new MutationObserver(function (list) {
			list.forEach(function (m) {
				// The icon grid adds a lot of nodes of its own; there is nothing in them to enhance.
				m.addedNodes.forEach(function (n) { if (n.nodeType === 1 && !(n.closest && n.closest('.fieldengine-ip'))) scan(n); });
			});
		}).observe(document.body, { childList: true, subtree: true });
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
	else start();
})();
