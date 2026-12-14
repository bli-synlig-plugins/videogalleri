<?php
/* wpui cpt-editor@3.1.0 */
/**
 * CPT editor layout and publish box.
 *
 * vgui_cpt_editor() and vgui_publish_box() are the markup. vgui_cpt_editor_screen()
 * takes over post.php for chosen post types (ported from Lokale tjenestesider):
 * body class vgui-screen-editor, WP title/editor/metaboxes hidden, the editor
 * printed from edit_form_after_title, and saving through the save bar.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Editor layout: title card, main column and a 280px sticky sidebar from 960px.
 *
 * @param array        $args {
 *     @type string $title             Title value.
 *     @type string $title_name        name on the title input. Default post_title.
 *     @type string $title_field       data-field on the title input. Default post_title.
 *     @type string $title_label       Accessible name of the title input (visually hidden). Default "Tittel".
 *     @type string $title_placeholder Placeholder. Default "Legg til tittel".
 *     @type string $permalink         Full URL shown under the title. Empty: no link line.
 *     @type string $sidebar           Sidebar HTML, usually vgui_publish_box().
 *     @type string $sidebar_label     aria-label of the sidebar. Default "Publisering".
 *     @type bool   $wrap              Wrap in .vgui-admin (needed on post.php). Default true.
 *     @type array  $save_bar          Arguments for vgui_save_bar(), printed inside the wrapper so it
 *                                     tracks this editor. Null: no save bar. Default null.
 *     @type string $class             Extra class on the layout.
 * }
 * @param string|array $children Main column content (cards, tabs, repeater).
 * @return string
 */
function vgui_cpt_editor( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'title'             => '',
			'title_name'        => 'post_title',
			'title_field'       => 'post_title',
			'title_label'       => __( 'Tittel', 'videogalleri' ),
			'title_placeholder' => __( 'Legg til tittel', 'videogalleri' ),
			'permalink'         => '',
			'permalink_label'   => __( 'Lenke:', 'videogalleri' ),
			'sidebar'           => '',
			'sidebar_label'     => __( 'Publisering', 'videogalleri' ),
			'wrap'              => true,
			'save_bar'          => null,
			'class'             => '',
		)
	);

	$title_id = vgui_uid( 'cpt-title' );
	$input    = array(
		'type'         => 'text',
		'id'           => $title_id,
		'class'        => 'vgui-cpt-title__input',
		'name'         => (string) $a['title_name'],
		'value'        => (string) $a['title'],
		'placeholder'  => (string) $a['title_placeholder'],
		'autocomplete' => 'off',
	);
	if ( '' !== (string) $a['title_field'] ) {
		$input['data-field'] = (string) $a['title_field'];
	}

	$main  = '<div class="vgui-card vgui-cpt-title">';
	$main .= '<label class="vgui-sr-only" for="' . esc_attr( $title_id ) . '">' . esc_html( (string) $a['title_label'] ) . '</label>';
	$main .= '<input' . vgui_attrs( $input ) . ' />';
	if ( '' !== (string) $a['permalink'] ) {
		$main .= '<p class="vgui-cpt-title__permalink"><span>' . esc_html( (string) $a['permalink_label'] ) . '</span> ';
		$main .= '<a href="' . esc_url( (string) $a['permalink'] ) . '">' . esc_html( (string) $a['permalink'] ) . '</a></p>';
	}
	$main .= '</div>';
	$main .= vgui_render_children( $children );

	$html  = '<div class="' . esc_attr( vgui_classes( 'vgui-cpt-layout', $a['class'] ) ) . '">';
	$html .= '<div class="vgui-cpt-main">' . $main . '</div>';
	if ( '' !== (string) $a['sidebar'] ) {
		$html .= '<aside class="vgui-cpt-sidebar" aria-label="' . esc_attr( (string) $a['sidebar_label'] ) . '">' . (string) $a['sidebar'] . '</aside>';
	}
	$html .= '</div>';

	if ( is_array( $a['save_bar'] ) ) {
		$html .= vgui_save_bar( $a['save_bar'] );
	}
	if ( $a['wrap'] ) {
		$html = '<div class="vgui-admin vgui-cpt">' . $html . '</div>';
	}
	return $html;
}

