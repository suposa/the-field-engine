<?php
/**
 * Server-side validation for the fields built here. Carbon Fields only checks "required", email, URL, number
 * ranges and max length in the browser, so values sent any other way were stored as they came.
 *
 * A container whose submitted values break a rule is not saved, and the reasons are shown as an admin notice.
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Validator {

	const NOTICE_KEY = 'fieldengine_validation_';

	/** Field types that store no value of their own. */
	const NO_VALUE = array( 'tab', 'message', 'separator', 'accordion' );

	public static function init() {
		add_filter( 'carbon_fields_container_is_valid_save', array( __CLASS__, 'check_container' ), 20, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'show_notice' ) );
		add_action( 'wp_ajax_fieldengine_validation_notice', array( __CLASS__, 'ajax_notice' ) );
	}

	/**
	 * @param bool                              $is_valid  Carbon's own verdict.
	 * @param \Carbon_Fields\Container\Container $container The container being saved.
	 * @return bool
	 */
	public static function check_container( $is_valid, $container ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Carbon has already verified the request; this only checks that its fields were submitted.
		if ( ! $is_valid || empty( $_POST[ \Carbon_Fields\COMPACT_INPUT_KEY ] ) || ! is_array( $_POST[ \Carbon_Fields\COMPACT_INPUT_KEY ] ) ) {
			return $is_valid;
		}

		$bases = array();
		foreach ( $container->get_fields() as $field ) {
			$bases[] = '_' . ltrim( $field->get_base_name(), '_' );
		}
		$input  = \Carbon_Fields\Helper\Helper::input();
		$errors = self::validate( $input, $bases );
		if ( ! $errors ) {
			return $is_valid;
		}

		self::remember( $errors );
		return false;
	}

	/**
	 * @param array    $input Submitted values, keyed the way Carbon names them (e.g. _rows|||0|title).
	 * @param string[] $bases Base names of the fields in the container being saved.
	 * @return string[] Messages, empty when everything is valid.
	 */
	public static function validate( array $input, array $bases ) {
		$errors = array();
		foreach ( self::rules() as $rule ) {
			$top = false === strpos( $rule['path'], '|||' ) ? $rule['path'] : substr( $rule['path'], 0, strpos( $rule['path'], '|||' ) );
			if ( ! in_array( $top, $bases, true ) ) {
				continue;
			}
			foreach ( self::matching_keys( $rule, $input ) as $key => $present ) {
				$value = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';
				if ( $rule['required'] && ! $rule['conditional'] && ! $present ) {
					/* translators: %s: field label */
					$errors[] = sprintf( __( '%s is required.', 'tfe-the-field-engine' ), $rule['label'] );
					continue;
				}
				if ( '' === $value ) {
					continue;
				}
				$message = self::type_error( $rule, $value );
				if ( $message ) {
					$errors[] = $message;
				}
			}
		}
		return array_values( array_unique( $errors ) );
	}

	/**
	 * Input keys a rule applies to, each flagged with whether the field holds a value there. A top level field has
	 * exactly one key; a field inside a repeater or group has one per submitted row.
	 *
	 * @return array<string,bool> key => has a value
	 */
	private static function matching_keys( array $rule, array $input ) {
		$keys = array();
		if ( false === strpos( $rule['path'], '|||' ) ) {
			$keys[ $rule['path'] ] = self::has_value( $rule['path'], $input );
			return $keys;
		}

		$parts = explode( '|||*|', $rule['path'] );
		$child = array_pop( $parts );
		$row   = '/^' . implode( '\|\|\|\d+\|', array_map( 'preg_quote', $parts ) ) . '\|\|\|\d+$/';
		$rows  = array();
		foreach ( array_keys( $input ) as $key ) {
			// A row is whatever precedes the child name: _rows|||2|title -> _rows|||2.
			$pos = strpos( $key, '|' , 0 );
			while ( false !== $pos ) {
				$head = substr( $key, 0, $pos );
				if ( preg_match( $row, $head ) ) {
					$rows[ $head ] = true;
				}
				$pos = strpos( $key, '|', $pos + 1 );
			}
		}
		foreach ( array_keys( $rows ) as $head ) {
			if ( self::row_has_group( $rule, $head, $input ) ) {
				$own          = $head . '|' . $child;
				$keys[ $own ] = self::has_value( $own, $input );
			}
		}
		return $keys;
	}

	/** Whether a row of a multi-group repeater is of the group the rule belongs to. */
	private static function row_has_group( array $rule, $row, array $input ) {
		if ( '' === $rule['group'] ) {
			return true;
		}
		return isset( $input[ $row . '|_type' ] ) && $input[ $row . '|_type' ] === $rule['group'];
	}

	/** A field holds a value when its own key, or any key beneath it (multi-value fields), is not empty. */
	private static function has_value( $key, array $input ) {
		if ( isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) && '' !== trim( (string) $input[ $key ] ) ) {
			return true;
		}
		$prefix = $key . '|||';
		foreach ( $input as $k => $v ) {
			if ( 0 === strpos( $k, $prefix ) && is_scalar( $v ) && '' !== trim( (string) $v ) ) {
				return true;
			}
		}
		return false;
	}

	private static function type_error( array $rule, $value ) {
		$label = $rule['label'];

		if ( 'email' === $rule['input_type'] && ! is_email( $value ) ) {
			/* translators: %s: field label */
			return sprintf( __( '%s must be a valid email address.', 'tfe-the-field-engine' ), $label );
		}
		if ( 'url' === $rule['input_type'] ) {
			$parts = wp_parse_url( $value );
			if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
				/* translators: %s: field label */
				return sprintf( __( '%s must be a valid URL.', 'tfe-the-field-engine' ), $label );
			}
		}
		if ( 'number' === $rule['input_type'] || 'range' === $rule['type'] ) {
			if ( ! is_numeric( $value ) ) {
				/* translators: %s: field label */
				return sprintf( __( '%s must be a number.', 'tfe-the-field-engine' ), $label );
			}
			if ( is_numeric( $rule['min'] ) && $value + 0 < $rule['min'] ) {
				/* translators: 1: field label, 2: minimum value */
				return sprintf( __( '%1$s must be at least %2$s.', 'tfe-the-field-engine' ), $label, $rule['min'] );
			}
			if ( is_numeric( $rule['max'] ) && $value + 0 > $rule['max'] ) {
				/* translators: 1: field label, 2: maximum value */
				return sprintf( __( '%1$s must be at most %2$s.', 'tfe-the-field-engine' ), $label, $rule['max'] );
			}
		}
		if ( $rule['maxlength'] > 0 && mb_strlen( $value ) > $rule['maxlength'] ) {
			/* translators: 1: field label, 2: maximum number of characters */
			return sprintf( __( '%1$s must be at most %2$d characters.', 'tfe-the-field-engine' ), $label, $rule['maxlength'] );
		}
		return '';
	}

	/**
	 * One rule per field that has something to check, built from the active groups.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private static function rules() {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$cache = array();
		foreach ( FIELDENGINE_Registry::get_groups() as $group ) {
			if ( ! empty( $group['active'] ) && ! empty( $group['fields'] ) ) {
				self::collect( $group['fields'], '', '', $cache );
			}
		}
		return $cache;
	}

	private static function collect( array $defs, $parent_path, $group_name, array &$out ) {
		foreach ( FIELDENGINE_Registry::expand_clones( $defs ) as $def ) {
			if ( in_array( $def['type'], self::NO_VALUE, true ) || '' === $def['name'] ) {
				continue;
			}
			$path = '' === $parent_path ? '_' . $def['name'] : $parent_path . '|||*|' . $def['name'];
			$s    = isset( $def['settings'] ) ? $def['settings'] : array();

			$rule = array(
				'path'        => $path,
				'group'       => $group_name,
				'type'        => $def['type'],
				'label'       => '' !== $def['label'] ? $def['label'] : $def['name'],
				'required'    => ! empty( $def['required'] ),
				'conditional' => ! empty( $def['conditional']['enabled'] ),
				'input_type'  => isset( $s['input_type'] ) ? $s['input_type'] : '',
				'min'         => isset( $s['min'] ) ? $s['min'] : '',
				'max'         => isset( $s['max'] ) ? $s['max'] : '',
				'maxlength'   => isset( $s['maxlength'] ) ? (int) $s['maxlength'] : 0,
			);
			// Repeater and group settings use min/max for the number of rows, not for a value.
			if ( ! empty( $def['groups'] ) ) {
				$rule['min'] = '';
				$rule['max'] = '';
			}
			$checks = in_array( $rule['input_type'], array( 'email', 'url', 'number' ), true ) || 'range' === $rule['type'] || $rule['maxlength'] > 0;
			if ( $rule['required'] || $checks ) {
				$out[] = $rule;
			}

			if ( ! empty( $def['groups'] ) ) {
				foreach ( $def['groups'] as $sub ) {
					self::collect( $sub['fields'], $path, count( $def['groups'] ) > 1 ? $sub['name'] : '', $out );
				}
			}
		}
	}

	private static function remember( array $errors ) {
		$key      = self::NOTICE_KEY . get_current_user_id();
		$existing = get_transient( $key );
		$errors   = array_values( array_unique( array_merge( is_array( $existing ) ? $existing : array(), $errors ) ) );
		set_transient( $key, $errors, MINUTE_IN_SECONDS );
	}


	/** Takes (and clears) the current user's pending messages. */
	private static function take() {
		$key    = self::NOTICE_KEY . get_current_user_id();
		$errors = get_transient( $key );
		if ( $errors ) {
			delete_transient( $key );
		}
		return is_array( $errors ) ? $errors : array();
	}

	/** The block editor saves meta boxes in the background, so it asks for the messages once that finishes. */
	public static function ajax_notice() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( null, 403 );
		}
		wp_send_json_success(
			array(
				'errors' => self::take(),
				'title'  => __( 'The field values were not saved:', 'tfe-the-field-engine' ),
			)
		);
	}

	public static function show_notice() {
		// The block editor asks for the messages itself (see fields.js), after its background meta box save.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && $screen->is_block_editor() ) {
			return;
		}
		$errors = self::take();
		if ( ! $errors ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'The field values were not saved:', 'tfe-the-field-engine' ) . '</strong></p><ul style="list-style:disc;margin-left:20px">';
		foreach ( $errors as $error ) {
			echo '<li>' . esc_html( $error ) . '</li>';
		}
		echo '</ul></div>';
	}
}
