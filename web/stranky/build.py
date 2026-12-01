import re, html, copy, sys
from bs4 import BeautifulSoup, Comment, NavigableString, Tag

src = open('/tmp/op_body3.html', encoding='utf-8').read()
src = re.sub(r'<!--.*?-->', '', src, flags=re.S)
soup = BeautifulSoup(src, 'html.parser')

def txt(el):
    return re.sub(r'\s+', ' ', el.get_text(' ')).replace('\xa0', ' ').strip()

def inner_clean(el):
    """inner HTML with only <a>, <strong> (bold spans) kept, normalized whitespace"""
    out = []
    for node in el.descendants:
        pass
    def walk(n):
        if isinstance(n, NavigableString):
            out.append(html.escape(str(n).replace('\xa0', ' '), quote=False)); return
        if not isinstance(n, Tag): return
        if n.name == 'br': out.append('<br>'); return
        if n.name == 'a':
            href = n.get('href', '')
            if href.startswith('http://www.4kluciodkol.cz'): href = 'https://www.4kluciodkol.cz/'
            out.append(f'<a href="{href}">'); [walk(c) for c in n.children]; out.append('</a>'); return
        if n.name == 'strong' or (n.name == 'span' and 'T7' in (n.get('class') or [])):
            out.append('<strong>'); [walk(c) for c in n.children]; out.append('</strong>'); return
        [walk(c) for c in n.children]
    [walk(c) for c in el.children]
    s = ''.join(out)
    s = re.sub(r'\s+', ' ', s).strip()
    s = re.sub(r'\s*<br>\s*', '<br>', s)
    s = s.replace('<strong> ', ' <strong>').replace(' </strong>', '</strong> ')
    s = re.sub(r'</strong>(?=[A-Za-zÁ-ž0-9])', '</strong> ', s)
    s = re.sub(r'\s+', ' ', s).strip()
    # typografické opravy (jen mezery, ne slova)
    s = s.replace('a p ř i vr á cen í čá sti objedn á vky', 'a při vrácení části objednávky')
    s = s.replace('DOBÍRKU .', 'DOBÍRKU.').replace('</a> ,', '</a>,').replace('</a>,', '</a>,')
    s = s.replace('<strong></strong>', '')
    s = re.sub(r'^(<br>)+', '', s)
    s = re.sub(r'(<br>){2,}', ' ', s)
    s = re.sub(r'(</strong>|</a>|[A-Za-zÁ-ž]) ([,.])', r'\1\2', s)
    return s

# linear list of blocks
blocks = []
for el in soup.find_all(['p', 'ul', 'h3', 'table'], recursive=True):
    if el.find_parent(['ul', 'table']) : continue
    if el.name == 'table':
        blocks.append(('table', el)); continue
    if el.name == 'ul':
        blocks.append(('ul', el)); continue
    t = txt(el)
    if not t: continue
    blocks.append((el.name, el))

O = []
toc = []
i = 0
def h2(num, title):
    aid = 'cl-' + num
    toc.append((num, title, aid))
    O.append(f'<h2 id="{aid}"><span class="k4-n">{num}.</span> {html.escape(title)}</h2>')

in_form = False; in_xmas = False
pending_addr = []
def flush_addr():
    global pending_addr
    if pending_addr:
        O.append('<p class="k4-adresa">' + '<br>'.join(pending_addr) + '</p>'); pending_addr = []

