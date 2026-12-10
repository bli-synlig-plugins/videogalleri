/* wpui slider@1.0.0 */
(function () {
	'use strict';

	if (!window.Vgui || !window.Vgui.register) {
		return;
	}

	window.Vgui.register('slider', function (root) {
		var input = root.querySelector('input');
		var output = root.querySelector('.vgui-slider__value');
		if (!input || !output) {
			return;
		}
		function paint() {
			var suffix = root.getAttribute('data-suffix') || '';
			var text = input.value + suffix;
			output.textContent = text;
			input.setAttribute('aria-valuenow', input.value);
			input.setAttribute('aria-valuetext', text);
		}
		root.addEventListener('input', paint);
		root.addEventListener('change', paint);
	});
}());
