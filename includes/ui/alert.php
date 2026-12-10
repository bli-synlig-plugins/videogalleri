<?php
/* wpui alert@1.0.0 */
/**
 * Alert.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inline notice.
 *
 * @param array $args variant, title, description, class, attrs.
 * @return string
 */
function vg_alert( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'variant'     => 'info',
			'title'       => '',
			'description' => '',
			'class'       => '',
			'attrs'       => array(),
		)
	);

	$a['variant'] = vg_enum( $a['variant'], array( 'info', 'success', 'warning', 'destructive' ), 'info' );
	$icons = array(
		'info'        => 'info',
		'success'     => 'circle-check',
		'warning'     => 'circle-alert',
		'destructive' => 'circle-alert',
	);
	$role = ( 'warning' === $a['variant'] || 'destructive' === $a['variant'] ) ? 'alert' : 'status';
	$attrs = array(
		'class'        => vg_classes( 'vg-alert', $a['class'] ),
		'data-variant' => $a['variant'],
		'role'         => $role,
	);
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	$html = '<div' . vg_attrs( $attrs ) . '>';
	$html .= '<span class="vg-alert__icon" aria-hidden="true">' . vg_icon( $icons[ $a['variant'] ], array( 'size' => 16 ) ) . '</span>';
	$html .= '<div class="vg-alert__body">';
	if ( '' !== (string) $a['title'] ) {
		$html .= '<p class="vg-alert__title">' . esc_html( (string) $a['title'] ) . '</p>';
	}
	if ( '' !== (string) $a['description'] ) {
		$html .= '<p class="vg-alert__description">' . esc_html( (string) $a['description'] ) . '</p>';
	}
	$html .= '</div></div>';
	return $html;
}
