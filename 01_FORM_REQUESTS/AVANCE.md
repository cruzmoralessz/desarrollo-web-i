Bitácora final — Proyecto 1: Form Requests
Proyecto: 01_FORM_REQUESTS/proveedores-api
Estado: TERMINADO — CRUD, validaciones, autenticación con Sanctum, autorización de administradores y pruebas manuales de Postman completadas.
Última actualización: 8 de noviembre de 2026.
1. Objetivo del caso
Desarrollar una API backend en Laravel para registrar, consultar, editar y eliminar proveedores. Las validaciones se concentran en clases Form Request, en lugar de colocarse directamente en el controlador.
2. Requisitos del profesor: cumplimiento y cómo demostrarlo
Esta sección está basada en el apartado Form request del archivo original trabajos.md.
Requisito solicitado	Implementación	Cómo demostrarlo
Registrar, consultar, editar y eliminar proveedores	SupplierController y Route::apiResource	POST, GET, PUT y DELETE en Postman.
Personas físicas y morales	Campo person_type con valores individual y company	Registrar un ejemplo de cada tipo.
Campos obligatorios según el tipo	required_if y prohibited_if en StoreSupplierRequest	Enviar persona moral sin razón social/representante y persona física sin nombre completo; debe responder 422.
Validar correo, RFC y teléfono	Reglas email, regex y regla personalizada ValidRfc	Enviar un correo o teléfono mal formado y un RFC con estructura incorrecta; debe responder 422.
Evitar registros duplicados	Rule::unique para RFC y correo principal; índices únicos en la base de datos	Repetir un RFC o correo ya registrado; debe responder 422.
Validar fechas del contrato	after_or_equal:contract_start_date en la fecha final	Enviar fecha final anterior al inicio; debe responder 422.
Permitir varios contactos por proveedor	Relación Supplier hasMany SupplierContact y createMany()	Registrar un proveedor con dos o más elementos en contacts y consultarlo.
Validar arreglos de contactos con reglas anidadas	Reglas contacts.*.name, contacts.*.email y contacts.*.phone	Enviar contacto con correo/teléfono incorrectos o faltantes; debe responder 422 por campo.
Regla de validación personalizada	app/Rules/ValidRfc.php	Revisar que ValidRfc se aplique en ambos Form Requests; para una prueba negativa, enviar RFC cuya longitud no corresponda al tipo.
Mensajes personalizados en español	messages() y attributes() en StoreSupplierRequest	Provocar un error de validación y revisar message y errors en JSON.
Validaciones condicionales	Reglas según person_type	Comparar campos requeridos/prohibidos en persona física y moral.
Requests separados para registro y actualización	StoreSupplierRequest y UpdateSupplierRequest	Revisar las clases y usar POST frente a PUT.
Validaciones fuera del controlador	Reglas en Form Requests	Revisar SupplierController: recibe un Form Request y usa datos validados; no define reglas allí.
RFC según tipo de proveedor	ValidRfc recibe person_type y aplica patrón distinto	Persona física: 13 caracteres con estructura correspondiente; moral: 12. Un patrón que no corresponda debe fallar.
Correo principal único	Rule::unique('suppliers', 'email')	Enviar un correo principal ya usado; debe responder 422.
Actualizar conservando RFC y correo actuales	Rule::unique()->ignore($supplierId)	Actualizar un proveedor sin cambiar su RFC ni correo; debe responder 200.
Nombre, correo y teléfono en cada contacto	Los tres campos se validan como required; correo y teléfono también revisan formato	Enviar un contacto con solo nombre; debe responder 422 en contacts.0.email y contacts.0.phone.
Persona moral con razón social y representante legal	business_name y legal_representative_name requeridos para company	Enviar persona moral sin esos campos; debe responder 422.
Persona física con nombre completo	full_name requerido para individual	Enviar persona física sin full_name; debe responder 422.
Respuesta JSON 422 y errores por campo	Comportamiento automático de Form Requests para solicitudes JSON	Enviar datos inválidos con Accept: application/json; revisar código 422 y objeto errors.
Usar authorize() para determinar permisos	authorize() en ambos Form Requests consulta el permiso manage-suppliers del usuario autenticado; el permiso se define con un Gate y se protege con Sanctum.	Revisar StoreSupplierRequest y UpdateSupplierRequest; probar sin token (401), con usuario normal (403) y con administrador (200).
Autenticar solicitudes de API	Laravel Sanctum con tokens personales (HasApiTokens y auth:sanctum).	POST /api/login devuelve un token; enviarlo como Bearer para acceder a rutas protegidas.
Restringir la administración a usuarios autorizados	Campo users.is_admin y Gate manage-suppliers; solo administradores pasan la autorización.	Iniciar sesión como usuario normal y probar GET /api/suppliers; debe responder 403.
Revocar el token de la sesión	POST /api/logout elimina el token actual.	Cerrar sesión y volver a usar el mismo token; debe responder 401.
Obtener datos con validated() o safe()	Se usan en SupplierController	Revisar store() y update(); no se usa directamente todo el cuerpo sin validar.


