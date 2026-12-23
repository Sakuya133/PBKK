const { test } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { TERMINAL, IMAGES, resetDb, dbQuery, spark, shot, stripAnsi, clearCache, expect } = require('../helpers');
const { renderTerminal } = require('../terminal');

const FIX = path.resolve(__dirname, '..', 'fixtures');
const BASE = 'http://localhost:8082';
const AKUN = {
  admin: ['admin@shopease.test', 'Admin12345'],
  operator: ['operator@shopease.test', 'Operator12345'],
  customer: ['customer@shopease.test', 'Customer12345'],
};

test.describe.configure({ mode: 'serial' });

let browserRef;
let admin;   // page admin yang dipakai berulang
const konteks = [];

/** Membuka konteks baru dan login sebagai role tertentu. Mengembalikan page. */
async function masuk(role, viewport) {
  clearCache();
  const ctx = await browserRef.newContext({ baseURL: BASE, viewport: viewport || { width: 1366, height: 860 }, locale: 'id-ID', timezoneId: 'Asia/Jakarta' });
  konteks.push(ctx);
  const page = await ctx.newPage();
  page.on('dialog', (d) => d.accept());
  await page.goto('/login');
  await page.fill('#email', AKUN[role][0]);
  await page.fill('#password', AKUN[role][1]);
  await page.click('form[action$="/login"] button[type=submit]');
  await page.waitForLoadState('networkidle');
  return page;
}

function idProduk(nama) {
  const r = dbQuery(`SELECT id_product FROM products WHERE name='${nama.replace(/'/g, "''")}' ORDER BY id_product DESC LIMIT 1`, ['-N']);
  return parseInt(r.stdout.trim(), 10);
}

async function isiProduk(page, { nama, kategori, harga, stok, status, deskripsi }) {
  if (nama !== undefined) await page.fill('#p-name', nama);
  if (kategori !== undefined) await page.selectOption('#p-cat', { label: kategori });
  if (deskripsi !== undefined) await page.fill('#p-desc', deskripsi);
  if (harga !== undefined) await page.fill('#p-price', String(harga));
  if (stok !== undefined) await page.fill('#p-stock', String(stok));
  if (status !== undefined) await page.selectOption('#p-status', status);
}

test.beforeAll(async ({ browser }) => {
  browserRef = browser;
  resetDb();
  admin = await masuk('admin');
});

test.afterAll(async () => {
  for (const c of konteks) await c.close();
});

// ---------------------------------------------------------------- Kategori

test('k01: daftar kategori', async () => {
  await admin.goto('/admin/categories');
  await expect(admin.locator('#tabel-kategori tbody tr')).toHaveCount(5);
  await expect(admin.getByRole('cell', { name: 'Fashion', exact: true })).toBeVisible();
  await shot(admin, 'k01-daftar-kategori');
});

test('k02: form tambah kategori', async () => {
  await admin.goto('/admin/categories/create');
  await admin.fill('#c-name', 'Buku & Alat Tulis');
  await admin.fill('#c-desc', 'Buku, alat tulis, dan perlengkapan belajar');
  await expect(admin.getByRole('button', { name: 'Simpan Kategori' })).toBeVisible();
  await shot(admin, 'k02-form-tambah-kategori');
});

test('k03: kategori tersimpan', async () => {
  await admin.getByRole('button', { name: 'Simpan Kategori' }).click();
  await admin.waitForURL('**/admin/categories');
  await expect(admin.locator('.alert-success')).toContainText('Kategori berhasil ditambahkan.');
  await expect(admin.getByRole('cell', { name: 'Buku & Alat Tulis' })).toBeVisible();
  await shot(admin, 'k03-kategori-tersimpan');
});

test('k04: hapus kategori yang masih dipakai ditolak', async () => {
  await admin.goto('/admin/categories');
  await admin.locator('#kategori-1').getByRole('button', { name: 'Hapus' }).click();
  await admin.waitForURL('**/admin/categories');
  await expect(admin.locator('.alert-danger')).toContainText('Kategori masih memiliki produk.');
  await expect(admin.getByRole('cell', { name: 'Fashion', exact: true })).toBeVisible();
  await shot(admin, 'k04-hapus-kategori-ditolak');
});

