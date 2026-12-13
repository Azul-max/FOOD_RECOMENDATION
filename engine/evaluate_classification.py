"""
evaluate_classification.py - Protocol C: "will this user like this restaurant?"

For every held-out (test) rating the engine must say LIKE or NOT LIKE (liked = rating 4 or 5).
This matches the precision / recall wording of Objective 2 in the proposal.

To avoid tuning on the test data, each user's ratings are split by time into
  oldest 60% = train,  next 20% = validation,  newest 20% = test.
The score threshold for each method is chosen on the VALIDATION part (best F1), then applied
once to the TEST part.  AUC does not need a threshold and is the fairest single number.

Methods: predict-everything-liked, popularity (Bayesian average rating), content-based only,
hybrid (CB + CF). Scores the engine drops (below 0.30 etc.) count as 0.

IMPORTANT: users and ratings are SIMULATED. Results show how well the engine recovers the
simulation, not real tourist satisfaction.

Run from the project root:  python engine/evaluate_classification.py
"""
import math
from pathlib import Path

import numpy as np
import pandas as pd
import pymysql
from sklearn.metrics import precision_recall_curve, roc_auc_score

from data_access import DB, _query, load_all
from recommender import HybridRecommender

LIKE_MIN = 4
TEST_FRAC = VAL_FRAC = 0.20
MIN_BLOCK = 5
N_BOOT = 500
SEED = 42
TARGET_PRECISION, TARGET_RECALL = 0.70, 0.65
BASE = Path(__file__).resolve().parent.parent

data = load_all()
rest, prefs = data["restaurants"], data["prefs"]
conn = pymysql.connect(**DB)
ratings = _query(conn, "SELECT user_id, restaurant_id, rating_score, created_at FROM ratings",
                 ["user_id", "restaurant_id", "rating_score", "created_at"])
conn.close()
sim_ids = set(data["users"].loc[data["users"]["is_simulated"] == 1, "id"])

# ---------- 1. split each simulated user's ratings by time ----------
core, val, test = [ratings[~ratings["user_id"].isin(sim_ids)]], [], []
for uid, g in ratings[ratings["user_id"].isin(sim_ids)].sort_values(
        ["user_id", "created_at", "restaurant_id"]).groupby("user_id"):
    n = len(g)
    n_test = max(MIN_BLOCK, round(n * TEST_FRAC))
    n_val = max(MIN_BLOCK, round(n * VAL_FRAC))
    if n - n_test - n_val < 3:
        continue
    core.append(g.iloc[: n - n_test - n_val])
    val.append(g.iloc[n - n_test - n_val: n - n_test])
    test.append(g.iloc[n - n_test:])
core, val, test = pd.concat(core), pd.concat(val), pd.concat(test)
print(f"Train {len(core)}  |  Validation {len(val)}  |  Test {len(test)} ratings "
      f"({test['user_id'].nunique()} simulated users)")

# ---------- 2. score (user, restaurant) pairs with each method ----------
def score_pairs(train_ratings, pairs):
    rec = HybridRecommender(rest, train_ratings[["user_id", "restaurant_id", "rating_score"]], prefs)
    gm = train_ratings["rating_score"].mean()
    agg = train_ratings.groupby("restaurant_id")["rating_score"].agg(["sum", "count"])
    rows = []
    for uid, g in pairs.groupby("user_id"):
        hyb = rec.recommend(user_id=uid, n=1000).set_index("restaurant_id")["score"]
        con = rec.recommend(prefs=prefs[uid], n=1000).set_index("restaurant_id")["score"]
        for r in g.itertuples():
            s, c = (agg.loc[r.restaurant_id, "sum"], agg.loc[r.restaurant_id, "count"]) \
                if r.restaurant_id in agg.index else (0.0, 0)
            rows.append(dict(user_id=uid, restaurant_id=r.restaurant_id,
                             liked=int(r.rating_score >= LIKE_MIN),
                             hybrid=float(hyb.get(r.restaurant_id, 0.0)),
                             content=float(con.get(r.restaurant_id, 0.0)),
                             popularity=(s + 3 * gm) / (c + 3)))          # Bayesian average
    return pd.DataFrame(rows)

val_scores = score_pairs(core, val)
test_scores = score_pairs(pd.concat([core, val]), test)
methods = {"popularity": "popularity", "content-based only": "content", "hybrid (CB + CF)": "hybrid"}

