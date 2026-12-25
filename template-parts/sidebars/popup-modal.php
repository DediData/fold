<?php
/**
 * Part for displaying Popup Widget
 *
 * @package Fold
 */

$can_render_popup = ( current_user_can( 'manage_options' ) && 'yes' === get_theme_mod( 'popup_window', 'no' ) ) || is_front_page() || is_home();
if ( is_active_sidebar( 'popup-modal' ) ) { ?>
	<div class="main-box modal fade" style="top: 20%;" id="widgetModal" role="dialog" tabindex="-1" aria-label="<?php esc_attr_e( 'Popup Widget', 'fold' ); ?>" aria-hidden="true" data-force-popup="<?php echo esc_attr( $can_render_popup ? '1' : '0' ); ?>">
		<div class="modal-dialog shadow" role="document">
			<div class="modal-content">
				<?php dynamic_sidebar( 'popup-modal' ); ?>
			</div>
		</div>
	</div>
	<?php
}
