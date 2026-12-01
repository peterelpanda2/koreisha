import { assertAnonymous, authenticate, cleanupResident, createResident, credentials, expect, test } from './support.js';

test('PT-01 crea y recupera una ficha de residente ficticio', async ({ api }) => {
    await assertAnonymous(api, '/api/residentes');

    const invalidLogin = await api.post('/api/login', {
        data: { nombre_usuario: credentials.admin.username, password: 'clave incorrecta' }
    });
    expect(invalidLogin.status()).toBe(401);

    const csrfToken = await authenticate(api);
    const residentId = await createResident(api, csrfToken, 'Alta');
    try {
        const response = await api.get(`/api/residentes/${residentId}`);
        expect(response.status()).toBe(200);
        const body = await response.json();
        expect(body.residente.id_residente).toBe(residentId);
        expect(body.residente.nombre).toContain('Alta');
        expect(body.residente.estado).toBe('Activo');
    } finally {
        await cleanupResident(api, csrfToken, residentId);
    }
});

test('PT-02 ejecuta diez búsquedas sobre 500 residentes en menos de dos segundos cada una', async ({ api }) => {
    await assertAnonymous(api, '/api/residentes');
    const csrfToken = await authenticate(api);
    const elapsed = [];

    for (let run = 1; run <= 10; run++) {
        const start = performance.now();
        const response = await api.get('/api/residentes', {
            params: { buscar: 'PT02RUNTIME-0250' }
        });
        elapsed.push(performance.now() - start);
        expect(response.status()).toBe(200);
        const body = await response.json();
        expect(body.success).toBe(true);
        expect(body.residentes).toHaveLength(1);
        expect(body.residentes[0].apellidos).toBe('PT02RUNTIME-0250');
    }

    expect(Math.max(...elapsed)).toBeLessThan(2000);
    console.log(`PT-02 timings (ms): ${elapsed.map((value) => value.toFixed(1)).join(', ')}`);
});

test('PT-06 trata la inyección SQL como texto y no expone registros', async ({ api }) => {
    await assertAnonymous(api, '/api/residentes');
    await authenticate(api);

    const response = await api.get('/api/residentes', {
        params: { buscar: "' OR 1=1 --" }
    });
    expect(response.status()).toBe(200);
    const body = await response.json();
    expect(body.success).toBe(true);
    expect(body.residentes).toEqual([]);
});
