#!/usr/bin/env bash
# shellcheck disable=SC2015,SC2016  # test helpers: "a && ok || bad" is intended; PHP for `wp eval` is deliberately single-quoted
# Runs INSIDE the wordpress:cli container (see pages-check.sh). Throwaway.
set -uo pipefail
BASE=http://127.0.0.1:8080
W=/tmp/wp; mkdir -p "$W"; cd "$W" || exit 1
export WP_CLI_CACHE_DIR=/tmp/wpcache
wp() { php -d memory_limit=512M /usr/local/bin/wp "$@"; }
PASS=0; FAIL=0
ok()  { PASS=$((PASS+1)); echo "  ok    $1"; }
bad() { FAIL=$((FAIL+1)); echo "  FAIL  $1"; }
expect_eq()       { [[ "$2" == "$3" ]] && ok "$1" || bad "$1 (got '$2', wanted '$3')"; }
expect_contains() { grep -qF -- "$3" <<<"$2" && ok "$1" || bad "$1 (missing: $3)"; }
expect_lacks()    { grep -qF -- "$3" <<<"$2" && bad "$1 (should not contain: $3)" || ok "$1"; }
setup_fail() { echo "SETUP FAILED: $1"; exit 1; }
pages() { wp post list --post_type=page --post_status=any --format=count; }
S=/tmp/scripts; cp -R /repo/scripts "$S"   # a copy, so BREAK can damage it
create() { bash "$S/create-pages.sh" "$W" "$@" 2>&1; }

echo "== Setup: real WordPress, Twenty Twenty-Five, our theme, the sermon plugin"
wp core download --quiet >/dev/null || setup_fail "core download"
wp config create --dbname=wp --dbuser=root --dbpass=root --dbhost=pn-pages-db --skip-check --quiet
for _ in $(seq 1 45); do mysql -h pn-pages-db -uroot -proot -e 'select 1' wp >/dev/null 2>&1 && break; sleep 2; done
wp core install --url="$BASE" --title="Pella Nazarene" --admin_user=boss --admin_password='Admin-pass-1!' --admin_email=boss@example.test --skip-email --quiet || setup_fail "core install"
wp theme install twentytwentyfive --quiet || setup_fail "installing Twenty Twenty-Five"
cp -R /repo/wp-content/themes/pella-nazarene wp-content/themes/
mkdir -p wp-content/plugins; cp -R /repo/wp-content/plugins/pn-sermons wp-content/plugins/
wp theme activate pella-nazarene --quiet || setup_fail "activating our theme"
mkdir -p wp-content/mu-plugins && cp /repo/wp-content/mu-plugins/pn-forms.php /repo/wp-content/mu-plugins/pn-analytics.php /repo/wp-content/mu-plugins/pn-seo.php /repo/wp-content/mu-plugins/pn-placeholders.php wp-content/mu-plugins/   # Fluent Forms is not installed in this test: [pn_form] must quietly show nothing
wp plugin activate pn-sermons --quiet || setup_fail "activating the sermon plugin"
wp rewrite structure '/%postname%/' --hard --quiet
wp post delete 1 2 3 --force --quiet >/dev/null 2>&1   # WordPress's sample post, sample page, and privacy-policy draft

# BREAK=<name> damages the copy under test; the checks must then fail.
T=wp-content/themes/pella-nazarene
break_it() {  # file, exact old text, new text
	php -r '[$f, $a, $b] = array_slice($argv, 1); $t = file_get_contents($f); if (substr_count($t, $a) !== 1) { exit(1); } file_put_contents($f, str_replace($a, $b, $t));' "$@" || setup_fail "break '$BREAK' did not apply"
}
case "${BREAK:-}" in
	"") ;;
	hash-link)   break_it $T/patterns/page-new-here.php 'href="#plan-your-visit">Plan a Visit' 'href="#">Plan a Visit' ;;
	eastern)     break_it $T/patterns/page-contact.php '<strong>Address:</strong>' '<strong>Address (Eastern Time):</strong>' ;;
	lorem)       break_it $T/patterns/page-giving.php 'Thank you for your support!' 'Lorem ipsum dolor sit amet.' ;;
	dead-link)   break_it $T/patterns/page-home.php 'href="/kids/">Pella Nazarene Kids' 'href="/kidz/">Pella Nazarene Kids' ;;
	bad-anchor)  break_it $T/patterns/page-home.php 'href="/new-here/#plan-your-visit">Plan your visit' 'href="/new-here/#plan-your-vist">Plan your visit' ;;
	old-phone)   break_it $T/patterns/page-contact.php 'tel:+16416281818' 'tel:641628-1818' ;;
	two-h1)      break_it $T/patterns/page-about-us.php '<!-- wp:heading -->
