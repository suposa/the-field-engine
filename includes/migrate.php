<?php
/**
 * Moves data saved by 1.0.1 and earlier to the current fieldengine_ names, once per site.
 *
 * This is the only file that mentions the old prefix: it has to, to find the old data.
 */

defined( 'ABSPATH' ) || exit;

function fieldengine_migrate() {
	global $wpdb;

	if ( get_option( 'fieldengine_db_version' ) ) {
		return;
	}

	foreach ( array( 'settings', 'options_pages', 'post_types', 'taxonomies' ) as $name ) {
		$old = get_option( 'tfeng_' . $name, null );
		if ( null === $old ) {
			continue;
		}
		if ( null === get_option( 'fieldengine_' . $name, null ) ) {
			update_option( 'fieldengine_' . $name, $old );
		}
		delete_option( 'tfeng_' . $name );
	}

	// A post type name holds 20 characters at most, hence "fieldengine_group".
	$wpdb->update( $wpdb->posts, array( 'post_type' => FIELDENGINE_POST_TYPE ), array( 'post_type' => 'tfeng_field_group' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->update( $wpdb->postmeta, array( 'meta_key' => '_fieldengine_config' ), array( 'meta_key' => '_tfeng_config' ) ); // phpcs:ignore WordPress.DB
	$wpdb->update( $wpdb->postmeta, array( 'meta_key' => '_fieldengine_json_modified' ), array( 'meta_key' => '_tfeng_json_modified' ) ); // phpcs:ignore WordPress.DB
	wp_cache_flush();

	// Both are rebuilt when needed.
	delete_option( 'tfeng_registry' );
	delete_option( 'tfeng_flush_rewrites' );
	delete_option( 'fieldengine_registry' );
	update_option( 'fieldengine_flush_rewrites', 1 );

	update_option( 'fieldengine_db_version', '2.0.0' );
}
