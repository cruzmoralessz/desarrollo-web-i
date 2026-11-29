# Gestión de mascotas con Laravel

Proyecto académico de Laravel 12 para practicar relaciones de Eloquent, migraciones, factories, seeders, eventos, listeners y jobs.

## Relaciones y datos de prueba

- Un dueño (`User`) puede tener varias mascotas (`Pet`).
- Una mascota puede tener varias etiquetas (`Tag`), mediante la tabla pivote `pet_tag`.
- El seeder crea 8 etiquetas, 20 dueños y 100 mascotas; cada mascota recibe entre 1 y 3 etiquetas.

## Eventos y Jobs

Al crear una mascota, Eloquent dispara `PetRegistered`. El listener `QueuePetRegistrationJob` envía `LogPetRegistration` a la cola, que registra datos básicos en `storage/logs/laravel.log`. El ejemplo usa `QUEUE_CONNECTION=database`; procesa los jobs con `php artisan queue:work`.

## Configuración local

Copia `.env.example` como `.env`, genera la clave de Laravel con `php artisan key:generate` y define un valor propio para `PET_API_KEY` en ese archivo local. No compartas el `.env`. La clave no se incluye en el repositorio.

## API protegida

Todas las rutas requieren el header `LLAVE`, cuyo valor debe coincidir con `PET_API_KEY`, cargada desde `config/pet.php`. Si la variable está vacía o no está configurada, el middleware rechaza las solicitudes con HTTP 401.

- `GET /api/pets`: devuelve mascotas vacunadas con su dueño y etiquetas.
- `POST /api/pets`: registra una mascota y acepta opcionalmente un arreglo `tags` con IDs de etiquetas existentes.

## Prueba de la cola

1. Configura `QUEUE_CONNECTION=database` en `.env`.
2. Ejecuta `php artisan config:clear` después de cambiar `.env`.
3. Inicia el servidor con `php artisan serve`.
4. En otra terminal ejecuta `php artisan queue:work`.
5. Envía un POST a `/api/pets` con el header `LLAVE` y los datos requeridos.
6. Revisa `storage/logs/laravel.log`.

Las pruebas del middleware están en `tests/Feature/CheckSecretKeyTest.php` y se ejecutan con `php artisan test --filter=CheckSecretKeyTest`.

> `php artisan migrate:fresh --seed` elimina las tablas y sus datos antes de recrearlos. Úsalo solamente cuando puedas borrar la base de datos actual.
