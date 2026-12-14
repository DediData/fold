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
		$extra_class = ' col-md-8 col-lg-9 order-1 order-md-2 p-2';
		echo '<div class="row">';
	}
	?>
	<div id="primary" class="col-12<?php echo esc_attr( $extra_class ); ?>">
		<?php
		/*
		 * Heading hierarchy: exactly one <h1> per page, printed before
		 * the content-top widget areas (whose titles are <h2>) so no
		 * level is skipped. This template owns the <h1> only where no
		 * other part prints one: the no-header page template (header.php
		 * suppresses the header carousel there, except on the front
		 * page whose <h1> comes from entry-header.php), search results
		 * and the blog-posts listing. Singular views otherwise get
		 * their <h1> from the header carousel (print_title()) and
		 * archives from archive.php.
		 */
		if ( 'template-no-header.php' === get_page_template_slug() && ! is_front_page() ) {
			?>
			<h1 class="page-title text-center py-2"><?php single_post_title(); ?></h1>
			<?php
		} elseif ( is_search() ) {
			?>
			<h1 class="page-title text-center py-2">
				<?php
				/* translators: %s: search query */
				printf( esc_html__( 'Search Results for: %s', 'fold' ), esc_html( get_search_query( false ) ) );
				?>
			</h1>
			<?php
		} elseif ( is_home() && ! is_singular() ) {
			$posts_page_title = is_front_page() ? '' : single_post_title( '', false );
			$posts_page_title = is_string( $posts_page_title ) ? trim( $posts_page_title ) : '';
			if ( ! is_front_page() && '' !== $posts_page_title ) {
				?>
				<h1 class="page-title text-center py-2"><?php echo esc_html( $posts_page_title ); ?></h1>
				<?php
			} else {
				// Latest posts on the front page: the header carousel already shows the site name visually, so keep this <h1> visually hidden instead of duplicating it.
				?>
				<h1 class="visually-hidden"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
				<?php
			}
		}
		get_template_part( 'template-parts/sidebars/content-top-frontend' );
		get_template_part( 'template-parts/sidebars/content-top' );

		if ( have_posts() ) {
			/* Start the Loop */
			while ( have_posts() ) {
				the_post();

				/*
				* Include the Post-Format-specific template for the content.
				* If you want to override this in a child theme, then include a file
				* called content-___.php (where ___ is the Post Format name) and that will be used instead.
				*/
				get_template_part( 'template-parts/post/content', (string) get_post_format() );
			}
			\Fold\Theme_Service::posts_pagination(
				array(
					'prev_text' => '<span>' . esc_html__( 'Previous', 'fold' ) . '</span>',
					'next_text' => '<span>' . esc_html__( 'Next', 'fold' ) . '</span>',
					'type'      => 'list',
					'end_size'  => 3,
					'mid_size'  => 3,
				)
			);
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
