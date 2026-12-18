<?php
/**
 * The icon libraries behind the Icon Picker field, and the check that a stored value is an icon from them.
 *
 * Each library's icon list is a JSON file in assets/data/ (built by tools/build-icon-data.js).
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Icons {

	/** Library keys, as used in the field's "Icon library" setting. */
	const SETS = array( 'dashicons', 'fontawesome' );

	/** Version of the bundled Font Awesome Free, used to cache-bust its stylesheet. */
	const FA_VERSION = '6.7.2';

	/** Font Awesome styles by the letter used in the catalogue file. */
	const FA_STYLES = array(
		's' => 'solid',
		'r' => 'regular',
		'b' => 'brands',
	);

	/** @var array<string,array<string,string>> Icon name => styles, built from the catalogue files, by library. */
	private static $lookup = array();

	/**
	 * The libraries a field offers, from its "Icon library" setting.
	 *
	 * @param string $choice both | dashicons | fontawesome.
	 * @return string[]
	 */
	public static function sets_for( $choice ) {
		return in_array( $choice, self::SETS, true ) ? array( $choice ) : self::SETS;
	}

	/**
	 * Whether a stored value is an icon from one of the given libraries. An empty value is always allowed.
	 *
	 * @param string   $value Icon class(es), e.g. "dashicons-admin-home" or "fa-solid fa-house".
	 * @param string[] $sets  Libraries to accept.
	 * @return bool
	 */
	public static function is_valid( $value, array $sets ) {
		if ( '' === $value ) {
			return true;
		}
		if ( in_array( 'dashicons', $sets, true ) && 0 === strpos( $value, 'dashicons-' ) ) {
			return isset( self::lookup( 'dashicons' )[ substr( $value, 10 ) ] );
		}
		if ( in_array( 'fontawesome', $sets, true ) && preg_match( '/^fa-(solid|regular|brands) fa-([a-z0-9-]+)$/', $value, $m ) ) {
			$styles = self::lookup( 'fontawesome' );
			return isset( $styles[ $m[2] ] ) && false !== strpos( $styles[ $m[2] ], (string) array_search( $m[1], self::FA_STYLES, true ) );
		}
		return false;
	}

	/**
	 * The markup that draws a saved icon on the front end, and queues the stylesheet that provides it (Dashicons from
	 * WordPress, or the bundled Font Awesome Free). The stylesheet is queued when this runs, so WordPress prints it in the
	 * page's footer if the header is already out. A value that is not a known icon gives an empty string.
	 *
	 * @param string $value Saved icon class(es).
	 * @return string
	 */
	public static function html( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $value || ! self::is_valid( $value, self::SETS ) ) {
			return '';
		}
		if ( 0 === strpos( $value, 'dashicons-' ) ) {
			wp_enqueue_style( 'dashicons' );
			$class = 'dashicons ' . $value;
		} else {
			wp_enqueue_style( 'fieldengine-fontawesome', FIELDENGINE_URL . 'assets/vendor/fontawesome/css/all.min.css', array(), self::FA_VERSION );
			$class = $value;
		}
		return '<span class="' . esc_attr( $class ) . '" aria-hidden="true"></span>';
	}

	/** Icon name => styles ("sr" etc. for Font Awesome, "" for Dashicons), read once per request. */
	private static function lookup( $set ) {
		if ( ! isset( self::$lookup[ $set ] ) ) {
			self::$lookup[ $set ] = array();
			$file                 = FIELDENGINE_DIR . 'assets/data/icons-' . $set . '.json';
			$rows                 = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file shipped inside this plugin.
			foreach ( is_array( $rows ) ? $rows : array() as $row ) {
				self::$lookup[ $set ][ (string) $row[0] ] = 'fontawesome' === $set ? $row[2] : '';
			}
		}
		return self::$lookup[ $set ];
	}
}
