<?php
/**
 * Plugin Name:       TFE – The Field Engine
 * Description:       Build custom fields, options pages, post types and taxonomies from the WordPress admin with a drag-and-drop interface.
 * Version:           1.0.1
 * Author:            Abhijit Goswami
 * Author URI:        https://profiles.wordpress.org/abhigt/
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tfe-the-field-engine
 */

defined( 'ABSPATH' ) || exit;

define( 'TFENG_VERSION', '1.0.1' );
define( 'TFENG_FILE', __FILE__ );
define( 'TFENG_DIR', plugin_dir_path( __FILE__ ) );
define( 'TFENG_URL', plugin_dir_url( __FILE__ ) );
define( 'TFENG_POST_TYPE', 'tfeng_field_group' );

if ( ! file_exists( TFENG_DIR . 'vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p><strong>The Field Engine:</strong> required plugin files are missing. Please reinstall The Field Engine using a complete plugin ZIP package.</p></div>';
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
