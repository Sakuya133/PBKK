const { test } = require('@playwright/test');
const { resetDb, shot, csrf, expect } = require('../helpers');

const S = '/siakad';
const PW = 'Siakad#2026';
test.describe.configure({ mode: 'serial' });
test.beforeAll(() => resetDb('siakad'));

async function login(page, user) {
  await page.goto(`${S}/login`);
  await page.fill('#username', user);
  await page.fill('#password', PW);
  await page.click('#btn-login');
  await expect(page).toHaveURL(`${S}/`);
}
async function ambil(page, kelas) {
  await page.locator(`tr[data-kelas="${kelas}"] .btn-ambil`).click();
}

test('tamu diarahkan ke login dan CSRF ditolak', async ({ page }) => {
  await page.goto(`${S}/krs`);
  await expect(page).toHaveURL(`${S}/login`);
  expect((await page.request.post(`${S}/login`, { form: { username: 'admin', password: PW } })).status()).toBe(403);
  await expect(page.locator('h1')).toHaveText('SIAKAD');
  await shot(page, 's01-login');
});

test('dashboard admin', async ({ page }) => {
  await login(page, 'admin');
  await expect(page.locator('h1')).toHaveText('Dashboard Admin');
  await expect(page.getByText('2025/2026 Genap').first()).toBeVisible();
  await shot(page, 's02-dashboard-admin');
});

test('admin: master mata kuliah dan tambah data', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(`${S}/admin/matkul`);
  await expect(page.locator('.tabel-master tbody tr')).toHaveCount(12);
  // validasi: kode ganda ditolak
  await page.goto(`${S}/admin/matkul/tambah`);
  await page.fill('#f-kode', 'IF1101');
  await page.fill('#f-nama', 'Uji Kode Ganda');
  await page.fill('#f-sks', '3');
  await page.fill('#f-semester', '1');
  await page.selectOption('#f-prodi_id', { label: 'Teknik Informatika' });
  await page.click('#btn-simpan');
  await expect(page.getByText('Kode sudah dipakai.')).toBeVisible();
  await page.fill('#f-kode', 'IF1301');
  await page.fill('#f-nama', 'Pemrograman Berbasis Kerangka Kerja');
  await page.fill('#f-semester', '3');
  await page.click('#btn-simpan');
  await expect(page.locator('#flash-ok')).toContainText('berhasil disimpan');
  await expect(page.locator('.tabel-master tbody tr')).toHaveCount(13);
  await shot(page, 's03-master-matkul', true);
});

test('admin: kelas dan jadwal (validasi jam)', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(`${S}/admin/kelas/tambah`);
  await page.selectOption('#f-matkul_id', { label: 'IF1301 - Pemrograman Berbasis Kerangka Kerja' });
  await page.selectOption('#f-dosen_id', { index: 1 });
  await page.selectOption('#f-periode_id', { label: '2025/2026 Genap' });
  await page.fill('#f-nama', 'A');
  await page.selectOption('#f-hari', 'Kamis');
  await page.fill('#f-jam_mulai', '15:00');
  await page.fill('#f-jam_selesai', '14:00');
  await page.fill('#f-ruang', 'R.309');
  await page.fill('#f-kuota', '30');
  await page.click('#btn-simpan');
  await expect(page.locator('#flash-err')).toContainText('Jam selesai harus lebih besar');
  await page.fill('#f-jam_selesai', '16:30');
  await page.click('#btn-simpan');
  await expect(page.locator('#flash-ok')).toContainText('berhasil disimpan');
  await expect(page.locator('.tabel-master')).toContainText('Kamis 15:00-16:30');
  await shot(page, 's04-jadwal', true);
});

test('mahasiswa: isi KRS lalu jadwal bentrok ditolak', async ({ page, context }) => {
  await login(page, '5025241218');
  await page.goto(`${S}/krs`);
  await expect(page.locator('#total-sks')).toHaveText('0 / 24');
  await ambil(page, 'IF1201-A');                      // Senin 07:30-10:00
  await expect(page.locator('#flash-ok')).toContainText('Struktur Data');
  await ambil(page, 'IF1206-A');                      // Rabu 10:30-13:00
  await expect(page.locator('#total-sks')).toHaveText('7 / 24');
  await shot(page, 's05-krs-mahasiswa', true);
  await ambil(page, 'IF1202-A');                      // Senin 09:00-11:30 bentrok dengan Struktur Data
  await expect(page.locator('#flash-err')).toContainText('Jadwal bentrok dengan Struktur Data');
  await expect(page.locator('#tabel-krs')).not.toContainText('Basis Data');
  await shot(page, 's06-krs-bentrok-ditolak', true);
  // Tombol Ambil disembunyikan untuk matkul yang sama, tetapi server tetap menolak bila dipaksa lewat POST
  await expect(page.locator('tr[data-kelas="IF1201-B"] .btn-ambil')).toHaveCount(0);
  const token = await csrf(context, 'sia_csrf');
  const paksa = await page.request.post(`${S}/krs/tambah`, { form: { csrf_token: token, kelas_id: '13' } });
  expect(await paksa.text()).toContain('sudah ada di KRS');
  await page.goto(`${S}/krs`);
  await ambil(page, 'IF1208-A');
  await expect(page.locator('#flash-err')).toContainText('Kuota kelas');
});