for kind, el in blocks:
    t = txt(el)
    if kind == 'table':
        cells = [txt(td) for td in el.find_all('td')]
        intro = cells[0]
        O.append(f'<p class="k4-platnost">{html.escape(intro)}</p>')
        O.append('<div class="k4-firma"><dl>'
                 '<dt>Provozovatel obchodu:</dt><dd>4 KLUCI OD KOL s.r.o.</dd>'
                 '<dt>Fakturační adresa:</dt><dd>4 KLUCI OD KOL s.r.o.<br>U Vlečky 726/5c<br>617 00 Brno</dd>'
                 '<dt>IČ:</dt><dd>08576726</dd><dt>DIČ:</dt><dd>CZ08576726</dd></dl></div>')
        O.append('@@TOC@@')
        continue
    if kind == 'h3' and el.get('id') == 'vanoce':
        flush_addr()
        if in_form: O.append('</div>'); in_form = False
        O.append('<div class="k4-akce" id="vanoce"><h3>' + html.escape(t) + '</h3>'); in_xmas = True; continue
    m = re.match(r'^(\d{1,2})\.\s+(.*)$', t)
    if kind == 'p' and m and (len(t) < 60 or t.startswith('3. Způsob dodání')):
        flush_addr()
        if in_form: O.append('</div>'); in_form = False
        if in_xmas: O.append('</div>'); in_xmas = False
        if t.startswith('3. Způsob dodání'):
            # nadpis a text jsou v jednom odstavci oddělené <br>
            parts = inner_clean(el).split('<br>')
            title = re.sub(r'<[^>]+>', '', parts[0]).strip()
            h2('3', re.sub(r'^3\.\s*', '', title))
            O.append('<p>' + '<br>'.join(parts[1:]) + '</p>')
        else:
            h2(m.group(1), m.group(2))
        continue
    if t in ('Doprava v ČR', 'Doprava na Slovensko', 'Vrácení peněz - alternativní způsoby placení'):
        flush_addr(); O.append(f'<h3>{html.escape(t)}</h3>'); continue
    if t.startswith('Způsob dopravy'):
        rows = [r for r in inner_clean(el).split('<br>')]
        tr = []
        for r in rows[1:]:
            mm = re.match(r'^(.*?)\s+(\d[\d ]* Kč|zdarma)$', r.strip())
            tr.append(f'<tr><td>{mm.group(1)}</td><td>{mm.group(2)}</td></tr>')
        O.append('<table class="k4-tab"><thead><tr><th>Způsob dopravy</th><th>Cena</th></tr></thead><tbody>' + ''.join(tr) + '</tbody></table>')
        continue
    if t.startswith('Platba:'):
        items = inner_clean(el).split('<br>')
        O.append('<h3>Platba</h3><ul>' + ''.join(f'<li>{x}</li>' for x in items[1:]) + '</ul>'); continue
    if kind == 'p' and 'P11' in (el.get('class') or []):
        pending_addr.append(inner_clean(el)); continue
    flush_addr()
    if t.startswith('Vzorový formulář'):
        O.append('<div class="k4-formular"><h3>' + html.escape(t) + '</h3>'); in_form = True; continue
    if kind == 'ul':
        lis = [inner_clean(li) for li in el.find_all('li')]
        O.append('<ul>' + ''.join(f'<li>{x}</li>' for x in lis) + '</ul>'); continue
    inner = inner_clean(el)
    if in_form and t.endswith(':') and len(t) < 110 and not t.startswith('Oznamuji'):
        O.append(f'<p class="k4-pole">{inner}<span class="k4-linka"></span></p>'); continue
    if in_form and t == 'Oznámení o odstoupení od smlouvy':
        O.append(f'<p><strong>{html.escape(t)}</strong></p>'); continue
    if t.startswith('Nepřijímáme zboží') or t.startswith('Kupující není oprávněn') or t.startswith('Žádáme zákazníky'):
        O.append(f'<p><strong>{re.sub(r"</?strong>","",inner)}</strong></p>'); continue
    O.append(f'<p>{inner}</p>')
flush_addr()
if in_form or in_xmas: O.append('</div>')

tochtml = '<nav class="k4-obsah" aria-label="Obsah"><div class="k4-obsah-in"><p class="k4-obsah-t">Obsah</p><ol>' + ''.join(
    f'<li><a href="#{a}">{html.escape(ti)}</a></li>' for n, ti, a in toc) + '</ol></div></nav>'
body = '\n'.join(O).replace('@@TOC@@', tochtml)

css = open('/home/claude/opnew/op.css', encoding='utf-8').read()
out = '<!-- 4K OBCHODNI PODMINKY v2 (1. 12. 2026) – cisty kod, text beze zmeny; styly jen pro tuto stranku -->\n<style>\n' + css + '\n</style>\n<div class="k4-op">\n' + body + '\n</div>\n'
open('/home/claude/opnew/obchodni-podminky-v2.html', 'w', encoding='utf-8').write(out)

# ---- kontrola textu ----
def words(h):
    h = re.sub(r'<style.*?</style>', '', h, flags=re.S)
    h = re.sub(r'<nav.*?</nav>', '', h, flags=re.S)
    t = BeautifulSoup(h, 'html.parser').get_text(' ')
    t = t.replace('\xa0', ' ')
    t = t.replace('a p ř i vr á cen í čá sti objedn á vky', 'a při vrácení části objednávky')
    return re.findall(r'[0-9A-Za-zÁ-ž]+', t)
old = words(src); new = words(out)
import difflib
d = [x for x in difflib.ndiff(old, new) if x[0] in '+-']
print('slov staré/nové:', len(old), len(new)); print('rozdíly:', d[:40])
print('kapitoly:', [(n,t) for n,t,a in toc])