Resultado: los requisitos funcionales del caso están implementados. Las reglas del CRUD de proveedores están concentradas en Form Requests y authorize() comprueba ahora un permiso real. También se agregó autenticación con Sanctum para poder demostrar la diferencia entre una solicitud sin autenticar, un usuario autenticado sin permisos y un administrador. Las pruebas confirmadas se detallan en la sección 7.
3. Entorno y ubicación
- Sistema: Windows.
- PHP 8.2.12 (XAMPP).
- Composer 2.10.3.
- Laravel Framework 12.71.0.
- VS Code, Postman y MySQL de XAMPP.
- Carpeta general: ..
- Proyecto: .\01_FORM_REQUESTS\proveedores-api.
- Base de datos: proveedores_db.
Configuración local de conexión utilizada en .env (no incluir el archivo .env en entregas públicas ni en Git):
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=proveedores_db
DB_USERNAME=root
DB_PASSWORD=
4. Estructura implementada
Base de datos
- suppliers: datos principales del proveedor: tipo de persona, RFC, nombre o razón social, representante legal, correo, teléfono y fechas del contrato.
- supplier_contacts: contactos vinculados mediante supplier_id, clave foránea con eliminación en cascada.
Modelos y relación
- Supplier: modelo con $fillable y relación contacts(): HasMany.
- SupplierContact: modelo con $fillable y relación supplier(): BelongsTo.
Validación
- StoreSupplierRequest: reglas para crear, condiciones según tipo de persona, reglas anidadas de contactos, mensajes y nombres de atributos en español. Normaliza el RFC a mayúsculas y elimina espacios al inicio/final.
- UpdateSupplierRequest: request separado que reutiliza reglas de creación y modifica la unicidad para ignorar el proveedor actual.
- ValidRfc: regla personalizada que comprueba la estructura y longitud del RFC según el tipo de persona.
Controlador y rutas
- SupplierController: métodos index, store, show, update y destroy.
- store() y update() utilizan DB::transaction() para agrupar los cambios del proveedor y sus contactos.
- El controlador toma los datos mediante validated() o safe().
- Las rutas del CRUD se registran con Route::apiResource en routes/api.php.
- Laravel 12 tiene registrada la ruta API en bootstrap/app.php.
Autenticación y autorización agregadas
- Se instaló Laravel Sanctum mediante php artisan install:api; se ejecutó la migración create_personal_access_tokens_table.
- Se agregó la columna booleana is_admin a users, con valor predeterminado false.
- El modelo User utiliza el trait HasApiTokens y convierte is_admin a booleano mediante casts().
- AuthController contiene login() para comprobar credenciales y entregar un token, y logout() para revocar el token actual.
- AppServiceProvider registra el Gate manage-suppliers, que permite la operación únicamente cuando is_admin es verdadero.
- StoreSupplierRequest::authorize() y UpdateSupplierRequest::authorize() consultan ese permiso mediante $this->user()?->can('manage-suppliers') ?? false.
- En routes/api.php, /api/login es público; /api/logout requiere auth:sanctum; el CRUD de proveedores requiere auth:sanctum y can:manage-suppliers.
- Se crearon localmente dos usuarios de prueba: admin@proveedores.test (administrador) y usuario@proveedores.test (usuario normal). Las contraseñas de prueba no se documentan ni se deben subir al repositorio.
5. Decisiones y límites que conviene explicar
1. RFC: ValidRfc comprueba el patrón/longitud según persona física o moral. No consulta al SAT ni confirma que el RFC exista.
2. Autorización: authorize() ya no devuelve siempre true. Comprueba el Gate manage-suppliers del usuario autenticado. Sanctum identifica al usuario mediante un token Bearer; is_admin determina si puede administrar proveedores. La ruta también utiliza los middleware auth:sanctum y can:manage-suppliers, por lo que la solicitud queda protegida en dos niveles.
3. Actualización: el UpdateSupplierRequest hereda los campos principales obligatorios del request de registro. Por eso el flujo probado es PUT con el cuerpo completo; no asumir que un PATCH parcial funcionará.
4. Contactos al actualizar: si no se incluye contacts, los contactos actuales se conservan. Si se incluye el arreglo, se eliminan los anteriores y se crean los nuevos. contacts: [] elimina todos. Al recrearlos, los IDs de contacto cambian.
5. Unicidad: RFC y correo principal son únicos en proveedores. No se configuró unicidad para los correos de contactos.
6. Datos de contacto: en StoreSupplierRequest, nombre, correo y teléfono de cada contacto son obligatorios. El correo debe tener formato válido y el teléfono debe cumplir la expresión regular.
7. Alcance de la autenticación: se implementó un control sencillo de administrador mediante is_admin, no un sistema completo de roles, registro público o recuperación de contraseñas. Los usuarios de demostración se crean localmente con Tinker.
8. Validación del inicio de sesión: AuthController@login valida los campos de acceso con $request->validate(). Las validaciones del proveedor y de sus contactos continúan en StoreSupplierRequest y UpdateSupplierRequest; SupplierController no contiene reglas de validación del CRUD. Si el profesor interpreta que incluso el formulario de login debe usar Form Request, se puede extraer después un LoginRequest separado.
6. Corrección importante durante el desarrollo
El arreglo de contactos sí llegaba desde Postman como application/json. El error se debía a la regla incorrecta array:name,email,phone colocada en el arreglo raíz. Se corrigió a:
'contacts' => ['sometimes', 'array'],
Las reglas se aplican a cada elemento mediante contacts.*.name, contacts.*.email y contacts.*.phone.

