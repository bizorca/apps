#!/usr/bin/env python3
"""Paint the cardology deck's picture cards with Gemini: 12 courts, 4 aces,
the Joker and the card back (18 images). The 36 pip cards are drawn exactly
by bin/generate-pip-cards.py instead, because image models miscount pips.

Usage:
  GEMINI_API_KEY=... python3 bin/generate-card-art.py            # every missing card
  GEMINI_API_KEY=... python3 bin/generate-card-art.py KH AS back
  GEMINI_API_KEY=... python3 bin/generate-card-art.py --force QS --note "..."
  python3 bin/generate-card-art.py --webp-only       # rebuild webp from raw PNGs
  python3 bin/generate-card-art.py --contact-sheet   # all 54 cards, for review

Same house style as the tarot deck (bin/generate-tarot-art.py). The key comes
only from GEMINI_API_KEY and is sent in the x-goog-api-key header. Raw PNGs go
to art-src/cards/<id>.png, web versions to public/img/cards/<id>.webp
(600x900). Painted cards keep their top-left and bottom-right corners plain so
the page can overlay rank and suit indices in HTML. Every API call is logged
to art-src/cards/generation-log.tsv.
"""

import argparse
import base64
import concurrent.futures
import json
import os
import random
import sys
import threading
import time
import urllib.error
import urllib.request
from datetime import datetime
from pathlib import Path

APP = Path(__file__).resolve().parent.parent
RAW_DIR = APP / "art-src" / "cards"
WEB_DIR = APP / "public" / "img" / "cards"
LOG = RAW_DIR / "generation-log.tsv"
API = "https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent"

STYLE = (
    "An original illustration for a playing card, painted in the same house style as a companion "
    "tarot deck: a rich gouache-and-ink painting with fine gold linework outlining forms, clothing "
    "folds and details. Full-bleed vertical card with a slim, slightly art-nouveau decorative border: "
    "a terracotta band with fine gold flowing-vine linework, framing a cream inner field. The border "
    "runs all the way to the edges of the image with square corners: no white margin, no paper "
    "background, no rounded corners, no drop shadow. Warm palette built around terracotta and burnt "
    "orange (#c26a25), deep indigo, cream, and muted gold, with soft warm light and a calm, dignified "
    "mood. Matte painted texture, flat-ish decorative shading, no photorealism, no 3D render look. "
    "Figures are well drawn with correct anatomy, natural hands with five fingers, and clear, "
    "well-proportioned faces; people show a natural, unforced variety of skin tones and features."
)

CORNERS = (
    "RESERVED CORNERS: just inside the border, the top-left corner and the bottom-right corner of "
    "the picture stay empty: in each, an area about one fifth of the card's width wide and one "
    "seventh of the card's height tall shows only smooth plain cream, with nothing painted in it (no "
    "ornament, no suit symbol, no letter, no figure, no scenery). Do NOT draw a box, frame, panel, "
    "outline, or label shape around these areas; the backdrop simply fades softly into plain cream "
    "there, like a painterly mist. Never a hard-edged shape: no notch, cutout, quarter-circle, "
    "rounded tab, or box in the corners. Keep the figure and all decoration away from those two corners."
)

NO_TEXT = (
    "ABSOLUTELY NO TEXT anywhere in the image: no letters (no K, Q, J or A), no numbers, no rank or "
    "suit index in any corner, no card name, no words, no captions, no signature, no monograms."
)

RED = "terracotta red"
BLACK = "deep indigo-black"
SUITS = {
    "H": ("heart", "hearts", RED),
    "D": ("diamond", "diamonds", RED),
    "C": ("club", "clubs", BLACK),
    "S": ("spade", "spades", BLACK),
}


def court(rank, suit, look):
    one, many, color = SUITS[suit]
    title = {"K": "king", "Q": "queen", "J": "jack (a young page of the court)"}[rank]
    return (
        f"A half-length portrait of a {title} of {many}, a single figure facing the viewer, shown "
        f"from the waist up and centred in the card. {look} Exactly one {one} symbol appears on the "
        f"card, worn as a large {color} emblem with a gold edge on the chest of the garment, clearly "
        f"recognisable as the playing-card {one} shape. No other {one} symbols and no other suit "
        f"symbols anywhere: no small repeated {one} motifs on sleeves, shoulders, hood, crown, hem or "
        f"backdrop. Behind the figure, a richly painted backdrop of soft "
        f"{'terracotta and gold' if color == RED else 'deep indigo and gold'} damask pattern, "
        f"fading to plain cream only in the two reserved corners."
    )


