"""ML model comparison on the Kaggle Crop Recommendation dataset.

Same deterministic split as evaluation_kaggle.py (every 5th row = test,
440 test / 1,760 train) so results are directly comparable with the
nearest-centroid recommender used in the app (86.6%).

Models: Nearest Centroid, k-NN (k=5), Decision Tree, Random Forest.
Run:  python ml_comparison.py        (requires scikit-learn)
"""
import csv
from pathlib import Path

from sklearn.ensemble import RandomForestClassifier
from sklearn.metrics import accuracy_score, classification_report
from sklearn.neighbors import KNeighborsClassifier, NearestCentroid
from sklearn.pipeline import make_pipeline
from sklearn.preprocessing import StandardScaler
from sklearn.tree import DecisionTreeClassifier

FEATURES = ["Nitrogen", "phosphorus", "potassium", "temperature", "humidity", "ph", "rainfall"]
CSV_PATH = Path(__file__).resolve().parent / "data" / "Crop_recommendation.csv"


def main():
    rows = list(csv.DictReader(open(CSV_PATH, encoding="utf-8")))
    test = [r for i, r in enumerate(rows) if i % 5 == 0]
    train = [r for i, r in enumerate(rows) if i % 5 != 0]
    Xtr = [[float(r[f]) for f in FEATURES] for r in train]
    ytr = [r["label"] for r in train]
    Xte = [[float(r[f]) for f in FEATURES] for r in test]
    yte = [r["label"] for r in test]

    models = {
        "Nearest Centroid (used in app)": make_pipeline(StandardScaler(), NearestCentroid()),
        "k-NN (k=5)": make_pipeline(StandardScaler(), KNeighborsClassifier(n_neighbors=5)),
        "Decision Tree": DecisionTreeClassifier(random_state=42),
        "Random Forest (200 trees)": RandomForestClassifier(n_estimators=200, random_state=42, n_jobs=-1),
    }
    print(f"{'Model':38} {'Accuracy':>10}  ({len(test)} held-out rows)")
    print("-" * 56)
    results = {}
    for name, model in models.items():
        model.fit(Xtr, ytr)
        pred = model.predict(Xte)
        acc = accuracy_score(yte, pred)
        results[name] = (acc, pred, model)
        print(f"{name:38} {acc:>9.1%}")

    best_name = max(results, key=lambda k: results[k][0])
    print(f"\nBest: {best_name} ({results[best_name][0]:.1%})")
    print("\nClassification report (best model, summary):")
    print(classification_report(yte, results[best_name][1], zero_division=0))


if __name__ == "__main__":
    main()
