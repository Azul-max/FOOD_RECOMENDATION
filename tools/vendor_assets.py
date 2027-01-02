"""
vendor_assets.py - copies Bootstrap and Bootstrap Icons into the project, so the site looks right
even with no internet (for example during your demo). Downloads each package once from the npm registry.
Run from the project root:  python tools/vendor_assets.py
"""
import io
import re
import sys
import tarfile
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent / "web" / "public" / "vendor"
PACKAGES = [
    # (npm tarball URL, {path inside the package: file to create under web/public/vendor/})
    ("https://registry.npmjs.org/bootstrap/-/bootstrap-5.3.3.tgz", {
        "package/dist/css/bootstrap.min.css": "bootstrap/bootstrap.min.css",
        "package/dist/js/bootstrap.bundle.min.js": "bootstrap/bootstrap.bundle.min.js",
        "package/LICENSE": "bootstrap/LICENSE",
    }),
    ("https://registry.npmjs.org/bootstrap-icons/-/bootstrap-icons-1.11.3.tgz", {
        "package/font/bootstrap-icons.min.css": "bootstrap-icons/bootstrap-icons.min.css",
        "package/font/fonts/bootstrap-icons.woff2": "bootstrap-icons/fonts/bootstrap-icons.woff2",
        "package/font/fonts/bootstrap-icons.woff": "bootstrap-icons/fonts/bootstrap-icons.woff",
        "package/LICENSE": "bootstrap-icons/LICENSE",
    }),
]

def download(url):
    last = None
    for _ in range(3):
        try:
            with urllib.request.urlopen(url, timeout=60) as r:
                return r.read()
        except Exception as e:                      # try again a couple of times
            last = e
    raise SystemExit(f"Could not download {url}\n  {last}\n  Check your internet connection and try again.")

for url, wanted in PACKAGES:
    print("Downloading", url.rsplit("/", 1)[-1], "...")
    with tarfile.open(fileobj=io.BytesIO(download(url)), mode="r:gz") as tar:
        for inside, target in wanted.items():
            member = tar.extractfile(inside)
            if member is None:
                raise SystemExit(f"{inside} was not found in the package.")
            data = member.read()
            if target.endswith((".css", ".js")):    # drop the pointer to a source map we do not ship
                text = re.sub(r"/\*# sourceMappingURL=.*?\*/\s*$|//# sourceMappingURL=.*$", "", data.decode("utf-8"), flags=re.M).rstrip() + "\n"
                data = text.encode("utf-8")
            out = ROOT / target
            out.parent.mkdir(parents=True, exist_ok=True)
            out.write_bytes(data)
            print(f"  saved {target}  ({len(data) // 1024} KB)")

must = ["bootstrap/bootstrap.min.css", "bootstrap/bootstrap.bundle.min.js",
        "bootstrap-icons/bootstrap-icons.min.css", "bootstrap-icons/fonts/bootstrap-icons.woff2"]
missing = [m for m in must if not (ROOT / m).exists() or (ROOT / m).stat().st_size < 1000]
if missing:
    sys.exit("Something went wrong, these files are missing or empty: " + ", ".join(missing))
css = (ROOT / "bootstrap-icons" / "bootstrap-icons.min.css").read_text(encoding="utf-8")
print("Icon font reference found in the CSS:", "fonts/bootstrap-icons.woff2" in css)
print("\nDone. Now run: python patch_v13.py")