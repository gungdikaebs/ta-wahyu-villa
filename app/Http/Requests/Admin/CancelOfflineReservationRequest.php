<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CancelOfflineReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'confirm' => ['accepted'],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'confirm.accepted' => 'Centang konfirmasi untuk melanjutkan.',
            'version.*' => 'Muat ulang detail reservasi sebelum membatalkan.',
        ];
    }
}
