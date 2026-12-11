<?php
/* wpui textarea@1.0.0 */
/**
 * Textarea.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Multiline text control. Same field arguments as Input.
 *
 * @param array $args {
 *     @type string $name         name attribute.
 *     @type string $value        value.
 *     @type string $id           id.
 *     @type string $data_field   data-field key.
 *     @type bool   $disabled     disabled.
 *     @type bool   $required     required.
 *     @type string $placeholder  Placeholder.
 *     @type bool   $invalid      aria-invalid.
 *     @type string $describedby  aria-describedby.
 *     @type int    $rows         rows. Default 4.
 *     @type string $class        Extra class.
 *     @type array  $attrs        Extra attributes.
 * }
 * @return string
 */
function vgui_textarea( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'name'        => '',
			'value'       => '',
			'id'          => '',
			'data_field'  => '',
			'disabled'    => false,
			'required'    => false,
			'placeholder' => '',
			'invalid'     => false,
			'describedby' => '',
			'rows'        => 4,
			'class'       => '',
			'attrs'       => array(),
		)
	);

	$rows = (int) $a['rows'];
	if ( $rows < 2 || $rows > 40 ) {
		$rows = 4;
	}

	$attrs = array(
		'class' => vgui_classes( 'vgui-textarea', $a['class'] ),
		'rows'  => (string) $rows,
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

	return '<textarea' . vgui_attrs( $attrs ) . '>' . esc_html( (string) $a['value'] ) . '</textarea>';
}
