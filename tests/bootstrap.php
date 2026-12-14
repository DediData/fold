<?php
/**
 * PHPUnit bootstrap for the Fold theme tests.
 *
 * The tests need no WordPress install: this file defines the minimal
 * stubs for the WordPress functions and classes the core classes call
 * (hooks, enqueues, theme mods, walkers, the Customizer API and the PWA
 * helpers), loads the Composer autoloader and the shared test case
 * class. Stub behaviour is driven by $GLOBALS['fold_stub_*'] values so
 * tests can configure each scenario; FoldTestCase::reset_stub_state()
 * restores the defaults before every test.
 *
 * Two Fold-namespaced functions are defined so the PWA endpoints and
 * Fold::get_current_page_url() can be tested outside a web server:
 * Fold\filter_input() reads $_SERVER (filter_input() cannot see
 * runtime changes under the CLI SAPI) and Fold\header() records the
 * headers instead of sending them.
 *
 * Run with: vendor/bin/phpunit (see phpunit.xml)
 *
 * @package Fold
 */

namespace Fold {
	if ( ! function_exists( 'Fold\\filter_input' ) ) {
		/**
		 * Test replacement for filter_input() inside the Fold namespace.
		 *
		 * @param int   $type         Input source (INPUT_SERVER, INPUT_GET, ...).
		 * @param mixed $variable_name Variable name to read.
		 * @param mixed $filter       PHP filter constant (ignored in tests).
		 * @param mixed $options      Filter options (ignored in tests).
		 * @return mixed The value from the superglobal, or null when missing.
		 */
		function filter_input( $type, $variable_name = null, $filter = null, $options = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Signature mirrors filter_input().
			if ( INPUT_SERVER === $type && isset( $_SERVER[ $variable_name ] ) ) {
				return $_SERVER[ $variable_name ];
			}
			if ( INPUT_GET === $type && isset( $_GET[ $variable_name ] ) ) {
				return $_GET[ $variable_name ];
			}
			if ( INPUT_POST === $type && isset( $_POST[ $variable_name ] ) ) {
				return $_POST[ $variable_name ];
			}
			return null;
		}
	}

	if ( ! function_exists( 'Fold\\header' ) ) {
		/**
		 * Test replacement for header() inside the Fold namespace.
		 *
		 * @param string $string        Header line to record.
		 * @param bool   $replace       Whether to replace a previous header.
		 * @param int    $response_code HTTP response code.
		 * @return bool Always true.
		 */
		function header( $string, $replace = true, $response_code = 0 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Signature mirrors header().
			$GLOBALS['fold_stub_headers'][] = $string;
			return true;
		}
	}
}

namespace {
	$fold_bootstrap_root = dirname( __DIR__ );
	if ( file_exists( $fold_bootstrap_root . '/vendor/autoload.php' ) ) {
		require_once $fold_bootstrap_root . '/vendor/autoload.php';
	}
	require_once __DIR__ . '/FoldTestCase.php';

	// Default stub state. Tests override the $GLOBALS['fold_stub_*']
	// values; FoldTestCase::reset_stub_state() restores these defaults.
	$GLOBALS['fold_stub_hooks']                = array();
	$GLOBALS['fold_stub_filters']              = array();
	$GLOBALS['fold_stub_removed_actions']      = array();
	$GLOBALS['fold_stub_headers']              = array();
	$GLOBALS['fold_stub_options']              = array(
		'active_plugins'     => array(),
		'require_name_email' => 1,
		'site_icon'          => false,
		'thread_comments'    => true,
		'blogdescription'    => '',
	);
	$GLOBALS['fold_stub_theme_mods']           = array();
	$GLOBALS['fold_stub_is_admin']             = true;
	$GLOBALS['fold_stub_is_rtl']               = false;
	$GLOBALS['fold_stub_locale']               = 'en_US';
	$GLOBALS['fold_stub_is_singular']          = false;
	$GLOBALS['fold_stub_is_single']            = false;
	$GLOBALS['fold_stub_is_page']              = false;
	$GLOBALS['fold_stub_is_search']            = false;
	$GLOBALS['fold_stub_author_display_name']  = '';
	$GLOBALS['fold_stub_the_author']           = '';
	$GLOBALS['fold_stub_has_post_thumbnail']   = false;
	$GLOBALS['fold_stub_post_thumbnail_url']   = '';
	$GLOBALS['fold_stub_post_thumbnail_id']    = 0;
	$GLOBALS['fold_stub_featured_image_url']   = '';
	$GLOBALS['fold_stub_header_image']         = '';
	$GLOBALS['fold_stub_template_directory_uri'] = 'https://example.test/wp-content/themes/fold';
	$GLOBALS['fold_stub_comments_open']        = false;
	$GLOBALS['fold_stub_is_multi_author']      = false;
	$GLOBALS['fold_stub_is_customize_preview'] = false;
	$GLOBALS['fold_stub_has_nav_menu']         = false;
	$GLOBALS['fold_stub_is_archive']           = false;
	$GLOBALS['fold_stub_is_category']          = false;
	$GLOBALS['fold_stub_is_home']              = false;
	$GLOBALS['fold_stub_is_front_page']        = false;
	$GLOBALS['fold_stub_post_meta']            = array();
	$GLOBALS['fold_stub_term_meta']            = array();
	$GLOBALS['fold_stub_uploaded_header_images'] = array();
	$GLOBALS['fold_stub_custom_header_url']    = '';
	$GLOBALS['fold_stub_has_custom_header']    = false;
	$GLOBALS['fold_stub_display_header_text']  = false;
	$GLOBALS['fold_stub_queried_object_id']    = 0;
	$GLOBALS['fold_stub_attachment_url_to_postid'] = 0;
	$GLOBALS['fold_stub_attachments_by_id']    = array();
	$GLOBALS['fold_stub_custom_header_markup'] = '';
	$GLOBALS['fold_stub_comment_author']       = '';
	$GLOBALS['fold_stub_canonical_url']        = false;
	$GLOBALS['fold_stub_canonical_url_calls']  = 0;
	$GLOBALS['fold_stub_term_link']            = 'https://example.test/category/news/';
	$GLOBALS['fold_stub_is_tag']               = false;
	$GLOBALS['fold_stub_is_sticky']            = false;
	$GLOBALS['fold_stub_is_ssl']               = false;
	$GLOBALS['fold_stub_is_plugin_active']     = false;
	$GLOBALS['fold_stub_current_user_can']      = false;
	$GLOBALS['fold_stub_post_format']          = false;
	$GLOBALS['fold_stub_the_id']               = 1;
	$GLOBALS['fold_stub_permalink']            = 'https://example.test/sample-post';
	$GLOBALS['fold_stub_the_title']            = 'Sample Post';
	$GLOBALS['fold_stub_the_date']             = '2026-01-02';
	$GLOBALS['fold_stub_the_date_w3c']         = '2026-01-02T10:00:00+00:00';
	$GLOBALS['fold_stub_archive_title']        = 'Category: News';
	$GLOBALS['fold_stub_tag_title']            = 'News Tag';
	$GLOBALS['fold_stub_blog_name']            = 'Fold Test Site';
	$GLOBALS['fold_stub_blog_description']     = null;
	$GLOBALS['fold_stub_wp_title']             = null;
	$GLOBALS['fold_stub_wp_title_args']        = null;
	$GLOBALS['fold_stub_wp_title_calls']       = 0;
	$GLOBALS['fold_stub_the_excerpt']          = '';
	$GLOBALS['fold_stub_has_excerpt']          = false;
	$GLOBALS['fold_stub_theme_version']        = '1.2.3';
	$GLOBALS['fold_stub_background_image']     = '';
	$GLOBALS['fold_stub_background_color']     = 'ffffff';
	$GLOBALS['fold_stub_header_textcolor']     = 'ffffff';
	$GLOBALS['fold_stub_queried_object']       = null;
	$GLOBALS['fold_stub_is_woocommerce']       = false;
	$GLOBALS['fold_stub_is_shop']             = false;
	$GLOBALS['fold_stub_is_product_category']  = false;
	$GLOBALS['fold_stub_is_product_tag']       = false;
	$GLOBALS['fold_stub_attachment_meta']      = false;
	$GLOBALS['fold_stub_attachment_mime']      = 'image/png';
	$GLOBALS['fold_stub_wc_cart_count']        = 3;
	$GLOBALS['fold_stub_enqueued_scripts']     = array();
	$GLOBALS['fold_stub_enqueued_styles']      = array();
	$GLOBALS['fold_stub_theme_supports']       = array();
	$GLOBALS['fold_stub_sidebars']             = array();
	$GLOBALS['fold_stub_nav_menus']            = array();
	$GLOBALS['fold_stub_menu_pages']           = array();
	$GLOBALS['fold_stub_image_sizes']          = array();
	$GLOBALS['fold_stub_editor_styles']        = array();
	$GLOBALS['fold_stub_inline_styles']        = array();
	$GLOBALS['fold_stub_style_data']           = array();
	$GLOBALS['fold_stub_textdomains']          = array();
	$GLOBALS['fold_stub_default_headers']      = array();
	$GLOBALS['fold_stub_commenter']            = array(
		'comment_author'       => 'Jane Commenter',
		'comment_author_email' => 'jane@example.test',
		'comment_author_url'   => 'https://jane.example.test',
	);
	$GLOBALS['fold_stub_paginate_links']           = "<ul class='page-numbers'><li><a href='https://example.test/page/1'>1</a></li><li><span class='page-numbers current'>2</span></li></ul>";
	$GLOBALS['fold_stub_paginate_comments_links']  = "<ul class='page-numbers'><li><a href='https://example.test/page/1#comment-1'>1</a></li><li><span class='page-numbers current'>2</span></li></ul>";
	$GLOBALS['fold_stub_comment_form_html']        = '<form method="post" novalidate="novalidate"><input type="text" name="author"></form>';
	$GLOBALS['fold_stub_edit_post_link_args']      = null;
	$GLOBALS['fold_stub_sitemap_posts']            = array();
	$GLOBALS['fold_stub_sitemap_terms']            = array();
	$GLOBALS['fold_stub_sitemap_posts_args']       = null;
	$GLOBALS['fold_stub_sitemap_terms_args']       = null;
	$GLOBALS['fold_stub_transients']               = array();
	$GLOBALS['fold_stub_transient_expirations']    = array();

	if ( ! function_exists( 'fold_stub_value' ) ) {
		/**
		 * Returns a configured stub value, or the default when unset.
		 *
		 * @param string $global_key Global variable name to read.
		 * @param mixed  $default    Default value.
		 * @return mixed Configured value or default.
		 */
		function fold_stub_value( $global_key, $default ) {
			return array_key_exists( $global_key, $GLOBALS ) ? $GLOBALS[ $global_key ] : $default;
		}
	}

	if ( ! function_exists( 'fold_stub_bool' ) ) {
		/**
		 * Returns a configured stub value as a boolean.
		 *
		 * @param string $global_key Global variable name to read.
		 * @param bool   $default    Default value.
		 * @return bool Configured value as boolean, or default.
		 */
		function fold_stub_bool( $global_key, $default = false ) {
			return array_key_exists( $global_key, $GLOBALS ) ? (bool) $GLOBALS[ $global_key ] : $default;
		}
	}

