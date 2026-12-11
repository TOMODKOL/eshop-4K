# -*- coding: utf-8 -*-
"""Popisy helem Giro (am4k) pro nové barvy a modely z feedu Progress Cycle.
Výstup: /home/claude/eshop-4k/prace/giro/popisy.json  {"model|barva": {...}}"""
import json, re, html

CDN = 'https://cdn.4kluciodkol.cz/data/user-content/Obr%C3%A1zky/Eshop/Giro/'
VZ = '/home/claude/popisy/vzory/'
E = html.escape

# ---------- společné bloky (styly 1:1 podle hotových popisů) ----------
START = '<div class="am4k" style="max-width: 1000px; margin: 0 auto; font-size: 16px; line-height: 1.65; color: #2b2b2b;"> <style>.am4k summary{list-style:none}.am4k summary::-webkit-details-marker{display:none}.am4k details[open] .am4k-plus{transform:rotate(45deg)}.am4k-plus{transition:transform .2s}</style>'
LBL = 'margin: 0 0 8px; font-size: 13px; font-weight: bold; letter-spacing: 2px; text-transform: uppercase; color: #6a6a66;'
H2 = "font-family: 'FKScreamer-Upright', Impact, sans-serif; font-weight: normal;"

def hero(line, title, intro):
    return (f' <div style="max-width: 760px; margin: 24px auto 36px; text-align: center;"> <p style="{LBL}">{E(line)}</p> '
            f'<h2 style="margin: 0 0 16px; {H2} font-size: 56px; line-height: 1; color: #0b0b0b;">{E(title)}</h2> '
            f'<p style="margin: 0; font-size: 19px; line-height: 1.6;">{E(intro)}</p> </div>')

def tiles(items):
    out = []
    for lab, val, sen in items:
        out.append(f'<div style="flex: 1 1 210px; min-width: 0; box-sizing: border-box; background: #f4f4f2; border-radius: 4px; padding: 20px;">'
                   f'<span style="display: block; font-size: 13px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #6a6a66;">{E(lab)}</span>'
                   f'<strong style="display: block; margin: 6px 0 8px; {H2} font-size: 34px; line-height: 1; color: #0b0b0b;">{E(val)}</strong>'
                   f'<span style="display: block; font-size: 14px; line-height: 1.5;">{E(sen)}</span></div>')
    return ' <div style="display: flex; flex-wrap: wrap; gap: 12px; margin: 28px 0 0;">' + ''.join(out) + '</div>'

def views(files, altbase):
    out = []
    for i, f in enumerate(files):
        out.append(f'<div style="flex: 1 1 0; min-width: 0; max-width: 320px;"><img src="{CDN}{f}" alt="{E(altbase)} – pohled {i+1}" width="900" height="675" loading="lazy" style="display: block; width: 100%; height: auto; border-radius: 4px; aspect-ratio: 4 / 3; object-fit: contain; background: #ffffff;"></div>')
    return '<div style="display: flex; justify-content: center; gap: 24px; margin: 32px 0 8px;">' + ''.join(out) + '</div>'

def video_fixture(title):
    t = open(VZ + 'fixture2mips.html').read()
    i = t.find('<div style="width: 100%; margin: 32px 0 8px;"><video')
    j = t.find('</script></div>', i) + len('</script></div>')
    blok = t[i:j]
    return re.sub(r'title="[^"]*"', f'title="{E(title)} – video výrobce"', blok)

def ideal(text):
    return f' <div style="padding: 40px 0; border-top: 1px solid #e6e6e3;"> <p style="{LBL}">Ideální pro</p><p style="margin: 0; font-size: 18px; max-width: 760px;">{E(text)}</p> </div>'

def para(text):
    return f' <div style="padding: 40px 0; border-top: 1px solid #e6e6e3;"> <p style="margin: 0; max-width: 760px;">{E(text)}</p> </div>'

def akce(nadpis, text, alt):
    imgs = ''.join(f'<div style="flex: 1 1 calc(50% - 6px); min-width: 0;"><img src="{CDN}{f}" alt="{E(alt)} – v akci" width="900" height="900" loading="lazy" style="display: block; width: 100%; height: auto; border-radius: 4px; aspect-ratio: 1 / 1; object-fit: cover;"></div>' for f in ['giro-fixture-a1.webp', 'giro-fixture-a2.webp'])
    return (f' <div style="padding: 40px 0; border-top: 1px solid #e6e6e3;"> <p style="{LBL}">V akci</p><h2 style="margin: 0 0 14px; {H2} font-size: 38px; line-height: 1.05; color: #0b0b0b; text-align: left;">{E(nadpis)}</h2>'
            f'<p style="margin: 0 0 20px; max-width: 760px;">{E(text)}</p><div style="display: flex; flex-wrap: wrap; gap: 12px;">{imgs}</div> </div>')

def tech(cards):
    c = ''.join(f'<div style="flex: 1 1 260px; min-width: 0; max-width: 320px; box-sizing: border-box;"><strong style="display: block; margin: 0 0 4px; {H2} font-size: 22px; line-height: 1.1; color: #0b0b0b;">{E(a)}</strong><span style="display: block; font-size: 14px; line-height: 1.5;">{E(b)}</span></div>' for a, b in cards)
    return (f' <div style="padding: 40px 0; border-top: 1px solid #e6e6e3;"> <p style="{LBL}">Technologie</p><h2 style="margin: 0 0 14px; {H2} font-size: 38px; line-height: 1.05; color: #0b0b0b; text-align: left;">CO V NÍ NAJDETE</h2>'
            f'<div style="margin: 0 0 0;"><div style="display: flex; flex-wrap: wrap; gap: 28px 20px;">{c}</div></div> </div>')

def summary(label, title, sub):
    return (f'<summary style="display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 24px 0; cursor: pointer; list-style: none;"><span style="min-width: 0;">'
            f'<span style="display: block; font-size: 13px; font-weight: bold; letter-spacing: 2px; text-transform: uppercase; color: #6a6a66;">{E(label)}</span>'
            f'<span style="display: block; margin: 4px 0 0; {H2} font-size: 38px; line-height: 1.05; color: #0b0b0b;">{E(title)}</span>'
            f'<span style="display: block; margin: 6px 0 0; font-size: 15px; color: #6a6a66;">{E(sub)}</span></span>'
            f'<span class="am4k-plus" style="flex: 0 0 auto; display: inline-block; width: 40px; height: 40px; line-height: 38px; text-align: center; border-radius: 50%; background: #ffc524; color: #0b0b0b; font-size: 28px; font-weight: bold;">+</span></summary>')

def params(rows):
    li = ''.join(f'<li style="display: flex; flex-wrap: wrap; gap: 4px 16px; padding: 10px 0; border-top: 1px solid #e6e6e3;"><strong style="flex: 0 0 170px; color: #0b0b0b;">{E(a)}</strong><span style="flex: 1 1 240px; min-width: 0;">{E(b)}</span></li>' for a, b in rows)
    return ('<details style="border-top: 1px solid #e6e6e3;">' + summary('Parametry', 'HMOTNOST A CERTIFIKACE', ', '.join(a for a, _ in rows)) +
            f'<div style="padding: 0 0 40px;"><ul style="margin: 0; padding: 0; list-style: none; border-bottom: 1px solid #e6e6e3;">{li}</ul></div></details>')

ZNACKA = ('<details style="border-top: 1px solid #e6e6e3;">' + summary('Značka', 'O ZNAČCE GIRO', 'Kalifornská značka helem od roku 1985') +
          '<div style="padding: 0 0 40px;"> <p style="margin: 0; max-width: 760px;">Giro založil Jim Gentes v roce 1985 v Kalifornii. Jeho první helma byla tak lehká a dobře větraná, že ji brzy nosili profesionálové na Tour de France. Giro od té doby patří mezi průkopníky bezpečnosti helem – jako jeden z prvních dal do helem systém MIPS a vyvinul vlastní technologii Spherical. V helmách Giro jezdí profitýmy na silnici i závodníci v terénu.</p></div></details>')

