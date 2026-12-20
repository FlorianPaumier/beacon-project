const { test, expect } = require('@playwright/test');

async function login(page, account) {
    await page.goto('/login');
    await page.locator('#login-email').fill(account);
    await page.locator('#login-password').fill('beacon-demo');
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page.getByText('Store overview')).toBeVisible();
    await page.getByRole('link', { name: 'Products' }).click();
    await expect(page.getByText('Canvas tote')).toBeVisible();
}

test('admin creates, views, edits and deletes a product', async ({ page }) => {
    await login(page, 'admin');
    const dialog = page.getByRole('dialog');
    const confirm = dialog.locator('[type=submit]');
    await page.getByRole('button', { name: 'Create' }).click();
    await dialog.getByLabel('Name').fill('Travel case');
    await confirm.click();
    const row = page.getByRole('row').filter({ hasText: 'Travel case' });
    await row.getByText('View').click();
    await expect(page.getByRole('heading', { name: 'Travel case' })).toBeVisible();
    await page.getByRole('button', { name: 'Edit' }).click();
    await dialog.getByLabel('Name').fill('Travel pouch');
    await confirm.click();
    await expect(page.getByRole('heading', { name: 'Travel pouch' })).toBeVisible();
    await page.getByRole('button', { name: 'Delete' }).click();
    await confirm.click();
    await expect(dialog).toHaveCount(0);
    await page.goto('/admin/products');
    await expect(page.getByText('Canvas tote')).toBeVisible();
    await expect(page.getByText(/Travel case|Travel pouch/)).toHaveCount(0);
});

for (const account of ['reader', 'editor']) {
    test(account + ' permissions', async ({ page }) => {
        await login(page, account);
        await expect(page.getByRole('button', { name: 'Delete' })).toHaveCount(0);
        await expect(page.getByRole('button', { name: 'Create' })).toHaveCount(account === 'editor' ? 1 : 0);
        if (account === 'reader') {
            for (const path of ['/admin/products/edit/1', '/admin/customers/create', '/admin/customers/edit/6']) {
                expect((await page.request.get(path)).status(), path).toBe(403);
            }
        }
    });
}

test('responsive panel', async ({ page }) => {
    await login(page, 'admin');
    for (const path of ['products', 'products/view/1', 'products/create', 'products/edit/1', 'gallery', 'returns', '']) {
        const response = await page.goto(path ? '/admin/' + path : '/admin');
        expect(response.ok()).toBeTruthy();
        for (const width of [375, 768, 1280, 1440]) {
            await page.setViewportSize({ width, height: 900 });
            await expect(page).toHaveScreenshot((path || 'dashboard').replaceAll('/', '-') + '-' + width + '.png', { fullPage: true });
        }
    }
});

test('gallery overlays and slide-over at reference widths', async ({ page }) => {
    await login(page, 'admin');
    for (const width of [375, 768, 1280, 1440]) {
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/admin/gallery');
        await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
        await page.getByRole('button', { name: 'Shipping' }).focus();
        await expect(page.getByRole('tooltip')).toBeInViewport({ ratio: 1 });
        await expect(page).toHaveScreenshot('gallery-tooltip-' + width + '.png');
        await page.getByRole('button', { name: 'Options' }).click();
        await expect(page.locator('#options')).toBeInViewport({ ratio: 1 });
        await expect(page).toHaveScreenshot('gallery-options-' + width + '.png');
        await page.keyboard.press('Escape');
        await expect(page.locator('#options')).toBeHidden();
        await page.goto('/admin/users/edit/10');
        const drawer = page.getByRole('dialog');
        await expect(drawer).toHaveClass(/bk-slideover/);
        await expect.poll(() => drawer.evaluate(el => el.getBoundingClientRect().right)).toBe(width);
        await expect(page).toHaveScreenshot('users-slideover-' + width + '.png');
        await page.evaluate(() => { document.documentElement.dir = 'rtl'; });
        await expect.poll(() => drawer.evaluate(el => el.getBoundingClientRect().left)).toBe(0);
    }
});

test('page actions and tabs use authorized routes', async ({ page }) => {
    await login(page, 'reader');
    await page.getByRole('link', { name: 'Customers' }).click();
    await expect(page.getByRole('heading', { name: 'Customer directory' })).toBeVisible();
    await page.getByRole('link', { name: 'Browse orders' }).click();
    await expect(page.getByText('Order 1042', { exact: true })).toBeVisible();
});

test('theme and sidebar preferences are isolated per account', async ({ page }) => {
    await login(page, 'admin');
    const picker = page.getByLabel('Theme', { exact: true });
    let release;
    const ready = new Promise(resolve => { release = resolve; });
    await page.route('**/panel_controller-*.js', async route => {
        await ready;
        await route.continue();
    }, { times: 1 });
    await page.goto('/admin/products', { waitUntil: 'commit' });
    try {
        await expect(picker).toBeDisabled({ timeout: 1500 });
    } finally {
        release();
    }
    await picker.selectOption('dark');
    await expect(page.locator('body')).toHaveAttribute('data-bk-theme', 'dark');
    await page.locator('.bk-sidebar-toggle').click();
    await page.reload();
    await expect(picker).toHaveValue('dark');
    await expect(page.locator('.bk-sidebar')).toBeHidden();
    await page.locator('.bk-dropdown summary').click();
    await page.getByRole('button', { name: 'Sign out' }).click();
    await expect(page).toHaveURL(/login/);
    await login(page, 'reader');
    await expect(picker).toHaveValue('light');
    await expect(page.locator('.bk-sidebar')).toBeVisible();
    await page.setViewportSize({ width: 375, height: 812 });
    await page.locator('.bk-menu-toggle').click();
    await page.getByRole('link', { name: 'Orders' }).focus();
    await page.keyboard.press('Escape');
    await expect(page.locator('#bk-panel-menu')).toBeHidden();
    await expect(page.locator('#bk-menu-toggle')).toBeFocused();
});

test('gallery in dark and Monokai themes', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/gallery');
    for (const theme of ['dark', 'monokai']) {
        await page.getByLabel('Theme', { exact: true }).selectOption(theme);
        await expect(page.locator('body')).toHaveAttribute('data-bk-theme', theme);
        await expect(page).toHaveScreenshot('gallery-' + theme + '.png', { fullPage: true });
    }
});

test('rapid searches keep the latest result and restore it from the URL', async ({ page }) => {
    await login(page, 'editor');
    const search = page.locator('.bk-table-controls input[type=search]');
    await search.fill('Oak');
    const result = page.waitForResponse(response =>
        response.headers()['content-type']?.includes('live-component') &&
        (response.request().postData() ?? response.url()).includes('Canvas')
    );
    await search.fill('Canvas');
    const response = await result;
    const request = response.request();
    const sent = Buffer.byteLength(request.url()) + (request.postDataBuffer()?.length ?? 0);
    const received = (await response.body()).length;
    console.log(`Product search bytes sent=${sent} received=${received}`);
    expect(sent).toBeLessThan(2048);
    expect(received).toBeLessThan(16384);
    await expect(page.getByText('Oak desk tray')).toHaveCount(0);
    await expect(page.getByText('Canvas tote')).toBeVisible();
    await expect(page).toHaveURL(/tableSearch=Canvas/);
    await page.reload();
    await expect(search).toHaveValue('Canvas');
    await search.fill('unknown');
    await expect(page.getByText('No results')).toBeVisible();
});

