<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Взято из App\Models\Product: fillable = [
 *   'category_id', 'position_id', 'color_id', 'car_id',
 *   'unit_id', 'title', 'cost_price', 'markup', 'image',
 * ]
 *
 * position_id / color_id / unit_id оставил null — если в вашей БД
 * они NOT NULL (обязательные внешние ключи), придётся либо:
 *  а) сделать свои Position/Color/Unit фабрики и подставить сюда
 *     'position_id' => \App\Models\Position::factory(),
 *  б) либо в тесте передавать их явно при создании товара.
 * В самом SalesFlowLoadTest category_id и car_id уже передаются
 * явно при вызове Product::factory()->create([...]), так что
 * здесь достаточно дефолтов для остальных полей.
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => $this->faker->randomElement([
                'Фильтр масляный', 'Тормозные колодки', 'Свеча зажигания',
                'Амортизатор передний', 'Ремень ГРМ', 'Радиатор',
            ]) . ' ' . $this->faker->bothify('##??'),
            'cost_price' => $this->faker->randomFloat(2, 10000, 500000),
            'markup' => $this->faker->randomFloat(2, 5, 30),
            'image' => null,
            'position_id' => null,
            'color_id' => null,
            'unit_id' => null,
        ];
    }
}