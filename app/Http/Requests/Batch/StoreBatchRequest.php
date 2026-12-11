<?php

namespace App\Http\Requests\Batch;

use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;

class StoreBatchRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'notes'       => ['nullable', 'string', 'max:5000'],
            'vendor_id'   => ['nullable', Vendor::existsRule()],
        ];
    }
}
