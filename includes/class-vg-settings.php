<?php

if (!defined('ABSPATH')) exit;

foreach (array(
	'core.php',
	'icon.php',
	'label.php',
	'badge.php',
	'button.php',
	'input.php',
	'card.php',
	'field.php',
	'select.php',
	'slider.php',
	'tabs.php',
	'typography.php',
	'alert.php',
	'dialog.php',
) as $vg_ui_file) {
	require_once VG_PLUGIN_DIR . 'includes/ui/' . $vg_ui_file;
}
unset($vg_ui_file);

class VG_Settings {

	const OPTION_PLAY_COLOR         = 'vg_play_color';
	const OPTION_SINGLE_BG          = 'vg_single_bg';
	const OPTION_MORE_BG            = 'vg_more_bg';
	const OPTION_PROJECT_BTN_COLOR  = 'vg_project_btn_color';
	const OPTION_PROJECT_BTN_SIZE   = 'vg_project_btn_size';
	const OPTION_PLAYER_RADIUS      = 'vg_player_radius';
	const OPTION_PLAYER_COLOR       = 'vg_player_color';

	public static function init() {
		add_action('admin_menu', array(__CLASS__, 'register_page'));
		add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
		add_action('wp_ajax_vg_save_settings', array(__CLASS__, 'ajax_save'));
	}

	public static function register_page() {
		add_submenu_page(
			'edit.php?post_type=' . VG_POST_TYPE,
			'Innstillinger',
			'Innstillinger',
			'manage_options',
			'vg-innstillinger',
			array(__CLASS__, 'render_page')
		);
	}

	public static function get_button_colors() {
		return array(
			'primary'   => 'Primær',
			'secondary' => 'Sekundær',
		);
	}

	public static function get_button_sizes() {
		return array(
			''        => 'Normal',
			'small'   => 'Small',
			'large'   => 'Large',
			'larger'  => 'Larger',
			'xlarge'  => 'X-Large',
		);
	}

	public static function enqueue_assets($hook) {
		if ($hook !== VG_POST_TYPE . '_page_vg-innstillinger') {
			return;
		}

		vg_enqueue_assets(true);

		wp_enqueue_style('wp-color-picker');
		wp_enqueue_style(
			'vg-admin-settings-ui',
			VG_PLUGIN_URL . 'assets/admin-settings-ui.css',
			array('wp-color-picker'),
			VG_VERSION
		);
		wp_enqueue_script(
			'vg-settings',
			VG_PLUGIN_URL . 'assets/admin-settings.js',
			array('jquery', 'wp-color-picker', 'vg-dialog'),
			VG_VERSION,
			true
		);
		wp_localize_script('vg-settings', 'vgSettings', array(
			'settings' => self::export_settings(),
			'ajaxUrl'  => admin_url('admin-ajax.php'),
			'nonce'    => wp_create_nonce('vg_save_settings'),
			'i18n'     => array(
				'saved' => 'Endringene er lagret',
				'error' => 'Kunne ikke lagre innstillingene. Prøv igjen.',
				'saving' => 'Lagrer…',
				'save'  => 'Lagre endringer',
			),
		));
	}

