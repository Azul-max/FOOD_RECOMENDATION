"""
make_icons.py - draws the FoodieFind app icons (PNG) for the home screen.
Run from the project root:  python tools/make_icons.py
"""
from pathlib import Path
from PIL import Image, ImageDraw

OUT = Path(__file__).resolve().parent.parent / "web" / "public" / "images"
OUT.mkdir(parents=True, exist_ok=True)
NAVY, AMBER, WHITE = (31, 58, 104), (245, 158, 11), (255, 255, 255)

def draw(size, maskable=False):
    s = size * 4                                   # draw big, then shrink for smooth edges
    img = Image.new("RGBA", (s, s), NAVY + (255,) if maskable else (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    if not maskable:
        d.rounded_rectangle([0, 0, s - 1, s - 1], radius=int(s * 0.25), fill=NAVY + (255,))
    u = s / 64
    c = s / 2
    d.ellipse([c - 15 * u, c - 15 * u, c + 15 * u, c + 15 * u], outline=WHITE, width=int(3.5 * u))
    d.ellipse([c - 6.5 * u, c - 6.5 * u, c + 6.5 * u, c + 6.5 * u], fill=AMBER)
    for x in (11, 53):
        d.line([x * u, 20 * u, x * u, 44 * u], fill=WHITE, width=int(3.5 * u))
        for y in (20, 44):
            r = 1.75 * u
            d.ellipse([x * u - r, y * u - r, x * u + r, y * u + r], fill=WHITE)
    return img.resize((size, size), Image.LANCZOS)

draw(192).save(OUT / "icon-192.png")
draw(512).save(OUT / "icon-512.png")
draw(180, maskable=True).save(OUT / "apple-touch-icon.png")
print("Created icon-192.png, icon-512.png and apple-touch-icon.png in", OUT)