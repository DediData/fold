<?php
/**
 * Part for displaying Header Carousel
 *
 * @package Fold
 */

// Slides in order (ADR-0020); Header Media images until the slide list is edited.
// Only the home/front page can show the slideshow, so other pages skip the slide lookup (ADR-0050).
$is_home_header   = is_home() || is_front_page();
$attachments      = array_map(
	static function ( $attachment_id ) {
		return array( 'attachment_id' => $attachment_id );
	},
	$is_home_header ? \Fold\Header_Slides::get_slide_ids() : array()
);
$header_image     = get_custom_header();
$header_image_url = is_object( $header_image ) && isset( $header_image->url ) && is_string( $header_image->url ) ? $header_image->url : '';
// Size of the bundled header background: known for the parent theme's file, read from disk only for a child theme's copy.
$default_header_image_path = get_theme_file_path( '/assets/images/header-bg.webp' );
if ( get_template_directory() . '/assets/images/header-bg.webp' === $default_header_image_path ) {
	$default_header_image_data = array( 1000, 250 );
} else {
	$default_header_image_data = is_readable( $default_header_image_path ) ? getimagesize( $default_header_image_path ) : false;
}
$default_header_dimension_attributes = array();
if (
	is_array( $default_header_image_data ) &&
	isset( $default_header_image_data[0], $default_header_image_data[1] ) &&
	0 < (int) $default_header_image_data[0] &&
	0 < (int) $default_header_image_data[1]
) {
	$default_header_dimension_attributes = array(
		'width'  => absint( $default_header_image_data[0] ),
		'height' => absint( $default_header_image_data[1] ),
	);
}
?>
<section class="main-slider">
<?php
$is_slideshow = $is_home_header &&
	count( $attachments ) > 1 &&
	! is_random_header_image( 'uploaded' ) &&
	!( is_header_video_active() && has_header_video() );
