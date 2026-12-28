/**
 * Fold UI: first-party replacement for the Bootstrap 5 JavaScript bundle (ADR-0001, ADR-0010).
 *
 * Implements only the components the theme uses (collapse, dropdown, modal, carousel, toast)
 * with Bootstrap's markup contract: the same data-bs-* attributes, CSS state classes and
 * namespaced events (show.bs.modal, shown.bs.collapse, slid.bs.carousel, ...), so the existing
 * styles and theme scripts keep working unchanged. A small `window.bootstrap` compatible API
 * (getInstance / getOrCreateInstance) is exposed for theme scripts.
 *
 * No HTML strings are parsed: elements are created with safe DOM APIs only (ADR-0006).
 */
( function ( window, document ) {
	'use strict';

	if ( window.foldUi ) {
		return;
	}

	const instances = new WeakMap();
	const isRtl = function () {
		return 'rtl' === document.documentElement.dir || 'rtl' === getComputedStyle( document.documentElement ).direction;
	};

	/* ---------- helpers ---------- */

	function getStore( element ) {
		let store = instances.get( element );
		if ( ! store ) {
			store = {};
			instances.set( element, store );
		}
		return store;
	}

	function trigger( element, name, detail ) {
		const event = new CustomEvent( name, { bubbles: true, cancelable: true } );
		if ( detail ) {
			Object.keys( detail ).forEach( function ( key ) {
				// Bootstrap exposes relatedTarget, direction, from and to on its events.
				Object.defineProperty( event, key, { value: detail[ key ], enumerable: true } );
			} );
		}
		element.dispatchEvent( event );
		return event;
	}

	function reflow( element ) {
		void element.offsetHeight;
	}

	function transitionTime( element ) {
		const style = getComputedStyle( element );
		const duration = parseFloat( style.transitionDuration ) || 0;
		const delay = parseFloat( style.transitionDelay ) || 0;
		return ( duration + delay ) * 1000;
	}

	// Runs callback once the element's CSS transition ends (with a timer fallback).
	function afterTransition( element, callback, waitForTransition ) {
		const time = false === waitForTransition ? 0 : transitionTime( element );
		if ( ! time ) {
			callback();
			return;
		}
		let called = false;
		function done( event ) {
			if ( called || ( event && event.target !== element ) ) {
				return;
			}
			called = true;
			element.removeEventListener( 'transitionend', done );
			callback();
		}
		element.addEventListener( 'transitionend', done );
		window.setTimeout( done, time + 5 );
	}

	function getSelector( trigger ) {
		let selector = trigger.getAttribute( 'data-bs-target' );
		if ( ! selector || '#' === selector ) {
			const href = trigger.getAttribute( 'href' );
			selector = href && '#' !== href && 0 === href.indexOf( '#' ) ? href : null;
		}
		return selector && '#' !== selector ? selector : null;
	}

	function getTarget( trigger ) {
		const selector = getSelector( trigger );
		if ( ! selector ) {
			return null;
		}
		try {
			return document.querySelector( selector );
		} catch ( error ) {
			return null;
		}
	}

	function isVisible( element ) {
		return !! element && element.getClientRects().length > 0 && 'hidden' !== getComputedStyle( element ).visibility;
	}

	function isDisabled( element ) {
		return ! element || element.disabled || element.classList.contains( 'disabled' ) || 'true' === element.getAttribute( 'aria-disabled' );
	}

	function readNumber( value, fallback ) {
		const number = parseInt( value, 10 );
		return isNaN( number ) ? fallback : number;
	}

	function readBool( value, fallback ) {
		if ( null === value || undefined === value ) {
			return fallback;
		}
		return 'false' !== value;
	}

	// Registers a component class with Bootstrap-style static accessors.
	function defineStatics( Component, key ) {
		Component.getInstance = function ( element ) {
			const node = 'string' === typeof element ? document.querySelector( element ) : element;
			return node ? getStore( node )[ key ] || null : null;
		};
		Component.getOrCreateInstance = function ( element, config ) {
			const node = 'string' === typeof element ? document.querySelector( element ) : element;
			return Component.getInstance( node ) || new Component( node, config );
		};
	}

	/* ---------- scrollbar compensation (used by Modal) ---------- */

	const FIXED_SELECTOR = '.fixed-top, .fixed-bottom, .is-fixed, .sticky-top';

	/*
	 * Space the page gains on each side when its scrollbar is hidden, measured rather than assumed (ADR-0074).
	 * With `scrollbar-gutter: stable` on the root (the theme's style.css) the scrollbar space stays reserved and the
	 * page keeps its size, so nothing is compensated. Without it (older browsers, or a child theme that removes it)
	 * the page grows on the side where the scrollbar was (the right in Chrome and Safari, also for RTL pages; the
	 * left in browsers that put it there), and exactly that side gets the padding back.
	 */
	function pageEdges() {
		const rect = document.documentElement.getBoundingClientRect();
		return { left: rect.left, right: rect.right };
	}

	function adjust( element, property, width, priority ) {
		if ( element !== document.body && window.innerWidth > element.clientWidth + width ) {
			return;
		}
		const store = getStore( element );
		if ( undefined === store[ 'scroll-' + property ] ) {
			store[ 'scroll-' + property ] = element.style.getPropertyValue( property );
			store[ 'scroll-priority-' + property ] = element.style.getPropertyPriority( property );
		}
		const current = parseFloat( getComputedStyle( element ).getPropertyValue( property ) ) || 0;
		element.style.setProperty( property, ( current + width ) + 'px', priority || '' );
	}

	function restore( element, property ) {
		const store = getStore( element );
		if ( undefined === store[ 'scroll-' + property ] ) {
			return;
		}
		const value = store[ 'scroll-' + property ];
		const priority = store[ 'scroll-priority-' + property ] || '';
		delete store[ 'scroll-' + property ];
		delete store[ 'scroll-priority-' + property ];
		if ( value ) {
			element.style.setProperty( property, value, priority );
		} else {
			element.style.removeProperty( property );
		}
	}

	function hideScrollbar() {
		const body = document.body;
		const store = getStore( body );
		const before = pageEdges();
		store[ 'scroll-overflow-value' ] = body.style.overflow;
		body.style.overflow = 'hidden';
		const after = pageEdges();
		const gained = {
			left: Math.round( before.left - after.left ),
			right: Math.round( after.right - before.right ),
		};
		[ 'left', 'right' ].forEach( function ( side ) {
			const width = gained[ side ];
			if ( width <= 0 ) {
				return;
			}
			// Important so it is not undone by the rule that neutralises other scripts' padding on body.modal-open (style.css).
			adjust( body, 'padding-' + side, width, 'important' );
			document.querySelectorAll( FIXED_SELECTOR ).forEach( function ( element ) {
				if ( element.classList.contains( 'sticky-top' ) ) {
					adjust( element, 'margin-' + side, -width );
				} else {
					adjust( element, 'padding-' + side, width );
				}
			} );
		} );
	}

	function resetScrollbar() {
		const body = document.body;
		const store = getStore( body );
		body.style.overflow = store[ 'scroll-overflow-value' ] || '';
		delete store[ 'scroll-overflow-value' ];
		[ 'padding-right', 'padding-left' ].forEach( function ( property ) {
			restore( body, property );
		} );
		document.querySelectorAll( FIXED_SELECTOR ).forEach( function ( element ) {
			[ 'padding-right', 'padding-left', 'margin-right', 'margin-left' ].forEach( function ( property ) {
				restore( element, property );
			} );
		} );
	}

	/* ---------- Collapse ---------- */

	function Collapse( element, config ) {
		this._element = element;
		this._config = Object.assign( { toggle: true }, config || {} );
		this._isTransitioning = false;
		getStore( element ).collapse = this;
		// Like Bootstrap, `new Collapse( element )` toggles at once unless { toggle: false }.
		if ( this._config.toggle ) {
			this.toggle();
		}
	}

	Collapse.prototype._triggers = function () {
		const element = this._element;
		return Array.prototype.filter.call( document.querySelectorAll( '[data-bs-toggle="collapse"]' ), function ( trigger ) {
			return getTarget( trigger ) === element;
		} );
	};

	Collapse.prototype._dimension = function () {
		return this._element.classList.contains( 'collapse-horizontal' ) ? 'width' : 'height';
	};

	Collapse.prototype._setTriggers = function ( isOpen ) {
		this._triggers().forEach( function ( trigger ) {
			trigger.classList.toggle( 'collapsed', ! isOpen );
			trigger.setAttribute( 'aria-expanded', String( isOpen ) );
		} );
	};

	Collapse.prototype.isShown = function () {
		return this._element.classList.contains( 'show' );
	};

	Collapse.prototype.toggle = function () {
		if ( this.isShown() ) {
			this.hide();
		} else {
			this.show();
		}
	};

	Collapse.prototype.show = function () {
		const element = this._element;
		if ( this._isTransitioning || this.isShown() ) {
			return;
		}
		if ( trigger( element, 'show.bs.collapse' ).defaultPrevented ) {
			return;
		}
		const dimension = this._dimension();
		element.classList.remove( 'collapse' );
		element.classList.add( 'collapsing' );
		element.style[ dimension ] = 0;
		this._setTriggers( true );
		this._isTransitioning = true;
		const self = this;
		const size = 'scroll' + dimension.charAt( 0 ).toUpperCase() + dimension.slice( 1 );
		afterTransition( element, function () {
			self._isTransitioning = false;
			element.classList.remove( 'collapsing' );
			element.classList.add( 'collapse', 'show' );
			element.style[ dimension ] = '';
			trigger( element, 'shown.bs.collapse' );
		} );
		element.style[ dimension ] = element[ size ] + 'px';
	};

	Collapse.prototype.hide = function () {
		const element = this._element;
		if ( this._isTransitioning || ! this.isShown() ) {
			return;
		}
		if ( trigger( element, 'hide.bs.collapse' ).defaultPrevented ) {
			return;
		}
		const dimension = this._dimension();
		element.style[ dimension ] = element.getBoundingClientRect()[ dimension ] + 'px';
		reflow( element );
		element.classList.add( 'collapsing' );
		element.classList.remove( 'collapse', 'show' );
		this._setTriggers( false );
		this._isTransitioning = true;
		const self = this;
		element.style[ dimension ] = '';
		afterTransition( element, function () {
			self._isTransitioning = false;
			element.classList.remove( 'collapsing' );
			element.classList.add( 'collapse' );
			trigger( element, 'hidden.bs.collapse' );
		} );
	};

	Collapse.prototype.dispose = function () {
		delete getStore( this._element ).collapse;
	};

	defineStatics( Collapse, 'collapse' );

	/* ---------- Dropdown ---------- */

	const DROPDOWN_TOGGLE = '[data-bs-toggle="dropdown"]:not(.disabled):not(:disabled)';
	const DROPDOWN_ITEMS = '.dropdown-menu .dropdown-item:not(.disabled):not(:disabled), .dropdown-menu a:not(.disabled):not(:disabled)';

	function Dropdown( element ) {
		this._element = element;
		this._parent = element.parentNode;
		this._menu = this._findMenu();
		getStore( element ).dropdown = this;
	}

	Dropdown.prototype._findMenu = function () {
		let sibling = this._element.nextElementSibling;
		while ( sibling ) {
			if ( sibling.classList.contains( 'dropdown-menu' ) ) {
				return sibling;
			}
			sibling = sibling.nextElementSibling;
		}
		return this._parent ? this._parent.querySelector( '.dropdown-menu' ) : null;
	};

	Dropdown.prototype._isShown = function () {
		return !! this._menu && this._menu.classList.contains( 'show' );
	};

	Dropdown.prototype.toggle = function () {
		return this._isShown() ? this.hide() : this.show();
	};

	Dropdown.prototype.show = function () {
		if ( isDisabled( this._element ) || ! this._menu || this._isShown() ) {
			return;
		}
		const relatedTarget = { relatedTarget: this._element };
		if ( trigger( this._element, 'show.bs.dropdown', relatedTarget ).defaultPrevented ) {
			return;
		}
		// Static positioning, as Bootstrap uses inside navbars: CSS places the menu.
		this._menu.setAttribute( 'data-bs-popper', 'static' );
		this._element.focus();
		this._element.setAttribute( 'aria-expanded', 'true' );
		this._menu.classList.add( 'show' );
		this._element.classList.add( 'show' );
		trigger( this._element, 'shown.bs.dropdown', relatedTarget );
	};

	Dropdown.prototype.hide = function () {
		if ( isDisabled( this._element ) || ! this._isShown() ) {
			return;
		}
		const relatedTarget = { relatedTarget: this._element };
		if ( trigger( this._element, 'hide.bs.dropdown', relatedTarget ).defaultPrevented ) {
			return;
		}
		this._menu.classList.remove( 'show' );
		this._element.classList.remove( 'show' );
		this._element.setAttribute( 'aria-expanded', 'false' );
		this._menu.removeAttribute( 'data-bs-popper' );
		trigger( this._element, 'hidden.bs.dropdown', relatedTarget );
	};

	Dropdown.prototype._selectItem = function ( key, target ) {
		const items = Array.prototype.filter.call( this._menu.querySelectorAll( DROPDOWN_ITEMS ), isVisible );
		if ( ! items.length ) {
			return;
		}
		let index = items.indexOf( target );
		if ( -1 === index ) {
			index = 'ArrowDown' === key ? 0 : items.length - 1;
		} else {
			index = 'ArrowDown' === key ? Math.min( index + 1, items.length - 1 ) : Math.max( index - 1, 0 );
		}
		items[ index ].focus();
	};

	Dropdown.prototype.dispose = function () {
		delete getStore( this._element ).dropdown;
	};

	defineStatics( Dropdown, 'dropdown' );

	function clearMenus( event ) {
		if ( event && 2 === event.button ) {
			return;
		}
		document.querySelectorAll( '[data-bs-toggle="dropdown"].show' ).forEach( function ( toggle ) {
			const instance = Dropdown.getInstance( toggle );
			if ( ! instance ) {
				return;
			}
			if ( event ) {
				const path = event.composedPath ? event.composedPath() : [];
				if ( -1 !== path.indexOf( instance._element ) ) {
					return;
				}
				// Clicks on form controls inside the menu keep it open, like Bootstrap.
				if ( instance._menu.contains( event.target ) && ( 'keyup' === event.type && 'Tab' === event.key || /input|select|option|textarea|form/i.test( event.target.tagName ) ) ) {
					return;
				}
			}
			instance.hide();
		} );
	}

	/* ---------- Modal ---------- */

	let openModals = 0;

	function Modal( element, config ) {
		this._element = element;
		const backdrop = element.getAttribute( 'data-bs-backdrop' );
		this._config = Object.assign(
			{
				backdrop: 'static' === backdrop ? 'static' : readBool( backdrop, true ),
				keyboard: readBool( element.getAttribute( 'data-bs-keyboard' ), true ),
				focus: readBool( element.getAttribute( 'data-bs-focus' ), true ),
			},
			config || {}
		);
		this._dialog = element.querySelector( '.modal-dialog' );
		this._isShown = false;
		this._isTransitioning = false;
		this._backdrop = null;
		this._onKeydown = this._onKeydown.bind( this );
		this._onFocusin = this._onFocusin.bind( this );
		getStore( element ).modal = this;

		const self = this;
		element.addEventListener( 'mousedown', function ( event ) {
			self._mousedownTarget = event.target;
		} );
		element.addEventListener( 'click', function ( event ) {
			if ( event.target !== element || self._mousedownTarget !== element ) {
				return;
			}
			if ( 'static' === self._config.backdrop ) {
				self._staticBounce();
				return;
			}
			if ( self._config.backdrop ) {
				self.hide();
			}
		} );
	}

	Modal.prototype.toggle = function ( relatedTarget ) {
		return this._isShown ? this.hide() : this.show( relatedTarget );
	};

	Modal.prototype._isAnimated = function () {
		return this._element.classList.contains( 'fade' );
	};

	Modal.prototype.show = function ( relatedTarget ) {
		if ( this._isShown || this._isTransitioning ) {
			return;
		}
		if ( trigger( this._element, 'show.bs.modal', { relatedTarget: relatedTarget } ).defaultPrevented ) {
			return;
		}
		this._isShown = true;
		this._isTransitioning = true;
		if ( 0 === openModals ) {
			hideScrollbar();
		}
		openModals++;
		document.body.classList.add( 'modal-open' );

		const self = this;
		this._showBackdrop( function () {
			self._showElement( relatedTarget );
		} );
	};

	Modal.prototype._showElement = function ( relatedTarget ) {
		const element = this._element;
		if ( ! document.body.contains( element ) ) {
			document.body.appendChild( element );
		}
		element.style.display = 'block';
		element.removeAttribute( 'aria-hidden' );
		element.setAttribute( 'aria-modal', 'true' );
		element.setAttribute( 'role', 'dialog' );
		element.scrollTop = 0;
		const body = element.querySelector( '.modal-body' );
		if ( body ) {
			body.scrollTop = 0;
		}
		reflow( element );
		element.classList.add( 'show' );

		document.addEventListener( 'keydown', this._onKeydown );
		document.addEventListener( 'focusin', this._onFocusin );

		const self = this;
		afterTransition( this._dialog || element, function () {
			if ( self._config.focus ) {
				element.focus( { preventScroll: true } );
			}
			self._isTransitioning = false;
			trigger( element, 'shown.bs.modal', { relatedTarget: relatedTarget } );
		}, this._isAnimated() );
	};

	Modal.prototype.hide = function () {
		if ( ! this._isShown || this._isTransitioning ) {
			return;
		}
		if ( trigger( this._element, 'hide.bs.modal' ).defaultPrevented ) {
			return;
		}
		this._isShown = false;
		this._isTransitioning = true;
		document.removeEventListener( 'keydown', this._onKeydown );
		document.removeEventListener( 'focusin', this._onFocusin );
		this._element.classList.remove( 'show' );

		const self = this;
		afterTransition( this._dialog || this._element, function () {
			self._hideModal();
		}, this._isAnimated() );
	};

	Modal.prototype._hideModal = function () {
		const element = this._element;
		element.style.display = 'none';
		element.setAttribute( 'aria-hidden', 'true' );
		element.removeAttribute( 'aria-modal' );
		element.removeAttribute( 'role' );
		this._isTransitioning = false;
		const self = this;
		this._hideBackdrop( function () {
			openModals = Math.max( 0, openModals - 1 );
			if ( 0 === openModals ) {
				document.body.classList.remove( 'modal-open' );
				resetScrollbar();
			}
			trigger( self._element, 'hidden.bs.modal' );
		} );
	};

	Modal.prototype._showBackdrop = function ( callback ) {
		if ( ! this._config.backdrop ) {
			callback();
			return;
		}
		const backdrop = document.createElement( 'div' );
		backdrop.className = 'modal-backdrop';
		if ( this._isAnimated() ) {
			backdrop.classList.add( 'fade' );
		}
		document.body.appendChild( backdrop );
		this._backdrop = backdrop;
		reflow( backdrop );
		backdrop.classList.add( 'show' );
		afterTransition( backdrop, callback, this._isAnimated() );
	};

	Modal.prototype._hideBackdrop = function ( callback ) {
		const backdrop = this._backdrop;
		if ( ! backdrop ) {
			callback();
			return;
		}
		backdrop.classList.remove( 'show' );
		const self = this;
		afterTransition( backdrop, function () {
			backdrop.remove();
			self._backdrop = null;
			callback();
		}, this._isAnimated() );
	};

	Modal.prototype._staticBounce = function () {
		const element = this._element;
		if ( trigger( element, 'hidePrevented.bs.modal' ).defaultPrevented || element.classList.contains( 'modal-static' ) ) {
			return;
		}
		const overflowing = element.scrollHeight > document.documentElement.clientHeight;
		const initialOverflowY = element.style.overflowY;
		if ( ! overflowing ) {
			element.style.overflowY = 'hidden';
		}
		element.classList.add( 'modal-static' );
		afterTransition( this._dialog || element, function () {
			element.classList.remove( 'modal-static' );
			afterTransition( element, function () {
				element.style.overflowY = initialOverflowY;
			} );
		} );
		element.focus();
	};

	Modal.prototype._onKeydown = function ( event ) {
		if ( 'Escape' === event.key ) {
			if ( this._config.keyboard ) {
				event.preventDefault();
				this.hide();
			} else {
				this._staticBounce();
			}
		} else if ( 'Tab' === event.key && this._config.focus ) {
			this._lastTabBackward = event.shiftKey;
		}
	};

	// Focus trap: focus that leaves the open modal is moved back inside it.
	Modal.prototype._onFocusin = function ( event ) {
		const element = this._element;
		if ( ! this._config.focus || element.contains( event.target ) || event.target === document ) {
			return;
		}
		const focusable = Array.prototype.filter.call(
			element.querySelectorAll( 'a[href], button, input, textarea, select, details, [tabindex], [contenteditable="true"]' ),
			function ( node ) {
				return ! isDisabled( node ) && '-1' !== node.getAttribute( 'tabindex' ) && isVisible( node );
			}
		);
		if ( ! focusable.length ) {
			element.focus();
		} else if ( this._lastTabBackward ) {
			focusable[ focusable.length - 1 ].focus();
		} else {
			focusable[ 0 ].focus();
		}
	};

	Modal.prototype.handleUpdate = function () {};

	Modal.prototype.dispose = function () {
		delete getStore( this._element ).modal;
	};

	defineStatics( Modal, 'modal' );

	/* ---------- Carousel ---------- */

	const CAROUSEL_DEFAULTS = { interval: 5000, keyboard: true, pause: 'hover', ride: false, touch: true, wrap: true };

	function Carousel( element, config ) {
		this._element = element;
		const data = {
			interval: element.hasAttribute( 'data-bs-interval' ) ? ( 'false' === element.getAttribute( 'data-bs-interval' ) ? false : readNumber( element.getAttribute( 'data-bs-interval' ), CAROUSEL_DEFAULTS.interval ) ) : undefined,
			keyboard: element.hasAttribute( 'data-bs-keyboard' ) ? readBool( element.getAttribute( 'data-bs-keyboard' ), true ) : undefined,
			pause: element.hasAttribute( 'data-bs-pause' ) ? ( 'false' === element.getAttribute( 'data-bs-pause' ) ? false : element.getAttribute( 'data-bs-pause' ) ) : undefined,
			ride: element.hasAttribute( 'data-bs-ride' ) ? element.getAttribute( 'data-bs-ride' ) : undefined,
			touch: element.hasAttribute( 'data-bs-touch' ) ? readBool( element.getAttribute( 'data-bs-touch' ), true ) : undefined,
			wrap: element.hasAttribute( 'data-bs-wrap' ) ? readBool( element.getAttribute( 'data-bs-wrap' ), true ) : undefined,
		};
		Object.keys( data ).forEach( function ( key ) {
			if ( undefined === data[ key ] ) {
				delete data[ key ];
			}
		} );
		this._config = Object.assign( {}, CAROUSEL_DEFAULTS, data, config || {} );
		this._interval = null;
		this._activeElement = null;
		this._isSliding = false;
		this._indicators = element.querySelector( '.carousel-indicators' );
		getStore( element ).carousel = this;
		this._addListeners();
		if ( 'carousel' === this._config.ride ) {
			this.cycle();
		}
	}

	Carousel.prototype._items = function () {
		return Array.prototype.slice.call( this._element.querySelectorAll( '.carousel-item' ) );
	};

	Carousel.prototype._active = function () {
		return this._element.querySelector( '.active.carousel-item' );
	};

	Carousel.prototype._addListeners = function () {
		const self = this;
		const element = this._element;
		if ( this._config.keyboard ) {
			element.addEventListener( 'keydown', function ( event ) {
				if ( /input|textarea/i.test( event.target.tagName ) ) {
					return;
				}
				const direction = { ArrowLeft: 'right', ArrowRight: 'left' }[ event.key ];
				if ( direction ) {
					event.preventDefault();
					self._slide( self._directionToOrder( direction ) );
				}
			} );
		}
		if ( 'hover' === this._config.pause ) {
			element.addEventListener( 'mouseenter', function () {
				self.pause();
			} );
			element.addEventListener( 'mouseleave', function () {
				self._maybeEnableCycle();
			} );
		}
		if ( this._config.touch ) {
			let startX = null;
			element.addEventListener( 'touchstart', function ( event ) {
				startX = event.touches[ 0 ].clientX;
			}, { passive: true } );
			element.addEventListener( 'touchend', function ( event ) {
				if ( null === startX ) {
					return;
				}
				const delta = event.changedTouches[ 0 ].clientX - startX;
				startX = null;
				if ( Math.abs( delta ) <= 40 ) {
					return;
				}
				self._slide( self._directionToOrder( delta > 0 ? 'right' : 'left' ) );
				if ( 'hover' === self._config.pause ) {
					self.pause();
					window.clearTimeout( self._touchTimeout );
					self._touchTimeout = window.setTimeout( function () {
						self._maybeEnableCycle();
					}, 500 + self._config.interval );
				}
			}, { passive: true } );
		}
	};

	Carousel.prototype._directionToOrder = function ( direction ) {
		if ( isRtl() ) {
			return 'left' === direction ? 'prev' : 'next';
		}
		return 'left' === direction ? 'next' : 'prev';
	};

	Carousel.prototype._orderToDirection = function ( order ) {
		if ( isRtl() ) {
			return 'prev' === order ? 'left' : 'right';
		}
		return 'prev' === order ? 'right' : 'left';
	};

	Carousel.prototype.next = function () {
		this._slide( 'next' );
	};

	Carousel.prototype.prev = function () {
		this._slide( 'prev' );
	};

	Carousel.prototype.nextWhenVisible = function () {
		if ( ! document.hidden && isVisible( this._element ) ) {
			this.next();
		}
	};

	Carousel.prototype.pause = function () {
		window.clearInterval( this._interval );
		this._interval = null;
	};

	Carousel.prototype.cycle = function () {
		this.pause();
		this._updateInterval();
		if ( ! this._config.interval ) {
			return;
		}
		const self = this;
		this._interval = window.setInterval( function () {
			self.nextWhenVisible();
		}, this._config.interval );
	};

	Carousel.prototype._maybeEnableCycle = function () {
		if ( ! this._config.ride ) {
			return;
		}
		if ( this._isSliding ) {
			const self = this;
			this._element.addEventListener( 'slid.bs.carousel', function () {
				self.cycle();
			}, { once: true } );
			return;
		}
		this.cycle();
	};

	Carousel.prototype._updateInterval = function () {
		const active = this._active();
		if ( ! active ) {
			return;
		}
		const itemInterval = readNumber( active.getAttribute( 'data-bs-interval' ), 0 );
		this._config.interval = itemInterval || this._config.defaultInterval || this._config.interval;
		if ( ! this._config.defaultInterval ) {
			this._config.defaultInterval = this._config.interval;
		}
	};

	Carousel.prototype.to = function ( index ) {
		const items = this._items();
		if ( index > items.length - 1 || index < 0 ) {
			return;
		}
		if ( this._isSliding ) {
			const self = this;
			this._element.addEventListener( 'slid.bs.carousel', function () {
				self.to( index );
			}, { once: true } );
			return;
		}
		const activeIndex = items.indexOf( this._active() );
		if ( activeIndex === index ) {
			return;
		}
		this._slide( index > activeIndex ? 'next' : 'prev', items[ index ] );
	};

	Carousel.prototype._setActiveIndicator = function ( index ) {
		if ( ! this._indicators ) {
			return;
		}
		const current = this._indicators.querySelector( '.active' );
		if ( current ) {
			current.classList.remove( 'active' );
			current.removeAttribute( 'aria-current' );
		}
		const next = this._indicators.querySelector( '[data-bs-slide-to="' + index + '"]' );
		if ( next ) {
			next.classList.add( 'active' );
			next.setAttribute( 'aria-current', 'true' );
		}
	};

	Carousel.prototype._slide = function ( order, element ) {
		if ( this._isSliding ) {
			return;
		}
		const items = this._items();
		const active = this._active();
		const isNext = 'next' === order;
		let nextElement = element;
		if ( ! nextElement ) {
			let index = items.indexOf( active ) + ( isNext ? 1 : -1 );
			if ( index < 0 || index >= items.length ) {
				if ( ! this._config.wrap ) {
					return;
				}
				index = ( index + items.length ) % items.length;
			}
			nextElement = items[ index ];
		}
		if ( ! nextElement || nextElement === active ) {
			return;
		}

		const nextIndex = items.indexOf( nextElement );
		const detail = {
			relatedTarget: nextElement,
			direction: this._orderToDirection( order ),
			from: items.indexOf( active ),
			to: nextIndex,
		};
		if ( trigger( this._element, 'slide.bs.carousel', detail ).defaultPrevented ) {
			return;
		}

		const isCycling = !! this._interval;
		this.pause();
		this._isSliding = true;
		this._setActiveIndicator( nextIndex );
		this._activeElement = nextElement;

		const directionalClass = isNext ? 'carousel-item-start' : 'carousel-item-end';
		const orderClass = isNext ? 'carousel-item-next' : 'carousel-item-prev';
		nextElement.classList.add( orderClass );
		reflow( nextElement );
		active.classList.add( directionalClass );
		nextElement.classList.add( directionalClass );

		const self = this;
		afterTransition( active, function () {
			nextElement.classList.remove( directionalClass, orderClass );
			nextElement.classList.add( 'active' );
			active.classList.remove( 'active', orderClass, directionalClass );
			self._isSliding = false;
			trigger( self._element, 'slid.bs.carousel', detail );
		}, this._element.classList.contains( 'slide' ) );

		if ( isCycling ) {
			this.cycle();
		}
	};

	Carousel.prototype.dispose = function () {
		this.pause();
		delete getStore( this._element ).carousel;
	};

	defineStatics( Carousel, 'carousel' );

	/* ---------- Toast ---------- */

	function Toast( element, config ) {
		this._element = element;
		this._config = Object.assign(
			{
				animation: readBool( element.getAttribute( 'data-bs-animation' ), true ),
				autohide: readBool( element.getAttribute( 'data-bs-autohide' ), true ),
				delay: readNumber( element.getAttribute( 'data-bs-delay' ), 5000 ),
			},
			config || {}
		);
		this._timeout = null;
		this._hasInteraction = false;
		getStore( element ).toast = this;

		const self = this;
		[ 'mouseover', 'focusin' ].forEach( function ( type ) {
			element.addEventListener( type, function () {
				self._hasInteraction = true;
				self._clearTimeout();
			} );
		} );
		[ 'mouseout', 'focusout' ].forEach( function ( type ) {
			element.addEventListener( type, function ( event ) {
				if ( event.relatedTarget && element.contains( event.relatedTarget ) ) {
					return;
				}
				self._hasInteraction = false;
				self._maybeScheduleHide();
			} );
		} );
	}

	Toast.prototype.isShown = function () {
		return this._element.classList.contains( 'show' );
	};

	Toast.prototype._clearTimeout = function () {
		window.clearTimeout( this._timeout );
		this._timeout = null;
	};

	Toast.prototype._maybeScheduleHide = function () {
		if ( ! this._config.autohide || this._hasInteraction ) {
			return;
		}
		const self = this;
		this._clearTimeout();
		this._timeout = window.setTimeout( function () {
			self.hide();
		}, this._config.delay );
	};

	Toast.prototype.show = function () {
		const element = this._element;
		if ( trigger( element, 'show.bs.toast' ).defaultPrevented ) {
			return;
		}
		this._clearTimeout();
		if ( this._config.animation ) {
			element.classList.add( 'fade' );
		}
		element.classList.remove( 'hide' );
		reflow( element );
		element.classList.add( 'show', 'showing' );
		const self = this;
		afterTransition( element, function () {
			element.classList.remove( 'showing' );
			trigger( element, 'shown.bs.toast' );
			self._maybeScheduleHide();
		}, this._config.animation );
	};

	Toast.prototype.hide = function () {
		const element = this._element;
		if ( ! this.isShown() ) {
			return;
		}
		if ( trigger( element, 'hide.bs.toast' ).defaultPrevented ) {
			return;
		}
		this._clearTimeout();
		element.classList.add( 'showing' );
		afterTransition( element, function () {
			element.classList.add( 'hide' );
			element.classList.remove( 'showing', 'show' );
			trigger( element, 'hidden.bs.toast' );
		}, this._config.animation );
	};

	Toast.prototype.dispose = function () {
		this._clearTimeout();
		delete getStore( this._element ).toast;
	};

	defineStatics( Toast, 'toast' );

	/* ---------- data API ---------- */

	document.addEventListener( 'click', function ( event ) {
		const target = event.target && event.target.closest ? event.target : null;
		if ( ! target ) {
			return;
		}

		// Collapse.
		const collapseTrigger = target.closest( '[data-bs-toggle="collapse"]' );
		if ( collapseTrigger ) {
			if ( 'A' === collapseTrigger.tagName ) {
				event.preventDefault();
			}
			const collapseTarget = getTarget( collapseTrigger );
			if ( collapseTarget ) {
				Collapse.getOrCreateInstance( collapseTarget, { toggle: false } ).toggle();
			}
		}

		// Modal.
		const modalTrigger = target.closest( '[data-bs-toggle="modal"]' );
		if ( modalTrigger ) {
			const modalTarget = getTarget( modalTrigger );
			if ( 'A' === modalTrigger.tagName || 'AREA' === modalTrigger.tagName ) {
				event.preventDefault();
			}
			if ( modalTarget && ! isDisabled( modalTrigger ) ) {
				// Only one modal at a time, like Bootstrap.
				document.querySelectorAll( '.modal.show' ).forEach( function ( open ) {
					const instance = Modal.getInstance( open );
					if ( instance && open !== modalTarget ) {
						instance.hide();
					}
				} );
				// Return focus to the trigger once the modal closes, as Bootstrap does.
				modalTarget.addEventListener( 'show.bs.modal', function ( showEvent ) {
					if ( showEvent.defaultPrevented ) {
						return;
					}
					modalTarget.addEventListener( 'hidden.bs.modal', function () {
						if ( isVisible( modalTrigger ) ) {
							modalTrigger.focus();
						}
					}, { once: true } );
				}, { once: true } );
				Modal.getOrCreateInstance( modalTarget ).toggle( modalTrigger );
			}
		}

		// Dismiss buttons.
		const dismiss = target.closest( '[data-bs-dismiss]' );
		if ( dismiss && ! isDisabled( dismiss ) ) {
			const type = dismiss.getAttribute( 'data-bs-dismiss' );
			if ( 'modal' === type || 'toast' === type ) {
				if ( 'A' === dismiss.tagName || 'AREA' === dismiss.tagName ) {
					event.preventDefault();
				}
				const container = getTarget( dismiss ) || dismiss.closest( '.' + type );
				if ( container ) {
					const Component = 'modal' === type ? Modal : Toast;
					Component.getOrCreateInstance( container ).hide();
				}
			}
		}

		// Carousel controls and indicators.
		const slideTrigger = target.closest( '[data-bs-slide], [data-bs-slide-to]' );
		if ( slideTrigger ) {
			const carouselElement = getTarget( slideTrigger ) || slideTrigger.closest( '.carousel' );
			if ( carouselElement && carouselElement.classList.contains( 'carousel' ) ) {
				event.preventDefault();
				const carousel = Carousel.getOrCreateInstance( carouselElement );
				const slideIndex = slideTrigger.getAttribute( 'data-bs-slide-to' );
				if ( null !== slideIndex ) {
					carousel.to( readNumber( slideIndex, 0 ) );
				} else if ( 'next' === slideTrigger.getAttribute( 'data-bs-slide' ) ) {
					carousel.next();
				} else {
					carousel.prev();
				}
				carousel._maybeEnableCycle();
			}
		}

		// Dropdown: toggles open/close, other clicks close open menus.
		const dropdownToggle = target.closest( DROPDOWN_TOGGLE );
		clearMenus( event );
		if ( dropdownToggle ) {
			event.preventDefault();
			Dropdown.getOrCreateInstance( dropdownToggle ).toggle();
		}
	} );

	document.addEventListener( 'keyup', function ( event ) {
		if ( 'Tab' === event.key ) {
			clearMenus( event );
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		const target = event.target;
		if ( ! target || ! target.closest ) {
			return;
		}
		const inMenu = target.closest( '.dropdown-menu' );
		const isToggle = target.matches( DROPDOWN_TOGGLE );
		if ( ! inMenu && ! isToggle ) {
			return;
		}
		const isInput = /input|textarea/i.test( target.tagName );
		const isUpOrDown = 'ArrowUp' === event.key || 'ArrowDown' === event.key;
		const isEscape = 'Escape' === event.key;
		if ( ( ! isUpOrDown && ! isEscape ) || ( isInput && ! isEscape ) ) {
			return;
		}

		let toggle = target;
		if ( ! isToggle ) {
			let sibling = inMenu.previousElementSibling;
			while ( sibling && ! sibling.matches( DROPDOWN_TOGGLE ) ) {
				sibling = sibling.previousElementSibling;
			}
			toggle = sibling || ( inMenu.parentNode ? inMenu.parentNode.querySelector( DROPDOWN_TOGGLE ) : null );
		}
		if ( ! toggle ) {
			return;
		}
		event.preventDefault();
		const instance = Dropdown.getOrCreateInstance( toggle );
		if ( isUpOrDown ) {
			event.stopPropagation();
			instance.show();
			instance._selectItem( event.key, target );
			return;
		}
		if ( instance._isShown() ) {
			event.stopPropagation();
			instance.hide();
			toggle.focus();
		}
	} );

	function autoInit() {
		document.querySelectorAll( '[data-bs-ride="carousel"]' ).forEach( function ( element ) {
			Carousel.getOrCreateInstance( element );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', autoInit );
	} else {
		autoInit();
	}

	const api = {
		Collapse: Collapse,
		Dropdown: Dropdown,
		Modal: Modal,
		Carousel: Carousel,
		Toast: Toast,
	};
	window.foldUi = api;
	// Theme scripts and integrations written for Bootstrap 5 keep working.
	if ( ! window.bootstrap ) {
		window.bootstrap = api;
	}
}( window, document ) );
