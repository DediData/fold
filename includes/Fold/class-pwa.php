<?php
/**
 * PWA Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class PWA
 */
final class PWA extends \DediData\Singleton {

	/**
	 * Constructor
	 */
	public function __construct() {
		if ( is_admin() ) {
			return;
		}
		if ( true !== get_theme_mod( 'enable_pwa', true ) ) {
			add_action( 'wp_footer', array( $this, 'unregister_service_worker' ), 10, 0 );
			return;
		}
		add_action( 'wp_loaded', array( $this, 'manifest' ), 10, 0 );
		add_action( 'wp_loaded', array( $this, 'service_worker' ), 10, 0 );
		add_action( 'wp_loaded', array( $this, 'offline_page' ), 10, 0 );
		add_action( 'wp_footer', array( $this, 'register_service_worker' ), 10, 0 );
		add_action( 'wp_footer', array( $this, 'toast' ), 10, 0 );
		add_action( 'wp_enqueue_scripts', array( $this, 'wpa_install' ), 10, 0 );
		add_action(
			'wp_head',
			function () {
				echo '<link rel="manifest" href="' . esc_url( $this->get_pwa_endpoint_url( 'manifest.json' ) ) . '">';
			}
		);
	}

	/**
	 * Builds a PWA endpoint URL that also works without server-side pretty-permalink rewrites.
	 *
	 * @param string $endpoint PWA endpoint filename.
	 * @return string Endpoint URL.
	 */
	private function get_pwa_endpoint_url( string $endpoint ): string {
		global $wp_rewrite;

		if (
			empty( get_option( 'permalink_structure' ) ) ||
			( isset( $wp_rewrite ) && method_exists( $wp_rewrite, 'using_index_permalinks' ) && $wp_rewrite->using_index_permalinks() )
		) {
			return add_query_arg( 'fold_pwa', $endpoint, home_url( '/' ) );
		}

		return home_url( '/' . ltrim( $endpoint, '/' ) );
	}

	/**
	 * Checks whether the current request matches a PWA endpoint at the site's home path.
	 *
	 * @param string $request_uri Current request URI.
	 * @param string $endpoint    PWA endpoint filename.
	 * @return bool Whether the request targets the endpoint.
	 */
	private function is_pwa_endpoint( string $request_uri, string $endpoint ): bool {
		$request_path   = wp_parse_url( $request_uri, \PHP_URL_PATH );
		$request_query  = wp_parse_url( $request_uri, \PHP_URL_QUERY );
		$endpoint_url   = $this->get_pwa_endpoint_url( $endpoint );
		$endpoint_path  = wp_parse_url( $endpoint_url, \PHP_URL_PATH );
		$endpoint_query = wp_parse_url( $endpoint_url, \PHP_URL_QUERY );

		if ( ! is_string( $request_path ) || ! is_string( $endpoint_path ) || $request_path !== $endpoint_path ) {
			return false;
		}

		// Query-based endpoints share the site's home path; require the exact endpoint parameter.
		if ( is_string( $endpoint_query ) ) {
			if ( ! is_string( $request_query ) ) {
				return false;
			}

			parse_str( $request_query, $query_args );

			return isset( $query_args['fold_pwa'] ) &&
				is_string( $query_args['fold_pwa'] ) &&
				hash_equals( $endpoint, $query_args['fold_pwa'] );
		}

		return true;
	}

