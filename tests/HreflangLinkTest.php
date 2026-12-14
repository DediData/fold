<?php
/**
 * Tests for the hreflang links printed by header.php.
 *
 * Fold\Fold::get_hreflang_links() (exposed as
 * Fold\Theme_Service::get_hreflang_links() for templates) returns a
 * hreflang => URL map for the `<link rel="alternate">` tags in
 * header.php: by default the current page is its own alternate,
 * derived from the site locale (Persian locales use the generic
 * "fa" tag) and pointing at the canonical URL, and additional
 * locales can be supplied as a map or through the
 * `fold_hreflang_links` filter. These tests need no WordPress
 * install: the stubs in tests/bootstrap.php stand in for
 * get_locale(), get_canonical_url() dependencies and
 * apply_filters().
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for Fold::get_hreflang_links() and the header.php tags.
 */
final class HreflangLinkTest extends FoldTestCase {

	/**
	 * On a Persian home page the alternate is the generic "fa" tag
	 * pointing at the home URL, through both Fold and Theme_Service,
	 * and rendered exactly as header.php prints it.
	 *
	 * @return void
	 */
	public function test_get_hreflang_links_returns_fa_for_persian_home_page(): void {
		$GLOBALS['fold_stub_locale'] = 'fa_IR';
		$GLOBALS['fold_stub_is_home'] = true;
		$expected                     = array( 'fa' => 'https://example.test/' );
		$this->assertSame( $expected, \Fold\Fold::get_hreflang_links() );
		$this->assertSame( $expected, \Fold\Theme_Service::get_hreflang_links() );
		$output = $this->capture_output(
			static function () {
				foreach ( \Fold\Theme_Service::get_hreflang_links() as $hreflang => $href ) {
					echo '<link rel="alternate" hreflang="' . esc_attr( $hreflang ) . '" href="' . esc_url( $href ) . '">';
				}
			}
		);
		$this->assertSame( '<link rel="alternate" hreflang="fa" href="https://example.test/">', $output );
	}

	/**
	 * On a Persian (Afghanistan) singular post the "fa" alternate
	 * points at the post's canonical URL.
	 *
	 * @return void
	 */
	public function test_get_hreflang_links_returns_fa_for_persian_singular_post(): void {
		$post                                  = new \stdClass();
		$post->ID                              = 42;
		$post->post_type                       = 'post';
		$GLOBALS['fold_stub_locale']           = 'fa_AF';
		$GLOBALS['fold_stub_is_singular']      = true;
		$GLOBALS['fold_stub_queried_object']   = $post;
		$GLOBALS['fold_stub_canonical_url']    = 'https://example.test/sample-post/';
		$this->assertSame( array( 'fa' => 'https://example.test/sample-post/' ), \Fold\Theme_Service::get_hreflang_links() );
	}

	/**
	 * For other locales the tag is derived from the current locale,
	 * so future locales are supported without code changes.
	 *
	 * @return void
	 */
	public function test_get_hreflang_links_uses_current_locale_for_other_languages(): void {
		$GLOBALS['fold_stub_is_home'] = true;
		$cases                        = array(
			'en_US' => 'en',
			'de_DE' => 'de',
			'ar'    => 'ar',
			'fa'    => 'fa',
		);
		foreach ( $cases as $locale => $hreflang ) {
			$GLOBALS['fold_stub_locale'] = $locale;
			$this->assertSame( array( $hreflang => 'https://example.test/' ), \Fold\Theme_Service::get_hreflang_links(), $locale );
		}
	}

	/**
	 * Additional locales passed as a hreflang => URL map replace
	 * the default alternate, and language tags are normalized to
	 * BCP 47 case (language lowercased, region uppercased, script
	 * titlecased, `x-default` kept).
	 *
	 * @return void
	 */
	public function test_get_hreflang_links_supports_additional_locales_and_normalizes_tags(): void {
		$GLOBALS['fold_stub_locale'] = 'en_US';
		$GLOBALS['fold_stub_is_home'] = true;
		$this->assertSame(
			array(
				'fa'        => 'https://example.test/',
				'en'        => 'https://example.test/en/',
				'ar'        => 'https://ar.example.test/',
			),
			\Fold\Fold::get_hreflang_links(
				array(
					'fa' => 'https://example.test/',
					'en' => 'https://example.test/en/',
					'ar' => 'https://ar.example.test/',
				)
			)
		);
		$this->assertSame(
			array(
				'fa-IR'     => 'https://example.test/',
				'en-US'     => 'https://example.test/en/',
				'zh-Hans'   => 'https://example.test/zh-hans/',
				'x-default' => 'https://example.test/',
			),
			\Fold\Theme_Service::get_hreflang_links(
				array(
					'FA_ir'     => 'https://example.test/',
					'en_us'     => 'https://example.test/en/',
					'zh_hans'   => 'https://example.test/zh-hans/',
					'x-default' => 'https://example.test/',
				)
			)
		);
	}

