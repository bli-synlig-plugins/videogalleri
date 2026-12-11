/*
 * Videogalleri admin. Det meste kommer fra kodekassa-ui (window.Vgui).
 * Her ligger bare det som er pluginens eget:
 * 1. Søk etter innhold og legg det til som rad i Koblinger (repeater).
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

	function initLinkSearch(box) {
		var card = box.closest('.vgui-card__content') || box.parentNode;
		var repeater = card.querySelector('.vg-links');
		var query = box.querySelector('[data-vg-link-query]');
		var results = box.querySelector('[data-vg-link-results]');
		var status = box.querySelector('[data-vg-link-status]');
		var ajaxUrl = box.getAttribute('data-ajax-url');
		var nonce = box.getAttribute('data-nonce');
		var timer = null;
		var seq = 0;

		if (!repeater || !query || !results) {
			return;
		}

		function currentType() {
			var checked = box.querySelector('[data-vg-link-type] input:checked');
			return checked ? checked.value : 'page';
		}

		function rows() {
			var list = repeater.querySelector('.vgui-repeater__list');
			return list ? Array.prototype.filter.call(list.children, function (el) {
				return el.classList.contains('vgui-repeater-row');
			}) : [];
		}

		function linkedKeys() {
			var keys = {};
			rows().forEach(function (row) {
				var type = row.querySelector('[data-field="type"]');
				var id = row.querySelector('[data-field="id"]');
				if (type && id) {
					keys[type.value + ':' + id.value] = true;
				}
			});
			return keys;
		}

		// Treff som allerede er koblet kan ikke legges til en gang til.
		function markAdded() {
			var keys = linkedKeys();
			var buttons = results.querySelectorAll('[data-vg-add]');
			for (var i = 0; i < buttons.length; i++) {
				var btn = buttons[i];
				var added = !!keys[btn.getAttribute('data-type') + ':' + btn.getAttribute('data-id')];
				var label = btn.querySelector('.vgui-btn__label');
				if (label && !btn.hasAttribute('data-label')) {
					btn.setAttribute('data-label', label.textContent);
				}
				btn.disabled = added;
				if (label) {
					label.textContent = added ? btn.getAttribute('data-added-label') : btn.getAttribute('data-label');
				}
			}
		}

		function load() {
			var mine = ++seq;
			var term = query.value.trim();
			var url = ajaxUrl + '?action=vg_search_posts&nonce=' + encodeURIComponent(nonce)
				+ '&post_type=' + encodeURIComponent(currentType())
				+ '&q=' + encodeURIComponent(term.length >= 2 ? term : '');
			results.setAttribute('aria-busy', 'true');
			window.fetch(url, { credentials: 'same-origin' })
				.then(function (res) {
					return res.json();
				})
				.then(function (json) {
					if (mine !== seq) {
						return;
					}
					results.removeAttribute('aria-busy');
					if (!json || !json.success) {
						results.innerHTML = '';
						announce(status, 'Kunne ikke søke. Prøv igjen.');
						return;
					}
					// Markupen er laget av vgui_item()/vgui_empty() på serveren og vasket med wp_kses.
					results.innerHTML = json.data.html;
					markAdded();
					var count = json.data.items.length;
					if (json.data.recent) {
						announce(status, count ? 'Viser ' + count + ' nyeste.' : 'Ingenting å vise.');
					} else {
						announce(status, count === 1 ? '1 treff.' : count + ' treff.');
					}
				})
				.catch(function () {
					if (mine === seq) {
						results.removeAttribute('aria-busy');
						announce(status, 'Kunne ikke søke. Prøv igjen.');
					}
				});
		}

		function add(btn) {
			var addButton = repeater.querySelector('.vgui-repeater__add');
			if (!addButton) {
				return;
			}
			// Repeateren lager raden fra malen (id-er, navn, nummer, fokus, melding).
			addButton.click();
			var all = rows();
			var row = all[all.length - 1];
			if (!row) {
				return;
			}
			var type = row.querySelector('[data-field="type"]');
			var id = row.querySelector('[data-field="id"]');
			var title = row.querySelector('.vgui-repeater-row__title');
			var description = row.querySelector('.vgui-repeater-row__description');
			type.value = btn.getAttribute('data-type');
			id.value = btn.getAttribute('data-id');
			if (title) {
				title.textContent = btn.getAttribute('data-title');
			}
			if (description) {
				description.textContent = btn.getAttribute('data-description');
			}
			// Lagringslinjen ser endringen på input.
			id.dispatchEvent(new Event('input', { bubbles: true }));
			markAdded();
		}

		query.addEventListener('input', function () {
			window.clearTimeout(timer);
			timer = window.setTimeout(load, 250);
		});
		// Enter i søket skal ikke sende form#post (det blir lagring).
		query.addEventListener('keydown', function (event) {
			if (event.key === 'Enter') {
				event.preventDefault();
				window.clearTimeout(timer);
				load();
			}
		});
		box.addEventListener('change', function (event) {
			if (event.target && event.target.closest('[data-vg-link-type]')) {
				load();
			}
		});
		results.addEventListener('click', function (event) {
			var btn = event.target.closest ? event.target.closest('[data-vg-add]') : null;
			if (btn && !btn.disabled) {
				event.preventDefault();
				add(btn);
			}
		});
		// Rad fjernet, eller Tilbakestill: knappene i treffene følger listen.
		repeater.addEventListener('vgui:change', markAdded);
		repeater.addEventListener('vgui:reset', markAdded);

		load();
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
			var hint = editor.querySelector('[data-vg-duration-hint]');
			if (hint) {
				hint.textContent = data.durationHint || '';
				hint.hidden = !data.durationHint;
			}
			if (data.thumbnailHtml) {
				var field = editor.querySelector('.vgui-media-field');
				if (field) {
					var holder = document.createElement('div');
					holder.innerHTML = data.thumbnailHtml;
					var fresh = holder.firstElementChild;
					field.parentNode.replaceChild(fresh, field);
					document.dispatchEvent(new CustomEvent('vgui:init', { detail: { root: fresh } }));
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

	/*
	 * Midlertidig omvei for kodekassa-ui: vgui_dialog() lager <form method="dialog">,
	 * men editoren ligger inne i form#post. Nøstede skjema forkastes av HTML-parseren,
	 * så Fjern/Avbryt sender form#post (som lagrer) i stedet for å lukke dialogen.
	 * Her lukkes dialogen med knappens verdi, slik method="dialog" ville gjort.
	 */
	document.addEventListener('click', function (event) {
		var btn = event.target.closest ? event.target.closest('dialog.vgui-dialog button[type="submit"]') : null;
		if (!btn || !btn.form || btn.closest('form') === btn.form && btn.form.getAttribute('method') === 'dialog') {
			return;
		}
		var dialog = btn.closest('dialog');
		event.preventDefault();
		event.stopPropagation();
		if (Vgui.dialog && dialog.id) {
			Vgui.dialog.close(dialog.id, btn.value || 'cancel');
		} else {
			dialog.close(btn.value || 'cancel');
		}
	}, true);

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