// ---------------------------------------------------------------- Produk

test('p01: daftar produk', async () => {
  await admin.goto('/admin/products');
  await expect(admin.locator('#tabel-produk tbody tr')).toHaveCount(10);
  await expect(admin.locator('#jumlah-produk')).toHaveText('22 produk');
  await shot(admin, 'p01-daftar-produk', true);
});

test('p02: form tambah produk', async () => {
  await admin.goto('/admin/products/create');
  await expect(admin.getByRole('button', { name: 'Simpan Produk' })).toBeVisible();
  await expect(admin.getByText('Format JPG, PNG, WEBP. Maksimal 2 MB per gambar.')).toBeVisible();
  await shot(admin, 'p02-form-tambah-produk', true);
});

test('p03: produk tanpa kategori ditolak oleh server', async () => {
  await admin.goto('/admin/products/create');
  await admin.evaluate(() => { document.querySelector('#form-produk').noValidate = true; });
  await isiProduk(admin, { nama: 'Kemeja Flanel Uji', harga: 189000, stok: 12, deskripsi: 'Kemeja flanel untuk pengujian.' });
  await admin.getByRole('button', { name: 'Simpan Produk' }).click();
  await admin.waitForLoadState('networkidle');
  await expect(admin.locator('#daftar-galat')).toContainText('Kategori wajib dipilih.');
  await expect(admin.locator('#p-name')).toHaveValue('Kemeja Flanel Uji');   // input lama dipertahankan
  expect(idProduk('Kemeja Flanel Uji')).toBeNaN();
  await shot(admin, 'p03-produk-tanpa-kategori-ditolak', true);
});

test('p04: produk tersimpan', async () => {
  await admin.goto('/admin/products/create');
  await isiProduk(admin, { nama: 'Kemeja Flanel Uji', kategori: 'Fashion', harga: 189000, stok: 12, deskripsi: 'Kemeja flanel untuk pengujian.' });
  await admin.getByRole('button', { name: 'Simpan Produk' }).click();
  await admin.waitForURL('**/admin/products');
  await expect(admin.locator('.alert-success')).toContainText('Produk berhasil ditambahkan.');
  await expect(admin.locator('#tabel-produk tbody tr').first()).toContainText('Kemeja Flanel Uji');
  await shot(admin, 'p04-produk-tersimpan');
});

test('p05: form edit produk', async () => {
  const id = idProduk('Kemeja Flanel Uji');
  await admin.goto('/admin/products/edit/' + id);
  await expect(admin.getByRole('button', { name: 'Update Produk' })).toBeVisible();
  await expect(admin.locator('#p-name')).toHaveValue('Kemeja Flanel Uji');
  await admin.fill('#p-name', 'Kemeja Flanel Uji Premium');
  await admin.fill('#p-price', '219000');
  await shot(admin, 'p05-form-edit-produk', true);
});

test('p06: produk diperbarui', async () => {
  await admin.getByRole('button', { name: 'Update Produk' }).click();
  await admin.waitForURL('**/admin/products');
  await expect(admin.locator('.alert-success')).toContainText('Produk berhasil diperbarui.');
  const baris = admin.locator('#tabel-produk tbody tr').first();
  await expect(baris).toContainText('Kemeja Flanel Uji Premium');
  await expect(baris).toContainText('Rp 219.000');
  await shot(admin, 'p06-produk-diperbarui');
});

test('p07: produk dihapus', async () => {
  const id = idProduk('Kemeja Flanel Uji Premium');
  await admin.goto('/admin/products');
  await admin.locator('#produk-' + id).getByRole('button', { name: 'Hapus' }).click();
  await admin.waitForURL('**/admin/products');
  await expect(admin.locator('.alert-success')).toContainText('Produk berhasil dihapus.');
  await expect(admin.locator('#produk-' + id)).toHaveCount(0);
  await shot(admin, 'p07-produk-dihapus');
});

