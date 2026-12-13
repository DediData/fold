<?php
/**
 * Tests for the Fold\PWA service (includes/Fold/PWA.php).
 *
 * The constructor hook registration and the footer/head output are
 * tested in-process against the stubs. The manifest, service worker
 * and offline page endpoints call exit() after responding, so their
 * matching-URI paths run in a subprocess through
 * tests/pwa-endpoint-fixture.php; their early-return paths are tested
 * in-process.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for the PWA class.
 */
final class PWATest extends FoldTestCase {

	/**
	 * The constructor bails out in the admin without registering hooks.
	 *
	 * @return void
	 */
	public function test_constructor_bails_in_admin(): void {
		$GLOBALS['fold_stub_is_admin']     = true;
		$GLOBALS['fold_stub_theme_mods']   = array( 'enable_pwa' => true );
		$before                            = $this->hook_count();
		new \Fold\PWA();
		$this->assertSame( array(), $this->hook_tags_since( $before ) );
	}

	/**
	 * The constructor bails out unless the enable_pwa theme mod is
	 * exactly boolean true (its stored default is the string 'true').
	 *
	 * @return void
	 */
	public function test_constructor_bails_when_pwa_not_enabled(): void {
		$GLOBALS['fold_stub_is_admin']   = false;
		$GLOBALS['fold_stub_theme_mods'] = array();
		$before                          = $this->hook_count();
		new \Fold\PWA();
		$this->assertSame( array(), $this->hook_tags_since( $before ), 'Default string value does not enable PWA' );

		$GLOBALS['fold_stub_theme_mods'] = array( 'enable_pwa' => false );
		$before                          = $this->hook_count();
		new \Fold\PWA();
		$this->assertSame( array(), $this->hook_tags_since( $before ) );
	}

	/**
	 * With PWA enabled on the frontend the constructor registers the
	 * endpoint, footer, enqueue and manifest-link hooks.
	 *
	 * @return void
	 */
	public function test_constructor_registers_hooks_when_enabled(): void {
		$GLOBALS['fold_stub_is_admin']   = false;
		$GLOBALS['fold_stub_theme_mods'] = array( 'enable_pwa' => true );
		$before                          = $this->hook_count();
		$pwa                             = new \Fold\PWA();
		$tags                            = $this->hook_tags_since( $before );
		$this->assertSame(
			array( 'wp_loaded', 'wp_loaded', 'wp_loaded', 'wp_footer', 'wp_footer', 'wp_enqueue_scripts', 'wp_head' ),
			$tags
		);

		$wp_head_callbacks = $this->hook_callbacks_since( $before, 'wp_head' );
		$this->assertCount( 1, $wp_head_callbacks );
		$output = $this->capture_output(
			function () use ( $wp_head_callbacks ) {
				call_user_func( $wp_head_callbacks[0] );
			}
		);
		$this->assertStringContainsString( '<link rel="manifest" href="https://example.test/manifest.json">', $output );

		$loaded_methods = array();
		foreach ( $this->hook_callbacks_since( $before, 'wp_loaded' ) as $callback ) {
			$loaded_methods[] = is_array( $callback ) && isset( $callback[1] ) ? $callback[1] : '';
		}
		$this->assertSame( array( 'manifest', 'service_worker', 'offline_page' ), $loaded_methods );
		$this->assertSame( $pwa, $this->hook_callbacks_since( $before, 'wp_footer' )[0][0] );
	}

	/**
	 * Returns the callbacks recorded for a hook tag since a snapshot.
	 *
	 * @param int    $offset Snapshot offset from hook_count().
	 * @param string $tag    Hook name.
	 * @return array<int, mixed> Recorded callbacks.
	 */
	private function hook_callbacks_since( int $offset, string $tag ): array {
		$callbacks = array();
		$hooks     = array_slice( (array) ( $GLOBALS['fold_stub_hooks'] ?? array() ), $offset );
		foreach ( $hooks as $hook ) {
			if ( $tag === $hook[0] ) {
				$callbacks[] = $hook[1];
			}
		}
		return $callbacks;
	}

	/**
	 * register_service_worker() prints the registration script.
	 *
	 * @return void
	 */
	public function test_register_service_worker_output(): void {
		$pwa    = $this->make_pwa();
		$output = $this->capture_output(
			function () use ( $pwa ) {
				$pwa->register_service_worker();
			}
		);
		$this->assertStringContainsString( "navigator.serviceWorker.register('/sw.js')", $output );
		$this->assertStringContainsString( 'serviceWorker', $output );
	}

