# CropAdvisory Redesign, Hardening & Vercel Deployment — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking. After each task: tick its boxes here, update the Progress Log below, update `AGENTS.md` status, and commit.

**Goal:** Rebuild `app.php` as a task-first advisory workspace, fix the project's UI/accessibility/data-correctness/security defects, migrate the data from the current local MySQL to Supabase (PostgreSQL), then deploy the PHP app publicly on Vercel via GitHub.

**Architecture:** Keep PHP 8 + PDO, `app.py` stdlib preview, and vanilla CSS/JS. Add small shared helpers to `includes/helpers.php` (labels, flash messages, date check, field-level validation errors, CSV guard), a rewritten shared nav, a rewritten `app.php` using Post/Redirect/Get with `?record=ID`, and a simplified token-based stylesheet. Other pages adopt the same shell/design in Phase 3. Phase 5 makes the app serverless-compatible (env-based DB config, DB-backed sessions, DB-stored diagnosis photos) and deploys through Vercel's GitHub integration. Phase 6 moves the database from local MySQL to **Supabase PostgreSQL** (the `cropadvisory` repo is already connected to the Supabase project): portable PDO driver config, Supabase migrations, a data-copy script for current MySQL rows, and cut-over.

**Tech Stack:** PHP 8.3, MySQL/MariaDB (current local data source), Supabase PostgreSQL (production database), vanilla JS/CSS, Python 3 stdlib (tests + preview), Vercel (community `vercel-php` runtime) + GitHub integration.

**Spec:** this file + `AGENTS.md`. Audit findings are summarized in `AGENTS.md`; design direction is locked in Global Constraints.

---

## Progress Log

