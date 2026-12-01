import { useEffect, useState } from 'react';
import { PageFrame, PageTitle, Panel, SubmitButton } from '../components/ui.jsx';

const residentFields = [
    ['nombre', 'Nombre', true],
    ['apellidos', 'Apellidos', true],
    ['dni', 'DNI'],
    ['fecha_nacimiento', 'Fecha de nacimiento', false, 'date'],
    ['direccion', 'Dirección'],
    ['telefono', 'Teléfono'],
    ['fecha_ingreso', 'Fecha de ingreso', true, 'date']
];

function fechaActualLocal() {
    const hoy = new Date();
    const mes = String(hoy.getMonth() + 1).padStart(2, '0');
    const dia = String(hoy.getDate()).padStart(2, '0');
    return `${hoy.getFullYear()}-${mes}-${dia}`;
}

function TrashIcon() {
    return (
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
            <path d="M3 6h18M8 6V4h8v2m2 0-.9 14H6.9L6 6m4 4v7m4-7v7" />
        </svg>
    );
}

export default function ResidentsView({
    data,
    permissions,
    submit,
    mutate,
    loadResident,
    removeResident,
    filter,
    setFilter
}) {
    const canManage = permissions.includes('residentes.gestionar');
    const residents = data.residentes ?? [];
    const rooms = data.habitaciones ?? [];
    const [selectedId, setSelectedId] = useState(null);
    const [detail, setDetail] = useState(null);
    const [detailError, setDetailError] = useState('');
    const [detailLoading, setDetailLoading] = useState(false);
    const [fechaBaja, setFechaBaja] = useState(fechaActualLocal);

    useEffect(() => {
        if (!selectedId) {
            setDetail(null);
            return undefined;
        }
        let current = true;
        setDetailLoading(true);
        setDetailError('');
        loadResident(selectedId).then((result) => {
            if (current) setDetail(result.residente);
        }).catch((error) => {
            if (current) setDetailError(error.message);
        }).finally(() => {
            if (current) setDetailLoading(false);
        });
        return () => { current = false; };
    }, [selectedId, loadResident]);

    async function refreshDetail(action, values, confirmMessage, method = 'POST') {
        const result = await mutate(action, values, confirmMessage, method);
        if (result && selectedId) {
            try {
                const refreshed = await loadResident(selectedId);
                setDetail(refreshed.residente);
            } catch (error) {
                setDetailError(error.message);
            }
        }
    }

    function savePreference(event, idPreferencia = null) {
        event.preventDefault();
        const values = Object.fromEntries(new FormData(event.currentTarget).entries());
        const action = idPreferencia ? 'actualizar_preferencia' : 'guardar_preferencia';
        const method = idPreferencia ? 'PUT' : 'POST';
        refreshDetail(action, values, null, method);
    }

    return (
        <PageFrame>
            <Panel>
                <PageTitle>Residentes</PageTitle>
                <form className="filters mb-4 flex flex-wrap items-end gap-3" onSubmit={(event) => {
                    event.preventDefault();
                    setFilter({
                        buscar: event.currentTarget.buscar.value,
                        estado: event.currentTarget.estado.value,
                        habitacion: event.currentTarget.habitacion.value
                    });
                }}>
                    <label>Buscar<input type="search" name="buscar" defaultValue={filter.buscar} placeholder="Nombre, DNI o identificador" /></label>
                    <label>Estado<select name="estado" defaultValue={filter.estado}><option value="">Todos</option><option>Activo</option><option>Baja</option></select></label>
                    <label>Habitación<select name="habitacion" defaultValue={filter.habitacion}>
                        <option value="">Todas</option>
                        {rooms.map((room) => <option key={room.id_habitacion} value={room.id_habitacion}>{room.numero}</option>)}
                    </select></label>
                    <SubmitButton type="submit">Buscar</SubmitButton>
                    <button className="button" type="reset" onClick={() => setFilter({ buscar: '', estado: '', habitacion: '' })}>Limpiar</button>
                </form>
                <div className="table-wrap w-full min-w-0 overflow-x-auto">
                    <table>
                        <thead><tr><th>Foto</th><th>Nombre</th><th>DNI</th><th>Ingreso</th><th>Habitación</th><th>Estado</th><th>Ficha</th>{canManage && <><th>Editar</th><th>Eliminar</th></>}</tr></thead>
                        <tbody>
                            {residents.map((resident) => (
                                <tr key={resident.id_residente}>
                                    <td className="table-actions">
                                        {resident.foto_perfil
                                            ? <img className="profile-photo" src={`index.php?action=foto_residente&id=${resident.id_residente}`} alt={`Foto de ${resident.nombre} ${resident.apellidos}`} />
                                            : <span className="profile-placeholder" aria-label="Sin foto de perfil">👤</span>}
                                    </td>
                                    <td>{resident.nombre} {resident.apellidos}</td>
                                    <td>{resident.dni ?? ''}</td>
                                    <td>{resident.fecha_ingreso}</td>
                                    <td>{resident.habitacion ?? 'Sin asignar'}</td>
                                    <td>{resident.estado}</td>
                                    <td><button className="button" type="button" onClick={() => setSelectedId(selectedId === resident.id_residente ? null : resident.id_residente)}>{selectedId === resident.id_residente ? 'Cerrar ficha' : 'Ver ficha'}</button></td>
                                    {canManage && (
                                        <>
                                            <td><details><summary>Editar</summary>
                                                <form className="mt-3 grid min-w-64 gap-3" onSubmit={(event) => submit(event, 'guardar_residente')}>
                                                    <input type="hidden" name="id_residente" value={resident.id_residente} />
                                                    {residentFields.map(([key, label, required, type = 'text']) => (
                                                        <label key={key}>{label}{required && <span className="required-indicator" aria-hidden="true">*</span>}<input type={type} name={key} defaultValue={resident[key] ?? ''} required={required} /></label>
                                                    ))}
                                                    <label>Actualizar foto<input type="file" name="foto_perfil" accept="image/jpeg,image/png,image/webp" /></label>
                                                    <SubmitButton type="submit">Guardar cambios</SubmitButton>
                                                </form>
                                            </details></td>
                                            <td className="table-actions delete-action-cell"><button className="button danger delete-icon-button" type="button" aria-label="Registrar baja del residente" title="Registrar baja" onClick={() => removeResident(resident.id_residente)}><TrashIcon /></button></td>
                                        </>
                                    )}
                                </tr>
                            ))}
                            {!residents.length && <tr><td colSpan={canManage ? 9 : 7}>No hay residentes.</td></tr>}
                        </tbody>
                    </table>
                </div>
            </Panel>

            {selectedId && (
                <Panel>
                    <h2 className="text-xl font-semibold text-emerald-950">Ficha del residente</h2>
                    {detailLoading && <p role="status">Cargando ficha…</p>}
                    {detailError && <p className="mensaje-error" role="alert">{detailError}</p>}
                    {detail && (
                        <>
                            <p className="mt-2 font-semibold">{detail.nombre} {detail.apellidos} · Habitación: {detail.habitacion ?? 'Sin asignar'}</p>
                            <h3 className="mt-5 text-lg font-semibold">Historial de estancias</h3>
                            <div className="table-wrap w-full min-w-0 overflow-x-auto">
                                <table><thead><tr><th>Habitación</th><th>Entrada</th><th>Salida</th><th>Observaciones</th></tr></thead>
                                    <tbody>{detail.estancias?.length ? detail.estancias.map((stay) => (
                                        <tr key={stay.id_estancia}><td>{stay.habitacion}</td><td>{stay.fecha_entrada}</td><td>{stay.fecha_salida ?? 'Actual'}</td><td>{stay.observaciones ?? ''}</td></tr>
                                    )) : <tr><td colSpan="4">No hay estancias registradas.</td></tr>}</tbody>
                                </table>
                            </div>

                            {canManage && detail.estado === 'Activo' && (
                                <form className="mt-5 grid gap-3 sm:grid-cols-2" onSubmit={(event) => {
                                    event.preventDefault();
                                    refreshDetail('asignar_habitacion', {
                                        id_residente: selectedId,
                                        id_habitacion: event.currentTarget.id_habitacion.value,
                                        fecha_entrada: event.currentTarget.fecha_entrada.value,
                                        observaciones: event.currentTarget.observaciones.value
                                    });
                                }}>
                                    <h3 className="text-lg font-semibold sm:col-span-2">Asignar o cambiar habitación</h3>
                                    <label>Habitación<select name="id_habitacion" required defaultValue=""><option value="" disabled>Seleccionar</option>
                                        {rooms.filter((room) => room.estado !== 'Mantenimiento').map((room) => <option key={room.id_habitacion} value={room.id_habitacion}>{room.numero} · {room.ocupadas}/{room.capacidad} ocupadas</option>)}
                                    </select></label>
                                    <label>Fecha de entrada<input type="date" name="fecha_entrada" required /></label>
                                    <label className="sm:col-span-2">Observaciones<input name="observaciones" /></label>
                                    <SubmitButton type="submit">Guardar habitación</SubmitButton>
                                </form>
                            )}

                            <h3 className="mt-5 text-lg font-semibold">Preferencias</h3>
                            <div className="grid gap-3">
                                {detail.preferencias?.map((preference) => (
                                    <form className="grid gap-3 rounded-lg border border-slate-200 p-3 sm:grid-cols-4" key={preference.id_preferencia} onSubmit={(event) => savePreference(event, preference.id_preferencia)}>
                                        <input type="hidden" name="id_preferencia" value={preference.id_preferencia} />
                                        <input type="hidden" name="id_residente" value={selectedId} />
                                        <label>Categoría<input name="categoria" defaultValue={preference.categoria} required /></label>
                                        <label>Descripción<input name="descripcion" defaultValue={preference.descripcion} required /></label>
                                        <label>Observaciones<input name="observaciones" defaultValue={preference.observaciones ?? ''} /></label>
                                        {canManage && <div className="flex items-end gap-2"><SubmitButton type="submit">Guardar</SubmitButton><button className="button danger delete-icon-button" type="button" aria-label="Eliminar preferencia" title="Eliminar preferencia" onClick={() => refreshDetail('eliminar_preferencia', { id_preferencia: preference.id_preferencia, id_residente: selectedId }, '¿Eliminar esta preferencia?', 'DELETE')}><TrashIcon /></button></div>}
                                    </form>
                                ))}
                                {!detail.preferencias?.length && <p>No hay preferencias registradas.</p>}
                            </div>
                            {canManage && (
                                <form className="mt-4 grid gap-3 sm:grid-cols-4" onSubmit={(event) => savePreference(event)}>
                                    <input type="hidden" name="id_residente" value={selectedId} />
                                    <label>Categoría<input name="categoria" required /></label>
                                    <label>Descripción<input name="descripcion" required /></label>
                                    <label>Observaciones<input name="observaciones" /></label>
                                    <div className="flex items-end"><SubmitButton type="submit">Añadir preferencia</SubmitButton></div>
                                </form>
                            )}

                            <h3 className="mt-5 text-lg font-semibold">Contactos</h3>
                            <div className="grid gap-3">
                                {detail.contactos?.map((contact) => (
                                    <form className="grid gap-3 rounded-lg border border-slate-200 p-3 sm:grid-cols-4" key={contact.id_contacto} onSubmit={(event) => {
                                        event.preventDefault();
                                        refreshDetail('actualizar_contacto', Object.fromEntries(new FormData(event.currentTarget).entries()), null, 'PUT');
                                    }}>
                                        <input type="hidden" name="id_contacto" value={contact.id_contacto} />
                                        <input type="hidden" name="id_residente" value={selectedId} />
                                        <label>Nombre<input name="nombre" defaultValue={contact.nombre} required /></label>
                                        <label>Apellidos<input name="apellidos" defaultValue={contact.apellidos ?? ''} /></label>
                                        <label>Parentesco<input name="parentesco" defaultValue={contact.parentesco ?? ''} /></label>
                                        <label>Teléfono<input name="telefono" defaultValue={contact.telefono ?? ''} /></label>
                                        <label>Email<input type="email" name="email" defaultValue={contact.email ?? ''} /></label>
                                        <label className="flex items-center gap-2"><input type="checkbox" name="contacto_principal" defaultChecked={Boolean(Number(contact.contacto_principal))} />Contacto principal</label>
                                        {canManage && <div className="flex items-end gap-2"><SubmitButton type="submit">Guardar</SubmitButton><button className="button danger delete-icon-button" type="button" aria-label="Eliminar contacto" title="Eliminar contacto" onClick={() => refreshDetail('eliminar_contacto', { id_contacto: contact.id_contacto, id_residente: selectedId }, '¿Eliminar este contacto?', 'DELETE')}><TrashIcon /></button></div>}
                                    </form>
                                ))}
                                {!detail.contactos?.length && <p>No hay contactos registrados.</p>}
                            </div>
                            {canManage && (
                                <form className="mt-4 grid gap-3 sm:grid-cols-4" onSubmit={(event) => {
                                    event.preventDefault();
                                    refreshDetail('guardar_contacto', Object.fromEntries(new FormData(event.currentTarget).entries()));
                                }}>
                                    <input type="hidden" name="id_residente" value={selectedId} />
                                    <label>Nombre<input name="nombre" required /></label>
                                    <label>Apellidos<input name="apellidos" /></label>
                                    <label>Parentesco<input name="parentesco" /></label>
                                    <label>Teléfono<input name="telefono" /></label>
                                    <label>Email<input type="email" name="email" /></label>
                                    <label className="flex items-center gap-2"><input type="checkbox" name="contacto_principal" />Contacto principal</label>
                                    <div className="flex items-end"><SubmitButton type="submit">Añadir contacto</SubmitButton></div>
                                </form>
                            )}

                            <h3 className="mt-5 text-lg font-semibold">Datos administrativos</h3>
                            <dl className="grid gap-2 sm:grid-cols-2">
                                <div><dt className="font-semibold">Expediente</dt><dd>{detail.datos_administrativos?.numero_expediente ?? '—'}</dd></div>
                                <div><dt className="font-semibold">Fecha de alta</dt><dd>{detail.datos_administrativos?.fecha_alta ?? '—'}</dd></div>
                                <div><dt className="font-semibold">Tipo de ingreso</dt><dd>{detail.datos_administrativos?.tipo_ingreso ?? '—'}</dd></div>
                                <div><dt className="font-semibold">Entidad responsable</dt><dd>{detail.datos_administrativos?.entidad_responsable ?? '—'}</dd></div>
                            </dl>
                            {canManage && (
                                <form className="mt-4 grid gap-3 sm:grid-cols-2" onSubmit={(event) => {
                                    event.preventDefault();
                                    refreshDetail('guardar_datos_administrativos', Object.fromEntries(new FormData(event.currentTarget).entries()), null, 'PUT');
                                }}>
                                    <input type="hidden" name="id_residente" value={selectedId} />
                                    <label>Número de expediente<input name="numero_expediente" defaultValue={detail.datos_administrativos?.numero_expediente ?? ''} /></label>
                                    <label>Fecha de alta<input type="date" name="fecha_alta" defaultValue={detail.datos_administrativos?.fecha_alta ?? ''} /></label>
                                    <label>Tipo de ingreso<input name="tipo_ingreso" defaultValue={detail.datos_administrativos?.tipo_ingreso ?? ''} /></label>
                                    <label>Entidad responsable<input name="entidad_responsable" defaultValue={detail.datos_administrativos?.entidad_responsable ?? ''} /></label>
                                    <label className="sm:col-span-2">Observaciones<textarea name="observaciones" defaultValue={detail.datos_administrativos?.observaciones ?? ''} /></label>
                                    <SubmitButton type="submit">Guardar datos administrativos</SubmitButton>
                                </form>
                            )}

                            {canManage && detail.estado === 'Activo' && (
                                <div className="mt-5 flex flex-wrap items-end gap-3">
                                    <label>Fecha de baja<input type="date" value={fechaBaja} onChange={(event) => setFechaBaja(event.target.value)} required /></label>
                                    <button className="button danger" type="button" disabled={!fechaBaja} onClick={() => refreshDetail('registrar_baja', {
                                        id_residente: selectedId,
                                        fecha_baja: fechaBaja
                                    }, '¿Registrar la baja administrativa de este residente? La acción conservará sus datos e historial.', 'PATCH')}>Registrar baja</button>
                                </div>
                            )}
                        </>
                    )}
                </Panel>
            )}

            {canManage && (
                <Panel>
                    <h2 className="text-xl font-semibold text-emerald-950">Nuevo residente</h2>
                    <form className="grid gap-4 sm:grid-cols-2" onSubmit={(event) => submit(event, 'guardar_residente')}>
                        <p className="required-note sm:col-span-2">Los campos marcados con <span className="required-indicator" aria-hidden="true">*</span> son obligatorios.</p>
                        {residentFields.map(([key, label, required, type = 'text']) => (
                            <label key={key}>{label}{required && <span className="required-indicator" aria-hidden="true">*</span>}<input type={type} name={key} required={required} /></label>
                        ))}
                        <label>Estado<select name="estado"><option>Activo</option></select></label>
                        <label>Foto de perfil (JPG, PNG o WebP; máximo 5 MB)<input type="file" name="foto_perfil" accept="image/jpeg,image/png,image/webp" /></label>
                        <SubmitButton type="submit">Guardar residente</SubmitButton>
                    </form>
                </Panel>
            )}
        </PageFrame>
    );
}