test('mahasiswa dengan IP di bawah 3,00 dibatasi 20 SKS', async ({ page }) => {
  await login(page, '5025241002');                    // Bella: IP semester lalu 2,81 dan sudah 18 SKS
  await page.goto(`${S}/krs`);
  await expect(page.locator('#total-sks')).toHaveText('18 / 20');
  await ambil(page, 'SI1201-A');                      // +3 SKS = 21
  await expect(page.locator('#flash-err')).toContainText('melebihi batas 20 SKS');
  await expect(page.locator('#total-sks')).toHaveText('18 / 20');
  await shot(page, 's07-krs-lebih-sks-ditolak', true);
});

test('kuota kelas terlihat penuh dan POST tanpa CSRF ditolak', async ({ page, context }) => {
  // Aditya mengajukan KRS yang sudah berisi 3 kelas; kelas Kriptografi Dasar (kuota 2) sudah penuh
  await login(page, '5025241003');                    // Candra
  await page.goto(`${S}/krs`);
  await expect(page.locator('tr[data-kelas="IF1208-A"]')).toContainText('2/2');
  expect((await page.request.post(`${S}/krs/tambah`, { form: { kelas_id: '11' } })).status()).toBe(403); // tanpa CSRF
});

test('dosen wali menyetujui KRS', async ({ page }) => {
  await login(page, 'dosen1');
  await expect(page.locator('h1')).toHaveText('Dashboard Dosen');
  await page.goto(`${S}/perwalian`);
  await expect(page.locator('#tabel-perwalian')).toContainText('Aditya Pratama');
  await page.locator('#tabel-perwalian tr', { hasText: 'Aditya Pratama' }).getByRole('link', { name: 'Tinjau' }).click();
  await expect(page.locator('#btn-setujui')).toBeVisible();
  await page.click('#btn-setujui');
  await expect(page.locator('#flash-ok')).toContainText('disetujui');
  await expect(page.locator('#tabel-perwalian tr', { hasText: 'Aditya Pratama' })).toContainText('disetujui');
  await shot(page, 's08-dosen-setujui-krs', true);
  // dosen lain tidak boleh membuka KRS yang bukan perwaliannya
  const r = await page.goto(`${S}/perwalian/9`);
  expect(r.status()).toBe(403);
});

test('dosen menginput nilai', async ({ page }) => {
  await login(page, 'dosen1');
  await page.goto(`${S}/kelas-saya`);
  await page.locator('tr', { hasText: 'Pemrograman Web' }).getByRole('link', { name: 'Peserta dan nilai' }).click();
  await expect(page.locator('#tabel-peserta tbody tr')).toHaveCount(2);   // Aditya (baru disetujui) dan Candra
  await page.locator('#tabel-peserta tr', { hasText: 'Aditya' }).locator('select').selectOption('A');
  await page.locator('#tabel-peserta tr', { hasText: 'Candra' }).locator('select').selectOption('AB');
  await shot(page, 's09-input-nilai');
  await page.click('#btn-simpan-nilai');
  await expect(page.locator('#flash-ok')).toContainText('Nilai 2 mahasiswa disimpan');
  await expect(page.locator('#tabel-peserta tr', { hasText: 'Aditya' }).locator('select')).toHaveValue('A');
  // kelas milik dosen lain ditolak
  expect((await page.goto(`${S}/kelas-saya/5`)).status()).toBe(403);
});

test('mahasiswa melihat KHS dengan IP semester dan IPK', async ({ page }) => {
  await login(page, '5025241001');                    // Aditya
  await page.goto(`${S}/khs?periode=1`);
  await expect(page.locator('#tabel-khs tbody tr')).toHaveCount(3);
  await expect(page.locator('#ips')).toHaveText('3.81');         // (4x3 + 3,5x3 + 4x2) / 8
  await expect(page.locator('#ipk')).toHaveText('3.86');         // ditambah Pemrograman Web (A, 3 SKS): 42,5 / 11
  await shot(page, 's10-khs');
});

test('transkrip versi cetak', async ({ page }) => {
  await login(page, '5025241001');
  await page.goto(`${S}/transkrip`);
  await expect(page.locator('#tabel-transkrip tbody tr')).toHaveCount(4);
  await expect(page.locator('#ipk')).toContainText('3.86');
  await page.emulateMedia({ media: 'print' });
  await expect(page.locator('#accordionSidebar')).toBeHidden();
  await expect(page.locator('.print-head')).toBeVisible();
  await shot(page, 's11-transkrip-cetak', true);
});

test('mahasiswa mengakses halaman admin mendapat 403', async ({ page }) => {
  await login(page, '5025241001');
  const r = await page.goto(`${S}/admin/mahasiswa`);
  expect(r.status()).toBe(403);
  await expect(page.getByText('Akses ditolak')).toBeVisible();
  await shot(page, 's12-mahasiswa-akses-admin-403');
});
