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

		// Verify the nonce, then read each filter field individually with the
		// WordPress sanitization function that fits its data type. No bulk
		// $_POST capture is performed.
		if ( isset( $_POST['mtass_nonce'] )
			&& wp_verify_nonce( sanitize_key( wp_unslash( $_POST['mtass_nonce'] ) ), 'mtass_search' )
		) {
			$filters = $this->collect_filters_from_post();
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

	/**
	 * Read every filter field individually from $_POST with inline
	 * WordPress sanitization. Caller MUST verify the nonce before invoking.
	 *
	 * Each $_POST key is read at the read site and wrapped in the
	 * sanitization function that fits its data type. No bulk $_POST capture
	 * is performed; missing keys produce no array entry.
	 *
	 * @return array Sanitized filter array keyed by filter slug.
	 */
	private function collect_filters_from_post() {
		$filters = array();

		// ── Orders tab ────────────────────────────────────────────────
		if ( ! empty( $_POST['order_status'] ) && is_array( $_POST['order_status'] ) ) {
			$filters['order_status'] = array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['order_status'] ) );
		}
		if ( ! empty( $_POST['date_from'] ) ) {
			$filters['date_from'] = sanitize_text_field( wp_unslash( $_POST['date_from'] ) );
		}
		if ( ! empty( $_POST['date_to'] ) ) {
			$filters['date_to'] = sanitize_text_field( wp_unslash( $_POST['date_to'] ) );
		}
		if ( ! empty( $_POST['payment_method'] ) ) {
			$filters['payment_method'] = sanitize_text_field( wp_unslash( $_POST['payment_method'] ) );
		}
		if ( ! empty( $_POST['shipping_method'] ) ) {
			$filters['shipping_method'] = sanitize_text_field( wp_unslash( $_POST['shipping_method'] ) );
		}
		if ( ! empty( $_POST['items_min'] ) ) {
			$filters['items_min'] = absint( wp_unslash( $_POST['items_min'] ) );
		}
		if ( ! empty( $_POST['items_max'] ) ) {
			$filters['items_max'] = absint( wp_unslash( $_POST['items_max'] ) );
		}
		if ( ! empty( $_POST['order_note'] ) ) {
			$filters['order_note'] = sanitize_text_field( wp_unslash( $_POST['order_note'] ) );
		}
		if ( ! empty( $_POST['has_refund'] ) ) {
			$filters['has_refund'] = sanitize_text_field( wp_unslash( $_POST['has_refund'] ) );
		}
		if ( ! empty( $_POST['order_count_min'] ) ) {
			$filters['order_count_min'] = absint( wp_unslash( $_POST['order_count_min'] ) );
		}
		if ( ! empty( $_POST['order_count_max'] ) ) {
			$filters['order_count_max'] = absint( wp_unslash( $_POST['order_count_max'] ) );
		}

		// ── Customer tab ──────────────────────────────────────────────
		if ( ! empty( $_POST['country'] ) ) {
			$filters['country'] = sanitize_text_field( wp_unslash( $_POST['country'] ) );
		}
		if ( ! empty( $_POST['city'] ) ) {
			$filters['city'] = sanitize_text_field( wp_unslash( $_POST['city'] ) );
		}
		if ( ! empty( $_POST['state'] ) ) {
			$filters['state'] = sanitize_text_field( wp_unslash( $_POST['state'] ) );
		}
		if ( ! empty( $_POST['customer_type'] ) ) {
			$filters['customer_type'] = sanitize_text_field( wp_unslash( $_POST['customer_type'] ) );
		}
		if ( ! empty( $_POST['registered_from'] ) ) {
			$filters['registered_from'] = sanitize_text_field( wp_unslash( $_POST['registered_from'] ) );
		}
		if ( ! empty( $_POST['registered_to'] ) ) {
			$filters['registered_to'] = sanitize_text_field( wp_unslash( $_POST['registered_to'] ) );
		}
		if ( ! empty( $_POST['churn_days'] ) ) {
			$filters['churn_days'] = absint( wp_unslash( $_POST['churn_days'] ) );
		}
		if ( ! empty( $_POST['one_time_buyer'] ) ) {
			$filters['one_time_buyer'] = sanitize_text_field( wp_unslash( $_POST['one_time_buyer'] ) );
		}
		if ( isset( $_POST['ltv_min'] ) && '' !== $_POST['ltv_min'] ) {
			$filters['ltv_min'] = floatval( wp_unslash( $_POST['ltv_min'] ) );
		}
		if ( isset( $_POST['ltv_max'] ) && '' !== $_POST['ltv_max'] ) {
			$filters['ltv_max'] = floatval( wp_unslash( $_POST['ltv_max'] ) );
		}

		// ── Products tab ──────────────────────────────────────────────
		if ( ! empty( $_POST['product_id'] ) ) {
			$filters['product_id'] = absint( wp_unslash( $_POST['product_id'] ) );
		}
		if ( ! empty( $_POST['product_category'] ) ) {
			$filters['product_category'] = absint( wp_unslash( $_POST['product_category'] ) );
		}
		if ( ! empty( $_POST['sku'] ) ) {
			$filters['sku'] = sanitize_text_field( wp_unslash( $_POST['sku'] ) );
		}
		if ( ! empty( $_POST['product_tag'] ) ) {
			$filters['product_tag'] = absint( wp_unslash( $_POST['product_tag'] ) );
		}
		if ( ! empty( $_POST['coupon_code'] ) ) {
			$filters['coupon_code'] = sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) );
		}

		// ── Financial tab ─────────────────────────────────────────────
		if ( isset( $_POST['amount_from'] ) && '' !== $_POST['amount_from'] ) {
			$filters['amount_from'] = floatval( wp_unslash( $_POST['amount_from'] ) );
		}
		if ( isset( $_POST['amount_to'] ) && '' !== $_POST['amount_to'] ) {
			$filters['amount_to'] = floatval( wp_unslash( $_POST['amount_to'] ) );
		}
		if ( isset( $_POST['discount_min'] ) && '' !== $_POST['discount_min'] ) {
			$filters['discount_min'] = floatval( wp_unslash( $_POST['discount_min'] ) );
		}
		if ( isset( $_POST['discount_max'] ) && '' !== $_POST['discount_max'] ) {
			$filters['discount_max'] = floatval( wp_unslash( $_POST['discount_max'] ) );
		}
		if ( isset( $_POST['shipping_min'] ) && '' !== $_POST['shipping_min'] ) {
			$filters['shipping_min'] = floatval( wp_unslash( $_POST['shipping_min'] ) );
		}
		if ( isset( $_POST['shipping_max'] ) && '' !== $_POST['shipping_max'] ) {
			$filters['shipping_max'] = floatval( wp_unslash( $_POST['shipping_max'] ) );
		}
		if ( ! empty( $_POST['free_shipping'] ) ) {
			$filters['free_shipping'] = sanitize_text_field( wp_unslash( $_POST['free_shipping'] ) );
		}
		if ( isset( $_POST['tax_min'] ) && '' !== $_POST['tax_min'] ) {
			$filters['tax_min'] = floatval( wp_unslash( $_POST['tax_min'] ) );
		}
		if ( isset( $_POST['tax_max'] ) && '' !== $_POST['tax_max'] ) {
			$filters['tax_max'] = floatval( wp_unslash( $_POST['tax_max'] ) );
		}

		// ── Time tab ──────────────────────────────────────────────────
		if ( ! empty( $_POST['last_order_from'] ) ) {
			$filters['last_order_from'] = sanitize_text_field( wp_unslash( $_POST['last_order_from'] ) );
		}
		if ( ! empty( $_POST['last_order_to'] ) ) {
			$filters['last_order_to'] = sanitize_text_field( wp_unslash( $_POST['last_order_to'] ) );
		}
		if ( ! empty( $_POST['active_days'] ) ) {
			$filters['active_days'] = absint( wp_unslash( $_POST['active_days'] ) );
		}
		if ( ! empty( $_POST['day_of_week'] ) ) {
			$filters['day_of_week'] = absint( wp_unslash( $_POST['day_of_week'] ) );
		}

		return $filters;
	}
}
