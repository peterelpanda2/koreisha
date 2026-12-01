import useKoreisha from './hooks/useKoreisha.js';
import { Header, Notice, PageFrame } from './components/ui.jsx';
import AlertsView from './views/AlertsView.jsx';
import AuditView from './views/AuditView.jsx';
import HealthView from './views/HealthView.jsx';
import HomeView from './views/HomeView.jsx';
import LoginView from './views/LoginView.jsx';
import ManagementView from './views/ManagementView.jsx';
import MessageView from './views/MessageView.jsx';
import ReportsView from './views/ReportsView.jsx';
import ResidentsView from './views/ResidentsView.jsx';
import SystemView from './views/SystemView.jsx';
import UsersView from './views/UsersView.jsx';

function App() {
    const app = useKoreisha();
    const {
        route,
        user,
        permissions,
        sessionResolved,
        data,
        notice,
        pageError,
        loading,
        filter,
        setFilter,
        managementFilter,
        setManagementFilter,
        navigate,
        submit,
        mutate,
        loadResident,
        login,
        logout
    } = app;

    let page;
    if (!sessionResolved) {
        page = <PageFrame><p role="status">Cargando…</p></PageFrame>;
    } else if (route === 'login' || !user) {
        page = <LoginView onLogin={login} notice={notice} />;
    } else if (route === 'inicio') {
        page = <HomeView permissions={permissions} navigate={navigate} data={data} />;
    } else if (route === 'residentes') {
        page = (
            <ResidentsView
                data={data}
                permissions={permissions}
                submit={submit}
                mutate={mutate}
                loadResident={loadResident}
                removeResident={(id) => mutate('eliminar_residente', { id_residente: id }, 'Se registrará la baja y se conservará el historial del residente. ¿Continuar?')}
                filter={filter}
                setFilter={setFilter}
            />
        );
    } else if (route === 'sanitario') {
        page = <HealthView data={data} permissions={permissions} submit={submit} />;
    } else if (route === 'gestion') {
        page = <ManagementView data={data} permissions={permissions} submit={submit} filter={managementFilter} setFilter={setManagementFilter} />;
    } else if (route === 'alertas') {
        page = <AlertsView data={data} submit={submit} />;
    } else if (route === 'usuarios') {
        page = (
            <UsersView
                data={data}
                user={user}
                submit={submit}
                deactivate={(id) => mutate('desactivar_usuario', { id_usuario: id }, 'La cuenta se desactivará y se conservarán sus informes y registros. ¿Continuar?')}
            />
        );
    } else if (route === 'informes') {
        page = <ReportsView data={data} submit={submit} />;
    } else if (route === 'auditoria') {
        page = <AuditView data={data} />;
    } else if (route === 'sistema') {
        page = <SystemView data={data} submit={submit} mutate={mutate} />;
    } else {
        page = <MessageView message="La página solicitada no existe." onHome={() => navigate('inicio')} />;
    }

    return (
        <>
            <Header user={user} permissions={permissions} route={route} navigate={navigate} logout={logout} />
            {notice && user && route !== 'login' && <div className="mx-auto mt-4 w-[calc(100%-1.25rem)] max-w-6xl sm:w-[calc(100%-2.5rem)]"><Notice notice={notice} /></div>}
            {pageError
                ? <MessageView message={pageError} onHome={() => navigate('inicio')} />
                : loading
                    ? <PageFrame><p role="status">Cargando…</p></PageFrame>
                    : page}
            <footer className="site-footer border-t border-slate-200 px-4 py-6 text-center text-sm text-slate-500">
                Koreisha &copy; {new Date().getFullYear()} · Gestión y cuidado residencial
            </footer>
        </>
    );
}

export default App;
