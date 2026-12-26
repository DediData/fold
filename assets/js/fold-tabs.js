/**
 * Fold tabs (ADR-0032, ADR-0007): a tab's content is created from its inert <template> the first
 * time the tab opens, then only hidden and shown, so its state survives. Tabs are real links
 * (#panel-id): the address selects a tab, and "open in new tab" works. A plain click selects the tab
 * in place: no scroll and no new history entry (the address is updated with replaceState).
 */
( function () {
	'use strict';

	function activate( tabs, tab, focus ) {
		const list = Array.prototype.slice.call( tabs.querySelectorAll( '[role="tab"]' ) );
		list.forEach( function ( item ) {
			const selected = item === tab;
			const panel = document.getElementById( item.getAttribute( 'aria-controls' ) );
			item.classList.toggle( 'active', selected );
			item.setAttribute( 'aria-selected', selected ? 'true' : 'false' );
			item.setAttribute( 'tabindex', selected ? '0' : '-1' );
			if ( ! panel ) {
				return;
			}
			if ( selected ) {
				// First open: move the template content into the document (scripts in it run once, here).
				const template = panel.querySelector( ':scope > template.fold-tab-template' );
				if ( template ) {
					panel.appendChild( document.importNode( template.content, true ) );
					panel.removeChild( template );
				}
				panel.hidden = false;
			} else {
				panel.hidden = true;
			}
		} );
		if ( focus ) {
			// Selecting a tab never moves the page (the tab is already where the visitor clicked).
			try {
				tab.focus( { preventScroll: true } );
			} catch ( error ) {
				tab.focus();
			}
		}
	}

	function tabFor( id ) {
		if ( ! id ) {
			return null;
		}
		const panel = document.getElementById( id );
		if ( ! panel || 'tabpanel' !== panel.getAttribute( 'role' ) || ! panel.closest( '[data-fold-tabs]' ) ) {
			return null;
		}
		return document.getElementById( panel.getAttribute( 'aria-labelledby' ) );
	}

	function fromHash() {
		let id = '';
		try {
			id = decodeURIComponent( window.location.hash.slice( 1 ) );
		} catch ( error ) {
			return;
		}
		const tab = tabFor( id );
		if ( tab ) {
			const tabs = tab.closest( '[data-fold-tabs]' );
			activate( tabs, tab, false );
			// A direct link (#fold-tab-...) shows the tab row and the opened panel below the fixed menus.
			tabs.scrollIntoView( { block: 'start' } );
		}
	}

	function init( tabs ) {
		tabs.addEventListener( 'click', function ( event ) {
			const tab = event.target.closest( '[role="tab"]' );
			if ( ! tab || ! tabs.contains( tab ) || 0 !== event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
				return;
			}
			event.preventDefault();
			activate( tabs, tab, true );
			// Keep the address in step with the open tab without jumping to it.
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( window.history.state, '', '#' + tab.getAttribute( 'aria-controls' ) );
			}
		} );
		tabs.addEventListener( 'keydown', function ( event ) {
			const tab = event.target.closest( '[role="tab"]' );
			if ( ! tab ) {
				return;
			}
			const list = Array.prototype.slice.call( tabs.querySelectorAll( '[role="tab"]' ) );
			const rtl = 'rtl' === window.getComputedStyle( tabs ).direction;
			let index = list.indexOf( tab );
			if ( 'ArrowRight' === event.key ) {
				index += rtl ? -1 : 1;
			} else if ( 'ArrowLeft' === event.key ) {
				index += rtl ? 1 : -1;
			} else if ( 'Home' === event.key ) {
				index = 0;
			} else if ( 'End' === event.key ) {
				index = list.length - 1;
			} else if ( ' ' === event.key ) {
				event.preventDefault();
				tab.click();
				return;
			} else {
				return;
			}
			event.preventDefault();
			index = ( index + list.length ) % list.length;
			activate( tabs, list[ index ], true );
		} );
	}

	document.querySelectorAll( '[data-fold-tabs]' ).forEach( init );
	fromHash();
	window.addEventListener( 'hashchange', fromHash );
}() );