def radi(detska=False):
    t = ('Helmu dítěti na prodejně v Brně vyzkoušíme a pomůžeme vybrat velikost i nastavení, aby dobře seděla. A když objednáte z e-shopu a velikost nesedne, do 14 dnů ji vyměníme.' if detska else
         'Helmu si na prodejně v Brně vyzkoušíte a pomůžeme vám vybrat velikost i nastavení, aby dobře seděla. A když objednáte z e-shopu a velikost nesedne, do 14 dnů ji vyměníme.')
    return (' <div style="background: #ffc524; color: #0b0b0b; border-radius: 4px; padding: 32px; margin: 16px 0 24px; display: flex; flex-wrap: wrap; gap: 20px 40px; align-items: center;"><div style="flex: 2 1 360px; min-width: 0;">'
            f"<h2 style=\"margin: 0 0 10px; {H2} font-size: 40px; line-height: 1; color: #0b0b0b; text-align: left;\">4 KLUCI → <span style=\"font-family: 'FKScreamer-Slanted', 'FKScreamer-Upright', Impact, sans-serif; color: #ffc524; -webkit-text-stroke: 1.2px #0b0b0b;\">RADÍ</span></h2>"
            '<p style="margin: 0 0 6px; font-size: 18px; font-weight: bold; color: #0b0b0b;">Od nás neodejdete se špatnou velikostí.</p>'
            f'<p style="margin: 0; font-size: 16px; color: #0b0b0b;">{t}</p></div><div style="flex: 1 1 240px; min-width: 0; background: #0b0b0b; color: #ffffff; border-radius: 4px; padding: 20px 22px; font-size: 15px; line-height: 1.6;"><strong style="font-size: 20px; color: #ffc524;">604 998 800</strong><br>U Vlečky 726/5c, Brno-Komárov<br>Po–Pá 9.00–17.00 · So 9.00–13.00</div></div> </div>')

def sestav(cfg, barva_veta, files, altbase):
    h = START + hero(cfg['line'], cfg['title'], cfg['intro'] + ' ' + barva_veta) + tiles(cfg['tiles'])
    if cfg.get('video'):
        h += ' ' + video_fixture(cfg['video'])
    h += views(files, altbase) + ideal(cfg['ideal'])
    if cfg.get('akce'):
        h += akce(cfg['akce'][0], cfg['akce'][1], cfg['akce_alt'])
    if cfg.get('para'):
        h += para(cfg['para'])
    h += tech(cfg['tech']) + ' <div style="margin: 40px 0 0;"> ' + params(cfg['params']) + ZNACKA + '</div>' + radi(cfg.get('detska', False))
    return h

# ---------- technologie ----------
MIPS_INT = ('Integrovaný MIPS®', 'MIPS je spojený přímo se seřizovacím systémem. Chrání při šikmém nárazu a nic navíc vás netlačí na hlavě.')
MIPS_EC = ('MIPS® Evolve Core', 'Vrstva MIPS Evolve Core snižuje rotační síly při šikmém nárazu a je spojená se seřizovacím systémem.')
INMOLD = ('In-Mold konstrukce', 'Skořepina z polykarbonátu je natrvalo spojená s pěnou, která tlumí náraz. Helma je díky tomu lehčí a lépe větraná.')
HARDBODY = ('In-Mold Hardbody', 'Odolná polykarbonátová skořepina je natrvalo spojená s pěnou a sahá až na spodní hranu helmy. Helma tak vydrží víc oděrů bez zbytečné hmotnosti.')
RLSPORT = ('Roc Loc® Sport', 'Jednoduché kolečko s rozsahem 7 cm, ovládání jednou rukou. Vejde se i culík.')
RLSPORT_M = ('Roc Loc® Sport MIPS', 'Jednoduché kolečko s rozsahem 7 cm, ovládání jednou rukou. Vejde se i culík.')
REFLEX = ('Reflexní prvky', 'Odrazky vzadu vás ve světle aut zviditelní za šera i v noci.')
UNIV = ('Univerzální velikost', 'Jedna velikost pro většinu hlav – stačí ji dotáhnout kolečkem. Nemusíte zkoušet víc velikostí.')
KANALY = ('Hluboké vnitřní kanály', 'Kanály ve vnitřní pěně vedou vzduch po celé hlavě a chladí i při pomalém stoupání.')
KSILT_SNIM = ('Snímatelný kšilt', 'Chrání oči před sluncem, sundáte ho bez nářadí.')
KSILT = ('Kšilt', 'Pevný kšilt chrání oči před sluncem a větvemi.')
SPHERICAL = ('Spherical Technology', 'Dvě vrstvy pěny fungují jako kloub: při šikmém nárazu se vnější vrstva pootočí kolem vnitřní a odvede část rotační energie od hlavy. Technologie vznikla ve spolupráci s MIPS®.')
FIDLOCK = ('Přezka Fidlock®', 'Magnetická přezka se zapíná i rozepíná jednou rukou. Magnety ji samy navedou a pojistka drží pevně.')
IONIC = ('Polstrování IONIC+®', 'Vycpávky s příměsí stříbra trvale brání zápachu, helma zůstane svěží.')
NTA = ('Certifikace NTA 8776', 'Helma splňuje i přísnější normu pro rychlá elektrokola, která se testuje při vyšší rychlosti nárazu.')
RLJR = ('Roc Loc® Jr.', 'Jednoduché kolečko tvarované pro dětskou hlavu. Velký pogumovaný knoflík snadno dotáhnete, i když dítě sedí v sedačce nebo ve vozíku.')
SNAP = ('Rychlé sundání lícnic', 'Při úrazu jdou lícnice vytáhnout, aniž by se pohnulo hlavou a krkem.')

MAT_REG = 'CE EN 1078'
MATERIAL_REG = '55,8 % EPS, 16 % polykarbonát, 13,8 % PP, 6,8 % polyester, 3 % nylon, 2 % skelné vlákno, 1 % POM, 1 % PU'
MATERIAL_FIX = '50 % EPS, 26 % PP, 15 % polykarbonát, 3 % nylon, 3 % POM, 3 % PU'

VEL_UA = ('Velikost', 'Univerzální', '54–61 cm.')
VEL_UA_XL = ('Velikost', 'Univerzální', '54–61 cm, XL 58–65 cm.')
VEL_UW = ('Velikost', 'Univerzální W', '50–57 cm.')
VEL_UY = ('Velikost', 'Univerzální Youth', '50–57 cm.')
VEL_UC = ('Velikost', 'Univerzální Child', '47–54 cm.')

# ---------- konfigurace modelů ----------
FIX_PARA = 'Fixture II má nový tvar a lepší větrání než první generace. Rychleschnoucí vycpávky, jednoduché seřízení Roc Loc Sport a reflexní prvky vzadu – a cena zůstala u země.'
C = {}
C['Fixture II'] = dict(line='Giro Fixture II · MTB helma', title='FIXTURE II – NEJPRODÁVANĚJŠÍ HELMA SVĚTA',
    intro='Druhá generace nejprodávanější helmy Giro: MTB vzhled, pevný kšilt, rychleschnoucí vycpávky a jedna univerzální velikost. Za skvělou cenu.',
    tiles=[VEL_UA, ('Kšilt', 'Pevný', 'Proti slunci a větvím.'), ('Seřízení', 'Roc Loc® Sport', 'Rozsah 7 cm.')],
    video='Giro Fixture II', ideal='Na lesní cesty, trailové výlety, cyklostezky i vyjížďky s dětmi.',
    akce=('V TERÉNU', FIX_PARA + ' Chcete navíc ochranu při šikmém nárazu? Vyberte si Fixture MIPS II.'), akce_alt='Giro Fixture II',
    tech=[INMOLD, RLSPORT, REFLEX, UNIV, KSILT], params=[('Velikost', 'univerzální 54–61 cm'), ('Certifikace', MAT_REG), ('Materiál', MATERIAL_FIX)])
C['Fixture II XL'] = dict(C['Fixture II'], tiles=[VEL_UA_XL, ('Kšilt', 'Pevný', 'Proti slunci a větvím.'), ('Seřízení', 'Roc Loc® Sport', 'Rozsah 7 cm.')],
    params=[('Velikost', 'univerzální 54–61 cm, XL 58–65 cm'), ('Certifikace', MAT_REG), ('Materiál', MATERIAL_FIX)])
