<?php
/**
 * Tests for the document title printed by header.php.
 *
 * header.php prints exactly one <title> tag built from wp_title()
 * with a dash separator by \Fold\Theme_Service::get_document_title().
 * Fold\Fold::get_document_title() and Fold\Fold::filter_wp_title()
 * (registered on the wp_title filter by Theme_Service) format the
 * raw core title as the unique page title followed by the site
 * name, separated by a dash: duplicated site names and unnecessary
 * archive prefixes are removed, and the site name appears exactly
 * once. These tests need no WordPress install: the stubs in
 * tests/bootstrap.php stand in for wp_title(), get_the_title(),
 * get_the_archive_title(), single_tag_title(), get_bloginfo(),
 * get_option(), is_archive(), is_tag(), is_home() and is_front_page().
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for Fold::get_document_title() and Fold::filter_wp_title().
 */
final class DocumentTitleTest extends FoldTestCase {

	/**
	 * On a singular post the title is the post title followed by
	 * the site name, separated by a dash, through both Fold and
	 * Theme_Service, and wp_title() is called with that separator.
	 *
	 * @return void
	 */
	public function test_get_document_title_uses_page_title_followed_by_site_name(): void {
		$GLOBALS['fold_stub_the_title'] = 'Sample Post';
		$this->assertSame( 'Sample Post - Fold Test Site', \Fold\Fold::get_document_title() );
		$this->assertSame( 'Sample Post - Fold Test Site', \Fold\Theme_Service::get_document_title() );
		$this->assertSame( array( '-', false, 'right' ), $GLOBALS['fold_stub_wp_title_args'] );
		$this->assertGreaterThanOrEqual( 1, (int) $GLOBALS['fold_stub_wp_title_calls'] );
	}

	/**
	 * A duplicated site name in the raw title (appended at the end,
	 * prepended at the start, repeated, or glued on without a
	 * separator) appears exactly once, after a dash.
	 *
	 * @return void
	 */
	public function test_filter_wp_title_removes_duplicate_site_name(): void {
		$cases = array(
			'Sample Post - Fold Test Site - Fold Test Site' => 'Sample Post - Fold Test Site',
			'Sample Post | Fold Test Site'                  => 'Sample Post - Fold Test Site',
			'Fold Test Site | Sample Post'                  => 'Sample Post - Fold Test Site',
			'Fold Test Site - Sample Post - Fold Test Site' => 'Sample Post - Fold Test Site',
			'Sample Post Fold Test Site'                    => 'Sample Post - Fold Test Site',
			'Fold Test Site'                                => 'Fold Test Site',
			''                                              => 'Fold Test Site',
		);
		foreach ( $cases as $raw => $expected ) {
			$this->assertSame( $expected, \Fold\Fold::filter_wp_title( $raw ), $raw );
			$this->assertSame( $expected, \Fold\Theme_Service::filter_wp_title( $raw, '|', 'right' ), $raw );
			$this->assertSame( 1, substr_count( \Fold\Fold::filter_wp_title( $raw ), 'Fold Test Site' ), $raw );
		}
	}

	/**
	 * Formatting an already formatted title changes nothing.
	 *
	 * @return void
	 */
	public function test_filter_wp_title_is_idempotent(): void {
		$formatted = \Fold\Fold::filter_wp_title( 'Category: News | Fold Test Site | Fold Test Site' );
		$this->assertSame( 'News - Fold Test Site', $formatted );
		$this->assertSame( $formatted, \Fold\Fold::filter_wp_title( $formatted ) );
		$this->assertSame( $formatted, \Fold\Theme_Service::get_document_title( $formatted ) );
	}

