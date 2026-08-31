<?php
/**
 * Main WPSyncSheetsElementor namespace.
 *
 * @since 1.0.0
 * @package wpsyncsheets-elementor
 */
namespace WPSyncSheetsElementor;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
/**
 * Main WPSyncSheets_Elementor class.
 *
 * @since 1.0.0
 * @package wpsyncsheets-for-elementor
 */
final class WPSyncSheetsElementor
{
	/**
	 * Instance of class variable.
	 *
	 * @since 1.0.0
	 *
	 * @var \WPSyncSheetsElementor\WPSyncSheetsElementor
	 */
	private static $instance;

	/**
	 * Plugin version for enqueueing, etc.
	 * The value is got from WPSSLE_VERSION constant.
	 *
	 * @since 1.0.0
	 *
	 * @var string
	 */
	public $version = '';

	/**
	 * Main WPSyncSheetsElementor Instance.
	 *
	 * Only one instance of WPSyncSheets_Elementor exists in memory at any one time.
	 * Also prevent the need to define globals all over the place.
	 *
	 * @since 1.0.0
	 *
	 * @return WPSyncSheets_Elementor
	 */
	public static function instance()
	{

		if (null === self::$instance || !self::$instance instanceof self) {
			self::$instance = new self();
			self::$instance->constants();
			self::$instance->includes();
		}

		return self::$instance;
	}

	/**
	 * Setup plugin constants.
	 * All the path/URL related constants are defined in main plugin file.
	 *
	 * @since 1.0.0
	 */
	private function constants()
	{
		$this->version = WPSSLE_VERSION;
	}
	/**
	 * Include files.
	 *
	 * @since 1.0.0
	 */
	private function includes()
	{

		// Global Includes.

		require_once WPSSLE_PATH . '/includes/class-wpssle-google-api.php';
		require_once WPSSLE_PATH . '/includes/class-wpssle-google-api-functions.php';
		require_once WPSSLE_PATH . '/includes/class-wpssle-plugin-settings.php';
		require_once WPSSLE_PATH . '/includes/class-wpssle-notification.php';
		require_once WPSSLE_PATH . '/feedback/class-wpssle-usersfeedback.php';
	}
}
