# Desarrollo Web I

Repositorio académico de la materia **Desarrollo Web I**. Reúne las actividades del semestre en carpetas independientes para facilitar su revisión y compartir cada trabajo desde GitHub.

## Actividades

| Carpeta | Trabajo | Objetivo | Estado |
|---|---|---|---|
| [01_FORM_REQUESTS](01_FORM_REQUESTS/) | Registro de proveedores con Form Requests | Organizar validaciones y autorización de una API de proveedores mediante solicitudes de formulario. | Implementado, según bitácora |
| [02_LOGS](02_LOGS/) | Monitoreo y registro de eventos | Registrar solicitudes y eventos para consultar errores, rendimiento y estado del servicio. | Cierre técnico; faltan comprobaciones manuales |
| [03_COLAS_JOBS](03_COLAS_JOBS/) | Procesamiento masivo con colas y jobs | Recibir archivos CSV y procesar importaciones de forma asíncrona. | Implementado, según bitácora |
| [04_REDIS](04_REDIS/) | Reservación de boletos con Redis | Desarrollar una API de eventos y reservaciones con caché, reservas temporales y control de concurrencia. | **Pendiente de implementación** |
| [05_DOCKER_CICD](05_DOCKER_CICD/) | Despliegue con Docker y CI/CD | Contenerizar una aplicación y definir integración y despliegue continuos. | **Pendiente de implementación** |
| [06_PET_PROJECT](06_PET_PROJECT/) | Gestión de mascotas, relaciones y eventos | Practicar relaciones de Eloquent, migraciones, datos de prueba, eventos, listeners y jobs en Laravel. | Implementado, según documentación |

## Organización

Los trabajos 1, 2, 3 y 6 incluyen sus aplicaciones Laravel, archivos de dependencias y lockfiles. Los trabajos 4 y 5 contienen actualmente sus requisitos y bitácoras; todavía no incluyen implementaciones. Cada carpeta conserva sus guías y documentación.

Consulta el `README.md` o `README-PROYECTO.md` dentro de cada aplicación para sus instrucciones. Usa `.env.example` como referencia y crea un `.env` local antes de ejecutar Laravel; los `.env` locales no se comparten en este repositorio.
