<?php
/* wpui color-input@1.0.1 */
/**
 * Color Input component.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function vgui_color_input( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'value'      => '#000000',
			'name'       => '',
			'id'         => '',
			'data_field' => '',
			'disabled'   => false,
			'required'   => false,
			'attrs'      => array(),
		)
	);

	if ( '' === $a['id'] ) {
		$a['id'] = vgui_uid( 'color' );
	}

	$text_attrs = array(
		'type'       => 'text',
		'value'      => $a['value'],
		'name'       => $a['name'],
		'id'         => $a['id'],
		'disabled'   => $a['disabled'],
		'required'   => $a['required'],
		'data-field' => $a['data_field'],
		'pattern'    => '^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$',
		'class'      => 'vgui-color-input__text',
	);

	$color_attrs = array(
		'type'       => 'color',
		'value'      => $a['value'],
		'disabled'   => $a['disabled'],
		'aria-label' => __( 'Velg farge', 'videogalleri' ),
		'tabindex'   => '-1',
		'class'      => 'vgui-color-input__swatch',
	);

	$html  = '<div class="vgui-color-input" data-vgui="color-input"' . vgui_attrs( $a['attrs'] ) . '>';
	$html .= '<input' . vgui_attrs( $color_attrs ) . ' />';
	$html .= '<input' . vgui_attrs( $text_attrs ) . ' />';
	$html .= '</div>';

	return $html;
}
