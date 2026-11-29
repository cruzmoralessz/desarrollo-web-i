<?php

namespace Database\Factories;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Tag> */
class TagFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement([
                'Sociable',
                'Tranquilo',
                'Juguetón',
                'En adopción',
                'Requiere cuidados',
                'Alimentación especial',
                'Cachorro',
                'Adulto',
            ]),
            'description' => fake()->sentence(),
        ];
    }
}
