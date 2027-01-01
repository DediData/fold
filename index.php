<?php
/**
 * The main template file
 *
 * @package Fold
 */

get_header(); ?>
<div class="container pb-1">
	<?php
	$sidebar_condition = is_active_sidebar( 'sidebar-1' );
	$extra_class       = '';
	if ( $sidebar_condition ) {
		$extra_class = ' col-md-8 col-lg-9 order-1 order-md-2 fold-with-sidebar';
		echo '<div class="row">';
	}
	?>
	<div id="primary" class="col-12<?php echo esc_attr( $extra_class ); ?>">
		<?php
		get_template_part( 'template-parts/sidebars/content-top-frontend' );
		get_template_part( 'template-parts/sidebars/content-top' );

		if ( is_home() || is_search() ) {
			$archive_heading = \Fold\Template_Tags::listing_heading();
			?>
			<h1 class="page-title text-center py-2"><?php echo esc_html( $archive_heading ); ?></h1>
			<?php
		}

		if ( have_posts() ) {
			// Blog index and search results as a card grid (ADR-0126); single posts and pages keep the content template.
			$listing_cards = ! is_singular() && \Fold\Template_Tags::listing_cards();
			if ( $listing_cards ) {
				echo '<div class="fold-cards" id="listing-posts">';
			}
			/* Start the Loop */
			while ( have_posts() ) {
				the_post();

				/*
				* Include the Post-Format-specific template for the content.
				* If you want to override this in a child theme, then include a file
				* called content-___.php (or card-___.php in the card grid, where ___ is the Post Format name)
				* and that will be used instead.
				*/
				get_template_part( $listing_cards ? 'template-parts/post/card' : 'template-parts/post/content', (string) get_post_format() );
			}
			if ( $listing_cards ) {
				echo '</div>';
			}
			\FOLD()::posts_pagination(
				array(
					'prev_text' => '<span>' . esc_html__( 'Previous', 'fold' ) . '</span>',
					'next_text' => '<span>' . esc_html__( 'Next', 'fold' ) . '</span>',
					'type'      => 'list',
					'end_size'  => 3,
					'mid_size'  => 3,
				)
			);
		} elseif ( is_search() ) {
			?>
			<p class="text-center" role="status">
				<?php
				printf(
					/* translators: %s: search query. */
					esc_html__( 'No results found for "%s". Try another search.', 'fold' ),
					esc_html( get_search_query( false ) )
				);
				?>
			</p>
			<?php
			get_search_form( array( 'aria_label' => __( 'Search the site', 'fold' ) ) );
		} elseif ( is_home() ) {
			?>
			<p class="text-center" role="status"><?php esc_html_e( 'No posts found.', 'fold' ); ?></p>
			<?php
		}//end if
		get_template_part( 'template-parts/sidebars/content-bottom-frontend' );
		get_template_part( 'template-parts/sidebars/content-bottom' );
		?>
	</div>
	<?php
	if ( $sidebar_condition ) {
		get_template_part( 'template-parts/sidebars/sidebar' );
		echo '</div>';
	}
	?>
</div>
<?php
get_footer();
