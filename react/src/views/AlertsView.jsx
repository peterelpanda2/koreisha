import { DataTable, PageFrame, PageTitle, Panel, SubmitButton } from '../components/ui.jsx';

export default function AlertsView({ data, submit }) {
    const rows = (data.alertas ?? []).map((alert) => (
        <tr key={alert.id_alerta}>
            <td>{alert.fecha}</td><td>{(alert.residente_nombre ?? '')} {(alert.residente_apellidos ?? '')}</td><td>{alert.tipo}</td><td>{alert.mensaje}</td><td>{alert.prioridad}</td><td>{alert.estado}</td>
            <td>{alert.estado !== 'Resuelta' && (
                <form onSubmit={(event) => submit(event, 'marcar_alerta')}>
                    <input type="hidden" name="id_alerta" value={alert.id_alerta} />
                    <input type="hidden" name="estado" value={alert.estado === 'Pendiente' ? 'Leida' : 'Resuelta'} />
                    <SubmitButton type="submit">{alert.estado === 'Pendiente' ? 'Marcar leída' : 'Resolver'}</SubmitButton>
                </form>
            )}</td>
        </tr>
    ));
    return <PageFrame><Panel><PageTitle>Alertas</PageTitle><DataTable headings={['Fecha', 'Residente', 'Tipo', 'Mensaje', 'Prioridad', 'Estado', 'Acción']} rows={rows} /></Panel></PageFrame>;
}
