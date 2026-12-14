<?php
/* wpui combobox@1.2.0 */
/**
 * Combobox.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Combobox. The list floats under the input.
 *
 * Options are local and filtered in the browser, or come from the server: with
 * source (a URL, for example from vgui_combobox_source()) every query is sent as
 * &q=… after min_chars characters, and the answer is a JSON list of
 * { value, label, description }, or wp_send_json_success() of that list.
 * Vgui.combobox.source( el, fn ) swaps in a custom fetch (for example wp.apiFetch).
 *
 * @param array $args {
 *     @type string $source      URL to search. Empty: filter the local options.
 *     @type int    $min_chars   Characters before a server search. Default 2.
 *     @type string $value_label Label shown for value when it is not among the options
 *                               (server search). Default: the matching option label.
 *     @type array  $labels      loading, error (shown in the list during a server search).
 *     … label, name, value, placeholder, options, empty, id, data_field, disabled, class, attrs.
 * }
 * @return string
 */
function vgui_combobox( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'       => '',
			'name'        => '',
			'value'       => '',
			'placeholder' => '',
			'options'     => array(),
			'empty'       => '',
			'source'      => '',
			'min_chars'   => 2,
			'value_label' => '',
			'labels'      => array(),
			'id'          => '',
			'data_field'  => '',
			'disabled'    => false,
			'class'       => '',
			'attrs'       => array(),
		)
	);

	$id = '' !== (string) $a['id'] ? (string) $a['id'] : vgui_uid( 'combo' );
	$list_id = $id . '-list';
	$live_id = $id . '-live';
	$current = (string) $a['value'];
	$current_label = '';
	$options = '';
	if ( is_array( $a['options'] ) ) {
		foreach ( $a['options'] as $option ) {
			if ( is_string( $option ) ) {
				$option = array(
					'value' => $option,
					'label' => $option,
				);
			}
			if ( ! is_array( $option ) ) {
				continue;
			}
			$value = isset( $option['value'] ) ? (string) $option['value'] : '';
			$label = isset( $option['label'] ) ? (string) $option['label'] : $value;
			if ( $value === $current ) {
				$current_label = $label;
			}
			$opt_id = vgui_uid( 'opt' );
			$opt = array(
				'class'      => 'vgui-combo__option',
				'id'         => $opt_id,
				'role'       => 'option',
				'data-value' => $value,
				'data-label' => $label,
			);
			if ( $value === $current && '' !== $current ) {
				$opt['aria-selected'] = 'true';
			}
			$options .= '<li' . vgui_attrs( $opt ) . '>' . esc_html( $label ) . '</li>';
		}
	}

	if ( '' === $current_label && '' !== (string) $a['value_label'] ) {
		$current_label = (string) $a['value_label'];
	}
	$labels = wp_parse_args(
		is_array( $a['labels'] ) ? $a['labels'] : array(),
		array(
			'loading' => __( 'Søker …', 'videogalleri' ),
			'error'   => __( 'Søket feilet. Prøv igjen.', 'videogalleri' ),
		)
	);
	$empty = '' !== (string) $a['empty'] ? (string) $a['empty'] : __( 'Ingen treff', 'videogalleri' );
	$root  = array(
		'class'      => vgui_classes( 'vgui-combo', $a['class'] ),
		'data-vgui'   => 'combobox',
		'data-empty' => $empty,
	);
	if ( '' !== (string) $a['source'] ) {
		$root['data-source']    = esc_url_raw( (string) $a['source'] );
		$root['data-min-chars'] = (string) max( 0, (int) $a['min_chars'] );
		$root['data-loading']   = (string) $labels['loading'];
		$root['data-error']     = (string) $labels['error'];
	}
	if ( is_array( $a['attrs'] ) ) {
		$root = array_merge( $root, $a['attrs'] );
	}

	$html = '<div' . vgui_attrs( $root ) . '>';
	if ( '' !== (string) $a['label'] ) {
		$html .= vgui_label(
			array(
				'label' => (string) $a['label'],
				'for'   => $id,
			)
		);
	}
	$hidden = array(
		'type'       => 'hidden',
		'value'      => $current,
		'data-label' => $current_label,
	);
	if ( '' !== (string) $a['name'] ) {
		$hidden['name'] = (string) $a['name'];
	}
	if ( '' !== (string) $a['data_field'] ) {
		$hidden['data-field'] = (string) $a['data_field'];
	}
	$html .= '<input' . vgui_attrs( $hidden ) . ' />';
	$box = array(
		'class'                 => 'vgui-input vgui-combo__input',
		'type'                  => 'text',
		'id'                    => $id,
		'role'                  => 'combobox',
		'value'                 => $current_label,
		'autocomplete'          => 'off',
		'aria-autocomplete'     => 'list',
		'aria-expanded'         => 'false',
		'aria-controls'         => $list_id,
		'aria-haspopup'         => 'listbox',
	);
	if ( '' !== (string) $a['placeholder'] ) {
		$box['placeholder'] = (string) $a['placeholder'];
	}
	if ( $a['disabled'] ) {
		$box['disabled'] = 'disabled';
	}
	$html .= '<input' . vgui_attrs( $box ) . ' />';
	$html .= '<ul class="vgui-combo__list" id="' . esc_attr( $list_id ) . '" role="listbox" hidden="hidden">' . $options . '</ul>';
	$html .= '<div class="vgui-sr-only" id="' . esc_attr( $live_id ) . '" aria-live="polite"></div>';
	$html .= '</div>';
	return $html;
}

