<?php

namespace App\Http\Requests\Invoice;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class ReceiveGoodsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('receive-goods');
    }

    public function rules(): array
    {
        return [
            'received_at'             => ['nullable', 'date'],
            'note'                    => ['nullable', 'string', 'max:1000'],
            'lines'                   => ['required', 'array', 'min:1'],
            'lines.*.invoice_line_id' => ['required', 'integer', 'distinct'],
            'lines.*.received_qty'    => ['required', 'numeric', 'min:0', 'max:9999999'],
            'lines.*.received_loose'  => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'lines.*.damaged_qty'     => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'lines.*.damaged_loose'   => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'lines.*.note'            => ['nullable', 'string', 'max:500'],
            // Checked against the item's conversions when the receipt is prepared.
            'lines.*.receiving_uom'   => ['nullable', 'string', 'max:20'],
            // One key per opened form, so a double submit posts once.
            'idempotency_key'         => ['required', 'uuid'],
            'confirm_over'            => ['nullable', 'boolean'],
        ];
    }

    public function receivedAt(): ?Carbon
    {
        $value = $this->validated('received_at');

        return $value === null ? null : Carbon::parse($value);
    }
}
