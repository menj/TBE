#!/usr/bin/env python3
"""Put the pictures of data/pictures.json into the theme, from a folder that commons-image-dl filled.

Each entry names a Commons file ("file") and has a caption and alt text written for the site after looking at the
picture. commons-image-dl (https://github.com/menj/commons-image-dl) downloads the originals with a JSON file of
the licence, the author and the page beside each. For every entry with a download in the folder, this script
  1. refuses a licence that is not public domain, CC0, CC BY or CC BY-SA;
  2. saves a JPEG no more than 1200 pixels on its longer side, metadata dropped, as assets/img/pages/{id}.jpg;
  3. writes the size, the licence and the page into data/pictures.json. The author is written only when the entry
     has none, so a name corrected by hand stays.

Usage:  commons-image-dl --output FOLDER --count N --file "Name.jpg" [--file ...]
        python3 tools/build_pictures.py FOLDER
"""
import glob, json, os, re, sys

from PIL import Image

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import commons_api  # noqa: E402

ROOT = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), ".."))
LIST = os.path.join(ROOT, "data", "pictures.json")
LONGEST = 1200


def name(title):
    return re.sub(r"^File:", "", title).replace("_", " ").strip().lower()


def main():
    folder = sys.argv[1]
    found = {}
    for path in glob.glob(os.path.join(folder, "*.json")):
        with open(path, encoding="utf8") as f:
            data = json.load(f)
        if "title" in data:
            found[name(data["title"])] = (path, data)
    with open(LIST, encoding="utf8") as f:
        pictures = json.load(f)
    for key, entry in pictures.items():
        if name(entry["file"]) not in found:
            print("not downloaded: %s (%s)" % (key, entry["file"]))
            continue
        path, data = found[name(entry["file"])]
        if not commons_api.is_free(data["license"]):
            sys.exit("%s: the licence %r is not one the theme uses" % (key, data["license"]))
        image = next(p for p in glob.glob(glob.escape(path[:-5]) + ".*") if not p.endswith((".json", ".txt")))
        img = Image.open(image).convert("RGB")
        img.thumbnail((LONGEST, LONGEST), Image.LANCZOS)
        src = "assets/img/pages/%s.jpg" % key
        os.makedirs(os.path.join(ROOT, os.path.dirname(src)), exist_ok=True)
        img.save(os.path.join(ROOT, src), "JPEG", quality=80, optimize=True, progressive=True)
        entry.setdefault("author", " ".join(str(data.get("author") or "").split()))
        entry.update(src=src, width=img.width, height=img.height, license=data["license"], page=data["description_url"])
        print("%s: %dx%d, %s" % (key, img.width, img.height, data["license"]))
    with open(LIST, "w", encoding="utf8") as f:
        json.dump(pictures, f, ensure_ascii=False, indent=1)
        f.write("\n")


if __name__ == "__main__":
    main()
