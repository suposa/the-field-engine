<?php
/**
 * "Tools & Settings" page: Google Maps key, JSON export and import of field groups.
 */

defined( 'ABSPATH' ) || exit;

class CFB_Tools {

	const SETTINGS_OPTION = 'cfb_settings';
	const PAGE_SLUG       = 'cfb-tools';
	const MAX_IMPORT_SIZE = 2097152; // 2 MB.

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_cfb_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_cfb_import', array( __CLASS__, 'import' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . CFB_POST_TYPE,
			__( 'Tools & Settings', 'visual-custom-fields' ),
			__( 'Tools & Settings', 'visual-custom-fields' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render' )
		);
	}

	public static function enqueue( $hook ) {
		if ( false !== strpos( (string) $hook, self::PAGE_SLUG ) ) {
			wp_enqueue_style( 'cfb-admin', CFB_URL . 'assets/css/admin.css', array( 'cfb-icons' ), CFB_VERSION . '.' . filemtime( CFB_DIR . 'assets/css/admin.css' ) );		}
	}

	public static function register_settings() {
		register_setting(
			'cfb_settings_group',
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
				'post_type'   => CFB_POST_TYPE,
				'post_status' => array( 'publish', 'draft' ),
				'numberposts' => -1,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
		?>
		<div class="wrap cfb-ct cfb-tools">
			<div class="cfb-ct-head">
				<h1><?php esc_html_e( 'Tools & Settings', 'visual-custom-fields' ); ?></h1>
			</div>
			<hr class="wp-header-end" />

			<?php self::notices(); ?>

			<div class="cfb-ct-grid">
				<div class="cfb-ct-card">
					<div class="cfb-ct-card__head"><span class="cfb-i cfb-i--download" aria-hidden="true"></span><h2><?php esc_html_e( 'Export Field Groups', 'visual-custom-fields' ); ?></h2></div>
					<div class="cfb-ct-card__body">
						<?php if ( ! $groups ) : ?>
							<p class="cfb-ct-field__help cfb-ct-pad"><?php esc_html_e( 'There are no field groups to export yet.', 'visual-custom-fields' ); ?></p>
						<?php else : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="cfb_export" />
								<?php wp_nonce_field( 'cfb_export' ); ?>
								<div class="cfb-ct-field">
									<span class="cfb-ct-field__label"><?php esc_html_e( 'Select field groups', 'visual-custom-fields' ); ?></span>
									<div class="cfb-ct-checks">
										<?php foreach ( $groups as $group ) : ?>
											<label class="cfb-ct-chip"><input type="checkbox" name="groups[]" value="<?php echo esc_attr( $group->ID ); ?>" checked /><span><?php echo esc_html( '' !== $group->post_title ? $group->post_title : __( '(no title)', 'visual-custom-fields' ) ); ?></span></label>
										<?php endforeach; ?>
									</div>
								</div>
								<div class="cfb-ct-field cfb-ct-actions-row">
									<button type="submit" name="format" value="json" class="cfb-ct-btn cfb-ct-btn--primary"><span class="cfb-i cfb-i--sm cfb-i--download" aria-hidden="true"></span><?php esc_html_e( 'Export as JSON', 'visual-custom-fields' ); ?></button>
									<button type="submit" name="format" value="php" class="cfb-ct-btn"><span class="cfb-i cfb-i--sm cfb-i--type-code" aria-hidden="true"></span><?php esc_html_e( 'Generate PHP', 'visual-custom-fields' ); ?></button>
									<p class="cfb-ct-field__help"><?php esc_html_e( 'JSON can be imported on another site. PHP registers the groups from code with sfield_add_local_group(): faster, version-controlled, and not editable in the admin.', 'visual-custom-fields' ); ?></p>
								</div>
							</form>
						<?php endif; ?>
					</div>
				</div>

				<div class="cfb-ct-card">
					<div class="cfb-ct-card__head"><span class="cfb-i cfb-i--upload" aria-hidden="true"></span><h2><?php esc_html_e( 'Import Field Groups', 'visual-custom-fields' ); ?></h2></div>
					<div class="cfb-ct-card__body">
						<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="cfb_import" />
							<?php wp_nonce_field( 'cfb_import' ); ?>
							<div class="cfb-ct-field">
								<label class="cfb-ct-field__label" for="cfb-import-file"><?php esc_html_e( 'Select a JSON file', 'visual-custom-fields' ); ?></label>
								<label class="cfb-ct-drop" for="cfb-import-file">
									<span class="cfb-i cfb-i--lg cfb-i--upload" aria-hidden="true"></span>
									<span class="cfb-ct-drop__text"><?php esc_html_e( 'Choose a file exported from this plugin', 'visual-custom-fields' ); ?></span>
									<input type="file" id="cfb-import-file" name="cfb_import" accept=".json,application/json" required />
								</label>
								<p class="cfb-ct-field__help"><?php esc_html_e( 'New groups are created. A group whose key already exists is skipped unless you tick the box below.', 'visual-custom-fields' ); ?></p>
									<label class="cfb-ct-check"><input type="checkbox" name="cfb_overwrite" value="1" /> <?php esc_html_e( 'Replace existing groups that have the same key', 'visual-custom-fields' ); ?></label>
							</div>
							<div class="cfb-ct-field cfb-ct-actions-row">
								<button type="submit" class="cfb-ct-btn cfb-ct-btn--primary"><span class="cfb-i cfb-i--sm cfb-i--upload" aria-hidden="true"></span><?php esc_html_e( 'Import JSON', 'visual-custom-fields' ); ?></button>
							</div>
						</form>
					</div>
				</div>
			</div>

			<div class="cfb-ct-card">
				<div class="cfb-ct-card__head"><span class="cfb-i cfb-i--sync" aria-hidden="true"></span><h2><?php esc_html_e( 'Local JSON', 'visual-custom-fields' ); ?></h2></div>
				<div class="cfb-ct-card__body">
					<?php $json_path = CFB_Local_JSON::path(); ?>
					<?php if ( '' === $json_path ) : ?>
						<div class="cfb-ct-field">
							<span class="cfb-status"><?php esc_html_e( 'Off', 'visual-custom-fields' ); ?></span>
							<p class="cfb-ct-field__help"><?php esc_html_e( 'Create a folder named cfb-json in your theme. Every field group you save is then written there as a JSON file, so you can keep groups in version control and sync them to other sites.', 'visual-custom-fields' ); ?></p>
						</div>
					<?php else : ?>
						<div class="cfb-ct-field">
							<span class="cfb-status cfb-status--on"><?php esc_html_e( 'On', 'visual-custom-fields' ); ?></span>
							<?php esc_html_e( 'Saving to', 'visual-custom-fields' ); ?> <code><?php echo esc_html( $json_path ); ?></code>
							<?php if ( ! wp_is_writable( $json_path ) ) : ?>
								<strong class="cfb-ct-warn"><?php esc_html_e( '(not writable)', 'visual-custom-fields' ); ?></strong>
							<?php endif; ?>
						</div>
						<?php $pending = CFB_Local_JSON::pending(); ?>
						<?php if ( ! $pending ) : ?>
							<div class="cfb-ct-field"><p class="cfb-ct-field__help"><span class="cfb-i cfb-i--sm cfb-i--check" aria-hidden="true"></span> <?php esc_html_e( 'Everything is in sync.', 'visual-custom-fields' ); ?></p></div>
						<?php else : ?>
							<div class="cfb-ct-field">
								<table class="cfb-ct-table cfb-ct-table--inner">
									<thead><tr><th><?php esc_html_e( 'Field group', 'visual-custom-fields' ); ?></th><th><?php esc_html_e( 'Status', 'visual-custom-fields' ); ?></th><th></th></tr></thead>
									<tbody>
									<?php foreach ( $pending as $item ) : ?>
										<tr>
											<td><strong><?php echo esc_html( $item['title'] ); ?></strong> <code><?php echo esc_html( $item['key'] ); ?></code></td>
											<td><span class="cfb-status"><?php echo 'new' === $item['status'] ? esc_html__( 'New in JSON', 'visual-custom-fields' ) : esc_html__( 'JSON is newer', 'visual-custom-fields' ); ?></span></td>
											<td class="num">
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
													<input type="hidden" name="action" value="cfb_json_sync" />
													<input type="hidden" name="key" value="<?php echo esc_attr( $item['key'] ); ?>" />
													<?php wp_nonce_field( 'cfb_json_sync' ); ?>
													<button type="submit" class="cfb-ct-btn cfb-ct-btn--sm"><?php esc_html_e( 'Sync', 'visual-custom-fields' ); ?></button>
												</form>
											</td>
										</tr>
									<?php endforeach; ?>
									</tbody>
								</table>
							</div>
							<div class="cfb-ct-field cfb-ct-actions-row">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="cfb_json_sync" />
									<?php wp_nonce_field( 'cfb_json_sync' ); ?>
									<button type="submit" class="cfb-ct-btn cfb-ct-btn--primary"><span class="cfb-i cfb-i--sm cfb-i--sync" aria-hidden="true"></span><?php esc_html_e( 'Sync all', 'visual-custom-fields' ); ?></button>
								</form>
							</div>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			</div>

			<div class="cfb-ct-card">
				<div class="cfb-ct-card__head"><span class="cfb-i cfb-i--settings" aria-hidden="true"></span><h2><?php esc_html_e( 'Settings', 'visual-custom-fields' ); ?></h2></div>
				<div class="cfb-ct-card__body">
					<form method="post" action="options.php">
						<?php settings_fields( 'cfb_settings_group' ); ?>
						<div class="cfb-ct-field">
							<label class="cfb-ct-field__label" for="cfb-maps-key"><?php esc_html_e( 'Google Maps API Key', 'visual-custom-fields' ); ?></label>
							<input type="text" id="cfb-maps-key" class="code" name="<?php echo esc_attr( self::SETTINGS_OPTION ); ?>[maps_api_key]" value="<?php echo esc_attr( isset( $settings['maps_api_key'] ) ? $settings['maps_api_key'] : '' ); ?>" autocomplete="off" />
							<p class="cfb-ct-field__help"><?php esc_html_e( 'Required by the Google Map field type.', 'visual-custom-fields' ); ?></p>
						</div>
						<div class="cfb-ct-field cfb-ct-actions-row">
							<button type="submit" class="cfb-ct-btn cfb-ct-btn--primary"><?php esc_html_e( 'Save Settings', 'visual-custom-fields' ); ?></button>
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
			array( 'Carbon Fields', $carbon, 'https://carbonfields.net/', __( 'GPL v2 or later', 'visual-custom-fields' ), __( 'The engine behind every field, container and options page.', 'visual-custom-fields' ) ),
			array( 'Vue', '3.5.13', 'https://vuejs.org/', 'MIT', __( 'Powers the field group builder.', 'visual-custom-fields' ) ),
			array( 'SortableJS', '1.15.6', 'https://sortablejs.github.io/Sortable/', 'MIT', __( 'Drag-and-drop ordering of fields.', 'visual-custom-fields' ) ),
		);
		?>
		<div class="cfb-ct-card cfb-about">
			<div class="cfb-ct-card__head"><span class="cfb-i cfb-i--info" aria-hidden="true"></span><h2><?php esc_html_e( 'About', 'visual-custom-fields' ); ?></h2></div>
			<div class="cfb-ct-card__body">
				<div class="cfb-ct-field cfb-about__intro">
					<img class="cfb-about__logo" src="<?php echo esc_url( CFB_URL . 'assets/img/logo.png' ); ?>" alt="" />
					<div>
						<strong class="cfb-about__name"><?php esc_html_e( 'Visual Custom Fields', 'visual-custom-fields' ); ?> <span class="cfb-status"><?php echo esc_html( sprintf( /* translators: %s: version number */ __( 'Version %s', 'visual-custom-fields' ), CFB_VERSION ) ); ?></span></strong>
						<p class="cfb-ct-field__help"><?php esc_html_e( 'Build custom fields, options pages, post types and taxonomies visually. Made by Suposa Technology.', 'visual-custom-fields' ); ?></p>
						<p class="cfb-about__powered">
							<span class="cfb-i cfb-i--sm cfb-i--blocks" aria-hidden="true"></span>
							<?php
							printf(
								/* translators: %s: link to Carbon Fields */
								esc_html__( 'Powered by %s', 'visual-custom-fields' ),
								'<a href="https://carbonfields.net/" target="_blank" rel="noopener noreferrer">Carbon Fields</a>'
							);
							?>
						</p>
					</div>
				</div>
				<div class="cfb-ct-field">
					<span class="cfb-ct-field__label"><?php esc_html_e( 'Open source credits', 'visual-custom-fields' ); ?></span>
					<ul class="cfb-about__libs">
						<?php foreach ( $libs as $lib ) : ?>
							<li>
								<a href="<?php echo esc_url( $lib[2] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $lib[0] ); ?></a>
								<?php if ( '' !== $lib[1] ) : ?><span class="cfb-ct-muted"><?php echo esc_html( $lib[1] ); ?></span><?php endif; ?>
								<span class="cfb-ct-tag"><?php echo esc_html( $lib[3] ); ?></span>
								<span class="cfb-ct-field__help"><?php echo esc_html( $lib[4] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="cfb-ct-field__help"><?php esc_html_e( 'Visual Custom Fields is an independent project and is not affiliated with the Carbon Fields project. Licence details are in readme.txt.', 'visual-custom-fields' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}

	private static function notices() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only status flags.
		if ( isset( $_GET['cfb_imported'] ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of field groups */
						_n( 'Imported %d field group.', 'Imported %d field groups.', absint( $_GET['cfb_imported'] ), 'visual-custom-fields' ),
						absint( $_GET['cfb_imported'] )
					)
				)
			);
		}
		if ( ! empty( $_GET['cfb_skipped'] ) ) {
			printf(
				'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of field groups */
						_n( 'Skipped %d field group because one with the same key already exists. Tick "Replace existing groups" to update it.', 'Skipped %d field groups because ones with the same key already exist. Tick "Replace existing groups" to update them.', absint( $_GET['cfb_skipped'] ), 'visual-custom-fields' ),
						absint( $_GET['cfb_skipped'] )
					)
				)
			);
		}
		if ( isset( $_GET['cfb_synced'] ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of field groups */
						_n( 'Synced %d field group from JSON.', 'Synced %d field groups from JSON.', absint( $_GET['cfb_synced'] ), 'visual-custom-fields' ),
						absint( $_GET['cfb_synced'] )
					)
				)
			);
		}
		if ( isset( $_GET['cfb_error'] ) ) {
			printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( sanitize_text_field( wp_unslash( $_GET['cfb_error'] ) ) ) );
		}
		// phpcs:enable
	}

	/* ------------------------------------------------------------------ export */

	public static function export() {
		check_admin_referer( 'cfb_export' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to export field groups.', 'visual-custom-fields' ), '', array( 'response' => 403 ) );
		}

		$ids = isset( $_POST['groups'] ) ? array_map( 'absint', (array) $_POST['groups'] ) : array();
		$out = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || CFB_POST_TYPE !== $post->post_type ) {
				continue;
			}
			$config          = CFB_Registry::get_config( $id );
			$config['title'] = $post->post_title;
			$out[]           = $config;
		}

		if ( isset( $_POST['format'] ) && 'php' === $_POST['format'] ) {
			self::export_php( $out );
		}

		$payload = array(
			'plugin'   => 'visual-custom-fields',
			'version'  => CFB_VERSION,
			'exported' => gmdate( 'c' ),
			'groups'   => $out,
		);

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="visual-custom-fields-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Download the groups as PHP that registers them from code with sfield_add_local_group().
	 * Groups registered this way load without a database query and cannot be edited in the admin.
	 */
	private static function export_php( array $groups ) {
		$code  = "<?php\n";
		$code .= '// Field groups exported from Visual Custom Fields on ' . gmdate( 'Y-m-d H:i' ) . " UTC.\n";
		$code .= "// Paste into your theme's functions.php or a plugin. A group saved in the admin with the same key takes precedence.\n\n";
		$code .= "if ( function_exists( 'sfield_add_local_group' ) ) {\n";
		foreach ( $groups as $group ) {
			$export = var_export( $group, true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
			$export = preg_replace( '/=>\s*\n\s*array \(/', '=> array(', $export );
			$export = str_replace( 'array (', 'array(', $export );
			$code  .= "\tsfield_add_local_group(\n\t\t" . str_replace( "\n", "\n\t\t", $export ) . "\n\t);\n";
		}
		$code .= "}\n";

		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="visual-custom-fields-' . gmdate( 'Y-m-d' ) . '.php"' );
		echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a code download, not HTML.
		exit;
	}

	/* ------------------------------------------------------------------ import */

	public static function import() {
		check_admin_referer( 'cfb_import' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to import field groups.', 'visual-custom-fields' ), '', array( 'response' => 403 ) );
		}

		$back = admin_url( 'edit.php?post_type=' . CFB_POST_TYPE . '&page=' . self::PAGE_SLUG );

		if ( empty( $_FILES['cfb_import']['tmp_name'] ) || ! is_uploaded_file( $_FILES['cfb_import']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_safe_redirect( add_query_arg( 'cfb_error', rawurlencode( __( 'No file was uploaded.', 'visual-custom-fields' ) ), $back ) );
			exit;
		}
		if ( isset( $_FILES['cfb_import']['size'] ) && (int) $_FILES['cfb_import']['size'] > self::MAX_IMPORT_SIZE ) {
			wp_safe_redirect( add_query_arg( 'cfb_error', rawurlencode( __( 'The file is too large.', 'visual-custom-fields' ) ), $back ) );
			exit;
		}

		$data = json_decode( (string) file_get_contents( $_FILES['cfb_import']['tmp_name'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.Security.ValidatedSanitizedInput
		if ( ! is_array( $data ) || empty( $data['groups'] ) || ! is_array( $data['groups'] ) ) {
			wp_safe_redirect( add_query_arg( 'cfb_error', rawurlencode( __( 'That file does not look like a Visual Custom Fields export.', 'visual-custom-fields' ) ), $back ) );
			exit;
		}

		$overwrite = ! empty( $_POST['cfb_overwrite'] );
		$count     = 0;
		$skipped   = 0;
		foreach ( $data['groups'] as $raw ) {
			if ( ! $overwrite && is_array( $raw ) && ! empty( $raw['key'] ) && self::find_by_key( CFB_Sanitizer::slug( $raw['key'] ) ) ) {
				++$skipped;
				continue;
			}
			if ( self::upsert( $raw ) ) {
				++$count;
			}
		}

		CFB_Registry::rebuild();
		wp_safe_redirect( add_query_arg( array( 'cfb_imported' => $count, 'cfb_skipped' => $skipped ), $back ) );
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
		$title  = isset( $raw['title'] ) ? sanitize_text_field( $raw['title'] ) : __( 'Imported field group', 'visual-custom-fields' );
		$config = CFB_Sanitizer::group( $raw );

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
					'post_type'   => CFB_POST_TYPE,
					'post_status' => 'publish',
					'post_title'  => $title,
				)
			);
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				return 0;
			}
		}

		if ( false === CFB_Registry::save_config( $post_id, $config ) ) {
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
				'post_type'   => CFB_POST_TYPE,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		foreach ( $posts as $id ) {
			$json = get_post_meta( $id, CFB_Registry::META_KEY, true );
			$data = is_string( $json ) ? json_decode( $json, true ) : null;
			if ( is_array( $data ) && isset( $data['key'] ) && $data['key'] === $key ) {
				return (int) $id;
			}
		}
		return 0;
	}
}
