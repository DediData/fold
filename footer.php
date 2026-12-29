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
					<a href="<?php echo esc_url( 'https://dedidata.com' ); ?>" title="<?php esc_attr_e( 'Free Theme by DediData', 'fold' ); ?>" target="_blank" rel="noopener">
						<?php esc_html_e( 'Theme Design by DediData', 'fold' ); ?>
					</a>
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
$mod_bs_theme = get_theme_mod( 'bootstrap_theme', 'light' );
if ( 'light' === $mod_bs_theme || 'dark' === $mod_bs_theme ) {
	?>
	<button type="button" id="theme-toggle" class="theme-toggle" aria-label="<?php esc_attr_e( 'Toggle color theme', 'fold' ); ?>" aria-pressed="false"><i class="fas fa-moon" aria-hidden="true"></i><i class="fas fa-sun" aria-hidden="true"></i></button>
	<?php
}
get_template_part( 'template-parts/sidebars/popup-modal' );
wp_footer();
?>
</body>
</html>
