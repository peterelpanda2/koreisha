# Koreisha

Aplicacion de gestion residencial desarrollada con PHP, MySQL, React y Tailwind CSS.

## Demo publica

**Enlace:** pendiente de completar la configuracion inicial de Vercel y la base de datos. Se añadira aqui cuando el primer despliegue este disponible.

## Despliegue en Vercel

El repositorio incluye un `Dockerfile` para ejecutar PHP y compilar el frontend React en el runtime de contenedores de Vercel. Ese runtime esta en beta; comprueba sus limites y disponibilidad para el plan de Vercel elegido antes de publicar.

1. Crea una instancia **Free** MySQL-compatible en [TiDB Cloud Starter](https://www.pingcap.com/tidb-cloud-starter-pricing-details/), no una instancia Scalable de pago. La cuota gratuita mensual por instancia elegible incluye 5 GiB de almacenamiento de filas, 5 GiB columnar y 50 millones de Request Units. TiDB limita la instancia Free al agotar la cuota; no la actualices a Scalable si necesitas mantener el coste en $0. Consulta los [limites y condiciones vigentes](https://www.pingcap.com/pricing/).
2. Inicializa la base con `config/schema.sql`. Para una base existente, aplica las migraciones `config/migrations/001_registro_administracion_medicacion.sql`, `002_seguridad_auditoria.sql` y `003_persistent_web_sessions.sql` en ese orden.
3. Importa el repositorio en Vercel y conserva el `Dockerfile` en la raiz. En las variables de entorno de produccion configura `KOREISHA_DB_HOST`, `KOREISHA_DB_NAME`, `KOREISHA_DB_USER`, `KOREISHA_DB_PASSWORD` y `KOREISHA_BACKUP_KEY` (minimo 32 caracteres). TiDB Cloud usa el puerto `4000` y TLS; el contenedor configura esos valores por defecto. Guarda las credenciales solo en el panel de Vercel, nunca en Git ni en el README.
4. Espera a que termine el despliegue y publica en este README la URL asignada por Vercel. La aplicacion usa sesiones persistidas en la base de datos.

El esquema contiene seis cuentas ficticias con roles diferentes. Sus contraseñas se han rotado y se guardan solo en `credenciales_pruebas.txt`, un archivo local ignorado por Git y bloqueado frente al acceso web. Comparte las credenciales con los testers por un canal privado, no las publiques junto al enlace.

Este despliegue usa almacenamiento temporal `/tmp` para fotos de perfil, informes y copias de seguridad; esos archivos pueden desaparecer al reiniciar o cambiar de instancia. No almacenes informacion personal real ni dependas de esas funciones para conservar datos. La base gratuita y el runtime de Vercel estan pensados aqui para una demostracion, no para datos de produccion.

## Pruebas

La suite automatizada de Playwright cubre los casos PT-01 a PT-10. Ejecutala solo contra una base aislada de pruebas; PT-02 genera datos de rendimiento y PT-09 restaura una copia. Las seis cuentas de prueba y sus roles son:

| Usuario | Rol |
| --- | --- |
| `admin_pruebas` | Administrador |
| `sanitario_pruebas` | Personal sanitario |
| `empleado_pruebas` | Empleado |
| `supervisor_pruebas` | Supervisor |
| `sanitario_pruebas_2` | Personal sanitario |
| `empleado_pruebas_2` | Empleado |
