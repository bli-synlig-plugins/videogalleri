/* wpui button@1.1.1 */
(function () {
	'use strict';

	if (!window.Vgui) {
		return;
	}

	var SVG = 'http://www.w3.org/2000/svg';
	// Icons hidden while loading, restored afterwards. Same rule as vgui_button( loading ).
	var stash = typeof WeakMap === 'function' ? new WeakMap() : null;

	function remember(btn, value) {
		if (stash) {
			stash.set(btn, value);
		} else {
			btn.vgui_loading_stash = value;
		}
	}

	function recall(btn) {
		var value = stash ? stash.get(btn) : btn.vgui_loading_stash;
		if (stash) {
			stash.delete(btn);
		} else {
			btn.vgui_loading_stash = null;
		}
		return value || null;
	}

	// Same markup as vgui_icon( 'loader-circle', array( 'size' => 16, 'class' => 'vgui-btn__spinner' ) ).
	function spinner() {
		var svg = document.createElementNS(SVG, 'svg');
		var attrs = {
			'class': 'vgui-icon vgui-btn__spinner',
			'width': '16',
			'height': '16',
			'viewBox': '0 0 24 24',
			'fill': 'none',
			'stroke': 'currentColor',
			'stroke-width': '2',
			'stroke-linecap': 'round',
			'stroke-linejoin': 'round',
			'focusable': 'false',
			'aria-hidden': 'true'
		};
		for (var key in attrs) {
			if (Object.prototype.hasOwnProperty.call(attrs, key)) {
				svg.setAttribute(key, attrs[key]);
			}
		}
		var path = document.createElementNS(SVG, 'path');
		path.setAttribute('d', 'M21 12a9 9 0 1 1-6.219-8.56');
		svg.appendChild(path);
		return svg;
	}

	function directIcons(btn) {
		var out = [];
		for (var i = 0; i < btn.children.length; i++) {
			var child = btn.children[i];
			// classList, not a regex: "\\b" right before the class name hides it from the prefix replacement.
			if (child.classList && child.classList.contains('vgui-icon') && !child.classList.contains('vgui-btn__spinner')) {
				out.push(child);
			}
		}
		return out;
	}

	/**
	 * Toggle the loading state. Produces the same markup as vgui_button( array( 'loading' => true ) ):
	 * aria-busy and aria-disabled on the button, the loader-circle spinner in place of the icons,
	 * and a screen-reader text read from data-loading-label (or the label argument).
	 *
	 * @param {HTMLElement} btn
	 * @param {boolean} isLoading
	 * @param {string} [label] Screen-reader text. Defaults to the button's data-loading-label.
	 */
	function setLoading(btn, isLoading, label) {
		if (!btn || btn.nodeType !== 1) {
			return;
		}
		var busy = btn.getAttribute('aria-busy') === 'true';
		if (isLoading) {
			if (busy) {
				return;
			}
			if (typeof label === 'string' && label !== '') {
				btn.setAttribute('data-loading-label', label);
			}
			var text = btn.getAttribute('data-loading-label') || '';
			var icons = directIcons(btn);
			var saved = {
				icons: [],
				ariaDisabled: btn.getAttribute('aria-disabled')
			};
			for (var i = 0; i < icons.length; i++) {
				saved.icons.push({ node: icons[i], next: icons[i].nextSibling });
				btn.removeChild(icons[i]);
			}
			remember(btn, saved);
			btn.insertBefore(spinner(), btn.firstChild);
			if (text !== '') {
				var sr = document.createElement('span');
				sr.className = 'vgui-sr-only';
				sr.setAttribute('data-vgui-loading-text', '');
				sr.textContent = text;
				btn.appendChild(sr);
			}
			btn.setAttribute('aria-busy', 'true');
			btn.setAttribute('aria-disabled', 'true');
			return;
		}

		if (!busy) {
			return;
		}
		var spin = btn.querySelector(':scope > .vgui-btn__spinner');
		if (spin) {
			btn.removeChild(spin);
		}
		var srText = btn.querySelector(':scope > [data-vgui-loading-text]');
		if (srText) {
			btn.removeChild(srText);
		}
		var back = recall(btn);
		if (back) {
			for (var j = back.icons.length - 1; j >= 0; j--) {
				var entry = back.icons[j];
				var ref = entry.next && entry.next.parentNode === btn ? entry.next : null;
				btn.insertBefore(entry.node, ref);
			}
		}
		btn.removeAttribute('aria-busy');
		if (back && back.ariaDisabled !== null) {
			btn.setAttribute('aria-disabled', back.ariaDisabled);
		} else {
			btn.removeAttribute('aria-disabled');
		}
	}

	window.Vgui.button = {
		setLoading: setLoading
	};

	// A busy button stays focusable (aria-disabled, not disabled) but must not act twice.
	document.addEventListener('click', function (event) {
		var target = event.target;
		var btn = target && target.closest ? target.closest('.vgui-btn[aria-busy="true"]') : null;
		if (btn) {
			event.preventDefault();
			event.stopImmediatePropagation();
		}
	}, true);
}());
