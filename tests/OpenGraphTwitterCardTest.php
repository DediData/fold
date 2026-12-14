<?php
/**
 * Tests for the Open Graph and Twitter Card tags printed by header.php.
 *
 * Fold\Fold::get_open_graph_title(), get_open_graph_type(),
 * get_open_graph_url(), get_open_graph_image_url() and
 * get_twitter_card_type() (exposed as Fold\Theme_Service methods for
 * templates) feed the og:title, og:type, og:url and og:image tags and
 * the twitter:card, twitter:title and twitter:description tags in
 * header.php. The image is the featured image of the queried post or
 * page when it has one, otherwise the site-wide header image or the
 * bundled theme default image. These tests need no WordPress install:
 * the stubs in tests/bootstrap.php stand in for get_queried_object(),
 * get_the_title(), get_bloginfo(), get_post_thumbnail_id(),
 * wp_get_attachment_image_url(), get_header_image() and
 * get_template_directory_uri().
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for the Open Graph and Twitter Card helpers and header.php tags.
 */
final class OpenGraphTwitterCardTest extends FoldTestCase {

	/**
	 * Builds a queried post object with the properties the helpers read.
	 *
	 * @param array<string, mixed> $overrides Property overrides.
	 * @return \stdClass Queried post.
	 */
	private function make_post( array $overrides = array() ): \stdClass {
		$post               = new \stdClass();
		$post->ID           = 42;
		$post->post_type    = 'post';
		$post->post_title   = 'A Sample Post';
		$post->post_excerpt = 'A short summary used as the social description for this post.';
		foreach ( $overrides as $key => $value ) {
			$post->$key = $value;
		}
		return $post;
	}

	/**
	 * On a singular post the og:title is the post title, cleaned to
	 * plain single-line text, through both Fold and Theme_Service.
	 *
	 * @return void
	 */
	public function test_get_open_graph_title_uses_singular_post_title(): void {
		$GLOBALS['fold_stub_is_singular']     = true;
		$GLOBALS['fold_stub_is_single']       = true;
		$GLOBALS['fold_stub_queried_object']  = $this->make_post( array( 'post_title' => "  A <b>Sample</b> &amp; Post\n" ) );
		$this->assertSame( 'A Sample & Post', \Fold\Fold::get_open_graph_title() );
		$this->assertSame( 'A Sample & Post', \Fold\Theme_Service::get_open_graph_title() );
	}

	/**
	 * On a singular page without a queried post title the og:title
	 * comes from get_the_title().
	 *
	 * @return void
	 */
	public function test_get_open_graph_title_uses_singular_page_title(): void {
		$GLOBALS['fold_stub_is_singular']     = true;
		$GLOBALS['fold_stub_is_page']         = true;
		$GLOBALS['fold_stub_the_title']       = 'About the Team';
		$GLOBALS['fold_stub_queried_object']  = $this->make_post( array( 'post_type' => 'page', 'post_title' => '' ) );
		$this->assertSame( 'About the Team', \Fold\Theme_Service::get_open_graph_title() );
	}

	/**
	 * On the home page the og:title is the site name, and on an
	 * archive it is the archive title without its prefix.
	 *
	 * @return void
	 */
	public function test_get_open_graph_title_falls_back_to_site_name_and_archive_title(): void {
		$GLOBALS['fold_stub_is_home'] = true;
		$this->assertSame( 'Fold Test Site', \Fold\Theme_Service::get_open_graph_title() );

		$GLOBALS['fold_stub_is_home']         = false;
		$GLOBALS['fold_stub_is_archive']      = true;
		$GLOBALS['fold_stub_archive_title']   = 'Category: News';
		$this->assertSame( 'News', \Fold\Theme_Service::get_open_graph_title() );

		$term                    = new \stdClass();
		$term->term_id           = 3;
		$term->taxonomy          = 'category';
		$term->name              = 'News Archive';
		$GLOBALS['fold_stub_archive_title']   = '';
		$GLOBALS['fold_stub_queried_object']  = $term;
		$this->assertSame( 'News Archive', \Fold\Theme_Service::get_open_graph_title() );
	}

