import re, html, sys
SRC='web/stranky/op-v5/op-v5-zdroj.txt'
V4='web/stranky/obchodni-podminky-v4.html'
v4=open(V4,encoding='utf-8').read()
style=v4[v4.index('<style>'):v4.index('</style>')+8]
fi=v4.index('<div class="k4-formular">'); formular=v4[fi:v4.index('</div>',fi)+6]
lines=open(SRC,encoding='utf-8').read().splitlines()
FIRMA=[('Prodávající','4 KLUCI OD KOL s.r.o.'),('Sídlo a prodejna','U Vlečky 726/5c<br>617 00 Brno-Komárov'),('IČO','08576726'),('DIČ','CZ08576726'),('Zápis','obchodní rejstřík vedený Krajským soudem v Brně, oddíl C, vložka 114279'),('Telefon','604 998 800 (Po–Pá 9.00–17.00, So 9.00–13.00)'),('E-mail','info@4kluciodkol.cz, objednávky eshop@4kluciodkol.cz')]
def inl(s):
    s=html.escape(s,quote=False)
    s=re.sub(r'\*\*(.+?)\*\*',r'<strong>\1</strong>',s)
    s=re.sub(r'\[([^\]]+)\]\(([^)]+)\)',r'<a href="\2">\1</a>',s)
    return s
def inl_md(s): return s
heads=[]
out=[]; md=[]
i=0; inlist=False; intable=False; rows=[]
def close():
    global inlist,intable,rows
    if inlist: out.append('</ul>'); inlist=False; md.append('')
    if intable:
        h,*b=rows
        out.append('<table class="k4-tab"><thead><tr>'+''.join(f'<th>{inl(c)}</th>' for c in h)+'</tr></thead><tbody>'+''.join('<tr>'+''.join(f'<td>{inl(c)}</td>' for c in r)+'</tr>' for r in b)+'</tbody></table>')
        md.append('| '+' | '.join(h)+' |'); md.append('|'+'---|'*len(h))
        for r in b: md.append('| '+' | '.join(r)+' |')
        md.append(''); intable=False; rows=[]
for L in lines:
    if not L.strip(): continue
    if L.startswith('@platnost '):
        txt=L[10:]; out.append(f'<p class="k4-platnost">{inl(txt)}</p>'); md.append(txt); md.append(''); continue
    if L=='@firma':
        out.append('<div class="k4-firma"><dl>'+''.join(f'<dt>{a}:</dt><dd>{b}</dd>' for a,b in FIRMA)+'</dl></div>')
        out.append('@@NAV@@')
        md.append('\n'.join(f'**{a}:** {b.replace("<br>",", ")}  ' for a,b in FIRMA)); md.append(''); continue
    if L.startswith('# '):
        close(); m=re.match(r'# (\d+)\. (.+)',L); n,tit=m.groups(); heads.append((n,tit))
        out.append(f'<h2 id="cl-{n}"><span class="k4-n">{n}.</span> {inl(tit)}</h2>'); md.append(f'## {n}. {tit}'); md.append(''); continue
    if L.startswith('### '):
        close(); out.append(f'<h3>{inl(L[4:])}</h3>'); md.append(f'### {L[4:]}'); md.append(''); continue
    if L.startswith(':::akce '):
        close(); out.append(f'<div class="k4-akce" id="{L.split()[1]}">'); continue
    if L==':::formular':
        close(); out.append(formular)
        md.append('### Vzorový formulář pro odstoupení od smlouvy'); md.append('')
        md.append('(Stejný jako dosud: Oznámení o odstoupení od smlouvy – adresát, zboží, číslo objednávky, data, jméno, adresa, účet, podpis, datum.)'); md.append(''); continue
    if L==':::':
        close(); out.append('</div>'); continue
    if L.startswith('|'):
        if not intable: close(); intable=True
        rows.append([c.strip() for c in L.strip('|').split('|')]); continue
    if L.startswith('- '):
        if intable: close()
        if not inlist: out.append('<ul>'); inlist=True
        out.append(f'<li>{inl(L[2:])}</li>'); md.append(L); continue
    close(); out.append(f'<p>{inl(L)}</p>'); md.append(L); md.append('')
close()
nav='<nav class="k4-obsah" aria-label="Obsah"><div class="k4-obsah-in"><p class="k4-obsah-t">Obsah</p><ol>'+''.join(f'<li><a href="#cl-{n}">{html.escape(t)}</a></li>' for n,t in heads)+'</ol></div></nav>'
body='\n'.join(out).replace('@@NAV@@',nav)
doc='<!-- 4K OBCHODNI PODMINKY v5 (6. 12. 2026) – cele zneni po kontrole auditu COI; styly jen pro tuto stranku -->\n'+style+'\n<div class="k4-op">\n'+body+'\n</div>\n'
open('web/stranky/obchodni-podminky-v5.html','w',encoding='utf-8').write(doc)
open('web/stranky/op-v5/op-v5.md','w',encoding='utf-8').write('\n'.join(md).replace('\n\n\n','\n\n'))
print(len(doc), heads)
