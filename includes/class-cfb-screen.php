<?php
/**
 * What field groups change on the screens they appear on: the small stylesheet for builder-only
 * field looks (toggle, button group) and the "Hide on screen" group setting.
 */

defined( 'ABSPATH' ) || exit;

class CFB_Screen {

	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'register_icons' ), 1 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'load-post.php', array( __CLASS__, 'hide_on_screen' ) );
		add_action( 'load-post-new.php', array( __CLASS__, 'hide_on_screen' ) );
	}

	/** The plugin's icon set; admin.css depends on it, so every plugin screen gets it. */
	public static function register_icons() {
		wp_register_style( 'cfb-icons', CFB_URL . 'assets/css/icons.css', array(), CFB_VERSION . '.' . filemtime( CFB_DIR . 'assets/css/icons.css' ) );
	}

	/**
	 * Whether the current admin screen can show a Carbon Fields container: post editors, term, user,
	 * comment and menu screens, widgets, and options pages (top-level or submenu).
	 */
	private static function is_field_screen() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return false;
		}
		$bases = array( 'post', 'term', 'edit-tags', 'user', 'user-edit', 'profile', 'comment', 'nav-menus', 'widgets' );
		$match = in_array( $screen->base, $bases, true )
			|| 'toplevel_page_' . CFB_Options_Pages::TOP_SLUG === $screen->id
			|| 0 === strpos(
				$screen->id,
				CFB_Options_Pages::TOP_SLUG . '_page_'
			);

		/**
		 * Filters whether the field styles and script load on the current admin screen.
		 *
		 * @param bool       $match  Whether the screen is one that can show fields.
		 * @param WP_Screen  $screen The current screen.
		 */
		return (bool) apply_filters( 'cfb_enqueue_field_assets', $match, $screen );
	}

	public static function enqueue() {
		if ( ! self::is_field_screen() ) {
			return;
		}
		// Versioned by file time so a style tweak never hides behind a cached copy.
		wp_enqueue_style( 'cfb-fields', CFB_URL . 'assets/css/fields.css', array(), CFB_VERSION . '.' . filemtime( CFB_DIR . 'assets/css/fields.css' ) );
		wp_enqueue_script( 'cfb-fields', CFB_URL . 'assets/js/fields.js', array(), CFB_VERSION . '.' . filemtime( CFB_DIR . 'assets/js/fields.js' ), true );

		// The Icon Picker loads its icon lists, and Font Awesome's stylesheet, only when a field on the page needs them.
		wp_localize_script(
			'cfb-fields',
			'cfbIcons',
			array(
				'dashicons'   => add_query_arg( 'ver', filemtime( CFB_DIR . 'assets/data/icons-dashicons.json' ), CFB_URL . 'assets/data/icons-dashicons.json' ),
				'fontawesome' => add_query_arg( 'ver', filemtime( CFB_DIR . 'assets/data/icons-fontawesome.json' ), CFB_URL . 'assets/data/icons-fontawesome.json' ),
				'faCss'       => add_query_arg( 'ver', CFB_VERSION, CFB_URL . 'assets/vendor/fontawesome/css/all.min.css' ),
				// Google shows an error instead of a map without a key, so the Map field says so (and where to add one).
				'hasMapKey'   => (bool) apply_filters( 'carbon_fields_map_field_api_key', false ),
				'toolsUrl'    => current_user_can( 'manage_options' ) ? admin_url( 'edit.php?post_type=' . CFB_POST_TYPE . '&page=' . CFB_Tools::PAGE_SLUG ) : '',
				'text'        => array(
					'choose'    => __( 'Choose an icon', 'visual-custom-fields' ),
					'search'    => __( 'Search icons', 'visual-custom-fields' ),
					'clear'     => __( 'Clear icon', 'visual-custom-fields' ),
					'clearDate' => __( 'Clear date', 'visual-custom-fields' ),
					'none'      => __( 'No icons found', 'visual-custom-fields' ),
					'all'       => __( 'All', 'visual-custom-fields' ),
					'dash'      => __( 'Dashicons', 'visual-custom-fields' ),
					'fa'        => __( 'Font Awesome', 'visual-custom-fields' ),
					'more'      => __( 'Show more', 'visual-custom-fields' ),
					'mapNoKey'  => __( 'Google Maps needs an API key before it can show the map.', 'visual-custom-fields' ),
					'mapAddKey' => __( 'Add your key under Tools & Settings.', 'visual-custom-fields' ),
				),
			)
		);
	}

	/**
	 * Post editor elements a group can hide. Each maps to a post type "support" or a meta box id.
	 *
	 * @return array<string,array{0:string,1:string,2:string}> key => [label, kind, target]
	 */
	public static function hide_options() {
		return array(
			'editor'          => array( __( 'Content editor', 'visual-custom-fields' ), 'support', 'editor' ),
			'excerpt'         => array( __( 'Excerpt', 'visual-custom-fields' ), 'support', 'excerpt' ),
			'discussion'      => array( __( 'Discussion', 'visual-custom-fields' ), 'support', 'trackbacks' ),
			'comments'        => array( __( 'Comments', 'visual-custom-fields' ), 'support', 'comments' ),
			'revisions'       => array( __( 'Revisions', 'visual-custom-fields' ), 'support', 'revisions' ),
			'slug'            => array( __( 'Slug', 'visual-custom-fields' ), 'box', 'slugdiv' ),
			'author'          => array( __( 'Author', 'visual-custom-fields' ), 'support', 'author' ),
			'format'          => array( __( 'Format', 'visual-custom-fields' ), 'support', 'post-formats' ),
			'page_attributes' => array( __( 'Page attributes', 'visual-custom-fields' ), 'support', 'page-attributes' ),
			'featured_image'  => array( __( 'Featured image', 'visual-custom-fields' ), 'support', 'thumbnail' ),
			'categories'      => array( __( 'Categories', 'visual-custom-fields' ), 'box', 'categorydiv' ),
			'tags'            => array( __( 'Tags', 'visual-custom-fields' ), 'box', 'tagsdiv-post_tag' ),
			'custom_fields'   => array( __( 'Custom fields', 'visual-custom-fields' ), 'support', 'custom-fields' ),
		);
	}

	/**
	 * Before the post editor is built, drop what the groups for this post type ask to hide.
	 * A group counts when one of its rule sets says "Post Type is equal to <this type>".
	 */
	public static function hide_on_screen() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only reads which screen is loading.
		if ( isset( $_GET['post'] ) ) {
			$post_type = get_post_type( absint( $_GET['post'] ) );
		} else {
			$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post';
		}
		// phpcs:enable
		if ( ! $post_type || CFB_POST_TYPE === $post_type ) {
			return;
		}

		$hide = array();
		foreach ( CFB_Registry::get_groups() as $group ) {
			if ( empty( $group['active'] ) || empty( $group['hide_on_screen'] ) || ! self::targets_post_type( $group, $post_type ) ) {
				continue;
			}
			$hide = array_merge( $hide, $group['hide_on_screen'] );
		}
		if ( ! $hide ) {
			return;
		}

		$options = self::hide_options();
		$boxes   = array();
		foreach ( array_unique( $hide ) as $key ) {
			if ( ! isset( $options[ $key ] ) ) {
				continue;
			}
			if ( 'support' === $options[ $key ][1] ) {
				remove_post_type_support( $post_type, $options[ $key ][2] );
			} else {
				$boxes[] = $options[ $key ][2];
			}
		}
		if ( $boxes ) {
			add_action(
				'add_meta_boxes',
				function () use ( $boxes, $post_type ) {
					foreach ( $boxes as $box ) {
						foreach ( array( 'normal', 'advanced', 'side' ) as $context ) {
							remove_meta_box( $box, $post_type, $context );
						}
					}
				},
				99
			);
		}
	}

	private static function targets_post_type( array $group, $post_type ) {
		foreach ( CFB_Location::targets( $group ) as $target ) {
			if ( 'post_meta' !== $target['container'] ) {
				continue;
			}
			foreach ( $target['location'] as $set ) {
				foreach ( $set as $rule ) {
					if ( 'post_type' === $rule['param'] && '=' === $rule['operator'] && $rule['value'] === $post_type ) {
						return true;
					}
				}
			}
		}
		return false;
	}
}
