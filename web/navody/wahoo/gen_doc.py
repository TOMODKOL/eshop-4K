"""České informativní překlady prohlášení o shodě Wahoo (styl jako Mavic/Woom překlady)."""
import sys
sys.path.insert(0, '/home/claude/navody')
from gen import st, W, M, GREY, page_deco, A4, mm, colors
from reportlab.platypus import BaseDocTemplate, Frame, PageTemplate, Paragraph, Spacer, Table, TableStyle
from reportlab.lib.styles import ParagraphStyle

VYR = 'WAHOO FITNESS LLC, 90 W. Wieuca Rd, Atlanta, GA 30342, USA'
POZN = ('Informativní český překlad prohlášení, které výrobce vydal anglicky. Překlad pořídila 4 KLUCI OD KOL s.r.o. '
        'pro zákazníky; právně závazné je originální znění výrobce (Declaration of Conformity), které najdete u svého '
        'nákupu pod odkazem Prohlášení o shodě. Podpis je v originálu.')
RED = ('je ve shodě se základními požadavky a dalšími příslušnými ustanoveními směrnice 2014/53/EU '
       'o rádiových zařízeních (RED)')

DOCS = [
 dict(soubor='wahoo-kickr-core-2-prohlaseni-o-shode-cz.pdf', kratky='Wahoo KICKR CORE 2',
      podtitul='Trenažér Wahoo KICKR CORE 2 – EU prohlášení o shodě (směrnice o rádiových zařízeních), český překlad',
      nadpis_orig='Prohlášení o shodě podle směrnice o rádiových zařízeních',
      radky=[('Název výrobku', 'WAHOO KICKR CORE 2'), ('Obchodní název', 'WAHOO FITNESS'), ('Typ / model', 'WF159'),
             ('Shoda s předpisy', RED + ' a se směrnicí RoHS 2011/65/EU ve znění směrnice (EU) 2015/863'),
             ('Bezpečnost (čl. 3.1 a)', 'EN 62368-1:2014+A11:2017'),
             ('Zdraví (čl. 3.1 a)', 'EN IEC 62311:2020'),
             ('Elektromagnetická kompatibilita (čl. 3.1 b)', 'ETSI EN 301 489-1 V2.2.3:2019-11 · ETSI EN 301 489-3 V2.3.2:2023-01 · '
              'ETSI EN 301 489-17 V3.3.1:2024-09 · EN 55032:2015+A1:2020+A11:2020 · EN 55035:2017+A11:2020 · '
              'EN IEC 61000-3-2:2019+A1:2021 · EN 61000-3-3:2013+A1:2019+A2:2021+AC:2022'),
             ('Rádiové spektrum (čl. 3.2)', 'ETSI EN 300 328 V2.2.2:2019-07 · ETSI EN 300 440 V2.2.1:2018-07'),
             ('Kybernetická bezpečnost (čl. 3.3 d, e)', 'EN 18031-1:2024 · EN 18031-2:2024'),
             ('Notifikovaná osoba', 'CTC Laboratories, Inc. (mimo kybernetickou bezpečnost)'),
             ('Technickou dokumentaci uchovává', 'CTC Laboratories, Inc. a Wahoo Fitness'),
             ('Číslo certifikátu', 'CTC20250424002, vydán 23. července 2025'),
             ('Datum vystavení prohlášení', '18. března 2025 (tak uvedeno v originálu)'),
             ('Podepsal za výrobce', 'Paul Lawler, viceprezident pro vývoj softwaru (VP Software Development)'),
             ('Revize prohlášení', 'srpen 2025 (v originálu uvedeno „Revised: 50/08/2025“)')]),
 dict(soubor='wahoo-kickr-core-prohlaseni-o-shode-cz.pdf', kratky='Wahoo KICKR CORE',
      podtitul='Trenažér Wahoo KICKR CORE (1. generace) – EU prohlášení o shodě (směrnice o rádiových zařízeních), český překlad',
      nadpis_orig='Prohlášení o shodě podle směrnice o rádiových zařízeních',
      radky=[('Název výrobku', 'KICKR CORE'), ('Typ / model', 'WF123'), ('Shoda s předpisy', RED),
             ('Bezpečnost (čl. 3.1 a)', 'EN 62368-1:2014+A11:2017 · EN 62479:2010'),
             ('Elektromagnetická kompatibilita (čl. 3.1 b)', 'EN 55032:2015 · ETSI EN 301 489-1 V2.2.3:2019-11 · ETSI EN 301 489-17 V3.2.4:2020-09'),
             ('Rádiové spektrum (čl. 3.2)', 'ETSI EN 300 328 V2.2.2:2019-07'),
             ('Notifikovaná osoba', 'CTC Laboratories, Inc.'),
             ('Technickou dokumentaci uchovává', 'CTC Laboratories, Inc.'),
             ('Číslo certifikátu', 'CTC20201542EC01, vydán 24. listopadu 2020'),
             ('Místo a datum vystavení', 'Atlanta, GA 30342, 14. září 2022'),
             ('Podepsal za výrobce', 'Gary Benjamin, vedoucí technických projektů (Technical Project Manager Leader)')]),
 dict(soubor='wahoo-kickr-rollr-prohlaseni-o-shode-cz.pdf', kratky='Wahoo KICKR ROLLR',
      podtitul='Válce Wahoo KICKR ROLLR – EU prohlášení o shodě (směrnice o rádiových zařízeních), český překlad',
      nadpis_orig='Prohlášení o shodě podle směrnice o rádiových zařízeních',
      radky=[('Název výrobku', 'KICKR ROLLR'), ('Typ / model', 'WF142'), ('Shoda s předpisy', RED),
             ('Bezpečnost (čl. 3.1 a)', 'EN 62368-1:2014+A11:2017 · EN 62311:2020 · EN 62479:2010'),
             ('Elektromagnetická kompatibilita (čl. 3.1 b)', 'EN 55032:2015 · ETSI EN 301 489-1 V2.2.3:2019-11 · '
              'ETSI EN 301 489-3 V2.1.1:2019-03 · ETSI EN 301 489-17 V3.2.4:2020-09'),
             ('Rádiové spektrum (čl. 3.2)', 'ETSI EN 300 328 V2.2.2:2019-07 · ETSI EN 300 440 V2.2.1:2018-07'),
             ('Notifikovaná osoba', 'CTC Laboratories, Inc.'),
             ('Technickou dokumentaci uchovává', 'CTC Laboratories, Inc.'),
             ('Číslo certifikátu', 'CTC20211351EC02, vydán 20. ledna 2022'),
             ('Místo a datum vystavení', 'Atlanta, GA 30342, 14. září 2022'),
             ('Podepsal za výrobce', 'Gary Benjamin, vedoucí technických projektů (Technical Project Manager Leader)')]),
 dict(soubor='wahoo-kickr-headwind-prohlaseni-o-shode-ekodesign-cz.pdf', kratky='Wahoo KICKR HEADWIND',
      podtitul='Ventilátor Wahoo KICKR HEADWIND – prohlášení o shodě s požadavky na ekodesign, český překlad',
      nadpis_orig='Prohlášení o shodě',
      uvod='My, Wahoo Fitness LLC, 90 W. Wieuca Road, #110, Atlanta, GA 30342, USA, prohlašujeme na vlastní odpovědnost, že výrobek',
      radky=[('Model', 'WF126EU / WF126UK'), ('Určení', 'chytrý ventilátor k tréninku'),
             ('Shoda s předpisy', 'splňuje všechny základní požadavky nařízení Komise (ES) č. 1275/2008 '
              '(ekodesign – spotřeba elektrické energie v pohotovostním a vypnutém stavu)'),
             ('Kategorie výrobku', 'podle nařízení Komise (EU) č. 801/2013: jiné síťové zařízení (není zařízení s vysokou dostupností sítě, non-HiNA)'),
             ('Příkon v síťovém pohotovostním režimu', '1,16 W'),
             ('Přechod do síťového pohotovostního režimu', 'nejpozději po 10 minutách nečinnosti'),
             ('Příkon v síťovém pohotovostním režimu s připojeným Bluetooth', '1,16 W'),
             ('Technickou dokumentaci uchovává', 'Wahoo Fitness LLC, 90 W. Wieuca Road, #110, Atlanta, GA 30342, USA'),
             ('Oprávněná osoba', 'Gary Benjamin, vedoucí technických projektů (Technical Project Manager)'),
             ('Místo a datum vystavení', 'Atlanta, GA 30342, 1. listopadu 2020')]),
 dict(soubor='wahoo-kickr-floormat-prohlaseni-o-shode-cz.pdf', kratky='Wahoo KICKR Floormat',
      podtitul='Podložka pod trenažér Wahoo KICKR Floormat – prohlášení o shodě CE, český překlad',
      nadpis_orig='Prohlášení o shodě CE',
      radky=[('Název výrobku', 'Wahoo KICKR Floormat'), ('Typ / model', 'WFKICKRMAT'),
             ('Bezpečnost', 'EN 60950-1:2006+A11:2009+A1:2010+A12:2011+A2:2013'),
             ('RoHS', 'směrnice 2011/65/EU · EN 50581:2012'),
             ('Místo a datum vystavení', 'Atlanta, GA 30342, 23. června 2020'),
             ('Podepsal za výrobce', 'Gary Benjamin, vedoucí technických projektů (Technical Project Manager Leader)')]),
]

