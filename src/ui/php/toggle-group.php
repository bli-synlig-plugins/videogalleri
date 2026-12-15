<?php
/* wpui toggle-group@1.1.0 */
/**
 * Toggle group.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Segmented choice built from native radios, so arrow keys come from the browser.
 *
 * @param array $args Arguments.
 * @return string
 */
function vgui_toggle_group( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'legend'     => '',
			'name'       => '',
			'value'      => '',
			'options'    => array(),
			'data_field' => '',
			'disabled'   => false,
			'class'      => '',
			'attrs'      => array(),
		)
	);

	$name = '' !== (string) $a['name'] ? (string) $a['name'] : vgui_uid( 'toggle' );
	$current = (string) $a['value'];
	$attrs = array(
		'class' => vgui_classes( 'vgui-toggle', $a['class'] ),
	);
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	$html = '<fieldset' . vgui_attrs( $attrs ) . '>';
	$legend = '' !== (string) $a['legend'] ? (string) $a['legend'] : __( 'Velg', 'videogalleri' );
	$html .= '<legend class="vgui-sr-only">' . esc_html( $legend ) . '</legend>';
	if ( is_array( $a['options'] ) ) {
		foreach ( $a['options'] as $option ) {
			if ( is_string( $option ) ) {
				$option = array(
					'value' => $option,
					'label' => $option,
				);
			}
			if ( ! is_array( $option ) ) {
				continue;
			}
			$value = isset( $option['value'] ) ? (string) $option['value'] : '';
			$label = isset( $option['label'] ) ? (string) $option['label'] : $value;
			$input = array(
				'class' => 'vgui-toggle__input',
				'type'  => 'radio',
				'name'  => $name,
				'value' => $value,
			);
			if ( $value === $current ) {
				$input['checked'] = 'checked';
			}
			if ( $a['disabled'] || ! empty( $option['disabled'] ) ) {
				$input['disabled'] = 'disabled';
			}
			if ( '' !== (string) $a['data_field'] ) {
				$input['data-field'] = (string) $a['data_field'];
			}
			$html .= '<label class="vgui-toggle__item">';
			$html .= '<input' . vgui_attrs( $input ) . ' />';
			$html .= '<span class="vgui-toggle__label">' . esc_html( $label ) . '</span>';
			$html .= '</label>';
		}
	}
	$html .= '</fieldset>';
	return $html;
}
