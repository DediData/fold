<?php
/**
 * Tests for the canonical link printed on wp_head.
 *
 * Fold\Fold::get_canonical_url() (exposed as
 * Fold\Theme_Service::get_canonical_url()) uses wp_get_canonical_url()
 * when it returns a URL, for singular posts and pages, archives and
 * the home/front page, and otherwise falls back to the queried
 * object's permalink or term link, the home/posts-page URL, or the
 * current request URL. Fold\Fold::print_canonical_link() prints the
 * tag once; Theme_Service hooks it to wp_head and removes core's
 * rel_canonical callback so no duplicate tag is generated. These
 * tests need no WordPress install: the stubs in tests/bootstrap.php
 * stand in for wp_get_canonical_url(), get_permalink(),
 * get_term_link(), home_url(), get_option(), is_singular(), is_home(),
 * is_front_page() and is_archive().
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for Fold::get_canonical_url() and Fold::print_canonical_link().
 */
final class CanonicalLinkTest extends FoldTestCase {

	/**
	 * On a singular post wp_get_canonical_url() provides the URL,
	 * through both Fold and Theme_Service.
	 *
	 * @return void
	 */
	public function test_get_canonical_url_uses_wp_get_canonical_url_for_singular_post(): void {
		$post                    = new \stdClass();
		$post->ID                = 42;
		$post->post_type         = 'post';
		$GLOBALS['fold_stub_is_singular']     = true;
		$GLOBALS['fold_stub_queried_object']  = $post;
		$GLOBALS['fold_stub_canonical_url'] = 'https://example.test/sample-post/';
		$this->assertSame( 'https://example.test/sample-post/', \Fold\Fold::get_canonical_url() );
		$this->assertSame( 'https://example.test/sample-post/', \Fold\Theme_Service::get_canonical_url() );
		$this->assertGreaterThanOrEqual( 1, (int) $GLOBALS['fold_stub_canonical_url_calls'] );
	}

	/**
	 * On a singular page exactly one canonical tag is printed with
	 * the page URL from wp_get_canonical_url().
	 *
	 * @return void
	 */
	public function test_print_canonical_link_prints_single_tag_for_singular_page(): void {
		$page                    = new \stdClass();
		$page->ID                = 7;
		$page->post_type         = 'page';
		$GLOBALS['fold_stub_is_singular']     = true;
		$GLOBALS['fold_stub_queried_object']  = $page;
		$GLOBALS['fold_stub_canonical_url'] = 'https://example.test/about/';
		$output = $this->capture_output(
			static function () {
				\Fold\Theme_Service::print_canonical_link();
			}
		);
		$this->assertSame( '<link rel="canonical" href="https://example.test/about/">' . "\n", $output );
		$this->assertSame( 1, substr_count( $output, '<link rel="canonical"' ) );
	}

	/**
	 * On an archive the canonical tag uses the archive URL from
	 * wp_get_canonical_url().
	 *
	 * @return void
	 */
	public function test_print_canonical_link_prints_for_archive(): void {
		$GLOBALS['fold_stub_is_archive']      = true;
		$GLOBALS['fold_stub_canonical_url'] = 'https://example.test/category/news/';
		$output = $this->capture_output(
			static function () {
				\Fold\Fold::print_canonical_link();
			}
		);
		$this->assertSame( '<link rel="canonical" href="https://example.test/category/news/">' . "\n", $output );
	}

	/**
	 * On the home/front page the canonical tag uses the home URL
	 * from wp_get_canonical_url(), with a single trailing slash.
	 *
	 * @return void
	 */
	public function test_print_canonical_link_prints_for_home(): void {
		$GLOBALS['fold_stub_is_home']         = true;
		$GLOBALS['fold_stub_canonical_url'] = 'https://example.test/';
		$output = $this->capture_output(
			static function () {
				\Fold\Theme_Service::print_canonical_link();
			}
		);
		$this->assertSame( '<link rel="canonical" href="https://example.test/">' . "\n", $output );
		$this->assertStringNotContainsString( 'example.test//', $output );
	}

	/**
	 * Without a URL from wp_get_canonical_url() a singular post
	 * falls back to its permalink, keeping the permalink's own
	 * trailing-slash form.
	 *
	 * @return void
	 */
	public function test_get_canonical_url_falls_back_to_permalink_for_singular_post(): void {
		$post                    = new \stdClass();
		$post->ID                = 42;
		$post->post_type         = 'post';
		$GLOBALS['fold_stub_is_singular']     = true;
		$GLOBALS['fold_stub_queried_object']  = $post;
		$GLOBALS['fold_stub_canonical_url'] = false;
		$GLOBALS['fold_stub_permalink']       = 'https://example.test/sample-post';
		$this->assertSame( 'https://example.test/sample-post', \Fold\Theme_Service::get_canonical_url() );
	}

	/**
	 * Without a URL from wp_get_canonical_url() the home page falls
	 * back to home_url('/'), with a single trailing slash.
	 *
	 * @return void
	 */
	public function test_get_canonical_url_falls_back_to_home_url_for_home(): void {
		$GLOBALS['fold_stub_is_home']         = true;
		$GLOBALS['fold_stub_canonical_url'] = false;
		$this->assertSame( 'https://example.test/', \Fold\Fold::get_canonical_url() );
	}

