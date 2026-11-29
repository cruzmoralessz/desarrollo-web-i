<?php

namespace App\Listeners;

use App\Events\PetRegistered;
use App\Jobs\LogPetRegistration;

class QueuePetRegistrationJob
{
    public function handle(PetRegistered $event): void
    {
        // Mandamos el trabajo a la cola para que se procese en segundo plano.
        LogPetRegistration::dispatch($event->pet);
    }
}
