/* wpui repeater@2.3.1 */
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

	// Set one field from code, the way a person would: the save bar and live titles follow.
	function setValue(el, value) {
		var media = el.closest('.vgui-media-field');
		if (media && Vgui.mediaField) {
			Vgui.mediaField.set(media, value);
			return;
		}
		var combo = el.closest('.vgui-combo');
		if (combo && Vgui.combobox && el.type === 'hidden') {
			if (value && typeof value === 'object') {
				Vgui.combobox.set(combo, value.value, value.label);
			} else {
				Vgui.combobox.set(combo, value);
			}
			return;
		}
		if (el.type === 'checkbox' || el.type === 'radio') {
			el.checked = value === true || value === 1 || value === '1' || value === 'true' || value === 'on';
		} else if (el.tagName === 'SELECT' && el.multiple && Array.isArray(value)) {
			for (var o = 0; o < el.options.length; o++) {
				el.options[o].selected = value.map(String).indexOf(el.options[o].value) !== -1;
			}
		} else {
			el.value = value === undefined || value === null ? '' : String(value);
		}
		el.dispatchEvent(new Event('input', { bubbles: true }));
		el.dispatchEvent(new Event('change', { bubbles: true }));
		// Components that paint from their input (Color Input) repaint on vgui:reset.
		if (el.closest('.vgui-color-input')) {
			el.dispatchEvent(new CustomEvent('vgui:reset', { bubbles: false }));
		}
	}

	function find(target) {
		var el = typeof target === 'string' ? document.getElementById(target) : target;
		var root = el && el.closest ? el.closest('.vgui-repeater') : null;
		if (root && Vgui.scan) {
			Vgui.scan(root);
		}
		return root && root.vgui_repeater ? root.vgui_repeater : null;
	}

	/*
	 * Vgui.repeater.add( el, values, options ) adds a row from the template and returns it.
	 *   values: { key: value } for the row's [data-field="key"] fields. A Media Field takes an
	 *   id or { id, url, name, meta }; a Combobox takes a value or { value, label }.
	 *   options: { open: false, focus: false } by default from code.
	 * Vgui.repeater.rows( el ) lists the rows. Vgui.repeater.remove( row ) deletes without asking.
	 * el is the .vgui-repeater root, an element inside it, or its id.
	 */
	Vgui.repeater = {
		add: function (target, values, options) {
			var api = find(target);
			return api ? api.add(values || {}, options) : null;
		},
		rows: function (target) {
			var api = find(target);
			return api ? api.rows() : [];
		},
		remove: function (row) {
			var api = row ? find(row) : null;
			if (api) {
				api.remove(row);
			}
		}
	};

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

		// values: { key: value } for [data-field="key"] in the new row. options: { open, focus }.
		function add(values, options) {
			var opts = options || {};
			var fromCode = values !== undefined;
			var template = root.querySelector('.vgui-repeater__template');
			var l = list();
			if (!template || !l) {
				return null;
			}
			var holder = document.createElement('div');
			holder.appendChild(document.importNode(template.content, true));
			var row = holder.querySelector('.vgui-repeater-row');
			if (!row) {
				return null;
			}
			uniqueIds(row);
			var trigger = row.querySelector('.vgui-accordion__trigger');
			var panel = row.querySelector('.vgui-accordion__panel');
			var expand = opts.open === undefined ? !fromCode : !!opts.open;
			if (trigger) {
				trigger.setAttribute('aria-expanded', expand ? 'true' : 'false');
			}
			if (panel) {
				if (expand) {
					panel.removeAttribute('hidden');
				} else {
					panel.setAttribute('hidden', 'hidden');
				}
			}
			l.appendChild(row);
			refresh();
			document.dispatchEvent(new CustomEvent('vgui:init', { detail: { root: row } }));
			if (values && typeof values === 'object') {
				fill(row, values);
			}
			if (opts.focus === undefined ? !fromCode : opts.focus) {
				var first = panel && expand ? panel.querySelector('input:not([type="hidden"]), textarea, select, button') : null;
				(first || trigger).focus();
			}
			announce(root.getAttribute('data-msg-added'));
			changed();
			return row;
		}

		function fill(row, values) {
			var fields = row.querySelectorAll('[data-field]');
			for (var i = 0; i < fields.length; i++) {
				var el = fields[i];
				var key = el.getAttribute('data-field');
				if (el.closest('[data-field-row]') !== row || !Object.prototype.hasOwnProperty.call(values, key)) {
					continue;
				}
				setValue(el, values[key]);
			}
			syncTitle(row);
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

		root.vgui_repeater = {
			add: add,
			rows: rows,
			remove: function (row) {
				if (row && row.parentNode === list()) {
					remove(row);
				}
			}
		};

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
