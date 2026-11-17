<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Only the plugin's own options are removed. Field group posts and — more importantly — the
 * values editors saved through your fields are left untouched, so reinstalling restores everything.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'tfeng_registry', 'tfeng_settings', 'tfeng_options_pages', 'tfeng_post_types', 'tfeng_taxonomies', 'tfeng_flush_rewrites' ) as $tfeng_option ) {
	delete_option( $tfeng_option );
}
