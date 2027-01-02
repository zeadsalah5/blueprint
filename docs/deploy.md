# Deploying to Hostinger shared hosting

The preview that the client watches while the work continues.

**Live preview:** <https://bubbly-lightgray-mallard-33.hostingersite.com>

This is a Hostinger temporary domain on purpose. The branded
`demo.khadamaty-ac.com` was not possible: that domain's DNS zone sits in a
different Hostinger account, and the Premium plan here allows three websites
with all three already in use. Nothing about this preview touches
`khadamaty-ac.com`.

## The account

| | |
| --- | --- |
| Hosting account | `u522376395` (order `1009928558`, Premium Web Hosting) |
| Server | `fr-int-web1317` / `srv1590.hstgr.io`, IP `92.113.28.171` |
| Site folder | `~/domains/bubbly-lightgray-mallard-33.hostingersite.com/public_html` |
| PHP | **8.4**, set per website. The other sites on this account stay on 8.3 |
| Database | `u522376395_blueprint`, user `u522376395_bpdemo`, MariaDB 12.3.4 |
| Database host from the app | `127.0.0.1:3306` |

PHP on this plan is **per website**: switching this site to 8.4 left
`cool-fix.com` and `emda-craft.com` on 8.3, which was checked rather than
assumed.

## Constraints that shape the procedure

`proc_open` is disabled, exactly as `CLAUDE.md` says. Two consequences:

- **Hostinger's own Git deploy cannot finish.** It clones fine, then runs
  `composer update --lock`, which needs `proc_open` and dies. Clone with it if
  you like, but run Composer yourself.
- **`composer` must be run under PHP 8.4 explicitly.** The account's default
  CLI `php` is 8.3, while the *website* is 8.4. `composer.json` says
  `php: ^8.3`, but `composer.lock` pins `symfony/console v8.2.0`, which needs
  PHP >= 8.4.1 — so `composer install` on 8.3 fails outright. Use
  `/opt/alt/php84/usr/bin/php`.

**The `sodium` extension is off by default** and the backups need it. It was turned
on for this website in the PHP settings on 2026-12-24. Changing the PHP version
resets the extensions, so turn it on again after that, and on any new website.

There is no `npm` step on the server by design: `node_modules` would be tens of
thousands of inodes against a shared quota. Vite assets are built locally and
only `public/build` is uploaded.

## First deploy, as it was done

```sh
# 1. Clone (Hostinger's Git deploy does this; its composer step then fails)
#    into an empty public_html.

# 2. Dependencies, under PHP 8.4, with no scripts (there is no .env yet)
COMPOSER_MEMORY_LIMIT=-1 /opt/alt/php84/usr/bin/php /usr/local/bin/composer \
  install --no-dev --prefer-dist --no-scripts --optimize-autoloader --no-interaction

# 3. .env written by hand (see below), then:
P=/opt/alt/php84/usr/bin/php
$P artisan key:generate --force
$P artisan package:discover
$P artisan migrate --force
$P artisan db:seed --force
$P artisan filament:assets
$P artisan storage:link
$P artisan config:cache && $P artisan route:cache && $P artisan view:cache
```

Then the search index, which is not built by migrations:

```sh
for M in 'Finishing\Catalog\Models\Service' 'Finishing\Catalog\Models\Area' \
         'Finishing\Content\Models\Post' 'Finishing\Portfolio\Models\ShowcaseProject'; do
  $P artisan scout:import "$M"
done
```

## Assets

Built locally, never on the server:

```powershell
npm run build
tar -czf build.tar.gz -C public build
```

Upload `build.tar.gz` to the home folder, then on the server:

```sh
tar -xzf ~/build.tar.gz -C public && rm -f ~/build.tar.gz
```

## .env