<h2 class="wp-block-heading">Our mission</h2>' '<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Our mission</h1>' ;;
	lost-link)   break_it $T/patterns/page-resources.php '<li><a href="https://nazarene.org/the-cause/">The Cause</a></li>' '' ;;
	iframe)      break_it $T/patterns/page-new-here.php '[pn_sermon_video id="Woo47EbtMJw"]' '<iframe src="https://www.youtube.com/embed/Woo47EbtMJw"></iframe>' ;;
	hardcolor)   break_it $T/patterns/page-kids.php '<p class="is-style-subheading">Your kids' '<p class="is-style-subheading" style="color:#ff0000">Your kids' ;;
	no-header)   break_it $T/templates/archive-pn_sermon.html '{"slug":"header","tagName":"header"}' '{"slug":"header","theme":"twentytwentyfive"}' ;;
	no-alt)      break_it $T/assets/images/photos/manifest.json '"alt": "Todd Olson, co-pastor"' '"alt": ""' ;;
	missing-photo) break_it $T/assets/images/photos/manifest.json '"slug": "home-hero"' '"slug": "missing-photo"' ;;
	no-photos)   break_it $T/functions.php "require_once get_theme_file_path( 'inc/photos.php' );" "" ;;
	eager-photos) break_it $T/inc/photos.php 'return is_front_page() || pn_blog_lead_image_id() || ( is_singular( '"'post'"' ) && has_post_thumbnail() ) ? 1 : 0;' 'return 3;' ;;
	no-preload)  break_it $T/inc/photos.php "pn_front_page_hero_id() : pn_blog_lead_image_id();" "0 : 0;" ;;
	big-sizes)   break_it $T/inc/photos.php "'col'     => '(max-width: 781px) 100vw, 340px'," "'col'     => ''," ;;
	plain-links) break_it $S/create-pages.php "'/%postname%/' );
	WP_CLI::log( 'Permalinks were" "'' );
	WP_CLI::log( 'Permalinks were" ;;
	silent-photos) break_it $S/create-pages.php 'WP_CLI::warning( "Photo ' 'WP_CLI::warning( "' ;;
	old-spelling) break_it $T/patterns/page-events.php 'Every Wednesday, 7:00' 'Every Wedensday, 7:00' ;;
	no-groups)    break_it $T/patterns/page-small-groups.php 'churchcenter.com/groups' 'churchcenter.com/group' ;;
	blog-nav)    break_it $T/patterns/header.php "echo \$pn_link( __( 'Blog', 'pella-nazarene' ), '/blog/' ), \"\\n\\t\\t\\t\";" "" ;;
	blog-empty)  break_it $T/templates/home.html 'No posts yet.' 'Nothing.' ;;
	ga-everywhere) break_it wp-content/mu-plugins/pn-analytics.php "'production' === wp_get_environment_type()" "true" ;;
	ga-for-staff)  break_it wp-content/mu-plugins/pn-analytics.php "&& ! is_user_logged_in()" "" ;;
	ga-ignores-gpc) break_it wp-content/mu-plugins/pn-analytics.php "navigator.globalPrivacyControl === true || " "" ;;
	wrong-hours)  break_it $T/parts/service-info.html 'Wednesday 4–&#8288;7&nbsp;PM' 'Wednesday 9&nbsp;AM–&#8288;12&nbsp;PM' ;;
	hours-drift)  break_it wp-content/mu-plugins/pn-seo.php "array( 'Wednesday', '16:00', '19:00' )," "array( 'Wednesday', '16:30', '19:00' )," ;;
	no-description) break_it wp-content/mu-plugins/pn-seo.php "return pn_seo_shorten( \$text );" "return '';" ;;
	no-share-image) break_it wp-content/mu-plugins/pn-seo.php "photos/og-default.jpg" "photos/missing.jpg" ;;
	same-words)  break_it $T/patterns/page-home.php '>Full calendar →</a>' '>Find a group →</a>' ;;
	posts-heading) break_it $T/inc/sections.php "array( 'pn-from-blog', " "array( " ;;
	posts-sticky) break_it $T/patterns/home-latest-posts.php '"sticky":"ignore"' '"sticky":""' ;;
	posts-four)  break_it $T/patterns/home-latest-posts.php '"perPage":3' '"perPage":4' ;;
	posts-sizes) break_it $T/inc/sections.php "pn_photo_sizes( \$kind )" "'100vw'" ;;
	posts-oldest) break_it $T/patterns/home-latest-posts.php '"order":"desc"' '"order":"asc"' ;;
	posts-none)  break_it $T/patterns/page-home.php "<?php require __DIR__ . '/home-latest-posts.php'; ?>" "" ;;
	blog-title)  break_it $T/inc/blog.php 'return $id ? get_the_title( $id ) : null;' 'return null;' ;;
	blog-sticky) break_it $T/inc/blog.php "\$query->set( 'ignore_sticky_posts', true );" "" ;;
	blog-split)  break_it $T/inc/blog.php "->posts, \$large ) );" "->posts, 0 ) );" ;;
	blog-page2)  break_it $T/inc/blog.php 'is_paged() ? 0 : 1' '1' ;;
	blog-restore) break_it $T/inc/blog.php '		pn_blog_show_posts( null );' '' ;;
	blog-more)   break_it $T/inc/sections.php ", 'pn-blog-more' )" " )" ;;
	blog-overlap) break_it $T/inc/blog.php '&& ! is_paged() && have_posts()' '' ;;
	blog-tile)   break_it $T/inc/blog.php "pn-blog-tile" "pn-none" ;;
	blog-face)   break_it $T/inc/blog.php "pn_photo_id( 'staff-' . \$slug )" "0" ;;
	blog-speaker) break_it $T/inc/blog.php '$term ? PN_Sermons\Speakers::photo_id( $term )' '$term ? 0' ;;
	blog-lead)   break_it $T/inc/photos.php "add_action( 'template_redirect', 'pn_blog_lead_image_id' );" "" ;;
	blog-grid-sizes) break_it $T/inc/sections.php "'pn-blog-grid__image'    => 'grid'" "'pn-blog-grid__image'    => 'card'" ;;
	blog-lazy)   break_it $T/inc/photos.php '|| pn_blog_lead_image_id() ||' '||' ;;
	running-live) break_it $S/create-pages.php "'post_status'  => 'draft'," "'post_status'  => 'publish'," ;;
	running-always) break_it $S/create-pages.php "	'small-groups' => 'Small Groups'," "	'small-groups' => 'Small Groups',
	'running'   => 'Lamppost Running'," ;;
	placeholder-live) break_it wp-content/mu-plugins/pn-placeholders.php "array( 'publish', 'future' )" "array()" ;;
	running-anchor) break_it $T/patterns/page-running.php 'href="#key-dates"' 'href="#info-nights"' ;;
	banner-link) break_it $T/patterns/running-banner-strip.php 'href="/running/"' 'href="/runing/"' ;;
	logo-scheme) break_it $T/patterns/page-running.php "set_url_scheme( get_theme_file_uri( 'assets/images/partners/prairie-fire-foundation-logo.png' ), wp_parse_url( home_url(), PHP_URL_SCHEME ) )" "get_theme_file_uri( 'assets/images/partners/prairie-fire-foundation-logo.png' )" ;;
	leaders-photo) break_it $T/patterns/page-running.php "pn_photo_block( 'lamppost-leaders', 'half', '', 'Rob and Robin at the 2023 Klompen Classic 5K.' )" "pn_photo_block( 'lamppost-leaders', 'full' )" ;;
	*) setup_fail "unknown BREAK" ;;