// One fetchpriority=high image per page: the first slide, or the header image when no featured image starts the content (ADR-0081).
$header_priority = \Fold\Template_Tags::begin_header_images( $is_slideshow );
if ( $is_slideshow ) {
	?>
	<div id="HeaderCarousel" class="carousel rounded-bottom-3 slide shadow carousel-fade" data-bs-interval="8000">
		<div class="carousel-indicators d-none d-sm-flex">
			<?php
			$attachments_count = count( $attachments );
			for ( $counter = 0; $counter < $attachments_count; $counter++ ) {
				?>
				<button type="button" data-bs-target="#HeaderCarousel" data-bs-slide-to="<?php echo esc_attr( (string) $counter ); ?>" <?php echo 0 === $counter ? ' class="shadow-sm active"' : ' class="shadow-sm"'; ?> <?php echo 0 === $counter ? ' aria-current="true"' : ''; ?> aria-label="<?php /* translators: %d: Slide number */ printf( esc_attr__( 'Go to slide %d', 'fold' ), esc_attr( (string) ( $counter + 1 ) ) ); ?>"></button>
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
				// The slide must still be an attachment (a cached post lookup, not the media-modal payload).
				$is_attachment = 'attachment' === get_post_type( $attachment_attachment_id );
				// Slide settings (ADR-0016): title link, new tab, alignment; legacy link in alt is handled there.
				$slide_settings = \Fold\Header_Slides::get_settings( $attachment_attachment_id );
				$attachment_url = $slide_settings['link'];
				$attachment_alt = $slide_settings['alt'];
				$caption_class  = 'carousel-caption';
				if ( 'start' === $slide_settings['align'] || 'end' === $slide_settings['align'] ) {
					$caption_class .= ' text-' . $slide_settings['align'];
				}
				/**
				 * Filters the classes of a header slide caption.
				 *
				 * @param string               $caption_class  Classes.
				 * @param array<string,string> $slide_settings Slide settings.
				 * @param int                  $attachment_id  Attachment ID.
				 */
				$caption_class = (string) apply_filters( 'fold_header_slide_caption_class', $caption_class, $slide_settings, $attachment_attachment_id );
				/**
				 * Filters extra HTML attributes of a header slide item (for example data-bs-interval, class, style).
				 *
				 * @param array<string,string> $item_attributes Attribute name => value.
				 * @param array<string,string> $slide_settings  Slide settings.
				 * @param int                  $attachment_id   Attachment ID.
				 */
				$item_attributes = apply_filters( 'fold_header_slide_item_attributes', array(), $slide_settings, $attachment_attachment_id );
				$item_attributes = is_array( $item_attributes ) ? $item_attributes : array();
				$item_class      = isset( $item_attributes['class'] ) && is_string( $item_attributes['class'] ) ? ' ' . $item_attributes['class'] : '';
				unset( $item_attributes['class'] );
				$item_extra_attributes = array();
				foreach ( $item_attributes as $item_attribute_name => $item_attribute_value ) {
					if ( is_string( $item_attribute_name ) && 1 === preg_match( '/\A[a-z][a-z0-9-]*\z/', $item_attribute_name ) && is_scalar( $item_attribute_value ) ) {
						$item_extra_attributes[ $item_attribute_name ] = (string) $item_attribute_value;
					}
				}

				$image_data          = wp_get_attachment_image_src( $attachment_attachment_id, 'full' );
				$dimension_attributes = array();
				if (
					is_array( $image_data ) &&
					isset( $image_data[1], $image_data[2] ) &&
					is_numeric( $image_data[1] ) &&
					is_numeric( $image_data[2] ) &&
					0 < (int) $image_data[1] &&
					0 < (int) $image_data[2]
				) {
					$dimension_attributes = array(
						'width'  => absint( $image_data[1] ),
						'height' => absint( $image_data[2] ),
					);
				}
				?>
				<div class="carousel-item<?php echo esc_attr( ( 1 === $counter ? ' active' : '' ) . $item_class ); ?>"<?php \Fold\Template_Tags::the_attributes( $item_extra_attributes ); ?> role="group" aria-roledescription="slide" aria-label="<?php /* translators: %s: Slide Number */ echo esc_attr( sprintf( __( 'Slide %s', 'fold' ), number_format_i18n( $counter ) ) ); ?>">
				<?php
				if ( $is_attachment && '' !== $img_src ) {
					?>
					<div class="rounded-bottom-3 overlay"></div>
					<img <?php echo 1 === $counter ? 'fetchpriority="high"' : 'loading="lazy"'; ?> class="rounded-bottom-3 w-100 slide-<?php echo esc_attr( strval( $counter ) ); ?>" src="<?php echo esc_url( $img_src ); ?>" srcset="<?php echo esc_attr( $img_srcset ); ?>" sizes="<?php echo esc_attr( $sizes ); ?>" <?php \Fold\Template_Tags::the_attributes( $dimension_attributes ); ?> title="<?php echo esc_attr( $slide_settings['title'] ); ?>" alt="<?php echo esc_attr( $attachment_alt ); ?>" />
					<?php
				}
				if ( display_header_text() ) {
					?>
					<div class="<?php echo esc_attr( $caption_class ); ?>">
					<?php
					if ( '' !== $slide_settings['title'] ) {
						?>
						<p class="h4 carousel-caption-title">
							<?php if ( '' !== $attachment_url ) { ?>
								<a href="<?php echo esc_url( $attachment_url ); ?>" title="<?php echo esc_attr( $slide_settings['title'] ); ?>"<?php echo '1' === $slide_settings['new_tab'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $slide_settings['title'] ); ?></a>
							<?php } else { ?>
								<?php echo esc_html( $slide_settings['title'] ); ?>
							<?php } ?>
						</p>
						<?php
					}
					if ( '' !== $slide_settings['subtitle'] ) {
						?>
						<p class="h5 carousel-caption-subtitle d-none d-sm-block"><?php echo esc_html( $slide_settings['subtitle'] ); ?></p>
						<?php
					}
					if ( '' !== $slide_settings['text'] ) {
						?>
						<p class="carousel-caption-text d-none d-md-inline-block"><?php echo esc_html( $slide_settings['text'] ); ?></p>
						<?php
					}
					/**
					 * Fires at the end of a header slide caption.
					 *
					 * @param array<string,string> $slide_settings Slide settings.
					 * @param int                  $attachment_id  Attachment ID.
					 */
					do_action( 'fold_header_slide_caption_end', $slide_settings, $attachment_attachment_id );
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
		<button class="carousel-rotation-control btn btn-sm btn-dark position-absolute bottom-0 m-2 z-3" type="button" hidden aria-controls="HeaderCarousel" data-fold-pause-label="<?php esc_attr_e( 'Pause slideshow', 'fold' ); ?>" data-fold-resume-label="<?php esc_attr_e( 'Resume slideshow', 'fold' ); ?>" aria-label="<?php esc_attr_e( 'Pause slideshow', 'fold' ); ?>" title="<?php esc_attr_e( 'Pause slideshow', 'fold' ); ?>"><i class="fas fa-pause" aria-hidden="true"></i></button>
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
} elseif (
	( is_home() || is_front_page() ) &&
	( '' !== $header_image_url || ( is_header_video_active() && has_header_video() ) )
) {
	?>
	<div id="HeaderCarousel" class="carousel rounded-bottom-3 slide shadow carousel-fade" data-bs-interval="8000">
		<div class="carousel-inner rounded-bottom-3">
			<div class="carousel-item active rounded-bottom-3">
				<div class="overlay"></div>
				<?php
				if ( has_custom_header() ) {
					the_custom_header_markup();
				} else {
					$theme_mod_default_header_background = get_theme_file_uri( '/assets/images/header-bg.webp' );
					$theme_mod_default_header_300        = get_theme_file_uri( '/assets/images/header-bg-300.webp' );
					$theme_mod_default_header_600        = get_theme_file_uri( '/assets/images/header-bg-600.webp' );
					$theme_mod_default_header_768        = get_theme_file_uri( '/assets/images/header-bg-768.webp' );
					?>
					<img decoding="async"<?php echo $header_priority ? ' fetchpriority="high"' : ''; ?> class="rounded-bottom-3 w-100 slide-1"<?php \Fold\Template_Tags::the_attributes( $default_header_dimension_attributes ); ?> src="<?php echo esc_url( $theme_mod_default_header_background ); ?>" srcset="<?php echo esc_url( $theme_mod_default_header_background ); ?> 1000w, <?php echo esc_url( $theme_mod_default_header_600 ); ?> 600w, <?php echo esc_url( $theme_mod_default_header_300 ); ?> 300w, <?php echo esc_url( $theme_mod_default_header_768 ); ?> 768w" sizes="(max-width: 1000px) 100vw, 1000px" alt="" />
					<?php
				}
				if ( display_header_text() ) {
					?>
					<div class="carousel-caption">
						<p class="h4 carousel-caption-title"><?php echo esc_html( get_bloginfo() ); ?></p>
						<p class="h5 carousel-caption-subtitle d-none d-sm-block"><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p>
					</div>
				<?php } ?>
			</div>
		</div>
	</div>
	<?php
} elseif ( is_category() ) {
	// The category image is set and stored by Pro; core asks for it through a filter (ADR-0066).
	$category_image_id = apply_filters( 'fold_category_header_image_id', 0, get_queried_object_id() );
	$category_image_id = is_numeric( $category_image_id ) ? intval( $category_image_id ) : 0;
	?>
	<div id="HeaderCarousel" class="carousel rounded-bottom-3 slide shadow carousel-fade" data-bs-interval="8000">
		<div class="carousel-inner rounded-bottom-3">
			<div class="carousel-item active">
				<div class="rounded-bottom-3 overlay"></div>
				<?php
				if (
					'yes' === get_theme_mod( 'display_featured_in_header', 'no' ) &&
					0 < $category_image_id &&
					wp_attachment_is_image( $category_image_id ) &&
					( ! function_exists( 'is_woocommerce' ) || ! is_woocommerce() )
				) {
					// wp_get_attachment_image($image_id, 'full', false, array('class' => 'category-header'));
					$category_image_alt = get_post_meta( $category_image_id, '_wp_attachment_image_alt', true );
					$category_image_alt = is_string( $category_image_alt ) ? $category_image_alt : '';
					$img_src    = wp_get_attachment_image_url( $category_image_id, 'full' );
					$img_src    = is_string( $img_src ) ? $img_src : '';
					$img_srcset = wp_get_attachment_image_srcset( $category_image_id, 'full' );
					$img_srcset = is_string( $img_srcset ) ? $img_srcset : '';
					$sizes      = '';
					if ( '' !== $img_srcset ) {
						$sizes = wp_get_attachment_image_sizes( $category_image_id, 'full' );
					}
					$sizes      = '' !== $img_srcset && is_string( $sizes ) ? $sizes : '';
					$image_data           = wp_get_attachment_image_src( $category_image_id, 'full' );
					$dimension_attributes = array();
					if (
						is_array( $image_data ) &&
						isset( $image_data[1], $image_data[2] ) &&
						is_numeric( $image_data[1] ) &&
						is_numeric( $image_data[2] ) &&
						0 < (int) $image_data[1] &&
						0 < (int) $image_data[2]
					) {
						$dimension_attributes = array(
							'width'  => absint( $image_data[1] ),
							'height' => absint( $image_data[2] ),
						);
					}
					?>
					<img decoding="async"<?php echo $header_priority ? ' fetchpriority="high"' : ''; ?> class="rounded-bottom-3 w-100 slide-1" src="<?php echo esc_url( $img_src ); ?>" srcset="<?php echo esc_attr( $img_srcset ); ?>" sizes="<?php echo esc_attr( $sizes ); ?>" <?php \Fold\Template_Tags::the_attributes( $dimension_attributes ); ?> alt="<?php echo esc_attr( $category_image_alt ); ?>" />
					<?php
				} else {
					$theme_mod_default_header_background = get_theme_mod( 'default_header_background', get_theme_file_uri( '/assets/images/header-bg.webp' ) );
					$theme_mod_default_header_background = is_string( $theme_mod_default_header_background ) ? $theme_mod_default_header_background : get_theme_file_uri( '/assets/images/header-bg.webp' );
					if ( '' === $theme_mod_default_header_background ) {
						$theme_mod_default_header_background = get_theme_file_uri( '/assets/images/header-bg.webp' );
					}
					$attachment_id = \Fold\Template_Tags::header_background_attachment_id( $theme_mod_default_header_background );
					if ( 0 !== $attachment_id ) {
						$img_src    = wp_get_attachment_image_url( $attachment_id, 'full' );
						$img_src    = is_string( $img_src ) ? $img_src : '';
						$img_srcset = wp_get_attachment_image_srcset( $attachment_id, 'full' );
						$img_srcset = is_string( $img_srcset ) ? $img_srcset : '';
						$sizes      = wp_get_attachment_image_sizes( $attachment_id, 'full' );
						$sizes      = is_string( $sizes ) ? $sizes : '';
						$image_data           = wp_get_attachment_image_src( $attachment_id, 'full' );
						$dimension_attributes = array();
						if (
							is_array( $image_data ) &&
							isset( $image_data[1], $image_data[2] ) &&
							is_numeric( $image_data[1] ) &&
							is_numeric( $image_data[2] ) &&
							0 < (int) $image_data[1] &&
							0 < (int) $image_data[2]
						) {
							$dimension_attributes = array(
								'width'  => absint( $image_data[1] ),
								'height' => absint( $image_data[2] ),
							);
						}
						?>
						<img decoding="async"<?php echo $header_priority ? ' fetchpriority="high"' : ''; ?> class="rounded-bottom-3 w-100 slide-1" src="<?php echo esc_url( $img_src ); ?>" srcset="<?php echo esc_attr( $img_srcset ); ?>" sizes="<?php echo esc_attr( $sizes ); ?>" <?php \Fold\Template_Tags::the_attributes( $dimension_attributes ); ?> alt="" />
						<?php
					} else {
						$theme_mod_default_header_300 = get_theme_file_uri( '/assets/images/header-bg-300.webp' );
						$theme_mod_default_header_600 = get_theme_file_uri( '/assets/images/header-bg-600.webp' );
						$theme_mod_default_header_768 = get_theme_file_uri( '/assets/images/header-bg-768.webp' );
						$is_default_header_background = $theme_mod_default_header_background === get_theme_file_uri( '/assets/images/header-bg.webp' );
						$dimension_attributes         = $is_default_header_background ? $default_header_dimension_attributes : array();
						$responsive_attributes        = array();
						if ( $is_default_header_background ) {
							$responsive_attributes = array(
								'srcset' => sprintf(
									'%1$s 1000w, %2$s 600w, %3$s 300w, %4$s 768w',
									esc_url( $theme_mod_default_header_background ),
									esc_url( $theme_mod_default_header_600 ),
									esc_url( $theme_mod_default_header_300 ),
									esc_url( $theme_mod_default_header_768 )
								),
								'sizes'  => '(max-width: 1000px) 100vw, 1000px',
							);
						}
						?>
						<img decoding="async"<?php echo $header_priority ? ' fetchpriority="high"' : ''; ?> class="rounded-bottom-3 w-100 slide-1"<?php \Fold\Template_Tags::the_attributes( $dimension_attributes ); ?> src="<?php echo esc_url( $theme_mod_default_header_background ); ?>"<?php \Fold\Template_Tags::the_attributes( $responsive_attributes ); ?> alt="" />
						<?php
					}//end if
				}//end if
				?>
				<div class="carousel-caption"><?php FOLD()::print_title(); ?></div>
			</div>
		</div>
	</div>
	<?php
} else {
	?>
	<div id="HeaderCarousel" class="carousel rounded-bottom-3 slide shadow carousel-fade" data-bs-interval="8000">
		<div class="carousel-inner rounded-bottom-3">
			<div class="carousel-item active">
				<div class="rounded-bottom-3 overlay"></div>
				<?php
				$suitable_for_header = false;
				if ( has_post_thumbnail() ) {
					$current_post         = get_post();
					$post_thumbnail_id    = is_object( $current_post ) ? get_post_thumbnail_id( intval( $current_post->ID ) ) : 0;
					$featured_image_array = wp_get_attachment_image_src( intval( $post_thumbnail_id ), 'full' );
					$featured_width       = $featured_image_array[1] ?? 0;
					$featured_height      = $featured_image_array[2] ?? 0;
					// $featured_image       = $featured_image_array[0] ?? '';
					if ( $featured_width >= 1000 && 55 >= ( $featured_height * 100 / $featured_width ) ) {
						$suitable_for_header = true;
					}
				}

				if (
					'yes' === get_theme_mod( 'display_featured_in_header', 'no' ) &&
					$suitable_for_header &&
					// check if woocommerce is not loaded
					( ! function_exists( 'is_woocommerce' ) || ! is_woocommerce() )
				) {
					the_post_thumbnail(
						'full',
						array(
							'class'   => 'rounded-bottom-3 w-100 slide-1 featured-media',
							'alt'     => get_the_title(),
							'title'   => get_the_title(),
							'loading'       => 'eager',
							'decoding'      => 'async',
							'fetchpriority' => $header_priority ? 'high' : false,
							// 'loading' => 'lazy',
							// 'decoding' => 'async',
							// 'decoding' => 'sync',
							// 'decoding' => 'auto',
						)
					);
				} else {
					$theme_mod_default_header_background = get_theme_mod( 'default_header_background', get_theme_file_uri( '/assets/images/header-bg.webp' ) );
					$theme_mod_default_header_background = is_string( $theme_mod_default_header_background ) ? $theme_mod_default_header_background : get_theme_file_uri( '/assets/images/header-bg.webp' );
					if ( '' === $theme_mod_default_header_background ) {
						$theme_mod_default_header_background = get_theme_file_uri( '/assets/images/header-bg.webp' );
					}
					$attachment_id = \Fold\Template_Tags::header_background_attachment_id( $theme_mod_default_header_background );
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
						$image_data           = wp_get_attachment_image_src( $attachment_id, 'full' );
						$dimension_attributes = array();
						if (
							is_array( $image_data ) &&
							isset( $image_data[1], $image_data[2] ) &&
							is_numeric( $image_data[1] ) &&
							is_numeric( $image_data[2] ) &&
							0 < (int) $image_data[1] &&
							0 < (int) $image_data[2]
						) {
							$dimension_attributes = array(
								'width'  => absint( $image_data[1] ),
								'height' => absint( $image_data[2] ),
							);
						}
						?>
						<img decoding="async"<?php echo $header_priority ? ' fetchpriority="high"' : ''; ?> class="rounded-bottom-3 w-100 slide-1" src="<?php echo esc_url( $img_src ); ?>" srcset="<?php echo esc_attr( $img_srcset ); ?>" sizes="<?php echo esc_attr( $sizes ); ?>" <?php \Fold\Template_Tags::the_attributes( $dimension_attributes ); ?> alt="" />
						<?php
					} else {
						$theme_mod_default_header_300 = get_theme_file_uri( '/assets/images/header-bg-300.webp' );
						$theme_mod_default_header_600 = get_theme_file_uri( '/assets/images/header-bg-600.webp' );
						$theme_mod_default_header_768 = get_theme_file_uri( '/assets/images/header-bg-768.webp' );
						$is_default_header_background = $theme_mod_default_header_background === get_theme_file_uri( '/assets/images/header-bg.webp' );
						$dimension_attributes         = $is_default_header_background ? $default_header_dimension_attributes : array();
						$responsive_attributes        = array();
						if ( $is_default_header_background ) {
							$responsive_attributes = array(
								'srcset' => sprintf(
									'%1$s 1000w, %2$s 600w, %3$s 300w, %4$s 768w',
									esc_url( $theme_mod_default_header_background ),
									esc_url( $theme_mod_default_header_600 ),
									esc_url( $theme_mod_default_header_300 ),
									esc_url( $theme_mod_default_header_768 )
								),
								'sizes'  => '(max-width: 1000px) 100vw, 1000px',
							);
						}
						?>
						<img decoding="async"<?php echo $header_priority ? ' fetchpriority="high"' : ''; ?> class="rounded-bottom-3 w-100 slide-1"<?php \Fold\Template_Tags::the_attributes( $dimension_attributes ); ?> src="<?php echo esc_url( $theme_mod_default_header_background ); ?>"<?php \Fold\Template_Tags::the_attributes( $responsive_attributes ); ?> alt="" />
						<?php
					}//end if
				}//end if
				?>
				<div class="carousel-caption"><?php FOLD()::print_title(); ?></div>
			</div>
		</div>
	</div>
	<?php
}//end if
\Fold\Template_Tags::end_header_images();
?>
</section>
