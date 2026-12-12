"""
clean_data.py - Step 1 of dataset preparation.
Loads the two raw CSV files (plus the original Saji.my GeoJSON), checks them, fixes only
safe problems, and saves clean copies. halal_status only changes from YOUR data/halal_verified.csv.
Run from the project root:  python engine/clean_data.py
"""
import json
from pathlib import Path
import pandas as pd

BASE = Path(__file__).resolve().parent.parent
DATA = BASE / "data"

RAW_REST = DATA / "saji_malaysia_restaurants.csv"
RAW_MENU = DATA / "saji_malaysia_menu_items.csv"
OUT_REST = DATA / "restaurants_clean.csv"
OUT_MENU = DATA / "menu_items_clean.csv"
OUT_REPORT = DATA / "cleaning_report.txt"

HALAL_VALUES = {"halal_certified", "not_halal", "unknown"}
PRICE_VALUES = {"budget", "moderate", "expensive"}

report = []
def log(text=""):
    print(text)
    report.append(text)

# 1. Load
rest = pd.read_csv(RAW_REST)
menu = pd.read_csv(RAW_MENU)
log(f"Loaded restaurants: {rest.shape[0]} rows, {rest.shape[1]} columns")
log(f"Loaded menu items:  {menu.shape[0]} rows, {menu.shape[1]} columns")

# 2. Remove extra spaces in every text column
for df in (rest, menu):
    for col in df.select_dtypes(include=["object", "string"]).columns:
        df[col] = df[col].astype("string").str.strip()

# 3. Required columns must exist
needed = ["restaurant_name", "cuisine_type", "category", "price_range", "avg_price_rm",
          "halal_status", "halal_source", "address", "city", "state"]
missing = [c for c in needed if c not in rest.columns]
if missing:
    raise SystemExit(f"STOP: missing columns {missing}")

# 4. Drop exact duplicates (same name + same city)
before = len(rest)
rest = rest.drop_duplicates(subset=["restaurant_name", "city"]).reset_index(drop=True)
log(f"Duplicate restaurants removed: {before - len(rest)}")

# 4a. Add fields that only the ORIGINAL Saji.my GeoJSON has (data/peta-makanan.geojson)
GEO_FILE = DATA / "peta-makanan.geojson"
if GEO_FILE.exists():
    feats = json.loads(GEO_FILE.read_text(encoding="utf-8"))["features"]
    rows = []
    for f in feats:
        p = f["properties"]
        lon, lat = f["geometry"]["coordinates"][:2]
        rows.append({
            "restaurant_name": p["name"].strip(), "city": p["city"].strip(),
            "saji_id": p["id"], "saji_halal_label": p.get("halalStatus"),
            "michelin": p.get("michelin"), "is_24h": bool(p.get("is24h")),
            "geo_hours": p.get("openingHours"), "latitude": lat, "longitude": lon,
        })
    geo = pd.DataFrame(rows).drop_duplicates(subset=["restaurant_name", "city"])
    rest = rest.merge(geo, on=["restaurant_name", "city"], how="left")
    not_found = rest[rest["saji_id"].isna()]
    if len(not_found):
        raise SystemExit(f"STOP: {len(not_found)} restaurants were not found in the GeoJSON, "
                         f"for example: {not_found['restaurant_name'].head(3).tolist()}")
    rest["operating_hours"] = rest["geo_hours"]
    rest = rest.drop(columns=["geo_hours"])
    log(f"Fields merged from the GeoJSON for {len(rest)} restaurants")
    log("Saji label counts:\n" + rest["saji_halal_label"].value_counts().to_string())
    leads = rest[rest["saji_halal_label"] == "halal"]["restaurant_name"].tolist()
    log("Saji 'halal' label (leads to verify on MYeHALAL, NOT confirmed):\n  " + "\n  ".join(leads))
else:
    log("peta-makanan.geojson not found: skipping the GeoJSON merge")

