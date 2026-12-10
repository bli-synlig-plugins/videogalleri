<?php
/* wpui field@1.0.0 */
/**
 * Field: label, control, description, error.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Point the first control at the field label and description.
 *
 * @param string $html         Control markup.
 * @param string $id           Control id to inject when missing.
 * @param string $describedby  Space-separated ids.
 * @param bool   $invalid      Whether the field has an error.
 * @param bool   $required     Whether the field is required.
 * @return string
 */
function vg_field_bind_control( $html, $id, $describedby, $invalid, $required ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$replaced = preg_replace_callback(
		'/<(input|textarea|select)\b([^>]*?)(\s*\/?)>/i',
		function ( $match ) use ( $id, $describedby, $invalid, $required ) {
			$attrs = $match[2];
			if ( ! preg_match( '/\bid\s*=/i', $attrs ) ) {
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
			return '<' . $match[1] . $attrs . $match[3] . '>';
		},
		$html,
		1
	);
	return is_string( $replaced ) ? $replaced : $html;
}

/**
 * Field.
 *
 * Horizontal: text on the left, control on the right (settings row).
 * Vertical: label above the control (editor field).
 * The first form control is wired to for/id, aria-describedby and aria-invalid.
 *
 * @param array $args {
 *     @type string $label        Label text.
 *     @type string $description  Help text.
 *     @type string $error        Error text. Sets aria-invalid.
 *     @type string $orientation  vertical|horizontal.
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
function vg_field( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'       => '',
			'description' => '',
			'error'       => '',
			'orientation' => 'vertical',
			'required'    => false,
			'id'          => '',
			'counter'     => null,
			'maxlength'   => null,
			'class'       => '',
			'attrs'       => array(),
		)
	);

	$a['orientation'] = vg_enum( $a['orientation'], array( 'vertical', 'horizontal' ), 'vertical' );
	$html = vg_render_children( $children );

	$control_id = '';
	if ( preg_match( '/<(?:input|textarea|select)\b[^>]*\bid="([^"]+)"/i', $html, $found ) ) {
		$control_id = $found[1];
	}
	if ( '' === $control_id ) {
		$control_id = '' !== (string) $a['id'] ? (string) $a['id'] : vg_uid( 'field' );
	}

	$described = array();
	$desc_id = '';
	$error_id = '';
	if ( '' !== (string) $a['description'] ) {
		$desc_id = $control_id . '-description';
		$described[] = $desc_id;
	}
	if ( '' !== (string) $a['error'] ) {
		$error_id = $control_id . '-error';
		$described[] = $error_id;
	}

	$html = vg_field_bind_control(
		$html,
		$control_id,
		implode( ' ', $described ),
		'' !== (string) $a['error'],
		(bool) $a['required']
	);

	$text = '';
	if ( '' !== (string) $a['label'] || ( null !== $a['counter'] && '' !== $a['counter'] ) ) {
		$text .= '<div class="vg-field__labelrow">';
		if ( '' !== (string) $a['label'] ) {
			$text .= vg_label(
				array(
					'label'    => $a['label'],
					'for'      => $control_id,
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
			$text .= '<span class="vg-field__counter">' . esc_html( $counter_text ) . '</span>';
		}
		$text .= '</div>';
	}
	if ( '' !== $desc_id ) {
		$text .= '<p class="vg-field__description" id="' . esc_attr( $desc_id ) . '">' . esc_html( (string) $a['description'] ) . '</p>';
	}
	if ( '' !== $text ) {
		$text = '<div class="vg-field__text">' . $text . '</div>';
	}

	$control = '<div class="vg-field__control">' . $html;
	if ( '' !== $error_id ) {
		$control .= '<p class="vg-field__error" id="' . esc_attr( $error_id ) . '">' . esc_html( (string) $a['error'] ) . '</p>';
	}
	$control .= '</div>';

	$attrs = array(
		'class'            => vg_classes( 'vg-field', $a['class'] ),
		'data-orientation' => $a['orientation'],
	);
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	return '<div' . vg_attrs( $attrs ) . '>' . $text . $control . '</div>';
}
