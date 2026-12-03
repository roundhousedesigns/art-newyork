# RHDWP Related Posts

Dynamic block `rhd/related-posts` for the post editor and Site Editor. Matches related content by one or more taxonomies (including custom public taxonomies).

## Usage

- Insert the **Related Posts** block in the editor or a block template.
- Configure taxonomies and query options in the block sidebar (Inspector).
- Legacy PHP: `rhd_related_posts( $id, $taxonomy, $orderby, $days, $ppp, $text );`

## Theme override

Place `rhd-related.php` in the theme to customize each related item row.