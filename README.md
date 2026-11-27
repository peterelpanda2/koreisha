# Koreisha

Aplicacion de gestion residencial con PHP, MySQL, React y Tailwind CSS.

## Requisitos

- PHP 8 o posterior, con PDO MySQL
- MySQL 8 o MariaDB compatible
- Node.js compatible con Vite 8

## Preparacion local

1. Crea la base de datos importando `config/schema.sql`. Este archivo contiene solo la estructura; no incluye cuentas ni datos personales de demostracion.
2. Configura la conexion de MySQL en `config/database.php`.
3. Aplica las migraciones necesarias de `config/migrations/`.
4. Instala y compila los recursos del cliente:

   ```sh
   npm install
   npm run react:build
   ```

5. Sirve el proyecto desde Apache/PHP y abre `index.php`.

No se proporcionan cuentas de acceso predeterminadas. Crea las cuentas y asigna sus roles conforme al proceso de administracion de tu instalacion.
