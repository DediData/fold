<?php
/**
 * Sidebar Registration Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Sidebar_Registration
 */
final class Sidebar_Registration {

	/**
	 * Register widget area.
	 *
	 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
	 * @return void Return
	 */
	public function register_sidebars(): void {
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
		register_sidebar(
			array(
				'name'          => esc_html__( 'Popup Window', 'fold' ),
				'id'            => 'popup-modal',
				'description'   => esc_html__( 'Add widgets here to appear in automatic popup window when your site loads in first view.', 'fold' ),
				'before_widget' => '<div class="modal-body">',
				'after_widget'  => '</div>',
				'before_title'  => '<div class="modal-header"><h5 class="modal-title">',
				'after_title'   => '</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="' . esc_attr__( 'Close', 'fold' ) . '"></button></div>',
			)
		);
	}
}
