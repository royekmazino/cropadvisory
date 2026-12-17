"""Computational evaluation of the CropAdvisory suitability recommender.

Technique: weighted multi-criteria scoring (soil 35% + season 35% + water 30%).
Measure: Top-1 and Top-3 accuracy against expert-expected crops for
representative Philippine farm profiles (expected values written from
general agronomy reasoning BEFORE inspecting scores).

Run:  python evaluation.py
"""
from app import rank_crops

PROFILES = [
    # (name, soil, season, water, expected_top3_candidate)
    ("Lowland wet clay, irrigation available", "clay", "wet", "high", "rice"),
    ("Sandy dry rain-fed upland", "sandy", "dry", "low", "mango"),
    ("Loamy dry, medium water (vegetable plot)", "loamy", "dry", "medium", "tomato"),
    ("Sandy wet, medium water", "sandy", "wet", "medium", "okra"),
    ("Clay-loam transition, high water", "clay_loam", "transition", "high", "banana"),
    ("Loamy dry, low water (rain-fed)", "loamy", "dry", "low", "corn"),
]


def main():
    top1 = top3 = 0
    print(f"{'Profile':52} {'Expected':10} {'Top-1':22} {'Top-3':55} Result")
    print("-" * 145)
    for name, soil, season, water, expected in PROFILES:
        ranking = rank_crops(soil, season, water)
        names = [r["name"] for r in ranking]
        codes = [r["code"] for r in ranking]
        is1, is3 = codes[0] == expected, expected in codes[:3]
        top1 += is1; top3 += is3
        print(f"{name:52} {expected:10} {names[0]:22} {', '.join(names[:3]):55} "
              f"top1={'YES' if is1 else 'no'} top3={'YES' if is3 else 'no'}")
    n = len(PROFILES)
    print("-" * 145)
    print(f"Top-1 accuracy: {top1}/{n} = {top1/n:.0%}")
    print(f"Top-3 accuracy: {top3}/{n} = {top3/n:.0%}")
    print("\nInterpretation/limitations: small hand-picked profile set (n=%d); " % n +
          "weights and per-factor scores are expert-assigned, not learned from "
          "real farm yield data; ties are common when several crops suit the same "
          "conditions. See docs/TECHNICAL_REPORT.md.")


if __name__ == "__main__":
    main()
