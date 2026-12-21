"""
recommender.py - hybrid restaurant recommender (Section 3.5 of the proposal).

  1. Content-based filtering (CB): cosine similarity between a restaurant feature vector
     and the user's preference vector.
  2. Collaborative filtering (CF): K-Nearest-Neighbours (K=5) on the user x restaurant
     rating matrix. Only used when the user has >= 3 ratings.
  3. Hybrid score = alpha * CB + (1 - alpha) * CF,  alpha = 1.0 if ratings < 3,
     otherwise max(0.4, 1 - 0.03 * number_of_ratings).
  4. Adaptive re-ranking (RULE-BASED, not machine learning): liked x1.2, disliked x0.5.
  5. Drop scores < 0.30, sort high to low (ties: higher average rating), return top 10.

Halal is a HARD FILTER (applied before scoring), not a similarity feature.
This file has no database code, so it can be tested and evaluated on any data split.
"""
import numpy as np
import pandas as pd
from sklearn.metrics.pairwise import cosine_similarity
from sklearn.neighbors import NearestNeighbors

K_NEIGHBOURS = 5
MIN_RATINGS_FOR_CF = 3
ALPHA_MIN = 0.4
ALPHA_STEP = 0.03              # alpha falls by 0.03 per rating, down to ALPHA_MIN
CF_MIN_PREDICTION = 3.5        # drop restaurants that similar users are predicted to dislike
LIKE_BOOST, DISLIKE_PENALTY = 1.2, 0.5
MIN_FINAL_SCORE = 0.30
TOP_N = 10
WEIGHTS = {"cuisine": 3.0, "price": 1.0, "rating": 1.0, "state": 1.5}   # feature-group weights
PRICE_BANDS = ["budget", "moderate", "expensive"]

COLUMNS = ["restaurant_id", "name", "city", "state", "cuisine", "price_range", "avg_price",
           "halal_status", "cb_score", "cf_pred", "alpha", "feedback", "score", "type", "reason"]


def alpha_for(n_ratings):
    """Weight of the content-based score. 1.0 = pure content-based (new users)."""
    if n_ratings < MIN_RATINGS_FOR_CF:
        return 1.0
    return max(ALPHA_MIN, 1.0 - ALPHA_STEP * n_ratings)


