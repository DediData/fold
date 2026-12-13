<?php
/**
 * Tests for image alt attributes in the theme templates.
 *
 * Every <img> tag printed by the theme must have an alt attribute,
 * the alt text must not be empty, and unrelated images must not
 * share the same alt text. The priority is the custom alt text of
 * the attachment, then the post (or attachment, category or site)
 * title, then an image-specific default description. This covers
 * entry-featured.php, every branch of header-carousel.php, the
 * wp_get_attachment_image_attributes filter behind
 * wp_get_attachment_image()/the_post_thumbnail(), and the comment
 * avatar printed by Walker_Bootstrap_Comment.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for image alt attributes.
 */
final class ImageAltTextTest extends FoldTestCase {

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
	 * Extracts the alt texts of the images in a markup fragment.
	 *
	 * @param string $html Markup to scan.
	 * @return array<int, string> Alt texts in document order.
	 */
	private function image_alt_texts( string $html ): array {
		$alts  = array();
		$count = preg_match_all( '/<img\b[^>]*\balt="([^"]*)"/', $html, $matches );
		if ( false !== $count && 0 < $count ) {
			foreach ( $matches[1] as $alt ) {
				$alts[] = (string) $alt;
			}
		}
		return $alts;
	}

	/**
	 * Asserts every image in a fragment has a non-empty alt text.
	 *
	 * @param string $html  Markup to scan.
	 * @param string $label Context label for failure messages.
	 * @return void
	 */
	private function assert_all_images_have_non_empty_alt( string $html, string $label ): void {
		$tag_count = preg_match_all( '/<img\b[^>]*>/s', $html );
		$alts      = $this->image_alt_texts( $html );
		$this->assertSame( $tag_count, count( $alts ), $label . ' must give every <img> an alt attribute.' );
		foreach ( $alts as $alt ) {
			$this->assertNotSame( '', trim( $alt ), $label . ' must not print an empty alt text.' );
		}
	}

	/**
	 * Renders entry-featured.php with the current stub state.
	 *
	 * @return string Rendered markup.
	 */
	private function render_entry_featured(): string {
		$part = $this->theme_root() . '/template-parts/part/entry-featured.php';
		return $this->capture_output(
			function () use ( $part ) {
				include $part;
			}
		);
	}

	/**
	 * Renders header-carousel.php with the current stub state.
	 *
	 * @return string Rendered markup.
	 */
	private function render_header_carousel(): string {
		$part = $this->theme_root() . '/template-parts/part/header-carousel.php';
		return $this->capture_output(
			function () use ( $part ) {
				include $part;
			}
		);
	}

	/**
	 * Configures the stubs entry-featured.php reads.
	 *
	 * @param string $custom_alt Custom attachment alt text.
	 * @param string $post_title Post title.
	 * @return void
	 */
	private function configure_featured_image( string $custom_alt, string $post_title ): void {
		$GLOBALS['fold_stub_has_post_thumbnail'] = true;
		$GLOBALS['fold_stub_post_thumbnail_id'] = 11;
		$GLOBALS['fold_stub_post_meta']         = array( '11:_wp_attachment_image_alt' => $custom_alt );
		$GLOBALS['fold_stub_the_title']         = $post_title;
	}

	/**
	 * get_image_alt_text() prefers the custom alt text, then the
	 * title, then the contextual fallback, and always returns a
	 * non-empty plain-text result.
	 *
	 * @return void
	 */
	public function test_get_image_alt_text_fallback_chain(): void {
		$this->assertSame( 'Custom alt', \Fold\Theme_Service::get_image_alt_text( array( '  Custom   alt  ', 'Post title' ), 'Fallback' ) );
		$this->assertSame( 'Post title', \Fold\Theme_Service::get_image_alt_text( array( '', '   ', 123, null, 'Post title' ), 'Fallback' ) );
		$this->assertSame( 'Fallback', \Fold\Theme_Service::get_image_alt_text( array( '', null ), 'Fallback' ) );
		$this->assertSame( 'Image', \Fold\Theme_Service::get_image_alt_text( array() ) );
		$this->assertSame( 'A & B', \Fold\Theme_Service::get_image_alt_text( array( '<b>A</b> &amp; B' ) ) );
	}

