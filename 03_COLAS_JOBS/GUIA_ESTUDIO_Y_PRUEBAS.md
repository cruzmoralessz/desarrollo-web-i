# Guía de estudio y pruebas — Trabajo 3: Colas y Jobs

Esta guía explica la aplicación de importación masiva de productos CSV creada en Laravel. Está pensada para estudiar antes de una demostración o responder preguntas del profesor.

## 1. Idea general del proyecto

El problema es importar muchos productos desde un archivo CSV sin dejar esperando al usuario durante todo el proceso. Un archivo puede tener miles de filas. Si cada fila se validara y guardara dentro de la misma petición HTTP, el navegador o Postman tendría que esperar mucho tiempo y la petición podría vencer.

La aplicación recibe un CSV con estas columnas:

```csv
sku,name,description,price,stock
```

Guarda el archivo, crea un registro de importación con UUID y responde rápidamente. Después, Laravel procesa el archivo en segundo plano.

Una analogía útil es una tienda que recibe una caja grande de productos:

- El **controlador** recibe la caja, revisa que tenga etiqueta y la registra.
- La **cola** es la lista de trabajo pendiente del almacén.
- Un **Job** es una tarea concreta escrita en esa lista.
- El **Worker** es el empleado que toma tareas de la lista y las realiza.
- Los **lotes** son grupos de 500 productos que el empleado procesa uno por uno, sin vaciar toda la caja sobre la mesa.

### Conceptos básicos

| Concepto | Significado en este proyecto |
|---|---|
| Procesamiento asíncrono | La API responde antes de terminar de leer todos los productos. El trabajo pesado queda para el Worker. |
| Queue o cola | Lista persistente de Jobs pendientes. Aquí usa la tabla `jobs` de MySQL/MariaDB. |
| Job | Clase que representa una tarea en segundo plano. Se usan `PrepareImportJob` y `ProcessImportBatchJob`. |
| Queue Worker | Proceso `php artisan queue:work` que toma Jobs de la cola y ejecuta su método `handle()`. |
| UUID | Identificador único público de una importación. Evita exponer el ID numérico interno en la API. |

### Controlador frente a Jobs

Sin Jobs, `ImportController` tendría que abrir el CSV, recorrer 50,000 filas, validarlas e insertar productos antes de enviar la respuesta. Eso bloquea la petición.

Con Jobs, el controlador solo valida la estructura inicial, guarda el archivo, registra la importación y despacha `PrepareImportJob`. Por eso responde HTTP `202 Accepted`: la petición fue aceptada y el procesamiento fue encolado.

## 2. Recorrido completo de una importación

1. **El usuario envía el CSV.**
   - Ruta: `POST /api/imports`.
   - Archivo: `routes/api.php` dirige la petición a `ImportController@store`.

2. **Laravel valida el archivo.**
   - Archivo: `app/Http/Requests/StoreImportRequest.php`.
   - Debe existir el campo `file`, tener extensión `.csv`, medir como máximo 10 MB y tener los encabezados exactos.
   - Solo se lee la primera fila durante esta validación. No se procesan productos aquí.

3. **Se guarda el archivo original.**
   - `ImportController@store` usa el disco local de Laravel y lo guarda bajo `imports/originals`.
   - El registro `imports.file_path` conserva la ruta para que los Jobs puedan abrirlo después.

4. **Se registra la importación.**
   - Modelo: `Import`.
   - Tabla: `imports`.
   - Se guarda nombre original, ruta, UUID y estado inicial `pendiente`.

5. **Se genera el UUID.**
   - `ImportController` utiliza `Str::uuid()`.
   - La respuesta muestra este UUID como `import_id`.

6. **Se encola el Job inicial.**
   - `PrepareImportJob::dispatch($import->id)` agrega la tarea a la cola `database`.
   - El controlador termina y devuelve HTTP 202. Aún no se han importado productos.

7. **El Worker toma el Job preparador.**
   - Comando: `php artisan queue:work database --stop-when-empty --tries=3 --timeout=60 --no-interaction`.
   - `PrepareImportJob@handle` cambia la importación a `procesando` y abre el archivo como stream.

8. **El archivo se divide en lotes.**
   - `PrepareImportJob` recorre el CSV progresivamente.
   - Cada 500 filas crea o actualiza un registro en `import_batches`.
   - Cada lote guarda rango de filas, total, estado e intentos.

9. **Se encola un Job por lote pendiente.**
   - El preparador despacha `ProcessImportBatchJob` para cada lote con estado `pendiente`.
   - No vuelve a encolar lotes ya `completada`.

10. **Cada Job de lote procesa sus filas.**
    - `ProcessImportBatchJob` abre el mismo archivo, avanza hasta el rango de su lote y mantiene solamente las filas de ese bloque en memoria.
    - Para cada fila valida SKU, nombre, precio y stock.

