<?php
/* wpui repeater@2.3.1 */
/**
 * Repeater: Accordion rows with move up/down, delete (confirmed in a Dialog)
 * and new rows from a <template>.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Repeater list.
 *
 * Rows come from vgui_repeater_row(). Pass one more row rendered with
 * 'template' => true as the template. Inside the template, use __INDEX__ in
 * names (items[__INDEX__][q]); the JS renumbers names to 0..n-1 after every
 * add, move and delete, and gives every id in a new row a unique value
 * (for, aria-controls, aria-labelledby and aria-describedby follow).
 *
 * The list carries data-field-list="$field" and each row data-field-row, so the
 * save bar collects array( $field => array( array( key => value ), … ) ),
 * which vgui_ajax_register() sanitizes with array( 'type' => 'list', 'fields' => … ).
 *
 * @param array        $args {
 *     @type string $label     Heading (h3) above the list. Also the group's accessible name.
 *     @type string $name      Form name base, for example "faq". Used to renumber names.
 *     @type string $field     data-field-list key for the save bar. Default $name.
 *     @type string $template  Row HTML from vgui_repeater_row( array( 'template' => true ), … ).
 *     @type string $add_label Text on the add button. Default "Legg til rad".
 *     @type bool   $add_button Show the add button. Default true. With false, rows are added
 *                             from code with Vgui.repeater.add( root, values ).
 *     @type string $empty     Text shown when there are no rows.
 *     @type array  $labels    confirm_title, confirm_description, confirm_label, cancel_label,
 *                             added, removed, moved (%1$s position, %2$s count).
 *     @type string $class     Extra class.
 * }
 * @param string|array $children Rows from vgui_repeater_row().
 * @return string
 */
function vgui_repeater( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'      => '',
			'name'       => '',
			'field'      => null,
			'template'   => '',
			'add_label'  => __( 'Legg til rad', 'videogalleri' ),
			'add_button' => true,
			'empty'      => __( 'Ingen rader ennå.', 'videogalleri' ),
			'labels'     => array(),
			'class'      => '',
		)
	);

	$labels = wp_parse_args(
		is_array( $a['labels'] ) ? $a['labels'] : array(),
		array(
			'confirm_title'       => __( 'Slette raden?', 'videogalleri' ),
			'confirm_description' => __( 'Raden fjernes fra listen nå. Endringen er ikke lagret før du trykker Lagre.', 'videogalleri' ),
			'confirm_label'       => __( 'Slett', 'videogalleri' ),
			'cancel_label'        => __( 'Avbryt', 'videogalleri' ),
			/* translators: Screen reader announcement after a row is added. */
			'added'               => __( 'Rad lagt til.', 'videogalleri' ),
			/* translators: Screen reader announcement after a row is deleted. */
			'removed'             => __( 'Rad slettet.', 'videogalleri' ),
			/* translators: 1: new position, 2: number of rows. */
			'moved'               => __( 'Flyttet til posisjon %1$s av %2$s.', 'videogalleri' ),
		)
	);

	$name  = preg_replace( '/[^A-Za-z0-9_\-\[\]]/', '', (string) $a['name'] );
	$field = null === $a['field'] ? $name : (string) $a['field'];
	$uid   = vgui_uid( 'repeater' );

	$root = array(
		'class'            => vgui_classes( 'vgui-repeater', $a['class'] ),
		'data-vgui'         => 'repeater',
		'data-name'        => $name,
		'data-dialog'      => $uid . '-confirm',
		'data-msg-added'   => (string) $labels['added'],
		'data-msg-removed' => (string) $labels['removed'],
		'data-msg-moved'   => (string) $labels['moved'],
	);
	if ( '' !== (string) $a['label'] ) {
		$root['role']            = 'group';
		$root['aria-labelledby'] = $uid . '-label';
	}

	$html = '<div' . vgui_attrs( $root ) . '>';
	if ( '' !== (string) $a['label'] ) {
		$html .= '<h3 class="vgui-repeater__label" id="' . esc_attr( $uid . '-label' ) . '">' . esc_html( (string) $a['label'] ) . '</h3>';
	}

	$rows = vgui_render_children( $children );
	$list = array(
		'class'         => 'vgui-accordion vgui-repeater__list',
		'data-vgui'      => 'accordion',
		'data-multiple' => 'true',
	);
	if ( '' !== $field ) {
		$list['data-field-list'] = $field;
	}
	$html .= '<div' . vgui_attrs( $list ) . '>' . $rows . '</div>';
	$html .= '<p class="vgui-repeater__empty"' . ( '' === trim( $rows ) ? '' : ' hidden' ) . '>' . esc_html( (string) $a['empty'] ) . '</p>';

	$html .= '<div class="vgui-repeater__footer"' . ( $a['add_button'] ? '' : ' hidden' ) . '>';
	$html .= vgui_button(
		array(
			'label'   => (string) $a['add_label'],
			'variant' => 'secondary',
			'icon'    => 'plus',
			'class'   => 'vgui-repeater__add',
		)
	);
	$html .= '</div>';

	if ( '' !== (string) $a['template'] ) {
		$html .= '<template class="vgui-repeater__template">' . (string) $a['template'] . '</template>';
	}

	$html .= '<div class="vgui-sr-only" data-vgui-repeater-live="" aria-live="polite" aria-atomic="true"></div>';

	$html .= vgui_dialog(
		array(
			'id'            => $uid . '-confirm',
			'title'         => (string) $labels['confirm_title'],
			'description'   => (string) $labels['confirm_description'],
			'confirm_label' => (string) $labels['confirm_label'],
			'cancel_label'  => (string) $labels['cancel_label'],
			'variant'       => 'destructive',
			'trigger'       => false,
		)
	);

	$html .= '</div>';
	return $html;
}

