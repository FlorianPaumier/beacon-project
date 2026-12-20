const { defineConfig } = require('@playwright/test');
const { randomBytes } = require('node:crypto');

module.exports = defineConfig({
    testDir: 'tests',
    testIgnore: 'owner.spec.js',
    workers: 1,
    // Two native select arrows vary by up to 20 pixels each on macOS.
    expect: { toHaveScreenshot: { maxDiffPixels: 40 } },
    use: { baseURL: 'http://127.0.0.1:8197' },
    webServer: {
        command: 'php bin/reset.php && php -S 127.0.0.1:8197 -t public',
        url: 'http://127.0.0.1:8197/login',
        env: { APP_SECRET: randomBytes(32).toString('hex'), APP_ENV: 'test' },
    },
});
