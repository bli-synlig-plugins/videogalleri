<?php
/* wpui switch@1.0.3 */
/**
 * Switch.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Native checkbox with role=switch. State is the checked property, not aria-checked.
 *
 * @param array $args Arguments.
 * @return string
 */
function vgui_switch( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'       => '',
			'name'        => '',
			'value'       => '1',
			'checked'     => false,
			'id'          => '',
			'data_field'  => '',
			'disabled'    => false,
			'required'    => false,
			'invalid'     => false,
			'describedby' => '',
			'aria_label'  => '',
			'class'       => '',
			'attrs'       => array(),
		)
	);

	// No name yet. Field clears the mark when it wires its label; vgui_e() warns about any mark left.
	$unlabelled = '' === (string) $a['label'] && '' === (string) $a['aria_label'];

	$attrs = array(
		'class' => 'vgui-switch__input',
		'type'  => 'checkbox',
		'role'  => 'switch',
		'value' => (string) $a['value'],
	);
	if ( '' !== (string) $a['id'] ) {
		$attrs['id'] = (string) $a['id'];
	}
	if ( '' !== (string) $a['name'] ) {
		$attrs['name'] = (string) $a['name'];
	}
	if ( '' !== (string) $a['data_field'] ) {
		$attrs['data-field'] = (string) $a['data_field'];
	}
	if ( $a['checked'] ) {
		$attrs['checked'] = 'checked';
	}
	if ( $a['disabled'] ) {
		$attrs['disabled'] = 'disabled';
	}
	if ( $a['required'] ) {
		$attrs['required'] = 'required';
	}
	if ( $a['invalid'] ) {
		$attrs['aria-invalid'] = 'true';
	}
	if ( '' !== (string) $a['describedby'] ) {
		$attrs['aria-describedby'] = (string) $a['describedby'];
	}
	if ( '' !== (string) $a['aria_label'] ) {
		$attrs['aria-label'] = (string) $a['aria_label'];
	}
	if ( $unlabelled ) {
		$attrs['data-vgui-unlabelled'] = 'true';
	}
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	$html = '<label class="' . esc_attr( vgui_classes( 'vgui-switch', $a['class'] ) ) . '">';
	$html .= '<input' . vgui_attrs( $attrs ) . ' />';
	if ( '' !== (string) $a['label'] ) {
		$html .= '<span class="vgui-switch__label">' . esc_html( (string) $a['label'] ) . '</span>';
	}
	$html .= '</label>';
	return $html;
}
