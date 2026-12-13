<?php
/**
 * Tests for the Bootstrap walker classes: Walker_Bootstrap_Nav,
 * Walker_Bootstrap_Nav_Widget and Walker_Bootstrap_Comment.
 *
 * These tests need no WordPress install: tests/bootstrap.php provides
 * the Walker, Walker_Nav_Menu and Walker_Comment base classes and the
 * WordPress functions the walkers call.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for the walker classes.
 */
final class WalkersTest extends FoldTestCase {

	/**
	 * start_lvl()/end_lvl() open dropdown and inner submenus.
	 *
	 * @return void
	 */
	public function test_nav_walker_levels(): void {
		$walker      = new \Fold\Walker_Bootstrap_Nav();
		$output      = '';
		$walker->start_lvl( $output, 0 );
		$this->assertSame( '<ul role="menu" class="dropdown-menu shadow p-2">', $output );

		$output = 'prefix';
		$walker->start_lvl( $output, 1 );
		$this->assertSame( 'prefix<ul role="menu" class="inner-menu">', $output );

		$output = '';
		$walker->start_lvl( $output, 3 );
		$this->assertSame( '<ul role="menu" class="inner-menu">', $output );

		$walker->end_lvl( $output );
		$this->assertStringEndsWith( '</ul>', $output );

		$widget_output = '';
		$widget        = new \Fold\Walker_Bootstrap_Nav_Widget();
		$widget->start_lvl( $widget_output, 0 );
		$this->assertSame( '<ul role="menu" class="dropdown-menu shadow p-2">', $widget_output );
		$widget->end_lvl( $widget_output );
		$this->assertStringEndsWith( '</ul>', $widget_output );
	}

	/**
	 * end_el() closes the list item in both nav walkers.
	 *
	 * @return void
	 */
	public function test_nav_walker_end_el(): void {
		$output = '';
		( new \Fold\Walker_Bootstrap_Nav() )->end_el( $output, $this->make_menu_item() );
		$this->assertSame( '</li>', $output );

		$output = '';
		( new \Fold\Walker_Bootstrap_Nav_Widget() )->end_el( $output, $this->make_menu_item() );
		$this->assertSame( '</li>', $output );
	}

	/**
	 * start_el() renders a regular top-level item with the nav-item
	 * classes, the schema.org attributes and a plain anchor.
	 *
	 * @return void
	 */
	public function test_nav_start_el_regular_top_level_item(): void {
		$walker = new \Fold\Walker_Bootstrap_Nav();
		$output = '';
		$walker->start_el( $output, $this->make_menu_item(), 0, $this->make_menu_args() );
		$this->assertStringContainsString( '<li itemscope="itemscope" itemtype="https://www.schema.org/SiteNavigationElement"', $output );
		$this->assertStringContainsString( 'id="menu-item-10"', $output );
		$this->assertStringContainsString( 'menu-item-10 list-unstyled nav-item px-2 py-2 text-center', $output );
		$this->assertStringContainsString( '<a href="https://example.test/">Home</a>', $output );
	}

	/**
	 * start_el() marks top-level parents as dropdown toggles and adds
	 * the trailing angle icon.
	 *
	 * @return void
	 */
	public function test_nav_start_el_parent_item_is_dropdown_toggle(): void {
		$walker = new \Fold\Walker_Bootstrap_Nav();
		$output = '';
		$walker->start_el( $output, $this->make_menu_item(), 0, $this->make_menu_args( array( 'has_children' => true ) ) );
		$this->assertStringContainsString( 'dropDownT', $output );
		$this->assertStringContainsString( 'data-toggle="dropdown"', $output );
		$this->assertStringContainsString( 'aria-haspopup="true"', $output );
		$this->assertStringContainsString( 'fa-angle-double-down', $output );
	}

