# Relaciones pivote muchos a muchos

## Objetivo

Documentar cómo una mascota puede tener varias etiquetas y una misma etiqueta puede utilizarse en varias mascotas.

## Concepto

Una relación **muchos a muchos** necesita una tabla pivote que guarde los pares de claves foráneas. Eloquent permite recorrer y modificar esa relación desde cualquiera de los dos modelos.

## Aplicación en Pet Project

Los modelos relacionados son `Pet` y `Tag`. La tabla pivote es `pet_tag`, con `pet_id` y `tag_id`. La migración agrega las dos llaves foráneas, marcas de tiempo y una restricción única para que la misma etiqueta no se repita para una mascota.

Ambos modelos declaran `belongsToMany()` y `withTimestamps()`. El seeder conecta de una a tres etiquetas a cada mascota; el controlador acepta el arreglo opcional `tags` y utiliza `sync()` al crearla.

## Evidencia en el código

- [Pet::tags](../app/Models/Pet.php)
- [Tag::pets](../app/Models/Tag.php)
- [Migración de tags](../database/migrations/2026_11_07_000001_create_tags_table.php)
- [Migración de la pivote pet_tag](../database/migrations/2026_11_07_000002_create_pet_tag_table.php)
- [DatabaseSeeder](../database/seeders/DatabaseSeeder.php)
- [PetController::store](../app/Http/Controllers/PetController.php)

Relación declarada en `Pet`:

```php
public function tags(): BelongsToMany
{
    return $this->belongsToMany(Tag::class)->withTimestamps();
}
```

Asignación de etiquetas al guardar por API:

```php
if (!empty($tagIds)) {
    $pet->tags()->sync($tagIds);
}
```

## Ejemplo de uso

Al hacer `POST /api/pets`, puede enviarse `tags` como una lista de IDs existentes. El controlador valida cada ID y sincroniza la relación.

```json
{
  "name": "Luna",
  "age": 4,
  "breed": "Mestizo",
  "color": "Café",
  "weight": 12.5,
  "gender": "Hembra",
  "birth_date": "2022-01-15",
  "microchip_number": "CHIP-12345678",
  "user_id": 1,
  "tags": [1, 2]
}
```

**Resultado esperado:** se crea la mascota y las filas de `pet_tag` relacionan esa mascota con las etiquetas 1 y 2. La respuesta incluye la mascota, su dueño y sus etiquetas.

## Conclusión

La pivote permite reutilizar etiquetas entre mascotas sin guardar una lista fija de etiquetas dentro de cada registro de `pets`.
