"""
data_access.py - reads the tables the recommender needs from MySQL.
"""
import json
import pandas as pd
import pymysql

DB = dict(host="127.0.0.1", port=3306, user="root", password="",
          database="food_recommender", charset="utf8mb4")


def _json_list(value):
    """Turn a JSON text column into a list. NULL, NaN, empty or broken text become []."""
    if isinstance(value, str) and value.strip():
        try:
            parsed = json.loads(value)
        except ValueError:
            return []
        return parsed if isinstance(parsed, list) else []
    return []


def _halal_level(tags):
    """The dietary tags saved for a user -> 'any', 'muslim_friendly' or 'certified'.
    'halal' is the older yes/no setting and means certified."""
    tags = set(tags)
    if tags & {"halal", "halal_certified"}:
        return "certified"
    if "muslim_friendly" in tags:
        return "muslim_friendly"
    return "any"


def _query(conn, sql, columns):
    cur = conn.cursor()
    cur.execute(sql)
    rows = cur.fetchall()
    cur.close()
    return pd.DataFrame(rows, columns=columns)


def load_all():
    conn = pymysql.connect(**DB)
    try:
        restaurants = _query(conn, """
            SELECT r.id, r.name, l.city, l.state, r.cuisine_type, r.price_range, r.avg_price,
                   r.halal_status, r.saji_halal_label, r.michelin, r.is_active
            FROM restaurants r JOIN locations l ON l.id = r.location_id""",
            ["id", "name", "city", "state", "cuisine", "price_range", "avg_price",
             "halal_status", "saji_halal_label", "michelin", "is_active"])
        restaurants["avg_price"] = restaurants["avg_price"].astype(float)

        ratings = _query(conn, "SELECT user_id, restaurant_id, rating_score FROM ratings",
                         ["user_id", "restaurant_id", "rating_score"])

        pref_rows = _query(conn, """
            SELECT up.user_id, up.cuisine_types, up.dietary_requirements, up.budget_max,
                   up.prefer_michelin, l.state
            FROM user_preferences up LEFT JOIN locations l ON l.id = up.preferred_location_id""",
            ["user_id", "cuisine_types", "dietary_requirements", "budget_max", "prefer_michelin", "state"])
        prefs = {}
        for r in pref_rows.itertuples(index=False):
            tags = _json_list(r.dietary_requirements)
            level = _halal_level(tags)
            prefs[r.user_id] = {
                "cuisines": _json_list(r.cuisine_types),
                "halal_level": level,
                "requires_halal": level == "certified",
                "vegetarian": "vegetarian" in tags,
                "prefer_michelin": bool(r.prefer_michelin) if pd.notna(r.prefer_michelin) else False,
                "budget_max": float(r.budget_max) if pd.notna(r.budget_max) else 50.0,
                "preferred_state": r.state if isinstance(r.state, str) else None,
            }

        feedback = _query(conn, """
            SELECT rf.user_id, rec.restaurant_id, rf.feedback_type
            FROM recommendation_feedback rf
            JOIN recommendations rec ON rec.id = rf.recommendation_id
            ORDER BY rf.created_at""", ["user_id", "restaurant_id", "feedback_type"])

        users = _query(conn, "SELECT id, name, is_simulated FROM users", ["id", "name", "is_simulated"])
    finally:
        conn.close()
    return dict(restaurants=restaurants, ratings=ratings, prefs=prefs, feedback=feedback, users=users)
