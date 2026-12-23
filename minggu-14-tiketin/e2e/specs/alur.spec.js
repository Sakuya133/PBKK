// Alur lengkap TIKETIN di browser (Chromium): tamu, customer, admin, organizer, petugas.
// Database di-reset dan di-seed di awal. Server harus berjalan di http://localhost:8083.
// Setiap langkah memeriksa hasilnya (assertion) lalu mengambil screenshot ke docs/images/.
const { test, expect } = require('@playwright/test');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..', '..');
const IMG = path.join(ROOT, 'docs', 'images');
const TMP = path.join(ROOT, 'e2e', 'tmp');
const TERM = path.join(ROOT, 'e2e', 'terminal');

// jalankan perintah di container PHP
const docker = (...args) => execFileSync('docker', ['compose', 'exec', '-T', 'php', ...args], { cwd: ROOT, encoding: 'utf8' });
const sql = (q) => docker('php', 'tools/sql.php', q).trim().split('\n').filter(Boolean).map((b) => b.split('\t'));
const sqlSatu = (q) => (sql(q)[0] || [])[0];

async function foto(page, nama, opsi = {}) {
  await page.waitForLoadState('networkidle');
  await page.screenshot({ path: path.join(IMG, nama + '.png'), fullPage: opsi.penuh !== false });
}

async function buatKonteks(browser, opsi = {}) {
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 800 }, locale: 'id-ID', timezoneId: 'Asia/Jakarta', ...opsi });
  const page = await ctx.newPage();
  page.on('dialog', (d) => d.accept()); // konfirmasi "Hapus/Verifikasi/Batalkan"
  return { ctx, page };
}

async function masuk(browser, email, password, opsi = {}) {
  const { ctx, page } = await buatKonteks(browser, opsi);
  await page.goto('/login');
  await page.fill('#email', email);
  await page.fill('#password', password);
  await page.click('button[type=submit]:has-text("Masuk")');
  await page.waitForLoadState('networkidle');
  return { ctx, page };
}

// pesan tiket lewat halaman detail dan checkout; mengembalikan kode booking
async function pesanTiket(page, slug, namaTiket, jumlah, namaPeserta = []) {
  await page.goto('/events/' + slug);
  await page.fill(`input[aria-label^="Jumlah ${namaTiket}"]`, String(jumlah));
  await page.click('button:has-text("Lanjut ke checkout")');
  await expect(page.locator('h1')).toHaveText('Checkout');
  for (let i = 0; i < namaPeserta.length; i++) {
    await page.locator('input[name^="attendees"]').nth(i).fill(namaPeserta[i]);
  }
  await page.click('button:has-text("Buat pesanan")');
  await page.waitForURL(/customer\/bookings\/BK/);
  return page.url().split('/').pop();
}

test.describe.configure({ mode: 'serial' });

let browserRef;
let customer; // { ctx, page } customer baru hasil registrasi
let admin;
let kodeLunas; // booking yang lunas lewat gateway
let kodeTiket; // kode tiket pertama milik customer
let kodeManual; // booking dengan konfirmasi manual
let eventBaruId; // acara yang dibuat admin

test.beforeAll(async ({ browser }) => {
  browserRef = browser;
  fs.mkdirSync(IMG, { recursive: true });
  fs.mkdirSync(TMP, { recursive: true });
  fs.mkdirSync(TERM, { recursive: true });
  // database bersih: migrasi ulang dan seed
  docker('sh', '-c', 'php spark migrate:refresh -f > /dev/null 2>&1 && php spark db:seed DatabaseSeeder > /dev/null 2>&1 && rm -f public/uploads/posters/[0-9a-f]*.* && find writable/cache -type f ! -name index.html -delete && true');
});

test.afterAll(async () => {
  for (const c of [customer, admin]) {
    if (c) await c.ctx.close();
  }
});

