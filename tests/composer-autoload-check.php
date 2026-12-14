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
		echo "PASS: {$message}\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI check, WordPress is not loaded.
	} else {
		echo "FAIL: {$message}\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI check, WordPress is not loaded.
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

// PSR-4 naming for the DediData namespace: each file name matches its class name.
$check( file_exists( $root_dir . '/includes/DediData/Singleton.php' ), 'includes/DediData/Singleton.php exists (PSR-4 file name matches DediData\\Singleton)' );
$check( file_exists( $root_dir . '/includes/DediData/Theme_Autoloader.php' ), 'includes/DediData/Theme_Autoloader.php exists (PSR-4 file name matches DediData\\Theme_Autoloader)' );
$check( ! file_exists( $root_dir . '/includes/DediData/class-singleton.php' ), 'WordPress-style includes/DediData/class-singleton.php no longer exists' );
$check( ! file_exists( $root_dir . '/includes/DediData/class-theme-autoloader.php' ), 'WordPress-style includes/DediData/class-theme-autoloader.php no longer exists' );

$dedidata_files = glob( $root_dir . '/includes/DediData/*.php' );
if ( is_array( $dedidata_files ) ) {
	foreach ( $dedidata_files as $dedidata_file ) {
		$dedidata_contents = file_get_contents( $dedidata_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone CLI check, WordPress is not loaded.
		$file_class_name   = basename( $dedidata_file, '.php' );
		$check(
			false !== strpos( $dedidata_contents, 'namespace DediData;' ),
			'File ' . $file_class_name . '.php declares namespace DediData;'
		);
		$check(
			1 === preg_match( '/(?:^|\s)(?:abstract\s+|final\s+)?class\s+' . preg_quote( $file_class_name, '/' ) . '\s/', $dedidata_contents ),
			'File ' . $file_class_name . '.php file name matches the class it declares'
		);
	}
}

// PSR-4 naming for the Fold namespace: each file name matches its class name.
$fold_classes = array(
	'Fold'                         => 'class-fold.php',
	'Theme_Service'                => 'class-theme-service.php',
	'Customizer_Service'           => 'class-customizer-service.php',
	'Customizer'                   => 'class-customizer.php',
	'Customizer_Library_Content' => 'class-customizer-library-content.php',
	'PWA'                          => 'class-pwa.php',
	'Sitemap'                      => 'class-sitemap.php',
	'Walker_Bootstrap_Comment'   => 'class-walker-bootstrap-comment.php',
	'Walker_Bootstrap_Nav'         => 'class-walker-bootstrap-nav.php',
	'Walker_Bootstrap_Nav_Widget'  => 'class-walker-bootstrap-nav-widget.php',
);
foreach ( $fold_classes as $fold_class_name => $fold_legacy_file ) {
	$check( file_exists( $root_dir . '/includes/Fold/' . $fold_class_name . '.php' ), 'includes/Fold/' . $fold_class_name . '.php exists (PSR-4 file name matches Fold\\' . $fold_class_name . ')' );
	$check( ! file_exists( $root_dir . '/includes/Fold/' . $fold_legacy_file ), 'WordPress-style includes/Fold/' . $fold_legacy_file . ' no longer exists' );
}

$fold_files = glob( $root_dir . '/includes/Fold/*.php' );
if ( is_array( $fold_files ) ) {
	foreach ( $fold_files as $fold_file ) {
		$fold_contents     = file_get_contents( $fold_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone CLI check, WordPress is not loaded.
		$file_class_name   = basename( $fold_file, '.php' );
		$check(
			false !== strpos( $fold_contents, 'namespace Fold;' ),
			'File ' . $file_class_name . '.php declares namespace Fold;'
		);
		$check(
			1 === preg_match( '/(?:^|\s)(?:abstract\s+|final\s+)?class\s+' . preg_quote( $file_class_name, '/' ) . '\s/', $fold_contents ),
			'File ' . $file_class_name . '.php file name matches the class it declares'
		);
	}
}

$functions_contents = file_exists( $root_dir . '/functions.php' ) ? file_get_contents( $root_dir . '/functions.php' ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone CLI check, WordPress is not loaded.
$check(
	false !== strpos( $functions_contents, "includes/DediData/Theme_Autoloader.php" ) && false === strpos( $functions_contents, 'class-theme-autoloader.php' ),
	'functions.php loads Theme_Autoloader from its PSR-4 file name'
);
$check(
	isset( $config['minimum-stability'] ) && is_string( $config['minimum-stability'] ) && '' !== $config['minimum-stability'],
	'minimum-stability is set to a non-empty value'
);
$check(
	isset( $config['require-dev']['wp-coding-standards/wpcs'] ) || isset( $config['suggest']['wp-coding-standards/wpcs'] ),
	'WordPress Coding Standards (wp-coding-standards/wpcs) is declared in composer.json (require-dev or suggest)'
);
$check(
	file_exists( $root_dir . '/vendor/autoload.php' ),
	'vendor/autoload.php exists (run `composer install` first)'
);

if ( file_exists( $root_dir . '/vendor/autoload.php' ) ) {
	// phpcs:ignore -- Standalone CLI check, WordPress is not loaded.
	require $root_dir . '/vendor/autoload.php';
	// The DediData and Fold classes live in PSR-4 files whose names match
	// the class names, so the PSR-4 prefixes in composer.json resolve them.
	// Loading the classes only (without instantiating them) is safe outside
	// WordPress, except that the walker and customizer-content classes
	// extend WordPress core classes that are not loaded here; minimal stubs
	// stand in for those parent classes so the files can be loaded.
	if ( ! class_exists( 'Walker_Nav_Menu' ) ) {
		/**
		 * Stub for the WordPress core Walker_Nav_Menu class.
		 */
		class Walker_Nav_Menu { // phpcs:ignore WordPress.NamingConventions.ValidClassName.UseUnderscores -- Stub for WordPress core class, not loaded in this standalone check.
		}
	}
	if ( ! class_exists( 'Walker_Comment' ) ) {
		/**
		 * Stub for the WordPress core Walker_Comment class.
		 */
		class Walker_Comment { // phpcs:ignore WordPress.NamingConventions.ValidClassName.UseUnderscores -- Stub for WordPress core class, not loaded in this standalone check.
		}
	}
	if ( ! class_exists( 'WP_Customize_Control' ) ) {
		/**
		 * Stub for the WordPress core WP_Customize_Control class.
		 */
		class WP_Customize_Control { // phpcs:ignore WordPress.NamingConventions.ValidClassName.UseUnderscores -- Stub for WordPress core class, not loaded in this standalone check.
		}
	}
	$check( class_exists( 'DediData\\Singleton' ), 'DediData\\Singleton is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'DediData\\Theme_Autoloader' ), 'DediData\\Theme_Autoloader is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'DediData\\SEO_Audit' ), 'DediData\\SEO_Audit is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'Fold\\Fold' ), 'Fold\\Fold is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'Fold\\Theme_Service' ), 'Fold\\Theme_Service is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'Fold\\Customizer_Service' ), 'Fold\\Customizer_Service is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'Fold\\Customizer' ), 'Fold\\Customizer is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'Fold\\Customizer_Library_Content' ), 'Fold\\Customizer_Library_Content is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'Fold\\PWA' ), 'Fold\\PWA is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'Fold\\Sitemap' ), 'Fold\\Sitemap is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'Fold\\Walker_Bootstrap_Comment' ), 'Fold\\Walker_Bootstrap_Comment is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'Fold\\Walker_Bootstrap_Nav' ), 'Fold\\Walker_Bootstrap_Nav is autoloadable via vendor/autoload.php' );
	$check( class_exists( 'Fold\\Walker_Bootstrap_Nav_Widget' ), 'Fold\\Walker_Bootstrap_Nav_Widget is autoloadable via vendor/autoload.php' );
}

if ( ! empty( $failures ) ) {
	fwrite( STDERR, "\n" . count( $failures ) . " check(s) failed.\n" ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI check, WordPress is not loaded.
	exit( 1 );
}
echo "\nAll checks passed.\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI check, WordPress is not loaded.
