<?php
/**
 * Search form (ADR-0042): used by get_search_form(), so by the Search widget, the 404 page and
 * empty search results. The input and an icon button sit in one rounded field; the label stays
 * for screen readers.
 *
 * @package Fold
 */

$fold_search_id    = wp_unique_id( 'fold-search-' );
$fold_search_label = isset( $args['aria_label'] ) && is_string( $args['aria_label'] ) && '' !== $args['aria_label'] ? $args['aria_label'] : '';
?>
<form role="search" method="get" class="search-form fold-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo '' !== $fold_search_label ? ' aria-label="' . esc_attr( $fold_search_label ) . '"' : ''; ?>>
	<label class="visually-hidden" for="<?php echo esc_attr( $fold_search_id ); ?>"><?php esc_html_e( 'Search for:', 'fold' ); ?></label>
	<div class="fold-search-field">
		<input type="search" id="<?php echo esc_attr( $fold_search_id ); ?>" class="search-field" dir="auto" placeholder="<?php esc_attr_e( 'Search...', 'fold' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" name="s" />
		<button type="submit" class="search-submit" aria-label="<?php esc_attr_e( 'Search', 'fold' ); ?>"><i class="fas fa-search" aria-hidden="true"></i></button>
	</div>
</form>
