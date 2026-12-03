<?php
/**
 * Related posts query and markup.
 *
 * @package RHDWP_Related
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds related-post queries and renders output.
 */
final class RHD_Related_Query {

	const CACHE_PREFIX     = 'rhd_related_posts_';
	const CACHE_META_KEY   = '_rhd_related_cache_gen';
	const DEFAULT_TAXONOMY = 'post_tag';

	/**
	 * Allowed orderby values.
	 *
	 * @var string[]
	 */
	private static $allowed_orderby = array( 'rand', 'title', 'date', 'ID', 'none' );

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'save_post', array( __CLASS__, 'bump_cache_generation' ), 10, 1 );
	}

	/**
	 * Increment cache generation for a post so related transients invalidate.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function bump_cache_generation( $post_id ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$generation = (int) get_post_meta( $post_id, self::CACHE_META_KEY, true );
		update_post_meta( $post_id, self::CACHE_META_KEY, $generation + 1 );
	}

	/**
	 * Resolve source post ID from block context or the loop.
	 *
	 * @param WP_Block|null $block Block instance.
	 * @return int
	 */
	public static function resolve_post_id( $block = null ) {
		if ( $block instanceof WP_Block && ! empty( $block->context['postId'] ) ) {
			return (int) $block->context['postId'];
		}

		$post_id = get_the_ID();
		return $post_id ? (int) $post_id : 0;
	}

	/**
	 * Resolve post type for the source post.
	 *
	 * @param int           $post_id Post ID.
	 * @param WP_Block|null $block   Block instance.
	 * @return string
	 */
	public static function resolve_post_type( $post_id, $block = null ) {
		if ( $block instanceof WP_Block && ! empty( $block->context['postType'] ) ) {
			return sanitize_key( $block->context['postType'] );
		}

		$type = get_post_type( $post_id );
		return $type ? $type : 'post';
	}

	/**
	 * Normalize block attributes for query and cache keys.
	 *
	 * @param array $attributes Block attributes.
	 * @return array
	 */
	public static function normalize_attributes( $attributes ) {
		$taxonomies = isset( $attributes['taxonomies'] ) && is_array( $attributes['taxonomies'] )
			? array_values( array_filter( array_map( 'sanitize_key', $attributes['taxonomies'] ) ) )
			: array( self::DEFAULT_TAXONOMY );

		if ( empty( $taxonomies ) ) {
			$taxonomies = array( self::DEFAULT_TAXONOMY );
		}

		$orderby = isset( $attributes['orderby'] ) ? sanitize_key( $attributes['orderby'] ) : 'rand';
		if ( ! in_array( $orderby, self::$allowed_orderby, true ) ) {
			$orderby = 'rand';
		}

		$lookback = isset( $attributes['lookback'] ) ? max( 0, (int) $attributes['lookback'] ) : 0;
		$count    = isset( $attributes['count'] ) ? max( 1, (int) $attributes['count'] ) : 4;
		$text     = isset( $attributes['text'] ) ? (string) $attributes['text'] : __( 'You may also like...', 'rhdwp-related' );
		$size     = isset( $attributes['imageSize'] ) ? sanitize_key( $attributes['imageSize'] ) : 'thumbnail';

		if ( ! isset( wp_get_registered_image_subsizes()[ $size ] ) && 'full' !== $size ) {
			$size = 'thumbnail';
		}

		$show_thumbnails = ! array_key_exists( 'showThumbnails', $attributes ) || ! empty( $attributes['showThumbnails'] );
		$show_heading    = ! array_key_exists( 'showHeading', $attributes ) || ! empty( $attributes['showHeading'] );
		$show_date       = ! empty( $attributes['showDate'] );
		$list_dividers   = ! array_key_exists( 'listDividers', $attributes ) || ! empty( $attributes['listDividers'] );

		$heading_level = isset( $attributes['headingLevel'] ) ? (int) $attributes['headingLevel'] : 4;
		$heading_level = min( 6, max( 2, $heading_level ) );

		$columns = isset( $attributes['columns'] ) ? (int) $attributes['columns'] : 0;
		$columns = min( 4, max( 0, $columns ) );

		$title_align = isset( $attributes['titleAlign'] ) ? sanitize_key( $attributes['titleAlign'] ) : '';
		if ( ! in_array( $title_align, array( 'left', 'center', '' ), true ) ) {
			$title_align = '';
		}
		if ( '' === $title_align ) {
			$title_align = $show_thumbnails ? 'center' : 'left';
		}

		return array(
			'taxonomies'      => $taxonomies,
			'orderby'         => $orderby,
			'lookback'        => $lookback,
			'count'           => $count,
			'text'            => $text,
			'imageSize'       => $size,
			'align'           => isset( $attributes['align'] ) ? sanitize_key( $attributes['align'] ) : '',
			'showThumbnails'  => $show_thumbnails,
			'showHeading'     => $show_heading,
			'headingLevel'    => $heading_level,
			'showDate'        => $show_date,
			'columns'         => $columns,
			'listDividers'    => $list_dividers,
			'titleAlign'      => $title_align,
		);
	}

	/**
	 * Build layout class list for the block wrapper.
	 *
	 * @param array $normalized Normalized attributes.
	 * @return string
	 */
	private static function wrapper_class_names( $normalized ) {
		$classes = array( 'rhd-related-posts-container' );

		if ( $normalized['showThumbnails'] ) {
			$classes[] = 'rhd-related-posts--has-thumbnails';
		} else {
			$classes[] = 'rhd-related-posts--no-thumbnails';
		}

		if ( $normalized['columns'] > 0 ) {
			$classes[] = 'rhd-related-posts--columns-' . (int) $normalized['columns'];
		}

		$classes[] = 'rhd-related-posts--title-align-' . $normalized['titleAlign'];

		return implode( ' ', $classes );
	}

	/**
	 * Build list class list.
	 *
	 * @param array $normalized Normalized attributes.
	 * @return string
	 */
	private static function list_class_names( $normalized ) {
		$classes = array( 'rhd-related-posts' );

		if ( $normalized['showThumbnails'] ) {
			$classes[] = 'rhd-related-posts--layout-grid';
		} else {
			$classes[] = 'rhd-related-posts--layout-list';
			if ( $normalized['listDividers'] ) {
				$classes[] = 'has-dividers';
			}
		}

		$classes[] = 'rhd-related-posts--count-' . (int) $normalized['count'];

		return implode( ' ', $classes );
	}

	/**
	 * Render heading element.
	 *
	 * @param array $normalized Normalized attributes.
	 * @return string
	 */
	private static function render_heading( $normalized ) {
		if ( empty( $normalized['showHeading'] ) || '' === $normalized['text'] ) {
			return '';
		}

		$level = (int) $normalized['headingLevel'];
		$tag   = 'h' . $level;

		return sprintf(
			'<%1$s class="rhd-related-posts-title wp-block-heading">%2$s</%1$s>',
			tag_escape( $tag ),
			esc_html( $normalized['text'] )
		);
	}

	/**
	 * Render items for related post IDs.
	 *
	 * @param int[] $related_ids Related post IDs.
	 * @param array $normalized  Normalized attributes.
	 * @return string
	 */
	private static function render_items( $related_ids, $normalized ) {
		$html = '';

		$GLOBALS['_rhd_related_image_size']       = $normalized['imageSize'];
		$GLOBALS['_rhd_related_show_thumbnails']  = $normalized['showThumbnails'];
		$GLOBALS['_rhd_related_show_date']        = $normalized['showDate'];
		$GLOBALS['_rhd_related_image_count']      = $normalized['count'];

		foreach ( $related_ids as $related_id ) {
			$related_post = get_post( $related_id );
			if ( ! $related_post ) {
				continue;
			}

			global $post;
			$post = $related_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $post );

			if ( locate_template( 'rhd-related.php' ) ) {
				ob_start();
				get_template_part( 'rhd-related' );
				$html .= ob_get_clean();
			} else {
				ob_start();
				include RHDWP_RELATED_PATH . 'templates/item.php';
				$html .= ob_get_clean();
			}
		}

		wp_reset_postdata();

		unset(
			$GLOBALS['_rhd_related_image_size'],
			$GLOBALS['_rhd_related_show_thumbnails'],
			$GLOBALS['_rhd_related_show_date'],
			$GLOBALS['_rhd_related_image_count']
		);

		return $html;
	}

	/**
	 * Build wrapper attributes string.
	 *
	 * @param array           $attributes Raw block attributes (for supports styles).
	 * @param array           $normalized Normalized attributes.
	 * @param WP_Block|null   $block      Unused; wrapper attrs resolve during render_block().
	 * @return string
	 */
	private static function build_wrapper_attributes( $attributes, $normalized, $block = null ) {
		unset( $attributes, $block );

		$wrapper_args = array(
			'class' => self::wrapper_class_names( $normalized ),
		);

		if ( function_exists( 'get_block_wrapper_attributes' ) ) {
			return get_block_wrapper_attributes( $wrapper_args );
		}

		$classes = array_merge(
			array( 'wp-block-rhd-related-posts' ),
			explode( ' ', self::wrapper_class_names( $normalized ) )
		);
		if ( ! empty( $normalized['align'] ) ) {
			$classes[] = 'align' . $normalized['align'];
		}

		return 'class="' . esc_attr( implode( ' ', $classes ) ) . '"';
	}

	/**
	 * Build transient cache key.
	 *
	 * @param int   $post_id    Source post ID.
	 * @param array $attributes Normalized attributes.
	 * @return string
	 */
	private static function cache_key( $post_id, $attributes ) {
		$generation = (int) get_post_meta( $post_id, self::CACHE_META_KEY, true );
		$hash       = md5( wp_json_encode( $attributes ) );

		return self::CACHE_PREFIX . $post_id . '_' . $generation . '_' . $hash;
	}

	/**
	 * Get related post IDs.
	 *
	 * @param int    $post_id    Source post ID.
	 * @param string $post_type  Source post type.
	 * @param array  $attributes Normalized attributes.
	 * @param bool   $bypass_cache Skip cache (editor preview).
	 * @param array  $extra_args   Optional WP_Query overrides (legacy API).
	 * @return int[]
	 */
	public static function get_related_post_ids( $post_id, $post_type, $attributes, $bypass_cache = false, $extra_args = array() ) {
		if ( $post_id < 1 ) {
			return array();
		}

		$cache_key = self::cache_key( $post_id, $attributes );

		if ( ! $bypass_cache ) {
			$cached = get_transient( $cache_key );
			if ( false !== $cached && is_array( $cached ) ) {
				return array_map( 'intval', $cached );
			}
		}

		$taxonomies = self::filter_taxonomies_for_post_type( $attributes['taxonomies'], $post_type );
		if ( empty( $taxonomies ) ) {
			return array();
		}

		$tax_query = array( 'relation' => 'OR' );
		$has_terms = false;

		foreach ( $taxonomies as $taxonomy ) {
			$terms = wp_get_post_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}

			$has_terms   = true;
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'term_id',
				'terms'    => $terms,
			);
		}

		if ( ! $has_terms ) {
			return array();
		}

		$args = array(
			'post_type'           => $post_type,
			'post_status'         => 'publish',
			'posts_per_page'      => $attributes['count'],
			'post__not_in'        => array( $post_id ),
			'orderby'             => $attributes['orderby'],
			'tax_query'           => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			'ignore_sticky_posts' => true,
			'fields'              => 'ids',
			'no_found_rows'       => true,
		);

		if ( $attributes['lookback'] > 0 ) {
			$range              = gmdate( 'Y-m-d', strtotime( '-' . (int) $attributes['lookback'] . ' days' ) );
			$args['date_query'] = array(
				array( 'after' => $range ),
			);
		}

		if ( ! empty( $extra_args ) && is_array( $extra_args ) ) {
			$protected = array( 'tax_query', 'post__not_in', 'fields', 'posts_per_page' );
			foreach ( $extra_args as $key => $value ) {
				if ( in_array( $key, $protected, true ) ) {
					continue;
				}
				$args[ $key ] = $value;
			}
		}

		$query = new WP_Query( $args );
		$ids   = $query->posts ? array_map( 'intval', $query->posts ) : array();

		if ( ! $bypass_cache ) {
			set_transient( $cache_key, $ids, HOUR_IN_SECONDS );
		}

		return $ids;
	}

	/**
	 * Keep only public taxonomies registered for the post type.
	 *
	 * @param string[] $taxonomies Taxonomy slugs.
	 * @param string   $post_type  Post type slug.
	 * @return string[]
	 */
	public static function filter_taxonomies_for_post_type( $taxonomies, $post_type ) {
		$valid = array();

		foreach ( $taxonomies as $taxonomy ) {
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}

			$tax_object = get_taxonomy( $taxonomy );
			if ( ! $tax_object || empty( $tax_object->public ) ) {
				continue;
			}

			if ( ! in_array( $post_type, (array) $tax_object->object_type, true ) ) {
				continue;
			}

			$valid[] = $taxonomy;
		}

		return $valid;
	}

	/**
	 * Render block markup.
	 *
	 * @param array       $attributes Block attributes.
	 * @param string      $content    Block content (unused).
	 * @param WP_Block|null $block    Block instance.
	 * @return string
	 */
	public static function render_block( $attributes, $content, $block = null ) {
		unset( $content );

		$post_id   = self::resolve_post_id( $block );
		$normalized = self::normalize_attributes( $attributes );

		if ( $post_id < 1 ) {
			return '';
		}

		$post_type = self::resolve_post_type( $post_id, $block );
		$bypass    = ( defined( 'REST_REQUEST' ) && REST_REQUEST );

		$related_ids = self::get_related_post_ids( $post_id, $post_type, $normalized, $bypass, array() );
		if ( empty( $related_ids ) ) {
			return '';
		}

		$wrapper_attributes = self::build_wrapper_attributes( $attributes, $normalized, $block );
		$list_classes       = self::list_class_names( $normalized );
		$list_aria = '';
		if ( empty( $normalized['showHeading'] ) ) {
			$list_aria = ' aria-label="' . esc_attr( $normalized['text'] ) . '"';
		}

		$html  = '<div ' . $wrapper_attributes . '>';
		$html .= self::render_heading( $normalized );
		$html .= '<ul class="' . esc_attr( $list_classes ) . '"' . $list_aria . '>';
		$html .= self::render_items( $related_ids, $normalized );
		$html .= '</ul></div>';

		return $html;
	}

	/**
	 * Legacy PHP API wrapper output.
	 *
	 * @param int|null $id         Post ID.
	 * @param string   $taxonomy   Taxonomy slug.
	 * @param string   $orderby    Order by.
	 * @param int|null $days       Lookback days.
	 * @param int      $ppp        Post count.
	 * @param string   $text       Heading.
	 * @param int      $expire     Unused (cache uses generation).
	 * @param array    $extra_args Merged into query (post_type, etc.).
	 * @return void
	 */
	public static function render_legacy(
		$id = null,
		$taxonomy = 'post_tag',
		$orderby = 'rand',
		$days = null,
		$ppp = 4,
		$text = 'You May Also Like...',
		$expire = DAY_IN_SECONDS,
		$extra_args = array()
	) {
		unset( $expire );

		$id = $id ? (int) $id : get_the_ID();
		if ( ! $id ) {
			return;
		}

		$attributes = array(
			'taxonomies' => array( sanitize_key( $taxonomy ) ),
			'orderby'    => $orderby,
			'lookback'   => $days ? (int) $days : 0,
			'count'      => (int) $ppp,
			'text'       => $text,
			'imageSize'  => 'grid',
		);

		// Allow legacy callers to override post_type via extra_args while reusing query builder.
		if ( ! empty( $extra_args['post_type'] ) ) {
			$block = new WP_Block(
				array(
					'blockName' => 'rhd/related-posts',
					'attrs'     => $attributes,
				),
				array(
					'postId'   => $id,
					'postType' => sanitize_key( $extra_args['post_type'] ),
				)
			);
		} else {
			$block = new WP_Block(
				array(
					'blockName' => 'rhd/related-posts',
					'attrs'     => $attributes,
				),
				array(
					'postId' => $id,
				)
			);
		}

		$normalized = self::normalize_attributes( $attributes );
		$bypass     = false;

		$post_type = self::resolve_post_type( $id, $block );
		if ( ! empty( $extra_args['post_type'] ) ) {
			$post_type = sanitize_key( $extra_args['post_type'] );
		}

		$related_ids = self::get_related_post_ids( $id, $post_type, $normalized, $bypass, $extra_args );
		if ( empty( $related_ids ) ) {
			return;
		}

		$wrapper_attributes = self::build_wrapper_attributes( $attributes, $normalized, $block );
		$list_classes       = self::list_class_names( $normalized );

		echo '<div ' . $wrapper_attributes . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::render_heading( $normalized ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<ul class="' . esc_attr( $list_classes ) . '">';
		echo self::render_items( $related_ids, $normalized ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</ul></div>';
	}
}