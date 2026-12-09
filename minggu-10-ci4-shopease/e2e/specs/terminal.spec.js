const { test } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { TERMINAL, spark, dbQuery, resetDb, stripAnsi, expect } = require('../helpers');
const { renderTerminal } = require('../terminal');

test.describe.configure({ mode: 'serial' });

function simpan(nama, teks) {
  fs.mkdirSync(TERMINAL, { recursive: true });
  fs.writeFileSync(path.join(TERMINAL, nama + '.txt'), teks);
}

test('t01: php spark routes', async ({ browser }) => {
  const out = stripAnsi(spark('php spark routes').stdout).replace(/^CodeIgniter v.*\n+/, '');
  expect(out).toContain('HomeController::index');
  expect(out).toContain('ContactController::send');
  simpan('t01-spark-routes', out);
  await renderTerminal(browser, { nama: 't01-spark-routes', judul: 'php spark routes', perintah: ['php spark routes'], keluaran: out, lebar: 1280 });
});

test('t02: migrate dan seed', async ({ browser }) => {
  const out = stripAnsi(resetDb()).replace(/^CodeIgniter v.*\n+/gm, '').replace(/PCNTL extension not available.*\n/g, '');
  expect(out).toContain('Migrations complete');
  expect(out).toContain('Seeded: App\\Database\\Seeds\\DatabaseSeeder');
  simpan('t02-migrate-seed', out);
  await renderTerminal(browser, { nama: 't02-migrate-seed', judul: 'php spark migrate dan db:seed', perintah: ['php spark migrate:refresh -f', 'php spark db:seed DatabaseSeeder'], keluaran: out });
});

test('t03: phpunit', async ({ browser }) => {
  const r = spark('vendor/bin/phpunit --testdox --no-coverage');
  const out = stripAnsi(r.stdout).replace(/^PHPUnit.*\n+/m, '');
  expect(out).toMatch(/OK \(\d+ tests/);
  simpan('t03-phpunit', out);
  await renderTerminal(browser, { nama: 't03-phpunit', judul: 'vendor/bin/phpunit', perintah: ['vendor/bin/phpunit --testdox --no-coverage'], keluaran: out });
  resetDb();   // tes memakai db_shopease_test; database utama dikembalikan ke kondisi seed
});

test('t04: tabel database', async ({ browser }) => {
  const tabel = dbQuery('SHOW TABLES;', ['--table']).stdout;
  const produk = dbQuery('DESCRIBE products;', ['--table']).stdout;
  expect(tabel).toContain('contact_messages');
  expect(produk).toContain('sold_count');
  const out = tabel + '\n' + produk;
  simpan('t04-tabel-db', out);
  await renderTerminal(browser, { nama: 't04-tabel-db', judul: 'mariadb db_shopease', perintah: ['mariadb db_shopease -e "SHOW TABLES;"', 'mariadb db_shopease -e "DESCRIBE products;"'], keluaran: out });
});
