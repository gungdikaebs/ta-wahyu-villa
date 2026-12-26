<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $raw = $this->input('phone');
            $this->merge([
                'phone' => is_string($raw) ? User::normalizePhone($raw) : $raw,
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->getKey()),
            ],
            'phone' => ['nullable', 'string', 'regex:/^62[0-9]{7,15}$/'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => __('nama lengkap'),
            'email' => __('email'),
            'phone' => __('nomor handphone'),
            'photo' => __('foto profil'),
        ];
    }
}
