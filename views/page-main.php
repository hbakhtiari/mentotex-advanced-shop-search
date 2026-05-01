<?php
/**
 * Admin page view — filter form with five tabs and the results table.
 *
 * @package MentoTex_Advanced_Shop_Search
 *
 * @var array|null  $results       Query results or null if no search yet.
 * @var MTASS_Query $query_handler Query helper (used for dropdown options).
 * @var MTASS_Table $table_handler Table renderer instance.
 */

defined( 'ABSPATH' ) || exit;

/*
 * The entire view body is wrapped in an anonymous function so that every
 * local variable (template helpers, foreach iterators, option lists) is
 * function-scoped rather than leaking into the including file's scope.
 * This keeps Plugin Check's PrefixAllGlobals rule satisfied while keeping
 * the template readable as plain PHP-in-HTML.
 */
( static function ( $results, MTASS_Query $query_handler, MTASS_Table $table_handler ) {

	/*
	 * Establish a single nonce-verified flag. Every individual $_POST read
	 * below is guarded by this flag AND wrapped inline in the WordPress
	 * sanitization function that fits the field's data type. No bulk capture
	 * of $_POST is performed.
	 */
	$is_verified = isset( $_POST['mtass_nonce'] )
		&& wp_verify_nonce( sanitize_key( wp_unslash( $_POST['mtass_nonce'] ) ), 'mtass_search' );

	$statuses = wc_get_order_statuses();
	$gateways = WC()->payment_gateways()->get_available_payment_gateways();

	$days_of_week = array(
		'1' => __( 'Monday', 'mentotex-advanced-shop-search' ),
		'2' => __( 'Tuesday', 'mentotex-advanced-shop-search' ),
		'3' => __( 'Wednesday', 'mentotex-advanced-shop-search' ),
		'4' => __( 'Thursday', 'mentotex-advanced-shop-search' ),
		'5' => __( 'Friday', 'mentotex-advanced-shop-search' ),
		'6' => __( 'Saturday', 'mentotex-advanced-shop-search' ),
		'7' => __( 'Sunday', 'mentotex-advanced-shop-search' ),
	);
	?>
<div class="wrap mtass-wrap">

	<h1 class="wp-heading-inline">
		<?php esc_html_e( 'Advanced Shop Search', 'mentotex-advanced-shop-search' ); ?>
	</h1>
	<span class="mtass-version">v<?php echo esc_html( MTASS_VERSION ); ?></span>

	<hr class="wp-header-end">

	<form method="post" action="" id="mtass-form">

		<?php wp_nonce_field( 'mtass_search', 'mtass_nonce' ); ?>

		<div class="mtass-search-tip">
			<span class="dashicons dashicons-lightbulb mtass-tip-icon" aria-hidden="true"></span>
			<p>
				<?php esc_html_e( 'Use filters across multiple tabs to build powerful combined searches. For example: filter by', 'mentotex-advanced-shop-search' ); ?>
				<strong><?php esc_html_e( 'Product', 'mentotex-advanced-shop-search' ); ?></strong> +
				<strong><?php esc_html_e( 'Country', 'mentotex-advanced-shop-search' ); ?></strong> +
				<strong><?php esc_html_e( 'Date Range', 'mentotex-advanced-shop-search' ); ?></strong>
				<?php esc_html_e( 'all at once. Active filters are highlighted with a', 'mentotex-advanced-shop-search' ); ?>
				<span class="mtass-tip-dot" aria-hidden="true">●</span>
				<?php esc_html_e( 'on each tab.', 'mentotex-advanced-shop-search' ); ?>
			</p>
		</div>

		<!-- Tab Navigation -->
		<div class="mtass-tabs" role="tablist">
			<button type="button" class="mtass-tab active" data-tab="orders" role="tab">
				<span class="dashicons dashicons-cart" aria-hidden="true"></span>
				<?php esc_html_e( 'Orders', 'mentotex-advanced-shop-search' ); ?>
			</button>
			<button type="button" class="mtass-tab" data-tab="customer" role="tab">
				<span class="dashicons dashicons-admin-users" aria-hidden="true"></span>
				<?php esc_html_e( 'Customer', 'mentotex-advanced-shop-search' ); ?>
			</button>
			<button type="button" class="mtass-tab" data-tab="products" role="tab">
				<span class="dashicons dashicons-products" aria-hidden="true"></span>
				<?php esc_html_e( 'Products', 'mentotex-advanced-shop-search' ); ?>
			</button>
			<button type="button" class="mtass-tab" data-tab="financial" role="tab">
				<span class="dashicons dashicons-money-alt" aria-hidden="true"></span>
				<?php esc_html_e( 'Financial', 'mentotex-advanced-shop-search' ); ?>
			</button>
			<button type="button" class="mtass-tab" data-tab="time" role="tab">
				<span class="dashicons dashicons-clock" aria-hidden="true"></span>
				<?php esc_html_e( 'Time', 'mentotex-advanced-shop-search' ); ?>
			</button>
		</div>

		<!-- TAB: Orders -->
		<div class="mtass-tab-panel active" data-panel="orders">
			<div class="mtass-filters-grid">

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Order Status', 'mentotex-advanced-shop-search' ); ?></label>
					<select name="order_status[]" class="mtass-select" multiple>
						<?php
						$selected_statuses = $is_verified && isset( $_POST['order_status'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['order_status'] ) ) : array();
						foreach ( $statuses as $value => $label ) :
							?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php echo in_array( $value, $selected_statuses, true ) ? 'selected' : ''; ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<span class="mtass-hint"><?php esc_html_e( 'Hold Ctrl / Cmd to select multiple', 'mentotex-advanced-shop-search' ); ?></span>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Order Date Range', 'mentotex-advanced-shop-search' ); ?></label>
					<div class="mtass-input-row">
						<input type="date" name="date_from" class="mtass-input"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['date_from'] ) ? sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) : '' ) ); ?>">
						<span class="mtass-separator">→</span>
						<input type="date" name="date_to" class="mtass-input"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['date_to'] ) ? sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) : '' ) ); ?>">
					</div>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Payment Method', 'mentotex-advanced-shop-search' ); ?></label>
					<select name="payment_method" class="mtass-select">
						<option value=""><?php esc_html_e( '— Any Method —', 'mentotex-advanced-shop-search' ); ?></option>
						<?php
						foreach ( $gateways as $gateway ) :
							$is_selected = $is_verified && isset( $_POST['payment_method'] ) && sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ) === $gateway->id;
							?>
							<option value="<?php echo esc_attr( $gateway->id ); ?>" <?php selected( $is_selected ); ?>>
								<?php echo esc_html( $gateway->get_title() ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Shipping Method', 'mentotex-advanced-shop-search' ); ?></label>
					<input type="text" name="shipping_method" class="mtass-input"
						placeholder="<?php esc_attr_e( 'e.g. flat_rate, free_shipping', 'mentotex-advanced-shop-search' ); ?>"
						value="<?php echo esc_attr( ( $is_verified && isset( $_POST['shipping_method'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_method'] ) ) : '' ) ); ?>">
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Items Per Order', 'mentotex-advanced-shop-search' ); ?></label>
					<div class="mtass-input-row">
						<input type="number" name="items_min" class="mtass-input" placeholder="<?php esc_attr_e( 'Min', 'mentotex-advanced-shop-search' ); ?>" min="1"
							value="<?php echo esc_attr( ( $is_verified && ! empty( $_POST['items_min'] ) ? absint( wp_unslash( $_POST['items_min'] ) ) : '' ) ); ?>">
						<span class="mtass-separator">→</span>
						<input type="number" name="items_max" class="mtass-input" placeholder="<?php esc_attr_e( 'Max', 'mentotex-advanced-shop-search' ); ?>" min="1"
							value="<?php echo esc_attr( ( $is_verified && ! empty( $_POST['items_max'] ) ? absint( wp_unslash( $_POST['items_max'] ) ) : '' ) ); ?>">
					</div>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Order Note Contains', 'mentotex-advanced-shop-search' ); ?></label>
					<input type="text" name="order_note" class="mtass-input"
						placeholder="<?php esc_attr_e( 'Keyword in order note', 'mentotex-advanced-shop-search' ); ?>"
						value="<?php echo esc_attr( ( $is_verified && isset( $_POST['order_note'] ) ? sanitize_text_field( wp_unslash( $_POST['order_note'] ) ) : '' ) ); ?>">
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Refund Status', 'mentotex-advanced-shop-search' ); ?></label>
					<select name="has_refund" class="mtass-select">
						<option value=""><?php esc_html_e( '— Any —', 'mentotex-advanced-shop-search' ); ?></option>
						<option value="yes" <?php selected( ( $is_verified && isset( $_POST['has_refund'] ) ? sanitize_text_field( wp_unslash( $_POST['has_refund'] ) ) : '' ), 'yes' ); ?>>
							<?php esc_html_e( 'Has Refund', 'mentotex-advanced-shop-search' ); ?>
						</option>
						<option value="no" <?php selected( ( $is_verified && isset( $_POST['has_refund'] ) ? sanitize_text_field( wp_unslash( $_POST['has_refund'] ) ) : '' ), 'no' ); ?>>
							<?php esc_html_e( 'No Refund', 'mentotex-advanced-shop-search' ); ?>
						</option>
					</select>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Number of Orders (Lifetime)', 'mentotex-advanced-shop-search' ); ?></label>
					<div class="mtass-input-row">
						<input type="number" name="order_count_min" class="mtass-input" placeholder="<?php esc_attr_e( 'Min', 'mentotex-advanced-shop-search' ); ?>" min="1"
							value="<?php echo esc_attr( ( $is_verified && ! empty( $_POST['order_count_min'] ) ? absint( wp_unslash( $_POST['order_count_min'] ) ) : '' ) ); ?>">
						<span class="mtass-separator">→</span>
						<input type="number" name="order_count_max" class="mtass-input" placeholder="<?php esc_attr_e( 'Max', 'mentotex-advanced-shop-search' ); ?>" min="1"
							value="<?php echo esc_attr( ( $is_verified && ! empty( $_POST['order_count_max'] ) ? absint( wp_unslash( $_POST['order_count_max'] ) ) : '' ) ); ?>">
					</div>
				</div>

			</div>
		</div>

		<!-- TAB: Customer -->
		<div class="mtass-tab-panel" data-panel="customer">
			<div class="mtass-filters-grid">

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Country', 'mentotex-advanced-shop-search' ); ?></label>
					<select name="country" class="mtass-select">
						<option value=""><?php esc_html_e( '— Any Country —', 'mentotex-advanced-shop-search' ); ?></option>
						<?php
						$countries        = WC()->countries->get_countries();
						$selected_country = ( $is_verified && isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '' );
						foreach ( $countries as $code => $name ) :
							?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $selected_country, $code ); ?>>
								<?php echo esc_html( $name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'City', 'mentotex-advanced-shop-search' ); ?></label>
					<input type="text" name="city" class="mtass-input"
						placeholder="<?php esc_attr_e( 'e.g. Berlin', 'mentotex-advanced-shop-search' ); ?>"
						value="<?php echo esc_attr( ( $is_verified && isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '' ) ); ?>">
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'State / Province', 'mentotex-advanced-shop-search' ); ?></label>
					<input type="text" name="state" class="mtass-input"
						placeholder="<?php esc_attr_e( 'e.g. Bavaria', 'mentotex-advanced-shop-search' ); ?>"
						value="<?php echo esc_attr( ( $is_verified && isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '' ) ); ?>">
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Customer Type', 'mentotex-advanced-shop-search' ); ?></label>
					<select name="customer_type" class="mtass-select">
						<option value=""><?php esc_html_e( '— Any —', 'mentotex-advanced-shop-search' ); ?></option>
						<option value="registered" <?php selected( ( $is_verified && isset( $_POST['customer_type'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_type'] ) ) : '' ), 'registered' ); ?>>
							<?php esc_html_e( 'Registered', 'mentotex-advanced-shop-search' ); ?>
						</option>
						<option value="guest" <?php selected( ( $is_verified && isset( $_POST['customer_type'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_type'] ) ) : '' ), 'guest' ); ?>>
							<?php esc_html_e( 'Guest', 'mentotex-advanced-shop-search' ); ?>
						</option>
					</select>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Registration Date', 'mentotex-advanced-shop-search' ); ?></label>
					<div class="mtass-input-row">
						<input type="date" name="registered_from" class="mtass-input"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['registered_from'] ) ? sanitize_text_field( wp_unslash( $_POST['registered_from'] ) ) : '' ) ); ?>">
						<span class="mtass-separator">→</span>
						<input type="date" name="registered_to" class="mtass-input"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['registered_to'] ) ? sanitize_text_field( wp_unslash( $_POST['registered_to'] ) ) : '' ) ); ?>">
					</div>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'No Order In Last X Days', 'mentotex-advanced-shop-search' ); ?></label>
					<input type="number" name="churn_days" class="mtass-input"
						placeholder="<?php esc_attr_e( 'e.g. 90', 'mentotex-advanced-shop-search' ); ?>" min="1"
						value="<?php echo esc_attr( ( $is_verified && ! empty( $_POST['churn_days'] ) ? absint( wp_unslash( $_POST['churn_days'] ) ) : '' ) ); ?>">
					<span class="mtass-hint"><?php esc_html_e( 'Customers who have not ordered in this many days', 'mentotex-advanced-shop-search' ); ?></span>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'One-Time Buyers Only', 'mentotex-advanced-shop-search' ); ?></label>
					<select name="one_time_buyer" class="mtass-select">
						<option value=""><?php esc_html_e( '— Any —', 'mentotex-advanced-shop-search' ); ?></option>
						<option value="yes" <?php selected( ( $is_verified && isset( $_POST['one_time_buyer'] ) ? sanitize_text_field( wp_unslash( $_POST['one_time_buyer'] ) ) : '' ), 'yes' ); ?>>
							<?php esc_html_e( 'Yes — ordered exactly once', 'mentotex-advanced-shop-search' ); ?>
						</option>
					</select>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Lifetime Value (Total Spent)', 'mentotex-advanced-shop-search' ); ?></label>
					<div class="mtass-input-row">
						<input type="number" name="ltv_min" class="mtass-input" placeholder="<?php esc_attr_e( 'Min', 'mentotex-advanced-shop-search' ); ?>" min="0" step="0.01"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['ltv_min'] ) && '' !== $_POST['ltv_min'] ? floatval( wp_unslash( $_POST['ltv_min'] ) ) : '' ) ); ?>">
						<span class="mtass-separator">→</span>
						<input type="number" name="ltv_max" class="mtass-input" placeholder="<?php esc_attr_e( 'Max', 'mentotex-advanced-shop-search' ); ?>" min="0" step="0.01"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['ltv_max'] ) && '' !== $_POST['ltv_max'] ? floatval( wp_unslash( $_POST['ltv_max'] ) ) : '' ) ); ?>">
					</div>
				</div>

			</div>
		</div>

		<!-- TAB: Products -->
		<div class="mtass-tab-panel" data-panel="products">
			<div class="mtass-filters-grid">

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Product Purchased', 'mentotex-advanced-shop-search' ); ?></label>
					<select name="product_id" class="mtass-select">
						<option value=""><?php esc_html_e( '— Any Product —', 'mentotex-advanced-shop-search' ); ?></option>
						<?php
						foreach ( $query_handler->get_product_options() as $product_id ) :
							$product = wc_get_product( $product_id );
							if ( ! $product ) {
								continue;
							}
							$is_selected = $is_verified && ! empty( $_POST['product_id'] ) && absint( wp_unslash( $_POST['product_id'] ) ) === $product->get_id();
							?>
							<option value="<?php echo esc_attr( $product->get_id() ); ?>" <?php selected( $is_selected ); ?>>
								<?php echo esc_html( $product->get_name() ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Product Category', 'mentotex-advanced-shop-search' ); ?></label>
					<select name="product_category" class="mtass-select">
						<option value=""><?php esc_html_e( '— Any Category —', 'mentotex-advanced-shop-search' ); ?></option>
						<?php
						foreach ( $query_handler->get_category_options() as $cat ) :
							$is_selected = $is_verified && ! empty( $_POST['product_category'] ) && absint( wp_unslash( $_POST['product_category'] ) ) === $cat->term_id;
							?>
							<option value="<?php echo esc_attr( $cat->term_id ); ?>" <?php selected( $is_selected ); ?>>
								<?php echo esc_html( $cat->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'SKU', 'mentotex-advanced-shop-search' ); ?></label>
					<input type="text" name="sku" class="mtass-input"
						placeholder="<?php esc_attr_e( 'Enter SKU', 'mentotex-advanced-shop-search' ); ?>"
						value="<?php echo esc_attr( ( $is_verified && isset( $_POST['sku'] ) ? sanitize_text_field( wp_unslash( $_POST['sku'] ) ) : '' ) ); ?>">
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Product Tag', 'mentotex-advanced-shop-search' ); ?></label>
					<select name="product_tag" class="mtass-select">
						<option value=""><?php esc_html_e( '— Any Tag —', 'mentotex-advanced-shop-search' ); ?></option>
						<?php
						foreach ( $query_handler->get_tag_options() as $tag ) :
							$is_selected = $is_verified && ! empty( $_POST['product_tag'] ) && absint( wp_unslash( $_POST['product_tag'] ) ) === $tag->term_id;
							?>
							<option value="<?php echo esc_attr( $tag->term_id ); ?>" <?php selected( $is_selected ); ?>>
								<?php echo esc_html( $tag->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Coupon Used', 'mentotex-advanced-shop-search' ); ?></label>
					<input type="text" name="coupon_code" class="mtass-input"
						placeholder="<?php esc_attr_e( 'Enter coupon code', 'mentotex-advanced-shop-search' ); ?>"
						value="<?php echo esc_attr( ( $is_verified && isset( $_POST['coupon_code'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) : '' ) ); ?>">
				</div>

			</div>
		</div>

		<!-- TAB: Financial -->
		<div class="mtass-tab-panel" data-panel="financial">
			<div class="mtass-filters-grid">

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Order Total', 'mentotex-advanced-shop-search' ); ?></label>
					<div class="mtass-input-row">
						<input type="number" name="amount_from" class="mtass-input" placeholder="<?php esc_attr_e( 'Min', 'mentotex-advanced-shop-search' ); ?>" min="0" step="0.01"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['amount_from'] ) && '' !== $_POST['amount_from'] ? floatval( wp_unslash( $_POST['amount_from'] ) ) : '' ) ); ?>">
						<span class="mtass-separator">→</span>
						<input type="number" name="amount_to" class="mtass-input" placeholder="<?php esc_attr_e( 'Max', 'mentotex-advanced-shop-search' ); ?>" min="0" step="0.01"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['amount_to'] ) && '' !== $_POST['amount_to'] ? floatval( wp_unslash( $_POST['amount_to'] ) ) : '' ) ); ?>">
					</div>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Discount Amount', 'mentotex-advanced-shop-search' ); ?></label>
					<div class="mtass-input-row">
						<input type="number" name="discount_min" class="mtass-input" placeholder="<?php esc_attr_e( 'Min', 'mentotex-advanced-shop-search' ); ?>" min="0" step="0.01"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['discount_min'] ) && '' !== $_POST['discount_min'] ? floatval( wp_unslash( $_POST['discount_min'] ) ) : '' ) ); ?>">
						<span class="mtass-separator">→</span>
						<input type="number" name="discount_max" class="mtass-input" placeholder="<?php esc_attr_e( 'Max', 'mentotex-advanced-shop-search' ); ?>" min="0" step="0.01"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['discount_max'] ) && '' !== $_POST['discount_max'] ? floatval( wp_unslash( $_POST['discount_max'] ) ) : '' ) ); ?>">
					</div>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Shipping Cost', 'mentotex-advanced-shop-search' ); ?></label>
					<div class="mtass-input-row">
						<input type="number" name="shipping_min" class="mtass-input" placeholder="<?php esc_attr_e( 'Min', 'mentotex-advanced-shop-search' ); ?>" min="0" step="0.01"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['shipping_min'] ) && '' !== $_POST['shipping_min'] ? floatval( wp_unslash( $_POST['shipping_min'] ) ) : '' ) ); ?>">
						<span class="mtass-separator">→</span>
						<input type="number" name="shipping_max" class="mtass-input" placeholder="<?php esc_attr_e( 'Max', 'mentotex-advanced-shop-search' ); ?>" min="0" step="0.01"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['shipping_max'] ) && '' !== $_POST['shipping_max'] ? floatval( wp_unslash( $_POST['shipping_max'] ) ) : '' ) ); ?>">
					</div>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Free Shipping', 'mentotex-advanced-shop-search' ); ?></label>
					<select name="free_shipping" class="mtass-select">
						<option value=""><?php esc_html_e( '— Any —', 'mentotex-advanced-shop-search' ); ?></option>
						<option value="yes" <?php selected( ( $is_verified && isset( $_POST['free_shipping'] ) ? sanitize_text_field( wp_unslash( $_POST['free_shipping'] ) ) : '' ), 'yes' ); ?>>
							<?php esc_html_e( 'Free Shipping Only', 'mentotex-advanced-shop-search' ); ?>
						</option>
						<option value="no" <?php selected( ( $is_verified && isset( $_POST['free_shipping'] ) ? sanitize_text_field( wp_unslash( $_POST['free_shipping'] ) ) : '' ), 'no' ); ?>>
							<?php esc_html_e( 'Paid Shipping Only', 'mentotex-advanced-shop-search' ); ?>
						</option>
					</select>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Tax Amount', 'mentotex-advanced-shop-search' ); ?></label>
					<div class="mtass-input-row">
						<input type="number" name="tax_min" class="mtass-input" placeholder="<?php esc_attr_e( 'Min', 'mentotex-advanced-shop-search' ); ?>" min="0" step="0.01"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['tax_min'] ) && '' !== $_POST['tax_min'] ? floatval( wp_unslash( $_POST['tax_min'] ) ) : '' ) ); ?>">
						<span class="mtass-separator">→</span>
						<input type="number" name="tax_max" class="mtass-input" placeholder="<?php esc_attr_e( 'Max', 'mentotex-advanced-shop-search' ); ?>" min="0" step="0.01"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['tax_max'] ) && '' !== $_POST['tax_max'] ? floatval( wp_unslash( $_POST['tax_max'] ) ) : '' ) ); ?>">
					</div>
				</div>

			</div>
		</div>

		<!-- TAB: Time -->
		<div class="mtass-tab-panel" data-panel="time">
			<div class="mtass-filters-grid">

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Last Order Date Range', 'mentotex-advanced-shop-search' ); ?></label>
					<div class="mtass-input-row">
						<input type="date" name="last_order_from" class="mtass-input"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['last_order_from'] ) ? sanitize_text_field( wp_unslash( $_POST['last_order_from'] ) ) : '' ) ); ?>">
						<span class="mtass-separator">→</span>
						<input type="date" name="last_order_to" class="mtass-input"
							value="<?php echo esc_attr( ( $is_verified && isset( $_POST['last_order_to'] ) ? sanitize_text_field( wp_unslash( $_POST['last_order_to'] ) ) : '' ) ); ?>">
					</div>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Ordered In Last X Days', 'mentotex-advanced-shop-search' ); ?></label>
					<input type="number" name="active_days" class="mtass-input"
						placeholder="<?php esc_attr_e( 'e.g. 30', 'mentotex-advanced-shop-search' ); ?>" min="1"
						value="<?php echo esc_attr( ( $is_verified && ! empty( $_POST['active_days'] ) ? absint( wp_unslash( $_POST['active_days'] ) ) : '' ) ); ?>">
					<span class="mtass-hint"><?php esc_html_e( 'Customers who ordered within this many days', 'mentotex-advanced-shop-search' ); ?></span>
				</div>

				<div class="mtass-filter-group">
					<label><?php esc_html_e( 'Day of Week Ordered', 'mentotex-advanced-shop-search' ); ?></label>
					<select name="day_of_week" class="mtass-select">
						<option value=""><?php esc_html_e( '— Any Day —', 'mentotex-advanced-shop-search' ); ?></option>
						<?php foreach ( $days_of_week as $num => $day ) : ?>
							<option value="<?php echo esc_attr( $num ); ?>" <?php selected( ( $is_verified && ! empty( $_POST['day_of_week'] ) ? absint( wp_unslash( $_POST['day_of_week'] ) ) : 0 ), $num ); ?>>
								<?php echo esc_html( $day ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

			</div>
		</div>

		<!-- Action Buttons -->
		<div class="mtass-actions">
			<button type="submit" name="mtass_search" value="1" class="button button-primary button-large">
				<?php esc_html_e( 'Search', 'mentotex-advanced-shop-search' ); ?>
			</button>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=mtass' ) ); ?>" class="button button-secondary button-large">
				<?php esc_html_e( 'Reset', 'mentotex-advanced-shop-search' ); ?>
			</a>
		</div>

		<!-- Results -->
		<?php if ( null !== $results ) : ?>
			<?php $table_handler->render( $results ); ?>
		<?php endif; ?>

	</form>

</div>
<?php
} )( $results, $query_handler, $table_handler );