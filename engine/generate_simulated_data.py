"""
generate_simulated_data.py - creates SIMULATED users, preferences and ratings in MySQL.

EVERYTHING THIS SCRIPT CREATES IS FAKE. Users are flagged is_simulated = 1 and cannot log in.
Ratings come from a simple random taste model, NOT from real tourists.
Use it only to develop and test the recommendation engine. Never describe this data as real.

Run from the project root:
    python engine/generate_simulated_data.py            (create / re-create simulated data)
    python engine/generate_simulated_data.py --remove   (delete all simulated data)
Re-running with the same SEED gives the same data every time.
"""
import json
import secrets
import string
import sys
from pathlib import Path

import numpy as np
import pandas as pd
import pymysql

BASE = Path(__file__).resolve().parent.parent
DB = dict(host="127.0.0.1", port=3306, user="root", password="",
          database="food_recommender", charset="utf8mb4")

SEED = 42
N_USERS = 50
MIN_RATINGS, MAX_RATINGS = 20, 40       # ratings per user
HALAL_SHARE = 0.40                      # share of users who require halal
HALAL_MIN_RESTAURANTS = 10              # need at least this many halal_certified restaurants
BUDGETS = [15, 25, 40, 80]              # possible max budgets (RM per meal)
SPICE = ["none", "mild", "medium", "hot"]
ALPHABET = string.ascii_letters + string.digits + "./"

conn = pymysql.connect(**DB)
cur = conn.cursor()

def refresh_averages():
    """Recalculate restaurants.average_rating and total_ratings from the ratings table."""
    cur.execute("""
        UPDATE restaurants r
        LEFT JOIN (SELECT restaurant_id, AVG(rating_score) AS a, COUNT(*) AS n
                   FROM ratings GROUP BY restaurant_id) x ON x.restaurant_id = r.id
        SET r.average_rating = COALESCE(ROUND(x.a, 2), 0), r.total_ratings = COALESCE(x.n, 0)
    """)

