<?php
/**
 * Public template API.
 *
 *   fieldengine_get( 'subtitle' )              // current post / term / user, or an options page
 *   fieldengine_get( 'subtitle', 42 )          // post 42
 *   fieldengine_get( 'logo', 'option' )        // options page
 *   fieldengine_get( 'color', 'term_7' )       // term 7   (also user_3, comment_9, menu_item_5)
 *   fieldengine_the_field( 'subtitle' )              // echo, escaped according to the field type
 *   [fieldengine_field name="subtitle" source="option"]
 *
 * For anything fancier, Carbon Fields' own carbon_get_post_meta() & friends work as usual.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Work out [ container type, object id ] for a field.
 *
 * @param string $name
 * @param mixed  $source Post ID, WP_Post/WP_Term/WP_User/WP_Comment, "option", "term_5", … or null.
 * @return array|null
 */
if ( ! function_exists( 'fieldengine_resolve_source' ) ) :
function fieldengine_resolve_source( $name, $source = null ) {
	if ( $source instanceof WP_Post ) {
		return array( 'post_meta', $source->ID );
	}
	if ( $source instanceof WP_Term ) {
		return array( 'term_meta', $source->term_id );
	}
	if ( $source instanceof WP_User ) {
		return array( 'user_meta', $source->ID );
	}
	if ( $source instanceof WP_Comment ) {
		return array( 'comment_meta', (int) $source->comment_ID );
	}
	if ( is_int( $source ) || ( is_string( $source ) && ctype_digit( $source ) ) ) {
		return array( 'post_meta', (int) $source );
	}
	if ( is_string( $source ) && '' !== $source ) {
		if ( in_array( $source, array( 'option', 'options', 'theme_options' ), true ) ) {
			return array( 'theme_options', 0 );
		}
		if ( preg_match( '/^(post|term|user|comment|menu_item)_(\d+)$/', $source, $m ) ) {
			$map = array(
				'post'      => 'post_meta',
				'term'      => 'term_meta',
				'user'      => 'user_meta',
				'comment'   => 'comment_meta',
				'menu_item' => 'nav_menu_item',
			);
			return array( $map[ $m[1] ], (int) $m[2] );
		}
		return null;
	}

	// No source given: use what the page is about, guided by where the field was declared.
	$context = array();
	$post_id = get_the_ID();
	if ( $post_id ) {
		$context['post_meta'] = $post_id;
	}
	$queried = get_queried_object();
	if ( $queried instanceof WP_Term ) {
		$context['term_meta'] = $queried->term_id;
	} elseif ( $queried instanceof WP_User ) {
		$context['user_meta'] = $queried->ID;
	}

	$index    = FIELDENGINE_Registry::field_index();
	$declared = isset( $index[ $name ] ) ? wp_list_pluck( $index[ $name ], 'container' ) : array();

	if ( ! $declared ) {
		return isset( $context['post_meta'] ) ? array( 'post_meta', $context['post_meta'] ) : null;
	}
	foreach ( $declared as $container ) {
		if ( isset( $context[ $container ] ) ) {
			return array( $container, $context[ $container ] );
		}
	}
	return in_array( 'theme_options', $declared, true ) ? array( 'theme_options', 0 ) : null;
}
endif;

/**
 * The builder definition of a top-level field in a given container type, or null.
 *
 * @return array|null { container, type, settings }
 */
if ( ! function_exists( 'fieldengine_field_def' ) ) :
function fieldengine_field_def( $name, $container ) {
	$index = FIELDENGINE_Registry::field_index();
	foreach ( isset( $index[ $name ] ) ? $index[ $name ] : array() as $candidate ) {
		if ( $candidate['container'] === $container ) {
			return $candidate;
		}
	}
	return null;
}
endif;

/**
 * An attachment described as an array, for Image and File fields set to return an array. Takes what the field stores, an
 * attachment ID or a file URL. Gives null when there is no such attachment.
 *
 * @param int|string $value Attachment ID or URL.
 * @return array|null
 */