	/**
	 * start_el() at depth 1 applies the mega-menu column padding,
	 * submenu link classes, description and the depth-1 arrow icon.
	 *
	 * @return void
	 */
	public function test_nav_start_el_depth_one_mega_menu(): void {
		$GLOBALS['fold_stub_theme_mods'] = array( 'menu_mode' => 'mega-menu' );
		$walker                          = new \Fold\Walker_Bootstrap_Nav();
		$item                            = $this->make_menu_item( array( 'description' => 'Item description' ) );
		$output                          = '';
		$walker->start_el( $output, $item, 1, $this->make_menu_args( array( 'has_children' => true ) ) );
		$this->assertStringContainsString( 'px-1 py-1', $output );
		$this->assertStringContainsString( 'submenu-link mb-1 p-2', $output );
		$this->assertStringContainsString( 'submenu-title-link shadow-sm rounded px-1 py-2 mb-1', $output );
		$this->assertStringContainsString( '<span class="menu-item-description"><small>Item description</small></span>', $output );
		$this->assertStringContainsString( 'fa-angle-double-down', $output );
	}

	/**
	 * start_el() at depth 1 in normal-menu mode skips the mega-menu
	 * padding, and depth 2 uses the child link classes.
	 *
	 * @return void
	 */
	public function test_nav_start_el_normal_menu_and_deep_levels(): void {
		$GLOBALS['fold_stub_theme_mods'] = array( 'menu_mode' => 'normal-menu' );
		$walker                          = new \Fold\Walker_Bootstrap_Nav();
		$output                          = '';
		$walker->start_el( $output, $this->make_menu_item(), 1, $this->make_menu_args() );
		$this->assertStringNotContainsString( 'px-1 py-1', $output );

		$output = '';
		$walker->start_el( $output, $this->make_menu_item(), 2, $this->make_menu_args() );
		$this->assertStringContainsString( 'submenu-child-link shadow-sm rounded px-1 py-2 my-1', $output );
		$this->assertStringNotContainsString( 'px-2 py-2 text-center', $output );
	}

	/**
	 * start_el() adds the active class for the current menu item.
	 *
	 * @return void
	 */
	public function test_nav_start_el_current_item_is_active(): void {
		$walker = new \Fold\Walker_Bootstrap_Nav();
		$item   = $this->make_menu_item( array( 'classes' => array( 'current-menu-item' ) ) );
		$output = '';
		$walker->start_el( $output, $item, 0, $this->make_menu_args() );
		$this->assertStringContainsString( 'current-menu-item active', $output );
	}

	/**
	 * start_el() renders divider, dropdown-header and disabled items
	 * without the regular anchor markup.
	 *
	 * @return void
	 */
	public function test_nav_start_el_special_items(): void {
		$walker = new \Fold\Walker_Bootstrap_Nav();

		$output = '';
		$walker->start_el( $output, $this->make_menu_item( array( 'attr_title' => 'divider' ) ), 2, $this->make_menu_args() );
		$this->assertSame( '<li role="presentation" class="divider">', $output );

		$output = '';
		$walker->start_el( $output, $this->make_menu_item( array( 'title' => 'Divider' ) ), 2, $this->make_menu_args() );
		$this->assertSame( '<li role="presentation" class="divider">', $output );

		$output = '';
		$walker->start_el( $output, $this->make_menu_item( array( 'attr_title' => 'dropdown-header', 'title' => 'Section' ) ), 1, $this->make_menu_args() );
		$this->assertSame( '<li role="presentation" class="dropdown-header">Section', $output );

		$output = '';
		$walker->start_el( $output, $this->make_menu_item( array( 'attr_title' => 'disabled', 'title' => 'Offline' ) ), 0, $this->make_menu_args() );
		$this->assertSame( '<li role="presentation" class="disabled"><a href="#" class="navbar-link">Offline</a>', $output );
	}

