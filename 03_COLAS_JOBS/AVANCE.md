# Bitácora de avance — Procesamiento masivo de archivos con Queues y Jobs

**Proyecto:** `03_COLAS_JOBS`  
**Estado:** TERMINADO  
**Última actualización:** 15/11/2026 — Cierre definitivo.

> Este archivo registra lo que realmente se implemente y se pruebe. Los requisitos completos están en `REQUISITOS.md`.

## 1. Objetivo del trabajo

Crear una API Laravel que reciba archivos CSV de productos y los procese de forma asíncrona mediante Jobs y Queue Workers, en lotes pequeños, con seguimiento de progreso, reintentos y registro de errores.

## 2. Entorno y ubicación

- Ruta del proyecto Laravel: `.\03_COLAS_JOBS\importaciones-api`
- Versión de PHP / Laravel: PHP 8.2.12 / Laravel Framework 12.72.0.
- Composer: 2.10.3.
- Base de datos y servicios utilizados: MariaDB/MySQL de XAMPP (configurada para la base `laravel_importaciones`) y driver de cola `database`.
- Herramientas: Windows, XAMPP, Composer, Visual Studio Code y Postman.

## 3. Implementación realizada

| Área o requisito | Archivos / componentes | Estado y notas |
|---|---|---|
| Creación de aplicación Laravel 12 | `importaciones-api/` | Creada directamente dentro de `03_COLAS_JOBS`; no existe una carpeta `importaciones-api/importaciones-api` duplicada. |
| Dependencias de Laravel | `importaciones-api/composer.json`, `composer.lock`, `vendor/` | Instaladas. Se verificó Laravel Framework 12.72.0; no se instaló Laravel 13 ni paquetes externos adicionales. |
| Archivo de entorno | `importaciones-api/.env` | Existe y se mantuvo fuera de la documentación y salidas. |
| Conexión de base de datos | `importaciones-api/.env` | Configuradas las variables para MySQL: host `127.0.0.1`, puerto `3306`, base `laravel_importaciones` y usuario `root`. La contraseña no se registró ni mostró. |
| Cola | `importaciones-api/.env`, `config/queue.php`, migración estándar de Laravel | `QUEUE_CONNECTION=database` confirmado. Las tablas `jobs`, `job_batches` y `failed_jobs` fueron creadas por la migración estándar de Laravel 12. |
| Migraciones y Git | — | Se ejecutaron solamente migraciones normales con `php artisan migrate --no-interaction`; no se usaron comandos destructivos ni se inicializó Git. |
| Tablas estándar de Laravel | `database/migrations/0001_01_01_000002_create_jobs_table.php` | Inspeccionada antes de crear migraciones: crea `jobs`, `job_batches` y `failed_jobs`. Se usó tal como viene con Laravel 12; no se duplicó. |
| Importaciones | `app/Models/Import.php`, `database/migrations/2026_11_15_202345_create_imports_table.php` | UUID único, rutas de archivo, estados `pendiente`, `procesando`, `completada` y `fallida`, contadores, marcas de tiempo y error persistente. |
| Lotes de importación | `app/Models/ImportBatch.php`, `database/migrations/2026_11_15_202350_create_import_batches_table.php` | Lote identificable por importación y número; conserva rango de filas, contadores, estado, intentos y error. |
| Productos | `app/Models/Product.php`, `database/migrations/2026_11_15_202400_create_products_table.php` | SKU único, campos del CSV (`sku`, `name`, `description`, `price`, `stock`) y relación con la importación que lo creó o actualizó por última vez. |
| Registros rechazados | `app/Models/RejectedRecord.php`, `database/migrations/2026_11_15_202354_create_rejected_records_table.php` | Fila, datos originales y errores en JSON; relación con la importación y el lote. |
| Notificaciones persistentes | `app/Models/ImportNotification.php`, `database/migrations/2026_11_15_202359_create_import_notifications_table.php` | Tabla propia vinculada a la importación, con tipo, mensaje, datos y fecha de lectura; no requiere autenticación. |
| Recepción de CSV | `routes/api.php`, `bootstrap/app.php`, `app/Http/Controllers/ImportController.php` | Endpoint `POST /api/imports` registrado sin instalar paquetes adicionales. Acepta `multipart/form-data` con el campo `file`. |
| Validación inicial del CSV | `app/Http/Requests/StoreImportRequest.php` | Requiere archivo `.csv`, máximo 10 MB y encabezados exactos `sku,name,description,price,stock`. Solo lee la primera fila; no procesa ni recorre los productos. Los errores se devuelven en JSON y español con HTTP 422. |
| Registro y almacenamiento de importación | `app/Http/Controllers/ImportController.php` | Guarda el archivo en el disco local privado (`imports/originals`), registra UUID, nombre original, ruta y estado `pendiente`, y despacha el Job preparador antes de responder HTTP 202. |
| Punto de integración de cola | `app/Http/Controllers/ImportController.php` | `PrepareImportJob` se despacha realmente con la conexión `database`; el controlador no procesa las filas del CSV. |
| Pruebas de recepción | `tests/Feature/ImportUploadTest.php`, `phpunit.xml` | Pruebas aisladas con SQLite en memoria, filesystem simulado y `QUEUE_CONNECTION=database`; no modifican `laravel_importaciones` ni usan cola `sync`. |
| Job preparador | `app/Jobs/PrepareImportJob.php` | `PrepareImportJob` se despacha desde `POST /api/imports` tras guardar el registro. Lee el CSV progresivamente, crea lotes de 500 filas, actualiza el total y después despacha cada lote. Tiene 3 intentos y espera de 10 segundos entre reintentos. |
| Job de lote | `app/Jobs/ProcessImportBatchJob.php` | Lee solamente el rango de su lote, por lo que mantiene como máximo 500 filas en memoria. Valida cada fila, inserta/actualiza productos por SKU, registra rechazos y actualiza contadores y estados. |
| Idempotencia y errores | `app/Jobs/ProcessImportBatchJob.php` | El lote se bloquea en transacción y no se vuelve a procesar al estar completado. `updateOrCreate` por SKU evita duplicar productos; los rechazos son únicos por importación y fila. Jobs agotados marcan el lote o importación como `fallida`. |
| Integración de cola | `app/Http/Controllers/ImportController.php` | El endpoint ahora despacha realmente `PrepareImportJob` y solo después responde HTTP 202 con el mensaje de procesamiento encolado. Se conserva `QUEUE_CONNECTION=database`. |
| Pruebas de procesamiento | `tests/Feature/ImportProcessingTest.php`, `tests/Feature/ImportUploadTest.php` | Cubren despacho del Job inicial, creación de bloques de 500, productos válidos, filas inválidas, contadores, estado final y repetición de Job sin duplicar datos. |
| Exclusión mutua y timeout | `app/Jobs/ProcessImportBatchJob.php`, `app/Jobs/PrepareImportJob.php` | Ambos Jobs tienen `timeout=60`, 3 intentos y espera de 10 segundos. El Job de lote usa `WithoutOverlapping` por ID de lote (expira a 120 s) además de transacción con `lockForUpdate`. |
| Coherencia de cola | `config/queue.php` | `retry_after=90` permanece mayor que el timeout de 60 s usado por los Jobs y los Workers de comprobación; reduce el riesgo de que un Job largo sea reservado de nuevo antes de terminar. |
| Consulta de progreso | `app/Http/Controllers/ImportController.php`, `app/Models/Import.php`, `routes/api.php` | Endpoint `GET /api/imports/{uuid}` devuelve UUID, estado, totales, procesados, exitosos, rechazados y porcentaje calculado desde datos persistidos. |
| Pruebas de confiabilidad | `tests/Feature/ImportProcessingTest.php` | Incluye progreso, mutex, configuración de reintentos/timeout, errores de lectura simulados, fallo definitivo y consistencia de contadores. |
| Reintento manual | `app/Http/Controllers/ImportController.php`, `app/Jobs/PrepareImportJob.php`, `routes/api.php` | `POST /api/imports/{uuid}/retry` bloquea la importación en transacción, acepta únicamente estado `fallida`, recupera lotes fallidos como `pendiente` y conserva los completados. El preparador solo encola lotes pendientes. |
| Reporte de rechazados | `app/Http/Controllers/ImportController.php` | `GET /api/imports/{uuid}/rejected` descarga CSV con número de fila, SKU, datos originales y errores. Usa `cursor()` para iterar registros sin cargar el reporte completo en memoria. |
| Notificaciones persistentes | `app/Jobs/PrepareImportJob.php`, `app/Jobs/ProcessImportBatchJob.php`, `app/Models/ImportNotification.php` | Se guardan notificaciones `completed` y `failed` en `import_notifications` mediante `firstOrCreate`, evitando duplicados al repetir Jobs. |
| Consulta de notificaciones | `app/Http/Controllers/ImportController.php`, `routes/api.php` | `GET /api/imports/{uuid}/notifications` devuelve las notificaciones persistentes de la importación sin requerir autenticación. |
| Pruebas de recuperación | `tests/Feature/ImportRecoveryTest.php` | Cubre reintento selectivo, conflicto para estados activos/completados, reporte CSV, ausencia de rechazados, notificaciones de éxito/fallo y ausencia de duplicados. |
| Demostración de 50,000 registros | `storage/app/private/demo/products-50000.csv` | CSV de 4.41 MB con 50,000 filas, 49,995 válidas y 5 precios inválidos identificables. Se importó mediante la API y se procesó con Workers limitados reales. |
| Guía manual | `../PRUEBAS_POSTMAN.md` | Instrucciones en español para XAMPP, servidor Laravel, Worker, los cinco endpoints, descarga de reporte, UUID, notificaciones y cierre de procesos. |