11. **Los productos válidos se guardan.**
    - Modelo: `Product`.
    - Tabla: `products`.
    - `updateOrCreate` busca por `sku`: si existe, lo actualiza; si no, lo crea.

12. **Los inválidos se registran sin detener el lote.**
    - Modelo: `RejectedRecord`.
    - Tabla: `rejected_records`.
    - Se guardan número de fila, datos originales y errores de validación.

13. **Se actualizan progreso y estados.**
    - El Job actualiza los contadores del lote y de la importación dentro de una transacción.
    - Si ya no hay lotes pendientes o procesando, la importación pasa a `completada`.

14. **Se guarda una notificación.**
    - Tabla: `import_notifications`.
    - Cuando termina bien se crea una notificación `completed`; si falla definitivamente, una `failed`.

15. **El usuario consulta o descarga resultados.**
    - `GET /api/imports/{uuid}` muestra progreso.
    - `GET /api/imports/{uuid}/rejected` descarga el CSV de errores.
    - `GET /api/imports/{uuid}/notifications` muestra notificaciones.

## 3. Archivos principales

### `app/Http/Controllers/ImportController.php`

Es la puerta de entrada de la API.

| Método | Cuándo se ejecuta | Función |
|---|---|---|
| `store()` | `POST /api/imports` | Guarda el archivo, crea la importación y despacha el Job preparador. |
| `show()` | `GET /api/imports/{uuid}` | Devuelve estado, contadores y porcentaje. |
| `retry()` | `POST /api/imports/{uuid}/retry` | Solo permite recuperar importaciones `fallida`, reactiva lotes fallidos y despacha el preparador. |
| `rejected()` | `GET /api/imports/{uuid}/rejected` | Descarga el CSV de filas rechazadas usando un cursor. |
| `notifications()` | `GET /api/imports/{uuid}/notifications` | Devuelve notificaciones persistentes de esa importación. |

Sin este archivo no existirían los endpoints que Postman consume.

### `app/Http/Requests/StoreImportRequest.php`

Centraliza la validación antes de entrar al controlador. Sus métodos importantes son:

- `rules()`: exige el archivo, extensión `.csv` y máximo 10 MB.
- `withValidator()`: lee solo la cabecera y exige `sku,name,description,price,stock`.
- `failedValidation()`: devuelve errores JSON HTTP 422 en español.

Sin esta clase podrían guardarse archivos de formato incorrecto y los Jobs fallarían más tarde.

### `app/Jobs/PrepareImportJob.php`

Prepara una importación fuera de la petición HTTP.

- Usa `ShouldQueue`, por lo que Laravel puede enviarlo a la cola.
- Tiene `tries = 3`, `backoff = 10` y `timeout = 60`.
- Lee el CSV por stream, crea lotes de 500 y actualiza `total_records`.
- Solo despacha Jobs de lotes pendientes.
- Su método `failed()` deja la importación como `fallida` y registra una notificación.

Sin este Job, el controlador tendría que dividir el archivo y bloquearía la respuesta HTTP.

### `app/Jobs/ProcessImportBatchJob.php`

Procesa un solo lote.

- `middleware()` configura `WithoutOverlapping` para que el mismo lote no se ejecute al mismo tiempo en dos Workers.
- `handle()` lee el rango de filas del lote, valida cada registro, guarda productos o rechazos y actualiza contadores.
- `failed()` cambia lote e importación a `fallida` y guarda una notificación.
- Usa una transacción y `lockForUpdate()` para proteger los cambios de contadores y estados.

Sin este Job se perdería la separación en lotes, el control de memoria y la tolerancia a filas inválidas.

### Modelos

| Archivo | Para qué sirve |
|---|---|
| `app/Models/Import.php` | Define estados, contadores, relaciones y `progressPercentage()`. |
| `app/Models/ImportBatch.php` | Representa un bloque, su rango de filas, estado, intentos y contadores. |
| `app/Models/Product.php` | Representa un producto; el SKU es único. |
| `app/Models/RejectedRecord.php` | Guarda una fila inválida, sus datos originales y errores. |
| `app/Models/ImportNotification.php` | Guarda eventos `completed` o `failed` relacionados con una importación. |

### `routes/api.php`

Registra exactamente estas cinco rutas:

```text
POST /api/imports
GET  /api/imports/{uuid}
POST /api/imports/{uuid}/retry
GET  /api/imports/{uuid}/rejected
GET  /api/imports/{uuid}/notifications
```

Si una ruta no estuviera aquí, Postman recibiría HTTP 404 aunque el método exista en el controlador.

### Migraciones importantes

