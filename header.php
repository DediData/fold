<?php
/**
 * The header for our theme
 *
 * This is the template that displays all of the <head> section and everything up until <div id="content">
 *
 * @package Fold
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 */

?><!DOCTYPE html>
<html <?php language_attributes(); ?> itemscope itemtype="https://schema.org/WebPage" data-bs-theme="<?php echo esc_attr( \Fold\Theme_Service::get_bootstrap_theme_attribute() ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<title><?php echo esc_html( \Fold\Theme_Service::get_document_title( wp_title( '-', false, 'right' ) ) ); ?></title>
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="description" content="<?php echo esc_attr( \Fold\Theme_Service::get_meta_description() ); ?>">
	<meta property="og:title" content="<?php echo esc_attr( \Fold\Theme_Service::get_open_graph_title() ); ?>">
	<meta property="og:type" content="<?php echo esc_attr( \Fold\Theme_Service::get_open_graph_type() ); ?>">
	<meta property="og:url" content="<?php echo esc_url( \Fold\Theme_Service::get_open_graph_url() ); ?>">
	<meta property="og:description" content="<?php echo esc_attr( \Fold\Theme_Service::get_meta_description() ); ?>">
	<meta property="og:image" content="<?php echo esc_url( \Fold\Theme_Service::get_open_graph_image_url() ); ?>">
	<meta name="twitter:card" content="<?php echo esc_attr( \Fold\Theme_Service::get_twitter_card_type() ); ?>">
	<meta name="twitter:title" content="<?php echo esc_attr( \Fold\Theme_Service::get_open_graph_title() ); ?>">
	<meta name="twitter:description" content="<?php echo esc_attr( \Fold\Theme_Service::get_meta_description() ); ?>">
	<meta name="twitter:image" content="<?php echo esc_url( \Fold\Theme_Service::get_open_graph_image_url() ); ?>">
	<?php foreach ( \Fold\Theme_Service::get_hreflang_links() as $hreflang => $href ) : ?>
	<link rel="alternate" hreflang="<?php echo esc_attr( $hreflang ); ?>" href="<?php echo esc_url( $href ); ?>">
	<?php endforeach; ?>
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="visually-hidden-focusable rounded shadow d-flex justify-content-center p-1 m-1" href="#primary"><?php esc_html_e( 'Skip to main content', 'fold' ); ?></a>
<a id="back-to-top" href="#" class="btn back-to-top" type="button" role="button" title="<?php esc_attr_e( 'Go to top', 'fold' ); ?>">
	<span class="fas fa-chevron-up"></span>
</a>
<div id="wrapper" class="shadow-lg">
	<header>
		<?php
		get_template_part( 'template-parts/part/popup-login' );
		get_template_part( 'template-parts/part/popup-search' );
		if (
			! is_home() &&
			! is_front_page() &&
			(
				is_404() ||
				is_archive() ||
				'template-no-header.php' === get_page_template_slug() ||
				(
					function_exists( 'is_woocommerce' ) &&
					( is_woocommerce() || is_shop() || is_cart() || is_checkout() || is_account_page() || is_product() || is_product_category() || is_product_tag() )
				)
			)
		) {
			get_template_part( 'template-parts/part/nav-no-header-top' );
		} else {
			get_template_part( 'template-parts/part/nav-header-top' );
			get_template_part( 'template-parts/part/header-carousel' );
			get_template_part( 'template-parts/part/nav-header-bottom' );
		}
		?>
	</header>
	<main id="main" class="mt-3">
