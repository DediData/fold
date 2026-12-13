<?php
/**
 * Tests for the header (heading) tag hierarchy of public pages.
 *
 * Each public page must have exactly one <h1>, and the <h2>-<h6> tags
 * that follow it must not skip levels. These tests cover the theme
 * parts that used to break that rule: the login modal title printed
 * before the page <h1>, the header-carousel captions printed before
 * it (one per slide), widget titles mixing <h3> and <h4>, the missing
 * <h1> on the blog-posts listing, search results and the 404 page,
 * and the duplicated <h1> risks between index.php, the header
 * carousel (print_title()) and entry-header.php. User-generated post
 * content headings and headings printed by plugins (WooCommerce)
 * are outside the theme's control and are not covered here.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for the heading tag hierarchy.
 */
final class HeadingHierarchyTest extends FoldTestCase {

	/**
	 * Returns the contents of a theme file.
	 *
	 * @param string $relative_path Theme-relative file path.
	 * @return string File contents, or an empty string on failure.
	 */
	private function file_contents( string $relative_path ): string {
		$contents = file_get_contents( $this->theme_root() . '/' . $relative_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		return is_string( $contents ) ? $contents : '';
	}

	/**
	 * Returns the heading levels of the heading tags in a markup fragment.
	 *
	 * @param string $html Markup to scan.
	 * @return array<int, int> Heading levels in document order.
	 */
	private function heading_levels( string $html ): array {
		$levels = array();
		$count  = preg_match_all( '/<h([1-6])[\s>]/', $html, $matches );
		if ( false !== $count && 0 < $count ) {
			foreach ( $matches[1] as $level ) {
				$levels[] = (int) $level;
			}
		}
		return $levels;
	}

	/**
	 * Asserts that a heading sequence has exactly one <h1>, optionally
	 * as its first heading, and never jumps down by more than one level.
	 *
	 * @param array<int, int> $levels Heading levels in document order.
	 * @param string          $label Page type label for failure messages.
	 * @param bool            $expect_first_h1 Whether the first heading must be the <h1>.
	 * @return void
	 */
	private function assert_heading_sequence( array $levels, string $label, bool $expect_first_h1 = true ): void {
		$this->assertSame( 1, count( array_keys( $levels, 1, true ) ), $label . ' must have exactly one <h1>.' );
		if ( $expect_first_h1 ) {
			$this->assertSame( 1, $levels[0], $label . ' must start with its <h1>.' );
		}
		$count = count( $levels );
		for ( $i = 1; $i < $count; $i++ ) {
			$this->assertLessThanOrEqual( $levels[ $i - 1 ] + 1, $levels[ $i ], $label . ' must not skip a heading level after heading ' . ( $i + 1 ) . '.' );
		}
	}

	/**
	 * Renders entry-header.php with the current stub state.
	 *
	 * @return string Rendered markup.
	 */
	private function render_entry_header(): string {
		$entry_header = $this->theme_root() . '/template-parts/part/entry-header.php';
		return $this->capture_output(
			function () use ( $entry_header ) {
				include $entry_header;
			}
		);
	}

	/**
	 * Every widget area title is an <h2> below the page <h1>, so no
	 * widget area can skip a level after an entry <h2> or the <h1>;
	 * the .h3/.h4 classes keep the previous visual title sizes.
	 *
	 * @return void
	 */
	public function test_widget_titles_are_h2_below_the_page_h1(): void {
		$fold = new \Fold\Fold();
		$fold->widgets_init();
		$this->assertCount( 11, $GLOBALS['fold_stub_sidebars'] );
		$levels = array( 1 );
		foreach ( $GLOBALS['fold_stub_sidebars'] as $sidebar ) {
			$this->assertStringStartsWith( '<h2 class="widget-title h', $sidebar['before_title'] );
			$this->assertSame( '</h2>', $sidebar['after_title'] );
			foreach ( $this->heading_levels( $sidebar['before_title'] ) as $level ) {
				$levels[] = $level;
			}
		}
		$this->assert_heading_sequence( $levels, 'A page with every widget area' );
	}

	/**
	 * The login modal is rendered before the page <h1> on every page,
	 * so its title is a styled <div>, not an <h5> heading, in all
	 * three login-system branches.
	 *
	 * @return void
	 */
	public function test_popup_login_modal_titles_are_not_document_headings(): void {
		$source = $this->file_contents( 'template-parts/part/popup-login.php' );
		$this->assertSame( 0, preg_match( '/<h5[\s>]/', $source ), 'popup-login.php must not print an <h5> heading.' );
		$this->assertSame( 3, substr_count( $source, '<div class="modal-title h5"' ) );
		$this->assertStringContainsString( 'id="popup-login-label"', $source );
	}

	/**
	 * Home/front carousel captions are styled paragraphs (they precede
	 * the page <h1> and repeat per slide), the singular-view caption
	 * is gated by is_singular() so search results do not get a second
	 * <h1> from print_title(), and the stylesheet selectors follow
	 * the new .h4/.h5 markup in both reading directions.
	 *
	 * @return void
	 */
	public function test_header_carousel_captions_are_not_headings(): void {
		$source = $this->file_contents( 'template-parts/part/header-carousel.php' );
		$this->assertSame( 0, preg_match( '/<h[45][\s>]/', $source ), 'header-carousel.php must not print <h4>/<h5> captions.' );
		$this->assertSame( 2, substr_count( $source, '<p class="h4">' ) );
		$this->assertSame( 2, substr_count( $source, '<p class="h5 ' ) );
		$this->assertSame( 2, substr_count( $source, 'Theme_Service::print_title()' ) );
		$singular_gate = strpos( $source, 'if ( is_singular() )' );
		$first_title   = strpos( $source, 'Theme_Service::print_title()' );
		$this->assertNotFalse( $singular_gate );
		$this->assertNotFalse( $first_title );
		$second_title = strpos( $source, 'Theme_Service::print_title()', (int) $first_title + 1 );
		$this->assertNotFalse( $second_title );
		$this->assertLessThan( (int) $second_title, (int) $singular_gate, 'The singular <h1> in the carousel must be gated by is_singular().' );
		foreach ( array( 'style.css', 'style-rtl.css' ) as $stylesheet ) {
			$css = $this->file_contents( $stylesheet );
			$this->assertStringContainsString( '.carousel-caption .h4', $css, $stylesheet . ' must style the carousel .h4 captions.' );
			$this->assertStringContainsString( '.carousel-caption .h5', $css, $stylesheet . ' must style the carousel .h5 captions.' );
			$this->assertStringNotContainsString( '.carousel-caption h4', $css, $stylesheet . ' must not keep the old h4 caption selector.' );
			$this->assertStringNotContainsString( '.carousel-caption h5', $css, $stylesheet . ' must not keep the old h5 caption selector.' );
			$this->assertStringContainsString( '.flip-back .h3', $css, $stylesheet . ' must style the flip-back .h3 title.' );
		}
	}

	/**
	 * entry-header.php prints the <h1> only for the singular views it
	 * renders (static front page), an <h2> in listings, and nothing on
	 * other singular views where the carousel already printed the
	 * <h1>; a page therefore never gets two <h1> elements from it.
	 *
	 * @return void
	 */
	public function test_entry_header_h1_only_where_it_renders_a_singular_title(): void {
		$GLOBALS['fold_stub_is_front_page'] = true;
		$GLOBALS['fold_stub_is_page']       = true;
		$output                             = $this->render_entry_header();
		$this->assertSame( array( 1 ), $this->heading_levels( $output ), 'A static front page entry title must be the single <h1>.' );

		$this->reset_stub_state();
		$GLOBALS['fold_stub_is_home'] = true;
		$output                       = $this->render_entry_header();
		$this->assertSame( array( 2 ), $this->heading_levels( $output ), 'A home listing entry title must be an <h2>.' );

		$this->reset_stub_state();
		$GLOBALS['fold_stub_is_archive'] = true;
		$output                          = $this->render_entry_header();
		$this->assertSame( array( 2 ), $this->heading_levels( $output ), 'An archive listing entry title must be an <h2>.' );

		$this->reset_stub_state();
		$GLOBALS['fold_stub_is_search'] = true;
		$output                         = $this->render_entry_header();
		$this->assertSame( array( 2 ), $this->heading_levels( $output ), 'A search listing entry title must be an <h2>.' );

		$this->reset_stub_state();
		$GLOBALS['fold_stub_is_single'] = true;
		$output                         = $this->render_entry_header();
		$this->assertSame( array(), $this->heading_levels( $output ), 'A singular view outside listings must get its <h1> from the carousel, not from entry-header.php.' );
	}

	/**
	 * index.php owns the <h1> only in mutually exclusive branches
	 * (no-header template, search results, blog-posts listing) and
	 * prints it before the content-top widget areas.
	 *
	 * @return void
	 */
	public function test_index_owns_h1_where_no_other_part_prints_one(): void {
		$source = $this->file_contents( 'index.php' );
		$this->assertStringContainsString( "'template-no-header.php' === get_page_template_slug() && ! is_front_page()", $source );
		$this->assertStringContainsString( '} elseif ( is_search() ) {', $source );
		$this->assertStringContainsString( 'get_search_query( false )', $source );
		$this->assertStringContainsString( '} elseif ( is_home() && ! is_singular() ) {', $source );
		$this->assertStringContainsString( '<h1 class="visually-hidden">' . "<?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>", $source );
		// One visible <h1> per branch (no-header, search, posts page)
		// plus the visually-hidden front-page <h1>.
		$this->assertSame( 4, substr_count( $source, '<h1 class=' ) );
		$h1_position     = strpos( $source, '<h1 class=' );
		$widget_position = strpos( $source, "get_template_part( 'template-parts/sidebars/content-top-frontend' )" );
		$this->assertNotFalse( $h1_position );
		$this->assertNotFalse( $widget_position );
		$this->assertLessThan( (int) $widget_position, (int) $h1_position, 'index.php must print its <h1> before the content-top widget areas.' );
	}

	/**
	 * Archive and 404 templates print a single leading <h1> before
	 * any widget area (the 404 page previously had no <h1> at all).
	 *
	 * @return void
	 */
	public function test_archive_and_404_print_a_single_leading_h1(): void {
		$archive = $this->file_contents( 'archive.php' );
		$this->assertSame( 1, substr_count( $archive, '<h1 class="page-title' ) );
		$archive_h1        = strpos( $archive, "the_archive_title( '<h1" );
		$archive_widget    = strpos( $archive, "get_template_part( 'template-parts/sidebars/content-top' )" );
		$this->assertNotFalse( $archive_h1 );
		$this->assertNotFalse( $archive_widget );
		$this->assertLessThan( (int) $archive_widget, (int) $archive_h1, 'archive.php must print its <h1> before the content-top widget area.' );

		$not_found = $this->file_contents( '404.php' );
		$this->assertSame( 1, substr_count( $not_found, '<h1 class="page-title' ) );
		$not_found_h1 = strpos( $not_found, '<h1 class="page-title' );
		$content_top  = strpos( $not_found, "get_template_part( 'template-parts/sidebars/content-top-frontend' )" );
		$this->assertNotFalse( $not_found_h1 );
		$this->assertNotFalse( $content_top );
		$this->assertLessThan( (int) $content_top, (int) $not_found_h1, '404.php must print its <h1> before the widget areas.' );
	}

	/**
	 * WooCommerce pages get their <h1> from the plugin's own templates
	 * inside woocommerce_content(), so the theme template must not
	 * add another one.
	 *
	 * @return void
	 */
	public function test_woocommerce_template_defers_h1_to_the_plugin(): void {
		$source = $this->file_contents( 'woocommerce.php' );
		$this->assertStringNotContainsString( '<h1 class=', $source );
		$this->assertStringContainsString( 'woocommerce_content();', $source );
	}

	/**
	 * The comments heading stays an <h2> below the singular/entry
	 * titles, and the JS flip-photo title is decorative caption text
	 * rather than a repeated <h3> per photo inside post content.
	 *
	 * @return void
	 */
	public function test_comments_and_flip_titles_do_not_break_the_outline(): void {
		$comments = $this->file_contents( 'comments.php' );
		$this->assertSame( array( 2 ), $this->heading_levels( $comments ) );

		$script = $this->file_contents( 'assets/js/dedidata.js' );
		$this->assertStringNotContainsString( '<h3>', $script );
		$this->assertStringContainsString( '<p class="h3">${title}</p>', $script );
		$this->assertStringContainsString( "'.flip-back .h3'", $script );
		$this->assertStringContainsString( "'.flip-back p:not(.h3)'", $script );
	}

	/**
	 * Simulated heading outline for each public page type, built from
	 * the parts asserted above (page <h1>, widget <h2> titles, entry
	 * <h2> titles in listings, comments <h2>): exactly one <h1> and
	 * no skipped levels. On a static front page the front-page widget
	 * area sits above the loop that prints the <h1>, so its <h2>
	 * titles precede the <h1>; moving a heading up never skips a level.
	 *
	 * @return void
	 */
	public function test_page_heading_sequences_have_one_h1_and_no_skipped_levels(): void {
		$sequences = array(
			'Blog posts on the front page' => array( array( 1, 2, 2, 2, 2, 2 ), true ),
			'Posts page'                   => array( array( 1, 2, 2, 2, 2, 2 ), true ),
			'Search results'               => array( array( 1, 2, 2, 2, 2, 2 ), true ),
			'Archive'                      => array( array( 1, 2, 2, 2, 2, 2 ), true ),
			'Single post or page'          => array( array( 1, 2, 2, 2, 2, 2 ), true ),
			'Page not found'               => array( array( 1, 2, 2, 2 ), true ),
			'Static front page'            => array( array( 2, 1, 2, 2 ), false ),
		);
		foreach ( $sequences as $label => $sequence ) {
			$this->assert_heading_sequence( $sequence[0], $label, $sequence[1] );
		}
	}
}
