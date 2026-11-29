<?php

namespace App\Events;

use App\Models\Pet;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PetRegistered
{
    use Dispatchable, SerializesModels;

    public function __construct(public Pet $pet)
    {
    }
}
