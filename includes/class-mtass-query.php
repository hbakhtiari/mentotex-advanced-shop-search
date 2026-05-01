<?php
/**
 * Query class — all database queries and filter logic.
 *
 * @package MentoTex_Advanced_Shop_Search
 */

defined( 'ABSPATH' ) || exit;

/**
 * MTASS_Query
 *
 * Handles sanitization of filter input, construction of the HPOS query,
 * and caching of filter-dropdown option lists.
 */
class MTASS_Query {

	/**
	 * Execute the query and return matching customer rows.
	 *
	 * @param array $filters Sanitized filters from MTASS_Core::collect_filters_from_post().
	 * @return array Array of row objects from $wpdb->get_results().
	 */
	public function get_results( array $filters = array() ) {
		global $wpdb;

		$where  = array( "o.status != 'trash'", "o.type = 'shop_order'" );
		$having = array();
		$params = array();

		// ── ORDER STATUS ──────────────────────────────────────────────
		if ( ! empty( $filters['order_status'] ) ) {
			$statuses     = array_map(
				static function ( $s ) {
					return ( 0 === strpos( $s, 'wc-' ) ) ? $s : 'wc-' . $s;
				},
				(array) $filters['order_status']
			);
			$placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
			$where[]      = "o.status IN ( $placeholders )";
			$params       = array_merge( $params, $statuses );
		}

		// ── DATE RANGE ────────────────────────────────────────────────
		if ( ! empty( $filters['date_from'] ) ) {
			$where[]  = 'o.date_created_gmt >= %s';
			$params[] = $filters['date_from'] . ' 00:00:00';
		}
		if ( ! empty( $filters['date_to'] ) ) {
			$where[]  = 'o.date_created_gmt <= %s';
			$params[] = $filters['date_to'] . ' 23:59:59';
		}

		// ── PAYMENT METHOD ────────────────────────────────────────────
		if ( ! empty( $filters['payment_method'] ) ) {
			$where[]  = 'o.payment_method = %s';
			$params[] = $filters['payment_method'];
		}

		// ── SHIPPING METHOD ───────────────────────────────────────────
		if ( ! empty( $filters['shipping_method'] ) ) {
			$where[]  = "EXISTS (
				SELECT 1 FROM {$wpdb->prefix}woocommerce_order_items woi_ship
				WHERE woi_ship.order_id = o.id
				AND woi_ship.order_item_type = 'shipping'
				AND woi_ship.order_item_name LIKE %s
			)";
			$params[] = '%' . $wpdb->esc_like( $filters['shipping_method'] ) . '%';
		}

		// ── ITEMS PER ORDER ───────────────────────────────────────────
		if ( ! empty( $filters['items_min'] ) ) {
			$where[]  = 'os.num_items_sold >= %d';
			$params[] = $filters['items_min'];
		}
		if ( ! empty( $filters['items_max'] ) ) {
			$where[]  = 'os.num_items_sold <= %d';
			$params[] = $filters['items_max'];
		}

		// ── ORDER NOTE ────────────────────────────────────────────────
		if ( ! empty( $filters['order_note'] ) ) {
			$where[]  = 'o.customer_note LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $filters['order_note'] ) . '%';
		}

