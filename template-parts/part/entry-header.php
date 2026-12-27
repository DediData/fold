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
		$cat_data             = array();
		$cat_data['order-by'] = '';
		if ( is_category() ) {
			$category             = get_queried_object();
			$category_id          = $category instanceof WP_Term ? $category->term_id : 0;
			$cat_data             = get_option( "taxonomy_$category_id" );
			$cat_data             = is_array( $cat_data ) ? $cat_data : array();
			$cat_data['order-by'] = array_key_exists( 'order-by', $cat_data ) && is_string( $cat_data['order-by'] ) ? $cat_data['order-by'] : '';
		}
		$options_values = array(
			'date-desc'     => esc_html__( 'New Items', 'fold' ),
			'date-asc'      => esc_html__( 'Old Items', 'fold' ),
			'comment-count' => esc_html__( 'Most Comments', 'fold' ),
			'title'         => esc_html__( 'Title', 'fold' ),
			'author'        => esc_html__( 'Author', 'fold' ),
			'modified'      => esc_html__( 'New Modifications', 'fold' ),
		);
		if ( function_exists( 'wp_statistics_pages' ) ) {
			$options_values['visit'] = esc_html__( 'Most Visits', 'fold' );
		}
		$get_ordered_by                     = filter_input( \INPUT_GET, 'ordered-by', \FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		$get_ordered_by                     = is_string( $get_ordered_by ) ? wp_unslash( $get_ordered_by ) : '';
		$theme_mod_default_category_orderby = get_theme_mod( 'default_category_orderby', 'date-desc' );
		$theme_mod_default_category_orderby = is_string( $theme_mod_default_category_orderby ) ? $theme_mod_default_category_orderby : '';
		if ( array_key_exists( $get_ordered_by, $options_values ) ) {
			$orderby_value = $get_ordered_by;
		} elseif ( isset( $cat_data['order-by'] ) && array_key_exists( $cat_data['order-by'], $options_values ) ) {
			$orderby_value = $cat_data['order-by'];
		} elseif ( is_category() && array_key_exists( $theme_mod_default_category_orderby, $options_values ) ) {
			$orderby_value = $theme_mod_default_category_orderby;
		} else {
			$orderby_value = 'date-desc';
		}
		if ( ( is_archive() && ! is_tag() ) && function_exists( 'wp_statistics_pages' ) && (bool) get_theme_mod( 'display_visits', 'true' ) && isset( $orderby_value ) && 'visit' === $orderby_value ) {
			?>
			<div class="header-item total-hits col-auto">
				<i class="fas fa-bar-chart fa-lg" title="<?php esc_attr_e( 'Total Hits', 'fold' ); ?>" aria-hidden="true"></i>
				<span class="stat-hits" title="<?php esc_attr_e( 'Total Hits', 'fold' ); ?>">
				<?php
				$total_page_view = wp_statistics_pages( 'total', '', $id_number );
				$total_page_view = is_string( $total_page_view ) ? $total_page_view : '0';
				echo esc_html( $total_page_view );
				?>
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
