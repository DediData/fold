<?php
/**
 * PWA loader: loads the PWA only on front-end requests of sites that enable it (ADR-0072).
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class PWA_Loader
 */
final class PWA_Loader {

	/**
	 * Registers the PWA for this request.
	 *
	 * Enabled (Customizer "Enable PWA", default on): the PWA class and its hooks are loaded on front-end requests.
	 * Disabled: the PWA class is not loaded; only the clean-up script that removes a service worker installed
	 * earlier is printed. Administration requests load neither.
	 *
	 * @return void
	 */
	public static function register(): void {
		if ( is_admin() ) {
			return;
		}
		if ( true !== get_theme_mod( 'enable_pwa', true ) ) {
			add_action( 'wp_footer', array( self::class, 'unregister_service_worker' ), 10, 0 );
			return;
		}
		PWA::get_instance();
	}

	/**
	 * Builds a PWA endpoint URL that also works without server-side pretty-permalink rewrites.
	 *
	 * @param string $endpoint PWA endpoint filename.
	 * @return string Endpoint URL.
	 */
	public static function endpoint_url( string $endpoint ): string {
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
	 * Unregisters this site's service worker and removes its PWA caches when PWA is disabled.
	 *
	 * @return void
	 */
	public static function unregister_service_worker(): void {
		$service_worker_scope = home_url( '/' );
		$service_worker_urls  = array(
			self::endpoint_url( 'sw.js' ),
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
}