test('p08: unggahan palsu dan terlalu besar ditolak', async () => {
  await admin.goto('/admin/products/create');
  await isiProduk(admin, { nama: 'Produk Unggahan Palsu', kategori: 'Fashion', harga: 100000, stok: 3 });
  await admin.setInputFiles('#p-images', [
    { name: 'foto-palsu.png', mimeType: 'image/png', buffer: Buffer.from("<?php echo 'bukan gambar'; ?>") },
    { name: 'foto-raksasa.png', mimeType: 'image/png', buffer: Buffer.concat([Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]), Buffer.alloc(2.5 * 1024 * 1024, 65)]) },
  ]);
  await admin.getByRole('button', { name: 'Simpan Produk' }).click();
  await admin.waitForLoadState('networkidle');
  const galat = admin.locator('#daftar-galat');
  await expect(galat).toContainText('foto-palsu.png: isi berkas bukan gambar');
  await expect(galat).toContainText('foto-raksasa.png: ukuran melebihi batas 2 MB');
  expect(idProduk('Produk Unggahan Palsu')).toBeNaN();   // seluruh simpan dibatalkan
  await shot(admin, 'p08-unggahan-ditolak', true);
});

test('p09: produk dengan stok 0 tersimpan', async () => {
  await admin.goto('/admin/products/create');
  await isiProduk(admin, { nama: 'Tas Uji Stok Nol', kategori: 'Aksesoris', harga: 99000, stok: 0, deskripsi: 'Produk dengan stok awal 0.' });
  await admin.getByRole('button', { name: 'Simpan Produk' }).click();
  await admin.waitForURL('**/admin/products');
  await expect(admin.locator('.alert-success')).toContainText('Produk berhasil ditambahkan.');
  const baris = admin.locator('#tabel-produk tbody tr').first();
  await expect(baris).toContainText('Tas Uji Stok Nol');
  await expect(baris).toContainText('Habis');
  expect(dbQuery("SELECT stock FROM products WHERE name='Tas Uji Stok Nol'", ['-N']).stdout.trim()).toBe('0');
  await shot(admin, 'p09-produk-stok-nol');
});

// ---------------------------------------------------------------- Galeri

test('g01: pratinjau gambar sebelum unggah', async () => {
  await admin.goto('/admin/products/create');
  await isiProduk(admin, { nama: 'Kemeja Flanel Premium', kategori: 'Fashion', harga: 229000, stok: 8, deskripsi: 'Kemeja flanel tebal dengan tiga foto.' });
  await admin.setInputFiles('#p-images', [path.join(FIX, 'kemeja-depan.jpg'), path.join(FIX, 'kemeja-samping.png'), path.join(FIX, 'kemeja-detail.webp')]);
  await admin.locator('#p-stock').blur();
  await expect(admin.locator('#preview img')).toHaveCount(3);
  await admin.waitForFunction(() => Array.from(document.querySelectorAll('#preview img')).every((i) => i.complete));
  await shot(admin, 'g01-pratinjau-gambar', true);
});

test('g02: galeri produk tersimpan', async () => {
  await admin.getByRole('button', { name: 'Simpan Produk' }).click();
  await admin.waitForURL('**/admin/products');
  await expect(admin.locator('.alert-success')).toContainText('Produk berhasil ditambahkan.');
  const id = idProduk('Kemeja Flanel Premium');
  await admin.goto('/admin/products/edit/' + id);
  await expect(admin.locator('.gallery-item')).toHaveCount(3);
  await expect(admin.locator('.gallery-item.is-primary')).toHaveCount(1);
  await expect(admin.locator('.gallery-item').first()).toHaveClass(/is-primary/);
  await shot(admin, 'g02-galeri-produk', true);
});

test('g03: ganti gambar utama dan urutan', async () => {
  await admin.locator('.gallery-item').nth(1).getByRole('button', { name: 'Jadikan utama' }).click();
  await admin.waitForLoadState('networkidle');
  await expect(admin.locator('.alert-success')).toContainText('Gambar utama berhasil diubah.');
  await expect(admin.locator('.gallery-item').nth(1)).toHaveClass(/is-primary/);
  await admin.locator('.gallery-item').nth(2).getByRole('button', { name: 'Naikkan urutan' }).click();
  await admin.waitForLoadState('networkidle');
  await expect(admin.locator('.alert-success')).toContainText('Urutan gambar berhasil diubah.');
  await expect(admin.locator('.gallery-item.is-primary')).toHaveCount(1);
  await shot(admin, 'g03-gambar-utama-dan-urutan', true);
});

