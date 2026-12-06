# České překlady prohlášení o shodě, která výrobce vydává jen v cizím jazyce
# (woom READY – anglicky, Mavic Aksium Elite a Comete Ultimate MIPS – francouzsky a anglicky).
# Výstup: /mnt/user-data/outputs/navody/<Značka>/<soubor>-cz.pdf
import os
from reportlab.lib.pagesizes import A4
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfbase.pdfmetrics import registerFontFamily
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.units import mm
from reportlab.lib import colors

F = '/mnt/user-data/uploads/hlidac/coi/fonty/'
pdfmetrics.registerFont(TTFont('Screamer', F + 'FKScreamer-Upright.ttf'))
pdfmetrics.registerFont(TTFont('Good', F + 'GoodSans-Regular.ttf'))
pdfmetrics.registerFont(TTFont('GoodB', F + 'GoodSans-Bold.ttf'))
registerFontFamily('Good', normal='Good', bold='GoodB', italic='Good', boldItalic='GoodB')

H = ParagraphStyle('h', fontName='Screamer', fontSize=30, leading=32, spaceAfter=2)
S = ParagraphStyle('s', fontName='Good', fontSize=11, leading=14, textColor=colors.HexColor('#444444'), spaceAfter=4)
FT = ParagraphStyle('f', fontName='Good', fontSize=7.5, leading=10, textColor=colors.HexColor('#666666'))
H2 = ParagraphStyle('h2', fontName='GoodB', fontSize=10.5, leading=13, spaceBefore=8, spaceAfter=3)
B = ParagraphStyle('b', fontName='Good', fontSize=9.5, leading=13)
BB = ParagraphStyle('bb', fontName='GoodB', fontSize=9.5, leading=13)
L = ParagraphStyle('l', fontName='GoodB', fontSize=9, leading=12, textColor=colors.HexColor('#444444'))

OUT = '/mnt/user-data/outputs/navody/'
STYL_TAB = TableStyle([
    ('VALIGN', (0, 0), (-1, -1), 'TOP'),
    ('LINEBELOW', (0, 0), (-1, -1), 0.4, colors.HexColor('#dddddd')),
    ('TOPPADDING', (0, 0), (-1, -1), 4), ('BOTTOMPADDING', (0, 0), (-1, -1), 5),
    ('LEFTPADDING', (0, 0), (-1, -1), 0), ('RIGHTPADDING', (0, 0), (-1, -1), 6),
])


def poznamka(jazyk, vyrobce):
    return Paragraph(
        f'Informativní český překlad prohlášení, které výrobce vydal {jazyk}. Překlad pořídila '
        f'4 KLUCI OD KOL s.r.o. pro zákazníky; právně závazné je originální znění výrobce ({vyrobce}), '
        'které najdete u svého nákupu pod tlačítkem Prohlášení o shodě. Podpis a razítko jsou v originálu.', FT)


def tabulka(radky):
    t = Table([[Paragraph(a, L), Paragraph(b, B)] for a, b in radky], colWidths=[52 * mm, 122 * mm])
    t.setStyle(STYL_TAB)
    return t


def postav(soubor, titul, autor, obsah):
    os.makedirs(os.path.dirname(OUT + soubor), exist_ok=True)
    SimpleDocTemplate(OUT + soubor, pagesize=A4, leftMargin=18 * mm, rightMargin=18 * mm,
                      topMargin=16 * mm, bottomMargin=14 * mm, title=titul, author=autor).build(obsah)


# ---------- Mavic ----------
MAVIC_ADR = 'MAVIC GROUP SAS, 44 rue Saturne, Parc Altaïs, 74650 Chavanod, Francie'
MAVIC_VYR = 'TAIZHOU VISTA SPORTS GOODS CO., LTD., South East industrial 317511, Wenling City, Zhejiang, Čína'
SGS_UK = ('SGS United Kingdom Limited, oznámený subjekt 0120, Unit 202B Worle Parkway, '
          'Weston-super-Mare, BS22 6WA, Spojené království')
SGS_CN = ('SGS-CTSC Co., Ltd. Standards Technical Services, 198 Kezhu Road, Scientech Park, '
          'Guangzhou Economic &amp; Technology Development District, Guangzhou, Čína')


def mavic(soubor, model, cisla, certifikat, sgs_ref, protokol, misto, datum, funkce):
    p = [Paragraph('PROHLÁŠENÍ O SHODĚ', H),
         Paragraph(f'Cyklistická helma Mavic {model.title()} – ES prohlášení o shodě, český překlad', S),
         poznamka('francouzsky a anglicky', 'Déclaration CE de conformité / Declaration of Conformity'),
         Spacer(1, 4 * mm),
         Paragraph('My', H2),
         Paragraph(MAVIC_ADR, B),
         Paragraph('zastupující výrobce', H2),
         Paragraph(MAVIC_VYR, B),
         Paragraph('tímto prohlašujeme, že níže popsaný nový osobní ochranný prostředek (OOP):', H2),
         tabulka([
             ('Název výrobku', f'<b>{model}</b>'),
             ('Značka', 'MAVIC'),
             ('Popis výrobku', 'Cyklistická helma'),
             ('Číslo výrobku', cisla),
         ]),
         Spacer(1, 3 * mm),
         tabulka([
             ('• splňuje všechny technické předpisy, které se na výrobek vztahují',
              'Směrnice 89/686/EHS o bezpečnostních požadavcích na osobní ochranné prostředky '
              '(ochrana proti specifickým nebezpečím)'),
             ('Harmonizované evropské normy a jejich změny',
              'NF EN 1078:2012+A1:2012 – Přilby pro cyklisty a pro uživatele skateboardů a kolečkových '
              'bruslí, včetně změny A1'),
             ('• je shodný s OOP, na který bylo vydáno ES osvědčení (certifikát) o shodě',
              f'Certifikát {certifikat}, SGS Reference {sgs_ref}'),
             ('vydal', SGS_UK),
             ('Na základě protokolu o zkoušce', f'{protokol} – {SGS_CN}'),
             ('Místo a datum vystavení', f'{misto}, {datum}'),
             ('Jméno a funkce oprávněné osoby', f'Franck DUMONTIER, {funkce}'),
         ]),
         ]
    postav(soubor, f'Mavic {model} – prohlášení o shodě (český překlad)', 'MAVIC GROUP SAS', p)


