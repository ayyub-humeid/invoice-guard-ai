<?php

namespace App\Http\Requests\Invoice;

class HoldLineRequest extends LineActionRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:500']];
    }
}
