<?php
/**
 * Tests for the Fold\Sitemap service (includes/Fold/Sitemap.php).
 *
 * The constructor hook registration, XML generation and cache
 * regeneration are tested in-process against the stubs. The
 * render() endpoint exit()s after responding to /sitemap.xml, so
 * its matching-URI paths run in a subprocess through
 * tests/sitemap-endpoint-fixture.php; its early-return path is
 * tested in-process.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for the Sitemap class.
 */
final class SitemapTest extends FoldTestCase {

	/**
	 * The constructor registers the wp_loaded endpoint and the
	 * wp_insert_post regeneration hooks, even in the admin where
	 * posts are saved.
	 *
	 * @return void
	 */
	public function test_constructor_registers_hooks_even_in_admin(): void {
		$GLOBALS['fold_stub_is_admin'] = true;
		$before                        = $this->hook_count();
		$sitemap                       = new \Fold\Sitemap();
		$this->assertSame( array( 'wp_loaded', 'wp_insert_post' ), $this->hook_tags_since( $before ) );

		$hooks = array_slice( (array) $GLOBALS['fold_stub_hooks'], $before );
		$this->assertSame( array( $sitemap, 'render' ), $hooks[0][1] );
		$this->assertSame( 10, $hooks[0][2] );
		$this->assertSame( 0, $hooks[0][3] );
		$this->assertSame( array( $sitemap, 'regenerate' ), $hooks[1][1] );
		$this->assertSame( 10, $hooks[1][2] );
		$this->assertSame( 2, $hooks[1][3] );
	}

