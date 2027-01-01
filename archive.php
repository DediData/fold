<?php
/**
 * The archive template file
 *
 * @package Fold
 */

get_header(); ?>
<div class="container pb-1">
<?php
$extra_class = '';
if ( is_active_sidebar( 'sidebar-1' ) ) {
	$extra_class = ' col-md-8 col-lg-9 order-1 order-md-2 fold-with-sidebar';
	?>
	<div class="row">
	<?php
}
?>
		<div id="primary" class="col-12<?php echo esc_attr( $extra_class ); ?>">
			<?php
			get_template_part( 'template-parts/sidebars/content-top' );
			echo '<h1 class="page-title text-center py-2">' . wp_kses_post( get_the_archive_title() ) . '</h1>';
			$archive_description = get_the_archive_description();
			if ( is_string( $archive_description ) && '' !== $archive_description ) {
				echo '<div id="archive-description" class="text-justify px-2">' . wp_kses_post( $archive_description ) . '</div>';
			}
			/**
			 * Fires after the archive title and description, before the posts.
			 */
			do_action( 'fold_archive_before_posts' );

			if ( have_posts() ) {
				/**
				 * Fires before the archive posts list (filters, sorting).
				 */
				do_action( 'fold_archive_before_loop' );
				?>
				<?php
				// Card grid (ADR-0126): the default post template is the listing card; the Pro display modes keep
				// their own templates and are styled by the same grid.
				$listing_cards = \Fold\Template_Tags::listing_cards();
				$default_post_template = $listing_cards ? 'template-parts/post/card' : 'template-parts/post/content';
				?>
				<div class="panel-group<?php echo $listing_cards ? ' fold-cards' : ''; ?>" id="archive-posts">
					<?php
					/* Start the Loop */
					while ( have_posts() ) {
						the_post();

						/*
						* Include the Post-Format-specific template for the content.
						* If you want to override this in a child theme, then include a file
						* called content-___.php (where ___ is the Post Format name) and that will be used instead.
						*/
						$get_post_format = get_post_format();
						$get_post_format = is_string( $get_post_format ) ? $get_post_format : null;
						/**
						 * Filters the template used for each post in an archive.
						 *
						 * @param string $template Template slug, default `template-parts/post/card` (card grid) or
						 *                         `template-parts/post/content` (classic listings).
						 */
						$post_template = apply_filters( 'fold_archive_post_template', $default_post_template );
						$post_template = is_string( $post_template ) && '' !== $post_template ? $post_template : $default_post_template;
						get_template_part( $post_template, $get_post_format );
					}
					?>
				</div>
				<?php
				FOLD()::posts_pagination(
					array(
						'prev_text' => '<span>' . esc_html__( 'Previous', 'fold' ) . '</span>',
						'next_text' => '<span>' . esc_html__( 'Next', 'fold' ) . '</span>',
						'type'      => 'list',
						'end_size'  => 3,
						'mid_size'  => 3,
					)
				);
			} else {
				?>
				<p class="text-center" role="status"><?php esc_html_e( 'No posts found.', 'fold' ); ?></p>
				<?php
			}//end if
			wp_reset_postdata();
			?>
			<?php get_template_part( 'template-parts/sidebars/content-bottom' ); ?>
		</div>
<?php
if ( is_active_sidebar( 'sidebar-1' ) ) {
	get_template_part( 'template-parts/sidebars/sidebar' );
	?>
	</div>
	<?php
}
?>
</div>
<?php
get_footer();