if ( ! function_exists( 'fieldengine_attachment_array' ) ) :
function fieldengine_attachment_array( $value ) {
	if ( is_numeric( $value ) ) {
		$id = (int) $value;
	} elseif ( is_string( $value ) && '' !== $value ) {
		$id = (int) attachment_url_to_postid( $value );
	} else {
		$id = 0;
	}
	$post = $id > 0 ? get_post( $id ) : null;
	if ( ! $post || 'attachment' !== $post->post_type ) {
		return null;
	}

	$meta  = wp_get_attachment_metadata( $id );
	$sizes = array();
	foreach ( get_intermediate_image_sizes() as $size ) {
		$image = wp_get_attachment_image_src( $id, $size );
		if ( $image ) {
			$sizes[ $size ] = $image[0];
		}
	}
	$sizes['full'] = (string) wp_get_attachment_url( $id );

	return array(
		'id'          => $id,
		'url'         => (string) wp_get_attachment_url( $id ),
		'filename'    => wp_basename( (string) get_attached_file( $id ) ),
		'title'       => get_the_title( $id ),
		'alt'         => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		'caption'     => (string) wp_get_attachment_caption( $id ),
		'description' => $post->post_content,
		'mime_type'   => $post->post_mime_type,
		'width'       => isset( $meta['width'] ) ? (int) $meta['width'] : 0,
		'height'      => isset( $meta['height'] ) ? (int) $meta['height'] : 0,
		'sizes'       => $sizes,
	);
}
endif;

/**
 * Turn Carbon's storage shape into something handy for the field types that are built on top of
 * other Carbon fields (True / False, Link, Group, Post Object, Page Link, User, Taxonomy).
 */
if ( ! function_exists( 'fieldengine_normalize_field' ) ) :
function fieldengine_normalize_field( $value, $def ) {
	if ( ! $def ) {
		return $value;
	}
	$s = $def['settings'];
	switch ( $def['type'] ) {
		case 'hidden':
			// Posts saved before the default was set have nothing stored; fall back to the default.
			if ( ( null === $value || '' === $value ) && isset( $def['default_value'] ) && is_scalar( $def['default_value'] ) ) {
				return (string) $def['default_value'];
			}
			return $value;

		case 'true_false':
			return ! empty( $value );

		case 'html':
			// Editors type this, so scripts are removed here: the result is safe to echo.
			return is_string( $value ) ? wp_kses( $value, fieldengine_embed_allowed_html() ) : $value;

		case 'link':
			$row  = is_array( $value ) && $value ? reset( $value ) : array();
			$link = array(
				'url'    => isset( $row['url'] ) ? (string) $row['url'] : '',
				'title'  => isset( $row['title'] ) ? (string) $row['title'] : '',
				'target' => ! empty( $row['target'] ) ? '_blank' : '',
			);
			if ( isset( $s['return'] ) && 'url' === $s['return'] ) {
				return $link['url'];
			}
			return '' === $link['url'] ? null : $link;

		case 'map':
			// Carbon stores a map's numbers as text; hand them back as numbers. Empty stays empty.
			if ( ! is_array( $value ) ) {
				return $value;
			}
			foreach ( array( 'lat', 'lng' ) as $key ) {
				if ( isset( $value[ $key ] ) && '' !== $value[ $key ] && is_numeric( $value[ $key ] ) ) {
					$value[ $key ] = (float) $value[ $key ];
				}
			}
			if ( isset( $value['zoom'] ) && '' !== $value['zoom'] && is_numeric( $value['zoom'] ) ) {
				$value['zoom'] = (int) $value['zoom'];
			}
			return $value;

		case 'image':
		case 'file':
			if ( isset( $s['return'] ) && 'array' === $s['return'] ) {
				return fieldengine_attachment_array( $value );
			}
			return $value;

		case 'group':
			$row = is_array( $value ) && $value ? reset( $value ) : array();
			unset( $row['_type'] );
			return $row;

		case 'post_object':
		case 'page_link':
		case 'user':
		case 'taxonomy':
			$ids = array();
			foreach ( is_array( $value ) ? $value : array() as $item ) {
				if ( isset( $item['id'] ) ) {
					$ids[] = (int) $item['id'];
				}
			}
			$object = isset( $s['return'] ) && 'object' === $s['return'];
			$items  = array();
			foreach ( $ids as $id ) {
				if ( 'page_link' === $def['type'] ) {
					$items[] = get_permalink( $id );
				} elseif ( ! $object ) {
					$items[] = $id;
				} elseif ( 'user' === $def['type'] ) {
					$items[] = get_user_by( 'id', $id );
				} elseif ( 'taxonomy' === $def['type'] ) {
					$items[] = get_term( $id );
				} else {
					$items[] = get_post( $id );
				}
			}
			$items = array_values( array_filter( $items ) );
			if ( ! empty( $s['multiple'] ) ) {
				return $items;
			}
			return $items ? $items[0] : null;
	}
	return $value;
}
endif;

/**
 * Raw value as stored by Carbon Fields (complex fields come back as arrays).
 *
 * @return mixed|null
 */
