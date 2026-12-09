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
  expect(out).toContain('AuthController::authenticate');
  expect(out).toContain('auth:admin');
  simpan('t01-spark-routes', out);
  await renderTerminal(browser, { nama: 't01-spark-routes', judul: 'php spark routes', perintah: ['php spark routes'], keluaran: out, lebar: 1280 });
});

test('t05: phpunit', async ({ browser }) => {
  const r = spark('vendor/bin/phpunit --testdox --no-coverage');
  const out = stripAnsi(r.stdout).replace(/^PHPUnit.*\n+/m, '');
  expect(out).toMatch(/OK \(\d+ tests/);
  simpan('t05-phpunit', out);
  await renderTerminal(browser, { nama: 't05-phpunit', judul: 'vendor/bin/phpunit', perintah: ['vendor/bin/phpunit --testdox --no-coverage'], keluaran: out });
  resetDb();   // tes memakai db_shopease_test; database utama dikembalikan ke kondisi seed
});
