<?php
/**
 * Sitemap Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Sitemap
 */
final class Sitemap extends \DediData\Singleton {

	/**
	 * Transient key holding the cached sitemap XML.
	 */
	private const CACHE_KEY = 'fold_sitemap_xml';

	/**
	 * Transient lifetime in seconds (one hour).
	 */
	private const CACHE_EXPIRATION = 3600;

	/**
	 * Constructor
	 *
	 * Registers the sitemap endpoint on wp_loaded and the cache
	 * regeneration on wp_insert_post. Unlike PWA, the constructor
	 * does not bail out in the admin: posts are saved there, so the
	 * wp_insert_post hook must be registered in admin requests too.
	 */
	public function __construct() {
		add_action( 'wp_loaded', array( $this, 'render' ), 10, 0 );
		add_action( 'wp_insert_post', array( $this, 'regenerate' ), 10, 2 );
	}

	/**
	 * Serves the sitemap XML document for /sitemap.xml requests.
	 *
	 * Only requests whose path basename is sitemap.xml are handled;
	 * every other request returns quietly so normal page rendering
	 * continues. The XML is taken from the transient cache when one
	 * is available and generated (and cached) otherwise, so the
	 * response always reflects the last wp_insert_post regeneration.
	 *
	 * @return void
	 * @SuppressWarnings(PHPMD.ExitExpression)
	 */
	public function render() {
		$server_request_uri = filter_input( \INPUT_SERVER, 'REQUEST_URI', \FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( ! isset( $server_request_uri ) ) {
			return;
		}

		$path = wp_parse_url( $server_request_uri, \PHP_URL_PATH );
		// Only handle /sitemap.xml.
		if ( 'sitemap.xml' !== basename( (string) $path ) ) {
			return;
		}

		if ( function_exists( 'status_header' ) ) {
			status_header( 200 );
		}
		header( 'Content-Type: application/xml; charset=utf-8' );

		$xml = function_exists( 'get_transient' ) ? get_transient( self::CACHE_KEY ) : false;
		if ( ! is_string( $xml ) || '' === trim( $xml ) ) {
			$xml = $this->generate();
			if ( function_exists( 'set_transient' ) ) {
				set_transient( self::CACHE_KEY, $xml, self::CACHE_EXPIRATION );
			}
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sitemap XML response body; every URL is escaped with esc_url() and htmlspecialchars() while the document is built.
		echo $xml;
		exit;
	}

	/**
	 * Builds the sitemap XML document.
	 *
	 * The document lists every published post and page (with its
	 * last modification date from post_modified_gmt, falling back to
	 * post_modified) followed by every category term. Terms carry no
	 * modification date in WordPress, so their entries have no
	 * lastmod element.
	 *
	 * @return string The complete sitemap XML document.
	 */
	public function generate(): string {
		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

		$posts = function_exists( 'get_posts' ) ? get_posts(
			array(
				'post_type'              => array( 'post', 'page' ),
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		) : array();
		if ( is_array( $posts ) ) {
			foreach ( $posts as $post ) {
				if ( ! is_object( $post ) ) {
					continue;
				}
				if ( isset( $post->post_type ) && ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
					continue;
				}
				if ( isset( $post->post_status ) && 'publish' !== $post->post_status ) {
					continue;
				}
				$url = function_exists( 'get_permalink' ) ? get_permalink( $post ) : false;
				if ( ! is_string( $url ) || '' === trim( $url ) ) {
					continue;
				}
				$xml .= $this->build_url_entry( $url, $this->get_lastmod( $post ) );
			}
		}

		$terms = function_exists( 'get_terms' ) ? get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
			)
		) : array();
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( ! is_object( $term ) ) {
					continue;
				}
				if ( isset( $term->taxonomy ) && 'category' !== $term->taxonomy ) {
					continue;
				}
				$url = function_exists( 'get_term_link' ) ? get_term_link( $term, 'category' ) : false;
				if ( ! is_string( $url ) || '' === trim( $url ) ) {
					continue;
				}
				$xml .= $this->build_url_entry( $url, '' );
			}
		}

		$xml .= '</urlset>' . "\n";
		return $xml;
	}

	/**
	 * Regenerates the cached sitemap after a post is saved.
	 *
	 * Hooked to wp_insert_post, this rebuilds the XML document and
	 * stores it in the sitemap transient, so the next /sitemap.xml
	 * request serves the updated document. Revisions and autosaves
	 * are skipped: they never change the published URLs.
	 *
	 * @param int   $post_id Post ID.
	 * @param mixed $post    Post object.
	 * @return bool True when the cache was regenerated, false when skipped.
	 */
	public function regenerate( $post_id = 0, $post = null ): bool {
		if ( is_object( $post ) && isset( $post->post_type ) && in_array( $post->post_type, array( 'revision', 'autosave' ), true ) ) {
			return false;
		}
		if ( (int) $post_id > 0 ) {
			if ( function_exists( 'wp_is_post_revision' ) && wp_is_post_revision( (int) $post_id ) ) {
				return false;
			}
			if ( function_exists( 'wp_is_post_autosave' ) && wp_is_post_autosave( (int) $post_id ) ) {
				return false;
			}
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return false;
		}

		$xml = $this->generate();
		if ( function_exists( 'set_transient' ) ) {
			set_transient( self::CACHE_KEY, $xml, self::CACHE_EXPIRATION );
		}
		return true;
	}

	/**
	 * Builds one url element for the sitemap document.
	 *
	 * @param string $url      URL to list.
	 * @param string $lastmod  Last modification date in W3C format, or empty.
	 * @return string The url element markup.
	 */
	private function build_url_entry( string $url, string $lastmod ): string {
		$loc   = htmlspecialchars( esc_url( $url ), \ENT_QUOTES | \ENT_XML1, 'UTF-8', false );
		$entry = "\t<url>\n\t\t<loc>" . $loc . "</loc>\n";
		if ( '' !== $lastmod ) {
			$entry .= "\t\t<lastmod>" . htmlspecialchars( $lastmod, \ENT_QUOTES | \ENT_XML1, 'UTF-8' ) . "</lastmod>\n";
		}
		$entry .= "\t</url>\n";
		return $entry;
	}

	/**
	 * Returns the last modification date of a post in W3C format.
	 *
	 * post_modified_gmt is preferred and converted as GMT; when it
	 * is empty or the zero date, post_modified is used instead.
	 *
	 * @param object $post Post object.
	 * @return string W3C date, or an empty string when none resolves.
	 */
	private function get_lastmod( $post ): string {
		if ( ! is_object( $post ) ) {
			return '';
		}
		foreach ( array( 'post_modified_gmt', 'post_modified' ) as $date_field ) {
			if ( ! isset( $post->$date_field ) || ! is_string( $post->$date_field ) ) {
				continue;
			}
			$value = trim( $post->$date_field );
			if ( '' === $value || 0 === strpos( $value, '0000-00-00' ) ) {
				continue;
			}
			$is_gmt    = 'post_modified_gmt' === $date_field;
			$timestamp = strtotime( $value . ( $is_gmt ? ' UTC' : '' ) );
			if ( false !== $timestamp ) {
				return $is_gmt ? gmdate( \DATE_W3C, $timestamp ) : date( \DATE_W3C, $timestamp );
			}
		}
		return '';
	}
}