test('order tabs preserve scope across reload and clear', async ({ page }) => {
    await login(page, 'reader');
    await page.goto('/admin/orders');
    await expect(page.locator('.bk-row-actions summary')).toHaveCount(0);
    await page.getByRole('button', { name: /Shipped 1/ }).click();
    await expect(page.getByText('Order 1042', { exact: true })).toHaveCount(0);
    await expect(page.getByText('Order 1041', { exact: true })).toBeVisible();
    await page.reload();
    await expect(page.getByText('Order 1042', { exact: true })).toHaveCount(0);
    await page.locator('summary[aria-label=Account]').click();
    await page.getByLabel('View name').fill('Shipped orders');
    await page.getByText('Save as default', { exact: true }).click();
    await expect(page.getByRole('link', { name: 'Shipped orders' })).toBeVisible();
    await page.goto('/admin/orders?tableFilters%5Bdetail%5D=Processing');
    await expect(page.getByText('Order 1042', { exact: true })).toBeVisible();
    await expect(page.getByText('Order 1041', { exact: true })).toHaveCount(0);
    await page.goto('/admin/orders');
    await expect(page.getByText('Order 1042', { exact: true })).toHaveCount(0);
    await expect(page.getByText('Order 1041', { exact: true })).toBeVisible();
    await page.getByRole('button', { name: 'Clear all' }).click();
    await expect(page.getByText('Order 1042', { exact: true })).toBeVisible();
});

test('compact rows retain their density and open record details', async ({ page }) => {
    await login(page, 'admin');
    await page.locator('summary[aria-label="Account"]').click();
    await page.getByLabel('Compact tables').check();
    await page.reload();
    const name = page.getByText('Canvas tote', { exact: true }).first();
    await expect(name.locator('xpath=ancestor::td')).toHaveCSS('padding-top', '6px');
    await name.click();
    await expect(page.getByRole('heading', { name: 'Canvas tote' })).toBeVisible();
});

test('orders group authorized actions', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/orders');
    const row = page.getByRole('row').filter({ hasText: 'Order 1041' });
    await row.locator('summary').click();
    await row.getByRole('button', { name: 'Edit' }).click();
    await expect(page.getByRole('dialog').getByLabel('Name')).toHaveValue('Order 1041');
});

test('category edits validate and persist in the table', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/categories');
    await page.getByRole('row').filter({ hasText: 'Bags' }).getByRole('button', { name: 'Edit' }).click();
    const edit = page.locator('.bk-inline-edit');
    await expect(page.getByRole('dialog')).toHaveCount(0);
    await edit.getByLabel('Name').fill('   ');
    await edit.locator('[type=submit]').click();
    await expect(edit.getByRole('alert').first()).toBeVisible();
    await expect(edit.getByLabel('Name')).toHaveAttribute('aria-invalid', 'true');
    await edit.getByLabel('Name').fill('Cases');
    await edit.getByLabel('Department').selectOption({ label: 'Office' });
    await edit.locator('[type=submit]').click();
    await expect(edit).toHaveCount(0);
    await page.reload();
    await expect(page.getByRole('row').filter({ hasText: 'Cases' })).toContainText('Office');
});

test('column preferences survive reloads and keep a visible column', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/categories');
    const menu = page.locator('.bk-filter-panel').filter({ hasText: 'Columns' });
    await menu.locator('summary').click();
    await menu.getByRole('button', { name: 'Move Department first' }).click();
    const headers = page.getByRole('columnheader');
    await expect(headers.first()).toHaveText('Department');
    await page.reload();
    await expect(headers.first()).toHaveText('Department');
    await menu.locator('summary').click();
    await menu.getByRole('button', { name: 'Name', exact: true }).click();
    await expect(headers).toHaveCount(2);
    await page.reload();
    await expect(headers).toHaveCount(2);
    await menu.locator('summary').click();
    await menu.getByRole('button', { name: 'Department', exact: true }).click();
    await expect(headers.first()).toHaveText('Department');
});

test('team groups and summaries only include matching rows', async ({ page }) => {
    await login(page, 'reader');
    await page.goto('/admin/users');
    await expect(page.locator('.bk-group-heading')).toHaveCount(2);
    await expect(page.locator('.support-team')).toContainText('Casey Taylor');
    await page.locator('.bk-table-controls input[type=search]').fill('Morgan');
    await expect(page.locator('tfoot')).toContainText('Users on this page · 1');
    await expect(page.locator('.bk-group-heading')).toHaveText('Sales');
});

test('customer pages preserve search and sort through edit and cancel', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/customers');
    const search = page.locator('.bk-table-controls input[type=search]');
    await search.fill('Alex');
    await expect(page.getByText('Sam Chen')).toHaveCount(0);
    await page.locator('.bk-sort').click();
    await expect(page.locator('th[aria-sort]')).toHaveAttribute('aria-sort', 'ascending');
    await page.getByRole('link', { name: 'Edit', exact: true }).click();
    await expect(page).toHaveURL(/customers\/edit\/\d+/);
    await page.reload();
    await page.getByLabel('Name', { exact: true }).fill('Alex Taylor');
    const continued = page.waitForEvent('load');
    await page.getByRole('button', { name: 'Save and continue' }).click();
    await continued;
    await expect(page.getByLabel('Name', { exact: true })).toHaveValue('Alex Taylor');
    await expect(page.getByRole('link', { name: 'Cancel' })).toBeVisible();
    await page.getByRole('link', { name: 'Cancel' }).click();
    await expect(search).toHaveValue('Alex');
    await expect(page.locator('th[aria-sort]')).toHaveAttribute('aria-sort', 'ascending');
    await expect(page.getByText('Alex Taylor')).toBeVisible();
});

test('customer creation can start another blank page', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/customers');
    await page.getByRole('link', { name: 'Create', exact: true }).click();
    await expect(page).toHaveURL(/customers\/create/);
    const name = page.getByLabel('Name', { exact: true });
    await name.fill('Rae');
    await page.getByRole('button', { name: 'Save and create another' }).click();
    await expect(name).toHaveValue('');
    await name.fill('Jules');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(page.getByText('Jules', { exact: true })).toBeVisible();
    await expect(page.getByText('Rae', { exact: true })).toBeVisible();
    await page.getByRole('row', { name: /Jules/ }).getByRole('link', { name: 'View' }).click();
    await expect(page.getByRole('heading', { name: 'Jules' })).toBeVisible();
    const email = page.getByRole('group', { name: 'Email', exact: true });
    await expect(email).toHaveText('—');
    await expect(email.getByRole('link')).toHaveCount(0);
});

test('a rejected full-page save still warns before discarding changes', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/customers/create');
    const name = page.getByLabel('Name', { exact: true });
    await name.fill('   ');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(page.getByRole('alert')).toBeVisible();
    const warning = page.waitForEvent('dialog', { timeout: 5000 });
    const leave = page.getByRole('link', { name: 'Cancel' }).click({ noWaitAfter: true });
    const dialog = await warning;
    expect(dialog.type()).toBe('beforeunload');
    await dialog.dismiss();
    await leave;
    await expect(name).toHaveAttribute('aria-invalid', 'true');
});

test('user edits open in a slide-over', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/users');
    await page.getByRole('button', { name: 'Edit', exact: true }).first().click();
    await expect(page.getByRole('dialog')).toHaveClass(/bk-slideover/);
});

