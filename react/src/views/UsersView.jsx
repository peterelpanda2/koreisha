import { PageFrame, PageTitle, Panel, SubmitButton } from '../components/ui.jsx';

export default function UsersView({ data, user, submit, deactivate }) {
    const users = data.usuarios ?? [];
    return (
        <PageFrame>
            <Panel>
                <PageTitle>Usuarios</PageTitle>
                <div className="table-wrap w-full min-w-0 overflow-x-auto">
                    <table className="users-table">
                        <thead><tr><th>Foto</th><th>Usuario</th><th>Email</th><th>Estado</th><th>Roles</th><th>Último acceso</th><th>Editar cuenta</th><th>Desactivar cuenta</th></tr></thead>
                        <tbody>
                            {users.map((item) => (
                                <tr key={item.id_usuario}>
                                    <td className="table-actions">{item.foto_perfil ? <img className="profile-photo" src={`index.php?action=foto_usuario&id=${item.id_usuario}`} alt={`Foto de usuario: ${item.nombre_usuario}`} /> : <span className="profile-placeholder" aria-label="Sin foto de perfil">👤</span>}</td>
                                    <td>{item.nombre_usuario}</td><td>{item.email}</td><td>{item.estado}</td><td>{item.roles ?? ''}</td><td>{item.ultimo_acceso ?? ''}</td>
                                    <td className="table-actions">
                                        <form className="grid gap-3" onSubmit={(event) => submit(event, 'guardar_usuario')}>
                                            <input type="hidden" name="id_usuario" value={item.id_usuario} />
                                            <input type="hidden" name="id_roles_present" value="1" />
                                            <label>Nombre de usuario<input name="nombre_usuario" defaultValue={item.nombre_usuario} required /></label>
                                            <label>Email<input type="email" name="email" defaultValue={item.email} required /></label>
                                            <label>Empleado asociado<select name="id_empleado" defaultValue={item.id_empleado ?? ''}><option value="">Sin empleado asociado</option>{item.id_empleado && !(data.empleados ?? []).some((employee) => Number(employee.id_empleado) === Number(item.id_empleado)) && <option value={item.id_empleado}>Empleado asociado inactivo (#{item.id_empleado})</option>}{(data.empleados ?? []).map((employee) => <option key={employee.id_empleado} value={employee.id_empleado}>{employee.nombre} {employee.apellidos}</option>)}</select></label>
                                            <label>Estado<select name="estado" defaultValue={item.estado}><option>Activo</option><option>Inactivo</option></select></label>
                                            <label>Nueva contraseña (opcional)<input type="password" name="password" minLength="8" autoComplete="new-password" /></label>
                                            <fieldset><legend>Roles</legend>{(data.roles ?? []).map((role) => <label key={role.id_rol}><input type="checkbox" name="id_roles[]" value={role.id_rol} defaultChecked={(item.id_roles ?? '').split(',').includes(String(role.id_rol))} /> {role.nombre}</label>)}</fieldset>
                                            <label>Cambiar foto (opcional)<input type="file" name="foto_perfil" accept="image/jpeg,image/png,image/webp" /></label>
                                            <SubmitButton type="submit">Guardar cambios</SubmitButton>
                                        </form>
                                    </td>
                                    <td className="table-actions">
                                        {item.estado === 'Activo' && Number(item.id_usuario) !== Number(user.id_usuario)
                                            ? <SubmitButton danger type="button" onClick={() => deactivate(item.id_usuario)}>Desactivar cuenta</SubmitButton>
                                            : <span className="muted">{Number(item.id_usuario) === Number(user.id_usuario) ? 'Sesión actual' : 'Cuenta inactiva'}</span>}
                                    </td>
                                </tr>
                            ))}
                            {!users.length && <tr><td colSpan="8">No hay usuarios.</td></tr>}
                        </tbody>
                    </table>
                </div>
            </Panel>
            <Panel>
                <h2 className="text-xl font-semibold text-emerald-950">Crear usuario</h2>
                <form className="grid gap-4" onSubmit={(event) => submit(event, 'guardar_usuario')}>
                    <label>Empleado asociado (opcional)<select name="id_empleado" defaultValue=""><option value="">Sin empleado asociado</option>{(data.empleados ?? []).map((employee) => <option key={employee.id_empleado} value={employee.id_empleado}>{employee.nombre} {employee.apellidos}</option>)}</select></label>
                    <label>Nombre de usuario<span className="required-indicator" aria-hidden="true">*</span><input name="nombre_usuario" required /></label>
                    <label>Email<span className="required-indicator" aria-hidden="true">*</span><input type="email" name="email" required /></label>
                    <label>Contraseña<span className="required-indicator" aria-hidden="true">*</span><input type="password" name="password" required /></label>
                    <label>Estado<select name="estado"><option>Activo</option><option>Inactivo</option></select></label>
                    <label>Foto de perfil (JPG, PNG o WebP; máximo 5 MB)<input type="file" name="foto_perfil" accept="image/jpeg,image/png,image/webp" /></label>
                    <fieldset><legend>Roles</legend>{(data.roles ?? []).map((role) => <label key={role.id_rol}><input type="checkbox" name="id_roles[]" value={role.id_rol} /> {role.nombre}</label>)}</fieldset>
                    <SubmitButton type="submit">Guardar usuario</SubmitButton>
                </form>
            </Panel>
        </PageFrame>
    );
}
