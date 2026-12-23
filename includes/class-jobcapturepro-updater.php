<?php

/**
 * Update checks for JobCapturePro plugin.
 *
 * @package JobCapturePro
 * @since   1.1.10
 */

// Prevent direct access.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Offers new releases on the WordPress Plugins page.
 *
 * WordPress decides when to check, shows the update and installs it. This class
 * only answers "what is the latest version?" from the newest GitHub release,
 * and keeps the plugin in the folder it is already installed in.
 *
 * To move the releases elsewhere, publish a version here with the new address
 * first, and keep this address working until sites have updated to it.
 *
 * @since 1.1.10
 */
class JobCaptureProUpdater
{
	/**
	 * The plugin's identity for WordPress. Must match the "Update URI" header in
	 * jobcapturepro.php, and its host must match the filter name in register().
	 */
	const UPDATE_URI = 'https://www.jobcapturepro.com/wordpress-plugin/';

	/**
	 * Where releases are published. These are plain downloads, not GitHub's API,
	 * which allows only 60 requests per hour for all sites on a shared server.
	 */
	const RELEASES_URL = 'https://github.com/LeadsForwardLLC/jobcapturepro-plugin/releases';

	const SLUG = 'jobcapturepro';

	/**
	 * The latest release, false if it could not be read, null before the first check.
	 */
	private $latest = null;

	/**
	 * Register the hooks with the plugin's loader.
	 */
	public function register($loader): void
	{
		if (version_compare($GLOBALS['wp_version'], '5.8', '>=')) {
			$loader->add_filter('update_plugins_www.jobcapturepro.com', $this, 'check_for_update', 10, 3);
		} else {
			// WordPress added the filter above in 5.8
			$loader->add_filter('pre_set_site_transient_update_plugins', $this, 'check_for_update_before_wp_5_8');
		}

		$loader->add_filter('upgrader_source_selection', $this, 'keep_installed_folder', 10, 4);
		$loader->add_filter('plugins_api', $this, 'plugin_details', 10, 3);
	}

	/**
	 * Answer WordPress's update check for this plugin.
	 *
	 * @param array|false $update      Update data from other callbacks.
	 * @param array       $plugin_data Headers of the plugin being checked.
	 * @param string      $plugin_file The plugin being checked, relative to the plugins directory.
	 * @return array|false
	 */
	public function check_for_update($update, $plugin_data, $plugin_file)
	{
		if (self::UPDATE_URI !== ($plugin_data['UpdateURI'] ?? '')) {
			return $update;
		}

		return $this->get_update($plugin_file, $plugin_data['Version']);
	}

	/**
	 * The same answer for WordPress 5.0 to 5.7.
	 *
	 * @param object $updates The update data about to be saved for all plugins.
	 * @return object
	 */
	public function check_for_update_before_wp_5_8($updates)
	{
		if (! is_object($updates)) {
			return $updates;
		}

		$plugin_file = JOBCAPTUREPRO_PLUGIN_BASENAME;
		$plugin_data = get_file_data(WP_PLUGIN_DIR . '/' . $plugin_file, array('Version' => 'Version'));
		$update = (object) $this->get_update($plugin_file, $plugin_data['Version']);

		unset($updates->response[$plugin_file], $updates->no_update[$plugin_file]);
		$list = version_compare($update->new_version, $plugin_data['Version'], '>') ? 'response' : 'no_update';
		$updates->{$list}[$plugin_file] = $update;

		return $updates;
	}

	/**
	 * Install an update into the folder the plugin is already in.
	 *
	 * Sites have it under different folder names. Without this, an update would
	 * land in the zip's folder and leave the plugin switched off.
	 *
	 * @param string|WP_Error $source        The unpacked plugin folder.
	 * @param string          $remote_source The temporary folder that contains it.
	 * @param WP_Upgrader     $upgrader      The running upgrader.
	 * @param array           $hook_extra    What is being installed or updated.
	 * @return string|WP_Error
	 */
	public function keep_installed_folder($source, $remote_source, $upgrader, $hook_extra = array())
	{
		global $wp_filesystem;

		// "plugin" is only set when updating, not when uploading a zip
		$plugin_file = $hook_extra['plugin'] ?? '';
		if (is_wp_error($source) || 'jobcapturepro.php' !== basename($plugin_file)) {
			return $source;
		}

		$folder = dirname($plugin_file);
		if ('.' === $folder || basename($source) === $folder) {
			return $source;
		}

		$target = trailingslashit($remote_source) . $folder;
		if (! $wp_filesystem->move(untrailingslashit($source), $target)) {
			return new WP_Error(
				'jobcapturepro_rename_failed',
				__('The JobCapturePro update could not be prepared. The installed version was not changed.', 'jobcapturepro')
			);
		}

		return trailingslashit($target);
	}