test('a nested user form reveals the invalid tab and saves both fields', async ({ page }) => {
    await login(page, 'admin');
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/admin/users');
    await page.getByRole('button', { name: 'Create' }).click();
    const dialog = page.getByRole('dialog');
    await expect(dialog.getByText('Enter the full display name.')).toBeVisible();
    const refreshes = [];
    page.on('request', request => {
        if (request.url().endsWith('/BeaconAdmin:Resource')) refreshes.push(request.url());
    });
    await page.clock.install();
    await dialog.getByLabel('Name', { exact: true }).fill('Devon');
    await dialog.getByRole('button', { name: 'Next' }).click();
    const team = dialog.getByLabel('Team', { exact: true });
    await team.fill('   ');
    await page.clock.fastForward(1000);
    await dialog.getByRole('button', { name: 'Previous' }).click();
    await dialog.locator('button[type=submit]').click();
    await expect(dialog.getByRole('tab', { name: 'Assignment' })).toHaveAttribute('aria-selected', 'true');
    await expect(team).toBeFocused();
    expect(refreshes).toHaveLength(0);
    await expect(team).toHaveAttribute('aria-invalid', 'true');
    await expect(dialog.getByRole('alert')).toContainText('Team');
    expect(await dialog.evaluate(element => element.scrollWidth - element.clientWidth)).toBeLessThanOrEqual(1);
    await dialog.getByRole('button', { name: 'Previous' }).click();
    await expect(dialog.getByRole('tab', { name: 'Profile' })).toHaveAttribute('aria-selected', 'true');
    await dialog.getByRole('button', { name: 'Next' }).click();
    await team.fill('Support');
    await dialog.locator('button[type=submit]').click();
    await expect(page.getByText('Devon', { exact: true })).toBeVisible();
});

test('extended return fields support editing and submission', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/returns');
    await page.getByRole('button', { name: 'Create', exact: true }).first().click();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    const form = page.getByRole('dialog');
    const field = name => form.locator('[name="actionData[' + name + ']"]');
    await field('name').fill('Return 106');
    await field('detail').fill('Damaged');
    await expect(field('amount')).toHaveAttribute('inputmode', 'decimal');
    await field('amount').fill('9007199254740993,1250');
    await expect(field('inspector')).toHaveCount(0);
    await expect(field('inspected')).toHaveAccessibleDescription('Shows the inspector field.');
    await field('inspected').check();
    await field('inspector').fill('Staff');
    await expect(field('amount')).toHaveValue('9007199254740993.1250');
    await form.getByLabel('Mail', { exact: true }).check();
    await form.locator('select[multiple]').selectOption(['mail', 'counter']);
    await page.route('**/admin/choices/orders?q=1042&page=1', async route => {
        const response = await route.fetch();
        await route.fulfill({ response, json: { ...await response.json(), more: true } });
    });
    await page.route('**/admin/choices/orders?q=1042&page=2', route => route.abort(), { times: 1 });
    await form.getByRole('searchbox', { name: /order/i }).fill('1042');
    await expect(field('orderId').locator('option')).toContainText(['', 'Order 1042']);
    await form.getByRole('button', { name: 'Load more' }).click();
    await expect(form.getByRole('status').filter({ hasText: 'Could not update the available options.' })).toBeVisible();
    const retried = page.waitForResponse(response => response.url().endsWith('?q=1042&page=2') && response.ok());
    await form.getByRole('button', { name: 'Retry', exact: true }).click();
    await retried;
    await expect(form.getByRole('button', { name: 'Retry', exact: true })).toHaveCount(0);
    await expect(field('orderId').locator('option')).toContainText(['', 'Order 1042']);
    await field('orderId').selectOption({ index: 1 });
    await form.getByRole('searchbox', { name: /order/i }).fill('Order 1089');
    await form.getByRole('button', { name: 'Create from search' }).click();
    await expect(field('orderId').locator('option:checked')).toContainText('Order 1089');
    const createdOrder = await field('orderId').inputValue();
    await form.getByRole('searchbox', { name: /preferred/i }).fill('mail');
    await expect(field('preferred').locator('[value=counter]')).toHaveAttribute('hidden', '');
    await field('preferred').selectOption('mail');
    await field('received').fill('2026-02-01T12:45');
    await field('pickup').fill('13:30');
    await expect(field('color')).toHaveValue('#2288aa');
    await field('color').fill('#ffee33');
    await field('tags').fill('red, blue');
    await expect(field('source')).toHaveValue('sandbox');
    await expect(field('warehouse')).toBeDisabled();
    await expect(field('example')).toHaveAttribute('type', 'password');
    await form.getByRole('button', { name: 'Add row' }).click();
    await form.getByLabel('Key', { exact: true }).fill('sku');
    await form.getByLabel('Value', { exact: true }).fill('CT');
    for (const [name, expected] of [['description', '<strong>Handle</strong>'], ['instructions', '**Handle**']]) {
        const input = field(name);
        await input.fill('Handle');
        await input.selectText();
        await input.locator('xpath=../..').getByRole('button', { name: 'Bold' }).click();
        await expect(input).toHaveValue(expected);
    }
    await form.locator('[type=submit]').click();
    await expect(page.getByText('Return 106', { exact: true })).toBeVisible();
    await page.reload();
    const savedReturn = page.getByRole('row').filter({ hasText: 'Return 106' });
    await savedReturn.getByRole('button', { name: 'Edit', exact: true }).click();
    await expect(field('orderId')).toHaveValue(createdOrder);
    await expect(field('orderId').locator('option:checked')).toContainText('Order 1089');
    expect(errors).toEqual([]);
});

test('return photos survive validation and support removal and retry', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/returns');
    await page.getByRole('button', { name: 'Create', exact: true }).first().click();
    const form = page.getByRole('dialog');
    const input = form.locator('input[type=file]');
    const refs = form.locator('[name="actionData[photos]"]');
    const photo = { name: 'receipt.png', mimeType: 'image/png', buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', 'base64') };
    await page.route('**/admin/returns/photos', route => route.abort(), { times: 1 });
    await input.setInputFiles(photo);
    await form.getByRole('button', { name: 'Retry' }).click();
    await expect(refs).toHaveValue(/^[0-9a-f]{48}$/);
    await input.setInputFiles({ ...photo, name: 'extra.png' });
    await expect(refs).toHaveValue(/^[0-9a-f]{48},[0-9a-f]{48}$/);
    await expect(form.locator('img')).toHaveCount(2);
    await form.locator('[data-reference] button').last().click();
    await expect(refs).toHaveValue(/^[0-9a-f]{48}$/);
    const reference = await refs.inputValue();
    await form.locator('form').evaluate(form => form.noValidate = true);
    await form.locator('[type=submit]').click();
    await expect(form.getByRole('alert')).toBeVisible();
    await expect(refs).toHaveValue(reference);
    await form.locator('[name="actionData[name]"]').fill('Photo return');
    await form.locator('[type=submit]').click();
    await expect(page.getByText('Photo return', { exact: true })).toBeVisible();
});

