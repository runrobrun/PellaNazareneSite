# Backlog

Work for the pellanazarene.org migration to the Linode server. Ordered roughly by dependency, not strictly by priority.

**Status:** `todo` · `doing` · `review` · `done` · `blocked`
**Size:** S (under half a day) · M (about a day) · L (several days)

## Applies to every story

Each story must meet the Definition of Done in `CLAUDE.md` before its PR is opened. Two gates are non-negotiable:

1. **Security check:** `/security-review` run on the branch, findings fixed or justified, WordPress security checklist confirmed.
2. **Performance:** no regression against the targets in `CLAUDE.md` (LCP < 2.5 s, CLS < 0.1, mobile score 90+).

Story IDs: `INF` infrastructure, `DEV` tooling, `MIG` content migration, `FE` front end, `FEAT` features, `SEC` security, `PERF` performance, `OPS` operations.

---

## Epic 1: Foundation

### INF-1 Provision the Linode server · M · doing
Done so far: Linode created (4 GB, Ubuntu 24.04, Chicago) with Cloud Firewall `pella-nazarene-fw` (inbound 22/80/443 only); `scripts/bootstrap-server.sh` run; `deploy` user with key login and passwordless sudo; ufw, fail2ban, unattended upgrades, Central time zone; MariaDB and Redis bound to localhost; production and staging databases and users created (passwords in `/root/pella-secrets/`, root-only).
Still open: hostname set (`pella-web`) is done; **lock SSH** (`bootstrap-server.sh deploy --lock-ssh`: no root login, no passwords) is deferred until the server is verified, but must be done before production launch; take a Linode snapshot first.
Build the server per `docs/setup.md`: Ubuntu 24.04, Nginx, PHP 8.3 FPM, MariaDB, Redis, WP-CLI, unattended upgrades, timezone.
- Server reproducible from `docs/setup.md` alone; fix the doc where it is wrong.
- Non-root deploy user, SSH key-only, root login disabled.
- Firewall (ufw) allows only 22, 80, 443; fail2ban or equivalent on SSH.
- Linode backups or snapshots enabled.