esac

if [[ "${BREAK:-}" == missing-photo ]]; then
	echo "== An incomplete photo import does not create or replace pages"
	wp post create --post_type=page --post_status=publish --post_name=home --post_title="Existing Home" --post_content="Staff edit" --quiet
	out="$(create --replace home 2>&1 || true)"
	expect_contains "the missing photo slug is reported" "$out" "Photo 'missing-photo'"
	expect_contains "the missing photo file is reported" "$out" "assets/images/photos/missing-photo.webp is not in the theme"
	expect_contains "reports that no pages were created" "$out" "No pages were created or replaced"
	expect_eq "no pages are created after an incomplete import" "$(pages)" "1"
	expect_eq "an existing page is not replaced" "$(wp post list --post_type=page --name=home --field=post_content)" "Staff edit"
	echo
	echo "Passed: $PASS   Failed: $FAIL"
	[[ $FAIL -eq 0 ]]
	exit
fi

echo "== 0. A photo that cannot be saved is explained, and nothing is half-done"
rm -rf wp-content/uploads && touch wp-content/uploads   # a file where the folder should be: nothing can be saved, whoever runs this
out="$(create)"
rm -f wp-content/uploads && mkdir -p wp-content/uploads
expect_contains "names the photo that failed" "$out" "Photo 'home-hero'"
expect_contains "gives the real reason" "$out" "writable"
expect_contains "points at the web user" "$out" "PN_WP_USER"
expect_contains "stops" "$out" "No pages were created or replaced"
expect_eq "no page was created" "$(pages)" "0"
expect_eq "no photo was added" "$(wp post list --post_type=attachment --format=count)" "0"

echo "== 1. First run creates the nine pages"
wp rewrite structure "" --hard --quiet   # a new server starts on Plain permalinks
out="$(create)"
expect_contains "it fixes Plain permalinks" "$out" "set them to /%postname%/"
expect_eq "pretty permalinks are on" "$(wp option get permalink_structure)" "/%postname%/"
rules="$(wp rewrite list --format=csv)"
expect_contains "sermon archive rewrite rule exists" "$rules" "index.php?post_type=pn_sermon"
expect_contains "single sermon rewrite rule exists" "$rules" 'index.php?pn_sermon=$matches[1]'
expect_contains "sermon series rewrite rule exists" "$rules" 'index.php?pn_series=$matches[1]'
expect_contains "sermon speaker rewrite rule exists" "$rules" 'index.php?pn_speaker=$matches[1]'
expect_contains "sermon scripture rewrite rule exists" "$rules" 'index.php?pn_scripture=$matches[1]'
for s in home new-here about-us kids giving contact resources events small-groups blog prayer privacy; do expect_contains "created $s" "$out" "Created '$s'"; done
expect_eq "twelve pages exist" "$(pages)" "12"
expect_eq "the Blog page is the posts page" "$(wp post get "$(wp option get page_for_posts)" --field=post_name)" "blog"
expect_eq "Home is the front page" "$(wp option get show_on_front) $(wp post get "$(wp option get page_on_front)" --field=post_name)" "page home"
expect_eq "all are published" "$(wp post list --post_type=page --post_status=publish --format=count)" "12"
expect_eq "a normal run does not make the not-yet-live Lamppost Running page" "$(wp post list --post_type=page --name=running --post_status=any --format=count)" "0"

expect_eq "all 14 photos are in the media library" "$(wp post list --post_type=attachment --format=count)" "14"
expect_eq "each photo has its alt text from the manifest" "$(wp post meta get "$(wp post list --post_type=attachment --meta_key=_pn_photo --meta_value=staff-floyd-ware --field=ID)" _wp_attachment_image_alt)" "Floyd Ware, associate pastor"

echo "== 2. Running it again changes nothing"
before="$(wp post list --post_type=page --format=csv --fields=ID,post_modified | md5sum)"
out="$(create)"
expect_eq "no new pages" "$(pages)" "12"
expect_contains "says it kept them" "$out" "Kept 'about-us'"
expect_lacks "creates nothing the second time" "$out" "Created"
expect_eq "no photo is added twice" "$(wp post list --post_type=attachment --format=count)" "14"
expect_eq "no page was modified" "$(wp post list --post_type=page --format=csv --fields=ID,post_modified | md5sum)" "$before"
echo "   (staff edit a page)"
id="$(wp post list --post_type=page --name=kids --field=ID)"
wp post update "$id" --post_content="<!-- wp:paragraph --><p>Edited by staff</p><!-- /wp:paragraph -->" --quiet
create >/dev/null
expect_contains "a staff edit survives a re-run" "$(wp post get "$id" --field=post_content)" "Edited by staff"
out="$(create --replace kids)"
expect_contains "--replace resets that page" "$out" "Replaced the text of 'kids'"
expect_contains "...to the pattern text" "$(wp post get "$id" --field=post_content)" "birth through age 12"
out="$(create --replace nonsense)"
expect_contains "an unknown page name is refused" "$out" "Unknown page 'nonsense'"
res_id="$(wp post list --post_type=page --name=resources --field=ID)"
wp post update "$res_id" --post_status=trash --quiet
out="$(create)"
expect_contains "a trashed page is not recreated" "$out" "'resources' is in the trash"
expect_eq "still no duplicate (11 live + 1 in the trash)" "$(wp post list --post_type=page --post_status=publish --format=count) $(wp post list --post_type=page --post_status=trash --format=count)" "11 1"
wp post update "$res_id" --post_status=publish --quiet
echo "   (staff choose a different front page first)"
wp option update show_on_front posts --quiet; wp option update page_on_front 0 --quiet
create >/dev/null
expect_eq "front page is set when none was chosen" "$(wp option get show_on_front)" "page"
wp option update page_on_front "$(wp post list --post_type=page --name=about-us --field=ID)" --quiet
create >/dev/null
expect_eq "a front page staff chose is not overridden" "$(wp post get "$(wp option get page_on_front)" --field=post_name)" "about-us"
wp option update page_on_front "$(wp post list --post_type=page --name=home --field=ID)" --quiet
wp option update show_on_front posts --quiet; wp option update page_on_front 0 --quiet
home_id="$(wp post list --post_type=page --name=home --field=ID)"
wp post update "$home_id" --post_status=draft --quiet
create >/dev/null
expect_eq "an unpublished Home leaves the current front-page setting alone" "$(wp option get show_on_front) $(wp option get page_on_front)" "posts 0"
wp post update "$home_id" --post_status=publish --quiet
create >/dev/null
expect_eq "a published Home can become the front page" "$(wp option get show_on_front) $(wp post get "$(wp option get page_on_front)" --field=post_name)" "page home"

