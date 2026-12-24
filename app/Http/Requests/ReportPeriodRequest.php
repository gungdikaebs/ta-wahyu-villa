<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportPeriodRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        if (! $this->hasAny(['start_date', 'end_date'])) {
            return [];
        }

        return [
            'start_date' => ['bail', 'required', 'date_format:Y-m-d'],
            'end_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'start_date.*' => __('Tanggal awal harus diisi dengan tanggal yang valid.'),
            'end_date.after_or_equal' => __('Tanggal akhir harus sama dengan atau setelah tanggal awal.'),
            'end_date.*' => __('Tanggal akhir harus diisi dengan tanggal yang valid.'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route($this->route()->getName());
    }
}
