<?php
/**
 * Elementor dynamic tags.
 *
 * Adds a "The Field Engine" group to Elementor's dynamic tag menu. Each tag lets the editor pick one of the
 * fields built with this plugin and reads it through fieldengine_get(), so the value is the same one the
 * template functions and the shortcode give.
 *
 * Needs Elementor 3.5 or later. The tag classes extend Elementor classes, so they are only loaded
 * when Elementor asks for them.
 *
 * The helpers below take a field definition and a value and give back what a tag needs, so they can be
 * used (and tested) without Elementor.
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Elementor {

	const GROUP = 'fieldengine';

	public static function init() {
		add_action( 'elementor/dynamic_tags/register', array( __CLASS__, 'register' ) );
	}

	/**
	 * @param \Elementor\Core\DynamicTags\Manager $manager
	 */
	public static function register( $manager ) {
		if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) || ! class_exists( '\Elementor\Core\DynamicTags\Data_Tag' ) ) {
			return;
		}

		require_once FIELDENGINE_DIR . 'includes/elementor/class-fieldengine-elementor-tags.php';

		$manager->register_group(
			self::GROUP,
			array( 'title' => __( 'The Field Engine', 'tfe-the-field-engine' ) )
		);

		foreach ( array( 'Text', 'Url', 'Number', 'Color', 'Image', 'File', 'Gallery', 'DateTime' ) as $name ) {
			$class = 'FIELDENGINE_Elementor_' . $name . '_Tag';
			$manager->register( new $class() );
		}
	}

	/*
	 * ---------------------------------------------------------------------------------------------
	 * The field picker
	 * ---------------------------------------------------------------------------------------------
	 */

	/**
	 * Fields a tag can offer, grouped by field group, for Elementor's select control.
	 *
	 * @param string[] $types Field type keys.
	 * @return array[] [ [ label, options => [ name => label ] ], … ]
	 */
	public static function field_groups( array $types ) {
		$groups = array();
		$seen   = array();

		foreach ( FIELDENGINE_Registry::get_groups() as $group ) {
			if ( empty( $group['active'] ) || ! self::group_has_page_target( $group ) ) {
				continue;
			}

			$options = array();
			foreach ( FIELDENGINE_Registry::expand_clones( $group['fields'] ) as $field ) {
				if ( ! in_array( $field['type'], $types, true ) || isset( $seen[ $field['name'] ] ) || self::is_secret( $field ) ) {
					continue;
				}
				$seen[ $field['name'] ]    = true;
				$options[ $field['name'] ] = '' !== $field['label'] ? $field['label'] : $field['name'];
			}

			if ( $options ) {
				$groups[] = array(
					'label'   => $group['title'],
					'options' => $options,
				);
			}
		}

		// An empty choice first, so a tag with one field does not start out showing it as picked.
		$none = array( '' => __( '— Select a field —', 'tfe-the-field-engine' ) );
		if ( $groups ) {
			$groups[0]['options'] = $none + $groups[0]['options'];
		} else {
			$groups[] = array(
				'label'   => '',
				'options' => $none,
			);
		}

		return $groups;
	}

	/**
	 * A text field set to the Password input type holds something secret, such as an API key. It is never offered to a
	 * tag and never read by one, so a page built in Elementor cannot print it.
	 *
	 * @param array|null $def A field definition: [ type, settings, … ].
	 */
	public static function is_secret( $def ) {
		return is_array( $def ) && isset( $def['type'], $def['settings']['input_type'] ) && 'text' === $def['type'] && 'password' === $def['settings']['input_type'];
	}

	/**
	 * Gutenberg block fields are not read from the page's meta, so a group that is only a block is left out.
	 */
	private static function group_has_page_target( array $group ) {
		foreach ( FIELDENGINE_Location::targets( $group ) as $target ) {
			if ( 'block' !== $target['container'] ) {
				return true;
			}
		}
		return false;
	}

	/*
	 * ---------------------------------------------------------------------------------------------
	 * Reading a field
	 * ---------------------------------------------------------------------------------------------
	 */

	/**
	 * Work out what to read. Gives [ allowed, source ] where source is what fieldengine_get() takes.
	 *
	 * "Current page" follows the loop: inside a taxonomy loop, a field that lives on terms is read from the term
	 * being looped over.
	 *
	 * @param string          $name    Field name.
	 * @param string          $mode    auto | option | post.
	 * @param int|string|null $post_id Used when $mode is post.
	 * @return array
	 */
	private static function source( $name, $mode, $post_id ) {
		if ( 'option' === $mode ) {
			return array( true, 'option' );
		}

		if ( 'post' === $mode ) {
			$id = (int) $post_id;
			// Same rule as the shortcode: only data the visitor could already read.
			if ( $id <= 0 || ! fieldengine_shortcode_can_read( 'post_meta', $id ) ) {
				return array( false, null );
			}
			return array( true, $id );
		}

		global $wp_query;
		$term = $wp_query && isset( $wp_query->loop_term ) ? $wp_query->loop_term : null;
		if ( $term instanceof WP_Term && fieldengine_field_def( $name, 'term_meta' ) ) {
			return array( true, $term );
		}

		return array( true, null );
	}

	/**
	 * The stored value of a field, shaped by its type. Gives null when there is nothing to show.
	 *
	 * @return mixed
	 */
	public static function value( $name, $mode, $post_id = null ) {
		$name = sanitize_key( $name );
		if ( '' === $name || ! function_exists( 'fieldengine_get' ) ) {
			return null;
		}

		list( $allowed, $source ) = self::source( $name, $mode, $post_id );

		return $allowed && ! self::is_secret_field( $name, $source ) ? fieldengine_get( $name, $source ) : null;
	}

	/** Whether the named field, read from this source, is a secret (see is_secret()). */
	private static function is_secret_field( $name, $source ) {
		$resolved = fieldengine_resolve_source( $name, $source );
		return $resolved && self::is_secret( fieldengine_field_def( $name, $resolved[0] ) );
	}

	/**
	 * The same field printed as a safe string by its type (see fieldengine_format()).
	 */
	public static function formatted( $name, $mode, $post_id = null ) {
		$name = sanitize_key( $name );
		if ( '' === $name || ! function_exists( 'fieldengine_format' ) ) {
			return '';
		}

		list( $allowed, $source ) = self::source( $name, $mode, $post_id );

		return $allowed && ! self::is_secret_field( $name, $source ) ? fieldengine_format( $name, $source ) : '';
	}

	/**
	 * How the field was built: [ container, type, settings, … ], or null if it is not known.
	 *
	 * @return array|null
	 */
	public static function definition( $name, $mode, $post_id = null ) {
		$name = sanitize_key( $name );
		if ( '' === $name || ! function_exists( 'fieldengine_resolve_source' ) ) {
			return null;
		}

		list( $allowed, $source ) = self::source( $name, $mode, $post_id );
		$resolved                 = $allowed ? fieldengine_resolve_source( $name, $source ) : null;

		return $resolved ? fieldengine_field_def( $name, $resolved[0] ) : null;
	}

	/*
	 * ---------------------------------------------------------------------------------------------
	 * Turning a value into what each kind of tag returns
	 * ---------------------------------------------------------------------------------------------
	 */

	/**
	 * An address for a URL control: a web address as it is, an email as a mailto: link, a phone number as a tel: link,
	 * and a post, term, user, file or image as the address of the thing itself. Not escaped.
	 *
	 * @param mixed      $value The stored value.
	 * @param array|null $def   The field definition.
	 * @return string
	 */
	public static function url_from( $value, $def ) {
		// A field that holds several things gives the first. An array with named keys but no url or id is not a list.
		if ( is_array( $value ) && ! isset( $value['url'] ) && ! isset( $value['id'] ) ) {
			$value = isset( $value[0] ) ? $value[0] : '';
		}
		if ( empty( $value ) ) {
			return '';
		}

		if ( $value instanceof WP_Post ) {
			return (string) get_permalink( $value );
		}
		if ( $value instanceof WP_Term ) {
			$link = get_term_link( $value );
			return is_wp_error( $link ) ? '' : (string) $link;
		}
		if ( $value instanceof WP_User ) {
			return get_author_posts_url( $value->ID );
		}
		if ( is_array( $value ) ) {
			return isset( $value['url'] ) ? (string) $value['url'] : '';
		}

		$type = isset( $def['type'] ) ? $def['type'] : '';
		switch ( $type ) {
			case 'image':
			case 'file':
				return is_numeric( $value ) ? (string) wp_get_attachment_url( (int) $value ) : (string) $value;

			case 'post_object':
				return (string) get_permalink( (int) $value );

			case 'taxonomy':
				$link = get_term_link( (int) $value );
				return is_wp_error( $link ) ? '' : (string) $link;

			case 'user':
				return get_author_posts_url( (int) $value );

			case 'text':
				$input = isset( $def['settings']['input_type'] ) ? $def['settings']['input_type'] : 'text';
				if ( 'email' === $input ) {
					return 'mailto:' . $value;
				}
				if ( 'tel' === $input ) {
					return 'tel:' . preg_replace( '/[^0-9+#*]/', '', (string) $value );
				}
				return (string) $value;
		}

		return is_string( $value ) ? $value : '';
	}

	/**
	 * A date, time or date and time as Elementor's date-time controls want it: Y-m-d H:i:s in the site's timezone.
	 * A date alone is midnight; a time alone is today. Gives an empty string when the value cannot be read.
	 *
	 * @param mixed      $value The stored value.
	 * @param array|null $def   The field definition.
	 * @return string
	 */
	public static function datetime_from( $value, $def ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return '';
		}

		$type    = isset( $def['type'] ) ? $def['type'] : 'date_time';
		$formats = array(
			'date'      => array( 'Y-m-d', 'Ymd' ),
			'time'      => array( 'H:i:s' ),
			'date_time' => array( 'Y-m-d H:i:s' ),
		);

		foreach ( isset( $formats[ $type ] ) ? $formats[ $type ] : $formats['date_time'] as $format ) {
			// The "!" starts from midnight; a time alone is put on today's date below.
			$date = DateTime::createFromFormat( '!' . $format, $value, wp_timezone() );
			if ( ! $date || $date->format( $format ) !== $value ) {
				continue;
			}
			if ( 'time' === $type ) {
				$today = new DateTime( 'today', wp_timezone() );
				$date->setDate( (int) $today->format( 'Y' ), (int) $today->format( 'n' ), (int) $today->format( 'j' ) );
			}
			return $date->format( 'Y-m-d H:i:s' );
		}

		return '';
	}

	/**
	 * An attachment as Elementor wants it: [ id, url ]. Takes an ID, a URL or a fieldengine_attachment_array().
	 *
	 * @param mixed $value
	 * @return array
	 */
	public static function attachment( $value ) {
		if ( is_array( $value ) ) {
			$id  = isset( $value['id'] ) ? (int) $value['id'] : 0;
			$url = isset( $value['url'] ) ? (string) $value['url'] : '';
		} elseif ( is_numeric( $value ) ) {
			$id  = (int) $value;
			$url = (string) wp_get_attachment_url( $id );
		} elseif ( is_string( $value ) && '' !== $value ) {
			$id  = (int) attachment_url_to_postid( $value );
			$url = $value;
		} else {
			return array();
		}

		return '' === $url ? array() : array(
			'id'  => $id,
			'url' => $url,
		);
	}
}
