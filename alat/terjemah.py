#!/usr/bin/env python3
"""Lengkapi terjemahan Inggris di assets/dict_en.txt. Pakai: terjemah.py <dict_en.txt>"""
import sys

# teks asli (kunci) -> Inggris; terjemahan buatan sendiri
NAMA = {
    "PHỤNG THIÊN": "Fengtian",
    "Chín Tầng Mây": "Nine Heavens",
    "Kỳ Thương": "Rare Merchant",
    "Tuyệt Vô Thần": "Jue Wushen",
}

with open(sys.argv[1], "rb") as f:
    baris = f.read().split(b"\n")
n = 0
for i, b in enumerate(baris):
    akhir = b"\r" if b.endswith(b"\r") else b""
    p = b.rstrip(b"\r").split(b"\t")
    if len(p) < 3 or p[0] != b"T":
        continue
    kunci = p[1].decode("utf-8", "replace").strip('"')
    lama = p[2]
    if kunci in NAMA:
        q = b'"' if lama.startswith(b'"') else b""
        p[2] = q + NAMA[kunci].encode() + q
    else:
        p[2] = lama.replace("天下王".encode(), b"World King")
    if p[2] != lama:
        baris[i] = b"\t".join(p) + akhir
        n += 1
with open(sys.argv[1], "wb") as f:
    f.write(b"\n".join(baris))
print(f"Terjemahan dilengkapi: {n} baris")