class HybridRecommender:
    def __init__(self, restaurants, ratings, prefs, feedback=None):
        """
        restaurants: DataFrame [id, name, city, state, cuisine, price_range, avg_price,
                                halal_status, is_active, (michelin)]
        ratings:     DataFrame [user_id, restaurant_id, rating_score]   (the TRAINING ratings)
        prefs:       dict  user_id -> {cuisines: [...], budget_max: float,
                                       requires_halal: bool, preferred_state: str or None}
        feedback:    DataFrame [user_id, restaurant_id, feedback_type]  ('like' / 'dislike')
        """
        self.rest = restaurants.reset_index(drop=True).copy()
        self.ratings = ratings[["user_id", "restaurant_id", "rating_score"]].copy()
        self.prefs = prefs
        self.feedback = {}
        if feedback is not None and len(feedback):
            for r in feedback.itertuples(index=False):          # a later row overrides an earlier one
                self.feedback[(r.user_id, r.restaurant_id)] = r.feedback_type
        self._build()

    # ---------- training (building the model's tables) ----------
    def _build(self):
        for col in ("saji_halal_label", "michelin"):          # older data may not have these columns
            if col not in self.rest.columns:
                self.rest[col] = None
        rest = self.rest
        self.cuisines = sorted(rest["cuisine"].unique())
        self.states = sorted(rest["state"].unique())
        self.row_of = {rid: i for i, rid in enumerate(rest["id"])}

        # average rating per restaurant, from the ratings we were given (unrated -> global mean)
        grp = self.ratings.groupby("restaurant_id")["rating_score"]
        self.mean_rating = rest["id"].map(grp.mean())
        self.n_ratings = rest["id"].map(grp.size()).fillna(0).astype(int)
        global_mean = self.ratings["rating_score"].mean() if len(self.ratings) else 3.0
        self.mean_rating = self.mean_rating.fillna(global_mean).values

        # "popularity" score for users who have told us nothing yet:
        # average rating, pulled towards the global mean when a restaurant has few ratings
        sums = grp.sum().reindex(rest["id"]).fillna(0).values
        self.popularity = ((sums + 3 * global_mean) / (self.n_ratings.values + 3)) / 5.0

        # restaurant feature matrix: cuisine one-hot | price one-hot | rating | state one-hot
        cuisine_block = pd.get_dummies(rest["cuisine"]).reindex(columns=self.cuisines, fill_value=0).values
        price_block = pd.get_dummies(rest["price_range"]).reindex(columns=PRICE_BANDS, fill_value=0).values
        rating_block = (self.mean_rating / 5.0).reshape(-1, 1)
        state_block = pd.get_dummies(rest["state"]).reindex(columns=self.states, fill_value=0).values
        self.X = np.hstack([cuisine_block * WEIGHTS["cuisine"], price_block * WEIGHTS["price"],
                            rating_block * WEIGHTS["rating"], state_block * WEIGHTS["state"]]).astype(float)

        # user x restaurant rating matrix for collaborative filtering (0 = not rated)
        self.R = (self.ratings.pivot_table(index="user_id", columns="restaurant_id", values="rating_score")
                  .reindex(columns=rest["id"]).fillna(0.0))
        if len(self.R) > 1:
            self.nn = NearestNeighbors(metric="cosine", algorithm="brute").fit(self.R.values)
        else:
            self.nn = None

    # ---------- preference vector ----------
    def _user_vector(self, p):
        cuisine = np.array([1.0 if c in p.get("cuisines", []) else 0.0 for c in self.cuisines])
        budget = float(p.get("budget_max") or 50)
        acceptable = [True, budget > 15, budget > 40]            # budget / moderate / expensive
        price = np.array([1.0 if ok else 0.0 for ok in acceptable])
        state = np.array([1.0 if s == p.get("preferred_state") else 0.0 for s in self.states])
        return np.hstack([cuisine * WEIGHTS["cuisine"], price * WEIGHTS["price"],
                          [1.0 * WEIGHTS["rating"]], state * WEIGHTS["state"]]).reshape(1, -1)

    # ---------- collaborative part ----------
    def _cf_predictions(self, user_id, cand_ids):
        """Predicted rating (1-5) for each candidate, from the K most similar users. NaN = unknown."""
        out = np.full(len(cand_ids), np.nan)
        if self.nn is None or user_id not in self.R.index:
            return out
        row = self.R.loc[[user_id]].values
        k = min(K_NEIGHBOURS + 1, len(self.R))
        dist, idx = self.nn.kneighbors(row, n_neighbors=k)
        neighbours = [(j, 1.0 - d) for j, d in zip(idx[0], dist[0]) if self.R.index[j] != user_id][:K_NEIGHBOURS]
        if not neighbours:
            return out
        sims = np.array([s for _, s in neighbours])
        cols = [self.R.columns.get_loc(r) for r in cand_ids]
        sub = self.R.values[[j for j, _ in neighbours]][:, cols]  # neighbours x candidates
        rated = sub > 0
        num = (sims[:, None] * sub).sum(axis=0)
        den = (sims[:, None] * rated).sum(axis=0)
        return np.where(den > 0, num / np.maximum(den, 1e-9), np.nan)

    # ---------- dietary hard filters ----------
    @staticmethod
    def halal_level(p):
        """'any', 'muslim_friendly' or 'certified'. Older callers only send requires_halal (= certified)."""
        level = p.get("halal_level")
        if level in ("any", "muslim_friendly", "certified"):
            return level
        return "certified" if p.get("requires_halal") else "any"

    def _diet_filter(self, cand, p):
        """Apply the halal and vegetarian rules. Returns (candidates, message if nothing can ever match)."""
        level = self.halal_level(p)
        if level == "certified":
            if not (self.rest["halal_status"] == "halal_certified").any():
                return cand.iloc[0:0], "There are no halal-certified restaurants in the database yet."
            cand = cand[cand["halal_status"] == "halal_certified"]
        elif level == "muslim_friendly":
            # certified, or Saji.my lists it as halal / Muslim-operated. Never a restaurant marked "not halal".
            listed = cand["saji_halal_label"].isin(["halal", "pengusaha-muslim"]) & (cand["halal_status"] != "not_halal")
            cand = cand[(cand["halal_status"] == "halal_certified") | listed]
        if p.get("vegetarian"):
            cand = cand[cand["saji_halal_label"] == "vegetarian"]
        return cand, None

    # ---------- "more like this" ----------
    def similar(self, restaurant_id, n=4, prefs=None):
        """The restaurants most like the given one (same kind of food, price and area).
        The halal and vegetarian rules in prefs still apply. Returns None for an unknown restaurant."""
        if restaurant_id not in self.row_of:
            return None
        i = self.row_of[restaurant_id]
        ref = self.rest.iloc[i]
        cand = self.rest[(self.rest["is_active"] == 1) & (self.rest["id"] != restaurant_id)]
        cand, _ = self._diet_filter(cand, dict(prefs or {}))
        columns = ["restaurant_id", "name", "city", "state", "cuisine", "price_range", "avg_price",
                   "halal_status", "similarity", "reason"]
        if cand.empty:
            return pd.DataFrame(columns=columns)

        rows = [self.row_of[r] for r in cand["id"]]
        sim = cosine_similarity(self.X[i:i + 1], self.X[rows]).ravel()
        out = cand.assign(similarity=sim).sort_values(["similarity", "id"], ascending=[False, True]).head(n)

        def why(r):
            parts = []
            if r.cuisine == ref["cuisine"]:
                parts.append(f"same cuisine ({r.cuisine})")
            if r.price_range == ref["price_range"]:
                parts.append(f"similar price (about RM{r.avg_price:.0f})")
            if r.state == ref["state"]:
                parts.append(f"also in {r.state}")
            return "Like " + ref["name"] + ": " + ("; ".join(parts) if parts else "similar overall")

        out = out.assign(reason=[why(r) for r in out.itertuples()])
        return out.rename(columns={"id": "restaurant_id"})[columns].reset_index(drop=True)

    # ---------- the main function ----------
    def recommend(self, user_id=None, prefs=None, n=TOP_N, max_price=None):
        """Top-n restaurants for a stored user (user_id) and/or ad-hoc preferences (new user)."""
        p = dict(self.prefs.get(user_id, {})) if user_id is not None else {}
        if prefs:
            if "requires_halal" in prefs and "halal_level" not in prefs:
                p.pop("halal_level", None)       # an older caller sent only the yes/no halal setting
            p.update(prefs)
        already = set(self.ratings.loc[self.ratings["user_id"] == user_id, "restaurant_id"]) \
            if user_id is not None else set()
        n_rated = len(already)

        # 1. candidates + hard filters
        cand = self.rest[(self.rest["is_active"] == 1) & (~self.rest["id"].isin(already))]
        cand, diet_note = self._diet_filter(cand, p)               # halal / vegetarian: never show anything else
        if diet_note:
            empty = pd.DataFrame(columns=COLUMNS)
            empty.attrs["note"] = diet_note
            return empty
        if max_price is not None:
            cand = cand[cand["avg_price"] <= max_price]
        if cand.empty:
            empty = pd.DataFrame(columns=COLUMNS)
            empty.attrs["note"] = ("No restaurants left after the filters "
                                   "(halal / budget limit / already rated by you).")
            return empty
        rows = [self.row_of[i] for i in cand["id"]]

        # 2. content-based score
        cb = cosine_similarity(self._user_vector(p), self.X[rows]).ravel()
        if not p.get("cuisines") and not p.get("preferred_state"):
            # nothing to match on yet: suggest popular, well-rated restaurants that fit the budget
            budget = float(p.get("budget_max") or 50)
            acceptable = {"budget": True, "moderate": budget > 15, "expensive": budget > 40}
            fits = np.array([acceptable[b] for b in cand["price_range"]])
            cb = self.popularity[rows] * np.where(fits, 1.0, 0.5)

        # 3. collaborative score and the hybrid
        alpha = alpha_for(n_rated)
        cf_pred = self._cf_predictions(user_id, cand["id"].tolist()) if alpha < 1.0 \
            else np.full(len(cand), np.nan)
        use_cf = ~np.isnan(cf_pred)
        base = np.where(use_cf, alpha * cb + (1 - alpha) * (np.nan_to_num(cf_pred) / 5.0), cb)
        if p.get("prefer_michelin"):
            base = base * np.where(cand["michelin"].notna().values, 1.1, 1.0)   # a small preference, not a filter

        # 4. feedback re-ranking (rule-based)
        fb = np.array([self.feedback.get((user_id, rid)) for rid in cand["id"]], dtype=object)
        factor = np.where(fb == "like", LIKE_BOOST, np.where(fb == "dislike", DISLIKE_PENALTY, 1.0))
        final = base * factor

        # 5. filter, sort, top n
        out = cand.assign(cb_score=cb, cf_pred=cf_pred, alpha=alpha, feedback=fb, score=final,
                          type=np.where(use_cf, "hybrid", "content"),
                          mean_r=self.mean_rating[rows], count_r=self.n_ratings.values[rows])
        out = out[(out["score"] >= MIN_FINAL_SCORE) & (np.isnan(out["cf_pred"]) | (out["cf_pred"] >= CF_MIN_PREDICTION))]
        out = out.sort_values(["score", "mean_r"], ascending=[False, False]).head(n)
        out["reason"] = [self._reason(r, p) for r in out.itertuples(index=False)]
        result = out.rename(columns={"id": "restaurant_id"})[COLUMNS].reset_index(drop=True)
        if result.empty:
            result.attrs["note"] = ("Every remaining restaurant scored below the 0.30 threshold or was "
                                    "predicted to be disliked by similar users.")
        return result

    # ---------- "why was this recommended?" ----------
    def _reason(self, r, p):
        why = []
        if not p.get("cuisines") and not p.get("preferred_state"):
            why.append("a popular suggestion while we learn your tastes")
        if r.cuisine in p.get("cuisines", []):
            why.append(f"matches your favourite cuisine ({r.cuisine})")
        if p.get("preferred_state") == r.state:
            why.append(f"in your preferred area ({r.state})")
        budget = float(p.get("budget_max") or 50)
        if r.avg_price <= budget:
            why.append(f"fits your budget (about RM{r.avg_price:.0f})")
        level = self.halal_level(p)
        if level in ("certified", "muslim_friendly"):
            if r.halal_status == "halal_certified":
                why.append("halal-certified (verified)")
            else:
                why.append("Muslim-operated or listed as halal by Saji.my (not a certificate)")
        if p.get("vegetarian"):
            why.append("a vegetarian restaurant")
        if p.get("prefer_michelin") and isinstance(r.michelin, str):
            why.append("MICHELIN-recognised")
        if not np.isnan(r.cf_pred):
            why.append(f"liked by similar users (predicted {r.cf_pred:.1f}/5)")
        if r.count_r >= 3 and r.mean_r >= 4.0:
            why.append(f"highly rated ({r.mean_r:.1f}/5 from {r.count_r} ratings)")
        if r.feedback == "like":
            why.append("you liked it before")
        text = "; ".join(why[:4])
        return (text[0].upper() + text[1:]) if text else "Popular choice"
