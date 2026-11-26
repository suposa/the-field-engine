<?php
/**
 * Plugin Name:       TFE – The Field Engine
 * Description:       Build custom fields, options pages, post types and taxonomies from the WordPress admin with a drag-and-drop interface.
 * Version:           1.0.0
 * Author:            Abhijit Goswami
 * Author URI:        https://profiles.wordpress.org/abhigt/
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tfe-the-field-engine
 */

defined( 'ABSPATH' ) || exit;

define( 'TFENG_VERSION', '1.0.0' );
define( 'TFENG_FILE', __FILE__ );
define( 'TFENG_DIR', plugin_dir_path( __FILE__ ) );
define( 'TFENG_URL', plugin_dir_url( __FILE__ ) );
define( 'TFENG_POST_TYPE', 'tfeng_field_group' );

if ( ! file_exists( TFENG_DIR . 'vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p><strong>The Field Engine:</strong> the <code>vendor</code> folder is missing. Run <code>composer install --no-dev</code> inside the plugin folder.</p></div>';
		}
	);
	return;
}

require_once TFENG_DIR . 'vendor/autoload.php';

require_once TFENG_DIR . 'includes/class-tfeng-field-types.php';
require_once TFENG_DIR . 'includes/class-tfeng-location.php';
require_once TFENG_DIR . 'includes/class-tfeng-sanitizer.php';
require_once TFENG_DIR . 'includes/class-tfeng-registry.php';
require_once TFENG_DIR . 'includes/class-tfeng-sidebar-field.php';
require_once TFENG_DIR . 'includes/class-tfeng-date-field.php';
require_once TFENG_DIR . 'includes/class-tfeng-icons.php';
require_once TFENG_DIR . 'includes/class-tfeng-icon-field.php';
require_once TFENG_DIR . 'includes/class-tfeng-registrar.php';
require_once TFENG_DIR . 'includes/class-tfeng-admin.php';
require_once TFENG_DIR . 'includes/class-tfeng-tools.php';
require_once TFENG_DIR . 'includes/class-tfeng-options-pages.php';
require_once TFENG_DIR . 'includes/class-tfeng-screen.php';
require_once TFENG_DIR . 'includes/class-tfeng-validator.php';
require_once TFENG_DIR . 'includes/class-tfeng-local-json.php';
require_once TFENG_DIR . 'includes/class-tfeng-content-types.php';
require_once TFENG_DIR . 'includes/functions.php';

// Carbon Fields derives its asset URL from the real path of its files, which comes out empty
// (404s for all field scripts) when this plugin is symlinked into wp-content/plugins.
// Pin it from the plugin URL WordPress already knows — unless another copy got there first.
if ( ! defined( 'Carbon_Fields\URL' ) && ! class_exists( '\Carbon_Fields\Carbon_Fields', false ) ) {
	define( 'Carbon_Fields\URL', untrailingslashit( TFENG_URL ) . '/vendor/htmlburger/carbon-fields' );
}

// Carbon Fields must be booted on after_setup_theme. If another plugin or the theme already
// booted it, boot() is a no-op and we simply use that copy.
add_action(
	'after_setup_theme',
	function () {
		\Carbon_Fields\Carbon_Fields::boot();
	}
);

// Plugins screen: "View details" opens the same side modal directory plugins use.
add_filter(
	'plugin_row_meta',
	function ( $links, $file ) {
		if ( plugin_basename( TFENG_FILE ) !== $file ) {
			return $links;
		}
		$slug = dirname( plugin_basename( TFENG_FILE ) );
		$url  = self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . rawurlencode( $slug ) . '&TB_iframe=true&width=600&height=550' );
		$links[] = sprintf(
			'<a href="%s" class="thickbox open-plugin-details-modal" aria-label="%s" data-title="%s">%s</a>',
			esc_url( $url ),
			/* translators: %s: plugin name. */
			esc_attr( sprintf( __( 'More information about %s', 'tfe-the-field-engine' ), 'TFE – The Field Engine' ) ),
			esc_attr( 'TFE – The Field Engine' ),
			esc_html__( 'View details', 'tfe-the-field-engine' )
		);
		return $links;
	},
	10,
	2
);

// Feed that modal for this plugin (until the directory serves it itself).
add_filter(
	'plugins_api',
	function ( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || dirname( plugin_basename( TFENG_FILE ) ) !== $args->slug ) {
			return $result;
		}
		$readme = array();
		$file   = TFENG_DIR . 'readme.txt';
		if ( is_readable( $file ) && preg_match_all( '/^==\s*(.+?)\s*==\s*$(.*?)(?=^==\s|\z)/ms', (string) file_get_contents( $file ), $m, PREG_SET_ORDER ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			foreach ( $m as $part ) {
				$readme[ strtolower( $part[1] ) ] = $part[2];
			}
		}
		$html = function ( $text ) {
			$text = esc_html( trim( (string) $text ) );
			// Inline markup: **bold**, `code`, [text](url).
			$text = preg_replace( '/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text );
			$text = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $text );
			$text = preg_replace_callback(
				'/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/',
				function ( $link ) {
					return '<a href="' . esc_url( wp_specialchars_decode( $link[2] ) ) . '" target="_blank" rel="noopener noreferrer">' . $link[1] . '</a>';
				},
				$text
			);
			$text = preg_replace( '/^=\s*(.+?)\s*=\s*$/m', "\n\n<h4>$1</h4>\n\n", $text );
			// Bullet lines become a list; hard-wrapped lines inside a paragraph are joined.
			$text = preg_replace_callback(
				'/(?:^[*-]\s+.+(?:\n(?![*-]\s|\n).+)*(?:\n|$))+/m',
				function ( $list ) {
					$items = preg_split( '/^[*-]\s+/m', trim( $list[0] ), -1, PREG_SPLIT_NO_EMPTY );
					$items = array_map( 'trim', preg_replace( '/\s*\n\s*/', ' ', $items ) );
					return "\n\n<ul><li>" . implode( '</li><li>', $items ) . "</li></ul>\n\n";
				},
				$text
			);
			$text = preg_replace( '/(?<!\n)\n(?!\n|<)/', ' ', $text );
			return wpautop( $text, false );
		};
		$sections = array();
		$map      = array(
			'description'               => 'description',
			'installation'              => 'installation',
			'frequently asked questions' => 'faq',
			'changelog'                 => 'changelog',
		);
		foreach ( $map as $from => $to ) {
			if ( ! empty( $readme[ $from ] ) ) {
				$sections[ $to ] = $html( $readme[ $from ] );
			}
		}
		if ( ! $sections ) {
			$sections['description'] = '<p>' . esc_html__( 'Build custom fields, options pages, post types and taxonomies from the WordPress admin.', 'tfe-the-field-engine' ) . '</p>';
		}
		return (object) array(
			'name'            => 'TFE – The Field Engine',
			'slug'            => $args->slug,
			'version'         => TFENG_VERSION,
			'author'          => '<a href="https://profiles.wordpress.org/abhigt/">Abhijit Goswami</a>',
			'author_profile'  => 'https://profiles.wordpress.org/abhigt/',
			'requires'        => '5.8',
			'requires_php'    => '7.4',
			'sections'        => $sections,
			'download_link'   => '',
		);
	},
	10,
	3
);

TFENG_Registrar::init();
TFENG_Admin::init();
TFENG_Tools::init();
TFENG_Options_Pages::init();
TFENG_Screen::init();
TFENG_Validator::init();
TFENG_Local_JSON::init();
TFENG_Content_Types::init();

register_activation_hook(
	__FILE__,
	function () {
		delete_option( TFENG_Registry::OPTION );
	}
);
