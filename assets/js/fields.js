/**
 * Visual Custom Fields: small runtime touches for fields on edit screens.
 * Range fields get a live value readout next to the slider. Carbon renders fields with React and
 * can add them later (repeater rows, blocks), so new sliders are picked up as they appear.
 */
(function () {
	'use strict';

	function enhance(input) {
		if (input.dataset.cfbRange) return;
		input.dataset.cfbRange = '1';
		var out = document.createElement('output');
		out.className = 'cfb-range-value';
		out.value = input.value;
		input.insertAdjacentElement('afterend', out);
	}

	// A Group always holds exactly one set of sub fields, so open it instead of showing an empty state.
	function openGroup(field) {
		var add = field.querySelector(':scope > .cf-field__body > .cf-complex__placeholder .cf-complex__inserter-button');
		if (add) add.click();
	}

	function scan(root) {
		var scope = root.querySelectorAll ? root : document;
		scope.querySelectorAll('.cfb-ui-range input[type="range"]').forEach(enhance);
		scope.querySelectorAll('.cf-field.cfb-ui-group').forEach(openGroup);
		if (root.matches && root.matches('.cf-field.cfb-ui-group')) openGroup(root);
	}

	document.addEventListener('input', function (e) {
		var t = e.target;
		if (t && t.dataset && t.dataset.cfbRange) {
			var out = t.nextElementSibling;
			if (out && out.classList.contains('cfb-range-value')) out.value = t.value;
		}
	});

	function start() {
		scan(document);
		new MutationObserver(function (list) {
			list.forEach(function (m) {
				m.addedNodes.forEach(function (n) { if (n.nodeType === 1) scan(n); });
			});
		}).observe(document.body, { childList: true, subtree: true });
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
	else start();
})();
