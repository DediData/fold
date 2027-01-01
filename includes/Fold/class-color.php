<?php
/**
 * Color contrast helpers for the primary color (ADR-0125).
 *
 * @package Fold
 */

namespace Fold;

/**
 * WCAG 2 relative luminance and contrast, mixing toward black or white, and the search for the nearest shade of
 * a color that reaches a contrast ratio. Colors are arrays of three 0-255 channels or `#rrggbb` strings.
 */
final class Color {

	/**
	 * WCAG AA contrast for normal text.
	 */
	const AA = 4.5;

	/**
	 * Channels of a six-digit hex color.
	 *
	 * @param string $hex `#rrggbb`.
	 * @return int[]
	 */
	public static function rgb( string $hex ): array {
		return array_map( 'hexdec', str_split( substr( ltrim( $hex, '#' ) . '000000', 0, 6 ), 2 ) );
	}

	/**
	 * Six-digit hex of channels.
	 *
	 * @param int[] $rgb Channels.
	 * @return string
	 */
	public static function hex( array $rgb ): string {
		return vsprintf( '#%02x%02x%02x', $rgb );
	}

	/**
	 * Mixes a color toward black (0) or white (255).
	 *
	 * @param int[] $rgb    Channels.
	 * @param int   $target 0 or 255.
	 * @param float $amount 0 to 1.
	 * @return int[]
	 */
	public static function mix( array $rgb, int $target, float $amount ): array {
		return array_map(
			static function ( $channel ) use ( $amount, $target ): int {
				return (int) round( $channel + ( $target - $channel ) * $amount );
			},
			$rgb
		);
	}

	/**
	 * WCAG 2 relative luminance.
	 *
	 * @param int[] $rgb Channels.
	 * @return float
	 */
	public static function luminance( array $rgb ): float {
		$linear = array_map(
			static function ( $channel ): float {
				$channel /= 255;
				return $channel <= 0.04045 ? $channel / 12.92 : ( ( $channel + 0.055 ) / 1.055 ) ** 2.4;
			},
			$rgb
		);
		return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
	}

	/**
	 * WCAG 2 contrast ratio of two colors.
	 *
	 * @param int[] $a Channels.
	 * @param int[] $b Channels.
	 * @return float
	 */
	public static function contrast( array $a, array $b ): float {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * The nearest shade of a color, mixed toward black or white in small steps, whose contrast against every
	 * given color reaches the ratio. The color itself when it already does.
	 *
	 * @param int[]   $rgb     Channels.
	 * @param int[][] $against Colors to contrast with.
	 * @param int     $target  0 (darker) or 255 (lighter).
	 * @param float   $ratio   Required ratio.
	 * @return int[]
	 */
	public static function shade_for_contrast( array $rgb, array $against, int $target, float $ratio = self::AA ): array {
		for ( $step = 0; $step <= 100; $step++ ) {
			$shade = self::mix( $rgb, $target, $step / 100 );
			$ok    = true;
			foreach ( $against as $other ) {
				if ( self::contrast( $shade, $other ) < $ratio ) {
					$ok = false;
					break;
				}
			}
			if ( $ok ) {
				return $shade;
			}
		}
		return self::mix( $rgb, $target, 1.0 );
	}
}
