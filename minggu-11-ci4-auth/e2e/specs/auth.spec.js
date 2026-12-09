const { test } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { TERMINAL, dbQuery, resetDb, clearCache, loginUi, shot, stripAnsi, expect } = require('../helpers');
const { renderTerminal } = require('../terminal');

test.describe.configure({ mode: 'serial' });

const BARU = { name: 'Dimas Baru', email: 'dimas.baru@shopease.test', password: 'rahasia123' };
const sql = (q) => stripAnsi(dbQuery(q, ['--table']).stdout);
const flash = (page) => page.locator('main .alert');
const formAuth = (page, action) => page.locator(`form[action$="/${action}"]`);

test.beforeAll(() => { resetDb(); });

// ------------------------------------------------------------------ Registrasi

test('r01 halaman registrasi', async ({ page }) => {
  await page.setViewportSize({ width: 1366, height: 1200 });
  await page.goto('/register');
  await expect(page.locator('h1')).toHaveText('Buat akun ShopEase');
  await expect(page.locator('input[name=csrf_test_name]').first()).toBeAttached();
  await shot(page, 'r01-register');
});

test('r02 registrasi gagal validasi', async ({ page }) => {
  await page.setViewportSize({ width: 1366, height: 1250 });
  await page.goto('/register');
  await page.fill('#name', 'ab');
  await page.fill('#email', 'bukan-email');
  await page.fill('#password', '123');
  await page.fill('#password_confirm', '999');
  await formAuth(page, 'register').locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/register$/);
  await expect(page.locator('#e-name')).toHaveText('Nama minimal 3 karakter.');
  await expect(page.locator('#e-email')).toHaveText('Format email tidak valid.');
  await expect(page.locator('#e-password')).toHaveText('Password minimal 8 karakter.');
  await expect(page.locator('#e-password_confirm')).toHaveText('Konfirmasi password tidak sama.');
  await expect(page.locator('#name')).toHaveValue('ab');          // input lama kembali
  await expect(page.locator('#password')).toHaveValue('');         // password tidak dikembalikan
  await shot(page, 'r02-register-validasi-gagal');
});

test('r03 registrasi email duplikat', async ({ page }) => {
  await page.setViewportSize({ width: 1366, height: 1200 });
  await page.goto('/register');
  await page.fill('#name', 'Pelanggan Ganda');
  await page.fill('#email', 'customer@shopease.test');
  await page.fill('#password', 'rahasia123');
  await page.fill('#password_confirm', 'rahasia123');
  await formAuth(page, 'register').locator('button[type=submit]').click();
  await expect(page.locator('#e-email')).toHaveText('Email sudah terdaftar.');
  await shot(page, 'r03-register-email-duplikat');
});

test('r04 registrasi sukses menuju login', async ({ page }) => {
  await page.goto('/register');
  await page.fill('#name', BARU.name);
  await page.fill('#email', BARU.email.toUpperCase());               // dinormalisasi ke huruf kecil
  await page.fill('#password', BARU.password);
  await page.fill('#password_confirm', BARU.password);
  await page.fill('#phone', '0812-3456-7811');
  await page.fill('#address', 'Jl. Kertajaya No. 5, Surabaya');
  await formAuth(page, 'register').locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/login$/);
  await expect(flash(page)).toContainText('Registrasi berhasil. Silakan login.');
  const baru = sql(`SELECT role, phone, address FROM users WHERE email='${BARU.email}'`);
  expect(baru).toContain('customer');
  expect(baru).toContain('081234567811');
  expect(baru).toContain('Jl. Kertajaya No. 5');
  await shot(page, 'r04-register-sukses-ke-login');
});

// ----------------------------------------------------------------------- Login

test('l01 halaman login', async ({ page }) => {
  await page.goto('/login');
  await expect(page.locator('h1')).toHaveText('Masuk ke ShopEase');
  await shot(page, 'l01-login');
});