C['Fixture II MIPS XL'] = None  # patří k existujícímu masteru (přidat ručně)
C['Fixture II MIPS W'] = dict(line='Giro Fixture MIPS II W · dámská MTB helma', title='FIXTURE MIPS II W – PRO MENŠÍ HLAVU',
    intro='Dámská verze nejprodávanější helmy Giro v univerzální velikosti 50–57 cm: MTB vzhled, pevný kšilt, rychleschnoucí vycpávky a integrovaný MIPS.',
    tiles=[('Hmotnost', '325 g', 'Univerzální dámská velikost.'), VEL_UW, ('Ochrana', 'MIPS®', 'Integrovaný v seřízení.')],
    video='Giro Fixture MIPS II', ideal='Na lesní cesty, trailové výlety, cyklostezky i vyjížďky s dětmi.',
    akce=('V TERÉNU', FIX_PARA.replace('Fixture II má', 'Fixture MIPS II má') + ' Dámská verze má menší skořepinu pro obvod hlavy 50–57 cm.'), akce_alt='Giro Fixture MIPS II',
    tech=[MIPS_INT, INMOLD, RLSPORT, REFLEX, UNIV, KSILT], params=[('Hmotnost', '325 g (univerzální dámská velikost)'), ('Velikost', 'univerzální W 50–57 cm'), ('Certifikace', MAT_REG), ('Materiál', MATERIAL_FIX)])
C['Fixture II W'] = dict(line='Giro Fixture II W · dámská MTB helma', title='FIXTURE II W – PRO MENŠÍ HLAVU',
    intro='Dámská verze nejprodávanější helmy Giro v univerzální velikosti 50–57 cm: MTB vzhled, pevný kšilt a rychleschnoucí vycpávky. Za skvělou cenu.',
    tiles=[VEL_UW, ('Kšilt', 'Pevný', 'Proti slunci a větvím.'), ('Seřízení', 'Roc Loc® Sport', 'Rozsah 7 cm.')],
    video='Giro Fixture II', ideal='Na lesní cesty, trailové výlety, cyklostezky i vyjížďky s dětmi.',
    akce=('V TERÉNU', FIX_PARA + ' Dámská verze má menší skořepinu pro obvod hlavy 50–57 cm.'), akce_alt='Giro Fixture II',
    tech=[INMOLD, RLSPORT, REFLEX, UNIV, KSILT], params=[('Velikost', 'univerzální W 50–57 cm'), ('Certifikace', MAT_REG), ('Materiál', MATERIAL_FIX)])
C['Fixture II MIPS Youth'] = dict(line='Giro Fixture MIPS II Youth · dětská MTB helma', title='FIXTURE MIPS II YOUTH – JAKO PRO DOSPĚLÉ',
    intro='Stejná helma, jakou nosí dospělí, v univerzální dětské velikosti 50–57 cm. MTB vzhled, pevný kšilt, integrovaný MIPS a seřízení, které zvládne i dítě.',
    tiles=[VEL_UY, ('Kšilt', 'Pevný', 'Proti slunci a větvím.'), ('Ochrana', 'MIPS®', 'Integrovaný v seřízení.')],
    ideal='Pro větší děti a juniory – na lesní cesty, pumptrack, cyklostezky i výlety s rodinou.',
    para='Fixture MIPS II Youth má všechno, co velká Fixture: In-Mold konstrukci, rychleschnoucí vycpávky, reflexní prvky vzadu a seřízení Roc Loc Sport, které se ovládá jednou rukou. MIPS navíc chrání při šikmém nárazu.',
    tech=[MIPS_INT, INMOLD, RLSPORT, REFLEX, UNIV, KSILT], params=[('Velikost', 'univerzální Youth 50–57 cm'), ('Certifikace', MAT_REG), ('Materiál', MATERIAL_FIX)], detska=True)
C['Fixture II Youth'] = dict(line='Giro Fixture II Youth · dětská MTB helma', title='FIXTURE II YOUTH – JAKO PRO DOSPĚLÉ',
    intro='Stejná helma, jakou nosí dospělí, v univerzální dětské velikosti 50–57 cm. MTB vzhled, pevný kšilt a seřízení, které zvládne i dítě.',
    tiles=[VEL_UY, ('Kšilt', 'Pevný', 'Proti slunci a větvím.'), ('Seřízení', 'Roc Loc® Sport', 'Rozsah 7 cm.')],
    ideal='Pro větší děti a juniory – na lesní cesty, pumptrack, cyklostezky i výlety s rodinou.',
    para='Fixture II Youth má všechno, co velká Fixture: In-Mold konstrukci, rychleschnoucí vycpávky, reflexní prvky vzadu a seřízení Roc Loc Sport, které se ovládá jednou rukou.',
    tech=[INMOLD, RLSPORT, REFLEX, UNIV, KSILT], params=[('Velikost', 'univerzální Youth 50–57 cm'), ('Certifikace', MAT_REG), ('Materiál', MATERIAL_FIX)], detska=True)
C['Isode II'] = dict(line='Giro Isode II · silniční sportovní helma', title='ISODE II – STYL PROFÍKŮ, JEDNODUCHÉ SEŘÍZENÍ',
    intro='Lehká a vzdušná helma s tvarem odvozeným od profesionálních silničních helem Giro. Jedna univerzální velikost a seřízení s rozsahem 7 cm.',
    tiles=[VEL_UA, ('Konstrukce', 'In-Mold', 'Lehká a vzdušná.'), ('Seřízení', 'Roc Loc® Sport', 'Rozsah 7 cm.')],
    ideal='Na vyjížďky na silnici, kole po městě i první kroky v silniční cyklistice.',
    para='Isode II přináší styl a větrání nejvyšších silničních helem Giro do lehké sportovní helmy. Má kompaktní tvar a seřizovací systém s rozsahem 7 cm, který zvládne každý. Chcete navíc ochranu při šikmém nárazu? Vyberte si Isode MIPS II.',
    tech=[INMOLD, RLSPORT, KANALY, UNIV], params=[('Velikost', 'univerzální 54–61 cm'), ('Certifikace', MAT_REG), ('Materiál', MATERIAL_REG)])
REG_PARA = 'Register II přináší styl a větrání nejvyšších silničních helem Giro do lehké rekreační helmy. Má snímatelný kšilt a seřizovací systém, který zvládne každý.'
C['Register II'] = dict(line='Giro Register II · rekreační helma', title='REGISTER II – NA KAŽDÝ DEN',
    intro='Lehká helma ve stylu silničních modelů Giro se snímatelným kšiltem a jednoduchým seřízením. Jedna univerzální velikost.',
    tiles=[VEL_UA, ('Kšilt', 'Snímatelný', 'Proti slunci.'), ('Seřízení', 'Roc Loc® Sport', 'Rozsah 7 cm.')],
    ideal='Na výlety, cyklostezky, cestu do práce i lehčí terén.',
    para=REG_PARA + ' Chcete navíc ochranu při šikmém nárazu? Vyberte si Register MIPS II.',
    tech=[HARDBODY, RLSPORT, KANALY, UNIV, KSILT_SNIM], params=[('Velikost', 'univerzální 54–61 cm'), ('Certifikace', MAT_REG), ('Materiál', MATERIAL_REG)])
C['Register II XL'] = dict(C['Register II'], tiles=[VEL_UA_XL, ('Kšilt', 'Snímatelný', 'Proti slunci.'), ('Seřízení', 'Roc Loc® Sport', 'Rozsah 7 cm.')],
    params=[('Velikost', 'univerzální 54–61 cm, XL 58–65 cm'), ('Certifikace', MAT_REG), ('Materiál', MATERIAL_REG)])
C['Register II W'] = dict(line='Giro Register II W · dámská rekreační helma', title='REGISTER II W – NA KAŽDÝ DEN',
    intro='Dámská verze oblíbené rekreační helmy Giro v univerzální velikosti 50–57 cm. Snímatelný kšilt a jednoduché seřízení.',
    tiles=[VEL_UW, ('Kšilt', 'Snímatelný', 'Proti slunci.'), ('Seřízení', 'Roc Loc® Sport', 'Rozsah 7 cm.')],
    ideal='Na výlety, cyklostezky, cestu do práce i lehčí terén.',
    para=REG_PARA.replace('Register II přináší', 'Register II W přináší') + ' Dámská verze má menší skořepinu pro obvod hlavy 50–57 cm.',
    tech=[HARDBODY, RLSPORT, KANALY, UNIV, KSILT_SNIM], params=[('Velikost', 'univerzální W 50–57 cm'), ('Certifikace', MAT_REG), ('Materiál', MATERIAL_REG)])