- `create_imports_table`: UUID, estados, rutas, contadores y fechas.
- `create_import_batches_table`: lotes y clave única `import_id + batch_number`.
- `create_products_table`: SKU único y datos de producto.
- `create_rejected_records_table`: fila original, JSON de datos y JSON de errores; una fila no se repite dentro de la misma importación.
- `create_import_notifications_table`: notificaciones persistentes.
- `create_jobs_table`: tablas estándar `jobs`, `job_batches` y `failed_jobs`.

## 4. Base de datos y relaciones

| Tabla | Qué guarda | Relación principal |
|---|---|---|
| `imports` | Una solicitud de importación, UUID, estado y contadores. | Tiene muchos lotes, productos, rechazados y notificaciones. |
| `import_batches` | Un bloque de hasta 500 filas. | Pertenece a una importación. |
| `products` | Productos válidos. | Puede pertenecer a la última importación que lo creó o actualizó. |
| `rejected_records` | Filas inválidas y sus errores. | Pertenece a una importación y a un lote. |
| `import_notifications` | Avisos `completed` o `failed`. | Pertenece a una importación. |
| `jobs` | Jobs que todavía deben ejecutar los Workers. | Infraestructura de la cola `database`. |
| `job_batches` | Infraestructura estándar de Laravel para `Bus::batch`. | Existe por la migración estándar; este proyecto usa su propia tabla `import_batches` para los bloques CSV. |
| `failed_jobs` | Información técnica de un Job que agotó sus intentos. | Infraestructura de recuperación y diagnóstico. |

En phpMyAdmin, las tablas más útiles para observar el proceso son `imports`, `import_batches`, `products`, `rejected_records`, `import_notifications`, `jobs` y `failed_jobs`.

Ejemplo: una importación de 1,000 filas crea un registro en `imports` y normalmente dos registros en `import_batches`. Si hay tres filas inválidas, `rejected_records` tendrá tres filas y el contador `imports.rejected_records` será 3.

## 5. Conceptos para explicar al profesor

| Tema | Forma sencilla de explicarlo con este proyecto |
|---|---|
| Asincronía | Postman recibe el UUID antes de que se procesen todos los productos. El Worker realiza el trabajo después. |
| Lotes | Un archivo grande se divide en grupos de 500 para no consumir memoria innecesaria. |
| Validación de registros | Cada fila valida SKU, nombre, precio y stock. Una fila mala se registra como rechazo y las demás continúan. |
| Reintentos automáticos | Cada Job tiene hasta 3 intentos y espera 10 segundos antes de volver a intentarlo. |
| Reintento manual | Solo una importación `fallida` puede reactivarse con `POST /retry`. No se reencolan lotes completados. |
| Idempotencia | `updateOrCreate` por SKU evita duplicar productos; el rechazo es único por importación y fila. |
| Transacción | Agrupa cambios del lote: si algo falla dentro de ella, no quedan contadores a medias. |
| Lock | `lockForUpdate` y `WithoutOverlapping` evitan que dos Workers actualicen el mismo lote al mismo tiempo. |
| Progreso persistente | Los contadores viven en MySQL, no solo en memoria del Worker. Por eso sobreviven a un reinicio. |
| Manejo de errores | Al agotarse intentos, los callbacks `failed()` guardan estado `fallida`, mensaje y notificación. |
| Notificaciones | Son filas en `import_notifications`, no correos externos. |

## 6. Volver a ejecutar el proyecto otro día

### Terminal 1: Laravel

1. Abra VS Code en:

   ```text
   .\03_COLAS_JOBS\importaciones-api
   ```

2. Abra XAMPP y encienda MySQL.
3. Abra una terminal de PowerShell en esa carpeta.
4. Compruebe las migraciones sin modificar datos:

   ```powershell
   php artisan migrate:status --no-interaction
   ```

5. Inicie la API:

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

6. Compruebe en el navegador o Postman:

   ```text
   http://127.0.0.1:8000/up
   ```

   Debe responder correctamente.

### Terminal 2: Worker

En otra terminal, dentro de la misma carpeta, ejecute:

```powershell
php artisan queue:work database --stop-when-empty --tries=3 --timeout=60 --no-interaction
```

Este Worker termina solo cuando no quedan Jobs disponibles. Si carga un archivo después de que termine, vuelva a ejecutar el mismo comando.

### Al terminar

- Presione `Ctrl + C` en la terminal de Laravel si sigue ejecutándose.
- El Worker termina solo con `--stop-when-empty`; si aún está abierto, use `Ctrl + C`.
- Puede cerrar Postman, VS Code y XAMPP Control Panel cuando ya no vaya a usar el proyecto.
- No ejecute `migrate:fresh`, `db:wipe` ni comandos de limpieza para una demostración normal.

## 7. Pruebas prácticas con Postman

Use `Accept: application/json` en las peticiones. La URL base es `http://127.0.0.1:8000/api`.

### CSV pequeño recomendado

