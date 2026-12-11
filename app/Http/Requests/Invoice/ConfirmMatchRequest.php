<?php

namespace App\Http\Requests\Invoice;

use App\Models\Item;

class ConfirmMatchRequest extends LineActionRequest
{
    protected string $ability = 'confirm-match';

    public function rules(): array
    {
        return ['item_id' => ['required', Item::existsRule()]];
    }
}
