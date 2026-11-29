# Middleware y Routes

## Objetivo

Documentar las rutas HTTP de mascotas y cómo el middleware protege el acceso mediante una clave configurada en el entorno.

## Concepto

Las **rutas** vinculan un método y una URL con una acción del controlador. Un **middleware** inspecciona una petición antes de que llegue a esa acción y puede dejarla continuar o devolver una respuesta de rechazo.

## Aplicación en Pet Project

`routes/api.php` agrupa las dos rutas bajo `llave.secreta`:

| Método | Ruta | Controlador | Uso |
|---|---|---|---|
| GET | `/api/pets` | `PetController::index` | Consulta mascotas vacunadas con dueño y etiquetas. |
| POST | `/api/pets` | `PetController::store` | Valida y registra una mascota; puede asociar etiquetas. |

`bootstrap/app.php` registra el alias `llave.secreta`. `CheckSecretKey` compara el header `LLAVE` con `config('pet.api_key')`, cargada en [config/pet.php](../config/pet.php) desde `PET_API_KEY`. Si la variable está vacía, falta el header o no coincide, la solicitud termina con HTTP 401. Para comparar una clave válida utiliza `hash_equals`.

## Evidencia en el código

- [Rutas API](../routes/api.php)
- [Alias middleware en bootstrap/app.php](../bootstrap/app.php)
- [CheckSecretKey::handle](../app/Http/Middleware/CheckSecretKey.php)
- [config/pet.php](../config/pet.php)
- [PetController](../app/Http/Controllers/PetController.php)
- [Pruebas de la clave](../tests/Feature/CheckSecretKeyTest.php)

Código de las rutas:

```php
Route::middleware('llave.secreta')->group(function () {
    Route::get('/pets', [PetController::class, 'index']);
    Route::post('/pets', [PetController::class, 'store']);
});
```

El middleware deniega por configuración vacía o comparación no válida:

```php
if (
    $configuredKey === ''
    || ! is_string($providedKey)
    || $providedKey === ''
    || ! hash_equals($configuredKey, $providedKey)
) {
    return response()->json([
        'status' => 'error',
        'message' => 'Acceso denegado. Llave incorrecta.',
    ], 401);
}
```

## Ejemplo de uso

Define tu propia `PET_API_KEY` en `.env` local y envíala en el header `LLAVE`. Por ejemplo, una consulta autorizada se puede probar con:

```bash
curl -H "LLAVE: TU_CLAVE_CONFIGURADA" http://localhost:8000/api/pets
```

**Resultado esperado:** con una clave coincidente, el middleware continúa al controlador y GET responde con JSON (HTTP 200). Sin clave o con valor distinto responde HTTP 401. No escribas una clave real en documentación ni la subas al repositorio.

## Conclusión

Las rutas dejan claro qué acciones ofrece la API y el middleware centraliza su protección. La clave se configura por entorno, no se guarda fija en el código.