	/**
	 * custom_image_attributes() fills an empty alt text from the
	 * title, the site name for a custom logo, or a humanized file
	 * name, so different images get different alt texts.
	 *
	 * @return void
	 */
	public function test_custom_image_attributes_fills_image_specific_alt(): void {
		$fold = new \Fold\Fold();
		$this->assertSame(
			array( 'alt' => 'Gallery title', 'title' => 'Gallery title' ),
			$fold->custom_image_attributes( array( 'alt' => '', 'title' => 'Gallery title' ) )
		);
		$first = $fold->custom_image_attributes( array( 'alt' => '', 'src' => 'https://example.test/uploads/my-photo-300x200.jpg' ) );
		$this->assertSame( 'My photo', $first['alt'] );
		$second = $fold->custom_image_attributes( array( 'alt' => '', 'src' => 'https://example.test/uploads/other-image.png' ) );
		$this->assertSame( 'Other image', $second['alt'] );
		$this->assertNotSame( $first['alt'], $second['alt'] );
		$logo = $fold->custom_image_attributes( array( 'class' => 'custom-logo', 'src' => 'https://example.test/uploads/logo.png', 'alt' => '' ) );
		$this->assertSame( 'Fold Test Site', $logo['alt'] );
		$padded = $fold->custom_image_attributes( array( 'alt' => '  Padded alt  ' ) );
		$this->assertSame( array( 'alt' => 'Padded alt', 'title' => 'Padded alt' ), $padded );
	}

	/**
	 * entry-featured.php uses the custom alt text first, then the
	 * post title, then a site-specific featured image description.
	 *
	 * @return void
	 */
	public function test_entry_featured_alt_fallback_chain(): void {
		$this->configure_featured_image( 'Custom featured alt', 'Sample Post' );
		$html = $this->render_entry_featured();
		$this->assert_all_images_have_non_empty_alt( $html, 'The featured image' );
		$this->assertSame( array( 'Custom featured alt' ), $this->image_alt_texts( $html ) );

		$this->configure_featured_image( '   ', 'My Post' );
		$html = $this->render_entry_featured();
		$this->assert_all_images_have_non_empty_alt( $html, 'The featured image without custom alt text' );
		$this->assertSame( array( 'My Post' ), $this->image_alt_texts( $html ) );

		$this->configure_featured_image( '', '' );
		$html = $this->render_entry_featured();
		$this->assert_all_images_have_non_empty_alt( $html, 'The featured image without custom alt text or title' );
		$this->assertSame( array( 'Featured image for Fold Test Site' ), $this->image_alt_texts( $html ) );
	}

	/**
	 * Featured images of different posts must not share an alt text.
	 *
	 * @return void
	 */
	public function test_entry_featured_alts_differ_for_different_posts(): void {
		$this->configure_featured_image( '', 'First Post' );
		$first = $this->image_alt_texts( $this->render_entry_featured() );
		$this->configure_featured_image( '', 'Second Post' );
		$second = $this->image_alt_texts( $this->render_entry_featured() );
		$this->assertCount( 1, $first );
		$this->assertCount( 1, $second );
		$this->assertNotSame( $first[0], $second[0] );
	}

	/**
	 * Home/front carousel slides use each attachment's custom alt
	 * text, then its title, then a slide-specific default, so
	 * unrelated slides never share an alt text.
	 *
	 * @return void
	 */
	public function test_header_carousel_slide_alts(): void {
		$GLOBALS['fold_stub_is_home']                 = true;
		$GLOBALS['fold_stub_uploaded_header_images']  = array(
			array( 'attachment_id' => 101 ),
			array( 'attachment_id' => 102 ),
			array( 'attachment_id' => 103 ),
		);
		$GLOBALS['fold_stub_attachments_by_id']       = array(
			101 => array(
				'alt'         => 'First slide alt',
				'title'       => 'First title',
				'caption'     => 'First caption',
				'description' => 'First description',
			),
			102 => array(
				'alt'         => '',
				'title'       => 'Second title',
				'caption'     => 'Second caption',
				'description' => 'Second description',
			),
			103 => array(
				'alt'         => '',
				'title'       => '',
				'caption'     => '',
				'description' => '',
			),
		);
		$html = $this->render_header_carousel();
		$this->assert_all_images_have_non_empty_alt( $html, 'The header carousel slides' );
		$alts = $this->image_alt_texts( $html );
		$this->assertSame( array( 'First slide alt', 'Second title', 'Header slide 3 image' ), $alts );
		$this->assertSame( $alts, array_values( array_unique( $alts ) ) );
	}

