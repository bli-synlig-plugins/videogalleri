<?php

if (!defined('ABSPATH')) exit;

class VG_Repository {

	public static function get_link_types() {
		return array(
			'page'          => 'Side',
			'post'          => 'Blogginnlegg',
			'featured_item' => 'Portefølje',
		);
	}

	public static function get_link_type_label($type) {
		$types = self::get_link_types();
		return isset($types[$type]) ? $types[$type] : $type;
	}

	public static function get_info($post_id) {
		$value = get_post_meta($post_id, VG_META_INFO, true);
		if (!is_string($value)) {
			return '';
		}
		$value = trim($value);
		if ($value === '' || $value === '[object Object]' || strcasecmp($value, 'Array') === 0) {
			return '';
		}

		return $value;
	}

	public static function set_info($post_id, $info) {
		$info = sanitize_textarea_field($info);
		if ($info !== '') {
			update_post_meta($post_id, VG_META_INFO, $info);
		} else {
			delete_post_meta($post_id, VG_META_INFO);
		}
	}

	public static function is_in_gallery($post_id) {
		$value = get_post_meta($post_id, VG_META_IN_GALLERY, true);
		return $value === '' || $value === '1';
	}

	public static function set_in_gallery($post_id, $show) {
		update_post_meta($post_id, VG_META_IN_GALLERY, $show ? '1' : '0');
	}

	public static function get_button_label($post_id) {
		foreach (self::get_links($post_id) as $link) {
			if (!empty($link['show_button'])) {
				$label = trim((string) $link['label']);
				return $label !== '' ? $label : 'Les mer';
			}
		}

		$label = trim((string) get_post_meta($post_id, VG_META_LINK_LABEL, true));
		return $label !== '' ? $label : 'Les mer';
	}

	public static function set_button_label($post_id, $label) {
		$label = sanitize_text_field($label);
		if ($label !== '') {
			update_post_meta($post_id, VG_META_LINK_LABEL, $label);
		} else {
			delete_post_meta($post_id, VG_META_LINK_LABEL);
		}
	}

	/**
	 * @return array<int, array{type:string, id:int, show_button:bool, label:string, title:string, subtitle:string, url:string, type_label:string, status:string}>
	 */
	public static function get_links($post_id) {
		$items = self::read_links_raw($post_id);
		$out = array();
		$seen = array();

		foreach ($items as $item) {
			$link = self::hydrate_link($item);
			if (!$link) {
				continue;
			}
			$key = $link['type'] . ':' . $link['id'];
			if (isset($seen[$key])) {
				continue;
			}
			$seen[$key] = true;
			$out[] = $link;
		}

		return $out;
	}

