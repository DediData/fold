<?php
/**
 * The template for displaying attachment pages.
 *
 * @package Fold
 */

get_header();
?>
<div class="container pb-1">
	<?php
	$sidebar_condition = is_active_sidebar( 'sidebar-1' );
	$extra_class       = '';
	if ( $sidebar_condition ) {
		$extra_class = ' col-md-8 col-lg-9 order-1 order-md-2 fold-with-sidebar';
		echo '<div class="row">';
	}
	?>
	<div id="primary" class="col-12<?php echo esc_attr( $extra_class ); ?>">
		<?php
		get_template_part( 'template-parts/sidebars/content-top-frontend' );
		get_template_part( 'template-parts/sidebars/content-top' );

		if ( have_posts() ) {
			while ( have_posts() ) {
				the_post();
				$attachment_id  = get_the_ID();
				$attachment_url = wp_get_attachment_url( $attachment_id );
				$mime_type      = get_post_mime_type( $attachment_id );
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( \Fold\Template_Tags::box_class( 'shadow rounded mb-3 p-3', 'fold-entry-plain mb-4' ) ); ?>>
					<header class="entry-header">
						<h1 class="entry-title"><?php echo esc_html( get_the_title() ); ?></h1>
					</header>
					<div class="entry-content">
						<?php
						if ( wp_attachment_is_image( $attachment_id ) ) {
							$caption        = wp_get_attachment_caption( $attachment_id );
							$attachment_alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
							$attachment_alt = is_string( $attachment_alt ) ? trim( wp_strip_all_tags( $attachment_alt ) ) : '';
							if ( '' === $attachment_alt ) {
								$attachment_alt = wp_strip_all_tags( get_the_title() );
							}
							echo '<figure class="attachment-image">';
							echo wp_get_attachment_image(
								$attachment_id,
								'full',
								false,
								array(
									'class'    => 'img-fluid',
									'alt'      => $attachment_alt,
									'loading'  => 'eager',
									'decoding' => 'async',
								)
							);
							if ( is_string( $caption ) && '' !== trim( $caption ) ) {
								echo '<figcaption class="mt-2">' . wp_kses_post( $caption ) . '</figcaption>';
							}
							echo '</figure>';
						} elseif (
							is_string( $attachment_url ) &&
							'' !== $attachment_url &&
							is_string( $mime_type ) &&
							0 === strpos( $mime_type, 'audio/' )
						) {
							echo wp_kses( wp_audio_shortcode( array( 'src' => $attachment_url ) ), \Fold\Template_Tags::media_allowed_html() );
						} elseif (
							is_string( $attachment_url ) &&
							'' !== $attachment_url &&
							is_string( $mime_type ) &&
							0 === strpos( $mime_type, 'video/' )
						) {
							echo wp_kses( wp_video_shortcode( array( 'src' => $attachment_url ) ), \Fold\Template_Tags::media_allowed_html() );
						} elseif ( is_string( $attachment_url ) && '' !== $attachment_url ) {
							?>
							<p><a href="<?php echo esc_url( $attachment_url ); ?>"><?php esc_html_e( 'View or download attachment', 'fold' ); ?></a></p>
							<?php
						}

						the_content();
						?>
					</div>
				</article>
				<?php
			}
		}

		get_template_part( 'template-parts/sidebars/content-bottom' );
		get_template_part( 'template-parts/sidebars/content-bottom-frontend' );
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
