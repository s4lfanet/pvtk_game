#!/usr/bin/env python3
"""Membuat paket gambar untuk panel admin dari APK milik sendiri.

Pakai:  python3 alat/buat-gambar.py PVTK_English.apk [gambar-pvtk.json]
Butuh:  Pillow (pip install pillow) dan php.
Hasilnya diunggah lewat panel: Pengaturan > Gambar. Jangan masukkan hasilnya ke repo: gambarnya milik pembuat game.
"""
import base64, gzip, io, json, os, struct, subprocess, sys, zipfile
from PIL import Image

T = Image.Transpose
FLIP = {0: [], 2: [T.FLIP_LEFT_RIGHT], 1: [T.FLIP_TOP_BOTTOM], 3: [T.ROTATE_180], 5: [T.ROTATE_270], 6: [T.ROTATE_90],
        7: [T.TRANSVERSE], 4: [T.TRANSPOSE]}
TURN = {1: 2, 2: 1, 3: 5, 4: 3, 5: 6, 6: 4, 7: 7}                      # Utilities.getTranslate
SPRITE_PACKS = {50, 98, *range(100, 110), *range(120, 140), *range(150, 165), 180}   # isi .pd berupa susunan, bukan gambar


class Apk:
    def __init__(self, path):
        self.zip = zipfile.ZipFile(path)
        self.names = set(self.zip.namelist())
        self.sprites, self.png, self.pieces, self.map = {}, {}, {}, self.pair('map/1')
        self.pieces = self.pair('ani/3')
        for name in sorted(self.names):
            folder, _, file = name.rpartition('/')
            stem, dot, kind = file.partition('.')
            if folder == 'ani' and kind == 'pd' and stem != '3' and int(stem) < 200:
                (self.sprites if int(stem) in SPRITE_PACKS else self.png).update(self.pack(self.read(name)))
            elif folder in ('ani', 'ani/ani2') and kind == 'png' and stem.isdigit():
                self.png[int(stem)] = self.read(name)
        for name in self.names:                                         # ani2 menimpa isi paket
            if name.startswith('ani/ani2/sprite_') and name.endswith('.spr'):
                self.sprites[int(name[16:-4])] = self.read(name)
            elif name.startswith('ani/ani2/') and name.endswith('.fr'):
                self.pieces[int(name[9:-3])] = self.read(name)

    def read(self, name):
        return self.zip.read(name)

    def pair(self, base):
        """.pn = daftar nomor, .pd = isi berurutan dengan panjang di depan."""
        n, d = self.read(base + '.pn'), self.read(base + '.pd')
        out, at = {}, 2
        for i in struct.unpack('>%dH' % struct.unpack('>H', n[:2])[0], n[2:]):
            size = struct.unpack('>H', d[at:at + 2])[0]
            out[i] = d[at + 2:at + 2 + size]
            at += 2 + size
        return out

    @staticmethod
    def pack(d):
        n = struct.unpack('>H', d[:2])[0]
        ids = struct.unpack(f'>{n}H', d[2:2 + 2 * n])
        at = 2 + 2 * n
        m = struct.unpack('>H', d[at:at + 2])[0]
        offs = struct.unpack(f'>{m}H', d[at + 2:at + 2 + 2 * m])
        body = at + 2 + 2 * m
        return {i: d[body + offs[k]:body + offs[k + 1]] for k, i in enumerate(ids)}

    def sheet(self, number):
        """Lembar gambar antarmuka di common/: daftar potongan."""
        f, im = self.read(f'common/{number}.fr'), picture(self.read(f'common/{number}.png'))
        return [im.crop((x, y, x + w, y + h)) for x, y, w, h in (struct.unpack('>4H', f[2 + 9 * k:10 + 9 * k]) for k in range(f[0]))]

    def piece(self, i):
        first = i - ((i - 1) & 3)                                       # empat warna memakai satu daftar potongan
        return self.pieces.get(i) or self.pieces.get(first), self.png.get(i) or self.png.get(first)


def picture(data):
    return Image.open(io.BytesIO(data)).convert('RGBA')


def turn(im, how):
    for step in FLIP[how]:
        im = im.transpose(step)
    return im


