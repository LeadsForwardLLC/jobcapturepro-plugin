<?php

/**
 * Plugin Name:       JobCapturePro
 * Plugin URI:        https://www.jobcapturepro.com/wordpress-plugin/
 * Description:       Display job check-ins, company information, and interactive maps from your JobCapturePro account. Showcase completed work, customer reviews, and business locations with professional shortcodes.
 * Text Domain:       jobcapturepro
 * Version:           1.1.10
 * Requires at least: 5.0
 * Tested up to:      7.1
 * Requires PHP:      7.4
 * Author:            JobCapturePro Team
 * Author URI:        https://www.jobcapturepro.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI:        https://www.jobcapturepro.com/wordpress-plugin/
 * 
 * @package JobCapturePro
 * @since   1.0.0
 * 
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 * 
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 * 
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

// If this file is called directly, abort.
if (! defined('WPINC')) {
	die;
}

// Another copy of the plugin, installed under a different folder name, is
// already active. Activating this copy takes over from it instead of failing
// on duplicate definitions; settings are shared, so the API key carries over.
if (defined('JOBCAPTUREPRO_VERSION')) {
	register_activation_hook(__FILE__, function () {
		deactivate_plugins(JOBCAPTUREPRO_PLUGIN_BASENAME);
	});
	return;
}

// Define plugin constants
define('JOBCAPTUREPRO_VERSION', '1.1.10');
define('JOBCAPTUREPRO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('JOBCAPTUREPRO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('JOBCAPTUREPRO_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('JOBCAPTUREPRO_API_BASE_URL', 'https://api.jobcapturepro.com/v1/');

// Flush rewrite rules on activation and deactivation. Closures, not named
// functions: PHP declares named functions even when the check above returns
// early, which would clash with the copy that is already active.
register_activation_hook(__FILE__, function () {
	flush_rewrite_rules();
});
register_deactivation_hook(__FILE__, function () {
	flush_rewrite_rules();
});

/**
 * The core plugin class that is used to define 
 * admin-specific and public-facing shortcode hooks.
 */
require plugin_dir_path(__FILE__) . 'includes/class-jobcapturepro.php';

/**
 * Begins execution of the plugin.
 * 
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 */
(new JobCaptureProPlugin())->run();
