=== Fold ===
Contributors: DediData (Farhad Sakhaei)
Requires at least: WordPress 5.2.0
Tested up to: WordPress 6.8.2
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html
Tags: blog, e-commerce, news, grid-layout, one-column, two-columns, three-columns, four-columns, left-sidebar, accessibility-ready, custom-background, flexible-header, custom-colors, custom-header, custom-menu, custom-logo, editor-style, featured-image-header, featured-images, full-width-template, footer-widgets, post-formats, rtl-language-support, sticky-post, style-variations, translation-ready, theme-options, threaded-comments

== Description ==

Fold is a lightning-fast, highly customizable WordPress theme for any website, such as a Business, Blog, Portfolio, eShop, WooCommerce store, News site, or one-page website. It features clean, optimized code, SEO-friendly structure, responsive design for mobile and tablets, and is PWA-ready, allowing users to install the site as an app on desktop or mobile. Enjoy built-in sliders and mega menus, day/night mode, custom colors, RTL support, popup login and search, and full customization for logos, backgrounds, colors, and automatic language-based fonts. Fold makes building your dream website effortless and stylish.

For more information about Fold please go to https://dedidata.com/fold.

== Installation ==

1. In your admin panel, go to Appearance -> Themes and click the 'Add New' button.
2. Type in Fold in the search form and press the 'Enter' key on your keyboard.
3. Click on the 'Activate' button to use your new theme right away.
4. Go to https://dedidata.com/fold for a guide on how to customize this theme.
5. Navigate to Appearance > Customize in your admin panel and customize to taste.

== Development ==

