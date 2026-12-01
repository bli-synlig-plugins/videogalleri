<?php

if (!defined('ABSPATH')) exit;

class VG_Editor {

	public static function init() {
		add_action('edit_form_after_title', array(__CLASS__, 'render'));
		add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
		add_action('wp_ajax_vg_save_editor', array(__CLASS__, 'ajax_save'));
		add_filter('admin_body_class', array(__CLASS__, 'body_class'));
		add_action('add_meta_boxes', array(__CLASS__, 'remove_boxes'), 99);
	}

	public static function body_class($classes) {
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if ($screen && $screen->base === 'post' && $screen->post_type === VG_POST_TYPE) {
			$classes .= ' vg-screen-editor';
		}

		return $classes;
	}

	public static function remove_boxes() {
		remove_meta_box('submitdiv', VG_POST_TYPE, 'side');
		remove_meta_box('slugdiv', VG_POST_TYPE, 'normal');
		remove_meta_box('postimagediv', VG_POST_TYPE, 'side');
		remove_meta_box('pageparentdiv', VG_POST_TYPE, 'side');
	}

	public static function enqueue_assets($hook) {
		if (!in_array($hook, array('post.php', 'post-new.php'), true)) {
			return;
		}

		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if (!$screen || $screen->post_type !== VG_POST_TYPE) {
			return;
		}

		global $post;
		if (!$post instanceof WP_Post) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style(
			'vg-admin-settings',
			VG_PLUGIN_URL . 'assets/admin-settings.css',
			array(),
			VG_VERSION
		);
		wp_enqueue_style(
			'vg-admin',
			VG_PLUGIN_URL . 'assets/admin.css',
			array('vg-admin-settings'),
			VG_VERSION
		);
		wp_enqueue_script(
			'vg-admin',
			VG_PLUGIN_URL . 'assets/admin.js',
			array('jquery'),
			VG_VERSION,
			true
		);
		wp_localize_script('vg-admin', 'vgAdmin', array(
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce'   => wp_create_nonce('vg_admin'),
			'i18n'    => array(
				'noResults' => 'Ingen treff. Prøv et annet søkeord.',
				'loadError' => 'Kunne ikke søke. Prøv igjen.',
				'add'       => 'Legg til',
				'oneLink'   => '1 kobling',
				'nLinks'    => '%d koblinger',
			),
		));
		wp_enqueue_script(
			'vg-editor',
			VG_PLUGIN_URL . 'assets/editor.js',
			array('jquery', 'vg-admin'),
			VG_VERSION,
			true
		);
		wp_localize_script('vg-editor', 'vgEditor', self::config($post));
	}

