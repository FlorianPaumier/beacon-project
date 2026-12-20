const { test, expect } = require('@playwright/test');

for (const account of ['admin', 'editor', 'reader']) {
    test(account + ' can use the development build', async ({ page }) => {
        await page.goto('/login');
        await page.locator('#login-email').fill(account);
        await page.locator('#login-password').fill('beacon-demo');
        await page.getByRole('button', { name: 'Sign in' }).click();
        await expect(page.getByText('Store overview')).toBeVisible();
        await page.getByRole('link', { name: 'Products' }).click();
        const create = page.getByRole('button', { name: 'Create', exact: true });
        await expect(page.getByRole('heading', { name: 'Products', exact: true })).toBeVisible();
        if (account === 'reader') {
            await expect(create).toHaveCount(0);
            expect((await page.goto('/admin/products/create')).status()).toBe(403);
        } else {
            await create.first().click();
            await expect(page.getByRole('dialog').getByLabel('Name', { exact: true })).toBeFocused();
            await page.keyboard.press('Escape');
            await expect(page.getByRole('dialog')).toHaveCount(0);
        }
        expect((await page.goto('/admin/tools/transfers')).status()).toBe(account === 'admin' ? 200 : 403);
        expect((await page.goto('/admin/stores/north/stock')).status()).toBe(account === 'reader' ? 403 : 200);
        expect((await page.goto('/admin/stores/south/stock')).status()).toBe(account === 'admin' ? 200 : 403);
        expect((await page.goto('/admin/account-test/register')).status()).toBe(404);
    });
}
