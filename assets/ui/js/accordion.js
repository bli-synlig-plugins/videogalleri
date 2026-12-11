/* wpui accordion@1.3.0 */
(function () {
	'use strict';

	if (!window.Vgui || !window.Vgui.register) {
		return;
	}

	function control(node, name) {
		var el = node;
		while (el && el !== document) {
			if (el.getAttribute && el.getAttribute(name)) {
				return el;
			}
			el = el.parentNode;
		}
		return null;
	}

	window.Vgui.register('accordion', function (root) {
		var multiple = root.getAttribute('data-multiple') !== 'false';

		function setOpen(trigger, open) {
			var panel = document.getElementById(trigger.getAttribute('aria-controls'));
			trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (!panel) {
				return;
			}
			if (open) {
				panel.removeAttribute('hidden');
			} else {
				panel.setAttribute('hidden', 'hidden');
			}
		}

		function triggers() {
			return root.querySelectorAll('.vgui-accordion__trigger');
		}

		root.addEventListener('click', function (event) {
			var tool = control(event.target, 'data-vgui-accordion');
			if (tool && root.contains(tool)) {
				var mode = tool.getAttribute('data-vgui-accordion');
				var all = triggers();
				var i;
				for (i = 0; i < all.length; i++) {
					setOpen(all[i], mode === 'open-all');
				}
				return;
			}
			var trigger = control(event.target, 'aria-controls');
			if (!trigger || !root.contains(trigger) || !trigger.classList || !trigger.classList.contains('vgui-accordion__trigger')) {
				return;
			}
			var open = trigger.getAttribute('aria-expanded') !== 'true';
			if (!multiple && open) {
				var rest = triggers();
				var n;
				for (n = 0; n < rest.length; n++) {
					if (rest[n] !== trigger) {
						setOpen(rest[n], false);
					}
				}
			}
			setOpen(trigger, open);
		});
	});
}());
