<?php
/* wpui accordion@1.3.0 */
/**
 * Accordion.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accordion of buttons. Content HTML is the caller's.
 *
 * @param array $args multiple, items[{id,title,content,open}], labels, class, attrs.
 * @return string
 */
function vgui_accordion( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'multiple' => true,
			'items'    => array(),
			'labels'   => array(),
			'class'    => '',
			'attrs'    => array(),
		)
	);

	$labels = wp_parse_args(
		is_array( $a['labels'] ) ? $a['labels'] : array(),
		array(
			'open_all'  => __( 'Åpne alle', 'videogalleri' ),
			'close_all' => __( 'Lukk alle', 'videogalleri' ),
		)
	);

	$root = array(
		'class'         => vgui_classes( 'vgui-accordion', $a['class'] ),
		'data-vgui'      => 'accordion',
		'data-multiple' => $a['multiple'] ? 'true' : 'false',
	);
	if ( is_array( $a['attrs'] ) ) {
		$root = array_merge( $root, $a['attrs'] );
	}

	$html = '<div' . vgui_attrs( $root ) . '>';
	if ( $a['multiple'] ) {
		$html .= '<div class="vgui-accordion__toolbar">';
		$html .= '<button type="button" class="vgui-accordion__tool" data-vgui-accordion="open-all">' . esc_html( (string) $labels['open_all'] ) . '</button>';
		$html .= '<button type="button" class="vgui-accordion__tool" data-vgui-accordion="close-all">' . esc_html( (string) $labels['close_all'] ) . '</button>';
		$html .= '</div>';
	}
	if ( is_array( $a['items'] ) ) {
		foreach ( $a['items'] as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$id = isset( $item['id'] ) ? preg_replace( '/[^a-z0-9_-]/', '', (string) $item['id'] ) : '';
			if ( '' === $id ) {
				$id = vgui_uid( 'acc' );
			}
			$title    = isset( $item['title'] ) ? (string) $item['title'] : '';
			$content  = isset( $item['content'] ) ? (string) $item['content'] : '';
			$open     = ! empty( $item['open'] );
			$panel_id = 'vgui-acc-' . $id;
			$html    .= '<div class="vgui-accordion__item">';
			$html    .= '<h3 class="vgui-accordion__heading">';
			$button   = array(
				'class'         => 'vgui-accordion__trigger',
				'type'          => 'button',
				'aria-expanded' => $open ? 'true' : 'false',
				'aria-controls' => $panel_id,
			);
			$html    .= '<button' . vgui_attrs( $button ) . '><span class="vgui-accordion__chevron" aria-hidden="true">' . vgui_icon( 'chevron-right', array( 'size' => 16 ) ) . '</span>' . esc_html( $title ) . '</button>';
			$html    .= '</h3>';
			$panel    = array(
				'class' => 'vgui-accordion__panel',
				'id'    => $panel_id,
				'role'  => 'region',
			);
			if ( ! $open ) {
				$panel['hidden'] = 'hidden';
			}
			$html .= '<div' . vgui_attrs( $panel ) . '>' . $content . '</div>';
			$html .= '</div>';
		}
	}
	$html .= '</div>';
	return $html;
}
