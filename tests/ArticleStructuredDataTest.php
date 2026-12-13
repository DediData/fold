<?php
/**
 * Tests for the Article JSON-LD structured data printed on wp_head.
 *
 * Fold\Fold::get_article_structured_data() (exposed as
 * Fold\Theme_Service::get_article_structured_data()) returns
 * schema.org Article markup for single posts: the post title as
 * `headline`, the excerpt as `description`, the author as a Person,
 * `datePublished`/`dateModified`, the featured image as `image` and
 * the post URL as `url` (also the `mainEntityOfPage` WebPage).
 * Fold\Fold::print_article_structured_data() prints it once as an
 * inline <script type="application/ld+json"> tag, hooked to wp_head
 * by Theme_Service so it appears in the head of single posts. These
 * tests need no WordPress install: the stubs in tests/bootstrap.php
 * stand in for is_single(), get_queried_object(), get_the_title(),
 * get_the_excerpt(), get_the_author_meta(), get_the_date(),
 * get_the_modified_date(), get_permalink(), has_post_thumbnail()
 * and get_the_post_thumbnail_url().
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for Fold::get_article_structured_data() and Fold::print_article_structured_data().
 */
final class ArticleStructuredDataTest extends FoldTestCase {

	/**
	 * Configures a single-post view with every field resolvable.
	 *
	 * @return \stdClass The queried post object.
	 */
	private function set_single_post(): \stdClass {
		$post                    = new \stdClass();
		$post->ID                = 42;
		$post->post_type         = 'post';
		$post->post_title        = 'Sample Post';
		$post->post_excerpt      = 'A short summary of the sample post.';
		$post->post_author       = 7;
		$post->post_date         = '2026-01-02 10:00:00';
		$post->post_date_gmt     = '2026-01-02 10:00:00';
		$post->post_modified     = '2026-01-03 10:00:00';
		$post->post_modified_gmt = '2026-01-03 10:00:00';
		$GLOBALS['fold_stub_is_single']            = true;
		$GLOBALS['fold_stub_queried_object']       = $post;
		$GLOBALS['fold_stub_author_display_name']  = 'Jane Author';
		$GLOBALS['fold_stub_permalink']            = 'https://example.test/sample-post/';
		$GLOBALS['fold_stub_has_post_thumbnail']   = true;
		$GLOBALS['fold_stub_post_thumbnail_url']   = 'https://example.test/uploads/featured.jpg';
		$GLOBALS['fold_stub_post_thumbnail_id']    = 55;
		return $post;
	}

