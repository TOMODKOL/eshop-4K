from PIL import Image as PI
Hc=PI.open('/tmp/lux_tab1c.png').size[1]
from reportlab.lib.pagesizes import A4
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Image, Table, TableStyle
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.units import mm
from reportlab.lib import colors
F='/mnt/user-data/uploads/hlidac/coi/fonty/'
pdfmetrics.registerFont(TTFont('Screamer',F+'FKScreamer-Upright.ttf'))
pdfmetrics.registerFont(TTFont('Good',F+'GoodSans-Regular.ttf'))
pdfmetrics.registerFont(TTFont('GoodB',F+'GoodSans-Bold.ttf'))
from reportlab.pdfbase.pdfmetrics import registerFontFamily
registerFontFamily('Good',normal='Good',bold='GoodB',italic='Good',boldItalic='GoodB')
H=ParagraphStyle('h',fontName='Screamer',fontSize=30,leading=32,spaceAfter=2)
S=ParagraphStyle('s',fontName='Good',fontSize=11,leading=14,textColor=colors.HexColor('#444444'),spaceAfter=4)
H2=ParagraphStyle('h2',fontName='GoodB',fontSize=10.5,leading=13,spaceBefore=8,spaceAfter=3)
B=ParagraphStyle('b',fontName='Good',fontSize=10,leading=13.5,spaceAfter=5)
FT=ParagraphStyle('f',fontName='Good',fontSize=7.5,leading=10,textColor=colors.HexColor('#666666'))
p=[]
p.append(Paragraph('SLUNEČNÍ BRÝLE',H))
p.append(Paragraph('Informační poznámka výrobce – česká verze z letáku Luxottica',S))
p.append(Paragraph('Výrobce: Luxottica Group S.p.A., Piazzale Cadorna 3, 20123 Milano, Itálie. Český text je převzatý beze změn z vícejazyčného informačního letáku výrobce (REV. 919), tabulka 1 z téhož letáku (TV = propustnost světla). Prohlášení o shodě pro konkrétní model najdete na ecdeclarationofconformity.luxottica.com nebo v odkazu u vašeho nákupu.',FT))
p.append(Spacer(1,2*mm))
T=[
('INFORMAČNÍ POZNÁMKA VÝROBCE',['Tyto sluneční brýle splňují základní požadavky evropského nařízení (EU) 2016/425 a US FDA Reg.21CFR 801.410. Refereční norma EN ISO 12312-1:2013/A1:2015. Prohlášení o shodě je dostupné na webové stránce: ecdeclarationofconformity.luxottica.com.']),
('JAK POUŽÍVAT SLUNEČNÍ BRÝLE',['Ochrana před rizikem poškození zraku škodlivými účinky slunečního záření.',
 '<b>Kategorie a typ filtru:</b> toto označení (číslici a písmeno) naleznete na obalu nebo na nálepce s čárovým kódem (u symbolu *) nebo jako poslední dva znaky na stranici brýlí, kde se nalézá kód modelu. Číslice označuje kategorii filtru (proti slunečním paprskům 0=Velmi omezená redukce, 1=Omezená redukce, 2=Dobrá ochrana, 3=Vysoká ochrana, 4=Velmi vysoká ochrana, doporučený způsob použití viz řádek tabulky č. 1 vedle číslice); písmeno označuje typ filtru (N=normální, P=polarizační, F=fotochromatický).',
 'Pokud je u fotochromatických čoček (F) uvedena pouze jedna číslice, označuje kategorii čočky za jasného světla; za slabého světla je kategorie o jednu nižší. Pokud jsou uvedeny dvě číslice, označují kategorii čočky za jasného světla a za slabého světla v tomto pořadí.']),
('VŠEOBECNÉ INFORMACE',['Čočky zasazené do těchto slunečních brýlí se vyznačují vysokou optickou přesností a jsou nárazuvzdorné podle Vyhlášky US FDA 21CFR 801.410. Obruby jsou vyrobeny ze speciálně navržených materiálů, jež zaručují lehkost, pohodlí a zároveň mechanickou pevnost.']),
('OMEZENÍ POUŽITÍ',['Nejsou určeny pro přímé pozorování slunce či zatmění slunce; nejsou určeny jako ochrana před světelnými zdroji, které pocházejí z umělých světelných zdrojů (např. horské slunce a opalovací lampy); nejsou určeny k ochraně očí před rizikem jejich mechanického poškození nárazem; nejsou vhodné pro použití v silničním provozu v noci a za podmínek omezené viditelnosti.']),
('ČIŠTĚNÍ A ÚDRŽBA',['K čištění svých slunečních brýlí užívejte vodu a mýdlo a vyvarujte se veškerých rozpouštědel a lihu. Nepoužívejte znečištěné či hrubé látky, jež by mohly změnit vlastnosti filtrů vašich brýlí. Používejte pouze originální příslušenství a náhradní díly.']),
('UCHOVÁNÍ',['Uchovávejte v látkovém nebo pevném pouzdře v suchu a při teplotách v rozmezí od –10°C do +35°C.']),
]
img=Image('/tmp/lux_tab1c.png',width=36*mm,height=36*mm*Hc/453)
for h,ps in T:
    p.append(Paragraph(h,H2))
    for x in ps: p.append(Paragraph(x,B))
    if h.startswith('JAK'):
        img.hAlign='LEFT'; p.append(Spacer(1,2*mm)); p.append(img)
doc=SimpleDocTemplate('/mnt/user-data/outputs/navody/luxottica-slunecni-bryle-navod-cz.pdf',pagesize=A4,leftMargin=18*mm,rightMargin=18*mm,topMargin=16*mm,bottomMargin=14*mm,title='Sluneční brýle – informační poznámka výrobce (CZ)',author='Luxottica Group S.p.A.')
doc.build(p)
