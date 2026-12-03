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
	 * @param array $normalized       Normalized attributes.
	 * @param bool  $editor_preview   Whether this is editor sample output.
	 * @return string
	 */
	private static function wrapper_class_names( $normalized, $editor_preview = false ) {
		$classes = array( 'rhd-related-posts-container' );

		if ( $editor_preview ) {
			$classes[] = 'rhd-related-posts--editor-preview';
		}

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
	 * Convert a spacing preset token to a CSS value.
	 *
	 * @param mixed $value Raw spacing value.
	 * @return mixed
	 */
	private static function css_spacing_value( $value ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return $value;
		}

		if ( str_contains( $value, 'var:preset|spacing|' ) ) {
			$index_to_splice = strrpos( $value, '|' ) + 1;
			$slug            = _wp_to_kebab_case( substr( $value, $index_to_splice ) );
			return "var(--wp--preset--spacing--{$slug})";
		}

		return $value;
	}

	/**
	 * Build gap-related inline declarations for the posts list (<ul>).
	 *
	 * Core applies blockGap to custom selectors via global styles, not per-instance
	 * on dynamic blocks. Split values use top = row-gap and left = column-gap.
	 *
	 * @param array $attributes Block attributes (includes style.spacing.blockGap).
	 * @return array Property => value map for safecss_filter_attr.
	 */
	private static function list_gap_declarations( $attributes ) {
		$block_styles = $attributes['style'] ?? null;
		if ( ! is_array( $block_styles ) ) {
			return array();
		}

		$gap = wp_sanitize_block_gap_value( $block_styles['spacing']['blockGap'] ?? null );
		if ( null === $gap || '' === $gap || false === $gap ) {
			return array();
		}

		$declarations = array();

		if ( is_array( $gap ) ) {
			$row    = isset( $gap['top'] ) ? self::css_spacing_value( $gap['top'] ) : '';
			$column = isset( $gap['left'] ) ? self::css_spacing_value( $gap['left'] ) : '';

			if ( '' !== $row && null !== $row ) {
				$declarations['row-gap'] = $row;
			}
			if ( '' !== $column && null !== $column ) {
				$declarations['column-gap'] = $column;
			}

			if ( $row && $column ) {
				$declarations['gap'] = $row === $column ? $row : trim( "{$row} {$column}" );
			} elseif ( $row ) {
				$declarations['gap'] = $row;
			} elseif ( $column ) {
				$declarations['gap'] = $column;
			}
		} else {
			$css_val = self::css_spacing_value( $gap );
			if ( $css_val ) {
				$declarations['gap']                       = $css_val;
				$declarations['--wp--style--block-gap']     = $css_val;
			}
		}

		return $declarations;
	}

	/**
	 * Inline style attribute string for the posts list.
	 *
	 * @param array $attributes Block attributes.
	 * @return string Empty or ` style="..."`.
	 */
	private static function list_gap_attribute( $attributes ) {
		$declarations = self::list_gap_declarations( $attributes );
		if ( empty( $declarations ) ) {
			return '';
		}

		$parts = array();
		foreach ( $declarations as $property => $value ) {
			if ( null === $value || '' === $value ) {
				continue;
			}
			$parts[] = "{$property}:{$value}";
		}

		if ( empty( $parts ) ) {
			return '';
		}

		$css = safecss_filter_attr( implode( ';', $parts ) );
		if ( '' === $css ) {
			return '';
		}

		return ' style="' . esc_attr( $css ) . '"';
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
	 * @param bool  $editor_preview Disable permalinks in block editor SSR preview.
	 * @return string
	 */
	private static function render_items( $related_ids, $normalized, $editor_preview = false ) {
		$html = '';

		$GLOBALS['_rhd_related_image_size']      = $normalized['imageSize'];
		$GLOBALS['_rhd_related_show_thumbnails'] = $normalized['showThumbnails'];
		$GLOBALS['_rhd_related_show_date']       = $normalized['showDate'];
		$GLOBALS['_rhd_related_image_count']     = $normalized['count'];
		$GLOBALS['_rhd_related_editor_preview']  = $editor_preview;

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
			$GLOBALS['_rhd_related_image_count'],
			$GLOBALS['_rhd_related_editor_preview']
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
	private static function build_wrapper_attributes( $attributes, $normalized, $block = null, $editor_preview = false ) {
		unset( $block );

		$classes = self::wrapper_class_names( $normalized, $editor_preview );

		$instance_class = RHD_Related_Block_Styles::instance_class( is_array( $attributes ) ? $attributes : array() );
		if ( '' !== $instance_class ) {
			RHD_Related_Block_Styles::enqueue( $attributes, $instance_class );
			$classes .= ' ' . $instance_class;
		}

		if ( ! empty( $attributes['className'] ) && is_string( $attributes['className'] ) ) {
			$classes .= ' ' . $attributes['className'];
		}

		$wrapper_args = array(
			'class' => trim( $classes ),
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
	 * Whether the current request is the block editor / Site Editor SSR preview.
	 *
	 * @return bool
	 */
	private static function is_block_editor_preview() {
		if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
			return false;
		}

		return current_user_can( 'edit_posts' );
	}

	/**
	 * Post type when there is no preview post ID (e.g. template canvas).
	 *
	 * @param WP_Block|null $block Block instance.
	 * @return string
	 */
	private static function resolve_post_type_for_preview( $block = null ) {
		if ( $block instanceof WP_Block && ! empty( $block->context['postType'] ) ) {
			return sanitize_key( $block->context['postType'] );
		}

		return 'post';
	}

	/**
	 * Recent posts to stand in for related results in the editor preview.
	 *
	 * @param string $post_type  Post type slug.
	 * @param int    $count      Number of posts.
	 * @param int    $exclude_id Post ID to exclude (optional).
	 * @return int[]
	 */
	private static function get_editor_sample_post_ids( $post_type, $count, $exclude_id = 0 ) {
		$args = array(
			'post_type'           => $post_type,
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, (int) $count ),
			'orderby'             => 'date',
			'order'               => 'DESC',
			'fields'              => 'ids',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		if ( $exclude_id > 0 ) {
			$args['post__not_in'] = array( (int) $exclude_id );
		}

		$query = new WP_Query( $args );

		if ( ! $query->posts ) {
			unset( $args['post__not_in'] );
			$query = new WP_Query( $args );
		}

		return $query->posts ? array_map( 'intval', $query->posts ) : array();
	}

	/**
	 * Static demo list items when the site has no posts to sample.
	 *
	 * @param array $normalized Normalized attributes.
	 * @return string
	 */
	private static function render_static_demo_items( $normalized ) {
		$count        = max( 1, (int) $normalized['count'] );
		$show_images  = ! empty( $normalized['showThumbnails'] );
		$show_date    = ! empty( $normalized['showDate'] );
		$image_size   = $normalized['imageSize'];
		$default_url  = RHDWP_RELATED_URL . 'img/default-thumbnail.png';
		$base_titles  = array(
			__( 'Sample related story one', 'rhdwp-related' ),
			__( 'Sample related story two', 'rhdwp-related' ),
			__( 'Sample related story three', 'rhdwp-related' ),
			__( 'Sample related story four', 'rhdwp-related' ),
		);
		$html         = '';

		for ( $i = 0; $i < $count; $i++ ) {
			$title = $base_titles[ $i % count( $base_titles ) ];
			$date  = gmdate( 'F j, Y', strtotime( '-' . ( $i * 7 ) . ' days' ) );
			$html .= '<li class="related-post">';
			if ( $show_images ) {
				$html .= sprintf(
					'<a class="related-post__thumbnail-link" href="#" rel="bookmark" tabindex="-1" aria-disabled="true" onclick="return false;">'
					. '<img class="related-post__thumbnail related-thumb-default" src="%1$s" alt="%2$s" />'
					. '</a>',
					esc_url( $default_url ),
					esc_attr( $title )
				);
			}
			$html .= '<div class="related-post__content">';
			$html .= sprintf(
				'<p class="related-title"><a class="related-link" href="#" rel="bookmark" tabindex="-1" aria-disabled="true" onclick="return false;">%s</a></p>',
				esc_html( $title )
			);
			if ( $show_date ) {
				$html .= sprintf(
					'<time class="related-date" datetime="%1$s">%2$s</time>',
					esc_attr( gmdate( 'c', strtotime( '-' . ( $i * 7 ) . ' days' ) ) ),
					esc_html( $date )
				);
			}
			$html .= '</div></li>';
		}

		unset( $show_images, $show_date, $image_size );

		return $html;
	}

	/**
	 * Assemble full block HTML.
	 *
	 * @param array         $attributes      Raw attributes.
	 * @param array         $normalized      Normalized attributes.
	 * @param WP_Block|null $block           Block instance.
	 * @param string        $items_html      List item markup.
	 * @param bool          $editor_preview  Editor sample flag.
	 * @return string
	 */
	private static function assemble_block_html( $attributes, $normalized, $block, $items_html, $editor_preview = false ) {
		$wrapper_attributes = self::build_wrapper_attributes( $attributes, $normalized, $block, $editor_preview );
		$list_classes       = self::list_class_names( $normalized );
		$list_aria          = '';

		if ( empty( $normalized['showHeading'] ) ) {
			$list_aria = ' aria-label="' . esc_attr( $normalized['text'] ) . '"';
		}

		$html  = '<div ' . $wrapper_attributes . '>';
		if ( $editor_preview ) {
			$html .= '<p class="rhd-related-posts__preview-note" aria-hidden="true">'
				. esc_html__( 'Editor preview sample — not shown on the live site.', 'rhdwp-related' )
				. '</p>';
		}
		$html .= self::render_heading( $normalized );
		$html .= '<ul class="' . esc_attr( $list_classes ) . '"' . $list_aria . self::list_gap_attribute( $attributes ) . '>';
		$html .= $items_html;
		$html .= '</ul></div>';

		return $html;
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

		$normalized     = self::normalize_attributes( $attributes );
		$editor_preview = self::is_block_editor_preview();
		$post_id        = self::resolve_post_id( $block );
		$post_type      = $post_id > 0
			? self::resolve_post_type( $post_id, $block )
			: self::resolve_post_type_for_preview( $block );

		if ( $post_id < 1 ) {
			if ( ! $editor_preview ) {
				return '';
			}

			$sample_ids = self::get_editor_sample_post_ids(
				$post_type,
				$normalized['count'],
				0
			);
			$items      = $sample_ids
				? self::render_items( $sample_ids, $normalized, true )
				: self::render_static_demo_items( $normalized );

			return self::assemble_block_html( $attributes, $normalized, $block, $items, true );
		}

		$bypass      = ( defined( 'REST_REQUEST' ) && REST_REQUEST );
		$related_ids = self::get_related_post_ids( $post_id, $post_type, $normalized, $bypass, array() );

		if ( empty( $related_ids ) ) {
			if ( ! $editor_preview ) {
				return '';
			}

			$sample_ids = self::get_editor_sample_post_ids(
				$post_type,
				$normalized['count'],
				$post_id
			);
			$items      = $sample_ids
				? self::render_items( $sample_ids, $normalized, true )
				: self::render_static_demo_items( $normalized );

			return self::assemble_block_html( $attributes, $normalized, $block, $items, true );
		}

		$items = self::render_items( $related_ids, $normalized, $editor_preview );

		return self::assemble_block_html( $attributes, $normalized, $block, $items, $editor_preview );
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
		echo '<ul class="' . esc_attr( $list_classes ) . '"' . self::list_gap_attribute( $attributes ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::render_items( $related_ids, $normalized ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</ul></div>';
	}
}