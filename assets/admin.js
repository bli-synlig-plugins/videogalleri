(function ($) {
	'use strict';

	function initLinks() {
		if (typeof vgAdmin === 'undefined') {
			return;
		}

		var root = document.querySelector('[data-vg-links]');
		if (!root) {
			return;
		}

		var cfg = vgAdmin;
		var list = root.querySelector('[data-vg-links-list]');
		var countEl = root.querySelector('[data-vg-links-count]');
		var typeSelect = root.querySelector('[data-vg-links-type]');
		var typeTabs = root.querySelectorAll('.vg-seg [data-value]');
		var search = root.querySelector('[data-vg-links-search]');
		var hint = root.querySelector('[data-vg-links-hint]');
		var results = root.querySelector('[data-vg-links-results]');
		var template = document.getElementById('vg-link-card-template');
		var searchTimer = null;

		function currentType() {
			return typeSelect ? typeSelect.value : 'page';
		}

		function linkedIds() {
			return Array.prototype.map.call(list.querySelectorAll('[data-vg-link-card]'), function (card) {
				return String(card.getAttribute('data-id') || '');
			});
		}

		function reindex() {
			var cards = list.querySelectorAll('[data-vg-link-card]');
			cards.forEach(function (card, index) {
				card.querySelectorAll('[name]').forEach(function (el) {
					el.name = el.name.replace(/vg_links\[[^\]]+\]/, 'vg_links[' + index + ']');
				});
			});
			if (countEl) {
				countEl.textContent = cards.length === 1
					? cfg.i18n.oneLink
					: String(cfg.i18n.nLinks).replace('%d', String(cards.length));
			}
		}

		function addLink(item) {
			if (!template || linkedIds().indexOf(String(item.id)) !== -1) {
				return;
			}

			var node = template.content.firstElementChild.cloneNode(true);
			node.setAttribute('data-id', String(item.id));
			node.querySelector('[data-vg-link-type]').value = item.type || currentType();
			node.querySelector('[data-vg-link-id]').value = String(item.id);
			node.querySelector('[data-vg-link-title]').textContent = item.title || '';
			var sub = node.querySelector('[data-vg-link-sub]');
			if (item.subtitle) {
				sub.textContent = item.subtitle;
				sub.hidden = false;
			} else {
				sub.textContent = '';
				sub.hidden = true;
			}
			node.querySelector('[data-vg-link-badge]').textContent = item.type_label || '';
			var checkbox = node.querySelector('input[type="checkbox"]');
			if (checkbox) {
				checkbox.checked = true;
			}
			list.appendChild(node);
			reindex();
			search.value = '';
			runSearch();
		}

		function renderResults(items) {
			results.innerHTML = '';
			var taken = linkedIds();
			var visible = (items || []).filter(function (item) {
				return taken.indexOf(String(item.id)) === -1;
			});

			if (!visible.length) {
				results.innerHTML = '<div class="vg-links__empty">' + cfg.i18n.noResults + '</div>';
				results.hidden = false;
				return;
			}

			visible.forEach(function (item) {
				var row = document.createElement('div');
				row.className = 'vg-links__result';

				var body = document.createElement('div');
				body.className = 'vg-links__result-body';
				var title = document.createElement('span');
				title.className = 'vg-links__result-title';
				title.textContent = item.title;
				body.appendChild(title);
				if (item.subtitle) {
					var sub = document.createElement('span');
					sub.className = 'vg-links__result-sub';
					sub.textContent = item.subtitle;
					body.appendChild(sub);
				}

				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'vg-btn';
				btn.textContent = cfg.i18n.add;
				btn.addEventListener('click', function () {
					addLink(item);
				});

				row.appendChild(body);
				row.appendChild(btn);
				results.appendChild(row);
			});

			results.hidden = false;
		}

		function runSearch() {
			var type = currentType();
			if (!type) {
				return;
			}

			var q = search.value.trim();
			if (hint) {
				hint.hidden = q.length >= 2;
			}

			$.getJSON(cfg.ajaxUrl, {
				action: 'vg_search_posts',
				nonce: cfg.nonce,
				post_type: type,
				q: q
			}).done(function (response) {
				var items = (response && response.success && response.data && response.data.items) || [];
				renderResults(items);
			}).fail(function () {
				results.innerHTML = '<div class="vg-links__empty">' + cfg.i18n.loadError + '</div>';
				results.hidden = false;
			});
		}

		list.addEventListener('click', function (event) {
			var btn = event.target.closest('[data-vg-link-remove]');
			if (!btn) {
				return;
			}
			event.preventDefault();
			var card = btn.closest('[data-vg-link-card]');
			if (card) {
				card.remove();
				reindex();
				runSearch();
			}
		});

		Array.prototype.forEach.call(typeTabs, function (tab) {
			tab.addEventListener('click', function () {
				Array.prototype.forEach.call(typeTabs, function (other) {
					other.setAttribute('aria-pressed', other === tab ? 'true' : 'false');
				});
				if (typeSelect) {
					typeSelect.value = tab.getAttribute('data-value') || 'page';
				}
				search.value = '';
				runSearch();
			});
		});

		search.addEventListener('input', function () {
			clearTimeout(searchTimer);
			searchTimer = setTimeout(runSearch, 250);
		});

		runSearch();
	}

	var $list = $('#vg-order-list');
	var $save = $('#vg-order-save');
	var $status = $('#vg-order-status');

	if ($list.length && typeof vgOrder !== 'undefined') {
		var initialOrder = $list.children().map(function () {
			return $(this).data('id');
		}).get().join(',');

		$list.sortable({
			handle: '.vg-order-handle',
			axis: 'y',
			update: function () {
				updateNumbers();
				checkDirty();
			}
		});

		function updateNumbers() {
			$list.children('.vg-order-item').each(function (index) {
				$(this).find('.vg-order-num').text(index + 1);
			});
		}

		function checkDirty() {
			var current = $list.children().map(function () {
				return $(this).data('id');
			}).get().join(',');

			var dirty = current !== initialOrder;
			$save.prop('disabled', !dirty);

			if (!dirty) {
				$status.text('');
			}
		}

		$save.on('click', function () {
			var order = $list.children().map(function () {
				return $(this).data('id');
			}).get();

			$save.prop('disabled', true);
			$status.text(vgOrder.i18n.saving);

			$.post(vgOrder.ajaxUrl, {
				action: 'vg_save_order',
				nonce: vgOrder.nonce,
				order: order
			}).done(function (response) {
				if (response.success) {
					initialOrder = order.join(',');
					$status.text(vgOrder.i18n.saved);
				} else {
					$status.text(vgOrder.i18n.error);
					$save.prop('disabled', false);
				}
			}).fail(function () {
				$status.text(vgOrder.i18n.error);
				$save.prop('disabled', false);
			});
		});
	}

	$(function () {
		initLinks();
	});
})(jQuery);
