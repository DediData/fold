<?php
/**
 * Navigation Menu widget submenu options (ADR-0040): every core Navigation Menu widget can show its
 * submenus open or collapsed, open them on click or mouse hover, and animate them fast, normal or
 * slow (ADR-0041). Each parent item gets a toggle
 * button (printed by Walker_Bootstrap_Nav_Widget, hidden until the script runs), so without
 * JavaScript every submenu stays visible.
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Widget_Nav_Menu_Options
 */
final class Widget_Nav_Menu_Options {

	/**
	 * Instance key: '1' when submenus start open, '0' when they start collapsed.
	 */
	const OPEN_KEY = 'fold_submenus_open';

	/**
	 * Instance key: 'click' or 'hover'.
	 */
	const TRIGGER_KEY = 'fold_submenu_trigger';

	/**
	 * Instance key: animation speed of the submenu height transition, 'fast', 'normal' or 'slow' (ADR-0041).
	 */
	const SPEED_KEY = 'fold_submenu_speed';

	/**
	 * Hidden form field that tells a submitted form (unchecked checkbox) from an older instance.
	 */
	const FORM_KEY = 'fold_submenu_form';

	/**
	 * Default: submenus start collapsed (owner decision, ADR-0040).
	 */
	const DEFAULT_OPEN = '0';

	/**
	 * Default: submenus open on mouse hover (owner decision, ADR-0040).
	 */
	const DEFAULT_TRIGGER = 'hover';

	/**
	 * Default animation speed (ADR-0041).
	 */
	const DEFAULT_SPEED = 'normal';

