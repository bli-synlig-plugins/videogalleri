(function () {
	'use strict';

	var cfg = window.vgEditor;
	var root = document.getElementById('vg-editor');
	if (!cfg || !root) {
		return;
	}

	var titleInput = document.getElementById('vg-title');
	var wpTitle = document.getElementById('title');
	var thumbId = document.getElementById('vg-thumbnail');
	var thumbBefore = document.getElementById('vg-thumbnail-before');
	var thumb = document.getElementById('vg-thumb');
	var thumbImg = document.getElementById('vg-thumb-img');
	var clearThumb = document.getElementById('vg-thumb-clear');
	var linksList = root.querySelector('[data-vg-links-list]');
	var memory = null;
	var saving = false;
	var toastTimer = null;
	var frame = null;

	function namedFields() {
		return root.querySelectorAll('input, textarea, select');
	}

	function capture() {
		var fields = [];
		var nodes = namedFields();
		for (var i = 0; i < nodes.length; i++) {
			var field = nodes[i];
			if (!field.name) {
				continue;
			}
			fields.push({
				name: field.name,
				type: field.type,
				value: field.value,
				checked: !!field.checked
			});
		}
		return fields;
	}

	function serialize() {
		var fields = capture();
		var parts = [];
		for (var i = 0; i < fields.length; i++) {
			var field = fields[i];
			if (field.type === 'checkbox' || field.type === 'radio') {
				parts.push(field.name + '=' + (field.checked ? field.value : ''));
			} else {
				parts.push(field.name + '=' + field.value);
			}
		}
		return parts.join('\n');
	}

	function apply(fields) {
		var queues = {};
		for (var i = 0; i < fields.length; i++) {
			if (!queues[fields[i].name]) {
				queues[fields[i].name] = [];
			}
			queues[fields[i].name].push(fields[i]);
		}
		var nodes = namedFields();
		for (var n = 0; n < nodes.length; n++) {
			var field = nodes[n];
			if (!field.name || !queues[field.name] || !queues[field.name].length) {
				continue;
			}
			var saved = queues[field.name].shift();
			if (field.type === 'checkbox' || field.type === 'radio') {
				field.checked = saved.checked;
			} else {
				field.value = saved.value;
			}
		}
	}

	function remember() {
		memory = {
			links: linksList ? linksList.innerHTML : '',
			thumb: thumbImg ? thumbImg.getAttribute('src') || '' : '',
			fields: capture()
		};
		memory.serial = serialize();
	}

	function mark() {
		var dirty = !memory || serialize() !== memory.serial;
		var bar = document.getElementById('vg-editor-save');
		if (bar) {
			bar.classList.toggle('is-show', dirty);
		}
		root.classList.toggle('is-dirty', dirty);
	}

	function syncTitle() {
		if (titleInput && wpTitle) {
			wpTitle.value = titleInput.value;
		}
	}

	function placePermalink() {
		var titleDiv = document.getElementById('titlediv');
		if (titleDiv && titleInput && titleDiv.parentNode !== titleInput.parentNode) {
			titleInput.insertAdjacentElement('afterend', titleDiv);
		}
	}

	function updatePermalinkBox(slug, permalink) {
		if (!slug) {
			return;
		}
		var editable = document.getElementById('editable-post-name');
		var editableFull = document.getElementById('editable-post-name-full');
		var postName = document.getElementById('post_name');
		var sample = document.getElementById('sample-permalink');
		if (editable) {
			editable.textContent = slug;
		}
		if (editableFull) {
			editableFull.textContent = slug;
		}
		if (postName) {
			postName.value = slug;
		}
		if (sample && permalink) {
			var link = sample.querySelector('a');
			if (link) {
				link.href = permalink;
			}
		}
		var box = document.getElementById('edit-slug-box');
		if (box) {
			box.style.display = '';
		}
	}

	function syncSaveLabels() {
		var status = document.getElementById('vg-status');
		var stored = cfg.storedStatus || '';
		var live = stored === 'publish' || stored === 'private';
		var publishing = !!(status && status.value === 'publish' && !live);
		var buttons = root.querySelectorAll('[data-vg-save]');
		for (var i = 0; i < buttons.length; i++) {
			var side = !!buttons[i].closest('.vg-editor-side');
			buttons[i].textContent = publishing ? cfg.i18n.publish : (side ? cfg.i18n.update : cfg.i18n.save);
		}
	}

	function silenceEditorGuard() {
		if (window.jQuery) {
			window.jQuery(window).off('beforeunload.edit-post');
		}
		if (window.wp && window.wp.autosave && window.wp.autosave.server && typeof window.wp.autosave.server.suspend === 'function') {
			window.wp.autosave.server.suspend();
		}
	}

	function refreshThumb() {
		var has = !!(thumbId && thumbId.value && thumbId.value !== '0');
		var src = thumbImg ? thumbImg.getAttribute('src') || '' : '';
		if (thumb) {
			thumb.hidden = !has || src === '';
		}
		if (clearThumb) {
			clearThumb.hidden = !has;
		}
	}

	function showToast(message, isError) {
		var toast = document.getElementById('vg-editor-toast');
		if (!toast) {
			return;
		}
		toast.textContent = message;
		toast.classList.toggle('is-error', !!isError);
		toast.classList.add('is-show');
		window.clearTimeout(toastTimer);
		toastTimer = window.setTimeout(function () {
			toast.classList.remove('is-show');
		}, 2600);
	}

	function setBusy(busy) {
		var buttons = root.querySelectorAll('[data-vg-save]');
		for (var i = 0; i < buttons.length; i++) {
			buttons[i].disabled = busy;
			buttons[i].classList.toggle('is-busy', busy);
			if (busy) {
				buttons[i].setAttribute('aria-busy', 'true');
			} else {
				buttons[i].removeAttribute('aria-busy');
			}
		}
	}

	function setPreview(url) {
		var link = document.getElementById('vg-preview');
		if (!link) {
			return;
		}
		if (url) {
			link.href = url;
			link.removeAttribute('aria-disabled');
			link.removeAttribute('tabindex');
		} else {
			link.href = '#';
			link.setAttribute('aria-disabled', 'true');
			link.setAttribute('tabindex', '-1');
		}
	}

	function save() {
		var form = document.getElementById('post');
		if (!form || saving || !window.ajaxurl) {
			return;
		}
		syncTitle();
		var data = new FormData(form);
		data.set('action', 'vg_save_editor');
		if (titleInput) {
			data.set('vg_title', titleInput.value);
		}
		saving = true;
		setBusy(true);
		window.fetch(window.ajaxurl, {
			method: 'POST',
			credentials: 'same-origin',
			body: data
		}).then(function (response) {
			return response.json();
		}).then(function (json) {
			if (!json || !json.success) {
				var error = json && json.data && json.data.message ? json.data.message : cfg.i18n.couldNotSave;
				showToast(error, true);
				return;
			}
			showToast(json.data.message || cfg.i18n.saved, false);
			var status = document.getElementById('vg-status');
			var visibility = document.getElementById('vg-visibility');
			if (status && json.data.status) {
				status.value = json.data.status === 'draft' ? 'draft' : 'publish';
			}
			if (visibility && json.data.status === 'private') {
				visibility.value = 'private';
			} else if (visibility && json.data.status === 'publish') {
				visibility.value = 'public';
			}
			var date = document.getElementById('vg-date');
			if (date && json.data.date) {
				date.textContent = json.data.date;
			}
			if (json.data.slug) {
				updatePermalinkBox(json.data.slug, json.data.permalink || '');
			}
			if (json.data.status) {
				cfg.storedStatus = json.data.status;
			}
			if (typeof json.data.thumbnailId !== 'undefined' && thumbId) {
				thumbId.value = json.data.thumbnailId ? String(json.data.thumbnailId) : '';
			}
			if (thumbBefore) {
				thumbBefore.value = thumbId ? thumbId.value : '';
			}
			if (thumbImg) {
				if (json.data.thumbnailUrl) {
					thumbImg.src = json.data.thumbnailUrl;
				} else {
					thumbImg.removeAttribute('src');
				}
			}
			var hint = document.getElementById('vg-duration-hint');
			if (hint && typeof json.data.durationHint === 'string') {
				hint.textContent = json.data.durationHint;
				hint.hidden = json.data.durationHint === '';
			}
			syncSaveLabels();
			silenceEditorGuard();
			setPreview(json.data.preview || '');
			refreshThumb();
			remember();
			mark();
		}).catch(function () {
			showToast(cfg.i18n.couldNotSave, true);
		}).then(function () {
			saving = false;
			setBusy(false);
		});
	}

	function restore() {
		if (!memory) {
			return;
		}
		if (linksList) {
			linksList.innerHTML = memory.links;
		}
		if (thumbImg) {
			if (memory.thumb) {
				thumbImg.src = memory.thumb;
			} else {
				thumbImg.removeAttribute('src');
			}
		}
		apply(memory.fields);
		refreshThumb();
		syncTitle();
		syncSaveLabels();
		mark();
	}

	placePermalink();

	root.addEventListener('input', function () {
		syncTitle();
		mark();
	});
	root.addEventListener('change', function () {
		syncSaveLabels();
		mark();
	});

	if (linksList && typeof MutationObserver === 'function') {
		new MutationObserver(function () {
			mark();
		}).observe(linksList, { childList: true, subtree: true });
	}

	var saveButtons = root.querySelectorAll('[data-vg-save]');
	for (var s = 0; s < saveButtons.length; s++) {
		saveButtons[s].addEventListener('click', function (event) {
			event.preventDefault();
			save();
		});
	}

	var reset = root.querySelector('[data-vg-reset]');
	if (reset) {
		reset.addEventListener('click', function (event) {
			event.preventDefault();
			restore();
		});
	}

	var preview = document.getElementById('vg-preview');
	if (preview) {
		preview.addEventListener('click', function (event) {
			if (preview.getAttribute('aria-disabled') === 'true') {
				event.preventDefault();
			}
		});
	}

	var trash = root.querySelector('.vg-trash');
	if (trash) {
		trash.addEventListener('click', function (event) {
			if (!window.confirm(cfg.i18n.trashConfirm)) {
				event.preventDefault();
			}
		});
	}

	var pick = document.getElementById('vg-thumb-pick');
	if (pick && window.wp && window.wp.media) {
		pick.addEventListener('click', function () {
			if (!frame) {
				frame = window.wp.media({
					title: cfg.i18n.chooseImage,
					multiple: false,
					library: { type: 'image' }
				});
				frame.on('select', function () {
					var file = frame.state().get('selection').first().toJSON();
					if (thumbId) {
						thumbId.value = String(file.id);
					}
					if (thumbImg) {
						var sized = file.sizes && file.sizes.medium && file.sizes.medium.url;
						thumbImg.src = sized || file.url;
					}
					refreshThumb();
					mark();
				});
			}
			frame.open();
		});
	}
	if (clearThumb) {
		clearThumb.addEventListener('click', function () {
			if (thumbId) {
				thumbId.value = '0';
			}
			if (thumbImg) {
				thumbImg.removeAttribute('src');
			}
			refreshThumb();
			mark();
		});
	}

	var form = document.getElementById('post');
	if (form) {
		form.addEventListener('submit', function (event) {
			event.preventDefault();
			save();
		});
	}

	window.addEventListener('beforeunload', function (event) {
		if (!memory || serialize() === memory.serial) {
			return;
		}
		event.preventDefault();
		event.returnValue = '';
	});
	window.addEventListener('load', silenceEditorGuard);

	syncTitle();
	syncSaveLabels();
	refreshThumb();
	remember();
	mark();
})();
