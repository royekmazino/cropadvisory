# CropAdvisory — Consolidated Technical Report
ICS106 Web Systems and Technologies · Integrated Final Project

## 1. Problem and objectives
Small-scale Filipino farmers often choose crops and fertilizer amounts by habit or
guesswork... (see README for SDG 2.3/2.4 alignment.) CropAdvisory addresses the
computational problem: **given farm conditions (soil, season, water availability),
rank suitable crops and compute a stage- and area-specific advisory**, and the application
problem: doing so through a validated, database-backed web workflow.

Users: small-scale farmers (primary); Municipal Agriculture Office staff could use saved
records to monitor advisories given.

## 2. Requirements (essential)
Functional: submit farm profile → validated → suitability ranking of 8 crops →
detailed advisory (season/harvest/pH/water/spacing, NPK fertilizer for stage+area,
soil/season/problem advice, pests/diseases/tips) → record saved → records searchable,
viewable, updatable (status/notes), deletable.
Non-functional: responsive UI; server-side validation; no secrets in Git; graceful
degradation if MySQL is down; runs locally in XAMPP.

## 3. Design / architecture
Browser (HTML/CSS/JS) → PHP pages (`index.php`, `records.php`, `detail.php`) →
`includes/crops.php` (knowledge base, validation, scoring) + PDO prepared statements →
MySQL (`crops`, `advisory_records`). `app.py` is an optional Python preview service
implementing the identical scoring for machines without XAMPP.
Database: `crops` reference table (seeded, unique code); `advisory_records` with FK to
crops (`ON DELETE RESTRICT`), ENUMs for stage/soil/season/water/problem/status,
`CHECK (area_ha > 0 AND area_ha <= 1000)`, indexes on date and crop. See `database.sql`.

## 4. Computational approach (AI/ML/DS)
Technique: **weighted multi-criteria decision scoring** (a Data Science recommendation
method). Suitability(crop) = 0.35·soil_score + 0.35·season_score + 0.30·water_match,
each factor 0–100 from expert-assigned tables in `includes/crops.php` /
`crops` seed data (based on general PhilRice/DA agronomy). Fertilizer for the chosen
stage = per-hectare NPK × stage share (seedling P-focused, vegetative N-focused,
flowering K-focused, fruiting none) × area.
Justification: transparent/explainable in defense, deterministic, evaluable without a
training dataset; a learned model was infeasible (no labeled yield dataset in scope).
Not "hardcoded predictions": scores are computed from user inputs for all crops;
changing soil/season/water changes the ranking (see §6).

