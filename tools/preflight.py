"""
preflight.py - checks that the project is ready to demonstrate or deploy.
Run from the project root:  python tools/preflight.py
PASS = fine, WARN = worth a look, FAIL = fix before the demo. Exit code 1 if anything FAILs.
"""
import json
import sys
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
WEB = ROOT / "web"
results = []
def report(status, text):
    results.append(status)
    print(f"{status:<5} {text}")

# ---------- .env ----------
env = {}
env_file = WEB / ".env"
if not env_file.exists():
    report("FAIL", "web\\.env is missing")
else:
    for line in env_file.read_text(encoding="utf-8-sig").splitlines():
        line = line.strip()
        if line and not line.startswith("#") and "=" in line:
            k, v = line.split("=", 1)
            env[k.strip()] = v.strip().strip('"').strip("'")
    report("PASS" if env.get("APP_KEY") else "FAIL", "APP_KEY is set" if env.get("APP_KEY") else "APP_KEY is empty (run: php artisan key:generate)")
    debug = env.get("APP_DEBUG", "true").lower()
    report("PASS" if debug == "false" else "WARN", "APP_DEBUG=false (friendly error pages, no code shown to visitors)" if debug == "false"
           else "APP_DEBUG is not false: fine while developing, but visitors would see code details. Set false for the demo")
    report("PASS" if env.get("APP_ENV") == "production" else "WARN", f"APP_ENV is {env.get('APP_ENV', 'not set')} (use production for the demo)")
    key = env.get("ENGINE_API_KEY", "")
    report("PASS" if key and key != "dev-key-change-me" else "WARN",
           "ENGINE_API_KEY is a private value" if key and key != "dev-key-change-me"
           else "ENGINE_API_KEY is missing or the default dev key. Set the same strong value in web\\.env and in the Flask terminal")
    report("PASS" if env.get("APP_TIMEZONE") else "WARN", "APP_TIMEZONE is set" if env.get("APP_TIMEZONE") else "APP_TIMEZONE is not set (times show in UTC)")

# ---------- files ----------
for rel, why in [("public/vendor/bootstrap/bootstrap.min.css", "offline Bootstrap"),
                 ("public/vendor/bootstrap/bootstrap.bundle.min.js", "offline Bootstrap script"),
                 ("public/vendor/bootstrap-icons/bootstrap-icons.min.css", "offline icons"),
                 ("public/images/icon-192.png", "app icon")]:
    ok = (WEB / rel).exists()
    report("PASS" if ok else "WARN", f"{rel} present" if ok else f"{rel} missing ({why}): run the matching tools script")
layout = (WEB / "resources/views/layouts/app.blade.php")
if layout.exists():
    uses_cdn = "cdn.jsdelivr.net" in layout.read_text(encoding="utf-8-sig")
    report("WARN" if uses_cdn else "PASS", "the layout still loads Bootstrap from the internet" if uses_cdn else "the layout uses the offline copies of Bootstrap")

# ---------- database ----------
try:
    import pymysql
    conn = pymysql.connect(host=env.get("DB_HOST", "127.0.0.1"), port=int(env.get("DB_PORT", 3306)), user=env.get("DB_USERNAME", "root"),
                           password=env.get("DB_PASSWORD", ""), database=env.get("DB_DATABASE", "food_recommender"), charset="utf8mb4")
    cur = conn.cursor()
    report("PASS", f"connected to MySQL database {env.get('DB_DATABASE', 'food_recommender')}")
    cur.execute("SHOW TABLES"); tables = {r[0] for r in cur.fetchall()}
    need = {"users", "restaurants", "locations", "ratings", "favourites", "recommendations", "recommendation_feedback",
            "user_preferences", "restaurant_views", "search_history", "menu_items", "sessions"}
    missing = sorted(need - tables)
    report("PASS" if not missing else "FAIL", "all required tables exist" if not missing else "missing tables: " + ", ".join(missing) + " (run: php artisan migrate)")
    if "restaurants" in tables:
        cur.execute("SELECT COUNT(*), SUM(is_active), SUM(halal_status='halal_certified') FROM restaurants")
        total, active, certified = cur.fetchone()
        report("PASS" if total else "FAIL", f"{total} restaurants ({int(active or 0)} active)")
        report("PASS" if certified else "WARN", f"{int(certified or 0)} halal-certified restaurants" if certified
               else "0 halal-certified restaurants: 'Certified only' will always be empty. Verify some on MYeHALAL, or explain it in the demo")
    if "users" in tables:
        cur.execute("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")
        report("PASS" if cur.fetchone()[0] else "FAIL", "an active administrator account exists")
        cur.execute("SELECT COUNT(*) FROM users WHERE is_simulated=1")
        n = cur.fetchone()[0]
        report("PASS" if n == 0 else "WARN", f"{n} simulated users in the database: fine for development, say so in your report, and remove them before real use (python engine/generate_simulated_data.py --remove)" if n else "no simulated users")
    conn.close()
except ImportError:
    report("WARN", "pymysql is not installed in this Python (activate (venv)), so the database was not checked")
except Exception as e:
    report("FAIL", f"cannot reach MySQL: {e}")

# ---------- recommendation service ----------
try:
    with urllib.request.urlopen("http://127.0.0.1:5001/health", timeout=3) as r:
        info = json.loads(r.read())
    report("PASS" if info.get("status") == "ok" else "FAIL", f"recommendation service reports {info.get('status')} ({info.get('restaurants')} restaurants)")
except Exception:
    report("WARN", "recommendation service is not running on port 5001 (start: python engine\\api.py)")

print(f"\n{results.count('PASS')} passed, {results.count('WARN')} warnings, {results.count('FAIL')} failed")
sys.exit(1 if "FAIL" in results else 0)