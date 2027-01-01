<?php
/**
 * Contains methods for customizing the theme customization screen.
 *
 * @package Fold
 * @link http://codex.wordpress.org/Theme_Customization_API
 */

namespace Fold;

/**
 * Class Customizer
 */
final class Customizer {

	/**
	 * Used to declare a static variable that retains its value across function calls.
	 *
	 * @var array<string> $login_form_systems
	 */
	private static $login_form_systems = array(
		'WordPress'   => 'WordPress',
		'WooCommerce' => 'WooCommerce',
	);

	/**
	 * Login form systems: WordPress and WooCommerce; Pro adds others with `fold_login_form_systems` (ADR-0063).
	 *
	 * @return array<string, string>
	 */
	public static function login_form_systems(): array {
		$systems = apply_filters( 'fold_login_form_systems', self::$login_form_systems );
		$systems = is_array( $systems ) ? $systems : self::$login_form_systems;
		$clean   = array();
		foreach ( $systems as $key => $label ) {
			if ( is_string( $key ) && is_string( $label ) ) {
				$clean[ $key ] = $label;
			}
		}
		return $clean;
	}

	/**
	 * This hooks into 'customize_register' (available as of WP 3.4) and allows
	 * you to add new sections and controls to the Theme Customize screen.
	 *
	 * Note: To enable instant preview, we have to actually write a bit of custom
	 * javascript. See live_preview() for more.
	 *
	 * @see add_action('customize_register',$func)
	 * @param \WP_Customize_Manager $wp_customize WP Customize Manager.
	 * @return void Return nothing
	 * @link http://ottopress.com/2012/how-to-leverage-the-theme-customizer-in-your-own-themes/
	 */
	public static function register( \WP_Customize_Manager $wp_customize ): void {

		$wp_customize->add_setting(
			'light_primary_color',
			array(
				// Default setting/value to save.
				'default'           => '#0d6efd',
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				'transport'         => 'refresh',
				'sanitize_callback' => 'sanitize_hex_color',
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
			)
		);

		$wp_customize->add_control(
			new \WP_Customize_Color_Control(
				$wp_customize,
				'light_primary_color',
				array(
					'label'    => esc_html__( 'Primary Theme Color for Light Mode', 'fold' ),
					'section'  => 'colors',
					'settings' => 'light_primary_color',
					'priority' => 10,
				)
			)
		);

		$wp_customize->add_setting(
			'dark_primary_color',
			array(
				// Default setting/value to save.
				'default'           => '#3090ff',
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				'transport'         => 'refresh',
				'sanitize_callback' => 'sanitize_hex_color',
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
			)
		);

		$wp_customize->add_control(
			new \WP_Customize_Color_Control(
				$wp_customize,
				'dark_primary_color',
				array(
					'label'    => esc_html__( 'Primary Theme Color for Dark Mode', 'fold' ),
					'section'  => 'colors',
					'settings' => 'dark_primary_color',
					'priority' => 10,
				)
			)
		);

		// Accessible primary shades (ADR-0125): links, outline buttons and solid button backgrounds use the nearest
		// shade of the primary color with WCAG AA contrast unless the owner asks for the exact color.
		$wp_customize->add_setting(
			'fold_exact_primary_color',
			array(
				'default'           => false,
				'type'              => 'theme_mod',
				'capability'        => 'edit_theme_options',
				'transport'         => 'refresh',
				'sanitize_callback' => '\Fold\Customizer::sanitize_checkbox',
			)
		);

		$wp_customize->add_control(
			'fold_exact_primary_color',
			array(
				'section'     => 'colors',
				'priority'    => 11,
				'type'        => 'checkbox',
				'label'       => esc_html__( 'Use exact primary color (may reduce contrast)', 'fold' ),
				'description' => esc_html__( 'By default, links and buttons use the nearest shade of the primary color that is easy to read (WCAG AA contrast). Check this to use the exact color everywhere.', 'fold' ),
			)
		);

		// Redesign phase 2 (ADR-0126): body-colored titles and sidebar links by default; this brings back the primary color.
		$wp_customize->add_setting(
			'fold_primary_titles',
			array(
				'default'           => false,
				'type'              => 'theme_mod',
				'capability'        => 'edit_theme_options',
				'transport'         => 'refresh',
				'sanitize_callback' => '\Fold\Customizer::sanitize_checkbox',
			)
		);

		$wp_customize->add_control(
			'fold_primary_titles',
			array(
				'section'     => 'colors',
				'priority'    => 12,
				'type'        => 'checkbox',
				'label'       => esc_html__( 'Color titles and sidebar links with the primary color', 'fold' ),
				'description' => esc_html__( 'By default, post titles in listings, sidebar links and tags use the text color and turn to the primary color on hover. Check this for the earlier look.', 'fold' ),
			)
		);

		$wp_customize->add_setting(
			// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
			'bootstrap_theme',
			array(
				// Default setting/value to save.
				'default'           => 'light',
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				'sanitize_callback' => '\Fold\Customizer::sanitize_bootstrap_theme',
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
			)
		);

		/*
		Supports basic input types `text`, `checkbox`, `textarea`, `radio`, `select` and `dropdown-pages`.
		Additional input types such as `email`, `url`, `number`, `hidden` and `date` are supported implicitly.
		*/
		$wp_customize->add_control(
			new \WP_Customize_Control(
				// Pass the $wp_customize object (required).
				$wp_customize,
				// Set a unique ID for the control.
				'bootstrap_theme',
				array(
					// Admin-visible name of the control.
					'label'       => esc_html__( 'Select Theme', 'fold' ),
					'description' => esc_html__( 'Using this option you can change the theme colors', 'fold' ),
					// Which setting to load and manipulate (serialized is okay).
					'setting'     => 'bootstrap_theme',
					// Determines the order this control appears in for the specified section.
					'priority'    => 9,
					// ID of the section this control should render in (can be one of yours, or a WordPress default section).
					'section'     => 'colors',
					'type'        => 'select',
					'choices'     => array(
						'light'      => esc_html__( 'Default Light - User Switchable', 'fold' ),
						'dark'       => esc_html__( 'Default Dark - User Switchable', 'fold' ),
						'light-only' => esc_html__( 'Light Only', 'fold' ),
						'dark-only'  => esc_html__( 'Dark Only', 'fold' ),
					),
				)
			)
		);

		$wp_customize->add_section(
			'fold-options',
			array(
				// Visible title of section.
				'title'       => esc_html__( 'Theme Options', 'fold' ),
				// Determines what order this appears in.
				'priority'    => 20,
				// Capability needed to tweak.
				'capability'  => 'edit_theme_options',
				// Descriptive tooltip.
				'description' => esc_html__( 'Allows you to customize settings for Theme.', 'fold' ),
			)
		);

		$wp_customize->add_setting(
			// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
			'menu_mode',
			array(
				// Default setting/value to save.
				'default'           => 'mega-menu',
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				'sanitize_callback' => '\Fold\Customizer::sanitize_menu_mode',
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
			)
		);

		/*
		Supports basic input types `text`, `checkbox`, `textarea`, `radio`, `select` and `dropdown-pages`.
		Additional input types such as `email`, `url`, `number`, `hidden` and `date` are supported implicitly.
		*/
		$wp_customize->add_control(
			new \WP_Customize_Control(
				// Pass the $wp_customize object (required).
				$wp_customize,
				// Set a unique ID for the control.
				'menu_mode',
				array(
					// Admin-visible name of the control.
					'label'       => esc_html__( 'Select Menu Mode', 'fold' ),
					'description' => esc_html__( 'Using this option you can change the menu mode', 'fold' ),
					// Which setting to load and manipulate (serialized is okay).
					'setting'     => 'menu_mode',
					// Determines the order this control appears in for the specified section.
					'priority'    => 10,
					// ID of the section this control should render in (can be one of yours, or a WordPress default section).
					'section'     => 'fold-options',
					'type'        => 'select',
					'choices'     => array(
						'mega-menu'   => esc_html__( 'Mega Menu', 'fold' ),
						'normal-menu' => esc_html__( 'Normal Menu', 'fold' ),
					),
				)
			)
		);

		// Shows the count a statistics plugin records; the theme tracks nothing (ADR-0065).
		if ( Template_Tags::visit_count_available() ) {
			$wp_customize->add_setting(
				// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
				'display_visits',
				array(
					// Default setting/value to save.
					'default'           => true,
					// Is this an 'option' or a 'theme_mod'?
					'type'              => 'theme_mod',
					// Optional. Special permissions for accessing this setting.
					'capability'        => 'edit_theme_options',
					// Theme features required to support the panel. Default is none.
					'theme_supports'    => array(),
					// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
					'transport'         => 'refresh',
					// 'validate_callback' => '',
					'sanitize_callback' => '\Fold\Customizer::sanitize_checkbox',
					'dirty'             => false,
				)
			);

			/*
			Supports basic input types `text`, `checkbox`, `textarea`, `radio`, `select` and `dropdown-pages`.
			Additional input types such as `email`, `url`, `number`, `hidden` and `date` are supported implicitly.
			*/
			$wp_customize->add_control(
				new \WP_Customize_Control(
					// Pass the $wp_customize object (required).
					$wp_customize,
					// Set a unique ID for the control.
					'display_visits',
					array(
						// Which setting to load and manipulate (serialized is okay).
						'setting'        => 'display_visits',
						// Optional. Special permissions for accessing this setting.
						'capability'     => 'edit_theme_options',
						// Determines the order this control appears in for the specified section , Default: 10.
						'priority'       => 13,
						// ID of the section this control should render in (can be one of yours, or a WordPress default section).
						'section'        => 'fold-options',
						// Admin-visible name of the control.
						'label'          => esc_html__( 'Display visits?', 'fold' ),
						'description'    => esc_html__( 'Display number of visits in pages and posts', 'fold' ),
						// List of custom input attributes for control output, where attribute names are the keys and values are the values.
						'input_attrs'    => array(),
						// Not used for 'checkbox', 'radio', 'select', 'textarea', or 'dropdown-pages' control types. Default empty array.
						// (bool) Show UI for adding new content, currently only used for the dropdown-pages control. Default false.
						'allow_addition' => false,
						// Control type. Core controls include 'text', 'checkbox', 'textarea', 'radio', 'select', and 'dropdown-pages'.
						'type'           => 'checkbox',
						// Additional input types such as 'email', 'url', 'number', 'hidden', and 'date' are supported implicitly. Default 'text'.

						/*
						'choices'        => array(
							// List of choices for 'radio' or 'select' type controls
							'yes'   => esc_html__( 'Yes', 'fold' ),
							'no'    => esc_html__( 'No', 'fold' ),
						),
						*/
					)
				)
			);
		}//end if

		$wp_customize->add_setting(
			// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
			'popup_window',
			array(
				// Default setting/value to save.
				'default'           => 'no',
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
				'sanitize_callback' => '\Fold\Customizer::sanitize_popup_window',
			)
		);

		/*
		Supports basic input types `text`, `checkbox`, `textarea`, `radio`, `select` and `dropdown-pages`.
		Additional input types such as `email`, `url`, `number`, `hidden` and `date` are supported implicitly.
		*/
		$wp_customize->add_control(
			new \WP_Customize_Control(
				// Pass the $wp_customize object (required).
				$wp_customize,
				// Set a unique ID for the control.
				'popup_window',
				array(
					// Admin visible name of the control.
					'label'       => esc_html__( 'Open popup window for admin', 'fold' ),
					'description' => esc_html__( 'Temporary Open popup window for admin, This is suitable when you are designing something in popup window. Note: You should have a widget in the popup window widget area to appear it in popup window.', 'fold' ),
					// Which setting to load and manipulate (serialized is okay).
					'setting'     => 'popup_window',
					// Determines the order this control appears in for the specified section.
					'priority'    => 11,
					// ID of the section this control should render in (can be one of yours, or a WordPress default section).
					'section'     => 'fold-options',
					'type'        => 'select',
					'choices'     => array(
						'no'  => esc_html__( 'No', 'fold' ),
						'yes' => esc_html__( 'Yes', 'fold' ),
					),
				)
			)
		);

		$wp_customize->add_section(
			'fold-login-form-options',
			array(
				// Visible title of section.
				'title'       => esc_html__( 'Popup Login Form', 'fold' ),
				// Determines what order this appears in.
				'priority'    => 22,
				// Capability needed to tweak.
				'capability'  => 'edit_theme_options',
				// Descriptive tooltip.
				'description' => esc_html__( 'Allows you to customize login link and login form.', 'fold' ),
			)
		);

		$wp_customize->add_setting(
			// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
			'display_login_link',
			array(
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				// Theme features required to support the panel. Default is none.
				'theme_supports'    => array(),
				// Default value for the setting. Default is empty string.
				'default'           => 'false',
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
				'transport'         => 'refresh',
				'sanitize_callback' => '\Fold\Customizer::sanitize_checkbox',
				'dirty'             => false,
			)
		);

		$wp_customize->add_control(
			new \WP_Customize_Control(
				// Pass the $wp_customize object (required).
				$wp_customize,
				// Set a unique ID for the control.
				'display_login_link',
				array(
					// Which setting to load and manipulate (serialized is okay).
					'setting'        => 'display_login_link',
					// Optional. Special permissions for accessing this setting.
					'capability'     => 'edit_theme_options',
					// Determines the order this control appears in for the specified section , Default: 10.
					'priority'       => 11,
					// ID of the section this control should render in (can be one of yours, or a WordPress default section).
					'section'        => 'fold-login-form-options',
					// Admin-visible name of the control.
					'label'          => esc_html__( 'Display login link?', 'fold' ),
					'description'    => esc_html__( 'Display a link on top menu for login user', 'fold' ),
					// List of custom input attributes for control output, where attribute names are the keys and values are the values.
					'input_attrs'    => array(),
					// Not used for 'checkbox', 'radio', 'select', 'textarea', or 'dropdown-pages' control types. Default empty array.
					// (bool) Show UI for adding new content, currently only used for the dropdown-pages control. Default false.
					'allow_addition' => false,
					// Control type. Core controls include 'text', 'checkbox', 'textarea', 'radio', 'select', and 'dropdown-pages'.
					'type'           => 'checkbox',
					// Additional input types such as 'email', 'url', 'number', 'hidden', and 'date' are supported implicitly. Default 'text'.

					/*
					'choices'           => array(
						// List of choices for 'radio' or 'select' type controls
						'yes'   => esc_html__( 'Yes', 'fold' ),
						'no'    => esc_html__( 'No', 'fold' ),
					),
					*/
				)
			)
		);

		$wp_customize->add_setting(
			// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
			'login_link_text',
			array(
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				// Theme features required to support the panel. Default is none.
				'theme_supports'    => array(),
				// Default value for the setting. Default is empty string.
				'default'           => 'Login',
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
				'transport'         => 'refresh',
				// 'validate_callback' => '',
				'sanitize_callback' => '\Fold\Customizer::sanitize_login_link_texts',
				'dirty'             => false,
			)
		);

		$wp_customize->add_control(
			new \WP_Customize_Control(
				// Pass the $wp_customize object (required).
				$wp_customize,
				// Set a unique ID for the control.
				'login_link_text',
				array(
					// Which setting to load and manipulate (serialized is okay).
					'setting'        => 'login_link_text',
					// Optional. Special permissions for accessing this setting.
					'capability'     => 'edit_theme_options',
					// Determines the order this control appears in for the specified section , Default: 10.
					'priority'       => 12,
					// ID of the section this control should render in (can be one of yours, or a WordPress default section).
					'section'        => 'fold-login-form-options',
					// Admin-visible name of the control.
					'label'          => esc_html__( 'Login link text', 'fold' ),
					'description'    => esc_html__( 'Please select the login link text', 'fold' ),
					// List of custom input attributes for control output, where attribute names are the keys and values are the values.
					'input_attrs'    => array(),
					// Not used for 'checkbox', 'radio', 'select', 'textarea', or 'dropdown-pages' control types. Default empty array.
					// (bool) Show UI for adding new content, currently only used for the dropdown-pages control. Default false.
					'allow_addition' => false,
					// Control type. Core controls include 'text', 'checkbox', 'textarea', 'radio', 'select', and 'dropdown-pages'.
					'type'           => 'select',
					// Additional input types such as 'email', 'url', 'number', 'hidden', and 'date' are supported implicitly. Default 'text'.
					// List of choices for 'radio' or 'select' type controls.
					'choices'        => FOLD()::login_link_texts(),
				)
			)
		);

		$wp_customize->add_setting(
			// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
			'login_form_system',
			array(
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				// Theme features required to support the panel. Default is none.
				'theme_supports'    => array(),
				// Default value for the setting. Default is empty string.
				'default'           => 'WordPress',
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
				'transport'         => 'refresh',
				// 'validate_callback' => '',
				'sanitize_callback' => '\Fold\Customizer::sanitize_login_form_systems',
				'dirty'             => false,
			)
		);

		$wp_customize->add_control(
			new \WP_Customize_Control(
				// Pass the $wp_customize object (required).
				$wp_customize,
				// Set a unique ID for the control.
				'login_form_system',
				array(
					// Which setting to load and manipulate (serialized is okay).
					'setting'        => 'login_form_system',
					// Optional. Special permissions for accessing this setting.
					'capability'     => 'edit_theme_options',
					// Determines the order this control appears in for the specified section , Default: 10.
					'priority'       => 13,
					// ID of the section this control should render in (can be one of yours, or a WordPress default section).
					'section'        => 'fold-login-form-options',
					// Admin-visible name of the control.
					'label'          => esc_html__( 'Login form system', 'fold' ),
					'description'    => esc_html__( 'Please select the login form system', 'fold' ),
					// Not used for 'checkbox', 'radio', 'select', 'textarea', or 'dropdown-pages' control types. Default empty array.
					// (bool) Show UI for adding new content, currently only used for the dropdown-pages control. Default false.
					'allow_addition' => false,
					// 'active_callback' => '',
					// Control type. Core controls include 'text', 'checkbox', 'textarea', 'radio', 'select', and 'dropdown-pages'.
					'type'           => 'select',
					// Additional input types such as 'email', 'url', 'number', 'hidden', and 'date' are supported implicitly. Default 'text'.
					// List of choices for 'radio' or 'select' type controls.
					'choices'        => self::login_form_systems(),
				)
			)
		);

		$wp_customize->add_setting(
			// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
			'display_search_icon',
			array(
				// Default setting/value to save.
				'default'           => 'yes',
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
				'sanitize_callback' => '\Fold\Customizer::sanitize_yes_no',
			)
		);

		/*
		Supports basic input types `text`, `checkbox`, `textarea`, `radio`, `select` and `dropdown-pages`.
		Additional input types such as `email`, `url`, `number`, `hidden` and `date` are supported implicitly.
		*/
		$wp_customize->add_control(
			new \WP_Customize_Control(
				// Pass the $wp_customize object (required).
				$wp_customize,
				// Set a unique ID for the control.
				'display_search_icon',
				array(
					// Admin visible name of the control.
					'label'       => esc_html__( 'Display search icon', 'fold' ),
					'description' => esc_html__( 'Display search icon on top menu bar', 'fold' ),
					// Which setting to load and manipulate (serialized is okay).
					'setting'     => 'display_search_icon',
					// Determines the order this control appears in for the specified section.
					'priority'    => 15,
					// ID of the section this control should render in (can be one of yours, or a WordPress default section).
					'section'     => 'fold-login-form-options',
					'type'        => 'select',
					'choices'     => array(
						'no'  => esc_html__( 'No', 'fold' ),
						'yes' => esc_html__( 'Yes', 'fold' ),
					),
				)
			)
		);

		if ( class_exists( 'WooCommerce' ) ) {
			$wp_customize->add_setting(
				// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
				'display_cart_icon',
				array(
					// Default setting/value to save.
					'default'           => 'yes',
					// Is this an 'option' or a 'theme_mod'?
					'type'              => 'theme_mod',
					// Optional. Special permissions for accessing this setting.
					'capability'        => 'edit_theme_options',
					// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
					'sanitize_callback' => '\Fold\Customizer::sanitize_yes_no',
				)
			);

			/*
			Supports basic input types `text`, `checkbox`, `textarea`, `radio`, `select` and `dropdown-pages`.
			Additional input types such as `email`, `url`, `number`, `hidden` and `date` are supported implicitly.
			*/
			$wp_customize->add_control(
				new \WP_Customize_Control(
					// Pass the $wp_customize object (required).
					$wp_customize,
					// Set a unique ID for the control.
					'display_cart_icon',
					array(
						// Admin visible name of the control.
						'label'       => esc_html__( 'Display cart icon', 'fold' ),
						'description' => esc_html__( 'Display WooCommerce Cart icon on top menu bar', 'fold' ),
						// Which setting to load and manipulate (serialized is okay).
						'setting'     => 'display_cart_icon',
						// Determines the order this control appears in for the specified section.
						'priority'    => 16,
						// ID of the section this control should render in (can be one of yours, or a WordPress default section).
						'section'     => 'fold-login-form-options',
						'type'        => 'select',
						'choices'     => array(
							'no'  => esc_html__( 'No', 'fold' ),
							'yes' => esc_html__( 'Yes', 'fold' ),
						),
					)
				)
			);
		}//end if

		$wp_customize->add_setting(
			// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
			'header_text_change_content',
			array(
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				// Theme features required to support the panel. Default is none.
				'theme_supports'    => array(),
				// Default value for the setting. Default is empty string.
				'default'           => '',
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
				'transport'         => 'refresh',
				// 'validate_callback' => '',
				'sanitize_callback' => '\Fold\Customizer::sanitize_text',
				'dirty'             => false,
			)
		);

		$wp_customize->add_control(
			new \Fold\Customizer_Library_Content(
				$wp_customize,
				'header_text_change_content',
				array(
					// Which setting to load and manipulate (serialized is okay).
					'setting'     => 'header_text_change_content',
					// ID of the section this control should render in (can be one of yours, or a WordPress default section).
					'section'     => 'header_image',
					// Optional. Special permissions for accessing this setting.
					'capability'  => 'edit_theme_options',
					// Determines the order this control appears in for the specified section , Default: 10.
					'priority'    => 10,
					// Admin visible name of the control.
					'label'       => sprintf(
						'<span style="color: red">%s</span>',
						esc_html__( 'How to modify frontpage header texts?', 'fold' )
					),
					'description' => '<p>' . esc_html__( 'After adding header images here, edit the title, subtitle, text and link of each slide in the Header Slides section.', 'fold' ) . '</p>',
					// Control type. Core controls include 'text', 'checkbox', 'textarea', 'radio', 'select', and 'dropdown-pages'.
					'type'        => 'content',
				)
			)
		);

		$wp_customize->add_setting(
			// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
			'display_featured_in_header',
			array(
				// Default setting/value to save.
				'default'           => 'no',
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
				'sanitize_callback' => '\Fold\Customizer::sanitize_yes_no',
			)
		);

		/*
		Supports basic input types `text`, `checkbox`, `textarea`, `radio`, `select` and `dropdown-pages`.
		Additional input types such as `email`, `url`, `number`, `hidden` and `date` are supported implicitly.
		*/
		$wp_customize->add_control(
			new \WP_Customize_Control(
				// Pass the $wp_customize object (required).
				$wp_customize,
				// Set a unique ID for the control.
				'display_featured_in_header',
				array(
					// Admin-visible name of the control.
					'label'       => esc_html__( 'Display featured image in header', 'fold' ),
					'description' => esc_html__( 'To display the featured image of the post/page in header area, Select this option to Yes! So your selected image will be display in header area as background for that post/page', 'fold' ),
					// Which setting to load and manipulate (serialized is okay).
					'setting'     => 'display_featured_in_header',
					// Determines the order this control appears in for the specified section.
					'priority'    => 11,
					// ID of the section this control should render in (can be one of yours, or a WordPress default section).
					'section'     => 'header_image',
					'type'        => 'select',
					'choices'     => array(
						'no'  => esc_html__( 'No', 'fold' ),
						'yes' => esc_html__( 'Yes', 'fold' ),
					),
				)
			)
		);

		$wp_customize->add_setting(
			// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
			'default_header_background',
			array(
				// Default setting/value to save.
				'default'           => get_theme_file_uri( '/assets/images/header-bg.webp' ),
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
				'sanitize_callback' => '\Fold\Customizer::sanitize_image',
			)
		);
		$wp_customize->add_control(
			new \WP_Customize_Upload_Control(
				// Pass the $wp_customize object (required).
				$wp_customize,
				// Set a unique ID for the control.
				'default_header_background',
				array(
					// Admin-visible name of the control.
					'label'       => esc_html__( 'Default header background image', 'fold' ),
					'description' => '<p style="text-align: justify">' . esc_html__( 'if you like to change default header background image for all pages, you can select an image here.', 'fold' ) . '</p>',
					// Which setting to load and manipulate (serialized is okay).
					'setting'     => 'default_header_background',
					// Determines the order this control appears in for the specified section.
					'priority'    => 12,
					// ID of the section this control should render in (can be one of yours, or a WordPress default section).
					'section'     => 'header_image',
				)
			)
		);

		$wp_customize->add_section(
			'fold-site-settings',
			array(
				// Visible title of section.
				'title'       => esc_html__( 'Site Settings', 'fold' ),
				// Determines what order this appears in.
				'priority'    => 21,
				// Capability needed to tweak.
				'capability'  => 'edit_theme_options',
				// Descriptive tooltip.
				'description' => esc_html__( 'Allows you to customize site settings.', 'fold' ),
			)
		);

		$wp_customize->add_setting(
			// No need to use a SERIALIZED name, as `theme_mod` settings already live under one db record.
			'enable_pwa',
			array(
				// Is this an 'option' or a 'theme_mod'?
				'type'              => 'theme_mod',
				// Optional. Special permissions for accessing this setting.
				'capability'        => 'edit_theme_options',
				// Theme features required to support the panel. Default is none.
				'theme_supports'    => array(),
				// Default value for the setting. Default is empty string.
				'default'           => true,
				// What triggers a refresh of the setting? 'refresh' or 'postMessage' (instant)?
				// Enabling PWA changes server-side hooks and needs a full preview refresh.
				'transport'         => 'refresh',
				// 'validate_callback' => '',
				'sanitize_callback' => '\Fold\Customizer::sanitize_checkbox',
				'dirty'             => false,
			)
		);

		$wp_customize->add_control(
			new \WP_Customize_Control(
				// Pass the $wp_customize object (required).
				$wp_customize,
				// Set a unique ID for the control.
				'enable_pwa',
				array(
					// Which setting to load and manipulate (serialized is okay).
					'setting'        => 'enable_pwa',
					// Optional. Special permissions for accessing this setting.
					'capability'     => 'edit_theme_options',
					// Determines the order this control appears in for the specified section , Default: 10.
					'priority'       => 11,
					// ID of the section this control should render in (can be one of yours, or a WordPress default section).
					'section'        => 'fold-site-settings',
					// Admin-visible name of the control.
					'label'          => esc_html__( 'Enable PWA (Install APP)', 'fold' ),
					'description'    => esc_html__( 'Enable PWA (Progressive Web Application) installation. Uses the Site Icon when available, with a theme icon fallback.', 'fold' ),
					// List of custom input attributes for control output, where attribute names are the keys and values are the values.
					'input_attrs'    => array(),
					// Not used for 'checkbox', 'radio', 'select', 'textarea', or 'dropdown-pages' control types. Default empty array.
					// (bool) Show UI for adding new content, currently only used for the dropdown-pages control. Default false.
					'allow_addition' => false,
					// 'active_callback' => '',
					// Control type. Core controls include 'text', 'checkbox', 'textarea', 'radio', 'select', and 'dropdown-pages'.
					'type'           => 'checkbox',
					// Additional input types such as 'email', 'url', 'number', 'hidden', and 'date' are supported implicitly. Default 'text'.

					/*
					'choices'         => array(
						// List of choices for 'radio' or 'select' type controls
						'yes'   => esc_html__( 'Yes', 'fold' ),
						'no'    => esc_html__( 'No', 'fold' ),
					),
					*/
				)
			)
		);

		// The theme draws its own icons as built-in SVG; the full Font Awesome loads without blocking
		// rendering, when the page uses other Font Awesome icons (default), always or never (ADR-0083).
		$wp_customize->add_setting(
			'font_awesome',
			array(
				'type'              => 'theme_mod',
				'capability'        => 'edit_theme_options',
				'default'           => Theme_Assets::font_awesome_mode(),
				'transport'         => 'refresh',
				'sanitize_callback' => '\Fold\Customizer::sanitize_font_awesome',
			)
		);

		$wp_customize->add_control(
			new \WP_Customize_Control(
				$wp_customize,
				'font_awesome',
				array(
					'setting'     => 'font_awesome',
					'capability'  => 'edit_theme_options',
					'priority'    => 12,
					'section'     => 'fold-site-settings',
					'label'       => esc_html__( 'Full Font Awesome', 'fold' ),
					'description' => esc_html__( 'The theme draws its own icons without Font Awesome. The full Font Awesome is only needed for other Font Awesome icons in your posts, pages, menus or widgets; it loads without delaying the page. Choose Always if a plugin uses the Font Awesome font in its own styles or adds icons after the page loads.', 'fold' ),
					'type'        => 'select',
					'choices'     => array(
						'auto'   => esc_html__( 'Automatic: only on pages that use other Font Awesome icons', 'fold' ),
						'always' => esc_html__( 'Always', 'fold' ),
						'never'  => esc_html__( 'Never', 'fold' ),
					),
				)
			)
		);

		// The theme's breadcrumb trail (ADR-0084): shown by default, above or below the content.
		$wp_customize->add_setting(
			'fold_breadcrumbs',
			array(
				'type'              => 'theme_mod',
				'capability'        => 'edit_theme_options',
				'default'           => true,
				'transport'         => 'refresh',
				'sanitize_callback' => '\Fold\Customizer::sanitize_checkbox',
			)
		);

		$wp_customize->add_control(
			'fold_breadcrumbs',
			array(
				'priority'    => 13,
				'section'     => 'fold-site-settings',
				'label'       => esc_html__( 'Show breadcrumbs', 'fold' ),
				'description' => esc_html__( 'A trail of links from the home page to the current page (category, parent pages, shop). With Yoast SEO or Rank Math active, their breadcrumbs are shown instead.', 'fold' ),
				'type'        => 'checkbox',
			)
		);

		$wp_customize->add_setting(
			'fold_breadcrumbs_position',
			array(
				'type'              => 'theme_mod',
				'capability'        => 'edit_theme_options',
				'default'           => 'top',
				'transport'         => 'refresh',
				'sanitize_callback' => '\Fold\Customizer::sanitize_breadcrumbs_position',
			)
		);

		$wp_customize->add_control(
			'fold_breadcrumbs_position',
			array(
				'priority'        => 14,
				'section'         => 'fold-site-settings',
				'label'           => esc_html__( 'Breadcrumbs position', 'fold' ),
				'type'            => 'select',
				'choices'         => array(
					'top'    => esc_html__( 'Above the content', 'fold' ),
					'bottom' => esc_html__( 'Below the content', 'fold' ),
				),
				'active_callback' => static function ( $control ) {
					return $control instanceof \WP_Customize_Control && rest_sanitize_boolean( $control->manager->get_setting( 'fold_breadcrumbs' )->value() );
				},
			)
		);

		// Post meta, page meta and tags above or below the content (ADR-0090).
		$entry_positions = array(
			'fold_post_meta_position' => array(
				'default' => 'above',
				'label'   => esc_html__( 'Post meta position', 'fold' ),
				'desc'    => esc_html__( 'Date, author, categories, visits and comment count of single posts.', 'fold' ),
			),
			'fold_page_meta_position' => array(
				'default' => 'below',
				'label'   => esc_html__( 'Page meta position', 'fold' ),
				'desc'    => esc_html__( 'Visits and comment count of pages.', 'fold' ),
			),
			'fold_tags_position'      => array(
				'default' => 'below',
				'label'   => esc_html__( 'Tags position', 'fold' ),
				'desc'    => esc_html__( 'Tags of single posts; above, they are shown with the post meta under the title.', 'fold' ),
			),
		);
		foreach ( $entry_positions as $entry_setting => $entry_control ) {
			$wp_customize->add_setting(
				$entry_setting,
				array(
					'type'              => 'theme_mod',
					'capability'        => 'edit_theme_options',
					'default'           => $entry_control['default'],
					'transport'         => 'refresh',
					'sanitize_callback' => '\Fold\Customizer::sanitize_entry_position',
				)
			);
			$wp_customize->add_control(
				$entry_setting,
				array(
					'priority'    => 15,
					'section'     => 'fold-site-settings',
					'label'       => $entry_control['label'],
					'description' => $entry_control['desc'],
					'type'        => 'select',
					'choices'     => array(
						'above' => esc_html__( 'Above the content', 'fold' ),
						'below' => esc_html__( 'Below the content', 'fold' ),
					),
				)
			);
		}

		// Design v2 (ADR-0087): light gray canvas and a limited reading width. Since 5.70.0 (ADR-0127) the content has
		// no boxes by default, the canvas is off (white page) and the reading width is on; the boxes are opt-in.
		$design_switches = array(
			'fold_boxed_content' => array(
				'label'       => esc_html__( 'Boxed content (classic look)', 'fold' ),
				'description' => esc_html__( 'By default, the breadcrumbs, the content, the comments and the sidebar sit on the page without boxes, and wide and full-width blocks use the width set in the editor. Check this to show them in boxes with a shadow, as before.', 'fold' ),
				'default'     => false,
			),
			'fold_light_canvas'  => array(
				'label'       => esc_html__( 'Light gray page background', 'fold' ),
				'description' => esc_html__( 'Light mode only. Not used when the site has its own background color or image (Colors, Background image). Looks best with boxed content.', 'fold' ),
				'default'     => false,
			),
			'fold_reading_width' => array(
				'label'       => esc_html__( 'Limit the reading width', 'fold' ),
				'description' => esc_html__( 'Keeps lines of text at a comfortable length (about 70 characters); wide and full-width blocks keep their width.', 'fold' ),
				'default'     => true,
			),
			// Redesign phase 2 (ADR-0126): listings use the card grid unless the owner keeps the earlier listings.
			'fold_classic_listing' => array(
				'label'       => esc_html__( 'Classic post listings', 'fold' ),
				'description' => esc_html__( 'By default, the blog, archives and search results show posts as cards with an image, title, excerpt and date. Check this for the earlier listings.', 'fold' ),
				'default'     => false,
			),
		);
		foreach ( $design_switches as $design_setting => $design_control ) {
			$wp_customize->add_setting(
				$design_setting,
				array(
					'type'              => 'theme_mod',
					'capability'        => 'edit_theme_options',
					'default'           => $design_control['default'] ?? true,
					'transport'         => 'refresh',
					'sanitize_callback' => '\Fold\Customizer::sanitize_checkbox',
				)
			);
			$wp_customize->add_control(
				$design_setting,
				array(
					'priority'    => 12,
					'section'     => 'fold-site-settings',
					'label'       => $design_control['label'],
					'description' => $design_control['description'],
					'type'        => 'checkbox',
				)
			);
		}

		// Cross-document view transitions between pages (ADR-0046), pure CSS.
		$wp_customize->add_setting(
			'fold_page_transitions',
			array(
				'type'              => 'theme_mod',
				'capability'        => 'edit_theme_options',
				'default'           => true,
				'transport'         => 'refresh',
				'sanitize_callback' => '\Fold\Customizer::sanitize_checkbox',
			)
		);

		$wp_customize->add_control(
			new \WP_Customize_Control(
				$wp_customize,
				'fold_page_transitions',
				array(
					'setting'     => 'fold_page_transitions',
					'capability'  => 'edit_theme_options',
					'priority'    => 13,
					'section'     => 'fold-site-settings',
					'label'       => esc_html__( 'Smooth page transitions', 'fold' ),
					'description' => esc_html__( 'In supported browsers, the next page fades in when a link is followed. Visitors who prefer reduced motion never see the effect.', 'fold' ),
					'type'        => 'checkbox',
				)
			)
		);

		$setting_blog_name = $wp_customize->get_setting( 'blogname' );
		if ( null !== $setting_blog_name ) {
			$setting_blog_name->transport = 'postMessage';
		}
		$setting_description = $wp_customize->get_setting( 'blogdescription' );
		if ( null !== $setting_description ) {
			$setting_description->transport = 'postMessage';
		}
		$setting_text_color = $wp_customize->get_setting( 'header_textcolor' );
		if ( null !== $setting_text_color ) {
			$setting_text_color->transport = 'postMessage';
			$setting_text_color->default   = 'ffffff';
		}
		$setting_back_color = $wp_customize->get_setting( 'background_color' );
		if ( null !== $setting_back_color ) {
			$setting_back_color->transport = 'postMessage';
			$setting_back_color->default   = 'ffffff';
		}
	}

