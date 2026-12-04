# Personalized Tuna Azul waiter cards: puts each card's QR, printed code and waiter name on the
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
src = fitz.open(SRC)
out = fitz.open()
for code, name, branch in cards:
    out.insert_pdf(src, from_page=0, to_page=0)
    out.insert_pdf(src, from_page=1, to_page=1)
    p = out[-1]
    # remove placeholder texts (text only; background image and vectors untouched)
    for r in [(41,77,90,99.5), (20.5,128,52,139), (60,118,114,145)]:
        p.add_redact_annot(fitz.Rect(r), fill=False)
    p.apply_redactions(images=fitz.PDF_REDACT_IMAGE_NONE, graphics=fitz.PDF_REDACT_LINE_ART_NONE, text=fitz.PDF_REDACT_TEXT_REMOVE)
    for fn in ('kaushan','KaushanScript-Regular'),('msemi','Montserrat-SemiBold'),('mbold','Montserrat-Bold'):
        p.insert_font(fontname=fn[0], fontfile=F+fn[1]+'.ttf')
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
    p.insert_text((x,127.7), '¿Sin NFC?', fontname='kaushan', fontsize=7.8, color=(1,1,1))
    p.insert_text((x,135.2), 'Escanea el código', fontname='msemi', fontsize=4.5, color=rgb('d8e6f1'))
    p.insert_text((x,141.4), 'y déjanos tu reseña', fontname='msemi', fontsize=4.5, color=rgb('d8e6f1'))
    p.insert_text((x,152.7), code, fontname='mbold', fontsize=6.2, color=rgb('f08a2c'))
out.save(OUT, garbage=3, deflate=True)
with open(OUT.replace('.pdf','.csv'),'w',newline='',encoding='utf-8-sig') as f:
    wr = csv.writer(f); wr.writerow(['pagina_frente','pagina_reverso','codigo','mesero','sucursal','url_chip'])
    for i,(c,n,b) in enumerate(cards): wr.writerow([2*i+1,2*i+2,c,n,b,f'https://tap.marketingsunflower.com/c/{c}?n'])
d = fitz.open(OUT); print(d.page_count, 'pages')
d[1].get_pixmap(dpi=600).save('preview-back-1.png'); d[9].get_pixmap(dpi=600).save('preview-back-5.png')
