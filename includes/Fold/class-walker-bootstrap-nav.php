<?php
/**
 * Bootstrap Navwalker
 *
 * @package Bootstrap-Navwalker
 */

namespace Fold;

/**
 * Description: A custom WordPress nav walker class to implement the Bootstrap navigation style in a custom theme using the WordPress built in menu manager.
 */
final class Walker_Bootstrap_Nav extends \Walker_Nav_Menu {

	/**
	 * Number of items in the first-level submenu being written.
	 *
	 * @var int
	 */
	private $submenu_columns = 0;

	/**
	 * First-level menu item whose submenu is being written.
	 *
	 * @var \WP_Post|null
	 */
	private $submenu_parent = null;

	/**
	 * Id of the first-level submenu that follows the item just written (ADR-0100), or ''.
	 *
	 * @var string
	 */
	private $next_submenu_id = '';

	/**
	 * Starts the list before the elements are added.
	 *
	 * @see Walker::start_lvl()
	 * @param string    $output Used to append additional content (passed by reference).
	 * @param integer   $depth  Depth of menu item. Used for padding.
	 * @param \stdClass $args   An object of wp_nav_menu() arguments.
	 * @return void
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$classes = 0 === $depth
			? array( 'dropdown-menu', 'shadow', 'p-2' )
			: array( 'inner-menu' );
		if ( 0 === $depth && $this->submenu_columns > 0 ) {
			// Mega menu width in CSS: one column per item, four or more share fold-cols-4 (ADR-0024).
			$classes[] = 'fold-cols-' . (string) min( 4, $this->submenu_columns );
		}
		if ( 0 === $depth && $this->submenu_parent ) {
			/**
			 * Filters the classes of a first-level submenu with its parent item (ADR-0025).
			 * The class `is-mega` lays the submenu out as a mega panel in any menu mode.
			 *
			 * @param string[]  $classes The CSS classes of the submenu `<ul>`.
			 * @param \WP_Post  $parent  The first-level menu item.
			 * @param \stdClass $args    An object of wp_nav_menu() arguments.
			 */
			$classes = (array) apply_filters( 'fold_nav_submenu_classes', $classes, $this->submenu_parent, $args );
		}

		/**
		 * Filters the CSS classes applied to a menu's submenu list element.
		 *
		 * @param string[] $classes The CSS classes applied to the submenu `<ul>` element.
		 * @param \stdClass $args   An object of wp_nav_menu() arguments.
		 * @param int      $depth   Depth of menu item.
		 */
		$class_names = implode( ' ', apply_filters( 'nav_menu_submenu_css_class', $classes, $args, $depth ) );
		$submenu_atts = array( 'class' => $class_names );
		if ( 0 === $depth && '' !== $this->next_submenu_id ) {
			// Target of the phone drawer's submenu toggle (aria-controls, ADR-0100).
			$submenu_atts['id'] = $this->next_submenu_id;
		}
		$submenu_atts = apply_filters( 'nav_menu_submenu_attributes', $submenu_atts, $args, $depth );

		$submenu_attributes = '';
		foreach ( $submenu_atts as $attr => $value ) {
			if ( false === $value || '' === $value || ! is_scalar( $value ) ) {
				continue;
			}
			$submenu_attributes .= ' ' . esc_attr( (string) $attr ) . '="' . esc_attr( (string) $value ) . '"';
		}

		$output .= '<ul' . $submenu_attributes . '>';
	}

	/**
	 * Ends the list of after the elements are added.
	 *
	 * @see Walker::end_lvl()
	 * @param string    $output Used to append additional content (passed by reference).
	 * @param integer   $depth  Depth of menu item. Used for padding.
	 * @param \stdClass $args   An object of wp_nav_menu() arguments.
	 * @return void
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ) {
		if ( 0 === $depth && $this->submenu_parent ) {
			/**
			 * Filters extra HTML (list items) added at the end of a first-level submenu (ADR-0025).
			 *
			 * @param string    $html   Extra `<li>` elements. Default empty.
			 * @param \WP_Post  $parent The first-level menu item.
			 * @param \stdClass $args   An object of wp_nav_menu() arguments.
			 */
			$extra = apply_filters( 'fold_nav_submenu_end', '', $this->submenu_parent, $args );
			if ( is_string( $extra ) && '' !== $extra ) {
				$output .= wp_kses_post( $extra );
			}
		}
		$output .= '</ul>';
	}

	/**
	 * Starts the element output.
	 *
	 * @see Walker::start_el()
	 * @param string    $output            Passed by reference. Used to append additional content.
	 * @param \WP_Post  $data_object       Menu item data object.
	 * @param integer   $depth             Depth of menu item. Used for padding.
	 * @param \stdClass $args              An object of wp_nav_menu() arguments.
	 * @param integer   $current_object_id Current item ID.
	 * @return void
	 */
	public function start_el( &$output, $data_object, $depth = 0, $args = array(), $current_object_id = 0 ) {
		$classes   = isset( $data_object->classes ) && is_array( $data_object->classes ) ? $data_object->classes : array();
		$classes[] = 'menu-item-' . (string) $data_object->ID;
		$classes[] = 'list-unstyled';
		if ( 0 === $depth ) {
			$this->next_submenu_id = '';
		}
		$classes[] = 'nav-item';
		if ( 0 === $depth ) {
			$classes[] = 'px-2 py-2 text-center';
		}
		if ( 1 === $depth ) {
			$menu_mode = get_theme_mod( 'menu_mode', 'mega-menu' );
			if ( false === in_array( $menu_mode, array( 'mega-menu', 'normal-menu' ), true ) ) {
				$menu_mode = 'mega-menu';
			}
			if ( 'mega-menu' === $menu_mode ) {
				$classes[] = ' px-1 py-1';
			}
		}
		if ( $depth > 1 ) {
			$classes[] = '';
		}
		$classes[] = '';

		/**
		 * Filters the arguments for a single nav menu item.
		 *
		 * @param \stdClass $args        An object of wp_nav_menu() arguments.
		 * @param \WP_Post  $data_object Menu item data object.
		 * @param int       $depth       Depth of menu item. Used for padding.
		 */
		$args = apply_filters( 'nav_menu_item_args', $args, $data_object, $depth );

		/**
		 * Filters the CSS class(es) applied to a menu item's list item element.
		 *
		 * @param array     $classes     The CSS classes that are applied to the menu item's `<li>` element.
		 * @param \WP_Post  $data_object The current menu item.
		 * @param \stdClass $args        An object of wp_nav_menu() arguments.
		 * @param int       $depth       Depth of menu item. Used for padding.
		 */

		/* Check for GlyphIcons classes and remove them */
		$found_glyph_key = array_search( 'glyphicons', $classes, true );
		if ( false !== $found_glyph_key ) {
			unset( $classes[ $found_glyph_key ] );
			foreach ( $classes as $key => $value ) {
				if ( is_string( $value ) && 0 === strpos( $value, 'glyphicons-' ) ) {
					unset( $classes[ $key ] );
				}
			}
		}

		/* Check for FontAwesome classes and remove them */
		foreach ( $classes as $key => $class ) {
			if ( is_string( $class ) && preg_match( '/\\Afa(?:s|r|b|l|d|t)?(?:-|$)/', $class ) ) {
				unset( $classes[ $key ] );
			}
		}

		$class_names = join( ' ', apply_filters( 'nav_menu_css_class', array_filter( $classes ), $data_object, $args, $depth ) );
		if ( in_array( 'current-menu-item', $classes, true ) ) {
			$class_names .= ' active';
		}
		/**
		 * Filters the ID applied to a menu item's list item element.
		 *
		 * @param string    $menu_id     The ID that is applied to the menu item's `<li>` element.
		 * @param \WP_Post  $data_object The current menu item.
		 * @param \stdClass $args        An object of wp_nav_menu() arguments.
		 * @param int       $depth       Depth of menu item. Used for padding.
		 */
		$menu_location = isset( $args->theme_location ) && is_string( $args->theme_location )
			? sanitize_html_class( $args->theme_location )
			: '';
		$default_item_id = 'menu-item-' . (string) $data_object->ID;
		if ( '' !== $menu_location ) {
			$default_item_id .= '-' . $menu_location;
		}
		$current_object_id = apply_filters( 'nav_menu_item_id', $default_item_id, $data_object, $args, $depth );
		$current_object_id = is_string( $current_object_id ) ? $current_object_id : '';

		$item_atts = apply_filters(
			'nav_menu_item_attributes',
			array(
				'id'    => $current_object_id,
				'class' => trim( $class_names ),
			),
			$data_object,
			$args,
			$depth
		);

		$item_attributes = '';
		foreach ( $item_atts as $attr => $value ) {
			if ( false === $value || '' === $value || ! is_scalar( $value ) ) {
				continue;
			}
			$item_attributes .= ' ' . esc_attr( (string) $attr ) . '="' . esc_attr( (string) $value ) . '"';
		}

		/**
		* Dividers, Headers or Disabled
		* =============================
		* Determine whether the item is a Divider, Header, Disabled or regular
		* menu item. To prevent errors we use the strcasecmp() function to so a
		* comparison that is not case sensitive. The strcasecmp() function returns
		* a 0 if the strings are equal.
		*/
		$is_dropdown_header = 0 === strcasecmp( (string) $data_object->attr_title, 'dropdown-header' ) && 1 === $depth;
		$is_disabled        = 0 === strcasecmp( (string) $data_object->attr_title, 'disabled' );

		// Special items still need the standard title filters used by regular menu links.
		$special_title = '';
		if ( $is_dropdown_header || $is_disabled ) {
			$special_title = apply_filters( 'the_title', (string) $data_object->title, $data_object->ID );
			$special_title = apply_filters( 'nav_menu_item_title', $special_title, $data_object, $args, $depth );
			$special_title = wp_kses_post( $special_title );
		}

		if ( 0 === strcasecmp( (string) $data_object->attr_title, 'divider' ) && 1 < $depth ) {
			$output .= '<li role="presentation" class="divider">';
		} elseif ( 0 === strcasecmp( (string) $data_object->title, 'divider' ) && 1 < $depth ) {
			$output .= '<li role="presentation" class="divider">';
		} elseif ( $is_dropdown_header ) {
			$output .= '<li role="presentation" class="dropdown-header">' . $special_title;
		} elseif ( $is_disabled ) {
			$output .= '<li class="disabled"><span class="navbar-link" aria-disabled="true">' . $special_title . '</span>';
		} else {
			$output .= '<li' . $item_attributes . '>';

			$atts           = array();
			$atts['title']  = (string) $data_object->attr_title;
			$atts['target'] = (string) $data_object->target;
			$atts['rel']    = (string) $data_object->xfn;
			$atts['class']  = '';
			// If item has_children add atts to a.
			if ( $args->has_children && 0 === $depth ) {
				// $atts['href']          = '#';
				$atts['href']          = (string) $data_object->url;
				$atts['class']        .= ' dropDownT';
				$atts['data-bs-toggle'] = 'dropdown';
				$atts['aria-expanded'] = 'false';
			} else {
				$atts['href']  = (string) $data_object->url;
				$atts['class'] = '';
				if ( 0 < $depth ) {
					$atts['class'] .= ' submenu-link mb-1 p-2';
				}
				if ( 1 === $depth ) {
					$atts['class'] .= ' submenu-title-link shadow-sm rounded px-1 py-2 mb-1';
				}
				if ( $depth > 1 ) {
					$atts['class'] .= ' submenu-child-link shadow-sm rounded px-1 py-2 my-1';
				}
			}//end if

			// Identify the current page to assistive technology, matching the core nav walker.
			if ( in_array( 'current-menu-item', $classes, true ) ) {
				$atts['aria-current'] = 'page';
			}

			/**
			 * Filters the HTML attributes applied to a menu item's anchor element.
			 *
			 * @param array $atts {
			 *     The HTML attributes applied to the menu item's `<a>` element, empty strings are ignored.
			 *     @type string $title  Title attribute.
			 *     @type string $target Target attribute.
			 *     @type string $rel    The rel attribute.
			 *     @type string $href   The href attribute.
			 * }
			 * @param \WP_Post  $data_object The current menu item.
			 * @param \stdClass $args        An object of wp_nav_menu() arguments.
			 * @param int       $depth       Depth of menu item. Used for padding.
			 */
			$atts = apply_filters( 'nav_menu_link_attributes', $atts, $data_object, $args, $depth );

			$attributes = '';
			foreach ( $atts as $attr => $value ) {
				if ( ! is_string( $value ) || '' === $value ) {
					continue;
				}
				$attr        = esc_attr( (string) $attr );
				$value       = 'href' === $attr ? esc_url( $value ) : esc_attr( $value );
				$attributes .= ' ' . $attr . '="' . $value . '"';
			}

			/** This filter is documented in wp-includes/post-template.php */
			$title = apply_filters( 'the_title', (string) $data_object->title, $data_object->ID );

			/**
			 * Filters a menu item's title.
			 *
			 * @param string    $title       The menu item's title.
			 * @param \WP_Post  $data_object The current menu item.
			 * @param \stdClass $args        An object of wp_nav_menu() arguments.
			 * @param int       $depth       Depth of menu item. Used for padding.
			 */
			$title = apply_filters( 'nav_menu_item_title', $title, $data_object, $args, $depth );
			$title = wp_kses_post( $title );

			$item_output = $args->before;

			/*
				* Glyphicons/Font-Awesome
				* ===========
				* Since the the menu item is NOT a Divider or Header we check the see
				* if there is a value in the attr_title property. If the attr_title
				* property is NOT null we apply it as the class name for the glyphicon.
				*/
			if ( is_array( $data_object->classes ) ) {
				$obj_class_fa_found = false;
				foreach ( $data_object->classes as $key => $value ) {
					if ( is_string( $value ) && 0 === strpos( $value, 'fa-' ) ) {
						$obj_class_fa_found = true;
					}
				}
				// $pos = strpos( esc_attr( $data_object->attr_title ), 'glyphicon' );
				if ( false !== array_search( 'glyphicons', $data_object->classes, true ) ) {
					$found_glyphicons = '';
					foreach ( $data_object->classes as $value ) {
						if ( 0 === strpos( $value, 'glyphicons-' ) ) {
							$found_glyphicons = $value;
						}
					}
					$item_output .= '<a ' . $attributes . '><span class="glyphicons ' . esc_attr( $found_glyphicons ) . '" aria-hidden="true"></span>&nbsp;';
				} elseif ( false !== array_search( 'fa', $data_object->classes, true ) || true === $obj_class_fa_found ) {
					$found_fa = '';
					foreach ( $data_object->classes as $value ) {
						if ( 0 === strpos( (string) $value, 'fa-' ) ) {
							$found_fa .= ' ' . $value;
						}
					}
					$item_output .= '<a' . $attributes . '><i class="fa fa-lg fa-fw' . esc_attr( $found_fa ) . '" aria-hidden="true"></i>&nbsp;';
				} else {
					$item_output .= '<a' . $attributes . '>';
				}
			} else {
				$item_output .= '<a' . $attributes . '>';
			}//end if

			$description_span = (string) $data_object->description && 0 < $depth ? '<span class="menu-item-description"><small>' . esc_html( (string) $data_object->description ) . '</small></span>' : '';
			$arrow_icon       = '';
			if ( 1 === $depth && $args->has_children ) {
				$arrow_icon = ' <i class="fas fa-2xs fa-angle-double-down" aria-hidden="true"></i>';
			}
			$item_output .= $args->link_before . $title . $arrow_icon . $description_span . $args->link_after;
			$item_output .= $args->has_children && 0 === $depth ? ' <i class="fas fa-2xs fa-angle-double-down" aria-hidden="true"></i></a>' : '</a>';

			// First-level parents get a submenu toggle for the phone drawer accordion (ADR-0100). It stays
			// hidden until dedidata.js runs and CSS shows it only inside the open drawer, so without
			// JavaScript, and on wide screens, the menu works exactly as before. The link keeps navigating.
			$menu_depth = isset( $args->depth ) ? (int) $args->depth : 0;
			if ( $args->has_children && 0 === $depth && ( 0 === $menu_depth || 1 < $menu_depth ) ) {
				$this->next_submenu_id = ( '' !== $current_object_id ? $current_object_id : $default_item_id ) . '-submenu';
				/* translators: %s: menu item title. */
				$toggle_label = sprintf( __( 'Open or close the %s submenu', 'fold' ), trim( wp_strip_all_tags( $title ) ) );
				$item_output .= '<button type="button" class="fold-subnav-toggle" aria-expanded="false" aria-controls="' . esc_attr( $this->next_submenu_id ) . '" aria-label="' . esc_attr( $toggle_label ) . '" hidden><i class="fas fa-chevron-down" aria-hidden="true"></i></button>';
			}
			$item_output .= $args->after;

			/**
			 * Filters a menu item's starting output.
			 *
			 * The menu item's starting output only includes `$args->before`, the opening `<a>`,
			 * the menu item's title, the closing `</a>`, and `$args->after`. Currently, there is
			 * no filter for modifying the opening and closing `<li>` for a menu item.
			 *
			 * @param string    $item_output The menu item's starting HTML output.
			 * @param \WP_Post  $data_object Menu item data object.
			 * @param int       $depth       Depth of menu item. Used for padding.
			 * @param \stdClass $args        An object of wp_nav_menu() arguments.
			 */
			$output .= apply_filters( 'walker_nav_menu_start_el', $item_output, $data_object, $depth, $args );
		}//end if
	}

	/**
	 * Ends the element output, if needed.
	 *
	 * @see Walker::end_el()
	 * @param string    $output      Passed by reference. Used to append additional content.
	 * @param \WP_Post  $data_object Page data object. Not used.
	 * @param integer   $depth       Depth of page. Not Used.
	 * @param \stdClass $args        An object of wp_nav_menu() arguments.
	 * @return void
	 */
	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {
		$output .= '</li>';
	}

	/**
	 * Traverse elements to create list from elements.
	 *
	 * Display one element if the element doesn't have any children otherwise,
	 * display the element and its children. Will only traverse up to the max
	 * depth and no ignore elements under that depth.
	 *
	 * This method shouldn't be called directly, use the walk() method instead.
	 *
	 * @see Walker::start_el()
	 * @access public
	 * @param mixed $element           Data object.
	 * @param mixed $children_elements List of elements to continue traversing.
	 * @param mixed $max_depth         Max depth to traverse.
	 * @param mixed $depth             Depth of current element.
	 * @param mixed $args              Arguments.
	 * @param mixed $output            Passed by reference. Used to append additional content.
	 * @return void void on failure with no changes to parameters.
	 */
	public function display_element( $element, &$children_elements, $max_depth, $depth, $args, &$output ) {
		if ( ! $element ) {
			return;
		}
		$id_field = $this->db_fields['id'];
		// Display this element.
		if ( is_object( $args[0] ) ) {
			$args[0]->has_children = isset( $children_elements[ $element->$id_field ] );
		}
		$is_dropdown = isset( $children_elements[ $element->ID ] ) && 0 === $depth;
		if ( $is_dropdown ) {
			$element->classes[] = 'dropdown';
			$this->submenu_columns = count( $children_elements[ $element->ID ] );
			$this->submenu_parent  = $element instanceof \WP_Post ? $element : null;
		}

		if ( $element && ( 1 === $depth ) ) {
			$element->classes[] = 'col menu-col col-lg-3 col-md-4 col-sm-6';
		}

		parent::display_element( $element, $children_elements, $max_depth, $depth, $args, $output );
	}

	/**
	 * Menu Fallback
	 * =============
	 * If this function is assigned to the wp_nav_menu's fallback_cb variable
	 * and a menu has not been assigned to the theme location in the WordPress
	 * menu manager the function with display nothing to a non-logged in user,
	 * and will add a link to the WordPress menu manager if logged in as an admin.
	 *
	 * @param array<mixed> $args Passed from the wp_nav_menu function.
	 * @return void
	 */
	public static function fallback( $args ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		/* Get Arguments. */
		$container       = $args['container'];
		$container_id    = $args['container_id'];
		$container_class = $args['container_class'];
		$menu_class      = $args['menu_class'];
		$menu_id         = $args['menu_id'];

		if ( $container ) {
			echo '<' . esc_attr( $container );
			if ( $container_id ) {
				echo ' id="' . esc_attr( $container_id ) . '"';
			}
			if ( $container_class ) {
				echo ' class="' . sanitize_html_class( $container_class ) . '"';
			}
			echo '>';
		}
		echo '<ul';
		if ( $menu_id ) {
			echo ' id="' . esc_attr( $menu_id ) . '"';
		}
		if ( $menu_class ) {
			echo ' class="' . esc_attr( $menu_class ) . '"';
		}
		echo '>';
		echo '<li><a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '" title="">' . esc_html__( 'Add a menu', 'fold' ) . '</a></li>';
		echo '</ul>';
		if ( $container ) {
			echo '</' . esc_attr( $container ) . '>';
		}
	}
}
