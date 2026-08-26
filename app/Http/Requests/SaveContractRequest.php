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
}
