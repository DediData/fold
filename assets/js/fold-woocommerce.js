/**
 * Fold WooCommerce enhancements (ADR-0122). Vanilla JavaScript, no jQuery, no HTML strings.
 *
 * - Header cart badge: a short pulse when the count grows (WooCommerce's fragments script replaces the
 *   badge element, fold-cart-count.js updates it in place; both are seen by one MutationObserver).
 *
 * Without JavaScript nothing changes: the badge is static.
 *
 * @package Fold
 */
( function () {
	'use strict';

	function cartBadges() {
		let last = null;
		const read = function () {
			const badge = document.querySelector( '.cart-count' );
			return badge ? parseInt( badge.getAttribute( 'data-cart-count' ) || '0', 10 ) || 0 : 0;
		};
		const pulse = function () {
			document.querySelectorAll( '.cart-count' ).forEach(
				function ( badge ) {
					badge.classList.remove( 'fold-cart-pulse' );
					// Restart the animation on the next frame.
					window.requestAnimationFrame(
						function () {
							badge.classList.add( 'fold-cart-pulse' );
						}
					);
					badge.addEventListener(
						'animationend',
						function () {
							badge.classList.remove( 'fold-cart-pulse' );
						},
						{ once: true }
					);
				}
			);
		};
		const containers = new Set();
		document.querySelectorAll( '.cart-count' ).forEach(
			function ( badge ) {
				if ( badge.parentElement ) {
					containers.add( badge.parentElement );
				}
			}
		);
		if ( ! containers.size || ! ( 'MutationObserver' in window ) ) {
			return;
		}
		last = read();
		const observer = new MutationObserver(
			function () {
				const count = read();
				if ( count > last ) {
					pulse();
				}
				last = count;
			}
		);
		containers.forEach(
			function ( container ) {
				observer.observe( container, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: [ 'data-cart-count' ] } );
			}
		);
	}

	function init() {
		cartBadges();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
