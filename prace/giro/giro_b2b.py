# Fotky helem Giro z B2B Progress Cycle -> galerie (JPG) a fotky do popisu (WebP)
import json, os, re, unicodedata
from PIL import Image, ImageStat
P = '/home/claude/eshop-4k/prace/giro/'
man = json.load(open('/home/claude/b2b/b2b_man.json'))
def slug(s):
    s = unicodedata.normalize('NFKD', s).encode('ascii', 'ignore').decode().lower()
    return re.sub(r'[^a-z0-9]+', '-', s).strip('-')
def fit43(bg):
    gray = bg.convert('L').point(lambda v: 255 if v < 244 else 0)
    x0, y0, x1, y1 = gray.getbbox() or (0, 0, bg.width, bg.height)
    w = x1 - x0; h = y1 - y0; cx = (x0 + x1) / 2; cy = (y0 + y1) / 2
    W = max(w * 1.10, h * 1.10 * 4 / 3); H = W * 3 / 4
    left = int(round(cx - W / 2)); top = int(round(cy - H / 2))
    canvas = Image.new('RGB', (int(W), int(H)), 'white'); canvas.paste(bg, (-left, -top))
    return canvas.resize((900, 675), Image.LANCZOS)
def sq(bg):   # orez na produkt (i se stinem), ctverec s okrajem, max 1500 px
    gray = bg.convert('L').point(lambda v: 255 if v < 244 else 0)
    x0, y0, x1, y1 = gray.getbbox() or (0, 0, bg.width, bg.height)
    S = int(max(x1 - x0, y1 - y0) * 1.12); cx = (x0 + x1) // 2; cy = (y0 + y1) // 2
    c = Image.new('RGB', (S, S), 'white'); c.paste(bg, (S // 2 - cx, S // 2 - cy))
    if S > 1500: c = c.resize((1500, 1500), Image.LANCZOS)
    return c
mapa = json.load(open(P + 'webp_mapa.json'))
gal = {}; vyrazeno = {}
for key, items in man.items():
    m, b = key.split('|'); s = slug(m + ' ' + b)
    prod = []
    for pid, fn in items:
        im = Image.open('/home/claude/b2b/' + fn).convert('RGB')
        if ImageStat.Stat(im.convert('L')).mean[0] < 150:      # infografika MIPS/Spherical
            vyrazeno.setdefault(key, []).append(fn); continue
        prod.append(im)
    # poradi: 3/4 zepredu, bok, druhy bok, zezadu
    if len(prod) >= 4: order = [prod[1], prod[0], prod[3], prod[2]] + prod[4:]
    else: order = [prod[1], prod[0]] + prod[2:]
    gl = []
    for i, im in enumerate(order):
        g = sq(im)
        name = f'g26pc-giro-{s}-{i+1}-g.jpg'; g.save(P + 'galerie_b2b/' + name, 'JPEG', quality=88); gl.append(name)
    gal[key] = gl
    views = [prod[1], prod[0], prod[2]] if len(prod) >= 3 else prod
    wl = []
    for i, im in enumerate(views):
        name = f'g26pc-p-giro-{s}-{i+1}.webp'; fit43(im).save(P + 'webp/' + name, 'WEBP', quality=82); wl.append(name)
    mapa[key] = {'popis': wl, 'galerie_oprava': []}
json.dump(mapa, open(P + 'webp_mapa.json', 'w'), ensure_ascii=False, indent=0)
json.dump(gal, open(P + 'fotky_manifest_b2b.json', 'w'), ensure_ascii=False, indent=0)
# shody: oznacit B2B klice jako nalezene
sh = json.load(open('/home/claude/giroweb/shody.json'))
for x in sh:
    k = f'{x[0]}|{x[1]}'
    if k in man and not x[2]:
        x[2] = [x[0], 'b2b', 'Progress Cycle B2B', [f'https://b2b.progresscycle.cz/pictureprovider.aspx?z=2000&picture_id={p}' for p, _ in man[k]]]
json.dump(sh, open('/home/claude/giroweb/shody.json', 'w'), ensure_ascii=False)
print('klicu', len(gal), 'galerie', sum(map(len, gal.values())), 'webp', sum(len(mapa[k]['popis']) for k in gal), 'infografik vyrazeno', sum(map(len, vyrazeno.values())))
print('bez hitu v shody:', [f'{a}|{b}' for a, b, h in sh if not h])