	public static function set_links($post_id, array $raw_links) {
		$types = self::get_link_types();
		$clean = array();
		$seen = array();

		foreach ($raw_links as $raw) {
			if (!is_array($raw)) {
				continue;
			}
			$type = sanitize_key(isset($raw['type']) ? $raw['type'] : '');
			$id = (int) (isset($raw['id']) ? $raw['id'] : 0);
			if (!$type || !array_key_exists($type, $types) || $id <= 0) {
				continue;
			}
			$linked = get_post($id);
			if (!$linked || $linked->post_type !== $type) {
				continue;
			}
			$key = $type . ':' . $id;
			if (isset($seen[$key])) {
				continue;
			}
			$seen[$key] = true;
			$raw_show = isset($raw['show_button']) ? $raw['show_button'] : '0';
			if (is_array($raw_show)) {
				$raw_show = end($raw_show);
			}
			$show = !in_array($raw_show, array(0, '0', false, 'false', ''), true);
			$clean[] = array(
				'type'        => $type,
				'id'          => $id,
				'show_button' => $show,
				'label'       => sanitize_text_field(isset($raw['label']) ? $raw['label'] : ''),
			);
		}

		delete_post_meta($post_id, VG_META_LINK_ID);

		if ($clean === array()) {
			delete_post_meta($post_id, VG_META_LINKS);
			delete_post_meta($post_id, VG_META_LINK_TYPE);
			delete_post_meta($post_id, VG_META_LINK_LABEL);
			return;
		}

		update_post_meta($post_id, VG_META_LINKS, wp_json_encode($clean));
		update_post_meta($post_id, VG_META_LINK_TYPE, $clean[0]['type']);
		if ($clean[0]['label'] !== '') {
			update_post_meta($post_id, VG_META_LINK_LABEL, $clean[0]['label']);
		} else {
			delete_post_meta($post_id, VG_META_LINK_LABEL);
		}

		foreach ($clean as $link) {
			add_post_meta($post_id, VG_META_LINK_ID, $link['id'], false);
		}
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private static function read_links_raw($post_id) {
		$stored = get_post_meta($post_id, VG_META_LINKS, true);
		if (is_string($stored) && $stored !== '') {
			$decoded = json_decode(wp_unslash($stored), true);
			if (is_array($decoded)) {
				return $decoded;
			}
		}
		if (is_array($stored)) {
			return $stored;
		}

		$type = get_post_meta($post_id, VG_META_LINK_TYPE, true);
		$id = (int) get_post_meta($post_id, VG_META_LINK_ID, true);
		if (!$type || $id <= 0) {
			return array();
		}

		return array(
			array(
				'type'        => $type,
				'id'          => $id,
				'show_button' => true,
				'label'       => (string) get_post_meta($post_id, VG_META_LINK_LABEL, true),
			),
		);
	}

	/**
	 * @param array<string, mixed> $raw
	 * @return array{type:string, id:int, show_button:bool, label:string, title:string, subtitle:string, url:string, type_label:string, status:string}|null
	 */
	private static function hydrate_link(array $raw) {
		$types = self::get_link_types();
		$type = sanitize_key(isset($raw['type']) ? $raw['type'] : '');
		$id = (int) (isset($raw['id']) ? $raw['id'] : 0);
		if (!$type || !array_key_exists($type, $types) || $id <= 0) {
			return null;
		}

		$post = get_post($id);
		if (!$post || $post->post_type !== $type) {
			return null;
		}

		$formatted = self::format_linkable_post($post);
		$show = true;
		if (array_key_exists('show_button', $raw)) {
			$show = !in_array($raw['show_button'], array(0, '0', false, 'false', ''), true);
		}

		return array(
			'type'        => $type,
			'id'          => $id,
			'show_button' => $show,
			'label'       => sanitize_text_field(isset($raw['label']) ? $raw['label'] : ''),
			'title'       => $formatted['title'],
			'subtitle'    => $formatted['subtitle'],
			'url'         => (string) get_permalink($id),
			'type_label'  => $types[$type],
			'status'      => (string) $post->post_status,
		);
	}

	public static function get_video_url($post_id) {
		return (string) get_post_meta($post_id, VG_META_VIDEO_URL, true);
	}

	public static function set_video_url($post_id, $raw) {
		$previous = self::parse_video_url(self::get_video_url($post_id));
		$input = self::normalize_video_input($raw);
		$url = esc_url_raw($input['url']);
		$video = ($url !== '') ? self::parse_video_url($url) : null;

		if ($video) {
			update_post_meta($post_id, VG_META_VIDEO_URL, $url);
			$input['keep_aspect_ratio'] = $previous && $previous['provider'] === 'kontainer';
			self::sync_video_meta($post_id, $url, $input);
		} else {
			delete_post_meta($post_id, VG_META_VIDEO_URL);
			delete_post_meta($post_id, VG_META_DURATION);
			delete_post_meta($post_id, VG_META_ASPECT_RATIO);
		}
	}

	/**
	 * Trekk ut en spillbar URL fra en ren lenke eller fra Kontainer sin iframe/video-kode.
	 *
	 * @return array{url:string, width:float, height:float}
	 */
	private static function normalize_video_input($raw) {
		$raw = trim((string) $raw);
		$input = array(
			'url'    => $raw,
			'width'  => 0.0,
			'height' => 0.0,
		);

		if ($raw === '' || strpos($raw, '<') === false) {
			return $input;
		}

		if (!preg_match('#<(iframe|video)\b([^>]*)>#i', $raw, $tag)) {
			return $input;
		}

		$attrs = $tag[2];
		if (preg_match('#\bwidth\s*=\s*(["\']?)(\d+(?:\.\d+)?)\1#i', $attrs, $width)) {
			$input['width'] = (float) $width[2];
		}
		if (preg_match('#\bheight\s*=\s*(["\']?)(\d+(?:\.\d+)?)\1#i', $attrs, $height)) {
			$input['height'] = (float) $height[2];
		}

		$url = '';
		if (preg_match('#\bsrc\s*=\s*(["\'])(.*?)\1#i', $attrs, $src)) {
			$url = html_entity_decode($src[2], ENT_QUOTES, 'UTF-8');
		} elseif (strcasecmp($tag[1], 'video') === 0 && preg_match('#<source\b[^>]*\bsrc\s*=\s*(["\'])(.*?)\1#i', $raw, $source)) {
			$url = html_entity_decode($source[2], ENT_QUOTES, 'UTF-8');
		}

		if ($url !== '') {
			$input['url'] = trim($url);
		}

		return $input;
	}

	/**
	 * Tolker en lenke eller innlimt iframe-/video-kode uten å lagre den.
	 *
	 * @return array{url:string, video:array|null, aspect_ratio:string}
	 */
	public static function resolve_video_source($raw) {
		$input = self::normalize_video_input($raw);
		$url = esc_url_raw($input['url']);
		$video = ($url !== '') ? self::parse_video_url($url) : null;
		$aspect = '56.25%';

		if ($video && !empty($video['is_vertical'])) {
			$aspect = '177.7778%';
		}

		$width = isset($input['width']) ? (float) $input['width'] : 0;
		$height = isset($input['height']) ? (float) $input['height'] : 0;
		if ($width > 0 && $height > 0) {
			$aspect = round(($height / $width) * 100, 4) . '%';
		}

		return array(
			'url'          => $url,
			'video'        => $video,
			'aspect_ratio' => $aspect,
		);
	}

	public static function get_aspect_ratio($post_id) {
		$ratio = (string) get_post_meta($post_id, VG_META_ASPECT_RATIO, true);
		if ($ratio !== '' && preg_match('/^\d+(\.\d+)?%$/', $ratio)) {
			return $ratio;
		}

		$video = self::parse_video_url(self::get_video_url($post_id));
		if ($video && !empty($video['is_vertical'])) {
			return '177.7778%';
		}

		return '56.25%';
	}

	public static function set_aspect_ratio($post_id, $width, $height) {
		$width = (float) $width;
		$height = (float) $height;
		if ($width <= 0 || $height <= 0) {
			return;
		}
		$ratio = round(($height / $width) * 100, 4) . '%';
		update_post_meta($post_id, VG_META_ASPECT_RATIO, $ratio);
	}

	public static function get_duration($post_id) {
		return max(0, (int) get_post_meta($post_id, VG_META_DURATION, true));
	}

	public static function set_duration($post_id, $seconds) {
		$seconds = max(0, (int) $seconds);
		if ($seconds > 0) {
			update_post_meta($post_id, VG_META_DURATION, $seconds);
		} else {
			delete_post_meta($post_id, VG_META_DURATION);
		}
	}

	public static function format_duration($seconds) {
		$seconds = max(0, (int) $seconds);
		if ($seconds <= 0) {
			return '';
		}

		$hours = (int) floor($seconds / 3600);
		$minutes = (int) floor(($seconds % 3600) / 60);
		$secs = $seconds % 60;

		if ($hours > 0) {
			return sprintf('%d:%02d:%02d', $hours, $minutes, $secs);
		}

		return sprintf('%d:%02d', $minutes, $secs);
	}

	/**
	 * @param array{width?:float, height?:float, keep_aspect_ratio?:bool} $context
	 */
	public static function sync_video_meta($post_id, $url, array $context = array()) {
		$video = self::parse_video_url($url);

		if ($video && $video['provider'] === 'kontainer') {
			self::set_duration($post_id, 0);

			$width = isset($context['width']) ? (float) $context['width'] : 0;
			$height = isset($context['height']) ? (float) $context['height'] : 0;
			if ($width > 0 && $height > 0) {
				self::set_aspect_ratio($post_id, $width, $height);
			} elseif (empty($context['keep_aspect_ratio'])) {
				delete_post_meta($post_id, VG_META_ASPECT_RATIO);
			}

			return;
		}

		if ($video && $video['provider'] === 'file') {
			self::sync_file_video_meta($post_id, $url, $video, $context);
			return;
		}

		$oembed = self::fetch_oembed_data($url, $video);

		if ($oembed) {
			if (!empty($oembed['duration'])) {
				self::set_duration($post_id, (int) $oembed['duration']);
			}

			if (!empty($oembed['width']) && !empty($oembed['height'])) {
				self::set_aspect_ratio($post_id, $oembed['width'], $oembed['height']);
			}

			if (!has_post_thumbnail($post_id) && !empty($oembed['thumbnail_url'])) {
				self::maybe_set_thumbnail_from_url($post_id, $oembed['thumbnail_url']);
			}
		}

		if ($video && $video['provider'] === 'vimeo' && self::get_duration($post_id) === 0) {
			$duration = self::fetch_vimeo_duration($video['id'], $url);
			if ($duration > 0) {
				self::set_duration($post_id, $duration);
			}
		}

		if ($video && $video['provider'] === 'youtube') {
			if (self::get_duration($post_id) === 0) {
				$duration = self::fetch_youtube_duration($video['id']);
				if ($duration > 0) {
					self::set_duration($post_id, $duration);
				}
			}

			if (get_post_meta($post_id, VG_META_ASPECT_RATIO, true) === '' && !empty($video['is_vertical'])) {
				self::set_aspect_ratio($post_id, 9, 16);
			}
		}
	}

	/**
	 * noembed returnerer varighet for Vimeo, men ikke YouTube.
	 */
	private static function fetch_youtube_duration($video_id) {
		$video_id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $video_id);
		if ($video_id === '') {
			return 0;
		}

		$response = wp_remote_get(
			'https://www.youtube.com/watch?v=' . rawurlencode($video_id),
			array(
				'timeout' => 12,
				'headers' => array(
					'User-Agent' => 'Mozilla/5.0 (compatible; Videogalleri/1.0)',
				),
			)
		);

		if (is_wp_error($response)) {
			return 0;
		}

		$body = wp_remote_retrieve_body($response);
		if (!is_string($body) || $body === '') {
			return 0;
		}

		if (preg_match('/"lengthSeconds"\s*:\s*"(\d+)"/', $body, $matches)) {
			return (int) $matches[1];
		}

		return 0;
	}

