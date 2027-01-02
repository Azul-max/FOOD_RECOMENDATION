"""
contrast_audit.py - checks the colour pairs FoodieFind uses against WCAG 2.1 AA.
Normal text needs 4.5:1, large text and icons need 3:1. Run from the project root:
    python tools/contrast_audit.py
It reads the colours from web/public/css/app.css, so it stays in step with the design.
"""
import re
import sys
from pathlib import Path

css = (Path(__file__).resolve().parent.parent / "web" / "public" / "css" / "app.css").read_text(encoding="utf-8-sig")
tokens = dict(re.findall(r"--([a-z-]+):\s*(#[0-9a-fA-F]{6})", css))

def rgb(h): h = h.lstrip("#"); return tuple(int(h[i:i + 2], 16) for i in (0, 2, 4))
def lum(c):
    def f(v):
        v /= 255
        return v / 12.92 if v <= 0.03928 else ((v + 0.055) / 1.055) ** 2.4
    r, g, b = (f(x) for x in c)
    return 0.2126 * r + 0.7152 * g + 0.0722 * b
def blend(fg, bg, alpha): return tuple(round(alpha * f + (1 - alpha) * b) for f, b in zip(fg, bg))
def ratio(a, b):
    la, lb = sorted((lum(a), lum(b)), reverse=True)
    return (la + 0.05) / (lb + 0.05)

W, BLACK = (255, 255, 255), (0, 0, 0)
brand, muted, halal = rgb(tokens["brand"]), rgb(tokens["muted"]), rgb(tokens["halal"])
bg, soft, text = rgb(tokens["bg"]), rgb(tokens["brand-soft"]), rgb(tokens["text"])
# Bootstrap 5.3 defaults used in the pages
primary, secondary, success, danger = rgb("#0d6efd"), rgb("#6c757d"), rgb("#198754"), rgb("#dc3545")
warning, info, light = rgb("#ffc107"), rgb("#0dcaf0"), rgb("#f8f9fa")

PAIRS = [  # (description, foreground, background, needs)
    ("Body text on page background", text, bg, 4.5),
    ("Muted text on page background", muted, bg, 4.5),
    ("Muted text on white cards", muted, W, 4.5),
    ("Links (brand) on page background", brand, bg, 4.5),
    ("White text on brand (nav bar, buttons)", W, brand, 4.5),
    ("Nav link text (white 82%) on brand", blend(W, brand, .82), brand, 4.5),
    ("'Hello, name' (white 75%) on brand", blend(W, brand, .75), brand, 4.5),
    ("Splash tagline (white 80%) on brand", blend(W, brand, .80), brand, 4.5),
    ("Halal badge: white on halal green", W, halal, 4.5),
    ("Badge text-bg-secondary: white on grey", W, secondary, 4.5),
    ("Badge text-bg-primary (match %): white on blue", W, primary, 4.5),
    ("Badge text-bg-light: muted on light", muted, light, 4.5),
    ("Chip text on soft brand (filter chips)", brand, soft, 4.5),
    ("Bottom-bar label (muted) on white", muted, W, 4.5),
    ("Bottom-bar active label (brand) on white", brand, W, 4.5),
    ("btn-outline-primary text on white", primary, W, 4.5),
    ("btn-outline-success text on white", success, W, 4.5),
    ("btn-outline-danger text on white", danger, W, 4.5),
    ("btn-outline-warning text on white (favourite button, fixed)", rgb(tokens["accent"]), W, 4.5),
    ("btn-outline-warning on hover: white on accent", W, rgb(tokens["accent"]), 4.5),
    ("btn-warning: dark text on yellow", BLACK, warning, 4.5),
    ("Toast: white on dark", W, text, 4.5),
    ("Focus ring (brand navy) on white and on cards", brand, W, 3.0),
    ("Focus ring (brand navy) on the page background", brand, bg, 3.0),
    ("Danger text (delete account) on white", danger, W, 4.5),
    ("Focus ring (white) on the brand nav bar", W, brand, 3.0),
]
fails = 0
print(f"{'pair':<60}{'ratio':>7}  need  result")
for name, fg, back, need in PAIRS:
    r = ratio(fg, back)
    ok = r >= need
    fails += not ok
    print(f"{name:<60}{r:>7.2f}  {need:<4}  {'PASS' if ok else 'FAIL'}")
print(f"\n{len(PAIRS) - fails} of {len(PAIRS)} pairs pass")
sys.exit(1 if fails else 0)