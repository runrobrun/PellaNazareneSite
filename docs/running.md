# Lamppost Running page and home banners (FE-9)

The sign-up page for **Lamppost Running** at **pellanazarene.org/running**, and two home page banners that point to it. Pella Nazarene hosts the program, which comes from Lamppost Ministries, a national ministry. It's a 12-week group for running or walking, Bible study, and friendship: Saturdays 8:00 to 9:45 AM, Feb 13 to May 1, 2027, in the Fellowship Center at the church. The group finishes together at the Klompen Classic 5K.

**Status:** **live since Sun, Dec 20, 2026**: the page (page 249) and both banners on Home. On staging the page is still the old Dec 3 draft (see "If an older draft is already there"). Nothing in this story publishes anything on its own.

The wording, dates and design came from Rob's handoff package (brief, block markup and mockups, Dec 3, 2026, updated Dec 14 and Dec 16), drafted in a separate planning project. The brief's fact table is the source of truth. Don't invent values for the open items below.

## What's in the code

| File | What it does |
|---|---|
| `wp-content/themes/pella-nazarene/patterns/page-running.php` | The page's text and layout. It isn't insertable; `create-pages.sh --draft running` uses it to make the page |
| `.../assets/images/partners/prairie-fire-foundation-logo.png` | The Prairie Fire Foundation's logo, unaltered (approved Dec 14). The page shows it on a white card in "Every mile gives clean water", linked to the foundation. It ships with the theme, so there's nothing to upload |
| `.../assets/images/photos/lamppost-leaders.webp` | Rob and Robin at the 2023 Klompen Classic 5K, for the "Meet your leaders" section (above "Good to know"). It's in the photo list (`manifest.json`, see `docs/photos.md`), so `create-pages.sh` loads it into the media library like the other page photos |
| `.../patterns/running-banner-strip.php` | **Banner A**: a thin rust strip with a link. Goes at the very top of Home, before the hero |
| `.../patterns/running-banner-feature.php` | **Banner B**: a stone section with a button and a key-dates card. Goes right after the navy "Sundays" bar |
| `wp-content/mu-plugins/pn-placeholders.php` | Refuses to publish or schedule any post or page that still contains `REPLACE-WITH-`. The page had one for the sign-up link until Dec 14; it has none now |
| `scripts/create-pages.sh --draft running` | Makes the page as a **draft** if it doesn't exist. It never publishes it and never overwrites it. A normal run of the script doesn't touch it |
| `deploy/tests/pages-check.sh` | Tests all of the above: sections 2b, 2c and 4d, plus the normal page checks on the published page |

The banners are **theme patterns**, so staging them changes nothing on Home. On launch day someone inserts one or both into the Home page in the editor. The page and banners reuse existing theme styles (`pn-page-header`, `pn-infobar`, `pn-tiles`, `pn-week`, `pn-faq`, `pn-band-navy`), so there's no new CSS. `pn-announce` (on the strip) and `pn-facts` (on banner B's table) are spare hooks with no styles yet.

## On staging (after this merges and deploys)

Run on the server as `deploy`:

```bash
cd /var/www/staging/repo
PN_WP_USER=pn-staging-php PN_NGINX_CACHE_DIR=/var/cache/nginx/pellanazarene-staging scripts/create-pages.sh /var/www/staging/public --draft running
```

It prints `Created 'running' as a draft (page N)`. Running it again prints `Kept 'running'`. To look at it, sign in to staging and open **Pages → Lamppost Running → Preview**. The address `/running/` answers 404 to visitors until the page is published. That's intended.

To preview a banner without changing Home, start a new draft page, insert **Patterns → Pella Nazarene → "Lamppost Running banner A"** (or B), preview it, and then delete the draft. To try the placement on staging's Home, follow launch-day step 5 below, but stop before step 6: use the editor's **Preview in new tab** to check the position and spacing, then leave the editor **without updating Home**. Saved banners would link visitors to `/running/`, which is a 404 until the page is published, and the page cache can keep showing them for up to an hour after you remove them.

### If an older draft is already there