	/**
	 * start_el() converts glyphicon classes to an icon span and
	 * Font Awesome classes to an icon element, stripping both from
	 * the list item classes either way.
	 *
	 * @return void
	 */
	public function test_nav_start_el_icon_classes(): void {
		$walker = new \Fold\Walker_Bootstrap_Nav();

		$item   = $this->make_menu_item( array( 'classes' => array( 'glyphicons', 'glyphicons-star' ) ) );
		$output = '';
		$walker->start_el( $output, $item, 0, $this->make_menu_args() );
		$this->assertStringContainsString( '<span class="glyphicons glyphicons-star"', $output );
		$this->assertStringNotContainsString( 'glyphicons-star', substr( $output, 0, strpos( $output, '<a' ) ) );

		$item   = $this->make_menu_item( array( 'classes' => array( 'fa', 'fa-star' ) ) );
		$output = '';
		$walker->start_el( $output, $item, 0, $this->make_menu_args() );
		$this->assertStringContainsString( '<i class="fa fa-lg fa-fw fa-star"', $output );
		$list_open = substr( $output, 0, strpos( $output, '<a' ) );
		$this->assertStringNotContainsString( 'fa-star', $list_open );
	}

	/**
	 * start_el() tolerates a missing classes array.
	 *
	 * @return void
	 */
	public function test_nav_start_el_without_classes_array(): void {
		$walker = new \Fold\Walker_Bootstrap_Nav();
		$item   = $this->make_menu_item( array( 'classes' => null ) );
		$output = '';
		$walker->start_el( $output, $item, 0, $this->make_menu_args() );
		$this->assertStringContainsString( '<a href="https://example.test/">Home</a>', $output );
	}

	/**
	 * display_element() flags dropdown parents, sets has_children on
	 * the shared args object, adds depth-1 column classes and walks
	 * the children through the parent Walker implementation.
	 *
	 * @return void
	 */
	public function test_nav_display_element_walks_children(): void {
		$walker   = new \Fold\Walker_Bootstrap_Nav();
		$args     = $this->make_menu_args();
		$parent   = $this->make_menu_item( array( 'ID' => 20, 'title' => 'Parent' ) );
		$child    = $this->make_menu_item( array( 'ID' => 21, 'title' => 'Child', 'menu_item_parent' => 20 ) );
		$children = array( 20 => array( $child ) );
		$output   = '';
		$walker->display_element( $parent, $children, 0, 0, array( $args ), $output );

		$this->assertTrue( $parent->is_dropdown );
		$this->assertContains( 'dropdown', $parent->classes );
		// The parent was rendered with has_children set (dropdown toggle
		// markup); the shared args object ends the walk reflecting the
		// last (child) element, exactly as in WordPress core.
		$this->assertStringContainsString( 'dropDownT', $output );
		$this->assertStringContainsString( 'dropdown-menu shadow p-2', $output );
		$this->assertStringContainsString( '>Parent', $output );
		$this->assertStringContainsString( '>Child', $output );
		$this->assertStringContainsString( 'col menu-col col-lg-3 col-md-4 col-sm-6', $output );
		$this->assertStringEndsWith( '</li>', $output );

		$output = '';
		$walker->display_element( null, $children, 0, 0, array( $args ), $output );
		$this->assertSame( '', $output );
	}