C['Register II MIPS Youth'] = dict(line='Giro Register MIPS II Youth · dětská helma', title='REGISTER MIPS II YOUTH – NA KAŽDÝ VÝLET',
    intro='Oblíbená rekreační helma Giro v univerzální dětské velikosti 50–57 cm. Snímatelný kšilt, 19 větracích otvorů a ochrana MIPS Evolve Core.',
    tiles=[VEL_UY, ('Kšilt', 'Snímatelný', 'Proti slunci.'), ('Ochrana', 'MIPS®', 'Evolve Core.')],
    ideal='Pro větší děti a juniory – na cyklostezky, výlety s rodinou i cestu do školy.',
    para='Register MIPS II Youth přináší styl a větrání silničních helem Giro do lehké helmy pro mladší jezdce. Kšilt chrání před sluncem, seřízení Roc Loc Sport MIPS se ovládá jednou rukou a MIPS Evolve Core chrání při šikmém nárazu.',
    tech=[MIPS_EC, HARDBODY, RLSPORT_M, KANALY, UNIV, KSILT_SNIM], params=[('Velikost', 'univerzální Youth 50–57 cm'), ('Certifikace', MAT_REG), ('Materiál', MATERIAL_REG)], detska=True)
C['Register II Youth'] = dict(line='Giro Register II Youth · dětská helma', title='REGISTER II YOUTH – NA KAŽDÝ VÝLET',
    intro='Oblíbená rekreační helma Giro v univerzální dětské velikosti 50–57 cm. Snímatelný kšilt a jednoduché seřízení.',
    tiles=[VEL_UY, ('Kšilt', 'Snímatelný', 'Proti slunci.'), ('Seřízení', 'Roc Loc® Sport', 'Rozsah 7 cm.')],
    ideal='Pro větší děti a juniory – na cyklostezky, výlety s rodinou i cestu do školy.',
    para='Register II Youth přináší styl a větrání silničních helem Giro do lehké helmy pro mladší jezdce. Kšilt chrání před sluncem a seřízení Roc Loc Sport se ovládá jednou rukou.',
    tech=[HARDBODY, RLSPORT, KANALY, UNIV, KSILT_SNIM], params=[('Velikost', 'univerzální Youth 50–57 cm'), ('Certifikace', MAT_REG), ('Materiál', MATERIAL_REG)], detska=True)
C['Aerohead MIPS II'] = dict(line='Giro Aerohead MIPS II · časovkářská helma', title='AEROHEAD MIPS II – NEJRYCHLEJŠÍ AEROHEAD',
    intro='Nejaerodynamičtější časovkářská helma Giro. Navržená pomocí CFD a VR a odladěná ve větrném tunelu s týmem Visma | Lease a Bike a dvojnásobným vítězem Tour de France Jonasem Vingegaardem.',
    tiles=[('Ochrana', 'MIPS®', 'Air Node.'), ('Štít', '2 v balení', 'Čirý a Vivid Smoke.'), ('Velikosti', 'S, M, L', 'Systém Super Fit.')],
    ideal='Na časovky, triatlon a závody na časovkářském kole.',
    para='Velký štít drží na magnetech a sedí dál od obličeje, takže vzduch proudí přes čelo i pod seřízení Roc Loc 5 Air. V balení jsou dva štíty – čirý a Vivid Smoke – a polstrované pouzdro na přenášení. Ochranu při šikmém nárazu zajišťuje lehký a větraný systém MIPS Air Node.',
    tech=[('MIPS® Air Node', 'Tenká kluzná vrstva je na vycpávkách a s pěnou je spojená suchými zipy. Při šikmém nárazu se uvolní, vycpávka se posune a na hlavu působí menší rotační síla.'),
          ('Magnetický štít', 'Velký štít se přichytí magnety a sedí dál od obličeje, takže vzduch proudí přes čelo.'),
          ('Roc Loc® 5 Air', 'Jemné nastavení obvodu i výšky. Systém drží helmu kousek nad hlavou, aby pod ní proudil vzduch.'),
          ('Velikosti Super Fit', 'Skořepina se vyrábí ve více velikostech, takže sedí těsně a nic neztrácí na aerodynamice.'),
          ('Pouzdro v balení', 'Polstrované pouzdro ochrání helmu i štíty cestou na závod.'), IONIC],
    params=[('Velikosti', 'S, M, L'), ('V balení', 'štít čirý, štít Vivid Smoke, polstrované pouzdro'), ('Certifikace', 'CE EN 1078')])
C['Coalition Spherical'] = dict(line='Giro Coalition Spherical · lehká integrální helma', title='COALITION SPHERICAL – LEHKÁ INTEGRÁLKA',
    intro='Integrální helma na enduro a trail, která váží jen 810 gramů (M/L). Spherical Technology, dvě vrstvy pěny EPP a EPS a bradový oblouk Halo System, který při zkoušce průhybu zvládne téměř dvojnásobek normy.',
    tiles=[('Hmotnost', '810 g', 'Velikost M/L.'), ('Ochrana', 'Spherical', 'Powered by MIPS®.'), ('Certifikace', 'NTA 8776', 'Pro elektrokola.')],
    ideal='Na enduro, bikeparky a trailové výjezdy, kde chcete chránit i bradu, ale nechcete těžkou sjezdovou helmu.',
    para='Coalition Spherical spojuje lehkost trailové helmy s ochranou integrálu. Velké přední otvory a hluboké vnitřní kanály ženou vzduch dozadu, takže se v ní dá šlapat i do kopce. Vycpávka DryCore na čele odvádí pot, polstrování IONIC+ brání zápachu a dvě sady lícnic doladí, jak helma sedí.',
    tech=[SPHERICAL, ('Halo System', 'Bradový oblouk z pružného materiálu Pebax® s pryžovými pouzdry v pěně pohltí a rozloží náraz.'),
          ('Progressive Layering', 'Pěna EPP tlumí menší nárazy, EPS ty velké. Helma chrání při pomalých i rychlých pádech.'), IONIC, SNAP,
          ('Kšilt s pojistkou', 'Šrouby kšiltu se při pádu uvolní a vrátíte je zpět bez nářadí.'), NTA],
    params=[('Hmotnost', '810 g (velikost M/L)'), ('Velikosti', 'S, M, L'), ('Certifikace', 'CE EN 1078, NTA 8776'), ('Materiál', '37 % nylon, 28 % EPS, 14 % polykarbonát, 11 % EPP, 3 % POM, 2 % TPU, 2 % PU')])
C['Insurgent Spherical'] = dict(line='Giro Insurgent Spherical · sjezdová integrální helma', title='INSURGENT SPHERICAL – OD RAMPAGE PO ENDURO',
    intro='Integrální helma, kterou nosí jezdci od Enduro World Series po Red Bull Rampage. Spherical Technology, skořepina se skelným vláknem a o 50 % účinnější chlazení než u Disciple MIPS.',
    tiles=[('Hmotnost', '1 040 g', 'Velikost M/L.'), ('Ochrana', 'Spherical', 'Powered by MIPS®.'), ('Velikosti', 'XS/S – XL/XXL', 'Dvě sady lícnic.')],
    ideal='Na sjezd, bikepark, freeride i enduro závody.',
    para='Insurgent je o 200 gramů lehčí než Disciple MIPS a přitom má Spherical Technology se dvěma vrstvami pěny EPP a EPS. Ke každé velikosti dostanete dvě sady lícnic, které jdou při úrazu rychle vytáhnout. Pružný spodní okraj Flex Gasket pomáhá při některých nárazech do klíční kosti a středový otvor pro šroub kšiltu poslouží jako držák kamery.',
    tech=[SPHERICAL, ('Flex Gasket', 'Pružný spodní okraj helmy, který při některých pádech snižuje riziko zranění klíční kosti.'), SNAP,
          ('Kšilt s pojistkou', 'Šrouby kšiltu se při pádu uvolní, mají vestavěný otvor na imbus.'),
          ('Držák kamery', 'Středový otvor pro šroub kšiltu je ideální místo pro akční kameru.'),
          ('Větrání Wind Tunnel', 'Velké přední otvory a výfuky vzadu odvádějí teplo. Chladí o 50 % lépe než Disciple MIPS.')],
    params=[('Hmotnost', '1 040 g (velikost M/L)'), ('Velikosti', 'XS/S, M/L, XL/XXL'), ('Certifikace', 'CE EN 1078'), ('Materiál', '40 % skořepina ze skelného vlákna, 13 % nylon, 12 % EPS, 12 % PU, 10 % PVC, 8 % EPP, 3 % polyester, 2 % kov')])
