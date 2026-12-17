# CropAdvisory — ICS106 WST Final Project

**Live app:** https://cropadvisory-dun.vercel.app — PHP 8 on Vercel (`vercel-php@0.9.0`) with Supabase PostgreSQL (schema in `supabase/migrations/`). The local setup below still works with MySQL/MariaDB.

A database-driven web application that helps Filipino small-scale farmers choose a crop
and get stage-specific advisory (fertilizer, water, soil, season, pest/disease guidance)
from their farm conditions: soil type, season, water availability, growth stage,
current problem, and farm area.

**SDG alignment:** SDG 2 *Zero Hunger* — target 2.3 (double productivity/income of
small-scale food producers) and 2.4 (sustainable, resilient food production systems).

## Two ways to run it

### A. Python preview (no installs — works on this machine today)

```bat
cd C:\Users\maria\Downloads\CROPADVISORY-master
python app.py
```

Open <http://127.0.0.1:5000>. This serves `demo.html` + JSON APIs and mirrors the
exact scoring logic of the PHP version. Python 3 standard library only.

Quick check of the recommender logic:

```bat
python evaluation.py
```

### Already set up on Maria's PC (MariaDB portable + PHP 8.3)

MariaDB 11.4.4 (portable, `C:\Users\maria\mariadb-11.4.4-winx64`, data in
`C:\Users\maria\mariadb-data`) is running on port 3306 with `database.sql` and
`data/kaggle_profiles.sql` already imported, and PHP 8.3 serves the app on port 8000.
After a restart, double-click **`start-local.bat`** and open <http://127.0.0.1:8000>.
(The XAMPP winget download stalled on SourceForge; MariaDB is the guideline-approved
equivalent — same `config.php` works unchanged under XAMPP.)

### B. Main graded app — PHP + MySQL on XAMPP (recommended for submission/defense)

1. Install **XAMPP** (Apache + PHP + MySQL/MariaDB).
2. Copy this whole folder to `C:\xampp\htdocs\cropadvisory`.
3. Start **Apache** and **MySQL** in the XAMPP Control Panel.
4. Create the database: open <http://localhost/phpmyadmin>, go to *Import*, choose
   `database.sql` — or run:
   `mysql -u root -p < database.sql`
5. Optional: copy `includes\config.example.php` → `includes\config.php` only if your MySQL
   differs. With XAMPP defaults (user `root`, empty password, database `cropadvisory_db`) the app
   works without `config.php` and picks up `config.example.php` automatically.
6. Open <http://localhost/cropadvisory/> in your browser.

> `config.php` is git-ignored — never commit real credentials.

## Features / end-to-end workflow

1. Farmer submits farm profile (name optional, crop, growth stage, soil, season,
   water availability, problem, area in hectares).
