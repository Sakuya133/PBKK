const fs = require('fs');
const path = require('path');
const { IMAGES } = require('./helpers');

const esc = (t) => t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

/** Merender teks terminal menjadi gambar PNG bergaya jendela terminal. */
async function renderTerminal(browser, { nama, judul, perintah, keluaran, lebar = 1180 }) {
  const baris = perintah.map((p) => `<div class="cmd"><span class="ps">tsakuya@ubuntu</span><span class="sep">:</span><span class="dir">~/PBKK/minggu-10-ci4-shopease/shopease</span><span class="sep">$</span> ${esc(p)}</div>`).join('');
  const html = `<!doctype html><meta charset="utf-8"><style>
    body{margin:0;background:#e9ece9;padding:28px;font-family:"DejaVu Sans Mono","Liberation Mono",monospace;display:inline-block}
    .win{background:#0f1c16;border-radius:12px;box-shadow:0 18px 50px rgba(0,0,0,.35);overflow:hidden;min-width:${lebar - 56}px;max-width:max-content}
    .bar{background:#1f3329;padding:10px 14px;display:flex;align-items:center;gap:8px;color:#a8c4b5;font-size:13px}
    .dot{width:12px;height:12px;border-radius:50%;display:inline-block}.r{background:#ff6f59}.y{background:#f2c14e}.g{background:#58b88a}
    .ttl{margin-left:12px}
    pre{margin:0;padding:18px 22px 22px;color:#d7e6dd;font-size:13.5px;line-height:1.5;white-space:pre}
    .cmd{color:#fff;margin-top:6px;white-space:pre}.ps{color:#58b88a;font-weight:bold}.sep{color:#8fa89a}.dir{color:#7fb3d5}
  </style><div class="win"><div class="bar"><span class="dot r"></span><span class="dot y"></span><span class="dot g"></span><span class="ttl">${esc(judul)}</span></div>
  <pre>${baris}${'\n' + esc(keluaran.trimEnd())}</pre></div>`;
  const page = await browser.newPage({ viewport: { width: lebar, height: 400 } });
  await page.setContent(html);
  const el = page.locator('body');
  fs.mkdirSync(IMAGES, { recursive: true });
  await el.screenshot({ path: path.join(IMAGES, nama + '.png') });
  await page.close();
}

module.exports = { renderTerminal };
