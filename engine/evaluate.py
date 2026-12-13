"""
evaluate.py - offline evaluation of the recommendation engine (Part 9).

How it works (a "time split", per user):
  1. For each SIMULATED user, sort their ratings by date. The newest 20% (at least 5) are the
     TEST set; everything older is the TRAINING set. Real users' ratings (if any) are all training.
  2. Build the recommender using ONLY the training ratings.
  3. A test restaurant counts as RELEVANT if the user rated it 4 or 5.
  4. Ask for the top 10 and measure Precision@10, Recall@10, Hit Rate@10 and NDCG@10.
  5. Do the same for three simple baselines so the numbers mean something:
     random, popularity (best average rating), and content-based only.

Two protocols:
  A  all restaurants the user has not rated (whole of Malaysia)
  B  only the states where the user has ratings (location-aware, like a tourist app that
     already knows where you are)

IMPORTANT: the users and ratings are SIMULATED, so these numbers show how well the engine
recovers the simulation. They are NOT evidence of real tourist satisfaction.

Run from the project root:  python engine/evaluate.py
"""
import math
from pathlib import Path

import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
import numpy as np
import pandas as pd
import pymysql

from data_access import DB, _query, load_all
from recommender import HybridRecommender

K = 10
RELEVANT_MIN = 4          # a test rating of 4 or 5 = the user liked it
TEST_FRACTION = 0.20
MIN_TEST = 5
N_RANDOM_DRAWS = 20
SEED = 42
TARGET_PRECISION, TARGET_RECALL = 0.70, 0.65     # Objective 2 in your proposal
BASE = Path(__file__).resolve().parent.parent

# ---------- 1. load data and split by time ----------
data = load_all()
conn = pymysql.connect(**DB)
ratings = _query(conn, "SELECT user_id, restaurant_id, rating_score, created_at FROM ratings",
                 ["user_id", "restaurant_id", "rating_score", "created_at"])
conn.close()
sim_ids = set(data["users"].loc[data["users"]["is_simulated"] == 1, "id"])

train_parts = [ratings[~ratings["user_id"].isin(sim_ids)]]
test_parts = []
for uid, g in ratings[ratings["user_id"].isin(sim_ids)].sort_values(
        ["user_id", "created_at", "restaurant_id"]).groupby("user_id"):
    n_test = max(MIN_TEST, int(round(len(g) * TEST_FRACTION)))
    if len(g) - n_test < 3:
        continue
    train_parts.append(g.iloc[:-n_test])
    test_parts.append(g.iloc[-n_test:])
train = pd.concat(train_parts)
test = pd.concat(test_parts)
print(f"Training ratings: {len(train)}   Test ratings: {len(test)}   Simulated users tested: {test['user_id'].nunique()}")

# ---------- 2. build the engine on TRAINING ratings only ----------
rest = data["restaurants"]
rec = HybridRecommender(rest, train[["user_id", "restaurant_id", "rating_score"]], data["prefs"])
state_of = dict(zip(rest["id"], rest["state"]))
active_ids = set(rest.loc[rest["is_active"] == 1, "id"])
certified = set(rest.loc[rest["halal_status"] == "halal_certified", "id"])
mean_of = dict(zip(rest["id"], rec.mean_rating))
count_of = dict(zip(rest["id"], rec.n_ratings.values))
rng = np.random.default_rng(SEED)

def metrics(ranked, relevant):
    ranked = ranked[:K]
    hits = [i for i, r in enumerate(ranked) if r in relevant]
    dcg = sum(1.0 / math.log2(i + 2) for i in hits)
    idcg = sum(1.0 / math.log2(i + 2) for i in range(min(len(relevant), K)))
    return dict(precision=len(hits) / K, recall=len(hits) / len(relevant),
                hit_rate=1.0 if hits else 0.0, ndcg=dcg / idcg)

