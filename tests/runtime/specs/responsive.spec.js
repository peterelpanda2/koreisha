import fs from 'node:fs';
import path from 'node:path';
import { credentials, expect, test } from './support.js';

test('PT-10 renderiza la aplicación en escritorio y viewport de tableta sin desbordamiento', async ({ page }) => {
    const evidenceDirectory = path.resolve('tests/evidence');
    fs.mkdirSync(evidenceDirectory, { recursive: true });

    await page.goto('/?action=login');
    await expect(page.getByRole('heading', { name: 'Iniciar sesión' })).toBeVisible();
    await page.locator('input[name="nombre_usuario"]').fill(credentials.admin.username);
    await page.locator('input[name="password"]').fill(credentials.admin.password);
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page.locator('header')).toBeVisible();

    await page.goto('/?action=residentes');
    await expect(page.getByRole('heading', { name: /residentes/i })).toBeVisible();

    await page.setViewportSize({ width: 1440, height: 900 });
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
    await page.screenshot({ path: path.join(evidenceDirectory, 'PT-10-escritorio.png') });

    await page.setViewportSize({ width: 1024, height: 768 });
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
    await page.screenshot({ path: path.join(evidenceDirectory, 'PT-10-tableta-1024x768.png') });
});
