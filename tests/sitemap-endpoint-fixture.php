<?php
/**
 * Subprocess fixture for the sitemap endpoint tests.
 *
 * The render() method exit()s after responding to a /sitemap.xml
 * request, so SitemapTest runs this script in a subprocess:
 * php tests/sitemap-endpoint-fixture.php <mode> <request-uri>
 * where <mode> is 'generate' (no cached transient) or 'cached'
 * (a sentinel transient is seeded so the cached-document path is
 * exercised).
 *
 * The recorded headers are printed in a shutdown handler (which
 * still runs on exit()) after a __FOLD_HEADERS__ marker, so the
 * test can assert the HTTP status and Content-Type as well as the
 * response body.
 *
 * Not a PHPUnit test file; run through SitemapTest.
 *
 * @package Fold
 */

require __DIR__ . '/bootstrap.php';

$fold_fixture_mode = isset( $argv[1] ) ? (string) $argv[1] : 'generate';
$fold_fixture_uri  = isset( $argv[2] ) ? (string) $argv[2] : '/sitemap.xml';

$_SERVER['REQUEST_URI'] = $fold_fixture_uri;

$fold_fixture_post          = new \stdClass();
$fold_fixture_post->ID      = 1;
$fold_fixture_post->post_type = 'post';
$fold_fixture_post->post_status = 'publish';
$fold_fixture_post->post_modified_gmt = '2026-01-02 10:00:00';
$fold_fixture_post->permalink = 'https://example.test/sample-post/';

$fold_fixture_page          = new \stdClass();
$fold_fixture_page->ID      = 2;
$fold_fixture_page->post_type = 'page';
$fold_fixture_page->post_status = 'publish';
$fold_fixture_page->post_modified_gmt = '2026-01-03 11:30:00';
$fold_fixture_page->permalink = 'https://example.test/sample-page/';

$fold_fixture_term           = new \stdClass();
$fold_fixture_term->term_id  = 5;
$fold_fixture_term->taxonomy = 'category';
$fold_fixture_term->link     = 'https://example.test/category/news/';

$GLOBALS['fold_stub_sitemap_posts'] = array( $fold_fixture_post, $fold_fixture_page );
$GLOBALS['fold_stub_sitemap_terms'] = array( $fold_fixture_term );

if ( 'cached' === $fold_fixture_mode ) {
	$GLOBALS['fold_stub_transients']['fold_sitemap_xml'] = '<!-- cached-sitemap -->' . "\n";
}

register_shutdown_function(
	function () {
		echo "\n__FOLD_HEADERS__" . json_encode( (array) ( $GLOBALS['fold_stub_headers'] ?? array() ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixture prints recorded test headers.
	}
);

$fold_fixture_reflection = new \ReflectionClass( 'Fold\\Sitemap' );
$fold_fixture_sitemap    = $fold_fixture_reflection->newInstanceWithoutConstructor();
$fold_fixture_sitemap->render();
echo "\n__FOLD_DONE__\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixture completion marker for SitemapTest.
