<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Взято из App\Models\Quantity: fillable = ['warehouse_id', 'product_id', 'quantity']
 * В тесте product_id и warehouse_id передаются явно, здесь только quantity.
 */
class QuantityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'quantity' => $this->faker->numberBetween(10, 100),
        ];
    }
}