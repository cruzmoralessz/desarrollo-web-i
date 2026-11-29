# Trabajo 3 — Procesamiento masivo de archivos con Queues y Jobs

**Estado: pendiente**

## Objetivo

Crear un backend en Laravel que reciba archivos CSV con miles de productos y los procese de manera **asíncrona**, usando Queues y Jobs. La solicitud HTTP debe terminar rápidamente, sin esperar a que se procese todo el archivo.

## Qué pide el profesor

### 1. Carga y registro de importaciones

- Permitir cargar archivos CSV con miles de registros de productos.
- Revisar el formato y la estructura del archivo antes de procesarlo.
- Registrar cada importación con un identificador único.
- Responder al usuario con ese identificador después de colocar el trabajo en la cola.

### 2. Procesamiento mediante colas

- Enviar el procesamiento a una cola mediante Jobs; no procesar todo el CSV dentro del controlador.
- Dividir archivos grandes en lotes o bloques pequeños.
- Ejecutar los Jobs mediante Queue Workers.
- Guardar los productos válidos en la base de datos.
- Detectar y registrar los registros inválidos sin detener toda la importación.

### 3. Seguimiento y recuperación

- Manejar los estados `pendiente`, `procesando`, `completada` y `fallida`.
- Crear un endpoint para consultar el progreso.
- Registrar cantidades procesadas, exitosas y fallidas.
- Configurar reintentos automáticos y manejo de excepciones.
- Guardar información de Jobs fallidos y permitir reintentar manualmente importaciones fallidas.
- Generar un archivo con los registros rechazados y sus errores.
- Notificar al usuario cuando termine el procesamiento.

## Reglas obligatorias

1. El procesamiento debe ejecutarse con Queues y Jobs, no directamente en el controlador.
2. La solicitud HTTP debe responder inmediatamente después de registrar la importación y enviarla a la cola.
3. Los Queue Workers deben ejecutar los Jobs.
4. Cada Job debe procesar una cantidad limitada de registros para controlar el consumo de memoria.
5. Un registro inválido no debe detener el procesamiento de los demás.
6. Los Jobs deben tener un límite de reintentos y manejo de errores.
7. La ejecución repetida de un Job no debe duplicar productos.
8. El progreso debe actualizarse conforme terminen los lotes.
9. Una importación solo se marca como completada cuando todos sus lotes terminan correctamente. Si un lote falla definitivamente, la importación debe reflejar el fallo.
10. El estado y los resultados deben conservarse aunque se reinicie el servidor o el trabajador de colas.

## Escenario que debe poder demostrarse

1. El usuario carga un CSV de ejemplo con 50,000 productos.
2. La API registra la importación y responde inmediatamente con su identificador.
3. Laravel distribuye los Jobs en la cola y los Queue Workers procesan los lotes.
4. Los registros incorrectos se identifican y se guardan como rechazados, sin cancelar los demás.
5. Un Job que falla temporalmente se vuelve a intentar.
6. El usuario consulta el endpoint de progreso.
7. Al finalizar, se guardan los productos válidos, se genera el archivo de errores y se notifica al usuario.

## Lista de comprobación de entrega

- [ ] Carga y validación inicial del CSV.
- [ ] Registro de importación con identificador único.
- [ ] Respuesta HTTP inmediata.
- [ ] Jobs, Queue y Queue Workers configurados.
- [ ] Procesamiento por lotes con límite de registros.
- [ ] Inserción de productos válidos y registro de rechazados.
- [ ] Prevención de duplicados al reintentar.
- [ ] Estados y progreso consultables mediante endpoint.
- [ ] Contadores de procesados, exitosos y fallidos.
- [ ] Reintentos, excepciones y registro de Jobs fallidos.
- [ ] Reintento manual de importaciones fallidas.
- [ ] Archivo de registros rechazados con sus errores.
- [ ] Notificación al finalizar.
- [ ] Persistencia del estado ante reinicios.
- [ ] Pruebas y resultados documentados en `AVANCE.md`.

## Resultado esperado

Una importación grande que no bloquee la API: el usuario recibe un identificador rápidamente, puede consultar el avance y obtiene al final los productos importados y un reporte de errores.
