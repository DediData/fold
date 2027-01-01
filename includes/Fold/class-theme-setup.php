<?php
/**
 * Theme Setup Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Theme_Setup
 */
final class Theme_Setup {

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
		// Make theme available for translation. WordPress.org language packs take priority over the
		// bundled files (Pro prefers its bundled files, ADR-0062).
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
		 * Let WordPress manage the document title. By adding theme support, we declare that this theme does not use a
		 * hard-coded <title> tag in the document head, and expect WordPress to provide it for us.
		 */
		add_theme_support( 'title-tag' );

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
		// https://codex.wordpress.org/Theme_Logo.
		add_theme_support(
			'custom-logo',
			array(
				'width'       => 80,
				'height'      => 80,
				'flex-width'  => true,
				'flex-height' => false,
				// Classes(s) of elements to hide.
				// It can pass an array of class names here for all elements constituting header text that could be replaced by a logo.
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
			add_editor_style( Asset_Path::template_uri( '/assets/fonts/persian-fonts.css' ) );
		}
		if ( is_rtl() ) {
			add_editor_style( Asset_Path::template_uri( '/assets/css/editor-style-rtl.css' ) );
		} elseif ( ! is_rtl() ) {
			add_editor_style( Asset_Path::template_uri( '/assets/css/editor-style.css' ) );
		}

		add_theme_support( 'rank-math-breadcrumbs' );
		add_theme_support( 'yoast-seo-breadcrumbs' );
	}

	/**
	 * The Customizer primary color of a color mode as a six-digit hex color (presets included).
	 *
	 * @param string $mode 'light' or 'dark'.
	 * @return string
	 */
	public static function primary_color( string $mode ): string {
		$default = 'dark' === $mode ? '#3090ff' : '#0d6efd';
		$hex     = get_theme_mod( 'dark' === $mode ? 'dark_primary_color' : 'light_primary_color', $default );
		$hex     = is_string( $hex ) ? sanitize_hex_color( $hex ) : null;
		$hex     = is_string( $hex ) && '' !== $hex ? $hex : $default;
		if ( 4 === strlen( $hex ) ) {
			$hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
		}
		return $hex;
	}

	/**
	 * Solid primary button colors for one color mode (ADR-0088): the primary as background, hover and
	 * active shades (darker in light mode, lighter in dark mode) and the text color, white or near-black,
	 * whichever keeps the higher contrast on all three backgrounds. With `$accessible` (ADR-0125), when that text
	 * color stays below WCAG AA (4.5:1) on any of them, the background moves to the nearest shade that reaches it
	 * (darker under white text, lighter under dark text) and the hover/active shades continue in that direction.
	 *
	 * @param string $hex        Sanitized six-digit primary color (`#rrggbb`).
	 * @param bool   $dark       Whether the colors are for dark mode.
	 * @param bool   $accessible Whether the background may move to an accessible shade.
	 * @return array<string, string> Keys bg, hover, active (hex), text (hex), rgb (`r, g, b` of the background).
	 */
	public static function primary_button_colors( string $hex, bool $dark, bool $accessible = false ): array {
		$rgb    = Color::rgb( $hex );
		$target = $dark ? 255 : 0;
		$shades = array(
			'bg'     => $rgb,
			'hover'  => Color::mix( $rgb, $target, 0.15 ),
			'active' => Color::mix( $rgb, $target, 0.25 ),
		);
		$worst  = static function ( array $text ) use ( &$shades ): float {
			$ratios = array_map(
				static function ( $shade ) use ( $text ): float {
					return Color::contrast( $shade, $text );
				},
				$shades
			);
			return (float) min( $ratios );
		};
		$white  = array( 255, 255, 255 );
		$ink    = array( 17, 20, 24 );
		$text   = $worst( $white ) >= $worst( $ink ) ? $white : $ink;
		if ( $accessible && $worst( $text ) < Color::AA ) {
			$away   = $white === $text ? 0 : 255;
			$bg     = Color::shade_for_contrast( $rgb, array( $text ), $away );
			$shades = array(
				'bg'     => $bg,
				'hover'  => Color::mix( $bg, $away, 0.15 ),
				'active' => Color::mix( $bg, $away, 0.25 ),
			);
		}
		return array(
			'bg'     => Color::hex( $shades['bg'] ),
			'hover'  => Color::hex( $shades['hover'] ),
			'active' => Color::hex( $shades['active'] ),
			'text'   => Color::hex( $text ),
			'rgb'    => implode( ', ', $shades['bg'] ),
		);
	}

