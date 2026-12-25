#!/usr/bin/env python3
"""Gather the family links of the encyclopedia into one file (data/family.json), for /genealogy/.

{id: {"n" name, "k" m, w or g (man, woman, people), "v" verses, "p" parents, "s" husband or wives, "b" brothers and
sisters, "c" children, in the order of the encyclopedia}}. An id is the entry's in data/encyclopedia/. A child who is a
place in the encyclopedia (such as Tekoa, 1 Chronicles 2:24) is left out, since the text may mean its town.

Usage: python3 tools/build_family.py
"""
import glob
import json
import os

DATA = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "data")
KINDS = {"man": "m", "woman": "w", "group": "g"}

entries = {}
for path in sorted(glob.glob(os.path.join(DATA, "encyclopedia", "?.json"))):
    with open(path, encoding="utf-8") as f:
        entries.update(json.load(f))
people = {s: e for s, e in entries.items() if e["k"] in KINDS}
parents = {s: [p for p in e.get("parents", []) if p in people] for s, e in people.items()}
for slug, e in people.items():
    for child in e.get("children", []):
        if child in people and slug not in parents[child]:
            parents[child].append(slug)
out = {}
children = {s: [c for c in e.get("children", []) if c in people] for s, e in people.items()}
for slug in people:
    for p in parents[slug]:
        if slug not in children[p]:
            children[p].append(slug)
for slug, e in sorted(people.items()):
    one = {"n": e["n"], "k": KINDS[e["k"]], "v": e["c"]}
    for key, names in (("p", parents[slug]), ("s", e.get("partners", [])), ("b", e.get("siblings", [])), ("c", children[slug])):
        names = [n for n in names if n in people]
        if names:
            one[key] = names
    if len(one) > 3:
        out[slug] = one
for one in out.values():
    for key in ("p", "s", "b", "c"):
        kept = [n for n in one.pop(key, []) if n in out]
        if kept:
            one[key] = kept
with open(os.path.join(DATA, "family.json"), "w", encoding="utf-8") as f:
    json.dump(out, f, ensure_ascii=False, separators=(",", ":"))
    f.write("\n")
print(len(out), "people,", sum(len(e.get("p", [])) for e in out.values()), "links to a parent")
