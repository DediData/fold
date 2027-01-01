<?php
/**
 * Theme Assets Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Theme_Assets
 */
final class Theme_Assets {

	/**
	 * Add Preconnect Links
	 *
	 * @return void Return
	 */
	public function add_preconnect_links(): void {
		$current_locale = get_locale();

		if ( 'fa_IR' !== $current_locale && 'fa_AF' !== $current_locale ) {
			// Only when the Google font is still enqueued (a child theme or plugin may remove it).
			if ( wp_style_is( 'fold-google-fonts', 'enqueued' ) ) {
				echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
				echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
			}
		} else {
			// The Persian and Latin subsets are needed on every Persian page; start them
			// with the stylesheets instead of after them (R15).
			$font_dir = get_template_directory_uri() . '/assets/fonts/';
			foreach ( array( 'vazirmatn-persian.woff2', 'vazirmatn-latin.woff2' ) as $font_file ) {
				echo '<link rel="preload" href="' . esc_url( $font_dir . $font_file ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
			}
		}

		if ( get_option( 'show_avatars' ) ) {
			echo '<link rel="preconnect" href="https://secure.gravatar.com/" crossorigin>' . "\n";
		}
	}

	/**
	 * Prints the early head scripts (wp_head, priority 0): the `fold-js` class on <html> and, when
	 * visitors may switch light/dark, the stored color mode before the first paint.
	 *
	 * @return void
	 */
	public function print_head_scripts(): void {
		?>
	<script>document.documentElement.classList.add( 'fold-js' );</script>
		<?php
		$mode = get_theme_mod( 'bootstrap_theme', 'light' );
		if ( 'light' !== $mode && 'dark' !== $mode ) {
			return;
		}
		?>
	<script>
		(function () {
			var root = document.documentElement;
			var theme = root.getAttribute( 'data-fold-default-theme' );
			var themeStorageKey = root.getAttribute( 'data-fold-theme-storage-key' ) || 'theme';
			try {
				var storedTheme = window.localStorage.getItem( themeStorageKey );
				if ( storedTheme === 'light' || storedTheme === 'dark' ) {
					theme = storedTheme;
				}
			} catch ( error ) {
				// Use the server-rendered theme when browser storage is unavailable.
			}
			if ( theme === 'light' || theme === 'dark' ) {
				root.setAttribute( 'data-bs-theme', theme );
			}
		}());
	</script>
		<?php
	}

	/**
	 * Enqueues various scripts and styles
	 *
	 * @return void Return
	 */
	public function enqueue_all(): void {

		$parent_theme_version = wp_get_theme( get_template() )->get( 'Version' );
		$parent_theme_version = is_string( $parent_theme_version ) ? $parent_theme_version : '';
		$active_theme_version = wp_get_theme()->get( 'Version' );
		$active_theme_version = is_string( $active_theme_version ) ? $active_theme_version : '';

		// Fold UI: first-party replacement for the Bootstrap JavaScript bundle (ADR-0010), in footer.
		wp_enqueue_script(
			'fold-ui',
			Asset_Path::template_uri( '/assets/js/fold-ui.js' ),
			array(),
			$parent_theme_version,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		// Fold UI styles: first-party replacement for Bootstrap CSS (ADR-0011), LTR or RTL.
		wp_enqueue_style(
			'fold-ui',
			Asset_Path::template_uri( is_rtl() ? '/assets/css/fold-ui-rtl.css' : '/assets/css/fold-ui.css' ),
			array(),
			$parent_theme_version,
			'all'
		);

		// Icons (ADR-0083): the theme's own icons are built-in SVG (fold-icons.css, small, render-blocking so
		// they paint with the page); the full Font Awesome is added without blocking rendering by a tiny loader,
		// when the page uses other Font Awesome icons (auto), always or never. Nothing when the official
		// Font Awesome plugin is active.
		$active_plugins         = (array) get_option( 'active_plugins', array() );
		$network_active_plugins = is_multisite() ? (array) get_site_option( 'active_sitewide_plugins', array() ) : array();

		if (
			! in_array( 'font-awesome/index.php', $active_plugins, true ) &&
			! isset( $network_active_plugins['font-awesome/index.php'] )
		) {
			wp_enqueue_style( 'fold-icons', Asset_Path::template_uri( '/assets/css/fold-icons.css' ), array(), $parent_theme_version, 'all' );
		}

		// Load the parent stylesheet before the child stylesheet when a child theme is active.
		$theme_style_dependencies = array();
		if ( is_child_theme() ) {
			$parent_style_dependencies = array( 'fold-ui' );
			$parent_style_path         = Asset_Path::min( '/style.css' );
			wp_enqueue_style(
				'fold-parent-style',
				get_template_directory_uri() . $parent_style_path,
				$parent_style_dependencies,
				$parent_theme_version,
				'all'
			);
			if ( is_rtl() ) {
				wp_style_add_data( 'fold-parent-style', 'rtl', 'replace' );
				if ( Asset_Path::is_min( $parent_style_path ) ) {
					// Make WordPress swap style.min.css for style-rtl.min.css.
					wp_style_add_data( 'fold-parent-style', 'suffix', '.min' );
				}
			}
			$theme_style_dependencies[] = 'fold-parent-style';
		}

		// The active stylesheet contains child-theme customizations when applicable.
		// Without a child theme the active stylesheet is the parent's, so use its minified build.
		$theme_style_path = is_child_theme() ? '' : Asset_Path::min( '/style.css' );
		$theme_style_uri  = is_child_theme() ? get_stylesheet_uri() : get_template_directory_uri() . $theme_style_path;
		wp_enqueue_style( 'fold-style', $theme_style_uri, $theme_style_dependencies, $active_theme_version, 'all' );
		if ( is_rtl() && file_exists( get_stylesheet_directory() . '/style-rtl.css' ) ) {
			wp_style_add_data( 'fold-style', 'rtl', 'replace' );
			if ( Asset_Path::is_min( $theme_style_path ) ) {
				// Make WordPress swap style.min.css for style-rtl.min.css.
				wp_style_add_data( 'fold-style', 'suffix', '.min' );
			}
		}

		// Cross-document view transitions (ADR-0046): a short cross-fade between pages in supported
		// browsers; pure CSS, ignored elsewhere and skipped for visitors who prefer reduced motion.
		if ( rest_sanitize_boolean( get_theme_mod( 'fold_page_transitions', true ) ) ) {
			wp_add_inline_style( 'fold-style', '@media (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}::view-transition-old(root),::view-transition-new(root){animation-duration:.2s}}' );
		}

		// Additive, opt-in design-system tokens and utilities; Bootstrap remains unchanged.
		wp_enqueue_style(
			'fold-design-system',
			Asset_Path::template_uri( '/assets/css/fold-design-system.css' ),
			array( 'fold-style' ),
			$parent_theme_version,
			'all'
		);
		Asset_Path::inline_small_style( 'fold-design-system', '/assets/css/fold-design-system.css' );

		// Listing cards (ADR-0126): blog, archives and search results only, inlined when small; one file for LTR
		// and RTL (logical properties). WooCommerce shop pages keep their own cards.
		if ( Template_Tags::is_card_listing() ) {
			wp_enqueue_style( 'fold-listing', Asset_Path::template_uri( '/assets/css/fold-listing.css' ), array( 'fold-design-system' ), $parent_theme_version, 'all' );
			Asset_Path::inline_small_style( 'fold-listing', '/assets/css/fold-listing.css' );
		}

		// dedidata js load in footer.
		wp_enqueue_script(
			'fold-script',
			Asset_Path::template_uri( '/assets/js/dedidata.js' ),
			array( 'fold-ui' ),
			$parent_theme_version,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		if ( wp_style_is( 'fold-icons', 'enqueued' ) ) {
			$this->enqueue_font_awesome_loader( $parent_theme_version );
		}

		// Fold Lightbox is downloaded by dedidata.js on the first lightbox click (ADR-0001, ADR-0007).
		wp_add_inline_script(
			'fold-script',
			'window.foldLightboxConfig = ' . wp_json_encode( $this->get_lightbox_config( $parent_theme_version ) ) . ';',
			'before'
		);

		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}

		$this->enqueue_fonts();

		// WooCommerce 7.8+ only enqueues cart fragments when its cart widget is rendered.
		// The theme's cart badge loads them only for visitors with a cart (ADR-0047).
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_cart_fragments' ), 20, 0 );

		// WordPress added the script loading strategy argument in version 6.3.
		// Keep defer behavior on the theme's declared minimum WordPress version.
		global $wp_version;
		if ( isset( $wp_version ) && version_compare( $wp_version, '6.3', '<' ) ) {
			add_filter( 'script_loader_tag', array( $this, 'add_defer_attribute' ), 10, 3 );
		}
	}

	/**
	 * The Font Awesome loading mode (ADR-0083): the `font_awesome` theme mod; sites that turned the old
	 * "Load Font Awesome" checkbox off (ADR-0013) keep "never".
	 *
	 * @return string 'auto', 'always' or 'never'.
	 */
	public static function font_awesome_mode(): string {
		$mode = get_theme_mod( 'font_awesome', '' );
		if ( in_array( $mode, array( 'auto', 'always', 'never' ), true ) ) {
			return $mode;
		}
		return rest_sanitize_boolean( get_theme_mod( 'load_font_awesome', true ) ) ? 'auto' : 'never';
	}

	/**
	 * Adds the full Font Awesome stylesheet without blocking rendering (ADR-0083): `dedidata.js` (deferred)
	 * adds it in "auto" mode only when the page (including inert tab templates) has a Font Awesome icon the
	 * theme does not draw itself (the theme's icon names come from `--fold-icons` in fold-icons.css), and in
	 * "always" mode on every page. Theme icons never use the webfont, so the font files are only
	 * downloaded for other icons (`font-display: swap`).
	 *
	 * @param string $version Theme version for cache busting.
	 * @return void
	 */
	private function enqueue_font_awesome_loader( string $version ): void {
		$mode = self::font_awesome_mode();
		if ( 'never' === $mode ) {
			return;
		}
		// Elements waiting for the stylesheet keep the icon's box, so nothing moves when it arrives.
		wp_add_inline_style( 'fold-icons', ':is(.far,.fab,.fa-regular,.fa-brands,.fa-classic)[class*="fa-"]{display:inline-block;line-height:1;text-align:center;width:var(--fa-width,1.25em)}' );
		// dedidata.js (deferred) reads this and adds the stylesheet.
		wp_add_inline_script(
			'fold-script',
			'window.foldFontAwesome = ' . wp_json_encode(
				array(
					'url'  => add_query_arg( 'ver', rawurlencode( $version ), get_template_directory_uri() . '/assets/font-awesome/css/all.min.css' ),
					'mode' => $mode,
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Returns the on-demand Fold Lightbox asset URLs and translated labels.
	 *
	 * @param string $version Parent theme version used for cache busting.
	 * @return array<string, mixed>
	 */
	private function get_lightbox_config( string $version ): array {
		return array(
			'script' => add_query_arg( 'ver', rawurlencode( $version ), Asset_Path::template_uri( '/assets/js/fold-lightbox.js' ) ),
			'style'  => add_query_arg( 'ver', rawurlencode( $version ), Asset_Path::template_uri( '/assets/css/fold-lightbox.css' ) ),
			'labels' => array(
				'dialog'   => __( 'Image viewer', 'fold' ),
				'previous' => __( 'Previous image', 'fold' ),
				'next'     => __( 'Next image', 'fold' ),
				'close'    => __( 'Close image viewer', 'fold' ),
				'cancel'   => __( 'Cancel loading image', 'fold' ),
				/* translators: Keep %1 (current image number) and %2 (total images) unchanged. */
				'album'    => __( 'Image %1 of %2', 'fold' ),
			),
		);
	}

	/**
	 * Keeps the theme's header cart badge current (ADR-0047).
	 *
	 * WooCommerce's cart fragments script costs every new visitor a second, uncached WordPress request
	 * (`?wc-ajax=get_refreshed_fragments`) and loads jQuery. It is only needed when the visitor has a cart,
	 * which WooCommerce marks with the `woocommerce_items_in_cart` cookie. Without that cookie the badge is
	 * printed correctly by the server and a small first-party script corrects it when it can go stale
	 * (WooCommerce Blocks add/remove, a cached page reaching a visitor with a cart).
	 *
	 * @return void
	 */
	public function enqueue_cart_fragments(): void {
		if (
			! function_exists( 'WC' ) ||
			'yes' !== get_theme_mod( 'display_cart_icon', 'yes' ) ||
			! wp_script_is( 'wc-cart-fragments', 'registered' )
		) {
			return;
		}

		$has_cart = isset( $_COOKIE['woocommerce_items_in_cart'] ); // Presence check only.

		/**
		 * Filters whether WooCommerce's cart fragments script is loaded for the header cart badge.
		 *
		 * @param bool $has_cart True when the visitor's request carries WooCommerce's cart cookie.
		 */
		if ( apply_filters( 'fold_load_cart_fragments', $has_cart ) ) {
			wp_enqueue_script( 'wc-cart-fragments' );
			return;
		}

		if ( ! class_exists( 'WC_AJAX' ) ) {
			return;
		}
		$version = wp_get_theme( get_template() )->get( 'Version' );
		wp_enqueue_script(
			'fold-cart-count',
			Asset_Path::template_uri( '/assets/js/fold-cart-count.js' ),
			array(),
			is_string( $version ) ? $version : '',
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_add_inline_script(
			'fold-cart-count',
			'window.foldCartCount = ' . wp_json_encode( array( 'url' => \WC_AJAX::get_endpoint( 'get_refreshed_fragments' ) ) ) . ';',
			'before'
		);
	}

	/**
	 * Adds defer to theme scripts on WordPress versions before native strategy support.
	 *
	 * @param string $tag    Script HTML tag.
	 * @param string $handle Registered script handle.
	 * @param string $src    Script source URL.
	 * @return string
	 */
	public function add_defer_attribute( string $tag, string $handle, string $src ): string {
		if (
			! in_array( $handle, array( 'fold-ui', 'fold-script', 'fold-pwa-install', 'fold-theme-customizer' ), true ) ||
			false !== stripos( $tag, ' defer' ) ||
			false !== stripos( $tag, ' async' )
		) {
			return $tag;
		}

		return preg_replace( '/^<script\b/i', '<script defer', $tag, 1 );
	}

	/**
	 * Enqueues fonts and styles
	 *
	 * @return void Return
	 */
	public function enqueue_fonts(): void {
		$current_locale            = get_locale();
		$current_locale_2l         = substr( $current_locale, 0, 2 );
		$current_locale_normalized = strtolower( str_replace( '_', '-', $current_locale ) );
		$parent_theme_version      = wp_get_theme( get_template() )->get( 'Version' );
		$parent_theme_version      = is_string( $parent_theme_version ) ? $parent_theme_version : '';

		if ( 'fa_IR' === $current_locale || 'fa_AF' === $current_locale ) {
			// Persian RTL.
			// Persian (Afghanistan) RTL.
			wp_enqueue_style( 'fold-persian-fonts', Asset_Path::template_uri( '/assets/fonts/persian-fonts.css' ), array(), $parent_theme_version, 'all' );
			Asset_Path::inline_small_style( 'fold-persian-fonts', '/assets/fonts/persian-fonts.css' );
			$locale_font = 'vazirmatn';
		} elseif ( 'ar' === $current_locale_2l || 'azb' === $current_locale || 'ckb' === $current_locale || 'ps' === $current_locale_2l || 'haz' === $current_locale || 'ur' === $current_locale_2l || 'ary' === $current_locale || 'skr' === $current_locale ) {
			// Arabic RTL.
			// South Azerbaijani RTL.
			// Kurdish (Sorani) RTL.
			// Pashto RTL.
			// Hazaragi RTL.
			// Urdu RTL.
			// Moroccan Arabic RTL.
			// Saraiki RTL.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Cairo&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = 'Cairo';
		} elseif ( 'bn_BD' === $current_locale || 'bn_IN' === $current_locale ) {
			// Bengali (Bangladesh).
			// Bengali (India).
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Hind+Siliguri&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Hind Siliguri"';
		} elseif ( 'bo' === $current_locale_2l || 'dzo' === $current_locale ) {
			// Tibetan.
			// Dzongkha.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Jomolhari&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = 'Jomolhari';
		} elseif ( 'gu' === $current_locale_2l ) {
			// Gujarati.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Hind+Vadodara&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Hind Vadodara"';
		} elseif ( 'he_IL' === $current_locale ) {
			// Hebrew RTL.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Rubik&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = 'Rubik';
		} elseif ( 'hi_IN' === $current_locale || 'mr' === $current_locale_2l || 'ne_NP' === $current_locale ) {
			// Hindi.
			// Marathi.
			// Nepali.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Poppins&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = 'Poppins';
		} elseif ( 'pa' === $current_locale_2l ) {
			// Panjabi India.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Mukta+Mahee&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Mukta Mahee"';
		} elseif ( 'ja' === $current_locale_2l ) {
			// Japanese.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Noto+Sans+JP&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Noto Sans JP"';
		} elseif ( 'km' === $current_locale_2l ) {
			// Cambodian.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Hanuman&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = 'Hanuman';
		} elseif ( 'kn' === $current_locale_2l ) {
			// Kannada.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Baloo+Tamma&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Baloo Tamma"';
		} elseif ( 'ko' === $current_locale_2l ) {
			// Korean.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Noto+Sans+KR&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Noto Sans KR"';
		} elseif ( 'ml' === $current_locale_2l ) {
			// Malayalam.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Baloo+Chettan&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Baloo Chettan"';
		} elseif ( 'my' === $current_locale_2l ) {
			// Burmese.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Padauk&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = 'Padauk';
		} elseif ( 'or' === $current_locale_2l ) {
			// Indo-European Oriya.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Baloo+Bhaina&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Baloo Bhaina"';
		} elseif ( 'si' === $current_locale_2l ) {
			// Sinhalese.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Abhaya+Libre&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Abhaya Libre"';
		} elseif ( 'ta' === $current_locale_2l ) {
			// Tamil.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Catamaran&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = 'Catamaran';
		} elseif ( 'te' === $current_locale_2l ) {
			// Telugu.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Hind+Guntur&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Hind Guntur"';
		} elseif ( 'th' === $current_locale_2l ) {
			// Thai.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Kanit&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = 'Kanit';
		} elseif ( 'zh-hk' === $current_locale_normalized || 'zh-mo' === $current_locale_normalized ) {
			// Chinese (Hong Kong and Macao).
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Noto+Sans+HK&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Noto Sans HK"';
		} elseif ( 'zh-hans' === $current_locale_normalized || 'zh-cn' === $current_locale_normalized || 'zh-sg' === $current_locale_normalized ) {
			// Chinese (Simplified).
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Noto+Sans+SC&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Noto Sans SC"';
		} elseif ( 'zh-hant' === $current_locale_normalized || 'zh-tw' === $current_locale_normalized ) {
			// Chinese (Traditional).
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Noto+Sans+TC&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = '"Noto Sans TC"';
		} else {
			// Default English & Others.
			wp_enqueue_style( 'fold-google-fonts', 'https://fonts.googleapis.com/css?family=Roboto:300&display=swap', array(), $parent_theme_version, 'all' );
			$locale_font = 'Roboto';
		}//end if

		/**
		 * Filters the font family list of body text or headings (ADR-0027).
		 * Only letters, digits, spaces, commas, hyphens and quotes are kept.
		 *
		 * @param string $font    Font family list. Default the locale font.
		 * @param string $context 'body' or 'headings'.
		 */
		$body_font    = self::clean_font_family( apply_filters( 'fold_font_family', $locale_font, 'body' ), $locale_font );
		$heading_font = self::clean_font_family( apply_filters( 'fold_font_family', $locale_font, 'headings' ), $locale_font );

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
			blockquote small,

			#wpadminbar,
			#wpadminbar *,
			.rtl #wpadminbar *,
			#wpadminbar>#wp-toolbar>#wp-admin-bar-top-secondary>#wp-admin-bar-search #adminbarsearch input.adminbar-input,
			.no-font-face #wpadminbar #wp-admin-bar-menu-toggle span.ab-icon:before {
				font-family: ' . $body_font . ', Tahoma, Arial, Helvetica, sans-serif;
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
				font-family: ' . $body_font . ', Tahoma, Arial, Helvetica, sans-serif !important;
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
				font-family: ' . $heading_font . ', Arial, sans-serif !important;
				font-weight: bold;
			}
		';
		wp_add_inline_style( 'fold-style', $custom_style );
	}

	/**
	 * Keeps a filtered font family list safe for CSS.
	 *
	 * @param mixed  $font     Filtered value.
	 * @param string $fallback Value used when the filtered one is empty or invalid.
	 * @return string
	 */
	private static function clean_font_family( $font, string $fallback ): string {
		if ( ! is_string( $font ) ) {
			return $fallback;
		}
		$font = preg_replace( '/[^A-Za-z0-9 ,"\'-]/', '', $font );
		$font = is_string( $font ) ? trim( $font, ' ,' ) : '';
		return '' === $font ? $fallback : $font;
	}
}