	/**
	 * Primary color for links and other text of one color mode (ADR-0125): the nearest shade (darker in light
	 * mode, lighter in dark mode) with WCAG AA contrast on the page surface (white, or the dark body color),
	 * or the exact color when the owner chose it or it already passes.
	 *
	 * @param string $hex  Sanitized six-digit primary color (`#rrggbb`).
	 * @param bool   $dark Whether the color is for dark mode.
	 * @param string $on   Surface color (`#rrggbb`); defaults to white (light) or #212529 (dark).
	 * @return string `#rrggbb`.
	 */
	public static function primary_text_color( string $hex, bool $dark, string $on = '' ): string {
		if ( self::exact_primary_color() ) {
			return $hex;
		}
		$surface = '' !== $on ? $on : ( $dark ? '#212529' : '#ffffff' );
		return Color::hex( Color::shade_for_contrast( Color::rgb( $hex ), array( Color::rgb( $surface ) ), $dark ? 255 : 0 ) );
	}

	/**
	 * Whether the owner asked for the exact primary color everywhere (Customizer → Colors, ADR-0125).
	 *
	 * @return bool
	 */
	public static function exact_primary_color(): bool {
		return (bool) get_theme_mod( 'fold_exact_primary_color', false );
	}

	/**
	 * Whether the site's default color mode (Customizer → Theme Options) is dark.
	 *
	 * @return bool
	 */
	public static function default_color_mode_is_dark(): bool {
		$mode = get_theme_mod( 'bootstrap_theme', 'light' );
		return 'dark' === $mode || 'dark-only' === $mode;
	}

