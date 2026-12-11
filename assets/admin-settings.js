(function ($) {
	'use strict';

	var boot = window.vgSettings;
	if (!boot || !boot.settings) {
		return;
	}

	var root = document.querySelector('.vg-admin');
	if (!root) {
		return;
	}

	function clone(value) {
		return JSON.parse(JSON.stringify(value));
	}

	var saved = clone(boot.settings);
	var current = clone(boot.settings);
	var hideTimer = 0;

	function byId(id) {
		return document.getElementById(id);
	}

	function isDirty() {
		return JSON.stringify(current) !== JSON.stringify(saved);
	}

	function readFields() {
		var next = clone(saved);
		root.querySelectorAll('[data-field]').forEach(function (el) {
			var key = el.getAttribute('data-field');
			if (!key) {
				return;
			}
			next[key] = el.value;
		});
		return next;
	}

	function writeFields(state) {
		root.querySelectorAll('[data-field]').forEach(function (el) {
			var key = el.getAttribute('data-field');
			if (!key || !Object.prototype.hasOwnProperty.call(state, key)) {
				return;
			}
			el.value = state[key] == null ? '' : state[key];
			if (el.classList.contains('vg-color-field') && window.jQuery) {
				var $field = window.jQuery(el);
				if ($field.data('wpWpColorPicker')) {
					$field.wpColorPicker('color', el.value);
				}
			}
			if (el.type === 'range') {
				el.dispatchEvent(new Event('input', { bubbles: true }));
			}
		});
	}

	function syncBar() {
		current = readFields();
		var bar = byId('vg-save');
		if (bar) {
			bar.classList.toggle('is-show', isDirty());
		}
	}

	function hideAlerts() {
		window.clearTimeout(hideTimer);
		['vg-toast', 'vg-toast-error'].forEach(function (id) {
			var el = byId(id);
			if (el) {
				el.hidden = true;
			}
		});
	}

	function showAlert(id, message) {
		hideAlerts();
		var el = byId(id);
		if (!el) {
			return;
		}
		var title = el.querySelector('.vg-alert__title');
		if (title && message) {
			title.textContent = message;
		}
		el.hidden = false;
		hideTimer = window.setTimeout(function () {
			el.hidden = true;
		}, id === 'vg-toast-error' ? 5000 : 2200);
	}

	root.addEventListener('input', function (event) {
		var el = event.target;
		if (el.getAttribute && el.getAttribute('data-field')) {
			syncBar();
		}
	});

	root.addEventListener('change', function (event) {
		var el = event.target;
		if (el.getAttribute && el.getAttribute('data-field')) {
			syncBar();
		}
	});

	if (window.jQuery && window.jQuery.fn.wpColorPicker) {
		window.jQuery(root).find('.vg-color-field').wpColorPicker({
			change: function () {
				window.setTimeout(syncBar, 0);
			},
			clear: function () {
				window.setTimeout(syncBar, 0);
			}
		});
	}

	root.addEventListener('vg:confirm', function () {
		current = clone(saved);
		writeFields(current);
		syncBar();
	});

	var save = byId('vg-sv');
	if (save) {
		var labelEl = save.querySelector('.vg-btn__label');
		var label = boot.i18n.save || 'Lagre endringer';
		save.addEventListener('click', function () {
			save.disabled = true;
			save.setAttribute('aria-busy', 'true');
			if (labelEl) {
				labelEl.textContent = boot.i18n.saving || 'Lagrer…';
			}
			current = readFields();
			var body = new window.FormData();
			body.append('action', 'vg_save_settings');
			body.append('nonce', boot.nonce);
			body.append('settings', JSON.stringify(current));

			window
				.fetch(boot.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: body
				})
				.then(function (response) {
					return response.json();
				})
				.then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error('save failed');
					}
					saved = clone(payload.data.settings || current);
					current = clone(saved);
					writeFields(current);
					syncBar();
					showAlert('vg-toast', (payload.data && payload.data.message) || boot.i18n.saved);
				})
				.catch(function () {
					showAlert('vg-toast-error', boot.i18n.error);
				})
				.then(function () {
					save.disabled = false;
					save.removeAttribute('aria-busy');
					if (labelEl) {
						labelEl.textContent = label;
					}
				});
		});
	}

	writeFields(saved);
	syncBar();
})(jQuery);
