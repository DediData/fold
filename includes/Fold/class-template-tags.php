<?php
/**
 * Template Tags Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Template_Tags
 */
final class Template_Tags {

	/**
	 * Whether a header bar printed the color-mode toggle, so the footer skips its floating fallback (ADR-0089).
	 *
	 * @var bool
	 */
	public static $theme_toggle_in_header = false;

	/**
	 * Whether the header image is the page's one high-priority image (ADR-0081).
	 *
	 * @var bool
	 */
	private static $header_priority = true;

	/**
	 * WordPress's high-priority flag before begin_header_images() held it.
	 *
	 * @var bool
	 */
	private static $saved_priority_flag = true;

	/**
	 * Attachment ID of a header background URL. Only URLs under the uploads folder can be attachments, so
	 * other URLs (the bundled theme image) skip the unindexed postmeta lookup of attachment_url_to_postid().
	 * Lives here so pages without slides do not load the header slide class (ADR-0050, ADR-0072).
	 *
	 * @param string $url Image URL.
	 * @return int Attachment ID, or 0.
	 */
	public static function header_background_attachment_id( string $url ): int {
		$uploads = wp_get_upload_dir();
		$base    = isset( $uploads['baseurl'] ) && is_string( $uploads['baseurl'] ) ? preg_replace( '#^https?:#i', '', $uploads['baseurl'] ) : '';
		$path    = preg_replace( '#^https?:#i', '', $url );
		if ( ! is_string( $base ) || '' === $base || ! is_string( $path ) || 0 !== strpos( $path, trailingslashit( $base ) ) ) {
			return 0;
		}
		return (int) attachment_url_to_postid( $url );
	}

	/**
	 * Prints title
	 *
	 * @return void Return
	 */
	public static function print_title(): void {
		if ( is_archive() ) {
			$archive_title = get_the_archive_title();
			$strpos_colon  = strpos( $archive_title, ':' );
			if ( false !== $strpos_colon ) {
				$archive_title = substr( $archive_title, $strpos_colon + 1 );
			}
			$archive_title = wp_strip_all_tags( $archive_title );
			?>
			<h1 class="page-title"><?php echo esc_html( $archive_title ); ?></h1>
			<?php
		} elseif ( is_tag() ) {
			$tag_title = single_tag_title( '', false );
			$tag_title = is_string( $tag_title ) ? $tag_title : '';
			?>
			<h1 class="page-title"><?php echo esc_html( $tag_title ); ?></h1>
			<?php
		} elseif ( is_search() || is_home() ) {
			// The content prints the same heading as its h1; here it is the header caption.
			?>
			<div class="page-title"><?php echo esc_html( self::listing_heading() ); ?></div>
			<?php
		} elseif ( is_404() ) {
			?>
			<div class="page-title"><?php esc_html_e( 'Page not found', 'fold' ); ?></div>
			<?php
		} else {
			?>
			<div class="page-title"><?php echo esc_html( trim( get_the_title() ) ); ?></div>
			<?php
		}
	}

	/**
	 * Heading of the blog index (the posts page title, or the site name when posts are the front page) and of
	 * search results ("Search Results for: …").
	 *
	 * @return string Plain text, not escaped.
	 */
	public static function listing_heading(): string {
		if ( is_search() ) {
			return sprintf(
				/* translators: %s: search query */
				__( 'Search Results for: %s', 'fold' ),
				get_search_query( false )
			);
		}
		$posts_page_id = (int) get_option( 'page_for_posts' );
		$heading       = $posts_page_id > 0 ? get_the_title( $posts_page_id ) : get_bloginfo( 'name' );
		return is_string( $heading ) && '' !== trim( $heading ) ? $heading : get_bloginfo( 'name' );
	}

