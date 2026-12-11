<?php

if (!defined('ABSPATH')) exit;

class VG_Admin {

	const ORDER_ACTION = 'vg_save_order';
	const ORDER_SLUG   = 'vg-rekkefolge';

	public static function init() {
		add_action('save_post_' . VG_POST_TYPE, array(__CLASS__, 'save_video'), 10, 2);
		add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
		add_action('admin_menu', array(__CLASS__, 'register_order_page'));
		add_action('wp_ajax_vg_search_posts', array(__CLASS__, 'ajax_search_posts'));
		add_filter('manage_' . VG_POST_TYPE . '_posts_columns', array(__CLASS__, 'columns'));
		add_action('manage_' . VG_POST_TYPE . '_posts_custom_column', array(__CLASS__, 'column_content'), 10, 2);

		vgui_ajax_register(array(
			'action'     => self::ORDER_ACTION,
			'capability' => 'edit_posts',
			'sanitize'   => array(
				'order' => array(
					'type'   => 'list',
					'fields' => array('id' => 'int'),
				),
			),
			'callback'   => array(__CLASS__, 'save_order_from_ajax'),
			'messages'   => array(
				'forbidden' => 'Du har ikke tilgang til å endre rekkefølgen.',
				'failed'    => 'Kunne ikke lagre rekkefølgen. Prøv igjen.',
			),
		));
	}

	public static function is_order_screen($hook) {
		return $hook === VG_POST_TYPE . '_page_' . self::ORDER_SLUG;
	}

	/**
	 * kodekassa-ui (prefiks vgui) på pluginens tre skjermer: videoeditoren,
	 * Rekkefølge og Innstillinger. assets/admin.js og admin.css er det lille
	 * som er pluginens eget (søk etter koblinger og flytting i Rekkefølge).
	 */
	public static function enqueue_assets($hook) {
		$is_editor = VG_Editor::is_editor_screen();
		$is_order = self::is_order_screen($hook);
		$is_settings = VG_Settings::is_settings_screen($hook);

		vgui_enqueue_assets($is_editor || $is_order || $is_settings);

		if (!$is_editor && !$is_order) {
			return;
		}

		if ($is_editor) {
			wp_enqueue_media();
		}
		wp_enqueue_style('vg-admin', VG_PLUGIN_URL . 'assets/admin.css', array(), VG_VERSION . '.' . filemtime(VG_PLUGIN_DIR . 'assets/admin.css'));
		wp_enqueue_script('vg-admin', VG_PLUGIN_URL . 'assets/admin.js', array('vgui-core'), VG_VERSION . '.' . filemtime(VG_PLUGIN_DIR . 'assets/admin.js'), true);
	}