	/**
	 * toast() prints both the install toast and the iOS instructions.
	 *
	 * @return void
	 */
	public function test_toast_output(): void {
		$pwa    = $this->make_pwa();
		$output = $this->capture_output(
			function () use ( $pwa ) {
				$pwa->toast();
			}
		);
		$this->assertStringContainsString( 'id="pwa-install-toast"', $output );
		$this->assertStringContainsString( 'id="pwa-ios-toast"', $output );
		$this->assertStringContainsString( 'Install App', $output );
		$this->assertStringContainsString( 'id="pwa-install-confirm"', $output );
		$this->assertStringContainsString( 'id="pwa-install-dismiss"', $output );
		$this->assertStringContainsString( 'Add to Home Screen', $output );
		$this->assertStringContainsString( 'id="pwa-ios-dismiss"', $output );
	}

	/**
	 * wpa_install() enqueues the pwa-install script with the theme
	 * version in the footer.
	 *
	 * @return void
	 */
	public function test_wpa_install_enqueues_script(): void {
		$pwa = $this->make_pwa();
		$pwa->wpa_install();
		$scripts = $GLOBALS['fold_stub_enqueued_scripts'];
		$this->assertArrayHasKey( 'pwa-install', $scripts );
		$this->assertStringEndsWith( '/assets/js/pwa-install.js', $scripts['pwa-install']['src'] );
		$this->assertSame( array( 'bootstrap' ), $scripts['pwa-install']['deps'] );
		$this->assertSame( '1.2.3', $scripts['pwa-install']['ver'] );
		$this->assertTrue( $scripts['pwa-install']['args']['in_footer'] );
	}

	/**
	 * The endpoint methods return quietly for non-matching request
	 * URIs (and when no request URI is available at all).
	 *
	 * @return void
	 */
	public function test_endpoints_return_for_non_matching_uris(): void {
		$pwa = $this->make_pwa();

		$_SERVER['REQUEST_URI'] = '/some-other-page';
		$this->assertSame( '', $this->capture_output( function () use ( $pwa ) { $pwa->manifest(); } ) );
		$this->assertSame( '', $this->capture_output( function () use ( $pwa ) { $pwa->service_worker(); } ) );
		$this->assertSame( '', $this->capture_output( function () use ( $pwa ) { $pwa->offline_page(); } ) );

		unset( $_SERVER['REQUEST_URI'] );
		$this->assertSame( '', $this->capture_output( function () use ( $pwa ) { $pwa->manifest(); } ) );
	}

	/**
	 * manifest() serves the JSON manifest with the default icon when
	 * the site has no suitable site icon (subprocess: exit()).
	 *
	 * @return void
	 */
	public function test_manifest_endpoint_outputs_json_with_default_icon(): void {
		list( $exit, $output ) = $this->run_pwa_fixture( 'manifest', '/manifest.json' );
		$this->assertSame( 0, $exit, 'Fixture output: ' . $output );
		list( $body, $headers ) = $this->split_fixture_output( $output );

		$this->assertContains( 'Content-Type: application/manifest+json; charset=utf-8', $headers );
		$manifest = json_decode( $body, true );
		$this->assertIsArray( $manifest, 'Manifest body is JSON: ' . $body );
		$this->assertSame( 'https://example.test/', $manifest['id'] );
		$this->assertSame( 'Fold Test Site', $manifest['name'] );
		$this->assertSame( 'Fold Test Si', $manifest['short_name'] );
		$this->assertSame( '/', $manifest['start_url'] );
		$this->assertSame( 'standalone', $manifest['display'] );
		$this->assertSame( '#ffffff', $manifest['background_color'] );
		$this->assertSame( '#0a84ff', $manifest['theme_color'] );
		$this->assertCount( 1, $manifest['icons'] );
		$this->assertStringEndsWith( '/assets/images/app.png', $manifest['icons'][0]['src'] );
		$this->assertSame( '512x512', $manifest['icons'][0]['sizes'] );
		$this->assertSame( 'image/png', $manifest['icons'][0]['type'] );
		$this->assertCount( 2, $manifest['screenshots'] );
		$this->assertSame( 'wide', $manifest['screenshots'][0]['form_factor'] );
		$this->assertSame( 'web+myapp', $manifest['protocol_handlers'][0]['protocol'] );
		$this->assertContains( 'fullscreen', $manifest['display_override'] );
		$this->assertContains( 'standalone', $manifest['display_override'] );
	}

