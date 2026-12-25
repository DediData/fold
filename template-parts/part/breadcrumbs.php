<?php
/**
 * Displays breadcrumbs from supported SEO plugins.
 *
 * @package Fold
 */

$is_woocommerce_page = function_exists( 'is_woocommerce' ) && (
	is_woocommerce() ||
	( function_exists( 'is_cart' ) && is_cart() ) ||
	( function_exists( 'is_checkout' ) && is_checkout() ) ||
	( function_exists( 'is_account_page' ) && is_account_page() )
);

if ( is_front_page() || $is_woocommerce_page ) {
	return;
}

if ( function_exists( 'rank_math_the_breadcrumbs' ) ) {
	rank_math_the_breadcrumbs();
} elseif ( function_exists( 'yoast_breadcrumb' ) ) {
	yoast_breadcrumb(
		'<nav class="yoast-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'fold' ) . '">',
		'</nav>'
	);
}
