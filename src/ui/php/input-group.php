<?php
/* wpui input-group@1.1.0 */
/**
 * Input group.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prefix, control, and suffix. The control is the children slot.
 *
 * @param array $args     prefix, suffix, icon, class, attrs.
 * @param mixed $children Control HTML.
 * @return string
 */
function vgui_input_group( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'prefix' => '',
			'suffix' => '',
			'icon'   => '',
			'class'  => '',
			'attrs'  => array(),
		)
	);

	$attrs = array( 'class' => vgui_classes( 'vgui-input-group', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	$html = '<div' . vgui_attrs( $attrs ) . '>';
	if ( '' !== (string) $a['icon'] ) {
		$html .= '<span class="vgui-input-group__addon" aria-hidden="true">' . vgui_icon( (string) $a['icon'], array( 'size' => 16 ) ) . '</span>';
	}
	if ( '' !== (string) $a['prefix'] ) {
		$html .= '<span class="vgui-input-group__addon">' . esc_html( (string) $a['prefix'] ) . '</span>';
	}
	$html .= vgui_render_children( $children );
	if ( '' !== (string) $a['suffix'] ) {
		$html .= '<span class="vgui-input-group__addon">' . esc_html( (string) $a['suffix'] ) . '</span>';
	}
	$html .= '</div>';
	return $html;
}
