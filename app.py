"""
CROPADVISORY - Crop Advisory System (ICS106 WST Final Project)
Python preview/runner (standard library only, no pip installs needed).

Run:    python app.py
Open:   http://127.0.0.1:5000

NOTE: The graded main application is the PHP/MySQL version (index.php,
includes/, database.sql) for XAMPP. This Python file mirrors the same
knowledge base and suitability-scoring logic so the project can also be
previewed on any machine with only Python installed.
"""

import csv
import json
import math
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path

BASE_DIR = Path(__file__).resolve().parent
HOST = "127.0.0.1"
PORT = 5000

CROPS = {
    "rice": {
        "name": "Rice (Palay)", "scientific": "Oryza sativa",
        "season": "Wet season (Jun-Nov) main crop; irrigated dry season also possible",
        "harvest_days": "110-130 days", "ph": "5.5 - 6.5", "temperature": "25-35 C",
        "water": "Needs standing water 2-5 cm during vegetative stage", "spacing": "20 x 20 cm",
        "npk_per_ha": {"N": 120, "P": 60, "K": 60},
        "water_demand": "high",
        "soil_scores": {"loamy": 85, "clay": 100, "sandy": 40, "clay_loam": 95},
        "season_scores": {"wet": 100, "dry": 80, "transition": 85},
        "pests": ["Brown planthopper", "Stem borer", "Rice black bug"],
        "diseases": ["Blast", "Bacterial leaf blight", "Tungro virus"],
        "tips": ["Level the field well for uniform water", "Use certified NSIC seed varieties", "Drain field 2 weeks before harvest"],
    },
    "corn": {
        "name": "Corn (Mais)", "scientific": "Zea mays",
        "season": "Dry season (Nov-Feb) and wet season (Jun-Aug) planting",
        "harvest_days": "90-120 days", "ph": "5.5 - 7.0", "temperature": "21-30 C",
        "water": "Moderate; critical at silking stage", "spacing": "75 x 25 cm",
        "npk_per_ha": {"N": 120, "P": 60, "K": 40},
        "water_demand": "medium",
        "soil_scores": {"loamy": 100, "clay": 70, "sandy": 75, "clay_loam": 90},
        "season_scores": {"wet": 75, "dry": 100, "transition": 85},
        "pests": ["Corn earworm", "Fall armyworm", "Cutworm"],
        "diseases": ["Downy mildew", "Leaf blight", "Smut"],
        "tips": ["Side-dress nitrogen at 30 and 60 days after planting", "Avoid waterlogging"],
    },
    "tomato": {
        "name": "Tomato (Kamatis)", "scientific": "Solanum lycopersicum",
        "season": "Dry season (Oct-Jan) best; year-round with support",
        "harvest_days": "70-90 days from transplanting", "ph": "6.0 - 6.8", "temperature": "20-30 C",
        "water": "Regular deep watering; avoid wetting leaves", "spacing": "50 x 60 cm, trellised",
        "npk_per_ha": {"N": 90, "P": 60, "K": 90},
        "water_demand": "medium",
        "soil_scores": {"loamy": 100, "clay": 60, "sandy": 85, "clay_loam": 90},
        "season_scores": {"wet": 45, "dry": 100, "transition": 70},
        "pests": ["Fruit borer", "Aphids", "Whitefly"],
        "diseases": ["Bacterial wilt", "Early blight", "Damping-off"],
        "tips": ["Stake plants early", "Mulch to prevent soil-splash diseases", "Rotate with non-solanaceous crops"],
    },
    "banana": {
        "name": "Banana (Saging)", "scientific": "Musa spp.",
        "season": "Plant at start of rainy season (Jun-Jul)",
        "harvest_days": "9-12 months", "ph": "5.5 - 6.5", "temperature": "26-30 C",
        "water": "High; at least 25 mm/week", "spacing": "3 x 3 m",
        "npk_per_ha": {"N": 200, "P": 50, "K": 300},
        "water_demand": "high",
        "soil_scores": {"loamy": 100, "clay": 85, "sandy": 60, "clay_loam": 90},
        "season_scores": {"wet": 95, "dry": 75, "transition": 90},
        "pests": ["Banana weevil", "Nematodes", "Thrips"],
        "diseases": ["Panama disease", "Sigatoka leaf spot", "Moko disease"],
        "tips": ["Use clean tissue-cultured seedlings", "Remove infected plants immediately"],
    },
    "mango": {
        "name": "Mango (Mangga)", "scientific": "Mangifera indica",
        "season": "Flowering induced Nov-Feb (dry, cool nights)",
        "harvest_days": "120-150 days from flowering", "ph": "5.5 - 7.5", "temperature": "24-30 C",
        "water": "Low-moderate; dry spell before flowering helps induce blooms", "spacing": "8-10 x 8-10 m",
        "npk_per_ha": {"N": 100, "P": 50, "K": 100},
        "water_demand": "low",
        "soil_scores": {"loamy": 95, "clay": 75, "sandy": 100, "clay_loam": 85},
        "season_scores": {"wet": 50, "dry": 100, "transition": 80},
        "pests": ["Mango hopper", "Fruit fly", "Mealybugs"],
        "diseases": ["Anthracnose", "Powdery mildew", "Stem-end rot"],
        "tips": ["Bag fruits to prevent fruit fly", "Prune after harvest"],
    },
    "coconut": {
        "name": "Coconut (Niyog)", "scientific": "Cocos nucifera",
        "season": "Plant at onset of rains (Jun-Aug)",
        "harvest_days": "6-7 years to first harvest, then year-round", "ph": "5.0 - 8.0", "temperature": "27-30 C",
        "water": "Moderate; tolerant to short drought once established", "spacing": "7-9 x 7-9 m (triangular)",
        "npk_per_ha": {"N": 150, "P": 50, "K": 200},
        "water_demand": "low",
        "soil_scores": {"loamy": 90, "clay": 80, "sandy": 100, "clay_loam": 80},
        "season_scores": {"wet": 85, "dry": 85, "transition": 90},
        "pests": ["Rhinoceros beetle", "Coconut scale insect"],
        "diseases": ["Lethal yellowing", "Bud rot", "Leaf blight"],
        "tips": ["Remove beetles from crown regularly", "Plant cover crops between rows"],
    },
    "eggplant": {
        "name": "Eggplant (Talong)", "scientific": "Solanum melongena",
        "season": "Year-round; best in dry season (Nov-Feb)",
        "harvest_days": "60-80 days from transplanting", "ph": "5.5 - 6.5", "temperature": "21-30 C",
        "water": "Keep soil consistently moist", "spacing": "50 x 60 cm",
        "npk_per_ha": {"N": 90, "P": 60, "K": 60},
        "water_demand": "medium",
        "soil_scores": {"loamy": 100, "clay": 65, "sandy": 85, "clay_loam": 90},
        "season_scores": {"wet": 55, "dry": 100, "transition": 75},
        "pests": ["Fruit & shoot borer", "Aphids", "Leafhopper"],
        "diseases": ["Bacterial wilt", "Phomopsis blight"],
        "tips": ["Use wilt-resistant varieties in problem areas", "Harvest young fruits frequently"],
    },
    "okra": {
        "name": "Okra", "scientific": "Abelmoschus esculentus",
        "season": "Warm months; sow Feb-Jun and Aug-Oct",
        "harvest_days": "45-60 days", "ph": "6.0 - 6.8", "temperature": "24-35 C",
        "water": "Moderate; critical at flowering", "spacing": "40 x 30 cm",
        "npk_per_ha": {"N": 60, "P": 40, "K": 40},
        "water_demand": "medium",
        "soil_scores": {"loamy": 100, "clay": 70, "sandy": 90, "clay_loam": 85},
        "season_scores": {"wet": 70, "dry": 95, "transition": 85},
        "pests": ["Fruit borer", "Aphids", "Whitefly"],
        "diseases": ["Yellow vein mosaic virus", "Powdery mildew"],
        "tips": ["Harvest every 2-3 days", "Soak seeds overnight before sowing"],
    },
}