test('l02 login gagal pesan generik', async ({ page }) => {
  clearCache();
  await page.goto('/login');
  await page.fill('#email', 'customer@shopease.test');
  await page.fill('#password', 'salahsalah');
  await formAuth(page, 'login').locator('button[type=submit]').click();
  await expect(flash(page)).toHaveText(/^\s*Email atau password salah\.\s*$/);
  await expect(page.locator('#password')).toHaveValue('');
  await shot(page, 'l02-login-gagal-generik');
  // email tidak terdaftar: pesan identik
  await page.fill('#email', 'tidak.ada@shopease.test');
  await page.fill('#password', 'salahsalah');
  await formAuth(page, 'login').locator('button[type=submit]').click();
  await expect(flash(page)).toHaveText(/^\s*Email atau password salah\.\s*$/);
});

test('l03 akun terkunci setelah 5 gagal', async ({ page }) => {
  clearCache();
  dbQuery("UPDATE users SET failed_login_attempts=0, locked_until=NULL WHERE email='customer@shopease.test'");
  for (let i = 0; i < 5; i++) {
    await page.goto('/login');
    await page.fill('#email', 'customer@shopease.test');
    await page.fill('#password', 'salahsalah');
    await formAuth(page, 'login').locator('button[type=submit]').click();
    await page.waitForLoadState('networkidle');
  }
  await expect(flash(page)).toContainText('beberapa menit');
  // password benar saat terkunci tetap ditolak
  await page.fill('#email', 'customer@shopease.test');
  await page.fill('#password', 'Customer12345');
  await formAuth(page, 'login').locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/login/);
  await expect(flash(page)).toContainText('Email atau password salah.');
  await expect(flash(page)).toContainText('Terlalu banyak percobaan, coba lagi beberapa menit.');
  await shot(page, 'l03-login-terkunci');
  // buka kunci (simulasi 5 menit berlalu) agar uji berikutnya bisa login
  dbQuery("UPDATE users SET failed_login_attempts=0, locked_until=NULL WHERE email='customer@shopease.test'");
});

test('email tidak terdaftar gagal 5 kali mendapat pesan terkunci yang sama', async ({ page }) => {
  clearCache();
  const pesan = 'Email atau password salah. Terlalu banyak percobaan, coba lagi beberapa menit.';
  for (let i = 0; i < 5; i++) {
    await page.goto('/login');
    await page.fill('#email', 'hantu@shopease.test');
    await page.fill('#password', 'salahsalah');
    await formAuth(page, 'login').locator('button[type=submit]').click();
    await page.waitForLoadState('networkidle');
  }
  await expect(flash(page)).toHaveText(new RegExp('^\\s*' + pesan.replace(/\./g, '\\.') + '\\s*$'));
});

test('open redirect eksternal diabaikan, path internal diikuti', async ({ page }) => {
  await loginUi(page, 'customer@shopease.test', 'Customer12345');   // memastikan login normal
  await page.context().clearCookies();
  clearCache();
  await page.goto('/login?redirect_to=' + encodeURIComponent('https://evil.example'));
  await expect(page.locator('input[name=redirect_to]')).toHaveCount(0);
  await page.fill('#email', 'customer@shopease.test');
  await page.fill('#password', 'Customer12345');
  await formAuth(page, 'login').locator('button[type=submit]').click();
  await expect(page).toHaveURL('http://localhost:8080/');
  await page.context().clearCookies();
  // tamu menekan "Tambah ke Keranjang": diarahkan ke login lalu kembali ke produk
  await page.goto('/produk/kemeja-linen-putih');
  await page.getByRole('link', { name: 'Tambah ke Keranjang' }).click();
  await expect(page).toHaveURL(/\/login\?redirect_to=%2Fproduk%2Fkemeja-linen-putih/);
  clearCache();
  await page.fill('#email', 'customer@shopease.test');
  await page.fill('#password', 'Customer12345');
  await formAuth(page, 'login').locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/produk\/kemeja-linen-putih$/);
  await expect(page.locator('[data-bs-toggle=tooltip]')).toBeVisible();
  await page.context().clearCookies();
});