def frames(apk, b):
    """GameSprite.fromBytes: kembalikan daftar frame yang sudah digambar dan daftar nomor frame tiap animasi."""
    s = io.BytesIO(b)
    u = lambda: s.read(1)[0]
    i8 = lambda: struct.unpack('b', s.read(1))[0]
    files = {}
    for _ in range(u()):
        key = u()
        cut, png = apk.piece(struct.unpack('>H', s.read(2))[0])
        rows = {cut[1 + 5 * q]: cut[2 + 5 * q:6 + 5 * q] for q in range(cut[0])} if cut else {}
        try:
            files[key] = (picture(png) if png else None, rows)
        except OSError:
            files[key] = (None, rows)
    out = []
    for _ in range(u()):
        canvas = Image.new('RGBA', (400, 400))
        for _ in range(u()):
            key, part, x, y, how = u(), u(), i8(), i8(), TURN.get(u(), 0)
            im, rows = files.get(key, (None, {}))
            box = rows.get(part) or (next(iter(rows.values())) if len(rows) == 1 else None)
            if im is None or not box:
                continue
            q = turn(im.crop((box[0], box[1], box[0] + box[2], box[1] + box[3])), how)
            canvas.alpha_composite(q, (200 + x - q.width // 2, 220 + y - q.height // 2))
        out.append(canvas)
    moves = []
    for _ in range(u()):
        count, moving, _, _ = u(), u(), u(), u()
        row = []
        for _ in range(count):
            row.append(u())
            u()
            if moving == 16:
                s.read(2)
        moves.append(row)
    return out, moves


def still(apk, b):
    f, moves = frames(apk, b)
    return trim(f[moves[0][0]] if moves and moves[0] else f[0])


def ink(im):
    return sum(im.getchannel('A').histogram()[64:])


def trim(im):
    box = im.getchannel('A').getbbox()
    return im.crop(box) if box else None


def draw_map(apk, data):
    b = io.BytesIO(gzip.decompress(data))
    u = lambda f: struct.unpack('>' + f, b.read(struct.calcsize('>' + f)))
    b.read(u('H')[0])
    w, h = u('BB')
    pics = [picture(apk.map[u('hB')[0]]) for _ in range(u('B')[0])]
    _, kinds = u('BB')
    tiles = []
    for _ in range(kinds):
        i, _, c, r = u('BBBB')
        tiles += [(i, j % c * 24, j // c * 24) for j in range(c * r)]
    u('%di' % u('B')[0])
    pad = 200
    cv = Image.new('RGBA', (w * 24 + 2 * pad, h * 24 + 2 * pad))
    for _ in range(u('B')[0]):
        kind = u('B')[0]
        if kind == 2:
            for y in range(h):
                for x in range(w):
                    i, sx, sy = tiles[u('B')[0]]
                    cv.paste(pics[i].crop((sx, sy, sx + 24, sy + 24)), (pad + x * 24, pad + y * 24))
        elif kind == 3:
            for _ in range(u('h')[0]):
                x, y, i, how = u('hhBb')
                cv.alpha_composite(turn(pics[i], how), (pad + x, pad + y))
        else:
            u('B')
            for x, y, i, how in sorted((u('hhBb') for _ in range(u('h')[0])), key=lambda q: q[1]):
                im = turn(pics[i], how)
                cv.alpha_composite(im, (pad + x - im.width // 2, pad + y - im.height))
    return cv.crop((pad, pad, pad + w * 24, pad + h * 24)).convert('RGB')


def main():
    if len(sys.argv) < 2:
        sys.exit(__doc__)
    apk = Apk(sys.argv[1])
    info = json.loads(subprocess.check_output(['php', os.path.join(os.path.dirname(os.path.abspath(__file__)), 'data-gambar.php')]))
    out, empty = {}, []

    def add(key, im, **how):
        if im is None or 0 in im.size:
            empty.append(key)
            return
        o = io.BytesIO()
        im.save(o, **(how or {'format': 'PNG', 'optimize': True}))
        out[key] = base64.b64encode(o.getvalue()).decode()

    for i, im in enumerate(apk.sheet(1)):
        add(f'barang/{i}', im)
    for i in range(5):
        add(f'kualitas/{i}', picture(apk.read(f'common/ic{i}.png')))
    for i, im in enumerate(apk.sheet(10)):
        add(f'status/{i}', im)
    for i in sorted(apk.sprites):
        if 500 <= i < 600:
            add(f'makhluk/{i}', still(apk, apk.sprites[i]))
        elif 1300 <= i < 1400:                                          # efek skill: frame yang paling terlihat
            add(f'efek/{i}', trim(max(frames(apk, apk.sprites[i])[0], key=ink)))
    for kind in ('npc', 'musuh'):
        for i, b in info[kind].items():
            add(f'{kind}/{i}', still(apk, base64.b64decode(b)))
    for i, b in info['peta'].items():
        add(f'peta/{i}', draw_map(apk, base64.b64decode(b)), format='WEBP', quality=80)
    target = sys.argv[2] if len(sys.argv) > 2 else 'gambar-pvtk.json'
    with open(target, 'w') as f:
        json.dump({'versi': 1, 'gambar': out}, f, separators=(',', ':'))
    print(f'{len(out)} gambar, {os.path.getsize(target) // 1024} KB -> {target}')
    if empty:
        print('Kosong di APK:', ', '.join(empty))


if __name__ == "__main__":
    main()
