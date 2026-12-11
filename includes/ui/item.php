<?php
/* wpui item@1.1.0 */
/**
 * Item row.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Icon or image, title, description, and actions.
 *
 * @param array $args {
 *     @type string $title       Title.
 *     @type string $description Line under the title.
 *     @type string $icon        Lucide name, shown in a small square.
 *     @type string $image       Image URL, shown as a 40px thumbnail. Wins over icon.
 *     @type string $image_alt   Alt text for the image. Empty: decorative.
 *     @type string $variant     outline|muted|plain. Default outline.
 *     @type string $class       Extra class.
 *     @type array  $attrs       Extra attributes.
 * }
 * @param mixed $children Action HTML.
 * @return string
 */
function vgui_item( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'title'       => '',
			'description' => '',
			'icon'        => '',
			'image'       => '',
			'image_alt'   => '',
			'variant'     => 'outline',
			'class'       => '',
			'attrs'       => array(),
		)
	);
	$attrs = array(
		'class'        => vgui_classes( 'vgui-item', $a['class'] ),
		'data-variant' => vgui_enum( $a['variant'], array( 'outline', 'muted', 'plain' ), 'outline' ),
	);
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	$html = '<div' . vgui_attrs( $attrs ) . '>';
	if ( '' !== (string) $a['image'] ) {
		$html .= '<div class="vgui-item__media" data-variant="image">';
		$html .= '<img src="' . esc_url( (string) $a['image'] ) . '" alt="' . esc_attr( (string) $a['image_alt'] ) . '" loading="lazy" />';
		$html .= '</div>';
	} elseif ( '' !== (string) $a['icon'] ) {
		$html .= '<div class="vgui-item__media" aria-hidden="true">' . vgui_icon( (string) $a['icon'], array( 'size' => 16 ) ) . '</div>';
	}
	$html .= '<div class="vgui-item__body">';
	if ( '' !== (string) $a['title'] ) {
		$html .= '<p class="vgui-item__title">' . esc_html( (string) $a['title'] ) . '</p>';
	}
	if ( '' !== (string) $a['description'] ) {
		$html .= '<p class="vgui-item__description">' . esc_html( (string) $a['description'] ) . '</p>';
	}
	$html .= '</div>';
	$actions = vgui_render_children( $children );
	if ( '' !== $actions ) {
		$html .= '<div class="vgui-item__actions">' . $actions . '</div>';
	}
	$html .= '</div>';
	return $html;
}

/**
 * A stack of items with space between them.
 *
 * @param array $args     class, attrs.
 * @param mixed $children Items, usually from vgui_item().
 * @return string
 */
function vgui_item_group( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'class' => '',
			'attrs' => array(),
		)
	);
	$attrs = array( 'class' => vgui_classes( 'vgui-item-group', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . vgui_attrs( $attrs ) . '>' . vgui_render_children( $children ) . '</div>';
}
