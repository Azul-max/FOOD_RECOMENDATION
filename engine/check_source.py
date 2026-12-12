"""
check_source.py - compares the ORIGINAL Saji.my GeoJSON with the CSV you were given.
Does not change any file. Run from the project root:  python engine/check_source.py
"""
import json
from collections import Counter
from pathlib import Path
import pandas as pd

BASE = Path(__file__).resolve().parent.parent
GEO = BASE / "data" / "peta-makanan.geojson"
CSV = BASE / "data" / "saji_malaysia_restaurants.csv"

data = json.loads(GEO.read_text(encoding="utf-8"))
props = [f["properties"] for f in data["features"]]
print("Features in the GeoJSON:", len(props))
print("Fields available:", sorted({k for p in props for k in p}))
print()
print("halalStatus values:", dict(Counter(p.get("halalStatus") for p in props)))
print("michelin values:   ", dict(Counter(p.get("michelin") for p in props)))
print("Open 24 hours:     ", sum(1 for p in props if p.get("is24h")))
print("Missing openingHours:", sum(1 for p in props if not p.get("openingHours")))
print("Duplicate ids:     ", len(props) - len({p["id"] for p in props}))

# Compare with the CSV (match on name + city)
csv = pd.read_csv(CSV)
geo = pd.DataFrame(props)
m = csv.merge(geo, left_on=["restaurant_name", "city"], right_on=["name", "city"], how="left")
print()
print("CSV rows:", len(csv))
print("CSV rows found in the GeoJSON:", int(m["id"].notna().sum()))
found = m[m["id"].notna()]
mid_ok = ((found["priceMin"] + found["priceMax"]) / 2 - found["avg_price_rm"]).abs() < 0.01
print("avg_price_rm equals the midpoint of priceMin/priceMax:", int(mid_ok.sum()), "of", len(found))
print()
print("How the CSV halal_status relates to the original halalStatus:")
print(pd.crosstab(found["halalStatus"], found["halal_status"]).to_string())
