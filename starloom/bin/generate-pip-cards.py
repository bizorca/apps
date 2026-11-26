#!/usr/bin/env python3
"""Draw the cardology pip cards (2-10 of each suit, 36 cards) as SVG and
rasterize them to webp, in the same palette as the painted tarot and court cards.

Usage:
  python3 bin/generate-pip-cards.py            # all 36
  python3 bin/generate-pip-cards.py 7H 10S     # some

Writes art-src/cards/<id>.svg (the source) and public/img/cards/<id>.webp
(600x900, quality 80). Needs CairoSVG (pip install cairosvg) and the cairo
library (brew install cairo); on macOS the script re-runs itself with
DYLD_FALLBACK_LIBRARY_PATH pointing at Homebrew so cairocffi can find it.
Pip positions follow the standard playing-card layouts; pips in the lower
half are drawn upside down, the centre row stays upright.
"""

import os
import sys
from pathlib import Path

if sys.platform == "darwin" and "DYLD_FALLBACK_LIBRARY_PATH" not in os.environ:
    os.environ["DYLD_FALLBACK_LIBRARY_PATH"] = "/opt/homebrew/lib:/usr/local/lib"
    os.execv(sys.executable, [sys.executable] + sys.argv)

APP = Path(__file__).resolve().parent.parent
SRC_DIR = APP / "art-src" / "cards"
WEB_DIR = APP / "public" / "img" / "cards"

W, H = 600, 900
CREAM = "#f6ecd8"
TERRACOTTA = "#c26a25"
GOLD = "#b8964a"
RED = "#b3402a"      # terracotta red for hearts and diamonds
BLACK = "#1f1d3a"    # deep indigo-black for clubs and spades

# Suit shapes drawn in a 100x100 box centred on (50, 50).
SUIT_PATHS = {
    "H": "M50 92 C 22 68, 2 50, 2 30 C 2 14, 14 4, 28 4 C 39 4, 46 10, 50 20 "
         "C 54 10, 61 4, 72 4 C 86 4, 98 14, 98 30 C 98 50, 78 68, 50 92 Z",
    "D": "M50 2 C 60 20, 72 36, 86 50 C 72 64, 60 80, 50 98 "
         "C 40 80, 28 64, 14 50 C 28 36, 40 20, 50 2 Z",
    "S": "M50 2 C 66 22, 98 40, 98 62 C 98 77, 87 86, 74 86 C 64 86, 57 81, 53 73 "
         "C 54 84, 59 92, 68 98 L 32 98 C 41 92, 46 84, 47 73 C 43 81, 36 86, 26 86 "
         "C 13 86, 2 77, 2 62 C 2 40, 34 22, 50 2 Z",
    "C": "M50 4 A 21 21 0 0 1 67 37 A 21 21 0 1 1 55 69 C 56 82, 61 91, 69 98 "
         "L 31 98 C 39 91, 44 82, 45 69 A 21 21 0 1 1 33 37 A 21 21 0 0 1 50 4 Z",
}
SUIT_COLOR = {"H": RED, "D": RED, "C": BLACK, "S": BLACK}
SUIT_NAME = {"H": "hearts", "D": "diamonds", "C": "clubs", "S": "spades"}

# Standard pip positions. Columns and rows in card pixels.
L, C, R = 196, 300, 404
T, B, M = 178, 722, 450
Q1, Q3 = 359, 541                 # 9 and 10: four even rows T, Q1, Q3, B
E7 = (T + M) // 2                 # 7 and 8: extra pip between top and middle rows
E8 = H - E7                       # 8: its mirror between middle and bottom rows
E10a, E10b = (T + Q1) // 2, (Q3 + B) // 2

