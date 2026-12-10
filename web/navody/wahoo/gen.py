"""Generator českých návodů Wahoo pro 4 KLUCI OD KOL (ReportLab, firemní písma)."""
import sys
from reportlab.lib.pagesizes import A4
from reportlab.lib.units import mm
from reportlab.lib import colors
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import (CondPageBreak, BaseDocTemplate, Frame, PageTemplate, Paragraph, Spacer,
                                Table, TableStyle, KeepTogether, ListFlowable, ListItem, Image)
from reportlab.lib.styles import ParagraphStyle
from obsah import NAVODY, SPOLECNE

F = '/home/claude/navody/fonts/'
pdfmetrics.registerFont(TTFont('Screamer', F + 'FKScreamer-Upright.ttf'))
pdfmetrics.registerFont(TTFont('GS', F + 'GoodSans-Regular.ttf'))
pdfmetrics.registerFont(TTFont('GS-B', F + 'GoodSans-Bold.ttf'))
pdfmetrics.registerFont(TTFont('GS-M', F + 'GoodSans-Medium.ttf'))
from reportlab.pdfbase.pdfmetrics import registerFontFamily
registerFontFamily('GS', normal='GS', bold='GS-B', italic='GS', boldItalic='GS-B')

GREY = colors.HexColor('#6b6b6b')
LIGHT = colors.HexColor('#f1f1f1')

st = {
    'title': ParagraphStyle('t', fontName='Screamer', fontSize=40, leading=38, textColor=colors.black),
    'sub': ParagraphStyle('s', fontName='GS-M', fontSize=11.5, leading=15, textColor=GREY, spaceBefore=2),
    'meta': ParagraphStyle('m', fontName='GS', fontSize=7.8, leading=10.2, textColor=GREY, spaceBefore=5),
    'h': ParagraphStyle('h', fontName='GS-B', fontSize=11, leading=14, spaceBefore=9, spaceAfter=3, keepWithNext=1),
    'p': ParagraphStyle('p', fontName='GS', fontSize=9.2, leading=12.6, spaceAfter=3),
    'li': ParagraphStyle('li', fontName='GS', fontSize=9.2, leading=12.4),
    'wt': ParagraphStyle('wt', fontName='GS-B', fontSize=9.6, leading=12.6, spaceAfter=2),
    'cell': ParagraphStyle('c', fontName='GS', fontSize=8.6, leading=11),
    'cellb': ParagraphStyle('cb', fontName='GS-B', fontSize=8.6, leading=11),
    'foot': ParagraphStyle('f', fontName='GS', fontSize=7.8, leading=10.2, textColor=colors.black),
    'footh': ParagraphStyle('fh', fontName='GS-B', fontSize=8, leading=10.4),
}

W, H = A4
M = 16 * mm


def lst(items, ordered=False):
    flow = [ListItem(Paragraph(i, st['li']), leftIndent=12, value=None) for i in items]
    if ordered:
        return ListFlowable(flow, bulletType='1', bulletFontName='GS-B', bulletFontSize=9,
                            leftIndent=14, bulletDedent=14, spaceBefore=1, spaceAfter=4)
    return ListFlowable(flow, bulletType='bullet', start='•', bulletFontName='GS', bulletFontSize=9,
                        leftIndent=11, bulletDedent=10, spaceBefore=1, spaceAfter=4)


def warn(title, items):
    inner = [Paragraph(title, st['wt']), lst(items)]
    t = Table([[inner]], colWidths=[W - 2 * M])
    t.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, -1), LIGHT),
        ('LINEBEFORE', (0, 0), (0, -1), 3, colors.black),
        ('LEFTPADDING', (0, 0), (-1, -1), 9), ('RIGHTPADDING', (0, 0), (-1, -1), 8),
        ('TOPPADDING', (0, 0), (-1, -1), 6), ('BOTTOMPADDING', (0, 0), (-1, -1), 4),
    ]))
    return [Spacer(1, 4), t, Spacer(1, 4)]


