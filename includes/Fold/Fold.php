<?php
/**
 * Fold Main Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Fold
 */
class Fold extends \DediData\Singleton {

	/**
	 * Primary background mode class, set by body_classes().
	 *
	 * @var string $primary_bg_mode
	 */
	public $primary_bg_mode = 'bg-light';

	/**
	 * Secondary background mode class, set by body_classes().
	 *
	 * @var string $secondary_bg_mode
	 */
	public $secondary_bg_mode = 'bg-dark';

	/**
	 * Whether print_canonical_link() has already printed the tag.
	 *
	 * @var bool $canonical_link_printed
	 */
	private static $canonical_link_printed = false;

	/**
	 * Whether print_article_structured_data() has already printed the script.
	 *
	 * @var bool $article_structured_data_printed
	 */
	private static $article_structured_data_printed = false;

	/**
	 * Constructor
	 *
	 * Hook registration moved to Theme_Service, the singleton service
	 * booted by functions.php. This class now only holds the theme
	 * behaviour (setup, widgets, enqueues, filters and template helpers)
	 * that Theme_Service registers and exposes.
	 */
	public function __construct() {
		// Intentionally empty: see Theme_Service::__construct().
	}

	/**
	 * Sets up theme defaults and registers support for various WordPress features.
	 *
	 * Note that this function is hooked into the after_setup_theme hook, which
	 * runs before the init hook. The init hook is too late for some features, such
	 * as indicating support for post thumbnails.
	 *
	 * @return void return nothing
	 */
	public function setup(): void {
		// Make theme available for translation.
		load_theme_textdomain( 'fold', get_template_directory() . '/languages' );

		// Define and register starter content to showcase the theme on new sites.
		$starter_content = array(
			'widgets'   => array(
				'sidebar-1'               => array(
					'categories',
					'meta',
				),
				'frontend-content-top'    => array( 'text_about' ),
				'frontend-content-bottom' => array( 'text_business_info' ),
				'footer-column-1'         => array( 'calendar' ),
				'footer-column-2'         => array( 'archives' ),
				'footer-column-3'         => array( 'recent-posts' ),
				'footer-column-4'         => array( 'recent-comments' ),
			),

			// Specify the core-defined pages to create and add custom thumbnails to some of them.
			'posts'     => array(
				'home',
				'blog',
				'news',
				'about',
				'contact',
				'homepage-section',

				/*
				'homepage-section' => array(
					'thumbnail' => '{{image-espresso}}',
				),
				*/
			),

			// Default to a static front page and assign the front and posts pages.
			'options'   => array(
				'show_on_front'  => 'page',
				'page_on_front'  => '{{home}}',
				'page_for_posts' => '{{blog}}',
			),

			// Set up nav menus for each of the two areas registered in the theme.
			'nav_menus' => array(
				// Assign a menu to the "top" location.
				'primary'      => array(
					'name'  => __( 'Top Menu', 'fold' ),
					'items' => array(
						// Note that the core "home" page is actually a link in case a static front page is not used.
						'link_home',
						'page_about',
						'page_blog',
						'page_news',
						'page_contact',
					),
				),

				'bottom'       => array(
					'name'  => __( 'Bottom of Site', 'fold' ),
					'items' => array(
						// Note that the core "home" page is actually a link in case a static front page is not used.
						'link_home',
						'page_about',
						'page_blog',
						'page_news',
						'page_contact',
					),
				),

				// Assign a menu to the "header" location.
				'header'       => array(
					'name'  => __( 'Bottom of Header', 'fold' ),
					'items' => array(
						'link_instagram',
						'link_facebook',
						'link_twitter',
						'link_email',
					),
				),

				// Assign a menu to the "header-right" location.
				'header-right' => array(
					'name'  => __( 'Bottom of Header - Right', 'fold' ),
					'items' => array(
						'link_youtube',
						'link_github',
						'link_linkedin',
						'link_pinterest',
					),
				),
			),
		);

		add_theme_support( 'starter-content', $starter_content );

		$background_defaults = array(
			'default-color'          => 'ffffff',
			'default-image'          => '',
			'default-repeat'         => '',
			'default-position-x'     => '',
			'default-attachment'     => '',
			'wp-head-callback'       => array( $this, 'change_custom_background_cb' ),
			'admin-head-callback'    => '',
			'admin-preview-callback' => '',
		);
		add_theme_support( 'custom-background', $background_defaults );

		$header_defaults = array(
			'default-image'          => '%s/assets/images/default.webp',
			'width'                  => 1000,
			'height'                 => 400,
			'random-default'         => false,
			'flex-width'             => true,
			'flex-height'            => true,
			'default-text-color'     => 'ffffff',
			'header-text'            => true,
			'uploads'                => true,
			'wp-head-callback'       => '',
			'admin-head-callback'    => '',
			'admin-preview-callback' => '',
			'video'                  => true,
			'video-active-callback'  => 'is_front_page',
		);
		add_theme_support( 'custom-header', $header_defaults );

		register_default_headers(
			array(
				'default-header' => array(
					'url'           => '%s/assets/images/default.webp',
					'thumbnail_url' => '%s/assets/images/default.webp',
					'description'   => get_bloginfo(),
				),
			)
		);

		// Add default posts and comments RSS feed links to head.
		add_theme_support( 'automatic-feed-links' );

		/*
		 * The theme prints its own <title> tag in header.php using
		 * wp_title() (see get_document_title()), formatted as the unique
		 * page title followed by the site name, separated by a dash.
		 * Title-tag support is intentionally not declared here: doing so
		 * would make WordPress print a second <title> tag on wp_head.
		 */

		/*
		 * Enable support for Post Thumbnails on posts and pages.
		 *
		 * @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
		 */
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'customize-selective-refresh-widgets' );
		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
		add_theme_support( 'wc-product-gallery-zoom' );

