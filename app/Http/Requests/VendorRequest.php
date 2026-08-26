<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $vendorId = $this->route('vendor')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'tax_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('vendors', 'tax_number')->ignore($vendorId),
            ],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/^[\+0-9\-\s\(\)]+$/'],
        ];
    }
}
