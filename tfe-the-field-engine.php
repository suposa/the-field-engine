<?php
/**
 * Plugin Name:       TFE – The Field Engine: Custom Fields, Repeater & Options Page Builder
 * Plugin URI:        https://www.suposatech.com/plugins/tfe-the-field-engine
 * Description:       Build custom fields, options pages, post types and taxonomies from the WordPress admin with a drag-and-drop interface.
 * Version:           2.1.0
 * Author:            Abhijit Goswami
 * Author URI:        https://profiles.wordpress.org/abhigt/
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tfe-the-field-engine
 */

defined( 'ABSPATH' ) || exit;

define( 'FIELDENGINE_VERSION', '2.1.0' );
define( 'FIELDENGINE_FILE', __FILE__ );
define( 'FIELDENGINE_DIR', plugin_dir_path( __FILE__ ) );
define( 'FIELDENGINE_URL', plugin_dir_url( __FILE__ ) );
define( 'FIELDENGINE_POST_TYPE', 'fieldengine_group' );

if ( ! file_exists( FIELDENGINE_DIR . 'vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p><strong>The Field Engine:</strong> required plugin files are missing. Please reinstall The Field Engine using a complete plugin ZIP package.</p></div>';
		}
	);
	return;
}

require_once FIELDENGINE_DIR . 'vendor/autoload.php';

require_once FIELDENGINE_DIR . 'includes/class-fieldengine-field-types.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-location.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-sanitizer.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-registry.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-sidebar-field.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-date-field.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-icons.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-icon-field.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-registrar.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-admin.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-tools.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-options-pages.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-screen.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-validator.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-local-json.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-content-types.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-elementor.php';
require_once FIELDENGINE_DIR . 'includes/class-fieldengine-review.php';
require_once FIELDENGINE_DIR . 'includes/functions.php';
require_once FIELDENGINE_DIR . 'includes/migrate.php';
fieldengine_migrate();

// Carbon Fields derives its asset URL from the real path of its files, which comes out empty
// (404s for all field scripts) when this plugin is symlinked into wp-content/plugins.
// Pin it from the plugin URL WordPress already knows — unless another copy got there first.
if ( ! defined( 'Carbon_Fields\URL' ) && ! class_exists( '\Carbon_Fields\Carbon_Fields', false ) ) {
	define( 'Carbon_Fields\URL', untrailingslashit( FIELDENGINE_URL ) . '/vendor/htmlburger/carbon-fields' );
}

// Carbon Fields must be booted on after_setup_theme. If another plugin or the theme already
// booted it, boot() is a no-op and we simply use that copy.
add_action(
	'after_setup_theme',
	function () {
		\Carbon_Fields\Carbon_Fields::boot();
	}
);

FIELDENGINE_Registrar::init();
FIELDENGINE_Admin::init();
FIELDENGINE_Tools::init();
FIELDENGINE_Options_Pages::init();
FIELDENGINE_Screen::init();
FIELDENGINE_Validator::init();
FIELDENGINE_Local_JSON::init();
FIELDENGINE_Content_Types::init();
FIELDENGINE_Elementor::init();
FIELDENGINE_Review::init();

register_activation_hook(
	__FILE__,
	function () {
		delete_option( FIELDENGINE_Registry::OPTION );
	}
);
