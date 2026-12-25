/**
 * Fold Lightbox: first-party image viewer replacing Lightbox2 (ADR-0001).
 *
 * Keeps the Lightbox2 look and behavior (same class names, sizes, animations and
 * album grouping by data-lightbox / rel="lightbox…") without jQuery. The DOM is
 * built with safe APIs only (ADR-0006): captions are always plain text.
 *
 * Loaded on demand by dedidata.js the first time a lightbox link is activated.
 * WordPress core lightboxes ("Enlarge on click") are left alone.
 */
( function ( window, document ) {
	'use strict';

	if ( window.foldLightbox ) {
		return;
	}

	const config = window.foldLightboxConfig || {};
	const labels = config.labels || {};
	const BLANK = 'data:image/gif;base64,R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==';
	const LINK_SELECTOR = 'a[data-lightbox], area[data-lightbox], a[rel^="lightbox"], area[rel^="lightbox"]';
	const CORE_LIGHTBOX_SELECTOR = '.wp-lightbox-container, .wp-lightbox-overlay, [data-wp-interactive="core/image"], [data-wp-interactive="core/gallery"]';

	const options = {
		albumLabel: labels.album || 'Image %1 of %2',
		fadeDuration: 600,
		imageFadeDuration: 600,
		resizeDuration: 700,
		positionFromTop: 50,
		showImageNumberLabel: true,
		wrapAround: true,
		alwaysShowNavOnTouchDevices: true,
		fitImagesInViewport: true,
		maxWidth: 0,
		maxHeight: 0,
	};

	// Respect reduced-motion preferences: switch images without animated delays.
	if ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
		options.fadeDuration = 0;
		options.imageFadeDuration = 0;
		options.resizeDuration = 0;
	}

	const state = {
		built: false,
		open: false,
		album: [],
		index: 0,
		trigger: null,
		token: 0,
	};
	const el = {};

	function create( tag, className, attributes ) {
		const node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( attributes ) {
			Object.keys( attributes ).forEach( function ( name ) {
				node.setAttribute( name, attributes[ name ] );
			} );
		}
		return node;
	}

	function isCoreLightbox( link ) {
		return !! ( link && link.closest && link.closest( CORE_LIGHTBOX_SELECTOR ) );
	}

	function isTouchDevice() {
		return !! ( window.matchMedia && window.matchMedia( '(hover: none)' ).matches ) || 'ontouchstart' in window;
	}

	// Fade helpers keep Lightbox2's timing with CSS transitions.
	function fadeIn( node, duration ) {
		node.style.transition = 'opacity ' + duration + 'ms';
		node.style.display = '';
		node.hidden = false;
		node.style.opacity = '0';
		// Force a reflow so the transition starts from 0.
		void node.offsetWidth;
		// Clearing the inline value fades to the stylesheet opacity (0.8 for the overlay).
		node.style.opacity = '';
	}

	function fadeOut( node, duration, done ) {
		node.style.transition = 'opacity ' + duration + 'ms';
		node.style.opacity = '0';
		window.setTimeout( function () {
			if ( '0' === node.style.opacity ) {
				node.hidden = true;
			}
			if ( done ) {
				done();
			}
		}, duration );
	}

	function hide( node ) {
		node.style.transition = '';
		node.style.opacity = '';
		node.hidden = true;
	}

	function build() {
		if ( state.built ) {
			return;
		}

		el.overlay = create( 'div', 'lightboxOverlay', { id: 'lightboxOverlay', tabindex: '-1' } );
		el.lightbox = create( 'div', 'lightbox', {
			id: 'lightbox',
			tabindex: '-1',
			role: 'dialog',
			'aria-modal': 'true',
			'aria-label': labels.dialog || 'Image viewer',
		} );
		el.outer = create( 'div', 'lb-outerContainer' );
		el.container = create( 'div', 'lb-container' );
		el.image = create( 'img', 'lb-image', { src: BLANK, alt: '' } );
		el.nav = create( 'div', 'lb-nav' );
		el.prev = create( 'button', 'lb-prev', { type: 'button', 'aria-label': labels.previous || 'Previous image' } );
		el.next = create( 'button', 'lb-next', { type: 'button', 'aria-label': labels.next || 'Next image' } );
		el.loader = create( 'div', 'lb-loader' );
		el.cancel = create( 'button', 'lb-cancel', { type: 'button', 'aria-label': labels.cancel || 'Cancel loading image' } );
		el.dataContainer = create( 'div', 'lb-dataContainer' );
		el.data = create( 'div', 'lb-data' );
		el.details = create( 'div', 'lb-details' );
		el.caption = create( 'span', 'lb-caption', { id: 'lb-caption' } );
		el.number = create( 'span', 'lb-number', { 'aria-live': 'polite' } );
		el.closeContainer = create( 'div', 'lb-closeContainer' );
		el.close = create( 'button', 'lb-close', { type: 'button', 'aria-label': labels.close || 'Close image viewer' } );

		el.image.setAttribute( 'aria-describedby', 'lb-caption' );
		el.nav.appendChild( el.prev );
		el.nav.appendChild( el.next );
		el.loader.appendChild( el.cancel );
		el.container.appendChild( el.image );
		el.container.appendChild( el.nav );
		el.container.appendChild( el.loader );
		el.outer.appendChild( el.container );
		el.details.appendChild( el.caption );
		el.details.appendChild( el.number );
		el.closeContainer.appendChild( el.close );
		el.data.appendChild( el.details );
		el.data.appendChild( el.closeContainer );
		el.dataContainer.appendChild( el.data );
		el.lightbox.appendChild( el.outer );
		el.lightbox.appendChild( el.dataContainer );

		hide( el.overlay );
		hide( el.lightbox );
		document.body.appendChild( el.overlay );
		document.body.appendChild( el.lightbox );

		el.overlay.addEventListener( 'click', end );
		el.lightbox.addEventListener( 'click', function ( event ) {
			if ( event.target === el.lightbox ) {
				end();
			}
		} );
		el.prev.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			go( -1 );
		} );
		el.next.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			go( 1 );
		} );
		el.close.addEventListener( 'click', end );
		el.cancel.addEventListener( 'click', end );

		// Let a right-click reach the image so its context menu (save, copy) works.
		el.nav.addEventListener( 'mousedown', function ( event ) {
			if ( 2 !== event.button ) {
				return;
			}
			el.nav.style.pointerEvents = 'none';
			el.lightbox.addEventListener( 'contextmenu', function restore() {
				window.setTimeout( function () {
					el.nav.style.pointerEvents = '';
				}, 0 );
			}, { once: true } );
		} );

		document.addEventListener( 'keydown', onKeydown, true );
		window.addEventListener( 'resize', function () {
			if ( state.open && el.image.naturalWidth ) {
				fit( el.image.naturalWidth, el.image.naturalHeight, false );
			}
		} );

		state.built = true;
	}

	function collectAlbum( link ) {
		const tag = link.tagName.toLowerCase();
		const group = link.getAttribute( 'data-lightbox' );
		const rel = link.getAttribute( 'rel' );
		let links = [ link ];

		if ( group ) {
			links = Array.prototype.filter.call(
				document.querySelectorAll( tag + '[data-lightbox]' ),
				function ( item ) {
					return item.getAttribute( 'data-lightbox' ) === group && ! isCoreLightbox( item );
				}
			);
		} else if ( rel && 'lightbox' !== rel ) {
			links = Array.prototype.filter.call(
				document.querySelectorAll( tag + '[rel]' ),
				function ( item ) {
					return item.getAttribute( 'rel' ) === rel && ! isCoreLightbox( item );
				}
			);
		}

		state.album = links.map( function ( item ) {
			return {
				link: item.getAttribute( 'href' ) || '',
				title: item.getAttribute( 'data-title' ) || item.getAttribute( 'title' ) || '',
				alt: item.getAttribute( 'data-alt' ) || '',
			};
		} );
		return Math.max( 0, links.indexOf( link ) );
	}

	function start( link ) {
		if ( ! link || isCoreLightbox( link ) ) {
			return false;
		}
		build();
		state.trigger = link;
		const index = collectAlbum( link );
		if ( ! state.album.length || ! state.album[ index ].link ) {
			return false;
		}

		el.lightbox.style.top = options.positionFromTop + 'px';
		state.open = true;
		fadeIn( el.overlay, options.fadeDuration );
		fadeIn( el.lightbox, options.fadeDuration );
		el.lightbox.focus( { preventScroll: true } );
		changeImage( index );
		return true;
	}

	function go( step ) {
		const total = state.album.length;
		if ( total < 2 ) {
			return;
		}
		let index = state.index + step;
		if ( index < 0 || index >= total ) {
			if ( ! options.wrapAround ) {
				return;
			}
			index = ( index + total ) % total;
		}
		changeImage( index );
	}

	function changeImage( index ) {
		const item = state.album[ index ];
		const token = ++state.token;
		state.index = index;

		hide( el.image );
		hide( el.nav );
		hide( el.prev );
		hide( el.next );
		hide( el.dataContainer );
		hide( el.caption );
		hide( el.number );
		fadeIn( el.loader, 200 );
		el.outer.classList.add( 'animating' );

		const preloader = new window.Image();
		preloader.onload = function () {
			if ( token !== state.token || ! state.open ) {
				return;
			}
			el.image.setAttribute( 'alt', item.alt );
			el.image.setAttribute( 'src', item.link );
			fit( preloader.naturalWidth || preloader.width, preloader.naturalHeight || preloader.height, true, /\.svg(\?|#|$)/i.test( item.link ) );
		};
		preloader.onerror = function () {
			if ( token === state.token ) {
				end();
			}
		};
		preloader.src = item.link;
	}

	// Sizes the image to the viewport and animates the container like Lightbox2.
	function fit( naturalWidth, naturalHeight, animate, isSvg ) {
		const maxWidthBase = document.documentElement.clientWidth - 20;
		const maxHeightBase = window.innerHeight - options.positionFromTop - 70;
		let maxWidth = maxWidthBase;
		let maxHeight = maxHeightBase;
		let width = naturalWidth;
		let height = naturalHeight;
		const ratio = naturalWidth / naturalHeight;

		if ( isSvg ) {
			if ( ratio >= 1 ) {
				width = maxWidth;
				height = Math.round( maxWidth / ratio );
			} else {
				height = maxHeight;
				width = Math.round( maxHeight * ratio );
			}
		} else {
			if ( options.fitImagesInViewport ) {
				if ( options.maxWidth && options.maxWidth < maxWidth ) {
					maxWidth = options.maxWidth;
				}
				if ( options.maxHeight && options.maxHeight < maxHeight ) {
					maxHeight = options.maxHeight;
				}
			}
			if ( width > maxWidth || height > maxHeight ) {
				if ( width / maxWidth > height / maxHeight ) {
					width = maxWidth;
					height = Math.round( naturalHeight / ( naturalWidth / width ) );
				} else {
					height = maxHeight;
					width = Math.round( naturalWidth / ( naturalHeight / height ) );
				}
			}
		}

		el.image.style.width = width + 'px';
		el.image.style.height = height + 'px';

		const changed = el.outer.offsetWidth !== width || el.outer.offsetHeight !== height;
		el.outer.style.transition = animate && changed ? 'width ' + options.resizeDuration + 'ms ease-in-out, height ' + options.resizeDuration + 'ms ease-in-out' : '';
		el.outer.style.width = width + 'px';
		el.outer.style.height = height + 'px';
		el.dataContainer.style.width = width + 'px';

		if ( ! animate ) {
			return;
		}
		const token = state.token;
		window.setTimeout( function () {
			if ( token === state.token && state.open ) {
				showImage();
			}
		}, changed ? options.resizeDuration : 0 );
	}

	function showImage() {
		hide( el.loader );
		fadeIn( el.image, options.imageFadeDuration );
		updateNav();
		updateDetails();
		preloadNeighbors();
	}

	function updateNav() {
		el.nav.hidden = false;
		el.nav.style.display = '';
		if ( state.album.length < 2 ) {
			return;
		}
		const showAlways = options.alwaysShowNavOnTouchDevices && isTouchDevice();
		const canPrev = options.wrapAround || state.index > 0;
		const canNext = options.wrapAround || state.index < state.album.length - 1;
		[ [ el.prev, canPrev ], [ el.next, canNext ] ].forEach( function ( pair ) {
			pair[ 0 ].hidden = ! pair[ 1 ];
			pair[ 0 ].classList.toggle( 'lb-always-visible', showAlways );
		} );
	}

	function updateDetails() {
		const item = state.album[ state.index ];
		el.caption.textContent = item.title;
		if ( item.title ) {
			fadeIn( el.caption, 200 );
		}
		if ( state.album.length > 1 && options.showImageNumberLabel ) {
			el.number.textContent = options.albumLabel.replace( /%1/g, String( state.index + 1 ) ).replace( /%2/g, String( state.album.length ) );
			fadeIn( el.number, 200 );
		} else {
			el.number.textContent = '';
		}
		el.outer.classList.remove( 'animating' );
		fadeIn( el.dataContainer, options.resizeDuration );
	}

	function preloadNeighbors() {
		[ state.index + 1, state.index - 1 ].forEach( function ( index ) {
			if ( index >= 0 && index < state.album.length ) {
				const image = new window.Image();
				image.src = state.album[ index ].link;
			}
		} );
	}

	function focusables() {
		return [ el.close, el.prev, el.next, el.cancel ].filter( function ( node ) {
			return ! node.hidden && ! node.closest( '[hidden]' );
		} );
	}

	function onKeydown( event ) {
		if ( ! state.open ) {
			return;
		}
		const key = event.key;
		if ( 'Escape' === key || 'Esc' === key ) {
			event.preventDefault();
			event.stopPropagation();
			end();
		} else if ( 'ArrowLeft' === key || 'Left' === key ) {
			event.preventDefault();
			go( -1 );
		} else if ( 'ArrowRight' === key || 'Right' === key ) {
			event.preventDefault();
			go( 1 );
		} else if ( 'Tab' === key ) {
			// Keep keyboard focus inside the dialog.
			const items = focusables();
			if ( ! items.length ) {
				event.preventDefault();
				el.lightbox.focus();
				return;
			}
			const position = items.indexOf( document.activeElement );
			let nextIndex = event.shiftKey ? position - 1 : position + 1;
			if ( nextIndex < 0 ) {
				nextIndex = items.length - 1;
			} else if ( nextIndex >= items.length ) {
				nextIndex = 0;
			}
			event.preventDefault();
			items[ nextIndex ].focus();
		}
	}

	function end() {
		if ( ! state.open ) {
			return;
		}
		state.open = false;
		state.token++;
		fadeOut( el.lightbox, options.fadeDuration );
		fadeOut( el.overlay, options.fadeDuration );
		if ( state.trigger && document.contains( state.trigger ) && 'function' === typeof state.trigger.focus ) {
			state.trigger.focus( { preventScroll: true } );
		}
		state.trigger = null;
	}

	function option( values ) {
		if ( ! values || 'object' !== typeof values ) {
			return;
		}
		Object.keys( values ).forEach( function ( name ) {
			if ( Object.prototype.hasOwnProperty.call( options, name ) ) {
				options[ name ] = values[ name ];
			}
		} );
	}

	window.foldLightbox = {
		start: start,
		end: end,
		option: option,
		selector: LINK_SELECTOR,
		isCoreLightbox: isCoreLightbox,
	};

	// Compatibility for sites that called Lightbox2's global API.
	if ( ! window.lightbox ) {
		window.lightbox = {
			option: option,
			start: function ( link ) {
				return start( link && link.jquery ? link[ 0 ] : link );
			},
			end: end,
		};
	}
}( window, document ) );