Al finalizar, correo y teléfono de cada contacto se cambiaron de nullable a required, para cumplir con el requisito del profesor.
7. Pruebas manuales realizadas en Postman
El usuario confirmó que las pruebas siguientes se ejecutaron correctamente. Los códigos indicados son los resultados observados durante la revisión. Después de agregar Sanctum, las pruebas CRUD y de validación (1–12) se ejecutan con el Bearer Token del administrador; la prueba 13 verifica deliberadamente el acceso sin token.
#	Solicitud	Qué comprueba	Resultado
1	GET /api/suppliers	Listado de proveedores con contactos relacionados	200 OK
2	POST /api/suppliers — persona física con dos contactos	Registro y arreglo de contactos	201 Created
3	POST /api/suppliers — persona moral con razón social, representante y contacto	Registro condicional de persona moral	201 Created
4	GET /api/suppliers/{id}	Consulta individual del proveedor y sus contactos	200 OK
5	POST /api/suppliers con RFC y correo principal ya existentes	Unicidad del RFC y correo	422 Unprocessable Entity
6	POST /api/suppliers como persona moral sin razón social ni representante	Campos condicionales obligatorios	422 Unprocessable Entity
7	POST /api/suppliers con correo y teléfono de contacto mal formados	Validación anidada de formato	422 Unprocessable Entity
8	POST /api/suppliers con contacto que solo incluye nombre	Correo y teléfono de contacto obligatorios	422 Unprocessable Entity; errores en contacts.0.email y contacts.0.phone
9	POST /api/suppliers con fecha final anterior a la inicial	Regla de fechas	422 Unprocessable Entity
10	PUT /api/suppliers/{id} conservando RFC/correo y modificando otros datos	unique()->ignore() y actualización; se comprobó reemplazo de contactos enviados	200 OK
11	DELETE /api/suppliers/{id}	Eliminación de proveedor	200 OK
12	GET /api/suppliers/{id} después de eliminarlo	Confirmar que el recurso ya no existe	404 Not Found
13	GET /api/suppliers sin token	Bloqueo de solicitudes no autenticadas	401 Unauthorized
14	POST /api/login con cuenta administradora	Inicio de sesión y emisión de token Sanctum	200 OK
15	GET /api/suppliers con Bearer Token de administrador	Acceso permitido al usuario autorizado	200 OK
16	POST /api/login con cuenta de usuario normal	Inicio de sesión de un usuario sin permisos administrativos	200 OK
17	GET /api/suppliers con Bearer Token de usuario normal	Denegación por falta del permiso manage-suppliers	403 Forbidden
18	POST /api/logout con token de administrador	Revocación del token actual	200 OK
19	GET /api/suppliers reutilizando el token revocado	Confirmar que el token ya no autentica	401 Unauthorized


