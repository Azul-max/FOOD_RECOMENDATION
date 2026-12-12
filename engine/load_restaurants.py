"""
load_restaurants.py - Step 2 of dataset preparation.
Loads data/restaurants_clean.csv into MySQL: food_categories, locations, restaurants.
Safe to run again: it updates rows instead of duplicating them.
Run from the project root:  python engine/load_restaurants.py
"""
from pathlib import Path
import pandas as pd
import pymysql

BASE = Path(__file__).resolve().parent.parent
CSV = BASE / "data" / "restaurants_clean.csv"

DB = dict(host="127.0.0.1", port=3306, user="root", password="",
          database="food_recommender", charset="utf8mb4")

rest = pd.read_csv(CSV)
rest = rest.astype(object).where(rest.notna(), None)   # empty cells -> NULL

conn = pymysql.connect(**DB)
cur = conn.cursor()

try:
    # 1. food_categories (name is UNIQUE, so repeats just update)
    for name in sorted(rest["category"].unique()):
        cur.execute(
            "INSERT INTO food_categories (name, created_at, updated_at) "
            "VALUES (%s, NOW(), NOW()) "
            "ON DUPLICATE KEY UPDATE updated_at = NOW()", (name,))
    cur.execute("SELECT id, name FROM food_categories")
    category_id = {name: i for i, name in cur.fetchall()}

    # 2. locations: one row per (city, state); reuse it if it already exists
    cur.execute("SELECT id, city, state FROM locations")
    location_id = {(c, s): i for i, c, s in cur.fetchall()}
    pairs = rest[["city", "state"]].drop_duplicates().itertuples(index=False)
    for city, state in pairs:
        if (city, state) not in location_id:
            cur.execute(
                "INSERT INTO locations (name, city, state, country, created_at, updated_at) "
                "VALUES (%s, %s, %s, 'Malaysia', NOW(), NOW())", (city, city, state))
            location_id[(city, state)] = cur.lastrowid

    # 3. restaurants: keep restaurant_id from the CSV so menu items and ratings line up
    sql = """
        INSERT INTO restaurants
          (id, name, description, cuisine_type, category_id, location_id, address,
           price_range, halal_status, halal_source, avg_price, operating_hours,
           latitude, longitude, saji_id, saji_halal_label, michelin, is_24h,
           is_active, created_at, updated_at)
        VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,1,NOW(),NOW())
        ON DUPLICATE KEY UPDATE
           name=VALUES(name), description=VALUES(description),
           cuisine_type=VALUES(cuisine_type), category_id=VALUES(category_id),
           location_id=VALUES(location_id), address=VALUES(address),
           price_range=VALUES(price_range), halal_status=VALUES(halal_status),
           halal_source=VALUES(halal_source), avg_price=VALUES(avg_price),
           operating_hours=VALUES(operating_hours), latitude=VALUES(latitude),
           longitude=VALUES(longitude), saji_id=VALUES(saji_id),
           saji_halal_label=VALUES(saji_halal_label), michelin=VALUES(michelin),
           is_24h=VALUES(is_24h), updated_at=NOW()
    """
    for r in rest.itertuples(index=False):
        cur.execute(sql, (
            int(r.restaurant_id), r.restaurant_name, r.description, r.cuisine_type,
            category_id[r.category], location_id[(r.city, r.state)], r.address,
            r.price_range, r.halal_status, r.halal_source, float(r.avg_price_rm),
            r.operating_hours, r.latitude, r.longitude, r.saji_id,
            r.saji_halal_label, r.michelin, int(r.is_24h)))

    conn.commit()
except Exception:
    conn.rollback()          # undo everything if any step fails
    raise
finally:
    cur.close()

# 4. Report what is now in the database
cur = conn.cursor()
for table in ("food_categories", "locations", "restaurants"):
    cur.execute(f"SELECT COUNT(*) FROM {table}")
    print(f"{table}: {cur.fetchone()[0]} rows")
cur.execute("SELECT halal_status, COUNT(*) FROM restaurants GROUP BY halal_status")
print("halal_status:", dict(cur.fetchall()))
conn.close()
