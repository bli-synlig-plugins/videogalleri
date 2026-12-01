<?php

if (!defined('ABSPATH')) exit;

class VG_Admin {

	public static function init() {
		add_action('add_meta_boxes', array(__CLASS__, 'register_meta_boxes'));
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

		$is_edit_screen = in_array($hook, array('post.php', 'post-new.php'), true) && $screen->post_type === VG_POST_TYPE;
		$is_order_page  = $hook === VG_POST_TYPE . '_page_vg-rekkefolge';

		if (!$is_edit_screen && !$is_order_page) {
			return;
		}

		wp_enqueue_style(
			'vg-admin',
			VG_PLUGIN_URL . 'assets/admin.css',
			array(),
			VG_VERSION
		);

		if ($is_edit_screen) {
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
		}

		if ($is_order_page) {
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
	}

	public static function register_meta_boxes() {
		add_meta_box(
			'vg_video_meta',
			'Video',
			array(__CLASS__, 'render_video_metabox'),
			VG_POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'vg_link_meta',
			'Knytt til prosjekt',
			array(__CLASS__, 'render_link_metabox'),
			VG_POST_TYPE,
			'normal',
			'default'
		);
	}

	public static function render_video_metabox($post) {
		wp_nonce_field('vg_save_video', 'vg_video_nonce');

		$info = VG_Repository::get_info($post->ID);
		$url = VG_Repository::get_video_url($post->ID);
		$video = VG_Repository::parse_video_url($url);
		$duration = VG_Repository::format_duration(VG_Repository::get_duration($post->ID));
		$in_gallery = VG_Repository::is_in_gallery($post->ID);
		?>
		<p class="description" style="margin-top:0;">
			Lim inn en YouTube-, Vimeo- eller Kontainer-lenke, Kontainer sin iframe- eller video-kode, eller en direkte lenke til en videofil (MP4, WebM, MOV).
			Varighet og thumbnail hentes automatisk for YouTube og Vimeo.
			For Kontainer og opplastede filer setter du utvalgt bilde selv. Varighet hentes fra mediebiblioteket når filen ligger der.
		</p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="vg_video_url">Videolenke</label></th>
				<td>
					<input
						type="text"
						name="vg_video_url"
						id="vg_video_url"
						class="large-text"
						value="<?php echo esc_attr($url); ?>"
						placeholder="https://www.youtube.com/watch?v=…"
					>
					<?php if ($duration !== '') : ?>
						<p class="description">Varighet: <?php echo esc_html($duration); ?></p>
					<?php elseif ($video && $video['provider'] === 'kontainer') : ?>
						<p class="description">Varighet hentes ikke fra Kontainer. Sett utvalgt bilde som thumbnail.</p>
					<?php elseif ($video && $video['provider'] === 'file') : ?>
						<p class="description">Varighet hentes fra mediebiblioteket når filen er lastet opp på nettstedet. Sett utvalgt bilde som thumbnail.</p>
					<?php elseif ($video) : ?>
						<p class="description">Varighet ble ikke hentet. Lagre på nytt, eller sjekk at Vimeo-lenken er offentlig/embargbar.</p>
					<?php endif; ?>
					<?php if ($post->post_status === 'publish') : ?>
						<p class="description">
							<a href="<?php echo esc_url(get_permalink($post)); ?>" target="_blank" rel="noopener noreferrer">
								Vis videounderside ↗
							</a>
						</p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="vg_info">Kort info</label></th>
				<td>
					<textarea
						name="vg_info"
						id="vg_info"
						class="large-text"
						rows="3"
						placeholder="Kort beskrivelse som vises under videoen…"
					><?php echo esc_textarea($info); ?></textarea>
				</td>
			</tr>
			<tr>
				<th scope="row">Galleri</th>
				<td>
					<label for="vg_in_gallery">
						<input
							type="checkbox"
							name="vg_in_gallery"
							id="vg_in_gallery"
							value="1"
							<?php checked($in_gallery); ?>
						>
						Vis i videogalleri
					</label>
					<p class="description">Vises i UX-elementet Videogalleri og i «Se flere videoer».</p>
				</td>
			</tr>
		</table>
		<?php
	}

	public static function render_link_metabox($post) {
		$links = VG_Repository::get_links($post->ID);
		$count = count($links);
		$types = VG_Repository::get_link_types();
		?>
		<div class="vg-links" data-vg-links>
			<p class="description" style="margin-top:0;">
				Koble videoen til ett eller flere prosjekter, sider eller blogginnlegg.
				Hver kobling kan ha egen knapp på videosiden.
				For å vise videoen i innholdet, bruk shortcoden
				<code>[videogalleri_video]</code>
				på siden eller i innlegget.
			</p>

			<div class="vg-links__head">
				<span class="vg-links__heading">Koblet innhold</span>
				<span class="vg-links__count" data-vg-links-count><?php echo esc_html(self::links_count_label($count)); ?></span>
			</div>

			<div class="vg-links__list" data-vg-links-list>
				<?php foreach ($links as $index => $link) : ?>
					<?php self::render_link_card($index, $link); ?>
				<?php endforeach; ?>
			</div>

			<div class="vg-links__add">
				<label class="vg-links__add-label" for="vg_links_type">Legg til innhold</label>
				<div class="vg-links__add-row">
					<select id="vg_links_type" class="vg-links__type" data-vg-links-type>
						<?php foreach ($types as $value => $label) : ?>
							<option value="<?php echo esc_attr($value); ?>"><?php echo esc_html($label); ?></option>
						<?php endforeach; ?>
					</select>
					<input
						type="search"
						id="vg_links_search"
						class="vg-links__search"
						placeholder="Søk etter tittel…"
						data-vg-links-search
						autocomplete="off"
					>
				</div>
				<p class="description" data-vg-links-hint>Skriv minst 2 tegn, eller velg fra listen.</p>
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
					<button type="button" class="button vg-link-card__remove" data-vg-link-remove>Fjern</button>
				</div>
			</div>
			<div class="vg-link-card__fields">
				<label class="vg-link-card__check">
					<input type="hidden" name="vg_links[<?php echo esc_attr((string) $index); ?>][show_button]" value="0">
					<input type="checkbox" name="vg_links[<?php echo esc_attr((string) $index); ?>][show_button]" value="1" <?php checked($show); ?>>
					Vis knapp
				</label>
				<label class="vg-link-card__label">
					<span>Knappetekst</span>
					<input
						type="text"
						name="vg_links[<?php echo esc_attr((string) $index); ?>][label]"
						value="<?php echo esc_attr($link['label']); ?>"
						placeholder="Les mer"
					>
				</label>
			</div>
			<p class="description vg-link-card__hint">Tom knappetekst bruker «Les mer». Skjult knapp beholder koblingen, men vises ikke.</p>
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
		<div class="wrap vg-order-wrap">
			<h1>Rekkefølge i videogalleri</h1>

			<?php if (empty($posts)) : ?>
				<p>Ingen videoer ennå.</p>
			<?php else : ?>
				<div class="vg-order-bar">
					<p class="vg-order-intro">
						Dra radene i den rekkefølgen du vil vise dem i galleriet.
					</p>
					<div class="vg-order-actions">
						<span id="vg-order-status" class="vg-order-status" aria-live="polite"></span>
						<button type="button" id="vg-order-save" class="button button-primary" disabled>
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