test('g04: hapus gambar utama memindahkan status utama', async () => {
  const id = idProduk('Kemeja Flanel Premium');
  const sebelum = dbQuery(`SELECT image FROM product_images WHERE id_product=${id} AND is_primary=1`, ['-N']).stdout.trim();
  await admin.locator('.gallery-item.is-primary').getByRole('button', { name: 'Hapus' }).click();
  await admin.waitForLoadState('networkidle');
  await expect(admin.locator('.alert-success')).toContainText('Gambar berhasil dihapus.');
  await expect(admin.locator('.gallery-item')).toHaveCount(2);
  await expect(admin.locator('.gallery-item.is-primary')).toHaveCount(1);
  const cek = spark(`test -e public/uploads/products/${sebelum} && echo ADA || echo HILANG`).stdout.trim();
  expect(cek).toBe('HILANG');   // berkas fisik ikut terhapus
  await shot(admin, 'g04-hapus-gambar-utama', true);
});

// ---------------------------------------------------------------- Inventori

test('i01: inventori stok rendah dan habis', async () => {
  await admin.goto('/admin/inventory');
  await expect(admin.locator('#inv-habis')).toContainText('Blender Portabel');
  await expect(admin.locator('#inv-rendah')).toContainText('Smartwatch Fit Pro');
  await shot(admin, 'i01-inventori', true);
});

test('i02: mutasi stok masuk tercatat', async () => {
  const id = idProduk('Smartwatch Fit Pro');
  await admin.goto('/admin/inventory/' + id);
  await expect(admin.locator('#stok-sekarang')).toHaveText('3');
  await admin.selectOption('#m-type', 'in');
  await admin.fill('#m-qty', '20');
  await admin.fill('#m-reason', 'Restock dari pemasok');
  await admin.getByRole('button', { name: 'Simpan Mutasi' }).click();
  await admin.waitForLoadState('networkidle');
  await expect(admin.locator('.alert-success')).toContainText('Stok berhasil diperbarui: 3 menjadi 23.');
  await expect(admin.locator('#stok-sekarang')).toHaveText('23');
  await expect(admin.locator('#tabel-mutasi tbody tr').first()).toContainText('Restock dari pemasok');
  await shot(admin, 'i02-mutasi-masuk', true);
});

test('i03: stok keluar melebihi stok ditolak', async () => {
  const id = idProduk('Smartwatch Fit Pro');
  await admin.goto('/admin/inventory/' + id);
  await admin.selectOption('#m-type', 'out');
  await admin.fill('#m-qty', '500');
  await admin.fill('#m-reason', 'Percobaan melebihi stok');
  await admin.getByRole('button', { name: 'Simpan Mutasi' }).click();
  await admin.waitForLoadState('networkidle');
  await expect(admin.locator('.alert-danger')).toContainText('Stok tidak mencukupi');
  await expect(admin.locator('#stok-sekarang')).toHaveText('23');
  await shot(admin, 'i03-stok-keluar-ditolak', true);
});

test('i04: riwayat mutasi dengan filter', async () => {
  const id = idProduk('Smartwatch Fit Pro');
  await admin.goto('/admin/inventory/' + id);
  await admin.selectOption('#m-type', 'out');
  await admin.fill('#m-qty', '2');
  await admin.fill('#m-reason', 'Sampel untuk fotografer');
  await admin.getByRole('button', { name: 'Simpan Mutasi' }).click();
  await admin.waitForLoadState('networkidle');
  await admin.selectOption('#h-type', 'out');
  await admin.getByRole('button', { name: 'Filter' }).click();
  await admin.waitForLoadState('networkidle');
  await expect(admin.locator('#tabel-mutasi tbody tr')).toHaveCount(1);
  await expect(admin.locator('#tabel-mutasi')).toContainText('Sampel untuk fotografer');
  await shot(admin, 'i04-riwayat-filter', true);
});

test('i05: perubahan stok lewat edit produk tercatat adjustment', async () => {
  const id = idProduk('Smartwatch Fit Pro');
  await admin.goto('/admin/products/edit/' + id);
  await admin.fill('#p-stock', '15');
  await admin.getByRole('button', { name: 'Update Produk' }).click();
  await admin.waitForURL('**/admin/products');
  await admin.goto('/admin/inventory/' + id);
  const atas = admin.locator('#tabel-mutasi tbody tr').first();
  await expect(atas).toContainText('Edit produk');
  await expect(atas).toContainText('Penyesuaian');
  await shot(admin, 'i05-adjustment-dari-edit', true);
});

