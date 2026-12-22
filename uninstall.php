<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Only the plugin's own options are removed. Field group posts and — more importantly — the
 * values editors saved through your fields are left untouched, so reinstalling restores everything.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'fieldengine_registry', 'fieldengine_settings', 'fieldengine_options_pages', 'fieldengine_post_types', 'fieldengine_taxonomies', 'fieldengine_flush_rewrites', 'fieldengine_db_version', 'fieldengine_review' ) as $fieldengine_option ) {
	delete_option( $fieldengine_option );
}
