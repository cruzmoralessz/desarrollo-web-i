# Bitácora de verificación — 02_LOGS

## Alcance

Se revisaron los requisitos de la actividad, la documentación, el middleware de registro, los controladores de monitoreo y salud, el servicio de logs, el comando de retención, las rutas y las pruebas automatizadas.

## Comprobaciones ejecutadas

- Suite automatizada: **7 pruebas aprobadas, 30 assertions**.
- Migraciones: aplicadas en una base SQLite aislada de verificación.
- `GET /health`: HTTP 200, estado del servidor y base de datos correctos, con `X-Request-ID` UUID.
- Autenticación: inicio de sesión válido; credenciales inválidas HTTP 401; sesión autenticada válida; cierre de sesión y rechazo del token revocado HTTP 401.
- Permisos de monitoreo: acceso anónimo HTTP 401, usuario normal HTTP 403 y administrador autorizado HTTP 200.
- `GET /api/monitoring/logs`: filtro por nivel y tipo de evento; respuesta paginada.
- `GET /api/monitoring/statistics` y `GET /api/monitoring/alerts`: respuestas correctas con sus métricas y alertas de prueba.
- Auditoría: eventos de autenticación y cambios de usuario registrados con el identificador de usuario correspondiente.
- Redacción: campos de contraseña y token de prueba no quedaron expuestos en la consulta de logs.
- Umbral de lentitud: se generaron eventos de solicitud lenta con el umbral de prueba reducido.
- `monitoring:purge` en modo de simulación: 0 registros vencidos; la programación diaria aparece en `schedule:list`.
- El archivo JSON diario de monitorización pudo leerse como 49 registros JSON válidos. No se encontraron credenciales en los logs revisados.

Las verificaciones se realizaron en un servidor local temporal y con cuentas, tokens y datos sintéticos. La base SQLite de verificación no contiene datos personales. El proceso del servidor se detuvo al terminar.

## Resultado

**Implementado y verificado.** No quedan comprobaciones manuales de la actividad pendientes. No se ejecutó la limpieza destructiva de historial; se comprobó únicamente su modo de simulación.