	/**
	 * manifest() uses the site icon (full size and sizes of at least
	 * 144px) when one is configured (subprocess: exit()).
	 *
	 * @return void
	 */
	public function test_manifest_endpoint_uses_site_icon_when_available(): void {
		list( $exit, $output ) = $this->run_pwa_fixture( 'manifest', '/manifest.json', 'with-icon' );
		$this->assertSame( 0, $exit, 'Fixture output: ' . $output );
		list( $body ) = $this->split_fixture_output( $output );

		$manifest = json_decode( $body, true );
		$this->assertIsArray( $manifest, 'Manifest body is JSON: ' . $body );
		$this->assertCount( 2, $manifest['icons'], 'Full size plus the 192px size; the 54px thumbnail is skipped' );
		$this->assertStringEndsWith( '/uploads/icon.png', $manifest['icons'][0]['src'] );
		$this->assertSame( '512x512', $manifest['icons'][0]['sizes'] );
		$this->assertSame( 'image/png', $manifest['icons'][0]['type'] );
		$this->assertStringEndsWith( '/uploads/icon-medium.png', $manifest['icons'][1]['src'] );
		$this->assertSame( '192x192', $manifest['icons'][1]['sizes'] );
	}

	/**
	 * service_worker() serves the JavaScript service worker with the
	 * theme-versioned cache name (subprocess: exit()).
	 *
	 * @return void
	 */
	public function test_service_worker_endpoint_outputs_javascript(): void {
		list( $exit, $output ) = $this->run_pwa_fixture( 'service_worker', '/sw.js' );
		$this->assertSame( 0, $exit, 'Fixture output: ' . $output );
		list( $body, $headers ) = $this->split_fixture_output( $output );

		$this->assertContains( 'Content-Type: application/javascript; charset=utf-8', $headers );
		$this->assertStringContainsString( "const CACHE_VERSION = 'fold-1.2.3';", $body );
		$this->assertStringContainsString( "const OFFLINE_URL   = '/offline.html';", $body );
		$this->assertStringContainsString( "addEventListener(\n\t\t\t'install'", str_replace( "\r\n", "\n", $body ) );
		$this->assertStringContainsString( "'activate'", $body );
		$this->assertStringContainsString( "'fetch'", $body );
		$this->assertStringContainsString( 'caches.open( STATIC_CACHE )', $body );
		$this->assertStringNotContainsString( '__FOLD_DONE__', $body, 'Endpoint exits after responding' );
	}

	/**
	 * offline_page() serves the offline HTML page for the current
	 * locale (subprocess: exit()).
	 *
	 * @return void
	 */
	public function test_offline_page_endpoint_outputs_html(): void {
		list( $exit, $output ) = $this->run_pwa_fixture( 'offline_page', '/offline.html' );
		$this->assertSame( 0, $exit, 'Fixture output: ' . $output );
		list( $body, $headers ) = $this->split_fixture_output( $output );

		$this->assertContains( 'Content-Type: text/html; charset=utf-8', $headers );
		$this->assertStringContainsString( '<!DOCTYPE html>', $body );
		$this->assertStringContainsString( '<html lang="en_US">', $body );
		$this->assertStringContainsString( '<meta name="robots" content="noindex, nofollow">', $body );
		$this->assertStringContainsString( '<link rel="canonical" href="https://example.test/">', $body );
		$this->assertStringContainsString( '<title>Offline</title>', $body );
		$this->assertStringContainsString( 'You are offline', $body );
		$this->assertStringContainsString( 'Please check your internet connection', $body );
	}

	/**
	 * Builds a PWA instance without running the hook-registering
	 * constructor.
	 *
	 * @return \Fold\PWA PWA instance.
	 */
	private function make_pwa(): \Fold\PWA {
		$reflection = new \ReflectionClass( 'Fold\\PWA' );
		$instance   = $reflection->newInstanceWithoutConstructor();
		$this->assertInstanceOf( 'Fold\\PWA', $instance );
		return $instance;
	}

	/**
	 * Splits fixture output into the response body and the headers
	 * recorded by the Fold\header() stub.
	 *
	 * @param string $output Combined fixture output.
	 * @return array<int, mixed> Array of (body, headers list).
	 */
	private function split_fixture_output( string $output ): array {
		$parts   = explode( "\n__FOLD_HEADERS__", $output, 2 );
		$body    = $parts[0];
		$headers = array();
		if ( isset( $parts[1] ) ) {
			$decoded = json_decode( trim( $parts[1] ), true );
			$headers = is_array( $decoded ) ? $decoded : array();
		}
		return array( $body, $headers );
	}
}
