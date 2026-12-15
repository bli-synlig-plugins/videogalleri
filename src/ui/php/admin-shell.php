<?php
/* wpui admin-shell@1.3.0 */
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
 *     @type string $tabs_label  Accessible name of the tab list. Default «Seksjoner».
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
			'tabs_label'  => __( 'Seksjoner', 'videogalleri' ),
		)
	);

	// Without tabs there is no nav column: the main area takes the full width.
	$app   = empty( $a['tabs'] ) ? 'vgui-app vgui-app--single' : 'vgui-app';
	$html  = '<div class="wrap vgui-admin">';
	$html .= '<div class="' . $app . '" data-vgui="tabs">';

	// vgui_page_header() renders its own <header>, so the wrapper is a plain div.
	$html .= '<div class="vgui-top">';
	$html .= vgui_page_header(
		array(
			'title'         => $a['title'],
			'description'   => $a['description'],
			'badge'         => $a['version'],
			'badge_variant' => 'secondary',
		)
	);
	$html .= '</div>';

	if ( ! empty( $a['tabs'] ) ) {
		$html .= '<div' . vgui_attrs(
			array(
				'class'            => 'vgui-nav vgui-tabs__list',
				'role'             => 'tablist',
				'aria-orientation' => 'vertical',
				'aria-label'       => (string) $a['tabs_label'],
			)
		) . '>';
		foreach ( array_values( $a['tabs'] ) as $i => $tab ) {
			$id    = isset( $tab['id'] ) ? preg_replace( '/[^a-z0-9_-]/', '', (string) $tab['id'] ) : '';
			$on    = 0 === $i;
			$badge = isset( $tab['badge'] ) && '' !== $tab['badge'] ? vgui_badge(
				array(
					'label'   => $tab['badge'],
					'variant' => 'secondary',
				)
			) : '';
			// Roving tabindex from the start: only the selected tab is in the Tab order, even before JS runs.
			$html .= '<button' . vgui_attrs(
				array(
					'class'         => 'vgui-tabs__tab',
					'type'          => 'button',
					'role'          => 'tab',
					'id'            => 'vgui-tab-btn-' . $id,
					'aria-controls' => 'vgui-tab-' . $id,
					'aria-selected' => $on ? 'true' : 'false',
					'tabindex'      => $on ? '0' : '-1',
				)
			) . '>';
			$html .= esc_html( isset( $tab['label'] ) ? (string) $tab['label'] : $id ) . $badge;
			$html .= '</button>';
		}
		$html .= '</div>';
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
	$id     = preg_replace( '/[^a-z0-9_-]/', '', (string) $id );
	$hidden = $first ? '' : ' hidden';
	return '<section class="vgui-tab vgui-tabs__panel" role="tabpanel" id="vgui-tab-' . esc_attr( $id ) . '" aria-labelledby="vgui-tab-btn-' . esc_attr( $id ) . '"' . $hidden . '>' . $html . '</section>';
}
