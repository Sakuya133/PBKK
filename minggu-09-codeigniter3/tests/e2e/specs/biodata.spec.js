const { test } = require('@playwright/test');
const { resetDb, shot, gambarSiap, csrf, FIX, expect } = require('../helpers');

const B = '/biodata';
test.describe.configure({ mode: 'serial' });

test.beforeAll(() => resetDb('biodata'));

async function login(page, user, pass) {
  await page.goto(`${B}/login`);
  await page.fill('#username', user);
  await page.fill('#password', pass);
  await page.click('#btn-login');
}
async function logout(page) {
  await page.click('#userDropdown');
  await page.click('a[data-target="#logoutModal"]');
  await page.locator('#btn-logout').click();
  await expect(page).toHaveURL(/\/biodata\/login$/);
}

test('Latihan 1 sub 1: halaman Welcome kustom', async ({ page }) => {
  await page.goto(`${B}/`);
  await expect(page.locator('h1')).toContainText('Ida Bagus Gde Dimas Sutha Maha');
  await expect(page.getByText('CVE-2026-26007').first()).toBeVisible();
  await shot(page, 'b01-welcome');
});

test('sub 2: route /tentang dan /kontak', async ({ page }) => {
  await page.goto(`${B}/tentang`);
  await expect(page.locator('h1')).toHaveText('Tentang saya');
  await expect(page.getByText('5025241218').first()).toBeVisible();
  await shot(page, 'b02-tentang');
  await page.goto(`${B}/kontak`);
  await expect(page.locator('h1')).toHaveText('Kontak');
  await shot(page, 'b03-kontak');
});

test('sub 2: route dengan parameter /minat/(:any)', async ({ page }) => {
  await page.goto(`${B}/minat/steganalisis`);
  await expect(page.locator('h1')).toHaveText('Steganalisis');
  const r = await page.goto(`${B}/minat/tidak-ada`);
  expect(r.status()).toBe(404);
  await page.goto(`${B}/minat/steganalisis`);
  await shot(page, 'b04-route-param');
});

test('sub 7: tamu diarahkan ke login, CSRF ditolak', async ({ page, context }) => {
  await page.goto(`${B}/admin`);
  await expect(page).toHaveURL(`${B}/login`);
  await expect(page.locator('#flash-err')).toContainText('login');
  // POST tanpa token CSRF harus ditolak
  const r = await page.request.post(`${B}/login`, { form: { username: 'admin', password: 'Admin#2026' } });
  expect(r.status()).toBe(403);
  await shot(page, 'b05-login');
});

test('login gagal lalu berhasil sebagai admin', async ({ page }) => {
  await login(page, 'admin', 'salah');
  await expect(page.locator('#flash-err')).toContainText('salah');
  await login(page, 'admin', 'Admin#2026');
  await expect(page).toHaveURL(`${B}/admin`);
  await expect(page.locator('h1')).toHaveText('Dashboard');
  await expect(page.locator('#stat-total')).toHaveText('24');
  await shot(page, 'b06-dashboard');
});

test('sub 5: daftar dengan pencarian dan pagination', async ({ page }) => {
  await login(page, 'admin', 'Admin#2026');
  await page.goto(`${B}/admin/mahasiswa`);
  await expect(page.locator('#tabel-mahasiswa tbody tr')).toHaveCount(10);
  await expect(page.getByText('dari 24 data')).toBeVisible();
  await page.fill('input[name=q]', 'Teknik Informatika');
  await page.press('input[name=q]', 'Enter');
  await expect(page.locator('#tabel-mahasiswa tbody tr')).toHaveCount(10);
  await expect(page.locator('.pagination')).toBeVisible();
  await page.locator('.pagination a', { hasText: '2' }).first().click();
  await expect(page.locator('.pagination .active')).toHaveText('2');
  await expect(page.locator('#tabel-mahasiswa tbody tr').first()).toBeVisible();
  await shot(page, 'b07-list-mahasiswa', true);
});

