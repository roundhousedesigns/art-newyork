<?php
/**
 * Related Posts item markup.
 *
 * @package RHDWP_Related
 */

$image_size  = isset( $GLOBALS['_rhd_related_image_size'] ) ? $GLOBALS['_rhd_related_image_size'] : 'thumbnail';
$default_url = RHDWP_RELATED_URL . 'img/default-thumbnail.png';
?>

<li class="related-post">
	<a href="<?php the_permalink(); ?>" rel="bookmark">
		<?php
		if ( has_post_thumbnail() ) {
			the_post_thumbnail(
				$image_size,
				array(
					'class' => 'nopin',
				)
			);
		} else {
			printf(
				'<img class="related-thumb-default" src="%1$s" alt="%2$s">',
				esc_url( $default_url ),
				esc_attr( get_the_title() )
			);
		}
		?>
	</a>

	<p class="related-title">
		<a class="related-link" href="<?php the_permalink(); ?>" rel="bookmark"><?php the_title(); ?></a>
	</p>
</li>