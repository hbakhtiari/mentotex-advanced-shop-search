<?php
/**
 * Export class — streams CSV export of query results.
 *
 * @package MentoTex_Advanced_Shop_Search
 */

defined( 'ABSPATH' ) || exit;

/**
 * MTASS_Export
 *
 * Handles the CSV export flow. Nonce verification is performed by the caller
 * (MTASS_Core::render_admin_page) before any method on this class is invoked.
 */
class MTASS_Export {

	/**
	 * Whether an export was requested in the current request.
	 *
	 * Nonce is verified by the caller before this runs.
	 *
	 * @return bool
	 */
	public function is_export_requested() {
		if ( ! isset( $_POST['mtass_export'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce is verified in MTASS_Core::render_admin_page before this method is called.
			return false;
		}
		return '1' === sanitize_text_field( wp_unslash( $_POST['mtass_export'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Stream a CSV download to the browser.
	 *
	 * @param array $results Results from MTASS_Query::get_results().
	 */
	public function download_csv( $results ) {
		if ( empty( $results ) ) {
			return;
		}

		// Clear any output buffers so we stream a clean CSV.
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		$filename = sanitize_file_name( 'mentotex-shop-search-' . gmdate( 'Y-m-d-His' ) . '.csv' );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- writing to php://output stream for CSV download.

		// UTF-8 BOM so Excel reads the file correctly.
		fwrite( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

		fputcsv( $output, $this->get_column_headers() );

		foreach ( $results as $row ) {
			fputcsv( $output, $this->format_row( $row ) );
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * CSV column headers.
	 *
	 * @return string[]
	 */
	private function get_column_headers() {
		return array(
			__( 'Full Name', 'mentotex-advanced-shop-search' ),
			__( 'Email', 'mentotex-advanced-shop-search' ),
			__( 'City', 'mentotex-advanced-shop-search' ),
			__( 'Country', 'mentotex-advanced-shop-search' ),
			__( 'Order Count', 'mentotex-advanced-shop-search' ),
			__( 'Total Spent', 'mentotex-advanced-shop-search' ),
			__( 'First Order', 'mentotex-advanced-shop-search' ),
			__( 'Last Order', 'mentotex-advanced-shop-search' ),
			__( 'Order IDs', 'mentotex-advanced-shop-search' ),
			__( 'Profile URL', 'mentotex-advanced-shop-search' ),
		);
	}

	/**
	 * Format a single result row into a CSV row.
	 *
	 * @param object $row Result row from MTASS_Query.
	 * @return array
	 */
	private function format_row( $row ) {
		return array(
			$row->full_name   ?? '',
			$row->email       ?? '',
			$row->city        ?? '',
			$row->country     ?? '',
			$row->order_count ?? 0,
			number_format( (float) ( $row->total_spent ?? 0 ), 2, '.', '' ),
			$this->format_date( $row->first_order_date ?? '' ),
			$this->format_date( $row->last_order_date ?? '' ),
			$row->order_ids   ?? '',
			! empty( $row->user_id )
				? admin_url( 'user-edit.php?user_id=' . intval( $row->user_id ) )
				: 'guest',
		);
	}

	/**
	 * Format a GMT date using the site's date format.
	 *
	 * @param string $date_gmt GMT date string or empty.
	 * @return string
	 */
	private function format_date( $date_gmt ) {
		if ( empty( $date_gmt ) ) {
			return '';
		}
		return get_date_from_gmt( $date_gmt, get_option( 'date_format' ) );
	}
}