echo "   (media slug conflicts with a page)"
kids_id="$(wp post list --post_type=page --name=kids --field=ID)"
wp post delete "$kids_id" --force --quiet
media_id="$(wp post create --post_type=attachment --post_status=inherit --post_title="Media collision" --post_name=kids --post_content="Keep this description." --porcelain)"
out="$(create --replace kids 2>&1 || true)"
expect_contains "an attachment slug conflict is reported" "$out" "conflicts with an attachment"
expect_eq "the attachment description is preserved" "$(wp post get "$media_id" --field=post_content)" "Keep this description."
wp post delete "$media_id" --force --quiet
out="$(create)"
expect_contains "Kids is created after the attachment is removed" "$out" "Created 'kids'"

echo "== 2b. Lamppost Running (FE-9): made only when asked, and only as a draft"
mv wp-content/mu-plugins/pn-placeholders.php /tmp/   # the script on its own: the publish guard (4d) must not be what keeps it a draft
out="$(create --draft running)"
mv /tmp/pn-placeholders.php wp-content/mu-plugins/
expect_contains "--draft running makes it" "$out" "Created 'running' as a draft"
running_id="$(sed -n "s/.*Created 'running' as a draft (page \([0-9]*\)).*/\1/p" <<<"$out")"
expect_eq "...as a draft" "$(wp post get "$running_id" --field=post_status)" "draft"
expect_eq "...titled Lamppost Running" "$(wp post get "$running_id" --field=post_title)" "Lamppost Running"
expect_contains "...with its search description" "$(wp post get "$running_id" --field=post_excerpt)" "Klompen Classic 5K"
expect_contains "...and the page text, with Lamppost's sign-up link" "$(wp post get "$running_id" --field=post_content)" "https://lamppostministries.com/pages/ia-pella-pella-nazarene-church"
expect_lacks "...and no placeholder" "$(wp post get "$running_id" --field=post_content)" "REPLACE-WITH-"
expect_eq "...and the other pages are still the twelve published ones" "$(wp post list --post_type=page --post_status=publish --format=count)" "12"
wp post update "$running_id" --post_content="<!-- wp:paragraph --><p>Staff draft</p><!-- /wp:paragraph -->" --quiet
out="$(create --draft running)"
expect_contains "running it again keeps the draft" "$out" "Kept 'running'"
expect_eq "...without a second copy" "$(wp post list --post_type=page --name=running --post_status=any --format=count)" "1"
expect_contains "...or replacing staff edits" "$(wp post get "$running_id" --field=post_content)" "Staff draft"
wp post delete "$running_id" --force --quiet
out="$(create --draft running)"
running_id="$(sed -n "s/.*Created 'running' as a draft (page \([0-9]*\)).*/\1/p" <<<"$out")"
expect_contains "(made again from the pattern for the next checks)" "$(wp post get "$running_id" --field=post_content)" "Ready to run with us?"
expect_contains "an unknown draft page is refused" "$(create --draft nonsense)" "Unknown draft page 'nonsense'"
expect_contains "--draft with no name is refused" "$(create --draft)" "--draft needs at least one page name"
kids_id="$(wp post list --post_type=page --name=kids --field=ID)"
wp post update "$kids_id" --post_content="<!-- wp:paragraph --><p>Kids staff edit</p><!-- /wp:paragraph -->" --quiet
expect_contains "--replace kids --draft (no draft name) is refused" "$(create --replace kids --draft)" "--draft needs at least one page name"
expect_contains "--replace --draft running (no page to replace) is refused" "$(create --replace --draft running)" "--replace needs at least one page name"
expect_contains "...and neither one changed anything" "$(wp post get "$kids_id" --field=post_content)" "Kids staff edit"
create --replace kids >/dev/null
expect_contains "it cannot be --replace'd into a published page" "$(create --replace running)" "Unknown page 'running'"
# Production's address is https, but create-pages.sh saves the page under WP-CLI, where is_ssl() is false, so WordPress
# builds theme addresses with http://. The Prairie Fire logo must take the site's own scheme. This site is http, so give
# it an https address just long enough to render the pattern, then put the http one back.
wp option update home "${BASE/http:/https:}" --quiet; wp option update siteurl "${BASE/http:/https:}" --quiet
logo="$(wp eval 'echo is_ssl() ? "is_ssl " : "not_ssl "; $p = WP_Block_Patterns_Registry::get_instance()->get_registered("pella-nazarene/page-running"); echo preg_match("/<img[^>]*Prairie Fire[^>]*>/", $p["content"] ?? "", $m) ? $m[0] : "no logo";')"
wp option update home "$BASE" --quiet; wp option update siteurl "$BASE" --quiet
expect_contains "with an https site, the pattern is rendered as the script sees it (is_ssl() false)" "$logo" "not_ssl "
expect_contains "...and the logo's src is https" "$logo" 'src="https://127.0.0.1:8080/wp-content/themes/pella-nazarene/assets/images/partners/prairie-fire-foundation-logo.png"'
expect_contains "...and so is its srcset" "$logo" 'srcset="https://127.0.0.1:8080/wp-content/themes/pella-nazarene/assets/images/partners/prairie-fire-foundation-logo.png 800w"'
expect_lacks "...with no http address left" "$logo" "http://"
expect_eq "(the test site is back on http)" "$(wp option get home) $(wp option get siteurl)" "$BASE $BASE"

