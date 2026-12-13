<?php
/**
 * Tests for the Customizer classes: Fold\Customizer_Service,
 * Fold\Customizer and Fold\Customizer_Library_Content.
 *
 * These tests need no WordPress install: the stubbed
 * WP_Customize_Manager in tests/bootstrap.php records every setting,
 * control and section the registration code adds.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for the Customizer classes.
 */
final class CustomizerTest extends FoldTestCase {

	/**
	 * Customizer_Service::__construct() (via register_hooks()) wires
	 * the customize_register and customize_preview_init actions.
	 *
	 * @return void
	 */
	public function test_customizer_service_register_hooks(): void {
		$before  = $this->hook_count();
		$service = new \Fold\Customizer_Service();
		$tags    = $this->hook_tags_since( $before );
		$this->assertContains( 'customize_register', $tags );
		$this->assertContains( 'customize_preview_init', $tags );

		// register_hooks() is the method the constructor calls, so
		// invoking it again records the same hooks a second time.
		$service->register_hooks();
		$tags = $this->hook_tags_since( $before );
		$this->assertSame( 2, count( array_keys( $tags, 'customize_register', true ) ) );
		$this->assertSame( 2, count( array_keys( $tags, 'customize_preview_init', true ) ) );
	}

	/**
	 * The Customizer_Service sanitizers implement the former static
	 * Customizer callbacks.
	 *
	 * @return void
	 */
	public function test_customizer_service_sanitizers(): void {
		$service = new \Fold\Customizer_Service();

		$this->assertTrue( $service->sanitize_checkbox( true ) );
		$this->assertFalse( $service->sanitize_checkbox( false ) );

		foreach ( array( 'Login', 'Customer Panel', 'Customer Login', 'Management', 'Administration' ) as $valid ) {
			$this->assertSame( $valid, $service->sanitize_login_link_texts( $valid ) );
		}
		$this->assertSame( 'Login', $service->sanitize_login_link_texts( 'Not A Real Text' ) );

		$this->assertSame( 'text', $service->sanitize_text( '  text  ' ) );

		foreach ( array( 'WordPress', 'WooCommerce', 'WHMCS' ) as $valid_system ) {
			$this->assertSame( $valid_system, $service->sanitize_login_form_systems( $valid_system ) );
		}
		$this->assertSame( 'WordPress', $service->sanitize_login_form_systems( 'Something Else' ) );

		$setting = new \WP_Customize_Setting( new \WP_Customize_Manager(), 'default_header_background', array( 'default' => 'default.png' ) );
		$this->assertSame( 'header.png', $service->sanitize_image( 'header.png', $setting ) );
		$this->assertSame( 'photo.jpg', $service->sanitize_image( 'photo.jpg', $setting ) );
		$this->assertSame( 'photo.jpeg', $service->sanitize_image( 'photo.jpeg', $setting ) );
		$this->assertSame( 'anim.gif', $service->sanitize_image( 'anim.gif', $setting ) );
		$this->assertSame( 'default.png', $service->sanitize_image( 'shell.php', $setting ) );
		$this->assertSame( 'default.png', $service->sanitize_image( 'notes.txt', $setting ) );
	}

	/**
	 * The static Customizer sanitizers delegate to the service and
	 * behave identically.
	 *
	 * @return void
	 */
	public function test_customizer_static_sanitizers_delegate_to_service(): void {
		$this->assertTrue( \Fold\Customizer::sanitize_checkbox( true ) );
		$this->assertFalse( \Fold\Customizer::sanitize_checkbox( false ) );
		$this->assertSame( 'Management', \Fold\Customizer::sanitize_login_link_texts( 'Management' ) );
		$this->assertSame( 'Login', \Fold\Customizer::sanitize_login_link_texts( 'Bogus' ) );
		$this->assertSame( 'text', \Fold\Customizer::sanitize_text( '  text  ' ) );
		$this->assertSame( 'WHMCS', \Fold\Customizer::sanitize_login_form_systems( 'WHMCS' ) );
		$this->assertSame( 'WordPress', \Fold\Customizer::sanitize_login_form_systems( 'Bogus' ) );

		$setting = new \WP_Customize_Setting( new \WP_Customize_Manager(), 'default_header_background', array( 'default' => 'fallback.png' ) );
		$this->assertSame( 'ok.png', \Fold\Customizer::sanitize_image( 'ok.png', $setting ) );
		$this->assertSame( 'fallback.png', \Fold\Customizer::sanitize_image( 'bad.svg', $setting ) );
	}

