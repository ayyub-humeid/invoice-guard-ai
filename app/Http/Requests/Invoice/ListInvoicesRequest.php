<?php

namespace App\Http\Requests\Invoice;

use Illuminate\Foundation\Http\FormRequest;

/** Query string of the invoices workspace. */
class ListInvoicesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'search'       => ['nullable', 'string'],
            'batch'        => ['nullable', 'string'],
            'view'         => ['nullable', 'string'],
            'batch_search' => ['nullable', 'string'],
        ];
    }

    /** A batch id, 'none' for unassigned invoices, or null for all of them. */
    public function batchFilter(): int|string|null
    {
        $batch = (string) $this->query('batch');

        return match (true) {
            $batch === 'none'   => 'none',
            ctype_digit($batch) => (int) $batch,
            default             => null,
        };
    }
}