	/**
	 * Generates custom background styles and header text colors.
	 *
	 * @return void
	 */
	public function change_custom_background_cb() {
		$background     = esc_url_raw( get_background_image() );
		$color          = '#' . get_background_color();
		$head_txt_color = get_header_textcolor();
		if ( 'blank' === $head_txt_color || ! is_string( $head_txt_color ) || ! preg_match( '/\\A[0-9a-fA-F]{6}\\z/', $head_txt_color ) ) {
			$head_txt_color = 'ffffff';
		}
		$light_primary_hex = self::primary_color( 'light' );
		list( $light_primary_r, $light_primary_g, $light_primary_b ) = sscanf( $light_primary_hex, '#%02x%02x%02x' );

		$dark_primary_hex = self::primary_color( 'dark' );
		list( $dark_primary_r, $dark_primary_g, $dark_primary_b ) = sscanf( $dark_primary_hex, '#%02x%02x%02x' );

		// Accessible shades for text and solid backgrounds (ADR-0125); the exact colors stay for fills and borders.
		$accessible     = ! self::exact_primary_color();
		$light_text_hex = self::primary_text_color( $light_primary_hex, false );
		$dark_text_hex  = self::primary_text_color( $dark_primary_hex, true );
		$buttons        = array(
			'light' => self::primary_button_colors( $light_primary_hex, false, $accessible ),
			'dark'  => self::primary_button_colors( $dark_primary_hex, true, $accessible ),
		);
		// Links on the light menu bars (#f8f9fa): the darker shade #0a58ca for the default color (ADR-0023),
		// otherwise the nearest accessible shade when it differs from the link color.
		$menu_link_hex = '#0d6efd' === strtolower( $light_primary_hex ) ? '#0a58ca' : ( $accessible ? self::primary_text_color( $light_primary_hex, false, '#f8f9fa' ) : '' );

		// $style = isset( $color ) ? "background-color: #$color !important;" : '';
		$style = '';

		if ( '' !== $background ) {
			$image  = 'background-image: url(' . wp_json_encode( $background ) . ') !important;';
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
				--fold-light-primary-text: <?php echo esc_html( $light_text_hex ); ?>;
				--fold-light-primary-text-rgb: <?php echo esc_html( implode( ', ', Color::rgb( $light_text_hex ) ) ); ?>;
				--fold-dark-primary-text: <?php echo esc_html( $dark_text_hex ); ?>;
				--fold-dark-primary-text-rgb: <?php echo esc_html( implode( ', ', Color::rgb( $dark_text_hex ) ) ); ?>;
			}
			<?php
			// Body background color (Customizer → Colors). It is the light-mode page color; dark mode keeps its own
			// dark page unless the chosen color is dark enough for the dark-mode text (AA), so light text never
			// lands on a light custom background (Q154).
			if ( '#ffffff' !== $color && preg_match( '/\\A#[0-9a-fA-F]{6}\\z/', $color ) ) {
				$bg_scopes = Color::contrast( Color::rgb( $color ), Color::rgb( '#dee2e6' ) ) >= Color::AA ? ':root, [data-bs-theme=light], [data-bs-theme=dark]' : '[data-bs-theme=light]';
				echo esc_html( $bg_scopes ) . ' { --bs-body-bg: ' . esc_html( $color ) . ' !important; }' . "\n";
			}
			?>

			[data-bs-theme=light] {
				--fold-primary-text: var(--fold-light-primary-text);
				--bs-primary: var(--fold-light-primary-hex) !important;
				--bs-link-color: var(--fold-light-primary-text) !important;
				--bs-link-hover-color: var(--fold-light-primary-text) !important;
				--bs-nav-link-hover-color: var(--fold-light-primary-text) !important;
				--bs-pagination-active-bg: var(--fold-light-primary-hex) !important;

				--bs-primary-rgb: var(--fold-light-primary-rgb) !important;
				--bs-link-color-rgb: var(--fold-light-primary-text-rgb) !important;
				--bs-link-hover-color-rgb: var(--fold-light-primary-text-rgb) !important;
			}
			[data-bs-theme=dark] {
				--fold-primary-text: var(--fold-dark-primary-text);
				--bs-primary: var(--fold-dark-primary-hex) !important;
				--bs-link-color: var(--fold-dark-primary-text) !important;
				--bs-link-hover-color: var(--fold-dark-primary-text) !important;
				--bs-nav-link-hover-color: var(--fold-dark-primary-text) !important;
				--bs-pagination-active-bg: var(--fold-dark-primary-hex) !important;

				--bs-primary-rgb: var(--fold-dark-primary-rgb) !important;
				--bs-link-color-rgb: var(--fold-dark-primary-text-rgb) !important;
				--bs-link-hover-color-rgb: var(--fold-dark-primary-text-rgb) !important;
			}
			[data-bs-theme=light] .btn-outline-primary {
				--bs-btn-border-color: var(--fold-light-primary-hex) !important;
				--bs-btn-color: var(--fold-light-primary-text) !important;
				--bs-btn-hover-bg: var(--fold-light-primary-hex) !important;
				--bs-btn-hover-border-color: var(--fold-light-primary-hex) !important;
				--bs-btn-active-border-color: var(--fold-light-primary-hex) !important;
				--bs-btn-disabled-color: var(--fold-light-primary-text) !important;
				--bs-btn-disabled-border-color: var(--fold-light-primary-hex) !important;
			}
			[data-bs-theme=dark] .btn-outline-primary {
				--bs-btn-border-color: var(--fold-dark-primary-hex) !important;
				--bs-btn-color: var(--fold-dark-primary-text) !important;
				--bs-btn-hover-bg: var(--fold-dark-primary-hex) !important;
				--bs-btn-hover-border-color: var(--fold-dark-primary-hex) !important;
				--bs-btn-active-border-color: var(--fold-dark-primary-hex) !important;
				--bs-btn-disabled-color: var(--fold-dark-primary-text) !important;
				--bs-btn-disabled-border-color: var(--fold-dark-primary-hex) !important;
			}
			<?php
			// Solid primary buttons follow the primary color (ADR-0088); no !important, so later child theme or Additional CSS rules win.
			foreach ( $buttons as $button_mode => $button ) {
				?>
			[data-bs-theme=<?php echo esc_html( $button_mode ); ?>] .btn-primary {
				--bs-btn-color: <?php echo esc_html( $button['text'] ); ?>;
				--bs-btn-bg: <?php echo esc_html( $button['bg'] ); ?>;
				--bs-btn-border-color: <?php echo esc_html( $button['bg'] ); ?>;
				--bs-btn-hover-color: <?php echo esc_html( $button['text'] ); ?>;
				--bs-btn-hover-bg: <?php echo esc_html( $button['hover'] ); ?>;
				--bs-btn-hover-border-color: <?php echo esc_html( $button['hover'] ); ?>;
				--bs-btn-focus-shadow-rgb: <?php echo esc_html( $button['rgb'] ); ?>;
				--bs-btn-active-color: <?php echo esc_html( $button['text'] ); ?>;
				--bs-btn-active-bg: <?php echo esc_html( $button['active'] ); ?>;
				--bs-btn-active-border-color: <?php echo esc_html( $button['active'] ); ?>;
				--bs-btn-disabled-color: <?php echo esc_html( $button['text'] ); ?>;
				--bs-btn-disabled-bg: <?php echo esc_html( $button['bg'] ); ?>;
				--bs-btn-disabled-border-color: <?php echo esc_html( $button['bg'] ); ?>;
			}
			[data-bs-theme=<?php echo esc_html( $button_mode ); ?>] {
				--fold-primary-btn-bg: <?php echo esc_html( $button['bg'] ); ?>;
				--fold-primary-btn-color: <?php echo esc_html( $button['text'] ); ?>;
				--fold-primary-btn-hover-bg: <?php echo esc_html( $button['hover'] ); ?>;
				--fold-primary-btn-active-bg: <?php echo esc_html( $button['active'] ); ?>;
			}
				<?php
				if ( $accessible ) {
					// Filled states of outline buttons use the accessible button colors.
					?>
			[data-bs-theme=<?php echo esc_html( $button_mode ); ?>] .btn-outline-primary {
				--bs-btn-hover-color: <?php echo esc_html( $button['text'] ); ?> !important;
				--bs-btn-hover-bg: <?php echo esc_html( $button['bg'] ); ?> !important;
				--bs-btn-hover-border-color: <?php echo esc_html( $button['bg'] ); ?> !important;
				--bs-btn-active-color: <?php echo esc_html( $button['text'] ); ?> !important;
				--bs-btn-active-bg: <?php echo esc_html( $button['bg'] ); ?> !important;
				--bs-btn-active-border-color: <?php echo esc_html( $button['bg'] ); ?> !important;
			}
					<?php
				}
			}
			?>
			[data-bs-theme=light] .pagination {
				<?php if ( $accessible ) : ?>
				--bs-pagination-active-color: <?php echo esc_html( $buttons['light']['text'] ); ?> !important;
				--bs-pagination-active-border-color: <?php echo esc_html( $buttons['light']['bg'] ); ?> !important;
				--bs-pagination-active-bg: <?php echo esc_html( $buttons['light']['bg'] ); ?> !important;
				<?php else : ?>
				--bs-pagination-active-border-color: var(--fold-light-primary-hex) !important;
				--bs-pagination-active-bg: var(--fold-light-primary-hex) !important;
				<?php endif; ?>
			}
			[data-bs-theme=dark] .pagination {
				<?php if ( $accessible ) : ?>
				--bs-pagination-active-color: <?php echo esc_html( $buttons['dark']['text'] ); ?> !important;
				--bs-pagination-active-border-color: <?php echo esc_html( $buttons['dark']['bg'] ); ?> !important;
				--bs-pagination-active-bg: <?php echo esc_html( $buttons['dark']['bg'] ); ?> !important;
				<?php else : ?>
				--bs-pagination-active-border-color: var(--fold-dark-primary-hex) !important;
				--bs-pagination-active-bg: var(--fold-dark-primary-hex) !important;
				<?php endif; ?>
			}
			[data-bs-theme=light] .form-control:focus {
				border-color: var(--fold-light-primary-hex) !important;
			}
			[data-bs-theme=dark] .form-control:focus {
				border-color: var(--fold-dark-primary-hex) !important;
			}
			<?php
			if ( '' !== $menu_link_hex && strtolower( $menu_link_hex ) !== strtolower( $light_text_hex ) ) {
				// Links on the light menu bars (#f8f9fa) reach WCAG AA 4.5:1 (ADR-0023, ADR-0125).
				?>
			[data-bs-theme=light] #top-menu,
			[data-bs-theme=light] #no-header-top-menu,
			[data-bs-theme=light] #header-menu {
				--bs-link-color: <?php echo esc_html( $menu_link_hex ); ?>;
				--bs-link-color-rgb: <?php echo esc_html( implode( ', ', Color::rgb( $menu_link_hex ) ) ); ?>;
			}
				<?php
			}
			?>

