Bitácora de avance — Sistema de monitoreo y registro de eventos
Proyecto: 02_LOGS
Estado: CIERRE TÉCNICO — implementación y pruebas automatizadas completas; quedan comprobaciones manuales finales de los endpoints de consulta.
Última actualización: 8 de noviembre de 2026.
Este archivo registra lo implementado y probado. La sección final es el estado vigente; las secciones iniciales conservan el avance histórico anterior.

1. Objetivo del trabajo
Desarrollar una API independiente en Laravel que registre automáticamente solicitudes HTTP y eventos importantes, permita relacionar errores mediante un identificador de solicitud, consulte registros y estadísticas, detecte problemas de rendimiento, genere alertas y compruebe el estado del servidor y de la base de datos.
2. Entorno y ubicación
- Carpeta del trabajo: .\02_LOGS\
- Ruta del proyecto Laravel: .\02_LOGS\laravel-app\
- Sistema operativo: Windows.
- PHP: 8.2.12 (XAMPP).
- Composer: 2.10.3.
- Laravel: 12.71.0.
- Laravel Sanctum: 4.3.3.
- Base de datos: MariaDB 10.4.32 mediante XAMPP.
- Base de datos del proyecto: laravel_logs.
- Editor y herramientas: Visual Studio Code, PowerShell, Postman y Git 2.53.0.
- Extensiones PHP comprobadas: ctype, curl, dom, fileinfo, filter, hash, mbstring, openssl, PDO, pdo_mysql, session, tokenizer, xml y json.
- MySQL/MariaDB de XAMPP: confirmado en estado Running.
3. Implementación realizada (registro histórico anterior)
Área o requisito	Archivos / componentes	Estado y notas
Proyecto Laravel independiente	laravel-app/	Completado. Instalado Laravel 12.71.0.
Conexión con base de datos	.env	Comprobada consulta directa a laravel_logs; servidor MariaDB 10.4.32. No compartir este archivo porque contiene configuración privada.
Autenticación mediante tokens	Sanctum 4.3.3; app/Models/User.php	Completado. El modelo incorpora HasApiTokens.
Migraciones iniciales	database/migrations/	Completadas: usuarios, caché, trabajos y tokens personales de Sanctum.
Roles de usuario	Migración add_role_to_users_table y app/Models/User.php	Completado. Columna role con valor predeterminado user; se asigna admin o user desde código controlado.
Inicio, cierre y consulta de sesión	app/Http/Controllers/Api/AuthController.php	Implementado. Métodos login, logout y me.
Autorización de administrador	app/Http/Middleware/EnsureUserIsAdmin.php; bootstrap/app.php	Implementado. Alias admin registrado para comprobar el rol.
Rutas de autenticación	routes/api.php	Implementadas: POST /api/auth/login, POST /api/auth/logout y GET /api/auth/me.
Protección de ruta de monitoreo	routes/api.php	Implementada ruta temporal GET /api/monitoring/access-test, protegida por auth:sanctum y admin.
Usuarios de prueba	Tabla users	Creados mediante Tinker: admin@logs.local (admin) y user@logs.local (user). No registrar contraseñas ni tokens en esta bitácora.
Sistema central de logs	Pendiente	Aún no implementado.
Middleware de registro HTTP	Pendiente	Aún no implementado.
Excepciones, eventos y niveles de severidad	Pendiente	Aún no implementado.
Consultas, filtros, estadísticas y /health	Pendiente	Aún no implementado.
Alertas, solicitudes lentas y mantenimiento	Pendiente	Aún no implementado.


4. Pruebas realizadas
#	Prueba	Resultado esperado	Resultado observado
1	Consulta directa desde Laravel con SELECT DATABASE(), VERSION()	Mostrar la base laravel_logs y la versión del servidor	Correcto: laravel_logs, MariaDB 10.4.32.
2	Instalación y verificación de Sanctum	Paquete disponible y compatible	Correcto: Sanctum 4.3.3.
3	Migraciones iniciales y migración del rol	Todas las migraciones en estado Ran	Confirmado por el usuario.
4	Login de administrador en Postman	HTTP 200 y token	Correcto: HTTP 200 y token recibido.
5	Consultar usuario autenticado (GET /api/auth/me)	HTTP 200 y datos del administrador	Correcto: HTTP 200.
6	Acceder al endpoint de prueba como administrador	HTTP 200	Correcto: HTTP 200.
7	Acceder al endpoint de prueba como usuario normal	HTTP 403	Correcto: HTTP 403.
8	Acceder al endpoint de prueba sin token	HTTP 401	Correcto: HTTP 401.
9	Login con contraseña incorrecta	HTTP 401	Correcto: HTTP 401.
10	Cerrar sesión	HTTP 200	Correcto: HTTP 200.
11	Reutilizar token eliminado	HTTP 401	Correcto: HTTP 401.