	public static function render($post) {
		if (!$post instanceof WP_Post || $post->post_type !== VG_POST_TYPE) {
			return;
		}

		$title = $post->post_status === 'auto-draft' ? '' : $post->post_title;
		$heading = $post->post_status === 'auto-draft' ? 'Ny video' : 'Rediger video';
		$info = VG_Repository::get_info($post->ID);
		$url = VG_Repository::get_video_url($post->ID);
		$duration = VG_Repository::format_duration(VG_Repository::get_duration($post->ID));
		$in_gallery = VG_Repository::is_in_gallery($post->ID);
		$thumb_id = (int) get_post_thumbnail_id($post);
		$thumb_url = $thumb_id ? (string) wp_get_attachment_image_url($thumb_id, 'medium') : '';

		echo '<div id="vg-editor" class="vg-admin vg-editor">';
		wp_nonce_field('vg_save_editor', 'vg_editor_nonce');
		wp_nonce_field('vg_save_video', 'vg_video_nonce');

		echo '<div class="vg-app">';
		echo '<header class="vg-top"><div>';
		echo '<h1>' . esc_html($heading) . '</h1>';
		echo '<p>Lenke, beskrivelse og koblinger til sider og prosjekter.</p>';
		echo '</div><span class="vg-pill">v' . esc_html(VG_VERSION) . '</span></header>';

		VG_Admin::render_nav($post->post_status === 'auto-draft' ? 'new' : '');

		echo '<div class="vg-main">';
		echo '<input type="text" class="vg-title-input" id="vg-title" name="vg_title" value="' . esc_attr($title) . '" placeholder="Tittel" autocomplete="off">';
		echo '<input type="hidden" id="post_name" name="post_name" value="' . esc_attr($post->post_name) . '">';

		echo '<div class="vg-editor-grid">';
		echo '<div class="vg-editor-main">';

		echo '<section class="vg-card">';
		echo '<h2>Video</h2>';
		echo '<p class="vg-sub">Lim inn en YouTube-, Vimeo- eller Kontainer-lenke, Kontainer sin iframe- eller video-kode, eller en direkte lenke til en videofil (MP4, WebM, MOV). Varighet og thumbnail hentes automatisk for YouTube og Vimeo.</p>';

		echo '<div class="vg-row">';
		echo '<div><label class="vg-t" for="vg_video_url">Videolenke</label>';
		echo '<span class="vg-h">For Kontainer og opplastede filer setter du utvalgt bilde selv. Varighet hentes fra mediebiblioteket når filen ligger der.</span></div>';
		echo '<input type="text" name="vg_video_url" id="vg_video_url" class="vg-input" value="' . esc_attr($url) . '" placeholder="https://www.youtube.com/watch?v=…" autocomplete="off">';
		$duration_hint = self::duration_hint($url, $duration);
		echo '<p class="vg-h" id="vg-duration-hint"' . ($duration_hint === '' ? ' hidden' : '') . '>' . esc_html($duration_hint) . '</p>';
		echo '</div>';

		echo '<div class="vg-row">';
		echo '<div><label class="vg-t" for="vg_info">Kort info</label>';
		echo '<span class="vg-h">Vises under videoen på videosiden.</span></div>';
		echo '<textarea name="vg_info" id="vg_info" class="vg-input" rows="3" placeholder="Kort beskrivelse som vises under videoen…">' . esc_textarea($info) . '</textarea>';
		echo '</div>';

		echo '<div class="vg-row is-toggle">';
		echo '<div><label class="vg-t" for="vg_in_gallery">Vis i videogalleri</label>';
		echo '<span class="vg-h">Vises i UX-elementet Videogalleri og i «Se flere videoer».</span></div>';
		echo '<label class="vg-switch"><input type="checkbox" name="vg_in_gallery" id="vg_in_gallery" value="1"' . checked($in_gallery, true, false) . '><i></i></label>';
		echo '</div>';

		echo '</section>';

		echo '<section class="vg-card">';
		echo '<h2>Koblet innhold</h2>';
		echo '<p class="vg-sub">Koble videoen til ett eller flere prosjekter, sider eller blogginnlegg. Hver kobling kan ha egen knapp på videosiden. Shortcode: <code>[videogalleri_video]</code>.</p>';
		VG_Admin::render_links_panel($post);
		echo '</section>';

		echo '</div>';
		self::aside($post, $thumb_id, $thumb_url);
		echo '</div>';
		echo '</div>';
		echo '</div>';

		echo '<div class="vg-save" id="vg-editor-save" role="region" aria-label="Ulagrede endringer">';
		echo '<span>Du har ulagrede endringer</span>';
		echo '<button type="button" class="vg-btn" data-vg-reset>Tilbakestill</button>';
		echo '<button type="button" class="vg-btn is-primary" data-vg-save>' . esc_html(self::save_label($post, false)) . '</button>';
		echo '</div>';
		echo '<div class="vg-toast" id="vg-editor-toast" role="status"></div>';
		echo '</div>';
	}