	/**
	 * Fill the "View details" window, which otherwise looks the plugin up on WordPress.org.
	 *
	 * @param false|object|array $result The result so far.
	 * @param string             $action The type of information being requested.
	 * @param object             $args   Request arguments.
	 * @return false|object|array
	 */
	public function plugin_details($result, $action, $args)
	{
		if ('plugin_information' !== $action || self::SLUG !== ($args->slug ?? '')) {
			return $result;
		}

		$updates = get_site_transient('update_plugins');
		$update = $updates->response[JOBCAPTUREPRO_PLUGIN_BASENAME] ?? null;
		$version = $update->new_version ?? JOBCAPTUREPRO_VERSION;

		$details = array(
			'name'     => 'JobCapturePro',
			'slug'     => self::SLUG,
			'version'  => $version,
			'author'   => '<a href="https://www.jobcapturepro.com/">JobCapturePro Team</a>',
			'homepage' => self::UPDATE_URI,
			'sections' => array(
				'changelog' => sprintf(
					'<p><a href="%s" target="_blank">%s</a></p>',
					esc_url(self::RELEASES_URL . '/tag/v' . $version),
					/* translators: %s: version number */
					esc_html(sprintf(__('See what changed in version %s', 'jobcapturepro'), $version))
				),
			),
		);

		if ($update) {
			$details['download_link'] = $update->package;
			$details += array_intersect_key((array) $update, array_flip(array('requires', 'requires_php', 'tested')));
		}

		return (object) $details;
	}

	/**
	 * Describe the latest release the way WordPress expects.
	 *
	 * If the release can't be read, this reports the installed version, so that
	 * WordPress shows no update and keeps the auto-update setting visible.
	 */
	private function get_update($plugin_file, $installed_version): array
	{
		$latest = array('version' => $installed_version);

		// An update deletes the plugin folder, so never offer one to a git checkout
		if (! file_exists(WP_PLUGIN_DIR . '/' . dirname($plugin_file) . '/.git')) {
			$latest = $this->get_latest_release() ?: $latest;
		}

		$version = $latest['version'];

		return $latest + array(
			'id'          => self::UPDATE_URI,
			'slug'        => self::SLUG,
			'plugin'      => $plugin_file,
			'new_version' => $version,
			'url'         => self::RELEASES_URL . '/tag/v' . $version,
			// Built here, not read from the file, so the file can never point sites at another download
			'package'     => self::RELEASES_URL . '/download/v' . $version . '/jobcapturepro.zip',
		);
	}

	/**
	 * Read the version file attached to the latest release (made by scripts/package.sh).
	 *
	 * WordPress limits how often it checks, so the answer is only kept for this request.
	 *
	 * @return array|false
	 */
	private function get_latest_release()
	{
		if (null !== $this->latest) {
			return $this->latest;
		}

		$this->latest = false;

		$response = wp_safe_remote_get(self::RELEASES_URL . '/latest/download/jobcapturepro-update.json', array(
			'timeout'             => wp_doing_cron() ? 30 : 5,
			'limit_response_size' => 10 * KB_IN_BYTES,
			// WordPress's default would send the site's address to GitHub
			'user-agent'          => 'JobCapturePro/' . JOBCAPTUREPRO_VERSION,
		));

		if (200 !== wp_remote_retrieve_response_code($response)) {
			return false;
		}

		$data = json_decode(wp_remote_retrieve_body($response), true);
		if (! is_array($data) || ! $this->is_version($data['version'] ?? null)) {
			return false;
		}

		$fields = array_intersect_key($data, array_flip(array('version', 'requires', 'requires_php', 'tested')));
		$this->latest = array_filter($fields, array($this, 'is_version'));

		return $this->latest;
	}

	/**
	 * Whether a value is a plain version number, such as 1.1.10 or 7.4.
	 */
	private function is_version($value): bool
	{
		return is_string($value) && 1 === preg_match('/^\d+(\.\d+){1,2}\z/', $value);
	}
}
