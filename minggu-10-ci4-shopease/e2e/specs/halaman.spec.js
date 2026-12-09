const { test } = require('@playwright/test');
const { resetDb, shot, pauseCarousel, dbQuery, expect } = require('../helpers');

test.describe.configure({ mode: 'serial' });
test.beforeAll(() => { resetDb(); });

test('h01 beranda desktop', async ({ page }) => {
  await page.goto('/');
  await expect(page.locator('h1.hero-title').first()).toBeVisible();
  await expect(page.locator('#h-unggulan')).toHaveText('Produk unggulan');
  await expect(page.locator('.cat-card')).toHaveCount(5);
  await expect(page.locator('body')).not.toContainText('Jaket Bomber');
  await expect(page.locator('body')).not.toContainText('Topi Baseball');
  expect(await page.locator('.product-card').count()).toBe(12);
  await pauseCarousel(page);
  await shot(page, 'h01-home-desktop', true);
});

test('h02 beranda mobile dan h03 menu terbuka', async ({ browser }) => {
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 1, isMobile: true, hasTouch: true });
  const page = await ctx.newPage();
  await page.goto('/');
  await expect(page.locator('.navbar-toggler')).toBeVisible();
  await expect(page.locator('#cari')).toBeHidden();               // pencarian ada di dalam menu
  await pauseCarousel(page);
  await shot(page, 'h02-home-mobile', true);
  await page.evaluate(() => window.scrollTo(0, 0));
  await page.click('.navbar-toggler');
  await expect(page.locator('#cari')).toBeVisible();
  await page.waitForTimeout(500);
  await shot(page, 'h03-menu-mobile-terbuka');
  await ctx.close();
});

test('a01 tentang', async ({ page }) => {
  await page.goto('/about');
  await expect(page.locator('h1')).toHaveText('Tentang ShopEase');
  await expect(page.locator('.stats')).toContainText('18');       // 18 produk aktif dari database
  await expect(page.locator('.stats')).toContainText('5');
  await shot(page, 'a01-about', true);
});

test('c01 kontak', async ({ page }) => {
  await page.goto('/contact');
  await expect(page.locator('form.form-card')).toBeVisible();
  await expect(page.locator('input[name=csrf_test_name]')).toHaveCount(1);
  await shot(page, 'c01-contact', true);
});

test('c02 validasi gagal', async ({ page }) => {
  await page.goto('/contact');
  await page.fill('#nama', 'ab');
  await page.fill('#email', 'bukan-email');
  await page.fill('#subjek', 'Tanya');
  await page.fill('#pesan', 'pendek');
  await page.click('form.form-card button[type=submit]');
  await expect(page).toHaveURL(/\/contact$/);
  await expect(page.locator('#e-nama')).toHaveText('Nama minimal 3 karakter.');
  await expect(page.locator('#e-email')).toHaveText('Format email tidak valid.');
  await expect(page.locator('#e-pesan')).toHaveText('Pesan minimal 10 karakter.');
  await expect(page.locator('#nama')).toHaveValue('ab');          // input lama dipertahankan
  await shot(page, 'c02-contact-validasi-gagal', true);
});

test('c03 kirim sukses dan tersimpan', async ({ page }) => {
  await page.goto('/contact');
  await page.fill('#nama', 'Ida Bagus Gde Dimas');
  await page.fill('#email', 'dimas@example.test');
  await page.fill('#subjek', 'Tanya stok produk');
  await page.fill('#pesan', 'Apakah Earbuds Nirkabel Aero tersedia dalam warna hitam?');
  await page.click('form.form-card button[type=submit]');
  await expect(page.locator('.alert-success')).toContainText('Pesan Anda sudah kami terima');
  const hasil = dbQuery("SELECT name, email, subject FROM contact_messages WHERE email='dimas@example.test';").stdout;
  expect(hasil).toContain('Tanya stok produk');
  await shot(page, 'c03-contact-sukses', true);
});

test('k01 katalog pencarian', async ({ page }) => {
  await page.goto('/katalog?q=bluetooth');
  await expect(page.locator('.result-count')).toContainText('produk ditemukan');
  expect(await page.locator('.product-card').count()).toBeGreaterThan(0);
  await expect(page.locator('#f-q')).toHaveValue('bluetooth');
  await shot(page, 'k01-katalog-cari', true);
});

test('k02 katalog filter dan urut', async ({ page }) => {
  await page.goto('/katalog');
  await page.selectOption('#f-kategori', 'olahraga');
  await page.selectOption('#f-sort', 'harga_desc');
  await page.click('.filter-bar button[type=submit]');
  await expect(page).toHaveURL(/kategori=olahraga/);
  await expect(page).toHaveURL(/sort=harga_desc/);
  await expect(page.locator('.product-card')).toHaveCount(4);
  const harga = (await page.locator('.product-price').allTextContents()).map((t) => parseInt(t.replace(/\D/g, ''), 10));
  expect(harga).toEqual([...harga].sort((a, b) => b - a));
  await shot(page, 'k02-katalog-filter-sort', true);
});

test('k03 kategori berdasarkan slug', async ({ page }) => {
  await page.goto('/kategori/fashion');
  await expect(page.locator('h1')).toHaveText('Fashion');
  await expect(page.locator('.product-card')).toHaveCount(3);     // 4 produk, 1 inactive
  await shot(page, 'k03-kategori-slug', true);
});

test('p01 detail produk', async ({ page }) => {
  await page.goto('/produk/earbuds-nirkabel-aero');
  await expect(page.locator('h1')).toHaveText('Earbuds Nirkabel Aero');
  await expect(page.locator('.detail-price')).toHaveText('Rp 349.000');
  await expect(page.locator('button[disabled]')).toContainText('Tambah ke Keranjang');
  await page.hover('[data-bs-toggle=tooltip]');
  await expect(page.locator('.tooltip')).toContainText('Tersedia setelah login');
  await shot(page, 'p01-detail-produk');
});

test('e01 halaman 404', async ({ page }) => {
  const r = await page.goto('/halaman-tidak-ada');
  expect(r.status()).toBe(404);
  await expect(page.locator('h1')).toHaveText('Halaman tidak ditemukan');
  await shot(page, 'e01-404');
  expect((await page.goto('/produk/jaket-bomber-hijau')).status()).toBe(404);   // inactive
  expect((await page.goto('/home/index')).status()).toBe(404);                  // auto routing mati
});

for (const lebar of [360, 768, 1024, 1440]) {
  test(`responsif ${lebar}px tanpa scroll horizontal`, async ({ browser }) => {
    const ctx = await browser.newContext({ viewport: { width: lebar, height: 800 } });
    const page = await ctx.newPage();
    for (const url of ['/', '/about', '/contact', '/katalog', '/kategori/fashion', '/produk/earbuds-nirkabel-aero', '/halaman-tidak-ada']) {
      await page.goto(url);
      await page.waitForLoadState('networkidle');
      const lebarDokumen = await page.evaluate(() => document.documentElement.scrollWidth);
      expect(lebarDokumen, `${url} pada ${lebar}px`).toBeLessThanOrEqual(lebar);
    }
    await ctx.close();
  });
}
