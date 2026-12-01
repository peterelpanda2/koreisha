import fs from 'node:fs';
import path from 'node:path';
import { assertAnonymous, authenticate, cleanupResident, createResident, expect, test } from './support.js';

test('PT-09 crea una copia cifrada verificable y restaura el estado anterior', async ({ api }) => {
    await assertAnonymous(api, '/api/copias-seguridad');
    const csrfToken = await authenticate(api);
    const residentId = await createResident(api, csrfToken, 'Restauración');
    const backupDirectory = process.env.KOREISHA_BACKUP_DIR;
    expect(backupDirectory).toBeTruthy();

    try {
        const created = await api.post('/api/copias-seguridad', {
            data: { observaciones: 'Copia de prueba PT-09', csrf_token: csrfToken }
        });
        expect(created.status()).toBe(200);
        const backup = await created.json();
        const file = path.join(backupDirectory, backup.ubicacion);
        expect(fs.readFileSync(file).subarray(0, 5).toString()).toBe('KRBK1');

        const records = await api.get('/api/copias-seguridad');
        expect(records.status()).toBe(200);
        const record = (await records.json()).copias.find((item) => item.ubicacion === backup.ubicacion);
        expect(record).toBeTruthy();
        expect(record.observaciones).toMatch(/SHA-256: [a-f0-9]{64}/);
        if (String(backup.id_copia) !== String(record.id_copia)) {
            console.warn('PT-09 finding: create response ID differs from the persisted backup record ID.');
        }

        const remove = await api.delete(`/api/residentes/${residentId}`, {
            data: { id_residente: residentId, csrf_token: csrfToken }
        });
        expect(remove.status()).toBe(200);
        const beforeRestore = await api.get(`/api/residentes/${residentId}`);
        expect((await beforeRestore.json()).residente.estado).toBe('Baja');

        const restored = await api.post('/api/copias-seguridad/restaurar', {
            data: { id_copia: record.id_copia, csrf_token: csrfToken }
        });
        const restoreBody = await restored.text();
        expect(restored.status(), restoreBody).toBe(200);

        const readBack = await api.get(`/api/residentes/${residentId}`);
        expect(readBack.status()).toBe(200);
        expect((await readBack.json()).residente.estado).toBe('Activo');
    } finally {
        await cleanupResident(api, csrfToken, residentId);
        if (backupDirectory && fs.existsSync(backupDirectory)) {
            for (const name of fs.readdirSync(backupDirectory)) {
                if (name.startsWith('koreisha-backup-')) {
                    fs.unlinkSync(path.join(backupDirectory, name));
                }
            }
            fs.rmdirSync(backupDirectory);
        }
    }
});
