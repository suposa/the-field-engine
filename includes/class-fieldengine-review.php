<?php
/**
 * A one-time notice asking for a review on WordPress.org.
 *
 * It first appears a few days after the plugin was first seen (7 by default; change it with the
 * fieldengine_review_delay_days filter), only to people who can manage options, and only on the plugin's
 * own screens, the Dashboard and the Plugins page. "Leave a review" opens the review form on WordPress.org and
 * "Dismiss" hides it. Either one ends it for good.
 *
 * What is stored: one option with the time the plugin was first seen and what was chosen. Nothing leaves the site.
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Review {

	const OPTION     = 'fieldengine_review';
	const ACTION     = 'fieldengine_review';
	const DELAY_DAYS = 7;
	const REVIEW_URL = 'https://wordpress.org/support/plugin/tfe-the-field-engine/reviews/#new-post';

	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_init', array( __CLASS__, 'remember_install' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
	}

	/** Note the day the plugin was first seen. An existing record is never touched. */
	public static function remember_install() {
		add_option(
			self::OPTION,
			array(
				'installed' => time(),
				'state'     => '',
			),
			'',
			'yes'
		);
	}

	/**
	 * Whether the notice is due: not yet answered, and the delay has passed.
	 *
	 * @param mixed $data The stored option.
	 * @param int   $now  The current time.
	 * @return bool
	 */
	public static function is_due( $data, $now ) {
		if ( ! is_array( $data ) || ! empty( $data['state'] ) ) {
			return false;
		}
		$installed = isset( $data['installed'] ) ? (int) $data['installed'] : 0;
		if ( $installed <= 0 ) {
			return false;
		}
		$days = max( 0, (int) apply_filters( 'fieldengine_review_delay_days', self::DELAY_DAYS ) );
		return $now - $installed >= $days * DAY_IN_SECONDS;
	}

	/**
	 * Record what was chosen and say where to send the person next.
	 *
	 * @param string $choice review | dismiss. Anything else changes nothing.
	 * @return string|null The address to go to, or null to go back where they were.
	 */
	public static function apply( $choice ) {
		$data = get_option( self::OPTION );
		$data = is_array( $data ) ? $data : array( 'installed' => time() );

		if ( 'review' === $choice ) {
			$data['state'] = 'reviewed';
			update_option( self::OPTION, $data );
			return self::REVIEW_URL;
		}
		if ( 'dismiss' === $choice ) {
			$data['state'] = 'dismissed';
			update_option( self::OPTION, $data );
		}
		return null;
	}

	/** The plugin's own screens, the Dashboard and the Plugins page. */
	private static function on_relevant_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}
		return in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || false !== strpos( $screen->id, 'fieldengine' );
	}

	private static function action_url( $choice ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'choice' => $choice,
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION
		);
	}

	/** Whether the notice should be shown on this request. */
	private static function should_show() {
		return current_user_can( 'manage_options' ) && self::on_relevant_screen() && self::is_due( get_option( self::OPTION ), time() );
	}

	public static function enqueue() {
		if ( ! self::should_show() ) {
			return;
		}
		// The file's own time is the version, so an updated file is never served from a browser's old copy.
		$css = (int) @filemtime( FIELDENGINE_DIR . 'assets/css/review.css' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$js  = (int) @filemtime( FIELDENGINE_DIR . 'assets/js/review.js' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		wp_enqueue_style( 'fieldengine-review', FIELDENGINE_URL . 'assets/css/review.css', array(), FIELDENGINE_VERSION . '.' . $css );
		wp_enqueue_script( 'fieldengine-review', FIELDENGINE_URL . 'assets/js/review.js', array(), FIELDENGINE_VERSION . '.' . $js, true );
	}

	public static function render() {
		if ( ! self::should_show() ) {
			return;
		}
		?>
		<div id="fieldengine-review" class="notice fieldengine-review">
			<img class="fieldengine-review__logo" src="<?php echo esc_url( FIELDENGINE_URL . 'assets/img/logo.png' ); ?>" alt="" width="34" height="36">
			<p class="fieldengine-review__text">
				<strong><?php esc_html_e( 'Enjoying The Field Engine?', 'tfe-the-field-engine' ); ?></strong>
				<?php esc_html_e( 'You have been using it for a little while. If it saves you time, a quick review on WordPress.org would mean a lot and helps other people find it.', 'tfe-the-field-engine' ); ?>
			</p>
			<a class="fieldengine-review__btn" href="<?php echo esc_url( self::action_url( 'review' ) ); ?>" data-fieldengine-review="review" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'tfe-the-field-engine' ); ?> <span aria-hidden="true">&rarr;</span></a>
			<a class="fieldengine-review__dismiss" href="<?php echo esc_url( self::action_url( 'dismiss' ) ); ?>" data-fieldengine-review="dismiss">
				<svg viewBox="0 0 14 14" aria-hidden="true" focusable="false"><path d="M2 2l10 10M12 2L2 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
				<?php esc_html_e( 'Dismiss', 'tfe-the-field-engine' ); ?>
			</a>
		</div>
		<?php
	}

	/** admin-post.php handler for both buttons. */
	public static function handle() {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tfe-the-field-engine' ), '', array( 'response' => 403 ) );
		}

		$choice = isset( $_GET['choice'] ) ? sanitize_key( wp_unslash( $_GET['choice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- checked above.
		$target = self::apply( $choice );

		if ( $target ) {
			wp_redirect( $target ); // phpcs:ignore WordPress.Security.SafeRedirect -- a fixed WordPress.org address.
			exit;
		}

		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}
}
