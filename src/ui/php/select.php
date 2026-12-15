<?php
/* wpui select@1.0.0 */
/**
 * Native select.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One option element.
 *
 * @param string $value    Option value.
 * @param string $label    Visible label.
 * @param bool   $selected Selected.
 * @param bool   $disabled Disabled.
 * @return string
 */
function vgui_select_option( $value, $label, $selected, $disabled ) {
	$attrs = array(
		'value' => (string) $value,
	);
	if ( $selected ) {
		$attrs['selected'] = 'selected';
	}
	if ( $disabled ) {
		$attrs['disabled'] = 'disabled';
	}
	return '<option' . vgui_attrs( $attrs ) . '>' . esc_html( (string) $label ) . '</option>';
}

/**
 * Styled native select. The dropdown itself is the operating system menu.
 *
 * The chevron is the Lucide chevron-down path, drawn as a CSS background so it
 * replaces the WordPress dashicon arrow.
 *
 * @param array $args {
 *     @type string $name         name attribute.
 *     @type string $value        Selected value.
 *     @type string $id           id.
 *     @type string $data_field   data-field key.
 *     @type bool   $disabled     disabled.
 *     @type bool   $required     required.
 *     @type string $placeholder  Empty first option.
 *     @type array  $options      List of {value,label,disabled} or strings.
 *     @type bool   $invalid      aria-invalid.
 *     @type string $describedby  aria-describedby.
 *     @type string $class        Extra class.
 *     @type array  $attrs        Extra attributes.
 * }
 * @return string
 */
function vgui_select( array $args = array() ) {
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
			'options'     => array(),
			'invalid'     => false,
			'describedby' => '',
			'class'       => '',
			'attrs'       => array(),
		)
	);

	$current = (string) $a['value'];
	$options = '';
	if ( '' !== (string) $a['placeholder'] ) {
		$options .= vgui_select_option( '', (string) $a['placeholder'], '' === $current, false );
	}
	if ( is_array( $a['options'] ) ) {
		foreach ( $a['options'] as $option ) {
			if ( is_string( $option ) ) {
				$options .= vgui_select_option( $option, $option, $option === $current, false );
				continue;
			}
			if ( ! is_array( $option ) ) {
				continue;
			}
			$value = isset( $option['value'] ) ? (string) $option['value'] : '';
			$label = isset( $option['label'] ) ? (string) $option['label'] : $value;
			$disabled = ! empty( $option['disabled'] );
			$options .= vgui_select_option( $value, $label, $value === $current, $disabled );
		}
	}

	$attrs = array(
		'class' => vgui_classes( 'vgui-select', $a['class'] ),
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

	return '<select' . vgui_attrs( $attrs ) . '>' . $options . '</select>';
}
