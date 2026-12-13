<?php
/**
 * Part for displaying Entry Pagination
 *
 * @package Fold
 */

if ( is_singular() ) {
	wp_link_pages(
		array(
			'before'         => '<nav class="link-pages-nav" aria-label="' . esc_attr__( 'Pagination', 'fold' ) . '"><ul class="pagination justify-content-center">',
			'after'          => '</ul></nav>',
			'next_or_number' => 'number',
		)
	);
}//end if
