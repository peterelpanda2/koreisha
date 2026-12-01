import { DataTable, PageFrame, PageTitle, Panel, SubmitButton } from '../components/ui.jsx';

export default function SystemView({ data, submit, mutate }) {
    const rows = (data.copias ?? []).map((backup) => (
        <tr key={backup.id_copia}>
            <td>{backup.nombre_usuario}</td><td>{backup.fecha_creacion}</td><td>{backup.ubicacion ?? ''}</td><td>{backup.estado ?? ''}</td>
            <td><SubmitButton danger type="button" onClick={() => mutate('restaurar_copia', { id_copia: backup.id_copia }, `La restauración reemplazará los datos actuales con el estado del ${backup.fecha_creacion}. Esta operación no se puede deshacer. ¿Continuar?`)}>Restaurar</SubmitButton></td>
        </tr>
    ));
    return (
        <PageFrame>
            <Panel>
                <PageTitle>Copias de seguridad</PageTitle>
                <DataTable headings={['Usuario', 'Fecha', 'Archivo cifrado', 'Estado', 'Acciones']} rows={rows} />
            </Panel>
            <Panel>
                <h2 className="text-xl font-semibold text-emerald-950">Crear copia de seguridad</h2>
                <p>Se guardará un archivo SQL cifrado con AES-256-GCM fuera del directorio web, con checksum SHA-256 y retención de 30 días. Configura <code>KOREISHA_BACKUP_KEY</code> y, opcionalmente, <code>KOREISHA_BACKUP_DIR</code> para seleccionar un almacenamiento externo.</p>
                <form className="grid gap-4" onSubmit={(event) => submit(event, 'crear_copia')}>
                    <label>Observaciones (opcional)<textarea name="observaciones" /></label>
                    <SubmitButton type="submit">Crear copia ahora</SubmitButton>
                </form>
            </Panel>
        </PageFrame>
    );
}
