<?php
/* wpui button-group@1.0.2 */
/**
 * Button group.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Joined buttons. Children are already escaped button HTML.
 *
 * @param array $args     label, class, attrs.
 * @param mixed $children Button HTML.
 * @return string
 */
function vgui_button_group( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'label' => '',
			'class' => '',
			'attrs' => array(),
		)
	);
	$attrs = array(
		'class' => vgui_classes( 'vgui-btn-group', $a['class'] ),
		'role'  => 'group',
	);
	if ( '' !== (string) $a['label'] ) {
		$attrs['aria-label'] = (string) $a['label'];
	}
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . vgui_attrs( $attrs ) . '>' . vgui_render_children( $children ) . '</div>';
}
