const { test } = require('@playwright/test');
const { resetDb, shot, gambarSiap, csrf, FIX, expect } = require('../helpers');

const T = '/toko';
test.describe.configure({ mode: 'serial' });

// Satu browser context dipakai bersama agar session (keranjang dan login) berlanjut antar langkah.
let context, page;
test.beforeAll(async ({ browser }) => {
  resetDb('toko');
  context = await browser.newContext();
  page = await context.newPage();
});
test.afterAll(async () => { await context.close(); });

async function login(page, email, pass, reset = true) {
  if (reset) { await context.clearCookies(); }
  await page.goto(`${T}/login`);
  await page.fill('#email', email);
  await page.fill('#password', pass);
  await page.click('#btn-login');
}
async function tambah(page, slug, qty) {
  await page.goto(`${T}/produk/${slug}`);
  await page.fill('#qty', String(qty));
  await page.click('#btn-keranjang');
  await expect(page.locator('#flash-ok')).toContainText('ditambahkan ke keranjang');
}
const angka = (t) => parseInt(String(t).replace(/[^0-9]/g, ''), 10);

test('katalog: kategori, produk, dan gambar', async () => {
  await page.goto(`${T}/`);
  await expect(page.locator('#grid-produk .prod-card')).toHaveCount(12);
  await expect(page.locator('.pagination')).toBeVisible();
  await gambarSiap(page);
  await shot(page, 't01-katalog', true);
});

test('filter kategori, pencarian, dan urut harga', async () => {
  await page.goto(`${T}/`);
  await page.getByRole('link', { name: 'Sensor', exact: true }).click();
  await expect(page.locator('#grid-produk .prod-card')).toHaveCount(5);
  await page.selectOption('#urut', 'harga_desc');
  await page.waitForURL(/urut=harga_desc/);
  const harga = (await page.locator('#grid-produk .price').allTextContents()).map(angka);
  expect(harga).toEqual([...harga].sort((a, b) => b - a));
  await page.goto(`${T}/katalog?q=esp&urut=harga_asc`);
  await expect(page.locator('#grid-produk .prod-card')).toHaveCount(2);
  await expect(page.locator('h2')).toContainText('Hasil pencarian "esp"');
  await gambarSiap(page);
  await shot(page, 't02-filter-cari');
});

test('detail produk', async () => {
  await page.goto(`${T}/produk/esp32-devkit-v1`);
  await expect(page.locator('h1')).toHaveText('ESP32 DevKit V1');
  await expect(page.locator('#harga')).toHaveText('Rp 85.000');
  await expect(page.locator('.spec-table')).toContainText('Dual-core');
  await gambarSiap(page);
  await shot(page, 't03-detail');
});

test('keranjang: tambah, ubah qty, hapus', async () => {
  await tambah(page, 'esp32-devkit-v1', 2);
  await tambah(page, 'dht22', 1);
  await tambah(page, 'hc-sr04', 1);
  await page.goto(`${T}/keranjang`);
  await expect(page.locator('#tabel-keranjang tbody tr')).toHaveCount(3);
  await expect(page.locator('#subtotal')).toHaveText('Rp 243.000');   // 2x85.000 + 55.000 + 18.000
  await page.locator('#tabel-keranjang tr', { hasText: 'Ultrasonik' }).getByRole('button', { name: 'Ubah' }).click({ trial: true });
  await page.locator('#tabel-keranjang tr', { hasText: 'Ultrasonik' }).locator('button[aria-label=Hapus]').click();
  await expect(page.locator('#tabel-keranjang tbody tr')).toHaveCount(2);
  await expect(page.locator('#subtotal')).toHaveText('Rp 225.000');
  await gambarSiap(page);
  await shot(page, 't04-keranjang');
});

test('checkout memerlukan login lalu kembali ke checkout', async () => {
  await page.goto(`${T}/keranjang`);
  await page.click('#btn-checkout');
  await expect(page).toHaveURL(`${T}/login`);
  expect((await page.request.post(`${T}/login`, { form: { email: 'rina@kios.test', password: 'Toko#2026' } })).status()).toBe(403);
  await login(page, 'rina@kios.test', 'Toko#2026', false);
  await expect(page).toHaveURL(`${T}/checkout`);                         // keranjang tamu ikut terbawa
  await expect(page.locator('#form-checkout')).toBeVisible();
  await page.selectOption('#kurir', 'J&T Express');
  await expect(page.locator('#ongkir')).toHaveText('Rp 18.000');
  await expect(page.locator('#total')).toHaveText('Rp 243.000');          // 225.000 + 18.000
  await page.fill('#alamat', 'Jl. Dharmawangsa No. 8, Surabaya');
  await gambarSiap(page);
  await shot(page, 't05-checkout', true);
  // alamat kosong ditolak oleh validasi server
  await page.fill('#alamat', '');
  await page.click('#btn-buat-pesanan');
  await expect(page.getByText('Alamat wajib diisi.')).toBeVisible();
});