	/**
	 * Generates a JSON manifest file for a web application with site information, icons, screenshots, protocol handlers, and display settings.
	 *
	 * @return void Generating a JSON manifest file for a web application. The function first checks if the requested URI is for `manifest.json`. If not, it returns early.
	 */
	public function manifest() {
		$server_request_uri = filter_input( \INPUT_SERVER, 'REQUEST_URI', \FILTER_UNSAFE_RAW );
		if ( ! isset( $server_request_uri ) ) {
			return;
		}

		if ( ! $this->is_pwa_endpoint( (string) $server_request_uri, 'manifest.json' ) ) {
			return;
		}

		nocache_headers();
		header( 'Content-Type: application/manifest+json; charset=utf-8' );

		// Site info
		$site_name        = get_bloginfo( 'name' );
		$short_name       = wp_html_excerpt( $site_name, 12, '' );
		$theme_color      = '#0a84ff';
		$background_color = '#ffffff';

		// site icon from customizer
		$site_icon_id = absint( get_option( 'site_icon' ) );
		$icons        = array();

		$allowed_exts  = array( 'png', 'jpg', 'jpeg', 'svg', 'webp' );
		$allowed_mimes = array(
			'image/png',
			'image/jpeg',
			'image/svg+xml',
			'image/webp',
		);

		if ( $site_icon_id > 0 ) {
			// get attachment metadata
			$meta = wp_get_attachment_metadata( intval( $site_icon_id ) );
			// get mime type
			$mime_type = get_post_mime_type( intval( $site_icon_id ) );

			if ( $meta ) {
				// full size
				$full_url = wp_get_attachment_url( (int) $site_icon_id );
				if (
					is_string( $full_url ) &&
					isset( $meta['width'], $meta['height'] ) &&
					intval( $meta['width'] ) > 144 &&
					intval( $meta['height'] ) > 144
				) {
					$ext = strtolower( pathinfo( $full_url, \PATHINFO_EXTENSION ) );
					if ( in_array( $ext, $allowed_exts, true ) ) {
						$icons[] = array(
							'src'   => $full_url,
							'sizes' => isset( $meta['width'], $meta['height'] ) ? strval( $meta['width'] ) . 'x' . strval( $meta['height'] ) : '',
							'type'  => is_string( $mime_type ) && in_array( $mime_type, $allowed_mimes, true ) ? $mime_type : 'image/' . $ext,
						);
					}
				}

				// other sizes
				if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
					foreach ( $meta['sizes'] as $size_name => $size_data ) {
						$src = wp_get_attachment_image_url( (int) $site_icon_id, (string) $size_name );
						if ( ! is_string( $src ) ) {
							continue;
						}
						$ext = strtolower( pathinfo( $src, \PATHINFO_EXTENSION ) );
						if ( ! in_array( $ext, $allowed_exts, true ) ) {
							continue;
						}
						$size_data = (array) $size_data;
						if ( ! isset( $size_data['width'] ) || ! isset( $size_data['height'] ) ) {
							continue;
						}
						// Google requirement
						if ( (int) $size_data['width'] < 144 || (int) $size_data['height'] < 144 ) {
							continue;
						}
						$icons[] = array(
							'src'   => $src,
							'sizes' => (string) $size_data['width'] . 'x' . (string) $size_data['height'],
							'type'  => is_string( $mime_type ) && in_array( $mime_type, $allowed_mimes, true ) ? $mime_type : 'image/' . $ext,
						);
					}//end foreach
				}//end if
			}//end if
		}//end if

		// fallback to default icon if no icons found
		if ( count( $icons ) < 1 ) {
			$icons[] = array(
				// Default icon
				'src'   => get_template_directory_uri() . '/assets/images/app.png',
				'sizes' => '512x512',
				'type'  => 'image/png',
			);
		}

		// screenshot wide from theme files
		$screenshots = array(
			// Desktop
			array(
				'src'         => get_template_directory_uri() . '/screenshot.jpg',
				'sizes'       => '1200x900',
				// 'sizes'    => '1280x720',
				'type'        => 'image/jpeg',
				'form_factor' => 'wide',
			),
			// Mobile
			array(
				'src'   => get_template_directory_uri() . '/screenshot-mobile.jpg',
				'sizes' => '720x1280',
				'type'  => 'image/jpeg',
				// form_factor = "narrow" (Optional)
			),
		);

		$display_override = array(
			'fullscreen',
			// 'minimal-ui',
			'window-controls-overlay',
			'standalone',
		);