# Water-availability match score by crop water demand
WATER_MATCH = {
    "high":   {"low": 30, "medium": 60, "high": 100},
    "medium": {"low": 55, "medium": 100, "high": 90},
    "low":    {"low": 100, "medium": 90, "high": 70},
}
WEIGHTS = {"soil": 0.35, "season": 0.35, "water": 0.30}

STAGE_FACTOR = {
    "seedling":   {"label": "Seedling / Early growth", "N": 0.4, "P": 1.0, "K": 0.3,
                   "advice": "Focus on phosphorus for root development. Apply basal fertilizer before/at transplanting."},
    "vegetative": {"label": "Vegetative (leaf growth)", "N": 0.4, "P": 0.0, "K": 0.3,
                   "advice": "Apply nitrogen now for canopy growth. Side-dress/broadcast before rain or irrigation."},
    "flowering":  {"label": "Flowering", "N": 0.2, "P": 0.0, "K": 0.4,
                   "advice": "Shift to potassium for flowering/fruit set. Avoid excess nitrogen."},
    "fruiting":   {"label": "Fruiting / Maturity", "N": 0.0, "P": 0.0, "K": 0.0,
                   "advice": "Little to no fertilizer now. Focus on consistent water and timely harvest."},
}

SOIL_ADVICE = {
    "loamy": "Loamy soil is ideal for most crops. Maintain with compost/manure.",
    "clay": "Clay holds water/nutrients but drains poorly. Add organic matter, use raised beds, avoid working wet clay.",
    "sandy": "Sandy soil drains fast and leaches nutrients. Fertilize in smaller frequent doses; add compost.",
    "clay_loam": "Clay loam is good but can compact. Add organic matter; avoid heavy equipment when wet.",
}
SEASON_ADVICE = {
    "wet": "Wet season (tag-ulan, Jun-Nov): open drainage canals, watch fungal diseases, avoid fertilizing right before heavy rain.",
    "dry": "Dry season (tag-araw, Dec-May): irrigate early morning/late afternoon, mulch to conserve moisture.",
    "transition": "Transition months: weather is erratic - check forecasts daily and be ready to irrigate or drain.",
}
PROBLEM_ADVICE = {
    "none": "No problem reported. Inspect leaves (incl. undersides) twice a week and keep a farm logbook.",
    "pests": "Pests: identify first; start with neem/chili-garlic spray, sticky traps, handpicking; conserve beneficial insects. Use DA-registered pesticide at label dose with PPE only if severe, observing pre-harvest interval.",
    "disease": "Disease: remove and destroy infected plants (do not compost), improve spacing/airflow, avoid overhead watering, rotate crops next season.",
    "yellowing": "Yellow leaves = nitrogen deficiency OR overwatering. Check soil moisture first, then side-dress nitrogen if dry and older leaves yellow first.",
    "wilting": "Wilting in moist soil suggests bacterial wilt/root problems. Remove wilted plants with roots, disinfect tools, plant resistant varieties next season.",
    "low_yield": "Low-yield checklist: seed quality, spacing, planting date, soil-test nutrients, water stress at flowering, unmanaged pests at flowering/fruiting.",
}


