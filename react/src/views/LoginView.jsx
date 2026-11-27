import { Notice, PageFrame, PageTitle, Panel, SubmitButton } from '../components/ui.jsx';

export default function LoginView({ onLogin, notice }) {
    return (
        <PageFrame>
            <div className="login mx-auto my-10 min-h-0 w-[calc(100%-2rem)] max-w-md">
                <Panel className="p-5 sm:p-8">
                    <PageTitle>Iniciar sesión</PageTitle>
                    <Notice notice={notice} />
                    <form className="grid gap-4" onSubmit={onLogin}>
                        <p className="required-note">Los campos marcados con <span className="required-indicator" aria-hidden="true">*</span> son obligatorios.</p>
                        <label>Usuario<span className="required-indicator" aria-hidden="true">*</span><input name="nombre_usuario" autoComplete="username" required autoFocus /></label>
                        <label>Contraseña<span className="required-indicator" aria-hidden="true">*</span><input type="password" name="password" autoComplete="current-password" required /></label>
                        <SubmitButton type="submit">Entrar</SubmitButton>
                    </form>
                </Panel>
            </div>
        </PageFrame>
    );
}