		// OUTPUT JSON
		echo wp_json_encode(
			array(
				'id'                => home_url( '/' ),
				'name'              => $site_name,
				'short_name'        => $short_name,
				'start_url'         => home_url( '/' ),
				'scope'             => home_url( '/' ),
				'display'           => 'standalone',
				'background_color'  => $background_color,
				'theme_color'       => $theme_color,
				'icons'             => $icons,
				'screenshots'       => $screenshots,
				'display_override'  => $display_override,
			),
			\JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
		);
		exit;
	}

	/**
	 * Generates a service worker script for a WordPress theme to handle caching and offline functionality.
	 *
	 * @return void Returning a JavaScript code block that defines a service worker for a WordPress theme's Progressive Web App (PWA) functionality.
	 * The service worker handles caching of core assets, offline functionality, installation, activation, and fetching of resources.
	 * It also includes logic to serve offline content when the user is offline and to cache static assets for faster loading.
	 */
	public function service_worker() {
		$server_request_uri = filter_input( \INPUT_SERVER, 'REQUEST_URI', \FILTER_UNSAFE_RAW );
		if ( ! $this->is_pwa_endpoint( (string) $server_request_uri, 'sw.js' ) ) {
			return;
		}

		nocache_headers();
		header( 'Content-Type: application/javascript; charset=utf-8' );
		$theme   = wp_get_theme();
		$version = $theme->get( 'Version' );
		if ( is_child_theme() ) {
			$parent_theme   = wp_get_theme( get_template() );
			$parent_version = $parent_theme->get( 'Version' );
			$version        = $parent_version . '-' . $version;
		}
		$cache_scope = substr( md5( home_url( '/' ) ), 0, 12 );
		?>
		/** === WordPress Theme PWA Service Worker === **/
		const CACHE_PREFIX  = 'pwa-static-fold-<?php echo esc_js( $cache_scope ); ?>-';
		const CACHE_VERSION = 'fold-<?php echo esc_js( $version ); ?>-cache-policy-4';
		const STATIC_CACHE  = `${CACHE_PREFIX}${CACHE_VERSION}`;
		const OFFLINE_URL   = <?php echo wp_json_encode( $this->get_pwa_endpoint_url( 'offline.html' ) ); ?>;
		const OFFLINE_LANG  = <?php echo wp_json_encode( get_bloginfo( 'language' ) ); ?>;
		const OFFLINE_TITLE = <?php echo wp_json_encode( __( 'Offline', 'fold' ) ); ?>;
		const OFFLINE_MESSAGE = <?php echo wp_json_encode( __( 'Please check your internet connection.', 'fold' ) ); ?>;

		/* Files that MUST be available offline */
		const CORE_ASSETS = [
			OFFLINE_URL
			/* '/', */
			/* '/wp-content/themes/your-theme/style.css', */
			/* '/wp-content/themes/your-theme/script.js' */
			// Images or other important files
		]

		/* ================= INSTALL ================= */
		self.addEventListener(
			'install',
			event => {
				event.waitUntil(
					caches.open( STATIC_CACHE )
						.then( cache => cache.addAll( CORE_ASSETS ).catch( () => undefined ) )
						.then( () => self.skipWaiting() )
				);
			}
		);

		/* ================= ACTIVATE ================= */
		self.addEventListener(
			'activate',
			event => {
				event.waitUntil(
					caches.keys().then(
						keys => Promise.all(
							keys
							.filter( key => key.startsWith( CACHE_PREFIX ) && key !== STATIC_CACHE )
							.map( key => caches.delete( key ) )
						)
					).then( () => self.clients.claim() )
				);
			}
		);

		const hasCacheDirective = ( response, directive ) => {
			const cacheControl = response.headers.get( 'Cache-Control' ) || '';
			return new RegExp( '(?:^|,)\\s*' + directive + '\\b', 'i' ).test( cacheControl );
		};

		const canServeStaleResponse = response => {
			return ! [ 'no-cache', 'no-store', 'private', 'must-revalidate', 'proxy-revalidate' ].some(
				directive => hasCacheDirective( response, directive )
			);
		};

		const isCacheResponseFresh = response => {
			if ( hasCacheDirective( response, 'no-cache' ) || hasCacheDirective( response, 'no-store' ) ) {
				return false;
			}

			const dateHeader = Date.parse( response.headers.get( 'Date' ) || '' );
			if ( ! Number.isFinite( dateHeader ) ) {
				return false;
			}

			const ageHeader = response.headers.get( 'Age' );
			const responseAge = null === ageHeader
				? 0
				: ( /^\s*\d+\s*$/.test( ageHeader ) ? Number( ageHeader ) * 1000 : NaN );
			if ( ! Number.isFinite( responseAge ) ) {
				return false;
			}

			const currentAge = Math.max( 0, Date.now() - dateHeader, responseAge );
			const cacheControl = response.headers.get( 'Cache-Control' ) || '';
			const maxAgeMatch = cacheControl.match( /(?:^|,)\s*max-age\s*=\s*"?(\d+)"?/i );
			if ( maxAgeMatch ) {
				const maxAge = Number( maxAgeMatch[1] ) * 1000;
				return maxAge > 0 && currentAge < maxAge;
			}

			const expiresHeader = Date.parse( response.headers.get( 'Expires' ) || '' );
			if ( Number.isFinite( expiresHeader ) ) {
				const freshnessLifetime = expiresHeader - dateHeader;
				return freshnessLifetime > 0 && currentAge < freshnessLifetime;
			}

			return false;
		};

		const escapeHtml = value => String( value ).replace(
			/[&<>"']/g,
			character => {
				const entities = {
					'&': '&amp;',
					'<': '&lt;',
					'>': '&gt;',
					'"': '&quot;',
					"'": '&#039;'
				};
				return entities[character];
			}
		);

		/* ================= FETCH ================= */
		self.addEventListener(
			'fetch',
			event => {
				const req = event.request;
				if (req.method !== 'GET') return;
				/* ---- 1. HTML navigation (SEO SAFE) ---- */
				if (req.mode === 'navigate') {
					event.respondWith(
						fetch( req ).catch(
							() => caches.open( STATIC_CACHE )
								.then( cache => cache.match( OFFLINE_URL ) )
								.catch( () => undefined )
								.then(
									offline_response => offline_response || new Response(
									`<!doctype html><html lang="${escapeHtml( OFFLINE_LANG )}"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><h1>${escapeHtml( OFFLINE_TITLE )}</h1><p>${escapeHtml( OFFLINE_MESSAGE )}</p><script>document.title = ${JSON.stringify( String( OFFLINE_TITLE ) ).replace( /</g, '\\u003c' )};</script></html>`,
									{
										headers: { 'Content-Type': 'text/html; charset=utf-8' },
										status: 503
									}
								)
							)
						)
					);
					return;
				}

				/* ---- 2. Static assets ---- */
				if (
					req.destination === 'style' ||
					req.destination === 'script' ||
					req.destination === 'image' ||
					req.destination === 'font'
				) {
					/* only same-origin */
					if (new URL( req.url ).origin !== self.location.origin) {
						return;
					}

					/* Respect explicit cache bypass modes and authenticated asset requests. */
					if (
						'no-store' === req.cache ||
						'reload' === req.cache ||
						'no-cache' === req.cache ||
						req.headers.has( 'Authorization' )
					) {
						return;
					}
					event.respondWith(
						caches.open( STATIC_CACHE )
							.then( cache => cache.match( req ).then( cached => ( { cache, cached } ) ) )
							.catch( () => ( { cache: null, cached: null } ) )
							.then(
								( { cache, cached } ) => {
									if ( cached && isCacheResponseFresh( cached ) ) {
										return cached;
									}

									return fetch( req ).then(
										response => {
											// Serve stale content only when the cached response permits it.
											if (
												cached &&
												response &&
												response.status >= 500 &&
												response.status < 600 &&
												canServeStaleResponse( cached )
											) {
												return cached;
											}

											if ( cache && response && 200 === response.status ) {
												const cacheControl = response.headers.get( 'Cache-Control' ) || '';
												const vary = response.headers.get( 'Vary' ) || '';
												const hasSensitiveCachePolicy = /(?:^|,)\s*(?:private|no-store|no-cache)\b/i.test( cacheControl );
												const variesByCookie = /(?:^|,)\s*cookie\s*(?:,|$)/i.test( vary );
												const variesByUnsupportedHeader = '*' === vary.trim();

												if ( hasSensitiveCachePolicy || variesByCookie || variesByUnsupportedHeader ) {
													if ( cached ) {
														event.waitUntil( cache.delete( req ).catch( () => false ) );
													}
												} else if (
													! req.headers.has( 'Authorization' ) &&
													isCacheResponseFresh( response )
												) {
													event.waitUntil( cache.put( req, response.clone() ).catch( () => undefined ) );
												}
											}

											return response;
										}
									).catch(
										error => {
											if ( cached && canServeStaleResponse( cached ) ) {
												return cached;
											}
											throw error;
										}
									);
								}
							)
					);
				}//end if
			}
		);

		<?php
		exit;
	}

	/**
	 * Generates an HTML page to display a message when the user accesses a specific URL while offline.
	 *
	 * @return void HTML content for an offline page will be returned.
	 */
	public function offline_page() {
		$server_request_uri = filter_input( \INPUT_SERVER, 'REQUEST_URI', \FILTER_UNSAFE_RAW );
		if ( ! $this->is_pwa_endpoint( (string) $server_request_uri, 'offline.html' ) ) {
			return;
		}

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
		<meta charset="UTF-8">
		<meta name="robots" content="noindex, nofollow">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<style>
			body { font-family: sans-serif; text-align: center; padding: 2rem; }
		</style>
		</head>
		<body>
			<h1><?php echo esc_html__( 'You are offline', 'fold' ); ?></h1>
			<p><?php echo esc_html__( 'Please check your internet connection', 'fold' ); ?></p>
			<?php // The document title is set by script: this standalone page is not a theme template, so it has no title-tag output. ?>
			<script>document.title = <?php echo wp_json_encode( __( 'Offline', 'fold' ), JSON_HEX_TAG | JSON_HEX_AMP ); ?>;</script>
		</body>
		</html>
		<?php
		exit;
	}

	/**
	 * Unregisters this site's service worker and removes its PWA caches when PWA is disabled.
	 *
	 * @return void
	 */
	public function unregister_service_worker() {
		$service_worker_scope = home_url( '/' );
		$service_worker_urls  = array(
			$this->get_pwa_endpoint_url( 'sw.js' ),
			home_url( '/sw.js' ),
		);
		$cache_prefix         = 'pwa-static-fold-' . substr( md5( home_url( '/' ) ), 0, 12 ) . '-';
		?>
		<script>
			if ( 'serviceWorker' in navigator ) {
				navigator.serviceWorker.getRegistrations().then( function ( registrations ) {
					return Promise.all(
						registrations
							.filter( function ( registration ) {
								return registration.scope === <?php echo wp_json_encode( $service_worker_scope ); ?> &&
									[ registration.active, registration.waiting, registration.installing ].some( function ( worker ) {
										return worker && <?php echo wp_json_encode( $service_worker_urls ); ?>.indexOf( worker.scriptURL ) !== -1;
									} );
							} )
							.map( function ( registration ) {
								return registration.unregister();
							} )
					);
				} ).then( function () {
					if ( 'caches' in window ) {
						return caches.keys().then( function ( keys ) {
							return Promise.all(
								keys
									.filter( function ( key ) {
										return key.indexOf( <?php echo wp_json_encode( $cache_prefix ); ?> ) === 0;
									} )
									.map( function ( key ) {
										return caches.delete( key );
									} )
							);
						} );
					}
				} ).catch( function ( error ) {
					console.warn( 'Fold PWA: service worker deactivation failed.', error );
				} );
			}
		</script>
		<?php
	}

	/**
	 * Registers a service worker in PHP to enable offline capabilities.
	 *
	 * @return void
	 */
	public function register_service_worker() {
		?>
		<script>
			if ('serviceWorker' in navigator) {
				navigator.serviceWorker.register(<?php echo wp_json_encode( $this->get_pwa_endpoint_url( 'sw.js' ) ); ?>).catch( function ( error ) {
					console.warn( 'Fold PWA: service worker registration failed.', error );
				} );
			}
		</script>
		<?php
	}

	/**
	 * Generates HTML code for displaying toast notifications prompting users to install an app on Android/Desktop or add to home screen on iOS.
	 *
	 * @return void
	 */
	public function toast() {
		?>
		<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:1060;">
			<!-- Toast Android / Desktop -->
			<div id="pwa-install-toast" class="toast" role="status" aria-live="polite" aria-atomic="true">
				<div class="toast-header">
				<strong class="me-auto">
					<?php echo esc_html__( 'Install App', 'fold' ); ?>
				</strong>
				<button type="button" class="btn-close" data-bs-dismiss="toast"
					aria-label="<?php echo esc_attr__( 'Close', 'fold' ); ?>">
				</button>
				</div>
				<div class="toast-body">
				<?php echo esc_html__( 'For faster access, install the app.', 'fold' ); ?>
					<div class="mt-2 d-flex gap-2">
					<button id="pwa-install-confirm" class="btn btn-primary btn-sm">
						<?php echo esc_html__( 'Install', 'fold' ); ?>
					</button>
					<button id="pwa-install-dismiss" class="btn btn-secondary btn-sm">
						<?php echo esc_html__( 'Later', 'fold' ); ?>
					</button>
					</div>
				</div>
			</div>

			<!-- Toast iOS -->
			<div id="pwa-ios-toast" class="toast" role="status" aria-live="polite" aria-atomic="true">
				<div class="toast-header">
				<strong class="me-auto">
					<?php echo esc_html__( 'Add to Home Screen', 'fold' ); ?>
				</strong>
				<button type="button" class="btn-close" data-bs-dismiss="toast"
					aria-label="<?php echo esc_attr__( 'Close', 'fold' ); ?>">
				</button>
				</div>
				<div class="toast-body">
					<?php
					printf(
						/* translators: 1: iOS share icon, 2: "Add to Home Screen" label */
						esc_html__( 'In Safari, tap %1$s and choose %2$s.', 'fold' ),
						'<span class="ios-share-icon mx-1 align-middle" aria-hidden="true">
							<!-- iOS Share Icon -->
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none"
								stroke="currentColor" stroke-width="2"
								stroke-linecap="round" stroke-linejoin="round"
								style="vertical-align: middle;">
								<path d="M12 3v12"></path>
								<path d="M8 7l4-4 4 4"></path>
								<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
							</svg>
						</span>',
						'<strong>' . esc_html__( 'Add to Home Screen', 'fold' ) . '</strong>'
					);
					?>
					<div class="mt-2 text-end">
						<button id="pwa-ios-dismiss" class="btn btn-secondary btn-sm">
							<?php echo esc_html__( 'OK', 'fold' ); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Enqueues the PWA install script ('fold-pwa-install') with a specific version and additional attributes for a WordPress theme.
	 *
	 * @return void
	 */
	public function wpa_install() {
		$theme_version = wp_get_theme( get_template() )->get( 'Version' );
		$theme_version = is_string( $theme_version ) ? $theme_version : '';
		wp_enqueue_script(
			'fold-pwa-install',
			Asset_Path::template_uri( '/assets/js/pwa-install.js' ),
			array( 'fold-ui' ),
			$theme_version,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
}
