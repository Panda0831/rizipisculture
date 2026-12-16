<?php

namespace App\Http\Requests\Api;

class CycleIndexRequest extends ApiResourceRequest
{
    protected function resourceRules(): array
    {
        return [
            'bassin_id' => ['sometimes', 'integer', 'min:1'],
            'exploitation_id' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