	/**
	 * Without a URL from wp_get_canonical_url() the blog home page
	 * falls back to the posts page permalink when one is assigned.
	 *
	 * @return void
	 */
	public function test_get_canonical_url_falls_back_to_posts_page_for_blog_home(): void {
		$GLOBALS['fold_stub_is_home']                            = true;
		$GLOBALS['fold_stub_canonical_url']                    = false;
		$GLOBALS['fold_stub_options']['page_for_posts']          = 9;
		$GLOBALS['fold_stub_permalink']                          = 'https://example.test/blog/';
		$this->assertSame( 'https://example.test/blog/', \Fold\Theme_Service::get_canonical_url() );
	}

	/**
	 * Without a URL from wp_get_canonical_url() a term archive
	 * falls back to the queried term's link.
	 *
	 * @return void
	 */
	public function test_get_canonical_url_falls_back_to_term_link_for_archive(): void {
		$term                    = new \stdClass();
		$term->term_id           = 3;
		$term->taxonomy          = 'category';
		$term->name              = 'News';
		$GLOBALS['fold_stub_is_archive']      = true;
		$GLOBALS['fold_stub_queried_object']  = $term;
		$GLOBALS['fold_stub_canonical_url'] = false;
		$GLOBALS['fold_stub_term_link']       = 'https://example.test/category/news/';
		$this->assertSame( 'https://example.test/category/news/', \Fold\Fold::get_canonical_url() );
	}

	/**
	 * Without a term link or a URL from wp_get_canonical_url() an
	 * archive falls back to the current request URL, without its
	 * query string, fragment or duplicated slashes.
	 *
	 * @return void
	 */
	public function test_get_canonical_url_falls_back_to_current_url_for_archive(): void {
		$GLOBALS['fold_stub_is_archive']      = true;
		$GLOBALS['fold_stub_canonical_url'] = false;
		$GLOBALS['fold_stub_is_ssl']          = true;
		$_SERVER['HTTP_HOST']                 = 'example.test';
		$_SERVER['REQUEST_URI']               = '/author/jane//?s=track';
		$this->assertSame( 'https://example.test/author/jane/', \Fold\Theme_Service::get_canonical_url() );
	}

	/**
	 * Duplicated trailing slashes, duplicated path slashes, query
	 * strings and fragments are removed, the home URL gains its
	 * single trailing slash, and a permalink without a trailing
	 * slash is left unchanged.
	 *
	 * @return void
	 */
	public function test_get_canonical_url_has_no_trailing_slash_duplication(): void {
		$GLOBALS['fold_stub_is_singular'] = true;
		$cases                            = array(
			'https://example.test/sample-post///'                    => 'https://example.test/sample-post/',
			'https://example.test//sample-post/?utm_source=test#comments' => 'https://example.test/sample-post/',
			'https://example.test/sample-post'                       => 'https://example.test/sample-post',
			'https://example.test'                                   => 'https://example.test/',
			'https://example.test//'                                 => 'https://example.test/',
		);
		foreach ( $cases as $input => $expected ) {
			$GLOBALS['fold_stub_canonical_url'] = $input;
			$this->assertSame( $expected, \Fold\Fold::get_canonical_url(), $input );
		}
	}

	/**
	 * Views outside posts, pages, archives and home (search, 404
	 * and similar) get no canonical URL and no tag.
	 *
	 * @return void
	 */
	public function test_print_canonical_link_prints_nothing_on_unsupported_views(): void {
		$GLOBALS['fold_stub_canonical_url'] = false;
		$_SERVER['HTTP_HOST']                 = 'example.test';
		$_SERVER['REQUEST_URI']               = '/?s=track';
		$this->assertSame( '', \Fold\Fold::get_canonical_url() );
		$output = $this->capture_output(
			static function () {
				\Fold\Theme_Service::print_canonical_link();
			}
		);
		$this->assertSame( '', $output );
	}

	/**
	 * Printing the canonical link twice in one request outputs the
	 * tag exactly once.
	 *
	 * @return void
	 */
	public function test_print_canonical_link_prints_exactly_one_tag_when_called_twice(): void {
		$GLOBALS['fold_stub_is_singular']     = true;
		$GLOBALS['fold_stub_canonical_url'] = 'https://example.test/sample-post/';
		$first = $this->capture_output(
			static function () {
				\Fold\Fold::print_canonical_link();
			}
		);
		$second = $this->capture_output(
			static function () {
				\Fold\Theme_Service::print_canonical_link();
			}
		);
		$this->assertSame( '<link rel="canonical" href="https://example.test/sample-post/">' . "\n", $first );
		$this->assertSame( '', $second );
	}

	/**
	 * Theme_Service hooks the printer to wp_head exactly once and
	 * removes core's rel_canonical callback, the printer holds the
	 * only canonical tag markup in the theme code, and neither
	 * header.php nor functions.php prints a second tag.
	 *
	 * @return void
	 */
	public function test_canonical_link_is_hooked_once_and_core_rel_canonical_is_removed(): void {
		$theme_service = (string) file_get_contents( $this->theme_root() . '/includes/Fold/Theme_Service.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertStringContainsString( "remove_action( 'wp_head', 'rel_canonical' )", $theme_service );
		$this->assertSame( 1, substr_count( $theme_service, "array( \$this, 'print_canonical_link' )" ) );
		$fold = (string) file_get_contents( $this->theme_root() . '/includes/Fold/Fold.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertSame( 1, substr_count( $fold, '<link rel="canonical"' ) );
		$header = (string) file_get_contents( $this->theme_root() . '/header.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertSame( 0, substr_count( $header, '<link rel="canonical"' ) );
		$functions = (string) file_get_contents( $this->theme_root() . '/functions.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertSame( 0, substr_count( $functions, '<link rel="canonical"' ) );
	}
}
