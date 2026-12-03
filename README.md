# Pella Nazarene Website

Custom code and configuration for [pellanazarene.org](https://pellanazarene.org), a self-hosted WordPress site.

This repository holds only what we wrote or configured. WordPress core, third-party plugins, uploaded media, and secrets are **not** committed; scripts install or restore them.

## Layout

```
wp-content/
  plugins/pn-sermons/        Sermons, series, speakers, scripture; YouTube import and backfill, and the weekly blog draft from each sermon (`docs/sermons.md`)
  mu-plugins/pn-site.php     Site-wide behavior: admin cleanup, roles, hardening
  mu-plugins/pn-security.php Two-factor enforcement and username-leak protection
  mu-plugins/pn-placeholders.php  Nothing with a "REPLACE-WITH-" placeholder can be published (docs/running.md)
  themes/pella-nazarene/     Child theme of Twenty Twenty-Five: theme.json, patterns, templates
plugins.txt                  Third-party plugins and pinned versions (installed by WP-CLI)
scripts/
  install-plugins.sh         Install/update the plugins in plugins.txt
  build-brand-assets.sh      Rebuild the SVG logos/icons and favicons from docs/branding/source/
deploy/
  redirects/expected.csv     What must happen to every old URL (docs/redirects.md)
  deploy.sh                  Run on the server by GitHub Actions
  nginx.conf.example         Nginx server block with FastCGI page cache
  crontab.example            System cron for WP-Cron (sermon import, backups)
.github/workflows/
  ci.yml                     PHP lint on every push and pull request
  deploy.yml                 Deploy main to the server over SSH
docs/
  setup.md                   Building the server from scratch
  runbook.md                 Day-to-day operations and "if X breaks, do Y"
  cutover.md                 Going live: the switch from the old site, checks, and rollback
.wp-env.json                 Local development with @wordpress/env
```

## Local development

Requires Docker and Node.

```bash
npx @wordpress/env start      # http://localhost:8888  (admin / password)
npx @wordpress/env run cli wp plugin list
npx @wordpress/env stop
```

`.wp-env.json` mounts this repo's theme, plugin, and mu-plugin into the local site.

## Checks

CI (`.github/workflows/ci.yml`) runs on every push and pull request: PHP syntax, WordPress coding standards (PHPCS, config in `phpcs.xml.dist`), ShellCheck on `scripts/` and `deploy/`, tests of the CI deploy wrapper (stubbed, no server), a real-WordPress test of the security plugin, a brand-theme test, an accessibility test (axe), a redirect test of every old URL, a page test (links, headings, brand colors, photos, no filler), a photo-file test, sermon-import tests (parser and backfill against a fake YouTube), sermon blog-draft tests (fake yt-dlp, Claude and Pexels), an Nginx config test, and a gitleaks secret scan. Run the same checks locally with Docker (nothing to install):

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 install            # once; tooling comes from composer.lock
docker run --rm -v "$PWD":/app -w /app composer:2 vendor/bin/phpcs   # coding standards (phpcbf auto-fixes)
docker run --rm -v "$PWD":/app:ro -w /app php:8.3-cli sh -c "find wp-content -name '*.php' -print0 | xargs -0 -n1 php -l"
docker run --rm -v "$PWD":/mnt:ro -w /mnt koalaman/shellcheck:stable scripts/*.sh deploy/*.sh
docker run --rm -v "$PWD":/repo -w /repo zricethezav/gitleaks:latest detect --source /repo --redact
docker run --rm -v "$PWD":/work:ro ubuntu:24.04 bash /work/deploy/tests/ci-deploy-harness.sh   # CI deploy wrapper: healthy / rollback heals / rollback cannot heal / deploy fails
deploy/tests/wp-integration.sh    # real WordPress + Two Factor + pn-security.php, real logins (needs network)
deploy/tests/nginx-config.sh      # staging Nginx config in Nginx 1.24: blocked files, headers, login throttle
deploy/tests/theme-check.sh       # real WordPress + parent theme + ours: brand colors, fonts, contrast (see docs/design-system.md)
deploy/tests/redirects-check.sh      # every old URL redirects as docs/redirects.md says (Nginx + PHP-FPM + WordPress stack)
deploy/tests/a11y-check.sh          # axe-core in a real browser: WCAG 2.2 AA, desktop/phone/mobile menu open/404/search
deploy/tests/brand-assets-check.sh # logos and icons: exact colors, safe SVGs, match the designer's masters, favicon set
deploy/tests/companion-check.sh   # weekly sermon blog draft: fake yt-dlp, Claude and Pexels; emails captured
```

Third-party GitHub Actions are pinned to full commit SHAs; update them deliberately.

## Deploying

Merge a pull request to `main`. After CI passes, `.github/workflows/deploy.yml` deploys that exact commit to **staging**: it backs up the database, runs `deploy/deploy.sh` (syncs `wp-content/` code, installs plugins from `plugins.txt`, flushes caches), health-checks the site, and rolls back automatically if the check fails. The same commit then waits for an approval in GitHub before the same steps run on **production** (switched on at cutover with the `PRODUCTION_DEPLOYS` variable). Setup and security model: `docs/setup.md` section 5.

`staging` and `production` environment variables: `DEPLOY_HOST`, `DEPLOY_USER` (`pn-staging-deploy` and `pn-production-deploy`). Secrets: `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS` (a separate key for each environment). CI uses separate accounts with site-bound sudo rules; repository code and WP-CLI run as the site's unprivileged account. Repository variable: `PRODUCTION_DEPLOYS` (`on` to deploy to production).

## Secrets

Kept in `wp-config.php` on the server only (never committed):

| Constant | Used by |
|---|---|
| `PN_YOUTUBE_CHANNEL_ID` | Sermon import (optional; can also be set in Settings → Sermons) |
| `PN_YOUTUBE_API_KEY` | Sermon backfill (`wp pn-sermons backfill`); restricted to the YouTube Data API and the server's IP. See `docs/sermons.md` |
| `PN_ANTHROPIC_API_KEY` | Weekly blog drafts from sermons (Claude). See `docs/sermons.md` |
| `PN_PEXELS_API_KEY` | The stock photo on those drafts (Pexels). See `docs/sermons.md` |
| `PN_YOUTUBE_OAUTH_CLIENT_ID`, `PN_YOUTUBE_OAUTH_CLIENT_SECRET`, `PN_YOUTUBE_OAUTH_REFRESH_TOKEN` | Sermon captions through the YouTube API, signed in as the channel (one OAuth client per site). The refresh token can manage the channel: treat it like a password. See `docs/sermons.md` |
| `WPMS_*` | WP Mail SMTP (live site only; the Gmail app password, see `docs/forms.md`) |
