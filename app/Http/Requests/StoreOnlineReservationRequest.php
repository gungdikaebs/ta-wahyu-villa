<?php

namespace App\Http\Requests;

class StoreOnlineReservationRequest extends StayDatesRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isUser() === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return parent::rules() + [
            'unit_ids' => ['required', 'array', 'list', 'min:1', 'max:2'],
            'unit_ids.*' => ['bail', 'required', 'integer', 'distinct', 'exists:villa_units,id'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:20'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return parent::messages() + [
            'unit_ids.required' => 'Pilih minimal satu kamar.',
            'unit_ids.max' => 'Pilih maksimal dua kamar.',
            'unit_ids.*.distinct' => 'Setiap kamar hanya boleh dipilih sekali.',
            'unit_ids.*.exists' => 'Kamar yang dipilih tidak ditemukan.',
            'guests.*' => 'Jumlah tamu harus berupa angka antara 1 dan 20.',
        ];
    }
}
