<?php
/**
 * Part for displaying Entry Featured
 *
 * @package Fold
 */

// Only suppress the content image when the header template actually renders it.
$featured_image_in_header = \Fold\Template_Tags::featured_image_in_header();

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
	// posts have none) are above-the-fold candidates: left to WordPress (wp_get_loading_optimization_attributes(),
	// WP 6.3+) for loading and fetchpriority (none when the header slideshow has it), and painted without the
	// scroll fade-in (ADR-0048, ADR-0079, ADR-0081). Every later image stays lazy and keeps the effect.
	if ( is_singular() || \Fold\Template_Tags::claim_first_loop_image() ) {
		$image_attributes['class'] .= ' no-animation';
	} else {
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
