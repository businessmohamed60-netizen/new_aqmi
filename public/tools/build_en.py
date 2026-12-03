#!/usr/bin/env python3
"""Génère Landing_EN.html depuis Landing.html (FR) avec assets/data/i18n-en.json.
Usage : python3 tools/build_toolbox.py && python3 tools/build_en.py
Toute chaîne FR sans traduction est listée à la fin (à ajouter au JSON)."""
import json, re, pathlib
ROOT = pathlib.Path(__file__).resolve().parent.parent
D = json.loads((ROOT/'assets/data/i18n-en.json').read_text(encoding='utf-8'))
s = (ROOT/'Landing.html').read_text(encoding='utf-8')
missing = []
def tr(t):
    t = t.replace('&#x27;', "'"); k = t.strip()
    if k in D: return t.replace(k, D[k])
    if re.search(r'[a-zà-ÿ]{3}', k) and '@' not in k and not re.fullmatch(r'[A-Za-z0-9 .+/&;%:|·\-–—×→\[\]()]+', k): missing.append(k)
    return t
# on ne touche pas aux <script>/<style>
parts = re.split(r'(<script.*?</script>|<style.*?</style>)', s, flags=re.S)
out = []
for p in parts:
    if p.startswith('<script') or p.startswith('<style'): out.append(p); continue
    p = re.sub(r'>([^<>]+)<', lambda m: '>'+tr(m.group(1))+'<', p)
    p = re.sub(r'(aria-label|placeholder|content|alt|title)="([^"]*)"', lambda m: f'{m.group(1)}="{tr(m.group(2)).strip()}"' if m.group(2).strip() in D else m.group(0), p)
    out.append(p)
s = ''.join(out)
s = s.replace('<html lang="fr">', '<html lang="en">', 1)
s = s.replace('<div class="lang"><b>FR</b><a href="Landing_EN.html">EN</a></div>', '<div class="lang"><a href="Landing.html">FR</a><b>EN</b></div>')
s = re.sub(r'<script>\s*\(function\(\)\{\s*if \(sessionStorage.*?</script>\n?', '', s, count=1, flags=re.S)  # pas de redirection auto sur la page EN
s = s.replace('<link rel="canonical" href="https://novaqys.com/">', '<link rel="canonical" href="https://novaqys.com/Landing_EN.html">')
(ROOT/'Landing_EN.html').write_text(s, encoding='utf-8')
print('Landing_EN.html écrit ; chaînes non traduites :', len(set(missing)))
for m in dict.fromkeys(missing): print(' -', m)