test('customer detail actions and email use the authorized record', async ({ page }) => {
    await login(page, 'reader');
    await page.goto('/admin/customers');
    await page.getByRole('row').filter({ hasText: 'Sam Chen' }).getByText('View').click();
    await expect(page.getByRole('link', { name: 'sam@example.test' })).toHaveAttribute('href', 'mailto:sam@example.test');
    await expect(page.locator('.bk-infolist-entry .bk-copy-btn')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Edit', exact: true })).toHaveCount(0);
});

test('order relationships keep the parent scope across live actions', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/orders/view/8');
    await page.getByRole('link', { name: 'Fulfillment' }).click();
    await expect(page.getByRole('heading', { name: 'Fulfillment status' })).toBeVisible();
    await page.getByRole('link', { name: 'Details', exact: true }).click();
    const panel = page.getByRole('tabpanel', { name: 'Returns' });
    await panel.getByRole('button', { name: 'Create', exact: true }).first().click();
    const dialog = page.getByRole('dialog');
    await dialog.getByLabel('Name').fill('Return on order 1042');
    await dialog.locator('[type=submit]').click();
    await expect(panel.getByText('Return on order 1042')).toBeVisible();
    await panel.getByRole('searchbox').fill('unknown');
    await expect(panel.getByText('Return on order 1042')).toHaveCount(0);
    expect(page.url()).not.toContain('tableSearch');
    await page.getByRole('tab', { name: 'Products' }).click();
    const products = page.getByRole('tabpanel', { name: 'Products' });
    await expect(products.getByRole('searchbox')).toHaveValue('');
    await products.getByRole('searchbox').fill('Canvas');
    const applied = page.waitForResponse(response => response.url().endsWith('/applyTableFilters') && response.ok());
    await products.getByRole('button', { name: 'Apply', exact: true }).click();
    await applied;
    await expect(products.getByRole('searchbox')).toHaveValue('Canvas');
    await page.getByRole('tab', { name: 'Returns' }).click();
    await expect(panel.getByRole('searchbox')).toHaveValue('unknown');
    await page.goto('/admin/orders/view/9');
    await expect(panel).toBeVisible();
    await expect(panel.getByText('Return on order 1042')).toHaveCount(0);
    await page.goto('/admin/orders/view/8');
    await expect(panel.getByText('Return on order 1042')).toBeVisible();
    const row = panel.getByRole('row', { name: /Return on order 1042/ });
    await row.getByRole('button', { name: 'Edit', exact: true }).click();
    await dialog.getByLabel('Reason').fill('Wrong item');
    await dialog.locator('[type=submit]').click();
    await expect(row).toContainText('Wrong item');
    await expect(page).toHaveURL(/\/admin\/orders\/view\/8/);
    await row.getByRole('button', { name: 'Delete', exact: true }).click();
    await dialog.locator('[type=submit]').click();
    await expect(row).toHaveCount(0);
    await expect(page.getByRole('heading', { name: 'Order 1042', exact: true })).toBeVisible();
});

test('reporting widgets filter and collapse on mobile', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/reporting');
    const charts = page.locator('.bk-widgets figure');
    await expect(charts).toHaveCount(5);
    await expect(page.getByText('+24%', { exact: false })).toBeVisible();
    await charts.first().locator('summary').click();
    await expect(charts.first().getByRole('row', { name: 'Mon 3 8' })).toBeVisible();
    await page.locator('[name=filter]').selectOption('store');
    await page.locator('.bk-panel-filter button').click();
    await expect(page).toHaveURL(/filter=store/);
    await expect(page.getByText('+10%', { exact: false })).toBeVisible();
    await expect(charts.first().getByText('Online')).toHaveCount(0);
    const daily = page.locator('.bk-section').filter({ hasText: 'Daily totals' }).last();
    await daily.scrollIntoViewIfNeeded();
    await expect(daily.getByText('Monday')).toBeVisible();
    await daily.getByRole('searchbox').fill('Wed');
    await expect(daily.getByText('Wednesday')).toBeVisible();
    await expect(daily.getByText('Monday')).toHaveCount(0);
    await page.setViewportSize({ width: 375, height: 900 });
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(375);
});

test('command palette follows keyboard selection and restores focus', async ({ page }) => {
    await login(page, 'admin');
    const search = page.locator('.bk-toolbar input[name=q]');
    await search.focus();
    await page.keyboard.press('Control+k');
    const dialog = page.getByRole('dialog', { name: 'Search and navigate' });
    await expect(dialog.getByRole('searchbox')).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(search).toBeFocused();
    await page.keyboard.press('Meta+k');
    await dialog.getByRole('searchbox').fill('Canvas');
    await dialog.dispatchEvent('close');
    await expect(dialog.getByRole('link', { name: 'Canvas tote' })).toBeVisible();
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/products\/view\/1/);
    await page.keyboard.press('Control+k');
    await expect(dialog.getByRole('button', { name: 'Canvas' })).toBeVisible();
});

test('notification links and read state are scoped to each account', async ({ page }) => {
    await login(page, 'admin');
    const bell = page.locator('.bk-notifications');
    await bell.locator('summary').click();
    await bell.getByRole('button', { name: 'View order' }).click();
    await expect(page).toHaveURL(/orders\/view\/8/);
    await expect(bell.locator('summary')).toContainText('(0)');
    await page.context().clearCookies();
    await login(page, 'editor');
    await expect(bell.locator('summary')).toContainText('(1)');
    await bell.locator('summary').click();
    await bell.getByRole('button', { name: 'Mark all as read' }).click();
    await expect(bell.locator('summary')).toContainText('(0)');
    await page.reload();
    await expect(bell.locator('summary')).toContainText('(0)');
});

test('saved views respect explicit URLs and reset per panel', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/products?tableSearch=Canvas');
    const sales = page.locator('details[data-bk-pref]').filter({ has: page.locator('a[href="/admin/orders"]') });
    await expect(sales).toHaveAttribute('open', '');
    await sales.evaluate(element => {
        const scope = document.body.dataset.bkScope;
        localStorage.setItem('beacon:' + scope + ':' + element.dataset.bkPref, 'obsolete');
    });
    await page.reload();
    await expect(page.getByLabel('Theme', { exact: true })).toBeEnabled();
    await expect(sales.getByRole('link', { name: 'Orders', exact: false })).toBeVisible();
    const account = page.locator('summary[aria-label=Account]');
    await account.click();
    await page.getByLabel('View name').fill('Canvas items');
    await page.getByText('Save as default', { exact: true }).click();
    await expect(page.getByRole('link', { name: 'Canvas items' })).toBeVisible();
    await page.goto('/admin/products');
    await expect(page).toHaveURL(/tableSearch=Canvas/);
    await page.goto('/admin/products?tableSearch=Oak');
    await expect(page.getByText('Oak desk tray')).toBeVisible();
    await expect(page.getByText('Canvas tote')).toHaveCount(0);
    await account.click();
    await page.getByText('Reset panel preferences').click();
    await expect(page.getByText('Canvas tote')).toBeVisible();
    await expect(page).toHaveURL(/products$/);
});

test('dashboard defaults respect explicit filters and recover from removed choices', async ({ page }) => {
    await login(page, 'admin');
    const account = page.locator('summary[aria-label=Account]');
    const filter = page.locator('.bk-panel-filter select');
    await page.goto('/admin/reporting?filter=store');
    await account.click();
    await page.getByLabel('View name').fill('In store');
    await page.getByText('Save as default', { exact: true }).click();
    await page.goto('/admin/reporting');
    await expect(page).toHaveURL(/reporting\?filter=store$/);
    await expect(filter).toHaveValue('store');
    await page.goto('/admin/reporting?filter=');
    await expect(filter).toHaveValue('');
    await expect(page.getByText('+24%', { exact: false })).toBeVisible();
    await page.goto('/admin/reporting?filter=retired');
    await expect(filter).toHaveValue('');
    await account.click();
    await page.getByRole('link', { name: 'In store', exact: true }).click();
    await expect(filter).toHaveValue('store');
});

test('tenant panels without profile pages expose isolated saved views', async ({ page }) => {
    await login(page, 'admin');
    const account = page.locator('summary[aria-label=Account]');
    await page.goto('/admin/stores/north/stock?tableSearch=Northern');
    await account.click();
    await page.getByLabel('View name').fill('North only');
    await page.getByText('Save as default', { exact: true }).click();
    await page.goto('/admin/stores/south/stock');
    await expect(page.getByText('Southern compass')).toBeVisible();
    await account.click();
    await expect(page.getByRole('link', { name: 'North only' })).toHaveCount(0);
    await page.getByText('Reset panel preferences').click();
    await page.goto('/admin/stores/north/stock');
    await expect(page).toHaveURL(/stock\?tableSearch=Northern$/);
    await account.click();
    await expect(page.getByRole('link', { name: 'North only' })).toBeVisible();
});

