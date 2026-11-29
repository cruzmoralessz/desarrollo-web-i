# Trabajo 4 — Sistema de reservación de boletos con Redis

**Estado: pendiente**

## Objetivo

Desarrollar un backend para administrar eventos y reservaciones de boletos de alta demanda. Redis debe ayudar a gestionar caché, reservas temporales, expiraciones y concurrencia, mientras la base de datos conserva las reservaciones confirmadas y permite recuperar un estado consistente.

## Qué pide el profesor

### 1. Eventos y disponibilidad

- Registrar eventos con fecha, lugar, capacidad y precio de los boletos.
- Consultar eventos y disponibilidad.
- Mantener un contador de boletos disponibles.
- Implementar caché con Redis para consultas frecuentes.

### 2. Reservas temporales y confirmación

- Permitir seleccionar y reservar boletos.
- Bloquear temporalmente cada boleto seleccionado durante **5 minutos**.
- Usar TTL de Redis para controlar la expiración.
- Consultar cuánto tiempo queda de una reserva temporal.
- Liberar el boleto cuando expire, si no existe una reserva confirmada.
- Permitir confirmar o cancelar reservaciones.
- Guardar permanentemente las reservaciones confirmadas en la base de datos.

### 3. Concurrencia y rendimiento

- Evitar que dos usuarios reserven simultáneamente el mismo boleto.
- Implementar locks distribuidos y operaciones atómicas de Redis.
- Invalidar o actualizar la caché cuando cambie la disponibilidad.
- Implementar Rate Limiting con Redis para evitar solicitudes excesivas.

## Reglas obligatorias

1. Redis debe utilizarse para caché, bloqueos temporales y control de concurrencia.
2. Cada boleto puede tener como máximo una reserva temporal activa.
3. La reserva temporal debe expirar automáticamente después de 5 minutos.
4. Al expirar, el boleto vuelve a estar disponible siempre que no tenga una reserva confirmada.
5. Los bloqueos deben usar operaciones atómicas y evitar condiciones de carrera.
6. La expiración de una clave Redis no puede ser el único mecanismo para decidir la disponibilidad: también se debe validar el estado de las reservaciones.
7. La base de datos debe impedir que un boleto se confirme más de una vez.
8. Para confirmar, se debe comprobar que la reserva temporal sigue vigente y pertenece al usuario que intenta confirmarla.
9. Las reservaciones confirmadas deben permanecer guardadas en la base de datos.
10. Si Redis se reinicia o pierde datos temporales, el sistema debe poder reconstruir un estado consistente usando la base de datos.
11. La caché debe actualizarse o invalidarse al cambiar la disponibilidad.
12. Se deben controlar las solicitudes excesivas y los intentos simultáneos.

## Escenario que debe poder demostrarse

1. Se registra un concierto con 1,000 boletos disponibles.
2. Cien usuarios intentan reservar boletos al mismo tiempo.
3. Dos usuarios intentan reservar el mismo boleto.
4. Redis permite que solo uno obtenga el bloqueo temporal; el otro recibe una respuesta de no disponibilidad.
5. El boleto queda bloqueado durante 5 minutos.
6. Si el primer usuario confirma a tiempo, la reserva queda guardada permanentemente.
7. Si no confirma, la reserva temporal expira y el boleto vuelve a estar disponible.
8. La caché y los contadores se actualizan para que las siguientes consultas muestren la disponibilidad correcta.

## Lista de comprobación de entrega

- [ ] Registro y consulta de eventos.
- [ ] Consulta de disponibilidad y contador de boletos.
- [ ] Caché de consultas mediante Redis.
- [ ] Reserva temporal de 5 minutos con TTL.
- [ ] Consulta del tiempo restante.
- [ ] Bloqueos distribuidos y operaciones atómicas.
- [ ] Protección contra dos reservas activas del mismo boleto.
- [ ] Confirmación asociada al usuario y persistida en base de datos.
- [ ] Restricción en base de datos contra confirmaciones duplicadas.
- [ ] Liberación al expirar y cancelación de reservas.
- [ ] Invalidación o actualización de caché.
- [ ] Recuperación de consistencia si Redis pierde datos.
- [ ] Rate Limiting.
- [ ] Pruebas de intentos simultáneos y resultados documentados en `AVANCE.md`.

## Resultado esperado

Un sistema que mantenga la disponibilidad correcta incluso con muchos usuarios intentando reservar al mismo tiempo, sin vender dos veces el mismo boleto y sin depender únicamente de Redis para conservar las reservaciones confirmadas.
