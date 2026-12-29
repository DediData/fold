<?php
/**
 * The header for our theme
 *
 * This is the template that displays all of the <head> section and everything up until <div id="content">
 *
 * @package Fold
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 */

get_template_part( 'template-parts/part/breadcrumbs', null, array( 'position' => 'bottom' ) );
?>
	</main>
</div>
<footer id="page-footer" class="bg-primary">
	<div id="footer-cover">
		<div class="container">
			<?php get_template_part( 'template-parts/sidebars/footer-top' ); ?>
			<div class="row justify-content-center">
				<?php
				get_template_part( 'template-parts/sidebars/footer-column-1' );
				get_template_part( 'template-parts/sidebars/footer-column-2' );
				get_template_part( 'template-parts/sidebars/footer-column-3' );
				get_template_part( 'template-parts/sidebars/footer-column-4' );
				?>
			</div>
			<?php
			get_template_part( 'template-parts/sidebars/footer-bottom' );
			get_template_part( 'template-parts/part/nav-bottom' );
			?>
			<div id="footer-bottom" class="row">
				<div id="created-by" class="col-12 col-sm-6">
					<?php
					// The credit's label, name and link are separate strings, so a translation can name another designer (ADR-0114).
					/* translators: Name of the theme designer in the footer credit; the link goes to their website. */
					$fold_credit_name = _x( 'DediData', 'footer credit', 'fold' );
					/* translators: Website of the theme designer named in the footer credit. */
					$fold_credit_url = _x( 'https://dedidata.com', 'footer credit', 'fold' );
					/* translators: %s: name of the theme designer. */
					$fold_credit_title = sprintf( __( 'Free Theme by %s', 'fold' ), $fold_credit_name );
					/* translators: Label before the theme designer's name in the footer credit. */
					esc_html_e( 'Theme Design by', 'fold' );
					echo ' ';
					?>
					<a href="<?php echo esc_url( $fold_credit_url ); ?>" title="<?php echo esc_attr( $fold_credit_title ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $fold_credit_name ); ?></a>
				</div>
				<div id="copyright" class="col-12 col-sm-6">
					<?php
					printf(
						/* translators: 1: current year, 2: site name. */
						esc_html__( 'Copyright © %1$s %2$s. All rights reserved.', 'fold' ),
						esc_html( gmdate( 'Y' ) ),
						esc_html( get_bloginfo( 'name' ) )
					);
					?>
				</div>
			</div>
		</div>
	</div>
</footer>
<?php
get_template_part( 'template-parts/part/theme-toggle', null, array( 'variant' => 'floating' ) );
get_template_part( 'template-parts/sidebars/popup-modal' );
wp_footer();
?>
</body>
</html>