/**
 * URL for a server search: admin-ajax.php with the action and its nonce.
 *
 * Pair it with vgui_combobox_register_source() on the same action.
 *
 * @param string $action AJAX action.
 * @return string
 */
function vgui_combobox_source( $action ) {
	$action = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $action );
	return admin_url( 'admin-ajax.php' ) . '?action=' . rawurlencode( $action ) . '&_ajax_nonce=' . rawurlencode( wp_create_nonce( $action ) );
}

/**
 * Registers the AJAX handler behind a server-search combobox.
 *
 * Checks the nonce and capability, passes the sanitized query to the callback, and
 * sends what it returns: a list of array( 'value' => …, 'label' => …, 'description' => … ).
 *
 * @param array $args {
 *     @type string   $action     AJAX action. Also the nonce action. Required.
 *     @type string   $capability Default edit_posts.
 *     @type callable $callback   function ( string $query ): array. Closure or array callable.
 *     @type int      $limit      Most results sent. Default 20.
 * }
 * @return void
 */
function vgui_combobox_register_source( array $args ) {
	$a = wp_parse_args(
		$args,
		array(
			'action'     => '',
			'capability' => 'edit_posts',
			'callback'   => null,
			'limit'      => 20,
		)
	);
	$action = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $a['action'] );
	if ( '' === $action ) {
		return;
	}
	add_action(
		'wp_ajax_' . $action,
		function () use ( $a, $action ) {
			if ( false === check_ajax_referer( $action, false, false ) || ! current_user_can( (string) $a['capability'] ) ) {
				wp_send_json_error( array(), 403 );
				return;
			}
			$callback = $a['callback'];
			if ( ! ( $callback instanceof Closure ) && ! ( is_array( $callback ) && is_callable( $callback ) ) ) {
				wp_send_json_error( array(), 500 );
				return;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked above.
			$query = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['q'] ) ) : '';
			$rows  = call_user_func( $callback, $query );
			$out   = array();
			foreach ( is_array( $rows ) ? $rows : array() as $row ) {
				if ( ! is_array( $row ) || ! isset( $row['value'] ) ) {
					continue;
				}
				$out[] = array(
					'value'       => (string) $row['value'],
					'label'       => isset( $row['label'] ) ? wp_strip_all_tags( (string) $row['label'] ) : (string) $row['value'],
					'description' => isset( $row['description'] ) ? wp_strip_all_tags( (string) $row['description'] ) : '',
				);
				if ( count( $out ) >= (int) $a['limit'] ) {
					break;
				}
			}
			wp_send_json_success( $out );
		}
	);
}