test('product transfers preview, retry and download', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/tools/transfers');
    await page.locator('textarea').fill('Product,Code\nTravel mug,M1\n,M2');
    await page.getByText('Preview').click();
    await expect(page.getByRole('alert')).toContainText('Row 2');
    await page.getByText('Import products').click();
    await expect(page.getByText('2 processed · 1 failed')).toBeVisible();
    await page.goto('/admin/tools/transfers');
    await page.getByRole('link', { name: /Review failed rows/ }).click();
    const history = page.url();
    await expect(page.getByRole('alert')).toContainText('Row 2');
    await expect(page.locator('textarea')).toHaveValue('');
    await page.locator('textarea').fill('Product,Notes,Code\nRefill,Private,M2');
    await page.getByText('Read headers').click();
    await page.getByRole('combobox', { name: 'Notes' }).selectOption({ label: 'Ignore' });
    await page.getByRole('combobox', { name: 'Code' }).selectOption('detail');
    await page.getByText('Preview').click();
    await expect(page.getByRole('combobox', { name: 'Notes' })).toHaveValue('');
    await expect(page.getByRole('alert')).toContainText('original positions');
    await expect(page.getByRole('button', { name: 'Retry failed rows' })).toHaveCount(0);
    await page.locator('textarea').fill('Product,Notes,Code\nTravel mug,Private,M1\nRefill,Private,M2');
    await page.getByText('Preview').click();
    await expect(page.getByRole('alert')).toHaveCount(0);
    await expect(page.locator('ol li')).toHaveText(['Refill · M2']);
    await expect(page.locator('ol li')).toHaveAttribute('value', '2');
    await page.getByText('Retry failed rows').click();
    await expect(page.getByText('2 processed · 0 failed')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Import products' })).toHaveCount(0);
    await page.goto(history);
    await expect(page.getByRole('alert')).toHaveText('No failed rows remain.');
    expect((await page.request.get('/admin/tools/transfers?retry=unknown')).status()).toBe(403);
    await page.getByLabel('Search names').fill('Travel mug');
    await page.getByText('Export CSV').click();
    const response = await page.request.get(new URL(await page.getByText(/Download CSV/).getAttribute('href'), page.url()).href);
    expect(await response.text()).toBe('name,detail\n"Travel mug",M1\n');
    await page.getByLabel('Search names').fill('');
    await page.getByRole('checkbox', { name: 'Name', exact: true }).uncheck();
    await page.getByRole('button', { name: 'Choose products' }).click();
    const selected = page.getByRole('button', { name: 'Export selected CSV' });
    await selected.click();
    await expect(page.getByRole('alert')).toContainText('Choose at least one product');
    await page.getByRole('checkbox', { name: /Travel mug/ }).check();
    await page.getByLabel('Search names').fill('Refill');
    await selected.click();
    await expect(page.getByRole('alert')).toContainText('Choose at least one product');
    await expect(page.getByText(/Download CSV/)).toHaveCount(1);
    await page.getByLabel('Search names').fill('');
    await page.getByRole('button', { name: 'Choose products' }).click();
    await page.getByRole('checkbox', { name: /Refill/ }).check();
    await selected.click();
    const links = page.getByText(/Download CSV/);
    await expect(links).toHaveCount(2);
    const download = await page.request.get(new URL(await links.first().getAttribute('href'), page.url()).href);
    expect(await download.text()).toBe('detail\nM2\n');
    const id = new URL(download.url()).searchParams.get('download');
    const receipt = '/admin/tools/transfers/' + id;
    await page.goto('/admin/products');
    const bell = page.locator('.bk-notifications');
    await bell.locator('summary').click();
    await bell.getByRole('button', { name: 'View export · ' + id.slice(0, 8) }).click();
    await expect(page).toHaveURL(receipt);
    const file = page.getByRole('link', { name: /Download CSV/ });
    await expect(file).toHaveAttribute('href', '/admin/tools/transfers?download=' + id);
    expect((await page.request.get('/admin/tools/transfers/' + '0'.repeat(32))).status()).toBe(403);
    require('node:child_process').execFileSync('php', ['-r',
        'new PDO("sqlite:var/test.sqlite")->prepare("UPDATE beacon_expiry SET expires=0 WHERE run=?")->execute([$argv[1]]);', id]);
    await page.reload();
    await expect(page.getByRole('status')).toContainText('This download has expired');
    await expect(file).toHaveCount(0);
    const expired = await page.request.get(download.url());
    expect(expired.headers()['content-type']).not.toContain('text/csv');
    expect(await expired.text()).not.toContain('detail\nM2\n');
    await page.context().clearCookies();
    await login(page, 'editor');
    await bell.locator('summary').click();
    await expect(bell.getByText('Product export ready')).toHaveCount(0);
    expect((await page.request.get(receipt)).status()).toBe(403);
    expect((await page.request.get(download.url())).status()).toBe(403);
});

test('accessibility of standard workflows', async ({ page }) => {
    const { AxeBuilder } = require('@axe-core/playwright');
    const audit = async (screen) => {
        const { violations } = await new AxeBuilder({ page })
            .options({ rules: { 'target-size': { enabled: true } } })
            .analyze();
        for (const issue of violations.filter(v => ['critical', 'serious'].includes(v.impact))) {
            console.log('AXE', screen, issue.id, issue.nodes.length, issue.nodes[0].html.slice(0, 160), issue.nodes[0].failureSummary);
            expect.soft(issue.nodes.length, screen + ' ' + issue.id).toBe(0);
        }
    };
    await page.goto('/login');
    await audit('login');
    await login(page, 'admin');
    for (const path of ['', '/products', '/products/view/1', '/products/create', '/orders', '/orders/view/8', '/categories', '/stores/north/stock/view/12', '/returns', '/reporting', '/tools/transfers']) {
        expect((await page.goto('/admin' + path)).status()).toBe(200);
        await audit(path || 'dashboard');
    }
    for (const screen of ['profile', 'password', 'register', 'recover', 'reset']) {
        expect((await page.goto('/admin/account-test/' + screen)).status()).toBe(200);
        await expect(page.locator('.bk-account form input[required]').first()).toBeVisible();
        await audit(screen);
    }
    await page.goto('/admin/products');
    await page.getByRole('button', { name: 'Create' }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
    await audit('create dialog');
});

test('French panel locale persists through live actions', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/profile?lang=fr');
    await page.goto('/admin/products');
    await expect(page.locator('html')).toHaveAttribute('lang', 'fr');
    await expect(page.getByRole('heading', { name: 'Produits', exact: true })).toBeVisible();
    await page.getByRole('button', { name: 'Créer', exact: true }).click();
    await expect(page.getByRole('dialog').getByLabel('Nom', { exact: true })).toBeVisible();
    await expect(page.getByRole('dialog')).toContainText('Annuler');
    await page.goto('/admin/customers/create');
    await expect(page.getByRole('heading', { name: 'Créer · Client', exact: true })).toBeVisible();
    await page.goto('/admin/stores/north/stock/view/12');
    const notes = page.getByRole('tabpanel', { name: 'Notes de stock' });
    await notes.getByRole('button', { name: 'Créer', exact: true }).first().press('Enter');
    await expect(page.getByRole('dialog').getByLabel('Note', { exact: true })).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(page.getByRole('dialog')).toHaveCount(0);
    await page.goto('/admin/tools/transfers');
    await expect(page.getByRole('heading', { name: 'Transferts de produits' })).toBeVisible();
    await page.goto('/admin/reporting');
    await expect(page.getByText('Commandes hebdomadaires')).toBeVisible();
    await page.goto('/admin/gallery');
    await expect(page.getByText('Actions et états')).toBeVisible();
    await expect(page.getByText('Stock faible')).toBeVisible();
    await page.goto('/admin/products?lang=en');
    await expect(page.getByRole('heading', { name: 'Products', exact: true })).toBeVisible();
});

