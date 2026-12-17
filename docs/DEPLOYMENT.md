# Deploying CropAdvisory on Vercel (via GitHub)

> Status: **planned** — implemented in Phases 5 & 6 of
> `docs/superpowers/plans/2026-12-18-cropadvisory-redesign-and-deploy.md` (Tasks 18–24).
> Until those tasks land, this file is the runbook/target, not a record of a live deployment.

## How it works

- Vercel does not run PHP natively; the app uses the community **`vercel-php`** runtime
  (https://github.com/vercel-community/php) to run the top-level `*.php` pages as serverless
  PHP functions. Static files (`app.css`, `app.js`, `sw.js`, `assets/**`) are served directly.
- **Database: Supabase (PostgreSQL).** The Supabase project is already connected to the
  `royekmazino/cropadvisory` GitHub repo. PostgreSQL schema + seeds live in `supabase/migrations/`
  (Task 21) and are applied through the connected Supabase project / SQL editor / Supabase CLI.
  The current local MySQL database (`cropadvisory_db`) is the one-time source for
  `scripts/migrate_mysql_to_supabase.php` (Task 23); it stays as a local dev fallback only.
- The Python preview (`app.py`) is **not** deployed; it is a local dev/demo server only.
- Deployment is wired through Vercel's **GitHub integration** on
  `royekmazino/cropadvisory`: every push to `main` deploys production, PRs get preview URLs.

## Serverless constraints (handled in Phase 5)

| Constraint | Handling |
|---|---|
| No writable/persistent filesystem | Diagnosis photos stored in MySQL table `diagnosis_photos` and served by `photo.php?id=<diagnosis_id>` (owner/staff check). Local `uploads/` writes only when not on Vercel. |
| PHP file sessions are per-instance | `DB_SESSIONS=1` registers `DbSessionHandler` over table `php_sessions` (required in production). |
| No git-ignored `includes/config.php` on Vercel | `includes/config.example.php` reads env vars `DB_DRIVER`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SSLMODE` with local XAMPP defaults. |
| PHP on Vercel needs `pdo_pgsql` for Supabase | Verified in Task 22; runtime/extension config adjusted there if the chosen PHP runtime lacks it. |
| Supabase pooler + prepared statements | `pgsql` DSN uses `ATTR_EMULATE_PREPARES => true` so transaction pooler (port 6543) works; session pooler/direct (5432) also supported. |
| Server timezone is UTC | `date_default_timezone_set('Asia/Manila')` + `SET TIME ZONE 'Asia/Manila'` on Postgres connections. |
| HTTPS only | Session cookie gets `Secure` when the request is HTTPS (already `HttpOnly` + `SameSite=Lax`). |
| Supabase TLS | `DB_SSLMODE=require` on the pgsql DSN. |
| MySQL-only SQL / semantics | Portable queries (Task 22): `LOWER(...) LIKE LOWER(?)` search, `RETURNING id` where `lastInsertId()` is unreliable, `is_read` stays `SMALLINT` 0/1. |

## One-time setup checklist

1. **Database — Supabase PostgreSQL (repo already connected)**
   - Apply `supabase/migrations/20261218000001_cropadvisory_schema.sql` (PostgreSQL tables incl.
     `php_sessions`, `diagnosis_photos`, seeds) to the Supabase project via SQL editor or Supabase CLI.
   - Get connection details from Supabase → Project Settings → Database: pooler host
     (`aws-0-<region>.pooler.supabase.com`), port `6543` (transaction pooler) or `5432` (session),
     database `postgres`, user `postgres.<project-ref>`, password.
   - Copy the existing local MySQL data once (Task 23):
     `php scripts/migrate_mysql_to_supabase.php --with-files` with Supabase env vars set; re-run to
     confirm idempotency (counts match, second run adds 0 rows).
2. **Vercel project**
   - Dashboard → Add New → Project → Import `royekmazino/cropadvisory`.
   - Framework preset: Other; root directory: default; production branch: `main`; region: `sin1` (set in `vercel.json`).
   - Environment variables (Production + Preview):

     | Name | Value | Required |
     |---|---|---|
     | `DB_DRIVER` | `pgsql` | yes |
     | `DB_HOST` | Supabase pooler host (`aws-0-<region>.pooler.supabase.com`) | yes |
     | `DB_PORT` | `6543` (transaction pooler) or `5432` (session pooler) | yes |
     | `DB_NAME` | `postgres` | yes |
     | `DB_USER` | `postgres.<project-ref>` | yes |
     | `DB_PASS` | Supabase database password | yes |
     | `DB_SSLMODE` | `require` | yes |
     | `DB_SESSIONS` | `1` | yes in production |

3. **Build config committed in repo**
   - `vercel.json`: `vercel-php` runtime for `*.php` (pin the latest verified version; check the
     vercel-community/php README for the current `functions`/`routes` syntax at implementation time),
     static passthrough for `app.css`, `app.js`, `sw.js`, `assets/**`, region `sin1`.
   - `.vercelignore`: exclude `tests/`, `docs/`, `*.md`, `*.sql`, `*.py`, `start-local.bat`,
     `.github/`, `includes/config.php`, `uploads/*.jpg`, `data/Crop_recommendation.csv`.

## Verify after deploy

Run the HTTP checks against the deployment URL:

```powershell
$env:BASE_URL = 'https://<project>.vercel.app'
python tests/http_check.py
```

Manual checklist:
- [ ] Landing loads; "See How It Works" scrolls to the public section.
- [ ] Register → logout → login; session persists across several requests and a few minutes.
- [ ] Submit advisory → redirected to `app.php?record=<id>#results`; 8-crop ranking visible;
      refreshing does not add another record or notification.
- [ ] Another account cannot open the first account's `detail.php?id=` or `app.php?record=`.
- [ ] Diagnosis photo upload works; image displays via `photo.php?id=`; other account gets 404.
- [ ] Records table, detail update, CSV export, language switch keeping query strings.
- [ ] No PHP error text shown; devtools shows session cookie with `Secure; HttpOnly; SameSite=Lax`.
- [ ] `includes/config.php` is not reachable over HTTP and not in the deployment files.

## Rollback / troubleshooting

- **Rollback:** Vercel dashboard → Project → Deployments → choose previous deployment → Promote to Production.
- **PHP function errors:** Vercel → Deployment → Functions logs; check `vercel-php` version and
  that every PHP route is matched by the runtime config.
- **Login loops / session not sticking:** confirm `DB_DRIVER=pgsql`, `DB_SESSIONS=1`, `php_sessions`
  exists in Supabase and the connection works.
- **DB connection failure:** pages degrade gracefully (db_pdo() returns null, generic notice);
  re-check Supabase env vars, `DB_SSLMODE=require`, pooler host/port, and that `pdo_pgsql` is loaded
  in the PHP runtime.
- **Duplicate/sequence errors after migration:** re-run the sequence reset in
  `scripts/migrate_mysql_to_supabase.php` (Task 23).
- **Photo upload fails:** confirm `diagnosis_photos` exists and `photo.php` is deployed.

## Production URL

_To be filled in by Task 20._
