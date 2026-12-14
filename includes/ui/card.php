<?php
/* wpui card@1.1.0 */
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
function vgui_card( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'class' => '',
			'attrs' => array(),
		)
	);
	$attrs = array( 'class' => vgui_classes( 'vgui-card', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . vgui_attrs( $attrs ) . '>' . vgui_render_children( $children ) . '</div>';
}

/**
 * Card header. Title and description render the heading. Children are the action slot.
 *
 * @param array $args     title, description, description_html, class, attrs.
 * @param mixed $children Action HTML, already escaped.
 * @return string
 */
function vgui_card_header( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'title'            => '',
			'description'      => '',
			'description_html' => '',
			'class'            => '',
			'attrs'            => array(),
		)
	);
	$action   = vgui_render_children( $children );
	$has_desc = '' !== (string) $a['description'] || '' !== (string) $a['description_html'];
	$inner = '';
	if ( '' !== (string) $a['title'] || $has_desc ) {
		$inner .= '<div class="vgui-card__heading">';
		if ( '' !== (string) $a['title'] ) {
			$inner .= vgui_card_title( array( 'title' => $a['title'] ) );
		}
		if ( $has_desc ) {
			$inner .= vgui_card_description(
				array(
					'description'      => $a['description'],
					'description_html' => $a['description_html'],
				)
			);
		}
		$inner .= '</div>';
	}
	if ( '' !== $action ) {
		$inner .= '<div class="vgui-card__action">' . $action . '</div>';
	}
	$attrs = array( 'class' => vgui_classes( 'vgui-card__header', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . vgui_attrs( $attrs ) . '>' . $inner . '</div>';
}

/**
 * Card title.
 *
 * @param array $args title.
 * @return string
 */
function vgui_card_title( array $args = array() ) {
	$a = wp_parse_args( $args, array( 'title' => '', 'class' => '' ) );
	return '<h2 class="' . esc_attr( vgui_classes( 'vgui-card__title', $a['class'] ) ) . '">' . esc_html( (string) $a['title'] ) . '</h2>';
}

/**
 * Card description. Muted color is only used on the white card surface.
 *
 * description is escaped. description_html wins when set and keeps inline markup
 * only: code, strong, em, br and a (href, target, rel).
 *
 * @param array $args description, description_html, class.
 * @return string
 */
function vgui_card_description( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'description'      => '',
			'description_html' => '',
			'class'            => '',
		)
	);
	if ( '' !== (string) $a['description_html'] ) {
		$text = wp_kses( (string) $a['description_html'], vgui_inline_html() );
	} else {
		$text = esc_html( (string) $a['description'] );
	}
	return '<p class="' . esc_attr( vgui_classes( 'vgui-card__description', $a['class'] ) ) . '">' . $text . '</p>';
}

/**
 * Card content.
 *
 * @param array $args     class, attrs.
 * @param mixed $children Content HTML.
 * @return string
 */
function vgui_card_content( array $args = array(), $children = '' ) {
	$a = wp_parse_args( $args, array( 'class' => '', 'attrs' => array() ) );
	$attrs = array( 'class' => vgui_classes( 'vgui-card__content', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . vgui_attrs( $attrs ) . '>' . vgui_render_children( $children ) . '</div>';
}

/**
 * Card footer.
 *
 * @param array $args     class, attrs.
 * @param mixed $children Footer HTML.
 * @return string
 */
function vgui_card_footer( array $args = array(), $children = '' ) {
	$a = wp_parse_args( $args, array( 'class' => '', 'attrs' => array() ) );
	$attrs = array( 'class' => vgui_classes( 'vgui-card__footer', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . vgui_attrs( $attrs ) . '>' . vgui_render_children( $children ) . '</div>';
}
