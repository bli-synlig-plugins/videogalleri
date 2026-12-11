<?php
/* wpui media-field@2.0.0 */
/**
 * Media Field.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Image picker that stores an attachment id. The plugin must call wp_enqueue_media().
 *
 * Two looks:
 * - row (default): an item row with a thumbnail, file name and size, and Replace / Remove.
 * - featured: a large image with Replace / Remove under it, for a sidebar card such as
 *   «Fremhevet bilde» under the publish box.
 * Empty, both show a dashed area that opens the media library.
 *
 * @param array $args {
 *     @type string|int $value      Attachment id.
 *     @type string     $url        Preview URL. Empty with a value: resolved with wp_get_attachment_image_url().
 *     @type string     $filename   File name shown in the row. Empty with a value: resolved from the attachment.
 *     @type string     $meta       Line under the file name, for example «1200 × 800». Empty with a value: resolved.
 *     @type string     $variant    row|featured. Default row.
 *     @type string     $name       Name of the hidden input.
 *     @type string     $data_field Key for the save bar. Not emitted when empty.
 *     @type string     $alt        Alt text for the preview image.
 *     @type bool       $disabled   Disables the buttons.
 *     @type array      $labels     select, hint, replace, remove, frame_title, frame_button.
 * }
 * @return string
 */
function vgui_media_field( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'value'      => '',
			'url'        => '',
			'filename'   => '',
			'meta'       => '',
			'variant'    => 'row',
			'name'       => '',
			'data_field' => '',
			'alt'        => '',
			'disabled'   => false,
			'labels'     => array(),
		)
	);

	$variant = vgui_enum( $a['variant'], array( 'row', 'featured' ), 'row' );
	$labels  = wp_parse_args(
		is_array( $a['labels'] ) ? $a['labels'] : array(),
		array(
			'select'       => __( 'Velg bilde', 'videogalleri' ),
			'hint'         => __( 'Fra mediebiblioteket', 'videogalleri' ),
			'replace'      => __( 'Bytt', 'videogalleri' ),
			'remove'       => __( 'Fjern', 'videogalleri' ),
			'frame_title'  => __( 'Velg bilde', 'videogalleri' ),
			'frame_button' => __( 'Bruk dette bildet', 'videogalleri' ),
		)
	);

	$id   = (int) $a['value'];
	$size = 'featured' === $variant ? 'medium_large' : 'thumbnail';
	$url  = (string) $a['url'];
	if ( '' === $url && $id > 0 && function_exists( 'wp_get_attachment_image_url' ) ) {
		$resolved = wp_get_attachment_image_url( $id, $size );
		$url      = $resolved ? (string) $resolved : '';
	}
	$filename = (string) $a['filename'];
	if ( '' === $filename && $id > 0 && function_exists( 'get_attached_file' ) ) {
		$file     = get_attached_file( $id );
		$filename = $file ? wp_basename( $file ) : '';
	}
	$meta = (string) $a['meta'];
	if ( '' === $meta && $id > 0 && function_exists( 'wp_get_attachment_metadata' ) ) {
		$data = wp_get_attachment_metadata( $id );
		if ( is_array( $data ) && ! empty( $data['width'] ) && ! empty( $data['height'] ) ) {
			$meta = (int) $data['width'] . ' × ' . (int) $data['height'];
		}
	}
	$url       = '' !== $url ? esc_url_raw( $url ) : '';
	$has_image = '' !== $url;

	$root = array(
		'class'             => 'vgui-media-field',
		'data-vgui'          => 'media-field',
		'data-variant'      => $variant,
		'data-url'          => $url,
		'data-frame-title'  => (string) $labels['frame_title'],
		'data-frame-button' => (string) $labels['frame_button'],
	);

	$input = array(
		'type'  => 'hidden',
		'name'  => (string) $a['name'],
		'value' => (string) $a['value'],
		'class' => 'vgui-media-field__input',
	);
	if ( '' !== (string) $a['data_field'] ) {
		$input['data-field'] = (string) $a['data_field'];
	}

	$html  = '<div' . vgui_attrs( $root ) . '>';
	$html .= '<input' . vgui_attrs( $input ) . ' />';

	// Empty: one big button. Its text is the accessible name.
	$drop = array(
		'type'  => 'button',
		'class' => 'vgui-media-field__drop vgui-media-field__select',
	);
	if ( $a['disabled'] ) {
		$drop['disabled'] = 'disabled';
	}
	$html .= '<div class="vgui-media-field__empty"' . ( $has_image ? ' hidden' : '' ) . '>';
	$html .= '<button' . vgui_attrs( $drop ) . '>';
	$html .= '<span class="vgui-media-field__drop-icon" aria-hidden="true">' . vgui_icon( 'image', array( 'size' => 20 ) ) . '</span>';
	$html .= '<span class="vgui-media-field__drop-label">' . esc_html( (string) $labels['select'] ) . '</span>';
	if ( '' !== (string) $labels['hint'] ) {
		$html .= '<span class="vgui-media-field__drop-hint">' . esc_html( (string) $labels['hint'] ) . '</span>';
	}
	$html .= '</button></div>';

	// Chosen image.
	$html .= '<div class="vgui-media-field__preview"' . ( $has_image ? '' : ' hidden' ) . '>';
	$html .= '<div class="vgui-media-field__thumb">';
	if ( $has_image ) {
		$html .= '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( (string) $a['alt'] ) . '" class="vgui-media-field__img" />';
	}
	$html .= '</div>';
	if ( 'row' === $variant ) {
		$html .= '<div class="vgui-media-field__body">';
		$html .= '<p class="vgui-media-field__name">' . esc_html( $filename ) . '</p>';
		$html .= '<p class="vgui-media-field__meta">' . esc_html( $meta ) . '</p>';
		$html .= '</div>';
	}
	$html .= '<div class="vgui-media-field__actions">';
	$html .= vgui_button(
		array(
			'label'    => (string) $labels['replace'],
			'variant'  => 'featured' === $variant ? 'link' : 'secondary',
			'size'     => 'sm',
			'class'    => 'vgui-media-field__select',
			'disabled' => (bool) $a['disabled'],
		)
	);
	$html .= vgui_button(
		array(
			'label'    => (string) $labels['remove'],
			'variant'  => 'featured' === $variant ? 'link' : 'ghost',
			'size'     => 'sm',
			'class'    => 'vgui-media-field__remove',
			'disabled' => (bool) $a['disabled'],
		)
	);
	$html .= '</div></div>';

	$html .= '</div>';
	return $html;
}
