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
		$tag                = isset( $args['style'] ) && 'div' === $args['style'] ? 'div' : 'li';
		$commenter          = wp_get_current_commenter();
		$show_pending_links = ! empty( $commenter['comment_author'] );
		$is_pending         = '0' === $comment->comment_approved;
		$comment_author     = get_comment_author_link( $comment );
		if ( $is_pending && ! $show_pending_links ) {
			$comment_author = get_comment_author( $comment );
		}
		$post            = get_post( (int) $comment->comment_post_ID );
		$by_post_author  = $post && (int) $comment->user_id > 0 && (int) $comment->user_id === (int) $post->post_author;
		$moderation_note = ! empty( $commenter['comment_author_email'] )
			? __( 'Your comment is awaiting moderation.', 'fold' )
			: __( 'Your comment is awaiting moderation. This is a preview; your comment will be visible after it has been approved.', 'fold' );
		$body_classes    = 'comment-body' . ( $is_pending ? ' comment-body-pending' : '' );
		?>
		<<?php echo esc_html( $tag ); ?> id="comment-<?php comment_ID(); ?>" <?php comment_class( $this->has_children ? 'parent' : '', $comment ); ?>>
			<article id="div-comment-<?php comment_ID(); ?>" class="<?php echo esc_attr( $body_classes ); ?>">
				<header class="comment-meta">
					<?php
					if ( isset( $args['avatar_size'] ) && 0 !== $args['avatar_size'] ) {
						// The author name follows the avatar; keep the avatar decorative.
						echo get_avatar( $comment, intval( $args['avatar_size'] ), '', '', array( 'class' => 'comment-avatar' ) );
					}
					?>
					<div class="comment-author vcard">
						<span class="comment-author-line">
							<b class="fn" dir="auto"><?php echo wp_kses_post( $comment_author ); ?></b>
							<?php if ( $by_post_author ) { ?>
								<span class="comment-author-badge"><?php echo esc_html_x( 'Author', 'comment by the post author', 'fold' ); ?></span>
							<?php } ?>
						</span>
						<a class="comment-date" href="<?php echo esc_url( get_comment_link( $comment, $args ) ); ?>">
							<?php
							$wpp_settings           = $GLOBALS['wpp_settings'] ?? array();
							$active_plugins         = apply_filters( 'active_plugins', get_option( 'active_plugins' ) );
							$network_active_plugins = is_multisite() ? (array) get_site_option( 'active_sitewide_plugins', array() ) : array();
							$parsidate_is_active    = (
								is_array( $active_plugins ) && in_array( 'wp-parsidate/wp-parsidate.php', $active_plugins, true )
							) || isset( $network_active_plugins['wp-parsidate/wp-parsidate.php'] );
							$time_string            = get_comment_time( 'c' );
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
				</header>
				<?php if ( $is_pending ) { ?>
					<p class="comment-awaiting-moderation"><i class="fas fa-hourglass-half" aria-hidden="true"></i> <?php echo esc_html( $moderation_note ); ?></p>
				<?php } ?>
				<div class="comment-content" dir="auto">
					<?php comment_text(); ?>
				</div>
				<?php
				$reply_link = '';
				if ( ! $is_pending || $show_pending_links ) {
					$reply_link = get_comment_reply_link(
						array_merge(
							$args,
							array(
								'add_below'  => 'div-comment',
								'depth'      => $depth,
								'max_depth'  => $args['max_depth'] ?? 0,
								'before'     => '',
								'after'      => '',
								'reply_text' => '<i class="fas fa-reply" aria-hidden="true"></i> <span>' . esc_html__( 'Reply', 'fold' ) . '</span>',
							)
						),
						$comment
					);
				}
				$can_edit = current_user_can( 'edit_comment', (int) $comment->comment_ID );
				if ( $reply_link || $can_edit ) {
					?>
					<div class="comment-actions">
						<?php
						echo $reply_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped by get_comment_reply_link().
						edit_comment_link( '<i class="fas fa-pen" aria-hidden="true"></i> <span>' . esc_html__( 'Edit', 'fold' ) . '</span>', '', '' );
						?>
					</div>
					<?php
				}
				?>
			</article>
		<?php
	}
}