C['Montaro MIPS III'] = dict(line='Giro Montaro MIPS III · trailová helma', title='MONTARO MIPS III – TRAIL NOVĚ',
    intro='Třetí generace oblíbené trailové helmy: MIPS Evolve Core, kšilt ve dvou polohách, magnetická přezka Fidlock a místo na brýle vpředu i vzadu. Jako první otevřená helma Giro má certifikaci NTA pro elektrokola.',
    tiles=[('Hmotnost', '450 g', 'Velikost M.'), ('Ochrana', 'MIPS®', 'Evolve Core.'), ('Certifikace', 'NTA 8776', 'Pro elektrokola.')],
    ideal='Na trail, enduro výlety i elektrokola – s brýlemi nebo s goglemi.',
    para='Velké otvory a hluboké vnitřní kanály chladí i ve stoupání. Seřízení Roc Loc Trail se nastavuje v jemných krocích a polstrování IONIC+ trvale brání zápachu. Sluneční brýle zasunete do držáku vpředu i vzadu, pásek goglí podrží pryžový úchyt.',
    tech=[MIPS_EC, ('Kšilt ve dvou polohách', 'Přepnete ho jednou rukou. V horní poloze uvolní místo pro gogle.'), FIDLOCK,
          ('Roc Loc® Trail Air', 'Jemné nastavení obvodu, odolné proti oděrům, poškrábání i UV záření.'), IONIC,
          ('Držáky brýlí', 'Sluneční brýle uložíte vpředu i vzadu, pásek goglí drží pryžový úchyt.'), NTA],
    params=[('Hmotnost', '450 g (velikost M)'), ('Velikosti', 'S, M, L'), ('Certifikace', 'CE EN 1078, NTA 8776'), ('Materiál', '60 % EPS, 19 % nylon, 15 % polykarbonát, 2 % POM, 2 % polyester, 2 % PU')])
C['Montaro Pro Spherical'] = dict(line='Giro Montaro Pro Spherical · prémiová trailová helma', title='MONTARO PRO – NOVÁ ÉRA TRAILU',
    intro='Nejlepší trailová helma Giro: kompaktní tvar, Spherical Technology, výztuha Aura II a certifikace NTA pro elektrokola. 23 větracích otvorů s hlubokými kanály chladí nejlépe ve své třídě.',
    tiles=[('Ochrana', 'Spherical', 'Powered by MIPS®.'), ('Větrání', '23 otvorů', 'Wind Tunnel.'), ('Certifikace', 'NTA 8776', 'Pro elektrokola.')],
    ideal='Na trail, enduro i elektrokola – pro jezdce, kteří chtějí to nejlepší.',
    para='Integrovaný kšilt se posouvá do dvou poloh a nahoře uvolní místo na brýle. Výztuha Aura II prochází celou helmou a dovoluje velké otvory bez ztráty pevnosti. Přezka Fidlock se zapíná jednou rukou, seřízení Roc Loc Trail Air drží helmu nad hlavou a polstrování IONIC+ nepáchne.',
    tech=[SPHERICAL, ('Výztuha Aura II', 'Průsvitný oblouk odolný proti roztříštění prochází celou helmou a zpevňuje ji, takže otvory můžou být větší.'),
          ('Kšilt ve dvou polohách', 'Integrovaný kšilt se posouvá do dvou poloh a nahoře uvolní místo na brýle.'), FIDLOCK, IONIC,
          ('23 otvorů Wind Tunnel', 'Otvory napojené na hluboké vnitřní kanály ženou chladný vzduch přes hlavu a teplo ven.'), NTA],
    params=[('Velikosti', 'S, M, L'), ('Certifikace', 'CE EN 1078, NTA 8776'), ('Materiál', '57 % EPS, 15 % polykarbonát, 12 % ABS, 7 % nylon, 4 % POM, 3 % polyester, 2 % PU')])
Q_TECH = [('Tvrdá skořepina', 'Odolná vnější skořepina vydrží pády i odření.'), ('Polyuretanový nárazník', 'Chrání pěnu EPS před každodenním opotřebením.'),
          ('Nýtované úchyty pásků', 'Pásky drží pevně i po letech ježdění.'), ('Vyměnitelné vycpávky', 'Měkké vycpávky sají pot a díky různým tloušťkám doladí padnutí.')]
C['Quarter FS'] = dict(line='Giro Quarter FS · helma ve stylu skate', title='QUARTER – ODOLNÁ NA DIRT I SKATEPARK',
    intro='Helma ve stylu skate s tvrdou skořepinou a polyuretanovým nárazníkem, který chrání pěnu před každodenním opotřebením.',
    tiles=[('Hmotnost', '450 g', 'Velikost M.'), ('Velikosti', 'S, M, L', 'Systém Super Fit.'), ('Konstrukce', 'Hardshell', 'S nárazníkem.')],
    ideal='Na dirt, pumptrack, skatepark i ježdění po městě.',
    para='Quarter má všechno potřebné: pěnu EPS tlumící náraz, tvrdou skořepinu, nýtované úchyty pásků a měkké vycpávky, které sají pot a jdou vyměnit pro lepší padnutí. Chcete navíc ochranu při šikmém nárazu? Vyberte si Quarter MIPS.',
    tech=Q_TECH, params=[('Hmotnost', '450 g (velikost M)'), ('Velikosti', 'S, M, L'), ('Certifikace', 'CE EN 1078')])
C['Quarter FS MIPS'] = dict(line='Giro Quarter FS MIPS · helma ve stylu skate', title='QUARTER MIPS – ODOLNÁ NA DIRT I SKATEPARK',
    intro='Helma ve stylu skate s tvrdou skořepinou, polyuretanovým nárazníkem a ochranou MIPS při šikmém nárazu.',
    tiles=[('Hmotnost', '480 g', 'Velikost M.'), ('Velikosti', 'S, M, L', 'Systém Super Fit.'), ('Ochrana', 'MIPS®', 'Integrovaný.')],
    ideal='Na dirt, pumptrack, skatepark i ježdění po městě.',
    para='Quarter MIPS má všechno potřebné: pěnu EPS tlumící náraz, tvrdou skořepinu, nýtované úchyty pásků a měkké vycpávky, které sají pot a jdou vyměnit pro lepší padnutí. MIPS navíc snižuje rotační síly při šikmém nárazu.',
    tech=[MIPS_INT] + Q_TECH, params=[('Hmotnost', '480 g (velikost M)'), ('Velikosti', 'S, M, L'), ('Certifikace', 'CE EN 1078')])
C['Dime FS'] = dict(line='Giro Dime FS · dětská helma ve stylu skate', title='DIME FS – MALÁ QUARTER',
    intro='Dětská verze odolné helmy Quarter: tvrdá skořepina, 8 větracích otvorů, měkké vycpávky a veselé barvy.',
    tiles=[('Velikosti', 'XS, S', '45–55 cm.'), ('Větrání', '8 otvorů', 'Pro horké dny.'), ('Konstrukce', 'Hardshell', 'Odolná skořepina.')],
    ideal='Pro děti na odrážedlo, kolo, koloběžku, brusle i do skateparku.',
    para='Dime má stejné vlastnosti jako velká Quarter: pěnu EPS tlumící náraz, tvrdou vnější skořepinu, nýtované úchyty pásků a měkké vycpávky, které sají pot.',
    tech=[('Tvrdá skořepina', 'Odolná vnější skořepina vydrží pády i odření.'), ('Nýtované úchyty pásků', 'Pásky drží pevně i po letech ježdění.'),
          ('Měkké vycpávky', 'Sají pot a dají se vyměnit pro lepší padnutí.'), ('8 větracích otvorů', 'Chladí i při ježdění v létě.')],
    params=[('Velikosti', 'XS (45–51 cm), S (49–55 cm)'), ('Certifikace', 'CE EN 1078')], detska=True)
SC_PARA = 'Scamp II si bere tvar od dospělých helem jako Manifest Spherical. Pěna EPS tlumí náraz, polykarbonátová skořepina ji chrání a 13 hlubokých otvorů chladí. Seřízení Roc Loc Jr. s velkým pogumovaným knoflíkem snadno dotáhnete a helma vydrží několik let, i když hlava roste. Velikost XS je pro děti od 1 roku, S od 5 let.'
C['Scamp II'] = dict(line='Giro Scamp II · helma pro nejmenší', title='SCAMP II – NEJMENŠÍ GIRO',
    intro='Nejmenší helma Giro pro malé (a budoucí) jezdce. Lehká In-Mold konstrukce s tvrdou skořepinou, 13 větracích otvorů a seřízení, které roste s dítětem.',
    tiles=[('Hmotnost', '225 g', 'Velikost S.'), ('Velikosti', 'XS, S', 'XS od 1 roku, S od 5 let.'), ('Větrání', '13 otvorů', 'Hluboké kanály.')],
    ideal='Pro nejmenší – do vozíku za kolo, na odrážedlo i první kolo.', para=SC_PARA,
    tech=[HARDBODY, RLJR, ('13 větracích otvorů', 'Hluboké otvory chladí i v létě ve vozíku.')],
    params=[('Hmotnost', '225 g (velikost S)'), ('Velikosti', 'XS (45–51 cm), S (49–55 cm)'), ('Certifikace', 'CE EN 1078'), ('Materiál', '48,5 % EPS, 20 % polykarbonát, 15 % nylon, 10,4 % polyester, 3,3 % POM, 1 % PU')], detska=True)
