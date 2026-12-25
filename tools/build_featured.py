#!/usr/bin/env python3
"""Cut the featured pictures of data/featured.json from the museums' photographs (0.10.76).

Run:  python3 tools/build_featured.py [id ...]        (needs Pillow and requests)

Each entry holds its caption, alt text, museum, licence and page, the path of the section whose tile shows it, and
how it is cut: "source" is the museum's file, "inset" the edge to trim in hundredths of the width, "focus" the point
the crop keeps, in hundredths, and "fit": true widens the background on every side in place of cropping. "at" is the height a wide banner
keeps in view, in hundredths. Written for each entry:
<id>.jpg at 1200 by 630, and <id>-800.webp and <id>-480.webp, in assets/img/featured/. Only works that their museum
gives under CC0 belong in the list. Look at each picture before a release: the caption and the alt text say what it shows.
"""
import io
import json
import pathlib
import sys
from concurrent.futures import ThreadPoolExecutor

import requests
from PIL import Image

ROOT = pathlib.Path(__file__).resolve().parent.parent
OUT = ROOT / "assets/img/featured"
SHAPE = 1200 / 630
Image.MAX_IMAGE_PIXELS = 300_000_000


def cut(im, entry):
    n = entry.get("inset", 0) * im.width // 100
    im = im.crop((n, n, im.width - n, im.height - n))
    w, h = im.size
    if entry.get("fit"):
        tall = round(h * 2.1)
        wide = round(tall * SHAPE)
        left, top = (wide - w) // 2, (tall - h) // 2
        out = Image.new("RGB", (wide, tall))
        out.paste(im.crop((2, 0, 6, h)).resize((left + 1, h)), (0, top))
        out.paste(im.crop((w - 6, 0, w - 2, h)).resize((wide - left - w + 1, h)), (left + w - 1, top))
        out.paste(im, (left, top))
        out.paste(out.crop((0, top + 2, wide, top + 6)).resize((wide, top + 1)), (0, 0))
        out.paste(out.crop((0, top + h - 6, wide, top + h - 2)).resize((wide, tall - top - h + 1)), (0, top + h - 1))
        return out
    x, y = (v / 100 for v in entry.get("focus", [50, 50]))
    if w / h > SHAPE:
        wide = round(h * SHAPE)
        x0 = round((w - wide) * x)
        return im.crop((x0, 0, x0 + wide, h))
    tall = round(w / SHAPE)
    y0 = min(max(round(h * y - tall / 2), 0), h - tall)
    return im.crop((0, y0, w, y0 + tall))


def build(item):
    key, entry = item
    answer = requests.get(requests.utils.requote_uri(entry["source"]), headers={"User-Agent": "source-check/1.0"}, timeout=90)
    answer.raise_for_status()
    im = Image.open(io.BytesIO(answer.content)).convert("RGB")
    im.thumbnail((3000, 3000), Image.LANCZOS)
    im = cut(im, entry)
    im.resize((1200, 630), Image.LANCZOS).save(OUT / f"{key}.jpg", quality=74, optimize=True, progressive=True)
    im.resize((800, 420), Image.LANCZOS).save(OUT / f"{key}-800.webp", quality=72, method=6)
    im.resize((480, 252), Image.LANCZOS).save(OUT / f"{key}-480.webp", quality=70, method=6)
    return f"{key}: cut from {im.width} pixels wide"


def main():
    listed = json.loads((ROOT / "data/featured.json").read_text(encoding="utf-8"))
    wanted = sys.argv[1:] or list(listed)
    OUT.mkdir(parents=True, exist_ok=True)
    with ThreadPoolExecutor(4) as pool:
        for line in pool.map(build, [(k, listed[k]) for k in wanted]):
            print(line)


if __name__ == "__main__":
    main()
