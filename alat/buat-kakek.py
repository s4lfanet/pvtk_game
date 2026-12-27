#!/usr/bin/env python3
"""Gambar kakek bertongkat (karya sendiri, bukan aset game) untuk NPC: backend/data/kakek_*.png"""
from pathlib import Path
from PIL import Image, ImageDraw

W, H = 34, 58
OUT = Path(__file__).resolve().parent.parent / 'backend' / 'data'
LINE = (40, 24, 28, 255)
SKIN, SKIN2 = (242, 196, 154, 255), (206, 148, 110, 255)
HAIR, HAIR2 = (244, 244, 236, 255), (184, 190, 200, 255)
WOOD, WOOD2 = (150, 100, 52, 255), (100, 62, 34, 255)


def draw(robe, dark, trim):
    im = Image.new('RGBA', (W, H))
    d = ImageDraw.Draw(im)
    # tongkat di sisi kanan, ujung atas melengkung
    d.line([(27, 14), (28, 52)], fill=WOOD, width=2)
    d.line([(29, 30), (29, 52)], fill=WOOD2)
    d.line([(27, 14), (25, 9), (28, 6), (31, 9), (30, 12)], fill=WOOD, width=2)
    # sepatu
    d.rectangle((9, 51, 14, 54), fill=WOOD2)
    d.rectangle((18, 51, 23, 54), fill=WOOD2)
    # jubah panjang, agak bungkuk
    d.polygon([(10, 27), (21, 27), (25, 34), (25, 51), (7, 51), (7, 36)], fill=robe)
    d.polygon([(19, 29), (25, 34), (25, 51), (19, 51)], fill=dark)
    d.line([(8, 41), (24, 41)], fill=trim, width=2)   # ikat pinggang
    d.line([(14, 42), (12, 46)], fill=trim)            # simpul tali
    d.line([(8, 49), (24, 49)], fill=trim)             # tepi bawah jubah
    # lengan dan tangan memegang tongkat
    d.polygon([(19, 29), (26, 33), (28, 37), (24, 39), (18, 35)], fill=robe)
    d.line([(20, 30), (27, 36)], fill=trim)
    d.rectangle((26, 35, 29, 38), fill=SKIN)
    d.polygon([(9, 29), (7, 38), (9, 43), (12, 37)], fill=dark)
    d.rectangle((8, 43, 10, 45), fill=SKIN2)
    # kepala
    d.ellipse((8, 9, 23, 26), fill=SKIN)
    # rambut putih dan sanggul
    d.ellipse((12, 3, 19, 9), fill=HAIR)
    d.pieslice((7, 7, 24, 23), 180, 360, fill=HAIR)
    d.polygon([(7, 14), (11, 13), (9, 27), (6, 24)], fill=HAIR)
    d.polygon([(21, 13), (24, 15), (24, 24), (22, 25)], fill=HAIR2)
    d.line([(13, 6), (18, 6)], fill=trim)
    # alis, mata, hidung
    d.line([(11, 16), (14, 15)], fill=HAIR2)
    d.line([(17, 15), (20, 16)], fill=HAIR2)
    d.point([(13, 17), (18, 17)], fill=LINE)
    d.line([(15, 18), (16, 19)], fill=SKIN2)
    # kumis dan janggut panjang
    d.polygon([(10, 20), (15, 20), (16, 21), (17, 20), (21, 20), (20, 25), (18, 31), (16, 36), (13, 31), (11, 26)], fill=HAIR)
    d.line([(16, 22), (16, 33)], fill=HAIR2)
    d.line([(12, 23), (14, 30)], fill=HAIR2)
    d.line([(19, 23), (18, 28)], fill=HAIR2)
    # garis tepi
    src = im.copy().load()
    px = im.load()
    for y in range(H):
        for x in range(W):
            if src[x, y][3] == 0 and any(0 <= x + a < W and 0 <= y + b < H and src[x + a, y + b][3] for a, b in ((1, 0), (-1, 0), (0, 1), (0, -1))):
                px[x, y] = LINE
    # bayangan di kaki, di belakang gambar
    base = Image.new('RGBA', (W, H))
    ImageDraw.Draw(base).ellipse((5, 50, 27, 57), fill=(0, 0, 0, 80))
    base.alpha_composite(im)
    return base


if __name__ == '__main__':
    for name, colors in (('coklat', ((142, 108, 62, 255), (106, 76, 44, 255), (214, 176, 84, 255))),
                         ('biru', ((74, 132, 190, 255), (48, 92, 146, 255), (226, 238, 248, 255)))):
        draw(*colors).save(OUT / f'kakek_{name}.png')
