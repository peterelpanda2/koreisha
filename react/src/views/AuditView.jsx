import { DataTable, PageFrame, PageTitle, Panel } from '../components/ui.jsx';

export default function AuditView({ data }) {
    const rows = (data.registros ?? []).map((record) => (
        <tr key={record.id_auditoria}>
            <td>{record.fecha}</td><td>{record.nombre_usuario}</td><td>{record.accion}</td><td>{record.entidad_modificada ?? ''}</td><td>{record.id_elemento ?? ''}</td><td>{record.descripcion ?? ''}</td>
        </tr>
    ));
    return <PageFrame><Panel><PageTitle>Registro de modificaciones</PageTitle><DataTable headings={['Fecha', 'Usuario', 'Acción', 'Entidad', 'ID', 'Descripción']} rows={rows} /></Panel></PageFrame>;
}