	/**
	 * Allowed animation speeds and their durations in milliseconds (also in style.css and fold-widget-menu.js).
	 */
	const SPEEDS = array(
		'fast'   => 200,
		'normal' => 400,
		'slow'   => 650,
	);

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		add_action( 'in_widget_form', array( self::class, 'form' ), 10, 3 );
		add_filter( 'widget_update_callback', array( self::class, 'update' ), 10, 4 );
		// After Theme_Filters::add_div_nav_widget() (priority 10), which sets the walker and classes.
		add_filter( 'widget_nav_menu_args', array( self::class, 'menu_args' ), 20, 4 );
		// The Customizer adds and re-renders widgets with selective refresh, so the script is always there.
		add_action(
			'wp_enqueue_scripts',
			static function (): void {
				if ( is_customize_preview() ) {
					self::enqueue();
				}
			},
			20,
			0
		);
	}

	/**
	 * Returns the sanitized options of a widget instance, with the defaults for missing values.
	 *
	 * @param mixed $instance Widget instance.
	 * @return array{open: bool, trigger: string, speed: string}
	 */
	public static function options( $instance ): array {
		$instance = is_array( $instance ) ? $instance : array();
		$open     = isset( $instance[ self::OPEN_KEY ] ) ? (string) $instance[ self::OPEN_KEY ] : self::DEFAULT_OPEN;
		$trigger  = isset( $instance[ self::TRIGGER_KEY ] ) ? (string) $instance[ self::TRIGGER_KEY ] : self::DEFAULT_TRIGGER;
		$speed    = isset( $instance[ self::SPEED_KEY ] ) && is_scalar( $instance[ self::SPEED_KEY ] ) ? (string) $instance[ self::SPEED_KEY ] : self::DEFAULT_SPEED;
		return array(
			'open'    => '1' === $open,
			'trigger' => in_array( $trigger, array( 'click', 'hover' ), true ) ? $trigger : self::DEFAULT_TRIGGER,
			'speed'   => isset( self::SPEEDS[ $speed ] ) ? $speed : self::DEFAULT_SPEED,
		);
	}

	/**
	 * Prints the options below the Navigation Menu widget form (widgets screen, block widget
	 * editor and Customizer all use the classic form).
	 *
	 * @param \WP_Widget           $widget   Widget object (passed by reference by core).
	 * @param mixed                $output   Return value of the form (null by default).
	 * @param array<string, mixed> $instance Widget instance.
	 * @return void
	 */
	public static function form( $widget, $output, $instance ): void {
		if ( ! ( $widget instanceof \WP_Widget ) || 'nav_menu' !== $widget->id_base ) {
			return;
		}
		$options = self::options( $instance );
		$open_id = $widget->get_field_id( self::OPEN_KEY );
		$trig_id = $widget->get_field_id( self::TRIGGER_KEY );
		$spd_id  = $widget->get_field_id( self::SPEED_KEY );
		?>
		<div class="fold-nav-menu-widget-options">
			<input type="hidden" name="<?php echo esc_attr( $widget->get_field_name( self::FORM_KEY ) ); ?>" value="1" />
			<p>
				<input type="checkbox" class="checkbox" id="<?php echo esc_attr( $open_id ); ?>" name="<?php echo esc_attr( $widget->get_field_name( self::OPEN_KEY ) ); ?>" value="1" <?php checked( $options['open'] ); ?> />
				<label for="<?php echo esc_attr( $open_id ); ?>"><?php esc_html_e( 'Submenus open by default', 'fold' ); ?></label>
			</p>
			<p>
				<label for="<?php echo esc_attr( $trig_id ); ?>"><?php esc_html_e( 'Open submenus on:', 'fold' ); ?></label>
				<select class="widefat" id="<?php echo esc_attr( $trig_id ); ?>" name="<?php echo esc_attr( $widget->get_field_name( self::TRIGGER_KEY ) ); ?>">
					<option value="click" <?php selected( $options['trigger'], 'click' ); ?>><?php esc_html_e( 'Click', 'fold' ); ?></option>
					<option value="hover" <?php selected( $options['trigger'], 'hover' ); ?>><?php esc_html_e( 'Mouse hover', 'fold' ); ?></option>
				</select>
			</p>
			<p>
				<label for="<?php echo esc_attr( $spd_id ); ?>"><?php esc_html_e( 'Animation speed:', 'fold' ); ?></label>
				<select class="widefat" id="<?php echo esc_attr( $spd_id ); ?>" name="<?php echo esc_attr( $widget->get_field_name( self::SPEED_KEY ) ); ?>">
					<option value="fast" <?php selected( $options['speed'], 'fast' ); ?>><?php esc_html_e( 'Fast', 'fold' ); ?></option>
					<option value="normal" <?php selected( $options['speed'], 'normal' ); ?>><?php esc_html_e( 'Normal', 'fold' ); ?></option>
					<option value="slow" <?php selected( $options['speed'], 'slow' ); ?>><?php esc_html_e( 'Slow', 'fold' ); ?></option>
				</select>
			</p>
			<p class="description"><?php esc_html_e( 'Each parent item gets a button that opens and closes its submenu; the item itself still links to its page.', 'fold' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Saves the options (WP_Nav_Menu_Widget::update() keeps only the title and the menu).
	 *
	 * @param mixed                $instance     Instance about to be saved, false to cancel.
	 * @param array<string, mixed> $new_instance Submitted values.
	 * @param array<string, mixed> $old_instance Previous instance.
	 * @param \WP_Widget           $widget       Widget object.
	 * @return mixed
	 */
	public static function update( $instance, $new_instance, $old_instance, $widget ) {
		if ( ! is_array( $instance ) || ! ( $widget instanceof \WP_Widget ) || 'nav_menu' !== $widget->id_base ) {
			return $instance;
		}
		$new_instance = is_array( $new_instance ) ? $new_instance : array();
		if ( empty( $new_instance[ self::FORM_KEY ] ) ) {
			// Not submitted from our form (for example a REST update with raw values): keep what was sent or stored.
			$source = isset( $new_instance[ self::OPEN_KEY ] ) || isset( $new_instance[ self::TRIGGER_KEY ] ) || isset( $new_instance[ self::SPEED_KEY ] ) ? $new_instance : ( is_array( $old_instance ) ? $old_instance : array() );
			if ( ! isset( $source[ self::OPEN_KEY ] ) && ! isset( $source[ self::TRIGGER_KEY ] ) && ! isset( $source[ self::SPEED_KEY ] ) ) {
				return $instance;
			}
			$options = self::options( $source );
		} else {
			$options = self::options(
				array(
					self::OPEN_KEY    => empty( $new_instance[ self::OPEN_KEY ] ) ? '0' : '1',
					self::TRIGGER_KEY => isset( $new_instance[ self::TRIGGER_KEY ] ) ? sanitize_key( (string) $new_instance[ self::TRIGGER_KEY ] ) : self::DEFAULT_TRIGGER,
					self::SPEED_KEY   => isset( $new_instance[ self::SPEED_KEY ] ) && is_scalar( $new_instance[ self::SPEED_KEY ] ) ? sanitize_key( (string) $new_instance[ self::SPEED_KEY ] ) : self::DEFAULT_SPEED,
				)
			);
		}
		$instance[ self::OPEN_KEY ]    = $options['open'] ? '1' : '0';
		$instance[ self::TRIGGER_KEY ] = $options['trigger'];
		$instance[ self::SPEED_KEY ]   = $options['speed'];
		return $instance;
	}

	/**
	 * Marks the widget menu with its options and loads the submenu script.
	 *
	 * @param array<mixed>         $args     wp_nav_menu() arguments.
	 * @param mixed                $nav_menu Menu term.
	 * @param array<mixed>         $sidebar  Sidebar arguments.
	 * @param array<string, mixed> $instance Widget instance.
	 * @return array<mixed>
	 */
	public static function menu_args( $args, $nav_menu = null, $sidebar = array(), $instance = array() ) {
		if ( ! is_array( $args ) ) {
			return $args;
		}
		$options = self::options( $instance );
		$classes = isset( $args['menu_class'] ) && is_string( $args['menu_class'] ) ? preg_split( '/\s+/', trim( $args['menu_class'] ) ) : array();
		$classes = is_array( $classes ) ? array_filter( $classes ) : array();

		$classes[]          = 'fold-widget-menu';
		$classes[]          = $options['open'] ? 'fold-submenus-open' : 'fold-submenus-collapsed';
		$classes[]          = 'hover' === $options['trigger'] ? 'fold-submenus-hover' : 'fold-submenus-click';
		$classes[]          = 'fold-submenus-' . $options['speed'];
		$args['menu_class'] = implode( ' ', array_unique( $classes ) );

		self::enqueue();
		return $args;
	}

	/**
	 * Enqueues the submenu script (printed in the footer, so it also loads when the first
	 * widget is rendered in the body, in the Customizer and in the block editor preview).
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		if ( wp_script_is( 'fold-widget-menu', 'enqueued' ) ) {
			return;
		}
		$version = wp_get_theme( get_template() )->get( 'Version' );
		$version = is_string( $version ) ? $version : '';
		wp_enqueue_script(
			'fold-widget-menu',
			Asset_Path::template_uri( '/assets/js/fold-widget-menu.js' ),
			array(),
			$version,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
}
