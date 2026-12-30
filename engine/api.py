"""
api.py - the recommendation service (Flask). Laravel calls this; browsers never do.

  GET  /health      is the service alive? (no key needed)
  GET  /options     cuisines, states and price bands the engine knows (for the preference form)
  POST /recommend   top-N restaurants for a stored user and/or ad-hoc preferences
  POST /refresh     rebuild the model now (otherwise it rebuilds itself every 30 seconds)

Every endpoint except /health needs the header   X-API-Key: <ENGINE_API_KEY>
When deployed, Vercel invokes the exported WSGI application as a Python Function.

Run from the project root:   python engine/api.py
"""
import hmac
import logging
import os
import threading
import time

import numpy as np
from flask import Flask, jsonify, request
from werkzeug.exceptions import HTTPException

from data_access import load_all
from recommender import PRICE_BANDS, TOP_N, HybridRecommender

API_KEY = os.environ.get("ENGINE_API_KEY") or ("dev-key-change-me" if os.environ.get("APP_ENV") != "production" else "")
MODEL_TTL_SECONDS = 30
HOST, PORT = "127.0.0.1", 5001

app = Flask(__name__)
log = logging.getLogger("engine-api")
_lock = threading.Lock()
_state = {"rec": None, "data": None, "built_at": 0.0}


def get_model(force=False):
    """Return (recommender, data, built_at). Rebuilds from MySQL when older than the TTL."""
    with _lock:
        if force or _state["rec"] is None or time.time() - _state["built_at"] > MODEL_TTL_SECONDS:
            data = load_all()
            _state["rec"] = HybridRecommender(data["restaurants"], data["ratings"],
                                              data["prefs"], data["feedback"])
            _state["data"], _state["built_at"] = data, time.time()
        return _state["rec"], _state["data"], _state["built_at"]


def error(status, message):
    return jsonify({"error": message}), status


# ---------- security: shared secret between Laravel and this service ----------
@app.before_request
def check_key():
    if request.endpoint == "health":
        return None
    if not API_KEY:
        return error(503, "Recommendation service is not configured.")
    sent = request.headers.get("X-API-Key", "")
    if not hmac.compare_digest(sent.encode(), API_KEY.encode()):
        return error(401, "Missing or wrong X-API-Key.")
    return None

@app.errorhandler(Exception)
def handle_exception(exc):
    if isinstance(exc, HTTPException):
        return error(exc.code, exc.description)
    log.exception("Unexpected error")                   # details go to the log, not to the caller
    return error(500, "Internal error in the recommendation service.")


# ---------- helpers ----------
def clean(value):
    if isinstance(value, (np.floating, float)):
        return None if np.isnan(value) else round(float(value), 4)
    if isinstance(value, np.integer):
        return int(value)
    if value is None or isinstance(value, (str, int, bool)):
        return value
    return str(value)


def validate_prefs(p, rec):
    """Return (clean_prefs, None) or (None, error message)."""
    if not isinstance(p, dict):
        return None, "prefs must be an object."
    out = {}
    if "cuisines" in p:
        c = p["cuisines"]
        if not isinstance(c, list) or not all(isinstance(x, str) for x in c) or len(c) > 10:
            return None, "prefs.cuisines must be a list of up to 10 strings."
        unknown = [x for x in c if x not in rec.cuisines]
        if unknown:
            return None, f"Unknown cuisines {unknown}. Allowed: {rec.cuisines}"
        out["cuisines"] = c
    if "budget_max" in p:
        b = p["budget_max"]
        if isinstance(b, bool) or not isinstance(b, (int, float)) or not (1 <= b <= 1000):
            return None, "prefs.budget_max must be a number between 1 and 1000 (RM per meal)."
        out["budget_max"] = float(b)
    if "preferred_state" in p:
        s = p["preferred_state"]
        if s is not None and s not in rec.states:
            return None, f"Unknown state {s!r}. Allowed: {rec.states}"
        out["preferred_state"] = s
    if "requires_halal" in p:
        if not isinstance(p["requires_halal"], bool):
            return None, "prefs.requires_halal must be true or false."
        out["requires_halal"] = p["requires_halal"]
    if "halal_level" in p:
        if p["halal_level"] not in ("any", "muslim_friendly", "certified"):
            return None, "prefs.halal_level must be any, muslim_friendly or certified."
        out["halal_level"] = p["halal_level"]
    for flag in ("vegetarian", "prefer_michelin"):
        if flag in p:
            if not isinstance(p[flag], bool):
                return None, f"prefs.{flag} must be true or false."
            out[flag] = p[flag]
    return out, None