	public static function ajax_save() {
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'Ingen tilgang.'), 403);
		}

		check_ajax_referer('vg_save_settings', 'nonce');

		$raw = isset($_POST['settings']) ? wp_unslash($_POST['settings']) : '';
		if (is_string($raw)) {
			$decoded = json_decode($raw, true);
			$raw = is_array($decoded) ? $decoded : array();
		}
		if (!is_array($raw)) {
			$raw = array();
		}

		$clean = self::sanitize_settings($raw);
		foreach ($clean as $key => $value) {
			update_option($key, $value);
		}

		wp_send_json_success(array(
			'settings' => self::export_settings(),
			'message'  => 'Endringene er lagret',
		));
	}

	public static function sanitize_settings(array $raw) {
		return array(
			self::OPTION_PLAY_COLOR        => self::sanitize_color(isset($raw[self::OPTION_PLAY_COLOR]) ? $raw[self::OPTION_PLAY_COLOR] : ''),
			self::OPTION_SINGLE_BG         => self::sanitize_color(isset($raw[self::OPTION_SINGLE_BG]) ? $raw[self::OPTION_SINGLE_BG] : ''),
			self::OPTION_MORE_BG           => self::sanitize_color(isset($raw[self::OPTION_MORE_BG]) ? $raw[self::OPTION_MORE_BG] : ''),
			self::OPTION_PROJECT_BTN_COLOR => self::sanitize_button_color(isset($raw[self::OPTION_PROJECT_BTN_COLOR]) ? $raw[self::OPTION_PROJECT_BTN_COLOR] : ''),
			self::OPTION_PROJECT_BTN_SIZE  => self::sanitize_button_size(isset($raw[self::OPTION_PROJECT_BTN_SIZE]) ? $raw[self::OPTION_PROJECT_BTN_SIZE] : ''),
			self::OPTION_PLAYER_RADIUS     => self::sanitize_player_radius(isset($raw[self::OPTION_PLAYER_RADIUS]) ? $raw[self::OPTION_PLAYER_RADIUS] : ''),
			self::OPTION_PLAYER_COLOR      => self::sanitize_color(isset($raw[self::OPTION_PLAYER_COLOR]) ? $raw[self::OPTION_PLAYER_COLOR] : ''),
		);
	}

	public static function export_settings() {
		return array(
			self::OPTION_PLAY_COLOR        => self::get(self::OPTION_PLAY_COLOR),
			self::OPTION_SINGLE_BG         => self::get(self::OPTION_SINGLE_BG),
			self::OPTION_MORE_BG           => self::get(self::OPTION_MORE_BG),
			self::OPTION_PROJECT_BTN_COLOR => self::get(self::OPTION_PROJECT_BTN_COLOR),
			self::OPTION_PROJECT_BTN_SIZE  => self::get(self::OPTION_PROJECT_BTN_SIZE),
			self::OPTION_PLAYER_RADIUS     => (string) self::get_player_radius(),
			self::OPTION_PLAYER_COLOR      => self::get(self::OPTION_PLAYER_COLOR),
		);
	}

	public static function sanitize_color($value) {
		$value = trim((string) $value);
		if ($value === '') {
			return '';
		}

		if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value)) {
			return $value;
		}

		if (preg_match('/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*(0|1|0?\.\d+)\s*)?\)$/', $value)) {
			return $value;
		}

		return '';
	}

	public static function sanitize_button_color($value) {
		$value = sanitize_key((string) $value);
		$allowed = self::get_button_colors();
		return array_key_exists($value, $allowed) ? $value : 'primary';
	}

	public static function sanitize_button_size($value) {
		$value = sanitize_key((string) $value);
		$allowed = self::get_button_sizes();
		return array_key_exists($value, $allowed) ? $value : '';
	}

	public static function sanitize_player_radius($value) {
		$value = (int) preg_replace('/[^0-9-]/', '', (string) $value);
		if ($value < 0) {
			return 0;
		}
		if ($value > 48) {
			return 48;
		}
		return $value;
	}

	public static function get_player_radius() {
		$stored = get_option(self::OPTION_PLAYER_RADIUS, null);
		if ($stored === null || $stored === false || $stored === '') {
			return 16;
		}
		return self::sanitize_player_radius($stored);
	}

	public static function get($key) {
		$defaults = array(
			self::OPTION_PLAY_COLOR        => '',
			self::OPTION_SINGLE_BG         => '',
			self::OPTION_MORE_BG           => '',
			self::OPTION_PROJECT_BTN_COLOR => 'primary',
			self::OPTION_PROJECT_BTN_SIZE  => '',
			self::OPTION_PLAYER_RADIUS     => '16',
			self::OPTION_PLAYER_COLOR      => '',
		);

		if (!array_key_exists($key, $defaults)) {
			return '';
		}

		$value = get_option($key, $defaults[$key]);
		if (is_int($value) || is_float($value)) {
			return (string) $value;
		}
		return is_string($value) ? $value : $defaults[$key];
	}

	public static function get_project_button_classes() {
		$classes = array(
			'button',
			self::get(self::OPTION_PROJECT_BTN_COLOR),
			'vg-single__project-link',
		);

		$size = self::get(self::OPTION_PROJECT_BTN_SIZE);
		if ($size !== '') {
			$classes[] = 'is-' . $size;
		}

		return implode(' ', $classes);
	}

	public static function build_inline_style() {
		$vars = array();

		$play = self::get(self::OPTION_PLAY_COLOR);
		if ($play !== '') {
			$vars['--vg-play-color'] = $play;
		}

		$single_bg = self::get(self::OPTION_SINGLE_BG);
		if ($single_bg !== '') {
			$vars['--vg-single-bg'] = $single_bg;
		}

		$more_bg = self::get(self::OPTION_MORE_BG);
		if ($more_bg !== '') {
			$vars['--vg-more-bg'] = $more_bg;
		}

		if (empty($vars)) {
			return '';
		}

		$parts = array();
		foreach ($vars as $key => $value) {
			$parts[] = $key . ':' . $value;
		}

		return implode(';', $parts) . ';';
	}

	private static function options_for_select(array $map) {
		$options = array();
		foreach ($map as $value => $label) {
			$options[] = array(
				'value' => (string) $value,
				'label' => (string) $label,
			);
		}
		return $options;
	}

	private static function color_field($id, $option, $label, $description, $value) {
		return vg_field(
			array(
				'label'       => $label,
				'description' => $description,
				'orientation' => 'horizontal',
				'id'          => $id,
			),
			vg_input(
				array(
					'id'         => $id,
					'class'      => 'vg-color-field',
					'data_field' => $option,
					'value'      => $value,
					'attrs'      => array(
						'data-default-color' => '',
					),
				)
			)
		);
	}

	private static function shortcode_field($label, $description, $code) {
		return vg_field(
			array(
				'label'       => $label,
				'description' => $description,
				'orientation' => 'horizontal',
			),
			vg_code(array('text' => $code))
		);
	}

	private static function card($title, $description, $fields) {
		return vg_card(
			array(),
			vg_card_header(
				array(
					'title'       => $title,
					'description' => $description,
				)
			) . vg_card_content(array(), $fields)
		);
	}

	public static function render_page() {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html('Ingen tilgang'));
		}

		$opts = self::export_settings();

		$slider = self::card(
			'Slider',
			'Utseende på videokortene i den horisontale slideren.',
			self::color_field(
				'vg_play_color',
				self::OPTION_PLAY_COLOR,
				'Play-ikon – bakgrunn',
				'Bakgrunnsfargen på play-sirkelen. Ikonet er alltid hvitt. Tom bruker standard, semi-transparent hvit.',
				$opts[self::OPTION_PLAY_COLOR]
			)
		);

		$sider = self::card(
			'Videosider',
			'Utseende på enkeltsider for hver video (/video/…).',
			self::color_field(
				'vg_single_bg',
				self::OPTION_SINGLE_BG,
				'Sidebakgrunn',
				'Bakgrunnsfarge på hovedinnholdet. Tom arver fra temaet.',
				$opts[self::OPTION_SINGLE_BG]
			) . vg_field(
				array(
					'label'       => 'Avrunding på spiller',
					'description' => 'Hjørneradius på videospilleren. 0–48 piksler.',
					'orientation' => 'horizontal',
					'id'          => 'vg_player_radius',
				),
				vg_slider(
					array(
						'id'         => 'vg_player_radius',
						'min'        => '0',
						'max'        => '48',
						'step'       => '1',
						'suffix'     => ' px',
						'value'      => (string) $opts[self::OPTION_PLAYER_RADIUS],
						'data_field' => self::OPTION_PLAYER_RADIUS,
						'label'      => 'Avrunding på spiller',
					)
				)
			) . self::color_field(
				'vg_player_color',
				self::OPTION_PLAYER_COLOR,
				'Kontrollfarge',
				'Farge på avspillingsknapp, fremdrift og spolepunkt. Gjelder videofiler. Tom bruker standard.',
				$opts[self::OPTION_PLAYER_COLOR]
			) . vg_field(
				array(
					'label'       => 'Lenkeknapp – farge',
					'description' => 'Bruker Flatsome sine knappefarger.',
					'orientation' => 'horizontal',
					'id'          => 'vg_project_btn_color',
				),
				vg_select(
					array(
						'id'         => 'vg_project_btn_color',
						'value'      => $opts[self::OPTION_PROJECT_BTN_COLOR],
						'data_field' => self::OPTION_PROJECT_BTN_COLOR,
						'options'    => self::options_for_select(self::get_button_colors()),
					)
				)
			) . vg_field(
				array(
					'label'       => 'Lenkeknapp – størrelse',
					'description' => 'Samme størrelser som Flatsome-knapper.',
					'orientation' => 'horizontal',
					'id'          => 'vg_project_btn_size',
				),
				vg_select(
					array(
						'id'         => 'vg_project_btn_size',
						'value'      => $opts[self::OPTION_PROJECT_BTN_SIZE],
						'data_field' => self::OPTION_PROJECT_BTN_SIZE,
						'options'    => self::options_for_select(self::get_button_sizes()),
					)
				)
			)
		);

		$flere = self::card(
			'Seksjonen «Se flere videoer»',
			'Utseende på slideren nederst på videoundersider.',
			self::color_field(
				'vg_more_bg',
				self::OPTION_MORE_BG,
				'Seksjonsbakgrunn',
				'Bakgrunnsfarge bak «Se flere videoer». Tom arver fra temaet.',
				$opts[self::OPTION_MORE_BG]
			)
		);

		$koder = self::card(
			'Shortcodes',
			'Bruk disse i innhold, UX Builder eller widgets.',
			self::shortcode_field(
				'Videogalleri',
				'Horisontal slider med publiserte videoer. prosjekt_id="123" filtrerer på koblet innhold.',
				'[videogalleri]'
			) . self::shortcode_field(
				'Koblet video',
				'Videoen som er koblet til gjeldende side. Valgfritt: tittel="ja", info="ja", lenke="ja", video_id="456".',
				'[videogalleri_video]'
			) . self::shortcode_field(
				'Videospiller',
				'Samme spiller for en egendefinert lenke eller video knyttet til siden. kildetype="koblet" bruker første video knyttet til siden. video_id="456" velger en av videoene knyttet til siden.',
				'[videogalleri_spiller]'
			)
		);

		$html = '<div class="vg-app vg-settings">';
		$html .= vg_page_header(
			array(
				'title'       => 'Innstillinger',
				'description' => 'Globale visningsvalg for videogalleri og videoundersider. Endringer gjelder på tvers av nettstedet.',
			),
			vg_badge(
				array(
					'label'   => 'v' . VG_VERSION,
					'variant' => 'secondary',
				)
			)
		);
		$html .= '<div class="vg-settings-toast" id="vg-settings-toast">';
		$html .= vg_alert(
			array(
				'variant' => 'success',
				'title'   => 'Endringene er lagret',
				'attrs'   => array(
					'id'     => 'vg-toast',
					'hidden' => 'hidden',
				),
			)
		);
		$html .= vg_alert(
			array(
				'variant' => 'destructive',
				'title'   => 'Kunne ikke lagre innstillingene. Prøv igjen.',
				'attrs'   => array(
					'id'     => 'vg-toast-error',
					'hidden' => 'hidden',
				),
			)
		);
		$html .= '</div>';
		$html .= vg_tabs(
			array(
				'label'  => 'Innstillinger',
				'active' => 'slider',
				'tabs'   => array(
					array(
						'id'      => 'slider',
						'label'   => 'Slider',
						'content' => $slider,
					),
					array(
						'id'      => 'sider',
						'label'   => 'Videosider',
						'content' => $sider,
					),
					array(
						'id'      => 'flere',
						'label'   => 'Se flere videoer',
						'content' => $flere,
					),
					array(
						'id'      => 'koder',
						'label'   => 'Shortcodes',
						'content' => $koder,
					),
				),
			)
		);
		$html .= '</div>';

		$html .= '<div class="vg-settings-save" id="vg-save" role="region" aria-label="Ulagrede endringer">';
		$html .= '<span class="vg-settings-save__label">Du har ulagrede endringer</span>';
		$html .= vg_dialog(
			array(
				'id'            => 'vg-reset-dialog',
				'title'         => 'Tilbakestille endringene?',
				'description'   => 'Ulagrede endringer forkastes. Lagrede innstillinger blir stående.',
				'trigger_label' => 'Tilbakestill',
				'confirm_label' => 'Tilbakestill',
				'cancel_label'  => 'Avbryt',
			)
		);
		$html .= vg_button(
			array(
				'label'   => 'Lagre endringer',
				'variant' => 'primary',
				'attrs'   => array(
					'id' => 'vg-sv',
				),
			)
		);
		$html .= '</div>';

		echo '<div class="wrap vg-admin">';
		vg_e($html);
		echo '</div>';
	}
}