Written by hand on the server and **not** in the repository. Drivers follow
`CLAUDE.md`: `database` for cache, session and queue; no Redis.

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://bubbly-lightgray-mallard-33.hostingersite.com
APP_LOCALE=ar
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=u522376395_blueprint
DB_USERNAME=u522376395_bpdemo
DB_PASSWORD=<on the server only>
SESSION_DRIVER=database
SESSION_LIFETIME=480
QUEUE_CONNECTION=database
CACHE_STORE=database
SCOUT_DRIVER=search_documents
MAIL_MAILER=log
```

`MAIL_MAILER=log` on purpose: a preview must not send real mail to anyone.

## Keeping crawlers out

The preview is a second copy of the same Arabic content, so it must never
compete with the real site. One switch decides: «السماح بالفهرسة» in the panel's
crawler settings (ADR 147), off on every new deployment and tied to the domain it
was turned on for. While it is off the application sends `X-Robots-Tag: noindex,
nofollow` and the same meta tag on everything it serves.

This is **not** done with `robots.txt: Disallow: /`, and that is deliberate. A
disallowed URL is never fetched, so the crawler never reads the `noindex` and
can still list the URL from a link elsewhere. Letting it fetch and read
`noindex` is what actually keeps the page out of the index.

The root `.htaccess` is not in the repository's root, so a deploy never touches it.
Its text is `docs/hosting/public_html.htaccess`. An older copy on the server also
carried an `X-Robots-Tag` line, which would have kept the site hidden after the switch
was turned on. Check that it is gone: `grep -i robots .htaccess` prints only a comment.

**At launch**, on the final domain and with `APP_URL` set to it: turn the switch on.

On this temporary domain Hostinger's CDN answers `/robots.txt` itself (`Disallow: /` for
Googlebot), so the application's own file is not what visitors get. Check it again on the
final domain.

The same `.htaccess` rewrites everything into `public/`, so the application
itself is not reachable, and forces HTTPS behind Hostinger's proxy.

## The queue

Cron `44v5LMZIAW`, every minute, per `CLAUDE.md`:

```
* * * * * /opt/alt/php84/usr/bin/php /home/u522376395/domains/bubbly-lightgray-mallard-33.hostingersite.com/public_html/artisan queue:work --stop-when-empty
```

## The scheduler

Cron `bEf7JWmO54`, every minute, added with phase 06. It sends site-visit
reminders and deletes files from quote forms nobody sent:

```
* * * * * /opt/alt/php84/usr/bin/php /home/u522376395/domains/bubbly-lightgray-mallard-33.hostingersite.com/public_html/artisan schedule:run
```

## Redeploying after new work lands

Back up the database first, into `~/site-backups/` and never under `public_html`.

```sh
P=/opt/alt/php84/usr/bin/php
cd ~/domains/bubbly-lightgray-mallard-33.hostingersite.com/public_html
git pull
COMPOSER_MEMORY_LIMIT=-1 $P /usr/local/bin/composer install --no-dev --prefer-dist \
  --no-scripts --optimize-autoloader --no-interaction