	public static function ajax_save() {
		$post_id = isset($_POST['post_ID']) ? absint($_POST['post_ID']) : 0;
		check_ajax_referer('vg_save_editor', 'vg_editor_nonce');

		$post = get_post($post_id);
		if (!$post instanceof WP_Post || $post->post_type !== VG_POST_TYPE) {
			wp_send_json_error(array('message' => 'Ugyldig video.'), 400);
		}
		if (!current_user_can('edit_post', $post_id)) {
			wp_send_json_error(array('message' => 'Du har ikke tilgang til å lagre.'), 403);
		}

		$title = isset($_POST['vg_title']) ? sanitize_text_field(wp_unslash($_POST['vg_title'])) : '';
		$status = self::status_from_post();
		$update = array(
			'ID'          => $post_id,
			'post_title'  => $title,
			'post_status' => $status,
		);

		$slug = isset($_POST['post_name']) ? sanitize_title(wp_unslash((string) $_POST['post_name'])) : '';
		if ($slug === '') {
			$slug = $post->post_name !== '' ? $post->post_name : sanitize_title($title);
		}
		if ($slug !== '') {
			$update['post_name'] = wp_unique_post_slug($slug, $post_id, $status, VG_POST_TYPE, 0);
		}

		$result = wp_update_post(wp_slash($update), true);
		if (is_wp_error($result)) {
			wp_send_json_error(array('message' => $result->get_error_message()), 400);
		}

		$posted_thumb = isset($_POST['vg_thumbnail']) ? absint($_POST['vg_thumbnail']) : 0;
		$before_thumb = isset($_POST['vg_thumbnail_before']) ? absint($_POST['vg_thumbnail_before']) : 0;
		if ($posted_thumb > 0) {
			set_post_thumbnail($post_id, $posted_thumb);
		} elseif ($before_thumb > 0) {
			delete_post_thumbnail($post_id);
		}

		$fresh = get_post($post_id);
		if (!$fresh instanceof WP_Post) {
			wp_send_json_error(array('message' => 'Kunne ikke lese videoen etter lagring.'), 500);
		}

		$thumb_id = (int) get_post_thumbnail_id($fresh);
		$duration = VG_Repository::format_duration(VG_Repository::get_duration($fresh->ID));
		$url = VG_Repository::get_video_url($fresh->ID);

		wp_send_json_success(array(
			'message'         => 'Endringene er lagret',
			'status'          => $fresh->post_status,
			'date'            => self::date_label($fresh),
			'preview'         => self::preview_url($fresh),
			'slug'            => $fresh->post_name,
			'permalink'       => (string) get_permalink($fresh),
			'thumbnailId'     => $thumb_id,
			'thumbnailUrl'    => $thumb_id ? (string) wp_get_attachment_image_url($thumb_id, 'medium') : '',
			'durationHint'    => self::duration_hint($url, $duration),
			'saveLabel'       => self::save_label($fresh, false),
			'saveLabelSide'   => self::save_label($fresh, true),
		));
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function config(WP_Post $post) {
		return array(
			'storedStatus' => $post->post_status,
			'i18n'         => array(
				'save'         => 'Lagre endringer',
				'update'       => 'Oppdater',
				'publish'      => 'Publiser',
				'saved'        => 'Endringene er lagret',
				'couldNotSave' => 'Kunne ikke lagre. Prøv igjen.',
				'trashConfirm' => 'Flytte videoen til papirkurven?',
				'chooseImage'  => 'Velg bilde',
			),
		);
	}

	private static function aside(WP_Post $post, $thumb_id, $thumb_url) {
		$status = $post->post_status;
		$select_publish = in_array($status, array('publish', 'private', 'auto-draft'), true);
		$preview = self::preview_url($post);
		$trash = get_delete_post_link($post->ID);

		echo '<aside class="vg-editor-side">';
		echo '<section class="vg-card">';
		echo '<h2>Publiser</h2>';
		echo '<label class="vg-field"><span>Status</span>';
		echo '<select name="vg_status" id="vg-status" class="vg-input">';
		echo '<option value="publish"' . selected($select_publish, true, false) . '>Publisert</option>';
		echo '<option value="draft"' . selected($select_publish, false, false) . '>Kladd</option>';
		echo '</select></label>';
		echo '<label class="vg-field"><span>Synlighet</span>';
		echo '<select name="vg_visibility" id="vg-visibility" class="vg-input">';
		echo '<option value="public"' . selected($status === 'private', false, false) . '>Offentlig</option>';
		echo '<option value="private"' . selected($status === 'private', true, false) . '>Privat</option>';
		echo '</select></label>';
		echo '<p class="vg-date"><span>Dato</span> <strong id="vg-date">' . esc_html(self::date_label($post)) . '</strong></p>';
		echo '<div class="vg-side-actions">';
		echo '<a class="vg-btn" id="vg-preview" target="_blank" rel="noopener noreferrer" href="' . esc_url($preview) . '"' . ($preview === '' ? ' aria-disabled="true" tabindex="-1"' : '') . '>Forhåndsvis</a>';
		echo '<button type="button" class="vg-btn is-primary" data-vg-save>' . esc_html(self::save_label($post, true)) . '</button>';
		echo '</div>';
		if (is_string($trash) && $trash !== '') {
			echo '<a class="vg-trash" href="' . esc_url($trash) . '">Flytt til papirkurven</a>';
		}
		echo '</section>';

		echo '<section class="vg-card">';
		echo '<h2>Utvalgt bilde</h2>';
		echo '<p class="vg-sub">Brukes som thumbnail. YouTube og Vimeo fyller inn automatisk ved lagring.</p>';
		echo '<input type="hidden" name="vg_thumbnail" id="vg-thumbnail" value="' . esc_attr((string) $thumb_id) . '">';
		echo '<input type="hidden" name="vg_thumbnail_before" id="vg-thumbnail-before" value="' . esc_attr((string) $thumb_id) . '">';
		echo '<div class="vg-thumb" id="vg-thumb"' . ($thumb_url === '' ? ' hidden' : '') . '>';
		echo '<img alt="" id="vg-thumb-img" src="' . esc_url($thumb_url) . '">';
		echo '</div>';
		echo '<div class="vg-thumb-actions">';
		echo '<button type="button" class="vg-btn" id="vg-thumb-pick">Velg bilde</button>';
		echo '<button type="button" class="vg-btn" id="vg-thumb-clear"' . ($thumb_id > 0 ? '' : ' hidden') . '>Fjern bilde</button>';
		echo '</div>';
		echo '</section>';
		echo '</aside>';
	}

	private static function duration_hint($url, $duration) {
		if ($duration !== '') {
			return 'Varighet: ' . $duration;
		}

		$video = VG_Repository::parse_video_url($url);
		if (!$video) {
			return '';
		}
		if ($video['provider'] === 'kontainer') {
			return 'Varighet hentes ikke fra Kontainer. Sett utvalgt bilde som thumbnail.';
		}
		if ($video['provider'] === 'file') {
			return 'Varighet hentes fra mediebiblioteket når filen er lastet opp på nettstedet. Sett utvalgt bilde som thumbnail.';
		}

		return 'Varighet ble ikke hentet. Lagre på nytt, eller sjekk at Vimeo-lenken er offentlig.';
	}

	private static function status_from_post() {
		$visibility = isset($_POST['vg_visibility']) ? sanitize_key((string) wp_unslash($_POST['vg_visibility'])) : 'public';
		$state = isset($_POST['vg_status']) ? sanitize_key((string) wp_unslash($_POST['vg_status'])) : 'draft';
		if ($state !== 'publish') {
			return 'draft';
		}

		return $visibility === 'private' ? 'private' : 'publish';
	}

	private static function save_label(WP_Post $post, $side) {
		if ($post->post_status === 'auto-draft') {
			return 'Publiser';
		}

		return $side ? 'Oppdater' : 'Lagre endringer';
	}

	private static function date_label(WP_Post $post) {
		if ($post->post_status === 'auto-draft' || $post->post_date_gmt === '0000-00-00 00:00:00') {
			return 'Ikke publisert';
		}

		$stamp = strtotime($post->post_date);
		if ($stamp === false) {
			return 'Ikke publisert';
		}

		return date_i18n('j. M Y, \k\l. H:i', $stamp);
	}

	private static function preview_url(WP_Post $post) {
		$url = get_preview_post_link($post);

		return is_string($url) ? $url : '';
	}
}
