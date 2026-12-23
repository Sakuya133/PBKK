const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: './specs',
  timeout: 120000,
  workers: 1,
  reporter: [['list']],
  use: {
    baseURL: 'http://localhost:8083',
    viewport: { width: 1280, height: 800 },
    headless: true,
    locale: 'id-ID',
    timezoneId: 'Asia/Jakarta',
    // kamera palsu agar pemindai QR bisa dicoba tanpa perangkat sungguhan
    launchOptions: { args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream'] },
  },
  projects: [{ name: 'chromium', use: { browserName: 'chromium' } }],
});