// ---------------------------------------------------------------- tamu: katalog dan registrasi
test.describe('1. Katalog dan autentikasi', () => {
  test('katalog acara, pencarian, dan tampilan HP', async ({ page, browser }) => {
    await page.goto('/events');
    await expect(page.locator('.event-card')).toHaveCount(8); // 10 acara, 1 draft, 1 sudah lewat
    await foto(page, '01-katalog');

    await page.fill('input[name=q]', 'konser');
    await page.click('button:has-text("Cari")');
    await expect(page.locator('.event-card')).toHaveCount(1);
    await expect(page.locator('.event-card h3')).toContainText('Konser Senja di Pantai');
    await foto(page, '02-katalog-pencarian');

    await page.goto('/events?kategori=1&urut=murah');
    await expect(page.locator('.event-card').first()).toBeVisible();
    await foto(page, '03-katalog-filter-kategori');

    const hp = await buatKonteks(browser, { viewport: { width: 390, height: 844 }, isMobile: true, deviceScaleFactor: 2 });
    await hp.page.goto('/events');
    await foto(hp.page, '04-katalog-hp');
    await hp.ctx.close();
  });

  test('detail acara menampilkan kategori tiket dan stok', async ({ page }) => {
    await page.goto('/events/konser-senja-di-pantai');
    await expect(page.locator('h1')).toHaveText('Konser Senja di Pantai');
    await expect(page.locator('.tiket-row')).toHaveCount(2);
    await expect(page.locator('a:has-text("Masuk untuk memesan")')).toBeVisible();
    await foto(page, '05-detail-acara');
  });

  test('acara draft tidak bisa dibuka publik', async ({ page }) => {
    const respon = await page.goto('/events/malam-musik-akustik-pelabuhan');
    expect(respon.status()).toBe(404);
  });

  test('registrasi: validasi lalu berhasil', async ({ browser }) => {
    const { ctx, page } = await buatKonteks(browser);
    await page.goto('/register');
    await page.fill('#name', 'Ratna Wulandari');
    await page.fill('#email', 'ratna.uji@tiketin.test');
    await page.fill('#phone', '081355500123');
    await page.fill('#password', 'abc'); // terlalu pendek
    await page.fill('#password_confirm', 'abc');
    await page.evaluate(() => document.querySelectorAll('input').forEach((i) => i.removeAttribute('minlength')));
    await page.click('button:has-text("Buat Akun")');
    await expect(page.locator('.alert-danger')).toContainText('minimal');
    await foto(page, '06-registrasi-validasi');

    await page.fill('#name', 'Ratna Wulandari');
    await page.fill('#email', 'ratna.uji@tiketin.test');
    await page.fill('#phone', '081355500123');
    await page.fill('#password', 'Rahasia123');
    await page.fill('#password_confirm', 'Rahasia123');
    await page.click('button:has-text("Buat Akun")');
    await expect(page).toHaveURL(/\/login/);
    await expect(page.locator('.alert-success')).toContainText('Akun berhasil dibuat');
    await foto(page, '07-registrasi-berhasil');
    await ctx.close();
  });

  test('login gagal lalu berhasil sebagai customer baru', async ({ browser }) => {
    const { ctx, page } = await buatKonteks(browser);
    await page.goto('/login');
    await page.fill('#email', 'ratna.uji@tiketin.test');
    await page.fill('#password', 'salahsalah');
    await page.click('button[type=submit]:has-text("Masuk")');
    await expect(page.locator('.alert-danger')).toContainText('Email atau password salah');
    await foto(page, '08-login-gagal');

    await page.fill('#email', 'ratna.uji@tiketin.test');
    await page.fill('#password', 'Rahasia123');
    await page.click('button[type=submit]:has-text("Masuk")');
    await expect(page).toHaveURL(/customer\/dashboard/);
    await expect(page.locator('.alert-success')).toContainText('Berhasil masuk');
    await foto(page, '09-dashboard-customer');
    customer = { ctx, page };
  });
});

