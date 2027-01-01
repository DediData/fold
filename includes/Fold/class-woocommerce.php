<?php
/**
 * WooCommerce design support (ADR-0122).
 *
 * @package Fold
 */

namespace Fold;

/**
 * Loads the theme's WooCommerce styles and script where WooCommerce is used and adds small presentational
 * wrappers on WooCommerce's own action hooks. The theme never overrides WooCommerce templates.
 */
final class WooCommerce {

	/**
	 * WooCommerce classic widget ID bases whose output the theme styles.
	 */
	private const WIDGET_PREFIX = 'woocommerce_';

	/**
	 * Whether a product list widget is being printed (its thumbnails repeat the linked product name).
	 *
	 * @var bool
	 */
	private static $in_widget_list = false;

	/**
	 * Type of the quantity input WooCommerce is printing (`number`, `hidden` or `text` for read-only).
	 *
	 * @var string
	 */
	private static $quantity_type = '';

	/**
	 * Whether the single product's gallery and summary wrapper is open (printed once per product).
	 *
	 * @var bool
	 */
	private static $product_main_open = false;

	/**
	 * Registers the hooks. Called only when WooCommerce is active.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		// After WooCommerce registers its own styles (priority 10), so the dependency can be checked.
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 20, 0 );

		// Image frame for the sale flash, the product image and badges (WooCommerce prints both at 10).
		add_action( 'woocommerce_before_shop_loop_item_title', array( self::class, 'media_open' ), 9, 0 );
		add_action( 'woocommerce_before_shop_loop_item_title', array( self::class, 'stock_badge' ), 14, 0 );
		add_action( 'woocommerce_before_shop_loop_item_title', array( self::class, 'media_close' ), 15, 0 );
		add_action( 'woocommerce_before_subcategory_title', array( self::class, 'media_open' ), 9, 0 );
		add_action( 'woocommerce_before_subcategory_title', array( self::class, 'media_close' ), 15, 0 );

		// Single product (Q148): the sale flash (10), gallery (20) and summary share one wrapper, the two-column
		// row, so the sticky summary stops at the end of that row instead of sliding over the tabs (10), upsells
		// (15) and related products (20). Closed again at the end of the product if a template skipped the hook.
		add_action( 'woocommerce_before_single_product_summary', array( self::class, 'product_main_open' ), 1, 0 );
		add_action( 'woocommerce_after_single_product_summary', array( self::class, 'product_main_close' ), 1, 0 );
		add_action( 'woocommerce_after_single_product', array( self::class, 'product_main_close' ), 1, 0 );

		// One row for the result count (20) and the ordering form (30).
		add_action( 'woocommerce_before_shop_loop', array( self::class, 'toolbar_open' ), 19, 0 );
		add_action( 'woocommerce_before_shop_loop', array( self::class, 'toolbar_close' ), 31, 0 );

		// Quantity stepper (Q143): − and + buttons around WooCommerce's own number input, only for inputs
		// a visitor can change; the buttons are hidden by CSS until the script runs.
		add_filter( 'woocommerce_quantity_input_type', array( self::class, 'remember_quantity_type' ), PHP_INT_MAX, 1 );
		add_action( 'woocommerce_before_quantity_input_field', array( self::class, 'quantity_minus' ), 10, 0 );
		add_action( 'woocommerce_after_quantity_input_field', array( self::class, 'quantity_plus' ), 10, 0 );

		// Cart, checkout and order received use the full content width (owner decision, Q144).
		add_filter( 'is_active_sidebar', array( self::class, 'hide_sidebar' ), 10, 2 );

		// Accessibility: the store notice (a floating card) after the skip link, decorative widget thumbnails,
		// add-to-cart names that contain the visible button text.
		add_action( 'wp', array( self::class, 'move_store_notice' ), 10, 0 );
		add_filter( 'woocommerce_before_widget_product_list', array( self::class, 'widget_list_open' ), 10, 1 );
		add_filter( 'woocommerce_after_widget_product_list', array( self::class, 'widget_list_close' ), 10, 1 );
		add_filter( 'woocommerce_product_add_to_cart_description', array( self::class, 'add_to_cart_description' ), 10, 2 );
		add_filter( 'woocommerce_blocks_product_grid_item_html', array( self::class, 'grid_item_html' ), 10, 2 );
		add_filter( 'woocommerce_checkout_coupon_message', array( self::class, 'coupon_message' ), 10, 1 );
	}

	/**
	 * Prints WooCommerce's store notice in the footer instead of right after `<body>`: the theme styles it
	 * as a floating card, and the skip link stays the first focusable element of the page.
	 *
	 * @return void
	 */
	public static function move_store_notice(): void {
		if ( false !== has_action( 'wp_body_open', 'woocommerce_demo_store' ) ) {
			remove_action( 'wp_body_open', 'woocommerce_demo_store' );
			add_action( 'wp_footer', 'woocommerce_demo_store', 5 );
		}
	}

