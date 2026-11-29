# Relaciones migratorias y factorías

## Objetivo

Explicar cómo las migraciones definen las relaciones entre tablas y cómo las factorías generan registros relacionados para las pruebas y los datos de demostración.

## Concepto

Una **llave foránea** mantiene una referencia entre tablas. Las relaciones de Eloquent reflejan esos vínculos en el código. Una **factory** describe datos de ejemplo y puede crear modelos relacionados junto con el modelo principal.

## Aplicación en Pet Project

La tabla `pets` tiene `user_id`, que referencia `users.id`; si se elimina el dueño, la base elimina sus mascotas por cascada. En Eloquent, `User::pets()` es `hasMany` y `Pet::owner()` es `belongsTo` con la clave `user_id` explícita.

La migración de `pet_tag` conecta `pets` y `tags` mediante `pet_id` y `tag_id`, ambas con eliminación en cascada. Es una relación muchos a muchos y se documenta con detalle en [Relaciones pivote](02_RELACIONES_PIVOTE.md).

`PetFactory` usa `User::factory()` para poder crear un dueño automáticamente cuando se crea una mascota aislada. `DatabaseSeeder` crea 20 usuarios y asigna cinco mascotas a cada uno, pasando su `user_id`; luego conecta etiquetas existentes. `TagFactory` genera nombres de etiquetas del conjunto definido.

## Evidencia en el código

- [Migración de users](../database/migrations/0001_01_01_000000_create_users_table.php)
- [Migración de pets](../database/migrations/2026_09_21_164701_create_pets_table.php)
- [Migraciones de tags y pivote](../database/migrations/2026_11_07_000001_create_tags_table.php) y [pet_tag](../database/migrations/2026_11_07_000002_create_pet_tag_table.php)
- [Relaciones en User](../app/Models/User.php) y [Pet](../app/Models/Pet.php)
- [PetFactory](../database/factories/PetFactory.php), [UserFactory](../database/factories/UserFactory.php) y [TagFactory](../database/factories/TagFactory.php)
- [DatabaseSeeder](../database/seeders/DatabaseSeeder.php)

Relación migratoria y factory:

```php
$table->foreignId('user_id')
    ->constrained('users')
    ->onDelete('cascade');
```

```php
'user_id' => User::factory(),
```

El seeder establece el dueño compartido de las cinco mascotas:

```php
Pet::factory(5)->create(['user_id' => $user->id]);
```

## Ejemplo de uso

Para generar datos de demostración en una base preparada, ejecuta `php artisan db:seed`. El seeder crea 8 etiquetas, 20 usuarios y 100 mascotas; cada mascota queda con dueño y entre una y tres etiquetas.

**Resultado esperado:** las referencias `user_id`, `pet_id` y `tag_id` apuntan a filas válidas, y se pueden navegar mediante las relaciones de Eloquent.

## Conclusión

Las migraciones protegen la integridad referencial y las factorías permiten construir datos reproducibles. El seeder organiza esos datos en relaciones útiles para mostrar y probar la aplicación.
