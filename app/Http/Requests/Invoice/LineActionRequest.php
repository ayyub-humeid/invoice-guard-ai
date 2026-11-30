<?php

namespace App\Http\Requests\Invoice;

use Illuminate\Foundation\Http\FormRequest;

/** Base for actions on one invoice line: checks the user's gate before validating. */
abstract class LineActionRequest extends FormRequest
{
    protected string $ability = 'approve-lines';

    public function authorize(): bool
    {
        return $this->user()->can($this->ability);
    }
}
