<?php
/**
 * The sidebar for our theme
 *
 * This is the template that displays sidebar section
 *
 * @package Fold
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 */

?>
<aside id="secondary" style="height: fit-content;" class="col-md-4 col-lg-3 order-2 order-md-1 p-2 shadow rounded">
	<?php
	get_template_part( 'template-parts/sidebars/sidebar-tabs' );
	dynamic_sidebar( 'sidebar-1' );
	?>
</aside>
