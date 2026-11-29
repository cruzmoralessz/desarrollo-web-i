# Eventos y Jobs

## Objetivo

Mostrar cómo el proyecto responde al registro de una mascota con un evento y deja una tarea de registro para procesarla mediante la cola de Laravel.

## Concepto

Un **evento** representa algo que ya ocurrió. Un **listener** reacciona a ese evento. Un **job** contiene una tarea que puede ejecutarse aparte de la petición web, mediante un trabajador de cola.

## Aplicación en Pet Project

Cuando Eloquent crea una mascota, el modelo `Pet` dispara `PetRegistered`. `AppServiceProvider` vincula ese evento con `QueuePetRegistrationJob`. El listener despacha `LogPetRegistration`, que implementa `ShouldQueue`. Con la conexión `database`, Laravel guarda el trabajo en la tabla `jobs`; un worker lo toma y escribe un mensaje con el ID, nombre e ID del dueño en el log.

El seeder usa `Pet::withoutEvents()` al generar sus 100 mascotas para no llenar la cola con trabajos de demostración.

## Evidencia en el código

- [Pet::booted](../app/Models/Pet.php): dispara `PetRegistered` al crear una fila.
- [PetRegistered](../app/Events/PetRegistered.php): transporta el modelo `Pet` del evento.
- [AppServiceProvider::boot](../app/Providers/AppServiceProvider.php): registra el listener.
- [QueuePetRegistrationJob::handle](../app/Listeners/QueuePetRegistrationJob.php): despacha el job.
- [LogPetRegistration](../app/Jobs/LogPetRegistration.php): implementa la tarea y escribe el log en `handle()`.
- [config/queue.php](../config/queue.php): conexión predeterminada `database`.
- [Migración de jobs](../database/migrations/0001_01_01_000002_create_jobs_table.php): crea las tablas de cola.
- [Prueba de integración](../tests/Feature/PetProjectIntegrationTest.php): comprueba el evento, el despacho y la escritura del log.

Fragmento del modelo:

```php
static::created(function (Pet $pet) {
    PetRegistered::dispatch($pet);
});
```

El listener conecta evento y job:

```php
public function handle(PetRegistered $event): void
{
    LogPetRegistration::dispatch($event->pet);
}
```

## Ejemplo de uso

Con la aplicación configurada con `QUEUE_CONNECTION=database`, envía un `POST /api/pets` válido y autorizado. Laravel crea la mascota y deja el job en la cola. Ejecuta `php artisan queue:work`; el worker procesa el job y aparece el registro en `storage/logs/laravel.log`.

**Resultado esperado:** respuesta HTTP 201 del endpoint y, después de procesar la cola, un mensaje de registro para la mascota recién creada. El job no se ejecuta en segundo plano hasta que haya un worker activo.

## Conclusión

El evento desacopla el hecho de crear una mascota del registro posterior. El listener y el job completan el flujo usando la cola de Laravel.
