const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: './specs',
  timeout: 90000,
  workers: 1,
  reporter: [['list']],
  globalSetup: require.resolve('./global-setup.js'),
  use: {
    baseURL: 'http://localhost:8080',
    viewport: { width: 1366, height: 768 },
    headless: true,
    locale: 'id-ID',
    timezoneId: 'Asia/Jakarta',
  },
  projects: [{ name: 'chromium', use: { browserName: 'chromium' } }],
});
