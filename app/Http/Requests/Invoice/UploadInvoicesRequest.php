<?php

namespace App\Http\Requests\Invoice;

use App\Enums\BatchStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadInvoicesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'files'    => ['required', 'array', 'min:1', 'max:20'],
            'files.*'  => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], // 10MB
            'batch_id' => [
                'nullable',
                Rule::exists('batches', 'id')->whereNot('status', BatchStatus::Archived->value),
            ],
        ];
    }

    public function batchId(): ?int
    {
        return $this->filled('batch_id') ? $this->integer('batch_id') : null;
    }
}
