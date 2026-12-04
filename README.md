# Koreisha

Aplicacion de gestion residencial desarrollada con PHP, MySQL, React y Tailwind CSS.

## Demo publica

**Enlace:** pendiente de validar el primer despliegue de Vercel. La instancia TiDB, el esquema y las variables de conexion de Production ya estan configurados; se añadira el enlace cuando la pagina y el acceso de prueba funcionen.

## Despliegue en Vercel con TiDB Cloud

El archivo `vercel.json` selecciona el Container Runtime de Vercel, que utiliza el `Dockerfile` raiz para ejecutar PHP y compilar el frontend React. Ese runtime esta en beta; comprueba sus limites y disponibilidad para el plan de Vercel elegido antes de publicar. La guia siguiente crea una base de demostracion; no la uses con informacion personal o datos de produccion.

### 1. Crear el proyecto y la instancia TiDB

1. Inicia sesion en [TiDB Cloud](https://tidbcloud.com/) y abre **My TiDB**. Selecciona la organizacion correcta en el selector superior.
2. Si quieres agrupar los recursos, crea un proyecto llamado `Koreisha`. En el formulario de creacion de la instancia tambien puedes crear el proyecto cuando te lo solicite; el proyecto por si solo no crea una base ni tiene coste.
3. Pulsa **Create Resource** y selecciona el plan **Starter**. Elige compatibilidad **MySQL Compatible**; no elijas PostgreSQL Compatible, Essential ni Dedicated para esta aplicacion.
4. Pon un nombre, por ejemplo `koreisha-demo`, elige proveedor y region cercanos a la region de funciones de Vercel y, si aparece la opcion, agrupa la instancia en `Koreisha`. Si quieres usar el SQL Editor integrado, selecciona AWS: TiDB lo ofrece en vista previa solo para Starter alojado en AWS. En otro proveedor, importa el esquema con un cliente MySQL.
5. Revisa el resumen antes de crearla: conserva el limite de gasto en `0` y no actives facturacion por consumo ni añadas un limite de gasto. El Starter MySQL elegible ofrece una cuota gratuita mensual de 5 GiB de almacenamiento row-based, 5 GiB columnar y 50 millones de Request Units. Al agotarse, TiDB puede rechazar conexiones nuevas hasta que se renueve la cuota; consulta las [cuotas y condiciones vigentes](https://docs.pingcap.com/tidbcloud/select-cluster-tier/#starter).
6. Pulsa **Create** y espera a que la instancia aparezca como lista en **My TiDB**. Para una instancia Starter elegible no se necesita tarjeta si el limite de gasto permanece en cero.

Referencias oficiales: [crear un Starter](https://docs.pingcap.com/tidbcloud/create-tidb-cluster-serverless/) y [planes y cuota Starter](https://docs.pingcap.com/tidbcloud/select-cluster-tier/).

### 2. Obtener los datos de conexion

1. Abre la instancia y pulsa **Connect**.
2. Selecciona la conexion **Public** y el metodo MySQL. Si aun no tiene contraseña, usa **Generate Password** y guardala en un gestor de contraseñas: TiDB no vuelve a mostrarla despues de cerrar el dialogo.
3. Conserva los valores que muestra TiDB: host, puerto, usuario completo y contraseña. Starter usa el puerto `4000`; el usuario incluye un prefijo propio de la instancia, normalmente con formato `<prefijo>.root`. Copia el valor exacto del dialogo **Connect**, no pongas solo `root`.
4. La conexion publica requiere TLS. El contenedor de este proyecto ya usa el almacén CA del sistema; no hace falta subir un certificado ni guardar la cadena de conexion completa en Git.

Consulta [conexion publica y TLS](https://docs.pingcap.com/tidbcloud/connect-via-standard-connection-serverless/) y [certificados TLS](https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless-clusters/).

**Red y seguridad:** las instancias Starter nuevas habilitan por defecto `Allow_all_public_connections`, que permite intentos de conexion desde cualquier IP de Internet. Vercel usa direcciones de salida dinamicas si el proyecto no tiene IP estaticas; Vercel ofrece IP estaticas en planes de pago. Para esta demo gratuita, no guardes datos reales, mantén una contraseña fuerte y conserva TLS. No borres la regla predeterminada sin haber configurado antes una salida estatica que TiDB pueda permitir. Consulta la [configuracion de firewall de TiDB](https://docs.pingcap.com/tidbcloud/configure-serverless-firewall-rules-for-public-endpoints/) y las [IP estaticas de Vercel](https://vercel.com/docs/networking/static-ips).

### 3. Importar y comprobar el esquema

Para una instancia nueva, importa solamente `config/schema.sql`: ya contiene el esquema actual, las sesiones persistentes, roles y seis usuarios ficticios de prueba. No ejecutes despues las migraciones 001-003 sobre esa misma instancia. Las migraciones se usan solo para actualizar una base existente que aun no tenga esos cambios, en orden numerico.

**Con SQL Editor (Starter alojado en AWS):**

1. En **My TiDB**, abre la instancia y selecciona **SQL Editor** en el menu lateral.
2. Abre `config/schema.sql` desde este repositorio, copia su contenido completo y pegalo en el editor.
3. Ejecuta todas las sentencias secuencialmente con **Run** / **Ctrl+Shift+Enter** en Windows. Espera a que terminen y revisa que no aparezcan errores.
4. Si no aparece SQL Editor, usa MySQL Workbench como cliente (no hace falta instalar un servidor local): crea una conexion **Standard TCP/IP** con host, puerto `4000` y usuario completo copiados de **Connect**; configura la contraseña, activa TLS y, si el cliente la pide, descarga y selecciona la CA indicada en la [guia de certificados de TiDB](https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless-clusters/#root-certificate-issuance-and-validity). Conectate, abre `config/schema.sql` con **File > Open SQL Script** y ejecuta el script completo. No guardes la contraseña en el cliente si no es un equipo privado.
5. Ejecuta estas comprobaciones en el SQL Editor o en el cliente:

```sql
USE gestion_residencia;
SELECT COUNT(*) AS usuarios_de_prueba FROM usuarios;
SELECT nombre_usuario, estado FROM usuarios ORDER BY nombre_usuario;
SELECT r.nombre AS rol, COUNT(*) AS usuarios
FROM roles r
LEFT JOIN usuario_rol ur ON ur.id_rol = r.id_rol
GROUP BY r.id_rol, r.nombre
ORDER BY r.nombre;
```

La primera consulta debe devolver `6`; la segunda muestra las cuentas de prueba y la tercera sus roles. Consulta [SQL Editor](https://docs.pingcap.com/tidbcloud/explore-data-with-sql-editor/).

### 4. Configurar y desplegar en Vercel

1. Abre el proyecto ya creado en Vercel y ve a **Settings > Environment Variables**.
2. Añade estas variables al entorno **Production**. Copia los valores de **Connect** en TiDB y no los pongas en el repositorio:

| Variable | Valor |
| --- | --- |
| `KOREISHA_DB_HOST` | Host de TiDB, sin `https://` ni puerto |
| `KOREISHA_DB_PORT` | `4000` |
| `KOREISHA_DB_NAME` | `gestion_residencia` |
| `KOREISHA_DB_USER` | Usuario completo de TiDB mostrado en **Connect** |
| `KOREISHA_DB_PASSWORD` | Contraseña generada para TiDB |
| `KOREISHA_BACKUP_KEY` | Opcional; necesario solo para crear copias de seguridad y debe tener al menos 32 caracteres |

El contenedor configura TLS y el puerto `4000`. Guarda las variables y vuelve a desplegar la rama de produccion desde **Deployments** (o publica un commit para iniciar un despliegue).
3. Cuando el despliegue termine, abre la URL de Vercel e inicia sesion con una cuenta de prueba. El enlace publico se añadira arriba cuando se confirme que la aplicacion funciona.

Las contraseñas de las seis cuentas ficticias estan solo en `credenciales_pruebas.txt`, archivo local ignorado por Git y bloqueado frente al acceso web. No lo subas a Git ni publiques esas contraseñas junto al enlace; compartelas por un canal privado.

Este despliegue usa almacenamiento temporal `/tmp` para fotos de perfil, informes y copias de seguridad; esos archivos pueden desaparecer al reiniciar o cambiar de instancia. No dependas de esas funciones para conservar datos. La base Starter y el runtime de Vercel estan pensados para una demostracion, no para datos de produccion.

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