// ---------------------------------------------------------------- customer: booking, bayar, tiket
test.describe('2. Booking dan pembayaran', () => {
  test('pilih tiket dan checkout', async () => {
    const { page } = customer;
    await page.goto('/events/konser-senja-di-pantai');
    await page.fill('input[aria-label^="Jumlah Festival"]', '2');
    await foto(page, '10-pilih-tiket', { penuh: false });
    await page.click('button:has-text("Lanjut ke checkout")');
    await expect(page.locator('h1')).toHaveText('Checkout');
    await page.locator('input[name^="attendees"]').nth(1).fill('Bagas Wirawan');
    // total di ringkasan: 2 x 180.000 + biaya admin 5.000
    await expect(page.locator('tr.fw-bold')).toContainText('Rp365.000');
    await foto(page, '11-checkout');
  });

  test('buat pesanan: status Pending dengan hitung mundur', async () => {
    const { page } = customer;
    await page.click('button:has-text("Buat pesanan")');
    await page.waitForURL(/customer\/bookings\/BK/);
    kodeLunas = page.url().split('/').pop();
    await expect(page.locator('.alert-success')).toContainText('Booking terbentuk');
    await expect(page.locator('h1 .badge')).toHaveText('Pending');
    await expect(page.locator('#hitung-mundur')).toHaveText(/1[45]:\d\d/);
    await foto(page, '12-booking-menunggu-bayar');
  });

  test('pilih metode lalu bayar lewat simulator gateway', async () => {
    const { page } = customer;
    await page.check('input[value=virtual_account]');
    await page.click('button:has-text("Bayar Rp365.000")');
    await expect(page).toHaveURL(/\/gateway\/PAY-/);
    await expect(page.locator('.gateway-head')).toContainText('PayGate Simulator');
    await foto(page, '13-gateway-simulator');

    await page.click('button:has-text("Bayar sekarang")');
    await page.waitForURL(/customer\/bookings\/BK/);
    await expect(page.locator('.alert-success').first()).toContainText('Pembayaran berhasil');
    await expect(page.locator('h1 .badge')).toHaveText('Paid');
    await expect(page.locator('a:has-text("Lihat tiket")')).toHaveCount(2);
    await foto(page, '14-booking-lunas');
  });

  test('Tiket Saya, e-tiket dengan QR, tampilan HP, dan PDF', async ({ browser }) => {
    const { page, ctx } = customer;
    await page.goto('/customer/tickets');
    await expect(page.locator('.panel-card')).toHaveCount(2);
    await foto(page, '15-tiket-saya');

    await page.click('a:has-text("Lihat QR") >> nth=0');
    await expect(page.locator('.etiket-stub img')).toBeVisible();
    kodeTiket = (await page.locator('.etiket-stub .kode').innerText()).trim();
    expect(kodeTiket).toMatch(/^TKT-[0-9A-F]{10}$/);
    await foto(page, '16-etiket-qr');

    // tampilan HP memakai sesi yang sama
    const state = await ctx.storageState();
    const hp = await buatKonteks(browser, { viewport: { width: 390, height: 844 }, isMobile: true, deviceScaleFactor: 2, storageState: state });
    await hp.page.goto('/customer/tickets/' + kodeTiket);
    await expect(hp.page.locator('.etiket-stub img')).toBeVisible();
    await foto(hp.page, '17-etiket-qr-hp');
    await hp.ctx.close();

    // PDF: unduh lalu render halaman pertama menjadi PNG
    const respon = await page.request.get('/customer/tickets/' + kodeTiket + '/pdf');
    expect(respon.status()).toBe(200);
    expect(respon.headers()['content-type']).toContain('application/pdf');
    const pdf = path.join(TMP, 'tiket.pdf');
    fs.writeFileSync(pdf, await respon.body());
    expect(fs.readFileSync(pdf).subarray(0, 4).toString()).toBe('%PDF');
    execFileSync('pdftoppm', ['-r', '90', '-png', '-singlefile', pdf, path.join(IMG, '18-etiket-pdf')]);
    fs.unlinkSync(pdf);
  });

  test('stok tidak cukup ditolak server', async () => {
    const { page } = customer;
    // sisa Balkon tinggal 1, input dipaksa 2 (menghapus batas di browser untuk menguji server)
    await page.goto('/events/pentas-teater-anak-negeri');
    await page.evaluate(() => document.querySelector('input[aria-label^="Jumlah Balkon"]').removeAttribute('max'));
    await page.fill('input[aria-label^="Jumlah Balkon"]', '2');
    await page.click('button:has-text("Lanjut ke checkout")');
    await expect(page).toHaveURL(/events\/pentas-teater-anak-negeri/);
    await expect(page.locator('.alert-danger')).toContainText('tinggal 1');
    await foto(page, '19-stok-tidak-cukup');
  });

  test('booking kedaluwarsa otomatis dan stok dilepas', async () => {
    const { page } = customer;
    const reserved = () => Number(sqlSatu("SELECT t.reserved_qty FROM ticket_categories t JOIN events e ON e.id=t.event_id WHERE e.slug='workshop-ui-ux-untuk-pemula' AND t.ticket_name='Regular'"));
    const awal = reserved(); // sudah ada satu booking pending dari seeder
    const kode = await pesanTiket(page, 'workshop-ui-ux-untuk-pemula', 'Regular', 2, ['Ratna Wulandari', 'Teman Ratna']);
    expect(reserved()).toBe(awal + 2);

    // majukan waktu: batas bayar sudah lewat, lalu jalankan perintah kedaluwarsa
    sql(`UPDATE bookings SET expired_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE booking_code = '${kode}'`);
    const keluaran = docker('php', 'spark', 'tiketin:expire');
    expect(keluaran).toContain('1 booking dikedaluwarsakan');
    fs.writeFileSync(path.join(TERM, 'expire.txt'), keluaran);

    await page.goto('/customer/bookings/' + kode);
    await expect(page.locator('h1 .badge')).toHaveText('Expired');
    await expect(page.locator('.alert-secondary')).toContainText('kedaluwarsa');
    expect(reserved()).toBe(awal);
    await foto(page, '20-booking-kedaluwarsa');
  });

  test('pembatalan oleh customer', async () => {
    const { page } = customer;
    const kode = await pesanTiket(page, 'bootcamp-karier-mahasiswa', 'Peserta', 1, ['Ratna Wulandari']);
    await page.click('button:has-text("Batalkan booking")');
    await expect(page.locator('h1 .badge')).toHaveText('Cancelled');
    await expect(page.locator('.alert-success')).toContainText('stok dikembalikan');
    await foto(page, '21-booking-dibatalkan');
  });

  test('konfirmasi manual menunggu verifikasi admin', async () => {
    const { page } = customer;
    kodeManual = await pesanTiket(page, 'festival-kuliner-nusantara', 'Tiket Masuk', 2, ['Ratna Wulandari', 'Adik Ratna']);
    await page.check('input[value=manual]');
    await page.click('button:has-text("Bayar Rp")');
    await expect(page.locator('.alert-info')).toContainText('Menunggu verifikasi admin');
    await foto(page, '22-pembayaran-manual-menunggu');
  });

  test('Pesanan Saya dan Riwayat Pembayaran', async () => {
    const { page } = customer;
    await page.goto('/customer/bookings');
    await expect(page.locator('tbody tr')).toHaveCount(4);
    await foto(page, '23-pesanan-saya');
    await page.goto('/customer/payments');
    await foto(page, '24-riwayat-pembayaran');
  });
});