For development, clone the theme repository and run `composer install` in the theme root. This installs the development dependencies declared in `composer.json` (PHPUnit, with `minimum-stability` set to `stable`) and generates `vendor/autoload.php`. The coding-standards packages PHP_CodeSniffer (`squizlabs/php_codesniffer`), WordPress Coding Standards (`wp-coding-standards/wpcs`) and the PHP_CodeSniffer Composer installer plugin are declared in the `suggest` section of `composer.json` so that `composer install` from the committed `composer.lock` keeps working; install them once with `composer require --dev squizlabs/php_codesniffer wp-coding-standards/wpcs dealerdirect/phpcodesniffer-composer-installer` to run the check locally. All PHP files in the theme follow the WordPress Coding Standards; the ruleset in `phpcs.xml.dist` applies the standard named `WordPress` to every PHP file except the third-party `vendor/` directory and sets the `fold` text domain. Run `vendor/bin/phpcs` (or `composer phpcs`, equivalent to `phpcs --standard=WordPress .`) in the theme root before committing: it must report 0 errors. The same check also runs in the PHPUnit test suite (`tests/CodingStandardsTest.php`) whenever PHP_CodeSniffer is installed. The `composer.json` autoload section maps the `DediData\` namespace to `includes/DediData/` and the `Fold\` namespace to `includes/Fold/` using PSR-4 autoloading. The classes in `includes/DediData/` and `includes/Fold/` follow PSR-4 naming, so each file name matches its class name (for example `DediData\Singleton` in `Singleton.php`, `DediData\Theme_Autoloader` in `Theme_Autoloader.php`, `Fold\Fold` in `Fold.php` and `Fold\Walker_Bootstrap_Nav` in `Walker_Bootstrap_Nav.php`). Run `php tests/composer-autoload-check.php` after installing dependencies to verify the autoload configuration. `functions.php` is a minimal bootstrap only: it registers the autoloader and boots the singleton services `Fold\Theme_Service` (theme setup, widgets, enqueues and filters) and `Fold\Customizer_Service` (Customizer registration, live preview and sanitizers) in `includes/Fold/Theme_Service.php` and `includes/Fold/Customizer_Service.php`, which register their own hooks; the former `Fold\Fold` and `Fold\Customizer` classes remain available for backward compatibility, and `Fold\PWA` and the walker classes are unchanged. Template files (`header.php`, `footer.php` and the template parts) reference the services by fully qualified class names, for example `\Fold\Theme_Service::get_bootstrap_theme_attribute()` in `header.php`, `\Fold\Theme_Service::show_theme_toggle()` in `footer.php`, `\Fold\Theme_Service::get_menu_mode()` in the nav template parts and `\Fold\Theme_Service::get_login_link_text()` in the login template parts and `\Fold\Theme_Service::get_meta_description()` in `header.php` for the `<meta name="description">` tag, instead of reading the `bootstrap_theme`, `menu_mode` or `login_link_text` theme mods themselves. The PHPUnit suite (`composer test`, configured in `phpunit.xml` with the `tests/bootstrap.php` bootstrap) runs without a WordPress install: the bootstrap defines minimal stubs for the WordPress functions and classes the theme calls, and the tests in `tests/SingletonAutoloaderTest.php`, `tests/FoldThemeTest.php`, `tests/CustomizerTest.php`, `tests/PWATest.php`, `tests/SitemapTest.php`, `tests/WalkersTest.php`, `tests/SEO_AuditTest.php`, `tests/MetaDescriptionTest.php`, `tests/CanonicalLinkTest.php`, `tests/HreflangLinkTest.php`, `tests/OpenGraphTwitterCardTest.php`, `tests/ArticleStructuredDataTest.php`, `tests/DocumentTitleTest.php`, `tests/HeadingHierarchyTest.php`, `tests/ImageAltTextTest.php` and `tests/PublicApiTest.php` cover the public methods of the `DediData` and `Fold` core classes (the singleton and autoloader, the theme and Customizer services, the PWA endpoints and install toast, the nav/comment walkers and the SEO audit helper); `tests/PublicApiTest.php` inventories every declared public method so new methods must be tested when they are added. The `DediData\SEO_Audit` helper (`includes/DediData/SEO_Audit.php`) collects missing meta tags, canonical-link problems, duplicate headings and images without alt attributes: `DediData\SEO_Audit::run()` returns the issues for the current admin context (the queried post, or the site title, tagline and home URL when there is no queried post) and `DediData\SEO_Audit::audit_html()` audits given markup; findings are listed on the Tools > Fold SEO Audit page (registered in `functions.php`) or written to the debug log with `DediData\SEO_Audit::log_issues()`. `header.php` prints a `<meta name="description">` tag inside `<head>` on every public page: `\Fold\Theme_Service::get_meta_description()` returns the queried post's excerpt when the page has one, otherwise the site description from the `blogdescription` option (`get_bloginfo('description')`), stripped to plain text and truncated to at most 160 characters; it is covered by `tests/MetaDescriptionTest.php`. `header.php` also prints exactly one `<title>` tag inside `<head>`, built from `wp_title( '-', false, 'right' )` and formatted by `\Fold\Theme_Service::get_document_title()` (the same formatting is registered on the `wp_title` filter as `\Fold\Theme_Service::filter_wp_title()`): the unique page title is followed by the site name, separated by a dash, duplicated site names and unnecessary archive prefixes such as `Category:` are removed, and the site name appears exactly once (alone on the home/front page, with no tagline or trailing separator); `title-tag` theme support is intentionally not declared, otherwise WordPress would print a second title tag; it is covered by `tests/DocumentTitleTest.php`. The canonical link is printed on `wp_head` by `Fold\Theme_Service` (which removes core's `rel_canonical` callback so exactly one tag is output, per the minimal-bootstrap design of `functions.php`): `\Fold\Theme_Service::print_canonical_link()` prints a single `<link rel="canonical" href="...">` tag for singular posts and pages, archives and home, and `\Fold\Theme_Service::get_canonical_url()` uses `wp_get_canonical_url()` when available, falling back to the queried permalink or term link, the home or posts-page URL, or the current request URL, normalized to remove the query string and duplicated slashes; it is covered by `tests/CanonicalLinkTest.php`. `header.php` also prints hreflang alternate links (`<link rel="alternate" hreflang="..." href="...">`) by looping over `\Fold\Theme_Service::get_hreflang_links()`: by default the current page is its own alternate, derived from the site locale (Persian locales such as `fa_IR` and `fa_AF` use the generic `fa` tag, so a Persian home page prints `<link rel="alternate" hreflang="fa" href="https://example.com/">` with the site's own URL) and pointing at the canonical URL; additional locales for future translations can be supplied as a hreflang => URL map to that method or through the `fold_hreflang_links` filter, and invalid tags or non-absolute URLs are skipped; it is covered by `tests/HreflangLinkTest.php`. `header.php` also prints Open Graph tags (`og:title`, `og:type`, `og:url`, `og:description` and `og:image`) and Twitter Card tags (`twitter:card`, `twitter:title`, `twitter:description` and `twitter:image`) on every public page: `\Fold\Theme_Service::get_open_graph_title()` uses the singular post or page title (the site name or archive title otherwise), `get_open_graph_type()` returns `article` for posts and `website` otherwise, `get_open_graph_url()` uses the canonical URL, `get_open_graph_image_url()` uses the featured image, otherwise the custom header image, otherwise the bundled `assets/images/default.webp`, and `get_twitter_card_type()` returns `summary_large_image` when a social image exists; it is covered by `tests/OpenGraphTwitterCardTest.php`. Schema.org Article JSON-LD structured data is printed inline in the `<head>` on single posts on `wp_head` by `Fold\Theme_Service`: `\Fold\Theme_Service::print_article_structured_data()` prints a single `<script type="application/ld+json">` tag built by `\Fold\Theme_Service::get_article_structured_data()`, carrying the post title as `headline`, the excerpt as `description`, the author as a Person, `datePublished` (and `dateModified` when available), the featured image as `image`, and the post URL as `url`/`mainEntityOfPage`; fields that cannot be resolved are omitted instead of printed empty, and nothing is printed outside single-post views; it is covered by `tests/ArticleStructuredDataTest.php`. Image alt text: `\Fold\Theme_Service::get_image_alt_text()` returns the first non-empty candidate (typically the custom attachment alt text, then the post, attachment, category or site title) or a contextual default description (for example a header slide number, the site name or the category), so every image in `template-parts/part/entry-featured.php` and `template-parts/part/header-carousel.php`, every image rendered through the `wp_get_attachment_image_attributes` filter and the comment avatars from `Fold\Walker_Bootstrap_Comment` have a non-empty alt attribute that is specific to that image; it is covered by `tests/ImageAltTextTest.php`. The PWA endpoint tests that must pass an `exit()`-ing endpoint run `tests/pwa-endpoint-fixture.php` in a subprocess. The sitemap service (`\Fold\Sitemap` in `includes/Fold/Sitemap.php`, booted from `functions.php` and by `Fold\Theme_Service`) serves `/sitemap.xml` at the site root with HTTP 200 and an `application/xml` body on `wp_loaded`: every published post and page is listed with its `post_modified_gmt` last modification date (falling back to `post_modified`, omitted when no valid date resolves) and every category term is listed, and the document is cached in the `fold_sitemap_xml` transient and regenerated on `wp_insert_post` (revisions and autosaves skipped); it is covered by `tests/SitemapTest.php`, whose endpoint tests run `tests/sitemap-endpoint-fixture.php` in a subprocess. The commit from two days ago, identified on 2026-12-14 with `git log --since='2 days ago'`, is recorded in `two-days-ago-commit.txt`: the oldest commit in the two-day window is `d00e7082f438066b8a654876e3226e04b3e24afb`, with its parent `deba5454989142f966ca05b17f03bc16e41a2621` (the upstream tip when the repository was cloned on 2026-12-12) and HEAD at identification (`5b018ede90a135fe629824fa7b2bd3e63000dfd5`) recorded alongside it for later use; it is covered by `tests/TwoDaysAgoCommitTest.php`.

== Copyright ==

Fold WordPress Theme, Copyright 2025 DediData.com

Fold is distributed under the terms of the GNU GPL

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

Images and image assets shown within screenshot.png are taken by me (Farhad Sakhaei) and are under CC0 licence.

Fold bundles the following third-party resources:

Bootstrap, Copyright (c) 2011-2025 Twitter, Inc.
MIT License
https://getbootstrap.com/

LightBox2
MIT License
https://github.com/lokesh/lightbox2/blob/dev/LICENSE

Font Awesome
CC BY 4.0 License
https://github.com/FortAwesome/Font-Awesome

== Changelog ==

= 5.7.10 =
* Applied WordPress Coding Standards to all PHP files: added `phpcs.xml.dist` (the `WordPress` standard for PHP_CodeSniffer, excluding `vendor/`) and declared `squizlabs/php_codesniffer`, `wp-coding-standards/wpcs` and `dealerdirect/phpcodesniffer-composer-installer` in the `suggest` section of `composer.json` (install them with `composer require --dev ...`, then run `composer phpcs` / `vendor/bin/phpcs`); `phpcs --standard=WordPress .` now returns 0 errors
* Fixed the coding-standards violations this exposed: escaped the search query and author name in template output, corrected `public static` modifier order and docblock types, added file headers to the legacy stub files, and added `tests/CodingStandardsTest.php`
* Migrated `functions.php` to OO services: removed the procedural `FOLD()` helper, `functions.php` is now a minimal bootstrap that boots the singleton `Fold\Theme_Service` and `Fold\Customizer_Service` classes, which register the theme, Customizer and PWA hooks; templates now call `Fold\Theme_Service` directly
* Refactored templates to use the new services: `header.php`, `footer.php` and the template parts reference classes by fully qualified names (`\Fold\Theme_Service`, `\Fold\Walker_Bootstrap_Nav`, `\Fold\Walker_Bootstrap_Comment`) and call `Theme_Service` template helpers for the Bootstrap theme attribute, the theme toggle, the menu mode and the login link text instead of interpreting those theme mods in the templates
* Asset optimization: only minified vendor builds are enqueued (Bootstrap bundle JS and the LTR or RTL minified CSS build, LightBox2 minified CSS/JS, Font Awesome minified CSS)
* LightBox2 is now only loaded on singular views instead of every page
* Added minified builds for the PWA install and Customizer preview scripts
* Persian Vazirmatn font is now loaded as woff2 only (no TTF fallback)
* Preconnect hints are only printed when the matching resource is loaded
* RTL (including Persian) styles are unchanged and still load bootstrap.rtl.min.css and style-rtl.css
* Added automated PHPUnit tests for asset enqueuing (tests/AssetEnqueueTest.php, run with: composer install && vendor/bin/phpunit)
* Added PHPUnit tests for the core classes (tests/bootstrap.php WordPress stubs, tests/SingletonAutoloaderTest.php, tests/FoldThemeTest.php, tests/CustomizerTest.php, tests/PWATest.php, tests/WalkersTest.php and the tests/PublicApiTest.php public-method inventory), exercising the public methods of the DediData and Fold services including the walker classes, the Customizer and the PWA integration
* Added the `DediData\SEO_Audit` helper (`includes/DediData/SEO_Audit.php`, autoloaded by `Theme_Autoloader`): `SEO_Audit::run()` returns an array of issues (missing meta tags, canonical-link problems, duplicate headings, images without alt attributes) for the current admin context and `SEO_Audit::audit_html()` audits given markup; results are shown on the Tools > Fold SEO Audit admin page or written to the debug log with `SEO_Audit::log_issues()`; covered by `tests/SEO_AuditTest.php`
* Added a `<meta name="description">` tag to `header.php` inside `<head>` so it appears on every public page: `\Fold\Theme_Service::get_meta_description()` uses the queried post's excerpt when the page has one, otherwise the site description from the `blogdescription` option (`get_bloginfo('description')`); the content is stripped to plain text and truncated to at most 160 characters; covered by `tests/MetaDescriptionTest.php`
* Added canonical link generation on `wp_head` for single posts, pages, archives and home: `\Fold\Theme_Service::print_canonical_link()` prints exactly one `<link rel="canonical" href="...">` tag (core's `rel_canonical` callback is removed to avoid duplicates) from `\Fold\Theme_Service::get_canonical_url()`, which prefers `wp_get_canonical_url()` and falls back to the queried permalink or term link, the home or posts-page URL, or the current request URL, with the query string removed and duplicated trailing slashes collapsed; covered by `tests/CanonicalLinkTest.php`
* Added hreflang alternate links to `header.php`: `\Fold\Theme_Service::get_hreflang_links()` returns a hreflang => URL map (the current page as its own alternate, derived from the site locale so Persian locales print `<link rel="alternate" hreflang="fa" href="https://example.com/">` with the site's own canonical URL) and `header.php` prints one `<link rel="alternate" hreflang="..." href="...">` tag per entry; additional locales for future translations can be supplied as a map to that method or through the `fold_hreflang_links` filter; covered by `tests/HreflangLinkTest.php`
* Added Open Graph and Twitter Card meta tags to `header.php` so they appear on posts and pages: `og:title`, `og:type` (`article` for posts, `website` otherwise), `og:url` (the canonical URL), `og:description`, `og:image`, `twitter:card` (`summary_large_image` when a social image exists, otherwise `summary`), `twitter:title`, `twitter:description` and `twitter:image`; the image (`\Fold\Theme_Service::get_open_graph_image_url()`) is the featured image when available, otherwise the custom header image, otherwise the bundled `assets/images/default.webp`; covered by `tests/OpenGraphTwitterCardTest.php`
* Added schema.org Article JSON-LD structured data for single posts, printed inline in the `<head>` on `wp_head`: `\Fold\Theme_Service::print_article_structured_data()` prints exactly one `<script type="application/ld+json">` tag from `\Fold\Theme_Service::get_article_structured_data()` with the post title (`headline`), excerpt (`description`), author (Person), `datePublished`/`dateModified`, featured image (`image`) and post URL (`url`/`mainEntityOfPage`); unresolvable fields are omitted and nothing is printed outside single posts; covered by `tests/ArticleStructuredDataTest.php`
* Fixed the heading tag hierarchy so every public page has exactly one `<h1>` and no skipped heading levels: the blog-posts listing (`index.php`), search results and the 404 page now print their own `<h1>` (the last two previously had none or a duplicated-risk one), the archive `<h1>` now precedes the content-top widget area, the login modal title and the header-carousel home captions are styled non-heading markup instead of `<h5>`/`<h4>`/`<h5>` before the page `<h1>`, the carousel `<h1>` on singular views is gated by `is_singular()` so search results keep only the `index.php` `<h1>`, all widget titles are unified to `<h2>` (keeping their previous visual sizes via the `.h3`/`.h4` classes), and the JS flip-photo title is no longer a repeated `<h3>`; WooCommerce pages keep the plugin-printed `<h1>`; covered by `tests/HeadingHierarchyTest.php`
* Ensured correct title tag formatting in `header.php`: exactly one `<title>` tag built from `wp_title( '-', false, 'right' )` and formatted by `\Fold\Theme_Service::get_document_title()` (also applied via the `wp_title` filter as `\Fold\Theme_Service::filter_wp_title()`), so the unique page title is followed by the site name separated by a dash, with duplicated site names and unnecessary archive prefixes (`Category:`, `Tag:`, `Author:` and similar) removed and the site name shown exactly once (alone on the home/front page); `title-tag` theme support is no longer declared, otherwise WordPress would print a second title tag; covered by `tests/DocumentTitleTest.php`
* Added alt attributes to images: `\Fold\Theme_Service::get_image_alt_text()` prefers the custom attachment alt text, then the post, attachment, category or site title, and finally a contextual default description (header slide number, site name or category), so every `<img>` in the featured image, the header carousel branches, attachment images (via the `wp_get_attachment_image_attributes` filter) and comment avatars has a non-empty alt text specific to that image instead of an empty or duplicated one; covered by `tests/ImageAltTextTest.php`
* Fixed `Fold\Fold` being declared `final` even though `Fold\Theme_Service` extends it (as the templates and tests expect), which prevented `Theme_Service` from loading at all
* Added a sitemap generator: the new `\Fold\Sitemap` service (booted from `functions.php` and by `Fold\Theme_Service`) serves `/sitemap.xml` at the site root with HTTP 200 listing all published posts and pages with their correct last modification dates plus all categories, caches the document in the `fold_sitemap_xml` transient and regenerates it on `wp_insert_post`; covered by `tests/SitemapTest.php`
* Recorded the commit from two days ago in `two-days-ago-commit.txt`: identified with `git log --since='2 days ago'` on 2026-12-14, the oldest commit in the two-day window is `d00e7082f438066b8a654876e3226e04b3e24afb` (2026-12-12, task #1), whose parent `deba5454989142f966ca05b17f03bc16e41a2621` was the upstream tip when the repository was cloned on 2026-12-12, and HEAD at identification was `5b018ede90a135fe629824fa7b2bd3e63000dfd5`; covered by `tests/TwoDaysAgoCommitTest.php`

= 5.0.0 =
* Totally Rewritten Theme Codes

= 4.6.0 =
* Fixed Dropdowns

= 4.3.5 =
* Header style changed
* Some style modifications
* Ability to change default header background
* Ability to hide header text
* Ability to select featured images as header background

= 4.1.3 =
* Fixed styles & auto hide header nav bar

= 4.1.1 =
* fixed comments walker class
* fixed array usage
* changed screenshot
* Update readme file

= 4.1.0 =
* fixed scaping string
* Update readme file

= 4.0.9 =
* Bug fix
* Update readme file

= 3.8 =
* Bug Fixed
* Update readme file

= 1.0 =
* Update readme file
* Update copyright in stylesheet
* Initial release
