<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStayReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isUser() && $this->route('reservation')->belongsToCustomer($this->user());
    }

    public function rules(): array
    {
        if ($this->boolean('publish_existing')) {
            return [
                'publish_existing' => ['required', 'accepted'],
                'rating' => ['missing'],
                'comment' => ['missing'],
                'private_feedback' => ['missing'],
            ];
        }

        return [
            'publish_existing' => ['sometimes', 'boolean'],
            'rating' => ['nullable', 'required_with:comment', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'required_with:rating', 'required_without:private_feedback', 'string', 'max:1500'],
            'private_feedback' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.*' => __('Pilih nilai dari 1 sampai 5 bintang.'),
            'comment.required_without' => __('Isi ulasan publik atau masukan pribadi.'),
            'comment.*' => __('Tulis komentar publik hingga 1.500 karakter.'),
            'private_feedback.*' => __('Masukan pribadi maksimal 3.000 karakter.'),
        ];
    }
}
