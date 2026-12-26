<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoomBlockRequest extends FormRequest
{
    protected $errorBag = 'maintenance';

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', 'exists:villa_units,id'],
            'reason' => ['required', 'string', 'max:255'],
            'starts_on' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.today(config('app.villa_timezone'))->toDateString(), 'before:9999-01-01'],
            'ends_on' => ['bail', 'required', 'date_format:Y-m-d', 'after:starts_on', 'before:9999-01-01'],
        ];
    }

    public function messages(): array
    {
        return [
            'confirm.accepted' => 'Centang konfirmasi untuk melanjutkan.',
            'room_id.*' => 'Pilih kamar yang tersedia di daftar.',
            'reason.*' => 'Isi alasan perbaikan hingga 255 karakter.',
            'starts_on.*' => 'Pilih tanggal mulai hari ini atau sesudahnya (WITA).',
            'ends_on.*' => 'Tanggal tersedia kembali harus setelah tanggal mulai.',
        ];
    }
}