### INF-2 Staging site on the Linode server · M · doing · needs INF-1
Done: `https://staging.pellanazarene.org` is live (basic auth, noindex, Let's Encrypt, own DB/Redis/cache, email blocked via `pn-site.php`, deploys from `main`). Verified: lint clean, 401 without auth, HTTP redirects, bare IP closed. Still to do: production-to-staging refresh script; test email-block and noindex end to end; reboot check; enable automatic deploy to staging in DEV-3.
Separate staging environment on the same Linode, isolated from production.
- Own vhost (e.g. `staging.pellanazarene.org`), own database and DB user, own `wp-config.php` and salts, own file root.
- Protected by HTTP basic auth or Cloudflare Access; `noindex` header and robots disallow.
- Outbound email blocked or redirected to a sink; no production API keys or SMTP.
- Same stack versions as production (PHP, Nginx config, Redis with a distinct key prefix/DB).
- Script to refresh staging from production: DB copy with `wp search-replace` of the URL, uploads sync, and scrubbing of user emails and form entries.
- Documented in `docs/setup.md` and `docs/runbook.md`.

### INF-3 Domain, DNS, CDN, and TLS · S · doing · needs INF-1
**Decision (Rob, 2026-11-07): (a), move DNS to Cloudflare.** Step one, moving the DNS records with the proxy off, is `docs/cloudflare-dns-move.md`; the site goes behind Cloudflare at cutover (`docs/cutover.md` step 6a). **Nameservers moved to Cloudflare 2026-11-07** (all records DNS only, answers checked, staging certificate renewal dry run passed); settles until 2026-11-14. Still to do after that: origin certificate, real-IP config, Full (strict), HSTS.
**Decision needed:** the domain's DNS is hosted at DNS Made Easy, not Cloudflare. The docs and `deploy/nginx.conf.example` assume Cloudflare (origin cert, Full strict, real-IP). Either (a) move DNS to Cloudflare (free; gives CDN, DDoS protection, and caching), or (b) stay on DNS Made Easy and use Let's Encrypt on the server with no CDN. Then update `docs/setup.md`, `CLAUDE.md`, and the Nginx example to match.
- Cloudflare in front, origin certificate installed, SSL mode Full (strict).
- Nginx real-IP config for Cloudflare (`cloudflare-realip.conf`).
- `www` redirects to apex; HTTP redirects to HTTPS; HSTS enabled after verification.
- **HSTS (on since 2026-11-30, one week):** the live site only. Left: raise it to a year about 2026-12-07 and purge Cloudflare's cache (`docs/cutover.md`, "Afterwards"). What it does and how to back out: `docs/setup.md`, Nginx section.
- DNS TTL lowered ahead of cutover (see MIG-9).

### INF-4 Nginx, PHP-FPM, and page cache tuning · M · review · needs INF-1
Branch `story/INF-4-nginx-php-tuning`. Config in `deploy/nginx/` and `deploy/php/`, installed by `scripts/apply-server-tuning.sh`. Verified on staging 2026-10-20: services active, pool and OPcache settings loaded, page cache MISS then HIT, security headers present, Nginx version hidden, gzip on, site and wp-admin working. Brotli left to Cloudflare if we adopt it (INF-3); HSTS and CSP deferred (see `docs/setup.md`).
Take `deploy/nginx.conf.example` to a tested config.
- FastCGI cache bypasses logged-in users, POSTs, admin, REST, and cart-style cookies; cache hit/miss header for debugging.
- Gzip/Brotli, long-lived `Cache-Control` on static assets, HTTP/2.
- PHP-FPM pool sized for the server's RAM; OPcache tuned.
- Security headers: `X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options`/CSP frame-ancestors, `Permissions-Policy`.
- PHP execution blocked in `uploads/`; `xmlrpc.php` blocked.

### DEV-1 Local development environment · S · todo
Add the `.wp-env.json` the README describes (theme, plugin, mu-plugin mounted; plugins from `plugins.txt`).
- `npx @wordpress/env start` yields a working site with this repo's code active.
- README instructions verified from a clean checkout.

### DEV-2 CI pipeline · M · done
Branch `story/DEV-2-ci`. Workflow, `phpcs.xml.dist`, `composer.json`/`composer.lock`; existing code brought to the WordPress standard (160 auto-fixes, the rest by hand). Still to do after merge: turn on branch protection on `main` (GitHub settings, requires the three CI checks) and a plugin-vulnerability check (SEC-2).
Add `.github/workflows/ci.yml`.
- PHP lint (`php -l`) and PHPCS with WordPress coding standards on every push and PR.
- ShellCheck on `scripts/` and `deploy/`.
- Secret scanning (gitleaks or GitHub secret scanning) and dependency/plugin vulnerability check against `plugins.txt` (e.g. WPScan or Patchstack data).
- Branch protection on `main`: PR required, CI must pass.

### DEV-3 Deploy pipeline · M · staging done; production in review (switched on at cutover, MIG-9) · needs INF-1, INF-2, DEV-2
Staging half done and proven on 2026-10-20/21: first automatic deploy, a deliberately broken commit caught by the health check and rolled back automatically, and recovery. The wrapper is covered by `deploy/tests/ci-deploy-harness.sh`, which runs in CI. Built as: `deploy.yml`, forced-command wrapper `deploy/ci-deploy.sh`, `scripts/setup-ci-deploy.sh` (see `docs/setup.md` section 5). Includes database backup, SHA-pinned deploy, health check, automatic rollback. Production job with required approval is added at cutover (MIG-9).
**Production half (PR):** a `production` job in `deploy.yml` after the staging job, for the same commit, behind the `production` environment's required reviewers and the `PRODUCTION_DEPLOYS` repository variable (off until cutover). The wrapper now serves both sites; each CI key is locked to its own site in `authorized_keys`, so the staging key (no approval) can never deploy production. `setup-ci-deploy.sh production` installs it. Production health checks use no staging password. The harness covers production deploys, rollbacks, and every key/site mismatch (13 scenarios). Also fixed in `deploy/nginx.conf.example`: the missing HTTPS `www` block (tested in Nginx 1.24: `https://www.` now 301s to the bare address; before, the main site block answered it). **On the server at cutover:** the steps in `docs/setup.md` section 5 "Production deploys".
Add `.github/workflows/deploy.yml`.
- Merge to `main` deploys to staging automatically; production deploy requires approval via the `production` GitHub environment.
- Uses `deploy/deploy.sh`; add pre-deploy DB backup and a rollback step.
- Secrets scoped per environment; deploy key read-only.
- Health check after deploy (HTTP 200 on home, a sermon page, `wp-login`); failed check fails the job.

---

## Epic 2: Content migration

Source: the current site is WordPress on the Ministry Designs theme (uploads under `/mt-content/uploads/`). Its sitemap lists 237 URLs, but only about 30 are real content. The rest are empty taxonomy archives and Lorem ipsum template filler. Full detail is in `docs/Pella Nazarene Website Content Inventory.pdf` and `docs/pellanazarene-content-inventory.csv` (one row per URL with an action of migrate, rebuild, recreate, or drop). The inventory estimates a one-weekend migration done by hand; no crawler is needed.

### MIG-1 Inventory the current site · done
Inventory delivered (PDF and CSV in `docs/`). The old "Calendar" page is just the Planning Center calendar, so nothing to migrate.

### MIG-2 URL map and redirects · S · done
Done in PR #20: Nginx and WordPress rules, the contract table `deploy/redirects/expected.csv`, `scripts/check-redirects.sh`, and a stack test in CI. See `docs/redirects.md`.
Implement the redirects from the inventory as 301s in Nginx (config kept in `deploy/`), and test every URL in the CSV.
- `/events-2/` to `/events/`; `/sermons-t/` to `/sermons/`; `/sermons-t/<slug>/` to `/sermons/<slug>/`.
- `/about-us/`, `/new-here/`, `/kids/`, `/giving/`, `/contact/`, `/resources/`, `/small-groups/` keep their slugs.
- `/news/*` redirects to `/blog/` (the new blog; old posts are not carried over).
- About 200 empty taxonomy archives (`u_topic`, `u_scripture`, `u_group-details`, event and group tags/categories) return 410 or redirect to `/sermons/`.
- Redirect test script runs against staging and production.

### MIG-3 Migrate the 7 pages · M · done (staff signed off every page 2026-11-16; form recipients agreed) · needs INF-2, FE-2
Home, New Here, About Us, Kids, Giving, Contact, Resources (about 3,100 words). Move by hand into block patterns.
- Home: replace the hero slider that repeats one slide six times with a single hero; drop the FAQ block that duplicates New Here; featured sermon comes from the sermon plugin, not hard-coded.
- Giving: keep the Church Center link `pella-nazarene.churchcenter.com/giving`; add the missing text-to-give link or remove the mention.
- Contact: rebuild the form in Fluent Forms (see FEAT-3; done there).
- Resources: re-check the 11 outbound links (nazarene.org, usacanadaregion.org, ncm.org).
- Staff review and sign-off on each page.
- **Done in the MIG-3 PR:** all seven pages are block patterns in the theme (`patterns/page-*.php`) and are created with `scripts/create-pages.sh` (see `docs/setup.md`). Home has one hero, no FAQ block, and the latest published sermon from the sermon plugin (`[pn_latest_sermon]`, click-to-load video). A front-page template makes the hero the page's only h1. Giving's "text-to-give" mention is removed (there was no link). Contact has no form yet (FEAT-3); Kids "pre-register" points to Contact until FEAT-3. All 11 Resources links kept. `deploy/tests/pages-check.sh` checks the pages; the accessibility run covers all seven pages and opens each in the block editor to confirm every block is valid.
- **Also fixed:** the sermon list and single-sermon templates were missing the site header and footer (they referenced the parent theme's template parts); the sermon video play button had no visible keyboard focus ring.
- **Staff to confirm:** (1) parking and kids-age wording: the old Home FAQ and New Here FAQ disagreed (south lot via University/Prairie Street vs a 50-car lot; kids classrooms birth to 12 vs "children 8 and up attend worship"); the newer Home wording was used. (2) ~~The New Here welcome video (YouTube EK0MuwDegjI) is the right one.~~ **Done 2026-11-16:** replaced with the church's new welcome video (YouTube Woo47EbtMJw). (3) Staff emails shown on About Us are the ones that were public on the old site.
- **No photos yet:** pages have no images until MIG-5.

### MIG-4 Fix known content problems · S · partly done in MIG-3 · needs MIG-3
Needs input from the church staff. **Done with the pages (MIG-3):** office hours (Contact and New Here use `parts/service-info.html`, Central), `tel:+16416281818` and `mailto:` links, every "Plan a Visit" and map button has a real target (`/new-here/#plan-your-visit`, Google Maps), the "Connect" card now says to fill out a Connect card on Sunday or talk to staff, Todd's, Rob's and Cindy's full bios, typos ("Giving online", "activities"). Floyd Ware's bio ends after he began formal studies, and staff approved that wording as it stands (2026-11-16). **Still open:** online Connect card and Plan a Visit forms (FEAT-3), Kids pre-register form (FEAT-3), alt text once photos arrive (MIG-5). The original list follows.
- Office hours: Contact says 8:30-5 and footer says 8:00-5, both labeled Eastern Time. Confirmed: Central time; office hours are Monday 2-5 PM, Wednesday 4-7 PM, Friday 9 AM-12 PM (changed November 2026; before that Mon 1-4 PM, Wed 9 AM-12 PM). Use these everywhere (Contact page, footer, Google/schema markup) from one source, `parts/service-info.html`, which already has them.
- Phone link `tel:641628-1818` to `tel:+16416281818`; email address as a `mailto:` link.
- Every "Plan a Visit" button, map link, and Kids pre-register button currently goes to `#`; point each to a real destination.
- New Here's "Connect" card says "Link to be added"; wire it to the Connect Card form.
- Rob's bio and the "Sinful Nature" belief sentence are truncated; get the full text from staff.
- Typos: "Giving Onine", "activites", "Wedensday".
- Alt text on all images.

### MIG-5 Media and branding assets · M · in review (page photos done; see docs/photos.md) · needs MIG-3
Bring over only the ~35 images needed, from `pellanazarene.org/mt-content/uploads/`.
- **Done in the MIG-5 photos PR:** 12 photos on the pages (church photos from `docs/Photos`, the four staff headshots and three kids photos from the old site), built into WebP by `scripts/build-photos.sh`, loaded into the media library by `scripts/create-pages.sh`, with alt text and a rights note for each. Details: `docs/photos.md`. **Still open:** the welcome video (poster/click-to-play), kids photos of our own to replace the old template stock (licence not confirmed), and the remaining old-site images only if wanted.
- Keep: staff headshots (toddoweb, cindyoweb, robhweb, floydwweb, floydpreach), congregation photos, kids ministry photos, communion/preaching photos, and the welcome video (see list in the PDF).
- Confirm with staff before reusing likely stock photos (kids-1..4, family-2, photography.church41..., 2025/10 prayer/baptism/youth/etc., numbered About Us images).
- Re-compress and convert to WebP/AVIF at sensible sizes; welcome video re-encoded and served via a poster/click-to-play, not autoplaying.
- Logo: **received 2026-10-23** (primary and symbol in navy and white as PNG masters, plus Lighthouse Student Ministry); web SVGs built under FE-1b. Black versions of the primary and Lighthouse logos followed (FE-1c).
- Record the licensing status of each stock photo kept.

### MIG-6 Sermons: import from YouTube instead of the old site · M · done · needs INF-2
Done: importer merged (PRs #21, #22); staging imported from the "Sunday sermons" playlist as drafts and staff reviewed them. Decision: sermons older than that playlist are not imported; they stay on the YouTube channel. Thumbnails (featured images) were not attached and can be added later. Original brief:
The old site has only 4 sermons; the YouTube channel (@pellanazarene) is the real archive. Do not migrate sermon posts from the old site.
- Backfill with the YouTube Data API `playlistItems.list` on the uploads playlist (the RSS feed returns only the latest 15). Idempotent; no duplicates on re-run.
- Create speaker terms: Todd Olson, Cindy Olson, Rob Hammann, Floyd Ware (link each to a WP user where applicable).
- Create series "Holiness in the House: A Study in Titus" and attach its sermons.
- Preserve the one real description (Pentecost Promised, Proclaimed, and Practiced, 2026-05-26: Acts 1-3, topics Community/Holiness/Holy Spirit). The other three (God's Messenger, Vision Sunday 1 and 2) are title and video only.
- The featured home sermon ("Holiness in the House", Pastor Cindy Olson) is not in the old archive; verify it imports.
- API key stored as a `wp-config.php` constant, restricted by API and referrer/IP.

### MIG-6c Speaker, series, and scripture pages open · XS · done (live 2026-11-30)
Found 2026-11-30: these pages answered 404 on the live site although sermon pages link to them and the sitemap lists them. The sermon post type was registered before the taxonomies, so its attachment rule (`sermons/x/y`) matched their addresses first. The cutover redirect check did not catch it because it checks where an old address redirects to, not that the destination opens.
- **Done in the MIG-6c PR:** taxonomies register first (`class-post-types.php`); `deploy.sh` already refreshes the rewrite rules, so nothing is done by hand. `sermon-import-check.sh` opens all three kinds of page and their feeds with real requests, and fails on the old order (`BREAK=post-type-first`).
- After deploy (PR #66, live with #67): on staging a speaker and a series page answered 200; on the live site all 17 series, speaker and scripture pages in the sitemap did, and five old addresses end on a page that opens.
- Not in this story: the pages use the parent theme's plain archive layout, not the sermon list's.

### MIG-7 Rebuild events and small groups · M · done (event times confirmed by staff 2026-11-16)
- Events: the calendar is managed in Planning Center, which is the source of truth. Confirm these 5 recurring events exist there with correct Central times: Sunday School Sun 9:30-10:15; Connections SS Class Sun 9:30-10:15; Lighthouse Student Ministry Sun 5:30-7:00 PM; Midweek Prayer Tue 10:30-11:30 AM and Wed 7:00-8:00 PM (fix "Wedensday"); Coffee Time Tue 9:30-10:30 AM at Windmill Cafe. Fix the directions links. The website displays them via FEAT-2.
- Drop all 6 event filler pages (Kids, Family, Youth, Worship Night, Baptism Sunday, Movie Night).
- **Done in the MIG-7 PR:** `/events/` lists the five regular weekly events with Central times (from the old site) and links to the live Church Center calendar and event sign-ups; "Wedensday" fixed; the Coffee Time directions link is a real map search. `/small-groups/` is a short page that explains groups and links to Church Center Groups (decision with staff: link out, no listings built here). All six filler event pages and all six filler group pages are dropped (old addresses already redirect, MIG-2). `scripts/create-pages.sh` now creates nine pages. The Events Calendar plugin is removed from `plugins.txt`. **Staff to confirm:** the five weekly times are still right in Planning Center (they were copied from the old site, which also lists Sunday School and Small Groups both at 9:30). **On each server:** deactivate and delete The Events Calendar plugin (it claims `/events/`).
- Small groups: the old page shows 0 groups and all 6 group pages are filler (including demo names Paul & Olivia Brunson and Will & Gloria Jackson). Nothing to migrate; decide with staff whether to build real groups here or link out to Planning Center Groups (see FEAT-4).

### MIG-8 Drop template filler · S · done on staging (clean 2026-11-17: database, 22 pages, code); run it again right after cutover
Do not migrate: the 4 old blog posts (dated 2021-01-27, one mentions "Omega Church"; the new blog starts empty, see FEAT-7), the News index, the 6 event pages, the 6 group pages, and all empty taxonomy archives. Verify nothing from the filler (demo names, Lorem ipsum, "Omega Church") appears on staging before launch with a grep of the database.
- **Done in the MIG-8 PR:** nothing from the filler was migrated (the pages, events, groups and posts were never brought over). `scripts/check-filler.sh` is the verification: it searches the whole database (every text column, drafts and trash included), every published page as a visitor sees it, and the code, for the leftovers listed in `deploy/filler.txt`, and for WordPress's own sample content. Tested against real WordPress with leftovers planted in 17 places (`deploy/tests/filler-check.sh`, in CI). How to run it and fix findings: `docs/filler-check.md`. **To do:** run it on staging (and right after cutover on the live site) and clear anything it finds.

### MIG-9 Production cutover plan and execution · M · plan in review (`docs/cutover.md`); execution doing (**live since 2026-11-20**; old hosting cancelled by 2026-11-30: go/no-go passed 2026-11-17; live site built, staging copied and tested privately 2026-11-19; DNS switched and first-hour checks passed 2026-11-20, SSL Labs A after Cloudflare minimum TLS 1.2, production deploys on with approval. Left: shared-link preview and Google Business Profile, staging refresh, 404 watch until 2026-12-04, raise HSTS to a year (about 2026-12-07), check that the old site's backup opens) · needs everything above
**Plan written:** `docs/cutover.md` is the step-by-step checklist: go/no-go gate (every open launch item from the other stories), building the live site beside the old one, lowering DNS TTL, content freeze and copying the reviewed staging database across, a private test with `--resolve`, the DNS switch, first-hour checks, rollback, and the two-week and 60-day follow-up. **Decisions it needs:** INF-3 (Cloudflare or DNS Made Easy), copying staging vs rebuilding fresh (copy recommended), the date, and the old host details in its "Fill in" table.
**Add to the checklist (from MIG-2):** run `scripts/check-redirects.sh https://pellanazarene.org --pages-must-exist` with no `--allow-fallback`; first confirm `/events/`, `/blog/`, and `/small-groups/` exist.
- Written cutover checklist: content freeze, DNS switch, cache purge, smoke tests, rollback plan.
- Old site kept intact for a defined period after cutover.
- Search Console: sitemap submitted, 404s monitored for two weeks.

---

## Epic 3: Site build

### FE-1 Brand and design system in `theme.json` · M · review
Brand guide implemented in `theme.json`; reference and decisions in `docs/design-system.md`.
- Done: navy/white/black plus navy tints (9 swatches, all other color choices off); every text pairing meets WCAG AA (tested from the file); Plus Jakarta Sans self-hosted (56 KB, preload, `font-display: swap`) with Extra Bold headings, Regular body, and a Light Italic "Subheading" block style; link, button (outline too), quote, focus, and heading-spacing styles; parent's 23 whole-site variations hidden; unused WordPress default palettes removed from the output. Tested against real WordPress (`deploy/tests/theme-check.sh`, in CI) and checked visually at desktop and phone widths.
- Measured: fonts a typical page downloads 54 KB (Manrope) to 27 KB, main font now preloaded; page HTML 13.3 to 12.9 KB gzipped.
- Not in this story: header/footer/navigation/templates (FE-2). Font-swap layout shift to be measured in PERF-1.

### FE-1b Logo, icons, and favicon assets · S · review
Designer's PNG masters kept in `docs/branding/source/`; traced to SVG (worst edge movement 1.4 px on a 3000 px canvas, enforced by the build) so the primary and symbol logos in navy and white, the Lighthouse Student Ministry logo, and both mission icons ship at 1 to 14 KB each; favicon set (`favicon.ico`, `icon.svg` with a dark-mode variant, `apple-touch-icon.png`) wired into the page head. Tests: `deploy/tests/brand-assets-check.sh`. Optional: ask the designer for official SVG exports to replace the traced ones (same file names).

### FE-1c Black logo versions · S · review
Pure-black primary and Lighthouse Student Ministry logos received and built as `logo-primary-black.svg` and `logo-lighthouse-black.svg`. The tracing check was tightened to a fairer rule (99.9% of the outline within 1.5 px, worst point within 3 px), and the build now traces the full canvas, which also made the other assets slightly more accurate. Note for the designer (optional): the black Lighthouse file has its two text lines 2 and 4 px closer together than the navy one; the symbol is identical.

### FE-2 Core templates and navigation · M · review
Header (logo, 7-item menu, **Plan a Visit** button, hamburger on phones), footer (white logo, mission, Facebook/Instagram/YouTube, service times and contact via `service-info`, links, copyright), and a friendly 404 with search; skip link and landmarks; documented in `docs/design-system.md`. Tested in real WordPress (`theme-check.sh`: 104 checks, landmarks on the 404 too) and with axe-core plus a keyboard-focus walk in a real browser (`a11y-check.sh`: 0 violations and a visible focus ring on every stop, on home desktop, phone, **mobile menu open**, 404, and search); each check was shown to fail when its part was deliberately broken. Review follow-ups applied: header focus ring navy (white was invisible on white), explicit header/footer tags on the 404, and the test scripts now fail loudly (menu must really open; setup errors stop the run).
- Menu links go to pages that don't exist yet; they work as the pages are built (MIG-3). Page layouts for the real content (home, New Here, About, Kids...) come with that content.
- Still to do in the story's spirit: a search template restyle and blog/archive layouts when the blog has posts (FEAT-7); revisit the parent's extra block styles.

### FE-3 Staff and ministry pages · S · todo
Use `patterns/staff-member.php`; pages for pastors, ministries, and "I'm new" visitor information.
- **Done (2026-11):** Micah Hammann, Director of Young Adults, Youth & Worship, added to About Us after Rob, with a new headshot (`staff-micah-hammann`). **Still open:** Micah's email (add it under his bio, like the others, when he has one).

### FE-4 Accessibility pass · M · todo
Keyboard navigation, focus states, landmarks, alt text, form labels, reduced motion. WCAG 2.2 AA on key pages.

### FE-5 Home page to match the approved mockup · M · review
The home page was a plain stack of headings and paragraphs; the approved homepage mockup (`Pella Nazarene Homepage.pdf`, November 2026) has a navy photo hero, an info strip, alternating background bands, photo cards, a side-by-side latest message, the weekly events list and a giving band. **Decision (Rob, 2026-11-05): accent colors beyond the brand guide are approved**: rust, rust dark, rust light, stone and navy deep, from the mockup (`docs/design-system.md`).
- **Done in the FE-5 PR:** `patterns/page-home.php` rebuilt in the mockup's seven sections, all core blocks (staff can edit every word in the block editor; the editor accepts all 61 blocks as valid). New "Eyebrow" paragraph style, pill-shaped buttons site-wide, rust Plan a Visit in the header, `[pn_latest_sermon layout="feature"]` in the sermon plugin, `half` and `card` photo sizes. The office hours in the mockup's footer (Mon-Fri 8-5) are the old site's mistake and were not used.
- Tested here: page suite 919/919 (with the deliberate breaks re-pointed and each shown to fail), theme suite 106/106, contrast of every new pairing, axe with 0 violations and a visible focus ring at every stop on home desktop, phone and menu-open, PHPCS clean. Lighthouse mobile on the same local server, before/after: score 96/95, LCP 2.70/2.86 s (same hero image, 44 KB), CLS 0/0, page weight 279/439 KB (the four new photos are lazy-loaded).
- **On staging after merge:** `PN_WP_USER=www-data PN_NGINX_CACHE_DIR=/var/cache/nginx/pellanazarene-staging scripts/create-pages.sh /var/www/staging/public --replace home` (this resets any staff edits to the home page).
- **Staff to confirm:** the giving line names "our building fund" (from the mockup); the kids age wording ("birth through 12") is the one already under review in MIG-3. **Photos wanted:** Todd & Cindy greeting people (Who we are) and a small group or class (Groups card); stand-ins are used until then.

### FE-6 The other pages in the home page's style · M · review
Asked for on 2026-11-06: the pages after the home page should use its accent colors and sections. No new mockup; the home page's own parts are reused.
- **Done in the FE-6 PR:** New Here, About Us, Kids, Giving, Contact, Resources, Events, Small Groups, Prayer Request and Privacy rebuilt from their existing blocks (no copy rewritten): a navy page header with eyebrow, a warm `h1` and one line, then white and stone bands with cards, tiles, panels, a tidier questions list, and the home page's events table on Events. The blog and sermon lists get the same header. New: `inc/sections.php` (`pn_page_header()`), `templates/page.html`, and a title rule that hides the template title only when the page has its own h1 (and only the title of the page being viewed). Theme 0.3.0.
- Tested here: page suite 942/942 (new h1s; a page without a header still shows its title once; photo counts), theme suite 106/106, axe with 0 violations and a visible focus ring on every page, every page's blocks valid in the editor (About Us 133/133), template headers valid, PHPCS clean. Lighthouse mobile, same local server, before → after: New Here 100 → 100 (LCP 1.50 → 1.50 s); About Us 100 → 100 (1.35 → 1.37 s); Kids 100 → 100 (1.35 → 1.36 s); Events 100 → 100 (1.20 → 1.21 s, CLS 0.018 → 0); Small Groups 100 → 98 (1.26 → 2.36 s: its photo is on a phone's first screen; within the 2.5 s target).
- **On staging after merge:** the pages must be reset to the new patterns, which **replaces any staff edits on those pages**: `PN_WP_USER=pn-staging-php PN_NGINX_CACHE_DIR=/var/cache/nginx/pellanazarene-staging scripts/create-pages.sh /var/www/staging/public --replace new-here about-us kids giving contact resources events small-groups prayer privacy` (done 2026-11-06, as `www-data` before the server moved to separate users).
- **Staff to confirm:** the new headlines and one-line intros in each page header (they are the only new words), and "At the church" as the place for the weekly events on the Events page (as on the home page).

### FE-7 "From the blog" on the home page · S · done (live 2026-11-30; mobile speed on the live site still to measure)
Asked for on 2026-11-30: show the latest blog posts on the home page, so the weekly companion posts are seen without opening the menu.
- **Done in the FE-7 PR:** `patterns/home-latest-posts.php` (core blocks: the three newest posts with picture, title, date and author, and "All posts →"), also part of `patterns/page-home.php`, between What's happening and Give generously, which is now a stone band so the backgrounds keep alternating. With no posts the whole section is left out; pinned posts don't jump the line; pictures are lazy-loaded with their own `sizes` (`post` in `pn_photo_sizes()`). Theme 0.5.0.
- Tested here: page suite 974/974 (with six new deliberate breaks, each shown to fail), theme suite 106/106, axe with 0 violations and a visible focus ring at every stop, all 76 home blocks valid in the editor, PHPCS and ShellCheck clean; looked at in a browser at 1280, 820, 390 and 320 px; security review: no findings. Lighthouse mobile on the same local server, median of three, before → after: score 95 → 95, LCP 2.78 → 2.78 s, CLS 0 → 0, page weight 450 → 462 KB.
- **How it goes on a site, without resetting staff edits** (done on both): edit the Home page, click the "Give generously" band, **Add before**, insert the pattern **From the blog** (Patterns → Pella Nazarene), then set the Give generously band's background to **Stone** and save. Do not use `create-pages.sh --replace home` for this: it would replace staff edits.
- **On the Home page of both sites** since 2026-11-30 (staging first, checked by Rob); looked at on the live site at 1280 and 390 px. Heading "Something to carry into your week" approved by Rob, 2026-11-30.

### FE-8 A livelier blog page · M · in review
Asked for on 2026-11-30: the blog list looked plain. Mockup approved by Rob the same day.
- **Built:** `templates/home.html` and `inc/blog.php`: the newest post as a large card over the navy header, the rest as cards with the author's photo, a navy tile for posts without a picture, the Blog page's own title as the heading, and a band to the sermons (`docs/design-system.md`, "The blog page"). Page addresses, the feed and what is cached are unchanged; pinned posts no longer jump the line. Replaces the FEAT-7 thumbnails. Theme 0.6.0.
- **Differs from the mockup:** the line under the heading is regular, not italic (a second font file, 30 KB), and the band is the site's navy.
- **Tested here:** page suite 1006/1006 (with thirteen new deliberate breaks, each shown to fail), theme suite 106/106, axe with 0 violations and a visible focus ring at every stop, all 45 template blocks valid in the editor, PHPCS and ShellCheck clean; looked at in a browser at 1280, 820, 500 and 320 px. Lighthouse mobile on the same uncached local server, median of three, before → after: score 94 → 95, LCP 2.93 → 2.85 s, CLS 0 → 0, page weight 495 → 522 KB. Both miss the 2.5 s target on that server, which has no compression or page cache; measure the live page after release.
- **Staff:** give "Stop Striving, Start Abiding" a wider picture (it is 480 px, with black bars) and "The Lord Is My Shepherd" one at all.

### FE-9 Lamppost Running page and home banners · S · done (live Sun, Dec 20, 2026)
Asked for on 2026-12-03 by Rob, with a handoff package (brief, block markup and mockups) from the running-club planning. A sign-up page at `/running/` and a home banner for the sign-up push (Dec 20 to Jan 24). The church board sees the plan on Dec 13.
- **Built:** the page as a theme pattern (`patterns/page-running.php`), made only as a **draft** with `create-pages.sh --draft running`, which never publishes it or overwrites it. Banners A (rust strip above the hero) and B (stone section after the Sundays bar) as insertable patterns, so Rob can choose on the day. `mu-plugins/pn-placeholders.php` refuses to publish or schedule anything still containing `REPLACE-WITH-` (the sign-up link placeholder). No new CSS. Everything (publish steps, open items, dated changes, differences from the handoff): `docs/running.md`.
- **Decided with Rob (2026-12-03):** stage both banners and choose on Dec 20. The sign-up link stays a placeholder until he has the Google Form. The page isn't in the menu or footer (banner, flyers, QR code and pulpit only).
- **Tested here (2026-12-03):** page suite 1088/1088 (five new deliberate breaks, each shown to fail), axe 0 violations and a visible focus ring at every stop on the page and banners, all 90 page blocks and 14 banner blocks valid in the editor, PHPCS and ShellCheck clean, security review with no findings. Looked at in a browser at 1280 and 390 px, page and Home with both banners; Home's hero is still preloaded with the strip above it. No new CSS, JS, fonts or images, so no Lighthouse run; measure the live page after launch.
- **Updated (2026-12-14):** Lamppost's own sign-up link on both buttons (no placeholder left), the kit price is $49 with no group code or Jan 27 order date, and the clean water gift ($1 a mile to the Prairie Fire Foundation) is on the page and both banners. This settles the sign-up link and the price in the Open list below, and adds one open item: the clean water gift's maximum and mile goal. A draft made before this keeps the old text: delete it permanently (the Trash alone isn't enough) and run the command below again (`docs/running.md`).
- **On staging after merge:** `PN_WP_USER=pn-staging-php PN_NGINX_CACHE_DIR=/var/cache/nginx/pellanazarene-staging scripts/create-pages.sh /var/www/staging/public --draft running`.
- **Banner steps fixed (2026-12-03):** trying banner A on staging's Home showed the first launch-day steps were wrong. Clicking the hero on the page selects a block inside it, so the strip went inside the hero, and an empty paragraph left above it added a white gap. `docs/running.md` step 5 now places both banners from List View and says to delete any empty paragraph.
- **Launched (2026-12-20):** on production, the page was made with `create-pages.sh --draft running` (page 249), checked, and published. Banners A and B went onto Home (page 130) by WP-CLI with a saved revision, and the cache was cleared. Both pages were checked signed out at desktop and phone width. One fix by hand: the logo's address was saved as `http://`, because under WP-CLI `is_ssl()` is false. It was corrected to `https://` before publishing, and the pattern now takes the scheme from `home_url()`, so a page made again gets https.
- **Updated (2026-12-20):** the meeting place is the Fellowship Center, from Rob's Dec 16 handoff: the navy bar, "Bring water", and the two info nights ("Fellowship Center, lower level"). The Prairie Fire Foundation's logo (approved Dec 14) is on a white card in the clean water section. It ships in the theme (`assets/images/partners/`), so nothing has to be uploaded on launch day. The open items in `docs/running.md` are brought up to date.
- **Updated (2026-12-20, after launch):** a "Meet your leaders" section (Rob and Robin at the 2023 Klompen Classic 5K, with a short bio) went onto the live page that day and is now in the pattern too. The photo is `lamppost-leaders` in the photo list; `pn_photo_block()` takes an optional caption.
- **Open (Rob):** clean water gift maximum and mile goal (early February), age policy (Jan 8), Celebration Sunday date. Settled: sign-up link, $49 price, info night times, race date (May 5), Prairie Fire and Lamppost logo permission, photo.

### FEAT-1 Sermons: finish and polish · L · doing (speaker photos done)
Sermon content comes from the YouTube import (MIG-6), not the old site.
Finish `pn-sermons`: archive and single templates, series/speaker/scripture browsing, search and filters, YouTube auto-import via cron.
- Click-to-load video facade (see Performance rules).
- Companion-post drafts (Anthropic API) behind a setting, off by default, drafts only, never auto-published. (Finished in FEAT-9.)
- **Done (speaker photos):** each sermon card on the Sermons page shows the speaker's photo as a round badge on the bottom-left corner of the artwork, so one series' cards (all the same graphic) are told apart at a glance. Staff speakers use their About page photo automatically; any speaker can get a photo, or a different one, under Sermons → Speakers → Photo; guests with none get no badge. Not on a sermon's own page or a speaker's own page. Plugin 0.2.0, theme 0.4.0. See `docs/sermons.md`.

### FEAT-2 Events calendar · M · decided (see below) · pairs with MIG-7
**Decision (MIG-7):** start light: the Events page lists the five regular weekly events by hand and links to the Church Center calendar (Planning Center stays the source of truth for everything else). An automatic upcoming-events list from Planning Center, and an embed, are deferred until the weekly list proves too limited. The Events Calendar plugin is not used and is out of `plugins.txt`. Original brief: Show Planning Center Calendar events on the site without duplicating data entry. Evaluate (1) Planning Center's embed/public feed, (2) importing its iCal feed into a lightweight WP list, and (3) keeping The Events Calendar plugin. Prefer the lightest option that meets performance targets; if The Events Calendar is not needed, remove `the-events-calendar` from `plugins.txt`. Embeds/feeds are cached and load on demand. Times display in Central.

### FEAT-3 Forms · M · in review (built; the live email delivery test happens at launch)
Fluent Forms: Contact, Connect Card, Plan a Visit, Prayer Request.
- Spam protection (honeypot plus Cloudflare Turnstile), rate limiting, server-side validation.
- Email via WP Mail SMTP with SPF/DKIM/DMARC set up; delivery tested.
- Prayer request data handled as sensitive: limited access, retention period decided and documented.
- **Decisions with staff:** Fluent Forms for the Contact and Prayer Request forms; the Connect Card and Plan a Visit use the Church Center Connect Card (Planning Center People), not forms on this site; prayer requests are emailed to the pastors and never stored; spam: hidden trap + timing + rate limit (Turnstile later only if needed).
- **Done in the FEAT-3 PR:** `scripts/create-forms.sh` creates both forms from `deploy/forms/*.json` (recipients from `PN_CONTACT_TO` / `PN_PRAYER_TO`); `pn-forms.php` adds `[pn_form]`, the "too fast" and hourly-limit checks, erases each prayer entry right after the email (the free plugin's own delete setting does not), and deletes Contact messages after 12 months; Contact and new Prayer Request pages; Connect Card button on New Here; Fluent Forms pinned to 6.2.16. `deploy/tests/forms-check.sh` (real plugin, real submissions, 6 deliberate breaks) and a browser test of both forms in the accessibility run. Docs: `docs/forms.md`. **Still to do before launch:** set the real recipient addresses, the live `WPMS_*` Gmail settings, and send a test message through each form on the live site.

### FEAT-4 Planning Center / Church Center integration · S · partly done in MIG-7
Church Center (pella-nazarene.churchcenter.com) already has Calendar, Groups, Registrations and a Connect Card turned on; the Events and Small Groups pages link to them (MIG-7). Still to decide: use the Church Center Connect Card for the online connect card and kids pre-registration (FEAT-3). Giving stays linked out to Church Center. Check whether the Planning Center subscription includes Groups, Registrations, or Calendar; if so, use them for small groups, kids pre-registration, and event signups and only link or embed them here. Embeds load on demand, not on every page.

### FEAT-5 SEO and sharing · S · in review (built; Search Console and Facebook checks happen at launch)
Sitemap, meta titles and descriptions, Open Graph images, `Church` schema.org markup with address, service times, and the office hours (Mon 2-5 PM, Wed 4-7 PM, Fri 9 AM-12 PM Central since November 2026).
- **Done in the FEAT-5 PR:** `pn-seo.php`: page titles ("Kids | Pella Nazarene"), a description for every page (pages get an Excerpt box; `create-pages.sh` fills missing ones), Open Graph and Twitter tags with a 1200x630 church photo (sermons use their YouTube picture), `Church` JSON-LD on the home page (address, phone, email, office hours, worship and small-group times, social pages). The sitemap and robots.txt are WordPress's own, tested. The hours in the data are tested against what Contact shows. Docs: `docs/seo.md`.
- **At launch:** submit the sitemap in Google Search Console, check the live source and a shared link preview, make the Google Business Profile match, confirm "Discourage search engines" is off.

### FEAT-7 Blog · S · done (first post "Stop Striving, Start Abiding" published on staging 2026-11-16)
- **Blog list thumbnails (2026-11; replaced by FE-8):** each post in the `/blog/` list shows its featured image as a 240 px, 3:2 thumbnail beside the text (stacked on phones; posts without one show text only). Theme 0.3.1. Set it under **Featured image** when writing a post.
Set up a blog at `/blog/` starting empty (old posts are not migrated).
- Blog index and single-post templates in the theme, matching the design system; categories only if staff want them.
- Pastors (Author) can draft and Editor publishes; RSS feed works.
- Linked from the main nav; `/news/*` redirects here (MIG-2).
- Add a first real post before launch so the page is not empty.
- **Done in the FEAT-7 PR:** the Blog page at `/blog/` is the posts page (`create-pages.sh` creates it and sets it); blog index (`templates/home.html`) and post (`templates/single.html`) templates in the design system, with an empty-state message; "Blog" in the main menu (footer already had it); RSS feed at `/feed/` (advertised in every page's head); comments stay off. Pastors (Authors) can write and save drafts or submit for review but cannot publish; Editors and administrators publish (enforced in `pn-site.php`, and the same applies to sermons). `/news/` still redirects to `/blog/`. **Still open:** staff write the first real post before launch; categories only if staff ask.

### FEAT-8 Google Analytics on production · S · in review (built; check Google Analytics Realtime after the live cutover)
Include the Google Analytics 4 tag, measurement ID **`G-3E45KJPG3G`** (a public identifier that appears in page source; not a secret), on the **production** site only.
- Loaded only when `wp_get_environment_type() === 'production'`, so staging, local, and CI never send data. Test on staging by temporarily forcing the condition, and confirm in GA (Realtime) that production traffic shows up after cutover.
- Not loaded for logged-in staff (pastors and the office would skew the numbers) or in the admin, previews, or the block editor.
- Performance: `async` script, loaded after the page's critical content, with no layout shift; the Lighthouse budget in PERF-1 must still pass with the tag on.
- Privacy: decide with the church whether a cookie notice or consent banner is wanted, and write the decision here. Update the site's privacy statement to mention analytics. IP anonymization is on by default in GA4. **Decision (October 2026): no banner; an honest Privacy page (`/privacy/`, linked in every footer); the tag also stays off for visitors who send Global Privacy Control or Do Not Track.** Details: `docs/analytics.md`.
- Security headers: when the Content-Security-Policy is added (INF-4 follow-up), allow `googletagmanager.com` and `google-analytics.com`.
- Implemented in `pn-site.php` (or a small mu-plugin) so it travels with the code. The ID is kept in one constant, not scattered through templates.
- Done when: the tag appears in production page source once, not on staging, and GA Realtime shows a test visit.
- **Done in the FEAT-8 PR:** `pn-analytics.php` (live site only, anonymous visitors only, at the end of the page, async, quiet for GPC/DNT), the Privacy page and footer link, `docs/analytics.md`. Tests prove it is on once on production and off on staging/local/development, for staff, in the admin, on the login page and in the feed, and (in a real browser) off for GPC and Do Not Track. **Still to do at launch:** the live check in `docs/analytics.md` (source once, Realtime shows a visit) and the Content-Security-Policy allowance when that is added.

### FEAT-9 Weekly blog post drafted from the sermon · M · merged and live but switched off (2026-11-30; to switch on: keys, yt-dlp and speaker links on the server, see docs/sermons.md)
Each week, turn Sunday's sermon into a blog post draft for the pastor who preached it, without anyone pasting a transcript. Builds on the companion-post code from FEAT-1 (`class-companion.php`).
- **Decisions (2026-11-23, Rob):** the transcript comes from YouTube's captions with **yt-dlp on the Linode**; if YouTube blocks the server (it sometimes blocks data-center addresses) or has no captions yet, the pastor and office are emailed a link to paste the transcript into the sermon, and the draft is made once it is pasted. The featured image is a **Pexels** stock photo (free, no attribution required; we still credit the photographer in the caption) chosen from search words Claude suggests. The draft is made **right after the daily import** finds Sunday's video when the speaker is recognized, otherwise when staff publish the sermon with a speaker set.
- The post is a standalone blog post on the sermon's theme, not a report of the sermon ("Pastor Cindy said…"); it ends with a link to watch the full message. Drafts only, never published automatically; the preacher is the author and gets the email.
- Only new sermons from the daily feed (service date within the last 14 days) get a draft, so a backfill never drafts hundreds of posts. One draft per sermon, ever.
- Secrets in `wp-config.php` only: `PN_ANTHROPIC_API_KEY`, `PN_PEXELS_API_KEY`. Staging uses its own keys or none, and never sends email.
- yt-dlp is pinned with a checksum and installed by `scripts/install-yt-dlp.sh`; it runs only from WP-CLI cron (PHP-FPM cannot run programs), with a time limit, no shell, and a validated video ID.
- Done when: a new sermon on staging produces a draft post with a Pexels image under the speaker's account and a review email (captured, not sent), and the fallback email appears when captions are unavailable.
- **Done in the FEAT-9 PR:** `class-transcript.php` (yt-dlp, no shell, time limit, json3 captions to text), `class-pexels.php` (search, only `https://images.pexels.com`, never the same photo twice, credit in the caption), `class-companion.php` reworked (draft on import or publish, retries, "transcript needed" email linking to a paste page the preacher can use (pastors are Authors and cannot edit imported sermons), Transcript box on the sermon for Editors, an atomic per-site database lock so two runs never both draft, standalone-post prompt with an automatic upgrade from the old default, paragraph blocks), `wp pn-sermons draft-post` and new `status` lines, `scripts/install-yt-dlp.sh`, `deploy/tests/companion-check.sh` in CI (98 checks, eight deliberate breaks caught). Plugin 0.3.0. **Still to do on the server:** run `scripts/install-yt-dlp.sh`, add `PN_ANTHROPIC_API_KEY` and `PN_PEXELS_API_KEY`, link each preacher under Sermons → Speakers, switch it on, and try `draft-post` on staging first (whether YouTube lets the Linode read captions is only known once it runs there).

### FEAT-10 Sermon captions through the YouTube API · S · merged and live (2026-11-30; to switch on: the Google sign-in, see docs/sermons.md)
On staging (2026-11-23) YouTube refused yt-dlp on the Linode ("Sign in to confirm you're not a bot"), so every weekly draft would wait for a pasted transcript. **Decision (Rob):** read captions through the official YouTube Data API, signed in once as the church's channel (OAuth, `youtube.force-ssl`; `captions.download` is allowed for accounts that may edit the video).
- Order: the API, then yt-dlp, then the "transcript needed" email. "No captions yet" from the API is retried later without trying yt-dlp.
- Secrets only in `wp-config.php`: `PN_YOUTUBE_OAUTH_CLIENT_ID`, `PN_YOUTUBE_OAUTH_CLIENT_SECRET`, `PN_YOUTUBE_OAUTH_REFRESH_TOKEN`; one OAuth client per site. The access token is fetched each run and never stored; nothing is logged or printed.
- The Google app must be **In production** (sign-ins of "Testing" apps expire after 7 days). A refused sign-in falls back to yt-dlp and adds a "renew the sign-in" line for the administrator to the email.
- **Done in the FEAT-10 PR:** `class-youtube-captions.php` (token refresh, captions.list, the best English track, WebVTT to text), `Transcript::fetch()` tries it first, a `status` line, test endpoint overrides ignored on production (as `PN_YOUTUBE_API_BASE` already was; now also for the Claude and Pexels test addresses), setup in `docs/sermons.md`. `companion-check.sh`: 126 checks with a fake Google (API captions, no captions yet, revoked sign-in, not allowed, out of quota, garbled answer, WebVTT cue parsing, no secret anywhere); two more deliberate breaks caught. Plugin 0.4.0.
- **Still to check on staging:** Google's documentation doesn't say whether the API offers YouTube's *automatic* captions to the owner. `draft-post 217 --transcript-only` answers that; if it says `no-captions`, pasting stays the weekly path.

### FEAT-6 Staff roles and editing experience · S · doing (last sign-in column live; the editor guide is left)
Verify the `pn-site.php` role setup: pastors as Author, office admin as Editor. Short editor guide in `docs/runbook.md`.
- **Done (last sign-in, 2026-11-20):** a **Last sign-in** column on the Users screen (`pn-site.php`), counted only once a sign-in is complete (after the authenticator code; after the password for someone without two-factor yet), so administrators can see who has signed in and who still has setup to do. Tested with real sign-ins in `deploy/tests/wp-integration.sh`. Roles checked at cutover: the four pastors are Authors. Still to do: the short editor guide.

---

## Epic 4: Security

### SEC-1 WordPress hardening · M · done on staging (production at cutover, MIG-9; other staff enroll when they first sign in) · needs INF-1
Decisions (2026-10-21): two-factor is **required for everyone who can edit content** (pastors, office, admins), by **authenticator app plus backup codes** only.
- Done in code (`pn-security.php`, Two Factor plugin pinned 0.17.0): 2FA enforcement (authenticator **and** backup codes both required; password-only sessions are revoked when enrollment completes and a verified-2FA session is required afterward; admin pages, admin-ajax and REST closed until enrolled), fail-open if the plugin is off or its internals changed, and a `PN_REQUIRE_2FA` emergency switch; generic login errors; author archives, author links, user sitemap, and oEmbed author data closed; application passwords off. Tested against real WordPress (`deploy/tests/wp-integration.sh`, in CI).
- Done in Nginx: login-page throttle, `wp-config.php`/`readme.html`/`license.txt` blocked above the PHP handler. Tested in Nginx 1.24 (`deploy/tests/nginx-config.sh`, in CI).
- Done in setup: `FORCE_SSL_ADMIN`, registration off, debug off, `DISALLOW_FILE_EDIT`, unique salts per install. Table prefix left as `wp_` on purpose (see `docs/setup.md`).
- Already in `pn-site.php`: REST user list hidden from the public, `?author=N` blocked, XML-RPC off.
- Verified on staging 2026-10-23: the Two Factor plugin is installed (pinned 0.17.0), the login throttle and file blocks are live (6 requests allowed then HTTP 429; `readme.html` is 403), and the first account (`hammannr`) enrolled by hand with the authenticator app and backup codes. Remaining: the other staff enroll on first sign-in (`docs/runbook.md`); production gets the same at cutover.
- Review of the rest of `pn-site.php` and the sermon plugin is SEC-3.

### SEC-5 Separate deploy users for staging and production · M · done on staging (production is built this way at cutover)
Found in review of the production deploys (PR #39): both sites deployed as the one `deploy` user, which has passwordless sudo, so code merged to `main` could reach production during its automatic staging deploy.
- **Code (in `main`, from Copilot's commit 6da5b5f merged with PR #39):** a dedicated, unprivileged CI user per site (`pn-staging-deploy`, `pn-production-deploy`) whose only sudo commands are that site's deploy wrapper and cache clearer; the root-owned wrapper runs Git, `deploy.sh` and WP-CLI as that user, never as root; separate PHP-FPM pools and users (`pn-staging-php`, `pn-production-php`) so staging's PHP cannot read production's `wp-config.php`; Redis ACL users limited to their own keys.
- **Review findings, fixed in the SEC-5 fix PR (tested against Redis 7.0.15 and Redis Object Cache 3.0.0):** (1) the Redis users refused `INFO`, which the plugin runs while connecting, so the object cache never connected; now `+info`. (2) `wp cache flush` (every deploy) used `FLUSHDB`, which the users may not run, so deploys would fail; each site now sets `WP_REDIS_SELECTIVE_FLUSH`. (3) The plugin must be 3.0.0 or newer for the Redis username with PhpRedis (noted in `plugins.txt`). Checked: the staging Redis user cannot read production keys or run `FLUSHALL`.
- **The server move:** `docs/deploy-isolation-migration.md`, a step-by-step for the existing server (snapshot first; staging only, production is built this way at cutover). Staging is down a few minutes during it.
- **Moved on 2026-11-06** following the plan: staging deploys as `pn-staging-deploy` (the CI key moved off `deploy`), PHP runs as `pn-staging-php` in its own pool, Redis users are in place; checks passed (site 200, Redis `NOPERM` for other keys and `FLUSHALL`, no general sudo for the CI user, uploads work, a GitHub deploy green end to end). The fallback in `deploy/deploy.sh` that cleared the cache as the admin user is removed. From now on content scripts run with `PN_WP_USER=pn-staging-php`. Delete `~/before-sec-5` and the `before-sec-5` snapshot after 2026-11-13.

### SEC-2 Automated updates and vulnerability monitoring · S · doing (core updates done)
**Core updates (done, 2026-11):** after SEC-5 WordPress could no longer update itself, and staging sat on 7.1.3 for three weeks after the 7.1.4 security release (updated by hand 2026-11-16). `deploy/core-update.sh` and a daily timer per site now install maintenance and security releases as the deploy account, with a database backup, checksum and health checks, and rollback (`docs/setup.md` section 5; tests in `deploy/tests/core-update-harness.sh`). Still to do: the plugin policy and the weekly vulnerability check below.
CI deploys never touch third-party plugins (see `docs/setup.md` section 5), so this story also owns the plugin path: pin versions in `plugins.txt`, a documented manual or scheduled `install-plugins.sh` run, and a staging check before production.
- Core minor/security auto-updates on; plugin update policy documented in `plugins.txt`.
- Weekly check of installed plugin versions against a vulnerability database; alert goes to Rob.

### SEC-6 WordPress 7.2 · S · done (staging 2026-12-15, production 2026-12-21)
WordPress 7.2 is out; 7.1.5 (both sites) is now marked outdated by WordPress.org, not insecure. The nightly updater deliberately never crosses a major version, so this is the deliberate, tested change.
- Done in code: `deploy/core-update.sh` takes an optional version (`pn-core-update staging 7.2`) and applies the same backups, checksum and health checks, and rollback; it refuses a version WordPress.org does not offer. Tests in `deploy/tests/core-update-harness.sh`; procedure in `docs/setup.md` section 5, step 6.
- Checked on 2026-12-15 against real WordPress: 7.1.5 → 7.2 with WP-CLI (database 61833 → 64486, checksums pass, active plugins unchanged, home, login and sermons pages answer 200 with no PHP errors); the Two Factor test (`deploy/tests/wp-integration.sh`, 80 checks) passes on 7.2. CI already runs every test on 7.2 (it downloads the latest WordPress), with the test changes from FE-9 (#74, #75). Plugins: Fluent Forms, Redis Object Cache and WP Mail SMTP are tested to 7.2 by their authors; Two Factor 0.17.0 says 7.1.5, but our test passes on 7.2.
- Merged in #76. Staging updated to 7.2 on 2026-12-15 by Rob with `pn-core-update staging 7.2`, after refreshing the shared updater from the staging checkout. Checked by Rob: home, a sermon, events, the Contact form, two-factor sign-in, and the page editor all fine.
- Production updated to 7.2 on 2026-12-21 by Rob with `pn-core-update production 7.2`, the day after the Lamppost Running launch. The live site reports 7.2, and home, login, `/running/` and `/sermons/` answer 200. The nightly timer now keeps both sites on 7.2.x security releases.
- Plugin updates waiting on 2026-12-21 (not part of this story): Redis Object Cache 3.0.1 → 3.1.1 and WP Mail SMTP 4.10.4 → 4.11.0 are fine for our setup (none of the settings 3.1.x changes are used here); update staging, then production, then send a Contact test from the live site. Fluent Forms 6.2.17 → 7.0.1 is a major version and needs its own story (pin, forms tests in CI, staging), see `plugins.txt`.

### SEC-7 Fluent Forms 7.0.1 · S · doing (code in review; staging and production updates to do)
Fluent Forms 7.0 is a major version (redesigned admin with dark mode, security hardening across settings, submissions and uploads; 7.0.1 fixes the new Entries columns). We were pinned to 6.2.17 because `scripts/create-forms.php` writes straight to its tables and `pn-forms.php` relies on its hooks, so the update is a deliberate, tested change. CI deploys never install plugins, so merging the new pin changes neither server.
- Done in code: `plugins.txt` pins `fluentform 7.0.1`.
- Checked on 2026-12-21: `deploy/tests/forms-check.sh` 77/77 on 7.0.1, and each of its six deliberate breaks (`prayer-kept`, `no-timing`, `no-rate-limit`, `no-honeypot`, `wrong-recipient`, `no-reply-to`) still fails as it should. The accessibility run (`deploy/tests/a11y-check.sh`) has 0 violations and sends both forms in a real browser. Compared with 6.2.17: the same database tables, the same hooks our code uses (`fluentform/submission_inserted`, `fluentform/validation_errors`, `fluentform/max_submission_count`), entries still visible only to administrators, and no new cookies. Front end: the form pages load the same two stylesheets (48 KB, 8.8 KB gzipped, unchanged) and form script, which grew from 20.3 to 21.4 KB gzipped; other pages still load nothing from the plugin.
- To do after merge, staging first: `sudo -u pn-staging-deploy wp --path=/var/www/staging/public plugin install fluentform --version=7.0.1 --force --activate`, then send a Contact test (it shows under Fluent Forms → Entries) and a Prayer Request test (it must **not** show there), and open both forms in the admin. Then the same on production with `pn-production-deploy` and `/var/www/pellanazarene/public`, and a Contact test from the live site to check the email arrives. Do not use `scripts/install-plugins.sh` for this: it also updates every unpinned plugin.

### SEC-3 Security audit of existing custom code · M · todo
Run `/security-review` and a manual audit over `pn-sermons`, `pn-site.php`, and the theme: escaping, nonces, capability checks, the YouTube import and Anthropic API call paths, settings storage.

### SEC-4 Pre-launch security scan · S · done (2026-11-17: no high or medium findings; see docs/security-scan.md) · needs MIG-3
The record is `docs/security-scan.md`. The code and config review found no high or medium issues; two low ones were fixed (Nginx now blocks logs, dumps and backup files; a baseline Content-Security-Policy). `scripts/security-check-server.sh` is the read-only server check.
Scan staging (e.g. WPScan, `nikto`/ZAP baseline, SSL Labs, securityheaders.com). Fix or document every high and medium finding before cutover.

---

## Epic 5: Performance

### PERF-1 Performance baseline and budget · S · todo · needs INF-2
- Lighthouse/PageSpeed results recorded for home, a sermon, events, and a content page (mobile and desktop).
- Budget written into `docs/performance.md`: LCP < 2.5 s, CLS < 0.1, INP < 200 ms, total page weight under 1 MB on home.

### PERF-2 Caching verified end to end · M · todo · needs INF-4
Confirm FastCGI cache, Redis object cache, browser caching, and Cloudflare caching (including cache rules for static assets and HTML) behave as intended; document purge steps.

### PERF-3 Image and asset pipeline · M · todo
WebP/AVIF generation on upload, responsive sizes, lazy-loading rules, minimal CSS/JS, plugin assets dequeued where unused.

### PERF-4 Performance regression check in CI · M · todo · needs DEV-2, INF-2
Lighthouse CI against staging on PRs, failing when the budget in PERF-1 is exceeded.

---

## Epic 6: Operations

### OPS-1 Backups with off-server copy and a restore test · M · todo
Nightly DB backup exists in `deploy/crontab.example`; add uploads backup and off-server storage (encrypted). Perform a full restore on staging and record the time it took.
- 2026-11-30: Linode Backups is on (latest 2026-11-29, reported by Rob), which copies the whole disk off the server, uploads included. Left: try a restore, and decide whether to add an encrypted copy outside Linode (these backups depend on that one account). With the old hosting cancelled, they are the only off-server copy.

### OPS-2 Monitoring and alerts · S · todo
Uptime monitor on home and `wp-login`, disk/RAM alerts on the Linode, SSL expiry, failed cron/import alerts, email to Rob.

### OPS-3 Write the runbook · M · todo
Complete `docs/runbook.md`: where everything lives (without passwords), routine tasks, failure playbooks (down, forms not sending, sermons not importing, restore), and contacts.

### OPS-4 Handoff and training · S · todo
Walk staff through posting a sermon, editing a page, adding an event, and reading form submissions. Record a short video or write a one-page guide.

---

## Suggested order

1. INF-1 → INF-2 (staging) → DEV-1, DEV-2, DEV-3
2. INF-3, INF-4, SEC-1, SEC-3
3. MIG-2 through MIG-8 alongside FE and FEAT work
4. PERF-1 through PERF-4, SEC-4, OPS-1 through OPS-3
5. MIG-9 cutover, then OPS-4
