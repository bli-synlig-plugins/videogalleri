<?php
/* wpui field@1.3.0 */
/**
 * Field: label, control, description, error.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Find the control a Field should label.
 *
 * Composite controls carry helper inputs next to the real one: combobox has a
 * hidden value input before its text input, color-input has a swatch with
 * tabindex="-1" before its text input. Those are skipped, so the label,
 * aria-describedby and aria-invalid land on the control a user actually types in.
 *
 * @param string $html Control markup.
 * @return array|null { tag: string, attrs: string, close: string, offset: int, length: int, id: string } or null.
 */
function vgui_field_find_control( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return null;
	}
	if ( ! preg_match_all( '/<(input|textarea|select)\b([^>]*?)(\s*\/?)>/i', $html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return null;
	}
	foreach ( $matches as $match ) {
		$attrs = $match[2][0];
		if ( preg_match( '/\btype\s*=\s*["\']?hidden\b/i', $attrs ) ) {
			continue;
		}
		if ( preg_match( '/\btabindex\s*=\s*["\']?-1\b/i', $attrs ) ) {
			continue;
		}
		if ( preg_match( '/\baria-hidden\s*=\s*["\']?true\b/i', $attrs ) ) {
			continue;
		}
		$id = '';
		if ( preg_match( '/\bid\s*=\s*"([^"]+)"/i', $attrs, $id_match ) ) {
			$id = $id_match[1];
		}
		return array(
			'tag'    => $match[1][0],
			'attrs'  => $attrs,
			'close'  => $match[3][0],
			'offset' => $match[0][1],
			'length' => strlen( $match[0][0] ),
			'id'     => $id,
		);
	}
	return null;
}

/**
 * Point the Field's control at the label and description.
 *
 * Only the control found by vgui_field_find_control() is changed. Helper
 * inputs (hidden, tabindex="-1", aria-hidden) are left alone.
 *
 * @param string $html         Control markup.
 * @param string $id           Control id to inject when missing.
 * @param string $describedby  Space-separated ids.
 * @param bool   $invalid      Whether the field has an error.
 * @param bool   $required     Whether the field is required.
 * @return string
 */
function vgui_field_bind_control( $html, $id, $describedby, $invalid, $required ) {
	$control = vgui_field_find_control( $html );
	if ( null === $control ) {
		return $html;
	}
	$attrs = $control['attrs'];
	if ( '' === $control['id'] ) {
		$attrs .= ' id="' . esc_attr( $id ) . '"';
	}
	if ( '' !== $describedby && ! preg_match( '/\baria-describedby\s*=/i', $attrs ) ) {
		$attrs .= ' aria-describedby="' . esc_attr( $describedby ) . '"';
	}
	if ( $invalid && ! preg_match( '/\baria-invalid\s*=/i', $attrs ) ) {
		$attrs .= ' aria-invalid="true"';
	}
	if ( $required && ! preg_match( '/\brequired\s*=/i', $attrs ) ) {
		$attrs .= ' required="required"';
	}
	$tag = '<' . $control['tag'] . $attrs . $control['close'] . '>';
	return substr_replace( $html, $tag, $control['offset'], $control['length'] );
}

/**
 * Field.
 *
 * Horizontal: text on the left, control on the right (settings row).
 * Vertical: label above the control (editor field).
 * The first visible form control is wired to for/id, aria-describedby and aria-invalid.
 * Hidden inputs and helpers with tabindex="-1" (combobox value, color swatch) are skipped.
 *
 * @param array $args {
 *     @type string $label        Label text.
 *     @type string $description  Help text.
 *     @type string $error        Error text. Sets aria-invalid.
 *     @type string $orientation  vertical|horizontal.
 *     @type string $align        start|end. With horizontal, end puts the control at the end of the row (a Switch).
 *     @type bool   $required     Required marker.
 *     @type string $id           Control id, used when the control has none.
 *     @type mixed  $counter      Character count, or null to hide.
 *     @type int    $maxlength    Optional maximum, shown as "n / max".
 *     @type string $class        Extra class.
 *     @type array  $attrs        Extra attributes.
 * }
 * @param mixed $children Control HTML, or a Closure that returns it.
 * @return string
 */
