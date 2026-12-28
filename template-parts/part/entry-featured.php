<?php
/**
 * Part for displaying Entry Featured
 *
 * @package Fold
 */

$display_featured_in_header = 'yes' === get_theme_mod( 'display_featured_in_header', 'no' );
$is_woocommerce_view        = function_exists( 'is_woocommerce' ) && (
	is_woocommerce() ||
	( function_exists( 'is_shop' ) && is_shop() ) ||
	( function_exists( 'is_cart' ) && is_cart() ) ||
	( function_exists( 'is_checkout' ) && is_checkout() ) ||
	( function_exists( 'is_account_page' ) && is_account_page() ) ||
	( function_exists( 'is_product' ) && is_product() ) ||
	( function_exists( 'is_product_category' ) && is_product_category() ) ||
	( function_exists( 'is_product_tag' ) && is_product_tag() )
);
$featured_image_in_header   = false;

// Only suppress the content image when the header template actually renders it.
if (
	$display_featured_in_header &&
	is_singular() &&
	! is_front_page() &&
	! is_home() &&
	'template-no-header.php' !== get_page_template_slug() &&
	! $is_woocommerce_view &&
	has_post_thumbnail()
) {
	$header_image = wp_get_attachment_image_src( get_post_thumbnail_id(), 'full' );
	if (
		is_array( $header_image ) &&
		isset( $header_image[1], $header_image[2] ) &&
		is_numeric( $header_image[1] ) &&
		is_numeric( $header_image[2] ) &&
		1000 <= (int) $header_image[1] &&
		55 >= ( (int) $header_image[2] * 100 / (int) $header_image[1] )
	) {
		$featured_image_in_header = true;
	}
}

if ( ! $featured_image_in_header && has_post_thumbnail() ) {
	$post_thumbnail_id = absint( get_post_thumbnail_id() );
	$post_meta_alt     = get_post_meta( $post_thumbnail_id, '_wp_attachment_image_alt', true );
	$alt_text          = is_string( $post_meta_alt ) ? trim( wp_strip_all_tags( $post_meta_alt ) ) : '';

	if ( '' === $alt_text ) {
		$alt_text = wp_strip_all_tags( get_the_title() );
	}

	$image_attributes = array(
		'class'    => 'entry-header-image',
		'title'    => get_the_title(),
		'alt'      => $alt_text,
		'decoding' => 'async',
	);

	// The featured image of a singular page and the first featured image of the main loop (even when earlier
	// posts have none) are left to WordPress (wp_get_loading_optimization_attributes(), WP 6.3+): not lazy and,
	// when large enough, fetchpriority=high, which also skips the scroll fade-in (ADR-0048, ADR-0079). Every
	// later image stays lazy and keeps the effect.
	if ( ! is_singular() && ! \Fold\Template_Tags::claim_first_loop_image() ) {
		$image_attributes['loading'] = 'lazy';
	}

	$featured_image = wp_get_attachment_image( $post_thumbnail_id, 'full', false, $image_attributes );

	if ( is_string( $featured_image ) && '' !== $featured_image ) {
		?>
		<div class="featured-image text-center">
			<?php
			// Link featured images only in non-singular contexts, not back to the current page or post.
			if ( ! is_singular() ) {
				$permalink       = get_permalink();
				$permalink       = is_string( $permalink ) ? $permalink : '/';
				$title_attribute = the_title_attribute( array( 'echo' => false ) );
				$title_attribute = is_string( $title_attribute ) ? $title_attribute : '';
				echo '<a href="' . esc_url( $permalink ) . '" title="' . esc_attr( $title_attribute ) . '">';
			}

			echo $featured_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated and escaped by wp_get_attachment_image().

			if ( ! is_singular() ) {
				echo '</a>';
			}
			?>
		</div>
		<?php
	}
}
