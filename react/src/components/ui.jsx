import { actionUrl } from '../api/client.js';
import { navigation } from '../config/navigation.js';

export function PageFrame({ children }) {
    return (
        <main className="mx-auto my-4 min-h-[65vh] w-[calc(100%-1.25rem)] max-w-6xl sm:my-6 sm:w-[calc(100%-2.5rem)]">
            {children}
        </main>
    );
}

export function Panel({ children, className = '' }) {
    return (
        <section className={`panel mb-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:mb-5 sm:p-6 ${className}`}>
            {children}
        </section>
    );
}

export function PageTitle({ children }) {
    return <h1 className="text-2xl font-bold tracking-tight text-emerald-950 sm:text-3xl">{children}</h1>;
}

export function SubmitButton({ children, danger = false, ...props }) {
    return (
        <button
            className={`inline-flex min-h-11 items-center justify-center rounded-lg px-4 py-2.5 font-semibold text-white transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 ${
                danger
                    ? 'danger bg-red-700 hover:bg-red-800 focus-visible:outline-red-700'
                    : 'bg-emerald-700 hover:bg-emerald-900 focus-visible:outline-emerald-700'
            }`}
            {...props}
        >
            {children}
        </button>
    );
}

export function DataTable({ headings, rows, emptyMessage = 'No hay registros.' }) {
    return (
        <div className="table-wrap w-full min-w-0 overflow-x-auto">
            <table className="w-full">
                <thead>
                    <tr>{headings.map((heading) => <th key={heading}>{heading}</th>)}</tr>
                </thead>
                <tbody>
                    {rows.length
                        ? rows
                        : <tr><td colSpan={headings.length}>{emptyMessage}</td></tr>}
                </tbody>
            </table>
        </div>
    );
}

export function Notice({ notice }) {
    if (!notice) {
        return null;
    }
    return (
        <p className={notice.error ? 'mensaje-error rounded-lg bg-red-50 p-3 text-red-800' : 'mensaje-ok rounded-lg bg-emerald-50 p-3 text-emerald-900'} role={notice.error ? 'alert' : 'status'}>
            {notice.text}
        </p>
    );
}

export function Header({ user, permissions, route, navigate, logout }) {
    return (
        <header className="site-header border-b border-slate-200 bg-white">
            <div className="header-inner mx-auto flex max-w-7xl flex-col items-start gap-3 px-4 py-3 lg:flex-row lg:items-center lg:justify-between lg:px-6">
                <a className="brand flex shrink-0 items-center gap-3 text-emerald-950 no-underline" href={actionUrl(user ? 'inicio' : 'login')} onClick={(event) => { event.preventDefault(); navigate(user ? 'inicio' : 'login'); }} aria-label="Koreisha, ir al inicio">
                    <img src="assets/images/koreisha.webp" alt="Logo de Koreisha" />
                    <span className="brand-name">Koreisha</span>
                </a>
                {user && (
                    <>
                        <nav className="navbar flex w-full flex-wrap items-center justify-start gap-1 lg:w-auto lg:justify-end" aria-label="Navegación principal">
                            {navigation.filter((item) => !item.permission || permissions.includes(item.permission)).map((item) => (
                                <a
                                    key={item.action}
                                    href={actionUrl(item.action)}
                                    aria-current={route === item.action ? 'page' : undefined}
                                    onClick={(event) => { event.preventDefault(); navigate(item.action); }}
                                >
                                    {item.label}
                                </a>
                            ))}
                            <a href={actionUrl('login')} onClick={(event) => { event.preventDefault(); logout(); }}>Cerrar sesión</a>
                        </nav>
                        <div className="header-account flex items-center gap-3 border-t border-slate-200 pt-2 lg:border-l lg:border-t-0 lg:pl-4 lg:pt-0" aria-label="Usuario conectado">
                            {user.foto_perfil
                                ? <img className="profile-photo" src={user.foto_perfil} alt="Foto de usuario" />
                                : <span className="profile-placeholder" aria-hidden="true">👤</span>}
                            <div className="header-account-info">
                                <span className="header-account-name">{user.nombre_usuario}</span>
                                <span className="header-account-role">{user.roles || 'Sin rol asignado'}</span>
                            </div>
                        </div>
                    </>
                )}
            </div>
        </header>
    );
}
