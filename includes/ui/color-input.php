<?php
/* wpui color-input@2.0.0 */
/**
 * Color Input component.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parses a CSS color in one of the forms the component accepts:
 * #rgb, #rgba, #rrggbb, #rrggbbaa, rgb( r, g, b ), rgba( r, g, b, a ) and rgb( r g b / a ).
 *
 * @param string $value Color string.
 * @return array|null array( 'hex' => '#rrggbb', 'alpha' => float 0–1 ), or null when it is not a color.
 */
function vgui_color_input_parse( $value ) {
	$value = strtolower( trim( (string) $value ) );
	if ( preg_match( '/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/', $value, $m ) ) {
		$hex = $m[1];
		if ( strlen( $hex ) <= 4 ) {
			$long = '';
			foreach ( str_split( $hex ) as $char ) {
				$long .= $char . $char;
			}
			$hex = $long;
		}
		$alpha = 8 === strlen( $hex ) ? hexdec( substr( $hex, 6, 2 ) ) / 255 : 1;
		return array(
			'hex'   => '#' . substr( $hex, 0, 6 ),
			'alpha' => round( $alpha, 3 ),
		);
	}
	$num = '(\d{1,3}(?:\.\d+)?)';
	$sep = '\s*[,\s]\s*';
	$pat = '/^rgba?\(\s*' . $num . $sep . $num . $sep . $num . '(?:\s*[,\/]\s*(\d*\.?\d+%?))?\s*\)$/';
	if ( preg_match( $pat, $value, $m ) ) {
		$hex = '#';
		for ( $i = 1; $i <= 3; $i++ ) {
			$channel = (float) $m[ $i ];
			if ( $channel > 255 ) {
				return null;
			}
			$hex .= str_pad( dechex( (int) round( $channel ) ), 2, '0', STR_PAD_LEFT );
		}
		$alpha = 1;
		if ( isset( $m[4] ) && '' !== $m[4] ) {
			$alpha = '%' === substr( $m[4], -1 ) ? (float) $m[4] / 100 : (float) $m[4];
			if ( $alpha < 0 || $alpha > 1 ) {
				return null;
			}
		}
		return array(
			'hex'   => $hex,
			'alpha' => round( $alpha, 3 ),
		);
	}
	return null;
}

/**
 * Sanitizes a color from the request. Returns the value trimmed and lowercased when it is one of
 * the accepted forms, and '' otherwise ('' means "use the default").
 *
 * @param mixed $value Raw value.
 * @return string
 */
function vgui_color_input_sanitize( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$value = strtolower( trim( (string) $value ) );
	return null === vgui_color_input_parse( $value ) ? '' : $value;
}

/**
 * Color input: a native color picker beside a text field. The text field holds the value.
 *
 * @param array $args {
 *     @type string $value        Color (#hex, #hex with alpha, rgb() or rgba()). '' = default. Default ''.
 *     @type string $placeholder  Text shown when the value is empty. Default «Standard».
 *     @type string $name         name of the text field.
 *     @type string $id           id of the text field. Default vgui-color-N.
 *     @type string $data_field   data-field for the save bar.
 *     @type bool   $disabled     Disables both inputs.
 *     @type bool   $required     required on the text field.
 *     @type string $swatch_label aria-label of the picker. Default «Velg farge».
 *     @type string $class        Extra classes on the root.
 *     @type array  $attrs        Extra attributes on the root.
 * }
 * @return string
 */
function vgui_color_input( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'value'        => '',
			'placeholder'  => __( 'Standard', 'videogalleri' ),
			'name'         => '',
			'id'           => '',
			'data_field'   => '',
			'disabled'     => false,
			'required'     => false,
			'swatch_label' => __( 'Velg farge', 'videogalleri' ),
			'class'        => '',
			'attrs'        => array(),
		)
	);

	if ( '' === $a['id'] ) {
		$a['id'] = vgui_uid( 'color' );
	}

	$value  = trim( (string) $a['value'] );
	$parsed = '' === $value ? null : vgui_color_input_parse( $value );
	$state  = '' === $value ? 'empty' : ( null === $parsed ? 'invalid' : 'valid' );

	$text_attrs = array(
		'type'         => 'text',
		'value'        => $value,
		'name'         => $a['name'],
		'id'           => $a['id'],
		'placeholder'  => (string) $a['placeholder'],
		'disabled'     => $a['disabled'],
		'required'     => $a['required'],
		'data-field'   => $a['data_field'],
		'autocomplete' => 'off',
		'class'        => 'vgui-color-input__text',
	);
	if ( 'invalid' === $state ) {
		$text_attrs['aria-invalid'] = 'true';
	}

	// The native picker only knows #rrggbb. It mirrors the text field and is skipped by Field and Tab.
	$color_attrs = array(
		'type'       => 'color',
		'value'      => $parsed ? $parsed['hex'] : '#000000',
		'disabled'   => $a['disabled'],
		'aria-label' => (string) $a['swatch_label'],
		'tabindex'   => '-1',
		'class'      => 'vgui-color-input__swatch',
	);

	$root = array(
		'class'      => vgui_classes( 'vgui-color-input', $a['class'] ),
		'data-vgui'   => 'color-input',
		'data-state' => $state,
	);
	if ( $a['disabled'] ) {
		$root['aria-disabled'] = 'true';
	}
	if ( $parsed && $parsed['alpha'] < 1 ) {
		$root['data-alpha'] = 'true';
	}
	if ( is_array( $a['attrs'] ) ) {
		$root = array_merge( $root, $a['attrs'] );
	}

	$html  = '<div' . vgui_attrs( $root ) . '>';
	$html .= '<span class="vgui-color-input__chip">';
	$html .= '<input' . vgui_attrs( $color_attrs ) . ' />';
	// Covers the picker when the value is empty, or (set by JS) shows the color with its alpha.
	$html .= '<span class="vgui-color-input__overlay" aria-hidden="true"></span>';
	$html .= '</span>';
	$html .= '<input' . vgui_attrs( $text_attrs ) . ' />';
	$html .= '</div>';

	return $html;
}
