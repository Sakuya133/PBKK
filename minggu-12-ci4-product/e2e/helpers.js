const { execSync, spawnSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const { expect } = require('@playwright/test');

const ROOT = path.resolve(__dirname, '..');
const IMAGES = path.join(ROOT, 'docs', 'images');
const TERMINAL = path.join(ROOT, 'docs', 'terminal');

function envVar(nama) {
  const env = fs.readFileSync(path.join(ROOT, '.env'), 'utf8');
  const m = env.match(new RegExp('^' + nama + '=(.*)$', 'm'));
  return m ? m[1].trim() : '';
}

/** Menjalankan perintah di container php (folder project CI4). */
function spark(args) {
  return spawnSync('docker', ['exec', '-w', '/app/shopease', 'product-php', 'sh', '-c', args], { encoding: 'utf8' });
}

function dbQuery(sql, extra) {
  return spawnSync('docker', ['exec', 'product-db', 'mariadb', '-ushopease', '-p' + envVar('DB_PASS'), 'db_shopease', ...(extra || []), '-e', sql], { encoding: 'utf8' });
}

/** Mengosongkan database, migrasi, seed, dan cache (termasuk bucket throttler). */
function resetDb() {
  const out = [];
  out.push(spark('php spark migrate:refresh -f').stdout);
  out.push(spark('php spark db:seed DatabaseSeeder').stdout);
  spark('php spark cache:clear');
  bersihkanUnggahan();
  return out.join('\n');
}

/** Menghapus berkas hasil unggahan uji. Gambar contoh (seed-*) dan .htaccess tetap. */
function bersihkanUnggahan() {
  spark("find public/uploads/products -type f ! -name 'seed-*' ! -name 'thumb_seed-*' ! -name '.htaccess' -delete");
}

/** Mengosongkan cache (bucket throttler login) agar urutan uji tidak terkena batas 10 per menit. */
function clearCache() {
  spark('php spark cache:clear');
}

/** Login lewat form. Mengembalikan setelah halaman tujuan termuat. */
async function loginUi(page, email, password) {
  clearCache();
  await page.goto('/login');
  await page.fill('#email', email);
  await page.fill('#password', password);
  await page.click('form[action$="/login"] button[type=submit]');
  await page.waitForLoadState('networkidle');
}

async function shot(page, nama, full = false) {
  fs.mkdirSync(IMAGES, { recursive: true });
  await page.waitForLoadState('networkidle');
  await page.evaluate(() => { document.documentElement.style.scrollBehavior = 'auto'; window.scrollTo({ top: 0, left: 0, behavior: 'instant' }); });
  await page.waitForFunction(() => window.scrollY === 0);   // anchor (#galeri) menggeser scroll dan merusak header sticky pada fullPage
  await page.evaluate(() => document.fonts.ready);
  await page.waitForFunction(() => Array.from(document.images).every((i) => i.complete));
  await page.screenshot({ path: path.join(IMAGES, nama + '.png'), fullPage: full });
}

/** Menghentikan carousel di slide pertama supaya screenshot konsisten. */
async function pauseCarousel(page) {
  await page.evaluate(() => {
    const el = document.querySelector('#heroCarousel');
    if (el && window.bootstrap) {
      const c = window.bootstrap.Carousel.getOrCreateInstance(el);
      c.pause();
      c.to(0);
    }
  });
  await page.waitForTimeout(700);
}

const stripAnsi = (t) => t.replace(/\x1b\[[0-9;]*[A-Za-z]/g, '');

module.exports = { bersihkanUnggahan, clearCache, loginUi, ROOT, IMAGES, TERMINAL, envVar, spark, dbQuery, resetDb, shot, pauseCarousel, stripAnsi, expect };
