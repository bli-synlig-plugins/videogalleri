<?php
/* wpui icon@1.4.0 */
/**
 * Lucide icon subset.
 *
 * Icons from Lucide 0.468.0 (ISC). Portions derive from Feather (MIT).
 * See the license block below. Do not add icons by fetching them at runtime.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inner SVG for the bundled Lucide subset, keyed by icon name.
 *
 * Tags are paired (not self-closing) so wp_kses output stays stable on WordPress 6.0.
 *
 * @return array<string,string>
 */
function vgui_icon_paths() {
	return array(
		'arrow-down'       => '<path d="M12 5v14"></path><path d="m19 12-7 7-7-7"></path>',
		'arrow-up'         => '<path d="m5 12 7-7 7 7"></path><path d="M12 19V5"></path>',
		'book-open'        => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>',
		'bookmark'         => '<path d="m19 21-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>',
		'building-2'       => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"></path><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"></path><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"></path><path d="M10 6h4"></path><path d="M10 10h4"></path><path d="M10 14h4"></path><path d="M10 18h4"></path>',
		'check'            => '<path d="M20 6 9 17l-5-5"></path>',
		'chevron-down'     => '<path d="m6 9 6 6 6-6"></path>',
		'chevron-left'     => '<path d="m15 18-6-6 6-6"></path>',
		'chevron-right'    => '<path d="m9 18 6-6-6-6"></path>',
		'chevron-up'       => '<path d="m18 15-6-6-6 6"></path>',
		'chevrons-up-down' => '<path d="m7 15 5 5 5-5"></path><path d="m7 9 5-5 5 5"></path>',
		'circle-alert'     => '<circle cx="12" cy="12" r="10"></circle><line x1="12" x2="12" y1="8" y2="12"></line><line x1="12" x2="12.01" y1="16" y2="16"></line>',
		'circle-check'     => '<circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path>',
		'columns-3'        => '<path d="M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"></path><path d="M9 3v18"></path><path d="M15 3v18"></path>',
		'download'         => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><path d="m7 10 5 5 5-5"></path><path d="M12 15V3"></path>',
		'ellipsis'         => '<circle cx="12" cy="12" r="1"></circle><circle cx="19" cy="12" r="1"></circle><circle cx="5" cy="12" r="1"></circle>',
		'funnel'           => '<path d="M10 20a1 1 0 0 0 .553.895l2 1A1 1 0 0 0 14 21v-7a2 2 0 0 1 .517-1.341L21.74 4.67A1 1 0 0 0 21 3H3a1 1 0 0 0-.742 1.67l7.225 7.989A2 2 0 0 1 10 14z"></path>',
		'globe'            => '<circle cx="12" cy="12" r="10"></circle><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"></path><path d="M2 12h20"></path>',
		'graduation-cap'   => '<path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"></path><path d="M22 10v6"></path><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"></path>',
		'grip'             => '<circle cx="12" cy="12" r="1"></circle><circle cx="19" cy="12" r="1"></circle><circle cx="5" cy="12" r="1"></circle><circle cx="12" cy="5" r="1"></circle><circle cx="19" cy="5" r="1"></circle><circle cx="5" cy="5" r="1"></circle><circle cx="12" cy="19" r="1"></circle><circle cx="19" cy="19" r="1"></circle><circle cx="5" cy="19" r="1"></circle>',
		'grip-vertical'    => '<circle cx="9" cy="12" r="1"></circle><circle cx="9" cy="5" r="1"></circle><circle cx="9" cy="19" r="1"></circle><circle cx="15" cy="12" r="1"></circle><circle cx="15" cy="5" r="1"></circle><circle cx="15" cy="19" r="1"></circle>',
		'image'            => '<path d="M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"></path><circle cx="9" cy="9" r="2"></circle><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"></path>',
		'info'             => '<circle cx="12" cy="12" r="10"></circle><path d="M12 16v-4"></path><path d="M12 8h.01"></path>',
		'link'             => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>',
		'loader-circle'    => '<path d="M21 12a9 9 0 1 1-6.219-8.56"></path>',
		'mail'             => '<path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"></path><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>',
		'plus'             => '<path d="M5 12h14"></path><path d="M12 5v14"></path>',
		'search'           => '<circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path>',
		'settings'         => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"></path><circle cx="12" cy="12" r="3"></circle>',
		'trash-2'          => '<path d="M3 6h18"></path><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path><line x1="10" x2="10" y1="11" y2="17"></line><line x1="14" x2="14" y1="11" y2="17"></line>',
		'video'            => '<path d="m16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5"></path><path d="M4 6h10a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2z"></path>',
		'x'                => '<path d="M18 6 6 18"></path><path d="m6 6 12 12"></path>',
	);
}

/**
 * Inline Lucide icon.
 *
 * @param string $name Icon name.
 * @param array  $args {
 *     @type int    $size  Pixel size. Default 16.
 *     @type string $class Extra class.
 *     @type string $label Accessible name. Empty icons are aria-hidden.
 * }
 * @return string
 */
function vgui_icon( $name, array $args = array() ) {
	$paths = vgui_icon_paths();
	$name = is_string( $name ) ? $name : '';
	if ( ! isset( $paths[ $name ] ) ) {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Ukjent ikon.', 'videogalleri' ), '1.0.0' );
		return '';
	}

	$args = wp_parse_args(
		$args,
		array(
			'size'  => 16,
			'class' => '',
			'label' => '',
		)
	);

	$size = (int) $args['size'];
	if ( $size < 8 || $size > 64 ) {
		$size = 16;
	}

	$label = is_string( $args['label'] ) ? $args['label'] : '';
	$attrs = array(
		'class'            => vgui_classes( 'vgui-icon', $args['class'] ),
		'xmlns'            => 'http://www.w3.org/2000/svg',
		'width'            => (string) $size,
		'height'           => (string) $size,
		'viewbox'          => '0 0 24 24',
		'fill'             => 'none',
		'stroke'           => 'currentColor',
		'stroke-width'     => '2',
		'stroke-linecap'   => 'round',
		'stroke-linejoin'  => 'round',
		'focusable'        => 'false',
	);

	if ( '' === $label ) {
		$attrs['aria-hidden'] = 'true';
	} else {
		$attrs['role'] = 'img';
		$attrs['aria-label'] = $label;
	}

	return '<svg' . vgui_attrs( $attrs ) . '>' . $paths[ $name ] . '</svg>';
}
