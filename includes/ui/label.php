<?php
/* wpui label@1.0.0 */
/**
 * Label.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Form label.
 *
 * @param array $args {
 *     @type string $label    Visible text.
 *     @type string $for      id of the control.
 *     @type bool   $required Shows a required marker.
 *     @type string $class    Extra class.
 *     @type array  $attrs    Extra attributes.
 * }
 * @return string
 */
function vgui_label( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'    => '',
			'for'      => '',
			'required' => false,
			'class'    => '',
			'attrs'    => array(),
		)
	);

	$attrs = array( 'class' => vgui_classes( 'vgui-label', $a['class'] ) );
	if ( '' !== (string) $a['for'] ) {
		$attrs['for'] = (string) $a['for'];
	}
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	$html = esc_html( (string) $a['label'] );
	if ( $a['required'] ) {
		$html .= '<span class="vgui-label__required" aria-hidden="true">*</span>';
		$html .= '<span class="vgui-sr-only"> ' . esc_html__( '(påkrevd)', 'videogalleri' ) . '</span>';
	}

	return '<label' . vgui_attrs( $attrs ) . '>' . $html . '</label>';
}