	/**
	 * Unnecessary archive prefixes are stripped from the page
	 * title, while a colon that is part of the title itself is kept.
	 *
	 * @return void
	 */
	public function test_filter_wp_title_strips_unnecessary_prefixes(): void {
		$cases = array(
			'Category: News - Fold Test Site'        => 'News - Fold Test Site',
			'Tag: News Tag - Fold Test Site'         => 'News Tag - Fold Test Site',
			'Author: Jane Doe | Fold Test Site'      => 'Jane Doe - Fold Test Site',
			'Archives: 2024 - Fold Test Site'        => '2024 - Fold Test Site',
			'Year: 2024 - Fold Test Site'            => '2024 - Fold Test Site',
			'Breaking: Big News - Fold Test Site'    => 'Breaking: Big News - Fold Test Site',
			'Sample Post: Part One - Fold Test Site' => 'Sample Post: Part One - Fold Test Site',
		);
		foreach ( $cases as $raw => $expected ) {
			$this->assertSame( $expected, \Fold\Fold::filter_wp_title( $raw ), $raw );
		}
	}

	/**
	 * On an archive the archive title is used without its prefix,
	 * followed by the site name once.
	 *
	 * @return void
	 */
	public function test_get_document_title_on_archive_strips_prefix(): void {
		$GLOBALS['fold_stub_is_archive']      = true;
		$GLOBALS['fold_stub_archive_title']   = 'Category: News';
		$result                               = \Fold\Theme_Service::get_document_title();
		$this->assertSame( 'News - Fold Test Site', $result );
		$this->assertSame( 1, substr_count( $result, 'Fold Test Site' ) );
	}

	/**
	 * On a tag archive the tag title is used without a prefix.
	 *
	 * @return void
	 */
	public function test_get_document_title_on_tag_archive(): void {
		$GLOBALS['fold_stub_is_tag']       = true;
		$GLOBALS['fold_stub_tag_title']    = 'News Tag';
		$this->assertSame( 'News Tag - Fold Test Site', \Fold\Fold::get_document_title() );
	}

	/**
	 * On the home/front page the title is the site name alone, with
	 * no duplicated site name, trailing dash or tagline.
	 *
	 * @return void
	 */
	public function test_get_document_title_on_home_is_site_name_once(): void {
		$GLOBALS['fold_stub_is_home']            = true;
		$GLOBALS['fold_stub_blog_description']   = 'Just another WordPress site';
		$result                                  = \Fold\Fold::get_document_title();
		$this->assertSame( 'Fold Test Site', $result );
		$this->assertSame( 1, substr_count( $result, 'Fold Test Site' ) );
	}

	/**
	 * A raw title passed from header.php (the wp_title() result) is
	 * formatted the same way as a title built inside the helper.
	 *
	 * @return void
	 */
	public function test_get_document_title_formats_raw_wp_title_result(): void {
		$GLOBALS['fold_stub_wp_title'] = 'Sample Post | Fold Test Site | Fold Test Site';
		$raw                           = wp_title( '-', false, 'right' );
		$this->assertSame( 'Sample Post | Fold Test Site | Fold Test Site', $raw );
		$this->assertSame( 'Sample Post - Fold Test Site', \Fold\Theme_Service::get_document_title( $raw ) );
	}

	/**
	 * Markup, entities and runs of whitespace in the page title are
	 * reduced to plain single-line text before formatting.
	 *
	 * @return void
	 */
	public function test_get_document_title_strips_markup_and_collapses_whitespace(): void {
		$GLOBALS['fold_stub_the_title'] = "<b>Sample   Post</b> &amp; More";
		$this->assertSame( 'Sample Post & More - Fold Test Site', \Fold\Fold::get_document_title() );
	}

	/**
	 * Multibyte (for example Persian) page and site titles keep
	 * their characters and are joined with a dash.
	 *
	 * @return void
	 */
	public function test_get_document_title_keeps_multibyte_titles(): void {
		$GLOBALS['fold_stub_the_title'] = 'نمونه پست';
		$GLOBALS['fold_stub_blog_name'] = 'سایت تست';
		$result                         = \Fold\Theme_Service::get_document_title();
		$this->assertSame( 'نمونه پست - سایت تست', $result );
		$this->assertSame( 1, substr_count( $result, 'سایت تست' ) );
	}

