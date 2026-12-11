/* wpui media-field@2.0.0 */
/* Media field: wp.media picker. Strings come from data-* on the root. */
(function () {
	'use strict';

	var Vgui = window.Vgui;
	if (!Vgui || !Vgui.register) {
		return;
	}

	Vgui.register('media-field', function (root) {
		var input = root.querySelector('.vgui-media-field__input');
		var empty = root.querySelector('.vgui-media-field__empty');
		var preview = root.querySelector('.vgui-media-field__preview');
		var thumb = root.querySelector('.vgui-media-field__thumb');
		var name = root.querySelector('.vgui-media-field__name');
		var meta = root.querySelector('.vgui-media-field__meta');
		var featured = root.getAttribute('data-variant') === 'featured';
		// What the field shows for each attachment id it has seen: { url, name, meta }.
		var seen = {};
		var frame = null;

		if (!input || !empty || !preview || !thumb) {
			return;
		}
		if (input.value && root.getAttribute('data-url')) {
			seen[input.value] = {
				url: root.getAttribute('data-url'),
				name: name ? name.textContent : '',
				meta: meta ? meta.textContent : ''
			};
		}

		function render(focusAfter) {
			var info = input.value ? seen[input.value] : null;
			var url = info ? info.url : '';
			var img = thumb.querySelector('.vgui-media-field__img');
			if (url) {
				if (!img) {
					img = document.createElement('img');
					img.className = 'vgui-media-field__img';
					img.alt = '';
					thumb.appendChild(img);
				}
				img.src = url;
			} else if (img) {
				img.parentNode.removeChild(img);
			}
			if (name) {
				name.textContent = info ? info.name : '';
			}
			if (meta) {
				meta.textContent = info ? info.meta : '';
			}
			empty.hidden = !!url;
			preview.hidden = !url;
			if (focusAfter) {
				var target = (url ? preview : empty).querySelector('.vgui-media-field__select');
				if (target) {
					target.focus();
				}
			}
		}

		function changed() {
			input.dispatchEvent(new Event('change', { bubbles: true }));
			root.dispatchEvent(new CustomEvent('vgui:change', { bubbles: true, detail: { value: input.value } }));
		}

		function describe(attachment) {
			var parts = [];
			if (attachment.width && attachment.height) {
				parts.push(attachment.width + ' × ' + attachment.height);
			}
			if (attachment.filesizeHumanReadable) {
				parts.push(attachment.filesizeHumanReadable);
			}
			return parts.join(' · ');
		}

		root.addEventListener('click', function (event) {
			var target = event.target;
			if (!target || !target.closest) {
				return;
			}
			if (target.closest('.vgui-media-field__select')) {
				event.preventDefault();
				if (!window.wp || !window.wp.media) {
					if (window.console) {
						window.console.error('wp.media mangler. Kall wp_enqueue_media() på denne skjermen.');
					}
					return;
				}
				if (!frame) {
					frame = window.wp.media({
						title: root.getAttribute('data-frame-title') || '',
						button: { text: root.getAttribute('data-frame-button') || '' },
						library: { type: 'image' },
						multiple: false
					});
					frame.on('select', function () {
						var attachment = frame.state().get('selection').first().toJSON();
						var sizes = attachment.sizes || {};
						var pick = featured
							? sizes.medium_large || sizes.large || sizes.full
							: sizes.thumbnail || sizes.medium || sizes.full;
						input.value = String(attachment.id);
						seen[input.value] = {
							url: pick && pick.url ? pick.url : attachment.url,
							name: attachment.filename || attachment.title || '',
							meta: describe(attachment)
						};
						render(true);
						changed();
					});
				}
				frame.open();
				return;
			}
			if (target.closest('.vgui-media-field__remove')) {
				event.preventDefault();
				input.value = '';
				render(true);
				changed();
			}
		});

		// The save bar restored the value.
		input.addEventListener('vgui:reset', function () {
			render(false);
		});
	});
}());