def ace(suit, extra=""):
    one, many, color = SUITS[suit]
    return (
        f"The ace of {many}. Exactly one large, ornate {one} symbol fills the centre of the card, "
        f"in {color} with fine gold filigree inside it and a delicate gold art-nouveau wreath of "
        f"vines and small leaves around it, on a plain cream field. {extra}The {one} is the classic "
        f"playing-card {one} shape, upright and symmetrical. No other suit symbols anywhere: "
        f"exactly one {one} on the whole card. No figures."
    )


SCENES = {
    "KH": court("K", "H", "A bearded king in terracotta-red and cream robes with a gold crown, holding a sword raised behind his head, calm and noble."),
    "QH": court("Q", "H", "A gracious queen in terracotta and cream robes with a gold crown, holding a single red rose."),
    "JH": court("J", "H", "A young man in a soft cap and a terracotta and cream tunic, seen in three-quarter profile, holding a sprig of green leaves."),
    "KD": court("K", "D", "A king in profile, with a trimmed beard and gold crown, in terracotta and gold robes, holding a ceremonial battle axe upright."),
    "QD": court("Q", "D", "A poised queen with a gold crown in cream and terracotta robes, holding a single tulip."),
    "JD": court("J", "D", "A young man in a plumed cap and a terracotta tunic, holding a tall halberd upright, alert and cheerful."),
    "KC": court("K", "C", "A broad-shouldered king with a full beard and gold crown, in deep indigo and gold robes, holding a golden orb."),
    "QC": court("Q", "C", "A thoughtful queen with a gold crown in deep indigo and cream robes, holding a small bouquet of flowers."),
    "JC": court("J", "C", "A young man in a feathered cap and an indigo and cream tunic, holding a single long arrow upright."),
    "KS": court("K", "S", "A stern, wise king with a long beard and gold crown, in deep indigo and gold robes, holding a sword upright before him."),
    "QS": court("Q", "S", "A regal queen with a gold crown in deep indigo and cream robes, holding a slim golden scepter."),
    "JS": court("J", "S", "A young man in profile in a dark indigo cap and tunic, holding a short wooden staff, quiet and watchful."),
    "AH": ace("H"),
    "AD": ace("D"),
    "AC": ace("C"),
    "AS": ace("S", "As the traditional showpiece ace, the spade is especially ornate, with gold scrollwork flourishes radiating from it. "),
    "JOKER": (
        "The joker card. A cheerful jester, a single figure shown from the knees up mid-dance, in a "
        "motley tunic of terracotta and indigo patches, a three-pointed belled cap with small gold "
        "bells, holding a marotte (a jester's stick topped with a tiny carved jester head). Playful, "
        "kind face. Behind him a softly painted backdrop of terracotta and indigo harlequin diamonds with gold sparkles, fading to plain cream only in the two reserved corners. No suit symbols on the card."
    ),
    "back": (
        "The back of a playing card. A perfectly symmetrical design with both mirror symmetry and "
        "180-degree rotational symmetry, so it looks identical when turned upside down. A terracotta "
        "(#c26a25) field covered in a fine gold diamond-lattice pattern. In the centre, a vertical oval "
        "medallion of deep indigo framed by a gold rim, holding a gold eight-pointed star with a small "
        "radiant sun at its heart. Small matching gold star ornaments sit symmetrically in all four "
        "corners. A slim deep-indigo border with fine gold inner and outer rules frames the card. "
        "Flat, decorative, ornamental; no figures, no faces, no suit symbols."
    ),
}

ORDER = ["AH", "JH", "QH", "KH", "AC", "JC", "QC", "KC", "AD", "JD", "QD", "KD",
         "AS", "JS", "QS", "KS", "JOKER", "back"]
assert set(ORDER) == set(SCENES)
ALL_IDS = [f"{r}{s}" for s in "HCDS" for r in ["A"] + [str(n) for n in range(2, 11)] + ["J", "Q", "K"]] + ["JOKER", "back"]

