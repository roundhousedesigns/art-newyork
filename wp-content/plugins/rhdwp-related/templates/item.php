<?php
/**
 * Related Posts item markup.
 *
 * @package RHDWP_Related
 */

$image_size       = isset( $GLOBALS['_rhd_related_image_size'] ) ? $GLOBALS['_rhd_related_image_size'] : 'thumbnail';
$show_thumbnails  = ! empty( $GLOBALS['_rhd_related_show_thumbnails'] );
$show_date        = ! empty( $GLOBALS['_rhd_related_show_date'] );
$editor_preview   = ! empty( $GLOBALS['_rhd_related_editor_preview'] );
$default_url      = RHDWP_RELATED_URL . 'img/default-thumbnail.png';
$preview_link_atts = ' href="#" rel="bookmark" tabindex="-1" aria-disabled="true" onclick="return false;"';
?>

<li class="related-post">
	<?php if ( $show_thumbnails ) : ?>
		<a class="related-post__thumbnail-link"
			<?php
			if ( $editor_preview ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static preview attributes.
				echo $preview_link_atts;
			} else {
				printf( ' href="%s" rel="bookmark"', esc_url( get_permalink() ) );
			}
			?>
		>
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
			<a class="related-link"
				<?php
				if ( $editor_preview ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static preview attributes.
					echo $preview_link_atts;
				} else {
					printf( ' href="%s" rel="bookmark"', esc_url( get_permalink() ) );
				}
				?>
			><?php the_title(); ?></a>
		</p>
		<?php if ( $show_date ) : ?>
			<time class="related-date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
				<?php echo esc_html( get_the_date() ); ?>
			</time>
		<?php endif; ?>
	</div>
</li>