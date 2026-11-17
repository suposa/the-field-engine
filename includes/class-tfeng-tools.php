<?php
/**
 * "Tools & Settings" page: Google Maps key, JSON export and import of field groups.
 */

defined( 'ABSPATH' ) || exit;

class TFENG_Tools {

	const SETTINGS_OPTION = 'tfeng_settings';
	const PAGE_SLUG       = 'tfeng-tools';
	const MAX_IMPORT_SIZE = 2097152; // 2 MB.

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_tfeng_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_tfeng_import', array( __CLASS__, 'import' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . TFENG_POST_TYPE,
			__( 'Tools & Settings', 'field-engine' ),
			__( 'Tools & Settings', 'field-engine' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render' )
		);
	}

	public static function enqueue( $hook ) {
		if ( false !== strpos( (string) $hook, self::PAGE_SLUG ) ) {
			wp_enqueue_style( 'tfeng-admin', TFENG_URL . 'assets/css/admin.css', array( 'tfeng-icons' ), TFENG_VERSION . '.' . filemtime( TFENG_DIR . 'assets/css/admin.css' ) );
		}
	}

	public static function register_settings() {
		register_setting(
			'tfeng_settings_group',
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
				'post_type'   => TFENG_POST_TYPE,
				'post_status' => array( 'publish', 'draft' ),
				'numberposts' => -1,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
		?>
		<div class="wrap tfeng-ct tfeng-tools">
			<div class="tfeng-ct-head">
				<h1><?php esc_html_e( 'Tools & Settings', 'field-engine' ); ?></h1>
			</div>
			<hr class="wp-header-end" />

			<?php self::notices(); ?>

			<div class="tfeng-ct-grid">
				<div class="tfeng-ct-card">
					<div class="tfeng-ct-card__head"><span class="tfeng-i tfeng-i--download" aria-hidden="true"></span><h2><?php esc_html_e( 'Export Field Groups', 'field-engine' ); ?></h2></div>
					<div class="tfeng-ct-card__body">
						<?php if ( ! $groups ) : ?>
							<p class="tfeng-ct-field__help tfeng-ct-pad"><?php esc_html_e( 'There are no field groups to export yet.', 'field-engine' ); ?></p>
						<?php else : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="tfeng_export" />
								<?php wp_nonce_field( 'tfeng_export' ); ?>
								<div class="tfeng-ct-field">
									<span class="tfeng-ct-field__label"><?php esc_html_e( 'Select field groups', 'field-engine' ); ?></span>
									<div class="tfeng-ct-checks">
										<?php foreach ( $groups as $group ) : ?>
											<label class="tfeng-ct-chip"><input type="checkbox" name="groups[]" value="<?php echo esc_attr( $group->ID ); ?>" checked /><span><?php echo esc_html( '' !== $group->post_title ? $group->post_title : __( '(no title)', 'field-engine' ) ); ?></span></label>
										<?php endforeach; ?>
									</div>
								</div>
								<div class="tfeng-ct-field tfeng-ct-actions-row">
									<button type="submit" name="format" value="json" class="tfeng-ct-btn tfeng-ct-btn--primary"><span class="tfeng-i tfeng-i--sm tfeng-i--download" aria-hidden="true"></span><?php esc_html_e( 'Export as JSON', 'field-engine' ); ?></button>
									<button type="submit" name="format" value="php" class="tfeng-ct-btn"><span class="tfeng-i tfeng-i--sm tfeng-i--type-code" aria-hidden="true"></span><?php esc_html_e( 'Generate PHP', 'field-engine' ); ?></button>
									<p class="tfeng-ct-field__help"><?php esc_html_e( 'JSON can be imported on another site. PHP registers the groups from code with tfeng_add_local_group(): faster, version-controlled, and not editable in the admin.', 'field-engine' ); ?></p>
								</div>
							</form>
						<?php endif; ?>
					</div>
				</div>

				<div class="tfeng-ct-card">
					<div class="tfeng-ct-card__head"><span class="tfeng-i tfeng-i--upload" aria-hidden="true"></span><h2><?php esc_html_e( 'Import Field Groups', 'field-engine' ); ?></h2></div>
					<div class="tfeng-ct-card__body">
						<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="tfeng_import" />
							<?php wp_nonce_field( 'tfeng_import' ); ?>
							<div class="tfeng-ct-field">
								<label class="tfeng-ct-field__label" for="tfeng-import-file"><?php esc_html_e( 'Select a JSON file', 'field-engine' ); ?></label>
								<label class="tfeng-ct-drop" for="tfeng-import-file">
									<span class="tfeng-i tfeng-i--lg tfeng-i--upload" aria-hidden="true"></span>
									<span class="tfeng-ct-drop__text"><?php esc_html_e( 'Choose a file exported from this plugin', 'field-engine' ); ?></span>
									<input type="file" id="tfeng-import-file" name="tfeng_import" accept=".json,application/json" required />
								</label>
								<p class="tfeng-ct-field__help"><?php esc_html_e( 'New groups are created. A group whose key already exists is skipped unless you tick the box below.', 'field-engine' ); ?></p>
									<label class="tfeng-ct-check"><input type="checkbox" name="tfeng_overwrite" value="1" /> <?php esc_html_e( 'Replace existing groups that have the same key', 'field-engine' ); ?></label>
							</div>
							<div class="tfeng-ct-field tfeng-ct-actions-row">
								<button type="submit" class="tfeng-ct-btn tfeng-ct-btn--primary"><span class="tfeng-i tfeng-i--sm tfeng-i--upload" aria-hidden="true"></span><?php esc_html_e( 'Import JSON', 'field-engine' ); ?></button>
							</div>
						</form>
					</div>
				</div>
			</div>

			<div class="tfeng-ct-card">
				<div class="tfeng-ct-card__head"><span class="tfeng-i tfeng-i--sync" aria-hidden="true"></span><h2><?php esc_html_e( 'Local JSON', 'field-engine' ); ?></h2></div>
				<div class="tfeng-ct-card__body">
					<?php $json_path = TFENG_Local_JSON::path(); ?>
					<?php if ( '' === $json_path ) : ?>
						<div class="tfeng-ct-field">
							<span class="tfeng-status"><?php esc_html_e( 'No files yet', 'field-engine' ); ?></span>
							<p class="tfeng-ct-field__help"><?php esc_html_e( 'Every field group you save is also written as a JSON file to wp-content/uploads/field-engine/json, so you can copy groups to other sites and sync them there.', 'field-engine' ); ?></p>
						</div>
					<?php else : ?>
						<div class="tfeng-ct-field">
							<span class="tfeng-status tfeng-status--on"><?php esc_html_e( 'On', 'field-engine' ); ?></span>
							<?php esc_html_e( 'Saving to', 'field-engine' ); ?> <code><?php echo esc_html( $json_path ); ?></code>
							<?php if ( ! wp_is_writable( $json_path ) ) : ?>
								<strong class="tfeng-ct-warn"><?php esc_html_e( '(not writable)', 'field-engine' ); ?></strong>
							<?php endif; ?>
						</div>
						<?php $pending = TFENG_Local_JSON::pending(); ?>
						<?php if ( ! $pending ) : ?>
							<div class="tfeng-ct-field"><p class="tfeng-ct-field__help"><span class="tfeng-i tfeng-i--sm tfeng-i--check" aria-hidden="true"></span> <?php esc_html_e( 'Everything is in sync.', 'field-engine' ); ?></p></div>
						<?php else : ?>
							<div class="tfeng-ct-field">
								<table class="tfeng-ct-table tfeng-ct-table--inner">
									<thead><tr><th><?php esc_html_e( 'Field group', 'field-engine' ); ?></th><th><?php esc_html_e( 'Status', 'field-engine' ); ?></th><th></th></tr></thead>
									<tbody>
									<?php foreach ( $pending as $item ) : ?>
										<tr>
											<td><strong><?php echo esc_html( $item['title'] ); ?></strong> <code><?php echo esc_html( $item['key'] ); ?></code></td>
											<td><span class="tfeng-status"><?php echo 'new' === $item['status'] ? esc_html__( 'New in JSON', 'field-engine' ) : esc_html__( 'JSON is newer', 'field-engine' ); ?></span></td>
											<td class="num">
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
													<input type="hidden" name="action" value="tfeng_json_sync" />
													<input type="hidden" name="key" value="<?php echo esc_attr( $item['key'] ); ?>" />
													<?php wp_nonce_field( 'tfeng_json_sync' ); ?>
													<button type="submit" class="tfeng-ct-btn tfeng-ct-btn--sm"><?php esc_html_e( 'Sync', 'field-engine' ); ?></button>
												</form>
											</td>
										</tr>
									<?php endforeach; ?>
									</tbody>
								</table>
							</div>
							<div class="tfeng-ct-field tfeng-ct-actions-row">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="tfeng_json_sync" />
									<?php wp_nonce_field( 'tfeng_json_sync' ); ?>
									<button type="submit" class="tfeng-ct-btn tfeng-ct-btn--primary"><span class="tfeng-i tfeng-i--sm tfeng-i--sync" aria-hidden="true"></span><?php esc_html_e( 'Sync all', 'field-engine' ); ?></button>
								</form>
							</div>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			</div>

			<div class="tfeng-ct-card">
				<div class="tfeng-ct-card__head"><span class="tfeng-i tfeng-i--settings" aria-hidden="true"></span><h2><?php esc_html_e( 'Settings', 'field-engine' ); ?></h2></div>
				<div class="tfeng-ct-card__body">
					<form method="post" action="options.php">
						<?php settings_fields( 'tfeng_settings_group' ); ?>
						<div class="tfeng-ct-field">
							<label class="tfeng-ct-field__label" for="tfeng-maps-key"><?php esc_html_e( 'Google Maps API Key', 'field-engine' ); ?></label>
							<input type="text" id="tfeng-maps-key" class="code" name="<?php echo esc_attr( self::SETTINGS_OPTION ); ?>[maps_api_key]" value="<?php echo esc_attr( isset( $settings['maps_api_key'] ) ? $settings['maps_api_key'] : '' ); ?>" autocomplete="off" />
							<p class="tfeng-ct-field__help"><?php esc_html_e( 'Required by the Google Map field type.', 'field-engine' ); ?></p>
						</div>
						<div class="tfeng-ct-field tfeng-ct-actions-row">
							<button type="submit" class="tfeng-ct-btn tfeng-ct-btn--primary"><?php esc_html_e( 'Save Settings', 'field-engine' ); ?></button>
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
		$carbon = defined( 'Carbon_Fields\VERSION' ) ? constant( 'Carbon_Fields\VERSION' ) : '';
		$libs   = array(
			array( 'Carbon Fields', $carbon, 'https://carbonfields.net/', __( 'GPL v2 or later', 'field-engine' ), __( 'The engine behind every field, container and options page.', 'field-engine' ) ),
			array( 'Vue', '3.5.13', 'https://vuejs.org/', 'MIT', __( 'Powers the field group builder.', 'field-engine' ) ),
			array( 'SortableJS', '1.15.7', 'https://sortablejs.github.io/Sortable/', 'MIT', __( 'Drag-and-drop ordering of fields.', 'field-engine' ) ),
		);
		?>
		<div class="tfeng-ct-card tfeng-about">
			<div class="tfeng-ct-card__head"><span class="tfeng-i tfeng-i--info" aria-hidden="true"></span><h2><?php esc_html_e( 'About', 'field-engine' ); ?></h2></div>
			<div class="tfeng-ct-card__body">
				<div class="tfeng-ct-field tfeng-about__intro">
					<img class="tfeng-about__logo" src="<?php echo esc_url( TFENG_URL . 'assets/img/logo.png' ); ?>" alt="" />
					<div>
						<strong class="tfeng-about__name"><?php esc_html_e( 'The Field Engine', 'field-engine' ); ?> <span class="tfeng-status"><?php echo esc_html( sprintf( /* translators: %s: version number */ __( 'Version %s', 'field-engine' ), TFENG_VERSION ) ); ?></span></strong>
						<p class="tfeng-ct-field__help"><?php esc_html_e( 'Build custom fields, options pages, post types and taxonomies visually.', 'field-engine' ); ?></p>
						<p class="tfeng-about__powered">
							<span class="tfeng-i tfeng-i--sm tfeng-i--blocks" aria-hidden="true"></span>
							<?php
							printf(
								/* translators: %s: link to Carbon Fields */
								esc_html__( 'Powered by %s', 'field-engine' ),
								'<a href="https://carbonfields.net/" target="_blank" rel="noopener noreferrer">Carbon Fields</a>'
							);
							?>
						</p>
					</div>
				</div>
				<div class="tfeng-ct-field">
					<span class="tfeng-ct-field__label"><?php esc_html_e( 'Open source credits', 'field-engine' ); ?></span>
					<ul class="tfeng-about__libs">
						<?php foreach ( $libs as $lib ) : ?>
							<li>
								<a href="<?php echo esc_url( $lib[2] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $lib[0] ); ?></a>
								<?php if ( '' !== $lib[1] ) : ?><span class="tfeng-ct-muted"><?php echo esc_html( $lib[1] ); ?></span><?php endif; ?>
								<span class="tfeng-ct-tag"><?php echo esc_html( $lib[3] ); ?></span>
								<span class="tfeng-ct-field__help"><?php echo esc_html( $lib[4] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="tfeng-ct-field__help"><?php esc_html_e( 'The Field Engine is an independent project and is not affiliated with the Carbon Fields project. Licence details are in readme.txt.', 'field-engine' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}

	private static function notices() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only status flags.
		if ( isset( $_GET['tfeng_imported'] ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of field groups */
						_n( 'Imported %d field group.', 'Imported %d field groups.', absint( $_GET['tfeng_imported'] ), 'field-engine' ),
						absint( $_GET['tfeng_imported'] )
					)
				)
			);
		}
		if ( ! empty( $_GET['tfeng_skipped'] ) ) {
			printf(
				'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of field groups */
						_n( 'Skipped %d field group because one with the same key already exists. Tick "Replace existing groups" to update it.', 'Skipped %d field groups because ones with the same key already exist. Tick "Replace existing groups" to update them.', absint( $_GET['tfeng_skipped'] ), 'field-engine' ),
						absint( $_GET['tfeng_skipped'] )
					)
				)
			);
		}
		if ( isset( $_GET['tfeng_synced'] ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of field groups */
						_n( 'Synced %d field group from JSON.', 'Synced %d field groups from JSON.', absint( $_GET['tfeng_synced'] ), 'field-engine' ),
						absint( $_GET['tfeng_synced'] )
					)
				)
			);
		}
		if ( isset( $_GET['tfeng_error'] ) ) {
			printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( sanitize_text_field( wp_unslash( $_GET['tfeng_error'] ) ) ) );
		}
		// phpcs:enable
	}

	/* ------------------------------------------------------------------ export */

	public static function export() {
		check_admin_referer( 'tfeng_export' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to export field groups.', 'field-engine' ), '', array( 'response' => 403 ) );
		}

		$ids = isset( $_POST['groups'] ) ? array_map( 'absint', (array) $_POST['groups'] ) : array();
		$out = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || TFENG_POST_TYPE !== $post->post_type ) {
				continue;
			}
			$config          = TFENG_Registry::get_config( $id );
			$config['title'] = $post->post_title;
			$out[]           = $config;
		}

		if ( isset( $_POST['format'] ) && 'php' === $_POST['format'] ) {
			self::export_php( $out );
		}

		$payload = array(
			'plugin'   => 'field-engine',
			'version'  => TFENG_VERSION,
			'exported' => gmdate( 'c' ),
			'groups'   => $out,
		);

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="field-engine-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Download the groups as PHP that registers them from code with tfeng_add_local_group().
	 * Groups registered this way load without a database query and cannot be edited in the admin.
	 */
	private static function export_php( array $groups ) {
		$code  = "<?php\n";
		$code .= '// Field groups exported from The Field Engine on ' . gmdate( 'Y-m-d H:i' ) . " UTC.\n";
		$code .= "// Paste into your theme's functions.php or a plugin. A group saved in the admin with the same key takes precedence.\n\n";
		$code .= "if ( function_exists( 'tfeng_add_local_group' ) ) {\n";
		foreach ( $groups as $group ) {
			$export = var_export( $group, true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
			$export = preg_replace( '/=>\s*\n\s*array \(/', '=> array(', $export );
			$export = str_replace( 'array (', 'array(', $export );
			$code  .= "\ttfeng_add_local_group(\n\t\t" . str_replace( "\n", "\n\t\t", $export ) . "\n\t);\n";
		}
		$code .= "}\n";

		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="field-engine-' . gmdate( 'Y-m-d' ) . '.php"' );
		echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a code download, not HTML.
		exit;
	}

	/* ------------------------------------------------------------------ import */

	public static function import() {
		check_admin_referer( 'tfeng_import' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to import field groups.', 'field-engine' ), '', array( 'response' => 403 ) );
		}

		$back = admin_url( 'edit.php?post_type=' . TFENG_POST_TYPE . '&page=' . self::PAGE_SLUG );

		if ( empty( $_FILES['tfeng_import']['tmp_name'] ) || ! is_uploaded_file( $_FILES['tfeng_import']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_safe_redirect( add_query_arg( 'tfeng_error', rawurlencode( __( 'No file was uploaded.', 'field-engine' ) ), $back ) );
			exit;
		}
		if ( isset( $_FILES['tfeng_import']['size'] ) && (int) $_FILES['tfeng_import']['size'] > self::MAX_IMPORT_SIZE ) {
			wp_safe_redirect( add_query_arg( 'tfeng_error', rawurlencode( __( 'The file is too large.', 'field-engine' ) ), $back ) );
			exit;
		}

		$data = json_decode( (string) file_get_contents( $_FILES['tfeng_import']['tmp_name'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.Security.ValidatedSanitizedInput
		if ( ! is_array( $data ) || empty( $data['groups'] ) || ! is_array( $data['groups'] ) ) {
			wp_safe_redirect( add_query_arg( 'tfeng_error', rawurlencode( __( 'That file does not look like a Field Engine export.', 'field-engine' ) ), $back ) );
			exit;
		}

		$overwrite = ! empty( $_POST['tfeng_overwrite'] );
		$count     = 0;
		$skipped   = 0;
		foreach ( $data['groups'] as $raw ) {
			if ( ! $overwrite && is_array( $raw ) && ! empty( $raw['key'] ) && self::find_by_key( TFENG_Sanitizer::slug( $raw['key'] ) ) ) {
				++$skipped;
				continue;
			}
			if ( self::upsert( $raw ) ) {
				++$count;
			}
		}

		TFENG_Registry::rebuild();
		wp_safe_redirect( add_query_arg( array( 'tfeng_imported' => $count, 'tfeng_skipped' => $skipped ), $back ) );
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
		$title  = isset( $raw['title'] ) ? sanitize_text_field( $raw['title'] ) : __( 'Imported field group', 'field-engine' );
		$config = TFENG_Sanitizer::group( $raw );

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
					'post_type'   => TFENG_POST_TYPE,
					'post_status' => 'publish',
					'post_title'  => $title,
				)
			);
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				return 0;
			}
		}

		if ( false === TFENG_Registry::save_config( $post_id, $config ) ) {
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
				'post_type'   => TFENG_POST_TYPE,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		foreach ( $posts as $id ) {
			$json = get_post_meta( $id, TFENG_Registry::META_KEY, true );
			$data = is_string( $json ) ? json_decode( $json, true ) : null;
			if ( is_array( $data ) && isset( $data['key'] ) && $data['key'] === $key ) {
				return (int) $id;
			}
		}
		return 0;
	}
}
