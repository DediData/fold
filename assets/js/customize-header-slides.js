/**
 * Customizer → Header Slides: add, remove and order slides, and give every slide its own
 * section of fields, including slides added in this session (ADR-0020).
 */
( function ( api, media ) {
	'use strict';

	const data = window.foldHeaderSlides;
	if ( ! api || ! media || ! data ) {
		return;
	}
	const slides = data.slides || {};
	const l10n = data.l10n || {};

	function el( tag, className, text ) {
		const node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( undefined !== text ) {
			node.textContent = text;
		}
		return node;
	}

	function getIds() {
		const value = api( data.setting ).get();
		return value ? String( value ).split( ',' ).filter( Boolean ) : [];
	}

	function setIds( ids ) {
		api( data.setting ).set( ids.join( ',' ) );
	}

	function settingId( id, key ) {
		return 'fold_slide[' + id + '][' + key + ']';
	}

	function slideTitle( id ) {
		const setting = api( settingId( id, 'title' ) );
		const stored = slides[ id ] && slides[ id ].values ? slides[ id ].values.title : '';
		const title = String( setting ? setting.get() : stored || '' ).trim();
		return title || l10n.untitled;
	}

	function sectionTitle( id, index ) {
		return l10n.slideTitle.replace( '%1$d', String( index + 1 ) ).replace( '%2$s', slideTitle( id ) );
	}

	// Replaces the last text node of an element, keeping screen reader and breadcrumb spans.
	function setTrailingText( node, text ) {
		if ( ! node ) {
			return;
		}
		for ( let i = node.childNodes.length - 1; i >= 0; i-- ) {
			const child = node.childNodes[ i ];
			if ( 3 === child.nodeType && child.textContent.trim() ) {
				child.textContent = text;
				return;
			}
		}
		node.insertBefore( document.createTextNode( text ), node.firstChild );
	}

	function addThumbnail( section, id ) {
		section.deferred.embedded.done( function () {
			const list = section.contentContainer[ 0 ];
			if ( ! list || list.querySelector( '.fold-slide-thumb' ) || ! slides[ id ] || ! slides[ id ].thumb ) {
				return;
			}
			const item = el( 'li', 'customize-control fold-slide-thumb' );
			const img = el( 'img' );
			img.src = slides[ id ].thumb;
			img.alt = '';
			item.appendChild( img );
			const header = list.querySelector( '.customize-section-description-container' );
			list.insertBefore( item, header ? header.nextSibling : list.firstChild );
		} );
	}

	function ensureSlide( id ) {
		const sectionId = 'fold-header-slide-' + id;
		let section = api.section( sectionId );
		if ( ! section ) {
			section = new api.Section( sectionId, {
				title: l10n.untitled,
				panel: data.panel,
				priority: 100,
				customizeAction: api.section( 'fold-header-slides-list' ) ? api.section( 'fold-header-slides-list' ).params.customizeAction : '',
			} );
			api.section.add( section );
		}
		const values = slides[ id ] ? slides[ id ].values : {};
		data.fields.forEach( function ( field, index ) {
			const id2 = settingId( id, field.key );
			if ( ! api.has( id2 ) ) {
				const value = undefined !== values[ field.key ] ? values[ field.key ] : field.default || '';
				api.add( new api.Setting( id2, 'checkbox' === field.type ? '1' === value : value, {
					transport: 'refresh',
					previewer: api.previewer,
				} ) );
			}
			if ( ! api.control( id2 ) ) {
				const params = {
					type: [ 'text', 'textarea', 'url', 'checkbox', 'select', 'number' ].indexOf( field.type ) >= 0 ? field.type : 'text',
					label: field.label || field.key,
					description: field.help || '',
					section: sectionId,
					setting: id2,
					priority: index + 1,
					choices: field.choices || {},
					input_attrs: {},
				};
				if ( 'number' === field.type ) {
					params.input_attrs = { min: field.min || 0, max: field.max || 100, step: 1, dir: 'ltr' };
				}
				if ( 'url' === field.type ) {
					params.input_attrs = { dir: 'ltr' };
				}
				if ( 'color' === field.type ) {
					params.type = 'color';
					api.control.add( new api.ColorControl( id2, params ) );
				} else {
					api.control.add( new api.Control( id2, params ) );
				}
			}
		} );
		if ( ! section.foldBound ) {
			section.foldBound = true;
			addThumbnail( section, id );
			api( settingId( id, 'title' ), function ( setting ) {
				setting.bind( syncSections );
			} );
		}
		return section;
	}

	function syncSections() {
		const ids = getIds();
		ids.forEach( function ( id, index ) {
			const section = ensureSlide( id );
			section.priority.set( index + 1 );
			section.active.set( true );
			const title = sectionTitle( id, index );
			section.params.title = title;
			setTrailingText( section.headContainer[ 0 ] && section.headContainer[ 0 ].querySelector( '.accordion-section-title' ), title );
			setTrailingText( section.contentContainer[ 0 ] && section.contentContainer[ 0 ].querySelector( '.customize-section-title h3' ), title );
		} );
		api.section.each( function ( section ) {
			const match = /^fold-header-slide-(\d+)$/.exec( section.id );
			if ( match && ids.indexOf( match[ 1 ] ) < 0 ) {
				section.active.set( false );
			}
		} );
	}

	function iconButton( icon, label, onClick ) {
		const button = el( 'button', 'button-link fold-slides-icon dashicons ' + icon );
		button.type = 'button';
		button.setAttribute( 'aria-label', label );
		button.title = label;
		button.addEventListener( 'click', onClick );
		return button;
	}

	function move( id, step ) {
		const ids = getIds();
		const from = ids.indexOf( id );
		const to = from + step;
		if ( from < 0 || to < 0 || to >= ids.length ) {
			return;
		}
		ids.splice( to, 0, ids.splice( from, 1 )[ 0 ] );
		setIds( ids );
	}

	// Drag and drop reordering; the move buttons stay for keyboard users.
	let dragId = '';
	function clearDropMarks( list ) {
		list.querySelectorAll( '.is-drop-before, .is-drop-after' ).forEach( function ( node ) {
			node.classList.remove( 'is-drop-before', 'is-drop-after' );
		} );
	}

	function dropAfter( item, event ) {
		const box = item.getBoundingClientRect();
		return event.clientY > box.top + ( box.height / 2 );
	}

	function makeDraggable( item, id, list ) {
		item.draggable = true;
		item.addEventListener( 'dragstart', function ( event ) {
			dragId = id;
			item.classList.add( 'is-dragging' );
			if ( event.dataTransfer ) {
				event.dataTransfer.effectAllowed = 'move';
				event.dataTransfer.setData( 'text/plain', id );
			}
		} );
		item.addEventListener( 'dragend', function () {
			dragId = '';
			item.classList.remove( 'is-dragging' );
			clearDropMarks( list );
		} );
		item.addEventListener( 'dragover', function ( event ) {
			if ( ! dragId || dragId === id ) {
				return;
			}
			event.preventDefault();
			clearDropMarks( list );
			item.classList.add( dropAfter( item, event ) ? 'is-drop-after' : 'is-drop-before' );
		} );
		item.addEventListener( 'drop', function ( event ) {
			event.preventDefault();
			if ( ! dragId || dragId === id ) {
				return;
			}
			const after = dropAfter( item, event );
			const ids = getIds().filter( function ( other ) {
				return other !== dragId;
			} );
			ids.splice( ids.indexOf( id ) + ( after ? 1 : 0 ), 0, dragId );
			dragId = '';
			setIds( ids );
		} );
	}

	function renderList( list ) {
		const ids = getIds();
		while ( list.firstChild ) {
			list.removeChild( list.firstChild );
		}
		if ( ! ids.length ) {
			list.appendChild( el( 'li', 'fold-slides-empty', l10n.empty ) );
			return;
		}
		ids.forEach( function ( id, index ) {
			const item = el( 'li', 'fold-slides-item' );
			const handle = el( 'span', 'fold-slides-handle dashicons dashicons-menu' );
			handle.setAttribute( 'aria-hidden', 'true' );
			handle.title = l10n.drag;
			item.appendChild( handle );
			makeDraggable( item, id, list );
			const open = el( 'button', 'button-link fold-slides-open' );
			open.type = 'button';
			open.title = l10n.edit;
			if ( slides[ id ] && slides[ id ].thumb ) {
				const img = el( 'img' );
				img.src = slides[ id ].thumb;
				img.alt = '';
				open.appendChild( img );
			}
			open.appendChild( el( 'span', 'fold-slides-name', ( index + 1 ) + '. ' + slideTitle( id ) ) );
			open.addEventListener( 'click', function () {
				ensureSlide( id ).focus();
			} );
			const tools = el( 'span', 'fold-slides-tools' );
			const up = iconButton( 'dashicons-arrow-up-alt2', l10n.moveUp, function () {
				move( id, -1 );
			} );
			const down = iconButton( 'dashicons-arrow-down-alt2', l10n.moveDown, function () {
				move( id, 1 );
			} );
			up.disabled = 0 === index;
			down.disabled = ids.length - 1 === index;
			tools.appendChild( up );
			tools.appendChild( down );
			tools.appendChild( iconButton( 'dashicons-no-alt', l10n.remove, function () {
				setIds( getIds().filter( function ( other ) {
					return other !== id;
				} ) );
			} ) );
			item.appendChild( open );
			item.appendChild( tools );
			list.appendChild( item );
		} );
	}

	function slideFromAttachment( attachment ) {
		const sizes = attachment.get( 'sizes' ) || {};
		const size = sizes.medium || sizes.large || sizes.full || {};
		const values = {};
		data.fields.forEach( function ( field ) {
			values[ field.key ] = field.default || '';
		} );
		values.title = attachment.get( 'title' ) || '';
		values.subtitle = attachment.get( 'caption' ) || '';
		values.text = attachment.get( 'description' ) || '';
		return { id: attachment.id, thumb: size.url || attachment.get( 'url' ) || '', values };
	}

	let frame = null;
	function openMedia() {
		if ( ! frame ) {
			frame = media( {
				title: l10n.choose,
				multiple: 'add',
				library: { type: 'image' },
				button: { text: l10n.add },
			} );
			frame.on( 'select', function () {
				const ids = getIds();
				frame.state().get( 'selection' ).each( function ( attachment ) {
					const id = String( attachment.id );
					if ( ! slides[ id ] ) {
						slides[ id ] = slideFromAttachment( attachment );
					}
					if ( ids.indexOf( id ) < 0 ) {
						ids.push( id );
					}
				} );
				setIds( ids );
			} );
		}
		frame.open();
	}

	api.bind( 'ready', function () {
		api.control( data.setting, function ( control ) {
			control.deferred.embedded.done( function () {
				const container = control.container[ 0 ];
				const list = el( 'ul', 'fold-slides-list' );
				const add = el( 'button', 'button fold-slides-add', l10n.add );
				add.type = 'button';
				add.addEventListener( 'click', openMedia );
				container.appendChild( list );
				container.appendChild( add );
				renderList( list );
				api( data.setting ).bind( function () {
					syncSections();
					renderList( list );
				} );
				api.bind( 'change', function ( setting ) {
					if ( setting && /^fold_slide\[\d+\]\[title\]$/.test( setting.id ) ) {
						renderList( list );
					}
				} );
			} );
		} );
		syncSections();
	} );
}( window.wp && window.wp.customize, window.wp && window.wp.media ) );
