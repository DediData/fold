<?php
/**
 * Theme Service Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Theme_Service
 *
 * Singleton service that boots the theme. Its constructor registers all
 * theme hooks; the callbacks are the methods inherited from Fold (setup,
 * widgets, enqueues, filters and template helpers), so templates and
 * other code use Theme_Service directly instead of the former
 * procedural FOLD helper. functions.php only calls
 * Theme_Service::get_instance() to boot it.
 */
final class Theme_Service extends Fold {

	/**
	 * Constructor
	 *
	 * Registers the theme hooks. Customizer hooks are registered by
	 * Customizer_Service, PWA hooks by PWA and the sitemap endpoint
	 * and its wp_insert_post regeneration by Sitemap, all booted
	 * through their singletons here so a single Theme_Service
	 * instance wires up every feature exactly once.
	 */
	public function __construct() {
		add_action( 'after_setup_theme', array( $this, 'setup' ), 10, 0 );
		add_action( 'widgets_init', array( $this, 'widgets_init' ), 10, 0 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_all' ), 10, 0 );
		add_action( 'wp_head', array( $this, 'add_preconnect_links' ) );
		// Print the canonical link from Fold::print_canonical_link() instead of
		// core's rel_canonical(), so exactly one canonical tag is output.
		remove_action( 'wp_head', 'rel_canonical' );
		add_action( 'wp_head', array( $this, 'print_canonical_link' ) );
		// Print schema.org Article JSON-LD structured data for single posts.
		add_action( 'wp_head', array( $this, 'print_article_structured_data' ) );
		// Format every wp_title() result (the <title> tag in header.php is
		// built from wp_title() by get_document_title()) as the unique page
		// title followed by the site name, separated by a dash.
		add_filter( 'wp_title', array( $this, 'filter_wp_title' ), 10, 1 );
		add_filter( 'excerpt_more', array( $this, 'excerpt_more' ) );
		add_filter( 'wp_link_pages_link', array( $this, 'bs_link_pages' ) );
		add_filter( 'comment_form_default_fields', array( $this, 'bootstrap_comment_form_fields' ) );
		/** @psalm-suppress MixedArgumentTypeCoercion */
		add_filter( 'comment_form_defaults', array( $this, 'bootstrap_comment_form' ) );
		add_filter( 'widget_nav_menu_args', array( $this, 'add_div_nav_widget' ) );
		add_filter( 'body_class', array( $this, 'body_classes' ) );
		/** @psalm-suppress MixedArgumentTypeCoercion */
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'custom_image_attributes' ), 10, 1 );
		add_filter( 'excerpt_length', array( $this, 'custom_excerpt_length' ), 999 );
		add_filter( 'comment_reply_link', array( $this, 'comment_reply_link' ), 10, 1 );
		add_filter( 'edit_comment_link', array( $this, 'edit_comment_link' ), 10, 1 );
		// To support JC Submenu plugin
		/** @psalm-suppress HookNotFound */
		add_filter( 'jcs/enable_public_walker', array( $this, 'jc_disable_public_walker' ) );
		add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
		// Check if WooCommerce is active
		$active_plugins = apply_filters( 'active_plugins', get_option( 'active_plugins' ) );
		if ( is_array( $active_plugins ) && in_array( 'woocommerce/woocommerce.php', $active_plugins, true ) ) {
			// Order product collections by stock status, in stock products first.
			/** @psalm-suppress MixedArgumentTypeCoercion */
			add_filter( 'posts_clauses', array( $this, 'order_by_stock_status' ), 2000 );
			add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'refresh_cart_count_corner' ) );
		}
		// Boot the Customizer, PWA and Sitemap services through
		// their singletons.
		\Fold\Customizer_Service::get_instance();
		\Fold\PWA::get_instance();
		\Fold\Sitemap::get_instance();
	}
}
