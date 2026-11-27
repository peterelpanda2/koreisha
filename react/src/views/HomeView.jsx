import { dashboardCards } from '../config/navigation.js';
import { PageFrame, PageTitle, Panel } from '../components/ui.jsx';

export default function HomeView({ permissions, navigate, data }) {
    const cards = dashboardCards.filter(([permission]) => permissions.includes(permission));
    return (
        <PageFrame>
            <Panel>
                <PageTitle>Panel principal</PageTitle>
                <p className="leading-relaxed text-slate-600">Bienvenido a la aplicación de gestión de la residencia.</p>
                {permissions.includes('tareas.gestionar') && (
                    <div className="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-amber-950" role="status">
                        <p className="font-semibold">Tareas pendientes: {data.alertas_pendientes ?? 0} alertas sin leer</p>
                        <p>{data.tareas_con_alerta ?? 0} tareas todavía requieren atención.</p>
                        <button className="button mt-2" type="button" onClick={() => navigate('alertas')}>Revisar alertas</button>
                    </div>
                )}
            </Panel>
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {cards.map(([permission, title, description, action, label]) => (
                    <section className="card rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6" key={permission}>
                        <h2 className="text-lg font-semibold text-emerald-950">{title}</h2>
                        <p className="leading-relaxed text-slate-600">{description}</p>
                        <button className="button inline-flex min-h-11 items-center justify-center rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white no-underline transition-colors hover:bg-emerald-900" type="button" onClick={() => navigate(action)}>{label}</button>
                    </section>
                ))}
                {!cards.length && <p className="muted text-slate-600">Tu cuenta no tiene permisos asignados a ninguna sección.</p>}
            </div>
        </PageFrame>
    );
}