		// ── HAS REFUND ────────────────────────────────────────────────
		if ( ! empty( $filters['has_refund'] ) ) {
			if ( 'yes' === $filters['has_refund'] ) {
				$where[] = "EXISTS (
					SELECT 1 FROM {$wpdb->prefix}wc_orders refund
					WHERE refund.parent_order_id = o.id
					AND refund.type = 'shop_order_refund'
				)";
			} else {
				$where[] = "NOT EXISTS (
					SELECT 1 FROM {$wpdb->prefix}wc_orders refund
					WHERE refund.parent_order_id = o.id
					AND refund.type = 'shop_order_refund'
				)";
			}
		}

		// ── AMOUNT RANGE ──────────────────────────────────────────────
		if ( isset( $filters['amount_from'] ) ) {
			$where[]  = 'os.total_sales >= %f';
			$params[] = $filters['amount_from'];
		}
		if ( isset( $filters['amount_to'] ) ) {
			$where[]  = 'os.total_sales <= %f';
			$params[] = $filters['amount_to'];
		}

		// ── DISCOUNT RANGE ────────────────────────────────────────────
		if ( isset( $filters['discount_min'] ) ) {
			$where[]  = 'os.total_sales - os.net_total >= %f';
			$params[] = $filters['discount_min'];
		}
		if ( isset( $filters['discount_max'] ) ) {
			$where[]  = 'os.total_sales - os.net_total <= %f';
			$params[] = $filters['discount_max'];
		}

		// ── SHIPPING COST ─────────────────────────────────────────────
		if ( isset( $filters['shipping_min'] ) ) {
			$where[]  = 'os.shipping_total >= %f';
			$params[] = $filters['shipping_min'];
		}
		if ( isset( $filters['shipping_max'] ) ) {
			$where[]  = 'os.shipping_total <= %f';
			$params[] = $filters['shipping_max'];
		}

		// ── FREE SHIPPING ─────────────────────────────────────────────
		if ( ! empty( $filters['free_shipping'] ) ) {
			if ( 'yes' === $filters['free_shipping'] ) {
				$where[] = 'os.shipping_total = 0';
			} else {
				$where[] = 'os.shipping_total > 0';
			}
		}

		// ── TAX RANGE ─────────────────────────────────────────────────
		if ( isset( $filters['tax_min'] ) ) {
			$where[]  = 'os.tax_total >= %f';
			$params[] = $filters['tax_min'];
		}
		if ( isset( $filters['tax_max'] ) ) {
			$where[]  = 'os.tax_total <= %f';
			$params[] = $filters['tax_max'];
		}

		// ── COUNTRY ───────────────────────────────────────────────────
		if ( ! empty( $filters['country'] ) ) {
			$where[]  = 'cl.country = %s';
			$params[] = strtoupper( $filters['country'] );
		}

		// ── CITY ──────────────────────────────────────────────────────
		if ( ! empty( $filters['city'] ) ) {
			$where[]  = 'cl.city LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $filters['city'] ) . '%';
		}

		// ── STATE ─────────────────────────────────────────────────────
		if ( ! empty( $filters['state'] ) ) {
			$where[]  = 'cl.state LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $filters['state'] ) . '%';
		}

		// ── CUSTOMER TYPE ─────────────────────────────────────────────
		if ( ! empty( $filters['customer_type'] ) ) {
			if ( 'guest' === $filters['customer_type'] ) {
				$where[] = 'cl.user_id IS NULL';
			} else {
				$where[] = 'cl.user_id IS NOT NULL';
			}
		}

		// ── REGISTRATION DATE ─────────────────────────────────────────
		if ( ! empty( $filters['registered_from'] ) ) {
			$where[]  = 'cl.date_registered >= %s';
			$params[] = $filters['registered_from'] . ' 00:00:00';
		}
		if ( ! empty( $filters['registered_to'] ) ) {
			$where[]  = 'cl.date_registered <= %s';
			$params[] = $filters['registered_to'] . ' 23:59:59';
		}

		// ── CHURN RISK ────────────────────────────────────────────────
		if ( ! empty( $filters['churn_days'] ) ) {
			$where[]  = 'os.date_created_gmt <= %s';
			$params[] = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $filters['churn_days'] . ' days' ) );
		}

		// ── ACTIVE IN LAST X DAYS ─────────────────────────────────────
		if ( ! empty( $filters['active_days'] ) ) {
			$where[]  = 'os.date_created_gmt >= %s';
			$params[] = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $filters['active_days'] . ' days' ) );
		}

		// ── LAST ORDER DATE RANGE ─────────────────────────────────────
		if ( ! empty( $filters['last_order_from'] ) ) {
			$where[]  = 'os.date_created_gmt >= %s';
			$params[] = $filters['last_order_from'] . ' 00:00:00';
		}
		if ( ! empty( $filters['last_order_to'] ) ) {
			$where[]  = 'os.date_created_gmt <= %s';
			$params[] = $filters['last_order_to'] . ' 23:59:59';
		}

		// ── DAY OF WEEK ───────────────────────────────────────────────
		if ( ! empty( $filters['day_of_week'] ) ) {
			$where[]  = 'DAYOFWEEK( o.date_created_gmt ) = %d';
			$params[] = absint( $filters['day_of_week'] );
		}

		// ── PRODUCT ID ────────────────────────────────────────────────
		if ( ! empty( $filters['product_id'] ) ) {
			$where[]  = "EXISTS (
				SELECT 1 FROM {$wpdb->prefix}wc_order_product_lookup opl
				WHERE opl.order_id = o.id
				AND opl.product_id = %d
			)";
			$params[] = $filters['product_id'];
		}

		// ── PRODUCT CATEGORY ──────────────────────────────────────────
		if ( ! empty( $filters['product_category'] ) ) {
			$where[]  = "EXISTS (
				SELECT 1 FROM {$wpdb->prefix}wc_order_product_lookup opl_cat
				INNER JOIN {$wpdb->prefix}term_relationships tr
					ON tr.object_id = opl_cat.product_id
				INNER JOIN {$wpdb->prefix}term_taxonomy tt
					ON tt.term_taxonomy_id = tr.term_taxonomy_id
					AND tt.taxonomy = 'product_cat'
					AND tt.term_id = %d
				WHERE opl_cat.order_id = o.id
			)";
			$params[] = $filters['product_category'];
		}

		// ── SKU ───────────────────────────────────────────────────────
		if ( ! empty( $filters['sku'] ) ) {
			$where[]  = "EXISTS (
				SELECT 1 FROM {$wpdb->prefix}wc_order_product_lookup opl_sku
				INNER JOIN {$wpdb->prefix}postmeta pm
					ON pm.post_id = opl_sku.product_id
					AND pm.meta_key = '_sku'
					AND pm.meta_value LIKE %s
				WHERE opl_sku.order_id = o.id
			)";
			$params[] = '%' . $wpdb->esc_like( $filters['sku'] ) . '%';
		}

		// ── PRODUCT TAG ───────────────────────────────────────────────
		if ( ! empty( $filters['product_tag'] ) ) {
			$where[]  = "EXISTS (
				SELECT 1 FROM {$wpdb->prefix}wc_order_product_lookup opl_tag
				INNER JOIN {$wpdb->prefix}term_relationships tr_tag
					ON tr_tag.object_id = opl_tag.product_id
				INNER JOIN {$wpdb->prefix}term_taxonomy tt_tag
					ON tt_tag.term_taxonomy_id = tr_tag.term_taxonomy_id
					AND tt_tag.taxonomy = 'product_tag'
					AND tt_tag.term_id = %d
				WHERE opl_tag.order_id = o.id
			)";
			$params[] = $filters['product_tag'];
		}

		// ── COUPON ────────────────────────────────────────────────────
		if ( ! empty( $filters['coupon_code'] ) ) {
			$where[]  = "EXISTS (
				SELECT 1 FROM {$wpdb->prefix}woocommerce_order_items woi_coupon
				WHERE woi_coupon.order_id = o.id
				AND woi_coupon.order_item_type = 'coupon'
				AND woi_coupon.order_item_name LIKE %s
			)";
			$params[] = '%' . $wpdb->esc_like( $filters['coupon_code'] ) . '%';
		}

		// ── LIFETIME VALUE ────────────────────────────────────────────
		if ( isset( $filters['ltv_min'] ) ) {
			$having[] = $wpdb->prepare( 'total_spent >= %f', $filters['ltv_min'] );
		}
		if ( isset( $filters['ltv_max'] ) ) {
			$having[] = $wpdb->prepare( 'total_spent <= %f', $filters['ltv_max'] );
		}

		// ── ORDER COUNT ───────────────────────────────────────────────
		if ( ! empty( $filters['order_count_min'] ) ) {
			$having[] = $wpdb->prepare( 'order_count >= %d', absint( $filters['order_count_min'] ) );
		}
		if ( ! empty( $filters['order_count_max'] ) ) {
			$having[] = $wpdb->prepare( 'order_count <= %d', absint( $filters['order_count_max'] ) );
		}

		// ── ONE TIME BUYER ────────────────────────────────────────────
		if ( ! empty( $filters['one_time_buyer'] ) && 'yes' === $filters['one_time_buyer'] ) {
			$having[] = 'order_count = 1';
		}

		// ── ASSEMBLE SQL ──────────────────────────────────────────────
		$where_sql = implode( ' AND ', $where );

		$sql = "
			SELECT
				cl.customer_id,
				cl.user_id,
				cl.email,
				cl.country,
				cl.city,
				cl.state,

				CONCAT(
					COALESCE( addr.first_name, '' ),
					' ',
					COALESCE( addr.last_name, '' )
				) AS full_name,

				COUNT( DISTINCT o.id )                                                        AS order_count,
				SUM( os.total_sales )                                                         AS total_spent,
				MIN( o.date_created_gmt )                                                     AS first_order_date,
				MAX( o.date_created_gmt )                                                     AS last_order_date,
				GROUP_CONCAT( DISTINCT o.id ORDER BY o.date_created_gmt DESC SEPARATOR ',' ) AS order_ids

			FROM {$wpdb->prefix}wc_orders o
			LEFT JOIN {$wpdb->prefix}wc_order_stats os
				ON os.order_id = o.id
			LEFT JOIN {$wpdb->prefix}wc_customer_lookup cl
				ON cl.customer_id = os.customer_id

			LEFT JOIN {$wpdb->prefix}wc_order_addresses addr
				ON addr.order_id = (
					SELECT o2.id
					FROM {$wpdb->prefix}wc_orders o2
					INNER JOIN {$wpdb->prefix}wc_order_stats os2
						ON os2.order_id = o2.id
						AND os2.customer_id = cl.customer_id
					WHERE o2.type = 'shop_order'
					AND o2.status != 'trash'
					ORDER BY o2.date_created_gmt DESC
					LIMIT 1
				)
				AND addr.address_type = 'billing'

			WHERE {$where_sql}
			GROUP BY cl.customer_id
		";

		if ( ! empty( $having ) ) {
			$sql .= ' HAVING ' . implode( ' AND ', $having );
		}

		$sql .= ' ORDER BY total_spent DESC LIMIT %d';
		$params[] = 500;

		// $sql is always prepared: every dynamic value lives in $params as a
		// %s/%d/%f placeholder, including the LIMIT. The base WHERE clause
		// contains only hard-coded constants.
		$prepared = $wpdb->prepare( $sql, $params ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return $wpdb->get_results( $prepared ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
	}

	/**
	 * Get a cached list of published products for the dropdown.
	 *
	 * @return int[] Array of product IDs (max 200).
	 */
	public function get_product_options() {
		$cached = get_transient( 'mtass_product_list' );
		if ( false !== $cached ) {
			return (array) $cached;
		}

		$products = wc_get_products(
			array(
				'limit'  => 200,
				'status' => 'publish',
				'return' => 'ids',
			)
		);

		set_transient( 'mtass_product_list', $products, HOUR_IN_SECONDS );

		return $products;
	}

	/**
	 * Get a cached list of product categories for the dropdown.
	 *
	 * @return WP_Term[]
	 */
	public function get_category_options() {
		$cached = get_transient( 'mtass_category_list' );
		if ( false !== $cached ) {
			return (array) $cached;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
			)
		);

		if ( is_wp_error( $terms ) ) {
			return array();
		}

		set_transient( 'mtass_category_list', $terms, HOUR_IN_SECONDS );

		return $terms;
	}

	/**
	 * Get a cached list of product tags for the dropdown.
	 *
	 * @return WP_Term[]
	 */
	public function get_tag_options() {
		$cached = get_transient( 'mtass_tag_list' );
		if ( false !== $cached ) {
			return (array) $cached;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_tag',
				'hide_empty' => true,
			)
		);

		if ( is_wp_error( $terms ) ) {
			return array();
		}

		set_transient( 'mtass_tag_list', $terms, HOUR_IN_SECONDS );

		return $terms;
	}
}
