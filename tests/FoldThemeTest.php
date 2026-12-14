<?php
/**
 * Tests for the Fold theme behaviour class and its Theme_Service
 * singleton subclass (includes/Fold/Fold.php and
 * includes/Fold/Theme_Service.php).
 *
 * These tests need no WordPress install: the stubs in
 * tests/bootstrap.php stand in for the WordPress functions the methods
 * call, record enqueues/supports/sidebars and let each test configure
 * conditionals such as is_admin(), is_rtl() and the theme mods.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for Fold and Theme_Service.
 */
final class FoldThemeTest extends FoldTestCase {

	/**
	 * The Fold constructor is intentionally empty and the background
	 * mode properties keep their light/dark defaults.
	 *
	 * @return void
	 */
	public function test_constructor_defaults(): void {
		$fold = new \Fold\Fold();
		$this->assertSame( 'bg-light', $fold->primary_bg_mode );
		$this->assertSame( 'bg-dark', $fold->secondary_bg_mode );
	}

	/**
	 * Theme_Service::__construct() registers every theme hook, boots
	 * the Customizer and PWA services, and only registers the
	 * WooCommerce hooks when the plugin is active.
	 *
	 * @return void
	 */
	public function test_theme_service_constructor_registers_hooks(): void {
		$this->reset_stub_state();
		$before = $this->hook_count();
		new \Fold\Theme_Service();
		$tags = $this->hook_tags_since( $before );
		foreach ( array( 'after_setup_theme', 'widgets_init', 'wp_enqueue_scripts', 'wp_head', 'wp_title', 'excerpt_more', 'wp_link_pages_link', 'comment_form_default_fields', 'comment_form_defaults', 'widget_nav_menu_args', 'body_class', 'wp_get_attachment_image_attributes', 'excerpt_length', 'comment_reply_link', 'edit_comment_link', 'jcs/enable_public_walker', 'get_the_archive_title_prefix' ) as $expected_tag ) {
			$this->assertContains( $expected_tag, $tags, 'Hook ' . $expected_tag . ' is registered' );
		}
		$this->assertNotContains( 'posts_clauses', $tags, 'WooCommerce hooks stay off without WooCommerce' );
		$this->assertNotContains( 'woocommerce_add_to_cart_fragments', $tags );

		$this->reset_stub_state();
		$GLOBALS['fold_stub_options']['active_plugins'] = array( 'woocommerce/woocommerce.php' );
		$before                                         = $this->hook_count();
		new \Fold\Theme_Service();
		$tags = $this->hook_tags_since( $before );
		$this->assertContains( 'posts_clauses', $tags );
		$this->assertContains( 'woocommerce_add_to_cart_fragments', $tags );
	}

	/**
	 * setup() registers textdomain, starter content, theme supports,
	 * nav menus, image sizes and the LTR editor stylesheet.
	 *
	 * @return void
	 */
	public function test_setup_registers_supports_menus_and_ltr_editor_style(): void {
		$fold = new \Fold\Fold();
		$fold->setup();

		$this->assertNotEmpty( $GLOBALS['fold_stub_textdomains'] );
		$this->assertSame( 'fold', $GLOBALS['fold_stub_textdomains'][0][0] );

		$supports = $GLOBALS['fold_stub_theme_supports'];
		foreach ( array( 'starter-content', 'custom-background', 'custom-header', 'automatic-feed-links', 'post-thumbnails', 'customize-selective-refresh-widgets', 'woocommerce', 'wc-product-gallery-lightbox', 'html5', 'post-formats', 'custom-logo', 'wp-block-styles', 'responsive-embeds', 'align-wide', 'editor-styles', 'rank-math-breadcrumbs', 'yoast-breadcrumbs' ) as $feature ) {
			$this->assertArrayHasKey( $feature, $supports, 'Theme supports ' . $feature );
		}
		// header.php prints the <title> tag itself via wp_title(), so
		// title-tag support must not be declared or WordPress would
		// print a second title tag on wp_head.
		$this->assertArrayNotHasKey( 'title-tag', $supports, 'Theme does not declare title-tag support' );
		$this->assertContains( 'search-form', $supports['html5'] );
		$this->assertContains( 'gallery', $supports['post-formats'] );
		$this->assertSame( 80, $supports['custom-logo']['width'] );
		$this->assertArrayHasKey( 'wp-head-callback', $supports['custom-background'] );
		$this->assertSame( 'change_custom_background_cb', $supports['custom-background']['wp-head-callback'][1] );
		$this->assertArrayHasKey( 'nav_menus', $supports['starter-content'] );
		$this->assertArrayHasKey( 'widgets', $supports['starter-content'] );

		$this->assertSame( array( 'primary', 'top-menu-side', 'header', 'header-right', 'bottom' ), array_keys( $GLOBALS['fold_stub_nav_menus'] ) );
		$this->assertSame( array( 2000, 1200, true ), $GLOBALS['fold_stub_image_sizes']['fold-featured-image'] );
		$this->assertSame( array( 90, 90, true ), $GLOBALS['fold_stub_image_sizes']['fold-thumbnail-avatar'] );
		$this->assertSame( array( 'assets/css/editor-style.css' ), $GLOBALS['fold_stub_editor_styles'] );
		$this->assertArrayHasKey( 'default-header', $GLOBALS['fold_stub_default_headers'] );
	}

