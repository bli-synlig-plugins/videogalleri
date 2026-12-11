<?php

if (!defined('ABSPATH')) exit;

/**
 * Videoeditoren (post.php / post-new.php for videogalleri).
 *
 * Bygd med kodekassa-ui: vgui_cpt_editor_screen() tar over skjermen,
 * vgui_cpt_editor() gir tittelkort, hovedkolonne og sidestolpe, og
 * lagringslinjen lagrer via vgui_ajax_register('vg_save_editor').
 */
class VG_Editor {

	const AJAX_ACTION = 'vg_save_editor';

	public static function init() {
		vgui_cpt_editor_screen(array(
			'post_types'        => array(VG_POST_TYPE),
			'render'            => array(__CLASS__, 'render'),
			'remove_meta_boxes' => array('submitdiv', 'slugdiv', 'postimagediv', 'pageparentdiv'),
		));

		vgui_ajax_register(array(
			'action'     => self::AJAX_ACTION,
			'capability' => 'edit_post',
			'sanitize'   => array(
				'post_title'    => 'text',
				'post_name'     => 'text',
				'post_status'   => 'text',
				'vg_info'       => 'textarea',
				'vg_in_gallery' => 'bool',
				'vg_thumbnail'  => 'int',
				'vg_links'      => array(
					'type'   => 'list',
					'fields' => array(
						'type'        => 'text',
						'id'          => 'int',
						'show_button' => 'bool',
						'label'       => 'text',
					),
				),
			),
			'callback'   => array(__CLASS__, 'save_from_ajax'),
			'messages'   => array(
				'forbidden' => 'Du har ikke tilgang til å lagre denne videoen.',
				'failed'    => 'Kunne ikke lagre videoen. Prøv igjen.',
			),
		));
	}

	public static function is_editor_screen() {
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		return $screen && $screen->base === 'post' && $screen->post_type === VG_POST_TYPE;
	}

	/**
	 * @return string
	 */
	public static function render(WP_Post $post) {
		$is_new = $post->post_status === 'auto-draft';
		$url = VG_Repository::get_video_url($post->ID);
		$duration = VG_Repository::format_duration(VG_Repository::get_duration($post->ID));
		$thumb_id = (int) get_post_thumbnail_id($post);

		$main  = self::video_card($post, $url, $duration);
		$main .= self::links_card($post);
		$main .= wp_nonce_field('vg_save_video', 'vg_video_nonce', true, false);

		return vgui_cpt_editor(
			array(
				'title'             => $is_new ? '' : $post->post_title,
				'title_placeholder' => 'Tittel på videoen',
				'permalink'         => self::permalink($post),
				'sidebar'           => self::publish_box($post) . self::thumbnail_card($thumb_id),
				'save_bar'          => array(
					'action'  => self::AJAX_ACTION,
					'post_id' => $post->ID,
					'labels'  => array(
						'save' => $is_new ? 'Publiser' : 'Lagre endringer',
					),
				),
				'class'             => 'vg-editor',
			),
			$main
		);
	}

	private static function card($title, $description, $content) {
		return vgui_card(
			array(),
			vgui_card_header(array(
				'title'       => $title,
				'description' => $description,
			)) . vgui_card_content(array(), $content)
		);
	}

	private static function video_card(WP_Post $post, $url, $duration) {
		$hint = self::duration_hint($url, $duration);

		$fields  = vgui_field(
			array(
				'label'       => 'Videolenke',
				'description' => '<span>Lim inn en lenke fra YouTube, Vimeo eller Kontainer, Kontainer sin iframe- eller video-kode, eller en lenke til en videofil (MP4, WebM, MOV). For YouTube og Vimeo henter vi varighet og miniatyrbilde når du lagrer.</span> '
					. '<strong data-vg-duration-hint=""' . ($hint === '' ? ' hidden' : '') . '>' . esc_html($hint) . '</strong>',
			),
			vgui_input(array(
				'name'        => 'vg_video_url',
				'value'       => $url,
				'data_field'  => 'vg_video_url',
				'placeholder' => 'https://www.youtube.com/watch?v=…',
				'attrs'       => array('autocomplete' => 'off'),
			))
		);
		$fields .= vgui_field(
			array(
				'label'       => 'Kort info',
				'description' => 'Vises under videoen på videosiden.',
			),
			vgui_textarea(array(
				'name'        => 'vg_info',
				'value'       => VG_Repository::get_info($post->ID),
				'data_field'  => 'vg_info',
				'rows'        => 3,
				'placeholder' => 'Hva handler videoen om?',
			))
		);
		$fields .= vgui_field(
			array(
				'label'       => 'Vis i videogalleri',
				'description' => 'Videoen vises i UX-elementet Videogalleri og i «Se flere videoer». Slå av for å bare bruke den på egen side eller i en spiller.',
				'orientation' => 'horizontal',
			),
			vgui_switch(array(
				'name'       => 'vg_in_gallery',
				'checked'    => VG_Repository::is_in_gallery($post->ID),
				'data_field' => 'vg_in_gallery',
			))
		);

		return self::card('Video', 'Kilden til videoen og teksten som vises sammen med den.', $fields);
	}

