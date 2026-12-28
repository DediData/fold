<?php
/**
 * Displays the breadcrumb trail at its Customizer position (ADR-0084): the theme's own trail, or the
 * Yoast SEO / Rank Math breadcrumbs when one of them is active.
 *
 * @package Fold
 */

$fold_breadcrumbs_position = isset( $args['position'] ) && 'bottom' === $args['position'] ? 'bottom' : 'top';
\Fold\Breadcrumbs::display( $fold_breadcrumbs_position );