Cómo repetir la demostración en Postman
Preparación
1. Encender Apache y MySQL desde XAMPP.
2. Abrir una terminal en la carpeta proveedores-api.
3. Ejecutar php artisan serve y dejar la terminal abierta.
4. Para solicitudes JSON, agregar el header Accept: application/json y seleccionar Body > raw > JSON.
5. Las rutas /api/suppliers ahora requieren un token de administrador. No intentes registrar o consultar proveedores sin iniciar sesión.
Antes de la primera demostración: comprobar que existan los dos usuarios locales

En la base de datos actual ya se crearon con Tinker. Si se prepara una copia limpia del proyecto y no existen, ejecutar php artisan tinker y crear ambos usuarios con contraseñas locales propias:
$admin = \App\Models\User::firstOrNew(['email' => 'admin@proveedores.test']);
$admin->name = 'Administrador';
$admin->password = 'TU_CONTRASEÑA_LOCAL_ADMIN';
$admin->is_admin = true;
$admin->save();

$normal = \App\Models\User::firstOrNew(['email' => 'usuario@proveedores.test']);
$normal->name = 'Usuario Normal';
$normal->password = 'TU_CONTRASEÑA_LOCAL_USUARIO';
$normal->is_admin = false;
$normal->save();
El modelo User tiene el cast password => hashed, por lo que Laravel guarda la contraseña con hash. Reemplaza los textos de ejemplo por contraseñas de prueba tuyas; no las guardes en este documento. Sal de Tinker con exit.

A. Iniciar sesión como administrador — POST http://127.0.0.1:8000/api/login:
{
  "email": "admin@proveedores.test",
  "password": "TU_CONTRASEÑA_LOCAL"
  "device_name": "Postman"
}
Reemplaza TU_CONTRASEÑA_LOCAL por la contraseña que configuraste para esa cuenta. Resultado: 200 OK. La respuesta incluye un campo token y el usuario con is_admin: true. Copiar el token completo y configurarlo en Postman en Authorization > Bearer Token. No guardar ni compartir el token en capturas o repositorios.

B. Probar el bloqueo sin autenticación
- GET http://127.0.0.1:8000/api/suppliers sin Bearer Token.
- Resultado: 401 Unauthorized.
C. Registrar proveedores con el token administrador