// ---------------------------------------------------------------- Dashboard

test('d01: dashboard produk', async () => {
  await admin.goto('/admin/products/dashboard');
  await expect(admin.locator('#stat-total .stat-num')).toHaveText('24');
  await expect(admin.locator('#stat-kategori .stat-num')).toHaveText('6');
  await expect(admin.locator('#stat-tersedia .stat-num')).toHaveText('21');
  await expect(admin.locator('#stat-tidak .stat-num')).toHaveText('3');
  await shot(admin, 'd01-dashboard-produk', true);
});

// ---------------------------------------------------------------- Bukti DB (diambil sebelum data uji dibersihkan)

function simpan(nama, teks) {
  fs.mkdirSync(TERMINAL, { recursive: true });
  fs.writeFileSync(path.join(TERMINAL, nama + '.txt'), teks);
}

test('t04: isi tabel product_images', async ({ browser }) => {
  const sql = "SELECT i.id_image, i.id_product, p.name AS produk, i.image, i.is_primary, i.sort_order FROM product_images i JOIN products p ON p.id_product = i.id_product WHERE p.id_product IN (1, 2) OR p.name = 'Kemeja Flanel Premium' OR p.id_product BETWEEN 3 AND 6 ORDER BY i.id_product, i.sort_order";
  const out = dbQuery(sql, ['--table']).stdout.trimEnd();
  expect(out).toContain('Kemeja Flanel Premium');
  simpan('t04-isi-product-images', out);
  await renderTerminal(browser, { nama: 't04-isi-product-images', judul: 'SELECT product_images', perintah: ['mariadb db_shopease -e "SELECT ... FROM product_images i JOIN products p ... ORDER BY i.id_product, i.sort_order;"'], keluaran: out, lebar: 1500 });
});

test('t05: isi tabel stock_movements', async ({ browser }) => {
  const sql = "SELECT m.id_movement, p.name AS produk, m.type, m.qty, m.stock_before, m.stock_after, m.reason, u.name AS oleh FROM stock_movements m JOIN products p ON p.id_product = m.id_product LEFT JOIN users u ON u.id_user = m.id_user WHERE p.name = 'Smartwatch Fit Pro' ORDER BY m.id_movement";
  const out = dbQuery(sql, ['--table']).stdout.trimEnd();
  expect(out).toContain('Edit produk');
  expect(out).toContain('Restock dari pemasok');
  simpan('t05-stock-movements', out);
  await renderTerminal(browser, { nama: 't05-stock-movements', judul: 'SELECT stock_movements (Smartwatch Fit Pro)', perintah: ['mariadb db_shopease -e "SELECT ... FROM stock_movements m JOIN products p ... WHERE p.name = \'Smartwatch Fit Pro\';"'], keluaran: out, lebar: 1500 });
});

// ---------------------------------------------------------------- Hak akses

test('h01: customer membuka halaman admin ditolak', async () => {
  const page = await masuk('customer');
  await page.goto('/admin/products');
  await expect(page).toHaveURL(BASE + '/');
  await expect(page.locator('.alert-danger')).toContainText('Kamu tidak punya akses ke halaman itu.');
  await shot(page, 'h01-customer-ditolak');
  for (const u of ['/admin/categories', '/admin/inventory', '/admin/products/dashboard', '/admin/products/trash']) {
    await page.goto(u);
    await expect(page).toHaveURL(BASE + '/');
  }
});

test('h02: operator membuka halaman produk diizinkan', async () => {
  const page = await masuk('operator');
  await page.goto('/admin/products');
  await expect(page.getByRole('link', { name: 'Tambah Produk' })).toBeVisible();
  await expect(page.getByRole('button', { name: 'Hapus' })).toHaveCount(0);   // tombol hapus produk khusus admin
  await expect(page.getByRole('link', { name: 'Tong Sampah' })).toHaveCount(0);
  await shot(page, 'h02-operator-daftar-produk', true);
});

