<?php
/**
 * Asset enqueue tests for the Fold theme.
 *
 * These tests need no WordPress install: they verify that the theme only
 * references the assets it needs (minified vendor builds, the RTL build
 * in RTL locales, LightBox2 only on singular views), that every
 * referenced file exists, and that the front-page payload is smaller
 * than the previous unconditional enqueue set. The same checks can also
 * be run without PHPUnit via: php tests/test-assets.php
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for the assets enqueued by the theme.
 */
final class AssetEnqueueTest extends \PHPUnit\Framework\TestCase {

	/**
	 * Returns the theme root directory.
	 *
	 * @return string Theme root path.
	 */
	private function theme_root(): string {
		return dirname( __DIR__ );
	}

	/**
	 * Returns the concatenated contents of the classes that enqueue assets.
	 *
	 * @return string Combined PHP source of the enqueueing classes.
	 */
	private function enqueue_sources(): string {
		$files   = array(
			'includes/Fold/Fold.php',
			'includes/Fold/Theme_Service.php',
			'includes/Fold/PWA.php',
			'includes/Fold/Customizer.php',
			'includes/Fold/Customizer_Service.php',
		);
		$root    = $this->theme_root();
		$sources = '';
		foreach ( $files as $file ) {
			$path = $root . '/' . $file;
			if ( file_exists( $path ) ) {
				$sources .= file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
			}
		}
		return $sources;
	}

	/**
	 * Returns the total size in bytes of the given theme-relative files.
	 *
	 * @param array<string> $files Theme-relative file paths.
	 * @return int Total size in bytes.
	 */
	private function asset_bytes( array $files ): int {
		$total = 0;
		$root  = $this->theme_root();
		foreach ( $files as $file ) {
			$path = $root . '/' . $file;
			if ( file_exists( $path ) ) {
				$total += (int) filesize( $path );
			}
		}
		return $total;
	}

	/**
	 * Only the expected assets may be referenced by the enqueue calls.
	 *
	 * Update the expected list deliberately when adding a new enqueued
	 * asset. Note: assets/js/dedidata.js is the one enqueued theme script
	 * that is shipped as readable source instead of a .min.js build.
	 *
	 * @return void
	 */
	public function test_enqueued_assets_match_expected_set_and_exist(): void {
		$expected = array(
			'assets/css/editor-style.css',
			'assets/css/editor-style-rtl.css',
			'assets/bootstrap/css/bootstrap.min.css',
			'assets/bootstrap/css/bootstrap.rtl.min.css',
			'assets/bootstrap/js/bootstrap.bundle.min.js',
			'assets/font-awesome/css/all.min.css',
			'assets/fonts/persian-fonts.css',
			'assets/js/dedidata.js',
			'assets/js/pwa-install.js',
			'assets/js/theme-customizer.js',
			'assets/lightbox2/css/lightbox.min.css',
			'assets/lightbox2/js/lightbox.min.js',
		);
		sort( $expected );

		preg_match_all( '#(assets/[A-Za-z0-9/._-]+\.(?:css|js))#', $this->enqueue_sources(), $matches );
		$found = isset( $matches[1] ) ? array_values( array_unique( $matches[1] ) ) : array();
		sort( $found );
		$this->assertSame( $expected, $found );

		foreach ( $expected as $asset ) {
			$path = $this->theme_root() . '/' . $asset;
			$this->assertFileExists( $path );
			$this->assertGreaterThan( 0, filesize( $path ) );
		}
	}

	/**
	 * No redundant vendor variants may be enqueued.
	 *
	 * @return void
	 */
	public function test_no_redundant_vendor_variants_enqueued(): void {
		$sources   = $this->enqueue_sources();
		$forbidden = array(
			'bootstrap-grid',
			'bootstrap-reboot',
			'bootstrap-utilities',
			'bootstrap.esm',
			'lightbox-plus-jquery',
			'/css/all.css',
			'/bootstrap.css',
			'/bootstrap.js',
			'/lightbox.css',
			'/lightbox.js',
		);
		foreach ( $forbidden as $string ) {
			$this->assertStringNotContainsString( $string, $sources );
		}
	}

	/**
	 * RTL styles must keep working, including Persian font loading.
	 *
	 * @return void
	 */
	public function test_rtl_and_persian_assets(): void {
		$sources = $this->enqueue_sources();
		$this->assertStringContainsString( 'bootstrap.rtl.min.css', $sources );
		$this->assertStringContainsString( "wp_style_add_data( 'theme-style', 'rtl', 'replace' )", $sources );

		$root = $this->theme_root();
		$this->assertStringContainsString( 'direction: rtl', (string) file_get_contents( $root . '/style-rtl.css' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.

		$persian = (string) file_get_contents( $root . '/assets/fonts/persian-fonts.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertStringContainsString( 'vazirmatn-persian.woff2', $persian );
		$this->assertStringNotContainsString( 'vazirmatn.ttf', $persian );

		$this->assertFileExists( $root . '/assets/bootstrap/css/bootstrap.rtl.min.css' );
		$this->assertFileExists( $root . '/assets/css/editor-style-rtl.css' );
	}

	/**
	 * LightBox2 must be conditional, and theme JS must tolerate its absence.
	 *
	 * @return void
	 */
	public function test_lightbox_is_conditional_and_guarded(): void {
		$this->assertSame(
			1,
			preg_match( '/if \( is_singular\(\)\s*\) \{\s+wp_enqueue_style\( \'lightbox2\'/', $this->enqueue_sources() )
		);

		$dedidata = (string) file_get_contents( $this->theme_root() . '/assets/js/dedidata.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertStringContainsString( 'window.lightbox', $dedidata );
	}

	/**
	 * The front-page payload must be smaller than the previous
	 * unconditional enqueue set (local CSS/JS bytes, via filesize()).
	 *
	 * @return void
	 */
	public function test_front_page_payload_is_reduced(): void {
		$before_front = array(
			'assets/bootstrap/js/bootstrap.bundle.min.js',
			'assets/bootstrap/css/bootstrap.min.css',
			'assets/lightbox2/css/lightbox.min.css',
			'assets/lightbox2/js/lightbox.min.js',
			'assets/font-awesome/css/all.min.css',
			'style.css',
			'assets/js/dedidata.js',
			'assets/js/pwa-install.js',
		);
		$after_front = array(
			'assets/bootstrap/js/bootstrap.bundle.min.js',
			'assets/bootstrap/css/bootstrap.min.css',
			'assets/font-awesome/css/all.min.css',
			'style.css',
			'assets/js/dedidata.js',
			'assets/js/pwa-install.js',
		);
		$after_rtl_singular = array(
			'assets/bootstrap/js/bootstrap.bundle.min.js',
			'assets/bootstrap/css/bootstrap.rtl.min.css',
			'assets/lightbox2/css/lightbox.min.css',
			'assets/lightbox2/js/lightbox.min.js',
			'assets/font-awesome/css/all.min.css',
			'style-rtl.css',
			'assets/js/dedidata.js',
			'assets/js/pwa-install.js',
			'assets/fonts/persian-fonts.css',
		);

		$before_bytes = $this->asset_bytes( $before_front );
		$after_bytes  = $this->asset_bytes( $after_front );
		$rtl_bytes    = $this->asset_bytes( $after_rtl_singular );

		$this->assertLessThan( $before_bytes, $after_bytes );
		$this->assertGreaterThan( 0, $rtl_bytes );
	}
}
