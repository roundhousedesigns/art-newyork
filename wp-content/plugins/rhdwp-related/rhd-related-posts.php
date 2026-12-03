<?php
/**
 * Plugin Name: RHDWP Related Posts
 * Description: Related posts block for the block editor and Site Editor, with configurable taxonomies.
 * Author: Roundhouse Designs
 * Author URI: https://roundhouse-designs.com
 * Version: 3.3.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Text Domain: rhdwp-related
 *
 * @package RHDWP_Related
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RHDWP_RELATED_VERSION', '3.3.0' );
define( 'RHDWP_RELATED_PATH', plugin_dir_path( __FILE__ ) );
define( 'RHDWP_RELATED_URL', plugin_dir_url( __FILE__ ) );

require_once RHDWP_RELATED_PATH . 'includes/class-related-block-styles.php';
require_once RHDWP_RELATED_PATH . 'includes/class-related-query.php';
require_once RHDWP_RELATED_PATH . 'rhd-related.php';

/**
 * Bootstrap Related Posts block.
 */
final class RHDWP_Related_Posts_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register hooks.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'register_block' ) );
		RHD_Related_Query::register_hooks();
	}

	/**
	 * Register editor script with explicit dependencies (required for WP 7+).
	 *
	 * @return string Script handle.
	 */
	private function register_editor_script() {
		$handle = 'rhdwp-related-editor';
		$path   = RHDWP_RELATED_PATH . 'assets/editor.js';

		wp_register_script(
			$handle,
			RHDWP_RELATED_URL . 'assets/editor.js',
			array(
				'wp-blocks',
				'wp-element',
				'wp-block-editor',
				'wp-server-side-render',
				'wp-components',
				'wp-i18n',
				'wp-data',
			),
			file_exists( $path ) ? (string) filemtime( $path ) : RHDWP_RELATED_VERSION,
			false
		);

		wp_localize_script(
			$handle,
			'rhdRelatedPostsEditor',
			$this->get_editor_settings()
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( $handle, 'rhdwp-related', RHDWP_RELATED_PATH . 'languages' );
		}

		return $handle;
	}

	/**
	 * Register front-end styles with filemtime cache-busting.
	 *
	 * @return string Style handle.
	 */
	private function register_block_style() {
		$handle = 'rhdwp-related-style';
		$path   = RHDWP_RELATED_PATH . 'assets/style.css';

		wp_register_style(
			$handle,
			RHDWP_RELATED_URL . 'assets/style.css',
			array(),
			file_exists( $path ) ? (string) filemtime( $path ) : RHDWP_RELATED_VERSION
		);

		return $handle;
	}

	/**
	 * Register editor canvas styles (Site Editor + post editor preview).
	 *
	 * @return string Style handle.
	 */
	private function register_editor_style() {
		$handle = 'rhdwp-related-editor';
		$path   = RHDWP_RELATED_PATH . 'assets/style.css';

		wp_register_style(
			$handle,
			RHDWP_RELATED_URL . 'assets/style.css',
			array(),
			file_exists( $path ) ? (string) filemtime( $path ) : RHDWP_RELATED_VERSION
		);

		return $handle;
	}

	/**
	 * Build editor localization payload.
	 *
	 * @return array
	 */
	private function get_editor_settings() {
		$taxonomy_rows = array();
		$taxonomies    = get_taxonomies( array( 'public' => true ), 'objects' );

		foreach ( $taxonomies as $tax ) {
			$taxonomy_rows[] = array(
				'slug'        => $tax->name,
				'name'        => $tax->labels->name,
				'objectTypes' => array_values( (array) $tax->object_type ),
			);
		}

		usort(
			$taxonomy_rows,
			static function ( $a, $b ) {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);

		$image_sizes = array();
		foreach ( wp_get_registered_image_subsizes() as $slug => $data ) {
			$label = ucwords( str_replace( array( '-', '_' ), ' ', $slug ) );
			if ( ! empty( $data['width'] ) || ! empty( $data['height'] ) ) {
				$label .= sprintf( ' (%d×%d)', (int) $data['width'], (int) $data['height'] );
			}
			$image_sizes[] = array(
				'slug'  => $slug,
				'label' => $label,
			);
		}

		$image_sizes[] = array(
			'slug'  => 'full',
			'label' => __( 'Full size', 'rhdwp-related' ),
		);

		return array(
			'taxonomies'  => $taxonomy_rows,
			'imageSizes'  => $image_sizes,
			'blockName'   => 'rhd/related-posts',
			'strings'     => array(
				'panelTitle'         => __( 'Related Posts', 'rhdwp-related' ),
				'taxonomiesLabel'    => __( 'Match by taxonomies', 'rhdwp-related' ),
				'taxonomiesHelp'     => __( 'Related posts share at least one term in any selected taxonomy.', 'rhdwp-related' ),
				'taxonomyDisabled'   => __( 'Not used for this post type', 'rhdwp-related' ),
				'orderby'            => __( 'Order by', 'rhdwp-related' ),
				'lookback'           => __( 'Lookback (days)', 'rhdwp-related' ),
				'count'              => __( 'Number of posts', 'rhdwp-related' ),
				'heading'            => __( 'Heading text', 'rhdwp-related' ),
				'imageSize'          => __( 'Image size', 'rhdwp-related' ),
				'previewUnavailable' => __( 'Preview could not be loaded. Save and reload the editor, or check block settings.', 'rhdwp-related' ),
				'panelFormat'        => __( 'Format & layout', 'rhdwp-related' ),
				'showThumbnails'     => __( 'Show thumbnails', 'rhdwp-related' ),
				'showThumbnailsHelp' => __( 'Turn off for a title-only list you can style with block colors and typography.', 'rhdwp-related' ),
				'showHeading'        => __( 'Show heading', 'rhdwp-related' ),
				'headingLevel'       => __( 'Heading level', 'rhdwp-related' ),
				'showDate'           => __( 'Show post date', 'rhdwp-related' ),
				'listDividers'       => __( 'Dividers between items', 'rhdwp-related' ),
				'titleAlign'         => __( 'Title alignment', 'rhdwp-related' ),
				'columns'            => __( 'Columns (thumbnails)', 'rhdwp-related' ),
				'alignDefault'       => __( 'Default', 'rhdwp-related' ),
				'itemPadding'        => __( 'List item padding', 'rhdwp-related' ),
				'itemPaddingHelp'    => __( 'Padding inside each related post card or list row.', 'rhdwp-related' ),
				'headingStyleHelp'   => __( 'In the block Styles sidebar, use Colors and Typography → Heading to style the section title.', 'rhdwp-related' ),
			),
		);
	}

	/**
	 * Register the dynamic block.
	 *
	 * @return void
	 */
	public function register_block() {
		$editor_script = $this->register_editor_script();
		$style_handle  = $this->register_block_style();
		$editor_style  = $this->register_editor_style();

		register_block_type(
			RHDWP_RELATED_PATH,
			array(
				'editor_script' => $editor_script,
				'style'         => $style_handle,
				'editor_style'  => $editor_style,
			)
		);
	}
}

RHDWP_Related_Posts_Plugin::instance();