## 4. Pruebas realizadas

| # | Prueba | Resultado esperado | Resultado observado |
|---|---|---|---|
| 1 | Crear el proyecto con `composer create-project laravel/laravel importaciones-api "^12.0" --no-interaction` | Crear Laravel 12 en la ruta solicitada | La primera ejecución no pudo resolver Packagist desde el entorno restringido. Con acceso de red autorizado, creó el esqueleto `laravel/laravel` v12.0.0 y resolvió Laravel Framework v12.72.0. |
| 2 | `composer install --no-interaction` | Completar dependencias y generar autoload | Correcto: dependencias verificadas, autoload generado y descubrimiento de paquetes terminado. |
| 3 | `php artisan --version` | Confirmar que Artisan funciona | Correcto: `Laravel Framework 12.72.0`. |
| 4 | Verificación de ruta, `.env` y `vendor/autoload.php` | Confirmar estructura y archivo de entorno | Correcto: aplicación en la ruta requerida, `.env` y autoload presentes, sin carpeta duplicada. |
| 5 | Validación sin conexión de variables de entorno y configuración | Confirmar MySQL y cola por base de datos | Correcto: `DB_CONNECTION=mysql`, base `laravel_importaciones` y `QUEUE_CONNECTION=database`. No se intentó conectar ni migrar. |
| 6 | `php artisan db:show --database=mysql --counts` | Comprobar conexión antes de migrar | La primera ejecución fue bloqueada por el aislamiento del entorno. Con permiso ampliado, Laravel se conectó a `laravel_importaciones`, pero el informe no terminó porque MariaDB no tiene `performance_schema.session_status`. La conexión quedó confirmada y se continuó con las migraciones. |
| 7 | `php -l` sobre los cinco modelos y cinco migraciones del caso | Detectar errores de sintaxis antes de migrar | Correcto: ningún error de sintaxis. |
| 8 | `php artisan migrate --no-interaction` | Crear tablas pendientes sin eliminar datos | Correcto: se creó la tabla `migrations`, las tablas estándar de Laravel y las cinco tablas del caso. No se usó `migrate:fresh` ni `db:wipe`. |
| 9 | `php artisan migrate:status --no-interaction` | Confirmar que todas las migraciones quedaron registradas | Correcto: las ocho migraciones disponibles figuran como `Ran` en el lote 1. |
| 10 | Instanciación y comprobación de relaciones Eloquent | Confirmar asociaciones de los modelos | Correcto: `Import` tiene lotes, productos, rechazos y notificaciones; los demás modelos resuelven sus relaciones inversas esperadas. |
| 11 | `php -l` y `php artisan route:list --path=api --no-interaction` | Validar sintaxis y ruta del endpoint | Correcto: no hubo errores de sintaxis y quedó registrada la ruta `POST api/imports` hacia `ImportController@store`. |
| 12 | `php artisan test --filter=ImportUploadTest` | Comprobar CSV válido, archivo inválido y encabezados incorrectos | Correcto tras ajustar la respuesta de validación JSON: 3 pruebas aprobadas, 19 aserciones. La prueba válida confirmó UUID, estado `pendiente`, registro, almacenamiento del archivo y ausencia de Jobs. |
| 13 | `php artisan test` | Confirmar que la fase no afectó la suite completa | Correcto: 5 pruebas aprobadas y 21 aserciones. |
| 14 | `php -l` y `php artisan test --filter="Import(Upload|Processing)Test"` | Validar Jobs y las pruebas de las fases 3A/3B | Correcto: sin errores de sintaxis; 5 pruebas aprobadas y 38 aserciones. |
| 15 | `php artisan queue:work database --stop-when-empty --tries=3 --timeout=60 --no-interaction` | Comprobar un Worker real, limitado y no permanente | Correcto: el Worker procesó `PrepareImportJob` y después `ProcessImportBatchJob`; se detuvo al vaciar la cola. La importación real de demostración terminó con 2 procesados, 1 producto, 1 rechazo y 0 Jobs pendientes. |
| 16 | Cálculo en memoria de un CSV representativo y `php artisan test` | Verificar el límite de 10 MB y toda la suite | Correcto: 50,000 filas representativas ocuparon 2.96 MB, dentro de los 10 MB. Suite completa: 7 pruebas aprobadas y 40 aserciones. |
| 17 | `php artisan route:list --path=api --no-interaction` y pruebas de confiabilidad | Confirmar endpoint y mecanismos de seguridad | Correcto: quedó registrada `GET api/imports/{uuid}`. La primera ejecución detectó que un archivo ausente en el disco simulado devuelve `null`; se corrigieron ambos Jobs para validar `is_resource()` y lanzar una excepción controlada. |
| 18 | `php artisan test --filter="Import(Upload|Processing)Test"` y `php artisan test` | Comprobar fases 3A, 3B y 3C | Correcto: pruebas específicas: 8 aprobadas y 55 aserciones. Suite completa: 10 pruebas aprobadas y 57 aserciones. |
| 19 | Dos ejecuciones limitadas de `php artisan queue:work database` | Comprobar persistencia entre reinicios de Worker | Correcto en MariaDB: el primer Worker (`--max-jobs=1`) dejó la importación 2 en `procesando`, con 1 lote pendiente y 1 Job en cola. El segundo (`--stop-when-empty`) reanudó el lote y finalizó con 1 procesado, 1 exitoso, 0 rechazados y cola vacía. |
| 20 | `php artisan route:list --path=api --no-interaction` | Verificar los endpoints de Fase 4 | Correcto: se registraron `POST /api/imports/{uuid}/retry`, `GET /api/imports/{uuid}/rejected` y `GET /api/imports/{uuid}/notifications`. |
| 21 | `php artisan test --filter=ImportRecoveryTest` | Validar recuperación, reporte y notificaciones | Correcto: 5 pruebas aprobadas y 21 aserciones usando SQLite en memoria y filesystem simulado. |
| 22 | `php artisan test` | Comprobar toda la aplicación tras la Fase 4 | Correcto: 15 pruebas aprobadas y 78 aserciones. |
| 23 | Preverificación de MariaDB y cola | Comprobar base disponible y ausencia de Jobs ajenos | Correcto: conexión a `laravel_importaciones`, 0 Jobs pendientes y 0 Jobs fallidos antes de iniciar la demostración. |
| 24 | Generación y carga real de CSV de 50,000 filas | Verificar límite y respuesta inmediata de la API | Correcto: archivo de 4.41 MB; `POST /api/imports` devolvió HTTP 202 y UUID `fa4b08eb-30d3-4dc0-81b4-494dffb0b066`. |
| 25 | Workers limitados de Laravel | Procesar preparador y bloques reales sin Worker permanente | Correcto: se procesaron 100 lotes. El primer Worker se detuvo por el límite del entorno tras 68 lotes; un Worker posterior completó el resto. Estado final: 50,000 procesados, 49,995 exitosos, 5 rechazados y 0 Jobs pendientes. |
| 26 | Consultas reales de progreso, reporte y notificaciones | Confirmar resultados guardados y descargables | Correcto: progreso 100 %, 49,995 productos asociados, 5 rechazados, 1 notificación `completed` y CSV de rechazados con 6 líneas (encabezado más 5 filas). |
| 27 | `php artisan test` | Verificación automatizada final | Correcto: 15 pruebas aprobadas y 78 aserciones. |
| 28 | Preparación y reintento manual de importación fallida | Dejar evidencia de `failed_jobs` y comprobar `POST /retry` | Correcto: se creó la importación `d52445b7-d4e1-4a61-9b60-d8c828a14e19` con archivo temporalmente ausente. El Worker registró el fallo y, tras restaurar un CSV válido, el usuario confirmó en Postman HTTP 202, procesamiento del Worker y estado final `completada` con 1 exitoso y 0 rechazados. |
| 29 | Pruebas manuales finales en Postman | Confirmar los cinco endpoints y validaciones principales | Confirmado por el usuario: progreso y reporte de 50,000 registros, notificación final, carga válida e inválida, encabezados incorrectos, conflicto al reintentar completada, 404 de importación inexistente y recuperación manual de una importación fallida. |