echo "== 2c. The two Lamppost Running home banners are ready to insert, and not on Home yet"
banners="$(wp eval '
$out = array();
foreach (array("running-banner-strip", "running-banner-feature") as $slug) {
	$p = WP_Block_Patterns_Registry::get_instance()->get_registered("pella-nazarene/$slug");
	if (!$p) { $out[] = "$slug: not registered"; continue; }
	if (isset($p["inserter"]) && false === $p["inserter"]) { $out[] = "$slug: hidden from the inserter"; }
	if (!in_array("pella-nazarene", (array) ($p["categories"] ?? array()), true)) { $out[] = "$slug: not in the Pella Nazarene category"; }
	if (false === strpos($p["content"], "href=\"/running/\"")) { $out[] = "$slug: no link to /running/"; }
	$walk = function ($blocks) use (&$walk, &$out, $slug) {
		foreach ($blocks as $b) {
			if (null === $b["blockName"]) { if (trim($b["innerHTML"]) !== "") { $out[] = "$slug: loose HTML"; } continue; }
			if (!WP_Block_Type_Registry::get_instance()->is_registered($b["blockName"])) { $out[] = "$slug: unknown block " . $b["blockName"]; }
			$walk($b["innerBlocks"]);
		}
	};
	$walk(parse_blocks($p["content"]));
}
echo implode("; ", $out);')"
expect_eq "both banners are registered, insertable, clean blocks, and link to /running/" "$banners" ""
expect_lacks "Home does not carry a banner before launch" "$(wp post list --post_type=page --name=home --field=post_content)" "Lamppost"

echo "== 3. Block markup is clean"
bad_blocks="$(wp eval '
$bad = array();
foreach (get_pages(array("post_status" => "publish,draft")) as $p) {
	$walk = function ($blocks) use (&$walk, &$bad, $p) {
		foreach ($blocks as $b) {
			if (null === $b["blockName"]) { if (trim($b["innerHTML"]) !== "") { $bad[] = $p->post_name . ": loose HTML outside blocks"; } continue; }
			if (!WP_Block_Type_Registry::get_instance()->is_registered($b["blockName"])) { $bad[] = $p->post_name . ": unknown block " . $b["blockName"]; }
			$walk($b["innerBlocks"]);
		}
	};
	$walk(parse_blocks($p->post_content));
}
echo implode("; ", $bad);')"
expect_eq "every block is a real WordPress block with nothing loose between them" "$bad_blocks" ""

echo "== 4. Home shows the latest published sermon, never a draft"
latest_sermon="$(wp post create --post_type=pn_sermon --post_status=publish --post_title="Latest published sermon" --post_excerpt="Pastor Rob Hammann on the Holy Spirit at Pentecost." --post_date="2026-05-24 12:00:00" --meta_input='{"pn_youtube_id":"Nll1UzWZHQA"}' --porcelain)"
wp post term set "$latest_sermon" pn_speaker "Rob Hammann" --quiet
wp post term set "$latest_sermon" pn_series "Holiness in the House: A Study in Titus" --quiet
wp post create --post_type=pn_sermon --post_status=draft --post_title="A draft sermon" --post_date="2026-06-07 12:00:00" --meta_input='{"pn_youtube_id":"vTKuOza2c68"}' --quiet
( wp server --host=127.0.0.1 --port=8080 >/tmp/server.log 2>&1 & )
for _ in $(seq 1 30); do curl -s -o /dev/null "$BASE/" && break; sleep 1; done

echo "== 4b. The blog starts empty, shows only published posts, and has a feed"
empty_blog="$(curl -s "$BASE/blog/")"
expect_contains "an empty blog says so" "$empty_blog" "No posts yet"
expect_lacks "...with no 'More to read' heading" "$empty_blog" "More to read"
expect_lacks "...and no room kept for a large card" "$empty_blog" "pn-blog-front"
expect_lacks "with no posts, Home has no 'From the blog' heading" "$(curl -s "$BASE/")" "Something to carry into your week"
wp post create --post_type=post --post_status=publish --post_title="Welcome to our new website" --post_content="We are glad you are here." --post_author=1 --quiet
blog_post="$(wp post list --post_type=post --name=welcome-to-our-new-website --field=ID)"
hero_id="$(wp post list --post_type=attachment --meta_key=_pn_photo --meta_value=home-hero --field=ID)"
PN_POST_ID="$blog_post" PN_IMAGE_ID="$hero_id" wp eval 'set_post_thumbnail( (int) getenv("PN_POST_ID"), (int) getenv("PN_IMAGE_ID") );'
wp post create --post_type=post --post_status=draft --post_title="A draft post" --post_content="Not ready." --post_author=1 --quiet

