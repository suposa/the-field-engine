<?php
/**
 * Where a field group is shown: container types and their location rules.
 *
 * Rules are stored as an OR-list of AND-lists (the same model ACF uses):
 *   [ [ rule, rule ],  [ rule ] ]  =>  (rule AND rule) OR (rule)
 * Each rule is { param, operator, value } and maps 1:1 to a Carbon Fields `where()` condition.
 */

defined( 'ABSPATH' ) || exit;

class CFB_Location {

	const OPERATORS_EQ  = array( '=', '!=' );
	const OPERATORS_NUM = array( '=', '!=', '>', '>=', '<', '<=' );

	/**
	 * Container types. "rules_required" means a group without rules is not shown anywhere.
	 */
	public static function containers() {
		return array(
			'post_meta'     => array(
				'label'          => __( 'Posts, Pages & Custom Post Types', 'visual-custom-fields' ),
				'short'          => __( 'Post', 'visual-custom-fields' ),
				'icon'           => 'page',
				'desc'           => __( 'Adds a box to the post edit screen.', 'visual-custom-fields' ),
				'params'         => array( 'post_type', 'post_template', 'post_status', 'post_format', 'post_category', 'post_term', 'post_id', 'page_template', 'page_type', 'post_parent_id', 'post_ancestor_id', 'post_level', 'page_id', 'current_user_id', 'current_user_role' ),
				'rules_required' => true,
			),
			'term_meta'     => array(
				'label'  => __( 'Taxonomy Terms', 'visual-custom-fields' ),
				'short'  => __( 'Term', 'visual-custom-fields' ),
				'icon'   => 'type-taxonomy',
				'desc'   => __( 'Adds fields to category, tag and custom taxonomy term screens.', 'visual-custom-fields' ),
				'params' => array( 'term_taxonomy', 'term_level', 'current_user_id', 'current_user_role' ),
			),
			'user_meta'     => array(
				'label'  => __( 'Users', 'visual-custom-fields' ),
				'short'  => __( 'User', 'visual-custom-fields' ),
				'icon'   => 'type-user',
				'desc'   => __( 'Adds fields to the user profile screen.', 'visual-custom-fields' ),
				'params' => array( 'user_role', 'user_id', 'current_user_id', 'current_user_role' ),
			),
			'comment_meta'  => array(
				'label'  => __( 'Comments', 'visual-custom-fields' ),
				'short'  => __( 'Comment', 'visual-custom-fields' ),
				'icon'   => 'comment',
				'desc'   => __( 'Adds fields to the comment edit screen.', 'visual-custom-fields' ),
				'params' => array( 'current_user_id', 'current_user_role' ),
			),
			'nav_menu_item' => array(
				'label'  => __( 'Menu Items', 'visual-custom-fields' ),
				'short'  => __( 'Menu item', 'visual-custom-fields' ),
				'icon'   => 'menu',
				'desc'   => __( 'Adds fields to every item in Appearance → Menus.', 'visual-custom-fields' ),
				'params' => array( 'current_user_id', 'current_user_role' ),
			),
			'theme_options' => array(
				'label'  => __( 'Options Page', 'visual-custom-fields' ),
				'short'  => __( 'Options page', 'visual-custom-fields' ),
				'icon'   => 'window',
				'desc'   => __( 'Creates a new admin page for site-wide settings.', 'visual-custom-fields' ),
				'params' => array( 'options_page', 'current_user_id', 'current_user_role' ),
			),
			'block'         => array(
				'label'  => __( 'Gutenberg Block', 'visual-custom-fields' ),
				'short'  => __( 'Block', 'visual-custom-fields' ),
				'icon'   => 'blocks',
				'desc'   => __( 'Turns the field group into a block in the block editor.', 'visual-custom-fields' ),
				'params' => array( 'block' ),
			),
		);
	}

