<?php
/**
 * Search block in widget areas (ADR-0042): a core/search block placed in a widget area gets the
 * same look as the theme's search form (searchform.php): an icon button (unless the block was set
 * to a text button or no button) with the theme's Font Awesome magnifier.
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Search_Form
 */
final class Search_Form {

	/**
	 * Depth of dynamic_sidebar() calls being rendered.
	 *
	 * @var int
	 */
	private static $sidebar_depth = 0;

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		add_action(
			'dynamic_sidebar_before',
			static function (): void {
				++self::$sidebar_depth;
			},
			10,
			0
		);
		add_action(
			'dynamic_sidebar_after',
			static function (): void {
				self::$sidebar_depth = max( 0, self::$sidebar_depth - 1 );
			},
			10,
			0
		);
		add_filter( 'render_block_data', array( self::class, 'block_data' ), 10, 1 );
		add_filter( 'render_block_core/search', array( self::class, 'render' ), 10, 2 );
	}

	/**
	 * Whether a widget area is being rendered.
	 *
	 * @return bool
	 */
	private static function in_widget_area(): bool {
		return 0 < self::$sidebar_depth;
	}

	/**
	 * In widget areas, a search block that did not choose its button style uses the icon button.
	 *
	 * @param mixed $parsed_block Parsed block.
	 * @return mixed
	 */
	public static function block_data( $parsed_block ) {
		if ( ! is_array( $parsed_block ) || ! isset( $parsed_block['blockName'] ) || 'core/search' !== $parsed_block['blockName'] || ! self::in_widget_area() ) {
			return $parsed_block;
		}
		$attrs = isset( $parsed_block['attrs'] ) && is_array( $parsed_block['attrs'] ) ? $parsed_block['attrs'] : array();
		if ( ! array_key_exists( 'buttonUseIcon', $attrs ) ) {
			$attrs['buttonUseIcon']  = true;
			$parsed_block['attrs'] = $attrs;
		}
		return $parsed_block;
	}

	/**
	 * In widget areas, marks the block for the theme style and draws its icon with Font Awesome.
	 *
	 * @param mixed $content Block HTML.
	 * @param mixed $block   Parsed block.
	 * @return mixed
	 */
	public static function render( $content, $block ) {
		unset( $block );
		if ( ! is_string( $content ) || '' === $content || ! self::in_widget_area() ) {
			return $content;
		}
		$content = (string) preg_replace( '#<svg\b[^>]*class="search-icon"[^>]*>.*?</svg>#s', '<i class="fas fa-search" aria-hidden="true"></i>', $content, 1 );
		return (string) preg_replace( '/(<form\b[^>]*\bclass=")/', '$1fold-search-block ', $content, 1 );
	}
}
