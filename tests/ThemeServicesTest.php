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
	function add_action( $tag, $callback, $priority = 10, $arguments = 1 ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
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
	function add_filter( $tag, $callback, $priority = 10, $arguments = 1 ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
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
	function get_option( $option, $default = false ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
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
		if ( isset( $GLOBALS['fold_stub_theme_mods'] ) && is_array( $GLOBALS['fold_stub_theme_mods'] ) && array_key_exists( $name, $GLOBALS['fold_stub_theme_mods'] ) ) {
			return $GLOBALS['fold_stub_theme_mods'][ $name ];
		}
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
	 * Returns the contents of a file.
	 *
	 * @param string $path File path.
	 * @return string File contents, or an empty string on failure.
	 */
	private function file_contents( string $path ): string {
		$contents = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		return is_string( $contents ) ? $contents : '';
	}

	/**
	 * functions.php must be a minimal bootstrap with no procedural
	 * functions, and it must boot the new services.
	 *
	 * @return void
	 */
	public function test_functions_php_is_minimal_bootstrap_without_functions(): void {
		$source = $this->file_contents( $this->theme_root() . '/functions.php' );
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
		$theme_source = $this->file_contents( $this->theme_root() . '/includes/Fold/Theme_Service.php' );
		foreach ( array( 'after_setup_theme', 'widgets_init', 'wp_enqueue_scripts', 'body_class', 'excerpt_length' ) as $expected_tag ) {
			$this->assertStringContainsString( "'{$expected_tag}'", $theme_source, "Theme_Service registers the {$expected_tag} hook" );
		}
		$customizer_source = $this->file_contents( $this->theme_root() . '/includes/Fold/Customizer_Service.php' );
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
			'get_login_link_text',
			'get_menu_mode',
			'get_bootstrap_theme_attribute',
			'show_theme_toggle',
			'get_meta_description',
			'get_open_graph_title',
			'get_open_graph_type',
			'get_open_graph_url',
			'get_open_graph_image_url',
			'get_twitter_card_type',
			'get_canonical_url',
			'print_canonical_link',
			'get_article_structured_data',
			'print_article_structured_data',
			'get_document_title',
			'get_image_alt_text',
			'filter_wp_title',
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
	 * The template helper methods moved from header.php, footer.php and
	 * the nav/login template parts keep their previous behaviour:
	 * valid login link texts and menu modes pass through, unknown
	 * values fall back, and the Bootstrap theme attribute and the
	 * theme toggle follow the light/dark theme modes.
	 *
	 * @return void
	 */
	public function test_template_helper_methods_behave_as_before(): void {
		try {
			$GLOBALS['fold_stub_theme_mods'] = array( 'login_link_text' => 'Management' );
			$this->assertSame( 'Management', \Fold\Theme_Service::get_login_link_text() );
			$GLOBALS['fold_stub_theme_mods'] = array( 'login_link_text' => 'Not A Real Text' );
			$this->assertSame( '', \Fold\Theme_Service::get_login_link_text() );
			$GLOBALS['fold_stub_theme_mods'] = array();
			$this->assertSame( 'Login', \Fold\Theme_Service::get_login_link_text() );

			$GLOBALS['fold_stub_theme_mods'] = array( 'menu_mode' => 'normal-menu' );
			$this->assertSame( 'normal-menu', \Fold\Theme_Service::get_menu_mode() );
			$GLOBALS['fold_stub_theme_mods'] = array( 'menu_mode' => 'mega-menu' );
			$this->assertSame( 'mega-menu', \Fold\Theme_Service::get_menu_mode() );
			$GLOBALS['fold_stub_theme_mods'] = array( 'menu_mode' => 'bogus' );
			$this->assertSame( 'mega-menu', \Fold\Theme_Service::get_menu_mode() );
			$GLOBALS['fold_stub_theme_mods'] = array();
			$this->assertSame( 'mega-menu', \Fold\Theme_Service::get_menu_mode() );

			foreach ( array( 'light' => 'light', 'light-only' => 'light', 'dark' => 'dark', 'dark-only' => 'dark', 'bogus' => '' ) as $theme_mod => $expected_attribute ) {
				$GLOBALS['fold_stub_theme_mods'] = array( 'bootstrap_theme' => $theme_mod );
				$this->assertSame( $expected_attribute, \Fold\Theme_Service::get_bootstrap_theme_attribute(), "Bootstrap theme attribute for {$theme_mod}" );
			}
			$GLOBALS['fold_stub_theme_mods'] = array();
			$this->assertSame( 'light', \Fold\Theme_Service::get_bootstrap_theme_attribute() );

			foreach ( array( 'light' => true, 'dark' => true, 'light-only' => false, 'dark-only' => false, 'bogus' => false ) as $theme_mod => $expected_toggle ) {
				$GLOBALS['fold_stub_theme_mods'] = array( 'bootstrap_theme' => $theme_mod );
				$this->assertSame( $expected_toggle, \Fold\Theme_Service::show_theme_toggle(), "Theme toggle for {$theme_mod}" );
			}
			$GLOBALS['fold_stub_theme_mods'] = array();
			$this->assertTrue( \Fold\Theme_Service::show_theme_toggle() );
		} finally {
			unset( $GLOBALS['fold_stub_theme_mods'] );
		}
	}

	/**
	 * All template files must reference the service and walker classes
	 * by fully qualified names (for example \Fold\Theme_Service), must
	 * not instantiate unqualified classes, and header.php, footer.php
	 * and the nav/login template parts must call the Theme_Service
	 * template helpers instead of reading the theme mods themselves.
	 *
	 * @return void
	 */
	public function test_templates_reference_service_classes_by_fully_qualified_names(): void {
		$root = $this->theme_root();

		$template_files = array();
		foreach ( array( 'header.php', 'footer.php', '404.php', 'archive.php', 'index.php', 'comments.php', 'template-fullwidth.php', 'template-no-header.php', 'template-no-sidebar.php', 'woocommerce.php' ) as $template_file ) {
			$template_files[] = $root . '/' . $template_file;
		}
		$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . '/template-parts', \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file_info ) {
			if ( 'php' === $file_info->getExtension() ) {
				$template_files[] = $file_info->getPathname();
			}
		}
		$this->assertNotEmpty( $template_files );

		foreach ( $template_files as $template_file ) {
			$source = $this->file_contents( $template_file );
			$name   = str_replace( $root . '/', '', $template_file );
			$this->assertStringNotContainsString( 'FOLD()', $source, $name . ' must not call FOLD()' );
			$this->assertSame( 0, preg_match( '/\bnew\s+(?!\\\\|self\b|static\b)[A-Z][A-Za-z0-9_]*\s*\(/', $source ), $name . ' must not instantiate unqualified classes' );
			$this->assertSame( 0, preg_match( '/(?<!\\\\)\b(?:Theme_Service|Customizer_Service|Walker_Bootstrap_Nav|Walker_Bootstrap_Comment|Walker_Bootstrap_Nav_Widget|Fold|PWA)\s*::/', $source ), $name . ' must reference Fold classes by fully qualified names' );
		}

		$expected_calls = array(
			'header.php'                                       => '\\Fold\\Theme_Service::get_bootstrap_theme_attribute()',
			'footer.php'                                       => '\\Fold\\Theme_Service::show_theme_toggle()',
			'template-parts/part/nav-header-top.php'           => '\\Fold\\Theme_Service::get_menu_mode()',
			'template-parts/part/nav-no-header-top.php'        => '\\Fold\\Theme_Service::get_menu_mode()',
			'template-parts/part/nav-header-bottom.php'        => '\\Fold\\Theme_Service::get_menu_mode()',
		);
		foreach ( $expected_calls as $relative_file => $expected_call ) {
			$this->assertStringContainsString( $expected_call, $this->file_contents( $root . '/' . $relative_file ), $relative_file . ' must call ' . $expected_call );
		}
		foreach ( array( 'template-parts/part/nav-header-top.php', 'template-parts/part/nav-no-header-top.php', 'template-parts/part/popup-login.php' ) as $relative_file ) {
			$this->assertStringContainsString( '\\Fold\\Theme_Service::get_login_link_text()', $this->file_contents( $root . '/' . $relative_file ), $relative_file . ' must call get_login_link_text()' );
		}

		// The bootstrap theme, menu mode and login link text theme mods
		// are now interpreted by Theme_Service, not by the templates.
		foreach ( array( 'header.php', 'footer.php' ) as $relative_file ) {
			$this->assertStringNotContainsString( "get_theme_mod( 'bootstrap_theme'", $this->file_contents( $root . '/' . $relative_file ), $relative_file . ' must not read the bootstrap_theme mod itself' );
		}
		foreach ( array( 'template-parts/part/nav-header-top.php', 'template-parts/part/nav-no-header-top.php', 'template-parts/part/nav-header-bottom.php' ) as $relative_file ) {
			$this->assertStringNotContainsString( "get_theme_mod( 'menu_mode'", $this->file_contents( $root . '/' . $relative_file ), $relative_file . ' must not read the menu_mode mod itself' );
		}
		foreach ( array( 'template-parts/part/nav-header-top.php', 'template-parts/part/nav-no-header-top.php', 'template-parts/part/popup-login.php' ) as $relative_file ) {
			$this->assertStringNotContainsString( "get_theme_mod( 'login_link_text'", $this->file_contents( $root . '/' . $relative_file ), $relative_file . ' must not read the login_link_text mod itself' );
		}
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
			$source = $this->file_contents( $file );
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