	/**
	 * setup() on a Persian RTL locale loads the Persian fonts and the
	 * RTL editor stylesheet instead of the LTR one.
	 *
	 * @return void
	 */
	public function test_setup_persian_rtl_editor_styles(): void {
		$GLOBALS['fold_stub_locale'] = 'fa_IR';
		$GLOBALS['fold_stub_is_rtl'] = true;
		$fold                        = new \Fold\Fold();
		$fold->setup();
		$this->assertContains( 'assets/fonts/persian-fonts.css', $GLOBALS['fold_stub_editor_styles'] );
		$this->assertContains( 'assets/css/editor-style-rtl.css', $GLOBALS['fold_stub_editor_styles'] );
		$this->assertNotContains( 'assets/css/editor-style.css', $GLOBALS['fold_stub_editor_styles'] );
	}

	/**
	 * widgets_init() registers all eleven widget areas with the
	 * expected IDs.
	 *
	 * @return void
	 */
	public function test_widgets_init_registers_all_sidebars(): void {
		$fold = new \Fold\Fold();
		$fold->widgets_init();
		$ids = array();
		foreach ( $GLOBALS['fold_stub_sidebars'] as $sidebar ) {
			$ids[] = $sidebar['id'];
		}
		$this->assertSame(
			array( 'sidebar-1', 'frontend-content-top', 'frontend-content-bottom', 'content-top', 'content-bottom', 'footer-top', 'footer-bottom', 'footer-column-1', 'footer-column-2', 'footer-column-3', 'footer-column-4' ),
			$ids
		);
		$this->assertSame( '<div id="%1$s" class="widget %2$s">', $GLOBALS['fold_stub_sidebars'][0]['before_widget'] );
	}

	/**
	 * add_preconnect_links() emits Google Fonts hints outside Persian
	 * locales and the Gravatar hint on singular views with open
	 * comments only.
	 *
	 * @return void
	 */
	public function test_add_preconnect_links(): void {
		$fold                             = new \Fold\Fold();
		$GLOBALS['fold_stub_is_singular'] = true;
		$GLOBALS['fold_stub_comments_open'] = true;
		$output                           = $this->capture_output(
			function () use ( $fold ) {
				$fold->add_preconnect_links();
			}
		);
		$this->assertStringContainsString( 'https://fonts.googleapis.com', $output );
		$this->assertStringContainsString( 'https://fonts.gstatic.com', $output );
		$this->assertStringContainsString( 'https://secure.gravatar.com/', $output );

		$this->reset_stub_state();
		$GLOBALS['fold_stub_locale'] = 'fa_IR';
		$output                      = $this->capture_output(
			function () use ( $fold ) {
				$fold->add_preconnect_links();
			}
		);
		$this->assertSame( '', $output, 'No preconnect hints on Persian locales or non-singular views' );
	}

	/**
	 * enqueue_all() on a non-singular LTR view enqueues Bootstrap
	 * (LTR build), Font Awesome, the theme style and dedidata.js, and
	 * skips LightBox2 and comment-reply.
	 *
	 * @return void
	 */
	public function test_enqueue_all_ltr_non_singular(): void {
		$fold = new \Fold\Fold();
		$fold->enqueue_all();

		$scripts = $GLOBALS['fold_stub_enqueued_scripts'];
		$styles  = $GLOBALS['fold_stub_enqueued_styles'];
		$this->assertArrayHasKey( 'bootstrap', $scripts );
		$this->assertStringEndsWith( '/bootstrap.bundle.min.js', $scripts['bootstrap']['src'] );
		$this->assertSame( '1.2.3', $scripts['bootstrap']['ver'] );
		$this->assertTrue( $scripts['bootstrap']['args']['in_footer'] );
		$this->assertArrayHasKey( 'bootstrap', $styles );
		$this->assertArrayHasKey( 'font-awesome', $styles );
		$this->assertArrayHasKey( 'theme-style', $styles );
		$this->assertSame( array( 'bootstrap' ), $styles['theme-style']['deps'] );
		$this->assertArrayHasKey( 'dedidata', $scripts );
		$this->assertSame( array( 'jquery', 'bootstrap' ), $scripts['dedidata']['deps'] );
		$this->assertArrayNotHasKey( 'lightbox2', $scripts );
		$this->assertArrayNotHasKey( 'lightbox2', $styles );
		$this->assertArrayNotHasKey( 'comment-reply', $scripts );
		$this->assertArrayNotHasKey( 'rtl', $GLOBALS['fold_stub_style_data']['theme-style'] ?? array() );
		$this->assertArrayHasKey( 'dedidata-google-fonts', $styles, 'enqueue_fonts() is called by enqueue_all()' );
	}

