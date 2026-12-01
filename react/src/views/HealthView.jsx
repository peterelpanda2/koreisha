import { useState } from 'react';
import { DataTable, PageFrame, PageTitle, Panel, SubmitButton } from '../components/ui.jsx';

export default function HealthView({ data, permissions, submit }) {
    const [selectedResident, setSelectedResident] = useState('');
    const selectedHistory = (data.datos_sanitarios ?? []).find((item) => String(item.id_residente) === selectedResident);
    const rows = (data.datos_sanitarios ?? []).map((item) => (
        <tr key={item.id_residente}>
            <td>{item.nombre} {item.apellidos}</td><td>{item.grupo_sanguineo ?? ''}</td><td>{item.enfermedades ?? ''}</td><td>{item.alergias ?? ''}</td><td>{item.fecha_actualizacion ?? ''}</td>
        </tr>
    ));
    return (
        <PageFrame>
            <Panel>
                <PageTitle>Información sanitaria</PageTitle>
                <DataTable headings={['Residente', 'Grupo', 'Enfermedades', 'Alergias', 'Actualización']} rows={rows} />
            </Panel>
            {permissions.includes('sanitario.gestionar') && (
                <Panel>
                    <h2 className="text-xl font-semibold text-emerald-950">Actualizar datos sanitarios</h2>
                    <form key={selectedResident || 'none'} className="grid gap-4" onSubmit={(event) => submit(event, 'guardar_dato_sanitario')}>
                        <p className="required-note">Los campos marcados con <span className="required-indicator" aria-hidden="true">*</span> son obligatorios.</p>
                        <label>Residente<span className="required-indicator" aria-hidden="true">*</span><select name="id_residente" value={selectedResident} onChange={(event) => setSelectedResident(event.target.value)} required><option value="" disabled>Seleccionar residente</option>{(data.datos_sanitarios ?? []).filter((resident) => resident.estado === 'Activo').map((resident) => <option key={resident.id_residente} value={resident.id_residente}>{resident.nombre} {resident.apellidos}</option>)}</select></label>
                        <label>Grupo sanguíneo<input name="grupo_sanguineo" defaultValue={selectedHistory?.grupo_sanguineo ?? ''} /></label>
                        <label>Antecedentes<textarea name="antecedentes" defaultValue={selectedHistory?.antecedentes ?? ''} /></label>
                        <label>Enfermedades<textarea name="enfermedades" defaultValue={selectedHistory?.enfermedades ?? ''} /></label>
                        <label>Alergias<textarea name="alergias" defaultValue={selectedHistory?.alergias ?? ''} /></label>
                        <label>Observaciones<textarea name="observaciones" defaultValue={selectedHistory?.observaciones ?? ''} /></label>
                        <SubmitButton type="submit">Guardar datos</SubmitButton>
                    </form>
                </Panel>
            )}
            <Panel>
                <h2 className="text-xl font-semibold text-emerald-950">Prescripciones y administración de medicación</h2>
                <div className="table-wrap mt-3 w-full min-w-0 overflow-x-auto">
                    <table>
                        <thead><tr><th>Residente</th><th>Medicamento</th><th>Dosis y frecuencia</th><th>Vigencia</th><th>Administraciones registradas</th>{permissions.includes('sanitario.gestionar') && <th>Registrar</th>}</tr></thead>
                        <tbody>
                            {(data.medicaciones ?? []).map((medicine) => (
                                <tr key={medicine.id_medicacion}>
                                    <td>{medicine.residente_nombre} {medicine.residente_apellidos}</td>
                                    <td>{medicine.nombre}<div>{medicine.observaciones}</div></td>
                                    <td>{medicine.dosis ?? ''}<div>{medicine.frecuencia ?? ''}</div></td>
                                    <td>{medicine.fecha_inicio ?? ''} – {medicine.fecha_fin ?? 'Sin fecha de fin'}</td>
                                    <td>{medicine.administraciones?.length
                                        ? medicine.administraciones.map((entry) => <div key={entry.id_administracion}>{entry.fecha_hora} · {entry.estado}{entry.observaciones ? ` · ${entry.observaciones}` : ''}</div>)
                                        : 'Sin registros'}</td>
                                    {permissions.includes('sanitario.gestionar') && (
                                        <td><form className="grid min-w-56 gap-2" onSubmit={(event) => submit(event, 'registrar_administracion')}>
                                            <input type="hidden" name="id_medicacion" value={medicine.id_medicacion} />
                                            <label>Fecha y hora<input type="datetime-local" name="fecha_hora" /></label>
                                            <label>Resultado<select name="estado"><option>Administrada</option><option>Omitida</option><option>Rechazada</option></select></label>
                                            <label>Observaciones<input name="observaciones" /></label>
                                            <SubmitButton type="submit">Guardar registro</SubmitButton>
                                        </form></td>
                                    )}
                                </tr>
                            ))}
                            {!(data.medicaciones ?? []).length && <tr><td colSpan={permissions.includes('sanitario.gestionar') ? 6 : 5}>No hay medicación prescrita.</td></tr>}
                        </tbody>
                    </table>
                </div>
            </Panel>
            {permissions.includes('sanitario.gestionar') && (
                <Panel>
                    <h2 className="text-xl font-semibold text-emerald-950">Nueva prescripción</h2>
                    <form className="grid gap-4 sm:grid-cols-2" onSubmit={(event) => submit(event, 'guardar_medicacion')}>
                        <label>Residente<span className="required-indicator" aria-hidden="true">*</span><select name="id_residente" required defaultValue=""><option value="" disabled>Seleccionar residente</option>
                            {(data.datos_sanitarios ?? []).filter((resident) => resident.estado === 'Activo').map((resident) => <option key={resident.id_residente} value={resident.id_residente}>{resident.nombre} {resident.apellidos}</option>)}
                        </select></label>
                        <label>Medicamento<span className="required-indicator" aria-hidden="true">*</span><input name="nombre" required /></label>
                        <label>Dosis<input name="dosis" /></label>
                        <label>Frecuencia<input name="frecuencia" /></label>
                        <label>Fecha de inicio<input type="date" name="fecha_inicio" /></label>
                        <label>Fecha de fin<input type="date" name="fecha_fin" /></label>
                        <label className="sm:col-span-2">Observaciones<textarea name="observaciones" /></label>
                        <SubmitButton type="submit">Guardar prescripción</SubmitButton>
                    </form>
                </Panel>
            )}
        </PageFrame>
    );
}
