<?php
/**
 * Tests for the DediData\SEO_Audit helper.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for SEO_Audit.
 */
final class SEO_AuditTest extends FoldTestCase {

	/**
	 * The class exists, is final, exposes run() as a public static
	 * method and every returned issue has the documented shape.
	 *
	 * @return void
	 */
	public function test_class_shape_and_issue_shape(): void {
		$this->assertTrue( class_exists( 'DediData\\SEO_Audit' ) );
		$reflection = new \ReflectionClass( 'DediData\\SEO_Audit' );
		$this->assertTrue( $reflection->isFinal() );
		$this->assertSame( 'SEO_Audit.php', basename( (string) $reflection->getFileName() ) );
		$this->assertSame( 'DediData', basename( dirname( (string) $reflection->getFileName() ) ) );

		$run = $reflection->getMethod( 'run' );
		$this->assertTrue( $run->isPublic() );
		$this->assertTrue( $run->isStatic() );

		$GLOBALS['fold_stub_blog_name'] = '';
		foreach ( \DediData\SEO_Audit::run() as $issue ) {
			$this->assertSame( array( 'type', 'code', 'severity', 'message', 'context' ), array_keys( $issue ) );
			$this->assertContains( $issue['type'], array( 'meta', 'canonical', 'heading', 'image' ) );
			$this->assertContains( $issue['severity'], array( 'error', 'warning' ) );
			$this->assertNotSame( '', $issue['code'] );
			$this->assertNotSame( '', $issue['message'] );
			$this->assertIsArray( $issue['context'] );
		}
	}