C['Scamp II MIPS'] = dict(C['Scamp II'], line='Giro Scamp MIPS II · helma pro nejmenší', title='SCAMP MIPS II – NEJMENŠÍ GIRO S MIPS',
    intro='Nejmenší helma Giro pro malé (a budoucí) jezdce s ochranou MIPS Evolve Core. Tvrdá skořepina, 13 větracích otvorů a seřízení, které roste s dítětem.',
    tiles=[('Ochrana', 'MIPS®', 'Evolve Core.'), ('Velikosti', 'XS, S', 'XS od 1 roku, S od 5 let.'), ('Větrání', '13 otvorů', 'Hluboké kanály.')],
    para=SC_PARA.replace('Scamp II si', 'Scamp MIPS II si') + ' MIPS Evolve Core navíc snižuje rotační síly při šikmém nárazu.',
    tech=[MIPS_EC, HARDBODY, RLJR, ('13 větracích otvorů', 'Hluboké otvory chladí i v létě ve vozíku.')],
    params=[('Velikosti', 'XS (45–51 cm), S (49–55 cm)'), ('Certifikace', 'CE EN 1078'), ('Materiál', '48,5 % EPS, 20 % polykarbonát, 15 % nylon, 10,4 % polyester, 3,3 % POM, 1 % PU')])
TR_PARA = 'Tremor má technologie z helem pro dospělé: lehkou In-Mold konstrukci se skořepinou až na spodní hranu, 18 větracích otvorů a seřízení Roc Loc Sport, které se ovládá jednou rukou. Univerzální dětská velikost 47–54 cm se jednoduše dotáhne kolečkem.'
C['Tremor Child'] = dict(line='Giro Tremor Child · dětská MTB helma', title='TREMOR – PRO MALÉ JEZDCE',
    intro='Dětská helma s technologiemi z dospělých modelů: lehká In-Mold konstrukce, 18 větracích otvorů, kšilt a rychlé seřízení. Univerzální dětská velikost.',
    tiles=[('Hmotnost', '315 g', 'Univerzální dětská velikost.'), VEL_UC, ('Větrání', '18 otvorů', 'Pro horké dny.')],
    ideal='Pro menší děti – na kolo, odrážedlo, pumptrack i výlety do lesa.', para=TR_PARA,
    tech=[HARDBODY, RLSPORT, UNIV, KSILT], params=[('Hmotnost', '315 g (univerzální dětská velikost)'), ('Velikost', 'univerzální Child 47–54 cm'), ('Certifikace', 'CE EN 1078'), ('Materiál', '57 % EPS, 15 % PP, 14 % polykarbonát, 6 % polyester, 2,6 % PU, 2,6 % skelné vlákno, 1,3 % nylon, 1 % POM')], detska=True)
C['Tremor Child MIPS'] = dict(C['Tremor Child'], line='Giro Tremor MIPS Child · dětská MTB helma', title='TREMOR MIPS – PRO MALÉ JEZDCE',
    intro='Dětská helma s technologiemi z dospělých modelů: lehká In-Mold konstrukce, 18 větracích otvorů, kšilt a ochrana MIPS. Univerzální dětská velikost.',
    tiles=[('Ochrana', 'MIPS®', 'Integrovaný v seřízení.'), VEL_UC, ('Větrání', '18 otvorů', 'Pro horké dny.')],
    para=TR_PARA.replace('Tremor má', 'Tremor MIPS má').replace('Roc Loc Sport', 'Roc Loc Sport MIPS') + ' MIPS navíc snižuje rotační síly při šikmém nárazu.',
    tech=[MIPS_INT, HARDBODY, RLSPORT_M, UNIV, KSILT], params=[('Velikost', 'univerzální Child 47–54 cm'), ('Certifikace', 'CE EN 1078'), ('Materiál', '57 % EPS, 15 % PP, 14 % polykarbonát, 6 % polyester, 2,6 % PU, 2,6 % skelné vlákno, 1,3 % nylon, 1 % POM')])
C['Escape MIPS'] = dict(line='Giro Escape MIPS · městská helma se světly', title='ESCAPE MIPS – VIDĚT A BÝT VIDĚT',
    intro='Městská helma s moderním tvarem, hlubokým krytím a zabudovanými nabíjecími světly vpředu i vzadu. Seřízení Roc Loc Sport MIPS a integrovaný MIPS.',
    tiles=[('Hmotnost', '450 g', 'Velikost M.'), ('Světla', 'Vpředu i vzadu', 'Nabíjecí LED.'), ('Ochrana', 'MIPS®', 'Integrovaný v seřízení.')],
    ideal='Na cestu do práce, po městě i večerní vyjížďky.',
    para='Escape MIPS je pro jezdce, kteří chtějí ve městě vypadat dobře a být vidět. Odolná skořepina z ABS, dobré větrání, přední bílé a zadní červené světlo, které nabijete. Do pásků jsou navíc vetkaná reflexní vlákna.',
    tech=[('Integrovaná LED světla', 'Přední bílé a zadní červené světlo jsou zabudované v helmě a nabíjejí se. Řidiči vás uvidí dřív.'), MIPS_INT,
          RLSPORT_M, ('Reflexní pásky', 'Do pásků jsou vetkaná reflexní vlákna, takže jste vidět i z boku.'), ('Skořepina z ABS', 'Odolná skořepina s hlubokým krytím vydrží každodenní ježdění.')],
    params=[('Hmotnost', '450 g (velikost M)'), ('Velikosti', 'S, M, L'), ('Certifikace', 'CE EN 1078')])


C['Aerohead MIPS'] = dict(line='Giro Aerohead MIPS · časovkářská helma', title='AEROHEAD MIPS – OVĚŘENÁ RYCHLOST',
    intro='Časovkářská helma navržená ve větrném tunelu a prověřená rekordními časy na Tour de France i na mistrovství světa Ironman. Štít s optikou ZEISS® drží na magnetech.',
    tiles=[('Hmotnost', '450 g', 'Velikost M.'), ('Štít', 'ZEISS®', 'Magnetické uchycení.'), ('Ochrana', 'MIPS®', 'Integrovaný.')],
    ideal='Na časovky a triatlon – i pro rychlé přechody v depu.',
    para='Aerohead MIPS má aerodynamický profil s lehkou polykarbonátovou skořepinou a větrání Wind Tunnel s vnitřními kanály, které chladí, když závod přitvrdí. Štít s optikou ZEISS® dává nerušený výhled a drží na magnetech – snadno ho sundáte nebo odklopíte nahoru, což oceníte při přechodu na kolo v triatlonu.',
    tech=[HARDBODY, MIPS_INT, ('Roc Loc® 5 Air', 'Jemné nastavení obvodu i výšky. Systém drží helmu kousek nad hlavou, aby pod ní proudil vzduch.'),
          ('Štít s optikou ZEISS®', 'Obepínající štít dává nerušený výhled a ostrý obraz. Drží na magnetech a jde odklopit nahoru.'),
          ('Větrání Wind Tunnel', 'Otvory ve skořepině a kanály uvnitř helmy ženou chladný vzduch přes hlavu a odvádějí teplo.'), IONIC],
    params=[('Hmotnost', '450 g (velikost M)'), ('Velikosti', 'S, M, L'), ('Certifikace', 'CE EN 1078'), ('Materiál', '55 % EPS, 29 % polykarbonát, 9 % nylon, 3 % polyester, 2 % POM, 2 % PU')])
