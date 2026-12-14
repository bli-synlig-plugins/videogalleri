<?php
/* wpui save-bar@2.3.0 */
/**
 * Save bar, toast region and the AJAX save helper.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Save bar plus the toast region.
 *
 * The bar watches every [data-field] inside its scope (the closest .vgui-admin
 * by default) and appears when a value differs from the snapshot taken on load.
 * Saving posts { action, _ajax_nonce, post_id, data: JSON } to admin-ajax.php,
 * which vgui_ajax_register() answers. Every visible string is an argument and
 * reaches the JS through data-* attributes.
 *
 * @param array $args {
 *     @type string $action      AJAX action registered with vgui_ajax_register(). Empty: the bar
 *                               tracks changes but Save only fires vgui:save for custom handling.
 *     @type string $nonce       Nonce. Default wp_create_nonce( $action ).
 *     @type string $ajax_url    Default admin_url( 'admin-ajax.php' ).
 *     @type int    $post_id     Sent as post_id (CPT editors). Default 0.
 *     @type string $scope       CSS selector for the tracked area. Default: closest .vgui-admin.
 *     @type array  $labels      message, reset, save, saving, saved, error, network, retry, close.
 *     @type int    $duration    Success toast time in ms (minimum 5000). Default 5000.
 *     @type string $class       Extra class on the bar.
 * }
 * @return string
 */
function vgui_save_bar( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'action'   => '',
			'nonce'    => null,
			'ajax_url' => null,
			'post_id'  => 0,
			'scope'    => '',
			'labels'   => array(),
			'duration' => 5000,
			'class'    => '',
		)
	);

	$labels = wp_parse_args(
		is_array( $a['labels'] ) ? $a['labels'] : array(),
		array(
			'message' => __( 'Du har ulagrede endringer', 'videogalleri' ),
			'reset'   => __( 'Tilbakestill', 'videogalleri' ),
			'save'    => __( 'Lagre endringer', 'videogalleri' ),
			'saving'  => __( 'Lagrer', 'videogalleri' ),
			'saved'   => __( 'Endringene er lagret', 'videogalleri' ),
			'error'   => __( 'Endringene ble ikke lagret', 'videogalleri' ),
			'network' => __( 'Fikk ikke kontakt med serveren. Sjekk nettforbindelsen.', 'videogalleri' ),
			'retry'   => __( 'Prøv igjen', 'videogalleri' ),
			'close'   => __( 'Lukk varsel', 'videogalleri' ),
		)
	);

	$action = (string) $a['action'];
	$nonce  = $a['nonce'];
	if ( null === $nonce ) {
		$nonce = ( '' !== $action && function_exists( 'wp_create_nonce' ) ) ? wp_create_nonce( $action ) : '';
	}
	$ajax_url = $a['ajax_url'];
	if ( null === $ajax_url ) {
		$ajax_url = function_exists( 'admin_url' ) ? admin_url( 'admin-ajax.php' ) : '';
	}

	$attrs = array(
		'class'            => vgui_classes( 'vgui-save-bar', $a['class'] ),
		'data-vgui'         => 'save-bar',
		'data-state'       => 'hidden',
		'role'             => 'region',
		'aria-label'       => (string) $labels['message'],
		'data-action'      => $action,
		'data-nonce'       => (string) $nonce,
		'data-ajax-url'    => (string) $ajax_url,
		'data-post-id'     => (string) absint( $a['post_id'] ),
		'data-scope'       => (string) $a['scope'],
		'data-duration'    => (string) max( 5000, (int) $a['duration'] ),
		'data-msg-saved'   => (string) $labels['saved'],
		'data-msg-error'   => (string) $labels['error'],
		'data-msg-network' => (string) $labels['network'],
		'data-msg-retry'   => (string) $labels['retry'],
	);

	$html  = '<div' . vgui_attrs( $attrs ) . '>';
	$html .= '<p class="vgui-save-bar__text">' . esc_html( (string) $labels['message'] ) . '</p>';
	$html .= '<div class="vgui-save-bar__actions">';
	$html .= vgui_button(
		array(
			'label'   => (string) $labels['reset'],
			'variant' => 'ghost',
			'class'   => 'vgui-save-bar__reset',
		)
	);
	$html .= vgui_button(
		array(
			'label'         => (string) $labels['save'],
			'variant'       => 'secondary',
			'type'          => 'button',
			'class'         => 'vgui-save-bar__submit',
			'loading_label' => (string) $labels['saving'],
		)
	);
	$html .= '</div></div>';

	$html .= vgui_toast_region( array( 'close_label' => (string) $labels['close'] ) );
	return $html;
}