Mantener el Bearer Token del administrador en las solicitudes siguientes.

Persona física con varios contactos — POST http://127.0.0.1:8000/api/suppliers:
{
  "person_type": "individual",
  "rfc": "MORJ900101ABC",
  "full_name": "Juan Perez Lopez",
  "email": "juan@example.com",
  "phone": "+52 81 1234 5678",
  "contract_start_date": "2026-11-08",
  "contract_end_date": "2027-11-08",
  "contacts": [
    {"name": "Ana Lopez", "email": "ana@example.com", "phone": "+52 81 1111 2222"},
    {"name": "Carlos Perez", "email": "carlos@example.com", "phone": "+52 81 3333 4444"}
  ]
}
Resultado: 201 Created. Para repetir la demostración, cambia RFC y correo por valores que todavía no existan.

Persona moral — POST http://127.0.0.1:8000/api/suppliers:
{
  "person_type": "company",
  "rfc": "ABC900101XYZ",
  "business_name": "Tecnologia Norte SA de CV",
  "legal_representative_name": "Maria Elena Ruiz",
  "email": "ventas.norte@example.com",
  "phone": "+52 81 2222 3333",
  "contract_start_date": "2026-11-08",
  "contract_end_date": "2027-11-08",
  "contacts": [
    {"name": "Laura Martinez", "email": "laura@example.com", "phone": "+52 81 4444 5555"}
  ]
}
Resultado: 201 Created. Cambia RFC/correos si ya existen. Guarda el id devuelto.

D. Consultar, actualizar y eliminar con el token administrador
- GET /api/suppliers — 200 OK; comprobar proveedor y contactos.
- GET /api/suppliers/{id} — 200 OK para un ID existente.
- PUT /api/suppliers/{id} — 200 OK; enviar todos los campos principales, conservar el RFC y correo existentes y cambiar algún dato. Incluir contacts para reemplazar la lista.
- DELETE /api/suppliers/{id} — 200 OK; usar un registro creado para pruebas.
- Repetir GET /api/suppliers/{id} después de eliminar — 404 Not Found.
E. Probar las validaciones del proveedor

En todas estas pruebas conservar el Bearer Token de administrador. Enviar un POST /api/suppliers con datos principales válidos salvo el caso que se quiere probar:
- RFC/correo principal duplicados: 422; revisar errors.rfc y errors.email.
- Persona moral sin business_name ni legal_representative_name: 422 en esos campos.
- Contacto con correo o teléfono mal formados: 422 en contacts.0.email y/o contacts.0.phone.
- Contacto que solo envía name: 422 en contacts.0.email y contacts.0.phone.
- Fecha final anterior a la inicial: 422 en contract_end_date.
Ejemplo de contacto inválido:
"contacts": [
  {"name": "Contacto Incorrecto", "email": "correo-no-valido", "phone": "telefono-invalido"}
]
F. Probar autorización de un usuario normal
1. Enviar POST http://127.0.0.1:8000/api/login con usuario@proveedores.test, la contraseña local que se le configuró y device_name: "Postman". Resultado: 200 OK; copiar su token.
2. Enviar GET http://127.0.0.1:8000/api/suppliers usando el token del usuario normal.
3. Resultado: 403 Forbidden. El usuario se autenticó correctamente, pero is_admin es false y no tiene el permiso manage-suppliers.
G. Cerrar sesión y comprobar revocación
1. Volver a utilizar el token del administrador.
2. Enviar POST http://127.0.0.1:8000/api/logout. Resultado: 200 OK.
3. Reutilizar el mismo token para GET /api/suppliers. Resultado: 401 Unauthorized, porque el token fue revocado.
Las cuentas y contraseñas son solo para el entorno local de demostración. No guardar contraseñas ni tokens en el repositorio, capturas públicas o archivos .env compartidos. Para repetir registros, utilizar valores nuevos en campos únicos y eliminar únicamente datos de prueba; no hace falta borrar toda la base de datos.

