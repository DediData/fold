<?php
/**
 * Template part for displaying posts
 *
 * @package Fold
 * @link https://codex.wordpress.org/Template_Hierarchy
 */

$post_class = '';
if ( false === strpos( get_page_template(), 'template-fullwidth.php' ) ) {
	$post_class = 'shadow rounded mb-3 p-3';
}
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( $post_class ); ?>>
	<?php get_template_part( 'template-parts/part/entry-header' ); ?>
	<?php get_template_part( 'template-parts/part/entry-footer', null, array( 'position' => 'above' ) ); ?>
	<div class="entry-content">
		<?php get_template_part( 'template-parts/part/entry-featured' ); ?>
		<?php
		the_content( \Fold\Template_Tags::continue_reading_text() );
		get_template_part( 'template-parts/part/entry-pagination' );
		?>
	</div>
	<div>
		<?php get_template_part( 'template-parts/part/entry-footer', null, array( 'position' => 'below' ) ); ?>
	</div>
</article>
<?php
/**
 * Fires after the post article, before the comments (singular and blog views).
 */
do_action( 'fold_after_entry' );

// If comments are open or we have at least one comment, load up the comment template.
if ( comments_open() || intval( get_comments_number() ) > 0 ) {
	comments_template();
}
