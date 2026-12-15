/* wpui combobox@1.2.1 */
(function () {
	'use strict';

	var Vgui = window.Vgui;
	if (!Vgui || !Vgui.register) {
		return;
	}

	var seq = 0;

	function optionFrom(node, list) {
		var el = node;
		while (el && el !== list) {
			if (el.getAttribute && el.getAttribute('role') === 'option') {
				return el;
			}
			el = el.parentNode;
		}
		return null;
	}

	// A server answer is an array of {value, label, description}, or WordPress' {success, data: [...]}.
	function toItems(json) {
		var data = json && !Array.isArray(json) && Array.isArray(json.data) ? json.data : json;
		if (!Array.isArray(data)) {
			return [];
		}
		var out = [];
		for (var i = 0; i < data.length; i++) {
			var row = data[i];
			if (typeof row === 'string') {
				row = { value: row, label: row };
			}
			if (!row || row.value === undefined || row.value === null) {
				continue;
			}
			out.push({
				value: String(row.value),
				label: row.label !== undefined && row.label !== null ? String(row.label) : String(row.value),
				description: row.description ? String(row.description) : ''
			});
		}
		return out;
	}

	function urlSource(url) {
		return function (query, signal) {
			var full = url + (url.indexOf('?') === -1 ? '?' : '&') + 'q=' + encodeURIComponent(query);
			return fetch(full, { credentials: 'same-origin', signal: signal }).then(function (res) {
				if (!res.ok) {
					throw new Error('HTTP ' + res.status);
				}
				return res.json();
			});
		};
	}

	function find(target) {
		var el = typeof target === 'string' ? document.getElementById(target) : target;
		if (!el || !el.closest) {
			return null;
		}
		var root = el.closest('.vgui-combo');
		if (root && Vgui.scan) {
			Vgui.scan(root);
		}
		return root && root.vgui_combo ? root.vgui_combo : null;
	}

	Vgui.register('combobox', function (root) {
		var input = root.querySelector('[role="combobox"]');
		var hidden = root.querySelector('input[type="hidden"]');
		var list = root.querySelector('[role="listbox"]');
		var live = root.querySelector('[aria-live]');
		if (!input || !list) {
			return;
		}
		var options = list.querySelectorAll('[role="option"]');
		var active = -1;
		var source = root.getAttribute('data-source') ? urlSource(root.getAttribute('data-source')) : null;
		var minChars = Number(root.getAttribute('data-min-chars') || 2);
		var timer = null;
		var pending = null;
		var asked = 0;

		function visible() {
			var out = [];
			for (var i = 0; i < options.length; i++) {
				if (!options[i].hasAttribute('hidden')) {
					out.push(options[i]);
				}
			}
			return out;
		}

		function setActive(index) {
			var shown = visible();
			active = index;
			for (var i = 0; i < options.length; i++) {
				options[i].removeAttribute('data-active');
			}
			if (index >= 0 && shown[index]) {
				shown[index].setAttribute('data-active', 'true');
				input.setAttribute('aria-activedescendant', shown[index].id);
				if (shown[index].scrollIntoView) {
					shown[index].scrollIntoView({ block: 'nearest' });
				}
			} else {
				input.setAttribute('aria-activedescendant', '');
			}
		}

		function say(text) {
			if (live) {
				live.textContent = text;
			}
		}

		// Opens upward when there is not room below: the window edge, or a visible save bar.
		function place() {
			root.removeAttribute('data-side');
			var box = input.getBoundingClientRect();
			var limit = window.innerHeight;
			var bar = document.querySelector('.vgui-save-bar:not([data-state="hidden"])');
			if (bar) {
				var top = bar.getBoundingClientRect().top;
				if (top > box.bottom) {
					limit = Math.min(limit, top);
				}
			}
			var need = Math.min(list.scrollHeight, 264) + 8;
			var below = limit - box.bottom;
			var above = box.top - (document.getElementById('wpadminbar') ? 46 : 0);
			if (below < need && above > below) {
				root.setAttribute('data-side', 'top');
				root.style.setProperty('--vgui-combo-up', (root.getBoundingClientRect().bottom - box.top + 4) + 'px');
			}
		}

		function open(announce) {
			var wasHidden = list.hasAttribute('hidden');
			list.removeAttribute('hidden');
			if (wasHidden) {
				place();
			}
			input.setAttribute('aria-expanded', 'true');
			if (announce) {
				var count = visible().length;
				say(count === 0 ? root.getAttribute('data-empty') || '' : String(count));
			}
		}

		function close() {
			list.setAttribute('hidden', 'hidden');
			input.setAttribute('aria-expanded', 'false');
			setActive(-1);
		}

		// A status line inside the list (searching, no hits, error). Not an option.
		function note(text) {
			var el = document.createElement('li');
			el.className = 'vgui-combo__empty';
			el.setAttribute('role', 'presentation');
			el.textContent = text;
			return el;
		}

		function render(items) {
			var current = hidden ? hidden.value : '';
			list.textContent = '';
			for (var i = 0; i < items.length; i++) {
				var li = document.createElement('li');
				li.className = 'vgui-combo__option';
				li.id = (input.id || 'vgui-combo') + '-opt-' + (++seq);
				li.setAttribute('role', 'option');
				li.setAttribute('data-value', items[i].value);
				li.setAttribute('data-label', items[i].label);
				if (items[i].value === current && current !== '') {
					li.setAttribute('aria-selected', 'true');
				}
				var label = document.createElement('span');
				label.className = 'vgui-combo__label';
				label.textContent = items[i].label;
				li.appendChild(label);
				if (items[i].description) {
					var desc = document.createElement('span');
					desc.className = 'vgui-combo__description';
					desc.textContent = items[i].description;
					li.appendChild(desc);
				}
				list.appendChild(li);
			}
			if (!items.length) {
				list.appendChild(note(root.getAttribute('data-empty') || ''));
			}
			options = list.querySelectorAll('[role="option"]');
			setActive(options.length ? 0 : -1);
			open(true);
		}

		function filter() {
			var query = input.value.toLowerCase();
			for (var i = 0; i < options.length; i++) {
				var label = (options[i].getAttribute('data-label') || '').toLowerCase();
				if (query === '' || label.indexOf(query) !== -1) {
					options[i].removeAttribute('hidden');
				} else {
					options[i].setAttribute('hidden', 'hidden');
				}
			}
			setActive(visible().length ? 0 : -1);
			open(true);
		}

		function search() {
			var query = input.value.trim();
			clearTimeout(timer);
			if (pending) {
				pending.abort();
				pending = null;
			}
			if (query.length < minChars) {
				close();
				return;
			}
			timer = setTimeout(function () {
				var ticket = ++asked;
				pending = typeof AbortController === 'function' ? new AbortController() : null;
				root.setAttribute('aria-busy', 'true');
				list.textContent = '';
				list.appendChild(note(root.getAttribute('data-loading') || ''));
				options = list.querySelectorAll('[role="option"]');
				open(false);
				Promise.resolve(source(query, pending ? pending.signal : undefined)).then(function (json) {
					if (ticket === asked) {
						root.removeAttribute('aria-busy');
						render(toItems(json));
					}
				}, function (error) {
					if (ticket !== asked || (error && error.name === 'AbortError')) {
						return;
					}
					root.removeAttribute('aria-busy');
					list.textContent = '';
					list.appendChild(note(root.getAttribute('data-error') || ''));
					options = list.querySelectorAll('[role="option"]');
					open(false);
					say(root.getAttribute('data-error') || '');
				});
			}, Number(root.getAttribute('data-delay') || 250));
		}

		function select(value, label, emit) {
			input.value = label;
			if (hidden) {
				hidden.value = value;
			}
			for (var i = 0; i < options.length; i++) {
				if (options[i].getAttribute('data-value') === value && value !== '') {
					options[i].setAttribute('aria-selected', 'true');
				} else {
					options[i].removeAttribute('aria-selected');
				}
			}
			if (hidden) {
				hidden.dispatchEvent(new Event('change', { bubbles: true }));
			}
			if (emit) {
				root.dispatchEvent(new CustomEvent('vgui:change', { bubbles: true, detail: { value: value, label: label } }));
			}
		}

		function choose(option) {
			if (!option) {
				return;
			}
			select(option.getAttribute('data-value') || '', option.getAttribute('data-label') || '', true);
			close();
		}

		input.addEventListener('input', function () {
			if (source) {
				search();
			} else {
				filter();
			}
		});
		input.addEventListener('focus', function () {
			if (!source) {
				filter();
			}
		});
		input.addEventListener('blur', function () {
			setTimeout(function () {
				if (!root.contains(document.activeElement)) {
					close();
				}
			}, 150);
		});
		input.addEventListener('keydown', function (event) {
			var shown = visible();
			if (event.key === 'ArrowDown') {
				event.preventDefault();
				open(false);
				setActive(Math.min(active + 1, shown.length - 1));
			} else if (event.key === 'ArrowUp') {
				event.preventDefault();
				setActive(Math.max(active - 1, 0));
			} else if (event.key === 'Enter') {
				if (input.getAttribute('aria-expanded') === 'true' && shown[active]) {
					event.preventDefault();
					choose(shown[active]);
				}
			} else if (event.key === 'Escape') {
				close();
			}
		});
		// mousedown keeps focus in the input, so blur does not close the list before the click.
		list.addEventListener('mousedown', function (event) {
			event.preventDefault();
		});
		list.addEventListener('click', function (event) {
			choose(optionFrom(event.target, list));
		});

		// The save bar restored the hidden value: show its label again.
		if (hidden) {
			hidden.addEventListener('vgui:reset', function () {
				var match = null;
				for (var i = 0; i < options.length; i++) {
					if (options[i].getAttribute('data-value') === hidden.value) {
						match = options[i];
					}
				}
				input.value = match ? match.getAttribute('data-label') || '' : hidden.getAttribute('data-label') || '';
			});
		}

		root.vgui_combo = {
			set: function (value, label) {
				select(value === undefined || value === null ? '' : String(value), label === undefined || label === null ? String(value || '') : String(label), false);
			},
			source: function (fn) {
				source = typeof fn === 'function' ? fn : null;
			},
			options: function (items) {
				render(toItems(items));
				close();
			}
		};
	});

	/*
	 * Vgui.combobox.set( el, value, label ): pick a value from code (no vgui:change).
	 * Vgui.combobox.source( el, fn ): search with fn( query, signal ) -> Promise of
	 *   [{ value, label, description }] instead of the data-source URL.
	 * Vgui.combobox.options( el, items ): replace the local options.
	 * el is the root, an element inside it, or the id of the search input.
	 */
	Vgui.combobox = {
		set: function (target, value, label) {
			var api = find(target);
			if (api) {
				api.set(value, label);
			}
		},
		source: function (target, fn) {
			var api = find(target);
			if (api) {
				api.source(fn);
			}
		},
		options: function (target, items) {
			var api = find(target);
			if (api) {
				api.options(items);
			}
		}
	};
}());
