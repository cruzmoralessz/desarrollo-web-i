# Guía de Postman — Trabajo 3: Colas y Jobs

Esta guía permite demostrar la carga de un CSV, su procesamiento mediante colas y la consulta de resultados.

## 1. Preparar el entorno

1. Abra XAMPP y encienda **MySQL**.
2. Abra una terminal en:

   ```text
   .\03_COLAS_JOBS\importaciones-api
   ```

3. Inicie Laravel:

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

4. Abra otra terminal en la misma ruta e inicie un Worker limitado:

   ```powershell
   php artisan queue:work database --stop-when-empty --tries=3 --timeout=60 --no-interaction
   ```

   El Worker procesa los Jobs que existan y se detiene cuando la cola queda vacía. Para una demostración larga, vuelva a ejecutar el mismo comando si todavía hay Jobs pendientes.

La URL base es:

```text
http://127.0.0.1:8000/api
```

No se requiere autenticación.

## 2. Cargar un CSV

**Método:** `POST`  
**URL:** `http://127.0.0.1:8000/api/imports`

En Postman:

1. En **Headers**, agregue `Accept: application/json`.
2. En **Body**, seleccione `form-data`.
3. Cree el campo `file`, cambie su tipo a **File** y seleccione un CSV.

El encabezado debe ser exactamente:

```csv
sku,name,description,price,stock
```

Ejemplo pequeño:

```csv
sku,name,description,price,stock
POSTMAN-001,Mouse,Mouse optico,25.50,10
POSTMAN-INVALID,Teclado,Prueba,precio-invalido,3
```

**Respuesta esperada:** HTTP `202`.

```json
{
  "message": "Archivo recibido, importación registrada y procesamiento encolado.",
  "import_id": "uuid-de-la-importacion",
  "status": "pendiente"
}
```

Copie el valor de `import_id`. Es el UUID que se usa en las consultas siguientes.

La API valida extensión `.csv`, límite de 10 MB y encabezados. Si falla una validación, devuelve HTTP `422` con mensajes en español.

## 3. Consultar progreso

**Método:** `GET`  
**URL:** `http://127.0.0.1:8000/api/imports/{uuid}`

Reemplace `{uuid}` por el `import_id` recibido al cargar el archivo.

**Respuesta esperada mientras procesa:**

```json
{
  "uuid": "uuid-de-la-importacion",
  "status": "procesando",
  "total_records": 2,
  "processed_records": 0,
  "successful_products": 0,
  "rejected_records": 0,
  "progress_percentage": 0
}
```

Cuando el Worker termine, el estado debe ser `completada`, el porcentaje `100` y los contadores deben coincidir con las filas del archivo.

Esta prueba comprueba que la solicitud HTTP no procesa todo el archivo: el Worker es quien cambia los contadores.

## 4. Descargar registros rechazados

**Método:** `GET`  
**URL:** `http://127.0.0.1:8000/api/imports/{uuid}/rejected`

Use una importación que tenga filas inválidas. En Postman, use **Send and Download** para guardar el archivo descargado.

El CSV incluye estas columnas:

```text
numero_fila,sku,datos_originales,errores
```

Esta prueba comprueba que los registros inválidos no cancelan la importación y que sus errores se conservan.

Si no existen rechazos, la API responde HTTP `404` con:

```json
{
  "message": "La importación no contiene registros rechazados."
}
```

## 5. Consultar notificaciones

**Método:** `GET`  
**URL:** `http://127.0.0.1:8000/api/imports/{uuid}/notifications`

**Respuesta esperada al finalizar correctamente:**

```json
{
  "uuid": "uuid-de-la-importacion",
  "notifications": [
    {
      "type": "completed",
      "message": "La importación terminó correctamente."
    }
  ]
}
```

Esta prueba comprueba que la notificación se guarda en la base de datos, sin correo ni servicios externos.

## 6. Reintentar una importación fallida

**Método:** `POST`  
**URL:** `http://127.0.0.1:8000/api/imports/{uuid}/retry`

Use este endpoint únicamente si `GET /api/imports/{uuid}` muestra `"status": "fallida"`.

**Respuesta esperada:** HTTP `202`.

```json
{
  "message": "La importación fallida fue preparada para reintento.",
  "import_id": "uuid-de-la-importacion"
}
```

Después ejecute el Worker otra vez. Los lotes completados no se reencolan; solo se recuperan los lotes fallidos o pendientes.

Si intenta reintentar una importación `pendiente`, `procesando` o `completada`, la API responde HTTP `409`.

Después de que el Worker termine, consulte de nuevo:

```text
GET http://127.0.0.1:8000/api/imports/{uuid}
```

La importación debe pasar a `completada`. Consulte también `GET /api/imports/{uuid}/notifications`; una recuperación correcta conserva el evento anterior `failed` y agrega el evento `completed`.

## 7. Demostración masiva disponible

El archivo local generado para la comprobación de 50,000 filas está en:

```text
.\03_COLAS_JOBS\importaciones-api\storage\app\private\demo\products-50000.csv
```

Tiene 49,995 filas válidas y 5 filas con `precio-invalido`. Mide menos de 10 MB. Sus SKUs ya fueron importados en la demostración inicial, por lo que para repetir la prueba masiva conviene crear una copia con un prefijo SKU nuevo.

## 8. Pruebas de validación y errores

### CSV con encabezados incorrectos

**Método:** `POST`  
**URL:** `http://127.0.0.1:8000/api/imports`

Envíe un archivo `.csv` con un encabezado distinto, por ejemplo:

```csv
sku,name,price,stock
POSTMAN-ERROR,Producto,10.00,2
```

**Resultado esperado:** HTTP `422` y el mensaje:

```json
{
  "message": "Los datos enviados no son válidos."
}
```

En `errors.file` se indica que los encabezados requeridos son `sku,name,description,price,stock`.

### UUID inexistente

**Método:** `GET`  
**URL:** `http://127.0.0.1:8000/api/imports/00000000-0000-0000-0000-000000000000`

**Resultado esperado:** HTTP `404`.

```json
{
  "message": "No se encontró la importación solicitada."
}
```

### Reintento de una importación completada

**Método:** `POST`  
**URL:** `http://127.0.0.1:8000/api/imports/{uuid-completada}/retry`

**Resultado esperado:** HTTP `409`.

```json
{
  "message": "Solo se pueden reintentar importaciones fallidas."
}
```

## 9. Evidencia de cierre confirmada

La demostración real de 50,000 registros finalizó con 49,995 productos válidos, 5 rechazados, 100 bloques, progreso 100 % y cola vacía.

También se confirmó manualmente la recuperación de la importación de prueba `d52445b7-d4e1-4a61-9b60-d8c828a14e19`: el reintento devolvió HTTP `202`, el Worker procesó un producto válido, la importación terminó `completada` y las notificaciones conservaron `failed` y `completed`.

## 10. Detener Laravel y el Worker

- Si Laravel o el Worker están visibles en una terminal, presione `Ctrl + C` en cada terminal.
- Si el Worker se inició con `--stop-when-empty`, se detiene solo cuando no quedan Jobs.

No use `migrate:fresh`, `db:wipe` ni comandos de limpieza para cerrar la demostración.