| Task | Status | Commit | Notes |
|---|---|---|---|
| 1. Test harness + repo hygiene | DONE | b7f1539 | `php tests/php_smoke.php` PASS 8/8 baseline |
| 2. Shared helpers | DONE | 7a6567e | smoke PASS 24/24 |
| 3. Nav shell + skip link + lang links | DONE | a11f244 | query-safe lang links verified over HTTP |
| 4. `app.php` controller (PRG) | DONE | 4f33340 | `python tests/http_check.py` 14/14 PASS |
| 5. `app.php` view + JS renderer | DONE | 6f5bc14 | Edge screenshots 1440/1024/768/390, empty/error/result |
| 6. Motion + CSS cleanup | DONE | 05be169 | reveal + page-exit removed; tokens in place |
| UI rebuild (ad-hoc, user request) | DONE | 2eaa033 | Rebuilt UI from scratch as "field companion": new `app.css`, self-hosted Zilla Slab + IBM Plex Sans/Mono, sidebar app shell, rewritten markup for landing/auth/app/records/detail/tracker/consult/diagnose/calendar/library/prices/farms/settings/notifications/admin; fixed `sw.js` (no HTML caching, v2 cache, `?v=4` assets) after stale-CSS bug; enum labels + fixed unstyled bar charts, nested cards, inline styles. Verified 1440/390 screenshots of all pages; smoke 24/24, http_check 14/14, page smoke 13/13. |
| Supabase/Vercel code prep (Tasks 18-23) | PARTIAL | d3dd9f9 | Env-driven config + `db_driver()`/`db_insert_id()`/photo blob helpers, `DbSessionHandler` (`DB_SESSIONS=1`; verified 14/14 over HTTP on port 8001), `php_sessions` + `diagnosis_photos` tables (+ `database_deploy.sql` applied locally), `photo.php`, diagnose photo-in-DB flow + history fix, extended `http_check.py` (photo upload/owner-only/404), `vercel.json` (vercel-php@0.9.0) + `.vercelignore`, `supabase/migrations/20261218000001_cropadvisory_schema.sql`, `scripts/migrate_mysql_to_supabase.php`. Local pdo_pgsql enabled in PHP 8.3. Pending: Vercel login, Supabase credentials + apply migration + data copy, env vars, production verify. |
| Deploy to Vercel + Supabase (Tasks 20-24) | DONE | 8467b8a | Live at https://cropadvisory-dun.vercel.app (Vercel `vercel-php@0.9.0`, `api/index.php` front controller, region sin1). Supabase project `sqxjnatldixpcawjbsbr` (session pooler `aws-1-eu-west-1.pooler.supabase.com:5432`, sslmode=require); schema migration applied (12 tables, seeds: 8 crops, 18 prices, 22 kaggle profiles); data copied from local MySQL (4 users, 10 advisory records + seeded sample, 1 farm, 34 notifications, 10 crops / 18 prices / 22 profiles, 0 photos) — second run added 0 rows; identity sequences advanced; mixed-case `mean_N/P/K` quoted. Vercel env vars set for Production + Preview (`DB_DRIVER=pgsql`, `DB_HOST`, `DB_PORT=5432`, `DB_NAME=postgres`, `DB_USER`, `DB_PASS` secret, `DB_SSLMODE=require`, `DB_SESSIONS=1`). Verified on live URL: `tests/http_check.py` 18/18 PASS (login, advisory PRG, ownership, diagnosis photo upload + `photo.php`, 404 for other farmer), root/CSS/favicon 200, `/includes/config.php` 404, session cookie `Secure; HttpOnly; SameSite=Lax`. GitHub push-to-deploy still pending Vercel GitHub App authorization (deployed via CLI). |
| Landing page video hero (ad-hoc, user request) | DONE | (see git) | Rebuilt landing hero to match reference layout: white topbar with centered links, full-viewport rotating video background from `video/` compressed into `assets/video/hero-1..5.mp4` (1600×900, CRF 28/30, audio stripped, 12.2 MB total) + 5 posters; scrim + centered white Zilla Slab headline + pill CTAs; accessible pause/play button; rotation/fallback logic in `app.js` (reduced-motion, low-data, Save-Data, autoplay-blocked, off-screen pause, clip error skip); removed old preview-card hero + photo band; `video/` excluded from git/Vercel; vercel.json static-via-filesystem routes; `?v=6`. Verified: local screenshots 1440 + true 390, JS logic test log (rotation hero-1→hero-2, pause/play, low-data), smoke 24/24, http_check 14/14. |
| Landing page redesign: full-page video + minimalist sections (follow-up) | DONE | (see git) | Moved video into fixed `.landing-bg` behind the whole landing (scrim too), so the video stays as background while scrolling; converted How it works / Field tools / Core crops to transparent minimalist sections over the video (removed white step cards, tool boxes and split photo; centered headings, thin white rules, yellow plain icons, translucent crop pills, glass footer, light-on-dark low-data button); pause button now fixed bottom-right; `?v=7`. Verified local screenshots 1440/390 + fixed-bg sections, prod deploy. |
| Motion polish + landing cursor (Option A) | DONE | (see git) | View Transitions for page navigation + fallback fade; hover polish on interactive elements only; one-time landing section reveal; landing-only sprout SVG/PNG cursor + single golden pollen follower dot (ring on interactive hover, pulse on click), guarded to fine-pointer desktop ≥1024px, motion allowed, Save-Data/low-data off; app keeps native cursor; reduced-motion kills all; `?v=8`, SW caches cursor assets. Verified local logic test (dot created, hover active, pulse, low-data hide; reveal-ready; sections revealed) + 1440/2200 reveal screenshot; smoke/http_check pass. |
| Auth video background + nav progress/caching | DONE | (see git) | `login.php`/`register.php` reuse the landing `.landing-bg` video via new `includes/hero_bg.php` (index also uses it) with white card over video, white auth header/footer, mobile header fix, sprout cursor on auth; `vercel.json` routes with headers+continue (top-level `headers` ignored with routes): app.css/app.js immutable 1y (versioned `?v=`), `/assets/*` 30d, `sw.js` no-cache; `.nav-progress` top bar after 120ms wait on same-origin links/POST (no interception, bubble-phase); VT trimmed 140/180ms; SW cache v3; `?v=9`. Verified login/register screenshots 1440/390, local smoke 24/24 + http_check pass, live headers/TTFB. Region move deferred. |
| City weather button fixed (Open-Meteo) | DONE | (see git) | `app.js` weather block rewritten: comma/province stripping + progressive shorter-name candidates, `countryCode=PH`, exact-name match (with "City" suffix normalised), lone `... City` preference, clickable pick-list for ambiguous/fuzzy names (never silently fills a wrong town), clear not-found/offline/HTTP errors, note names matched place + values (aria-live), Enter in city box runs fetch, button disabled while busy. Kept `#k-city` textbox + `#weather-btn`; rainfall = 7-day forecast total. `?v=10`, SW v4. Verified: Node logic test 27/27, real Open-Meteo fetch in headless Edge (Lucena, Quezon → Lucena City, 25.1°C, 92%, 15.2 mm), smoke 24/24, http_check pass. |
| Remove Farm location panel from advisory form | DONE | (see git) | Deleted optional Farm location `<details>` (province/city/barangay) from `app.php`; hint updated; `app.js` farm preset no longer sets those fields; records fall back to profile location (Settings) or blank; farms/settings/records/detail/export/admin untouched; `?v=11`, SW v5. Verified: no `name="province|city|barangay"` left in app.php, smoke 24/24, http_check pass (still posts the optional fields), live check. |
| Remove Market prices + Consultation; rewrite Crop Library as field guide | DONE | (see git) | Deleted `prices.php` + `consult.php`; removed nav/sidebar links (`includes/nav.php`), landing Field tools entries (`index.php`), admin pending-consultation stat + inbox button (`admin.php`), consultation links/notice text (`diagnose.php`), unused `nav_prices`/`nav_consult` lang keys, `.price-grid` CSS. DB tables kept (no destructive migration). `library.php` rewritten: `.guide-grid` of 8 core-crop cards (scientific name, harvest badge, season/pH/temperature/spacing, water line, `<details>` pests/diseases/tips) + `.guide-mini-grid` of 22 dataset-crop chip cards (plain-language temp/humidity/pH/rain words + rounded means); tables/filter removed. `?v=12`, SW v6. Verified: php -l, smoke 24/24, http_check pass, no dead links to removed pages, screenshots 1440/390, live check. |
| Split soil-test data into its own Soil test page | DONE | (see git) | New `soiltest.php` (login required, no DB writes): 7 soil-test inputs + `#k-city` + Use city weather + Fill sample values + note/picks, POST → top match + 22 `.bar-row`s or `.empty-result`; `.error`/`.field-error` on invalid input. `app.php` stripped of all soil-test/Kaggle code, panel, session `kaggle_by_record` and result-column card → only advisory card / empty state + a Soil-test match link. Nav/lang gains `nav_soil` (Soil Test / Pagsusuri ng Lupa / Pagsulay sa Yuta); landing Field tools now 5 (adds Soil test match) and step copy updated; library heading 'Also in the Soil test tool'. `tests/http_check.py` adds 4 soiltest checks (page, 22 bars, invalid humidity, no soil fields on app.php). `?v=13`, SW v7. |
| Clean practice data + drop removed-feature tables + make repo public | DONE | (see git) | Supabase and local MySQL: truncated `diagnosis_photos, diagnoses, growth_logs, notifications, advisory_records, farms, php_sessions` (RESTART IDENTITY), dropped `consultations` + `market_prices`; kept 8 crops, 22 kaggle profiles, 4 users (demo/admin/tech/Royek_Mazino). Removed those tables + Sample Farmer seed from the Supabase migration, `database.sql`, `database_features.sql`, migrate script. README refreshed. Pre-clean dumps in temp (not committed). GitHub repo set to public. Fresh-clone smoke passed. |
| Remove Admin page + admin/tech accounts | DONE | (see git) | Deleted `admin.php`, Office/Admin nav block + `$isStaff`, `nav_admin` lang keys, staff branch in `photo.php` (owner-only). Deleted `admin` + `tech` users from Supabase and local MySQL (Supabase cascade removed their 2 test diagnoses/photos). `tests/http_check.py` cross-user test now uses a temporary random farmer account. README/AGENTS updated. Verified: php -l, smoke 24/24, http_check 0 failed, live checks (admin.php 404, demo login OK, admin/tech login rejected). |
| 7. `prepare_data.py` PHP output | TODO | | |
| 8. Notices, enum labels, crop code | TODO | | |
| 9. Diagnose/consult/tracker | TODO | | |
| 10. Python preview fixes | TODO | | |
| 11. Landing/login/register | TODO | | |
| 12. Remaining pages UI/a11y | TODO | | |
| 13. Calendar/library/prices | TODO | | |
| 14. Assets & performance | TODO | | |
| 15. Hardening fixes | TODO | | |
| 16. Docs sync | TODO | | |
| 17. Local verification | TODO | | |
| 18. Vercel config + DB sessions | TODO | | |
| 19. Serverless-safe uploads | TODO | | |
| 20. Deploy via GitHub + verify | TODO | | |
| 21. Supabase schema + seeds (PostgreSQL) | TODO | | |
| 22. DB-portable PDO config + query fixes | TODO | | |
| 23. Migrate MySQL data → Supabase script | TODO | | |
| 24. Cut over Vercel env to Supabase + verify | TODO | | |

## Global Constraints