# ---------- 3. choose a threshold on VALIDATION, apply it to TEST ----------
def best_threshold(y, s):
    p, r, t = precision_recall_curve(y, s)
    f1 = 2 * p[:-1] * r[:-1] / np.maximum(p[:-1] + r[:-1], 1e-12)
    return float(t[int(np.argmax(f1))])

def prf(y, pred):
    tp = int(((pred == 1) & (y == 1)).sum())
    fp = int(((pred == 1) & (y == 0)).sum())
    fn = int(((pred == 0) & (y == 1)).sum())
    p = tp / (tp + fp) if tp + fp else 0.0
    r = tp / (tp + fn) if tp + fn else 0.0
    return p, r, (2 * p * r / (p + r) if p + r else 0.0)

def user_auc(df, col):
    """Average AUC computed inside each user's own ratings (users who have both liked and disliked)."""
    vals = [roc_auc_score(g["liked"], g[col]) for _, g in df.groupby("user_id") if g["liked"].nunique() > 1]
    return float(np.mean(vals)) if vals else float("nan")

def evaluate(df, thresholds):
    out = {"predict everything liked": dict(auc=0.5, user_auc=0.5, **dict(zip(("precision", "recall", "f1"),
                                            prf(df["liked"].values, np.ones(len(df), dtype=int)))), thr=float("nan"))}
    for name, col in methods.items():
        y, s = df["liked"].values, df[col].values
        p, r, f = prf(y, (s >= thresholds[name]).astype(int))
        out[name] = dict(auc=roc_auc_score(y, s) if len(set(y)) > 1 else float("nan"),
                         user_auc=user_auc(df, col), precision=p, recall=r, f1=f, thr=thresholds[name])
    return out

thresholds = {name: best_threshold(val_scores["liked"].values, val_scores[col].values)
              for name, col in methods.items()}
point = evaluate(test_scores, thresholds)

# ---------- 4. 95% intervals: resample USERS (their ratings are not independent) ----------
rng = np.random.default_rng(SEED)
users = test_scores["user_id"].unique()
by_user = {u: g for u, g in test_scores.groupby("user_id")}
boot = {m: {k: [] for k in ("auc", "user_auc", "precision", "recall")} for m in point}
for _ in range(N_BOOT):
    sample = pd.concat([by_user[u] for u in rng.choice(users, size=len(users), replace=True)])
    if sample["liked"].nunique() < 2:
        continue
    res = evaluate(sample, thresholds)
    for m in res:
        for k in boot[m]:
            boot[m][k].append(res[m][k])
def ci(m, k):
    lo, hi = np.nanpercentile(boot[m][k], [2.5, 97.5])
    return f"[{lo:.2f}-{hi:.2f}]"

# ---------- 5. print and save ----------
base_rate = test_scores["liked"].mean()
print(f"\nTest pairs: {len(test_scores)}   share the user liked: {base_rate:.2f}")
print("Thresholds were chosen on the validation part only.\n")
print(f"{'method':<26}{'AUC':>5} {'AUC per user':>13} {'95% CI':<13}{'Precision':>10}  {'Recall':>7}  {'F1':>5}")
rows = []
for m, v in point.items():
    print(f"{m:<26}{v['auc']:>5.2f} {v['user_auc']:>13.2f} {ci(m, 'user_auc'):<13}{v['precision']:>10.2f}  "
          f"{v['recall']:>7.2f}  {v['f1']:>5.2f}")
    rows.append(dict(method=m, **v))
h = point["hybrid (CB + CF)"]
print(f"\nProposal targets: precision >= {TARGET_PRECISION:.2f}, recall >= {TARGET_RECALL:.2f}  ->  hybrid: "
      f"precision {'MET' if h['precision'] >= TARGET_PRECISION else 'NOT MET'}, "
      f"recall {'MET' if h['recall'] >= TARGET_RECALL else 'NOT MET'}")
print("AUC = chance that a liked restaurant scores higher than a disliked one (0.5 = coin flip, 1.0 = perfect).")
print("'AUC per user' ranks within each user's own ratings, which is how a recommender is really used.")
print("Compare every method with 'predict everything liked': it already scores precision = the liked share.")
pd.DataFrame(rows).to_csv(BASE / "data" / "evaluation_classification.csv", index=False)
print("Saved data/evaluation_classification.csv")
