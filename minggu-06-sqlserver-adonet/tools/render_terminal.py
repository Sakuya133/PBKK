#!/usr/bin/env python3
"""Merender file teks output sqlcmd menjadi PNG bergaya terminal gelap (Pillow).

Penggunaan: python3 tools/render_terminal.py <input.txt> <output.png>
Baris pertama berisi perintah; baris berawalan "> " adalah query yang dijalankan.
Isi output tidak diubah, hanya baris yang terlalu panjang dibungkus.
"""
import sys
import textwrap
from PIL import Image, ImageDraw, ImageFont

FONT_PATHS = [
    "/usr/share/fonts/truetype/dejavu/DejaVuSansMono.ttf",
    "/usr/share/fonts/truetype/noto/NotoSansMono-Regular.ttf",
]
UKURAN = 15
LEBAR_MAKS_KARAKTER = 200
PAD = 18
BG = (24, 28, 36)
WARNA_PERINTAH = (126, 231, 135)   # hijau
WARNA_QUERY = (121, 192, 255)      # biru
WARNA_OUTPUT = (222, 226, 233)     # putih
WARNA_HEADER_KOLOM = (255, 214, 102)  # kuning untuk garis ---


def muat_font():
    for p in FONT_PATHS:
        try:
            return ImageFont.truetype(p, UKURAN)
        except OSError:
            continue
    raise SystemExit("Font monospace tidak ditemukan")


def bungkus(baris):
    if len(baris) <= LEBAR_MAKS_KARAKTER:
        return [baris]
    return textwrap.wrap(baris, LEBAR_MAKS_KARAKTER, subsequent_indent="    ",
                         break_long_words=True, replace_whitespace=False)


def main(src, dst):
    teks = open(src, encoding="utf-8").read().expandtabs(4).rstrip("\n").split("\n")
    font = muat_font()
    tinggi_baris = UKURAN + 5
    lebar_char = font.getlength("M")

    baris_tampil = []  # (teks, warna)
    for i, b in enumerate(teks):
        if i == 0:
            warna = WARNA_PERINTAH
        elif b.startswith("> "):
            warna = WARNA_QUERY
        elif set(b.replace("|", "").strip()) == {"-"} and b.strip():
            warna = WARNA_HEADER_KOLOM
        else:
            warna = WARNA_OUTPUT
        for potong in bungkus(b):
            baris_tampil.append((potong, warna))

    maks = max((len(t) for t, _ in baris_tampil), default=40)
    lebar = int(maks * lebar_char) + PAD * 2
    lebar = max(lebar, 760)
    tinggi = len(baris_tampil) * tinggi_baris + PAD * 2 + 30

    img = Image.new("RGB", (lebar, tinggi), BG)
    d = ImageDraw.Draw(img)
    # Bar judul bergaya terminal
    d.rectangle([0, 0, lebar, 30], fill=(40, 46, 58))
    for k, w in enumerate(((255, 95, 86), (255, 189, 46), (39, 201, 63))):
        d.ellipse([12 + k * 22, 9, 24 + k * 22, 21], fill=w)
    d.text((100, 7), "sqlcmd - StudentRegistrationDB", font=font, fill=(160, 168, 180))

    y = 30 + PAD
    for t, w in baris_tampil:
        d.text((PAD, y), t, font=font, fill=w)
        y += tinggi_baris
    img.save(dst)


if __name__ == "__main__":
    if len(sys.argv) != 3:
        raise SystemExit(__doc__)
    main(sys.argv[1], sys.argv[2])
