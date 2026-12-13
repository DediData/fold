<?php
/**
 * WordPress Coding Standards tests for the Fold theme.
 *
 * The theme is checked with PHP_CodeSniffer and the WordPress Coding
 * Standards (wp-coding-standards/wpcs), configured in phpcs.xml.dist.
 * These tests verify that configuration exists, that composer.json
 * declares the coding-standards packages, that the theme PHP
 * files contain none of the known violations fixed for this check
 * (unescaped output, reversed visibility/static modifier order and
 * malformed phpcs ignore annotations), and - when PHP_CodeSniffer is
 * installed - that it reports 0 errors.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for the WordPress Coding Standards configuration.
 */
final class CodingStandardsTest extends \PHPUnit\Framework\TestCase {

	/**
	 * Returns the theme root directory.
	 *
	 * @return string Theme root path.
	 */
	private function theme_root(): string {
		return dirname( __DIR__ );
	}

	/**
	 * Returns all theme PHP files (excluding vendor/).
	 *
	 * @param bool $include_tests Whether to include the tests directory.
	 * @return array<string> Theme-relative PHP file paths.
	 */
	private function theme_php_files( bool $include_tests = true ): array {
		$root  = $this->theme_root();
		$files = array();
		$dirs  = array( $root, $root . '/includes', $root . '/template-parts', $root . '/tests' );
		if ( ! $include_tests ) {
			$dirs = array( $root, $root . '/includes', $root . '/template-parts' );
		}
		foreach ( $dirs as $dir ) {
			$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) );
			foreach ( $iterator as $file_info ) {
				if ( 'php' !== $file_info->getExtension() ) {
					continue;
				}
				$pathname = $file_info->getPathname();
				if ( false !== strpos( $pathname, '/vendor/' ) ) {
					continue;
				}
				if ( ! $include_tests && false !== strpos( $pathname, '/tests/' ) ) {
					continue;
				}
				$files[] = str_replace( $root . '/', '', $pathname );
			}
		}
		$files = array_values( array_unique( $files ) );
		sort( $files );
		return $files;
	}

	/**
	 * phpcs.xml.dist must exist, reference the WordPress standard, set
	 * the fold text domain and exclude the vendor directory.
	 *
	 * @return void
	 */
	public function test_phpcs_ruleset_references_wordpress_standard(): void {
		$ruleset = $this->theme_root() . '/phpcs.xml.dist';
		$this->assertFileExists( $ruleset );
		$contents = (string) file_get_contents( $ruleset ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertStringContainsString( '<rule ref="WordPress"', $contents );
		$this->assertStringContainsString( '<element value="fold"/>', $contents );
		$this->assertStringContainsString( '*/vendor/*', $contents );
	}

	/**
	 * composer.json must declare PHP_CodeSniffer, WordPress Coding
	 * Standards and the installer plugin (as dev dependencies or
	 * suggested packages, so that `composer install` from the committed
	 * composer.lock keeps working), and expose a phpcs script.
	 *
	 * @return void
	 */
	public function test_composer_declares_coding_standards_dependencies(): void {
		$composer_file = $this->theme_root() . '/composer.json';
		$this->assertFileExists( $composer_file );
		$decoded = json_decode( (string) file_get_contents( $composer_file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertIsArray( $decoded );
		$require_dev = isset( $decoded['require-dev'] ) && is_array( $decoded['require-dev'] ) ? $decoded['require-dev'] : array();
		$suggest     = isset( $decoded['suggest'] ) && is_array( $decoded['suggest'] ) ? $decoded['suggest'] : array();
		$declared    = array_merge( $suggest, $require_dev );
		$this->assertArrayHasKey( 'squizlabs/php_codesniffer', $declared );
		$this->assertArrayHasKey( 'wp-coding-standards/wpcs', $declared );
		$this->assertArrayHasKey( 'dealerdirect/phpcodesniffer-composer-installer', $declared );
		$scripts = isset( $decoded['scripts'] ) && is_array( $decoded['scripts'] ) ? $decoded['scripts'] : array();
		$this->assertArrayHasKey( 'phpcs', $scripts );
	}

	/**
	 * Theme PHP files must not contain the violations fixed for the
	 * WordPress Coding Standards check: unescaped output, reversed
	 * static/public modifier order, or malformed ignore annotations.
	 *
	 * @return void
	 */
	public function test_theme_files_have_no_known_standards_violations(): void {
		$forbidden = array(
			'echo get_search_query();',
			'echo get_the_author();',
			'static public function',
		);
		$root      = $this->theme_root();
		foreach ( $this->theme_php_files( false ) as $relative_file ) {
			$source = (string) file_get_contents( $root . '/' . $relative_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
			foreach ( $forbidden as $needle ) {
				$this->assertStringNotContainsString( $needle, $source, $relative_file . ' must not contain "' . $needle . '"' );
			}
			$this->assertSame( 0, preg_match( '#//phpcs:ignore#', $source ), $relative_file . ' must use "// phpcs:ignore" with a space after //' );
		}
	}

	/**
	 * When PHP_CodeSniffer is installed (vendor/bin/phpcs exists after
	 * `composer install`), it must report 0 errors for the WordPress
	 * standard on all theme PHP files. Warnings are not counted here:
	 * the acceptance criterion for this check is 0 errors.
	 *
	 * @return void
	 */
	public function test_phpcs_reports_no_errors_when_available(): void {
		$root  = $this->theme_root();
		$phpcs = $root . '/vendor/bin/phpcs';
		if ( ! file_exists( $phpcs ) ) {
			$this->markTestSkipped( 'PHP_CodeSniffer is not installed; run composer install first.' );
		}
		if ( ! function_exists( 'exec' ) ) {
			$this->markTestSkipped( 'exec() is not available in this PHP environment.' );
		}
		$files   = $this->theme_php_files( true );
		$paths   = array();
		foreach ( $files as $file ) {
			$paths[] = $root . '/' . $file;
		}
		$command = escapeshellarg( PHP_BINARY !== '' ? PHP_BINARY : 'php' ) . ' ' . escapeshellarg( $phpcs )
			. ' --standard=WordPress --extensions=php --warning-severity=0 --no-colors ' . implode( ' ', array_map( 'escapeshellarg', $paths ) );
		$output  = array();
		$exit    = 0;
		exec( $command . ' 2>&1', $output, $exit ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Running PHP_CodeSniffer from the test suite.
		$this->assertSame( 0, $exit, 'phpcs --standard=WordPress must return 0 errors. Output: ' . implode( "\n", $output ) );
	}
}