The script never overwrites an existing draft, so a draft made before Dec 14 keeps the old $53.10 price, the Jan 27 order date and the placeholder link. One made on Dec 14 may lack the race entry line. If someone has edited the old draft, copy those edits first. Then, after this change is deployed, move the old draft to the **Trash**, open **Pages → Trash** and choose **Delete permanently** (it can't be undone), and run the command again. It makes a new draft with the current text. The Trash alone isn't enough: the script treats a page in the Trash as existing and prints `Kept 'running'`. Banners already inserted somewhere also keep their old text: remove them and insert the pattern again.

## Launch day: Sun, Dec 20

On the **live site**, after the production deploy of this change has been approved:

1. **Make the draft page.** Run as `deploy`, from the staging checkout:
   ```bash
   cd /var/www/staging/repo
   PN_WP_USER=pn-production-php PN_NGINX_CACHE_DIR=/var/cache/nginx/pellanazarene scripts/create-pages.sh /var/www/pellanazarene/public --draft running
   ```
2. **Check the page is the current one.** Open **Pages → Lamppost Running**. The price is **$49**, "What it costs" says **"Your Klompen Classic entry is on us"**, and both sign-up buttons ("Sign up by Jan 24" at the top, "Sign up now" at the bottom) go to `https://lamppostministries.com/pages/ia-pella-pella-nazarene-church`. If any of these is missing, it's an old draft: see "If an older draft is already there" above.
3. **Check the open items below**, and update any that have been settled.
4. **Publish** the page.
5. **Add the banner(s)** to Home. Open **Pages → Home** and open **List View** (the icon with three lines at the top left). Select blocks **in List View**, not by clicking them on the page: a click on the page selects the innermost block (a heading or a photo inside the hero), and a banner added next to that ends up inside the hero.
   - **A (strip):** in List View, select the **first top-level Group** (the hero; it's not indented). Choose **⋮ → Add before**. With the new empty block still selected, open the inserter's **Patterns → Pella Nazarene** and click **"Lamppost Running banner A"**.
   - **B (feature):** in List View, select the **top-level Group** for the navy "Sundays · … · Get directions" bar (the one right after the hero, not indented). Choose **⋮ → Add after**, then insert **"Lamppost Running banner B"** the same way.
   - **Check List View before you save.** Each banner is a top-level Group, at the same indent as the hero. A is first and B comes right after the Sundays bar. If there's an **empty Paragraph** next to a banner, delete it: it adds a white gap on the page (above the strip, if it's on top).
   - Both at once is fine during the sign-up push (Dec 20 to Jan 24). After that, keep only A.
   - Don't use `create-pages.sh --replace home` for this. It would wipe staff edits to Home.
6. **Update** Home, then **clear the page cache**. Saving doesn't clear it: visitors keep seeing the old Home for up to an hour, and anyone who tried `/running/` in the last minute keeps getting the 404. On the server as `deploy`: `sudo /usr/local/sbin/pn-clear-cache production`. Then open Home and `pellanazarene.org/running` signed out (a private window) and on a phone.

The page is reached from the banners, flyers, the QR code and the pulpit. **It isn't in the menu or the footer** (per the brief). Adding it there is a separate request.

## Open items: don't publish a guess

| Item | Where it shows | Owner | Status on Dec 20 |
|---|---|---|---|
| Info night times | Key dates (Jan 14, 6:30 PM; Jan 17, 2:00 PM, Fellowship Center, lower level); banner B "Info nights" | Rob / church office | Settled Dec 14 |
| Race date (Wed, May 5) | Lead text, Key dates, FAQ, banner B "Finish line" | Rob | Settled: confirmed Dec 14 |
| Clean water gift: maximum and mile goal | Neither is on the page or the banners | Rob | Not settled; the board decides in early February. The foundation approved its name and logo on Dec 14, so its logo is on the page, on a white card in the clean water section |
| Lamppost name and logo | Name used **as text only**; no logo or photos | Rob | Settled: approved Dec 18 (Premier Partner). Adding the Lamppost logo is optional and not done |
| Age policy | Nothing on the page (no FAQ item) | Rob / church | Decision due Jan 8; add an FAQ item then |
| Celebration Sunday | "A Sunday in May (date to be announced)" | Rob / board | May 2 or May 9 |
| Photo | "Meet your leaders": Rob and Robin at the 2023 Klompen Classic 5K, with a short bio. The page header stays plain navy | Rob | Settled: Rob approved the photo and wording Dec 20; live that day |

## Planned changes after launch

Edit these in the page editor. They're content changes, not code changes. The pattern in the theme is only the starting text and is never pushed over the live page.

| When | Change |
|---|---|
| Sun, Dec 20 | Publish the page and the chosen banner(s) (above) |
| After Jan 17 | Remove the "Come to an info night" button and the two info night rows in Key dates |
| Mon, Jan 25 | Banner A: change "Sign up by Jan 24 →" to "Late sign-ups open through Feb 5." Page: update the deadline line in the navy bar, the top button, "Ready to run with us?" and the $49 price (kits go to full price, $59, plus shipping), and point both sign-up buttons to Lamppost's store |
| Sat, Feb 6 | Take the banner(s) off Home. Page: "Now running: Saturdays at 8:00 AM", with cheering info for May 5 |
| After Celebration Sunday | Add photos and a short recap, and keep the page for next season |

## What changed on Dec 20 (after launch)

Rob added a **"Meet your leaders"** section, right before "Good to know": a photo of Rob and Robin at the 2023 Klompen Classic 5K, with its caption, and two short paragraphs. It went onto the live page (249) in the database on Dec 20, with the photo in the media library (item 251), so the live page didn't wait for this change. This change puts the same section in the pattern and the photo in the theme, so a new site or a fresh draft gets it too. The photo helper `pn_photo_block()` gained an optional caption for it.

## What changed on Dec 14

- **Sign-up link:** both buttons go to Lamppost's registration page for our group. People sign up by ordering their kit there, so there's no Google Form link on the page. A short form is emailed to them afterward.
- **Price:** $49 with free shipping through Jan 24, then $59 plus shipping. The group code and the Jan 27 order date are gone.
- **Clean water gift:** a new section, "Every mile gives clean water", before Key dates, and new wording in both banners. The church gives $1 to the Prairie Fire Foundation for every mile. "About $5 provides clean water for one person" is the foundation's estimate, so keep it worded that way.
- **Race entry:** the church covers the Klompen Classic entry fee for everyone in the group. The page says so in "What it costs" and no longer says entry is separate. Don't state the fee or how people get registered until Rob confirms both.
- **Questions:** two new ones (raising money, and what happens after signing up), and a new childcare answer.

## What changed from the handoff markup, and why

The wording is unchanged. These are the only differences:

- **"Come to an info night" button** now jumps to the **Key dates** heading (`#key-dates`). The handoff used an empty `<a id="info-nights">` inside a table cell. Empty anchors are fragile in the editor, and the heading is where the info nights are listed.
- **FAQ** is wrapped in the site's `pn-faq` group, so it matches the New Here page's questions (rust +/–, divider lines). The mockup showed the browser's default triangles.
- **"Ready to run with us?"** uses the site's navy band (`pn-band-navy`, like the Kids page ending) instead of a second `pn-page-header`. It's still white on navy, but the page header styles stay reserved for the one h1 header.
- **"Every mile gives clean water"** uses the same navy band, for the same reason. The handoff used the darker navy of the info bar.
- Layout `"flow"` became `"default"` and blank lines between blocks were dropped, to match the other patterns. Neither changes the output.

## Tests

`deploy/tests/pages-check.sh` (Docker) covers this story:

- A normal run doesn't make `/running/`. `--draft running` makes it as a draft, keeps staff edits on a re-run, and refuses unknown names and `--replace running`.
- Both banner patterns are registered, insertable, made of valid blocks, link to `/running/`, and aren't on Home.
- The draft answers 404 to visitors. The test then puts a placeholder in the draft: publishing or scheduling it is refused (editor and WP-CLI). With a real link it publishes. A live page is never taken down by the guard.
- The published page goes through the same checks as every other page: one h1, headings in order, only brand colors, every link and anchor resolves, no filler words, title and search description.
- The "Meet your leaders" section is there with its caption, and its photo is lazy-loaded, sized for half the page (`sizes`), and counted with the logo (two photos on the page).
- With the site's address switched to https and `is_ssl()` false (as on production under WP-CLI), the logo's `src` and `srcset` come out https.
- Deliberate breaks (`BREAK=running-live`, `running-always`, `placeholder-live`, `running-anchor`, `banner-link`, `logo-scheme`, `leaders-photo`) each make the suite fail.
