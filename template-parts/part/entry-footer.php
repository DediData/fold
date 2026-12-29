<?php
/**
 * Part for displaying the entry meta and tags.
 *
 * Called twice from the content templates: with `position` `above` (under the title, before the featured image)
 * and `below` (after the content). Each call prints only the parts the Customizer places there (ADR-0090),
 * and nothing at all when there is nothing to show.
 *
 * @package Fold
 */

$fold_position  = isset( $args['position'] ) && 'above' === $args['position'] ? 'above' : 'below';
$fold_tags_list = get_the_tag_list( '', ' ' );
$fold_tags_list = ( is_string( $fold_tags_list ) && ! is_archive() && ! is_front_page() && \Fold\Template_Tags::entry_part_position( 'tags' ) === $fold_position ) ? $fold_tags_list : '';
$fold_show_meta = \Fold\Template_Tags::entry_part_position( 'meta' ) === $fold_position;
$fold_id_number = get_the_ID();
$fold_id_number = is_int( $fold_id_number ) ? $fold_id_number : 0;
// Read-only count recorded by a statistics plugin (WP Statistics); the theme tracks nothing (ADR-0065).
$fold_visit_count = ( ! $fold_show_meta || is_front_page() ) ? '' : \Fold\Template_Tags::visit_count( $fold_id_number );
$fold_comments_on = $fold_show_meta && comments_open( $fold_id_number );
$fold_post_meta   = $fold_show_meta && ( is_single() || is_archive() );
if ( '' === $fold_tags_list && ! $fold_post_meta && '' === $fold_visit_count && ! $fold_comments_on ) {
	return;
}
// Above the content the meta comes first and the tags follow it; below, the tags close the article text.
$fold_sections = 'above' === $fold_position ? array( 'meta', 'tags' ) : array( 'tags', 'meta' );
?>
<footer class="entry-footer<?php echo 'above' === $fold_position ? ' entry-meta-above' : ''; ?>">
	<?php
	foreach ( $fold_sections as $fold_section ) {
		if ( 'tags' === $fold_section ) {
			if ( '' !== $fold_tags_list ) {
				?>
				<div class="tags-links">
					<span class="fas fa-tags fa-lg" title="<?php esc_attr_e( 'Tags', 'fold' ); ?>"></span>&nbsp;
					<?php echo wp_kses_post( $fold_tags_list ); ?>
				</div>
				<?php
			}
			continue;
		}
		if ( $fold_post_meta ) {
			$fold_author_id = intval( get_the_author_meta( 'ID' ) );
			// Get Categories for posts.
			$fold_categories_list = get_the_category_list( esc_html__( ', ', 'fold' ) );
			?>
			<div class="footer-item cat-links">
				<i class="fas fa-list-ul fa-lg" title="<?php esc_attr_e( 'Categories', 'fold' ); ?>" aria-hidden="true"></i>
				<?php echo wp_kses_post( $fold_categories_list ); ?>
			</div>
			<?php
			// An author without a display name would leave an empty link (R16).
			if ( '' !== get_the_author() ) :
				?>
				<div class="footer-item author-name">
					<i class="fas fa-user fa-lg" title="<?php esc_attr_e( 'Author', 'fold' ); ?>" aria-hidden="true"></i>
					<span class="author" title="<?php esc_attr_e( 'Author', 'fold' ); ?>">
						<a class="url fn n" href="<?php echo esc_url( get_author_posts_url( $fold_author_id ) ); ?>"><?php echo esc_html( get_the_author() ); ?></a>
					</span>
				</div>
			<?php endif; ?>
			<div class="footer-item">
				<?php FOLD()::posted_on(); ?>
				<?php
				if ( \Fold\Template_Tags::modified_later() ) {
					FOLD()::modified_on();
				}
				?>
			</div>
			<?php
		}//end if
		if ( '' !== $fold_visit_count ) {
			?>
			<div class="footer-item total-hits">
				<i class="fas fa-bar-chart fa-lg" title="<?php esc_attr_e( 'Total Hits', 'fold' ); ?>" aria-hidden="true"></i>
				<span class="stat-hits" title="<?php esc_attr_e( 'Total Hits', 'fold' ); ?>">
					<?php echo esc_html( $fold_visit_count ); ?>
				</span>
			</div>
			<?php
		}
		if ( $fold_comments_on ) {
			?>
			<div class="footer-item comments-number">
				<i class="fas fa-comments fa-lg" title="<?php esc_attr_e( 'Comments Number', 'fold' ); ?>" aria-hidden="true"></i>
				<span class="comments-count" title="<?php esc_attr_e( 'Comments Number', 'fold' ); ?>">
					<?php echo esc_html( (string) get_comments_number() ); ?>
				</span>
			</div>
			<?php
		}
	}//end foreach
	?>
</footer>