	/**
	 * Normalizes checkbox values received from Customizer controls.
	 *
	 * Customizer values may arrive as booleans, numeric strings, or the strings
	 * "true"/"false". Avoid a bool parameter type here because PHP treats the
	 * non-empty string "false" as true before the sanitizer can inspect it.
	 *
	 * @param mixed $input Checkbox value.
	 * @return bool Sanitized boolean value.
	 */
	public static function sanitize_checkbox( $input ): bool {
		return rest_sanitize_boolean( $input );
	}

	/**
	 * Sanitizes login link texts.
	 *
	 * @param mixed $input Input value.
	 * @return string Return
	 */
	public static function sanitize_login_link_texts( $input ): string {
		if ( ! is_string( $input ) ) {
			return 'Login';
		}

		return array_key_exists( $input, FOLD()::login_link_texts() ) ? $input : 'Login';
	}

	/**
	 * Sanitize a text input.
	 *
	 * This function uses the `sanitize_text_field` function to clean up the text input.
	 *
	 * @param mixed $input The text input to be sanitized.
	 * @return string The sanitized text.
	 */
	public static function sanitize_text( $input ): string {
		if ( ! is_scalar( $input ) ) {
			return '';
		}

		return sanitize_text_field( (string) $input );
	}

	/**
	 * Sanitizes the menu layout setting.
	 *
	 * @param mixed $input Input value.
	 * @return string
	 */
	public static function sanitize_menu_mode( $input ): string {
		return is_string( $input ) && in_array( $input, array( 'mega-menu', 'normal-menu' ), true ) ? $input : 'mega-menu';
	}