// ---------------------------------------------------------------- admin
test.describe('3. Panel admin', () => {
  test('dashboard admin dengan grafik', async ({ browser }) => {
    admin = await masuk(browser, 'admin@tiketin.test', 'Admin12345');
    const { page } = admin;
    await expect(page).toHaveURL(/admin\/dashboard/);
    await expect(page.locator('canvas')).toHaveCount(3);
    await page.waitForTimeout(1500); // tunggu animasi grafik selesai
    await foto(page, '30-dashboard-admin');
  });

  test('kelola acara: daftar, upload palsu ditolak, upload sah, tersimpan', async () => {
    const { page } = admin;
    await page.goto('/admin/events');
    await expect(page.locator('tbody tr').first()).toBeVisible();
    await foto(page, '31-admin-daftar-acara');

    await page.goto('/admin/events/new');
    await page.fill('#event_name', 'Pentas Musik Kampus 2027');
    await page.selectOption('#category_id', { label: 'Konser dan Pertunjukan' });
    await page.selectOption('#organizer_id', { label: 'Cakrawala Kreasi' });
    await page.fill('#description', 'Pentas musik mahasiswa dari lima kampus dengan panggung terbuka.');
    await page.fill('#event_date', '2027-02-20');
    await page.fill('#start_time', '15:00');
    await page.fill('#end_time', '21:00');
    await page.fill('#venue', 'Lapangan Utama Kampus');
    await page.fill('#address', 'Jl. Kampus Merdeka No. 1, Malang');
    await page.selectOption('#status', 'published');

    // berkas teks bernama .png harus ditolak
    const palsu = path.join(TMP, 'palsu.png');
    fs.writeFileSync(palsu, 'ini bukan gambar, hanya teks biasa\n');
    await page.setInputFiles('#poster', palsu);
    await page.click('button:has-text("Simpan")');
    await expect(page.locator('.alert-danger')).toContainText('Poster harus berupa gambar');
    await foto(page, '32-upload-poster-palsu-ditolak');
    fs.unlinkSync(palsu);

    // poster sah
    await page.setInputFiles('#poster', path.join(ROOT, 'e2e', 'fixtures', 'poster-pentas-musik-kampus.jpg'));
    await expect(page.locator('#event_name')).toHaveValue('Pentas Musik Kampus 2027'); // isian dipertahankan
    await page.click('button:has-text("Simpan")');
    await expect(page).toHaveURL(/admin\/events\/\d+$/);
    eventBaruId = page.url().match(/events\/(\d+)$/)[1];
    await expect(page.locator('.alert-success')).toContainText('Acara tersimpan');
    const berkas = await page.locator('.panel-card img').first().getAttribute('src');
    expect(berkas).toMatch(/uploads\/posters\/[0-9a-f]{24}\.jpg$/); // nama acak, bukan nama asli
    await foto(page, '33-acara-tersimpan');
  });

  test('kategori tiket: tambah dan tampil', async () => {
    const { page } = admin;
    await page.goto(`/admin/events/${eventBaruId}/tickets/new`);
    await page.fill('#ticket_name', 'Presale');
    await page.fill('#price', '75000');
    await page.fill('#quota', '50');
    await page.fill('#max_per_order', '4');
    await page.fill('#sale_start', '2026-12-01T00:00');
    await page.fill('#sale_end', '2027-02-19T23:59');
    await foto(page, '34-tiket-form');
    await page.click('button:has-text("Simpan")');
    await expect(page.locator('.alert-success')).toContainText('Kategori tiket ditambahkan');
    await expect(page.locator('table tr', { hasText: 'Presale' })).toContainText('50');

    // tambah satu kategori lagi
    await page.goto(`/admin/events/${eventBaruId}/tickets/new`);
    await page.fill('#ticket_name', 'Reguler');
    await page.fill('#price', '100000');
    await page.fill('#quota', '200');
    await page.fill('#max_per_order', '5');
    await page.fill('#sale_start', '2026-12-01T00:00');
    await page.fill('#sale_end', '2027-02-19T23:59');
    await page.click('button:has-text("Simpan")');
    await expect(page.locator('table tr', { hasText: 'Reguler' })).toBeVisible();

    // tugaskan petugas
    await page.selectOption('select[name=officer_id]', { label: 'Petugas Dua (officer2@tiketin.test)' });
    await page.click('button:has-text("Tugaskan")');
    await expect(page.locator('.alert-success')).toContainText('Petugas ditugaskan');
    await foto(page, '35-acara-kelola-tiket-petugas');

    // muncul di katalog publik
    await page.goto('/events?q=Pentas+Musik');
    await expect(page.locator('.event-card')).toHaveCount(1);
  });

  test('kategori acara, pengguna, dan log aktivitas', async () => {
    const { page } = admin;
    await page.goto('/admin/event-categories');
    await expect(page.locator('tbody tr')).toHaveCount(5);
    await foto(page, '36-kategori-acara');
    await page.goto('/admin/users');
    await expect(page.locator('tbody tr').first()).toBeVisible();
    await foto(page, '37-pengguna');
    await page.goto('/admin/users/new');
    await foto(page, '38-pengguna-form');
    await page.goto('/admin/activity-logs');
    await expect(page.locator('code', { hasText: 'login' }).first()).toBeVisible();
    await foto(page, '39-log-aktivitas');
  });

  test('booking, pembayaran, verifikasi manual, e-tiket, kehadiran', async () => {
    const { page } = admin;
    await page.goto('/admin/bookings');
    await expect(page.locator('tbody tr').first()).toBeVisible();
    await foto(page, '40-admin-booking');
    await page.goto('/admin/bookings/' + kodeLunas);
    await expect(page.locator('h1 .badge')).toHaveText('Paid');
    await foto(page, '41-admin-booking-detail');

    await page.goto('/admin/payments?status=pending');
    await expect(page.locator('tbody tr', { hasText: kodeManual })).toBeVisible();
    await foto(page, '42-admin-pembayaran-pending');
    await page.locator('tbody tr', { hasText: kodeManual }).locator('button:has-text("Verifikasi")').click();
    await expect(page.locator('.alert-success')).toContainText('Pembayaran lunas');
    await page.goto('/admin/bookings/' + kodeManual);
    await expect(page.locator('h1 .badge')).toHaveText('Paid');
    await foto(page, '43-pembayaran-diverifikasi');

    await page.goto('/admin/payments');
    await expect(page.locator('text=Log callback gateway')).toBeVisible();
    await foto(page, '44-admin-pembayaran-log-webhook');
    await page.goto('/admin/etickets');
    await foto(page, '45-admin-etiket');
    await page.goto('/admin/checkins');
    await foto(page, '46-admin-kehadiran');
  });

  test('refund manual', async () => {
    const { page } = admin;
    await page.goto('/admin/bookings/' + kodeManual);
    await page.click('button:has-text("Refund manual")');
    await expect(page.locator('.alert-success')).toContainText('Refund dicatat');
    await expect(page.locator('h1 .badge')).toHaveText('Refunded');
    await foto(page, '47-refund-berhasil');
  });
});

