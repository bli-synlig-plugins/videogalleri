/* wpui tabs@1.0.0 */
(function () {
	'use strict';

	if (!window.Vg || !window.Vg.register) {
		return;
	}

	function tabFrom(node) {
		var el = node;
		while (el && el !== document) {
			if (el.getAttribute && el.getAttribute('role') === 'tab') {
				return el;
			}
			el = el.parentNode;
		}
		return null;
	}

	window.Vg.register('tabs', function (root) {
		var list = root.querySelector('[role="tablist"]');
		var tabs = root.querySelectorAll('[role="tab"]');
		var mq = window.matchMedia('(min-width: 960px)');

		function orient() {
			if (list) {
				list.setAttribute('aria-orientation', mq.matches ? 'vertical' : 'horizontal');
			}
		}

		function select(tab, focus) {
			var i;
			for (i = 0; i < tabs.length; i++) {
				var on = tabs[i] === tab;
				tabs[i].setAttribute('aria-selected', on ? 'true' : 'false');
				tabs[i].tabIndex = on ? 0 : -1;
				var panel = document.getElementById(tabs[i].getAttribute('aria-controls'));
				if (!panel) {
					continue;
				}
				if (on) {
					panel.removeAttribute('hidden');
				} else {
					panel.setAttribute('hidden', 'hidden');
				}
			}
			if (focus) {
				tab.focus();
			}
		}

		orient();
		if (mq.addEventListener) {
			mq.addEventListener('change', orient);
		}

		root.addEventListener('click', function (event) {
			var tab = tabFrom(event.target);
			if (tab && root.contains(tab)) {
				select(tab, true);
			}
		});

		root.addEventListener('keydown', function (event) {
			var current = tabFrom(event.target);
			if (!current) {
				return;
			}
			var vertical = mq.matches;
			var key = event.key;
			var next = null;
			var index = -1;
			var i;
			for (i = 0; i < tabs.length; i++) {
				if (tabs[i] === current) {
					index = i;
				}
			}
			if (key === 'ArrowDown' && vertical) {
				next = tabs[(index + 1) % tabs.length];
			} else if (key === 'ArrowUp' && vertical) {
				next = tabs[(index - 1 + tabs.length) % tabs.length];
			} else if (key === 'ArrowRight' && !vertical) {
				next = tabs[(index + 1) % tabs.length];
			} else if (key === 'ArrowLeft' && !vertical) {
				next = tabs[(index - 1 + tabs.length) % tabs.length];
			} else if (key === 'Home') {
				next = tabs[0];
			} else if (key === 'End') {
				next = tabs[tabs.length - 1];
			}
			if (next) {
				event.preventDefault();
				select(next, true);
			}
		});
	});
}());
