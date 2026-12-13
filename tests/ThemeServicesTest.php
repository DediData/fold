<?php
/**
 * Tests for the OO service migration of the Fold theme.
 *
 * functions.php used to define the procedural FOLD() helper. It now only
 * bootstraps the autoloader and boots the singleton services
 * Fold\Theme_Service and Fold\Customizer_Service, which register their
 * own hooks. These tests need no WordPress install: minimal stubs stand
 * in for the handful of WordPress functions the service constructors and
 * the pure helper methods call.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * Stub for the WordPress add_action() function.
	 *
	 * @param string $tag      Hook name.
	 * @param mixed  $callback Callback.
	 * @param int    $priority Hook priority.
	 * @param int    $arguments Number of arguments.
	 * @return bool
	 */
	function add_action( $tag, $callback, $priority = 10, $arguments = 1 ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
		$GLOBALS['fold_stub_hooks'][] = array( $tag, $callback );
		return true;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	/**
	 * Stub for the WordPress add_filter() function.
	 *
	 * @param string $tag      Hook name.
	 * @param mixed  $callback Callback.
	 * @param int    $priority Hook priority.
	 * @param int    $arguments Number of arguments.
	 * @return bool
	 */
	function add_filter( $tag, $callback, $priority = 10, $arguments = 1 ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
		$GLOBALS['fold_stub_hooks'][] = array( $tag, $callback );
		return true;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	/**
	 * Stub for the WordPress apply_filters() function.
	 *
	 * @param string $tag   Hook name.
	 * @param mixed  $value Value to filter.
	 * @return mixed
	 */
	function apply_filters( $tag, $value = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
		return $value;
	}
}

if ( ! function_exists( 'get_option' ) ) {
	/**
	 * Stub for the WordPress get_option() function.
	 *
	 * @param string $option Option name.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	function get_option( $option, $default = false ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
		return $default;
	}
}

if ( ! function_exists( 'is_admin' ) ) {
	/**
	 * Stub for the WordPress is_admin() function.
	 *
	 * @return bool
	 */
	function is_admin() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
		return isset( $GLOBALS['fold_stub_is_admin'] ) ? (bool) $GLOBALS['fold_stub_is_admin'] : true;
	}
}