C['Ethos MIPS Shield'] = dict(line='Giro Ethos MIPS Shield · městská helma se světly a blinkry', title='ETHOS MIPS SHIELD – VIDĚT A BÝT VIDĚT',
    intro='Městská helma se zabudovanými LED světly vpředu i vzadu a s blinkry, které ovládáte z řídítek. Čirý štít chrání oči před větrem a deštěm a vejdou se pod něj i vaše brýle.',
    tiles=[('Světla', 'LED + blinkry', 'Ovladač na řídítka.'), ('Výdrž', '10 hodin', 'Nabíjení přes USB-C.'), ('Ochrana', 'MIPS®', 'Integrovaný v seřízení.')],
    ideal='Na každodenní dojíždění, cestu s dětmi na nákladním elektrokole i večerní jízdy po městě.',
    para='Ethos MIPS Shield má vpředu bílá a vzadu červená LED světla a oranžové blinkry, které zapnete ovladačem na řídítkách. Vše se nabíjí přes USB-C: světla vydrží zhruba 10 hodin v úsporném blikání a 5 hodin v jasném režimu (45 lm vpředu, 30 lm vzadu), helmu nabijete za 2 hodiny a ovladač za hodinu. In-Mold konstrukce drží nízkou hmotnost a seřízení Roc Loc City MIPS s rozsahem 6 cm se ovládá pogumovaným kolečkem.',
    tech=[('Blinkry', 'Oranžová světla ukazují ostatním účastníkům provozu, kam odbočujete.'), ('Ovladač na řídítka', 'Přepínáte jím světla, jejich jas i blinkry, aniž byste pustili řídítka.'),
          ('Integrovaná LED světla', 'Dvě bílá světla vpředu a dvě červená vzadu, nabíjení přes USB-C.'), ('Čirý štít', 'Chrání oči před větrem a deštěm a vejdou se pod něj i vaše brýle.'),
          MIPS_INT, ('Roc Loc® City MIPS', 'Pogumované kolečko, tři polohy výšky a rozsah 6 cm.'), ('Reflexní pásky', 'Do pásků jsou vetkaná reflexní vlákna, takže jste vidět i z boku.')],
    params=[('Světla', 'vpředu 45 lm, vzadu 30 lm, blinkry'), ('Výdrž', 'asi 10 h v úsporném blikání, 5 h v jasném režimu'), ('Nabíjení', 'USB-C, helma 2 h, ovladač 1 h'), ('Certifikace', 'CE EN 1078')])

C['Hoxton'] = dict(line='Giro Hoxton · městská helma se štítkem', title='HOXTON – ELEGANCE DO MĚSTA',
    intro='Kompaktní městská helma s hlubokým krytím, odolnou skořepinou z ABS a seřízením Roc Loc Urban, které dotáhnete jedním otočením kolečka.',
    tiles=[('Velikosti', 'S, M, L', '51–63 cm.'), ('Konstrukce', 'ABS', 'Odolná skořepina.'), ('Seřízení', 'Roc Loc® Urban', 'Kolečkem vzadu.')],
    ideal='Na cestu do práce, do školy i po městě.',
    para='Hoxton chrání v kompaktním a elegantním tvaru. Skořepina z odolného ABS sahá hluboko do týla, tři otvory s vnitřními vzduchovými kanály odvádějí teplo a vzadu je výřez pro culík. Krátký štítek stíní oči a reflexní prvky vás zviditelní za šera.',
    tech=[('Skořepina z ABS', 'Odolná skořepina s hlubokým krytím vydrží každodenní ježdění po městě.'), ('Roc Loc® Urban', 'Pohodlné a stabilní seřízení kolečkem vzadu.'),
          ('Větrání', 'Tři otvory a vnitřní vzduchové kanály odvádějí teplo.'), ('Výřez pro culík', 'Vzadu je místo pro culík, helma nikde netlačí.'),
          ('Reflexní prvky', 'Reflexní detaily a pásky vás zviditelní za šera i v noci.')],
    params=[('Velikosti', 'S (51–55 cm), M (55–59 cm), L (59–63 cm)'), ('Certifikace', 'CE EN 1078')])
C['Caden II'] = dict(line='Giro Caden II · městská helma se štítkem', title='CADEN II – STYL DO MĚSTA',
    intro='Městská helma na každý den: lehká In-Mold skořepina, seřízení Roc Loc City a štítek ve stylu cyklistické čepice.',
    tiles=[('Hmotnost', '330 g', 'Velikost M.'), ('Větrání', '12 otvorů', 'S vnitřními kanály.'), ('Seřízení', 'Roc Loc® City', 'Rozsah 6 cm.')],
    ideal='Na cestu do práce, po městě i na výlety na kole.',
    para='Caden II spojuje lehkou In-Mold skořepinu s odolným spodním lemem a štítek ve stylu cyklistické čepice, který neubírá na větrání. Na helmě je otvor na zámek, takže ji zamknete spolu s kolem nebo taškou. Reflexní prvky vás zviditelní za šera.',
    tech=[HARDBODY, ('Roc Loc® City', 'Pogumované kolečko, tři polohy výšky a rozsah 6 cm. Velké měkké vycpávky.'),
          ('Větrání Wind Tunnel', '12 otvorů a vnitřní kanály ženou chladný vzduch přes hlavu a odvádějí teplo.'), ('Otvor na zámek', 'Helmu zamknete spolu s kolem nebo taškou.'),
          ('Štítek', 'Krátký štítek ve stylu cyklistické čepice stíní oči.'), REFLEX],
    params=[('Hmotnost', '330 g (velikost M)'), ('Velikosti', 'M (55–59 cm), L (59–63 cm)'), ('Materiál', '60 % EPS, 16 % polykarbonát, 11 % PP, 6 % nylon, 4 % POM, 3 % polyester, 1 % skelné vlákno, 1 % PU')])

# ---------- šablony existujících popisů (jen výměna barvy a fotek) ----------
SABLONY = {'Agilis MIPS': 'agilis', 'Aries Spherical': 'aries', 'Artex MIPS': 'artex', 'Cielo MIPS': 'cielo', 'Eclipse Pro Spherical': 'eclipse',
           'Fixture II MIPS': 'fixture2mips', 'Isode II MIPS': 'isode2mips', 'Radix MIPS': 'radix', 'Source MIPS': 'source', 'Syntax MIPS': 'syntax',
           'Register II MIPS W': 'register2mipsW', 'Helios Spherical': 'helios'}

def najdi_div(t, start):
    depth = 0
    for m in re.finditer(r'<(/?)div\b[^>]*>', t[start:]):
        depth += 1 if m.group(1) == '' else -1
        if depth == 0:
            return start + m.end()
    return None

BARVA_AKT=['']
def vymen(model, sab, veta, files, altbase):
    t = open(VZ + sab + '.html').read()
    t = re.sub(r'Tato varianta je v [^.<]*\.', veta, t, count=1)
    # fotky dané barvy: obrázky s alt „– pohled N“ nebo „– barva X“ dostanou nové soubory
    it = iter(files)
    def img_fix(mm):
        tag = mm.group(0)
        a = re.search(r'alt="([^"]*)"', tag).group(1)
        if '– pohled' not in a and '– barva' not in a:
            return tag
        f = next(it, None)
        if f is None:
            return ''
        tag = re.sub(r'src="[^"]*"', f'src="{CDN}{f}"', tag)
        if '– pohled' in a:
            n = re.search(r'pohled (\d+)', a).group(1)
            a2 = f'{altbase} – pohled {n}'
        else:
            a2 = a.split(' – barva')[0] + ' – barva ' + BARVA_AKT[0]
        tag = re.sub(r'alt="[^"]*"', f'alt="{html.escape(a2)}"', tag)
        tag = re.sub(r'width="\d+"', 'width="900"', tag); tag = re.sub(r'height="\d+"', 'height="675"', tag)
        return tag
    t = re.sub(r'<img[^>]+>', img_fix, t)
    # popisek „Fotky ukazují helmu v jiné barvě“ už neplatí
    t = re.sub(r'<p style="margin: -?\d+px[^"]*"[^>]*>Fotky ukazují helmu v jiné barvě\.</p>', '', t)
    # ostatní alt/title bez konkrétní barvy
    def alt_fix(mm):
        a = mm.group(2)
        if '– pohled' in a or '– barva' in a:
            return mm.group(0)
        a2 = re.sub(r'^(Giro [A-Za-z ]+?(?:MIPS II|MIPS|Spherical|II))\b.*?( – .*)$', r'\1\2', a)
        return f'{mm.group(1)}="{a2}"'
    t = re.sub(r'(alt|title)="([^"]*)"', alt_fix, t)
    return t

# ---------- vstup: skupiny k popisu ----------
shody = json.load(open('/home/claude/giroweb/shody.json'))
webp = json.load(open('/home/claude/eshop-4k/prace/giro/webp_mapa.json'))
GIRO_NAZEV = {'Register II MIPS W': 'Register MIPS II W', 'Fixture II MIPS': 'Fixture MIPS II', 'Isode II MIPS': 'Isode MIPS II', 'Register II MIPS': 'Register MIPS II'}

