"""Evaluation of the Kaggle-data recommender (nearest-centroid classifier).

Method: deterministic split - every 5th row is a test case (440 rows),
centroids are computed from the remaining 1,760 training rows only.
Prediction = crop whose centroid is nearest (features standardized by
training-set std). Measure: classification accuracy on held-out rows.

Run:  python evaluation_kaggle.py
"""
import csv
import math
import statistics
from collections import Counter, defaultdict
from pathlib import Path

FEATURES = ["Nitrogen", "phosphorus", "potassium", "temperature", "humidity", "ph", "rainfall"]
CSV_PATH = Path(__file__).resolve().parent / "data" / "Crop_recommendation.csv"


def dist(a, b, std):
    return math.sqrt(sum(((a[i] - b[i]) / std[i]) ** 2 for i in range(len(a))) / len(a))


def main():
    rows = list(csv.DictReader(open(CSV_PATH, encoding="utf-8")))
    test = [r for i, r in enumerate(rows) if i % 5 == 0]
    train = [r for i, r in enumerate(rows) if i % 5 != 0]
    std = [statistics.pstdev([float(r[f]) for r in train]) for f in FEATURES]
    by = defaultdict(list)
    for r in train:
        by[r["label"]].append([float(r[f]) for f in FEATURES])
    centroids = {c: [statistics.mean(v[i] for v in vals) for i in range(7)] for c, vals in by.items()}

    correct, misses = 0, Counter()
    for r in test:
        x = [float(r[f]) for f in FEATURES]
        pred = min(centroids, key=lambda c: dist(x, centroids[c], std))
        if pred == r["label"]:
            correct += 1
        else:
            misses[(r["label"], pred)] += 1
    print(f"Held-out test rows: {len(test)} (train: {len(train)}, crops: {len(centroids)})")
    print(f"Nearest-centroid accuracy: {correct}/{len(test)} = {correct/len(test):.1%}")
    print("Top confusions (actual -> predicted):")
    for (a, p), n in misses.most_common(8):
        print(f"  {a} -> {p}: {n}")


if __name__ == "__main__":
    main()