// ---------------------------------------------------------------- laporan
test.describe('4. Laporan', () => {
  test('laporan di web, PDF, dan Excel', async () => {
    const { page } = admin;
    await page.goto('/admin/reports?jenis=penjualan');
    await expect(page.locator('h2:has-text("Penjualan Tiket")')).toBeVisible();
    await foto(page, '50-laporan-penjualan');
    await page.goto('/admin/reports?jenis=pendapatan');
    await foto(page, '51-laporan-pendapatan');

    // PDF
    const pdf = await page.request.get('/admin/reports/pdf?jenis=pendapatan');
    expect(pdf.status()).toBe(200);
    expect(pdf.headers()['content-type']).toContain('application/pdf');
    expect(pdf.headers()['content-disposition']).toContain('attachment');
    const berkasPdf = path.join(TMP, 'laporan.pdf');
    fs.writeFileSync(berkasPdf, await pdf.body());
    expect(fs.readFileSync(berkasPdf).subarray(0, 4).toString()).toBe('%PDF');
    execFileSync('pdftoppm', ['-r', '80', '-f', '1', '-l', '1', '-png', '-singlefile', berkasPdf, path.join(IMG, '52-laporan-pdf')]);
    fs.unlinkSync(berkasPdf);

    // Excel: simpan, baca isinya lewat PhpSpreadsheet, simpan sebagai JSON untuk dirender menjadi gambar
    const xlsx = await page.request.get('/admin/reports/xlsx?jenis=penjualan');
    expect(xlsx.status()).toBe(200);
    expect(xlsx.headers()['content-type']).toContain('spreadsheetml');
    fs.writeFileSync(path.join(TMP, 'laporan.xlsx'), await xlsx.body());
    const isi = docker('php', 'tools/dump_xlsx.php', '/app/e2e/tmp/laporan.xlsx');
    fs.writeFileSync(path.join(TERM, 'laporan-xlsx.json'), isi);
    const data = JSON.parse(isi);
    expect(data.baris[3][0]).toBe('Kode Booking');
    expect(data.baris.length).toBeGreaterThan(5);
  });
});