	/**
	 * Sanitizes a yes/no select setting.
	 *
	 * @param mixed $input Input value.
	 * @return string
	 */
	public static function sanitize_yes_no( $input ): string {
		return is_string( $input ) && in_array( $input, array( 'yes', 'no' ), true ) ? $input : 'no';
	}

	/**
	 * Sanitizes the Bootstrap color-mode setting.
	 *
	 * @param mixed $input Input value.
	 * @return string
	 */
	public static function sanitize_bootstrap_theme( $input ): string {
		$allowed_modes = array( 'light', 'dark', 'light-only', 'dark-only' );

		return is_string( $input ) && in_array( $input, $allowed_modes, true ) ? $input : 'light';
	}

	/**
	 * Sanitizes the Font Awesome loading mode (ADR-0083).
	 *
	 * @param mixed $input Input value.
	 * @return string
	 */
	public static function sanitize_font_awesome( $input ): string {
		return is_string( $input ) && in_array( $input, array( 'auto', 'always', 'never' ), true ) ? $input : 'auto';
	}

	/**
	 * Sanitizes the breadcrumbs position (ADR-0084).
	 *
	 * @param mixed $input Input value.
	 * @return string
	 */
	public static function sanitize_breadcrumbs_position( $input ): string {
		return 'bottom' === $input ? 'bottom' : 'top';
	}

