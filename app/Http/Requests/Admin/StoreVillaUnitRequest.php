<?php

namespace App\Http\Requests\Admin;

class StoreVillaUnitRequest extends UpdateVillaUnitRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'capacity' => ['required', 'integer', 'min:1', 'max:65535'],
            'nightly_rate' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ]);
    }
}
