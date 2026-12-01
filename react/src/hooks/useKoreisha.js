import { useCallback, useEffect, useState } from 'react';
import { formValues, request, submitData } from '../api/client.js';

export default function useKoreisha() {
    const [route, setRoute] = useState(() => new URLSearchParams(window.location.search).get('action') || 'inicio');
    const [user, setUser] = useState(null);
    const [permissions, setPermissions] = useState([]);
    const [sessionResolved, setSessionResolved] = useState(false);
    const [csrfToken, setCsrfToken] = useState('');
    const [data, setData] = useState({});
    const [notice, setNotice] = useState(null);
    const [pageError, setPageError] = useState('');
    const [loading, setLoading] = useState(false);
    const [reloadKey, setReloadKey] = useState(0);
    const [filter, setFilter] = useState({ buscar: '', estado: '', habitacion: '' });
    const [managementFilter, setManagementFilter] = useState({
        turno: '',
        tareaEstado: '',
        residente: '',
        desde: '',
        hasta: '',
        incidenciaEstado: '',
        gravedad: ''
    });

    function navigate(action, replace = false) {
        const url = new URL(window.location.href);
        url.search = '';
        url.searchParams.set('action', action);
        if (replace) {
            window.history.replaceState({}, '', url);
        } else {
            window.history.pushState({}, '', url);
        }
        setRoute(action);
        setNotice(null);
        setPageError('');
    }

    useEffect(() => {
        const handlePopState = () => {
            setRoute(new URLSearchParams(window.location.search).get('action') || 'inicio');
            setNotice(null);
            setPageError('');
        };
        window.addEventListener('popstate', handlePopState);
        return () => window.removeEventListener('popstate', handlePopState);
    }, []);

    useEffect(() => {
        let current = true;
        request('me').then((result) => {
            if (!current) return;
            setUser(result.usuario);
            setPermissions(result.permisos);
            setCsrfToken(result.csrf_token);
            setSessionResolved(true);
            if (route === 'login') {
                const url = new URL(window.location.href);
                url.searchParams.set('action', 'inicio');
                window.history.replaceState({}, '', url);
                setRoute('inicio');
            }
        }).catch((error) => {
            if (!current) return;
            setSessionResolved(true);
            if (error.status === 401) {
                setUser(null);
                setPermissions([]);
                if (route !== 'login') {
                    const url = new URL(window.location.href);
                    url.searchParams.set('action', 'login');
                    window.history.replaceState({}, '', url);
                    setRoute('login');
                }
            } else {
                setPageError(error.message);
            }
        });
        return () => { current = false; };
    }, []);

    useEffect(() => {
        if (!user || route === 'login') {
            setData({});
            setLoading(false);
            return undefined;
        }
        if (route === 'inicio' && !permissions.includes('tareas.consultar')) {
            setData({});
            setLoading(false);
            return undefined;
        }
        let current = true;
        setLoading(true);
        setData({});
        setPageError('');
        const query = route === 'residentes' ? filter : {};
        const loadPage = route === 'inicio'
            ? request('resumen')
            : route === 'gestion'
            ? Promise.all([
                request('tareas', { query: { turno: managementFilter.turno, estado: managementFilter.tareaEstado } }),
                request('incidencias', { query: {
                    residente: managementFilter.residente,
                    desde: managementFilter.desde,
                    hasta: managementFilter.hasta,
                    estado: managementFilter.incidenciaEstado,
                    gravedad: managementFilter.gravedad
                } })
            ])
                .then(([tasks, incidents]) => ({
                    ...tasks,
                    tareas: tasks.tareas,
                    incidencias: incidents.incidencias
                }))
            : route === 'residentes'
                ? Promise.all([request('residentes', { query }), request('habitaciones')])
                    .then(([residents, rooms]) => ({
                        residentes: residents.residentes,
                        habitaciones: rooms.habitaciones
                    }))
            : route === 'sanitario'
                ? Promise.all([request('sanitario'), request('medicaciones')])
                    .then(([health, medicine]) => ({
                        datos_sanitarios: health.datos_sanitarios,
                        medicaciones: medicine.medicaciones
                    }))
            : request(route, { query });
        loadPage.then((result) => {
            if (current) setData(result);
        }).catch((error) => {
            if (!current) return;
            if (error.status === 401) {
                setUser(null);
                navigate('login', true);
            } else {
                setPageError(error.message);
            }
        }).finally(() => {
            if (current) setLoading(false);
        });
        return () => { current = false; };
    }, [user, permissions, route, filter, managementFilter, reloadKey]);

    async function submit(event, action, confirmMessage) {
        event.preventDefault();
        const form = event.currentTarget;
        if (confirmMessage && !window.confirm(confirmMessage)) {
            return null;
        }
        try {
            const result = await request(action, {
                method: 'POST',
                ...submitData(form),
                csrfToken
            });
            setNotice({ text: result.message || 'Operación completada.', error: false });
            setReloadKey((value) => value + 1);
            return result;
        } catch (error) {
            setNotice({ text: error.message, error: true });
            return null;
        }
    }

    async function mutate(action, data, confirmMessage, method = 'POST') {
        if (confirmMessage && !window.confirm(confirmMessage)) {
            return null;
        }
        try {
            const result = await request(action, { method, data, csrfToken });
            setNotice({ text: result.message || 'Operación completada.', error: false });
            setReloadKey((value) => value + 1);
            return result;
        } catch (error) {
            setNotice({ text: error.message, error: true });
            return null;
        }
    }

    async function login(event) {
        event.preventDefault();
        try {
            await request('login', { method: 'POST', data: formValues(event.currentTarget) });
            const result = await request('me');
            setUser(result.usuario);
            setPermissions(result.permisos);
            setCsrfToken(result.csrf_token);
            setNotice(null);
            navigate('inicio');
        } catch (error) {
            setNotice({ text: error.message, error: true });
        }
    }

    async function logout() {
        try {
            await request('logout', { method: 'POST', data: {}, csrfToken });
            setUser(null);
            setPermissions([]);
            setCsrfToken('');
            navigate('login');
        } catch (error) {
            setNotice({ text: error.message, error: true });
        }
    }

    const loadResident = useCallback((id) => {
        return request('resident_detail', { query: { id_residente: id } });
    }, []);

    return {
        route,
        user,
        permissions,
        sessionResolved,
        data,
        notice,
        pageError,
        loading,
        filter,
        setFilter,
        managementFilter,
        setManagementFilter,
        navigate,
        submit,
        mutate,
        loadResident,
        login,
        logout
    };
}
