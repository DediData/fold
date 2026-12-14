<?php
/**
 * Shared base class for the Fold core class tests.
 *
 * Resets the WordPress stub state defined in tests/bootstrap.php before
 * every test and provides helpers for capturing echoed output, running
 * the PWA endpoint fixture in a subprocess and building menu items.
 *
 * @package Fold
 */

/**
 * Base test case for the core class tests.
 */
abstract class FoldTestCase extends \PHPUnit\Framework\TestCase {

	/**
	 * Resets the stub state before every test.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->reset_stub_state();
	}

	/**
	 * Restores every $GLOBALS['fold_stub_*'] value to its default and
	 * clears request superglobals used by the classes under test.
	 *
	 * @return void
	 */
	protected function reset_stub_state(): void {
		// fold_stub_hooks is deliberately not cleared here: singleton
		// constructors run only once per process, and the older
		// ThemeServicesTest expects the hooks recorded since process
		// start to still be present when it calls get_instance().
		// Hook-focused tests snapshot the list length and inspect only
		// the hooks recorded after the snapshot (see hook_tags_since()).
		// fold_stub_removed_actions is likewise not cleared here.
		$GLOBALS['fold_stub_filters']              = array();
		$GLOBALS['fold_stub_headers']              = array();
		$GLOBALS['fold_stub_options']              = array(
			'active_plugins'     => array(),
			'require_name_email' => 1,
			'site_icon'          => false,
			'thread_comments'    => true,
			'blogdescription'    => '',
		);
		$GLOBALS['fold_stub_theme_mods']           = array();
		$GLOBALS['fold_stub_is_admin']             = true;
		$GLOBALS['fold_stub_is_rtl']               = false;
		$GLOBALS['fold_stub_locale']               = 'en_US';
		$GLOBALS['fold_stub_is_singular']          = false;
		$GLOBALS['fold_stub_is_single']            = false;
		$GLOBALS['fold_stub_is_page']              = false;
		$GLOBALS['fold_stub_is_search']            = false;
		$GLOBALS['fold_stub_author_display_name']  = '';
		$GLOBALS['fold_stub_the_author']           = '';
		$GLOBALS['fold_stub_has_post_thumbnail']   = false;
		$GLOBALS['fold_stub_post_thumbnail_url']   = '';
		$GLOBALS['fold_stub_post_thumbnail_id']    = 0;
		$GLOBALS['fold_stub_featured_image_url']   = '';
		$GLOBALS['fold_stub_header_image']         = '';
		$GLOBALS['fold_stub_template_directory_uri'] = 'https://example.test/wp-content/themes/fold';
		$GLOBALS['fold_stub_comments_open']        = false;
		$GLOBALS['fold_stub_is_multi_author']      = false;
		$GLOBALS['fold_stub_is_customize_preview'] = false;
		$GLOBALS['fold_stub_has_nav_menu']         = false;
		$GLOBALS['fold_stub_is_archive']           = false;
		$GLOBALS['fold_stub_is_category']          = false;
		$GLOBALS['fold_stub_is_home']              = false;
		$GLOBALS['fold_stub_is_front_page']        = false;
		$GLOBALS['fold_stub_post_meta']            = array();
		$GLOBALS['fold_stub_term_meta']            = array();
		$GLOBALS['fold_stub_uploaded_header_images'] = array();
		$GLOBALS['fold_stub_custom_header_url']    = '';
		$GLOBALS['fold_stub_has_custom_header']    = false;
		$GLOBALS['fold_stub_display_header_text']  = false;
		$GLOBALS['fold_stub_queried_object_id']    = 0;
		$GLOBALS['fold_stub_attachment_url_to_postid'] = 0;
		$GLOBALS['fold_stub_attachments_by_id']    = array();
		$GLOBALS['fold_stub_custom_header_markup'] = '';
		$GLOBALS['fold_stub_comment_author']       = '';
		$GLOBALS['fold_stub_canonical_url']        = false;
		$GLOBALS['fold_stub_canonical_url_calls']  = 0;
		$GLOBALS['fold_stub_term_link']            = 'https://example.test/category/news/';
		$GLOBALS['fold_stub_is_tag']               = false;
		$GLOBALS['fold_stub_is_sticky']            = false;
		$GLOBALS['fold_stub_is_ssl']               = false;
		$GLOBALS['fold_stub_is_plugin_active']     = false;
		$GLOBALS['fold_stub_current_user_can']      = false;
		$GLOBALS['fold_stub_post_format']          = false;
		$GLOBALS['fold_stub_the_id']               = 1;
		$GLOBALS['fold_stub_permalink']            = 'https://example.test/sample-post';
		$GLOBALS['fold_stub_the_title']            = 'Sample Post';
		$GLOBALS['fold_stub_the_date']             = '2026-01-02';
		$GLOBALS['fold_stub_the_date_w3c']         = '2026-01-02T10:00:00+00:00';
		$GLOBALS['fold_stub_archive_title']        = 'Category: News';
		$GLOBALS['fold_stub_tag_title']            = 'News Tag';
		$GLOBALS['fold_stub_blog_name']            = 'Fold Test Site';
		$GLOBALS['fold_stub_blog_description']     = null;
		$GLOBALS['fold_stub_wp_title']             = null;
		$GLOBALS['fold_stub_wp_title_args']        = null;
		$GLOBALS['fold_stub_wp_title_calls']       = 0;
		$GLOBALS['fold_stub_the_excerpt']          = '';
		$GLOBALS['fold_stub_has_excerpt']          = false;
		$GLOBALS['fold_stub_theme_version']        = '1.2.3';
		$GLOBALS['fold_stub_background_image']     = '';
		$GLOBALS['fold_stub_background_color']     = 'ffffff';
		$GLOBALS['fold_stub_header_textcolor']     = 'ffffff';
		$GLOBALS['fold_stub_queried_object']       = null;
		$GLOBALS['fold_stub_is_woocommerce']       = false;
		$GLOBALS['fold_stub_is_shop']             = false;
		$GLOBALS['fold_stub_is_product_category']  = false;
		$GLOBALS['fold_stub_is_product_tag']       = false;
		$GLOBALS['fold_stub_attachment_meta']      = false;
		$GLOBALS['fold_stub_attachment_mime']      = 'image/png';
		$GLOBALS['fold_stub_wc_cart_count']        = 3;
		$GLOBALS['fold_stub_enqueued_scripts']     = array();
		$GLOBALS['fold_stub_enqueued_styles']      = array();
		$GLOBALS['fold_stub_theme_supports']       = array();
		$GLOBALS['fold_stub_sidebars']             = array();
		$GLOBALS['fold_stub_nav_menus']            = array();
		$GLOBALS['fold_stub_menu_pages']           = array();
		$GLOBALS['fold_stub_image_sizes']          = array();
		$GLOBALS['fold_stub_editor_styles']        = array();
		$GLOBALS['fold_stub_inline_styles']        = array();
		$GLOBALS['fold_stub_style_data']           = array();
		$GLOBALS['fold_stub_textdomains']          = array();
		$GLOBALS['fold_stub_default_headers']      = array();
		$GLOBALS['fold_stub_commenter']            = array(
			'comment_author'       => 'Jane Commenter',
			'comment_author_email' => 'jane@example.test',
			'comment_author_url'   => 'https://jane.example.test',
		);
		$GLOBALS['fold_stub_paginate_links']          = "<ul class='page-numbers'><li><a href='https://example.test/page/1'>1</a></li><li><span class='page-numbers current'>2</span></li></ul>";
		$GLOBALS['fold_stub_paginate_comments_links'] = "<ul class='page-numbers'><li><a href='https://example.test/page/1#comment-1'>1</a></li><li><span class='page-numbers current'>2</span></li></ul>";
		$GLOBALS['fold_stub_comment_form_html']       = '<form method="post" novalidate="novalidate"><input type="text" name="author"></form>';
		$GLOBALS['fold_stub_edit_post_link_args']     = null;
		$GLOBALS['fold_stub_sitemap_posts']           = array();
		$GLOBALS['fold_stub_sitemap_terms']           = array();
		$GLOBALS['fold_stub_sitemap_posts_args']      = null;
		$GLOBALS['fold_stub_sitemap_terms_args']      = null;
		$GLOBALS['fold_stub_transients']              = array();
		$GLOBALS['fold_stub_transient_expirations']   = array();
		$GLOBALS['fold_stub_paginate_links_args']     = null;
		unset( $GLOBALS['wp_query'], $GLOBALS['wpdb'], $GLOBALS['wpp_settings'] );
		unset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] );
		$canonical_printed = new \ReflectionProperty( 'Fold\\Fold', 'canonical_link_printed' );
		$canonical_printed->setAccessible( true );
		$canonical_printed->setValue( null, false );
		$article_printed = new \ReflectionProperty( 'Fold\\Fold', 'article_structured_data_printed' );
		$article_printed->setAccessible( true );
		$article_printed->setValue( null, false );
	}

	/**
	 * Returns the theme root directory.
	 *
	 * @return string Theme root path.
	 */
	protected function theme_root(): string {
		return dirname( __DIR__ );
	}

	/**
	 * Returns the hook tags recorded by the add_action/add_filter stubs.
	 *
	 * @return array<int, string> Recorded hook tags.
	 */
	protected function hook_tags(): array {
		$tags = array();
		foreach ( (array) ( $GLOBALS['fold_stub_hooks'] ?? array() ) as $hook ) {
			$tags[] = (string) $hook[0];
		}
		return $tags;
	}

	/**
	 * Returns how many hooks have been recorded so far; use as the
	 * snapshot offset for hook_tags_since().
	 *
	 * @return int Number of recorded hooks.
	 */
	protected function hook_count(): int {
		return count( (array) ( $GLOBALS['fold_stub_hooks'] ?? array() ) );
	}

	/**
	 * Returns the hook tags recorded since a hook_count() snapshot.
	 *
	 * @param int $offset Snapshot offset from hook_count().
	 * @return array<int, string> Hook tags recorded since the snapshot.
	 */
	protected function hook_tags_since( int $offset ): array {
		$tags  = array();
		$hooks = array_slice( (array) ( $GLOBALS['fold_stub_hooks'] ?? array() ), $offset );
		foreach ( $hooks as $hook ) {
			$tags[] = (string) $hook[0];
		}
		return $tags;
	}

	/**
	 * Returns the callbacks recorded for a hook tag.
	 *
	 * @param string $tag Hook name.
	 * @return array<int, mixed> Recorded callbacks.
	 */
	protected function hook_callbacks( string $tag ): array {
		$callbacks = array();
		foreach ( (array) ( $GLOBALS['fold_stub_hooks'] ?? array() ) as $hook ) {
			if ( $tag === $hook[0] ) {
				$callbacks[] = $hook[1];
			}
		}
		return $callbacks;
	}

	/**
	 * Captures everything echoed by a callback.
	 *
	 * @param callable $callback Callback to run.
	 * @return string Echoed output.
	 */
	protected function capture_output( callable $callback ): string {
		ob_start();
		try {
			$callback();
		} finally {
			$output = ob_get_clean();
		}
		return is_string( $output ) ? $output : '';
	}

	/**
	 * Builds a menu item object with the properties the walkers read.
	 *
	 * @param array<string, mixed> $overrides Property overrides.
	 * @return \stdClass Menu item.
	 */
	protected function make_menu_item( array $overrides = array() ): \stdClass {
		$item                     = new \stdClass();
		$item->ID                 = 10;
		$item->classes            = array();
		$item->attr_title         = '';
		$item->title              = 'Home';
		$item->url                = 'https://example.test/';
		$item->target             = '';
		$item->xfn                = '';
		$item->description        = '';
		$item->menu_item_parent   = 0;
		foreach ( $overrides as $key => $value ) {
			$item->$key = $value;
		}
		return $item;
	}

	/**
	 * Builds the $args object the walkers read.
	 *
	 * @param array<string, mixed> $overrides Property overrides.
	 * @return \stdClass Walker arguments.
	 */
	protected function make_menu_args( array $overrides = array() ): \stdClass {
		$args              = new \stdClass();
		$args->before      = '';
		$args->after       = '';
		$args->link_before = '';
		$args->link_after  = '';
		$args->has_children = false;
		foreach ( $overrides as $key => $value ) {
			$args->$key = $value;
		}
		return $args;
	}

	/**
	 * Runs the PWA endpoint fixture in a subprocess. The manifest,
	 * service worker and offline page methods call exit(), so their
	 * matching-URI paths can only be exercised outside this process.
	 *
	 * @param string $method Endpoint method name.
	 * @param string $uri    Request URI to simulate.
	 * @param string $mode   Fixture mode (empty, or 'with-icon' for manifest).
	 * @return array<int, mixed> Array of (exit code, combined output).
	 */
	protected function run_pwa_fixture( string $method, string $uri, string $mode = '' ): array {
		if ( ! function_exists( 'exec' ) ) {
			$this->markTestSkipped( 'exec() is not available in this PHP environment.' );
		}
		$command = escapeshellarg( PHP_BINARY !== '' ? PHP_BINARY : 'php' )
			. ' ' . escapeshellarg( $this->theme_root() . '/tests/pwa-endpoint-fixture.php' )
			. ' ' . escapeshellarg( $method )
			. ' ' . escapeshellarg( $uri )
			. ' ' . escapeshellarg( $mode )
			. ' 2>&1';
		$output = array();
		$exit   = 0;
		exec( $command, $output, $exit ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Running the PWA endpoint fixture from the test suite.
		return array( $exit, implode( "\n", $output ) );
	}

	/**
	 * Runs a PHP file in a subprocess.
	 *
	 * @param string               $file PHP file to run.
	 * @param array<int, string>   $args Arguments to pass to the script.
	 * @return array<int, mixed> Array of (exit code, combined output).
	 */
	protected function run_php_file( string $file, array $args = array() ): array {
		if ( ! function_exists( 'exec' ) ) {
			$this->markTestSkipped( 'exec() is not available in this PHP environment.' );
		}
		$command = escapeshellarg( PHP_BINARY !== '' ? PHP_BINARY : 'php' )
			. ' ' . escapeshellarg( $file );
		foreach ( $args as $arg ) {
			$command .= ' ' . escapeshellarg( (string) $arg );
		}
		$command .= ' 2>&1';
		$output = array();
		$exit   = 0;
		exec( $command, $output, $exit ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Running a probe script from the test suite.
		return array( $exit, implode( "\n", $output ) );
	}
}