/**
 * Takes over post.php / post-new.php for the given post types.
 *
 * Ported from Lokale tjenestesider (LTS_Editor + LTS_Meta):
 * - admin_body_class adds vgui-screen-editor on those screens (tokens and the hiding CSS key on it).
 * - The block editor is turned off for the types (use_block_editor_for_post_type). Registering the
 *   type with show_in_rest => false and without 'editor' support does the same and is preferred.
 * - submitdiv, slugdiv and postimagediv are removed; cpt-editor.css hides #titlediv, the classic
 *   editor and the remaining metabox columns.
 * - The render callback's HTML is printed from edit_form_after_title, inside form#post.
 * - cpt-editor.js turns off WP's own beforeunload warning and autosave, and sends a submit of
 *   form#post (Enter in a field) to the save bar instead.
 *
 * Saving: register the save action with vgui_ajax_register( array( 'capability' => 'edit_post', … ) )
 * and call wp_update_post() / update_post_meta() in the callback so save_post runs. Plugins that
 * read $_POST in save_post (ACF, SEO plugins, WPML) do not see these fields.
 *
 * Call it early (plugins_loaded or init), not on the screen itself.
 *
 * @param array $args {
 *     @type string[] $post_types        Post types to take over. Required.
 *     @type callable $render            function ( WP_Post $post ): string. Usually returns
 *                                       vgui_cpt_editor( array( …, 'save_bar' => array( 'action' => …, 'post_id' => $post->ID ) ) ).
 *     @type string[] $remove_meta_boxes Meta box ids to remove (context is found automatically).
 *                                       Default submitdiv, slugdiv, postimagediv.
 * }
 * @return bool False when the arguments are unusable.
 */
function vgui_cpt_editor_screen( array $args ) {
	$a = wp_parse_args(
		$args,
		array(
			'post_types'        => array(),
			'render'            => null,
			'remove_meta_boxes' => array( 'submitdiv', 'slugdiv', 'postimagediv' ),
		)
	);

	$types = array_values( array_filter( array_map( 'strval', (array) $a['post_types'] ) ) );
	if ( empty( $types ) || ! is_callable( $a['render'] ) ) {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'vgui_cpt_editor_screen trenger post_types og en render-callback.', 'videogalleri' ), '2.1.0' );
		return false;
	}

	$is_ours = function () use ( $types ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && 'post' === $screen->base && in_array( (string) $screen->post_type, $types, true );
	};

	add_filter(
		'admin_body_class',
		function ( $classes ) use ( $is_ours ) {
			return $is_ours() ? $classes . ' vgui-screen-editor' : $classes;
		}
	);

	add_filter(
		'use_block_editor_for_post_type',
		function ( $use_block_editor, $post_type ) use ( $types ) {
			return in_array( (string) $post_type, $types, true ) ? false : $use_block_editor;
		},
		10,
		2
	);

	$boxes = array_values( array_filter( array_map( 'strval', (array) $a['remove_meta_boxes'] ) ) );
	add_action(
		'add_meta_boxes',
		function () use ( $types, $boxes ) {
			foreach ( $types as $type ) {
				foreach ( $boxes as $box ) {
					foreach ( array( 'normal', 'side', 'advanced' ) as $context ) {
						remove_meta_box( $box, $type, $context );
					}
				}
			}
		},
		99
	);

	$render = $a['render'];
	add_action(
		'edit_form_after_title',
		function ( $post ) use ( $types, $render ) {
			if ( ! is_object( $post ) || ! in_array( (string) $post->post_type, $types, true ) ) {
				return;
			}
			vgui_e( (string) call_user_func( $render, $post ) );
		}
	);

	return true;
}

/**
 * Publish box: slug, status, date, Preview / Update and Move to trash.
 *
 * The Update button carries data-vgui-save, so the save bar on the page saves
 * through its AJAX action when it is clicked (also when nothing changed).
 *
 * @param array        $args {
 *     @type string $title        Card title. Default "Publisering".
 *     @type string $status       Current status. Default draft.
 *     @type array  $statuses     value => label. Default draft, pending, publish, private.
 *     @type string $status_field data-field for the status. Default post_status.
 *     @type string $slug         Slug value. Empty and null: the slug field is left out when null.
 *     @type string $slug_field   data-field for the slug. Default post_name.
 *     @type string $date         Ready-made date text, for example from wp_date(). Empty: not shown.
 *     @type string $date_label   Default "Publisert".
 *     @type string $preview_url  Preview link. Empty: no preview button.
 *     @type string $trash_url    Trash link (get_delete_post_link()). Empty: not shown.
 *     @type array  $labels       slug, status, preview, submit, trash, actions.
 * }
 * @param string|array $children Extra fields between status and the date.
 * @return string
 */
