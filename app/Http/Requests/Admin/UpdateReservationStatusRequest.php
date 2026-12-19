<?php

namespace App\Http\Requests\Admin;

use App\Enums\ReservationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReservationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in([
                ReservationStatus::Confirmed->value,
                ReservationStatus::Rejected->value,
                ReservationStatus::Cancelled->value,
            ])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['status.*' => 'Pilih perubahan status reservasi yang valid.'];
    }
}
