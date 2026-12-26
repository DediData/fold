/**
 * Navigation Menu widget submenus (ADR-0040). The server prints every submenu visible and every
 * toggle button hidden, so without JavaScript the menu is a plain nested list. This script shows the
 * toggles, collapses the submenus when the widget starts collapsed (the current page's branch stays
 * open) and opens them on click, or on mouse hover for widgets set to hover. Submenus expand inline
 * (accordion) with a height and opacity transition (ease-in-out) whose duration is the widget's
 * Animation speed (ADR-0041: fast 200 ms, normal 400 ms, slow 650 ms), skipped for reduced motion.
 * In hover mode the mouse must rest on an item for HOVER_DELAY before its submenu opens, so passing
 * over the menu does not flash submenus.
 * Keyboard: the toggle is a real button (Enter/Space); Escape closes the submenu that has focus.
 */
( function () {
	'use strict';

	const CLOSE_DELAY = 300;
	const HOVER_DELAY = 120;
	const SPEEDS = { fast: 200, normal: 400, slow: 650 };
	const reducedMotion = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : null;
	const canHover = window.matchMedia ? window.matchMedia( '(hover: hover)' ) : null;

	function submenuOf( toggle ) {
		const id = toggle.getAttribute( 'aria-controls' );
		const submenu = id ? document.getElementById( id ) : null;
		return submenu && submenu.parentNode === toggle.parentNode ? submenu : null;
	}

	function toggleOf( item ) {
		return item.querySelector( ':scope > .fold-submenu-toggle' );
	}

	function durationOf( submenu ) {
		const menu = submenu.closest ? submenu.closest( '.fold-widget-menu' ) : null;
		let ms = SPEEDS.normal;
		if ( menu ) {
			Object.keys( SPEEDS ).forEach( function ( speed ) {
				if ( menu.classList.contains( 'fold-submenus-' + speed ) ) {
					ms = SPEEDS[ speed ];
				}
			} );
		}
		return ms;
	}

	function finish( submenu, open ) {
		submenu.classList.remove( 'fold-submenu-animating', 'fold-submenu-faded' );
		submenu.style.height = '';
		if ( ! open ) {
			submenu.hidden = true;
		}
	}

	function setOpen( toggle, open, animate ) {
		const submenu = submenuOf( toggle );
		if ( ! submenu ) {
			return;
		}
		const item = toggle.parentNode;
		item.classList.toggle( 'fold-submenu-is-open', open );
		const animating = submenu.classList.contains( 'fold-submenu-animating' );
		if ( ! animating && ( 'true' === toggle.getAttribute( 'aria-expanded' ) ) === open && submenu.hidden === ! open ) {
			return;
		}
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( submenu.foldStop ) {
			submenu.foldStop();
		}
		if ( ! open && submenu.contains( document.activeElement ) ) {
			toggle.focus();
		}
		if ( ! animate || ( reducedMotion && reducedMotion.matches ) ) {
			finish( submenu, open );
			submenu.hidden = ! open;
			return;
		}
		// Animate from the current height to the target one, then drop the inline height.
		const start = submenu.hidden ? 0 : submenu.getBoundingClientRect().height;
		submenu.hidden = false;
		submenu.classList.remove( 'fold-submenu-animating', 'fold-submenu-faded' );
		submenu.style.height = 'auto';
		const end = open ? submenu.scrollHeight : 0;
		submenu.style.height = start + 'px';
		// Opening fades in from transparent; closing fades out.
		submenu.classList.toggle( 'fold-submenu-faded', open && 0 === start );
		submenu.classList.add( 'fold-submenu-animating' );
		void submenu.offsetHeight; // Apply the start height and opacity before the transition.
		submenu.style.height = end + 'px';
		submenu.classList.toggle( 'fold-submenu-faded', ! open );
		let timer = 0;
		const onEnd = function ( event ) {
			if ( event.target === submenu && 'height' === event.propertyName ) {
				done();
			}
		};
		const stop = function () {
			submenu.removeEventListener( 'transitionend', onEnd );
			window.clearTimeout( timer );
			submenu.foldStop = null;
		};
		const done = function () {
			stop();
			finish( submenu, open );
		};
		submenu.foldStop = stop;
		submenu.addEventListener( 'transitionend', onEnd );
		// Fallback when no transition runs (same height, transitions disabled).
		timer = window.setTimeout( done, durationOf( submenu ) + 150 );
	}

	function init( menu ) {
		if ( ! menu || menu.classList.contains( 'fold-submenu-js' ) ) {
			return;
		}
		const collapsed = menu.classList.contains( 'fold-submenus-collapsed' );
		const hover = menu.classList.contains( 'fold-submenus-hover' );
		const toggles = Array.prototype.slice.call( menu.querySelectorAll( '.fold-submenu-toggle' ) );
		toggles.forEach( function ( toggle ) {
			if ( ! submenuOf( toggle ) ) {
				toggle.parentNode.removeChild( toggle );
				return;
			}
			const item = toggle.parentNode;
			// Collapsed widgets keep the branch of the current page open.
			const keepOpen = ! collapsed || item.classList.contains( 'current-menu-ancestor' ) || item.classList.contains( 'current-menu-parent' ) || item.classList.contains( 'current-menu-item' );
			setOpen( toggle, keepOpen, false );
			toggle.hidden = false;
		} );
		menu.classList.add( 'fold-submenu-js' );

		menu.addEventListener( 'click', function ( event ) {
			const toggle = event.target.closest ? event.target.closest( '.fold-submenu-toggle' ) : null;
			if ( ! toggle || ! menu.contains( toggle ) ) {
				return;
			}
			const item = toggle.parentNode;
			if ( item.foldCloseTimer ) {
				window.clearTimeout( item.foldCloseTimer );
				item.foldCloseTimer = 0;
			}
			if ( item.foldOpenTimer ) {
				window.clearTimeout( item.foldOpenTimer );
				item.foldOpenTimer = 0;
			}
			// A click makes the state stick: hover neither closes nor reopens it until the pointer leaves.
			// A submenu the mouse just opened is kept open by the click (the visitor wanted it open).
			const hoverOpened = item.foldHoverOpened;
			item.foldHoverOpened = false;
			item.foldNoHover = true;
			if ( hoverOpened ) {
				return;
			}
			setOpen( toggle, 'true' !== toggle.getAttribute( 'aria-expanded' ), true );
		} );

		menu.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' !== event.key && 'Esc' !== event.key ) {
				return;
			}
			let target = event.target;
			if ( target.classList && target.classList.contains( 'fold-submenu-toggle' ) && 'true' === target.getAttribute( 'aria-expanded' ) ) {
				setOpen( target, false, true );
				event.preventDefault();
				return;
			}
			// Close the nearest open submenu around the focused element and focus its toggle.
			while ( target && target !== menu ) {
				if ( target.classList && target.classList.contains( 'fold-widget-submenu' ) && ! target.hidden ) {
					const toggle = toggleOf( target.parentNode );
					if ( toggle ) {
						setOpen( toggle, false, true );
						event.preventDefault();
					}
					return;
				}
				target = target.parentNode;
			}
		} );

		if ( ! hover ) {
			return;
		}
		// Hover opens submenus inline for a real mouse only; touch and pen keep the toggle button.
		menu.addEventListener( 'pointerover', function ( event ) {
			if ( 'mouse' !== event.pointerType || ( canHover && ! canHover.matches ) ) {
				return;
			}
			let item = event.target.closest ? event.target.closest( '.menu-item-has-children' ) : null;
			while ( item && menu.contains( item ) ) {
				if ( item.foldCloseTimer ) {
					window.clearTimeout( item.foldCloseTimer );
					item.foldCloseTimer = 0;
				}
				const toggle = toggleOf( item );
				if ( toggle && ! item.foldNoHover && ! item.foldOpenTimer && 'true' !== toggle.getAttribute( 'aria-expanded' ) ) {
					// Hover intent: open only when the mouse rests on the item.
					const current = item;
					current.foldOpenTimer = window.setTimeout( function () {
						current.foldOpenTimer = 0;
						const currentToggle = toggleOf( current );
						if ( currentToggle && ! current.foldNoHover && current.matches( ':hover' ) && 'true' !== currentToggle.getAttribute( 'aria-expanded' ) ) {
							current.foldHoverOpened = true;
							setOpen( currentToggle, true, true );
						}
					}, HOVER_DELAY );
				}
				item = item.parentNode && item.parentNode.closest ? item.parentNode.closest( '.menu-item-has-children' ) : null;
			}
		} );
		menu.addEventListener( 'pointerout', function ( event ) {
			if ( 'mouse' !== event.pointerType ) {
				return;
			}
			const related = event.relatedTarget;
			let item = event.target.closest ? event.target.closest( '.menu-item-has-children' ) : null;
			while ( item && menu.contains( item ) ) {
				if ( ! ( related && item.contains( related ) ) ) {
					item.foldNoHover = false;
					if ( item.foldOpenTimer ) {
						window.clearTimeout( item.foldOpenTimer );
						item.foldOpenTimer = 0;
					}
				}
				if ( item.foldHoverOpened && ! ( related && item.contains( related ) ) && ! item.foldCloseTimer ) {
					const current = item;
					current.foldCloseTimer = window.setTimeout( function () {
						current.foldCloseTimer = 0;
						if ( current.foldHoverOpened && ! current.matches( ':hover' ) && ! current.contains( document.activeElement ) ) {
							current.foldHoverOpened = false;
							const toggle = toggleOf( current );
							if ( toggle ) {
								setOpen( toggle, false, true );
							}
						}
					}, CLOSE_DELAY );
				}
				item = item.parentNode && item.parentNode.closest ? item.parentNode.closest( '.menu-item-has-children' ) : null;
			}
		} );
	}

	function initAll( root ) {
		const scope = root && root.querySelectorAll ? root : document;
		if ( scope.classList && scope.classList.contains( 'fold-widget-menu' ) ) {
			init( scope );
		}
		Array.prototype.forEach.call( scope.querySelectorAll( '.fold-widget-menu' ), init );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initAll( document );
		} );
	} else {
		initAll( document );
	}

	// Customizer: widgets added or changed there are re-rendered with selective refresh.
	if ( window.wp && window.wp.customize && window.wp.customize.selectiveRefresh ) {
		window.wp.customize.selectiveRefresh.bind( 'partial-content-rendered', function ( placement ) {
			initAll( placement && placement.container && placement.container[ 0 ] ? placement.container[ 0 ] : document );
		} );
	}
}() );
