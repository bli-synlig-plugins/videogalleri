<?php
/* wpui card@1.0.0 */
/**
 * Card and its parts.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Card shell.
 *
 * @param array $args     class, attrs.
 * @param mixed $children string|Closure|string[].
 * @return string
 */
function vg_card( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'class' => '',
			'attrs' => array(),
		)
	);
	$attrs = array( 'class' => vg_classes( 'vg-card', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . vg_attrs( $attrs ) . '>' . vg_render_children( $children ) . '</div>';
}

/**
 * Card header. Title and description render the heading. Children are the action slot.
 *
 * @param array $args     title, description, class, attrs.
 * @param mixed $children Action HTML, already escaped.
 * @return string
 */
function vg_card_header( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'title'       => '',
			'description' => '',
			'class'       => '',
			'attrs'       => array(),
		)
	);
	$action = vg_render_children( $children );
	$inner = '';
	if ( '' !== (string) $a['title'] || '' !== (string) $a['description'] ) {
		$inner .= '<div class="vg-card__heading">';
		if ( '' !== (string) $a['title'] ) {
			$inner .= vg_card_title( array( 'title' => $a['title'] ) );
		}
		if ( '' !== (string) $a['description'] ) {
			$inner .= vg_card_description( array( 'description' => $a['description'] ) );
		}
		$inner .= '</div>';
	}
	if ( '' !== $action ) {
		$inner .= '<div class="vg-card__action">' . $action . '</div>';
	}
	$attrs = array( 'class' => vg_classes( 'vg-card__header', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . vg_attrs( $attrs ) . '>' . $inner . '</div>';
}

/**
 * Card title.
 *
 * @param array $args title.
 * @return string
 */
function vg_card_title( array $args = array() ) {
	$a = wp_parse_args( $args, array( 'title' => '', 'class' => '' ) );
	return '<h2 class="' . esc_attr( vg_classes( 'vg-card__title', $a['class'] ) ) . '">' . esc_html( (string) $a['title'] ) . '</h2>';
}

/**
 * Card description. Muted color is only used on the white card surface.
 *
 * @param array $args description.
 * @return string
 */
function vg_card_description( array $args = array() ) {
	$a = wp_parse_args( $args, array( 'description' => '', 'class' => '' ) );
	return '<p class="' . esc_attr( vg_classes( 'vg-card__description', $a['class'] ) ) . '">' . esc_html( (string) $a['description'] ) . '</p>';
}

/**
 * Card content.
 *
 * @param array $args     class, attrs.
 * @param mixed $children Content HTML.
 * @return string
 */
function vg_card_content( array $args = array(), $children = '' ) {
	$a = wp_parse_args( $args, array( 'class' => '', 'attrs' => array() ) );
	$attrs = array( 'class' => vg_classes( 'vg-card__content', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . vg_attrs( $attrs ) . '>' . vg_render_children( $children ) . '</div>';
}

/**
 * Card footer.
 *
 * @param array $args     class, attrs.
 * @param mixed $children Footer HTML.
 * @return string
 */
function vg_card_footer( array $args = array(), $children = '' ) {
	$a = wp_parse_args( $args, array( 'class' => '', 'attrs' => array() ) );
	$attrs = array( 'class' => vg_classes( 'vg-card__footer', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . vg_attrs( $attrs ) . '>' . vg_render_children( $children ) . '</div>';
}
