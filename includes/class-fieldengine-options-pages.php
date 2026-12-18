<?php
/**
 * Options pages: create named pages (Header, Footer, Global ...) that field groups can attach to.
 * Every page appears as a submenu of one "Theme Options" admin menu.
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Options_Pages {

	const PAGE_SLUG  = 'fieldengine-options-pages';
	const OPTION     = 'fieldengine_options_pages';
	const TOP_SLUG   = 'fieldengine-theme-options';
	const MENU_TITLE = 'Theme Options';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'top_menu' ), 5 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_menu', array( __CLASS__, 'tidy_top_menu' ), 999 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_post_fieldengine_save_options_page', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_fieldengine_delete_options_page', array( __CLASS__, 'delete' ) );
	}

	/* ------------------------------------------------------------------ data */

	/** @return array[] Saved pages, each { slug, title, capability }. */
	public static function all() {
		$pages = get_option( self::OPTION, array() );
		$out   = array();
		foreach ( is_array( $pages ) ? $pages : array() as $page ) {
			if ( empty( $page['slug'] ) || empty( $page['title'] ) ) {
				continue;
			}
			$out[] = array(
				'slug'       => sanitize_title( $page['slug'] ),
				'title'      => (string) $page['title'],
				'capability' => ! empty( $page['capability'] ) ? (string) $page['capability'] : 'manage_options',
			);
		}
		return $out;
	}

	public static function get( $slug ) {
		foreach ( self::all() as $page ) {
			if ( $page['slug'] === $slug ) {
				return $page;
			}
		}
		return null;
	}

	/** slug => title, for the "Options Page is equal to" rule. */
	public static function choices() {
		$out = array();
		foreach ( self::all() as $page ) {
			$out[ $page['slug'] ] = $page['title'];
		}
		return $out;
	}

	/** URL of a page's screen in the admin. */
	public static function page_url( $slug ) {
		return admin_url( 'admin.php?page=' . rawurlencode( $slug . '.php' ) );
	}

	/* ------------------------------------------------------------------ menus */

	/** The single top-level menu every options page hangs under. */
	public static function top_menu() {
		if ( ! self::all() ) {
			return;
		}
		add_menu_page(
			__( 'Theme Options', 'tfe-the-field-engine' ),
			__( 'Theme Options', 'tfe-the-field-engine' ),
			'read',
			self::TOP_SLUG,
			array( __CLASS__, 'render_top' ),
			'dashicons-admin-generic',
			59
		);
	}

	/** Drop the automatic duplicate of the top-level item so the first page opens on click. */
	public static function tidy_top_menu() {
		global $submenu;
		if ( isset( $submenu[ self::TOP_SLUG ] ) && count( $submenu[ self::TOP_SLUG ] ) > 1 ) {
			remove_submenu_page( self::TOP_SLUG, self::TOP_SLUG );
		}
	}

	public static function render_top() {
		echo '<div class="wrap"><h1>' . esc_html__( 'Theme Options', 'tfe-the-field-engine' ) . '</h1><p>' . esc_html__( 'No field groups are attached to an options page yet. Add a field group whose location is Options Page.', 'tfe-the-field-engine' ) . '</p></div>';
	}

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . FIELDENGINE_POST_TYPE,
			__( 'Options Pages', 'tfe-the-field-engine' ),
			__( 'Options Pages', 'tfe-the-field-engine' ),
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

	/* ------------------------------------------------------------------ actions */

	private static function back( $notice ) {
		wp_safe_redirect( add_query_arg( 'fieldengine_notice', $notice, admin_url( 'edit.php?post_type=' . FIELDENGINE_POST_TYPE . '&page=' . self::PAGE_SLUG ) ) );
		exit;
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'tfe-the-field-engine' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'fieldengine_save_options_page' );

		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$slug  = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$cap   = isset( $_POST['capability'] ) ? FIELDENGINE_Sanitizer::capability( sanitize_text_field( wp_unslash( $_POST['capability'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$orig  = isset( $_POST['original'] ) ? sanitize_title( wp_unslash( $_POST['original'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$slug  = '' !== $orig ? $orig : ( '' !== $slug ? $slug : sanitize_title( $title ) );

		if ( '' === $title || '' === $slug ) {
			self::back( 'invalid' );
		}

		$pages = self::all();
		$found = false;
		foreach ( $pages as $i => $page ) {
			if ( $page['slug'] === $slug ) {
				if ( '' === $orig ) {
					self::back( 'exists' );
				}
				$pages[ $i ] = array( 'slug' => $slug, 'title' => $title, 'capability' => $cap ? $cap : 'manage_options' );
				$found       = true;
			}
		}
		if ( ! $found ) {
			$pages[] = array( 'slug' => $slug, 'title' => $title, 'capability' => $cap ? $cap : 'manage_options' );
		}
		update_option( self::OPTION, array_values( $pages ), false );
		FIELDENGINE_Registry::rebuild();
		self::back( 'saved' );
	}

	public static function delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'tfe-the-field-engine' ), '', array( 'response' => 403 ) );
		}
		$slug = isset( $_GET['slug'] ) ? sanitize_title( wp_unslash( $_GET['slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		check_admin_referer( 'fieldengine_delete_options_page_' . $slug );

		$pages = array();
		foreach ( self::all() as $page ) {
			if ( $page['slug'] !== $slug ) {
				$pages[] = $page;
			}
		}
		update_option( self::OPTION, $pages, false );
		FIELDENGINE_Registry::rebuild();
		self::back( 'deleted' );
	}

	/* ------------------------------------------------------------------ screen */

	/** How many field groups point at a page, by slug. */
	private static function usage() {
		$count = array();
		foreach ( FIELDENGINE_Registry::get_groups() as $group ) {
			foreach ( FIELDENGINE_Location::targets( $group ) as $target ) {
				if ( 'theme_options' !== $target['container'] ) {
					continue;
				}
				foreach ( $target['location'] as $set ) {
					foreach ( $set as $rule ) {
						if ( 'options_page' === $rule['param'] && '=' === $rule['operator'] ) {
							$count[ $rule['value'] ] = isset( $count[ $rule['value'] ] ) ? $count[ $rule['value'] ] + 1 : 1;
						}
					}
				}
			}
		}
		return $count;
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$pages = self::all();
		$usage = self::usage();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only screen state.
		$edit   = isset( $_GET['edit'] ) ? self::get( sanitize_title( wp_unslash( $_GET['edit'] ) ) ) : null;
		$is_new = isset( $_GET['new'] );
		$notice = isset( $_GET['fieldengine_notice'] ) ? sanitize_key( wp_unslash( $_GET['fieldengine_notice'] ) ) : '';
		// phpcs:enable
		$notices = array(
			'saved'   => array( 'success', __( 'Options page saved.', 'tfe-the-field-engine' ) ),
			'deleted' => array( 'success', __( 'Options page deleted. Field groups that pointed at it are no longer shown.', 'tfe-the-field-engine' ) ),
			'exists'  => array( 'error', __( 'An options page with that slug already exists.', 'tfe-the-field-engine' ) ),
			'invalid' => array( 'error', __( 'Please enter a page title.', 'tfe-the-field-engine' ) ),
		);
		$base = admin_url( 'edit.php?post_type=' . FIELDENGINE_POST_TYPE . '&page=' . self::PAGE_SLUG );
		$add  = add_query_arg( 'new', 1, $base );
		$form = $edit || $is_new || in_array( $notice, array( 'exists', 'invalid' ), true );
		?>
		<div class="wrap fieldengine-ct">
			<?php if ( isset( $notices[ $notice ] ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $notices[ $notice ][0] ); ?> is-dismissible"><p><?php echo esc_html( $notices[ $notice ][1] ); ?></p></div>
			<?php endif; ?>

			<?php if ( $form ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="fieldengine_save_options_page" />
					<input type="hidden" name="original" value="<?php echo esc_attr( $edit ? $edit['slug'] : '' ); ?>" />
					<?php wp_nonce_field( 'fieldengine_save_options_page' ); ?>
					<div class="fieldengine-ct-head">
						<a class="fieldengine-ct-back" href="<?php echo esc_url( $base ); ?>"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--chevron-left" aria-hidden="true"></span><?php esc_html_e( 'Options Pages', 'tfe-the-field-engine' ); ?></a>
						<h1><?php echo $edit ? esc_html__( 'Edit Options Page', 'tfe-the-field-engine' ) : esc_html__( 'Add New Options Page', 'tfe-the-field-engine' ); ?></h1>
						<button type="submit" class="fieldengine-ct-btn fieldengine-ct-btn--primary"><?php echo $edit ? esc_html__( 'Save Changes', 'tfe-the-field-engine' ) : esc_html__( 'Save Options Page', 'tfe-the-field-engine' ); ?></button>
					</div>
					<hr class="wp-header-end" />
					<div class="fieldengine-ct-card">
						<div class="fieldengine-ct-card__head"><span class="fieldengine-i fieldengine-i--window" aria-hidden="true"></span><h2><?php esc_html_e( 'Page Settings', 'tfe-the-field-engine' ); ?></h2></div>
						<div class="fieldengine-ct-card__body">
							<div class="fieldengine-ct-names">
								<div class="fieldengine-ct-field">
									<label class="fieldengine-ct-field__label" for="fieldengine-op-title"><?php esc_html_e( 'Page Title', 'tfe-the-field-engine' ); ?> <span class="req">*</span></label>
									<input type="text" id="fieldengine-op-title" name="title" value="<?php echo esc_attr( $edit ? $edit['title'] : '' ); ?>" placeholder="Header" required />
									<p class="fieldengine-ct-field__help"><?php esc_html_e( 'Shown as the page heading and in the Theme Options menu.', 'tfe-the-field-engine' ); ?></p>
								</div>
								<div class="fieldengine-ct-field">
									<label class="fieldengine-ct-field__label" for="fieldengine-op-slug"><?php esc_html_e( 'Menu Slug', 'tfe-the-field-engine' ); ?></label>
									<input type="text" id="fieldengine-op-slug" class="code" name="slug" value="<?php echo esc_attr( $edit ? $edit['slug'] : '' ); ?>" placeholder="header" <?php disabled( (bool) $edit ); ?> />
									<p class="fieldengine-ct-field__help"><?php echo $edit ? esc_html__( 'The slug cannot be changed once created.', 'tfe-the-field-engine' ) : esc_html__( 'Leave blank to use the title.', 'tfe-the-field-engine' ); ?></p>
								</div>
								<div class="fieldengine-ct-field">
									<label class="fieldengine-ct-field__label" for="fieldengine-op-cap"><?php esc_html_e( 'Required Capability', 'tfe-the-field-engine' ); ?></label>
									<input type="text" id="fieldengine-op-cap" class="code" name="capability" value="<?php echo esc_attr( $edit ? $edit['capability'] : 'manage_options' ); ?>" />
									<p class="fieldengine-ct-field__help"><?php esc_html_e( 'Who can open and save the page.', 'tfe-the-field-engine' ); ?></p>
								</div>
							</div>
							<div class="fieldengine-ct-field">
								<p class="fieldengine-ct-field__help fieldengine-ct-field__help--lead"><?php esc_html_e( 'Attach fields to this page from a field group: Location Rules → Options Page is equal to …. Every page appears under Theme Options in the admin menu.', 'tfe-the-field-engine' ); ?></p>
							</div>
						</div>
					</div>
				</form>
			<?php else : ?>
				<div class="fieldengine-ct-head">
					<h1><?php esc_html_e( 'Options Pages', 'tfe-the-field-engine' ); ?></h1>
					<a class="fieldengine-ct-btn" href="<?php echo esc_url( $add ); ?>"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--plus" aria-hidden="true"></span><?php esc_html_e( 'Add Options Page', 'tfe-the-field-engine' ); ?></a>
				</div>
				<hr class="wp-header-end" />
				<?php if ( ! $pages ) : ?>
					<div class="fieldengine-ct-empty">
						<span class="fieldengine-ct-empty__icon"><span class="fieldengine-i fieldengine-i--lg fieldengine-i--window" aria-hidden="true"></span></span>
						<h2><?php esc_html_e( 'Add Your First Options Page', 'tfe-the-field-engine' ); ?></h2>
						<p><?php esc_html_e( 'Options pages hold site-wide settings such as the header, footer or social links. Each one appears under Theme Options in the admin menu.', 'tfe-the-field-engine' ); ?></p>
						<a class="fieldengine-ct-btn" href="<?php echo esc_url( $add ); ?>"><span class="fieldengine-i fieldengine-i--sm fieldengine-i--plus" aria-hidden="true"></span><?php esc_html_e( 'Add Options Page', 'tfe-the-field-engine' ); ?></a>
					</div>
				<?php else : ?>
					<div class="fieldengine-ct-table-card">
						<table class="fieldengine-ct-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Page', 'tfe-the-field-engine' ); ?></th>
									<th><?php esc_html_e( 'Slug', 'tfe-the-field-engine' ); ?></th>
									<th><?php esc_html_e( 'Capability', 'tfe-the-field-engine' ); ?></th>
									<th class="num"><?php esc_html_e( 'Field Groups', 'tfe-the-field-engine' ); ?></th>
								</tr>
							</thead>
							<tbody>
							<?php foreach ( $pages as $page ) : ?>
								<?php
								$edit_url = add_query_arg( 'edit', $page['slug'], $base );
								$count    = isset( $usage[ $page['slug'] ] ) ? (int) $usage[ $page['slug'] ] : 0;
								$del_url  = wp_nonce_url( admin_url( 'admin-post.php?action=fieldengine_delete_options_page&slug=' . rawurlencode( $page['slug'] ) ), 'fieldengine_delete_options_page_' . $page['slug'] );
								?>
								<tr>
									<td>
										<div class="fieldengine-ct-name">
											<span class="fieldengine-ct-name__icon"><span class="fieldengine-i fieldengine-i--window" aria-hidden="true"></span></span>
											<div>
												<a class="fieldengine-ct-name__title" href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $page['title'] ); ?></a>
												<div class="fieldengine-ct-actions">
													<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'tfe-the-field-engine' ); ?></a>
													<?php if ( $count ) : ?>
														<a href="<?php echo esc_url( self::page_url( $page['slug'] ) ); ?>"><?php esc_html_e( 'Open page', 'tfe-the-field-engine' ); ?></a>
													<?php endif; ?>
													<a class="is-danger" href="<?php echo esc_url( $del_url ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this options page? Saved values are kept.', 'tfe-the-field-engine' ) ); ?>');"><?php esc_html_e( 'Delete', 'tfe-the-field-engine' ); ?></a>
												</div>
											</div>
										</div>
									</td>
									<td><code><?php echo esc_html( $page['slug'] ); ?></code></td>
									<td><code><?php echo esc_html( $page['capability'] ); ?></code></td>
									<td class="num"><?php echo $count ? (int) $count : '<span class="fieldengine-ct-muted">0</span>'; ?></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}
}
