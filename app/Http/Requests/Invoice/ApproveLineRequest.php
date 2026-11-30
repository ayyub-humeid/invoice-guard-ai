<?php

namespace App\Http\Requests\Invoice;

class ApproveLineRequest extends LineActionRequest
{
    public function rules(): array
    {
        // Whether a reason is mandatory depends on the line status; ApprovalService decides.
        return ['reason' => ['nullable', 'string', 'max:500']];
    }
}
