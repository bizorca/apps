#!/usr/bin/env python3
"""Generate the Meridian Lenormand deck art (36 cards + back) with Gemini.

Usage:
  GEMINI_API_KEY=... python3 bin/generate-lenormand-art.py            # every missing card
  GEMINI_API_KEY=... python3 bin/generate-lenormand-art.py 01-rider back
  GEMINI_API_KEY=... python3 bin/generate-lenormand-art.py --force 12-birds \
      --note "Exactly two birds."
  python3 bin/generate-lenormand-art.py --webp-only     # rebuild public webp from raw PNGs
  python3 bin/generate-lenormand-art.py --contact-sheet # rebuild art-src contact sheet

Same house style as the tarot and cardology decks (bin/generate-tarot-art.py),
with an indigo border so the two decks read as siblings, not copies. The key
comes only from the GEMINI_API_KEY environment variable and is sent in the
x-goog-api-key header. To get it without printing it:

  export GEMINI_API_KEY="$(ssh cloudways-bizorca "php -r 'echo (include \
\"/home/master/applications/qukjzcxeas/private_html/.env.php\")[\"AF_GEMINI_API_KEY\"];'")"

The art carries no text: the page overlays the playing-card inset (top left)
and the number and title (bottom strip) in HTML, so the prompt keeps those
areas plain. Raw PNGs go to art-src/lenormand/<slug>.png (gitignored); web
versions to public/img/lenormand/<slug>.webp at 600x900. Existing raw PNGs are
skipped unless --force. Every API call is logged to
art-src/lenormand/generation-log.tsv.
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
RAW_DIR = APP / "art-src" / "lenormand"
WEB_DIR = APP / "public" / "img" / "lenormand"
LOG = RAW_DIR / "generation-log.tsv"
API = "https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent"

STYLE = (
    "An original illustration for a Petit Lenormand fortune-telling card, in the vintage spirit of "
    "nineteenth-century German parlour cards but freshly painted in a consistent house style: a rich "
    "gouache-and-ink painting with fine gold linework outlining forms and details. Full-bleed vertical "
    "card with a slim, slightly art-nouveau decorative border: a deep indigo band with fine gold "
    "flowing-vine linework and small curved corner ornaments, framing a cream-and-parchment inner "
    "field. The border runs all the way to the edges of the image with square corners: no white "
    "margin, no paper background, no rounded corners, no drop shadow. Warm palette built around "
    "terracotta and burnt orange (#c26a25), deep indigo, cream, sage green, and muted gold, with "
    "soft warm light and a calm, storybook mood. Rich, fairly saturated colour with visible gouache brushwork and depth, like the companion tarot deck, not a pale line drawing. Matte painted texture, flat-ish decorative "
    "shading, no photorealism, no 3D render look. Any people are well drawn with correct anatomy, "
    "natural hands with five fingers, and clear, well-proportioned faces. The single central subject "
    "is large, clear, and instantly recognisable, like an emblem, with a simple supporting landscape "
    "or backdrop; nothing cropped."
)

RESERVED = (
    "COMPOSITION: the subject sits in the middle of the picture with calm open space around it. The "
    "upper-left part of the scene is open sky (or plain wall or mist) with nothing in it, and the "
    "lowest part of the scene is plain ground, grass, or water with nothing in it, because labels will "
    "be laid over those areas later. The scene is one continuous painting edge to edge inside the "
    "border: no inner frames, no panels, no boxes, no blank rectangles, no banners."
)

NO_TEXT = (
    "ABSOLUTELY NO TEXT anywhere in the image: no card title, no name banner, no numbers, no roman "
    "numerals, no letters, no words, no captions, no signature, no playing-card index, no suit "
    "symbols (no hearts, diamonds, clubs, or spades), no writing on books, letters, ribbons, or signs. "
    "Leave any book cover, letter, or ribbon blank."
)

# Scenes follow the traditional Petit Lenormand emblems (the images named in
# J. K. Hechtel's 1799 "Spiel der Hoffnung" and the nineteenth-century decks).
SCENES = {
    "01-rider": "A young rider in a terracotta coat gallops on a chestnut horse along a country road, cloak flying, body leaning forward with urgency, as if carrying news. Rolling hills behind.",
    "02-clover": "A single bright green four-leaf clover with a few ordinary three-leaf clovers around it, growing in a small patch of meadow grass, with a little ladybird on one leaf. Shown large and close, like a botanical emblem.",
    "03-ship": "A three-masted sailing ship with full cream sails crosses a deep blue sea toward a distant horizon at golden hour, a few gulls overhead.",
    "04-house": "A cosy half-timbered cottage with a red tiled roof, a warm glowing window, a smoking chimney, and a small fenced front garden with a gate.",
    "05-tree": "A single great broad oak tree in full green leaf, standing alone on a gentle grassy hill, its strong roots visible, a calm sky behind.",
    "06-clouds": "Heavy billowing clouds fill the sky over a low landscape: the clouds on one side are dark slate grey and stormy, the clouds on the other side are pale and lit by sunlight, with a few slanting rays.",
    "07-snake": "A long green-and-bronze serpent coiled in an S-curve on a mossy rock among ferns, head raised, tongue flicking, eyes watchful. Clearly a snake, whole body visible.",
    "08-coffin": "A plain dark wooden coffin with simple brass handles resting on stone flags in a quiet chapel crypt, a single white lily laid on its lid, soft light from a small window.",
    "09-bouquet": "A generous hand-tied bouquet of mixed garden flowers (roses, forget-me-nots, daisies, and tulips) wrapped with a plain cream ribbon, shown large in the centre.",
    "10-scythe": "A long wooden-handled scythe with a gleaming curved steel blade leaning against a sheaf of cut golden wheat in a harvest field, the blade prominent.",
    "11-whip": "A coiled leather horse whip with a turned wooden handle lying across a bundle of slender birch switches tied with cord, on a wooden bench in a barn.",
    "12-birds": "Exactly two small songbirds perched close together on a blossoming branch, beaks open as if chattering to each other. Only two birds anywhere in the picture.",
    "13-child": "A small child of about four in a simple smock stands in a flowering meadow holding a wooden toy horse, looking up with wide curious eyes.",
    "14-fox": "A sleek red fox with a white-tipped bushy tail standing alert at the edge of a dark forest, head turned slyly over its shoulder, amber eyes.",
    "15-bear": "A large powerful brown bear standing on all fours in a pine forest clearing, calm and imposing, looking toward the viewer.",
    "16-stars": "A clear night sky full of bright golden stars of different sizes, with one especially bright star and a faint sweep of the Milky Way over dark indigo hills.",
    "17-stork": "A white stork with black wing feathers and a long orange beak stands on one leg in a big twig nest on top of a chimney, another stork flying in the distance.",
    "18-dog": "A friendly loyal dog, a shaggy brown-and-white hound, sits upright and attentive with ears raised, looking at the viewer, a leather collar around its neck, in a garden.",
    "19-tower": "A tall round stone tower with a conical slate roof and narrow arched windows rises alone above a walled town, seen from below, strong and stately.",
    "20-garden": "A formal public garden or park with a round stone fountain in the centre, clipped hedges, flower beds, gravel paths, and an elegant pavilion in the distance, a few small strolling figures far away.",
    "21-mountain": "A single great craggy mountain with a snowy summit fills the centre, its steep grey rock face blocking the way, a small path ending at its foot.",
    "22-crossroads": "A country road divides into two paths that fork left and right through green fields, a wooden signpost with two BLANK arms at the fork, a lone tree beside it.",
    "23-mice": "Three grey field mice nibbling at a loaf of bread and spilled grain on a rustic wooden table, crumbs scattered, a cheese rind nearby.",
    "24-heart": "A large glossy red heart shape, like a carved and painted wooden or porcelain ornament, garlanded with small pink roses and green leaves, floating in the centre against a soft cream sky.",
    "25-ring": "A single plain gold wedding ring with one small bright gemstone, resting on a small velvet cushion, shown large and close, catching the light.",
    "26-book": "A thick closed leather-bound book with a plain tooled cover (no title, no letters) and brass clasps, lying on a table beside a candle.",
    "27-letter": "A folded cream letter sealed with a red wax seal (plain seal with no letters or monogram), with a white quill feather beside it on a writing desk. No writing visible anywhere.",
    "28-man": "A well-dressed gentleman in a nineteenth-century frock coat and waistcoat, standing in a three-quarter full-length portrait pose with a walking cane, kind confident face, against a simple garden backdrop.",
    "29-woman": "A graceful lady in an elegant nineteenth-century gown, standing in a three-quarter full-length portrait pose holding a folded fan, kind confident face, against a simple garden backdrop.",
    "30-lily": "Tall white Madonna lilies in full bloom with green stems and golden stamens, rising from a garden bed, shown large and close.",
    "31-sun": "A radiant golden sun with long straight and wavy rays (no face) shining over green fields and a ripening wheatfield, a bright warm sky.",
    "32-moon": "A large luminous full moon (no face) rising over a calm lake at night, its silver reflection on the water, a few soft clouds, dark indigo sky.",
    "33-key": "A single large ornate antique iron key with a decorative bow, shown large and diagonal across the centre, resting on a stone ledge before an arched wooden door.",
    "34-fish": "Two or three silver and golden fish swimming in clear blue-green water among reeds and pebbles, seen from the side, shown large.",
    "35-anchor": "A heavy iron ship's anchor with a coil of rope, standing upright on a sandy shore by calm water, a small harbour in the distance.",
    "36-cross": "A plain sturdy wooden cross standing alone on a small hill under a soft evening sky, simple and solemn, with grass and a few wildflowers at its foot.",
    "back": "The BACK of the card, not a picture: a symmetrical decorative pattern on deep indigo, with a central gold medallion holding a small four-leaf clover inside a ring of thirty-six tiny gold stars, fine gold vine linework, and a matching gold-and-terracotta border. Perfectly symmetrical top to bottom.",
}
ORDER = list(SCENES)
assert len(ORDER) == 37, "36 cards + back"

_log_lock = threading.Lock()


def build_prompt(slug, note=""):
    parts = [STYLE]
    if slug == "back":
        parts.append("CARD: " + SCENES[slug])
    else:
        parts.append("SCENE: " + SCENES[slug])
        parts.append(RESERVED)
    if note:
        parts.append("IMPORTANT: " + note)
    parts.append(NO_TEXT)
    return "\n\n".join(parts)


def log_call(slug, model, status, seconds):
    with _log_lock:
        new = not LOG.exists()
        with LOG.open("a") as fh:
            if new:
                fh.write("time\tslug\tmodel\tstatus\tseconds\n")
            fh.write(f"{datetime.now().isoformat(timespec='seconds')}\t{slug}\t{model}\t{status}\t{seconds:.1f}\n")


def generate(slug, model, key, note="", max_tries=5):
    body = {
        "contents": [{"parts": [{"text": build_prompt(slug, note)}]}],
        "generationConfig": {
            "responseModalities": ["IMAGE"],
            "imageConfig": {"aspectRatio": "2:3", "imageSize": "1K"},
        },
    }
    data = json.dumps(body).encode()
    for attempt in range(1, max_tries + 1):
        t0 = time.time()
        req = urllib.request.Request(
            API.format(model=model), data=data, method="POST",
            headers={"Content-Type": "application/json", "x-goog-api-key": key},
        )
        try:
            with urllib.request.urlopen(req, timeout=300) as resp:
                payload = json.load(resp)
        except urllib.error.HTTPError as e:
            log_call(slug, model, f"http{e.code}", time.time() - t0)
            detail = e.read()[:300].decode(errors="replace")
            if e.code in (429, 500, 502, 503, 504) and attempt < max_tries:
                wait = min(120, 2 ** attempt * 5) + random.uniform(0, 3)
                print(f"  {slug}: HTTP {e.code}, retry in {wait:.0f}s", flush=True)
                time.sleep(wait)
                continue
            raise RuntimeError(f"{slug}: HTTP {e.code}: {detail}")
        except (urllib.error.URLError, TimeoutError, ConnectionError) as e:
            log_call(slug, model, "neterr", time.time() - t0)
            if attempt < max_tries:
                wait = 2 ** attempt * 5
                print(f"  {slug}: {e}, retry in {wait}s", flush=True)
                time.sleep(wait)
                continue
            raise
        for cand in payload.get("candidates", []):
            for part in cand.get("content", {}).get("parts", []):
                inline = part.get("inlineData") or part.get("inline_data")
                if inline and inline.get("data"):
                    log_call(slug, model, "ok", time.time() - t0)
                    return base64.b64decode(inline["data"])
        reason = (payload.get("candidates") or [{}])[0].get("finishReason") or payload.get("promptFeedback")
        log_call(slug, model, f"noimage:{reason}", time.time() - t0)
        if attempt < max_tries:
            print(f"  {slug}: no image ({reason}), retrying", flush=True)
            time.sleep(3)
            continue
        raise RuntimeError(f"{slug}: no image returned ({reason})")


def to_png(raw_bytes, dest):
    from io import BytesIO
    from PIL import Image
    img = Image.open(BytesIO(raw_bytes))
    img.load()
    img.save(dest, "PNG")


def clean_edges(img):
    """Trim a white paper margin if the model painted one, and fill any white
    rounded corners with the border colour (same as the tarot generator)."""
    from PIL import Image, ImageChops, ImageDraw, ImageStat
    corner = img.getpixel((1, 1))
    if min(corner) <= 200:
        corner = (255, 255, 255)
    paper = Image.new("RGB", img.size, corner)
    mask = ImageChops.difference(img, paper).convert("L").point(lambda v: 255 if v > 28 else 0)
    box = mask.getbbox()
    if box:
        w, h = img.size
        x0, y0, x1, y1 = box
        if x0 > 2 or y0 > 2 or x1 < w - 2 or y1 < h - 2:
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


def make_webp(slug, quality=94):
    """600x900 webp at the highest quality that stays at or under 100 KB
    (most cards land at 80-100 KB)."""
    from io import BytesIO
    from PIL import Image, ImageOps
    WEB_DIR.mkdir(parents=True, exist_ok=True)
    img = clean_edges(Image.open(RAW_DIR / f"{slug}.png").convert("RGB"))
    img = ImageOps.fit(img, (600, 900), Image.LANCZOS, centering=(0.5, 0.5))
    q = quality
    while True:
        buf = BytesIO()
        img.save(buf, "WEBP", quality=q, method=6)
        if buf.tell() <= 100_000 or q <= 60:
            break
        q -= 2
    (WEB_DIR / f"{slug}.webp").write_bytes(buf.getvalue())


def contact_sheet():
    from PIL import Image, ImageDraw
    cols, tw, th, pad, label = 8, 180, 270, 8, 16
    rows = -(-len(ORDER) // cols)
    sheet = Image.new("RGB", (cols * (tw + pad) + pad, rows * (th + label + pad) + pad), (30, 28, 40))
    draw = ImageDraw.Draw(sheet)
    for i, slug in enumerate(ORDER):
        p = WEB_DIR / f"{slug}.webp"
        if not p.exists():
            p = RAW_DIR / f"{slug}.png"
        x = pad + (i % cols) * (tw + pad)
        y = pad + (i // cols) * (th + label + pad)
        if p.exists():
            im = Image.open(p).convert("RGB").resize((tw, th), Image.LANCZOS)
            sheet.paste(im, (x, y))
        draw.text((x, y + th + 2), slug, fill=(230, 220, 200))
    out = RAW_DIR / "contact-sheet.jpg"
    sheet.save(out, "JPEG", quality=85)
    print(f"contact sheet: {out}")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("slugs", nargs="*", help="cards to make (default: all)")
    ap.add_argument("--force", action="store_true", help="regenerate even if the PNG exists")
    ap.add_argument("--note", default="", help="extra instruction appended for this run")
    ap.add_argument("--model", default="gemini-3-pro-image")
    ap.add_argument("--workers", type=int, default=4)
    ap.add_argument("--webp-only", action="store_true")
    ap.add_argument("--contact-sheet", action="store_true")
    ap.add_argument("--print-prompt", action="store_true")
    args = ap.parse_args()

    slugs = args.slugs or ORDER
    unknown = [s for s in slugs if s not in SCENES]
    if unknown:
        sys.exit(f"unknown slugs: {unknown}")
    RAW_DIR.mkdir(parents=True, exist_ok=True)

    if args.print_prompt:
        for s in slugs:
            print(f"--- {s}\n{build_prompt(s, args.note)}\n")
        return
    if args.webp_only:
        for s in slugs:
            if (RAW_DIR / f"{s}.png").exists():
                make_webp(s)
        print("webp rebuilt")
        return
    if args.contact_sheet:
        contact_sheet()
        return

    key = os.environ.get("GEMINI_API_KEY", "")
    if not key:
        sys.exit("set GEMINI_API_KEY in the environment")

    todo = [s for s in slugs if args.force or not (RAW_DIR / f"{s}.png").exists()]
    print(f"{len(todo)} to generate with {args.model}", flush=True)

    def work(slug):
        raw = generate(slug, args.model, key, args.note)
        to_png(raw, RAW_DIR / f"{slug}.png")
        make_webp(slug)
        return slug

    failed = []
    with concurrent.futures.ThreadPoolExecutor(max_workers=args.workers) as pool:
        futs = {pool.submit(work, s): s for s in todo}
        for f in concurrent.futures.as_completed(futs):
            s = futs[f]
            try:
                f.result()
                print(f"done {s}", flush=True)
            except Exception as e:
                failed.append(s)
                print(f"FAILED {s}: {e}", flush=True)
    if failed:
        print("failed:", " ".join(failed))
        sys.exit(1)


if __name__ == "__main__":
    main()
