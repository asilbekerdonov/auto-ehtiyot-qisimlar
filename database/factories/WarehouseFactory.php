<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Поля не встречались в предыдущих документах — подставил
 * стандартный вариант (title). Поправьте под свою миграцию
 * warehouses, если там другие колонки (например, address, city).
 */
class WarehouseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => $this->faker->randomElement([
                'Основной склад', 'Склад №2', 'Склад запчастей',
            ]),
        ];
    }
}