# ---------- endpoints ----------
@app.get("/health")
def health():
    try:
        rec, data, built_at = get_model()
    except Exception:
        log.exception("Health check could not reach the database")
        return jsonify({"status": "error", "detail": "cannot load data from MySQL"}), 503
    return jsonify({"status": "ok", "restaurants": len(data["restaurants"]),
                    "ratings": len(data["ratings"]),
                    "model_age_seconds": round(time.time() - built_at, 1)})


@app.get("/options")
def options():
    rec, _, _ = get_model()
    return jsonify({"cuisines": rec.cuisines, "states": rec.states, "price_bands": PRICE_BANDS})


@app.post("/refresh")
def refresh():
    _, data, _ = get_model(force=True)
    return jsonify({"status": "rebuilt", "restaurants": len(data["restaurants"]),
                    "ratings": len(data["ratings"])})


@app.post("/recommend")
def recommend():
    body = request.get_json(silent=True)
    if not isinstance(body, dict):
        return error(400, "Send a JSON object.")

    user_id, prefs_in = body.get("user_id"), body.get("prefs")
    n, max_price = body.get("n", TOP_N), body.get("max_price")

    if user_id is not None and (isinstance(user_id, bool) or not isinstance(user_id, int) or user_id < 1):
        return error(400, "user_id must be a positive whole number.")
    if user_id is None and prefs_in is None:
        return error(400, "Send user_id, prefs, or both.")
    if isinstance(n, bool) or not isinstance(n, int) or not (1 <= n <= 50):
        return error(400, "n must be a whole number from 1 to 50.")
    if max_price is not None and (isinstance(max_price, bool) or not isinstance(max_price, (int, float))
                                  or max_price <= 0):
        return error(400, "max_price must be a positive number (RM).")

    rec, data, built_at = get_model()
    prefs = None
    if prefs_in is not None:
        prefs, problem = validate_prefs(prefs_in, rec)
        if problem:
            return error(400, problem)
    if user_id is not None and user_id not in set(data["users"]["id"]):
        # the user may have registered after the last rebuild: rebuild once and look again
        rec, data, built_at = get_model(force=True)
        if user_id not in set(data["users"]["id"]):
            return error(404, f"No user with id {user_id}.")

    df = rec.recommend(user_id=user_id, prefs=prefs, n=n, max_price=max_price)
    results = []
    for rank, r in enumerate(df.itertuples(index=False), start=1):
        results.append({"rank": rank, "restaurant_id": clean(r.restaurant_id), "name": r.name,
                        "city": r.city, "state": r.state, "cuisine": r.cuisine,
                        "price_range": r.price_range, "avg_price": clean(r.avg_price),
                        "halal_status": r.halal_status, "score": clean(r.score),
                        "cb_score": clean(r.cb_score), "cf_prediction": clean(r.cf_pred),
                        "recommendation_type": r.type, "reason": r.reason})
    return jsonify({"user_id": user_id, "count": len(results),
                    "alpha": clean(df["alpha"].iloc[0]) if len(df) else None,
                    "note": df.attrs.get("note"), "results": results,
                    "model_age_seconds": round(time.time() - built_at, 1)})


@app.post("/similar")
def similar():
    body = request.get_json(silent=True)
    if not isinstance(body, dict):
        return error(400, "Send a JSON object.")

    rid, n, prefs_in = body.get("restaurant_id"), body.get("n", 4), body.get("prefs")
    if isinstance(rid, bool) or not isinstance(rid, int) or rid < 1:
        return error(400, "restaurant_id must be a positive whole number.")
    if isinstance(n, bool) or not isinstance(n, int) or not (1 <= n <= 12):
        return error(400, "n must be a whole number from 1 to 12.")

    rec, data, built_at = get_model()
    prefs = None
    if prefs_in is not None:
        prefs, problem = validate_prefs(prefs_in, rec)
        if problem:
            return error(400, problem)

    df = rec.similar(rid, n=n, prefs=prefs)
    if df is None:                                       # a restaurant added after the last rebuild?
        rec, data, built_at = get_model(force=True)
        df = rec.similar(rid, n=n, prefs=prefs)
        if df is None:
            return error(404, f"No restaurant with id {rid}.")

    results = [{"restaurant_id": clean(r.restaurant_id), "name": r.name, "city": r.city, "state": r.state,
                "cuisine": r.cuisine, "price_range": r.price_range, "avg_price": clean(r.avg_price),
                "halal_status": r.halal_status, "similarity": clean(r.similarity), "reason": r.reason}
               for r in df.itertuples(index=False)]
    return jsonify({"restaurant_id": rid, "count": len(results), "results": results})


if __name__ == "__main__":
    if API_KEY == "dev-key-change-me":
        print("WARNING: using the default development key. Set ENGINE_API_KEY before deploying.")
    print(f"Recommendation service on http://{HOST}:{PORT}  (Ctrl+C to stop)")
    app.run(host=HOST, port=PORT, debug=False)
