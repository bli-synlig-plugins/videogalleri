<?php
/* wpui badge@1.0.0 */
/**
 * Badge.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Status, version or count badge.
 *
 * `neutral` is accepted and stored as `secondary`.
 *
 * @param array $args {
 *     @type string $label    Visible text. Escaped.
 *     @type string $variant  default|secondary|outline|success|warning|destructive.
 *     @type string $shape    pill|circle.
 *     @type string $icon     Lucide name before the label.
 *     @type string $class    Extra class.
 *     @type array  $attrs    Extra attributes.
 * }
 * @return string
 */
function vgui_badge( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'   => '',
			'variant' => 'default',
			'shape'   => 'pill',
			'icon'    => '',
			'class'   => '',
			'attrs'   => array(),
		)
	);

	if ( 'neutral' === $a['variant'] ) {
		$a['variant'] = 'secondary';
	}
	$a['variant'] = vgui_enum(
		$a['variant'],
		array( 'default', 'secondary', 'outline', 'success', 'warning', 'destructive' ),
		'default'
	);
	$a['shape'] = vgui_enum( $a['shape'], array( 'pill', 'circle' ), 'pill' );

	$attrs = array(
		'class'        => vgui_classes( 'vgui-badge', $a['class'] ),
		'data-variant' => $a['variant'],
		'data-shape'   => $a['shape'],
	);
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	$inner = '';
	if ( '' !== (string) $a['icon'] ) {
		$inner .= vgui_icon( (string) $a['icon'], array( 'size' => 12 ) );
	}
	$inner .= esc_html( (string) $a['label'] );

	return '<span' . vgui_attrs( $attrs ) . '>' . $inner . '</span>';
}