	/**
	 * enqueue_all() on a singular RTL view with open threaded comments
	 * enqueues the RTL Bootstrap build, LightBox2 and comment-reply,
	 * and skips the bundled Font Awesome when the plugin provides it.
	 *
	 * @return void
	 */
	public function test_enqueue_all_rtl_singular_with_comments(): void {
		$GLOBALS['fold_stub_is_rtl']        = true;
		$GLOBALS['fold_stub_is_singular']   = true;
		$GLOBALS['fold_stub_comments_open'] = true;
		$GLOBALS['fold_stub_is_plugin_active'] = true;
		$fold                               = new \Fold\Fold();
		$fold->enqueue_all();

		$scripts = $GLOBALS['fold_stub_enqueued_scripts'];
		$styles  = $GLOBALS['fold_stub_enqueued_styles'];
		$this->assertArrayHasKey( 'bootstrap-rtl', $styles );
		$this->assertStringEndsWith( '/bootstrap.rtl.min.css', $styles['bootstrap-rtl']['src'] );
		$this->assertSame( array( 'bootstrap-rtl' ), $styles['theme-style']['deps'] );
		$this->assertSame( 'replace', $GLOBALS['fold_stub_style_data']['theme-style']['rtl'] );
		$this->assertArrayHasKey( 'lightbox2', $styles );
		$this->assertArrayHasKey( 'lightbox2', $scripts );
		$this->assertSame( array( 'jquery' ), $scripts['lightbox2']['deps'] );
		$this->assertArrayHasKey( 'comment-reply', $scripts );
		$this->assertArrayNotHasKey( 'font-awesome', $styles );
	}

	/**
	 * enqueue_fonts() picks the locale font stylesheet and inline
	 * font-family rules for each supported locale group.
	 *
	 * @param string $locale       Locale to configure.
	 * @param string $handle       Expected style handle.
	 * @param string $src_fragment Expected stylesheet fragment.
	 * @param string $font_family  Expected inline font-family fragment.
	 * @dataProvider locale_font_provider
	 * @return void
	 */
	public function test_enqueue_fonts_for_locales( string $locale, string $handle, string $src_fragment, string $font_family ): void {
		$GLOBALS['fold_stub_locale'] = $locale;
		$fold                        = new \Fold\Fold();
		$fold->enqueue_fonts();
		$styles = $GLOBALS['fold_stub_enqueued_styles'];
		$this->assertArrayHasKey( $handle, $styles, 'Locale ' . $locale . ' enqueues ' . $handle );
		$this->assertStringContainsString( $src_fragment, $styles[ $handle ]['src'] );
		$this->assertStringContainsString( $font_family, $GLOBALS['fold_stub_inline_styles']['theme-style'] );
	}

	/**
	 * Data provider for test_enqueue_fonts_for_locales().
	 *
	 * @return array<string, array<int, string>>
	 */
	public function locale_font_provider(): array {
		return array(
			'Persian (Iran)'      => array( 'fa_IR', 'dedidata-persian-fonts', '/assets/fonts/persian-fonts.css', 'vazirmatn' ),
			'Persian (Afghanistan)' => array( 'fa_AF', 'dedidata-persian-fonts', '/assets/fonts/persian-fonts.css', 'vazirmatn' ),
			'Bengali'             => array( 'bn_BD', 'dedidata-google-fonts', 'family=Hind+Siliguri', '"Hind Siliguri"' ),
			'Hebrew'              => array( 'he_IL', 'dedidata-google-fonts', 'family=Rubik', 'Rubik' ),
			'Hindi'               => array( 'hi_IN', 'dedidata-google-fonts', 'family=Poppins', 'Poppins' ),
			'Japanese'            => array( 'ja_JP', 'dedidata-google-fonts', 'family=Noto+Sans+JP', '"Noto Sans JP"' ),
			'Korean'              => array( 'ko_KR', 'dedidata-google-fonts', 'family=Noto+Sans+KR', '"Noto Sans KR"' ),
			'Chinese (Simplified)' => array( 'zh_CN', 'dedidata-google-fonts', 'family=Noto+Sans+SC', '"Noto Sans SC"' ),
			'Default English'     => array( 'en_US', 'dedidata-google-fonts', 'family=Roboto:300', 'Roboto' ),
		);
	}

