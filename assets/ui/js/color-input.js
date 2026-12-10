/* wpui color-input@1.0.1 */
(function () {
	'use strict';
	if (typeof window.Vgui === 'undefined') {
		return;
	}

	window.Vgui.register('color-input', function (root) {
		const swatch = root.querySelector('.vgui-color-input__swatch');
		const text = root.querySelector('.vgui-color-input__text');
		if (!swatch || !text) return;

		swatch.addEventListener('input', function () {
			text.value = swatch.value;
			text.dispatchEvent(new Event('input', { bubbles: true }));
		});

		// The save bar restored the value.
		text.addEventListener('vgui:reset', function () {
			text.dispatchEvent(new Event('input'));
		});

		text.addEventListener('input', function () {
			if (/^#[0-9A-F]{6}$/i.test(text.value)) {
				swatch.value = text.value;
			} else if (/^#[0-9A-F]{3}$/i.test(text.value)) {
				let hex = text.value;
				swatch.value = '#' + hex[1] + hex[1] + hex[2] + hex[2] + hex[3] + hex[3];
			}
		});
	});
})();