	/**
	 * The `fold_hreflang_links` filter can add future locales (for
	 * example from a multilingual plugin) on top of the default
	 * Persian alternate.
	 *
	 * @return void
	 */
	public function test_get_hreflang_links_applies_filter_for_future_locales(): void {
		$GLOBALS['fold_stub_locale']  = 'fa_IR';
		$GLOBALS['fold_stub_is_home'] = true;
		$GLOBALS['fold_stub_filters']['fold_hreflang_links'] = array(
			static function ( $links ) {
				$links['en'] = 'https://example.test/en/';
				return $links;
			},
		);
		$this->assertSame(
			array(
				'fa' => 'https://example.test/',
				'en' => 'https://example.test/en/',
			),
			\Fold\Theme_Service::get_hreflang_links()
		);
	}

	/**
	 * Entries with an invalid language tag, a non-absolute or
	 * non-string URL, or a duplicated tag (after normalization) are
	 * skipped; a protocol-relative URL gains an https scheme.
	 *
	 * @return void
	 */
	public function test_get_hreflang_links_skips_invalid_entries_and_duplicates(): void {
		$links = \Fold\Fold::get_hreflang_links(
			array(
				'fa'  => 'https://example.test/',
				'FA'  => 'https://example.test/duplicate/',
				'en'  => '/relative/path/',
				'de'  => '',
				'ar'  => 'javascript:alert(1)',
				'123' => 'https://example.test/123/',
				'fr'  => array(),
				42    => 'https://example.test/42/',
				'es'  => '//example.test/es/',
			)
		);
		$this->assertSame(
			array(
				'fa' => 'https://example.test/',
				'es' => 'https://example.test/es/',
			),
			$links
		);
	}

	/**
	 * Without a valid site locale (and without supplied alternates)
	 * no hreflang links are returned, so header.php prints nothing.
	 *
	 * @return void
	 */
	public function test_get_hreflang_links_returns_empty_array_without_valid_locale(): void {
		$GLOBALS['fold_stub_locale']  = '';
		$GLOBALS['fold_stub_is_home'] = true;
		$this->assertSame( array(), \Fold\Theme_Service::get_hreflang_links() );
	}

	/**
	 * header.php prints the hreflang tag exactly once inside
	 * <head>, looping over Theme_Service::get_hreflang_links() with
	 * the tag and URL escaped for their attributes, so the Persian
	 * `<link rel="alternate" hreflang="fa" href="...">` appears on
	 * Persian pages and any future locale added to the map is
	 * printed as an additional tag.
	 *
	 * @return void
	 */
	public function test_header_php_prints_hreflang_tag_inside_head(): void {
		$source = file_get_contents( $this->theme_root() . '/header.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$source = is_string( $source ) ? $source : '';
		$tag    = '<link rel="alternate" hreflang="<?php echo esc_attr( $hreflang ); ?>" href="<?php echo esc_url( $href ); ?>">';
		$this->assertStringContainsString( '<?php foreach ( \Fold\Theme_Service::get_hreflang_links() as $hreflang => $href ) : ?>', $source );
		$this->assertStringContainsString( $tag, $source );
		$this->assertSame( 1, substr_count( $source, '<link rel="alternate" hreflang="' ) );
		$head_open  = strpos( $source, '<head>' );
		$tag_pos    = strpos( $source, '<link rel="alternate" hreflang="' );
		$head_close = strpos( $source, '</head>' );
		$this->assertNotFalse( $head_open );
		$this->assertNotFalse( $tag_pos );
		$this->assertNotFalse( $head_close );
		$this->assertGreaterThan( $head_open, $tag_pos );
		$this->assertLessThan( $head_close, $tag_pos );
	}
}