	/**
	 * Customizer::register() adds every theme setting, control and
	 * section, and switches the core settings to postMessage.
	 *
	 * @return void
	 */
	public function test_customizer_register_adds_settings_controls_and_sections(): void {
		$manager = new \WP_Customize_Manager();
		\Fold\Customizer::register( $manager );

		$expected_settings = array(
			'light_primary_color'       => '#0d6efd',
			'dark_primary_color'        => '#3090ff',
			'bootstrap_theme'           => 'light',
			'menu_mode'                 => 'mega-menu',
			'display_login_link'        => 'false',
			'login_link_text'           => 'Login',
			'login_form_system'         => 'WordPress',
			'whmcs_url'                 => 'https://panel.dedidata.com',
			'display_search_icon'       => 'yes',
			'header_text_change_content' => '',
			'display_featured_in_header' => 'no',
			'enable_pwa'                => 'true',
		);
		foreach ( $expected_settings as $id => $default ) {
			$this->assertArrayHasKey( $id, $manager->settings, 'Setting ' . $id . ' is registered' );
			$this->assertSame( $default, $manager->settings[ $id ]->default, 'Default for ' . $id );
			$this->assertSame( 'theme_mod', $manager->settings[ $id ]->type );
		}
		$this->assertStringContainsString( 'header-bg.webp', (string) $manager->settings['default_header_background']->default );
		$this->assertSame( '\Fold\Customizer::sanitize_checkbox', $manager->settings['enable_pwa']->sanitize_callback );
		$this->assertSame( 'postMessage', $manager->settings['enable_pwa']->transport );
		$this->assertSame( 'sanitize_hex_color', $manager->settings['light_primary_color']->sanitize_callback );
		$this->assertSame( '\Fold\Customizer::sanitize_login_link_texts', $manager->settings['login_link_text']->sanitize_callback );
		$this->assertSame( '\Fold\Customizer::sanitize_text', $manager->settings['bootstrap_theme']->sanitize_callback );
		$this->assertSame( '\Fold\Customizer::sanitize_image', $manager->settings['default_header_background']->sanitize_callback );

		// Plugin-gated settings stay off without their plugins.
		$this->assertArrayNotHasKey( 'display_visits', $manager->settings );
		$this->assertArrayNotHasKey( 'display_cart_icon', $manager->settings );

		foreach ( array( 'fold-options', 'fold-login-form-options', 'fold-site-settings' ) as $section ) {
			$this->assertArrayHasKey( $section, $manager->sections, 'Section ' . $section . ' is registered' );
		}

		$this->assertInstanceOf( 'WP_Customize_Color_Control', $manager->controls['light_primary_color'] );
		$this->assertInstanceOf( 'WP_Customize_Color_Control', $manager->controls['dark_primary_color'] );
		$this->assertInstanceOf( 'WP_Customize_Upload_Control', $manager->controls['default_header_background'] );
		$this->assertInstanceOf( 'Fold\\Customizer_Library_Content', $manager->controls['header_text_change_content'] );

		$this->assertSame( 'select', $manager->controls['bootstrap_theme']->type );
		$this->assertArrayHasKey( 'light-only', $manager->controls['bootstrap_theme']->args['choices'] );
		$this->assertArrayHasKey( 'dark-only', $manager->controls['bootstrap_theme']->args['choices'] );
		$this->assertSame( array( 'mega-menu', 'normal-menu' ), array_keys( $manager->controls['menu_mode']->args['choices'] ) );
		$this->assertSame( 'checkbox', $manager->controls['display_login_link']->type );
		$this->assertSame(
			array( 'Login', 'Customer Panel', 'Customer Login', 'Management', 'Administration' ),
			array_keys( $manager->controls['login_link_text']->args['choices'] )
		);
		$this->assertSame(
			array( 'WordPress', 'WooCommerce', 'WHMCS' ),
			array_keys( $manager->controls['login_form_system']->args['choices'] )
		);
		$this->assertSame( 'text', $manager->controls['whmcs_url']->type );
		$this->assertSame( array( 'no', 'yes' ), array_keys( $manager->controls['display_search_icon']->args['choices'] ) );
		$this->assertSame( 'checkbox', $manager->controls['enable_pwa']->type );
		$this->assertSame( 'fold-site-settings', $manager->controls['enable_pwa']->section );

		// Core settings are switched to live preview.
		$this->assertSame( 'postMessage', $manager->get_setting( 'blogname' )->transport );
		$this->assertSame( 'postMessage', $manager->get_setting( 'blogdescription' )->transport );
		$this->assertSame( 'postMessage', $manager->get_setting( 'header_textcolor' )->transport );
		$this->assertSame( 'ffffff', $manager->get_setting( 'header_textcolor' )->default );
		$this->assertSame( 'postMessage', $manager->get_setting( 'background_color' )->transport );
		$this->assertSame( 'ffffff', $manager->get_setting( 'background_color' )->default );
	}

