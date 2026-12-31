/**
 * Fold WooCommerce enhancements (ADR-0122). Vanilla JavaScript, no jQuery, no HTML strings.
 *
 * - Header cart badge: a short pulse when the count grows (WooCommerce's fragments script replaces the
 *   badge element, fold-cart-count.js updates it in place; both are seen by one MutationObserver).
 *
 * - Quantity stepper: the − and + buttons the theme prints on WooCommerce's quantity hooks step the
 *   number input within its min, max and step and fire `input` and `change`, so WooCommerce's own
 *   scripts (cart update button, variation forms) react as if the visitor typed.
 *
 * Without JavaScript nothing changes: the badge is static and the plain number input stays (the stepper
 * buttons are hidden by CSS unless `html.fold-js`).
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

	/**
	 * Reads a numeric attribute of the quantity input; NaN when missing or empty.
	 *
	 * @param {HTMLInputElement} input Input.
	 * @param {string}           name  Attribute name.
	 * @return {number} Value.
	 */
	function numberAttribute( input, name ) {
		const raw = input.getAttribute( name );
		return null === raw || '' === raw ? NaN : parseFloat( raw );
	}

	/**
	 * The number input a stepper button belongs to.
	 *
	 * @param {Element} button Stepper button.
	 * @return {HTMLInputElement|null} Input.
	 */
	function stepperInput( button ) {
		const box = button.closest( '.quantity' );
		const input = box ? box.querySelector( 'input.qty' ) : null;
		return input && 'number' === input.type ? input : null;
	}

	/**
	 * Marks the buttons of one quantity box as unavailable at the limits (aria-disabled keeps them focusable).
	 *
	 * @param {Element} box `.quantity` element.
	 * @return {void}
	 */
	function syncStepper( box ) {
		const input = box.querySelector( 'input.qty' );
		if ( ! input ) {
			return;
		}
		const value = parseFloat( input.value );
		const min = numberAttribute( input, 'min' );
		const max = numberAttribute( input, 'max' );
		const unavailable = input.disabled || input.readOnly;
		box.querySelectorAll( '.fold-qty-btn' ).forEach(
			function ( button ) {
				const atLimit = button.classList.contains( 'fold-qty-minus' ) ? ! isNaN( min ) && value <= min : ! isNaN( max ) && value >= max;
				button.setAttribute( 'aria-disabled', unavailable || atLimit ? 'true' : 'false' );
			}
		);
	}

	/**
	 * Steps the input of a clicked stepper button.
	 *
	 * @param {Element} button Stepper button.
	 * @return {void}
	 */
	function step( button ) {
		const input = stepperInput( button );
		if ( ! input || input.disabled || input.readOnly ) {
			return;
		}
		const before = input.value;
		if ( '' === before || isNaN( parseFloat( before ) ) ) {
			const min = numberAttribute( input, 'min' );
			input.value = String( isNaN( min ) ? 0 : min );
		}
		try {
			if ( button.classList.contains( 'fold-qty-minus' ) ) {
				input.stepDown();
			} else {
				input.stepUp();
			}
		} catch ( error ) {
			input.value = before;
			return;
		}
		if ( input.value !== before ) {
			input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
		syncStepper( button.closest( '.quantity' ) );
	}

	function quantitySteppers() {
		document.addEventListener(
			'click',
			function ( event ) {
				const button = event.target && event.target.closest ? event.target.closest( '.fold-qty-btn' ) : null;
				if ( button ) {
					event.preventDefault();
					step( button );
				}
			}
		);
		// Typed values and quantity boxes WooCommerce re-renders (classic cart update) sync when used.
		[ 'input', 'change', 'focusin', 'pointerover' ].forEach(
			function ( type ) {
				document.addEventListener(
					type,
					function ( event ) {
						const box = event.target && event.target.closest ? event.target.closest( '.quantity' ) : null;
						if ( box && box.querySelector( '.fold-qty-btn' ) ) {
							syncStepper( box );
						}
					},
					{ passive: true }
				);
			}
		);
		document.querySelectorAll( '.quantity' ).forEach(
			function ( box ) {
				if ( box.querySelector( '.fold-qty-btn' ) ) {
					syncStepper( box );
				}
			}
		);
	}

	function init() {
		cartBadges();
		quantitySteppers();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