_log_lock = threading.Lock()


def build_prompt(cid, note=""):
    parts = [STYLE, ("CARD: " if cid == "back" else "SCENE: ") + SCENES[cid]]
    if cid == "back":
        parts.append("The back has no reserved corners; the pattern fills the whole card.")
    else:
        parts.append(CORNERS)
    parts.append(NO_TEXT)
    if note:
        parts.append("IMPORTANT: " + note)
    parts.append("Reminder: no text, letters, or numbers anywhere on the card.")
    return "\n\n".join(parts)


def log_call(cid, model, status, seconds):
    with _log_lock:
        new = not LOG.exists()
        with LOG.open("a") as fh:
            if new:
                fh.write("time\tid\tmodel\tstatus\tseconds\n")
            fh.write(f"{datetime.now().isoformat(timespec='seconds')}\t{cid}\t{model}\t{status}\t{seconds:.1f}\n")


def generate(cid, model, key, note="", max_tries=5):
    body = json.dumps({
        "contents": [{"parts": [{"text": build_prompt(cid, note)}]}],
        "generationConfig": {
            "responseModalities": ["IMAGE"],
            "imageConfig": {"aspectRatio": "2:3", "imageSize": "1K"},
        },
    }).encode()
    for attempt in range(1, max_tries + 1):
        t0 = time.time()
        req = urllib.request.Request(
            API.format(model=model), data=body, method="POST",
            headers={"Content-Type": "application/json", "x-goog-api-key": key},
        )
        try:
            with urllib.request.urlopen(req, timeout=300) as resp:
                payload = json.load(resp)
        except urllib.error.HTTPError as e:
            log_call(cid, model, f"http{e.code}", time.time() - t0)
            detail = e.read()[:300].decode(errors="replace")
            if e.code in (429, 500, 502, 503, 504) and attempt < max_tries:
                wait = min(120, 2 ** attempt * 5) + random.uniform(0, 3)
                print(f"  {cid}: HTTP {e.code}, retry in {wait:.0f}s", flush=True)
                time.sleep(wait)
                continue
            raise RuntimeError(f"{cid}: HTTP {e.code}: {detail}")
        except (urllib.error.URLError, TimeoutError, ConnectionError) as e:
            log_call(cid, model, "neterr", time.time() - t0)
            if attempt < max_tries:
                time.sleep(2 ** attempt * 5)
                continue
            raise
        for cand in payload.get("candidates", []):
            for part in cand.get("content", {}).get("parts", []):
                inline = part.get("inlineData") or part.get("inline_data")
                if inline and inline.get("data"):
                    log_call(cid, model, "ok", time.time() - t0)
                    return base64.b64decode(inline["data"])
        reason = (payload.get("candidates") or [{}])[0].get("finishReason") or payload.get("promptFeedback")
        log_call(cid, model, f"noimage:{reason}", time.time() - t0)
        if attempt < max_tries:
            print(f"  {cid}: no image ({reason}), retrying", flush=True)
            time.sleep(3)
            continue
        raise RuntimeError(f"{cid}: no image returned ({reason})")