	/**
	 * The og:type is 'article' for posts and 'website' for pages,
	 * products, home and other views.
	 *
	 * @return void
	 */
	public function test_get_open_graph_type_is_article_for_posts_and_website_for_pages(): void {
		$GLOBALS['fold_stub_is_singular']     = true;
		$GLOBALS['fold_stub_is_single']       = true;
		$GLOBALS['fold_stub_queried_object']  = $this->make_post();
		$this->assertSame( 'article', \Fold\Fold::get_open_graph_type() );
		$this->assertSame( 'article', \Fold\Theme_Service::get_open_graph_type() );

		$GLOBALS['fold_stub_queried_object'] = $this->make_post( array( 'post_type' => 'page' ) );
		$this->assertSame( 'website', \Fold\Theme_Service::get_open_graph_type() );

		$GLOBALS['fold_stub_queried_object'] = $this->make_post( array( 'post_type' => 'product' ) );
		$this->assertSame( 'website', \Fold\Theme_Service::get_open_graph_type() );

		$GLOBALS['fold_stub_is_singular']     = false;
		$GLOBALS['fold_stub_is_single']       = false;
		$GLOBALS['fold_stub_is_home']         = true;
		$GLOBALS['fold_stub_queried_object']  = null;
		$this->assertSame( 'website', \Fold\Theme_Service::get_open_graph_type() );

		$bare_post                    = new \stdClass();
		$bare_post->ID                = 5;
		$GLOBALS['fold_stub_is_home']         = false;
		$GLOBALS['fold_stub_is_singular']     = true;
		$GLOBALS['fold_stub_is_single']       = true;
		$GLOBALS['fold_stub_queried_object']  = $bare_post;
		$this->assertSame( 'article', \Fold\Theme_Service::get_open_graph_type() );
	}

	/**
	 * The og:url is the canonical URL for a singular post and page.
	 *
	 * @return void
	 */
	public function test_get_open_graph_url_uses_canonical_url_for_post_and_page(): void {
		$GLOBALS['fold_stub_is_singular']     = true;
		$GLOBALS['fold_stub_queried_object']  = $this->make_post();
		$GLOBALS['fold_stub_canonical_url'] = 'https://example.test/sample-post/';
		$url                                  = \Fold\Theme_Service::get_open_graph_url();
		$this->assertSame( 'https://example.test/sample-post/', $url );
		$this->assertSame( $url, \Fold\Fold::get_open_graph_url() );
		$this->assertSame( 'example.test', parse_url( $url, PHP_URL_HOST ) );
		$this->assertStringNotContainsString( '?', $url );

		$GLOBALS['fold_stub_queried_object']  = $this->make_post( array( 'ID' => 7, 'post_type' => 'page' ) );
		$GLOBALS['fold_stub_canonical_url'] = 'https://example.test/about/';
		$this->assertSame( 'https://example.test/about/', \Fold\Theme_Service::get_open_graph_url() );
	}

