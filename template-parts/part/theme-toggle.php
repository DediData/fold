<?php
/**
 * Color-mode toggle (ADR-0089): a compact icon button in the header bar ("bar" next to search on wide
 * screens, "phone" in the phone bar) or, when no header bar is printed, the fixed "floating" fallback.
 * Printed only when visitors may switch modes (Customizer: Default Light/Dark - User Switchable).
 * The front-end script binds every `.theme-toggle` and keeps their `aria-pressed` in step.
 *
 * @package Fold
 */

$fold_toggle_mode = get_theme_mod( 'bootstrap_theme', 'light' );
if ( 'light' !== $fold_toggle_mode && 'dark' !== $fold_toggle_mode ) {
	return;
}
$fold_toggle_variant = isset( $args['variant'] ) && in_array( $args['variant'], array( 'bar', 'phone', 'floating' ), true ) ? $args['variant'] : 'floating';
if ( 'floating' === $fold_toggle_variant ) {
	if ( \Fold\Template_Tags::$theme_toggle_in_header ) {
		return;
	}
} else {
	\Fold\Template_Tags::$theme_toggle_in_header = true;
}
$fold_toggle_classes = array(
	'bar'      => 'theme-toggle fold-theme-toggle-bar fold-theme-toggle-wide',
	'phone'    => 'theme-toggle fold-theme-toggle-bar fold-theme-toggle-phone',
	'floating' => 'theme-toggle',
);
?>
<button type="button"<?php echo 'floating' === $fold_toggle_variant ? ' id="theme-toggle"' : ''; ?> class="<?php echo esc_attr( $fold_toggle_classes[ $fold_toggle_variant ] ); ?>" aria-label="<?php esc_attr_e( 'Toggle color theme', 'fold' ); ?>" aria-pressed="false"><i class="fas fa-moon" aria-hidden="true"></i><i class="fas fa-sun" aria-hidden="true"></i></button>