	/**
	 * Get the post icon
	 *
	 * @return string Return
	 */
	public static function get_post_icon(): string {
		$sticky         = is_sticky() ? '<i class="sticky-icon me-1 fas fa-thumb-tack" aria-hidden="true"></i><span class="visually-hidden">' . esc_html__( 'Sticky post', 'fold' ) . '</span>' : '';
		$post_type_icon = '';
		if ( 'image' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-image fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'gallery' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-images fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'video' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-video fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'audio' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-file-audio fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'chat' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-comment fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'status' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-info-circle fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'link' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-link fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'quote' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-quote-right fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'aside' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-sticky-note fa-fw me-1" aria-hidden="true"></i>';
		}
		return $sticky . $post_type_icon;
	}

	/**
	 * "Continue reading" link text that names the post for screen readers, so the links of a list differ (ADR-0093).
	 *
	 * @return string Escaped HTML: decorative icon, visible text and the post title in screen-reader text.
	 */
	public static function continue_reading_text(): string {
		return '<span class="fas fa-eye" aria-hidden="true"></span> ' . esc_html__( 'Continue reading', 'fold' )
			. '<span class="screen-reader-text"> ' . esc_html(
				sprintf(
					/* translators: %s: post title. */
					__( '“%s”', 'fold' ),
					wp_strip_all_tags( get_the_title() )
				)
			) . '</span>';
	}

	/**
	 * Whether the top menu shows the login link: the Customizer option is on and the selected login
	 * system can be used (ADR-0063). Systems other than WordPress and WooCommerce answer through the
	 * `fold_login_link_available` filter (Pro).
	 *
	 * @return bool
	 */
	public static function login_link_available(): bool {
		if ( true !== get_theme_mod( 'display_login_link', false ) ) {
			return false;
		}
		$system = get_theme_mod( 'login_form_system', 'WordPress' );
		if ( 'WordPress' === $system ) {
			return true;
		}
		if ( 'WooCommerce' === $system ) {
			return '' !== self::woocommerce_account_url();
		}
		return true === apply_filters( 'fold_login_link_available', false, is_string( $system ) ? $system : '' );
	}

	/**
	 * Whether a visit count can be shown: the WP Statistics plugin is active, or another plugin answers
	 * the `fold_visit_count_available` filter (ADR-0065). The theme only displays a count the plugin
	 * already records; it tracks, stores and sends nothing itself.
	 *
	 * @return bool
	 */
	public static function visit_count_available(): bool {
		return true === (bool) apply_filters( 'fold_visit_count_available', function_exists( 'wp_statistics_pages' ) );
	}