	/**
	 * Sanitizes a meta or tags position (ADR-0090): `above` or `below`, else the setting's default.
	 *
	 * @param mixed                      $input   Input value.
	 * @param \WP_Customize_Setting|null $setting Setting being sanitized.
	 * @return string
	 */
	public static function sanitize_entry_position( $input, $setting = null ): string {
		if ( 'above' === $input || 'below' === $input ) {
			return $input;
		}
		return $setting instanceof \WP_Customize_Setting && 'above' === $setting->default ? 'above' : 'below';
	}

	/**
	 * Sanitizes the popup window setting.
	 *
	 * @param mixed $input Input value.
	 * @return string
	 */
	public static function sanitize_popup_window( $input ): string {
		return is_string( $input ) && in_array( $input, array( 'yes', 'no' ), true ) ? $input : 'no';
	}

	/**
	 * Sanitizes the default category display mode.
	 *
	 * @param mixed $input Input value.
	 * @return string
	 */
	public static function sanitize_category_display_mode( $input ): string {
		$allowed_modes = array( 'list', 'brief', 'thumbnails', 'blog' );

		return is_string( $input ) && in_array( $input, $allowed_modes, true ) ? $input : 'thumbnails';
	}

	/**
	 * Sanitizes the input to ensure it is a valid login form system.
	 *
	 * This function checks if the provided input is within the allowed
	 * login form systems. If the input is valid, it returns the input.
	 * Otherwise, it returns 'WordPress' as the default value.
	 *
	 * @param mixed $input The login form system to be sanitized.
	 * @return string The sanitized login form system.
	 */
	public static function sanitize_login_form_systems( $input ): string {
		if ( ! is_string( $input ) ) {
			return 'WordPress';
		}

		return array_key_exists( $input, self::login_form_systems() ) ? $input : 'WordPress';
	}