	/**
	 * fallback() prints nothing for visitors who cannot edit theme
	 * options and the "add a menu" container for admins.
	 *
	 * @return void
	 */
	public function test_nav_fallback(): void {
		$args = array(
			'container'       => 'div',
			'container_id'    => 'menu-container',
			'container_class' => 'menu-wrapper',
			'menu_class'      => 'nav-menu',
			'menu_id'         => 'main-menu',
		);

		$GLOBALS['fold_stub_current_user_can'] = false;
		$output                                = $this->capture_output(
			function () use ( $args ) {
				\Fold\Walker_Bootstrap_Nav::fallback( $args );
			}
		);
		$this->assertSame( '', $output );

		$GLOBALS['fold_stub_current_user_can'] = true;
		$output                                = $this->capture_output(
			function () use ( $args ) {
				\Fold\Walker_Bootstrap_Nav::fallback( $args );
			}
		);
		$this->assertStringContainsString( '<div id="menu-container" class="menu-wrapper">', $output );
		$this->assertStringContainsString( '<ul id="main-menu" class="nav-menu">', $output );
		$this->assertStringContainsString( 'https://example.test/wp-admin/nav-menus.php', $output );
		$this->assertStringContainsString( 'Add a menu', $output );
		$this->assertStringEndsWith( '</div>', $output );

		$bare = array(
			'container'       => '',
			'container_id'    => '',
			'container_class' => '',
			'menu_class'      => '',
			'menu_id'         => '',
		);
		$output = $this->capture_output(
			function () use ( $bare ) {
				\Fold\Walker_Bootstrap_Nav_Widget::fallback( $bare );
			}
		);
		$this->assertStringContainsString( '<ul>', $output );
		$this->assertStringContainsString( 'Add a menu', $output );
		$this->assertStringNotContainsString( '</div>', $output );
	}

	/**
	 * The widget walker renders regular items with its shadow/nav-link
	 * anchor classes and dropdown toggles at the top level.
	 *
	 * @return void
	 */
	public function test_widget_start_el_regular_and_parent_items(): void {
		$walker = new \Fold\Walker_Bootstrap_Nav_Widget();
		$output = '';
		$walker->start_el( $output, $this->make_menu_item(), 0, $this->make_menu_args() );
		$this->assertStringContainsString( 'class="shadow-sm rounded mb-1nav-link"', $output );
		$this->assertStringContainsString( '<a href="https://example.test/"', $output );

		$output = '';
		$walker->start_el( $output, $this->make_menu_item(), 0, $this->make_menu_args( array( 'has_children' => true ) ) );
		$this->assertStringContainsString( 'dropDownT nav-link', $output );
		$this->assertStringContainsString( 'data-toggle="dropdown"', $output );

		$output = '';
		$walker->start_el( $output, $this->make_menu_item( array( 'description' => 'Widget description' ) ), 1, $this->make_menu_args() );
		$this->assertStringContainsString( 'submenu-title-link', $output );
		$this->assertStringContainsString( '<span class="menu-item-description"><small>Widget description</small></span>', $output );
	}

	/**
	 * The widget walker shares the special-item rendering of the main
	 * nav walker.
	 *
	 * @return void
	 */
	public function test_widget_start_el_special_items(): void {
		$walker = new \Fold\Walker_Bootstrap_Nav_Widget();
		$output = '';
		$walker->start_el( $output, $this->make_menu_item( array( 'attr_title' => 'divider' ) ), 2, $this->make_menu_args() );
		$this->assertSame( '<li role="presentation" class="divider">', $output );

		$output = '';
		$walker->start_el( $output, $this->make_menu_item( array( 'attr_title' => 'disabled', 'title' => 'Soon' ) ), 0, $this->make_menu_args() );
		$this->assertStringContainsString( 'class="disabled"', $output );
	}

	/**
	 * The widget walker's display_element() flags dropdowns and
	 * walks children like the main nav walker.
	 *
	 * @return void
	 */
	public function test_widget_display_element(): void {
		$walker   = new \Fold\Walker_Bootstrap_Nav_Widget();
		$args     = $this->make_menu_args();
		$parent   = $this->make_menu_item( array( 'ID' => 30, 'title' => 'Widget Parent' ) );
		$child    = $this->make_menu_item( array( 'ID' => 31, 'title' => 'Widget Child', 'menu_item_parent' => 30 ) );
		$children = array( 30 => array( $child ) );
		$output   = '';
		$walker->display_element( $parent, $children, 0, 0, array( $args ), $output );
		$this->assertTrue( $parent->is_dropdown );
		$this->assertStringContainsString( 'dropDownT', $output );
		$this->assertStringContainsString( '>Widget Parent', $output );
		$this->assertStringContainsString( '>Widget Child', $output );
	}

