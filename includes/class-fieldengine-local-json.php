<?php
/**
 * Local JSON: every saved field group is also written to `uploads/tfe-the-field-engine/json/{key}.json`.
 * Copy those files to another site's folder and the Tools screen offers to sync groups that are
 * new or newer in the files than in the database.
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Local_JSON {

	const MODIFIED_META = '_fieldengine_json_modified';

	public static function init() {
		add_action( 'fieldengine_group_saved', array( __CLASS__, 'write' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'remove' ) );
		add_action( 'admin_post_fieldengine_json_sync', array( __CLASS__, 'sync' ) );
	}

	/**
	 * The folder inside the uploads directory, or '' when it does not exist (and $create is false).
	 * The folder is protected from direct web access.
	 */
	public static function path( $create = false ) {
		$uploads = wp_upload_dir( null, false );
		$path    = apply_filters( 'fieldengine_json_path', $uploads['basedir'] . '/tfe-the-field-engine/json' );
		if ( ! is_string( $path ) || '' === $path ) {
			return '';
		}
		$path = untrailingslashit( $path );
		if ( ! is_dir( $path ) ) {
			if ( ! $create || ! wp_mkdir_p( $path ) ) {
				return '';
			}
			self::protect( $path );
		}
		return $path;
	}

	private static function filesystem() {
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		WP_Filesystem();
		return $wp_filesystem ? $wp_filesystem : null;
	}

	/** Keep the JSON files from being served directly. */
	private static function protect( $path ) {
		$wp_filesystem = self::filesystem();
		if ( ! $wp_filesystem ) {
			return;
		}
		$wp_filesystem->put_contents( $path . '/index.php', "<?php
// Silence is golden.
" );
		$wp_filesystem->put_contents(
			$path . '/.htaccess',
			"<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n"
		);
	}

	public static function write( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || FIELDENGINE_POST_TYPE !== $post->post_type ) {
			return;
		}
		$path = self::path( true );
		if ( '' === $path || ! wp_is_writable( $path ) ) {
			return;
		}
		$config             = FIELDENGINE_Registry::get_config( $post_id );
		if ( empty( $config['key'] ) ) {
			return;
		}
		$config['title']    = $post->post_title;
		$config['modified'] = time();
		$file               = $path . '/' . sanitize_file_name( $config['key'] ) . '.json';
		$wp_filesystem = self::filesystem();
		if ( ! $wp_filesystem ) {
			return;
		}
		if ( $wp_filesystem->put_contents( $file, wp_json_encode( $config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) ) {
			update_post_meta( $post_id, self::MODIFIED_META, $config['modified'] );
		}
	}

	public static function remove( $post_id ) {
		$path = self::path();
		$post = get_post( $post_id );
		if ( '' === $path || ! $post || FIELDENGINE_POST_TYPE !== $post->post_type ) {
			return;
		}
		$config = FIELDENGINE_Registry::get_config( $post_id );
		$file   = empty( $config['key'] ) ? '' : $path . '/' . sanitize_file_name( $config['key'] ) . '.json';
		if ( '' !== $file && is_file( $file ) ) {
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
			$key      = FIELDENGINE_Sanitizer::slug( $raw['key'] );
			$modified = isset( $raw['modified'] ) ? (int) $raw['modified'] : (int) filemtime( $file );
			$post_id  = FIELDENGINE_Tools::find_by_key( $key );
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
		check_admin_referer( 'fieldengine_json_sync' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to sync field groups.', 'tfe-the-field-engine' ), '', array( 'response' => 403 ) );
		}
		$only  = isset( $_POST['key'] ) ? FIELDENGINE_Sanitizer::slug( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$count = 0;
		foreach ( self::pending() as $item ) {
			if ( '' !== $only && $item['key'] !== $only ) {
				continue;
			}
			$raw     = json_decode( (string) file_get_contents( $item['file'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$post_id = FIELDENGINE_Tools::upsert( $raw );
			if ( $post_id ) {
				update_post_meta( $post_id, self::MODIFIED_META, $item['modified'] );
				++$count;
			}
		}
		FIELDENGINE_Registry::rebuild();
		wp_safe_redirect( add_query_arg( 'fieldengine_synced', $count, admin_url( 'edit.php?post_type=' . FIELDENGINE_POST_TYPE . '&page=' . FIELDENGINE_Tools::PAGE_SLUG ) ) );
		exit;
	}
}
