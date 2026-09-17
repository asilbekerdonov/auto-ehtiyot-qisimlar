<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Взято из App\Models\Category: fillable = ['title', 'description']
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => $this->faker->randomElement([
                'Двигатель', 'Тормозная система', 'Подвеска',
                'Электрика', 'Кузов', 'Салон', 'Фильтры',
            ]),
        ];
    }
}