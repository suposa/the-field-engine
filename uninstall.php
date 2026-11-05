<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Only the plugin's own options are removed. Field group posts and — more importantly — the
 * values editors saved through your fields are left untouched, so reinstalling restores everything.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'cfb_registry', 'cfb_settings', 'cfb_options_pages', 'cfb_post_types', 'cfb_taxonomies', 'cfb_flush_rewrites' ) as $cfb_option ) {
	delete_option( $cfb_option );
}