			body.custom-background {
				<?php echo trim( $style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS values are allowlisted and the background URL is sanitized and JSON-encoded. ?>
				-webkit-background-size: cover !important;
				-moz-background-size: cover !important;
				-o-background-size: cover !important;
				background-size: cover !important;
			}
			#HeaderCarousel .carousel-caption h1,
			#HeaderCarousel .carousel-caption .page-title,
			#HeaderCarousel .carousel-caption h4,
			#HeaderCarousel .carousel-caption h4 a,
			#HeaderCarousel .carousel-caption h5,
			#HeaderCarousel .carousel-caption .carousel-caption-title,
			#HeaderCarousel .carousel-caption .carousel-caption-title a,
			#HeaderCarousel .carousel-caption .carousel-caption-subtitle,
			#HeaderCarousel .carousel-caption p,
			#top-menu.in-top ul.navbar-nav>li>a,
			#top-menu.in-top #second-header-bar>li>a,
			#top-menu.in-top .navbar-brand,
			#top-menu.in-top .navbar-toggler,
			#top-menu.in-top #second-header-bar > a,
			#top-menu.in-top #second-header-bar > button {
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
		$link = str_replace( 'class="', 'class="btn btn-outline-primary ', $link );
		return $link;
	}

	/**
	 * Returns false to disable the public walker.
	 *
	 * @return boolean Return
	 */
	public function jc_disable_public_walker(): bool {
		return false;
	}

