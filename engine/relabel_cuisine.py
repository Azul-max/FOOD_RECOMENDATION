"""
relabel_cuisine.py - improves cuisine labels using EVIDENCE that is in your data.

The cuisine labels in the dataset were inferred (Saji.my has no cuisine field), so some are wrong.
This script proposes corrections with two kinds of evidence:
  1. Saji.my's own label "vegetarian"  ->  cuisine "Vegetarian"
  2. For restaurants currently labelled "Other": clear dish-name keywords (for example "char siew",
     "kuey teow" -> Chinese). A restaurant is changed only when the keywords point to ONE cuisine.
Anything unclear stays as it is. Nothing is guessed.

DRY RUN by default: it only writes data/cuisine_relabel_report.csv so you can check every change.
Add --apply to write the changes to the database.

Run from the project root:
    python engine/relabel_cuisine.py            (dry run)
    python engine/relabel_cuisine.py --apply    (save the changes)
"""
import sys
from collections import Counter
from pathlib import Path

import pandas as pd
import pymysql

BASE = Path(__file__).resolve().parent.parent
DB = dict(host="127.0.0.1", port=3306, user="root", password="",
          database="food_recommender", charset="utf8mb4")

# Clear, specific keywords only. Ambiguous words (laksa, nasi ganja, sandwich ...) are left out on purpose.
RULES = {
    "Chinese": ["char siew", "char siu", "siew yuk", "siu yuk", "siew mai", "siew pau", "wantan", "wonton",
                "dim sum", "har gow", "bak kut teh", "hor fun", "ngiu chap", "kon lau", "kuey teow",
                "kway teow", "koay teow", "char koay", "hokkien mee", "curry mee", "lor mee", "sang nyuk",
                "yong tau foo", "claypot", "congee", "chye poh", "kompia", "popiah", "bak chor",
                "hainanese chicken", "chicken rice ball", "duck rice", "steamboat", "mee suah"],
    "Malay": ["nasi lemak", "nasi kerabu", "nasi dagang", "nasi kuning", "nasi beringin", "nasi goreng kampung",
              "soto", "rendang", "satay", "sate ", "gulai", "asam pedas", "masak merah", "keropok", "lemang",
              "ayam percik", "mee rebus", "mee bandung", "laksam", "kuih", "nasi ambeng", "ikan bakar"],
    "Indian": ["nasi kandar", "roti canai", "thosai", "tosai", "dosa", "biryani", "briyani", "baryani",
               "banana leaf", "tandoori", "naan", "murtabak", "mamak", "chapati", "capati", "vadai"],
    "Western": ["confit", "sourdough", "burger", "steak", "pasta", "pizza", "spaghetti", "fish and chips",
                "chicken chop", "lasagne", "risotto"],
    "Japanese": ["sushi", "ramen", "tempura", "udon", "sashimi", "bento", "teriyaki", "katsu"],
    "Korean": ["kimchi", "bibimbap", "bulgogi", "tteokbokki"],
}

apply_changes = "--apply" in sys.argv
conn = pymysql.connect(**DB)
cur = conn.cursor()

cur.execute("""SELECT r.id, r.name, r.cuisine_type, r.saji_halal_label,
                      COALESCE(GROUP_CONCAT(m.food_name SEPARATOR ' | '), '')
               FROM restaurants r LEFT JOIN menu_items m ON m.restaurant_id = r.id
               GROUP BY r.id, r.name, r.cuisine_type, r.saji_halal_label""")
rows = cur.fetchall()

report = []
for rid, name, cuisine, label, dishes in rows:
    text = f"{name} {dishes}".lower()
    new, why = None, ""
    if label == "vegetarian" and cuisine != "Vegetarian":
        new, why = "Vegetarian", "Saji.my label: vegetarian"
    elif cuisine == "Other":
        hits = {c: [k for k in kws if k in text] for c, kws in RULES.items()}
        hits = {c: k for c, k in hits.items() if k}
        if len(hits) == 1:
            c, kws = next(iter(hits.items()))
            new, why = c, "dish/name keywords: " + ", ".join(kws[:4])
        elif len(hits) > 1:
            report.append((rid, name, cuisine, "", "NOT CHANGED: keywords point to several cuisines: " + ", ".join(hits), "no"))
    if new:
        report.append((rid, name, cuisine, new, why, "pending"))

changed = [r for r in report if r[3]]
if apply_changes and changed:
    for rid, name, old, new, why, _ in changed:
        cur.execute("SELECT id FROM food_categories WHERE name = %s", (new,))
        found = cur.fetchone()
        if found:
            cat = found[0]
        else:
            cur.execute("INSERT INTO food_categories (name, created_at, updated_at) VALUES (%s, NOW(), NOW())", (new,))
            cat = cur.lastrowid
        cur.execute("UPDATE restaurants SET cuisine_type = %s, category_id = %s, updated_at = NOW() WHERE id = %s",
                    (new, cat, rid))
    conn.commit()
    report = [(a, b, c, d, e, "yes" if d else f) for a, b, c, d, e, f in report]

pd.DataFrame(report, columns=["restaurant_id", "name", "old_cuisine", "new_cuisine", "evidence", "applied"]) \
    .to_csv(BASE / "data" / "cuisine_relabel_report.csv", index=False, encoding="utf-8-sig")

print(f"Restaurants checked: {len(rows)}")
print(f"Proposed changes:    {len(changed)}  ({'APPLIED' if apply_changes else 'dry run - nothing saved'})")
print("By new cuisine:     ", dict(Counter(r[3] for r in changed)))
print(f"Left unclear:        {sum(1 for r in report if not r[3])} (keywords pointed to several cuisines)")
cur.execute("SELECT cuisine_type, COUNT(*) FROM restaurants GROUP BY cuisine_type ORDER BY COUNT(*) DESC")
print("Cuisine counts now: ", dict(cur.fetchall()))
print("Report saved to data/cuisine_relabel_report.csv")
conn.close()
