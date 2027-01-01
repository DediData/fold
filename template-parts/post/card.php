<?php
/**
 * Template part for a post in a listing card (blog, archives, search; ADR-0126).
 *
 * One link (the title) covers the whole card; the category chip stays a separate link above it.
 *
 * @package Fold
 * @link https://codex.wordpress.org/Template_Hierarchy
 */

$fold_card_permalink = get_permalink();
$fold_card_permalink = is_string( $fold_card_permalink ) ? $fold_card_permalink : '';
$fold_card_image     = '';
if ( has_post_thumbnail() && ! post_password_required() ) {
	// Decorative next to the title link: the attachment's own alt text, if any (no duplicate link name).
	// Loading and fetchpriority are left to WordPress, which keeps the first row of the main loop eager.
	$fold_card_image = wp_get_attachment_image(
		absint( get_post_thumbnail_id() ),
		'medium_large',
		false,
		array(
			'class'    => 'fold-card-image',
			'sizes'    => '(max-width: 575px) calc(100vw - 2rem), (max-width: 991px) 50vw, 24rem',
			'decoding' => 'async',
		)
	);
	$fold_card_image = is_string( $fold_card_image ) ? $fold_card_image : '';
}
$fold_card_category = '';
if ( 'post' === get_post_type() ) {
	$fold_card_categories = get_the_category();
	if ( isset( $fold_card_categories[0] ) && $fold_card_categories[0] instanceof WP_Term ) {
		$fold_card_category_link = get_category_link( $fold_card_categories[0] );
		if ( is_string( $fold_card_category_link ) && '' !== $fold_card_category_link ) {
			$fold_card_category = '<a class="fold-card-chip" href="' . esc_url( $fold_card_category_link ) . '" rel="category tag">' . esc_html( $fold_card_categories[0]->name ) . '</a>';
		}
	}
}
$fold_card_excerpt = \Fold\Template_Tags::card_excerpt();
$fold_card_classes = array( 'fold-card' );
if ( '' === $fold_card_image ) {
	$fold_card_classes[] = 'fold-card-no-image';
}
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( $fold_card_classes ); ?>>
	<?php if ( '' !== $fold_card_image ) { ?>
		<div class="fold-card-media">
			<?php echo $fold_card_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated and escaped by wp_get_attachment_image(). ?>
		</div>
	<?php } ?>
	<div class="fold-card-body">
		<?php
		if ( '' !== $fold_card_category ) {
			echo '<div class="fold-card-chips">' . wp_kses_post( $fold_card_category ) . '</div>';
		}
		?>
		<h2 class="entry-title fold-card-title" dir="auto"><?php echo wp_kses( \FOLD()::get_post_icon(), \Fold\Template_Tags::icon_allowed_html() ); ?><a class="fold-card-link" href="<?php echo esc_url( $fold_card_permalink ); ?>" rel="bookmark"><?php echo esc_html( get_the_title() ); ?></a></h2>
		<?php if ( '' !== $fold_card_excerpt ) { ?>
			<p class="entry-summary fold-card-excerpt" dir="auto"><?php echo esc_html( $fold_card_excerpt ); ?></p>
		<?php } ?>
		<?php
		$fold_card_meta = array();
		if ( 'post' === get_post_type() ) {
			$fold_card_date     = get_the_date();
			$fold_card_date_w3c = \Fold\Template_Tags::date_w3c();
			if ( is_string( $fold_card_date ) && '' !== $fold_card_date ) {
				$fold_card_meta[] = '<span class="fold-card-meta-item fold-card-date"><i class="fas fa-calendar" aria-hidden="true"></i><span class="screen-reader-text">' . esc_html__( 'Posted on', 'fold' ) . ' </span><time class="entry-date published" datetime="' . esc_attr( $fold_card_date_w3c ) . '">' . esc_html( $fold_card_date ) . '</time></span>';
			}
			if ( '' !== get_the_author() ) {
				$fold_card_meta[] = '<span class="fold-card-meta-item fold-card-author"><i class="fas fa-user" aria-hidden="true"></i><span class="screen-reader-text">' . esc_html__( 'Author', 'fold' ) . ' </span>' . esc_html( get_the_author() ) . '</span>';
			}
		}
		$fold_card_comments = (int) get_comments_number();
		if ( $fold_card_comments > 0 ) {
			$fold_card_meta[] = '<span class="fold-card-meta-item fold-card-comments"><i class="fas fa-comments" aria-hidden="true"></i><span class="screen-reader-text">' . esc_html__( 'Comments Number', 'fold' ) . ' </span>' . esc_html( number_format_i18n( $fold_card_comments ) ) . '</span>';
		}
		if ( array() !== $fold_card_meta ) {
			// Each item is built above from escaped parts.
			echo '<div class="entry-meta fold-card-meta">' . implode( '', $fold_card_meta ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
	</div>
</article>
