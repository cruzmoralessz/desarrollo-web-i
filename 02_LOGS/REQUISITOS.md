# Trabajo 2 — Sistema de monitoreo y registro de eventos (Logging & Monitoring)

**Estado: pendiente**

## Objetivo

Desarrollar un backend en Laravel que registre automáticamente lo que sucede en la aplicación, permita detectar errores y ofrezca información para revisar el rendimiento y el estado de los servicios.

## Qué pide el profesor

### 1. Registro automático de solicitudes

- Registrar cada solicitud HTTP mediante **Middleware**.
- Guardar método, endpoint, código de respuesta, duración y fecha.
- Medir el tiempo de respuesta e identificar solicitudes que superen un límite configurable.
- Asignar un identificador único a cada solicitud para relacionar todos sus eventos.
- Identificar al usuario responsable cuando esté autenticado.

### 2. Registro de eventos y errores

- Manejar niveles `DEBUG`, `INFO`, `WARNING`, `ERROR` y `CRITICAL`.
- Registrar excepciones y errores inesperados.
- Registrar eventos importantes, como intentos de inicio de sesión fallidos, modificaciones y eliminaciones.
- Usar logs estructurados en formato JSON.
- Cada registro debe incluir fecha, severidad, mensaje y contexto del evento.

### 3. Consulta y monitoreo

- Crear endpoints para consultar y filtrar logs por fecha, nivel de severidad y tipo de evento.
- Crear `GET /health` para comprobar el estado del servidor y la conexión con la base de datos.
- Generar estadísticas de errores, cantidad de solicitudes y tiempos de respuesta.
- Generar alertas cuando haya errores críticos o errores recurrentes.
- Configurar rotación y eliminación automática de registros antiguos.

## Reglas obligatorias

1. El registro de solicitudes debe funcionar automáticamente mediante Middleware.
2. Los errores internos no deben exponer detalles sensibles al cliente.
3. No guardar contraseñas, tokens ni información sensible en los logs.
4. El identificador de solicitud debe permitir relacionar los registros del mismo flujo.
5. Un fallo al registrar logs no debe interrumpir el funcionamiento normal de la aplicación.
6. Los endpoints de monitoreo y consulta deben estar protegidos mediante autenticación y autorización.
7. Las alertas deben activarse al superar los umbrales configurados.
8. Se debe conservar información histórica para detectar patrones de fallos.

## Escenario que debe poder demostrarse

1. Un usuario realiza una solicitud y el Middleware registra sus datos y duración.
2. Durante la operación ocurre un error, por ejemplo, de base de datos.
3. Laravel registra la excepción como `ERROR` y la relaciona con el identificador de solicitud.
4. Si el error se repite varias veces en el periodo configurado, se genera una alerta.
5. Un administrador consulta los logs relacionados y analiza el problema.
6. Después de corregirlo, consulta `/health` para comprobar que el servicio funciona.

## Lista de comprobación de entrega

- [ ] Middleware de registro automático de solicitudes.
- [ ] Datos de solicitud, duración, fecha e identificador único.
- [ ] Niveles de severidad y logs JSON.
- [ ] Registro de excepciones y eventos importantes.
- [ ] Identificación del usuario cuando corresponda.
- [ ] Protección de datos sensibles.
- [ ] Endpoints de consulta y filtros.
- [ ] Endpoint `/health` con comprobación de base de datos.
- [ ] Detección de solicitudes lentas y estadísticas.
- [ ] Alertas por errores críticos o recurrentes.
- [ ] Rotación y limpieza de logs antiguos.
- [ ] Autenticación y autorización en endpoints de monitoreo.
- [ ] Pruebas realizadas y resultados documentados en `AVANCE.md`.

## Resultado esperado

Una aplicación que permita conocer qué solicitudes se reciben, cuánto tardan, qué errores ocurren, quién realizó una operación cuando corresponda y si el servicio y la base de datos están funcionando correctamente.
