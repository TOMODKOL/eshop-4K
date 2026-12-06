from PIL import Image as PI
from reportlab.lib.pagesizes import A4
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfbase.pdfmetrics import registerFontFamily
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Image, ListFlowable, ListItem
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.units import mm
from reportlab.lib import colors
F='/mnt/user-data/uploads/hlidac/coi/fonty/'
pdfmetrics.registerFont(TTFont('Screamer',F+'FKScreamer-Upright.ttf'))
pdfmetrics.registerFont(TTFont('Good',F+'GoodSans-Regular.ttf'))
pdfmetrics.registerFont(TTFont('GoodB',F+'GoodSans-Bold.ttf'))
registerFontFamily('Good',normal='Good',bold='GoodB',italic='Good',boldItalic='GoodB')
H=ParagraphStyle('h',fontName='Screamer',fontSize=30,leading=32,spaceAfter=2)
S=ParagraphStyle('s',fontName='Good',fontSize=11,leading=14,textColor=colors.HexColor('#444444'),spaceAfter=4)
FT=ParagraphStyle('f',fontName='Good',fontSize=7.5,leading=10,textColor=colors.HexColor('#666666'))
H2=ParagraphStyle('h2',fontName='GoodB',fontSize=10.5,leading=13,spaceBefore=8,spaceAfter=3)
B=ParagraphStyle('b',fontName='Good',fontSize=10,leading=13.5)
BB=ParagraphStyle('bb',fontName='GoodB',fontSize=10,leading=13.5)
p=[Paragraph('SPORTOVNÍ BRÝLE UVEX',H),
   Paragraph('Návod k použití – česká verze z návodu výrobce',S),
   Paragraph('Výrobce: UVEX SPORTS GmbH & Co. KG, Würzburger Str. 154, 90766 Fürth, Německo. Český text je převzatý beze změn z vícejazyčného návodu výrobce ke sportovním brýlím (Sportbrillen CE, 2023), obrázek pic. 1 z téhož návodu. Prohlášení EU o shodě pro váš výrobek najdete v odkazu u nákupu nebo na www.uvex-sports.com/ce.',FT),
   Spacer(1,2*mm)]
pokyny=['Tyto brýle odpovídají nařízení ES 2016/425 a splňují požadavky EN ISO 12312-1.',
 'Prohlášení EU o shodě podle nařízení 2016/425 je ke stažení na www.uvex-sports.com/ce.',
 'Brýle mají 100% ochranu proti UV záření.',
 'Fototropní filtry jsou označeny pomocí variomatic© / vario / VL. Stupeň propustnosti fototropních skel závisí na teplotě a světelných podmínkách.',
 'Polarizační filtry jsou označeny pomocí polavision© / pola',
 'Skladujte brýle v určeném pouzdře, protože vysoce kvalitní vrstvy, především zrcadlové vrstvy, jsou náchylné k poškrábání. Během skladování chraňte brýle před extrémními teplotními rozdíly.',
 'Před použitím nebo po pádu zkontrolujte, zda nejsou brýle poškozeny a poškozené díly vyměňte za stejné originální díly výrobce.',
 'Zkontrolujte, zda nejsou skla brýlí poškrábaná a znečištěná, protože to výrazně snižuje viditelnost, především v noci.',
 'Čistěte vodou a mýdlem, nepoužívejte znečištěný nebo hrubý hadřík!',
 'Kategorii filtru (pic.1) brýlí najdete na vnitřní straně straničky.']
varovani=['Popis kategorií filtrů (cat.): cat. 0-1: mírně tónované sluneční brýle • cat. 2-3: sluneční brýle k běžnému použití • cat. 4: velmi tmavé sluneční brýle ke zvláštnímu použití, velmi vysoká míra tlumení slunečního záření („nevhodné do silničního provozu“)',
 '„Nevhodné pro použití v dopravě“ pro výrobky s kategorií filtru 4',
 'Tento výrobek není vhodný pro přímé pozorování slunce a nechrání proti umělým zdrojům světla, jako jsou solária',
 '„Nevhodné pro řízení za šera a v noci“ pro výrobky s kategorií filtru 1 až 4',
 'Brýle nejsou vhodné pro použití jako ochrana zraku proti mechanickému riziku']
p.append(Paragraph('POKYNY',H2))
p.append(ListFlowable([ListItem(Paragraph(x,B),leftIndent=10,value='•') for x in pokyny],bulletType='bullet',start='•',leftIndent=10,bulletFontName='Good'))
p.append(Paragraph('⚠ VAROVÁNÍ',H2) if False else Paragraph('VAROVÁNÍ',H2))
p.append(ListFlowable([ListItem(Paragraph(x,BB),leftIndent=10,value='•') for x in varovani],bulletType='bullet',start='•',leftIndent=10,bulletFontName='Good'))
p.append(Spacer(1,5*mm))
w,h=PI.open('/tmp/uvey_pic1.png').size
img=Image('/tmp/uvey_pic1.png',width=150*mm,height=150*mm*h/w); img.hAlign='LEFT'; p.append(img)
SimpleDocTemplate('/mnt/user-data/outputs/navody/uvex-bryle-navod-cz.pdf',pagesize=A4,leftMargin=18*mm,rightMargin=18*mm,topMargin=16*mm,bottomMargin=14*mm,title='Sportovní brýle uvex – návod k použití (CZ)',author='UVEX SPORTS GmbH & Co. KG').build(p)