	/**
	 * @param array{provider:string, id:string, embed_url:string}|null $video
	 * @return array<string, mixed>|null
	 */
	private static function fetch_oembed_data($url, $video = null) {
		if ($video === null) {
			$video = self::parse_video_url($url);
		}

		if ($video && $video['provider'] === 'vimeo') {
			$data = self::fetch_vimeo_oembed($url);
			if ($data) {
				return $data;
			}
		}

		return self::fetch_noembed($url);
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private static function fetch_vimeo_oembed($url) {
		$oembed_url = self::get_vimeo_oembed_request_url($url);
		if ($oembed_url === '') {
			return null;
		}

		return self::fetch_json(
			'https://vimeo.com/api/oembed.json?url=' . rawurlencode($oembed_url),
			array(
				'Referer' => home_url('/'),
			)
		);
	}

	private static function fetch_noembed($url) {
		return self::fetch_json('https://noembed.com/embed?url=' . rawurlencode($url));
	}

	private static function fetch_vimeo_duration($video_id, $url) {
		$video_id = preg_replace('/\D/', '', (string) $video_id);
		if ($video_id === '') {
			return 0;
		}

		$data = self::fetch_json('https://vimeo.com/api/v2/video/' . $video_id . '.json');
		if (is_array($data) && !empty($data[0]['duration'])) {
			return (int) $data[0]['duration'];
		}

		$oembed = self::fetch_vimeo_oembed($url);
		if (is_array($oembed) && !empty($oembed['duration'])) {
			return (int) $oembed['duration'];
		}

		return 0;
	}

	private static function get_vimeo_oembed_request_url($url) {
		$url = trim((string) $url);
		if ($url === '') {
			return '';
		}

		if (preg_match('#https?://(?:www\.)?vimeo\.com/\d+(?:/[a-zA-Z0-9]+)?#', $url, $matches)) {
			return $matches[0];
		}

		if (preg_match('#(?:player\.)?vimeo\.com/(?:video/)?(\d+)(?:/([a-zA-Z0-9]+))?#', $url, $matches)) {
			$request = 'https://vimeo.com/' . $matches[1];
			if (!empty($matches[2])) {
				$request .= '/' . $matches[2];
			}
			return $request;
		}

		return $url;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private static function fetch_json($url, array $headers = array()) {
		$response = wp_remote_get($url, array(
			'timeout' => 12,
			'headers' => array_merge(
				array(
					'User-Agent' => 'Mozilla/5.0 (compatible; Videogalleri/' . VG_VERSION . ')',
				),
				$headers
			),
		));

		if (is_wp_error($response)) {
			return null;
		}

		$code = (int) wp_remote_retrieve_response_code($response);
		if ($code < 200 || $code >= 300) {
			return null;
		}

		$data = json_decode(wp_remote_retrieve_body($response), true);
		if (!is_array($data) || !empty($data['error'])) {
			return null;
		}

		return $data;
	}

	private static function maybe_set_thumbnail_from_url($post_id, $image_url) {
		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$image_url = esc_url_raw($image_url);

		// Samme miniatyr er allerede lastet ned: bruk vedlegget på nytt i stedet for å lage en kopi.
		$existing = get_posts(array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => '_vg_source_url',
			'meta_value'     => $image_url,
		));
		if (!empty($existing)) {
			set_post_thumbnail($post_id, (int) $existing[0]);
			return;
		}

		$attachment_id = media_sideload_image($image_url, $post_id, null, 'id');
		if (!is_wp_error($attachment_id)) {
			update_post_meta((int) $attachment_id, '_vg_source_url', $image_url);
			set_post_thumbnail($post_id, (int) $attachment_id);
		}
	}

	public static function get_thumbnail_url($post_id, $video = null) {
		$thumb = get_the_post_thumbnail_url($post_id, 'medium_large');
		if ($thumb) {
			return $thumb;
		}

		if (!$video) {
			$video = self::parse_video_url(self::get_video_url($post_id));
		}

		if (!$video) {
			return '';
		}

		if ($video['provider'] === 'youtube') {
			return 'https://img.youtube.com/vi/' . $video['id'] . '/hqdefault.jpg';
		}

		if ($video['provider'] === 'kontainer') {
			return '';
		}

		$oembed = self::fetch_oembed_data(self::get_video_url($post_id));
		return (!empty($oembed['thumbnail_url'])) ? $oembed['thumbnail_url'] : '';
	}

	public static function get_link_type($post_id) {
		$links = self::get_links($post_id);
		if ($links) {
			return $links[0]['type'];
		}

		$type = get_post_meta($post_id, VG_META_LINK_TYPE, true);
		$types = self::get_link_types();
		return array_key_exists($type, $types) ? $type : '';
	}

	public static function get_link_id($post_id) {
		$links = self::get_links($post_id);
		if ($links) {
			return (int) $links[0]['id'];
		}

		return (int) get_post_meta($post_id, VG_META_LINK_ID, true);
	}

	public static function set_link($post_id, $type, $link_id) {
		self::set_links($post_id, array(
			array(
				'type'        => $type,
				'id'          => $link_id,
				'show_button' => true,
				'label'       => '',
			),
		));
	}

	public static function get_project_url($post_id) {
		foreach (self::get_links($post_id) as $link) {
			if (!empty($link['show_button']) && $link['status'] === 'publish' && $link['url'] !== '') {
				return $link['url'];
			}
		}

		return '';
	}

	public static function get_linked_post($post_id) {
		$links = self::get_links($post_id);
		if (!$links) {
			return null;
		}

		$linked = get_post($links[0]['id']);
		if (!$linked || $linked->post_type !== $links[0]['type']) {
			return null;
		}

		return $linked;
	}

	/**
	 * @return array{provider:string, id:string, embed_url:string, kind?:string, is_vertical?:bool}|null
	 */
	public static function parse_video_url($url) {
		$url = trim((string) $url);
		if ($url === '') {
			return null;
		}

		if (preg_match('#(?:youtube\.com/watch\?v=|youtube\.com/embed/|youtu\.be/|youtube\.com/shorts/)([a-zA-Z0-9_-]{11})#', $url, $matches)) {
			$id = $matches[1];
			$is_short = (bool) preg_match('#youtube\.com/shorts/#', $url);
			return array(
				'provider'     => 'youtube',
				'id'           => $id,
				'is_vertical'  => $is_short,
				'embed_url'    => 'https://www.youtube-nocookie.com/embed/' . $id . '?rel=0&modestbranding=1&playsinline=1',
			);
		}

		if (preg_match('#(?:player\.)?vimeo\.com/(?:video/)?(\d+)(?:/([a-zA-Z0-9]+))?#', $url, $matches)) {
			$id = $matches[1];
			$hash = !empty($matches[2]) ? $matches[2] : '';

			$embed_url = 'https://player.vimeo.com/video/' . $id;
			$query = array(
				'title'    => '0',
				'byline'   => '0',
				'portrait' => '0',
			);
			if ($hash !== '') {
				$query['h'] = $hash;
			}

			return array(
				'provider'  => 'vimeo',
				'id'        => $id,
				'embed_url' => $embed_url . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986),
			);
		}

		$kontainer = self::parse_kontainer_url($url);
		if ($kontainer) {
			return $kontainer;
		}

		return self::parse_file_url($url);
	}