	private static function links_card(WP_Post $post) {
		$rows = '';
		foreach (VG_Repository::get_links($post->ID) as $index => $link) {
			$rows .= self::link_row($link, false, $index);
		}

		$repeater = vgui_repeater(
			array(
				'label'     => 'Koblinger',
				'name'      => 'vg_links',
				'field'     => 'vg_links',
				'template'  => self::link_row(array(), true),
				'add_label' => 'Legg til kobling',
				'empty'     => 'Ingen koblinger ennå. Finn en side, et innlegg eller et prosjekt under.',
				'class'     => 'vg-links',
				'labels'    => array(
					'confirm_title'       => 'Fjerne koblingen?',
					'confirm_description' => 'Koblingen fjernes fra listen nå. Selve siden eller prosjektet påvirkes ikke. Endringen lagres når du trykker Lagre.',
					'confirm_label'       => 'Fjern',
					'added'               => 'Kobling lagt til.',
					'removed'             => 'Kobling fjernet.',
					'moved'               => 'Kobling flyttet til posisjon %1$s av %2$s.',
				),
			),
			$rows
		);

		return self::card(
			'Koblet innhold',
			'Koble videoen til prosjekter, sider eller innlegg. Hver kobling kan få en egen knapp på videosiden. Rekkefølgen her er rekkefølgen på knappene. Vis videoen på en koblet side med [videogalleri_video].',
			$repeater . self::link_search()
		);
	}

	/**
	 * Én rad i Koblinger. Raden for malen ($template) får __INDEX__ i navnene.
	 */
	private static function link_row(array $link, $template, $index = 0) {
		$link = wp_parse_args($link, array(
			'type'        => '',
			'id'          => 0,
			'show_button' => true,
			'label'       => '',
			'title'       => '',
			'subtitle'    => '',
			'type_label'  => '',
		));
		$index = $template ? '__INDEX__' : (string) (int) $index;
		$name = 'vg_links[' . $index . ']';

		$description = $link['type_label'];
		if ($link['subtitle'] !== '') {
			$description .= ' · ' . $link['subtitle'];
		}

		$fields  = '<input type="hidden" name="' . esc_attr($name . '[type]') . '" value="' . esc_attr($link['type']) . '" data-field="type" />';
		$fields .= '<input type="hidden" name="' . esc_attr($name . '[id]') . '" value="' . esc_attr((string) $link['id']) . '" data-field="id" />';
		$fields .= vgui_field(
			array(
				'label'       => 'Vis knapp',
				'description' => 'Knappen lenker til det koblede innholdet fra videosiden.',
				'orientation' => 'horizontal',
			),
			vgui_switch(array(
				'name'       => $name . '[show_button]',
				'checked'    => (bool) $link['show_button'],
				'data_field' => 'show_button',
			))
		);
		$fields .= vgui_field(
			array(
				'label'       => 'Knappetekst',
				'description' => 'Tom tekst gir «Les mer».',
			),
			vgui_input(array(
				'name'        => $name . '[label]',
				'value'       => $link['label'],
				'data_field'  => 'label',
				'placeholder' => 'Les mer',
			))
		);

		return vgui_repeater_row(
			array(
				'title'       => $link['title'],
				// Malen trenger beskrivelsen for at JS skal ha et sted å skrive typen.
				'description' => $template ? '–' : $description,
				'template'    => $template,
				'labels'      => array(
					'untitled' => 'Uten tittel',
					'remove'   => 'Fjern kobling',
				),
			),
			$fields
		);
	}

