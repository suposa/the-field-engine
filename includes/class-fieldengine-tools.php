<?php
/**
 * "Tools & Settings" page: Google Maps key, JSON export and import of field groups.
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Tools {

	const SETTINGS_OPTION = 'fieldengine_settings';
	const PAGE_SLUG       = 'fieldengine-tools';
	const MAX_IMPORT_SIZE = 2097152; // 2 MB.

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_fieldengine_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_fieldengine_import', array( __CLASS__, 'import' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . FIELDENGINE_POST_TYPE,
			__( 'Tools & Settings', 'tfe-the-field-engine' ),
			__( 'Tools & Settings', 'tfe-the-field-engine' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render' )
		);
	}

	public static function enqueue( $hook ) {
		if ( false !== strpos( (string) $hook, self::PAGE_SLUG ) ) {
			wp_enqueue_style( 'fieldengine-admin', FIELDENGINE_URL . 'assets/css/admin.css', array( 'fieldengine-icons' ), FIELDENGINE_VERSION . '.' . filemtime( FIELDENGINE_DIR . 'assets/css/admin.css' ) );
		}
	}

	public static function register_settings() {
		register_setting(
			'fieldengine_settings_group',
			self::SETTINGS_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	public static function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();
		return array(
			'maps_api_key' => isset( $input['maps_api_key'] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $input['maps_api_key'] ) : '',
		);
	}

	/* ------------------------------------------------------------------ page */

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = get_option( self::SETTINGS_OPTION, array() );
		$groups   = get_posts(
			array(
				'post_type'   => FIELDENGINE_POST_TYPE,
				'post_status' => array( 'publish', 'draft' ),
				'numberposts' => -1,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
		?>
		<div class="wrap fieldengine-ct fieldengine-tools">
			<div class="fieldengine-ct-head">
				<h1><?php esc_html_e( 'Tools & Settings', 'tfe-the-field-engine' ); ?></h1>
			</div>
			<hr class="wp-header-end" />

			<?php self::notices(); ?>

			<div class="fieldengine-ct-grid">
				<div class="fieldengine-ct-card">
					<div class="fieldengine-ct-card__head"><span class="fieldengine-i fieldengine-i--download" aria-hidden="true"></span><h2><?php esc_html_e( 'Export Field Groups', 'tfe-the-field-engine' ); ?></h2></div>
					<div class="fieldengine-ct-card__body">
						<?php if ( ! $groups ) : ?>
							<p class="fieldengine-ct-field__help fieldengine-ct-pad"><?php esc_html_e( 'There are no field groups to export yet.', 'tfe-the-field-engine' ); ?></p>
						<?php else : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="fieldengine_export" />
								<?php wp_nonce_field( 'fieldengine_export' ); ?>
								<div class="fieldengine-ct-field">
									<span class="fieldengine-ct-field__label"><?php esc_html_e( 'Select field groups', 'tfe-the-field-engine' ); ?></span>
									<div class="fieldengine-ct-checks">
										<?php foreach ( $groups as $group ) : ?>
											<label class="fieldengine-ct-chip"><input type="checkbox" name="groups[]" value="<?php echo esc_attr( $group->ID ); ?>" checked /><span><?php echo esc_html( '' !== $group->post_title ? $group->post_title : __( '(no title)', 'tfe-the-field-engine' ) ); ?></span></label>
										<?php endforeach; ?>
									</div>
								</div>
								<div class="fieldengine-ct-field fieldengine-ct-actions-row">
									<button type="submit" name="format" value="json" class="fieldengine-ct-btn fieldengine-ct-btn--primary"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--download" aria-hidden="true"></span><?php esc_html_e( 'Export as JSON', 'tfe-the-field-engine' ); ?></button>
									<button type="submit" name="format" value="php" class="fieldengine-ct-btn"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--type-code" aria-hidden="true"></span><?php esc_html_e( 'Generate PHP', 'tfe-the-field-engine' ); ?></button>
									<p class="fieldengine-ct-field__help"><?php esc_html_e( 'JSON can be imported on another site. PHP registers the groups from code with fieldengine_add_local_group(): faster, version-controlled, and not editable in the admin.', 'tfe-the-field-engine' ); ?></p>
								</div>
							</form>
						<?php endif; ?>
					</div>
				</div>

				<div class="fieldengine-ct-card">
					<div class="fieldengine-ct-card__head"><span class="fieldengine-i fieldengine-i--upload" aria-hidden="true"></span><h2><?php esc_html_e( 'Import Field Groups', 'tfe-the-field-engine' ); ?></h2></div>
					<div class="fieldengine-ct-card__body">
						<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="fieldengine_import" />
							<?php wp_nonce_field( 'fieldengine_import' ); ?>
							<div class="fieldengine-ct-field">
								<label class="fieldengine-ct-field__label" for="fieldengine-import-file"><?php esc_html_e( 'Select a JSON file', 'tfe-the-field-engine' ); ?></label>
								<label class="fieldengine-ct-drop" for="fieldengine-import-file">
									<span class="fieldengine-i fieldengine-i--lg fieldengine-i--upload" aria-hidden="true"></span>
									<span class="fieldengine-ct-drop__text"><?php esc_html_e( 'Choose a file exported from this plugin', 'tfe-the-field-engine' ); ?></span>
									<input type="file" id="fieldengine-import-file" name="fieldengine_import" accept=".json,application/json" required />
								</label>
								<p class="fieldengine-ct-field__help"><?php esc_html_e( 'New groups are created. A group whose key already exists is skipped unless you tick the box below.', 'tfe-the-field-engine' ); ?></p>
									<label class="fieldengine-ct-check"><input type="checkbox" name="fieldengine_overwrite" value="1" /> <?php esc_html_e( 'Replace existing groups that have the same key', 'tfe-the-field-engine' ); ?></label>
							</div>
							<div class="fieldengine-ct-field fieldengine-ct-actions-row">
								<button type="submit" class="fieldengine-ct-btn fieldengine-ct-btn--primary"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--upload" aria-hidden="true"></span><?php esc_html_e( 'Import JSON', 'tfe-the-field-engine' ); ?></button>
							</div>
						</form>
					</div>
				</div>
			</div>

			<div class="fieldengine-ct-card">
				<div class="fieldengine-ct-card__head"><span class="fieldengine-i fieldengine-i--sync" aria-hidden="true"></span><h2><?php esc_html_e( 'Local JSON', 'tfe-the-field-engine' ); ?></h2></div>
				<div class="fieldengine-ct-card__body">
					<?php $json_path = FIELDENGINE_Local_JSON::path(); ?>
					<?php if ( '' === $json_path ) : ?>
						<div class="fieldengine-ct-field">
							<span class="fieldengine-status"><?php esc_html_e( 'No files yet', 'tfe-the-field-engine' ); ?></span>
							<p class="fieldengine-ct-field__help"><?php esc_html_e( 'Every field group you save is also written as a JSON file to wp-content/uploads/tfe-the-field-engine/json, so you can copy groups to other sites and sync them there.', 'tfe-the-field-engine' ); ?></p>
						</div>
					<?php else : ?>
						<div class="fieldengine-ct-field">
							<span class="fieldengine-status fieldengine-status--on"><?php esc_html_e( 'On', 'tfe-the-field-engine' ); ?></span>
							<?php esc_html_e( 'Saving to', 'tfe-the-field-engine' ); ?> <code><?php echo esc_html( $json_path ); ?></code>
							<?php if ( ! wp_is_writable( $json_path ) ) : ?>
								<strong class="fieldengine-ct-warn"><?php esc_html_e( '(not writable)', 'tfe-the-field-engine' ); ?></strong>
							<?php endif; ?>
						</div>
						<?php $pending = FIELDENGINE_Local_JSON::pending(); ?>
						<?php if ( ! $pending ) : ?>
							<div class="fieldengine-ct-field"><p class="fieldengine-ct-field__help"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--check" aria-hidden="true"></span> <?php esc_html_e( 'Everything is in sync.', 'tfe-the-field-engine' ); ?></p></div>
						<?php else : ?>
							<div class="fieldengine-ct-field">
								<table class="fieldengine-ct-table fieldengine-ct-table--inner">
									<thead><tr><th><?php esc_html_e( 'Field group', 'tfe-the-field-engine' ); ?></th><th><?php esc_html_e( 'Status', 'tfe-the-field-engine' ); ?></th><th></th></tr></thead>
									<tbody>
									<?php foreach ( $pending as $item ) : ?>
										<tr>
											<td><strong><?php echo esc_html( $item['title'] ); ?></strong> <code><?php echo esc_html( $item['key'] ); ?></code></td>
											<td><span class="fieldengine-status"><?php echo 'new' === $item['status'] ? esc_html__( 'New in JSON', 'tfe-the-field-engine' ) : esc_html__( 'JSON is newer', 'tfe-the-field-engine' ); ?></span></td>
											<td class="num">
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
													<input type="hidden" name="action" value="fieldengine_json_sync" />
													<input type="hidden" name="key" value="<?php echo esc_attr( $item['key'] ); ?>" />
													<?php wp_nonce_field( 'fieldengine_json_sync' ); ?>
													<button type="submit" class="fieldengine-ct-btn fieldengine-ct-btn--sm"><?php esc_html_e( 'Sync', 'tfe-the-field-engine' ); ?></button>
												</form>
											</td>
										</tr>
									<?php endforeach; ?>
									</tbody>
								</table>
							</div>
							<div class="fieldengine-ct-field fieldengine-ct-actions-row">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="fieldengine_json_sync" />
									<?php wp_nonce_field( 'fieldengine_json_sync' ); ?>
									<button type="submit" class="fieldengine-ct-btn fieldengine-ct-btn--primary"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--sync" aria-hidden="true"></span><?php esc_html_e( 'Sync all', 'tfe-the-field-engine' ); ?></button>
								</form>
							</div>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			</div>

			<div class="fieldengine-ct-card">
				<div class="fieldengine-ct-card__head"><span class="fieldengine-i fieldengine-i--settings" aria-hidden="true"></span><h2><?php esc_html_e( 'Settings', 'tfe-the-field-engine' ); ?></h2></div>
				<div class="fieldengine-ct-card__body">
					<form method="post" action="options.php">
						<?php settings_fields( 'fieldengine_settings_group' ); ?>
						<div class="fieldengine-ct-field">
							<label class="fieldengine-ct-field__label" for="fieldengine-maps-key"><?php esc_html_e( 'Google Maps API Key', 'tfe-the-field-engine' ); ?></label>
							<input type="text" id="fieldengine-maps-key" class="code" name="<?php echo esc_attr( self::SETTINGS_OPTION ); ?>[maps_api_key]" value="<?php echo esc_attr( isset( $settings['maps_api_key'] ) ? $settings['maps_api_key'] : '' ); ?>" autocomplete="off" />
							<p class="fieldengine-ct-field__help"><?php esc_html_e( 'Required by the Google Map field type.', 'tfe-the-field-engine' ); ?></p>
						</div>
						<div class="fieldengine-ct-field fieldengine-ct-actions-row">
							<button type="submit" class="fieldengine-ct-btn fieldengine-ct-btn--primary"><?php esc_html_e( 'Save Settings', 'tfe-the-field-engine' ); ?></button>
						</div>
					</form>
				</div>
			</div>

			<?php self::render_about(); ?>
		</div>
		<?php
	}

	/** About: version, author, and credit to the libraries the plugin is built on. */
	private static function render_about() {
		$libs   = array(
			array( 'Vue', '3.5.13', 'https://vuejs.org/', 'MIT', __( 'Powers the field group builder.', 'tfe-the-field-engine' ) ),
			array( 'SortableJS', '1.15.7', 'https://sortablejs.github.io/Sortable/', 'MIT', __( 'Drag-and-drop ordering of fields.', 'tfe-the-field-engine' ) ),
		);
		?>
		<div class="fieldengine-ct-card fieldengine-about">
			<div class="fieldengine-ct-card__head"><span class="fieldengine-i fieldengine-i--info" aria-hidden="true"></span><h2><?php esc_html_e( 'About', 'tfe-the-field-engine' ); ?></h2></div>
			<div class="fieldengine-ct-card__body">
				<div class="fieldengine-ct-field fieldengine-about__intro">
					<img class="fieldengine-about__logo" src="<?php echo esc_url( FIELDENGINE_URL . 'assets/img/logo.png' ); ?>" alt="" />
					<div>
						<strong class="fieldengine-about__name"><?php esc_html_e( 'The Field Engine', 'tfe-the-field-engine' ); ?> <span class="fieldengine-status"><?php echo esc_html( sprintf( /* translators: %s: version number */ __( 'Version %s', 'tfe-the-field-engine' ), FIELDENGINE_VERSION ) ); ?></span></strong>
						<p class="fieldengine-ct-field__help"><?php esc_html_e( 'Build custom fields, options pages, post types and taxonomies visually.', 'tfe-the-field-engine' ); ?></p>
					</div>
				</div>
				<div class="fieldengine-ct-field">
					<span class="fieldengine-ct-field__label"><?php esc_html_e( 'Open source credits', 'tfe-the-field-engine' ); ?></span>
					<ul class="fieldengine-about__libs">
						<?php foreach ( $libs as $lib ) : ?>
							<li>
								<a href="<?php echo esc_url( $lib[2] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $lib[0] ); ?></a>
								<?php if ( '' !== $lib[1] ) : ?><span class="fieldengine-ct-muted"><?php echo esc_html( $lib[1] ); ?></span><?php endif; ?>
								<span class="fieldengine-ct-tag"><?php echo esc_html( $lib[3] ); ?></span>
								<span class="fieldengine-ct-field__help"><?php echo esc_html( $lib[4] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="fieldengine-ct-field__help"><?php esc_html_e( 'Licence details are in readme.txt.', 'tfe-the-field-engine' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}

	private static function notices() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only status flags.
		if ( isset( $_GET['fieldengine_imported'] ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of field groups */
						_n( 'Imported %d field group.', 'Imported %d field groups.', absint( $_GET['fieldengine_imported'] ), 'tfe-the-field-engine' ),
						absint( $_GET['fieldengine_imported'] )
					)
				)
			);
		}
		if ( ! empty( $_GET['fieldengine_skipped'] ) ) {
			printf(
				'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of field groups */
						_n( 'Skipped %d field group because one with the same key already exists. Tick "Replace existing groups" to update it.', 'Skipped %d field groups because ones with the same key already exist. Tick "Replace existing groups" to update them.', absint( $_GET['fieldengine_skipped'] ), 'tfe-the-field-engine' ),
						absint( $_GET['fieldengine_skipped'] )
					)
				)
			);
		}
		if ( isset( $_GET['fieldengine_synced'] ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of field groups */
						_n( 'Synced %d field group from JSON.', 'Synced %d field groups from JSON.', absint( $_GET['fieldengine_synced'] ), 'tfe-the-field-engine' ),
						absint( $_GET['fieldengine_synced'] )
					)
				)
			);
		}
		if ( isset( $_GET['fieldengine_error'] ) ) {
			printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( sanitize_text_field( wp_unslash( $_GET['fieldengine_error'] ) ) ) );
		}
		// phpcs:enable
	}

	/* ------------------------------------------------------------------ export */

	public static function export() {
		check_admin_referer( 'fieldengine_export' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to export field groups.', 'tfe-the-field-engine' ), '', array( 'response' => 403 ) );
		}

		$ids = isset( $_POST['groups'] ) ? array_map( 'absint', (array) $_POST['groups'] ) : array();
		$out = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || FIELDENGINE_POST_TYPE !== $post->post_type ) {
				continue;
			}
			$config          = FIELDENGINE_Registry::get_config( $id );
			$config['title'] = $post->post_title;
			$out[]           = $config;
		}

		if ( isset( $_POST['format'] ) && 'php' === $_POST['format'] ) {
			self::export_php( $out );
		}

		$payload = array(
			'plugin'   => 'tfe-the-field-engine',
			'version'  => FIELDENGINE_VERSION,
			'exported' => gmdate( 'c' ),
			'groups'   => $out,
		);

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="tfe-the-field-engine-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Download the groups as PHP that registers them from code with fieldengine_add_local_group().
	 * Groups registered this way load without a database query and cannot be edited in the admin.
	 */
	private static function export_php( array $groups ) {
		$code  = "<?php\n";
		$code .= '// Field groups exported from The Field Engine on ' . gmdate( 'Y-m-d H:i' ) . " UTC.\n";
		$code .= "// Paste into your theme's functions.php or a plugin. A group saved in the admin with the same key takes precedence.\n\n";
		$code .= "if ( function_exists( 'fieldengine_add_local_group' ) ) {\n";
		foreach ( $groups as $group ) {
			$export = var_export( $group, true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
			$export = preg_replace( '/=>\s*\n\s*array \(/', '=> array(', $export );
			$export = str_replace( 'array (', 'array(', $export );
			$code  .= "\tfieldengine_add_local_group(\n\t\t" . str_replace( "\n", "\n\t\t", $export ) . "\n\t);\n";
		}
		$code .= "}\n";

		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="tfe-the-field-engine-' . gmdate( 'Y-m-d' ) . '.php"' );
		echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a code download, not HTML.
		exit;
	}

	/* ------------------------------------------------------------------ import */

	public static function import() {
		check_admin_referer( 'fieldengine_import' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to import field groups.', 'tfe-the-field-engine' ), '', array( 'response' => 403 ) );
		}

		$back = admin_url( 'edit.php?post_type=' . FIELDENGINE_POST_TYPE . '&page=' . self::PAGE_SLUG );

		if ( empty( $_FILES['fieldengine_import']['tmp_name'] ) || ! is_uploaded_file( $_FILES['fieldengine_import']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_safe_redirect( add_query_arg( 'fieldengine_error', rawurlencode( __( 'No file was uploaded.', 'tfe-the-field-engine' ) ), $back ) );
			exit;
		}
		if ( isset( $_FILES['fieldengine_import']['size'] ) && (int) $_FILES['fieldengine_import']['size'] > self::MAX_IMPORT_SIZE ) {
			wp_safe_redirect( add_query_arg( 'fieldengine_error', rawurlencode( __( 'The file is too large.', 'tfe-the-field-engine' ) ), $back ) );
			exit;
		}

		$data = json_decode( (string) file_get_contents( $_FILES['fieldengine_import']['tmp_name'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.Security.ValidatedSanitizedInput
		if ( ! is_array( $data ) || empty( $data['groups'] ) || ! is_array( $data['groups'] ) ) {
			wp_safe_redirect( add_query_arg( 'fieldengine_error', rawurlencode( __( 'That file does not look like a Field Engine export.', 'tfe-the-field-engine' ) ), $back ) );
			exit;
		}

		$overwrite = ! empty( $_POST['fieldengine_overwrite'] );
		$count     = 0;
		$skipped   = 0;
		foreach ( $data['groups'] as $raw ) {
			if ( ! $overwrite && is_array( $raw ) && ! empty( $raw['key'] ) && self::find_by_key( FIELDENGINE_Sanitizer::slug( $raw['key'] ) ) ) {
				++$skipped;
				continue;
			}
			if ( self::upsert( $raw ) ) {
				++$count;
			}
		}

		FIELDENGINE_Registry::rebuild();
		wp_safe_redirect( add_query_arg( array( 'fieldengine_imported' => $count, 'fieldengine_skipped' => $skipped ), $back ) );
		exit;
	}

	/**
	 * Create a group from a raw config, or update the one with the same key.
	 *
	 * @return int Post ID, 0 on failure.
	 */
	public static function upsert( $raw ) {
		if ( ! is_array( $raw ) ) {
			return 0;
		}
		$title  = isset( $raw['title'] ) ? sanitize_text_field( $raw['title'] ) : __( 'Imported field group', 'tfe-the-field-engine' );
		$config = FIELDENGINE_Sanitizer::group( $raw );

		$post_id = self::find_by_key( $config['key'] );
		if ( $post_id ) {
			$update = array(
				'ID'         => $post_id,
				'post_title' => $title,
			);
			// A draft group would stay switched off after an import, so publish it; private ones keep their status.
			if ( in_array( get_post_status( $post_id ), array( 'draft', 'pending', 'auto-draft' ), true ) ) {
				$update['post_status'] = 'publish';
			}
			wp_update_post( $update );
		} else {
			$created = true;
			$post_id = wp_insert_post(
				array(
					'post_type'   => FIELDENGINE_POST_TYPE,
					'post_status' => 'publish',
					'post_title'  => $title,
				)
			);
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				return 0;
			}
		}

		if ( false === FIELDENGINE_Registry::save_config( $post_id, $config ) ) {
			if ( ! empty( $created ) ) {
				wp_delete_post( $post_id, true );
			}
			return 0;
		}
		return (int) $post_id;
	}

	public static function find_by_key( $key ) {
		$posts = get_posts(
			array(
				'post_type'   => FIELDENGINE_POST_TYPE,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		foreach ( $posts as $id ) {
			$json = get_post_meta( $id, FIELDENGINE_Registry::META_KEY, true );
			$data = is_string( $json ) ? json_decode( $json, true ) : null;
			if ( is_array( $data ) && isset( $data['key'] ) && $data['key'] === $key ) {
				return (int) $id;
			}
		}
		return 0;
	}
}