## 5. Decisiones, límites y problemas conocidos

- Se usará el driver `database` de Laravel para que la cola y los Jobs fallidos puedan persistir sin Redis ni servicios externos.
- La base `laravel_importaciones` existe y la conexión fue comprobada durante esta fase. Se dejó `DB_USERNAME=root`; si XAMPP cambia de cuenta, puerto, host o contraseña, se deberá ajustar localmente en `.env` sin compartirlo.
- La migración estándar `create_jobs_table` de Laravel 12 incluye `jobs`, `job_batches` y `failed_jobs`; no se generaron migraciones adicionales para esas tablas.
- Se renombró la migración de productos de `2026_11_15_202341_create_products_table.php` a `2026_11_15_202400_create_products_table.php` antes de ejecutarla, para que `imports` exista al crear su clave foránea. No había migraciones aplicadas al hacer este ajuste.
- La tabla `import_notifications` se eligió en lugar de la tabla polimórfica estándar `notifications`: la API no tendrá autenticación y las notificaciones deben permanecer ligadas directamente a cada importación.
- `db:show` no puede producir su informe completo en esta instalación de MariaDB por una tabla ausente de `performance_schema`; esto no impidió la conexión ni las migraciones.
- Los archivos originales se guardan en el disco local privado de Laravel, no en una ruta pública.
- Durante las pruebas, PHPUnit no pudo ejecutarse dentro del aislamiento inicial porque su verificación `is_readable()` no reconoce el autoloader aunque Artisan sí puede cargarlo. La suite se ejecutó fuera de ese aislamiento con SQLite en memoria y finalizó correctamente; no tocó MySQL.
- El HTTP 202 de `POST /api/imports` ahora confirma que el Job preparador fue despachado correctamente a la cola `database`; el controlador no procesa productos ni recorre el CSV completo.
- Se hizo una integración real controlada en MariaDB con una importación de demostración (UUID `9230cf2d-0805-465b-a5ea-32c3c34f66a4`): dejó un producto válido, un rechazo y el archivo CSV de prueba. No se eliminaron datos existentes.
- Cada Job usa 3 intentos y 10 segundos de espera. El reintento manual de importaciones fallidas ya está implementado; la visualización administrativa de `failed_jobs` no forma parte de los endpoints actuales.
- La idempotencia existente se mantuvo: un lote completado no se procesa de nuevo, productos se actualizan por SKU y rechazos se actualizan por importación/fila. Esta fase agregó exclusión mutua para el mismo lote y bloqueo de fila dentro de la transacción.
- La prueba SQLite simula dos errores de lectura consecutivos y luego invoca el callback `failed()` para comprobar el estado definitivo. No se provocaron fallos artificiales ni registros fallidos en `laravel_importaciones`; por ello, la inserción real en `failed_jobs` sigue pendiente de una demostración controlada posterior.
- No se ejecutaron dos Workers simultáneos contra MariaDB. La protección concurrente se comprobó mediante configuración de `WithoutOverlapping`, transacciones y el test de repetición del Job; una prueba de concurrencia real podría añadirse si se requiere.
- El reporte de rechazados se genera bajo demanda; no se almacena un segundo archivo CSV en disco, por lo que siempre refleja los rechazos persistidos actuales.
- Los fallos se simularon exclusivamente en SQLite. No se modificó `laravel_importaciones` para comprobar reintentos o fallos de esta fase.
- Ya existen progreso, reintento manual, reporte de rechazados y notificaciones persistentes. Sigue pendiente una interfaz administrativa para revisar/reintentar registros de `failed_jobs` directamente, si se solicita en una fase posterior.
- La demostración masiva conservó sus productos, importación, archivo original y reporte descargado como evidencia local. Los SKUs de prueba usan el prefijo único `DEMO50K-20261115-`.
- El límite de ejecución del entorno interrumpió un Worker después de 68 de 100 lotes; el estado persistido permitió completar la misma importación con un Worker posterior, sin pérdida ni duplicados.
- Las pruebas manuales en Postman fueron confirmadas por el usuario, incluida la recuperación de `d52445b7-d4e1-4a61-9b60-d8c828a14e19`. La importación terminó `completada` con 1 producto válido, 0 rechazados y eventos `failed` y `completed` persistidos.
- La prueba masiva y las demostraciones dejan datos locales de evidencia. Antes de repetirlas, usar prefijos SKU nuevos para no actualizar productos existentes mediante la regla de idempotencia.

