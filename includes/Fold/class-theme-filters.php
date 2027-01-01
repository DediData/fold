<?php
/**
 * Theme Filters Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Theme_Filters
 */
final class Theme_Filters {

	/**
	 * Tracks whether wp_link_pages() is rendering inside a list container.
	 *
	 * @var boolean
	 */
	private $link_pages_list_context = false;

	/**
	 * Replaces "[...]" (appended to automatically generated excerpts) with ... and a 'Continue reading' link.
	 *
	 * @param string $link Link to single post/page.
	 * @return string 'Continue reading' link prepended with an ellipsis.
	 */
	public function excerpt_more( string $link ): string {
		// Keep presentation markup out of feeds and REST API excerpt responses.
		if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $link;
		}

		$the_id       = get_the_ID();
		$the_id       = false !== $the_id ? $the_id : 1;
		$permalink_id = get_permalink( $the_id );
		$permalink_id = is_string( $permalink_id ) ? $permalink_id : '';
		$link         = sprintf(
			'<p class="link-more"><a href="%1$s" class="more-link btn btn-outline-primary">%2$s</a></p>',
			esc_url( $permalink_id ),
			Template_Tags::continue_reading_text()
		);
		return ' &hellip; ' . $link;
	}

	/**
	 * Detects list wrappers before WordPress filters individual page links.
	 *
	 * @param array<mixed> $args Arguments passed to wp_link_pages().
	 * @return array<mixed> Unmodified arguments.
	 */
	public function wp_link_pages_args( array $args ): array {
		$this->link_pages_list_context = (
			isset( $args['before'], $args['after'] ) &&
			is_string( $args['before'] ) &&
			is_string( $args['after'] ) &&
			1 === preg_match( '/<ul(?:\\s|>)/i', $args['before'] ) &&
			1 === preg_match( '/<\\/ul\\s*>/i', $args['after'] )
		);
		return $args;
	}

	/**
	 * Filter wp_link_pages to wrap current page
	 *
	 * @param string $link The link.
	 * @return string Return
	 */
	public function bs_link_pages( string $link ): string {
		if ( ! $this->link_pages_list_context ) {
			return $link;
		}
		if ( ctype_digit( $link ) ) {
			return '<li class="page-item active"><span class="page-link" aria-current="page">' . esc_html( $link ) . '</span></li>';
		}
		$is_current = false;
		$link       = preg_replace_callback(
			'/\\bclass="([^"]*)"/i',
			static function ( $matches ) use ( &$is_current ): string {
				$classes    = preg_split( '/\\s+/', trim( $matches[1] ) );
				$is_current = in_array( 'current', $classes, true );
				$classes    = array_values(
					array_filter(
						$classes,
						static function ( $class ): bool {
							return 'current' !== $class;
						}
					)
				);
				if ( ! in_array( 'page-link', $classes, true ) ) {
					$classes[] = 'page-link';
				}
				return 'class="' . esc_attr( implode( ' ', $classes ) ) . '"';
			},
			$link,
			1
		);
		if ( ! is_string( $link ) ) {
			return '';
		}
		return '<li class="page-item' . ( $is_current ? ' active' : '' ) . '">' . $link . '</li>';
	}

	/**
	 * Generates HTML form fields for the comment form in a WordPress theme using Bootstrap 3 styling.
	 *
	 * @param array<string> $fields The function is used to customize the comment form fields.
	 * @return array<string> of form fields for a comment form in a Bootstrap 3 styled format.
	 */
	public function bootstrap_comment_form_fields( array $fields ): array {
		$commenter = wp_get_current_commenter();

		$req           = intval( get_option( 'require_name_email' ) );
		$aria_req      = $req ? " aria-required='true'" : '';
		$required_attr = $req ? ' required="required"' : '';
		$fields        = array_replace(
			$fields,
			array(
				'author' => '<div class="form-group has-feedback mb-3 comment-form-author">
							<label class="form-label comment-form-label" for="author">' . esc_html__( 'Name', 'fold' ) . ( $req ? ' <span class="required" aria-hidden="true">*</span>' : '' ) . '</label>
							<div class="input-group">
								<span class="input-group-text input-group-addon" aria-hidden="true"><i class="fas fa-user fa-lg"></i></span>
								<input dir="auto" class="form-control" id="author" name="author" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" size="30" maxlength="245" autocomplete="name" ' . $required_attr . ' data-error="' . esc_attr__( 'Please enter your name!', 'fold' ) . '"' . $aria_req . ' />
							</div>
							<span class="fas form-control-feedback" aria-hidden="true"></span>
							<div class="help-block with-errors"></div>
						</div>',
				'email'  => '<div class="form-group has-feedback mb-3 comment-form-email">
								<label class="form-label comment-form-label" for="email">' . esc_html__( 'Email', 'fold' ) . ( $req ? ' <span class="required" aria-hidden="true">*</span>' : '' ) . '</label>
								<div class="input-group">
									<span class="input-group-text input-group-addon" aria-hidden="true"><i class="fas fa-at fa-lg"></i></span>
									<input dir="ltr" class="form-control" id="email" name="email" type="email" value="' . esc_attr( $commenter['comment_author_email'] ) . '" size="30" maxlength="100" autocomplete="email" ' . $required_attr . ' data-error="' . esc_attr__( 'Please enter your email address!', 'fold' ) . '"' . $aria_req . ' />
								</div>
								<span class="fas form-control-feedback" aria-hidden="true"></span>
								<div class="help-block with-errors"></div>
							</div>',
				'url'    => '<div class="form-group has-feedback mb-3 comment-form-url">
								<label class="form-label comment-form-label" for="url">' . esc_html__( 'Website', 'fold' ) . '</label>
								<div class="input-group">
									<span class="input-group-text input-group-addon" aria-hidden="true"><i class="fas fa-globe fa-lg"></i></span>
									<input dir="ltr" class="form-control" id="url" name="url" type="url" value="' . esc_attr( $commenter['comment_author_url'] ) . '" size="30" maxlength="200" autocomplete="url" data-error="' . esc_attr__( 'Please enter a valid website starting with http:// on nothing!', 'fold' ) . '" />
								</div>
								<span class="fas form-control-feedback" aria-hidden="true"></span>
								<div class="help-block with-errors"></div>
							</div>',
			)
		);

		return $fields;
	}

	/**
	 * Customizes the comment form in WordPress using Bootstrap 3 styling.
	 *
	 * @param array<string> $args Contains various settings and configurations for the comment form.
	 * @return array<string> Return
	 */
	public function bootstrap_comment_form( array $args ): array {
		$args['comment_field'] = '
			<div class="form-group has-feedback mb-3 comment-form-comment">
				<label class="form-label comment-form-label" for="comment">' . esc_html__( 'Comment', 'fold' ) . ' <span class="required" aria-hidden="true">*</span></label>
				<textarea dir="auto" class="form-control" id="comment" name="comment" cols="45" rows="6" maxlength="65525" required="required" data-error="' . esc_attr__( 'Please enter your comment!', 'fold' ) . '"></textarea>
				<span class="fas form-control-feedback" aria-hidden="true"></span>
				<div class="help-block with-errors"></div>
			</div>';
		// The reply title follows the post's h1 (and the comments list h2), so it is an h2 (heading order, ADR-0093).
		$args['title_reply_before'] = '<h2 id="reply-title" class="comment-reply-title">';
		$args['title_reply_after']  = '</h2>';
		// "Cancel reply" is a small button set apart from the "Reply to …" text (ADR-0115).
		$args['cancel_reply_before'] = ' <small class="comment-reply-cancel">';
		$args['cancel_reply_after']  = '</small>';
		$args['cancel_reply_link']   = '<i class="fas fa-xmark" aria-hidden="true"></i> ' . esc_html__( 'Cancel reply', 'fold' );
		// Preserve classes supplied by WordPress, plugins, or callers of comment_form().
		$submit_classes       = isset( $args['class_submit'] ) && is_string( $args['class_submit'] )
			? preg_split( '/\s+/', trim( $args['class_submit'] ) )
			: array();
		$submit_classes       = is_array( $submit_classes ) ? array_filter( $submit_classes ) : array();
		$args['class_submit'] = implode( ' ', array_unique( array_merge( $submit_classes, array( 'btn', 'btn-primary' ) ) ) );

		return $args;
	}

	/**
	 * Modifies the arguments for a navigation menu widget in WordPress.
	 *
	 * @param array<mixed> $args Contains various settings and configurations for a navigation menu widget.
	 * @return array<mixed>
	 */
	public function add_div_nav_widget( array $args ): array {
		$menu_classes       = isset( $args['menu_class'] ) && is_string( $args['menu_class'] )
			? preg_split( '/\s+/', trim( $args['menu_class'] ) )
			: array();
		$menu_classes       = is_array( $menu_classes ) ? array_filter( $menu_classes ) : array();
		$args['menu_class'] = implode( ' ', array_unique( array_merge( $menu_classes, array( 'nav', 'flex-column' ) ) ) );
		// Keep a walker supplied by a plugin or another integration.
		if ( ! isset( $args['walker'] ) || ! ( $args['walker'] instanceof \Walker ) ) {
			$args['walker'] = new Walker_Bootstrap_Nav_Widget();
		}
		return $args;
	}

	/**
	 * Adds custom classes to the array of body classes.
	 *
	 * @param array<string> $classes Classes for the body element.
	 * @return array<string> Return
	 */
	public function body_classes( array $classes ): array {
		// Add class of group-blog to blogs with more than 1 published author.
		if ( is_multi_author() ) {
			$classes[] = 'group-blog';
		}

		// Add class of hfeed to non-singular pages.
		if ( ! is_singular() ) {
			$classes[] = 'hfeed';
		}

		// Add class if we're viewing the Customizer for easier styling of theme options.
		if ( is_customize_preview() ) {
			$classes[] = 'fold-customizer';
		}

		// Design v2 (ADR-0087): the light canvas only without a custom background color or image (off by default since ADR-0127).
		if ( rest_sanitize_boolean( get_theme_mod( 'fold_light_canvas', false ) ) && '' === get_background_image() && in_array( strtolower( (string) get_background_color() ), array( '', 'ffffff', 'fff' ), true ) ) {
			$classes[] = 'fold-light-canvas';
		}
		if ( rest_sanitize_boolean( get_theme_mod( 'fold_reading_width', true ) ) ) {
			$classes[] = 'fold-reading-width';
		}
		// Boxless content by default (ADR-0127); the boxed look is opt-in.
		$classes[] = Template_Tags::boxed_content() ? 'fold-boxed' : 'fold-boxless';
		// Redesign phase 2 (ADR-0126): card grid listings and body-colored titles and sidebar links.
		if ( Template_Tags::is_card_listing() ) {
			$classes[] = 'fold-listing-cards';
		}
		if ( Template_Tags::calm_links() ) {
			$classes[] = 'fold-calm-links';
		}

		$mod_bs_theme = get_theme_mod( 'bootstrap_theme', 'light' );
		if ( ! in_array( $mod_bs_theme, array( 'light', 'dark', 'light-only', 'dark-only' ), true ) ) {
			$mod_bs_theme = 'light';
		}
		$mod_bs_theme            .= '-theme';
		$classes[]                = esc_html( $mod_bs_theme );
		FOLD()->primary_bg_mode   = 'bg-light';
		FOLD()->secondary_bg_mode = 'bg-dark';
		if ( 'dark-theme' === $mod_bs_theme || 'dark-only-theme' === $mod_bs_theme ) {
			$classes[]                = 'is-dark-theme';
			FOLD()->primary_bg_mode   = 'bg-dark';
			FOLD()->secondary_bg_mode = 'bg-light';
		}

		if ( ! ( has_nav_menu( 'primary' ) || get_theme_mod( 'display_login_link', false ) ) ) {
			$classes[] = 'non-top-menu';
		}

		return $classes;
	}

	/**
	 * Filter attributes for the current gallery image tag.
	 *
	 * @param array<mixed> $attr Gallery image tag attributes.
	 * @return array<mixed> filtered gallery image tag attributes.
	 */
	public function custom_image_attributes( array $attr ): array {
		if ( isset( $attr['alt'] ) && '' !== $attr['alt'] && ! array_key_exists( 'title', $attr ) ) {
			$attr['title'] = $attr['alt'];
		}
		// The image WordPress chose as the likely largest above-the-fold image (fetchpriority=high, at most
		// one per page, ADR-0081) is painted at once: no scroll fade-in (ADR-0048; `dedidata.js` skips `.no-animation`).
		if ( isset( $attr['fetchpriority'] ) && 'high' === $attr['fetchpriority'] && ! is_admin() ) {
			$classes = isset( $attr['class'] ) && is_string( $attr['class'] ) ? $attr['class'] : '';
			if ( ! in_array( 'no-animation', explode( ' ', $classes ), true ) ) {
				$attr['class'] = trim( $classes . ' no-animation' );
			}
		}
		return $attr;
	}

	/**
	 * Loads the featured images of the main query's posts in one go before the loop (ADR-0048), like
	 * `the_post_thumbnail()` does, instead of two queries per post with a distinct image.
	 *
	 * @param \WP_Query $query Query whose loop starts.
	 * @return void
	 */
	public function prime_post_thumbnails( $query ): void {
		if ( $query instanceof \WP_Query && $query->is_main_query() && ! is_admin() && 1 < (int) $query->post_count ) {
			update_post_thumbnail_cache( $query );
		}
	}

	/**
	 * Filter the excerpt length to 75 words.
	 *
	 * @param integer $length Excerpt length.
	 * @return integer (Maybe) modified excerpt length.
	 */
	public function custom_excerpt_length( int $length ): int {
		if ( is_admin() ) {
			return $length;
		}
		return 75;
	}

	/**
	 * Used to update the cart count displayed on a webpage using WooCommerce.
	 *
	 * @param array $fragments Contains HTML fragments that will be used to update specific parts of the page via AJAX. In
	 *                         this function, the HTML fragment being updated is the cart count displayed as a badge in the corner of the page.
	 * @return array Containing the updated cart count HTML fragment with the class `.cart-count` as the key and the HTML content representing the cart count badge as the value.
	 */
	public function refresh_cart_count_corner( $fragments ) {
		if ( ! function_exists( 'WC' ) ) {
			return $fragments;
		}

		$woocommerce = WC();
		if ( ! is_object( $woocommerce ) || ! isset( $woocommerce->cart ) || ! is_object( $woocommerce->cart ) ) {
			return $fragments;
		}

		$cart_count = $woocommerce->cart->get_cart_contents_count();

		ob_start();
		?>
		<span class="position-absolute translate-middle badge rounded-pill bg-danger cart-count<?php echo $cart_count > 0 ? '' : ' d-none'; ?>" data-cart-count="<?php echo esc_attr( (string) $cart_count ); ?>" data-cart-announcement="<?php echo esc_attr( $cart_count > 0 ? sprintf( /* translators: %s: number of items in the cart. */ _n( '%s item in cart', '%s items in cart', $cart_count, 'fold' ), number_format_i18n( $cart_count ) ) : __( 'Your cart is empty', 'fold' ) ); ?>">
			<?php
			if ( $cart_count > 0 ) {
				echo esc_html( (string) $cart_count );
			}
			?>
		</span>
		<?php
		$fragments['.cart-count'] = ob_get_clean();
		return $fragments;
	}

	/**
	 * Modifies the class attribute of a comment reply link.
	 *
	 * @param string $comment_reply_link Represents the HTML code for a comment reply link in a web page.
	 * @return string Returning a modified version of the input
	 */
	public function comment_reply_link( string $comment_reply_link ): string {
		// Only the link's own class attribute: the label may hold an icon with its own class.
		return (string) preg_replace( '/class="/', 'class="btn btn-sm btn-outline-primary ', $comment_reply_link, 1 );
	}

	/**
	 * Modifies the HTML link for editing a comment by adding a CSS class to the anchor tag.
	 *
	 * @param string $link Represents the HTML link tag generated for editing a comment. This link typically includes the URL and other attributes necessary for editing the comment.
	 * @return string The modified link is then returned.
	 */
	public function edit_comment_link( string $link ): string {
		// Only the link's own class attribute; the icon inside the label keeps its classes (ADR-0115).
		return (string) preg_replace( '/class="/', 'class="btn btn-sm btn-outline-primary ', $link, 1 );
	}

	/**
	 * Gives wide content tables their own scroll box in the HTML (ADR-0101), so they never widen the page,
	 * also without JavaScript. Bare tables (no class attribute) are wrapped in `div.fold-table-scroll`; a
	 * block table's `figure.wp-block-table` already scrolls. Both boxes start as keyboard stops
	 * (`tabindex="0"` + `data-fold-scroll-stop`); dedidata.js removes the stop from boxes that fit
	 * (ADR-0095). Tables with a class (plugins, WooCommerce), nested tables and boxes that already
	 * carry a tabindex are left alone.
	 *
	 * @param string $content Post or comment HTML.
	 * @return string The HTML with scroll boxes.
	 */
	public function wrap_content_tables( $content ) {
		if ( ! is_string( $content ) || false === stripos( $content, '<table' ) || is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $content;
		}
		$parts = preg_split( '#(<table\b[^>]*>|</table\s*>)#i', $content, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( ! is_array( $parts ) ) {
			return $content;
		}
		$output  = '';
		$depth   = 0;
		$wrapped = false;
		foreach ( $parts as $part ) {
			if ( 0 === stripos( $part, '<table' ) ) {
				if ( 0 === $depth ) {
					$box     = '#<figure\b(?=[^>]*\bclass\s*=\s*(["\'])[^"\']*\bwp-block-table\b)(?![^>]*\btabindex\s*=)([^>]*)>\s*$#i';
					$wrapped = false;
					if ( preg_match( $box, $output ) ) {
						$output = (string) preg_replace( $box, '<figure$2 tabindex="0" data-fold-scroll-stop>', $output, 1 );
					} elseif ( ! preg_match( '#\sclass\s*=#i', $part ) && ! preg_match( '#<(?:figure|div)\b[^>]*\b(?:wp-block-table|fold-table-scroll)\b[^>]*>\s*$#i', $output ) ) {
						$output .= '<div class="fold-table-scroll" tabindex="0" data-fold-scroll-stop>';
						$wrapped = true;
					}
				}
				++$depth;
				$output .= $part;
				continue;
			}
			if ( 0 === stripos( $part, '</table' ) ) {
				$depth   = max( 0, $depth - 1 );
				$output .= $part;
				if ( 0 === $depth && $wrapped ) {
					$output .= '</div>';
					$wrapped = false;
				}
				continue;
			}
			$output .= $part;
		}
		return $wrapped ? $output . '</div>' : $output;
	}

	/**
	 * Returns false to disable the public walker.
	 *
	 * @return boolean Return
	 */
	public function jc_disable_public_walker(): bool {
		return false;
	}
}
