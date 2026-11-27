import { PageFrame, Panel } from '../components/ui.jsx';

export default function MessageView({ message, onHome }) {
    return (
        <PageFrame>
            <Panel>
                <p className="mensaje-error">{message}</p>
                <button className="button inline-flex min-h-11 items-center justify-center rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white no-underline transition-colors hover:bg-emerald-900" type="button" onClick={onHome}>Volver al inicio</button>
            </Panel>
        </PageFrame>
    );
}