8. Archivos principales del proyecto
- database/migrations/*create_suppliers_table.php
- database/migrations/*create_supplier_contacts_table.php
- app/Models/Supplier.php
- app/Models/SupplierContact.php
- app/Http/Requests/StoreSupplierRequest.php
- app/Http/Requests/UpdateSupplierRequest.php
- app/Rules/ValidRfc.php
- app/Http/Controllers/SupplierController.php
- app/Http/Controllers/AuthController.php
- app/Models/User.php
- app/Providers/AppServiceProvider.php
- database/migrations/*create_personal_access_tokens_table.php
- database/migrations/*add_is_admin_to_users_table.php
- routes/api.php
- bootstrap/app.php
- .env (solo local; no compartir ni subir al repositorio)
9. Explicación breve para el profesor
- Form Request: clase de Laravel que reúne autorización y validación de una solicitud.
- authorize(): determina si la solicitud está permitida. En ambos Form Requests consulta can('manage-suppliers'); rechaza si no hay usuario autenticado o si no tiene el permiso.
- rules(): define qué datos son válidos.
- validated() / safe(): entregan solamente los datos aprobados por las reglas.
- required_if / prohibited_if: hacen que los campos dependan de si el proveedor es persona física o moral.
- Rule::unique()->ignore(): evita duplicados y permite conservar el RFC/correo del mismo proveedor al actualizar.
- ValidRfc: regla personalizada para validar la estructura del RFC según el tipo de persona.
- contacts.*.campo: aplica reglas a cada contacto del arreglo.
- Eloquent: permite relacionar un proveedor con varios contactos (hasMany / belongsTo).
- DB::transaction(): agrupa los cambios para confirmar todo junto o revertirlos si ocurre un error.
- HTTP 422: indica que la solicitud llegó, pero los datos no pasaron la validación; errors señala los campos incorrectos.
- Sanctum: paquete de Laravel que autentica solicitudes de API con tokens personales.
- Bearer Token: [generar en el entorno local; valor omitido]
- Gate: regla de autorización nombrada; en este caso manage-suppliers permite administrar proveedores solo a administradores.
- HTTP 401: la solicitud no tiene una autenticación válida.
- HTTP 403: el usuario está autenticado, pero no tiene permiso para realizar la operación.
- is_admin: campo booleano de users que diferencia al administrador del usuario normal en este ejercicio.
10. Estado final de las fases
- [x] Fase 0 — Preparación: entorno, proyecto, conexión MySQL y migraciones iniciales.
- [x] Fase 1 — Diseño: campos, tablas, ejemplos y relación entre proveedor y contactos.
- [x] Fase 2 — API: migraciones, modelos, relaciones, controlador, rutas y CRUD.
- [x] Fase 3 — Form Requests: requests separados, reglas condicionales, regla RFC, mensajes y datos validados.
- [x] Fase 4 — Pruebas y cierre: pruebas manuales de Postman completadas, ajuste de correo/teléfono obligatorios en contactos y documentación final.
- [x] Fase 5 — Autenticación y autorización: Sanctum, tokens, Gate manage-suppliers, usuarios administrador/normal y comprobaciones 401/403/200.
Siguiente proyecto: 02_LOGS — Sistema de monitoreo y registro de eventos. El proyecto Form Requests queda cerrado; no ejecutar migrate:fresh, porque las tablas y registros locales forman parte de la demostración.
11. Referencias
- Archivo original con las instrucciones de los cinco trabajos: trabajos.md, apartado Form request.
- Laravel 12 — Validation: https://laravel.com/docs/12.x/validation
- Laravel 12 — Eloquent: https://laravel.com/docs/12.x/eloquent
- Laravel 12 — Sanctum: https://laravel.com/docs/12.x/sanctum
- Laravel 12 — Authorization: https://laravel.com/docs/12.x/authorization



