<?php
/**
 * Validates and normalises field group configs coming from the builder UI or from an import.
 * Nothing stored by this plugin is ever executed — configs are only read back as data and
 * translated into Carbon Fields calls by FIELDENGINE_Registrar.
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Sanitizer {

	const MAX_DEPTH = 5;

	public static function new_key() {
		return 'group_' . substr( md5( uniqid( '', true ) ), 0, 12 );
	}

	/**
	 * Default config for a brand-new group.
	 */
	public static function defaults() {
		return array(
			'key'          => '',
			'active'       => true,
			'description'  => '',
			'container'    => 'post_meta',
			'location'     => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '=',
						'value'    => 'post',
					),
				),
			),
			'extra_targets' => array(),
			'block'        => array(
				'description' => '',
				'category'    => 'common',
				'icon'        => 'block-default',
				'mode'        => 'both',
			),
			'options_page' => array(
				'slug'       => '',
				'menu_title' => '',
				'parent'     => '',
				'custom_parent' => '',
				'icon'       => 'dashicons-admin-generic',
				'position'   => '',
				'capability' => 'manage_options',
			),
			'context'      => 'normal',
			'priority'     => 'high',
			'tab_layout'   => 'horizontal',
			'menu_order'   => 0,
			'hide_on_screen' => array(),
			'fields'       => array(),
		);
	}

	/**
	 * @param mixed $raw Decoded JSON.
	 * @return array Always a complete, safe config.
	 */
	public static function group( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$def = self::defaults();

		$container = isset( $raw['container'] ) && isset( FIELDENGINE_Location::containers()[ $raw['container'] ] ) ? $raw['container'] : $def['container'];

		$key = isset( $raw['key'] ) ? self::slug( $raw['key'] ) : '';
		if ( '' === $key ) {
			$key = self::new_key();
		}

		$context  = isset( $raw['context'] ) && in_array( $raw['context'], array( 'normal', 'advanced', 'side', 'carbon_fields_after_title' ), true ) ? $raw['context'] : $def['context'];
		$priority = isset( $raw['priority'] ) && in_array( $raw['priority'], array( 'high', 'core', 'default', 'low' ), true ) ? $raw['priority'] : $def['priority'];

		return array(
			'key'          => $key,
			'active'       => ! isset( $raw['active'] ) || self::bool( $raw['active'] ),
			'description'  => isset( $raw['description'] ) ? sanitize_textarea_field( (string) $raw['description'] ) : '',
			'container'    => $container,
			'location'     => self::location( isset( $raw['location'] ) ? $raw['location'] : array(), $container ),
			'extra_targets' => self::extra_targets( isset( $raw['extra_targets'] ) ? $raw['extra_targets'] : array(), $container ),
			'block'        => self::block_settings( isset( $raw['block'] ) ? $raw['block'] : array() ),
			'options_page' => self::options_page( isset( $raw['options_page'] ) ? $raw['options_page'] : array() ),
			'context'      => $context,
			'priority'     => $priority,
			'tab_layout'   => isset( $raw['tab_layout'] ) && 'vertical' === $raw['tab_layout'] ? 'vertical' : 'horizontal',
			'menu_order'   => isset( $raw['menu_order'] ) && is_numeric( $raw['menu_order'] ) ? (int) $raw['menu_order'] : 0,
			'hide_on_screen' => isset( $raw['hide_on_screen'] ) && is_array( $raw['hide_on_screen'] )
				? array_values( array_intersect( array_keys( FIELDENGINE_Screen::hide_options() ), array_map( 'strval', $raw['hide_on_screen'] ) ) )
				: array(),
			'fields'       => self::fields( isset( $raw['fields'] ) ? $raw['fields'] : array(), 0 ),
		);
	}

	private static function block_settings( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$def = self::defaults()['block'];

		$icon = isset( $raw['icon'] ) ? sanitize_html_class( preg_replace( '/^dashicons-/', '', trim( (string) $raw['icon'] ) ) ) : '';

		return array(
			'description' => isset( $raw['description'] ) ? sanitize_text_field( $raw['description'] ) : '',
			'category'    => isset( $raw['category'] ) && in_array( $raw['category'], array( 'common', 'formatting', 'layout', 'widgets', 'embed' ), true ) ? $raw['category'] : $def['category'],
			'icon'        => '' !== $icon ? $icon : $def['icon'],
			'mode'        => isset( $raw['mode'] ) && in_array( $raw['mode'], array( 'preview', 'edit', 'both' ), true ) ? $raw['mode'] : $def['mode'],
		);
	}

	private static function options_page( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$def = self::defaults()['options_page'];

		$parent = isset( $raw['parent'] ) ? (string) $raw['parent'] : '';
		if ( 'custom' !== $parent && ! isset( FIELDENGINE_Location::parent_menus()[ $parent ] ) ) {
			$parent = '';
		}

		$icon = isset( $raw['icon'] ) ? trim( (string) $raw['icon'] ) : $def['icon'];
		if ( 0 === strpos( $icon, 'http' ) || 0 === strpos( $icon, 'data:image/' ) ) {
			$icon = 0 === strpos( $icon, 'http' ) ? esc_url_raw( $icon ) : '';
		} else {
			$icon = sanitize_html_class( $icon );
		}

		$position = '';
		if ( isset( $raw['position'] ) && is_numeric( $raw['position'] ) && is_finite( (float) $raw['position'] ) ) {
			$position = (float) $raw['position'];
		}

		$capability = isset( $raw['capability'] ) ? self::capability( $raw['capability'] ) : '';

		return array(
			'slug'          => isset( $raw['slug'] ) ? sanitize_title( $raw['slug'] ) : '',
			'menu_title'    => isset( $raw['menu_title'] ) ? sanitize_text_field( $raw['menu_title'] ) : '',
			'parent'        => $parent,
			'custom_parent' => isset( $raw['custom_parent'] ) ? sanitize_text_field( $raw['custom_parent'] ) : '',
			'icon'          => $icon,
			'position'      => $position,
			'capability'    => $capability ? $capability : $def['capability'],
		);
	}

	/* ------------------------------------------------------------------ location */

	/**
	 * Further location types the same group is shown on (e.g. posts AND an options page).
	 * One entry per container type; the primary container is never repeated.
	 */
	public static function extra_targets( $raw, $primary ) {
		$out  = array();
		$seen = array( $primary );
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		foreach ( $raw as $target ) {
			if ( ! is_array( $target ) || empty( $target['container'] ) ) {
				continue;
			}
			$container = (string) $target['container'];
			if ( in_array( $container, $seen, true ) || ! isset( FIELDENGINE_Location::containers()[ $container ] ) ) {
				continue;
			}
			$seen[] = $container;
			$out[]  = array(
				'container' => $container,
				'location'  => self::location( isset( $target['location'] ) ? $target['location'] : array(), $container ),
			);
		}
		return $out;
	}

	public static function location( $raw, $container ) {
		$params     = FIELDENGINE_Location::params();
		$containers = FIELDENGINE_Location::containers();
		$allowed    = isset( $containers[ $container ] ) ? $containers[ $container ]['params'] : array();
		$out        = array();

		if ( ! is_array( $raw ) ) {
			return $out;
		}

		foreach ( $raw as $set ) {
			if ( ! is_array( $set ) ) {
				continue;
			}
			$rules = array();
			foreach ( $set as $rule ) {
				if ( ! is_array( $rule ) || empty( $rule['param'] ) ) {
					continue;
				}
				$param = (string) $rule['param'];
				if ( ! in_array( $param, $allowed, true ) || ! isset( $params[ $param ] ) ) {
					continue;
				}
				$def      = $params[ $param ];
				$operator = isset( $rule['operator'] ) ? (string) $rule['operator'] : '=';
				if ( ! in_array( $operator, $def['operators'], true ) ) {
					$operator = '=';
				}
				$value = isset( $rule['value'] ) && ! is_array( $rule['value'] ) ? trim( (string) $rule['value'] ) : '';
				if ( 'number' === $def['kind'] ) {
					$value = preg_match( '/^\d+$/', $value ) ? $value : '';
				} else {
					$value = sanitize_text_field( $value );
				}
				if ( '' === $value ) {
					continue;
				}
				$rules[] = array(
					'param'    => $param,
					'operator' => $operator,
					'value'    => $value,
				);
			}
			if ( $rules ) {
				$out[] = $rules;
			}
		}

		return $out;
	}

	/* ------------------------------------------------------------------ fields */

	public static function fields( $raw, $depth ) {
		$out   = array();
		$names = array();

		if ( ! is_array( $raw ) || $depth >= self::MAX_DEPTH ) {
			return $out;
		}

		foreach ( $raw as $item ) {
			$field = self::field( $item, $depth );
			if ( null === $field ) {
				continue;
			}
			// Duplicate sibling names would make Carbon Fields refuse the whole container.
			if ( 'tab' !== $field['type'] ) {
				if ( isset( $names[ $field['name'] ] ) ) {
					continue;
				}
				$names[ $field['name'] ] = true;
			}
			$out[] = $field;
		}

		return $out;
	}

	private static function field( $raw, $depth ) {
		if ( ! is_array( $raw ) || empty( $raw['type'] ) || ! FIELDENGINE_Field_Types::exists( $raw['type'] ) ) {
			return null;
		}

		$type = $raw['type'];
		$def  = FIELDENGINE_Field_Types::all()[ $type ];

		// Tabs only make sense directly inside the container.
		if ( $def['rootOnly'] && $depth > 0 ) {
			return null;
		}

		$label = isset( $raw['label'] ) ? sanitize_text_field( $raw['label'] ) : '';
		$name  = isset( $raw['name'] ) ? self::field_name( $raw['name'] ) : '';

		if ( 'tab' === $type ) {
			if ( '' === $label ) {
				$label = __( 'Tab', 'tfe-the-field-engine' );
			}
			$name = 'tab';
		} elseif ( '' === $name || ( $depth > 0 && in_array( $name, FIELDENGINE_Field_Types::RESERVED_CHILD_NAMES, true ) ) ) {
			return null;
		}

		$width = isset( $raw['width'] ) && is_numeric( $raw['width'] ) ? (int) $raw['width'] : 0;
		if ( $width < 1 || $width > 99 ) {
			$width = 0;
		}

		$field = array(
			'type'          => $type,
			'label'         => $label,
			'name'          => $name,
			'help_text'     => isset( $raw['help_text'] ) ? sanitize_textarea_field( $raw['help_text'] ) : '',
			'required'      => $def['required'] && ! empty( $raw['required'] ) && self::bool( $raw['required'] ),
			'width'         => $width,
			'classes'       => isset( $raw['classes'] ) ? self::classes( $raw['classes'] ) : '',
			'default_value' => self::default_value( $def['default'], isset( $raw['default_value'] ) ? $raw['default_value'] : '' ),
			'rest'          => ! empty( $raw['rest'] ) && self::bool( $raw['rest'] ),
			'conditional'   => self::conditional( isset( $raw['conditional'] ) ? $raw['conditional'] : array() ),
			'settings'      => self::settings( $type, isset( $raw['settings'] ) ? $raw['settings'] : array() ),
			'groups'        => array(),
		);

		if ( $def['groups'] ) {
			$raw_groups = isset( $raw['groups'] ) && is_array( $raw['groups'] ) ? $raw['groups'] : array();
			// A Group field has one unnamed set of sub fields; imported JSON may leave its name out.
			if ( $def['single'] && isset( $raw_groups[0] ) && is_array( $raw_groups[0] ) && empty( $raw_groups[0]['name'] ) ) {
				$raw_groups[0]['name'] = 'fields';
			}
			$field['groups'] = self::groups( $raw_groups, $depth + 1 );
			// A Group field has exactly one set of sub fields.
			if ( $def['single'] ) {
				$first           = $field['groups'] ? $field['groups'][0] : array( 'label' => '', 'header_template' => '', 'fields' => array() );
				$first['name']   = 'fields';
				$field['groups'] = array( $first );
			}
		}

		return $field;
	}

	private static function groups( $raw, $depth ) {
		$out   = array();
		$names = array();

		if ( ! is_array( $raw ) ) {
			return $out;
		}

		foreach ( $raw as $g ) {
			if ( ! is_array( $g ) ) {
				continue;
			}
			$name = isset( $g['name'] ) ? self::field_name( $g['name'] ) : '';
			if ( '' === $name || isset( $names[ $name ] ) ) {
				continue;
			}
			$names[ $name ] = true;
			$out[]          = array(
				'name'            => $name,
				'label'           => isset( $g['label'] ) ? sanitize_text_field( $g['label'] ) : '',
				'header_template' => isset( $g['header_template'] ) ? sanitize_text_field( $g['header_template'] ) : '',
				'fields'          => self::fields( isset( $g['fields'] ) ? $g['fields'] : array(), $depth ),
			);
		}

		return $out;
	}

	private static function conditional( $raw ) {
		$out = array(
			'enabled'  => false,
			'relation' => 'AND',
			'rules'    => array(),
		);
		if ( ! is_array( $raw ) ) {
			return $out;
		}

		$out['enabled']  = ! empty( $raw['enabled'] ) && self::bool( $raw['enabled'] );
		$out['relation'] = isset( $raw['relation'] ) && 'OR' === $raw['relation'] ? 'OR' : 'AND';

		$operators = array( '=', '!=', '>', '>=', '<', '<=', 'IN', 'NOT IN', 'INCLUDES', 'EXCLUDES' );
		if ( isset( $raw['rules'] ) && is_array( $raw['rules'] ) ) {
			foreach ( $raw['rules'] as $rule ) {
				if ( ! is_array( $rule ) || empty( $rule['field'] ) ) {
					continue;
				}
				$compare = isset( $rule['compare'] ) && in_array( $rule['compare'], $operators, true ) ? $rule['compare'] : '=';
				$out['rules'][] = array(
					'field'   => self::field_name( $rule['field'] ),
					'compare' => $compare,
					'value'   => isset( $rule['value'] ) && ! is_array( $rule['value'] ) ? sanitize_text_field( (string) $rule['value'] ) : '',
				);
			}
		}

		return $out;
	}

	/* ------------------------------------------------------------------ settings */

	public static function settings( $type, $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$out = array();
		$def = FIELDENGINE_Field_Types::all()[ $type ];

		foreach ( $def['settings'] as $setting ) {
			$key = $setting['key'];
			$val = array_key_exists( $key, $raw ) ? $raw[ $key ] : ( isset( $setting['default'] ) ? $setting['default'] : null );

			switch ( $setting['type'] ) {
				case 'checkbox':
					$out[ $key ] = self::bool( $val );
					break;

				case 'number':
					// is_finite(): a value like 1e999 is numeric but becomes INF, which JSON cannot store.
						$out[ $key ] = ( is_numeric( $val ) && '' !== $val && is_finite( $val + 0 ) ) ? $val + 0 : '';
					break;

				case 'select':
					$val         = is_scalar( $val ) ? (string) $val : '';
					$out[ $key ] = isset( $setting['options'][ $val ] ) ? $val : ( isset( $setting['default'] ) ? $setting['default'] : '' );
					break;

				case 'textarea':
					$val         = is_scalar( $val ) ? (string) $val : '';
					$out[ $key ] = ! empty( $setting['html'] ) ? wp_kses_post( $val ) : sanitize_textarea_field( $val );
					break;

				case 'choices':
					$out[ $key ] = self::choices( $val, ! empty( $setting['image'] ) );
					break;

				case 'checks':
					switch ( $setting['options'] ) {
						case 'taxonomies':
							$allowed = FIELDENGINE_Field_Types::taxonomy_options();
							break;
						case 'post_statuses':
							$allowed = FIELDENGINE_Field_Types::post_status_options();
							break;
						case 'user_roles':
							$allowed = FIELDENGINE_Field_Types::user_role_options();
							break;
						default:
							$allowed = FIELDENGINE_Field_Types::post_type_options();
					}
					$list    = array();
					foreach ( (array) $val as $item ) {
						$item = is_scalar( $item ) ? sanitize_key( $item ) : '';
						if ( '' !== $item && isset( $allowed[ $item ] ) ) {
							$list[] = $item;
						}
					}
					$out[ $key ] = array_values( array_unique( $list ) );
					break;

				case 'groupref':
					$out[ $key ] = is_scalar( $val ) ? self::slug( (string) $val ) : '';
					break;

				case 'text':
				default:
					$out[ $key ] = is_scalar( $val ) ? sanitize_text_field( (string) $val ) : '';
					break;
			}
		}

		return $out;
	}

	private static function choices( $raw, $image ) {
		$out  = array();
		$seen = array();
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['value'] ) || ! is_scalar( $row['value'] ) ) {
				continue;
			}
			$value = sanitize_text_field( (string) $row['value'] );
			if ( '' === $value || isset( $seen[ $value ] ) ) {
				continue;
			}
			$seen[ $value ] = true;
			$label          = isset( $row['label'] ) && is_scalar( $row['label'] ) ? (string) $row['label'] : '';
			$label          = $image ? esc_url_raw( $label ) : sanitize_text_field( $label );
			$out[]          = array(
				'value' => $value,
				'label' => '' !== $label ? $label : ( $image ? '' : $value ),
			);
		}
		return $out;
	}

	private static function default_value( $kind, $raw ) {
		switch ( $kind ) {
			case 'bool':
				return self::bool( $raw );
			case 'choices':
				$list = array();
				foreach ( (array) $raw as $item ) {
					if ( is_scalar( $item ) && '' !== (string) $item ) {
						$list[] = sanitize_text_field( (string) $item );
					}
				}
				return $list;
			case 'textarea':
				return is_scalar( $raw ) ? sanitize_textarea_field( (string) $raw ) : '';
			case 'text':
			case 'choice':
				return is_scalar( $raw ) ? sanitize_text_field( (string) $raw ) : '';
			default:
				return '';
		}
	}

	/* ------------------------------------------------------------------ helpers */

	public static function field_name( $name ) {
		$name = strtolower( trim( (string) $name ) );
		$name = preg_replace( '/[^a-z0-9_-]/', '', $name );
		return ltrim( $name, '_-' );
	}

	/**
	 * A capability that exists on at least one role, else ''. Stops a typo or an imported file from
	 * pointing an options page at a capability nobody (or everybody) has.
	 */
	public static function capability( $value ) {
		$cap = is_scalar( $value ) ? sanitize_key( (string) $value ) : '';
		if ( '' === $cap ) {
			return '';
		}
		foreach ( wp_roles()->role_objects as $role ) {
			if ( isset( $role->capabilities[ $cap ] ) ) {
				return $cap;
			}
		}
		return '';
	}

	public static function slug( $value ) {
		return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $value ) );
	}

	private static function classes( $value ) {
		$list = preg_split( '/\s+/', trim( (string) $value ) );
		$list = array_filter( array_map( 'sanitize_html_class', $list ) );
		return implode( ' ', $list );
	}

	public static function bool( $value ) {
		if ( is_string( $value ) ) {
			return ! in_array( strtolower( $value ), array( '', '0', 'false', 'no', 'off' ), true );
		}
		return (bool) $value;
	}
}
