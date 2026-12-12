"""
load_menu_items.py - Step 3 of dataset preparation.
Loads data/menu_items_clean.csv into the menu_items table.
Run AFTER load_restaurants.py. Safe to run again (updates, no duplicates).
Run from the project root:  python engine/load_menu_items.py
"""
from pathlib import Path
import pandas as pd
import pymysql

BASE = Path(__file__).resolve().parent.parent
CSV = BASE / "data" / "menu_items_clean.csv"

DB = dict(host="127.0.0.1", port=3306, user="root", password="",
          database="food_recommender", charset="utf8mb4")

menu = pd.read_csv(CSV)
menu = menu.astype(object).where(menu.notna(), None)   # empty cells -> NULL

conn = pymysql.connect(**DB)
cur = conn.cursor()

try:
    sql = """
        INSERT INTO menu_items
          (id, restaurant_id, food_name, food_price, food_category, created_at, updated_at)
        VALUES (%s,%s,%s,%s,%s,NOW(),NOW())
        ON DUPLICATE KEY UPDATE
          restaurant_id=VALUES(restaurant_id), food_name=VALUES(food_name),
          food_price=VALUES(food_price), food_category=VALUES(food_category),
          updated_at=NOW()
    """
    for r in menu.itertuples(index=False):
        cur.execute(sql, (int(r.menu_item_id), int(r.restaurant_id), r.food_name,
                          float(r.food_price_rm), r.food_category))
    conn.commit()
except Exception:
    conn.rollback()
    raise
finally:
    cur.close()

cur = conn.cursor()
cur.execute("SELECT COUNT(*) FROM menu_items")
print("menu_items:", cur.fetchone()[0], "rows")
cur.execute("SELECT COUNT(DISTINCT restaurant_id) FROM menu_items")
print("restaurants with at least one menu item:", cur.fetchone()[0])
conn.close()