# 4b. Apply halal checks YOU did yourself (data/halal_verified.csv), if the file exists
HALAL_FILE = DATA / "halal_verified.csv"
applied = 0
if HALAL_FILE.exists():
    hv = pd.read_csv(HALAL_FILE, dtype=str).fillna("")
    hv = hv.apply(lambda col: col.str.strip())
    hv = hv[hv["halal_status"] != ""]                       # only rows you filled in
    index_of = {(n, c): i for i, (n, c) in enumerate(zip(rest["restaurant_name"], rest["city"]))}
    problems = []
    for row in hv.itertuples(index=False):
        i = index_of.get((row.restaurant_name, row.city))
        if i is None:
            problems.append(f"{row.restaurant_name} ({row.city}): not found in the dataset")
        elif row.halal_status not in HALAL_VALUES:
            problems.append(f"{row.restaurant_name}: halal_status must be one of {sorted(HALAL_VALUES)}")
        elif row.halal_status == "halal_certified" and (row.halal_source == "" or row.checked_on == ""):
            problems.append(f"{row.restaurant_name}: halal_certified needs halal_source AND checked_on")
        else:
            source = row.halal_source
            if row.checked_on:
                source = f"{source} (checked {row.checked_on})".strip()
            rest.loc[i, "halal_status"] = row.halal_status
            rest.loc[i, "halal_source"] = source if source else rest.loc[i, "halal_source"]
            applied += 1
    if problems:
        raise SystemExit("STOP - fix these rows in halal_verified.csv:\n  " + "\n  ".join(problems))
log(f"Halal checks applied from halal_verified.csv: {applied}")

# 5. Check allowed values
bad_halal = rest[~rest["halal_status"].isin(HALAL_VALUES)]
bad_price = rest[~rest["price_range"].isin(PRICE_VALUES)]
log(f"Rows with invalid halal_status: {len(bad_halal)}")
log(f"Rows with invalid price_range:  {len(bad_price)}")

# 6. Check price_range agrees with avg_price_rm (budget <=15, moderate 15-40, expensive >40)
def band(p):
    return "budget" if p <= 15 else ("moderate" if p <= 40 else "expensive")
mismatch = rest[rest["avg_price_rm"].apply(band) != rest["price_range"]]
log(f"Rows where price_range disagrees with avg_price_rm: {len(mismatch)}")

# 7. Same address used by two restaurants (informational only)
dup_addr = rest[rest["address"].duplicated(keep=False)]
log(f"Rows sharing an address with another restaurant: {len(dup_addr)}")

# 8. Add a numeric restaurant_id and link the menu items to it
rest.insert(0, "restaurant_id", range(1, len(rest) + 1))
key = rest[["restaurant_id", "restaurant_name", "city"]]
menu = menu.merge(key, on=["restaurant_name", "city"], how="left")
unmatched = menu["restaurant_id"].isna().sum()
log(f"Menu items that match no restaurant: {unmatched}")
menu = menu.dropna(subset=["restaurant_id"]).copy()
menu["restaurant_id"] = menu["restaurant_id"].astype(int)
menu = menu[["restaurant_id", "food_name", "food_price_rm", "food_category"]]
menu = menu.drop_duplicates().reset_index(drop=True)
menu.insert(0, "menu_item_id", range(1, len(menu) + 1))

# 9. Summaries to read
log("")
log("halal_status counts:\n" + rest["halal_status"].value_counts().to_string())
log("")
log("cuisine_type counts:\n" + rest["cuisine_type"].value_counts().to_string())
log("")
log("state counts:\n" + rest["state"].value_counts().to_string())
log("")
log("avg_price_rm summary:\n" + rest["avg_price_rm"].describe().round(2).to_string())
empty_cols = [c for c in rest.columns if rest[c].isna().all()]
log(f"\nColumns that are completely empty: {empty_cols}")
if (rest["halal_status"] == "halal_certified").sum() == 0:
    log("WARNING: no halal_certified restaurants. The halal filter cannot be tested yet.")

# 10. Save
rest.to_csv(OUT_REST, index=False, encoding="utf-8-sig")
menu.to_csv(OUT_MENU, index=False, encoding="utf-8-sig")
OUT_REPORT.write_text("\n".join(report), encoding="utf-8")
log(f"\nSaved: {OUT_REST.name}, {OUT_MENU.name}, {OUT_REPORT.name} in data/")