test('regional locales use RTL layout and English fallback across screens', async ({ page }) => {
    const html = page.locator('html');
    await page.goto('/login?lang=ar-EG');
    await expect(html).toHaveAttribute('dir', 'rtl');
    await expect(page.getByRole('button', { name: 'Sign in' })).toBeVisible();
    await login(page, 'admin');
    for (const path of ['products?lang=ar_EG', 'account-test/profile', 'tools/transfers', 'orders?lang=ar-EG']) {
        expect((await page.goto('/admin/' + path)).ok()).toBeTruthy();
        await expect(html).toHaveAttribute('lang', 'ar-EG');
        await expect(html).toHaveAttribute('dir', 'rtl');
        await expect(page.locator('body')).toHaveCSS('direction', 'rtl');
    }
    await expect(page.getByRole('heading', { name: 'Orders', exact: true })).toBeVisible();
    await page.goto('/admin/products?lang=en');
    await expect(html).toHaveAttribute('dir', 'ltr');
});

test('tenant membership and record keys remain scoped', async ({ page }) => {
    await login(page, 'editor');
    const denied = await page.goto('/admin/stores/south/stock');
    expect(denied.status()).toBe(403);
    await page.goto('/admin/stores/north/stock');
    await expect(page.getByText('Northern compass')).toBeVisible();
    await expect(page.getByText('South store')).toHaveCount(0);
    await page.goto('/admin/stores/north?q=compass');
    await expect(page.getByText('Northern compass')).toBeVisible();
    await expect(page.getByText('Southern compass')).toHaveCount(0);
    const missing = await page.goto('/admin/stores/north/stock/edit/13');
    expect(missing.status()).toBe(404);
    expect((await page.goto('/admin/stores/south/inventory')).status()).toBe(403);
    await page.goto('/admin/stores/north/stock/edit/12');
    const edit = page.getByRole('dialog');
    await expect(edit.getByLabel('SKU')).toHaveValue('N1');
    await edit.getByLabel('Name').fill('Northern trail compass');
    await edit.locator('[type=submit]').click();
    await expect(edit).toHaveCount(0);
    await page.getByRole('link', { name: 'Inventory overview' }).click();
    const stock = page.locator('.bk-widgets');
    await expect(stock.getByRole('row', { name: /Northern trail compass.*N1/ })).toBeVisible();
    await stock.getByRole('searchbox').fill('Southern');
    await expect(stock.getByText('No results')).toBeVisible();
    await stock.getByRole('link', { name: 'Manage stock' }).click();
    await expect(page).toHaveURL(/north\/stock$/);
    await page.context().clearCookies();
    await login(page, 'admin');
    await page.goto('/admin/stores/north/inventory');
    await stock.getByRole('searchbox').fill('missing');
    await expect(stock.getByText('No results')).toBeVisible();
    await page.getByText('Switch tenant').click();
    await page.getByText('South store').click();
    await expect(page.getByText('Southern compass')).toBeVisible();
    await expect(page.getByText(/Northern/)).toHaveCount(0);
    await page.getByRole('link', { name: 'Inventory overview' }).click();
    await expect(stock.getByRole('row', { name: /Southern compass.*S1/ })).toBeVisible();
    await expect(stock.getByRole('searchbox')).toHaveValue('');
    await stock.getByRole('searchbox').fill('Northern');
    await expect(stock.getByText('No results')).toBeVisible();
});

test('reader cannot import or access tenant records', async ({ page }) => {
    await login(page, 'reader');
    for (const path of ['/admin/tools/transfers', '/admin/stores/north/stock', '/admin/stores/south/stock']) {
        expect((await page.request.get(path)).status()).toBe(403);
    }
    expect((await page.request.post('/admin/tools/transfers', { form: { action: 'import' } })).status()).toBe(403);
});

test('tenant live writes remain in the selected store', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/stores/north/stock');
    await page.getByRole('button', { name: 'Create' }).click();
    const form = page.getByRole('dialog');
    await form.getByLabel('Name').fill('North reserve');
    await form.locator('[type=submit]').click();
    await expect(page.getByText('North reserve')).toBeVisible();
    await page.goto('/admin/stores/south/stock');
    await expect(page.getByText('Southern compass')).toBeVisible();
    await expect(page.getByText('North reserve')).toHaveCount(0);
});

