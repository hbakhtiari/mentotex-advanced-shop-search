<?php
/**
 * Table class — renders the results table and the per-customer orders popup.
 *
 * @package MentoTex_Advanced_Shop_Search
 */

defined( 'ABSPATH' ) || exit;

/**
 * MTASS_Table
 *
 * Pure presentation: takes the result set from MTASS_Query and outputs HTML.
 */
class MTASS_Table {

	/**
	 * Render the full results block (header, table, popup).
	 *
	 * @param array|null $results Results from MTASS_Query::get_results() or null.
	 */
	public function render( $results ) {
		if ( null === $results ) {
			return;
		}

		if ( empty( $results ) ) {
			$this->render_no_results();
			return;
		}

		$this->render_table( $results );
		$this->render_popup();
	}

	/**
	 * Render the results header and table.
	 *
	 * @param array $results Result rows.
	 */
	private function render_table( $results ) {
		$count = count( $results );
		?>
		<div class="mtass-results">

			<div class="mtass-results-header">
				<span class="mtass-results-count">
					<?php
					$count_html = '<strong>' . esc_html( number_format_i18n( $count ) ) . '</strong>';
					echo wp_kses(
						sprintf(
							/* translators: %s: number of customers found (wrapped in <strong>). */
							_n( '%s customer found', '%s customers found', $count, 'mentotex-advanced-shop-search' ),
							$count_html
						),
						array( 'strong' => array() )
					);
					?>
				</span>
				<button type="submit" name="mtass_export" value="1" class="button button-secondary">
					<span class="dashicons dashicons-download" aria-hidden="true"></span>
					<?php esc_html_e( 'Export CSV', 'mentotex-advanced-shop-search' ); ?>
				</button>
			</div>

			<table class="wp-list-table widefat fixed striped mtass-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Customer', 'mentotex-advanced-shop-search' ); ?></th>
						<th><?php esc_html_e( 'Email', 'mentotex-advanced-shop-search' ); ?></th>
						<th><?php esc_html_e( 'Orders', 'mentotex-advanced-shop-search' ); ?></th>
						<th><?php esc_html_e( 'Total Spent', 'mentotex-advanced-shop-search' ); ?></th>
						<th><?php esc_html_e( 'First Order', 'mentotex-advanced-shop-search' ); ?></th>
						<th><?php esc_html_e( 'Last Order', 'mentotex-advanced-shop-search' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $results as $row ) : ?>
						<tr>

							<td>
								<?php if ( ! empty( $row->user_id ) ) : ?>
									<a href="<?php echo esc_url( admin_url( 'user-edit.php?user_id=' . intval( $row->user_id ) ) ); ?>" target="_blank" class="mtass-customer-name">
										<?php echo esc_html( trim( (string) $row->full_name ) ?: '—' ); ?>
									</a>
								<?php else : ?>
									<span class="mtass-customer-name mtass-guest">
										<?php echo esc_html( trim( (string) $row->full_name ) ?: __( 'Guest', 'mentotex-advanced-shop-search' ) ); ?>
									</span>
								<?php endif; ?>
							</td>

							<td>
								<span class="mtass-email">
									<?php echo esc_html( $row->email ?: '—' ); ?>
								</span>
							</td>

							<td>
								<?php if ( ! empty( $row->order_ids ) ) : ?>
									<span
										class="mtass-badge mtass-orders-trigger"
										data-order-ids="<?php echo esc_attr( $row->order_ids ); ?>"
										data-customer="<?php echo esc_attr( trim( (string) $row->full_name ) ?: $row->email ); ?>"
										title="<?php esc_attr_e( 'Click to view all orders', 'mentotex-advanced-shop-search' ); ?>"
									>
										<?php echo esc_html( number_format_i18n( $row->order_count ) ); ?>
									</span>
								<?php else : ?>
									<span class="mtass-badge">
										<?php echo esc_html( number_format_i18n( $row->order_count ) ); ?>
									</span>
								<?php endif; ?>
							</td>

							<td>
								<?php echo wp_kses_post( wc_price( $row->total_spent ) ); ?>
							</td>

							<td>
								<?php echo esc_html( $this->format_date( $row->first_order_date ) ); ?>
							</td>

							<td>
								<?php echo esc_html( $this->format_date( $row->last_order_date ) ); ?>
							</td>

						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

		</div>
		<?php
	}

	/**
	 * Render the orders popup modal (empty shell, populated via JS).
	 */
	private function render_popup() {
		?>
		<div id="mtass-popup-overlay" class="mtass-popup-overlay" style="display:none;">
			<div class="mtass-popup">
				<div class="mtass-popup-header">
					<h3 id="mtass-popup-title"></h3>
					<button type="button" id="mtass-popup-close" class="mtass-popup-close" aria-label="<?php esc_attr_e( 'Close', 'mentotex-advanced-shop-search' ); ?>">
						<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
					</button>
				</div>
				<div class="mtass-popup-body">
					<ul id="mtass-popup-list" class="mtass-order-list"></ul>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the "no results" message.
	 */
	private function render_no_results() {
		?>
		<div class="mtass-no-results">
			<p><?php esc_html_e( 'No customers found matching your filters.', 'mentotex-advanced-shop-search' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Format a GMT date string using the site's date format.
	 *
	 * @param string $date_gmt GMT date string or empty.
	 * @return string
	 */
	private function format_date( $date_gmt ) {
		if ( empty( $date_gmt ) ) {
			return '—';
		}
		return get_date_from_gmt( $date_gmt, get_option( 'date_format' ) );
	}
}
