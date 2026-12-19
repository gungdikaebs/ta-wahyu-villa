<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\StayDatesRequest;

class StoreOfflineReservationRequest extends StayDatesRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return parent::rules() + [
            'guest_name' => ['required', 'string', 'max:120'],
            'unit_ids' => ['required', 'array', 'list', 'min:1', 'max:2'],
            'unit_ids.*' => ['bail', 'required', 'integer', 'distinct', 'exists:villa_units,id'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'guest_name.required' => 'Masukkan nama tamu.',
            'guest_name.string' => 'Nama tamu harus berupa teks.',
            'guest_name.max' => 'Nama tamu maksimal 120 karakter.',
            'unit_ids.required' => 'Pilih minimal satu kamar.',
            'unit_ids.max' => 'Pilih maksimal dua kamar.',
            'unit_ids.*.distinct' => 'Setiap kamar hanya boleh dipilih sekali.',
            'unit_ids.*.exists' => 'Kamar yang dipilih tidak ditemukan.',
        ];
    }
}
