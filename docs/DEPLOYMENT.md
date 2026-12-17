# Deploying CropAdvisory on Vercel (via GitHub)

> Status: **planned** — implemented in Phase 5 of
> `docs/superpowers/plans/2026-12-18-cropadvisory-redesign-and-deploy.md` (Tasks 18–20).
> Until those tasks land, this file is the runbook/target, not a record of a live deployment.

## How it works

- Vercel does not run PHP natively; the app uses the community **`vercel-php`** runtime
  (https://github.com/vercel-community/php) to run the top-level `*.php` pages as serverless
  PHP functions. Static files (`app.css`, `app.js`, `sw.js`, `assets/**`) are served directly.
- Vercel has no built-in MySQL; the app uses a hosted MySQL/MariaDB-compatible database
  (for example TiDB Cloud Serverless or Aiven MySQL — pick whichever free tier is current).
- The Python preview (`app.py`) is **not** deployed; it is a local dev/demo server only.
- Deployment is wired through Vercel's **GitHub integration** on
  `royekmazino/cropadvisory`: every push to `main` deploys production, PRs get preview URLs.

## Serverless constraints (handled in Phase 5)

| Constraint | Handling |
|---|---|
| No writable/persistent filesystem | Diagnosis photos stored in MySQL table `diagnosis_photos` and served by `photo.php?id=<diagnosis_id>` (owner/staff check). Local `uploads/` writes only when not on Vercel. |
| PHP file sessions are per-instance | `DB_SESSIONS=1` registers `DbSessionHandler` over table `php_sessions` (required in production). |
| No git-ignored `includes/config.php` on Vercel | `includes/config.example.php` reads env vars `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` with local XAMPP defaults. |
| Server timezone is UTC | `date_default_timezone_set('Asia/Manila')` in `includes/helpers.php`. |
| HTTPS only | Session cookie gets `Secure` when the request is HTTPS (already `HttpOnly` + `SameSite=Lax`). |
| TLS-only hosted DB (some providers) | Follow provider docs (CA bundle / PDO SSL attribute) and document the exact settings here once chosen. |

## One-time setup checklist

1. **Database**
   - Create a hosted MySQL/MariaDB database and user.
   - Import `database.sql` (fresh install: full schema + seeds including `php_sessions` and
     `diagnosis_photos` once Phase 5 lands) and optionally `data/kaggle_profiles.sql`.
   - For an older existing database, run `database_deploy.sql` once (idempotent `CREATE TABLE IF NOT EXISTS`).
   - Confirm remote connections work from Vercel (allow Vercel / `0.0.0.0/0` as provider requires; TLS as needed).
2. **Vercel project**
   - Dashboard → Add New → Project → Import `royekmazino/cropadvisory`.
   - Framework preset: Other; root directory: default; production branch: `main`; region: `sin1` (set in `vercel.json`).
   - Environment variables (Production + Preview):

     | Name | Value | Required |
     |---|---|---|
     | `DB_HOST` | hosted DB hostname | yes |
     | `DB_PORT` | e.g. `3306` or `4000` | yes |
     | `DB_NAME` | database name | yes |
     | `DB_USER` | database user | yes |
     | `DB_PASS` | database password | yes |
     | `DB_SESSIONS` | `1` | yes in production |
     | `DB_SSL` | `1` if provider requires TLS | provider-dependent |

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
- **Login loops / session not sticking:** confirm `DB_SESSIONS=1`, `php_sessions` exists and is
  writable by the DB user, and the DB host allows connections from Vercel.
- **DB connection failure:** pages degrade gracefully (db_pdo() returns null, generic notice);
  re-check env vars and provider TLS requirements.
- **Photo upload fails:** confirm `diagnosis_photos` exists and `photo.php` is deployed.

## Production URL

_To be filled in by Task 20._
