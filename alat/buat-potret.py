#!/usr/bin/env python3
"""Membuat potret pet (tx_<nomor penampilan>.png) dari sprite di APK milik sendiri.

Pakai:  python3 alat/buat-potret.py PVTK_English.apk <folder-hasil>
Butuh:  Pillow. Dipanggil oleh patch-apk.sh; hasilnya jangan dimasukkan ke repo.
"""
import importlib.util, os, sys
from PIL import Image

spec = importlib.util.spec_from_file_location('gambar', os.path.join(os.path.dirname(os.path.abspath(__file__)), 'buat-gambar.py'))
g = importlib.util.module_from_spec(spec)
spec.loader.exec_module(g)
SIZE = 30  # ukuran kotak potret di layar game


def main():
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    apk, out, made = g.Apk(sys.argv[1]), sys.argv[2], 0
    os.makedirs(out, exist_ok=True)
    for i in sorted(apk.sprites):
        if not 500 <= i < 600:
            continue
        im = g.still(apk, apk.sprites[i])
        if im is None:
            continue
        if im.height > im.width:                      # ambil bagian atas (kepala)
            im = g.trim(im.crop((0, 0, im.width, im.width))) or im
        im.thumbnail((SIZE, SIZE), Image.Resampling.LANCZOS)
        im.save(os.path.join(out, f'tx_{i - 499}.png'))  # nomor penampilan pet = nomor sprite - 499
        made += 1
    if not made:
        sys.exit('Tidak ada sprite pet di APK')
    print(f'{made} potret pet -> {out}')


main()
