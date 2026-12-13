<?php
/**
 * Customizer Service Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Customizer_Service
 *
 * Singleton service for the Theme Customizer. Its constructor registers
 * the customize_register and customize_preview_init hooks and its
 * public methods are the service counterparts of the former static
 * Customizer callbacks: the sanitizers are implemented here, while
 * register() and live_preview() delegate the control registration to
 * the Customizer class, so the Customizer screen behaves exactly as
 * before.
 */
final class Customizer_Service extends \DediData\Singleton {

	/**
	 * Login form systems that can be selected in the Customizer.
	 *
	 * @var array<string> $login_form_systems
	 */
	private static $login_form_systems = array(
		'WordPress'   => 'WordPress',
		'WooCommerce' => 'WooCommerce',
		'WHMCS'       => 'WHMCS',
	);

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->register_hooks();
	}

	/**
	 * Registers the Customizer hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'customize_register', array( $this, 'register' ) );
		/** @psalm-suppress PossiblyInvalidArgument */
		add_action( 'customize_preview_init', array( $this, 'live_preview' ) );
	}

	/**
	 * Registers the theme customizer settings and controls.
	 *
	 * @param \WP_Customize_Manager $wp_customize WP Customize Manager.
	 * @return void
	 */
	public function register( \WP_Customize_Manager $wp_customize ): void {
		Customizer::register( $wp_customize );
	}

	/**
	 * Outputs the javascript needed for the live settings preview.
	 *
	 * @return void
	 */
	public function live_preview(): void {
		Customizer::live_preview();
	}

	/**
	 * Sanitizes a checkbox input.
	 *
	 * @param boolean $input Input value.
	 * @return boolean
	 */
	public function sanitize_checkbox( bool $input ): bool {
		return $input;
	}

	/**
	 * Sanitizes a login link text input.
	 *
	 * @param string $input Input value.
	 * @return string
	 */
	public function sanitize_login_link_texts( string $input ): string {
		return array_key_exists( $input, Theme_Service::login_link_texts() ) ? $input : 'Login';
	}

	/**
	 * Sanitizes a text input.
	 *
	 * @param string $input Input value.
	 * @return string
	 */
	public function sanitize_text( string $input ): string {
		return sanitize_text_field( $input );
	}

	/**
	 * Sanitizes a login form system input.
	 *
	 * @param string $input Input value.
	 * @return string
	 */
	public function sanitize_login_form_systems( string $input ): string {
		return in_array( $input, self::$login_form_systems, true ) ? $input : 'WordPress';
	}

	/**
	 * Sanitizes an image input.
	 *
	 * Checks the image's file extension and mime type against a whitelist. If they're allowed,
	 * send back the filename, otherwise, return the setting default.
	 *
	 * @param string                $image   Image filename.
	 * @param \WP_Customize_Setting $setting Setting instance.
	 * @return string
	 */
	public function sanitize_image( string $image, \WP_Customize_Setting $setting ): string {
		/*
		 * Array of valid image file types.
		 *
		 * The array includes image mime types that are included in wp_get_mime_types()
		 */
		$mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'gif'          => 'image/gif',
			'png'          => 'image/png',
			'tif|tiff'     => 'image/tiff',
		);
		// Return an array with file extension and mime_type.
		$file = wp_check_filetype( $image, $mimes );
		// If $image has a valid mime_type, return it; otherwise, return the default.
		return false !== $file['ext'] ? $image : $setting->default;
	}
}
