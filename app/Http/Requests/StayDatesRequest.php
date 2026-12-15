<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StayDatesRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $today = today(config('app.villa_timezone'))->toDateString();

        return [
            'check_in' => ['bail', 'required', 'date_format:Y-m-d', "after_or_equal:{$today}", 'before:9999-01-01'],
            'check_out' => ['bail', 'required', 'date_format:Y-m-d', 'after:check_in', 'before:9999-01-01'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'check_in.required' => 'Pilih tanggal check-in.',
            'check_in.date_format' => 'Tanggal check-in tidak valid.',
            'check_in.after_or_equal' => 'Tanggal check-in tidak boleh sebelum hari ini di Bali.',
            'check_in.before' => 'Tanggal check-in melampaui batas kalender.',
            'check_out.required' => 'Pilih tanggal check-out.',
            'check_out.date_format' => 'Tanggal check-out tidak valid.',
            'check_out.after' => 'Tanggal check-out harus setelah tanggal check-in.',
            'check_out.before' => 'Tanggal check-out melampaui batas kalender.',
        ];
    }
}
