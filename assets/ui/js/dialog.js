/* wpui dialog@1.0.0 */
(function () {
	'use strict';

	if (!window.Vg || !window.Vg.register) {
		return;
	}

	window.Vg.register('dialog', function (root) {
		var dialog = root.querySelector('dialog');
		var openBtn = root.querySelector('[data-vg-dialog-open]');
		if (!dialog || !openBtn) {
			return;
		}
		var opener = null;

		function remember() {
			opener = document.activeElement;
		}

		function restore() {
			if (opener && opener.focus) {
				opener.focus();
			}
		}

		openBtn.addEventListener('click', function () {
			remember();
			if (dialog.showModal) {
				dialog.showModal();
			} else {
				dialog.setAttribute('open', 'open');
			}
			var cancel = dialog.querySelector('[data-vg-dialog-cancel]');
			var focusTarget = cancel || dialog.querySelector('button');
			if (focusTarget && focusTarget.focus) {
				focusTarget.focus();
			}
		});

		root.addEventListener('click', function (event) {
			var el = event.target;
			while (el && el !== root) {
				if (el.getAttribute && el.getAttribute('data-vg-dialog-cancel') !== null) {
					event.preventDefault();
					if (dialog.close) {
						dialog.close('cancel');
					} else {
						dialog.removeAttribute('open');
						restore();
					}
					return;
				}
				el = el.parentNode;
			}
		});

		dialog.addEventListener('close', function () {
			restore();
			if (dialog.returnValue === 'confirm') {
				root.dispatchEvent(new CustomEvent('vg:confirm', { bubbles: true }));
			}
		});

		dialog.addEventListener('cancel', function () {
			/* Native Esc. close follows and restores focus. */
		});
	});
}());