def clean_edges(img):
    """Trim a light paper margin and fill white rounded corners with the border
    colour, so each card is a clean full-bleed rectangle (as in the tarot script)."""
    from PIL import ImageChops, ImageDraw, ImageStat, Image
    corner = img.getpixel((1, 1))
    if min(corner) <= 200:
        corner = (255, 255, 255)
    mask = ImageChops.difference(img, Image.new("RGB", img.size, corner)).convert("L").point(
        lambda v: 255 if v > 28 else 0)
    box = mask.getbbox()
    w, h = img.size
    if box and (box[0] > 2 or box[1] > 2 or box[2] < w - 2 or box[3] < h - 2):
        img = img.crop(box)
    w, h = img.size
    l, t, r, b = 0, 0, w, h
    light = lambda bx: min(ImageStat.Stat(img.crop(bx)).median) > 185
    for _ in range(w // 10):
        if light((l, t + h // 4, l + 1, b - h // 4)): l += 1
        elif light((r - 1, t + h // 4, r, b - h // 4)): r -= 1
        elif light((l + w // 4, t, r - w // 4, t + 1)): t += 1
        elif light((l + w // 4, b - 1, r - w // 4, b)): b -= 1
        else: break
    img = img.crop((l, t, r, b))
    w, h = img.size
    border = img.getpixel((w // 2, max(2, h // 200)))
    for xy in ((0, 0), (w - 1, 0), (0, h - 1), (w - 1, h - 1)):
        if min(img.getpixel(xy)) > 200:
            ImageDraw.floodfill(img, xy, border, thresh=60)
    return img


def make_webp(cid):
    from PIL import Image, ImageOps
    WEB_DIR.mkdir(parents=True, exist_ok=True)
    img = clean_edges(Image.open(RAW_DIR / f"{cid}.png").convert("RGB"))
    img = ImageOps.fit(img, (600, 900), Image.LANCZOS, centering=(0.5, 0.5))
    img.save(WEB_DIR / f"{cid}.webp", "WEBP", quality=80, method=6)


def contact_sheet():
    from PIL import Image, ImageDraw
    cols, tw, th, pad, label = 13, 150, 225, 8, 16
    rows = -(-len(ALL_IDS) // cols)
    sheet = Image.new("RGB", (cols * (tw + pad) + pad, rows * (th + label + pad) + pad), (30, 28, 40))
    draw = ImageDraw.Draw(sheet)
    for i, cid in enumerate(ALL_IDS):
        x = pad + (i % cols) * (tw + pad)
        y = pad + (i // cols) * (th + label + pad)
        p = WEB_DIR / f"{cid}.webp"
        if p.exists():
            sheet.paste(Image.open(p).convert("RGB").resize((tw, th), Image.LANCZOS), (x, y))
        draw.text((x, y + th + 2), cid, fill=(230, 220, 200))
    out = RAW_DIR / "contact-sheet.jpg"
    sheet.save(out, "JPEG", quality=85)
    print(f"contact sheet: {out}")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("ids", nargs="*", help="cards to paint (default: all 18)")
    ap.add_argument("--force", action="store_true")
    ap.add_argument("--note", default="")
    ap.add_argument("--model", default="gemini-3-pro-image")
    ap.add_argument("--workers", type=int, default=4)
    ap.add_argument("--webp-only", action="store_true")
    ap.add_argument("--contact-sheet", action="store_true")
    ap.add_argument("--print-prompt", action="store_true")
    args = ap.parse_args()

    ids = args.ids or ORDER
    unknown = [i for i in ids if i not in SCENES]
    if unknown:
        sys.exit(f"unknown or non-painted ids: {unknown} (pip cards come from generate-pip-cards.py)")
    RAW_DIR.mkdir(parents=True, exist_ok=True)

    if args.print_prompt:
        for i in ids:
            print(f"--- {i}\n{build_prompt(i, args.note)}\n")
        return
    if args.webp_only:
        for i in ids:
            if (RAW_DIR / f"{i}.png").exists():
                make_webp(i)
        print("webp rebuilt")
        return
    if args.contact_sheet:
        contact_sheet()
        return

    key = os.environ.get("GEMINI_API_KEY", "")
    if not key:
        sys.exit("set GEMINI_API_KEY in the environment")
    todo = [i for i in ids if args.force or not (RAW_DIR / f"{i}.png").exists()]
    print(f"{len(todo)} to paint with {args.model}", flush=True)

    def work(cid):
        from io import BytesIO
        from PIL import Image
        raw = generate(cid, args.model, key, args.note)
        img = Image.open(BytesIO(raw))
        img.load()
        img.save(RAW_DIR / f"{cid}.png", "PNG")
        make_webp(cid)

    failed = []
    with concurrent.futures.ThreadPoolExecutor(max_workers=args.workers) as pool:
        futs = {pool.submit(work, i): i for i in todo}
        for f in concurrent.futures.as_completed(futs):
            cid = futs[f]
            try:
                f.result()
                print(f"done {cid}", flush=True)
            except Exception as e:
                failed.append(cid)
                print(f"FAILED {cid}: {e}", flush=True)
    if failed:
        print("failed:", " ".join(failed))
        sys.exit(1)


if __name__ == "__main__":
    main()
