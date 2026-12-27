/**
 * Fold header cart badge without WooCommerce cart fragments (ADR-0047).
 *
 * The theme loads WooCommerce's cart fragments script only for visitors whose request carries a
 * cart cookie. For everyone else this small script keeps the header badge current when it can be
 * stale: after an add/remove in WooCommerce Blocks, or when a page served from a full-page cache
 * reaches a visitor who has a cart. It asks WooCommerce for the fragments once and reads only the
 * numbers from the badge fragment (no HTML is inserted, ADR-0006).
 *
 * @package Fold
 */
( function () {
	'use strict';

	const config = window.foldCartCount;
	if ( ! config || ! config.url || ! window.fetch ) {
		return;
	}

	let busy = false;
	let lastCount = null;

	// Decodes the entities esc_attr() writes into the announcement attribute.
	function decodeAttribute( value ) {
		return value
			.replace( /&quot;/g, '"' )
			.replace( /&#0?39;/g, '\'' )
			.replace( /&lt;/g, '<' )
			.replace( /&gt;/g, '>' )
			.replace( /&amp;/g, '&' );
	}

	function update( count, announcement ) {
		document.querySelectorAll( '.cart-count' ).forEach(
			function ( badge ) {
				badge.setAttribute( 'data-cart-count', String( count ) );
				if ( announcement ) {
					badge.setAttribute( 'data-cart-announcement', announcement );
				}
				badge.textContent = count > 0 ? String( count ) : '';
				badge.classList.toggle( 'd-none', count <= 0 );
			}
		);
		const live = document.getElementById( 'cart-count-announcement' );
		if ( live && announcement && null !== lastCount && count !== lastCount ) {
			live.textContent = announcement;
		}
		lastCount = count;
		document.body.dispatchEvent( new CustomEvent( 'fold:cart-count', { detail: { count: count } } ) );
	}

	function refresh() {
		// WooCommerce's own fragments script, when loaded, already does this.
		if ( busy || window.wc_cart_fragments_params ) {
			return;
		}
		busy = true;
		window.fetch(
			config.url,
			{
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: 'time=' + Date.now(),
			}
		).then(
			function ( response ) {
				return response.ok ? response.json() : null;
			}
		).then(
			function ( data ) {
				busy = false;
				const html = data && data.fragments ? data.fragments[ '.cart-count' ] : null;
				if ( 'string' !== typeof html ) {
					return;
				}
				const count = html.match( /data-cart-count="(\d+)"/ );
				const text = html.match( /data-cart-announcement="([^"]*)"/ );
				if ( count ) {
					update( parseInt( count[ 1 ], 10 ), text ? decodeAttribute( text[ 1 ] ) : '' );
				}
			}
		).catch(
			function () {
				busy = false;
			}
		);
	}

	function start() {
		const badge = document.querySelector( '.cart-count' );
		if ( ! badge ) {
			return;
		}
		lastCount = parseInt( badge.getAttribute( 'data-cart-count' ) || '0', 10 );
		// A cached page reached a visitor with a cart: correct the badge once.
		if ( /(?:^|;\s*)woocommerce_items_in_cart=/.test( document.cookie ) ) {
			refresh();
		}
		[ 'wc-blocks_added_to_cart', 'wc-blocks_removed_from_cart' ].forEach(
			function ( type ) {
				document.body.addEventListener( type, refresh );
			}
		);
	}

	// Wait until a prerendered page is shown (ADR-0044).
	if ( document.prerendering ) {
		document.addEventListener( 'prerenderingchange', start, { once: true } );
	} else {
		start();
	}
}() );
