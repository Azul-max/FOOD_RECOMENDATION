"""
make_halal_template.py - creates data/halal_verified.csv, a worksheet of restaurants
worth checking for halal status. It only suggests WHERE TO LOOK. It never decides
halal status. It will NOT overwrite the file if it already exists.
Run from the project root:  python engine/make_halal_template.py
"""
from pathlib import Path
import pandas as pd

BASE = Path(__file__).resolve().parent.parent
OUT = BASE / "data" / "halal_verified.csv"

if OUT.exists():
    raise SystemExit(f"{OUT.name} already exists - not overwriting your work.")

rest = pd.read_csv(BASE / "data" / "restaurants_clean.csv")
menu = pd.read_csv(BASE / "data" / "menu_items_clean.csv")

# Put each restaurant's dishes into one text so we can search it
dishes = menu.groupby("restaurant_id")["food_name"].apply(" | ".join)
rest["dishes"] = rest["restaurant_id"].map(dishes).fillna("")
text = (rest["restaurant_name"] + " " + rest["dishes"]).str.lower()

def priority(i):
    t = text.iloc[i]
    label = rest.loc[i, "saji_halal_label"]
    if label == "halal":
        return "0-Saji label: halal"
    if any(w in t for w in ("halal", "muslim", "清真")):
        return "1-mentions halal/muslim"
    if label == "pengusaha-muslim" and any(w in t for w in ("nasi kandar", "mamak", "murtabak", "roti canai")):
        return "2-Muslim-run mamak"
    if label == "pengusaha-muslim":
        return "3-Muslim-run"
    return ""

rest["check_priority"] = [priority(i) for i in range(len(rest))]
cand = rest[(rest["halal_status"] == "unknown") & (rest["check_priority"] != "")].copy()
cand = cand.sort_values(["check_priority", "state", "city", "restaurant_name"])

sheet = cand[["restaurant_name", "city", "state", "check_priority", "saji_halal_label"]].copy()
for col in ("halal_status", "halal_source", "checked_on"):
    sheet[col] = ""          # YOU fill these in after checking
sheet.to_csv(OUT, index=False, encoding="utf-8-sig")

print(f"Created {OUT.name} with {len(sheet)} restaurants to check:")
print(sheet["check_priority"].value_counts().sort_index().to_string())