def suitability_score(crop, soil, season, water):
    return round(
        WEIGHTS["soil"] * crop["soil_scores"].get(soil, 50)
        + WEIGHTS["season"] * crop["season_scores"].get(season, 50)
        + WEIGHTS["water"] * WATER_MATCH[crop["water_demand"]].get(water, 60), 1)


def rating(score):
    if score >= 80: return "Highly suitable"
    if score >= 60: return "Moderately suitable"
    if score >= 40: return "Marginally suitable"
    return "Not suitable"


def rank_crops(soil, season, water):
    ranked = []
    for key, crop in CROPS.items():
        s = suitability_score(crop, soil, season, water)
        ranked.append({"code": key, "name": crop["name"], "score": s, "rating": rating(s)})
    return sorted(ranked, key=lambda r: (-r["score"], r["name"]))


def build_recommendation(data):
    crop_key = str(data.get("crop") or "rice").lower()
    stage_key = str(data.get("stage") or "vegetative").lower()
    soil_key = str(data.get("soil") or "loamy").lower()
    season_key = str(data.get("season") or "dry").lower()
    water_key = str(data.get("water") or "medium").lower()
    problem_key = str(data.get("problem") or "none").lower()
    try:
        area = min(max(float(data.get("area_ha") or 1.0), 0.01), 1000)
    except (TypeError, ValueError):
        area = 1.0
    if crop_key not in CROPS: crop_key = "rice"
    if stage_key not in STAGE_FACTOR: stage_key = "vegetative"
    if soil_key not in SOIL_ADVICE: soil_key = "loamy"
    if season_key not in SEASON_ADVICE: season_key = "dry"
    if water_key not in WATER_MATCH["high"]: water_key = "medium"
    if problem_key not in PROBLEM_ADVICE: problem_key = "none"

    crop, stage = CROPS[crop_key], STAGE_FACTOR[stage_key]
    npk = {k: round(v * stage[k] * area, 1) for k, v in crop["npk_per_ha"].items()}
    ranking = rank_crops(soil_key, season_key, water_key)
    return {
        "ranking": ranking,
        "crop_key": crop_key, "crop": crop, "stage_label": stage["label"],
        "stage_advice": stage["advice"], "soil_advice": SOIL_ADVICE[soil_key],
        "season_advice": SEASON_ADVICE[season_key], "problem_advice": PROBLEM_ADVICE[problem_key],
        "area_ha": area, "fertilizer_kg_this_stage": npk,
        "chosen_score": next(r["score"] for r in ranking if r["code"] == crop_key),
        "chosen_rating": next(r["rating"] for r in ranking if r["code"] == crop_key),
        "fertilizer_note": (f"For {area:g} ha at {stage['label']}: approx. N {npk['N']} kg, "
                            f"P2O5 {npk['P']} kg, K2O {npk['K']} kg. Convert to 50-kg bags of your "
                            "fertilizer (e.g. urea 46-0-0, complete 14-14-14); confirm with a soil test if possible."),
    }


