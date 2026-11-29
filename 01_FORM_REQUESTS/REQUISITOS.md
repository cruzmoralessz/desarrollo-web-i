# Trabajo 1 — Registro de proveedores con Form Requests

**Estado: terminado**

## Objetivo

Desarrollar una API backend en Laravel para registrar, consultar, editar y eliminar proveedores. Las reglas de validación y la autorización de estas operaciones deben estar organizadas en clases **Form Request**, no escritas directamente en el controlador.

## Qué pide el profesor

- Crear un CRUD de proveedores.
- Aceptar dos tipos de proveedor: persona física y persona moral.
- Validar los campos obligatorios según el tipo: persona física con nombre completo; persona moral con razón social y representante legal.
- Validar correo electrónico, RFC y teléfono.
- Evitar RFC y correos principales duplicados.
- Comprobar que la fecha de finalización del contrato no sea anterior a la fecha de inicio.
- Permitir varios contactos por proveedor y validar cada contacto mediante reglas anidadas. Cada contacto debe tener nombre, correo y teléfono válidos.
- Crear una regla de validación personalizada y mensajes de error en español.
- Separar las solicitudes de registro y actualización en distintos Form Requests.
- Devolver errores de validación en JSON, con HTTP `422` y errores asociados a cada campo.

## Reglas obligatorias de implementación

1. Las validaciones del CRUD deben estar en Form Requests, no en `SupplierController`.
2. El RFC debe validarse según el tipo de persona.
3. El correo principal y el RFC deben ser únicos. Al actualizar, el proveedor debe poder conservar sus propios valores actuales; para ello se debe excluir su ID de la regla de unicidad.
4. Los campos de los contactos se validan individualmente con reglas anidadas, por ejemplo `contacts.*.email`.
5. `authorize()` debe comprobar si el usuario tiene permiso para ejecutar la operación.
6. El controlador debe obtener los datos aprobados mediante `validated()` o `safe()`.
7. Las respuestas de validación para solicitudes JSON deben incluir el código `422` y los errores por campo.

## Cómo demostrarlo

- Registrar y consultar una persona física y una persona moral.
- Registrar un proveedor con más de un contacto.
- Intentar registrar RFC o correo principal repetidos.
- Enviar un tipo de persona sin sus campos obligatorios.
- Enviar contactos incompletos o con correo/teléfono incorrectos.
- Enviar una fecha final anterior a la inicial.
- Actualizar un proveedor conservando su RFC y correo.
- Comprobar el CRUD y que una solicitud sin permiso sea rechazada.

## Implementación ya realizada

Según `AVANCE.md`, este proyecto está terminado y se comprobó manualmente en Postman. Incluye:

- CRUD mediante `SupplierController` y rutas API.
- `StoreSupplierRequest` y `UpdateSupplierRequest`.
- Regla personalizada `ValidRfc`.
- Relación de un proveedor con varios contactos mediante Eloquent.
- Transacciones de base de datos al crear y actualizar proveedor y contactos.
- Autenticación con Laravel Sanctum y tokens Bearer.
- Gate `manage-suppliers` y campo `users.is_admin` para distinguir administrador y usuario normal.
- Pruebas de respuestas `200`, `201`, `401`, `403`, `404` y `422`.

## Límites y decisiones que se deben respetar al retomarlo

- `ValidRfc` comprueba estructura y longitud; no consulta al SAT ni confirma que el RFC exista.
- La actualización se probó con `PUT` y el cuerpo completo. No asumir que un `PATCH` parcial funciona.
- Al actualizar, si no se envía `contacts`, se conservan los contactos existentes. Si se envía el arreglo, se reemplazan; `contacts: []` elimina todos.
- No se configuró unicidad para los correos de los contactos.
- La autorización administrativa es una solución sencilla con `is_admin` y un Gate; no es un sistema completo de roles.
- El login valida sus campos directamente en `AuthController`; los Form Requests se utilizan para las operaciones de proveedores. Solo extraer un `LoginRequest` si se requiere expresamente.
- No ejecutar `php artisan migrate:fresh` para retomar la demostración: se deben conservar las tablas y los datos locales.

## Documentación relacionada

- `AVANCE.md`: implementación detallada, archivos principales, decisiones, instrucciones para repetir las pruebas y resultados confirmados.
- `00_INDICE_GENERAL.md`: estado global de los cinco trabajos.