test('sub 5: validasi form gagal', async ({ page }) => {
  await login(page, 'admin', 'Admin#2026');
  await page.goto(`${B}/admin/mahasiswa/tambah`);
  await page.fill('#nrp', '5025241218');       // NRP sudah ada
  await page.fill('#email', 'bukan-email');
  await page.fill('#angkatan', '1990');
  await page.click('#btn-simpan');
  await expect(page.locator('.invalid-feedback:visible').first()).toBeVisible();
  await expect(page.getByText('NRP sudah terdaftar.')).toBeVisible();
  await shot(page, 'b08-tambah-validasi-gagal', true);
});

test('sub 5 dan 6: tambah dengan foto, lalu edit dan ganti foto', async ({ page }) => {
  await login(page, 'admin', 'Admin#2026');
  await page.goto(`${B}/admin/mahasiswa/tambah`);
  await page.fill('#nrp', '5025249999');
  await page.fill('#nama', 'Mahasiswa Uji Playwright');
  await page.selectOption('#prodi', 'Teknik Informatika');
  await page.fill('#angkatan', '2024');
  await page.fill('#email', 'uji.playwright@student.its.ac.id');
  await page.fill('#no_hp', '081200000099');
  await page.fill('#alamat', 'Jl. Arief Rahman Hakim No. 1, Surabaya');
  await page.setInputFiles('#foto', FIX('foto-a.png'));
  await expect(page.locator('#preview')).toBeVisible();     // pratinjau muncul sebelum submit
  await page.click('#btn-simpan');
  await expect(page.locator('#flash-ok')).toContainText('berhasil ditambahkan');
  await page.goto(`${B}/admin/mahasiswa?q=5025249999`);
  await page.getByRole('link', { name: 'Mahasiswa Uji Playwright' }).click();
  await gambarSiap(page);
  const src = await page.locator('main, #content').locator('img[alt^="Foto"]').getAttribute('src');
  expect(src).toMatch(/uploads\/foto\/[a-f0-9]{32}\.png$/);
  expect((await page.request.get(src)).status()).toBe(200);
  await shot(page, 'b09-tambah-sukses-dengan-foto');

  // edit + ganti foto: file lama harus terhapus
  await page.getByRole('link', { name: 'Edit' }).click();
  await page.fill('#nama', 'Mahasiswa Uji Playwright (Edit)');
  await page.setInputFiles('#foto', FIX('foto-b.png'));
  await shot(page, 'b10-edit', true);
  await page.click('#btn-simpan');
  await expect(page.locator('#flash-ok')).toContainText('diperbarui');
  await gambarSiap(page);
  const baru = await page.locator('img[alt^="Foto"]').getAttribute('src');
  expect(baru).not.toBe(src);
  expect((await page.request.get(src)).status()).toBe(404);
  expect((await page.request.get(baru)).status()).toBe(200);
});

test('sub 6: upload ditolak (php, berkas palsu, lebih dari 2 MB)', async ({ page }) => {
  await login(page, 'admin', 'Admin#2026');
  const isi = async () => {
    await page.goto(`${B}/admin/mahasiswa/tambah`);
    await page.fill('#nrp', '5025248888');
    await page.fill('#nama', 'Uji Tolak Upload');
    await page.selectOption('#prodi', 'Sistem Informasi');
    await page.fill('#angkatan', '2024');
    await page.fill('#email', 'tolak@student.its.ac.id');
  };
  await isi();
  await page.setInputFiles('#foto', FIX('uji.php'));
  await page.click('#btn-simpan');
  await expect(page.locator('#flash-err')).toContainText('Upload foto gagal');
  await isi();
  await page.setInputFiles('#foto', FIX('palsu.jpg'));
  await page.click('#btn-simpan');
  await expect(page.locator('#flash-err')).toContainText('Upload foto gagal');
  await isi();
  await page.setInputFiles('#foto', FIX('foto-besar.jpg'));
  await page.click('#btn-simpan');
  await expect(page.locator('#flash-err')).toContainText('Upload foto gagal');
  await expect(page.locator('#flash-err')).toContainText(/maksimum 2 MB/);
  await shot(page, 'b11-upload-ditolak', true);
  // data tidak tersimpan
  await page.goto(`${B}/admin/mahasiswa?q=5025248888`);
  await expect(page.getByText('Tidak ada data')).toBeVisible();
});

