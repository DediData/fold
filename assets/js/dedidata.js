/**
 * DediData Script
 *
 * Front-end behavior for the Fold theme, written without jQuery (ADR-0001, ADR-0012).
 * DOM is built and changed only with safe APIs (ADR-0006).
 *
 * @package Fold
 */

( function () {
	'use strict';

	/* ---------- small DOM helpers (match the jQuery semantics the theme relied on) ---------- */

	function all( selector, context ) {
		return Array.prototype.slice.call( ( context || document ).querySelectorAll( selector ) );
	}

	function one( selector, context ) {
		return ( context || document ).querySelector( selector );
	}

	function childrenMatching( element, selector ) {
		return element ? Array.prototype.filter.call( element.children, function ( child ) {
			return child.matches( selector );
		} ) : [];
	}

	// Viewport size without the scrollbar, as jQuery's $( window ).width() / height().
	function viewportWidth() {
		return document.documentElement.clientWidth;
	}

	function viewportHeight() {
		return document.documentElement.clientHeight;
	}

	function scrollTopValue() {
		return window.pageYOffset || document.documentElement.scrollTop || 0;
	}

	function isVisible( element ) {
		return !! element && !! ( element.offsetWidth || element.offsetHeight || element.getClientRects().length );
	}

	// Sets an inline style; numbers become pixels, like jQuery's .css( name, number ).
	function setStyle( element, property, value ) {
		if ( ! element ) {
			return;
		}
		element.style.setProperty( property, 'number' === typeof value ? value + 'px' : value );
	}

	function setStyleAll( elements, property, value ) {
		elements.forEach( function ( element ) {
			setStyle( element, property, value );
		} );
	}

	function addClasses( elements, classes ) {
		const names = classes.split( ' ' ).filter( Boolean );
		elements.forEach( function ( element ) {
			element.classList.add.apply( element.classList, names );
		} );
	}

	function removeClasses( elements, classes ) {
		const names = classes.split( ' ' ).filter( Boolean );
		elements.forEach( function ( element ) {
			element.classList.remove.apply( element.classList, names );
		} );
	}

	// Measures elements hidden with display:none the way jQuery does: shown briefly, invisibly.
	function measure( element, callback ) {
		const style = getComputedStyle( element );
		if ( /^(none|table(?!-c[ea]).+)/.test( style.display ) && ( ! element.getClientRects().length || ! element.getBoundingClientRect().width ) ) {
			const saved = {
				position: element.style.position,
				visibility: element.style.visibility,
				display: element.style.display,
			};
			element.style.position = 'absolute';
			element.style.visibility = 'hidden';
			element.style.display = 'block';
			const result = callback( getComputedStyle( element ) );
			element.style.position = saved.position;
			element.style.visibility = saved.visibility;
			element.style.display = saved.display;
			return result;
		}
		return callback( style );
	}

	function boxSize( element, dimension, extra ) {
		if ( ! element ) {
			return 0;
		}
		return measure( element, function ( style ) {
			const sides = 'width' === dimension ? [ 'Left', 'Right' ] : [ 'Top', 'Bottom' ];
			const isBorderBox = 'border-box' === style.boxSizing;
			let value = parseFloat( style[ dimension ] );
			if ( isNaN( value ) || ( ! value && 'inline' === style.display ) ) {
				value = element.getBoundingClientRect()[ dimension ];
				// getBoundingClientRect() is a border-box size.
				if ( 'content' === extra || 'padding' === extra ) {
					sides.forEach( function ( side ) {
						value -= ( parseFloat( style[ 'border' + side + 'Width' ] ) || 0 );
						if ( 'content' === extra ) {
							value -= ( parseFloat( style[ 'padding' + side ] ) || 0 );
						}
					} );
				}
				return value;
			}
			const padding = sides.reduce( function ( sum, side ) {
				return sum + ( parseFloat( style[ 'padding' + side ] ) || 0 );
			}, 0 );
			const border = sides.reduce( function ( sum, side ) {
				return sum + ( parseFloat( style[ 'border' + side + 'Width' ] ) || 0 );
			}, 0 );
			if ( isBorderBox ) {
				return 'content' === extra ? value - padding - border : value;
			}
			return 'content' === extra ? value : value + padding + border;
		} );
	}

	// jQuery .width() / .height(): content box.
	function contentWidth( element ) {
		return boxSize( element, 'width', 'content' );
	}

	function contentHeight( element ) {
		return boxSize( element, 'height', 'content' );
	}

	// jQuery .outerWidth() / .outerHeight(): border box.
	function outerWidth( element ) {
		return boxSize( element, 'width', 'border' );
	}

	function outerHeight( element ) {
		return boxSize( element, 'height', 'border' );
	}

	// jQuery .offset(): document coordinates; hidden elements report 0, 0.
	function offset( element ) {
		if ( ! element || ! element.getClientRects().length ) {
			return { top: 0, left: 0 };
		}
		const rect = element.getBoundingClientRect();
		return {
			top: rect.top + window.pageYOffset,
			left: rect.left + window.pageXOffset,
		};
	}

	// Calls handler( event ) with `this` set to each element from the target up that matches selector,
	// like a delegated jQuery handler.
	function delegate( target, types, selector, handler, options ) {
		types.split( ' ' ).forEach( function ( type ) {
			target.addEventListener( type, function ( event ) {
				let node = event.target;
				while ( node && node !== target && node.nodeType === 1 ) {
					if ( node.matches( selector ) ) {
						if ( false === handler.call( node, event ) ) {
							event.preventDefault();
							event.stopPropagation();
						}
					}
					node = node.parentNode;
				}
			}, options || false );
		} );
	}

	// Delegated mouseenter/mouseleave: these events do not bubble, so listen in the capture phase.
	function delegateHover( target, types, selector, handler ) {
		types.split( ' ' ).forEach( function ( type ) {
			target.addEventListener( type, function ( event ) {
				if ( event.target && event.target.nodeType === 1 && event.target.matches( selector ) ) {
					handler.call( event.target, event );
				}
			}, true );
		} );
	}

	const defaultDisplays = {};
	function defaultDisplay( element ) {
		const name = element.nodeName;
		if ( ! defaultDisplays[ name ] ) {
			const probe = document.body.appendChild( document.createElement( name ) );
			defaultDisplays[ name ] = getComputedStyle( probe ).display;
			probe.remove();
			if ( 'none' === defaultDisplays[ name ] ) {
				defaultDisplays[ name ] = 'block';
			}
		}
		return defaultDisplays[ name ];
	}

	function showElement( element ) {
		element.style.display = '';
		if ( 'none' === getComputedStyle( element ).display ) {
			element.style.display = defaultDisplay( element );
		}
	}

	function swing( progress ) {
		return 0.5 - Math.cos( progress * Math.PI ) / 2;
	}

	// Opacity fade with jQuery's default timing (400 ms, swing).
	const fadeAnimations = new WeakMap();
	function stopFade( element ) {
		const frame = fadeAnimations.get( element );
		if ( frame ) {
			cancelAnimationFrame( frame );
			fadeAnimations.delete( element );
		}
	}

	function fade( element, show ) {
		stopFade( element );
		const wasHidden = 'none' === getComputedStyle( element ).display;
		if ( show && wasHidden ) {
			element.style.opacity = '0';
			showElement( element );
		}
		const from = parseFloat( getComputedStyle( element ).opacity ) || 0;
		// Target the stylesheet opacity for fade-in, measured without the inline value.
		const inline = element.style.opacity;
		element.style.opacity = '';
		const cssOpacity = parseFloat( getComputedStyle( element ).opacity );
		element.style.opacity = inline;
		const to = show ? ( isNaN( cssOpacity ) ? 1 : cssOpacity ) : 0;
		const start = performance.now();
		function step( now ) {
			const progress = Math.min( 1, ( now - start ) / 400 );
			element.style.opacity = String( from + ( to - from ) * swing( progress ) );
			if ( progress < 1 ) {
				fadeAnimations.set( element, requestAnimationFrame( step ) );
				return;
			}
			fadeAnimations.delete( element );
			if ( ! show ) {
				element.style.display = 'none';
			}
			element.style.opacity = '';
		}
		fadeAnimations.set( element, requestAnimationFrame( step ) );
	}

	// Animated page scroll (replaces jQuery's animate( { scrollTop } )).
	let scrollAnimation = null;
	// The stylesheet sets scroll-behavior: smooth on the root. While this script animates the scroll itself, each
	// per-frame position must apply at once: under smooth behavior every write starts a new smooth scroll that
	// chases the previous one, so the page lags, overshoots and jerks (ADR-0118).
	function smoothScrollOff( off ) {
		document.documentElement.style.scrollBehavior = off ? 'auto' : '';
	}

	function stopScroll() {
		if ( scrollAnimation ) {
			cancelAnimationFrame( scrollAnimation );
			scrollAnimation = null;
			smoothScrollOff( false );
		}
	}

	// The visitor's own scrolling always wins: a wheel turn, touch, scrollbar press or key stops an animated scroll
	// at once. Before, the script kept writing its positions over the visitor's scroll, so the page seemed stuck
	// and then jerked up and down between the two (ADR-0118).
	[ 'wheel', 'touchstart', 'pointerdown', 'keydown' ].forEach(
		function ( type ) {
			window.addEventListener(
				type,
				function () {
					stopScroll();
				},
				{ passive: true, capture: true }
			);
		}
	);

	function setPageScroll( top ) {
		smoothScrollOff( true );
		document.documentElement.scrollTop = top;
		document.body.scrollTop = top;
		if ( ! scrollAnimation ) {
			smoothScrollOff( false );
		}
	}

	function animateScroll( top, duration, easing, done ) {
		stopScroll();
		const from = scrollTopValue();
		const start = performance.now();
		function step( now ) {
			const progress = Math.min( 1, ( now - start ) / duration );
			setPageScroll( from + ( top - from ) * easing( progress ) );
			if ( progress < 1 ) {
				scrollAnimation = requestAnimationFrame( step );
				return;
			}
			scrollAnimation = null;
			smoothScrollOff( false );
			if ( done ) {
				done();
			}
		}
		smoothScrollOff( true );
		scrollAnimation = requestAnimationFrame( step );
	}

	// WooCommerce and other plugins still fire their events through jQuery when they load it;
	// listen through it only when it is present, without making the theme depend on it.
	function onJQueryEvent( target, type, handler ) {
		if ( window.jQuery ) {
			window.jQuery( target ).on( type, handler );
		}
	}

	function triggerJQueryEvent( target, type ) {
		if ( window.jQuery ) {
			window.jQuery( target ).trigger( type );
		}
	}

	// Runs like jQuery( document ).ready(): after parsing, in a later task.
	function onReady( callback ) {
		if ( 'loading' === document.readyState ) {
			document.addEventListener( 'DOMContentLoaded', callback );
		} else {
			window.setTimeout( callback );
		}
	}

	// Runs now, or when a prerendered page is shown (Speculation Rules, ADR-0044),
	// so side effects the visitor must see happen only once the page is visible.
	function whenActivated( callback ) {
		if ( document.prerendering ) {
			document.addEventListener( 'prerenderingchange', callback, { once: true } );
		} else {
			callback();
		}
	}

	/*
	 * Full Font Awesome without blocking rendering (ADR-0083). The theme draws its own icons (fold-icons.css,
	 * names listed in its --fold-icons property); the full stylesheet is added in "always" mode, or in "auto"
	 * mode when the page, including inert tab templates, has another Font Awesome icon. A deferred script
	 * runs after the document is parsed, so every element is there.
	 */
	( function loadFontAwesome( config ) {
		if ( ! config || 'string' !== typeof config.url || ! /^(https?:)?\/\//.test( config.url ) ) {
			return;
		}
		function load() {
			if ( document.getElementById( 'fold-font-awesome-css' ) ) {
				return;
			}
			const link = document.createElement( 'link' );
			link.id = 'fold-font-awesome-css';
			link.rel = 'stylesheet';
			link.href = config.url;
			document.head.appendChild( link );
		}
		if ( 'always' === config.mode ) {
			load();
			return;
		}
		const own = ' ' + getComputedStyle( document.documentElement ).getPropertyValue( '--fold-icons' ).replace( /["']/g, '' ).trim() + ' ';
		const styles = /^(fa|fas|far|fab|fa-solid|fa-regular|fa-brands|fa-classic|fa-sharp|fa-sharp-solid)$/;
		const helpers = /^fa-(fw|width-auto|[0-9]*xs|[0-9]*xl|[0-9]+x|sm|lg|li|ul|border|inverse|pull-(left|right|start|end)|spin.*|pulse|beat.*|fade|bounce|flip.*|shake|rotate-.+|stack.*|swap-opacity)$/;
		function hasOtherIcon( root ) {
			const elements = root.querySelectorAll( '[class*="fa"]' );
			for ( let i = 0; i < elements.length; i++ ) {
				const names = ( elements[ i ].getAttribute( 'class' ) || '' ).split( /\s+/ );
				let styled = false;
				let other = false;
				names.forEach( function ( name ) {
					if ( styles.test( name ) ) {
						styled = true;
					} else if ( 0 === name.indexOf( 'fa-' ) && ! helpers.test( name ) && -1 === own.indexOf( ' ' + name + ' ' ) ) {
						other = true;
					}
				} );
				if ( styled && other ) {
					return true;
				}
			}
			return false;
		}
		if ( hasOtherIcon( document ) || all( 'template' ).some( function ( template ) {
			return template.content && hasOtherIcon( template.content );
		} ) ) {
			load();
		}
	}( window.foldFontAwesome ) );

	onReady(
		function () {
			// Storage can be unavailable in private browsing or restricted browser contexts.
			function getStoredValue( key ) {
				try {
					return window.localStorage.getItem( key );
				} catch ( error ) {
					return null;
				}
			}

			function setStoredValue( key, value ) {
				try {
					window.localStorage.setItem( key, value );
				} catch ( error ) {
					// Keep the theme functional when browser storage is unavailable.
				}
			}

			// Announce cart-count changes without changing the visible numeric badge.
			const cartAnnouncement = document.getElementById( 'cart-count-announcement' );
			if ( cartAnnouncement ) {
				const initialBadge = document.querySelector( '.cart-count' );
				let previousCartCount = initialBadge ? Number( initialBadge.getAttribute( 'data-cart-count' ) ) : 0;

				onJQueryEvent( document.body, 'wc_fragments_refreshed', function () {
					const badge = document.querySelector( '.cart-count' );
					if ( ! badge || ! badge.hasAttribute( 'data-cart-count' ) || ! badge.hasAttribute( 'data-cart-announcement' ) ) {
						return;
					}

					const currentCartCount = Number( badge.getAttribute( 'data-cart-count' ) );
					if ( ! Number.isFinite( currentCartCount ) || currentCartCount === previousCartCount ) {
						return;
					}

					previousCartCount = currentCartCount;
					cartAnnouncement.textContent = badge.getAttribute( 'data-cart-announcement' );
				} );
			}
			// Move focus to the search field after Bootstrap has made the modal visible.
			const searchModal = document.getElementById( 'searchModal' );
			if ( searchModal ) {
				searchModal.addEventListener( 'shown.bs.modal', function () {
					const searchInput = searchModal.querySelector( 'input[type="search"]' );
					if ( searchInput ) {
						searchInput.focus();
					}
				} );
			}

			// Refresh the legacy header badge after WooCommerce Blocks updates the cart through the Store API.
			document.body.addEventListener( 'wc-blocks_added_to_cart', function ( event ) {
				// Legacy jQuery bridges already refresh cart fragments; avoid a duplicate request for those events.
				if ( event.detail && event.detail.preserveCartData ) {
					triggerJQueryEvent( document.body, 'wc_fragment_refresh' );
				}
			} );

			// Provide the inline feedback expected by forms marked for validation.
			(function initFormValidationFeedback() {
				const formSelector = 'form[data-toggle="validator"]';
				const fieldSelector = 'input, textarea, select';

				// Comment form: use the same feedback instead of the browser's (replaces server-side output buffering).
				document.querySelectorAll( 'form.comment-form' ).forEach( function ( form ) {
					form.removeAttribute( 'novalidate' );
					if ( ! form.hasAttribute( 'data-toggle' ) ) {
						form.setAttribute( 'data-toggle', 'validator' );
					}
				} );

				function getValidationParts(field) {
					if ( ! field || ! field.form || ! field.form.matches( formSelector ) || ! field.matches( fieldSelector ) ) {
						return null;
					}

					const group = field.closest( '.form-group' );
					const feedback = group ? group.querySelector( '.help-block.with-errors' ) : null;
					return feedback ? { group: group, feedback: feedback } : null;
				}

				function clearValidationError(field, parts) {
					parts.feedback.textContent = '';
					field.classList.remove( 'is-invalid' );
					field.removeAttribute( 'aria-invalid' );
					parts.group.classList.remove( 'has-error' );

					const describedBy = ( field.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( Boolean );
					if ( parts.feedback.id ) {
						const index = describedBy.indexOf( parts.feedback.id );
						if ( index !== -1 ) {
							describedBy.splice( index, 1 );
						}
					}
					if ( describedBy.length ) {
						field.setAttribute( 'aria-describedby', describedBy.join( ' ' ) );
					} else {
						field.removeAttribute( 'aria-describedby' );
					}
				}

				function showValidationError(field, parts) {
					const message = field.getAttribute( 'data-error' ) || field.validationMessage;
					if ( ! message ) {
						return;
					}

					if ( ! parts.feedback.id ) {
						parts.feedback.id = field.id ? field.id + '-error' : 'fold-validation-error';
					}
					parts.feedback.textContent = message;
					parts.feedback.setAttribute( 'aria-live', 'polite' );
					parts.feedback.setAttribute( 'aria-atomic', 'true' );
					field.classList.add( 'is-invalid' );
					field.setAttribute( 'aria-invalid', 'true' );
					parts.group.classList.add( 'has-error' );

					const describedBy = ( field.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( Boolean );
					if ( ! describedBy.includes( parts.feedback.id ) ) {
						describedBy.push( parts.feedback.id );
					}
					field.setAttribute( 'aria-describedby', describedBy.join( ' ' ) );
				}

				// The invalid event does not bubble, so capture it at the document level.
				document.addEventListener( 'invalid', function ( event ) {
					const parts = getValidationParts( event.target );
					if ( parts ) {
						showValidationError( event.target, parts );
					}
				}, true );

				function updateValidationFeedback(event) {
					const field = event.target;
					if ( ! field || 'true' !== field.getAttribute( 'aria-invalid' ) ) {
						return;
					}
					const parts = getValidationParts( field );
					if ( ! parts ) {
						return;
					}
					if ( field.validity.valid ) {
						clearValidationError( field, parts );
					} else {
						showValidationError( field, parts );
					}
				}

				document.addEventListener( 'input', updateValidationFeedback );
				document.addEventListener( 'change', updateValidationFeedback );
				document.addEventListener( 'reset', function ( event ) {
					if ( ! event.target.matches( formSelector ) ) {
						return;
					}
					event.target.querySelectorAll( fieldSelector ).forEach( function ( field ) {
						if ( 'true' !== field.getAttribute( 'aria-invalid' ) ) {
							return;
						}
						const parts = getValidationParts( field );
						if ( parts ) {
							clearValidationError( field, parts );
						}
					} );
				} );
			})();

			// Keep header carousel rotation under explicit, accessible control.
			(function initHeaderCarouselRotation() {
				const element = document.getElementById( 'HeaderCarousel' );
				if ( ! element ) {
					return;
				}

				const slides = element.querySelectorAll( '.carousel-item' );
				const control = element.querySelector( '.carousel-rotation-control' );
				const bootstrapApi = window.foldUi || window.bootstrap;
				if ( slides.length < 2 || ! control || ! bootstrapApi || ! bootstrapApi.Carousel ) {
					if ( control ) {
						control.hidden = true;
					}
					return;
				}

				control.hidden = false;

				const carousel = bootstrapApi.Carousel.getOrCreateInstance(
					element,
					{ pause: false, ride: false }
				);
				const motionPreference = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : null;
				let rotationEnabled = !( motionPreference && motionPreference.matches );
				let isPlaying = false;
				let focusPaused = false;
				let pointerPaused = false;
				let motionOverride = false;
				let controlPointerActivation = false;

				function updateControl() {
					const label = rotationEnabled ? control.getAttribute( 'data-fold-pause-label' ) : control.getAttribute( 'data-fold-resume-label' );
					// Icon-only button: pause while rotating, play while paused; the label stays for assistive tech.
					let icon = control.querySelector( 'i' );
					if ( ! icon ) {
						icon = document.createElement( 'i' );
						icon.setAttribute( 'aria-hidden', 'true' );
						control.replaceChildren( icon );
					}
					icon.className = rotationEnabled ? 'fas fa-pause' : 'fas fa-play';
					control.setAttribute( 'aria-label', label );
					control.setAttribute( 'title', label );
				}

				function pauseRotation() {
					carousel.pause();
					isPlaying = false;
					updateControl();
				}

				function startRotation() {
					if ( ! rotationEnabled || focusPaused || pointerPaused || ( motionPreference && motionPreference.matches && ! motionOverride ) ) {
						pauseRotation();
						return;
					}
					carousel.cycle();
					isPlaying = true;
					updateControl();
				}

				control.addEventListener( 'pointerdown', function () {
					controlPointerActivation = true;
				} );
				document.addEventListener( 'pointerup', function () {
					controlPointerActivation = false;
				}, true );
				document.addEventListener( 'pointercancel', function () {
					controlPointerActivation = false;
				}, true );

				control.addEventListener( 'click', function () {
					controlPointerActivation = false;
					rotationEnabled = ! rotationEnabled;
					if ( rotationEnabled ) {
						focusPaused = false;
						pointerPaused = false;
						motionOverride = true;
						startRotation();
					} else {
						motionOverride = false;
						pauseRotation();
					}
				} );

				element.addEventListener( 'focusin', function ( event ) {
					if ( ! element.contains( event.relatedTarget ) ) {
						focusPaused = true;
						// Pointer activation of the rotation control must retain its pre-focus state,
						// so clicking Pause does not become an accidental Resume.
						if ( ! controlPointerActivation ) {
							rotationEnabled = false;
						}
						pauseRotation();
					}
				} );

				element.addEventListener( 'pointerdown', function ( event ) {
					if ( 'touch' === event.pointerType && ! event.target.closest( '.carousel-rotation-control' ) ) {
						rotationEnabled = false;
						pauseRotation();
					}
				} );

				element.addEventListener( 'pointerenter', function ( event ) {
					if ( 'mouse' === event.pointerType ) {
						pointerPaused = true;
						if ( isPlaying ) {
							pauseRotation();
						}
					}
				} );

				element.addEventListener( 'pointerleave', function ( event ) {
					if ( 'mouse' === event.pointerType ) {
						pointerPaused = false;
						startRotation();
					}
				} );

				if ( motionPreference ) {
					const handleMotionPreferenceChange = function ( event ) {
						if ( event.matches ) {
							rotationEnabled = false;
							motionOverride = false;
							pauseRotation();
						}
					};
					if ( typeof motionPreference.addEventListener === 'function' ) {
						motionPreference.addEventListener( 'change', handleMotionPreferenceChange );
					} else if ( typeof motionPreference.addListener === 'function' ) {
						motionPreference.addListener( handleMotionPreferenceChange );
					}
				}

				updateControl();
				startRotation();
			})();

			// Move some of main menu items to second header if there isn't any menu there
			const firstMenu = one( '#first-header-bar ul' );
			if ( firstMenu ) {
				let secondMenu   = one( '#second-header-bar ul' );
				const firstItems = childrenMatching( firstMenu, 'li' );
				if ( firstItems.length > 1 && ! secondMenu ) {
					const half   = Math.floor( firstItems.length / 2 ) + 1;
					const toMove = firstItems.slice( half );
					const secondBar = one( '#second-header-bar' );

					// Only create a second menu when there are items to move.
					if ( toMove.length && secondBar ) {
						secondMenu           = document.createElement( 'ul' );
						secondMenu.id        = 'menu-top-bar-first';
						secondMenu.className = 'navbar-nav mx-2';
						secondBar.prepend( secondMenu );
						const isNormalMenu = all( '#first-header-bar ul' ).some( function ( menu ) {
							return menu.classList.contains( 'normal-menu' );
						} );
						secondBar.classList.add( isNormalMenu ? 'normal-menu' : 'mega-menu' );
						toMove.forEach( function ( item ) {
							secondMenu.appendChild( item );
						} );
					}
				}
			}//end if

			// Change theme light/dark
			// Reading theme from localStorage
			const root = document.documentElement;
			const body = document.body;
			let currentData = root.getAttribute( 'data-fold-default-theme' ) || root.getAttribute( 'data-bs-theme' );
			if ( currentData !== 'light' && currentData !== 'dark' ) {
				currentData = 'light';
			}
			const themeStorageKey = root.getAttribute( 'data-fold-theme-storage-key' ) || 'theme';
			const storedTheme = getStoredValue( themeStorageKey );
			const validStoredTheme = storedTheme === 'light' || storedTheme === 'dark' ? storedTheme : null;
			let savedTheme = currentData;
			if ( ! body.classList.contains( 'light-only-theme' ) && ! body.classList.contains( 'dark-only-theme' ) ) {
				savedTheme = validStoredTheme || currentData;
			}

			// Swaps .bg-light and .bg-dark on every element, as the theme toggle always has.
			function swapLightDarkBackgrounds() {
				const lights = all( '.bg-light' );
				const darks  = all( '.bg-dark' );
				lights.forEach( function ( element ) {
					element.classList.remove( 'bg-light' );
					element.classList.add( 'bg-dark' );
				} );
				darks.forEach( function ( element ) {
					// An element with both classes keeps both, as the original three-step swap did.
					if ( -1 === lights.indexOf( element ) ) {
						element.classList.remove( 'bg-dark' );
					}
					element.classList.add( 'bg-light' );
				} );
			}

			// The theme-color meta tag (printed with the PWA, ADR-0082) follows the light/dark mode on screen.
			const themeColorMeta = document.querySelector( 'meta[name="theme-color"][data-fold-light][data-fold-dark]' );
			function setThemeColor( theme ) {
				if ( ! themeColorMeta ) {
					return;
				}
				const color = themeColorMeta.getAttribute( 'dark' === theme ? 'data-fold-dark' : 'data-fold-light' );
				if ( color && /^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/i.test( color ) ) {
					themeColorMeta.setAttribute( 'content', color );
				}
			}

			function setBodyThemeClasses( theme ) {
				setThemeColor( theme );
				if ( 'dark' === theme ) {
					if ( body.classList.contains( 'light-theme' ) ) {
						body.classList.remove( 'light-theme' );
						body.classList.add( 'dark-theme' );
					}
					body.classList.add( 'is-dark-theme' );
				} else {
					if ( body.classList.contains( 'dark-theme' ) ) {
						body.classList.remove( 'dark-theme' );
						body.classList.add( 'light-theme' );
					}
					body.classList.remove( 'is-dark-theme' );
				}
			}

			// Every color-mode toggle (header bar, phone bar, floating fallback, a child theme's own; ADR-0089).
			const themeToggles = all( '.theme-toggle' );
			root.setAttribute( 'data-bs-theme', savedTheme );
			// The toggle draws its moon/sun icons in CSS (ADR-0085); a child theme's older text-only button keeps its emoji.
			function syncThemeToggles( theme ) {
				themeToggles.forEach( function ( toggle ) {
					if ( ! toggle.firstElementChild ) {
						toggle.textContent = theme === 'dark' ? '☀️' : '🌙';
					}
					toggle.setAttribute( 'aria-pressed', theme === 'dark' ? 'true' : 'false' );
				} );
			}
			syncThemeToggles( savedTheme );
			if ( savedTheme === 'dark' ) {
				if ( ! body.classList.contains( 'dark-only-theme' ) && null !== validStoredTheme && currentData !== validStoredTheme ) {
					swapLightDarkBackgrounds();
				}
			} else if ( ! body.classList.contains( 'light-only-theme' ) && null !== validStoredTheme && currentData !== validStoredTheme ) {
				swapLightDarkBackgrounds();
			}
			setBodyThemeClasses( savedTheme );
			themeToggles.forEach( function ( toggle ) {
				toggle.addEventListener(
					'click',
					function () {
						const current = root.getAttribute( 'data-bs-theme' );
						const next    = current === 'dark' ? 'light' : 'dark';
						root.setAttribute( 'data-bs-theme', next );
						setStoredValue( themeStorageKey, next );
						syncThemeToggles( next );
						swapLightDarkBackgrounds();
						setBodyThemeClasses( next );
					}
				);
			} );

			/*
			 * Phone drawer (ADR-0089): below 768 px the top menu's collapse is an off-canvas panel. The header
			 * menus move into it (one copy of each menu) while their own bar is hidden by CSS; focus is trapped,
			 * Escape, the close button and the backdrop close it, focus returns to the menu button.
			 */
			const drawerToggler = one( '[data-fold-drawer]' );
			const drawer = drawerToggler ? document.getElementById( drawerToggler.getAttribute( 'data-fold-drawer' ) ) : null;
			if ( drawer ) {
				const phoneQuery = window.matchMedia( '(max-width: 767.98px)' );
				const drawerHost = drawer.closest( 'nav' ) || body;
				const movedMenus = [];
				let drawerBackdrop = null;
				const focusableInDrawer = function () {
					return all( 'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])', drawer ).filter( function ( element ) {
						return element.getClientRects().length > 0 && 'hidden' !== getComputedStyle( element ).visibility;
					} );
				};
				const mountHeaderMenus = function () {
					const headerCollapse = document.getElementById( 'header-navbar-collapse' );
					const headerNav = headerCollapse ? headerCollapse.closest( 'nav' ) : null;
					if ( ! phoneQuery.matches || movedMenus.length || ! headerNav || 'none' !== getComputedStyle( headerNav ).display ) {
						return;
					}
					const sideBar = one( '#second-header-bar', drawer );
					const sideMenu = sideBar ? one( ':scope > ul', sideBar ) : null;
					let anchor = sideMenu;
					childrenMatching( headerCollapse, 'ul' ).forEach( function ( menu ) {
						movedMenus.push( menu );
						if ( anchor ) {
							anchor.after( menu );
						} else if ( sideBar ) {
							sideBar.prepend( menu );
						} else {
							drawer.appendChild( menu );
						}
						anchor = menu;
					} );
				};
				const unmountHeaderMenus = function () {
					const headerCollapse = document.getElementById( 'header-navbar-collapse' );
					if ( headerCollapse ) {
						movedMenus.forEach( function ( menu ) {
							headerCollapse.appendChild( menu );
						} );
					}
					movedMenus.length = 0;
				};
				const closeDrawer = function ( returnFocus ) {
					if ( ! drawer.classList.contains( 'is-open' ) ) {
						return;
					}
					drawer.classList.remove( 'is-open' );
					drawerToggler.setAttribute( 'aria-expanded', 'false' );
					root.classList.remove( 'fold-drawer-open' );
					if ( drawerBackdrop ) {
						drawerBackdrop.remove();
						drawerBackdrop = null;
					}
					if ( returnFocus ) {
						drawerToggler.focus();
					}
				};
				const openDrawer = function () {
					mountHeaderMenus();
					drawerBackdrop = document.createElement( 'div' );
					drawerBackdrop.className = 'fold-drawer-backdrop';
					drawerBackdrop.addEventListener( 'click', function () { closeDrawer( true ); } );
					drawerHost.insertBefore( drawerBackdrop, drawerHost.firstChild );
					drawer.classList.add( 'is-open' );
					drawerToggler.setAttribute( 'aria-expanded', 'true' );
					root.classList.add( 'fold-drawer-open' );
					openSubMenus( true );
					const first = focusableInDrawer()[0];
					if ( first ) {
						window.setTimeout( function () { first.focus(); }, 30 );
					}
				};
				drawerToggler.addEventListener( 'click', function () {
					if ( drawer.classList.contains( 'is-open' ) ) {
						closeDrawer( true );
					} else {
						openDrawer();
					}
				} );
				all( '.fold-drawer-close', drawer ).forEach( function ( button ) {
					button.addEventListener( 'click', function () { closeDrawer( true ); } );
				} );
				drawer.addEventListener( 'click', function ( event ) {
					const link = event.target.closest( 'a[href]' );
					if ( link && ! link.classList.contains( 'dropDownT' ) && drawer.classList.contains( 'is-open' ) ) {
						closeDrawer( false );
					}
				} );
				document.addEventListener( 'keydown', function ( event ) {
					if ( ! drawer.classList.contains( 'is-open' ) ) {
						return;
					}
					if ( 'Escape' === event.key ) {
						event.preventDefault();
						closeDrawer( true );
						return;
					}
					if ( 'Tab' !== event.key ) {
						return;
					}
					const focusable = focusableInDrawer();
					if ( ! focusable.length ) {
						return;
					}
					const firstItem = focusable[0];
					const lastItem = focusable[ focusable.length - 1 ];
					if ( event.shiftKey && ( document.activeElement === firstItem || ! drawer.contains( document.activeElement ) ) ) {
						event.preventDefault();
						lastItem.focus();
					} else if ( ! event.shiftKey && ( document.activeElement === lastItem || ! drawer.contains( document.activeElement ) ) ) {
						event.preventDefault();
						firstItem.focus();
					}
				} );
				const onViewportChange = function () {
					if ( phoneQuery.matches ) {
						mountHeaderMenus();
					} else {
						closeDrawer( false );
						unmountHeaderMenus();
					}
				};
				if ( phoneQuery.addEventListener ) {
					phoneQuery.addEventListener( 'change', onViewportChange );
				}
				mountHeaderMenus();

				/*
				 * Drawer submenu accordion (ADR-0100): each first-level parent has its own toggle button
				 * (printed hidden by the nav walker, shown by CSS only inside the phone drawer). Submenus start
				 * collapsed except the current page's branch. In the drawer the parent link is a plain link:
				 * the capture listener keeps the dropdown and double-tap handlers away from it.
				 */
				const setSubnav = function ( toggle, open ) {
					const item = toggle.closest( 'li' );
					toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
					if ( item ) {
						item.classList.toggle( 'fold-subnav-open', open );
					}
				};
				all( '.fold-subnav-toggle' ).forEach( function ( toggle ) {
					const item = toggle.closest( 'li' );
					toggle.removeAttribute( 'hidden' );
					setSubnav( toggle, !! item && item.matches( '.current-menu-item, .current-menu-parent, .current-menu-ancestor' ) );
					toggle.addEventListener( 'click', function () {
						setSubnav( toggle, 'true' !== toggle.getAttribute( 'aria-expanded' ) );
					} );
				} );
				drawer.addEventListener(
					'click',
					function ( event ) {
						if ( phoneQuery.matches && event.target.closest && event.target.closest( 'a.dropDownT' ) ) {
							event.stopPropagation();
						}
					},
					true
				);
			}
			// True for an element inside the phone drawer, where the accordion owns the submenu state.
			const inPhoneDrawer = function ( element ) {
				return !! drawer && viewportWidth() < 768 && drawer.contains( element );
			};

			addClasses( all( '#top-menu img, #no-header-top-menu img' ), 'transition' );

			/* Start open submenus by default on mobile devices. */
			const mobileSubmenuSelector = '#top-navbar-collapse .menu-item-has-children, #header-navbar-collapse .menu-item-has-children';
			let wasMobileViewport = null;
			function openSubMenus( resetDismissed ) {
				const subMenus = all( mobileSubmenuSelector );
				if ( ! subMenus.length ) {
					return;
				}

				const isMobile = viewportWidth() < 768;
				const enteredMobileViewport = isMobile && false === wasMobileViewport;
				const initialMobileViewport = isMobile && null === wasMobileViewport;
				subMenus.forEach(
					function ( item ) {
						item.classList.toggle( 'open', isMobile );
					}
				);
				subMenus.forEach(
					function ( item ) {
						const toggles = childrenMatching( item, 'a.dropDownT' );
						if ( ! toggles.length ) {
							return;
						}
						if ( inPhoneDrawer( item ) ) {
							// The drawer's toggle button carries the state; the parent link is a plain link there.
							toggles.forEach( function ( toggle ) {
								toggle.removeAttribute( 'aria-expanded' );
							} );
							return;
						}
						if ( resetDismissed || enteredMobileViewport || initialMobileViewport ) {
							item.classList.remove( 'escape-dismissed' );
						}
						const isNormalMenu = !! toggles[0].closest( '.normal-menu' );
						const isDismissed = item.classList.contains( 'escape-dismissed' );
						const toggleShown = toggles.some( function ( toggle ) {
							return toggle.classList.contains( 'show' );
						} );
						const isExpanded = ( isMobile && isNormalMenu ) || ( isMobile && ! isDismissed ) || ( ! isDismissed && ( item.matches( ':hover' ) || item.contains( document.activeElement ) ) ) || ( ! isNormalMenu && toggleShown );
						toggles.forEach( function ( toggle ) {
							toggle.setAttribute( 'aria-expanded', isExpanded ? 'true' : 'false' );
						} );
					}
				);
				wasMobileViewport = isMobile;
			}

			all( '#top-menu .navbar-toggler, #no-header-top-menu .navbar-toggler, #header-menu .navbar-toggler' ).forEach(
				function ( toggler ) {
					toggler.addEventListener(
						'click',
						function () {
							setTimeout( function () { openSubMenus( true ); }, 100 );
						}
					);
				}
			);
			openSubMenus( true );
			// Reconcile the mobile default-open state when crossing the responsive breakpoint.
			// Phone browsers fire resize while their address bar slides in and out during a scroll; only a width
			// change can cross the breakpoint (ADR-0118).
			let subMenusWidth = viewportWidth();
			window.addEventListener(
				'resize',
				function () {
					const width = viewportWidth();
					if ( width !== subMenusWidth ) {
						subMenusWidth = width;
						openSubMenus( false );
					}
				}
			);
			/* Keep dropdown disclosure state aligned with CSS hover and keyboard-focus visibility. */
			function markDropdownExpanded() {
				if ( inPhoneDrawer( this ) ) {
					return;
				}
				this.classList.remove( 'escape-dismissed' );
				childrenMatching( this, 'a.dropDownT' ).forEach( function ( toggle ) {
					toggle.setAttribute( 'aria-expanded', 'true' );
				} );
			}
			delegateHover( document, 'mouseenter', '.menu-item-has-children', markDropdownExpanded );
			delegate( document, 'focusin', '.menu-item-has-children', markDropdownExpanded );
			// Keep Escape-dismissed dropdowns closed while focus returns to their toggle.
			delegate(
				document,
				'keydown',
				'.dropDownT, .dropdown-menu',
				function ( event ) {
					if ( 'Escape' !== event.key ) {
						return;
					}
					const dropdown = this.closest( '.menu-item-has-children' );
					if ( ! dropdown ) {
						return;
					}
					// Normal menus stay open on mobile, but desktop visibility still follows hover/focus.
					if ( dropdown.closest( '.normal-menu' ) && viewportWidth() < 768 ) {
						return;
					}
					const toggle = childrenMatching( dropdown, 'a.dropDownT' )[0];
					if ( ! toggle ) {
						return;
					}
					setTimeout(
						function () {
							if ( ! toggle.classList.contains( 'show' ) && document.activeElement === toggle ) {
								dropdown.classList.add( 'escape-dismissed' );
								toggle.setAttribute( 'aria-expanded', 'false' );
							}
						},
						0
					);
				}
			);
			delegate(
				document,
				'click',
				'.dropDownT',
				function () {
					const parent = this.parentElement;
					if ( parent && parent.matches( '.menu-item-has-children' ) ) {
						parent.classList.remove( 'escape-dismissed' );
					}
				}
			);
			function markDropdownCollapsed( event ) {
				if ( inPhoneDrawer( this ) ) {
					return;
				}
				const nextTarget = event.relatedTarget;
				const inNormalMenu = !! this.closest( '.normal-menu' );
				const isNormalMenuDesktop = inNormalMenu && viewportWidth() >= 768;
				if ( ( nextTarget && this.contains( nextTarget ) ) || ( inNormalMenu && ! isNormalMenuDesktop ) ) {
					return;
				}
				const toggleShown = childrenMatching( this, 'a.dropDownT.show' ).length > 0;
				if ( this.contains( document.activeElement ) || this.matches( ':hover' ) || this.classList.contains( 'open' ) || ( ! isNormalMenuDesktop && toggleShown ) ) {
					return;
				}
				this.classList.remove( 'escape-dismissed' );
				childrenMatching( this, 'a.dropDownT' ).forEach( function ( toggle ) {
					toggle.setAttribute( 'aria-expanded', 'false' );
				} );
			}
			delegateHover( document, 'mouseleave', '.menu-item-has-children', markDropdownCollapsed );
			delegate( document, 'focusout', '.menu-item-has-children', markDropdownCollapsed );
			/* End open submenus be default on mobile devices */

			let isTouchDevice = (
				('ontouchstart' in window) ||
				(navigator.maxTouchPoints > 0) ||
				(navigator.msMaxTouchPoints > 0)
			);

			const dropDownToggles = all( '.dropDownT' );
			/* Double-click on root items links on Touch devices, and Click on non touch devices to open link */
			if (isTouchDevice) {
				dropDownToggles.forEach( function ( toggle ) {
					toggle.addEventListener(
						'dblclick',
						function () {
							window.location = this.getAttribute( 'href' );
						}
					);
				} );
			}

			// Preserve mouse navigation on hybrid devices that also support touch.
			let lastMenuTouch = 0;
			// Open first-level links only when the same item is tapped twice.
			let tappedTimer = null;
			let tappedElement = null;
			function clearTappedSequence() {
				clearTimeout( tappedTimer );
				tappedTimer = null;
				tappedElement = null;
			}
			dropDownToggles.forEach( function ( toggle ) {
				toggle.addEventListener(
					'click',
					function (e) {
						const pointerType = e.pointerType;
						const isPointerClick = e.detail > 0;
						const followsTouch = Date.now() - lastMenuTouch < 700;

						// Let keyboard activation open the dropdown first; a second Enter follows its parent link.
						if ( e.detail === 0 ) {
							if ( this.getAttribute( 'aria-expanded' ) === 'true' ) {
								window.location = this.getAttribute( 'href' );
							}
							return;
						}

						// Ignore the synthetic click after touch; preserve normal mouse navigation.
						if ( pointerType === "mouse" || ( isPointerClick && ! followsTouch ) ) {
							window.location = this.getAttribute( "href" );
						}
					}
				);
				toggle.addEventListener(
					'touchstart',
					function () {
						lastMenuTouch = Date.now();
						if ( tappedTimer && tappedElement === this ) {
							clearTappedSequence();
							window.location = this.getAttribute( "href" );
							return;
						}

						// A tap on another item starts a new double-tap sequence.
						clearTappedSequence();
						tappedElement = this;
						tappedTimer = setTimeout( clearTappedSequence, 300 );
					},
					{ passive: true }
				);
			} );
			// Scrolling, cancelling a touch, or interacting elsewhere breaks the double-tap sequence.
			document.addEventListener( 'touchmove', clearTappedSequence, { passive: true } );
			document.addEventListener( 'touchcancel', clearTappedSequence, { passive: true } );
			document.addEventListener(
				'touchstart',
				function ( event ) {
					if ( ! ( event.target.closest && event.target.closest( '.dropDownT' ) ) ) {
						clearTappedSequence();
					}
				},
				{ passive: true }
			);
			window.addEventListener( 'blur', clearTappedSequence );
			window.addEventListener( 'resize', clearTappedSequence );

			const isRtl = function () {
				return 'rtl' === getComputedStyle( body ).direction;
			};

			function SetTopMegaMenu() {
				const width     = viewportWidth();
				const Window5   = Math.round( width * 0.05 );
				const Window10  = Math.round( width * 0.1 );
				const Window50  = Math.round( width * 0.50 );
				const Window90  = Math.round( width * 0.9 );
				const Window95  = Math.round( width * 0.95 );
				const Window100 = Math.round( width );
				if ( isRtl() ) {
					// RTL
					all( ".rtl .top-menu .mega-menu .dropdown-menu, .rtl .top-menu .dropdown-menu.is-mega" ).forEach(
						function ( dropdown ) {
							const parent              = dropdown.parentElement;
							const ParentListItemRight = Math.round( offset( parent ).left + outerWidth( parent ) );
							if ( width >= 768 ) {
								const isWide    = width >= 1024;
								const leftLimit = isWide ? Window10 : Window5;
								const rightLimit = isWide ? Window90 : Window95;
								if (ParentListItemRight > Window50) {
									// Parent is in the right side
									setStyle( dropdown, 'right', '0' );
									setStyle( dropdown, 'left', 'auto' );
									if ( offset( dropdown ).left < leftLimit ) {
										setStyle( dropdown, 'right', Math.round( ( ParentListItemRight - Window100 ) + ( ( Window100 - outerWidth( dropdown ) ) / 2 ) ) + 'px' );
									}
								} else {
									// Parent is in the left side
									setStyle( dropdown, 'right', 'auto' );
									setStyle( dropdown, 'left', '0' );
									if ( offset( dropdown ).left + outerWidth( dropdown ) > rightLimit ) {
										setStyle( dropdown, 'left', 'auto' );
										setStyle( dropdown, 'right', Math.round( ( ParentListItemRight - Window100 ) + ( ( Window100 - outerWidth( dropdown ) ) / 2 ) ) + 'px' );
									}
								}
							}//end if
						}
					);
				} else {
					// LTR
					all( ".top-menu .mega-menu .dropdown-menu, .top-menu .dropdown-menu.is-mega" ).forEach(
						function ( dropdown ) {
							const ParentListItemLeft = Math.round( offset( dropdown.parentElement ).left );
							if ( width >= 768 ) {
								const isWide    = width >= 1024;
								const leftLimit = isWide ? Window10 : Window5;
								const rightLimit = isWide ? Window90 : Window95;
								if (ParentListItemLeft < Window50) {
									// Parent is in the left side
									setStyle( dropdown, 'left', '0' );
									setStyle( dropdown, 'right', 'auto' );
									if ( offset( dropdown ).left + outerWidth( dropdown ) > rightLimit ) {
										setStyle( dropdown, 'left', Math.round( ( ParentListItemLeft * -1 ) + ( ( Window100 - outerWidth( dropdown ) ) / 2 ) ) + 'px' );
									}
								} else {
									// Parent is in the right side
									setStyle( dropdown, 'left', 'auto' );
									setStyle( dropdown, 'right', '0' );
									if ( offset( dropdown ).left < leftLimit ) {
										setStyle( dropdown, 'right', 'auto' );
										setStyle( dropdown, 'left', Math.round( ( ParentListItemLeft * -1 ) + ( ( Window100 - outerWidth( dropdown ) ) / 2 ) ) + 'px' );
									}
								}
							}//end if
						}
					);
				}//end if
			}


			function SetHeaderMegaMenu() {
				const width    = viewportWidth();
				const Window5  = width * 0.05;
				const Window50 = width * 0.50;
				const Window95 = width * 0.95;
				const rtl      = isRtl();
				all( rtl ? ".rtl #header-menu .mega-menu .dropdown-menu, .rtl #header-menu .dropdown-menu.is-mega" : "#header-menu .mega-menu .dropdown-menu, #header-menu .dropdown-menu.is-mega" ).forEach(
					function ( dropdown ) {
						const parent              = dropdown.parentElement;
						const ParentContainer     = parent && parent.parentElement && parent.parentElement.parentElement ? parent.parentElement.parentElement.parentElement : null;
						const ParentListItemRight = Math.round( offset( parent ).left + outerWidth( parent ) );
						const ParentListItemLeft  = Math.round( offset( parent ).left );
						const centered = function () {
							return Math.round( ( outerWidth( ParentContainer ) - outerWidth( dropdown ) ) / 2 ) + 'px';
						};
						if ( width >= 768 ) {
							if ( rtl ) {
								setStyle( dropdown, 'right', 'auto' );
								if (ParentListItemRight > Window50) {
									// Parent is in the right side
									setStyle( dropdown, 'left', 'auto' );
									if ( offset( dropdown ).left < Window5 ) {
										setStyle( dropdown, 'left', centered() );
									}
								} else {
									// Parent is in the left side
									setStyle( dropdown, 'left', ParentListItemLeft - offset( ParentContainer ).left + 'px' );
									if ( offset( dropdown ).left + outerWidth( dropdown ) > Window95 ) {
										setStyle( dropdown, 'left', centered() );
									}
								}
							} else {
								setStyle( dropdown, 'left', 'auto' );
								if (ParentListItemLeft < Window50) {
									// Parent is in the left side
									setStyle( dropdown, 'right', 'auto' );
									if ( offset( dropdown ).left + outerWidth( dropdown ) > Window95 ) {
										setStyle( dropdown, 'left', centered() );
									}
								} else {
									// Parent is in the right side
									setStyle( dropdown, 'right', Math.round( ( offset( ParentContainer ).left + outerWidth( ParentContainer ) ) - ParentListItemRight ) + 'px' );
									if ( offset( dropdown ).left < Window5 ) {
										setStyle( dropdown, 'right', centered() );
									}
								}
							}
						}//end if
					}
				);
			}


			function SetNormalMenu() {
				const width    = viewportWidth();
				const Window5  = width * 0.05;
				const Window50 = width * 0.50;
				const Window95 = width * 0.95;
				const rtl      = isRtl();
				// Top and widget normal menus: fixed width, aligned to the parent's side.
				all( rtl ? ".rtl .normal-menu .dropdown-menu:not(.is-mega)" : ".normal-menu .dropdown-menu:not(.is-mega)" ).forEach(
					function ( dropdown ) {
						const parent = dropdown.parentElement;
						const parentOnRight = rtl
							? offset( parent ).left + outerWidth( parent ) > Window50
							: ! ( offset( parent ).left < Window50 );
						if ( width >= 768 ) {
							if ( parentOnRight ) {
								// Parent is in the right side
								setStyle( dropdown, 'right', '0' );
								setStyle( dropdown, 'left', 'auto' );
							} else {
								setStyle( dropdown, 'right', 'auto' );
								setStyle( dropdown, 'left', '0' );
							}
						}//end if
					}
				);
				// Header normal menus: positioned against the header container.
				all( rtl ? ".rtl #header-menu .normal-menu .dropdown-menu:not(.is-mega)" : "#header-menu .normal-menu .dropdown-menu:not(.is-mega)" ).forEach(
					function ( dropdown ) {
						const parent              = dropdown.parentElement;
						const ParentListItemRight = offset( parent ).left + outerWidth( parent );
						const ParentContainer     = parent && parent.parentElement && parent.parentElement.parentElement ? parent.parentElement.parentElement.parentElement : null;
						const ParentListItemLeft  = Math.round( offset( parent ).left );
						const centered = function () {
							return Math.round( ( outerWidth( ParentContainer ) - outerWidth( dropdown ) ) / 2 ) + 'px';
						};
						if ( width < 768 ) {
							return;
						}
						setStyle( dropdown, rtl ? "right" : "left", "auto" );
						if ( width >= 768 ) {
							if ( width < 1024 && ParentListItemRight < 270 ) {
								setStyle( dropdown, 'left', 'auto' );
							}
							if ( rtl ) {
								if (ParentListItemRight > Window50) {
									// Parent is in the right side
									if ( offset( dropdown ).left < Window5 ) {
										setStyle( dropdown, 'left', centered() );
									}
								} else {
									// Parent is in the left side
									setStyle( dropdown, "left", ParentListItemLeft - offset( ParentContainer ).left + 'px' );
									if ( offset( dropdown ).left + outerWidth( dropdown ) > Window95 ) {
										setStyle( dropdown, 'left', centered() );
									}
								}
							} else if (ParentListItemLeft < Window50) {
								// Parent is in the left side
								setStyle( dropdown, "right", "auto" );
								if ( offset( dropdown ).left + outerWidth( dropdown ) > Window95 ) {
									setStyle( dropdown, 'left', centered() );
								}
							} else {
								// Parent is in the right side
								setStyle( dropdown, "right", Math.round( ( offset( ParentContainer ).left + outerWidth( ParentContainer ) ) - ParentListItemRight ) + 'px' );
								if ( offset( dropdown ).left < Window5 ) {
									setStyle( dropdown, 'right', centered() );
								}
							}
						}//end if
					}
				);
			}


			// Column widths and the mobile layout come from CSS (ADR-0024). Only the side a
			// dropdown opens to needs measuring; it is done when a menu is about to open, and
			// again after the window was resized, instead of on every resize.
			const menuDropdowns = '.top-menu .mega-menu .dropdown-menu, .top-menu .dropdown-menu.is-mega, #header-menu .dropdown-menu, .normal-menu .dropdown-menu';
			let menusPositioned = false;
			const positionMenus = function () {
				if ( menusPositioned ) {
					return;
				}
				menusPositioned = true;
				SetTopMegaMenu();
				SetHeaderMegaMenu();
				SetNormalMenu();
			};
			const onMenuOpening = function ( event ) {
				if ( ! menusPositioned && event.target.closest && event.target.closest( '.dropdown' ) ) {
					positionMenus();
				}
			};
			document.addEventListener( 'pointerover', onMenuOpening, { passive: true } );
			document.addEventListener( 'focusin', onMenuOpening );
			document.addEventListener( 'touchstart', onMenuOpening, { passive: true } );
			if ( window.matchMedia ) {
				const desktopMenus = window.matchMedia( '(min-width: 768px)' );
				const onBreakpoint = function () {
					// Offsets set for the desktop layout do not apply to the stacked mobile menus.
					all( menuDropdowns ).forEach( function ( dropdown ) {
						setStyle( dropdown, 'left', '' );
						setStyle( dropdown, 'right', '' );
					} );
					menusPositioned = false;
				};
				if ( desktopMenus.addEventListener ) {
					desktopMenus.addEventListener( 'change', onBreakpoint );
				} else if ( desktopMenus.addListener ) {
					desktopMenus.addListener( onBreakpoint );
				}
			}

			let resizeTimer;
			window.addEventListener(
				'resize',
				function () {
					// Clear any existing timer
					clearTimeout( resizeTimer );
					resizeTimer = setTimeout(
						function () {
							// Menus are positioned again when one is next opened, or now if one is open.
							menusPositioned = false;
							if ( document.querySelector( '.dropdown:hover, .dropdown:focus-within, .dropdown.show' ) ) {
								positionMenus();
							}
							if ( topMenu ) {
								setTopMenuBGColor();
							}
							openSubMenus();
							setPageFooterHeight();
						},
						1000
					);
				}
			);


			// scroll to top
			const backToTop = document.getElementById( 'back-to-top' );
			const prefersReducedMotion = function () {
				return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
			};
			if ( backToTop ) {
				let backToTopVisible = isVisible( backToTop );
				window.addEventListener(
					'scroll',
					function () {
						const shouldShow = scrollTopValue() > 50;
						if ( shouldShow === backToTopVisible ) {
							return;
						}
						backToTopVisible = shouldShow;
						stopFade( backToTop );
						if ( prefersReducedMotion() ) {
							// Avoid the opacity animation for visitors who request reduced motion.
							backToTop.style.opacity = '';
							if ( shouldShow ) {
								showElement( backToTop );
							} else {
								backToTop.style.display = 'none';
							}
						} else {
							fade( backToTop, shouldShow );
						}
					},
					{ passive: true }
				);
				// scroll body to 0px on click
				backToTop.addEventListener(
					'click',
					function ( event ) {
						event.preventDefault();
						// The link points at #main for no-JS visitors; the in-page link handler below must not
						// replace this scroll to the very top with a scroll to #main (ADR-0118).
						event.stopImmediatePropagation();
						if ( prefersReducedMotion() ) {
							stopScroll();
							setPageScroll( 0 );
						} else {
							animateScroll( 0, 1000, swing );
						}
					}
				);
			}

			const dropdownLinks = all( '.dropdown-menu li a' );
			const firstDropdownLink = one( '.dropdown-menu>li>a' );
			if ( firstDropdownLink && dropdownLinks.length ) {
				setStyleAll( dropdownLinks, 'font-weight', getComputedStyle( firstDropdownLink ).fontWeight );
			}
			setStyleAll( all( '#page-footer button, #page-footer input, #page-footer optgroup, #page-footer select, #page-footer textarea' ), 'color', getComputedStyle( body ).color );

			// gallery
			// Links inside WordPress core lightboxes ("Enlarge on click") are left to core.
			const coreLightboxSelector = '.wp-lightbox-container, .wp-lightbox-overlay, [data-wp-interactive="core/image"], [data-wp-interactive="core/gallery"]';
			all( 'a[href$=".jpg"], a[href$=".jpeg"], a[href$=".gif"], a[href$=".webp"], a[href$=".png"]' ).forEach(
				function ( link ) {
					if ( link.closest( coreLightboxSelector ) ) {
						return;
					}
					const image = one( 'img', link );
					link.setAttribute( 'data-lightbox', 'separate' );
					link.setAttribute( 'data-title', ( image && image.getAttribute( 'alt' ) ) || '' );
				}
			);
			all( '.gallery' ).forEach(
				function ( gallery ) {
					// set the rel for each gallery
					const galleryId = gallery.getAttribute( 'id' );
					all( '.gallery-icon a[href$=".jpg"], .gallery-icon a[href$=".jpeg"], .gallery-icon a[href$=".gif"], .gallery-icon a[href$=".webp"], .gallery-icon a[href$=".png"]', gallery ).forEach(
						function ( link ) {
							if ( ! link.closest( coreLightboxSelector ) ) {
								link.setAttribute( 'data-lightbox', 'group-' + ( null === galleryId ? 'undefined' : galleryId ) );
							}
						}
					);

					all( '.gallery-icon a', gallery ).forEach(
						function ( link ) {
							const image = one( 'img', link );
							if ( image && image.hasAttribute( 'alt' ) ) {
								link.setAttribute( 'data-title', image.getAttribute( 'alt' ) );
							}
						}
					);
				}
			);
			// Fold Lightbox: its code and styles are downloaded once, on the first lightbox click.
			// Modified clicks (new tab, new window) keep the browser's default link behavior.
			(function initLightboxLoader() {
				const config = window.foldLightboxConfig;
				if ( ! config || ! config.script ) {
					return;
				}
				const linkSelector = 'a[data-lightbox], area[data-lightbox], a[rel^="lightbox"], area[rel^="lightbox"]';
				let loading = null;

				function loadAsset( element ) {
					return new Promise( function ( resolve, reject ) {
						element.addEventListener( 'load', resolve, { once: true } );
						element.addEventListener( 'error', reject, { once: true } );
						document.head.appendChild( element );
					} );
				}

				function loadLightbox() {
					if ( window.foldLightbox ) {
						return Promise.resolve();
					}
					if ( loading ) {
						return loading;
					}
					const assets = [];
					if ( config.style ) {
						const style = document.createElement( 'link' );
						style.rel = 'stylesheet';
						style.href = config.style;
						// A missing stylesheet must not block opening the image.
						assets.push( loadAsset( style ).catch( function () {} ) );
					}
					const script = document.createElement( 'script' );
					script.src = config.script;
					script.async = true;
					assets.push( loadAsset( script ) );
					loading = Promise.all( assets ).catch( function ( error ) {
						loading = null;
						throw error;
					} );
					return loading;
				}

				document.addEventListener( 'click', function ( event ) {
					if ( event.defaultPrevented || 0 !== event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
						return;
					}
					const link = event.target && event.target.closest ? event.target.closest( linkSelector ) : null;
					if ( ! link || link.closest( coreLightboxSelector ) ) {
						return;
					}
					event.preventDefault();
					loadLightbox().then( function () {
						if ( ! window.foldLightbox || ! window.foldLightbox.start( link ) ) {
							window.location.assign( link.href );
						}
					} ).catch( function () {
						window.location.assign( link.href );
					} );
				} );
			})();

			// add class to woocommerce product categories
			addClasses( all( '.widget_product_categories .cat-item:not(.cat-parent)' ), 'shadow-sm rounded p-2 my-2' );
			addClasses( all( '.widget_product_categories .cat-item.cat-parent' ), 'my-2' );
			if ( document.getElementById( 'top-menu' ) ) {
				all( '.woocommerce-store-notice.demo_store' ).forEach( function ( notice ) {
					setStyle( notice, 'top', '53px' );
					setStyle( notice, 'z-index', '1000' );
				} );
			}
			if ( document.getElementById( 'no-header-top-menu' ) ) {
				all( '.woocommerce-store-notice.demo_store' ).forEach( function ( notice ) {
					setStyle( notice, 'position', 'unset' );
					setStyle( notice, 'z-index', '1000' );
				} );
			}

			let currentTop;
			if ( body.classList.contains( 'admin-bar' ) ) {
				const adminBarMenu = one( '.admin-bar #no-header-top-menu, .admin-bar #top-menu' );
				if ( adminBarMenu ) {
					currentTop = offset( adminBarMenu ).top;
				}
			}

			// top navigation
			const topMenu = document.getElementById( 'top-menu' );

			// Keep collapse state handlers bound once, outside the scroll callback.
			if ( topMenu ) {
				topMenu.addEventListener(
					'shown.bs.collapse',
					function () {
						const themeBg = 'bg-' + root.getAttribute( 'data-bs-theme' );
						topMenu.classList.add( 'opened' );
						topMenu.classList.remove( 'closed' );
						topMenu.classList.add( themeBg );
						addClasses( all( '.container-fluid', topMenu ), themeBg );
					}
				);
				topMenu.addEventListener(
					'hidden.bs.collapse',
					function () {
						const themeBg = 'bg-' + root.getAttribute( 'data-bs-theme' );
						topMenu.classList.add( 'closed' );
						topMenu.classList.remove( 'opened' );
						if ( scrollTopValue() < 50 ) {
							topMenu.classList.remove( themeBg );
							removeClasses( all( '.container-fluid', topMenu ), themeBg );
						}
					}
				);
			}

			// Last applied state: the classes are only rewritten when the scroll side of the 50px line, the
			// width or the colour scheme changes, not on every scroll event (ADR-0118).
			let topMenuState = '';
			// Width read on resize only, so the scroll path reads no layout after other scripts wrote styles.
			let topMenuWidth = viewportWidth();
			window.addEventListener(
				'resize',
				function () {
					topMenuWidth = viewportWidth();
				},
				{ passive: true }
			);
			function setTopMenuBGColor( force ) {
				if ( ! topMenu ) {
					return;
				}
				const currentTheme = root.getAttribute( 'data-bs-theme' );
				const ThemeBg      = 'bg-' + currentTheme;
				const width        = topMenuWidth;
				const inTop        = scrollTopValue() < 50;
				const state        = [ inTop, currentTheme, width < 600, width < 768 ].join( '|' );
				if ( true !== force && state === topMenuState ) {
					return;
				}
				topMenuState = state;
				const adminBarTopMenus = all( '.admin-bar #top-menu' );
				const headerBars   = all( '#first-header-bar, #second-header-bar', topMenu );
				if ( inTop ) {
					// Scroll is in top
					topMenu.classList.add( "in-top" );
					topMenu.classList.remove( "not-in-top" );

					// 600 Because WP admin bar hides on lower 600px
					if ( width < 600 && currentTop ) {
						// Set top position in mobile devices under 600px
						setStyleAll( adminBarTopMenus, 'top', 'auto' );
					}

					if ( width < 768 ) {
						const hasClosed = !! one( '.closed', topMenu );
						const hasOpened = !! one( '.opened', topMenu );
						if ( hasClosed || ! hasOpened ) {
							topMenu.classList.remove( ThemeBg );
						}
						// Matches both "#top-menu:has(.closed) .container-fluid" and its negation.
						removeClasses( all( '.container-fluid', topMenu ), ThemeBg );
					} else {
						topMenu.classList.remove( "shadow-lg" );
						removeClasses( headerBars, ThemeBg );
					}//end if
				} else {
					// Scroll is not in top
					topMenu.classList.remove( "in-top" );
					topMenu.classList.add( "not-in-top" );

					// 600 Because WP admin bar hides on lower 600px
					if ( width < 600 && currentTop ) {
						setStyleAll( adminBarTopMenus, 'top', '0' );
					} else {
						setStyleAll( adminBarTopMenus, 'top', 'auto' );
					}

					if ( width < 768 ) {
						topMenu.classList.add( ThemeBg );
						topMenu.classList.add( "bg-gradient" );
						addClasses( all( '.container-fluid', topMenu ), ThemeBg );
					} else {
						topMenu.classList.add( "shadow-lg" );
						addClasses( headerBars, ThemeBg );
					}
				}//end if
			}

			if ( topMenu ) {
				setTopMenuBGColor( true );
				let topMenuScheduled = false;
				document.addEventListener(
					'scroll',
					function () {
						if ( topMenuScheduled ) {
							return;
						}
						topMenuScheduled = true;
						requestAnimationFrame(
							function () {
								topMenuScheduled = false;
								setTopMenuBGColor();
							}
						);
					},
					{ passive: true }
				);
				if ( document.prerendering ) {
					// The scroll position may be restored when a prerendered page is shown.
					document.addEventListener( 'prerenderingchange', setTopMenuBGColor, { once: true } );
				}
			}

			const searchModalElement = document.getElementById( 'searchModal' );
			if ( searchModalElement ) {
				searchModalElement.addEventListener(
					'shown.bs.modal',
					function () {
						const field = one( 'input[autofocus]', searchModalElement );
						if ( field ) {
							field.focus();
						}
					}
				);
			}

			// Focus the username or email field when the login modal is opened.
			const loginModal = document.getElementById( 'popup-login' );
			if ( loginModal ) {
				loginModal.addEventListener(
					'shown.bs.modal',
					function () {
						const field = one( 'input[autocomplete="username"]', loginModal );
						if ( field ) {
							field.focus();
						}
					}
				);
			}

			// Return keyboard focus to the element that opened a modal after it closes.
			const modalReturnFocus = new WeakMap();
			delegate(
				document,
				'show.bs.modal',
				'.modal',
				function ( event ) {
					// Only the modal that is opening, not a modal that contains it.
					if ( event.target !== this ) {
						return;
					}
					const activeElement = document.activeElement;
					const opener = event.relatedTarget || (
						activeElement && activeElement !== document.body && ! this.contains( activeElement )
							? activeElement
							: null
					);
					if ( opener && typeof opener.focus === 'function' ) {
						modalReturnFocus.set( this, opener );
					}
				}
			);
			delegate(
				document,
				'hidden.bs.modal',
				'.modal',
				function ( event ) {
					if ( event.target !== this ) {
						return;
					}
					const opener = modalReturnFocus.get( this );
					modalReturnFocus.delete( this );
					if ( opener && opener.isConnected && ! opener.disabled && opener.getClientRects().length && typeof opener.focus === 'function' ) {
						opener.focus( { preventScroll: true } );
					}
				}
			);

			// Captions use the UI kit's caption style. Block tables are styled by CSS alone (ADR-0095).
			addClasses( all( 'figcaption' ), 'figure-caption' );

			function setPageFooterHeight() {
				// Fixed Footer
				const pageFooter  = document.getElementById( 'page-footer' );
				const pageWrapper = document.getElementById( 'wrapper' );
				if ( viewportWidth() >= 1024 && pageFooter ) {
					const footerHeight = contentHeight( pageFooter );
					if ( viewportHeight() - 50 > footerHeight ) {
						// Restore the stylesheet's fixed positioning after a previous short viewport.
						setStyle( pageFooter, "position", "" );
						setStyle( pageWrapper, "margin-bottom", footerHeight );
					} else {
						setStyle( pageFooter, "position", "unset" );
						setStyle( pageWrapper, "margin-bottom", "unset" );
					}
				} else {
					// The stylesheet only fixes the footer on wide screens.
					setStyle( pageFooter, "position", "" );
					setStyle( pageWrapper, "margin-bottom", "unset" );
				}
			}
			setPageFooterHeight();

			// Advanced Scroll Easing (Custom Cubic Bezier)
			function ultraEase( t ) {
				return t < .5 ? 4 * t * t * t : 1 - Math.pow( -2 * t + 2, 3 ) / 2;
			}
			// Resolve hash fragments as element IDs instead of CSS selectors.
			function getHashTarget( hash ) {
				if ( 'string' !== typeof hash || hash.length < 2 || '#' !== hash.charAt( 0 ) ) {
					return null;
				}

				try {
					return document.getElementById( decodeURIComponent( hash.slice( 1 ) ) );
				} catch ( error ) {
					return null;
				}
			}

			// Scroll with effect
			function cinematicScroll(targetElement, hash = '', pushHash = true) {
				if ( ! targetElement ) return;
				const headerOffset = 100;
				const targetTop    = offset( targetElement ).top - headerOffset;

				// Avoid animated scrolling when the visitor requests reduced motion.
				if ( prefersReducedMotion() ) {
					stopScroll();
					setPageScroll( targetTop );
					if ( pushHash && hash ) {
						history.pushState( null, null, hash );
					}
					return;
				}

				const distance = Math.abs( scrollTopValue() - targetTop );
				const duration = Math.min( 1200, Math.max( 500, distance * 0.6 ) );
				animateScroll(
					targetTop,
					duration,
					ultraEase,
					function () {
						if ( pushHash && hash ) {
							history.pushState( null, null, hash );
						}
					}
				);
			}
			// Click on links only when the hash resolves to an existing element.
			all( 'a[href^="#"]' ).forEach( function ( link ) {
				link.addEventListener(
					'click',
					function (e) {
						// Preserve native navigation for modified clicks and non-self/download links.
						if ( e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || 0 !== e.button || ( this.target && '_self' !== this.target.toLowerCase() ) || this.hasAttribute( 'download' ) ) {
							return;
						}

						const hash = this.hash;
						const targetElement = getHashTarget( hash );

						// Tabs (ADR-0032) select their panel in place; they never scroll the page.
						if ( ! targetElement || 'tab' === this.getAttribute( 'role' ) || 'tabpanel' === targetElement.getAttribute( 'role' ) ) {
							return;
						}

						e.preventDefault();
						cinematicScroll( targetElement, hash, true );
					}
				);
			} );
			// Run the effect when loading page (if there is any valid hash).
			window.addEventListener(
				'load',
				function () {
					const hash = window.location.hash;
					const targetElement = getHashTarget( hash );

					// A tab panel address is handled by fold-tabs.js (ADR-0032).
					if ( targetElement && 'tabpanel' !== targetElement.getAttribute( 'role' ) ) {
						// We need some delay to load DOM completely
						setTimeout(
							() => {
								cinematicScroll( targetElement, hash, false );
							},
							50
						);
					}
				}
			);

			// SHOW ON SCROLL
			// Containers where effects should be applied
			const INCLUDE_CONTAINERS = [ '#primary', '#secondary', '.content', '.article-body', '.feature', '.fade-item', '.content-wrapper', '.page-content', '.fade-area' ];
			// Elements that must NOT receive effects, even if they are inside include containers
			const EXCLUDE = [ '.widget_nav_menu', '#popup-login', '#searchModal', '#top-menu', '.main-slider', '#header-menu', '.frontend-content-bottom-sidebar', '.-content-bottom-sidebar', '.no-animation', '.no-anim', '.menu', '.comment-form', '#footer', '.banner', '#header', '.advertise' ];
			// Effect rules
			const EFFECT_RULES = [
				{ test: el => el.matches( 'img' ), effect: 'scale' },
				// Links without an image ("a:not(:has(img))") and list items.
				{ test: el => ( el.matches( 'a' ) && ! el.querySelector( 'img' ) ) || el.matches( 'li' ), effect: 'fade' },
				{ test: el => el.matches( 'h1, h2, h3, h4, h5, h6, .wp-block-buttons, button, .feature-item' ), effect: 'zoom' },
				{ test: el => el.matches( 'farhad' ), effect: 'pop' },
				{ test: el => el.matches( 'section, p, blockquote' ), effect: 'slide-up' },
			];
			// Collect candidate elements once so overlapping containers do not repeat DOM checks.
			const candidates = new Set();
			INCLUDE_CONTAINERS.forEach(
				container => {
					all( container ).forEach(
						function ( containerElement ) {
							all( '*', containerElement ).forEach(
								function ( element ) {
									candidates.add( element );
								}
							);
						}
					);
				}
			);

			// Match rules first (no layout), then read every height, then write classes,
			// so measuring does not force a layout for each element.
			const matches = [];
			candidates.forEach(
				candidate => {
					// Skip excluded elements.
					for ( const ex of EXCLUDE ) {
						if ( candidate.closest( ex ) ) {
							return;
						}
					}

					// Find matching effect.
					for ( const rule of EFFECT_RULES ) {
						if ( rule.test( candidate ) ) {
							matches.push( { element: candidate, effect: rule.effect } );
							break;
						}
					}
				}
			);

			// Skip very small elements. Effect classes only change opacity and transform, not size.
			const sizedMatches = matches.filter( match => outerHeight( match.element ) >= 15 );

			// An element inside another effect element already moves with it: a second, nested animation only
			// doubles the per-frame work while scrolling (ADR-0118).
			const matched = new Set( sizedMatches.map( match => match.element ) );
			const outerMatches = sizedMatches.filter(
				match => {
					for ( let parent = match.element.parentElement; parent; parent = parent.parentElement ) {
						if ( matched.has( parent ) ) {
							return false;
						}
					}
					return true;
				}
			);

			const elements = new Set();
			outerMatches.forEach(
				match => {
					match.element.classList.add( 'effect-' + match.effect );
					elements.add( match.element );
				}
			);

			if ( elements.size && 'IntersectionObserver' in window ) {
				const visibilityObserver = new IntersectionObserver(
					entries => {
						entries.forEach(
							entry => {
								if ( entry.isIntersecting ) {
									entry.target.classList.add( 'effect-show' );
									elements.delete( entry.target );
									visibilityObserver.unobserve( entry.target );
								}
							}
						);
						if ( 0 === elements.size ) {
							visibilityObserver.disconnect();
						}
					},
					{
						rootMargin: '-80px 0px -80px 0px',
						threshold: 0
					}
				);

				elements.forEach(
					element => visibilityObserver.observe( element )
				);
			} else if ( elements.size ) {
				let checkScheduled = false;

				const checkVisible = function () {
					if ( checkScheduled ) {
						return;
					}
					checkScheduled = true;

					requestAnimationFrame(
						() => {
							checkScheduled = false;
							const windowHeight = window.innerHeight;

							elements.forEach(
								element => {
									const rect = element.getBoundingClientRect();

									if ( rect.bottom > 80 && rect.top < windowHeight - 80 ) {
										element.classList.add( 'effect-show' );
										elements.delete( element );
									}
								}
							);

							if ( 0 === elements.size ) {
								window.removeEventListener( 'scroll', checkVisible );
								window.removeEventListener( 'resize', checkVisible );
							}
						}
					);
				};

				checkVisible();
				window.addEventListener( 'scroll', checkVisible, { passive: true } );
				window.addEventListener( 'resize', checkVisible );
			}
			// END SHOW ON SCROLL

			function updateFontSizes(wrapper) {
				const w = contentWidth( wrapper );
				// Width 50%
				const h3Size = w * 0.050;
				// Width 40%
				const captionSize = w * 0.040;
				setStyleAll( all( '.flip-back h3', wrapper ), 'font-size', h3Size + 'px' );
				setStyleAll( all( '.flip-back figcaption', wrapper ), 'font-size', captionSize + 'px' );
			}

			function retryUninitializedFlipCards() {
				all( '.flip-photo:not(.flip-wrapper)' ).forEach(
					function ( figure ) {
						initializeFlipCard( figure );
					}
				);
			}

			const flipCardResizeObserver = 'function' === typeof window.ResizeObserver
				? new window.ResizeObserver(
					function ( entries ) {
						entries.forEach(
							function ( entry ) {
								if ( entry.contentRect.width <= 0 || entry.contentRect.height <= 0 ) {
									return;
								}
								const figure = entry.target;
								const image = one( 'img', figure );
								if ( image && image.complete && image.naturalWidth > 0 ) {
									initializeFlipCard( figure );
									if ( figure.classList.contains( 'flip-wrapper' ) ) {
										flipCardResizeObserver.unobserve( figure );
									}
								}
							}
						);
					}
				)
				: null;

			// Pending load/error handlers per image, so repeated retries cannot accumulate callbacks.
			const pendingFlipImages = new WeakMap();
			function clearPendingFlipImage( image ) {
				const handlers = pendingFlipImages.get( image );
				if ( handlers ) {
					image.removeEventListener( 'load', handlers.load );
					image.removeEventListener( 'error', handlers.error );
					pendingFlipImages.delete( image );
				}
			}

			function initializeFlipCard(figure) {
				const image = one( 'img', figure );
				if ( ! image || figure.classList.contains( 'flip-wrapper' ) ) {
					return;
				}

				// A completed image with no natural width has already failed; do not attach stale handlers.
				if ( image.complete && 0 === image.naturalWidth ) {
					return;
				}
				// Lazy-loaded images can be complete before they have usable dimensions.
				if ( ! image.complete ) {
					clearPendingFlipImage( image );
					const handlers = {
						load: function () {
							clearPendingFlipImage( image );
							initializeFlipCard( figure );
						},
						error: function () {
							clearPendingFlipImage( image );
						},
					};
					pendingFlipImages.set( image, handlers );
					image.addEventListener( 'load', handlers.load );
					image.addEventListener( 'error', handlers.error );
					return;
				}

				const w = contentWidth( image );
				const h = contentHeight( image );
				// A hidden tab, modal, or accordion can report zero dimensions.
				if ( w <= 0 || h <= 0 ) {
					if ( flipCardResizeObserver ) {
						flipCardResizeObserver.observe( figure );
					}
					return;
				}

				const caption = one( 'figcaption', figure );
				const title = image.getAttribute( 'alt' ) || '';
				figure.classList.add( 'flip-wrapper' );
				setStyle( figure, 'width', w );
				setStyle( figure, 'height', h );
				// Only add a keyboard stop when the flipped side has content to reveal.
				if ( title || ( caption && caption.textContent.trim() ) ) {
					figure.setAttribute( 'tabindex', '0' );
				}
				const inner = document.createElement( 'div' );
				inner.className = 'flip-inner';
				const front = document.createElement( 'div' );
				front.className = 'flip-front';
				const frontImage = image.cloneNode( true );
				frontImage.setAttribute( 'alt', '' );
				frontImage.setAttribute( 'aria-hidden', 'true' );
				setStyle( frontImage, 'width', w );
				setStyle( frontImage, 'height', h );
				front.appendChild( frontImage );
				const back = document.createElement( 'div' );
				back.className = 'flip-back';
				setStyle( back, 'width', w );
				setStyle( back, 'height', h );
				const backContent = document.createElement( 'div' );
				if ( title ) {
					const heading = document.createElement( 'h3' );
					heading.textContent = title;
					backContent.appendChild( heading );
				}
				if ( caption ) {
					backContent.appendChild( caption );
				}
				back.appendChild( backContent );
				inner.append( front, back );
				figure.replaceChildren( inner );
				// Set font sizes based on photo width.
				updateFontSizes( figure );
			}

			// Retry when a hidden card becomes visible in browsers without ResizeObserver.
			if ( ! flipCardResizeObserver ) {
				window.addEventListener( 'resize', retryUninitializedFlipCards );
				[ 'shown.bs.tab', 'shown.bs.collapse', 'shown.bs.modal' ].forEach( function ( type ) {
					document.addEventListener( type, retryUninitializedFlipCards );
				} );
			}

			retryUninitializedFlipCards();
			// Resize flip-card typography, including cards initialized after image loading.
			if ( one( '.flip-photo' ) ) {
				let flipResizeScheduled = false;
				window.addEventListener(
					'resize',
					function () {
						if ( flipResizeScheduled ) {
							return;
						}
						flipResizeScheduled = true;
						window.requestAnimationFrame(
							function () {
								flipResizeScheduled = false;
								all( '.flip-wrapper' ).forEach( updateFontSizes );
							}
						);
					}
				);
			}
			// Content tables scroll sideways inside their own box (ADR-0095). Bare tables are wrapped in one;
			// a box that overflows becomes a keyboard stop so its hidden columns can be reached without a mouse.
			( function contentTables() {
				const boxes = [];
				all( '.entry-content table, .comment-content table' ).forEach( function ( table ) {
					const parent = table.parentElement;
					if ( ! parent || parent.closest( 'table' ) ) {
						return;
					}
					if ( parent.classList.contains( 'wp-block-table' ) || parent.classList.contains( 'fold-table-scroll' ) ) {
						boxes.push( parent );
						return;
					}
					if ( table.hasAttribute( 'class' ) ) {
						return;
					}
					const box = document.createElement( 'div' );
					box.className = 'fold-table-scroll';
					parent.insertBefore( box, table );
					box.appendChild( table );
					boxes.push( box );
				} );
				if ( ! boxes.length ) {
					return;
				}
				function update() {
					boxes.forEach( function ( box ) {
						if ( box.scrollWidth > box.clientWidth + 1 ) {
							if ( ! box.hasAttribute( 'tabindex' ) ) {
								box.setAttribute( 'tabindex', '0' );
								box.setAttribute( 'data-fold-scroll-stop', '' );
							}
						} else if ( box.hasAttribute( 'data-fold-scroll-stop' ) ) {
							box.removeAttribute( 'tabindex' );
							box.removeAttribute( 'data-fold-scroll-stop' );
						}
					} );
				}
				update();
				if ( 'ResizeObserver' in window ) {
					const observer = new window.ResizeObserver( update );
					boxes.forEach( function ( box ) {
						observer.observe( box );
					} );
				} else {
					window.addEventListener( 'resize', update );
				}
			}() );

			// START DISPLAY POPUP (only once the page is visible, not while prerendered)
			whenActivated( function () {
				// Storage key
				const storageKey = root.getAttribute( 'data-fold-popup-storage-key' ) || 'fold_popup_seen';
				const modal      = document.getElementById( 'widgetModal' );
				if ( ! modal ) {
					return;
				}
				const forcePopup = '1' === modal.getAttribute( 'data-force-popup' );
				// Do not block popup if forced
				if ( ! forcePopup && getStoredValue( storageKey ) === '1' ) {
					return;
				}
				// Use the Fold UI component API (Bootstrap 5 compatible, ADR-0010).
				const bootstrapApi = window.foldUi || window.bootstrap;
				if ( bootstrapApi && bootstrapApi.Modal ) {
					bootstrapApi.Modal.getOrCreateInstance( modal ).show();
				}
				// Save state only if not forced
				if ( ! forcePopup ) {
					modal.addEventListener(
						'hidden.bs.modal',
						function () {
							setStoredValue( storageKey, '1' );
						},
						{ once: true }
					);
				}
			} );
			// END DISPLAY POPUP
		}
	);
}() );