## 6. Fases

- [x] Fase 0 — Revisar entorno disponible (comprobado antes de iniciar).
- [x] Fase 1 — Crear y preparar el proyecto Laravel, incluida la conexión local a MariaDB/MySQL.
- [x] Fase 2 — Estructura de datos y registro de importaciones: modelos, relaciones y migraciones creados y comprobados.
- [x] Fase 3A — Recepción, validación y registro inicial de archivos CSV, comprobada con pruebas automatizadas.
- [x] Fase 3B — Jobs, cola de base de datos y procesamiento por bloques, comprobados con pruebas automatizadas y un Worker real limitado.
- [x] Fase 3C — Confiabilidad, reintentos, idempotencia y seguimiento de progreso, comprobados con pruebas automatizadas y reinicio limitado de Worker.
- [x] Fase 4 — Recuperación manual, reportes de errores y notificaciones, comprobada con pruebas automatizadas.
- [x] Fase 5 — Pruebas integrales, demostración de 50,000 registros, pruebas manuales en Postman y preparación de entrega completadas.

> Ajustar estas fases al caso de estudio; no marcar una fase como terminada sin comprobarla.

## 7. Siguiente paso

Trabajo 3 cerrado. Conservar `PRUEBAS_POSTMAN.md` y esta bitácora como evidencia para la presentación.