test('h03: operator tidak boleh mengubah kategori dan menghapus produk', async () => {
  const page = await masuk('operator');
  await page.goto('/admin/categories');
  await expect(page.getByText('Operator hanya dapat melihat kategori.')).toBeVisible();
  await expect(page.getByRole('link', { name: 'Tambah Kategori' })).toHaveCount(0);
  await shot(page, 'h03a-operator-kategori-lihat');
  await page.goto('/admin/categories/create');
  await expect(page).toHaveURL(BASE + '/');
  await expect(page.locator('.alert-danger')).toContainText('Kamu tidak punya akses ke halaman itu.');
  await shot(page, 'h03-operator-ubah-kategori-ditolak');
  // Permintaan POST langsung (tanpa tombol) juga ditolak oleh route, bukan hanya disembunyikan di UI.
  await page.goto('/admin/products');
  const token = await page.evaluate(() => document.querySelector('meta[name="csrf-token"]')?.content || '');
  const cookies = await page.context().cookies();
  const csrf = cookies.find((c) => c.name.includes('csrf'));
  const res = await page.request.post('/admin/products/delete/1', { form: { csrf_test_name: csrf ? csrf.value : token }, maxRedirects: 0 });
  expect([301, 302, 303, 403]).toContain(res.status());
  expect(dbQuery('SELECT COUNT(*) FROM products WHERE id_product=1 AND deleted_at IS NULL', ['-N']).stdout.trim()).toBe('1');
});

// ---------------------------------------------------------------- Katalog publik

test('c01: katalog memakai thumbnail', async () => {
  resetDb();   // katalog harus menampilkan data contoh saja, tanpa sisa produk uji
  const page = await masuk('customer');
  await page.goto('/katalog');
  await expect(page.locator('.product-card').first()).toBeVisible();
  const src = await page.locator('.product-card img').first().getAttribute('src');
  expect(src).toContain('thumb_');
  await expect(page.getByText('Stok terbatas').first()).toBeVisible();
  await shot(page, 'c01-katalog', true);
});

test('c02: detail produk dengan galeri', async () => {
  const page = await masuk('customer');
  await page.goto('/produk/sepatu-sneakers');
  await expect(page.locator('#galeri-produk button')).toHaveCount(2);
  await page.locator('#galeri-produk button').nth(1).click();
  await expect(page.locator('#gambar-utama')).toHaveAttribute('src', /seed-sepatu-sneakers-2\.jpg/);
  await shot(page, 'c02-detail-galeri', true);
});

test('c03: stok habis dan produk tidak tersedia', async () => {
  const page = await masuk('customer');
  await page.goto('/produk/blender-portabel');
  await expect(page.locator('#label-stok')).toHaveText('Habis');
  await expect(page.locator('#btn-keranjang')).toBeDisabled();
  await shot(page, 'c03-detail-stok-habis', true);
  const r = await page.goto('/produk/jaket-bomber-hijau');   // status tidak_tersedia
  expect(r.status()).toBe(404);
});

test('c04: tampilan seluler 390 px', async () => {
  const page = await masuk('customer', { width: 390, height: 844 });
  await page.goto('/produk/lampu-meja-led');
  await expect(page.locator('#label-stok')).toContainText('Stok terbatas');
  await shot(page, 'c04-detail-seluler', true);
});

// ---------------------------------------------------------------- Tong sampah dan CSV

test('x01: ekspor CSV dengan proteksi injection', async ({ browser }) => {
  await admin.goto('/admin/products/create');
  await admin.evaluate(() => { document.querySelector('#form-produk').noValidate = true; });
  await isiProduk(admin, { nama: '=HYPERLINK("http://contoh.test","klik")', kategori: 'Aksesoris', harga: 15000, stok: 5 });
  await admin.getByRole('button', { name: 'Simpan Produk' }).click();
  await admin.waitForURL('**/admin/products');
  const res = await admin.request.get('/admin/products/export?q=HYPERLINK');
  expect(res.status()).toBe(200);
  expect(res.headers()['content-type']).toContain('text/csv');
  const csv = (await res.text()).replace(/^\uFEFF/, '');
  expect(csv).toContain(`"'=HYPERLINK`);
  const semua = (await (await admin.request.get('/admin/products/export?category=3')).text()).replace(/^\uFEFF/, '');
  fs.mkdirSync(TERMINAL, { recursive: true });
  fs.writeFileSync(path.join(TERMINAL, 'x01-isi-csv.txt'), csv + '\n--- filter kategori Olahraga ---\n' + semua);
  await renderTerminal(browser, {
    nama: 'x01-isi-csv',
    judul: 'produk.csv (hasil Ekspor CSV)',
    perintah: ['curl -b cookie.txt "http://localhost:8082/admin/products/export?q=HYPERLINK"', 'curl -b cookie.txt "http://localhost:8082/admin/products/export?category=3"'],
    keluaran: csv.trimEnd() + '\n\n' + semua.trimEnd(),
  });
});

