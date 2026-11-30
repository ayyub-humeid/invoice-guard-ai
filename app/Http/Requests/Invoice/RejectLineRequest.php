<?php

namespace App\Http\Requests\Invoice;

class RejectLineRequest extends LineActionRequest
{
    public function rules(): array
    {
        return [
            'reason'  => ['required', 'string', 'max:500'],
            'confirm' => ['required', 'accepted'],
        ];
    }
}
