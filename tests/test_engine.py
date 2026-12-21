"""
test_engine.py - automatic checks for the recommendation engine ("Machine Learning Testing").
Run from the project root:  python tests/test_engine.py
Uses the real data in MySQL. Prints PASS / FAIL for each check.
"""
import sys
from pathlib import Path

import pandas as pd

sys.path.insert(0, str(Path(__file__).resolve().parent.parent / "engine"))
from data_access import load_all                      # noqa: E402
from recommender import HybridRecommender, alpha_for  # noqa: E402

data = load_all()
rec = HybridRecommender(data["restaurants"], data["ratings"], data["prefs"], data["feedback"])
NEW = {"cuisines": ["Malay"], "budget_max": 25, "preferred_state": "Kelantan", "requires_halal": False}
has_certified = (data["restaurants"]["halal_status"] == "halal_certified").any()
# a stored (simulated) user who does not need halal and has ratings
uid = next(u for u, p in data["prefs"].items()
           if not p["requires_halal"] and (data["ratings"]["user_id"] == u).sum() >= 3)

results = []
def check(name, condition):
    results.append(bool(condition))
    print(("PASS  " if condition else "FAIL  ") + name)

# 1. alpha schedule from the proposal
check("alpha is 1.0 for 0-2 ratings", alpha_for(0) == 1.0 and alpha_for(2) == 1.0)
check("alpha falls as ratings grow (3 -> 0.91, 10 -> 0.70)",
      abs(alpha_for(3) - 0.91) < 1e-9 and abs(alpha_for(10) - 0.70) < 1e-9)
check("alpha never goes below 0.4", alpha_for(20) == 0.4 and alpha_for(500) == 0.4)

# 2. new user (cold start) works with preferences only
out = rec.recommend(prefs=NEW, n=10)
check("new user gets 10 recommendations", len(out) == 10)
check("new user is content-based only (alpha = 1.0)", (out["type"] == "content").all() and (out["alpha"] == 1.0).all())
check("scores are sorted high to low", out["score"].is_monotonic_decreasing)
check("every score is at least 0.30", (out["score"] >= 0.30).all())
check("every recommendation has a reason", (out["reason"].str.len() > 0).all())

# 3. hard filters
halal_out = rec.recommend(prefs={**NEW, "requires_halal": True}, n=10)
if has_certified:
    check("halal user: ONLY halal_certified restaurants", (halal_out["halal_status"] == "halal_certified").all() and len(halal_out) > 0)
else:
    check("halal user with no certified restaurants gets an empty list and a note",
          halal_out.empty and "no halal-certified" in halal_out.attrs.get("note", "").lower())
check("price limit RM12 is respected", (rec.recommend(prefs=NEW, max_price=12)["avg_price"] <= 12).all())

# 4. stored user: ratings are used, rated restaurants are never repeated
rated = set(data["ratings"].loc[data["ratings"]["user_id"] == uid, "restaurant_id"])
user_out = rec.recommend(user_id=uid, n=50)
check("stored user: no restaurant they already rated is recommended", not (set(user_out["restaurant_id"]) & rated))

# 4b. a user who has not told us anything yet still gets suggestions
nothing = rec.recommend(prefs={"cuisines": [], "budget_max": 50, "preferred_state": None, "requires_halal": False}, n=10)
check("no preferences at all: still get 10 popular suggestions", len(nothing) == 10)
check("those suggestions are explained", nothing["reason"].str.contains("popular suggestion").all())

# 4c. halal levels, vegetarian and the MICHELIN preference
labels = dict(zip(data["restaurants"]["id"], data["restaurants"]["saji_halal_label"]))
BASE0 = {"cuisines": [], "budget_max": 50, "preferred_state": None}
mf = rec.recommend(prefs={**BASE0, "halal_level": "muslim_friendly"}, n=10)
check("Muslim-friendly: only certified or Saji halal / Muslim-operated, never 'not halal'",
      len(mf) > 0 and not (mf["halal_status"] == "not_halal").any()
      and all(r.halal_status == "halal_certified" or labels[r.restaurant_id] in ("halal", "pengusaha-muslim")
              for r in mf.itertuples()))
veg = rec.recommend(prefs={**BASE0, "vegetarian": True}, n=10)
check("Vegetarian: only restaurants Saji labels vegetarian",
      len(veg) > 0 and all(labels[i] == "vegetarian" for i in veg["restaurant_id"]))
legacy = rec.recommend(prefs={**BASE0, "requires_halal": True}, n=10)
check("the older requires_halal=True still means certified only", (legacy["halal_status"] == "halal_certified").all())
michelin_of = data["restaurants"].set_index("id")["michelin"]
count_mi = lambda df: int(michelin_of.loc[df["restaurant_id"]].notna().sum())
check("preferring MICHELIN never reduces the MICHELIN places in the top 10",
      count_mi(rec.recommend(prefs={**BASE0, "prefer_michelin": True}, n=10)) >= count_mi(rec.recommend(prefs=BASE0, n=10)))

# 4d. "more like this"
first_id = int(data["restaurants"]["id"].iloc[0])
sim = rec.similar(first_id, n=4)
check("similar: 4 results, never the restaurant itself", len(sim) == 4 and first_id not in set(sim["restaurant_id"]))
check("similar: sorted by similarity, every result explained",
      list(sim["similarity"]) == sorted(sim["similarity"], reverse=True) and sim["reason"].str.startswith("Like ").all())
sim_veg = rec.similar(first_id, n=4, prefs={"vegetarian": True})
check("similar: the vegetarian rule still applies",
      len(sim_veg) > 0 and all(labels[i] == "vegetarian" for i in sim_veg["restaurant_id"]))
check("similar: an unknown restaurant gives None", rec.similar(99999999) is None)

# 5. feedback re-ranking (rule-based): dislike x0.5, like x1.2
top = user_out.iloc[0]
def with_feedback(kind):
    fb = pd.DataFrame([{"user_id": uid, "restaurant_id": top["restaurant_id"], "feedback_type": kind}])
    r2 = HybridRecommender(data["restaurants"], data["ratings"], data["prefs"], fb)
    return r2.recommend(user_id=uid, n=50)
dis = with_feedback("dislike")
row = dis[dis["restaurant_id"] == top["restaurant_id"]]
check("disliked restaurant drops down the list (score x0.5)",
      row.empty or (abs(row.iloc[0]["score"] - top["score"] * 0.5) < 1e-9 and row.index[0] > 0))
lik = with_feedback("like")
check("liked restaurant is boosted (score x1.2)",
      abs(lik.iloc[0]["score"] - top["score"] * 1.2) < 1e-9)

print(f"\n{sum(results)} of {len(results)} checks passed")
sys.exit(0 if all(results) else 1)