	/**
	 * Starts a product list widget: its thumbnails sit in the same link as the product name, so they get an
	 * empty alt text (the name is not read twice).
	 *
	 * @param string $html Opening list markup.
	 * @return string
	 */
	public static function widget_list_open( $html ) {
		self::$in_widget_list = true;
		add_filter( 'wp_get_attachment_image_attributes', array( self::class, 'decorative_image' ), 20, 1 );
		return $html;
	}

	/**
	 * Ends a product list widget.
	 *
	 * @param string $html Closing list markup.
	 * @return string
	 */
	public static function widget_list_close( $html ) {
		self::$in_widget_list = false;
		remove_filter( 'wp_get_attachment_image_attributes', array( self::class, 'decorative_image' ), 20 );
		return $html;
	}

	/**
	 * Empty alt text for thumbnails inside a product list widget.
	 *
	 * @param array $attributes Image attributes.
	 * @return array
	 */
	public static function decorative_image( $attributes ) {
		if ( self::$in_widget_list && is_array( $attributes ) ) {
			$attributes['alt'] = '';
		}
		return $attributes;
	}

	/**
	 * Product grid blocks (Newest, On Sale, Handpicked, the empty cart's "New in store", …) put the image in
	 * the same link as the product name: the image gets an empty alt text so the name is not read twice.
	 *
	 * @param string $html Product grid item markup.
	 * @param object $data Item parts (`image`, `title`, …).
	 * @return string
	 */
	public static function grid_item_html( $html, $data ) {
		if ( ! is_string( $html ) || ! is_object( $data ) || empty( $data->image ) || empty( $data->title ) || ! is_string( $data->image ) ) {
			return $html;
		}
		$image = preg_replace( '/(<img\b[^>]*?\salt=)"[^"]*"/i', '$1""', $data->image, 1 );
		return is_string( $image ) ? str_replace( $data->image, $image, $html ) : $html;
	}

	/**
	 * The classic checkout's "Have a coupon?" toggle: WooCommerce gives it an `aria-label` that does not
	 * contain its visible text (WCAG 2.5.3); without it the visible text is the accessible name.
	 *
	 * @param string $message Notice markup.
	 * @return string
	 */
	public static function coupon_message( $message ) {
		if ( ! is_string( $message ) || false === strpos( $message, 'showcoupon' ) ) {
			return $message;
		}
		$clean = preg_replace( '/(<a\b[^>]*?)\saria-label="[^"]*"/i', '$1', $message, 1 );
		return is_string( $clean ) ? $clean : $message;
	}

	/**
	 * Makes the accessible name of an add-to-cart button contain its visible text (WCAG 2.5.3), for
	 * translations whose description does not contain the button text. WooCommerce uses the description as
	 * the button's `aria-label` in shop loops, product grid blocks and the Store API (All Products block).
	 *
	 * @param string      $description Button description.
	 * @param \WC_Product $product     Product.
	 * @return string
	 */
	public static function add_to_cart_description( $description, $product ) {
		if ( ! is_string( $description ) || '' === $description || ! $product instanceof \WC_Product ) {
			return $description;
		}
		$text = trim( wp_strip_all_tags( (string) $product->add_to_cart_text() ) );
		if ( '' !== $text && false === stripos( html_entity_decode( $description, ENT_QUOTES, 'UTF-8' ), html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) ) {
			/* translators: 1: visible button text (e.g. "Read more"), 2: product name. */
			$description = sprintf( __( '%1$s: %2$s', 'fold' ), $text, wp_strip_all_tags( $product->get_name() ) );
		}
		return $description;
	}

