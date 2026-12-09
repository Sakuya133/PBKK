const { spawnSync } = require('child_process');
const http = require('http');

function naik() {
  return new Promise((resolve) => {
    http.get('http://localhost:8080/', (res) => { res.resume(); resolve(true); }).on('error', () => resolve(false));
  });
}

/** Memastikan `php spark serve` berjalan di container sebelum tes. */
module.exports = async () => {
  if (await naik()) return;
  spawnSync('docker', ['exec', '-d', '-w', '/app/shopease', 'shopease-php', 'php', 'spark', 'serve', '--host', '0.0.0.0', '--port', '8080']);
  for (let i = 0; i < 20; i++) {
    if (await naik()) return;
    await new Promise((r) => setTimeout(r, 500));
  }
  throw new Error('php spark serve tidak dapat dijangkau di http://localhost:8080');
};
