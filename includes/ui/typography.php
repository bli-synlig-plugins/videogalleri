<?php
/* wpui typography@1.0.0 */
/**
 * Typography and page header.
 *
 * Page header is the heading block from the typography row in the plan.
 * The admin shell around it arrives in M3.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Heading.
 *
 * @param array $args {
 *     @type int    $level 1|2|3.
 *     @type string $text  Visible text. Escaped.
 *     @type string $class Extra class.
 *     @type array  $attrs Extra attributes.
 * }
 * @return string
 */
function vgui_heading( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'level' => 2,
			'text'  => '',
			'class' => '',
			'attrs' => array(),
		)
	);

	$level = (int) $a['level'];
	if ( $level < 1 || $level > 3 ) {
		$level = 2;
	}

	$attrs = array(
		'class' => vgui_classes( 'vgui-h' . $level, $a['class'] ),
	);
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	$tag = 'h' . $level;
	return '<' . $tag . vgui_attrs( $attrs ) . '>' . esc_html( (string) $a['text'] ) . '</' . $tag . '>';
}

/**
 * Body text.
 *
 * muted is for white surfaces. subtle is for the gray page background,
 * because muted-foreground is under 4.5:1 there.
 *
 * @param array $args {
 *     @type string $text    Visible text. Escaped.
 *     @type string $variant body|muted|subtle|small.
 *     @type string $tag     p|span.
 *     @type string $class   Extra class.
 *     @type array  $attrs   Extra attributes.
 * }
 * @return string
 */
function vgui_text( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'text'    => '',
			'variant' => 'body',
			'tag'     => 'p',
			'class'   => '',
			'attrs'   => array(),
		)
	);

	$a['variant'] = vgui_enum( $a['variant'], array( 'body', 'muted', 'subtle', 'small' ), 'body' );
	$a['tag'] = vgui_enum( $a['tag'], array( 'p', 'span' ), 'p' );

	$attrs = array(
		'class'        => vgui_classes( 'vgui-text', $a['class'] ),
		'data-variant' => $a['variant'],
	);
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	return '<' . $a['tag'] . vgui_attrs( $attrs ) . '>' . esc_html( (string) $a['text'] ) . '</' . $a['tag'] . '>';
}

/**
 * Inline code.
 *
 * @param array $args text, class, attrs.
 * @return string
 */
function vgui_code( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'text'  => '',
			'class' => '',
			'attrs' => array(),
		)
	);
	$attrs = array( 'class' => vgui_classes( 'vgui-code', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<code' . vgui_attrs( $attrs ) . '>' . esc_html( (string) $a['text'] ) . '</code>';
}

/**
 * Text link.
 *
 * @param array $args {
 *     @type string $label Visible text.
 *     @type string $href  URL.
 *     @type string $class Extra class.
 *     @type array  $attrs Extra attributes.
 * }
 * @return string
 */
function vgui_link( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'label' => '',
			'href'  => '',
			'class' => '',
			'attrs' => array(),
		)
	);
	$attrs = array(
		'class' => vgui_classes( 'vgui-link', $a['class'] ),
		'href'  => (string) $a['href'],
	);
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<a' . vgui_attrs( $attrs ) . '>' . esc_html( (string) $a['label'] ) . '</a>';
}

/**
 * Page title, description, optional badge, and the WordPress notice marker.
 *
 * @param array $args {
 *     @type string $title         Page title.
 *     @type string $description   Text under the title. Uses subtle, not muted.
 *     @type string $badge         Badge label. Empty hides it.
 *     @type string $badge_variant Badge variant. Default secondary.
 *     @type string $class         Extra class.
 *     @type array  $attrs         Extra attributes.
 * }
 * @param mixed $children Action HTML, already escaped.
 * @return string
 */
function vgui_page_header( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'title'         => '',
			'description'   => '',
			'badge'         => '',
			'badge_variant' => 'secondary',
			'class'         => '',
			'attrs'         => array(),
		)
	);

	$row = vgui_heading(
		array(
			'level' => 1,
			'text'  => (string) $a['title'],
		)
	);
	if ( '' !== (string) $a['badge'] ) {
		$row .= vgui_badge(
			array(
				'label'   => (string) $a['badge'],
				'variant' => (string) $a['badge_variant'],
			)
		);
	}
	$actions = vgui_render_children( $children );
	if ( '' !== $actions ) {
		$row .= '<div class="vgui-page-header__actions">' . $actions . '</div>';
	}

	$html = '<header' . vgui_attrs(
		array_merge(
			array( 'class' => vgui_classes( 'vgui-page-header', $a['class'] ) ),
			is_array( $a['attrs'] ) ? $a['attrs'] : array()
		)
	) . '>';
	$html .= '<div class="vgui-page-header__row">' . $row . '</div>';
	if ( '' !== (string) $a['description'] ) {
		$html .= vgui_text(
			array(
				'text'    => (string) $a['description'],
				'variant' => 'subtle',
			)
		);
	}
	$html .= '</header>';
	$html .= '<hr class="wp-header-end" />';
	return $html;
}