mavic('Mavic/mavic-aksium-elite-prohlaseni-o-shode-cz.pdf', 'AKSIUM ELITE',
      '378361, 378362, 401487, 470098', 'GB15/93135', 'GB/PP 233908', 'GZHG1502004375CE-01',
      'Chavanod (v anglickém znění Annecy)', '11. srpna 2022',
      'vedoucí vývoje vybavení pro cyklisty (Rider Equipment R&amp;D Manager)')
mavic('Mavic/mavic-comete-ultimate-mips-prohlaseni-o-shode-cz.pdf', 'COMETE ULTIMATE MIPS',
      '406935, 409341, 410788, 470107', 'GB18/961053', 'UK/CRS 237690',
      'GZHL1712055927CE-01 / GZHL1802005539CE', 'Annecy', '18. března 2022',
      'vedoucí vývoje vybavení pro cyklisty (Rider Equipment R&amp;D Manager)')

# ---------- woom READY ----------
ean = [['Barva', 'XS (46–50 cm)', 'S (50–53 cm)', 'M (53–57 cm)'],
       ['woom red (červená)', '9120083729627', '9120083729672', '9120083729726'],
       ['mint (mátová)', '9120083729634', '9120083729689', '9120083729733'],
       ['lilac (fialová)', '9120083729641', '9120083729696', '9120083729740'],
       ['pale grey (světle šedá)', '9120083729658', '9120083729702', '9120083729757'],
       ['charcoal (antracitová)', '9120083729665', '9120083729719', '9120083729764']]
te = Table([[Paragraph(c, BB if i == 0 else B) for c in r] for i, r in enumerate(ean)],
           colWidths=[50 * mm, 38 * mm, 38 * mm, 38 * mm])
te.setStyle(STYL_TAB)


def bod(c, text):
    return Paragraph(f'<b>{c}.</b> {text}', B)


w = [Paragraph('PROHLÁŠENÍ O SHODĚ', H),
     Paragraph('Dětská helma woom READY – EU prohlášení o shodě, český překlad', S),
     poznamka('anglicky', 'EU Declaration of Conformity'),
     Spacer(1, 4 * mm),
     bod(1, 'Identifikace podle údajů na štítku s pokyny k péči (sériové číslo, datum výroby):'),
     tabulka([('Sériové číslo', 'PO########'), ('Datum výroby', 'MM/RRRR')]),
     Spacer(1, 3 * mm),
     bod(2, 'Jméno a adresa výrobce nebo zplnomocněného zástupce:<br/>woom GmbH, Muthgasse 109 A, 1190 Vídeň, Rakousko'),
     Spacer(1, 3 * mm),
     bod(3, 'Výrobce (uvedený výše) nese plnou odpovědnost za vydání tohoto prohlášení o shodě.'),
     Spacer(1, 3 * mm),
     bod(4, 'Předmět prohlášení: název modelu <b>READY Kids’ Helmet</b> (dětská helma READY), kódy EAN:'),
     Spacer(1, 1 * mm), te, Spacer(1, 3 * mm),
     bod(5, 'Předmět prohlášení popsaný v bodě 4 je ve shodě s příslušnými harmonizačními právními předpisy '
            'Evropské unie: nařízení Evropského parlamentu a Rady (EU) 2016/425 ze dne 9. března 2016 '
            'o osobních ochranných prostředcích.'),
     Spacer(1, 3 * mm),
     bod(6, 'Odkazy na příslušné harmonizované normy, na jejichž základě se shoda prohlašuje, nebo na jiné '
            'technické specifikace, ve vztahu k nimž se shoda prohlašuje:<br/>EN 1078:2012+A1:2012 – Přilby pro '
            'cyklisty a pro uživatele skateboardů a kolečkových bruslí.'),
     Spacer(1, 3 * mm),
     bod(7, 'Oznámený subjekt SGS Fimko Oy (číslo 0598) provedl EU přezkoušení typu (modul B) a vydal certifikát '
            'EU přezkoušení typu 0598/PPE/25/2400, vydání 1.'),
     Spacer(1, 3 * mm),
     bod(8, 'Doplňující informace – podepsáno za a jménem:<br/>woom GmbH, Muthgasse 109 A, 1190 Vídeň, Rakousko, '
            'FN 394311w, DIČ ATU67805716, tel. +43 800 404 332, woom@woom.com'),
     Spacer(1, 4 * mm),
     tabulka([('Podepsal', 'Bernd Hake, generální ředitel (CEO)'), ('Místo a datum', 'Vídeň, 14. 2. 2025')]),
     ]
postav('Woom/woom-ready-helma-prohlaseni-o-shode-cz.pdf', 'woom READY – prohlášení o shodě (český překlad)',
       'woom GmbH', w)
print('ok')
