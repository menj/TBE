#!/usr/bin/env python3
"""Build the atlas (data/atlas/places.json and maps.json).

Sources, downloaded into tools/.cache/atlas/ (git-ignored) when missing:
  Bible Geocoding Data by OpenBible.info (https://github.com/openbibleinfo/Bible-Geocoding-Data), CC BY 4.0: where
  each place of the Bible may have been, and how far modern books agree on it.
  Natural Earth (https://www.naturalearthdata.com), public domain: coasts, lakes and rivers.

Only the best supported position of a place is drawn; the names of the others are kept. A place is joined to an entry
of the encyclopedia when they share a name and the most verses.

Writes:
  places.json  {id: {"n" name, "at" [longitude, latitude], "m" modern name, "c" agreement from 0 to 100, "t" type,
               "o" other sites proposed, "b" {book: verses}, "v" verses, "f" first verse, "e" encyclopedia entry}}
  maps.json    {map: {"box" [west, south, east, north], "w", "h", "land", "water", "rivers"}}: paths of an SVG

Usage: python3 tools/build_atlas.py [--cache DIR]      Needs shapely.
"""
import collections, json, math, os, re, sys, urllib.request
from shapely.geometry import shape, box, MultiPolygon, Polygon
from shapely.ops import unary_union

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
OUT = os.path.join(ROOT, "data", "atlas")
CACHE = sys.argv[sys.argv.index("--cache") + 1] if "--cache" in sys.argv else os.path.join(ROOT, "tools", ".cache", "atlas")
NE = "https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/"
FILES = {"ancient.jsonl": "https://raw.githubusercontent.com/openbibleinfo/Bible-Geocoding-Data/main/data/ancient.jsonl",
         "land10.json": NE + "ne_10m_land.geojson", "ne_10m_lakes.json": NE + "ne_10m_lakes.geojson",
         "ne_10m_rivers_lake_centerlines.json": NE + "ne_10m_rivers_lake_centerlines.geojson"}
MAPS = {"holy-land": (33.9, 30.7, 36.7, 33.75), "near-east": (25.0, 23.0, 56.0, 42.0), "mediterranean": (9.0, 29.0, 43.0, 45.5)}
OSIS = ("Gen Exod Lev Num Deut Josh Judg Ruth 1Sam 2Sam 1Kgs 2Kgs 1Chr 2Chr Ezra Neh Esth Job Ps Prov Eccl Song Isa Jer Lam "
        "Ezek Dan Hos Joel Amos Obad Jonah Mic Nah Hab Zeph Hag Zech Mal Matt Mark Luke John Acts Rom 1Cor 2Cor Gal Eph Phil "
        "Col 1Thess 2Thess 1Tim 2Tim Titus Phlm Heb Jas 1Pet 2Pet 1John 2John 3John Jude Rev").split()
# Rivers of the modern world that no book of the Bible has: left off the maps.
BOOKS = [b["slug"] for b in json.load(open(os.path.join(ROOT, "data", "books.json"), encoding="utf-8"))]
RIVERS = {"Jordan", "Nile", "Tigris", "Euphrates", "Al Furat", "Dicle", "Firat", "Fırat", "Orontes", "Khabur", "Karun", "Karkheh",
          "Shatt al Arab", "Damietta Branch", "Rosetta Branch", "Danube", "Tevere", "Tiber"}


def load(name):
    path = os.path.join(CACHE, name)
    if not os.path.exists(path):
        os.makedirs(CACHE, exist_ok=True)
        req = urllib.request.Request(FILES[name], headers={"User-Agent": "thebible.exposed-importer/1.0"})
        with urllib.request.urlopen(req, timeout=180) as r, open(path, "wb") as f:
            f.write(r.read())
    with open(path, encoding="utf-8") as f:
        return [json.loads(l) for l in f if l.strip()] if name.endswith("l") else json.load(f)


def plain(name):
    return re.sub(r"[^a-z]", "", re.sub(r"\s\d+$", "", name).lower())


def places(books):
    code = dict(zip(OSIS, books))
    enc = os.path.join(ROOT, "data", "encyclopedia")
    entries = {}
    for letter in "abcdefghijklmnopqrstuvwxyz":
        path = os.path.join(enc, letter + ".json")
        if os.path.exists(path):
            entries.update(json.load(open(path, encoding="utf-8")))
    byname = collections.defaultdict(list)
    for slug, e in entries.items():
        verses = {f"{b} {v}" for b, at in e["r"].items() for v in at.split()}
        for n in {plain(x) for x in [e["n"]] + e.get("a", [])}:
            byname[n].append((slug, e["k"], verses))
    out, taken = {}, {}
    for a in load("ancient.jsonl"):
        verses = []
        for v in a.get("verses", []):
            b, c, n = v["osis"].split(".")
            verses.append((books.index(code[b]), int(c), int(n)))
        verses = sorted(set(verses))
        best, others = None, []
        for i in sorted(a["identifications"], key=lambda i: -i["score"]["time_total"]):
            spots = [r for r in i["resolutions"] if r.get("lonlat")]
            name = re.sub(r"\s\d+$", "", re.sub(r"<[^>]+>", "", i["description"]).strip())
            if not spots or i["score"]["time_total"] <= 0:
                continue
            if name.startswith("another name for"):  # the source's own cross-reference, not a site's name
                name = ""
            if best is None:
                best = (spots[0], name, i["score"]["time_total"])
            elif name and name not in others and name != best[1]:
                others.append(name)
        if not best or not verses or re.match(r"(north|south|east|west)(-\d+)?$", a["url_slug"]):  # not the points of the compass
            continue
        spot, modern, score = best
        lon, lat = (round(float(x), 3) for x in spot["lonlat"].split(","))
        name = re.sub(r"\s\d+$", "", a["friendly_id"])
        mine = {f"{books[b]} {c}.{v}" for b, c, v in verses}
        names = {plain(name)} | {plain(n) for n in a["translation_name_counts"]}
        found = {}
        for n in names:
            for slug, kind, theirs in byname.get(n, []):
                if len(mine & theirs) and plain(name) in {plain(x) for x in [entries[slug]["n"]] + entries[slug].get("a", [])}:
                    found[slug] = (kind == "place", len(mine & theirs) / len(mine | theirs), len(mine & theirs))
        slug = max(found, key=lambda s: found[s]) if found else ""
        count = collections.Counter(books[b] for b, _, _ in verses)
        entry = {"n": name, "at": [lon, lat], "m": modern, "c": min(100, round(score / 10)), "t": spot["type"],
                 "b": dict(count), "v": len(verses), "f": "%s %d %d" % (books[verses[0][0]], verses[0][1], verses[0][2])}
        if others:
            entry["o"] = others[:4]
        if slug:
            entry["e"] = slug
        out[a["url_slug"]] = entry
    return merged(dict(sorted(out.items())))


