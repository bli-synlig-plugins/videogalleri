<?php
/* wpui input@1.0.0 */
/**
 * Text input.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Text-like input.
 *
 * @param array $args {
 *     @type string $type         text|email|url|password|search|number|tel|date|time|datetime-local.
 *     @type string $name         name attribute.
 *     @type string $value        value.
 *     @type string $id           id.
 *     @type string $data_field   data-field key.
 *     @type bool   $disabled     disabled.
 *     @type bool   $required     required.
 *     @type string $placeholder  Placeholder.
 *     @type bool   $invalid      aria-invalid.
 *     @type string $describedby  aria-describedby.
 *     @type string $class        Extra class.
 *     @type array  $attrs        Extra attributes.
 * }
 * @return string
 */
function vgui_input( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'type'        => 'text',
			'name'        => '',
			'value'       => '',
			'id'          => '',
			'data_field'  => '',
			'disabled'    => false,
			'required'    => false,
			'placeholder' => '',
			'invalid'     => false,
			'describedby' => '',
			'class'       => '',
			'attrs'       => array(),
		)
	);

	$a['type'] = vgui_enum(
		$a['type'],
		array( 'text', 'email', 'url', 'password', 'search', 'number', 'tel', 'date', 'time', 'datetime-local' ),
		'text'
	);

	$attrs = array(
		'class' => vgui_classes( 'vgui-input', $a['class'] ),
		'type'  => $a['type'],
		'value' => (string) $a['value'],
	);
	if ( '' !== (string) $a['id'] ) {
		$attrs['id'] = (string) $a['id'];
	}
	if ( '' !== (string) $a['name'] ) {
		$attrs['name'] = (string) $a['name'];
	}
	if ( '' !== (string) $a['placeholder'] ) {
		$attrs['placeholder'] = (string) $a['placeholder'];
	}
	if ( '' !== (string) $a['data_field'] ) {
		$attrs['data-field'] = (string) $a['data_field'];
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
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	return '<input' . vgui_attrs( $attrs ) . ' />';
}