/**
 * One repeater row: an Accordion item whose actions sit next to the trigger,
 * never inside it.
 *
 * @param array        $args {
 *     @type string $title       Row title. Empty: "untitled" text.
 *     @type string $description Muted text after the title.
 *     @type bool   $open        Expanded on load. Default false.
 *     @type bool   $template    Row for the <template>. Ids get __INDEX__. Default false.
 *     @type string $heading     h3|h4|h5. Default h4 (under the repeater's h3).
 *     @type array  $labels      untitled, move_up, move_down, remove.
 * }
 * @param string|array $children The row's fields. Give a field data-row-title to mirror its
 *                               value into the row title as the user types.
 * @return string
 */
function vgui_repeater_row( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'title'       => '',
			'description' => '',
			'open'        => false,
			'template'    => false,
			'heading'     => 'h4',
			'labels'      => array(),
		)
	);

	$labels = wp_parse_args(
		is_array( $a['labels'] ) ? $a['labels'] : array(),
		array(
			'untitled'  => __( 'Uten tittel', 'videogalleri' ),
			'move_up'   => __( 'Flytt opp', 'videogalleri' ),
			'move_down' => __( 'Flytt ned', 'videogalleri' ),
			'remove'    => __( 'Slett rad', 'videogalleri' ),
		)
	);

	$heading = vgui_enum( $a['heading'], array( 'h3', 'h4', 'h5' ), 'h4' );
	$base    = $a['template'] ? 'vgui-rep-row-__INDEX__' : vgui_uid( 'rep-row' );
	$trigger = $base . '-trigger';
	$panel   = $base . '-panel';
	$open    = (bool) $a['open'];
	$title   = (string) $a['title'];

	$html  = '<div class="vgui-accordion__item vgui-repeater-row" data-field-row="">';
	$html .= '<div class="vgui-repeater-row__head">';
	$html .= '<' . $heading . ' class="vgui-accordion__heading vgui-repeater-row__heading">';
	$html .= '<button' . vgui_attrs(
		array(
			'type'          => 'button',
			'class'         => 'vgui-accordion__trigger vgui-repeater-row__trigger',
			'id'            => $trigger,
			'aria-expanded' => $open ? 'true' : 'false',
			'aria-controls' => $panel,
		)
	) . '>';
	$html .= '<span class="vgui-accordion__chevron" aria-hidden="true">' . vgui_icon( 'chevron-right', array( 'size' => 16 ) ) . '</span>';
	$html .= '<span class="vgui-repeater-row__num"></span>';
	$html .= '<span class="vgui-repeater-row__titles">';
	$html .= '<span class="vgui-repeater-row__title" data-untitled="' . esc_attr( (string) $labels['untitled'] ) . '">' . esc_html( '' !== $title ? $title : (string) $labels['untitled'] ) . '</span>';
	if ( '' !== (string) $a['description'] ) {
		$html .= '<span class="vgui-repeater-row__description">' . esc_html( (string) $a['description'] ) . '</span>';
	}
	$html .= '</span>';
	$html .= '</button>';
	$html .= '</' . $heading . '>';

	$html .= '<div class="vgui-repeater-row__actions">';
	$html .= vgui_button(
		array(
			'icon'       => 'arrow-up',
			'variant'    => 'ghost',
			'size'       => 'icon',
			'class'      => 'vgui-repeater-row__up',
			'aria_label' => (string) $labels['move_up'],
		)
	);
	$html .= vgui_button(
		array(
			'icon'       => 'arrow-down',
			'variant'    => 'ghost',
			'size'       => 'icon',
			'class'      => 'vgui-repeater-row__down',
			'aria_label' => (string) $labels['move_down'],
		)
	);
	$html .= vgui_button(
		array(
			'icon'       => 'trash-2',
			'variant'    => 'ghost',
			'size'       => 'icon',
			'class'      => 'vgui-repeater-row__remove',
			'aria_label' => (string) $labels['remove'],
		)
	);
	$html .= '</div>';
	$html .= '</div>';

	$panel_attrs = array(
		'class'           => 'vgui-accordion__panel vgui-repeater-row__panel',
		'id'              => $panel,
		'role'            => 'region',
		'aria-labelledby' => $trigger,
	);
	if ( ! $open ) {
		$panel_attrs['hidden'] = 'hidden';
	}
	$html .= '<div' . vgui_attrs( $panel_attrs ) . '>' . vgui_render_children( $children ) . '</div>';
	$html .= '</div>';

	return $html;
}
