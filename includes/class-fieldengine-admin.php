<?php
/**
 * The "Field Groups" admin area: post type, edit screen host for the builder app, list table.
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Admin {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'edit_form_top', array( __CLASS__, 'render_editbar' ) );
		add_action( 'edit_form_after_title', array( __CLASS__, 'render_app' ) );
		add_action( 'save_post_' . FIELDENGINE_POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'transition_post_status', array( __CLASS__, 'on_status_change' ), 10, 3 );
		add_action( 'deleted_post', array( __CLASS__, 'on_deleted' ), 10, 2 );

		add_filter( 'manage_' . FIELDENGINE_POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . FIELDENGINE_POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_post_fieldengine_duplicate', array( __CLASS__, 'duplicate' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_action( 'in_admin_header', array( __CLASS__, 'render_header' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'views_edit-' . FIELDENGINE_POST_TYPE, array( __CLASS__, 'empty_state' ) );
		add_filter( 'views_edit-' . FIELDENGINE_POST_TYPE, array( __CLASS__, 'views' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'post_states' ), 10, 2 );
		add_filter( 'screen_options_show_screen', array( __CLASS__, 'hide_screen_options' ), 10, 2 );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_text' ) );
	}

	public static function register_post_type() {
		$cap = 'manage_options';
		register_post_type(
			FIELDENGINE_POST_TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Field Groups', 'tfe-the-field-engine' ),
					'singular_name'      => __( 'Field Group', 'tfe-the-field-engine' ),
					'menu_name'          => __( 'The Field Engine', 'tfe-the-field-engine' ),
					'all_items'          => __( 'Field Groups', 'tfe-the-field-engine' ),
					'add_new'            => __( 'Add New', 'tfe-the-field-engine' ),
					'add_new_item'       => __( 'Add New Field Group', 'tfe-the-field-engine' ),
					'edit_item'          => __( 'Edit Field Group', 'tfe-the-field-engine' ),
					'new_item'           => __( 'New Field Group', 'tfe-the-field-engine' ),
					'view_item'          => __( 'View Field Group', 'tfe-the-field-engine' ),
					'search_items'       => __( 'Search Field Groups', 'tfe-the-field-engine' ),
					'not_found'          => __( 'No field groups found. Create your first one!', 'tfe-the-field-engine' ),
					'not_found_in_trash' => __( 'No field groups found in Trash.', 'tfe-the-field-engine' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_position'   => 80,
				'menu_icon'       => 'dashicons-database',
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'can_export'      => false,
				'supports'        => array( 'title' ),
				'capability_type' => array( 'fieldengine_group', 'fieldengine_groups' ),
				'map_meta_cap'    => true,
				'capabilities'    => array(
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'edit_private_posts'     => $cap,
					'edit_published_posts'   => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'delete_posts'           => $cap,
					'delete_private_posts'   => $cap,
					'delete_published_posts' => $cap,
					'delete_others_posts'    => $cap,
					'create_posts'           => $cap,
				),
			)
		);
	}

	private static function is_builder_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && FIELDENGINE_POST_TYPE === $screen->post_type;
	}

	/* ------------------------------------------------------------------ chrome */

	private static function is_plugin_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && ( FIELDENGINE_POST_TYPE === $screen->post_type || false !== strpos( (string) $screen->id, '_page_fieldengine-' ) );
	}

	private static function group_count() {
		$counts = wp_count_posts( FIELDENGINE_POST_TYPE );
		return (int) $counts->publish + (int) $counts->draft + (int) $counts->pending + (int) $counts->private;
	}

	public static function body_class( $classes ) {
		if ( ! self::is_plugin_screen() ) {
			return $classes;
		}
		$classes .= ' fieldengine-screen';
		$screen   = get_current_screen();
		if ( 'edit' === $screen->base && 0 === self::group_count() && empty( $_GET['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$classes .= ' fieldengine-is-empty';
		}
		return $classes;
	}

	/** Dark top bar with logo and navigation, shown on every plugin screen. */
	public static function render_header() {
		if ( ! self::is_plugin_screen() ) {
			return;
		}
		$screen = get_current_screen();
		$items  = array(
			array( __( 'Field Groups', 'tfe-the-field-engine' ), 'list', admin_url( 'edit.php?post_type=' . FIELDENGINE_POST_TYPE ), 'edit' === $screen->base || 'post' === $screen->base ),
			array( __( 'Post Types', 'tfe-the-field-engine' ), 'page', admin_url( 'edit.php?post_type=' . FIELDENGINE_POST_TYPE . '&page=fieldengine-post-types' ), false !== strpos( $screen->id, 'fieldengine-post-types' ) ),
			array( __( 'Taxonomies', 'tfe-the-field-engine' ), 'type-taxonomy', admin_url( 'edit.php?post_type=' . FIELDENGINE_POST_TYPE . '&page=fieldengine-taxonomies' ), false !== strpos( $screen->id, 'fieldengine-taxonomies' ) ),
			array( __( 'Options Pages', 'tfe-the-field-engine' ), 'window', admin_url( 'edit.php?post_type=' . FIELDENGINE_POST_TYPE . '&page=' . FIELDENGINE_Options_Pages::PAGE_SLUG ), false !== strpos( $screen->id, FIELDENGINE_Options_Pages::PAGE_SLUG ) ),
			array( __( 'Tools & Settings', 'tfe-the-field-engine' ), 'tools', admin_url( 'edit.php?post_type=' . FIELDENGINE_POST_TYPE . '&page=' . FIELDENGINE_Tools::PAGE_SLUG ), false !== strpos( $screen->id, FIELDENGINE_Tools::PAGE_SLUG ) ),
		);
		echo '<div class="fieldengine-topbar"><span class="fieldengine-brand"><img class="fieldengine-logo" src="' . esc_url( FIELDENGINE_URL . 'assets/img/logo.png' ) . '" alt="" /><span class="fieldengine-brand__name">The Field Engine</span></span><nav>';
		foreach ( $items as $item ) {
			printf(
				'<a href="%1$s" class="%2$s"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--%3$s" aria-hidden="true"></span>%4$s</a>',
				esc_url( $item[2] ),
				$item[3] ? 'is-active' : '',
				esc_attr( $item[1] ),
				esc_html( $item[0] )
			);
		}
		echo '</nav></div>';
	}

	/** First-run card shown instead of the empty table. */
	public static function empty_state( $views ) {
		if ( 0 === self::group_count() ) {
			$icons = array( 'type-text', 'type-repeater', 'type-image', 'type-map', 'type-date', 'type-color', 'type-link' );
			echo '<div class="fieldengine-empty-card"><div class="fieldengine-empty-card__icons">';
			foreach ( $icons as $icon ) {
				echo '<span class="fieldengine-i fieldengine-i--lg fieldengine-i--' . esc_attr( $icon ) . '" aria-hidden="true"></span>';
			}
			echo '</div><h2>' . esc_html__( 'Add Your First Field Group', 'tfe-the-field-engine' ) . '</h2><p>';
			echo esc_html__( 'Field groups collect custom fields together, and then attach those fields to edit screens.', 'tfe-the-field-engine' );
			echo '</p><a class="fieldengine-btn" href="' . esc_url( admin_url( 'post-new.php?post_type=' . FIELDENGINE_POST_TYPE ) ) . '">+ ' . esc_html__( 'Add Field Group', 'tfe-the-field-engine' ) . '</a></div>';
		}
		return $views;
	}

	/* ------------------------------------------------------------------ assets */

	public static function enqueue() {
		if ( ! self::is_builder_screen() ) {
			return;
		}
		$screen = get_current_screen();

		wp_enqueue_style( 'fieldengine-admin', FIELDENGINE_URL . 'assets/css/admin.css', array( 'fieldengine-icons' ), self::asset_version( 'assets/css/admin.css' ) );

		if ( 'post' !== $screen->base ) {
			return; // List screen only needs the stylesheet.
		}

		wp_enqueue_media();
		wp_enqueue_script( 'fieldengine-vue', FIELDENGINE_URL . 'assets/js/vendor/vue.global.prod.js', array(), '3.5.13', true );
		wp_enqueue_script( 'fieldengine-sortable', FIELDENGINE_URL . 'assets/js/vendor/Sortable.min.js', array(), '1.15.7', true );
		wp_enqueue_script( 'fieldengine-app', FIELDENGINE_URL . 'assets/js/app.js', array( 'fieldengine-vue', 'fieldengine-sortable' ), self::asset_version( 'assets/js/app.js' ), true );
		wp_add_inline_script( 'fieldengine-app', 'window.FIELDENGINE = ' . wp_json_encode( self::js_data(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
	}

	/** File mtime while WP_DEBUG is on (no stale caches while developing), plugin version otherwise. */
	private static function asset_version( $relative ) {
		$path = FIELDENGINE_DIR . $relative;
		// File time, so an updated stylesheet or script is never hidden behind a cached copy.
		return file_exists( $path ) ? FIELDENGINE_VERSION . '.' . filemtime( $path ) : FIELDENGINE_VERSION;
	}

	private static function js_data() {
		global $post;

		$is_new = ! $post || 'auto-draft' === $post->post_status || '' === (string) get_post_meta( $post->ID, FIELDENGINE_Registry::META_KEY, true );
		$config = $is_new ? FIELDENGINE_Sanitizer::defaults() : FIELDENGINE_Registry::get_config( $post->ID );

		return array(
			'config'      => $config,
			'isNew'       => $is_new,
			'types'       => FIELDENGINE_Field_Types::for_js(),
			'shortcuts'   => FIELDENGINE_Field_Types::shortcuts(),
			'categories'  => FIELDENGINE_Field_Types::categories(),
			'containers'  => FIELDENGINE_Location::containers(),
			'params'      => FIELDENGINE_Location::params(),
			'parentMenus' => FIELDENGINE_Location::parent_menus(),
			'postTypes'   => FIELDENGINE_Field_Types::post_type_options(),
			'taxonomies'  => FIELDENGINE_Field_Types::taxonomy_options(),
			'postStatuses' => FIELDENGINE_Field_Types::post_status_options(),
			'userRoles'   => FIELDENGINE_Field_Types::user_role_options(),
			'reserved'    => FIELDENGINE_Field_Types::RESERVED_CHILD_NAMES,
			'groups'      => wp_list_pluck( FIELDENGINE_Registry::get_groups(), 'title', 'key' ),
			'hideOptions' => wp_list_pluck( FIELDENGINE_Screen::hide_options(), 0 ),
		);
	}

	/* ------------------------------------------------------------------ edit screen */

	/** White strip above the builder: heading, title input (moved in by app.js), Add Field and Save Changes. */
	public static function render_editbar( $post ) {
		if ( FIELDENGINE_POST_TYPE !== $post->post_type ) {
			return;
		}
		$is_new = 'auto-draft' === $post->post_status;
		echo '<div class="fieldengine-editbar"><h1>' . esc_html( $is_new ? __( 'Add New Field Group', 'tfe-the-field-engine' ) : __( 'Edit Field Group', 'tfe-the-field-engine' ) ) . '</h1>';
		echo '<div class="fieldengine-editbar__title"></div><div class="fieldengine-editbar__actions">';
		if ( ! $is_new && current_user_can( 'delete_post', $post->ID ) ) {
			echo '<a class="fieldengine-editbar__trash" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">' . esc_html__( 'Move to Trash', 'tfe-the-field-engine' ) . '</a>';
		}
		echo '<button type="button" class="fieldengine-btn-outline" data-fieldengine="add-field"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--plus" aria-hidden="true"></span>' . esc_html__( 'Add Field', 'tfe-the-field-engine' ) . '</button>';
		echo '<button type="button" class="fieldengine-btn-solid" data-fieldengine="save">' . esc_html__( 'Save Changes', 'tfe-the-field-engine' ) . '</button>';
		echo '</div></div>';
	}

	public static function render_app( $post ) {
		if ( FIELDENGINE_POST_TYPE !== $post->post_type ) {
			return;
		}
		wp_nonce_field( 'fieldengine_save_group', 'fieldengine_nonce' );
		echo '<input type="hidden" name="fieldengine_config" id="fieldengine-config" value="" />';
		echo '<div id="fieldengine-app" class="fieldengine-app" v-cloak>';
		echo '<p class="fieldengine-loading">' . esc_html__( 'Loading the field builder…', 'tfe-the-field-engine' ) . '</p>';
		echo '<noscript><p>' . esc_html__( 'The field builder needs JavaScript.', 'tfe-the-field-engine' ) . '</p></noscript>';
		echo '</div>';
	}

	public static function title_placeholder( $title, $post ) {
		return FIELDENGINE_POST_TYPE === $post->post_type ? __( 'Field group title', 'tfe-the-field-engine' ) : $title;
	}

	/** "The Field Engine 1.0.1" in the admin footer of the plugin's screens. */
	public static function footer_text( $text ) {
		if ( ! self::is_plugin_screen() ) {
			return $text;
		}
		return esc_html( 'The Field Engine ' . FIELDENGINE_VERSION );
	}

	public static function hide_screen_options( $show, $screen ) {
		return FIELDENGINE_POST_TYPE === $screen->post_type && 'post' === $screen->base ? false : $show;
	}

	public static function messages( $messages ) {
		$messages[ FIELDENGINE_POST_TYPE ] = array(
			0  => '',
			1  => __( 'Field group updated.', 'tfe-the-field-engine' ),
			2  => __( 'Field group updated.', 'tfe-the-field-engine' ),
			3  => __( 'Field group updated.', 'tfe-the-field-engine' ),
			4  => __( 'Field group updated.', 'tfe-the-field-engine' ),
			5  => __( 'Field group restored.', 'tfe-the-field-engine' ),
			6  => __( 'Field group published. Its fields are live.', 'tfe-the-field-engine' ),
			7  => __( 'Field group saved.', 'tfe-the-field-engine' ),
			8  => __( 'Field group submitted.', 'tfe-the-field-engine' ),
			9  => __( 'Field group scheduled.', 'tfe-the-field-engine' ),
			10 => __( 'Field group draft updated. Publish it to make its fields live.', 'tfe-the-field-engine' ),
		);
		return $messages;
	}

	/* ------------------------------------------------------------------ saving */

	public static function save( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['fieldengine_nonce'], $_POST['fieldengine_config'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fieldengine_nonce'] ) ), 'fieldengine_save_group' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// The raw JSON is decoded here and every leaf is whitelisted/sanitized by FIELDENGINE_Sanitizer.
		$raw = json_decode( wp_unslash( $_POST['fieldengine_config'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! is_array( $raw ) ) {
			return;
		}

		// The group key is generated once and must never change afterwards.
		$existing = (string) get_post_meta( $post_id, FIELDENGINE_Registry::META_KEY, true );
		if ( '' !== $existing ) {
			$old        = json_decode( $existing, true );
			$raw['key'] = is_array( $old ) && ! empty( $old['key'] ) ? $old['key'] : '';
		} else {
			$raw['key'] = '';
		}

		FIELDENGINE_Registry::save_config( $post_id, $raw );
		FIELDENGINE_Registry::rebuild();

		/** Fires after a field group was saved in the builder (local JSON listens here). */
		do_action( 'fieldengine_group_saved', $post_id );
	}

	public static function on_status_change( $new_status, $old_status, $post ) {
		if ( FIELDENGINE_POST_TYPE === $post->post_type && $new_status !== $old_status ) {
			FIELDENGINE_Registry::rebuild();
		}
	}

	public static function on_deleted( $post_id, $post = null ) {
		$post = $post ? $post : get_post( $post_id );
		if ( $post && FIELDENGINE_POST_TYPE === $post->post_type ) {
			FIELDENGINE_Registry::rebuild();
		}
	}

	/* ------------------------------------------------------------------ list table */

	public static function columns( $columns ) {
		return array(
			'cb'              => $columns['cb'],
			'title'           => __( 'Title', 'tfe-the-field-engine' ),
			'fieldengine_description' => __( 'Description', 'tfe-the-field-engine' ),
			'fieldengine_key'         => __( 'Key', 'tfe-the-field-engine' ),
			'fieldengine_location'    => __( 'Location', 'tfe-the-field-engine' ),
			'fieldengine_fields'      => __( 'Fields', 'tfe-the-field-engine' ),
		);
	}

	public static function column( $column, $post_id ) {
		$config = FIELDENGINE_Registry::get_config( $post_id );

		switch ( $column ) {
			case 'fieldengine_description':
				echo '' !== trim( $config['description'] ) ? esc_html( $config['description'] ) : '<span class="fieldengine-muted">—</span>';
				break;

			case 'fieldengine_key':
				echo '' !== $config['key']
					? '<span class="fieldengine-cell"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--key" aria-hidden="true"></span>' . esc_html( $config['key'] ) . '</span>'
					: '<span class="fieldengine-muted">—</span>';
				break;

			case 'fieldengine_location':
				$containers = FIELDENGINE_Location::containers();
				$shown      = 0;
				foreach ( FIELDENGINE_Location::targets( $config ) as $target ) {
					if ( ! isset( $containers[ $target['container'] ] ) ) {
						continue;
					}
					$type = $containers[ $target['container'] ];
					// Each location type on its own line, with its rules underneath; OR-sets split by a quiet "or".
					$detail = implode(
						' <span class="fieldengine-or">' . esc_html__( 'or', 'tfe-the-field-engine' ) . '</span> ',
						array_map( 'esc_html', explode( ' — or — ', FIELDENGINE_Location::summary_one( $target['container'], $target['location'], $config ) ) )
					);
					printf(
						'<div class="fieldengine-loc"><span class="fieldengine-cell"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--%1$s" aria-hidden="true"></span>%2$s</span><div class="fieldengine-cell__detail">%3$s</div></div>',
						esc_attr( $type['icon'] ),
						esc_html( $type['short'] ),
						$detail // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts escaped above.
					);
					++$shown;
				}
				if ( ! $shown ) {
					echo '<span class="fieldengine-muted">—</span>';
				}
				break;

			case 'fieldengine_fields':
				$count = 0;
				foreach ( $config['fields'] as $field ) {
					if ( 'tab' !== $field['type'] ) {
						++$count;
					}
				}
				echo esc_html( number_format_i18n( $count ) );
				break;
		}
	}

	/** Published groups are live, drafts are not: say so the way the Active/Inactive views do. */
	public static function views( $views ) {
		$labels = array(
			'publish' => __( 'Active', 'tfe-the-field-engine' ),
			'draft'   => __( 'Inactive', 'tfe-the-field-engine' ),
		);
		foreach ( $labels as $status => $label ) {
			if ( isset( $views[ $status ] ) ) {
				$views[ $status ] = preg_replace( '/>[^<]*(<span class="count">)/', '>' . $label . ' $1', $views[ $status ], 1 );
			}
		}
		return $views;
	}

	/** A published group switched off in its settings shows "Inactive" next to the title (drafts already say "Draft"). */
	public static function post_states( $states, $post ) {
		if ( FIELDENGINE_POST_TYPE === $post->post_type && 'publish' === $post->post_status && ! FIELDENGINE_Registry::get_config( $post->ID )['active'] ) {
			$states['fieldengine_inactive'] = __( 'Inactive', 'tfe-the-field-engine' );
		}
		return $states;
	}

	public static function row_actions( $actions, $post ) {
		if ( FIELDENGINE_POST_TYPE !== $post->post_type ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'], $actions['view'] );

		if ( 'trash' !== $post->post_status && current_user_can( 'edit_post', $post->ID ) ) {
			$url = wp_nonce_url(
				admin_url( 'admin-post.php?action=fieldengine_duplicate&post=' . (int) $post->ID ),
				'fieldengine_duplicate_' . $post->ID
			);
			$actions['fieldengine_duplicate'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate', 'tfe-the-field-engine' ) . '</a>';
		}
		return $actions;
	}

	public static function duplicate() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'fieldengine_duplicate_' . $id );

		$source = get_post( $id );
		if ( ! $source || FIELDENGINE_POST_TYPE !== $source->post_type || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to duplicate this field group.', 'tfe-the-field-engine' ), '', array( 'response' => 403 ) );
		}

		$new_id = wp_insert_post(
			array(
				'post_type'   => FIELDENGINE_POST_TYPE,
				'post_status' => 'draft',
				/* translators: %s: original field group title */
				'post_title'  => sprintf( __( '%s (copy)', 'tfe-the-field-engine' ), $source->post_title ),
			),
			true
		);
		if ( is_wp_error( $new_id ) ) {
			wp_die( esc_html( $new_id->get_error_message() ) );
		}

		$config        = FIELDENGINE_Registry::get_config( $id );
		$config['key'] = ''; // A fresh key is generated for the copy.
		FIELDENGINE_Registry::save_config( $new_id, $config );

		wp_safe_redirect( get_edit_post_link( $new_id, 'raw' ) );
		exit;
	}
}