function vgui_field( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'       => '',
			'description' => '',
			'error'       => '',
			'orientation' => 'vertical',
			'align'       => 'start',
			'required'    => false,
			'id'          => '',
			'counter'     => null,
			'maxlength'   => null,
			'class'       => '',
			'attrs'       => array(),
		)
	);

	$a['orientation'] = vgui_enum( $a['orientation'], array( 'vertical', 'horizontal' ), 'vertical' );
	$a['align']       = vgui_enum( $a['align'], array( 'start', 'end' ), 'start' );
	$html             = vgui_render_children( $children );

	$control_id    = '';
	$has_labelable = false;
	$found         = vgui_field_find_control( $html );
	if ( null !== $found ) {
		$control_id    = $found['id'];
		$has_labelable = true;
	} elseif ( preg_match( '/<button\b[^>]*\bid="([^"]+)"/i', $html, $button ) ) {
		// A button with its own id can be labelled, but it is never rewritten.
		$control_id    = $button[1];
		$has_labelable = true;
	}
	if ( '' === $control_id ) {
		$control_id = '' !== (string) $a['id'] ? (string) $a['id'] : vgui_uid( 'field' );
	}

	$described = array();
	$desc_id   = '';
	$error_id  = '';
	if ( '' !== (string) $a['description'] ) {
		$desc_id     = $control_id . '-description';
		$described[] = $desc_id;
	}
	if ( '' !== (string) $a['error'] ) {
		$error_id    = $control_id . '-error';
		$described[] = $error_id;
	}

	$html = vgui_field_bind_control(
		$html,
		$control_id,
		implode( ' ', $described ),
		'' !== (string) $a['error'],
		(bool) $a['required']
	);
	if ( '' !== (string) $a['label'] ) {
		// The label now names the control (switch, checkbox), so it is no longer unlabelled.
		$html = preg_replace( '/\sdata-vgui-unlabelled="true"/', '', $html, 1 );
	}

	$text = '';
	if ( '' !== (string) $a['label'] || ( null !== $a['counter'] && '' !== $a['counter'] ) ) {
		$text .= '<div class="vgui-field__labelrow">';
		if ( '' !== (string) $a['label'] ) {
			$text .= vgui_label(
				array(
					'label'    => $a['label'],
					'for'      => $has_labelable ? $control_id : '',
					'required' => (bool) $a['required'],
				)
			);
		}
		if ( null !== $a['counter'] && '' !== $a['counter'] ) {
			$current = (int) $a['counter'];
			if ( null !== $a['maxlength'] && '' !== $a['maxlength'] ) {
				$counter_text = sprintf(
					/* translators: 1: current length, 2: maximum length. */
					__( '%1$d / %2$d', 'videogalleri' ),
					$current,
					(int) $a['maxlength']
				);
			} else {
				$counter_text = sprintf(
					/* translators: %d: character count. */
					__( '%d tegn', 'videogalleri' ),
					$current
				);
			}
			$text .= '<span class="vgui-field__counter">' . esc_html( $counter_text ) . '</span>';
		}
		$text .= '</div>';
	}
	if ( '' !== $desc_id ) {
		$text .= '<p class="vgui-field__description" id="' . esc_attr( $desc_id ) . '">' . wp_kses( (string) $a['description'], vgui_allowed_html() ) . '</p>';
	}
	if ( '' !== $text ) {
		$text = '<div class="vgui-field__text">' . $text . '</div>';
	}

	$control = '<div class="vgui-field__control">' . $html;
	if ( '' !== $error_id ) {
		$control .= '<p class="vgui-field__error" id="' . esc_attr( $error_id ) . '">' . wp_kses( (string) $a['error'], vgui_allowed_html() ) . '</p>';
	}
	$control .= '</div>';

	$attrs = array(
		'class'            => vgui_classes( 'vgui-field', $a['class'] ),
		'data-orientation' => $a['orientation'],
	);
	if ( 'horizontal' === $a['orientation'] && 'end' === $a['align'] ) {
		$attrs['data-align'] = 'end';
	}
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	return '<div' . vgui_attrs( $attrs ) . '>' . $text . $control . '</div>';
}
