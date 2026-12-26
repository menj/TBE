#!/usr/bin/env python3
"""
Build assets/fonts/EBGaramond-{Regular,Italic,SemiBold,SemiBoldItalic}.woff2 (0.10.84) from the TTF files of
EB Garamond 1.003 (SIL Open Font License, assets/fonts/LICENSE-EB-GARAMOND.txt), as Google Fonts publishes them;
the npm package @expo-google-fonts/eb-garamond carries the same files.

    python3 -I tools/build_garamond.py <folder with the four TTF files, at any depth>

The files are cut to Latin (with the transliteration letters), punctuation, arrows, the half brackets and a few
ornaments, and every OpenType feature is kept: the theme uses the true small capitals and old-style figures. Greek
and Hebrew are left to the SBL fonts. Needs fontTools and brotli.
"""
import glob
import os
import sys

from fontTools import subset

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
FACES = {
    "Regular": "EBGaramond_400Regular.ttf",
    "Italic": "EBGaramond_400Regular_Italic.ttf",
    "SemiBold": "EBGaramond_600SemiBold.ttf",
    "SemiBoldItalic": "EBGaramond_600SemiBold_Italic.ttf",
}
UNICODES = ("U+0020-007E,U+00A0-024F,U+02B0-036F,U+1E00-1EFF,U+2000-209F,U+20A0-20BF,U+2100-218F,U+2190-21FF,"
            "U+2200-22FF,U+261C-261F,U+2766-2767,U+2E00-2E3B,U+FB00-FB04,U+FEFF,U+FFFD")


def main():
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    for name, source in FACES.items():
        found = glob.glob(os.path.join(sys.argv[1], "**", source), recursive=True)
        if len(found) != 1:
            sys.exit(f"{source}: {len(found)} files")
        out = os.path.join(ROOT, "assets/fonts", f"EBGaramond-{name}.woff2")
        subset.main([found[0], f"--unicodes={UNICODES}", "--layout-features=*", "--flavor=woff2", f"--output-file={out}"])
        print(name, os.path.getsize(out), "bytes")


main()
