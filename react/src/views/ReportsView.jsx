import { useState } from 'react';
import { DataTable, PageFrame, PageTitle, Panel, SubmitButton } from '../components/ui.jsx';

export default function ReportsView({ data, submit }) {
    const [reportType, setReportType] = useState('Informe general');
    const reports = (data.informes ?? []).map((report) => (
        <tr key={report.id_informe}>
            <td>{report.tipo ?? ''}</td><td>{report.nombre_usuario}</td><td>{report.fecha_generacion}</td><td>{report.formato}</td><td>{report.descripcion ?? ''}</td>
            <td>{report.archivo
                ? <a className="button" href={`index.php?action=descargar_informe&id=${report.id_informe}`}>Descargar {report.formato}</a>
                : <span className="muted">Sin archivo</span>}</td>
        </tr>
    ));
    return (
        <PageFrame>
            <Panel>
                <PageTitle>Informes</PageTitle>
                <DataTable headings={['Tipo', 'Usuario', 'Fecha', 'Formato', 'Descripción', 'Archivo']} rows={reports} />
            </Panel>
            <Panel>
                <h2 className="text-xl font-semibold text-emerald-950">Generar informe</h2>
                <p className="muted leading-relaxed text-slate-600">Elige un informe general, por turno o de medicación. Puedes limitarlo por residente y fechas.</p>
                <form className="grid gap-4" onSubmit={async (event) => {
                    const result = await submit(event, 'generar_informe');
                    if (result?.descarga) {
                        window.location.href = result.descarga;
                    }
                }}>
                    <label>Tipo de informe<span className="required-indicator" aria-hidden="true">*</span><select name="tipo" value={reportType} onChange={(event) => setReportType(event.target.value)} required><option>Informe general</option><option>Informe por turno</option><option>Informe de medicación</option></select></label>
                    <label>Formato<span className="required-indicator" aria-hidden="true">*</span><select name="formato" required><option>PDF</option><option>CSV</option><option>HTML</option></select></label>
                    <label>Turno {reportType === 'Informe por turno' && <span className="required-indicator" aria-hidden="true">*</span>}<select name="turno" required={reportType === 'Informe por turno'}><option value="">Selecciona un turno</option><option>Mañana</option><option>Tarde</option><option>Noche</option></select></label>
                    <label>ID de residente (opcional)<input type="number" name="id_residente" min="1" /></label>
                    <label>Desde<input type="date" name="desde" /></label>
                    <label>Hasta<input type="date" name="hasta" /></label>
                    <label>Descripción<textarea name="descripcion" /></label>
                    <SubmitButton type="submit">Generar y descargar</SubmitButton>
                </form>
            </Panel>
        </PageFrame>
    );
}