note = ParagraphStyle('n', parent=st['meta'], fontSize=8.2, leading=11)


def build(d, out):
    story = [Paragraph('PROHLÁŠENÍ O SHODĚ', st['title']), Spacer(1, 6), Paragraph(d['podtitul'], st['sub']),
             Paragraph(POZN, note), Spacer(1, 10),
             Paragraph(d['nadpis_orig'].upper(), st['h']),
             Paragraph(d.get('uvod', f'My, {VYR}, prohlašujeme na svou výhradní odpovědnost, že výrobek'), st['p']),
             Spacer(1, 4)]
    data = [[Paragraph(a, st['cellb']), Paragraph(b, st['cell'])] for a, b in d['radky']]
    t = Table(data, colWidths=[62 * mm, W - 2 * M - 62 * mm])
    t.setStyle(TableStyle([('LINEBELOW', (0, 0), (-1, -1), 0.4, colors.HexColor('#cfcfcf')),
                           ('VALIGN', (0, 0), (-1, -1), 'TOP'), ('LEFTPADDING', (0, 0), (-1, -1), 0),
                           ('TOPPADDING', (0, 0), (-1, -1), 4), ('BOTTOMPADDING', (0, 0), (-1, -1), 4)]))
    story += [t, Spacer(1, 12),
              Paragraph('Dovozce do ČR: 4 KLUCI OD KOL s.r.o., U Vlečky 726/5c, 617 00 Brno, IČO 08576726 · '
                        'tel. 604 998 800 · info@4kluciodkol.cz', note)]
    doc = BaseDocTemplate(out, pagesize=A4, leftMargin=M, rightMargin=M, topMargin=16 * mm, bottomMargin=16 * mm,
                          title=f"{d['kratky']} – prohlášení o shodě, český překlad", author='4 KLUCI OD KOL s.r.o.')
    fr = Frame(M, 16 * mm, W - 2 * M, A4[1] - 32 * mm, leftPadding=0, rightPadding=0, topPadding=0, bottomPadding=0)

    def deco(c, doc_):
        c.saveState(); c.setFont('GS', 7.2); c.setFillColor(GREY)
        c.drawString(M, 9 * mm, f"{d['kratky']} – prohlášení o shodě, informativní český překlad · 4 KLUCI OD KOL s.r.o. · 12/2026")
        c.restoreState()
    doc.addPageTemplates([PageTemplate(frames=[fr], onPage=deco)])
    doc.build(story)


if __name__ == '__main__':
    for d in DOCS:
        build(d, f"{sys.argv[1]}/{d['soubor']}"); print('OK', d['soubor'])