	/**
	 * Without a canonical URL the og:url falls back to the singular
	 * permalink, then to the current request URL without its query
	 * string, then to the home URL.
	 *
	 * @return void
	 */
	public function test_get_open_graph_url_falls_back_to_permalink_current_url_and_home_url(): void {
		$GLOBALS['fold_stub_is_singular']     = true;
		$GLOBALS['fold_stub_queried_object']  = $this->make_post();
		$GLOBALS['fold_stub_canonical_url'] = false;
		$GLOBALS['fold_stub_permalink']       = 'https://example.test/sample-post';
		$this->assertSame( 'https://example.test/sample-post', \Fold\Theme_Service::get_open_graph_url() );

		$GLOBALS['fold_stub_is_singular']     = false;
		$GLOBALS['fold_stub_queried_object']  = null;
		$GLOBALS['fold_stub_is_ssl']          = true;
		$_SERVER['HTTP_HOST']                 = 'example.test';
		$_SERVER['REQUEST_URI']               = '/search/test/?s=hello';
		$this->assertSame( 'https://example.test/search/test/', \Fold\Theme_Service::get_open_graph_url() );

		unset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] );
		$this->assertSame( 'https://example.test/', \Fold\Theme_Service::get_open_graph_url() );

		$GLOBALS['fold_stub_queried_object'] = $this->make_post();
		$this->assertSame( 'https://example.test/sample-post', \Fold\Theme_Service::get_open_graph_url() );
	}

	/**
	 * The og:image (and twitter:image) is the featured image of a
	 * post or page that has one, through both Fold and Theme_Service.
	 *
	 * @return void
	 */
	public function test_get_open_graph_image_url_uses_featured_image_for_post_and_page(): void {
		$GLOBALS['fold_stub_is_singular']          = true;
		$GLOBALS['fold_stub_queried_object']       = $this->make_post();
		$GLOBALS['fold_stub_post_thumbnail_id']    = 99;
		$GLOBALS['fold_stub_featured_image_url']   = 'https://example.test/uploads/featured-post.jpg';
		$this->assertSame( 'https://example.test/uploads/featured-post.jpg', \Fold\Fold::get_open_graph_image_url() );
		$this->assertSame( 'https://example.test/uploads/featured-post.jpg', \Fold\Theme_Service::get_open_graph_image_url() );

		$GLOBALS['fold_stub_queried_object']       = $this->make_post( array( 'ID' => 7, 'post_type' => 'page' ) );
		$GLOBALS['fold_stub_featured_image_url']   = 'https://example.test/uploads/featured-page.jpg';
		$this->assertSame( 'https://example.test/uploads/featured-page.jpg', \Fold\Theme_Service::get_open_graph_image_url() );
	}

	/**
	 * Without a featured image the og:image falls back to the
	 * site-wide header image, then to the bundled theme default
	 * image, whose file exists in the theme so its URL is accessible.
	 *
	 * @return void
	 */
	public function test_get_open_graph_image_url_falls_back_to_header_image_and_theme_default(): void {
		$GLOBALS['fold_stub_is_singular']          = true;
		$GLOBALS['fold_stub_queried_object']       = $this->make_post();
		$GLOBALS['fold_stub_post_thumbnail_id']    = false;
		$GLOBALS['fold_stub_header_image']         = 'https://example.test/uploads/site-header.jpg';
		$this->assertSame( 'https://example.test/uploads/site-header.jpg', \Fold\Theme_Service::get_open_graph_image_url() );

		$GLOBALS['fold_stub_header_image'] = '';
		$default_url                         = \Fold\Theme_Service::get_open_graph_image_url();
		$this->assertSame( 'https://example.test/wp-content/themes/fold/assets/images/default.webp', $default_url );
		$this->assertSame( 'example.test', parse_url( $default_url, PHP_URL_HOST ) );
		$this->assertNotFalse( filter_var( $default_url, FILTER_VALIDATE_URL ) );
		$default_path = $this->theme_root() . '/assets/images/default.webp';
		$this->assertFileExists( $default_path );
		$this->assertGreaterThan( 0, (int) filesize( $default_path ) );
	}

	/**
	 * A featured image URL that is not an absolute http(s) URL is
	 * skipped in favour of the site-wide default, while a
	 * protocol-relative URL gains an explicit https scheme.
	 *
	 * @return void
	 */
	public function test_get_open_graph_image_url_skips_invalid_and_fixes_protocol_relative_urls(): void {
		$GLOBALS['fold_stub_is_singular']          = true;
		$GLOBALS['fold_stub_queried_object']       = $this->make_post();
		$GLOBALS['fold_stub_post_thumbnail_id']    = 99;
		$GLOBALS['fold_stub_featured_image_url']   = '/relative/featured.jpg';
		$this->assertSame( 'https://example.test/wp-content/themes/fold/assets/images/default.webp', \Fold\Theme_Service::get_open_graph_image_url() );

		$GLOBALS['fold_stub_featured_image_url'] = '//cdn.example.test/featured.jpg';
		$this->assertSame( 'https://cdn.example.test/featured.jpg', \Fold\Theme_Service::get_open_graph_image_url() );
	}

	/**
	 * The twitter:card is 'summary_large_image' when a social image
	 * exists and 'summary' when none applies.
	 *
	 * @return void
	 */
	public function test_get_twitter_card_type_matches_image_availability(): void {
		$GLOBALS['fold_stub_is_singular']          = true;
		$GLOBALS['fold_stub_queried_object']       = $this->make_post();
		$GLOBALS['fold_stub_post_thumbnail_id']    = 99;
		$GLOBALS['fold_stub_featured_image_url']   = 'https://example.test/uploads/featured-post.jpg';
		$this->assertSame( 'summary_large_image', \Fold\Fold::get_twitter_card_type() );
		$this->assertSame( 'summary_large_image', \Fold\Theme_Service::get_twitter_card_type() );

		$GLOBALS['fold_stub_is_singular']               = false;
		$GLOBALS['fold_stub_queried_object']            = null;
		$GLOBALS['fold_stub_post_thumbnail_id']         = false;
		$GLOBALS['fold_stub_featured_image_url']        = '';
		$GLOBALS['fold_stub_header_image']              = '';
		$GLOBALS['fold_stub_template_directory_uri'] = '';
		$this->assertSame( '', \Fold\Theme_Service::get_open_graph_image_url() );
		$this->assertSame( 'summary', \Fold\Theme_Service::get_twitter_card_type() );
	}

	/**
	 * The twitter:description content is the meta description: the
	 * queried post's excerpt on a singular post.
	 *
	 * @return void
	 */
	public function test_twitter_description_uses_meta_description_content(): void {
		$GLOBALS['fold_stub_is_singular']     = true;
		$GLOBALS['fold_stub_queried_object']  = $this->make_post();
		$this->assertSame( 'A short summary used as the social description for this post.', \Fold\Theme_Service::get_meta_description() );
	}

	/**
	 * header.php prints each Open Graph and Twitter Card tag exactly
	 * once inside <head>, escaped for its attribute, using the
	 * Theme_Service helpers, so the tags appear on posts and pages.
	 *
	 * @return void
	 */
	public function test_header_php_prints_social_tags_inside_head(): void {
		$source = file_get_contents( $this->theme_root() . '/header.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$source = is_string( $source ) ? $source : '';
		$tags   = array(
			'<meta property="og:title" content="<?php echo esc_attr( \Fold\Theme_Service::get_open_graph_title() ); ?>">',
			'<meta property="og:type" content="<?php echo esc_attr( \Fold\Theme_Service::get_open_graph_type() ); ?>">',
			'<meta property="og:url" content="<?php echo esc_url( \Fold\Theme_Service::get_open_graph_url() ); ?>">',
			'<meta property="og:description" content="<?php echo esc_attr( \Fold\Theme_Service::get_meta_description() ); ?>">',
			'<meta property="og:image" content="<?php echo esc_url( \Fold\Theme_Service::get_open_graph_image_url() ); ?>">',
			'<meta name="twitter:card" content="<?php echo esc_attr( \Fold\Theme_Service::get_twitter_card_type() ); ?>">',
			'<meta name="twitter:title" content="<?php echo esc_attr( \Fold\Theme_Service::get_open_graph_title() ); ?>">',
			'<meta name="twitter:description" content="<?php echo esc_attr( \Fold\Theme_Service::get_meta_description() ); ?>">',
			'<meta name="twitter:image" content="<?php echo esc_url( \Fold\Theme_Service::get_open_graph_image_url() ); ?>">',
		);
		foreach ( $tags as $tag ) {
			$this->assertStringContainsString( $tag, $source );
		}
		foreach ( array( 'og:title', 'og:type', 'og:url', 'og:image', 'twitter:card', 'twitter:title', 'twitter:description' ) as $property_or_name ) {
			$attribute = 0 === strpos( $property_or_name, 'og:' ) ? 'property' : 'name';
			$this->assertSame( 1, substr_count( $source, '<meta ' . $attribute . '="' . $property_or_name . '"' ), $property_or_name . ' appears exactly once' );
		}
		$head_open  = strpos( $source, '<head>' );
		$head_close = strpos( $source, '</head>' );
		$this->assertNotFalse( $head_open );
		$this->assertNotFalse( $head_close );
		foreach ( $tags as $tag ) {
			$tag_pos = strpos( $source, $tag );
			$this->assertNotFalse( $tag_pos );
			$this->assertGreaterThan( $head_open, $tag_pos );
			$this->assertLessThan( $head_close, $tag_pos );
		}
	}
}