	/**
	 * Rule parameters. "kind" tells the UI which control to draw for the value.
	 */
	public static function params() {
		$roles = array();
		foreach ( wp_roles()->get_names() as $slug => $name ) {
			$roles[ $slug ] = translate_user_role( $name );
		}

		$templates = array( 'default' => __( 'Default template', 'visual-custom-fields' ) );
		foreach ( wp_get_theme()->get_page_templates() as $file => $name ) {
			$templates[ $file ] = $name;
		}

		$formats             = array( 'standard' => __( 'Standard', 'visual-custom-fields' ) );
		$format_strings      = function_exists( 'get_post_format_strings' ) ? get_post_format_strings() : array();
		foreach ( $format_strings as $slug => $name ) {
			if ( 'standard' !== $slug ) {
				$formats[ $slug ] = $name;
			}
		}

		$statuses = array();
		foreach ( array( 'publish', 'draft', 'pending', 'private', 'future', 'auto-draft' ) as $status ) {
			$object = get_post_status_object( $status );
			$statuses[ $status ] = $object ? $object->label : $status;
		}
		$statuses['auto-draft'] = __( 'New (not saved yet)', 'visual-custom-fields' );

		// Blocks already registered on this site (theme, ACF, other plugins), so a group can take over one by name.
		$blocks = array( '' => __( 'All', 'visual-custom-fields' ) );
		if ( class_exists( 'WP_Block_Type_Registry' ) ) {
			foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $type ) {
				if ( 0 === strpos( $name, 'core/' ) || 0 === strpos( $name, 'core-embed/' ) || 0 === strpos( $name, 'carbon-fields/' ) ) {
					continue;
				}
				$title            = ! empty( $type->title ) ? $type->title : $name;
				$blocks[ $title ] = $title;
			}
		}