	/**
	 * Extracts and decodes the JSON payload of a printed script tag.
	 *
	 * @param string $output Printed output to decode.
	 * @return array<string, mixed> Decoded JSON-LD data.
	 */
	private function decode_printed_json_ld( string $output ): array {
		$this->assertStringStartsWith( '<script type="application/ld+json">', $output );
		$this->assertStringEndsWith( '</script>' . "\n", $output );
		$json = substr( $output, strlen( '<script type="application/ld+json">' ), -strlen( '</script>' . "\n" ) );
		$this->assertIsString( $json );
		$decoded = json_decode( (string) $json, true );
		$this->assertSame( \JSON_ERROR_NONE, json_last_error(), 'Printed JSON-LD must be valid JSON' );
		$this->assertIsArray( $decoded );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * On a single post every required Article field is present,
	 * through both Fold and Theme_Service: title (headline),
	 * description, author, datePublished, image and url.
	 *
	 * @return void
	 */
	public function test_get_article_structured_data_contains_required_article_fields_for_single_post(): void {
		$this->set_single_post();
		$expected = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'Article',
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id'   => 'https://example.test/sample-post/',
			),
			'headline'         => 'Sample Post',
			'description'      => 'A short summary of the sample post.',
			'author'           => array(
				'@type' => 'Person',
				'name'  => 'Jane Author',
			),
			'datePublished'    => '2026-01-02T10:00:00+00:00',
			'dateModified'     => '2026-01-03T10:00:00+00:00',
			'image'            => 'https://example.test/uploads/featured.jpg',
			'url'              => 'https://example.test/sample-post/',
		);
		$this->assertSame( $expected, \Fold\Fold::get_article_structured_data() );
		$this->assertSame( $expected, \Fold\Theme_Service::get_article_structured_data() );
	}

	/**
	 * Printing outputs exactly one valid JSON-LD script tag (the
	 * form a structured-data testing tool parses), and printing a
	 * second time in the same request outputs nothing.
	 *
	 * @return void
	 */
	public function test_print_article_structured_data_prints_valid_json_ld_once_for_single_post(): void {
		$this->set_single_post();
		$output = $this->capture_output(
			static function () {
				\Fold\Theme_Service::print_article_structured_data();
			}
		);
		$this->assertSame( 1, substr_count( $output, '<script type="application/ld+json">' ) );
		$data = $this->decode_printed_json_ld( $output );
		$this->assertSame( 'https://schema.org', $data['@context'] );
		$this->assertSame( 'Article', $data['@type'] );
		$this->assertSame( 'Sample Post', $data['headline'] );
		$this->assertSame( 'A short summary of the sample post.', $data['description'] );
		$this->assertSame( array( '@type' => 'Person', 'name' => 'Jane Author' ), $data['author'] );
		$this->assertSame( '2026-01-02T10:00:00+00:00', $data['datePublished'] );
		$this->assertSame( 'https://example.test/uploads/featured.jpg', $data['image'] );
		$this->assertSame( 'https://example.test/sample-post/', $data['url'] );
		$this->assertSame( 1, preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', (string) $data['datePublished'] ) );
		$second = $this->capture_output(
			static function () {
				\Fold\Fold::print_article_structured_data();
			}
		);
		$this->assertSame( '', $second );
	}

	/**
	 * Outside single posts (home, archives and other views) no data
	 * is returned and nothing is printed.
	 *
	 * @return void
	 */
	public function test_no_structured_data_outside_single_post_views(): void {
		$GLOBALS['fold_stub_is_home'] = true;
		$this->assertSame( array(), \Fold\Fold::get_article_structured_data() );
		$output = $this->capture_output(
			static function () {
				\Fold\Theme_Service::print_article_structured_data();
			}
		);
		$this->assertSame( '', $output );
	}

	/**
	 * A single page (queried object is not a post) gets no Article
	 * structured data.
	 *
	 * @return void
	 */
	public function test_no_structured_data_for_single_page(): void {
		$page                    = new \stdClass();
		$page->ID                = 7;
		$page->post_type         = 'page';
		$page->post_title        = 'About';
		$GLOBALS['fold_stub_is_single']           = true;
		$GLOBALS['fold_stub_queried_object']      = $page;
		$GLOBALS['fold_stub_author_display_name'] = 'Jane Author';
		$this->assertSame( array(), \Fold\Theme_Service::get_article_structured_data() );
		$output = $this->capture_output(
			static function () {
				\Fold\Fold::print_article_structured_data();
			}
		);
		$this->assertSame( '', $output );
	}

	/**
	 * Fields that cannot be resolved (no excerpt, no author, no
	 * featured image) are omitted instead of printed empty, while
	 * the resolvable required fields are still printed.
	 *
	 * @return void
	 */
	public function test_empty_optional_fields_are_omitted_but_required_fields_remain(): void {
		$post                    = $this->set_single_post();
		$post->post_excerpt      = '';
		$GLOBALS['fold_stub_the_excerpt']           = '';
		$GLOBALS['fold_stub_author_display_name']   = '';
		$GLOBALS['fold_stub_the_author']            = '';
		$GLOBALS['fold_stub_has_post_thumbnail']    = false;
		$GLOBALS['fold_stub_post_thumbnail_url']    = '';
		$GLOBALS['fold_stub_post_thumbnail_id']     = 0;
		$data = \Fold\Fold::get_article_structured_data();
		$this->assertSame( 'Sample Post', $data['headline'] );
		$this->assertSame( '2026-01-02T10:00:00+00:00', $data['datePublished'] );
		$this->assertSame( 'https://example.test/sample-post/', $data['url'] );
		$this->assertArrayNotHasKey( 'description', $data );
		$this->assertArrayNotHasKey( 'author', $data );
		$this->assertArrayNotHasKey( 'image', $data );
		$output = $this->capture_output(
			static function () {
				\Fold\Theme_Service::print_article_structured_data();
			}
		);
		$printed = $this->decode_printed_json_ld( $output );
		$this->assertArrayNotHasKey( 'description', $printed );
		$this->assertArrayNotHasKey( 'image', $printed );
		$this->assertSame( 'Article', $printed['@type'] );
	}

	/**
	 * Markup, entities and runs of whitespace in the title and
	 * excerpt are reduced to plain single-line text.
	 *
	 * @return void
	 */
	public function test_headline_and_description_are_cleaned_to_plain_text(): void {
		$post                    = $this->set_single_post();
		$post->post_title        = "<b>Sample   Post</b>\n&amp; More";
		$post->post_excerpt      = "<p>First   line\n&amp; second\tline.</p>";
		$data = \Fold\Fold::get_article_structured_data();
		$this->assertSame( 'Sample Post & More', $data['headline'] );
		$this->assertSame( 'First line & second line.', $data['description'] );
	}

	/**
	 * A title containing an entity-encoded closing script tag
	 * (decoded to markup while the text is cleaned) cannot break
	 * out of the JSON-LD script element: the printed output holds
	 * exactly one closing script tag and still decodes to the
	 * same text.
	 *
	 * @return void
	 */
	public function test_title_cannot_break_out_of_script_tag(): void {
		$post                    = $this->set_single_post();
		$post->post_title        = 'Bad &lt;/script&gt;&lt;script&gt;alert(1)&lt;/script&gt; title';
		$output = $this->capture_output(
			static function () {
				\Fold\Theme_Service::print_article_structured_data();
			}
		);
		$this->assertSame( 1, substr_count( $output, '</script>' ) );
		$this->assertStringNotContainsString( '</script><script>', $output );
		$data = $this->decode_printed_json_ld( $output );
		$this->assertSame( 'Bad </script><script>alert(1)</script> title', $data['headline'] );
	}

	/**
	 * When the queried post carries no title, excerpt or author,
	 * the template tags supply them for the single post.
	 *
	 * @return void
	 */
	public function test_falls_back_to_template_tags_when_queried_post_fields_are_empty(): void {
		$GLOBALS['fold_stub_is_single']           = true;
		$GLOBALS['fold_stub_the_title']           = 'Template Title';
		$GLOBALS['fold_stub_the_excerpt']         = 'Template excerpt text.';
		$GLOBALS['fold_stub_author_display_name'] = 'Template Author';
		$GLOBALS['fold_stub_permalink']           = 'https://example.test/template-post/';
		$GLOBALS['fold_stub_has_post_thumbnail']  = true;
		$GLOBALS['fold_stub_post_thumbnail_url']  = 'https://example.test/uploads/template.jpg';
		$data = \Fold\Fold::get_article_structured_data();
		$this->assertSame( 'Template Title', $data['headline'] );
		$this->assertSame( 'Template excerpt text.', $data['description'] );
		$this->assertSame( array( '@type' => 'Person', 'name' => 'Template Author' ), $data['author'] );
		$this->assertSame( 'https://example.test/uploads/template.jpg', $data['image'] );
		$this->assertSame( 'https://example.test/template-post/', $data['url'] );
	}

	/**
	 * When the featured-image URL is unavailable, the attachment
	 * URL for the thumbnail ID is used as the image.
	 *
	 * @return void
	 */
	public function test_image_falls_back_to_attachment_url_when_thumbnail_url_is_empty(): void {
		$this->set_single_post();
		$GLOBALS['fold_stub_post_thumbnail_url'] = '';
		$data = \Fold\Fold::get_article_structured_data();
		$this->assertSame( 'https://example.test/uploads/icon-full.png', $data['image'] );
	}

	/**
	 * When no author display name resolves, get_the_author() is
	 * used as the author name.
	 *
	 * @return void
	 */
	public function test_author_falls_back_to_get_the_author(): void {
		$this->set_single_post();
		$GLOBALS['fold_stub_author_display_name'] = '';
		$GLOBALS['fold_stub_the_author']          = 'Fallback Author';
		$data = \Fold\Fold::get_article_structured_data();
		$this->assertSame( array( '@type' => 'Person', 'name' => 'Fallback Author' ), $data['author'] );
	}

	/**
	 * Theme_Service hooks the printer to wp_head exactly once, the
	 * printer holds the only JSON-LD script markup in the theme
	 * code, and neither header.php nor functions.php prints a
	 * second script (wp_head runs inside the head in header.php).
	 *
	 * @return void
	 */
	public function test_article_structured_data_is_hooked_to_wp_head_once_and_markup_lives_once(): void {
		$theme_service = (string) file_get_contents( $this->theme_root() . '/includes/Fold/Theme_Service.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertSame( 1, substr_count( $theme_service, "array( \$this, 'print_article_structured_data' )" ) );
		$this->assertStringContainsString( "add_action( 'wp_head', array( \$this, 'print_article_structured_data' ) )", $theme_service );
		$fold = (string) file_get_contents( $this->theme_root() . '/includes/Fold/Fold.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertSame( 1, substr_count( $fold, '<script type="application/ld+json">' ) );
		$header = (string) file_get_contents( $this->theme_root() . '/header.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertSame( 0, substr_count( $header, 'application/ld+json' ) );
		$this->assertStringContainsString( 'wp_head();', $header );
		$functions = (string) file_get_contents( $this->theme_root() . '/functions.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertSame( 0, substr_count( $functions, 'application/ld+json' ) );
	}
}
