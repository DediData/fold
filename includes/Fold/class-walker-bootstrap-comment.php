<?php
/**
 * Fold Main Class
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Walker_Bootstrap_Comment
 */
final class Walker_Bootstrap_Comment extends \Walker_Comment {

	/**
	 * Outputs a comment in the HTML5 format.
	 *
	 * @since 3.6.0
	 * @see wp_list_comments()
	 * @param \WP_Comment  $comment Comment to display.
	 * @param integer      $depth   Depth of the current comment.
	 * @param array<mixed> $args    An array of arguments.
	 * @return void
	 */
	protected function html5_comment( $comment, $depth, $args ) {
		$tag = isset( $args['style'] ) && 'div' === $args['style'] ? 'div' : 'li';
		?>
		<<?php echo esc_html( $tag ); ?> id="comment-<?php comment_ID(); ?>" <?php comment_class( $this->has_children ? 'parent' : '', $comment ); ?>>
			<div id="comment-author-<?php comment_ID(); ?>" class="comment-author shadow rounded mb-3">
				<?php
				if ( isset( $args['avatar_size'] ) && 0 !== $args['avatar_size'] ) {
					$other_args          = array();
					$other_args['class'] = 'rounded shadow';
					// The author name is announced in the adjacent comment header; keep this avatar decorative.
					echo get_avatar( $comment, intval( $args['avatar_size'] ), '', '', $other_args );
				}
				?>
			</div>
			<div id="div-comment-<?php comment_ID(); ?>" class="comment-content shadow rounded mb-3 p-2">
				<header class="has-arrow-right">
					<?php
					$commenter          = wp_get_current_commenter();
					$show_pending_links = ! empty( $commenter['comment_author'] );
					$moderation_note    = ! empty( $commenter['comment_author_email'] )
						? __( 'Your comment is awaiting moderation.', 'fold' )
						: __( 'Your comment is awaiting moderation. This is a preview; your comment will be visible after it has been approved.', 'fold' );
					$comment_author     = get_comment_author_link( $comment );
					if ( '0' === $comment->comment_approved && ! $show_pending_links ) {
						$comment_author = get_comment_author( $comment );
					}
					printf( '<i class="fas fa-user" aria-hidden="true"></i> <b class="fn">%s</b>', wp_kses_post( $comment_author ) );
					?>
					<div class="float-end">
						<i class="fas fa-clock" aria-hidden="true"></i>
						<a href="<?php echo esc_url( get_comment_link( $comment, $args ) ); ?>">
							<?php
							$wpp_settings          = $GLOBALS['wpp_settings'] ?? array();
							$active_plugins        = apply_filters( 'active_plugins', get_option( 'active_plugins' ) );
							$network_active_plugins = is_multisite() ? (array) get_site_option( 'active_sitewide_plugins', array() ) : array();
							$parsidate_is_active    = (
								is_array( $active_plugins ) && in_array( 'wp-parsidate/wp-parsidate.php', $active_plugins, true )
							) || isset( $network_active_plugins['wp-parsidate/wp-parsidate.php'] );
							$time_string = get_comment_time( 'c' );
							if (
								$parsidate_is_active &&
								is_array( $wpp_settings ) &&
								isset( $wpp_settings['persian_date'] ) &&
								'enable' === $wpp_settings['persian_date']
							) {
								$time_string = \gregdate( 'c', \eng_number( get_comment_time( 'c' ) ) );
							}
							$time_string = is_string( $time_string ) ? $time_string : '';
							?>
							<time datetime="<?php echo esc_attr( $time_string ); ?>">
								<?php
									/* translators: 1: comment date, 2: comment time */
									echo esc_html( sprintf( __( '%1$s at %2$s', 'fold' ), get_comment_date( '', $comment ), get_comment_time() ) );
								?>
							</time>
						</a>
					</div>
					<?php if ( '0' === $comment->comment_approved ) { ?>
						<p><?php echo esc_html( $moderation_note ); ?></p>
					<?php } ?>
					</header>
				<?php comment_text(); ?>
				<?php
				if ( '1' === $comment->comment_approved || $show_pending_links ) {
					comment_reply_link(
						array_merge(
							$args,
							array(
								'add_below' => 'div-comment',
								'depth'     => $depth,
								'max_depth' => $args['max_depth'] ?? 0,
								'before'    => '',
								'after'     => '',
							)
						)
					);
				}
				?>
				<div class="float-end">
					<?php edit_comment_link( '<i class="fas fa-pencil mt-1" aria-hidden="true"></i> ' . esc_html__( 'Edit', 'fold' ), '', '' ); ?>
				</div>
			</div>
		<?php
	}
}
