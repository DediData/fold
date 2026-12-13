<?php
/**
 * SEO Audit Helper
 *
 * @package DediData
 */

namespace DediData;

/**
 * Class SEO_Audit
 *
 * Small admin-facing helper that collects common SEO problems: missing
 * meta tags (title, description, viewport), a missing, duplicated or
 * mismatched canonical link, missing, multiple or duplicated headings
 * and images without an alt attribute.
 *
 * The audit can run against a rendered HTML string with
 * SEO_Audit::audit_html(), or against the current WordPress context
 * (the queried post, or the site settings when there is no queried
 * post) with SEO_Audit::run(). Findings are returned as a list of
 * issues, and can be presented on the Tools > Fold SEO Audit admin
 * page (see SEO_Audit::register_admin_page() and
 * SEO_Audit::render_admin_page()) or written to the debug log with
 * SEO_Audit::log_issues().
 *
 * Every issue is an associative array with the keys `type` (one of
 * `meta`, `canonical`, `heading` or `image`), `code` (a stable,
 * machine-readable identifier such as `missing_meta_description`),
 * `severity` (`error` or `warning`), `message` (a short human-readable
 * description) and `context` (extra detail such as the offending URL
 * or heading text).
 */
final class SEO_Audit {

	/**
	 * Utility class; not meant to be instantiated.
	 */
	private function __construct() {
	}

	/**
	 * Runs the SEO audit and returns the list of issues found.
	 *
	 * Without arguments the audit runs against the current WordPress
	 * context (the queried post when there is one, otherwise the site
	 * title, tagline and home URL) and only runs in the admin area:
	 * outside the admin area it returns an empty array. When an HTML
	 * string is given, that markup is audited instead (see
	 * audit_html()), in or out of the admin area.
	 *
	 * @param string|null $html    Optional HTML markup to audit.
	 * @param array       $context Optional overrides: `title`,
	 *                             `meta_description` and
	 *                             `canonical_url`.
	 * @return array<int, array> List of issues, each with `type`,
	 *                           `code`, `severity`, `message` and
	 *                           `context` keys.
	 */
	public static function run( $html = null, array $context = array() ): array {
		if ( null !== $html ) {
			$html_markup = is_string( $html ) ? $html : ( is_scalar( $html ) ? (string) $html : '' );
			$expected    = isset( $context['canonical_url'] ) && is_string( $context['canonical_url'] ) ? $context['canonical_url'] : '';
			return self::audit_html( $html_markup, $expected );
		}
		if ( function_exists( 'is_admin' ) && ! is_admin() ) {
			return array();
		}
		$post = self::queried_post();
		if ( null !== $post ) {
			return self::audit_post_context( $post, $context );
		}
		return self::audit_site_context( $context );
	}

	/**
	 * Audits a rendered HTML document or fragment.
	 *
	 * @param string $html                  HTML markup to audit.
	 * @param string $expected_canonical_url Expected canonical URL to
	 *                                       compare the canonical link
	 *                                       against (empty to skip the
	 *                                       comparison).
	 * @return array<int, array> List of issues.
	 */
	public static function audit_html( string $html, string $expected_canonical_url = '' ): array {
		return array_merge(
			self::audit_title( $html ),
			self::audit_meta_tags( $html ),
			self::audit_canonical( $html, $expected_canonical_url ),
			self::audit_headings( $html ),
			self::audit_images( $html )
		);
	}

	/**
	 * Registers the Tools > Fold SEO Audit admin page.
	 *
	 * Does nothing when the WordPress menu functions are unavailable.
	 *
	 * @return void
	 */
	public static function register_admin_page(): void {
		if ( ! function_exists( 'add_action' ) || ! function_exists( 'add_management_page' ) ) {
			return;
		}
		$callback = array( self::class, 'render_admin_page' );
		add_action(
			'admin_menu',
			static function () use ( $callback ) {
				add_management_page(
					function_exists( '__' ) ? __( 'Fold SEO Audit', 'fold' ) : 'Fold SEO Audit',
					function_exists( '__' ) ? __( 'SEO Audit', 'fold' ) : 'SEO Audit',
					'manage_options',
					'fold-seo-audit',
					$callback
				);
			}
		);
	}

