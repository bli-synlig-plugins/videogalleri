<?php
/* wpui dialog@1.0.0 */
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
 * @param array $args Arguments.
 * @return string
 */
function vg_dialog( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'id'             => '',
			'title'          => '',
			'description'    => '',
			'trigger_label'  => '',
			'confirm_label'  => '',
			'cancel_label'   => '',
			'variant'        => 'default',
			'class'          => '',
			'attrs'          => array(),
		)
	);

	$a['variant'] = vg_enum( $a['variant'], array( 'default', 'destructive' ), 'default' );
	$id = '' !== (string) $a['id'] ? preg_replace( '/[^a-z0-9_-]/', '', (string) $a['id'] ) : vg_uid( 'dialog' );
	$title_id = $id . '-title';
	$desc_id = $id . '-description';
	$confirm = '' !== (string) $a['confirm_label'] ? (string) $a['confirm_label'] : __( 'Bekreft', 'videogalleri' );
	$cancel = '' !== (string) $a['cancel_label'] ? (string) $a['cancel_label'] : __( 'Avbryt', 'videogalleri' );
	$trigger = '' !== (string) $a['trigger_label'] ? (string) $a['trigger_label'] : __( 'Åpne', 'videogalleri' );

	$html = '<div class="' . esc_attr( vg_classes( 'vg-dialog-root', $a['class'] ) ) . '" data-vg="dialog">';
	$html .= vg_button(
		array(
			'label'   => $trigger,
			'variant' => 'secondary',
			'attrs'   => array( 'data-vg-dialog-open' => $id ),
		)
	);
	$dialog = array(
		'class'            => 'vg-dialog',
		'id'               => $id,
		'aria-labelledby'  => $title_id,
		'aria-modal'       => 'true',
	);
	if ( '' !== (string) $a['description'] ) {
		$dialog['aria-describedby'] = $desc_id;
	}
	if ( is_array( $a['attrs'] ) ) {
		$dialog = array_merge( $dialog, $a['attrs'] );
	}
	$html .= '<dialog' . vg_attrs( $dialog ) . '>';
	$html .= '<form class="vg-dialog__panel" method="dialog">';
	$html .= '<h2 class="vg-dialog__title" id="' . esc_attr( $title_id ) . '">' . esc_html( (string) $a['title'] ) . '</h2>';
	if ( '' !== (string) $a['description'] ) {
		$html .= '<p class="vg-dialog__description" id="' . esc_attr( $desc_id ) . '">' . esc_html( (string) $a['description'] ) . '</p>';
	}
	$html .= '<div class="vg-dialog__actions">';
	$html .= vg_button(
		array(
			'label'   => $cancel,
			'variant' => 'secondary',
			'attrs'   => array( 'data-vg-dialog-cancel' => 'true' ),
		)
	);
	$html .= vg_button(
		array(
			'label'   => $confirm,
			'type'    => 'submit',
			'variant' => 'primary',
			'attrs'   => array( 'value' => 'confirm' ),
		)
	);
	$html .= '</div></form></dialog></div>';
	return $html;
}