# ---------- 3. evaluate every user ----------
rows = []
for uid, test_u in test.groupby("user_id"):
    relevant = set(test_u.loc[test_u["rating_score"] >= RELEVANT_MIN, "restaurant_id"])
    if not relevant:
        continue                                   # nothing the user liked in the test period
    train_u = set(train.loc[train["user_id"] == uid, "restaurant_id"])
    prefs = data["prefs"][uid]
    visited_states = {state_of[r] for r in ratings.loc[ratings["user_id"] == uid, "restaurant_id"]}

    universe = active_ids - train_u
    if prefs["requires_halal"]:
        universe &= certified
    protocols = {"A: whole catalogue": universe,
                 "B: user's states": {r for r in universe if state_of[r] in visited_states}}

    hybrid_list = rec.recommend(user_id=uid, n=1000)["restaurant_id"].tolist()
    content_list = rec.recommend(prefs=prefs, n=1000)["restaurant_id"].tolist()   # no user_id = content only

    for pname, pool in protocols.items():
        lists = {
            "hybrid (CB + CF)": [r for r in hybrid_list if r in pool],
            "content-based only": [r for r in content_list if r in pool],
            "popularity": sorted(pool, key=lambda r: (-mean_of[r], -count_of[r], r)),
        }
        for method, ranked in lists.items():
            rows.append(dict(protocol=pname, method=method, user_id=uid, **metrics(ranked, relevant)))
        draws = [metrics(list(rng.permutation(sorted(pool))), relevant) for _ in range(N_RANDOM_DRAWS)]
        rows.append(dict(protocol=pname, method="random", user_id=uid,
                         **{m: float(np.mean([d[m] for d in draws])) for m in draws[0]}))

per_user = pd.DataFrame(rows)

# ---------- 4. summarise ----------
order = ["random", "popularity", "content-based only", "hybrid (CB + CF)"]
summary = []
for (pname, method), g in per_user.groupby(["protocol", "method"]):
    row = dict(protocol=pname, method=method, users=len(g))
    for m in ("precision", "recall", "hit_rate", "ndcg"):
        row[m] = g[m].mean()
        row[m + "_ci"] = 1.96 * g[m].std(ddof=1) / math.sqrt(len(g))
    summary.append(row)
summary = pd.DataFrame(summary)
summary["method"] = pd.Categorical(summary["method"], order, ordered=True)
summary = summary.sort_values(["protocol", "method"])

print()
for pname, g in summary.groupby("protocol"):
    print("=" * 78)
    print(f"Protocol {pname}   (users evaluated: {int(g['users'].iloc[0])}, K = {K})")
    print(f"{'method':<22}{'Precision@10':>14}{'Recall@10':>12}{'HitRate@10':>12}{'NDCG@10':>10}")
    for r in g.itertuples():
        print(f"{r.method:<22}{r.precision:>8.3f} ±{r.precision_ci:.3f}{r.recall:>7.3f} ±{r.recall_ci:.3f}"
              f"{r.hit_rate:>8.3f}{r.ndcg:>10.3f}")
    h = g[g["method"] == "hybrid (CB + CF)"].iloc[0]
    print(f"Proposal targets: precision >= {TARGET_PRECISION:.2f}, recall >= {TARGET_RECALL:.2f}  ->  "
          f"precision {'MET' if h.precision >= TARGET_PRECISION else 'NOT MET'}, "
          f"recall {'MET' if h.recall >= TARGET_RECALL else 'NOT MET'}")
print("=" * 78)
print("(± is a 95% interval across users.  Simulated data: see the note at the top of evaluate.py)")

# ---------- 5. save tables and a chart ----------
out = BASE / "data"
summary.to_csv(out / "evaluation_results.csv", index=False)
per_user.to_csv(out / "evaluation_per_user.csv", index=False)

fig, axes = plt.subplots(1, 2, figsize=(11, 4.2), sharey=True)
for ax, (metric, target, title) in zip(axes, [("precision", TARGET_PRECISION, "Precision@10"),
                                               ("recall", TARGET_RECALL, "Recall@10")]):
    width = 0.2
    for j, method in enumerate(order):
        vals = [summary[(summary.protocol == p) & (summary.method == method)][metric].iloc[0]
                for p in sorted(summary.protocol.unique())]
        ax.bar(np.arange(len(vals)) + j * width, vals, width, label=method)
    ax.axhline(target, color="red", linestyle="--", linewidth=1, label=f"proposal target ({target:.2f})")
    ax.set_xticks(np.arange(2) + 1.5 * width)
    ax.set_xticklabels(sorted(summary.protocol.unique()))
    ax.set_ylim(0, 1)
    ax.set_title(title + "  (simulated data)")
axes[0].set_ylabel("score")
axes[1].legend(fontsize=8, loc="upper right")
plt.tight_layout()
plt.savefig(out / "evaluation_chart.png", dpi=150)
print("Saved data/evaluation_results.csv, data/evaluation_per_user.csv, data/evaluation_chart.png")