	/**
	 * generate() lists every published post and page with its
	 * correct last modification date, plus every category, and
	 * asks WordPress only for that public content.
	 *
	 * @return void
	 */
	public function test_generate_contains_public_posts_pages_and_categories_with_lastmod(): void {
		$GLOBALS['fold_stub_sitemap_posts'] = array(
			$this->make_post(
				array(
					'ID'                 => 1,
					'post_type'          => 'post',
					'post_modified_gmt'  => '2026-01-02 10:00:00',
					'permalink'          => 'https://example.test/sample-post/',
				)
			),
			$this->make_post(
				array(
					'ID'                => 2,
					'post_type'         => 'page',
					'post_modified_gmt' => '2026-01-03 11:30:00',
					'permalink'         => 'https://example.test/sample-page/',
				)
			),
			$this->make_post(
				array(
					'ID'          => 3,
					'post_status' => 'draft',
					'permalink'   => 'https://example.test/draft-post/',
				)
			),
			$this->make_post(
				array(
					'ID'        => 4,
					'post_type' => 'attachment',
					'permalink' => 'https://example.test/attachment/',
				)
			),
		);
		$GLOBALS['fold_stub_sitemap_terms'] = array(
			$this->make_term(),
			$this->make_term(
				array(
					'term_id'  => 6,
					'taxonomy' => 'post_tag',
					'link'     => 'https://example.test/tag/news/',
				)
			),
		);

		$sitemap = $this->make_sitemap();
		$xml     = $sitemap->generate();

		$this->assertStringStartsWith( '<?xml version="1.0" encoding="UTF-8"?>' . "\n", $xml );
		$this->assertStringContainsString( '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $xml );
		$this->assertStringContainsString( '<loc>https://example.test/sample-post/</loc>', $xml );
		$this->assertStringContainsString( '<lastmod>2026-01-02T10:00:00+00:00</lastmod>', $xml );
		$this->assertStringContainsString( '<loc>https://example.test/sample-page/</loc>', $xml );
		$this->assertStringContainsString( '<lastmod>2026-01-03T11:30:00+00:00</lastmod>', $xml );
		$this->assertStringContainsString( '<loc>https://example.test/category/news/</loc>', $xml );
		$this->assertSame( 3, substr_count( $xml, '<url>' ) );
		$this->assertStringNotContainsString( 'draft-post', $xml );
		$this->assertStringNotContainsString( 'attachment/', $xml );
		$this->assertStringNotContainsString( 'tag/news', $xml );

		$posts_args = $GLOBALS['fold_stub_sitemap_posts_args'];
		$this->assertIsArray( $posts_args );
		$this->assertSame( array( 'post', 'page' ), $posts_args['post_type'] );
		$this->assertSame( 'publish', $posts_args['post_status'] );
		$this->assertSame( -1, $posts_args['posts_per_page'] );

		$terms_args = $GLOBALS['fold_stub_sitemap_terms_args'];
		$this->assertIsArray( $terms_args );
		$this->assertSame( 'category', $terms_args['taxonomy'] );
	}

	/**
	 * generate() produces well-formed XML with one url element per
	 * public post, page and category.
	 *
	 * @return void
	 */
	public function test_generate_produces_well_formed_xml(): void {
		if ( ! function_exists( 'simplexml_load_string' ) ) {
			$this->markTestSkipped( 'SimpleXML is not available in this PHP environment.' );
		}
		$GLOBALS['fold_stub_sitemap_posts'] = array(
			$this->make_post(),
			$this->make_post(
				array(
					'ID'        => 2,
					'post_type' => 'page',
					'permalink' => 'https://example.test/sample-page/',
				)
			),
		);
		$GLOBALS['fold_stub_sitemap_terms'] = array( $this->make_term() );

		$document = simplexml_load_string( $this->make_sitemap()->generate() );
		$this->assertNotFalse( $document, 'Generated sitemap is well-formed XML' );
		$document->registerXPathNamespace( 'sitemap', 'http://www.sitemaps.org/schemas/sitemap/0.9' );
		$urls = $document->xpath( '//sitemap:url' );
		$this->assertIsArray( $urls );
		$this->assertCount( 3, $urls );
		$loc_elements = $document->xpath( '//sitemap:url/sitemap:loc' );
		$this->assertIsArray( $loc_elements );
		$locs = array();
		foreach ( $loc_elements as $loc ) {
			$locs[] = (string) $loc;
		}
		$this->assertContains( 'https://example.test/sample-post/', $locs );
		$this->assertContains( 'https://example.test/sample-page/', $locs );
		$this->assertContains( 'https://example.test/category/news/', $locs );
	}

	/**
	 * generate() XML-escapes query-string ampersands in URLs.
	 *
	 * @return void
	 */
	public function test_generate_escapes_urls_for_xml(): void {
		$GLOBALS['fold_stub_sitemap_posts'] = array(
			$this->make_post( array( 'permalink' => 'https://example.test/?post_type=post&p=1&preview=1' ) ),
		);

		$xml = $this->make_sitemap()->generate();

		$this->assertStringContainsString( 'p=1&amp;preview=1', $xml );
		$this->assertStringNotContainsString( 'p=1&preview=1', $xml );
	}

	/**
	 * generate() falls back to post_modified when post_modified_gmt
	 * is empty, and omits lastmod when no valid date resolves.
	 *
	 * @return void
	 */
	public function test_generate_lastmod_fallback_and_omission(): void {
		$GLOBALS['fold_stub_sitemap_posts'] = array(
			$this->make_post(
				array(
					'ID'                => 1,
					'post_modified_gmt' => '',
					'post_modified'     => '2026-02-03 04:05:06',
				)
			),
			$this->make_post(
				array(
					'ID'                => 2,
					'post_modified_gmt' => '0000-00-00 00:00:00',
					'post_modified'     => 'not-a-date',
					'permalink'         => 'https://example.test/undated-post/',
				)
			),
		);

		$xml      = $this->make_sitemap()->generate();
		$expected = date( \DATE_W3C, (int) strtotime( '2026-02-03 04:05:06' ) );

		$this->assertStringContainsString( '<lastmod>' . $expected . '</lastmod>', $xml );
		$this->assertStringContainsString( '<loc>https://example.test/undated-post/</loc>', $xml );
		$this->assertSame( 1, substr_count( $xml, '<lastmod>' ), 'Only the dated post carries a lastmod element' );
	}

	/**
	 * generate() returns a valid empty urlset when the site has no
	 * public posts, pages or categories.
	 *
	 * @return void
	 */
	public function test_generate_returns_empty_urlset_without_content(): void {
		$xml = $this->make_sitemap()->generate();

		$this->assertStringStartsWith( '<?xml version="1.0" encoding="UTF-8"?>' . "\n", $xml );
		$this->assertStringContainsString( '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $xml );
		$this->assertStringContainsString( '</urlset>', $xml );
		$this->assertSame( 0, substr_count( $xml, '<url>' ) );
	}

	/**
	 * regenerate() rebuilds the cached document so the next request
	 * serves the updated sitemap.
	 *
	 * @return void
	 */
	public function test_regenerate_updates_transient_cache(): void {
		$post                                     = $this->make_post();
		$GLOBALS['fold_stub_sitemap_posts']       = array( $post );
		$GLOBALS['fold_stub_transients']          = array( 'fold_sitemap_xml' => 'stale-xml' );
		$GLOBALS['fold_stub_transient_expirations'] = array();

		$sitemap = $this->make_sitemap();
		$this->assertTrue( $sitemap->regenerate( 1, $post ) );

		$cached = $GLOBALS['fold_stub_transients']['fold_sitemap_xml'] ?? null;
		$this->assertSame( $sitemap->generate(), $cached );
		$this->assertStringContainsString( '<loc>https://example.test/sample-post/</loc>', (string) $cached );
		$this->assertSame( 3600, $GLOBALS['fold_stub_transient_expirations']['fold_sitemap_xml'] ?? null );
	}

	/**
	 * regenerate() leaves the cache untouched for revisions and
	 * autosaves, which never change the published URLs.
	 *
	 * @return void
	 */
	public function test_regenerate_skips_revisions_and_autosaves(): void {
		$GLOBALS['fold_stub_transients'] = array( 'fold_sitemap_xml' => 'keep-me' );
		$sitemap                         = $this->make_sitemap();

		$revision = $this->make_post( array( 'post_type' => 'revision' ) );
		$this->assertFalse( $sitemap->regenerate( 1, $revision ) );

		$autosave = $this->make_post( array( 'post_type' => 'autosave' ) );
		$this->assertFalse( $sitemap->regenerate( 1, $autosave ) );

		$this->assertSame( 'keep-me', $GLOBALS['fold_stub_transients']['fold_sitemap_xml'] );
	}

	/**
	 * render() returns quietly for non-sitemap request URIs and
	 * when no request URI is available, without sending headers.
	 *
	 * @return void
	 */
	public function test_render_returns_for_non_matching_uris(): void {
		$sitemap = $this->make_sitemap();

		$_SERVER['REQUEST_URI'] = '/sample-post';
		$this->assertSame( '', $this->capture_output( function () use ( $sitemap ) { $sitemap->render(); } ) );

		unset( $_SERVER['REQUEST_URI'] );
		$this->assertSame( '', $this->capture_output( function () use ( $sitemap ) { $sitemap->render(); } ) );

		$this->assertSame( array(), $GLOBALS['fold_stub_headers'] );
	}

	/**
	 * render() serves the generated sitemap with HTTP 200 and the
	 * XML content type for /sitemap.xml (subprocess: exit()).
	 *
	 * @return void
	 */
	public function test_render_endpoint_outputs_sitemap_with_200_status(): void {
		list( $exit, $output ) = $this->run_php_file(
			$this->theme_root() . '/tests/sitemap-endpoint-fixture.php',
			array( 'generate', '/sitemap.xml' )
		);
		$this->assertSame( 0, $exit, 'Fixture output: ' . $output );
		list( $body, $headers ) = $this->split_fixture_output( $output );

		$this->assertContains( 'HTTP/1.1 200 OK', $headers );
		$this->assertContains( 'Content-Type: application/xml; charset=utf-8', $headers );
		$this->assertStringStartsWith( '<?xml version="1.0" encoding="UTF-8"?>', $body );
		$this->assertStringContainsString( '<loc>https://example.test/sample-post/</loc>', $body );
		$this->assertStringContainsString( '<lastmod>2026-01-02T10:00:00+00:00</lastmod>', $body );
		$this->assertStringContainsString( '<loc>https://example.test/sample-page/</loc>', $body );
		$this->assertStringContainsString( '<lastmod>2026-01-03T11:30:00+00:00</lastmod>', $body );
		$this->assertStringContainsString( '<loc>https://example.test/category/news/</loc>', $body );
		$this->assertStringNotContainsString( '__FOLD_DONE__', $body, 'Endpoint exits after responding' );
	}

	/**
	 * render() serves the cached document (as regenerated on
	 * wp_insert_post) without rebuilding it (subprocess: exit()).
	 *
	 * @return void
	 */
	public function test_render_endpoint_uses_cached_xml(): void {
		list( $exit, $output ) = $this->run_php_file(
			$this->theme_root() . '/tests/sitemap-endpoint-fixture.php',
			array( 'cached', '/sitemap.xml' )
		);
		$this->assertSame( 0, $exit, 'Fixture output: ' . $output );
		list( $body, $headers ) = $this->split_fixture_output( $output );

		$this->assertContains( 'HTTP/1.1 200 OK', $headers );
		$this->assertSame( '<!-- cached-sitemap -->', trim( $body ) );
	}

	/**
	 * Sitemap is a singleton service booted from functions.php and
	 * Theme_Service, and its file follows PSR-4 naming.
	 *
	 * @return void
	 */
	public function test_sitemap_is_singleton_and_booted_in_bootstrap_files(): void {
		$this->assertFileExists( $this->theme_root() . '/includes/Fold/Sitemap.php' );
		$this->assertTrue( class_exists( 'Fold\\Sitemap' ) );
		$this->assertTrue( is_subclass_of( 'Fold\\Sitemap', 'DediData\\Singleton' ) );
		$this->assertSame( \Fold\Sitemap::get_instance(), \Fold\Sitemap::get_instance() );

		$functions = (string) file_get_contents( $this->theme_root() . '/functions.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertStringContainsString( '\\Fold\\Sitemap::get_instance()', $functions );

		$theme_service = (string) file_get_contents( $this->theme_root() . '/includes/Fold/Theme_Service.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertStringContainsString( '\\Fold\\Sitemap::get_instance()', $theme_service );

		$sitemap_source = (string) file_get_contents( $this->theme_root() . '/includes/Fold/Sitemap.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertSame( 1, substr_count( $sitemap_source, "add_action( 'wp_insert_post'" ) );
		$this->assertSame( 1, substr_count( $sitemap_source, "add_action( 'wp_loaded'" ) );
	}

	/**
	 * Builds a post object with the properties generate() reads.
	 *
	 * @param array<string, mixed> $overrides Property overrides.
	 * @return \stdClass Post object.
	 */
	private function make_post( array $overrides = array() ): \stdClass {
		$post                     = new \stdClass();
		$post->ID                 = 1;
		$post->post_type          = 'post';
		$post->post_status        = 'publish';
		$post->post_modified_gmt  = '2026-01-02 10:00:00';
		$post->post_modified      = '2026-01-02 10:00:00';
		$post->permalink          = 'https://example.test/sample-post/';
		foreach ( $overrides as $key => $value ) {
			$post->$key = $value;
		}
		return $post;
	}

	/**
	 * Builds a category term object with the properties
	 * generate() reads.
	 *
	 * @param array<string, mixed> $overrides Property overrides.
	 * @return \stdClass Term object.
	 */
	private function make_term( array $overrides = array() ): \stdClass {
		$term             = new \stdClass();
		$term->term_id    = 5;
		$term->taxonomy   = 'category';
		$term->link       = 'https://example.test/category/news/';
		foreach ( $overrides as $key => $value ) {
			$term->$key = $value;
		}
		return $term;
	}

	/**
	 * Builds a Sitemap instance without running the
	 * hook-registering constructor.
	 *
	 * @return \Fold\Sitemap Sitemap instance.
	 */
	private function make_sitemap(): \Fold\Sitemap {
		$reflection = new \ReflectionClass( 'Fold\\Sitemap' );
		$instance   = $reflection->newInstanceWithoutConstructor();
		$this->assertInstanceOf( 'Fold\\Sitemap', $instance );
		return $instance;
	}

	/**
	 * Splits fixture output into the response body and the headers
	 * recorded by the stubs.
	 *
	 * @param string $output Combined fixture output.
	 * @return array<int, mixed> Array of (body, headers list).
	 */
	private function split_fixture_output( string $output ): array {
		$parts   = explode( "\n__FOLD_HEADERS__", $output, 2 );
		$body    = $parts[0];
		$headers = array();
		if ( isset( $parts[1] ) ) {
			$decoded = json_decode( trim( $parts[1] ), true );
			$headers = is_array( $decoded ) ? $decoded : array();
		}
		return array( $body, $headers );
	}
}