# --- Kaggle dataset-based recommender (nearest centroid) -------------------
# Profiles are generated by prepare_data.py from data/Crop_recommendation.csv
# (Kaggle "Crop Recommendation", 2,200 rows / 22 crops). Held-out accuracy
# of this method: 86.6% (381/440) - see evaluation_kaggle.py.
KAGGLE_FEATURES = ["Nitrogen", "phosphorus", "potassium", "temperature", "humidity", "ph", "rainfall"]
try:
    KAGGLE_PROFILES = json.loads((BASE_DIR / "data" / "crop_profiles.json").read_text(encoding="utf-8"))
except Exception:
    KAGGLE_PROFILES = None


def kaggle_rank(features: dict):
    """Rank Kaggle crops by standardized distance to each crop centroid."""
    if not KAGGLE_PROFILES:
        return None
    std = [KAGGLE_PROFILES["global"][f]["std"] for f in KAGGLE_FEATURES]
    x = [float(features[f]) for f in KAGGLE_FEATURES]
    ranked = []
    for crop, p in KAGGLE_PROFILES["crops"].items():
        mean = [p["mean"][f] for f in KAGGLE_FEATURES]
        d = math.sqrt(sum(((x[i] - mean[i]) / std[i]) ** 2 for i in range(7)) / 7)
        ranked.append({"label": crop, "distance": round(d, 3), "score": round(100 / (1 + d), 1)})
    return sorted(ranked, key=lambda r: (r["distance"], r["label"]))


# Random Forest model (optional, needs scikit-learn): trained lazily on
# first use from data/Crop_recommendation.csv. Held-out accuracy 99.5%
# (see ml_comparison.py). If sklearn is unavailable, /api/ml returns 503
# and the centroid recommender (/api/kaggle) remains fully functional.
_ML_MODEL = None
_ML_TRIED = False


def ml_model():
    global _ML_MODEL, _ML_TRIED
    if _ML_TRIED:
        return _ML_MODEL
    _ML_TRIED = True
    try:
        from sklearn.ensemble import RandomForestClassifier
        rows = list(csv.DictReader(open(BASE_DIR / "data" / "Crop_recommendation.csv", encoding="utf-8")))
        X = [[float(r[f]) for f in KAGGLE_FEATURES] for r in rows]
        y = [r["label"] for r in rows]
        m = RandomForestClassifier(n_estimators=200, random_state=42, n_jobs=-1)
        m.fit(X, y)
        _ML_MODEL = m
        print("Random Forest model trained on Kaggle data (2,200 rows).")
    except Exception as e:
        print(f"ML model unavailable ({e}); install with: pip install scikit-learn")
        _ML_MODEL = None
    return _ML_MODEL


