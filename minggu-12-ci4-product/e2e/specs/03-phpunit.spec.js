const { test } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { TERMINAL, spark, resetDb, stripAnsi, expect } = require('../helpers');
const { renderTerminal } = require('../terminal');

test('t06: phpunit', async ({ browser }) => {
  test.setTimeout(600000);
  const bersih = (t) => stripAnsi(t).replace(/^PHPUnit.*\n+/m, '').replace(/^Runtime:.*\n/m, '').replace(/^Configuration:.*\n+/m, '').trim();
  // 1) sepuluh skenario HOL dalam format testdox; 2) seluruh suite (hanya ringkasan akhir)
  const hol = bersih(spark("vendor/bin/phpunit --testdox --no-coverage tests/feature/ProductHolTest.php").stdout)
    .split('\n').filter((b) => !/^\.+\s/.test(b) && !/^Time:/.test(b)).join('\n').replace(/\n{3,}/g, '\n\n');
  const semua = bersih(spark('vendor/bin/phpunit --no-coverage').stdout);
  const ringkas = semua.split('\n').filter((b) => /^(Time:|OK \(|Tests:|FAILURES|ERRORS)/.test(b)).join('\n');
  expect(hol).toMatch(/OK \(10 tests/);
  expect(semua).toMatch(/OK \(\d+ tests/);
  const out = hol + '\n\n--- seluruh suite ---\n' + ringkas;
  fs.mkdirSync(TERMINAL, { recursive: true });
  fs.writeFileSync(path.join(TERMINAL, 't06-phpunit.txt'), out + '\n');
  await renderTerminal(browser, {
    nama: 't06-phpunit', judul: 'vendor/bin/phpunit',
    perintah: ['vendor/bin/phpunit --testdox tests/feature/ProductHolTest.php', 'vendor/bin/phpunit'],
    keluaran: out,
  });
  resetDb();   // tes memakai db_shopease_test dan menghapus berkas unggahan uji; database utama dikembalikan ke kondisi seed
});