	if ( ! class_exists( 'WP_Error' ) ) {
		/**
		 * Minimal WP_Error stub.
		 */
		class WP_Error { // phpcs:ignore WordPress.NamingConventions.ValidClassName.ClassNameInvalid -- Stub for the WordPress core class.

			/**
			 * Error code (or message, when called with one argument).
			 *
			 * @var string $code
			 */
			public $code;

			/**
			 * Error message.
			 *
			 * @var string $message
			 */
			public $message;

			/**
			 * Constructor.
			 *
			 * @param string $code    Error code.
			 * @param string $message Error message.
			 * @param mixed  $data    Optional error data.
			 */
			public function __construct( $code = '', $message = '', $data = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core class.
				$this->code    = is_string( $code ) ? $code : '';
				$this->message = is_string( $message ) ? $message : '';
			}

			/**
			 * Returns the error message.
			 *
			 * @return string Error message.
			 */
			public function get_error_message() {
				return '' !== $this->message ? $this->message : $this->code;
			}

			/**
			 * Returns the error code.
			 *
			 * @return string Error code.
			 */
			public function get_error_code() {
				return $this->code;
			}
		}
	}

	if ( ! class_exists( 'Walker' ) ) {
		/**
		 * Minimal Walker stub mirroring the WordPress traversal logic
		 * the theme walkers rely on: start_el, then children between
		 * start_lvl/end_lvl, then end_el.
		 */
		class Walker { // phpcs:ignore WordPress.NamingConventions.ValidClassName.ClassNameInvalid -- Stub for the WordPress core class.

			/**
			 * Database fields.
			 *
			 * @var array<string> $db_fields
			 */
			public $db_fields = array(
				'parent' => '',
				'id'     => '',
			);

			/**
			 * Whether the current element has children.
			 *
			 * @var bool $has_children
			 */
			public $has_children = false;

			/**
			 * Starts the list before the elements are added.
			 *
			 * @param string $output Passed by reference.
			 * @param int    $depth  Depth of menu item.
			 * @param mixed  $args   Arguments.
			 * @return void
			 */
			public function start_lvl( &$output, $depth = 0, $args = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core class.
			}

			/**
			 * Ends the list after the elements are added.
			 *
			 * @param string $output Passed by reference.
			 * @param int    $depth  Depth of menu item.
			 * @param mixed  $args   Arguments.
			 * @return void
			 */
			public function end_lvl( &$output, $depth = 0, $args = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core class.
			}

			/**
			 * Starts the element output.
			 *
			 * @param string $output Passed by reference.
			 * @param mixed  $object Element data object.
			 * @param int    $depth  Depth of menu item.
			 * @param mixed  $args   Arguments.
			 * @param int    $id     Current object ID.
			 * @return void
			 */
			public function start_el( &$output, $object, $depth = 0, $args = null, $id = 0 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core class.
			}

			/**
			 * Ends the element output.
			 *
			 * @param string $output Passed by reference.
			 * @param mixed  $object Element data object.
			 * @param int    $depth  Depth of menu item.
			 * @param mixed  $args   Arguments.
			 * @return void
			 */
			public function end_el( &$output, $object, $depth = 0, $args = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core class.
			}

			/**
			 * Traverses elements to create a list from elements.
			 *
			 * @param mixed  $element           Data object.
			 * @param array  $children_elements List of elements to traverse.
			 * @param int    $max_depth         Max depth to traverse.
			 * @param int    $depth             Depth of current element.
			 * @param mixed  $args              Arguments (array with the args object first).
			 * @param string $output            Passed by reference.
			 * @return void
			 */
			public function display_element( $element, &$children_elements, $max_depth, $depth, $args, &$output ) {
				if ( ! $element ) {
					return;
				}
				$single_args  = is_array( $args ) && isset( $args[0] ) ? $args[0] : $args;
				$id_field     = $this->db_fields['id'];
				$element_id   = $id_field && isset( $element->$id_field ) ? $element->$id_field : null;
				$children     = null !== $element_id && isset( $children_elements[ $element_id ] ) && is_array( $children_elements[ $element_id ] ) ? $children_elements[ $element_id ] : array();
				$this->has_children = ! empty( $children );
				$this->start_el( $output, $element, $depth, $single_args );
				if ( ! empty( $children ) && ( 0 === (int) $max_depth || (int) $max_depth > $depth + 1 ) ) {
					$this->start_lvl( $output, $depth, $single_args );
					foreach ( $children as $child ) {
						$this->display_element( $child, $children_elements, $max_depth, $depth + 1, $args, $output );
					}
					$this->end_lvl( $output, $depth, $single_args );
				}
				$this->end_el( $output, $element, $depth, $single_args );
			}
		}
	}

	if ( ! class_exists( 'Walker_Nav_Menu' ) ) {
		/**
		 * Minimal Walker_Nav_Menu stub.
		 */
		class Walker_Nav_Menu extends Walker { // phpcs:ignore WordPress.NamingConventions.ValidClassName.ClassNameInvalid -- Stub for the WordPress core class.

			/**
			 * Database fields.
			 *
			 * @var array<string> $db_fields
			 */
			public $db_fields = array(
				'parent' => 'menu_item_parent',
				'id'     => 'ID',
			);
		}
	}

	if ( ! class_exists( 'Walker_Comment' ) ) {
		/**
		 * Minimal Walker_Comment stub: dispatches to html5_comment()
		 * for the HTML5 format, like WordPress core.
		 */
		class Walker_Comment extends Walker { // phpcs:ignore WordPress.NamingConventions.ValidClassName.ClassNameInvalid -- Stub for the WordPress core class.

			/**
			 * Starts the element output.
			 *
			 * @param string $output  Passed by reference.
			 * @param mixed  $comment Comment to display.
			 * @param int    $depth   Depth of the current comment.
			 * @param array  $args    An array of arguments.
			 * @param int    $id      Comment ID.
			 * @return void
			 */
			public function start_el( &$output, $comment, $depth = 0, $args = array(), $id = 0 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core class.
				if ( is_array( $args ) && isset( $args['format'] ) && 'html5' === $args['format'] ) {
					$this->html5_comment( $comment, $depth, $args );
				} else {
					$output .= '<li id="comment-legacy">';
				}
			}

			/**
			 * Outputs a comment in the HTML5 format (stub, overridden by the theme walker).
			 *
			 * @param mixed $comment Comment to display.
			 * @param int   $depth   Depth of the current comment.
			 * @param array $args    An array of arguments.
			 * @return void
			 */
			protected function html5_comment( $comment, $depth, $args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core class.
			}
		}
	}

	if ( ! class_exists( 'WP_Customize_Setting' ) ) {
		/**
		 * Minimal WP_Customize_Setting stub.
		 */
		class WP_Customize_Setting { // phpcs:ignore WordPress.NamingConventions.ValidClassName.ClassNameInvalid -- Stub for the WordPress core class.

			/**
			 * Customize manager instance.
			 *
			 * @var object $manager
			 */
			public $manager;

			/**
			 * Setting ID.
			 *
			 * @var string $id
			 */
			public $id;

			/**
			 * Setting type.
			 *
			 * @var string $type
			 */
			public $type = 'theme_mod';

			/**
			 * Default value.
			 *
			 * @var mixed $default
			 */
			public $default;

			/**
			 * Transport mode.
			 *
			 * @var string $transport
			 */
			public $transport = 'refresh';

			/**
			 * Sanitize callback.
			 *
			 * @var mixed $sanitize_callback
			 */
			public $sanitize_callback;

			/**
			 * Constructor.
			 *
			 * @param object $manager Customize manager.
			 * @param string $id      Setting ID.
			 * @param array  $args    Setting arguments.
			 */
			public function __construct( $manager, $id, $args = array() ) {
				$this->manager = $manager;
				$this->id      = $id;
				if ( is_array( $args ) ) {
					foreach ( $args as $key => $value ) {
						if ( property_exists( $this, $key ) ) {
							$this->$key = $value;
						}
					}
				}
			}
		}
	}

	if ( ! class_exists( 'WP_Customize_Manager' ) ) {
		/**
		 * Minimal WP_Customize_Manager stub recording registered
		 * settings, controls and sections.
		 */
		class WP_Customize_Manager { // phpcs:ignore WordPress.NamingConventions.ValidClassName.ClassNameInvalid -- Stub for the WordPress core class.

			/**
			 * Registered settings by ID.
			 *
			 * @var array<string, WP_Customize_Setting> $settings
			 */
			public $settings = array();

			/**
			 * Registered controls by ID.
			 *
			 * @var array<string, object> $controls
			 */
			public $controls = array();

			/**
			 * Registered sections by ID.
			 *
			 * @var array<string, array> $sections
			 */
			public $sections = array();

			/**
			 * Adds a setting.
			 *
			 * @param string $id   Setting ID.
			 * @param array  $args Setting arguments.
			 * @return WP_Customize_Setting The created setting.
			 */
			public function add_setting( $id, $args = array() ) {
				$setting             = new WP_Customize_Setting( $this, $id, is_array( $args ) ? $args : array() );
				$this->settings[ $id ] = $setting;
				return $setting;
			}

			/**
			 * Adds a control.
			 *
			 * @param object $control The control object.
			 * @param array  $args    Control arguments (unused for objects).
			 * @return object The control.
			 */
			public function add_control( $control, $args = array() ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core class.
				if ( is_object( $control ) && isset( $control->id ) ) {
					$this->controls[ $control->id ] = $control;
				}
				return $control;
			}

			/**
			 * Adds a section.
			 *
			 * @param string $id   Section ID.
			 * @param array  $args Section arguments.
			 * @return bool Always true.
			 */
			public function add_section( $id, $args = array() ) {
				$this->sections[ $id ] = is_array( $args ) ? $args : array();
				return true;
			}

			/**
			 * Returns a setting, creating an empty one when missing so
			 * core settings tweaked by the theme always resolve.
			 *
			 * @param string $id Setting ID.
			 * @return WP_Customize_Setting The setting.
			 */
			public function get_setting( $id ) {
				if ( ! isset( $this->settings[ $id ] ) ) {
					$this->settings[ $id ] = new WP_Customize_Setting( $this, $id, array() );
				}
				return $this->settings[ $id ];
			}

			/**
			 * Returns a control, creating an empty one when missing.
			 *
			 * @param string $id Control ID.
			 * @return WP_Customize_Control The control.
			 */
			public function get_control( $id ) {
				if ( ! isset( $this->controls[ $id ] ) ) {
					$this->controls[ $id ] = new WP_Customize_Control( $this, $id, array() );
				}
				return $this->controls[ $id ];
			}
		}
	}

