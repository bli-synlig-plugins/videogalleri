/* wpui color-input@3.0.0 */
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

	function clamp(n, min, max) {
		return Math.min(max, Math.max(min, n));
	}

	// h 0–360, s and v 0–1 <-> r, g, b 0–255.
	function hsvToRgb(h, s, v) {
		var f = function (n) {
			var k = (n + h / 60) % 6;
			return v - v * s * Math.max(0, Math.min(k, 4 - k, 1));
		};
		return [f(5), f(3), f(1)].map(function (c) { return Math.round(c * 255); });
	}

	function rgbToHsv(rgb, fallbackHue) {
		var r = rgb[0] / 255;
		var g = rgb[1] / 255;
		var b = rgb[2] / 255;
		var max = Math.max(r, g, b);
		var d = max - Math.min(r, g, b);
		var h = fallbackHue || 0;
		if (d) {
			if (max === r) {
				h = 60 * (((g - b) / d) % 6);
			} else if (max === g) {
				h = 60 * ((b - r) / d + 2);
			} else {
				h = 60 * ((r - g) / d + 4);
			}
			h = (h + 360) % 360;
		}
		return { h: h, s: max ? d / max : 0, v: max };
	}

	function format(rgb, alpha) {
		if (alpha < 1) {
			return 'rgba(' + rgb.join(', ') + ', ' + (Math.round(alpha * 100) / 100) + ')';
		}
		return '#' + rgb.map(pad).join('');
	}

	var openRoot = null;

	window.Vgui.register('color-input', function (root) {
		var swatch = root.querySelector('.vgui-color-input__swatch');
		var text = root.querySelector('.vgui-color-input__text');
		var overlay = root.querySelector('.vgui-color-input__overlay');
		var popover = root.querySelector('.vgui-color-input__popover');
		var area = root.querySelector('.vgui-color-input__area');
		var thumb = root.querySelector('.vgui-color-input__thumb');
		var hue = root.querySelector('.vgui-color-input__hue');
		var alphaRange = root.querySelector('.vgui-color-input__alpha');
		var presets = root.querySelectorAll('.vgui-color-input__preset');
		if (!swatch || !text) {
			return;
		}

		var hsv = { h: 0, s: 0, v: 0 };
		var alpha = 1;
		// While the picker writes the field, keep its own hsv: converting back through rgb loses
		// the hue at black and grey, and the thumb would jump.
		var committing = false;

		// Paint the preset buttons; kses does not allow a style attribute in the markup.
		Array.prototype.forEach.call(presets, function (preset) {
			preset.style.background = preset.getAttribute('data-color');
		});

		function paintPicker() {
			if (!area) {
				return;
			}
			var rgb = hsvToRgb(hsv.h, hsv.s, hsv.v);
			area.style.setProperty('--vgui-hue', String(Math.round(hsv.h)));
			thumb.style.left = (hsv.s * 100) + '%';
			thumb.style.top = ((1 - hsv.v) * 100) + '%';
			thumb.style.background = 'rgb(' + rgb.join(', ') + ')';
			area.setAttribute('aria-valuenow', String(Math.round(hsv.s * 100)));
			area.setAttribute('aria-valuetext', 'Metning ' + Math.round(hsv.s * 100) + ' %, lysstyrke ' + Math.round(hsv.v * 100) + ' %');
			hue.value = String(Math.round(hsv.h));
			if (alphaRange) {
				alphaRange.value = String(Math.round(alpha * 100));
				alphaRange.style.setProperty('--vgui-color-rgb', rgb.join(' '));
			}
			var current = text.value.trim().toLowerCase();
			Array.prototype.forEach.call(presets, function (preset) {
				preset.setAttribute('aria-pressed', preset.getAttribute('data-color') === current ? 'true' : 'false');
			});
		}

		// Text field -> chip and picker.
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
			if (color && !committing) {
				hsv = rgbToHsv(color.rgb, hsv.h);
				alpha = color.alpha;
			}
			if (color) {
				if (overlay) {
					overlay.style.backgroundColor = 'rgba(' + color.rgb.join(', ') + ', ' + color.alpha + ')';
				}
			} else if (overlay) {
				overlay.style.backgroundColor = '';
			}
			if (color && color.alpha < 1) {
				root.setAttribute('data-alpha', 'true');
			} else {
				root.removeAttribute('data-alpha');
			}
			paintPicker();
		}

		// Picker -> text field. The field fires input, so the save bar sees the change.
		function commit() {
			committing = true;
			text.value = format(hsvToRgb(hsv.h, hsv.s, hsv.v), alpha);
			sync();
			text.dispatchEvent(new Event('input', { bubbles: true }));
			committing = false;
		}

		function setOpen(open, returnFocus) {
			if (!popover) {
				return;
			}
			if (open) {
				if (openRoot && openRoot !== root && openRoot.vgui_closeColor) {
					openRoot.vgui_closeColor(false);
				}
				openRoot = root;
				// An empty field starts the picker on a visible color instead of black.
				if (root.getAttribute('data-state') !== 'valid') {
					hsv = { h: hsv.h, s: 0.75, v: 0.9 };
				}
				popover.hidden = false;
				root.setAttribute('data-open', 'true');
				swatch.setAttribute('aria-expanded', 'true');
				paintPicker();
				area.focus();
			} else {
				if (popover.hidden) {
					return;
				}
				popover.hidden = true;
				root.removeAttribute('data-open');
				swatch.setAttribute('aria-expanded', 'false');
				if (openRoot === root) {
					openRoot = null;
				}
				if (returnFocus) {
					swatch.focus();
				}
			}
		}
		root.vgui_closeColor = setOpen.bind(null, false);

		swatch.addEventListener('click', function () {
			setOpen(popover ? popover.hidden : false, true);
		});

		if (popover) {
			popover.addEventListener('keydown', function (event) {
				if (event.key === 'Escape') {
					event.preventDefault();
					event.stopPropagation();
					setOpen(false, true);
				}
			});

			// Tab out of the picker closes it.
			root.addEventListener('focusout', function (event) {
				if (event.relatedTarget && !root.contains(event.relatedTarget)) {
					setOpen(false, false);
				}
			});

			document.addEventListener('pointerdown', function (event) {
				if (!popover.hidden && !root.contains(event.target)) {
					setOpen(false, false);
				}
			});
		}

		if (area) {
			var dragging = false;
			var fromPointer = function (event) {
				var box = area.getBoundingClientRect();
				hsv.s = clamp((event.clientX - box.left) / box.width, 0, 1);
				hsv.v = 1 - clamp((event.clientY - box.top) / box.height, 0, 1);
				commit();
			};
			area.addEventListener('pointerdown', function (event) {
				dragging = true;
				if (area.setPointerCapture) {
					area.setPointerCapture(event.pointerId);
				}
				area.focus();
				fromPointer(event);
			});
			area.addEventListener('pointermove', function (event) {
				if (dragging) {
					fromPointer(event);
				}
			});
			area.addEventListener('pointerup', function () {
				dragging = false;
			});
			area.addEventListener('keydown', function (event) {
				var step = event.shiftKey ? 0.1 : 0.01;
				var moves = {
					ArrowLeft: ['s', -step],
					ArrowRight: ['s', step],
					ArrowDown: ['v', -step],
					ArrowUp: ['v', step]
				};
				var move = moves[event.key];
				if (!move) {
					return;
				}
				event.preventDefault();
				hsv[move[0]] = clamp(hsv[move[0]] + move[1], 0, 1);
				commit();
			});
		}

		if (hue) {
			hue.addEventListener('input', function () {
				hsv.h = Number(hue.value);
				commit();
			});
		}

		if (alphaRange) {
			alphaRange.addEventListener('input', function () {
				alpha = Number(alphaRange.value) / 100;
				commit();
			});
		}

		Array.prototype.forEach.call(presets, function (preset) {
			preset.addEventListener('click', function () {
				text.value = preset.getAttribute('data-color');
				sync();
				text.dispatchEvent(new Event('input', { bubbles: true }));
			});
		});

		text.addEventListener('input', sync);
		// The save bar restored the value.
		text.addEventListener('vgui:reset', sync);
		sync();
	});
}());
