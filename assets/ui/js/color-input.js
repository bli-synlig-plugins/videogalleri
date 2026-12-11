/* wpui color-input@2.0.0 */
(function () {
	'use strict';
	if (!window.Vgui || !window.Vgui.register) {
		return;
	}

	function pad(n) {
		var s = Math.round(n).toString(16);
		return s.length === 1 ? '0' + s : s;
	}

	/**
	 * Same forms as vgui_color_input_parse() in PHP: #rgb, #rgba, #rrggbb, #rrggbbaa, rgb(), rgba().
	 * Returns { hex: '#rrggbb', alpha: 0–1, rgb: [r, g, b] } or null.
	 */
	function parse(raw) {
		var value = String(raw).trim().toLowerCase();
		var m = /^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/.exec(value);
		var hex;
		var alpha = 1;
		var rgb;
		if (m) {
			hex = m[1];
			if (hex.length <= 4) {
				hex = hex.split('').map(function (c) { return c + c; }).join('');
			}
			if (hex.length === 8) {
				alpha = parseInt(hex.slice(6, 8), 16) / 255;
			}
			rgb = [0, 2, 4].map(function (i) { return parseInt(hex.slice(i, i + 2), 16); });
		} else {
			m = /^rgba?\(\s*(\d{1,3}(?:\.\d+)?)\s*[,\s]\s*(\d{1,3}(?:\.\d+)?)\s*[,\s]\s*(\d{1,3}(?:\.\d+)?)(?:\s*[,\/]\s*(\d*\.?\d+%?))?\s*\)$/.exec(value);
			if (!m) {
				return null;
			}
			rgb = [Number(m[1]), Number(m[2]), Number(m[3])];
			if (rgb.some(function (c) { return c > 255; })) {
				return null;
			}
			if (m[4] !== undefined && m[4] !== '') {
				alpha = m[4].slice(-1) === '%' ? parseFloat(m[4]) / 100 : parseFloat(m[4]);
				if (alpha < 0 || alpha > 1) {
					return null;
				}
			}
		}
		return {
			hex: '#' + rgb.map(pad).join(''),
			alpha: Math.round(alpha * 1000) / 1000,
			rgb: rgb.map(Math.round),
		};
	}

	window.Vgui.register('color-input', function (root) {
		var swatch = root.querySelector('.vgui-color-input__swatch');
		var text = root.querySelector('.vgui-color-input__text');
		var overlay = root.querySelector('.vgui-color-input__overlay');
		if (!swatch || !text) {
			return;
		}

		function sync() {
			var value = text.value.trim();
			var color = value === '' ? null : parse(value);
			var state = value === '' ? 'empty' : (color ? 'valid' : 'invalid');
			root.setAttribute('data-state', state);
			if (state === 'invalid') {
				text.setAttribute('aria-invalid', 'true');
			} else {
				text.removeAttribute('aria-invalid');
			}
			if (color) {
				swatch.value = color.hex;
			}
			if (color && color.alpha < 1) {
				root.setAttribute('data-alpha', 'true');
				if (overlay) {
					overlay.style.backgroundColor = 'rgba(' + color.rgb.join(', ') + ', ' + color.alpha + ')';
				}
			} else {
				root.removeAttribute('data-alpha');
				if (overlay) {
					overlay.style.backgroundColor = '';
				}
			}
		}

		// Picking keeps the alpha the field already had.
		swatch.addEventListener('input', function () {
			var current = parse(text.value);
			var picked = parse(swatch.value);
			if (current && current.alpha < 1 && picked) {
				text.value = 'rgba(' + picked.rgb.join(', ') + ', ' + current.alpha + ')';
			} else {
				text.value = swatch.value;
			}
			sync();
			text.dispatchEvent(new Event('input', { bubbles: true }));
		});

		text.addEventListener('input', sync);
		// The save bar restored the value.
		text.addEventListener('vgui:reset', sync);
		sync();
	});
}());