	private static function link_search() {
		$options = array();
		foreach (array('page' => 'Side', 'post' => 'Innlegg', 'featured_item' => 'Prosjekt') as $value => $label) {
			if (post_type_exists($value)) {
				$options[] = array('value' => $value, 'label' => $label);
			}
		}

		$html  = '<div class="vg-link-search" data-vg-link-search="" data-ajax-url="' . esc_url(admin_url('admin-ajax.php')) . '" data-nonce="' . esc_attr(wp_create_nonce('vg_admin')) . '">';
		$html .= vgui_heading(array('level' => 3, 'text' => 'Legg til kobling'));
		$html .= vgui_toggle_group(array(
			'legend'  => 'Innholdstype',
			'name'    => 'vg_link_search_type',
			'value'   => 'page',
			'options' => $options,
			'attrs'   => array('data-vg-link-type' => ''),
		));
		$html .= vgui_field(
			array(
				'label'       => 'Søk etter tittel',
				'description' => 'Skriv minst to tegn. Uten søk ser du det nyeste innholdet.',
			),
			vgui_input_group(
				array('icon' => 'search'),
				vgui_input(array(
					'type'  => 'search',
					'attrs' => array(
						'autocomplete'      => 'off',
						'data-vg-link-query' => '',
					),
				))
			)
		);
		$html .= '<p class="vgui-sr-only" aria-live="polite" data-vg-link-status=""></p>';
		$html .= '<div class="vg-link-results" data-vg-link-results=""></div>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Ett søketreff. Knappen bærer verdiene som skal inn i en ny rad.
	 *
	 * @param array{id:int, title:string, subtitle:string, type:string, type_label:string} $item
	 */
	public static function search_result(array $item) {
		$description = $item['type_label'];
		if ($item['subtitle'] !== '') {
			$description .= ' · ' . $item['subtitle'];
		}
		$title = $item['title'] !== '' ? $item['title'] : '(uten tittel)';

		return vgui_item(
			array(
				'title'       => $title,
				'description' => $description,
				'attrs'       => array('data-vg-result' => ''),
			),
			vgui_button(array(
				'label'      => 'Legg til',
				'variant'    => 'secondary',
				'size'       => 'sm',
				'icon'       => 'plus',
				'aria_label' => 'Legg til ' . $title,
				'attrs'      => array(
					'data-vg-add'         => '',
					'data-type'           => $item['type'],
					'data-id'             => (string) $item['id'],
					'data-title'          => $title,
					'data-description'    => $description,
					'data-added-label'    => 'Lagt til',
				),
			))
		);
	}

	private static function publish_box(WP_Post $post) {
		$is_new = $post->post_status === 'auto-draft';
		$status = $post->post_status;
		if ($is_new) {
			$status = 'publish';
		} elseif (!in_array($status, array('publish', 'draft', 'private'), true)) {
			$status = 'draft';
		}

		$trash = $is_new ? '' : get_delete_post_link($post->ID);

		return vgui_publish_box(array(
			'title'       => 'Publisering',
			'status'      => $status,
			'statuses'    => array(
				'publish' => 'Publisert',
				'draft'   => 'Kladd',
				'private' => 'Privat',
			),
			'slug'        => $post->post_name,
			'date'        => self::date_label($post),
			'date_label'  => 'Dato',
			'preview_url' => $is_new ? '' : self::preview_url($post),
			'trash_url'   => is_string($trash) ? $trash : '',
			'labels'      => array(
				'slug'   => 'Kortnavn i lenken',
				'submit' => $is_new ? 'Publiser' : 'Oppdater',
			),
		));
	}

	private static function thumbnail_card($thumb_id) {
		return self::card(
			'Utvalgt bilde',
			'Brukes som miniatyr i galleriet og som cover på videofiler og Kontainer. YouTube og Vimeo fyller inn bildet selv ved lagring hvis feltet er tomt.',
			self::media_field($thumb_id)
		);
	}

	private static function media_field($thumb_id) {
		return vgui_media_field(array(
			'value'      => $thumb_id > 0 ? (string) $thumb_id : '',
			'name'       => 'vg_thumbnail',
			'data_field' => 'vg_thumbnail',
			'variant'    => 'featured',
			'labels'     => array(
				'select'       => 'Velg bilde',
				'hint'         => 'Fra mediebiblioteket',
				'replace'      => 'Bytt bilde',
				'remove'       => 'Fjern bilde',
				'frame_title'  => 'Velg utvalgt bilde',
				'frame_button' => 'Bruk som utvalgt bilde',
			),
		));
	}

	/**
	 * Lagring fra lagringslinjen. vgui_ajax_register har sjekket nonce og edit_post.
	 *
	 * @return array|WP_Error
	 */
	public static function save_from_ajax(array $data, $post_id) {
		$post = get_post($post_id);
		if (!$post instanceof WP_Post || $post->post_type !== VG_POST_TYPE) {
			return new WP_Error('vg_invalid', 'Fant ikke videoen.');
		}
		$was_new = $post->post_status === 'auto-draft';
		$thumb_before = (int) get_post_thumbnail_id($post);

		$title = isset($data['post_title']) ? $data['post_title'] : $post->post_title;
		$status = self::sanitize_status(isset($data['post_status']) ? $data['post_status'] : 'draft');
		$update = array(
			'ID'          => $post_id,
			'post_title'  => $title,
			'post_status' => $status,
		);

		$slug = isset($data['post_name']) ? sanitize_title($data['post_name']) : '';
		if ($slug === '') {
			$slug = $post->post_name !== '' ? $post->post_name : sanitize_title($title);
		}
		if ($slug !== '') {
			$update['post_name'] = wp_unique_post_slug($slug, $post_id, $status, VG_POST_TYPE, 0);
		}

		$result = wp_update_post(wp_slash($update), true);
		if (is_wp_error($result)) {
			return $result;
		}

		// Videolenken kan være Kontainer sin iframe-kode. vgui_ajax_sanitize kjenner bare
		// typer som fjerner HTML, så den hentes rå her og vaskes av set_video_url().
		VG_Repository::set_video_url($post_id, self::raw_payload_value('vg_video_url'));
		VG_Repository::set_info($post_id, isset($data['vg_info']) ? $data['vg_info'] : '');
		VG_Repository::set_in_gallery($post_id, !empty($data['vg_in_gallery']));
		VG_Repository::set_links($post_id, isset($data['vg_links']) && is_array($data['vg_links']) ? $data['vg_links'] : array());

		$thumb_posted = isset($data['vg_thumbnail']) ? max(0, (int) $data['vg_thumbnail']) : $thumb_before;
		if ($thumb_posted > 0 && $thumb_posted !== $thumb_before) {
			set_post_thumbnail($post_id, $thumb_posted);
		} elseif ($thumb_posted === 0 && $thumb_before > 0) {
			delete_post_thumbnail($post_id);
		}

		$fresh = get_post($post_id);
		if (!$fresh instanceof WP_Post) {
			return new WP_Error('vg_missing', 'Kunne ikke lese videoen etter lagring.');
		}

		$thumb_id = (int) get_post_thumbnail_id($fresh);
		$url = VG_Repository::get_video_url($fresh->ID);
		$response = array(
			'message'      => $was_new ? 'Videoen er lagret' : 'Endringene er lagret',
			'status'       => $fresh->post_status === 'private' || $fresh->post_status === 'publish' ? $fresh->post_status : 'draft',
			'slug'         => $fresh->post_name,
			'permalink'    => self::permalink($fresh),
			'date'         => self::date_label($fresh),
			'preview'      => self::preview_url($fresh),
			'durationHint' => self::duration_hint($url, VG_Repository::format_duration(VG_Repository::get_duration($fresh->ID))),
			'thumbnailId'  => $thumb_id,
		);
		if ($thumb_id !== $thumb_posted) {
			// YouTube/Vimeo fylte inn bildet. Feltet tegnes på nytt med samme komponent.
			$response['thumbnailHtml'] = wp_kses(self::media_field($thumb_id), vgui_allowed_html());
		}
		if ($was_new) {
			$response['redirect'] = add_query_arg('vg-saved', '1', get_edit_post_link($fresh->ID, 'raw'));
		}

		return $response;
	}

	/**
	 * Ett felt fra lagringslinjens JSON, uten vgui-sanering. Nonce og rettighet er sjekket.
	 */
	private static function raw_payload_value($key) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$json = isset($_POST['data']) ? wp_unslash($_POST['data']) : '';
		$raw = json_decode(is_string($json) ? $json : '', true);
		if (!is_array($raw) || !isset($raw[$key]) || !is_scalar($raw[$key])) {
			return '';
		}

		return (string) $raw[$key];
	}