	/**
	 * Customizer_Service::register() delegates to Customizer::register().
	 *
	 * @return void
	 */
	public function test_customizer_service_register_delegates(): void {
		$manager = new \WP_Customize_Manager();
		$service = new \Fold\Customizer_Service();
		$service->register( $manager );
		$this->assertArrayHasKey( 'bootstrap_theme', $manager->settings );
		$this->assertArrayHasKey( 'enable_pwa', $manager->settings );
		$this->assertArrayHasKey( 'fold-options', $manager->sections );
	}

	/**
	 * live_preview() (static and service) enqueues the Customizer
	 * preview script.
	 *
	 * @return void
	 */
	public function test_live_preview_enqueues_preview_script(): void {
		\Fold\Customizer::live_preview();
		$scripts = $GLOBALS['fold_stub_enqueued_scripts'];
		$this->assertArrayHasKey( 'fold-theme-customizer', $scripts );
		$this->assertStringEndsWith( '/assets/js/theme-customizer.js', $scripts['fold-theme-customizer']['src'] );
		$this->assertSame( array( 'jquery', 'customize-preview' ), $scripts['fold-theme-customizer']['deps'] );
		$this->assertSame( '1.2.3', $scripts['fold-theme-customizer']['ver'] );
		$this->assertTrue( $scripts['fold-theme-customizer']['args']['in_footer'] );

		$this->reset_stub_state();
		$service = new \Fold\Customizer_Service();
		$service->live_preview();
		$this->assertArrayHasKey( 'fold-theme-customizer', $GLOBALS['fold_stub_enqueued_scripts'] );
	}

	/**
	 * Customizer_Library_Content::render_content() prints the title,
	 * optional content and description for the 'content' type, an
	 * <hr> for the 'divider' type and nothing otherwise.
	 *
	 * @return void
	 */
	public function test_library_content_render_content(): void {
		$manager = new \WP_Customize_Manager();

		$control                    = new \Fold\Customizer_Library_Content(
			$manager,
			'heading',
			array(
				'type'        => 'content',
				'label'       => 'Heading Text',
				'description' => 'Heading description.',
				'input_attrs' => array(
					'content' => '<p>Body content</p>',
					|divider' => true,
				),
			)
		);
		$output = $this->capture_output(
			function () use ( $control ) {
				$control->render_content();
			}
		);
		$this->assertStringContainsString( '<span class="customize-control-title">Heading Text</span>', $output );
		$this->assertStringContainsString( '<p>Body content</p>', $output );
		$this->assertStringContainsString( '<span class="description customize-control-description">Heading description.</span>', $output );
		$this->assertStringContainsString( '<hr>', $output );

		$plain = new \Fold\Customizer_Library_Content(
			$manager,
			'plain',
			array(
				'type'        => 'content',
				'label'       => 'Only Label',
				'description' => 'Only description.',
			)
		);
		$output = $this->capture_output(
			function () use ( $plain ) {
				$plain->render_content();
			}
		);
		$this->assertStringContainsString( 'Only Label', $output );
		$this->assertStringNotContainsString( '<hr>', $output );

		$divider = new \Fold\Customizer_Library_Content( $manager, 'divider', array( 'type' => 'divider' ) );
		$output  = $this->capture_output(
			function () use ( $divider ) {
				$divider->render_content();
			}
		);
		$this->assertSame( '<hr>', $output );

		$other = new \Fold\Customizer_Library_Content( $manager, 'other', array( 'type' => 'text' ) );
		$output = $this->capture_output(
			function () use ( $other ) {
				$other->render_content();
			}
		);
		$this->assertSame( '', $output );
	}
}