test('sidebar Turbo visits preserve the document and reconnect live controls', async ({ page }) => {
    await login(page, 'admin');
    await page.evaluate(() => { window.beaconVisit = true; });
    await page.getByRole('link', { name: 'Categories', exact: true }).click();
    await expect(page.getByText('Stationery')).toBeVisible();
    expect(await page.evaluate(() => window.beaconVisit)).toBe(true);
    await page.getByRole('button', { name: 'Create' }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
});

test('keyboard users can enter, traverse and dismiss the product editor', async ({ page }) => {
    await login(page, 'admin');
    const create = page.getByRole('button', { name: 'Create', exact: true });
    await page.locator('.bk-toolbar input[name=q]').focus();
    for (let i = 0; i < 20 && !await create.evaluate(el => el.matches(':focus')); i++) {
        await page.keyboard.press('Tab');
    }
    await expect(create).toBeFocused();
    await page.keyboard.press('Enter');
    const editor = page.getByRole('dialog', { name: 'Create' });
    await expect(editor.getByLabel('Name', { exact: true })).toBeFocused();
    await page.keyboard.type('Keyboard trial');
    for (const key of ['Tab', 'Shift+Tab', 'Shift+Tab', 'Tab']) {
        await page.keyboard.press(key);
        await expect(editor.locator(':focus')).toHaveCount(1);
    }
    await page.keyboard.press('Escape');
    await expect(editor).toHaveCount(0);
    await expect(create).toBeFocused();
});

test('narrow French pages reflow with forced colors and reduced motion', async ({ page }) => {
    await login(page, 'admin');
    await page.emulateMedia({ forcedColors: 'active', reducedMotion: 'reduce' });
    await page.setViewportSize({ width: 320, height: 640 });
    for (const path of ['products', 'products/view/1', 'customers/create', 'orders', 'orders/view/8', 'categories', 'stores/north/stock/view/12', 'returns', 'reporting', 'tools/transfers']) {
        const response = await page.goto('/admin/' + path + '?lang=fr');
        expect(response.ok()).toBeTruthy();
        await expect(page.locator('html')).toHaveAttribute('lang', 'fr');
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
        expect.soft(overflow, path).toBeLessThanOrEqual(1);
    }
});

test('keyboard users can correct an announced validation error and save', async ({ page }) => {
    await login(page, 'admin');
    await page.getByRole('button', { name: 'Create', exact: true }).press('Enter');
    const dialog = page.getByRole('dialog', { name: 'Create' });
    const name = dialog.getByLabel('Name', { exact: true });
    await expect(name).toBeFocused();
    await page.keyboard.type('   ');
    await page.keyboard.press('Enter');
    await expect(dialog.getByRole('alert')).toBeVisible();
    await expect(name).toHaveAttribute('aria-invalid', 'true');
    await expect(name).toHaveAccessibleDescription(/\S+/);
    await name.press('ControlOrMeta+a');
    await page.keyboard.type('Keyboard sample');
    await page.keyboard.press('Enter');
    await expect(dialog).toHaveCount(0);
    await expect(page.getByText('Keyboard sample', { exact: true })).toBeVisible();
});

test('optional account screens persist profile edits and consume reset codes once', async ({ page }) => {
    const { readFileSync, unlinkSync } = require('node:fs');
    const base = '/admin/account-test/';
    await login(page, 'admin');
    const status = page.getByRole('status');
    const error = page.getByRole('alert');
    const submit = () => page.getByRole('button').click();
    await page.goto(base + 'profile');
    expect((await page.request.post(base + 'profile', { form: { name: 'Blocked' } })).status()).toBe(403);
    await page.getByLabel('Display name').fill('Alex & Casey');
    await submit();
    await expect(status).toHaveText('Profile saved.');
    await page.goto(base + 'profile');
    await expect(page.getByLabel('Display name')).toHaveValue('Alex & Casey');
    await page.goto(base + 'password');
    const change = async (current, replacement) => {
        await page.getByLabel('Current password').fill(current);
        await page.getByLabel('New password').fill(replacement);
        await submit();
    };
    await change('wrong-password', 'replacement-password');
    await expect(error).toHaveText('Check your input and try again.');
    await expect(page.getByRole('form')).toHaveAccessibleDescription('Check your input and try again.');
    await change('initial-password', 'replacement-password');
    await expect(status).toHaveText('Password updated.');
    await change('initial-password', 'another-password');
    await expect(error).toHaveText('Check your input and try again.');
    await page.goto(base + 'register');
    await page.getByLabel('Email').fill('profile@example.test');
    await page.getByLabel('New password').fill('original-password');
    await submit();
    await expect(status).toHaveText('Registration submitted.');
    await page.goto(base + 'recover');
    for (const email of ['unknown@example.test', 'profile@example.test']) {
        await page.getByLabel('Email').fill(email);
        await submit();
        await expect(status).toHaveText('If the account exists, check your email.');
    }
    const code = readFileSync('var/test-mail', 'utf8');
    unlinkSync('var/test-mail');
    await page.goto(base + 'reset');
    for (const [feedback, message] of [[status, 'Password updated.'], [error, 'Check your input and try again.']]) {
        await page.getByLabel('Reset token').fill(code);
        await page.getByLabel('New password').fill('reset-password');
        await submit();
        await expect(feedback).toHaveText(message);
    }
});

test('order product links are independent and detach preserves the product', async ({ page }) => {
    await login(page, 'editor');
    let loadFieldController;
    const fieldControllerReady = new Promise(resolve => { loadFieldController = resolve; });
    await page.route(/\/field_controller[^/]*\.js$/, async route => {
        await fieldControllerReady;
        await route.continue();
    });
    const products = page.getByRole('tabpanel', { name: 'Products' });
    const dialog = page.getByRole('dialog');
    const open = async id => {
        await page.goto('/admin/orders/view/' + id);
        await page.getByRole('tab', { name: 'Products' }).click();
        await expect(products).toBeVisible();
    };
    for (const id of [8, 9]) {
        await open(id);
        await expect(products.getByText('Canvas tote')).toHaveCount(0);
        await products.getByRole('button', { name: 'Attach', exact: true }).click();
        try {
            await dialog.getByRole('searchbox').fill('Canvas');
        } finally {
            loadFieldController();
        }
        await dialog.locator('select').selectOption('1');
        await dialog.locator('[type=submit]').click();
        await expect(products.getByText('Canvas tote')).toBeVisible();
        await expect(products.getByRole('heading')).toHaveText('Products (1)');
    }
    await products.getByText('Detach', { exact: true }).click();
    await dialog.locator('[type=submit]').click();
    await expect(dialog).toHaveCount(0);
    await expect(products.getByRole('heading')).toHaveText('Products (0)');
    await open(8);
    await expect(products.getByText('Canvas tote')).toBeVisible();
    await page.context().clearCookies();
    await login(page, 'reader');
    await page.goto('/admin/orders/view/8');
    await expect(page.getByRole('tab', { name: 'Products' })).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Fulfillment' })).toHaveCount(0);
    expect((await page.request.get('/admin/orders/view/8?section=fulfillment')).status()).toBe(404);
    expect((await page.request.get('/admin/choices/orders/8/products')).status()).toBe(403);
});

test('category lifecycle keeps archived copies recoverable until purge', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/categories');
    const original = page.getByRole('row').filter({ hasText: 'Stationery' }).first();
    const copy = page.getByRole('row').filter({ hasText: 'Stationery (copy)' });
    const confirm = async (row, name) => {
        await row.getByRole('button', { name, exact: true }).click();
        const dialog = page.getByRole('dialog');
        await dialog.locator('[type=submit]').click();
        await expect(dialog).toHaveCount(0);
    };
    await confirm(original, 'Duplicate');
    await expect(copy).toContainText('Office');
    await expect(copy.getByText('Delete permanently')).toHaveCount(0);
    await confirm(copy, 'Archive');
    await page.reload();
    await expect(copy.getByText('Duplicate')).toHaveCount(0);
    await page.context().clearCookies();
    await login(page, 'editor');
    await page.goto('/admin');
    await expect(page.locator('.bk-widgets dt').filter({ hasText: 'categories' }).locator('+ dd')).toHaveText('2');
    await page.goto('/admin/categories');
    await expect(original).toBeVisible();
    await expect(copy).toHaveCount(0);
    await expect(original.getByRole('button', { name: /Archive|Duplicate|Restore|Delete permanently/ })).toHaveCount(0);
    await page.context().clearCookies();
    await login(page, 'admin');
    await page.goto('/admin/categories');
    await confirm(copy, 'Restore');
    await confirm(copy, 'Archive');
    await confirm(copy, 'Delete permanently');
    await expect(copy).toHaveCount(0);
    await expect(original).toBeVisible();
});

test('daily totals keep the latest search and local paging under a dashboard filter', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/reporting?filter=store');
    const url = page.url();
    const daily = page.locator('.bk-section').filter({ hasText: 'Daily totals' }).last();
    await daily.scrollIntoViewIfNeeded();
    await expect(daily.getByText('Monday')).toBeVisible();
    await daily.getByRole('button', { name: /^Orders/ }).click();
    await expect(daily.locator('tbody tr').first()).toContainText('Wednesday');
    await daily.getByRole('button', { name: 'Next' }).click();
    await expect(daily.getByText('Tuesday')).toBeVisible();
    await expect(daily.getByText('Wednesday')).toHaveCount(0);

    let release;
    const gate = new Promise(resolve => { release = resolve; });
    const widget = '**/_components/BeaconAdmin:Widget';
    await page.route(widget, async route => {
        const response = await route.fetch();
        await gate;
        await route.fulfill({ response });
    }, { times: 1 });
    const search = daily.getByRole('searchbox');
    const pending = page.waitForRequest(widget);
    await search.fill('Mon');
    await pending;
    try {
        await search.fill('Wed');
    } finally {
        release();
    }
    await expect(daily.getByText('Wednesday')).toBeVisible();
    await expect(daily.getByText('Monday')).toHaveCount(0);
    await expect(search).toHaveValue('Wed');
    await expect(page).toHaveURL(url);
});

