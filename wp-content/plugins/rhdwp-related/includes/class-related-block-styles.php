<?php
/**
 * Per-instance block styles for Related Posts (dynamic SSR output).
 *
 * @package RHDWP_Related
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues scoped CSS for list-item padding and section heading element styles.
 */
final class RHD_Related_Block_Styles {

	/**
	 * Stylesheets already queued for a given instance class.
	 *
	 * @var array<string, bool>
	 */
	private static $enqueued = array();

	/**
	 * Style payload used to build the instance class hash.
	 *
	 * @param array $attributes Block attributes.
	 * @return array
	 */
	private static function relevant_style_payload( $attributes ) {
		$style = isset( $attributes['style'] ) && is_array( $attributes['style'] )
			? $attributes['style']
			: array();

		return array(
			'item'    => _wp_array_get( $style, array( 'spacing', 'item' ), null ),
			'heading' => _wp_array_get( $style, array( 'elements', 'heading' ), null ),
		);
	}

	/**
	 * Whether any scoped styles are set.
	 *
	 * @param array $attributes Block attributes.
	 * @return bool
	 */
	public static function has_instance_styles( $attributes ) {
		$payload = self::relevant_style_payload( $attributes );

		return ( null !== $payload['item'] && array() !== $payload['item'] )
			|| ( null !== $payload['heading'] && array() !== $payload['heading'] );
	}

	/**
	 * Stable class name for this block instance's custom styles.
	 *
	 * @param array $attributes Block attributes.
	 * @return string Empty when no scoped styles are present.
	 */
	public static function instance_class( $attributes ) {
		if ( ! self::has_instance_styles( $attributes ) ) {
			return '';
		}

		$hash = md5( wp_json_encode( self::relevant_style_payload( $attributes ) ) );

		return 'rhd-related-inst-' . substr( $hash, 0, 12 );
	}

	/**
	 * Register stylesheet rules for list-item padding and heading element styles.
	 *
	 * @param array  $attributes     Block attributes.
	 * @param string $instance_class Scope class on the block wrapper.
	 * @return void
	 */
	public static function enqueue( $attributes, $instance_class ) {
		if ( '' === $instance_class || isset( self::$enqueued[ $instance_class ] ) ) {
			return;
		}

		$rules = array();

		$item_padding = _wp_array_get(
			$attributes,
			array( 'style', 'spacing', 'item', 'padding' ),
			null
		);
		if ( is_array( $item_padding ) && ! empty( array_filter( $item_padding ) ) ) {
			$padding_styles = wp_style_engine_get_styles(
				array(
					'spacing' => array( 'padding' => $item_padding ),
				)
			);

			if ( ! empty( $padding_styles['declarations'] ) ) {
				$rules[] = array(
					'selector'     => ".{$instance_class} .related-post",
					'declarations' => $padding_styles['declarations'],
				);
			}
		}

		$heading_styles = _wp_array_get(
			$attributes,
			array( 'style', 'elements', 'heading' ),
			null
		);
		if ( is_array( $heading_styles ) && ! empty( $heading_styles ) ) {
			$engine = wp_style_engine_get_styles( $heading_styles );

			if ( ! empty( $engine['declarations'] ) ) {
				$rules[] = array(
					'selector'     => ".{$instance_class} .rhd-related-posts-title",
					'declarations' => $engine['declarations'],
				);
			}

			if ( ! empty( $heading_styles[':hover'] ) ) {
				$hover = wp_style_engine_get_styles( $heading_styles[':hover'] );
				if ( ! empty( $hover['declarations'] ) ) {
					$rules[] = array(
						'selector'     => ".{$instance_class} .rhd-related-posts-title:hover",
						'declarations' => $hover['declarations'],
					);
				}
			}
		}

		if ( empty( $rules ) ) {
			return;
		}

		wp_style_engine_get_stylesheet_from_css_rules(
			$rules,
			array(
				'context' => 'block-supports',
			)
		);

		self::$enqueued[ $instance_class ] = true;
	}
}