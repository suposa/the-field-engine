<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Only the plugin's own options are removed. Field group posts and — more importantly — the
 * values editors saved through your fields are left untouched, so reinstalling restores everything.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'cfb_registry' );
delete_option( 'cfb_settings' );
