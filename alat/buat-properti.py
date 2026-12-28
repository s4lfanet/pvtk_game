#!/usr/bin/env python3
"""Gambar properti NPC (karya sendiri, bukan aset game): backend/data/prop_*.png
Ditempelkan pada tubuh dari APK: tombak penjaga, ransel pedagang, palu pandai besi, peti, keranjang telur."""
from pathlib import Path
from PIL import Image, ImageDraw

OUT = Path(__file__).resolve().parent.parent / 'backend' / 'data'
LINE = (40, 24, 28, 255)
WOOD, WOOD2, WOOD3 = (158, 108, 58, 255), (108, 68, 36, 255), (198, 148, 88, 255)
IRON, IRON2, IRON3 = (176, 186, 200, 255), (112, 122, 142, 255), (232, 238, 246, 255)
RED, RED2 = (204, 62, 52, 255), (142, 36, 40, 255)
CLOTH, CLOTH2, CLOTH3 = (170, 128, 74, 255), (126, 90, 52, 255), (208, 170, 110, 255)


def outline(im):
    w, h = im.size
    src, px = im.copy().load(), im.load()
    for y in range(h):
        for x in range(w):
            if src[x, y][3] == 0 and any(0 <= x + a < w and 0 <= y + b < h and src[x + a, y + b][3]
                                         for a, b in ((1, 0), (-1, 0), (0, 1), (0, -1))):
                px[x, y] = LINE
    return im


def new(w, h):
    im = Image.new('RGBA', (w, h))
    return im, ImageDraw.Draw(im)


def tombak():
    im, d = new(11, 62)
    d.rectangle((4, 14, 5, 59), fill=WOOD)
    d.line([(6, 15), (6, 59)], fill=WOOD2)
    d.polygon([(5, 1), (8, 8), (6, 13), (4, 13), (2, 8)], fill=IRON)
    d.line([(5, 2), (5, 12)], fill=IRON3)
    d.line([(7, 8), (6, 12)], fill=IRON2)
    d.polygon([(3, 13), (8, 13), (9, 20), (6, 17), (5, 21), (3, 17), (1, 19)], fill=RED)  # rumbai
    d.line([(7, 15), (8, 18)], fill=RED2)
    return outline(im)


def ransel():
    im, d = new(26, 34)
    d.rounded_rectangle((4, 9, 21, 31), 6, fill=CLOTH)
    d.rectangle((16, 13, 21, 28), fill=CLOTH2)
    d.rounded_rectangle((2, 3, 23, 10), 3, fill=RED)          # gulungan tikar di atas
    d.line([(3, 8), (22, 8)], fill=RED2)
    d.line([(8, 3), (8, 10)], fill=CLOTH3)
    d.line([(17, 3), (17, 10)], fill=CLOTH3)
    d.rectangle((7, 17, 14, 24), fill=CLOTH3)                  # saku
    d.line([(7, 19), (14, 19)], fill=CLOTH2)
    d.ellipse((17, 22, 24, 30), fill=IRON2)                    # panci kecil
    d.arc((18, 23, 23, 29), 180, 300, fill=IRON3)
    return outline(im)


def palu():
    im, d = new(20, 26)
    d.line([(5, 23), (12, 8)], fill=WOOD, width=3)
    d.line([(7, 23), (13, 10)], fill=WOOD2)
    d.polygon([(6, 5), (10, 1), (18, 8), (14, 13)], fill=IRON)
    d.polygon([(13, 11), (17, 8), (18, 8), (14, 13)], fill=IRON2)
    d.line([(8, 4), (10, 3)], fill=IRON3)
    d.line([(9, 4), (15, 9)], fill=IRON3)
    return outline(im)


def peti():
    im, d = new(22, 22)
    d.rectangle((2, 6, 19, 20), fill=WOOD)
    d.polygon([(2, 6), (5, 2), (21, 2), (19, 6)], fill=WOOD3)
    d.polygon([(19, 6), (20, 3), (20, 17), (19, 20)], fill=WOOD2)
    d.rectangle((2, 6, 19, 8), fill=WOOD2)
    d.rectangle((2, 18, 19, 20), fill=WOOD2)
    d.line([(4, 17), (17, 9)], fill=WOOD3, width=2)
    d.line([(10, 3), (8, 5)], fill=WOOD2)
    d.line([(15, 3), (13, 5)], fill=WOOD2)
    return outline(im)


def keranjang():
    im, d = new(22, 20)
    d.arc((4, 2, 17, 18), 180, 360, fill=WOOD2, width=2)
    for x, y, color in ((4, 6, (246, 240, 220, 255)), (9, 4, (196, 226, 244, 255)), (13, 6, (248, 214, 200, 255))):
        d.ellipse((x, y, x + 5, y + 7), fill=color)
        d.point((x + 2, y + 2), fill=(255, 255, 255, 255))
    d.polygon([(2, 11), (19, 11), (17, 18), (4, 18)], fill=CLOTH)
    d.line([(2, 11), (19, 11)], fill=CLOTH3, width=2)
    for x in range(5, 18, 3):
        d.line([(x, 13), (x, 17)], fill=CLOTH2)
    return outline(im)


if __name__ == '__main__':
    for name, make in (('tombak', tombak), ('ransel', ransel), ('palu', palu), ('peti', peti), ('keranjang', keranjang)):
        im = make()
        im.save(OUT / f'prop_{name}.png')
        print(name, im.size)
