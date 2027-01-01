<?php
/**
 * Frontend Content Bottom Sidebar
 *
 * @package Fold
 */

if ( ( is_home() || is_front_page() ) && is_active_sidebar( 'frontend-content-bottom' ) ) {
	?>
	<section id="frontend-content-bottom-sidebar" style="height: fit-content;" class="<?php echo esc_attr( \Fold\Template_Tags::box_class( 'shadow rounded p-3 mb-3', 'fold-entry-plain mb-4' ) ); ?>">
		<?php dynamic_sidebar( 'frontend-content-bottom' ); ?>
	</section>
	<?php
}
