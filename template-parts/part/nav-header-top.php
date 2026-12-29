<?php
/**
 * Part for displaying Header Top
 *
 * @package Fold
 */

$theme_mod_display_search_icon = get_theme_mod( 'display_search_icon', 'yes' );
$theme_mod_display_cart_icon   = get_theme_mod( 'display_cart_icon', 'yes' );
$can_display_login_link        = \Fold\Template_Tags::login_link_available();

if ( has_nav_menu( 'primary' ) || has_nav_menu( 'top-menu-side' ) || $can_display_login_link || 'yes' === $theme_mod_display_search_icon || 'yes' === $theme_mod_display_cart_icon || is_customize_preview() ) {
	$menu_mode = get_theme_mod( 'menu_mode', 'mega-menu' );
	if ( false === in_array( $menu_mode, array( 'mega-menu', 'normal-menu' ), true ) ) {
		$menu_mode = 'mega-menu';
	}
	?>
	<nav aria-label="<?php esc_attr_e( 'Primary navigation', 'fold' ); ?>" id="top-menu" class="top-menu navbar navbar-expand-md fixed-top transition in-top" style="top: auto;">
		<div class="container-fluid">
			<a class="navbar-brand fold-bar-brand d-flex d-md-none" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
				<?php
				if ( has_custom_logo() ) {
					$fold_logo_id = absint( get_theme_mod( 'custom_logo' ) );
					echo wp_get_attachment_image(
						$fold_logo_id,
						'thumbnail',
						false,
						array(
							'class'   => 'fold-bar-logo',
							'alt'     => '',
							'loading' => 'eager',
						)
					);
				} else {
					?>
					<i class="fas fa-home fa-lg" aria-hidden="true"></i>
					<?php
				}
				?>
				<?php // On the front page the header image already shows the site name: keep it for screen readers only (ADR-0097). ?>
				<span class="fold-bar-title<?php echo is_front_page() ? ' visually-hidden' : ''; ?>"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
			</a>
			<div class="fold-bar-actions d-flex d-md-none align-items-center">
				<?php if ( 'yes' === $theme_mod_display_search_icon ) { ?>
				<button type="button" class="fold-bar-button fold-bar-search" aria-label="<?php esc_attr_e( 'Search', 'fold' ); ?>" aria-controls="searchModal" data-bs-toggle="modal" data-bs-target="#searchModal" aria-haspopup="dialog"><i class="fas fa-lg fa-search" aria-hidden="true"></i></button>
				<?php } ?>
				<?php get_template_part( 'template-parts/part/theme-toggle', null, array( 'variant' => 'phone' ) ); ?>
				<button class="navbar-toggler fold-bar-button" type="button" data-fold-drawer="top-navbar-collapse" aria-controls="top-navbar-collapse" aria-expanded="false" aria-label="<?php esc_attr_e( 'Toggle navigation', 'fold' ); ?>">
					<span class="navbar-toggler-icon"></span>
				</button>
			</div>
			<div id="top-navbar-collapse" class="collapse navbar-collapse fold-drawer">
				<div class="fold-drawer-head d-md-none">
					<span class="fold-drawer-title"><?php esc_html_e( 'Menu', 'fold' ); ?></span>
					<button type="button" class="fold-drawer-close fold-bar-button" aria-label="<?php esc_attr_e( 'Close menu', 'fold' ); ?>"><i class="fas fa-xmark fa-lg" aria-hidden="true"></i></button>
				</div>
				<?php if ( 'yes' === $theme_mod_display_search_icon ) { ?>
				<?php // Without JavaScript the search popup cannot open: a plain search form takes its place (ADR-0103). ?>
				<noscript><div class="fold-nojs-search fold-nojs-search-phone d-md-none"><?php get_search_form( array( 'aria_label' => __( 'Header search', 'fold' ) ) ); ?></div></noscript>
				<?php } ?>
				<div id="first-header-bar" class="header-bar d-flex justify-content-center align-items-center bg-gradient transition">
					<a class="navbar-brand d-none d-md-block" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" title="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"><i class="fas fa-home fa-lg" aria-hidden="true"></i></a>
					<?php
					wp_nav_menu(
						array(
							'theme_location'  => 'primary',
							'depth'           => 3,
							'menu_class'      => $menu_mode . ' navbar-nav mx-2',
							'menu_id'         => '',
							'container'       => '',
							'container_class' => '',
							'container_id'    => '',
							'fallback_cb'     => '\Fold\Walker_Bootstrap_Nav::fallback',
							'walker'          => new \Fold\Walker_Bootstrap_Nav(),
						)
					);
					?>
				</div>
				<div id="header-logo" class="px-4 position-relative d-none d-lg-block">
				<?php
				if ( has_custom_logo() ) {
					the_custom_logo();
				}
				?>
				</div>
				<div id="second-header-bar" class="header-bar d-flex justify-content-center align-items-center navbar-nav bg-gradient transition">
					<?php
					wp_nav_menu(
						array(
							'theme_location'  => 'top-menu-side',
							'depth'           => 3,
							'menu_class'      => $menu_mode . ' navbar-nav mx-2',
							'menu_id'         => '',
							'container'       => '',
							'container_class' => '',
							'container_id'    => '',
							'fallback_cb'     => '\Fold\Walker_Bootstrap_Nav::fallback',
							'walker'          => new \Fold\Walker_Bootstrap_Nav(),
						)
					);

					$woocommerce = class_exists( 'WooCommerce' ) && function_exists( 'WC' ) ? WC() : null;
					if (
						'yes' === $theme_mod_display_cart_icon &&
						is_object( $woocommerce ) &&
						isset( $woocommerce->cart ) &&
						is_object( $woocommerce->cart ) &&
						is_callable( array( $woocommerce->cart, 'get_cart_contents_count' ) ) &&
						function_exists( 'wc_get_cart_url' )
					) {
						$cart_count = $woocommerce->cart->get_cart_contents_count();
						$cart_url   = wc_get_cart_url();
						?>
						<a id="cart-item" class="menu-item float-end px-3 py-2 cart-icon-link position-relative no-prefetch" href="<?php echo esc_url( $cart_url ); ?>" title="<?php esc_attr_e( 'View Cart', 'fold' ); ?>">
							<span class="visually-hidden"><?php esc_html_e( 'View Cart', 'fold' ); ?></span>
							<i class="fas fa-lg fa-shopping-cart" aria-hidden="true"></i>
							<span class="position-absolute translate-middle badge rounded-pill bg-danger cart-count<?php echo $cart_count > 0 ? '' : ' d-none'; ?>" data-cart-count="<?php echo esc_attr( (string) $cart_count ); ?>" data-cart-announcement="<?php echo esc_attr( $cart_count > 0 ? sprintf( /* translators: %s: number of items in the cart. */ _n( '%s item in cart', '%s items in cart', $cart_count, 'fold' ), number_format_i18n( $cart_count ) ) : __( 'Your cart is empty', 'fold' ) ); ?>">
								<?php echo $cart_count > 0 ? esc_html( strval( $cart_count ) ) : ''; ?>
							</span>
						</a>
						<span id="cart-count-announcement" class="visually-hidden" aria-live="polite" aria-atomic="true"></span>
						<?php
					}
					if ( 'yes' === $theme_mod_display_search_icon ) {
						?>
						<button type="button" id="search-item" class="menu-item float-end p-2 btn btn-link text-decoration-none border-0 bg-transparent" aria-label="<?php esc_attr_e( 'Search', 'fold' ); ?>" aria-controls="searchModal" data-bs-toggle="modal" data-bs-target="#searchModal" aria-haspopup="dialog">
							<i class="fas fa-lg fa-search" aria-hidden="true"></i>
						</button>
						<?php
						// Without JavaScript the search popup cannot open: a plain search form takes its place (ADR-0103).
						echo '<noscript><div class="fold-nojs-search fold-nojs-search-bar d-none d-md-block">';
						get_search_form( array( 'aria_label' => __( 'Header search', 'fold' ) ) );
						echo '</div></noscript>';
					}

					get_template_part( 'template-parts/part/theme-toggle', null, array( 'variant' => 'bar' ) );

					if ( $can_display_login_link ) {
						$login_link_texts                = FOLD()::login_link_texts();
						$theme_mod_login_link_text       = get_theme_mod( 'login_link_text', 'Login' );
						$theme_mod_login_link_text       = is_string( $theme_mod_login_link_text ) ? $theme_mod_login_link_text : '';
						$theme_mod_login_link_text_value = array_key_exists( $theme_mod_login_link_text, $login_link_texts ) ? $login_link_texts[ $theme_mod_login_link_text ] : '';
						$theme_mod_login_link_text_value = is_string( $theme_mod_login_link_text_value ) ? $theme_mod_login_link_text_value : '';
						?>
						<button type="button" id="login-menu-item" class="menu-item float-end p-2 btn btn-link text-decoration-none border-0 bg-transparent" aria-label="<?php echo esc_attr( $theme_mod_login_link_text_value ); ?>" aria-controls="popup-login" data-bs-toggle="modal" data-bs-target="#popup-login" aria-haspopup="dialog">
							<i class="fas fa-lg fa-user" aria-hidden="true"></i>&nbsp;<?php echo esc_html( $theme_mod_login_link_text_value ); ?>
						</button>
						<?php
					}
					?>
				</div>
			</div>
		</div>
	</nav>
	<?php
}//end if
