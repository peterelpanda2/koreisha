import { randomUUID } from 'node:crypto';
import { assertAnonymous, authenticate, cleanupResident, createResident, expect, test } from './support.js';

test('PT-04 registra una incidencia y la recupera por residente y fechas', async ({ api }) => {
    await assertAnonymous(api, '/api/incidencias');
    const csrfToken = await authenticate(api);
    const residentId = await createResident(api, csrfToken, 'Incidencia');
    const today = new Date().toISOString().slice(0, 10);

    try {
        const created = await api.post('/api/incidencias', {
            data: {
                id_residente: residentId,
                tipo: 'Caída de prueba',
                descripcion: 'Incidencia ficticia PT-04',
                gravedad: 'Baja',
                fecha: `${today} 10:15:00`,
                csrf_token: csrfToken
            }
        });
        expect(created.status()).toBe(200);
        const id = (await created.json()).id_incidencia;

        const result = await api.get('/api/incidencias', {
            params: { residente: residentId, desde: today, hasta: today }
        });
        expect(result.status()).toBe(200);
        const body = await result.json();
        expect(body.incidencias).toHaveLength(1);
        expect(body.incidencias[0].id_incidencia).toBe(id);
        expect(body.incidencias[0].descripcion).toBe('Incidencia ficticia PT-04');
    } finally {
        await cleanupResident(api, csrfToken, residentId);
    }
});

test('PT-05 crea, asigna y completa una tarea conservando la auditoría', async ({ api }) => {
    await assertAnonymous(api, '/api/tareas');
    const csrfToken = await authenticate(api);
    const residentId = await createResident(api, csrfToken, 'Tarea');

    try {
        const employeeResult = await api.post('/api/empleados', {
            data: {
                nombre: 'Personal',
                apellidos: 'Ficticio PT05',
                email: `personal.${randomUUID()}@example.test`,
                puesto: 'Auxiliar',
                csrf_token: csrfToken
            }
        });
        expect(employeeResult.status()).toBe(200);
        const employeeId = (await employeeResult.json()).id_empleado;

        const planResult = await api.post('/api/planes', {
            data: {
                id_residente: residentId,
                objetivos: 'Plan ficticio PT-05',
                csrf_token: csrfToken
            }
        });
        expect(planResult.status()).toBe(200);
        const planId = (await planResult.json()).id_plan;

        const taskResult = await api.post('/api/tareas', {
            data: {
                id_plan: planId,
                descripcion: 'Tarea de movilidad PT-05',
                tipo: 'Movilidad',
                turno: 'Mañana',
                prioridad: 'Normal',
                csrf_token: csrfToken
            }
        });
        expect(taskResult.status()).toBe(200);
        const taskId = (await taskResult.json()).id_tarea;

        const assignment = await api.post(`/api/tareas/${taskId}/asignaciones`, {
            data: { id_empleado: employeeId, csrf_token: csrfToken }
        });
        expect(assignment.status()).toBe(200);

        const update = await api.patch(`/api/tareas/${taskId}/estado`, {
            data: { estado: 'Completada', csrf_token: csrfToken }
        });
        expect(update.status()).toBe(200);

        const savedTask = await api.get('/api/tareas', { params: { estado: 'Completada' } });
        expect(savedTask.status()).toBe(200);
        const task = (await savedTask.json()).tareas.find((item) => item.id_tarea === taskId);
        expect(task).toBeTruthy();
        expect(task.estado).toBe('Completada');

        const auditResponse = await api.get('/api/auditoria');
        expect(auditResponse.status()).toBe(200);
        const audit = (await auditResponse.json()).registros;
        expect(audit.some((entry) => Number(entry.id_elemento) === taskId)).toBe(true);
    } finally {
        await cleanupResident(api, csrfToken, residentId);
    }
});
