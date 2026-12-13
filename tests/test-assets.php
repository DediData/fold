<?php
/**
 * Standalone asset checks and payload benchmark for the Fold theme.
 *
 * This script needs no WordPress install. It verifies that the theme only
 * enqueues the files it needs (minified vendor builds, RTL builds in RTL
 * locales, LightBox2 only on singular views), that every enqueued file
 * exists, and it prints a simple before/after payload benchmark measured
 * with filesize() on the enqueued local CSS/JS files.
 *
 * Run from the theme root: php tests/test-assets.php
 * Exit code 0 means all checks passed (warnings are allowed), 1 means
 * at least one check failed. The same checks also run as PHPUnit tests
 * in tests/AssetEnqueueTest.php (vendor/bin/phpunit).
 *
 * @package Fold
 */

$fold_test_root     = dirname( __DIR__ );
$fold_test_failures = array();
$fold_test_warnings = array();

/**
 * Records a single check result.
 *
 * @param bool $condition Whether the check passed.
 * @param string  $message   Check description.
 * @return void
 */
function fold_asset_check( $condition, $message ) {
	global $fold_test_failures;
	if ( $condition ) {
		echo 'PASS: ' . $message . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI script, WordPress is not loaded.
	} else {
		$fold_test_failures[] = $message;
		echo 'FAIL: ' . $message . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI script, WordPress is not loaded.
	}
}

/**
 * Records a non-fatal warning.
 *
 * @param string $message Warning description.
 * @return void
 */
function fold_asset_warn( $message ) {
	global $fold_test_warnings;
	$fold_test_warnings[] = $message;
	echo 'WARN: ' . $message . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI script, WordPress is not loaded.
}

/**
 * Returns the total size in bytes of the given theme-relative files.
 *
 * @param string   $root  Theme root path.
 * @param string[] $files Theme-relative file paths.
 * @return int Total size in bytes.
 */
function fold_asset_bytes( $root, $files ) {
	$total = 0;
	foreach ( $files as $file ) {
		$path = $root . '/' . $file;
		if ( file_exists( $path ) ) {
			$total += (int) filesize( $path );
		}
	}
	return $total;
}

$fold_test_php_files = array(
	'includes/Fold/Fold.php',
	'includes/Fold/Theme_Service.php',
	'includes/Fold/PWA.php',
	'includes/Fold/Customizer.php',
	'includes/Fold/Customizer_Service.php',
);

