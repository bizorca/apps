#!/usr/bin/env python3
"""Generate the Meridian tarot deck art (78 cards + back) with Gemini.

Usage:
  GEMINI_API_KEY=... python3 bin/generate-tarot-art.py            # every missing card
  GEMINI_API_KEY=... python3 bin/generate-tarot-art.py the-fool back
  GEMINI_API_KEY=... python3 bin/generate-tarot-art.py --force three-of-cups \
      --note "Make all three cups clearly visible."
  python3 bin/generate-tarot-art.py --webp-only     # rebuild public webp from raw PNGs
  python3 bin/generate-tarot-art.py --contact-sheet # rebuild art-src contact sheet

The key comes only from the GEMINI_API_KEY environment variable and is sent in
the x-goog-api-key header. Raw PNGs go to art-src/tarot/<slug>.png (outside
public/); web versions to public/img/tarot/<slug>.webp at 600x900. Existing raw
PNGs are skipped unless --force, so a run can be resumed. Every API call is
appended to art-src/tarot/generation-log.tsv.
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
RAW_DIR = APP / "art-src" / "tarot"
WEB_DIR = APP / "public" / "img" / "tarot"
LOG = RAW_DIR / "generation-log.tsv"
API = "https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent"

STYLE = (
    "An original tarot card illustration in a consistent house style: a rich gouache-and-ink "
    "painting with fine gold linework outlining forms, clothing folds and details. The image is a "
    "full-bleed vertical card with a slim, slightly art-nouveau decorative border: a terracotta "
    "band with fine gold flowing-vine linework and curved corner ornaments, framing the scene. The "
    "border runs all the way to the edges of the image with square corners: no white margin, no "
    "paper background, no rounded corners, no drop shadow outside it. Warm palette built "
    "around terracotta and burnt orange (#c26a25), deep indigo, cream, and muted gold, with soft "
    "warm light and a calm, dignified mood. Matte painted texture, flat-ish decorative shading, no "
    "photorealism, no 3D render look. Figures are well drawn with correct anatomy, natural hands "
    "with five fingers, and clear, serene, well-proportioned faces; people show a natural, unforced "
    "variety of skin tones and features. The whole scene fits inside the border, nothing cropped. "
    "ABSOLUTELY NO TEXT anywhere in the image: no card title, no name banner, no numbers, no roman "
    "numerals, no letters, no words, no captions, no signature, no inscriptions or glyph writing on "
    "pillars, scrolls, banners, books or the border. Leave any scroll, banner or book blank."
)

SUIT_OBJECTS = {
    "wands": "Wands are straight wooden staffs with a few small green leaf sprouts.",
    "cups": "Cups are golden chalices with a stem and foot.",
    "swords": "Swords are straight double-edged steel swords with gold cross-guard hilts.",
    "pentacles": "Pentacles are large golden coins, each engraved with a five-pointed star in a circle.",
}

COUNT_WORDS = {2: "two", 3: "three", 4: "four", 5: "five", 6: "six", 7: "seven",
               8: "eight", 9: "nine", 10: "ten"}

# Scene descriptions written from the traditional Rider-Waite-Smith imagery as
# described in A. E. Waite, The Pictorial Key to the Tarot (1910, public domain).
SCENES = {
    # ---------------- Major Arcana ----------------
    "the-fool": "A carefree young traveler in a bright patterned tunic and a feathered cap steps toward the edge of a high cliff, face lifted toward the sky, holding a single white rose in one hand and a staff over the shoulder with a small bundle tied to its end. A small white dog leaps playfully at the traveler's heels. A pale golden sun shines in a clear sky; snowy mountain peaks rise in the distance.",
    "the-magician": "A young magician in a white robe and red cloak stands behind a wooden table, right hand raising a white wand toward the sky, left hand pointing down to the earth. A horizontal figure-eight (infinity) loop floats above the head. On the table lie four objects: a golden cup, a sword, a wooden wand, and a golden pentacle coin. Red roses and white lilies grow in a garden around and above the figure.",
    "the-high-priestess": "A serene priestess in flowing blue robes and a white veil sits on a stone seat between two tall pillars, one black and one white, both plain and unmarked. She wears a horned crown holding a full moon disc, an equal-armed cross on her chest, a rolled blank scroll half hidden in her lap, and a crescent moon at her feet. Behind her hangs a veil embroidered with pomegranates and palm leaves, with a glimpse of still water beyond.",
    "the-empress": "A gracious, stately empress reclines on a cushioned throne in a lush garden, wearing a crown of twelve small stars and a flowing robe patterned with pomegranates, holding a golden scepter. A heart-shaped shield bearing a simple Venus symbol rests beside her. A field of ripe golden wheat grows in the foreground, and a green forest with a waterfall stands behind.",
    "the-emperor": "A stately bearded emperor sits on a massive stone throne carved with ram heads, wearing armor beneath a red robe and a golden crown. He holds an ankh-topped scepter in his right hand and a golden orb in his left. Behind him rise rugged, barren orange mountains with a narrow stream at their foot.",
    "the-hierophant": "A religious elder in red robes and a triple-tiered golden crown sits between two grey stone pillars, right hand raised in blessing with two fingers, left hand holding a tall staff topped with a triple cross. Two crossed keys lie at his feet. Two tonsured acolytes kneel before him, one robe decorated with red roses, the other with white lilies.",
    "the-lovers": "A man and a woman, modestly draped in simple cream cloth, stand apart in a sunlit garden facing each other. Above them a great winged angel with flaming hair emerges from clouds before a large radiant sun, arms outstretched in blessing. Behind the woman stands a fruit tree with a serpent coiled around its trunk; behind the man a tree bearing twelve small flames. A single mountain peak rises between them in the distance.",
    "the-chariot": "An armored charioteer with a crown of stars stands in a square stone chariot beneath a canopy of stars, holding a short wand, crescent moons on the shoulders. Two sphinxes, one black and one white, rest before the chariot facing outward. A walled city and a river lie in the background.",
    "strength": "A calm woman in a white robe with a garland of flowers in her hair and around her waist gently closes the jaws of a large golden lion with her bare hands; the lion is docile and tame. A horizontal figure-eight (infinity) loop floats above her head. Green meadow, a blue mountain in the distance, and a soft yellow sky.",
    "the-hermit": "An old bearded hermit in a long grey hooded cloak stands alone on a snowy mountain peak at dusk, holding up a lantern that contains a glowing six-pointed star, a tall wooden staff in his other hand, looking down with quiet compassion.",
    "wheel-of-fortune": "A great golden wheel turns in the sky among clouds, decorated only with simple alchemical symbols and spokes (no letters). A blue sphinx holding a sword sits on top of the wheel, a golden serpent descends along its left side, and a jackal-headed figure rises along its right side. In the four corners, winged creatures sit on clouds reading open blank books: an angel at top left, an eagle at top right, a lion at bottom right, and a bull at bottom left.",
    "justice": "A crowned figure in red robes sits frontally on a stone throne between two grey pillars, holding an upright double-edged sword in the right hand and balanced golden scales in the left. A purple veil hangs between the pillars behind; one white shoe peeks from beneath the robe.",
    "the-hanged-man": "A man hangs upside down by one foot from a living T-shaped wooden beam sprouting leaves, his other leg bent behind the knee to form a cross shape, hands behind his back. His face is calm and peaceful, surrounded by a golden halo. He wears a blue tunic and red tights. Soft neutral background.",
    "death": "A skeleton in black armor rides a white horse, carrying a black banner bearing a white five-petaled rose. Before the horse a crowned king lies fallen, a bishop in golden robes stands with hands joined in plea, a maiden kneels turning her face away, and a small child looks up. Behind, a river with a small boat and a sun rising between two distant towers.",
    "temperance": "A winged angel in a white robe with a small triangle inside a square on the chest stands with one foot in a pool and one foot on the bank, pouring water between two golden cups. Yellow irises grow beside the pool. A path leads from the water to distant mountains where a sunrise glows like a crown.",
    "the-devil": "A horned, goat-headed devil with bat wings squats on a black square pedestal, right hand raised, left hand holding a downturned torch, an inverted pentagram on his forehead. A man in a simple cream loincloth and a woman in a simple cream wrap dress that fully covers her chest and hips, each with small horns and a tail, stand loosely chained by the neck to the pedestal; the chains are loose enough to slip off. Dark indigo background. Dignified illustration, not gory.",
    "the-tower": "A tall grey stone tower on a rocky peak is struck by a bolt of lightning, its crown-shaped top blown off, flames bursting from its windows. Two figures fall headlong from the tower. Small golden flame-shaped drops fall through the dark indigo night sky.",
    "the-star": "A woman kneels at the edge of a pool under a twilight sky, one knee on land and one foot on the water, pouring water from two jugs, one into the pool and one onto the land where it runs in streams. She wears a simple, opaque pale shift, and her long hair flows down her back. Above her shines one large eight-pointed golden star. Scattered around it are exactly seven smaller eight-pointed white stars, arranged asymmetrically: four small stars on the left side and three small stars on the right side (eight stars in all). An ibis bird perches on a tree on a distant hill.",
    "the-moon": "A full moon with a serene face in profile sits within a crescent, shedding drops of golden dew. Below, a crayfish crawls out of a pool onto a winding path; a dog and a wolf on either side of the path howl up at the moon. Two stone towers stand on either side, and the path winds away to distant hills.",
    "the-sun": "A large radiant sun with a calm, kind face shines over a garden wall lined with tall sunflowers. A joyful young child in a white tunic and a flower crown rides a white horse bareback, arms spread wide, carrying a flowing red banner.",
    "judgement": "A great winged angel emerges from the clouds blowing a long golden trumpet, from which hangs a white banner with a red equal-armed cross. Below, figures rise from open coffins floating on water: a man, a woman, and a child, arms raised in wonder, wearing simple cream wraps. Snowy mountains in the background.",
    "the-world": "A dancing figure wrapped in a flowing violet sash holds a short wand in each hand, floating inside a large oval laurel wreath tied with red ribbons at top and bottom. In the four corners, heads emerge from clouds: an angel at top left, an eagle at top right, a lion at bottom right, and a bull at bottom left.",

    # ---------------- Wands ----------------
    "ace-of-wands": "A hand emerges from a cloud on the side of the card, firmly grasping a single sprouting wooden wand with green leaves, a few leaves drifting down. Below lies a green landscape with a river, trees, and a castle on a distant hill.",
    "two-of-wands": "A man in a red cap and robe stands on a castle battlement, holding a small globe in his right hand and one wand in his left; a second wand is fixed upright to the battlement beside him. He gazes out over the sea and a coastal landscape.",
    "three-of-wands": "A man seen from behind stands on a cliff top looking out over a golden sea where small ships sail. Three wands are planted upright in the ground around him, his hand resting on one of them.",
    "four-of-wands": "Four tall wands stand upright in the foreground, joined at the top by a garland of flowers and fruit hung between them like a canopy. Beyond them, two figures raise bouquets in celebration, and a castle with a bridge stands behind.",
    "five-of-wands": "Five young people stand in a loose circle in a lively mock skirmish, each person holding exactly one wand, the five wands crossing at different angles; nobody holds two wands and no loose wands lie anywhere. It is a playful contest, not a battle. Open field, clear sky.",
    "six-of-wands": "A rider wearing a laurel wreath sits on a white horse in green trappings, holding one wand topped with a small laurel wreath. In front of the horse, exactly five attendants walk in a single line, each holding one upright wand, their five wands rising above their heads, evenly spaced like fence posts. Six wands in all: the rider's one plus the attendants' five. No other staffs or poles. Victory parade mood.",
    "seven-of-wands": "A determined young man stands on a high ridge, holding one wand defensively with both hands against six wands rising toward him from below the ridge (their bearers unseen). He wears mismatched shoes. Green hills behind.",
    "eight-of-wands": "Eight wands fly through the clear open air in parallel, slanting diagonally downward, over an open landscape with a river and a green hill with a small house. No people.",
    "nine-of-wands": "A weary but watchful man with a bandaged head leans on one wand held in front of him, glancing over his shoulder. Behind him exactly eight more wands stand upright in a single evenly spaced row like a fence, well separated so each one can be counted (nine wands in all).",
    "ten-of-wands": "A clean-shaven young man walks bent forward under a heavy load, hugging ten wands gathered upright in his arms in front of him, their tops fanned out wide above his head like an open hand of cards so each of the ten wands is distinct and countable. He walks toward a small town and farmhouse in the distance. Fields under a clear sky.",
    "page-of-wands": "A young messenger in a feathered cap and a tunic decorated with small salamander shapes stands in a sunny desert with three distant pyramids, holding one tall sprouting wand with both hands and gazing at its tip with curiosity.",
    "knight-of-wands": "An armored knight on a rearing chestnut horse, wearing a plumed helmet and a yellow tunic patterned with salamanders, holds a sprouting wand aloft. Desert landscape with distant pyramids, full of energy and motion.",
    "queen-of-wands": "A confident queen sits on a throne carved with lions, holding one sprouting wand in her right hand and a sunflower in her left. A black cat sits at her feet. Sunflowers decorate the throne; open sky and desert behind.",
    "king-of-wands": "A king sits on a throne decorated with lions and salamanders, holding a sprouting wand, wearing a crown shaped like flames and a robe with salamander patterns. A small salamander rests at his feet. Open desert sky.",

    # ---------------- Cups ----------------
    "ace-of-cups": "A hand emerges from a cloud holding one great golden chalice overflowing with five streams of water that pour down into a pond covered with water lilies. A white dove descends head-down toward the cup carrying a small round wafer marked with an equal-armed cross. Golden drops of water float in the air.",
    "two-of-cups": "A young man and a young woman face each other, each holding one cup, pledging to one another. Above and between them floats a caduceus topped with a winged lion's head. A house on a green hill in the distance.",
    "three-of-cups": "Three women dance together in a garden, each raising one cup high in a joyful toast, their three cups meeting above their heads. Harvest fruits, grapes, and gourds lie at their feet.",
    "four-of-cups": "A young man sits cross-legged under a tree with arms folded, gazing in contemplation at three cups standing on the grass before him, while a hand emerging from a cloud offers him a fourth cup.",
    "five-of-cups": "A figure in a long black cloak stands with head bowed. In front of the figure, exactly three cups lie on their sides on the ground in a row, spilling dark liquid; behind the figure, exactly two cups stand upright side by side. Five cups in all. A river flows nearby, and a stone bridge leads to a distant castle.",
    "six-of-cups": "In an old village courtyard, a child offers a cup filled with white flowers to a smaller child. Six cups filled with white flowers appear in the scene: one in the child's hands, four standing in a row in front of the children, and one on a stone pedestal behind them.",
    "seven-of-cups": "A figure seen from behind, in silhouette, gazes up at seven cups floating on clouds in two rows. Each cup holds a vision: a face, a glowing veiled figure, a snake, a small castle, a pile of jewels, a laurel wreath, and a small dragon.",
    "eight-of-cups": "A cloaked figure with a walking staff walks away into rocky hills at dusk beneath a moon. In the foreground, eight cups are stacked neatly in two rows: exactly five cups on the bottom row and exactly three cups on the top row, with a visible gap in the top row.",
    "nine-of-cups": "A contented, well-fed man sits on a wooden bench with arms folded and a satisfied smile. Behind him nine cups are displayed in a curved row on a tall shelf draped with blue cloth.",
    "ten-of-cups": "A couple stands embracing, raising their free arms toward a rainbow arching across the sky, in which ten cups appear spaced evenly along the arc. Two children dance hand in hand beside them. A cozy house sits among green trees and a river.",
    "page-of-cups": "A young page in a tunic patterned with lotus flowers and a soft hat stands at the edge of the sea, holding one cup from which a small fish peeks out, regarding it with gentle amusement. Waves behind.",
    "knight-of-cups": "An armored knight with small wings on his helmet and heels rides a calm white horse at a walk, holding one cup out before him, approaching a river. Gentle hills and trees.",
    "queen-of-cups": "A queen sits on a throne at the edge of the sea, the throne decorated with small cherubs and shells, gazing deeply at one ornate lidded chalice with angel-shaped handles held in her hands. Colored pebbles at the water's edge.",
    "king-of-cups": "A king sits on a stone throne that floats upon a rough sea, holding one cup in his right hand and a short scepter in his left, wearing a fish-shaped amulet. A ship sails on one side and a dolphin leaps from the waves on the other.",

    # ---------------- Swords ----------------
    "ace-of-swords": "A hand emerges from a cloud holding one upright sword, its tip passing through a golden crown from which hang an olive branch and a palm frond. Six small golden flame-like drops float around it. Below are barren rocky mountains.",
    "two-of-swords": "A blindfolded woman in a white robe sits on a stone bench with her back to the sea, her arms crossed over her chest, each hand holding one long sword upright over her shoulders. A crescent moon in the sky and rocks in the calm water behind.",
    "three-of-swords": "A large red heart floats in a grey sky, pierced by three swords crossing through it. Dark rain clouds pour down slanting rain behind it.",
    "four-of-swords": "Inside a quiet church, the stone effigy of a knight lies in prayer on top of a tomb, hands together. Three swords hang on the wall above him, pointing down, and one sword lies horizontally along the side of the tomb. A stained glass window with a simple abstract pattern.",
    "five-of-swords": "A smug young man stands holding exactly three swords: two resting together on his left shoulder and one in his right hand pointing down. Exactly two more swords lie on the ground at his feet. Two defeated figures walk away toward the sea under a jagged, windswept cloudy sky.",
    "six-of-swords": "A ferryman poles a long, low boat across water toward a calm distant shore; a hooded woman and a child sit huddled near the back of the boat. Along the front half of the boat, exactly six swords stand upright side by side in one straight, evenly spaced row like a picket fence, none overlapping, their six hilts level in a line (count: one, two, three, four, five, six). The water is choppy on one side and smooth on the other.",
    "seven-of-swords": "A man tiptoes away from a colorful military camp of tents, carrying five swords bundled in his arms and looking back over his shoulder with a sly grin. Two swords remain stuck upright in the ground behind him.",
    "eight-of-swords": "A woman in a red robe, loosely bound with cloth and blindfolded, stands in shallow water on a marshy shore, surrounded by eight swords stuck upright in the ground around her like a fence. A castle on a cliff in the distance.",
    "nine-of-swords": "A figure sits up in bed at night with face buried in their hands in distress. Nine swords hang horizontally, stacked one above another, on the dark wall behind. The bed quilt is decorated with roses and small astrological symbols.",
    "ten-of-swords": "A figure lies face down on a flat shore, covered by a red cloth, with ten swords standing upright in their back; no blood, no gore, quiet and symbolic. Above, a black sky gives way to a bright golden dawn breaking over a calm sea and distant hills.",
    "page-of-swords": "A young person stands alert on rough windswept ground, holding one sword upright with both hands, looking over their shoulder. Windblown clouds and a flock of birds in the sky.",
    "knight-of-swords": "An armored knight charges forward on a galloping white horse, one sword raised high, rushing headlong into a strong wind. Storm clouds race and trees bend in the wind.",
    "queen-of-swords": "A queen sits in profile on a high throne carved with butterflies, holding one sword upright in her right hand, her left hand raised and extended in an open gesture. A crown of butterflies, clouds below, a single bird flying high above.",
    "king-of-swords": "A king sits frontally on a throne carved with butterflies and crescent moons, holding one sword upright and slightly tilted, stern but fair. Cloudy sky, a few cypress trees, and two birds.",

    # ---------------- Pentacles ----------------
    "ace-of-pentacles": "A hand emerges from a cloud holding one large golden pentacle. Below lies a garden full of white lilies, with an arch in a hedge of roses leading out toward distant mountains.",
    "two-of-pentacles": "A young man in a tall hat dances lightly while juggling exactly two pentacles, one held in each hand, the two linked by a single green ribbon looped in a figure-eight (infinity) shape. There is no third pentacle. Behind him two ships ride high rolling waves.",
    "three-of-pentacles": "Inside a cathedral, a young stonemason stands on a bench working on a carved stone arch, while a monk and a hooded architect holding blank plans consult with him. Three pentacles are carved into the stone arch above, arranged in a triangle.",
    "four-of-pentacles": "A crowned man sits on a stone seat clutching one pentacle tightly to his chest, a second pentacle balanced on top of his crown, and one pentacle under each foot. A city stands behind him.",
    "five-of-pentacles": "Two poor figures in ragged clothes trudge through falling snow past a glowing church window: one on crutches with a bandaged foot, the other wrapped in a shawl. The stained glass window shows five pentacles arranged in a pattern, three on top and two below.",
    "six-of-pentacles": "A merchant in a red robe holds balanced scales in one hand and drops coins into the open hand of a kneeling person; a second person kneels nearby waiting. Six pentacles float in the air above them in a neat arrangement.",
    "seven-of-pentacles": "A young farmer leans on a hoe, gazing thoughtfully at a leafy green vine bush that holds six pentacles among its leaves; a seventh pentacle lies on the ground at his feet.",
    "eight-of-pentacles": "A craftsman sits at a wooden bench carving a pentacle with a hammer and chisel. Beside him, a wooden display board holds exactly six finished pentacles arranged in a neat grid of two columns and three rows. One pentacle is on the bench being carved, and one more lies on the ground at his feet (eight pentacles in all). A town in the distance.",
    "nine-of-pentacles": "An elegant woman in a robe patterned with flowers stands in a lush vineyard heavy with grapes, a hooded falcon perched on her gloved hand. Exactly nine pentacles grow among the vines: a column of six on the left side and a column of three on the right side, all clearly separate. A manor house in the distance.",
    "ten-of-pentacles": "An old bearded patriarch in an ornate robe sits near a stone archway, stroking one of two white dogs at his side. Under the arch, a young couple talk and a small child clings to the woman. Ten pentacles float over the whole scene arranged in the Tree of Life pattern: one at the top, then a pair below it, then another pair, then one in the center, then a pair, then one, and one at the bottom.",
    "page-of-pentacles": "A young person in a green tunic and red cap stands in a flowering meadow, holding up one pentacle with both hands and gazing at it with fascination. A freshly plowed field and a grove of trees behind.",
    "knight-of-pentacles": "An armored knight sits still on a heavy black work horse standing motionless, holding one pentacle in his hand and looking at it steadily. Neatly plowed fields stretch behind him.",
    "queen-of-pentacles": "A queen sits on a throne carved with goats, fruit, and cherubs in a garden bower of roses, holding one pentacle in her lap and looking down at it tenderly. A small rabbit sits in the corner of the garden.",
    "king-of-pentacles": "A king in a robe patterned with grapevines sits on a throne decorated with bull heads, holding a scepter in one hand and one pentacle in the other. Grapes and vines surround him, and a castle stands behind.",

    # ---------------- Card back ----------------
    "back": "The back of a tarot card. A perfectly symmetrical design with both mirror symmetry and 180-degree rotational symmetry, so it looks identical when turned upside down. In the center, a radiant gold mandala combining a sun with many rays and an eight-pointed star, ringed by concentric circles of fine gold linework, small stars, and crescent moons, all on a deep indigo field. Smaller matching gold star ornaments sit symmetrically in all four corners. A broad terracotta (#c26a25) border with fine gold inner and outer rules frames the card. Flat, decorative, ornamental; no figures, no faces.",
}

RANKS = ["ace", "two", "three", "four", "five", "six", "seven", "eight", "nine", "ten",
         "page", "knight", "queen", "king"]
SUITS = ["wands", "cups", "swords", "pentacles"]
MAJORS = list(SCENES)[:22]
ORDER = MAJORS + [f"{r}-of-{s}" for s in SUITS for r in RANKS] + ["back"]
assert len(ORDER) == 79 and set(ORDER) == set(SCENES), "slug list mismatch"

_log_lock = threading.Lock()


def build_prompt(slug, note=""):
    scene = SCENES[slug]
    parts = [STYLE]
    if slug == "back":
        parts.append("CARD: " + scene)
    else:
        parts.append("SCENE: " + scene)
        if slug not in MAJORS:
            rank, suit = slug.split("-of-")
            parts.append(SUIT_OBJECTS[suit])
            n = RANKS.index(rank) + 1
            if 2 <= n <= 10:
                parts.append(
                    f"COUNT: The card must show exactly {COUNT_WORDS[n]} ({n}) {suit} in total, "
                    f"each one complete, clearly separated, and easy to count. No extra {suit} "
                    f"anywhere, including in the border."
                )
            elif n == 1:
                parts.append(f"Exactly one of the {suit[:-1]} is shown; no others anywhere.")
    if note:
        parts.append("IMPORTANT: " + note)
    parts.append("Reminder: no text, letters, or numbers anywhere on the card.")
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
    """The model sometimes paints the card on white paper (a white margin) or
    with rounded corners. Trim any near-white margin, then fill white corner
    areas with the border colour so every card is a clean full-bleed rectangle."""
    from PIL import Image, ImageChops, ImageDraw
    corner = img.getpixel((1, 1))
    if min(corner) <= 200:  # no light margin to trim
        corner = (255, 255, 255)
    paper = Image.new("RGB", img.size, corner)
    mask = ImageChops.difference(img, paper).convert("L").point(lambda v: 255 if v > 28 else 0)
    box = mask.getbbox()
    if box:
        w, h = img.size
        x0, y0, x1, y1 = box
        if x0 > 2 or y0 > 2 or x1 < w - 2 or y1 < h - 2:
            img = img.crop(box)
    # Peel off any light edge lines left over (paper texture, highlight rules).
    from PIL import ImageStat
    w, h = img.size
    l, t, r, b = 0, 0, w, h
    light = lambda box: min(ImageStat.Stat(img.crop(box)).median) > 185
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


def make_webp(slug):
    from PIL import Image, ImageOps
    WEB_DIR.mkdir(parents=True, exist_ok=True)
    img = clean_edges(Image.open(RAW_DIR / f"{slug}.png").convert("RGB"))
    img = ImageOps.fit(img, (600, 900), Image.LANCZOS, centering=(0.5, 0.5))
    img.save(WEB_DIR / f"{slug}.webp", "WEBP", quality=80, method=6)


def contact_sheet():
    from PIL import Image, ImageDraw
    cols, tw, th, pad, label = 10, 180, 270, 8, 16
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
            except Exception as e:  # keep going; report at the end
                failed.append(s)
                print(f"FAILED {s}: {e}", flush=True)
    if failed:
        print("failed:", " ".join(failed))
        sys.exit(1)


if __name__ == "__main__":
    main()
