<?php
/**
 * Singleton Class
 *
 * @package DediData
 */

namespace DediData;

/**
 * Class Singleton
 */
abstract class Singleton {

	/**
	 * Stores the single instance of each child class.
	 *
	 * @var array<object>
	 */
	private static $instances = array();

	/**
	 * Prevents direct instantiation of the base class.
	 */
	protected function __construct() {
	}

	/**
	 * Returns the shared instance of the called class.
	 *
	 * @return object The shared instance.
	 */
	final public static function get_instance() {
		$class_name = static::class;

		if ( ! isset( self::$instances[ $class_name ] ) ) {
			self::$instances[ $class_name ] = new $class_name();
		}

		return self::$instances[ $class_name ];
	}
}
