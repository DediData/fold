/**
 * PWA Install Script
 *
 * @package Fold
 */

const WEEK = 7 * 24 * 60 * 60 * 1000;

// Keep install-prompt preferences separate for sites sharing one origin.
const manifestLink = document.querySelector( 'link[rel="manifest"]' );
let pwaScopePath = '/';

if ( manifestLink ) {
	try {
		const manifestUrl = new URL( manifestLink.href, window.location.href );
		pwaScopePath = manifestUrl.pathname.replace( /manifest\.json\/?$/, '' );
		if ( ! pwaScopePath.endsWith( '/' ) ) {
			pwaScopePath += '/';
		}
	} catch ( error ) {
		// Fall back to the origin root if the manifest URL is malformed.
	}
}

const PWA_STORAGE_PREFIX = 'fold-pwa:' + pwaScopePath + ':';

// Runs now, or when a prerendered page is shown (ADR-0044), so a toast never
// starts its timer while the page is still invisible.
function whenActivated( callback ) {
	if ( document.prerendering ) {
		document.addEventListener( 'prerenderingchange', callback, { once: true } );
	} else {
		callback();
	}
}

// Detect iOS.
function isIOS() {
	return /iphone|ipad|ipod/i.test( navigator.userAgent ) ||
		( 'MacIntel' === navigator.platform && navigator.maxTouchPoints > 1 );
}

// Detect Safari (excluding Chromium-based browsers).
function isSafari() {
	return /safari/i.test( navigator.userAgent ) && ! /chrome|crios|fxios|edgios|opios|android/i.test( navigator.userAgent );
}

// Check whether the app is already running in standalone mode.
function isInStandaloneMode() {
	return ( 'standalone' in navigator ) && navigator.standalone;
}

// Storage can be unavailable in private browsing or restricted contexts.
function getStoredValue( key ) {
	try {
		return window.localStorage.getItem( PWA_STORAGE_PREFIX + key );
	} catch ( error ) {
		return null;
	}
}

function setStoredValue( key, value ) {
	try {
		window.localStorage.setItem( PWA_STORAGE_PREFIX + key, value );
	} catch ( error ) {
		// Installation prompts should continue to work when storage is unavailable.
	}
}

// A missing or malformed timestamp should not permanently suppress the prompt.
function canShow( key ) {
	const last = Number( getStoredValue( key ) );

	if ( ! Number.isFinite( last ) || last <= 0 ) {
		return true;
	}

	return ( Date.now() - last ) > WEEK;
}

function rememberDismissal( key ) {
	setStoredValue( key, Date.now().toString() );
}

function hideToast( element ) {
	const bootstrapApi = window.foldUi || window.bootstrap;

	if ( element && bootstrapApi && bootstrapApi.Toast ) {
		bootstrapApi.Toast.getInstance( element )?.hide();
	}
}

/* ===== iOS FLOW ===== */
if ( isIOS() && isSafari() && ! isInStandaloneMode() && canShow( 'pwa-ios-dismissed-at' ) ) {
	const iosToastEl = document.getElementById( 'pwa-ios-toast' );
	const bootstrapApi = window.foldUi || window.bootstrap;

	if ( iosToastEl && bootstrapApi && bootstrapApi.Toast ) {
		const toast = new bootstrapApi.Toast( iosToastEl, { delay: 12000 } );
		const dismissBtn = document.getElementById( 'pwa-ios-dismiss' );
		const closeBtn = iosToastEl.querySelector( '.btn-close' );

		closeBtn?.addEventListener(
			'click',
			() => rememberDismissal( 'pwa-ios-dismissed-at' )
		);

		whenActivated( () => toast.show() );

		dismissBtn?.addEventListener(
			'click',
			() => {
				rememberDismissal( 'pwa-ios-dismissed-at' );
				toast.hide();
			}
		);
	}
}

/* ===== ANDROID / DESKTOP FLOW ===== */
let deferredPrompt;
const installToastEl = document.getElementById( 'pwa-install-toast' );
const confirmBtn = document.getElementById( 'pwa-install-confirm' );
const dismissBtn = document.getElementById( 'pwa-install-dismiss' );
const installCloseBtn = installToastEl?.querySelector( '.btn-close' );

installCloseBtn?.addEventListener(
	'click',
	() => rememberDismissal( 'pwa-install-dismissed-at' )
);

window.addEventListener(
	'beforeinstallprompt',
	( event ) => {
		// A recent dismissal must suppress the browser's fallback install prompt too.
		if ( ! canShow( 'pwa-install-dismissed-at' ) ) {
			event.preventDefault();
			return;
		}

		const bootstrapApi = window.foldUi || window.bootstrap;

		// Keep the browser's native prompt if the custom UI cannot be displayed.
		if ( ! installToastEl || ! bootstrapApi || ! bootstrapApi.Toast ) {
			return;
		}

		event.preventDefault();
		deferredPrompt = event;

		const toast = new bootstrapApi.Toast( installToastEl, { delay: 10000 } );
		whenActivated( () => toast.show() );
	}
);

confirmBtn?.addEventListener(
	'click',
	() => {
		if ( ! deferredPrompt ) {
			return;
		}

		const promptEvent = deferredPrompt;
		deferredPrompt = null;
		promptEvent.prompt();

		Promise.resolve( promptEvent.userChoice )
			.catch( () => undefined )
			.finally( () => hideToast( installToastEl ) );
	}
);

dismissBtn?.addEventListener(
	'click',
	() => {
		rememberDismissal( 'pwa-install-dismissed-at' );
		hideToast( installToastEl );
	}
);

window.addEventListener(
	'appinstalled',
	() => {
		setStoredValue( 'pwa-installed', '1' );
		deferredPrompt = null;
		hideToast( installToastEl );
	}
);
