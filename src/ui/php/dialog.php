<?php
/* wpui dialog@1.4.0 */
/**
 * Dialog.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Native dialog used to confirm a destructive action.
 * showModal() supplies the focus trap, Esc, and the top layer above the admin bar.
 *
 * Open it from any element with data-vgui-dialog-open="<id>", or from JS with
 * Vgui.dialog.open( id ) / Vgui.dialog.confirm( id ). Set trigger to false when
 * another control (for example a repeater's delete button) opens the dialog.
 *
 * @param array $args {
 *     @type string $id            Dialog id. Generated when empty.
 *     @type string $title         Title. aria-labelledby points here.
 *     @type string $description   Explanation. aria-describedby points here.
 *     @type bool   $trigger       Render the built-in trigger button. Default true.
 *     @type string $trigger_label Trigger text. Default "Åpne".
 *     @type string $confirm_label Confirm text. Default "Bekreft".
 *     @type string $cancel_label  Cancel text. Default "Avbryt".
 *     @type string $close_label   Accessible name of the X button. Default "Lukk".
 *     @type bool   $dismissible   Show the X button and close on a click on the backdrop. Default true.
 *     @type string $variant       default|destructive. destructive makes the confirm button red.
 *     @type string $class         Extra class on the root.
 *     @type array  $attrs         Extra attributes on the dialog element.
 * }
 * @return string
 */
function vgui_dialog( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'id'             => '',
			'title'          => '',
			'description'    => '',
			'trigger'        => true,
			'trigger_label'  => '',
			'confirm_label'  => '',
			'cancel_label'   => '',
			'close_label'    => '',
			'dismissible'    => true,
			'variant'        => 'default',
			'class'          => '',
			'attrs'          => array(),
		)
	);

	$a['variant'] = vgui_enum( $a['variant'], array( 'default', 'destructive' ), 'default' );
	$id = '' !== (string) $a['id'] ? preg_replace( '/[^a-z0-9_-]/', '', (string) $a['id'] ) : vgui_uid( 'dialog' );
	$title_id = $id . '-title';
	$desc_id = $id . '-description';
	$confirm = '' !== (string) $a['confirm_label'] ? (string) $a['confirm_label'] : __( 'Bekreft', 'videogalleri' );
	$cancel = '' !== (string) $a['cancel_label'] ? (string) $a['cancel_label'] : __( 'Avbryt', 'videogalleri' );
	$close = '' !== (string) $a['close_label'] ? (string) $a['close_label'] : __( 'Lukk', 'videogalleri' );
	$trigger = '' !== (string) $a['trigger_label'] ? (string) $a['trigger_label'] : __( 'Åpne', 'videogalleri' );

	$html = '<div class="' . esc_attr( vgui_classes( 'vgui-dialog-root', $a['class'] ) ) . '" data-vgui="dialog">';
	if ( ! empty( $a['trigger'] ) ) {
		$html .= vgui_button(
			array(
				'label'   => $trigger,
				'variant' => 'secondary',
				'attrs'   => array( 'data-vgui-dialog-open' => $id ),
			)
		);
	}
	$dialog = array(
		'class'            => 'vgui-dialog',
		'id'               => $id,
		'data-variant'     => $a['variant'],
		'aria-labelledby'  => $title_id,
		'aria-modal'       => 'true',
	);
	if ( empty( $a['dismissible'] ) ) {
		$dialog['data-dismissible'] = 'false';
	}
	if ( '' !== (string) $a['description'] ) {
		$dialog['aria-describedby'] = $desc_id;
	}
	if ( is_array( $a['attrs'] ) ) {
		$dialog = array_merge( $dialog, $a['attrs'] );
	}
	$html .= '<dialog' . vgui_attrs( $dialog ) . '>';
	// A div, not <form method="dialog">: a form inside another form (form#post on post.php) is
	// dropped by the HTML parser, and the confirm button would then submit the outer form.
	$html .= '<div class="vgui-dialog__panel">';
	if ( ! empty( $a['dismissible'] ) ) {
		$html .= vgui_button(
			array(
				'size'       => 'icon',
				'variant'    => 'ghost',
				'icon'       => 'x',
				'aria_label' => $close,
				'class'      => 'vgui-dialog__close',
				'attrs'      => array( 'data-vgui-dialog-cancel' => 'true' ),
			)
		);
	}
	$html .= '<h2 class="vgui-dialog__title" id="' . esc_attr( $title_id ) . '">' . esc_html( (string) $a['title'] ) . '</h2>';
	if ( '' !== (string) $a['description'] ) {
		$html .= '<p class="vgui-dialog__description" id="' . esc_attr( $desc_id ) . '">' . esc_html( (string) $a['description'] ) . '</p>';
	}
	$html .= '<div class="vgui-dialog__actions">';
	$html .= vgui_button(
		array(
			'label'   => $cancel,
			'variant' => 'secondary',
			'attrs'   => array( 'data-vgui-dialog-cancel' => 'true' ),
		)
	);
	$html .= vgui_button(
		array(
			'label'   => $confirm,
			'variant' => 'destructive' === $a['variant'] ? 'destructive' : 'primary',
			'attrs'   => array(
				'value'                   => 'confirm',
				'data-vgui-dialog-confirm' => 'true',
			),
		)
	);
	$html .= '</div></div></dialog></div>';
	return $html;
}