test('l04 customer di beranda dengan navbar login', async ({ page }) => {
  await loginUi(page, 'customer@shopease.test', 'Customer12345');
  await expect(page).toHaveURL('http://localhost:8080/');
  await expect(flash(page)).toContainText('Selamat datang, Pelanggan Contoh.');
  await expect(page.locator('.role-badge').first()).toHaveText('Customer');
  await expect(page.locator('a:has-text("Masuk")')).toHaveCount(0);
  await page.click('#menuUser');
  await expect(page.getByRole('button', { name: 'Keluar' })).toBeVisible();
  await page.evaluate(() => window.scrollTo(0, 0));
  await shot(page, 'l04-customer-beranda-navbar-login');
});

test('l05 customer ke admin ditolak', async ({ page }) => {
  await loginUi(page, 'customer@shopease.test', 'Customer12345');
  await page.goto('/admin');
  await expect(page).toHaveURL('http://localhost:8080/');
  await expect(flash(page)).toContainText('Kamu tidak punya akses ke halaman itu.');
  await shot(page, 'l05-customer-akses-admin-ditolak');
  await page.goto('/operator');
  await expect(page).toHaveURL('http://localhost:8080/');
});

// ------------------------------------------------------------------------ Akun

test('a01 profil, a02 ubah password gagal, a03 sukses, o01 logout', async ({ page }) => {
  await loginUi(page, 'customer@shopease.test', 'Customer12345');
  await page.goto('/akun');
  await expect(page.locator('h2').first()).toHaveText('Ringkasan akun');

  await page.goto('/akun/profil');
  await page.fill('#phone', '0812-3456-7899');
  await page.fill('#address', 'Jl. Raya Darmo No. 21, Surabaya');
  await page.click('form[action$="/akun/profil"] button[type=submit]');
  await expect(flash(page)).toContainText('Profil berhasil diperbarui.');
  await expect(page.locator('#phone')).toHaveValue('081234567899');
  await shot(page, 'a01-akun-profil', true);

  await page.fill('#phone', '12345');
  await page.click('form[action$="/akun/profil"] button[type=submit]');
  await expect(page.locator('#e-phone')).toContainText('Nomor telepon tidak valid');

  await page.goto('/akun/password');
  await page.fill('#current_password', 'salahsalah');
  await page.fill('#new_password', 'password123');
  await page.fill('#new_password_confirm', 'beda12345');
  await page.click('form[action$="/akun/password"] button[type=submit]');
  await expect(page.locator('#e-current_password')).toHaveText('Password lama salah.');
  await expect(page.locator('#e-new_password')).toHaveText('Password terlalu umum. Pilih password lain.');
  await expect(page.locator('#e-new_password_confirm')).toHaveText('Konfirmasi password tidak sama.');
  await shot(page, 'a02-ubah-password-gagal', true);

  await page.fill('#current_password', 'Customer12345');
  await page.fill('#new_password', 'Customer12345');
  await page.fill('#new_password_confirm', 'Customer12345');
  await page.click('form[action$="/akun/password"] button[type=submit]');
  await expect(page.locator('#e-new_password')).toContainText('tidak boleh sama');

  await page.fill('#current_password', 'Customer12345');
  await page.fill('#new_password', 'Pelanggan2026');
  await page.fill('#new_password_confirm', 'Pelanggan2026');
  await page.click('form[action$="/akun/password"] button[type=submit]');
  await expect(flash(page)).toContainText('Password berhasil diubah.');
  await expect(page.locator('.role-badge').first()).toBeVisible();   // tetap login
  await shot(page, 'a03-ubah-password-sukses', true);

  await page.click('#menuUser');
  await page.getByRole('button', { name: 'Keluar' }).click();
  await expect(page).toHaveURL(/\/login$/);
  await expect(flash(page)).toContainText('Anda berhasil logout.');
  await expect(page.locator('a:has-text("Daftar")').first()).toBeVisible();
  await shot(page, 'o01-logout');
  await page.goto('/akun');                                           // sesi sudah berakhir
  await expect(page).toHaveURL(/\/login\?redirect_to=%2Fakun/);
  // password lama tidak berlaku lagi
  clearCache();
  await page.fill('#email', 'customer@shopease.test');
  await page.fill('#password', 'Customer12345');
  await formAuth(page, 'login').locator('button[type=submit]').click();
  await expect(flash(page)).toContainText('Email atau password salah.');
  dbQuery("UPDATE users SET failed_login_attempts=0, locked_until=NULL WHERE email='customer@shopease.test'");
});

