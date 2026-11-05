<?php
/**
 * The "Field Groups" admin area: post type, edit screen host for the builder app, list table.
 */

defined( 'ABSPATH' ) || exit;

class CFB_Admin {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'edit_form_top', array( __CLASS__, 'render_editbar' ) );
		add_action( 'edit_form_after_title', array( __CLASS__, 'render_app' ) );
		add_action( 'save_post_' . CFB_POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'transition_post_status', array( __CLASS__, 'on_status_change' ), 10, 3 );
		add_action( 'deleted_post', array( __CLASS__, 'on_deleted' ), 10, 2 );

		add_filter( 'manage_' . CFB_POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . CFB_POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_post_cfb_duplicate', array( __CLASS__, 'duplicate' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_action( 'in_admin_header', array( __CLASS__, 'render_header' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'views_edit-' . CFB_POST_TYPE, array( __CLASS__, 'empty_state' ) );
		add_filter( 'views_edit-' . CFB_POST_TYPE, array( __CLASS__, 'views' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'post_states' ), 10, 2 );
		add_filter( 'screen_options_show_screen', array( __CLASS__, 'hide_screen_options' ), 10, 2 );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_text' ) );
	}

	public static function register_post_type() {
		$cap = 'manage_options';
		register_post_type(
			CFB_POST_TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Field Groups', 'visual-custom-fields' ),
					'singular_name'      => __( 'Field Group', 'visual-custom-fields' ),
					'menu_name'          => __( 'Visual Fields', 'visual-custom-fields' ),
					'all_items'          => __( 'Field Groups', 'visual-custom-fields' ),
					'add_new'            => __( 'Add New', 'visual-custom-fields' ),
					'add_new_item'       => __( 'Add New Field Group', 'visual-custom-fields' ),
					'edit_item'          => __( 'Edit Field Group', 'visual-custom-fields' ),
					'new_item'           => __( 'New Field Group', 'visual-custom-fields' ),
					'view_item'          => __( 'View Field Group', 'visual-custom-fields' ),
					'search_items'       => __( 'Search Field Groups', 'visual-custom-fields' ),
					'not_found'          => __( 'No field groups found. Create your first one!', 'visual-custom-fields' ),
					'not_found_in_trash' => __( 'No field groups found in Trash.', 'visual-custom-fields' ),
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
				'capability_type' => array( 'cfb_field_group', 'cfb_field_groups' ),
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
		return $screen && CFB_POST_TYPE === $screen->post_type;
	}

	/* ------------------------------------------------------------------ chrome */

	private static function is_plugin_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && ( CFB_POST_TYPE === $screen->post_type || false !== strpos( (string) $screen->id, '_page_cfb-' ) );
	}

	private static function group_count() {
		$counts = wp_count_posts( CFB_POST_TYPE );
		return (int) $counts->publish + (int) $counts->draft + (int) $counts->pending + (int) $counts->private;
	}

	public static function body_class( $classes ) {
		if ( ! self::is_plugin_screen() ) {
			return $classes;
		}
		$classes .= ' cfb-screen';
		$screen   = get_current_screen();
		if ( 'edit' === $screen->base && 0 === self::group_count() && empty( $_GET['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$classes .= ' cfb-is-empty';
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
			array( __( 'Field Groups', 'visual-custom-fields' ), 'list', admin_url( 'edit.php?post_type=' . CFB_POST_TYPE ), 'edit' === $screen->base || 'post' === $screen->base ),
			array( __( 'Post Types', 'visual-custom-fields' ), 'page', admin_url( 'edit.php?post_type=' . CFB_POST_TYPE . '&page=cfb-post-types' ), false !== strpos( $screen->id, 'cfb-post-types' ) ),
			array( __( 'Taxonomies', 'visual-custom-fields' ), 'type-taxonomy', admin_url( 'edit.php?post_type=' . CFB_POST_TYPE . '&page=cfb-taxonomies' ), false !== strpos( $screen->id, 'cfb-taxonomies' ) ),
			array( __( 'Options Pages', 'visual-custom-fields' ), 'window', admin_url( 'edit.php?post_type=' . CFB_POST_TYPE . '&page=' . CFB_Options_Pages::PAGE_SLUG ), false !== strpos( $screen->id, CFB_Options_Pages::PAGE_SLUG ) ),
			array( __( 'Tools & Settings', 'visual-custom-fields' ), 'tools', admin_url( 'edit.php?post_type=' . CFB_POST_TYPE . '&page=' . CFB_Tools::PAGE_SLUG ), false !== strpos( $screen->id, CFB_Tools::PAGE_SLUG ) ),
		);
		echo '<div class="cfb-topbar"><span class="cfb-brand"><img class="cfb-logo" src="' . esc_url( CFB_URL . 'assets/img/logo.png' ) . '" alt="Suposa Technology" /><span class="cfb-brand__name">Visual Custom Fields</span></span><nav>';
		foreach ( $items as $item ) {
			printf(
				'<a href="%1$s" class="%2$s"><span class="cfb-i cfb-i--sm cfb-i--%3$s" aria-hidden="true"></span>%4$s</a>',
				esc_url( $item[2] ),
				$item[3] ? 'is-active' : '',
				esc_attr( $item[1] ),
				esc_html( $item[0] )
			);
		}
		echo '</nav><span class="cfb-topbar__brand">' . esc_html__( 'by Suposa Technology', 'visual-custom-fields' ) . '</span></div>';
	}

	/** First-run card shown instead of the empty table. */
	public static function empty_state( $views ) {
		if ( 0 === self::group_count() ) {
			$icons = array( 'type-text', 'type-repeater', 'type-image', 'type-map', 'type-date', 'type-color', 'type-link' );
			echo '<div class="cfb-empty-card"><div class="cfb-empty-card__icons">';
			foreach ( $icons as $icon ) {
				echo '<span class="cfb-i cfb-i--lg cfb-i--' . esc_attr( $icon ) . '" aria-hidden="true"></span>';
			}
			echo '</div><h2>' . esc_html__( 'Add Your First Field Group', 'visual-custom-fields' ) . '</h2><p>';
			echo esc_html__( 'Field groups collect custom fields together, and then attach those fields to edit screens.', 'visual-custom-fields' );
			echo '</p><a class="cfb-btn" href="' . esc_url( admin_url( 'post-new.php?post_type=' . CFB_POST_TYPE ) ) . '">+ ' . esc_html__( 'Add Field Group', 'visual-custom-fields' ) . '</a></div>';
		}
		return $views;
	}

	/* ------------------------------------------------------------------ assets */

	public static function enqueue() {
		if ( ! self::is_builder_screen() ) {
			return;
		}
		$screen = get_current_screen();

		wp_enqueue_style( 'cfb-admin', CFB_URL . 'assets/css/admin.css', array( 'cfb-icons' ), self::asset_version( 'assets/css/admin.css' ) );

		if ( 'post' !== $screen->base ) {
			return; // List screen only needs the stylesheet.
		}

		wp_enqueue_media();
		wp_enqueue_script( 'cfb-vue', CFB_URL . 'assets/js/vendor/vue.global.prod.js', array(), '3.5.13', true );
		wp_enqueue_script( 'cfb-sortable', CFB_URL . 'assets/js/vendor/Sortable.min.js', array(), '1.15.6', true );
		wp_enqueue_script( 'cfb-app', CFB_URL . 'assets/js/app.js', array( 'cfb-vue', 'cfb-sortable' ), self::asset_version( 'assets/js/app.js' ), true );
		wp_add_inline_script( 'cfb-app', 'window.CFB = ' . wp_json_encode( self::js_data() ) . ';', 'before' );
	}

	/** File mtime while WP_DEBUG is on (no stale caches while developing), plugin version otherwise. */
	private static function asset_version( $relative ) {
		$path = CFB_DIR . $relative;
		// File time, so an updated stylesheet or script is never hidden behind a cached copy.
		return file_exists( $path ) ? CFB_VERSION . '.' . filemtime( $path ) : CFB_VERSION;
	}

	private static function js_data() {
		global $post;

		$is_new = ! $post || 'auto-draft' === $post->post_status || '' === (string) get_post_meta( $post->ID, CFB_Registry::META_KEY, true );
		$config = $is_new ? CFB_Sanitizer::defaults() : CFB_Registry::get_config( $post->ID );

		return array(
			'config'      => $config,
			'isNew'       => $is_new,
			'types'       => CFB_Field_Types::for_js(),
			'shortcuts'   => CFB_Field_Types::shortcuts(),
			'categories'  => CFB_Field_Types::categories(),
			'containers'  => CFB_Location::containers(),
			'params'      => CFB_Location::params(),
			'parentMenus' => CFB_Location::parent_menus(),
			'postTypes'   => CFB_Field_Types::post_type_options(),
			'taxonomies'  => CFB_Field_Types::taxonomy_options(),
			'postStatuses' => CFB_Field_Types::post_status_options(),
			'userRoles'   => CFB_Field_Types::user_role_options(),
			'reserved'    => CFB_Field_Types::RESERVED_CHILD_NAMES,
			'groups'      => wp_list_pluck( CFB_Registry::get_groups(), 'title', 'key' ),
			'hideOptions' => wp_list_pluck( CFB_Screen::hide_options(), 0 ),
		);
	}

	/* ------------------------------------------------------------------ edit screen */

	/** White strip above the builder: heading, title input (moved in by app.js), Add Field and Save Changes. */
	public static function render_editbar( $post ) {
		if ( CFB_POST_TYPE !== $post->post_type ) {
			return;
		}
		$is_new = 'auto-draft' === $post->post_status;
		echo '<div class="cfb-editbar"><h1>' . esc_html( $is_new ? __( 'Add New Field Group', 'visual-custom-fields' ) : __( 'Edit Field Group', 'visual-custom-fields' ) ) . '</h1>';
		echo '<div class="cfb-editbar__title"></div><div class="cfb-editbar__actions">';
		if ( ! $is_new && current_user_can( 'delete_post', $post->ID ) ) {
			echo '<a class="cfb-editbar__trash" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">' . esc_html__( 'Move to Trash', 'visual-custom-fields' ) . '</a>';
		}
		echo '<button type="button" class="cfb-btn-outline" data-cfb="add-field"><span class="cfb-i cfb-i--sm cfb-i--plus" aria-hidden="true"></span>' . esc_html__( 'Add Field', 'visual-custom-fields' ) . '</button>';
		echo '<button type="button" class="cfb-btn-solid" data-cfb="save">' . esc_html__( 'Save Changes', 'visual-custom-fields' ) . '</button>';
		echo '</div></div>';
	}

	public static function render_app( $post ) {
		if ( CFB_POST_TYPE !== $post->post_type ) {
			return;
		}
		wp_nonce_field( 'cfb_save_group', 'cfb_nonce' );
		echo '<input type="hidden" name="cfb_config" id="cfb-config" value="" />';
		echo '<div id="cfb-app" class="cfb-app" v-cloak>';
		echo '<p class="cfb-loading">' . esc_html__( 'Loading the field builder…', 'visual-custom-fields' ) . '</p>';
		echo '<noscript><p>' . esc_html__( 'The field builder needs JavaScript.', 'visual-custom-fields' ) . '</p></noscript>';
		echo '</div>';
	}

	public static function title_placeholder( $title, $post ) {
		return CFB_POST_TYPE === $post->post_type ? __( 'Field group title', 'visual-custom-fields' ) : $title;
	}

	/** "Visual Custom Fields 1.0.0 · Powered by Carbon Fields" in the admin footer of the plugin's screens. */
	public static function footer_text( $text ) {
		if ( ! self::is_plugin_screen() ) {
			return $text;
		}
		return sprintf(
			/* translators: 1: plugin name and version, 2: link to Carbon Fields */
			esc_html__( '%1$s · Powered by %2$s', 'visual-custom-fields' ),
			esc_html( 'Visual Custom Fields ' . CFB_VERSION ),
			'<a href="https://carbonfields.net/" target="_blank" rel="noopener noreferrer">Carbon Fields</a>'
		);
	}

	public static function hide_screen_options( $show, $screen ) {
		return CFB_POST_TYPE === $screen->post_type && 'post' === $screen->base ? false : $show;
	}

	public static function messages( $messages ) {
		$messages[ CFB_POST_TYPE ] = array(
			0  => '',
			1  => __( 'Field group updated.', 'visual-custom-fields' ),
			2  => __( 'Field group updated.', 'visual-custom-fields' ),
			3  => __( 'Field group updated.', 'visual-custom-fields' ),
			4  => __( 'Field group updated.', 'visual-custom-fields' ),
			5  => __( 'Field group restored.', 'visual-custom-fields' ),
			6  => __( 'Field group published. Its fields are live.', 'visual-custom-fields' ),
			7  => __( 'Field group saved.', 'visual-custom-fields' ),
			8  => __( 'Field group submitted.', 'visual-custom-fields' ),
			9  => __( 'Field group scheduled.', 'visual-custom-fields' ),
			10 => __( 'Field group draft updated. Publish it to make its fields live.', 'visual-custom-fields' ),
		);
		return $messages;
	}

	/* ------------------------------------------------------------------ saving */

	public static function save( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['cfb_nonce'], $_POST['cfb_config'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cfb_nonce'] ) ), 'cfb_save_group' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// The raw JSON is decoded here and every leaf is whitelisted/sanitized by CFB_Sanitizer.
		$raw = json_decode( wp_unslash( $_POST['cfb_config'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! is_array( $raw ) ) {
			return;
		}

		// The group key is generated once and must never change afterwards.
		$existing = (string) get_post_meta( $post_id, CFB_Registry::META_KEY, true );
		if ( '' !== $existing ) {
			$old        = json_decode( $existing, true );
			$raw['key'] = is_array( $old ) && ! empty( $old['key'] ) ? $old['key'] : '';
		} else {
			$raw['key'] = '';
		}

		CFB_Registry::save_config( $post_id, $raw );
		CFB_Registry::rebuild();

		/** Fires after a field group was saved in the builder (local JSON listens here). */
		do_action( 'cfb_group_saved', $post_id );
	}

	public static function on_status_change( $new_status, $old_status, $post ) {
		if ( CFB_POST_TYPE === $post->post_type && $new_status !== $old_status ) {
			CFB_Registry::rebuild();
		}
	}

	public static function on_deleted( $post_id, $post = null ) {
		$post = $post ? $post : get_post( $post_id );
		if ( $post && CFB_POST_TYPE === $post->post_type ) {
			CFB_Registry::rebuild();
		}
	}

	/* ------------------------------------------------------------------ list table */

	public static function columns( $columns ) {
		return array(
			'cb'              => $columns['cb'],
			'title'           => __( 'Title', 'visual-custom-fields' ),
			'cfb_description' => __( 'Description', 'visual-custom-fields' ),
			'cfb_key'         => __( 'Key', 'visual-custom-fields' ),
			'cfb_location'    => __( 'Location', 'visual-custom-fields' ),
			'cfb_fields'      => __( 'Fields', 'visual-custom-fields' ),
		);
	}

	public static function column( $column, $post_id ) {
		$config = CFB_Registry::get_config( $post_id );

		switch ( $column ) {
			case 'cfb_description':
				echo '' !== trim( $config['description'] ) ? esc_html( $config['description'] ) : '<span class="cfb-muted">—</span>';
				break;

			case 'cfb_key':
				echo '' !== $config['key']
					? '<span class="cfb-cell"><span class="cfb-i cfb-i--sm cfb-i--key" aria-hidden="true"></span>' . esc_html( $config['key'] ) . '</span>'
					: '<span class="cfb-muted">—</span>';
				break;

			case 'cfb_location':
				$containers = CFB_Location::containers();
				$shown      = 0;
				foreach ( CFB_Location::targets( $config ) as $target ) {
					if ( ! isset( $containers[ $target['container'] ] ) ) {
						continue;
					}
					$type = $containers[ $target['container'] ];
					// Each location type on its own line, with its rules underneath; OR-sets split by a quiet "or".
					$detail = implode(
						' <span class="cfb-or">' . esc_html__( 'or', 'visual-custom-fields' ) . '</span> ',
						array_map( 'esc_html', explode( ' — or — ', CFB_Location::summary_one( $target['container'], $target['location'], $config ) ) )
					);
					printf(
						'<div class="cfb-loc"><span class="cfb-cell"><span class="cfb-i cfb-i--sm cfb-i--%1$s" aria-hidden="true"></span>%2$s</span><div class="cfb-cell__detail">%3$s</div></div>',
						esc_attr( $type['icon'] ),
						esc_html( $type['short'] ),
						$detail // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts escaped above.
					);
					++$shown;
				}
				if ( ! $shown ) {
					echo '<span class="cfb-muted">—</span>';
				}
				break;

			case 'cfb_fields':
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
			'publish' => __( 'Active', 'visual-custom-fields' ),
			'draft'   => __( 'Inactive', 'visual-custom-fields' ),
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
		if ( CFB_POST_TYPE === $post->post_type && 'publish' === $post->post_status && ! CFB_Registry::get_config( $post->ID )['active'] ) {
			$states['cfb_inactive'] = __( 'Inactive', 'visual-custom-fields' );
		}
		return $states;
	}

	public static function row_actions( $actions, $post ) {
		if ( CFB_POST_TYPE !== $post->post_type ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'], $actions['view'] );

		if ( 'trash' !== $post->post_status && current_user_can( 'edit_post', $post->ID ) ) {
			$url = wp_nonce_url(
				admin_url( 'admin-post.php?action=cfb_duplicate&post=' . (int) $post->ID ),
				'cfb_duplicate_' . $post->ID
			);
			$actions['cfb_duplicate'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate', 'visual-custom-fields' ) . '</a>';
		}
		return $actions;
	}

	public static function duplicate() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'cfb_duplicate_' . $id );

		$source = get_post( $id );
		if ( ! $source || CFB_POST_TYPE !== $source->post_type || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to duplicate this field group.', 'visual-custom-fields' ), '', array( 'response' => 403 ) );
		}

		$new_id = wp_insert_post(
			array(
				'post_type'   => CFB_POST_TYPE,
				'post_status' => 'draft',
				/* translators: %s: original field group title */
				'post_title'  => sprintf( __( '%s (copy)', 'visual-custom-fields' ), $source->post_title ),
			),
			true
		);
		if ( is_wp_error( $new_id ) ) {
			wp_die( esc_html( $new_id->get_error_message() ) );
		}

		$config        = CFB_Registry::get_config( $id );
		$config['key'] = ''; // A fresh key is generated for the copy.
		CFB_Registry::save_config( $new_id, $config );

		wp_safe_redirect( get_edit_post_link( $new_id, 'raw' ) );
		exit;
	}
}
