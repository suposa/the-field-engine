<?php
/**
 * Post Types and Taxonomies: register custom post types and taxonomies from the admin, without code.
 * Both live in one option each and share one screen layout (form on top, list below).
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Content_Types {

	const FLUSH_OPTION = 'fieldengine_flush_rewrites';

	/** Keys WordPress (or the query vars it reserves) already owns. */
	const RESERVED = array( 'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_block', 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_navigation', 'wp_font_family', 'wp_font_face', 'category', 'post_tag', 'nav_menu', 'link_category', 'post_format', 'wp_theme', 'wp_template_part_area', 'action', 'author', 'order', 'orderby', 'name', 'type', 'theme', 'year', 'month', 'day', 'term', 'taxonomy', 'search', 'feed', 'page_id', 'p', 's', 'm', 'w', 'cat', 'tag', 'paged', 'fields', 'status', 'calendar', FIELDENGINE_POST_TYPE );

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_post_fieldengine_save_content_type', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_fieldengine_delete_content_type', array( __CLASS__, 'delete' ) );
	}

	/* ------------------------------------------------------------------ definitions */

	/** The two kinds this screen manages. */
	public static function kinds() {
		return array(
			'post_type' => array(
				'option'   => 'fieldengine_post_types',
				'page'     => 'fieldengine-post-types',
				'title'    => __( 'Post Types', 'tfe-the-field-engine' ),
				'singular' => __( 'Post Type', 'tfe-the-field-engine' ),
				'max_key'  => 20,
				'example'  => array( 'Movies', 'Movie', 'movie' ),
			),
			'taxonomy'  => array(
				'option'   => 'fieldengine_taxonomies',
				'page'     => 'fieldengine-taxonomies',
				'title'    => __( 'Taxonomies', 'tfe-the-field-engine' ),
				'singular' => __( 'Taxonomy', 'tfe-the-field-engine' ),
				'max_key'  => 32,
				'example'  => array( 'Genres', 'Genre', 'genre' ),
			),
		);
	}

	/**
	 * Settings for each kind: key => [label, control, default, help, options].
	 * Controls: text | textarea | checkbox | checks | number | select.
	 */
	public static function settings( $kind ) {
		if ( 'taxonomy' === $kind ) {
			return array(
				'post_types'        => array( __( 'Post types', 'tfe-the-field-engine' ), 'checks', array( 'post' ), __( 'Content this taxonomy groups.', 'tfe-the-field-engine' ), 'post_types' ),
				'hierarchical'      => array( __( 'Hierarchical', 'tfe-the-field-engine' ), 'checkbox', true, __( 'Terms can have parents, like categories. Off works like tags.', 'tfe-the-field-engine' ) ),
				'public'            => array( __( 'Public', 'tfe-the-field-engine' ), 'checkbox', true, __( 'Visible on the front end and in the admin.', 'tfe-the-field-engine' ) ),
				'show_in_rest'      => array( __( 'Show in REST API', 'tfe-the-field-engine' ), 'checkbox', true, __( 'Needed for the block editor panel.', 'tfe-the-field-engine' ) ),
				'show_admin_column' => array( __( 'Show admin column', 'tfe-the-field-engine' ), 'checkbox', true, __( 'Adds a column with the terms to the post list.', 'tfe-the-field-engine' ) ),
				'rewrite_slug'      => array( __( 'URL slug', 'tfe-the-field-engine' ), 'text', '', __( 'Defaults to the key.', 'tfe-the-field-engine' ) ),
				'description'       => array( __( 'Description', 'tfe-the-field-engine' ), 'textarea', '', '' ),
			);
		}
		return array(
			'supports'            => array( __( 'Supports', 'tfe-the-field-engine' ), 'checks', array( 'title', 'editor', 'thumbnail' ), __( 'Editor features this post type has.', 'tfe-the-field-engine' ), 'supports' ),
			'taxonomies'          => array( __( 'Taxonomies', 'tfe-the-field-engine' ), 'checks', array(), __( 'Existing taxonomies to attach.', 'tfe-the-field-engine' ), 'taxonomies' ),
			'public'              => array( __( 'Public', 'tfe-the-field-engine' ), 'checkbox', true, __( 'Visible on the front end and in the admin.', 'tfe-the-field-engine' ) ),
			'hierarchical'        => array( __( 'Hierarchical', 'tfe-the-field-engine' ), 'checkbox', false, __( 'Entries can have parents, like pages.', 'tfe-the-field-engine' ) ),
			'has_archive'         => array( __( 'Archive page', 'tfe-the-field-engine' ), 'checkbox', true, __( 'A list of all entries at /slug/.', 'tfe-the-field-engine' ) ),
			'show_in_rest'        => array( __( 'Show in REST API', 'tfe-the-field-engine' ), 'checkbox', true, __( 'Needed for the block editor.', 'tfe-the-field-engine' ) ),
			'exclude_from_search' => array( __( 'Exclude from search', 'tfe-the-field-engine' ), 'checkbox', false, '' ),
			'menu_icon'           => array( __( 'Menu icon', 'tfe-the-field-engine' ), 'text', 'dashicons-admin-post', __( 'A Dashicons class, e.g. dashicons-video-alt2.', 'tfe-the-field-engine' ) ),
			'menu_position'       => array( __( 'Menu position', 'tfe-the-field-engine' ), 'number', '', __( 'e.g. 5 = below Posts, 20 = below Pages.', 'tfe-the-field-engine' ) ),
			'rewrite_slug'        => array( __( 'URL slug', 'tfe-the-field-engine' ), 'text', '', __( 'Defaults to the key.', 'tfe-the-field-engine' ) ),
			'description'         => array( __( 'Description', 'tfe-the-field-engine' ), 'textarea', '', '' ),
		);
	}

	private static function choices( $source ) {
		switch ( $source ) {
			case 'supports':
				return array(
					'title'           => __( 'Title', 'tfe-the-field-engine' ),
					'editor'          => __( 'Editor', 'tfe-the-field-engine' ),
					'thumbnail'       => __( 'Featured image', 'tfe-the-field-engine' ),
					'excerpt'         => __( 'Excerpt', 'tfe-the-field-engine' ),
					'author'          => __( 'Author', 'tfe-the-field-engine' ),
					'comments'        => __( 'Comments', 'tfe-the-field-engine' ),
					'revisions'       => __( 'Revisions', 'tfe-the-field-engine' ),
					'page-attributes' => __( 'Page attributes', 'tfe-the-field-engine' ),
					'custom-fields'   => __( 'Custom fields', 'tfe-the-field-engine' ),
					'post-formats'    => __( 'Post formats', 'tfe-the-field-engine' ),
					'trackbacks'      => __( 'Trackbacks', 'tfe-the-field-engine' ),
				);
			case 'taxonomies':
				$out = array();
				foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $tax ) {
					$out[ $tax->name ] = $tax->labels->name;
				}
				return $out;
			case 'post_types':
				$out = array();
				// Public types only: blocks, navigation menus and other plugins' internal types are left out.
				foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
					if ( FIELDENGINE_POST_TYPE !== $type->name ) {
						$out[ $type->name ] = $type->labels->name;
					}
				}
				return $out;
		}
		return array();
	}

	/* ------------------------------------------------------------------ data */

	/** @return array[] Saved items of a kind, keyed by their key. */
	public static function all( $kind ) {
		$kinds = self::kinds();
		$items = get_option( $kinds[ $kind ]['option'], array() );
		return is_array( $items ) ? $items : array();
	}

	private static function clean( $kind, array $raw, $key ) {
		$item = array(
			'key'      => $key,
			'plural'   => isset( $raw['plural'] ) ? sanitize_text_field( wp_unslash( $raw['plural'] ) ) : '',
			'singular' => isset( $raw['singular'] ) ? sanitize_text_field( wp_unslash( $raw['singular'] ) ) : '',
			'active'   => ! empty( $raw['active'] ),
		);
		foreach ( self::settings( $kind ) as $name => $def ) {
			$val = isset( $raw[ $name ] ) ? wp_unslash( $raw[ $name ] ) : null;
			switch ( $def[1] ) {
				case 'checkbox':
					$item[ $name ] = ! empty( $val );
					break;
				case 'checks':
					$allowed       = self::choices( $def[4] );
					$item[ $name ] = array_values( array_intersect( array_keys( $allowed ), array_map( 'strval', (array) $val ) ) );
					break;
				case 'number':
					$item[ $name ] = is_numeric( $val ) ? (int) $val : '';
					break;
				case 'textarea':
					$item[ $name ] = sanitize_textarea_field( (string) $val );
					break;
				default:
					$item[ $name ] = 'menu_icon' === $name ? sanitize_html_class( (string) $val ) : sanitize_title( (string) $val );
			}
		}
		return $item;
	}

	/* ------------------------------------------------------------------ registration */

	public static function register() {
		foreach ( self::all( 'taxonomy' ) as $key => $t ) {
			if ( empty( $t['active'] ) || taxonomy_exists( $key ) ) {
				continue;
			}
			register_taxonomy(
				$key,
				$t['post_types'],
				array(
					'labels'            => self::labels( 'taxonomy', $t ),
					'description'       => $t['description'],
					'hierarchical'      => $t['hierarchical'],
					'public'            => $t['public'],
					'show_ui'           => true,
					'show_in_rest'      => $t['show_in_rest'],
					'show_admin_column' => $t['show_admin_column'],
					'rewrite'           => array( 'slug' => '' !== $t['rewrite_slug'] ? $t['rewrite_slug'] : $key ),
				)
			);
		}

		foreach ( self::all( 'post_type' ) as $key => $p ) {
			if ( empty( $p['active'] ) || post_type_exists( $key ) ) {
				continue;
			}
			$supports = $p['supports'] ? $p['supports'] : false;
			register_post_type(
				$key,
				array(
					'labels'              => self::labels( 'post_type', $p ),
					'description'         => $p['description'],
					'public'              => $p['public'],
					'show_ui'             => true,
					'hierarchical'        => $p['hierarchical'],
					'has_archive'         => $p['has_archive'],
					'show_in_rest'        => $p['show_in_rest'],
					'exclude_from_search' => $p['exclude_from_search'],
					'menu_icon'           => '' !== $p['menu_icon'] ? $p['menu_icon'] : 'dashicons-admin-post',
					'menu_position'       => '' !== $p['menu_position'] ? (int) $p['menu_position'] : null,
					'supports'            => $supports,
					'taxonomies'          => $p['taxonomies'],
					'rewrite'             => array( 'slug' => '' !== $p['rewrite_slug'] ? $p['rewrite_slug'] : $key ),
				)
			);
		}
	}

	/** Every admin label, worded from the singular and plural names. */
	private static function labels( $kind, array $item ) {
		$one  = '' !== $item['singular'] ? $item['singular'] : $item['key'];
		$many = '' !== $item['plural'] ? $item['plural'] : $one;
		/* translators: %s: singular or plural name, e.g. Movie / Movies */
		$l = function ( $text, $name ) {
			return sprintf( $text, $name );
		};
		$labels = array(
			'name'          => $many,
			'singular_name' => $one,
			'menu_name'     => $many,
			/* translators: %s: singular or plural name */
			'all_items'     => $l( __( 'All %s', 'tfe-the-field-engine' ), $many ),
			/* translators: %s: singular or plural name */
			'edit_item'     => $l( __( 'Edit %s', 'tfe-the-field-engine' ), $one ),
			/* translators: %s: singular or plural name */
			'view_item'     => $l( __( 'View %s', 'tfe-the-field-engine' ), $one ),
			/* translators: %s: singular or plural name */
			'add_new_item'  => $l( __( 'Add New %s', 'tfe-the-field-engine' ), $one ),
			/* translators: %s: singular or plural name */
			'new_item'      => $l( __( 'New %s', 'tfe-the-field-engine' ), $one ),
			/* translators: %s: singular or plural name */
			'search_items'  => $l( __( 'Search %s', 'tfe-the-field-engine' ), $many ),
			/* translators: %s: singular or plural name */
			'not_found'     => $l( __( 'No %s found', 'tfe-the-field-engine' ), strtolower( $many ) ),
		);
		if ( 'taxonomy' === $kind ) {
			/* translators: %s: singular or plural name */
			$labels['update_item']   = $l( __( 'Update %s', 'tfe-the-field-engine' ), $one );
			/* translators: %s: singular or plural name */
			$labels['new_item_name'] = $l( __( 'New %s Name', 'tfe-the-field-engine' ), $one );
			/* translators: %s: singular or plural name */
			$labels['parent_item']   = $l( __( 'Parent %s', 'tfe-the-field-engine' ), $one );
		} else {
			$labels['add_new']            = __( 'Add New', 'tfe-the-field-engine' );
			/* translators: %s: singular or plural name */
			$labels['not_found_in_trash'] = $l( __( 'No %s found in Trash', 'tfe-the-field-engine' ), strtolower( $many ) );
			/* translators: %s: singular or plural name */
			$labels['archives']           = $l( __( '%s Archives', 'tfe-the-field-engine' ), $one );
		}
		return $labels;
	}

	/** Rewrite rules are flushed once, on the request after a change. */
	public static function maybe_flush() {
		if ( get_option( self::FLUSH_OPTION ) ) {
			delete_option( self::FLUSH_OPTION );
			flush_rewrite_rules( false );
		}
	}

	/* ------------------------------------------------------------------ admin */

	public static function menu() {
		foreach ( self::kinds() as $kind => $k ) {
			add_submenu_page(
				'edit.php?post_type=' . FIELDENGINE_POST_TYPE,
				$k['title'],
				$k['title'],
				'manage_options',
				$k['page'],
				function () use ( $kind ) {
					self::render( $kind );
				}
			);
		}
	}

	public static function enqueue( $hook ) {
		foreach ( self::kinds() as $k ) {
			if ( false !== strpos( (string) $hook, $k['page'] ) ) {
				wp_enqueue_style( 'fieldengine-admin', FIELDENGINE_URL . 'assets/css/admin.css', array( 'fieldengine-icons' ), FIELDENGINE_VERSION . '.' . filemtime( FIELDENGINE_DIR . 'assets/css/admin.css' ) );
				wp_enqueue_script( 'fieldengine-content-types', FIELDENGINE_URL . 'assets/js/content-types.js', array(), FIELDENGINE_VERSION . '.' . filemtime( FIELDENGINE_DIR . 'assets/js/content-types.js' ), true );
			}
		}
	}

	private static function url( $kind, array $args = array() ) {
		$kinds = self::kinds();
		return add_query_arg( $args, admin_url( 'edit.php?post_type=' . FIELDENGINE_POST_TYPE . '&page=' . $kinds[ $kind ]['page'] ) );
	}

	private static function kind_from_request() {
		$kind = isset( $_REQUEST['kind'] ) ? sanitize_key( wp_unslash( $_REQUEST['kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( self::kinds()[ $kind ] ) ) {
			wp_die( esc_html__( 'Unknown content type.', 'tfe-the-field-engine' ) );
		}
		return $kind;
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'tfe-the-field-engine' ), '', array( 'response' => 403 ) );
		}
		$kind = self::kind_from_request();
		check_admin_referer( 'fieldengine_save_' . $kind );
		$k = self::kinds()[ $kind ];

		$orig = isset( $_POST['original'] ) ? sanitize_key( wp_unslash( $_POST['original'] ) ) : '';
		$key  = '' !== $orig ? $orig : ( isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '' );
		if ( '' === $key && ! empty( $_POST['singular'] ) ) {
			$key = sanitize_key( str_replace( array( ' ', '-' ), '_', sanitize_text_field( wp_unslash( $_POST['singular'] ) ) ) );
		}
		$items = self::all( $kind );

		$error = '';
		if ( '' === $key || empty( $_POST['plural'] ) || empty( $_POST['singular'] ) ) {
			$error = __( 'Please fill in the plural label, singular label and key.', 'tfe-the-field-engine' );
		} elseif ( strlen( $key ) > $k['max_key'] ) {
			/* translators: %d: maximum number of characters */
			$error = sprintf( __( 'The key can be at most %d characters long.', 'tfe-the-field-engine' ), $k['max_key'] );
		} elseif ( '' === $orig && ( in_array( $key, self::RESERVED, true ) || isset( $items[ $key ] ) || ( 'post_type' === $kind ? post_type_exists( $key ) : taxonomy_exists( $key ) ) ) ) {
			$error = __( 'That key is already used by WordPress or another plugin. Pick another one.', 'tfe-the-field-engine' );
		}
		if ( $error ) {
			wp_safe_redirect( self::url( $kind, array( 'fieldengine_error' => rawurlencode( $error ) ) ) );
			exit;
		}

		$items[ $key ] = self::clean( $kind, $_POST, $key ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is cleaned in clean().
		update_option( $k['option'], $items, true );
		update_option( self::FLUSH_OPTION, 1 );
		wp_safe_redirect( self::url( $kind, array( 'fieldengine_notice' => 'saved' ) ) );
		exit;
	}

	public static function delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'tfe-the-field-engine' ), '', array( 'response' => 403 ) );
		}
		$kind = self::kind_from_request();
		$key  = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : '';
		check_admin_referer( 'fieldengine_delete_' . $kind . '_' . $key );
		$items = self::all( $kind );
		unset( $items[ $key ] );
		update_option( self::kinds()[ $kind ]['option'], $items, true );
		update_option( self::FLUSH_OPTION, 1 );
		wp_safe_redirect( self::url( $kind, array( 'fieldengine_notice' => 'deleted' ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ screen */

	/**
	 * Where each setting is shown: the Basic Settings card, then tabs of the Advanced Settings card.
	 *
	 * @return array{basic:string[],tabs:array<string,array{0:string,1:string[]}>}
	 */
	private static function sections( $kind ) {
		if ( 'taxonomy' === $kind ) {
			return array(
				'basic' => array( 'public', 'hierarchical', 'post_types' ),
				'tabs'  => array(
					'general' => array( __( 'General', 'tfe-the-field-engine' ), array( 'description', 'show_admin_column' ) ),
					'urls'    => array( __( 'URLs', 'tfe-the-field-engine' ), array( 'rewrite_slug' ) ),
					'rest'    => array( __( 'REST API', 'tfe-the-field-engine' ), array( 'show_in_rest' ) ),
				),
			);
		}
		return array(
			'basic' => array( 'public', 'hierarchical', 'taxonomies' ),
			'tabs'  => array(
				'general'    => array( __( 'General', 'tfe-the-field-engine' ), array( 'supports', 'description' ) ),
				'visibility' => array( __( 'Visibility', 'tfe-the-field-engine' ), array( 'menu_icon', 'menu_position', 'exclude_from_search' ) ),
				'urls'       => array( __( 'URLs', 'tfe-the-field-engine' ), array( 'has_archive', 'rewrite_slug' ) ),
				'rest'       => array( __( 'REST API', 'tfe-the-field-engine' ), array( 'show_in_rest' ) ),
			),
		);
	}

	/** One setting row: label, control, help. */
	private static function control( $kind, $name, array $item ) {
		$def = self::settings( $kind )[ $name ];
		$id  = 'fieldengine-ct-' . $name;
		echo '<div class="fieldengine-ct-field fieldengine-ct-field--' . esc_attr( $def[1] ) . '">';
		if ( 'checkbox' === $def[1] ) {
			echo '<label class="fieldengine-switch"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( ! empty( $item[ $name ] ), true, false ) . ' /><span class="fieldengine-switch__track"></span><span class="fieldengine-switch__text">' . esc_html( $def[0] ) . '</span></label>';
		} else {
			echo '<label class="fieldengine-ct-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $def[0] ) . '</label>';
			if ( 'checks' === $def[1] ) {
				echo '<div class="fieldengine-ct-checks" id="' . esc_attr( $id ) . '">';
				foreach ( self::choices( $def[4] ) as $val => $label ) {
					echo '<label class="fieldengine-ct-chip"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $val ) . '" ' . checked( in_array( $val, (array) $item[ $name ], true ), true, false ) . ' /><span>' . esc_html( $label ) . '</span></label>';
				}
				echo '</div>';
			} elseif ( 'textarea' === $def[1] ) {
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="3">' . esc_textarea( $item[ $name ] ) . '</textarea>';
			} elseif ( 'menu_icon' === $name ) {
				echo '<div class="fieldengine-ct-icon"><span class="dashicons ' . esc_attr( '' !== $item[ $name ] ? $item[ $name ] : 'dashicons-admin-post' ) . '"></span><input type="text" class="code" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $item[ $name ] ) . '" /></div>';
			} else {
				echo '<input type="' . ( 'number' === $def[1] ? 'number' : 'text' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $item[ $name ] ) . '"' . ( 'rewrite_slug' === $name ? ' class="code" placeholder="' . esc_attr( '' !== $item['key'] ? $item['key'] : 'movie' ) . '"' : '' ) . ' />';
			}
		}
		if ( '' !== $def[3] ) {
			echo '<p class="fieldengine-ct-field__help">' . esc_html( $def[3] ) . '</p>';
		}
		echo '</div>';
	}

	public static function render( $kind ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$k     = self::kinds()[ $kind ];
		$items = self::all( $kind );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only screen state.
		$edit_key = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : '';
		$is_new   = isset( $_GET['new'] );
		$notice   = isset( $_GET['fieldengine_notice'] ) ? sanitize_key( wp_unslash( $_GET['fieldengine_notice'] ) ) : '';
		$error    = isset( $_GET['fieldengine_error'] ) ? sanitize_text_field( wp_unslash( $_GET['fieldengine_error'] ) ) : '';
		// phpcs:enable
		$edit = isset( $items[ $edit_key ] ) ? $items[ $edit_key ] : null;

		echo '<div class="wrap fieldengine-ct">';
		if ( 'saved' === $notice ) {
			/* translators: %s: Post Type / Taxonomy */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( '%s saved.', 'tfe-the-field-engine' ), $k['singular'] ) ) . '</p></div>';
		} elseif ( 'deleted' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Deleted. Content that was already created is kept in the database and comes back if you add the same key again.', 'tfe-the-field-engine' ) . '</p></div>';
		}
		if ( $error ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
		}

		if ( $edit || $is_new || $error ) {
			self::render_form( $kind, $edit );
		} else {
			self::render_list( $kind, $items );
		}
		echo '</div>';
	}

	private static function render_list( $kind, array $items ) {
		$k   = self::kinds()[ $kind ];
		$add = self::url( $kind, array( 'new' => 1 ) );
		?>
		<div class="fieldengine-ct-head">
			<h1><?php echo esc_html( $k['title'] ); ?></h1>
			<a class="fieldengine-ct-btn" href="<?php echo esc_url( $add ); ?>"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--plus" aria-hidden="true"></span><?php echo esc_html( sprintf( /* translators: %s: Post Type / Taxonomy */ __( 'Add %s', 'tfe-the-field-engine' ), $k['singular'] ) ); ?></a>
		</div>
		<hr class="wp-header-end" />

		<?php if ( ! $items ) : ?>
			<div class="fieldengine-ct-empty">
				<span class="fieldengine-ct-empty__icon"><span class="fieldengine-i fieldengine-i--lg <?php echo 'taxonomy' === $kind ? 'fieldengine-i--type-taxonomy' : 'fieldengine-i--page'; ?>" aria-hidden="true"></span></span>
				<h2><?php echo esc_html( sprintf( /* translators: %s: Post Type / Taxonomy */ __( 'Add Your First %s', 'tfe-the-field-engine' ), $k['singular'] ) ); ?></h2>
				<p>
					<?php
					echo 'taxonomy' === $kind
						? esc_html__( 'Taxonomies group content, like categories and tags do. Create one, attach it to post types, and it gets its own admin screen.', 'tfe-the-field-engine' )
						: esc_html__( 'Post types are content you manage separately from posts and pages, such as movies, events or products. Create one and it gets its own admin menu.', 'tfe-the-field-engine' );
					?>
				</p>
				<a class="fieldengine-ct-btn" href="<?php echo esc_url( $add ); ?>"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--plus" aria-hidden="true"></span><?php echo esc_html( sprintf( /* translators: %s: Post Type / Taxonomy */ __( 'Add %s', 'tfe-the-field-engine' ), $k['singular'] ) ); ?></a>
			</div>
			<?php
			return;
		endif;
		?>
		<div class="fieldengine-ct-table-card">
			<table class="fieldengine-ct-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Label', 'tfe-the-field-engine' ); ?></th>
						<th><?php esc_html_e( 'Key', 'tfe-the-field-engine' ); ?></th>
						<th><?php echo 'taxonomy' === $kind ? esc_html__( 'Post Types', 'tfe-the-field-engine' ) : esc_html__( 'Taxonomies', 'tfe-the-field-engine' ); ?></th>
						<th class="num"><?php echo 'taxonomy' === $kind ? esc_html__( 'Terms', 'tfe-the-field-engine' ) : esc_html__( 'Entries', 'tfe-the-field-engine' ); ?></th>
						<th><?php esc_html_e( 'Status', 'tfe-the-field-engine' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $items as $key => $row ) : ?>
					<?php
					$linked = 'taxonomy' === $kind ? $row['post_types'] : $row['taxonomies'];
					if ( 'taxonomy' === $kind ) {
						$count = taxonomy_exists( $key ) ? (int) wp_count_terms( array( 'taxonomy' => $key, 'hide_empty' => false ) ) : 0;
						$list  = admin_url( 'edit-tags.php?taxonomy=' . $key );
						$icon  = 'fieldengine-i fieldengine-i--type-taxonomy';
					} else {
						$counts = post_type_exists( $key ) ? wp_count_posts( $key ) : null;
						$count  = $counts ? array_sum( array_map( 'intval', (array) $counts ) ) : 0;
						$list   = admin_url( 'edit.php?post_type=' . $key );
						$icon   = 'dashicons ' . ( '' !== $row['menu_icon'] ? $row['menu_icon'] : 'dashicons-admin-post' );
					}
					$edit_url = self::url( $kind, array( 'edit' => $key ) );
					$del_url  = wp_nonce_url( admin_url( 'admin-post.php?action=fieldengine_delete_content_type&kind=' . $kind . '&key=' . rawurlencode( $key ) ), 'fieldengine_delete_' . $kind . '_' . $key );
					?>
					<tr>
						<td>
							<div class="fieldengine-ct-name">
								<span class="fieldengine-ct-name__icon"><span class="<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span></span>
								<div>
									<a class="fieldengine-ct-name__title" href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $row['plural'] ); ?></a>
									<div class="fieldengine-ct-actions">
										<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'tfe-the-field-engine' ); ?></a>
										<a href="<?php echo esc_url( $list ); ?>"><?php esc_html_e( 'View items', 'tfe-the-field-engine' ); ?></a>
										<a class="is-danger" href="<?php echo esc_url( $del_url ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this? Existing content stays in the database.', 'tfe-the-field-engine' ) ); ?>');"><?php esc_html_e( 'Delete', 'tfe-the-field-engine' ); ?></a>
									</div>
								</div>
							</div>
						</td>
						<td><code><?php echo esc_html( $key ); ?></code></td>
						<td>
							<?php if ( $linked ) : ?>
								<?php foreach ( $linked as $l ) : ?><span class="fieldengine-ct-tag"><?php echo esc_html( $l ); ?></span><?php endforeach; ?>
							<?php else : ?>
								<span class="fieldengine-ct-muted">—</span>
							<?php endif; ?>
						</td>
						<td class="num"><a href="<?php echo esc_url( $list ); ?>"><?php echo (int) $count; ?></a></td>
						<td><span class="fieldengine-status<?php echo $row['active'] ? ' fieldengine-status--on' : ''; ?>"><?php echo $row['active'] ? esc_html__( 'Active', 'tfe-the-field-engine' ) : esc_html__( 'Inactive', 'tfe-the-field-engine' ); ?></span></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	private static function render_form( $kind, $edit ) {
		$k    = self::kinds()[ $kind ];
		$item = $edit ? $edit : array( 'key' => '', 'plural' => '', 'singular' => '', 'active' => true );
		foreach ( self::settings( $kind ) as $name => $def ) {
			if ( ! array_key_exists( $name, $item ) ) {
				$item[ $name ] = $def[2];
			}
		}
		$sections = self::sections( $kind );
		/* translators: %s: Post Type / Taxonomy */
		$heading = sprintf( $edit ? __( 'Edit %s', 'tfe-the-field-engine' ) : __( 'Add New %s', 'tfe-the-field-engine' ), $k['singular'] );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fieldengine-ct-form">
			<input type="hidden" name="action" value="fieldengine_save_content_type" />
			<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>" />
			<input type="hidden" name="original" value="<?php echo esc_attr( $edit ? $edit['key'] : '' ); ?>" />
			<?php wp_nonce_field( 'fieldengine_save_' . $kind ); ?>

			<div class="fieldengine-ct-head">
				<a class="fieldengine-ct-back" href="<?php echo esc_url( self::url( $kind ) ); ?>"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--chevron-left" aria-hidden="true"></span><?php echo esc_html( $k['title'] ); ?></a>
				<h1><?php echo esc_html( $heading ); ?></h1>
				<button type="submit" class="fieldengine-ct-btn fieldengine-ct-btn--primary"><?php echo $edit ? esc_html__( 'Save Changes', 'tfe-the-field-engine' ) : esc_html( sprintf( /* translators: %s: Post Type / Taxonomy */ __( 'Save %s', 'tfe-the-field-engine' ), $k['singular'] ) ); ?></button>
			</div>
			<hr class="wp-header-end" />

			<div class="fieldengine-ct-card">
				<div class="fieldengine-ct-card__head"><span class="fieldengine-i fieldengine-i--settings" aria-hidden="true"></span><h2><?php esc_html_e( 'Basic Settings', 'tfe-the-field-engine' ); ?></h2></div>
				<div class="fieldengine-ct-card__body">
					<div class="fieldengine-ct-names">
						<div class="fieldengine-ct-field">
							<label class="fieldengine-ct-field__label" for="fieldengine-ct-plural"><?php esc_html_e( 'Plural Label', 'tfe-the-field-engine' ); ?> <span class="req">*</span></label>
							<input type="text" id="fieldengine-ct-plural" name="plural" value="<?php echo esc_attr( $item['plural'] ); ?>" placeholder="<?php echo esc_attr( $k['example'][0] ); ?>" required />
						</div>
						<div class="fieldengine-ct-field">
							<label class="fieldengine-ct-field__label" for="fieldengine-ct-singular"><?php esc_html_e( 'Singular Label', 'tfe-the-field-engine' ); ?> <span class="req">*</span></label>
							<input type="text" id="fieldengine-ct-singular" name="singular" value="<?php echo esc_attr( $item['singular'] ); ?>" placeholder="<?php echo esc_attr( $k['example'][1] ); ?>" required />
						</div>
						<div class="fieldengine-ct-field">
							<label class="fieldengine-ct-field__label" for="fieldengine-ct-key"><?php echo esc_html( sprintf( /* translators: %s: Post Type / Taxonomy */ __( '%s Key', 'tfe-the-field-engine' ), $k['singular'] ) ); ?> <span class="req">*</span></label>
							<input type="text" id="fieldengine-ct-key" class="code" name="key" value="<?php echo esc_attr( $item['key'] ); ?>" placeholder="<?php echo esc_attr( $k['example'][2] ); ?>" maxlength="<?php echo (int) $k['max_key']; ?>" <?php disabled( (bool) $edit ); ?> />
							<p class="fieldengine-ct-field__help">
								<?php
								echo esc_html(
									$edit
										? __( 'The key cannot be changed once created.', 'tfe-the-field-engine' )
										/* translators: %d: maximum characters */
										: sprintf( __( 'Lowercase letters, numbers and underscores, max %d characters.', 'tfe-the-field-engine' ), $k['max_key'] )
								);
								?>
							</p>
						</div>
					</div>
					<div class="fieldengine-ct-switches">
						<?php
						foreach ( $sections['basic'] as $name ) {
							if ( 'checkbox' === self::settings( $kind )[ $name ][1] ) {
								self::control( $kind, $name, $item );
							}
						}
						?>
						<div class="fieldengine-ct-field fieldengine-ct-field--checkbox">
							<label class="fieldengine-switch"><input type="checkbox" name="active" value="1" <?php checked( ! empty( $item['active'] ) ); ?> /><span class="fieldengine-switch__track"></span><span class="fieldengine-switch__text"><?php esc_html_e( 'Active', 'tfe-the-field-engine' ); ?></span></label>
							<p class="fieldengine-ct-field__help"><?php esc_html_e( 'Off keeps the settings but does not register it.', 'tfe-the-field-engine' ); ?></p>
						</div>
					</div>
					<?php
					foreach ( $sections['basic'] as $name ) {
						if ( 'checkbox' !== self::settings( $kind )[ $name ][1] ) {
							self::control( $kind, $name, $item );
						}
					}
					?>
				</div>
			</div>

			<div class="fieldengine-ct-card">
				<div class="fieldengine-ct-card__head"><span class="fieldengine-i fieldengine-i--sliders" aria-hidden="true"></span><h2><?php esc_html_e( 'Advanced Settings', 'tfe-the-field-engine' ); ?></h2></div>
				<div class="fieldengine-ct-tabs" role="tablist">
					<?php $first = true; ?>
					<?php foreach ( $sections['tabs'] as $tab => $t ) : ?>
						<button type="button" role="tab" class="<?php echo $first ? 'is-active' : ''; ?>" data-tab="<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $t[0] ); ?></button>
						<?php $first = false; ?>
					<?php endforeach; ?>
				</div>
				<?php $first = true; ?>
				<?php foreach ( $sections['tabs'] as $tab => $t ) : ?>
					<div class="fieldengine-ct-card__body fieldengine-ct-pane" data-pane="<?php echo esc_attr( $tab ); ?>"<?php echo $first ? '' : ' hidden'; ?>>
						<?php
						foreach ( $t[1] as $name ) {
							self::control( $kind, $name, $item );
						}
						$first = false;
						?>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="fieldengine-ct-foot">
				<button type="submit" class="fieldengine-ct-btn fieldengine-ct-btn--primary"><?php echo $edit ? esc_html__( 'Save Changes', 'tfe-the-field-engine' ) : esc_html( sprintf( /* translators: %s: Post Type / Taxonomy */ __( 'Save %s', 'tfe-the-field-engine' ), $k['singular'] ) ); ?></button>
			</div>
		</form>
		<?php
	}
}
