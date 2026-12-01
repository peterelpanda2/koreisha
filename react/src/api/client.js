function apiTarget(action, method, data, formData, query) {
    const value = (key) => formData?.get(key) ?? data?.[key] ?? query?.[key];
    const id = (key) => encodeURIComponent(String(value(key) ?? ''));
    const targets = {
        me: ['/api/me', 'GET'],
        login: ['/api/login', 'POST'],
        logout: ['/api/logout', 'POST'],
        habitaciones: ['/api/habitaciones', 'GET'],
        resident_detail: [`/api/residentes/${id('id_residente')}`, 'GET'],
        residentes: ['/api/residentes', 'GET'],
        asignar_habitacion: [`/api/residentes/${id('id_residente')}/habitacion`, 'POST'],
        guardar_contacto: [`/api/residentes/${id('id_residente')}/contactos`, 'POST'],
        actualizar_contacto: [`/api/contactos/${id('id_contacto')}`, 'PUT'],
        eliminar_contacto: [`/api/contactos/${id('id_contacto')}`, 'DELETE'],
        guardar_datos_administrativos: [`/api/residentes/${id('id_residente')}/datos-administrativos`, 'PUT'],
        guardar_preferencia: [`/api/residentes/${id('id_residente')}/preferencias`, 'POST'],
        actualizar_preferencia: [`/api/preferencias/${id('id_preferencia')}`, 'PUT'],
        eliminar_preferencia: [`/api/preferencias/${id('id_preferencia')}`, 'DELETE'],
        registrar_baja: [`/api/residentes/${id('id_residente')}/baja`, 'PATCH'],
        sanitario: ['/api/sanitario', 'GET'],
        guardar_dato_sanitario: ['/api/sanitario', 'POST'],
        medicaciones: ['/api/medicaciones', 'GET'],
        guardar_medicacion: ['/api/medicaciones', 'POST'],
        registrar_administracion: [`/api/medicaciones/${id('id_medicacion')}/administraciones`, 'POST'],
        resumen: ['/api/resumen', 'GET'],
        tareas: ['/api/tareas', 'GET'],
        incidencias: ['/api/incidencias', 'GET'],
        guardar_tarea: ['/api/tareas', 'POST'],
        guardar_empleado: ['/api/empleados', 'POST'],
        guardar_plan: ['/api/planes', 'POST'],
        guardar_incidencia: ['/api/incidencias', 'POST'],
        actualizar_seguimiento_incidencia: [`/api/incidencias/${id('id_incidencia')}/seguimiento`, 'PATCH'],
        cambiar_estado_tarea: [`/api/tareas/${id('id_tarea')}/estado`, 'PATCH'],
        asignar_tarea: [`/api/tareas/${id('id_tarea')}/asignaciones`, 'POST'],
        alertas: ['/api/alertas', 'GET'],
        marcar_alerta: [`/api/alertas/${id('id_alerta')}/estado`, 'PATCH'],
        usuarios: ['/api/usuarios', 'GET'],
        informes: ['/api/informes', 'GET'],
        generar_informe: ['/api/informes', 'POST'],
        auditoria: ['/api/auditoria', 'GET'],
        sistema: ['/api/copias-seguridad', 'GET'],
        crear_copia: ['/api/copias-seguridad', 'POST'],
        restaurar_copia: ['/api/copias-seguridad/restaurar', 'POST']
    };

    if (action === 'guardar_residente') {
        const residentId = value('id_residente');
        if (residentId && formData) {
            return ['/api/residentes', 'POST'];
        }
        return residentId
            ? [`/api/residentes/${encodeURIComponent(String(residentId))}`, 'PUT']
            : ['/api/residentes', 'POST'];
    }
    if (action === 'eliminar_residente') {
        return [`/api/residentes/${id('id_residente')}`, 'DELETE'];
    }
    if (action === 'guardar_usuario') {
        const userId = value('id_usuario');
        if (userId && formData) {
            return ['/api/usuarios', 'POST'];
        }
        return userId
            ? [`/api/usuarios/${encodeURIComponent(String(userId))}`, 'PUT']
            : ['/api/usuarios', 'POST'];
    }
    if (action === 'desactivar_usuario') {
        return [`/api/usuarios/${id('id_usuario')}`, 'DELETE'];
    }
    return targets[action] ?? [`/api/${encodeURIComponent(action)}`, method];
}

export async function request(action, { method = 'GET', query = {}, data, formData, csrfToken } = {}) {
    const headers = { Accept: 'application/json' };
    const [path, apiMethod] = apiTarget(action, method, data, formData, query);
    const options = { method: apiMethod, credentials: 'same-origin', headers };
    const url = new URL(path.replace(/^\//, ''), window.location.href);
    Object.entries(query).forEach(([key, value]) => {
        if (value !== '' && value !== null && value !== undefined) {
            url.searchParams.set(key, value);
        }
    });

    if (formData) {
        formData.set('csrf_token', csrfToken ?? '');
        options.body = formData;
    } else if (data !== undefined) {
        const payload = { ...data };
        if (apiMethod !== 'GET' && action !== 'login') {
            payload.csrf_token = csrfToken ?? '';
        }
        headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(payload);
    }

    const response = await fetch(url.toString(), options);
    const result = await response.json();
    if (!response.ok || result.success === false) {
        const error = new Error(result.message || 'La solicitud no pudo completarse.');
        error.status = response.status;
        throw error;
    }
    return result;
}

export function formValues(form) {
    const values = {};
    for (const [rawName, value] of new FormData(form).entries()) {
        if (value instanceof File) {
            continue;
        }
        const isArray = rawName.endsWith('[]');
        const name = isArray ? rawName.slice(0, -2) : rawName;
        if (isArray) {
            values[name] = [...(values[name] ?? []), value];
        } else {
            values[name] = value;
        }
    }
    return values;
}

export function submitData(form) {
    if (form.querySelector('input[type="file"]')) {
        return { formData: new FormData(form) };
    }
    return { data: formValues(form) };
}

export function actionUrl(action, query = {}) {
    const url = new URL('index.php', window.location.href);
    url.search = '';
    url.searchParams.set('action', action);
    Object.entries(query).forEach(([key, value]) => {
        if (value !== '' && value !== null && value !== undefined) {
            url.searchParams.set(key, value);
        }
    });
    return url.toString();
}