	/**
	 * Theme_Autoloader must resolve DediData\SEO_Audit to
	 * includes/DediData/SEO_Audit.php, and run() must return an array
	 * of issues with no WordPress loaded (verified in a subprocess).
	 *
	 * @return void
	 */
	public function test_autoloaded_by_theme_autoloader_without_wordpress(): void {
		$probe = $this->theme_root() . '/tests-seo-audit-probe.php';
		$code  = <<<'PHP'
<?php
require __DIR__ . '/includes/DediData/Theme_Autoloader.php';
new \DediData\Theme_Autoloader( array( 'DediData' ) );
echo 'Exists:' . ( class_exists( 'DediData\SEO_Audit' ) ? 'yes' : 'no' ) . "\n";
$reflection = new ReflectionClass( 'DediData\SEO_Audit' );
echo 'File:' . basename( $reflection->getFileName() ) . "\n";
echo 'Dir:' . basename( dirname( $reflection->getFileName() ) ) . "\n";
echo 'ParentDir:' . basename( dirname( dirname( $reflection->getFileName() ) ) ) . "\n";
$issues = \DediData\SEO_Audit::run();
echo 'RunIsArray:' . ( is_array( $issues ) ? 'yes' : 'no' ) . "\n";
echo 'IssueCount:' . count( $issues ) . "\n";
echo 'AuditIsArray:' . ( is_array( \DediData\SEO_Audit::audit_html( '<p>x</p>' ) ) ? 'yes' : 'no' ) . "\n";
PHP;
		file_put_contents( $probe, $code ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Standalone test probe script.
		try {
			list( $exit, $output ) = $this->run_php_file( $probe );
			$this->assertSame( 0, $exit, 'Probe script output: ' . $output );
			$this->assertStringContainsString( 'Exists:yes', $output );
			$this->assertStringContainsString( 'File:SEO_Audit.php', $output );
			$this->assertStringContainsString( 'Dir:DediData', $output );
			$this->assertStringContainsString( 'RunIsArray:yes', $output );
			$this->assertStringContainsString( 'IssueCount:3', $output );
			$this->assertStringContainsString( 'AuditIsArray:yes', $output );
		} finally {
			if ( file_exists( $probe ) ) {
				unlink( $probe ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Standalone test probe cleanup.
			}
		}
	}

	/**
	 * run() in the admin area audits the site context and returns the
	 * missing title and meta description when the site name (and, via
	 * the get_bloginfo stub, the tagline) is empty.
	 *
	 * @return void
	 */
	public function test_run_in_admin_area_returns_site_issues(): void {
		$GLOBALS['fold_stub_is_admin']   = true;
		$GLOBALS['fold_stub_blog_name']  = '';
		$issues                          = \DediData\SEO_Audit::run();
		$this->assertIsArray( $issues );
		$codes = $this->issue_codes( $issues );
		$this->assertContains( 'missing_title', $codes );
		$this->assertContains( 'missing_meta_description', $codes );
		$this->assertNotContains( 'missing_canonical', $codes );
	}

	/**
	 * run() without markup outside the admin area returns an empty
	 * array, while an explicit HTML string is still audited.
	 *
	 * @return void
	 */
	public function test_run_outside_admin_area_needs_explicit_html(): void {
		$GLOBALS['fold_stub_is_admin'] = false;
		$this->assertSame( array(), \DediData\SEO_Audit::run() );
		$this->assertSame( array(), \DediData\SEO_Audit::run( $this->clean_html() ) );
		$codes = $this->issue_codes( \DediData\SEO_Audit::run( '<p>No markup</p>' ) );
		$this->assertContains( 'missing_title', $codes );
		$this->assertContains( 'missing_canonical', $codes );
	}

	/**
	 * run() against the queried post checks its title, meta
	 * description, canonical URL and the headings and images in its
	 * content.
	 *
	 * @return void
	 */
	public function test_run_audits_queried_post(): void {
		$post                    = new \stdClass();
		$post->ID                = 42;
		$post->post_type         = 'post';
		$post->post_title        = 'A Sample Post';
		$post->post_excerpt      = '';
		$post->post_content      = '<h2>Repeat</h2><p>Text.</p><h2>repeat</h2><p><img src="https://example.test/x.jpg"></p>';
		$GLOBALS['fold_stub_queried_object'] = $post;

		$codes = $this->issue_codes( \DediData\SEO_Audit::run() );
		$this->assertContains( 'missing_meta_description', $codes );
		$this->assertContains( 'duplicate_heading', $codes );
		$this->assertContains( 'missing_image_alt', $codes );
		$this->assertNotContains( 'missing_title', $codes );
		$this->assertNotContains( 'missing_canonical', $codes );
		// A content fragment is not expected to carry its own <h1>; the
		// template renders the post title as the <h1>.
		$this->assertNotContains( 'missing_h1', $codes );
	}

	/**
	 * A post excerpt counts as its meta description, so no
	 * missing-meta-description issue is reported.
	 *
	 * @return void
	 */
	public function test_run_post_excerpt_counts_as_meta_description(): void {
		$post                    = new \stdClass();
		$post->ID                = 43;
		$post->post_type         = 'post';
		$post->post_title        = 'Another Post';
		$post->post_excerpt      = 'A short summary used as the meta description for this post.';
		$post->post_content      = '<p>Body text.</p>';
		$GLOBALS['fold_stub_queried_object'] = $post;

		$this->assertNotContains( 'missing_meta_description', $this->issue_codes( \DediData\SEO_Audit::run() ) );
	}

	/**
	 * Optional context overrides replace the values read from
	 * WordPress.
	 *
	 * @return void
	 */
	public function test_run_context_overrides(): void {
		$GLOBALS['fold_stub_blog_name'] = '';
		$issues                         = \DediData\SEO_Audit::run(
			null,
			array(
				'title'            => 'Override Title',
				'meta_description' => 'Override description text long enough to be present here.',
				'canonical_url'    => 'https://example.test/override',
			)
		);
		$this->assertSame( array(), $issues );
	}

	/**
	 * A complete document with a title, meta description, viewport,
	 * canonical link, a single <h1>, unique headings and alt text has
	 * no issues.
	 *
	 * @return void
	 */
	public function test_audit_html_clean_document_has_no_issues(): void {
		$this->assertSame( array(), \DediData\SEO_Audit::audit_html( $this->clean_html(), 'https://example.test/clean-page' ) );
	}

	/**
	 * A bare document misses its title, meta description, viewport
	 * and canonical link.
	 *
	 * @return void
	 */
	public function test_audit_html_flags_missing_meta_and_canonical(): void {
		$codes = $this->issue_codes( \DediData\SEO_Audit::audit_html( '<!DOCTYPE html><html><head></head><body><h1>Only Heading</h1></body></html>' ) );
		$this->assertContains( 'missing_title', $codes );
		$this->assertContains( 'missing_meta_description', $codes );
		$this->assertContains( 'missing_meta_viewport', $codes );
		$this->assertContains( 'missing_canonical', $codes );
		$this->assertNotContains( 'missing_h1', $codes );
	}

	/**
	 * An empty <title>, a duplicated canonical link, a mismatched
	 * canonical URL and a relative canonical URL are each flagged.
	 *
	 * @return void
	 */
	public function test_audit_html_flags_title_and_canonical_problems(): void {
		$empty_title = str_replace( '<title>Clean Page</title>', '<title>   </title>', $this->clean_html() );
		$this->assertContains( 'missing_title', $this->issue_codes( \DediData\SEO_Audit::audit_html( $empty_title ) ) );

		$duplicated = str_replace(
			'<link rel="canonical" href="https://example.test/clean-page">',
			'<link rel="canonical" href="https://example.test/clean-page"><link rel="canonical" href="https://example.test/clean-page">',
			$this->clean_html()
		);
		$this->assertContains( 'duplicate_canonical', $this->issue_codes( \DediData\SEO_Audit::audit_html( $duplicated ) ) );

		$mismatched = \DediData\SEO_Audit::audit_html( $this->clean_html(), 'https://example.test/other-page' );
		$this->assertContains( 'canonical_mismatch', $this->issue_codes( $mismatched ) );
		foreach ( $mismatched as $issue ) {
			if ( 'canonical_mismatch' === $issue['code'] ) {
				$this->assertSame( 'https://example.test/clean-page', $issue['context']['href'] );
				$this->assertSame( 'https://example.test/other-page', $issue['context']['expected'] );
			}
		}

		$relative = str_replace(
			'<link rel="canonical" href="https://example.test/clean-page">',
			'<link rel="canonical" href="/clean-page">',
			$this->clean_html()
		);
		$this->assertContains( 'canonical_not_absolute', $this->issue_codes( \DediData\SEO_Audit::audit_html( $relative ) ) );
	}

	/**
	 * Meta description length outside the 50-160 character range is
	 * flagged, and a second meta description is a duplicate.
	 *
	 * @return void
	 */
	public function test_audit_html_flags_meta_description_problems(): void {
		$short = str_replace(
			'A sufficiently long meta description for the clean page audit test.',
			'Too short.',
			$this->clean_html()
		);
		$this->assertContains( 'meta_description_too_short', $this->issue_codes( \DediData\SEO_Audit::audit_html( $short ) ) );

		$long = str_replace(
			'A sufficiently long meta description for the clean page audit test.',
			str_repeat( 'word ', 40 ),
			$this->clean_html()
		);
		$this->assertContains( 'meta_description_too_long', $this->issue_codes( \DediData\SEO_Audit::audit_html( $long ) ) );

		$duplicated = str_replace(
			'<meta name="description" content="A sufficiently long meta description for the clean page audit test.">',
			'<meta name="description" content="A sufficiently long meta description for the clean page audit test."><meta name="description" content="A second description that is also long enough to count.">',
			$this->clean_html()
		);
		$this->assertContains( 'duplicate_meta_description', $this->issue_codes( \DediData\SEO_Audit::audit_html( $duplicated ) ) );

		$no_viewport = str_replace( '<meta name="viewport" content="width=device-width, initial-scale=1">', '', $this->clean_html() );
		$this->assertContains( 'missing_meta_viewport', $this->issue_codes( \DediData\SEO_Audit::audit_html( $no_viewport ) ) );
	}

	/**
	 * Multiple <h1> elements, duplicated heading text (ignoring case
	 * and whitespace) and empty headings are flagged with detail.
	 *
	 * @return void
	 */
	public function test_audit_html_flags_heading_problems(): void {
		$html   = '<html><head><title>T</title></head><body>'
			. '<h1>News</h1><h2>news</h2><h1>  News </h1><h3></h3><h2>Unique</h2>'
			. '</body></html>';
		$issues = \DediData\SEO_Audit::audit_html( $html );
		$codes  = $this->issue_codes( $issues );
		$this->assertContains( 'multiple_h1', $codes );
		$this->assertContains( 'duplicate_heading', $codes );
		$this->assertContains( 'empty_heading', $codes );
		foreach ( $issues as $issue ) {
			if ( 'duplicate_heading' === $issue['code'] ) {
				$this->assertSame( 'News', $issue['context']['heading'] );
				$this->assertSame( array( 1, 2 ), $issue['context']['levels'] );
				$this->assertSame( 3, $issue['context']['count'] );
			}
		}
	}

	/**
	 * Images without an alt attribute and with an empty (but not
	 * decorative) alt attribute are flagged; descriptive and
	 * decorative images are not.
	 *
	 * @return void
	 */
	public function test_audit_html_flags_image_alt_problems(): void {
		$html = '<html><body><h1>Images</h1>'
			. '<img src="https://example.test/a.jpg">'
			. '<img src="https://example.test/b.jpg" alt="">'
			. '<img src="https://example.test/c.jpg" alt="" aria-hidden="true">'
			. '<img src="https://example.test/d.jpg" alt="A descriptive caption">'
			. "<img src='https://example.test/e.jpg' alt='Single quoted alt'>"
			. '</body></html>';
		$issues = \DediData\SEO_Audit::audit_html( $html );
		$image_codes = array();
		foreach ( $issues as $issue ) {
			if ( 'image' === $issue['type'] ) {
				$image_codes[] = $issue['code'];
				if ( 'missing_image_alt' === $issue['code'] ) {
					$this->assertSame( 'https://example.test/a.jpg', $issue['context']['src'] );
				}
			}
		}
		$this->assertSame( array( 'missing_image_alt', 'empty_image_alt' ), $image_codes );
	}

	/**
	 * register_admin_page() hooks admin_menu and registers the Tools
	 * page with the manage_options capability.
	 *
	 * @return void
	 */
	public function test_register_admin_page_adds_tools_page(): void {
		$offset = $this->hook_count();
		\DediData\SEO_Audit::register_admin_page();
		$this->assertContains( 'admin_menu', $this->hook_tags_since( $offset ) );

		$callbacks = $this->hook_callbacks( 'admin_menu' );
		$this->assertNotSame( array(), $callbacks );
		$callback = end( $callbacks );
		$callback();

		$this->assertCount( 1, $GLOBALS['fold_stub_menu_pages'] );
		$page = $GLOBALS['fold_stub_menu_pages'][0];
		$this->assertSame( 'fold-seo-audit', $page['menu_slug'] );
		$this->assertSame( 'manage_options', $page['capability'] );
		$this->assertSame( array( 'DediData\\SEO_Audit', 'render_admin_page' ), $page['callback'] );
	}

	/**
	 * The admin page lists the issues for users with the capability
	 * and refuses users without it.
	 *
	 * @return void
	 */
	public function test_render_admin_page_lists_issues_and_checks_capability(): void {
		$GLOBALS['fold_stub_blog_name']       = '';
		$GLOBALS['fold_stub_current_user_can'] = true;
		$output = $this->capture_output( static function () {
			\DediData\SEO_Audit::render_admin_page();
		} );
		$this->assertStringContainsString( 'SEO Audit', $output );
		$this->assertStringContainsString( 'missing_title', $output );
		$this->assertStringContainsString( 'missing_meta_description', $output );
		$this->assertStringContainsString( '<table', $output );

		$GLOBALS['fold_stub_current_user_can'] = false;
		$denied = $this->capture_output( static function () {
			\DediData\SEO_Audit::render_admin_page();
		} );
		$this->assertStringContainsString( 'do not have permission', $denied );
		$this->assertStringNotContainsString( '<table', $denied );
	}

	/**
	 * log_issues() writes one JSON line to the error log and stays
	 * silent (and does not fail) for an empty issue list.
	 *
	 * @return void
	 */
	public function test_log_issues_writes_debug_log_line(): void {
		$log_file  = $this->theme_root() . '/tests-seo-audit-log.txt';
		$previous  = ini_get( 'error_log' );
		ini_set( 'error_log', $log_file );
		try {
			\DediData\SEO_Audit::log_issues(
				array(
					array(
						'type'     => 'meta',
						'code'     => 'missing_title',
						'severity' => 'error',
						'message'  => 'The site has no title.',
						'context'  => array(),
					),
				)
			);
			\DediData\SEO_Audit::log_issues( array() );
		} finally {
			ini_set( 'error_log', false === $previous ? '' : (string) $previous );
		}
		$this->assertFileExists( $log_file );
		$contents = (string) file_get_contents( $log_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		unlink( $log_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Standalone test cleanup.
		$this->assertStringContainsString( '[Fold SEO Audit]', $contents );
		$this->assertStringContainsString( 'missing_title', $contents );
	}

	/**
	 * Returns a complete, issue-free HTML document.
	 *
	 * @return string HTML markup.
	 */
	private function clean_html(): string {
		return '<!DOCTYPE html><html><head>'
			. '<title>Clean Page</title>'
			. '<meta name="description" content="A sufficiently long meta description for the clean page audit test.">'
			. '<meta name="viewport" content="width=device-width, initial-scale=1">'
			. '<link rel="canonical" href="https://example.test/clean-page">'
			. '</head><body>'
			. '<h1>Clean Heading</h1><h2>Section One</h2>'
			. '<p><img src="https://example.test/photo.jpg" alt="A descriptive caption"></p>'
			. '</body></html>';
	}

	/**
	 * Returns the codes of a list of issues.
	 *
	 * @param array<int, array> $issues Issues as returned by SEO_Audit.
	 * @return array<int, string> Issue codes.
	 */
	private function issue_codes( array $issues ): array {
		$codes = array();
		foreach ( $issues as $issue ) {
			$codes[] = $issue['code'];
		}
		return $codes;
	}
}
