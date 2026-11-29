<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'age' => fake()->numberBetween(1, 15),

            'breed' => fake()->randomElement([
                'Golden Retriever',
                'Pug',
                'Pastor Alemán',
                'Labrador',
                'Chihuahua',
                'Husky',
                'Gato Persa',
                'Gato Siamés',
                'Mestizo',
            ]),

            'color' => fake()->randomElement([
                'Negro',
                'Blanco',
                'Café',
                'Manchado',
                'Gris',
                'Dorado',
                'Marrón',
            ]),

            'weight' => fake()->randomFloat(2, 1, 40),
            'gender' => fake()->randomElement(['Macho', 'Hembra']),
            'is_vaccinated' => fake()->boolean(80),

            'birth_date' => fake()
                ->dateTimeBetween('-15 years', '-2 months')
                ->format('Y-m-d'),

            'microchip_number' => fake()
                ->unique()
                ->numerify('CHIP-########'),

            // Crea un dueño nuevo para cada mascota.
            'user_id' => User::factory(),
        ];
    }
}
