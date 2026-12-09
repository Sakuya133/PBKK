const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const { expect } = require('@playwright/test');

const ROOT = path.join(__dirname, '..', '..');
const GAMBAR = path.join(ROOT, 'docs', 'images');
const FIX = (n) => path.join(__dirname, 'fixtures', 'generated', n);

function env() {
  const t = fs.readFileSync(path.join(ROOT, '.env'), 'utf8');
  const o = {};
  t.split('\n').forEach((l) => { const m = l.match(/^([A-Z_]+)=(.*)$/); if (m) o[m[1]] = m[2]; });
  return o;
}

/** Mengembalikan database ke kondisi awal dari db/<nama>.sql. */
function resetDb(nama) {
  const e = env();
  const container = process.env.DB_CONTAINER || 'ci3-db';
  execSync(`docker exec -i ${container} mariadb -uroot -p${e.DB_ROOT_PASS} < ${path.join(ROOT, 'db', nama + '.sql')}`, { stdio: 'pipe', shell: '/bin/bash' });
}

/** Menyimpan screenshot ke docs/images. */
async function shot(page, nama, full = false) {
  fs.mkdirSync(GAMBAR, { recursive: true });
  await page.waitForLoadState('networkidle');
  const file = path.join(GAMBAR, nama + '.png');
  if (!full) { await page.screenshot({ path: file }); return; }
  // Full page: atur tinggi viewport agar lebar tetap (fullPage bawaan memicu event resize yang menciutkan sidebar SB Admin 2).
  const asal = page.viewportSize();
  const tinggi = await page.evaluate(() => document.documentElement.scrollHeight);
  await page.setViewportSize({ width: asal.width, height: Math.max(asal.height, tinggi) });
  await page.waitForTimeout(300);
  await page.screenshot({ path: file });
  await page.setViewportSize(asal);
}

/** Menunggu semua gambar pada halaman selesai dimuat. */
async function gambarSiap(page) {
  await page.waitForFunction(() => Array.from(document.images).every((i) => i.complete));
}

async function csrf(context, namaCookie) {
  const c = (await context.cookies()).find((x) => x.name === namaCookie);
  return c ? c.value : '';
}

module.exports = { resetDb, shot, gambarSiap, csrf, FIX, expect };
