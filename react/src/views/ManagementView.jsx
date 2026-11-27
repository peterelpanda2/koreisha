import { useState } from 'react';
import { DataTable, PageFrame, PageTitle, Panel, SubmitButton } from '../components/ui.jsx';

export default function ManagementView({ data, permissions, submit }) {
    const [taskFilters, setTaskFilters] = useState({ turno: '', estado: '' });
    const [incidentFilters, setIncidentFilters] = useState({ residente: '', desde: '', hasta: '', estado: '', gravedad: '' });
    const filteredTasks = (data.tareas ?? []).filter((task) =>
        (!taskFilters.turno || task.turno === taskFilters.turno)
        && (!taskFilters.estado || task.estado === taskFilters.estado)
    );
    const filteredIncidents = (data.incidencias ?? []).filter((item) =>
        (!incidentFilters.residente || String(item.id_residente) === incidentFilters.residente)
        && (!incidentFilters.estado || item.estado === incidentFilters.estado)
        && (!incidentFilters.gravedad || item.gravedad === incidentFilters.gravedad)
        && (!incidentFilters.desde || String(item.fecha).slice(0, 10) >= incidentFilters.desde)
        && (!incidentFilters.hasta || String(item.fecha).slice(0, 10) <= incidentFilters.hasta)
    );
    const tasks = filteredTasks.map((task) => (
        <tr key={task.id_tarea}>
            <td>{task.residente_nombre ?? ''} {task.residente_apellidos ?? ''}</td><td>{task.descripcion}</td><td>{task.fecha_programada ?? ''}</td><td>{task.turno ?? '—'}</td><td>{task.prioridad}</td>
            <td>
                <form className="grid gap-2" onSubmit={(event) => submit(event, 'cambiar_estado_tarea')}>
                    <input type="hidden" name="id_tarea" value={task.id_tarea} />
                    <select name="estado" defaultValue={task.estado}>{['Pendiente', 'En curso', 'Completada', 'Cancelada'].map((status) => <option key={status}>{status}</option>)}</select>
                    <SubmitButton type="submit">Cambiar</SubmitButton>
                </form>
                <form className="grid gap-2" onSubmit={(event) => submit(event, 'asignar_tarea')}>
                    <input type="hidden" name="id_tarea" value={task.id_tarea} />
                    <input type="number" name="id_empleado" min="1" placeholder="ID empleado" required />
                    <SubmitButton type="submit">Asignar</SubmitButton>
                </form>
            </td>
        </tr>
    ));
    const incidents = filteredIncidents.map((item) => (
        <tr key={item.id_incidencia}>
            <td>{item.residente_nombre} {item.residente_apellidos}<div className="text-sm text-slate-500">ID {item.id_residente}</div></td><td>{item.fecha}</td><td>{item.tipo ?? ''}</td><td>{item.descripcion}</td><td>{item.gravedad ?? ''}</td>
            <td><form className="grid min-w-56 gap-2" onSubmit={(event) => submit(event, 'actualizar_seguimiento_incidencia')}>
                <input type="hidden" name="id_incidencia" value={item.id_incidencia} />
                <select name="estado" defaultValue={item.estado}>{['Pendiente', 'En seguimiento', 'Resuelta'].map((status) => <option key={status}>{status}</option>)}</select>
                <textarea name="medidas_adoptadas" defaultValue={item.medidas_adoptadas ?? ''} placeholder="Actuaciones y medidas" />
                <SubmitButton type="submit">Guardar seguimiento</SubmitButton>
            </form></td>
        </tr>
    ));
    return (
        <PageFrame>
            <Panel>
                <PageTitle>Tareas e incidencias</PageTitle>
                <div className="my-4 grid gap-3 sm:grid-cols-2">
                    <label>Filtrar tareas por turno<select value={taskFilters.turno} onChange={(event) => setTaskFilters({ ...taskFilters, turno: event.target.value })}><option value="">Todos los turnos</option>{['Mañana', 'Tarde', 'Noche'].map((turno) => <option key={turno}>{turno}</option>)}</select></label>
                    <label>Filtrar tareas por estado<select value={taskFilters.estado} onChange={(event) => setTaskFilters({ ...taskFilters, estado: event.target.value })}><option value="">Todos los estados</option>{['Pendiente', 'En curso', 'Completada', 'Cancelada'].map((estado) => <option key={estado}>{estado}</option>)}</select></label>
                </div>
                <h2 className="text-xl font-semibold text-emerald-950">Tareas</h2>
                <DataTable headings={['Residente', 'Descripción', 'Fecha', 'Turno', 'Prioridad', 'Estado / asignación']} rows={tasks} />
                <h2 className="mt-5 text-xl font-semibold text-emerald-950">Incidencias</h2>
                <div className="my-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <label>Residente ID<input type="number" min="1" value={incidentFilters.residente} onChange={(event) => setIncidentFilters({ ...incidentFilters, residente: event.target.value })} /></label>
                    <label>Desde<input type="date" value={incidentFilters.desde} onChange={(event) => setIncidentFilters({ ...incidentFilters, desde: event.target.value })} /></label>
                    <label>Hasta<input type="date" value={incidentFilters.hasta} onChange={(event) => setIncidentFilters({ ...incidentFilters, hasta: event.target.value })} /></label>
                    <label>Estado<select value={incidentFilters.estado} onChange={(event) => setIncidentFilters({ ...incidentFilters, estado: event.target.value })}><option value="">Todos</option>{['Pendiente', 'En seguimiento', 'Resuelta'].map((estado) => <option key={estado}>{estado}</option>)}</select></label>
                    <label>Gravedad<select value={incidentFilters.gravedad} onChange={(event) => setIncidentFilters({ ...incidentFilters, gravedad: event.target.value })}><option value="">Todas</option>{['Baja', 'Media', 'Alta'].map((gravedad) => <option key={gravedad}>{gravedad}</option>)}</select></label>
                </div>
                <DataTable headings={['Residente', 'Fecha', 'Tipo', 'Descripción', 'Gravedad', 'Seguimiento / actuaciones']} rows={incidents} />
            </Panel>
            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                {permissions.includes('tareas.gestionar') && (
                    <Panel>
                        <h2 className="text-xl font-semibold text-emerald-950">Nueva tarea</h2>
                        <form className="grid gap-4" onSubmit={(event) => submit(event, 'guardar_tarea')}>
                            <label>ID plan<span className="required-indicator" aria-hidden="true">*</span><input type="number" name="id_plan" min="1" required /></label>
                            <label>Descripción<span className="required-indicator" aria-hidden="true">*</span><textarea name="descripcion" required /></label>
                            <label>Fecha programada<input type="datetime-local" name="fecha_programada" /></label>
                            <label>Tipo<select name="tipo">{['Higiene', 'Alimentacion', 'Medicacion', 'Movilidad', 'Otro'].map((value) => <option key={value}>{value}</option>)}</select></label>
                            <label>Turno<select name="turno"><option value="">Sin turno</option><option>Mañana</option><option>Tarde</option><option>Noche</option></select></label>
                            <label>Prioridad<select name="prioridad">{['Baja', 'Normal', 'Alta', 'Urgente'].map((value) => <option key={value}>{value}</option>)}</select></label>
                            <SubmitButton type="submit">Crear tarea</SubmitButton>
                        </form>
                    </Panel>
                )}
                {permissions.includes('incidencias.gestionar') && (
                    <Panel>
                        <h2 className="text-xl font-semibold text-emerald-950">Nueva incidencia</h2>
                        <form className="grid gap-4" onSubmit={(event) => submit(event, 'guardar_incidencia')}>
                            <label>ID residente<span className="required-indicator" aria-hidden="true">*</span><input type="number" name="id_residente" min="1" required /></label>
                            <label>Tipo<input name="tipo" /></label>
                            <label>Descripción<span className="required-indicator" aria-hidden="true">*</span><textarea name="descripcion" required /></label>
                            <label>Gravedad<select name="gravedad"><option>Baja</option><option>Media</option><option>Alta</option></select></label>
                            <SubmitButton type="submit">Crear incidencia</SubmitButton>
                        </form>
                    </Panel>
                )}
            </div>
        </PageFrame>
    );
}