if ( ! function_exists( 'get_theme_mod' ) ) {
	/**
	 * Stub for the WordPress get_theme_mod() function.
	 *
	 * @param string $name Theme mod name.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	function get_theme_mod( $name, $default = false ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
		return $default;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	/**
	 * Stub for the WordPress esc_html__() function.
	 *
	 * @param string $text Text to translate.
	 * @param string $domain Text domain.
	 * @return string
	 */
	function esc_html__( $text, $domain = 'default' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
		return $text;
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * Stub for the WordPress sanitize_text_field() function.
	 *
	 * @param string $input Input to sanitize.
	 * @return string
	 */
	function sanitize_text_field( $input ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
		return is_string( $input ) ? trim( $input ) : $input;
	}
}

/**
 * Tests for the Theme_Service and Customizer_Service singleton classes.
 */
final class ThemeServicesTest extends \PHPUnit\Framework\TestCase {

	/**
	 * Returns the theme root directory.
	 *
	 * @return string Theme root path.
	 */
	private function theme_root(): string {
		return dirname( __DIR__ );
	}

	/**
	 * functions.php must be a minimal bootstrap with no procedural
	 * functions, and it must boot the new services.
	 *
	 * @return void
	 */
	public function test_functions_php_is_minimal_bootstrap_without_functions(): void {
		$source = (string) file_get_contents( $this->theme_root() . '/functions.php' );
		$this->assertStringNotContainsString( 'function FOLD', $source );
		$this->assertSame( 0, preg_match( '/^\s*function\s+\w+\s*\(/m', $source ), 'functions.php defines no global functions' );
		$this->assertStringContainsString( 'includes/DediData/Theme_Autoloader.php', $source );
		$this->assertStringContainsString( '\\Fold\\Theme_Service::get_instance()', $source );
		$this->assertStringContainsString( '\\Fold\\Customizer_Service::get_instance()', $source );
	}

	/**
	 * The service classes exist, live in PSR-4 files and are singletons.
	 *
	 * @return void
	 */
	public function test_service_classes_exist_and_are_singletons(): void {
		$this->assertFileExists( $this->theme_root() . '/includes/Fold/Theme_Service.php' );
		$this->assertFileExists( $this->theme_root() . '/includes/Fold/Customizer_Service.php' );
		$this->assertTrue( class_exists( 'Fold\\Theme_Service' ) );
		$this->assertTrue( class_exists( 'Fold\\Customizer_Service' ) );
		$this->assertTrue( is_subclass_of( 'Fold\\Theme_Service', 'DediData\\Singleton' ) );
		$this->assertTrue( is_subclass_of( 'Fold\\Customizer_Service', 'DediData\\Singleton' ) );

		$theme_service = \Fold\Theme_Service::get_instance();
		$this->assertSame( $theme_service, \Fold\Theme_Service::get_instance() );
		$customizer_service = \Fold\Customizer_Service::get_instance();
		$this->assertSame( $customizer_service, \Fold\Customizer_Service::get_instance() );
	}

	/**
	 * Booting the services must register the hooks that used to be
	 * registered by the procedural bootstrap: theme setup, widgets,
	 * enqueues and filters on Theme_Service, customizer registration
	 * and live preview on Customizer_Service.
	 *
	 * @return void
	 */
	public function test_services_register_expected_hooks(): void {
		$theme_source = (string) file_get_contents( $this->theme_root() . '/includes/Fold/Theme_Service.php' );
		foreach ( array( 'after_setup_theme', 'widgets_init', 'wp_enqueue_scripts', 'body_class', 'excerpt_length' ) as $expected_tag ) {
			$this->assertStringContainsString( "'{$expected_tag}'", $theme_source, "Theme_Service registers the {$expected_tag} hook" );
		}
		$customizer_source = (string) file_get_contents( $this->theme_root() . '/includes/Fold/Customizer_Service.php' );
		foreach ( array( 'customize_register', 'customize_preview_init' ) as $expected_tag ) {
			$this->assertStringContainsString( "'{$expected_tag}'", $customizer_source, "Customizer_Service registers the {$expected_tag} hook" );
		}

		// The recorded stub hooks from booting the singletons must agree.
		\Fold\Theme_Service::get_instance();
		\Fold\Customizer_Service::get_instance();
		$tags = array();
		foreach ( (array) ( $GLOBALS['fold_stub_hooks'] ?? array() ) as $hook ) {
			$tags[] = $hook[0];
		}
		foreach ( array( 'after_setup_theme', 'customize_register' ) as $expected_tag ) {
			$this->assertContains( $expected_tag, $tags, "Hook {$expected_tag} is registered by a service" );
		}
	}

	/**
	 * Every former procedural/bootstrap function must now exist as a
	 * public method on one of the service classes.
	 *
	 * @return void
	 */
	public function test_former_functions_exist_as_service_methods(): void {
		$theme_methods = array(
			'setup',
			'widgets_init',
			'enqueue_all',
			'enqueue_fonts',
			'add_preconnect_links',
			'excerpt_more',
			'bs_link_pages',
			'bootstrap_comment_form_fields',
			'bootstrap_comment_form',
			'add_div_nav_widget',
			'body_classes',
			'custom_image_attributes',
			'custom_excerpt_length',
			'order_by_stock_status',
			'refresh_cart_count_corner',
			'change_custom_background_cb',
			'comment_reply_link',
			'edit_comment_link',
			'jc_disable_public_walker',
			'get_current_page_url',
			'print_title',
			'get_post_icon',
			'login_link_texts',
			'validate_comment_form',
			'comments_pagination',
			'posts_pagination',
			'edit_link',
			'posted_on',
			'modified_on',
		);
		foreach ( $theme_methods as $method ) {
			$this->assertTrue( method_exists( 'Fold\\Theme_Service', $method ), "Theme_Service has method {$method}()" );
		}

		$customizer_methods = array(
			'register',
			'live_preview',
			'sanitize_checkbox',
			'sanitize_login_link_texts',
			'sanitize_text',
			'sanitize_login_form_systems',
			'sanitize_image',
		);
		foreach ( $customizer_methods as $method ) {
			$this->assertTrue( method_exists( 'Fold\\Customizer_Service', $method ), "Customizer_Service has method {$method}()" );
		}
	}

	/**
	 * Pure helper methods keep their previous behaviour.
	 *
	 * @return void
	 */
	public function test_service_helper_methods_behave_as_before(): void {
		$service = \Fold\Theme_Service::get_instance();
		$this->assertSame( '<li class="active"><span aria-hidden="true">2</span></li>', $service->bs_link_pages( '2' ) );
		$this->assertSame( array( 'alt' => 'Alt text', 'title' => 'Alt text' ), $service->custom_image_attributes( array( 'alt' => 'Alt text' ) ) );
		$this->assertStringContainsString( 'btn btn-outline-primary', $service->comment_reply_link( '<a class="comment-reply-link" href="#">Reply</a>' ) );
		$this->assertFalse( $service->jc_disable_public_walker() );
		$this->assertArrayHasKey( 'Login', \Fold\Theme_Service::login_link_texts() );

		$GLOBALS['fold_stub_is_admin'] = false;
		$this->assertSame( 75, $service->custom_excerpt_length( 55 ) );
		$GLOBALS['fold_stub_is_admin'] = true;

		$customizer = \Fold\Customizer_Service::get_instance();
		$this->assertTrue( $customizer->sanitize_checkbox( true ) );
		$this->assertFalse( $customizer->sanitize_checkbox( false ) );
		$this->assertSame( 'Login', $customizer->sanitize_login_link_texts( 'Not A Real Text' ) );
		$this->assertSame( 'Management', $customizer->sanitize_login_link_texts( 'Management' ) );
		$this->assertSame( 'WordPress', $customizer->sanitize_login_form_systems( 'Something Else' ) );
		$this->assertSame( 'text', $customizer->sanitize_text( '  text  ' ) );
	}

	/**
	 * No theme file may call the removed FOLD() procedural helper.
	 *
	 * @return void
	 */
	public function test_no_theme_file_calls_fold_helper(): void {
		$root  = $this->theme_root();
		$files = array_merge(
			glob( $root . '/*.php' ),
			glob( $root . '/template-parts/**/*.php' ),
			glob( $root . '/includes/Fold/*.php' )
		);
		foreach ( $files as $file ) {
			if ( ! is_string( $file ) || basename( $file ) === 'class-fold.php' ) {
				continue;
			}
			$source = (string) file_get_contents( $file );
			$this->assertStringNotContainsString( 'FOLD()', $source, basename( $file ) . ' must not call FOLD()' );
		}
	}

	/**
	 * Existing classes keep working: the legacy Fold and Customizer
	 * classes and the PWA and walker classes remain available.
	 *
	 * @return void
	 */
	public function test_legacy_and_feature_classes_still_exist(): void {
		$this->assertTrue( class_exists( 'Fold\\Fold' ) );
		$this->assertTrue( class_exists( 'Fold\\Customizer' ) );
		$this->assertTrue( class_exists( 'Fold\\PWA' ) );
		$this->assertTrue( is_subclass_of( 'Fold\\PWA', 'DediData\\Singleton' ) );
		if ( ! class_exists( 'Walker_Nav_Menu' ) ) {
			// The walker classes extend WordPress core classes that are
			// not loaded in this standalone test.
			$this->markTestSkipped( 'WordPress core walker classes are not loaded.' );
		}
		$this->assertTrue( class_exists( 'Fold\\Walker_Bootstrap_Nav' ) );
		$this->assertTrue( class_exists( 'Fold\\Walker_Bootstrap_Comment' ) );
	}
}