test('stok kurang ditolak server', async () => {
  await login(page, 'rina@kios.test', 'Toko#2026');
  // keranjang baru berisi Raspberry Pi Pico W (stok 2) sejumlah 5; data keranjang tidak dipercaya
  await page.goto(`${T}/keranjang`);
  for (const b of await page.locator('#tabel-keranjang button[aria-label=Hapus]').all()) { await page.locator('#tabel-keranjang button[aria-label=Hapus]').first().click(); }
  await tambah(page, 'raspberry-pi-pico-w', 5);
  await page.goto(`${T}/keranjang`);
  await expect(page.locator('#tabel-keranjang')).toContainText('Stok tersisa 2');
  await page.goto(`${T}/checkout`);
  await page.fill('#alamat', 'Jl. Dharmawangsa No. 8, Surabaya');
  await page.click('#btn-buat-pesanan');
  await expect(page).toHaveURL(`${T}/keranjang`);
  await expect(page.locator('#flash-err')).toContainText('Stok Raspberry Pi Pico W tidak mencukupi. Diminta 5, tersisa 2.');
  await gambarSiap(page);
  await shot(page, 't06-stok-kurang-ditolak');
  // tidak ada pesanan yang terbentuk dan stok tetap 2
  await page.goto(`${T}/pesanan`);
  await expect(page.locator('#tabel-pesanan tbody tr')).toHaveCount(4);   // hanya 4 pesanan seed milik Rina
  await page.goto(`${T}/produk/raspberry-pi-pico-w`);
  await expect(page.locator('#stok')).toHaveText('2');
});

test('pesanan berhasil: stok berkurang dan harga disalin', async () => {
  await login(page, 'rina@kios.test', 'Toko#2026');
  await page.goto(`${T}/keranjang`);
  for (const b of await page.locator('#tabel-keranjang button[aria-label=Hapus]').all()) { await page.locator('#tabel-keranjang button[aria-label=Hapus]').first().click(); }
  await tambah(page, 'esp32-devkit-v1', 2);
  await tambah(page, 'dht22', 1);
  await page.goto(`${T}/checkout`);
  await page.selectOption('#kurir', 'JNE Reguler');
  await page.fill('#alamat', 'Jl. Dharmawangsa No. 8, Surabaya');
  await page.click('#btn-buat-pesanan');
  await expect(page.locator('#flash-ok')).toContainText('Pesanan berhasil dibuat');
  await expect(page.locator('#tabel-item')).toContainText('ESP32 DevKit V1');
  await expect(page.locator('#tabel-item tfoot')).toContainText('Rp 240.000');   // 170.000 + 55.000 + 15.000
  await page.goto(`${T}/produk/esp32-devkit-v1`);
  await expect(page.locator('#stok')).toHaveText('38');                           // 40 - 2
  await page.goto(`${T}/pesanan`);
  await expect(page.locator('#tabel-pesanan tbody tr')).toHaveCount(5);
  await shot(page, 't07-pesanan-pelanggan');
});

test('unggah bukti transfer dan penolakan berkas bukan gambar', async () => {
  await login(page, 'rina@kios.test', 'Toko#2026');
  await page.goto(`${T}/pesanan`);
  await page.locator('#tabel-pesanan tbody tr').first().getByRole('link', { name: 'Detail' }).click();
  await page.setInputFiles('#bukti', FIX('uji.php'));
  await page.click('#btn-upload-bukti');
  await expect(page.locator('#flash-err')).toContainText('Upload gagal');
  await page.setInputFiles('#bukti', FIX('bukti.png'));
  await page.click('#btn-upload-bukti');
  await expect(page.locator('#flash-ok')).toContainText('Bukti transfer berhasil diunggah');
  await gambarSiap(page);
  const idPesanan = page.url().match(/pesanan\/(\d+)/)[1];
  expect((await page.request.get(`${T}/pesanan/${idPesanan}/lihat-bukti`)).status()).toBe(200);
  const berkas = (await page.locator('img[alt="Bukti transfer"]').getAttribute('src'));
  expect(berkas).toContain('lihat-bukti');                                       // tidak mengarah langsung ke folder uploads
  await shot(page, 't08-upload-bukti', true);
});

test('pelanggan lain tidak dapat membuka pesanan orang lain', async () => {
  await login(page, 'agus@kios.test', 'Toko#2026');
  expect((await page.goto(`${T}/pesanan/1`)).status()).toBe(403);
  expect((await page.goto(`${T}/admin`)).status()).toBe(403);
});

test('admin: daftar pesanan', async () => {
  await login(page, 'admin@kios.test', 'Admin#2026');
  await expect(page).toHaveURL(`${T}/admin`);
  await page.goto(`${T}/admin/pesanan`);
  await expect(page.locator('#tabel-pesanan-admin tbody tr')).toHaveCount(9);
  await page.selectOption('#status', 'Menunggu Pembayaran');
  await expect(page.locator('#tabel-pesanan-admin tbody tr')).toHaveCount(1);
  await page.selectOption('#status', '');
  await expect(page.locator('#tabel-pesanan-admin tbody tr')).toHaveCount(9);
  await shot(page, 't09-admin-pesanan');
});

