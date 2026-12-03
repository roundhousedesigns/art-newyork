<?php
/**
 * Legacy PHP API for Related Posts (no plugin header — loaded by rhd-related-posts.php).
 *
 * @package RHDWP_Related
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Back-compat constants for theme overrides.
if ( ! defined( 'RHD_RELATED_DIR_URL' ) ) {
	define( 'RHD_RELATED_DIR_URL', RHDWP_RELATED_URL );
}
if ( ! defined( 'RHD_RELATED_DIR' ) ) {
	define( 'RHD_RELATED_DIR', RHDWP_RELATED_PATH );
}
if ( ! defined( 'RHD_RELATED_CACHE_PREFIX' ) ) {
	define( 'RHD_RELATED_CACHE_PREFIX', RHD_Related_Query::CACHE_PREFIX );
}

/**
 * Legacy output function — delegates to the block query/renderer.
 *
 * @param int|null $id Post id. Defaults to post in the loop.
 * @param string   $taxonomy The taxonomy to use as the comparison basis.
 * @param string   $orderby Ordering.
 * @param int|null $days Date range in days.
 * @param int      $ppp Posts per page.
 * @param string   $text Display heading text.
 * @param int      $expire Unused; kept for signature compatibility.
 * @param array    $extra_args Additional WP_Query parameters.
 * @return void
 */
function rhd_related_posts(
	$id = null,
	$taxonomy = 'post_tag',
	$orderby = 'rand',
	$days = null,
	$ppp = 4,
	$text = 'You May Also Like...',
	$expire = DAY_IN_SECONDS,
	$extra_args = array()
) {
	RHD_Related_Query::render_legacy( $id, $taxonomy, $orderby, $days, $ppp, $text, $expire, $extra_args );
}