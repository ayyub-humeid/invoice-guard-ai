<?php

namespace App\Http\Requests\Invoice;

class ConfirmMatchRequest extends LineActionRequest
{
    protected string $ability = 'confirm-match';

    public function rules(): array
    {
        return ['item_id' => ['required', 'exists:items,id']];
    }
}
