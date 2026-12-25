<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DestinationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->distance)) {
            $this->merge(['distance' => str_replace(',', '.', $this->distance)]);
        }
    }

    public function rules(): array
    {
        return [
            'name_id' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'description_id' => ['required', 'string', 'max:1500'],
            'description_en' => ['required', 'string', 'max:1500'],
            'distance_unit' => ['required', 'string', 'in:m,km'],
            'distance' => $this->input('distance_unit') === 'km'
                ? ['nullable', 'decimal:0,3', 'min:0.001', 'max:4294967']
                : ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'position' => ['required', 'integer', 'min:1', 'max:9999'],
            'is_visible' => ['required', 'boolean'],
            'photo' => [$this->isMethod('post') ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'distance.*' => 'Masukkan jarak positif dalam meter bulat atau kilometer dengan maksimal tiga angka desimal.',
            'distance_unit.*' => 'Pilih satuan m atau km.',
            'photo.required' => 'Unggah foto destinasi.',
            'photo.*' => 'Gunakan foto JPG, PNG, atau WebP hingga 2 MB.',
            'position.*' => 'Isi urutan dari 1 sampai 9999.',
            'required' => 'Kolom ini wajib diisi.',
        ];
    }

    public function details(): array
    {
        $multiplier = $this->validated('distance_unit') === 'km' ? 1000 : 1;

        return $this->safe()->except(['distance', 'distance_unit', 'photo']) + [
            'distance_m' => $this->filled('distance') ? (int) round($this->validated('distance') * $multiplier) : null,
        ];
    }
}