Cambie `TU_IDENTIFICADOR` por una palabra o número que no haya usado antes.

```csv
sku,name,description,price,stock
ESTUDIO-TU_IDENTIFICADOR-001,Mouse,Mouse de prueba,25.50,10
ESTUDIO-TU_IDENTIFICADOR-INVALID,Teclado,Precio incorrecto,precio-invalido,3
```

### Pruebas

| Prueba | Método y URL | Body / preparación | Resultado esperado y qué demuestra |
|---|---|---|---|
| Carga válida con un rechazo | `POST /imports` | `form-data`, campo File llamado `file`, CSV pequeño. | HTTP 202 con `import_id`. Demuestra recepción, UUID y Job encolado. |
| Procesar Jobs | No es HTTP. | Ejecute el Worker en Terminal 2. | El Worker muestra `PrepareImportJob` y `ProcessImportBatchJob`. Demuestra ejecución real en cola. |
| Progreso | `GET /imports/{uuid}` | Reemplace UUID. | Estado, contadores y porcentaje. Al terminar: 2 procesados, 1 exitoso y 1 rechazado. |
| Rechazados | `GET /imports/{uuid}/rejected` | Use una importación con fila inválida. | Descarga CSV con número de fila, SKU, datos y error. |
| Notificaciones | `GET /imports/{uuid}/notifications` | Use UUID completado. | Notificación `completed`. |
| Encabezados incorrectos | `POST /imports` | CSV con encabezado distinto. | HTTP 422; demuestra validación inicial. |
| UUID inexistente | `GET /imports/00000000-0000-0000-0000-000000000000` | Sin body. | HTTP 404; demuestra consulta segura. |
| Reintento inválido | `POST /imports/{uuid-completada}/retry` | Sin body. | HTTP 409; demuestra que no se reintenta una importación completada. |
| Reintento de fallo | `POST /imports/{uuid-fallida}/retry` | Solo use UUID con estado `fallida`. Inicie luego el Worker. | HTTP 202; al finalizar, estado `completada`. Demuestra recuperación sin repetir lotes completados. |

Para la carga use `Body > form-data`, seleccione tipo **File** en el campo `file`; Postman establece el encabezado `multipart/form-data` automáticamente.

## 8. Preguntas probables del profesor

1. **¿Qué es un Job?**  
   Es una clase que representa una tarea que Laravel ejecuta después mediante un Worker. Aquí un Job prepara la importación y otro procesa cada lote.

2. **¿Por qué usaste colas?**  
   Para que la API responda rápido y no tenga que procesar miles de productos dentro de una petición HTTP.

3. **¿Qué es un Worker?**  
   Es el proceso que ejecuta `php artisan queue:work` y toma Jobs de la tabla `jobs`.

4. **¿Qué pasa si una fila es inválida?**  
   Se guarda en `rejected_records` con sus errores, pero las demás filas del lote continúan.

5. **¿Cómo evitas productos duplicados?**  
   El SKU es único y `updateOrCreate` busca ese SKU antes de crear o actualizar el producto.

6. **¿Cómo sabes que una importación terminó?**  
   La tabla `imports` queda con estado `completada`, los contadores terminan y el progreso llega a 100 %.

7. **¿Para qué sirve el UUID?**  
   Es el identificador público que entrega la API para consultar una importación sin usar el ID interno.

8. **¿Qué ocurre si se detiene el Worker?**  
   Los estados, lotes y Jobs están en MySQL. Al iniciar otro Worker, puede continuar con los Jobs pendientes.

9. **¿Qué son los lotes de 500?**  
   Son grupos pequeños de filas que limitan el uso de memoria y permiten seguir el progreso por partes.

10. **¿Qué sucede si un Job falla definitivamente?**  
    La importación o el lote queda `fallida`, se registra el detalle técnico en `failed_jobs` y se guarda una notificación `failed`.

11. **¿Cómo funciona el reintento manual?**  
    El endpoint solo acepta importaciones fallidas, reactiva sus lotes fallidos y vuelve a despachar el Job preparador.

12. **¿Qué protege la consistencia de los contadores?**  
    Las transacciones y locks evitan que dos procesos actualicen el mismo lote y la misma importación al mismo tiempo.

13. **¿Por qué el reporte de errores no consume mucha memoria?**  
    Usa `cursor()`, que obtiene rechazados uno por uno desde la base de datos.

## 9. Orden recomendado para estudiar

1. Secciones 1 y 2 para entender la historia completa.
2. Sección 5 para responder preguntas técnicas con palabras sencillas.
3. Sección 7 para practicar la demostración en Postman.
4. Sección 3 si quieres relacionar la explicación con cada archivo PHP.
5. Sección 4 para revisar las tablas en phpMyAdmin.

La guía de comandos y pruebas detalladas también está disponible en `PRUEBAS_POSTMAN.md`.


