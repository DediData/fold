<?php
/**
 * Part for displaying Header Carousel
 *
 * @package Fold
 */

/*
 * Heading hierarchy: the home/front slide captions in this part are
 * rendered before the page H1 (printed by index.php, archive.php or
 * entry-header.php), so they must not be headings themselves -- an
 * h4/h5 here skipped levels, and a multi-slide carousel would emit
 * one heading per slide. They now use <p> elements with the .h4/.h5
 * classes, which keep the caption appearance (see the matching
 * selectors in style.css). On singular views this carousel is instead
 * the owner of the page <h1> via print_title() in the branch below.
 */
$attachments      = get_uploaded_header_images();
$header_image     = get_custom_header();
$header_image_url = is_string( $header_image->url ) ? $header_image->url : '';
?>
<section class="main-slider">
<?php
if ( ( is_home() || is_front_page() ) && count( $attachments ) > 1 ) {
	?>
	<div id="HeaderCarousel" class="carousel rounded-bottom-3 slide shadow carousel-fade" data-bs-ride="carousel" data-bs-interval="8000">
		<div class="carousel-indicators d-none d-sm-flex">
			<?php
			$attachments_count = count( $attachments );
			for ( $counter = 0; $counter < $attachments_count; $counter++ ) {
				?>
				<button type="button" data-bs-target="#HeaderCarousel" data-bs-slide-to="<?php echo esc_attr( (string) $counter ); ?>" <?php echo 0 === $counter ? ' class="shadow-sm active"' : ' class="shadow-sm"'; ?> <?php echo 0 === $counter ? ' aria-current="true"' : ''; ?> aria-label="<?php esc_attr_e( 'Slide', 'fold' ); ?> <?php echo esc_attr( (string) $counter ); ?>"></button>
				<?php
			}
			?>
		</div>
		<div class="carousel-inner rounded-bottom-3">
			<?php
			$counter = 1;
			foreach ( $attachments as $attachment ) {
				if ( ! is_array( $attachment ) ) {
					continue;
				}
				$attachment_attachment_id = array_key_exists( 'attachment_id', $attachment ) ? $attachment['attachment_id'] : '';
				$attachment_attachment_id = is_numeric( $attachment_attachment_id ) ? intval( $attachment_attachment_id ) : 0;
				$img_src                  = wp_get_attachment_image_url( $attachment_attachment_id, 'full' );
				$img_src                  = is_string( $img_src ) ? $img_src : '';
				$img_srcset               = wp_get_attachment_image_srcset( $attachment_attachment_id, 'full' );
				$img_srcset               = is_string( $img_srcset ) ? $img_srcset : '';

				/*
				http://localhost/!!wordpress/wp-content/uploads/2018/09/wp1-300x120.jpg 300w,
				http://localhost/!!wordpress/wp-content/uploads/2018/09/wp1-600x240.jpg 600w,
				http://localhost/!!wordpress/wp-content/uploads/2018/09/wp1-768x307.jpg 768w,
				http://localhost/!!wordpress/wp-content/uploads/2018/09/wp1.jpg 1000w"
				*/
				$sizes      = wp_get_attachment_image_sizes( $attachment_attachment_id, 'full' );
				$sizes      = is_string( $sizes ) ? $sizes : '';
				$attachment = wp_prepare_attachment_for_js( $attachment_attachment_id );

				$image_data = wp_get_attachment_image_src( $attachment_attachment_id, 'full' );
				$width      = '100%';
				$height     = 'auto';
				if ( is_array( $image_data ) ) {
					$width  = strval( $image_data[1] );
					$height = strval( $image_data[2] );
				}
				?>
				<div class="carousel-item<?php echo 1 === $counter ? ' active' : ''; ?>" role="group" aria-roledescription="slide" aria-label="<?php /* translators: %s: Slide Number */ printf( esc_html__( 'Slide %s', 'fold' ), esc_attr( strval( $counter ) ) ); ?>">
				<?php
				if ( is_array( $attachment ) ) {
					$slide_alt_text = \Fold\Theme_Service::get_image_alt_text(
						array(
							isset( $attachment['alt'] ) ? $attachment['alt'] : '',
							isset( $attachment['title'] ) ? $attachment['title'] : '',
							isset( $attachment['caption'] ) ? $attachment['caption'] : '',
							isset( $attachment['description'] ) ? $attachment['description'] : '',
						),
						/* translators: %s: Slide number. */
						sprintf( __( 'Header slide %s image', 'fold' ), strval( $counter ) )
					);
					?>
					<div class="rounded-bottom-3 overlay"></div>
					<img <?php echo 1 === $counter ? 'fetchpriority="high"' : 'loading="lazy"'; ?> class="rounded-bottom-3 w-100 slide-<?php echo esc_attr( strval( $counter ) ); ?>" src="<?php echo esc_url( $img_src ); ?>" srcset="<?php echo esc_attr( $img_srcset ); ?>" sizes="<?php echo esc_attr( $sizes ); ?>" width="<?php echo esc_attr( $width ); ?>" height="<?php echo esc_attr( $height ); ?>" title="<?php echo esc_attr( isset( $attachment['title'] ) ? $attachment['title'] : '' ); ?>" alt="<?php echo esc_attr( $slide_alt_text ); ?>" />
					<?php
				}
				if ( display_header_text() ) {
					?>
					<div class="carousel-caption">
					<?php
					if ( isset( $attachment['title'] ) ) {
						?>
						<p class="h4">
							<a href="<?php echo esc_url( $attachment['alt'] ); ?>" title="<?php echo esc_attr( $attachment['title'] ); ?>"><?php echo esc_html( $attachment['title'] ); ?></a>
						</p>
						<?php
					}
					if ( isset( $attachment['caption'] ) ) {
						?>
						<p class="h5 d-none d-sm-block"><?php echo esc_html( $attachment['caption'] ); ?></p>
						<?php
					}
					if ( isset( $attachment['description'] ) ) {
						?>
						<p class="d-none d-md-inline-block"><?php echo esc_html( $attachment['description'] ); ?></p>
						<?php
					}
					?>
					</div>
					<?php
				}//end if
				?>
				</div>
				<?php
				$counter++;
			}//end foreach
			?>
		</div>
		<button class="carousel-control-prev" type="button" data-bs-target="#HeaderCarousel" data-bs-slide="prev" role="button">
			<span class="carousel-control-prev-icon" aria-hidden="true"></span>
			<span class="visually-hidden"><?php esc_html_e( 'Previous', 'fold' ); ?></span>
		</button>
		<button class="carousel-control-next" type="button" data-bs-target="#HeaderCarousel" data-bs-slide="next" role="button">
			<span class="carousel-control-next-icon" aria-hidden="true"></span>
			<span class="visually-hidden"><?php esc_html_e( 'Next', 'fold' ); ?></span>
		</button>
	</div>
	<?php
} elseif ( ( is_home() || is_front_page() ) && '' !== $header_image_url ) {
	?>
	<div id="HeaderCarousel" class="carousel rounded-bottom-3 slide shadow carousel-fade" data-bs-ride="carousel" data-bs-interval="8000">
		<div class="carousel-inner rounded-bottom-3">
			<div class="carousel-item active rounded-bottom-3">
				<div class="overlay"></div>
				<?php
				if ( has_custom_header() ) {
					the_custom_header_markup();
				} else {
					$theme_mod_default_header_background = get_stylesheet_directory_uri() . '/assets/images/header-bg.webp';
					$theme_mod_default_header_300        = get_stylesheet_directory_uri() . '/assets/images/header-bg-300.webp';
					$theme_mod_default_header_600        = get_stylesheet_directory_uri() . '/assets/images/header-bg-600.webp';
					$theme_mod_default_header_768        = get_stylesheet_directory_uri() . '/assets/images/header-bg-768.webp';
					$header_alt_text                     = \Fold\Theme_Service::get_image_alt_text( array( get_bloginfo( 'name' ), get_bloginfo( 'description' ), get_the_title() ), __( 'Home page header image', 'fold' ) );
					?>
					<img decoding="async" fetchpriority="high" class="rounded-bottom-3 w-100 slide-1" width="1000" height="auto" src="<?php echo esc_url( $theme_mod_default_header_background ); ?>" srcset="<?php echo esc_url( $theme_mod_default_header_background ); ?> 1000w, <?php echo esc_url( $theme_mod_default_header_600 ); ?> 600w, <?php echo esc_url( $theme_mod_default_header_300 ); ?> 300w, <?php echo esc_url( $theme_mod_default_header_768 ); ?> 768w" sizes="(max-width: 1000px) 100vw, 1000px" title="<?php the_title_attribute(); ?>" alt="<?php echo esc_attr( $header_alt_text ); ?>" />
					<?php
				}
				if ( display_header_text() ) {
					?>
					<div class="carousel-caption">
						<p class="h4"><?php echo esc_html( get_bloginfo() ); ?></p>
						<p class="h5 d-none d-sm-block"><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p>
					</div>
				<?php
				}
				?>
			</div>
		</div>
	</div>
	<?php
} elseif ( is_category() ) {
	$category_image_id = get_term_meta( get_queried_object_id(), 'category-image', true );
	$category_image_id = is_numeric( $category_image_id ) ? intval( $category_image_id ) : 0;
	$queried_object    = get_queried_object();
	$category_name     = is_object( $queried_object ) && isset( $queried_object->name ) && is_string( $queried_object->name ) ? $queried_object->name : '';
	?>
	<div id="HeaderCarousel" class="carousel rounded-bottom-3 slide shadow carousel-fade" data-bs-ride="carousel" data-bs-interval="8000">
		<div class="carousel-inner rounded-bottom-3">
			<div class="carousel-item active">
				<div class="rounded-bottom-3 overlay"></div>
				<?php
				if (
					'yes' === get_theme_mod( 'display_featured_in_header', 'no' ) &&
					( ! function_exists( 'is_woocommerce' ) || ! is_woocommerce() )
				) {
					// wp_get_attachment_image($image_id, 'full', false, array('class' => 'category-header'));
					$img_src    = wp_get_attachment_image_url( $category_image_id, 'full' );
					$img_src    = is_string( $img_src ) ? $img_src : '';
					$img_srcset = wp_get_attachment_image_srcset( $category_image_id, 'full' );
					$img_srcset = is_string( $img_srcset ) ? $img_srcset : '';
					$sizes      = '';
					if ( '' !== $img_srcset ) {
						$sizes = wp_get_attachment_image_sizes( $category_image_id, 'full' );
					}
					$sizes      = '' !== $img_srcset && is_string( $sizes ) ? $sizes : '';
					$image_data = wp_get_attachment_image_src( $category_image_id, 'full' );
					$width      = '100%';
					$height     = 'auto';
					if ( is_array( $image_data ) ) {
						$width  = strval( $image_data[1] );
						$height = strval( $image_data[2] );
					}
					$category_image_alt = get_post_meta( $category_image_id, '_wp_attachment_image_alt', true );
					$category_image_alt = is_string( $category_image_alt ) ? $category_image_alt : '';
					$header_alt_text    = \Fold\Theme_Service::get_image_alt_text( array( $category_image_alt, $category_name, get_the_archive_title(), get_the_title() ), __( 'Category header image', 'fold' ) );
					?>
					<img decoding="async" fetchpriority="high" class="rounded-bottom-3 w-100 slide-1" src="<?php echo esc_url( $img_src ); ?>" srcset="<?php echo esc_attr( $img_srcset ); ?>" sizes="<?php echo esc_attr( $sizes ); ?>" width="<?php echo esc_attr( $width ); ?>" height="<?php echo esc_attr( $height ); ?>" title="<?php the_title_attribute(); ?>" alt="<?php echo esc_attr( $header_alt_text ); ?>" />
					<?php
				} else {
					$theme_mod_default_header_background = get_theme_mod( 'default_header_background', get_stylesheet_directory_uri() . '/assets/images/header-bg.webp' );
					$theme_mod_default_header_background = is_string( $theme_mod_default_header_background ) ? $theme_mod_default_header_background : get_stylesheet_directory_uri() . '/assets/images/header-bg.webp';
					if ( '' === $theme_mod_default_header_background ) {
						$theme_mod_default_header_background = get_stylesheet_directory_uri() . '/assets/images/header-bg.webp';
					}
					$attachment_id = attachment_url_to_postid( $theme_mod_default_header_background );
					if ( 0 !== $attachment_id ) {
						$img_src    = wp_get_attachment_image_url( $attachment_id, 'full' );
						$img_src    = is_string( $img_src ) ? $img_src : '';
						$img_srcset = wp_get_attachment_image_srcset( $attachment_id, 'full' );
						$img_srcset = is_string( $img_srcset ) ? $img_srcset : '';
						$sizes      = wp_get_attachment_image_sizes( $attachment_id, 'full' );
						$sizes      = is_string( $sizes ) ? $sizes : '';
						$image_data = wp_get_attachment_image_src( $attachment_id, 'full' );
						$width      = '100%';
						$height     = 'auto';
						if ( is_array( $image_data ) ) {
							$width  = strval( $image_data[1] );
							$height = strval( $image_data[2] );
						}
						$attachment_alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
						$attachment_alt = is_string( $attachment_alt ) ? $attachment_alt : '';
						$header_alt_text = \Fold\Theme_Service::get_image_alt_text( array( $attachment_alt, $category_name, get_the_archive_title(), get_the_title() ), __( 'Category header image', 'fold' ) );
						?>
						<img decoding="async" fetchpriority="high" class="rounded-bottom-3 w-100 slide-1" src="<?php echo esc_url( $img_src ); ?>" srcset="<?php echo esc_attr( $img_srcset ); ?>" sizes="<?php echo esc_attr( $sizes ); ?>" width="<?php echo esc_attr( $width ); ?>" height="<?php echo esc_attr( $height ); ?>" title="<?php the_title_attribute(); ?>" alt="<?php echo esc_attr( $header_alt_text ); ?>" />
						<?php
					} else {
						$theme_mod_default_header_300 = get_stylesheet_directory_uri() . '/assets/images/header-bg-300.webp';
						$theme_mod_default_header_600 = get_stylesheet_directory_uri() . '/assets/images/header-bg-600.webp';
						$theme_mod_default_header_768 = get_stylesheet_directory_uri() . '/assets/images/header-bg-768.webp';
						$header_alt_text              = \Fold\Theme_Service::get_image_alt_text( array( $category_name, get_the_archive_title(), get_the_title() ), __( 'Category header image', 'fold' ) );
						?>
						<img decoding="async" fetchpriority="high" class="rounded-bottom-3 w-100 slide-1" width="1000" height="auto" src="<?php echo esc_url( $theme_mod_default_header_background ); ?>" srcset="<?php echo esc_url( $theme_mod_default_header_background ); ?> 1000w, <?php echo esc_url( $theme_mod_default_header_600 ); ?> 600w, <?php echo esc_url( $theme_mod_default_header_300 ); ?> 300w, <?php echo esc_url( $theme_mod_default_header_768 ); ?> 768w" sizes="(max-width: 1000px) 100vw, 1000px" title="<?php the_title_attribute(); ?>" alt="<?php echo esc_attr( $header_alt_text ); ?>" />
						<?php
					}//end if
				}//end if
				?>
				<?php // Category archives normally get their <h1> from archive.php (header.php does not load this carousel there); print_title() here is only a fallback for direct use of this part. ?>
				<div class="carousel-caption"><?php \Fold\Theme_Service::print_title(); ?></div>
			</div>
		</div>
	</div>
	<?php
} else {
	?>
	<div id="HeaderCarousel" class="carousel rounded-bottom-3 slide shadow carousel-fade" data-bs-ride="carousel" data-bs-interval="8000">
		<div class="carousel-inner rounded-bottom-3">
			<div class="carousel-item active">
				<div class="rounded-bottom-3 overlay"></div>
				<?php
				if (
					'yes' === get_theme_mod( 'display_featured_in_header', 'no' ) &&
					has_post_thumbnail() &&
					( ! function_exists( 'is_woocommerce' ) || ! is_woocommerce() )
				) {
					$post_thumbnail_id         = get_post_thumbnail_id();
					$post_thumbnail_id         = is_numeric( $post_thumbnail_id ) ? intval( $post_thumbnail_id ) : 0;
					$featured_image_alt        = 0 !== $post_thumbnail_id ? get_post_meta( $post_thumbnail_id, '_wp_attachment_image_alt', true ) : '';
					$featured_image_alt        = is_string( $featured_image_alt ) ? $featured_image_alt : '';
					$site_name                 = get_bloginfo( 'name' );
					$site_name                 = is_string( $site_name ) ? trim( $site_name ) : '';
					/* translators: %s: Site name. */
					$featured_image_fallback   = '' !== $site_name ? sprintf( __( 'Featured image for %s', 'fold' ), $site_name ) : __( 'Featured image', 'fold' );
					$featured_alt_text         = \Fold\Theme_Service::get_image_alt_text( array( $featured_image_alt, get_the_title() ), $featured_image_fallback );
					the_post_thumbnail(
						'full',
						array(
							'class'   => 'rounded-bottom-3 w-100 slide-1 featured-media',
							'alt'     => $featured_alt_text,
							'title'   => get_the_title(),
							'loading' => 'eager',
						)
					);
				} else {
					$theme_mod_default_header_background = get_theme_mod( 'default_header_background', get_stylesheet_directory_uri() . '/assets/images/header-bg.webp' );
					$theme_mod_default_header_background = is_string( $theme_mod_default_header_background ) ? $theme_mod_default_header_background : get_stylesheet_directory_uri() . '/assets/images/header-bg.webp';
					if ( '' === $theme_mod_default_header_background ) {
						$theme_mod_default_header_background = get_stylesheet_directory_uri() . '/assets/images/header-bg.webp';
					}
					$attachment_id = attachment_url_to_postid( $theme_mod_default_header_background );
					if ( 0 !== $attachment_id ) {
						$img_src    = wp_get_attachment_image_url( $attachment_id, 'full' );
						$img_src    = is_string( $img_src ) ? $img_src : '';
						$img_srcset = wp_get_attachment_image_srcset( $attachment_id, 'full' );
						$img_srcset = is_string( $img_srcset ) ? $img_srcset : '';
						$sizes      = '';
						if ( '' !== $img_srcset ) {
							$sizes = wp_get_attachment_image_sizes( $attachment_id, 'full' );
						}
						$sizes      = '' !== $img_srcset && is_string( $sizes ) ? $sizes : '';
						$image_data = wp_get_attachment_image_src( $attachment_id, 'full' );
						$width      = '100%';
						$height     = 'auto';
						if ( is_array( $image_data ) ) {
							$width  = strval( $image_data[1] );
							$height = strval( $image_data[2] );
						}
						$attachment_alt        = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
						$attachment_alt        = is_string( $attachment_alt ) ? $attachment_alt : '';
						$header_alt_text       = \Fold\Theme_Service::get_image_alt_text( array( $attachment_alt, get_the_title(), get_bloginfo( 'name' ) ), __( 'Post header image', 'fold' ) );
						?>
						<img decoding="async" fetchpriority="high" class="rounded-bottom-3 w-100 slide-1" src="<?php echo esc_url( $img_src ); ?>" srcset="<?php echo esc_attr( $img_srcset ); ?>" sizes="<?php echo esc_attr( $sizes ); ?>" width="<?php echo esc_attr( $width ); ?>" height="<?php echo esc_attr( $height ); ?>" title="<?php the_title_attribute(); ?>" alt="<?php echo esc_attr( $header_alt_text ); ?>" />
						<?php
					} else {
						$theme_mod_default_header_300 = get_stylesheet_directory_uri() . '/assets/images/header-bg-300.webp';
						$theme_mod_default_header_600 = get_stylesheet_directory_uri() . '/assets/images/header-bg-600.webp';
						$theme_mod_default_header_768 = get_stylesheet_directory_uri() . '/assets/images/header-bg-768.webp';
						$header_alt_text              = \Fold\Theme_Service::get_image_alt_text( array( get_the_title(), get_bloginfo( 'name' ) ), __( 'Post header image', 'fold' ) );
						?>
						<img decoding="async" fetchpriority="high" class="rounded-bottom-3 w-100 slide-1" width="1000" height="auto" src="<?php echo esc_url( $theme_mod_default_header_background ); ?>" srcset="<?php echo esc_url( $theme_mod_default_header_background ); ?> 1000w, <?php echo esc_url( $theme_mod_default_header_600 ); ?> 600w, <?php echo esc_url( $theme_mod_default_header_300 ); ?> 300w, <?php echo esc_url( $theme_mod_default_header_768 ); ?> 768w" sizes="(max-width: 1000px) 100vw, 1000px" title="<?php the_title_attribute(); ?>" alt="<?php echo esc_attr( $header_alt_text ); ?>" />
						<?php
					}//end if
				}//end if
				?>
				<?php
				/*
				 * Heading hierarchy: on singular views print_title() prints
				 * the page's single <h1> here and entry-header.php prints
				 * none on those views. On search results index.php prints
				 * the <h1> instead, so print_title() must not run here or
				 * the page would have two <h1> elements.
				 */
				if ( is_singular() ) {
					?>
					<div class="carousel-caption"><?php \Fold\Theme_Service::print_title(); ?></div>
					<?php
				}
				?>
			</div>
		</div>
	</div>
	<?php
}//end if
?>
</section>
