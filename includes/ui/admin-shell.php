<?php
/* wpui admin-shell@1.1.0 */
/**
 * Admin Shell block.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Starts the admin shell.
 *
 * @param array $args {
 *     @type string $title       Page title.
 *     @type string $description Page description.
 *     @type string $version     Version badge.
 *     @type array  $tabs        Array of array('id', 'label', 'badge').
 * }
 * @return string
 */
function vgui_admin_start( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'title'       => '',
			'description' => '',
			'version'     => '',
			'tabs'        => array(),
		)
	);

	$html  = '<div class="wrap vgui-admin">';
	$html .= '<div class="vgui-app" data-vgui="tabs">';

	$html .= '<header class="vgui-top">';
	$html .= vgui_page_header(
		array(
			'title'         => $a['title'],
			'description'   => $a['description'],
			'badge'         => $a['version'],
			'badge_variant' => 'secondary',
		)
	);
	$html .= '</header>';

	if ( ! empty( $a['tabs'] ) ) {
		$html .= '<nav class="vgui-nav vgui-tabs__list" role="tablist" aria-orientation="vertical">';
		foreach ( $a['tabs'] as $i => $tab ) {
			$selected = ( 0 === $i ) ? 'true' : 'false';
			$badge    = isset( $tab['badge'] ) && '' !== $tab['badge'] ? vgui_badge(
				array(
					'label'   => $tab['badge'],
					'variant' => 'secondary',
				)
			) : '';
			$html    .= '<button class="vgui-tabs__tab" role="tab" aria-selected="' . $selected . '" aria-controls="vgui-tab-' . esc_attr( $tab['id'] ) . '" id="vgui-tab-btn-' . esc_attr( $tab['id'] ) . '">';
			$html    .= esc_html( $tab['label'] ) . $badge;
			$html    .= '</button>';
		}
		$html .= '</nav>';
	}

	$html .= '<main class="vgui-main">';
	return $html;
}

/**
 * Ends the admin shell and prints the save bar and the toast region.
 *
 * @param array $save_bar Arguments for vgui_save_bar() (action, labels, …).
 * @return string
 */
function vgui_admin_end( array $save_bar = array() ) {
	$html  = '</main>';
	$html .= '</div>';
	$html .= vgui_save_bar( $save_bar );
	$html .= '</div>';
	return $html;
}

/**
 * Renders a tab panel.
 *
 * @param string $id    Tab id.
 * @param string $html  Panel content.
 * @param bool   $first Whether it's the first panel.
 * @return string
 */
function vgui_tab_panel( $id, $html, $first = false ) {
	$hidden = $first ? '' : ' hidden';
	return '<section class="vgui-tab vgui-tabs__panel" role="tabpanel" id="vgui-tab-' . esc_attr( $id ) . '" aria-labelledby="vgui-tab-btn-' . esc_attr( $id ) . '"' . $hidden . '>' . $html . '</section>';
}
