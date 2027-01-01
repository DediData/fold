<?php
/**
 * Content Bottom Sidebar
 *
 * @package Fold
 */

if ( is_active_sidebar( 'content-bottom' ) ) {
	?>
	<section id="content-bottom-sidebar" style="height: fit-content;" class="<?php echo esc_attr( \Fold\Template_Tags::box_class( 'shadow rounded p-3 mb-3', 'fold-entry-plain mb-4' ) ); ?>">
		<?php dynamic_sidebar( 'content-bottom' ); ?>
	</section>
	<?php
}
