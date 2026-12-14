/*
 * Videogalleri admin. Det meste kommer fra kodekassa-ui (window.Vgui).
 * Her ligger bare det som er pluginens eget:
 * 1. Legg et søketreff (combobox med serversøk) inn som rad i Koblinger (repeater).
 * 2. Oppdater editoren etter lagring (lenke, dato, kortnavn, varighet, bilde).
 * 3. Flytt opp/ned og dra i Rekkefølge.
 */
(function () {
	'use strict';

	var Vgui = window.Vgui || {};

	function onReady(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	function announce(region, text) {
		if (!region) {
			return;
		}
		region.textContent = '';
		window.setTimeout(function () {
			region.textContent = text;
		}, 50);
	}

	/* ---------- 1. Koblinger: søk og legg til ---------- */

	// Combobox med serversøk (vg_search_links). Et valgt treff blir en ny rad i repeateren.
	function initLinkSearch(box) {
		var card = box.closest('.vgui-card__content') || box.parentNode;
		var repeater = card.querySelector('.vg-links');
		var combo = box.querySelector('[data-vg-link-combo]');
		var status = box.querySelector('[data-vg-link-status]');
		if (!repeater || !combo || !Vgui.combobox || !Vgui.repeater) {
			return;
		}

		// Husk beskrivelsen til hvert treff, så raden får «Side · Forelder» som i lagret tilstand.
		var url = combo.getAttribute('data-source');
		var described = {};
		Vgui.combobox.source(combo, function (query, signal) {
			var full = url + '&q=' + encodeURIComponent(query);
			return window.fetch(full, { credentials: 'same-origin', signal: signal })
				.then(function (res) {
					if (!res.ok) {
						throw new Error('HTTP ' + res.status);
					}
					return res.json();
				})
				.then(function (json) {
					var items = json && json.success && Array.isArray(json.data) ? json.data : [];
					items.forEach(function (item) {
						described[item.value] = item.description || '';
					});
					return items;
				});
		});

		function linked(type, id) {
			return Vgui.repeater.rows(repeater).some(function (row) {
				var t = row.querySelector('[data-field="type"]');
				var i = row.querySelector('[data-field="id"]');
				return t && i && t.value === type && i.value === id;
			});
		}

		combo.addEventListener('vgui:change', function (event) {
			var value = event.detail && event.detail.value ? String(event.detail.value) : '';
			var label = event.detail && event.detail.label ? String(event.detail.label) : '';
			var parts = value.split(':');
			if (parts.length !== 2) {
				return;
			}
			// Tøm søket igjen, så neste søk starter blankt.
			Vgui.combobox.set(combo, '', '');

			if (linked(parts[0], parts[1])) {
				var note = '«' + label + '» er allerede koblet.';
				if (Vgui.toast) {
					Vgui.toast(note, { type: 'info' });
				} else {
					announce(status, note);
				}
				return;
			}
			var row = Vgui.repeater.add(repeater, { type: parts[0], id: parts[1] });
			if (!row) {
				return;
			}
			var title = row.querySelector('.vgui-repeater-row__title');
			var description = row.querySelector('.vgui-repeater-row__description');
			if (title) {
				title.textContent = label;
			}
			if (description) {
				description.textContent = described[value] || '';
			}
		});
	}

	/* ---------- 2. Editoren etter lagring ---------- */

	function initEditor(editor) {
		var params = new URLSearchParams(window.location.search);
		if (params.get('vg-saved') === '1') {
			params.delete('vg-saved');
			var clean = window.location.pathname + (params.toString() ? '?' + params.toString() : '') + window.location.hash;
			window.history.replaceState(null, '', clean);
			if (Vgui.toast) {
				Vgui.toast('Videoen er lagret', { type: 'success' });
			}
		}

		editor.addEventListener('vgui:saved', function (event) {
			var data = event.detail && event.detail.response ? event.detail.response : {};

			// Ny video: last inn den vanlige redigeringssiden.
			if (data.redirect) {
				window.location.assign(data.redirect);
				return;
			}

			var link = editor.querySelector('.vgui-cpt-title__permalink a');
			if (link && data.permalink) {
				link.href = data.permalink;
				link.textContent = data.permalink;
			}
			var date = editor.querySelector('.vgui-publish-box__date');
			if (date && data.date && date.lastChild) {
				date.lastChild.textContent = ' ' + data.date;
			}
			var preview = editor.querySelector('.vgui-publish-box__preview');
			if (preview && data.preview) {
				preview.href = data.preview;
			}
			var slug = editor.querySelector('[data-field="post_name"]');
			if (slug && typeof data.slug === 'string') {
				slug.value = data.slug;
			}
			var status = editor.querySelector('[data-field="post_status"]');
			if (status && data.status) {
				status.value = data.status;
			}
			var videoUrl = editor.querySelector('[data-field="vg_video_url"]');
			if (videoUrl && typeof data.videoUrl === 'string') {
				videoUrl.value = data.videoUrl;
			}
			var hint = editor.querySelector('[data-vg-duration-hint]');
			if (hint) {
				hint.textContent = data.durationHint || '';
				hint.hidden = !data.durationHint;
			}
			if (data.thumbnail && Vgui.mediaField) {
				var field = editor.querySelector('.vgui-media-field');
				if (field) {
					if (data.thumbnail.id) {
						Vgui.mediaField.set(field, data.thumbnail);
					} else {
						Vgui.mediaField.clear(field);
					}
				}
			}

			// Serveren kan ha endret kortnavn og bilde. Ta nytt utgangspunkt.
			if (Vgui.markClean) {
				Vgui.markClean(editor);
			}
		});
	}

	/* ---------- 3. Rekkefølge ---------- */

	function orderList() {
		return document.querySelector('[data-vg-order]');
	}

	function orderRows(list) {
		return Array.prototype.filter.call(list.children, function (el) {
			return el.classList.contains('vg-order__row');
		});
	}

	function refreshOrder(list) {
		var rows = orderRows(list);
		rows.forEach(function (row, i) {
			row.setAttribute('draggable', 'true');
			var num = row.querySelector('.vg-order__num');
			if (num) {
				num.textContent = String(i + 1);
			}
			var up = row.querySelector('[data-vg-move="up"]');
			var down = row.querySelector('[data-vg-move="down"]');
			if (up) {
				up.disabled = i === 0;
			}
			if (down) {
				down.disabled = i === rows.length - 1;
			}
		});
	}

	function orderMoved(list, row) {
		refreshOrder(list);
		var rows = orderRows(list);
		announce(
			document.querySelector('[data-vg-order-live]'),
			'«' + row.getAttribute('data-title') + '» er nå nummer ' + (rows.indexOf(row) + 1) + ' av ' + rows.length + '.'
		);
		list.dispatchEvent(new CustomEvent('vgui:change', { bubbles: true }));
	}

	function initOrder() {
		var list = orderList();
		if (!list) {
			return;
		}
		refreshOrder(list);
		var dragged = null;

		document.addEventListener('click', function (event) {
			var btn = event.target.closest ? event.target.closest('[data-vg-move]') : null;
			var current = orderList();
			if (!btn || btn.disabled || !current || !current.contains(btn)) {
				return;
			}
			event.preventDefault();
			var row = btn.closest('.vg-order__row');
			var rows = orderRows(current);
			var index = rows.indexOf(row);
			var up = btn.getAttribute('data-vg-move') === 'up';
			if (up && index > 0) {
				current.insertBefore(row, rows[index - 1]);
			} else if (!up && index < rows.length - 1) {
				current.insertBefore(row, rows[index + 1].nextSibling);
			} else {
				return;
			}
			orderMoved(current, row);
			// Flyttingen tar fokus fra knappen. Sett det tilbake, på den andre pilen hvis denne ble deaktivert.
			var target = btn.disabled ? row.querySelector('[data-vg-move="' + (up ? 'down' : 'up') + '"]') : btn;
			if (target && !target.disabled) {
				target.focus();
			}
		});

		document.addEventListener('dragstart', function (event) {
			var row = event.target.closest ? event.target.closest('.vg-order__row') : null;
			if (!row || !orderList().contains(row)) {
				return;
			}
			dragged = row;
			row.classList.add('is-dragging');
			event.dataTransfer.effectAllowed = 'move';
			event.dataTransfer.setData('text/plain', row.getAttribute('data-title') || '');
		});
		document.addEventListener('dragover', function (event) {
			var current = orderList();
			if (!dragged || !current) {
				return;
			}
			var over = event.target.closest ? event.target.closest('.vg-order__row') : null;
			if (!over || over === dragged || !current.contains(over)) {
				return;
			}
			event.preventDefault();
			var box = over.getBoundingClientRect();
			var after = event.clientY > box.top + box.height / 2;
			current.insertBefore(dragged, after ? over.nextSibling : over);
		});
		document.addEventListener('drop', function (event) {
			if (dragged) {
				event.preventDefault();
			}
		});
		document.addEventListener('dragend', function () {
			var current = orderList();
			if (!dragged || !current) {
				return;
			}
			var row = dragged;
			dragged = null;
			row.classList.remove('is-dragging');
			orderMoved(current, row);
		});

		// Tilbakestill bytter ut listen med en kopi av utgangspunktet.
		document.addEventListener('vgui:reset', function () {
			var current = orderList();
			if (current) {
				refreshOrder(current);
			}
		});
	}

	onReady(function () {
		var search = document.querySelector('[data-vg-link-search]');
		if (search) {
			initLinkSearch(search);
		}
		var editor = document.querySelector('.vgui-cpt.vg-editor, .vg-editor');
		if (editor) {
			initEditor(editor.closest('.vgui-cpt') || editor);
		}
		initOrder();
	});
}());
