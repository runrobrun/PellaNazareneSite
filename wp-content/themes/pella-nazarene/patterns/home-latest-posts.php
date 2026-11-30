<?php
/**
 * Title: From the blog
 * Slug: pella-nazarene/home-latest-posts
 * Categories: pella-nazarene
 * Description: The three newest blog posts as cards, for the home page. Updates itself; shows nothing while there are no posts.
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"pn-from-blog","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull pn-from-blog" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
<div class="wp-block-group alignwide">
<!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">From the blog</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Something to carry into your week</h2>
<!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"pn-more"} -->
<p class="pn-more"><a href="/blog/">All posts →</a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:query {"queryId":7,"query":{"perPage":3,"pages":1,"offset":0,"postType":"post","order":"desc","orderBy":"date","sticky":"ignore","inherit":false},"align":"wide"} -->
<div class="wp-block-query alignwide">
<!-- wp:post-template {"className":"pn-blog-cards","layout":{"type":"grid","columnCount":3}} -->
<!-- wp:group {"className":"pn-blog-card","backgroundColor":"stone","layout":{"type":"default"}} -->
<div class="wp-block-group pn-blog-card has-stone-background-color has-background">
<!-- wp:post-featured-image {"aspectRatio":"3/2","sizeSlug":"medium_large","className":"pn-blog-card__image"} /-->
<!-- wp:group {"className":"pn-blog-card__body","layout":{"type":"default"}} -->
<div class="wp-block-group pn-blog-card__body">
<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"large"} /-->
<!-- wp:group {"className":"pn-blog-card__meta","fontSize":"small","layout":{"type":"flex","flexWrap":"wrap"}} -->
<div class="wp-block-group pn-blog-card__meta has-small-font-size">
<!-- wp:post-date /-->
<!-- wp:post-author-name /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- /wp:post-template -->
</div>
<!-- /wp:query -->
</div>
<!-- /wp:group -->
