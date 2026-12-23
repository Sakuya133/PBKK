#!/usr/bin/env python3
"""
Membuat gambar produk contoh (JPG) dan thumbnail-nya, sepenuhnya buatan sendiri
dengan Pillow (bukan dari internet). Rencana gambar dibaca dari STDIN (JSON dari
tools/dump_image_plan.php):

    docker compose exec -T php php tools/dump_image_plan.php | python3 tools/make_images.py

Keluaran: public/uploads/products/seed-<slug>-<n>.jpg (1200 x 900, JPEG) dan
thumb_seed-<slug>-<n>.jpg (400 x 400, potong tengah), sama seperti hasil pemrosesan unggahan.
"""
import json
import os
import sys

from PIL import Image, ImageDraw, ImageFont

OUT = os.path.join(os.path.dirname(__file__), '..', 'public', 'uploads', 'products')
FONT_B = '/usr/share/fonts/truetype/noto/NotoSans-Bold.ttf'
FONT_R = '/usr/share/fonts/truetype/noto/NotoSans-Regular.ttf'
W, H = 1200, 900


def hex_rgb(h):
    h = h.lstrip('#')
    return tuple(int(h[i:i + 2], 16) for i in (0, 2, 4))


def mix(a, b, t):
    return tuple(int(a[i] + (b[i] - a[i]) * t) for i in range(3))


def font(path, size):
    try:
        return ImageFont.truetype(path, size)
    except OSError:
        return ImageFont.load_default(size)


def gradient(c1, c2):
    img = Image.new('RGB', (W, H), c1)
    px = ImageDraw.Draw(img)
    for y in range(H):
        px.line([(0, y), (W, y)], fill=mix(c1, c2, y / H))
    return img


def wrap(draw, text, fnt, maxw):
    words, lines, cur = text.split(), [], ''
    for w in words:
        t = (cur + ' ' + w).strip()
        if draw.textlength(t, font=fnt) <= maxw:
            cur = t
        else:
            lines.append(cur)
            cur = w
    if cur:
        lines.append(cur)
    return lines


def decorate(d, base, variant):
    light = mix(base, (255, 255, 255), 0.35)
    dark = mix(base, (0, 0, 0), 0.30)
    if variant == 1:
        d.ellipse((760, -140, 1340, 440), fill=light)
        d.ellipse((-160, 560, 380, 1100), fill=dark)
    elif variant == 2:
        for i in range(-3, 9):
            x = i * 190
            d.polygon([(x, 0), (x + 90, 0), (x - 210, H), (x - 300, H)], fill=light if i % 2 else dark)
    else:
        for gx in range(0, W + 1, 80):
            for gy in range(0, H + 1, 80):
                d.ellipse((gx - 6, gy - 6, gx + 6, gy + 6), fill=light)
        d.rectangle((0, H - 130, W, H), fill=dark)


def render(berkas, nama, kategori, warna, variasi, jumlah):
    base = hex_rgb(warna)
    img = gradient(mix(base, (255, 255, 255), 0.15), mix(base, (0, 0, 0), 0.25))
    d = ImageDraw.Draw(img, 'RGBA')
    decorate(d, base, variasi)
    d.rounded_rectangle((150, 190, 1050, 710), radius=48, fill=(251, 248, 241, 238))
    d.rounded_rectangle((150, 190, 170, 710), radius=10, fill=base)
    fk, fn, fs = font(FONT_B, 34), font(FONT_B, 72), font(FONT_R, 32)
    d.text((215, 235), kategori.upper(), font=fk, fill=mix(base, (0, 0, 0), 0.2))
    y = 310
    for line in wrap(d, nama, fn, 780)[:3]:
        d.text((215, y), line, font=fn, fill=(28, 42, 36))
        y += 92
    d.text((215, 640), f'Foto contoh {variasi} dari {jumlah}  |  ShopEase', font=fs, fill=(90, 100, 94))
    os.makedirs(OUT, exist_ok=True)
    img.save(os.path.join(OUT, berkas), 'JPEG', quality=88, optimize=True)
    # thumbnail: potong tengah menjadi persegi 400 px
    side = min(W, H)
    left = (W - side) // 2
    thumb = img.crop((left, 0, left + side, side)).resize((400, 400), Image.LANCZOS)
    thumb.save(os.path.join(OUT, 'thumb_' + berkas), 'JPEG', quality=85, optimize=True)


def main():
    plan = json.load(sys.stdin)
    for row in plan:
        render(*row)
    print(f'{len(plan)} gambar dan thumbnail dibuat di {os.path.abspath(OUT)}')


if __name__ == '__main__':
    main()