## 8. Matriz de requisitos y evidencia

| Requisito del profesor | Implementación | Evidencia comprobada | Estado / límite |
|---|---|---|---|
| Carga y validación inicial de CSV | `StoreImportRequest`, `ImportController` | Pruebas de carga, extensión y encabezados; HTTP 202 real con CSV de 50,000 filas y confirmación manual en Postman | Comprobado. |
| Identificador único y respuesta inmediata | `imports.uuid`, `ImportController@store` | Pruebas automatizadas y UUID real `fa4b08eb-30d3-4dc0-81b4-494dffb0b066` | Comprobado. |
| Colas, Jobs y Workers | `PrepareImportJob`, `ProcessImportBatchJob`, `config/queue.php` | Workers reales limitados procesaron preparador y 100 lotes | Comprobado. |
| Bloques con memoria limitada | Jobs y tabla `import_batches` | Prueba automatizada de 501 filas y demostración de 100 bloques | Comprobado. |
| Productos válidos y rechazos | `ProcessImportBatchJob`, `Product`, `RejectedRecord` | 49,995 productos y 5 rechazos reales; pruebas automatizadas | Comprobado. |
| Prevención de duplicados | `updateOrCreate`, rechazo único, transacción y mutex | Prueba de repetición de Job sin duplicados | Comprobado en pruebas automatizadas. |
| Estados, contadores y progreso | Modelos, Jobs, `GET /api/imports/{uuid}` | Contadores y 100 % verificados por API real | Comprobado. |
| Reintentos y fallos definitivos | Propiedades de Jobs, callbacks `failed`, `failed_jobs` estándar | Simulación SQLite y prueba recuperable real con archivo temporalmente ausente | Comprobado. |
| Reintento manual | `POST /api/imports/{uuid}/retry` | Pruebas automatizadas y recuperación manual confirmada por el usuario | Comprobado. |
| Reporte de rechazados | `ImportController@rejected` | Prueba automatizada y reporte real de 6 líneas | Comprobado. |
| Notificación final persistente | `ImportNotification` y Jobs | Pruebas de éxito/fallo sin duplicados; 1 notificación real `completed` | Comprobado. |
| Persistencia entre Workers | Tablas de importación, lotes y cola | Prueba real previa de reinicio y reanudación; demostración masiva continuó tras detenerse un Worker | Comprobado. |
| Pruebas y documentación | `tests/Feature/*`, `AVANCE.md`, `PRUEBAS_POSTMAN.md` | 15 pruebas, 78 aserciones, demostración real y guía manual confirmada | Comprobado. |