	/**
	 * @return string[]
	 */
	private static function video_file_extensions() {
		return array('mp4', 'webm', 'm3u8', 'mov', 'ogv');
	}

	/**
	 * @return array{provider:string, id:string, embed_url:string, kind:string}|null
	 */
	private static function parse_kontainer_url($url) {
		$parts = wp_parse_url($url);
		if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
			return null;
		}

		if (strtolower($parts['scheme']) !== 'https') {
			return null;
		}

		$host = strtolower($parts['host']);
		$suffix = '.kontainer.com';
		$is_kontainer = ($host === 'kontainer.com' || substr($host, -strlen($suffix)) === $suffix);
		if (!$is_kontainer) {
			return null;
		}

		$path = isset($parts['path']) ? trim((string) $parts['path'], '/') : '';
		$segments = $path === '' ? array() : explode('/', $path);
		$id = $segments ? (string) end($segments) : $host;

		$extension = strtolower(pathinfo($id, PATHINFO_EXTENSION));
		$kind = in_array($extension, self::video_file_extensions(), true) ? 'file' : 'iframe';

		return array(
			'provider'  => 'kontainer',
			'id'        => $id,
			'embed_url' => $url,
			'kind'      => $kind,
		);
	}

	/**
	 * @return array{provider:string, id:string, embed_url:string, kind:string}|null
	 */
	private static function parse_file_url($url) {
		$url = trim((string) $url);
		if ($url === '') {
			return null;
		}

		if (isset($url[0]) && $url[0] === '/') {
			$url = home_url($url);
		}

		$parts = wp_parse_url($url);
		if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host']) || empty($parts['path'])) {
			return null;
		}

		$scheme = strtolower((string) $parts['scheme']);
		if (!in_array($scheme, array('http', 'https'), true)) {
			return null;
		}

		$extension = strtolower(pathinfo((string) $parts['path'], PATHINFO_EXTENSION));
		if (!in_array($extension, self::video_file_extensions(), true)) {
			return null;
		}

		return array(
			'provider'  => 'file',
			'id'        => basename((string) $parts['path']),
			'embed_url' => $url,
			'kind'      => 'file',
		);
	}

	/**
	 * @param array{embed_url?:string} $video
	 * @param array{width?:float, height?:float, keep_aspect_ratio?:bool} $context
	 */
	private static function sync_file_video_meta($post_id, $url, array $video, array $context) {
		$attachment_id = self::attachment_id_from_video_url($url, $video);
		$meta = $attachment_id ? wp_get_attachment_metadata($attachment_id) : false;
		$meta = is_array($meta) ? $meta : array();

		$duration = isset($meta['length']) ? (int) $meta['length'] : 0;
		self::set_duration($post_id, $duration);

		$width = isset($context['width']) ? (float) $context['width'] : 0;
		$height = isset($context['height']) ? (float) $context['height'] : 0;
		if ($width <= 0 && !empty($meta['width'])) {
			$width = (float) $meta['width'];
		}
		if ($height <= 0 && !empty($meta['height'])) {
			$height = (float) $meta['height'];
		}

		if ($width > 0 && $height > 0) {
			self::set_aspect_ratio($post_id, $width, $height);
		} elseif (empty($context['keep_aspect_ratio'])) {
			delete_post_meta($post_id, VG_META_ASPECT_RATIO);
		}
	}

	/**
	 * @param array{embed_url?:string} $video
	 */
	private static function attachment_id_from_video_url($url, array $video) {
		$candidates = array($url);
		if (!empty($video['embed_url'])) {
			$candidates[] = $video['embed_url'];
		}

		foreach ($candidates as $candidate) {
			$clean = preg_replace('/[?#].*$/', '', (string) $candidate);
			if (!is_string($clean) || $clean === '') {
				continue;
			}
			$id = attachment_url_to_postid($clean);
			if ($id > 0) {
				return (int) $id;
			}
		}

		return 0;
	}

	/**
	 * Finn publiserte videoer koblet til en side, et blogginnlegg eller porteføljeelement.
	 *
	 * @return WP_Post[]
	 */
	public static function get_by_linked_post($linked_id, array $args = array()) {
		$linked_id = (int) $linked_id;
		if ($linked_id <= 0) {
			return array();
		}

		$video_id = isset($args['video_id']) ? (int) $args['video_id'] : 0;

		$query_args = array(
			'post_type'      => VG_POST_TYPE,
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'     => VG_META_VIDEO_URL,
					'compare' => 'EXISTS',
				),
				array(
					'key'     => VG_META_VIDEO_URL,
					'value'   => '',
					'compare' => '!=',
				),
				array(
					'key'   => VG_META_LINK_ID,
					'value' => $linked_id,
					'type'  => 'NUMERIC',
				),
			),
		);

		if ($video_id > 0) {
			$query_args['post__in'] = array($video_id);
			$query_args['posts_per_page'] = 1;
		}

		return get_posts($query_args);
	}

	/**
	 * Videoer knyttet til en side, til UX Builder-select: id => tittel.
	 *
	 * @return array<string, string>
	 */
	public static function get_published_select_options($linked_id = 0) {
		$options = array();
		foreach (self::get_by_linked_post($linked_id) as $post) {
			$title = trim((string) $post->post_title);
			$options[(string) $post->ID] = $title !== '' ? $title : ('#' . $post->ID);
		}

		return $options;
	}

	/**
	 * @return WP_Post|null
	 */
	public static function get_video_post($video_id) {
		$video_id = (int) $video_id;
		if ($video_id <= 0) {
			return null;
		}

		$post = get_post($video_id);
		if (!$post || $post->post_type !== VG_POST_TYPE || $post->post_status !== 'publish') {
			return null;
		}

		if (self::parse_video_url(self::get_video_url($video_id)) === null) {
			return null;
		}

		return $post;
	}

	/**
	 * @return WP_Post[]
	 */
	public static function get_published(array $args = array()) {
		$limit = isset($args['posts_per_page']) ? (int) $args['posts_per_page'] : -1;
		$project_id = isset($args['project_id']) ? (int) $args['project_id'] : 0;
		$exclude_id = isset($args['exclude_id']) ? (int) $args['exclude_id'] : 0;

		$meta_query = array(
			'relation' => 'AND',
			array(
				'key'     => VG_META_VIDEO_URL,
				'compare' => 'EXISTS',
			),
			array(
				'key'     => VG_META_VIDEO_URL,
				'value'   => '',
				'compare' => '!=',
			),
		);

		if ($project_id > 0) {
			$meta_query[] = array(
				'key'   => VG_META_LINK_ID,
				'value' => $project_id,
				'type'  => 'NUMERIC',
			);
		}

		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'   => VG_META_IN_GALLERY,
				'value' => '1',
			),
			array(
				'key'     => VG_META_IN_GALLERY,
				'compare' => 'NOT EXISTS',
			),
		);

		$query_args = array(
			'post_type'      => VG_POST_TYPE,
			'posts_per_page' => $limit,
			'post_status'    => 'publish',
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'meta_query'     => $meta_query,
		);

		if ($exclude_id > 0) {
			$query_args['post__not_in'] = array($exclude_id);
		}

		return get_posts($query_args);
	}

	/**
	 * @return WP_Post[]
	 */
	public static function get_all_for_order() {
		return get_posts(array(
			'post_type'      => VG_POST_TYPE,
			'posts_per_page' => -1,
			'post_status'    => array('publish', 'draft', 'pending', 'private', 'future'),
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		));
	}

	/**
	 * @return array{id:int, title:string, subtitle:string}|null
	 */
	public static function format_linkable_post(WP_Post $post) {
		$subtitle = '';

		if ($post->post_type === 'page') {
			if ($post->post_name !== '') {
				$subtitle = '/' . $post->post_name;
			}
		} elseif ($post->post_type === 'post') {
			$subtitle = get_the_date('', $post);
		} elseif ($post->post_type === 'featured_item') {
			$terms = get_the_terms($post->ID, 'featured_item_category');
			if (!is_wp_error($terms) && !empty($terms)) {
				$subtitle = $terms[0]->name;
			}
		}

		return array(
			'id'       => $post->ID,
			'title'    => $post->post_title,
			'subtitle' => $subtitle,
		);
	}

	/**
	 * @return array<int, array{id:int, title:string, subtitle:string}>
	 */
	public static function search_linkable_posts($type, $search, $limit = 20) {
		$types = self::get_link_types();
		if (!array_key_exists($type, $types)) {
			return array();
		}

		$search = sanitize_text_field($search);
		if (strlen($search) < 2) {
			return array();
		}

		$query = new WP_Query(array(
			'post_type'              => $type,
			'post_status'            => 'publish',
			'posts_per_page'         => min(30, max(1, (int) $limit)),
			's'                      => $search,
			'orderby'                => 'relevance',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => ($type === 'featured_item'),
		));

		$items = array();
		foreach ($query->posts as $post) {
			$item = self::format_linkable_post($post);
			$item['type'] = $type;
			$item['type_label'] = $types[$type];
			$items[] = $item;
		}

		return $items;
	}

	/**
	 * @return array<int, array{id:int, title:string, subtitle:string, type:string, type_label:string}>
	 */
	public static function get_recent_linkable_posts($type, $limit = 8) {
		$types = self::get_link_types();
		if (!array_key_exists($type, $types)) {
			return array();
		}

		$posts = get_posts(array(
			'post_type'              => $type,
			'post_status'            => 'publish',
			'posts_per_page'         => min(20, max(1, (int) $limit)),
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => ($type === 'featured_item'),
		));

		$items = array();
		foreach ($posts as $post) {
			$item = self::format_linkable_post($post);
			$item['type'] = $type;
			$item['type_label'] = $types[$type];
			$items[] = $item;
		}

		return $items;
	}

	public static function save_order(array $order) {
		global $wpdb;

		foreach ($order as $index => $post_id) {
			$post_id = (int) $post_id;
			if ($post_id <= 0 || get_post_type($post_id) !== VG_POST_TYPE) {
				continue;
			}

			$wpdb->update(
				$wpdb->posts,
				array('menu_order' => $index + 1),
				array('ID' => $post_id),
				array('%d'),
				array('%d')
			);
			clean_post_cache($post_id);
		}
	}

	public static function format_item(WP_Post $post) {
		$links = self::get_links($post->ID);
		$first = $links ? $links[0] : null;
		$video = self::parse_video_url(self::get_video_url($post->ID));
		$duration = self::get_duration($post->ID);

		return array(
			'id'              => $post->ID,
			'title'           => get_the_title($post),
			'info'            => self::get_info($post->ID),
			'video_url'       => self::get_video_url($post->ID),
			'video'           => $video,
			'permalink'       => get_permalink($post),
			'aspect_ratio'    => self::get_aspect_ratio($post->ID),
			'duration'        => $duration,
			'duration_label'  => self::format_duration($duration),
			'project_url'     => self::get_project_url($post->ID),
			'link_type'       => $first ? $first['type'] : '',
			'link_label'      => $first ? $first['type_label'] : '',
			'button_label'    => self::get_button_label($post->ID),
			'links'           => $links,
			'linked'          => $first ? array(
				'id'    => $first['id'],
				'title' => $first['title'],
			) : null,
			'thumbnail'       => self::get_thumbnail_url($post->ID, $video),
		);
	}
}