/**
 * Toast region: one polite (success, info) and one assertive (error) live region.
 *
 * Live regions must exist before content is added, so this is printed once per
 * page (vgui_save_bar() does it). Vgui.toast() finds the first region in the document.
 *
 * @param array $args {
 *     @type string $close_label aria-label for the close button on each toast.
 * }
 * @return string
 */
function vgui_toast_region( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'close_label' => __( 'Lukk varsel', 'videogalleri' ),
		)
	);

	$html  = '<div class="vgui-toaster" data-close-label="' . esc_attr( (string) $a['close_label'] ) . '">';
	$html .= '<div class="vgui-toaster__region" data-kind="status" role="status" aria-live="polite" aria-atomic="false"></div>';
	$html .= '<div class="vgui-toaster__region" data-kind="alert" role="alert" aria-live="assertive" aria-atomic="false"></div>';
	$html .= '<template class="vgui-toaster__icons">';
	$html .= '<span data-icon="success">' . vgui_icon( 'circle-check', array( 'size' => 18 ) ) . '</span>';
	$html .= '<span data-icon="info">' . vgui_icon( 'info', array( 'size' => 18 ) ) . '</span>';
	$html .= '<span data-icon="error">' . vgui_icon( 'circle-alert', array( 'size' => 18 ) ) . '</span>';
	$html .= '<span data-icon="close">' . vgui_icon( 'x', array( 'size' => 16 ) ) . '</span>';
	$html .= '</template>';
	$html .= '</div>';
	return $html;
}

/**
 * Sanitizes one value against a schema entry.
 *
 * Types: text, textarea, int, bool, url, html, raw, and nested
 * array( 'type' => 'list'|'map', 'fields' => array( key => schema ) ).
 * A list is a list of maps with the given fields. A map is one map.
 * html runs wp_kses_post(). raw keeps the string as sent (for embed code) when the
 * user can unfiltered_html, and otherwise falls back to wp_kses_post().
 * array( 'type' => 'callback', 'callback' => callable ) gets the raw value
 * (strings, numbers, or arrays) and returns the clean value, or null to drop the key.
 * Anything without a known type returns null and is dropped.
 *
 * @param mixed        $value  Raw value (already unslashed and JSON-decoded).
 * @param string|array $schema Type name or nested schema.
 * @return mixed|null Sanitized value, or null when it must be dropped.
 */
function vgui_ajax_sanitize_value( $value, $schema ) {
	if ( is_array( $schema ) ) {
		$type   = isset( $schema['type'] ) ? (string) $schema['type'] : '';
		$fields = isset( $schema['fields'] ) && is_array( $schema['fields'] ) ? $schema['fields'] : array();
		if ( 'callback' === $type ) {
			$callback = isset( $schema['callback'] ) ? $schema['callback'] : null;
			// Closures and array callables only: a string is never called as a function name.
			if ( $callback instanceof Closure || ( is_array( $callback ) && is_callable( $callback ) ) || ( is_object( $callback ) && method_exists( $callback, '__invoke' ) ) ) {
				return call_user_func( $callback, $value );
			}
			return null;
		}
		if ( 'map' === $type ) {
			return is_array( $value ) ? vgui_ajax_sanitize( $value, $fields ) : array();
		}
		if ( 'list' === $type ) {
			if ( ! is_array( $value ) ) {
				return array();
			}
			$out = array();
			foreach ( array_values( $value ) as $row ) {
				if ( is_array( $row ) ) {
					$out[] = vgui_ajax_sanitize( $row, $fields );
				}
			}
			return $out;
		}
		return null;
	}

	if ( is_array( $value ) || is_object( $value ) ) {
		return null;
	}

	switch ( (string) $schema ) {
		case 'text':
			return sanitize_text_field( (string) $value );
		case 'textarea':
			return sanitize_textarea_field( (string) $value );
		case 'int':
			return (int) $value;
		case 'bool':
			return in_array( $value, array( true, 1, '1', 'true', 'on', 'yes' ), true );
		case 'url':
			return esc_url_raw( (string) $value );
		case 'html':
			return wp_kses_post( (string) $value );
		case 'raw':
			return current_user_can( 'unfiltered_html' ) ? (string) $value : wp_kses_post( (string) $value );
	}
	return null;
}