## 9. Cierre y resultados finales

### Funcionalidades entregadas

- Carga y validación inicial de archivos CSV mediante `POST /api/imports`.
- Procesamiento asíncrono con `PrepareImportJob`, `ProcessImportBatchJob`, cola `database` y Queue Workers.
- Lotes de 500 registros, contadores persistentes, progreso, idempotencia, reintentos y control de concurrencia.
- Consulta de progreso, reintento manual, reporte CSV de rechazados y notificaciones persistentes.

### Resultados automatizados y ejecutados por Codex

- Suite: 15 pruebas aprobadas y 78 aserciones.
- Demostración real: 50,000 registros en 100 bloques, 49,995 productos válidos, 5 rechazados, estado `completada`, progreso 100 % y cola vacía.
- Reporte real de rechazados: 6 líneas, incluido el encabezado.
- Notificación real de finalización: una notificación `completed` registrada.

### Pruebas manuales confirmadas por el usuario

- Progreso, reporte de rechazados y notificación de la importación masiva.
- Carga de CSV válido con una fila inválida y comprobación de sus contadores.
- Rechazo de encabezados incorrectos, conflicto al reintentar una importación completada y respuesta 404 para UUID inexistente.
- Reintento de la importación `d52445b7-d4e1-4a61-9b60-d8c828a14e19`: HTTP 202, recuperación con Worker, 1 exitoso, 0 rechazados y notificaciones `failed` y `completed`.

### Comandos de ejecución

```powershell
php artisan serve --host=127.0.0.1 --port=8000
php artisan queue:work database --stop-when-empty --tries=3 --timeout=60 --no-interaction
```

### Limitaciones conocidas

- El reporte de rechazados se genera bajo demanda; no se guarda una segunda copia del CSV en disco.
- No existe un endpoint administrativo para listar o reintentar directamente filas de `failed_jobs`; el reintento se realiza por importación.
- Para repetir demostraciones deben usarse SKUs nuevos, pues la idempotencia actual actualiza productos existentes con el mismo SKU.


