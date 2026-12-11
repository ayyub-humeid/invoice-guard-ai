<?php

namespace App\Http\Requests\Invoice;

use App\Models\Batch;
use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;

class MoveInvoicesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'invoice_ids'   => ['required', 'array', 'min:1', 'max:100'],
            'invoice_ids.*' => ['integer', Invoice::existsRule()],
            'batch_id'      => ['nullable', 'integer', Batch::existsRule()],
        ];
    }

    /** The destination batch, or null to take the invoices out of any batch. */
    public function targetBatch(): ?Batch
    {
        $id = $this->validated('batch_id');

        return $id === null ? null : Batch::findOrFail($id);
    }
}
