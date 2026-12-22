<?php
/**
 * Turns saved field group configs into real Carbon Fields containers and fields.
 *
 * Carbon Fields calls `is_callable()` on several string arguments (header templates, HTML,
 * option lists). Because those values are user-entered here, they are wrapped in closures or
 * rejected when callable, so a value such as "phpinfo" can never be executed.
 */

defined( 'ABSPATH' ) || exit;

use Carbon_Fields\Container\Container;
use Carbon_Fields\Field\Field;

class FIELDENGINE_Registrar {

	/** @var string[] */
	private static $errors = array();

	/** @var array[] Options page slug => field groups attached to it. */
	private static $page_groups = array();

	public static function init() {
		add_action( 'carbon_fields_register_fields', array( __CLASS__, 'register' ) );
		add_action( 'admin_notices', array( __CLASS__, 'print_errors' ) );
		add_action( 'carbon_fields_post_meta_container_saved', array( __CLASS__, 'save_terms' ), 10, 2 );
		add_filter( 'carbon_fields_map_field_api_key', array( __CLASS__, 'maps_api_key' ) );
	}

	/**
	 * Taxonomy fields with "Also assign the selected terms to the post": after the container saves, the chosen terms
	 * become the post's real terms in each taxonomy the field offers, so queries and archives see them.
	 *
	 * @param int                                $post_id   Saved post.
	 * @param \Carbon_Fields\Container\Container $container The container that saved.
	 */
	public static function save_terms( $post_id, $container ) {
		$wanted = array();
		foreach ( FIELDENGINE_Registry::get_groups() as $group ) {
			if ( empty( $group['active'] ) || empty( $group['fields'] ) ) {
				continue;
			}
			foreach ( FIELDENGINE_Registry::expand_clones( $group['fields'] ) as $def ) {
				if ( 'taxonomy' === $def['type'] && ! empty( $def['settings']['save_terms'] ) ) {
					$wanted[ '_' . $def['name'] ] = ! empty( $def['settings']['taxonomies'] ) ? (array) $def['settings']['taxonomies'] : array( 'category' );
				}
			}
		}
		if ( ! $wanted ) {
			return;
		}

		$post_type = get_post_type( $post_id );
		foreach ( $container->get_fields() as $field ) {
			$base = '_' . ltrim( $field->get_base_name(), '_' );
			if ( ! isset( $wanted[ $base ] ) ) {
				continue;
			}
			$by_taxonomy = array_fill_keys( $wanted[ $base ], array() );
			foreach ( (array) $field->get_value() as $item ) {
				if ( isset( $item['subtype'], $item['id'] ) && isset( $by_taxonomy[ $item['subtype'] ] ) ) {
					$by_taxonomy[ $item['subtype'] ][] = (int) $item['id'];
				}
			}
			foreach ( $by_taxonomy as $taxonomy => $ids ) {
				if ( taxonomy_exists( $taxonomy ) && is_object_in_taxonomy( $post_type, $taxonomy ) ) {
					wp_set_object_terms( $post_id, $ids, $taxonomy );
				}
			}
		}
	}

	public static function maps_api_key( $key ) {
		$settings = get_option( FIELDENGINE_Tools::SETTINGS_OPTION, array() );
		return ! empty( $settings['maps_api_key'] ) ? $settings['maps_api_key'] : $key;
	}

	public static function register() {
		self::$page_groups = array();
		self::register_groups();
		self::register_option_pages();
	}

	/**
	 * Whether this request is Elementor's editor page. It is a post edit screen, but it has no metabox area, so Carbon
	 * Fields' box script finds nothing to attach to and logs "Could not find DOM element for container" for every group.
	 * Values are still read in the preview, which is a front-end request, and Elementor saves through admin-ajax.
	 */
	private static function is_elementor_editor() {
		global $pagenow;
		return is_admin() && 'post.php' === $pagenow && isset( $_GET['action'] ) && 'elementor' === $_GET['action']; // phpcs:ignore WordPress.Security.NonceVerification
	}

