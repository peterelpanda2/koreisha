# Informe de validación en tiempo de ejecución

**Generado:** 2026-12-01T18:25:36+01:00
**Proyecto:** `C:\xampp\htdocs\projectoterceraedad`

## Resumen

| Fase | Resultado | Código | Evidencia |
|---|---|---:|---|
| Arranque | PASS | N/A | Servidor PHP disponible en `http://127.0.0.1:8081`; `/api/me` respondió 401 sin sesión, como se esperaba. |
| Pruebas de integración/API | PASS | 0 | 8 pruebas, todas aprobadas. |
| Pruebas de navegador | PASS | 0 | 2 pruebas, todas aprobadas. |
| Compilación React | PASS | 0 | `npm run react:build`. |
| Suite completa | PASS | 0 | `npm test`: 10 aprobadas, 0 fallidas (11,6 s). |

**Resultado general:** NEEDS_SIGNOFF. Los diez casos pasan, pero se detectaron los dos hallazgos funcionales indicados más abajo, que requieren corrección antes de considerar la entrega lista.

## Resultados PT-01 a PT-10

| Caso | Resultado | Verificación |
|---|---|---|
| PT-01 | PASS | Sin sesión y contraseña incorrecta rechazadas; creación y lectura de una ficha ficticia verificadas. |
| PT-02 | PASS | Diez búsquedas sobre 500 residentes sintéticos; todas por debajo del límite de 2 segundos. Tiempos: 18,4; 14,9; 30,6; 13,8; 13,3; 29,0; 11,9; 14,6; 26,5 y 28,0 ms. |
| PT-03 | PASS | Historia sanitaria consultable por perfil autorizado y denegada a un perfil sin permiso. |
| PT-04 | PASS | Incidencia ficticia creada y recuperada por residente y rango de fechas. |
| PT-05 | PASS | Empleado y plan ficticios creados; tarea asignada y completada; persistencia y registro de auditoría comprobados. |
| PT-06 | PASS | Entrada de prueba de inyección SQL tratada como texto; no devolvió registros. |
| PT-07 | PASS | Texto de prueba XSS mostrado sin crear una imagen ejecutable ni activar el manejador. |
| PT-08 | PASS | Solicitudes sin sesión y con rol insuficiente rechazadas; rol sanitario autorizado aceptado. |
| PT-09 | PASS | Copia cifrada creada y verificada; restauración recuperó el estado previo del residente. El identificador devuelto al crear la copia difiere del ID persistido/listado. |
| PT-10 | PASS | Sin desbordamiento horizontal en escritorios de 1440×900 y viewport de tableta de 1024×768. Capturas adjuntas. |

## Hallazgos pendientes

| Severidad | Hallazgo | Evidencia |
|---|---|---|
| Media | Al guardar una copia, el ID de la respuesta no coincide con el ID del registro persistido. La prueba pudo restaurar usando el ID obtenido de la lista, pero un cliente que use directamente el ID devuelto puede referirse a otro registro. Revisar la secuencia de inserción y auditoría en [CopiaSeguridad.php](../../model/CopiaSeguridad.php). | PT-09 |
| Baja | Al crear residentes omitiendo campos opcionales, el servidor registra avisos PHP por claves ausentes en [Residente.php](../../model/Residente.php). La ejecución final mantuvo `display_errors=0` para evitar contaminar las respuestas JSON; los avisos deben resolverse en el código. | PT-01, PT-02, PT-04, PT-05 y PT-09 |

## Entorno y límites

- PHP 8.2.12 con PDO MySQL y `mbstring`; Node.js 24.14.1; Playwright 1.65.1; Chromium 159.0.8154.6.
- La base de datos de prueba fue una instancia MariaDB 10.4.32 nueva, aislada en `127.0.0.1` y poblada con datos sintéticos. No se usó para las pruebas la base de datos de residentes existente de XAMPP.
- `docker info` no se pudo ejecutar: PowerShell informó que `docker` no se reconoce como comando. Se usó el datadir privado de MariaDB como alternativa; por tanto, la compatibilidad con MySQL 8 no queda verificada.
- Se inició la app con el servidor PHP integrado y un router específico de pruebas; Apache, `mod_rewrite`, HTTPS y configuración de producción no se verificaron.
- PT-10 usa Chromium con tamaños de viewport emulados: no equivale a una prueba en hardware físico. No se probaron Firefox ni otros navegadores.
- No se ejecutó OWASP ZAP. PT-06 a PT-08 son verificaciones funcionales acotadas, no un análisis de seguridad exhaustivo.
- El datadir de prueba y sus datos sintéticos son temporales; no representan datos reales.

## Veredicto por capacidad

```text
environment:
  docker: UNAVAILABLE — `docker info`: PowerShell indica que «docker» no se reconoce como comando.
  node: AVAILABLE — `node --version`: v24.14.1.
  playwright: AVAILABLE — Playwright 1.65.1; Chromium 159.0.8154.6.
  infra-tier: FALLBACK(local MariaDB 10.4.32) — Docker no está instalado; instancia aislada en datadir privado.
  browser-tier: PRIMARY(Playwright) — Playwright y Chromium ejecutaron PT-10 y las pruebas de navegador/API.
startup: PASS — PHP integrado en 127.0.0.1:8081 con router de pruebas; /api/me devolvió 401 sin sesión, respuesta esperada.
integration: PASS — suite combinada `npm test`, exit_code: 0; 8 pruebas API, persistencia, permisos, auditoría y restauración aprobadas.
e2e: PASS — misma suite combinada, exit_code: 0; 2 flujos de navegador (XSS y viewport responsive) aprobados, sin dispositivos físicos adicionales.
overall: NEEDS_SIGNOFF — las pruebas pasan, pero persisten el ID inconsistente de PT-09, avisos PHP y límites de infraestructura descritos arriba.
```

## Evidencias

- Suite: `tests/runtime/specs/` (cinco archivos Playwright).
- Captura de escritorio: [PT-10-escritorio.png](./evidence/PT-10-escritorio.png).
- Captura de tableta: [PT-10-tableta-1024x768.png](./evidence/PT-10-tableta-1024x768.png).
- Dependencia y comandos de ejecución: `package.json`; instrucciones: [README.md](../../README.md).