	/**
	 * Visit count of a post as recorded by the statistics plugin (read-only), or '' when no plugin
	 * provides one or the "Display visits?" theme_mod is off. Other plugins can supply the count through
	 * the `fold_visit_count` filter (ADR-0065).
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function visit_count( int $post_id ): string {
		if ( ! self::visit_count_available() || ! (bool) get_theme_mod( 'display_visits', true ) ) {
			return '';
		}
		$count = function_exists( 'wp_statistics_pages' ) ? wp_statistics_pages( 'total', '', $post_id ) : '';
		$count = apply_filters( 'fold_visit_count', $count, $post_id );
		return is_scalar( $count ) && '' !== (string) $count ? (string) $count : '0';
	}

	/**
	 * WooCommerce My Account URL when WooCommerce is active and the URL is a valid http(s) URL.
	 *
	 * @return string
	 */
	public static function woocommerce_account_url(): string {
		if ( ! function_exists( 'wc_get_page_permalink' ) || ! function_exists( 'wc_get_endpoint_url' ) ) {
			return '';
		}
		$url   = wc_get_page_permalink( 'myaccount' );
		$url   = is_string( $url ) ? trim( $url ) : '';
		$parts = '' !== $url ? wp_parse_url( $url ) : false;
		$valid = is_array( $parts ) &&
			! empty( $parts['host'] ) &&
			isset( $parts['scheme'] ) &&
			in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true );
		return $valid ? $url : '';
	}

	/**
	 * Allowed markup of the post icons (get_post_icon()).
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function icon_allowed_html(): array {
		return array(
			'i'    => array(
				'class'       => true,
				'aria-hidden' => true,
			),
			'span' => array(
				'class' => true,
			),
		);
	}

	/**
	 * Allowed markup of the audio/video player HTML (wp_audio_shortcode(), wp_video_shortcode()).
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function media_allowed_html(): array {
		$allowed           = wp_kses_allowed_html( 'post' );
		$media_attributes  = array(
			'class'       => true,
			'id'          => true,
			'preload'     => true,
			'style'       => true,
			'controls'    => true,
			'loop'        => true,
			'autoplay'    => true,
			'muted'       => true,
			'src'         => true,
			'width'       => true,
			'height'      => true,
			'poster'      => true,
			'playsinline' => true,
		);
		$allowed['audio']  = $media_attributes;
		$allowed['video']  = $media_attributes;
		$allowed['source'] = array(
			'type' => true,
			'src'  => true,
		);
		$allowed['track']  = array(
			'kind'    => true,
			'label'   => true,
			'src'     => true,
			'srclang' => true,
		);
		return $allowed;
	}

	/**
	 * Prints HTML attributes, each name validated and each value escaped.
	 *
	 * @param array<string, scalar> $attributes Attribute names and values.
	 * @return void
	 */
	public static function the_attributes( array $attributes ): void {
		foreach ( $attributes as $name => $value ) {
			if ( ! is_string( $name ) || 1 !== preg_match( '/\A[a-z][a-z0-9-]*\z/', $name ) || ! is_scalar( $value ) ) {
				continue;
			}
			echo ' ' . esc_attr( $name ) . '="' . esc_attr( (string) $value ) . '"';
		}
	}

	/**
	 * Sanitizes embedded media while preserving allowlisted iframe embeds.
	 *
	 * @param string $html Embedded media HTML.
	 * @return string Sanitized media HTML.
	 */
	public static function sanitize_media_embed_html( string $html ): string {
		$allowed_html           = wp_kses_allowed_html( 'post' );
		$allowed_html['iframe'] = array_merge(
			isset( $allowed_html['iframe'] ) && is_array( $allowed_html['iframe'] ) ? $allowed_html['iframe'] : array(),
			array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'frameborder'     => true,
				'allow'           => true,
				'allowfullscreen' => true,
				'title'           => true,
				'loading'         => true,
				'referrerpolicy'  => true,
			)
		);

		return wp_kses( $html, $allowed_html );
	}

	/**
	 * Returns an array of login link texts with corresponding translations.
	 *
	 * @return array<mixed> An array of login link texts with corresponding translations.
	 */
	public static function login_link_texts(): array {
		return array(
			'Login'          => esc_html__( 'Login', 'fold' ),
			'Customer Panel' => esc_html__( 'Customer Panel', 'fold' ),
			'Customer Login' => esc_html__( 'Customer Login', 'fold' ),
			'Management'     => esc_html__( 'Management', 'fold' ),
			'Administration' => esc_html__( 'Administration', 'fold' ),
		);
	}

	/**
	 * Modifies the comment form output to include data validation attributes.
	 *
	 * @return void Return
	 */
	public static function validate_comment_form(): void {
		// dedidata.js removes `novalidate` and adds the inline validation feedback (form.comment-form).
		comment_form();
	}

	/**
	 * Applies Bootstrap pagination classes while preserving the current-page semantics.
	 *
	 * @param string $navigation WordPress pagination markup.
	 * @return string Bootstrap pagination markup.
	 */
	private static function bootstrap_pagination_markup( string $navigation ): string {
		if ( 1 !== preg_match( '/<li(?:\\s|>)/i', $navigation ) ) {
			$navigation = preg_replace_callback(
				'/\\bclass=(["\\x27])(.*?)\\1/i',
				static function ( $matches ): string {
					$classes = preg_split( '/\\s+/', trim( $matches[2] ) );
					$classes = array_map(
						static function ( $class ): string {
							if ( 'page-numbers' === $class ) {
								return 'page-link';
							}

							return 'current' === $class ? 'active' : $class;
						},
						$classes
					);

					return 'class=' . $matches[1] . esc_attr( implode( ' ', $classes ) ) . $matches[1];
				},
				$navigation
			);

			return is_string( $navigation ) ? $navigation : '';
		}

		$navigation = str_replace( "ul class='page-numbers", "ul class='pagination justify-content-center", $navigation );
		$navigation = preg_replace_callback(
			'/<li>(.*?)<\\/li>/s',
			static function ( $matches ): string {
				$is_current = false;
				$item       = preg_replace_callback(
					'/\\bclass=(["\\x27])(.*?)\\1/i',
					static function ( $class_matches ) use ( &$is_current ): string {
						$classes    = preg_split( '/\\s+/', trim( $class_matches[2] ) );
						$is_current = $is_current || in_array( 'current', $classes, true );
						$classes    = array_values(
							array_filter(
								array_map(
									static function ( $class ): string {
										return 'page-numbers' === $class ? 'page-link' : $class;
									},
									$classes
								),
								static function ( $class ): bool {
									return 'current' !== $class;
								}
							)
						);

						return 'class=' . $class_matches[1] . esc_attr( implode( ' ', $classes ) ) . $class_matches[1];
					},
					$matches[1]
				);

				return '<li class="page-item' . ( $is_current ? ' active' : '' ) . '">' . ( is_string( $item ) ? $item : '' ) . '</li>';
			},
			$navigation
		);

		return is_string( $navigation ) ? $navigation : '';
	}

	/**
	 * Generates paginated navigation links for comments.
	 *
	 * @param array<mixed> $args Is used to display pagination links for comments in WordPress.
	 * @return void Return
	 */
	public static function comments_pagination( $args = array() ): void {
		$navigation   = '';
		$args['echo'] = false;

		// This helper prints markup, so normalize array output to a string.
		if ( isset( $args['type'] ) && 'array' === $args['type'] ) {
			$args['type'] = 'plain';
		}

		$links = paginate_comments_links( $args );
		if ( isset( $links ) && is_string( $links ) ) {
			$navigation = _navigation_markup( $links, 'comments-pagination', '' );
		}

		$navigation = self::bootstrap_pagination_markup( $navigation );
		echo wp_kses_post( $navigation );
	}

	/**
	 * Generates pagination links for WordPress posts with custom styling adjustments.
	 *
	 * @param array<mixed> $args Used to customize the pagination output.
	 * @return void Return
	 */
	public static function posts_pagination( $args = array() ): void {
		$navigation = '';

		// Don't print empty markup if there's only one page.
		if ( ! isset( $GLOBALS['wp_query'] ) || ! is_object( $GLOBALS['wp_query'] ) ) {
			return;
		}
		$wp_query = $GLOBALS['wp_query'];
		if ( $wp_query->max_num_pages > 1 ) {
			$args = wp_parse_args(
				$args,
				array(
					'mid_size'  => 1,
					'prev_text' => esc_html__( 'Previous', 'fold' ),
					'next_text' => esc_html__( 'Next', 'fold' ),
				)
			);

			// Make sure we get a string back. Plain is the next best thing.
			if ( isset( $args['type'] ) && 'array' === $args['type'] ) {
				$args['type'] = 'plain';
			}

			// Set up paginated links.
			$links = paginate_links( $args );

			if ( is_string( $links ) ) {
				$navigation = _navigation_markup( $links, 'posts-pagination', '' );
			}
		}//end if

		$navigation = self::bootstrap_pagination_markup( $navigation );
		echo wp_kses_post( $navigation );
	}

	/**
	 * Returns an accessibility-friendly link to edit a post or page.
	 *
	 * This also gives us a little context about what exactly we're editing
	 * (post or page?) so that users understand a bit more where they are in terms
	 * of the template hierarchy and their content. Helpful when/if the single-page
	 * layout with multiple posts/pages shown gets confusing.
	 *
	 * @return boolean Return
	 */
	public static function edit_link(): bool {
		edit_post_link(
			sprintf(
				/* translators: %s: Name of current post */
				'<i class="fas fa-pencil fa-lg" title="%s" aria-hidden="true"></i>',
				esc_attr( __( 'Edit ', 'fold' ) . get_the_title() )
			),
			'<span class="edit-link">',
			'</span>'
		);
		return false;
	}

	/**
	 * Whether the featured image being printed is the first one of the main loop on a non-singular page,
	 * the likely largest above-the-fold image (ADR-0048, ADR-0079). The first call that returns true claims
	 * it, so posts without a featured image before it no longer make it lazy.
	 *
	 * @return bool
	 */
	public static function claim_first_loop_image(): bool {
		static $claimed = false;
		if ( $claimed || is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return false;
		}
		$claimed = true;
		return true;
	}

	/**
	 * Whether blog, archive and search listings use the card grid (redesign phase 2, ADR-0126). On by default;
	 * Customizer → Theme Options → "Classic post listings" keeps the listings of 5.68.0.
	 *
	 * @return bool
	 */
	public static function listing_cards(): bool {
		/**
		 * Filters whether listings use the card grid.
		 *
		 * @param bool $cards True for the card grid, false for the classic listings.
		 */
		return (bool) apply_filters( 'fold_listing_cards', ! get_theme_mod( 'fold_classic_listing', false ) );
	}

	/**
	 * Whether the current page is a listing shown as cards: blog index, archives and search results (not
	 * WooCommerce shop pages, which have their own cards) while listing cards are on.
	 *
	 * @return bool
	 */
	public static function is_card_listing(): bool {
		return ! is_singular() && ! is_404() && ! ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) && self::listing_cards();
	}

	/**
	 * Whether titles and sidebar links use the body color with the primary color on hover and for the current
	 * item (ADR-0126). On by default; Customizer → Colors → "Color titles and sidebar links with the primary
	 * color" keeps the primary color of 5.68.0.
	 *
	 * @return bool
	 */
	public static function calm_links(): bool {
		return ! get_theme_mod( 'fold_primary_titles', false );
	}

	/**
	 * Whether the main content keeps the earlier boxed look: a shadowed, rounded, padded card around the
	 * breadcrumbs, the content, the comments, the content widget areas and the sidebar (ADR-0127). Off by
	 * default; Customizer → Site Settings → "Boxed content (classic look)" turns it on.
	 *
	 * @return bool
	 */
	public static function boxed_content(): bool {
		/**
		 * Filters whether the main content is shown in boxes (the look before 5.70.0).
		 *
		 * @param bool $boxed True for the boxed look.
		 */
		return (bool) apply_filters( 'fold_boxed_content', (bool) get_theme_mod( 'fold_boxed_content', false ) );
	}

	/**
	 * Classes of a main content container: the card classes in the boxed look, the plain classes otherwise.
	 *
	 * @param string $boxed Classes in the boxed look.
	 * @param string $plain Classes without the box.
	 * @return string Space-separated classes, not escaped.
	 */
	public static function box_class( string $boxed, string $plain ): string {
		return self::boxed_content() ? $boxed : $plain;
	}

	/**
	 * Classes of the article printed by the content templates (template-parts/post/content*.php): no box in
	 * the full-width page template; classic listings keep their card; single posts and pages follow the
	 * boxed-content setting.
	 *
	 * @return string Space-separated classes, not escaped.
	 */
	public static function entry_class(): string {
		if ( false !== strpos( get_page_template(), 'template-fullwidth.php' ) ) {
			return '';
		}
		$boxed = 'shadow rounded mb-3 p-3';
		return is_singular() ? self::box_class( $boxed, 'fold-entry-plain mb-4' ) : $boxed;
	}

	/**
	 * Plain-text excerpt of the current post for a listing card, without the "Continue reading" button the
	 * theme adds to automatic excerpts (the whole card is the link).
	 *
	 * @return string Plain text, not escaped.
	 */
	public static function card_excerpt(): string {
		$ellipsis = static function (): string {
			return '&hellip;';
		};
		add_filter( 'excerpt_more', $ellipsis, 100 );
		$excerpt = get_the_excerpt();
		remove_filter( 'excerpt_more', $ellipsis, 100 );
		return trim( html_entity_decode( wp_strip_all_tags( $excerpt ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Whether the header shows the featured image of the current post or page instead of the default
	 * header image (option "Display featured image in header" and an image at least 1000px wide whose
	 * height is at most 55% of its width). The content then does not repeat it.
	 *
	 * @return bool
	 */
	public static function featured_image_in_header(): bool {
		static $in_header = null;
		if ( null !== $in_header ) {
			return $in_header;
		}
		$in_header = false;
		if (
			'yes' !== get_theme_mod( 'display_featured_in_header', 'no' ) ||
			! is_singular() ||
			is_front_page() ||
			is_home() ||
			'template-no-header.php' === get_page_template_slug() ||
			( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) ||
			! has_post_thumbnail( get_queried_object_id() )
		) {
			return $in_header;
		}
		$image = wp_get_attachment_image_src( (int) get_post_thumbnail_id( get_queried_object_id() ), 'full' );
		if ( is_array( $image ) && isset( $image[1], $image[2] ) && 1000 <= (int) $image[1] ) {
			$in_header = 55 >= ( (int) $image[2] * 100 / (int) $image[1] );
		}
		return $in_header;
	}

	/**
	 * Starts the header images and decides whether the header image is the page's one `fetchpriority=high`
	 * image (ADR-0081): the first slide when the slideshow shows, any header image when the content does not
	 * start with a featured image. Otherwise the content's first featured image is the LCP candidate, so
	 * WordPress's high-priority flag is held while the header prints (core then gives none to a header image)
	 * and released by end_header_images().
	 *
	 * @param bool $is_slideshow Whether the header shows the slideshow.
	 * @return bool Whether the header image prints `fetchpriority="high"`.
	 */
	public static function begin_header_images( bool $is_slideshow ): bool {
		self::$header_priority = $is_slideshow || ! self::content_starts_with_featured_image();
		if ( ! self::$header_priority && function_exists( 'wp_high_priority_element_flag' ) ) {
			self::$saved_priority_flag = wp_high_priority_element_flag();
			wp_high_priority_element_flag( false );
		}
		return self::$header_priority;
	}

	/**
	 * Ends the header images (ADR-0081): when the header image had the priority, WordPress is told so no
	 * content image gets a second `fetchpriority=high`; otherwise the flag held by begin_header_images()
	 * is released for the content.
	 *
	 * @return void
	 */
	public static function end_header_images(): void {
		if ( ! function_exists( 'wp_high_priority_element_flag' ) ) {
			return;
		}
		wp_high_priority_element_flag( self::$header_priority ? false : self::$saved_priority_flag );
	}

	/**
	 * Whether the main content starts with a featured image the visitor sees in the first viewport on
	 * phones: the featured image of a singular page (unless the header shows it) or, on other pages, a
	 * featured image of one of the first two posts of the main query (post meta is already cached).
	 *
	 * @return bool
	 */
	private static function content_starts_with_featured_image(): bool {
		if ( is_singular() ) {
			return has_post_thumbnail( get_queried_object_id() ) && ! self::featured_image_in_header();
		}
		global $wp_query;
		if ( ! $wp_query instanceof \WP_Query ) {
			return false;
		}
		// The first viewport of a phone holds at most the first post and the start of the second.
		foreach ( array_slice( $wp_query->posts, 0, 2 ) as $post ) {
			if ( has_post_thumbnail( $post ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Where the entry meta or the tags of the current singular view go (ADR-0090).
	 *
	 * Single posts: meta above by default, tags below; pages: meta below. Every other view keeps both below.
	 *
	 * @param string $part `meta` or `tags`.
	 * @return string `above` or `below`.
	 */
	public static function entry_part_position( string $part ): string {
		if ( 'tags' === $part ) {
			$value = is_single() ? get_theme_mod( 'fold_tags_position', 'below' ) : 'below';
			return 'above' === $value ? 'above' : 'below';
		}
		if ( is_single() ) {
			$value = get_theme_mod( 'fold_post_meta_position', 'above' );
			return 'below' === $value ? 'below' : 'above';
		}
		$value = is_page() ? get_theme_mod( 'fold_page_meta_position', 'below' ) : 'below';
		return 'above' === $value ? 'above' : 'below';
	}

	/**
	 * Whether the current post was modified on a later calendar day than it was published (ADR-0099).
	 *
	 * @return bool
	 */
	public static function modified_later(): bool {
		$published = get_the_date( 'Y-m-d' );
		$modified  = get_the_modified_date( 'Y-m-d' );
		return is_string( $published ) && is_string( $modified ) && $modified > $published;
	}

	/**
	 * Publish date of the current post in W3C format for a `datetime` attribute, in Gregorian digits also when
	 * WP-Parsidate shows Persian dates.
	 *
	 * @return string
	 */
	public static function date_w3c(): string {
		$date_w3c = get_the_date( \DATE_W3C );
		$date_w3c = is_string( $date_w3c ) ? $date_w3c : '';
		$active_plugins         = apply_filters( 'active_plugins', get_option( 'active_plugins' ) );
		$network_active_plugins = is_multisite() ? (array) get_site_option( 'active_sitewide_plugins', array() ) : array();
		$parsidate_is_active    = (
			is_array( $active_plugins ) && in_array( 'wp-parsidate/wp-parsidate.php', $active_plugins, true )
		) || isset( $network_active_plugins['wp-parsidate/wp-parsidate.php'] );
		$wpp_settings           = $GLOBALS['wpp_settings'] ?? array();
		if (
			$parsidate_is_active &&
			is_array( $wpp_settings ) &&
			isset( $wpp_settings['persian_date'] ) &&
			'enable' === $wpp_settings['persian_date']
		) {
			$date_w3c = \gregdate( \DATE_W3C, \eng_number( $date_w3c ) );
		}
		return is_string( $date_w3c ) ? $date_w3c : '';
	}

	/**
	 * Prints HTML with meta information for the current post-date/time and author.
	 *
	 * @return void Return
	 */
	public static function posted_on(): void {
		// Not modified on a later day: the published time is also the updated time (ADR-0099).
		$time_class             = self::modified_later() ? 'entry-date published' : 'entry-date published updated';
		$time_string = '<time class="' . $time_class . '" title="' . esc_attr__( 'Posted on', 'fold' ) . '" datetime="%1$s">%2$s</time>';
		$date_w3c    = self::date_w3c();
		$the_date    = get_the_date();
		$the_date    = false !== $the_date ? $the_date : '';

		$time_string = sprintf(
			$time_string,
			$date_w3c,
			$the_date
		);

		$permalink = get_permalink();
		$permalink = is_string( $permalink ) ? $permalink : '';
		// Finally, let's write all of this to the page.
		?>
		<span class="posted-on">
			<i class="fas fa-calendar" aria-hidden="true" title="<?php esc_attr_e( 'Posted on', 'fold' ); ?>"></i>
			<a href="<?php echo esc_url( $permalink ); ?>" rel="bookmark"><?php echo wp_kses_post( $time_string ); ?></a>
		</span>
		<?php
	}

	/**
	 * Prints HTML with meta information for the current post-date/time and author modification.
	 *
	 * @return void Return
	 */
	public static function modified_on(): void {
		$modified_date_w3c = get_the_modified_date( \DATE_W3C );
		$modified_date_w3c = false !== $modified_date_w3c ? $modified_date_w3c : '';
		$modified_date     = get_the_modified_date();
		$modified_date     = false !== $modified_date ? $modified_date : '';
		$time_string       = '<time class="entry-date updated" title="' . esc_attr__( 'Updated on', 'fold' ) . '" datetime="%1$s">%2$s</time>';
		$time_string       = sprintf(
			$time_string,
			$modified_date_w3c,
			$modified_date
		);

		$permalink = get_permalink();
		$permalink = is_string( $permalink ) ? $permalink : '';
		// Finally, let's write all of this to the page.
		?>
		<span class="modified-on">
			<i class="fas fa-pencil fa-lg" aria-hidden="true" title="<?php esc_attr_e( 'Updated on', 'fold' ); ?>"></i>
			<a href="<?php echo esc_url( $permalink ); ?>" rel="bookmark"><?php echo wp_kses_post( $time_string ); ?></a>
		</span>
		<?php
	}
}
