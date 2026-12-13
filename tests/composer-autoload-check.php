<?php
/**
 * Standalone check for composer.json PSR-4 autoloading.
 *
 * Run after `composer install`:
 *
 *     php tests/composer-autoload-check.php
 *
 * Exits with code 0 when every check passes, 1 otherwise.
 *
 * @package Fold
 */

$root_dir  = dirname( __DIR__ );
$failures  = array();
$check     = static function ( $condition, $message ) use ( &$failures ) {
	if ( $condition ) {
		echo "PASS: {$message}\n";
	} else {
		echo "FAIL: {$message}\n";
		$failures[] = $message;
	}
};
$composer_file = $root_dir . '/composer.json';
$check( file_exists( $composer_file ), 'composer.json exists in the theme root' );

$config = array();
if ( file_exists( $composer_file ) ) {
	$contents = file_get_contents( $composer_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone CLI check, WordPress is not loaded.
	$decoded  = json_decode( $contents, true );
	if ( is_array( $decoded ) ) {
		$config = $decoded;
	}
}
$check( ! empty( $config ), 'composer.json contains valid JSON' );

$psr4 = isset( $config['autoload']['psr-4'] ) && is_array( $config['autoload']['psr-4'] ) ? $config['autoload']['psr-4'] : array();
$check(
	isset( $psr4['DediData\\'] ) && 'includes/DediData/' === $psr4['DediData\\'],
	'DediData\\ maps to includes/DediData/'
);
$check(
	isset( $psr4['Fold\\'] ) && 'includes/Fold/' === $psr4['Fold\\'],
	'Fold\\ maps to includes/Fold/'
);
$check( is_dir( $root_dir . '/includes/DediData' ), 'includes/DediData directory exists' );
$check( is_dir( $root_dir . '/includes/Fold' ), 'includes/Fold directory exists' );
$check(
	isset( $config['minimum-stability'] ) && is_string( $config['minimum-stability'] ) && '' !== $config['minimum-stability'],
	'minimum-stability is set to a non-empty value'
);
$check(
	isset( $config['require-dev']['wp-coding-standards/wpcs'] ),
	'WordPress Coding Standards (wp-coding-standards/wpcs) is a dev dependency'
);
$check(
	file_exists( $root_dir . '/vendor/autoload.php' ),
	'vendor/autoload.php exists (run `composer install` first)'
);

if ( file_exists( $root_dir . '/vendor/autoload.php' ) ) {
	// phpcs:ignore -- Standalone CLI check, WordPress is not loaded.
	require $root_dir . '/vendor/autoload.php';
	// The theme classes live in WordPress-style `class-*.php` files, so the
	// generated autoloader must resolve them via the classmap in addition to
	// the PSR-4 prefixes declared in composer.json. Loading the classes only
	// (without instantiating them) is safe outside WordPress.
	$check( class_exists( 'DediData\\Singleton' ), 'DediData\\Singleton is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'DediData\\Theme_Autoloader' ), 'DediData\\Theme_Autoloader is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'Fold\\Fold' ), 'Fold\\Fold is autoloadable via vendor/autoload.php' );
}

if ( ! empty( $failures ) ) {
	fwrite( STDERR, "\n" . count( $failures ) . " check(s) failed.\n" );
	exit( 1 );
}
echo "\nAll checks passed.\n";
