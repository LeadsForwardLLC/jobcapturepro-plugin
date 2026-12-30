<?php

/**
 * Core plugin class for JobCapturePro.
 *
 * @package JobCapturePro
 * @since   1.0.0
 */

// Prevent direct access.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * This file defines the core plugin class
 *
 * @since 1.0.0
 */

class JobCaptureProPlugin
{

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 */
	protected $version;

	/**
	 * The base URL for our backend API
	 */
	protected $jcp_api_base_url;


	/**
	 * Define the core functionality of the plugin.
	 */
	public function __construct()
	{
		$this->version = JOBCAPTUREPRO_VERSION;

		$this->plugin_name = 'jobcapturepro';
		$this->jcp_api_base_url = JOBCAPTUREPRO_API_BASE_URL;

		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_shortcodes();
		$this->register_public_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 */
	private function load_dependencies()
	{

		/**
		 * The class responsible for orchestrating the actions and filters of the core plugin.
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-jobcapturepro-loader.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'admin/class-jobcapturepro-admin.php';

		/**
		 * The class responsible for generating HTML templates
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-jobcapturepro-templates.php';

		/**
		 * The class responsible for defining all actions for public-facing shortcodes
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'public/class-jobcapturepro-shortcodes.php';

		/**
		 * The class responsible for rendering templates
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-template-loader.php';

		/**
		 * The class responsible for offering new releases on the Plugins page
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-jobcapturepro-updater.php';

		/**
		 * Global helper functions (icons, etc.)
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'includes/helpers.php';

		// Create an instance of the loader which will be used to register the hooks with WordPress.
		$this->loader = new JobCaptureProLoader();
	}

	/**
	 * Register all of the hooks related to the admin area functionality of the plugin.
	 */
	private function define_admin_hooks(): void
	{

		// Create an instance of the admin class
		$plugin_admin = new JobCaptureProAdmin($this->get_plugin_name(), $this->get_version());

		// Register the admin_init hook with the corresponding function in the admin class
		$this->loader->add_action('admin_init', $plugin_admin, 'jobcapturepro_settings_init');

		// Keep the saved API key when an older copy of the plugin is deleted
		$this->loader->add_action('pre_uninstall_plugin', $plugin_admin, 'keep_options_when_other_copy_is_deleted');

		// Offer new releases on the Plugins page
		(new JobCaptureProUpdater())->register($this->loader);
	}

	/**
	 * Register all of the shortcodes related to the public-facing functionality of the plugin.
	 */
	private function define_shortcodes(): void
	{
		// Create an instance of the shortcodes class
		$plugin_shortcodes = new JobCaptureProShortcodes($this->get_plugin_name(), $this->get_version(), $this->get_jobcapturepro_api_base_url());

		// Register the new shortcodes with proper plugin prefix
		$this->loader->add_shortcode('jobcapturepro_checkin', $plugin_shortcodes, 'get_checkin');
		$this->loader->add_shortcode('jobcapturepro_before_after', $plugin_shortcodes, 'get_before_after');
		$this->loader->add_shortcode('jobcapturepro_checkins', $plugin_shortcodes, 'get_all_checkins');
		$this->loader->add_shortcode('jobcapturepro_map', $plugin_shortcodes, 'get_map');
		$this->loader->add_shortcode('jobcapturepro_company_info', $plugin_shortcodes, 'get_company_info');
		$this->loader->add_shortcode('jobcapturepro_combined', $plugin_shortcodes, 'get_combined_components');
		$this->loader->add_shortcode('jobcapturepro_full', $plugin_shortcodes, 'get_full_components');

		// Keep old shortcodes for backwards compatibility
		$this->loader->add_shortcode('jcp_checkin', $plugin_shortcodes, 'get_checkin');
		$this->loader->add_shortcode('jcp_all_checkins', $plugin_shortcodes, 'get_all_checkins');
		$this->loader->add_shortcode('jcp_multimap', $plugin_shortcodes, 'get_map');
		$this->loader->add_shortcode('jcp_company_info', $plugin_shortcodes, 'get_company_info');
		$this->loader->add_shortcode('jcp_combined_components', $plugin_shortcodes, 'get_combined_components');
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 */
	public function run()
	{
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 */
	public function get_plugin_name()
	{
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 */
	public function get_loader()
	{
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 */
	public function get_version()
	{
		return $this->version;
	}

	/**
	 * Retrieve the base URL for the backend API.
	 */
	public function get_jobcapturepro_api_base_url()
	{
		return $this->jcp_api_base_url;
	}

	public function register_public_hooks(): void
	{
		$this->loader->add_action('wp_enqueue_scripts', $this, 'enqueue_assets', 9999);
	}

	/**
	 * Enqueue frontend CSS and JS
	 */
	public function enqueue_assets()
	{
		// Only enqueue on pages that might use shortcodes
		if (is_admin()) {
			return;
		}

		// Enqueue Tailwind CSS globally for frontend
		wp_enqueue_style(
			'jobcapturepro-tailwind',
			JOBCAPTUREPRO_PLUGIN_URL . 'dist/css/tailwind.min.css',
			array(),
			$this->version,
			'all'
		);
	}
}