	/**
	 * Prints the header caption title. Kept for backward compatibility; the implementation is
	 * `Template_Tags::print_title()`.
	 *
	 * @deprecated 5.68.0 Use \Fold\Template_Tags::print_title().
	 * @return void
	 */
	public static function print_title(): void {
		Template_Tags::print_title();
	}

	/**
	 * Post format and sticky icons. Kept for backward compatibility; the implementation is
	 * `Template_Tags::get_post_icon()`.
	 *
	 * @deprecated 5.68.0 Use \Fold\Template_Tags::get_post_icon().
	 * @return string
	 */
	public static function get_post_icon(): string {
		return Template_Tags::get_post_icon();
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
	 * Generates paginated navigation links for comments.
	 *
	 * @param array<mixed> $args Is used to display pagination links for comments in WordPress.
	 * @return void Return
	 */
	public static function comments_pagination( $args = array() ): void {
		$navigation   = '';
		$args['echo'] = false;
		$links        = paginate_comments_links( $args );
		if ( isset( $links ) && is_string( $links ) ) {
			$navigation = _navigation_markup( $links, 'comments-pagination', '' );
		}

		$navigation = str_replace( "ul class='page-numbers", "ul class='pagination justify-content-center", $navigation );
		$navigation = str_replace( '<li>', '<li class="page-item">', $navigation );
		$navigation = str_replace( 'page-numbers', 'page-link', $navigation );
		$navigation = str_replace( ' current', ' active', $navigation );
		echo wp_kses_post( $navigation );
	}

	/**
	 * Generates pagination links for WordPress posts with custom styling adjustments.
	 *
	 * @param array<mixed> $args Used to customize the pagination output.
	 * @return void Return
	 */
	public static function posts_pagination( $args = array() ): void {
		$navigation = '';

		// Don't print empty markup if there's only one page.
		if ( ! isset( $GLOBALS['wp_query'] ) || ! is_object( $GLOBALS['wp_query'] ) ) {
			return;
		}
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
			if ( isset( $args['type'] ) && 'array' === $args['type'] ) {
				$args['type'] = 'plain';
			}

			// Set up paginated links.
			$links = paginate_links( $args );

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
	 * @return boolean Return
	 */
	public static function edit_link(): bool {
		edit_post_link(
			sprintf(
				/* translators: %s: Name of current post */
				'<i class="fas fa-pencil fa-lg" title="%s" aria-hidden="true"></i>',
				esc_attr( __( 'Edit ', 'fold' ) . get_the_title() )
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
		$wpp_settings   = $GLOBALS['wpp_settings'] ?? array();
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
