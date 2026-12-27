<?php
/**
 * Tabbed widget area (ADR-0032): every widget of the "Sidebar Tabs" area becomes a tab.
 * Views follow ADR-0007: the first tab is rendered, the others stay inert in <template>
 * elements until first opened, opened views are only hidden, and tabs are real links.
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Widget_Tabs
 */
final class Widget_Tabs {

	/**
	 * Widget area ID.
	 */
	const SIDEBAR = 'sidebar-tabs';

	/**
	 * Marker class of the widget titles used as tab labels.
	 */
	const TITLE_CLASS = 'fold-tab-heading';

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		add_action( 'widgets_init', array( self::class, 'register_sidebar' ), 20, 0 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 20, 0 );
	}

	/**
	 * Registers the widget area.
	 *
	 * @return void
	 */
	public static function register_sidebar(): void {
		register_sidebar(
			array(
				'name'          => esc_html__( 'Sidebar Tabs', 'fold' ),
				'id'            => self::SIDEBAR,
				'description'   => esc_html__( 'Each widget here becomes a tab at the top of the sidebar; the widget title (or its first heading) is the tab label.', 'fold' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h4 class="widget-title ' . self::TITLE_CLASS . '">',
				'after_title'   => '</h4>',
			)
		);
	}

	/**
	 * Enqueues the tab styles and script on pages that may show the tabs.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		if ( ! is_active_sidebar( self::SIDEBAR ) ) {
			return;
		}
		$version = wp_get_theme( get_template() )->get( 'Version' );
		$version = is_string( $version ) ? $version : '';
		wp_enqueue_style( 'fold-tabs', Asset_Path::template_uri( '/assets/css/fold-tabs.css' ), array( 'fold-ui' ), $version );
		Asset_Path::inline_small_style( 'fold-tabs', '/assets/css/fold-tabs.css' );
		wp_enqueue_script(
			'fold-tabs',
			Asset_Path::template_uri( '/assets/js/fold-tabs.js' ),
			array(),
			$version,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}

	/**
	 * Renders one widget of the area the way dynamic_sidebar() does.
	 *
	 * @param string               $widget_id Widget ID.
	 * @param array<string, mixed> $sidebar   Registered sidebar.
	 * @return string
	 */
	private static function render_widget( string $widget_id, array $sidebar ): string {
		global $wp_registered_widgets;
		if ( ! isset( $wp_registered_widgets[ $widget_id ] ) || ! is_callable( $wp_registered_widgets[ $widget_id ]['callback'] ) ) {
			return '';
		}
		$widget    = $wp_registered_widgets[ $widget_id ];
		$classname = '';
		foreach ( (array) $widget['classname'] as $class ) {
			if ( is_string( $class ) ) {
				$classname .= '_' . $class;
			} elseif ( is_object( $class ) ) {
				$classname .= '_' . get_class( $class );
			}
		}
		$classname = ltrim( $classname, '_' );
		$params    = array_merge(
			array(
				array_merge(
					$sidebar,
					array(
						'widget_id'   => $widget_id,
						'widget_name' => $widget['name'],
					)
				),
			),
			(array) $widget['params']
		);
		$params[0]['before_widget'] = sprintf( (string) $params[0]['before_widget'], str_replace( '\\', '_', $widget_id ), $classname );
		/** This filter is documented in wp-includes/widgets.php */
		$params = apply_filters( 'dynamic_sidebar_params', $params );
		ob_start();
		/** This action is documented in wp-includes/widgets.php */
		do_action( 'dynamic_sidebar', $widget );
		call_user_func_array( $widget['callback'], $params );
		$html = ob_get_clean();
		return is_string( $html ) ? trim( $html ) : '';
	}

	/**
	 * Takes the tab label from the widget title (removed from the panel) or the first heading.
	 *
	 * @param string $html  Widget HTML, the title is removed by reference.
	 * @param int    $index Tab position.
	 * @return string Plain text label.
	 */
	private static function take_label( string &$html, int $index ): string {
		$label = '';
		$pattern = '/<h4 class="widget-title ' . self::TITLE_CLASS . '">(.*?)<\/h4>/s';
		if ( preg_match( $pattern, $html, $match ) ) {
			$label = trim( html_entity_decode( wp_strip_all_tags( $match[1] ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' !== $label ) {
				$html = (string) preg_replace( $pattern, '', $html, 1 );
			}
		}
		if ( '' === $label && preg_match( '/<h[1-6][^>]*>(.*?)<\/h[1-6]>/s', $html, $match ) ) {
			$label = trim( html_entity_decode( wp_strip_all_tags( $match[1] ), ENT_QUOTES, 'UTF-8' ) );
		}
		if ( '' === $label ) {
			/* translators: %s: tab number. */
			$label = sprintf( __( 'Tab %s', 'fold' ), number_format_i18n( $index + 1 ) );
		}
		return $label;
	}

	/**
	 * Prints the tabs of the area.
	 *
	 * @return void
	 */
	public static function render(): void {
		global $wp_registered_sidebars;
		if ( ! is_active_sidebar( self::SIDEBAR ) || ! isset( $wp_registered_sidebars[ self::SIDEBAR ] ) ) {
			return;
		}
		$sidebars = wp_get_sidebars_widgets();
		$ids      = isset( $sidebars[ self::SIDEBAR ] ) && is_array( $sidebars[ self::SIDEBAR ] ) ? $sidebars[ self::SIDEBAR ] : array();
		$tabs     = array();
		foreach ( $ids as $widget_id ) {
			$html = self::render_widget( (string) $widget_id, $wp_registered_sidebars[ self::SIDEBAR ] );
			if ( '' === $html ) {
				continue;
			}
			$label  = self::take_label( $html, count( $tabs ) );
			$tabs[] = array(
				'id'    => sanitize_html_class( 'fold-tab-' . (string) $widget_id ),
				'label' => $label,
				'html'  => $html,
			);
		}
		if ( array() === $tabs ) {
			return;
		}
		echo '<div class="fold-tabs widget mb-3" data-fold-tabs>';
		echo '<div class="fold-tabs-nav" role="tablist" aria-label="' . esc_attr__( 'Sidebar tabs', 'fold' ) . '">';
		foreach ( $tabs as $index => $tab ) {
			printf(
				'<a class="fold-tab%5$s" id="%1$s-tab" href="#%1$s" role="tab" aria-controls="%1$s" aria-selected="%2$s" tabindex="%3$s">%4$s</a>',
				esc_attr( $tab['id'] ),
				esc_attr( 0 === $index ? 'true' : 'false' ),
				esc_attr( 0 === $index ? '0' : '-1' ),
				esc_html( $tab['label'] ),
				esc_attr( 0 === $index ? ' active' : '' )
			);
		}
		echo '</div>';
		foreach ( $tabs as $index => $tab ) {
			printf( '<div class="fold-tab-panel" id="%1$s" role="tabpanel" aria-labelledby="%1$s-tab" tabindex="0"%2$s>', esc_attr( $tab['id'] ), 0 === $index ? '' : ' hidden' );
			// Widget output is printed as WordPress prints it in dynamic_sidebar(); widgets escape their own output.
			if ( 0 === $index ) {
				echo $tab['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				// Inert until the tab is first opened: not rendered, no images, iframes or scripts load (ADR-0032).
				echo '<template class="fold-tab-template">' . $tab['html'] . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</div>';
		}
		echo '</div>';
	}
}