echo "== 4b2. Home shows the three newest posts"
extra=()
for d in 01 02 03; do extra+=("$(wp post create --post_type=post --post_status=publish --post_title="Old post $d" --post_date="2026-01-$d 08:00:00" --post_content="Words." --post_author=1 --porcelain)"); done
PN_POST_ID="${extra[0]}" wp eval 'stick_post( (int) getenv("PN_POST_ID") );'   # a pinned old post must not jump the line
home_posts="$(curl -s "$BASE/" | php -r '$h = stream_get_contents(STDIN); $at = strpos($h, "pn-from-blog"); echo false === $at ? "" : substr($h, $at, strpos($h, "Give generously") - $at);')"
titles="$(grep -o '<h3 class="wp-block-post-title[^>]*><a[^>]*>[^<]*' <<<"$home_posts" | sed 's/.*>//' | paste -sd, -)"
expect_eq "the three newest, newest first; no draft, no pinned old post" "$titles" "Welcome to our new website,Old post 03,Old post 02"
expect_contains "with a link to every post" "$home_posts" '<a href="/blog/">All posts →</a>'
expect_contains "each title links to its post" "$home_posts" "href=\"$BASE/welcome-to-our-new-website/\""
card_img="$(grep -o '<img[^>]*wp-post-image[^>]*>' <<<"$home_posts")"
expect_contains "its picture waits until it is near the screen" "$card_img" 'loading="lazy"'
expect_contains "...and phones are told to fetch a small one" "$card_img" '(max-width: 781px) 240px'

echo "== 4b3. The blog page: the newest post large, the rest as cards"
blog_main() { curl -s "$BASE$1" | php -r '$h = stream_get_contents(STDIN); $at = strpos($h, "<main"); echo substr($h, $at, strpos($h, "</main>") - $at);'; }
card_titles() { grep -o "<h$1 class=\"wp-block-post-title[^>]*><a[^>]*>[^<]*" | sed 's/.*>//' | paste -sd, -; }
rob="$(wp user create rob rob@example.test --role=author --display_name="Rob Hammann" --porcelain)"
floyd="$(wp user create floyd floyd@example.test --role=author --display_name="Floyd Ware" --porcelain)"
wp post update "${extra[2]}" --post_author="$rob" --quiet   # has a Speaker entry (section 4)
wp post update "${extra[1]}" --post_author="$floyd" --quiet   # only a staff photo
blog="$(blog_main /blog/)"
expect_eq "the newest post is the large card" "$(card_titles 2 <<<"$blog")" "Welcome to our new website"
expect_eq "the others follow once each, newest first; a pinned old post does not jump the line" "$(card_titles 3 <<<"$blog")" "Old post 03,Old post 02,Old post 01"
expect_contains "the large card has a button whose link names the post" "$blog" 'Read the post<span class="screen-reader-text">: Welcome to our new website</span>'
expect_contains "the header makes room for the large card" "$(curl -s "$BASE/blog/")" "pn-blog-front"
expect_contains "its picture is preloaded at the size it is drawn" "$(curl -s "$BASE/blog/" | grep 'rel="preload" as="image"')" 'imagesizes="(max-width: 781px) 100vw, 700px"'
feature_img="$(grep -o '<img[^>]*wp-post-image[^>]*>' <<<"$blog")"
expect_contains "its picture is fetched first" "$feature_img" 'fetchpriority="high"'
expect_lacks "...and not lazily" "$feature_img" 'loading="lazy"'
expect_contains "...at the size it is drawn" "$feature_img" '(max-width: 781px) 100vw, 700px'
expect_eq "posts without a picture get the tile" "$(grep -o 'pn-blog-tile' <<<"$blog" | wc -l | tr -d ' ')" "3"
face="$(grep -o '<img[^>]*pn-byline__photo[^>]*>' <<<"$blog")"
expect_eq "only an author with a photo gets a face" "$(grep -c . <<<"$face")" "2"
expect_contains "...the Speaker's photo, small" "$face" "staff-rob-hammann-150x150.webp"
expect_contains "...or the staff photo" "$face" "staff-floyd-ware-150x150.webp"
expect_contains "...decorative: the name is beside it" "$face" 'alt=""'
expect_contains "...and lazy" "$face" 'loading="lazy"'
# The newest post has no picture, an older one does: that older picture is below the fold, so it stays lazy.
bare="$(wp post create --post_type=post --post_status=publish --post_title="Newest, no picture" --post_content="Words." --post_author=1 --post_date="2026-06-01 08:00:00" --porcelain)"
wp post update "$blog_post" --post_date="2026-05-01 08:00:00" --quiet
bare_blog="$(blog_main /blog/)"
expect_eq "(the newest post really has no picture)" "$(card_titles 2 <<<"$bare_blog")" "Newest, no picture"
older_img="$(grep -o '<img[^>]*wp-post-image[^>]*>' <<<"$bare_blog")"
expect_contains "with no picture on the newest post, an older one stays lazy" "$older_img" 'loading="lazy"'
expect_contains "...and is asked for at its card's width at each number of columns" "$older_img" '(max-width: 600px) 100vw, (max-width: 1000px) 50vw, 380px'
expect_lacks "...and nothing is preloaded" "$(curl -s "$BASE/blog/")" 'rel="preload" as="image"'
wp post delete "$bare" --force --quiet
blog_page="$(wp option get page_for_posts)"
wp post update "$blog_page" --post_title="Faith & Friends" --quiet
expect_contains "the heading is the Blog page's own title" "$(blog_main /blog/ | sed 's/&#0*38;/\&amp;/g')" 'pn-page-header__title">Faith &amp; Friends'   # WordPress 7.2 writes & as &#38;, earlier versions as &#038;
wp post update "$blog_page" --post_title="Blog" --quiet
wp option update posts_per_page 2 --quiet
expect_eq "page 1 of two-a-page: one large, one card" "$(card_titles 2 <<<"$(blog_main /blog/)")|$(card_titles 3 <<<"$(blog_main /blog/)")" "Welcome to our new website|Old post 03"
page2="$(blog_main /blog/page/2/)"
expect_eq "page 2 has no large card and repeats nothing" "$(card_titles 2 <<<"$page2")|$(card_titles 3 <<<"$page2")" "|Old post 02,Old post 01"
expect_contains "page 2 links back to page 1" "$page2" "href=\"$BASE/blog/\""
expect_contains "page 1 links to page 2" "$(blog_main /blog/)" "href=\"$BASE/blog/page/2/\""
expect_lacks "page 2 preloads no picture" "$(curl -s "$BASE/blog/page/2/")" 'rel="preload" as="image"'
expect_lacks "page 2 keeps no room for a large card" "$(curl -s "$BASE/blog/page/2/")" "pn-blog-front"
wp option update posts_per_page 10 --quiet
wp post delete "${extra[@]}" --force --quiet
one="$(blog_main /blog/)"
expect_eq "a single post is just the large card" "$(card_titles 2 <<<"$one")|$(card_titles 3 <<<"$one")" "Welcome to our new website|"
expect_lacks "...with no 'More to read' heading over nothing" "$one" "More to read"
expect_lacks "...and not 'No posts yet'" "$one" "No posts yet"
wp user delete "$rob" "$floyd" --reassign=1 --yes --quiet