// ---------------------------------------------------------------- organizer
test.describe('5. Organizer dibatasi ke acaranya', () => {
  test('dashboard dan daftar acara organizer', async ({ browser }) => {
    const org = await masuk(browser, 'organizer1@tiketin.test', 'Organizer12345');
    const { page } = org;
    await expect(page.locator('h1')).toContainText('Organizer');
    await page.waitForTimeout(1500);
    await foto(page, '60-dashboard-organizer');
    await page.goto('/admin/events');
    await expect(page.locator('tbody tr', { hasText: 'Workshop UI/UX' })).toHaveCount(0); // milik organizer lain
    await foto(page, '61-organizer-daftar-acara');

    // acara organizer lain: 404
    const idLain = sqlSatu("SELECT id FROM events WHERE slug='workshop-ui-ux-untuk-pemula'");
    const respon = await page.goto('/admin/events/' + idLain);
    expect(respon.status()).toBe(404);
    await foto(page, '62-organizer-acara-lain-404');
    expect((await page.goto('/admin/users')).status()).toBe(403);
    await foto(page, '63-organizer-akses-ditolak');
    await org.ctx.close();
  });
});

// ---------------------------------------------------------------- petugas check-in
test.describe('6. Check-in petugas', () => {
  const tiketValid = (slug, n = 0) => sql(`SELECT e.qr_token, e.ticket_code FROM e_tickets e JOIN booking_items i ON i.id=e.booking_item_id JOIN bookings b ON b.id=i.booking_id JOIN events ev ON ev.id=b.event_id WHERE ev.slug='${slug}' AND e.status='valid' AND b.status='paid' ORDER BY e.id LIMIT ${n},1`)[0];
  const idEvent = (slug) => sqlSatu(`SELECT id FROM events WHERE slug='${slug}'`);

  async function periksa(page, kode) {
    await page.fill('#kode', kode);
    // tunggu jawaban server untuk permintaan scan ini, bukan sisa hasil sebelumnya
    await Promise.all([
      page.waitForResponse((r) => r.url().includes('/officer/checkin/scan')),
      page.click('button:has-text("Periksa")'),
    ]);
    await page.waitForTimeout(400);
  }

  test('desktop: berhasil, sudah dipakai, tidak valid, acara lain', async ({ browser }) => {
    const off = await masuk(browser, 'officer1@tiketin.test', 'Officer12345');
    const { page } = off;
    await expect(page).toHaveURL(/officer\/checkin/);
    const seminar = idEvent('seminar-keamanan-siber-nusantara-2027');
    await page.goto('/officer/checkin?event=' + seminar);
    await foto(page, '70-checkin-halaman');

    const [token, kode] = tiketValid('seminar-keamanan-siber-nusantara-2027', 0);
    await periksa(page, token);
    await expect(page.locator('#hasil')).toHaveClass(/hasil-hijau/);
    await expect(page.locator('#hasil h2')).toHaveText('Check-in berhasil');
    await foto(page, '71-checkin-berhasil');

    await periksa(page, kode); // kode manual tiket yang sama
    await expect(page.locator('#hasil')).toHaveClass(/hasil-kuning/);
    await expect(page.locator('#hasil h2')).toHaveText('Tiket sudah dipakai');
    await foto(page, '72-checkin-sudah-dipakai');

    await periksa(page, 'deadbeefdeadbeefdeadbeefdeadbeef');
    await expect(page.locator('#hasil')).toHaveClass(/hasil-merah/);
    await expect(page.locator('#hasil h2')).toHaveText('Tiket tidak valid');
    await foto(page, '73-checkin-tidak-valid');

    const [, kodeKonser] = tiketValid('konser-senja-di-pantai', 0);
    await periksa(page, kodeKonser);
    await expect(page.locator('#hasil h2')).toHaveText('Acara tidak sesuai');
    await foto(page, '74-checkin-acara-lain');

    // riwayat dan penghitung ikut berubah
    await expect(page.locator('#jml-masuk')).toHaveText('1');
    await off.ctx.close();
  });

  test('HP: berhasil, sudah dipakai, tidak valid', async ({ browser }) => {
    const off = await masuk(browser, 'officer1@tiketin.test', 'Officer12345', { viewport: { width: 390, height: 844 }, isMobile: true, deviceScaleFactor: 2 });
    const { page } = off;
    await page.goto('/officer/checkin?event=' + idEvent('seminar-keamanan-siber-nusantara-2027'));
    const [token] = tiketValid('seminar-keamanan-siber-nusantara-2027', 0); // tiket berikutnya yang masih valid
    await periksa(page, token);
    await expect(page.locator('#hasil')).toHaveClass(/hasil-hijau/);
    await foto(page, '75-checkin-hp-berhasil');

    await periksa(page, token);
    await expect(page.locator('#hasil')).toHaveClass(/hasil-kuning/);
    await foto(page, '76-checkin-hp-sudah-dipakai');

    await periksa(page, '0123456789abcdef0123456789abcdef');
    await expect(page.locator('#hasil')).toHaveClass(/hasil-merah/);
    await foto(page, '77-checkin-hp-tidak-valid');

    // kamera (perangkat palsu Chromium): pemindai menyala
    await page.click('#btn-kamera');
    await expect(page.locator('#pemindai video')).toBeVisible({ timeout: 15000 });
    await page.waitForTimeout(800);
    await foto(page, '78-checkin-kamera-hp');
    await off.ctx.close();
  });
});

// ---------------------------------------------------------------- akses ditolak
test.describe('7. Akses ditolak', () => {
  test('customer ke halaman admin dan tamu ke halaman terlindungi', async ({ browser }) => {
    const { page } = customer;
    const respon = await page.goto('/admin/dashboard');
    expect(respon.status()).toBe(403);
    await expect(page.locator('h1')).toContainText('Akses ditolak');
    await foto(page, '80-akses-ditolak');

    const tamu = await buatKonteks(browser);
    await tamu.page.goto('/customer/bookings');
    await expect(tamu.page).toHaveURL(/login\?next=/);
    await foto(tamu.page, '81-tamu-dialihkan-ke-login');
    await tamu.ctx.close();
  });
});