test('inbox pagination stops at the last message for this recipient', async ({ page }) => {
    await login(page, 'editor');
    const seed = count => require('node:child_process').execFileSync('php', ['-r', `
        $db = new PDO("sqlite:var/test.sqlite");
        $insert = $db->prepare("INSERT OR IGNORE INTO beacon_inbox(owner,event,body) VALUES ('editor',?,?)");
        for ($i = 1; $i <= $argv[1]; ++$i) {
            $insert->execute(["paging-$i", "Update $i"]);
        }
    `, String(count)]);
    const bell = page.locator('.bk-notifications');
    const older = bell.getByRole('button', { name: 'Older' });
    seed(24);
    await page.reload();
    await bell.locator('summary').click();
    await expect(bell.locator('article')).toHaveCount(25);
    await expect(older).toHaveCount(0);
    seed(25);
    await page.reload();
    await bell.locator('summary').click();
    await older.click();
    await expect(bell.locator('article')).toHaveCount(1);
    await expect(bell.locator('article')).toContainText('Order 1042');
    await bell.getByRole('button', { name: 'Newer' }).click();
    await expect(bell.locator('article').first()).toContainText('Update 25');
});

test('compact table spacing persists per account and resets to the panel default', async ({ page }) => {
    await login(page, 'admin');
    const account = page.locator('summary[aria-label=Account]');
    const cell = page.locator('.bk-ta tbody td').first();
    await expect(cell).toHaveCSS('padding-top', '12px');
    await account.click();
    await page.getByLabel('Compact tables').check();
    await expect(cell).toHaveCSS('padding-top', '6px');
    await page.reload();
    await expect(cell).toHaveCSS('padding-top', '6px');
    await page.context().clearCookies();
    await login(page, 'reader');
    await expect(cell).toHaveCSS('padding-top', '12px');
    await page.context().clearCookies();
    await login(page, 'admin');
    await expect(cell).toHaveCSS('padding-top', '6px');
    await account.click();
    await page.getByText('Reset panel preferences').click();
    await expect(cell).toHaveCSS('padding-top', '12px');
});

test('import preview distinguishes duplicate names in the CSV and catalog', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/tools/transfers');
    await page.locator('textarea').fill('Product,Code\n"Open field,L1');
    await page.getByRole('button', { name: 'Preview', exact: true }).click();
    await expect(page.getByRole('alert')).toHaveText('Invalid CSV quoting at row 1. Close quoted fields and double embedded quotes.');
    await expect(page.getByRole('button', { name: 'Import products' })).toHaveCount(0);
    await page.locator('textarea').fill('Product,Code\nDesk lamp,L1\nDesk lamp,L2\nCanvas tote,L3');
    await page.getByRole('button', { name: 'Read headers' }).click();
    await page.getByText('Preview').click();
    await expect(page.getByRole('alert')).toHaveText([
        'Row 2 · Duplicate product name in this file.',
        'Row 3 · Duplicate record.',
    ]);
    await page.getByLabel('Duplicates').selectOption('skip');
    await page.getByText('Preview').click();
    await expect(page.getByRole('alert')).toHaveCount(0);
    await expect(page.locator('ol li')).toHaveText(['Desk lamp · L1', 'Desk lamp · L2 · Skip', 'Canvas tote · L3 · Skip']);
    await page.getByText('Import products').click();
    await expect(page.getByText('3 processed · 0 failed')).toBeVisible();
    await page.goto('/admin/products?tableSearch=Desk%20lamp');
    await expect(page.locator('tbody tr')).toHaveCount(1);
    await expect(page.locator('tbody tr')).toContainText('L1');
});

test('stock notes stay with their parent when switching tenants', async ({ page }) => {
    await login(page, 'admin');
    const notes = page.getByRole('tabpanel', { name: 'Stock notes' });
    const add = async text => {
        await notes.getByRole('button', { name: 'Create', exact: true }).first().click();
        const dialog = page.getByRole('dialog');
        await dialog.getByLabel('Note').fill(text);
        await dialog.locator('[type=submit]').click();
        await expect(notes.getByText(text)).toBeVisible();
    };
    await page.goto('/admin/stores/north/stock/view/12');
    await add('North shelf');
    await notes.getByRole('searchbox').fill('missing');
    await expect(notes.getByText('North shelf')).toHaveCount(0);
    await page.getByText('Switch tenant').click();
    await page.getByText('South store').click();
    await expect(page.getByText('Southern compass')).toBeVisible();
    expect((await page.goto('/admin/stores/south/stock/view/12')).status()).toBe(404);
    await page.goto('/admin/stores/south/stock/view/13');
    await expect(notes.getByRole('searchbox')).toHaveValue('');
    await expect(notes.getByText('North shelf')).toHaveCount(0);
    await add('South shelf');
    await page.goto('/admin/stores/north/stock/view/12');
    await expect(notes.getByText('North shelf')).toBeVisible();
    await expect(notes.getByText('South shelf')).toHaveCount(0);
});

test('invalid return forms never echo password values in live responses', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admin/returns');
    await page.getByRole('button', { name: 'Create', exact: true }).first().click();
    const dialog = page.getByRole('dialog');
    const password = dialog.locator('input[type=password]');
    const marker = 'demo-only-74219';
    await password.fill(marker);
    const refreshed = page.waitForResponse(response => response.url().endsWith('/BeaconAdmin:Resource'));
    await dialog.locator('[name="actionData[inspected]"]').check();
    await expect(dialog.locator('[name="actionData[inspector]"]')).toBeVisible();
    const refresh = await refreshed;
    expect(refresh.request().postData()).toContain(marker);
    expect((await refresh.text()).includes(marker)).toBe(false);
    await dialog.locator('[name="actionData[inspector]"]').fill('Staff');
    await expect(password).toHaveValue('');
    await dialog.locator('[name="actionData[name]"]').fill('   ');
    await password.fill(marker);
    const submitted = page.waitForResponse(response => response.url().includes('/submitAction'));
    await dialog.locator('[type=submit]').click();
    const response = await submitted;
    expect(response.request().postData()).toContain(marker);
    await expect(dialog.getByRole('alert').first()).toBeVisible();
    expect((await response.text()).includes(marker)).toBe(false);
    await expect(password).toHaveValue('');
});

test('bulk orders confirm, cancel, and report partial failures', async ({ page }) => {
    const orders = '/admin/orders?tableSearch=Order%20104';
    await login(page, 'reader');
    await page.goto(orders);
    await expect(page.getByRole('button', { name: 'Select page' })).toHaveCount(0);

    await page.context().clearCookies();
    await login(page, 'editor');
    await page.goto(orders);
    const processing = page.getByRole('row', { name: /Order 1042/ });
    const selection = processing.getByRole('checkbox');
    const ship = page.getByRole('button', { name: /Mark as shipped/ });
    await selection.check();
    await expect(ship).toHaveText('Mark as shipped (1)');
    await page.getByRole('button', { name: /Shipped 1/ }).click();
    await expect(ship).toHaveCount(0);

    await page.goto(orders);
    await page.getByRole('button', { name: 'Select page' }).click();
    await expect(ship).toHaveText('Mark as shipped (2)');
    await ship.click();
    const dialog = page.getByRole('dialog', { name: 'Mark as shipped (2)' });
    await expect(dialog.getByRole('button', { name: 'Cancel' })).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(dialog).toHaveCount(0);
    await expect(ship).toBeFocused();
    await expect(selection).toBeChecked();
    await expect(processing).toContainText('Processing');

    await ship.click();
    await dialog.getByRole('button', { name: 'Confirm' }).click();
    await expect(page.getByText('1 completed, 1 failed')).toBeVisible();
    await expect(dialog).toHaveCount(0);
    await expect(ship).toHaveCount(0);
    await page.reload();
    await expect(processing).toContainText('Shipped');
});
