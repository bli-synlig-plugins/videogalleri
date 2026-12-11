<?php
/* wpui spinner@1.0.0 */
/**
 * Spinner.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loading indicator with a visually hidden label.
 *
 * @param array $args {
 *     @type string $label  Visually hidden name. Default «Laster».
 *     @type string $size   sm|md.
 *     @type string $class  Extra class.
 *     @type array  $attrs  Extra attributes.
 * }
 * @return string
 */
function vgui_spinner( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'label' => '',
			'size'  => 'md',
			'class' => '',
			'attrs' => array(),
		)
	);

	$a['size'] = vgui_enum( $a['size'], array( 'sm', 'md' ), 'md' );
	$explicit_empty = array_key_exists( 'label', $args ) && '' === (string) $args['label'];
	if ( $explicit_empty ) {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Spinner må ha en skjult label.', 'videogalleri' ), '1.0.0' );
	}
	$label = $explicit_empty ? '' : ( '' !== (string) $a['label'] ? (string) $a['label'] : __( 'Laster', 'videogalleri' ) );

	$px = 'sm' === $a['size'] ? 16 : 20;
	$attrs = array(
		'class'      => vgui_classes( 'vgui-spinner', $a['class'] ),
		'data-size'  => $a['size'],
		'role'       => 'status',
		'aria-live'  => 'polite',
	);
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	$icon = vgui_icon( 'loader-circle', array( 'size' => $px, 'class' => 'vgui-spinner__icon' ) );
	$text = '<span class="vgui-sr-only">' . esc_html( $label ) . '</span>';

	return '<span' . vgui_attrs( $attrs ) . '>' . $icon . $text . '</span>';
}
