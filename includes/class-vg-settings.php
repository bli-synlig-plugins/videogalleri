<?php

if (!defined('ABSPATH')) exit;

class VG_Settings {

	const OPTION_PLAY_COLOR         = 'vg_play_color';
	const OPTION_SINGLE_BG          = 'vg_single_bg';
	const OPTION_MORE_BG            = 'vg_more_bg';
	const OPTION_PROJECT_BTN_COLOR  = 'vg_project_btn_color';
	const OPTION_PROJECT_BTN_SIZE   = 'vg_project_btn_size';
	const OPTION_PLAYER_RADIUS      = 'vg_player_radius';
	const OPTION_PLAYER_COLOR       = 'vg_player_color';

	const AJAX_ACTION = 'vg_save_settings';
	const PAGE_SLUG   = 'vg-innstillinger';

	public static function init() {
		add_action('admin_menu', array(__CLASS__, 'register_page'));
		add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
		self::register_ajax();
	}

	public static function register_page() {
		add_submenu_page(
			'edit.php?post_type=' . VG_POST_TYPE,
			'Innstillinger',
			'Innstillinger',
			'manage_options',
			self::PAGE_SLUG,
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

	public static function is_settings_screen($hook) {
		return $hook === VG_POST_TYPE . '_page_' . self::PAGE_SLUG;
	}

	/**
	 * kodekassa-ui (prefiks vgui) laster tokens, komponent-CSS og JS fra
	 * includes/ui/ui.manifest.json, bare på innstillingssiden.
	 */
	public static function enqueue_assets($hook) {
		vgui_enqueue_assets(self::is_settings_screen($hook));
	}

	/**
	 * Lagring fra lagringslinjen. vgui_ajax_register sjekker nonce (_ajax_nonce)
	 * og manage_options, og sender bare de kjente nøklene videre. Den endelige
	 * saniteringen er den samme som før (sanitize_settings).
	 */
	public static function register_ajax() {
		$schema = array();
		foreach (array_keys(self::export_defaults()) as $key) {
			$schema[$key] = 'text';
		}

		vgui_ajax_register(array(
			'action'     => self::AJAX_ACTION,
			'capability' => 'manage_options',
			'sanitize'   => $schema,
			'callback'   => array(__CLASS__, 'save_from_ajax'),
			'messages'   => array(
				'forbidden' => 'Du har ikke tilgang til å endre innstillingene.',
				'failed'    => 'Kunne ikke lagre innstillingene. Prøv igjen.',
			),
		));
	}

	public static function save_from_ajax(array $data) {
		// Felt som mangler i forespørselen beholder lagret verdi.
		$clean = self::sanitize_settings(array_merge(self::export_settings(), $data));
		foreach ($clean as $key => $value) {
			update_option($key, $value);
		}

		return array(
			'settings' => self::export_settings(),
			'message'  => 'Endringene er lagret',
		);
	}

	private static function export_defaults() {
		return array(
			self::OPTION_PLAY_COLOR        => '',
			self::OPTION_SINGLE_BG         => '',
			self::OPTION_MORE_BG           => '',
			self::OPTION_PROJECT_BTN_COLOR => 'primary',
			self::OPTION_PROJECT_BTN_SIZE  => '',
			self::OPTION_PLAYER_RADIUS     => '16',
			self::OPTION_PLAYER_COLOR      => '',
		);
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
		$defaults = self::export_defaults();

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

	public static function render_page() {
		if (!current_user_can('manage_options')) {
			wp_die('Ingen tilgang');
		}

		$opts = self::export_settings();

		vgui_e(vgui_admin_start(array(
			'title'       => 'Innstillinger',
			'description' => 'Globale visningsvalg for videogalleri og videoundersider. Endringer gjelder på tvers av nettstedet.',
			'version'     => 'v' . VG_VERSION,
			'tabs_label'  => 'Innstillinger',
			'tabs'        => array(
				array('id' => 'slider', 'label' => 'Slider'),
				array('id' => 'sider', 'label' => 'Videosider'),
				array('id' => 'flere', 'label' => 'Se flere videoer'),
				array('id' => 'koder', 'label' => 'Shortcodes'),
			),
		)));

		vgui_e(vgui_tab_panel('slider', self::card(
			'Slider',
			'Utseende på videokortene i den horisontale slideren.',
			self::color_field(
				$opts,
				self::OPTION_PLAY_COLOR,
				'Play-ikon – bakgrunn',
				'Bakgrunnsfargen på play-sirkelen. Ikonet er alltid hvitt. Tom bruker standard, semi-transparent hvit.'
			)
		), true));

		$sider  = self::color_field(
			$opts,
			self::OPTION_SINGLE_BG,
			'Sidebakgrunn',
			'Bakgrunnsfarge på hovedinnholdet. Tom arver fra temaet.'
		);
		$sider .= vgui_field(
			array(
				'label'       => 'Avrunding på spiller',
				'description' => 'Hjørneradius på videospilleren. 0–48 piksler.',
				'orientation' => 'horizontal',
			),
			vgui_slider(array(
				'id'         => self::OPTION_PLAYER_RADIUS,
				'value'      => $opts[self::OPTION_PLAYER_RADIUS],
				'min'        => '0',
				'max'        => '48',
				'step'       => '1',
				'suffix'     => ' px',
				'data_field' => self::OPTION_PLAYER_RADIUS,
			))
		);
		$sider .= self::color_field(
			$opts,
			self::OPTION_PLAYER_COLOR,
			'Kontrollfarge',
			'Farge på avspillingsknapp, fremdrift og spolepunkt. Gjelder videofiler. Tom bruker standard.'
		);
		$sider .= self::select_field(
			$opts,
			self::OPTION_PROJECT_BTN_COLOR,
			'Lenkeknapp – farge',
			'Bruker Flatsome sine knappefarger.',
			self::get_button_colors()
		);
		$sider .= self::select_field(
			$opts,
			self::OPTION_PROJECT_BTN_SIZE,
			'Lenkeknapp – størrelse',
			'Samme størrelser som Flatsome-knapper.',
			self::get_button_sizes()
		);
		vgui_e(vgui_tab_panel('sider', self::card(
			'Videosider',
			'Utseende på enkeltsider for hver video (/video/…).',
			$sider
		)));

		vgui_e(vgui_tab_panel('flere', self::card(
			'Seksjonen «Se flere videoer»',
			'Utseende på slideren nederst på videoundersider.',
			self::color_field(
				$opts,
				self::OPTION_MORE_BG,
				'Seksjonsbakgrunn',
				'Bakgrunnsfarge bak «Se flere videoer». Tom arver fra temaet.'
			)
		)));

		$codes = array(
			array(
				'Videogalleri',
				'Horisontal slider med publiserte videoer. prosjekt_id="123" filtrerer på koblet innhold.',
				'[videogalleri]',
			),
			array(
				'Koblet video',
				'Videoen som er koblet til gjeldende side. Valgfritt: tittel="ja", info="ja", lenke="ja", video_id="456".',
				'[videogalleri_video]',
			),
			array(
				'Videospiller',
				'Samme spiller for en egendefinert lenke eller video knyttet til siden. kildetype="koblet" bruker første video knyttet til siden. video_id="456" velger en av videoene knyttet til siden.',
				'[videogalleri_spiller]',
			),
		);
		$rows = '';
		foreach ($codes as $code) {
			$rows .= vgui_field(
				array(
					'label'       => $code[0],
					'description' => $code[1],
					'orientation' => 'horizontal',
				),
				vgui_code(array('text' => $code[2]))
			);
		}
		vgui_e(vgui_tab_panel('koder', self::card(
			'Shortcodes',
			'Bruk disse i innhold, UX Builder eller widgets.',
			$rows
		)));

		vgui_e(vgui_admin_end(array(
			'action' => self::AJAX_ACTION,
		)));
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

	private static function color_field(array $opts, $key, $label, $description) {
		return vgui_field(
			array(
				'label'       => $label,
				'description' => $description,
				'orientation' => 'horizontal',
			),
			vgui_color_input(array(
				'id'         => $key,
				'value'      => $opts[$key],
				'data_field' => $key,
			))
		);
	}

	private static function select_field(array $opts, $key, $label, $description, array $choices) {
		$options = array();
		foreach ($choices as $value => $text) {
			$options[] = array('value' => (string) $value, 'label' => $text);
		}

		return vgui_field(
			array(
				'label'       => $label,
				'description' => $description,
				'orientation' => 'horizontal',
			),
			vgui_select(array(
				'id'         => $key,
				'value'      => $opts[$key],
				'data_field' => $key,
				'options'    => $options,
			))
		);
	}
}