/**
 * Sanitizes a decoded payload against a schema. Unknown keys are dropped.
 *
 * @param array $raw    Decoded payload.
 * @param array $schema key => type or nested schema.
 * @return array
 */
function vgui_ajax_sanitize( array $raw, array $schema ) {
	$data = array();
	foreach ( $schema as $key => $type ) {
		if ( ! array_key_exists( $key, $raw ) ) {
			continue;
		}
		$clean = vgui_ajax_sanitize_value( $raw[ $key ], $type );
		if ( null !== $clean ) {
			$data[ $key ] = $clean;
		}
	}
	return $data;
}

/**
 * Registers an AJAX save endpoint for the save bar.
 *
 * Runs check_ajax_referer( $action ), checks the capability (edit_post is checked
 * against post_id), JSON-decodes $_POST['data'] after wp_unslash, keeps only the
 * keys in the schema, and calls the callback with ( $data, $post_id ).
 * Return an array (for example array( 'message' => '…' )) or a WP_Error.
 *
 * Saving a post: use wp_update_post() / update_post_meta() inside the callback so
 * save_post runs. Plugins that read $_POST in save_post (ACF, SEO plugins, WPML)
 * do not see these fields.
 *
 * @param array $args {
 *     @type string   $action     AJAX action. Also the nonce action. Required.
 *     @type string   $capability Default manage_options. edit_post checks the posted post_id.
 *     @type array    $sanitize   key => text|textarea|int|bool|url|html|raw, or
 *                                array( 'type' => 'list'|'map', 'fields' => array( … ) ), or
 *                                array( 'type' => 'callback', 'callback' => fn ( $value ) ).
 *     @type callable $callback   function ( array $data, int $post_id ).
 *     @type array    $messages   forbidden, invalid, failed (error texts sent to the toast).
 * }
 * @return bool False when the arguments are unusable.
 */
function vgui_ajax_register( array $args ) {
	$a = wp_parse_args(
		$args,
		array(
			'action'     => '',
			'capability' => 'manage_options',
			'sanitize'   => array(),
			'callback'   => null,
			'messages'   => array(),
		)
	);

	if ( '' === (string) $a['action'] || ! is_callable( $a['callback'] ) ) {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'vgui_ajax_register trenger action og en callback som kan kalles.', 'videogalleri' ), '1.1.0' );
		return false;
	}

	add_action(
		'wp_ajax_' . $a['action'],
		function () use ( $a ) {
			$messages = wp_parse_args(
				is_array( $a['messages'] ) ? $a['messages'] : array(),
				array(
					'forbidden' => __( 'Du har ikke tilgang til å lagre dette.', 'videogalleri' ),
					'invalid'   => __( 'Ugyldige data. Last siden på nytt og prøv igjen.', 'videogalleri' ),
					'failed'    => __( 'Endringene ble ikke lagret.', 'videogalleri' ),
				)
			);

			if ( false === check_ajax_referer( $a['action'], false, false ) ) {
				wp_send_json_error( array( 'message' => $messages['forbidden'] ), 403 );
			}

			// The nonce is verified above.
			$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$allowed = 'edit_post' === $a['capability']
				? ( $post_id > 0 && current_user_can( 'edit_post', $post_id ) )
				: current_user_can( $a['capability'] );
			if ( ! $allowed ) {
				wp_send_json_error( array( 'message' => $messages['forbidden'] ), 403 );
			}

			// Decoded, then every key is sanitized by vgui_ajax_sanitize().
			$json = isset( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : '{}'; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw  = json_decode( is_string( $json ) ? $json : '', true );
			if ( ! is_array( $raw ) ) {
				wp_send_json_error( array( 'message' => $messages['invalid'] ), 400 );
			}

			$data   = vgui_ajax_sanitize( $raw, is_array( $a['sanitize'] ) ? $a['sanitize'] : array() );
			$result = call_user_func( $a['callback'], $data, $post_id );

			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'message' => $result->get_error_message() ? $result->get_error_message() : $messages['failed'] ), 400 );
			}
			if ( false === $result ) {
				wp_send_json_error( array( 'message' => $messages['failed'] ), 500 );
			}
			wp_send_json_success( is_array( $result ) ? $result : array() );
		}
	);
	return true;
}
