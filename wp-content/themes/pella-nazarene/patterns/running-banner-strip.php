<?php
/**
 * Title: Lamppost Running banner A: strip above the hero
 * Slug: pella-nazarene/running-banner-strip
 * Categories: pella-nazarene
 * Keywords: lamppost, running, banner, announcement
 * Description: A thin rust strip for the very top of the Home page, before the hero, pointing to /running/ (FE-9). Insert it on the day the page goes live; see docs/running.md.
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"pn-infobar pn-announce","backgroundColor":"rust","textColor":"base","style":{"spacing":{"padding":{"top":"var:preset|spacing|20","bottom":"var:preset|spacing|20"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull pn-infobar pn-announce has-base-color has-rust-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--20);padding-bottom:var(--wp--preset--spacing--20)">
<!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignwide">
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size"><strong>New this spring: Lamppost Running.</strong> Run or walk, study the Bible, and train for the Klompen Classic together. Saturdays at 8:00&nbsp;AM from Feb 13.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size"><a href="/running/"><strong>Sign up by Jan 24 →</strong></a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
