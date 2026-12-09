"""Membuat berkas contoh untuk uji upload (dipanggil otomatis oleh global-setup.js).
Memerlukan Python 3 dan Pillow (pip install pillow)."""
import os, random, sys
from PIL import Image, ImageDraw, ImageFont

out = sys.argv[1]
os.makedirs(out, exist_ok=True)
random.seed(1)
F = "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"

def avatar(path, huruf, warna):
    im = Image.new("RGB", (400, 400), warna)
    d = ImageDraw.Draw(im)
    d.ellipse((90, 60, 310, 280), fill="white")
    d.text((200, 170), huruf, font=ImageFont.truetype(F, 120), fill=warna, anchor="mm")
    im.save(path)

avatar(f"{out}/foto-a.png", "A", "#15803d")
avatar(f"{out}/foto-b.png", "B", "#0b3a82")
avatar(f"{out}/bukti.png", "OK", "#f97316")
# JPEG valid berukuran > 2 MB (derau acak sulit dikompres)
noise = Image.effect_noise((1700, 1700), 90).convert("RGB")
noise.save(f"{out}/foto-besar.jpg", quality=95)
# Skrip PHP yang menyamar sebagai unggahan
with open(f"{out}/uji.php", "w") as f:
    f.write("<?php echo 'tidak boleh berjalan'; ?>\n")
# Berkas PHP dengan ekstensi gambar
with open(f"{out}/palsu.jpg", "w") as f:
    f.write("<?php echo 'palsu'; ?>\n")
print("fixture siap", os.path.getsize(f"{out}/foto-besar.jpg"))
