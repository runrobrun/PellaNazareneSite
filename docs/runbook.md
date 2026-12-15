# Runbook

> To be written once the server is live. Outline below.

## Where everything lives
- Server, domain registrar, Cloudflare, GitHub repo, Church Center, YouTube channel, Anthropic API key
- Who holds each login (point to the password manager, never list passwords here)

## How it's set up
- See `docs/setup.md`
- Going live (switching pellanazarene.org from the old site), and rolling back: `docs/cutover.md`

## Staff accounts and two-factor sign-in

Everyone who can edit content (pastors, office staff, administrators) must use an **authenticator app** (Google Authenticator, Microsoft Authenticator, 1Password, and so on) when they sign in. Subscribers are not affected. There are no email codes.

**First login:** after entering the password the person lands on their Profile page. Scroll to **Two-Factor Options** and do **both** steps: (1) turn on the authenticator app, scan the QR code, and enter the 6-digit code to confirm; (2) **generate backup codes** and store them somewhere safe (a password manager). Nothing else in the admin opens until both are done. When the second step finishes, WordPress signs the person out once (this also ends any password-only session, such as one an attacker might have opened); they sign in again with their password and a code from the app.

**Who has signed in:** **Users** has a **Last sign-in** column (administrators only): the date and time, Central, of each person's last complete sign-in, that is, after the authenticator code (or after the password for someone who hasn't set up two-factor yet). "Not yet" means no sign-in since the column was added on 2026-11-20, so it is also how to see which staff still have their first sign-in and two-factor setup to do. It is stored as the user meta `pn_last_sign_in` (`pn-site.php`).

**Lost or replaced phone:** sign in with a backup code (each works once). Then set up the new phone and generate fresh backup codes.

**No phone and no backup codes:** an administrator opens Users, Edit, Two-Factor Options, unchecks every method and saves. The person signs in with their password and sets 2FA up again. Or from the server:
```bash
wp --path=/var/www/pellanazarene/public two-factor disable <username> --yes
```

**An administrator is locked out:** SSH to the server (key login only) and run the command above for them. If the Two Factor plugin itself is broken, add `define( 'PN_REQUIRE_2FA', false );` to `wp-config.php` to stop *requiring* 2FA until it is fixed (people who already have it still get asked for a code); remove the line afterwards. If the plugin is inactive, or is a version the site does not recognize (it is pinned to 0.17.0; update it on purpose and test on staging first), the site shows a red warning to administrators and nobody is locked out.

**Someone leaves:** delete or demote their account (reassign their content), then run `wp config shuffle-salts` to sign everyone out everywhere. Never share a login; create one account per person.

**"429 Too Many Requests" on the login page:** the site allows about 10 login-page requests a minute per address. Wait a minute and try again.

## Routine tasks
- Add or remove a staff login
- Check that backups ran: `sudo ls -la /var/backups/pellanazarene` (one database file a night), and the Linode's **Backups** tab in Linode's Cloud Manager (the whole disk, including uploads)
- Renew the domain: registered at Domain.com / Network Solutions, paid through 2027-11-02
- Edit page text in **Pages** in the admin (the Home page is titled "A church in Pella, Iowa"; also New Here, About Us, Kids, Giving, Contact, Resources, Events, Small Groups); nothing else is needed. Office hours, address and Sunday times on the Contact and New Here pages come from one shared block, **Appearance → Editor → Patterns → Template parts → Service info**
- Events: the regular weekly events are on the **Events** page (edit them there if a time changes); everything else, including one-time events and sign-ups, goes in Planning Center, and the page links to that calendar. Small groups are managed in Church Center Groups.
- Blog: a pastor writes under **Posts → Add New**, adds a **Featured image** (at least 1200 px wide, wider than tall, without black bars or words near the edges: it is the large picture at the top of the blog while the post is newest, then its card there and on the home page; without one the blog shows a navy tile with the church symbol) and, if wanted, an **Excerpt** (the few lines shown on its card), and uses **Submit for Review**; the office admin (Editor) reads it and clicks **Publish**. The blog is at `/blog/` and its feed at `/feed/`. The home page shows the three newest posts by itself; a new post can take up to an hour to appear there (and a removed one to disappear), because pages are cached for 60 minutes. Pastors cannot publish on their own. The author's photo on the blog is the **Speaker** photo (Sermons → Speakers) or staff photo of the person with the same name. To rename the blog, change the title of the **Blog** page (Pages; today "Walking With Him").
- Before launch, and again right after: `scripts/check-filler.sh` looks for leftovers from the old site (sample content, wrong hours); how to run it and fix what it finds: `docs/filler-check.md`
- WordPress security releases install themselves overnight (staging and production). To check: `journalctl -u pn-core-update@production -n 20` on the server; details and how to pause it: `docs/setup.md` section 5. A new major version (7.2) is installed by hand, staging first: same section, step 6
- Once a year, and after big changes: re-run the security check (`scripts/security-check-server.sh production` on the server) and the outside scans in `docs/security-scan.md`, and add the results there
- Review new sermon drafts each week (Sermons in the admin) and publish them; how the import works and how to import the history: `docs/sermons.md`
- Weekly blog post: once switched on, the preacher gets an email each week with a draft blog post made from their sermon; they edit it and publish (or Submit for Review). If YouTube's captions can't be read, the email links to a page where they paste the transcript instead. Setup and troubleshooting: `docs/sermons.md`, "Weekly blog post drafts". After a YouTube change breaks it, update yt-dlp (`scripts/install-yt-dlp.sh`)

## If something breaks
- Site is down
- Forms stopped sending email: `docs/forms.md` (the usual cause is the Gmail app password)
- Sermons stopped importing
- A WordPress update failed: `systemctl --failed` shows `pn-core-update@<site>`; `journalctl -u pn-core-update@<site> -n 40` says why. Usually the site is already back on the old version; if it says RECOVERY NEEDED, follow `docs/setup.md` section 5, step 5. Fix the cause, then `sudo systemctl start pn-core-update@<site>`
- Restore from last night's backup: what exists and where is in `docs/cutover.md`, "If it goes wrong"; a restore has not been tried yet (OPS-1). The old site is gone, so switching back to it is not an option

## Who to call
- Rob Hammann, then: _TBD_
