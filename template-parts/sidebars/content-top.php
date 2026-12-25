<?php
/**
 * Content Top Sidebar
 *
 * @package Fold
 */

if ( is_active_sidebar( 'content-top' ) ) {
	?>
	<section id="content-top-sidebar" style="height: fit-content;" class="shadow rounded p-3 mb-3">
		<?php dynamic_sidebar( 'content-top' ); ?>
	</section>
	<?php
}

