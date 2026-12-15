<?php
/* wpui color-input@3.0.0 */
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
 * Color field: a text field with the value, and a swatch button that opens our own picker.
 *
 * The picker is a popover with a saturation/brightness area, a hue slider, an optional alpha
 * slider and optional preset swatches. It looks the same in every browser, unlike the native
 * <input type="color">. The text field still holds the value and is what the form sends.
 *
 * @param array $args {
 *     @type string $value        Color (#hex, #hex with alpha, rgb() or rgba()). '' = default. Default ''.
 *     @type string $placeholder  Text shown when the value is empty. Default «Standard».
 *     @type string $name         name of the text field.
 *     @type string $id           id of the text field. Default vgui-color-N.
 *     @type string $data_field   data-field for the save bar.
 *     @type bool   $disabled     Disables the field and the swatch button.
 *     @type bool   $required     required on the text field.
 *     @type bool   $alpha        Show the alpha slider. Default true.
 *     @type array  $swatches     Preset colors shown under the sliders. Default none.
 *     @type string $swatch_label Accessible name of the swatch button. Default «Velg farge».
 *     @type array  $labels       Accessible names: picker, area, hue, alpha, swatch (with %s for the color).
 *     @type string $class        Extra classes on the root.
 *     @type array  $attrs        Extra attributes on the root.
 * }
 * @return string
 */
function vgui_color_input( array $args = array() ) {
	$a      = wp_parse_args(
		$args,
		array(
			'value'        => '',
			'placeholder'  => __( 'Standard', 'videogalleri' ),
			'name'         => '',
			'id'           => '',
			'data_field'   => '',
			'disabled'     => false,
			'required'     => false,
			'alpha'        => true,
			'swatches'     => array(),
			'swatch_label' => __( 'Velg farge', 'videogalleri' ),
			'labels'       => array(),
			'class'        => '',
			'attrs'        => array(),
		)
	);
	$labels = wp_parse_args(
		is_array( $a['labels'] ) ? $a['labels'] : array(),
		array(
			'picker' => __( 'Fargevelger', 'videogalleri' ),
			'area'   => __( 'Metning og lysstyrke', 'videogalleri' ),
			'hue'    => __( 'Fargetone', 'videogalleri' ),
			'alpha'  => __( 'Gjennomsiktighet', 'videogalleri' ),
			/* translators: %s: a color value such as #3341f5. */
			'swatch' => __( 'Bruk %s', 'videogalleri' ),
		)
	);

	if ( '' === $a['id'] ) {
		$a['id'] = vgui_uid( 'color' );
	}
	$popover_id = $a['id'] . '-picker';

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

	$swatch_attrs = array(
		'type'          => 'button',
		'class'         => 'vgui-color-input__swatch',
		'aria-label'    => (string) $a['swatch_label'],
		'aria-haspopup' => 'dialog',
		'aria-expanded' => 'false',
		'aria-controls' => $popover_id,
		'disabled'      => $a['disabled'],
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
	$html .= '<button' . vgui_attrs( $swatch_attrs ) . '>';
	// JS paints the color here, over a checkerboard. Empty and invalid show a struck-through chip.
	$html .= '<span class="vgui-color-input__overlay" aria-hidden="true"></span>';
	$html .= '</button>';
	$html .= '<input' . vgui_attrs( $text_attrs ) . ' />';

	$html .= '<div class="vgui-color-input__popover" id="' . esc_attr( $popover_id ) . '" role="dialog" aria-label="' . esc_attr( $labels['picker'] ) . '" hidden="hidden">';
	$html .= '<div class="vgui-color-input__area" role="slider" tabindex="0" aria-label="' . esc_attr( $labels['area'] ) . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">';
	$html .= '<span class="vgui-color-input__thumb" aria-hidden="true"></span>';
	$html .= '</div>';
	$html .= '<input type="range" class="vgui-color-input__hue" min="0" max="360" step="1" value="0" aria-label="' . esc_attr( $labels['hue'] ) . '" />';
	if ( ! empty( $a['alpha'] ) ) {
		$html .= '<input type="range" class="vgui-color-input__alpha" min="0" max="100" step="1" value="100" aria-label="' . esc_attr( $labels['alpha'] ) . '" />';
	}
	$swatches = array();
	foreach ( is_array( $a['swatches'] ) ? $a['swatches'] : array() as $color ) {
		$color = vgui_color_input_sanitize( $color );
		if ( '' !== $color ) {
			$swatches[] = $color;
		}
	}
	if ( $swatches ) {
		$html .= '<div class="vgui-color-input__presets">';
		foreach ( $swatches as $color ) {
			$html .= '<button type="button" class="vgui-color-input__preset" data-color="' . esc_attr( $color ) . '" aria-label="' . esc_attr( sprintf( $labels['swatch'], $color ) ) . '"></button>';
		}
		$html .= '</div>';
	}
	$html .= '</div>';
	$html .= '</div>';

	return $html;
}
