# Personalized Tuna Azul waiter cards (Spanish + English wording): puts each card's QR, printed code and waiter name on the
# designer's card PDF (page 1 front, page 2 back with "Nombre" + QR placeholder).
# Usage (needs pymupdf; fonts KaushanScript-Regular, Montserrat-SemiBold/Bold .ttf in ./fonts/):
#   python scripts/personalize-cards.py "Imprenta/Tuna Azul - Tarjeta tap 4x7.pdf" <qr-svg-dir> <out.pdf>
# Edit the `cards` list (code, waiter, branch). Verify every QR by decoding the output before printing.
import pymupdf as fitz, sys, os, csv
SRC, QRDIR, OUT = sys.argv[1], sys.argv[2], sys.argv[3]
F = 'fonts/'
cards = [  # (code, waiter, branch) in list order
 ('38QM5A','Armando','Olas Altas'),('3BVZKE','Enrique','Olas Altas'),('3EHYK5','Alfredo','Olas Altas'),
 ('6RFJQ5','Edwin','Olas Altas'),('7AHCBF','Jesús','Olas Altas'),('8P8CDD','Anuar','Olas Altas'),
 ('9WEDYF','Luis','Olas Altas'),('ASWYUT','Diego','Versalles'),('FU9NUQ','America','Versalles'),
 ('GS9SRS','Andrea','Versalles')]
rgb = lambda h: tuple(int(h[i:i+2],16)/255 for i in (0,2,4))
EN = rgb('a9c4dc')  # English lines: same fonts, softer light blue, smaller than the Spanish
FONTS = {'kaushan':'KaushanScript-Regular','msemi':'Montserrat-SemiBold','mbold':'Montserrat-Bold'}
FOBJ = {k: fitz.Font(fontfile=F+v+'.ttf') for k,v in FONTS.items()}
def add_fonts(p):
    for k,v in FONTS.items(): p.insert_font(fontname=k, fontfile=F+v+'.ttf')
def centred(p, y, text, font, size, color, track=0.0, cx=65.04):
    # centre on the card (cx) with optional letter spacing (track, in pt), like the designer's caps lines
    f = FOBJ[font]
    w = sum(f.text_length(c, size) for c in text) + track*(len(text)-1)
    x = cx - w/2
    if not track:
        p.insert_text((x,y), text, fontname=font, fontsize=size, color=color); return
    for c in text:
        p.insert_text((x,y), c, fontname=font, fontsize=size, color=color)
        x += f.text_length(c, size) + track
src = fitz.open(SRC)
out = fitz.open()
for code, name, branch in cards:
    out.insert_pdf(src, from_page=0, to_page=0)
    f = out[-1]; add_fonts(f)
    centred(f, 113.6, 'Rate us and leave a review', 'kaushan', 7.6, EN)
    centred(f, 176.2, 'TAP YOUR PHONE', 'mbold', 4.3, EN, track=0.75)
    out.insert_pdf(src, from_page=1, to_page=1)
    p = out[-1]
    # remove placeholder texts (text only; background image and vectors untouched)
    for r in [(41,77,90,99.5), (20.5,128,52,139), (60,118,114,145), (40,63.5,89,70.5), (31,172,99,187)]:
        p.add_redact_annot(fitz.Rect(r), fill=False)
    p.apply_redactions(images=fitz.PDF_REDACT_IMAGE_NONE, graphics=fitz.PDF_REDACT_LINE_ART_NONE, text=fitz.PDF_REDACT_TEXT_REMOVE)
    for fn in ('kaushan','KaushanScript-Regular'),('msemi','Montserrat-SemiBold'),('mbold','Montserrat-Bold'):
        p.insert_font(fontname=fn[0], fontfile=F+fn[1]+'.ttf')
    # header: Spanish, English underneath
    centred(p, 67.6, 'TE ATENDIÓ', 'mbold', 5.3, (1,1,1), track=1.35)
    centred(p, 73.6, 'YOUR SERVER', 'mbold', 3.7, EN, track=0.85)
    # name, centred on the underline
    k = fitz.Font(fontfile=F+'KaushanScript-Regular.ttf')
    size = 14.82
    w = k.text_length(name, size)
    if w > 90: size *= 90/w; w = 90
    p.insert_text((65.55 - w/2, 94.5), name, fontname='kaushan', fontsize=size, color=rgb('10263f'))
    # enlarged white QR box (16.6 mm) with the QR, 2-module quiet zone inside the box
    box = fitz.Rect(16, 112, 63, 159)
    p.draw_rect(box, color=None, fill=(1,1,1), radius=0.09)
    svg = open(os.path.join(QRDIR, code+'.svg'), encoding='utf-8').read().replace('viewBox="0 0 41 41"','viewBox="2 2 37 37"')
    qr = fitz.open(stream=svg.encode(), filetype='svg'); qrpdf = fitz.open('pdf', qr.convert_to_pdf())
    p.show_pdf_page(box + (0.5,0.5,-0.5,-0.5), qrpdf, 0)
    # text column, re-set to fit next to the bigger box
    x = 67
    p.insert_text((x,121.2), '¿Sin NFC?', fontname='kaushan', fontsize=7.4, color=(1,1,1))
    p.insert_text((x,127.6), 'Escanea el código', fontname='msemi', fontsize=4.3, color=rgb('d8e6f1'))
    p.insert_text((x,132.9), 'y déjanos tu reseña', fontname='msemi', fontsize=4.3, color=rgb('d8e6f1'))
    p.insert_text((x,140.4), 'No NFC? Scan the code', fontname='msemi', fontsize=3.75, color=EN)
    p.insert_text((x,145.2), 'to leave a review', fontname='msemi', fontsize=3.75, color=EN)
    p.insert_text((x,155.0), code, fontname='mbold', fontsize=6.2, color=rgb('f08a2c'))
    # thank-you: Spanish two lines, English underneath
    centred(p, 172.3, '¡GRACIAS', 'mbold', 5.6, (1,1,1), track=1.2)
    centred(p, 179.6, 'POR VISITARNOS!', 'mbold', 5.6, (1,1,1), track=1.2)
    centred(p, 186.4, 'THANK YOU FOR VISITING!', 'mbold', 3.7, EN, track=0.7)
out.save(OUT, garbage=3, deflate=True)
with open(OUT.replace('.pdf','.csv'),'w',newline='',encoding='utf-8-sig') as f:
    wr = csv.writer(f); wr.writerow(['pagina_frente','pagina_reverso','codigo','mesero','sucursal','url_chip'])
    for i,(c,n,b) in enumerate(cards): wr.writerow([2*i+1,2*i+2,c,n,b,f'https://tap.marketingsunflower.com/c/{c}?n'])
d = fitz.open(OUT); print(d.page_count, 'pages')
d[0].get_pixmap(dpi=400).save('preview-front.png'); d[1].get_pixmap(dpi=400).save('preview-back-1.png'); d[17].get_pixmap(dpi=400).save('preview-back-9.png')
