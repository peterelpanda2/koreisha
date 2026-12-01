import { randomUUID } from 'node:crypto';
import { expect, request, test as base } from '@playwright/test';

const baseURL = process.env.KOREISHA_TEST_BASE_URL || 'http://127.0.0.1:8081';

export const test = base.extend({
    api: async ({}, use) => {
        const context = await request.newContext({
            baseURL,
            extraHTTPHeaders: { Accept: 'application/json' }
        });
        await use(context);
        await context.dispose();
    }
});

export { expect };

export const credentials = {
    admin: {
        username: 'admin_pruebas',
        password: process.env.KOREISHA_ADMIN_PASSWORD || ''
    },
    nurse: {
        username: 'sanitario_pruebas',
        password: process.env.KOREISHA_TEST_NURSE_PASSWORD || ''
    },
    employee: {
        username: 'empleado_pruebas',
        password: process.env.KOREISHA_TEST_EMPLOYEE_PASSWORD || ''
    }
};

export function newApiContext() {
    return request.newContext({
        baseURL,
        extraHTTPHeaders: { Accept: 'application/json' }
    });
}

export async function authenticate(api, account = credentials.admin) {
    expect(account.password.length).toBeGreaterThanOrEqual(16);
    const response = await api.post('/api/login', {
        data: {
            nombre_usuario: account.username,
            password: account.password
        }
    });
    expect(response.status()).toBe(200);
    const body = await response.json();
    expect(body.success).toBe(true);
    expect(body.csrf_token).toBeTruthy();
    return body.csrf_token;
}

export async function createResident(api, csrfToken, label = 'PT') {
    const unique = randomUUID().replace(/-/g, '').slice(0, 12);
    const response = await api.post('/api/residentes', {
        data: {
            nombre: `${label} ${unique}`,
            apellidos: `Residente de prueba ${unique}`,
            dni: `TST-${unique}`,
            fecha_ingreso: new Date().toISOString().slice(0, 10),
            csrf_token: csrfToken
        }
    });
    expect(response.status()).toBe(200);
    const body = await response.json();
    expect(body.success).toBe(true);
    return body.id_residente;
}

export async function assertAnonymous(api, endpoint = '/api/me') {
    const response = await api.get(endpoint);
    expect(response.status()).toBe(401);
}

export async function cleanupResident(api, csrfToken, residentId) {
    if (!residentId) return;
    const response = await api.delete(`/api/residentes/${residentId}`, {
        data: {
            id_residente: residentId,
            csrf_token: csrfToken
        }
    });
    expect([200, 404]).toContain(response.status());
}