echo "== 4c. Google Analytics: the live site only"
tag_count() { grep -o 'googletagmanager.com/gtag/js' <<<"$1" | wc -l | tr -d ' '; }
live="$(curl -s "$BASE/")"
expect_eq "the live site has the tag exactly once" "$(tag_count "$live")" "1"
expect_contains "it uses the church's measurement ID" "$live" 'G-3E45KJPG3G'
expect_contains "it stays quiet for Global Privacy Control and Do Not Track" "$live" 'navigator.globalPrivacyControl === true || navigator.doNotTrack'
expect_contains "it loads asynchronously" "$live" 's.async = true'
expect_eq "it comes after the footer, at the very end of the page" "$(php -r '$h = stream_get_contents(STDIN); echo strpos($h, "Google Analytics (live site only)") > strrpos($h, "pn-footer") ? "yes" : "no";' <<<"$live")" "yes"
for p in about-us blog contact privacy prayer does-not-exist; do expect_eq "/$p/ has the tag exactly once" "$(tag_count "$(curl -s "$BASE/$p/")")" "1"; done
set_env() { wp config set WP_ENVIRONMENT_TYPE "$1" --type=constant --quiet; sleep 3; }   # the test web server re-reads wp-config.php only every couple of seconds
for e in staging local development; do
	set_env "$e"
	expect_eq "a '$e' site never has the tag" "$(tag_count "$(curl -s "$BASE/")")" "0"
done
set_env production
expect_eq "back on 'production' the tag returns" "$(tag_count "$(curl -s "$BASE/")")" "1"
expect_eq "the feed never has it" "$(tag_count "$(curl -s "$BASE/feed/")")" "0"
expect_eq "the login page never has it" "$(tag_count "$(curl -s "$BASE/wp-login.php")")" "0"
rm -f /tmp/jar
curl -s -c /tmp/jar -b 'wordpress_test_cookie=WP%20Cookie%20check' --data-urlencode "log=boss" --data-urlencode "pwd=Admin-pass-1!" -d "wp-submit=Log+In&redirect_to=$BASE/wp-admin/&testcookie=1" "$BASE/wp-login.php" -o /dev/null
expect_eq "signed in as staff, the site has no tag" "$(tag_count "$(curl -s -b /tmp/jar "$BASE/")")" "0"
expect_eq "...nor on a post page" "$(tag_count "$(curl -s -b /tmp/jar "$BASE/blog/")")" "0"
expect_eq "...nor in the admin" "$(tag_count "$(curl -s -b /tmp/jar "$BASE/wp-admin/")")" "0"
expect_eq "the signed-in visit really was signed in" "$(grep -c 'wp-admin-bar\|wpadminbar' <<<"$(curl -s -b /tmp/jar "$BASE/")" | tr -d ' ' | awk '{print ($1 > 0) ? "yes" : "no"}')" "yes"

SIGNUP="https://lamppostministries.com/pages/ia-pella-pella-nazarene-church"
echo "== 4d. Lamppost Running: hidden until published, and never published with a placeholder"
expect_eq "the draft is not public" "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/running/")" "404"
# The page has its real sign-up link, so put a placeholder in its place to test the guard; "fix" below puts the link back.
wp post update "$running_id" --post_content="$(wp post get "$running_id" --field=post_content | sed 's#'"$SIGNUP"'#https://forms.gle/REPLACE-WITH-SIGNUP-FORM#g')" --quiet
expect_contains "(the draft now has a placeholder)" "$(wp post get "$running_id" --field=post_content)" "REPLACE-WITH-SIGNUP-FORM"
wp post update "$running_id" --post_status=publish --quiet 2>/dev/null
expect_eq "publishing from WP-CLI with the placeholder leaves it a draft" "$(wp post get "$running_id" --field=post_status)" "draft"
rest_save() {  # page ID, status, optional "fix" to swap the placeholder for a real link first; prints the error code or "ok"
	PN_ID="$1" PN_STATUS="$2" PN_FIX="${3:+$SIGNUP}" wp eval '
wp_set_current_user(1);
$req = new WP_REST_Request("POST", "/wp/v2/pages/" . getenv("PN_ID"));
$req->set_param("status", getenv("PN_STATUS"));
if (getenv("PN_FIX")) { $req->set_param("content", str_replace("https://forms.gle/REPLACE-WITH-SIGNUP-FORM", getenv("PN_FIX"), get_post((int) getenv("PN_ID"))->post_content)); }
$res = rest_do_request($req);
echo $res->is_error() ? $res->as_error()->get_error_code() : "ok";'
}
expect_eq "the editor refuses to publish it with the placeholder" "$(rest_save "$running_id" publish)" "pn_placeholder"
expect_eq "...or to schedule it" "$(PN_ID="$running_id" wp eval 'wp_set_current_user(1); $r = new WP_REST_Request("POST", "/wp/v2/pages/" . getenv("PN_ID")); $r->set_param("status", "future"); $r->set_param("date", gmdate("Y-m-d\\TH:i:s", time() + 86400)); $x = rest_do_request($r); echo $x->is_error() ? $x->as_error()->get_error_code() : "ok";')" "pn_placeholder"
expect_eq "...and it is still a draft" "$(wp post get "$running_id" --field=post_status)" "draft"
expect_eq "the editor can still save the draft" "$(rest_save "$running_id" draft)" "ok"
expect_eq "with the real sign-up link, it publishes" "$(rest_save "$running_id" publish fix)" "ok"
expect_eq "...and is live" "$(wp post get "$running_id" --field=post_status) $(curl -s -o /dev/null -w '%{http_code}' "$BASE/running/")" "publish 200"
expect_lacks "...with no placeholder left" "$(curl -s "$BASE/running/")" "REPLACE-WITH-"
live_running="$(wp post get "$running_id" --field=post_content)"
wp post update "$running_id" --post_content="$live_running <!-- wp:paragraph --><p>https://forms.gle/REPLACE-WITH-X</p><!-- /wp:paragraph -->" --quiet
expect_eq "a live page is never taken down by the check" "$(wp post get "$running_id" --field=post_status)" "publish"
expect_eq "...but the editor will not save a placeholder onto it" "$(PN_ID="$running_id" wp eval 'wp_set_current_user(1); $r = new WP_REST_Request("POST", "/wp/v2/pages/" . getenv("PN_ID")); $r->set_param("content", get_post((int) getenv("PN_ID"))->post_content); $x = rest_do_request($r); echo $x->is_error() ? $x->as_error()->get_error_code() : "ok";')" "pn_placeholder"
wp post update "$running_id" --post_content="$live_running" --quiet
for field in title excerpt; do
	other=$([[ $field == title ]] && echo excerpt || echo title)
	held="$(wp post create --post_type=post --post_status=draft "--post_$other=Fine" "--post_$field=Sign up: REPLACE-WITH-LINK" --post_content="Clean text." --porcelain)"
	expect_eq "a placeholder in the $field alone also stops publishing in the editor" "$(PN_ID="$held" wp eval 'wp_set_current_user(1); $r = new WP_REST_Request("POST", "/wp/v2/posts/" . getenv("PN_ID")); $r->set_param("status", "publish"); $x = rest_do_request($r); echo $x->is_error() ? $x->as_error()->get_error_code() : "ok";')" "pn_placeholder"
	wp post update "$held" --post_status=publish --quiet
	expect_eq "...and from WP-CLI ($field)" "$(wp post get "$held" --field=post_status)" "draft"
	wp post delete "$held" --force --quiet