LAYOUTS = {
    2: [(C, T), (C, B)],
    3: [(C, T), (C, M), (C, B)],
    4: [(L, T), (R, T), (L, B), (R, B)],
    5: [(L, T), (R, T), (C, M), (L, B), (R, B)],
    6: [(L, T), (R, T), (L, M), (R, M), (L, B), (R, B)],
    7: [(L, T), (R, T), (C, E7), (L, M), (R, M), (L, B), (R, B)],
    8: [(L, T), (R, T), (C, E7), (L, M), (R, M), (C, E8), (L, B), (R, B)],
    9: [(L, T), (R, T), (L, Q1), (R, Q1), (C, M), (L, Q3), (R, Q3), (L, B), (R, B)],
    10: [(L, T), (R, T), (C, E10a), (L, Q1), (R, Q1), (L, Q3), (R, Q3), (C, E10b), (L, B), (R, B)],
}
for n, pts in LAYOUTS.items():
    assert len(pts) == n, n

PIP = 92          # pip width in px
INDEX_PIP = 40    # corner suit symbol


def pip(suit, x, y, size, inverted=False):
    s = size / 100
    rot = f" rotate(180 {x} {y})" if inverted else ""
    return (f'<path d="{SUIT_PATHS[suit]}" fill="{SUIT_COLOR[suit]}" stroke="{GOLD}" stroke-width="2.2" stroke-linejoin="round" '
            f'transform="{rot.strip()} translate({x - 50 * s:.1f} {y - 50 * s:.1f}) scale({s:.3f})"/>')


def index(rank, suit):
    color = SUIT_COLOR[suit]
    label = str(rank)
    size = 60 if len(label) == 1 else 52
    spacing = ' letter-spacing="-4"' if len(label) > 1 else ""
    return (f'<text x="62" y="104" text-anchor="middle" font-family="Georgia, Times New Roman, serif" '
            f'font-weight="bold" font-size="{size}" fill="{color}"{spacing}>{label}</text>'
            + pip(suit, 62, 142, INDEX_PIP))


def card_svg(rank, suit):
    parts = [
        f'<svg xmlns="http://www.w3.org/2000/svg" width="{W}" height="{H}" viewBox="0 0 {W} {H}">',
        f'<title>{rank} of {SUIT_NAME[suit]}</title>',
        f'<rect width="{W}" height="{H}" fill="{TERRACOTTA}"/>',
        f'<rect x="12" y="12" width="{W - 24}" height="{H - 24}" rx="10" fill="{CREAM}"/>',
        f'<rect x="20" y="20" width="{W - 40}" height="{H - 40}" rx="7" fill="none" stroke="{GOLD}" stroke-width="2.5"/>',
        f'<rect x="26" y="26" width="{W - 52}" height="{H - 52}" rx="5" fill="none" stroke="{GOLD}" stroke-width="0.8" opacity="0.7"/>',
        index(rank, suit),
        f'<g transform="rotate(180 {W / 2} {H / 2})">{index(rank, suit)}</g>',
    ]
    for x, y in LAYOUTS[rank]:
        parts.append(pip(suit, x, y, PIP, inverted=y > M))
    parts.append("</svg>")
    return "\n".join(parts)


def main():
    import cairosvg
    from io import BytesIO
    from PIL import Image

    ids = [f"{r}{s}" for s in "HCDS" for r in range(2, 11)]
    wanted = sys.argv[1:] or ids
    bad = [i for i in wanted if i not in ids]
    if bad:
        sys.exit(f"not a pip card: {bad}")
    SRC_DIR.mkdir(parents=True, exist_ok=True)
    WEB_DIR.mkdir(parents=True, exist_ok=True)
    for cid in wanted:
        rank, suit = int(cid[:-1]), cid[-1]
        svg = card_svg(rank, suit)
        (SRC_DIR / f"{cid}.svg").write_text(svg)
        png = cairosvg.svg2png(bytestring=svg.encode(), output_width=W, output_height=H)
        Image.open(BytesIO(png)).convert("RGB").save(WEB_DIR / f"{cid}.webp", "WEBP", quality=80, method=6)
    print(f"{len(wanted)} pip cards written")


if __name__ == "__main__":
    main()
