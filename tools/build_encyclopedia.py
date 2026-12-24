#!/usr/bin/env python3
"""Build the names of the encyclopedia (data/encyclopedia/) from STEPBible's list of proper names.

Source: STEPBible-Data (https://github.com/STEPBible/STEPBible-Data), CC BY 4.0, by STEPBible.org:
  TIPNR  Translators Individualised Proper Names with all References
The raw file is not stored in this repository: this script downloads it into tools/.cache/names/ (git-ignored)
when missing, and writes a compact, reformatted copy of its tagged facts: who or what a name is, its spellings,
the family links, the place on the map and the verses.

Left out: the file's prose articles, which it says are adapted from the output of an AI; its period of each person,
which follows the book a name stands in; the map positions,
too rough to use (Judea and Jerusalem share one); people with no name; every family link it marks as uncertain, or whose two
names never stand within three verses of one another; and every tribe that the family links do not bear out. The
corrections made by hand are in data/encyclopedia/corrections.json, each with its reason.

Writes:
  {letter}.json      entries by the first letter of the name: {slug: {"n" name, "k" kind, "a" other names,
                     "f" [[Strong's number, word], ...], "t" tribe, "r" {book: "4.14 4.27"},
                     "c" number of verses, and lists of slugs: "parents", "from" (an ancestor), "siblings",
                     "partners", "children"}}
  index.json         [slug, name, kind, number of verses, first verse, other names] for every entry, by name
  verses/{book}.json {"4.14": [slugs]}: the names in each verse
data/encyclopedia/descriptions.json is written by hand and read by the site, not by this script.

Usage:  python3 tools/build_encyclopedia.py [--file path/to/TIPNR.txt]
"""
import argparse, collections, json, os, re, unicodedata, urllib.parse, urllib.request

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
OUT = os.path.join(ROOT, "data", "encyclopedia")
CACHE = os.path.join(ROOT, "tools", ".cache", "names", "tipnr.txt")
URL = "https://raw.githubusercontent.com/STEPBible/STEPBible-Data/master/" + urllib.parse.quote(
    "Proper Nouns/TIPNR - Translators Individualised Proper Names with all References - STEPBible.org CC BY.txt")
CODES = ("Gen Exo Lev Num Deu Jos Jdg Rut 1Sa 2Sa 1Ki 2Ki 1Ch 2Ch Ezr Neh Est Job Psa Pro Ecc Sng Isa Jer Lam "
         "Ezk Dan Hos Jol Amo Oba Jon Mic Nam Hab Zep Hag Zec Mal Mat Mrk Luk Jhn Act Rom 1Co 2Co Gal Eph Php "
         "Col 1Th 2Th 1Ti 2Ti Tit Phm Heb Jas 1Pe 2Pe 1Jn 2Jn 3Jn Jud Rev").split()
KINDS = {"Male": "man", "Female": "woman", "Group": "group", "Place": "place", "Supernatural": "being", "Time": "time",
         "Musical": "music", "Star": "star", "Title": "title", "Language": "language", "Other": "other"}
NEAR = 3  # two names must stand within this many verses of one another for a family link to be kept
FESTIVALS = {"Preparation_Festival": "Day of Preparation"}
PLACES = {"Olives_Mount": "Mount of Olives", "Bether_Mountain": "Mountains of Bether", "King's_Valley": "King's Valley",
          "Travelers_Valley": "Valley of the Travelers", "Wildgoats_Rocks": "Wildgoats' Rocks", "Moab_Plains": "Plains of Moab",
          "Forest_Ephraim": "Forest of Ephraim", "Sinai_Wilderness": "Wilderness of Sinai"}
PEOPLE = ("Mary_Magdalene", "Queen_of_Sheba", "Sergius_Paulus")


def source():
    if not os.path.exists(CACHE):
        os.makedirs(os.path.dirname(CACHE), exist_ok=True)
        req = urllib.request.Request(URL, headers={"User-Agent": "thebible.exposed-importer/1.0"})
        with urllib.request.urlopen(req, timeout=120) as r, open(CACHE, "wb") as f:
            f.write(r.read())
    return CACHE


def slugify(text):
    text = unicodedata.normalize("NFKD", text).encode("ascii", "ignore").decode().lower().replace("'", "")
    return re.sub(r"[^a-z0-9]+", "-", text).strip("-")


def readable(name, kind):
    """'Achor_Valley' -> 'Valley of Achor'; None for a person whom the text does not name ('father_of_Eunice')."""
    if name.startswith("Unnamed") or ("_" in name and kind in ("man", "woman", "group") and name not in PEOPLE):
        return None
    if name in PLACES or name in FESTIVALS:
        return PLACES.get(name) or FESTIVALS[name]
    m = re.match(r"^(.+)_(Mount|Valley|Sea|Festival|Lower|Upper)$", name)
    if m and name not in ("Great_Sea", "Red_Sea", "Salt_Sea", "Adriatic_Sea"):
        first, last = m.groups()
        return {"Mount": "Mount " + first, "Valley": "Valley of " + first, "Sea": "Sea of " + first, "Festival": first,
                "Lower": "Lower " + first, "Upper": "Upper " + first}[last].replace("_", " ")
    return name.replace("_", " ")


