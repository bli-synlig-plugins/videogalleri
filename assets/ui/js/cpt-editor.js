/* wpui cpt-editor@3.0.0 */
/* post.php takeover: WP's own leave warning and autosave off, form#post submits go to the save bar. */
(function () {
	'use strict';

	var Vgui = window.Vgui;
	if (!Vgui || !document.body || !document.body.classList.contains('vgui-screen-editor')) {
		return;
	}

	// The save bar has its own beforeunload guard; WP's would warn after every AJAX save.
	function silenceEditorGuard() {
		if (window.jQuery) {
			window.jQuery(window).off('beforeunload.edit-post');
		}
		var autosave = window.wp && window.wp.autosave;
		if (autosave && autosave.server && typeof autosave.server.suspend === 'function') {
			autosave.server.suspend();
		}
	}

	silenceEditorGuard();
	window.addEventListener('load', silenceEditorGuard);
	document.addEventListener('vgui:saved', silenceEditorGuard);

	var form = document.getElementById('post');
	if (form) {
		form.addEventListener('submit', function (event) {
			var editor = form.querySelector('.vgui-cpt');
			if (!editor) {
				return;
			}
			event.preventDefault();
			var controller = Vgui.save && Vgui.save.find ? Vgui.save.find(editor) : null;
			if (controller) {
				controller.save();
			}
		});
	}
}());
