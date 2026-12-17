# CropAdvisory — Agent Handoff & Working Guide

Read this first. It lets any new session pick up the work without re-reading the whole project.

## Status snapshot

- **Repo:** https://github.com/royekmazino/cropadvisory (private, `main`, commit `eb802c1` baseline)
- **Active plan:** [`docs/superpowers/plans/2026-12-18-cropadvisory-redesign-and-deploy.md`](docs/superpowers/plans/2026-12-18-cropadvisory-redesign-and-deploy.md) — tick its checkboxes and update its Progress Log as you finish tasks.
- **Deployment runbook:** [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) (Vercel via GitHub + **Supabase PostgreSQL** — Phases 5 & 6).
- **Database:** Production = **Supabase PostgreSQL** (the Supabase project is already connected to the `cropadvisory` repo). Current local MySQL (`cropadvisory_db`) is the one-time migration source and local dev fallback. PostgreSQL schema lives in `supabase/migrations/` (Task 21); data copy script `scripts/migrate_mysql_to_supabase.php` (Task 23).
- **Current phase:** LIVE at https://cropadvisory-dun.vercel.app (Vercel + Supabase PostgreSQL, deployed 2026-12-18 from `main` @ `8467b8a`; GitHub push-to-deploy is live: project Git settings = `royekmazino/cropadvisory`, production branch `main`; verified with push `c11b67f` (auto Production deployment Ready, aliased to the production URL, Vercel commit status success). Every push to `main` auto-deploys; CLI fallback is `npx vercel deploy --prod`). Phases 0–1 (Tasks 1–6), the full "field companion" UI rebuild, and deploy tasks 18–24 are done. Supabase project `sqxjnatldixpcawjbsbr` (session pooler `aws-1-eu-west-1.pooler.supabase.com:5432`, `sslmode=require`; secrets only in Vercel env / shell env, never committed). Local MySQL stays as dev fallback; local PHP 8.3 has `pdo_pgsql`/`pgsql` enabled. Tests: `php tests/php_smoke.php`, `php tests/session_check.php`, `python tests/http_check.py` (set `BASE_URL` for production; set `DB_*` env vars when running helper subprocesses against Supabase). Next plan task: **Task 7** (`prepare_data.py` PHP output).
- **Landing page (2026-12-18):** fixed full-page background video (`.landing-bg`, `position:fixed`, persists behind every section while scrolling) rotating clips from `assets/video/hero-1..5.mp4` (1600×900 H.264, no audio, ~12 MB total) with poster JPGs and a fixed dark-green scrim; white sticky top bar (brand left, centered section links, language switch + auth pills right); centered Zilla Slab white headline + subtitle + pill CTAs; below-fold sections are minimalist and transparent over the video (no cards, no photos, thin white rules, centered headings, yellow plain icons, translucent crop pills, glass footer); accessible fixed pause/play button (`#hero-pause`); no `farmer-field.jpg` on landing anymore. Rotation + fallbacks live in `app.js` (`#hero-video`): crossfade on `ended`, pauses off-screen/hidden, skips failed clips, and falls back to the static poster under reduced-motion, low-data mode, Save-Data, or blocked autoplay. Raw 166 MB source clips in `video/` are git/vercel-ignored (source only; re-compress into `assets/video/` if clips change). How it works / Field tools / Crops sections kept, restyled transparent/minimal over the fixed video (old cards + split photo removed). Vercel `routes`: `^/$` and any `*.php` → `/api/index.php` function (so `/` renders and raw PHP source is never served), then `handle: filesystem` (static videos/CSS/fonts/images served by the CDN with Range support), then catch-all → `/api/index.php`. Asset cache version: `?v=13`.
- **Motion & cursor (2026-12-18):** cross-document View Transitions (`@view-transition`, 180–240ms fade + 8px rise; `@supports not (view-transition-name)` page-enter fallback) for page-to-page navigation; hover polish on interactive elements only (buttons shadow, sidebar icon 2px shift, brand mark -4° tilt, labels shift green on focus-within, summary hover, table row tint transition); one-time landing section reveal (`[data-reveal]` on `.landing-inner` blocks, IntersectionObserver adds `.is-revealed`, stagger via nth-child; requires `.reveal-ready` on `<html>`). Landing-only desktop cursor (Option A): sprout-arrow cursor (`--cursor-sprout`: `assets/cursor.png` 32×32 fallback + `assets/cursor.svg`, hotspot 3 2, applied only on `body.landing` under `hover:hover` + `pointer:fine` + ≥1024px) and a single golden "pollen" follower dot (`.cursor-dot`, rAF lerp, expands to 36px ring over `a, button`, ring pulse on pointerdown, hides on pointerleave / low-data). JS guards: fine pointer, width ≥1024, reduced-motion, Save-Data, low-data → no follower/reveal; app pages keep the native cursor. `prefers-reduced-motion` disables view-transition animations, reveal, page-enter and the dot. Asset version `?v=13`; SW precaches cursor assets. Note: the app-wide leaf-trail variant was rejected on purpose (usability/perf/AI-slop).
- **Auth video background + nav speed (2026-12-18):** `login.php` and `register.php` now use `body.landing.auth-page` + shared `includes/hero_bg.php` (same fixed `.landing-bg` rotating video, scrim, poster fallback, fixed `#hero-pause`, also reused by `index.php`); white auth card floats over the video, auth header brand/links/footer are white-on-video, mobile header compacted; sprout cursor + pollen dot automatically apply on auth pages (body.landing guard); inputs keep native text caret. Navigation feedback/caching: `vercel.json` `routes` entries with `headers` + `continue: true` (top-level `headers` is ignored when `routes` is used — verified live) set `/app.css` + `/app.js` `public, max-age=31536000, immutable` (safe because URLs are `?v=`-versioned — always bump), `/assets/*` 30 days, `/sw.js` no-cache; PHP stays `no-store` and SW never caches navigations (private HTML must never be cached). `app.js` adds a 3px sunflower `.nav-progress` bar that appears only after a same-origin link click / POST submit waits >120ms (bubble-phase so JS-cancelled submits don't trigger; hash/same-page clicks skipped; auto-clears after 15s/`pageshow`/`pagehide`; no navigation interception). View-transition durations trimmed to 140/180ms. SW cache `cropadvisory-v3`. Asset version `?v=13`. Note: the real page latency (~1.7–2.1s TTFB measured from PH) is Vercel `sin1` ↔ Supabase `eu-west-1` distance; region move deferred by user.
- **City weather (2026-12-18):** `Use city weather` in Soil-test data fills temperature, humidity and rainfall from Open-Meteo (geocoding + forecast APIs, no key, free tier ~600 req/min/IP; client-side fetch, CORS `*`). Input `#k-city` accepts comma/province forms: candidates try the name before the first comma then progressively shorter word prefixes; geocoding pins `countryCode=PH`; if one exact name match (trailing "City" normalised) it fills straight away; if a lone `... City` entry exists among same-named places it wins; otherwise up to 4 clickable `.weather-pick` buttons (in `#weather-picks`) show name — region so ambiguous names (`Pilar`, `San Jose`) or fuzzy results (`Amlan` → `Amlang`) are never silently used. Rainfall = next 7-day forecast total (mm) — chosen because the Kaggle rainfall feature runs ~25–236 mm (median 95); an annual total (~1400 mm) would skew the 22-crop match. Note (`#weather-note`, `aria-live=polite`) names the matched place + values; Enter in `#k-city` runs the fetch instead of submitting. No server/DB changes; `#k-city` stays. `?v=10`, SW cache v4. Verified: Node logic test 27/27 + live Open-Meteo fetch in headless Edge (Lucena, Quezon → Lucena City, Calabarzon: 25.1°C, 92%, 15.2 mm).
- **Advisory form simplified (2026-12-18):** removed the optional `Farm location` `<details>` panel (province/city/barangay inputs) from `app.php` — nothing in scoring/advisory uses it and the weather button has its own `#k-city` textbox. Saved `advisory_records.province/city/barangay` now fall back to the user's profile location (Settings) via `app.php` `$_POST ?? $location`; blank if the profile has none. Per-farm and profile location fields stay on `farms.php` / `settings.php`; records city filter, detail, export and admin by-city still work off profile/legacy values. `app.js` farm-preset no longer sets province/city/barangay. `?v=11`, SW cache v5.
- **Feature trim + Crop Field Guide (2026-12-18):** removed Market prices (`prices.php`) and Consultation (`consult.php`) pages and every UI entry: sidebar `includes/nav.php`, landing Field tools in `index.php` (now 3 tools: Planting calendar, Crop field guide, Growth tracker, Diagnose a leaf), `admin.php` pending-consultation stat card + inbox button, `diagnose.php` links/notices that pointed to Consultation, unused `nav_prices`/`nav_consult` lang keys, dead `.price-grid` CSS. DB tables `market_prices` and `consultations` were left untouched (no destructive migration; no UI). `library.php` rewritten from two data tables into a field guide: `.guide-grid` of 8 core-crop cards (name + scientific name, harvest badge, season/pH/temperature/spacing `.kv`, water line, `<details>` pests/diseases/tips) and a `.guide-mini-grid` of 22 dataset-crop cards with plain-language `.chip`s (Hot/Warm/Cool, Very humid/Humid/Dry air, Acidic/Slightly acidic/Neutral-to-alkaline, High/Moderate/Low rain + rounded means). No table, no filter box. `?v=12`, SW cache v6.
- **Soil-test tool split out (2026-12-18):** the 7 soil-test inputs + city weather auto-fill + Fill sample values + 22-crop match moved from `app.php` into a standalone Field-tool page `soiltest.php` (sidebar `nav_soil`: EN Soil Test / TL Pagsusuri ng Lupa / CEB Pagsulay sa Yuta). Same element IDs (`k-city`, `weather-btn`, `weather-note`, `weather-picks`, `presets-btn`, `k-Nitrogen`…`k-rainfall`) so the weather JS/presets work unchanged; presets fall back to loamy (no `#soil` select on this page). POST recomputes on the same page via `validate_kaggle_input()` / `kaggle_rank_crops()` (no DB writes, no PRG); errors render `.error` + `.field-error`; result = top-pick + 22 `.bar-row`s, else `.empty-result`. `app.php` dropped all Kaggle/soil-test code, the Soil-test `<details>`, the `$_SESSION['kaggle_by_record']` save/restore and the top card; results column is now advisory-card or empty-state only, with a `Soil-test match` link in result actions. Landing copy/tools and `library.php` heading updated (`Soil test match` is now Field tool #2 → 5 tools). `?v=13`, SW cache v7.
- **Data cleanup + repo public (2026-12-18):** practice data wiped from BOTH Supabase and local MySQL: transactional tables `advisory_records`, `farms`, `growth_logs`, `notifications`, `diagnoses`, `diagnosis_photos`, `php_sessions` truncated/RESTART IDENTITY; `consultations` and `market_prices` DROPPED in both DBs and removed from `supabase/migrations/20261218000001_cropadvisory_schema.sql`, `database.sql`, `database_features.sql`, `scripts/migrate_mysql_to_supabase.php`; seeded `Sample Farmer` advisory also removed. Kept: `crops` (8), `kaggle_crop_profiles` (22), and the 4 accounts (demo, admin, tech, Royek_Mazino) with their password hashes. Pre-clean JSON dump of the local MySQL practice data is kept outside the repo at `C:\Users\maria\AppData\Local\Temp\opencode\db-backup-20261218\local-mysql.json` (old practice rows only; the Supabase dump script failed on BYTEA session blobs, so no Supabase backup exists - the wiped rows were practice data that was meant to go). Temp helper scripts that held the DB password (`set_vercel_env.ps1`, `docs_live.py`, pulled `.env.vercel.local`) were deleted. GitHub repo `royekmazino/cropadvisory` made public so the link opens on any laptop. README refreshed (live URL primary; XAMPP/local clone optional; config.php optional with XAMPP defaults; Soil Test page/weather/presets wording). Note: `vercel env pull` writes `[SENSITIVE]` placeholders for DB_* secrets, so DB work needs creds from elsewhere (a temp helper still held the password; it was deleted after use).
- **Staff side removed (2026-12-18):** deleted `admin.php`, the role-gated Office/Admin sidebar block (`includes/nav.php` no longer computes `$isStaff`), `nav_admin` lang keys, and the staff branch in `photo.php` (diagnosis photos are owner-only now). Deleted the `admin` and `tech` users from Supabase and local MySQL (their cascade removed 2 test diagnoses + photos on Supabase); `users` now holds only farmers (`demo`, `Royek_Mazino`). `tests/http_check.py` now creates a temporary random farmer for the cross-user 404 test instead of logging in as `tech`; docs cleaned. `users.role` column kept (defaults to farmer, all rows 'farmer').
- **Remaining UI debt:** compress hero images (Task 14), CSS `@import` for fonts still at top of `app.css` (Task 14), tracker/diagnose POST flows still show some notices as green (Task 8), `app.py`/`demo.html` preview not updated to the new CSS, pagination on records (optional).

## What this project is

A PHP 8 + MySQL web app helping Filipino small-scale farmers pick a crop and get stage-specific advisories.
- Core advisory: 8 crops (`includes/crops.php` `crop_catalog()`), suitability score = `0.35·soil + 0.35·season + 0.30·water`, fertilizer = per-ha NPK × stage factor × area (`build_advisory()`).
- Second recommender: nearest-centroid over 22 Kaggle crops using soil-test inputs (`kaggle_rank_crops()`, data in `data/`, `includes/kaggle_profiles.php`).
- Python preview: `app.py` (stdlib only) serving `demo.html` + JSON APIs on port 5000; mirrors PHP logic. Local-only, not deployed.
- Accounts, farms, tracker, notifications, leaf diagnosis (GD photo analysis), calendar, crop field guide (`library.php`), CSV export. (Market prices, Consultation and the Admin/MAO page `admin.php` were removed on 2026-12-18 at the user's request; their DB tables `market_prices` / `consultations` still exist with seed/migrated data but have no UI.)

## File map

```
index.php               Public landing (hero + product preview, steps, tools, crops)
app.php                 Main advisory form + results (login required), two-pane workspace
login.php/register.php/logout.php   Auth (password_hash, sessions)
records.php/detail.php  Saved advisory CRUD (owner-scoped)
farms.php/tracker.php/notifications.php/diagnose.php (prices.php, consult.php removed)
calendar.php/library.php/settings.php/export.php
includes/
  helpers.php           h(), CSRF, session start, lang cookie + translations (lang.php)
  auth.php              current_user(), require_login(), login/logout_session(), safe_next()
  db.php                db_pdo() -> PDO or null (MySQL or PostgreSQL by DB_DRIVER/env; db_insert_id(), photo blob helpers)
  session_store.php     DbSessionHandler over php_sessions (DB_SESSIONS=1 on Vercel)
api/index.php           Vercel front controller/router for vercel-php (all routes → this function)
vercel.json / .vercelignore   Vercel runtime (vercel-php@0.9.0, region sin1) + upload excludes
supabase/migrations/    PostgreSQL schema + seeds (applied to Supabase)
scripts/migrate_mysql_to_supabase.php   Idempotent local MySQL → Supabase data copy
photo.php               Serves diagnosis photos from diagnosis_photos (owner/staff only)
  crops.php             Knowledge base, scoring, validation, build_advisory(), Kaggle ranking,
                        harvest date, create_notification()
  nav.php               Shared nav for logged-in pages
  kaggle_profiles.php   GENERATED by prepare_data.py — do not edit by hand
  config.php            local credentials (GIT-IGNORED)
  config.example.php    template
app.css / app.js / sw.js   Shared frontend (all pages)
demo.html / app.py         Python preview
database.sql               Full schema + seeds (fresh installs)
database_auth.sql / database_features.sql  Legacy incremental migrations (existing DBs only)
data/kaggle_profiles.sql   Optional Kaggle centroid table seed (PHP reads the PHP file, not SQL)
prepare_data.py            Cleans/validates Kaggle CSV, regenerates profiles
evaluation.py / evaluation_kaggle.py / ml_comparison.py  Evaluation scripts
tests/                     To be created in Task 1 (php_smoke.php, http_check.py)
docs/superpowers/plans/    Implementation plans (progress tracking)
```

## How to run / verify locally (this PC)

1. Start DB + PHP (or run `start-local.bat`):
   - `C:\Users\maria\mariadb-11.4.4-winx64\bin\mysqld.exe --defaults-file="C:\Users\maria\mariadb-data\my.ini" --console`
   - `php -S 127.0.0.1:8000 -t C:\Users\maria\Downloads\CROPADVISORY-master`
2. Local DB: `cropadvisory_db` on 127.0.0.1:3306, user `root`, empty password.
3. Accounts (local DB only, not seeded by SQL): `demo/demo1234` farmer (plus your personal account). All accounts are farmers — no admin/tech accounts or pages.
4. Checks:
   - `php -l <file>`; `php tests/php_smoke.php` (after Task 1)
   - `python tests/http_check.py` (after Task 4; `BASE_URL` env overrides `http://127.0.0.1:8000`)
   - `python evaluation.py` → Top-1 3/6, Top-3 6/6; `python evaluation_kaggle.py` → 86.6%
   - `python app.py` → Python preview at http://127.0.0.1:5000
5. Screenshots: Edge at `C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe`, headless flags; save to `C:\Users\maria\AppData\Local\Temp\opencode\` (never commit). Headless Edge min layout width is 492px CSS — for 390 CSS px use `--force-device-scale-factor=2 --window-size=780,<h>`.
6. `npx`/`npm` in PowerShell: use `npx.cmd` (execution policy blocks `.ps1` shims).

## Locked decisions & constraints

- No new runtime dependencies; no build step; keep vanilla CSS/JS and Python stdlib.
- Keep routes, form field names, DB tables/columns, scoring weights.
- Design system ("field companion", rebuilt from scratch after user rejected "field bulletin"): canvas `#F2F6F1`, surface `#FFFFFF`, ink `#17251D`, deep green `#0F5A38` / hover `#0B472C`, green tints `#E4EFE7` / `#F1F7F2`, sunflower accent `#FFC93C` (score seal, top bars, step badges) with `#E0A800` deep / `#FFF5D6` soft, line `#DCE5DA`, radii 14px cards / 10px inputs & buttons / 18–20px hero cards, soft 1px borders + low shadows. Fonts (self-hosted `assets/fonts/`): **Zilla Slab** (display/headings), **IBM Plex Sans** variable (body/UI), **IBM Plex Mono** (inline code only). Logged-in pages use a white left sidebar shell (`includes/nav.php`, off-canvas drawer + top bar under 1020px) with group labels Advisory / Field tools / Account / Office; landing and auth are full-width pages with `.brand` (green rounded square + yellow sprout). CSS/JS cache-busted with `?v=4`; bump the version in all pages and `sw.js` on any CSS/JS change.
- `app.php` is being replaced wholesale: task-first two-pane workspace, 8-crop ranking shown, PRG (`app.php?record=ID`), error summary + inline errors, no vanity stats/marketing sections on the working page.
- Security invariants: `h()` all output, CSRF on all POSTs, prepared statements, owner-scoped queries (`user_id`), never commit `includes/config.php`, never commit Supabase/DB credentials or keys.
- Deployment target: **Vercel via GitHub integration** + **Supabase PostgreSQL** (see plan Phases 5 & 6 and `docs/DEPLOYMENT.md`). Serverless constraints: read-only FS (photos → DB + `photo.php`), sessions → DB (`php_sessions`, `DB_SESSIONS=1`), DB config via env vars (`DB_DRIVER=pgsql`, `DB_HOST`, `DB_PORT`, `DB_NAME=postgres`, `DB_USER`, `DB_PASS`, `DB_SSLMODE=require`). Queries must stay portable between local MySQL and Supabase PostgreSQL (`LOWER(...) LIKE LOWER(?)`, no MySQL-only syntax).

## Known defects the plan fixes (summary; details in plan)

- Missing 8-crop ranking output; `app.php` reload-on-submit + duplicate notifications; global stats count; saved score taken from Kaggle when soil-test present.
- Language switch drops query strings; `<html lang>` hardcoded; error notices shown as success; raw enums like `low_yield`; diagnose history missing after POST; consult reply doesn't notify.
- `prepare_data.py` writes PHP profile means as a numeric list (breaks PHP ranker if re-run).
- Accessibility gaps (no aria labels, icon-only buttons, click-only crop cards, no skip link/focus styles, tiny touch targets).
- Motion/perf: scroll reveal, 280ms link delay, CSS `@import` fonts, heavy images without dimensions.
- `sw.js` caches authenticated PHP HTML; `uploads/.htaccess` invalid directive; CSV injection; LIKE wildcard; regex-only dates; `app.py` missing `sw.js` route + API validation.

## Working rules for every session

1. Read this file + the plan; find the first unchecked task in the Progress Log.
2. Work task-by-task on branch `feat/app-redesign` (docs/plan updates may commit on `main`).
3. Follow TDD where the plan defines tests: write failing assertion → implement → run test → commit.
4. After each task: tick boxes, update the plan's Progress Log, update the Status snapshot here if the phase/next task changed, commit and push.
5. Run `php -l` + `php tests/php_smoke.php` before claiming a task done; run the plan's Verification Matrix before claiming a phase done.
6. Never commit secrets, `includes/config.php`, screenshots, or `.taste-skill/` artifacts.
