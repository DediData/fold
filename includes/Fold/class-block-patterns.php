<?php
/**
 * Block patterns and block styles (ADR-0069): a "Fold" pattern category with a few patterns for
 * blogs and shops, and block styles that use the theme's colors, radius and shadow. Their CSS
 * (assets/css/fold-blocks.css) loads only on pages that use them, and in the block editor.
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Block_Patterns
 */
final class Block_Patterns {

	/**
	 * Style handle of the pattern and block style CSS.
	 */
	const HANDLE = 'fold-blocks';

	/**
	 * Class name fragments that need the stylesheet.
	 */
	const MARKERS = array( 'is-style-fold-', 'fold-pattern-' );

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		add_action( 'init', array( self::class, 'register_block_styles' ), 20, 0 );
		add_action( 'init', array( self::class, 'register_patterns' ), 20, 0 );
		add_action( 'after_setup_theme', array( self::class, 'add_editor_style' ), 20, 0 );
		add_filter( 'block_editor_settings_all', array( self::class, 'editor_layout_styles' ), 10, 1 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 20, 0 );
		add_filter( 'render_block', array( self::class, 'render_block' ), 10, 2 );
	}

	/**
	 * Registers the block styles (WordPress 5.3+).
	 *
	 * @return void
	 */
	public static function register_block_styles(): void {
		if ( ! function_exists( 'register_block_style' ) ) {
			return;
		}
		$styles = array(
			'core/image'  => array( 'fold-rounded-shadow', __( 'Rounded with shadow', 'fold' ) ),
			'core/group'  => array( 'fold-card', __( 'Card', 'fold' ) ),
			'core/button' => array( 'fold-pill', __( 'Outline pill', 'fold' ) ),
			'core/quote'  => array( 'fold-accent', __( 'Accent bar', 'fold' ) ),
			'core/list'   => array( 'fold-check', __( 'Check list', 'fold' ) ),
		);
		foreach ( $styles as $block => $style ) {
			register_block_style(
				$block,
				array(
					'name'  => $style[0],
					'label' => $style[1],
				)
			);
		}
	}

	/**
	 * Registers the "Fold" pattern category and the patterns. The markup follows the block
	 * serialization of WordPress 6.6+, so older versions get no patterns (no invalid blocks).
	 *
	 * @return void
	 */
	public static function register_patterns(): void {
		global $wp_version;
		if (
			! function_exists( 'register_block_pattern' ) ||
			! function_exists( 'register_block_pattern_category' ) ||
			! isset( $wp_version ) ||
			version_compare( $wp_version, '6.6', '<' )
		) {
			return;
		}
		register_block_pattern_category( 'fold', array( 'label' => __( 'Fold', 'fold' ) ) );

		$patterns = array(
			'fold/hero'         => array(
				'title'       => __( 'Hero with call to action', 'fold' ),
				'description' => __( 'A large heading, a short text and two buttons.', 'fold' ),
				'categories'  => array( 'fold', 'call-to-action', 'banner' ),
				'content'     => self::hero(),
			),
			'fold/latest-posts' => array(
				'title'       => __( 'Latest posts grid', 'fold' ),
				'description' => __( 'The three newest posts with image, title, excerpt and date.', 'fold' ),
				'categories'  => array( 'fold', 'query' ),
				'blockTypes'  => array( 'core/query' ),
				'content'     => self::latest_posts(),
			),
			'fold/plans'        => array(
				'title'       => __( 'Pricing plans', 'fold' ),
				'description' => __( 'Three plan cards with price, features and a button; the middle one is highlighted.', 'fold' ),
				'categories'  => array( 'fold', 'call-to-action' ),
				'content'     => self::plans(),
			),
			'fold/faq'          => array(
				'title'       => __( 'Frequently asked questions', 'fold' ),
				'description' => __( 'Questions that open to show their answers.', 'fold' ),
				'categories'  => array( 'fold', 'text' ),
				'content'     => self::faq(),
			),
			'fold/contact-band' => array(
				'title'       => __( 'Contact band', 'fold' ),
				'description' => __( 'A colored band inviting visitors to get in touch.', 'fold' ),
				'categories'  => array( 'fold', 'call-to-action' ),
				'content'     => self::contact_band(),
			),
		);
		foreach ( $patterns as $name => $pattern ) {
			register_block_pattern( $name, $pattern );
		}
	}

	/**
	 * Styles the patterns and block styles in the block editor.
	 *
	 * @return void
	 */
	public static function add_editor_style(): void {
		add_editor_style( Asset_Path::template_uri( '/assets/css/fold-blocks.css' ) );
	}

	/**
	 * Block widths in the editor like the front end (ADR-0127): text blocks at the reading measure while the
	 * reading width is on, wide blocks up to the container width, full-width blocks unlimited.
	 *
	 * @param array<string, mixed> $settings Block editor settings.
	 * @return array<string, mixed>
	 */
	public static function editor_layout_styles( $settings ) {
		if ( ! is_array( $settings ) ) {
			return $settings;
		}
		$css = '';
		if ( rest_sanitize_boolean( get_theme_mod( 'fold_reading_width', true ) ) ) {
			$css .= '.wp-block{max-width:70ch}';
		}
		$css                 .= '.wp-block[data-align="wide"]{max-width:1296px}.wp-block[data-align="full"]{max-width:none}';
		$settings['styles']   = isset( $settings['styles'] ) && is_array( $settings['styles'] ) ? $settings['styles'] : array();
		$settings['styles'][] = array( 'css' => $css );
		return $settings;
	}

	/**
	 * Registers the stylesheet and loads it in the head of singular pages whose content uses it.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		$version = wp_get_theme( get_template() )->get( 'Version' );
		wp_register_style( self::HANDLE, Asset_Path::template_uri( '/assets/css/fold-blocks.css' ), array( 'fold-style' ), is_string( $version ) ? $version : '' );
		Asset_Path::inline_small_style( self::HANDLE, '/assets/css/fold-blocks.css' );
		$post = is_singular() ? get_post() : null;
		if ( $post instanceof \WP_Post && self::has_marker( $post->post_content ) ) {
			wp_enqueue_style( self::HANDLE );
		}
	}

	/**
	 * Loads the stylesheet when a block that uses it is rendered elsewhere (archives, widgets,
	 * synced patterns); WordPress then prints it in the footer.
	 *
	 * @param mixed $content Block HTML.
	 * @param mixed $block   Parsed block.
	 * @return mixed
	 */
	public static function render_block( $content, $block ) {
		if (
			is_admin() ||
			! is_array( $block ) ||
			empty( $block['attrs']['className'] ) ||
			! is_string( $block['attrs']['className'] ) ||
			! self::has_marker( $block['attrs']['className'] ) ||
			wp_style_is( self::HANDLE, 'enqueued' ) ||
			! wp_style_is( self::HANDLE, 'registered' )
		) {
			return $content;
		}
		wp_enqueue_style( self::HANDLE );
		return $content;
	}

	/**
	 * Whether a text contains one of the class name markers.
	 *
	 * @param string $text Post content or class names.
	 * @return bool
	 */
	private static function has_marker( string $text ): bool {
		foreach ( self::MARKERS as $marker ) {
			if ( false !== strpos( $text, $marker ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * A buttons block with one or more buttons.
	 *
	 * @param array<int, array{0: string, 1: string}> $buttons Label and block style name ('' for default).
	 * @param string                                  $justify Optional justification (center).
	 * @return string
	 */
	private static function buttons( array $buttons, string $justify = '' ): string {
		$attrs = '' !== $justify ? ' {"layout":{"type":"flex","justifyContent":"' . $justify . '"}}' : '';
		$html  = '<!-- wp:buttons' . $attrs . ' --><div class="wp-block-buttons">';
		foreach ( $buttons as $button ) {
			$class = '' !== $button[1] ? 'is-style-' . $button[1] : '';
			$html .= '' !== $class
				? '<!-- wp:button {"className":"' . $class . '"} --><div class="wp-block-button ' . $class . '">'
				: '<!-- wp:button --><div class="wp-block-button">';
			$html .= '<a class="wp-block-button__link wp-element-button" href="#">' . $button[0] . '</a></div><!-- /wp:button -->';
		}
		return $html . '</div><!-- /wp:buttons -->';
	}

	/**
	 * A paragraph block.
	 *
	 * @param string $text  Escaped text.
	 * @param string $class Optional class name.
	 * @param bool   $center Centered text.
	 * @return string
	 */
	private static function paragraph( string $text, string $class = '', bool $center = false ): string {
		$attrs   = array();
		$classes = array();
		if ( $center ) {
			$attrs[]   = '"align":"center"';
			$classes[] = 'has-text-align-center';
		}
		if ( '' !== $class ) {
			$attrs[]   = '"className":"' . $class . '"';
			$classes[] = $class;
		}
		$open = $attrs ? ' {' . implode( ',', $attrs ) . '}' : '';
		$cls  = $classes ? ' class="' . implode( ' ', $classes ) . '"' : '';
		return '<!-- wp:paragraph' . $open . ' --><p' . $cls . '>' . $text . '</p><!-- /wp:paragraph -->';
	}

	/**
	 * A heading block.
	 *
	 * @param string $text   Escaped text.
	 * @param int    $level  Heading level.
	 * @param bool   $center Centered text.
	 * @return string
	 */
	private static function heading( string $text, int $level = 2, bool $center = false ): string {
		$attrs = array();
		if ( $center ) {
			$attrs[] = '"textAlign":"center"';
		}
		if ( 2 !== $level ) {
			$attrs[] = '"level":' . $level;
		}
		$open = $attrs ? ' {' . implode( ',', $attrs ) . '}' : '';
		$cls  = 'wp-block-heading' . ( $center ? ' has-text-align-center' : '' );
		return '<!-- wp:heading' . $open . ' --><h' . $level . ' class="' . $cls . '">' . $text . '</h' . $level . '><!-- /wp:heading -->';
	}

	/**
	 * Hero with call to action.
	 *
	 * @return string
	 */
	private static function hero(): string {
		return '<!-- wp:group {"className":"fold-pattern-hero"} --><div class="wp-block-group fold-pattern-hero">'
			. self::paragraph( esc_html__( 'Welcome', 'fold' ), 'fold-pattern-kicker' )
			. self::heading( esc_html__( 'Build a fast, beautiful website for your business', 'fold' ), 2 )
			. self::paragraph( esc_html__( 'Write your story, show your products and let your visitors find what they need in a few clicks.', 'fold' ) )
			. self::buttons(
				array(
					array( esc_html__( 'Get started', 'fold' ), '' ),
					array( esc_html__( 'Learn more', 'fold' ), 'fold-pill' ),
				)
			)
			. '</div><!-- /wp:group -->';
	}

	/**
	 * Latest posts grid (Query Loop).
	 *
	 * @return string
	 */
	private static function latest_posts(): string {
		return '<!-- wp:group {"className":"fold-pattern-posts"} --><div class="wp-block-group fold-pattern-posts">'
			. self::heading( esc_html__( 'Latest articles', 'fold' ) )
			. '<!-- wp:query {"queryId":0,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false}} --><div class="wp-block-query">'
			. '<!-- wp:post-template {"layout":{"type":"grid","columnCount":3}} -->'
			. '<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9"} /-->'
			. '<!-- wp:post-title {"level":3,"isLink":true} /-->'
			. '<!-- wp:post-excerpt {"excerptLength":20} /-->'
			. '<!-- wp:post-date /-->'
			. '<!-- /wp:post-template -->'
			. '</div><!-- /wp:query -->'
			. '</div><!-- /wp:group -->';
	}

	/**
	 * One plan card.
	 *
	 * @param string             $name     Escaped plan name.
	 * @param string             $price    Escaped price text.
	 * @param array<int, string> $features Escaped feature lines.
	 * @param bool               $featured Highlighted plan.
	 * @return string
	 */
	private static function plan( string $name, string $price, array $features, bool $featured ): string {
		$class = 'is-style-fold-card' . ( $featured ? ' fold-pattern-featured' : '' );
		$html  = '<!-- wp:column --><div class="wp-block-column">'
			. '<!-- wp:group {"className":"' . $class . '"} --><div class="wp-block-group ' . $class . '">'
			. self::heading( $name, 3 )
			. self::paragraph( $price, 'fold-pattern-price' )
			. '<!-- wp:list {"className":"is-style-fold-check"} --><ul class="wp-block-list is-style-fold-check">';
		foreach ( $features as $feature ) {
			$html .= '<!-- wp:list-item --><li>' . $feature . '</li><!-- /wp:list-item -->';
		}
		$html .= '</ul><!-- /wp:list -->'
			. self::buttons( array( array( esc_html__( 'Choose plan', 'fold' ), $featured ? '' : 'fold-pill' ) ) )
			. '</div><!-- /wp:group -->'
			. '</div><!-- /wp:column -->';
		return $html;
	}

	/**
	 * Pricing plans.
	 *
	 * @return string
	 */
	private static function plans(): string {
		/* translators: Example monthly price in a pricing plan pattern; replace with a price in your currency. */
		$price_1 = esc_html__( '$5 / month', 'fold' );
		/* translators: Example monthly price in a pricing plan pattern; replace with a price in your currency. */
		$price_2 = esc_html__( '$12 / month', 'fold' );
		/* translators: Example monthly price in a pricing plan pattern; replace with a price in your currency. */
		$price_3 = esc_html__( '$25 / month', 'fold' );
		return '<!-- wp:group {"className":"fold-pattern-plans"} --><div class="wp-block-group fold-pattern-plans">'
			. self::heading( esc_html__( 'Choose your plan', 'fold' ), 2, true )
			. self::paragraph( esc_html__( 'Simple prices, no hidden costs. Upgrade or cancel at any time.', 'fold' ), '', true )
			. '<!-- wp:columns --><div class="wp-block-columns">'
			. self::plan(
				esc_html__( 'Starter', 'fold' ),
				$price_1,
				array( esc_html__( 'One website', 'fold' ), esc_html__( '10 GB storage', 'fold' ), esc_html__( 'Free SSL certificate', 'fold' ) ),
				false
			)
			. self::plan(
				esc_html__( 'Business', 'fold' ),
				$price_2,
				array( esc_html__( 'Five websites', 'fold' ), esc_html__( '50 GB storage', 'fold' ), esc_html__( 'Daily backups', 'fold' ) ),
				true
			)
			. self::plan(
				esc_html__( 'Professional', 'fold' ),
				$price_3,
				array( esc_html__( 'Unlimited websites', 'fold' ), esc_html__( '200 GB storage', 'fold' ), esc_html__( 'Priority support', 'fold' ) ),
				false
			)
			. '</div><!-- /wp:columns -->'
			. '</div><!-- /wp:group -->';
	}

	/**
	 * Frequently asked questions (Details blocks).
	 *
	 * @return string
	 */
	private static function faq(): string {
		$items = array(
			array( esc_html__( 'How long does delivery take?', 'fold' ), esc_html__( 'Orders are usually delivered within two to four working days.', 'fold' ) ),
			array( esc_html__( 'Can I change my order?', 'fold' ), esc_html__( 'Yes, contact us before the order ships and we will update it for you.', 'fold' ) ),
			array( esc_html__( 'Which payment methods do you accept?', 'fold' ), esc_html__( 'You can pay online with your bank card or choose another method at checkout.', 'fold' ) ),
			array( esc_html__( 'How do I get support?', 'fold' ), esc_html__( 'Send us a message from the contact page and we will answer as soon as possible.', 'fold' ) ),
		);
		$html  = '<!-- wp:group {"className":"fold-pattern-faq"} --><div class="wp-block-group fold-pattern-faq">'
			. self::heading( esc_html__( 'Frequently asked questions', 'fold' ) );
		foreach ( $items as $item ) {
			$html .= '<!-- wp:details --><details class="wp-block-details"><summary>' . $item[0] . '</summary>'
				. self::paragraph( $item[1] )
				. '</details><!-- /wp:details -->';
		}
		return $html . '</div><!-- /wp:group -->';
	}

	/**
	 * Contact band.
	 *
	 * @return string
	 */
	private static function contact_band(): string {
		return '<!-- wp:group {"className":"fold-pattern-band"} --><div class="wp-block-group fold-pattern-band">'
			. self::heading( esc_html__( 'Have a question?', 'fold' ), 2, true )
			. self::paragraph( esc_html__( 'Our team is happy to help you choose the right option.', 'fold' ), '', true )
			. self::buttons(
				array(
					array( esc_html__( 'Contact us', 'fold' ), 'fold-pill' ),
				),
				'center'
			)
			. '</div><!-- /wp:group -->';
	}
}
