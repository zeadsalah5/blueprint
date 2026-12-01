# Phase 00 — Project setup

> **تجهيز المشروع** — أول جلسة: Claude Code يتأكد من البيئة ويجهز الـ Git قبل أي كود.

**Before you start:** read `CLAUDE.md`, `docs/blueprint.md` and `docs/design/README.md`. Work in plan mode first: show me the plan and wait for my approval before writing code.

**Requires:** the starter kit unzipped in an empty project folder.

**References:** `CLAUDE.md`, `docs/blueprint.md` section 3.

## Task

1. Check the local environment and report versions: PHP (need 8.4, minimum 8.3), Composer, Node 22+, PostgreSQL 17, Redis, and whether the PHP extensions pdo_pgsql, redis, intl, gd/imagick, bcmath, zip are enabled. If something is missing, tell me exactly how to install it on my OS and stop.
2. `git init`, add a `.gitignore` suitable for Laravel (vendor, node_modules, .env, storage logs, public/build, public/hot, .idea, .vscode, .DS_Store).
3. Read every file in `docs/` and summarise back to me, in Arabic, in 10 bullet points: the product, the stack, the module list, and the 15 phases. Point out anything that looks contradictory or unclear.
4. Commit the starter kit as the first commit.

## Acceptance criteria

- [ ] All required tools are installed and their versions are reported — **blocked, see Notes**
- [x] Git repository initialised with a correct .gitignore
- [x] Arabic summary of the blueprint delivered, with open questions listed

## Notes — 2026-12-01

**Phase 00 is NOT complete.** The environment survey is done and reported, but the tools are not
installed, so criterion 1 is open and phase 01 must not start.

### Environment survey

| Requirement | Found | Status |
| --- | --- | --- |
| PHP 8.4 | 8.4.26 at `C:\Users\BTC\php84` (ZTS, VC2022 x64) — **not** on PATH | Present, needs wiring |
| PHP on PATH | 8.2.4 from `C:\xampp4\php` | Too old; PATH order must change |
| Composer | 2.8.3 | OK |
| Node | 22.15.1 (npm 10.9.2) | OK |
| Git | 2.55.0 | OK |
| PostgreSQL 17 + pgvector | not installed | **Missing** |
| Redis | not installed | **Missing** |
| ext intl, gd, bcmath, zip, mbstring, openssl, curl, fileinfo, sodium, exif | enabled in 8.4.26 | OK |
| ext pdo_pgsql, pgsql | `php_pdo_pgsql.dll` and `php_pgsql.dll` ship in `php84/ext` but are commented out in `php.ini` | One-line fix each, no download |
| ext redis | `php_redis.dll` not present (PECL, not bundled) | Use `predis/predis` instead — no C extension needed |
| ext imagick | not present | Not required; medialibrary uses GD |

### Root blocker: disk space

| Drive | Total | Free | |
| --- | --- | --- | --- |
| C: | 97 GB | **0.28 GB (0.3%)** | critically full |
| D: | 0.6 GB | 0.01 GB | unusable |
| E: | 140.7 GB | 9.85 GB (7%) | project drive |

Both installs were attempted with winget and both failed:

- **Docker Desktop 4.101.0** — hash verified, installer ran, then: `not enough disk space to
  extract installer data: need 575 MiB, only 271 MiB available`. WSL2 is also not set up
  (`wsl --version` is unsupported on this build, so the inbox WSL is pre-2.0).
- **Herd 1.30.0** — winget aborted on a SHA256 mismatch. The manifest pins the hash of a rolling
  "latest" download URL (`herd.laravel.com/download/windows`) and Beyond Code shipped a newer
  build, so the pinned hash is stale. The downloaded file's Authenticode signature is valid and
  issued to `CN=Beyond Code GmbH` by DigiCert, so the file is genuine — but the automated
  integrity check still failed and was **not** bypassed. Herd is in any case no longer needed for
  PHP, since 8.4.26 is already on the machine.

Nothing was installed. The machine is unchanged apart from `git init` and the documentation edits.

### Open before phase 01

1. Free space on C: (at least ~10 GB for Docker Desktop + WSL2 images, or ~2 GB for the lighter
   native route). Largest consumers: `AppData\Local\Google` 11.2 GB, `AppData\Local\Temp` 1.4 GB,
   `AppData\Local\npm-cache` 0.9 GB.
2. Decide how PostgreSQL 17 and Redis run on this machine — ADR 4 assumed Docker Desktop, which
   does not currently fit on C:. See the open question in `docs/decisions.md`.
3. Point `COMPOSER_HOME`/cache and any build caches at E:, not C:.
4. Put `C:\Users\BTC\php84` ahead of `C:\xampp4\php` on PATH, and enable `pdo_pgsql`, `pgsql`
   and `opcache` in `C:\Users\BTC\php84\php.ini`.

## When you finish
1. No Laravel app exists yet, so there is nothing to run: `composer test`, `composer analyse` and `vendor/bin/pint` become mandatory from phase 01 onwards.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `chore: initial starter kit`
