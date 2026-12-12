"""
demo_recommend.py - shows real recommendations from the engine, using data in MySQL.
Run from the project root:  python engine/demo_recommend.py
"""
import pandas as pd
from data_access import load_all
from recommender import HybridRecommender, alpha_for

pd.set_option("display.width", 250)
pd.set_option("display.max_colwidth", 70)

data = load_all()
rec = HybridRecommender(data["restaurants"], data["ratings"], data["prefs"], data["feedback"])
print(f"Engine ready: {len(data['restaurants'])} restaurants, {len(data['ratings'])} ratings, "
      f"{len(data['prefs'])} users with preferences\n")

def show(title, df):
    print("=" * 100)
    print(title)
    if df.empty:
        print("  (no results) " + df.attrs.get("note", "") + "\n")
        return
    view = df[["name", "city", "cuisine", "price_range", "cb_score", "cf_pred", "score", "type"]].copy()
    view["name"] = view["name"].str.slice(0, 34)
    print(view.round(2).to_string())
    print("  Why #1:", df.loc[0, "reason"], "\n")

# A. two simulated users who already have ratings -> hybrid
for uid in list(data["prefs"])[:2]:
    p = data["prefs"][uid]
    n = int((data["ratings"]["user_id"] == uid).sum())
    print(f"User {uid}: likes {p['cuisines']}, budget <= RM{p['budget_max']:.0f}, halal={p['requires_halal']}, "
          f"{n} ratings -> alpha={alpha_for(n):.2f}")
    show(f"Top 5 for user {uid}", rec.recommend(user_id=uid, n=5))

# B. a brand-new tourist who only filled in the preference form -> content-based only
new = {"cuisines": ["Malay"], "budget_max": 25, "preferred_state": "Kelantan", "requires_halal": False}
show("NEW USER (no ratings yet): likes Malay, budget RM25, prefers Kelantan -> top 5", rec.recommend(prefs=new, n=5))

# C. the same new user, but must be halal
show("NEW USER who requires halal -> top 5", rec.recommend(prefs={**new, "requires_halal": True}, n=5))

# D. a budget filter from the search page
show("NEW USER with a hard price limit of RM12", rec.recommend(prefs=new, n=5, max_price=12))
