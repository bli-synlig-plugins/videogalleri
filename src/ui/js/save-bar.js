/* wpui save-bar@2.3.0 */
/* Save bar, toast and dirty tracking. Strings come from data-* set by PHP. */
(function () {
	'use strict';

	var Vgui = window.Vgui;
	if (!Vgui || !Vgui.register) {
		return;
	}

	/* ---------- Toast ---------- */

	function toaster() {
		return document.querySelector('.vgui-toaster');
	}

	function iconHtml(name) {
		var box = toaster();
		var tpl = box ? box.querySelector('.vgui-toaster__icons') : null;
		if (!tpl || !tpl.content) {
			return '';
		}
		var span = tpl.content.querySelector('[data-icon="' + name + '"]');
		return span ? span.innerHTML : '';
	}

	function reducedMotion() {
		return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	}

	function dismiss(toast) {
		if (!toast || !toast.parentNode || toast.getAttribute('data-state') === 'closing') {
			return;
		}
		if (toast.vgui_timer) {
			clearTimeout(toast.vgui_timer);
		}
		toast.setAttribute('data-state', 'closing');
		var remove = function () {
			if (toast.parentNode) {
				toast.parentNode.removeChild(toast);
			}
		};
		if (reducedMotion()) {
			remove();
		} else {
			setTimeout(remove, 160);
		}
	}

	/**
	 * Vgui.toast( message, { type: 'success'|'info'|'error', duration, action: { label, onClick } } )
	 * Success and info: polite region, closes after duration (min 5000 ms), pauses on hover and focus.
	 * Error: assertive region, stays until closed.
	 */
	Vgui.toast = function (message, options) {
		var opts = options || {};
		var box = toaster();
		if (!box) {
			return null;
		}
		var isError = opts.type === 'error';
		var type = isError ? 'error' : (opts.type === 'info' ? 'info' : 'success');
		var region = box.querySelector('.vgui-toaster__region[data-kind="' + (isError ? 'alert' : 'status') + '"]');
		if (!region) {
			return null;
		}

		// One toast of each kind at a time, in the same place.
		var old = box.querySelectorAll('.vgui-toast');
		for (var i = 0; i < old.length; i++) {
			dismiss(old[i]);
		}

		var toast = document.createElement('div');
		toast.className = 'vgui-toast';
		toast.setAttribute('data-type', type);
		toast.setAttribute('data-state', 'open');

		var icon = document.createElement('span');
		icon.className = 'vgui-toast__icon';
		icon.setAttribute('aria-hidden', 'true');
		icon.innerHTML = iconHtml(type);
		toast.appendChild(icon);

		var text = document.createElement('p');
		text.className = 'vgui-toast__text';
		text.textContent = String(message);
		toast.appendChild(text);

		if (opts.action && opts.action.label && typeof opts.action.onClick === 'function') {
			var act = document.createElement('button');
			act.type = 'button';
			act.className = 'vgui-toast__action';
			act.textContent = opts.action.label;
			act.addEventListener('click', function () {
				dismiss(toast);
				opts.action.onClick();
			});
			toast.appendChild(act);
		}

		var close = document.createElement('button');
		close.type = 'button';
		close.className = 'vgui-toast__close';
		close.setAttribute('aria-label', box.getAttribute('data-close-label') || '');
		close.innerHTML = iconHtml('close');
		close.addEventListener('click', function () {
			dismiss(toast);
		});
		toast.appendChild(close);

		region.appendChild(toast);

		if (!isError) {
			var duration = Math.max(5000, Number(opts.duration) || 5000);
			var remaining = duration;
			var started = Date.now();
			var paused = 0;
			var start = function () {
				started = Date.now();
				toast.vgui_timer = setTimeout(function () {
					dismiss(toast);
				}, remaining);
			};
			var pause = function () {
				paused++;
				if (paused === 1 && toast.vgui_timer) {
					clearTimeout(toast.vgui_timer);
					toast.vgui_timer = null;
					remaining = Math.max(1000, remaining - (Date.now() - started));
				}
			};
			var resume = function () {
				paused = Math.max(0, paused - 1);
				if (paused === 0 && !toast.vgui_timer && toast.getAttribute('data-state') === 'open') {
					start();
				}
			};
			toast.addEventListener('mouseenter', pause);
			toast.addEventListener('mouseleave', resume);
			toast.addEventListener('focusin', pause);
			toast.addEventListener('focusout', function (event) {
				if (!toast.contains(event.relatedTarget)) {
					resume();
				}
			});
			start();
		}
		return toast;
	};

	/* ---------- Collecting values ---------- */

	// The list a node belongs to: its closest [data-field-list] ancestor (not itself).
	function ownerList(node) {
		var parent = node.parentElement;
		return parent ? parent.closest('[data-field-list]') : null;
	}

	function belongs(node, container, scope) {
		var owner = ownerList(node);
		if (container === scope) {
			return !owner || !scope.contains(owner);
		}
		return owner === container.closest('[data-field-list]') && container.contains(node);
	}

	function fieldValue(el, group) {
		var type = (el.type || '').toLowerCase();
		if (type === 'checkbox') {
			if (group.length > 1) {
				var values = [];
				for (var i = 0; i < group.length; i++) {
					if (group[i].checked) {
						values.push(group[i].value);
					}
				}
				return values;
			}
			return !!el.checked;
		}
		if (type === 'radio') {
			for (var r = 0; r < group.length; r++) {
				if (group[r].checked) {
					return group[r].value;
				}
			}
			return '';
		}
		if (el.tagName === 'SELECT' && el.multiple) {
			var picked = [];
			for (var o = 0; o < el.options.length; o++) {
				if (el.options[o].selected) {
					picked.push(el.options[o].value);
				}
			}
			return picked;
		}
		return el.value;
	}

	function listValue(list, scope) {
		var rows = list.querySelectorAll('[data-field-row]');
		var out = [];
		for (var r = 0; r < rows.length; r++) {
			if (rows[r].closest('[data-field-list]') === list) {
				out.push(collectInto(rows[r], scope));
			}
		}
		return out;
	}

	function collectInto(container, scope) {
		var data = {};
		var nodes = container.querySelectorAll('[data-field], [data-field-list]');
		var groups = {};
		var order = [];
		var n;
		for (n = 0; n < nodes.length; n++) {
			var node = nodes[n];
			if (!belongs(node, container, scope)) {
				continue;
			}
			if (node.hasAttribute('data-field-list')) {
				var listKey = node.getAttribute('data-field-list');
				if (!listKey) {
					continue;
				}
				data[listKey] = listValue(node, scope);
				continue;
			}
			var key = node.getAttribute('data-field');
			if (!key) {
				continue;
			}
			if (!groups[key]) {
				groups[key] = [];
				order.push(key);
			}
			groups[key].push(node);
		}
		for (n = 0; n < order.length; n++) {
			data[order[n]] = fieldValue(groups[order[n]][0], groups[order[n]]);
		}
		return data;
	}

	function serialize(value) {
		return JSON.stringify(value);
	}

	// Write current values into attributes so a cloned list restores them.
	function syncAttributes(scope) {
		var els = scope.querySelectorAll('input, textarea, select');
		for (var i = 0; i < els.length; i++) {
			var el = els[i];
			if (el.tagName === 'TEXTAREA') {
				el.textContent = el.value;
			} else if (el.tagName === 'SELECT') {
				for (var o = 0; o < el.options.length; o++) {
					if (el.options[o].selected) {
						el.options[o].setAttribute('selected', 'selected');
					} else {
						el.options[o].removeAttribute('selected');
					}
				}
			} else if (el.type === 'checkbox' || el.type === 'radio') {
				if (el.checked) {
					el.setAttribute('checked', 'checked');
				} else {
					el.removeAttribute('checked');
				}
			} else if (el.type !== 'file') {
				el.setAttribute('value', el.value);
			}
		}
	}

	/* ---------- Save controller ---------- */

	var controllers = [];

	function closestScope(bar) {
		var selector = bar.getAttribute('data-scope');
		if (selector) {
			return document.querySelector(selector);
		}
		return bar.closest('.vgui-admin') || document.body;
	}

	/**
	 * Vgui.save.register( scope, { bar, action, ajaxUrl, nonce, postId, collect } )
	 * Returns a controller: { isDirty, check, reset, save, markClean, collect }.
	 */
	function register(scope, config) {
		var cfg = config || {};
		var bar = cfg.bar || null;
		var submit = bar ? bar.querySelector('.vgui-save-bar__submit') : null;
		var resetBtn = bar ? bar.querySelector('.vgui-save-bar__reset') : null;
		var msg = function (name, fallback) {
			return (bar && bar.getAttribute('data-msg-' + name)) || fallback || '';
		};
		var collect = typeof cfg.collect === 'function' ? function () {
			return cfg.collect(scope);
		} : function () {
			return collectInto(scope, scope);
		};

		var snapshot = '';
		var initial = new WeakMap();
		var lists = [];
		var saving = false;
		var dirty = false;

		function remember() {
			syncAttributes(scope);
			snapshot = serialize(collect());
			initial = new WeakMap();
			var fields = scope.querySelectorAll('[data-field]');
			for (var i = 0; i < fields.length; i++) {
				var group = groupOf(fields[i]);
				initial.set(fields[i], serialize(fieldValue(fields[i], group)));
			}
			lists = [];
			var found = scope.querySelectorAll('[data-field-list]');
			for (var l = 0; l < found.length; l++) {
				if (!ownerList(found[l]) || !scope.contains(ownerList(found[l]))) {
					lists.push({ node: found[l], clone: found[l].cloneNode(true), value: serialize(listValue(found[l], scope)) });
				}
			}
		}

		function groupOf(el) {
			var key = el.getAttribute('data-field');
			var type = (el.type || '').toLowerCase();
			if (type !== 'checkbox' && type !== 'radio') {
				return [el];
			}
			var parent = ownerList(el) ? el.closest('[data-field-row]') || scope : scope;
			var all = parent.querySelectorAll('[data-field="' + (window.CSS && CSS.escape ? CSS.escape(key) : key) + '"]');
			var group = [];
			for (var i = 0; i < all.length; i++) {
				if (ownerList(all[i]) === ownerList(el)) {
					group.push(all[i]);
				}
			}
			return group.length ? group : [el];
		}

		function markFields() {
			var fields = scope.querySelectorAll('[data-field]');
			for (var i = 0; i < fields.length; i++) {
				var el = fields[i];
				var key = el.getAttribute('data-field');
				if (!key || ownerList(el)) {
					continue;
				}
				var changed = initial.has(el) && initial.get(el) !== serialize(fieldValue(el, groupOf(el)));
				var target = el.closest('.vgui-field') || el;
				if (changed) {
					target.setAttribute('data-dirty', 'true');
				} else if (!target.querySelector('[data-field]') || !anyDirtyInside(target)) {
					target.removeAttribute('data-dirty');
				}
			}
			for (var l = 0; l < lists.length; l++) {
				var node = lists[l].node;
				if (!scope.contains(node)) {
					continue;
				}
				var now = serialize(listValue(node, scope));
				var holder = node.closest('.vgui-repeater') || node;
				if (now !== lists[l].value) {
					holder.setAttribute('data-dirty', 'true');
				} else {
					holder.removeAttribute('data-dirty');
				}
			}
		}

		function anyDirtyInside(target) {
			var fields = target.querySelectorAll('[data-field]');
			for (var i = 0; i < fields.length; i++) {
				if (initial.has(fields[i]) && initial.get(fields[i]) !== serialize(fieldValue(fields[i], groupOf(fields[i])))) {
					return true;
				}
			}
			return false;
		}

		function setBar(visible) {
			if (!bar) {
				return;
			}
			bar.setAttribute('data-state', visible ? 'visible' : 'hidden');
			if (visible) {
				bar.removeAttribute('inert');
			} else {
				if (bar.contains(document.activeElement)) {
					document.activeElement.blur();
				}
				bar.setAttribute('inert', '');
			}
		}

		function check() {
			var now = serialize(collect());
			var was = dirty;
			dirty = now !== snapshot;
			markFields();
			setBar(dirty || saving);
			if (dirty !== was) {
				scope.dispatchEvent(new CustomEvent('vgui:dirty', { bubbles: true, detail: { dirty: dirty } }));
			}
			return dirty;
		}

		function markClean() {
			remember();
			dirty = false;
			var marked = scope.querySelectorAll('[data-dirty]');
			for (var i = 0; i < marked.length; i++) {
				marked[i].removeAttribute('data-dirty');
			}
			setBar(false);
			scope.dispatchEvent(new CustomEvent('vgui:dirty', { bubbles: true, detail: { dirty: false } }));
		}

		function reset() {
			var l;
			for (l = 0; l < lists.length; l++) {
				var list = lists[l];
				if (!scope.contains(list.node)) {
					continue;
				}
				var fresh = list.clone.cloneNode(true);
				list.node.parentNode.replaceChild(fresh, list.node);
				list.node = fresh;
				document.dispatchEvent(new CustomEvent('vgui:init', { detail: { root: fresh } }));
				fresh.dispatchEvent(new CustomEvent('vgui:reset', { bubbles: true }));
			}
			var fields = scope.querySelectorAll('[data-field]');
			for (var i = 0; i < fields.length; i++) {
				var el = fields[i];
				if (ownerList(el) || !initial.has(el)) {
					continue;
				}
				var value = JSON.parse(initial.get(el));
				var type = (el.type || '').toLowerCase();
				if (type === 'checkbox') {
					el.checked = Array.isArray(value) ? value.indexOf(el.value) !== -1 : !!value;
				} else if (type === 'radio') {
					el.checked = el.value === value;
				} else if (el.tagName === 'SELECT' && el.multiple) {
					for (var o = 0; o < el.options.length; o++) {
						el.options[o].selected = value.indexOf(el.options[o].value) !== -1;
					}
				} else {
					el.value = value;
				}
				el.dispatchEvent(new CustomEvent('vgui:reset', { bubbles: true }));
			}
			check();
			scope.dispatchEvent(new CustomEvent('vgui:reset', { bubbles: true, detail: { scope: scope } }));
		}

		function finish() {
			saving = false;
			if (submit && Vgui.button && Vgui.button.setLoading) {
				Vgui.button.setLoading(submit, false);
			}
		}

		function fail(message) {
			finish();
			check();
			Vgui.toast(message || msg('error'), {
				type: 'error',
				action: { label: msg('retry'), onClick: save }
			});
			scope.dispatchEvent(new CustomEvent('vgui:error', { bubbles: true, detail: { message: message } }));
		}

		function save() {
			if (saving) {
				return;
			}
			var data = collect();
			var action = cfg.action || (bar && bar.getAttribute('data-action')) || '';
			var url = cfg.ajaxUrl || (bar && bar.getAttribute('data-ajax-url')) || window.ajaxurl || '';
			if (!action || !url) {
				// No endpoint: let the plugin handle it.
				scope.dispatchEvent(new CustomEvent('vgui:save', { bubbles: true, detail: { data: data, done: markClean, fail: fail } }));
				return;
			}
			saving = true;
			if (submit && Vgui.button && Vgui.button.setLoading) {
				Vgui.button.setLoading(submit, true);
			}
			var body = new FormData();
			body.append('action', action);
			body.append('_ajax_nonce', cfg.nonce || (bar && bar.getAttribute('data-nonce')) || '');
			body.append('post_id', String(cfg.postId || (bar && bar.getAttribute('data-post-id')) || 0));
			body.append('data', JSON.stringify(data));

			window.fetch(url, { method: 'POST', body: body, credentials: 'same-origin' })
				.then(function (res) {
					return res.text().then(function (text) {
						var json = null;
						try {
							json = JSON.parse(text);
						} catch (e) {
							json = null;
						}
						return { ok: res.ok, json: json };
					});
				})
				.then(function (result) {
					var json = result.json;
					var message = json && json.data && typeof json.data.message === 'string' ? json.data.message : '';
					if (result.ok && json && json.success === true) {
						finish();
						markClean();
						Vgui.toast(message || msg('saved'), { type: 'success', duration: Number(bar && bar.getAttribute('data-duration')) || 5000 });
						scope.dispatchEvent(new CustomEvent('vgui:saved', { bubbles: true, detail: { data: data, response: json.data } }));
						return;
					}
					fail(message);
				})
				.catch(function () {
					fail(msg('network'));
				});
		}

		var onChange = function () {
			if (!saving) {
				check();
			}
		};
		scope.addEventListener('input', onChange);
		scope.addEventListener('change', onChange);
		scope.addEventListener('vgui:change', onChange);

		// Any [data-vgui-save] in the scope saves too (for example the publish box's Update).
		scope.addEventListener('click', function (event) {
			var trigger = event.target && event.target.closest ? event.target.closest('[data-vgui-save]') : null;
			if (trigger && scope.contains(trigger) && !(bar && bar.contains(trigger))) {
				event.preventDefault();
				save();
			}
		});

		if (submit) {
			submit.addEventListener('click', function (event) {
				event.preventDefault();
				save();
			});
		}
		if (resetBtn) {
			resetBtn.addEventListener('click', function (event) {
				event.preventDefault();
				reset();
			});
		}

		remember();
		setBar(false);

		var controller = {
			scope: scope,
			isDirty: function () {
				return dirty;
			},
			check: check,
			reset: reset,
			save: save,
			markClean: markClean,
			collect: collect
		};
		controllers.push(controller);
		return controller;
	}

	Vgui.save = {
		register: register,
		// The controller whose scope contains node (or is node).
		find: function (node) {
			for (var i = 0; i < controllers.length; i++) {
				if (controllers[i].scope === node || controllers[i].scope.contains(node)) {
					return controllers[i];
				}
			}
			return null;
		},
		collect: function (scope) {
			return collectInto(scope, scope);
		}
	};

	// Vgui.markClean( [scope] ): take a new snapshot (after a custom save).
	Vgui.markClean = function (scope) {
		for (var i = 0; i < controllers.length; i++) {
			if (!scope || controllers[i].scope === scope || controllers[i].scope.contains(scope)) {
				controllers[i].markClean();
			}
		}
	};

	Vgui.register('save-bar', function (bar) {
		var scope = closestScope(bar);
		if (scope) {
			register(scope, { bar: bar });
		}
	});

	window.addEventListener('beforeunload', function (event) {
		for (var i = 0; i < controllers.length; i++) {
			if (controllers[i].isDirty()) {
				event.preventDefault();
				event.returnValue = '';
				return '';
			}
		}
		return undefined;
	});

	document.addEventListener('keydown', function (event) {
		if (!(event.ctrlKey || event.metaKey) || event.altKey || String(event.key).toLowerCase() !== 's') {
			return;
		}
		for (var i = 0; i < controllers.length; i++) {
			if (controllers[i].isDirty()) {
				event.preventDefault();
				controllers[i].save();
				return;
			}
		}
	});
}());
