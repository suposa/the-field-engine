<?php
/**
 * Plugin Name:       Visual Custom Fields
 * Description:       Build custom fields, options pages, post types and taxonomies from the WordPress admin with a drag-and-drop interface. Powered by Carbon Fields.
 * Version:           1.0.0
 * Author:            Suposa Technology
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       visual-custom-fields
 */

defined( 'ABSPATH' ) || exit;

define( 'CFB_VERSION', '1.0.0' );
define( 'CFB_FILE', __FILE__ );
define( 'CFB_DIR', plugin_dir_path( __FILE__ ) );
define( 'CFB_URL', plugin_dir_url( __FILE__ ) );
define( 'CFB_POST_TYPE', 'cfb_field_group' );

if ( ! file_exists( CFB_DIR . 'vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p><strong>Visual Custom Fields:</strong> the <code>vendor</code> folder is missing. Run <code>composer install --no-dev</code> inside the plugin folder.</p></div>';
		}
	);
	return;
}

require_once CFB_DIR . 'vendor/autoload.php';

require_once CFB_DIR . 'includes/class-cfb-field-types.php';
require_once CFB_DIR . 'includes/class-cfb-location.php';
require_once CFB_DIR . 'includes/class-cfb-sanitizer.php';
require_once CFB_DIR . 'includes/class-cfb-registry.php';
require_once CFB_DIR . 'includes/class-cfb-sidebar-field.php';
require_once CFB_DIR . 'includes/class-cfb-date-field.php';
require_once CFB_DIR . 'includes/class-cfb-icons.php';
require_once CFB_DIR . 'includes/class-cfb-icon-field.php';
require_once CFB_DIR . 'includes/class-cfb-registrar.php';
require_once CFB_DIR . 'includes/class-cfb-admin.php';
require_once CFB_DIR . 'includes/class-cfb-tools.php';
require_once CFB_DIR . 'includes/class-cfb-options-pages.php';
require_once CFB_DIR . 'includes/class-cfb-screen.php';
require_once CFB_DIR . 'includes/class-cfb-validator.php';
require_once CFB_DIR . 'includes/class-cfb-local-json.php';
require_once CFB_DIR . 'includes/class-cfb-content-types.php';
require_once CFB_DIR . 'includes/functions.php';

// Carbon Fields derives its asset URL from the real path of its files, which comes out empty
// (404s for all field scripts) when this plugin is symlinked into wp-content/plugins.
// Pin it from the plugin URL WordPress already knows — unless another copy got there first.
if ( ! defined( 'Carbon_Fields\URL' ) && ! class_exists( '\Carbon_Fields\Carbon_Fields', false ) ) {
	define( 'Carbon_Fields\URL', untrailingslashit( CFB_URL ) . '/vendor/htmlburger/carbon-fields' );
}

// Carbon Fields must be booted on after_setup_theme. If another plugin or the theme already
// booted it, boot() is a no-op and we simply use that copy.
add_action(
	'after_setup_theme',
	function () {
		\Carbon_Fields\Carbon_Fields::boot();
	}
);

CFB_Registrar::init();
CFB_Admin::init();
CFB_Tools::init();
CFB_Options_Pages::init();
CFB_Screen::init();
CFB_Validator::init();
CFB_Local_JSON::init();
CFB_Content_Types::init();

register_activation_hook(
	__FILE__,
	function () {
		delete_option( CFB_Registry::OPTION );
	}
);
