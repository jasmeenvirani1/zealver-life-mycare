<?php
/**
 * Plugin Name: WPSyncSheets Lite For Elementor
 * Plugin URI: https://www.wpsyncsheets.com/wpsyncsheets-for-elementor/
 * Description: Save all Elementor Pro Form entries to Google Spreadsheet
 * Author: Creative Werk Designs
 * Author URI: http://www.creativewerkdesigns.com/
 * Version: 1.6.2
 * Text Domain: wpsyncsheets-elementor
 * Domain Path: /languages
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package     wpsyncsheets-elementor
 * @author      Creative Werk Designs
 * @category    Plugin
 * @copyright   Copyright (c) 2026 Creative Werk Designs
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}
if (!function_exists('is_plugin_active')) {

	include_once(ABSPATH . 'wp-admin/includes/plugin.php');

}



if (!get_option('active_wpsyncsheets_elementor') && !is_plugin_active('wpsyncsheets-for-elementor/wpsyncsheets-for-elementor.php')) {
	define('WPSSLE_PLUGIN_SECURITY', 1);
	define('WPSSLE_PLUGIN_ID', '');
	define('WPSSLE_PLUGIN_ITEM_ID', '1386');
	define('WPSSLE_STORE_URL', 'https://www.wpsyncsheets.com/');
	define('WPSSLE_PLUGIN_NAME', 'WPSyncSheets Lite For Elementor');

	// Plugin version.
	define('WPSSLE_VERSION', '1.6.2');
	// Plugin URL.
	define('WPSSLE_URL', plugin_dir_url(__FILE__));
	// Plugin directory.
	define('WPSSLE_DIR', plugin_dir_path(__FILE__));
	define('WPSSLE_PATH', untrailingslashit(plugin_dir_path(__FILE__)));
	define('WPSSLE_DIRECTORY', dirname(plugin_basename(__FILE__)));
	define('WPSSLE_PLUGIN_SLUG', WPSSLE_DIRECTORY . '/' . basename(__FILE__));
	define('WPSSLE_BASE_FILE', basename(dirname(__FILE__)) . '/wpsyncsheets-lite-elementor.php');
	define('WPSSLE_ROOT', dirname(__FILE__));
	define('WPSSLE_DOCS_LINK', 'https://docs.wpsyncsheets.com/wpsse-introduction/');
	define('WPSSLE_DOC_SHEET_SETTING_URL', 'https://docs.wpsyncsheets.com/wpsse-google-sheets-api-settings/');
	define('WPSSLE_SUPPORT_URL', 'https://www.wpsyncsheets.com/support-tickets/');
	define('WPSSLE_PLUGIN_SETTING_URL', 'https://docs.wpsyncsheets.com/wpsse-plugin-settings/');
	define('WPSSLE_DOC_MENU_URL', 'https://docs.wpsyncsheets.com');
	define('WPSSLE_SUPPORT_MENU_URL', 'https://www.wpsyncsheets.com/support-tickets/');

	define('WPSSLE_PRO_VERSION_URL', 'https://www.wpsyncsheets.com/wpsyncsheets-for-elementor/?utm_source=liteplugin&utm_medium=admindescription&utm_campaign=wpsyncsheets_lite_for_elementor');
	define('WPSSLE_PRO_VERSION_BUY_URL', 'https://www.wpsyncsheets.com/wpsyncsheets-for-elementor/?utm_source=liteplugin&utm_medium=admindescription&utm_campaign=wpsyncsheets_lite_for_elementor');

	if (!class_exists('WPSSLE_Dependencies')) {

		require_once trailingslashit(dirname(__FILE__)) . 'includes/class-wpssle-dependencies.php';

	}

	// Check WPSyncSheets For Elementor Dependency Class and Elementor Activation.
	if (WPSSLE_Dependencies::wpsse_is_elementor_plugin_active()) {
		// Add methods if Elementor Pro is active.
		add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'wpssle_add_action_links');
		// User Role Editor integration.
		add_filter('ure_capabilities_groups_tree', 'wpssle_filter_ure_capabilities_groups_tree');
		add_filter('ure_custom_capability_groups', 'wpssle_filter_ure_custom_capability_groups', 10, 2);

		/**
		 * Register WPSyncSheets For Elementor capabilities group with User Role Editor plugin.
		 *
		 * @since  5.0
		 *
		 * @param array $groups Existing capabilities groups.
		 *
		 * @return array
		 */
		function wpssle_filter_ure_capabilities_groups_tree($groups = array())
		{

			$groups['wpsse'] = array(
				'caption' => esc_html__('WPSyncSheets For Elementor', 'wpsyncsheets-elementor'),
				'parent' => 'custom',
				'level' => 2,
			);
			return $groups;
		}

		/**
		 * Register WPSyncSheets For Elementor capabilities with WPSyncSheets For Elementor group in User Role Editor plugin.
		 *
		 * @since  5.0
		 *
		 * @param array  $groups Current capability groups.
		 * @param string $cap_id Capability identifier.
		 *
		 * @return array
		 */
		function wpssle_filter_ure_custom_capability_groups($groups = array(), $cap_id = '')
		{
			wpssle_add_cap();
			// Get Elementor Forms capabilities.
			$caps = array('edit_wpsse_settings');
			// If capability belongs to WPSyncSheets For Elementor, register it to group.
			if (in_array($cap_id, $caps, true)) {
				$groups[] = 'wpsse';
			}
			return $groups;
		}

		/**
		 * Add Capability.
		 */
		function wpssle_add_cap()
		{
			$roles = get_editable_roles();
			foreach ($GLOBALS['wp_roles']->role_objects as $key => $role) {
				if ('administrator' === (string)$key && isset($roles[$key])) {
					$role->add_cap('edit_wpsse_settings');
				}
			}
		}

		/**
		 * Add setings link at plugin page.
		 *
		 * @param array $wpsse_links Add settings link.
		 */
		function wpssle_add_action_links($wpsse_links)
		{
			$wpsse_mylinks = array(
				'<a href="' . esc_url(admin_url('admin.php?page=wpsyncsheets-for-elementor')) . '">' . esc_html__('Settings', 'wpsyncsheets-elementor') . '</a>',
				'<a style="font-weight:bold; color: #0040ff;" target="_blank" href="' . WPSSLE_PRO_VERSION_URL . '">Upgrade to Pro</a>',
			);
			return array_merge($wpsse_links, $wpsse_mylinks);
		}
		// Define the class and the function.
		require_once dirname(__FILE__) . '/src/class-wpsyncsheetselementor.php';

		if (!function_exists('wpssle')) {
			/**
			 * The function which returns the one WPSSE instance.
			 *
			 * @since 1.0.0
			 *
			 * @return WPSSE\wpsse
			 */
			function wpssle()
			{
				return WPSyncSheetsElementor\WPSyncSheetsElementor::instance();
			}
		}

		if (!class_exists('WPSyncSheetsElementor', false)) {
			class_alias('WPSyncSheetsElementor\WPSyncSheetsElementor', 'WPSyncSheetsElementor');
		}

		wpssle();

	}
	else {

		add_action('admin_notices', 'wpssle_admin_notice');

		if (!function_exists('wpssle_admin_notice')) {
			/**
			 * Add notice if Elementor pro plugin not install or active.
			 */
			function wpssle_admin_notice()
			{
				echo '<div class="notice error">
					<div>
						<p>' . esc_html__('WPSyncSheets Lite For Elementor plugin requires ', 'wpsyncsheets-elementor') . '<a href="' . esc_url('https://elementor.com/pro/') . '" target = "_blank">' . esc_html__('Elementor Pro', 'wpsyncsheets-elementor') . '</a>' . esc_html__(' plugin to be active!', 'wpsyncsheets-elementor') . '</p>
					</div>
				</div >';
			}
		}
	}
}
