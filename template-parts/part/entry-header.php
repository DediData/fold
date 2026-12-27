<?php
/**
 * Part for displaying Entry Header
 *
 * @package Fold
 */

?>
<header class="entry-header">
	<div class="row">
	<?php
	if ( is_archive() || is_front_page() || is_home() || is_search() || is_single() || is_page() ) {
		?>
		<div class="col <?php echo is_archive() ? 'float-start' : 'col-12'; ?>">
			<?php
			$icons     = FOLD()::get_post_icon();
			$id_number = get_the_ID();
			$id_number = is_int( $id_number ) ? $id_number : 0;
			if ( is_single() || is_page() ) {
				echo '<h1 class="entry-title">' . wp_kses( $icons, \Fold\Template_Tags::icon_allowed_html() ) . esc_html( get_the_title() ) . '</h1>';
			} else {
				$permalink = get_permalink();
				$permalink = is_string( $permalink ) ? $permalink : '';
				echo '<h2 class="entry-title text-start">' . wp_kses( $icons, \Fold\Template_Tags::icon_allowed_html() ) . '<a href="' . esc_url( $permalink ) . '" title="' . esc_attr( get_the_title() ) . '" rel="bookmark">' . esc_html( get_the_title() ) . '</a></h2>';
			}
			?>
		</div>
		<?php
		// Free archives use WordPress's date order; Pro answers `fold_archive_orderby` with its own order so the
		// header shows the matching meta. Core reads no Pro data (ADR-0066).
		$orderby_value = apply_filters( 'fold_archive_orderby', 'date-desc' );
		$orderby_value = is_string( $orderby_value ) && in_array( $orderby_value, array( 'date-desc', 'date-asc', 'comment-count', 'title', 'author', 'modified', 'visit' ), true ) ? $orderby_value : 'date-desc';
		$visit_count = ( is_archive() && ! is_tag() && 'visit' === $orderby_value ) ? \Fold\Template_Tags::visit_count( $id_number ) : '';
		if ( '' !== $visit_count ) {
			?>
			<div class="header-item total-hits col-auto">
				<i class="fas fa-bar-chart fa-lg" title="<?php esc_attr_e( 'Total Hits', 'fold' ); ?>" aria-hidden="true"></i>
				<span class="stat-hits" title="<?php esc_attr_e( 'Total Hits', 'fold' ); ?>">
				<?php echo esc_html( $visit_count ); ?>
				</span>
			</div>
			<?php
		}
		if ( ( is_archive() && ! is_tag() ) && isset( $orderby_value ) && ( 'date-desc' === $orderby_value || 'date-asc' === $orderby_value ) ) {
			?>
			<div class="header-item created-on col-auto">
				<?php FOLD()::posted_on(); ?>
			</div>
			<?php
		}
		if ( ( is_archive() && ! is_tag() ) && isset( $orderby_value ) && 'modified' === $orderby_value ) {
			?>
			<div class="header-item modified-on col-auto">
				<?php FOLD()::modified_on(); ?>
			</div>
			<?php
		}
		// An author without a display name would leave an empty link (R16).
		if ( ( is_archive() && ! is_tag() ) && isset( $orderby_value ) && 'author' === $orderby_value && '' !== get_the_author() ) {
			$author_meta_id = intval( get_the_author_meta( 'ID' ) );
			?>
			<div class="header-item author-name col-auto">
				<i class="fas fa-user fa-lg" title="<?php esc_attr_e( 'Author', 'fold' ); ?>" aria-hidden="true"></i>
				<span class="author" title="<?php esc_attr_e( 'Author', 'fold' ); ?>">
					<a class="url fn n" href="<?php echo esc_url( get_author_posts_url( $author_meta_id ) ); ?>"><?php echo esc_html( get_the_author() ); ?></a>
				</span>
			</div>
			<?php
		}
		if ( comments_open( $id_number ) && is_archive() && isset( $orderby_value ) && 'comment-count' === $orderby_value ) {
			?>
			<div class="header-item comments-number col-auto">
				<i class="fas fa-comments fa-lg" title="<?php esc_attr_e( 'Comments Number', 'fold' ); ?>" aria-hidden="true"></i>
				<span class="comments-count" title="<?php esc_attr_e( 'Comments Number', 'fold' ); ?>">
					<?php
					$comments_number = get_comments_number();
					$comments_number = (string) $comments_number;
					echo esc_html( $comments_number );
					?>
				</span>
			</div>
			<?php
		}
	}//end if
	?>
	</div>
</header>