		// Switch default core markup for search form, comment form, and comments to output valid HTML5.
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
			)
		);

		/*
		 * Enable support for Post Formats.
		 * See: https://codex.wordpress.org/Post_Formats
		 */
		add_theme_support(
			'post-formats',
			array(
				'aside',
				'image',
				'video',
				'quote',
				'link',
				'gallery',
				'audio',
				'status',
				'chat',
			)
		);

		// Add theme support for Custom Logo.
		// https://make.wordpress.org/core/2016/03/10/custom-logo/
		// https://codex.wordpress.org/Theme_Logo
		add_theme_support(
			'custom-logo',
			array(
				'width'       => 80,
				'height'      => 80,
				'flex-width'  => true,
				'flex-height' => false,
				// Classes(s) of elements to hide.
				// It can pass an array of class names here for all elements constituting header text that could be replaced by a logo.
				// 'header-text' => array( 'site-title', 'site-description' ),
			)
		);

		// Add support for Block Styles.
		add_theme_support( 'wp-block-styles' );

		// Add support for responsive embedded content.
		add_theme_support( 'responsive-embeds' );

		// Add support for full and wide align images.
		add_theme_support( 'align-wide' );

		// This theme uses wp_nav_menu() in two locations.
		register_nav_menus(
			array(
				'primary'       => esc_html__( 'Top Menu', 'fold' ),
				'top-menu-side' => esc_html__( 'Top Menu - Side', 'fold' ),
				'header'        => esc_html__( 'Bottom of Header', 'fold' ),
				'header-right'  => esc_html__( 'Bottom of Header - Side', 'fold' ),
				'bottom'        => esc_html__( 'Bottom of Site', 'fold' ),
			)
		);

		add_image_size( 'fold-featured-image', 2000, 1200, true );
		add_image_size( 'fold-thumbnail-avatar', 90, 90, true );

		add_theme_support( 'editor-styles' );
		// This theme styles the visual editor to resemble the theme style, specifically font, colors, and column width.
		$current_locale = get_locale();
		if ( 'fa_IR' === $current_locale || 'fa_AF' === $current_locale ) {
			add_editor_style( 'assets/fonts/persian-fonts.css' );
		}
		if ( is_rtl() ) {
			add_editor_style( 'assets/css/editor-style-rtl.css' );
		} elseif ( ! is_rtl() ) {
			add_editor_style( 'assets/css/editor-style.css' );
		}

		add_theme_support( 'rank-math-breadcrumbs' );
		add_theme_support( 'yoast-breadcrumbs' );
	}

	/**
	 * Register widget area.
	 *
	 * Heading hierarchy: every widget title is an <h2> directly below
	 * the page <h1>, because widget areas appear above the content, in
	 * the sidebar and in the footer on different page types; the old
	 * mixed <h3>/<h4> titles skipped levels after entry <h2> titles.
	 * The Bootstrap .h3/.h4 classes keep each area's previous visual
	 * title size without changing the heading outline.
	 *
	 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
	 * @return void Return
	 */
	public function widgets_init(): void {
		register_sidebar(
			array(
				'name'          => esc_html__( 'Sidebar', 'fold' ),
				'id'            => 'sidebar-1',
				'description'   => esc_html__( 'Add widgets here to appear in your sidebar.', 'fold' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2 class="widget-title h4">',
				'after_title'   => '</h2>',
			)
		);
		register_sidebar(
			array(
				'name'          => esc_html__( 'Frontend Content Top', 'fold' ),
				'id'            => 'frontend-content-top',
				'description'   => esc_html__( 'Add widgets here to appear in your top of content in Frontpage.', 'fold' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2 class="widget-title h4">',
				'after_title'   => '</h2>',
			)
		);
		register_sidebar(
			array(
				'name'          => esc_html__( 'Frontend Content Bottom', 'fold' ),
				'id'            => 'frontend-content-bottom',
				'description'   => esc_html__( 'Add widgets here to appear in your bottom of content in Frontpage.', 'fold' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2 class="widget-title h3">',
				'after_title'   => '</h2>',
			)
		);
		register_sidebar(
			array(
				'name'          => esc_html__( 'Content Top', 'fold' ),
				'id'            => 'content-top',
				'description'   => esc_html__( 'Add widgets here to appear in your top of content.', 'fold' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2 class="widget-title h4">',
				'after_title'   => '</h2>',
			)
		);
		register_sidebar(
			array(
				'name'          => esc_html__( 'Content Bottom', 'fold' ),
				'id'            => 'content-bottom',
				'description'   => esc_html__( 'Add widgets here to appear in your bottom of content.', 'fold' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2 class="widget-title h4">',
				'after_title'   => '</h2>',
			)
		);
		register_sidebar(
			array(
				'name'          => esc_html__( 'Footer - Top', 'fold' ),
				'id'            => 'footer-top',
				'description'   => esc_html__( 'Add widgets here to appear in your footer top.', 'fold' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2 class="widget-title h3">',
				'after_title'   => '</h2>',
			)
		);
		register_sidebar(
			array(
				'name'          => esc_html__( 'Footer - Bottom', 'fold' ),
				'id'            => 'footer-bottom',
				'description'   => esc_html__( 'Add widgets here to appear in your footer bottom.', 'fold' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2 class="widget-title h3">',
				'after_title'   => '</h2>',
			)
		);
		register_sidebar(
			array(
				'name'          => esc_html__( 'Footer Column 1', 'fold' ),
				'id'            => 'footer-column-1',
				'description'   => esc_html__( 'Add widgets here to appear in your footer column 1.', 'fold' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2 class="widget-title h3">',
				'after_title'   => '</h2>',
			)
		);
		register_sidebar(
			array(
				'name'          => esc_html__( 'Footer Column 2', 'fold' ),
				'id'            => 'footer-column-2',
				'description'   => esc_html__( 'Add widgets here to appear in your footer column 2.', 'fold' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2 class="widget-title h3">',
				'after_title'   => '</h2>',
			)
		);
		register_sidebar(
			array(
				'name'          => esc_html__( 'Footer Column 3', 'fold' ),
				'id'            => 'footer-column-3',
				'description'   => esc_html__( 'Add widgets here to appear in your footer column 3.', 'fold' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2 class="widget-title h3">',
				'after_title'   => '</h2>',
			)
		);
		register_sidebar(
			array(
				'name'          => esc_html__( 'Footer Column 4', 'fold' ),
				'id'            => 'footer-column-4',
				'description'   => esc_html__( 'Add widgets here to appear in your footer column 4.', 'fold' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2 class="widget-title h3">',
				'after_title'   => '</h2>',
			)
		);
	}

	/**
	 * Add Preconnect Links
	 *
	 * @return void Return
	 */
	public function add_preconnect_links(): void {
		$current_locale = get_locale();
		// Google Fonts are not loaded on Persian locales (the local Vazirmatn font is used instead).
		if ( 'fa_IR' !== $current_locale && 'fa_AF' !== $current_locale ) {
			echo '<link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>' . "\n";
			echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
		}
		if ( is_singular() && comments_open() ) {
			echo '<link rel="preconnect" href="https://secure.gravatar.com/" crossorigin>' . "\n";
		}
	}

	/**
	 * Enqueues various scripts and styles
	 *
	 * @return void Return
	 */
	public function enqueue_all(): void {

		$theme_version = wp_get_theme()->get( 'Version' );
		/** @psalm-suppress RedundantConditionGivenDocblockType, DocblockTypeContradiction */
		$theme_version = ! is_array( $theme_version ) ? $theme_version : '';

		$dir_uri = get_stylesheet_directory_uri();

		// Bootstrap JS (bundle build includes Popper, so jQuery is not needed) loaded in footer.
		wp_enqueue_script(
			'bootstrap',
			$dir_uri . '/assets/bootstrap/js/bootstrap.bundle.min.js',
			array(),
			$theme_version,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		// Bootstrap CSS: only the minified LTR or RTL build is loaded, never both.
		if ( is_rtl() ) {
			wp_enqueue_style( 'bootstrap-rtl', $dir_uri . '/assets/bootstrap/css/bootstrap.rtl.min.css', array(), $theme_version, 'all' );
			$bootstrap_handle = 'bootstrap-rtl';
		} else {
			wp_enqueue_style( 'bootstrap', $dir_uri . '/assets/bootstrap/css/bootstrap.min.css', array(), $theme_version, 'all' );
			$bootstrap_handle = 'bootstrap';
		}

		// LightBox2 is only needed on singular views, where post content can
		// contain galleries or links to images. Loaded in footer.
		if ( is_singular() ) {
			wp_enqueue_style( 'lightbox2', $dir_uri . '/assets/lightbox2/css/lightbox.min.css', array(), $theme_version, 'all' );
			wp_enqueue_script(
				'lightbox2',
				$dir_uri . '/assets/lightbox2/js/lightbox.min.js',
				array( 'jquery' ),
				$theme_version,
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}

		// Font Awesome CSS
		if ( ! is_plugin_active( 'font-awesome/index.php' ) ) {
			wp_enqueue_style( 'font-awesome', $dir_uri . '/assets/font-awesome/css/all.min.css', array(), $theme_version, 'all' );
		}

		// Main CSS. style-rtl.css replaces style.css automatically in RTL locales.
		wp_enqueue_style( 'theme-style', get_stylesheet_uri(), array( $bootstrap_handle ), $theme_version, 'all' );
		if ( is_rtl() ) {
			wp_style_add_data( 'theme-style', 'rtl', 'replace' );
		}

		// Theme JS loaded in footer.
		wp_enqueue_script(
			'dedidata',
			$dir_uri . '/assets/js/dedidata.js',
			array( 'jquery', 'bootstrap' ),
			$theme_version,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}

		$this->enqueue_fonts();
	}

	/**
	 * Enqueues fonts and styles
	 *
	 * @return void Return
	 */
	public function enqueue_fonts(): void {
		$current_locale    = get_locale();
		$current_locale_2l = substr( $current_locale, 1, 2 );
		$theme_version     = wp_get_theme()->get( 'Version' );
		/** @psalm-suppress RedundantConditionGivenDocblockType, DocblockTypeContradiction */
		$theme_version = ! is_array( $theme_version ) ? $theme_version : '';

		if ( 'fa_IR' === $current_locale || 'fa_AF' === $current_locale ) {
			// Persian RTL
			// Persian (Afghanistan) RTL
			wp_enqueue_style( 'dedidata-persian-fonts', get_stylesheet_directory_uri() . '/assets/fonts/persian-fonts.css', array(), $theme_version, 'all' );
			$locale_font = 'vazirmatn';
		} elseif ( 'ar' === $current_locale_2l || 'azb' === $current_locale || 'ckb' === $current_locale || 'ps' === $current_locale || 'haz' === $current_locale || 'ur' === $current_locale_2l || 'ary' === $current_locale || 'skr' === $current_locale ) {
			// Arabic RTL
			// South Azerbaijani RTL
			// Kurdish (Sorani) RTL
			// Pashto RTL
			// Hazaragi RTL
			// Urdu RTL
			// Moroccan Arabic RTL
			// Saraiki RTL
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Cairo', array(), $theme_version, 'all' );
			$locale_font = 'Cairo';
		} elseif ( 'bn_BD' === $current_locale || 'bn_IN' === $current_locale ) {
			// Bengali (Bangladesh)
			// Bengali (India)
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Hind+Siliguri', array(), $theme_version, 'all' );
			$locale_font = '"Hind Siliguri"';
		} elseif ( 'bo' === $current_locale || 'dzo' === $current_locale ) {
			// Tibetan
			// Dzongkha
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Jomolhari', array(), $theme_version, 'all' );
			$locale_font = 'Jomolhari';
		} elseif ( 'gu' === $current_locale ) {
			// Gujarati
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Hind+Vadodara', array(), $theme_version, 'all' );
			$locale_font = '"Hind Vadodara"';
		} elseif ( 'he_IL' === $current_locale ) {
			// Hebrew RTL
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Rubik', array(), $theme_version, 'all' );
			$locale_font = 'Rubik';
		} elseif ( 'hi_IN' === $current_locale || 'mr' === $current_locale || 'ne_NP' === $current_locale ) {
			// Hindi
			// Marathi
			// Nepali
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Poppins', array(), $theme_version, 'all' );
			$locale_font = 'Poppins';
		} elseif ( 'pa' === $current_locale || 'pa_IN' === $current_locale ) {
			// Panjabi India
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Mukta+Mahee', array(), $theme_version, 'all' );
			$locale_font = '"Mukta Mahee"';
		} elseif ( 'ja' === $current_locale || 'ja_JP' === $current_locale ) {
			// Japanese
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Noto+Sans+JP', array(), $theme_version, 'all' );
			$locale_font = '"Noto Sans JP"';
		} elseif ( 'km' === $current_locale_2l ) {
			// Cambodian
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Hanuman', array(), $theme_version, 'all' );
			$locale_font = 'Hanuman';
		} elseif ( 'kn' === $current_locale_2l ) {
			// Kannada
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Baloo+Tamma', array(), $theme_version, 'all' );
			$locale_font = '"Baloo Tamma"';
		} elseif ( 'ko' === $current_locale || 'ko_KR' === $current_locale ) {
			// Korean
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Noto+Sans+KR', array(), $theme_version, 'all' );
			$locale_font = '"Noto Sans KR"';
		} elseif ( 'ml' === $current_locale_2l ) {
			// Malayalam
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Baloo+Chettan', array(), $theme_version, 'all' );
			$locale_font = '"Baloo Chettan"';
		} elseif ( 'my' === $current_locale_2l ) {
			// Burmese
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Padauk', array(), $theme_version, 'all' );
			$locale_font = 'Padauk';
		} elseif ( 'or' === $current_locale || 'or_IN' === $current_locale ) {
			// Indo-European Oriya
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Baloo+Bhaina', array(), $theme_version, 'all' );
			$locale_font = '"Baloo Bhaina"';
		} elseif ( 'si' === $current_locale_2l ) {
			// Sinhalese
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Abhaya+Libre', array(), $theme_version, 'all' );
			$locale_font = '"Abhaya Libre"';
		} elseif ( 'ta' === $current_locale || 'ta_IN' === $current_locale || 'ta_LK' === $current_locale ) {
			// Tamil
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Catamaran', array(), $theme_version, 'all' );
			$locale_font = 'Catamaran';
		} elseif ( 'te' === $current_locale || 'te_IN' === $current_locale || 'te_ST' === $current_locale ) {
			// Telugu
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Hind+Guntur', array(), $theme_version, 'all' );
			$locale_font = '"Hind Guntur"';
		} elseif ( 'th' === $current_locale_2l ) {
			// Thai
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Kanit', array(), $theme_version, 'all' );
			$locale_font = 'Kanit';
		} elseif ( 'zh-hk' === $current_locale ) {
			// Chinese (Hong Kong)
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Noto+Sans+HK', array(), $theme_version, 'all' );
			$locale_font = '"Noto Sans HK"';
		} elseif ( 'zh-Hans' === $current_locale || 'zh_CN' === $current_locale || 'zh_TW' === $current_locale ) {
			// Chinese (Simplified)
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Noto+Sans+SC', array(), $theme_version, 'all' );
			$locale_font = '"Noto Sans SC"';
		} elseif ( 'zh-Hant' === $current_locale ) {
			// Chinese (Traditional)
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Noto+Sans+TC', array(), $theme_version, 'all' );
			$locale_font = '"Noto Sans TC"';
		} else {
			// Default English & Others
			wp_enqueue_style( 'dedidata-google-fonts', 'https://fonts.googleapis.com/css?family=Roboto:300', array(), $theme_version, 'all' );
			$locale_font = 'Roboto';
		}//end if

		$custom_style = '
			html,
			body,
			button,
			input,
			select,
			textarea,
			input[type="button"],
			input[type="reset"],
			input[type="submit"],
			button[disabled]:hover,
			button[disabled]:focus,
			input[type="button"][disabled]:hover,
			input[type="button"][disabled]:focus,
			input[type="reset"][disabled]:hover,
			input[type="reset"][disabled]:focus,
			input[type="submit"][disabled]:hover,
			input[type="submit"][disabled]:focus,
			keygen,
			blockquote cite,
			blockquote small {
				font-family: ' . $locale_font . ', Tahoma, Arial, Helvetica, sans-serif;
			}

			.main-navigation,
			.post-navigation,
			.widget_recent_entries .post-date,
			.tagcloud a,
			.sticky-post,
			.comment-reply-link,
			.required,
			.post-password-form label,
			.main-navigation .menu-item-description,
			.post-navigation .meta-nav,
			.pagination,
			.image-navigation,
			.comment-navigation,
			.site-description,
			.widget_calendar caption,
			.widget_rss .rss-date,
			.widget_rss cite,
			.author-heading,
			.entry-footer,
			.page-links,
			.entry-caption,
			.pingback .edit-link,
			#comment-list .reply a,
			.comment-form label,
			.comment-notes,
			.logged-in-as,
			.form-allowed-tags,
			.wp-caption-text,
			.gallery-caption,
			.widecolumn label,
			.widecolumn .mu_register label,
			.search-field,
			.popover,
			.navbar,
			.mejs-container *,
			.wp-editor-area,
			.rtl .wp-editor-area {
				font-family: ' . $locale_font . ', Tahoma, Arial, Helvetica, sans-serif !important;
			}

			.entry-title,
			.widget .widget-title,
			.site-footer .site-title,
			.site-footer .site-title:after,
			.post-navigation .post-title,
			.site-title,
			.widget-title,
			.page-title,
			.comment-reply-title,
			.carousel-caption p,
			.jumbotron h1,
			.jumbotron h2,
			.jumbotron h3,
			.jumbotron h4,
			.jumbotron h5,
			.jumbotron h6,
			h1, .h1, h2, .h2, h3, .h3, h4, .h4, h5, .h5, h5, .h5, h6, .h6{
				font-family: ' . $locale_font . ', Arial, sans-serif !important;
				font-weight: bold;
			}
		';
		wp_add_inline_style( 'theme-style', $custom_style );
	}

	/**
	 * Retrieve the current page URL.
	 *
	 * @return string Return current page url
	 */
	public function get_current_page_url(): string {
		$server_http_host   = filter_input( \INPUT_SERVER, 'HTTP_HOST', \FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		$server_request_uri = filter_input( \INPUT_SERVER, 'REQUEST_URI', \FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		$current_page_url   = '';
		if ( isset( $server_http_host ) && isset( $server_request_uri ) ) {
			$current_page_url  = is_ssl() ? 'https://' : 'http://';
			$current_page_url .= wp_unslash( $server_http_host );
			$current_page_url .= wp_unslash( $server_request_uri );
			$url_query         = wp_parse_url( $current_page_url, \PHP_URL_QUERY );
			if ( is_string( $url_query ) ) {
				$current_page_url = str_replace( $url_query, '', $current_page_url );
			}
			$current_page_url = trim( $current_page_url, '?' );
		}
		return $current_page_url;
	}

	/**
	 * Replaces "[...]" (appended to automatically generated excerpts) with ... and a 'Continue reading' link.
	 *
	 * @param string $link Link to single post/page.
	 * @return string 'Continue reading' link prepended with an ellipsis.
	 */
	public function excerpt_more( string $link ): string {
		if ( is_admin() ) {
			return $link;
		}

		$the_id       = get_the_ID();
		$the_id       = false !== $the_id ? $the_id : 1;
		$permalink_id = get_permalink( $the_id );
		$permalink_id = is_string( $permalink_id ) ? $permalink_id : '';
		$link         = sprintf(
			'<p class="link-more"><a href="%1$s" class="more-link btn btn-outline-primary" title="%2$s" aria-hidden="true"><span class="fas fa-eye"></span> ' . esc_html__( 'Continue reading', 'fold' ) . '</a></p>',
			esc_url( $permalink_id ),
			esc_attr( get_the_title() )
		);
		return ' &hellip; ' . $link;
	}

	/**
	 * Filter wp_link_pages to wrap current page
	 *
	 * @param string $link The link.
	 * @return string Return
	 */
	public function bs_link_pages( string $link ): string {
		if ( ctype_digit( $link ) ) {
			return '<li class="active"><span aria-hidden="true">' . $link . '</span></li>';
		}
		$link = str_replace( 'post-page-numbers', 'post-page-numbers page-link', $link );
		$link = str_replace( 'current', 'active', $link );

		return '<li class="page-item">' . $link . '</li>';
	}

	/**
	 * Generates HTML form fields for the comment form in a WordPress theme using Bootstrap 3 styling.
	 *
	 * @param array<string> $fields The function is used to customize the comment form fields.
	 * @return array<string> of form fields for a comment form in a Bootstrap 3 styled format.
	 */
	public function bootstrap_comment_form_fields( array $fields ): array {
		$commenter = wp_get_current_commenter();

		$req      = intval( get_option( 'require_name_email' ) );
		$aria_req = ( $req ? " aria-required='true'" : '' );
		$fields   = array(
			'author' => '<div class="form-group has-feedback comment-form-author">
							<div class="input-group">
								<span class="input-group-addon"><i class="fas fa-user fa-lg"></i></span>
								<input placeholder="' . esc_attr__( 'Name', 'fold' ) . ( $req ? ' *' : '' ) . '" class="form-control" id="author" name="author" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" size="30" required="required" data-error="' . esc_attr__( 'Please enter your name!', 'fold' ) . '"' . $aria_req . ' />
							</div>
							<span class="fas form-control-feedback" aria-hidden="true"></span>
							<div class="help-block with-errors"></div>
						</div>',
			'email'  => '<div class="form-group has-feedback comment-form-email">
								<div class="input-group">
									<span class="input-group-addon"><i class="fas fa-at fa-lg"></i></span>
									<input placeholder="' . esc_attr__( 'Email', 'fold' ) . ( $req ? ' *' : '' ) . '" style="direction: ltr;" class="form-control" id="email" name="email" type="email" value="' . esc_attr( $commenter['comment_author_email'] ) . '" size="30" required="required" data-error="' . esc_attr__( 'Please enter your email address!', 'fold' ) . '"' . $aria_req . ' />
								</div>
								<span class="fas form-control-feedback" aria-hidden="true"></span>
								<div class="help-block with-errors"></div>
							</div>',
			'url'    => '<div class="form-group has-feedback comment-form-url">
								<div class="input-group">
									<span class="input-group-addon"><i class="fas fa-globe fa-lg"></i></span>
									<input placeholder="' . esc_attr__( 'Website', 'fold' ) . '" style="direction: ltr;" class="form-control" id="url" name="url" type="url" value="' . esc_attr( $commenter['comment_author_url'] ) . '" size="30" data-error="' . esc_attr__( 'Please enter a valid website starting with http:// on nothing!', 'fold' ) . '" />
								</div>
								<span class="fas form-control-feedback" aria-hidden="true"></span>
								<div class="help-block with-errors"></div>
							</div>',
		);

		return $fields;
	}

	/**
	 * Customizes the comment form in WordPress using Bootstrap 3 styling.
	 *
	 * @param array<string> $args Contains various settings and configurations for the comment form.
	 * @return array<string> Return
	 */
	public function bootstrap_comment_form( array $args ): array {
		$args['comment_field'] = '
			<div class="form-group has-feedback comment-form-comment">
				<div class="input-group">
					<span class="input-group-addon"><i class="fas fa-comments fa-lg"></i></span>
					<textarea placeholder="' . esc_attr__( 'Comment', 'fold' ) . '" class="form-control" id="comment" name="comment" cols="45" rows="8" required="required" data-error="' . esc_attr__( 'Please enter your comment!', 'fold' ) . '"></textarea>
				</div>
				<span class="fas form-control-feedback" aria-hidden="true"></span>
				<div class="help-block with-errors"></div>
			</div>';
		// since WP 4.1
		$args['class_submit'] = 'btn btn-outline-primary';

		return $args;
	}

	/**
	 * Modifies the arguments for a navigation menu widget in WordPress.
	 *
	 * @param array<mixed> $args Contains various settings and configurations for a navigation menu widget.
	 * @return array<mixed>
	 */
	public function add_div_nav_widget( array $args ): array {
		$args['menu_class'] = 'nav nav-stacked';
		// $args['fallback_cb'] = 'WP_Bootstrap_Nav_Walker::fallback';
		$args['walker'] = new Walker_Bootstrap_Nav_Widget();
		return $args;
	}

	/**
	 * Adds custom classes to the array of body classes.
	 *
	 * @param array<string> $classes Classes for the body element.
	 * @return array<string> Return
	 */
	public function body_classes( array $classes ): array {
		// Add class of group-blog to blogs with more than 1 published author.
		if ( is_multi_author() ) {
			$classes[] = 'group-blog';
		}

		// Add class of hfeed to non-singular pages.
		if ( ! is_singular() ) {
			$classes[] = 'hfeed';
		}

		// Add class if we're viewing the Customizer for easier styling of theme options.
		if ( is_customize_preview() ) {
			$classes[] = 'fold-customizer';
		}

		$mod_bs_theme = get_theme_mod( 'bootstrap_theme', 'light' );
		if ( ! in_array( $mod_bs_theme, array( 'light', 'dark', 'light-only', 'dark-only' ), true ) ) {
			$mod_bs_theme = 'light';
		}
		$mod_bs_theme            .= '-theme';
		$classes[]                = esc_html( $mod_bs_theme );
		$this->primary_bg_mode   = 'bg-light';
		$this->secondary_bg_mode = 'bg-dark';
		if ( 'dark-theme' === $mod_bs_theme || 'dark-only-theme' === $mod_bs_theme ) {
			$classes[]                = 'is-dark-theme';
			$this->primary_bg_mode   = 'bg-dark';
			$this->secondary_bg_mode = 'bg-light';
		}

		if ( ! ( has_nav_menu( 'primary' ) || get_theme_mod( 'display_login_link', false ) ) ) {
			$classes[] = 'non-top-menu';
		}

		return $classes;
	}

	/**
	 * Filter attributes for the current gallery image tag.
	 *
	 * A non-empty alt text is copied to the title attribute, as
	 * before. An empty or missing alt text is filled from the
	 * title attribute, from the site name for a custom logo, or
	 * from a humanized file name derived from src, so every image
	 * rendered through wp_get_attachment_image() has a non-empty
	 * alt text that is specific to that image instead of a generic
	 * duplicate shared by unrelated images.
	 *
	 * @param array<mixed> $attr Gallery image tag attributes.
	 * @return array<mixed> filtered gallery image tag attributes.
	 */
	public function custom_image_attributes( array $attr ): array {
		$alt_text = self::normalize_image_alt_text( isset( $attr['alt'] ) ? $attr['alt'] : '' );
		if ( '' !== $alt_text ) {
			$attr['alt']   = $alt_text;
			$attr['title'] = $alt_text;
			return $attr;
		}
		$candidates = array( isset( $attr['title'] ) ? $attr['title'] : '' );
		if ( isset( $attr['class'] ) && is_string( $attr['class'] ) && false !== strpos( $attr['class'], 'custom-logo' ) && function_exists( 'get_bloginfo' ) ) {
			$candidates[] = get_bloginfo( 'name' );
		}
		$candidates[] = isset( $attr['src'] ) && is_string( $attr['src'] ) ? self::get_image_alt_text_from_src( $attr['src'] ) : '';
		$attr['alt']  = self::get_image_alt_text( $candidates );
		return $attr;
	}

	/**
	 * Returns a non-empty, plain-text alt text for an image.
	 *
	 * The candidate texts are tried in order (typically the custom
	 * alt text of the attachment first, then its title and other
	 * descriptive fields, then for a featured image the post
	 * title); the first candidate that is non-empty after markup
	 * and entities are stripped and whitespace is collapsed wins.
	 * When every candidate is empty the contextual fallback is
	 * used instead. Callers should pass an image-specific fallback
	 * (for example a slide number, a category name or the site
	 * name) so unrelated images do not all share the same alt
	 * text; a generic translated default is only returned as a
	 * last resort, guaranteeing a non-empty result.
	 *
	 * @param array<mixed> $candidates Candidate texts in priority order.
	 * @param string       $fallback   Contextual default alt text.
	 * @return string Non-empty alt text.
	 */
	public static function get_image_alt_text( array $candidates = array(), string $fallback = '' ): string {
		foreach ( $candidates as $candidate ) {
			$alt_text = self::normalize_image_alt_text( $candidate );
			if ( '' !== $alt_text ) {
				return $alt_text;
			}
		}
		$alt_text = self::normalize_image_alt_text( $fallback );
		if ( '' !== $alt_text ) {
			return $alt_text;
		}
		return __( 'Image', 'fold' );
	}

	/**
	 * Normalizes a possible alt text candidate to plain text.
	 *
	 * @param mixed $value Candidate value.
	 * @return string Plain text, or an empty string for non-strings.
	 */
	private static function normalize_image_alt_text( $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$text      = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $value ) : strip_tags( $value );
		$text      = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		$collapsed = preg_replace( '/\s+/u', ' ', $text );
		return trim( is_string( $collapsed ) ? $collapsed : $text );
	}

	/**
	 * Derives a short alt text from an image file name.
	 *
	 * Directory, extension, query string, a "-scaled" suffix and
	 * a trailing "-<width>x<height>" size suffix are removed and
	 * the remaining words are humanized, so different files give
	 * different alt texts.
	 *
	 * @param string $src Image URL or file name.
	 * @return string Humanized file name, or an empty string.
	 */
	private static function get_image_alt_text_from_src( string $src ): string {
		$path     = function_exists( 'wp_parse_url' ) ? wp_parse_url( $src, PHP_URL_PATH ) : $src;
		$path     = is_string( $path ) && '' !== $path ? $path : $src;
		$filename = pathinfo( $path, PATHINFO_FILENAME );
		$stripped = preg_replace( '/(?:-scaled|-\d+x\d+)+$/i', '', $filename );
		$stripped = is_string( $stripped ) ? $stripped : $filename;
		$humanized = preg_replace( '/[-_]+/', ' ', $stripped );
		$humanized = is_string( $humanized ) ? trim( $humanized ) : '';
		if ( '' === $humanized ) {
			return '';
		}
		return ucfirst( $humanized );
	}

	/**
	 * Filter the except length to 45 words.
	 *
	 * @param integer $length Excerpt length.
	 * @return integer (Maybe) modified excerpt length.
	 */
	public function custom_excerpt_length( int $length ): int {
		if ( is_admin() ) {
			return $length;
		}
		return 75;
	}

	/**
	 * The function modifies the SQL query clauses to order WooCommerce products by stock status.
	 *
	 * @param array<mixed> $posts_clauses An array that contains various parts of the SQL query.
	 * @return array<mixed> Modifies the SQL query clauses for ordering posts.
	 * @SuppressWarnings(PHPMD.Superglobals)
	 */
	public function order_by_stock_status( array $posts_clauses ): array {
		// phpcs:ignore SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable.DisallowedSuperGlobalVariable
		if ( ! isset( $GLOBALS['wpdb'] ) ) {
			return array();
		}
		// phpcs:ignore SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable.DisallowedSuperGlobalVariable
		$wpdb = $GLOBALS['wpdb'];
		// only change query on WooCommerce loops
		if ( get_queried_object() && ! is_admin() && is_woocommerce() && ( is_shop() || is_product_category() || is_product_tag() ) ) {
			if ( isset( $posts_clauses['join'] ) && is_string( $posts_clauses['join'] ) && is_object( $wpdb ) ) {
				$posts_clauses['join'] .= " INNER JOIN $wpdb->postmeta istockstatus ON ($wpdb->posts.ID = istockstatus.post_id) ";
			}
			if ( isset( $posts_clauses['orderby'] ) && is_string( $posts_clauses['orderby'] ) ) {
				$posts_clauses['orderby'] = ' istockstatus.meta_value ASC, ' . $posts_clauses['orderby'];
			}
			if ( isset( $posts_clauses['where'] ) && is_string( $posts_clauses['where'] ) ) {
				$posts_clauses['where'] = " AND istockstatus.meta_key = '_stock_status' AND istockstatus.meta_value <> '' " . $posts_clauses['where'];
			}
		}
		return $posts_clauses;
	}

	/**
	 * Used to update the cart count displayed on a webpage using WooCommerce.
	 *
	 * @param array $fragments Contains HTML fragments that will be used to update specific parts of the page via AJAX. In
	 *                         this function, the HTML fragment being updated is the cart count displayed as a badge in the corner of the page.
	 * @return array Containing the updated cart count HTML fragment with the class `.cart-count` as the key and the HTML content representing the cart count badge as the value.
	 */
	public function refresh_cart_count_corner( $fragments ) {
		ob_start(); ?>
		<span class="position-absolute translate-middle badge rounded-pill bg-danger cart-count">
			<?php echo esc_html( (string) WC()->cart->get_cart_contents_count() ); ?>
		</span>
		<?php
		$fragments['.cart-count'] = ob_get_clean();
		return $fragments;
	}

	/**
	 * Generates custom background styles and header text colors.
	 *
	 * @return void
	 */
	public function change_custom_background_cb() {
		$background     = get_background_image();
		$color          = '#' . get_background_color();
		$head_txt_color = get_header_textcolor();
		if ( 'blank' === $head_txt_color ) {
			$head_txt_color = 'ffffff';
		}
		$light_primary_hex = get_theme_mod( 'light_primary_color', '#0d6efd' );
		$light_primary_hex = is_string( $light_primary_hex ) ? $light_primary_hex : '';
		list( $light_primary_r, $light_primary_g, $light_primary_b ) = sscanf( $light_primary_hex, '#%02x%02x%02x' );
		$dark_primary_hex = get_theme_mod( 'dark_primary_color', '#3090ff' );
		$dark_primary_hex = is_string( $dark_primary_hex ) ? $dark_primary_hex : '';
		list( $dark_primary_r, $dark_primary_g, $dark_primary_b ) = sscanf( $dark_primary_hex, '#%02x%02x%02x' );

		// $style = isset( $color ) ? "background-color: #$color !important;" : '';
		$style = '';

		if ( '' !== $background ) {
			$image  = "background-image: url($background) !important;";
			$repeat = get_theme_mod( 'background_repeat', 'repeat' );
			if ( ! in_array( $repeat, array( 'no-repeat', 'repeat-x', 'repeat-y', 'repeat' ), true ) ) {
				$repeat = 'repeat';
			}
			$repeat   = "background-repeat: $repeat !important;";
			$position = get_theme_mod( 'background_position_x', 'left' );
			if ( ! in_array( $position, array( 'center', 'right', 'left' ), true ) ) {
				$position = 'left';
			}
			$position   = "background-position: top $position !important;";
			$attachment = get_theme_mod( 'background_attachment', 'scroll' );
			if ( ! in_array( $attachment, array( 'fixed', 'scroll' ), true ) ) {
				$attachment = 'scroll';
			}
			$attachment = "background-attachment: $attachment !important;";
			$style     .= $image . $repeat . $position . $attachment;
		}//end if
		?>
		<style type="text/css" id="custom-background-css">
			/*
			--bs-secondary-rgb: 108, 117, 125;
			--bs-heading-color
			--bs-body-color
			--bs-light
			--bs-dark
			--bs-dark-rgb
			--bs-light-rgb
			--bs-dropdown-bg
			*/
			:root {
				--fold-light-primary-hex: <?php echo esc_html( trim( $light_primary_hex ) ); ?>;
				--fold-light-primary-rgb: <?php echo esc_html( strval( $light_primary_r ) ); ?>, <?php echo esc_html( strval( $light_primary_g ) ); ?>, <?php echo esc_html( strval( $light_primary_b ) ); ?>;
				--fold-dark-primary-hex: <?php echo esc_html( trim( $dark_primary_hex ) ); ?>;
				--fold-dark-primary-rgb: <?php echo esc_html( strval( $dark_primary_r ) ); ?>, <?php echo esc_html( strval( $dark_primary_g ) ); ?>, <?php echo esc_html( strval( $dark_primary_b ) ); ?>;
			}
			:root, [data-bs-theme=light],[data-bs-theme=dark] {
				<?php
				if ( '#ffffff' !== $color ) {
					// Body Background Color
					?>
				--bs-body-bg: <?php echo esc_html( $color ); ?> !important;
					<?php
				}
				?>
			}

			[data-bs-theme=light] {
				--bs-primary: var(--fold-light-primary-hex) !important;
				--bs-link-color:var(--fold-light-primary-hex) !important;
				--bs-link-hover-color: var(--fold-light-primary-hex) !important;
				--bs-nav-link-hover-color: var(--fold-light-primary-hex) !important;
				--bs-pagination-active-bg: var(--fold-light-primary-hex) !important;

				--bs-primary-rgb: var(--fold-light-primary-rgb) !important;
				--bs-link-color-rgb: var(--fold-light-primary-rgb) !important;
				--bs-link-hover-color-rgb: var(--fold-light-primary-rgb) !important;
			}
			[data-bs-theme=dark] {
				--bs-primary: var(--fold-dark-primary-hex) !important;
				--bs-link-color: var(--fold-dark-primary-hex) !important;
				--bs-link-hover-color: var(--fold-dark-primary-hex) !important;
				--bs-nav-link-hover-color: var(--fold-dark-primary-hex) !important;
				--bs-pagination-active-bg: var(--fold-dark-primary-hex) !important;

				--bs-primary-rgb: var(--fold-dark-primary-rgb) !important;
				--bs-link-color-rgb: var(--fold-dark-primary-rgb) !important;
				--bs-link-hover-color-rgb: var(--fold-dark-primary-rgb) !important;
			}
			[data-bs-theme=light] .btn-outline-primary {
				--bs-btn-border-color: var(--fold-light-primary-hex) !important;
				--bs-btn-color: var(--fold-light-primary-hex) !important;
				--bs-btn-hover-bg: var(--fold-light-primary-hex) !important;
				--bs-btn-hover-border-color: var(--fold-light-primary-hex) !important;
				--bs-btn-active-border-color: var(--fold-light-primary-hex) !important;
				--bs-btn-disabled-color: var(--fold-light-primary-hex) !important;
				--bs-btn-disabled-border-color: var(--fold-light-primary-hex) !important;
			}
			[data-bs-theme=dark] .btn-outline-primary {
				--bs-btn-border-color: var(--fold-dark-primary-hex) !important;
				--bs-btn-color: var(--fold-dark-primary-hex) !important;
				--bs-btn-hover-bg: var(--fold-dark-primary-hex) !important;
				--bs-btn-hover-border-color: var(--fold-dark-primary-hex) !important;
				--bs-btn-active-border-color: var(--fold-dark-primary-hex) !important;
				--bs-btn-disabled-color: var(--fold-dark-primary-hex) !important;
				--bs-btn-disabled-border-color: var(--fold-dark-primary-hex) !important;
			}
			[data-bs-theme=light] .pagination {
				--bs-pagination-active-border-color: var(--fold-light-primary-hex) !important;
				--bs-pagination-active-bg: var(--fold-light-primary-hex) !important;
			}
			[data-bs-theme=dark] .pagination {
				--bs-pagination-active-border-color: var(--fold-dark-primary-hex) !important;
				--bs-pagination-active-bg: var(--fold-dark-primary-hex) !important;
			}
			[data-bs-theme=light] .form-control:focus {
				border-color: var(--fold-light-primary-hex) !important;
			}
			[data-bs-theme=dark] .form-control:focus {
				border-color: var(--fold-dark-primary-hex) !important;
			}

			body.custom-background {
				<?php echo esc_html( trim( $style ) ); ?>
				-webkit-background-size: cover !important;
				-moz-background-size: cover !important;
				-o-background-size: cover !important;
				background-size: cover !important;
			}
			#HeaderCarousel .carousel-caption h1,
			#HeaderCarousel .carousel-caption h4,
			#HeaderCarousel .carousel-caption h4 a,
			#HeaderCarousel .carousel-caption h5,
			#HeaderCarousel .carousel-caption p,
			#top-menu.in-top ul.navbar-nav>li>a,
			#top-menu.in-top #second-header-bar>li>a,
			#top-menu.in-top .navbar-brand,
			#top-menu.in-top .navbar-toggler,
			#top-menu.in-top #second-header-bar > a {
				color: #<?php echo esc_html( $head_txt_color ); ?>;
			}
			#top-menu.in-top .navbar-nav > li::after,
			#top-menu.in-top .navbar-nav > a::after {
				border-color: #<?php echo esc_html( $head_txt_color ); ?>;
			}
			#top-menu ul.navbar-nav>.current-menu-item>a::before,
			#top-menu ul.navbar-nav>.current-menu-ancestor>a::before,
			#bottom-menu ul.navbar-nav>.current-menu-ancestor>a::before,
			#top-menu.in-top .icon-bar,
			#top-menu .icon-bar,
			.light-theme #top-menu .navbar-toggler {
				background-color: #<?php echo esc_html( $head_txt_color ); ?>;
			}
		</style>
		<?php
	}

	/**
	 * Modifies the class attribute of a comment reply link.
	 *
	 * @param string $comment_reply_link Represents the HTML code for a comment reply link in a web page.
	 * @return string Returning a modified version of the input
	 */
	public function comment_reply_link( string $comment_reply_link ): string {
		$comment_reply_link = str_replace( 'class="', 'class="btn btn-outline-primary ', $comment_reply_link );
		return $comment_reply_link;
	}

	/**
	 * Modifies the HTML link for editing a comment by adding a CSS class to the anchor tag.
	 *
	 * @param string $link Represents the HTML link tag generated for editing a comment. This link typically includes the URL and other attributes necessary for editing the comment.
	 * @return string The modified link is then returned.
	 */
	public function edit_comment_link( string $link ): string {
		$link = str_replace( '<a ', '<a class="btn btn-outline-primary" ', $link );
		return $link;
	}

	/**
	 * Returns false to disable the public walker.
	 *
	 * @return bool Return
	 */
	public function jc_disable_public_walker(): bool {
		return false;
	}

	/**
	 * Prints title
	 *
	 * @return void Return
	 */
	public static function print_title(): void {
		if ( is_archive() ) {
			$archive_title = get_the_archive_title();
			$strpos_colon  = strpos( $archive_title, ':' );
			$strpos_colon  = false !== $strpos_colon ? $strpos_colon : 0;
			$archive_title = wp_strip_all_tags( str_replace( substr( $archive_title, 0, $strpos_colon + 1 ), '', $archive_title ) );
			?>
			<h1 class="page-title"><?php echo esc_html( $archive_title ); ?></h1>
			<?php
		} elseif ( is_tag() ) {
			?>
			<h1 class="page-title"><?php single_tag_title(); ?></h1>
			<?php
		} elseif ( ! is_archive() && ! is_tag() ) {
			?>
			<h1 class="page-title"><?php echo esc_html( trim( get_the_title() ) ); ?></h1>
			<?php
		}
	}

	/**
	 * Get the post icon
	 *
	 * @return string Return
	 */
	public static function get_post_icon(): string {
		$sticky         = is_sticky() ? '<i class="sticky-icon me-1 fas fa-thumb-tack"></i>' : '';
		$post_type_icon = '';
		if ( 'image' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-image fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'gallery' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-images fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'video' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-video fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'audio' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-file-audio fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'chat' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-comment fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'status' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-info-circle fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'link' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-link fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'quote' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-quote-right fa-fw me-1" aria-hidden="true"></i>';
		} elseif ( 'aside' === get_post_format() ) {
			$post_type_icon = '<i class="fas fa-sticky-note fa-fw me-1" aria-hidden="true"></i>';
		}
		return $sticky . $post_type_icon;
	}

	/**
	 * Returns an array of login link texts with corresponding translations.
	 *
	 * @return array<mixed> An array of login link texts with corresponding translations.
	 */
	public static function login_link_texts(): array {
		return array(
			'Login'          => esc_html__( 'Login', 'fold' ),
			'Customer Panel' => esc_html__( 'Customer Panel', 'fold' ),
			'Customer Login' => esc_html__( 'Customer Login', 'fold' ),
			'Management'     => esc_html__( 'Management', 'fold' ),
			'Administration' => esc_html__( 'Administration', 'fold' ),
		);
	}

	/**
	 * Returns the login link text selected in the Customizer.
	 *
	 * @return string Translated login link text, or an empty string when
	 *                the selected text is not in login_link_texts().
	 */
	public static function get_login_link_text(): string {
		$login_link_text       = get_theme_mod( 'login_link_text', 'Login' );
		$login_link_text       = is_string( $login_link_text ) ? $login_link_text : '';
		$login_link_texts      = self::login_link_texts();
		$login_link_text_value = array_key_exists( $login_link_text, $login_link_texts ) ? $login_link_texts[ $login_link_text ] : '';
		return is_string( $login_link_text_value ) ? $login_link_text_value : '';
	}

	/**
	 * Returns the menu mode selected in the Customizer.
	 *
	 * @return string 'mega-menu' or 'normal-menu'.
	 */
	public static function get_menu_mode(): string {
		$menu_mode = get_theme_mod( 'menu_mode', 'mega-menu' );
		$menu_mode = is_string( $menu_mode ) && in_array( $menu_mode, array( 'mega-menu', 'normal-menu' ), true ) ? $menu_mode : 'mega-menu';
		return $menu_mode;
	}

	/**
	 * Returns the value for the data-bs-theme attribute of the <html> tag.
	 *
	 * @return string 'light', 'dark' or an empty string for other modes.
	 */
	public static function get_bootstrap_theme_attribute(): string {
		$mod_bs_theme = get_theme_mod( 'bootstrap_theme', 'light' );
		if ( 'light-only' === $mod_bs_theme || 'light' === $mod_bs_theme ) {
			return 'light';
		}
		if ( 'dark-only' === $mod_bs_theme || 'dark' === $mod_bs_theme ) {
			return 'dark';
		}
		return '';
	}

	/**
	 * Whether the theme toggle button should be shown in the footer.
	 *
	 * @return bool True when the Bootstrap theme can be switched by the visitor.
	 */
	public static function show_theme_toggle(): bool {
		$mod_bs_theme = get_theme_mod( 'bootstrap_theme', 'light' );
		return 'light' === $mod_bs_theme || 'dark' === $mod_bs_theme;
	}

	/**
	 * Returns the meta description for the current page, for use in
	 * the <meta name="description"> tag in header.php.
	 *
	 * The queried post's excerpt is used when the page has one;
	 * otherwise the site description (the blogdescription option,
	 * via get_bloginfo('description')) is used. The result is plain
	 * text with collapsed whitespace, truncated to at most 160
	 * characters on a word boundary when possible.
	 *
	 * @return string Meta description, or an empty string when
	 *                neither an excerpt nor a site description exists.
	 */
	public static function get_meta_description(): string {
		$description = '';

		$post = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( is_object( $post ) && isset( $post->post_excerpt ) && is_string( $post->post_excerpt ) && '' !== trim( $post->post_excerpt ) ) {
			$description = $post->post_excerpt;
		}
		if ( '' === trim( $description ) && function_exists( 'is_singular' ) && is_singular() && function_exists( 'has_excerpt' ) && has_excerpt() && function_exists( 'get_the_excerpt' ) ) {
			$excerpt = get_the_excerpt();
			if ( is_string( $excerpt ) && '' !== trim( $excerpt ) ) {
				$description = $excerpt;
			}
		}
		if ( '' === trim( $description ) && function_exists( 'get_bloginfo' ) ) {
			$site_description = get_bloginfo( 'description' );
			if ( is_string( $site_description ) && '' !== trim( $site_description ) ) {
				$description = $site_description;
			}
		}
		if ( '' === trim( $description ) && function_exists( 'get_option' ) ) {
			$option_description = get_option( 'blogdescription' );
			if ( is_string( $option_description ) && '' !== trim( $option_description ) ) {
				$description = $option_description;
			}
		}

		$description = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $description ) : strip_tags( $description );
		$description = html_entity_decode( $description, ENT_QUOTES, 'UTF-8' );
		$collapsed   = preg_replace( '/\s+/u', ' ', $description );
		$description = trim( is_string( $collapsed ) ? $collapsed : $description );

		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $description, 'UTF-8' ) : strlen( $description );
		if ( $length > 160 ) {
			$description = function_exists( 'mb_substr' ) ? mb_substr( $description, 0, 160, 'UTF-8' ) : substr( $description, 0, 160 );
			$last_space  = function_exists( 'mb_strrpos' ) ? mb_strrpos( $description, ' ', 0, 'UTF-8' ) : strrpos( $description, ' ' );
			if ( false !== $last_space && $last_space > 0 ) {
				$description = function_exists( 'mb_substr' ) ? mb_substr( $description, 0, (int) $last_space, 'UTF-8' ) : substr( $description, 0, (int) $last_space );
			}
			$description = rtrim( $description );
		}

		return $description;
	}

	/**
	 * Returns the title for the Open Graph and Twitter Card tags.
	 *
	 * Singular posts and pages use their own title; archives use the
	 * archive/term title without its "Category:" style prefix; every
	 * other view uses the site name. The result is plain text with
	 * collapsed whitespace.
	 *
	 * @return string Social title, or an empty string when no title applies.
	 */
	public static function get_open_graph_title(): string {
		$title = '';

		$post = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( is_object( $post ) && isset( $post->post_title ) && is_string( $post->post_title ) && '' !== trim( $post->post_title ) ) {
			$title = $post->post_title;
		}
		if ( '' === trim( $title ) && function_exists( 'is_singular' ) && is_singular() && function_exists( 'get_the_title' ) ) {
			$queried_title = is_object( $post ) ? get_the_title( $post ) : get_the_title();
			if ( is_string( $queried_title ) && '' !== trim( $queried_title ) ) {
				$title = $queried_title;
			}
		}
		if ( '' === trim( $title ) && function_exists( 'is_archive' ) && is_archive() && function_exists( 'get_the_archive_title' ) ) {
			$archive_title = get_the_archive_title();
			if ( is_string( $archive_title ) && '' !== trim( $archive_title ) ) {
				$title     = self::clean_social_text( $archive_title );
				$colon_pos = strpos( $title, ':' );
				if ( false !== $colon_pos ) {
					$candidate = trim( substr( $title, $colon_pos + 1 ) );
					if ( '' !== $candidate ) {
						$title = $candidate;
					}
				}
			}
		}
		if ( '' === trim( $title ) && is_object( $post ) && isset( $post->name ) && is_string( $post->name ) && '' !== trim( $post->name ) ) {
			$title = $post->name;
		}
		if ( '' === trim( $title ) && function_exists( 'get_bloginfo' ) ) {
			$site_name = get_bloginfo( 'name' );
			if ( is_string( $site_name ) && '' !== trim( $site_name ) ) {
				$title = $site_name;
			}
		}
		if ( '' === trim( $title ) && function_exists( 'get_option' ) ) {
			$blog_name = get_option( 'blogname' );
			if ( is_string( $blog_name ) && '' !== trim( $blog_name ) ) {
				$title = $blog_name;
			}
		}

		return self::clean_social_text( $title );
	}

	/**
	 * Returns the Open Graph type for the current view.
	 *
	 * Blog posts (and other singular post types) are articles; pages,
	 * products, archives and every other view are websites.
	 *
	 * @return string 'article' or 'website'.
	 */
	public static function get_open_graph_type(): string {
		$post = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( is_object( $post ) && isset( $post->post_type ) && is_string( $post->post_type ) && '' !== trim( $post->post_type ) ) {
			if ( 'post' === $post->post_type ) {
				return 'article';
			}
			if ( 'page' === $post->post_type || 'product' === $post->post_type ) {
				return 'website';
			}
			if ( function_exists( 'is_singular' ) && is_singular() ) {
				return 'article';
			}
			return 'website';
		}
		if ( function_exists( 'is_single' ) && is_single() ) {
			return 'article';
		}
		return 'website';
	}

	/**
	 * Returns the URL for the Open Graph og:url tag.
	 *
	 * The canonical URL from get_canonical_url() is used when one
	 * applies (singular posts and pages, archives and home); otherwise
	 * the singular permalink, the current request URL or the home URL
	 * is used, so posts and pages always carry an absolute og:url.
	 *
	 * @return string Absolute URL, or an empty string when none applies.
	 */
	public static function get_open_graph_url(): string {
		$canonical_url = self::get_canonical_url();
		if ( '' !== $canonical_url ) {
			return $canonical_url;
		}

		$post             = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		$is_singular      = function_exists( 'is_singular' ) && is_singular();
		$has_queried_post = is_object( $post ) && isset( $post->ID ) && is_numeric( $post->ID ) && ( isset( $post->post_type ) || isset( $post->post_title ) );
		if ( ( $is_singular || $has_queried_post ) && function_exists( 'get_permalink' ) ) {
			$permalink = is_object( $post ) ? get_permalink( $post ) : get_permalink();
			if ( is_string( $permalink ) && '' !== trim( $permalink ) ) {
				return self::normalize_canonical_url( $permalink );
			}
		}

		$instance    = new self();
		$current_url = $instance->get_current_page_url();
		if ( '' !== trim( $current_url ) ) {
			return self::normalize_canonical_url( $current_url );
		}

		if ( function_exists( 'home_url' ) ) {
			$home_url = home_url( '/' );
			if ( is_string( $home_url ) && '' !== trim( $home_url ) ) {
				return self::normalize_canonical_url( $home_url );
			}
		}

		return '';
	}

	/**
	 * Returns the image URL for the Open Graph og:image and
	 * Twitter Card twitter:image tags.
	 *
	 * The featured image of the queried post or page is used when it
	 * has one; otherwise the site-wide custom header image, and
	 * finally the bundled theme default image
	 * (assets/images/default.webp, the image registered as the
	 * default custom header in setup()), is used. Only absolute
	 * http(s) URLs are returned, so the result is always a valid,
	 * accessible image URL when the featured/header/default images
	 * exist.
	 *
	 * @return string Absolute image URL, or an empty string when none applies.
	 */
	public static function get_open_graph_image_url(): string {
		$post              = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		$is_singular       = function_exists( 'is_singular' ) && is_singular();
		$has_queried_post  = is_object( $post ) && isset( $post->ID ) && is_numeric( $post->ID );
		$post_id           = $has_queried_post ? (int) $post->ID : 0;
		if ( 0 === $post_id && $is_singular && function_exists( 'get_the_ID' ) ) {
			$current_id = get_the_ID();
			$post_id    = is_numeric( $current_id ) ? (int) $current_id : 0;
		}

		if ( ( $is_singular || $has_queried_post ) && $post_id > 0 && function_exists( 'get_post_thumbnail_id' ) && function_exists( 'wp_get_attachment_image_url' ) ) {
			$thumbnail_id = get_post_thumbnail_id( is_object( $post ) ? $post : $post_id );
			if ( is_numeric( $thumbnail_id ) && (int) $thumbnail_id > 0 ) {
				$featured_image = wp_get_attachment_image_url( (int) $thumbnail_id, 'full' );
				$featured_url   = self::normalize_social_image_url( is_string( $featured_image ) ? $featured_image : '' );
				if ( '' !== $featured_url ) {
					return $featured_url;
				}
			}
		}

		if ( function_exists( 'get_header_image' ) ) {
			$header_image = get_header_image();
			$header_url   = self::normalize_social_image_url( is_string( $header_image ) ? $header_image : '' );
			if ( '' !== $header_url ) {
				return $header_url;
			}
		}

		if ( function_exists( 'get_template_directory_uri' ) ) {
			$template_uri = get_template_directory_uri();
			if ( is_string( $template_uri ) && '' !== trim( $template_uri ) ) {
				$default_url = self::normalize_social_image_url( rtrim( trim( $template_uri ), '/' ) . '/assets/images/default.webp' );
				if ( '' !== $default_url ) {
					$default_exists = true;
					if ( function_exists( 'get_template_directory' ) ) {
						$template_dir     = get_template_directory();
						$default_exists   = is_string( $template_dir ) && '' !== $template_dir && file_exists( $template_dir . '/assets/images/default.webp' );
					}
					if ( $default_exists ) {
						return $default_url;
					}
				}
			}
		}

		return '';
	}

	/**
	 * Returns the Twitter Card type for the current view.
	 *
	 * Views with a social image (see get_open_graph_image_url()) use
	 * the large summary card; views without one use the summary card.
	 *
	 * @return string 'summary_large_image' or 'summary'.
	 */
	public static function get_twitter_card_type(): string {
		return '' !== self::get_open_graph_image_url() ? 'summary_large_image' : 'summary';
	}

	/**
	 * Reduces social title text to plain single-line text.
	 *
	 * @param string $text Text to clean.
	 * @return string Cleaned text.
	 */
	private static function clean_social_text( string $text ): string {
		$text      = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $text ) : strip_tags( $text );
		$text      = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		$collapsed = preg_replace( '/\s+/u', ' ', $text );
		return trim( is_string( $collapsed ) ? $collapsed : $text );
	}

	/**
	 * Returns an image URL unchanged when it is an absolute http(s)
	 * URL, and an empty string otherwise.
	 *
	 * Protocol-relative URLs gain an explicit https scheme so social
	 * scrapers can fetch them.
	 *
	 * @param string $url URL to normalize.
	 * @return string Absolute http(s) URL, or an empty string.
	 */
	private static function normalize_social_image_url( string $url ): string {
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}
		if ( 0 === strpos( $url, '//' ) ) {
			$url = 'https:' . $url;
		}
		$parsed = function_exists( 'wp_parse_url' ) ? wp_parse_url( $url ) : parse_url( $url );
		if ( ! is_array( $parsed ) || ! isset( $parsed['host'] ) || ! is_string( $parsed['host'] ) || '' === $parsed['host'] ) {
			return '';
		}
		$scheme = isset( $parsed['scheme'] ) && is_string( $parsed['scheme'] ) && '' !== $parsed['scheme'] ? strtolower( $parsed['scheme'] ) : 'https';
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return '';
		}
		return $url;
	}

	/**
	 * Returns the document title for the current page, for use in
	 * the <title> tag in header.php.
	 *
	 * The raw title is built by WordPress core's wp_title() with a
	 * dash separator and the site name on the right (after the page
	 * title), unless a raw title is passed in. The result is then
	 * normalized by normalize_document_title(): markup and entities
	 * are removed, whitespace is collapsed, archive prefixes such as
	 * "Category:" are stripped, and every occurrence of the site
	 * name is removed from the page title before the site name is
	 * appended exactly once. The final form is therefore the unique
	 * page title followed by the site name, separated by " - ", or
	 * just the site name on the home/front page and in any other
	 * view without a page title. The normalization is idempotent, so
	 * a title already formatted by the wp_title filter (see
	 * filter_wp_title()) is returned unchanged.
	 *
	 * @param string|null $raw_title Optional raw title, usually the
	 *                               result of wp_title( '-', false, 'right' )
	 *                               in header.php. When null or empty,
	 *                               wp_title() is called here, falling
	 *                               back to the archive, tag or post title.
	 * @return string Document title, or an empty string when neither
	 *                a page title nor a site name exists.
	 */
	public static function get_document_title( $raw_title = null ): string {
		$title = '';
		if ( is_string( $raw_title ) && '' !== trim( $raw_title ) ) {
			$title = $raw_title;
		}
		if ( '' === trim( $title ) && function_exists( 'wp_title' ) ) {
			$core_title = wp_title( '-', false, 'right' );
			if ( is_string( $core_title ) && '' !== trim( $core_title ) ) {
				$title = $core_title;
			}
		}
		if ( '' === trim( $title ) && function_exists( 'is_archive' ) && is_archive() && function_exists( 'get_the_archive_title' ) ) {
			$archive_title = get_the_archive_title();
			if ( is_string( $archive_title ) && '' !== trim( $archive_title ) ) {
				$title = $archive_title;
			}
		}
		if ( '' === trim( $title ) && function_exists( 'is_tag' ) && is_tag() && function_exists( 'single_tag_title' ) ) {
			$tag_title = single_tag_title( '', false );
			if ( is_string( $tag_title ) && '' !== trim( $tag_title ) ) {
				$title = $tag_title;
			}
		}
		if ( '' === trim( $title ) && function_exists( 'get_the_title' ) ) {
			$post_title = get_the_title();
			if ( is_string( $post_title ) && '' !== trim( $post_title ) ) {
				$title = $post_title;
			}
		}
		return self::normalize_document_title( $title );
	}

	/**
	 * Formats a title passed through the wp_title filter.
	 *
	 * Registered on the wp_title filter by Theme_Service so that
	 * every wp_title() call (including the one in header.php) gets
	 * the same formatting as get_document_title(): a unique page
	 * title followed by the site name, separated by a dash, with
	 * no duplicated site name and no unnecessary archive prefixes.
	 * The separator and separator-location arguments core passes
	 * to the filter are intentionally ignored because the final
	 * separator is always normalized to a dash.
	 *
	 * @param string $title        Raw title from wp_title().
	 * @param string $sep          Separator passed to wp_title() (unused).
	 * @param string $seplocation  Separator location passed to wp_title() (unused).
	 * @return string Formatted document title.
	 */
	public static function filter_wp_title( string $title, string $sep = '', string $seplocation = '' ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- The separator is normalized to a dash, see the method summary.
		return self::normalize_document_title( $title );
	}

	/**
	 * Normalizes a raw document title.
	 *
	 * Markup, entities and runs of whitespace are reduced to plain
	 * single-line text. Every occurrence of the site name (and, on
	 * the home/front page, of the site tagline) is removed from the
	 * page title, spaced separators are normalized to a dash, and
	 * an archive prefix such as "Category:", "Tag:" or "Author:"
	 * is stripped. The site name is then appended exactly once, so
	 * the result is "Page Title - Site Name", just "Site Name" when
	 * no page title remains, or just the page title when the site
	 * has no name.
	 *
	 * @param string $title Raw title to normalize.
	 * @return string Normalized document title.
	 */
	private static function normalize_document_title( string $title ): string {
		$site_name = '';
		if ( function_exists( 'get_bloginfo' ) ) {
			$blog_name = get_bloginfo( 'name' );
			if ( is_string( $blog_name ) && '' !== trim( $blog_name ) ) {
				$site_name = $blog_name;
			}
		}
		if ( '' === trim( $site_name ) && function_exists( 'get_option' ) ) {
			$option_name = get_option( 'blogname' );
			if ( is_string( $option_name ) && '' !== trim( $option_name ) ) {
				$site_name = $option_name;
			}
		}
		$site_name = self::normalize_structured_data_text( $site_name );
		$title     = self::normalize_structured_data_text( $title );
		if ( '' === $title ) {
			return $site_name;
		}

		if ( '' !== $site_name ) {
			$title = self::remove_title_phrase( $title, $site_name );
		}

		$is_home_context = ( function_exists( 'is_front_page' ) && is_front_page() ) || ( function_exists( 'is_home' ) && is_home() );
		if ( $is_home_context ) {
			$tagline = '';
			if ( function_exists( 'get_bloginfo' ) ) {
				$blog_description = get_bloginfo( 'description' );
				if ( is_string( $blog_description ) && '' !== trim( $blog_description ) ) {
					$tagline = $blog_description;
				}
			}
			if ( '' === trim( $tagline ) && function_exists( 'get_option' ) ) {
				$option_description = get_option( 'blogdescription' );
				if ( is_string( $option_description ) && '' !== trim( $option_description ) ) {
					$tagline = $option_description;
				}
			}
			$tagline = self::normalize_structured_data_text( $tagline );
			if ( '' !== $tagline && $tagline !== $site_name ) {
				$title = self::remove_title_phrase( $title, $tagline );
			}
		}

		$normalized = preg_replace( '/\s+[-–—|»•·]+\s+/u', ' - ', $title );
		$title      = is_string( $normalized ) ? $normalized : $title;

		$without_prefix = preg_replace( '/^(?:Category Archives|Tag Archives|Category|Tag|Author|Archives?|Year|Month|Day|Date|دسته|برچسب|نویسنده|آرشیو)\s*:\s*/iu', '', $title );
		$title          = is_string( $without_prefix ) ? $without_prefix : $title;

		$title = self::normalize_structured_data_text( $title );

		$trimmed = preg_replace( '/^[\s\-–—|»•·:]+|[\s\-–—|»•·:]+$/u', '', $title );
		$title   = is_string( $trimmed ) ? trim( $trimmed ) : $title;

		if ( '' === $title ) {
			return $site_name;
		}
		if ( '' === $site_name || $title === $site_name ) {
			return '' === $site_name ? $title : $site_name;
		}
		return $title . ' - ' . $site_name;
	}

	/**
	 * Removes every occurrence of a phrase from a title.
	 *
	 * Occurrences glued to a letter or digit are kept, so a site
	 * name that is only a substring of a longer word in the page
	 * title is not damaged.
	 *
	 * @param string $text   Title text to remove the phrase from.
	 * @param string $phrase Site name or tagline to remove.
	 * @return string Title text without the phrase.
	 */
	private static function remove_title_phrase( string $text, string $phrase ): string {
		if ( '' === trim( $phrase ) ) {
			return $text;
		}
		$pattern  = '/(?<![\p{L}\p{N}])' . preg_quote( $phrase, '/' ) . '(?![\p{L}\p{N}])/iu';
		$removed  = preg_replace( $pattern, ' ', $text );
		return is_string( $removed ) ? $removed : $text;
	}

	/**
	 * Returns the canonical URL for the current view.
	 *
	 * WordPress core's wp_get_canonical_url() is used when it is
	 * available and returns a URL; it resolves singular posts and
	 * pages, archives and the home/front page itself. When it is
	 * unavailable or returns no URL, the canonical URL is built
	 * from the queried object (get_permalink() for singular views,
	 * get_term_link() for term archives), from the home or posts
	 * page URL for the home/front page, or from the current
	 * request URL. The result has no query string or fragment and
	 * never contains duplicated slashes; an empty string is
	 * returned for views that should not carry a canonical link
	 * (search, 404 and similar views).
	 *
	 * @return string Canonical URL, or an empty string when none applies.
	 */
	public static function get_canonical_url(): string {
		if ( function_exists( 'wp_get_canonical_url' ) ) {
			$canonical_url = wp_get_canonical_url();
			if ( is_string( $canonical_url ) && '' !== trim( $canonical_url ) ) {
				return self::normalize_canonical_url( $canonical_url );
			}
		}

		$is_singular = function_exists( 'is_singular' ) && is_singular();
		$is_front    = function_exists( 'is_front_page' ) && is_front_page();
		$is_home     = ( function_exists( 'is_home' ) && is_home() ) || $is_front;
		$is_archive  = function_exists( 'is_archive' ) && is_archive();

		if ( ! $is_singular && ! $is_home && ! $is_archive ) {
			return '';
		}

		$queried_object = function_exists( 'get_queried_object' ) ? get_queried_object() : null;

		if ( $is_singular && function_exists( 'get_permalink' ) ) {
			$permalink = is_object( $queried_object ) ? get_permalink( $queried_object ) : get_permalink();
			if ( is_string( $permalink ) && '' !== trim( $permalink ) ) {
				return self::normalize_canonical_url( $permalink );
			}
		}

		if ( $is_home ) {
			$page_for_posts = function_exists( 'get_option' ) ? get_option( 'page_for_posts' ) : false;
			if ( ! $is_front && is_numeric( $page_for_posts ) && (int) $page_for_posts > 0 && function_exists( 'get_permalink' ) ) {
				$permalink = get_permalink( (int) $page_for_posts );
				if ( is_string( $permalink ) && '' !== trim( $permalink ) ) {
					return self::normalize_canonical_url( $permalink );
				}
			}
			if ( function_exists( 'home_url' ) ) {
				$home_url = home_url( '/' );
				if ( is_string( $home_url ) && '' !== trim( $home_url ) ) {
					return self::normalize_canonical_url( $home_url );
				}
			}
		}

		if ( $is_archive && is_object( $queried_object ) && isset( $queried_object->term_id, $queried_object->taxonomy ) && function_exists( 'get_term_link' ) ) {
			$term_link = get_term_link( $queried_object );
			if ( is_string( $term_link ) && '' !== trim( $term_link ) ) {
				return self::normalize_canonical_url( $term_link );
			}
		}

		$instance    = new self();
		$current_url = $instance->get_current_page_url();
		if ( '' !== trim( $current_url ) ) {
			return self::normalize_canonical_url( $current_url );
		}

		return '';
	}

	/**
	 * Normalizes a canonical URL.
	 *
	 * The query string and fragment are removed and duplicated
	 * slashes in the path are collapsed to a single slash, so a
	 * legitimate trailing slash is kept exactly once and the root
	 * (home) URL keeps its single trailing slash.
	 *
	 * @param string $url URL to normalize.
	 * @return string Normalized URL, or an empty string for an empty URL.
	 */
	private static function normalize_canonical_url( string $url ): string {
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}

		$without_query = preg_split( '/[?#]/', $url, 2 );
		$url           = is_array( $without_query ) && isset( $without_query[0] ) ? $without_query[0] : $url;

		$parsed = function_exists( 'wp_parse_url' ) ? wp_parse_url( $url ) : parse_url( $url );
		if ( is_array( $parsed ) && isset( $parsed['host'] ) && is_string( $parsed['host'] ) && '' !== $parsed['host'] ) {
			$scheme = isset( $parsed['scheme'] ) && is_string( $parsed['scheme'] ) && '' !== $parsed['scheme'] ? $parsed['scheme'] : 'https';
			$path   = isset( $parsed['path'] ) && is_string( $parsed['path'] ) ? $parsed['path'] : '';
			$path   = preg_replace( '#/+#', '/', $path );
			$path   = is_string( $path ) && '' !== $path ? $path : '/';
			$port   = isset( $parsed['port'] ) ? ':' . (int) $parsed['port'] : '';
			return $scheme . '://' . $parsed['host'] . $port . $path;
		}

		$normalized = preg_replace( '#/+#', '/', $url );
		return is_string( $normalized ) ? $normalized : $url;
	}

	/**
	 * Prints the canonical link tag for the current view, once.
	 *
	 * Hooked to wp_head by Theme_Service, which also removes
	 * WordPress core's rel_canonical callback so that exactly one
	 * canonical tag is printed. Calling this method again in the
	 * same request prints nothing. Views without a canonical URL
	 * (search, 404 and similar views) print nothing.
	 *
	 * @return void
	 */
	public static function print_canonical_link(): void {
		if ( self::$canonical_link_printed ) {
			return;
		}
		$canonical_url = self::get_canonical_url();
		if ( '' === $canonical_url ) {
			return;
		}
		self::$canonical_link_printed = true;
		echo '<link rel="canonical" href="' . esc_url( $canonical_url ) . '">' . "\n";
	}

	/**
	 * Returns the hreflang alternates for the current page.
	 *
	 * Each entry maps a BCP 47 language tag to the absolute URL of
	 * the same page in that language, for use in the
	 * `<link rel="alternate" hreflang="..." href="...">` tags printed
	 * by header.php. By default the current page is its own
	 * alternate: the tag is derived from the site locale (Persian
	 * locales such as fa_IR and fa_AF use the generic "fa" tag) and
	 * points at the canonical URL (see get_canonical_url()),
	 * falling back to the Open Graph URL when no canonical URL
	 * applies. Additional locales for future translations can be
	 * supplied as a hreflang => URL map, either through the
	 * $alternates argument or through the `fold_hreflang_links`
	 * filter (for example by a multilingual plugin), such as:
	 *
	 *     array(
	 *         'fa' => 'https://example.com/',
	 *         'en' => 'https://example.com/en/',
	 *     )
	 *
	 * Entries with an invalid language tag or a non-absolute URL
	 * are skipped, and the first entry for a duplicated tag wins.
	 *
	 * @param array<string, string> $alternates Optional hreflang => URL map to add or replace the default alternate.
	 * @return array<string, string> Valid hreflang => absolute URL entries, or an empty array when none applies.
	 */
	public static function get_hreflang_links( array $alternates = array() ): array {
		if ( empty( $alternates ) ) {
			$hreflang = '';
			if ( function_exists( 'get_locale' ) ) {
				$locale_parts = explode( '-', str_replace( '_', '-', trim( (string) get_locale() ) ) );
				$language     = isset( $locale_parts[0] ) ? strtolower( trim( $locale_parts[0] ) ) : '';
				if ( 1 === preg_match( '/^[a-z]{2,3}$/', $language ) ) {
					$hreflang = $language;
				}
			}
			$url = self::get_canonical_url();
			if ( '' === $url ) {
				$url = self::get_open_graph_url();
			}
			if ( '' !== $hreflang && '' !== $url ) {
				$alternates = array( $hreflang => $url );
			}
		}

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'fold_hreflang_links', $alternates );
			if ( is_array( $filtered ) ) {
				$alternates = $filtered;
			}
		}

		$links = array();
		foreach ( $alternates as $hreflang => $href ) {
			if ( ! is_string( $hreflang ) || ! is_string( $href ) ) {
				continue;
			}
			$hreflang = self::normalize_hreflang_code( $hreflang );
			$href     = self::normalize_hreflang_url( $href );
			if ( '' === $hreflang || '' === $href || isset( $links[ $hreflang ] ) ) {
				continue;
			}
			$links[ $hreflang ] = $href;
		}
		return $links;
	}

	/**
	 * Normalizes a hreflang language tag to BCP 47 case.
	 *
	 * Underscores become hyphens, the language subtag is lowercased,
	 * a four-letter script subtag is titlecased and a region subtag
	 * is uppercased, so `FA_ir`, `fa_IR` and `zh_hans` become `fa-IR`
	 * and `zh-Hans`. The special `x-default` tag is kept unchanged.
	 * An empty string is returned for tags that are not valid.
	 *
	 * @param string $hreflang Language tag to normalize.
	 * @return string Normalized tag, or an empty string when invalid.
	 */
	private static function normalize_hreflang_code( string $hreflang ): string {
		$hreflang = trim( $hreflang );
		if ( 'x-default' === strtolower( $hreflang ) ) {
			return 'x-default';
		}
		$hreflang = str_replace( '_', '-', $hreflang );
		if ( 1 !== preg_match( '/^[A-Za-z]{2,3}(?:-[A-Za-z0-9]{2,8})*$/', $hreflang ) ) {
			return '';
		}
		$parts = explode( '-', $hreflang );
		foreach ( $parts as $index => $part ) {
			if ( 0 === $index ) {
				$parts[ $index ] = strtolower( $part );
			} elseif ( 4 === strlen( $part ) && ctype_alpha( $part ) ) {
				$parts[ $index ] = ucfirst( strtolower( $part ) );
			} elseif ( ( 2 === strlen( $part ) && ctype_alpha( $part ) ) || ( 3 === strlen( $part ) && ctype_digit( $part ) ) ) {
				$parts[ $index ] = strtoupper( $part );
			} else {
				$parts[ $index ] = strtolower( $part );
			}
		}
		return implode( '-', $parts );
	}

	/**
	 * Returns a hreflang URL unchanged when it is an absolute
	 * http(s) URL, and an empty string otherwise.
	 *
	 * Protocol-relative URLs gain an explicit https scheme, like
	 * normalize_social_image_url().
	 *
	 * @param string $url URL to normalize.
	 * @return string Absolute http(s) URL, or an empty string.
	 */
	private static function normalize_hreflang_url( string $url ): string {
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}
		return self::normalize_social_image_url( $url );
	}

	/**
	 * Whether the current view is a single blog post.
	 *
	 * @return bool True on single-post views.
	 */
	private static function is_single_post_view(): bool {
		if ( function_exists( 'is_single' ) ) {
			return (bool) is_single();
		}
		if ( function_exists( 'is_singular' ) ) {
			return (bool) is_singular( 'post' );
		}
		return false;
	}

	/**
	 * Reduces text to plain single-line text for structured data.
	 *
	 * Markup is stripped, entities are decoded and runs of whitespace
	 * are collapsed to a single space.
	 *
	 * @param string $text Text to normalize.
	 * @return string Normalized plain text.
	 */
	private static function normalize_structured_data_text( string $text ): string {
		$text      = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $text ) : strip_tags( $text );
		$text      = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		$collapsed = preg_replace( '/\s+/u', ' ', $text );
		return trim( is_string( $collapsed ) ? $collapsed : $text );
	}

	/**
	 * Returns schema.org Article structured data for a single post.
	 *
	 * The returned array is meant to be JSON-encoded into an inline
	 * JSON-LD script tag in the page head
	 * (see print_article_structured_data()). It carries the post
	 * title as `headline`, its excerpt as `description`, the author
	 * as a Person, `datePublished` (and `dateModified` when the
	 * modified date resolves) in ISO 8601 format, the featured
	 * image URL as `image`, and the post URL as `url` (also repeated
	 * as the `mainEntityOfPage` WebPage). Fields that cannot be
	 * resolved to a non-empty value are omitted instead of being
	 * printed empty, so the markup stays valid schema.org Article.
	 * An empty array is returned outside single-post views.
	 *
	 * @return array<string, mixed> Article structured data, or an
	 *                              empty array when none applies.
	 */
	public static function get_article_structured_data(): array {
		if ( ! self::is_single_post_view() ) {
			return array();
		}

		$post = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( is_object( $post ) && isset( $post->post_type ) && is_string( $post->post_type ) && '' !== $post->post_type && 'post' !== $post->post_type ) {
			return array();
		}
		$post_arg = is_object( $post ) ? $post : null;

		$headline = '';
		if ( is_object( $post ) && isset( $post->post_title ) && is_string( $post->post_title ) && '' !== trim( $post->post_title ) ) {
			$headline = $post->post_title;
		}
		if ( '' === trim( $headline ) && function_exists( 'get_the_title' ) ) {
			$title = get_the_title( $post_arg );
			if ( is_string( $title ) && '' !== trim( $title ) ) {
				$headline = $title;
			}
		}
		$headline = self::normalize_structured_data_text( $headline );

		$description = '';
		if ( is_object( $post ) && isset( $post->post_excerpt ) && is_string( $post->post_excerpt ) && '' !== trim( $post->post_excerpt ) ) {
			$description = $post->post_excerpt;
		}
		if ( '' === trim( $description ) && function_exists( 'has_excerpt' ) && has_excerpt( $post_arg ) && function_exists( 'get_the_excerpt' ) ) {
			$excerpt = get_the_excerpt( $post_arg );
			if ( is_string( $excerpt ) && '' !== trim( $excerpt ) ) {
				$description = $excerpt;
			}
		}
		if ( '' === trim( $description ) && function_exists( 'get_the_excerpt' ) ) {
			$excerpt = get_the_excerpt( $post_arg );
			if ( is_string( $excerpt ) && '' !== trim( $excerpt ) ) {
				$description = $excerpt;
			}
		}
		$description = self::normalize_structured_data_text( $description );

		$author_name = '';
		$author_id   = 0;
		if ( is_object( $post ) && isset( $post->post_author ) && is_numeric( $post->post_author ) ) {
			$author_id = (int) $post->post_author;
		}
		if ( $author_id > 0 && function_exists( 'get_the_author_meta' ) ) {
			$author_meta = get_the_author_meta( 'display_name', $author_id );
			if ( is_string( $author_meta ) && '' !== trim( $author_meta ) ) {
				$author_name = $author_meta;
			}
		}
		if ( '' === trim( $author_name ) && function_exists( 'get_the_author_meta' ) ) {
			$author_meta = get_the_author_meta( 'display_name' );
			if ( is_string( $author_meta ) && '' !== trim( $author_meta ) ) {
				$author_name = $author_meta;
			}
		}
		if ( '' === trim( $author_name ) && function_exists( 'get_the_author' ) ) {
			$author = get_the_author();
			if ( is_string( $author ) && '' !== trim( $author ) ) {
				$author_name = $author;
			}
		}
		$author_name = self::normalize_structured_data_text( $author_name );

		$date_published = '';
		if ( function_exists( 'get_the_date' ) ) {
			$published = get_the_date( \DATE_W3C, $post_arg );
			if ( is_string( $published ) && '' !== trim( $published ) ) {
				$date_published = trim( $published );
			}
		}
		if ( '' === $date_published && is_object( $post ) ) {
			foreach ( array( 'post_date_gmt', 'post_date' ) as $date_field ) {
				if ( isset( $post->$date_field ) && is_string( $post->$date_field ) && '' !== trim( $post->$date_field ) ) {
					$timestamp = strtotime( $post->$date_field );
					if ( false !== $timestamp ) {
						$date_published = 'post_date_gmt' === $date_field ? gmdate( \DATE_W3C, $timestamp ) : date( \DATE_W3C, $timestamp );
						break;
					}
				}
			}
		}

		$date_modified = '';
		if ( function_exists( 'get_the_modified_date' ) ) {
			$modified = get_the_modified_date( \DATE_W3C, $post_arg );
			if ( is_string( $modified ) && '' !== trim( $modified ) ) {
				$date_modified = trim( $modified );
			}
		}
		if ( '' === $date_modified && is_object( $post ) ) {
			foreach ( array( 'post_modified_gmt', 'post_modified' ) as $date_field ) {
				if ( isset( $post->$date_field ) && is_string( $post->$date_field ) && '' !== trim( $post->$date_field ) ) {
					$timestamp = strtotime( $post->$date_field );
					if ( false !== $timestamp ) {
						$date_modified = 'post_modified_gmt' === $date_field ? gmdate( \DATE_W3C, $timestamp ) : date( \DATE_W3C, $timestamp );
						break;
					}
				}
			}
		}

		$url = '';
		if ( function_exists( 'get_permalink' ) ) {
			$permalink = get_permalink( $post_arg );
			if ( is_string( $permalink ) && '' !== trim( $permalink ) ) {
				$url = trim( $permalink );
			}
		}
		if ( '' === $url ) {
			$url = self::get_canonical_url();
		}

		$image         = '';
		$has_thumbnail = true;
		if ( function_exists( 'has_post_thumbnail' ) ) {
			$has_thumbnail = (bool) has_post_thumbnail( $post_arg );
		}
		if ( $has_thumbnail && function_exists( 'get_the_post_thumbnail_url' ) ) {
			$thumbnail_url = get_the_post_thumbnail_url( $post_arg, 'full' );
			if ( is_string( $thumbnail_url ) && '' !== trim( $thumbnail_url ) ) {
				$image = trim( $thumbnail_url );
			}
		}
		if ( '' === $image && function_exists( 'get_post_thumbnail_id' ) && function_exists( 'wp_get_attachment_image_url' ) ) {
			$thumbnail_id = get_post_thumbnail_id( $post_arg );
			if ( is_numeric( $thumbnail_id ) && (int) $thumbnail_id > 0 ) {
				$attachment_url = wp_get_attachment_image_url( (int) $thumbnail_id, 'full' );
				if ( is_string( $attachment_url ) && '' !== trim( $attachment_url ) ) {
					$image = trim( $attachment_url );
				}
			}
		}

		$data = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Article',
		);
		if ( '' !== $url ) {
			$data['mainEntityOfPage'] = array(
				'@type' => 'WebPage',
				'@id'   => $url,
			);
		}
		if ( '' !== $headline ) {
			$data['headline'] = $headline;
		}
		if ( '' !== $description ) {
			$data['description'] = $description;
		}
		if ( '' !== $author_name ) {
			$data['author'] = array(
				'@type' => 'Person',
				'name'  => $author_name,
			);
		}
		if ( '' !== $date_published ) {
			$data['datePublished'] = $date_published;
		}
		if ( '' !== $date_modified ) {
			$data['dateModified'] = $date_modified;
		}
		if ( '' !== $image ) {
			$data['image'] = $image;
		}
		if ( '' !== $url ) {
			$data['url'] = $url;
		}

		return $data;
	}

	/**
	 * Prints the Article JSON-LD structured data script, once.
	 *
	 * Hooked to wp_head by Theme_Service, so the inline JSON-LD
	 * script tag appears in the head of single posts. Nothing is
	 * printed outside single-post views, or
	 * when the headline, publication date or URL cannot be resolved,
	 * or when this method has already printed the script in the same
	 * request.
	 *
	 * @return void
	 */
	public static function print_article_structured_data(): void {
		if ( self::$article_structured_data_printed ) {
			return;
		}
		$data = self::get_article_structured_data();
		if ( empty( $data ) || empty( $data['headline'] ) || empty( $data['datePublished'] ) || empty( $data['url'] ) ) {
			return;
		}
		$json_options = \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_HEX_TAG | \JSON_HEX_AMP;
		$json         = function_exists( 'wp_json_encode' ) ? wp_json_encode( $data, $json_options ) : json_encode( $data, $json_options ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Fallback when wp_json_encode() is unavailable.
		if ( ! is_string( $json ) || '' === $json ) {
			return;
		}
		self::$article_structured_data_printed = true;
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON is encoded with JSON_HEX_TAG, so values cannot break out of the script tag.
		echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
	}

	/**
	 * Modifies the comment form output to include data validation attributes.
	 *
	 * @return void Return
	 */
	public static function validate_comment_form(): void {
		ob_start();
		comment_form();
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- comment_form() output is generated and escaped by WordPress core; only the novalidate attribute is replaced.
		echo str_replace( 'novalidate', 'data-toggle="validator" ', ob_get_clean() );
	}

	/**
	 * Generates paginated navigation links for comments.
	 *
	 * @param array<mixed> $args Is used to display pagination links for comments in WordPress.
	 * @return void Return
	 */
	public static function comments_pagination( $args = array() ): void {
		$navigation   = '';
		$args['echo'] = false;
		/** @psalm-suppress InvalidArgument */
		$links = paginate_comments_links( $args );
		if ( isset( $links ) && is_string( $links ) ) {
			$navigation = _navigation_markup( $links, 'comments-pagination', '' );
		}

		$navigation = str_replace( "ul class='page-numbers", "ul class='pagination justify-content-center", $navigation );
		$navigation = str_replace( '<li>', '<li class="page-item">', $navigation );
		$navigation = str_replace( 'page-numbers', 'page-link', $navigation );
		$navigation = str_replace( ' current', ' active', $navigation );
		// var_dump($navigation); die();
		echo wp_kses_post( $navigation );
	}

	/**
	 * Generates pagination links for WordPress posts with custom styling adjustments.
	 *
	 * @param array<mixed> $args Used to customize the pagination output.
	 * @return void Return
	 * @SuppressWarnings(PHPMD.Superglobals)
	 */
	public static function posts_pagination( $args = array() ): void {
		$navigation = '';

		// Don't print empty markup if there's only one page.
		// phpcs:ignore SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable.DisallowedSuperGlobalVariable
		if ( ! isset( $GLOBALS['wp_query'] ) || ! is_object( $GLOBALS['wp_query'] ) ) {
			return;
		}
		// phpcs:ignore SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable.DisallowedSuperGlobalVariable
		$wp_query = $GLOBALS['wp_query'];
		if ( $wp_query->max_num_pages > 1 ) {
			$args = wp_parse_args(
				$args,
				array(
					'mid_size'  => 1,
					'prev_text' => esc_html__( 'Previous', 'fold' ),
					'next_text' => esc_html__( 'Next', 'fold' ),
				)
			);

			// Make sure we get a string back. Plain is the next best thing.
			/** @psalm-suppress InvalidArrayOffset */
			if ( isset( $args['type'] ) && 'array' === $args['type'] ) {
				$args['type'] = 'plain';
			}

			// Set up paginated links.
			$links = paginate_links( $args );

			/** @psalm-suppress RedundantConditionGivenDocblockType */
			if ( is_string( $links ) ) {
				$navigation = _navigation_markup( $links, 'posts-pagination', '' );
			}
		}//end if

		$navigation = str_replace( "ul class='page-numbers", "ul class='pagination justify-content-center", $navigation );
		$navigation = str_replace( '<li>', '<li class="page-item">', $navigation );
		$navigation = str_replace( 'page-numbers', 'page-link', $navigation );
		$navigation = str_replace( ' current', ' active', $navigation );

		echo wp_kses_post( $navigation );
	}

	/**
	 * Returns an accessibility-friendly link to edit a post or page.
	 *
	 * This also gives us a little context about what exactly we're editing
	 * (post or page?) so that users understand a bit more where they are in terms
	 * of the template hierarchy and their content. Helpful when/if the single-page
	 * layout with multiple posts/pages shown gets confusing.
	 *
	 * @return bool Return
	 */
	public static function edit_link(): bool {
		edit_post_link(
			sprintf(
				/* translators: %s: Name of current post */
				'<i class="fas fa-pencil fa-lg" title="%s" aria-hidden="true"></i>',
				esc_attr( __( 'Edit', 'fold' ) . ' ' . get_the_title() )
			),
			'<span class="edit-link">',
			'</span>'
		);
		return false;
	}

	/**
	 * Prints HTML with meta information for the current post-date/time and author.
	 *
	 * @return void Return
	 * @SuppressWarnings(PHPMD.Superglobals)
	 */
	public static function posted_on(): void {
		$time_string    = '<time class="entry-date published" title="' . esc_attr__( 'Posted on', 'fold' ) . '" datetime="%1$s">%2$s</time>';
		$active_plugins = apply_filters( 'active_plugins', get_option( 'active_plugins' ) );
		$date_w3c       = get_the_date( \DATE_W3C );
		$date_w3c       = false !== $date_w3c ? $date_w3c : '';
		$the_date       = get_the_date();
		$the_date       = false !== $the_date ? $the_date : '';
		$time_string    = sprintf(
			$time_string,
			$date_w3c,
			$the_date
		);
		// phpcs:ignore SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable.DisallowedSuperGlobalVariable
		$wpp_settings = $GLOBALS['wpp_settings'] ?? array();
		if (
			is_array( $active_plugins ) &&
			in_array( 'wp-parsidate/wp-parsidate.php', $active_plugins, true ) &&
			is_array( $wpp_settings ) &&
			isset( $wpp_settings['persian_date'] ) &&
			'enable' === $wpp_settings['persian_date']
		) {
			$gregdate    = \gregdate( \DATE_W3C, \eng_number( $date_w3c ) );
			$time_string = sprintf(
				$time_string,
				$gregdate,
				$the_date
			);
		}

		$permalink = get_permalink();
		$permalink = is_string( $permalink ) ? $permalink : '';
		// Finally, let's write all of this to the page.
		?>
		<span class="posted-on">
			<i class="fas fa-calendar" aria-hidden="true" title="<?php esc_attr_e( 'Posted on', 'fold' ); ?>"></i>
			<a href="<?php echo esc_url( $permalink ); ?>" rel="bookmark"><?php echo wp_kses_post( $time_string ); ?></a>
		</span>
		<?php
	}

	/**
	 * Prints HTML with meta information for the current post-date/time and author modification.
	 *
	 * @return void Return
	 */
	public static function modified_on(): void {
		$modified_date_w3c = get_the_modified_date( \DATE_W3C );
		$modified_date_w3c = false !== $modified_date_w3c ? $modified_date_w3c : '';
		$modified_date     = get_the_modified_date();
		$modified_date     = false !== $modified_date ? $modified_date : '';
		$time_string       = '<time class="entry-date updated" title="' . esc_attr__( 'Updated on', 'fold' ) . '" datetime="%1$s">%2$s</time>';
		$time_string       = sprintf(
			$time_string,
			$modified_date_w3c,
			$modified_date
		);

		$permalink = get_permalink();
		$permalink = is_string( $permalink ) ? $permalink : '';
		// Finally, let's write all of this to the page.
		?>
		<span class="modified-on">
			<i class="fas fa-pencil fa-lg" aria-hidden="true" title="<?php esc_attr_e( 'Updated on', 'fold' ); ?>"></i>
			<a href="<?php echo esc_url( $permalink ); ?>" rel="bookmark"><?php echo wp_kses_post( $time_string ); ?></a>
		</span>
		<?php
	}
}
