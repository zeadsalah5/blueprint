# Runbook

What to type when something has to be done to the live site. The account, folder
and server names are in [deploy.md](deploy.md).

On the server, every command starts in the site's folder with PHP 8.4:

```sh
cd ~/domains/<domain>/public_html
P=/opt/alt/php84/usr/bin/php
```

## Deploy

1. CI is green for the commit you are deploying. Note its hash.
2. Back up: `$P artisan backup:run`
3. Build the assets on your own machine from that commit, not from a folder with
   other work in it, and upload `public/build` ([deploy.md](deploy.md)).
4. On the server:

```sh
git rev-parse HEAD > ~/last-good-commit      # for a rollback
$P artisan down --retry=30
git fetch origin main && git merge --ff-only <hash>
COMPOSER_MEMORY_LIMIT=-1 $P /usr/local/bin/composer install --no-dev --prefer-dist \
  --no-scripts --optimize-autoloader --no-interaction
$P artisan optimize:clear && $P artisan package:discover
$P artisan migrate --force
tar -xzf ~/build.tar.gz -C public
$P artisan filament:assets
$P artisan config:cache && $P artisan route:cache && $P artisan view:cache
$P artisan queue:restart
$P artisan up
```

5. Open the home page, `/quote`, `/admin` and `/up`.

There is a short maintenance page while this runs. Zero-downtime deploys need two
release folders and a symlink the host lets the web server follow; that has not
been tried here.

## Roll back

Code only, when the release had no migration or its migration only added things:

```sh
$P artisan down
git reset --hard "$(cat ~/last-good-commit)"
# composer install, the previous public/build, then the cache commands above
$P artisan up
```

If the release changed or removed data, restore the backup from step 2 as well.
Anything customers sent since then is lost, so export new leads first.

## Backups

`backup:run` runs at 02:30 Cairo once `BACKUP_KEY` is set. It keeps 14 days, then
the first copy of each month for 6 months. Uploaded files are stored once each.

- `BACKUP_KEY` opens every backup. **Keep a copy off the server.** If it is lost,
  so are the backups.
- `BACKUP_DISK=backups` keeps them on the same server. Set `BACKUP_DISK=s3` and
  the `AWS_*` values once there is a bucket. Cloudflare R2 works with
  `AWS_ENDPOINT` and `AWS_DEFAULT_REGION=auto`.
- `backup:list` shows what there is.
- "Call to undefined function sodium_…" means the `sodium` PHP extension is off for
  the website. Turn it on in hPanel, PHP Configuration, Extensions.

## Restore

Always into a spare database first. Create an empty one in hPanel that the same
user can reach, then:

```sh
$P artisan backup:restore latest --into=<spare_database>
```

Look at it. Then either point `DB_DATABASE` at it and run
`$P artisan config:cache`, or replace the live one:

```sh
$P artisan down
$P artisan backup:restore latest --into=<live> --over-live=<live>
$P artisan up
```

Uploaded files that are missing: `$P artisan backup:restore --files=storage/app`

### Restore tests

| Date | From | Into | Result |
| --- | --- | --- | --- |
| 2026-12-24 | Development database, MariaDB 10.4 | Empty database on a second server | 58 tables, 1,631 rows in 1.8 s. Every table's checksum matched |

Test again on the live server after launch, and every three months.

## Keys and passwords

| What | How |
| --- | --- |
| Database password | Change it in hPanel, then `DB_PASSWORD` in `.env`, then `config:cache` |
| `BACKUP_KEY` | `backup:key`, put it in `.env`, `config:cache`. Keep the old key as long as its backups |
| `APP_KEY` | Put the old one in `APP_PREVIOUS_KEYS`, then `key:generate --force`, `config:cache`. Everyone is signed out. Two-step sign-in secrets are encrypted with it, so without the old key all staff must set theirs up again |
| Mail, bucket, GTM | At the provider first, then `.env` or the panel |

## Staff

```sh
$P artisan staff:add mona@example.com "Mona Ahmed" sales_agent   # prints a password once
$P artisan staff:reset-2fa mona@example.com                      # lost phone and codes
```

Roles are in `app-modules/identity/src/Enums/StaffRole.php`. To stop someone
signing in, set `is_active` to false; do not delete them, since their work points
at them. `REQUIRE_STAFF_2FA=true` makes two-step sign-in compulsory. Tell staff
first.

## When something is wrong

- **`/up` fails:** the database, the cron, or the backup. The log says which.
  Point an outside uptime check at it.
- **The log:** `storage/logs/laravel.log`. `ALERT_EMAIL` gets one mail an hour
  for each kind of error. It needs a real mailer.
- **No mail is going out:** `$P artisan queue:failed`, then
  `$P artisan queue:retry all`. Check `MAIL_MAILER` is not `log`.
- **A page shows old content:** `$P artisan view:clear && $P artisan cache:clear`

## Production settings

`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`,
`SESSION_LIFETIME=480` (minutes: a long form left open for a while still saves),
`HEALTH_CHECK_JOBS=true`, and values for `BACKUP_KEY`, `ALERT_EMAIL` and the
mailer. Search engines are let in from the panel, not from here: see "Keeping
crawlers out" in `deploy.md`.