		$categories = array();
		foreach ( get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'number' => 200 ) ) as $category ) {
			if ( $category instanceof WP_Term ) {
				$categories[ $category->slug ] = $category->name;
			}
		}

		// Datalist suggestions for "taxonomy:term-slug". Capped so huge sites stay snappy.
		$term_suggestions = array();
		foreach ( get_taxonomies( array( 'public' => true ) ) as $taxonomy ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => 100,
					'fields'     => 'id=>slug',
				)
			);
			if ( is_wp_error( $terms ) ) {
				continue;
			}
			foreach ( $terms as $slug ) {
				$term_suggestions[] = $taxonomy . ':' . $slug;
			}
		}

		return array(
			'post_type'         => array(
				'label'     => __( 'Post Type', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'select',
				'options'   => CFB_Field_Types::post_type_options(),
			),
			'post_status'       => array(
				'label'     => __( 'Post Status', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'select',
				'options'   => $statuses,
			),
			'post_category'     => array(
				'label'     => __( 'Post Category', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'select',
				'options'   => $categories,
			),
			'page_template'     => array(
				'label'     => __( 'Page Template', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'select',
				'options'   => $templates,
			),
			'page_type'         => array(
				'label'     => __( 'Page Type', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'select',
				'options'   => array(
					'front_page' => __( 'Front Page', 'visual-custom-fields' ),
					'posts_page' => __( 'Posts Page', 'visual-custom-fields' ),
					'top_level'  => __( 'Top Level Page (no parent)', 'visual-custom-fields' ),
					'child'      => __( 'Child Page (has parent)', 'visual-custom-fields' ),
				),
			),
			'page_id'           => array(
				'label'     => __( 'Page', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'number',
			),
			'block'             => array(
				'label'     => __( 'Block', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'select',
				'options'   => $blocks,
			),
			'options_page'      => array(
				'label'     => __( 'Options Page', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'select',
				'options'   => CFB_Options_Pages::choices() ? CFB_Options_Pages::choices() : array( '' => __( 'No options pages yet', 'visual-custom-fields' ) ),
			),
			'current_user_id'   => array(
				'label'     => __( 'Current User', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'number',
			),
			'post_template'     => array(
				'label'     => __( 'Post Template', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'select',
				'options'   => $templates,
			),
			'post_format'       => array(
				'label'     => __( 'Post Format', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'select',
				'options'   => $formats,
			),
			'post_term'         => array(
				'label'     => __( 'Post Taxonomy', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'text',
				'hint'      => __( 'taxonomy:term-slug, e.g. category:news', 'visual-custom-fields' ),
				'suggest'   => $term_suggestions,
			),
			'post_id'           => array(
				'label'     => __( 'Post', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'number',
			),
			'post_parent_id'    => array(
				'label'     => __( 'Page Parent', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'number',
			),
			'post_ancestor_id'  => array(
				'label'     => __( 'Page Ancestor', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'number',
			),
			'post_level'        => array(
				'label'     => __( 'Page Depth (1 = top level)', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_NUM,
				'kind'      => 'number',
			),
			'term_taxonomy'     => array(
				'label'     => __( 'Taxonomy', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'select',
				'options'   => CFB_Field_Types::taxonomy_options(),
			),
			'term_level'        => array(
				'label'     => __( 'Term Depth (1 = top level)', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_NUM,
				'kind'      => 'number',
			),
			'user_role'         => array(
				'label'     => __( 'User Role', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'select',
				'options'   => $roles,
			),
			'user_id'           => array(
				'label'     => __( 'User', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'number',
			),
			'current_user_role' => array(
				'label'     => __( 'Current User Role', 'visual-custom-fields' ),
				'operators' => self::OPERATORS_EQ,
				'kind'      => 'select',
				'options'   => $roles,
			),
		);
	}

	/**
	 * Top-level admin menus an options page can be nested under.
	 */
	public static function parent_menus() {
		return array(
			''                         => __( 'None — top-level menu item', 'visual-custom-fields' ),
			'index.php'                => __( 'Dashboard', 'visual-custom-fields' ),
			'edit.php'                 => __( 'Posts', 'visual-custom-fields' ),
			'upload.php'               => __( 'Media', 'visual-custom-fields' ),
			'edit.php?post_type=page'  => __( 'Pages', 'visual-custom-fields' ),
			'themes.php'               => __( 'Appearance', 'visual-custom-fields' ),
			'plugins.php'              => __( 'Plugins', 'visual-custom-fields' ),
			'users.php'                => __( 'Users', 'visual-custom-fields' ),
			'tools.php'                => __( 'Tools', 'visual-custom-fields' ),
			'options-general.php'      => __( 'Settings', 'visual-custom-fields' ),
		);
	}

	/**
	 * One-line human description of where a group appears, for the list table.
	 */
	public static function summary( array $config ) {
		$parts = array();
		foreach ( self::targets( $config ) as $target ) {
			$parts[] = self::summary_one( $target['container'], $target['location'], $config );
		}
		return implode( ' | ', $parts );
	}

	/**
	 * Every container a group is registered on: the primary one plus any extra targets.
	 *
	 * @return array[] Each [ 'container' => type, 'location' => OR-sets ].
	 */
	public static function targets( array $config ) {
		$targets = array(
			array(
				'container' => isset( $config['container'] ) ? $config['container'] : 'post_meta',
				'location'  => isset( $config['location'] ) ? $config['location'] : array(),
			),
		);
		foreach ( isset( $config['extra_targets'] ) ? (array) $config['extra_targets'] : array() as $target ) {
			$targets[] = $target;
		}
		return $targets;
	}

	public static function summary_one( $type, $location, array $config ) {
		$containers = self::containers();
		if ( ! isset( $containers[ $type ] ) ) {
			return '—';
		}

		if ( 'block' === $type && ! $location ) {
			return __( 'Gutenberg block', 'visual-custom-fields' );
		}

		if ( 'theme_options' === $type && ! $location ) {
			$opts  = isset( $config['options_page'] ) ? $config['options_page'] : array();
			$parents = self::parent_menus();
			$parent  = isset( $opts['parent'] ) && isset( $parents[ $opts['parent'] ] ) ? $parents[ $opts['parent'] ] : '';
			return $parent && ! empty( $opts['parent'] )
				/* translators: %s: parent admin menu name */
				? sprintf( __( 'Options page under %s', 'visual-custom-fields' ), $parent )
				: __( 'Options page (top-level menu)', 'visual-custom-fields' );
		}

		$params = self::params();
		$sets   = array();
		foreach ( (array) $location as $set ) {
			$parts = array();
			foreach ( (array) $set as $rule ) {
				if ( empty( $rule['param'] ) || ! isset( $params[ $rule['param'] ] ) ) {
					continue;
				}
				$param = $params[ $rule['param'] ];
				$value = isset( $rule['value'] ) ? (string) $rule['value'] : '';
				if ( isset( $param['options'][ $value ] ) ) {
					$value = $param['options'][ $value ];
				}
				$parts[] = $param['label'] . ' ' . ( '!=' === $rule['operator'] ? '≠' : ( '=' === $rule['operator'] ? '=' : $rule['operator'] ) ) . ' ' . $value;
			}
			if ( $parts ) {
				$sets[] = implode( ' & ', $parts );
			}
		}

		if ( ! $sets ) {
			return ! empty( $containers[ $type ]['rules_required'] )
				? __( 'Not shown anywhere (add a location rule)', 'visual-custom-fields' )
				/* translators: %s: container type, e.g. "Users" */
				: sprintf( __( 'All %s', 'visual-custom-fields' ), strtolower( $containers[ $type ]['label'] ) );
		}

		return implode( ' — or — ', $sets );
	}
}
