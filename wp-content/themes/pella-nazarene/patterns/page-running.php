<?php
/**
 * Title: Page: Lamppost Running
 * Slug: pella-nazarene/page-running
 * Categories: pella-nazarene
 * Inserter: false
 * Description: The Lamppost Running sign-up page at /running/ (FE-9). Created as a draft with create-pages.sh --draft running; see docs/running.md.
 */

defined( 'ABSPATH' ) || exit;

// The Prairie Fire Foundation's logo, unaltered, as the foundation approved on Dec 14, 2026. It ships with the theme, so nothing needs uploading.
// It's a Custom HTML block, not an Image block, because a theme file gets no srcset or lazy loading from WordPress; the page test wants both.
// This pattern is saved into the page once, by create-pages.sh under WP-CLI, where is_ssl() is false and the theme
// address comes out as http://. Take the scheme from the site's own address instead, so the live page gets https.
$pn_partner_logo = esc_url( set_url_scheme( get_theme_file_uri( 'assets/images/partners/prairie-fire-foundation-logo.png' ), wp_parse_url( home_url(), PHP_URL_SCHEME ) ) );
?>
<!-- wp:group {"align":"full","className":"pn-page-header","backgroundColor":"accent-3","textColor":"base","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull pn-page-header has-base-color has-accent-3-background-color has-text-color has-background">
<!-- wp:group {"align":"wide","className":"pn-page-header__content","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide pn-page-header__content">
<!-- wp:paragraph {"className":"is-style-eyebrow","textColor":"rust-light"} -->
<p class="is-style-eyebrow has-rust-light-color has-text-color">Lamppost Running · Spring 2027</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":1,"className":"pn-page-header__title"} -->
<h1 class="wp-block-heading pn-page-header__title">Run your first 5K.<br>Grow in faith.<br>Do it with neighbors.</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"pn-page-header__lead","fontSize":"medium"} -->
<p class="pn-page-header__lead has-medium-font-size">A 12-week group for running or walking, Bible study, and friendship. We meet Saturdays at 8:00&nbsp;AM starting February 13 and finish together at the Klompen Classic 5K.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button {"backgroundColor":"rust","textColor":"base"} -->
<div class="wp-block-button"><a class="wp-block-button__link has-base-color has-rust-background-color has-text-color has-background wp-element-button" href="https://lamppostministries.com/pages/ia-pella-pella-nazarene-church">Sign up by Jan 24</a></div>
<!-- /wp:button -->
<!-- wp:button {"backgroundColor":"base","textColor":"accent-3"} -->
<div class="wp-block-button"><a class="wp-block-button__link has-accent-3-color has-base-background-color has-text-color has-background wp-element-button" href="#key-dates">Come to an info night</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"pn-infobar","backgroundColor":"navy-deep","textColor":"base","style":{"spacing":{"padding":{"top":"var:preset|spacing|30","bottom":"var:preset|spacing|30"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull pn-infobar has-base-color has-navy-deep-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30)">
<!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"wrap"}} -->
<div class="wp-block-group alignwide">
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size"><strong>Saturdays</strong> · 8:00 to 9:45&nbsp;AM · Feb 13 to May 1</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">Fellowship Center, Pella Church of the Nazarene, 303 University Street</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size"><strong>Sign up by Sunday, January 24</strong></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:columns {"verticalAlignment":"center","align":"wide"} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center">
<!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center">
<!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">What it is</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">More than a running club</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Lamppost Running is a national program from Lamppost Ministries that brings people together to train for a race and study the Bible. Each Saturday we watch a short video, talk through the study <em>More Than Neighbors: A Biblical Worldview of Community</em>, and then run or walk together. The rest of the week you train on your own with a plan that fits you.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>It ends in May at the Klompen Classic 5K, where we cross the finish line together.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
<!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">A Saturday morning</h3>
<!-- /wp:heading -->
<!-- wp:list -->
<ul class="wp-block-list">
<!-- wp:list-item -->
<li><strong>8:00&nbsp;AM</strong> · Welcome, a short video, and discussion</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><strong>8:35&nbsp;AM</strong> · Run or walk together, with a leader at the front and the back</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><strong>9:20&nbsp;AM</strong> · Light breakfast</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><strong>9:45&nbsp;AM</strong> · Closing prayer, and you’re on your way</li>
<!-- /wp:list-item -->
</ul>
<!-- /wp:list -->
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">Meet in the Fellowship Center at the church, 303 University Street. Dress for the weather and bring water.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","backgroundColor":"stone","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-stone-background-color has-background" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide">
<!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">Is this for me?</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Yes, at any pace</h2>
<!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"wide","className":"pn-tiles","layout":{"type":"grid","minimumColumnWidth":"15rem"}} -->
<div class="wp-block-group alignwide pn-tiles">
<!-- wp:group {"className":"pn-tile","backgroundColor":"base","layout":{"type":"default"}} -->
<div class="wp-block-group pn-tile has-base-background-color has-background">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Never run before?</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Perfect. There’s a Couch to 5K plan, and we’ll start where you are.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"pn-tile","backgroundColor":"base","layout":{"type":"default"}} -->
<div class="wp-block-group pn-tile has-base-background-color has-background">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Rather walk?</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Walkers are welcome. A walk captain leads the walking group every Saturday.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"pn-tile","backgroundColor":"base","layout":{"type":"default"}} -->
<div class="wp-block-group pn-tile has-base-background-color has-background">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Already a runner?</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Plans go from 5K to 10K, half, and full marathon, at beginner, intermediate, and advanced levels.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"pn-tile","backgroundColor":"base","layout":{"type":"default"}} -->
<div class="wp-block-group pn-tile has-base-background-color has-background">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Not sure about the faith part?</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Come as you are, questions and all. You don’t need to attend our church to join.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"pn-band-navy","backgroundColor":"accent-3","textColor":"base","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull pn-band-navy has-base-color has-accent-3-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:columns {"verticalAlignment":"center","align":"wide"} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center">
<!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center">
<!-- wp:paragraph {"className":"is-style-eyebrow","textColor":"rust-light"} -->
<p class="is-style-eyebrow has-rust-light-color has-text-color">Miles for water</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Every mile gives clean water</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>For every mile our group walks or runs, Pella Nazarene will give <strong>$1</strong> to the <a href="https://prairiefire.foundation/">Prairie Fire Foundation</a>, an Iowa nonprofit that supports clean water projects in places like Tanzania and Honduras.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>The foundation estimates that about $5 provides clean water for one person. That’s about five miles.</p>
<!-- /wp:paragraph -->
<!-- wp:group {"className":"pn-partner-logo","style":{"spacing":{"padding":{"top":"var:preset|spacing|20","right":"var:preset|spacing|20","bottom":"var:preset|spacing|20","left":"var:preset|spacing|20"}},"border":{"radius":"8px"}},"backgroundColor":"base","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"center"}} -->
<div class="wp-block-group pn-partner-logo has-base-background-color has-background" style="border-radius:8px;padding-top:var(--wp--preset--spacing--20);padding-right:var(--wp--preset--spacing--20);padding-bottom:var(--wp--preset--spacing--20);padding-left:var(--wp--preset--spacing--20)"><!-- wp:html -->
<a href="https://prairiefire.foundation/"><img src="<?php echo $pn_partner_logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped with esc_url() above. ?>" alt="Prairie Fire Foundation" width="800" height="325" srcset="<?php echo $pn_partner_logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped with esc_url() above. ?> 800w" sizes="220px" loading="lazy" style="display:block;width:220px;height:auto"></a>
<!-- /wp:html --></div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">How it works</h3>
<!-- /wp:heading -->
<!-- wp:list -->
<ul class="wp-block-list">
<!-- wp:list-item -->
<li>Walk or run. Every mile counts the same, at any pace.</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Count all your miles during the 12 weeks, with the group or on your own.</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Tell us your total each week. The church makes the gift, so there’s nothing for you to raise or pay.</li>
<!-- /wp:list-item -->
</ul>
<!-- /wp:list -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide">
<!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">Mark your calendar</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"anchor":"key-dates"} -->
<h2 class="wp-block-heading" id="key-dates">Key dates</h2>
<!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:table {"hasFixedLayout":false,"align":"wide","className":"pn-week"} -->
<figure class="wp-block-table alignwide pn-week"><table><thead><tr><th>When</th><th>What</th><th>Where</th></tr></thead><tbody><tr><td>Thu, Jan 14 · 6:30&nbsp;PM</td><td>Info night</td><td>Fellowship Center, lower level</td></tr><tr><td>Sun, Jan 17 · 2:00&nbsp;PM</td><td>Info night</td><td>Fellowship Center, lower level</td></tr><tr><td>Sun, Jan 24</td><td><strong>Sign-up deadline</strong></td><td>Online</td></tr><tr><td>Sat, Feb 13 · 8:00&nbsp;AM</td><td><strong>Kickoff</strong>, then every Saturday through May 1</td><td>At the church</td></tr><tr><td>Sat, Mar 27</td><td>Easter weekend: no meeting, do that week on your own</td><td>Wherever you are</td></tr><tr><td>Wed, Apr 21 · 7:00&nbsp;PM</td><td>Practice 5K</td><td>Around Pella</td></tr><tr><td>Wed, May 5 · 7:00&nbsp;PM</td><td><strong>Klompen Classic 5K</strong></td><td>Pella</td></tr><tr><td>A Sunday in May</td><td>Celebration Sunday (date to be announced)</td><td>At the church</td></tr></tbody></table></figure>
<!-- /wp:table -->
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">Come to an info night to see what’s in the kit, meet the leaders, and ask anything. You can sign up on the spot.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","backgroundColor":"stone","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-stone-background-color has-background" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:columns {"align":"wide"} -->
<div class="wp-block-columns alignwide">
<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">What it costs</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">One kit, $49</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>You sign up by ordering your Participant Kit on Lamppost’s registration page for our group. It’s <strong>$49</strong> with free shipping when you sign up by <strong>Sunday, January 24</strong>. Choose running or walking and your tee size, and we’ll have your kit for you at the church.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>Your Klompen Classic entry is on us.</strong> The church covers it for everyone in the group.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">After January 24, kits are full price ($59) plus shipping.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">The kit includes</h3>
<!-- /wp:heading -->
<!-- wp:list -->
<ul class="wp-block-list">
<!-- wp:list-item -->
<li>A Lamppost Community tee</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>The book <em>More Than Neighbors</em> in print, eBook, and audio</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>The Study Guide</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Training plans for every level</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Decals</li>
<!-- /wp:list-item -->
</ul>
<!-- /wp:list -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:0">
<!-- wp:columns {"verticalAlignment":"center","align":"wide"} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center">
<!-- wp:column {"verticalAlignment":"center","width":"40%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:40%">
<?php echo pn_photo_block( 'lamppost-leaders', 'half', '', 'Rob and Robin at the 2023 Klompen Classic 5K.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside pn_photo_block(). ?>
</div>
<!-- /wp:column -->
<!-- wp:column {"verticalAlignment":"center","width":"60%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:60%">
<!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">Your leaders</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Meet Rob and Robin</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>We’re Rob and Robin Hammann. Rob is an associate pastor here at Pella Nazarene, and together we coach Pella cross country. We’ve raced everything from the track to the marathon, but some of our favorite miles are the slow ones, side by side with friends.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>We ran the Klompen Classic together in 2023, and this May we’d love to cross that finish line with you. Starting from the couch? Coming back after years away? We’ll be right there with you every Saturday.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide">
<!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">Questions</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Good to know</h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"pn-faq","layout":{"type":"default"}} -->
<div class="wp-block-group pn-faq">
<!-- wp:details -->
<details class="wp-block-details"><summary>Do I need to be a runner?</summary><!-- wp:paragraph -->
<p>No. Beginners and walkers are welcome, and there’s a plan for every level.</p>
<!-- /wp:paragraph -->
</details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary>Do I need to go to church here?</summary><!-- wp:paragraph -->
<p>No. Lamppost Running is for our church family and our neighbors. Bring a friend.</p>
<!-- /wp:paragraph -->
</details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary>Do I have to raise money for clean water?</summary><!-- wp:paragraph -->
<p>No. The church makes the gift. You just walk or run, and tell us your miles.</p>
<!-- /wp:paragraph -->
</details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary>What happens after I sign up?</summary><!-- wp:paragraph -->
<p>We’ll email you a short form asking for an emergency contact, whether you need childcare, and a few other details. Everyone taking part fills one out, even if one person ordered the kits for your family.</p>
<!-- /wp:paragraph -->
</details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary>What if I miss a Saturday?</summary><!-- wp:paragraph -->
<p>Life happens. Catch up on the week’s video and study on your own, and keep training on your plan.</p>
<!-- /wp:paragraph -->
</details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary>What about the weather?</summary><!-- wp:paragraph -->
<p>We always meet inside. If it’s icy or dangerously cold, we skip the group run, and we’ll text you that morning.</p>
<!-- /wp:paragraph -->
</details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary>Is there childcare?</summary><!-- wp:paragraph -->
<p>If you need childcare on Saturdays, say so on the short form we email you after you sign up. We’ll let families know by January 25.</p>
<!-- /wp:paragraph -->
</details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary>How long does it last?</summary><!-- wp:paragraph -->
<p>Twelve weeks: eleven Saturdays from February 13 to May 1, then the race on May 5. We’re done by 9:45&nbsp;AM each Saturday.</p>
<!-- /wp:paragraph -->
</details>
<!-- /wp:details -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"pn-band-navy","backgroundColor":"accent-3","textColor":"base","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull pn-band-navy has-base-color has-accent-3-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide">
<!-- wp:heading -->
<h2 class="wp-block-heading">Ready to run with us?</h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Sign up by Sunday, January 24. Questions? Reach out to Pastor Rob Hammann.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button {"backgroundColor":"rust","textColor":"base"} -->
<div class="wp-block-button"><a class="wp-block-button__link has-base-color has-rust-background-color has-text-color has-background wp-element-button" href="https://lamppostministries.com/pages/ia-pella-pella-nazarene-church">Sign up now</a></div>
<!-- /wp:button -->
<!-- wp:button {"backgroundColor":"base","textColor":"accent-3"} -->
<div class="wp-block-button"><a class="wp-block-button__link has-accent-3-color has-base-background-color has-text-color has-background wp-element-button" href="/contact/">Contact us</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
