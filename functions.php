<?php
/**
 * Function file of theme
 *
 * Minimal bootstrap only: this file registers the theme autoloader and
 * boots the singleton service classes. All theme logic lives in the
 * service classes under includes/Fold/ (Theme_Service, Customizer_Service,
 * PWA and Sitemap), which register their own WordPress hooks, including
 * the canonical link and the Article JSON-LD structured data printed on
 * wp_head by Theme_Service, and the sitemap.xml document served at the
 * site root by Sitemap and regenerated on wp_insert_post. There are no
 * procedural functions in this file.
 *
 * @package Fold
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! class_exists( '\DediData\Theme_Autoloader' ) ) {
	require __DIR__ . '/includes/DediData/Theme_Autoloader.php';
}
// Set name spaces we use in this theme.
new \DediData\Theme_Autoloader( array( 'DediData', 'Fold' ) );
// Boot the theme and customizer services. Their constructors register
// the WordPress hooks that call their methods; the singletons make
// repeated calls here harmless.
\Fold\Theme_Service::get_instance();
\Fold\Customizer_Service::get_instance();
// Boot the sitemap service, which serves /sitemap.xml on wp_loaded
// and regenerates its cached document on wp_insert_post.
// Theme_Service boots the same singleton, and the singleton makes
// this repeated call harmless.
\Fold\Sitemap::get_instance();
// Register the Fold SEO Audit page under Tools in the admin area. The
// SEO_Audit helper is otherwise inert until run() is called.
\DediData\SEO_Audit::register_admin_page();
