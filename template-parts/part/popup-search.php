<?php
/**
 * Part for displaying Popup Search
 *
 * @package Fold
 */

?>
<div class="modal fade transition" id="searchModal" tabindex="-1" aria-labelledby="search-modal-label" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content bg-transparent border-0 shadow-none">
			<div class="modal-body text-center">
				<span id="search-modal-label" class="visually-hidden"><?php esc_html_e( 'Search', 'fold' ); ?></span>
				<?php get_search_form( array( 'fold_variant' => 'popup' ) ); ?>
			</div>
		</div>
	</div>
</div>