	/**
	 * The home/front default header image gets the site name (or a
	 * home-specific default) as alt text even without a post title.
	 *
	 * @return void
	 */
	public function test_header_carousel_home_default_alt(): void {
		$GLOBALS['fold_stub_is_home']           = true;
		$GLOBALS['fold_stub_custom_header_url'] = 'https://example.test/custom-header.jpg';
		$GLOBALS['fold_stub_has_custom_header'] = false;
		$GLOBALS['fold_stub_the_title']         = '';
		$html                                   = $this->render_header_carousel();
		$this->assert_all_images_have_non_empty_alt( $html, 'The home header image' );
		$this->assertSame( array( 'Fold Test Site' ), $this->image_alt_texts( $html ) );

		$this->reset_stub_state();
		$GLOBALS['fold_stub_is_home']              = true;
		$GLOBALS['fold_stub_custom_header_url']    = 'https://example.test/custom-header.jpg';
		$GLOBALS['fold_stub_has_custom_header']    = false;
		$GLOBALS['fold_stub_the_title']            = '';
		$GLOBALS['fold_stub_blog_name']            = '';
		$GLOBALS['fold_stub_blog_description']     = '';
		$alts                                      = $this->image_alt_texts( $this->render_header_carousel() );
		$this->assertSame( array( 'Home page header image' ), $alts );
	}

	/**
	 * Category header images use the custom alt text, then the
	 * category name, then a category-specific default.
	 *
	 * @return void
	 */
	public function test_header_carousel_category_alt(): void {
		$configure = function ( string $custom_alt, string $category_name ) {
			$GLOBALS['fold_stub_is_category']       = true;
			$GLOBALS['fold_stub_queried_object_id'] = 7;
			$GLOBALS['fold_stub_term_meta']         = array( '7:category-image' => 21 );
			$GLOBALS['fold_stub_theme_mods']        = array( 'display_featured_in_header' => 'yes' );
			$GLOBALS['fold_stub_post_meta']         = array( '21:_wp_attachment_image_alt' => $custom_alt );
			$GLOBALS['fold_stub_the_title']         = '';
			$term                                   = new \stdClass();
			$term->name                             = $category_name;
			$GLOBALS['fold_stub_queried_object']    = '' !== $category_name ? $term : null;
		};

		$configure( 'Category custom alt', 'News' );
		$html = $this->render_header_carousel();
		$this->assert_all_images_have_non_empty_alt( $html, 'The category header image' );
		$this->assertSame( array( 'Category custom alt' ), $this->image_alt_texts( $html ) );

		$configure( '', 'News' );
		$this->assertSame( array( 'News' ), $this->image_alt_texts( $this->render_header_carousel() ) );

		$GLOBALS['fold_stub_archive_title'] = '';
		$configure( '', '' );
		$GLOBALS['fold_stub_archive_title'] = '';
		$this->assertSame( array( 'Category header image' ), $this->image_alt_texts( $this->render_header_carousel() ) );
	}

	/**
	 * A singular featured header image uses the custom alt text,
	 * then the post title, then a site-specific default.
	 *
	 * @return void
	 */
	public function test_header_carousel_singular_featured_alt(): void {
		$configure = function ( string $custom_alt, string $post_title ) {
			$GLOBALS['fold_stub_theme_mods']        = array( 'display_featured_in_header' => 'yes' );
			$GLOBALS['fold_stub_has_post_thumbnail'] = true;
			$GLOBALS['fold_stub_post_thumbnail_id']  = 11;
			$GLOBALS['fold_stub_post_meta']         = array( '11:_wp_attachment_image_alt' => $custom_alt );
			$GLOBALS['fold_stub_the_title']         = $post_title;
			$GLOBALS['fold_stub_is_singular']       = true;
		};

		$configure( 'Featured custom alt', 'A Post' );
		$html = $this->render_header_carousel();
		$this->assert_all_images_have_non_empty_alt( $html, 'The singular featured header image' );
		$this->assertSame( array( 'Featured custom alt' ), $this->image_alt_texts( $html ) );

		$configure( '', 'A Post' );
		$this->assertSame( array( 'A Post' ), $this->image_alt_texts( $this->render_header_carousel() ) );

		$configure( '', '' );
		$this->assertSame( array( 'Featured image for Fold Test Site' ), $this->image_alt_texts( $this->render_header_carousel() ) );
	}

