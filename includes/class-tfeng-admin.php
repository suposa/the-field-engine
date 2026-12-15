<?php
/**
 * The "Field Groups" admin area: post type, edit screen host for the builder app, list table.
 */

defined( 'ABSPATH' ) || exit;

class TFENG_Admin {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'edit_form_top', array( __CLASS__, 'render_editbar' ) );
		add_action( 'edit_form_after_title', array( __CLASS__, 'render_app' ) );
		add_action( 'save_post_' . TFENG_POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'transition_post_status', array( __CLASS__, 'on_status_change' ), 10, 3 );
		add_action( 'deleted_post', array( __CLASS__, 'on_deleted' ), 10, 2 );

		add_filter( 'manage_' . TFENG_POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . TFENG_POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_post_tfeng_duplicate', array( __CLASS__, 'duplicate' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_action( 'in_admin_header', array( __CLASS__, 'render_header' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'views_edit-' . TFENG_POST_TYPE, array( __CLASS__, 'empty_state' ) );
		add_filter( 'views_edit-' . TFENG_POST_TYPE, array( __CLASS__, 'views' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'post_states' ), 10, 2 );
		add_filter( 'screen_options_show_screen', array( __CLASS__, 'hide_screen_options' ), 10, 2 );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_text' ) );
	}

	public static function register_post_type() {
		$cap = 'manage_options';
		register_post_type(
			TFENG_POST_TYPE,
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
				'capability_type' => array( 'tfeng_field_group', 'tfeng_field_groups' ),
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
		return $screen && TFENG_POST_TYPE === $screen->post_type;
	}

	/* ------------------------------------------------------------------ chrome */

	private static function is_plugin_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && ( TFENG_POST_TYPE === $screen->post_type || false !== strpos( (string) $screen->id, '_page_tfeng-' ) );
	}

	private static function group_count() {
		$counts = wp_count_posts( TFENG_POST_TYPE );
		return (int) $counts->publish + (int) $counts->draft + (int) $counts->pending + (int) $counts->private;
	}

	public static function body_class( $classes ) {
		if ( ! self::is_plugin_screen() ) {
			return $classes;
		}
		$classes .= ' tfeng-screen';
		$screen   = get_current_screen();
		if ( 'edit' === $screen->base && 0 === self::group_count() && empty( $_GET['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$classes .= ' tfeng-is-empty';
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
			array( __( 'Field Groups', 'tfe-the-field-engine' ), 'list', admin_url( 'edit.php?post_type=' . TFENG_POST_TYPE ), 'edit' === $screen->base || 'post' === $screen->base ),
			array( __( 'Post Types', 'tfe-the-field-engine' ), 'page', admin_url( 'edit.php?post_type=' . TFENG_POST_TYPE . '&page=tfeng-post-types' ), false !== strpos( $screen->id, 'tfeng-post-types' ) ),
			array( __( 'Taxonomies', 'tfe-the-field-engine' ), 'type-taxonomy', admin_url( 'edit.php?post_type=' . TFENG_POST_TYPE . '&page=tfeng-taxonomies' ), false !== strpos( $screen->id, 'tfeng-taxonomies' ) ),
			array( __( 'Options Pages', 'tfe-the-field-engine' ), 'window', admin_url( 'edit.php?post_type=' . TFENG_POST_TYPE . '&page=' . TFENG_Options_Pages::PAGE_SLUG ), false !== strpos( $screen->id, TFENG_Options_Pages::PAGE_SLUG ) ),
			array( __( 'Tools & Settings', 'tfe-the-field-engine' ), 'tools', admin_url( 'edit.php?post_type=' . TFENG_POST_TYPE . '&page=' . TFENG_Tools::PAGE_SLUG ), false !== strpos( $screen->id, TFENG_Tools::PAGE_SLUG ) ),
		);
		echo '<div class="tfeng-topbar"><span class="tfeng-brand"><img class="tfeng-logo" src="' . esc_url( TFENG_URL . 'assets/img/logo.png' ) . '" alt="" /><span class="tfeng-brand__name">The Field Engine</span></span><nav>';
		foreach ( $items as $item ) {
			printf(
				'<a href="%1$s" class="%2$s"><span class="tfeng-i tfeng-i--sm tfeng-i--%3$s" aria-hidden="true"></span>%4$s</a>',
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
			echo '<div class="tfeng-empty-card"><div class="tfeng-empty-card__icons">';
			foreach ( $icons as $icon ) {
				echo '<span class="tfeng-i tfeng-i--lg tfeng-i--' . esc_attr( $icon ) . '" aria-hidden="true"></span>';
			}
			echo '</div><h2>' . esc_html__( 'Add Your First Field Group', 'tfe-the-field-engine' ) . '</h2><p>';
			echo esc_html__( 'Field groups collect custom fields together, and then attach those fields to edit screens.', 'tfe-the-field-engine' );
			echo '</p><a class="tfeng-btn" href="' . esc_url( admin_url( 'post-new.php?post_type=' . TFENG_POST_TYPE ) ) . '">+ ' . esc_html__( 'Add Field Group', 'tfe-the-field-engine' ) . '</a></div>';
		}
		return $views;
	}

	/* ------------------------------------------------------------------ assets */

	public static function enqueue() {
		if ( ! self::is_builder_screen() ) {
			return;
		}
		$screen = get_current_screen();

		wp_enqueue_style( 'tfeng-admin', TFENG_URL . 'assets/css/admin.css', array( 'tfeng-icons' ), self::asset_version( 'assets/css/admin.css' ) );

		if ( 'post' !== $screen->base ) {
			return; // List screen only needs the stylesheet.
		}

		wp_enqueue_media();
		wp_enqueue_script( 'tfeng-vue', TFENG_URL . 'assets/js/vendor/vue.global.prod.js', array(), '3.5.13', true );
		wp_enqueue_script( 'tfeng-sortable', TFENG_URL . 'assets/js/vendor/Sortable.min.js', array(), '1.15.7', true );
		wp_enqueue_script( 'tfeng-app', TFENG_URL . 'assets/js/app.js', array( 'tfeng-vue', 'tfeng-sortable' ), self::asset_version( 'assets/js/app.js' ), true );
		wp_add_inline_script( 'tfeng-app', 'window.TFENG = ' . wp_json_encode( self::js_data(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
	}

	/** File mtime while WP_DEBUG is on (no stale caches while developing), plugin version otherwise. */
	private static function asset_version( $relative ) {
		$path = TFENG_DIR . $relative;
		// File time, so an updated stylesheet or script is never hidden behind a cached copy.
		return file_exists( $path ) ? TFENG_VERSION . '.' . filemtime( $path ) : TFENG_VERSION;
	}

	private static function js_data() {
		global $post;

		$is_new = ! $post || 'auto-draft' === $post->post_status || '' === (string) get_post_meta( $post->ID, TFENG_Registry::META_KEY, true );
		$config = $is_new ? TFENG_Sanitizer::defaults() : TFENG_Registry::get_config( $post->ID );

		return array(
			'config'      => $config,
			'isNew'       => $is_new,
			'types'       => TFENG_Field_Types::for_js(),
			'shortcuts'   => TFENG_Field_Types::shortcuts(),
			'categories'  => TFENG_Field_Types::categories(),
			'containers'  => TFENG_Location::containers(),
			'params'      => TFENG_Location::params(),
			'parentMenus' => TFENG_Location::parent_menus(),
			'postTypes'   => TFENG_Field_Types::post_type_options(),
			'taxonomies'  => TFENG_Field_Types::taxonomy_options(),
			'postStatuses' => TFENG_Field_Types::post_status_options(),
			'userRoles'   => TFENG_Field_Types::user_role_options(),
			'reserved'    => TFENG_Field_Types::RESERVED_CHILD_NAMES,
			'groups'      => wp_list_pluck( TFENG_Registry::get_groups(), 'title', 'key' ),
			'hideOptions' => wp_list_pluck( TFENG_Screen::hide_options(), 0 ),
		);
	}

	/* ------------------------------------------------------------------ edit screen */

	/** White strip above the builder: heading, title input (moved in by app.js), Add Field and Save Changes. */
	public static function render_editbar( $post ) {
		if ( TFENG_POST_TYPE !== $post->post_type ) {
			return;
		}
		$is_new = 'auto-draft' === $post->post_status;
		echo '<div class="tfeng-editbar"><h1>' . esc_html( $is_new ? __( 'Add New Field Group', 'tfe-the-field-engine' ) : __( 'Edit Field Group', 'tfe-the-field-engine' ) ) . '</h1>';
		echo '<div class="tfeng-editbar__title"></div><div class="tfeng-editbar__actions">';
		if ( ! $is_new && current_user_can( 'delete_post', $post->ID ) ) {
			echo '<a class="tfeng-editbar__trash" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">' . esc_html__( 'Move to Trash', 'tfe-the-field-engine' ) . '</a>';
		}
		echo '<button type="button" class="tfeng-btn-outline" data-tfeng="add-field"><span class="tfeng-i tfeng-i--sm tfeng-i--plus" aria-hidden="true"></span>' . esc_html__( 'Add Field', 'tfe-the-field-engine' ) . '</button>';
		echo '<button type="button" class="tfeng-btn-solid" data-tfeng="save">' . esc_html__( 'Save Changes', 'tfe-the-field-engine' ) . '</button>';
		echo '</div></div>';
	}

	public static function render_app( $post ) {
		if ( TFENG_POST_TYPE !== $post->post_type ) {
			return;
		}
		wp_nonce_field( 'tfeng_save_group', 'tfeng_nonce' );
		echo '<input type="hidden" name="tfeng_config" id="tfeng-config" value="" />';
		echo '<div id="tfeng-app" class="tfeng-app" v-cloak>';
		echo '<p class="tfeng-loading">' . esc_html__( 'Loading the field builder…', 'tfe-the-field-engine' ) . '</p>';
		echo '<noscript><p>' . esc_html__( 'The field builder needs JavaScript.', 'tfe-the-field-engine' ) . '</p></noscript>';
		echo '</div>';
	}

	public static function title_placeholder( $title, $post ) {
		return TFENG_POST_TYPE === $post->post_type ? __( 'Field group title', 'tfe-the-field-engine' ) : $title;
	}

	/** "The Field Engine 1.0.1" in the admin footer of the plugin's screens. */
	public static function footer_text( $text ) {
		if ( ! self::is_plugin_screen() ) {
			return $text;
		}
		return esc_html( 'The Field Engine ' . TFENG_VERSION );
	}

	public static function hide_screen_options( $show, $screen ) {
		return TFENG_POST_TYPE === $screen->post_type && 'post' === $screen->base ? false : $show;
	}

	public static function messages( $messages ) {
		$messages[ TFENG_POST_TYPE ] = array(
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
		if ( ! isset( $_POST['tfeng_nonce'], $_POST['tfeng_config'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tfeng_nonce'] ) ), 'tfeng_save_group' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// The raw JSON is decoded here and every leaf is whitelisted/sanitized by TFENG_Sanitizer.
		$raw = json_decode( wp_unslash( $_POST['tfeng_config'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! is_array( $raw ) ) {
			return;
		}

		// The group key is generated once and must never change afterwards.
		$existing = (string) get_post_meta( $post_id, TFENG_Registry::META_KEY, true );
		if ( '' !== $existing ) {
			$old        = json_decode( $existing, true );
			$raw['key'] = is_array( $old ) && ! empty( $old['key'] ) ? $old['key'] : '';
		} else {
			$raw['key'] = '';
		}

		TFENG_Registry::save_config( $post_id, $raw );
		TFENG_Registry::rebuild();

		/** Fires after a field group was saved in the builder (local JSON listens here). */
		do_action( 'tfeng_group_saved', $post_id );
	}

	public static function on_status_change( $new_status, $old_status, $post ) {
		if ( TFENG_POST_TYPE === $post->post_type && $new_status !== $old_status ) {
			TFENG_Registry::rebuild();
		}
	}

	public static function on_deleted( $post_id, $post = null ) {
		$post = $post ? $post : get_post( $post_id );
		if ( $post && TFENG_POST_TYPE === $post->post_type ) {
			TFENG_Registry::rebuild();
		}
	}

	/* ------------------------------------------------------------------ list table */

	public static function columns( $columns ) {
		return array(
			'cb'              => $columns['cb'],
			'title'           => __( 'Title', 'tfe-the-field-engine' ),
			'tfeng_description' => __( 'Description', 'tfe-the-field-engine' ),
			'tfeng_key'         => __( 'Key', 'tfe-the-field-engine' ),
			'tfeng_location'    => __( 'Location', 'tfe-the-field-engine' ),
			'tfeng_fields'      => __( 'Fields', 'tfe-the-field-engine' ),
		);
	}

	public static function column( $column, $post_id ) {
		$config = TFENG_Registry::get_config( $post_id );

		switch ( $column ) {
			case 'tfeng_description':
				echo '' !== trim( $config['description'] ) ? esc_html( $config['description'] ) : '<span class="tfeng-muted">—</span>';
				break;

			case 'tfeng_key':
				echo '' !== $config['key']
					? '<span class="tfeng-cell"><span class="tfeng-i tfeng-i--sm tfeng-i--key" aria-hidden="true"></span>' . esc_html( $config['key'] ) . '</span>'
					: '<span class="tfeng-muted">—</span>';
				break;

			case 'tfeng_location':
				$containers = TFENG_Location::containers();
				$shown      = 0;
				foreach ( TFENG_Location::targets( $config ) as $target ) {
					if ( ! isset( $containers[ $target['container'] ] ) ) {
						continue;
					}
					$type = $containers[ $target['container'] ];
					// Each location type on its own line, with its rules underneath; OR-sets split by a quiet "or".
					$detail = implode(
						' <span class="tfeng-or">' . esc_html__( 'or', 'tfe-the-field-engine' ) . '</span> ',
						array_map( 'esc_html', explode( ' — or — ', TFENG_Location::summary_one( $target['container'], $target['location'], $config ) ) )
					);
					printf(
						'<div class="tfeng-loc"><span class="tfeng-cell"><span class="tfeng-i tfeng-i--sm tfeng-i--%1$s" aria-hidden="true"></span>%2$s</span><div class="tfeng-cell__detail">%3$s</div></div>',
						esc_attr( $type['icon'] ),
						esc_html( $type['short'] ),
						$detail // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts escaped above.
					);
					++$shown;
				}
				if ( ! $shown ) {
					echo '<span class="tfeng-muted">—</span>';
				}
				break;

			case 'tfeng_fields':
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
		if ( TFENG_POST_TYPE === $post->post_type && 'publish' === $post->post_status && ! TFENG_Registry::get_config( $post->ID )['active'] ) {
			$states['tfeng_inactive'] = __( 'Inactive', 'tfe-the-field-engine' );
		}
		return $states;
	}

	public static function row_actions( $actions, $post ) {
		if ( TFENG_POST_TYPE !== $post->post_type ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'], $actions['view'] );

		if ( 'trash' !== $post->post_status && current_user_can( 'edit_post', $post->ID ) ) {
			$url = wp_nonce_url(
				admin_url( 'admin-post.php?action=tfeng_duplicate&post=' . (int) $post->ID ),
				'tfeng_duplicate_' . $post->ID
			);
			$actions['tfeng_duplicate'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate', 'tfe-the-field-engine' ) . '</a>';
		}
		return $actions;
	}

	public static function duplicate() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'tfeng_duplicate_' . $id );

		$source = get_post( $id );
		if ( ! $source || TFENG_POST_TYPE !== $source->post_type || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to duplicate this field group.', 'tfe-the-field-engine' ), '', array( 'response' => 403 ) );
		}

		$new_id = wp_insert_post(
			array(
				'post_type'   => TFENG_POST_TYPE,
				'post_status' => 'draft',
				/* translators: %s: original field group title */
				'post_title'  => sprintf( __( '%s (copy)', 'tfe-the-field-engine' ), $source->post_title ),
			),
			true
		);
		if ( is_wp_error( $new_id ) ) {
			wp_die( esc_html( $new_id->get_error_message() ) );
		}

		$config        = TFENG_Registry::get_config( $id );
		$config['key'] = ''; // A fresh key is generated for the copy.
		TFENG_Registry::save_config( $new_id, $config );

		wp_safe_redirect( get_edit_post_link( $new_id, 'raw' ) );
		exit;
	}
}
