<?php
/**
 * Title: Posted in
 * Slug: twentytwentyfive/hidden-written-by
 * Inserter: no
 *
 * Replaces the parent theme's "Written by" line: the site names no author on the page (owner decision,
 * 24 December 2026), so a post shows only its categories.
 *
 * @package TBE
 */

?>
<!-- wp:group {"style":{"spacing":{"blockGap":"0.2em","margin":{"bottom":"var:preset|spacing|60"}}},"fontSize":"small","layout":{"type":"flex","flexWrap":"wrap"}} -->
<div class="wp-block-group has-small-font-size" style="margin-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:paragraph -->
	<p><?php esc_html_e( 'In', 'tbe-child' ); ?></p>
	<!-- /wp:paragraph -->
	<!-- wp:post-terms {"term":"category","style":{"typography":{"fontWeight":"300"}}} /-->
</div>
<!-- /wp:group -->
