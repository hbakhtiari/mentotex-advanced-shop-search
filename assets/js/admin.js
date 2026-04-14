/* global jQuery, mtassParams */

/**
 * MentoTex Advanced Shop Search — admin interactions.
 *
 * Handles tab navigation, active-state highlighting, export confirmation,
 * and the per-customer orders popup.
 */
( function ( $ ) {
	'use strict';

	const MTASS = {

		init: function () {
			this.bindTabs();
			this.bindEvents();
			this.initActiveStates();
			this.restoreActiveTab();
			this.initOrdersPopup();
		},

		// ── Tab navigation ────────────────────────────────────────────
		bindTabs: function () {
			$( '.mtass-tab' ).on( 'click', function () {
				const tab = $( this ).data( 'tab' );

				$( '.mtass-tab' ).removeClass( 'active' );
				$( '.mtass-tab-panel' ).removeClass( 'active' );

				$( this ).addClass( 'active' );
				$( '[data-panel="' + tab + '"]' ).addClass( 'active' );

				try {
					if ( window.sessionStorage ) {
						sessionStorage.setItem( 'mtass_tab', tab );
					}
				} catch ( e ) {
					// sessionStorage may be disabled — silently ignore.
				}
			} );
		},

		// ── Restore the last active tab ───────────────────────────────
		restoreActiveTab: function () {
			let saved = null;
			try {
				if ( window.sessionStorage ) {
					saved = sessionStorage.getItem( 'mtass_tab' );
				}
			} catch ( e ) {
				return;
			}

			if ( ! saved ) {
				return;
			}

			const $tab = $( '.mtass-tab[data-tab="' + saved + '"]' );
			if ( $tab.length ) {
				$tab.trigger( 'click' );
			}
		},

		// ── Field & button events ─────────────────────────────────────
		bindEvents: function () {
			$( '.mtass-input, .mtass-select' ).on( 'change input', function () {
				MTASS.toggleActiveState( $( this ) );
			} );

			$( '[name="mtass_export"]' ).on( 'click', function () {
				return MTASS.confirmExport();
			} );

			$( '.mtass-input[type="text"], .mtass-input[type="number"]' ).on( 'keypress', function ( e ) {
				if ( 13 === e.which ) {
					$( '#mtass-form' ).trigger( 'submit' );
				}
			} );
		},

		// ── Active-state highlighting ─────────────────────────────────
		initActiveStates: function () {
			$( '.mtass-input, .mtass-select' ).each( function () {
				MTASS.toggleActiveState( $( this ) );
			} );

			$( '.mtass-tab-panel' ).each( function () {
				const panel    = $( this ).data( 'panel' );
				const hasValue = $( this ).find( '.mtass-filter-group.is-active' ).length > 0;
				if ( hasValue ) {
					$( '.mtass-tab[data-tab="' + panel + '"]' ).addClass( 'has-filters' );
				}
			} );
		},

		toggleActiveState: function ( $field ) {
			const hasValue = MTASS.fieldHasValue( $field );
			$field.closest( '.mtass-filter-group' ).toggleClass( 'is-active', hasValue );

			const panel         = $field.closest( '.mtass-tab-panel' ).data( 'panel' );
			const $tab          = $( '.mtass-tab[data-tab="' + panel + '"]' );
			const tabHasFilters = $field.closest( '.mtass-tab-panel' )
				.find( '.mtass-filter-group.is-active' ).length > 0;
			$tab.toggleClass( 'has-filters', tabHasFilters );
		},

		fieldHasValue: function ( $field ) {
			if ( $field.is( 'select[multiple]' ) ) {
				return $field.val() && $field.val().length > 0;
			}
			return $.trim( $field.val() ) !== '';
		},

		// ── Export confirm (large result sets) ────────────────────────
		confirmExport: function () {
			const $countEl = $( '.mtass-results-count strong' );
			if ( ! $countEl.length ) {
				return true;
			}

			const count = parseInt( $countEl.text().replace( /\D/g, '' ), 10 );
			if ( count > 200 ) {
				const msg = mtassParams.export_confirm.replace( '%d', count );
				return window.confirm( msg );
			}
			return true;
		},

		// ── Orders popup ──────────────────────────────────────────────
		initOrdersPopup: function () {
			const $overlay = $( '#mtass-popup-overlay' );
			const $title   = $( '#mtass-popup-title' );
			const $list    = $( '#mtass-popup-list' );

			$( document ).on( 'click', '.mtass-orders-trigger', function () {
				const orderIds = $( this ).data( 'order-ids' ).toString().split( ',' );
				const customer = $( this ).data( 'customer' );

				$title.text( customer + ' — ' + orderIds.length + ' orders' );
				$list.empty();

				$.each( orderIds, function ( i, id ) {
					id = $.trim( id );
					if ( ! id ) {
						return;
					}

					const url   = mtassParams.admin_url + 'post.php?post=' + encodeURIComponent( id ) + '&action=edit';
					const $item = $( '<li>' ).append(
						$( '<a>' )
							.attr( 'href', url )
							.attr( 'target', '_blank' )
							.attr( 'rel', 'noopener noreferrer' )
							.text( '#' + id )
					);
					$list.append( $item );
				} );

				$overlay.fadeIn( 150 );
			} );

			$( '#mtass-popup-close' ).on( 'click', function () {
				$overlay.fadeOut( 150 );
			} );

			$overlay.on( 'click', function ( e ) {
				if ( $( e.target ).is( $overlay ) ) {
					$overlay.fadeOut( 150 );
				}
			} );

			$( document ).on( 'keydown', function ( e ) {
				if ( 27 === e.which && $overlay.is( ':visible' ) ) {
					$overlay.fadeOut( 150 );
				}
			} );
		}

	};

	$( document ).ready( function () {
		MTASS.init();
	} );

} )( jQuery );
