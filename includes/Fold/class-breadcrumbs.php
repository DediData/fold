<?php
/**
 * Breadcrumbs Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * The theme's own breadcrumb trail (ADR-0084): an ordered list of the page's parents built from
 * WordPress's data (posts page, primary category and its parents, page ancestors, term parents,
 * post type archives, dates, WooCommerce shop structure). Yoast SEO or Rank Math breadcrumbs are
 * printed instead when one of them is active, because they also print the matching structured data.
 */
final class Breadcrumbs {

	/**
	 * Trail of the current request, built once.
	 *
	 * @var array<int, array{name: string, url: string}>|null
	 */
	private static $items = null;

	/**
	 * Prints the breadcrumbs at a position of the layout when the Customizer places them there.
	 *
	 * @param string $position 'top' (above the content) or 'bottom' (below the content).
	 * @return void
	 */
	public static function display( string $position ): void {
		if ( ! rest_sanitize_boolean( get_theme_mod( 'fold_breadcrumbs', true ) ) || self::position() !== $position || ( is_front_page() && ! is_paged() ) ) {
			return;
		}

		$plugin = self::plugin();
		if ( '' !== $plugin ) {
			echo '<div class="container fold-breadcrumbs-wrap fold-breadcrumbs-' . esc_attr( $position ) . '">';
			if ( 'rank-math' === $plugin ) {
				rank_math_the_breadcrumbs();
			} else {
				yoast_breadcrumb( '<nav class="fold-breadcrumbs yoast-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'fold' ) . '">', '</nav>' );
			}
			echo '</div>';
			return;
		}

		$items = self::items();
		if ( count( $items ) < 2 ) {
			return;
		}
		echo '<div class="container fold-breadcrumbs-wrap fold-breadcrumbs-' . esc_attr( $position ) . '">';
		self::render( $items );
		echo '</div>';

		if ( self::is_woocommerce_view() && class_exists( '\WC_Breadcrumb' ) ) {
			// WooCommerce prints its BreadcrumbList structured data from this action (WC_Structured_Data).
			$woocommerce_breadcrumb = new \WC_Breadcrumb();
			foreach ( $items as $item ) {
				$woocommerce_breadcrumb->add_crumb( $item['name'], $item['url'] );
			}
			do_action( 'woocommerce_breadcrumb', $woocommerce_breadcrumb, array( 'breadcrumb' => $woocommerce_breadcrumb->get_breadcrumb() ) );
			return;
		}

		/**
		 * Fires after the theme's breadcrumb trail is printed (not for SEO plugin or WooCommerce pages).
		 *
		 * @param array<int, array{name: string, url: string}> $items Trail, home first, current page last.
		 */
		do_action( 'fold_breadcrumbs_after', $items );
	}

	/**
	 * Breadcrumb position from the Customizer.
	 *
	 * @return string 'top' or 'bottom'.
	 */
	public static function position(): string {
		return 'bottom' === get_theme_mod( 'fold_breadcrumbs_position', 'top' ) ? 'bottom' : 'top';
	}

	/**
	 * The SEO plugin whose breadcrumbs are printed instead of the theme's: 'rank-math', 'yoast' or ''.
	 *
	 * @return string
	 */
	private static function plugin(): string {
		$plugin = '';
		if ( function_exists( 'rank_math_the_breadcrumbs' ) ) {
			$plugin = 'rank-math';
		} elseif ( function_exists( 'yoast_breadcrumb' ) ) {
			$plugin = 'yoast';
		}
		/**
		 * Filters which SEO plugin prints the breadcrumbs; return '' to always use the theme's own trail.
		 *
		 * @param string $plugin 'rank-math', 'yoast' or ''.
		 */
		$plugin = apply_filters( 'fold_breadcrumbs_plugin', $plugin );
		return in_array( $plugin, array( 'rank-math', 'yoast' ), true ) ? $plugin : '';
	}

	/**
	 * The trail of the current page: home first, the current page last (its URL is the canonical page URL).
	 *
	 * @return array<int, array{name: string, url: string}>
	 */
	public static function items(): array {
		if ( null !== self::$items ) {
			return self::$items;
		}
		$items = array();
		if ( ! is_front_page() || is_paged() ) {
			$items = is_front_page() ? array() : ( self::is_woocommerce_view() ? self::woocommerce_items() : self::context_items() );
			array_unshift( $items, self::item( __( 'Home', 'fold' ), home_url( '/' ) ) );
			$paged = (int) get_query_var( 'paged' );
			if ( 1 < $paged && ! is_singular() && ! is_404() ) {
				/* translators: %s: page number */
				$items[] = self::item( sprintf( __( 'Page %s', 'fold' ), number_format_i18n( $paged ) ), (string) get_pagenum_link( $paged, false ) );
			}
		}

		/**
		 * Filters the breadcrumb trail.
		 *
		 * @param array<int, array{name: string, url: string}> $items Trail, home first, current page last.
		 */
		$filtered = apply_filters( 'fold_breadcrumb_items', $items );
		$items    = array();
		foreach ( is_array( $filtered ) ? $filtered : array() as $item ) {
			if ( is_array( $item ) && isset( $item['name'], $item['url'] ) && is_string( $item['name'] ) && is_string( $item['url'] ) && '' !== trim( $item['name'] ) ) {
				$items[] = self::item( $item['name'], $item['url'] );
			}
		}
		self::$items = $items;
		return $items;
	}

	/**
	 * Prints the trail.
	 *
	 * @param array<int, array{name: string, url: string}> $items Trail.
	 * @return void
	 */
	private static function render( array $items ): void {
		$last = count( $items ) - 1;
		echo '<nav class="fold-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'fold' ) . '"><ol class="fold-breadcrumbs-list">';
		foreach ( $items as $index => $item ) {
			$is_home = 0 === $index;
			$label   = esc_html( $item['name'] );
			if ( $is_home ) {
				$label = '<i class="fas fa-home" aria-hidden="true"></i><span class="fold-breadcrumbs-home-label">' . $label . '</span>';
			}
			echo '<li class="fold-breadcrumbs-item' . ( $is_home ? ' fold-breadcrumbs-home' : '' ) . '">';
			if ( $index === $last ) {
				echo '<span class="fold-breadcrumbs-current" aria-current="page" title="' . esc_attr( $item['name'] ) . '">' . $label . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $label is escaped above.
			} else {
				echo '<a class="fold-breadcrumbs-link" href="' . esc_url( $item['url'] ) . '"' . ( $is_home ? ' rel="home"' : ' title="' . esc_attr( $item['name'] ) . '"' ) . '>' . $label . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $label is escaped above.
			}
			echo '</li>';
			if ( $is_home && 3 < count( $items ) ) {
				// Stands for the middle of the trail, which phones hide (CSS); not shown on wider screens.
				echo '<li class="fold-breadcrumbs-item fold-breadcrumbs-more" aria-hidden="true">&hellip;</li>';
			}
		}
		echo '</ol></nav>';
	}

	/**
	 * Parents and current item of a non-WooCommerce page (without home).
	 *
	 * @return array<int, array{name: string, url: string}>
	 */
	private static function context_items(): array {
		$items = array();
		if ( is_home() ) {
			$posts_page = (int) get_option( 'page_for_posts' );
			if ( 0 < $posts_page ) {
				$items[] = self::item( get_the_title( $posts_page ), (string) get_permalink( $posts_page ) );
			}
		} elseif ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				$items = self::singular_items( $post );
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				$items = self::term_items( $term, true );
			}
		} elseif ( is_post_type_archive() ) {
			$items[] = self::item( post_type_archive_title( '', false ), (string) get_post_type_archive_link( (string) get_query_var( 'post_type' ) ) );
		} elseif ( is_author() ) {
			$author = get_queried_object();
			if ( $author instanceof \WP_User ) {
				$items[] = self::item( $author->display_name, get_author_posts_url( $author->ID ) );
			}
		} elseif ( is_date() ) {
			// The archive's first post gives the date (also for ?m=YYYYMM links), named as in the archive title.
			global $wp_query;
			$first = $wp_query instanceof \WP_Query && isset( $wp_query->posts[0] ) && $wp_query->posts[0] instanceof \WP_Post ? $wp_query->posts[0] : null;
			if ( null !== $first ) {
				$year    = (int) get_post_time( 'Y', false, $first );
				$month   = (int) get_post_time( 'n', false, $first );
				$items[] = self::item( (string) get_the_date( 'Y', $first ), get_year_link( $year ) );
				if ( is_month() || is_day() ) {
					$items[] = self::item( (string) get_the_date( 'F', $first ), get_month_link( $year, $month ) );
				}
				if ( is_day() ) {
					$items[] = self::item( (string) get_the_date( 'j', $first ), get_day_link( $year, $month, (int) get_post_time( 'j', false, $first ) ) );
				}
			}
		} elseif ( is_search() ) {
			/* translators: %s: search query */
			$items[] = self::item( sprintf( __( 'Search Results for: %s', 'fold' ), get_search_query( false ) ), get_search_link() );
		} elseif ( is_404() ) {
			$items[] = self::item( __( 'Page not found', 'fold' ), '' );
		}
		return $items;
	}

	/**
	 * Parents and current item of a singular page.
	 *
	 * @param \WP_Post $post Current post.
	 * @return array<int, array{name: string, url: string}>
	 */
	private static function singular_items( \WP_Post $post ): array {
		$items = array();
		if ( 'post' === $post->post_type ) {
			$posts_page = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_for_posts' ) : 0;
			if ( 0 < $posts_page ) {
				$items[] = self::item( get_the_title( $posts_page ), (string) get_permalink( $posts_page ) );
			}
			$category = self::primary_category( $post );
			if ( $category instanceof \WP_Term ) {
				$items = array_merge( $items, self::term_items( $category, false ) );
			}
		} elseif ( 'attachment' === $post->post_type ) {
			$parent = 0 < $post->post_parent ? get_post( $post->post_parent ) : null;
			if ( $parent instanceof \WP_Post ) {
				$items[] = self::item( get_the_title( $parent ), (string) get_permalink( $parent ) );
			}
		} else {
			$post_type = get_post_type_object( $post->post_type );
			if ( $post_type instanceof \WP_Post_Type && $post_type->has_archive ) {
				$archive_link = get_post_type_archive_link( $post->post_type );
				if ( is_string( $archive_link ) ) {
					$items[] = self::item( $post_type->labels->name, $archive_link );
				}
			}
			if ( is_post_type_hierarchical( $post->post_type ) ) {
				foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
					$items[] = self::item( get_the_title( $ancestor ), (string) get_permalink( $ancestor ) );
				}
			}
		}
		$items[] = self::item( get_the_title( $post ), (string) get_permalink( $post ) );
		return $items;
	}

	/**
	 * Parent terms of a term (and the term itself as the last item).
	 *
	 * @param \WP_Term $term         Term.
	 * @param bool     $with_archive Whether to start with the post type archive the taxonomy belongs to.
	 * @return array<int, array{name: string, url: string}>
	 */
	private static function term_items( \WP_Term $term, bool $with_archive ): array {
		$items = array();
		if ( $with_archive ) {
			$taxonomy   = get_taxonomy( $term->taxonomy );
			$post_types = $taxonomy instanceof \WP_Taxonomy ? (array) $taxonomy->object_type : array();
			$post_type  = 1 === count( $post_types ) ? get_post_type_object( (string) reset( $post_types ) ) : null;
			if ( $post_type instanceof \WP_Post_Type && 'post' !== $post_type->name && $post_type->has_archive ) {
				$archive_link = get_post_type_archive_link( $post_type->name );
				if ( is_string( $archive_link ) ) {
					$items[] = self::item( $post_type->labels->name, $archive_link );
				}
			}
		}
		$terms   = array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) );
		$terms[] = $term->term_id;
		foreach ( $terms as $term_id ) {
			$ancestor = get_term( (int) $term_id, $term->taxonomy );
			$link     = $ancestor instanceof \WP_Term ? get_term_link( $ancestor ) : '';
			if ( $ancestor instanceof \WP_Term && is_string( $link ) ) {
				$items[] = self::item( $ancestor->name, $link );
			}
		}
		return $items;
	}

	/**
	 * The post's primary category: the one chosen in Yoast SEO or Rank Math (saved in post meta, also after
	 * the plugin is removed), else its first category.
	 *
	 * @param \WP_Post $post Post.
	 * @return \WP_Term|null
	 */
	private static function primary_category( \WP_Post $post ): ?\WP_Term {
		$categories = get_the_category( $post->ID );
		if ( array() === $categories ) {
			return null;
		}
		$primary_id = (int) get_post_meta( $post->ID, '_yoast_wpseo_primary_category', true );
		if ( 0 === $primary_id ) {
			$primary_id = (int) get_post_meta( $post->ID, 'rank_math_primary_category', true );
		}
		/**
		 * Filters the term ID of the category the breadcrumbs show for a post.
		 *
		 * @param int      $primary_id Category term ID (0 for the first category).
		 * @param \WP_Post $post       Post.
		 */
		$primary_id = (int) apply_filters( 'fold_breadcrumbs_primary_category', $primary_id, $post );
		foreach ( $categories as $category ) {
			if ( $category->term_id === $primary_id ) {
				return $category;
			}
		}
		return $categories[0];
	}

	/**
	 * Whether the page is a WooCommerce shop, product or product taxonomy page.
	 *
	 * @return bool
	 */
	private static function is_woocommerce_view(): bool {
		return function_exists( 'is_woocommerce' ) && is_woocommerce();
	}

	/**
	 * Parents and current item of a WooCommerce page, from WooCommerce's own breadcrumb (shop page, product
	 * category chain, product), without home.
	 *
	 * @return array<int, array{name: string, url: string}>
	 */
	private static function woocommerce_items(): array {
		$items = array();
		if ( ! class_exists( '\WC_Breadcrumb' ) ) {
			return $items;
		}
		$breadcrumb = new \WC_Breadcrumb();
		foreach ( $breadcrumb->generate() as $crumb ) {
			if ( is_array( $crumb ) && isset( $crumb[0] ) ) {
				$items[] = self::item( (string) $crumb[0], isset( $crumb[1] ) ? (string) $crumb[1] : '' );
			}
		}
		// WooCommerce ends a paged trail with its own unlinked "Page N"; the theme adds its "Page N" item instead.
		$last = end( $items );
		if ( is_paged() && is_array( $last ) && '' === $last['url'] ) {
			array_pop( $items );
		}
		return $items;
	}

	/**
	 * One trail item with plain-text name.
	 *
	 * @param string $name Name (tags are removed, entities decoded).
	 * @param string $url  URL.
	 * @return array{name: string, url: string}
	 */
	private static function item( string $name, string $url ): array {
		return array(
			'name' => html_entity_decode( wp_strip_all_tags( $name ), ENT_QUOTES, 'UTF-8' ),
			'url'  => $url,
		);
	}
}