// ----------------------------------------------------------------------- Admin

test('l06 dashboard admin, u01 daftar, u02 konfirmasi, u03 log', async ({ page }) => {
  await loginUi(page, 'admin@shopease.test', 'Admin12345');
  await expect(page).toHaveURL('http://localhost:8080/admin');
  await expect(page.locator('h1')).toHaveText('Dashboard admin');
  await expect(page.locator('.stat-card')).toHaveCount(4);
  await expect(page.locator('.bar-list li')).toHaveCount(7);
  await shot(page, 'l06-admin-dashboard', true);

  await page.goto('/admin/users');
  await expect(page.locator('body')).not.toContainText('$2y$');
  await expect(page.locator('tbody tr')).toHaveCount(4);
  await expect(page.locator('.role-form')).toHaveCount(3);          // admin tidak punya form untuk dirinya
  await expect(page.getByText('Tidak bisa mengubah dirimu sendiri')).toBeVisible();
  await shot(page, 'u01-admin-users', true);

  await page.fill('#f-q', 'dimas');
  await page.click('.filter-bar button[type=submit]');
  await expect(page.locator('tbody tr')).toHaveCount(1);
  const baris = page.locator('tbody tr').first();
  await baris.locator('select').selectOption('operator');
  await baris.getByRole('button', { name: 'Ubah' }).click();
  await expect(page.locator('#modalRoleIsi')).toHaveText('Ubah role Dimas Baru dari customer menjadi operator?');
  await page.waitForTimeout(500);
  await shot(page, 'u02-ubah-role-konfirmasi');
  await page.click('#modalRoleYa');
  await expect(flash(page)).toContainText('diubah dari customer menjadi operator');
  expect(sql(`SELECT role FROM users WHERE email='${BARU.email}'`)).toContain('operator');

  await page.goto('/admin/logs?event=login_failed');
  await expect(page.locator('.ev-login_failed').first()).toBeVisible();
  await expect(page.locator('.ev-login_success')).toHaveCount(0);
  await shot(page, 'u03-admin-logs', true);
  for (const e of ['register', 'login_success', 'login_failed', 'locked', 'logout', 'password_changed', 'role_changed']) {
    await page.goto('/admin/logs?event=' + e);
    await expect(page.locator('.ev-' + e).first(), e).toBeVisible();
  }
  await page.goto('/operator');                                       // kebijakan: admin boleh masuk
  await expect(page.locator('h1')).toHaveText('Dashboard operator');
});

test('l07 dashboard operator', async ({ page }) => {
  await loginUi(page, 'operator@shopease.test', 'Operator12345');
  await expect(page).toHaveURL('http://localhost:8080/operator');
  await expect(page.locator('h1')).toHaveText('Dashboard operator');
  await shot(page, 'l07-operator-dashboard');
  await page.goto('/admin');
  await expect(page).toHaveURL('http://localhost:8080/');
});

// ---------------------------------------------------------------------- Mobile

test('m01 login mobile dan m02 navbar login mobile', async ({ browser }) => {
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
  const page = await ctx.newPage();
  await page.goto('/login');
  await expect(page.locator('h1')).toBeVisible();
  await shot(page, 'm01-mobile-login');
  await loginUi(page, 'customer@shopease.test', 'Pelanggan2026');
  await expect(page).toHaveURL('http://localhost:8080/');
  await page.click('.navbar-toggler');
  await page.waitForTimeout(500);
  await page.click('#menuUser');
  await page.waitForTimeout(300);
  await expect(page.getByRole('button', { name: 'Keluar' })).toBeVisible();
  await shot(page, 'm02-mobile-navbar-login');
  await ctx.close();
});