def table(rows):
    data = [[Paragraph(a, st['cellb']), Paragraph(b, st['cell'])] for a, b in rows]
    t = Table(data, colWidths=[52 * mm, W - 2 * M - 52 * mm])
    t.setStyle(TableStyle([
        ('LINEBELOW', (0, 0), (-1, -1), 0.4, colors.HexColor('#cfcfcf')),
        ('VALIGN', (0, 0), (-1, -1), 'TOP'),
        ('LEFTPADDING', (0, 0), (-1, -1), 0), ('TOPPADDING', (0, 0), (-1, -1), 3),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 3),
    ]))
    return [t, Spacer(1, 4)]


def page_deco(title):
    def _d(c, doc):
        c.saveState()
        c.setFont('GS', 7.2)
        c.setFillColor(GREY)
        c.drawString(M, 9 * mm, f'{title} – návod k použití (CZ) · 4 KLUCI OD KOL s.r.o. · verze 12/2026')
        c.drawRightString(W - M, 9 * mm, f'{doc.page}')
        c.restoreState()
    return _d


def build(n, out):
    story = []
    logo = Image('/home/claude/navody/logo.png', width=42 * mm, height=42 * mm * 397 / 1749)
    head = Table([[Paragraph(n['nadpis'], st['title']), logo]],
                 colWidths=[W - 2 * M - 46 * mm, 46 * mm])
    head.setStyle(TableStyle([('VALIGN', (0, 0), (-1, -1), 'BOTTOM'), ('ALIGN', (1, 0), (1, 0), 'RIGHT'),
                              ('LEFTPADDING', (0, 0), (-1, -1), 0), ('RIGHTPADDING', (0, 0), (-1, -1), 0),
                              ('BOTTOMPADDING', (0, 0), (-1, -1), 2)]))
    story += [head, Paragraph(n['podtitul'], st['sub']), Paragraph(SPOLECNE['meta'], st['meta']), Spacer(1, 4)]
    for b in n['bloky']:
        k = b[0]
        if k == 'h':
            story.append(CondPageBreak(24 * mm))
            story.append(Paragraph(b[1].upper(), st['h']))
        elif k == 'p':
            story.append(Paragraph(b[1], st['p']))
        elif k == 'ul':
            story.append(lst(b[1]))
        elif k == 'ol':
            story.append(lst(b[1], ordered=True))
        elif k == 'warn':
            story += warn(b[1], b[2])
        elif k == 'tab':
            story += table(b[1])
    # společná patička
    foot = [Paragraph('VÝROBCE, DOVOZCE A ZÁRUKA', st['h'])]
    rows = [('Výrobce', SPOLECNE['vyrobce']), ('Dovozce do ČR a prodejce', SPOLECNE['dovozce']),
            ('Záruka a reklamace', SPOLECNE['zaruka'])]
    if n.get('elektro'):
        rows.append(('Likvidace', SPOLECNE['likvidace']))
    rows.append(('Originální pokyny', n.get('original', SPOLECNE['original'])))
    foot += table(rows)
    story.append(KeepTogether(foot))

    doc = BaseDocTemplate(out, pagesize=A4, leftMargin=M, rightMargin=M, topMargin=14 * mm,
                          bottomMargin=16 * mm, title=n['pdf_title'], author='4 KLUCI OD KOL s.r.o.',
                          subject='Návod k použití (CZ)', creator='4 KLUCI OD KOL s.r.o.')
    fr = Frame(M, 16 * mm, W - 2 * M, H - 30 * mm, id='f', leftPadding=0, rightPadding=0,
               topPadding=0, bottomPadding=0)
    doc.addPageTemplates([PageTemplate(id='p', frames=[fr], onPage=page_deco(n['kratky']))])
    doc.build(story)


if __name__ == '__main__':
    outdir = sys.argv[1]
    for n in NAVODY:
        build(n, f"{outdir}/{n['soubor']}")
        print('OK', n['soubor'])