if ( ! function_exists( 'fieldengine_get' ) ) :
function fieldengine_get( $name, $source = null ) {
	if ( ! did_action( 'carbon_fields_fields_registered' ) ) {
		return null;
	}

	$resolved = fieldengine_resolve_source( $name, $source );
	if ( ! $resolved ) {
		return null;
	}

	list( $type, $id ) = $resolved;
	switch ( $type ) {
		case 'post_meta':
			$value = carbon_get_post_meta( $id, $name );
			break;
		case 'term_meta':
			$value = carbon_get_term_meta( $id, $name );
			break;
		case 'user_meta':
			$value = carbon_get_user_meta( $id, $name );
			break;
		case 'comment_meta':
			$value = carbon_get_comment_meta( $id, $name );
			break;
		case 'nav_menu_item':
			$value = carbon_get_nav_menu_item_meta( $id, $name );
			break;
		case 'theme_options':
			$value = carbon_get_theme_option( $name );
			break;
		default:
			return null;
	}

	$value = fieldengine_normalize_field( $value, fieldengine_field_def( $name, $type ) );

	return apply_filters( 'fieldengine_get', $value, $name, $source );
}
endif;

/**
 * A saved date, time or date and time ready to print. With a Print format set it is shown in that PHP date format, in the
 * site's timezone; otherwise as stored (a date stored as 20261025 prints as 2026-10-25).
 *
 * @param string $value    The stored value.
 * @param string $type     date | time | date_time.
 * @param array  $settings The field's settings.
 * @return string Not escaped.
 */
if ( ! function_exists( 'fieldengine_print_date' ) ) :
function fieldengine_print_date( $value, $type, array $settings ) {
	if ( 'date' === $type && preg_match( '/^(\d{4})(\d{2})(\d{2})$/', $value, $m ) ) {
		$plain = $m[1] . '-' . $m[2] . '-' . $m[3];
	} else {
		$plain = $value;
	}
	$format = isset( $settings['output_format'] ) ? trim( (string) $settings['output_format'] ) : '';
	if ( '' === $format || '' === $value ) {
		return $plain;
	}
	$stored = array(
		'date'      => array( 'Y-m-d', 'Ymd' ),
		'time'      => array( 'H:i:s' ),
		'date_time' => array( 'Y-m-d H:i:s' ),
	);
	foreach ( $stored[ $type ] as $storage ) {
		$date = DateTime::createFromFormat( '!' . $storage, $value, wp_timezone() );
		if ( $date && $date->format( $storage ) === $value ) {
			return wp_date( $format, $date->getTimestamp(), wp_timezone() );
		}
	}
	return $plain;
}
endif;

/**
 * Value converted to a string that is safe to print, according to the field type.
 * Repeaters and other array values return an empty string — loop over fieldengine_get() instead.
 */
