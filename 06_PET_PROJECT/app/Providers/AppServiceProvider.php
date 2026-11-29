<?php

namespace App\Providers;

use App\Events\PetRegistered;
use App\Listeners\QueuePetRegistrationJob;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Cuando se registra una mascota, el listener manda un Job a la cola.
        Event::listen(PetRegistered::class, QueuePetRegistrationJob::class);
    }
}
