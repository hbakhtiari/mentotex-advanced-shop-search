<?php

/**
 * Plugin Name:       MentoSearch, Advanced Search for WooCommerce
 * Plugin URI:        https://mentotex.dev/mentosearch
 * Description:       Advanced search and filtering for WooCommerce orders and customers. Build powerful combined queries across products, customers, financial data, and time — right inside wp-admin, no code required.
 * Version:           1.0.0
 * Author:            MentoTex
 * Author URI:        https://mentotex.dev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mentotex-advanced-shop-search
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Tested up to:      7
 * Requires PHP:      8.0
 * Requires Plugins:  woocommerce
 *
 * @package MentoTex_Advanced_Shop_Search
 */

defined('ABSPATH') || exit;

// Plugin constants.
define('MTASS_VERSION', '1.0.0');
define('MTASS_FILE', __FILE__);
define('MTASS_PATH', plugin_dir_path(__FILE__));
define('MTASS_URL', plugin_dir_url(__FILE__));

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
 *
 * This plugin reads directly from the HPOS tables (wc_orders, wc_order_stats,
 * wc_customer_lookup, wc_order_product_lookup, wc_order_addresses) and is fully
 * compatible with custom order tables.
 */
add_action(
    'before_woocommerce_init',
    static function () {
        if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', MTASS_FILE, true);
        }
    }
);

/**
 * PSR-style autoloader for plugin classes.
 *
 * Maps MTASS_Core -> includes/class-mtass-core.php, etc.
 */
spl_autoload_register(
    static function ($class_name) {
        if (0 !== strpos($class_name, 'MTASS_')) {
            return;
        }

        $filename = strtolower(str_replace('_', '-', $class_name));
        $filepath = MTASS_PATH . 'includes/class-' . $filename . '.php';

        if (file_exists($filepath)) {
            require_once $filepath;
        }
    }
);

// Boot the plugin.
MTASS_Core::instance();
