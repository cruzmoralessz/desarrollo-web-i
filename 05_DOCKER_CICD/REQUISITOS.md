# Trabajo 5 — Despliegue automatizado con Docker y CI/CD

**Estado: pendiente**

## Objetivo

Contenerizar una aplicación backend Laravel y crear un proceso de integración y despliegue continuo. Docker administrará los servicios y GitHub Actions automatizará pruebas, construcción de imágenes y despliegue a un servidor de pruebas.

## Qué pide el profesor

### 1. Contenedores y entorno local

- Crear un `Dockerfile` para ejecutar Laravel.
- Configurar `Docker Compose` para administrar los servicios.
- Contenerizar Laravel, Nginx y MySQL.
- Configurar volúmenes para conservar los datos de MySQL.
- Usar variables de entorno para la configuración.
- Permitir iniciar el entorno local mediante Docker Compose.

### 2. Integración continua (CI)

- Crear un pipeline con GitHub Actions.
- Ejecutar pruebas automáticamente al crear o actualizar un Pull Request.
- Comprobar calidad y formato del código.
- Impedir que continúe el proceso cuando fallen las pruebas.

### 3. Construcción y publicación de imágenes

- Al integrar cambios a la rama principal, construir una imagen Docker.
- Publicar la imagen en GitHub Container Registry (GHCR) o Docker Hub.
- Identificar cada imagen con una versión o el identificador del commit.

### 4. Despliegue continuo (CD)

- Crear un pipeline para desplegar en un servidor de pruebas.
- Actualizar los contenedores utilizando las imágenes ya publicadas.
- Ejecutar las migraciones de forma controlada.
- Comprobar la aplicación mediante un endpoint `/health`.
- Registrar resultados de las ejecuciones de CI/CD.
- Permitir regresar a una versión anterior cuando el despliegue falle.

## Reglas obligatorias

1. Los servicios indicados deben ejecutarse mediante contenedores Docker.
2. Un entorno nuevo debe poder levantar la aplicación sin configuraciones manuales complejas.
3. No guardar credenciales ni contraseñas directamente en el repositorio o en las imágenes.
4. Cada Pull Request debe ejecutar las pruebas automáticamente.
5. Si las pruebas fallan, no se debe permitir el despliegue.
6. Las imágenes deben tener etiquetas de versión o identificadores de commit.
7. El servidor debe usar imágenes construidas y publicadas previamente; no debe reconstruir el proyecto durante el despliegue.
8. Los datos de MySQL deben conservarse aunque se eliminen o reinicien los contenedores.
9. Las migraciones deben ejecutarse de manera controlada para evitar pérdida de información.
10. Antes de actualizar la aplicación debe existir un respaldo de la base de datos.
11. Después del despliegue se debe verificar que la aplicación responda correctamente.
12. Si el despliegue falla, debe poder restaurarse una versión anterior compatible. También se debe considerar la compatibilidad o recuperación cuando una migración cambie datos.
13. El despliegue automático solo debe ejecutarse desde una rama autorizada.

## Escenario que debe poder demostrarse

1. Un desarrollador modifica una funcionalidad y crea un Pull Request hacia la rama principal.
2. GitHub Actions ejecuta pruebas y validaciones.
3. Si todo pasa, se permite integrar el cambio.
4. Al integrar, se construye una nueva imagen Docker y se publica en un registro.
5. El pipeline de CD despliega esa imagen en el servidor de pruebas.
6. Se ejecutan las migraciones y se comprueba `/health`.
7. Si todo funciona, el despliegue queda como exitoso.
8. Si ocurre un error, se restaura una versión anterior compatible y se registra el fallo.

## Lista de comprobación de entrega

- [ ] `Dockerfile` funcional para Laravel.
- [ ] Docker Compose con Laravel, Nginx y MySQL.
- [ ] Volúmenes persistentes y variables de entorno.
- [ ] Inicio del entorno local con Docker Compose.
- [ ] Secretos fuera del repositorio y de las imágenes.
- [ ] Pipeline CI de GitHub Actions para Pull Requests.
- [ ] Ejecución de pruebas y validaciones de calidad/formato.
- [ ] Bloqueo del despliegue cuando hay fallos.
- [ ] Construcción de imagen al integrar en la rama autorizada.
- [ ] Publicación en GHCR o Docker Hub con etiqueta identificable.
- [ ] Pipeline CD hacia un servidor de pruebas.
- [ ] Despliegue usando la imagen publicada, sin reconstruir allí.
- [ ] Respaldo de base de datos y migraciones controladas.
- [ ] Verificación posterior mediante `/health`.
- [ ] Registro del resultado del pipeline.
- [ ] Mecanismo de rollback y consideración de compatibilidad de migraciones.
- [ ] Pruebas y resultados documentados en `AVANCE.md`.

## Decisiones que todavía deben tomarse durante el desarrollo

El enunciado permite publicar imágenes en GHCR o Docker Hub y no especifica los detalles del servidor de pruebas. No asumir una opción hasta revisar el repositorio, los recursos disponibles y lo que el profesor espera demostrar.

## Resultado esperado

Un flujo donde cada cambio pase por pruebas automáticas, se convierta en una imagen versionada y pueda desplegarse en un servidor de pruebas con respaldo, verificación y posibilidad de volver a una versión anterior.