	private static function register_groups() {
		if ( self::is_elementor_editor() ) {
			return;
		}
		foreach ( FIELDENGINE_Registry::get_groups() as $group ) {
			if ( empty( $group['active'] ) ) {
				continue;
			}
			try {
				self::register_group( $group );
			} catch ( \Throwable $e ) {
				self::$errors[] = sprintf(
					/* translators: 1: field group title, 2: error message */
					__( 'Field group "%1$s" could not be registered: %2$s', 'tfe-the-field-engine' ),
					$group['title'],
					wp_strip_all_tags( $e->getMessage() )
				);
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( '[tfe-the-field-engine] ' . end( self::$errors ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				}
			}
		}
	}

	public static function print_errors() {
		if ( ! self::$errors || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		foreach ( self::$errors as $message ) {
			printf( '<div class="notice notice-error"><p><strong>The Field Engine:</strong> %s</p></div>', esc_html( $message ) );
		}
	}

	/* ------------------------------------------------------------------ containers */

	/** One Carbon container per location type; the same fields are registered on each. */
	private static function register_group( array $group ) {
		foreach ( FIELDENGINE_Location::targets( $group ) as $i => $target ) {
			$id = 0 === $i ? $group['key'] : $group['key'] . '_' . $target['container'];
			if ( 'block' === $target['container'] ) {
				// "Block is equal to Hero": every named block gets its own container with the same fields.
				foreach ( self::block_names( $target['location'], $group['title'] ) as $name ) {
					self::register_target( $group, 'block', array(), $id . '_' . sanitize_title( $name ), $name );
				}
				continue;
			}
			if ( 'theme_options' === $target['container'] ) {
				$slugs = self::option_page_slugs( $target['location'] );
				if ( $slugs ) {
					// Carbon allows one container per page, so groups sharing a page are merged later.
					foreach ( $slugs as $slug ) {
						self::$page_groups[ $slug ][] = $group;
					}
					continue;
				}
			}
			self::register_target( $group, $target['container'], $target['location'], $id );
		}
	}

	/** Slugs from the "Options Page is equal to …" rules. */
	private static function option_page_slugs( array $location ) {
		$slugs = array();
		foreach ( $location as $set ) {
			foreach ( $set as $rule ) {
				if ( 'options_page' === $rule['param'] && '=' === $rule['operator'] && '' !== $rule['value'] ) {
					$slugs[ $rule['value'] ] = $rule['value'];
				}
			}
		}
		return array_values( $slugs );
	}

	/**
	 * One container per options page, under the shared "Theme Options" menu. When several groups
	 * share a page each one becomes a tab named after the group.
	 */
	private static function register_option_pages() {
		foreach ( self::$page_groups as $slug => $groups ) {
			$page = FIELDENGINE_Options_Pages::get( $slug );
			if ( ! $page ) {
				continue;
			}
			$merged           = $groups[0];
			$merged['title']  = $page['title'];
			$merged['fields'] = array();
			foreach ( $groups as $group ) {
				if ( count( $groups ) > 1 ) {
					$merged['fields'][] = array( 'type' => 'tab', 'label' => $group['title'], 'name' => '' );
				}
				$merged['fields'] = array_merge( $merged['fields'], $group['fields'] );
			}
			$merged['options_page'] = array(
				'slug'          => $slug,
				'menu_title'    => $page['title'],
				'parent'        => 'custom',
				'custom_parent' => FIELDENGINE_Options_Pages::TOP_SLUG,
				'icon'          => '',
				'position'      => '',
				'capability'    => $page['capability'],
			);
			try {
				self::register_target( $merged, 'theme_options', array(), 'fieldengine_page_' . $slug );
			} catch ( \Throwable $e ) {
				self::$errors[] = sprintf(
					/* translators: 1: options page title, 2: error message */
					__( 'Options page "%1$s" could not be registered: %2$s', 'tfe-the-field-engine' ),
					$page['title'],
					wp_strip_all_tags( $e->getMessage() )
				);
			}
		}
	}

	/** Names from the "Block is equal to …" rules; the group title when there are none. */
	private static function block_names( array $location, $fallback ) {
		$names   = array();
		$exclude = array();
		foreach ( $location as $set ) {
			foreach ( $set as $rule ) {
				if ( 'block' !== $rule['param'] || '' === trim( $rule['value'] ) ) {
					continue;
				}
				$slug = sanitize_title( $rule['value'] );
				if ( '!=' === $rule['operator'] ) {
					$exclude[ $slug ] = true; // "is not equal to": never create that block.
				} else {
					$names[ $slug ] = trim( $rule['value'] );
				}
			}
		}
		if ( ! $names ) {
			$names[ sanitize_title( $fallback ) ] = $fallback;
		}
		return array_values( array_diff_key( $names, $exclude ) );
	}

	private static function register_target( array $group, $type, array $location, $id, $title = null ) {
		$title = null === $title ? $group['title'] : $title;
		$containers = FIELDENGINE_Location::containers();
		if ( ! isset( $containers[ $type ] ) ) {
			return;
		}

		$sets = self::location_sets( $location );
		if ( false === $sets ) {
			return; // Every rule group is ruled out right now (e.g. by post status).
		}
		if ( ! empty( $containers[ $type ]['rules_required'] ) && ! $sets ) {
			return; // Post meta groups without a rule are intentionally shown nowhere.
		}

		$container = Container::make( $type, $id, $title );
		if ( ! $container ) {
			return;
		}

		if ( 'post_meta' === $type ) {
			$container->set_context( $group['context'] );
			$container->set_priority( $group['priority'] );
		}

		if ( 'block' === $type ) {
			self::apply_block( $container, $group, $title );
		}

		if ( 'theme_options' === $type ) {
			self::apply_options_page( $container, $group );
			if ( ! empty( $group['options_page']['capability'] ) ) {
				$container->where( 'current_user_capability', '=', $group['options_page']['capability'] );
			}
		}

		if ( is_array( $sets ) && $sets ) {
			$container->where(
				function ( $collection ) use ( $sets ) {
					self::apply_sets( $collection, $sets );
				}
			);
		}

		// Fields before the first tab stay untabbed; every tab field opens a new tab.
		$untabbed = array();
		$tabs     = array();
		$current  = null;
		$group['fields'] = FIELDENGINE_Registry::expand_clones( $group['fields'] );
		$names    = self::names( $group['fields'] );

		foreach ( $group['fields'] as $def ) {
			if ( 'tab' === $def['type'] ) {
				$tabs[] = array(
					'label'  => $def['label'],
					'fields' => array(),
				);
				$current = count( $tabs ) - 1;
				continue;
			}
			$field = self::build_field( $def, $names );
			if ( ! $field ) {
				continue;
			}
			if ( null === $current ) {
				$untabbed[] = $field;
			} else {
				$tabs[ $current ]['fields'][] = $field;
			}
		}

		if ( $untabbed ) {
			$container->add_fields( $untabbed );
		}
		foreach ( $tabs as $tab ) {
			if ( $tab['fields'] ) {
				$container->add_tab( $tab['label'], $tab['fields'] );
			}
		}
		if ( $tabs && 'vertical' === $group['tab_layout'] ) {
			$container->set_layout( 'tabbed-vertical' );
		}
	}

	/**
	 * Block settings plus the front-end/preview output: a theme template if there is one, a plain field list otherwise.
	 */
	private static function apply_block( $container, array $group, $title ) {
		$b = $group['block'];
		if ( '' !== $b['description'] ) {
			$container->set_description( $b['description'] );
		}
		$container->set_category( $b['category'] );
		$container->set_icon( $b['icon'] );
		$container->set_mode( $b['mode'] );

		$slug = sanitize_title( $title );
		$defs = array();
		foreach ( $group['fields'] as $def ) {
			if ( 'tab' !== $def['type'] ) {
				$defs[ $def['name'] ] = $def['label'];
			}
		}

		$container->set_render_callback(
			function ( $fields, $attributes, $content, $post_id, $block ) use ( $slug, $title, $defs ) {
				// Themes can supply blocks/{block-name-slug}.php (or template-parts/blocks/…); it gets $fields, $attributes, $content, $post_id, $block.
				$template = locate_template( array( 'blocks/' . $slug . '.php', 'template-parts/blocks/' . $slug . '.php' ) );
				if ( $template ) {
					include $template;
					return;
				}
				echo '<div class="fieldengine-block fieldengine-block-' . esc_attr( $slug ) . '"><strong>' . esc_html( $title ) . '</strong>';
				foreach ( (array) $fields as $name => $value ) {
					if ( is_array( $value ) || is_object( $value ) || '' === (string) $value ) {
						continue;
					}
					echo '<div><em>' . esc_html( isset( $defs[ $name ] ) ? $defs[ $name ] : $name ) . ':</em> ' . esc_html( (string) $value ) . '</div>';
				}
				echo '</div>';
			}
		);
	}

	private static function apply_options_page( $container, array $group ) {
		$o      = $group['options_page'];
		$parent = 'custom' === $o['parent'] ? $o['custom_parent'] : $o['parent'];
		$slug   = '' !== $o['slug'] ? $o['slug'] : sanitize_title( $group['title'] );

		if ( $parent ) {
			$container->set_page_parent( $parent );
		} elseif ( $o['icon'] ) {
			$container->set_icon( $o['icon'] );
		}
		if ( $slug ) {
			$container->set_page_file( $slug . '.php' );
		}
		if ( '' !== $o['menu_title'] ) {
			$container->set_page_menu_title( $o['menu_title'] );
		}
		if ( '' !== $o['position'] && is_numeric( $o['position'] ) ) {
			$container->set_page_menu_position( $o['position'] + 0 );
		}
	}

	/* ------------------------------------------------------------------ location */

	/**
	 * Location config -> list of AND-sets of [ condition, operator, value ].
	 */
	private static function location_sets( array $location ) {
		$sets   = array();
		$tested = false;
		foreach ( $location as $set ) {
			$rules     = array();
			$dead      = false;
			$satisfied = false;
			foreach ( $set as $rule ) {
				// Post status can't be a Carbon condition, so it is decided here for the screen being loaded.
				if ( 'post_status' === $rule['param'] ) {
					$tested = true;
					if ( ! self::status_matches( $rule['operator'], $rule['value'] ) ) {
						$dead = true;
						break;
					}
					$satisfied = true;
					continue;
				}
				$mapped = self::map_rule( $rule );
				if ( null !== $mapped ) {
					$rules[] = $mapped;
				}
			}
			if ( $dead ) {
				continue;
			}
			if ( $rules ) {
				$sets[] = $rules;
			} elseif ( $satisfied ) {
				return true; // Only a matching status rule: the group applies everywhere on this screen.
			}
		}
		return $tested && ! $sets ? false : $sets;
	}

	/** True when the post being edited (if any) has the wanted status; outside post edit screens the rule never excludes. */
	private static function status_matches( $operator, $wanted ) {
		global $pagenow;
		if ( ! is_admin() || ! in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) ) {
			return true;
		}
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : ( isset( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		$status  = $post_id ? get_post_status( $post_id ) : 'auto-draft';
		$status  = $status ? $status : 'auto-draft';
		return '!=' === $operator ? $status !== $wanted : $status === $wanted;
	}

	/**
	 * Rule as saved -> [ condition, operator, value ] for Carbon Fields, or null to skip it.
	 */
	private static function map_rule( array $rule ) {
		$op    = $rule['operator'];
		$value = $rule['value'];

		switch ( $rule['param'] ) {
			case 'post_category':
				return array(
					'post_term',
					$op,
					array(
						'value'    => $value,
						'field'    => 'slug',
						'taxonomy' => 'category',
					),
				);

			case 'page_template':
				return array( 'post_template', $op, $value );

			case 'page_id':
				return array( 'post_id', $op, (int) $value );

			case 'page_type':
				switch ( $value ) {
					case 'front_page':
						return array( 'post_id', $op, (int) get_option( 'page_on_front' ) ? (int) get_option( 'page_on_front' ) : -1 );
					case 'posts_page':
						return array( 'post_id', $op, (int) get_option( 'page_for_posts' ) ? (int) get_option( 'page_for_posts' ) : -1 );
					case 'top_level':
						return '!=' === $op ? array( 'post_level', '>=', 2 ) : array( 'post_level', '=', 1 );
					case 'child':
						return '!=' === $op ? array( 'post_level', '=', 1 ) : array( 'post_level', '>=', 2 );
				}
				return null;
		}

		$value = self::location_value( $rule['param'], $value );
		return null === $value ? null : array( $rule['param'], $op, $value );
	}

	private static function location_value( $param, $value ) {
		switch ( $param ) {
			case 'post_id':
			case 'post_parent_id':
			case 'post_ancestor_id':
			case 'post_level':
			case 'term_level':
			case 'user_id':
			case 'current_user_id':
				return (int) $value;

			case 'post_format':
				return 'standard' === $value ? '' : $value;

			case 'post_term':
				$parts = explode( ':', $value, 2 );
				if ( 2 !== count( $parts ) || '' === $parts[0] || '' === $parts[1] ) {
					return null;
				}
				return array(
					'value'    => $parts[1],
					'field'    => 'slug',
					'taxonomy' => $parts[0],
				);

			default:
				return $value;
		}
	}

	/**
	 * (A AND B) OR (C) — each set becomes its own nested collection so precedence is exact.
	 *
	 * @param object $collection Anything with where() / or_where().
	 */
	private static function apply_sets( $collection, array $sets ) {
		$first = true;
		foreach ( $sets as $rules ) {
			$callback = function ( $inner ) use ( $rules ) {
				foreach ( $rules as $rule ) {
					$inner->where( $rule[0], $rule[1], $rule[2] );
				}
			};
			if ( $first ) {
				$collection->where( $callback );
				$first = false;
			} else {
				$collection->or_where( $callback );
			}
		}
	}

	/* ------------------------------------------------------------------ fields */

	private static function names( array $defs ) {
		$names = array();
		foreach ( $defs as $def ) {
			if ( 'tab' !== $def['type'] ) {
				$names[] = $def['name'];
			}
		}
		return $names;
	}

	/**
	 * @return Field[]
	 */
	private static function build_fields( array $defs ) {
		$defs   = FIELDENGINE_Registry::expand_clones( $defs );
		$names  = self::names( $defs );
		$fields = array();
		foreach ( $defs as $def ) {
			if ( 'tab' === $def['type'] ) {
				continue;
			}
			$field = self::build_field( $def, $names );
			if ( $field ) {
				$fields[] = $field;
			}
		}
		return $fields;
	}

	/**
	 * @param array    $def      Sanitized field config.
	 * @param string[] $siblings Names of all fields on the same level (for conditional logic).
	 * @return Field|null
	 */
	private static function build_field( array $def, array $siblings ) {
		$type  = $def['type'];
		$s     = $def['settings'];
		$label = '' !== $def['label'] ? $def['label'] : $def['name'];

		if ( 'sidebar' === $type ) {
			$field = new FIELDENGINE_Sidebar_Field( 'sidebar', $def['name'], $label );
		} elseif ( 'icon_picker' === $type ) {
			$field = new FIELDENGINE_Icon_Field( 'text', $def['name'], $label );
		} elseif ( 'date' === $type ) {
			$field = new FIELDENGINE_Date_Field( 'date', $def['name'], $label );
		} elseif ( 'html' === $type && ! empty( $s['content'] ) ) {
			// An HTML Block saved before 2.0.0: a note for editors, not an input.
			$field = Field::make( 'html', $def['name'], $label )->set_html(
				function () use ( $s ) {
					return (string) $s['content'];
				}
			);
		} else {
			$field = Field::make( FIELDENGINE_Field_Types::all()[ $type ]['carbon'], $def['name'], $label );
		}
		if ( ! $field ) {
			return null;
		}

		switch ( $type ) {
			case 'range':
				$field->set_attribute( 'type', 'range' );
				self::attr( $field, 'min', $s, 'min' );
				self::attr( $field, 'max', $s, 'max' );
				self::attr( $field, 'step', $s, 'step' );
				$def['classes'] = trim( $def['classes'] . ' fieldengine-ui-range' );
				break;

			case 'true_false':
				$field->set_option_value( 'yes' );
				if ( ! empty( $s['ui'] ) ) {
					$def['classes'] = trim( $def['classes'] . ' fieldengine-ui-toggle' );
				}
				break;

			case 'button_group':
				$options = self::empty_choice( $s );
				foreach ( isset( $s['choices'] ) ? $s['choices'] : array() as $choice ) {
					$options[ $choice['value'] ] = $choice['label'];
				}
				if ( ! $options ) {
					return null;
				}
				$field->add_options( $options );
				$def['classes'] = trim( $def['classes'] . ' fieldengine-ui-buttons' );
				break;

			case 'link':
				$field->add_fields(
					'link',
					$label,
					array(
						Field::make( 'text', 'url', __( 'URL', 'tfe-the-field-engine' ) )->set_attribute( 'type', 'url' )->set_width( 50 ),
						Field::make( 'text', 'title', __( 'Link text', 'tfe-the-field-engine' ) )->set_width( 30 ),
						Field::make( 'checkbox', 'target', __( 'Open in a new tab', 'tfe-the-field-engine' ) )->set_option_value( '_blank' )->set_width( 20 ),
					)
				);
				$field->set_max( 1 );
				$field->setup_labels(
					array(
						'singular_name' => __( 'Link', 'tfe-the-field-engine' ),
						'plural_name'   => __( 'Links', 'tfe-the-field-engine' ),
					)
				);
				$def['classes'] = trim( $def['classes'] . ' fieldengine-ui-single fieldengine-ui-link' );
				break;

			case 'group':
				if ( ! self::apply_complex( $field, $def ) ) {
					return null;
				}
				$field->set_max( 1 );
				$field->setup_labels(
					array(
						'singular_name' => $label,
						'plural_name'   => $label,
					)
				);
				$def['classes'] = trim( $def['classes'] . ' fieldengine-ui-single fieldengine-ui-group' );
				break;

			case 'post_object':
			case 'page_link':
			case 'user':
			case 'taxonomy':
				$types = array();
				if ( 'user' === $type ) {
					$types[] = array( 'type' => 'user' );
				} elseif ( 'taxonomy' === $type ) {
					foreach ( isset( $s['taxonomies'] ) ? $s['taxonomies'] : array() as $taxonomy ) {
						$types[] = array(
							'type'     => 'term',
							'taxonomy' => $taxonomy,
						);
					}
					if ( ! $types ) {
						$types[] = array(
							'type'     => 'term',
							'taxonomy' => 'category',
						);
					}
				} else {
					foreach ( isset( $s['post_types'] ) ? $s['post_types'] : array() as $post_type ) {
						$types[] = array(
							'type'      => 'post',
							'post_type' => $post_type,
						);
					}
					if ( ! $types ) {
						$types[] = array(
							'type'      => 'post',
							'post_type' => 'page_link' === $type ? 'page' : 'post',
						);
					}
				}
				$field->set_types( $types );
				if ( empty( $s['multiple'] ) ) {
					$field->set_max( 1 );
				}
				self::limit_choices( $def['name'], $type, $types, $s );
				break;

			case 'text':
				if ( ! empty( $s['input_type'] ) && 'text' !== $s['input_type'] ) {
					$field->set_attribute( 'type', $s['input_type'] );
				}
				self::attr( $field, 'placeholder', $s, 'placeholder' );
				if ( isset( $s['input_type'] ) && 'number' === $s['input_type'] ) {
					self::attr( $field, 'min', $s, 'min' );
					self::attr( $field, 'max', $s, 'max' );
					self::attr( $field, 'step', $s, 'step' );
				} else {
					self::attr( $field, 'maxLength', $s, 'maxlength' );
				}
				if ( ! empty( $s['readonly'] ) ) {
					$field->set_attribute( 'readOnly', true );
				}
				// Carbon only passes a few attributes to the input, so the text rides along as hex in a class name that fields.js turns back into a label.
					foreach ( array( 'prepend' => 'pre', 'append' => 'app' ) as $setting => $short ) {
						if ( isset( $s[ $setting ] ) && '' !== trim( (string) $s[ $setting ] ) ) {
							$def['classes'] = trim( $def['classes'] . ' fieldengine-' . $short . '-' . bin2hex( mb_substr( trim( (string) $s[ $setting ] ), 0, 20 ) ) );
						}
					}
					break;

			case 'textarea':
				if ( ! empty( $s['rows'] ) ) {
					$field->set_rows( (int) $s['rows'] );
				}
				self::attr( $field, 'placeholder', $s, 'placeholder' );
				self::attr( $field, 'maxLength', $s, 'maxlength' );
				if ( ! empty( $s['readonly'] ) ) {
					$field->set_attribute( 'readOnly', true );
				}
				break;

			case 'rich_text':
				$editor = array( 'media_buttons' => ! empty( $s['media_buttons'] ) );
				if ( isset( $s['toolbar'] ) && 'basic' === $s['toolbar'] ) {
					$editor['teeny'] = true;
				}
				if ( isset( $s['tabs'] ) && 'text' === $s['tabs'] ) {
					$editor['tinymce'] = false;
				} elseif ( isset( $s['tabs'] ) && 'visual' === $s['tabs'] ) {
					$editor['quicktags'] = false;
				}
				$field->set_settings( $editor );
				// Carbon builds each editor from a shared template, so a height can only be applied from the stylesheet:
				// fields.css has one class per 50px between 100 and 1000.
				if ( ! empty( $s['height'] ) ) {
					$height         = (int) ( round( max( 100, min( 1000, (int) $s['height'] ) ) / 50 ) * 50 );
					$def['classes'] = trim( $def['classes'] . ' fieldengine-rt-h-' . $height );
				}
				break;

			case 'icon_picker':
				$sets = FIELDENGINE_Icons::sets_for( isset( $s['sets'] ) ? $s['sets'] : 'both' );
				$field->set_icon_sets( $sets );
				$def['classes'] = trim( $def['classes'] . ' fieldengine-icon-picker fieldengine-icons-' . implode( ' fieldengine-icons-', $sets ) );
				break;

			case 'accordion':
				$def['classes'] = trim( $def['classes'] . ' fieldengine-accordion' . ( ! empty( $s['open'] ) ? ' fieldengine-accordion--open' : '' ) );
				break;

			case 'message':
				$text = esc_html( isset( $s['message'] ) ? (string) $s['message'] : '' );
				$mode = isset( $s['newlines'] ) ? $s['newlines'] : 'paragraphs';
				if ( 'breaks' === $mode ) {
					$text = nl2br( $text );
				} elseif ( 'none' !== $mode ) {
					$text = wpautop( $text );
				}
				$field->set_html(
					function () use ( $text ) {
						return $text;
					}
				);
				// The label is shown for a message (Carbon hides it for an HTML block).
				$def['classes'] = trim( $def['classes'] . ' fieldengine-message' );
				break;

			case 'html':
				if ( ! empty( $s['content'] ) ) {
					break;
				}
				if ( ! empty( $s['rows'] ) ) {
					$field->set_rows( (int) $s['rows'] );
				}
				self::attr( $field, 'placeholder', $s, 'placeholder' );
				$def['classes'] = trim( $def['classes'] . ' fieldengine-html' );
				break;

			case 'checkbox':
				$field->set_option_value( ! empty( $s['option_value'] ) ? $s['option_value'] : 'yes' );
				break;

			case 'radio':
			case 'select':
			case 'multiselect':
			case 'set':
			case 'radio_image':
				$options = in_array( $type, array( 'radio', 'select' ), true ) ? self::empty_choice( $s ) : array();
				foreach ( isset( $s['choices'] ) ? $s['choices'] : array() as $choice ) {
					$options[ $choice['value'] ] = $choice['label'];
				}
				if ( ! $options || is_callable( $options ) ) {
					return null;
				}
				$field->add_options( $options );
				if ( 'set' === $type && ! empty( $s['limit_options'] ) ) {
					$field->limit_options( (int) $s['limit_options'] );
				}
				break;

			case 'image':
			case 'file':
			case 'media_gallery':
				if ( 'media_gallery' !== $type && ! empty( $s['value_type'] ) ) {
					$field->set_value_type( $s['value_type'] );
				}
				$file_types = self::list_from( isset( $s['file_types'] ) ? $s['file_types'] : '' );
				if ( $file_types && 'image' !== $type ) {
					$field->set_type( $file_types );
				}
				if ( 'media_gallery' === $type ) {
					$field->set_duplicates_allowed( ! empty( $s['duplicates'] ) );
					$field->set_edit_inline( ! empty( $s['edit_inline'] ) );
				}
				break;

			case 'date':
			case 'time':
			case 'date_time':
				$presets = FIELDENGINE_Field_Types::format_presets( $type );
				$choice  = isset( $s['format'], $presets[ $s['format'] ] ) ? $presets[ $s['format'] ] : reset( $presets );
				if ( isset( $s['format'] ) && 'custom' === $s['format'] ) {
					// An unusable custom format falls back to the first preset rather than breaking the field.
					$custom = FIELDENGINE_Field_Types::custom_format( $type, isset( $s['custom_format'] ) ? $s['custom_format'] : '' );
					$choice = $custom ? array( '', $custom[0], $custom[1] ) : $choice;
				}
				$field->set_input_format( $choice[1], $choice[2] );
				// Carbon draws a Date's box in "j M Y" and a Time's with seconds whatever the format, so say what it should show.
				if ( 'date' === $type || 'time' === $type ) {
					$field->set_picker_options( array( 'altFormat' => $choice[2] ) );
				}
				if ( 'date' !== $type ) {
					$field->set_picker_options( array( 'enableSeconds' => false !== strpos( $choice[2], 'S' ) ) );
				}
				if ( 'date' === $type && isset( $s['storage'] ) && 'compact' === $s['storage'] ) {
					$field->set_storage_format( 'Ymd' );
				}
				break;

			case 'color':
				$field->set_alpha_enabled( ! empty( $s['alpha'] ) );
				$palette = array_values( array_filter( self::list_from( isset( $s['palette'] ) ? $s['palette'] : '' ), 'sanitize_hex_color' ) );
				if ( $palette ) {
					$field->set_palette( $palette );
				}
				break;

			case 'map':
				if ( isset( $s['lat'], $s['lng'], $s['zoom'] ) && is_numeric( $s['lat'] ) && is_numeric( $s['lng'] ) && is_numeric( $s['zoom'] ) ) {
					$field->set_position( $s['lat'] + 0, $s['lng'] + 0, (int) $s['zoom'] );
				}
				break;

			case 'association':
				$types = array();
				foreach ( isset( $s['post_types'] ) ? $s['post_types'] : array() as $post_type ) {
					$types[] = array(
						'type'      => 'post',
						'post_type' => $post_type,
					);
				}
				foreach ( isset( $s['taxonomies'] ) ? $s['taxonomies'] : array() as $taxonomy ) {
					$types[] = array(
						'type'     => 'term',
						'taxonomy' => $taxonomy,
					);
				}
				if ( ! empty( $s['users'] ) ) {
					$types[] = array( 'type' => 'user' );
				}
				if ( ! empty( $s['comments'] ) ) {
					$types[] = array( 'type' => 'comment' );
				}
				if ( ! $types ) {
					$types[] = array(
						'type'      => 'post',
						'post_type' => 'post',
					);
				}
				$field->set_types( $types );
				if ( ! empty( $s['min'] ) ) {
					$field->set_min( (int) $s['min'] );
				}
				if ( ! empty( $s['max'] ) ) {
					$field->set_max( (int) $s['max'] );
				}
				if ( ! empty( $s['per_page'] ) ) {
					$field->set_items_per_page( (int) $s['per_page'] );
				}
				$field->set_duplicates_allowed( ! empty( $s['duplicates'] ) );
				break;

			case 'sidebar':
				if ( ! empty( $s['disable_add_new'] ) ) {
					$field->disable_add_new();
				}
				$excluded = self::list_from( isset( $s['excluded'] ) ? $s['excluded'] : '' );
				if ( $excluded ) {
					$field->set_excluded_sidebars( $excluded );
				}
				break;

			case 'complex':
				if ( ! self::apply_complex( $field, $def ) ) {
					return null;
				}
				// The table display is a class on the field; fields.js lays it out. One layout only: with several, rows differ.
				if ( self::is_table( $def ) ) {
					$def['classes'] = trim( $def['classes'] . ' fieldengine-repeater-table' );
				}
				break;
		}

		self::apply_common( $field, $def, $siblings );

		return $field;
	}

	/**
	 * Post Object and Page Link can be limited to some post statuses, and User to some roles. Carbon builds each list from
	 * its own query and only lets a filter change it, named after the field, so the limit is added there. The first load
	 * of a saved value is unaffected: only what the picker offers changes.
	 *
	 * @param string $name  Field name (Carbon's base name).
	 * @param string $type  post_object | page_link | user | taxonomy.
	 * @param array  $types The Carbon association types the field was given.
	 * @param array  $s     The field's settings.
	 */
	private static function limit_choices( $name, $type, array $types, array $s ) {
		if ( 'user' === $type ) {
			$roles = isset( $s['roles'] ) ? array_values( array_intersect( array_keys( FIELDENGINE_Field_Types::user_role_options() ), (array) $s['roles'] ) ) : array();
			if ( $roles ) {
				add_filter(
					'carbon_fields_association_field_options_' . $name . '_user',
					function ( $args ) use ( $roles ) {
						$args['role__in'] = $roles;
						return $args;
					}
				);
			}
			return;
		}
		if ( 'post_object' !== $type && 'page_link' !== $type ) {
			return;
		}
		$statuses = isset( $s['post_statuses'] ) ? array_values( array_intersect( array_keys( FIELDENGINE_Field_Types::post_status_options() ), (array) $s['post_statuses'] ) ) : array();
		if ( ! $statuses ) {
			return;
		}
		foreach ( $types as $association ) {
			add_filter(
				'carbon_fields_association_field_options_' . $name . '_post_' . $association['post_type'],
				function ( $args ) use ( $statuses ) {
					$args['post_status'] = $statuses;
					return $args;
				}
			);
		}
	}

	/** Whether a repeater is shown as a table: asked for, and a single layout (flexible content keeps stacked rows). */
	private static function is_table( array $def ) {
		return isset( $def['settings']['layout'], $def['groups'] ) && 'table' === $def['settings']['layout'] && 1 === count( $def['groups'] );
	}

	private static function apply_complex( $field, array $def ) {
		$s     = $def['settings'];
		$added = 0;

		foreach ( $def['groups'] as $group ) {
			$children = self::build_fields( $group['fields'] );
			if ( ! $children ) {
				continue;
			}
			$field->add_fields( $group['name'], '' !== $group['label'] ? $group['label'] : $group['name'], $children );
			if ( '' !== $group['header_template'] ) {
				$template = $group['header_template'];
				// A closure, never the bare string: Carbon Fields would is_callable() a plain string.
				$field->set_header_template(
					function () use ( $template ) {
						return $template;
					}
				);
			}
			++$added;
		}
		if ( ! $added ) {
			return false;
		}

		// "Table" is drawn on top of Carbon's own stacked layout, so it, like stacked rows, sets no Carbon layout.
		if ( ! empty( $s['layout'] ) && ! in_array( $s['layout'], array( 'grid', 'table' ), true ) ) {
			$field->set_layout( $s['layout'] );
		}
		$labels = array();
		if ( ! empty( $s['singular'] ) ) {
			$labels['singular_name'] = $s['singular'];
		}
		if ( ! empty( $s['plural'] ) ) {
			$labels['plural_name'] = $s['plural'];
		}
		// A table reads "Add Row" unless the field names its entries.
		if ( self::is_table( $def ) ) {
			$labels += array(
				'singular_name' => __( 'Row', 'tfe-the-field-engine' ),
				'plural_name'   => __( 'Rows', 'tfe-the-field-engine' ),
			);
		}
		if ( $labels ) {
			$field->setup_labels( $labels );
		}
		if ( ! empty( $s['min'] ) ) {
			$field->set_min( (int) $s['min'] );
		}
		if ( ! empty( $s['max'] ) ) {
			$field->set_max( (int) $s['max'] );
		}
		if ( ! empty( $s['collapsed'] ) ) {
			$field->set_collapsed( true );
		}
		if ( isset( $s['duplicates'] ) && ! $s['duplicates'] ) {
			$field->set_duplicate_groups_allowed( false );
		}
		return true;
	}

	/**
	 * Options shared by every type: help text, width, classes, default value, REST and conditional logic.
	 */
	private static function apply_common( $field, array $def, array $siblings ) {
		$type_def = FIELDENGINE_Field_Types::all()[ $def['type'] ];

		if ( '' !== $def['help_text'] ) {
			$field->set_help_text( $def['help_text'] );
		}
		if ( $def['required'] ) {
			$field->set_required( true );
		}
		if ( $def['width'] ) {
			$field->set_width( $def['width'] );
		}
		if ( '' !== $def['classes'] ) {
			$field->set_classes( $def['classes'] );
		}
		if ( $def['rest'] ) {
			$field->set_visible_in_rest_api( true );
		}

		$default = $def['default_value'];
		switch ( $type_def['default'] ) {
			case 'bool':
				if ( $default ) {
					$field->set_default_value( true );
				}
				break;
			case 'choices':
				if ( $default ) {
					$field->set_default_value( $default );
				}
				break;
			case 'text':
			case 'textarea':
			case 'choice':
				if ( '' !== $default ) {
					$field->set_default_value( $default );
				}
				break;
		}

		$logic = self::conditional_logic( $def['conditional'], $siblings, $def['name'] );
		if ( $logic ) {
			$field->set_conditional_logic( $logic );
		}
	}

	/** The "no selection" option, first in the list, for choice fields that may be left empty. */
	private static function empty_choice( array $s ) {
		return empty( $s['allow_empty'] ) ? array() : array( '' => __( 'None', 'tfe-the-field-engine' ) );
	}

	private static function conditional_logic( array $conditional, array $siblings, $self_name ) {
		if ( empty( $conditional['enabled'] ) || empty( $conditional['rules'] ) ) {
			return null;
		}

		$logic = array( 'relation' => $conditional['relation'] );
		foreach ( $conditional['rules'] as $rule ) {
			if ( $rule['field'] === $self_name || ! in_array( $rule['field'], $siblings, true ) ) {
				continue;
			}
			$value = $rule['value'];
			if ( in_array( $rule['compare'], array( 'IN', 'NOT IN' ), true ) ) {
				$value = array_values( array_filter( array_map( 'trim', explode( ',', $value ) ), 'strlen' ) );
			} elseif ( 'true' === strtolower( $value ) ) {
				$value = true;
			} elseif ( 'false' === strtolower( $value ) ) {
				$value = false;
			}
			$logic[] = array(
				'field'   => $rule['field'],
				'compare' => $rule['compare'],
				'value'   => $value,
			);
		}

		return count( $logic ) > 1 ? $logic : null;
	}

	/* ------------------------------------------------------------------ helpers */

	private static function attr( $field, $attribute, array $settings, $key ) {
		if ( isset( $settings[ $key ] ) && '' !== $settings[ $key ] ) {
			$field->set_attribute( $attribute, (string) $settings[ $key ] );
		}
	}

	private static function list_from( $value ) {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return array();
		}
		return array_values( array_filter( array_map( 'trim', explode( ',', $value ) ), 'strlen' ) );
	}
}