	/**
	 * Image sanitization callback example.
	 *
	 * Checks the image's file extension and mime type against a whitelist. If they're allowed,
	 * send back the filename, otherwise, return the setting default.
	 *
	 * - Sanitization: image file extension
	 * - Control: text, WP_Customize_Image_Control
	 *
	 * @see wp_check_filetype() https://developer.wordpress.org/reference/functions/wp_check_filetype/
	 * @param mixed $image Image filename.
	 * @return string The image filename if the extension is allowed; otherwise, the setting default.
	 */
	public static function sanitize_image( $image ): string {
		if ( ! is_string( $image ) ) {
			return '';
		}

		$image = esc_url_raw( $image );
		if ( '' === $image ) {
			return '';
		}

		$file = wp_check_filetype(
			$image,
			array(
				'jpg|jpeg|jpe' => 'image/jpeg',
				'gif'          => 'image/gif',
				'png'          => 'image/png',
				'tif|tiff'     => 'image/tiff',
				'webp'         => 'image/webp',
			)
		);

		if ( false === $file['ext'] ) {
			return '';
		}

		return $image;
	}

	/**
	 * This outputs the javascript needed to automate the live settings preview.
	 * Also keep in mind that this function isn't necessary unless your settings
	 * are using 'transport'=>'postMessage' instead of the default 'transport'
	 * => 'refresh'
	 *
	 * Used by hook: 'customize_preview_init'
	 *
	 * @see add_action('customize_preview_init',$func)
	 * @return void Return
	 */
	public static function live_preview(): void {
		$theme_version = wp_get_theme( get_template() )->get( 'Version' );
		wp_enqueue_script(
			// Give the script a unique ID.
			'fold-theme-customizer',
			// Define the path to the JS file.
			Asset_Path::template_uri( '/assets/js/theme-customizer.js' ),
			// Define dependencies.
			array( 'jquery', 'customize-preview' ),
			// Define a version (optional).
			$theme_version,
			// Specify whether to put in footer (leave this true).
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
}
