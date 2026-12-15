/* wpui dialog@1.4.0 */
(function () {
	'use strict';

	if (!window.Vgui) {
		return;
	}

	// One opener per dialog, so two dialogs never restore focus to each other's trigger.
	var openers = typeof WeakMap === 'function' ? new WeakMap() : null;
	var wired = typeof WeakSet === 'function' ? new WeakSet() : null;

	function find(id) {
		var dialog = id ? document.getElementById(id) : null;
		return dialog && dialog.tagName === 'DIALOG' ? dialog : null;
	}

	function setOpener(dialog, el) {
		if (openers) {
			openers.set(dialog, el);
		} else {
			dialog.vgui_opener = el;
		}
	}

	function getOpener(dialog) {
		return openers ? openers.get(dialog) : dialog.vgui_opener;
	}

	function restoreFocus(dialog) {
		var opener = getOpener(dialog);
		setOpener(dialog, null);
		if (opener && opener.focus && document.contains(opener)) {
			opener.focus();
		}
	}

	// Works for any <dialog class="vgui-dialog">, with or without the .vgui-dialog-root wrapper.
	function wire(dialog) {
		if (wired) {
			if (wired.has(dialog)) {
				return;
			}
			wired.add(dialog);
		} else {
			if (dialog.getAttribute('data-vgui-dialog-ready') === '1') {
				return;
			}
			dialog.setAttribute('data-vgui-dialog-ready', '1');
		}
		// A click on the backdrop lands on the <dialog> itself, outside the panel's box.
		// Both press and release must be outside, so a text selection dragged out of the panel does not close it.
		var pressedOutside = false;
		function outside(event) {
			if (event.target !== dialog) {
				return false;
			}
			var box = dialog.getBoundingClientRect();
			return event.clientX < box.left || event.clientX > box.right ||
				event.clientY < box.top || event.clientY > box.bottom;
		}
		dialog.addEventListener('pointerdown', function (event) {
			pressedOutside = outside(event);
		});
		dialog.addEventListener('click', function (event) {
			var dismiss = pressedOutside && outside(event) &&
				dialog.getAttribute('data-dismissible') !== 'false';
			pressedOutside = false;
			if (dismiss) {
				window.Vgui.dialog.close(dialog.id, 'cancel');
			}
		});
		dialog.addEventListener('close', function () {
			restoreFocus(dialog);
			if (dialog.returnValue === 'confirm') {
				dialog.dispatchEvent(new CustomEvent('vgui:confirm', { bubbles: true }));
			}
		});
	}

	window.Vgui.dialog = {
		open: function (id) {
			var dialog = find(id);
			if (!dialog || dialog.open) {
				return;
			}
			wire(dialog);
			setOpener(dialog, document.activeElement);
			dialog.returnValue = '';
			if (dialog.showModal) {
				dialog.showModal();
			} else {
				dialog.setAttribute('open', 'open');
			}
			var cancel = dialog.querySelector('.vgui-dialog__actions [data-vgui-dialog-cancel]') ||
				dialog.querySelector('[data-vgui-dialog-cancel]');
			var focusTarget = cancel || dialog.querySelector('button');
			if (focusTarget && focusTarget.focus) {
				focusTarget.focus();
			}
		},
		close: function (id, returnValue) {
			var dialog = find(id);
			if (!dialog) {
				return;
			}
			if (dialog.close) {
				if (dialog.open) {
					dialog.close(returnValue || 'cancel');
				}
				return;
			}
			// No native dialog: emulate close and its event.
			dialog.removeAttribute('open');
			dialog.returnValue = returnValue || 'cancel';
			dialog.dispatchEvent(new Event('close'));
		},
		confirm: function (id) {
			return new Promise(function (resolve) {
				var dialog = find(id);
				if (!dialog) {
					resolve(false);
					return;
				}
				function onClose() {
					dialog.removeEventListener('close', onClose);
					resolve(dialog.returnValue === 'confirm');
				}
				dialog.addEventListener('close', onClose);
				window.Vgui.dialog.open(id);
			});
		}
	};

	document.addEventListener('click', function (event) {
		var target = event.target;
		if (!target || !target.closest) {
			return;
		}
		var opener = target.closest('[data-vgui-dialog-open]');
		if (opener) {
			event.preventDefault();
			window.Vgui.dialog.open(opener.getAttribute('data-vgui-dialog-open'));
			return;
		}
		var confirmButton = target.closest('[data-vgui-dialog-confirm]');
		if (confirmButton) {
			var confirmDialog = confirmButton.closest('dialog');
			if (confirmDialog) {
				event.preventDefault();
				window.Vgui.dialog.close(confirmDialog.id, 'confirm');
			}
			return;
		}
		var cancel = target.closest('[data-vgui-dialog-cancel]');
		if (cancel) {
			var dialog = cancel.closest('dialog');
			if (dialog) {
				event.preventDefault();
				window.Vgui.dialog.close(dialog.id, 'cancel');
			}
		}
	});

	if (window.Vgui.register) {
		window.Vgui.register('dialog', function (root) {
			var dialog = root.tagName === 'DIALOG' ? root : root.querySelector('dialog');
			if (dialog) {
				wire(dialog);
			}
		});
	}
}());
