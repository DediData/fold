<?php
/**
 * Theme Hooks Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Theme_Hooks
 */
final class Theme_Hooks {

	/**
	 * Main theme instance.
	 *
	 * @var Fold
	 */
	private $theme;

	/**
	 * Theme filters service.
	 *
	 * @var Theme_Filters
	 */
	private $filters;

	/**
	 * Constructor.
	 *
	 * @param Fold          $theme   The main theme instance.
	 * @param Theme_Filters $filters The theme filters service.
	 */
	public function __construct( Fold $theme, Theme_Filters $filters ) {
		$this->theme   = $theme;
		$this->filters = $filters;
	}

	/**
	 * Registers the theme hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'after_setup_theme', array( $this->theme, 'setup' ), 10, 0 );
		add_action( 'widgets_init', array( $this->theme, 'widgets_init' ), 10, 0 );
		Widget_Tabs::register_hooks();
		Widget_Nav_Menu_Options::register_hooks();
		Search_Form::register_hooks();
		Block_Patterns::register_hooks();
		add_action( 'wp_enqueue_scripts', array( $this->theme, 'enqueue_all' ), 10, 0 );
		add_action( 'customize_register', array( '\Fold\Customizer', 'register' ) );
		add_action( 'customize_preview_init', array( '\Fold\Customizer', 'live_preview' ) );
		add_action( 'wp_head', array( $this->theme, 'print_head_scripts' ), 0, 0 );
		add_action( 'wp_head', array( $this->theme, 'add_preconnect_links' ) );
		add_filter( 'excerpt_more', array( $this->filters, 'excerpt_more' ), 1 );
		add_filter( 'wp_link_pages_args', array( $this->filters, 'wp_link_pages_args' ), PHP_INT_MAX );
		add_filter( 'wp_link_pages_link', array( $this->filters, 'bs_link_pages' ) );
		// Run theme defaults first so plugin callbacks at the default priority can customize the final fields and arguments.
		add_filter( 'comment_form_default_fields', array( $this->filters, 'bootstrap_comment_form_fields' ), 1 );
		add_filter( 'comment_form_defaults', array( $this->filters, 'bootstrap_comment_form' ), 1 );
		add_filter( 'widget_nav_menu_args', array( $this->filters, 'add_div_nav_widget' ) );
		add_filter( 'body_class', array( $this->filters, 'body_classes' ) );
		add_filter( 'wp_get_attachment_image_attributes', array( $this->filters, 'custom_image_attributes' ), 10, 1 );
		add_action( 'loop_start', array( $this->filters, 'prime_post_thumbnails' ), 10, 1 );
		add_filter( 'excerpt_length', array( $this->filters, 'custom_excerpt_length' ), 1 );
		add_filter( 'comment_reply_link', array( $this->filters, 'comment_reply_link' ), 10, 1 );
		add_filter( 'edit_comment_link', array( $this->filters, 'edit_comment_link' ), 10, 1 );
		// After wpautop/blocks (the_content) and after comment wpautop (priority 30) (ADR-0101).
		add_filter( 'the_content', array( $this->filters, 'wrap_content_tables' ), 20 );
		add_filter( 'comment_text', array( $this->filters, 'wrap_content_tables' ), 40 );
		// To support JC Submenu plugin.
		add_filter( 'jcs/enable_public_walker', array( $this->filters, 'jc_disable_public_walker' ) );
		add_filter( 'get_the_archive_title_prefix', '__return_empty_string', 1 );

		// Detect the WooCommerce API rather than the per-site plugin list.
		// This also supports WooCommerce activated network-wide on multisite.
		if ( function_exists( 'WC' ) ) {
			add_filter( 'woocommerce_add_to_cart_fragments', array( $this->filters, 'refresh_cart_count_corner' ) );
			// Shop design: styles, script and presentational wrappers on WooCommerce hooks (ADR-0122).
			WooCommerce::register_hooks();
		}
	}
}
