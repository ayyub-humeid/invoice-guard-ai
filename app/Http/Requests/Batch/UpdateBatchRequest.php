<?php

namespace App\Http\Requests\Batch;

/** Same fields as creation, but the name may be left out. */
class UpdateBatchRequest extends StoreBatchRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        return [...$rules, 'name' => ['sometimes', ...$rules['name']]];
    }
}
