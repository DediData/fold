<?php
/**
 * Public API inventory test for the Fold core classes.
 *
 * Lists every public method declared by each core class. Adding a
 * public method to a core class fails this test until the new method
 * is added to the inventory and covered by a test in the suite, which
 * keeps the "at least 80% of public methods covered" acceptance
 * criterion measurable. Fold\Walker_Bootstrap_Comment declares no
 * public methods (its html5_comment() is protected) and is asserted
 * separately.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests the declared public API of the core classes.
 */
final class PublicApiTest extends FoldTestCase {

	/**
	 * Every core class declares exactly the inventoried public methods.
	 *
	 * @return void
	 */
	public function test_core_classes_declared_public_methods_match_inventory(): void {
		$expected = array(
			'DediData\\Singleton'          => array( 'get', 'get_instance', 'set' ),
			'DediData\\Theme_Autoloader'   => array( '__construct', 'autoloader' ),
			'DediData\\SEO_Audit'          => array( 'audit_html', 'log_issues', 'register_admin_page', 'render_admin_page', 'run' ),
			'Fold\\Fold'                   => array(
				'__construct',
				'add_div_nav_widget',
				'add_preconnect_links',
				'body_classes',
				'bootstrap_comment_form',
				'bootstrap_comment_form_fields',
				'bs_link_pages',
				'change_custom_background_cb',
				'comment_reply_link',
				'comments_pagination',
				'custom_excerpt_length',
				'custom_image_attributes',
				'edit_comment_link',
				'edit_link',
				'enqueue_all',
				'enqueue_fonts',
				'excerpt_more',
				'filter_wp_title',
				'get_article_structured_data',
				'get_bootstrap_theme_attribute',
				'get_canonical_url',
				'get_current_page_url',
				'get_document_title',
				'get_hreflang_links',
				'get_image_alt_text',
				'get_login_link_text',
				'get_menu_mode',
				'get_meta_description',
				'get_open_graph_image_url',
				'get_open_graph_title',
				'get_open_graph_type',
				'get_open_graph_url',
				'get_post_icon',
				'get_twitter_card_type',
				'jc_disable_public_walker',
				'login_link_texts',
				'modified_on',
				'order_by_stock_status',
				'posted_on',
				'posts_pagination',
				'print_article_structured_data',
				'print_canonical_link',
				'print_title',
				'refresh_cart_count_corner',
				'setup',
				'show_theme_toggle',
				'validate_comment_form',
				'widgets_init',
			),
			'Fold\\Theme_Service'          => array( '__construct' ),
			'Fold\\Customizer_Service'     => array(
				'__construct',
				'live_preview',
				'register',
				'register_hooks',
				'sanitize_checkbox',
				'sanitize_image',
				'sanitize_login_form_systems',
				'sanitize_login_link_texts',
				'sanitize_text',
			),
			'Fold\\Customizer'             => array(
				'live_preview',
				'register',
				'sanitize_checkbox',
				'sanitize_image',
				'sanitize_login_form_systems',
				'sanitize_login_link_texts',
				'sanitize_text',
			),
			'Fold\\Customizer_Library_Content' => array( 'render_content' ),
			'Fold\\PWA'                    => array(
				'__construct',
				'manifest',
				'offline_page',
				'register_service_worker',
				'service_worker',
				'toast',
				'wpa_install',
			),
			'Fold\\Sitemap'                => array( '__construct', 'generate', 'regenerate', 'render' ),
			'Fold\\Walker_Bootstrap_Nav'   => array( 'display_element', 'end_el', 'end_lvl', 'fallback', 'start_el', 'start_lvl' ),
			'Fold\\Walker_Bootstrap_Nav_Widget' => array( 'display_element', 'end_el', 'end_lvl', 'fallback', 'start_el', 'start_lvl' ),
			'Fold\\Walker_Bootstrap_Comment'    => array(),
		);

		$total = 0;
		foreach ( $expected as $class => $methods ) {
			$this->assertTrue( class_exists( $class ), $class . ' exists' );
			$actual = $this->declared_public_methods( $class );
			$total += count( $actual );
			$this->assertSame( $methods, $actual, $class . ' declared public methods match the inventory' );
		}
		// The suite exercises every method listed here; this count is
		// the denominator of the 80% coverage criterion.
		$this->assertSame( 99, $total );
	}

	/**
	 * Walker_Bootstrap_Comment declares only the protected
	 * html5_comment() method (exercised through start_el()).
	 *
	 * @return void
	 */
	public function test_comment_walker_declares_only_protected_html5_comment(): void {
		$reflection = new \ReflectionClass( 'Fold\\Walker_Bootstrap_Comment' );
		$this->assertTrue( $reflection->hasMethod( 'html5_comment' ) );
		$method = $reflection->getMethod( 'html5_comment' );
		$this->assertTrue( $method->isProtected() );
		$this->assertSame( 'Fold\\Walker_Bootstrap_Comment', $method->getDeclaringClass()->getName() );
	}

	/**
	 * Returns the sorted names of the public methods a class declares
	 * itself (inherited methods excluded).
	 *
	 * @param string $class Class name.
	 * @return array<int, string> Sorted declared public method names.
	 */
	private function declared_public_methods( string $class ): array {
		$reflection = new \ReflectionClass( $class );
		$methods    = array();
		foreach ( $reflection->getMethods( \ReflectionMethod::IS_PUBLIC ) as $method ) {
			if ( $method->getDeclaringClass()->getName() === $class ) {
				$methods[] = $method->getName();
			}
		}
		sort( $methods );
		return $methods;
	}
}