	/**
	 * Walker_Bootstrap_Comment renders HTML5 comments through the
	 * Walker_Comment start_el() dispatch: avatar, author, time,
	 * text, reply and edit links. Asserted via output capture
	 * because html5_comment() echoes instead of appending.
	 *
	 * @return void
	 */
	public function test_comment_walker_html5_markup(): void {
		$walker = new \Fold\Walker_Bootstrap_Comment();

		$comment                    = new \stdClass();
		$comment->comment_approved  = '1';
		$args                       = array(
			'format'      => 'html5',
			'style'       => 'li',
			'avatar_size' => 32,
			'max_depth'   => 5,
		);
		$html = $this->capture_output(
			function () use ( $walker, $comment, $args ) {
				$walker->has_children = true;
				$echo_output          = '';
				$walker->start_el( $echo_output, $comment, 1, $args );
			}
		);
		$this->assertStringContainsString( '<li id="comment-1"', $html );
		$this->assertStringContainsString( 'class="comment parent"', $html );
		$this->assertStringContainsString( '<img src="https://example.test/avatar.png"', $html );
		$this->assertStringContainsString( 'class="rounded shadow"', $html );
		$this->assertStringContainsString( '<b class="fn">', $html );
		$this->assertStringContainsString( 'Comment Author', $html );
		$this->assertStringContainsString( 'datetime="2026-01-01T11:00:00+00:00"', $html );
		$this->assertStringContainsString( 'January 1, 2026 at 11:00:00', $html );
		$this->assertStringContainsString( '<p>Comment body text</p>', $html );
		$this->assertStringContainsString( 'comment-reply-link', $html );
		$this->assertStringContainsString( 'Edit', $html );
		$this->assertStringNotContainsString( 'awaiting moderation', $html );
	}

	/**
	 * The comment walker uses a div tag for the div style, skips the
	 * avatar at size 0 and shows the moderation notice for
	 * unapproved comments.
	 *
	 * @return void
	 */
	public function test_comment_walker_div_style_and_moderation(): void {
		$walker = new \Fold\Walker_Bootstrap_Comment();

		$comment                   = new \stdClass();
		$comment->comment_approved = '0';
		$args                      = array(
			'format'      => 'html5',
			'style'       => 'div',
			'avatar_size' => 0,
			'max_depth'   => 3,
		);
		$html = $this->capture_output(
			function () use ( $walker, $comment, $args ) {
				$walker->has_children = false;
				$echo_output          = '';
				$walker->start_el( $echo_output, $comment, 0, $args );
			}
		);
		$this->assertStringContainsString( '<div id="comment-1"', $html );
		$this->assertStringNotContainsString( '<img src="https://example.test/avatar.png"', $html );
		$this->assertStringContainsString( 'Your comment is awaiting moderation.', $html );
	}

	/**
	 * With WP Parsidate active and Persian dates enabled, the comment
	 * walker still renders the converted time string.
	 *
	 * @return void
	 */
	public function test_comment_walker_persian_date_branch(): void {
		$GLOBALS['fold_stub_options']['active_plugins'] = array( 'wp-parsidate/wp-parsidate.php' );
		$GLOBALS['wpp_settings']                        = array( 'persian_date' => 'enable' );
		$walker                                         = new \Fold\Walker_Bootstrap_Comment();
		$comment                                        = new \stdClass();
		$comment->comment_approved                      = '1';
		$args                                           = array(
			'format'      => 'html5',
			'style'       => 'li',
			'avatar_size' => 0,
			'max_depth'   => 2,
		);
		$html = $this->capture_output(
			function () use ( $walker, $comment, $args ) {
				$echo_output = '';
				$walker->start_el( $echo_output, $comment, 0, $args );
			}
		);
		$this->assertStringContainsString( 'datetime="', $html );
		$this->assertStringContainsString( 'January 1, 2026 at 11:00:00', $html );
	}
}