def merged(found):
    """Join the entries that the source splits by verse though they have one name and one site."""
    out, seen = {}, {}
    for slug, e in found.items():
        first = seen.setdefault((e["n"], *e["at"]), slug)
        if first == slug:
            out[slug] = e
            continue
        one = out[first]
        for book, n in e["b"].items():
            one["b"][book] = one["b"].get(book, 0) + n
        one["b"] = dict(sorted(one["b"].items(), key=lambda x: BOOKS.index(x[0])))
        if BOOKS.index(e["f"].split()[0]) < BOOKS.index(one["f"].split()[0]):
            one["f"] = e["f"]
        if "e" not in one and "e" in e:
            one["e"] = e["e"]
        one["v"] += e["v"]
        one["c"] = max(one["c"], e["c"])
        one["m"] = one["m"] or e["m"]
        one.update({"o": sorted(set(one.get("o", []) + e.get("o", [])) - {one["m"]})[:4]} if one.get("o") or e.get("o") else {})
    return out


def drawing(bounds, land, lakes, rivers):
    w, s, e, n = bounds
    k = math.cos(math.radians((s + n) / 2))
    scale = 1000 / ((e - w) * k)
    width, height = 1000, round((n - s) * scale)
    clip = box(w, s, e, n)
    tol = 0.9 / scale
    xy = lambda p: "%g %g" % (round((p[0] - w) * k * scale, 1), round((n - p[1]) * scale, 1))

    def ring(points):
        return "M" + "L".join(xy(p) for p in points[:-1]) + "Z"

    def area(geometry, least):
        geometry = geometry.intersection(clip).simplify(tol)
        parts = [g for g in getattr(geometry, "geoms", [geometry]) if isinstance(g, Polygon) and not g.is_empty and g.area > least]
        return "".join(ring(list(g.exterior.coords)) + "".join(ring(list(i.coords)) for i in g.interiors) for g in parts)

    lines = ""
    for g in rivers:
        g = g.intersection(clip).simplify(tol)
        for part in getattr(g, "geoms", [g]):
            if part.geom_type == "LineString" and len(part.coords) > 1:
                lines += "M" + "L".join(xy(p) for p in part.coords)
    least = (4 / scale) ** 2
    return {"box": list(bounds), "w": width, "h": height, "land": area(land, least), "water": area(lakes, least), "rivers": lines}


def main():
    books = [b["slug"] for b in json.load(open(os.path.join(ROOT, "data", "books.json"), encoding="utf-8"))]
    os.makedirs(OUT, exist_ok=True)
    found = places(books)
    whole = box(5, 18, 60, 50)
    land = unary_union([shape(f["geometry"]).buffer(0).intersection(whole) for f in load("land10.json")["features"]])
    old = lambda f: not re.search(r"reservoir", f["properties"].get("featurecla") or "", re.I)
    lakes = unary_union([shape(f["geometry"]).buffer(0).intersection(whole) for f in load("ne_10m_lakes.json")["features"] if old(f)])
    named = [(f["properties"].get("name") or "", f["properties"].get("name_en") or "", shape(f["geometry"])) for f in load("ne_10m_rivers_lake_centerlines.json")["features"] if f["geometry"]]
    near = [(a, b, g) for a, b, g in named if g.intersects(whole)]
    rivers = [g for a, b, g in near if a in RIVERS or b in RIVERS]
    maps = {k: drawing(v, land, lakes, rivers) for k, v in MAPS.items()}
    for name, data in (("places", found), ("maps", maps)):
        with open(os.path.join(OUT, name + ".json"), "w", encoding="utf-8") as f:
            json.dump(data, f, ensure_ascii=False, separators=(",", ":"))
            f.write("\n")
    print(len(found), "places,", sum("e" in p for p in found.values()), "in the encyclopedia;", {k: (len(m["land"]), len(m["rivers"]), m["h"]) for k, m in maps.items()})
    print("rivers drawn:", sorted({a for a, b, g in near if a in RIVERS or b in RIVERS}))


if __name__ == "__main__":
    main()