	/**
	 * Without a site name the page title is returned alone, with no
	 * trailing separator.
	 *
	 * @return void
	 */
	public function test_get_document_title_without_site_name_returns_page_title(): void {
		$GLOBALS['fold_stub_the_title'] = 'Sample Post';
		$GLOBALS['fold_stub_blog_name'] = '';
		$this->assertSame( 'Sample Post', \Fold\Fold::get_document_title() );
		$this->assertSame( 'Sample Post', \Fold\Fold::filter_wp_title( 'Sample Post - ' ) );
	}

	/**
	 * The site name is read from the blogname option when
	 * get_bloginfo('name') returns nothing.
	 *
	 * @return void
	 */
	public function test_filter_wp_title_falls_back_to_blogname_option(): void {
		$GLOBALS['fold_stub_blog_name']                      = '';
		$GLOBALS['fold_stub_options']['blogname']            = 'Option Site';
		$this->assertSame( 'Sample Post - Option Site', \Fold\Fold::filter_wp_title( 'Sample Post' ) );
	}

	/**
	 * A page title that merely contains the site name as a substring
	 * of a longer word is not damaged by the duplicate removal.
	 *
	 * @return void
	 */
	public function test_filter_wp_title_keeps_site_name_substring_in_longer_word(): void {
		$GLOBALS['fold_stub_blog_name'] = 'Fold';
		$this->assertSame( 'Folder News - Fold', \Fold\Fold::filter_wp_title( 'Folder News - Fold - Fold' ) );
	}

	/**
	 * header.php prints exactly one <title> tag inside the <head>
	 * section, before wp_head(), built from wp_title() with the
	 * dash separator through the Theme_Service helper.
	 *
	 * @return void
	 */
	public function test_header_php_prints_single_title_tag_inside_head(): void {
		$source = file_get_contents( $this->theme_root() . '/header.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$source = is_string( $source ) ? $source : '';
		$tag    = "<title><?php echo esc_html( \\Fold\\Theme_Service::get_document_title( wp_title( '-', false, 'right' ) ) ); ?></title>";
		$this->assertStringContainsString( $tag, $source );
		$this->assertSame( 1, substr_count( $source, '<title>' ) );
		$this->assertSame( 1, substr_count( $source, '</title>' ) );
		$head_open  = strpos( $source, '<head>' );
		$tag_pos    = strpos( $source, '<title>' );
		$head_close = strpos( $source, '</head>' );
		$wp_head    = strpos( $source, 'wp_head()' );
		$this->assertNotFalse( $head_open );
		$this->assertNotFalse( $tag_pos );
		$this->assertNotFalse( $head_close );
		$this->assertNotFalse( $wp_head );
		$this->assertGreaterThan( $head_open, $tag_pos );
		$this->assertLessThan( $head_close, $tag_pos );
		$this->assertLessThan( $wp_head, $tag_pos );
	}

	/**
	 * Theme_Service registers the wp_title filter exactly once, the
	 * formatting lives in Fold (no second title formatting in
	 * header.php or functions.php), and setup() does not declare
	 * title-tag support, which would print a second title tag.
	 *
	 * @return void
	 */
	public function test_wp_title_filter_is_registered_once_and_title_tag_support_is_not_declared(): void {
		$before        = $this->hook_count();
		new \Fold\Theme_Service();
		$tags          = $this->hook_tags_since( $before );
		$this->assertContains( 'wp_title', $tags );
		$this->assertSame( 1, count( array_filter( $tags, static function ( $tag ) {
			return 'wp_title' === $tag;
		} ) ) );
		$theme_service = (string) file_get_contents( $this->theme_root() . '/includes/Fold/Theme_Service.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertSame( 1, substr_count( $theme_service, "array( \$this, 'filter_wp_title' )" ) );
		$fold = (string) file_get_contents( $this->theme_root() . '/includes/Fold/Fold.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertStringNotContainsString( "add_theme_support( 'title-tag' )", $fold );
		$functions = (string) file_get_contents( $this->theme_root() . '/functions.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$this->assertSame( 0, substr_count( $functions, '<title>' ) );

		$fold_instance = new \Fold\Fold();
		$fold_instance->setup();
		$this->assertArrayNotHasKey( 'title-tag', $GLOBALS['fold_stub_theme_supports'] );
	}
}
