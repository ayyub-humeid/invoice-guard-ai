<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveContractRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'contract_number' => 'required|string|max:255',
            'valid_from'      => 'required|date',
            'valid_to'        => 'nullable|date|after_or_equal:valid_from',
            'currency'        => 'nullable|string|max:10',
            'status'          => 'nullable|string|in:active,inactive',
            'notes'           => 'nullable|string',
            'lines'           => 'nullable|array',
            'lines.*.item_id' => 'required|exists:items,id',
            'lines.*.free_goods_rule' => 'nullable|array',
            'lines.*.free_goods_rule.buy' => 'required_with:lines.*.free_goods_rule|integer|min:1',
            'lines.*.free_goods_rule.get' => 'required_with:lines.*.free_goods_rule|integer|min:1',
            'lines.*.notes'   => 'nullable|string',
            'lines.*.tiers'   => 'required|array|min:1',
            'lines.*.tiers.*.min_qty' => 'required|integer|min:0',
            'lines.*.tiers.*.agreed_price' => 'required|integer|min:0',
        ];

        if ($this->isMethod('post')) {
            $rules['vendor_id'] = 'required|exists:vendors,id';
        }

        return $rules;
    }

    /** @return array<string, string> Translated field names for validation messages. */
    public function attributes(): array
    {
        return collect([
            'vendor_id'                    => 'vendor',
            'contract_number'              => 'contract_number',
            'valid_from'                   => 'valid_from',
            'valid_to'                     => 'valid_to',
            'status'                       => 'status',
            'lines.*.item_id'              => 'select_item',
            'lines.*.free_goods_rule.buy'  => 'buy_qty',
            'lines.*.free_goods_rule.get'  => 'free_qty',
            'lines.*.tiers'                => 'tiers',
            'lines.*.tiers.*.min_qty'      => 'min_qty',
            'lines.*.tiers.*.agreed_price' => 'agreed_price',
        ])->map(fn (string $key) => __("app.contracts.{$key}"))->all();
    }
}
