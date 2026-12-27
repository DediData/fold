<?php
/**
 * Fold Main Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Fold
 */
final class Fold extends \DediData\Singleton {

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->theme_setup          = new Theme_Setup();
		$this->sidebar_registration = new Sidebar_Registration();
		$this->theme_assets         = new Theme_Assets();
		$this->theme_filters        = new Theme_Filters();
		$theme_hooks = new Theme_Hooks( $this, $this->theme_filters );
		$theme_hooks->register();
		\Fold\PWA::get_instance();
		( new Header_Slides() )->register_hooks();
	}

	/**
	 * Primary background utility class for the active color scheme.
	 *
	 * @var string
	 */
	public $primary_bg_mode = 'bg-light';

	/**
	 * Secondary background utility class for the active color scheme.
	 *
	 * @var string
	 */
	public $secondary_bg_mode = 'bg-dark';

	/**
	 * Theme setup service.
	 *
	 * @var Theme_Setup
	 */
	private $theme_setup;

	/**
	 * Sidebar registration service.
	 *
	 * @var Sidebar_Registration
	 */
	private $sidebar_registration;

	/**
	 * Theme assets service.
	 *
	 * @var Theme_Assets
	 */
	private $theme_assets;

	/**
	 * Theme filters service.
	 *
	 * @var Theme_Filters
	 */
	private $theme_filters;

	/**
	 * Sets up theme defaults and registers support for various WordPress features.
	 *
	 * @return void
	 */
	public function setup(): void {
		$this->theme_setup->setup();
	}

	/**
	 * Registers the theme sidebars.
	 *
	 * @return void
	 */
	public function widgets_init(): void {
		$this->sidebar_registration->register_sidebars();
	}

	/**
	 * Delegates add preconnect links to the theme assets service.
	 *
	 * @return void
	 */
	public function add_preconnect_links(): void {
		$this->theme_assets->add_preconnect_links();
	}

	/**
	 * Delegates the early head scripts to the theme assets service.
	 *
	 * @return void
	 */
	public function print_head_scripts(): void {
		$this->theme_assets->print_head_scripts();
	}

	/**
	 * Delegates enqueue all to the theme assets service.
	 *
	 * @return void
	 */
	public function enqueue_all(): void {
		$this->theme_assets->enqueue_all();
	}

	/**
	 * Delegates enqueue fonts to the theme assets service.
	 *
	 * @return void
	 */
	public function enqueue_fonts(): void {
		$this->theme_assets->enqueue_fonts();
	}

	/**
	 * Retrieve the current page URL.
	 *
	 * @return string Return current page url
	 */
	public function get_current_page_url(): string {
		$current_page_url = get_pagenum_link( 1 );

		return remove_query_arg(
			array( 'ordered-by', 'display-mode', 'items-no' ),
			$current_page_url
		);
	}

	/**
	 * Delegates excerpt more to the theme filters service.
	 *
	 * @return string
	 */
	public function excerpt_more( string $link ): string {
		return $this->theme_filters->excerpt_more( $link );
	}

	/**
	 * Delegates bs link pages to the theme filters service.
	 *
	 * @return string
	 */
	public function bs_link_pages( string $link ): string {
		return $this->theme_filters->bs_link_pages( $link );
	}

	/**
	 * Delegates bootstrap comment form fields to the theme filters service.
	 *
	 * @return array
	 */
	public function bootstrap_comment_form_fields( array $fields ): array {
		return $this->theme_filters->bootstrap_comment_form_fields( $fields );
	}

	/**
	 * Delegates bootstrap comment form to the theme filters service.
	 *
	 * @return array
	 */
	public function bootstrap_comment_form( array $args ): array {
		return $this->theme_filters->bootstrap_comment_form( $args );
	}

	/**
	 * Delegates add div nav widget to the theme filters service.
	 *
	 * @return array
	 */
	public function add_div_nav_widget( array $args ): array {
		return $this->theme_filters->add_div_nav_widget( $args );
	}

	/**
	 * Delegates body classes to the theme filters service.
	 *
	 * @return array
	 */
	public function body_classes( array $classes ): array {
		return $this->theme_filters->body_classes( $classes );
	}

	/**
	 * Delegates custom image attributes to the theme filters service.
	 *
	 * @return array
	 */
	public function custom_image_attributes( array $attr ): array {
		return $this->theme_filters->custom_image_attributes( $attr );
	}

	/**
	 * Delegates custom excerpt length to the theme filters service.
	 *
	 * @return int
	 */
	public function custom_excerpt_length( int $length ): int {
		return $this->theme_filters->custom_excerpt_length( $length );
	}

	/**
	 * Delegates order by stock status to the theme filters service.
	 *
	 * @return array
	 */
	public function order_by_stock_status( array $posts_clauses ): array {
		return $this->theme_filters->order_by_stock_status( $posts_clauses );
	}

	/**
	 * Delegates refresh cart count corner to the theme filters service.
	 *
	 * @return array
	 */
	public function refresh_cart_count_corner( $fragments ) {
		return $this->theme_filters->refresh_cart_count_corner( $fragments );
	}

	/**
	 * Generates custom background styles and header text colors.
	 *
	 * @return void
	 */
	public function change_custom_background_cb() {
		$this->theme_setup->change_custom_background_cb();
	}

	/**
	 * Delegates comment reply link to the theme filters service.
	 *
	 * @return string
	 */
	public function comment_reply_link( string $comment_reply_link ): string {
		return $this->theme_filters->comment_reply_link( $comment_reply_link );
	}

	/**
	 * Delegates edit comment link to the theme filters service.
	 *
	 * @return string
	 */
	public function edit_comment_link( string $link ): string {
		return $this->theme_filters->edit_comment_link( $link );
	}

	/**
	 * Delegates jc disable public walker to the theme filters service.
	 *
	 * @return bool
	 */
	public function jc_disable_public_walker(): bool {
		return $this->theme_filters->jc_disable_public_walker();
	}

	/**
	 * Delegates print title to the template tags service.
	 *
	 * @return void
	 */
	public static function print_title(): void {
		Template_Tags::print_title();
	}

	/**
	 * Delegates media embed sanitization to the template tags service.
	 *
	 * @param string $html Embedded media HTML.
	 * @return string Sanitized media HTML.
	 */
	public static function sanitize_media_embed_html( string $html ): string {
		return Template_Tags::sanitize_media_embed_html( $html );
	}

	/**
	 * Delegates get post icon to the template tags service.
	 *
	 * @return string
	 */
	public static function get_post_icon(): string {
		return Template_Tags::get_post_icon();
	}

	/**
	 * Delegates login link texts to the template tags service.
	 *
	 * @return array
	 */
	public static function login_link_texts(): array {
		return Template_Tags::login_link_texts();
	}

	/**
	 * Delegates validate comment form to the template tags service.
	 *
	 * @return void
	 */
	public static function validate_comment_form(): void {
		Template_Tags::validate_comment_form();
	}

	/**
	 * Delegates comments pagination to the template tags service.
	 *
	 * @return void
	 */
	public static function comments_pagination( $args = array() ): void {
		Template_Tags::comments_pagination( $args );
	}

	/**
	 * Delegates posts pagination to the template tags service.
	 *
	 * @return void
	 */
	public static function posts_pagination( $args = array() ): void {
		Template_Tags::posts_pagination( $args );
	}

	/**
	 * Delegates edit link to the template tags service.
	 *
	 * @return bool
	 */
	public static function edit_link(): bool {
		return Template_Tags::edit_link();
	}

	/**
	 * Delegates posted on to the template tags service.
	 *
	 * @return void
	 */
	public static function posted_on(): void {
		Template_Tags::posted_on();
	}

	/**
	 * Delegates modified on to the template tags service.
	 *
	 * @return void
	 */
	public static function modified_on(): void {
		Template_Tags::modified_on();
	}
}
