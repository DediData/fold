<?php
/**
 * Part for displaying Entry Header
 *
 * @package Fold
 */

?>
<header class="entry-header">
	<div class="row">
	<?php
	/*
	 * Heading hierarchy: this part prints an <h1> only for singular
	 * views it actually renders (a static front page); every other
	 * singular view already got its single <h1> from the header
	 * carousel (print_title()) or from index.php (no-header template),
	 * and archives/search/home get theirs from their templates. In
	 * listings the entry title is therefore an <h2> following the
	 * page <h1>, so a page never has two <h1> elements.
	 */
	if ( is_archive() || is_front_page() || is_home() || is_search() ) {
		?>
		<div class="col <?php echo esc_attr( is_archive() ? 'float-start' : 'col-12' ); ?>">
			<?php
			$icons = \Fold\Theme_Service::get_post_icon();
			if ( is_single() || is_page() ) {
				the_title( '<h1 class="entry-title">' . $icons, '</h1>' );
			} else {
				$permalink = get_permalink();
				$permalink = is_string( $permalink ) ? $permalink : '';
				the_title( '<h2 class="entry-title text-start">' . $icons . '<a href="' . esc_url( $permalink ) . '" title="' . esc_attr( get_the_title() ) . '" rel="bookmark">', '</a></h2>' );
			}
			?>
		</div>
	<?php
	}
	?>
	</div>
</header>
