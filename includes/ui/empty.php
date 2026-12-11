<?php
/* wpui empty@1.0.0 */
/**
 * Empty state.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Empty state. Children are the action slot.
 *
 * @param array $args     icon, title, description, class, attrs.
 * @param mixed $children Action HTML.
 * @return string
 */
function vgui_empty( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'icon'        => 'search',
			'title'       => '',
			'description' => '',
			'class'       => '',
			'attrs'       => array(),
		)
	);
	$attrs = array( 'class' => vgui_classes( 'vgui-empty', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	$html = '<div' . vgui_attrs( $attrs ) . '>';
	if ( '' !== (string) $a['icon'] ) {
		$html .= '<div class="vgui-empty__media" aria-hidden="true">' . vgui_icon( (string) $a['icon'], array( 'size' => 20 ) ) . '</div>';
	}
	if ( '' !== (string) $a['title'] ) {
		$html .= '<p class="vgui-empty__title">' . esc_html( (string) $a['title'] ) . '</p>';
	}
	if ( '' !== (string) $a['description'] ) {
		$html .= '<p class="vgui-empty__description">' . esc_html( (string) $a['description'] ) . '</p>';
	}
	$actions = vgui_render_children( $children );
	if ( '' !== $actions ) {
		$html .= '<div class="vgui-empty__content">' . $actions . '</div>';
	}
	$html .= '</div>';
	return $html;
}
