<?php
/**
 * Uninstall handler — fired when the plugin is deleted via the admin screen.
 *
 * Removes every option and transient the plugin may have written during its
 * lifetime. The plugin creates no custom tables, so no table drops are needed.
 *
 * @package MentoTex_Advanced_Shop_Search
 */

// Exit if not called by WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Options (none are set in v1.0.0, but listed for forward compatibility).
delete_option( 'mtass_version' );
delete_option( 'mtass_settings' );

// Transients written by MTASS_Query for dropdown caching.
delete_transient( 'mtass_product_list' );
delete_transient( 'mtass_category_list' );
delete_transient( 'mtass_tag_list' );
