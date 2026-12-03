<?php
/**
 * Related Posts item markup.
 *
 * @package RHDWP_Related
 */

$image_size       = isset( $GLOBALS['_rhd_related_image_size'] ) ? $GLOBALS['_rhd_related_image_size'] : 'thumbnail';
$show_thumbnails  = ! empty( $GLOBALS['_rhd_related_show_thumbnails'] );
$show_date        = ! empty( $GLOBALS['_rhd_related_show_date'] );
$default_url      = RHDWP_RELATED_URL . 'img/default-thumbnail.png';
?>

<li class="related-post">
	<?php if ( $show_thumbnails ) : ?>
		<a class="related-post__thumbnail-link" href="<?php the_permalink(); ?>" rel="bookmark">
			<?php
			if ( has_post_thumbnail() ) {
				the_post_thumbnail(
					$image_size,
					array(
						'class' => 'related-post__thumbnail nopin',
					)
				);
			} else {
				printf(
					'<img class="related-post__thumbnail related-thumb-default" src="%1$s" alt="%2$s">',
					esc_url( $default_url ),
					esc_attr( get_the_title() )
				);
			}
			?>
		</a>
	<?php endif; ?>

	<div class="related-post__content">
		<p class="related-title">
			<a class="related-link" href="<?php the_permalink(); ?>" rel="bookmark"><?php the_title(); ?></a>
		</p>
		<?php if ( $show_date ) : ?>
			<time class="related-date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
				<?php echo esc_html( get_the_date() ); ?>
			</time>
		<?php endif; ?>
	</div>
</li>