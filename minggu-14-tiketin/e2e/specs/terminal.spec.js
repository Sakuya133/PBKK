// Merender keluaran terminal (teks hasil kumpulkan-terminal.sh dan e2e) menjadi gambar PNG,
// serta isi berkas Excel hasil ekspor menjadi tampilan lembar kerja.
const { test } = require('@playwright/test');
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..', '..');
const IMG = path.join(ROOT, 'docs', 'images');
const TERM = path.join(ROOT, 'e2e', 'terminal');

const esc = (t) => t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const tanpaWarna = (t) => t.replace(/\x1B\[[0-9;]*[A-Za-z]/g, '');
const baca = (nama) => tanpaWarna(fs.readFileSync(path.join(TERM, nama), 'utf8')).trimEnd();

async function renderTerminal(browser, nama, judul, perintah, keluaran, lebar = 1100) {
  const baris = perintah.map((p) => `<div class="cmd"><span class="ps">tiketin-php</span><span class="sep">:</span><span class="dir">/app/tiketin</span><span class="sep">$</span> ${esc(p)}</div>`).join('');
  const html = `<!doctype html><meta charset="utf-8"><style>
    body{margin:0;background:#efe6d2;padding:26px;font-family:"DejaVu Sans Mono","Liberation Mono",monospace;display:inline-block}
    .win{background:#1b1416;border-radius:12px;box-shadow:0 18px 50px rgba(60,12,22,.35);overflow:hidden;min-width:700px;max-width:max-content}
    .bar{background:#34232a;padding:10px 14px;display:flex;align-items:center;gap:8px;color:#cdb8b0;font-size:13px}
    .dot{width:12px;height:12px;border-radius:50%;display:inline-block}.r{background:#ff6f59}.y{background:#f2c14e}.g{background:#58b88a}
    .ttl{margin-left:12px}
    pre{margin:0;padding:18px 22px 22px;color:#e6dcd4;font-size:12.5px;line-height:1.5;white-space:pre}
    .cmd{color:#fff;margin-top:6px;white-space:pre}.ps{color:#58b88a;font-weight:bold}.sep{color:#9c8a86}.dir{color:#d9b95c}
  </style><div class="win"><div class="bar"><span class="dot r"></span><span class="dot y"></span><span class="dot g"></span><span class="ttl">${esc(judul)}</span></div>
  <pre>${baris}${'\n' + esc(keluaran)}</pre></div>`;
  const page = await browser.newPage({ viewport: { width: lebar, height: 400 } });
  await page.setContent(html);
  await page.locator('body').screenshot({ path: path.join(IMG, nama + '.png') });
  await page.close();
}

test('bukti terminal', async ({ browser }) => {
  fs.mkdirSync(IMG, { recursive: true });
  await renderTerminal(browser, '90-terminal-spark-routes', 'php spark routes', ['php spark routes'], baca('routes.txt'), 1500);
  await renderTerminal(browser, '91-terminal-migrate-seed', 'Migrasi 13 tabel dan seeder', ['php spark migrate:refresh -f', 'php spark db:seed DatabaseSeeder'], baca('migrate-seed.txt'));
  await renderTerminal(browser, '92-terminal-expire', 'Kedaluwarsa otomatis lewat perintah spark', ['php spark tiketin:expire'], baca('expire.txt'));
  await renderTerminal(browser, '93-terminal-phpunit', 'PHPUnit: 58 tes (UAT, keamanan, webhook, stok, check-in)', ['vendor/bin/phpunit --testdox'], baca('phpunit.txt'), 1100);
  await renderTerminal(browser, '94-terminal-uji-paralel', 'Rebutan tiket terakhir: 8 pembeli serentak', ['python3 tools/uji_paralel.py http://localhost:8083 pentas-teater-anak-negeri Balkon 8'], baca('paralel.txt'));
  await renderTerminal(browser, '95-terminal-constraint-stok', 'Constraint CHECK pada tabel ticket_categories (lapisan terakhir anti-oversell)', ['SHOW CREATE TABLE ticket_categories;'], baca('constraint.txt'));
});

test('isi berkas Excel hasil ekspor', async ({ browser }) => {
  const data = JSON.parse(fs.readFileSync(path.join(TERM, 'laporan-xlsx.json'), 'utf8'));
  const huruf = (i) => String.fromCharCode(65 + i);
  const kolom = Math.max(...data.baris.map((b) => b.length));
  const baris = data.baris.slice(0, 14);
  const sel = (v, i, r) => {
    const teks = v === null ? '' : String(v);
    const kls = r === 4 ? 'h' : (typeof v === 'number' ? 'n' : '');
    return `<td class="${kls}">${esc(teks)}</td>`;
  };
  const html = `<!doctype html><meta charset="utf-8"><style>
    body{margin:0;background:#e9e9e9;padding:20px;font-family:Calibri,"Carlito","DejaVu Sans",Arial,sans-serif;display:inline-block}
    .app{background:#fff;border:1px solid #bbb;box-shadow:0 8px 24px rgba(0,0,0,.2)}
    .top{background:#217346;color:#fff;padding:8px 14px;font-size:14px}
    .tab{background:#f3f3f3;border-top:1px solid #ccc;padding:6px 14px;font-size:13px;color:#217346;font-weight:600}
    table{border-collapse:collapse;font-size:13px}
    th{background:#f0f0f0;border:1px solid #d0d0d0;font-weight:400;color:#555;padding:2px 8px}
    td{border:1px solid #dcdcdc;padding:3px 9px;white-space:nowrap;min-width:60px}
    td.rn{background:#f0f0f0;color:#555;text-align:center;min-width:28px;padding:3px 6px}
    td.h{background:#7a1f2b;color:#fff;font-weight:700}td.n{text-align:right}
  </style><div class="app"><div class="top">laporan-penjualan.xlsx, lembar: ${esc(data.sheet)}</div>
  <table><tr><th></th>${Array.from({ length: kolom }, (_, i) => `<th>${huruf(i)}</th>`).join('')}</tr>
  ${baris.map((b, r) => `<tr><td class="rn">${r + 1}</td>${Array.from({ length: kolom }, (_, i) => sel(b[i] ?? null, i, r + 1)).join('')}</tr>`).join('')}</table>
  <div class="tab">${esc(data.sheet)}</div></div>`;
  const page = await browser.newPage({ viewport: { width: 1300, height: 500 } });
  await page.setContent(html);
  await page.locator('body').screenshot({ path: path.join(IMG, '53-laporan-excel.png') });
  await page.close();
});
