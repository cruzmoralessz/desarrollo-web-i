# ORM

## Objetivo

Mostrar cómo el proyecto usa Eloquent, el ORM de Laravel, para consultar, crear y relacionar registros sin construir manualmente SQL para cada operación.

## Concepto

Un **ORM** relaciona clases y objetos con tablas y filas. En Eloquent, cada modelo representa una tabla y sus métodos de relación permiten consultar los datos relacionados.

## Aplicación en Pet Project

`Pet`, `User` y `Tag` son modelos Eloquent. `Pet` define scopes para filtrar mascotas vacunadas, por género y por edad. `getPetsReadyForCheckup()` compone una consulta con relaciones cargadas, filtro, orden y ejecución. El controlador usa ese método para responder el GET.

El POST valida los datos, crea el modelo con `Pet::create()`, sincroniza las etiquetas mediante la relación y carga dueño y etiquetas para construir la respuesta. El proyecto no expone un endpoint para actualizar mascotas; por eso esta evidencia no atribuye una operación de actualización a la API.

## Evidencia en el código

- [Modelo Pet](../app/Models/Pet.php): `scopeVaccinated`, `scopeGender`, `scopeOlderThan`, `getPetsReadyForCheckup`, `getPetsWithOwners`, `owner`, `tags`.
- [Modelo User](../app/Models/User.php): `pets`.
- [Modelo Tag](../app/Models/Tag.php): `pets`.
- [PetController](../app/Http/Controllers/PetController.php): `index` y `store`.
- [Pruebas de integración](../tests/Feature/PetProjectIntegrationTest.php): consulta, creación y relaciones.

Consulta construida con Eloquent:

```php
return self::with(['owner', 'tags'])
    ->vaccinated()
    ->orderBy('age', 'desc')
    ->get();
```

Creación y relación:

```php
$pet = Pet::create($validated);
$pet->tags()->sync($tagIds);
```

## Ejemplo de uso

Con una base con mascotas y autorización válida, solicita `GET /api/pets`. El método `index()` llama al modelo, que devuelve solo mascotas vacunadas ordenadas de mayor a menor edad, junto con dueño y etiquetas.

**Resultado esperado:** una respuesta JSON con las mascotas que cumplen el filtro y sus relaciones cargadas. Para crear, `POST /api/pets` ejecuta la validación y persiste la mascota.

## Conclusión

Eloquent concentra el acceso a datos en modelos y relaciones legibles. En este proyecto se usa para consultas filtradas, creación y asociación de etiquetas; no hay una operación API de actualización implementada.