def barva_veta(b):
    b0 = re.sub(r'^Mat ', '', b)
    if 'VLB' in b:
        return f'Tato varianta je v týmové edici Visma | Lease a Bike ({b}).'
    if 'CSR' in b:
        return f'Tato varianta je v týmové edici Canyon//SRAM ({b}).'
    return f'Tato varianta je v barvě {b0}.'

KRATKY = {
 'Fixture II': 'MTB helma s pevným kšiltem a univerzální velikostí 54–61 cm.', 'Fixture II XL': 'MTB helma s pevným kšiltem v univerzální velikosti a XL.',
 'Fixture II MIPS': 'MTB helma s pevným kšiltem, integrovaným MIPS a univerzální velikostí.', 'Fixture II MIPS W': 'Dámská MTB helma s MIPS a kšiltem, univerzální velikost 50–57 cm.',
 'Fixture II W': 'Dámská MTB helma s pevným kšiltem, univerzální velikost 50–57 cm.', 'Fixture II MIPS Youth': 'Dětská MTB helma s MIPS a kšiltem, univerzální velikost 50–57 cm.',
 'Fixture II Youth': 'Dětská MTB helma s pevným kšiltem, univerzální velikost 50–57 cm.', 'Isode II': 'Lehká silniční helma bez kšiltu, univerzální velikost 54–61 cm.',
 'Isode II MIPS': 'Lehká silniční helma s MIPS Evolve Core, univerzální velikost 54–61 cm.', 'Register II': 'Rekreační helma se snímatelným kšiltem, univerzální velikost.',
 'Register II XL': 'Rekreační helma se snímatelným kšiltem v univerzální velikosti a XL.', 'Register II W': 'Dámská rekreační helma se snímatelným kšiltem, velikost 50–57 cm.',
 'Register II MIPS Youth': 'Dětská helma s MIPS a snímatelným kšiltem, velikost 50–57 cm.', 'Register II Youth': 'Dětská helma se snímatelným kšiltem, velikost 50–57 cm.',
 'Aerohead MIPS II': 'Časovkářská helma s magnetickým štítem a MIPS Air Node.', 'Coalition Spherical': 'Lehká integrální helma 810 g se Spherical Technology.',
 'Insurgent Spherical': 'Integrální sjezdová helma se Spherical Technology.', 'Montaro MIPS III': 'Trailová helma s MIPS, kšiltem ve dvou polohách a NTA certifikací.',
 'Montaro Pro Spherical': 'Prémiová trailová helma se Spherical Technology a NTA certifikací.', 'Quarter FS': 'Odolná helma ve stylu skate na dirt i pumptrack.',
 'Quarter FS MIPS': 'Odolná helma ve stylu skate s MIPS na dirt i pumptrack.', 'Dime FS': 'Dětská helma ve stylu skate na kolo, odrážedlo i brusle.',
 'Scamp II': 'Nejmenší helma Giro pro děti od 1 roku.', 'Scamp II MIPS': 'Nejmenší helma Giro s MIPS pro děti od 1 roku.',
 'Tremor Child': 'Dětská MTB helma s kšiltem, univerzální velikost 47–54 cm.', 'Tremor Child MIPS': 'Dětská MTB helma s MIPS a kšiltem, velikost 47–54 cm.',
 'Escape MIPS': 'Městská helma se zabudovanými nabíjecími světly a MIPS.', 'Aerohead MIPS': 'Časovkářská helma se štítem ZEISS a MIPS.', 'Ethos MIPS Shield': 'Městská helma se světly, blinkry, štítem a MIPS.', 'Agilis MIPS': 'Lehká silniční helma s MIPS.',
 'Aries Spherical': 'Závodní silniční helma se Spherical Technology.', 'Artex MIPS': 'MTB helma s kšiltem a MIPS.', 'Cielo MIPS': 'Silniční a gravelová helma s MIPS Evolve Core.',
 'Eclipse Pro Spherical': 'Aerodynamická silniční helma se Spherical Technology.', 'Radix MIPS': 'Trailová helma s kšiltem a MIPS.', 'Source MIPS': 'Trailová helma s hlubokým krytím a MIPS.',
 'Syntax MIPS': 'Silniční helma s MIPS a výbornou ventilací.',
 'Hoxton': 'Kompaktní městská helma se štítkem a skořepinou z ABS.', 'Caden II': 'Lehká městská helma se štítkem a seřízením Roc Loc City.',
 'Register II MIPS W': 'Dámská helma s MIPS a snímatelným kšiltem, velikost 50–57 cm.'}
KLIC = {'S': 'silniční helma, helma na kolo, cyklistická helma', 'M': 'MTB helma, helma s kšiltem, helma na horské kolo, cyklistická helma', 'D': 'dětská helma, helma pro děti, cyklistická helma', 'C': 'městská helma, helma do města, helma na kolo, cyklistická helma'}
KAT = {'Agilis MIPS': 'S', 'Aries Spherical': 'S', 'Cielo MIPS': 'S', 'Eclipse Pro Spherical': 'S', 'Syntax MIPS': 'S', 'Isode II': 'S', 'Isode II MIPS': 'S', 'Aerohead MIPS II': 'S',
       'Quarter FS': 'S', 'Quarter FS MIPS': 'S', 'Escape MIPS': 'S', 'Aerohead MIPS': 'S', 'Ethos MIPS Shield': 'S'}

EU_KEY = json.load(open('/home/claude/giroweb/eu_key.json'))
MESTSKE = {'Escape MIPS', 'Ethos MIPS Shield', 'Hoxton', 'Caden II'}
SKIP = {'Register II MIPS W|Mat Black/Stone', 'Register II MIPS W|Mat White/Chrome'}   # na webu už s vlastním popisem
out = {}
POZN = []
for model, barva, hit in shody:
    if not hit:
        continue
    key = f'{model}|{barva}'
    if key in SKIP:
        continue
    files = webp[key]['popis']
    if model in SABLONY:
        alt = f'Giro {GIRO_NAZEV.get(model, model)} {barva}'
        BARVA_AKT[0] = barva
        h = vymen(model, SABLONY[model], barva_veta(barva), files, alt)
    elif model in C and C[model]:
        alt = f'Giro {model} {barva}'
        cfg = C[model]
        # UA a XL stejné barvy jsou v jednom masteru -> text s oběma velikostmi
        if f'{model} XL' in C and C[f'{model} XL'] and any(m2 == f'{model} XL' and b2 == barva and h2 for m2, b2, h2 in shody):
            cfg = C[f'{model} XL']
        h = sestav(cfg, barva_veta(barva), files, alt)
    else:
        continue
    # fotky z jiné verze (s MIPS / bez MIPS) -> šedý popisek pod řadou fotek
    gm = hit[0]
    if key not in EU_KEY and ('MIPS' in model) != ('MIPS' in gm):
        pozn = ('Fotky ukazují verzi s MIPS – tato helma MIPS nemá, jinak vypadá stejně.' if 'MIPS' in gm
                else 'Fotky ukazují verzi bez MIPS – tato helma má navíc MIPS, jinak vypadá stejně.')
        m0 = None
        for mm in re.finditer(r'<div style="display: flex[^"]*">', h):
            seg = h[mm.start():mm.start()+600]
            if 'g26p-' in seg:
                m0 = mm.start(); break
        if m0 is not None:
            e = najdi_div(h, m0)
            h = h[:e] + f'<p style="margin: 8px 0 0; font-size: 14px; line-height: 1.5; color: #6a6a66; text-align: center;">{pozn}</p>' + h[e:]
            POZN.append(key)
    kat = 'D' if any(x in model for x in ['Youth', 'Child', 'Scamp', 'Dime', 'Tremor']) else ('C' if model in MESTSKE else KAT.get(model, 'M'))
    out[key] = {'popis': h, 'kratky': KRATKY.get(model, ''),
                'klic': f'giro {model.lower()} {re.sub(r"^mat ", "", barva.lower()).replace("/", " ")}, {KLIC[kat]}'}

vel = open(VZ + 'isode2mips_velikosti.html').read()
i = vel.find('<div class="am4k"'); j = najdi_div(vel, i)
json.dump({'skupiny': out, 'velikosti': vel[i:j]}, open('/home/claude/eshop-4k/prace/giro/popisy.json', 'w'), ensure_ascii=False)
print('popisu', len(out)); print('s popiskem jine verze:', POZN)
chybi = [f'{m}|{b}' for m, b, h in shody if h and f'{m}|{b}' not in out]
print('bez popisu (ma fotky):', chybi)
