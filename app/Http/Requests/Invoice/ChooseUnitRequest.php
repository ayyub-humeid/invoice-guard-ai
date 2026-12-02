<?php

namespace App\Http\Requests\Invoice;

class ChooseUnitRequest extends LineActionRequest
{
    protected string $ability = 'confirm-match';

    public function rules(): array
    {
        return ['uom' => ['required', 'string', 'max:20']];
    }
}
