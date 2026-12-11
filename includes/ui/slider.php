<?php
/* wpui slider@1.0.0 */
/**
 * Slider.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Native range with the current value beside it.
 *
 * @param array $args Arguments.
 * @return string
 */
function vgui_slider( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'name'       => '',
			'value'      => '0',
			'min'        => '0',
			'max'        => '100',
			'step'       => '1',
			'id'         => '',
			'data_field' => '',
			'disabled'   => false,
			'suffix'     => '',
			'label'      => '',
			'class'      => '',
			'attrs'      => array(),
		)
	);

	$id = '' !== (string) $a['id'] ? (string) $a['id'] : vgui_uid( 'slider' );
	$value_id = $id . '-value';
	$attrs = array(
		'class'            => 'vgui-slider__input',
		'type'             => 'range',
		'id'               => $id,
		'value'            => (string) $a['value'],
		'min'              => (string) $a['min'],
		'max'              => (string) $a['max'],
		'step'             => (string) $a['step'],
		'aria-valuemin'   => (string) $a['min'],
		'aria-valuemax'   => (string) $a['max'],
		'aria-valuenow'   => (string) $a['value'],
		'aria-valuetext'  => (string) $a['value'] . (string) $a['suffix'],
	);
	if ( '' !== (string) $a['name'] ) {
		$attrs['name'] = (string) $a['name'];
	}
	if ( '' !== (string) $a['data_field'] ) {
		$attrs['data-field'] = (string) $a['data_field'];
	}
	if ( '' !== (string) $a['label'] ) {
		$attrs['aria-label'] = (string) $a['label'];
	}
	if ( $a['disabled'] ) {
		$attrs['disabled'] = 'disabled';
	}
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	$root = array(
		'class'           => vgui_classes( 'vgui-slider', $a['class'] ),
		'data-vgui'        => 'slider',
		'data-suffix'     => (string) $a['suffix'],
	);
	$html = '<div' . vgui_attrs( $root ) . '>';
	$html .= '<input' . vgui_attrs( $attrs ) . ' />';
	$html .= '<span class="vgui-slider__value" id="' . esc_attr( $value_id ) . '">' . esc_html( (string) $a['value'] . (string) $a['suffix'] ) . '</span>';
	$html .= '</div>';
	return $html;
}