- No new runtime dependencies; Python stays stdlib-only; no build step; no CSS framework.
- Keep existing routes, form field names (`farmer_name, crop, stage, soil, season, water, problem, area_ha, farm_id, province, city, barangay, Nitrogen, phosphorus, potassium, temperature, humidity, ph, rainfall`), table/column names, and scoring weights (soil 0.35 / season 0.35 / water 0.30; stage NPK factors).
- Visual identity: "field companion" — canvas `#F2F6F1`, white surfaces, ink `#17251D`, deep green `#0F5A38`, sunflower accent `#FFC93C`, 1px `#DCE5DA` borders, radii 14/10/18–20, soft shadows, self-hosted Zilla Slab + IBM Plex Sans + IBM Plex Mono, sidebar app shell (see `AGENTS.md` for full tokens; supersedes earlier palettes).
- Every output escaped via `h()`; every POST verifies CSRF; all queries prepared. No `innerHTML` with unescaped server text in JS.
- All pages work at 390/768/1024/1440, keyboard-operable, visible focus, `prefers-reduced-motion` respected.
- `includes/config.php` is git-ignored and never committed. No secrets in any markdown or code.
- Production database is **Supabase PostgreSQL** (repo already connected to the Supabase project); the current local MySQL stays as the source for the one-time data migration and local fallback. All runtime SQL must work on both drivers until Phase 6 cut-over (no MySQL-only syntax in PHP pages; schema DDL lives per driver in `database.sql` for MySQL and `supabase/migrations/` for Supabase).
- No Supabase service keys or DB passwords in git; Vercel + local shell read them from env vars (`DB_DRIVER`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SSLMODE`, `DB_SESSIONS`).
- Commit after every task. Branch: `feat/app-redesign` off `main`; docs/plan commits may go to `main`.

## Review Focus

1. Forged/foreign `app.php?record=<id>` (other user's or non-numeric id) → "Record not found", no data leak.
2. DB unreachable (`db_pdo() === null`) on POST → advisory still renders on the same response, no redirect loop, no fatal.
3. Failed save after computing advisory → error shown, result still visible, no record counted as saved.
4. Refresh/double-submit after success → no duplicate advisory record or notification.
5. Long/special-char input (100-char name, `<script>`, 500-char notes, `low_yield`) → escaped, readable label, layout intact.
6. Serverless: session survives across separate Vercel function invocations; upload works without a writable `uploads/` directory.
7. PostgreSQL/Supabase: `notifications.is_read` stays `SMALLINT` 0/1 (not PG boolean, whose `'f'` string is truthy in PHP); `lastInsertId()` works or inserts use `RETURNING id`; `records.php` search is case-insensitive via `LOWER(...) LIKE LOWER(?)`; prepared-statement mode matches the Supabase pooler (emulated prepares on transaction pooler); re-running the migration script duplicates no rows; sequences are advanced past migrated IDs so later inserts don't collide.

## Local Environment (this PC)

- MariaDB 11.4 portable: `C:\Users\maria\mariadb-11.4.4-winx64\bin\mysqld.exe --defaults-file="C:\Users\maria\mariadb-data\my.ini" --console` (port 3306).
- PHP server: `php -S 127.0.0.1:8000 -t C:\Users\maria\Downloads\CROPADVISORY-master` (PHP 8.3, extensions `gd`, `mbstring`, `pdo_mysql` present).
- `start-local.bat` does both. Demo accounts in local DB: `demo/demo1234` (farmer), `tech/tech1234` (technician), `admin/admin1234` (admin).
- Local DB `cropadvisory_db` already imported (`database.sql` + `data/kaggle_profiles.sql`).
- Verification tools: `php -l`, `php tests/php_smoke.php`, `python evaluation.py`, `python evaluation_kaggle.py`, `python tests/http_check.py` (`BASE_URL` env, default `http://127.0.0.1:8000`), Edge headless at `C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe`. Headless Edge clamps window width to 492px CSS; emulate 390 CSS px with `--force-device-scale-factor=2 --window-size=780,x`.
- Screenshots go to `C:\Users\maria\AppData\Local\Temp\opencode\` — never commit them.

---

## Phase 0 — Safety net

### Task 1: Test harness + repo hygiene

**Files:**
- Create: `tests/php_smoke.php`, `.gitattributes`
- Modify: `.gitignore`
- Untrack (keep on disk): `uploads/77bb55b9cc4478dbb51b.jpg`, `uploads/fbcc992f5b195a1ef556.jpg`

**Interfaces:** none.

- [x] Write `tests/php_smoke.php` (CLI): require `includes/crops.php`; assert `rank_crops('clay','wet','high')[0]['code'] === 'rice'` and score `100.0`; `build_advisory(['crop'=>'rice','stage'=>'vegetative','soil'=>'clay','season'=>'wet','water'=>'high','problem'=>'none','area_ha'=>1.0])['fertilizer'] === ['N'=>48.0,'P'=>0.0,'K'=>18.0]`; `count(ranking) === 8`; `validate_advisory_input([... 'area_ha'=>'0'])['ok'] === false`; `kaggle_rank_crops(<rice centroid>)[0]['label'] === 'rice'`. Print `PASS n/n` or the failures; exit 1 on failure.
- [x] Run `php tests/php_smoke.php` → passes on current code (baseline).
- [x] Create `.gitattributes` (`* text=auto eol=lf`, `*.jpg binary`, `*.png binary`, `*.woff2 binary`); add `uploads/*.jpg` to `.gitignore`; `git rm --cached uploads/*.jpg`.
- [x] Commit: `test: add PHP smoke harness and LF attributes`.

### Task 2: Shared helpers

**Files:** Modify `includes/helpers.php`, `includes/crops.php`, `tests/php_smoke.php`.

**Interfaces (produces):**
- `enum_label(string $group, string $value): string` — groups `stage, soil, season, water, problem, status, role, activity`; e.g. `enum_label('problem','low_yield') === 'Low yield'`, `enum_label('stage','vegetative') === 'Vegetative (leaf growth)'`; unknown → `ucfirst(str_replace('_',' ',$value))`.
- `set_flash(string $type, string $message): void` (`ok|error`) and `pull_flashes(): array` returning `list<array{type:string,message:string}>` then clearing.
- `valid_date(string $value): bool` — strict `Y-m-d` via `DateTimeImmutable::createFromFormat('!Y-m-d',$value)` + empty `getLastErrors()`.
- `csv_safe($value): string` — prefix `'` when string starts with `= + - @ \t \r`.
- `validate_advisory_input(array $in): array` keeps `ok/errors/data` and adds `field_errors: array<string, list<string>>` keyed by input name; `validate_kaggle_input` likewise keyed by feature name.

Steps:
- [x] Add failing asserts to `tests/php_smoke.php` for each helper plus `field_errors['area_ha']` when area is `0`; run → fails (undefined function / missing key).
- [x] Implement in `includes/helpers.php`, and the `field_errors` additions inside `validate_advisory_input()` / `validate_kaggle_input()` in `includes/crops.php`.
- [x] Run `php tests/php_smoke.php` → PASS.
- [x] Commit: `feat: add shared label, flash, date, csv and field-error helpers`.

---

## Phase 1 — `app.php` full redesign

### Task 3: Shared nav shell, skip link, language-preserving links, html lang

**Files:** Modify `includes/nav.php`, all page templates (`app.php, records.php, detail.php, farms.php, tracker.php, notifications.php, consult.php, diagnose.php, calendar.php, library.php, prices.php, settings.php, admin.php, login.php, register.php, index.php`) to use `<html lang="<?= h(current_lang()) ?>">` and `<main id="main" …>`; Modify `app.css`, `app.js`.

**Interfaces (DOM contract):** `.site-nav`, `#nav-toggle[aria-expanded][aria-controls="nav-menu"]`, `<details class="nav-more"><summary>More</summary>…`, active link `aria-current="page"`, `<a class="skip-link" href="#main">Skip to content</a>`.

- [x] Rewrite `nav.php`: brand left; primary links Get Advisory, Saved Advisories, Growth Tracker; `<details class="nav-more">` holding Prices, Consultation, Diagnose Crop, Calendar, Library, Notifications (unread badge), Farms, Settings, Admin (role-gated), Logout; language switch EN/TL/CEB built from current `REQUEST_URI` with only the `lang` param replaced (preserves `id`, `q`, `record`).
- [x] `app.js`: `#nav-toggle` toggles `hidden` on `#nav-menu` + `aria-expanded`; Escape closes; `details.nav-more` closes on outside click/Escape.
- [x] `app.css`: `.skip-link` (visually hidden until focused, visible focus ring), `:focus-visible` outline using `--focus-ring`, mobile nav panel.
- [x] Verify: `GET /detail.php?id=5&lang=en` keeps `id`; `GET /records.php?q=x&lang=tl` keeps `q`; focused skip link visible on Tab.
- [x] Commit: `feat(nav): single-row nav, mobile menu, skip link, query-safe lang switch`.

### Task 4: `app.php` controller — PRG, owned record view, session Kaggle result, field errors

**Files:** Modify `app.php`; Create `tests/http_check.py` (stdlib `urllib` + cookie jar; `BASE_URL` env, default `http://127.0.0.1:8000`; logs in `demo/demo1234`).

**Interfaces:**
- POST success → save record with **core** advisory score/top (`$result['chosen_score']`, `$result['ranking'][0]['name']`), create reminders, `$_SESSION['kaggle_by_record'][$id] = $kaggleRanking`, `set_flash('ok', "Saved as advisory record #$id.")`, `header("Location: app.php?record=$id#results"); exit;`.
- Validation/CSRF error → 200 re-render with `$errors`, `$fieldErrors`, `$values`, `$kaggleValues`.
- DB null or insert failure → render `$result` inline (no redirect); optionally flash error.
- GET `?record=N` → `SELECT a.*, c.code AS crop_code, c.name AS crop_name FROM advisory_records a JOIN crops c ON c.id = a.crop_id WHERE a.id = ? AND a.user_id = ?`; missing → notice "Record not found" (link to records); found → rebuild `$result = build_advisory([... 'crop'=>$row['crop_code'] ...])`, `$savedId = $id`, pop `$_SESSION['kaggle_by_record'][$id]`.
- Remove global stats query and hard-coded stat cards from `app.php`.

Steps:
- [x] Extend `tests/http_check.py`: valid POST → 302 to `app.php?record=<id>`; following redirect contains `id="results"` and 8 `.rank-row` elements; a second GET does not change `COUNT(*) FROM advisory_records`; invalid `area_ha=0` POST → 200 with `.error-summary[role=alert]` linking `#area_ha`; a second user opening the first user's record sees "Record not found". Run → fails.
- [x] Implement controller changes in `app.php`.
- [x] Run `python tests/http_check.py` and `php tests/php_smoke.php` → PASS.
- [x] Commit: `fix(app): PRG flow, owned record view, session kaggle result, field errors`.

### Task 5: `app.php` view + `app.js` result renderer — task-first workspace

**Files:** Modify `app.php`, `app.js`, `demo.html`, `app.css`.

**Interfaces (markup):** `#results[tabindex="-1"]`, `.result-empty`, `.top-pick` (name, `.score-badge`, rating), `.kpi-row` (N/P/K kg, area, stage), `.rank-list` with 8 `.rank-row` (`.rank-name`, `.rank-track > .rank-fill`, `.rank-score`, `.rank-rating`), `.advice-list`, `.result-actions` (Print, View record, New advisory), `.error-summary[role="alert"][tabindex="-1"]`, `.field-error`.

- [x] Left column: card "Crop & farm" (farmer name, crop, stage, area, soil, season, water, problem) in a 2-col grid + saved-farm `<select id="farm_id">`; `<details>` Farm location (province/city/barangay); `<details>` Soil-test data — 22-crop match (7 inputs + weather row + presets + hint); sticky submit button "Get my advisory"; error summary at top linking each invalid field; inline `.field-error` with `aria-invalid` and `aria-describedby`.
- [x] Right column (`aria-live="polite"`): composed empty state ("Fill in Crop & farm to see your ranking"); result card with top pick, rating, KPI row, 8-crop ranking bars (score text + rating text, not color alone), advisory `<details>` sections, pests/diseases/tips, print + view record actions. On load with `#results`, scroll into view and move focus to `#results`; on mobile results render above the form when present.
- [x] Remove from `app.php`: stats-grid, "How CropAdvisory works", photo card, FAQ, supported-crops grid (moved to landing in Task 11). Keep all form field names, CSRF field, and server messages.
- [x] `app.js` `renderResult` emits the same markup (escaped) including ranking bars.
- [x] Verify with Edge headless at 1440 / 1024 / 768 / 390 CSS px: empty, validation-error, result; keyboard tab order; print preview hides nav/form.
- [x] Commit: `feat(app): new task-first advisory workspace with 8-crop ranking results`.

### Task 6: Motion and CSS cleanup

**Files:** Modify `app.css`, `app.js`.

- [x] Remove `.reveal`/IntersectionObserver block and the 280 ms link `page-exit` delay in `app.js`; remove `body{animation:pageIn}`, `.card{animation:fadeUp}`, hero stagger rules; keep bar-grow + hover/press feedback, all disabled under `prefers-reduced-motion`.
- [x] Define tokens in `:root` (colors, radii 14/10/pill, spacing scale, `--focus-ring`); replace raw default-blue links with one green underline style; remove duplicate `.kv div` rule (`app.css` lines ~253-257).
- [x] Commit: `refactor(css): calm design tokens, remove scroll-reveal and page-exit delays`.

---

## Phase 2 — Core correctness

### Task 7: Fix `prepare_data.py` PHP output

**Files:** Modify `prepare_data.py`; regenerate `includes/kaggle_profiles.php` (and other generated files if formatting changed).

- [ ] Change PHP line generation to associative means: `'mean' => ['Nitrogen' => v, 'phosphorus' => v, 'potassium' => v, 'temperature' => v, 'humidity' => v, 'ph' => v, 'rainfall' => v]` in that order.
- [ ] Run `python prepare_data.py`; commit regenerated files; run again and confirm `git diff --exit-code` (idempotent); run `php tests/php_smoke.php` (kaggle rank still works).
- [ ] Commit: `fix(data): generate associative PHP profile means`.

### Task 8: Error/success notice types, readable enums, robust crop/status display

**Files:** Modify `records.php`, `detail.php`, `notifications.php`.

- [ ] `records.php`: delete → `set_flash('ok'|'error', …)` + redirect to `records.php` preserving `q`/`city`; render flashes as typed `.ok`/`.error`.
- [ ] `detail.php`: update → PRG to `detail.php?id=N`; select `c.code AS crop_code` in the record query and pass it to `build_advisory`; render `enum_label('problem', …)`, stage/soil/season labels; status badge classes `.badge-ok` (Done) / `.badge-warn` (For monitoring).
- [ ] `notifications.php`: errors in `.error`, successes in `.ok`.
- [ ] Extend `tests/http_check.py`: detail page shows "Low yield" not `low_yield`; invalid CSRF on records shows `.error`.
- [ ] Commit: `fix: typed notices, PRG on records/detail, readable enum labels`.

### Task 9: Diagnose, consult, tracker flow fixes

**Files:** Modify `diagnose.php`, `consult.php`, `tracker.php`.

- [ ] `diagnose.php`: POST success → `set_flash('ok', 'Diagnosis saved #…')` + redirect to `diagnose.php`; history loads on GET (always, so new row appears after redirect).
- [ ] `consult.php`: message becomes `<textarea maxlength="2000">`; staff reply selects the farmer's `user_id` and calls `create_notification($pdo, $farmerId, 'Technician replied to: ' . mb_substr($topic,0,80), mb_substr($reply,0,500), date('Y-m-d'))`; `preferred_date` validated with `valid_date()`.
- [ ] `tracker.php`: `log_date` / `expected_harvest` validated with `valid_date()`.
- [ ] Extend `tests/http_check.py` for diagnose POST→302 and consult reply creating a notification; commit `fix: redirect after diagnosis, notify on consult reply, strict date checks`.

### Task 10: Python preview fixes

**Files:** Modify `app.py`.

- [ ] Add `/sw.js` to `STATIC_FILES`; validate `/api/kaggle` and `/api/ml` inputs against PHP ranges (N/P/K 0–500, temperature −10–60, humidity 0–100, ph 0–14, rainfall 0–2000) returning 400 JSON errors; use `with open(...)` for CSV reads; keep `/api/recommend` behavior contract (documented clamp) but return `errors` list when inputs were adjusted.
- [ ] Run `python evaluation.py` (3/6 top-1, 6/6 top-3) and `python evaluation_kaggle.py` (86.6%); commit `fix(preview): serve sw.js and validate API inputs`.

---

## Phase 3 — Remaining pages & assets

### Task 11: Landing, login, register

**Files:** Modify `index.php`, `login.php`, `register.php`, `app.css`; Create `assets/favicon.svg`.

- [ ] `index.php`: keep hero photo; add public "How it works" (`id="how"`) with the 3-step cards, feature strip (8-crop ranking, 22-crop soil match, reminders/tracker), photo credits in one footer line (no per-photo captions), language switcher, footer; fix "See How It Works" to `#how`; add `<link rel="icon" href="assets/favicon.svg">`, `<meta name="description">`, `<meta name="theme-color" content="#14532D">`.
- [ ] `login.php`/`register.php`: same header/nav pattern, language switcher, `autocomplete` attributes.
- [ ] Verify screenshots at 1440 / 390; commit `feat(landing): public how-it-works, lang switch, favicon and meta`.

### Task 12: Remaining authenticated pages

**Files:** Modify `records.php`, `detail.php`, `tracker.php`, `notifications.php`, `consult.php`, `diagnose.php`, `farms.php`, `settings.php`, `admin.php`.

- [ ] Apply design system: consistent cards/tables/buttons, `scope="col"` + `<caption class="sr-only">` on tables, chart headings + text values, `aria-label` on icon-only delete buttons (`tracker.php`), `inputmode`/`autocomplete`, HTML min/max matching server ranges, `<textarea>` for long text, composed empty states with a next action, semantic status badge variants, consistent link style.
- [ ] Commit per 2-3 pages: `feat(ui): align <pages> with new shell and design tokens`.

### Task 13: Calendar, library, prices content fixes

**Files:** Modify `calendar.php`, `library.php`, `prices.php`.

- [ ] Calendar: month labels `Jan…Dec`, `<caption>`, current-month cell marked via class (not inline outline), legend.
- [ ] Library: read `data/crop_profiles.json` and show `mean (min–max)` per feature with fallback to means; heading "Average conditions (range in brackets)".
- [ ] Prices: show delta `+3.4% ▲` / `−2.1% ▼` with text not color alone; format date `M j`; `aria-label`s.
- [ ] Commit: `feat(ui): calendar labels, library ranges, price trend`.

### Task 14: Assets & performance

**Files:** Modify `app.css` (remove `@import`), all page `<head>` (add `<link rel="stylesheet" href="assets/fonts/fonts.css">`), `assets/*.jpg`, `app.php`/`index.php`/`demo.html` image tags.

- [ ] Resize/compress hero/header/photo JPGs (~1600/1400/900 px wide, q80) with a one-off script (originals stay in git history); add `width`/`height` + `decoding="async"` on `<img>`.
- [ ] Commit: `perf: self-hosted font link, compressed hero images, image dimensions`.

---

## Phase 4 — Hardening, docs, local verification

### Task 15: Security/robustness fixes

**Files:** Modify `sw.js`, `uploads/.htaccess`, `export.php`, `records.php`, `database.sql`, `app.js`.

- [ ] `sw.js`: bump cache to `cropadvisory-v2`; cache only static assets (`/assets/`, `app.css`, `app.js`); never cache `mode === 'navigate'` or `.php` responses; navigation is network-only (optional offline fallback page only if static).
- [ ] `uploads/.htaccess`: replace invalid `php_admin_engine off` with `<IfModule mod_php.c> php_flag engine off </IfModule>` + existing deny + `Options -ExecCGI -Indexes`.
- [ ] `export.php`: wrap each CSV cell with `csv_safe()`; `records.php`: escape LIKE wildcards with `addcslashes($q, '%_\\')`.
- [ ] `database.sql`: guard sample advisory with `WHERE NOT EXISTS (SELECT 1 FROM advisory_records WHERE farmer_name = 'Sample Farmer')`; seed `market_prices` only when the table is empty.
- [ ] `app.js` weather: verify `w.current && Number.isFinite(w.current.temperature_2m)` before filling; show failure text on malformed responses.
- [ ] Commit: `fix: stop caching private pages, harden uploads/export/search, idempotent seeds`.

### Task 16: Docs sync

**Files:** Modify `README.md`, `docs/TECHNICAL_REPORT.md`, `AGENTS.md`.

- [ ] README: replace stale "no accounts/no uploads" security bullet; list current features/accounts/upload limits; add Deploy link to `docs/DEPLOYMENT.md`; update structure.
- [ ] Report: update §4/§9 to match implemented features; add §7 rows for new tests; keep peer review + W3C validation as student TODOs.
- [ ] Commit: `docs: sync README and technical report with implementation`.

### Task 17: Local verification

- [ ] `php -l` every PHP file (0 errors); `php tests/php_smoke.php` PASS; `python evaluation.py` (50%/100%); `python evaluation_kaggle.py` (86.6%); `python tests/http_check.py` PASS against local PHP+MariaDB.
- [ ] Edge headless screenshots (1440 / 1024 / 768 / 390 CSS px) of landing, app empty/error/result, records, detail, calendar, prices, tracker; inspect for clipping/overflow; keyboard pass; print preview.
- [ ] Commit: `test: local verification pass`.

---

## Phase 5 — Vercel deployment via GitHub

See `docs/DEPLOYMENT.md` for the runbook (env vars, hosted DB, verification, rollback).

### Task 18: Vercel-compatible config + DB-backed sessions

**Files:** Modify `includes/config.example.php`, `includes/db.php`, `includes/helpers.php`; Create `includes/session_store.php`, `tests/session_check.php`.

**Interfaces:**
- `includes/config.example.php` returns driver-aware config (local `config.php` stays as-is when present):
  `['driver'=>getenv('DB_DRIVER') ?: 'mysql', 'host'=>getenv('DB_HOST') ?: '127.0.0.1', 'port'=>(int)(getenv('DB_PORT') ?: 3306), 'name'=>getenv('DB_NAME') ?: 'cropadvisory_db', 'user'=>getenv('DB_USER') ?: 'root', 'pass'=>getenv('DB_PASS') ?: '', 'sslmode'=>getenv('DB_SSLMODE') ?: '']`.
- `includes/db.php` builds the DSN by driver: `mysql:host=…;port=…;dbname=…;charset=utf8mb4` (existing options; native prepares) or `pgsql:host=…;port=…;dbname=…;sslmode=…` (Supabase; `ATTR_EMULATE_PREPARES => true` for the transaction pooler; `SET TIME ZONE 'Asia/Manila'` after connect); expose `db_driver(): string` returning the active driver.
- `class DbSessionHandler implements SessionHandlerInterface` in `includes/session_store.php` — `open/close/read/write/destroy/gc` over `php_sessions` table (`id VARCHAR(128) PK, data MEDIUMBLOB, last_activity INT UNSIGNED`); read returns `''` when missing; gc deletes older than `$max_lifetime`.
- `helpers.php`: set `date_default_timezone_set('Asia/Manila')`; before `session_start`: if `getenv('DB_SESSIONS') === '1'` register the DB handler (fallback to file sessions if DB null); session cookie options add `cookie_secure` when HTTPS is on (`$_SERVER['HTTPS']` non-empty and not `off`) and `cookie_samesite=Lax`.

Steps:
- [x] Create `php_sessions` table in schema (Phase 5 Task 19 file or `database.sql` directly) and `tests/session_check.php` (CLI or HTTP: login via `tests/http_check.py` with `DB_SESSIONS=1` on a DB session server → session valid after multiple requests; row exists in `php_sessions`).
- [x] Implement config env fallback, `DbSessionHandler`, helpers changes.
- [x] Run local PHP server with `DB_SESSIONS=1` (Windows: `set DB_SESSIONS=1 && php -S ...`) and run `python tests/http_check.py` → PASS; confirm login persists.
- [x] Commit: `feat(deploy): env-based DB config and MySQL-backed sessions`.

### Task 19: Serverless-safe diagnosis uploads (no writable `uploads/` on Vercel)

**Files:** Create `database_deploy.sql`, `photo.php`; Modify `database.sql`, `diagnose.php`, `includes/helpers.php` if needed.

**Interfaces:**
- Table `diagnosis_photos (diagnosis_id INT UNSIGNED PRIMARY KEY, mime VARCHAR(40) NOT NULL, data MEDIUMBLOB NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, CONSTRAINT fk_diagphoto_diag FOREIGN KEY (diagnosis_id) REFERENCES diagnoses(id) ON DELETE CASCADE) ENGINE=InnoDB` (idempotent `CREATE TABLE IF NOT EXISTS`); also include `php_sessions` table here for existing databases. Add both to `database.sql` for fresh installs, and to the PostgreSQL schema in Task 21 (`MEDIUMBLOB` → `BYTEA`, identity PKs, `TEXT`+`CHECK` enums).
- `diagnose.php`: after inserting a diagnosis, if a photo was uploaded, read the temp file bytes and `INSERT INTO diagnosis_photos`; only also write to `uploads/` when the directory is writable AND `getenv('VERCEL')` is empty (legacy local behavior).
- `photo.php`: `require_login()`; `GET ?id=<diagnosis_id>`; verify the diagnosis belongs to `current_user()` (staff roles may view); return `Content-Type: <mime>`, `X-Content-Type-Options: nosniff`, `Content-Length`, `Cache-Control: private, max-age=300`, then blob; 404 otherwise.
- `diagnose.php` history: image `src="photo.php?id=<diag id>"` when a DB photo exists, else legacy `photo_path` file if present.

Steps:
- [x] Add tables to `database.sql` and `database_deploy.sql`; apply `database_deploy.sql` to local DB (use `CREATE TABLE IF NOT EXISTS` so re-runs are safe).
- [x] Extend `tests/http_check.py`: multipart upload to `diagnose.php` → redirect; `GET photo.php?id=<id>` returns the uploaded bytes + `image/jpeg` (or png); other user gets 404.
- [x] Implement `diagnose.php` + `photo.php` changes; run test → PASS; commit `feat(deploy): store diagnosis photos in MySQL and serve via photo.php`.

### Task 20: Deploy to Vercel via GitHub integration

**Files:** Create `vercel.json`, `.vercelignore`; Modify `README.md`, `docs/DEPLOYMENT.md`, `AGENTS.md`.

Steps:
- [x] Add `.vercelignore` (exclude `tests/`, `docs/`, `*.md`, `*.sql`, `*.py`, `start-local.bat`, `.github/`, `includes/config.php`, `init*.md`, `uploads/*.jpg`, `data/Crop_recommendation.csv`; keep `assets/`, PHP files, `includes/`, `app.css`, `app.js`, `sw.js`, `data/crop_profiles.json` if needed).
- [x] Add `vercel.json`: use the `vercel-php` community runtime (pin the latest verified version; confirm exact config syntax against https://github.com/vercel-community/php at implementation time) so every top-level `*.php` runs as a PHP function and static assets (`app.css`, `app.js`, `sw.js`, `assets/**`) are served statically; set region `sin1`.
- [x] Push branch to GitHub (`royekmazino/cropadvisory`). **Database = Supabase project already connected to this repo** — schema/migrations live in `supabase/migrations/` (Phase 6, Task 21) and connection env vars are set per Task 24 and `docs/DEPLOYMENT.md`. (If Phase 6 is not finished yet when doing this task, deploy with the local/other MySQL only as a temporary placeholder and switch to Supabase in Task 24; do not treat MySQL as the final database.)
- [x] Vercel project created via CLI (`npx vercel link --yes --project cropadvisory` → `personal-projects-820b/cropadvisory`, `prj_WqcSImpCG1wWbXBZiEO4MEAywvmH`); all 8 env vars added for Production + Preview via `vercel env add`; deployed with `vercel deploy --prod` (CLI). Note: the CLI `functions` config only matches files under `api/`, so the app routes every request through `api/index.php` (front controller/router for vercel-php@0.9.0; see `vercel.json`).
- [x] Follow the preview URL; verify with `BASE_URL=https://<deployment> python tests/http_check.py` plus manual checklist in `docs/DEPLOYMENT.md`: register → login persists across requests → advisory POST redirects to `?record=ID` → refresh creates no duplicate → records/detail scoped to user → diagnosis upload + `photo.php` display → CSV export → language switch keeps query → no PHP errors displayed. Confirm session cookie is `Secure` + `HttpOnly` + `SameSite=Lax`.
- [x] Copy the production URL into `docs/DEPLOYMENT.md` and `README.md`; screenshot landing + `app.php` result state into temp (do not commit); commit `docs: record Vercel production URL and verification` and push.
- [x] GitHub integration is live: `royekmazino/cropadvisory` connected in Vercel project Settings → Git (Production Branch `main`). Push `c11b67f` auto-deployed (Production Ready, alias `https://cropadvisory-dun.vercel.app`, GitHub `Vercel` status success). Pushes to `main` auto-deploy; rollback = Vercel dashboard → Deployment → Promote/Rollback.

---

## Phase 6 — Migrate data from local MySQL to Supabase (PostgreSQL)

**Context:** The Supabase project is already connected to the `royekmazino/cropadvisory` GitHub repo. Supabase is PostgreSQL, so this phase adds a PostgreSQL schema in `supabase/migrations/` (picked up by the repo connection / Supabase CLI), makes the PHP data layer driver-portable, copies the current local MySQL data (`cropadvisory_db`) into Supabase once (idempotent, re-runnable), and switches Vercel to Supabase. Local MySQL stays available as a dev fallback; Supabase is the production database.

### Task 21: Supabase PostgreSQL schema + seeds

**Files:** Create `supabase/migrations/20261218000001_cropadvisory_schema.sql`; Modify `docs/DEPLOYMENT.md`.

**Interfaces:** Every table from `database.sql` plus `php_sessions` and `diagnosis_photos`, same table/column names as MySQL so PHP SQL stays unchanged.

- [x] Translate DDL to PostgreSQL:
  - PKs: `id BIGINT GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY` (or `INT` for small tables; keep types consistent with PHP ints).
  - ENUMs → `TEXT NOT NULL CHECK (col IN (...))` (same value lists as MySQL); keep `role`, `status`, etc. identical.
  - Booleans/flags: `notifications.is_read SMALLINT NOT NULL DEFAULT 0` (NOT PostgreSQL `BOOLEAN` — PHP truthiness of `'f'` would read as true).
  - `DECIMAL` → `NUMERIC`; `TINYINT`/`INT UNSIGNED` → `INTEGER`/`BIGINT`; `MEDIUMBLOB`/`TEXT` → `BYTEA` for `diagnosis_photos.data`/`php_sessions.data`; `VARCHAR(n)` → `VARCHAR(n)`.
  - Timestamps: `TIMESTAMP NOT NULL DEFAULT (now() AT TIME ZONE 'Asia/Manila')` so stored/displayed format matches MySQL's `Y-m-d H:i:s`.
  - `INDEX` → `CREATE INDEX IF NOT EXISTS …`; FK constraints same names/actions (`ON UPDATE CASCADE ON DELETE RESTRICT/SET NULL/CASCADE`); keep `CHECK (area_ha > 0 AND area_ha <= 1000)`.
  - Idempotent seeds: `crops` via `INSERT … ON CONFLICT (code) DO UPDATE SET name=EXCLUDED.name, n_per_ha=EXCLUDED.n_per_ha, p_per_ha=EXCLUDED.p_per_ha, k_per_ha=EXCLUDED.k_per_ha`; sample advisory guarded with `WHERE NOT EXISTS (SELECT 1 FROM advisory_records WHERE farmer_name='Sample Farmer')`; `market_prices` seeded only when empty; optional `kaggle_crop_profiles` seed (read `data/kaggle_profiles.sql` values).
- [x] Apply the migration to the Supabase project (SQL editor or Supabase CLI from the connected repo); verify tables/indexes/FKs via `information_schema` and confirm seed counts (8 crops, 22 kaggle profiles, sample prices).
- [x] Update `docs/DEPLOYMENT.md` database section (Supabase project, migrations path).
- [x] Commit: `feat(supabase): add PostgreSQL schema and seed migration`.

### Task 22: DB-portable PDO config + SQL portability fixes

**Files:** Modify `includes/db.php`, `includes/config.example.php`, `records.php`, `admin.php`, `register.php`, `app.php`, `diagnose.php`, `farms.php`, `tracker.php`, `consult.php`, `includes/crops.php`, `tests/http_check.py`.

**Interfaces:** `db_driver(): string` (`'mysql'|'pgsql'`); `db_pdo(): ?PDO` works for both DSNs (Task 18 contract).

- [x] Check local PHP has `pdo_pgsql` (`php -m`); if missing, enable `extension=pgsql` + `extension=pdo_pgsql` in the PHP CLI `php.ini` and note it in `AGENTS.md`. Confirm the chosen Vercel PHP runtime also ships `pdo_pgsql` (verify at implementation time; if not, adjust runtime/extension config before proceeding).
- [x] `includes/db.php`: driver-aware DSN; `pgsql` uses `ATTR_EMULATE_PREPARES => true` (works with Supabase transaction pooler port 6543) and runs `SET TIME ZONE 'Asia/Manila'`; `mysql` keeps existing native prepares. Keep graceful `null` return and error logging.
- [x] `records.php`: make search case-insensitive and portable — `LOWER(a.farmer_name) LIKE LOWER(?) OR LOWER(c.name) LIKE LOWER(?)` (escaped wildcards per Task 15).
- [x] Verify `lastInsertId()` under `pdo_pgsql`; where it is unreliable, change the insert to `INSERT … RETURNING id` and fetch the id (`register.php`, `app.php` advisory insert, `diagnose.php` diagnosis insert, `farms.php`, `tracker.php`, `consult.php`).
- [x] Audit remaining queries for MySQL-only syntax (`ON DUPLICATE KEY`, `? = ''` untyped parameters, `LIMIT ?`) and fix; test with local MySQL unchanged.
- [x] Run `tests/http_check.py` against local PHP with MySQL (default env) → PASS (regression). Then run with Supabase env (`DB_DRIVER=pgsql`, pooler host/port/user/pass, `DB_SSLMODE=require`, credentials supplied via shell env only, never committed) against a seeded Supabase database → PASS.
- [x] Commit: `feat(db): PostgreSQL/Supabase-compatible PDO config and portable queries`.

### Task 23: One-time data migration script (local MySQL → Supabase)

**Files:** Create `scripts/migrate_mysql_to_supabase.php`.

**Interfaces:** CLI `php scripts/migrate_mysql_to_supabase.php [--dry-run] [--with-files] [--truncate-target]`; source = local MySQL from `includes/config.php`; target = Supabase from env (`DB_DRIVER=pgsql`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SSLMODE`); prints per-table source/target counts and exits non-zero on mismatch.

- [x] Copy tables in FK order: `crops`, `users`, `farms`, `advisory_records`, `growth_logs`, `notifications`, `consultations`, `diagnoses`, `diagnosis_photos`, `market_prices`, `kaggle_crop_profiles`. Preserve original `id`s and timestamps; upsert with `ON CONFLICT (id) DO NOTHING` (reference tables by natural key: `crops(code)`, `kaggle_crop_profiles(crop_label)`).
- [x] With `--with-files`, read `uploads/<photo_path>` for diagnosis rows and insert into `diagnosis_photos` (mime from `getimagesize`/extension); skip missing files with a warning.
- [x] After copying, advance identity sequences: `SELECT setval(pg_get_serial_sequence('<table>','id'), COALESCE(MAX(id),1), MAX(id) IS NOT NULL)` for every id table.
- [x] Run against the Supabase project (real Supabase credentials in env, not in git): verify counts match local MySQL (users, advisory_records, farms, growth_logs, notifications, consultations, diagnoses, market_prices, crops), then run a second time → 0 new rows, counts unchanged (idempotent).
- [x] Commit: `feat(db): add idempotent MySQL to Supabase migration script`.

### Task 24: Cut over Vercel to Supabase + verify

**Files:** Modify `docs/DEPLOYMENT.md`, `README.md`, `AGENTS.md`.

- [x] Set Vercel production env vars to Supabase: `DB_DRIVER=pgsql`, `DB_HOST=<Supabase pooler host>`, `DB_PORT=6543` (transaction pooler; use `5432` session pooler if issues), `DB_NAME=postgres`, `DB_USER=postgres.<project-ref>`, `DB_PASS=<secret>`, `DB_SSLMODE=require`, `DB_SESSIONS=1`. Remove the temporary MySQL env vars.
- [x] Push to `main` / trigger production deploy via the GitHub integration; run `BASE_URL=https://<production-url> python tests/http_check.py` → PASS; confirm migrated data is live (log in as migrated `demo`, record count matches, records/detail open, new advisory POST/PRG works, diagnosis photo upload + `photo.php`, CSV export, language switch).
- [x] Confirm session persistence (`php_sessions`), no duplicate rows on refresh, and no PHP errors shown.
- [x] Update `docs/DEPLOYMENT.md` (Supabase connection/pooler/TLS details, migrations path, production URL), `README.md`, and `AGENTS.md` Status snapshot; commit `docs: cut over deployment to Supabase and record verification`.

---

## Verification matrix (run after Phase 4, again after Phase 5 and Phase 6)

| Check | Command / method |
|---|---|
| PHP syntax | `Get-ChildItem -Recurse -Filter *.php \| % { php -l $_.FullName }` → 0 errors |
| Logic assertions | `php tests/php_smoke.php` → PASS |
| Recommender evals | `python evaluation.py`; `python evaluation_kaggle.py` |
| Local HTTP flows | `python tests/http_check.py` (MySQL default) |
| Supabase-driver HTTP flows | `$env:DB_DRIVER='pgsql'; $env:DB_HOST=...; python tests/http_check.py` against local PHP server or Supabase branch DB |
| Data migration | `php scripts/migrate_mysql_to_supabase.php` twice → matching counts, second run adds 0 rows |
| Production HTTP flows | `$env:BASE_URL='https://<url>'; python tests/http_check.py` |
| Visual states | Edge headless at 1440/1024/768/390 CSS px — landing, app empty/error/result, records, detail, calendar, prices |
| Session persistence | Login, make 3+ requests / wait, confirm still logged in; inspect `php_sessions` rows |
| Print | Browser print preview of result card hides nav/form |

## Not in scope (call out separately if wanted)
Staff diagnosis-review page; password reset + login rate limiting; new landing hero imagery; database schema changes beyond `php_sessions` / `diagnosis_photos`; deploying the Python preview (`app.py` is stdlib HTTP server, local-only).
