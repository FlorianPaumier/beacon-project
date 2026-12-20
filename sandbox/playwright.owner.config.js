const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
    testDir: 'tests',
    testMatch: 'owner.spec.js',
    workers: 1,
    use: { baseURL: 'http://127.0.0.1:8196' },
    webServer: {
        command: 'sh bin/start',
        url: 'http://127.0.0.1:8196/login',
        timeout: 180000,
    },
});