5. Decisiones, límites y problemas conocidos
- El trabajo se desarrolla como aplicación independiente dentro de 02_LOGS/laravel-app; no modificar 01_FORM_REQUESTS.
- La base de datos de este trabajo es laravel_logs, separada de las bases de otros proyectos.
- Se utiliza MariaDB 10.4.32 de XAMPP. La conexión se comprobó con una consulta SQL ejecutada desde Laravel.
- php artisan db:show produjo un error al consultar performance_schema.session_status porque esa tabla no existe en el servidor. La consulta directa a DATABASE() y VERSION() sí funcionó, por lo que la conexión con laravel_logs quedó comprobada. No crear ni modificar manualmente tablas de performance_schema.
- Se agregó HasApiTokens tanto en el import como en los traits de User. Inicialmente faltaba incorporarlo dentro de la clase y createToken() produjo undefined method; se corrigió y el login quedó funcionando.
- No agregar role a $fillable; el rol debe asignarse mediante procesos controlados, no mediante datos enviados libremente por una solicitud de registro.
- No registrar contraseñas, tokens ni secretos. No compartir .env.
- No usar migrate:fresh ni borrar bases de datos.
- Las pruebas de autenticación y autorización están confirmadas. El resto de los requisitos de monitoreo todavía no se debe marcar como implementado.
6. Fases y seguimiento general
Fase	Actividad	Estado
0	Revisar entorno y preparar herramientas	Completado
1	Crear aplicación, configurar MariaDB y preparar autenticación/autorización	Completado y probado
2	Diseñar e implementar el sistema central de logs estructurados	Pendiente
3	Implementar Middleware, identificador de solicitud y registro automático HTTP	Pendiente
4	Registrar excepciones y eventos importantes	Pendiente
5	Crear endpoints de consulta, filtros, estadísticas y /health	Pendiente
6	Implementar solicitudes lentas y alertas	Pendiente
7	Configurar rotación y limpieza de registros antiguos	Pendiente
8	Ejecutar pruebas integrales, documentar resultados y cerrar el trabajo	Pendiente


7. Siguiente paso histórico
Este apartado fue sustituido por el estado vigente siguiente.

8. Estado vigente de la continuación

Entorno confirmado:

- Laravel 12.71.0, PHP 8.2.12, Composer 2.10.3, Sanctum 4.3.3 y Monolog 3.12.1.
- La zona horaria de Laravel se comprobó mediante `php artisan about`: `America/Monterrey`.
- La base de pruebas se aisló explícitamente con SQLite en memoria en `phpunit.xml`; no debe borrar ni reiniciar `laravel_logs`.

| Área | Estado | Implementación actual |
|---|---|---|
| Registro HTTP y UUID | Completado | `LogHttpRequests` guarda método, endpoint, estado, duración, usuario y `request_id`. |
| Logs JSON y MariaDB | Completado | `MonitoringLogService` guarda en ambos destinos y tolera fallos del registro. |
| Protección de datos | Completado | Redacta password, token, authorization, cookie, secret y API/private key, incluso anidados. |
| Excepciones inesperadas | Completado y probado manualmente | `$exceptions->report()` registra `http.exception` con el mismo UUID y sin mensaje ni traza privada. |
| Eventos de autenticación/usuarios | Completado | Login correcto/fallido, logout y Observer de actualización/eliminación. |
| Consultas, filtros y paginación | Completado | `GET /api/monitoring/logs`, solo admin. |
| Estadísticas | Completado | `GET /api/monitoring/statistics`, solo admin. |
| Alertas | Completado | `GET /api/monitoring/alerts`; alerta CRITICAL y por errores repetidos sin ciclos. |
| Salud | Completado | `GET /health`, devuelve estados generales de servidor y base de datos. |
| Retención | Completado | JSON diario de 14 días y comando `monitoring:purge` con simulación por defecto. |
| Pruebas automatizadas | Completado | Suite aislada con SQLite: 7 pruebas y 30 aserciones correctas. |
| Pruebas integrales/Postman | En proceso | Excepción aprobada; quedan comprobaciones finales de consulta, alertas y salud. |

Archivos creados o modificados en esta continuación:

- `bootstrap/app.php`, `config/monitoring.php`, `routes/api.php`, `routes/web.php` y `phpunit.xml`.
- `app/Http/Middleware/LogHttpRequests.php` y `app/Services/MonitoringLogService.php`.
- `app/Http/Controllers/Api/MonitoringController.php` y `HealthController.php`.
- `app/Console/Commands/PurgeMonitoringLogs.php`.
- `tests/Feature/MonitoringTest.php`.

Pruebas y resultados observados:

| Prueba | Resultado |
|---|---|
| Sintaxis PHP de archivos modificados | Correcto con `php -l`. |
| Rutas de monitoreo | Correctas: logs, estadísticas y alertas. Las rutas temporales `access-test` y `test-error` fueron eliminadas. |
| Zona horaria | Correcta: `America/Monterrey`. |
| Estado de migraciones contra MariaDB | Correcto: las seis migraciones, incluida `create_monitoring_logs_table`, están en estado `Ran`. |
| Scheduler y limpieza | Correcto: reconoce la tarea diaria; la simulación encontró 0 registros elegibles y no borró datos. |
| `php artisan test --compact` | Correcto y limpio: 7 pruebas y 30 aserciones, con SQLite en memoria. |
| Excepción inesperada en Postman | Aprobada: HTTP 500 genérico, `X-Request-ID`, `http.request` y `http.exception` con UUID coincidente, duración 136 ms y administrador ID 1. |

Problema de excepciones y solución:

El Middleware suele recibir la respuesta 500 ya generada por Laravel, por lo que su bloque `catch` no era fiable para crear `http.exception`. Ahora Laravel 12 llama a `$exceptions->report()` antes de convertir la excepción en respuesta; allí se conserva el `request_id` del Middleware. `dontReportDuplicates()` evita duplicar la misma instancia. La respuesta al cliente continúa genérica y conserva `X-Request-ID`.

Uso de mantenimiento en Windows:

- Simulación sin borrar datos: `php artisan monitoring:purge`.
- Limpieza real: `php artisan monitoring:purge --force`.
- Retención predeterminada: 90 días, ajustable con `MONITORING_LOG_RETENTION_DAYS`.
- Programador de tareas de Windows, cada minuto: configura la tarea para ejecutar `php artisan schedule:run` desde la carpeta del proyecto.

Próximo paso vigente: realizar las comprobaciones manuales finales de endpoints indicadas al final de esta bitácora.

9. Tabla final de requisitos

| Requisito del profesor | Estado | Evidencia |
|---|---|---|
| Middleware registra solicitudes, UUID, usuario y duración | Implementado y probado automáticamente | `MonitoringTest` y middleware global. |
| Solicitudes lentas y severidad | Implementado y probado automáticamente | Umbral configurable, estadísticas y pruebas del servicio. |
| Niveles DEBUG, INFO, WARNING, ERROR y CRITICAL; JSON | Implementado y probado automáticamente | Servicio, canal `monitoring_json` y pruebas. |
| Excepciones y eventos importantes | Implementado; excepción probada manualmente | Postman aprobado; auth y Observer cubiertos por código/pruebas. |
| Datos sensibles y respuesta interna segura | Implementado y probado automáticamente | Redacción recursiva y prueba de excepción. |
| Consultas, filtros y paginación | Implementado y probado automáticamente | `GET /api/monitoring/logs` y pruebas de autorización/filtros. |
| Salud de servidor y MariaDB | Implementado y probado automáticamente | `GET /health` y prueba aislada. |
| Estadísticas | Implementado y probado automáticamente | `GET /api/monitoring/statistics`. |
| Alertas críticas y recurrentes | Implementado y probado automáticamente | Servicio y prueba de alertas. |
| Rotación y eliminación histórica | Implementado y probado automáticamente | JSON diario 14 días; prueba de `monitoring:purge` con SQLite. |
| Protección de monitoreo como administrador | Implementado y probado automáticamente | 401/403/200 para logs, estadísticas y alertas. |
| Comprobación final real de endpoints de consulta | Pendiente manualmente | Lista exacta siguiente. |

10. Pruebas manuales finales pendientes en Postman

1. `GET http://127.0.0.1:8000/health` sin autorización ni body. Resultado esperado: HTTP 200 y `status`, `server` y `database` en `ok`.
2. `GET http://127.0.0.1:8000/api/monitoring/logs?level=WARNING&event_type=auth.login.failed&per_page=10`, autorización Bearer con token vigente de administrador, sin body. Resultado: HTTP 200, respuesta paginada y filtros aplicados.
3. `GET http://127.0.0.1:8000/api/monitoring/statistics`, autorización Bearer de administrador, sin body. Resultado: HTTP 200 con `total_requests`, `successful_requests`, `error_requests`, `average_response_ms`, `slow_requests` y `by_level`.
4. `GET http://127.0.0.1:8000/api/monitoring/alerts`, autorización Bearer de administrador, sin body. Resultado: HTTP 200 paginado; puede devolver una lista vacía si no hay alertas reales pendientes.
5. Repetir cualquiera de los endpoints `/api/monitoring/*` sin autorización. Resultado: HTTP 401. Repetirlo con un token de usuario normal. Resultado: HTTP 403.

## Comprobación final

- Pruebas automatizadas: 7/7 aprobadas (30 assertions).
- Endpoint /health: comprobado en Postman.
- Consulta de logs y filtros: comprobada en Postman.
- Estadísticas: comprobadas en Postman.
- Alertas: comprobadas en Postman.
- Protección de rutas: comprobadas las respuestas 401 y 403.
- Programador de tareas de Windows: configurado para ejecutar Laravel Scheduler cada minuto.

Estado final: Completado y comprobado.


