import { DataTable, PageFrame, PageTitle, Panel, SubmitButton } from '../components/ui.jsx';

export default function SystemView({ data, submit }) {
    const rows = (data.copias ?? []).map((backup) => (
        <tr key={backup.id_copia}>
            <td>{backup.nombre_usuario}</td><td>{backup.fecha_creacion}</td><td>{backup.ubicacion ?? ''}</td><td>{backup.estado ?? ''}</td>
        </tr>
    ));
    return (
        <PageFrame>
            <Panel>
                <PageTitle>Copias de seguridad</PageTitle>
                <DataTable headings={['Usuario', 'Fecha', 'Ubicación', 'Estado']} rows={rows} />
            </Panel>
            <Panel>
                <h2 className="text-xl font-semibold text-emerald-950">Crear copia de seguridad</h2>
                <p>Se guardará un archivo SQL completo en <code>assets/backups/</code>, con checksum SHA-256 y retención de 30 días. Si se configura <code>KOREISHA_BACKUP_KEY</code>, el archivo se cifrará con AES-256-CBC.</p>
                <form className="grid gap-4" onSubmit={(event) => submit(event, 'crear_copia')}>
                    <label>Observaciones (opcional)<textarea name="observaciones" /></label>
                    <SubmitButton type="submit">Crear copia ahora</SubmitButton>
                </form>
            </Panel>
        </PageFrame>
    );
}
