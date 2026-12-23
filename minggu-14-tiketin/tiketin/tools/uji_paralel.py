#!/usr/bin/env python3
"""
Uji rebutan tiket terakhir terhadap server yang sedang berjalan.
Mendaftarkan N customer baru, login, lalu semuanya memesan 1 tiket yang sama pada saat bersamaan.
Harapan: hanya satu pemesanan yang berhasil, stok tidak minus.

Pakai: python3 tools/uji_paralel.py [BASE_URL] [SLUG_ACARA] [NAMA_TIKET] [JUMLAH_PEMBELI]
Catatan: skrip ini membuat akun dan booking uji di database development.
"""
import http.cookiejar
import re
import sys
import threading
import time
import urllib.error
import urllib.parse
import urllib.request

BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://localhost:8083').rstrip('/')
SLUG = sys.argv[2] if len(sys.argv) > 2 else 'pentas-teater-anak-negeri'
JUMLAH = int(sys.argv[4]) if len(sys.argv) > 4 else 8


class Klien:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.buka = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar), NoRedirect())

    def ambil(self, path):
        with self.buka.open(BASE + path) as r:
            return r.read().decode()

    def kirim(self, path, data):
        body = urllib.parse.urlencode(data, doseq=True).encode()
        try:
            r = self.buka.open(urllib.request.Request(BASE + path, data=body))
        except urllib.error.HTTPError as e:
            r = e
        return r.status, r.headers.get('Location', '')

    def token(self, path):
        return re.search(r'name="csrf_test_name" value="([^"]+)"', self.ambil(path)).group(1)


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


def siapkan(n, cap):
    k = Klien()
    email = f'paralel{cap}{n}@uji.test'
    k.kirim('/auth/register', {'csrf_test_name': k.token('/register'), 'name': f'Pembeli Paralel {n}', 'email': email, 'phone': '08120000%04d' % n, 'password': 'Rahasia123', 'password_confirm': 'Rahasia123'})
    k.kirim('/auth/login', {'csrf_test_name': k.token('/login'), 'email': email, 'password': 'Rahasia123'})
    return k


def main():
    cap = int(time.time()) % 100000
    detail = Klien().ambil('/events/' + SLUG)
    nama_tiket = sys.argv[3] if len(sys.argv) > 3 else 'Balkon'
    id_tiket = re.search(r'name="qty\[(\d+)\]"[^>]*aria-label="Jumlah ' + re.escape(nama_tiket), detail).group(1)
    print(f'Acara {SLUG}, tiket {nama_tiket} (id {id_tiket}), {JUMLAH} pembeli serentak')

    klien = [siapkan(i, cap) for i in range(JUMLAH)]
    tokens = [k.token(f'/customer/checkout/{SLUG}?qty%5B{id_tiket}%5D=1') for k in klien]
    siap = threading.Barrier(JUMLAH)
    hasil = [None] * JUMLAH

    def pesan(i):
        data = {'csrf_test_name': tokens[i], 'event_slug': SLUG, f'qty[{id_tiket}]': 1, f'attendees[{id_tiket}][]': f'Peserta {i}',
                'buyer_name': f'Pembeli Paralel {i}', 'buyer_email': f'paralel{cap}{i}@uji.test', 'buyer_phone': '081200001234'}
        siap.wait()  # semua thread berangkat bersamaan
        hasil[i] = klien[i].kirim('/customer/bookings', data)

    benang = [threading.Thread(target=pesan, args=(i,)) for i in range(JUMLAH)]
    [b.start() for b in benang]
    [b.join() for b in benang]

    berhasil = 0
    for i, (status, lokasi) in enumerate(hasil):
        ok = '/customer/bookings/BK' in lokasi
        berhasil += ok
        print(f'  pembeli {i}: HTTP {status} -> {"BERHASIL " + lokasi.rsplit("/", 1)[-1] if ok else "ditolak (stok habis)"}')
    print(f'Berhasil: {berhasil} dari {JUMLAH}')
    print('HASIL: ' + ('LULUS, tidak ada oversell' if berhasil <= 1 else 'GAGAL, terjadi oversell'))
    sys.exit(0 if berhasil <= 1 else 1)


if __name__ == '__main__':
    main()
