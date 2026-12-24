<?php

namespace App\Http\Requests;

class AvailabilityRequest extends StayDatesRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rules = [
            'month' => ['nullable', 'date_format:Y-m', 'after_or_equal:1000-01', 'before:9999-01'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:20'],
        ];

        if ($this->hasAny(['check_in', 'check_out'])) {
            return array_merge($rules, parent::rules());
        }

        return $rules;
    }

    public function messages(): array
    {
        return parent::messages() + [
            'month.*' => __('Bulan kalender tidak valid.'),
            'guests.*' => __('Jumlah tamu harus berupa angka antara 1 dan 20.'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route($this->route()->getName());
    }
}