STATIC_FILES = {"/": "demo.html", "/index.html": "demo.html", "/demo.html": "demo.html",
                "/app.css": "app.css", "/app.js": "app.js",
                "/assets/hero-farmers.jpg": "assets/hero-farmers.jpg",
                "/assets/farmer-field.jpg": "assets/farmer-field.jpg",
                "/assets/farmer-harvest.jpg": "assets/farmer-harvest.jpg"}
MIME = {".html": "text/html", ".css": "text/css", ".js": "application/javascript", ".jpg": "image/jpeg"}


class Handler(BaseHTTPRequestHandler):
    def log_message(self, fmt, *args):
        print(f"{self.address_string()} - {fmt % args}")

    def _json(self, payload, status=200):
        body = json.dumps(payload).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers(); self.wfile.write(body)

    def do_GET(self):
        path = self.path.split("?")[0]
        if path.startswith("/assets/"):
            fp = (BASE_DIR / path.lstrip("/")).resolve()
            assets_root = (BASE_DIR / "assets").resolve()
            mime = {".jpg": "image/jpeg", ".js": "application/javascript", ".css": "text/css",
                    ".woff2": "font/woff2", ".svg": "image/svg+xml"}.get(fp.suffix, "application/octet-stream")
            if fp.is_file() and assets_root in fp.parents:
                body = fp.read_bytes()
                self.send_response(200)
                self.send_header("Content-Type", mime)
                self.send_header("Content-Length", str(len(body)))
                self.end_headers(); self.wfile.write(body); return
            self.send_error(404); return
        if path == "/api/crops":
            self._json({"crops": CROPS}); return
        if path in STATIC_FILES:
            fp = BASE_DIR / STATIC_FILES[path]
            if not fp.exists(): self.send_error(404); return
            body = fp.read_bytes()
            self.send_response(200)
            self.send_header("Content-Type", MIME.get(fp.suffix, "text/plain") + "; charset=utf-8")
            self.send_header("Content-Length", str(len(body)))
            self.end_headers(); self.wfile.write(body); return
        self.send_error(404)

    def do_POST(self):
        path = self.path.split("?")[0]
        if path not in ("/api/advisory", "/api/recommend", "/api/kaggle", "/api/ml"):
            self.send_error(404); return
        try:
            n = int(self.headers.get("Content-Length", 0))
            data = json.loads((self.rfile.read(n) if n else b"{}").decode("utf-8") or "{}")
        except Exception:
            data = {}
        if path == "/api/ml":
            model = ml_model()
            if model is None:
                self._json({"error": "Random Forest unavailable (scikit-learn not installed). The centroid recommender at /api/kaggle still works."}, 503)
            else:
                try:
                    x = [[float(data[f]) for f in KAGGLE_FEATURES]]
                    pred = str(model.predict(x)[0])
                    proba = model.predict_proba(x)[0]
                    top5 = [{"label": str(c), "probability": round(float(p), 4)}
                            for c, p in sorted(zip(model.classes_, proba), key=lambda t: -t[1])[:5]]
                    self._json({"prediction": pred, "top5": top5,
                                "model": "RandomForestClassifier (200 trees) trained on all 2,200 dataset rows; held-out accuracy 99.5% (ml_comparison.py)"})
                except Exception:
                    self._json({"error": "Invalid numeric inputs for ML prediction."}, 400)
            return
        if path == "/api/kaggle":
            try:
                ranking = kaggle_rank(data)
            except Exception:
                ranking = None
            if ranking is None:
                self._json({"error": "Kaggle profiles not loaded (run prepare_data.py) or invalid numeric inputs."}, 400)
            else:
                self._json({"ranking": ranking, "source": "Kaggle Crop Recommendation dataset (2,200 rows, 22 crops), nearest-centroid"})
            return
        self._json(build_recommendation(data))


def main():
    server = ThreadingHTTPServer((HOST, PORT), Handler)
    print("=" * 55)
    print("  CROPADVISORY (Python preview) is running!")
    print(f"  Open in browser:  http://{HOST}:{PORT}")
    print("  Main graded app:  index.php via XAMPP (see README.md)")
    print("  Press CTRL+C to stop.")
    print("=" * 55)
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print("\nStopped.")


if __name__ == "__main__":
    main()
