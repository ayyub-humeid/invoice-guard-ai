<?php

namespace App\Http\Requests;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $itemId = $this->route('item')?->id;

        return [
            'name'              => ['required', 'string', 'max:255'],
            'sku'               => [
                'nullable', 'string', 'max:50',
                Item::uniqueRule('sku')->ignore($itemId),
            ],
            'base_uom'          => [
                'required',
                Rule::in(['piece', 'carton', 'box', 'bag', 'sack', 'kg', 'gram', 'liter', 'ml', 'bottle', 'unit']),
            ],
            'uom_conversions'   => ['nullable', 'array'],
            'uom_conversions.*' => ['numeric', 'min:0.001'],
            'stock_uom'         => ['nullable', 'string', 'max:20', function (string $attribute, mixed $value, \Closure $fail) {
                if ($value === null) {
                    return;
                }
                $baseUom = $this->input('base_uom');
                $conversions = $this->input('uom_conversions', []);
                if ($value !== $baseUom && ! array_key_exists($value, $conversions ?? [])) {
                    $fail(__('validation.in', ['attribute' => $attribute]));
                }
            }],
        ];
    }
}
