<?php
/**
 * DediData Theme Autoloader
 *
 * @package DediData
 */

namespace DediData;

/**
 * Class Theme_Autoloader
 */
final class Theme_Autoloader {

	/**
	 * Registered namespace prefixes.
	 *
	 * @var array<string>
	 */
	private $name_spaces;

	/**
	 * Constructor.
	 *
	 * @param array<string> $name_spaces Namespace prefixes.
	 */
	public function __construct( array $name_spaces ) {
		$this->name_spaces = $name_spaces;

		spl_autoload_register( array( $this, 'autoloader' ) );
	}

	/**
	 * Loads a theme class when it belongs to a registered namespace.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public function autoloader( string $class_name ): void {
		$parts      = explode( '\\', $class_name );
		$class_part = end( $parts );

		if ( false === $class_part || 1 === count( $parts ) ) {
			return;
		}

		array_pop( $parts );
		$name_space = implode( '\\', $parts );

		if ( ! in_array( $name_space, $this->name_spaces, true ) ) {
			return;
		}

		$namespace_path = str_replace( '\\', DIRECTORY_SEPARATOR, $name_space );
		$class_file     = 'class-' . strtolower( str_replace( '_', '-', $class_part ) ) . '.php';
		$file_path      = dirname( __DIR__ ) . DIRECTORY_SEPARATOR . $namespace_path . DIRECTORY_SEPARATOR . $class_file;

		if ( is_file( $file_path ) ) {
			require_once $file_path;
		}
	}
}