done
held="$(wp post create --post_type=post --post_status=publish --post_title="Placeholder post" --post_content="See https://forms.gle/REPLACE-WITH-FORM" --porcelain)"
expect_eq "a post with a placeholder is held back too" "$(wp post get "$held" --field=post_status)" "draft"
wp post delete "$held" --force --quiet

echo "== 5. The pages as visitors see them"
wp option update page_on_front "$(wp post list --post_type=page --name=about-us --field=ID)" --quiet
alternate_front="$(curl -s "$BASE/")"
expect_contains "a staff-selected front page shows its own header h1" "$alternate_front" '<h1 class="wp-block-heading pn-page-header__title">A church family in Pella</h1>'
expect_lacks "...and not the template title as well" "$alternate_front" '<h1 class="wp-block-post-title">About Us</h1>'
expect_lacks "a front page without a hero does not preload an image" "$alternate_front" 'rel="preload" as="image"'
wp option update page_on_front "$home_id" --quiet
# A page staff write without the navy header still shows its title from the template, once.
res_id="$(wp post list --post_type=page --name=resources --field=ID)"
res_content="$(wp post get "$res_id" --field=post_content)"
wp post update "$res_id" --post_content='<!-- wp:paragraph --><p>Links coming soon.</p><!-- /wp:paragraph -->' --quiet
plain_page="$(curl -s "$BASE/resources/")"
expect_contains "a page without its own header shows the template title" "$plain_page" '<h1 class="pn-page-title wp-block-post-title">Resources</h1>'
expect_eq "...as its only h1" "$(grep -o '<h1[ >]' <<<"$plain_page" | wc -l | tr -d ' ')" "1"
wp post update "$res_id" --post_content="$res_content" --post_password=secret --quiet
protected_page="$(curl -s "$BASE/resources/")"
# WordPress itself labels the title of a password-protected page "Protected: ...".
expect_contains "a password-protected page keeps its template title" "$protected_page" '<h1 class="pn-page-title wp-block-post-title">Protected: Resources</h1>'
expect_contains "...and shows the password form instead of its content" "$protected_page" 'post_password'
wp post update "$res_id" --post_content="$res_content" --post_password='' --quiet
home_content="$(wp post get "$home_id" --field=post_content)"
wp post update "$home_id" --post_content='<!-- wp:image {"id":123,"className":"pn-photo--hero"} --><figure class="wp-block-image pn-photo--hero"><img src="/missing.webp" alt=""></figure><!-- /wp:image -->' --quiet
home_without_h1="$(curl -s "$BASE/")"
expect_contains "a hero without a replacement h1 keeps the template title" "$home_without_h1" '<h1 class="wp-block-post-title">A church in Pella, Iowa</h1>'
wp post update "$home_id" --post_content='<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">A staff-written home headline</h1><!-- /wp:heading -->' --quiet
home_without_photo="$(curl -s "$BASE/")"
expect_contains "a replacement h1 without a hero renders" "$home_without_photo" '<h1 class="wp-block-heading">A staff-written home headline</h1>'
expect_lacks "a replacement h1 without a hero suppresses the template title" "$home_without_photo" '<h1 class="wp-block-post-title">A church in Pella, Iowa</h1>'
wp post update "$home_id" --post_content="$home_content" --quiet
facts="$(php /repo/deploy/tests/pages-facts.php "$BASE" 2>&1)" || setup_fail "page checks crashed: $facts"
while IFS='|' read -r kind name detail; do
	case "$kind" in ok) ok "$name" ;; FAIL) bad "$name ($detail)" ;; *) [[ -n "$kind" ]] && echo "   $kind|$name|$detail" ;; esac
done <<< "$facts"

echo
echo "Passed: $PASS   Failed: $FAIL"
[[ $FAIL -eq 0 ]]
