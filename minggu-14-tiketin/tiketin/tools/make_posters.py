#!/usr/bin/env python3
"""
Membuat poster acara contoh (JPG 1200 x 675) buatan sendiri dengan Pillow.
Rencana dibaca dari STDIN (JSON dari tools/dump_posters.php). Tidak memakai gambar dari internet.
Keluaran: public/uploads/posters/seed-<slug>.jpg
"""
import json
import math
import os
import sys

from PIL import Image, ImageDraw, ImageFont

OUT = os.path.join(os.path.dirname(__file__), '..', 'public', 'uploads', 'posters')
FB = '/usr/share/fonts/truetype/noto/NotoSans-Bold.ttf'
FR = '/usr/share/fonts/truetype/noto/NotoSans-Regular.ttf'
W, H = 1200, 675
# palet hangat: marun, anggur, cokelat, merah bata (tanpa biru)
PALET = [
    ((122, 31, 43), (60, 12, 22)), ((140, 40, 60), (70, 18, 40)), ((110, 45, 30), (55, 22, 16)),
    ((150, 50, 38), (80, 22, 20)), ((100, 25, 55), (50, 12, 32)), ((128, 38, 38), (66, 16, 22)),
]
EMAS = (201, 162, 39)
KREM = (251, 243, 228)


def font(path, size):
    try:
        return ImageFont.truetype(path, size)
    except OSError:
        return ImageFont.load_default(size)


def mix(a, b, t):
    return tuple(int(a[i] + (b[i] - a[i]) * t) for i in range(3))


def gradient(c1, c2):
    img = Image.new('RGB', (W, H), c1)
    d = ImageDraw.Draw(img)
    for y in range(H):
        d.line([(0, y), (W, y)], fill=mix(c1, c2, y / H))
    return img


def wrap(d, teks, fnt, lebar):
    kata, baris, cur = teks.split(), [], ''
    for k in kata:
        t = (cur + ' ' + k).strip()
        if d.textlength(t, font=fnt) <= lebar:
            cur = t
        else:
            baris.append(cur)
            cur = k
    if cur:
        baris.append(cur)
    return baris


def hiasan(d, gaya, warna):
    terang = mix(warna, (255, 255, 255), 0.18)
    if gaya == 0:    # lingkaran konsentris
        for r in range(120, 700, 70):
            d.ellipse((W - 160 - r, -160 - r, W - 160 + r, -160 + r), outline=EMAS + (90,), width=3)
    elif gaya == 1:  # garis diagonal
        for x in range(-H, W, 70):
            d.line([(x, H), (x + H, 0)], fill=terang + (120,), width=10)
    else:            # titik-titik
        for gx in range(20, W, 56):
            for gy in range(20, H, 56):
                d.ellipse((gx - 5, gy - 5, gx + 5, gy + 5), fill=terang + (140,))


def render(berkas, judul, kategori, kota, tanggal, nomor):
    c1, c2 = PALET[nomor % len(PALET)]
    img = gradient(c1, c2).convert('RGBA')
    lap = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(lap)
    hiasan(d, nomor % 3, c1)
    img = Image.alpha_composite(img, lap)
    d = ImageDraw.Draw(img)
    # kartu krem berbentuk tiket dengan lekukan dan garis perforasi
    x0, y0, x1, y1 = 90, 110, 1110, 565
    d.rounded_rectangle((x0, y0, x1, y1), radius=36, fill=KREM + (250,))
    for cy in (y0, y1):
        d.ellipse((x1 - 300 - 24, cy - 24, x1 - 300 + 24, cy + 24), fill=mix(c1, c2, 0.5))
    for y in range(y0 + 34, y1 - 20, 22):
        d.line([(x1 - 300, y), (x1 - 300, y + 10)], fill=EMAS, width=4)
    fk, fj, fs, fb = font(FB, 26), font(FB, 58), font(FR, 30), font(FB, 22)
    d.text((x0 + 50, y0 + 44), kategori.upper(), font=fk, fill=EMAS)
    y = y0 + 100
    for baris in wrap(d, judul, fj, x1 - 300 - x0 - 110)[:3]:
        d.text((x0 + 50, y), baris, font=fj, fill=(60, 12, 22))
        y += 72
    # tanggal sengaja tidak dicetak di poster: data acara berubah, poster tidak
    d.text((x0 + 50, y1 - 84), kota, font=fs, fill=(90, 70, 70))
    # bagian kanan: cap TIKETIN
    cx = x1 - 150
    d.ellipse((cx - 70, 270, cx + 70, 410), outline=EMAS, width=6)
    d.text((cx, 340), 'TIKETIN', font=fb, fill=(122, 31, 43), anchor='mm')
    d.text((cx, 470), 'ADMIT ONE', font=fk, fill=(122, 31, 43), anchor='mm')
    os.makedirs(OUT, exist_ok=True)
    img.convert('RGB').save(os.path.join(OUT, berkas), 'JPEG', quality=88, optimize=True)


def main():
    rencana = json.load(sys.stdin)
    for baris in rencana:
        render(*baris)
    print(f'{len(rencana)} poster dibuat di {os.path.abspath(OUT)}')


if __name__ == '__main__':
    main()
