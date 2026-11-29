# Modelo gordo, Controller flaco

## Objetivo

Identificar cómo se reparten en el proyecto las tareas de consulta de datos, relaciones, validación y respuesta HTTP, y valorar con precisión cuánto aplica el enfoque de modelo con responsabilidades de datos y controlador enfocado en HTTP.

## Concepto

El enfoque busca que el controlador coordine la solicitud y la respuesta, y que las consultas y reglas relacionadas con los datos se resuelvan en el modelo. No significa colocar cualquier lógica en un modelo ni hacer que el controlador quede vacío.

## Aplicación en Pet Project

`Pet` contiene las relaciones `owner()` y `tags()`, los scopes de consulta y los métodos `getPetsReadyForCheckup()` y `getPetsWithOwners()`. También dispara `PetRegistered` al crearse una mascota. Esto concentra en el modelo consultas y comportamiento asociado al ciclo de vida del registro.

`PetController` se encarga de recibir la petición, validar los campos, llamar a la consulta del modelo y devolver JSON. En `store()` crea el registro, sincroniza las etiquetas recibidas y carga las relaciones para la respuesta.

El proyecto aplica el patrón **parcialmente**: las consultas reutilizables están en `Pet`, pero las reglas de validación y parte del flujo de creación/asignación de etiquetas permanecen en el controlador. No hay una capa de servicio ni una separación total de responsabilidades. Este documento describe el código actual, sin cambiarlo.

## Evidencia en el código

- [Pet](../app/Models/Pet.php): scopes, consultas, relaciones y evento `created`.
- [PetController](../app/Http/Controllers/PetController.php): `index()` y `store()`.
- [Prueba de integración](../tests/Feature/PetProjectIntegrationTest.php): verifica resultados de consulta, creación y relaciones.

El controlador delega la consulta:

```php
public function index()
{
    $pets = Pet::getPetsReadyForCheckup();

    return response()->json($pets);
}
```

Y en la creación valida y persiste:

```php
$validated = $request->validate([
    // Reglas de validación declaradas en el controlador.
]);
$pet = Pet::create($validated);
```

## Ejemplo de uso

Al solicitar `GET /api/pets`, el controlador coordina la respuesta y el modelo arma la consulta de vacunación y relaciones. Al enviar un POST válido, el controlador valida y crea el registro; el evento de creación continúa el flujo de registro mediante el listener y el job.

**Resultado esperado:** el controlador conserva la responsabilidad HTTP y el modelo reutiliza las consultas de dominio/datos. La validación y el `sync()` siguen en el controlador, por lo que la aplicación no implementa una separación estricta.

## Conclusión

El proyecto muestra una versión práctica y parcial del enfoque: hay consultas y relaciones en el modelo, y coordinación HTTP en el controlador, con responsabilidades de creación que aún comparten.