if ( ! function_exists( 'fieldengine_format_field' ) ) :
function fieldengine_format_field( $name, $source = null ) {
	$value    = fieldengine_get( $name, $source );
	$resolved = fieldengine_resolve_source( $name, $source );
	$def      = $resolved ? fieldengine_field_def( $name, $resolved[0] ) : null;
	$type     = $def ? $def['type'] : '';

	// An image or file set to return an array is printed from its ID.
	if ( in_array( $type, array( 'image', 'file' ), true ) && is_array( $value ) ) {
		$value = isset( $value['id'] ) ? $value['id'] : '';
	}

	if ( 'true_false' === $type ) {
		return $value ? esc_html__( 'Yes', 'tfe-the-field-engine' ) : esc_html__( 'No', 'tfe-the-field-engine' );
	}
	if ( 'link' === $type && is_array( $value ) ) {
		$text = '' !== $value['title'] ? $value['title'] : $value['url'];
		return '<a href="' . esc_url( $value['url'] ) . '"' . ( $value['target'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $text ) . '</a>';
	}
	if ( 'page_link' === $type && is_string( $value ) && '' !== $value ) {
		return '<a href="' . esc_url( $value ) . '">' . esc_html( $value ) . '</a>';
	}
	if ( in_array( $type, array( 'post_object', 'user', 'taxonomy' ), true ) && $value ) {
		$parts = array();
		foreach ( (array) ( is_array( $value ) ? $value : array( $value ) ) as $item ) {
			if ( 'post_object' === $type ) {
				$item    = get_post( $item instanceof WP_Post ? $item->ID : (int) $item );
				$parts[] = $item ? '<a href="' . esc_url( get_permalink( $item ) ) . '">' . esc_html( get_the_title( $item ) ) . '</a>' : '';
			} elseif ( 'user' === $type ) {
				$item    = $item instanceof WP_User ? $item : get_user_by( 'id', (int) $item );
				$parts[] = $item ? esc_html( $item->display_name ) : '';
			} else {
				$item    = $item instanceof WP_Term ? $item : get_term( (int) $item );
				$parts[] = $item && ! is_wp_error( $item ) ? '<a href="' . esc_url( get_term_link( $item ) ) . '">' . esc_html( $item->name ) . '</a>' : '';
			}
		}
		return implode( ', ', array_filter( $parts ) );
	}
	if ( null === $value || is_array( $value ) || is_object( $value ) || '' === $value ) {
		return '';
	}

	switch ( $type ) {
		case 'rich_text':
			return wp_kses_post( wpautop( do_shortcode( wp_kses_post( $value ) ) ) );

		case 'textarea':
			return nl2br( esc_html( $value ) );

		case 'html':
			return wp_kses( $value, fieldengine_embed_allowed_html() );

		case 'image':
			if ( is_numeric( $value ) ) {
				return wp_get_attachment_image( (int) $value, 'large' );
			}
			return '<img src="' . esc_url( $value ) . '" alt="" />';

		case 'file':
			$url = is_numeric( $value ) ? wp_get_attachment_url( (int) $value ) : $value;
			return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( wp_basename( $url ) ) . '</a>' : '';

		case 'oembed':
			$size = array();
			foreach ( array( 'width', 'height' ) as $key ) {
				if ( $def && ! empty( $def['settings'][ $key ] ) && (int) $def['settings'][ $key ] > 0 ) {
					$size[ $key ] = (int) $def['settings'][ $key ];
				}
			}
			$html = wp_oembed_get( $value, $size );
			return $html ? wp_kses( $html, fieldengine_embed_allowed_html() ) : '';

		case 'date':
		case 'time':
		case 'date_time':
			return esc_html( fieldengine_print_date( (string) $value, $type, $def ? $def['settings'] : array() ) );

		case 'icon_picker':
			// The icon itself, with the stylesheet that draws it queued. Use fieldengine_get() for the class string.
			return FIELDENGINE_Icons::html( $value );

		case 'color':
		default:
			return esc_html( (string) $value );
	}
}
endif;

/**
 * Tags allowed in embed output: normal post content plus the iframe an oEmbed provider returns.
 *
 * @return array
 */
function fieldengine_embed_allowed_html() {
	$allowed           = wp_kses_allowed_html( 'post' );
	$allowed['iframe'] = array(
		'src'             => true,
		'width'           => true,
		'height'          => true,
		'title'           => true,
		'class'           => true,
		'id'              => true,
		'style'           => true,
		'frameborder'     => true,
		'allow'           => true,
		'allowfullscreen' => true,
		'loading'         => true,
		'referrerpolicy'  => true,
		'sandbox'         => true,
		'scrolling'       => true,
	);
	return $allowed;
}

if ( ! function_exists( 'fieldengine_the_field' ) ) :
function fieldengine_the_field( $name, $source = null ) {
	echo fieldengine_format_field( $name, $source ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per field type.
}
endif;

add_shortcode(
	'fieldengine_field',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'name'   => '',
				'source' => '',
			),
			$atts,
			'fieldengine_field'
		);
		if ( '' === $atts['name'] ) {
			return '';
		}
		$source = '' === $atts['source'] ? null : $atts['source'];
		if ( null !== $source ) {
			// Content authors can type any source; only show data the visitor could already read.
			$resolved = fieldengine_resolve_source( sanitize_key( $atts['name'] ), $source );
			if ( ! $resolved || ! fieldengine_shortcode_can_read( $resolved[0], (int) $resolved[1] ) ) {
				return '';
			}
		}
		return wp_kses( fieldengine_format_field( sanitize_key( $atts['name'] ), $source ), fieldengine_embed_allowed_html() );
	}
);

/**
 * Whether the current visitor may see a value from this location through the [fieldengine_field] shortcode.
 *
 * @param string $container Container type from fieldengine_resolve_source().
 * @param int    $id        Object ID.
 * @return bool
 */
if ( ! function_exists( 'fieldengine_shortcode_can_read' ) ) :
function fieldengine_shortcode_can_read( $container, $id ) {
	switch ( $container ) {
		case 'post_meta':
			$post = get_post( $id );
			return $post && ! post_password_required( $post ) && ( 'publish' === $post->post_status || current_user_can( 'read_post', $id ) );
		case 'user_meta':
			return get_current_user_id() === $id || current_user_can( 'edit_user', $id );
		case 'comment_meta':
			return current_user_can( 'edit_comment', $id );
		default:
			return true;
	}
}
endif;

/**
 * Register a field group from code, e.g. the output of Tools → Export as PHP.
 * Call it from your theme's functions.php or a plugin; the group is not editable in the admin.
 *
 * @param array $config Group config, including 'key', 'title', 'location' and 'fields'.
 */
if ( ! function_exists( 'fieldengine_add_local_group' ) ) :
function fieldengine_add_local_group( array $config ) {
	FIELDENGINE_Registry::add_local( $config );
}
endif;
