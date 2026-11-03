<?php
/**
 * Local JSON: when the active theme has a `cfb-json` folder, every saved field group is also
 * written there as `{key}.json`. Commit the folder, and on another site the Tools screen offers
 * to sync groups that are new or newer in the files than in the database.
 */

defined( 'ABSPATH' ) || exit;

class CFB_Local_JSON {

	const MODIFIED_META = '_cfb_json_modified';

	public static function init() {
		add_action( 'cfb_group_saved', array( __CLASS__, 'write' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'remove' ) );
		add_action( 'admin_post_cfb_json_sync', array( __CLASS__, 'sync' ) );
	}

	/** The folder, or '' when the theme has none (the feature is then off). */
	public static function path() {
		$path = apply_filters( 'cfb_json_path', get_stylesheet_directory() . '/cfb-json' );
		return is_string( $path ) && is_dir( $path ) ? untrailingslashit( $path ) : '';
	}

	public static function write( $post_id ) {
		$path = self::path();
		$post = get_post( $post_id );
		if ( '' === $path || ! $post || CFB_POST_TYPE !== $post->post_type || ! wp_is_writable( $path ) ) {
			return;
		}
		$config             = CFB_Registry::get_config( $post_id );
		$config['title']    = $post->post_title;
		$config['modified'] = time();
		$file               = $path . '/' . $config['key'] . '.json';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( false !== file_put_contents( $file, wp_json_encode( $config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) ) {
			update_post_meta( $post_id, self::MODIFIED_META, $config['modified'] );
		}
	}

	public static function remove( $post_id ) {
		$path = self::path();
		$post = get_post( $post_id );
		if ( '' === $path || ! $post || CFB_POST_TYPE !== $post->post_type ) {
			return;
		}
		$config = CFB_Registry::get_config( $post_id );
		$file   = $path . '/' . $config['key'] . '.json';
		if ( is_file( $file ) ) {
			wp_delete_file( $file );
		}
	}

	/**
	 * Files that are new to this site or newer than the saved group.
	 *
	 * @return array[] { key, title, file, modified, status: new|changed, post_id }
	 */
	public static function pending() {
		$path = self::path();
		if ( '' === $path ) {
			return array();
		}
		$out = array();
		foreach ( (array) glob( $path . '/*.json' ) as $file ) {
			$raw = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( ! is_array( $raw ) || empty( $raw['key'] ) ) {
				continue;
			}
			$key      = CFB_Sanitizer::slug( $raw['key'] );
			$modified = isset( $raw['modified'] ) ? (int) $raw['modified'] : (int) filemtime( $file );
			$post_id  = CFB_Tools::find_by_key( $key );
			if ( $post_id && $modified <= (int) get_post_meta( $post_id, self::MODIFIED_META, true ) ) {
				continue;
			}
			$out[] = array(
				'key'      => $key,
				'title'    => isset( $raw['title'] ) ? sanitize_text_field( $raw['title'] ) : $key,
				'file'     => $file,
				'modified' => $modified,
				'status'   => $post_id ? 'changed' : 'new',
				'post_id'  => $post_id,
			);
		}
		return $out;
	}

	/** Import one pending file (or all of them) into the database. */
	public static function sync() {
		check_admin_referer( 'cfb_json_sync' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to sync field groups.', 'visual-custom-fields' ), '', array( 'response' => 403 ) );
		}
		$only  = isset( $_POST['key'] ) ? CFB_Sanitizer::slug( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$count = 0;
		foreach ( self::pending() as $item ) {
			if ( '' !== $only && $item['key'] !== $only ) {
				continue;
			}
			$raw     = json_decode( (string) file_get_contents( $item['file'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$post_id = CFB_Tools::upsert( $raw );
			if ( $post_id ) {
				update_post_meta( $post_id, self::MODIFIED_META, $item['modified'] );
				++$count;
			}
		}
		CFB_Registry::rebuild();
		wp_safe_redirect( add_query_arg( 'cfb_synced', $count, admin_url( 'edit.php?post_type=' . CFB_POST_TYPE . '&page=' . CFB_Tools::PAGE_SLUG ) ) );
		exit;
	}
}
