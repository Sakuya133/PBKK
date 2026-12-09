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
  return spawnSync('docker', ['exec', '-w', '/app/shopease', 'auth-php', 'sh', '-c', args], { encoding: 'utf8' });
}

function dbQuery(sql, extra) {
  return spawnSync('docker', ['exec', 'auth-db', 'mariadb', '-ushopease', '-p' + envVar('DB_PASS'), 'db_shopease', ...(extra || []), '-e', sql], { encoding: 'utf8' });
}

/** Mengosongkan database, migrasi, seed, dan cache (termasuk bucket throttler). */
function resetDb() {
  const out = [];
  out.push(spark('php spark migrate:refresh -f').stdout);
  out.push(spark('php spark db:seed DatabaseSeeder').stdout);
  spark('php spark cache:clear');
  return out.join('\n');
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

module.exports = { clearCache, loginUi, ROOT, IMAGES, TERMINAL, envVar, spark, dbQuery, resetDb, shot, pauseCarousel, stripAnsi, expect };
