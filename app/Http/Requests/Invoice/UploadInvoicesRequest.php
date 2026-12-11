<?php

namespace App\Http\Requests\Invoice;

use App\Enums\BatchStatus;
use App\Models\Batch;
use Illuminate\Foundation\Http\FormRequest;

class UploadInvoicesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'files'    => ['required', 'array', 'min:1', 'max:20'],
            'files.*'  => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], // 10MB
            'batch_id' => [
                'nullable',
                Batch::existsRule()->whereNot('status', BatchStatus::Archived->value),
            ],
        ];
    }

    public function batchId(): ?int
    {
        return $this->filled('batch_id') ? $this->integer('batch_id') : null;
    }
}
