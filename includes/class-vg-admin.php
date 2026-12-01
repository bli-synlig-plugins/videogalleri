<?php

if (!defined('ABSPATH')) exit;

class VG_Admin {

	public static function init() {
		add_action('save_post_' . VG_POST_TYPE, array(__CLASS__, 'save_video'), 10, 2);
		add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
		add_action('admin_menu', array(__CLASS__, 'register_order_page'));
		add_action('wp_ajax_vg_search_posts', array(__CLASS__, 'ajax_search_posts'));
		add_action('wp_ajax_vg_save_order', array(__CLASS__, 'ajax_save_order'));
		add_filter('manage_' . VG_POST_TYPE . '_posts_columns', array(__CLASS__, 'columns'));
		add_action('manage_' . VG_POST_TYPE . '_posts_custom_column', array(__CLASS__, 'column_content'), 10, 2);
	}

	public static function enqueue_assets($hook) {
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if (!$screen) {
			return;
		}

		$is_order_page = $hook === VG_POST_TYPE . '_page_vg-rekkefolge';
		if (!$is_order_page) {
			return;
		}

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
			'vg-admin-order',
			VG_PLUGIN_URL . 'assets/admin.js',
			array('jquery', 'jquery-ui-sortable'),
			VG_VERSION,
			true
		);
		wp_localize_script('vg-admin-order', 'vgOrder', array(
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce'   => wp_create_nonce('vg_save_order'),
			'i18n'    => array(
				'saving' => 'Lagrer…',
				'saved'  => 'Rekkefølge lagret.',
				'error'  => 'Kunne ikke lagre.',
			),
		));
	}

	public static function render_links_panel($post) {
		$links = VG_Repository::get_links($post->ID);
		$count = count($links);
		?>
		<div class="vg-links" data-vg-links>
			<div class="vg-links__head">
				<span class="vg-links__count" data-vg-links-count><?php echo esc_html(self::links_count_label($count)); ?></span>
			</div>

			<div class="vg-links__list" data-vg-links-list>
				<?php foreach ($links as $index => $link) : ?>
					<?php self::render_link_card($index, $link); ?>
				<?php endforeach; ?>
			</div>

			<div class="vg-links__add">
				<span class="vg-links__add-label">Legg til innhold</span>
				<input type="hidden" data-vg-links-type value="page">
				<div class="vg-seg" role="tablist" aria-label="Innholdstype">
					<?php
					$tabs = array(
						'page'          => 'Side',
						'post'          => 'Innlegg',
						'featured_item' => 'Prosjekt',
					);
					$first = true;
					foreach ($tabs as $value => $label) :
						?>
						<button
							type="button"
							role="tab"
							data-value="<?php echo esc_attr($value); ?>"
							aria-pressed="<?php echo $first ? 'true' : 'false'; ?>"
						><?php echo esc_html($label); ?></button>
						<?php
						$first = false;
					endforeach;
					?>
				</div>
				<input
					type="search"
					id="vg_links_search"
					class="vg-input vg-links__search"
					placeholder="Søk etter tittel…"
					data-vg-links-search
					autocomplete="off"
				>
				<p class="vg-h" data-vg-links-hint>Skriv minst 2 tegn, eller velg fra listen.</p>
				<div class="vg-links__results" data-vg-links-results hidden></div>
			</div>
		</div>
		<template id="vg-link-card-template">
			<?php self::render_link_card('__i__', array(
				'type'        => '',
				'id'          => 0,
				'show_button' => true,
				'label'       => '',
				'title'       => '',
				'subtitle'    => '',
				'type_label'  => '',
			)); ?>
		</template>
		<?php
	}

	private static function links_count_label($count) {
		$count = (int) $count;
		return $count === 1 ? '1 kobling' : $count . ' koblinger';
	}

	private static function render_link_card($index, array $link) {
		$show = !isset($link['show_button']) || $link['show_button'];
		?>
		<article class="vg-link-card" data-vg-link-card data-id="<?php echo esc_attr((string) $link['id']); ?>">
			<input type="hidden" name="vg_links[<?php echo esc_attr((string) $index); ?>][type]" value="<?php echo esc_attr($link['type']); ?>" data-vg-link-type>
			<input type="hidden" name="vg_links[<?php echo esc_attr((string) $index); ?>][id]" value="<?php echo esc_attr((string) $link['id']); ?>" data-vg-link-id>
			<div class="vg-link-card__top">
				<div class="vg-link-card__meta">
					<strong class="vg-link-card__title" data-vg-link-title><?php echo esc_html($link['title']); ?></strong>
					<?php if (!empty($link['subtitle'])) : ?>
						<span class="vg-link-card__sub" data-vg-link-sub><?php echo esc_html($link['subtitle']); ?></span>
					<?php else : ?>
						<span class="vg-link-card__sub" data-vg-link-sub hidden></span>
					<?php endif; ?>
				</div>
				<div class="vg-link-card__actions">
					<span class="vg-link-card__badge" data-vg-link-badge><?php echo esc_html($link['type_label']); ?></span>
					<button type="button" class="vg-btn vg-link-card__remove" data-vg-link-remove>Fjern</button>
				</div>
			</div>
			<div class="vg-link-card__fields">
				<div class="vg-row is-toggle">
					<span class="vg-t">Vis knapp</span>
					<input type="hidden" name="vg_links[<?php echo esc_attr((string) $index); ?>][show_button]" value="0">
					<label class="vg-switch">
						<input type="checkbox" name="vg_links[<?php echo esc_attr((string) $index); ?>][show_button]" value="1" <?php checked($show); ?>>
						<i></i>
					</label>
				</div>
				<label class="vg-link-card__label">
					<span>Knappetekst</span>
					<input
						type="text"
						class="vg-input"
						name="vg_links[<?php echo esc_attr((string) $index); ?>][label]"
						value="<?php echo esc_attr($link['label']); ?>"
						placeholder="Les mer"
					>
				</label>
			</div>
		</article>
		<?php
	}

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
	}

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
		if (strlen($term) < 2) {
			wp_send_json_success(array(
				'items' => VG_Repository::get_recent_linkable_posts($type),
			));
		}

		wp_send_json_success(array(
			'items' => VG_Repository::search_linkable_posts($type, $term),
		));
	}

	public static function render_nav($current = '') {
		$items = array(
			'new' => array(
				'label' => 'Legg til ny video',
				'url'   => admin_url('post-new.php?post_type=' . VG_POST_TYPE),
			),
		);
		if (current_user_can('manage_options')) {
			$items['settings'] = array(
				'label' => 'Innstillinger',
				'url'   => admin_url('edit.php?post_type=' . VG_POST_TYPE . '&page=vg-innstillinger'),
			);
		}

		echo '<nav class="vg-nav" aria-label="Videogalleri">';
		foreach ($items as $id => $item) {
			$current_attr = ($id === $current) ? ' aria-current="page"' : '';
			echo '<a href="' . esc_url($item['url']) . '"' . $current_attr . '>' . esc_html($item['label']) . '</a>';
		}
		echo '</nav>';
	}

	public static function register_order_page() {
		add_submenu_page(
			'edit.php?post_type=' . VG_POST_TYPE,
			'Rekkefølge',
			'Rekkefølge',
			'edit_posts',
			'vg-rekkefolge',
			array(__CLASS__, 'render_order_page')
		);
	}

	public static function ajax_save_order() {
		check_ajax_referer('vg_save_order', 'nonce');

		if (!current_user_can('edit_posts')) {
			wp_send_json_error(array('message' => 'Ingen tilgang'), 403);
		}

		$order = isset($_POST['order']) ? (array) wp_unslash($_POST['order']) : array();
		$order = array_values(array_filter(array_map('intval', $order)));

		VG_Repository::save_order($order);
		wp_send_json_success();
	}

	public static function render_order_page() {
		if (!current_user_can('edit_posts')) {
			wp_die('Ingen tilgang');
		}

		$posts = VG_Repository::get_all_for_order();
		?>
		<div class="wrap vg-admin vg-order-wrap">
			<div class="vg-app">
				<header class="vg-top">
					<div>
						<h1>Rekkefølge</h1>
						<p>Dra radene i den rekkefølgen du vil vise dem i galleriet.</p>
					</div>
					<span class="vg-pill">v<?php echo esc_html(VG_VERSION); ?></span>
				</header>
				<?php self::render_nav(); ?>
				<main class="vg-main">
					<section class="vg-card">
			<?php if (empty($posts)) : ?>
				<p class="vg-sub">Ingen videoer ennå.</p>
			<?php else : ?>
				<div class="vg-order-bar">
					<p class="vg-order-intro">Rekkefølgen gjelder UX-elementet Videogalleri og «Se flere videoer».</p>
					<div class="vg-order-actions">
						<span id="vg-order-status" class="vg-order-status" aria-live="polite"></span>
						<button type="button" id="vg-order-save" class="vg-btn is-primary" disabled>
							Lagre rekkefølge
						</button>
					</div>
				</div>

				<ul id="vg-order-list" class="vg-order-list">
					<?php foreach ($posts as $index => $post) :
						$item = VG_Repository::format_item($post);
						$links = isset($item['links']) ? $item['links'] : array();

						$status_label = '';
						if ($post->post_status !== 'publish') {
							$status_obj = get_post_status_object($post->post_status);
							$status_label = $status_obj ? $status_obj->label : $post->post_status;
						}

						$thumb = get_the_post_thumbnail($post->ID, array(40, 40), array(
							'class' => 'vg-order-thumb',
							'alt'   => '',
						));
						?>
						<li class="vg-order-item" data-id="<?php echo esc_attr($post->ID); ?>">
							<span class="vg-order-handle" title="Dra for å flytte" aria-label="Dra for å endre rekkefølge">
								<span class="dashicons dashicons-menu"></span>
							</span>
							<span class="vg-order-num"><?php echo esc_html($index + 1); ?></span>
							<?php if ($thumb) : ?>
								<?php echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php else : ?>
								<span class="vg-order-thumb vg-order-thumb--empty" aria-hidden="true">
									<span class="dashicons dashicons-video-alt3"></span>
								</span>
							<?php endif; ?>
							<span class="vg-order-meta">
								<span class="vg-order-name"><?php echo esc_html($post->post_title); ?></span>
								<?php if ($links) : ?>
									<span class="vg-order-sub">
										<?php
										$labels = array();
										foreach ($links as $link) {
											$labels[] = $link['type_label'] . ': ' . $link['title'];
										}
										echo esc_html(implode(' · ', $labels));
										?>
									</span>
								<?php elseif (!$item['video']) : ?>
									<span class="vg-order-sub" style="color:#b32d2e;">Mangler gyldig videolenke</span>
								<?php endif; ?>
							</span>
							<?php if ($status_label) : ?>
								<span class="vg-order-badge"><?php echo esc_html($status_label); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
					</section>
				</main>
			</div>
		</div>
		<?php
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