	/**
	 * Vanlig skjema-POST fra post.php (uten JS). Lagringslinjen bruker
	 * VG_Editor::save_from_ajax, og da mangler vg_video_nonce, så dette hoppes over.
	 */
	public static function save_video($post_id, $post) {
		if (!isset($_POST['vg_video_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vg_video_nonce'])), 'vg_save_video')) {
			return;
		}
		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}
		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		$url = isset($_POST['vg_video_url']) ? wp_unslash($_POST['vg_video_url']) : '';
		VG_Repository::set_video_url($post_id, $url);

		$info = isset($_POST['vg_info']) ? wp_unslash($_POST['vg_info']) : '';
		VG_Repository::set_info($post_id, $info);

		VG_Repository::set_in_gallery($post_id, !empty($_POST['vg_in_gallery']));

		$raw_links = isset($_POST['vg_links']) ? wp_unslash($_POST['vg_links']) : array();
		if (!is_array($raw_links)) {
			$raw_links = array();
		}
		VG_Repository::set_links($post_id, $raw_links);

		if (isset($_POST['vg_thumbnail'])) {
			$thumb = absint($_POST['vg_thumbnail']);
			if ($thumb > 0) {
				set_post_thumbnail($post_id, $thumb);
			} else {
				delete_post_thumbnail($post_id);
			}
		}
	}

	/**
	 * Søk etter innhold å koble til. Svarer med data og ferdig markup (vgui_item per treff).
	 */
	public static function ajax_search_posts() {
		check_ajax_referer('vg_admin', 'nonce');

		if (!current_user_can('edit_posts')) {
			wp_send_json_error(array('message' => 'Ingen tilgang'), 403);
		}

		$type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : '';
		if (!array_key_exists($type, VG_Repository::get_link_types())) {
			wp_send_json_error(array('message' => 'Ugyldig innholdstype'), 400);
		}

		$term = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
		$items = strlen($term) < 2
			? VG_Repository::get_recent_linkable_posts($type)
			: VG_Repository::search_linkable_posts($type, $term);

		$html = '';
		foreach ($items as $item) {
			$html .= VG_Editor::search_result($item);
		}
		if ($html !== '') {
			$html = vgui_item_group(array(), $html);
		} else {
			$html = vgui_empty(array(
				'icon'        => 'search',
				'title'       => strlen($term) < 2 ? 'Ingenting å vise' : 'Ingen treff',
				'description' => strlen($term) < 2 ? 'Det finnes ikke noe publisert innhold av denne typen ennå.' : 'Prøv et annet søkeord, eller bytt type over.',
			));
		}

		wp_send_json_success(array(
			'items'  => $items,
			'recent' => strlen($term) < 2,
			'html'   => wp_kses($html, vgui_allowed_html()),
		));
	}

	public static function register_order_page() {
		add_submenu_page(
			'edit.php?post_type=' . VG_POST_TYPE,
			'Rekkefølge',
			'Rekkefølge',
			'edit_posts',
			self::ORDER_SLUG,
			array(__CLASS__, 'render_order_page')
		);
	}

	/**
	 * @return array
	 */
	public static function save_order_from_ajax(array $data) {
		$order = array();
		foreach (isset($data['order']) ? $data['order'] : array() as $row) {
			$id = isset($row['id']) ? (int) $row['id'] : 0;
			if ($id > 0) {
				$order[] = $id;
			}
		}

		VG_Repository::save_order($order);

		return array('message' => 'Rekkefølgen er lagret');
	}

	public static function render_order_page() {
		if (!current_user_can('edit_posts')) {
			wp_die('Ingen tilgang');
		}

		$posts = VG_Repository::get_all_for_order();

		vgui_e(vgui_admin_start(array(
			'title'       => 'Rekkefølge',
			'description' => 'Bestem hvilken rekkefølge videoene vises i. Gjelder UX-elementet Videogalleri, [videogalleri] og «Se flere videoer».',
			'version'     => 'v' . VG_VERSION,
		)));

		if (empty($posts)) {
			$content = vgui_empty(
				array(
					'icon'        => 'info',
					'title'       => 'Ingen videoer ennå',
					'description' => 'Når du har lagt til videoer, kan du sortere dem her.',
				),
				vgui_button(array(
					'label' => 'Legg til ny video',
					'icon'  => 'plus',
					'href'  => admin_url('post-new.php?post_type=' . VG_POST_TYPE),
				))
			);
		} else {
			$rows = '';
			$count = count($posts);
			foreach ($posts as $index => $post) {
				$rows .= self::order_row($post, $index, $count);
			}
			$content  = '<ol class="vg-order" data-field-list="order" data-vg-order="" aria-label="Videoer i rekkefølge">' . $rows . '</ol>';
			$content .= '<p class="vgui-sr-only" aria-live="polite" data-vg-order-live=""></p>';
		}

		vgui_e(vgui_card(
			array(),
			vgui_card_header(array(
				'title'       => 'Videoer',
				'description' => 'Flytt med pilknappene, eller dra en rad. Trykk Lagre rekkefølge når du er ferdig.',
			)) . vgui_card_content(array(), $content)
		));

		vgui_e(vgui_admin_end(array(
			'action' => self::ORDER_ACTION,
			'labels' => array(
				'message' => 'Rekkefølgen er endret',
				'save'    => 'Lagre rekkefølge',
				'saved'   => 'Rekkefølgen er lagret',
			),
		)));
	}

	private static function order_row(WP_Post $post, $index, $count) {
		$item = VG_Repository::format_item($post);
		$title = $post->post_title !== '' ? $post->post_title : '(uten tittel)';

		$parts = array();
		foreach ($item['links'] as $link) {
			$parts[] = $link['type_label'] . ': ' . $link['title'];
		}
		$description = $parts ? implode(' · ', $parts) : 'Ingen koblinger';

		$actions = '';
		if ($post->post_status !== 'publish') {
			$status = get_post_status_object($post->post_status);
			$actions .= vgui_badge(array(
				'label'   => $status ? $status->label : $post->post_status,
				'variant' => 'secondary',
			));
		}
		if (!$item['video']) {
			$actions .= vgui_badge(array(
				'label'   => 'Mangler video',
				'variant' => 'destructive',
			));
		}
		if (!VG_Repository::is_in_gallery($post->ID)) {
			$actions .= vgui_badge(array(
				'label'   => 'Skjult i galleriet',
				'variant' => 'outline',
			));
		}
		$actions .= vgui_button(array(
			'icon'       => 'chevron-up',
			'variant'    => 'ghost',
			'size'       => 'icon',
			'aria_label' => 'Flytt «' . $title . '» opp',
			'disabled'   => $index === 0,
			'attrs'      => array('data-vg-move' => 'up'),
		));
		$actions .= vgui_button(array(
			'icon'       => 'chevron-down',
			'variant'    => 'ghost',
			'size'       => 'icon',
			'aria_label' => 'Flytt «' . $title . '» ned',
			'disabled'   => $index === $count - 1,
			'attrs'      => array('data-vg-move' => 'down'),
		));

		$thumb_id = (int) get_post_thumbnail_id($post);
		$thumb_url = $thumb_id ? (string) wp_get_attachment_image_url($thumb_id, 'thumbnail') : '';
		$row = vgui_item(
			array(
				'title'       => $title,
				'description' => $description,
				'image'       => $thumb_url,
				'icon'        => 'image',
			),
			$actions
		);

		return '<li class="vg-order__row" data-field-row="" data-title="' . esc_attr($title) . '">'
			. '<input type="hidden" data-field="id" value="' . esc_attr((string) $post->ID) . '" />'
			. '<span class="vg-order__num" aria-hidden="true">' . esc_html((string) ($index + 1)) . '</span>'
			. $row
			. '</li>';
	}

	public static function columns($columns) {
		$new = array();
		foreach ($columns as $key => $label) {
			$new[$key] = $label;
			if ($key === 'title') {
				$new['vg_video'] = 'Video';
				$new['vg_duration'] = 'Varighet';
				$new['vg_link']  = 'Koblet til';
			}
		}
		return $new;
	}

	public static function column_content($column, $post_id) {
		if ($column === 'vg_video') {
			$video = VG_Repository::parse_video_url(VG_Repository::get_video_url($post_id));
			if (!$video) {
				echo '<span style="color:#b32d2e;">—</span>';
				return;
			}
			echo esc_html(ucfirst($video['provider']));
			return;
		}

		if ($column === 'vg_duration') {
			$label = VG_Repository::format_duration(VG_Repository::get_duration($post_id));
			echo $label !== '' ? esc_html($label) : '<span aria-hidden="true">—</span>';
			return;
		}

		if ($column === 'vg_link') {
			$item = VG_Repository::format_item(get_post($post_id));
			$links = isset($item['links']) ? $item['links'] : array();

			if (!$links) {
				echo '<span style="color:#646970;">—</span>';
				return;
			}

			$parts = array();
			foreach ($links as $link) {
				$parts[] = sprintf(
					'%s: <a href="%s">%s</a>',
					esc_html($link['type_label']),
					esc_url(get_edit_post_link($link['id'])),
					esc_html($link['title'])
				);
			}
			echo implode('<br>', $parts); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}
