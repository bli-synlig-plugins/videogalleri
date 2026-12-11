/* wpui core@1.2.1 */
/* kodekassa-ui core. Behaviour roots use data-vgui. */
(function () {
	'use strict';

	var root = window.Vgui = window.Vgui || {};
	var seen = typeof WeakSet === 'function' ? new WeakSet() : null;
	var inits = {};

	root.register = function (name, init) {
		inits[name] = init;
	};

	function mark(el) {
		if (!seen) {
			if (el.getAttribute('data-vgui-ready') === '1') {
				return false;
			}
			el.setAttribute('data-vgui-ready', '1');
			return true;
		}
		if (seen.has(el)) {
			return false;
		}
		seen.add(el);
		return true;
	}

	root.scan = function (scope) {
		var base = scope || document;
		var nodes = [];
		if (base.nodeType === 1 && base.hasAttribute && base.hasAttribute('data-vgui')) {
			nodes.push(base);
		}
		if (base.querySelectorAll) {
			var found = base.querySelectorAll('[data-vgui]');
			for (var i = 0; i < found.length; i++) {
				nodes.push(found[i]);
			}
		}
		for (var n = 0; n < nodes.length; n++) {
			var el = nodes[n];
			var name = el.getAttribute('data-vgui');
			if (!name || !inits[name] || !mark(el)) {
				continue;
			}
			inits[name](el);
		}
	};

	function onReady() {
		root.scan(document);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', onReady);
	} else {
		onReady();
	}

	document.addEventListener('vgui:init', function (event) {
		var detail = event && event.detail ? event.detail : {};
		root.scan(detail.root || document);
	});
}());
