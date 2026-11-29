<?php

namespace App\Jobs;

use App\Models\Pet;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class LogPetRegistration implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public Pet $pet)
    {
    }

    public function handle(): void
    {
        // Esta tarea se ejecuta cuando hay un trabajador de colas activo.
        Log::info('Se registró una nueva mascota.', [
            'pet_id' => $this->pet->id,
            'pet_name' => $this->pet->name,
            'owner_id' => $this->pet->user_id,
        ]);
    }
}
