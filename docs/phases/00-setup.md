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

- [x] All required tools are installed and their versions are reported
- [x] Git repository initialised with a correct .gitignore
- [x] Arabic summary of the blueprint delivered, with open questions listed

## Notes — 2026-12-01

Phase 00 is complete. Phase 01 has **not** been started.

### Final environment

| Requirement | Installed | Verified by |
| --- | --- | --- |
| PHP 8.4 | **8.4.26** (ZTS, VC2022 x64) at `C:\Users\BTC\php84`, first on the machine PATH | `php -v` |
| Composer | 2.8.3 | `composer -V` |
| Node | 22.15.1 (npm 10.9.2) | `node -v` |
| Git | 2.55.0 | `git --version` |
| PostgreSQL | **17.12** at `E:\pg17`, data in `E:\pg17\data`, service `postgresql-x64-17` running | `psql --version`, port 5432 open |
| Redis | **Memurai Developer 4.1.2**, service running on 6379 | `PING` → `+PONG` |
| ext pdo_pgsql, pgsql | enabled | PDO reached the server; auth rejected a random password |
| ext intl, gd, bcmath, zip, mbstring, openssl, curl, fileinfo, sodium, exif, OPcache | enabled | `php -m` |

The database connectivity test deliberately used a random wrong password: PostgreSQL answered
`FATAL: password authentication failed for user "postgres"`, which proves the driver, the network
path and authentication all work. **The `postgres` password is known only to the project owner**
and was never shared with or typed by Claude; it goes into `DB_PASSWORD` in `.env` in phase 01.

### What had to change, and why

- **No Docker, no Herd.** C: had 0.28 GB free of 97 GB, so Docker Desktop could not even extract
  (`need 575 MiB, only 271 MiB available`) and WSL2 was not set up. PHP 8.4.26 already existed on
  the machine, so Herd was unnecessary. See ADR 16.
- **Herd's winget package failed its SHA256 check** because the manifest pins a hash against a
  rolling "latest" URL. The file's Authenticode signature was valid (`CN=Beyond Code GmbH`), but
  the automated integrity check failed and was **not** bypassed.
- `pdo_pgsql`, `pgsql` and `opcache` were enabled in `php.ini`; `extension_dir` was made absolute.
  Backup: `C:\Users\BTC\php84\php.ini.bak-before-claude-20261201`.
- `C:\Users\BTC\php84` was prepended to the **machine** PATH (ahead of `C:\xampp4\php`), keeping
  the `REG_EXPAND_SZ` type intact. Backup: `E:\machine-path-backup-20261201.txt`.
- Composer and npm caches moved to `E:\caches`; the 1.1 GB of orphaned caches on C: were deleted.
  C: free space went from 0.28 GB to ~2.5 GB.
- `php_redis.dll` is not bundled with PHP on Windows, so phase 01 installs **`predis/predis`**
  rather than the C extension.

### Carried into phase 01

1. `.env` needs `DB_CONNECTION=pgsql`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME=postgres` and a
   `DB_PASSWORD` the owner fills in. The application database itself has not been created yet.
2. Use `predis/predis` for Redis; do not assume the `redis` C extension.
3. `pgvector` is **not** installed (ADR 16). Nothing needs it before phase 14, but the production
   database must have it.
4. E: has roughly 8 GB free. `vendor/` and `node_modules/` live there, so watch the headroom.

## When you finish
1. No Laravel app exists yet, so there is nothing to run: `composer test`, `composer analyse` and `vendor/bin/pint` become mandatory from phase 01 onwards.
2. Tick the acceptance criteria above in this file (`- [x]`) and add a short "Notes" section with anything left open.
3. Add any architectural decision to `docs/decisions.md`.
4. Commit with the message given below, then stop and give me a summary. Do not start the next phase.

Commit message: `chore: initial starter kit`
