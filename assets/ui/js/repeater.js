/* wpui repeater@2.1.0 */
/* Repeater: add from <template>, move up/down, delete through Dialog. Open/close is accordion.js. */
(function () {
	'use strict';

	var Vgui = window.Vgui;
	if (!Vgui || !Vgui.register) {
		return;
	}

	var seq = 0;
	var REF_ATTRS = ['for', 'aria-controls', 'aria-labelledby', 'aria-describedby', 'list', 'form'];

	// Give every id in a new row a unique value and repoint references inside the row.
	function uniqueIds(row) {
		var token = 'n' + (++seq) + '-' + Date.now().toString(36);
		var map = {};
		var withId = row.querySelectorAll('[id]');
		var all = [row].concat(Array.prototype.slice.call(withId));
		var i;
		for (i = 0; i < all.length; i++) {
			var old = all[i].getAttribute('id');
			if (!old) {
				continue;
			}
			var next = old.indexOf('__INDEX__') !== -1 ? old.replace(/__INDEX__/g, token) : old + '-' + token;
			map[old] = next;
			all[i].setAttribute('id', next);
		}
		var refs = row.querySelectorAll('[' + REF_ATTRS.join('],[') + ']');
		for (i = 0; i < refs.length; i++) {
			for (var a = 0; a < REF_ATTRS.length; a++) {
				var value = refs[i].getAttribute(REF_ATTRS[a]);
				if (!value) {
					continue;
				}
				var parts = value.split(/\s+/);
				for (var p = 0; p < parts.length; p++) {
					if (map[parts[p]]) {
						parts[p] = map[parts[p]];
					}
				}
				refs[i].setAttribute(REF_ATTRS[a], parts.join(' '));
			}
		}
	}

	function format(template, values) {
		return String(template || '').replace(/%(\d)\$s/g, function (match, n) {
			var v = values[Number(n) - 1];
			return v === undefined ? match : String(v);
		});
	}

	Vgui.register('repeater', function (root) {
		var name = root.getAttribute('data-name') || '';
		var dialogId = root.getAttribute('data-dialog');
		var live = root.querySelector('[data-vgui-repeater-live]');

		// Looked up each time: the save bar's reset swaps the list element.
		function list() {
			return root.querySelector('.vgui-repeater__list');
		}

		function rows() {
			var l = list();
			if (!l) {
				return [];
			}
			return Array.prototype.filter.call(l.children, function (el) {
				return el.classList.contains('vgui-repeater-row');
			});
		}

		function announce(text) {
			if (!live || !text) {
				return;
			}
			live.textContent = '';
			setTimeout(function () {
				live.textContent = text;
			}, 50);
		}

		function changed() {
			root.dispatchEvent(new CustomEvent('vgui:change', { bubbles: true, detail: { repeater: root } }));
		}

		function escapeRe(text) {
			return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
		}

		// Numbers, names and button states follow the DOM order.
		function refresh() {
			var all = rows();
			var nameRe = name ? new RegExp('^' + escapeRe(name) + '\\[[^\\]]*\\]') : null;
			for (var i = 0; i < all.length; i++) {
				var row = all[i];
				var num = row.querySelector('.vgui-repeater-row__num');
				if (num) {
					num.textContent = (i + 1) + '.';
				}
				var up = row.querySelector('.vgui-repeater-row__up');
				var down = row.querySelector('.vgui-repeater-row__down');
				if (up) {
					up.disabled = i === 0;
				}
				if (down) {
					down.disabled = i === all.length - 1;
				}
				if (nameRe) {
					var named = row.querySelectorAll('[name]');
					for (var n = 0; n < named.length; n++) {
						var current = named[n].getAttribute('name');
						if (nameRe.test(current)) {
							named[n].setAttribute('name', current.replace(nameRe, name + '[' + i + ']'));
						}
					}
				}
			}
			var empty = root.querySelector('.vgui-repeater__empty');
			if (empty) {
				empty.hidden = all.length > 0;
			}
		}

		function syncTitle(row) {
			var source = row.querySelector('[data-row-title]');
			var title = row.querySelector('.vgui-repeater-row__title');
			if (!source || !title) {
				return;
			}
			var value = String(source.value || '').trim();
			title.textContent = value || title.getAttribute('data-untitled') || '';
		}

		function add() {
			var template = root.querySelector('.vgui-repeater__template');
			var l = list();
			if (!template || !l) {
				return;
			}
			var holder = document.createElement('div');
			holder.appendChild(document.importNode(template.content, true));
			var row = holder.querySelector('.vgui-repeater-row');
			if (!row) {
				return;
			}
			uniqueIds(row);
			var trigger = row.querySelector('.vgui-accordion__trigger');
			var panel = row.querySelector('.vgui-accordion__panel');
			if (trigger) {
				trigger.setAttribute('aria-expanded', 'true');
			}
			if (panel) {
				panel.removeAttribute('hidden');
			}
			l.appendChild(row);
			refresh();
			document.dispatchEvent(new CustomEvent('vgui:init', { detail: { root: row } }));
			var first = panel ? panel.querySelector('input:not([type="hidden"]), textarea, select, button') : null;
			(first || trigger).focus();
			announce(root.getAttribute('data-msg-added'));
			changed();
		}

		function move(row, delta, button) {
			var all = rows();
			var from = all.indexOf(row);
			var to = from + delta;
			if (from < 0 || to < 0 || to >= all.length) {
				return;
			}
			var l = list();
			if (delta < 0) {
				l.insertBefore(row, all[to]);
			} else {
				l.insertBefore(row, all[to].nextSibling);
			}
			refresh();
			// Moving the node drops focus. Put it back, on the other arrow if this one is now disabled.
			var target = button;
			if (button.disabled) {
				target = row.querySelector(delta < 0 ? '.vgui-repeater-row__down' : '.vgui-repeater-row__up');
			}
			if (target && !target.disabled) {
				target.focus();
			} else {
				var trigger = row.querySelector('.vgui-accordion__trigger');
				if (trigger) {
					trigger.focus();
				}
			}
			announce(format(root.getAttribute('data-msg-moved'), [to + 1, all.length]));
			changed();
		}

		function remove(row) {
			var all = rows();
			var index = all.indexOf(row);
			row.parentNode.removeChild(row);
			refresh();
			var rest = rows();
			var next = rest[index] || rest[index - 1];
			var focus = next ? next.querySelector('.vgui-accordion__trigger') : root.querySelector('.vgui-repeater__add');
			if (focus) {
				focus.focus();
			}
			announce(root.getAttribute('data-msg-removed'));
			changed();
		}

		root.addEventListener('click', function (event) {
			var target = event.target;
			if (!target || !target.closest) {
				return;
			}
			var addBtn = target.closest('.vgui-repeater__add');
			if (addBtn && root.contains(addBtn) && addBtn.closest('.vgui-repeater') === root) {
				event.preventDefault();
				add();
				return;
			}
			var button = target.closest('.vgui-repeater-row__up, .vgui-repeater-row__down, .vgui-repeater-row__remove');
			if (!button || button.disabled) {
				return;
			}
			var row = button.closest('.vgui-repeater-row');
			if (!row || row.parentNode !== list()) {
				return;
			}
			event.preventDefault();
			if (button.classList.contains('vgui-repeater-row__up')) {
				move(row, -1, button);
			} else if (button.classList.contains('vgui-repeater-row__down')) {
				move(row, 1, button);
			} else if (Vgui.dialog && dialogId && document.getElementById(dialogId)) {
				Vgui.dialog.confirm(dialogId).then(function (ok) {
					if (ok) {
						remove(row);
					} else {
						button.focus();
					}
				});
			}
		});

		root.addEventListener('input', function (event) {
			var field = event.target;
			if (field && field.hasAttribute && field.hasAttribute('data-row-title')) {
				var row = field.closest('.vgui-repeater-row');
				if (row) {
					syncTitle(row);
				}
			}
		});

		// After the save bar restores the list.
		root.addEventListener('vgui:reset', function () {
			refresh();
		});

		refresh();
	});
}());
