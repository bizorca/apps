#!/usr/bin/env python3
"""Build the Financial Oracle card images from Jassen's printed oracle deck.

Usage:
  python3 bin/build-oracle-art.py                  # every card + the back
  python3 bin/build-oracle-art.py --quality 78     # change the WebP quality

No Gemini: every card already has art. The source is the Financial
Reflections oracle tarot deck Jassen built on 2026-11-13
(writer/reflections/build-oracle.sh -> dtc-tarot/finance/), whose faces carry
the watercolour, the name, the keepline, and "No. N". Those files are 900 x
1500 at 300 dpi with a 1/8in (37.5 px) bleed on every side; this script cuts
the bleed off (leaving the 2.75 x 4.75in trim, ratio 0.579), scales to 600
px wide, and writes public/img/oracle/NN-slug.webp and back.webp.

The source folder is read-only here. Nothing is written outside
public/img/oracle/.
"""

import argparse
import sys
from pathlib import Path

from PIL import Image

HERE = Path(__file__).resolve().parent.parent          # apps/astrology
ARCHIPELAGO = HERE.parent.parent                         # Archipelago
SRC = ARCHIPELAGO / 'writer' / 'reflections' / 'dtc-tarot' / 'finance'
OUT = HERE / 'public' / 'img' / 'oracle'

BLEED = 37.5 / 900        # bleed as a fraction of the source width (1/8in of 3in)
WIDTH = 600


def build(src: Path, dest: Path, quality: int) -> int:
    with Image.open(src) as im:
        im = im.convert('RGB')
        w, h = im.size
        b = round(BLEED * w)
        im = im.crop((b, b, w - b, h - b))
        cw, ch = im.size
        height = round(WIDTH * ch / cw)
        im = im.resize((WIDTH, height), Image.LANCZOS)
        im.save(dest, 'WEBP', quality=quality, method=6)
    return dest.stat().st_size


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument('--quality', type=int, default=90)
    args = ap.parse_args()

    faces = sorted((SRC / 'faces').glob('[0-9][0-9]-*.png'))
    if len(faces) != 36:
        print(f'expected 36 faces in {SRC / "faces"}, found {len(faces)}', file=sys.stderr)
        return 1
    OUT.mkdir(parents=True, exist_ok=True)
    total = 0
    for f in faces + [SRC / 'back.png']:
        dest = OUT / (f.stem + '.webp')
        size = build(f, dest, args.quality)
        total += size
        print(f'{dest.name:28s} {size / 1024:6.1f} KB')
    print(f'{len(faces) + 1} files, {total / 1024 / 1024:.1f} MB')
    return 0


if __name__ == '__main__':
    sys.exit(main())
