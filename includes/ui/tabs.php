<?php
/* wpui tabs@1.0.0 */
/**
 * Tabs.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tabs. Vertical from 960px, horizontal below. Keyboard is in tabs.js.
 *
 * @param array $args label, active, tabs[{id,label,badge,content}], class, attrs.
 * @return string
 */
function vg_tabs( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'  => '',
			'active' => '',
			'tabs'   => array(),
			'class'  => '',
			'attrs'  => array(),
		)
	);

	$tabs = is_array( $a['tabs'] ) ? $a['tabs'] : array();
	$ids = array();
	foreach ( $tabs as $tab ) {
		if ( is_array( $tab ) && isset( $tab['id'] ) ) {
			$ids[] = (string) $tab['id'];
		}
	}
	$active = (string) $a['active'];
	if ( ! in_array( $active, $ids, true ) ) {
		$active = isset( $ids[0] ) ? $ids[0] : '';
	}

	$root = array(
		'class'    => vg_classes( 'vg-tabs', $a['class'] ),
		'data-vg' => 'tabs',
	);
	if ( is_array( $a['attrs'] ) ) {
		$root = array_merge( $root, $a['attrs'] );
	}

	$list_label = '' !== (string) $a['label'] ? (string) $a['label'] : __( 'Faner', 'videogalleri' );
	$html = '<div' . vg_attrs( $root ) . '>';
	$html .= '<div class="vg-tabs__list" role="tablist" aria-label="' . esc_attr( $list_label ) . '" aria-orientation="horizontal">';
	$panels = '';
	foreach ( $tabs as $tab ) {
		if ( ! is_array( $tab ) ) {
			continue;
		}
		$id = isset( $tab['id'] ) ? preg_replace( '/[^a-z0-9_-]/', '', (string) $tab['id'] ) : '';
		if ( '' === $id ) {
			$id = vg_uid( 'tab' );
		}
		$label = isset( $tab['label'] ) ? (string) $tab['label'] : $id;
		$badge = isset( $tab['badge'] ) ? (string) $tab['badge'] : '';
		$content = isset( $tab['content'] ) ? (string) $tab['content'] : '';
		$on = $id === $active;
		$tab_id = 'vg-tab-' . $id;
		$panel_id = 'vg-panel-' . $id;
		$button = array(
			'class'           => 'vg-tabs__tab',
			'type'            => 'button',
			'role'            => 'tab',
			'id'              => $tab_id,
			'aria-controls'   => $panel_id,
			'aria-selected'   => $on ? 'true' : 'false',
			'tabindex'        => $on ? '0' : '-1',
		);
		$html .= '<button' . vg_attrs( $button ) . '>' . esc_html( $label );
		if ( '' !== $badge ) {
			$html .= vg_badge(
				array(
					'label'   => $badge,
					'variant' => $on ? 'secondary' : 'outline',
					'shape'   => 'circle',
				)
			);
		}
		$html .= '</button>';
		$panel = array(
			'class'           => 'vg-tabs__panel',
			'role'            => 'tabpanel',
			'id'              => $panel_id,
			'aria-labelledby' => $tab_id,
		);
		if ( ! $on ) {
			$panel['hidden'] = 'hidden';
		}
		$panels .= '<div' . vg_attrs( $panel ) . '>' . $content . '</div>';
	}
	$html .= '</div>' . $panels . '</div>';
	return $html;
}
