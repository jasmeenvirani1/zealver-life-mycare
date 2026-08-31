<?php
/**
 * Handling all the Notification calls in WPSyncSheets.
 *
 * @package wpsyncsheets-for-elementor
 * @since 4.4.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	// Exit if accessed directly.
	exit;
}

if ( ! class_exists( 'WPSSLE_Notification' ) ) :

	/**
	 * Handle Notification for Inline.
	 */
	class WPSSLE_Notification {

		/**
		 * Class constructor
		 */
		public function __construct() {

			$this->notification_hooks();
		}

		/**
		 * Hook into actions and filters
		 *
		 * @since  4.4.4
		 */
		private function notification_hooks() {
			add_action( 'admin_init', array( $this, 'maybe_run_review_notice' ) );
		}

		public function maybe_run_review_notice() {
			global $pagenow;
			// Skip everything unless on the Plugins page.
			if ( 'plugins.php' !== $pagenow ) {
				return;
			}
			$this->wpsse_review_notice();
		}

		/**
		 * Ask users to review our plugin on wordpress.org
		 *
		 * @since 4.4.4
		 * @version 4.4.4
		 */
		public function wpsse_review_notice() {

			$this->wpsse_review_dismissal();
			$this->wpsse_review_pending();

			$activation_time  = get_site_option( 'wpssle_active_time' );
			$review_dismissal = get_site_option( 'wpssle_review_dismiss' );

			// Update the $review_dismissal value in 4.4.4
			if ( 'yes_v2_1_0' === $review_dismissal ) :
				return;
			endif;

			if ( ! $activation_time ) :

				$activation_time = time();
				add_site_option( 'wpssle_active_time', $activation_time );
			endif;

			// 1296000 = 15 Days in seconds.
			if ( ( time() - $activation_time > 1296000 ) && current_user_can( 'manage_options' ) ) :

				wp_enqueue_style( 'wpssle_review_style', plugins_url( '../assets/css/wpsse-admin-review.css', __FILE__ ), array(), WPSSLE_VERSION );
				add_action( 'admin_notices', array( $this, 'wpsse_review_notice_message' ) );
			endif;
		}

		/**
		 * Check and Dismiss review message.
		 *
		 * @since 4.4.4
		 * @version 4.4.4
		 */
		private function wpsse_review_dismissal() {

			if ( ! is_admin() ||
				! current_user_can( 'manage_options' ) ||
				! isset( $_GET['_wpnonce'] ) ||
				! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'wpsse-review-nonce' ) ||
				! isset( $_GET['wpssle_review_dismiss'] ) ) :

				return;
			endif;

			// Update the $review_dismissal value in 4.4.4
			update_site_option( 'wpssle_review_dismiss', 'yes_v2_1_0' );
		}

		/**
		 * Set time to current so review notice will popup after 14 days
		 *
		 * @since 4.4.4
		 */
		private function wpsse_review_pending() {

			if ( ! is_admin() ||
				! current_user_can( 'manage_options' ) ||
				! isset( $_GET['_wpnonce'] ) ||
				! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'wpsse-review-nonce' ) ||
				! isset( $_GET['wpssle_review_later'] ) ) :

				return;
			endif;

			// Reset Time to current time.
			update_site_option( 'wpssle_active_time', time() );
		}

		/**
		 * Review notice message
		 *
		 * @since 4.4.4
		 * @version 4.4.4
		 */
		public function wpsse_review_notice_message() {

			$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			$dismiss_url = wp_nonce_url(
				add_query_arg( 'wpssle_review_dismiss', 'yes_v2_1_0', $request_uri ),
				'wpsse-review-nonce'
			);
			$later_url = wp_nonce_url(
				add_query_arg( 'wpssle_review_later', 'yes', $request_uri ),
				'wpsse-review-nonce'
			);
			?>

			<div class="wpsse-review-notice notice">
				<div class="wpsse-review-thumbnail">
					<img src="<?php echo esc_url( plugins_url( '../assets/images/logo.svg', __FILE__ ) ); ?>" alt="Inline Logo">
				</div>
				<div class="wpsse-review-text">
					<h3><?php esc_html_e( 'Leave A Review?', 'wpsyncsheets-elementor' ); ?></h3>
					<p><?php esc_html_e( 'We hope you\'ve enjoyed using Inline WPSyncSheets Lite For Elementor! Would you consider leaving us a review on WordPress.org?', 'wpsyncsheets-elementor' ); ?></p>
					<ul class="wpsse-review-ul">
						<li><a href="https://wordpress.org/support/plugin/wpsyncsheets-elementor/reviews/?rate=5#rate-response" target="_blank"><span class="dashicons dashicons-external"></span><?php esc_html_e( 'Sure! I\'d love to!', 'wpsyncsheets-elementor' ); ?></a></li>
						<li><a href="<?php echo esc_url( $dismiss_url ); ?>"><span class="dashicons dashicons-smiley"></span><?php esc_html_e( 'I\'ve already left a review', 'wpsyncsheets-elementor' ); ?></a></li>
						<li><a href="<?php echo esc_url( $later_url ); ?>"><span class="dashicons dashicons-calendar-alt"></span><?php esc_html_e( 'Maybe Later', 'wpsyncsheets-elementor' ); ?></a></li>
						<li><a href="<?php echo esc_url( $dismiss_url ); ?>"><span class="dashicons dashicons-dismiss"></span><?php esc_html_e( 'Never show again', 'wpsyncsheets-elementor' ); ?></a></li>
					</ul>
				</div>
			</div>
			<?php
		}
	}
endif;
new WPSSLE_Notification();