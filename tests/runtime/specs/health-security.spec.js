import { assertAnonymous, authenticate, cleanupResident, createResident, credentials, expect, newApiContext, test } from './support.js';

test('PT-03 permite consultar datos sanitarios solo a perfiles autorizados', async ({ api }) => {
    await assertAnonymous(api, '/api/sanitario');
    const adminToken = await authenticate(api);
    const residentId = await createResident(api, adminToken, 'Salud');

    try {
        const save = await api.post('/api/sanitario', {
            data: {
                id_residente: residentId,
                antecedentes: 'Antecedente ficticio para prueba',
                alergias: 'Alergia ficticia',
                csrf_token: adminToken
            }
        });
        expect(save.status()).toBe(200);

        const nurse = await newApiContext();
        const employee = await newApiContext();
        try {
            await authenticate(nurse, credentials.nurse);
            await authenticate(employee, credentials.employee);

            const allowed = await nurse.get(`/api/residentes/${residentId}/historia-sanitaria`);
            expect(allowed.status()).toBe(200);
            const history = await allowed.json();
            expect(history.historia_sanitaria.antecedentes).toBe('Antecedente ficticio para prueba');

            const denied = await employee.get(`/api/residentes/${residentId}/historia-sanitaria`);
            expect(denied.status()).toBe(403);
        } finally {
            await nurse.dispose();
            await employee.dispose();
        }
    } finally {
        await cleanupResident(api, adminToken, residentId);
    }
});

test('PT-07 muestra observaciones como texto y no ejecuta carga XSS', async ({ api, page }) => {
    await assertAnonymous(api, '/api/sanitario');
    const csrfToken = await authenticate(api);
    const residentId = await createResident(api, csrfToken, 'XSS');
    const payload = '<img src=x onerror="window.__koreishaXss=1">';

    try {
        const save = await api.post('/api/sanitario', {
            data: {
                id_residente: residentId,
                alergias: payload,
                csrf_token: csrfToken
            }
        });
        expect(save.status()).toBe(200);

        await page.goto('/?action=login');
        await page.locator('input[name="nombre_usuario"]').fill(credentials.admin.username);
        await page.locator('input[name="password"]').fill(credentials.admin.password);
        await page.getByRole('button', { name: 'Entrar' }).click();
        await page.goto('/?action=sanitario');
        await expect(page.getByText(payload, { exact: true }).first()).toBeVisible();
        expect(await page.locator('img[onerror]').count()).toBe(0);
        expect(await page.evaluate(() => window.__koreishaXss === 1)).toBe(false);
    } finally {
        await cleanupResident(api, csrfToken, residentId);
    }
});

test('PT-08 rechaza solicitudes sin sesión y con rol insuficiente', async ({ api }) => {
    await assertAnonymous(api, '/api/sanitario');

    const employee = await newApiContext();
    try {
        await authenticate(employee, credentials.employee);
        const denied = await employee.get('/api/sanitario');
        expect(denied.status()).toBe(403);

        const allowed = await api.post('/api/login', {
            data: {
                nombre_usuario: credentials.nurse.username,
                password: credentials.nurse.password
            }
        });
        expect(allowed.status()).toBe(200);
        const history = await api.get('/api/sanitario');
        expect(history.status()).toBe(200);
    } finally {
        await employee.dispose();
    }
});
