<?php
/**
 * Core class — plugin bootstrap, admin menu, and asset registration.
 *
 * @package MentoTex_Advanced_Shop_Search
 */

defined( 'ABSPATH' ) || exit;

/**
 * MTASS_Core
 *
 * Responsible for initializing the plugin, registering the admin menu,
 * enqueuing assets, and routing the search and export requests.
 */
class MTASS_Core {

	/**
	 * Singleton instance.
	 *
	 * @var MTASS_Core|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MTASS_Core
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor — use instance().
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	/**
	 * Initialize hooks after all plugins are loaded.
	 *
	 * Note: translations are loaded automatically by WordPress.org for plugins
	 * hosted in the directory (since WP 4.6). No load_plugin_textdomain() call
	 * is needed and would be flagged as discouraged by Plugin Check.
	 */
	public function init() {
		if ( ! $this->is_woocommerce_active() ) {
			add_action( 'admin_notices', array( $this, 'notice_woocommerce_required' ) );
			return;
		}

		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Register the admin submenu under WooCommerce.
	 */
	public function register_admin_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Advanced Shop Search', 'mentotex-advanced-shop-search' ),
			__( 'Advanced Search', 'mentotex-advanced-shop-search' ),
			'manage_woocommerce',
			'mtass',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Render the main admin page.
	 *
	 * Handles nonce verification, filter sanitization, query execution,
	 * and CSV export routing.
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'mentotex-advanced-shop-search' ) );
		}

		$query_handler  = new MTASS_Query();
		$table_handler  = new MTASS_Table();
		$export_handler = new MTASS_Export();

		$filters = array();

		// Verify the nonce before reading any filter data from $_POST.
		if ( isset( $_POST['mtass_nonce'] ) ) {
			$nonce = sanitize_key( wp_unslash( $_POST['mtass_nonce'] ) );
			if ( wp_verify_nonce( $nonce, 'mtass_search' ) ) {
				// Nonce valid — safe to hand the raw POST to the sanitizer.
				$filters = $query_handler->sanitize_filters( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_filters() performs per-field sanitization.
			}
		}

		// Handle CSV export before any output is sent.
		if ( $export_handler->is_export_requested() && ! empty( $filters ) ) {
			$results = $query_handler->get_results( $filters );
			$export_handler->download_csv( $results );
			return;
		}

		$results = ! empty( $filters ) ? $query_handler->get_results( $filters ) : null;

		include MTASS_PATH . 'views/page-main.php';
	}

	/**
	 * Enqueue admin styles and scripts on the plugin page only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'woocommerce_page_mtass' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'mtass-admin',
			MTASS_URL . 'assets/css/admin.css',
			array( 'dashicons' ),
			MTASS_VERSION
		);

		wp_enqueue_script(
			'mtass-admin',
			MTASS_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			MTASS_VERSION,
			true
		);

		wp_localize_script(
			'mtass-admin',
			'mtassParams',
			array(
				'ajax_url'       => admin_url( 'admin-ajax.php' ),
				'admin_url'      => admin_url(),
				'nonce'          => wp_create_nonce( 'mtass_search' ),
				/* translators: %d: number of records that will be exported. */
				'export_confirm' => __( 'You are about to export %d records. Continue?', 'mentotex-advanced-shop-search' ),
			)
		);
	}

	/**
	 * Admin notice shown when WooCommerce is not active.
	 */
	public function notice_woocommerce_required() {
		echo '<div class="notice notice-error"><p>' .
			esc_html__( 'MentoTex Advanced Shop Search requires WooCommerce to be installed and active.', 'mentotex-advanced-shop-search' ) .
			'</p></div>';
	}

	/**
	 * Check whether WooCommerce is available.
	 *
	 * @return bool
	 */
	private function is_woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}
}
