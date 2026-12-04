# Koreisha

Aplicacion de gestion residencial con PHP, MySQL, React y Tailwind CSS.

## Requisitos

- PHP 8 o posterior, con PDO MySQL
- MySQL 8 o MariaDB compatible
- Node.js compatible con Vite 8

## Preparacion local

1. Crea la base de datos importando `config/schema.sql`.
   El esquema incluye seis cuentas ficticias para pruebas. No lo importes en producción. El archivo local `credenciales_pruebas.txt` contiene sus contraseñas, está excluido de Git y Apache bloquea su acceso web mediante `.htaccess`.
2. Configura la conexion de MySQL con variables de entorno. En PowerShell, por ejemplo:

   ```powershell
   $env:KOREISHA_DB_HOST = "localhost"
   $env:KOREISHA_DB_NAME = "gestion_residencia"
   $env:KOREISHA_DB_USER = "koreisha_app"
   $env:KOREISHA_DB_PASSWORD = "una-clave-segura"
   ```

   El usuario y la contrasena son obligatorios; no se usa `root` ni se incluyen credenciales en el codigo.
3. Prepara los permisos y la primera cuenta administradora desde una terminal. Define credenciales propias; el script no incluye una contraseña predeterminada:

   ```sh
   # PowerShell
   $env:KOREISHA_ADMIN_USERNAME = "admin"
   $env:KOREISHA_ADMIN_EMAIL = "admin@example.org"
   $env:KOREISHA_ADMIN_PASSWORD = "una-frase-secreta-de-16-o-mas-caracteres"
   php config/seed_initial_data.php
   ```

   El script se puede volver a ejecutar sin cambiar la contraseña de una cuenta existente. En instalaciones existentes, vuelve a ejecutarlo despues de aplicar las migraciones para sincronizar los roles y permisos.
4. Aplica en orden las migraciones de `config/migrations/` (`001` y `002`) a las instalaciones existentes.
5. Instala y compila los recursos del cliente:

   ```sh
   npm install
   npm run react:build
   ```

6. Sirve el proyecto desde Apache/PHP y abre `index.php`.

Las cuentas incluidas en el esquema son únicamente para testing y no deben usarse en producción. Los scripts `config/add_profile_photos.sql`, `config/add_report_file.sql` y `config/add_task_fields.sql` se pueden ejecutar también en instalaciones donde esas columnas ya existan.

## Copias de seguridad

Las copias requieren una clave `KOREISHA_BACKUP_KEY` de al menos 32 caracteres y se cifran con AES-256-GCM antes de guardarse. Por defecto se almacenan en una carpeta del directorio temporal del sistema, fuera del sitio web. Para usar otro volumen o almacenamiento montado, configura `KOREISHA_BACKUP_DIR` con una ruta escribible que también esté fuera del directorio web. Conserva una copia segura de la clave: sin ella no se pueden restaurar los archivos.

Para activar la sincronización de alertas vencidas y una copia completa diaria, programa `php config/run_scheduled_tasks.php` una vez al día con el Programador de tareas de Windows o cron. La restauración desde la pantalla de sistema reemplaza el contenido actual de la base de datos por el de la copia elegida. El proceso genera copias completas; las incrementales basadas en binlogs requieren habilitar y conservar los binary logs de MySQL en el servidor.

## Staging privado en GitHub Codespaces

El repositorio incluye un entorno Codespaces con PHP, MySQL y los permisos inicializados automáticamente. En GitHub, abre **Code > Codespaces > Create codespace on main**. Cuando termine la preparación, el puerto `8081` se abrirá como privado; solo tú podrás acceder al sitio. Inicia sesión con cualquiera de las cuentas listadas abajo y consulta sus contraseñas en el archivo local `credenciales_pruebas.txt`. Ese archivo no se sube a GitHub ni se copia al Codespace; comparte las claves con los testers autorizados por un canal seguro.

La base de datos vive dentro del Codespace y se elimina al borrar ese Codespace. Para que otras personas prueben la app, deben tener acceso al repositorio y crear su propio Codespace; no cambies la visibilidad del puerto a pública.

## Pruebas automatizadas

La suite Playwright cubre los casos PT-01 a PT-10. Ejecútala únicamente contra una base de datos de pruebas aislada con `config/schema.sql`, las migraciones aplicadas y los permisos inicializados con `config/seed_initial_data.php`. El esquema crea estas seis cuentas ficticias:

| Usuario | Rol |
| --- | --- |
| `admin_pruebas` | Administrador |
| `sanitario_pruebas` | Personal sanitario |
| `empleado_pruebas` | Empleado |
| `supervisor_pruebas` | Supervisor |
| `sanitario_pruebas_2` | Personal sanitario |
| `empleado_pruebas_2` | Empleado |

El esquema asigna los roles; `config/seed_initial_data.php` prepara sus permisos y `tests/runtime/seed-role-users.php` sincroniza las contraseñas. Desde la raíz del proyecto, configura primero `KOREISHA_DB_*` para la base aislada y carga las variables de las seis cuentas:

```powershell
Get-Content .\credenciales_pruebas.txt | ForEach-Object {
    if ($_ -match '^\$env:(\w+) = "([^"]+)"$') {
        Set-Item -Path "Env:$($Matches[1])" -Value $Matches[2]
    }
}
$env:KOREISHA_ADMIN_USERNAME = "admin_pruebas"
$env:KOREISHA_ADMIN_EMAIL = "admin.pruebas@example.test"
php config/seed_initial_data.php
php tests/runtime/seed-role-users.php
```

El archivo `credenciales_pruebas.txt` está en la raíz de esta aplicación, excluido de Git y protegido contra acceso web por `.htaccess`. Las variables de PowerShell no se comparten entre terminales; carga también las contraseñas en la terminal que ejecuta Playwright. No apuntes las pruebas a producción: PT-02 carga datos de rendimiento y PT-09 restaura una copia. `tests/runtime/seed-500-residents.php` prepara los datos de rendimiento.

Instala el navegador y las dependencias con:

```powershell
npm.cmd install
npx.cmd playwright install chromium
```

Inicia la aplicación en una terminal, configurando `KOREISHA_DB_HOST`, `KOREISHA_DB_NAME`, `KOREISHA_DB_USER`, `KOREISHA_DB_PASSWORD`, `KOREISHA_BACKUP_KEY` y `KOREISHA_BACKUP_DIR` para la base aislada y un directorio de copias fuera del sitio web:

```powershell
php -S 127.0.0.1:8081 -t . tests/runtime/router.php
```

En otra terminal, carga las seis variables de contraseña como se indicó arriba, define `KOREISHA_TEST_BASE_URL` y el mismo `KOREISHA_BACKUP_DIR`, y ejecuta:

```powershell
npm.cmd test
```

Las capturas de la prueba responsive quedan en `tests/evidence/`.
