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
            'version' => [$this->isMethod('patch') ? 'required' : 'missing', 'integer', 'min:1'],
            'guest_name' => ['required', 'string', 'max:120'],
            'unit_ids' => ['required', 'array', 'list', 'min:1'],
            'unit_ids.*' => ['bail', 'required', 'integer', 'distinct', 'exists:villa_units,id'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'version.*' => 'Muat ulang detail reservasi sebelum menyimpan perubahan.',
            'guest_name.required' => 'Masukkan nama tamu.',
            'guest_name.string' => 'Nama tamu harus berupa teks.',
            'guest_name.max' => 'Nama tamu maksimal 120 karakter.',
            'unit_ids.required' => 'Pilih minimal satu kamar.',
            'unit_ids.*.distinct' => 'Setiap kamar hanya boleh dipilih sekali.',
            'unit_ids.*.exists' => 'Kamar yang dipilih tidak ditemukan.',
        ];
    }
}