	if ( ! class_exists( 'WP_Customize_Control' ) ) {
		/**
		 * Minimal WP_Customize_Control stub.
		 */
		class WP_Customize_Control { // phpcs:ignore WordPress.NamingConventions.ValidClassName.ClassNameInvalid -- Stub for the WordPress core class.

			/**
			 * Customize manager instance.
			 *
			 * @var object $manager
			 */
			public $manager;

			/**
			 * Control ID.
			 *
			 * @var string $id
			 */
			public $id;

			/**
			 * Control arguments.
			 *
			 * @var array<string, mixed> $args
			 */
			public $args = array();

			/**
			 * Control type.
			 *
			 * @var string $type
			 */
			public $type = 'text';

			/**
			 * Control label.
			 *
			 * @var string $label
			 */
			public $label = '';

			/**
			 * Control description.
			 *
			 * @var string $description
			 */
			public $description = '';

			/**
			 * Extra input attributes.
			 *
			 * @var array<string, mixed> $input_attrs
			 */
			public $input_attrs = array();

			/**
			 * Control section ID.
			 *
			 * @var string $section
			 */
			public $section = '';

			/**
			 * Setting IDs.
			 *
			 * @var array<string> $settings
			 */
			public $settings = array();

			/**
			 * Setting ID (singular form used by some controls).
			 *
			 * @var string $setting
			 */
			public $setting = '';

			/**
			 * Control priority.
			 *
			 * @var int $priority
			 */
			public $priority = 10;

			/**
			 * Constructor.
			 *
			 * @param object $manager Customize manager.
			 * @param string $id      Control ID.
			 * @param array  $args    Control arguments.
			 */
			public function __construct( $manager, $id, $args = array() ) {
				$this->manager = $manager;
				$this->id      = $id;
				$this->args    = is_array( $args ) ? $args : array();
				foreach ( array( 'type', 'label', 'description', 'input_attrs', 'section', 'settings', 'setting', 'priority' ) as $key ) {
					if ( isset( $this->args[ $key ] ) && property_exists( $this, $key ) ) {
						$this->$key = $this->args[ $key ];
					}
				}
			}
		}
	}

	if ( ! class_exists( 'WP_Customize_Color_Control' ) ) {
		/**
		 * Minimal WP_Customize_Color_Control stub.
		 */
		class WP_Customize_Color_Control extends WP_Customize_Control { // phpcs:ignore WordPress.NamingConventions.ValidClassName.ClassNameInvalid -- Stub for the WordPress core class.
		}
	}

	if ( ! class_exists( 'WP_Customize_Upload_Control' ) ) {
		/**
		 * Minimal WP_Customize_Upload_Control stub.
		 */
		class WP_Customize_Upload_Control extends WP_Customize_Control { // phpcs:ignore WordPress.NamingConventions.ValidClassName.ClassNameInvalid -- Stub for the WordPress core class.
		}
	}

	if ( ! class_exists( 'Fold_Stub_Theme' ) ) {
		/**
		 * Stub theme object returned by wp_get_theme().
		 */
		class Fold_Stub_Theme { // phpcs:ignore WordPress.NamingConventions.ValidClassName.ClassNameInvalid, Generic.Classes.OpeningBraceSameLine -- Test stub class.

			/**
			 * Returns theme data.
			 *
			 * @param string $key Theme header key.
			 * @return string Theme value.
			 */
			public function get( $key ) {
				if ( 'Version' === $key ) {
					return (string) fold_stub_value( 'fold_stub_theme_version', '1.2.3' );
				}
				if ( 'Name' === $key ) {
					return 'Fold';
				}
				return '';
			}
		}
	}

	if ( ! class_exists( 'Fold_Stub_Cart' ) ) {
		/**
		 * Stub WooCommerce cart object.
		 */
		class Fold_Stub_Cart { // phpcs:ignore WordPress.NamingConventions.ValidClassName.ClassNameInvalid, Generic.Classes.OpeningBraceSameLine -- Test stub class.

			/**
			 * Returns the cart contents count.
			 *
			 * @return int Cart count.
			 */
			public function get_cart_contents_count() {
				return (int) fold_stub_value( 'fold_stub_wc_cart_count', 0 );
			}
		}
	}

	if ( ! class_exists( 'Fold_Stub_WooCommerce' ) ) {
		/**
		 * Stub WooCommerce object returned by WC().
		 */
		class Fold_Stub_WooCommerce { // phpcs:ignore WordPress.NamingConventions.ValidClassName.ClassNameInvalid, Generic.Classes.OpeningBraceSameLine -- Test stub class.

			/**
			 * Stub cart.
			 *
			 * @var Fold_Stub_Cart $cart
			 */
			public $cart;

			/**
			 * Constructor.
			 */
			public function __construct() {
				$this->cart = new Fold_Stub_Cart();
			}
		}
	}

	if ( ! function_exists( 'add_action' ) ) {
		/**
		 * Stub for add_action().
		 *
		 * @param string $tag      Hook name.
		 * @param mixed  $callback Callback.
		 * @param int    $priority Hook priority.
		 * @param int    $arguments Number of arguments.
		 * @return bool
		 */
		function add_action( $tag, $callback, $priority = 10, $arguments = 1 ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			$GLOBALS['fold_stub_hooks'][] = array( $tag, $callback, $priority, $arguments );
			return true;
		}
	}

	if ( ! function_exists( 'add_filter' ) ) {
		/**
		 * Stub for add_filter().
		 *
		 * @param string $tag      Hook name.
		 * @param mixed  $callback Callback.
		 * @param int    $priority Hook priority.
		 * @param int    $arguments Number of arguments.
		 * @return bool
		 */
		function add_filter( $tag, $callback, $priority = 10, $arguments = 1 ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			$GLOBALS['fold_stub_hooks'][] = array( $tag, $callback, $priority, $arguments );
			return true;
		}
	}

	if ( ! function_exists( 'remove_action' ) ) {
		/**
		 * Stub for remove_action().
		 *
		 * @param string $tag      Hook name.
		 * @param mixed  $callback Callback.
		 * @param int    $priority Hook priority.
		 * @return bool
		 */
		function remove_action( $tag, $callback, $priority = 10 ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_removed_actions'][] = array( $tag, $callback, $priority );
			return true;
		}
	}

	if ( ! function_exists( 'apply_filters' ) ) {
		/**
		 * Stub for apply_filters().
		 *
		 * Callbacks registered in $GLOBALS['fold_stub_filters'] for
		 * the hook tag are applied in order; with none registered
		 * the filtered value is returned unchanged.
		 *
		 * @param string $tag   Hook name.
		 * @param mixed  $value Value to filter.
		 * @param mixed  $args  Additional arguments passed to the callbacks.
		 * @return mixed Filtered value.
		 */
		function apply_filters( $tag, $value = null, ...$args ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$filters   = fold_stub_value( 'fold_stub_filters', array() );
			$callbacks = is_array( $filters ) && isset( $filters[ $tag ] ) && is_array( $filters[ $tag ] ) ? $filters[ $tag ] : array();
			foreach ( $callbacks as $callback ) {
				if ( is_callable( $callback ) ) {
					$value = call_user_func_array( $callback, array_merge( array( $value ), $args ) );
				}
			}
			return $value;
		}
	}

	if ( ! function_exists( 'get_option' ) ) {
		/**
		 * Stub for get_option().
		 *
		 * @param string $option  Option name.
		 * @param mixed  $default Default value.
		 * @return mixed
		 */
		function get_option( $option, $default = false ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$options = fold_stub_value( 'fold_stub_options', array() );
			if ( is_array( $options ) && array_key_exists( $option, $options ) ) {
				return $options[ $option ];
			}
			return $default;
		}
	}

	if ( ! function_exists( 'get_theme_mod' ) ) {
		/**
		 * Stub for get_theme_mod().
		 *
		 * @param string $name    Theme mod name.
		 * @param mixed  $default Default value.
		 * @return mixed
		 */
		function get_theme_mod( $name, $default = false ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$mods = fold_stub_value( 'fold_stub_theme_mods', array() );
			if ( is_array( $mods ) && array_key_exists( $name, $mods ) ) {
				return $mods[ $name ];
			}
			return $default;
		}
	}