test('admin: ubah status dan nomor resi', async () => {
  await login(page, 'admin@kios.test', 'Admin#2026');
  await page.goto(`${T}/admin/pesanan`);
  await page.locator('#tabel-pesanan-admin tr', { hasText: 'Menunggu Pembayaran' }).getByRole('link', { name: 'Kelola' }).click();
  await expect(page.locator('img[alt="Bukti transfer"]')).toBeVisible();
  await page.getByRole('button', { name: 'Ubah ke Diproses' }).click();
  await expect(page.locator('#flash-ok')).toContainText('menjadi Diproses');
  // kirim tanpa resi ditolak, lalu dengan resi diterima
  await page.getByRole('button', { name: 'Kirim pesanan' }).click();
  await expect(page.locator('#flash-err')).toContainText('Nomor resi wajib diisi');
  await page.fill('input[name=resi]', 'JNE0099887766');
  await page.getByRole('button', { name: 'Kirim pesanan' }).click();
  await expect(page.locator('#flash-ok')).toContainText('menjadi Dikirim');
  await expect(page.locator('#resi')).toHaveText('JNE0099887766');
  await shot(page, 't10-ubah-status-resi', true);
  // loncat status tidak diizinkan (POST langsung)
  const token = await csrf(context, 'toko_csrf');
  const id = page.url().match(/pesanan\/(\d+)/)[1];
  const r = await page.request.post(`${T}/admin/pesanan/${id}/status`, { form: { csrf_token: token, status: 'Diproses' } });
  expect(await r.text()).toContain('tidak diizinkan');
});

test('pembatalan mengembalikan stok', async () => {
  await login(page, 'agus@kios.test', 'Toko#2026');
  await tambah(page, 'nodemcu-esp8266', 3);
  await page.goto(`${T}/checkout`);
  await page.fill('#alamat', 'Jl. Kaliurang Km 5, Sleman, Yogyakarta');
  await page.click('#btn-buat-pesanan');
  await page.goto(`${T}/produk/nodemcu-esp8266`);
  await expect(page.locator('#stok')).toHaveText('42');                           // 45 - 3
  await page.goto(`${T}/pesanan`);
  await page.locator('#tabel-pesanan tbody tr').first().getByRole('link', { name: 'Detail' }).click();
  page.once('dialog', (d) => d.accept());
  await page.click('#btn-batal');
  await expect(page.locator('#flash-ok')).toContainText('dibatalkan');
  await page.goto(`${T}/produk/nodemcu-esp8266`);
  await expect(page.locator('#stok')).toHaveText('45');
});

test('admin: laporan penjualan per bulan', async () => {
  await login(page, 'admin@kios.test', 'Admin#2026');
  await page.goto(`${T}/admin/laporan`);
  await expect(page.locator('#tabel-laporan tbody tr').first()).toBeVisible();
  await expect(page.locator('#tabel-laporan')).toContainText('Agustus 2026');
  await shot(page, 't11-laporan');
});

test('tampilan mobile 390 px', async ({ browser }) => {
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true });
  const page = await ctx.newPage();
  await page.goto(`${T}/`);
  await expect(page.locator('#grid-produk .prod-card').first()).toBeVisible();
  await gambarSiap(page);
  const lebar = await page.evaluate(() => document.documentElement.scrollWidth);
  expect(lebar).toBeLessThanOrEqual(391);                                         // tidak ada scroll horizontal
  await shot(page, 't13-mobile-katalog');
  await ctx.close();
});

test('admin: CRUD produk dengan gambar', async () => {
  await login(page, 'admin@kios.test', 'Admin#2026');
  await page.goto(`${T}/admin/produk/tambah`);
  await page.click('#btn-simpan');
  await expect(page.locator('.invalid-feedback:visible').first()).toBeVisible();
  await page.fill('#nama', 'Modul GPS NEO-6M');
  await page.selectOption('#kategori_id', { label: 'Modul' });
  await page.fill('#harga', '95000');
  await page.fill('#stok', '12');
  await page.fill('#deskripsi', 'Modul penerima GPS dengan antena keramik.');
  await page.fill('#spesifikasi', 'Chip: u-blox NEO-6M\nAkurasi: 2,5 m\nAntarmuka: UART');
  await page.setInputFiles('#gambar', FIX('bukti.png'));
  await page.click('#btn-simpan');
  await expect(page.locator('#flash-ok')).toContainText('berhasil disimpan');
  await expect(page.locator('#tabel-produk')).toContainText('Modul GPS NEO-6M');
  await page.goto(`${T}/produk/modul-gps-neo-6m`);                               // slug dibuat otomatis
  await expect(page.locator('.spec-table')).toContainText('u-blox NEO-6M');
  await page.goto(`${T}/admin/produk?q=GPS`);
  await gambarSiap(page);
  await shot(page, 't12-crud-produk');
});
