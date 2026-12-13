<?php
/**
 * Tests for the meta description printed by header.php.
 *
 * Fold\Fold::get_meta_description() (exposed as
 * Fold\Theme_Service::get_meta_description() for templates) returns
 * the queried post's excerpt when the page has one, otherwise the
 * site description from the blogdescription option, truncated to at
 * most 160 characters. These tests need no WordPress install: the
 * stubs in tests/bootstrap.php stand in for get_queried_object(),
 * has_excerpt(), get_the_excerpt(), get_bloginfo() and get_option().
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for Fold::get_meta_description() and the header.php tag.
 */
final class MetaDescriptionTest extends FoldTestCase {

	/**
	 * Returns the length of a string in characters.
	 *
	 * @param string $text Text to measure.
	 * @return int Character count.
	 */
	private function text_length( string $text ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
	}

	/**
	 * The queried post's excerpt is used when the page has one, even
	 * when a site description is also available.
	 *
	 * @return void
	 */
	public function test_get_meta_description_uses_queried_post_excerpt(): void {
		$post                    = new \stdClass();
		$post->ID                = 42;
		$post->post_type         = 'post';
		$post->post_excerpt      = 'A short summary used as the meta description for this post.';
		$GLOBALS['fold_stub_queried_object']   = $post;
		$GLOBALS['fold_stub_blog_description'] = 'The default site description that must not be used here.';
		$this->assertSame( 'A short summary used as the meta description for this post.', \Fold\Fold::get_meta_description() );
		$this->assertSame( 'A short summary used as the meta description for this post.', \Fold\Theme_Service::get_meta_description() );
	}

	/**
	 * On a singular view the current post's excerpt is used through
	 * has_excerpt() and get_the_excerpt().
	 *
	 * @return void
	 */
	public function test_get_meta_description_uses_singular_post_excerpt(): void {
		$GLOBALS['fold_stub_is_singular']      = true;
		$GLOBALS['fold_stub_has_excerpt']      = true;
		$GLOBALS['fold_stub_the_excerpt']      = 'Excerpt from the singular post used as its description.';
		$GLOBALS['fold_stub_blog_description'] = 'The default site description that must not be used here.';
		$this->assertSame( 'Excerpt from the singular post used as its description.', \Fold\Theme_Service::get_meta_description() );
	}

	/**
	 * Without a post excerpt the site description is used, both on
	 * pages with no queried post and on posts with an empty excerpt.
	 *
	 * @return void
	 */
	public function test_get_meta_description_falls_back_to_site_description(): void {
		$GLOBALS['fold_stub_blog_description'] = 'The default description for the whole site.';
		$this->assertSame( 'The default description for the whole site.', \Fold\Theme_Service::get_meta_description() );

		$post                    = new \stdClass();
		$post->ID                = 43;
		$post->post_type         = 'post';
		$post->post_excerpt      = '';
		$GLOBALS['fold_stub_queried_object'] = $post;
		$this->assertSame( 'The default description for the whole site.', \Fold\Theme_Service::get_meta_description() );
	}

	/**
	 * When get_bloginfo('description') is empty, the blogdescription
	 * option is used as the default site description.
	 *
	 * @return void
	 */
	public function test_get_meta_description_falls_back_to_blogdescription_option(): void {
		$GLOBALS['fold_stub_blog_description']                 = '';
		$GLOBALS['fold_stub_options']['blogdescription']       = 'Site description stored in the blogdescription option.';
		$this->assertSame( 'Site description stored in the blogdescription option.', \Fold\Theme_Service::get_meta_description() );
	}

	/**
	 * A long excerpt is truncated to at most 160 characters, on a
	 * word boundary when one is available.
	 *
	 * @return void
	 */
	public function test_get_meta_description_truncates_long_excerpt_to_160_characters(): void {
		$post                    = new \stdClass();
		$post->post_excerpt      = trim( str_repeat( 'word ', 60 ) );
		$GLOBALS['fold_stub_queried_object'] = $post;
		$result                  = \Fold\Theme_Service::get_meta_description();
		$this->assertLessThanOrEqual( 160, $this->text_length( $result ) );
		$this->assertStringStartsWith( 'word word word', $result );
		$this->assertStringEndsWith( 'word', $result );
		$this->assertSame( $result, rtrim( $result ) );

		$post->post_excerpt = str_repeat( 'a', 200 );
		$this->assertSame( str_repeat( 'a', 160 ), \Fold\Theme_Service::get_meta_description() );
	}

	/**
	 * Truncation counts characters, not bytes, so multibyte (for
	 * example Persian) text is limited to 160 characters as well.
	 *
	 * @return void
	 */
	public function test_get_meta_description_truncates_multibyte_text_by_characters(): void {
		$post                    = new \stdClass();
		$post->post_excerpt      = str_repeat( 'ش', 200 );
		$GLOBALS['fold_stub_queried_object'] = $post;
		$result                  = \Fold\Theme_Service::get_meta_description();
		$this->assertSame( 160, $this->text_length( $result ) );
		$this->assertSame( str_repeat( 'ش', 160 ), $result );
	}

	/**
	 * Markup, entities and runs of whitespace in the excerpt are
	 * reduced to plain single-line text.
	 *
	 * @return void
	 */
	public function test_get_meta_description_strips_markup_and_collapses_whitespace(): void {
		$post                    = new \stdClass();
		$post->post_excerpt      = "<p>First   line\n&amp; second\tline.</p>";
		$GLOBALS['fold_stub_queried_object'] = $post;
		$this->assertSame( 'First line & second line.', \Fold\Theme_Service::get_meta_description() );
	}

	/**
	 * With neither an excerpt nor a site description the result is
	 * an empty string, so the tag is still printed by header.php.
	 *
	 * @return void
	 */
	public function test_get_meta_description_returns_empty_string_without_any_source(): void {
		$GLOBALS['fold_stub_blog_description']           = '';
		$GLOBALS['fold_stub_options']['blogdescription'] = '';
		$this->assertSame( '', \Fold\Theme_Service::get_meta_description() );
	}

	/**
	 * header.php prints exactly one meta description tag inside the
	 * <head> section, using the Theme_Service helper escaped for an
	 * attribute.
	 *
	 * @return void
	 */
	public function test_header_php_prints_meta_description_tag_inside_head(): void {
		$source = file_get_contents( $this->theme_root() . '/header.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$source = is_string( $source ) ? $source : '';
		$tag    = '<meta name="description" content="<?php echo esc_attr( \Fold\Theme_Service::get_meta_description() ); ?>">';
		$this->assertStringContainsString( $tag, $source );
		$this->assertSame( 1, substr_count( $source, '<meta name="description"' ) );
		$head_open  = strpos( $source, '<head>' );
		$tag_pos    = strpos( $source, '<meta name="description"' );
		$head_close = strpos( $source, '</head>' );
		$this->assertNotFalse( $head_open );
		$this->assertNotFalse( $tag_pos );
		$this->assertNotFalse( $head_close );
		$this->assertGreaterThan( $head_open, $tag_pos );
		$this->assertLessThan( $head_close, $tag_pos );
	}
}