for (const lebar of [360, 768, 1024, 1440]) {
  test(`responsif ${lebar}px tanpa scroll horizontal`, async ({ browser }) => {
    const ctx = await browser.newContext({ viewport: { width: lebar, height: 800 } });
    const page = await ctx.newPage();
    const cek = async (url) => {
      await page.goto(url);
      await page.waitForLoadState('networkidle');
      const w = await page.evaluate(() => document.documentElement.scrollWidth);
      expect(w, `${url} pada ${lebar}px`).toBeLessThanOrEqual(lebar);
    };
    for (const u of ['/login', '/register', '/', '/produk/kemeja-linen-putih']) await cek(u);
    await loginUi(page, 'admin@shopease.test', 'Admin12345');
    for (const u of ['/admin', '/admin/users', '/admin/logs', '/akun/profil', '/akun/password', '/operator']) await cek(u);
    await ctx.close();
  });
}

// -------------------------------------------------------------- Bukti terminal

function simpan(nama, teks) {
  fs.mkdirSync(TERMINAL, { recursive: true });
  fs.writeFileSync(path.join(TERMINAL, nama + '.txt'), teks);
}

test('t02 struktur tabel users, t03 hash password, t04 cara HOL update role', async ({ browser, page }) => {
  const desc = sql('DESCRIBE users;');
  for (const k of ['id_user', 'name', 'email', 'password', "enum('customer','admin','operator')", 'phone', 'address', 'created_at', 'updated_at']) expect(desc).toContain(k);
  simpan('t02-describe-users', desc);
  await renderTerminal(browser, { nama: 't02-describe-users', judul: 'mariadb db_shopease', perintah: ['mariadb db_shopease -e "DESCRIBE users;"'], keluaran: desc });

  const hash = sql('SELECT id_user, email, LEFT(password,30) AS password, role FROM users;');
  expect(hash).toContain('$2y$10$');
  expect(hash).not.toContain('Admin12345');
  simpan('t03-password-hash', hash);
  await renderTerminal(browser, { nama: 't03-password-hash', judul: 'mariadb db_shopease', perintah: ['mariadb db_shopease -e "SELECT id_user, email, LEFT(password,30), role FROM users;"'], keluaran: hash });

  // Cara HOL bagian 13: daftar lewat form registrasi (role otomatis customer), lalu UPDATE role lewat SQL.
  const email = 'operator.hol@shopease.test';
  await page.goto('/register');
  await page.fill('#name', 'Operator Hol');
  await page.fill('#email', email);
  await page.fill('#password', 'rahasia123');
  await page.fill('#password_confirm', 'rahasia123');
  await formAuth(page, 'register').locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/login$/);
  const sebelum = sql(`SELECT id_user, email, role FROM users WHERE email='${email}';`);
  expect(sebelum).toContain('customer');
  dbQuery(`UPDATE users SET role='operator' WHERE email='${email}';`);
  const sesudah = sql(`SELECT id_user, email, role FROM users WHERE email='${email}';`);
  expect(sesudah).toContain('operator');
  const out = `# 1. Setelah registrasi lewat form: role otomatis customer\n${sebelum}\n# 2. UPDATE role (query OK)\n\n# 3. Setelah UPDATE\n${sesudah}`;
  simpan('t04-update-role-sql', out);
  await renderTerminal(browser, {
    nama: 't04-update-role-sql', judul: 'mariadb db_shopease',
    perintah: [`mariadb db_shopease -e "SELECT id_user, email, role FROM users WHERE email='${email}';"`, `mariadb db_shopease -e "UPDATE users SET role='operator' WHERE email='${email}';"`, `mariadb db_shopease -e "SELECT id_user, email, role FROM users WHERE email='${email}';"`],
    keluaran: out,
  });
});