test('sub 5: hapus lewat modal dan method POST', async ({ page, context }) => {
  await login(page, 'admin', 'Admin#2026');
  await page.goto(`${B}/admin/mahasiswa?q=5025249999`);
  await page.locator('.btn-hapus').first().click();
  await expect(page.locator('#hapusModal')).toBeVisible();
  await expect(page.locator('#hapus-nama')).toContainText('Mahasiswa Uji Playwright');
  await page.waitForTimeout(400);
  await shot(page, 'b12-hapus-konfirmasi');
  // GET ke URL hapus tidak boleh menghapus
  const id = (await page.locator('.btn-hapus').first().getAttribute('data-action')).match(/mahasiswa\/(\d+)\/hapus/)[1];
  expect((await page.request.get(`${B}/admin/mahasiswa/${id}/hapus`)).status()).toBe(405);
  await page.click('#konfirmasi-hapus');
  await expect(page.locator('#flash-ok')).toContainText('dihapus');
  await page.goto(`${B}/admin/mahasiswa?q=5025249999`);
  await expect(page.getByText('Tidak ada data')).toBeVisible();
});

test('sub 7: operator tidak punya tombol hapus dan ditolak lewat POST', async ({ page, context }) => {
  await login(page, 'operator', 'Operator#2026');
  await expect(page).toHaveURL(`${B}/admin`);
  await page.goto(`${B}/admin/mahasiswa`);
  await expect(page.locator('#tabel-mahasiswa tbody tr').first()).toBeVisible();
  await expect(page.locator('.btn-hapus')).toHaveCount(0);
  await expect(page.getByRole('link', { name: 'Kelola User' })).toHaveCount(0);
  await shot(page, 'b13-operator-tanpa-tombol-hapus');
  const token = await csrf(context, 'bio_csrf');
  const r = await page.request.post(`${B}/admin/mahasiswa/1/hapus`, { form: { csrf_token: token } });
  expect(r.status()).toBe(403);
  await page.goto(`${B}/admin/mahasiswa?q=5025241218`);
  await expect(page.getByText('Ida Bagus Gde Dimas Sutha Maha').first()).toBeVisible();
});

test('sub 7: operator ke Kelola User mendapat halaman 403', async ({ page }) => {
  await login(page, 'operator', 'Operator#2026');
  const r = await page.goto(`${B}/admin/users`);
  expect(r.status()).toBe(403);
  await expect(page.locator('h1')).toHaveText('Akses ditolak');
  await shot(page, 'b14-403');
});

test('sub 7: admin mengelola user', async ({ page }) => {
  await login(page, 'admin', 'Admin#2026');
  await page.goto(`${B}/admin/users/tambah`);
  await page.fill('#username', 'tamu');
  await page.fill('#nama', 'Operator Tamu');
  await page.selectOption('#role', 'operator');
  await page.fill('#password', 'rahasia123');
  await page.fill('#password2', 'rahasia123');
  await page.click('button[type=submit]');
  await expect(page.locator('#flash-ok')).toContainText('berhasil ditambahkan');
  await expect(page.locator('table')).toContainText('tamu');
  await shot(page, 'b15-kelola-user');
  // user baru dapat login dengan password yang di-hash
  await logout(page);
  await login(page, 'tamu', 'rahasia123');
  await expect(page).toHaveURL(`${B}/admin`);
});