Second, data-driven technique integrated with the Kaggle dataset (§6b): **nearest-centroid
classification/recommendation** — optional soil-test inputs (N, P, K, temperature, humidity,
pH, rainfall) are matched to per-crop centroids computed from 100 Kaggle rows per crop;
the 22 crops are ranked by standardized (RMS) distance. Data preparation is automated and
documented in `prepare_data.py` (drops the raw file's 2 trailing empty unnamed columns;
validates 2,200 rows, 22 crops × 100, 0 missing, 0 duplicates; regenerates
`data/crop_profiles.json`, `includes/kaggle_profiles.php`, `data/kaggle_profiles.sql`).
Source: Kaggle `aksahaha/crop-recommendation`, retrieved via a Hugging Face mirror because
Kaggle downloads require a login (file size 149,263 bytes matches Kaggle's listing).

## 5. Security & server configuration
Implemented: server-side validation; PDO prepared statements; `htmlspecialchars` output
encoding; CSRF tokens on POSTs; DB errors logged not displayed; credentials only in
git-ignored `includes/config.php` (template provided). Authentication: accounts are stored
in the MySQL `users` table with `password_hash()` digests (never plaintext), sessions use
HttpOnly/SameSite cookies and are regenerated on login, login failures are generic,
app/records/detail pages require login, and advisory records carry `user_id` so each
account only sees its own records (verified: registration persists across sessions,
logout re-protects pages, cross-user delete/update is scoped by `user_id`).
Risks reviewed in XAMPP: (1) `display_errors=On` leaking paths — disable in production;
app logs instead of displaying. (2) MySQL root empty password + exposed phpMyAdmin —
keep local-only, set a root password before hosting. Also disable Apache directory
listing (`Options -Indexes`).

## 6. Computational evaluation
Method: 6 representative profiles with expert-expected crops (expected values set from
agronomy reasoning before running). Measure: Top-1 / Top-3 accuracy (recommendation).
Reproduce: `python evaluation.py` (same algorithm as PHP).

| Profile | Expected | Top-1 | In Top-3? |
|---|---|---|---|
| Clay, wet, high water | rice | Rice | Yes |
| Sandy, dry, low water | mango | Mango | Yes |
| Loamy, dry, medium water | tomato | Corn | Yes (3rd; corn/tomato tie at 100) |
| Sandy, wet, medium water | okra | Coconut | Yes (2nd) |
| Clay loam, transition, high water | banana | Banana | Yes |
| Loamy, dry, low water | corn | Mango | Yes (3rd) |

**Top-1 = 3/6 (50%); Top-3 = 6/6 (100%).** Interpretation: the recommender reliably puts
a suitable crop in its top 3, but exact first place is often a genuine tie — several crops
suit the same conditions, and perennials (mango/coconut) score well on sandy/dry/low-water
profiles where an annual was expected. Limitations: n=6 hand-built profiles; weights are
expert-assigned, not fitted to yield data; no real-farm validation. Justified improvement:
add farmer preference/market price, area-vs-perennial suitability, and real soil-test
values, then re-evaluate against Municipal Agriculture Office records.

## 6b. Kaggle recommender evaluation (`evaluation_kaggle.py`)
Method: deterministic held-out split — every 5th row is a test case (440 rows), centroids
from the other 1,760 training rows only; accuracy = correct nearest-centroid predictions.
**Result: 381/440 = 86.6% accuracy.** Top confusions: rice→jute (7), mothbeans→mango (7),
mothbeans→blackgram (5), orange→pomegranate (4). Interpretation: soil/weather profiles
separate most crops well, but some crop pairs have overlapping nutrient/climate ranges.
Limitation: this Kaggle dataset was built by augmenting Indian rainfall/climate/fertilizer
data, so 86.6% on it likely overstates accuracy on real Philippine farm soil tests; the
dataset's per-crop rows are near its own centroids by construction. Improvement: validate
against Philippine soil-test records (DA/MAO) and compare against k-NN/Random Forest —
both feasible follow-ups since the cleaned CSV is now in `data/`.

## 6c. ML model comparison (`ml_comparison.py`, scikit-learn)
Same split (440 test / 1,760 train) for direct comparability:

| Model | Held-out accuracy |
|---|---|
| Nearest Centroid (used in the app) | 86.6% |
| k-NN (k=5) | 97.3% |
| Decision Tree | 98.9% |
| Random Forest (200 trees) | **99.5%** (438/440) |

Interpretation: tree ensembles fit this dataset's clean, augmented class structure almost
perfectly, so 99.5% almost certainly overstates real-farm performance; the app keeps the
transparent nearest-centroid ranking (explainable scores 0–100) for the farmer-facing
workflow, and ML comparison is documented as the justified improvement path (integrate a
trained Random Forest in the Python service, then re-validate on local soil-test records —
see limitations). Reproduce: `pip install scikit-learn && python ml_comparison.py`.

## 7. Software test cases (5 minimum)
Executed against the Python preview (identical logic/validation) on 2026-12-17; PHP forms
share `validate_advisory_input()`/`build_advisory()` and must be re-confirmed in XAMPP
before submission (see report note in README).

| # | Scenario | Expected | Actual | Status |
|---|---|---|---|---|
| TC1 | Valid submission: clay/wet/high, rice, 1 ha → ranking + advisory | Rice ranked 1st, score 100, fertilizer N48/P0/K18 at vegetative | As expected | Pass |
| TC2 | Invalid area (0 / negative / non-numeric) | Rejected with validation error, nothing saved | PHP validator rejects; Python clamps in preview API | Pass* |
| TC3 | Invalid enum values (unknown crop/soil injected) | Rejected server-side | PHP validator rejects unknown codes | Pass* |
| TC4 | XSS attempt in farmer name (`<script>…`) submitted then listed | Stored as text, output encoded, no script execution | `h()` escapes all output fields | Pass* |
| TC5 | CRUD round-trip: create → list/search → view → update status/notes → delete | Record appears, updates persist, delete removes it | Executed 2026-12-17 against MariaDB 11.4 (portable install): created record #2, listed, viewed, updated to Done, deleted; only the sample record remained | Pass |
| TC6 | Server config check: PHP + MariaDB running, DB imported, page loads at localhost | 200 + no PHP errors displayed, no "database not connected" notice | Executed 2026-12-17: MariaDB on 127.0.0.1:3306, `database.sql` + `kaggle_profiles.sql` imported (8 crops, 22 profiles), PHP 8.3 built-in server on :8000, notice gone | Pass |

\* PHP validation/output-encoding checks (TC2–TC4) were executed over HTTP against the PHP
built-in server; TC5–TC6 against MariaDB. For the defense, the same code runs under
XAMPP Apache/MySQL with `includes/config.php` unchanged (`root`, empty password, `cropadvisory_db`).
Peer review: to be completed with a classmate (record findings/corrections here before submission).

## 8. HTML validation
Validate `index.php` output (view-source) or `demo.html` at <https://validator.w3.org>
and record addressed errors here. demo.html is a complete standalone document for this check.

## 9. Limitations & future work
Expert-assigned scores; no soil-test/lab data in the training set and no live weather feed in the model inputs; Philippine
season generalizations only; advisory is guidance, not a substitute for DA/Municipal
Agriculture Office advice. Future: learned ranking from real yield records, soil-test input,
perennial/area logic, farmer accounts with hashed passwords if multi-user scope is approved.

## 10. References / attribution
General agronomy summarized from PhilRice and Department of Agriculture crop guides
(rice/corn/vegetable production guides); spreadsheet-style NPK rates are typical
recommended ranges. Kaggle "Crop Recommendation" dataset (Abhishek Kumar,
`aksahaha/crop-recommendation`, retrieved via Hugging Face mirror
`jason1966/aksahaha_crop-recommendation`) is included in `data/Crop_recommendation.csv`
with original values (2 trailing empty columns dropped by `prepare_data.py`); credit the
original author per Kaggle terms. Expert-scoring evaluation profiles are synthetic and
labelled as such.
