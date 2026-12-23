const { test, expect } = require('@playwright/test');
const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const ROOT = path.join(__dirname, '..', '..');
const IMAGES = path.join(ROOT, 'docs', 'images');
const TERMINAL = path.join(ROOT, 'docs', 'terminal');
fs.mkdirSync(IMAGES, { recursive: true });
fs.mkdirSync(TERMINAL, { recursive: true });

const esc = (t) => t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

// jalankan perintah di dalam container laravel-php
function docker(cmd) {
  return execSync(`docker compose exec -T php sh -c "${cmd}"`, { cwd: ROOT, encoding: 'utf8' });
}

// render teks terminal menjadi PNG
async function renderTerminal(browser, nama, judul, perintah, keluaran) {
  const baris = perintah.map((p) => `<div class="cmd"><span class="ps">laravel-php</span><span class="sep">:</span><span class="dir">/app/app-laravel</span><span class="sep">$</span> ${esc(p)}</div>`).join('');
  const html = `<!doctype html><meta charset="utf-8"><style>
    body{margin:0;background:#e9ecef;padding:28px;font-family:"DejaVu Sans Mono","Liberation Mono",monospace;display:inline-block}
    .win{background:#16181d;border-radius:12px;box-shadow:0 18px 50px rgba(0,0,0,.3);overflow:hidden;min-width:760px;max-width:max-content}
    .bar{background:#2a2d35;padding:10px 14px;display:flex;align-items:center;gap:8px;color:#aab0bb;font-size:13px}
    .dot{width:12px;height:12px;border-radius:50%;display:inline-block}.r{background:#ff6f59}.y{background:#f2c14e}.g{background:#58b88a}
    .ttl{margin-left:12px}
    pre{margin:0;padding:18px 22px 22px;color:#d8dde6;font-size:13.5px;line-height:1.5;white-space:pre}
    .cmd{color:#fff;margin-top:6px;white-space:pre}.ps{color:#58b88a;font-weight:bold}.sep{color:#8b93a1}.dir{color:#7fb3d5}
  </style><div class="win"><div class="bar"><span class="dot r"></span><span class="dot y"></span><span class="dot g"></span><span class="ttl">${esc(judul)}</span></div>
  <pre>${baris}${'\n' + esc(keluaran.trimEnd())}</pre></div>`;
  const page = await browser.newPage({ viewport: { width: 1280, height: 400 } });
  await page.setContent(html);
  await page.locator('body').screenshot({ path: path.join(IMAGES, nama + '.png') });
  await page.close();
}

async function shot(page, url, nama, opsi = {}) {
  const res = await page.goto(url);
  await page.waitForLoadState('networkidle');
  await page.screenshot({ path: path.join(IMAGES, nama + '.png'), fullPage: false, ...opsi });
  return res;
}

test('halaman web', async ({ page }) => {
  let res = await shot(page, '/', '01-welcome');
  expect(res.status()).toBe(200);

  res = await shot(page, '/halo', '02-halo', { clip: { x: 0, y: 0, width: 640, height: 120 } });
  expect(await page.textContent('body')).toContain('Halo dari Gusde!');

  res = await shot(page, '/beranda', '03-beranda');
  await expect(page.locator('nav .nav-link.active')).toHaveText('Beranda');

  res = await shot(page, '/tentang', '04-tentang');
  await expect(page.locator('nav .nav-link.active')).toHaveText('Tentang');

  res = await shot(page, '/kontak', '05-kontak');
  await expect(page.locator('nav .nav-link.active')).toHaveText('Kontak');

  res = await shot(page, '/matkul', '06-matkul-index');
  await expect(page.locator('tbody tr')).toHaveCount(5);

  res = await shot(page, '/matkul/PBKK', '07-matkul-detail');
  await expect(page.locator('h1')).toHaveText('Pemrograman Berbasis Kerangka Kerja');

  res = await shot(page, '/matkul/XXX', '08-404');
  expect(res.status()).toBe(404);
});

test('tampilan seluler', async ({ browser }) => {
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, locale: 'id-ID' });
  const page = await ctx.newPage();
  await shot(page, '/beranda', '09-mobile-beranda', { fullPage: true });
  await ctx.close();
});

test('bukti terminal', async ({ browser }) => {
  const versi = docker('php -v | head -1; composer -V 2>/dev/null | head -1; php artisan --version');
  fs.writeFileSync(path.join(TERMINAL, 't01-versi.txt'), versi);
  await renderTerminal(browser, 't01-versi', 'Versi PHP, Composer, dan Laravel', ['php -v', 'composer -V', 'php artisan --version'], versi);

  const routes = docker('php artisan route:list --except-vendor --no-ansi');
  fs.writeFileSync(path.join(TERMINAL, 't02-route-list.txt'), routes);
  await renderTerminal(browser, 't02-route-list', 'php artisan route:list', ['php artisan route:list --except-vendor'], routes);

  let hasil;
  try { hasil = docker('php artisan test --no-ansi 2>&1'); } catch (e) { hasil = e.stdout || String(e); }
  hasil = hasil.replace(/\x1b\[[0-9;]*m/g, '');
  fs.writeFileSync(path.join(TERMINAL, 't03-test.txt'), hasil);
  await renderTerminal(browser, 't03-test', 'php artisan test', ['php artisan test'], hasil);
  expect(hasil).toContain('passed');
});