	/**
	 * Enqueues `fold-woocommerce` CSS and JS on pages that show WooCommerce output.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		if ( ! self::needed() ) {
			return;
		}
		$version = wp_get_theme( get_template() )->get( 'Version' );
		$version = is_string( $version ) ? $version : '';
		// Load after WooCommerce's stylesheet when it is used; sites that turned it off still get ours.
		$dependencies = wp_style_is( 'woocommerce-general', 'registered' ) ? array( 'fold-style', 'woocommerce-general' ) : array( 'fold-style' );
		wp_enqueue_style( 'fold-woocommerce', Asset_Path::template_uri( '/assets/css/fold-woocommerce.css' ), $dependencies, $version, 'all' );
		wp_enqueue_script(
			'fold-woocommerce',
			Asset_Path::template_uri( '/assets/js/fold-woocommerce.js' ),
			array(),
			$version,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}

	/**
	 * Whether the current request shows WooCommerce output: a WooCommerce page, singular content with
	 * WooCommerce blocks or shortcodes, or a WooCommerce widget in an active widget area.
	 *
	 * @return bool
	 */
	public static function needed(): bool {
		if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) {
			$needed = true;
		} else {
			$needed = self::content_has_woocommerce() || self::widgets_have_woocommerce();
		}

		/**
		 * Filters whether the theme's WooCommerce stylesheet and script load on this request.
		 *
		 * @param bool $needed True on WooCommerce pages, content with WooCommerce blocks or shortcodes, and
		 *                     pages with a WooCommerce widget.
		 */
		return (bool) apply_filters( 'fold_woocommerce_assets', $needed );
	}

	/**
	 * Whether the queried singular post holds WooCommerce blocks or shortcodes.
	 *
	 * @return bool
	 */
	public static function content_has_woocommerce(): bool {
		if ( ! is_singular() ) {
			return false;
		}
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}
		return false !== strpos( $post->post_content, '<!-- wp:woocommerce/' )
			|| 1 === preg_match( '/\[(?:products|product|product_page|product_category|product_categories|recent_products|featured_products|sale_products|best_selling_products|top_rated_products|add_to_cart|woocommerce_[a-z_]+)[\s\]]/', $post->post_content );
	}

	/**
	 * Whether an active widget area holds a WooCommerce classic widget or a block widget with a WooCommerce block.
	 *
	 * @return bool
	 */
	private static function widgets_have_woocommerce(): bool {
		static $result = null;
		if ( null !== $result ) {
			return $result;
		}
		$result = false;
		$blocks = null;
		foreach ( wp_get_sidebars_widgets() as $sidebar => $widgets ) {
			if ( 'wp_inactive_widgets' === $sidebar || ! is_array( $widgets ) ) {
				continue;
			}
			foreach ( $widgets as $widget_id ) {
				$widget_id = (string) $widget_id;
				if ( 0 === strpos( $widget_id, self::WIDGET_PREFIX ) ) {
					$result = true;
					return $result;
				}
				if ( 1 === preg_match( '/^block-(\d+)$/', $widget_id, $match ) ) {
					if ( null === $blocks ) {
						$blocks = (array) get_option( 'widget_block', array() );
					}
					$content = isset( $blocks[ $match[1] ]['content'] ) ? (string) $blocks[ $match[1] ]['content'] : '';
					if ( false !== strpos( $content, '<!-- wp:woocommerce/' ) ) {
						$result = true;
						return $result;
					}
				}
			}
		}
		return $result;
	}

	/**
	 * Opens the image frame of a product or category card.
	 *
	 * @return void
	 */
	public static function media_open(): void {
		echo '<div class="fold-product-media">';
	}

	/**
	 * Opens the wrapper of the single product's gallery and summary, once.
	 *
	 * @return void
	 */
	public static function product_main_open(): void {
		if ( self::$product_main_open ) {
			return;
		}
		self::$product_main_open = true;
		echo '<div class="fold-product-main">';
	}

	/**
	 * Closes the wrapper of the single product's gallery and summary when it is open.
	 *
	 * @return void
	 */
	public static function product_main_close(): void {
		if ( ! self::$product_main_open ) {
			return;
		}
		self::$product_main_open = false;
		echo '</div>';
	}

	/**
	 * Closes the image frame of a product or category card.
	 *
	 * @return void
	 */
	public static function media_close(): void {
		echo '</div>';
	}

	/**
	 * Prints an "Out of stock" badge in the image frame of a product that cannot be bought now.
	 *
	 * @return void
	 */
	public static function stock_badge(): void {
		global $product;
		if ( ! $product instanceof \WC_Product || $product->is_in_stock() ) {
			return;
		}
		echo '<span class="fold-stock-badge">' . esc_html__( 'Out of stock', 'fold' ) . '</span>';
	}

	/**
	 * Opens the shop toolbar (result count and ordering).
	 *
	 * @return void
	 */
	public static function toolbar_open(): void {
		echo '<div class="fold-shop-toolbar">';
	}

	/**
	 * Closes the shop toolbar.
	 *
	 * @return void
	 */
	public static function toolbar_close(): void {
		echo '</div>';
	}

	/**
	 * Remembers the type of the quantity input being printed, so the stepper skips fixed quantities.
	 *
	 * @param string $type Input type.
	 * @return string
	 */
	public static function remember_quantity_type( $type ) {
		self::$quantity_type = is_string( $type ) ? $type : '';
		return $type;
	}

	/**
	 * Prints the "decrease" button of the quantity stepper before the input.
	 *
	 * @return void
	 */
	public static function quantity_minus(): void {
		self::quantity_button( 'minus', 'fas fa-minus', __( 'Decrease quantity', 'fold' ) );
	}

	/**
	 * Prints the "increase" button of the quantity stepper after the input.
	 *
	 * @return void
	 */
	public static function quantity_plus(): void {
		self::quantity_button( 'plus', 'fas fa-plus', __( 'Increase quantity', 'fold' ) );
		self::$quantity_type = '';
	}

	/**
	 * Prints one stepper button for a changeable quantity input.
	 *
	 * @param string $kind  `minus` or `plus`.
	 * @param string $icon  Icon classes.
	 * @param string $label Accessible name.
	 * @return void
	 */
	private static function quantity_button( string $kind, string $icon, string $label ): void {
		if ( 'number' !== self::$quantity_type ) {
			return;
		}
		printf(
			'<button type="button" class="fold-qty-btn fold-qty-%1$s" aria-label="%2$s"><i class="%3$s" aria-hidden="true"></i></button>',
			esc_attr( $kind ),
			esc_attr( $label ),
			esc_attr( $icon )
		);
	}

	/**
	 * Reports the main sidebar as inactive on the cart and checkout pages (block or shortcode, order received
	 * and order pay included), so the theme templates give them the full content width.
	 *
	 * @param bool       $is_active Whether the sidebar has widgets.
	 * @param int|string $index     Sidebar ID.
	 * @return bool
	 */
	public static function hide_sidebar( $is_active, $index ) {
		if ( ! $is_active || 'sidebar-1' !== $index || is_admin() || ! did_action( 'wp' ) ) {
			return $is_active;
		}
		return ! self::sidebar_hidden();
	}

	/**
	 * Whether the main sidebar is hidden on the current request.
	 *
	 * @return bool
	 */
	private static function sidebar_hidden(): bool {
		static $hidden = null;
		if ( null === $hidden ) {
			$default = function_exists( 'is_cart' ) && function_exists( 'is_checkout' ) && ( is_cart() || is_checkout() );

			/**
			 * Filters whether the main sidebar is hidden on this request.
			 *
			 * @param bool $hidden True on the cart and checkout pages (order received and order pay included).
			 */
			$hidden = (bool) apply_filters( 'fold_woocommerce_hide_sidebar', $default );
		}
		return $hidden;
	}
}
