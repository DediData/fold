<?php
/**
 * Subprocess fixture for the PWA endpoint tests.
 *
 * The manifest(), service_worker() and offline_page() methods exit()
 * after responding, so PWATest runs this script in a subprocess:
 * php tests/pwa-endpoint-fixture.php <method> <request-uri> [mode]
 *
 * The recorded Fold\header() calls are printed in a shutdown handler
 * (which still runs on exit()) after a __FOLD_HEADERS__ marker, so the
 * test can assert the Content-Type as well as the response body.
 *
 * Not a PHPUnit test file; run through PWATest::run_pwa_fixture().
 *
 * @package Fold
 */

require __DIR__ . '/bootstrap.php';

$fold_fixture_method = isset( $argv[1] ) ? (string) $argv[1] : '';
$fold_fixture_uri    = isset( $argv[2] ) ? (string) $argv[2] : '/';
$fold_fixture_mode   = isset( $argv[3] ) ? (string) $argv[3] : '';

$_SERVER['REQUEST_URI'] = $fold_fixture_uri;

if ( 'with-icon' === $fold_fixture_mode ) {
	$GLOBALS['fold_stub_options']['site_icon'] = '7';
	$GLOBALS['fold_stub_attachment_meta']      = array(
		'width'  => 512,
		'height' => 512,
		'sizes'  => array(
			'medium'    => array(
				'width'  => 192,
				'height' => 192,
			),
			'thumbnail' => array(
				'width'  => 54,
				'height' => 54,
			),
		),
	);
}

register_shutdown_function(
	function () {
		echo "\n__FOLD_HEADERS__" . json_encode( (array) ( $GLOBALS['fold_stub_headers'] ?? array() ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixture prints recorded test headers.
	}
);

$fold_fixture_reflection = new ReflectionClass( 'Fold\\PWA' );
$fold_fixture_pwa        = $fold_fixture_reflection->newInstanceWithoutConstructor();
if ( in_array( $fold_fixture_method, array( 'manifest', 'service_worker', 'offline_page' ), true ) ) {
	$fold_fixture_pwa->$fold_fixture_method();
}
echo "\n__FOLD_DONE__\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixture completion marker for PWATest.
