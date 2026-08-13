<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Поправьте поля под свою реальную структуру таблицы cars.
 * Взято из App\Models\Car: fillable = ['title', 'description']
 */
class CarFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => $this->faker->randomElement([
                'Chevrolet Nexia', 'Chevrolet Cobalt', 'Chevrolet Gentra',
                'Chevrolet Malibu', 'Chevrolet Spark', 'Daewoo Matiz',
            ]) . ' ' . $this->faker->numberBetween(2010, 2024),
            'image' => null,
        ];
    }
}