test('x02: tong sampah, pulihkan, dan hapus permanen', async () => {
  await admin.goto('/admin/products');
  const id = idProduk('Mug Keramik Matte');
  await admin.locator('#produk-' + id).getByRole('button', { name: 'Hapus' }).click();
  await admin.waitForURL('**/admin/products');
  await admin.goto('/admin/products/trash');
  await expect(admin.locator('#tabel-sampah')).toContainText('Mug Keramik Matte');
  await shot(admin, 'x02-tong-sampah');
  await admin.locator('#sampah-' + id).getByRole('button', { name: 'Pulihkan' }).click();
  await admin.waitForLoadState('networkidle');
  await expect(admin.locator('.alert-success')).toContainText('Produk berhasil dipulihkan.');
  expect(dbQuery(`SELECT COUNT(*) FROM products WHERE id_product=${id} AND deleted_at IS NULL`, ['-N']).stdout.trim()).toBe('1');
});

// ---------------------------------------------------------------- Bukti terminal


test('t01: php spark routes (kolom filter)', async ({ browser }) => {
  const mentah = stripAnsi(spark('php spark routes').stdout);
  const baris = mentah.split('\n');
  const kepala = baris.slice(0, baris.findIndex((b) => b.includes('Method')) + 2).filter((b) => !b.startsWith('CodeIgniter'));
  const isi = baris.filter((b) => /admin\/(products|categories|inventory)/.test(b));
  expect(isi.length).toBeGreaterThan(20);
  expect(isi.join('\n')).toContain('auth:admin,operator');
  const out = [...kepala.filter((b) => b.trim()), ...isi, kepala[kepala.length - 1]].join('\n');
  simpan('t01-spark-routes', out);
  await renderTerminal(browser, { nama: 't01-spark-routes', judul: 'php spark routes', perintah: ['php spark routes | grep -E "admin/(products|categories|inventory)"'], keluaran: out, lebar: 1900 });
});

test('t02: struktur tabel (DESCRIBE)', async ({ browser }) => {
  const tabel = ['categories', 'products', 'product_images', 'stock_movements'];
  const perintah = tabel.map((t) => `mariadb db_shopease -e "DESCRIBE ${t};" --table`);
  const out = tabel.map((t) => dbQuery(`DESCRIBE ${t}`, ['--table']).stdout.trimEnd()).join('\n\n');
  for (const kolom of ['id_category', 'slug', "enum('tersedia','tidak_tersedia')", 'is_primary', 'stock_after']) expect(out).toContain(kolom);
  simpan('t02-describe-tabel', out);
  await renderTerminal(browser, { nama: 't02-describe-tabel', judul: 'DESCRIBE categories, products, product_images, stock_movements', perintah, keluaran: out, lebar: 1200 });
});

test('t03: foreign key RESTRICT menolak hapus kategori', async ({ browser }) => {
  const r = dbQuery('DELETE FROM categories WHERE id_category = 1');
  const out = (r.stderr + r.stdout).replace(/\s*\(using password: YES\)/, '').trim();
  expect(out).toContain('1451');
  expect(out).toContain('fk_product_category');
  simpan('t03-fk-restrict', out);
  await renderTerminal(browser, { nama: 't03-fk-restrict', judul: 'ON DELETE RESTRICT pada fk_product_category', perintah: ['mariadb db_shopease -e "DELETE FROM categories WHERE id_category = 1;"'], keluaran: out, lebar: 1500 });
});