def refs(text, verses):
    """'Exo.4.14; Exo.7.10a' -> [(book number, chapter, verse)], without the places only the Septuagint has."""
    out = set()
    for m in re.finditer(r"(LXX\s*)?\b([1-3A-Z][A-Za-z]{2})\.(\d+)\.(\d+)", text):
        if m.group(1) or m.group(2) not in CODES:
            continue
        b, c, v = CODES.index(m.group(2)), int(m.group(3)), max(1, int(m.group(4)))  # verse 0 is a psalm's heading
        if 1 <= c <= len(verses[b]) and v <= verses[b][c - 1]:
            out.add((b, c, v))
    return out


def first_id(entries, name):
    """The entry whose identifier in the source starts with this ('Mary@Mat.1.16')."""
    return next(i for i in entries if re.match(re.escape(name) + r"(?![\d])", i))


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--file")
    path = ap.parse_args().file or source()
    books = json.load(open(os.path.join(ROOT, "data", "books.json"), encoding="utf8"))
    verses = []
    for b in books:
        folder = os.path.join(ROOT, "data", "esv", b["slug"])
        verses.append([max(int(v["n"]) for v in json.load(open(os.path.join(folder, "%d.json" % c), encoding="utf8"))["verses"])
                       for c in range(1, b["chapters"] + 1)])
    corrections = json.load(open(os.path.join(OUT, "corrections.json"), encoding="utf8"))

    entries, lost = {}, 0
    for record in re.split(r"(?m)^\$=+ ?", open(path, encoding="utf-8-sig").read().replace("\r", ""))[1:]:
        lines = record.split("\n")
        head = [f.strip() for f in lines[1].split("\t")] + [""] * 9
        ident = head[0].split("=")[0]
        if "@" not in ident or head[8] not in KINDS:
            continue
        name = ident.split("@")[0]
        name = readable(name, KINDS[head[8]])
        if name is None or name == "LORD":  # the name of God is in the lexicon, with all its places
            continue
        e = {"n": name, "k": KINDS[head[8]], "a": [], "f": [], "at": set()}
        for line in lines[2:]:
            f = [x.strip() for x in line.split("\t")] + [""] * 6
            if not line.startswith("–") or re.match(r"– (Total|LXX|Mentioned|Form)", line):
                continue
            e["at"] |= refs(f[4] + "; " + f[5], verses)
            strong = None if "+" in f[2] else re.match(r"([GH]\d{4})[A-Za-z]*«[^=]*=(.*)", f[2])
            if strong and "(same" not in f[0]:
                form = [strong.group(1), unicodedata.normalize("NFC", strong.group(2).split(",")[0].strip())]
                if form not in e["f"]:
                    e["f"].append(form)
            if "+" in f[2]:
                continue
            for other in (f[1].split("|")[0] if "|" in f[1] else "", *re.split(r"[;/]", re.split(r" =[A-Z]", f[3])[0])):
                other = other.replace("_", " ").strip(' "')
                other = re.sub(r"^(.+) (Mount|Sea)$", lambda m: "Mount " + m[1] if m[2] == "Mount" else "Sea of " + m[1], other)
                if re.match(r"^[A-Z][\w' -]+$", other) and other != name and other not in e["a"] and "@" not in other:
                    e["a"].append(other)
        if not e["at"]:
            lost += 1
            continue
        if e["k"] in ("man", "woman"):
            def people(text):
                return [p.strip() for p in re.split(r"[,+]", text) if "@" in p and "(?)" not in p]
            for key, text in (("parents", head[2]), ("siblings", head[3]), ("partners", head[4]), ("children", head[5])):
                e[key] = [(p, "from" if re.search(r"\([ad]\)", p) and key == "parents" else key) for p in people(text)]
            tribe = re.match(r"^Tribe of (\w+)$", head[6])
            if tribe:
                e["t"] = tribe.group(1)
        entries[ident] = e

    # Hand corrections: "set" fields, "drop" books, "forms" to leave out. "add" is a list of whole entries.
    first = {}
    for ident, e in entries.items():
        first.setdefault((slugify(e["n"]), "%s.%d.%d" % ((CODES[min(e["at"])[0]],) + min(e["at"])[1:])), e)
    for c in corrections["names"]:
        e = first[tuple(c["name"])]
        e["at"] = {at for at in e["at"] if CODES[at[0]] not in c.get("drop", [])}
        e["f"] = [f for f in e["f"] if f[0] not in c.get("forms", [])]
        e["a"] = [a for a in e["a"] if a not in c.get("others", [])]
        e.update(c.get("set", {}))
    for i, c in enumerate(corrections["add"]):
        entries["added%d" % i] = {"n": c["n"], "k": c["k"], "a": [], "f": c["f"], "at": refs(c["refs"], verses)}

    def bare(p):
        return re.sub(r"\([^)]*\)", "", p).strip()

    def near(a, b):
        return any(x[0] == y[0] and x[1] == y[1] and abs(x[2] - y[2]) <= NEAR for x in a["at"] for y in b["at"])

    kept = cut = 0
    for ident, e in entries.items():
        # The source lists Eve as Adam's sister; Sarah is in fact called the daughter of Abraham's father (Genesis 20:12).
        wed = {bare(p) for p, f in e.get("partners", [])}
        e["siblings"] = [x for x in e.get("siblings", []) if bare(x[0]) not in wed or e["n"] in ("Abraham", "Sarah")]
        for key in ("parents", "siblings", "partners", "children"):
            links = [(bare(p), field) for p, field in e.get(key, []) if bare(p) in entries and bare(p) != ident]
            e[key] = [(p, field) for p, field in links if near(e, entries[p])]
            kept, cut = kept + len(e[key]), cut + len(links) - len(e[key])
    barred = {tuple(sorted((first_id(entries, a), first_id(entries, b)))) for a, b in corrections["unlink"]}
    for ident, e in entries.items():
        for key in ("parents", "siblings", "partners", "children"):
            e[key] = [(p, field) for p, field in e[key] if tuple(sorted((ident, p))) not in barred]
    for a, b in corrections["link"]:
        a, b = first_id(entries, a), first_id(entries, b)
        entries[a]["children"].append((b, "children"))
        entries[b]["parents"].append((a, "parents"))

    # A tribe is kept only where the fathers named in the data lead back to that son of Israel.
    heads = {ident: e["n"] for ident, e in entries.items() if any(p.startswith("Israel@") for p, f in e["parents"] if f == "parents")}

    def tribe(ident, seen=()):
        if ident in heads:
            return heads[ident]
        for p, field in entries[ident]["parents"]:
            if entries[p]["k"] == "man" and p not in seen:
                found = tribe(p, seen + (ident,))
                if found:
                    return found
        return None
    for ident, e in entries.items():
        if e.get("t") and tribe(ident) != e["t"]:
            del e["t"]

    shared = collections.Counter(slugify(e["n"]) for e in entries.values())
    slugs = {}
    for ident, e in sorted(entries.items(), key=lambda x: min(x[1]["at"])):
        slug = slugify(e["n"])
        if shared[slug] > 1:
            slug += "-%s-%d-%d" % ((books[min(e["at"])[0]]["slug"],) + min(e["at"])[1:])
        if slug in slugs.values() and slug + "-" + e["k"] not in slugs.values():
            slug += "-" + e["k"]
        base, n = slug, 2
        while slug in slugs.values():  # three men called Elnathan stand in Ezra 8:16
            slug, n = "%s-%d" % (base, n), n + 1
        slugs[ident] = slug

    shards, index, by_verse = collections.defaultdict(dict), [], collections.defaultdict(lambda: collections.defaultdict(list))
    for ident, e in entries.items():
        slug, at = slugs[ident], sorted(e.pop("at"))
        for key in ("parents", "siblings", "partners", "children"):
            for p, field in e.pop(key, []):
                into = e.setdefault("from" if field == "from" else key, [])
                if slugs[p] not in into:
                    into.append(slugs[p])
        r = collections.OrderedDict()
        for b, c, v in at:
            r.setdefault(books[b]["slug"], []).append("%d.%d" % (c, v))
            by_verse[books[b]["slug"]]["%d.%d" % (c, v)].append(slug)
        e["r"], e["c"] = {b: " ".join(v) for b, v in r.items()}, len(at)
        entry = {k: v for k, v in e.items() if v}
        shards[slug[0]][slug] = entry
        index.append([slug, e["n"], e["k"], len(at), "%s %d %d" % ((books[at[0][0]]["slug"],) + at[0][1:]), e["a"]])
    order = {b["slug"]: i for i, b in enumerate(books)}
    index.sort(key=lambda x: (x[1].lower(), order[x[4].split()[0]], [int(n) for n in x[4].split()[1:]]))

    os.makedirs(os.path.join(OUT, "verses"), exist_ok=True)

    def save(data, *p):
        with open(os.path.join(OUT, *p), "w", encoding="utf8") as f:
            json.dump(data, f, ensure_ascii=False, separators=(",", ":"))
    for letter, shard in shards.items():
        save(shard, letter + ".json")
    save(index, "index.json")
    for slug, v in by_verse.items():
        save(v, "verses", slug + ".json")
    print(kept, "family links kept,", cut, "left out")
    print(len(index), "names;", lost, "without a verse;", collections.Counter(x[2] for x in index))


if __name__ == "__main__":
    main()
