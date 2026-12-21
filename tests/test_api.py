"""
test_api.py - automatic checks for the recommendation service (no server needs to be running).
Run from the project root:  python tests/test_api.py
"""
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent / "engine"))
from api import API_KEY, app  # noqa: E402

client = app.test_client()
H = {"X-API-Key": API_KEY}
results = []
def check(name, condition):
    results.append(bool(condition))
    print(("PASS  " if condition else "FAIL  ") + name)

NEW = {"cuisines": ["Malay"], "budget_max": 25, "preferred_state": "Kelantan", "requires_halal": False}

check("/health works without a key", client.get("/health").status_code == 200)
check("/recommend without a key is rejected (401)", client.post("/recommend", json={"prefs": NEW}).status_code == 401)
check("/recommend with a wrong key is rejected (401)",
      client.post("/recommend", json={"prefs": NEW}, headers={"X-API-Key": "nope"}).status_code == 401)
check("/options lists cuisines and states",
      {"cuisines", "states", "price_bands"} <= set(client.get("/options", headers=H).get_json()))

r = client.post("/recommend", json={"prefs": NEW, "n": 5}, headers=H)
body = r.get_json()
check("new user: 200 and 5 results", r.status_code == 200 and body["count"] == 5)
check("results have rank, name, reason and a score", all(k in body["results"][0] for k in ("rank", "name", "reason", "score")))
check("results are sorted by score", [x["score"] for x in body["results"]] == sorted([x["score"] for x in body["results"]], reverse=True))

from data_access import load_all  # noqa: E402
stored = next(u for u, p in load_all()["prefs"].items() if not p["requires_halal"])
r = client.post("/recommend", json={"user_id": stored, "n": 10}, headers=H)
check("stored user: 200", r.status_code == 200 and r.get_json()["count"] > 0)
check("stored user is told their alpha (hybrid weight)", r.get_json()["alpha"] is not None)

r = client.post("/recommend", json={"prefs": {**NEW, "requires_halal": True}}, headers=H)
halal = r.get_json()
check("halal user: 200 and only certified restaurants (or an empty list with a note)",
      r.status_code == 200 and (all(x["halal_status"] == "halal_certified" for x in halal["results"])
                                and (halal["count"] > 0 or halal["note"])))

check("unknown user id -> 404", client.post("/recommend", json={"user_id": 99999999}, headers=H).status_code == 404)
check("nothing to go on -> 400", client.post("/recommend", json={}, headers=H).status_code == 400)
check("n = 0 -> 400", client.post("/recommend", json={"prefs": NEW, "n": 0}, headers=H).status_code == 400)
check("n = 'ten' -> 400", client.post("/recommend", json={"prefs": NEW, "n": "ten"}, headers=H).status_code == 400)
check("unknown cuisine -> 400", client.post("/recommend", json={"prefs": {"cuisines": ["Martian"]}}, headers=H).status_code == 400)
check("negative budget -> 400", client.post("/recommend", json={"prefs": {"budget_max": -5}}, headers=H).status_code == 400)
check("SQL-looking user_id string -> 400", client.post("/recommend", json={"user_id": "1; DROP TABLE users"}, headers=H).status_code == 400)
check("max_price is respected",
      all(x["avg_price"] <= 12 for x in client.post("/recommend", json={"prefs": NEW, "max_price": 12}, headers=H).get_json()["results"]))
check("not JSON -> 400", client.post("/recommend", data="hello", headers=H).status_code == 400)
check("wrong method -> 405", client.get("/recommend", headers=H).status_code == 405)

check("halal_level 'muslim_friendly' is accepted",
      client.post("/recommend", json={"prefs": {"halal_level": "muslim_friendly", "budget_max": 50}, "n": 3}, headers=H).status_code == 200)
check("a bad halal_level -> 400", client.post("/recommend", json={"prefs": {"halal_level": "maybe"}}, headers=H).status_code == 400)
check("vegetarian must be true or false -> 400", client.post("/recommend", json={"prefs": {"vegetarian": "yes"}}, headers=H).status_code == 400)

_rid = int(load_all()["restaurants"]["id"].iloc[0])
_s = client.post("/similar", json={"restaurant_id": _rid, "n": 3}, headers=H)
check("/similar: 200 and 3 results, not the restaurant itself",
      _s.status_code == 200 and _s.get_json()["count"] == 3 and all(r["restaurant_id"] != _rid for r in _s.get_json()["results"]))
check("/similar: unknown restaurant -> 404", client.post("/similar", json={"restaurant_id": 99999999}, headers=H).status_code == 404)
check("/similar: bad id -> 400", client.post("/similar", json={"restaurant_id": "abc"}, headers=H).status_code == 400)
check("/similar: without the key -> 401", client.post("/similar", json={"restaurant_id": _rid}).status_code == 401)

print(f"\n{sum(results)} of {len(results)} checks passed")
sys.exit(0 if all(results) else 1)