	/**
	 * Post header images (the default header attachment or file)
	 * use the custom alt text, then the post title or site name,
	 * then a post-specific default.
	 *
	 * @return void
	 */
	public function test_header_carousel_post_header_default_alt(): void {
		$GLOBALS['fold_stub_attachment_url_to_postid'] = 31;
		$GLOBALS['fold_stub_post_meta']                = array( '31:_wp_attachment_image_alt' => 'Header custom alt' );
		$GLOBALS['fold_stub_the_title']                = 'A Post';
		$this->assertSame( array( 'Header custom alt' ), $this->image_alt_texts( $this->render_header_carousel() ) );

		$GLOBALS['fold_stub_post_meta'] = array( '31:_wp_attachment_image_alt' => '' );
		$this->assertSame( array( 'A Post' ), $this->image_alt_texts( $this->render_header_carousel() ) );

		$GLOBALS['fold_stub_the_title'] = '';
		$this->assertSame( array( 'Fold Test Site' ), $this->image_alt_texts( $this->render_header_carousel() ) );

		$GLOBALS['fold_stub_blog_name'] = '';
		$this->assertSame( array( 'Post header image' ), $this->image_alt_texts( $this->render_header_carousel() ) );

		$GLOBALS['fold_stub_attachment_url_to_postid'] = 0;
		$GLOBALS['fold_stub_the_title']                = 'Titled Post';
		$this->assertSame( array( 'Titled Post' ), $this->image_alt_texts( $this->render_header_carousel() ) );
	}

	/**
	 * Comment avatars use the comment author's name, so different
	 * commenters do not all share the generic alt text "avatar".
	 *
	 * @return void
	 */
	public function test_comment_avatar_alt_uses_comment_author(): void {
		$render_avatar = function ( string $author ) {
			$walker                       = new \Fold\Walker_Bootstrap_Comment();
			$comment                      = new \stdClass();
			$comment->comment_approved    = '1';
			$comment->comment_author      = $author;
			$args                         = array(
				'format'      => 'html5',
				'style'       => 'li',
				'avatar_size' => 32,
				'max_depth'   => 5,
			);
			$walker->has_children         = false;
			return $this->capture_output(
				function () use ( $walker, $comment, $args ) {
					$echo_output = '';
					$walker->start_el( $echo_output, $comment, 1, $args );
				}
			);
		};

		$jane_html = $render_avatar( 'Jane Commenter' );
		$this->assert_all_images_have_non_empty_alt( $jane_html, 'Jane Commenter\'s avatar' );
		$this->assertSame( array( 'Avatar of Jane Commenter' ), $this->image_alt_texts( $jane_html ) );

		$john_html = $render_avatar( 'John Smith' );
		$this->assertSame( array( 'Avatar of John Smith' ), $this->image_alt_texts( $john_html ) );
		$this->assertNotSame( $this->image_alt_texts( $jane_html ), $this->image_alt_texts( $john_html ) );

		$anonymous_html = $render_avatar( '' );
		$this->assertSame( array( 'Comment author avatar' ), $this->image_alt_texts( $anonymous_html ) );
	}

	/**
	 * Every direct <img> tag in the theme's own PHP files (outside
	 * vendor/, tests/ and assets/) carries an alt attribute that
	 * is not a hard-coded empty string, and the header carousel
	 * resolves its alt texts through get_image_alt_text() instead
	 * of printing the post title directly.
	 *
	 * @return void
	 */
	public function test_all_direct_img_tags_have_alt_attribute(): void {
		$root      = $this->theme_root();
		$iterator  = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ) );
		$tag_count = 0;
		foreach ( $iterator as $file ) {
			if ( ! $file instanceof \SplFileInfo || 'php' !== $file->getExtension() ) {
				continue;
			}
			$path = str_replace( '\\', '/', $file->getPathname() );
			if ( false !== strpos( $path, '/vendor/' ) || false !== strpos( $path, '/tests/' ) || false !== strpos( $path, '/assets/' ) || false !== strpos( $path, '/.git/' ) ) {
				continue;
			}
			$contents = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
			$source   = is_string( $contents ) ? $contents : '';
			$count  = preg_match_all( '/<img\s.*?\/>/s', $source, $matches );
			if ( false === $count || 0 === $count ) {
				continue;
			}
			$tag_count += $count;
			foreach ( $matches[0] as $tag ) {
				$this->assertStringContainsString( 'alt="', $tag, $path . ' must give every <img> an alt attribute: ' . $tag );
				$this->assertStringNotContainsString( 'alt=""', $tag, $path . ' must not print an empty alt attribute: ' . $tag );
			}
		}
		// entry-featured.php (1) and header-carousel.php (7).
		$this->assertGreaterThanOrEqual( 8, $tag_count );

		$carousel = $this->file_contents( 'template-parts/part/header-carousel.php' );
		$this->assertStringNotContainsString( 'alt="<?php the_title_attribute', $carousel );
		$this->assertGreaterThanOrEqual( 8, substr_count( $carousel, 'get_image_alt_text' ) );

		$walker = $this->file_contents( 'includes/Fold/Walker_Bootstrap_Comment.php' );
		$this->assertStringNotContainsString( "'', 'avatar',", $walker );
	}
}