	private static function sanitize_status($status) {
		$status = sanitize_key((string) $status);
		if (!in_array($status, array('publish', 'draft', 'private'), true)) {
			return 'draft';
		}
		$type = get_post_type_object(VG_POST_TYPE);
		if ($status !== 'draft' && $type && !current_user_can($type->cap->publish_posts)) {
			return 'pending';
		}

		return $status;
	}

	public static function duration_hint($url, $duration) {
		if ($duration !== '') {
			return 'Varighet: ' . $duration;
		}

		$video = VG_Repository::parse_video_url($url);
		if (!$video) {
			return '';
		}
		if ($video['provider'] === 'kontainer') {
			return 'Varighet hentes ikke fra Kontainer. Sett utvalgt bilde selv.';
		}
		if ($video['provider'] === 'file') {
			return 'Varighet hentes fra mediebiblioteket når filen ligger der. Sett utvalgt bilde selv.';
		}

		return 'Fant ikke varigheten. Lagre på nytt, eller sjekk at videoen er offentlig.';
	}

	private static function permalink(WP_Post $post) {
		if ($post->post_status === 'auto-draft') {
			return '';
		}
		if (in_array($post->post_status, array('publish', 'private'), true) || $post->post_name === '') {
			return (string) get_permalink($post);
		}

		// Kladd: vis lenken den får når den publiseres.
		if (!function_exists('get_sample_permalink')) {
			require_once ABSPATH . 'wp-admin/includes/post.php';
		}
		list($template, $name) = get_sample_permalink($post->ID);

		return str_replace(array('%postname%', '%pagename%'), $name, $template);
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