function vgui_publish_box( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'title'        => __( 'Publisering', 'videogalleri' ),
			'status'       => 'draft',
			'statuses'     => array(),
			'status_field' => 'post_status',
			'slug'         => null,
			'slug_field'   => 'post_name',
			'date'         => '',
			'date_label'   => __( 'Publisert', 'videogalleri' ),
			'preview_url'  => '',
			'trash_url'    => '',
			'labels'       => array(),
		)
	);

	$labels = wp_parse_args(
		is_array( $a['labels'] ) ? $a['labels'] : array(),
		array(
			'slug'    => __( 'Slug', 'videogalleri' ),
			'status'  => __( 'Status', 'videogalleri' ),
			'preview' => __( 'Forhåndsvis', 'videogalleri' ),
			'submit'  => __( 'Oppdater', 'videogalleri' ),
			'trash'   => __( 'Flytt til papirkurven', 'videogalleri' ),
			'actions' => __( 'Publiseringshandlinger', 'videogalleri' ),
		)
	);

	$statuses = is_array( $a['statuses'] ) && ! empty( $a['statuses'] ) ? $a['statuses'] : array(
		'draft'   => __( 'Kladd', 'videogalleri' ),
		'pending' => __( 'Venter på gjennomgang', 'videogalleri' ),
		'publish' => __( 'Publisert', 'videogalleri' ),
		'private' => __( 'Privat', 'videogalleri' ),
	);
	$options  = array();
	foreach ( $statuses as $value => $label ) {
		$options[] = array(
			'value' => (string) $value,
			'label' => (string) $label,
		);
	}

	$fields = '';
	if ( null !== $a['slug'] ) {
		$fields .= vgui_field(
			array( 'label' => (string) $labels['slug'] ),
			vgui_input(
				array(
					'name'       => 'post_name',
					'value'      => (string) $a['slug'],
					'data_field' => (string) $a['slug_field'],
				)
			)
		);
	}
	$fields .= vgui_field(
		array( 'label' => (string) $labels['status'] ),
		vgui_select(
			array(
				'name'       => 'post_status',
				'value'      => (string) $a['status'],
				'options'    => $options,
				'data_field' => (string) $a['status_field'],
			)
		)
	);
	$fields .= vgui_render_children( $children );
	if ( '' !== (string) $a['date'] ) {
		$fields .= '<p class="vgui-publish-box__date"><span>' . esc_html( (string) $a['date_label'] ) . '</span> ' . esc_html( (string) $a['date'] ) . '</p>';
	}

	$buttons = '';
	if ( '' !== (string) $a['preview_url'] ) {
		$buttons .= vgui_button(
			array(
				'label'   => (string) $labels['preview'],
				'variant' => 'secondary',
				'href'    => (string) $a['preview_url'],
				'class'   => 'vgui-publish-box__preview',
			)
		);
	}
	$buttons .= vgui_button(
		array(
			'label'   => (string) $labels['submit'],
			'variant' => 'primary',
			'class'   => 'vgui-publish-box__submit',
			'attrs'   => array( 'data-vgui-save' => 'true' ),
		)
	);

	$footer  = '';
	$footer .= '<div class="vgui-publish-box__actions" role="group" aria-label="' . esc_attr( (string) $labels['actions'] ) . '">' . $buttons . '</div>';
	if ( '' !== (string) $a['trash_url'] ) {
		$footer .= '<a class="vgui-publish-box__trash" href="' . esc_url( (string) $a['trash_url'] ) . '">' . esc_html( (string) $labels['trash'] ) . '</a>';
	}

	$html  = '<div class="vgui-card vgui-publish-box">';
	$html .= '<div class="vgui-card__header"><h2 class="vgui-card__title">' . esc_html( (string) $a['title'] ) . '</h2></div>';
	$html .= '<div class="vgui-card__content vgui-publish-box__fields">' . $fields . '</div>';
	$html .= '<div class="vgui-card__footer vgui-publish-box__footer">' . $footer . '</div>';
	$html .= '</div>';
	return $html;
}