	/**
	 * get_current_page_url() builds the scheme, host and path and
	 * strips the query string; without server variables it is empty.
	 *
	 * @return void
	 */
	public function test_get_current_page_url(): void {
		$fold = new \Fold\Fold();

		$_SERVER['HTTP_HOST']   = 'example.test';
		$_SERVER['REQUEST_URI'] = '/page/2?foo=bar&baz=1';
		$this->assertSame( 'http://example.test/page/2', $fold->get_current_page_url() );

		$GLOBALS['fold_stub_is_ssl'] = true;
		$this->assertSame( 'https://example.test/page/2', $fold->get_current_page_url() );

		unset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] );
		$this->assertSame( '', $fold->get_current_page_url() );
	}

	/**
	 * excerpt_more() returns the link unchanged in the admin and a
	 * Bootstrap "Continue reading" button on the frontend.
	 *
	 * @return void
	 */
	public function test_excerpt_more(): void {
		$fold = new \Fold\Fold();
		$GLOBALS['fold_stub_is_admin'] = true;
		$this->assertSame( '...', $fold->excerpt_more( '...' ) );

		$GLOBALS['fold_stub_is_admin'] = false;
		$output                        = $fold->excerpt_more( '...' );
		$this->assertStringStartsWith( ' &hellip; ', $output );
		$this->assertStringContainsString( 'class="more-link btn btn-outline-primary"', $output );
		$this->assertStringContainsString( 'href="https://example.test/sample-post"', $output );
		$this->assertStringContainsString( 'title="Sample Post"', $output );
		$this->assertStringContainsString( 'Continue reading', $output );
	}

	/**
	 * bs_link_pages() wraps the current page number and converts
	 * regular page links to Bootstrap pagination items.
	 *
	 * @return void
	 */
	public function test_bs_link_pages(): void {
		$fold = new \Fold\Fold();
		$this->assertSame( '<li class="active"><span aria-hidden="true">2</span></li>', $fold->bs_link_pages( '2' ) );
		$this->assertSame(
			'<li class="page-item"><a class="post-page-numbers page-link active" href="https://example.test/page/3">3</a></li>',
			$fold->bs_link_pages( '<a class="post-page-numbers current" href="https://example.test/page/3">3</a>' )
		);
	}

	/**
	 * bootstrap_comment_form_fields() builds Bootstrap fields with the
	 * current commenter values and the required markers.
	 *
	 * @return void
	 */
	public function test_bootstrap_comment_form_fields(): void {
		$fold   = new \Fold\Fold();
		$fields = $fold->bootstrap_comment_form_fields( array( 'ignored' => 'x' ) );
		$this->assertSame( array( 'author', 'email', 'url' ), array_keys( $fields ) );
		$this->assertStringContainsString( 'Jane Commenter', $fields['author'] );
		$this->assertStringContainsString( 'jane@example.test', $fields['email'] );
		$this->assertStringContainsString( 'https://jane.example.test', $fields['url'] );
		$this->assertStringContainsString( "aria-required='true'", $fields['author'] );
		$this->assertStringContainsString( 'Please enter your name!', $fields['author'] );

		$GLOBALS['fold_stub_options']['require_name_email'] = 0;
		$fields                                             = $fold->bootstrap_comment_form_fields( array() );
		$this->assertStringNotContainsString( 'aria-required', $fields['author'] );
		$this->assertStringNotContainsString( 'Name *', $fields['author'] );
	}

	/**
	 * bootstrap_comment_form() replaces the comment field with
	 * Bootstrap markup, sets the submit class and preserves the rest.
	 *
	 * @return void
	 */
	public function test_bootstrap_comment_form(): void {
		$fold = new \Fold\Fold();
		$args = $fold->bootstrap_comment_form( array( 'title_reply' => 'Leave a Reply' ) );
		$this->assertSame( 'Leave a Reply', $args['title_reply'] );
		$this->assertSame( 'btn btn-outline-primary', $args['class_submit'] );
		$this->assertStringContainsString( 'id="comment"', $args['comment_field'] );
		$this->assertStringContainsString( 'Please enter your comment!', $args['comment_field'] );
	}

	/**
	 * add_div_nav_widget() sets the stacked nav menu class and the
	 * Bootstrap nav widget walker.
	 *
	 * @return void
	 */
	public function test_add_div_nav_widget(): void {
		$fold = new \Fold\Fold();
		$args = $fold->add_div_nav_widget( array( 'menu_class' => '' ) );
		$this->assertSame( 'nav nav-stacked', $args['menu_class'] );
		$this->assertInstanceOf( 'Fold\\Walker_Bootstrap_Nav_Widget', $args['walker'] );
	}

	/**
	 * body_classes() adds group-blog, hfeed and customizer classes
	 * conditionally, resolves the bootstrap theme class and flips the
	 * background mode properties for dark themes.
	 *
	 * @return void
	 */
	public function test_body_classes(): void {
		$fold = new \Fold\Fold();

		$classes = $fold->body_classes( array( 'base' ) );
		$this->assertContains( 'hfeed', $classes );
		$this->assertContains( 'light-theme', $classes );
		$this->assertContains( 'non-top-menu', $classes );
		$this->assertNotContains( 'is-dark-theme', $classes );
		$this->assertSame( 'bg-light', $fold->primary_bg_mode );
		$this->assertSame( 'bg-dark', $fold->secondary_bg_mode );

		$GLOBALS['fold_stub_is_multi_author']      = true;
		$GLOBALS['fold_stub_is_customize_preview'] = true;
		$GLOBALS['fold_stub_is_singular']          = true;
		$GLOBALS['fold_stub_has_nav_menu']         = true;
		$GLOBALS['fold_stub_theme_mods']           = array( 'bootstrap_theme' => 'dark' );
		$classes                                   = $fold->body_classes( array() );
		$this->assertContains( 'group-blog', $classes );
		$this->assertContains( 'fold-customizer', $classes );
		$this->assertNotContains( 'hfeed', $classes );
		$this->assertNotContains( 'non-top-menu', $classes );
		$this->assertContains( 'dark-theme', $classes );
		$this->assertContains( 'is-dark-theme', $classes );
		$this->assertSame( 'bg-dark', $fold->primary_bg_mode );
		$this->assertSame( 'bg-light', $fold->secondary_bg_mode );

		$GLOBALS['fold_stub_theme_mods'] = array( 'bootstrap_theme' => 'bogus' );
		$classes                         = $fold->body_classes( array() );
		$this->assertContains( 'light-theme', $classes );
		$this->assertSame( 'bg-light', $fold->primary_bg_mode );

		$GLOBALS['fold_stub_theme_mods'] = array( 'bootstrap_theme' => 'dark-only' );
		$classes                         = $fold->body_classes( array() );
		$this->assertContains( 'dark-only-theme', $classes );
		$this->assertContains( 'is-dark-theme', $classes );
	}

	/**
	 * custom_image_attributes() copies a non-empty alt text to
	 * title, and fills an empty or missing alt text (from the
	 * title, or with a generic default) so it is never empty.
	 *
	 * @return void
	 */
	public function test_custom_image_attributes(): void {
		$fold = new \Fold\Fold();
		$this->assertSame( array( 'alt' => 'Alt text', 'title' => 'Alt text' ), $fold->custom_image_attributes( array( 'alt' => 'Alt text' ) ) );
		$this->assertSame( array( 'alt' => 'Image' ), $fold->custom_image_attributes( array( 'alt' => '' ) ) );
		$this->assertSame( array( 'class' => 'x', 'alt' => 'Image' ), $fold->custom_image_attributes( array( 'class' => 'x' ) ) );
	}

	/**
	 * custom_excerpt_length() passes the length through in the admin
	 * and forces 75 words on the frontend.
	 *
	 * @return void
	 */
	public function test_custom_excerpt_length(): void {
		$fold = new \Fold\Fold();
		$GLOBALS['fold_stub_is_admin'] = true;
		$this->assertSame( 55, $fold->custom_excerpt_length( 55 ) );
		$GLOBALS['fold_stub_is_admin'] = false;
		$this->assertSame( 75, $fold->custom_excerpt_length( 55 ) );
	}

	/**
	 * order_by_stock_status() returns an empty array without $wpdb,
	 * leaves non-WooCommerce queries alone and rewrites the clauses
	 * on WooCommerce shop loops.
	 *
	 * @return void
	 */
	public function test_order_by_stock_status(): void {
		$fold    = new \Fold\Fold();
		$clauses = array(
			'join'    => ' LEFT JOIN wp_posts',
			'orderby' => 'wp_posts.post_date DESC',
			'where'   => ' AND wp_posts.post_status = "publish"',
		);
		$this->assertSame( array(), $fold->order_by_stock_status( $clauses ), 'No $wpdb means an empty result' );

		$wpdb          = new \stdClass();
		$wpdb->postmeta = 'wp_postmeta';
		$wpdb->posts    = 'wp_posts';
		$GLOBALS['wpdb'] = $wpdb;

		$this->assertSame( $clauses, $fold->order_by_stock_status( $clauses ), 'Unchanged without a queried object' );

		$GLOBALS['fold_stub_queried_object'] = new \stdClass();
		$GLOBALS['fold_stub_is_admin']       = false;
		$GLOBALS['fold_stub_is_woocommerce'] = true;
		$GLOBALS['fold_stub_is_shop']        = true;
		$result                              = $fold->order_by_stock_status( $clauses );
		$this->assertStringContainsString( 'INNER JOIN wp_postmeta istockstatus ON (wp_posts.ID = istockstatus.post_id)', $result['join'] );
		$this->assertStringStartsWith( ' istockstatus.meta_value ASC, ', $result['orderby'] );
		$this->assertStringStartsWith( ' AND istockstatus.meta_key = \'_stock_status\'', $result['where'] );

		$GLOBALS['fold_stub_is_admin'] = true;
		$this->assertSame( $clauses, $fold->order_by_stock_status( $clauses ), 'Unchanged in the admin' );
	}

	/**
	 * refresh_cart_count_corner() replaces the cart count fragment
	 * with the current WooCommerce badge markup.
	 *
	 * @return void
	 */
	public function test_refresh_cart_count_corner(): void {
		$GLOBALS['fold_stub_wc_cart_count'] = 5;
		$fold                               = new \Fold\Fold();
		$fragments                          = $fold->refresh_cart_count_corner( array( '#cart' => 'old' ) );
		$this->assertSame( 'old', $fragments['#cart'] );
		$this->assertStringContainsString( 'cart-count', $fragments['.cart-count'] );
		$this->assertStringContainsString( 'badge rounded-pill', $fragments['.cart-count'] );
		$this->assertStringContainsString( '5', $fragments['.cart-count'] );
	}

	/**
	 * change_custom_background_cb() prints the CSS variables for the
	 * light/dark primary colours, the body background when it is not
	 * white, and custom background image styles when set.
	 *
	 * @return void
	 */
	public function test_change_custom_background_cb(): void {
		$fold   = new \Fold\Fold();
		$output = $this->capture_output(
			function () use ( $fold ) {
				$fold->change_custom_background_cb();
			}
		);
		$this->assertStringContainsString( 'id="custom-background-css"', $output );
		$this->assertStringContainsString( '--fold-light-primary-hex: #0d6efd;', $output );
		$this->assertStringContainsString( '--fold-light-primary-rgb: 13, 110, 253;', $output );
		$this->assertStringContainsString( '--fold-dark-primary-rgb: 48, 144, 255;', $output );
		$this->assertStringNotContainsString( '--bs-body-bg:', $output, 'White background leaves the Bootstrap default' );

		$this->reset_stub_state();
		$GLOBALS['fold_stub_background_image'] = 'https://example.test/bg.webp';
		$GLOBALS['fold_stub_background_color'] = 'eeeeee';
		$GLOBALS['fold_stub_header_textcolor'] = 'blank';
		$GLOBALS['fold_stub_theme_mods']       = array(
			'light_primary_color'     => '#112233',
			'background_repeat'       => 'bogus',
			'background_position_x'   => 'bogus',
			'background_attachment'   => 'bogus',
		);
		$fold   = new \Fold\Fold();
		$output = $this->capture_output(
			function () use ( $fold ) {
				$fold->change_custom_background_cb();
			}
		);
		$this->assertStringContainsString( '--fold-light-primary-hex: #112233;', $output );
		$this->assertStringContainsString( '--fold-light-primary-rgb: 17, 34, 51;', $output );
		$this->assertStringContainsString( '--bs-body-bg: #eeeeee', $output );
		$this->assertStringContainsString( 'background-image: url(https://example.test/bg.webp)', $output );
		$this->assertStringContainsString( 'background-repeat: repeat', $output );
		$this->assertStringContainsString( 'background-position: top left', $output );
		$this->assertStringContainsString( 'background-attachment: scroll', $output );
		$this->assertStringContainsString( 'color: #ffffff;', $output, 'Blank header text colour falls back to white' );
	}

	/**
	 * comment_reply_link(), edit_comment_link() and
	 * jc_disable_public_walker() string behaviour.
	 *
	 * @return void
	 */
	public function test_comment_link_helpers(): void {
		$fold = new \Fold\Fold();
		$this->assertSame(
			'<a class="btn btn-outline-primary comment-reply-link" href="#">Reply</a>',
			$fold->comment_reply_link( '<a class="comment-reply-link" href="#">Reply</a>' )
		);
		$this->assertSame(
			'<a class="btn btn-outline-primary" href="#edit">Edit</a>',
			$fold->edit_comment_link( '<a href="#edit">Edit</a>' )
		);
		$this->assertFalse( $fold->jc_disable_public_walker() );
	}

	/**
	 * print_title() prints the archive title without its prefix, the
	 * tag title on tag archives and the post title elsewhere.
	 *
	 * @return void
	 */
	public function test_print_title(): void {
		$GLOBALS['fold_stub_is_archive'] = true;
		$output                          = $this->capture_output(
			function () {
				\Fold\Fold::print_title();
			}
		);
		$this->assertStringContainsString( '<h1 class="page-title"> News</h1>', $output );

		$this->reset_stub_state();
		$GLOBALS['fold_stub_is_tag'] = true;
		$output                      = $this->capture_output(
			function () {
				\Fold\Theme_Service::print_title();
			}
		);
		$this->assertStringContainsString( '<h1 class="page-title">News Tag</h1>', $output );

		$this->reset_stub_state();
		$GLOBALS['fold_stub_the_title'] = '  Single Post  ';
		$output                         = $this->capture_output(
			function () {
				\Fold\Fold::print_title();
			}
		);
		$this->assertStringContainsString( '<h1 class="page-title">Single Post</h1>', $output );
	}

	/**
	 * get_post_icon() returns the sticky icon and/or the icon for the
	 * current post format.
	 *
	 * @param mixed  $format    Post format to configure.
	 * @param bool   $sticky    Whether the post is sticky.
	 * @param string $expected  Expected icon fragment (empty for none).
	 * @dataProvider post_icon_provider
	 * @return void
	 */
	public function test_get_post_icon( $format, bool $sticky, string $expected ): void {
		$GLOBALS['fold_stub_post_format'] = $format;
		$GLOBALS['fold_stub_is_sticky']   = $sticky;
		$icon                             = \Fold\Fold::get_post_icon();
		if ( '' === $expected ) {
			$this->assertSame( '', $icon );
		} else {
			$this->assertStringContainsString( $expected, $icon );
		}
	}

	/**
	 * Data provider for test_get_post_icon().
	 *
	 * @return array<string, array<int, mixed>>
	 */
	public function post_icon_provider(): array {
		return array(
			'No format, not sticky' => array( false, false, '' ),
			'Sticky only'           => array( false, true, 'fa-thumb-tack' ),
			'Image'                 => array( 'image', false, 'fa-image' ),
			'Gallery sticky'        => array( 'gallery', true, 'fa-images' ),
			'Video'                 => array( 'video', false, 'fa-video' ),
			'Audio'                 => array( 'audio', false, 'fa-file-audio' ),
			'Chat'                  => array( 'chat', false, 'fa-comment' ),
			'Status'                => array( 'status', false, 'fa-info-circle' ),
			'Link'                  => array( 'link', false, 'fa-link' ),
			'Quote'                 => array( 'quote', false, 'fa-quote-right' ),
			'Aside'                 => array( 'aside', false, 'fa-sticky-note' ),
		);
	}

	/**
	 * login_link_texts() lists every selectable login link text and
	 * get_login_link_text() resolves the valid selection only.
	 *
	 * @return void
	 */
	public function test_login_link_texts_and_getter(): void {
		$texts = \Fold\Fold::login_link_texts();
		$this->assertSame( array( 'Login', 'Customer Panel', 'Customer Login', 'Management', 'Administration' ), array_keys( $texts ) );

		$GLOBALS['fold_stub_theme_mods'] = array( 'login_link_text' => 'Management' );
		$this->assertSame( 'Management', \Fold\Theme_Service::get_login_link_text() );
		$GLOBALS['fold_stub_theme_mods'] = array( 'login_link_text' => 'Nope' );
		$this->assertSame( '', \Fold\Fold::get_login_link_text() );
		$GLOBALS['fold_stub_theme_mods'] = array();
		$this->assertSame( 'Login', \Fold\Fold::get_login_link_text() );
	}

	/**
	 * get_menu_mode(), get_bootstrap_theme_attribute() and
	 * show_theme_toggle() interpret their theme mods with fallbacks.
	 *
	 * @return void
	 */
	public function test_menu_mode_and_bootstrap_theme_helpers(): void {
		$GLOBALS['fold_stub_theme_mods'] = array( 'menu_mode' => 'normal-menu' );
		$this->assertSame( 'normal-menu', \Fold\Fold::get_menu_mode() );
		$GLOBALS['fold_stub_theme_mods'] = array( 'menu_mode' => 'bogus' );
		$this->assertSame( 'mega-menu', \Fold\Fold::get_menu_mode() );
		$GLOBALS['fold_stub_theme_mods'] = array();
		$this->assertSame( 'mega-menu', \Fold\Fold::get_menu_mode() );

		foreach ( array( 'light' => 'light', 'light-only' => 'light', 'dark' => 'dark', 'dark-only' => 'dark', 'bogus' => '' ) as $mod => $attribute ) {
			$GLOBALS['fold_stub_theme_mods'] = array( 'bootstrap_theme' => $mod );
			$this->assertSame( $attribute, \Fold\Fold::get_bootstrap_theme_attribute() );
		}
		$GLOBALS['fold_stub_theme_mods'] = array();
		$this->assertSame( 'light', \Fold\Fold::get_bootstrap_theme_attribute() );

		foreach ( array( 'light' => true, 'dark' => true, 'light-only' => false, 'dark-only' => false, 'bogus' => false ) as $mod => $toggle ) {
			$GLOBALS['fold_stub_theme_mods'] = array( 'bootstrap_theme' => $mod );
			$this->assertSame( $toggle, \Fold\Fold::show_theme_toggle() );
		}
	}

	/**
	 * validate_comment_form() swaps the novalidate attribute for the
	 * Bootstrap validator toggle.
	 *
	 * @return void
	 */
	public function test_validate_comment_form(): void {
		$output = $this->capture_output(
			function () {
				\Fold\Fold::validate_comment_form();
			}
		);
		$this->assertStringContainsString( 'data-toggle="validator"', $output );
		$this->assertStringNotContainsString( 'novalidate', $output );
	}

	/**
	 * comments_pagination() restyles the comment links as Bootstrap
	 * pagination and stays silent when there are no links.
	 *
	 * @return void
	 */
	public function test_comments_pagination(): void {
		$output = $this->capture_output(
			function () {
				\Fold\Fold::comments_pagination();
			}
		);
		$this->assertStringContainsString( 'comments-pagination', $output );
		$this->assertStringContainsString( "<ul class='pagination justify-content-center'>", $output );
		$this->assertStringContainsString( '<li class="page-item">', $output );
		$this->assertStringContainsString( 'page-link active', $output );

		$GLOBALS['fold_stub_paginate_comments_links'] = false;
		$output                                       = $this->capture_output(
			function () {
				\Fold\Theme_Service::comments_pagination( array( 'prev_text' => 'Back' ) );
			}
		);
		$this->assertSame( '', trim( $output ), 'No links means no pagination markup' );
	}

	/**
	 * posts_pagination() does nothing without a query object, prints
	 * nothing for a single page and restyles multi-page links.
	 *
	 * @return void
	 */
	public function test_posts_pagination(): void {
		$output = $this->capture_output(
			function () {
				\Fold\Fold::posts_pagination();
			}
		);
		$this->assertSame( '', $output );

		$GLOBALS['wp_query'] = (object) array( 'max_num_pages' => 1 );
		$output              = $this->capture_output(
			function () {
				\Fold\Fold::posts_pagination();
			}
		);
		$this->assertSame( '', trim( $output ) );

		$GLOBALS['wp_query']                            = (object) array( 'max_num_pages' => 5 );
		$GLOBALS['fold_stub_paginate_links_args']       = null;
		$output                                         = $this->capture_output(
			function () {
				\Fold\Fold::posts_pagination( array( 'type' => 'array' ) );
			}
		);
		$this->assertStringContainsString( 'posts-pagination', $output );
		$this->assertStringContainsString( "<ul class='pagination justify-content-center'>", $output );
		// The 'array' type would return an array in WordPress, so it is
		// downgraded to 'plain' and mid-size defaults are merged in.
		$this->assertIsArray( $GLOBALS['fold_stub_paginate_links_args'] );
		$this->assertSame( 'plain', $GLOBALS['fold_stub_paginate_links_args']['type'] );
		$this->assertSame( 1, $GLOBALS['fold_stub_paginate_links_args']['mid_size'] );
	}

	/**
	 * edit_link() outputs the edit post link and returns false.
	 *
	 * @return void
	 */
	public function test_edit_link(): void {
		$result = null;
		$output = $this->capture_output(
			function () use ( &$result ) {
				$result = \Fold\Fold::edit_link();
			}
		);
		$this->assertFalse( $result );
		$this->assertStringContainsString( 'class="edit-link"', $output );
		$this->assertStringContainsString( 'Edit Sample Post', $output );
		$this->assertStringContainsString( 'post.php?post=1', $output );
	}

	/**
	 * posted_on() prints the published date as a bookmarked permalink,
	 * including the WP Parsidate conversion when that plugin is on.
	 *
	 * @return void
	 */
	public function test_posted_on(): void {
		$output = $this->capture_output(
			function () {
				\Fold\Fold::posted_on();
			}
		);
		$this->assertStringContainsString( 'class="posted-on"', $output );
		$this->assertStringContainsString( 'entry-date published', $output );
		$this->assertStringContainsString( 'datetime="2026-01-02T10:00:00+00:00"', $output );
		$this->assertStringContainsString( '>2026-01-02</time>', $output );
		$this->assertStringContainsString( 'href="https://example.test/sample-post"', $output );

		$this->reset_stub_state();
		$GLOBALS['fold_stub_options']['active_plugins'] = array( 'wp-parsidate/wp-parsidate.php' );
		$GLOBALS['wpp_settings']                        = array( 'persian_date' => 'enable' );
		$output                                         = $this->capture_output(
			function () {
				\Fold\Theme_Service::posted_on();
			}
		);
		$this->assertStringContainsString( 'class="posted-on"', $output );
		$this->assertStringContainsString( 'entry-date published', $output );
	}

	/**
	 * modified_on() prints the updated date as a bookmarked permalink.
	 *
	 * @return void
	 */
	public function test_modified_on(): void {
		$output = $this->capture_output(
			function () {
				\Fold\Fold::modified_on();
			}
		);
		$this->assertStringContainsString( 'class="modified-on"', $output );
		$this->assertStringContainsString( 'entry-date updated', $output );
		$this->assertStringContainsString( 'datetime="2026-01-03T10:00:00+00:00"', $output );
		$this->assertStringContainsString( '>2026-01-03</time>', $output );
	}
}