	if ( ! function_exists( 'is_admin' ) ) {
		/**
		 * Stub for is_admin().
		 *
		 * @return bool
		 */
		function is_admin() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_admin', true );
		}
	}

	if ( ! function_exists( 'is_rtl' ) ) {
		/**
		 * Stub for is_rtl().
		 *
		 * @return bool
		 */
		function is_rtl() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_rtl', false );
		}
	}

	if ( ! function_exists( 'is_singular' ) ) {
		/**
		 * Stub for is_singular().
		 *
		 * @return bool
		 */
		function is_singular() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_singular', false );
		}
	}

	if ( ! function_exists( 'is_single' ) ) {
		/**
		 * Stub for is_single().
		 *
		 * @param mixed $post Post reference.
		 * @return bool
		 */
		function is_single( $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_single', false );
		}
	}

	if ( ! function_exists( 'is_page' ) ) {
		/**
		 * Stub for is_page().
		 *
		 * @param mixed $post Post reference.
		 * @return bool
		 */
		function is_page( $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_page', false );
		}
	}

	if ( ! function_exists( 'is_search' ) ) {
		/**
		 * Stub for is_search().
		 *
		 * @return bool
		 */
		function is_search() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_search', false );
		}
	}

	if ( ! function_exists( 'comments_open' ) ) {
		/**
		 * Stub for comments_open().
		 *
		 * @return bool
		 */
		function comments_open() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_comments_open', false );
		}
	}

	if ( ! function_exists( 'is_multi_author' ) ) {
		/**
		 * Stub for is_multi_author().
		 *
		 * @return bool
		 */
		function is_multi_author() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_multi_author', false );
		}
	}

	if ( ! function_exists( 'is_customize_preview' ) ) {
		/**
		 * Stub for is_customize_preview().
		 *
		 * @return bool
		 */
		function is_customize_preview() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_customize_preview', false );
		}
	}

	if ( ! function_exists( 'has_nav_menu' ) ) {
		/**
		 * Stub for has_nav_menu().
		 *
		 * @param string $location Menu location.
		 * @return bool
		 */
		function has_nav_menu( $location ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$value = fold_stub_value( 'fold_stub_has_nav_menu', false );
			if ( is_array( $value ) ) {
				return isset( $value[ $location ] ) ? (bool) $value[ $location ] : false;
			}
			return (bool) $value;
		}
	}

	if ( ! function_exists( 'is_archive' ) ) {
		/**
		 * Stub for is_archive().
		 *
		 * @return bool
		 */
		function is_archive() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_archive', false );
		}
	}

	if ( ! function_exists( 'is_home' ) ) {
		/**
		 * Stub for is_home().
		 *
		 * @return bool
		 */
		function is_home() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_home', false );
		}
	}

	if ( ! function_exists( 'is_front_page' ) ) {
		/**
		 * Stub for is_front_page().
		 *
		 * @return bool
		 */
		function is_front_page() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_front_page', false );
		}
	}

	if ( ! function_exists( 'is_tag' ) ) {
		/**
		 * Stub for is_tag().
		 *
		 * @return bool
		 */
		function is_tag() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_tag', false );
		}
	}

	if ( ! function_exists( 'is_sticky' ) ) {
		/**
		 * Stub for is_sticky().
		 *
		 * @return bool
		 */
		function is_sticky() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_sticky', false );
		}
	}

	if ( ! function_exists( 'is_ssl' ) ) {
		/**
		 * Stub for is_ssl().
		 *
		 * @return bool
		 */
		function is_ssl() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_ssl', false );
		}
	}

	if ( ! function_exists( 'is_plugin_active' ) ) {
		/**
		 * Stub for is_plugin_active().
		 *
		 * @param string $plugin Plugin path.
		 * @return bool
		 */
		function is_plugin_active( $plugin ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_plugin_active', false );
		}
	}

	if ( ! function_exists( 'current_user_can' ) ) {
		/**
		 * Stub for current_user_can().
		 *
		 * @param string $capability Capability name.
		 * @return bool
		 */
		function current_user_can( $capability ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_current_user_can', false );
		}
	}

	if ( ! function_exists( 'is_woocommerce' ) ) {
		/**
		 * Stub for is_woocommerce().
		 *
		 * @return bool
		 */
		function is_woocommerce() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_woocommerce', false );
		}
	}

	if ( ! function_exists( 'is_shop' ) ) {
		/**
		 * Stub for is_shop().
		 *
		 * @return bool
		 */
		function is_shop() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_shop', false );
		}
	}

	if ( ! function_exists( 'is_product_category' ) ) {
		/**
		 * Stub for is_product_category().
		 *
		 * @return bool
		 */
		function is_product_category() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_product_category', false );
		}
	}

	if ( ! function_exists( 'is_product_tag' ) ) {
		/**
		 * Stub for is_product_tag().
		 *
		 * @return bool
		 */
		function is_product_tag() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_product_tag', false );
		}
	}

	if ( ! function_exists( 'get_locale' ) ) {
		/**
		 * Stub for get_locale().
		 *
		 * @return string
		 */
		function get_locale() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return (string) fold_stub_value( 'fold_stub_locale', 'en_US' );
		}
	}

	if ( ! function_exists( 'get_template_directory' ) ) {
		/**
		 * Stub for get_template_directory().
		 *
		 * @return string
		 */
		function get_template_directory() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return dirname( __DIR__ );
		}
	}

	if ( ! function_exists( 'get_template_directory_uri' ) ) {
		/**
		 * Stub for get_template_directory_uri().
		 *
		 * @return string
		 */
		function get_template_directory_uri() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return (string) fold_stub_value( 'fold_stub_template_directory_uri', 'https://example.test/wp-content/themes/fold' );
		}
	}

	if ( ! function_exists( 'get_stylesheet_directory_uri' ) ) {
		/**
		 * Stub for get_stylesheet_directory_uri().
		 *
		 * @return string
		 */
		function get_stylesheet_directory_uri() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return 'https://example.test/wp-content/themes/fold';
		}
	}

	if ( ! function_exists( 'get_stylesheet_uri' ) ) {
		/**
		 * Stub for get_stylesheet_uri().
		 *
		 * @return string
		 */
		function get_stylesheet_uri() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return 'https://example.test/wp-content/themes/fold/style.css';
		}
	}

	if ( ! function_exists( 'get_bloginfo' ) ) {
		/**
		 * Stub for get_bloginfo().
		 *
		 * @param string $show Data to retrieve.
		 * @return string
		 */
		function get_bloginfo( $show = '' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( 'description' === $show && array_key_exists( 'fold_stub_blog_description', $GLOBALS ) && null !== $GLOBALS['fold_stub_blog_description'] ) {
				return (string) $GLOBALS['fold_stub_blog_description'];
			}
			return (string) fold_stub_value( 'fold_stub_blog_name', 'Fold Test Site' );
		}
	}

	if ( ! function_exists( 'wp_get_theme' ) ) {
		/**
		 * Stub for wp_get_theme().
		 *
		 * @return Fold_Stub_Theme
		 */
		function wp_get_theme() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return new Fold_Stub_Theme();
		}
	}

	if ( ! function_exists( 'home_url' ) ) {
		/**
		 * Stub for home_url().
		 *
		 * @param string $path Path to append.
		 * @return string
		 */
		function home_url( $path = '' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return 'https://example.test' . ( is_string( $path ) ? $path : '' );
		}
	}

	if ( ! function_exists( 'site_url' ) ) {
		/**
		 * Stub for site_url().
		 *
		 * @param string $path Path to append.
		 * @return string
		 */
		function site_url( $path = '' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return 'https://example.test' . ( is_string( $path ) ? $path : '' );
		}
	}

	if ( ! function_exists( 'admin_url' ) ) {
		/**
		 * Stub for admin_url().
		 *
		 * @param string $path Path to append.
		 * @return string
		 */
		function admin_url( $path = '' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return 'https://example.test/wp-admin/' . ( is_string( $path ) ? $path : '' );
		}
	}

	if ( ! function_exists( 'get_admin_url' ) ) {
		/**
		 * Stub for get_admin_url().
		 *
		 * @param mixed  $blog_id Blog ID (unused).
		 * @param string $path    Path to append.
		 * @return string
		 */
		function get_admin_url( $blog_id = null, $path = '' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return 'https://example.test/wp-admin/' . ( is_string( $path ) ? $path : '' );
		}
	}

	if ( ! function_exists( '__' ) ) {
		/**
		 * Stub for __().
		 *
		 * @param string $text   Text to translate.
		 * @param string $domain Text domain.
		 * @return string
		 */
		function __( $text, $domain = 'default' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return $text;
		}
	}

	if ( ! function_exists( '_e' ) ) {
		/**
		 * Stub for _e().
		 *
		 * @param string $text   Text to translate.
		 * @param string $domain Text domain.
		 * @return void
		 */
		function _e( $text, $domain = 'default' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			echo esc_html( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub escapes its input.
		}
	}

	if ( ! function_exists( 'esc_html__' ) ) {
		/**
		 * Stub for esc_html__().
		 *
		 * @param string $text   Text to translate.
		 * @param string $domain Text domain.
		 * @return string
		 */
		function esc_html__( $text, $domain = 'default' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return $text;
		}
	}

	if ( ! function_exists( 'esc_html_e' ) ) {
		/**
		 * Stub for esc_html_e().
		 *
		 * @param string $text   Text to translate.
		 * @param string $domain Text domain.
		 * @return void
		 */
		function esc_html_e( $text, $domain = 'default' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			echo esc_html( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub escapes its input.
		}
	}

	if ( ! function_exists( 'esc_attr__' ) ) {
		/**
		 * Stub for esc_attr__().
		 *
		 * @param string $text   Text to translate.
		 * @param string $domain Text domain.
		 * @return string
		 */
		function esc_attr__( $text, $domain = 'default' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return $text;
		}
	}

	if ( ! function_exists( 'esc_attr_e' ) ) {
		/**
		 * Stub for esc_attr_e().
		 *
		 * @param string $text   Text to translate.
		 * @param string $domain Text domain.
		 * @return void
		 */
		function esc_attr_e( $text, $domain = 'default' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			echo esc_attr( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub escapes its input.
		}
	}

	if ( ! function_exists( 'esc_html' ) ) {
		/**
		 * Stub for esc_html().
		 *
		 * @param mixed $text Text to escape.
		 * @return string
		 */
		function esc_html( $text ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return is_scalar( $text ) ? (string) $text : '';
		}
	}

	if ( ! function_exists( 'esc_attr' ) ) {
		/**
		 * Stub for esc_attr().
		 *
		 * @param mixed $text Text to escape.
		 * @return string
		 */
		function esc_attr( $text ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return is_scalar( $text ) ? (string) $text : '';
		}
	}

	if ( ! function_exists( 'esc_url' ) ) {
		/**
		 * Stub for esc_url().
		 *
		 * @param mixed $url URL to escape.
		 * @return string
		 */
		function esc_url( $url ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return is_scalar( $url ) ? (string) $url : '';
		}
	}

	if ( ! function_exists( 'esc_js' ) ) {
		/**
		 * Stub for esc_js().
		 *
		 * @param mixed $text Text to escape.
		 * @return string
		 */
		function esc_js( $text ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return is_scalar( $text ) ? (string) $text : '';
		}
	}

	if ( ! function_exists( 'sanitize_text_field' ) ) {
		/**
		 * Stub for sanitize_text_field().
		 *
		 * @param mixed $input Input to sanitize.
		 * @return mixed
		 */
		function sanitize_text_field( $input ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return is_string( $input ) ? trim( $input ) : $input;
		}
	}

	if ( ! function_exists( 'sanitize_html_class' ) ) {
		/**
		 * Stub for sanitize_html_class().
		 *
		 * @param mixed $class Class name to sanitize.
		 * @return string
		 */
		function sanitize_html_class( $class ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$class = is_string( $class ) ? $class : '';
			return (string) preg_replace( '/[^A-Za-z0-9_-]/', '-', $class );
		}
	}

	if ( ! function_exists( 'wp_kses_post' ) ) {
		/**
		 * Stub for wp_kses_post().
		 *
		 * @param mixed $data Data to filter.
		 * @return mixed
		 */
		function wp_kses_post( $data ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return $data;
		}
	}

	if ( ! function_exists( 'wp_strip_all_tags' ) ) {
		/**
		 * Stub for wp_strip_all_tags().
		 *
		 * @param string $string String to strip.
		 * @return string
		 */
		function wp_strip_all_tags( $string ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return strip_tags( (string) $string );
		}
	}

	if ( ! function_exists( 'wp_parse_url' ) ) {
		/**
		 * Stub for wp_parse_url().
		 *
		 * @param string $url       URL to parse.
		 * @param int    $component URL component to return.
		 * @return mixed
		 */
		function wp_parse_url( $url, $component = -1 ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( -1 === $component ) {
				return parse_url( (string) $url );
			}
			return parse_url( (string) $url, $component );
		}
	}

	if ( ! function_exists( 'wp_unslash' ) ) {
		/**
		 * Stub for wp_unslash().
		 *
		 * @param mixed $value Value to unslash.
		 * @return mixed
		 */
		function wp_unslash( $value ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( is_array( $value ) ) {
				return array_map( 'wp_unslash', $value );
			}
			return is_string( $value ) ? stripslashes( $value ) : $value;
		}
	}

	if ( ! function_exists( 'wp_parse_args' ) ) {
		/**
		 * Stub for wp_parse_args().
		 *
		 * @param mixed $args     Arguments.
		 * @param array $defaults Default arguments.
		 * @return array
		 */
		function wp_parse_args( $args, $defaults = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( is_object( $args ) ) {
				$args = get_object_vars( $args );
			} elseif ( is_string( $args ) ) {
				$parsed = array();
				parse_str( $args, $parsed );
				$args = $parsed;
			}
			if ( ! is_array( $args ) ) {
				$args = array();
			}
			return array_merge( is_array( $defaults ) ? $defaults : array(), $args );
		}
	}

	if ( ! function_exists( 'wp_check_filetype' ) ) {
		/**
		 * Stub for wp_check_filetype().
		 *
		 * @param string $filename File name.
		 * @param array  $mimes    Allowed extension => mime map.
		 * @return array<string, mixed>
		 */
		function wp_check_filetype( $filename, $mimes = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$extension = strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) );
			if ( is_array( $mimes ) ) {
				foreach ( $mimes as $extensions => $mime ) {
					$parts = explode( '|', (string) $extensions );
					if ( in_array( $extension, $parts, true ) ) {
						return array(
							'ext'  => $extension,
							'type' => $mime,
						);
					}
				}
			}
			return array(
				'ext'  => false,
				'type' => false,
			);
		}
	}

	if ( ! function_exists( 'wp_json_encode' ) ) {
		/**
		 * Stub for wp_json_encode().
		 *
		 * @param mixed $data    Data to encode.
		 * @param int   $options JSON options.
		 * @param int   $depth   JSON depth.
		 * @return string
		 */
		function wp_json_encode( $data, $options = 0, $depth = 512 ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$encoded = json_encode( $data, is_int( $options ) ? $options : 0, is_int( $depth ) ? $depth : 512 );
			return false === $encoded ? '' : $encoded;
		}
	}

	if ( ! function_exists( '__return_empty_string' ) ) {
		/**
		 * Stub for __return_empty_string().
		 *
		 * @return string
		 */
		function __return_empty_string() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return '';
		}
	}

	if ( ! function_exists( 'load_theme_textdomain' ) ) {
		/**
		 * Stub for load_theme_textdomain().
		 *
		 * @param string $domain Text domain.
		 * @param string $path   Languages path.
		 * @return bool
		 */
		function load_theme_textdomain( $domain, $path = false ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_textdomains'][] = array( $domain, $path );
			return true;
		}
	}

	if ( ! function_exists( 'add_theme_support' ) ) {
		/**
		 * Stub for add_theme_support().
		 *
		 * @param string $feature Theme feature.
		 * @param mixed  $args    Feature arguments.
		 * @return bool
		 */
		function add_theme_support( $feature, $args = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_theme_supports'][ $feature ] = $args;
			return true;
		}
	}

	if ( ! function_exists( 'register_default_headers' ) ) {
		/**
		 * Stub for register_default_headers().
		 *
		 * @param array $headers Default headers.
		 * @return void
		 */
		function register_default_headers( $headers ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_default_headers'] = $headers;
		}
	}

	if ( ! function_exists( 'register_nav_menus' ) ) {
		/**
		 * Stub for register_nav_menus().
		 *
		 * @param array $locations Menu locations.
		 * @return void
		 */
		function register_nav_menus( $locations ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_nav_menus'] = $locations;
		}
	}

	if ( ! function_exists( 'add_management_page' ) ) {
		/**
		 * Stub for add_management_page().
		 *
		 * @param string $page_title Page title.
		 * @param string $menu_title Menu title.
		 * @param string $capability Capability required.
		 * @param string $menu_slug  Menu slug.
		 * @param mixed  $callback   Render callback.
		 * @param string $position   Menu position (unused).
		 * @return string Menu slug.
		 */
		function add_management_page( $page_title, $menu_title, $capability, $menu_slug, $callback = '', $position = '' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			$GLOBALS['fold_stub_menu_pages'][] = array(
				'page_title' => $page_title,
				'menu_title' => $menu_title,
				'capability' => $capability,
				'menu_slug'  => $menu_slug,
				'callback'   => $callback,
				'position'   => $position,
			);
			return $menu_slug;
		}
	}

	if ( ! function_exists( 'add_image_size' ) ) {
		/**
		 * Stub for add_image_size().
		 *
		 * @param string $name   Image size name.
		 * @param int    $width  Width.
		 * @param int    $height Height.
		 * @param bool   $crop   Crop flag.
		 * @return void
		 */
		function add_image_size( $name, $width = 0, $height = 0, $crop = false ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_image_sizes'][ $name ] = array( $width, $height, $crop );
		}
	}

	if ( ! function_exists( 'add_editor_style' ) ) {
		/**
		 * Stub for add_editor_style().
		 *
		 * @param mixed $stylesheet Stylesheet path(s).
		 * @return void
		 */
		function add_editor_style( $stylesheet = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			foreach ( (array) $stylesheet as $style ) {
				$GLOBALS['fold_stub_editor_styles'][] = $style;
			}
		}
	}

	if ( ! function_exists( 'register_sidebar' ) ) {
		/**
		 * Stub for register_sidebar().
		 *
		 * @param array $args Sidebar arguments.
		 * @return string Sidebar ID.
		 */
		function register_sidebar( $args = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_sidebars'][] = $args;
			return isset( $args['id'] ) ? (string) $args['id'] : '';
		}
	}

	if ( ! function_exists( 'wp_enqueue_script' ) ) {
		/**
		 * Stub for wp_enqueue_script().
		 *
		 * @param string $handle Handle.
		 * @param string $src    Source URL.
		 * @param array  $deps   Dependencies.
		 * @param mixed  $ver    Version.
		 * @param mixed  $args   Extra arguments.
		 * @return bool
		 */
		function wp_enqueue_script( $handle, $src = '', $deps = array(), $ver = false, $args = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_enqueued_scripts'][ $handle ] = array(
				'src'  => $src,
				'deps' => $deps,
				'ver'  => $ver,
				'args' => $args,
			);
			return true;
		}
	}

	if ( ! function_exists( 'wp_enqueue_style' ) ) {
		/**
		 * Stub for wp_enqueue_style().
		 *
		 * @param string $handle Handle.
		 * @param string $src    Source URL.
		 * @param array  $deps   Dependencies.
		 * @param mixed  $ver    Version.
		 * @param string $media  Media.
		 * @return bool
		 */
		function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false, $media = 'all' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_enqueued_styles'][ $handle ] = array(
				'src'   => $src,
				'deps'  => $deps,
				'ver'   => $ver,
				'media' => $media,
			);
			return true;
		}
	}

	if ( ! function_exists( 'wp_style_add_data' ) ) {
		/**
		 * Stub for wp_style_add_data().
		 *
		 * @param string $handle Handle.
		 * @param string $key    Data key.
		 * @param mixed  $value  Data value.
		 * @return bool
		 */
		function wp_style_add_data( $handle, $key, $value ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_style_data'][ $handle ][ $key ] = $value;
			return true;
		}
	}

	if ( ! function_exists( 'wp_add_inline_style' ) ) {
		/**
		 * Stub for wp_add_inline_style().
		 *
		 * @param string $handle Handle.
		 * @param string $data   Inline CSS.
		 * @return bool
		 */
		function wp_add_inline_style( $handle, $data ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_inline_styles'][ $handle ] = $data;
			return true;
		}
	}

	if ( ! function_exists( 'get_the_ID' ) ) {
		/**
		 * Stub for get_the_ID().
		 *
		 * @return mixed
		 */
		function get_the_ID() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_value( 'fold_stub_the_id', 1 );
		}
	}

	if ( ! function_exists( 'get_permalink' ) ) {
		/**
		 * Stub for get_permalink().
		 *
		 * @param mixed $post Post reference.
		 * @return mixed
		 */
		function get_permalink( $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( is_object( $post ) ) {
				if ( isset( $post->permalink ) && is_string( $post->permalink ) && '' !== trim( $post->permalink ) ) {
					return $post->permalink;
				}
				if ( isset( $post->url ) && is_string( $post->url ) && '' !== trim( $post->url ) ) {
					return $post->url;
				}
				$post = isset( $post->ID ) ? (int) $post->ID : null;
			}
			if ( is_numeric( $post ) && (int) $post > 0 ) {
				$posts = fold_stub_value( 'fold_stub_sitemap_posts', array() );
				if ( is_array( $posts ) ) {
					foreach ( $posts as $candidate ) {
						if ( is_object( $candidate ) && isset( $candidate->ID ) && (int) $candidate->ID === (int) $post ) {
							if ( isset( $candidate->permalink ) && is_string( $candidate->permalink ) && '' !== trim( $candidate->permalink ) ) {
								return $candidate->permalink;
							}
							if ( isset( $candidate->url ) && is_string( $candidate->url ) && '' !== trim( $candidate->url ) ) {
								return $candidate->url;
							}
						}
					}
				}
			}
			return fold_stub_value( 'fold_stub_permalink', 'https://example.test/sample-post' );
		}
	}

	if ( ! function_exists( 'wp_get_canonical_url' ) ) {
		/**
		 * Stub for wp_get_canonical_url().
		 *
		 * @param mixed $post Post reference.
		 * @return mixed Configured canonical URL, or false when none is configured.
		 */
		function wp_get_canonical_url( $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			$GLOBALS['fold_stub_canonical_url_calls'] = ( isset( $GLOBALS['fold_stub_canonical_url_calls'] ) ? (int) $GLOBALS['fold_stub_canonical_url_calls'] : 0 ) + 1;
			return fold_stub_value( 'fold_stub_canonical_url', false );
		}
	}

	if ( ! function_exists( 'get_term_link' ) ) {
		/**
		 * Stub for get_term_link().
		 *
		 * @param mixed  $term     Term reference.
		 * @param string $taxonomy Taxonomy name.
		 * @return mixed Configured term link.
		 */
		function get_term_link( $term = null, $taxonomy = '' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( is_object( $term ) ) {
				if ( isset( $term->link ) && is_string( $term->link ) && '' !== trim( $term->link ) ) {
					return $term->link;
				}
				if ( isset( $term->url ) && is_string( $term->url ) && '' !== trim( $term->url ) ) {
					return $term->url;
				}
				$term = isset( $term->term_id ) ? (int) $term->term_id : null;
			}
			if ( is_numeric( $term ) && (int) $term > 0 ) {
				$terms = fold_stub_value( 'fold_stub_sitemap_terms', array() );
				if ( is_array( $terms ) ) {
					foreach ( $terms as $candidate ) {
						if ( is_object( $candidate ) && isset( $candidate->term_id ) && (int) $candidate->term_id === (int) $term ) {
							if ( '' !== (string) $taxonomy && isset( $candidate->taxonomy ) && (string) $candidate->taxonomy !== (string) $taxonomy ) {
								continue;
							}
							if ( isset( $candidate->link ) && is_string( $candidate->link ) && '' !== trim( $candidate->link ) ) {
								return $candidate->link;
							}
							if ( isset( $candidate->url ) && is_string( $candidate->url ) && '' !== trim( $candidate->url ) ) {
								return $candidate->url;
							}
						}
					}
				}
			}
			return fold_stub_value( 'fold_stub_term_link', 'https://example.test/category/news/' );
		}
	}

	if ( ! function_exists( 'get_posts' ) ) {
		/**
		 * Stub for get_posts().
		 *
		 * Posts are read from the fold_stub_sitemap_posts global and
		 * filtered by the post_type and post_status query arguments
		 * when the stub objects carry those properties; the query
		 * arguments are recorded in fold_stub_sitemap_posts_args.
		 *
		 * @param array<string, mixed> $args Query arguments.
		 * @return array<int, mixed>
		 */
		function get_posts( $args = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_sitemap_posts_args'] = $args;
			$posts                                   = fold_stub_value( 'fold_stub_sitemap_posts', array() );
			if ( ! is_array( $posts ) ) {
				return array();
			}
			$post_types    = isset( $args['post_type'] ) ? (array) $args['post_type'] : null;
			$post_status   = isset( $args['post_status'] ) ? $args['post_status'] : null;
			$post_statuses = 'any' === $post_status || null === $post_status ? null : (array) $post_status;
			$filtered     = array();
			foreach ( $posts as $post ) {
				if ( ! is_object( $post ) ) {
					continue;
				}
				if ( null !== $post_types && isset( $post->post_type ) && ! in_array( $post->post_type, $post_types, true ) ) {
					continue;
				}
				if ( null !== $post_statuses && isset( $post->post_status ) && ! in_array( $post->post_status, $post_statuses, true ) ) {
					continue;
				}
				$filtered[] = $post;
			}
			$per_page = isset( $args['posts_per_page'] ) ? (int) $args['posts_per_page'] : 0;
			if ( $per_page > 0 ) {
				$filtered = array_slice( $filtered, 0, $per_page );
			}
			return $filtered;
		}
	}

	if ( ! function_exists( 'get_terms' ) ) {
		/**
		 * Stub for get_terms().
		 *
		 * Terms are read from the fold_stub_sitemap_terms global and
		 * filtered by the taxonomy and hide_empty query arguments
		 * when the stub objects carry those properties; the query
		 * arguments are recorded in fold_stub_sitemap_terms_args.
		 *
		 * @param array<string, mixed> $args Query arguments.
		 * @return array<int, mixed>
		 */
		function get_terms( $args = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_sitemap_terms_args'] = $args;
			$terms                                   = fold_stub_value( 'fold_stub_sitemap_terms', array() );
			if ( ! is_array( $terms ) ) {
				return array();
			}
			$taxonomy   = isset( $args['taxonomy'] ) ? (string) $args['taxonomy'] : '';
			$hide_empty = ! empty( $args['hide_empty'] );
			$filtered   = array();
			foreach ( $terms as $term ) {
				if ( ! is_object( $term ) ) {
					continue;
				}
				if ( '' !== $taxonomy && isset( $term->taxonomy ) && (string) $term->taxonomy !== $taxonomy ) {
					continue;
				}
				if ( $hide_empty && isset( $term->count ) && 0 === (int) $term->count ) {
					continue;
				}
				$filtered[] = $term;
			}
			return $filtered;
		}
	}

	if ( ! function_exists( 'get_transient' ) ) {
		/**
		 * Stub for get_transient().
		 *
		 * @param string $transient Transient name.
		 * @return mixed Stored value, or false when missing.
		 */
		function get_transient( $transient ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$transients = fold_stub_value( 'fold_stub_transients', array() );
			return is_array( $transients ) && array_key_exists( $transient, $transients ) ? $transients[ $transient ] : false;
		}
	}

	if ( ! function_exists( 'set_transient' ) ) {
		/**
		 * Stub for set_transient().
		 *
		 * @param string $transient  Transient name.
		 * @param mixed  $value      Value to store.
		 * @param int    $expiration Lifetime in seconds.
		 * @return bool
		 */
		function set_transient( $transient, $value, $expiration = 0 ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( ! isset( $GLOBALS['fold_stub_transients'] ) || ! is_array( $GLOBALS['fold_stub_transients'] ) ) {
				$GLOBALS['fold_stub_transients'] = array();
			}
			$GLOBALS['fold_stub_transients'][ $transient ] = $value;
			if ( ! isset( $GLOBALS['fold_stub_transient_expirations'] ) || ! is_array( $GLOBALS['fold_stub_transient_expirations'] ) ) {
				$GLOBALS['fold_stub_transient_expirations'] = array();
			}
			$GLOBALS['fold_stub_transient_expirations'][ $transient ] = $expiration;
			return true;
		}
	}

	if ( ! function_exists( 'delete_transient' ) ) {
		/**
		 * Stub for delete_transient().
		 *
		 * @param string $transient Transient name.
		 * @return bool
		 */
		function delete_transient( $transient ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( isset( $GLOBALS['fold_stub_transients'] ) && is_array( $GLOBALS['fold_stub_transients'] ) ) {
				unset( $GLOBALS['fold_stub_transients'][ $transient ] );
			}
			if ( isset( $GLOBALS['fold_stub_transient_expirations'] ) && is_array( $GLOBALS['fold_stub_transient_expirations'] ) ) {
				unset( $GLOBALS['fold_stub_transient_expirations'][ $transient ] );
			}
			return true;
		}
	}

	if ( ! function_exists( 'status_header' ) ) {
		/**
		 * Stub for status_header().
		 *
		 * @param int    $code        HTTP status code.
		 * @param string $description Status description (unused).
		 * @return bool
		 */
		function status_header( $code = 200, $description = '' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			$messages = array(
				200 => 'HTTP/1.1 200 OK',
				400 => 'HTTP/1.1 400 Bad Request',
				403 => 'HTTP/1.1 403 Forbidden',
				404 => 'HTTP/1.1 404 Not Found',
			);
			$code     = (int) $code;
			$GLOBALS['fold_stub_headers'][] = isset( $messages[ $code ] ) ? $messages[ $code ] : (string) $code;
			return true;
		}
	}

	if ( ! function_exists( 'get_the_title' ) ) {
		/**
		 * Stub for get_the_title().
		 *
		 * @param mixed $post Post reference.
		 * @return string
		 */
		function get_the_title( $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( is_object( $post ) && isset( $post->post_title ) && is_string( $post->post_title ) && '' !== trim( $post->post_title ) ) {
				return $post->post_title;
			}
			return (string) fold_stub_value( 'fold_stub_the_title', 'Sample Post' );
		}
	}

	if ( ! function_exists( 'the_title' ) ) {
		/**
		 * Stub for the_title().
		 *
		 * @param string $before Markup before the title.
		 * @param string $after Markup after the title.
		 * @param bool   $echo Whether to echo the title.
		 * @return string|null The title, or null when echoed.
		 */
		function the_title( $before = '', $after = '', $echo = true ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$title = (string) $before . get_the_title() . (string) $after;
			if ( $echo ) {
				echo $title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub markup comes from the caller, like WordPress core.
				return null;
			}
			return $title;
		}
	}

	if ( ! function_exists( 'has_excerpt' ) ) {
		/**
		 * Stub for has_excerpt().
		 *
		 * @param mixed $post Post reference (unused unless it carries an excerpt).
		 * @return bool
		 */
		function has_excerpt( $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( is_object( $post ) && isset( $post->post_excerpt ) && is_string( $post->post_excerpt ) && '' !== trim( $post->post_excerpt ) ) {
				return true;
			}
			return fold_stub_bool( 'fold_stub_has_excerpt', false );
		}
	}

	if ( ! function_exists( 'get_the_excerpt' ) ) {
		/**
		 * Stub for get_the_excerpt().
		 *
		 * @param mixed $post Post reference.
		 * @return string
		 */
		function get_the_excerpt( $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( is_object( $post ) && isset( $post->post_excerpt ) && is_string( $post->post_excerpt ) ) {
				return $post->post_excerpt;
			}
			return (string) fold_stub_value( 'fold_stub_the_excerpt', '' );
		}
	}

	if ( ! function_exists( 'single_tag_title' ) ) {
		/**
		 * Stub for single_tag_title().
		 *
		 * @param string $prefix Prefix.
		 * @param bool   $display Whether to display.
		 * @return string
		 */
		function single_tag_title( $prefix = '', $display = true ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$title = (string) fold_stub_value( 'fold_stub_tag_title', 'News Tag' );
			if ( $display ) {
				echo esc_html( $prefix . $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub escapes its input.
				return '';
			}
			return $prefix . $title;
		}
	}

	if ( ! function_exists( 'get_the_archive_title' ) ) {
		/**
		 * Stub for get_the_archive_title().
		 *
		 * @return string
		 */
		function get_the_archive_title() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return (string) fold_stub_value( 'fold_stub_archive_title', 'Category: News' );
		}
	}

	if ( ! function_exists( 'wp_title' ) ) {
		/**
		 * Stub for wp_title(), building the raw core title.
		 *
		 * The raw title is taken from the fold_stub_wp_title global
		 * when one is configured; otherwise it is built from the
		 * tag, archive or post title (or the site name plus tagline
		 * on the home/front page) and the site name is appended on
		 * the right or prepended on the left with the separator,
		 * like WordPress core. The call arguments are recorded in
		 * the fold_stub_wp_title_args global.
		 *
		 * @param string $sep         Separator.
		 * @param bool   $display     Whether to display.
		 * @param string $seplocation Separator location.
		 * @return string Raw title.
		 */
		function wp_title( $sep = '|', $display = true, $seplocation = '' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_wp_title_args']  = array( $sep, $display, $seplocation );
			$GLOBALS['fold_stub_wp_title_calls'] = isset( $GLOBALS['fold_stub_wp_title_calls'] ) ? (int) $GLOBALS['fold_stub_wp_title_calls'] + 1 : 1;
			$raw                                 = fold_stub_value( 'fold_stub_wp_title', null );
			if ( null === $raw ) {
				$site_name = (string) fold_stub_value( 'fold_stub_blog_name', 'Fold Test Site' );
				$is_home   = ( function_exists( 'is_home' ) && is_home() ) || ( function_exists( 'is_front_page' ) && is_front_page() );
				if ( $is_home ) {
					$raw     = $site_name;
					$tagline = get_bloginfo( 'description' );
					if ( is_string( $tagline ) && '' !== trim( $tagline ) && $tagline !== $site_name ) {
						$raw .= ' | ' . $tagline;
					}
				} else {
					if ( function_exists( 'is_tag' ) && is_tag() ) {
						$page_title = single_tag_title( '', false );
					} elseif ( function_exists( 'is_archive' ) && is_archive() ) {
						$page_title = get_the_archive_title();
					} else {
						$page_title = get_the_title();
					}
					$raw = is_string( $page_title ) ? $page_title : '';
					if ( '' !== trim( $site_name ) && '' !== trim( $raw ) ) {
						if ( 'left' === $seplocation ) {
							$raw = $site_name . ' ' . $sep . ' ' . $raw;
						} elseif ( 'right' === $seplocation ) {
							$raw .= ' ' . $sep . ' ' . $site_name;
						}
					}
				}
			}
			$raw = is_string( $raw ) ? $raw : ( $raw ? (string) $raw : '' );
			if ( $display ) {
				echo $raw; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub prints its raw title markup.
			}
			return $raw;
		}
	}

	if ( ! function_exists( 'get_post_format' ) ) {
		/**
		 * Stub for get_post_format().
		 *
		 * @param mixed $post Post reference.
		 * @return mixed
		 */
		function get_post_format( $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return fold_stub_value( 'fold_stub_post_format', false );
		}
	}

	if ( ! function_exists( 'get_the_date' ) ) {
		/**
		 * Stub for get_the_date().
		 *
		 * @param string $format Date format.
		 * @param mixed  $post   Post reference.
		 * @return string
		 */
		function get_the_date( $format = '', $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			if ( DATE_W3C === $format ) {
				return (string) fold_stub_value( 'fold_stub_the_date_w3c', '2026-01-02T10:00:00+00:00' );
			}
			return (string) fold_stub_value( 'fold_stub_the_date', '2026-01-02' );
		}
	}

	if ( ! function_exists( 'get_the_modified_date' ) ) {
		/**
		 * Stub for get_the_modified_date().
		 *
		 * @param string $format Date format.
		 * @param mixed  $post   Post reference.
		 * @return string
		 */
		function get_the_modified_date( $format = '', $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			if ( DATE_W3C === $format ) {
				return '2026-01-03T10:00:00+00:00';
			}
			return '2026-01-03';
		}
	}

	if ( ! function_exists( 'get_the_author_meta' ) ) {
		/**
		 * Stub for get_the_author_meta().
		 *
		 * @param string $field   User meta field.
		 * @param mixed  $user_id User ID (unused).
		 * @return string
		 */
		function get_the_author_meta( $field, $user_id = false ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			if ( 'display_name' === $field ) {
				return (string) fold_stub_value( 'fold_stub_author_display_name', '' );
			}
			return '';
		}
	}

	if ( ! function_exists( 'get_the_author' ) ) {
		/**
		 * Stub for get_the_author().
		 *
		 * @return string
		 */
		function get_the_author() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return (string) fold_stub_value( 'fold_stub_the_author', '' );
		}
	}

	if ( ! function_exists( 'has_post_thumbnail' ) ) {
		/**
		 * Stub for has_post_thumbnail().
		 *
		 * @param mixed $post Post reference.
		 * @return bool
		 */
		function has_post_thumbnail( $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( is_object( $post ) && isset( $post->_thumbnail_id ) && is_numeric( $post->_thumbnail_id ) && (int) $post->_thumbnail_id > 0 ) {
				return true;
			}
			if ( fold_stub_bool( 'fold_stub_has_post_thumbnail', false ) ) {
				return true;
			}
			$thumbnail_id = fold_stub_value( 'fold_stub_post_thumbnail_id', 0 );
			return is_numeric( $thumbnail_id ) && (int) $thumbnail_id > 0;
		}
	}

	if ( ! function_exists( 'get_post_thumbnail_id' ) ) {
		/**
		 * Stub for get_post_thumbnail_id().
		 *
		 * @param mixed $post Post reference.
		 * @return mixed
		 */
		function get_post_thumbnail_id( $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( is_object( $post ) && isset( $post->_thumbnail_id ) ) {
				return $post->_thumbnail_id;
			}
			return fold_stub_value( 'fold_stub_post_thumbnail_id', 0 );
		}
	}

	if ( ! function_exists( 'get_the_post_thumbnail_url' ) ) {
		/**
		 * Stub for get_the_post_thumbnail_url().
		 *
		 * @param mixed  $post Post reference (unused).
		 * @param string $size Image size name (unused).
		 * @return string
		 */
		function get_the_post_thumbnail_url( $post = null, $size = 'post-thumbnail' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return (string) fold_stub_value( 'fold_stub_post_thumbnail_url', '' );
		}
	}

	if ( ! function_exists( 'edit_post_link' ) ) {
		/**
		 * Stub for edit_post_link().
		 *
		 * @param string $text   Link text.
		 * @param string $before Before markup.
		 * @param string $after  After markup.
		 * @return void
		 */
		function edit_post_link( $text = '', $before = '', $after = '' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_edit_post_link_args'] = array( $text, $before, $after );
			echo $before . '<a href="https://example.test/wp-admin/post.php?post=1&amp;action=edit">' . $text . '</a>' . $after; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub records trusted test markup.
		}
	}

	if ( ! function_exists( 'comment_form' ) ) {
		/**
		 * Stub for comment_form().
		 *
		 * @param array $args Comment form arguments.
		 * @return void
		 */
		function comment_form( $args = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			echo fold_stub_value( 'fold_stub_comment_form_html', '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Configured test markup.
		}
	}

	if ( ! function_exists( 'paginate_links' ) ) {
		/**
		 * Stub for paginate_links().
		 *
		 * @param array $args Pagination arguments.
		 * @return mixed
		 */
		function paginate_links( $args = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_paginate_links_args'] = $args;
			return fold_stub_value( 'fold_stub_paginate_links', '' );
		}
	}

	if ( ! function_exists( 'paginate_comments_links' ) ) {
		/**
		 * Stub for paginate_comments_links().
		 *
		 * @param array $args Pagination arguments.
		 * @return mixed
		 */
		function paginate_comments_links( $args = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return fold_stub_value( 'fold_stub_paginate_comments_links', '' );
		}
	}

	if ( ! function_exists( '_navigation_markup' ) ) {
		/**
		 * Stub for _navigation_markup().
		 *
		 * @param string $links Navigation links.
		 * @param string $class Navigation class.
		 * @param string $text  Screen reader text.
		 * @return string
		 */
		function _navigation_markup( $links, $class, $text = '' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return '<nav class="' . $class . '">' . $links . '</nav>';
		}
	}

	if ( ! function_exists( 'wp_get_current_commenter' ) ) {
		/**
		 * Stub for wp_get_current_commenter().
		 *
		 * @return array<string, string>
		 */
		function wp_get_current_commenter() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$commenter = fold_stub_value( 'fold_stub_commenter', array() );
			return is_array( $commenter ) ? $commenter : array();
		}
	}

	if ( ! function_exists( 'get_background_image' ) ) {
		/**
		 * Stub for get_background_image().
		 *
		 * @return string
		 */
		function get_background_image() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return (string) fold_stub_value( 'fold_stub_background_image', '' );
		}
	}

	if ( ! function_exists( 'get_background_color' ) ) {
		/**
		 * Stub for get_background_color().
		 *
		 * @return string
		 */
		function get_background_color() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return (string) fold_stub_value( 'fold_stub_background_color', 'ffffff' );
		}
	}

	if ( ! function_exists( 'get_header_textcolor' ) ) {
		/**
		 * Stub for get_header_textcolor().
		 *
		 * @return string
		 */
		function get_header_textcolor() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return (string) fold_stub_value( 'fold_stub_header_textcolor', 'ffffff' );
		}
	}

	if ( ! function_exists( 'get_queried_object' ) ) {
		/**
		 * Stub for get_queried_object().
		 *
		 * @return mixed
		 */
		function get_queried_object() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_value( 'fold_stub_queried_object', null );
		}
	}

	if ( ! function_exists( 'WC' ) ) {
		/**
		 * Stub for WooCommerce().
		 *
		 * @return Fold_Stub_WooCommerce
		 */
		function WC() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for the WooCommerce global function.
			return new Fold_Stub_WooCommerce();
		}
	}

	if ( ! function_exists( 'nocache_headers' ) ) {
		/**
		 * Stub for nocache_headers().
		 *
		 * @return bool
		 */
		function nocache_headers() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$GLOBALS['fold_stub_headers'][] = 'Cache-Control: no-cache';
			return true;
		}
	}

	if ( ! function_exists( 'get_post_mime_type' ) ) {
		/**
		 * Stub for get_post_mime_type().
		 *
		 * @param mixed $post Post or attachment ID.
		 * @return mixed
		 */
		function get_post_mime_type( $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return fold_stub_value( 'fold_stub_attachment_mime', 'image/png' );
		}
	}

	if ( ! function_exists( 'wp_get_attachment_metadata' ) ) {
		/**
		 * Stub for wp_get_attachment_metadata().
		 *
		 * @param int $id Attachment ID.
		 * @return mixed
		 */
		function wp_get_attachment_metadata( $id ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return fold_stub_value( 'fold_stub_attachment_meta', false );
		}
	}

	if ( ! function_exists( 'wp_get_attachment_url' ) ) {
		/**
		 * Stub for wp_get_attachment_url().
		 *
		 * @param int $id Attachment ID.
		 * @return string
		 */
		function wp_get_attachment_url( $id ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return 'https://example.test/uploads/icon.png';
		}
	}

	if ( ! function_exists( 'get_header_image' ) ) {
		/**
		 * Stub for get_header_image().
		 *
		 * @return mixed Configured header image URL, or false when none is configured.
		 */
		function get_header_image() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$header_image = fold_stub_value( 'fold_stub_header_image', '' );
			return is_string( $header_image ) && '' !== trim( $header_image ) ? $header_image : false;
		}
	}

	if ( ! function_exists( 'wp_get_attachment_image_url' ) ) {
		/**
		 * Stub for wp_get_attachment_image_url().
		 *
		 * @param int    $id   Attachment ID.
		 * @param string $size Image size name.
		 * @return string
		 */
		function wp_get_attachment_image_url( $id, $size = 'thumbnail' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$featured_url = fold_stub_value( 'fold_stub_featured_image_url', '' );
			if ( is_string( $featured_url ) && '' !== trim( $featured_url ) ) {
				return $featured_url;
			}
			return 'https://example.test/uploads/icon-' . ( is_string( $size ) ? $size : 'thumbnail' ) . '.png';
		}
	}

	if ( ! function_exists( 'get_avatar' ) ) {
		/**
		 * Stub for get_avatar().
		 *
		 * @param mixed $id_or_email Avatar identifier.
		 * @param int   $size        Avatar size.
		 * @param string $default    Default avatar.
		 * @param string $alt        Alt text.
		 * @param array  $args       Extra arguments.
		 * @return string
		 */
		function get_avatar( $id_or_email, $size = 96, $default = '', $alt = '', $args = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			$class = isset( $args['class'] ) && is_string( $args['class'] ) ? $args['class'] : '';
			$alt   = is_string( $alt ) && '' !== trim( $alt ) ? $alt : 'avatar';
			return '<img src="https://example.test/avatar.png" width="' . (int) $size . '" height="' . (int) $size . '" class="' . $class . '" alt="' . esc_attr( $alt ) . '">';
		}
	}

	if ( ! function_exists( 'comment_ID' ) ) {
		/**
		 * Stub for comment_ID().
		 *
		 * @return void
		 */
		function comment_ID() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			echo '1'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub prints a fixed comment ID.
		}
	}

	if ( ! function_exists( 'comment_class' ) ) {
		/**
		 * Stub for comment_class().
		 *
		 * @param mixed $class     Extra classes.
		 * @param mixed $comment_id Comment ID.
		 * @param mixed $comment   Comment object.
		 * @param bool  $echo      Whether to echo.
		 * @return string
		 */
		function comment_class( $class = '', $comment_id = null, $comment = null, $echo = true ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			$output = 'class="comment' . ( is_string( $class ) && '' !== $class ? ' ' . $class : '' ) . '"';
			if ( $echo ) {
				echo esc_attr( $output ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub escapes its input.
			}
			return $output;
		}
	}

	if ( ! function_exists( 'get_comment_author_link' ) ) {
		/**
		 * Stub for get_comment_author_link().
		 *
		 * @param mixed $comment Comment object.
		 * @return string
		 */
		function get_comment_author_link( $comment = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return '<a href="https://example.test/author">Comment Author</a>';
		}
	}

	if ( ! function_exists( 'get_comment_link' ) ) {
		/**
		 * Stub for get_comment_link().
		 *
		 * @param mixed $comment Comment object.
		 * @param mixed $args    Link arguments.
		 * @return string
		 */
		function get_comment_link( $comment = null, $args = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return 'https://example.test/sample-post/#comment-1';
		}
	}

	if ( ! function_exists( 'get_comment_time' ) ) {
		/**
		 * Stub for get_comment_time().
		 *
		 * @param string $format Date format.
		 * @param bool   $gmt    GMT flag.
		 * @param bool   $translate Translation flag.
		 * @param mixed  $comment Comment object.
		 * @return string
		 */
		function get_comment_time( $format = '', $gmt = false, $translate = false, $comment = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			if ( 'c' === $format ) {
				return '2026-01-01T11:00:00+00:00';
			}
			return '11:00:00';
		}
	}

	if ( ! function_exists( 'get_comment_date' ) ) {
		/**
		 * Stub for get_comment_date().
		 *
		 * @param string $format  Date format.
		 * @param mixed  $comment Comment object.
		 * @return string
		 */
		function get_comment_date( $format = '', $comment = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return 'January 1, 2026';
		}
	}

	if ( ! function_exists( 'comment_text' ) ) {
		/**
		 * Stub for comment_text().
		 *
		 * @param mixed $comment_id Comment ID.
		 * @param array $args       Arguments.
		 * @return void
		 */
		function comment_text( $comment_id = null, $args = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			echo '<p>Comment body text</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub prints fixed test markup.
		}
	}

	if ( ! function_exists( 'comment_reply_link' ) ) {
		/**
		 * Stub for comment_reply_link().
		 *
		 * @param array $args    Reply link arguments.
		 * @param mixed $comment Comment object.
		 * @param mixed $post    Post object.
		 * @return void
		 */
		function comment_reply_link( $args = array(), $comment = null, $post = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			echo '<a href="#comment-1" class="comment-reply-link">Reply</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub prints fixed test markup.
		}
	}

	if ( ! function_exists( 'edit_comment_link' ) ) {
		/**
		 * Stub for edit_comment_link().
		 *
		 * @param string $link   Link text.
		 * @param string $before Before markup.
		 * @param string $after  After markup.
		 * @param mixed  $comment Comment object.
		 * @return void
		 */
		function edit_comment_link( $link = '', $before = '', $after = '', $comment = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			echo $before . $link . $after; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub prints its trusted test arguments.
		}
	}

	if ( ! function_exists( 'gregdate' ) ) {
		/**
		 * Stub for the WP Parsidate gregdate() function.
		 *
		 * @param string $format    Date format.
		 * @param mixed  $timestamp Timestamp or date string.
		 * @return string
		 */
		function gregdate( $format, $timestamp = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for the WP Parsidate function.
			$time = is_numeric( $timestamp ) ? (int) $timestamp : strtotime( (string) $timestamp );
			return gmdate( (string) $format, false === $time ? 0 : $time );
		}
	}

	if ( ! function_exists( 'eng_number' ) ) {
		/**
		 * Stub for the WP Parsidate eng_number() function.
		 *
		 * @param mixed $value Value to convert.
		 * @return string
		 */
		function eng_number( $value ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for the WP Parsidate function.
			return is_scalar( $value ) ? (string) $value : '';
		}
	}

	if ( ! function_exists( 'is_category' ) ) {
		/**
		 * Stub for is_category().
		 *
		 * @return bool
		 */
		function is_category() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_is_category', false );
		}
	}

	if ( ! function_exists( 'get_queried_object_id' ) ) {
		/**
		 * Stub for get_queried_object_id().
		 *
		 * @return int
		 */
		function get_queried_object_id() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return (int) fold_stub_value( 'fold_stub_queried_object_id', 0 );
		}
	}

	if ( ! function_exists( 'get_post_meta' ) ) {
		/**
		 * Stub for get_post_meta().
		 *
		 * Values are read from the fold_stub_post_meta global as a
		 * flat "<post_id>:<key>" map or a nested per-post map.
		 *
		 * @param int    $post_id Post ID.
		 * @param string $key     Meta key.
		 * @param bool   $single  Whether to return a single value.
		 * @return mixed
		 */
		function get_post_meta( $post_id, $key = '', $single = false ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$meta = fold_stub_value( 'fold_stub_post_meta', array() );
			if ( is_array( $meta ) ) {
				$flat_key = (string) $post_id . ':' . (string) $key;
				if ( array_key_exists( $flat_key, $meta ) ) {
					return $meta[ $flat_key ];
				}
				if ( isset( $meta[ $post_id ] ) && is_array( $meta[ $post_id ] ) && array_key_exists( $key, $meta[ $post_id ] ) ) {
					return $meta[ $post_id ][ $key ];
				}
			}
			return $single ? '' : array();
		}
	}

	if ( ! function_exists( 'get_term_meta' ) ) {
		/**
		 * Stub for get_term_meta().
		 *
		 * Values are read from the fold_stub_term_meta global as a
		 * flat "<term_id>:<key>" map or a nested per-term map.
		 *
		 * @param int    $term_id Term ID.
		 * @param string $key     Meta key.
		 * @param bool   $single  Whether to return a single value.
		 * @return mixed
		 */
		function get_term_meta( $term_id, $key = '', $single = false ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$meta = fold_stub_value( 'fold_stub_term_meta', array() );
			if ( is_array( $meta ) ) {
				$flat_key = (string) $term_id . ':' . (string) $key;
				if ( array_key_exists( $flat_key, $meta ) ) {
					return $meta[ $flat_key ];
				}
				if ( isset( $meta[ $term_id ] ) && is_array( $meta[ $term_id ] ) && array_key_exists( $key, $meta[ $term_id ] ) ) {
					return $meta[ $term_id ][ $key ];
				}
			}
			return $single ? '' : array();
		}
	}

	if ( ! function_exists( 'the_title_attribute' ) ) {
		/**
		 * Stub for the_title_attribute().
		 *
		 * @param array|string $args Title attribute arguments.
		 * @return string
		 */
		function the_title_attribute( $args = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$title = esc_attr( get_the_title() );
			if ( is_array( $args ) && isset( $args['echo'] ) && false === $args['echo'] ) {
				return $title;
			}
			echo $title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub escapes its input.
			return '';
		}
	}

	if ( ! function_exists( 'wp_get_attachment_image_src' ) ) {
		/**
		 * Stub for wp_get_attachment_image_src().
		 *
		 * @param int    $id   Attachment ID.
		 * @param string $size Image size name.
		 * @return array<int, mixed>
		 */
		function wp_get_attachment_image_src( $id, $size = 'thumbnail' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return array( 'https://example.test/uploads/image-' . (int) $id . '-' . ( is_string( $size ) ? $size : 'thumbnail' ) . '.jpg', 1000, 500, false );
		}
	}

	if ( ! function_exists( 'wp_get_attachment_image_srcset' ) ) {
		/**
		 * Stub for wp_get_attachment_image_srcset().
		 *
		 * @param int    $id   Attachment ID.
		 * @param string $size Image size name.
		 * @return string
		 */
		function wp_get_attachment_image_srcset( $id, $size = 'thumbnail' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return 'https://example.test/uploads/image-' . (int) $id . '-300.jpg 300w, https://example.test/uploads/image-' . (int) $id . '-' . ( is_string( $size ) ? $size : 'thumbnail' ) . '.jpg 1000w';
		}
	}

	if ( ! function_exists( 'wp_get_attachment_image_sizes' ) ) {
		/**
		 * Stub for wp_get_attachment_image_sizes().
		 *
		 * @param int    $id   Attachment ID.
		 * @param string $size Image size name.
		 * @return string
		 */
		function wp_get_attachment_image_sizes( $id, $size = 'thumbnail' ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return '(max-width: 1000px) 100vw, 1000px';
		}
	}

	if ( ! function_exists( 'wp_prepare_attachment_for_js' ) ) {
		/**
		 * Stub for wp_prepare_attachment_for_js().
		 *
		 * Attachment data is read from the fold_stub_attachments_by_id
		 * global keyed by attachment ID.
		 *
		 * @param int $id Attachment ID.
		 * @return array<string, mixed>|false
		 */
		function wp_prepare_attachment_for_js( $id ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$attachments = fold_stub_value( 'fold_stub_attachments_by_id', array() );
			if ( is_array( $attachments ) && isset( $attachments[ $id ] ) && is_array( $attachments[ $id ] ) ) {
				return $attachments[ $id ];
			}
			return array(
				'title'       => '',
				'caption'     => '',
				'description' => '',
				'alt'         => '',
				'url'         => 'https://example.test/uploads/image-' . (int) $id . '.jpg',
				'link'        => 'https://example.test/image-' . (int) $id,
			);
		}
	}

	if ( ! function_exists( 'the_post_thumbnail' ) ) {
		/**
		 * Stub for the_post_thumbnail().
		 *
		 * Prints an image using the alt and title attributes the
		 * caller passed, like WordPress core does.
		 *
		 * @param string|array $size Image size.
		 * @param array        $attr Image attributes.
		 * @return void
		 */
		function the_post_thumbnail( $size = 'post-thumbnail', $attr = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			$alt   = isset( $attr['alt'] ) && is_string( $attr['alt'] ) ? $attr['alt'] : '';
			$title = isset( $attr['title'] ) && is_string( $attr['title'] ) ? $attr['title'] : '';
			$class = isset( $attr['class'] ) && is_string( $attr['class'] ) ? $attr['class'] : '';
			echo '<img src="https://example.test/featured-full.jpg" alt="' . esc_attr( $alt ) . '" title="' . esc_attr( $title ) . '" class="' . esc_attr( $class ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub escapes its input.
		}
	}

	if ( ! function_exists( 'attachment_url_to_postid' ) ) {
		/**
		 * Stub for attachment_url_to_postid().
		 *
		 * @param string $url Attachment URL.
		 * @return int
		 */
		function attachment_url_to_postid( $url ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- Stub for WordPress core function.
			return (int) fold_stub_value( 'fold_stub_attachment_url_to_postid', 0 );
		}
	}

	if ( ! function_exists( 'get_uploaded_header_images' ) ) {
		/**
		 * Stub for get_uploaded_header_images().
		 *
		 * @return array<int, mixed>
		 */
		function get_uploaded_header_images() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$images = fold_stub_value( 'fold_stub_uploaded_header_images', array() );
			return is_array( $images ) ? $images : array();
		}
	}

	if ( ! function_exists( 'get_custom_header' ) ) {
		/**
		 * Stub for get_custom_header().
		 *
		 * @return \stdClass Object with a url property.
		 */
		function get_custom_header() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			$header         = new \stdClass();
			$header->url    = (string) fold_stub_value( 'fold_stub_custom_header_url', '' );
			$header->width  = 1000;
			$header->height = 250;
			return $header;
		}
	}

	if ( ! function_exists( 'has_custom_header' ) ) {
		/**
		 * Stub for has_custom_header().
		 *
		 * @return bool
		 */
		function has_custom_header() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_has_custom_header', false );
		}
	}

	if ( ! function_exists( 'display_header_text' ) ) {
		/**
		 * Stub for display_header_text().
		 *
		 * @return bool
		 */
		function display_header_text() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			return fold_stub_bool( 'fold_stub_display_header_text', false );
		}
	}

	if ( ! function_exists( 'the_custom_header_markup' ) ) {
		/**
		 * Stub for the_custom_header_markup().
		 *
		 * @return void
		 */
		function the_custom_header_markup() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			echo fold_stub_value( 'fold_stub_custom_header_markup', '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Stub prints configured test markup.
		}
	}

	if ( ! function_exists( 'get_comment_author' ) ) {
		/**
		 * Stub for get_comment_author().
		 *
		 * @param mixed $comment Comment object.
		 * @return string
		 */
		function get_comment_author( $comment = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Stub for WordPress core function.
			if ( is_object( $comment ) && isset( $comment->comment_author ) && is_string( $comment->comment_author ) ) {
				return $comment->comment_author;
			}
			return (string) fold_stub_value( 'fold_stub_comment_author', '' );
		}
	}
}