try:
    # Remove any earlier simulated data (cascades to their preferences and ratings)
    cur.execute("DELETE FROM users WHERE is_simulated = 1")
    print(f"Removed {cur.rowcount} earlier simulated users")
    if "--remove" in sys.argv:
        refresh_averages()
        conn.commit()
        print("Done. All simulated data removed.")
        sys.exit(0)

    # 1. Load the restaurants
    cur.execute("""SELECT r.id, r.cuisine_type, r.avg_price, r.halal_status, r.michelin,
                          r.location_id, l.state
                   FROM restaurants r JOIN locations l ON l.id = r.location_id
                   WHERE r.is_active = 1""")
    rest = pd.DataFrame(cur.fetchall(),
                        columns=["id", "cuisine", "price", "halal", "michelin", "location_id", "state"])
    rest["price"] = rest["price"].astype(float)
    rest["michelin"] = rest["michelin"].notna()
    print(f"Restaurants available: {len(rest)}")

    halal_pool = rest[rest["halal"] == "halal_certified"]
    n_halal = round(N_USERS * HALAL_SHARE) if len(halal_pool) >= HALAL_MIN_RESTAURANTS else 0
    print(f"halal_certified restaurants: {len(halal_pool)} -> halal-requiring simulated users: {n_halal}")
    if n_halal == 0:
        print("WARNING: too few halal_certified restaurants, so NO halal-requiring users were made.")
        print("         Verify more restaurants, then run this script again.")

    # 2. Choices available to the random model
    counts = rest["cuisine"].value_counts()
    fav_options = [c for c in counts.index if counts[c] >= 5 and c != "Other"]
    state_counts = rest["state"].value_counts()
    states = state_counts.index.tolist()
    state_p = (state_counts / state_counts.sum()).values

    rng = np.random.default_rng(SEED)
    halal_flags = np.array([True] * n_halal + [False] * (N_USERS - n_halal))
    rng.shuffle(halal_flags)

    users, ratings = [], []
    for i in range(N_USERS):
        needs_halal = bool(halal_flags[i])
        favs = list(rng.choice(fav_options, size=int(rng.integers(1, 4)), replace=False))
        budget = int(rng.choice(BUDGETS))
        spice = str(rng.choice(SPICE))

        if needs_halal:
            pool = halal_pool.copy()                                  # only verified halal places
            home_state = str(rng.choice(pool["state"].unique()))
            visit_states = ["any (halal-certified only)"]
        else:
            visit_states = list(rng.choice(states, size=2, replace=False, p=state_p))
            pool = rest[rest["state"].isin(visit_states)].copy()      # the tourist's 2 states
            home_state = visit_states[0]

        # What a user chooses to visit: more likely if cuisine and budget fit
        fit_cuisine = pool["cuisine"].isin(favs).values
        fit_budget = (pool["price"] <= budget).values
        weights = 1.0 + 2.0 * fit_cuisine + 1.0 * fit_budget
        n_r = min(int(rng.integers(MIN_RATINGS, MAX_RATINGS + 1)), len(pool))
        picked = rng.choice(len(pool), size=n_r, replace=False, p=weights / weights.sum())

        # How much the user enjoyed it (1-5): taste + budget + noise
        for k in picked:
            r = pool.iloc[k]
            score = 3.0
            if r["cuisine"] in favs:
                score += 1.0
            over = max(0.0, (r["price"] - budget) / budget)
            score += 0.5 if over == 0 else -min(2.0, 2.0 * over)
            if r["michelin"]:
                score += 0.2
            score += rng.normal(0, 0.7)
            ratings.append((i, int(r["id"]), int(np.clip(np.rint(score), 1, 5)),
                            int(rng.integers(1, 61))))

        home_loc = int(rest[rest["state"] == home_state]["location_id"].mode()[0])
        users.append(dict(n=i + 1, favs=favs, budget=budget, spice=spice, halal=needs_halal,
                          states="; ".join(visit_states), loc=home_loc))

    # 3. Write to MySQL
    user_ids = {}
    for u in users:
        fake_hash = "$2y$12$" + "".join(secrets.choice(ALPHABET) for _ in range(53))  # nobody knows it
        cur.execute("""INSERT INTO users (name, username, email, password, role, is_active,
                       is_simulated, created_at, updated_at)
                       VALUES (%s,%s,%s,%s,'tourist',0,1,NOW(),NOW())""",
                    (f"Simulated User {u['n']:02d}", f"sim_user_{u['n']:02d}",
                     f"sim{u['n']:02d}@example.invalid", fake_hash))
        uid = cur.lastrowid
        user_ids[u["n"] - 1] = uid
        cur.execute("""INSERT INTO user_preferences (user_id, cuisine_types, dietary_requirements,
                       budget_min, budget_max, spice_tolerance, preferred_location_id,
                       created_at, updated_at) VALUES (%s,%s,%s,0,%s,%s,%s,NOW(),NOW())""",
                    (uid, json.dumps(u["favs"]), json.dumps(["halal"] if u["halal"] else []),
                     u["budget"], u["spice"], u["loc"]))

    cur.executemany("""INSERT INTO ratings (user_id, restaurant_id, rating_score, created_at, updated_at)
                        VALUES (%s,%s,%s, NOW() - INTERVAL %s DAY, NOW())""",
                    [(user_ids[i], rid, sc, days) for i, rid, sc, days in ratings])
    refresh_averages()

    # 4. Safety check: halal users must only have rated halal_certified restaurants
    cur.execute("""SELECT COUNT(*) FROM ratings ra
                   JOIN users u ON u.id = ra.user_id AND u.is_simulated = 1
                   JOIN user_preferences up ON up.user_id = ra.user_id
                   JOIN restaurants r ON r.id = ra.restaurant_id
                   WHERE JSON_CONTAINS(up.dietary_requirements, '"halal"')
                     AND r.halal_status <> 'halal_certified'""")
    violations = cur.fetchone()[0]
    if violations:
        raise RuntimeError(f"{violations} halal-user ratings on non-certified restaurants")
    conn.commit()
except SystemExit:
    raise
except Exception:
    conn.rollback()
    raise

# 5. Save labelled copies for your report appendix
out = BASE / "data"
pd.DataFrame([{"user_id": user_ids[u["n"] - 1], "username": f"sim_user_{u['n']:02d}",
               "favourite_cuisines": ", ".join(u["favs"]), "max_budget_rm": u["budget"],
               "spice": u["spice"], "requires_halal": u["halal"], "visits": u["states"],
               "SIMULATED": True} for u in users]).to_csv(
    out / "simulated_users.csv", index=False, encoding="utf-8-sig")
pd.DataFrame([{"user_id": user_ids[i], "restaurant_id": rid, "rating_score": sc, "SIMULATED": True}
              for i, rid, sc, days in ratings]).to_csv(
    out / "simulated_ratings.csv", index=False, encoding="utf-8-sig")

# 6. Summary
rt = pd.DataFrame(ratings, columns=["u", "rid", "score", "days"])
print()
print(f"Simulated users created:   {len(users)} ({sum(u['halal'] for u in users)} require halal)")
print(f"Simulated ratings created: {len(rt)}")
print(f"Ratings per user:          min {rt.groupby('u').size().min()}, max {rt.groupby('u').size().max()}")
print(f"Restaurants with >=1 rating: {rt['rid'].nunique()} of {len(rest)}")
print(f"Restaurants with >=3 ratings: {(rt.groupby('rid').size() >= 3).sum()}")
print(f"Matrix sparsity:           {100 * (1 - len(rt) / (len(users) * len(rest))):.1f}% empty")
print("Rating distribution:       " + ", ".join(f"{s}: {n}" for s, n in rt['score'].value_counts().sort_index().items()))
print("Saved data/simulated_users.csv and data/simulated_ratings.csv (labelled SIMULATED)")
conn.close()