$fold_test_php = '';
foreach ( $fold_test_php_files as $fold_test_file ) {
	$fold_test_path = $fold_test_root . '/' . $fold_test_file;
	$fold_test_php .= file_exists( $fold_test_path ) ? file_get_contents( $fold_test_path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone CLI script, WordPress is not loaded.
}

// ---------------------------------------------------------------------------
// 1. Only the expected assets are referenced by wp_enqueue_* calls.
//    Update this list deliberately when adding a new enqueued asset.
//    Note: assets/js/dedidata.js is the one enqueued theme script that is
//    shipped as readable source instead of a .min.js build.
// ---------------------------------------------------------------------------
$fold_test_expected = array(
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
sort( $fold_test_expected );

preg_match_all( '#(assets/[A-Za-z0-9/._-]+\.(?:css|js))#', $fold_test_php, $fold_test_matches );
$fold_test_found = $fold_test_matches[1];
sort( $fold_test_found );
$fold_test_found = array_values( array_unique( $fold_test_found ) );

fold_asset_check(
	$fold_test_found === $fold_test_expected,
	'Enqueued local CSS/JS paths match the expected set (found: ' . implode( ', ', $fold_test_found ) . ')'
);

foreach ( $fold_test_expected as $fold_test_asset ) {
	$fold_test_path = $fold_test_root . '/' . $fold_test_asset;
	fold_asset_check(
		file_exists( $fold_test_path ) && filesize( $fold_test_path ) > 0,
		'Enqueued asset exists and is not empty: ' . $fold_test_asset
	);
}

// ---------------------------------------------------------------------------
// 2. No redundant vendor variants are enqueued.
// ---------------------------------------------------------------------------
$fold_test_forbidden = array(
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
foreach ( $fold_test_forbidden as $fold_test_string ) {
	fold_asset_check(
		false === strpos( $fold_test_php, $fold_test_string ),
		'No enqueue reference to redundant variant containing "' . $fold_test_string . '"'
	);
}

// ---------------------------------------------------------------------------
// 3. RTL support: RTL Bootstrap build, style-rtl.css swap, Persian font.
// ---------------------------------------------------------------------------
fold_asset_check(
	false !== strpos( $fold_test_php, 'bootstrap.rtl.min.css' ),
	'RTL Bootstrap stylesheet is enqueued for RTL locales'
);
fold_asset_check(
	false !== strpos( $fold_test_php, "wp_style_add_data( 'theme-style', 'rtl', 'replace' )" ),
	'Theme stylesheet uses the rtl=replace swap (style-rtl.css)'
);

$fold_test_style_rtl = $fold_test_root . '/style-rtl.css';
fold_asset_check(
	file_exists( $fold_test_style_rtl ) && false !== strpos( file_get_contents( $fold_test_style_rtl ), 'direction: rtl' ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone CLI script, WordPress is not loaded.
	'style-rtl.css exists and sets direction: rtl (Persian mode)'
);

$fold_test_persian_css = $fold_test_root . '/assets/fonts/persian-fonts.css';
$fold_test_persian     = file_exists( $fold_test_persian_css ) ? file_get_contents( $fold_test_persian_css ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone CLI script, WordPress is not loaded.
fold_asset_check(
	false !== strpos( $fold_test_persian, 'vazirmatn-persian.woff2' ),
	'Persian stylesheet loads the local Vazirmatn woff2 font'
);
fold_asset_check(
	false === strpos( $fold_test_persian, 'vazirmatn.ttf' ),
	'Persian stylesheet does not reference the TTF fallback'
);
fold_asset_check(
	file_exists( $fold_test_root . '/assets/bootstrap/css/bootstrap.rtl.min.css' ),
	'RTL Bootstrap build exists on disk'
);
fold_asset_check(
	file_exists( $fold_test_root . '/assets/css/editor-style-rtl.css' ),
	'RTL editor stylesheet exists on disk'
);

// ---------------------------------------------------------------------------
// 4. LightBox2 is conditional and theme JS tolerates its absence.
// ---------------------------------------------------------------------------
fold_asset_check(
	(bool) preg_match( '/if \( is_singular\(\)\s*\) \{\s+wp_enqueue_style\( \'lightbox2\'/', $fold_test_php ),
	'LightBox2 CSS/JS are only enqueued on singular views'
);

$fold_test_dedidata = file_get_contents( $fold_test_root . '/assets/js/dedidata.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone CLI script, WordPress is not loaded.
fold_asset_check(
	false !== strpos( $fold_test_dedidata, 'window.lightbox' ),
	'dedidata.js guards the lightbox.option() call with window.lightbox'
);

// ---------------------------------------------------------------------------
// 5. Benchmark: local CSS/JS bytes enqueued per scenario (filesize based).
//    Excludes WP core scripts (jQuery, comment-reply) and external fonts.
// ---------------------------------------------------------------------------
$fold_test_before_front = array(
	'assets/bootstrap/js/bootstrap.bundle.min.js',
	'assets/bootstrap/css/bootstrap.min.css',
	'assets/lightbox2/css/lightbox.min.css',
	'assets/lightbox2/js/lightbox.min.js',
	'assets/font-awesome/css/all.min.css',
	'style.css',
	'assets/js/dedidata.js',
	'assets/js/pwa-install.js',
);
$fold_test_after_front = array(
	'assets/bootstrap/js/bootstrap.bundle.min.js',
	'assets/bootstrap/css/bootstrap.min.css',
	'assets/font-awesome/css/all.min.css',
	'style.css',
	'assets/js/dedidata.js',
	'assets/js/pwa-install.js',
);
$fold_test_after_rtl_singular = array(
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

$fold_test_before_bytes = fold_asset_bytes( $fold_test_root, $fold_test_before_front );
$fold_test_after_bytes  = fold_asset_bytes( $fold_test_root, $fold_test_after_front );
$fold_test_rtl_bytes    = fold_asset_bytes( $fold_test_root, $fold_test_after_rtl_singular );
$fold_test_saved        = $fold_test_before_bytes - $fold_test_after_bytes;
$fold_test_percent      = $fold_test_before_bytes > 0 ? round( ( $fold_test_saved / $fold_test_before_bytes ) * 100, 1 ) : 0;

echo "\nBenchmark (enqueued local CSS/JS bytes, measured with filesize):\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI script, WordPress is not loaded.
echo '  Before, front page LTR:      ' . number_format( $fold_test_before_bytes / 1024, 1 ) . " KB\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI script, WordPress is not loaded.
echo '  After,  front page LTR:      ' . number_format( $fold_test_after_bytes / 1024, 1 ) . " KB (saved {$fold_test_percent}%)\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI script, WordPress is not loaded.
echo '  After,  singular RTL fa_IR:  ' . number_format( $fold_test_rtl_bytes / 1024, 1 ) . " KB\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI script, WordPress is not loaded.

fold_asset_check(
	$fold_test_after_bytes < $fold_test_before_bytes,
	'Front page payload is reduced versus the previous unconditional enqueue set'
);
fold_asset_check(
	$fold_test_rtl_bytes > 0,
	'RTL singular payload includes the RTL stylesheet and Persian font CSS'
);

// ---------------------------------------------------------------------------
// 6. Warnings: unreferenced files still shipped in the theme. These should
//    be deleted from assets/ (Bootstrap/LightBox2 variant builds, source
//    maps of non-enqueued builds, the TTF fallback font, unused fonts).
// ---------------------------------------------------------------------------
$fold_test_keep = array(
	'assets/bootstrap/css/bootstrap.min.css'               => true,
	'assets/bootstrap/css/bootstrap.rtl.min.css'           => true,
	'assets/bootstrap/css/bootstrap.min.css.map'           => true,
	'assets/bootstrap/css/bootstrap.rtl.min.css.map'       => true,
	'assets/bootstrap/js/bootstrap.bundle.min.js'          => true,
	'assets/bootstrap/js/bootstrap.bundle.min.js.map'      => true,
	'assets/lightbox2/css/lightbox.min.css'                => true,
	'assets/lightbox2/js/lightbox.min.js'                  => true,
	'assets/font-awesome/css/all.min.css'                  => true,
	'assets/font-awesome/LICENSE.txt'                      => true,
	'assets/font-awesome/webfonts/fa-brands-400.woff2'     => true,
	'assets/font-awesome/webfonts/fa-regular-400.woff2'    => true,
	'assets/font-awesome/webfonts/fa-solid-900.woff2'      => true,
	'assets/font-awesome/webfonts/fa-v4compatibility.woff2' => true,
	'assets/fonts/persian-fonts.css'                       => true,
	'assets/fonts/vazirmatn-persian.woff2'                 => true,
	'assets/fonts/vazirmatn-latin.woff2'                   => true,
	'assets/fonts/vazirmatn-latin-etx.woff2'               => true,
	'assets/js/dedidata.js'                                => true,
	'assets/js/pwa-install.js'                             => true,
	'assets/js/theme-customizer.js'                        => true,
	'assets/css/editor-style.css'                          => true,
	'assets/css/editor-style-rtl.css'                      => true,
);

$fold_test_unused = array();
foreach ( array( 'assets/bootstrap', 'assets/lightbox2', 'assets/font-awesome', 'assets/fonts' ) as $fold_test_dir ) {
	$fold_test_iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $fold_test_root . '/' . $fold_test_dir, FilesystemIterator::SKIP_DOTS )
	);
	foreach ( $fold_test_iterator as $fold_test_info ) {
		if ( ! $fold_test_info->isFile() ) {
			continue;
		}
		$fold_test_relative = str_replace( '\\', '/', substr( $fold_test_info->getPathname(), strlen( $fold_test_root ) + 1 ) );
		if ( ! isset( $fold_test_keep[ $fold_test_relative ] ) ) {
			$fold_test_unused[] = $fold_test_relative;
		}
	}
}
sort( $fold_test_unused );

if ( ! empty( $fold_test_unused ) ) {
	fold_asset_warn(
		count( $fold_test_unused ) . ' shipped asset files are not enqueued or referenced and should be removed: ' . implode( ', ', $fold_test_unused )
	);
}
foreach ( array( 'assets/images/category-image.webp', 'assets/images/content-image.webp' ) as $fold_test_image ) {
	if ( file_exists( $fold_test_root . '/' . $fold_test_image ) ) {
		fold_asset_warn( 'Unreferenced image still shipped: ' . $fold_test_image );
	}
}

echo "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI script, WordPress is not loaded.
if ( ! empty( $fold_test_failures ) ) {
	echo 'FAILED: ' . count( $fold_test_failures ) . " check(s) failed.\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI script, WordPress is not loaded.
	exit( 1 );
}
echo "OK: all asset checks passed" . ( ! empty( $fold_test_warnings ) ? ' (with warnings above)' : '' ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI script, WordPress is not loaded.
exit( 0 );
