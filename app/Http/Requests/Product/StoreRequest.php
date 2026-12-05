<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'car_id' => ['nullable', 'exists:cars,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'color_id' => ['nullable', 'exists:colors,id'],
            'markup' => ['nullable', 'numeric', 'min:0'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'quantity' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Название товара обязательно',
            'title.max' => 'Название не может быть длиннее 255 символов',
            'category_id.required' => 'Выберите категорию',
            'category_id.exists' => 'Выбранная категория не существует',
            'cost_price.required' => 'Укажите себестоимость',
            'cost_price.numeric' => 'Себестоимость должна быть числом',
            'cost_price.min' => 'Себестоимость не может быть отрицательной',
            'markup.numeric' => 'Наценка должна быть числом',
            'markup.min' => 'Наценка не может быть отрицательной',
            'warehouse_id.required' => 'Выберите склад',
            'warehouse_id.exists' => 'Выбранный склад не существует',
            'quantity.required' => 'Укажите количество',
            'quantity.integer' => 'Количество должно быть целым числом',
            'quantity.min' => 'Количество не может быть отрицательным',
            'image.image' => 'Файл должен быть изображением',
            'image.max' => 'Размер изображения не должен превышать 4 МБ',
        ];
    }

    protected function prepareForValidation(): void
    {
        $markup = trim((string) $this->input('markup'));

        $this->merge([
            'cost_price' => str_replace(' ', '', (string) $this->input('cost_price')),
            'markup' => $markup === '' ? null : str_replace(' ', '', $markup),
            'quantity' => str_replace(' ', '', (string) $this->input('quantity')),
        ]);
    }
}