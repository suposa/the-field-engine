<?php
/**
 * Post Types and Taxonomies: register custom post types and taxonomies from the admin, without code.
 * Both live in one option each and share one screen layout (form on top, list below).
 */

defined( 'ABSPATH' ) || exit;

class TFENG_Content_Types {

	const FLUSH_OPTION = 'tfeng_flush_rewrites';

	/** Keys WordPress (or the query vars it reserves) already owns. */
	const RESERVED = array( 'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_block', 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_navigation', 'wp_font_family', 'wp_font_face', 'category', 'post_tag', 'nav_menu', 'link_category', 'post_format', 'wp_theme', 'wp_template_part_area', 'action', 'author', 'order', 'orderby', 'name', 'type', 'theme', 'year', 'month', 'day', 'term', 'taxonomy', 'search', 'feed', 'page_id', 'p', 's', 'm', 'w', 'cat', 'tag', 'paged', 'fields', 'status', 'calendar', TFENG_POST_TYPE );

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_post_tfeng_save_content_type', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_tfeng_delete_content_type', array( __CLASS__, 'delete' ) );
	}

	/* ------------------------------------------------------------------ definitions */

	/** The two kinds this screen manages. */
	public static function kinds() {
		return array(
			'post_type' => array(
				'option'   => 'tfeng_post_types',
				'page'     => 'tfeng-post-types',
				'title'    => __( 'Post Types', 'field-engine' ),
				'singular' => __( 'Post Type', 'field-engine' ),
				'max_key'  => 20,
				'example'  => array( 'Movies', 'Movie', 'movie' ),
			),
			'taxonomy'  => array(
				'option'   => 'tfeng_taxonomies',
				'page'     => 'tfeng-taxonomies',
				'title'    => __( 'Taxonomies', 'field-engine' ),
				'singular' => __( 'Taxonomy', 'field-engine' ),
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
				'post_types'        => array( __( 'Post types', 'field-engine' ), 'checks', array( 'post' ), __( 'Content this taxonomy groups.', 'field-engine' ), 'post_types' ),
				'hierarchical'      => array( __( 'Hierarchical', 'field-engine' ), 'checkbox', true, __( 'Terms can have parents, like categories. Off works like tags.', 'field-engine' ) ),
				'public'            => array( __( 'Public', 'field-engine' ), 'checkbox', true, __( 'Visible on the front end and in the admin.', 'field-engine' ) ),
				'show_in_rest'      => array( __( 'Show in REST API', 'field-engine' ), 'checkbox', true, __( 'Needed for the block editor panel.', 'field-engine' ) ),
				'show_admin_column' => array( __( 'Show admin column', 'field-engine' ), 'checkbox', true, __( 'Adds a column with the terms to the post list.', 'field-engine' ) ),
				'rewrite_slug'      => array( __( 'URL slug', 'field-engine' ), 'text', '', __( 'Defaults to the key.', 'field-engine' ) ),
				'description'       => array( __( 'Description', 'field-engine' ), 'textarea', '', '' ),
			);
		}
		return array(
			'supports'            => array( __( 'Supports', 'field-engine' ), 'checks', array( 'title', 'editor', 'thumbnail' ), __( 'Editor features this post type has.', 'field-engine' ), 'supports' ),
			'taxonomies'          => array( __( 'Taxonomies', 'field-engine' ), 'checks', array(), __( 'Existing taxonomies to attach.', 'field-engine' ), 'taxonomies' ),
			'public'              => array( __( 'Public', 'field-engine' ), 'checkbox', true, __( 'Visible on the front end and in the admin.', 'field-engine' ) ),
			'hierarchical'        => array( __( 'Hierarchical', 'field-engine' ), 'checkbox', false, __( 'Entries can have parents, like pages.', 'field-engine' ) ),
			'has_archive'         => array( __( 'Archive page', 'field-engine' ), 'checkbox', true, __( 'A list of all entries at /slug/.', 'field-engine' ) ),
			'show_in_rest'        => array( __( 'Show in REST API', 'field-engine' ), 'checkbox', true, __( 'Needed for the block editor.', 'field-engine' ) ),
			'exclude_from_search' => array( __( 'Exclude from search', 'field-engine' ), 'checkbox', false, '' ),
			'menu_icon'           => array( __( 'Menu icon', 'field-engine' ), 'text', 'dashicons-admin-post', __( 'A Dashicons class, e.g. dashicons-video-alt2.', 'field-engine' ) ),
			'menu_position'       => array( __( 'Menu position', 'field-engine' ), 'number', '', __( 'e.g. 5 = below Posts, 20 = below Pages.', 'field-engine' ) ),
			'rewrite_slug'        => array( __( 'URL slug', 'field-engine' ), 'text', '', __( 'Defaults to the key.', 'field-engine' ) ),
			'description'         => array( __( 'Description', 'field-engine' ), 'textarea', '', '' ),
		);
	}

	private static function choices( $source ) {
		switch ( $source ) {
			case 'supports':
				return array(
					'title'           => __( 'Title', 'field-engine' ),
					'editor'          => __( 'Editor', 'field-engine' ),
					'thumbnail'       => __( 'Featured image', 'field-engine' ),
					'excerpt'         => __( 'Excerpt', 'field-engine' ),
					'author'          => __( 'Author', 'field-engine' ),
					'comments'        => __( 'Comments', 'field-engine' ),
					'revisions'       => __( 'Revisions', 'field-engine' ),
					'page-attributes' => __( 'Page attributes', 'field-engine' ),
					'custom-fields'   => __( 'Custom fields', 'field-engine' ),
					'post-formats'    => __( 'Post formats', 'field-engine' ),
					'trackbacks'      => __( 'Trackbacks', 'field-engine' ),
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
					if ( TFENG_POST_TYPE !== $type->name ) {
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
			'all_items'     => $l( __( 'All %s', 'field-engine' ), $many ),
			/* translators: %s: singular or plural name */
			'edit_item'     => $l( __( 'Edit %s', 'field-engine' ), $one ),
			/* translators: %s: singular or plural name */
			'view_item'     => $l( __( 'View %s', 'field-engine' ), $one ),
			/* translators: %s: singular or plural name */
			'add_new_item'  => $l( __( 'Add New %s', 'field-engine' ), $one ),
			/* translators: %s: singular or plural name */
			'new_item'      => $l( __( 'New %s', 'field-engine' ), $one ),
			/* translators: %s: singular or plural name */
			'search_items'  => $l( __( 'Search %s', 'field-engine' ), $many ),
			/* translators: %s: singular or plural name */
			'not_found'     => $l( __( 'No %s found', 'field-engine' ), strtolower( $many ) ),
		);
		if ( 'taxonomy' === $kind ) {
			/* translators: %s: singular or plural name */
			$labels['update_item']   = $l( __( 'Update %s', 'field-engine' ), $one );
			/* translators: %s: singular or plural name */
			$labels['new_item_name'] = $l( __( 'New %s Name', 'field-engine' ), $one );
			/* translators: %s: singular or plural name */
			$labels['parent_item']   = $l( __( 'Parent %s', 'field-engine' ), $one );
		} else {
			$labels['add_new']            = __( 'Add New', 'field-engine' );
			/* translators: %s: singular or plural name */
			$labels['not_found_in_trash'] = $l( __( 'No %s found in Trash', 'field-engine' ), strtolower( $many ) );
			/* translators: %s: singular or plural name */
			$labels['archives']           = $l( __( '%s Archives', 'field-engine' ), $one );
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
				'edit.php?post_type=' . TFENG_POST_TYPE,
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
				wp_enqueue_style( 'tfeng-admin', TFENG_URL . 'assets/css/admin.css', array( 'tfeng-icons' ), TFENG_VERSION . '.' . filemtime( TFENG_DIR . 'assets/css/admin.css' ) );
				wp_enqueue_script( 'tfeng-content-types', TFENG_URL . 'assets/js/content-types.js', array(), TFENG_VERSION . '.' . filemtime( TFENG_DIR . 'assets/js/content-types.js' ), true );
			}
		}
	}

	private static function url( $kind, array $args = array() ) {
		$kinds = self::kinds();
		return add_query_arg( $args, admin_url( 'edit.php?post_type=' . TFENG_POST_TYPE . '&page=' . $kinds[ $kind ]['page'] ) );
	}

	private static function kind_from_request() {
		$kind = isset( $_REQUEST['kind'] ) ? sanitize_key( wp_unslash( $_REQUEST['kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( self::kinds()[ $kind ] ) ) {
			wp_die( esc_html__( 'Unknown content type.', 'field-engine' ) );
		}
		return $kind;
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'field-engine' ), '', array( 'response' => 403 ) );
		}
		$kind = self::kind_from_request();
		check_admin_referer( 'tfeng_save_' . $kind );
		$k = self::kinds()[ $kind ];

		$orig = isset( $_POST['original'] ) ? sanitize_key( wp_unslash( $_POST['original'] ) ) : '';
		$key  = '' !== $orig ? $orig : ( isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '' );
		if ( '' === $key && ! empty( $_POST['singular'] ) ) {
			$key = sanitize_key( str_replace( array( ' ', '-' ), '_', sanitize_text_field( wp_unslash( $_POST['singular'] ) ) ) );
		}
		$items = self::all( $kind );

		$error = '';
		if ( '' === $key || empty( $_POST['plural'] ) || empty( $_POST['singular'] ) ) {
			$error = __( 'Please fill in the plural label, singular label and key.', 'field-engine' );
		} elseif ( strlen( $key ) > $k['max_key'] ) {
			/* translators: %d: maximum number of characters */
			$error = sprintf( __( 'The key can be at most %d characters long.', 'field-engine' ), $k['max_key'] );
		} elseif ( '' === $orig && ( in_array( $key, self::RESERVED, true ) || isset( $items[ $key ] ) || ( 'post_type' === $kind ? post_type_exists( $key ) : taxonomy_exists( $key ) ) ) ) {
			$error = __( 'That key is already used by WordPress or another plugin. Pick another one.', 'field-engine' );
		}
		if ( $error ) {
			wp_safe_redirect( self::url( $kind, array( 'tfeng_error' => rawurlencode( $error ) ) ) );
			exit;
		}

		$items[ $key ] = self::clean( $kind, $_POST, $key ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is cleaned in clean().
		update_option( $k['option'], $items, true );
		update_option( self::FLUSH_OPTION, 1 );
		wp_safe_redirect( self::url( $kind, array( 'tfeng_notice' => 'saved' ) ) );
		exit;
	}

	public static function delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'field-engine' ), '', array( 'response' => 403 ) );
		}
		$kind = self::kind_from_request();
		$key  = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : '';
		check_admin_referer( 'tfeng_delete_' . $kind . '_' . $key );
		$items = self::all( $kind );
		unset( $items[ $key ] );
		update_option( self::kinds()[ $kind ]['option'], $items, true );
		update_option( self::FLUSH_OPTION, 1 );
		wp_safe_redirect( self::url( $kind, array( 'tfeng_notice' => 'deleted' ) ) );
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
					'general' => array( __( 'General', 'field-engine' ), array( 'description', 'show_admin_column' ) ),
					'urls'    => array( __( 'URLs', 'field-engine' ), array( 'rewrite_slug' ) ),
					'rest'    => array( __( 'REST API', 'field-engine' ), array( 'show_in_rest' ) ),
				),
			);
		}
		return array(
			'basic' => array( 'public', 'hierarchical', 'taxonomies' ),
			'tabs'  => array(
				'general'    => array( __( 'General', 'field-engine' ), array( 'supports', 'description' ) ),
				'visibility' => array( __( 'Visibility', 'field-engine' ), array( 'menu_icon', 'menu_position', 'exclude_from_search' ) ),
				'urls'       => array( __( 'URLs', 'field-engine' ), array( 'has_archive', 'rewrite_slug' ) ),
				'rest'       => array( __( 'REST API', 'field-engine' ), array( 'show_in_rest' ) ),
			),
		);
	}

	/** One setting row: label, control, help. */
	private static function control( $kind, $name, array $item ) {
		$def = self::settings( $kind )[ $name ];
		$id  = 'tfeng-ct-' . $name;
		echo '<div class="tfeng-ct-field tfeng-ct-field--' . esc_attr( $def[1] ) . '">';
		if ( 'checkbox' === $def[1] ) {
			echo '<label class="tfeng-switch"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( ! empty( $item[ $name ] ), true, false ) . ' /><span class="tfeng-switch__track"></span><span class="tfeng-switch__text">' . esc_html( $def[0] ) . '</span></label>';
		} else {
			echo '<label class="tfeng-ct-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $def[0] ) . '</label>';
			if ( 'checks' === $def[1] ) {
				echo '<div class="tfeng-ct-checks" id="' . esc_attr( $id ) . '">';
				foreach ( self::choices( $def[4] ) as $val => $label ) {
					echo '<label class="tfeng-ct-chip"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $val ) . '" ' . checked( in_array( $val, (array) $item[ $name ], true ), true, false ) . ' /><span>' . esc_html( $label ) . '</span></label>';
				}
				echo '</div>';
			} elseif ( 'textarea' === $def[1] ) {
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="3">' . esc_textarea( $item[ $name ] ) . '</textarea>';
			} elseif ( 'menu_icon' === $name ) {
				echo '<div class="tfeng-ct-icon"><span class="dashicons ' . esc_attr( '' !== $item[ $name ] ? $item[ $name ] : 'dashicons-admin-post' ) . '"></span><input type="text" class="code" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $item[ $name ] ) . '" /></div>';
			} else {
				echo '<input type="' . ( 'number' === $def[1] ? 'number' : 'text' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $item[ $name ] ) . '"' . ( 'rewrite_slug' === $name ? ' class="code" placeholder="' . esc_attr( '' !== $item['key'] ? $item['key'] : 'movie' ) . '"' : '' ) . ' />';
			}
		}
		if ( '' !== $def[3] ) {
			echo '<p class="tfeng-ct-field__help">' . esc_html( $def[3] ) . '</p>';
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
		$notice   = isset( $_GET['tfeng_notice'] ) ? sanitize_key( wp_unslash( $_GET['tfeng_notice'] ) ) : '';
		$error    = isset( $_GET['tfeng_error'] ) ? sanitize_text_field( wp_unslash( $_GET['tfeng_error'] ) ) : '';
		// phpcs:enable
		$edit = isset( $items[ $edit_key ] ) ? $items[ $edit_key ] : null;

		echo '<div class="wrap tfeng-ct">';
		if ( 'saved' === $notice ) {
			/* translators: %s: Post Type / Taxonomy */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( '%s saved.', 'field-engine' ), $k['singular'] ) ) . '</p></div>';
		} elseif ( 'deleted' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Deleted. Content that was already created is kept in the database and comes back if you add the same key again.', 'field-engine' ) . '</p></div>';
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
		<div class="tfeng-ct-head">
			<h1><?php echo esc_html( $k['title'] ); ?></h1>
			<a class="tfeng-ct-btn" href="<?php echo esc_url( $add ); ?>"><span class="tfeng-i tfeng-i--sm tfeng-i--plus" aria-hidden="true"></span><?php echo esc_html( sprintf( /* translators: %s: Post Type / Taxonomy */ __( 'Add %s', 'field-engine' ), $k['singular'] ) ); ?></a>
		</div>
		<hr class="wp-header-end" />

		<?php if ( ! $items ) : ?>
			<div class="tfeng-ct-empty">
				<span class="tfeng-ct-empty__icon"><span class="tfeng-i tfeng-i--lg <?php echo 'taxonomy' === $kind ? 'tfeng-i--type-taxonomy' : 'tfeng-i--page'; ?>" aria-hidden="true"></span></span>
				<h2><?php echo esc_html( sprintf( /* translators: %s: Post Type / Taxonomy */ __( 'Add Your First %s', 'field-engine' ), $k['singular'] ) ); ?></h2>
				<p>
					<?php
					echo 'taxonomy' === $kind
						? esc_html__( 'Taxonomies group content, like categories and tags do. Create one, attach it to post types, and it gets its own admin screen.', 'field-engine' )
						: esc_html__( 'Post types are content you manage separately from posts and pages, such as movies, events or products. Create one and it gets its own admin menu.', 'field-engine' );
					?>
				</p>
				<a class="tfeng-ct-btn" href="<?php echo esc_url( $add ); ?>"><span class="tfeng-i tfeng-i--sm tfeng-i--plus" aria-hidden="true"></span><?php echo esc_html( sprintf( /* translators: %s: Post Type / Taxonomy */ __( 'Add %s', 'field-engine' ), $k['singular'] ) ); ?></a>
			</div>
			<?php
			return;
		endif;
		?>
		<div class="tfeng-ct-table-card">
			<table class="tfeng-ct-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Label', 'field-engine' ); ?></th>
						<th><?php esc_html_e( 'Key', 'field-engine' ); ?></th>
						<th><?php echo 'taxonomy' === $kind ? esc_html__( 'Post Types', 'field-engine' ) : esc_html__( 'Taxonomies', 'field-engine' ); ?></th>
						<th class="num"><?php echo 'taxonomy' === $kind ? esc_html__( 'Terms', 'field-engine' ) : esc_html__( 'Entries', 'field-engine' ); ?></th>
						<th><?php esc_html_e( 'Status', 'field-engine' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $items as $key => $row ) : ?>
					<?php
					$linked = 'taxonomy' === $kind ? $row['post_types'] : $row['taxonomies'];
					if ( 'taxonomy' === $kind ) {
						$count = taxonomy_exists( $key ) ? (int) wp_count_terms( array( 'taxonomy' => $key, 'hide_empty' => false ) ) : 0;
						$list  = admin_url( 'edit-tags.php?taxonomy=' . $key );
						$icon  = 'tfeng-i tfeng-i--type-taxonomy';
					} else {
						$counts = post_type_exists( $key ) ? wp_count_posts( $key ) : null;
						$count  = $counts ? array_sum( array_map( 'intval', (array) $counts ) ) : 0;
						$list   = admin_url( 'edit.php?post_type=' . $key );
						$icon   = 'dashicons ' . ( '' !== $row['menu_icon'] ? $row['menu_icon'] : 'dashicons-admin-post' );
					}
					$edit_url = self::url( $kind, array( 'edit' => $key ) );
					$del_url  = wp_nonce_url( admin_url( 'admin-post.php?action=tfeng_delete_content_type&kind=' . $kind . '&key=' . rawurlencode( $key ) ), 'tfeng_delete_' . $kind . '_' . $key );
					?>
					<tr>
						<td>
							<div class="tfeng-ct-name">
								<span class="tfeng-ct-name__icon"><span class="<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span></span>
								<div>
									<a class="tfeng-ct-name__title" href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $row['plural'] ); ?></a>
									<div class="tfeng-ct-actions">
										<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'field-engine' ); ?></a>
										<a href="<?php echo esc_url( $list ); ?>"><?php esc_html_e( 'View items', 'field-engine' ); ?></a>
										<a class="is-danger" href="<?php echo esc_url( $del_url ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this? Existing content stays in the database.', 'field-engine' ) ); ?>');"><?php esc_html_e( 'Delete', 'field-engine' ); ?></a>
									</div>
								</div>
							</div>
						</td>
						<td><code><?php echo esc_html( $key ); ?></code></td>
						<td>
							<?php if ( $linked ) : ?>
								<?php foreach ( $linked as $l ) : ?><span class="tfeng-ct-tag"><?php echo esc_html( $l ); ?></span><?php endforeach; ?>
							<?php else : ?>
								<span class="tfeng-ct-muted">—</span>
							<?php endif; ?>
						</td>
						<td class="num"><a href="<?php echo esc_url( $list ); ?>"><?php echo (int) $count; ?></a></td>
						<td><span class="tfeng-status<?php echo $row['active'] ? ' tfeng-status--on' : ''; ?>"><?php echo $row['active'] ? esc_html__( 'Active', 'field-engine' ) : esc_html__( 'Inactive', 'field-engine' ); ?></span></td>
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
		$heading = sprintf( $edit ? __( 'Edit %s', 'field-engine' ) : __( 'Add New %s', 'field-engine' ), $k['singular'] );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tfeng-ct-form">
			<input type="hidden" name="action" value="tfeng_save_content_type" />
			<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>" />
			<input type="hidden" name="original" value="<?php echo esc_attr( $edit ? $edit['key'] : '' ); ?>" />
			<?php wp_nonce_field( 'tfeng_save_' . $kind ); ?>

			<div class="tfeng-ct-head">
				<a class="tfeng-ct-back" href="<?php echo esc_url( self::url( $kind ) ); ?>"><span class="tfeng-i tfeng-i--sm tfeng-i--chevron-left" aria-hidden="true"></span><?php echo esc_html( $k['title'] ); ?></a>
				<h1><?php echo esc_html( $heading ); ?></h1>
				<button type="submit" class="tfeng-ct-btn tfeng-ct-btn--primary"><?php echo $edit ? esc_html__( 'Save Changes', 'field-engine' ) : esc_html( sprintf( /* translators: %s: Post Type / Taxonomy */ __( 'Save %s', 'field-engine' ), $k['singular'] ) ); ?></button>
			</div>
			<hr class="wp-header-end" />

			<div class="tfeng-ct-card">
				<div class="tfeng-ct-card__head"><span class="tfeng-i tfeng-i--settings" aria-hidden="true"></span><h2><?php esc_html_e( 'Basic Settings', 'field-engine' ); ?></h2></div>
				<div class="tfeng-ct-card__body">
					<div class="tfeng-ct-names">
						<div class="tfeng-ct-field">
							<label class="tfeng-ct-field__label" for="tfeng-ct-plural"><?php esc_html_e( 'Plural Label', 'field-engine' ); ?> <span class="req">*</span></label>
							<input type="text" id="tfeng-ct-plural" name="plural" value="<?php echo esc_attr( $item['plural'] ); ?>" placeholder="<?php echo esc_attr( $k['example'][0] ); ?>" required />
						</div>
						<div class="tfeng-ct-field">
							<label class="tfeng-ct-field__label" for="tfeng-ct-singular"><?php esc_html_e( 'Singular Label', 'field-engine' ); ?> <span class="req">*</span></label>
							<input type="text" id="tfeng-ct-singular" name="singular" value="<?php echo esc_attr( $item['singular'] ); ?>" placeholder="<?php echo esc_attr( $k['example'][1] ); ?>" required />
						</div>
						<div class="tfeng-ct-field">
							<label class="tfeng-ct-field__label" for="tfeng-ct-key"><?php echo esc_html( sprintf( /* translators: %s: Post Type / Taxonomy */ __( '%s Key', 'field-engine' ), $k['singular'] ) ); ?> <span class="req">*</span></label>
							<input type="text" id="tfeng-ct-key" class="code" name="key" value="<?php echo esc_attr( $item['key'] ); ?>" placeholder="<?php echo esc_attr( $k['example'][2] ); ?>" maxlength="<?php echo (int) $k['max_key']; ?>" <?php disabled( (bool) $edit ); ?> />
							<p class="tfeng-ct-field__help">
								<?php
								echo esc_html(
									$edit
										? __( 'The key cannot be changed once created.', 'field-engine' )
										/* translators: %d: maximum characters */
										: sprintf( __( 'Lowercase letters, numbers and underscores, max %d characters.', 'field-engine' ), $k['max_key'] )
								);
								?>
							</p>
						</div>
					</div>
					<div class="tfeng-ct-switches">
						<?php
						foreach ( $sections['basic'] as $name ) {
							if ( 'checkbox' === self::settings( $kind )[ $name ][1] ) {
								self::control( $kind, $name, $item );
							}
						}
						?>
						<div class="tfeng-ct-field tfeng-ct-field--checkbox">
							<label class="tfeng-switch"><input type="checkbox" name="active" value="1" <?php checked( ! empty( $item['active'] ) ); ?> /><span class="tfeng-switch__track"></span><span class="tfeng-switch__text"><?php esc_html_e( 'Active', 'field-engine' ); ?></span></label>
							<p class="tfeng-ct-field__help"><?php esc_html_e( 'Off keeps the settings but does not register it.', 'field-engine' ); ?></p>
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

			<div class="tfeng-ct-card">
				<div class="tfeng-ct-card__head"><span class="tfeng-i tfeng-i--sliders" aria-hidden="true"></span><h2><?php esc_html_e( 'Advanced Settings', 'field-engine' ); ?></h2></div>
				<div class="tfeng-ct-tabs" role="tablist">
					<?php $first = true; ?>
					<?php foreach ( $sections['tabs'] as $tab => $t ) : ?>
						<button type="button" role="tab" class="<?php echo $first ? 'is-active' : ''; ?>" data-tab="<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $t[0] ); ?></button>
						<?php $first = false; ?>
					<?php endforeach; ?>
				</div>
				<?php $first = true; ?>
				<?php foreach ( $sections['tabs'] as $tab => $t ) : ?>
					<div class="tfeng-ct-card__body tfeng-ct-pane" data-pane="<?php echo esc_attr( $tab ); ?>"<?php echo $first ? '' : ' hidden'; ?>>
						<?php
						foreach ( $t[1] as $name ) {
							self::control( $kind, $name, $item );
						}
						$first = false;
						?>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="tfeng-ct-foot">
				<button type="submit" class="tfeng-ct-btn tfeng-ct-btn--primary"><?php echo $edit ? esc_html__( 'Save Changes', 'field-engine' ) : esc_html( sprintf( /* translators: %s: Post Type / Taxonomy */ __( 'Save %s', 'field-engine' ), $k['singular'] ) ); ?></button>
			</div>
		</form>
		<?php
	}
}
