<?php

if (!defined('ABSPATH')) exit;

class VG_Frontend {

	public static function init() {
		add_shortcode('videogalleri', array(__CLASS__, 'shortcode_slider'));
		add_shortcode('videogalleri_video', array(__CLASS__, 'shortcode_embed'));
		add_shortcode('videogalleri_spiller', array(__CLASS__, 'shortcode_player'));
		add_action('wp_enqueue_scripts', array(__CLASS__, 'register_assets'));
		add_action('wp_enqueue_scripts', array(__CLASS__, 'maybe_enqueue_assets'), 20);
		add_action('ux_builder_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
		add_filter('body_class', array(__CLASS__, 'body_class'));
	}

	public static function body_class($classes) {
		if (is_singular(VG_POST_TYPE)) {
			$classes[] = 'vg-single-page';
		}
		return $classes;
	}

	public static function register_assets() {
		wp_register_style(
			'vg-frontend',
			VG_PLUGIN_URL . 'assets/frontend.css',
			array(),
			VG_VERSION
		);
		wp_register_script(
			'vg-frontend',
			VG_PLUGIN_URL . 'assets/frontend.js',
			array(),
			VG_VERSION,
			true
		);
	}

	public static function maybe_enqueue_assets() {
		if (self::is_ux_builder_context() || is_singular(VG_POST_TYPE)) {
			self::enqueue_assets();
			return;
		}

		if (!is_singular()) {
			return;
		}

		global $post;
		if (!$post instanceof WP_Post) {
			return;
		}

		if (
			has_shortcode($post->post_content, 'videogalleri')
			|| has_shortcode($post->post_content, 'videogalleri_video')
			|| has_shortcode($post->post_content, 'videogalleri_spiller')
		) {
			self::enqueue_assets();
		}
	}

	public static function enqueue_assets() {
		self::register_assets();
		wp_enqueue_style('vg-frontend');
		wp_enqueue_script('vg-frontend');
	}

	public static function is_ux_builder_context() {
		return defined('UX_BUILDER_IFRAME')
			|| defined('UX_BUILDER_DOING_AJAX')
			|| defined('UX_BUILDER_AJAX_REQUEST');
	}

	public static function get_wrapper_style() {
		$style = VG_Settings::build_inline_style();
		return $style !== '' ? $style : '';
	}

	public static function shortcode_slider($atts) {
		$config = self::parse_slider_atts($atts);
		self::enqueue_assets();

		$query_args = array();
		if ($config['prosjekt_id'] > 0) {
			$query_args['project_id'] = $config['prosjekt_id'];
		}
		if ($config['exclude_id'] > 0) {
			$query_args['exclude_id'] = $config['exclude_id'];
		}

		$videos = VG_Repository::get_published($query_args);
		if (empty($videos) && self::is_ux_builder_context()) {
			$videos = self::get_demo_videos();
		}
		if (empty($videos)) {
			return '';
		}

		$html = self::render_slider($videos, $config);
		return self::maybe_wrap_builder_styles(self::wrap_with_settings($html));
	}

	public static function shortcode_embed($atts) {
		$config = self::parse_embed_atts($atts);
		self::enqueue_assets();

		$videos = self::resolve_embed_videos($config);
		if (empty($videos) && self::is_ux_builder_context()) {
			$videos = self::get_demo_videos();
			$config['is_demo'] = true;
		}
		if (empty($videos)) {
			return '';
		}

		$html = '';
		foreach ($videos as $video) {
			$item = !empty($config['is_demo'])
				? self::format_demo_item($video)
				: VG_Repository::format_item($video);

			if (!$item['video']) {
				continue;
			}

			$html .= self::render_embed($item, $config);
		}

		if ($html === '') {
			return '';
		}

		return self::maybe_wrap_builder_styles(self::wrap_with_settings($html));
	}

	public static function parse_embed_atts($atts) {
		$atts = shortcode_atts(array(
			'post_id'  => '',
			'video_id' => '',
			'tittel'   => 'false',
			'info'     => 'false',
			'lenke'    => 'false',
		), $atts, 'videogalleri_video');

		$post_id = (int) $atts['post_id'];
		if ($post_id <= 0 && is_singular()) {
			$post_id = (int) get_the_ID();
		}

		return array(
			'post_id'  => $post_id,
			'video_id' => (int) $atts['video_id'],
			'show_title' => self::is_truthy($atts['tittel']),
			'show_info'  => self::is_truthy($atts['info']),
			'show_link'  => self::is_truthy($atts['lenke']),
			'is_demo'    => false,
		);
	}

	private static function is_truthy($value) {
		$value = strtolower(trim((string) $value));
		return in_array($value, array('1', 'true', 'yes', 'ja', 'on'), true);
	}

	/**
	 * @return WP_Post[]
	 */
	private static function resolve_embed_videos(array $config) {
		if ($config['video_id'] > 0) {
			$video = VG_Repository::get_video_post($config['video_id']);
			return $video ? array($video) : array();
		}

		if ($config['post_id'] <= 0) {
			return array();
		}

		return VG_Repository::get_by_linked_post($config['post_id']);
	}

	/**
	 * @param object $video
	 */
	private static function format_demo_item($video) {
		return array(
			'id'           => $video->ID,
			'title'        => $video->post_title,
			'info'         => 'Demo-video fra UX Builder.',
			'permalink'    => '#',
			'aspect_ratio' => '56.25%',
			'video'        => array(
				'provider'  => $video->demo_provider,
				'embed_url' => 'https://www.youtube-nocookie.com/embed/' . $video->demo_video_id . '?rel=0&modestbranding=1&playsinline=1',
			),
		);
	}

	public static function render_single_page($post_id) {
		self::enqueue_assets();

		$post = get_post($post_id);
		if (!$post || $post->post_type !== VG_POST_TYPE) {
			return;
		}

		$item = VG_Repository::format_item($post);
		$style = self::get_wrapper_style();

		echo '<div class="vg-page"' . ($style !== '' ? ' style="' . esc_attr($style) . '"' : '') . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		if (!$item['video']) {
			echo '<p class="vg-single__empty">Denne videoen er ikke tilgjengelig.</p>';
			echo '</div>';
			return;
		}

		echo self::render_single($item); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$more_videos = VG_Repository::get_published(array('exclude_id' => $post_id));
		if (empty($more_videos) && self::is_ux_builder_context()) {
			$more_videos = self::get_demo_videos();
		}

		if (!empty($more_videos)) {
			$config = self::parse_slider_atts(array());
			$config['exclude_id'] = $post_id;

			echo '<section class="vg-single__more">';
			echo '<div class="vg-single__more-inner">';
			echo '<h2 class="vg-single__more-title">Se flere videoer</h2>';
			echo self::render_slider($more_videos, $config, 'vg-slider--embedded'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div>';
			echo '</section>';
		}

		echo '</div>';
	}

	public static function parse_slider_atts($atts) {
		$atts = shortcode_atts(array(
			'prosjekt_id' => '',
			'exclude_id'  => '',
		), $atts, 'videogalleri');

		return array(
			'prosjekt_id' => (int) $atts['prosjekt_id'],
			'exclude_id'  => (int) $atts['exclude_id'],
		);
	}

	private static function wrap_with_settings($html) {
		$style = self::get_wrapper_style();
		if ($style === '') {
			return $html;
		}
		return '<div class="vg-wrap" style="' . esc_attr($style) . '">' . $html . '</div>';
	}

	/**
	 * @return object[]
	 */
	private static function get_demo_videos() {
		$items = array(
			array('title' => 'Demo: Prosjektpresentasjon', 'duration' => 154, 'provider' => 'youtube', 'id' => 'ysz5S6PUM-U'),
			array('title' => 'Demo: Bak kulissene', 'duration' => 92, 'provider' => 'youtube', 'id' => 'aqz-KE-bpKQ'),
			array('title' => 'Demo: Resultat og innsikt', 'duration' => 68, 'provider' => 'youtube', 'id' => 'ScMzIvxBSi4'),
		);

		$videos = array();
		foreach ($items as $index => $item) {
			$post = new stdClass();
			$post->ID = 800000 + $index;
			$post->post_title = $item['title'];
			$post->post_type = VG_POST_TYPE;
			$post->demo_duration = $item['duration'];
			$post->demo_provider = $item['provider'];
			$post->demo_video_id = $item['id'];
			$videos[] = $post;
		}

		return $videos;
	}

	private static function maybe_wrap_builder_styles($html) {
		if (!defined('UX_BUILDER_AJAX_REQUEST')) {
			return $html;
		}

		$css_path = VG_PLUGIN_DIR . 'assets/frontend.css';
		if (!file_exists($css_path)) {
			return $html;
		}

		return '<style>' . wp_strip_all_tags((string) file_get_contents($css_path)) . '</style>' . $html;
	}

	/**
	 * @param object[] $videos
	 */
	public static function render_slider(array $videos, array $config, $extra_class = '') {
		$classes = trim('vg-slider ' . $extra_class);

		ob_start();
		?>
		<div class="<?php echo esc_attr($classes); ?>" role="region" aria-label="Videogalleri">
			<button type="button" class="vg-slider__nav vg-slider__nav--prev" aria-label="Forrige" disabled>
				<?php echo VG_Icons::chevron_left(22); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
			<div class="vg-slider__viewport">
				<div class="vg-slider__track">
					<?php
					foreach ($videos as $video) {
						echo self::render_card($video, $config); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			</div>
			<button type="button" class="vg-slider__nav vg-slider__nav--next" aria-label="Neste">
				<?php echo VG_Icons::chevron_right(22); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * @param object $video
	 */
	private static function render_card($video, array $config) {
		$is_demo = isset($video->demo_provider);
		$item = $is_demo ? array(
			'title'          => $video->post_title,
			'permalink'      => '#',
			'duration_label' => VG_Repository::format_duration($video->demo_duration),
			'thumbnail'      => 'https://img.youtube.com/vi/' . $video->demo_video_id . '/hqdefault.jpg',
			'video'          => array('provider' => $video->demo_provider),
		) : VG_Repository::format_item($video);

		if (!$item['video']) {
			return '';
		}

		ob_start();
		?>
		<a class="vg-slider__card" href="<?php echo esc_url($item['permalink']); ?>">
			<span class="vg-slider__thumb">
				<?php if ($item['thumbnail']) : ?>
					<img src="<?php echo esc_url($item['thumbnail']); ?>" alt="" loading="lazy">
				<?php else : ?>
					<span class="vg-slider__thumb-placeholder" aria-hidden="true"></span>
				<?php endif; ?>

				<span class="vg-slider__overlay" aria-hidden="true">
					<span class="vg-slider__play">
						<?php echo VG_Icons::play(26); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
					<span class="vg-slider__meta">
						<?php if ($item['duration_label'] !== '') : ?>
							<span class="vg-slider__duration"><?php echo esc_html($item['duration_label']); ?></span>
						<?php endif; ?>
						<span class="vg-slider__title"><?php echo esc_html($item['title']); ?></span>
					</span>
				</span>
			</span>
		</a>
		<?php
		return ob_get_clean();
	}

	private static function render_single(array $item) {
		$buttons = array();
		foreach (isset($item['links']) ? $item['links'] : array() as $link) {
			if (empty($link['show_button']) || empty($link['url']) || (isset($link['status']) && $link['status'] !== 'publish')) {
				continue;
			}
			$label = trim((string) $link['label']);
			$buttons[] = array(
				'url'   => $link['url'],
				'label' => $label !== '' ? $label : 'Les mer',
			);
		}

		ob_start();
		?>
		<article class="vg-single">
			<?php echo self::render_player(array(
				'source'   => isset($item['video_url']) ? $item['video_url'] : '',
				'poster'   => isset($item['thumbnail']) ? $item['thumbnail'] : '',
				'radius'   => VG_Settings::get_player_radius(),
				'color'    => VG_Settings::get(VG_Settings::OPTION_PLAYER_COLOR),
				'autoplay' => false,
				'muted'    => false,
				'loop'     => false,
				'class'    => array(),
				'id'       => '',
			)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<div class="vg-single__content">
				<h1 class="vg-single__title"><?php echo esc_html($item['title']); ?></h1>

				<?php if (trim((string) $item['info']) !== '') : ?>
					<div class="vg-single__info"><?php echo nl2br(esc_html($item['info'])); ?></div>
				<?php endif; ?>

				<?php if ($buttons) : ?>
					<div class="vg-single__links">
						<?php foreach ($buttons as $button) : ?>
							<a class="<?php echo esc_attr(VG_Settings::get_project_button_classes()); ?>" href="<?php echo esc_url($button['url']); ?>">
								<?php echo esc_html($button['label']); ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</article>
		<?php
		return ob_get_clean();
	}

	private static function render_embed(array $item, array $config) {
		ob_start();
		?>
		<div class="vg-embed">
			<?php echo self::render_video_player($item, 'vg-embed__video'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<?php if ($config['show_title'] || $config['show_info'] || $config['show_link']) : ?>
				<div class="vg-embed__content">
					<?php if ($config['show_title']) : ?>
						<h3 class="vg-embed__title"><?php echo esc_html($item['title']); ?></h3>
					<?php endif; ?>

					<?php if ($config['show_info'] && trim((string) $item['info']) !== '') : ?>
						<div class="vg-embed__info"><?php echo nl2br(esc_html($item['info'])); ?></div>
					<?php endif; ?>

					<?php if ($config['show_link'] && !empty($item['permalink']) && $item['permalink'] !== '#') : ?>
						<p class="vg-embed__link-wrap">
							<a class="vg-embed__link" href="<?php echo esc_url($item['permalink']); ?>">
								Se videoside
								<?php echo VG_Icons::arrow_right(16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</a>
						</p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function shortcode_player($atts, $content = '') {
		$atts = shortcode_atts(array(
			'kildetype'  => 'lenke',
			'kilde'      => '',
			'video_id'   => '',
			'radius'     => '16',
			'farge'      => '',
			'autoplay'   => '',
			'dempet'     => '',
			'loop'       => '',
			'class'      => '',
			'id'         => '',
		), $atts, 'videogalleri_spiller');

		$style = array(
			'radius'   => self::player_radius($atts['radius']),
			'color'    => VG_Settings::sanitize_color($atts['farge']),
			'autoplay' => self::is_enabled($atts['autoplay']),
			'muted'    => self::is_enabled($atts['dempet']),
			'loop'     => self::is_enabled($atts['loop']),
			'class'    => self::player_classes($atts['class']),
			'id'       => self::player_id($atts['id']),
		);
		$mode = strtolower(trim((string) $atts['kildetype']));
		if ($mode !== 'koblet') {
			$mode = 'lenke';
		}

		self::enqueue_assets();

		if ($mode === 'koblet') {
			return self::render_linked_players($style, (int) $atts['video_id']);
		}

		$raw = trim((string) $atts['kilde']);
		if ($raw === '') {
			$raw = trim((string) $content);
		}

		return self::render_player(array_merge($style, array(
			'source' => $raw,
		)));
	}

	private static function render_linked_players(array $style, $video_id = 0) {
		$post_id = is_singular() ? (int) get_the_ID() : 0;
		$args = array();
		if ((int) $video_id > 0) {
			$args['video_id'] = (int) $video_id;
		}
		$videos = VG_Repository::get_by_linked_post($post_id, $args);
		$empty = array_merge($style, array(
			'source'        => '',
			'empty_message' => 'Ingen video er koblet til denne siden.',
		));

		if ((int) $video_id <= 0 && $videos) {
			$videos = array_slice($videos, 0, 1);
		}

		if (empty($videos)) {
			return self::render_player($empty);
		}

		$item = VG_Repository::format_item($videos[0]);
		if (empty($item['video_url'])) {
			return self::render_player($empty);
		}

		return self::render_player(array_merge($style, array(
			'source' => $item['video_url'],
			'poster' => isset($item['thumbnail']) ? $item['thumbnail'] : '',
		)));
	}

	private static function is_enabled($value) {
		return in_array(strtolower(trim((string) $value)), array('1', 'true', 'yes', 'on', 'ja'), true);
	}

	private static function player_radius($value) {
		$value = (int) preg_replace('/[^0-9-]/', '', (string) $value);
		if ($value < 0) {
			return 0;
		}
		if ($value > 48) {
			return 48;
		}
		return $value;
	}

	private static function player_classes($value) {
		$classes = array();
		foreach (preg_split('/\s+/', trim((string) $value)) as $class) {
			$clean = sanitize_html_class($class);
			if ($clean !== '') {
				$classes[] = $clean;
			}
		}
		return $classes;
	}

	private static function player_id($value) {
		$value = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $value);
		return is_string($value) ? $value : '';
	}

	private static function render_player(array $config) {
		$resolved = VG_Repository::resolve_video_source($config['source']);
		$video = $resolved['video'];
		$kind = ($video && isset($video['kind'])) ? $video['kind'] : 'iframe';
		$is_file = $video && $kind === 'file';
		$is_iframe = $video && !$is_file;
		$autoplay = $config['autoplay'];
		$muted = $config['muted'] || $autoplay;
		$poster = !empty($config['poster']) ? (string) $config['poster'] : '';
		$provider = ($video && isset($video['provider'])) ? $video['provider'] : '';
		$file_poster = $is_file && $poster !== '' && !$autoplay;
		$iframe_poster = $is_iframe && $provider === 'kontainer' && $poster !== '' && !$autoplay;

		$classes = array('vg-player');
		if ($is_file) {
			$classes[] = 'vg-player--file';
		} elseif ($is_iframe) {
			$classes[] = 'vg-player--iframe';
		} else {
			$classes[] = 'vg-player--empty';
		}
		$classes = array_merge($classes, $config['class']);

		$style = '--vg-radius:' . (int) $config['radius'] . 'px';
		if ($config['color'] !== '') {
			$style .= ';--vg-accent:' . $config['color'];
		}

		if ($config['source'] === '' && !empty($config['empty_message'])) {
			$message = $config['empty_message'];
		} elseif ($config['source'] === '') {
			$message = 'Lim inn en videolenke eller Kontainer-kode for å vise videoen.';
		} else {
			$message = 'Lenken ble ikke gjenkjent. Bruk YouTube, Vimeo, Kontainer eller en direkte lenke til en videofil.';
		}

		$player_id = $config['id'] !== '' ? $config['id'] : wp_unique_id('vg-player-');
		$label_id = $player_id . '-status';

		ob_start();
		?>
		<div
			<?php echo $config['id'] !== '' ? 'id="' . esc_attr($config['id']) . '" ' : ''; ?>
			class="<?php echo esc_attr(implode(' ', $classes)); ?>"
			style="<?php echo esc_attr($style); ?>"
		>
			<div class="vg-player__stage" style="--vg-stage-pad:<?php echo esc_attr($resolved['aspect_ratio']); ?>">
				<?php if ($is_file) : ?>
					<video
						class="vg-player__media"
						src="<?php echo esc_url($video['embed_url']); ?>"
						playsinline
						preload="auto"
						<?php echo $autoplay ? 'autoplay' : ''; ?>
						<?php echo $muted ? 'muted' : ''; ?>
						<?php echo $config['loop'] ? 'loop' : ''; ?>
					></video>
					<p class="vg-player__message" id="<?php echo esc_attr($label_id); ?>" hidden>Videoen kunne ikke lastes.</p>
					<?php echo self::render_player_bar(false); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo $file_poster ? self::render_poster_cover($poster) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php elseif ($is_iframe) : ?>
					<iframe
						class="vg-player__media"
						src="<?php echo esc_url($video['embed_url']); ?>"
						title="Video"
						allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
						allowfullscreen
						loading="lazy"
					></iframe>
					<?php echo $iframe_poster ? self::render_poster_cover($poster) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php else : ?>
					<p class="vg-player__message" id="<?php echo esc_attr($label_id); ?>"><?php echo esc_html($message); ?></p>
					<?php echo self::render_player_bar(true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function render_player_bar($idle) {
		$disabled = $idle ? ' disabled' : '';
		ob_start();
		?>
		<div class="vg-player__bar<?php echo $idle ? ' is-idle' : ''; ?>">
			<button type="button" class="vg-player__play" aria-label="Spill av"<?php echo $disabled; ?>>
				<?php echo VG_Icons::play(16, 'vg-player__icon vg-player__icon--play'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo VG_Icons::pause(16, 'vg-player__icon vg-player__icon--pause'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
			<span class="vg-player__time">0:00 / 0:00</span>
			<input class="vg-player__seek" type="range" min="0" max="1000" value="0" step="1" aria-label="Spol"<?php echo $disabled; ?>>
			<div class="vg-player__preview">
				<canvas class="vg-player__preview-frame" width="240" height="135"></canvas>
				<span class="vg-player__preview-time">0:00</span>
			</div>
			<div class="vg-player__volume">
				<button type="button" class="vg-player__mute" aria-label="Lyd av" aria-pressed="false"<?php echo $disabled; ?>>
					<?php echo VG_Icons::volume(18, 'vg-player__icon vg-player__icon--sound'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo VG_Icons::volume_low(18, 'vg-player__icon vg-player__icon--low', true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo VG_Icons::volume_off(18, 'vg-player__icon vg-player__icon--muted', true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
				<div class="vg-player__level-wrap">
					<input class="vg-player__level" type="range" min="0" max="100" value="100" step="1" orient="vertical" aria-label="Volum"<?php echo $disabled; ?>>
				</div>
			</div>
			<button type="button" class="vg-player__full" aria-label="Fullskjerm"<?php echo $disabled; ?>>
				<?php echo VG_Icons::maximize(18, 'vg-player__icon'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function render_video_player(array $item, $wrapper_class = 'vg-single__video') {
		$kind = isset($item['video']['kind']) ? $item['video']['kind'] : 'iframe';
		$provider = isset($item['video']['provider']) ? $item['video']['provider'] : '';
		$poster = !empty($item['thumbnail']) ? (string) $item['thumbnail'] : '';
		$file_poster = $kind === 'file' && $poster !== '';
		$iframe_poster = $kind !== 'file' && $provider === 'kontainer' && $poster !== '';
		ob_start();
		?>
		<div class="<?php echo esc_attr($wrapper_class); ?>">
			<div
				class="vg-single__video-inner"
				style="padding-top:<?php echo esc_attr($item['aspect_ratio']); ?>"
			>
				<?php if ($kind === 'file') : ?>
					<video
						src="<?php echo esc_url($item['video']['embed_url']); ?>"
						controls
						playsinline
						preload="auto"
					></video>
					<?php echo $file_poster ? self::render_poster_cover($poster) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php else : ?>
					<iframe
						src="<?php echo esc_url($item['video']['embed_url']); ?>"
						title="<?php echo esc_attr($item['title']); ?>"
						allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
						allowfullscreen
						loading="lazy"
					></iframe>
					<?php echo $iframe_poster ? self::render_poster_cover($poster) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function render_poster_cover($url) {
		ob_start();
		?>
		<button type="button" class="vg-player__poster" aria-label="Spill av">
			<img src="<?php echo esc_url($url); ?>" alt="">
			<span class="vg-player__play" aria-hidden="true">
				<?php echo VG_Icons::play(28, 'vg-player__icon vg-player__icon--play'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</span>
		</button>
		<?php
		return ob_get_clean();
	}
}