	/**
	 * Renders the SEO Audit admin page: the issues found by run(),
	 * listed in a table. Requires the manage_options capability.
	 *
	 * @return void
	 */
	public static function render_admin_page(): void {
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
			$message = function_exists( 'esc_html__' ) ? esc_html__( 'You do not have permission to view the SEO audit.', 'fold' ) : 'You do not have permission to view the SEO audit.';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The message above is escaped or a plain literal.
			echo '<div class="notice notice-error"><p>' . $message . '</p></div>';
			return;
		}
		$issues  = self::run();
		$output  = '<div class="wrap">';
		$output .= '<h1>' . ( function_exists( 'esc_html__' ) ? esc_html__( 'SEO Audit', 'fold' ) : 'SEO Audit' ) . '</h1>';
		if ( array() === $issues ) {
			$output .= '<p>' . ( function_exists( 'esc_html__' ) ? esc_html__( 'No SEO issues found.', 'fold' ) : 'No SEO issues found.' ) . '</p>';
		} else {
			$output .= '<table class="widefat striped"><thead><tr>';
			$output .= '<th scope="col">' . ( function_exists( 'esc_html__' ) ? esc_html__( 'Severity', 'fold' ) : 'Severity' ) . '</th>';
			$output .= '<th scope="col">' . ( function_exists( 'esc_html__' ) ? esc_html__( 'Code', 'fold' ) : 'Code' ) . '</th>';
			$output .= '<th scope="col">' . ( function_exists( 'esc_html__' ) ? esc_html__( 'Issue', 'fold' ) : 'Issue' ) . '</th>';
			$output .= '<th scope="col">' . ( function_exists( 'esc_html__' ) ? esc_html__( 'Detail', 'fold' ) : 'Detail' ) . '</th>';
			$output .= '</tr></thead><tbody>';
			foreach ( $issues as $issue ) {
				$output .= '<tr><td>' . self::esc_text( $issue['severity'] ) . '</td>';
				$output .= '<td>' . self::esc_text( $issue['code'] ) . '</td>';
				$output .= '<td>' . self::esc_text( $issue['message'] ) . '</td>';
				$output .= '<td>' . self::esc_text( self::encode_context( $issue['context'] ) ) . '</td></tr>';
			}
			$output .= '</tbody></table>';
		}
		$output .= '</div>';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every interpolated value above passes through esc_text() or esc_html__().
		echo $output;
	}

	/**
	 * Writes a list of issues to the PHP debug log, one JSON line per
	 * call, for use with WP_DEBUG_LOG.
	 *
	 * @param array<int, array> $issues Issues as returned by run().
	 * @return void
	 */
	public static function log_issues( array $issues ): void {
		if ( array() === $issues ) {
			return;
		}
		$encoded = function_exists( 'wp_json_encode' ) ? wp_json_encode( $issues ) : json_encode( $issues );
		$line    = is_string( $encoded ) && '' !== $encoded ? $encoded : '[]';
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-log output is the purpose of this helper; it is only called explicitly, never on every request.
		error_log( '[Fold SEO Audit] ' . $line );
	}

	/**
	 * Builds one issue array.
	 *
	 * @param string               $type     Issue category (`meta`, `canonical`, `heading` or `image`).
	 * @param string               $code     Stable machine-readable issue code.
	 * @param string               $severity `error` or `warning`.
	 * @param string               $message  Short human-readable description.
	 * @param array<string, mixed> $context  Extra detail about the issue.
	 * @return array<string, mixed> The issue.
	 */
	private static function make_issue( string $type, string $code, string $severity, string $message, array $context = array() ): array {
		return array(
			'type'     => $type,
			'code'     => $code,
			'severity' => $severity,
			'message'  => $message,
			'context'  => $context,
		);
	}

	/**
	 * Returns the queried object when it looks like a post.
	 *
	 * @return object|null The queried post, or null when there is none
	 *                     or WordPress is not available.
	 */
	private static function queried_post(): ?object {
		if ( ! function_exists( 'get_queried_object' ) ) {
			return null;
		}
		$post = get_queried_object();
		if ( ! is_object( $post ) ) {
			return null;
		}
		if ( ! isset( $post->post_type ) && ! isset( $post->post_title ) && ! isset( $post->post_content ) ) {
			return null;
		}
		return $post;
	}

	/**
	 * Audits the current post: its title, meta description, canonical
	 * URL and the headings and images in its content.
	 *
	 * @param object $post    The post to audit.
	 * @param array  $context Overrides, see run().
	 * @return array<int, array> List of issues.
	 */
	private static function audit_post_context( object $post, array $context ): array {
		$issues  = array();
		$post_id = isset( $post->ID ) && is_scalar( $post->ID ) ? (int) $post->ID : 0;

		if ( isset( $context['title'] ) && is_string( $context['title'] ) ) {
			$title = $context['title'];
		} elseif ( isset( $post->post_title ) && is_scalar( $post->post_title ) ) {
			$title = (string) $post->post_title;
		} elseif ( function_exists( 'get_the_title' ) ) {
			$title = (string) get_the_title( $post );
		} else {
			$title = '';
		}
		if ( '' === trim( $title ) ) {
			$issues[] = self::make_issue( 'meta', 'missing_title', 'error', 'The post has no title.', array( 'post_id' => $post_id ) );
		}

		if ( isset( $context['meta_description'] ) && is_string( $context['meta_description'] ) ) {
			$description = $context['meta_description'];
		} elseif ( isset( $post->post_excerpt ) && is_string( $post->post_excerpt ) && '' !== trim( $post->post_excerpt ) ) {
			$description = $post->post_excerpt;
		} else {
			$description = self::meta_description_for_post( $post_id );
		}
		if ( '' === trim( $description ) ) {
			$issues[] = self::make_issue( 'meta', 'missing_meta_description', 'warning', 'The post has no meta description.', array( 'post_id' => $post_id ) );
		}

		if ( isset( $context['canonical_url'] ) && is_string( $context['canonical_url'] ) ) {
			$canonical = $context['canonical_url'];
		} elseif ( function_exists( 'get_permalink' ) ) {
			$permalink = get_permalink( $post_id > 0 ? $post_id : $post );
			$canonical = is_string( $permalink ) ? $permalink : '';
		} else {
			$canonical = '';
		}
		if ( '' === trim( $canonical ) ) {
			$issues[] = self::make_issue( 'canonical', 'missing_canonical', 'warning', 'The post has no canonical URL.', array( 'post_id' => $post_id ) );
		}

		if ( isset( $post->post_content ) && is_string( $post->post_content ) && '' !== trim( $post->post_content ) ) {
			$issues = array_merge( $issues, self::audit_headings( $post->post_content, true ), self::audit_images( $post->post_content ) );
		}
		return $issues;
	}

	/**
	 * Audits the site settings: the site title (used as the page
	 * title), the tagline (used as the meta description) and the home
	 * URL (used as the canonical URL).
	 *
	 * @param array $context Overrides, see run().
	 * @return array<int, array> List of issues.
	 */
	private static function audit_site_context( array $context ): array {
		$issues = array();

		if ( isset( $context['title'] ) && is_string( $context['title'] ) ) {
			$title = $context['title'];
		} elseif ( function_exists( 'get_bloginfo' ) ) {
			$title = (string) get_bloginfo( 'name' );
		} else {
			$title = '';
		}
		if ( '' === trim( $title ) ) {
			$issues[] = self::make_issue( 'meta', 'missing_title', 'error', 'The site has no title.' );
		}

		if ( isset( $context['meta_description'] ) && is_string( $context['meta_description'] ) ) {
			$description = $context['meta_description'];
		} elseif ( function_exists( 'get_bloginfo' ) ) {
			$description = (string) get_bloginfo( 'description' );
		} else {
			$description = '';
		}
		if ( '' === trim( $description ) ) {
			$issues[] = self::make_issue( 'meta', 'missing_meta_description', 'warning', 'The site has no meta description (tagline).' );
		}

		if ( isset( $context['canonical_url'] ) && is_string( $context['canonical_url'] ) ) {
			$canonical = $context['canonical_url'];
		} elseif ( function_exists( 'home_url' ) ) {
			$canonical = (string) home_url( '/' );
		} else {
			$canonical = '';
		}
		if ( '' === trim( $canonical ) ) {
			$issues[] = self::make_issue( 'canonical', 'missing_canonical', 'warning', 'The site has no canonical URL.' );
		}
		return $issues;
	}

	/**
	 * Returns the SEO meta description stored for a post, checking the
	 * meta keys used by common SEO plugins and this theme. Returns an
	 * empty string when no description is stored or WordPress post
	 * meta is unavailable.
	 *
	 * @param int $post_id Post ID.
	 * @return string The meta description, or empty.
	 */
	private static function meta_description_for_post( int $post_id ): string {
		if ( $post_id <= 0 || ! function_exists( 'get_post_meta' ) ) {
			return '';
		}
		$keys = array( '_yoast_wpseo_metadesc', 'rank_math_description', '_seo_description', '_fold_seo_description', 'meta_description' );
		foreach ( $keys as $key ) {
			$value = get_post_meta( $post_id, $key, true );
			if ( is_string( $value ) && '' !== trim( $value ) ) {
				return $value;
			}
			if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
				return (string) $value;
			}
		}
		return '';
	}

	/**
	 * Checks the <title> element of a document.
	 *
	 * @param string $html HTML markup.
	 * @return array<int, array> List of issues.
	 */
	private static function audit_title( string $html ): array {
		$issues = array();
		$titles = array();
		if ( false !== preg_match_all( '/<title[^>]*>(.*?)<\/title\s*>/is', $html, $matches ) ) {
			$titles = $matches[1];
		}
		if ( 0 === count( $titles ) ) {
			$issues[] = self::make_issue( 'meta', 'missing_title', 'error', 'The page has no <title> element.' );
			return $issues;
		}
		if ( '' === trim( self::normalize_text( $titles[0] ) ) ) {
			$issues[] = self::make_issue( 'meta', 'missing_title', 'error', 'The page <title> element is empty.' );
		}
		if ( count( $titles ) > 1 ) {
			$issues[] = self::make_issue( 'meta', 'duplicate_title', 'warning', 'The page has more than one <title> element.', array( 'count' => count( $titles ) ) );
		}
		return $issues;
	}

	/**
	 * Checks the description and viewport meta tags of a document.
	 *
	 * @param string $html HTML markup.
	 * @return array<int, array> List of issues.
	 */
	private static function audit_meta_tags( string $html ): array {
		$issues       = array();
		$descriptions = array();
		$viewports    = 0;
		if ( false !== preg_match_all( '/<meta\b[^>]*>/is', $html, $matches ) ) {
			foreach ( $matches[0] as $tag ) {
				$name    = self::get_attribute( $tag, 'name' );
				$content = self::get_attribute( $tag, 'content' );
				if ( null === $name ) {
					continue;
				}
				$name = strtolower( trim( $name ) );
				if ( 'description' === $name ) {
					$descriptions[] = null === $content ? '' : $content;
				} elseif ( 'viewport' === $name && null !== $content && '' !== trim( $content ) ) {
					++$viewports;
				}
			}
		}

		$non_empty = array();
		foreach ( $descriptions as $description ) {
			if ( '' !== trim( $description ) ) {
				$non_empty[] = $description;
			}
		}
		if ( 0 === count( $non_empty ) ) {
			$issues[] = self::make_issue( 'meta', 'missing_meta_description', 'warning', 'The page has no meta description.' );
		} else {
			$length = self::text_length( trim( $non_empty[0] ) );
			if ( $length < 50 ) {
				$issues[] = self::make_issue( 'meta', 'meta_description_too_short', 'warning', 'The meta description is shorter than 50 characters.', array( 'length' => $length ) );
			} elseif ( $length > 160 ) {
				$issues[] = self::make_issue( 'meta', 'meta_description_too_long', 'warning', 'The meta description is longer than 160 characters.', array( 'length' => $length ) );
			}
		}
		if ( count( $descriptions ) > 1 ) {
			$issues[] = self::make_issue( 'meta', 'duplicate_meta_description', 'warning', 'The page has more than one meta description.', array( 'count' => count( $descriptions ) ) );
		}
		if ( 0 === $viewports ) {
			$issues[] = self::make_issue( 'meta', 'missing_meta_viewport', 'warning', 'The page has no viewport meta tag.' );
		}
		return $issues;
	}

	/**
	 * Checks the canonical link of a document.
	 *
	 * @param string $html                  HTML markup.
	 * @param string $expected_canonical_url Expected canonical URL (empty to skip the comparison).
	 * @return array<int, array> List of issues.
	 */
	private static function audit_canonical( string $html, string $expected_canonical_url = '' ): array {
		$issues    = array();
		$canonical = array();
		if ( false !== preg_match_all( '/<link\b[^>]*>/is', $html, $matches ) ) {
			foreach ( $matches[0] as $tag ) {
				$rel = self::get_attribute( $tag, 'rel' );
				if ( null === $rel ) {
					continue;
				}
				$tokens = preg_split( '/\s+/', strtolower( trim( $rel ) ) );
				if ( is_array( $tokens ) && in_array( 'canonical', $tokens, true ) ) {
					$href        = self::get_attribute( $tag, 'href' );
					$canonical[] = null === $href ? '' : $href;
				}
			}
		}

		$non_empty = array();
		foreach ( $canonical as $href ) {
			if ( '' !== trim( $href ) ) {
				$non_empty[] = trim( $href );
			}
		}
		if ( 0 === count( $non_empty ) ) {
			$issues[] = self::make_issue( 'canonical', 'missing_canonical', 'warning', 'The page has no canonical link.' );
			return $issues;
		}
		if ( count( $non_empty ) > 1 ) {
			$issues[] = self::make_issue( 'canonical', 'duplicate_canonical', 'warning', 'The page has more than one canonical link.', array( 'count' => count( $non_empty ), 'hrefs' => $non_empty ) );
		}
		$first = $non_empty[0];
		if ( 1 !== preg_match( '#^(?:https?:)?//#i', $first ) ) {
			$issues[] = self::make_issue( 'canonical', 'canonical_not_absolute', 'warning', 'The canonical link is not an absolute URL.', array( 'href' => $first ) );
		}
		if ( '' !== $expected_canonical_url && $first !== $expected_canonical_url ) {
			$issues[] = self::make_issue( 'canonical', 'canonical_mismatch', 'warning', 'The canonical link does not match the expected URL.', array( 'href' => $first, 'expected' => $expected_canonical_url ) );
		}
		return $issues;
	}

	/**
	 * Checks the headings of a document or fragment for missing or
	 * multiple <h1> elements (full documents only), empty headings and
	 * duplicated heading text.
	 *
	 * @param string $html     HTML markup.
	 * @param bool   $fragment Whether $html is a content fragment rather than a full document.
	 * @return array<int, array> List of issues.
	 */
	private static function audit_headings( string $html, bool $fragment = false ): array {
		$issues   = array();
		$headings = array();
		if ( false !== preg_match_all( '/<h([1-6])\b[^>]*>(.*?)<\/h\1\s*>/is', $html, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				$text       = self::normalize_text( $match[2] );
				$headings[] = array(
					'level' => (int) $match[1],
					'text'  => $text,
				);
				if ( '' === $text ) {
					$issues[] = self::make_issue( 'heading', 'empty_heading', 'warning', 'The page has an empty heading.', array( 'level' => (int) $match[1] ) );
				}
			}
		}

		if ( ! $fragment ) {
			$h1_texts = array();
			foreach ( $headings as $heading ) {
				if ( 1 === $heading['level'] ) {
					$h1_texts[] = $heading['text'];
				}
			}
			if ( 0 === count( $h1_texts ) ) {
				$issues[] = self::make_issue( 'heading', 'missing_h1', 'warning', 'The page has no <h1> heading.' );
			} elseif ( count( $h1_texts ) > 1 ) {
				$issues[] = self::make_issue( 'heading', 'multiple_h1', 'warning', 'The page has more than one <h1> heading.', array( 'count' => count( $h1_texts ), 'headings' => $h1_texts ) );
			}
		}

		$seen       = array();
		$duplicates = array();
		foreach ( $headings as $heading ) {
			if ( '' === $heading['text'] ) {
				continue;
			}
			$key = self::lower_text( $heading['text'] );
			if ( ! isset( $seen[ $key ] ) ) {
				$seen[ $key ]       = array(
					'text'   => $heading['text'],
					'levels' => array(),
					'count'  => 0,
				);
			}
			++$seen[ $key ]['count'];
			if ( ! in_array( $heading['level'], $seen[ $key ]['levels'], true ) ) {
				$seen[ $key ]['levels'][] = $heading['level'];
			}
		}
		foreach ( $seen as $entry ) {
			if ( $entry['count'] > 1 ) {
				$duplicates[] = $entry;
			}
		}
		foreach ( $duplicates as $entry ) {
			$issues[] = self::make_issue( 'heading', 'duplicate_heading', 'warning', 'The same heading text is used more than once.', array( 'heading' => $entry['text'], 'levels' => $entry['levels'], 'count' => $entry['count'] ) );
		}
		return $issues;
	}

	/**
	 * Checks the images of a document or fragment for missing or empty
	 * alt attributes. Empty alt text is allowed on decorative images
	 * (aria-hidden="true" or role="presentation").
	 *
	 * @param string $html HTML markup.
	 * @return array<int, array> List of issues.
	 */
	private static function audit_images( string $html ): array {
		$issues = array();
		if ( false === preg_match_all( '/<img\b[^>]*>/is', $html, $matches ) ) {
			return $issues;
		}
		foreach ( $matches[0] as $tag ) {
			$alt    = self::get_attribute( $tag, 'alt' );
			$src    = self::get_attribute( $tag, 'src' );
			$src    = null === $src ? '' : $src;
			$hidden = self::get_attribute( $tag, 'aria-hidden' );
			$role   = self::get_attribute( $tag, 'role' );
			$decorative = ( null !== $hidden && 'true' === strtolower( trim( $hidden ) ) )
				|| ( null !== $role && ( false !== strpos( strtolower( $role ), 'presentation' ) || false !== strpos( strtolower( $role ), 'none' ) ) );
			if ( null === $alt ) {
				$issues[] = self::make_issue( 'image', 'missing_image_alt', 'warning', 'The image has no alt attribute.', array( 'src' => $src ) );
			} elseif ( '' === trim( $alt ) && ! $decorative ) {
				$issues[] = self::make_issue( 'image', 'empty_image_alt', 'warning', 'The image has an empty alt attribute.', array( 'src' => $src ) );
			}
		}
		return $issues;
	}

	/**
	 * Returns the value of an attribute in a single HTML tag, or null
	 * when the attribute is not present.
	 *
	 * @param string $tag  A single HTML tag.
	 * @param string $name Attribute name.
	 * @return string|null Attribute value, or null when absent.
	 */
	private static function get_attribute( string $tag, string $name ): ?string {
		$pattern = '/(?:^|\s)' . preg_quote( $name, '/' ) . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))/i';
		if ( 1 !== preg_match( $pattern, $tag, $matches ) ) {
			return null;
		}
		for ( $i = 1; $i <= 3; ++$i ) {
			if ( isset( $matches[ $i ] ) && '' !== $matches[ $i ] ) {
				return $matches[ $i ];
			}
		}
		return '';
	}

	/**
	 * Strips tags and entities from a fragment and collapses its
	 * whitespace, for comparison of titles and headings.
	 *
	 * @param string $text HTML fragment.
	 * @return string Plain text.
	 */
	private static function normalize_text( string $text ): string {
		$stripped = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $text ) : strip_tags( $text );
		$decoded  = html_entity_decode( $stripped, ENT_QUOTES, 'UTF-8' );
		$collapsed = preg_replace( '/\s+/u', ' ', $decoded );
		return trim( is_string( $collapsed ) ? $collapsed : $decoded );
	}

	/**
	 * Returns the number of characters in a string.
	 *
	 * @param string $text Text to measure.
	 * @return int Character count.
	 */
	private static function text_length( string $text ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
	}

	/**
	 * Lowercases a string for case-insensitive comparison.
	 *
	 * @param string $text Text to lowercase.
	 * @return string Lowercased text.
	 */
	private static function lower_text( string $text ): string {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	/**
	 * Escapes a string for HTML output, using esc_html() when
	 * WordPress is available.
	 *
	 * @param string $text Text to escape.
	 * @return string Escaped text.
	 */
	private static function esc_text( string $text ): string {
		return function_exists( 'esc_html' ) ? esc_html( $text ) : htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Encodes an issue context array for display in the admin page
	 * detail column.
	 *
	 * @param array<string, mixed> $context Issue context.
	 * @return string JSON-encoded context, or an empty string.
	 */
	private static function encode_context( array $context ): string {
		if ( array() === $context ) {
			return '';
		}
		$encoded = function_exists( 'wp_json_encode' ) ? wp_json_encode( $context ) : json_encode( $context );
		return is_string( $encoded ) ? $encoded : '';
	}
}
