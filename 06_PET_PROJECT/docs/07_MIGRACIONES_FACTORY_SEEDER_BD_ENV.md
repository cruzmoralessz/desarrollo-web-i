# Migraciones, Factory, Seeder, BD y .env

## Objetivo

Explicar cómo se define y prepara la base de datos del Pet Project y qué archivos permiten configurar la conexión y generar datos de prueba.

## Concepto

Las **migraciones** describen la estructura de tablas y sus restricciones. Las **factories** generan atributos de ejemplo. Los **seeders** coordinan la creación de datos relacionados. Las variables de **entorno** permiten configurar la conexión y otros servicios sin fijar valores locales en el código.

## Aplicación en Pet Project

La migración base crea `users` y tablas auxiliares de Laravel. La migración de `pets` agrega los datos de cada mascota y una llave foránea `user_id` hacia `users`. Otra migración crea `tags`; la pivote `pet_tag` relaciona ambas entidades. Las migraciones base también incluyen la infraestructura de `jobs`, necesaria para la cola de base de datos, y los tokens personales de Sanctum.

Las factorías son `UserFactory`, `PetFactory` y `TagFactory`. `PetFactory` genera un usuario relacionado por defecto mediante `User::factory()`. El seeder principal crea 8 etiquetas, 20 dueños y cinco mascotas por dueño; añade entre una y tres etiquetas por mascota. Evita disparar eventos durante esa carga de datos para no crear jobs de prueba innecesarios.

`config/database.php` permite SQLite, MySQL y MariaDB, entre otros controladores. En `.env.example`, `DB_CONNECTION=sqlite`; si `DB_DATABASE` no se define, la configuración usa `database/database.sqlite`. `config/queue.php` usa `QUEUE_CONNECTION=database` por defecto. `config/pet.php` lee `PET_API_KEY` y la deja vacía por defecto.

## Evidencia en el código

- [Migraciones](../database/migrations/): usuarios, pets, tags, pivote y tablas auxiliares.
- [Factories](../database/factories/): [UserFactory](../database/factories/UserFactory.php), [PetFactory](../database/factories/PetFactory.php), [TagFactory](../database/factories/TagFactory.php).
- [DatabaseSeeder](../database/seeders/DatabaseSeeder.php)
- [Configuración de base de datos](../config/database.php) y [cola](../config/queue.php)
- [Configuración de clave API](../config/pet.php)
- [Variables de ejemplo](../.env.example)
- [README de instalación](../README-PROYECTO.md)

Ejemplo de la llave foránea en la migración de mascotas:

```php
$table->foreignId('user_id')
    ->constrained('users')
    ->onDelete('cascade');
```

El seeder crea cantidades definidas y asigna mascotas a cada dueño:

```php
$tags = Tag::factory(8)->create();
// Dentro del ciclo de cada User:
$pets = Pet::factory(5)->create(["user_id" => $user->id]);
$pets->each(function (Pet $pet) use ($tags) {
    $selectedTags = $tags->random(random_int(1, 3));
    $pet->tags()->attach($selectedTags->modelKeys());
});
```

## Ejemplo de uso

Para una instalación local, copia `.env.example` a `.env`, genera `APP_KEY` con `php artisan key:generate`, configura `PET_API_KEY` con un valor propio y revisa `DB_CONNECTION`/`DB_DATABASE`. Después ejecuta `php artisan migrate` para crear las tablas y `php artisan db:seed` para cargar datos demostrativos.

**Resultado esperado:** las tablas quedan registradas por Laravel, las llaves foráneas mantienen las relaciones y el seeder prepara 8 etiquetas, 20 usuarios y 100 mascotas asociadas. No ejecutes `migrate:fresh` sobre una base que contenga datos que debas conservar: ese comando borra las tablas antes de recrearlas.

## Conclusión

Las migraciones hacen reproducible la estructura, las factories generan datos de ejemplo relacionados y el seeder prepara un conjunto demostrativo. `.env` permite conectar el proyecto localmente sin publicar credenciales.
