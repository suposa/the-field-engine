<?php
/**
 * Storage for field groups.
 *
 * Each group is a post of type fieldengine_group whose full config lives in the `_fieldengine_config`
 * post meta as JSON. To keep front-end requests free of extra queries, every published group
 * is also compiled into one autoloaded option that FIELDENGINE_Registrar reads on each request.
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Registry {

	const OPTION   = 'fieldengine_registry';
	const META_KEY = '_fieldengine_config';

	/** Bumped when the compiled shape changes, so old caches are rebuilt. */
	const SCHEMA = 2;

	/** @var array[] Groups registered from code with fieldengine_add_local_group(). */
	private static $local = array();

	/**
	 * Register a field group from PHP (e.g. the output of Tools → Export as PHP). A group saved
	 * in the admin with the same key wins, so a synced copy never shows twice.
	 */
	public static function add_local( array $config ) {
		$title           = isset( $config['title'] ) ? sanitize_text_field( $config['title'] ) : __( 'Field Group', 'tfe-the-field-engine' );
		$config          = FIELDENGINE_Sanitizer::group( $config );
		$config['id']    = 0;
		$config['title'] = $title;
		$config['local'] = true;
		self::$local[ $config['key'] ] = $config;
	}

	/** @return array[] */
	public static function local_groups() {
		return array_values( self::$local );
	}

	/**
	 * Read a group's saved config (always sanitized and complete).
	 */
	public static function get_config( $post_id ) {
		$json = get_post_meta( $post_id, self::META_KEY, true );
		$raw  = is_string( $json ) && '' !== $json ? json_decode( $json, true ) : array();
		return FIELDENGINE_Sanitizer::group( $raw );
	}

	public static function save_config( $post_id, array $config ) {
		$config = FIELDENGINE_Sanitizer::group( $config );
		$json   = wp_json_encode( $config );
		if ( ! is_string( $json ) || '' === $json ) {
			// Never overwrite a saved group with an empty value.
			return false;
		}
		update_post_meta( $post_id, self::META_KEY, wp_slash( $json ) );
		return $config;
	}

	/**
	 * Every published group, compiled. Rebuilt on demand if the option is missing or outdated.
	 *
	 * @return array[]
	 */
	public static function get_groups() {
		$data = get_option( self::OPTION );
		if ( ! is_array( $data ) || ! isset( $data['v'] ) || FIELDENGINE_VERSION . '.' . self::SCHEMA !== $data['v'] ) {
			$data = self::rebuild();
		}
		if ( ! self::$local ) {
			return $data['groups'];
		}
		$groups = $data['groups'];
		$keys   = wp_list_pluck( $groups, 'key' );
		foreach ( self::$local as $key => $config ) {
			if ( ! in_array( $key, $keys, true ) ) {
				$groups[] = $config;
			}
		}
		return $groups;
	}

	public static function rebuild() {
		$posts = get_posts(
			array(
				'post_type'        => FIELDENGINE_POST_TYPE,
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'orderby'          => array(
					'menu_order' => 'ASC',
					'ID'         => 'ASC',
				),
				'no_found_rows'    => true,
			)
		);

		$groups = array();
		foreach ( $posts as $post ) {
			$config          = self::get_config( $post->ID );
			$config['id']    = (int) $post->ID;
			$config['title'] = '' !== trim( $post->post_title ) ? $post->post_title : __( 'Field Group', 'tfe-the-field-engine' );
			$groups[]        = $config;
		}
		// "Order No." decides which box comes first on a screen; ties keep creation order.
		usort(
			$groups,
			function ( $a, $b ) {
				return $a['menu_order'] === $b['menu_order'] ? $a['id'] - $b['id'] : $a['menu_order'] - $b['menu_order'];
			}
		);

		$data = array(
			'v'      => FIELDENGINE_VERSION . '.' . self::SCHEMA,
			'groups' => $groups,
		);
		update_option( self::OPTION, $data, true );
		return $data;
	}

	/**
	 * Index of top-level fields by name, so fieldengine_get() can find out which container
	 * a field belongs to and how to format it.
	 *
	 * @return array<string,array[]> name => [ [container, type, settings], … ]
	 */
	public static function field_index() {
		static $index = null;
		if ( null !== $index ) {
			return $index;
		}
		$index = array();
		foreach ( self::get_groups() as $group ) {
			if ( empty( $group['active'] ) ) {
				continue;
			}
			foreach ( FIELDENGINE_Location::targets( $group ) as $target ) {
				if ( 'block' === $target['container'] ) {
					continue;
				}
				foreach ( self::expand_clones( $group['fields'] ) as $field ) {
					if ( 'tab' === $field['type'] || ! FIELDENGINE_Field_Types::all()[ $field['type'] ]['stores'] ) {
						continue;
					}
					$index[ $field['name'] ][] = array(
						'container' => $target['container'],
						'type'      => $field['type'],
						'settings'  => $field['settings'],
						'default_value' => isset( $field['default_value'] ) ? $field['default_value'] : '',
					);
				}
			}
		}
		return $index;
	}

	/**
	 * Replace every Clone field with the fields of the group it points at (tabs left out).
	 * $seen holds the group keys already being expanded, so a group cloning itself stops there.
	 *
	 * @param array[]  $defs
	 * @param string[] $seen
	 * @return array[]
	 */
	public static function expand_clones( array $defs, array $seen = array() ) {
		$out = array();
		foreach ( $defs as $def ) {
			if ( 'clone' !== $def['type'] ) {
				$out[] = $def;
				continue;
			}
			$key = isset( $def['settings']['group'] ) ? $def['settings']['group'] : '';
			if ( '' === $key || in_array( $key, $seen, true ) ) {
				continue;
			}
			foreach ( self::get_groups() as $group ) {
				if ( $group['key'] !== $key ) {
					continue;
				}
				foreach ( self::expand_clones( $group['fields'], array_merge( $seen, array( $key ) ) ) as $child ) {
					if ( 'tab' === $child['type'] ) {
						continue;
					}
					if ( ! empty( $def['settings']['prefix'] ) ) {
						$child['name'] = $def['name'] . '_' . $child['name'];
					}
					$out[] = $child;
				}
				break;
			}
		}

		// A cloned name that already exists here would make Carbon refuse the whole container: keep the first.
		$names = array();
		foreach ( $out as $i => $def ) {
			if ( 'tab' === $def['type'] ) {
				continue;
			}
			if ( isset( $names[ $def['name'] ] ) ) {
				unset( $out[ $i ] );
				continue;
			}
			$names[ $def['name'] ] = true;
		}
		return array_values( $out );
	}
}
