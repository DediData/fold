<?php
/**
 * Asset path helper
 *
 * @package Fold
 */

namespace Fold;

/**
 * Resolves first-party asset paths to their minified builds (ADR-0003).
 */
final class Asset_Path {

	/**
	 * Returns the minified variant of a theme-relative CSS/JS path when it can be used.
	 *
	 * The readable source is returned when SCRIPT_DEBUG is enabled, when the minified
	 * file is missing, or when an active child theme overrides the source file, so a
	 * child override is never bypassed by the parent's minified build.
	 *
	 * @param string $relative_path Path relative to the theme root, starting with a slash.
	 * @return string Path relative to the theme root.
	 */
	public static function min( string $relative_path ): string {
		if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
			return $relative_path;
		}

		if ( is_child_theme() && file_exists( get_stylesheet_directory() . $relative_path ) ) {
			return $relative_path;
		}

		$min_path = (string) preg_replace( '/\.(css|js)$/', '.min.$1', $relative_path );
		if ( $min_path === $relative_path || ! file_exists( get_template_directory() . $min_path ) ) {
			return $relative_path;
		}

		return $min_path;
	}

	/**
	 * Returns the parent-theme URL of a first-party asset, minified when available.
	 *
	 * @param string $relative_path Path relative to the theme root, starting with a slash.
	 * @return string Asset URL.
	 */
	public static function template_uri( string $relative_path ): string {
		return get_template_directory_uri() . self::min( $relative_path );
	}

	/**
	 * Whether a resolved path points to a minified file.
	 *
	 * @param string $resolved_path Path returned by min().
	 * @return bool
	 */
	public static function is_min( string $resolved_path ): bool {
		return 1 === preg_match( '/\.min\.(css|js)$/', $resolved_path );
	}

	/**
	 * Lets WordPress print a small stylesheet inline, in the same place and order (ADR-0052).
	 *
	 * Core's wp_maybe_inline_styles() (WP 5.8+) inlines enqueued styles that carry a 'path' while the
	 * total stays under its size budget, smallest first, and rewrites relative url() references. Without
	 * that support the stylesheet is linked as before.
	 *
	 * @param string $handle        Enqueued style handle.
	 * @param string $relative_path Theme-relative source path, e.g. /assets/css/fold-tabs.css.
	 * @return void
	 */
	public static function inline_small_style( string $handle, string $relative_path ): void {
		$path = get_template_directory() . self::min( $relative_path );
		if ( is_readable( $path ) ) {
			wp_style_add_data( $handle, 'path', $path );
		}
	}
}
