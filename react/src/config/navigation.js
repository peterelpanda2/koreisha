export const navigation = [
    { action: 'inicio', label: 'Inicio' },
    { action: 'residentes', label: 'Residentes', permission: 'residentes.consultar' },
    { action: 'sanitario', label: 'Sanitario', permission: 'sanitario.consultar' },
    { action: 'gestion', label: 'Gestión', permission: 'tareas.gestionar' },
    { action: 'alertas', label: 'Alertas', permission: 'tareas.gestionar' },
    { action: 'usuarios', label: 'Usuarios', permission: 'usuarios.gestionar' },
    { action: 'informes', label: 'Informes', permission: 'informes.consultar' },
    { action: 'auditoria', label: 'Auditoría', permission: 'auditoria.consultar' },
    { action: 'sistema', label: 'Sistema', permission: 'copias.gestionar' }
];

export const dashboardCards = [
    ['residentes.consultar', 'Residentes', 'Consulta y administra las fichas.', 'residentes', 'Gestionar'],
    ['sanitario.consultar', 'Sanitario', 'Accede a la información sanitaria.', 'sanitario', 'Consultar'],
    ['tareas.gestionar', 'Gestión', 'Revisa tareas e incidencias.', 'gestion', 'Ver gestión'],
    ['usuarios.gestionar', 'Usuarios', 'Administra cuentas y permisos de acceso.', 'usuarios', 'Gestionar usuarios'],
    ['informes.consultar', 'Informes', 'Consulta y genera informes.', 'informes', 'Abrir informes'],
    ['auditoria.consultar', 'Auditoría', 'Consulta quién realizó cada modificación.', 'auditoria', 'Ver auditoría'],
    ['copias.gestionar', 'Sistema', 'Consulta y crea copias de seguridad.', 'sistema', 'Administrar sistema']
];