$P artisan config:clear   # migrate reads the cached config, and skips new settings without this
$P artisan migrate --force
$P artisan config:cache && $P artisan route:cache && $P artisan view:cache
```

Run it detached (`setsid nohup ... &`) and read its log in separate, short commands. The
remote shell stops a command after about 20 seconds and everything it started: on 2026-12-26
that cut a migration in half, and MySQL does not roll back created tables.

**Phase 13 only:** let the queue empty before pulling. It deletes the old email classes, and a
job still waiting for one of them would fail. Its migration also moves `reminder_opt_outs` into
`notification_preferences`. It adds three nightly or daily commands to the scheduler, which need
no cron of their own: `projects:send-report-digests` (19:00), `notifications:prune` (03:50) and
`pricing:build-index` (04:10, works once a month).

**Visit log (ADR 167):** ships switched off. Turn it on with the `visit-log` flag only after the
privacy page says that addresses and visited pages are kept for 90 days. `analytics:prune-visits`
(03:40) needs no cron of its own.

Rebuild and re-upload `public/build` whenever CSS or JS changed. `git pull`
leaves `.env` and `public/build` alone — both are ignored by the repository.

## What still needs a human

- **Company settings are empty.** The site shows "اسم الشركة" and the sticky
  Call / WhatsApp bar does not render, because the name, phone and WhatsApp
  number are blank in `/admin`. That is the correct behaviour — the brand rules
  forbid inventing a phone number — not a bug. Fill them in at `/admin`.
- **The catalogue was published to make the preview useful.** The seeders
  create 15 services, 5 categories and 25 areas as drafts, because publishing
  is an admin action (ADR 33). For the preview they were published through
  `PublishService` and `PublishArea`; the categories have no Action and were
  published by status.
- **There is no portfolio or blog content.** No projects, articles or
  testimonials were created: inventing them would be the fabricated content the
  brand rules forbid. Those pages render their empty states until an editor adds
  real work.
- **About, privacy and terms are drafts**, so they answer 404. Privacy and terms
  have `[gaps]` only the company can fill, and need a lawyer.
- **Nightly backups are on** since 2026-12-24, on this same server only. Keep a
  copy of `BACKUP_KEY` off the server, and add a bucket before launch.

## Deploys

| Date | Commit | Backup taken first |
| --- | --- | --- |
| 2026-12-24 | `1b6c33d` (phase 06) | `~/site-backups/blueprint-before-phase-06-20261224/` |
| 2026-12-24 | `0254dcc` (price screens fix) | `~/site-backups/blueprint-before-0254dcc-20261224/` |
| 2026-12-24 | `cba3312` (phase 07, pricing still hidden) | `~/site-backups/blueprint-before-phase-07-20261224/` |
| 2026-12-24 | `8aafbef` (cost auditor, still hidden) | `~/site-backups/blueprint-before-8aafbef-20261224/` |
| 2026-12-24 | `96d93e3` (phase 08 code; nightly backups on, two-step sign-in not compulsory) | `~/site-backups/blueprint-before-phase-08-20261224/` |
| 2026-12-24 | `3a152b7` (phase 09, quotations still off) | `~/site-backups/blueprint-before-phase-09-20261224/` |
| 2026-12-24 | `4852fd4` (phase 10, client portal and field app still off) | `~/site-backups/blueprint-before-phase-10-20261224/` |
| 2026-12-26 | `3e47346` (customer email correction, new-message emails; field app open since 2026-12-24, portal still off) | `~/site-backups/blueprint-before-3e47346-20261226/` |
| 2026-12-26 | `b1d1820` (phase 11, payments still closed to customers) | `~/site-backups/blueprint-before-phase-11-20261226/` |
| 2026-12-26 | `6f29d9e` (phase 12, aftercare and review requests still off) | `~/site-backups/blueprint-before-phase-12-20261226/` |
| 2026-12-26 | `ebd6b69` (pre-launch fixes, indexing switch closed) | `~/site-backups/blueprint-before-prelaunch-20261226/` |
| 2026-12-26 | `f978c21` (phase 13, new customer messages and price index still off) | `~/site-backups/blueprint-before-phase-13-20261226/` |
| 2026-12-26 | `6bb7fc4` (a request keeps every service it asked for) | `~/site-backups/blueprint-before-6bb7fc4-20261226/` |
| 2026-12-26 | `8ed99a1` (forms refuse an incomplete email) | `~/site-backups/blueprint-before-8ed99a1-20261226/` |
| 2026-12-28 | `0ae2a75` (edits to published services, articles and projects save; homepage search title; root `.htaccess` replaced, noindex now only from the application) | `~/site-backups/blueprint-before-0ae2a75-20261228/` |
| 2026-12-28 | `10d3115` (quote, FAQ and contact wording edited from the panel; `SESSION_LIFETIME=480` in the server `.env`) | `~/site-backups/blueprint-before-prelaunch-20261228/` |
| 2026-12-28 | `b7ca603` (an email to the staff for each new lead; no mail leaves while `MAIL_MAILER=log`) | `~/site-backups/blueprint-before-b7ca603-20261228/` |
| 2026-12-28 | `e710a99` (images on the public disk with a description, homepage hero images; the migration moved the 18 images already uploaded) | `~/site-backups/blueprint-before-e710a99-20261228/` |
| 2026-12-29 | `6009dd7` (the area photograph on a phone; new `app-CWM0Ol_C.css`) | `~/site-backups/blueprint-before-6009dd7-20261229/` |
| 2026-12-29 | `5f493b9` (homepage lines and about images in the panel, a service's small image; no new assets) | `~/site-backups/blueprint-before-5f493b9-20261229/` |
| 2026-12-29 | `f15b34f` (area introduction in its own section, all steps on area pages, what seven service quotes include; two content migrations, no new assets) | `~/site-backups/blueprint-before-quote-wording-20261229/` |
| 2026-12-29 | `055e76f` (one company id in the schema, links from three whole-unit services and to the cost auditor, international call links; one content migration, no new assets) | `~/site-backups/blueprint-before-service-links-20261229/` |
| 2026-12-30 | `1c4cc87` (seven layout fixes from the design review; new `app-Ch471REn.css`) | `~/site-backups/blueprint-before-design-fixes-20261230/` |
| 2026-12-30 | `a40fea3` (visits and contact clicks, panel times in Cairo; new `app-spbZxpQF.js`; one migration; privacy text updated by the owner's approval, then `visit-log` switched on) | `~/site-backups/blueprint-before-visits-20261230/` |
| 2026-12-30 | `2eb58bc` (untranslated English pages closed to search, the work named in area titles; new `app-DxHw0NiI.css`; no migration) | `~/site-backups/blueprint-before-area-titles-20261230/` |
| 2026-12-31 | `3024746` (no enlarged photos, image sizes per frame, landscape share crop; one migration, no new assets), then 30 illustrative photos on the homepage, 10 services and 7 areas, and English descriptions for the rest | `~/site-backups/blueprint-before-photos-20261231/` |
| 2026-12-31 | `51d0022` (image slots for the services index and the stages of the work; no migration, no new assets), then photographs already on the site in those 14 slots | `~/site-backups/blueprint-before-service-frames-20261231/` |
| 2027-01-01 | `b5687ec` (articles publish from the status or in one click, and take a typed byline; one migration, no new assets) | `~/site-backups/blueprint-before-post-publishing-20270101/` |
| 2027-01-01 | `1d15fff` (links inside an article open in the language being read; no migration, no new assets), after the first article, its English text and the English category names were published | `~/site-backups/blueprint-before-article-links-20270101/` |
| 2027-01-01 | `88cf9d0` (arrows on forward links point forward in both languages; no migration, no new assets), after the finishing stages article was published in Arabic and English | `~/site-backups/blueprint-before-arrows-20270101/` |
| 2027-01-02 | `6ea585b` (the quote form names the kinds of unit in the language of the page; no migration, no new assets), after three more articles were published in Arabic and English and the company phone number was changed | `~/site-backups/blueprint-before-quote-labels-20270102/` |

## The app that was here before

`bubbly-lightgray-mallard-33` previously served an unrelated Laravel 12
workspace application. It was archived whole before anything was deleted:

```
~/site-backups/bubbly-lightgray-mallard-33-20261221.tar.gz
```

11 MB, 15,273 files, `gzip -t` verified, including its SQLite database and its
`.env`. It sits outside `~/domains/`, so no website operation touches it. It is
**not** a copy held anywhere else: download it from hPanel's File Manager if it
should survive the account.