2. **Server-side validation** (PHP) rejects invalid enums/area with friendly errors.
3. **Computational step (Data Science / recommendation):** a weighted suitability
   score `soil 35% + season 35% + water 30%` (0–100) ranks all 8 crops; a
   stage-based fertilizer calculation (N/P/K kg for the farmer's area) is computed.
4. Results + full advisory are presented with ranking bars.
5. The request is **saved to MySQL**; records can be searched, viewed, updated
   (notes/status), and deleted (`records.php`, `detail.php`) — full CRUD.
6. If MySQL is unavailable the app still shows results from built-in data with a
   notice (graceful degradation); nothing is saved until the DB works.

## Tech stack & justification

| Layer | Choice | Why |
|---|---|---|
| Frontend | HTML/CSS/JavaScript (`index.php` page, `app.css`, `app.js`) | Required WST baseline; responsive, no build step |
| Backend | PHP (PDO) | Required baseline; server-side validation + prepared statements |
| Database | MySQL/MariaDB (`database.sql`) | Required baseline; FK + CHECK constraints, seeded crop reference data |
| Computational | Weighted multi-criteria scoring (expert-system-style recommendation) | Transparent, explainable in a defense, needs no training data; deterministic and evaluable. A learned ML model was rejected: no labeled farm-yield dataset is available in-scope, and a black-box model would be harder to justify/verify in 2–3 weeks. |
| Preview | Python 3 stdlib (`app.py`) | Lets anyone run the same logic without XAMPP |

## Additional features

- **Accounts & location:** register/login with hashed passwords; profile stores province/city/barangay + mobile (used as the advisory record's location fallback); advisories belong to the owner.
- **Multi-farm profiles** (`farms.php`): save several farms; selecting one fills the advisory form.
- **Soil test tool** (`soiltest.php`): enter 7 soil-test values; **Use city weather** fills temperature, humidity and rainfall from Open-Meteo (free, no key, Philippine cities only) and **Fill sample values** loads typical numbers; **Rank 22 crops** shows the nearest-centroid match from the Kaggle dataset.
- **Random Forest predictor:** `POST /api/ml` in the Python service (99.5% held-out; centroid ranking remains in PHP).
- **Leaf diagnosis** (`diagnose.php`): upload a leaf photo (validated, max 5 MB) + symptoms → color analysis (GD; runs on local PHP, skipped on Vercel where GD is absent) + likely-disease suggestions; photos stored in the DB and served owner-only via `photo.php`.
- **Notifications** (`notifications.php`): in-app reminders (7-day follow-up, harvest −7 days) with unread badge. SMS is *not* enabled (needs a provider account; mobile number is stored ready for it).
- **Growth tracker** (`tracker.php`): log planting/fertilizing/spraying/etc. with inputs; expected harvest computed from crop duration.
- **Admin/MAO view** (`admin.php`): staff-only counts, advisories by city, account list.
- **Planting calendar** (`calendar.php`) and **crop field guide** (`library.php`): field-guide cards for the 8 core crops (season, harvest, pH, temperature, water, spacing, pests/diseases/tips) plus plain-language condition chips for the 22 dataset crops used by the soil-test matcher.
- **CSV export** (`export.php`) of your saved advisories.
- **Languages:** EN / Tagalog / Bisaya switcher in the nav (?lang=tl / ?lang=ceb, cookie-persisted; interface chrome translated, detailed agronomy text stays English).
- **Offline/low-data:** service worker (`sw.js`) caches the app shell; *Low-data* toggle (bottom-right) hides photos for weak connections.

Local staff/demo accounts on this PC: `demo/demo1234` (farmer), `tech/tech1234` (technician), `admin/admin1234` (admin) — change/disable before any public deployment. For existing databases, apply `database_features.sql` once (fresh installs use `database.sql`).

## Kaggle dataset (integrated data)

- **Source:** Kaggle — *"Crop Recommendation"* by Abhishek Kumar (`aksahaha/crop-recommendation`):
  <https://www.kaggle.com/datasets/aksahaha/crop-recommendation>
  Kaggle requires a login to download, so the identical file (149,263 bytes, matching
  Kaggle's listed size) was retrieved from a Hugging Face mirror of that Kaggle dataset:
  <https://huggingface.co/datasets/jason1966/aksahaha_crop-recommendation>
- **Contents:** 2,200 rows × 8 columns (`Nitrogen, phosphorus, potassium, temperature,
  humidity, ph, rainfall, label`) — **22 crops × 100 rows each, 0 missing values**.
- **Cleaning (`prepare_data.py`):** the raw file has 2 trailing unnamed columns empty in
  every row; they are dropped. Nothing was imputed or invented. Verified: 0 duplicates.
- **Now in the system:** `data/Crop_recommendation.csv` (raw cleaned data),
  `data/crop_profiles.json` + `includes/kaggle_profiles.php` (per-crop centroids used by
  the Python/PHP recommenders), and `data/kaggle_profiles.sql` (MySQL table `kaggle_crop_profiles`;
  import after `database.sql`).
- **Use:** open the **Soil Test** tool (sidebar → Field tools), enter soil-test values (N/P/K, temperature, humidity, pH, rainfall) — or fill weather from your city — and the system ranks all **22 Kaggle crops** by nearest-centroid match.

## Computational evaluation (summary)

`python evaluation.py` runs 6 representative farm profiles with expert-expected crops:

- **Top-1 accuracy: 3/6 = 50%**
- **Top-3 accuracy: 6/6 = 100%**

Misses are genuine near-ties (e.g. corn and tomato both score 100 for loamy/dry/medium;
perennial coconut/mango rank above annuals on sandy/low-water profiles).

`python evaluation_kaggle.py` evaluates the Kaggle nearest-centroid recommender with a
held-out split (440 test / 1,760 train rows):

- **Accuracy: 381/440 = 86.6%**

`python ml_comparison.py` (scikit-learn, same split) compares alternatives:
k-NN 97.3%, Decision Tree 98.9%, **Random Forest 99.5%** — documented improvement path
(see report §6c for why the app itself keeps the explainable centroid ranking).

Full table, interpretation, limitations, and justified improvements: `docs/TECHNICAL_REPORT.md`.

## Security practices implemented

- Server-side validation of every input (`validate_advisory_input()`).
- PDO **prepared statements** for all queries with user input.
- Output encoding with `htmlspecialchars(..., ENT_QUOTES)` (`h()` helper).
- **CSRF tokens** on all POST forms (save / update / delete).
- DB errors are logged, never shown to users; credentials live in git-ignored `config.php`.
- No file uploads and no user accounts in this scope (nothing to hash/store).

### Two server-configuration risks (XAMPP) reviewed

1. **Exposed PHP errors** (`display_errors = On` in dev can leak paths/queries).
   *Safeguard:* turn `display_errors` off in production; this app already logs DB errors instead of displaying them.
2. **Default MySQL root (empty password) + publicly reachable phpMyAdmin.**
   *Safeguard (local scope):* keep XAMPP local-only (do not port-forward), set a MySQL
   root password before any public hosting, and restrict phpMyAdmin access.
   (Also: disable directory listing — Apache `Options -Indexes` — so folder contents aren't browsable.)

## Project structure

```
data/Crop_recommendation.csv  Kaggle dataset, cleaned (2,200 rows, 22 crops)
data/crop_profiles.json       Per-crop centroids/ranges generated by prepare_data.py
data/kaggle_profiles.sql      MySQL kaggle_crop_profiles table + inserts
prepare_data.py               Cleaning/validation + profile generation (run after download)
evaluation_kaggle.py          Held-out evaluation of Kaggle recommender (86.6%)
ml_comparison.py              scikit-learn model comparison (RF 99.5%, DT 98.9%, k-NN 97.3%)
index.php            Landing page: full-screen farmer photo hero + Get Started button
app.php              Main app page (login required): advisory form + ranking/results (CREATE)
register.php/login.php/logout.php  Account creation (saved in MySQL `users`, hashed passwords) / login / logout
includes/auth.php    Session auth: current_user(), require_login(), login/logout helpers
database_auth.sql    Migration for existing databases (users table + advisory_records.user_id)
records.php          Search/list saved records (READ) + delete (DELETE)
detail.php           View one record + update notes/status (UPDATE)
app.css / app.js     Styling + client behaviour (hints, confirm-delete, live filter)
demo.html            Static frontend for the Python preview
app.py               Python stdlib server mirroring PHP logic (GET /, POST /api/recommend)
evaluation.py        Computational evaluation (Top-1/Top-3 accuracy)
database.sql         MySQL schema + seed crops + sample record
includes/
  config.example.php Credential template (copy to config.php, git-ignored)
  db.php             PDO connection (fails gracefully to null)
  crops.php          Knowledge base + scoring + validation + advisory builder
  helpers.php        h() output encoding + CSRF helpers
docs/TECHNICAL_REPORT.md  Requirements, design, testing, evaluation, limitations
```

## Data & attribution

Crop facts (seasons, spacing, NPK rates, pests/diseases) summarize general Philippine
agronomy guidance (PhilRice/DA crop guides) rewritten for this project. The Kaggle
Crop Recommendation dataset (see *Kaggle dataset* above) is included in `data/` with its
original values; only its 2 trailing empty columns were dropped. Evaluation profiles for
the expert scoring are synthetic, expert-labelled scenarios created for this project and
are labelled as such (not presented as field observations).

## Limitations & improvements

Weights/scores are expert-assigned, not learned from yield data; profiles evaluated are
few (n=6). Improvements: add soil-test pH/nutrients and area/perennial suitability,
market price & farmer preference ranking, a Municipal Agriculture Office dataset,
and larger validation with real farmer profiles. See the technical report.
