/* wpui tabs@1.1.1 */
(function () {
	'use strict';

	if (!window.Vgui || !window.Vgui.register) {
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

	window.Vgui.register('tabs', function (root) {
		var list = root.querySelector('[role="tablist"]');
		// Only this root's own tabs: a Tabs component nested in a panel has its own root and list.
		var tabs = list ? list.querySelectorAll('[role="tab"]') : [];

		function own(tab) {
			var el = tab;
			while (el && el !== root) {
				if (el.getAttribute && el.getAttribute('role') === 'tablist') {
					return el === list;
				}
				el = el.parentNode;
			}
			return false;
		}
		var mq = window.matchMedia('(min-width: 960px)');

		var scroller = list && list.classList.contains('vgui-tabs__list') ? list : null;

		function orient() {
			if (list) {
				list.setAttribute('aria-orientation', mq.matches ? 'vertical' : 'horizontal');
			}
			overflow();
		}

		// Marks which edges of the horizontal list are cut off; the CSS fades those edges.
		function overflow() {
			if (!scroller) {
				return;
			}
			var max = scroller.scrollWidth - scroller.clientWidth;
			var state = '';
			if (!mq.matches && max > 1) {
				var x = Math.abs(scroller.scrollLeft);
				var atStart = x <= 1;
				var atEnd = x >= max - 1;
				state = atStart ? 'end' : (atEnd ? 'start' : 'both');
			}
			if (state) {
				scroller.setAttribute('data-overflow', state);
			} else {
				scroller.removeAttribute('data-overflow');
			}
		}

		// Scrolls the list (never the page) so the tab is fully visible.
		function reveal(tab) {
			if (!scroller || mq.matches) {
				return;
			}
			var pad = 40;
			var box = scroller.getBoundingClientRect();
			var rect = tab.getBoundingClientRect();
			var left = rect.left - box.left + scroller.scrollLeft;
			var right = left + rect.width;
			if (left - pad < scroller.scrollLeft) {
				scroller.scrollLeft = Math.max(0, left - pad);
			} else if (right + pad > scroller.scrollLeft + scroller.clientWidth) {
				scroller.scrollLeft = right + pad - scroller.clientWidth;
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
			reveal(tab);
		}

		orient();
		if (mq.addEventListener) {
			mq.addEventListener('change', orient);
		} else if (mq.addListener) {
			mq.addListener(orient);
		}
		if (scroller) {
			scroller.addEventListener('scroll', overflow, { passive: true });
			if (typeof ResizeObserver === 'function') {
				new ResizeObserver(overflow).observe(scroller);
			} else {
				window.addEventListener('resize', overflow);
			}
			var current = scroller.querySelector('[aria-selected="true"]');
			if (current) {
				reveal(current);
				overflow();
			}
		}

		root.addEventListener('click', function (event) {
			var tab = tabFrom(event.target);
			if (tab && own(tab)) {
				select(tab, true);
			}
		});

		root.addEventListener('keydown', function (event) {
			var current = tabFrom(event.target);
			if (!current || !own(current)) {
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
