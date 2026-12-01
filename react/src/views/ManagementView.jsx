import { DataTable, PageFrame, PageTitle, Panel, SubmitButton } from '../components/ui.jsx';

export default function ManagementView({ data, permissions, submit, filter, setFilter }) {
    const set = (key, value) => setFilter((current) => ({ ...current, [key]: value }));
    const tasks = (data.tareas ?? []).map((task) => (
        <tr key={task.id_tarea}>
            <td>{task.residente_nombre ?? ''} {task.residente_apellidos ?? ''}</td><td>{task.descripcion}</td><td>{task.fecha_programada ?? ''}</td><td>{task.turno ?? '—'}</td><td>{task.prioridad}</td>
            <td>
                {permissions.includes('tareas.gestionar')
                    ? <>
                        <form className="grid gap-2" onSubmit={(event) => submit(event, 'cambiar_estado_tarea')}>
                            <input type="hidden" name="id_tarea" value={task.id_tarea} />
                            <select name="estado" defaultValue={task.estado}>{['Pendiente', 'En curso', 'Completada', 'Cancelada'].map((status) => <option key={status}>{status}</option>)}</select>
                            <SubmitButton type="submit">Cambiar</SubmitButton>
                        </form>
                        <form className="grid gap-2" onSubmit={(event) => submit(event, 'asignar_tarea')}>
                            <input type="hidden" name="id_tarea" value={task.id_tarea} />
                            <select name="id_empleado" required defaultValue="">
                                <option value="" disabled>Seleccionar empleado</option>
                                {(data.empleados ?? []).map((employee) => <option key={employee.id_empleado} value={employee.id_empleado}>{employee.nombre} {employee.apellidos}{employee.puesto ? ` · ${employee.puesto}` : ''}</option>)}
                            </select>
                            <SubmitButton type="submit">Asignar</SubmitButton>
                        </form>
                    </>
                    : <span>{task.estado}</span>}
            </td>
        </tr>
    ));
    const incidents = (data.incidencias ?? []).map((item) => (
        <tr key={item.id_incidencia}>
            <td>{item.residente_nombre} {item.residente_apellidos}<div className="text-sm text-slate-500">ID {item.id_residente}</div></td><td>{item.fecha}</td><td>{item.tipo ?? ''}</td><td>{item.descripcion}</td><td>{item.gravedad ?? ''}</td>
            <td>{permissions.includes('incidencias.gestionar')
                ? <form className="grid min-w-56 gap-2" onSubmit={(event) => submit(event, 'actualizar_seguimiento_incidencia')}>
                    <input type="hidden" name="id_incidencia" value={item.id_incidencia} />
                    <select name="estado" defaultValue={item.estado}>{['Pendiente', 'En seguimiento', 'Resuelta'].map((status) => <option key={status}>{status}</option>)}</select>
                    <textarea name="medidas_adoptadas" defaultValue={item.medidas_adoptadas ?? ''} placeholder="Actuaciones y medidas" />
                    <SubmitButton type="submit">Guardar seguimiento</SubmitButton>
                </form>
                : <span>{item.estado}</span>}</td>
        </tr>
    ));
    const employeeRows = (data.empleados ?? []).map((employee) => (
        <tr key={employee.id_empleado}><td>{employee.nombre} {employee.apellidos}</td><td>{employee.puesto ?? '—'}</td></tr>
    ));
    const planRows = (data.planes ?? []).map((plan) => (
        <tr key={plan.id_plan}><td>#{plan.id_plan}</td><td>{plan.residente_nombre} {plan.residente_apellidos}</td><td>{plan.fecha_creacion}</td><td>{plan.fecha_revision ?? '—'}</td></tr>
    ));
    return (
        <PageFrame>
            <Panel>
                <PageTitle>Tareas e incidencias</PageTitle>
                <div className="my-4 grid gap-3 sm:grid-cols-2">
                    <label>Filtrar tareas por turno<select value={filter.turno} onChange={(event) => set('turno', event.target.value)}><option value="">Todos los turnos</option>{['Mañana', 'Tarde', 'Noche'].map((turno) => <option key={turno}>{turno}</option>)}</select></label>
                    <label>Filtrar tareas por estado<select value={filter.tareaEstado} onChange={(event) => set('tareaEstado', event.target.value)}><option value="">Todos los estados</option>{['Pendiente', 'En curso', 'Completada', 'Cancelada'].map((estado) => <option key={estado}>{estado}</option>)}</select></label>
                </div>
                <h2 className="text-xl font-semibold text-emerald-950">Tareas</h2>
                <DataTable headings={['Residente', 'Descripción', 'Fecha', 'Turno', 'Prioridad', 'Estado / asignación']} rows={tasks} />
                <h2 className="mt-5 text-xl font-semibold text-emerald-950">Incidencias</h2>
                <div className="my-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <label>Residente<select value={filter.residente} onChange={(event) => set('residente', event.target.value)}><option value="">Todos</option>{(data.residentes_activos ?? []).map((resident) => <option key={resident.id_residente} value={resident.id_residente}>{resident.nombre} {resident.apellidos}</option>)}</select></label>
                    <label>Desde<input type="date" value={filter.desde} onChange={(event) => set('desde', event.target.value)} /></label>
                    <label>Hasta<input type="date" value={filter.hasta} onChange={(event) => set('hasta', event.target.value)} /></label>
                    <label>Estado<select value={filter.incidenciaEstado} onChange={(event) => set('incidenciaEstado', event.target.value)}><option value="">Todos</option>{['Pendiente', 'En seguimiento', 'Resuelta'].map((estado) => <option key={estado}>{estado}</option>)}</select></label>
                    <label>Gravedad<select value={filter.gravedad} onChange={(event) => set('gravedad', event.target.value)}><option value="">Todas</option>{['Baja', 'Media', 'Alta'].map((gravedad) => <option key={gravedad}>{gravedad}</option>)}</select></label>
                </div>
                <DataTable headings={['Residente', 'Fecha', 'Tipo', 'Descripción', 'Gravedad', 'Seguimiento / actuaciones']} rows={incidents} />
            </Panel>
            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                {permissions.includes('tareas.gestionar') && (
                    <Panel>
                        <h2 className="text-xl font-semibold text-emerald-950">Nueva tarea</h2>
                        <form className="grid gap-4" onSubmit={(event) => submit(event, 'guardar_tarea')}>
                            <label>Plan de cuidados<span className="required-indicator" aria-hidden="true">*</span><select name="id_plan" required defaultValue=""><option value="" disabled>Seleccionar plan</option>{(data.planes ?? []).map((plan) => <option key={plan.id_plan} value={plan.id_plan}>#{plan.id_plan} · {plan.residente_nombre} {plan.residente_apellidos} · {plan.fecha_creacion}</option>)}</select></label>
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
                            <label>Residente<span className="required-indicator" aria-hidden="true">*</span><select name="id_residente" required defaultValue=""><option value="" disabled>Seleccionar residente</option>{(data.residentes_activos ?? []).map((resident) => <option key={resident.id_residente} value={resident.id_residente}>{resident.nombre} {resident.apellidos}</option>)}</select></label>
                            <label>Tipo<input name="tipo" /></label>
                            <label>Descripción<span className="required-indicator" aria-hidden="true">*</span><textarea name="descripcion" required /></label>
                            <label>Gravedad<select name="gravedad"><option>Baja</option><option>Media</option><option>Alta</option></select></label>
                            <SubmitButton type="submit">Crear incidencia</SubmitButton>
                        </form>
                    </Panel>
                )}
                {permissions.includes('tareas.gestionar') && (
                    <Panel>
                        <h2 className="text-xl font-semibold text-emerald-950">Nuevo plan de cuidados</h2>
                        <form className="grid gap-4" onSubmit={(event) => submit(event, 'guardar_plan')}>
                            <label>Residente<span className="required-indicator" aria-hidden="true">*</span><select name="id_residente" required defaultValue=""><option value="" disabled>Seleccionar residente</option>{(data.residentes_activos ?? []).map((resident) => <option key={resident.id_residente} value={resident.id_residente}>{resident.nombre} {resident.apellidos}</option>)}</select></label>
                            <label>Fecha de creación<input type="date" name="fecha_creacion" /></label>
                            <label>Fecha de revisión<input type="date" name="fecha_revision" /></label>
                            <label>Objetivos<textarea name="objetivos" /></label>
                            <label>Observaciones<textarea name="observaciones" /></label>
                            <SubmitButton type="submit">Crear plan</SubmitButton>
                        </form>
                    </Panel>
                )}
                {permissions.includes('tareas.gestionar') && (
                    <Panel>
                        <h2 className="text-xl font-semibold text-emerald-950">Alta de empleado</h2>
                        <form className="grid gap-4" onSubmit={(event) => submit(event, 'guardar_empleado')}>
                            <label>Nombre<span className="required-indicator" aria-hidden="true">*</span><input name="nombre" required /></label>
                            <label>Apellidos<span className="required-indicator" aria-hidden="true">*</span><input name="apellidos" required /></label>
                            <label>Puesto<input name="puesto" /></label>
                            <label>DNI<input name="dni" /></label>
                            <label>Teléfono<input name="telefono" /></label>
                            <label>Email<input type="email" name="email" /></label>
                            <SubmitButton type="submit">Crear empleado</SubmitButton>
                        </form>
                    </Panel>
                )}
            </div>
            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <Panel>
                    <h2 className="text-xl font-semibold text-emerald-950">Planes de cuidados activos</h2>
                    <DataTable headings={['Plan', 'Residente', 'Creación', 'Revisión']} rows={planRows} />
                </Panel>
                <Panel>
                    <h2 className="text-xl font-semibold text-emerald-950">Empleados activos</h2>
                    <DataTable headings={['Empleado', 'Puesto']} rows={employeeRows} />
                </Panel>
            </div>
        </PageFrame>
    );
}
