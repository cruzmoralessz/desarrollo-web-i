<?php

namespace Database\Seeders;

use App\Models\Pet;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Creamos 8 etiquetas que podrán compartirse entre varias mascotas.
        $tags = Tag::factory(8)->create();

        // Creamos 20 dueños y 5 mascotas por cada uno: 100 mascotas en total.
        User::factory(20)->create()->each(function (User $user) use ($tags) {
            // Evitamos encolar 100 Jobs solo por generar los datos de prueba.
            Pet::withoutEvents(function () use ($user, $tags) {
                // El dueño actual queda relacionado con sus cinco mascotas.
               $pets = Pet::factory(5)->create(['user_id' => $user->id]);

                // Asignamos entre una y tres etiquetas diferentes a cada mascota.
                $pets->each(function (Pet $pet) use ($tags) {
                    $selectedTags = $tags->random(random_int(1, 3));
                    $pet->tags()->attach($selectedTags->modelKeys());
                });
            });
        });
    }
}
