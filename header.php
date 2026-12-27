<?php
/**
 * The header for our theme
 *
 * This is the template that displays all of the <head> section and everything up until <div id="content">
 *
 * @package Fold
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 */

$mod_bs_theme      = get_theme_mod( 'bootstrap_theme', 'light' );
$site_storage_prefix = 'fold-site:' . untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ) . ':';
$theme_storage_key = $site_storage_prefix . 'theme';
$popup_storage_key = $site_storage_prefix . 'popup-seen';
$extra_prop        = '';
if ( 'light-only' === $mod_bs_theme || 'light' === $mod_bs_theme ) {
	$extra_prop = 'light';
} elseif ( 'dark-only' === $mod_bs_theme || 'dark' === $mod_bs_theme ) {
	$extra_prop = 'dark';
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?> data-bs-theme="<?php echo esc_attr( $extra_prop ); ?>" data-fold-default-theme="<?php echo esc_attr( $extra_prop ); ?>" data-fold-theme-storage-key="<?php echo esc_attr( $theme_storage_key ); ?>" data-fold-popup-storage-key="<?php echo esc_attr( $popup_storage_key ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<script>document.documentElement.classList.add( 'fold-js' );</script>
	<?php if ( 'light' === $mod_bs_theme || 'dark' === $mod_bs_theme ) : ?>
	<script>
		(function () {
			var root = document.documentElement;
			var theme = root.getAttribute( 'data-fold-default-theme' );
			var themeStorageKey = root.getAttribute( 'data-fold-theme-storage-key' ) || 'theme';
			try {
				var storedTheme = window.localStorage.getItem( themeStorageKey );
				if ( storedTheme === 'light' || storedTheme === 'dark' ) {
					theme = storedTheme;
				}
			} catch ( error ) {
				// Use the server-rendered theme when browser storage is unavailable.
			}
			if ( theme === 'light' || theme === 'dark' ) {
				root.setAttribute( 'data-bs-theme', theme );
			}
		}());
	</script>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="visually-hidden-focusable rounded shadow d-flex justify-content-center p-1 m-1" href="#main"><?php esc_html_e( 'Skip to main content', 'fold' ); ?></a>
<a id="back-to-top" href="#main" class="btn back-to-top" aria-label="<?php esc_attr_e( 'Go to top', 'fold' ); ?>">
	<span class="fas fa-chevron-up" aria-hidden="true"></span>
</a>
<div id="wrapper" class="shadow-lg">
	<header>
		<?php
		get_template_part( 'template-parts/part/popup-login' );
		get_template_part( 'template-parts/part/popup-search' );
		if (
			! is_home() &&
			! is_front_page() &&
			( is_404() || is_archive() || 'template-no-header.php' === get_page_template_slug() ||
			(
			function_exists( 'is_woocommerce' ) &&
			( is_woocommerce() || is_shop() || is_cart() || is_checkout() || is_account_page() || is_product() || is_product_category() || is_product_tag() )
			) )
		) {
			get_template_part( 'template-parts/part/nav-no-header-top' );
		} else {
			get_template_part( 'template-parts/part/nav-header-top' );
			get_template_part( 'template-parts/part/header-carousel' );
			get_template_part( 'template-parts/part/nav-header-bottom' );
		}
		?>
	</header>
	<main id="main" class="mt-3" tabindex="-1">
		<?php get_template_part( 'template-parts/part/breadcrumbs' ); ?>
