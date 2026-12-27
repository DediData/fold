<?php
/**
 * Part for displaying Popup Login
 *
 * @package Fold
 */

if ( \Fold\Template_Tags::login_link_available() ) {
	$login_link_texts            = FOLD()::login_link_texts();
	$login_link_text             = get_theme_mod( 'login_link_text', 'Login' );
	$login_link_text             = is_string( $login_link_text ) ? $login_link_text : 'Login';
	$theme_mod_login_form_system = get_theme_mod( 'login_form_system', 'WordPress' );
	$login_link_text_value       = array_key_exists( $login_link_text, $login_link_texts ) ? $login_link_texts[ $login_link_text ] : '';
	$login_link_text_value       = is_string( $login_link_text_value ) ? $login_link_text_value : '';

	if ( 'WordPress' === $theme_mod_login_form_system ) {
		?>
		<div class="main-box modal fade transition" style="top: 20%;" id="popup-login" role="dialog" tabindex="-1" aria-labelledby="popup-login-label" aria-hidden="true">
			<div class="modal-dialog shadow" role="document" style="max-width: 400px;">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="popup-login-label"><?php echo esc_html( $login_link_text_value ); ?></h5>
						<?php // Mouse shortcut only; keyboard and screen-reader users get the single "Close" button in the footer (and Escape). ?>
						<button type="button" class="btn-close" data-bs-dismiss="modal" tabindex="-1" aria-hidden="true"></button>
					</div>
					<div class="modal-body">
						<form id="login-form" data-toggle="validator" method="post" action="<?php echo esc_url( wp_login_url() ); ?>">
							<div class="form-group has-feedback mb-3">
								<div class="input-group">
									<label class="screen-reader-text" for="login-username"><?php esc_html_e( 'Username or Email Address', 'fold' ); ?></label>
									<span class="input-group-text input-group-addon" aria-hidden="true"><i class="fas fa-at fa-lg"></i></span>
									<input id="login-username" dir="ltr" type="text" class="form-control" name="log" autocomplete="username"
										placeholder="<?php esc_attr_e( 'Username or Email Address', 'fold' ); ?>" required="required" data-error="<?php esc_attr_e( 'Please enter your username or email address!', 'fold' ); ?>" />
								</div>
								<span class="fas form-control-feedback" aria-hidden="true"></span>
								<div class="help-block with-errors"></div>
							</div>
							<div class="form-group has-feedback mb-3">
								<div class="input-group">
									<label class="screen-reader-text" for="login-password"><?php esc_html_e( 'Password', 'fold' ); ?></label>
									<span class="input-group-text input-group-addon" aria-hidden="true"><i class="fas fa-key fa-lg"></i></span>
									<input id="login-password" dir="ltr" type="password" class="form-control" name="pwd" autocomplete="current-password"
										placeholder="<?php esc_attr_e( 'Password', 'fold' ); ?>"  required="required" data-error="<?php esc_attr_e( 'Please enter your password!', 'fold' ); ?>" />
								</div>
								<span class="fas form-control-feedback" aria-hidden="true"></span>
								<div class="help-block with-errors"></div>
							</div>
							<div class="text-center form-group">
									<input type="submit" class="btn btn-primary" value="<?php esc_attr_e( 'Login', 'fold' ); ?>" />&nbsp;
									<?php
									$option_users_can_register = is_multisite()
										? in_array( get_site_option( 'registration', 'none' ), array( 'user', 'blog', 'all' ), true )
										: get_option( 'users_can_register' );
									if ( $option_users_can_register ) {
										?>
									<a class="btn btn-success" href="<?php echo esc_url( wp_registration_url() ); ?>" rel="nofollow"><?php esc_html_e( 'Register!', 'fold' ); ?></a>&nbsp;
										<?php
									}
									?>
									<a class="btn btn-warning"  rel="nofollow" href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Forgot Password?', 'fold' ); ?></a>&nbsp;
							</div>
						</form>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Close', 'fold' ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php
	} elseif ( 'WooCommerce' === $theme_mod_login_form_system ) {
		$woocommerce_account_url       = \Fold\Template_Tags::woocommerce_account_url();
		$woocommerce_account_url_valid = '' !== $woocommerce_account_url;
		$woocommerce_lost_password_url = $woocommerce_account_url_valid ? wc_get_endpoint_url( 'lost-password', '', $woocommerce_account_url ) : '';
		$woocommerce_lost_password_url = is_string( $woocommerce_lost_password_url ) ? $woocommerce_lost_password_url : '';
		$woocommerce_registration_enabled = 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
		if ( $woocommerce_account_url_valid ) {
		?>
		<div class="main-box modal fade transition" style="top: 20%;" id="popup-login" role="dialog" tabindex="-1" aria-labelledby="popup-login-label" aria-hidden="true">
			<div class="modal-dialog shadow" role="document" style="max-width: 400px;">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="popup-login-label"><?php echo esc_html( $login_link_text_value ); ?></h5>
						<?php // Mouse shortcut only; keyboard and screen-reader users get the single "Close" button in the footer (and Escape). ?>
						<button type="button" class="btn-close" data-bs-dismiss="modal" tabindex="-1" aria-hidden="true"></button>
					</div>
					<div class="modal-body">
						<form id="login-form" data-toggle="validator" method="post" action="<?php echo esc_url( $woocommerce_account_url ); ?>">
							<div class="form-group has-feedback mb-3">
								<div class="input-group">
									<label class="screen-reader-text" for="username"><?php esc_html_e( 'Username or email address', 'fold' ); ?></label>
									<span class="input-group-text input-group-addon" aria-hidden="true"><i class="fas fa-at fa-lg"></i></span>
									<input id="username" dir="ltr" type="text" class="form-control" name="username" autocomplete="username"
										placeholder="<?php esc_attr_e( 'Username or email address', 'fold' ); ?>" required="required" data-error="<?php esc_attr_e( 'Please enter your username or email address!', 'fold' ); ?>" />
								</div>
								<span class="fas form-control-feedback" aria-hidden="true"></span>
								<div class="help-block with-errors"></div>
							</div>
							<div class="form-group has-feedback mb-3">
								<div class="input-group">
									<label class="screen-reader-text" for="password"><?php esc_html_e( 'Password', 'fold' ); ?></label>
									<span class="input-group-text input-group-addon" aria-hidden="true"><i class="fas fa-key fa-lg"></i></span>
									<input id="password" dir="ltr" type="password" class="form-control" name="password" autocomplete="current-password"
										placeholder="<?php esc_attr_e( 'Password', 'fold' ); ?>"  required="required" data-error="<?php esc_attr_e( 'Please enter your password!', 'fold' ); ?>" />
								</div>
								<span class="fas form-control-feedback" aria-hidden="true"></span>
								<div class="help-block with-errors"></div>
							</div>
							<div class="text-center form-group">
									<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
									<input type="submit" name="login" class="btn btn-primary" value="<?php esc_attr_e( 'Login', 'fold' ); ?>" />&nbsp;
									<?php if ( $woocommerce_registration_enabled ) { ?>
									<a class="btn btn-success" href="<?php echo esc_url( $woocommerce_account_url ); ?>" rel="nofollow"><?php esc_html_e( 'Register!', 'fold' ); ?></a>&nbsp;
									<?php } ?>
									<a class="btn btn-warning"  rel="nofollow" href="<?php echo esc_url( $woocommerce_lost_password_url ); ?>"><?php esc_html_e( 'Forgot Password?', 'fold' ); ?></a>&nbsp;
							</div>
						</form>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Close', 'fold' ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php
		}
	} else {
		/**
		 * Prints the login popup of another login system (Pro, ADR-0063).
		 *
		 * @param string $system     Login form system.
		 * @param string $link_label Login link text.
		 */
		do_action( 'fold_popup_login', is_string( $theme_mod_login_form_system ) ? $theme_mod_login_form_system : '', $login_link_text_value );
	}//end if
}//end if
